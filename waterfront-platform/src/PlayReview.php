<?php
declare(strict_types=1);

/** A separate opt-in database. A role, URL or request flag can never grant review access. */
final class PlayReview
{
    public const DOMAIN = '@waterfront-review.invalid';
    public const ROLES = ['member', 'partner', 'admin', 'staff'];
    private const PREFIX = 'f17e0ad64a58d2c9';
    private static ?string $database = null;

    public static function enabled(): bool
    {
        return self::$database !== null;
    }

    public static function isEmail(mixed $email): bool
    {
        return is_string($email) && str_ends_with(strtolower(trim($email)), self::DOMAIN);
    }

    public static function sessionToken(): string
    {
        return self::PREFIX . bin2hex(random_bytes(24));
    }

    public static function path(): string
    {
        return dirname(__DIR__) . '/var/play-review/club.sqlite';
    }

    public static function prepare(string $file): void
    {
        if (PHP_SAPI !== 'cli' || dirname($file) !== dirname(self::path()) || is_link($file)
            || !preg_match('/\Anew-[a-f0-9]{32}\.sqlite\z/D', basename($file))) {
            throw new LogicException('Review setup is CLI only.');
        }
        self::$database = $file;
    }

    public static function select(string $token, mixed $email = null): void
    {
        if (!str_starts_with(strtolower($token), self::PREFIX) && !self::isEmail($email)) return;
        $file = self::path();
        if (!is_file($file) || is_link($file) || is_link(dirname($file)) || !is_readable($file)) {
            throw new ClubError('Review access is unavailable.', 403);
        }
        self::$database = $file;
    }

    /** Never inherit production secrets, provider settings or database credentials. */
    public static function setting(string $key, string $fallback): string
    {
        return match ($key) {
            'WATERFRONT_ENV' => 'review',
            'WATERFRONT_URL' => 'https://waterfront.vnvevents.com/club',
            'WATERFRONT_DSN' => 'sqlite:' . self::$database,
            'WATERFRONT_EDITORIAL_ENABLED', 'WATERFRONT_COMMUNITY_ENABLED',
            'WATERFRONT_MEMBER_SOCIAL_ENABLED', 'WATERFRONT_MEMBERSHIP_WORKFLOW_ENABLED' => '1',
            'WATERFRONT_LIVE_CHECKOUT_ENABLED', 'WATERFRONT_TEST_CHECKOUT_ENABLED' => '0',
            default => $fallback,
        };
    }

    public static function connect(): PDO
    {
        if (!self::enabled()) throw new LogicException('No review database selected.');
        $db = new PDO('sqlite:' . self::$database, options: [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $db->exec('PRAGMA foreign_keys=ON');
        $db->exec('PRAGMA busy_timeout=4000');
        if ((int)$db->query('PRAGMA application_id')->fetchColumn() !== 0x57465239) {
            throw new RuntimeException('Invalid review database.');
        }
        $db->exec('PRAGMA max_page_count=16384');
        return $db;
    }

    /** Provision an editable example separately from the four protected sign-in identities. */
    public static function addApplicant(): void
    {
        if (PHP_SAPI !== 'cli' || !self::enabled()) throw new LogicException('Only the review CLI may add fixtures.');
        $db = self::connect();
        $email = 'applicant' . self::DOMAIN;
        $query = $db->prepare('SELECT id FROM club_users WHERE email=?');
        $query->execute([$email]);
        if ($query->fetchColumn()) return;
        $token = '';
        $club = new Club($db, static function ($to, $purpose, $value) use (&$token) { $token = $value; });
        $club->signup(['name'=>'Sample applicant','email'=>$email,'password'=>bin2hex(random_bytes(24)),
            'county'=>'Miami-Dade','program'=>'member','adult_terms'=>true]);
        $club->confirm(['token'=>$token], true);
    }

    public static function guard(string $action, array $data): void
    {
        if (!self::enabled()) {
            if (self::isEmail($data['email'] ?? '')) throw new ClubError('Use the mobile app for review access.', 403);
            return;
        }
        if ($action === 'login' && !self::isEmail($data['email'] ?? null)) {
            throw new ClubError('Invalid review credentials.', 403);
        }
        // Reviewers can edit sample records but cannot invalidate shared sign-in details.
        if (in_array($action, ['operator-status','member-status','user-contact-save','user-rename','member-county','sponsor-profile-review'], true)) {
            $id = $data['operator'] ?? $data['user'] ?? $data['member'] ?? '';
            $query = self::connect()->prepare('SELECT email FROM club_users WHERE id=?');
            $query->execute([is_string($id) ? $id : '']);
            $email = $query->fetchColumn();
            if (self::isEmail($email) && in_array(explode('@', $email, 2)[0], self::ROLES, true)) {
                throw new ClubError('Keep the shared review accounts active. Use a sample applicant instead.', 403);
            }
        }
        if (in_array($action,['operator-invite','member-invite'],true) && !self::isEmail($data['email'] ?? null)) {
            throw new ClubError('Use a fictional address ending in @waterfront-review.invalid.',403);
        }
        if ($action==='payment-provider-save' && (($data['provider_type'] ?? '') !== 'stripe'
            || ($data['environment'] ?? '') !== 'sandbox' || ($data['public_key'] ?? '') !== 'pk_test_ReviewDemo'
            || !in_array($data['secret_key'] ?? '', ['','sk_test_ReviewDemo'], true)
            || !in_array($data['webhook_secret'] ?? '', ['','whsec_ReviewDemo'], true))) {
            throw new ClubError('Use only the sample credentials printed in the review panel.',403);
        }
        if ($action==='smtp-settings-save' && (($data['smtp_host'] ?? '') !== 'smtp.example.invalid'
            || ($data['smtp_user'] ?? '') !== 'demo' || ($data['from_email'] ?? '') !== 'demo@example.invalid'
            || !in_array($data['smtp_password'] ?? '', ['','ReviewDemo'], true))) {
            throw new ClubError('Use only the sample SMTP settings printed in the review panel.',403);
        }
        // An external checkout or a mail delivery must never leave this workspace.
        if (in_array($action, [
            'signup','forgot','resend','reset','verify','activate-admin','activate-staff','activate-member',
            'delete','change-password','change-email','confirm-email','sponsor-profile-save','service-county-save','membership-path-save',
            'application-sponsor-save','application-sponsor-preferences','application-sponsor-submit','sponsor-service-save','sponsor-service-remove',
            'host-contact-save','host-contact-remove','invite-previous-guests','report-external-payment','verify-organizer-payment',
            'sponsor-publication','sponsor-follow','community-location',
            'annual-membership-email','annual-membership-checkout','annual-membership-activate',
            'annual-card-prepare','annual-card-confirm','membership-phone-payment','membership-renew-manual',
            'ticket-card-prepare','ticket-card-confirm','publish-paid-experience','club-event-message',
            'card-confirm','subscription-card-prepare','subscription-card-confirm',
            'subscription-start','subscription-manage','subscription-cancel','card-add','card-change',
            'membership-test-link','membership-payment-link','membership-payment-verify','membership-manual-grant',
            'payment-settings-save','publish-organizer-experience',
        ], true)
            || ($action === 'host-experience-save' && (!empty($data['organizer_checkout']) || !empty($data['organizer_contact'])))) {
            throw new ClubError('This operation is unavailable in the isolated review workspace.', 403);
        }
    }
}
