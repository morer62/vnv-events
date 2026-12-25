<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

/** Isolated, Level 1-only SMTP configuration. Never stores or renders a plaintext secret. */
final class SmtpSettings
{
    public function __construct(private readonly PDO $db, private readonly Club $club,
        private readonly ?Closure $testSender = null) {}

    private static function key(): string
    {
        $key = base64_decode(self::encodedKey(), true);
        if ($key === false || strlen($key) !== 32) {
            throw new ClubError('Initialize private SMTP storage or restore its original key first.', 409);
        }
        return $key;
    }

    public static function keyReady(): bool
    {
        $key = base64_decode(self::encodedKey(), true);
        return $key !== false && strlen($key) === 32;
    }

    private static function keyFile(): string
    {
        if (PlayReview::enabled()) return dirname(PlayReview::path()) . '/demo-smtp.key';
        return setting('WATERFRONT_ENV') === 'local'
            ? setting('WATERFRONT_SMTP_SETTINGS_KEY_FILE', dirname(__DIR__) . '/var/smtp-settings.key')
            : dirname(__DIR__) . '/var/smtp-settings.key';
    }

    private static function encodedKey(): string
    {
        $fromEnvironment = setting('WATERFRONT_SMTP_SETTINGS_KEY');
        if ($fromEnvironment !== '') return $fromEnvironment;
        $file = self::keyFile();
        return is_file($file) ? trim((string)file_get_contents($file)) : '';
    }

    /** One-time Level 1 setup. Never replace a key that may protect saved credentials. */
    public function initializeKey(array $operator): void
    {
        $this->club->staffOnly($operator, true);
        if (self::keyReady()) return;
        if ($this->row() || setting('WATERFRONT_SMTP_SETTINGS_KEY') !== '') {
            throw new ClubError('Restore the original SMTP encryption key; saved credentials cannot be re-keyed here.', 409);
        }
        $file = self::keyFile();
        $directory = dirname($file);
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new ClubError('Private SMTP storage is not writable.', 409);
        }
        $handle = @fopen($file, 'x');
        if ($handle === false) {
            if (self::keyReady()) return;
            throw new ClubError('Private SMTP storage could not be initialized.', 409);
        }
        try {
            if (!chmod($file, 0600)) throw new RuntimeException('Private SMTP key permissions could not be set.');
            $written = fwrite($handle, base64_encode(random_bytes(32)) . "\n");
            if ($written !== 45 || !fflush($handle)) throw new RuntimeException('Private SMTP key write failed.');
        } finally {
            fclose($handle);
        }
        $this->club->audit($operator['id'], 'smtp_private_storage_initialized', 'waterfront');
    }

    private static function seal(string $plain): string
    {
        $nonce = random_bytes(12);
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $nonce, $tag);
        if ($cipher === false) throw new RuntimeException('Could not protect SMTP settings.');
        return base64_encode($nonce . $tag . $cipher);
    }

    private static function unseal(string $sealed): string
    {
        $raw = base64_decode($sealed, true);
        if ($raw === false || strlen($raw) < 29) throw new RuntimeException('SMTP settings could not be decrypted.');
        $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA,
            substr($raw, 0, 12), substr($raw, 12, 16));
        if ($plain === false) throw new RuntimeException('SMTP settings could not be decrypted.');
        return $plain;
    }

    private function row(): ?array
    {
        $stmt = $this->db->query('SELECT * FROM club_smtp_settings WHERE id=1');
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function current(array $operator): array
    {
        $this->club->staffOnly($operator, true);
        $row = $this->row();
        return [
            'host'=>$row['smtp_host'] ?? '', 'port'=>$row['smtp_port'] ?? 587,
            'security'=>$row['smtp_security'] ?? 'tls', 'user'=>$row['smtp_user'] ?? '',
            'from_email'=>$row['from_email'] ?? '', 'from_name'=>$row['from_name'] ?? 'The Waterfront Mom Club',
            'configured'=>$row !== null, 'key_ready'=>self::keyReady(),
            'verified_at'=>$row['verified_at'] ?? null,
            'env_fallback'=>setting('WATERFRONT_SMTP_HOST') !== '' && setting('WATERFRONT_SMTP_USER') !== ''
                && setting('WATERFRONT_SMTP_PASSWORD') !== '' && setting('WATERFRONT_FROM_EMAIL') !== '',
        ];
    }

    public static function transport(PDO $db): array
    {
        $row = $db->query('SELECT * FROM club_smtp_settings WHERE id=1')->fetch(PDO::FETCH_ASSOC);
        if ($row && (int)$row['verified_at'] > 0) {
            return [
                'host'=>$row['smtp_host'], 'port'=>(int)$row['smtp_port'], 'security'=>$row['smtp_security'],
                'user'=>$row['smtp_user'], 'password'=>self::unseal($row['smtp_password_cipher']),
                'from_email'=>$row['from_email'], 'from_name'=>$row['from_name'],
            ];
        }
        return [
            'host'=>setting('WATERFRONT_SMTP_HOST'), 'port'=>(int)setting('WATERFRONT_SMTP_PORT','587'),
            'security'=>setting('WATERFRONT_SMTP_SECURITY','tls'), 'user'=>setting('WATERFRONT_SMTP_USER'),
            'password'=>setting('WATERFRONT_SMTP_PASSWORD'), 'from_email'=>setting('WATERFRONT_FROM_EMAIL'),
            'from_name'=>'The Waterfront Mom Club',
        ];
    }

    public static function mailer(array $config): PHPMailer
    {
        if (!in_array($config['security'], ['tls','ssl'], true)
            || !in_array((int)$config['port'], [465,587,2525], true)
            || (((int)$config['port'] === 465) !== ($config['security'] === 'ssl'))
            || $config['host'] === '' || $config['user'] === '' || $config['password'] === ''
            || !filter_var($config['from_email'], FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Waterfront SMTP transport is not configured safely.');
        }
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $config['host'];
        $mail->Port = (int)$config['port'];
        $mail->SMTPAuth = true;
        $mail->Username = $config['user'];
        $mail->Password = $config['password'];
        $mail->SMTPSecure = $config['security'] === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Timeout = 8;
        $mail->CharSet = 'UTF-8';
        $mail->setFrom($config['from_email'], $config['from_name']);
        return $mail;
    }

    public function saveAndTest(array $operator, array $input): void
    {
        $this->club->staffOnly($operator, true);
        self::key();
        $this->club->rate('smtp-settings', $operator['id'], 3, 3600);
        $old = $this->row();
        $host = trim((string)($input['smtp_host'] ?? ''));
        $user = trim((string)($input['smtp_user'] ?? ''));
        $fromEmail = strtolower(trim((string)($input['from_email'] ?? '')));
        $fromName = trim((string)($input['from_name'] ?? ''));
        $security = strtolower(trim((string)($input['smtp_security'] ?? '')));
        $port = filter_var($input['smtp_port'] ?? null, FILTER_VALIDATE_INT);
        $password = (string)($input['smtp_password'] ?? '');
        if ($password === '' && $old) $password = self::unseal($old['smtp_password_cipher']);
        if (strlen($host) > 255 || !filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            || strlen($user) < 1 || strlen($user) > 255 || strlen($password) < 1 || strlen($password) > 1024
            || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL) || strlen($fromEmail) > 190
            || $fromName === '' || strlen($fromName) > 120
            || !in_array($port, [465,587,2525], true)
            || !in_array($security, ['tls','ssl'], true)
            || ($port === 465) !== ($security === 'ssl')) {
            throw new ClubError('Enter valid SMTP details. Use SSL on 465 or TLS on 587/2525.');
        }
        $config = ['host'=>$host,'port'=>$port,'security'=>$security,'user'=>$user,
            'password'=>$password,'from_email'=>$fromEmail,'from_name'=>$fromName];
        try {
            if (PlayReview::enabled()) {
                if ($host !== 'smtp.example.invalid' || $password !== 'ReviewDemo') throw new RuntimeException('Invalid review fixture.');
            } elseif ($this->testSender) ($this->testSender)($config, $operator['email']);
            else {
                $mail = self::mailer($config);
                $mail->addAddress($operator['email']);
                $mail->Subject = 'Waterfront SMTP verification';
                $mail->Body = "Waterfront SMTP accepted this test. No action is required.\n";
                $mail->send();
            }
        } catch (Throwable $error) {
            error_log('Waterfront SMTP verification failed (' . get_class($error) . ').');
            throw new ClubError('SMTP test failed. Existing settings were not changed.', 409);
        }
        $now = time();
        $this->db->beginTransaction();
        try {
            $this->db->exec('DELETE FROM club_smtp_settings WHERE id=1');
            $stmt = $this->db->prepare('INSERT INTO club_smtp_settings (id,smtp_host,smtp_port,smtp_security,smtp_user,smtp_password_cipher,from_email,from_name,verified_at,updated_by,updated_at) VALUES (1,?,?,?,?,?,?,?,?,?,?)');
            $stmt->execute([$host,$port,$security,$user,self::seal($password),$fromEmail,$fromName,$now,$operator['id'],$now]);
            $this->club->audit($operator['id'], 'smtp_settings_verified', 'waterfront');
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }
}
