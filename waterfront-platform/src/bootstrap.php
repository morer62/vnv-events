<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

$root = dirname(__DIR__);
$composer = $root . '/vendor/autoload.php';
if (is_file($composer)) {
    require_once $composer;
    Dotenv\Dotenv::createImmutable($root)->safeLoad();
}

function setting(string $key, string $fallback = ''): string
{
    $value = $_ENV[$key] ?? getenv($key);
    return is_string($value) && $value !== '' ? $value : $fallback;
}

function storefrontUrl(): string
{
    $url = rtrim(setting('WATERFRONT_URL'), '/');
    if (filter_var($url, FILTER_VALIDATE_URL) === false || parse_url($url, PHP_URL_USER)
        || parse_url($url, PHP_URL_QUERY) || parse_url($url, PHP_URL_FRAGMENT)
        || (setting('WATERFRONT_ENV') !== 'local' && !str_starts_with($url, 'https://'))) {
        throw new RuntimeException('Set a dedicated Waterfront HTTPS URL.');
    }
    return $url;
}

function connectClub(): PDO
{
    $dsn = setting('WATERFRONT_DSN');
    $local = setting('WATERFRONT_ENV') === 'local';
    $dedicated = preg_match('/(?:^mysql:|;)dbname=[a-z0-9_]*waterfront[a-z0-9_]*(?:;|$)/i', $dsn);
    if ($dsn === '' || (!$local && (!$dedicated || !str_starts_with($dsn, 'mysql:') || setting('WATERFRONT_DB_USER') === '' || setting('WATERFRONT_DB_PASSWORD') === ''))) {
        throw new RuntimeException('Waterfront database credentials are not configured.');
    }
    $db = new PDO($dsn, setting('WATERFRONT_DB_USER'), setting('WATERFRONT_DB_PASSWORD'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
        $db->exec('PRAGMA foreign_keys = ON');
        $db->exec('PRAGMA busy_timeout = 4000');
    } else {
        // RSVP capacity is counted after the event's write lock; read live committed rows.
        $db->exec('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');
    }
    return $db;
}

function configuredClubMailer(): PHPMailer
{
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = setting('WATERFRONT_SMTP_HOST');
    $mail->Port = (int) setting('WATERFRONT_SMTP_PORT', '587');
    $security = setting('WATERFRONT_SMTP_SECURITY', 'tls');
    if (!in_array($security, ['tls', 'ssl'], true)) {
        throw new RuntimeException('Waterfront mail must use TLS.');
    }
    $mail->SMTPSecure = $security;
    $mail->SMTPAuth = true;
    $mail->Username = setting('WATERFRONT_SMTP_USER');
    $mail->Password = setting('WATERFRONT_SMTP_PASSWORD');
    $mail->Timeout = 8;
    $mail->CharSet = 'UTF-8';
    $mail->setFrom(setting('WATERFRONT_FROM_EMAIL'), 'The Waterfront Mom Club');
    return $mail;
}

function sendClubLink(string $to, string $action, string $token): void
{
    $url = storefrontUrl() . '/index.php?' . http_build_query(['view' => $action, 'token' => $token], '', '&', PHP_QUERY_RFC3986);
    if (setting('WATERFRONT_ENV') === 'local') {
        $path = setting('WATERFRONT_CAPTURE_DIR', dirname(__DIR__) . '/var');
        if (!is_dir($path) && !mkdir($path, 0700, true) && !is_dir($path)) {
            throw new RuntimeException('Cannot create local mail capture.');
        }
        if (file_put_contents($path . '/mail.jsonl', json_encode(['to' => $to, 'url' => $url], JSON_THROW_ON_ERROR) . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
            throw new RuntimeException('Cannot write local mail capture.');
        }
        return;
    }
    $mail = configuredClubMailer();
    $mail->addAddress($to);
    $mail->Subject = match ($action) {
        'activate-admin' => 'Activate your Waterfront administrator account',
        'verify' => 'Confirm your Waterfront email',
        default => 'Reset your Waterfront password',
    };
    $mail->Body = ($action === 'activate-admin'
        ? "You have been invited to administer The Waterfront Mom Club. Use this private link to set your password within one hour. Do not share it."
        : 'Use this link to continue with The Waterfront Mom Club:') . "\n\n" . $url . "\n\nIf you did not request this, you can ignore this email.";
    $mail->send();
}

function sendClubTestEmail(string $to): void
{
    if (setting('WATERFRONT_ENV') !== 'production' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('A production Waterfront SMTP recipient is required.');
    }
    $mail = configuredClubMailer();
    $mail->addAddress($to);
    $mail->Subject = 'Waterfront email delivery test';
    $mail->Body = "This is a Waterfront transactional email test. No action is required.\n";
    $mail->send();
}

require_once dirname(__DIR__, 2) . '/src/Services/HashService.php';
require_once __DIR__ . '/IdentityRepository.php';
require_once __DIR__ . '/Club.php';
require_once __DIR__ . '/MembershipRequests.php';
require_once __DIR__ . '/MembershipOffers.php';
require_once __DIR__ . '/MembershipPayments.php';
require_once __DIR__ . '/StripeMembershipGateway.php';
require_once __DIR__ . '/PaymentSettings.php';
require_once __DIR__ . '/Editorial.php';
require_once __DIR__ . '/Community.php';
require_once __DIR__ . '/Partners.php';
