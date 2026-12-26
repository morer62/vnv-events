<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . '/PlayReview.php';

$root = dirname(__DIR__);
$composer = $root . '/vendor/autoload.php';
if (is_file($composer)) {
    require_once $composer;
    Dotenv\Dotenv::createImmutable($root)->safeLoad();
}

function setting(string $key, string $fallback = ''): string
{
    if (PlayReview::enabled()) return PlayReview::setting($key, $fallback);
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
    if (PlayReview::enabled()) return PlayReview::connect();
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
    if (PlayReview::enabled()) throw new ClubError('Email delivery is disabled for review.', 403);
    return SmtpSettings::mailer(SmtpSettings::transport(connectClub()));
}

function sendClubLink(string $to, string $action, string $token): void
{
    if (PlayReview::enabled()) return;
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
        'activate-staff' => 'Activate your Waterfront team account',
        'activate-member' => 'Set up your Waterfront account',
        'verify' => 'Confirm your Waterfront email',
        'confirm-email' => 'Confirm your new Waterfront sign-in email',
        default => 'Reset your Waterfront password',
    };
    $mail->Body = match ($action) {
        'activate-admin','activate-staff' => "You have been invited to join The Waterfront Mom Club team. Use this private link to set your password within one hour. Do not share it.",
        'activate-member' => "The Waterfront Mom Club invited you to set up your account. Open this private link within 24 hours to set a password and review the club terms. This does not charge you or activate a membership.",
        'confirm-email' => 'Open this link within one hour and enter this email address to confirm your new sign-in. Your current email stays active until you confirm. You will be signed out on all devices.',
        default => 'Use this link to continue with The Waterfront Mom Club:',
    } . "\n\n" . $url . "\n\nIf you did not request this, you can ignore this email.";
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
require_once __DIR__ . '/HostCrm.php';
require_once __DIR__ . '/ExperienceCalendar.php';
require_once __DIR__ . '/rich-text.php';
require_once __DIR__ . '/ServiceArea.php';
require_once __DIR__ . '/ApplicationProfiles.php';
require_once __DIR__ . '/MemberAccess.php';
require_once __DIR__ . '/MembershipRequests.php';
require_once __DIR__ . '/MembershipBilling.php';
require_once __DIR__ . '/MembershipSubscriptions.php';
require_once __DIR__ . '/ClientPaymentMethods.php';
require_once __DIR__ . '/WebsiteRequests.php';
require_once __DIR__ . '/MembershipOffers.php';
require_once __DIR__ . '/MembershipPayments.php';
require_once __DIR__ . '/ManualMembershipGrants.php';
require_once __DIR__ . '/StripeMembershipGateway.php';
require_once __DIR__ . '/EmbeddedStripe.php';
require_once __DIR__ . '/EmbeddedSquare.php';
require_once __DIR__ . '/AnnualCardPayments.php';
require_once __DIR__ . '/PaymentSettings.php';
require_once __DIR__ . '/PaymentProviders.php';
require_once __DIR__ . '/SmtpSettings.php';
require_once __DIR__ . '/Editorial.php';
require_once __DIR__ . '/Community.php';
require_once __DIR__ . '/CommunityMap.php';
require_once __DIR__ . '/MemberProfiles.php';
require_once __DIR__ . '/MemberChat.php';
require_once __DIR__ . '/SponsorPublication.php';
require_once __DIR__ . '/Sponsors.php';
require_once __DIR__ . '/Partners.php';
require_once __DIR__ . '/Crm.php';
