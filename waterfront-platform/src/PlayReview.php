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

    public static function guard(string $action, array $data): void
    {
        if (!self::enabled()) {
            if (self::isEmail($data['email'] ?? '')) throw new ClubError('Use the mobile app for review access.', 403);
            return;
        }
        if ($action === 'login' && !self::isEmail($data['email'] ?? null)) {
            throw new ClubError('Invalid review credentials.', 403);
        }
        // Keep the shared test identities reusable; never send real email, payments or invitations.
        if (in_array($action, [
            'signup','forgot','resend','reset','verify','activate-admin','activate-staff','activate-member',
            'delete','operator-invite','member-invite','member-invite-resend','operator-status','member-status',
            'user-contact-save','user-rename','sponsor-profile-save','sponsor-profile-review','service-county-save',
            'member-county','membership-path-save','membership-billing-save','membership-billing-toggle',
            'annual-membership-email','annual-membership-checkout','annual-membership-activate',
            'membership-test-link','membership-payment-link','membership-payment-verify','membership-manual-grant',
            'payment-settings-save','smtp-settings-save','smtp-key-init','publish-organizer-experience',
        ], true) || str_starts_with($action, 'payment-provider-')
            || ($action === 'host-experience-save' && (!empty($data['organizer_checkout']) || !empty($data['organizer_contact'])))) {
            throw new ClubError('This operation is unavailable in the isolated review workspace.', 403);
        }
    }
}
