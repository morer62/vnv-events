<?php
declare(strict_types=1);

/** Level 1 fulfillment of an already signed offer, independent of Stripe. */
final class ManualMembershipGrants
{
    public function __construct(private readonly PDO $db, private readonly Club $club) {}

    private function query(string $sql, array $args = []): PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($args);
        return $stmt;
    }

    public function grant(array $operator, string $offerId, string $type, string $reference, string $reason, string $expiryDate): array
    {
        $this->club->staffOnly($operator, true);
        if (!in_array($type, ['verified_checkout', 'external_payment', 'complimentary'], true)) throw new ClubError('Choose a valid fulfillment type.');
        $reference = trim($reference);
        $reason = trim($reason);
        if (strlen($reason) < 10 || strlen($reason) > 500 || str_contains($reason, "\0")) throw new ClubError('Record a reason (10–500 characters).');
        if ($type === 'external_payment' && ($reference === '' || strlen($reference) > 160 || str_contains($reference, "\0"))) {
            throw new ClubError('Record the external payment reference (up to 160 characters).');
        }
        if ($type !== 'external_payment' && $reference !== '') throw new ClubError('Only an external payment needs a manually entered payment reference.');

        return $this->record($operator['id'],$offerId,$type,$reference,$reason,$expiryDate,false);
    }

    /** Apply an approved offer inside the transaction that verified its receipt. */
    public function activatePaidOffer(string $offerId): void
    {
        if (!$this->db->inTransaction()) throw new LogicException('Payment verification required.');
        $approval=$this->query("SELECT o.created_by,o.user_id,r.kind FROM club_membership_offers o
            JOIN club_membership_requests r ON r.id=o.request_id AND r.user_id=o.user_id
            WHERE o.id=? AND o.state='direct' AND r.state='offer_pending'
            AND (r.kind='initial' OR (r.kind='renewal' AND o.agreement_text=?))",
            [$offerId,MembershipBilling::MANUAL_RENEWAL])->fetch();
        if (!$approval) throw new ClubError('An approved membership is required.',409);
        $actor=$approval['kind']==='initial'?$approval['created_by']:$approval['user_id'];
        $this->record($actor,$offerId,'verified_checkout','','Verified membership payment.','',true);
    }

    private function record(string $actorId,string $offerId,string $type,string $reference,string $reason,string $expiryDate,bool $automatic): array
    {
        if (!$automatic) $this->db->beginTransaction();
        try {
            $this->query('UPDATE club_membership_offers SET state=state WHERE id=?', [$offerId]);
            $userId=$this->query('SELECT user_id FROM club_membership_offers WHERE id=?',[$offerId])->fetchColumn();
            if ($userId) $this->query('UPDATE club_users SET status=status WHERE id=?',[$userId]);
            $offer = $this->query("SELECT o.*,r.kind,r.state AS request_state,u.role,u.status AS member_status,u.verified_at,
                COALESCE(g.county,'') AS county FROM club_membership_offers o
                JOIN club_membership_requests r ON r.id=o.request_id JOIN club_users u ON u.id=o.user_id
                LEFT JOIN club_member_regions g ON g.user_id=o.user_id WHERE o.id=?", [$offerId])->fetch();
            $direct = ($offer['state'] ?? '') === 'direct';
            $renewal=$automatic && ($offer['kind']??'')==='renewal';
            if ($renewal && (!$direct || $offer['user_id']!==$actorId
                || $offer['agreement_text']!==MembershipBilling::MANUAL_RENEWAL
                || $this->club->subscriptions()->running($actorId))) {
                throw new ClubError('The renewal needs review.',409);
            }
            $payable = $offer && ($direct || (MembershipRequests::enabled() && $offer['state']==='signed' && $offer['signed_pdf']
                && hash_equals((string)$offer['pdf_sha256'],hash('sha256',$offer['signed_pdf']))));
            if (!$payable || !$offer['verified_at']
                || $offer['role'] !== 'member' || $offer['request_state'] !== 'offer_pending'
                || ($direct && $type !== 'verified_checkout')) {
                throw new ClubError('An approved payment with matching evidence is required.', 409);
            }
            if ($this->query('SELECT id FROM club_membership_terms WHERE offer_id=?', [$offerId])->fetchColumn()) {
                throw new ClubError('This offer already has an active term.', 409);
            }
            $receipt = $this->query('SELECT * FROM club_membership_verified_payments WHERE offer_id=?', [$offerId])->fetch();
            $checkout = $this->query('SELECT offer_id FROM club_membership_checkouts WHERE offer_id=?', [$offerId])->fetchColumn();
            if (($type === 'verified_checkout' && (!$receipt || !$checkout))
                || ($type !== 'verified_checkout' && ($receipt || $checkout))) {
                throw new ClubError('Match the verified provider payment to this offer, or choose an offer with no checkout.', 409);
            }
            if (!isset($this->club->serviceArea()->configured()[$offer['county']]) || !in_array($offer['kind'], ['initial', 'renewal'], true)
                || ($offer['kind'] === 'initial' && $offer['member_status'] !== 'pending')
                || ($offer['kind'] === 'renewal' && $offer['member_status'] !== 'active')) {
                throw new ClubError('Member status or county needs review.', 409);
            }
            $driver = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME);
            $insert = $driver === 'mysql' ? 'INSERT IGNORE INTO club_capacities (scope,max_members) VALUES (?,?)'
                : 'INSERT OR IGNORE INTO club_capacities (scope,max_members) VALUES (?,?)';
            $this->query($insert, ['total',600]);
            $this->query($insert, [$offer['county'],200]);
            $this->query("UPDATE club_capacities SET max_members=max_members WHERE scope IN ('total',?)", [$offer['county']]);
            $now = time();
            if (!$this->club->memberAccess()->active($offer['user_id'])) {
                $activeTerm = MemberAccess::activeSql('u',$now);
                foreach (['total', $offer['county']] as $scope) {
                    $limit = (int)$this->query('SELECT max_members FROM club_capacities WHERE scope=?', [$scope])->fetchColumn();
                    $count = $scope === 'total'
                        ? (int)$this->query("SELECT COUNT(*) FROM club_users u WHERE $activeTerm", [])->fetchColumn()
                        : (int)$this->query("SELECT COUNT(*) FROM club_users u JOIN club_member_regions g ON g.user_id=u.id
                            WHERE $activeTerm AND g.county=?", [$scope])->fetchColumn();
                    if ($limit < 1 || $count >= $limit) throw new ClubError('Club capacity has been reached.', 409);
                }
            }
            $prior = $this->query('SELECT MAX(ends_at) FROM club_membership_terms WHERE user_id=?', [$offer['user_id']])->fetchColumn();
            $priorCourtesy=$this->query("SELECT MAX(ends_at) FROM club_complimentary_terms WHERE user_id=? AND program='member'",[$offer['user_id']])->fetchColumn();
            $start = max($now, (int)$prior, (int)$priorCourtesy);
            $tz = new DateTimeZone('America/New_York');
            if ($direct) {
                $interval = $this->query('SELECT interval_unit FROM club_membership_offer_programs WHERE offer_id=?',[$offerId])->fetchColumn();
                $end = MembershipSubscriptions::nextPeriod($start,$interval==='month'?'month':'year',$start);
            } else {
                $date = DateTimeImmutable::createFromFormat('!Y-m-d',$expiryDate,$tz);
                if (!$date || $date->format('Y-m-d') !== $expiryDate) throw new ClubError('Choose a valid expiry date.');
                $end = $date->modify('+1 day')->getTimestamp();
            }
            $latestAllowed = (new DateTimeImmutable('@'.$start))->modify('+2 years')->getTimestamp();
            if ($end <= $start || $end > $latestAllowed) throw new ClubError('Expiry must be after the term starts and within two years.', 409);
            $grantId = Club::issueId();
            $termId = Club::issueId();
            $providerSession = $type === 'verified_checkout' ? $receipt['provider_session'] : 'manual_'.$grantId;
            $providerPayment = $type === 'verified_checkout' ? $receipt['provider_payment'] : 'manual_'.$grantId;
            $this->query('INSERT INTO club_membership_terms
                (id,offer_id,user_id,provider_session,provider_payment,amount_cents,currency,paid_at,starts_at,ends_at)
                VALUES (?,?,?,?,?,?,?,?,?,?)', [
                    $termId,$offerId,$offer['user_id'],$providerSession,$providerPayment,
                    $type === 'complimentary' ? 0 : (int)$offer['amount_cents'],'USD',
                    $type === 'verified_checkout' ? (int)$receipt['verified_at'] : $now,$start,$end,
                ]);
            $this->query('INSERT INTO club_manual_membership_grants
                (id,offer_id,term_id,grant_type,external_reference,reason,recorded_by,recorded_at)
                VALUES (?,?,?,?,?,?,?,?)', [
                    $grantId,$offerId,$termId,$type,$type === 'external_payment' ? $reference : null,$reason,$actorId,$now,
                ]);
            if ($this->query('SELECT program FROM club_membership_offer_programs WHERE offer_id=?', [$offerId])->fetchColumn() === 'sponsor') {
                $profileState = $this->query('SELECT state FROM club_sponsor_profiles WHERE user_id=?', [$offer['user_id']])->fetchColumn();
                if ($profileState !== 'approved') throw new ClubError('The sponsor profile must be approved at activation.', 409);
                $priorSponsorEnd = $this->query('SELECT MAX(ends_at) FROM club_sponsor_terms WHERE user_id=?', [$offer['user_id']])->fetchColumn();
                $priorSponsorCourtesy=$this->query("SELECT MAX(ends_at) FROM club_complimentary_terms WHERE user_id=? AND program='sponsor'",[$offer['user_id']])->fetchColumn();
                $sponsorStart=max($start,(int)$priorSponsorEnd,(int)$priorSponsorCourtesy);
                $sponsorEnd=$direct ? MembershipSubscriptions::nextPeriod($sponsorStart,$interval==='month'?'month':'year',$sponsorStart)
                    : MembershipRequests::renewalDates($now,$sponsorStart)[1];
                $this->query('INSERT INTO club_sponsor_terms (offer_id,user_id,starts_at,ends_at) VALUES (?,?,?,?)',
                    [$offerId,$offer['user_id'],$sponsorStart,$sponsorEnd]);
            }
            $this->query("UPDATE club_membership_requests SET state='fulfilled' WHERE id=? AND state='offer_pending'", [$offer['request_id']]);
            $this->query("UPDATE club_users SET status='active' WHERE id=? AND role='member' AND status<>'suspended'", [$offer['user_id']]);
            $action=$renewal?'manual_renewal_activated':($automatic?'membership_payment_activated':'membership_manual_'.$type);
            $this->club->audit($automatic && !$renewal?null:$actorId,$action,$offerId);
            $term = $this->query('SELECT * FROM club_membership_terms WHERE id=?', [$termId])->fetch();
            if (!$automatic) $this->db->commit();
            return $term;
        } catch (Throwable $error) {
            if (!$automatic && $this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }
}
