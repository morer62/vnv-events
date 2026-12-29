<?php

namespace App\Services;

use App\Entity\User;
use App\Utils\SiteContext;

final class MochiPlaySite
{
    public static function requireSite(): void
    {
        $expectedHost = parse_url(SiteContext::publicBaseUrl(), PHP_URL_HOST);
        $requestHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
        $requestHost = preg_replace('/:\d+$/', '', $requestHost);
        if (SiteContext::siteKey() !== 'mochi' || !$expectedHost || $requestHost !== strtolower($expectedHost)
            || !isset($_ENV['SITE_BUSINESS_USER_ID']) || (int)$_ENV['SITE_BUSINESS_USER_ID'] <= 0) {
            http_response_code(404);
            exit('Not found.');
        }
        header('Cache-Control: private, no-store');
        header('X-Robots-Tag: noindex, nofollow');
        header('Referrer-Policy: no-referrer');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; connect-src 'self'; media-src 'self'; object-src 'none'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
    }

    public static function requireAdmin(): User
    {
        self::requireSite();
        if (isset($_SESSION['mochi_solo']) && !isset($_SESSION['vnv_credentials_verified_for'])) {
            http_response_code(403);
            exit('Parent access required.');
        }
        $user = LoginService::getSession();
        if (!$user || $user->getIsActive() !== 1 || $user->getLevel() !== 1 || (int)$user->getOwner() !== SiteContext::businessOwnerId()
            || (int)($_SESSION['vnv_credentials_verified_for'] ?? 0) !== (int)$user->getId()) {
            http_response_code(403);
            exit('Parent access required.');
        }
        return $user;
    }

    public static function csrf(): string
    {
        $_SESSION['mochi_play_csrf'] ??= bin2hex(random_bytes(32));
        return $_SESSION['mochi_play_csrf'];
    }

    public static function launchSolo(int $ownerId, int $profileId): never
    {
        $user = self::requireAdmin();
        self::requireCsrf($_POST['csrf'] ?? null);
        if ((int)$user->getOwner() !== $ownerId) throw new \DomainException('Profile unavailable.');
        $token = (new MochiSoloService())->launch($ownerId,$profileId);
        $state = $_SESSION['mochi_solo'];
        // A handoff to a child is a deliberate privilege change, never a background logout.
        LoginService::logout();
        $_SESSION = ['mochi_solo'=>$state];
        session_regenerate_id(true);
        self::cookie('mochi_local',$token);
        header('Location: /mochi-play?solo=1',true,303);
        exit;
    }

    public static function requireCsrf(mixed $submitted): void
    {
        if (!is_string($submitted) || !hash_equals(self::csrf(), $submitted)) {
            http_response_code(403);
            exit('Please reload and try again.');
        }
    }

    public static function cookie(string $name, string $token): void
    {
        setcookie($name, $token, [
            'expires' => time() + 3600,
            'path' => '/',
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
    }
}
