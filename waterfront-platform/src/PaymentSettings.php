<?php
declare(strict_types=1);

/** Level 1 selects a Stripe TEST destination; secrets remain in the server environment. */
final class PaymentSettings
{
    public function __construct(private readonly PDO $db, private readonly Club $club,
        private readonly ?Closure $accountLookup = null) {}

    private function query(string $sql, array $args = []): PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($args);
        return $stmt;
    }

    public static function testKeyConfigured(): bool
    {
        return (bool)preg_match('/\Ask_test_[A-Za-z0-9]+\z/D', setting('WATERFRONT_STRIPE_KEY'));
    }

    public static function testGateOpen(): bool
    {
        return MembershipRequests::enabled() && setting('WATERFRONT_TEST_CHECKOUT_ENABLED','0') === '1'
            && self::testKeyConfigured()
            && preg_match('/\Awhsec_[A-Za-z0-9]+\z/D', setting('WATERFRONT_STRIPE_WEBHOOK_SECRET')) === 1;
    }

    public function current(array $operator): array
    {
        $this->club->staffOnly($operator,true);
        $row = $this->query('SELECT stripe_account_id,test_checkout_enabled,updated_at FROM club_payment_settings WHERE id=1')->fetch();
        return [
            'account'=>$row['stripe_account_id'] ?? '',
            'enabled'=>($row['test_checkout_enabled'] ?? 0) == 1,
            'test_key_ready'=>self::testKeyConfigured(),
            'server_gate'=>self::testGateOpen(),
            'webhook_ready'=>preg_match('/\Awhsec_[A-Za-z0-9]+\z/D', setting('WATERFRONT_STRIPE_WEBHOOK_SECRET')) === 1,
            'smtp_ready'=>setting('WATERFRONT_SMTP_HOST') !== '' && setting('WATERFRONT_SMTP_USER') !== ''
                && setting('WATERFRONT_SMTP_PASSWORD') !== '' && setting('WATERFRONT_FROM_EMAIL') !== '',
        ];
    }

    public function save(array $operator, string $account, bool $enabled): void
    {
        $this->club->staffOnly($operator,true);
        if ($account !== 'platform' && !preg_match('/\Aacct_[A-Za-z0-9]{8,95}\z/D', $account)) {
            throw new ClubError('Select the VNV platform or enter a Stripe connected account ID.');
        }
        if ($enabled && !self::testGateOpen()) throw new ClubError('Test checkout is not enabled on this server.',409);
        if ($enabled) {
            try {
                $lookup = $this->accountLookup ?? static fn(string $id): object =>
                    (new Stripe\StripeClient(setting('WATERFRONT_STRIPE_KEY')))->accounts->retrieve($id === 'platform' ? null : $id);
                $stripeAccount = $lookup($account);
                if (($stripeAccount->charges_enabled ?? false) !== true || ($stripeAccount->details_submitted ?? false) !== true) {
                    throw new ClubError('This Stripe TEST account cannot accept Checkout yet. Complete its test onboarding first.',409);
                }
            } catch (ClubError $error) {
                throw $error;
            } catch (Throwable $error) {
                throw new ClubError('Stripe TEST account validation failed. Check the account and try again.',409);
            }
        }
        $this->db->beginTransaction();
        try {
            $this->query('DELETE FROM club_payment_settings WHERE id=1');
            $this->query('INSERT INTO club_payment_settings (id,stripe_account_id,test_checkout_enabled,updated_by,updated_at) VALUES (1,?,?,?,?)',
                [$account,$enabled?1:0,$operator['id'],time()]);
            $this->club->audit($operator['id'],'payment_destination_saved',$account);
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    /** Never returns a live destination: this stage is sandbox-only. */
    public function activeTestAccount(): string
    {
        if (!self::testGateOpen()) throw new ClubError('Test checkout is not enabled.',409);
        $row = $this->query('SELECT stripe_account_id FROM club_payment_settings WHERE id=1 AND test_checkout_enabled=1')->fetch();
        if (!$row) throw new ClubError('Level 1 must select the test payment account first.',409);
        return $row['stripe_account_id'];
    }
}
