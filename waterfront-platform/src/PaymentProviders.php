<?php
declare(strict_types=1);

/** Waterfront's own Level 1 provider registry, modelled on VNV's provider flow. */
final class PaymentProviders
{
    public function __construct(
        private readonly PDO $db,
        private readonly Club $club,
        private readonly ?Closure $verifier = null,
    ) {}

    private function query(string $sql, array $args = []): PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($args);
        return $stmt;
    }

    private static function keyFile(): string
    {
        if (PlayReview::enabled()) return dirname(PlayReview::path()) . '/demo-payment.key';
        return setting('WATERFRONT_ENV') === 'local'
            ? setting('WATERFRONT_PAYMENT_SETTINGS_KEY_FILE', dirname(__DIR__) . '/var/payment-settings.key')
            : dirname(__DIR__) . '/var/payment-settings.key';
    }

    private static function key(): string
    {
        $encoded = setting('WATERFRONT_PAYMENT_SETTINGS_KEY');
        if ($encoded === '' && is_file(self::keyFile())) $encoded = trim((string) file_get_contents(self::keyFile()));
        $key = base64_decode($encoded, true);
        if ($key === false || strlen($key) !== 32) {
            throw new ClubError('Initialize private payment storage or restore its original key first.', 409);
        }
        return $key;
    }

    public static function keyReady(): bool
    {
        try { self::key(); return true; } catch (ClubError) { return false; }
    }

    public function initializeKey(array $operator): void
    {
        $this->club->staffOnly($operator, true);
        if (self::keyReady()) return;
        if (setting('WATERFRONT_PAYMENT_SETTINGS_KEY') !== ''
            || (int)$this->query('SELECT COUNT(*) FROM club_payment_providers')->fetchColumn() > 0) {
            throw new ClubError('Restore the original payment encryption key; existing provider credentials cannot be re-keyed here.', 409);
        }
        $file = self::keyFile();
        $dir = dirname($file);
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new ClubError('Private payment storage is not writable.', 409);
        }
        $handle = @fopen($file, 'x');
        if ($handle === false) {
            if (self::keyReady()) return;
            throw new ClubError('Private payment storage could not be initialized.', 409);
        }
        try {
            if (!chmod($file, 0600)) throw new RuntimeException('Private payment key permissions could not be set.');
            if (fwrite($handle, base64_encode(random_bytes(32)) . "\n") !== 45 || !fflush($handle)) {
                throw new RuntimeException('Private payment key write failed.');
            }
        } finally { fclose($handle); }
        $this->club->audit($operator['id'], 'payment_private_storage_initialized', 'waterfront');
    }

    private static function seal(string $plain): string
    {
        $nonce = random_bytes(12);
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $nonce, $tag);
        if ($cipher === false) throw new RuntimeException('Could not protect payment credentials.');
        return base64_encode($nonce . $tag . $cipher);
    }

    private static function unseal(string $ciphertext): string
    {
        $data = base64_decode($ciphertext, true);
        if ($data === false || strlen($data) < 29) throw new RuntimeException('Payment credentials could not be decrypted.');
        $plain = openssl_decrypt(substr($data, 28), 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA,
            substr($data, 0, 12), substr($data, 12, 16));
        if ($plain === false) throw new RuntimeException('Payment credentials could not be decrypted.');
        return $plain;
    }

    public function list(array $operator): array
    {
        $this->club->staffOnly($operator, true);
        return $this->query('SELECT id,provider_type,provider_name,environment,currency,public_key,location_id,
            is_active,is_verified,last_verified_at,updated_at,
            CASE WHEN secret_cipher<>\'\' THEN 1 ELSE 0 END AS has_secret,
            CASE WHEN webhook_cipher<>\'\' THEN 1 ELSE 0 END AS has_webhook
            FROM club_payment_providers ORDER BY is_active DESC, provider_type,environment,provider_name')->fetchAll();
    }

    private function row(string $id): ?array
    {
        return $this->query('SELECT * FROM club_payment_providers WHERE id=?', [$id])->fetch() ?: null;
    }

    private function hasPendingCheckouts(): bool
    {
        return (bool)$this->query("SELECT 1 FROM club_ticket_sales WHERE status='pending' LIMIT 1")->fetchColumn()
            || (bool)$this->query("SELECT 1 FROM club_membership_subscriptions WHERE state NOT IN ('canceled','expired','test_complete') LIMIT 1")->fetchColumn()
            || (int)$this->query("SELECT COUNT(*) FROM club_membership_checkouts c LEFT JOIN club_membership_terms t
            ON t.offer_id=c.offer_id WHERE t.offer_id IS NULL")->fetchColumn() > 0
            || (int)$this->query("SELECT COUNT(*) FROM club_membership_sandbox_checkouts c
                LEFT JOIN club_membership_sandbox_payments s ON s.offer_id=c.offer_id
                WHERE c.provider_account LIKE 'embedded:%' AND s.offer_id IS NULL")->fetchColumn() > 0;
    }

    public function save(array $operator, array $data): string
    {
        $this->club->staffOnly($operator, true);
        if (!self::keyReady()) throw new ClubError('Initialize private payment storage first.', 409);
        $id = trim((string)($data['provider_id'] ?? ''));
        if ($id !== '' && !preg_match('/\A[a-f0-9]{32}\z/D', $id)) throw new ClubError('Invalid provider ID.');
        $existing = $id !== '' ? $this->row($id) : null;
        if ($id !== '' && !$existing) throw new ClubError('Payment provider not found.', 404);
        if ($existing && (int)$existing['is_active'] === 1) {
            throw new ClubError('Deactivate this provider before editing it; complete pending payments first.', 409);
        }
        if ($existing && $this->hasPendingCheckouts()) {
            throw new ClubError('Resolve outstanding membership checkouts before changing saved credentials.', 409);
        }
        $type = strtolower(trim((string)($data['provider_type'] ?? '')));
        $name = trim((string)($data['provider_name'] ?? ''));
        $environment = strtolower(trim((string)($data['environment'] ?? '')));
        $public = trim((string)($data['public_key'] ?? ''));
        $location = trim((string)($data['location_id'] ?? ''));
        $secret = trim((string)($data['secret_key'] ?? ''));
        $webhook = trim((string)($data['webhook_secret'] ?? ''));
        if (!in_array($type, ['stripe','square'], true) || !in_array($environment, ['sandbox','production'], true)
            || $name === '' || mb_strlen($name) > 100 || strlen($public) > 255 || strlen($location) > 100
            || strlen($secret) > 1024 || strlen($webhook) > 1024) {
            throw new ClubError('Review the provider type, environment, name and field lengths.');
        }
        if ($existing && ((string)$existing['provider_type'] !== $type || (string)$existing['environment'] !== $environment)) {
            throw new ClubError('Create a separate provider for a different type or environment.');
        }
        if ($type === 'stripe') {
            $prefix = $environment === 'production' ? 'live' : 'test';
            if (!preg_match('/\Apk_' . $prefix . '_[A-Za-z0-9]+\z/D', $public)
                || ($secret !== '' && !preg_match('/\Ask_' . $prefix . '_[A-Za-z0-9]+\z/D', $secret))) {
                throw new ClubError('Stripe keys must match the selected environment.');
            }
            $location = '';
        } else {
            if ($location === '' || $public === '' || $secret === '') {
                if (!$existing || $location === '' || $public === '') throw new ClubError('Square requires an application ID, location ID and access token.');
            }
        }
        if ($webhook !== '' && ($type === 'stripe' && !preg_match('/\Awhsec_[A-Za-z0-9]+\z/D', $webhook))) {
            throw new ClubError('Use the webhook signing secret for this Waterfront endpoint.');
        }
        if (!$existing && $secret === '') {
            throw new ClubError('A new provider needs its secret key.');
        }
        $secretCipher = $secret !== '' ? self::seal($secret) : ($existing['secret_cipher'] ?? '');
        $webhookCipher = $webhook !== '' ? self::seal($webhook) : ($existing['webhook_cipher'] ?? '');
        $id = $existing['id'] ?? Club::issueId();
        if ($existing) {
            $this->query('UPDATE club_payment_providers SET provider_name=?,public_key=?,secret_cipher=?,webhook_cipher=?,
                location_id=?,is_verified=0,last_verified_at=NULL,updated_by=?,updated_at=? WHERE id=?',
                [$name,$public,$secretCipher,$webhookCipher,$location,$operator['id'],time(),$id]);
        } else {
            $this->query('INSERT INTO club_payment_providers (id,provider_type,provider_name,environment,currency,
                public_key,secret_cipher,webhook_cipher,location_id,updated_by,updated_at)
                VALUES (?,?,?,?,?,?,?,?,?,?,?)',
                [$id,$type,$name,$environment,'USD',$public,$secretCipher,$webhookCipher,$location,$operator['id'],time()]);
        }
        $this->club->audit($operator['id'], $existing ? 'payment_provider_updated' : 'payment_provider_created', $id);
        return $id;
    }

    public function verify(array $operator, string $id): void
    {
        $this->club->staffOnly($operator, true);
        $provider = $this->row($id) ?? throw new ClubError('Payment provider not found.', 404);
        $secret = self::unseal($provider['secret_cipher']);
        try {
            if (PlayReview::enabled()) {
                if ($secret !== 'sk_test_ReviewDemo' || $provider['environment'] !== 'sandbox') {
                    throw new RuntimeException('Invalid review fixture.');
                }
            } elseif ($this->verifier) {
                ($this->verifier)($provider, $secret);
            } elseif ($provider['provider_type'] === 'stripe') {
                $client = new Stripe\StripeClient($secret);
                $client->balance->retrieve();
            } elseif ($provider['provider_type'] === 'square') {
                EmbeddedSquare::verifyProvider($provider + ['secret_key'=>$secret]);
            }
        } catch (Throwable) {
            $this->query('UPDATE club_payment_providers SET is_verified=0,last_verified_at=NULL WHERE id=?', [$id]);
            throw new ClubError('Provider verification failed. Check the credentials and try again.', 409);
        }
        $this->query('UPDATE club_payment_providers SET is_verified=1,last_verified_at=?,updated_by=?,updated_at=? WHERE id=?',
            [time(),$operator['id'],time(),$id]);
        $this->club->audit($operator['id'], 'payment_provider_verified', $id);
    }

    public function activate(array $operator, string $id): void
    {
        $this->club->staffOnly($operator, true);
        $provider = $this->row($id) ?? throw new ClubError('Payment provider not found.', 404);
        if ((int)$provider['is_active'] === 1) return;
        if ((int)$provider['is_verified'] !== 1 || ($provider['provider_type']==='stripe' && $provider['webhook_cipher'] === '')) {
            throw new ClubError('Verify credentials and add the Waterfront webhook signing secret first.', 409);
        }
        if (!in_array($provider['provider_type'],['stripe','square'],true)) throw new ClubError('Unsupported provider.',409);
        if ($this->hasPendingCheckouts()) {
            throw new ClubError('Resolve outstanding payments before changing the active provider.', 409);
        }
        $this->db->beginTransaction();
        try {
            $this->query('UPDATE club_payment_providers SET is_active=0 WHERE is_active=1');
            $this->query('UPDATE club_payment_providers SET is_active=1,updated_by=?,updated_at=? WHERE id=?',
                [$operator['id'],time(),$id]);
            $this->club->audit($operator['id'], 'payment_provider_activated', $id);
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function deactivate(array $operator, string $id): void
    {
        $this->club->staffOnly($operator, true);
        $provider = $this->row($id) ?? throw new ClubError('Payment provider not found.', 404);
        if ((int)$provider['is_active'] !== 1) return;
        if ($this->hasPendingCheckouts()) {
            throw new ClubError('Resolve outstanding payments before deactivating the provider.', 409);
        }
        $this->query('UPDATE club_payment_providers SET is_active=0,updated_by=?,updated_at=? WHERE id=?',
            [$operator['id'],time(),$id]);
        $this->club->audit($operator['id'], 'payment_provider_deactivated', $id);
    }

    public function activeCredentials(): ?array
    {
        $row = $this->query('SELECT * FROM club_payment_providers WHERE is_active=1 AND is_verified=1 LIMIT 1')->fetch();
        if (!$row) return null;
        $row['secret_key'] = self::unseal($row['secret_cipher']);
        $row['webhook_secret'] = $row['webhook_cipher']==='' ? '' : self::unseal($row['webhook_cipher']);
        unset($row['secret_cipher'], $row['webhook_cipher']);
        return $row;
    }

    public function checkoutReady(): bool
    {
        if (!MembershipRequests::enabled()) return false;
        $active = $this->activeCredentials();
        if (!$active || $active['provider_type'] !== 'stripe') return false;
        return $active['environment'] === 'production'
            ? setting('WATERFRONT_LIVE_CHECKOUT_ENABLED', '0') === '1'
            : setting('WATERFRONT_TEST_CHECKOUT_ENABLED', '0') === '1';
    }

    public function activeForCheckout(): array
    {
        if (!$this->checkoutReady()) throw new ClubError('The active Waterfront payment provider is not ready for checkout.', 409);
        return $this->activeCredentials();
    }

    public function membershipMode(): ?string
    {
        try {
            $provider = $this->activeCredentials();
            if (!self::cardReady($provider)) return null;
            if ($provider['environment'] === 'sandbox') return 'sandbox';
            return setting('WATERFRONT_LIVE_CHECKOUT_ENABLED','0') === '1' ? 'production' : null;
        } catch (Throwable) {
            return null;
        }
    }

    /** Private testing is available for designated accounts while checkout is paused. */
    public function annualSandboxReady(?string $email): bool
    {
        $allowed = array_map('trim',explode(',',strtolower(setting('WATERFRONT_ANNUAL_SANDBOX_QA_EMAIL').','.setting('WATERFRONT_ANNUAL_SANDBOX_QA_EMAILS'))));
        $address = strtolower(trim($email ?? ''));
        if (setting('WATERFRONT_ENV') !== 'production'
            || setting('WATERFRONT_LIVE_CHECKOUT_ENABLED','0') !== '0'
            || filter_var($address,FILTER_VALIDATE_EMAIL) === false
            || !in_array($address,$allowed,true)) return false;
        try {
            $provider = $this->activeCredentials();
            return self::cardReady($provider) && $provider['environment'] === 'sandbox';
        } catch (Throwable) {
            return false;
        }
    }

    private static function cardReady(?array $provider): bool
    {
        if (!$provider || $provider['currency']!=='USD' || PlayReview::enabled()) return false;
        return match ($provider['provider_type']) {
            'stripe'=>str_starts_with($provider['webhook_secret'],'whsec_')
                && str_starts_with($provider['public_key'],$provider['environment']==='sandbox'?'pk_test_':'pk_live_')
                && str_starts_with($provider['secret_key'],$provider['environment']==='sandbox'?'sk_test_':'sk_live_'),
            'square'=>$provider['location_id']!=='' && $provider['public_key']!=='' && $provider['secret_key']!=='',
            default=>false,
        };
    }

    public function ticketConfig(): ?array
    {
        $mode=$this->membershipMode();
        if (!$mode) return null;
        $provider=$this->activeCredentials();
        if (!$provider || $provider['provider_type']!=='stripe' || $provider['environment']!==$mode) return null;
        return ['type'=>'stripe','key'=>$provider['public_key'],'environment'=>$mode,'id'=>$provider['id']];
    }

    public function annualPublicConfig(string $email): ?array
    {
        $gate=$this->club->billing()->gate($email);
        if (!$gate['open'] && !$gate['sandbox']) return null;
        $provider=$this->activeCredentials();
        if (!self::cardReady($provider) || $provider['environment']!==($gate['sandbox']?'sandbox':'production')) return null;
        return ['type'=>$provider['provider_type'],'key'=>$provider['public_key'],
            'location'=>$provider['location_id'],'environment'=>$provider['environment']];
    }

    /** Keep inactive provider webhook keys available for late, already-issued payment events. */
    public function webhookCandidates(): array
    {
        $rows = $this->query("SELECT * FROM club_payment_providers WHERE provider_type='stripe' AND webhook_cipher<>''")->fetchAll();
        $candidates = [];
        foreach ($rows as $row) {
            $row['secret_key'] = self::unseal($row['secret_cipher']);
            $row['webhook_secret'] = self::unseal($row['webhook_cipher']);
            unset($row['secret_cipher'], $row['webhook_cipher']);
            $candidates[] = $row;
        }
        return $candidates;
    }
}
