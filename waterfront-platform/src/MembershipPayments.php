<?php
declare(strict_types=1);

/** The live adapter must fetch the session from the payment provider, never from browser input. */
interface MembershipPaymentGateway
{
    public function create(array $offer, string $account): object;
    public function retrieve(string $sessionId, string $account): object;
}

/** Durable, idempotent payment verification for signed offers. Activation is Level 1 only. */
final class MembershipPayments
{
    public function __construct(
        private readonly PDO $db,
        private readonly Club $club,
        private readonly MembershipPaymentGateway $gateway,
    ) {}

    private function query(string $sql, array $args = []): PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($args);
        return $stmt;
    }

    public function createLink(array $operator, string $offerId, string $account): string
    {
        if (!MembershipRequests::enabled()) throw new ClubError('Membership payments are not open yet.', 404);
        $this->club->staffOnly($operator);
        if ($account !== 'platform' && !preg_match('/\Aacct_[A-Za-z0-9]{8,95}\z/D', $account)) {
            throw new ClubError('Configure a valid payment account first.', 409);
        }
        $this->db->beginTransaction();
        try {
            $this->query('UPDATE club_membership_offers SET state=state WHERE id=?', [$offerId]);
            $offer = $this->query("SELECT o.*,u.email AS member_email,u.status AS member_status,r.state AS request_state
                FROM club_membership_offers o JOIN club_users u ON u.id=o.user_id
                JOIN club_membership_requests r ON r.id=o.request_id WHERE o.id=?", [$offerId])->fetch();
            if (!$offer || $offer['state'] !== 'signed' || !$offer['signed_pdf'] || $offer['member_status'] === 'suspended'
                || $offer['request_state'] !== 'offer_pending') {
                throw new ClubError('A signed, approved agreement is required before payment.', 409);
            }
            if (!hash_equals((string)$offer['pdf_sha256'], hash('sha256', $offer['signed_pdf']))) {
                throw new RuntimeException('Signed agreement integrity check failed.');
            }
            if ($this->query('SELECT id FROM club_membership_terms WHERE offer_id=?', [$offerId])->fetchColumn()
                || $this->query('SELECT offer_id FROM club_membership_verified_payments WHERE offer_id=?', [$offerId])->fetchColumn()) {
                throw new ClubError('This membership has already been paid.', 409);
            }
            $prior = $this->query('SELECT provider_account,provider_session,checkout_url FROM club_membership_checkouts WHERE offer_id=?', [$offerId])->fetch();
            if ($prior) {
                if ($prior['provider_account'] !== $account) throw new ClubError('The payment account cannot change for this offer.', 409);
                $session = $this->gateway->retrieve($prior['provider_session'], $account);
                if (($session->status ?? '') === 'open') {
                    $this->db->commit();
                    return $prior['checkout_url'];
                }
                // A completed or expired checkout needs reconciliation or an operator review.
                throw new ClubError('This checkout needs payment reconciliation before another link can be issued.', 409);
            }
            $session = $this->gateway->create($offer, $account);
            if (!preg_match('/\Acs_[A-Za-z0-9_]{8,185}\z/D', (string)($session->id ?? ''))
                || ($session->status ?? '') !== 'open'
                || !str_starts_with((string)($session->url ?? ''), 'https://checkout.stripe.com/')) {
                throw new RuntimeException('The payment provider did not return a valid hosted checkout.');
            }
            $this->query('INSERT INTO club_membership_checkouts (offer_id,provider_account,provider_session,checkout_url,created_at) VALUES (?,?,?,?,?)',
                [$offerId,$account,$session->id,$session->url,time()]);
            $this->club->audit($operator['id'], 'membership_checkout_created', $offerId);
            $this->db->commit();
            return $session->url;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function verifyOffer(array $operator, string $offerId): array
    {
        $this->club->staffOnly($operator, true);
        $checkout = $this->query('SELECT provider_session,provider_account FROM club_membership_checkouts WHERE offer_id=?', [$offerId])->fetch();
        if (!$checkout) throw new ClubError('There is no checkout for this offer.', 404);
        return $this->reconcile($checkout['provider_session'], $checkout['provider_account']);
    }

    /** Called only after a signed webhook or an authenticated provider lookup. */
    public function reconcile(string $sessionId, string $account): array
    {
        // An already-issued checkout must still reconcile if operators close
        // new sales while a provider is delivering its signed webhook.
        if (!preg_match('/\Acs_[A-Za-z0-9_]{8,185}\z/D', $sessionId)) throw new ClubError('Invalid checkout reference.', 400);
        $session = $this->gateway->retrieve($sessionId, $account);
        $this->db->beginTransaction();
        try {
            $checkout = $this->query('SELECT offer_id FROM club_membership_checkouts WHERE provider_session=? AND provider_account=?',
                [$sessionId,$account])->fetch();
            if (!$checkout) throw new ClubError('Checkout does not belong to this club.', 404);
            $offerId = $checkout['offer_id'];
            $this->query('UPDATE club_membership_offers SET state=state WHERE id=?', [$offerId]);
            $existing = $this->query('SELECT * FROM club_membership_verified_payments WHERE offer_id=?', [$offerId])->fetch();
            if ($existing) {
                if ($existing['provider_session'] !== $sessionId) throw new ClubError('Payment reference conflict.', 409);
                $intent = $session->payment_intent ?? null;
                $charge = is_object($intent) ? ($intent->latest_charge ?? null) : null;
                if (($session->status ?? null) !== 'complete' || ($session->payment_status ?? null) !== 'paid'
                    || !is_object($intent) || ($intent->status ?? null) !== 'succeeded'
                    || ($intent->id ?? null) !== $existing['provider_payment'] || !is_object($charge)
                    || (int)($charge->amount_captured ?? -1) !== (int)$existing['amount_cents']
                    || (int)($charge->amount_refunded ?? -1) !== 0) {
                    throw new ClubError('Payment needs manual review; it may have been refunded.', 409);
                }
                $this->db->commit();
                return $existing;
            }
            $offer = $this->query("SELECT o.*,r.kind,r.state AS request_state,u.status AS member_status,u.verified_at,
                COALESCE(g.county,'') AS county FROM club_membership_offers o
                JOIN club_membership_requests r ON r.id=o.request_id JOIN club_users u ON u.id=o.user_id
                LEFT JOIN club_member_regions g ON g.user_id=o.user_id WHERE o.id=?",[$offerId])->fetch();
            $intent = $session->payment_intent ?? null;
            $charge = is_object($intent) ? ($intent->latest_charge ?? null) : null;
            $metadata = $session->metadata ?? null;
            if (!$offer || $offer['state'] !== 'signed' || !$offer['signed_pdf'] || !$offer['verified_at']
                || $offer['request_state'] !== 'offer_pending' || $offer['member_status'] === 'suspended'
                || !hash_equals((string)$offer['pdf_sha256'], hash('sha256', $offer['signed_pdf']))
                || ($session->id ?? null) !== $sessionId || ($session->status ?? null) !== 'complete'
                || ($session->payment_status ?? null) !== 'paid' || ($session->mode ?? null) !== 'payment'
                || strtolower((string)($session->currency ?? '')) !== 'usd'
                || (int)($session->amount_total ?? -1) !== (int)$offer['amount_cents']
                || ($metadata->waterfront_program ?? null) !== 'membership'
                || ($metadata->offer_id ?? null) !== $offerId
                || ($metadata->user_id ?? null) !== $offer['user_id']
                || !is_object($intent) || ($intent->status ?? null) !== 'succeeded'
                || !preg_match('/\Api_[A-Za-z0-9_]{8,185}\z/D', (string)($intent->id ?? ''))
                || !is_object($charge) || (int)($charge->amount_captured ?? -1) !== (int)$offer['amount_cents']
                || (int)($charge->amount_refunded ?? -1) !== 0) {
                throw new ClubError('Payment needs manual review; no membership was activated.', 409);
            }
            $this->query('INSERT INTO club_membership_verified_payments
                (offer_id,provider_session,provider_payment,amount_cents,currency,verified_at) VALUES (?,?,?,?,?,?)',
                [$offerId,$sessionId,$intent->id,(int)$offer['amount_cents'],'USD',time()]);
            $this->club->audit(null,'membership_payment_verified',$offerId);
            $payment = $this->query('SELECT * FROM club_membership_verified_payments WHERE offer_id=?',[$offerId])->fetch();
            $this->db->commit();
            return $payment;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }
}
