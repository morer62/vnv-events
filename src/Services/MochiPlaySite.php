<?php

namespace App\Services;

use App\Entity\User;
use App\Utils\SiteContext;

final class MochiPlaySite
{
    public static function path(string $path): string
    {
        $base = rtrim((string)parse_url(SiteContext::publicBaseUrl(),PHP_URL_PATH),'/');
        return $base.'/'.ltrim($path,'/');
    }

    public static function adultId(User $user): int
    {
        return MochiFamilyService::enabled() ? (int)$user->getId() : (int)$user->getOwner();
    }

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
        if (!$user || $user->getIsActive() !== 1 || !in_array($user->getLevel(),MochiFamilyService::enabled()?[1,2]:[1],true)
            || (int)$user->getOwner() !== SiteContext::businessOwnerId()
            || (int)($_SESSION['vnv_credentials_verified_for'] ?? 0) !== (int)$user->getId()) {
            http_response_code(403);
            exit('Parent access required.');
        }
        if (MochiFamilyService::enabled() && (new MochiFamilyService())->adult((int)$user->getId())!==$user->getLevel()) {
            http_response_code(403);
            exit('Parent access required.');
        }
        return $user;
    }

    public static function csrf(): string
    {
        if (isset($_SESSION['mochi_solo']['child_id'],$_COOKIE['mochi_local'])) {
            return hash('sha256','mochi-play:'.$_COOKIE['mochi_local']);
        }
        $_SESSION['mochi_play_csrf'] ??= bin2hex(random_bytes(32));
        return $_SESSION['mochi_play_csrf'];
    }

    public static function launchSolo(int $ownerId, int $profileId): never
    {
        $user = self::requireAdmin();
        self::requireCsrf($_POST['csrf'] ?? null);
        if (self::adultId($user) !== $ownerId) throw new \DomainException('Profile unavailable.');
        self::startChild($ownerId,$profileId);
    }

    public static function startChild(int $ownerId,int $profileId): never
    {
        $token = (new MochiSoloService())->launch($ownerId,$profileId);
        $state = $_SESSION['mochi_solo'];
        // A handoff to a child is a deliberate privilege change, never a background logout.
        LoginService::logout();
        $_SESSION = ['mochi_solo'=>$state];
        session_regenerate_id(true);
        $q=(new \App\Repositories\Connection())->pdo()->prepare('SELECT username FROM users WHERE id=? AND level=5');
        $q->execute([$state['child_id']]);
        self::cookie('mochi_last_user',(string)$q->fetchColumn());
        self::cookie('mochi_local',$token);
        $destination = ($_POST['action']??'')==='solo' ? ($_POST['destination'] ?? '') : '';
        $view = in_array($destination, ['games','videos'], true) ? '&view='.$destination : '';
        header('Location: '.self::path('mochi-play?solo=1'.$view),true,303);
        exit;
    }

    public static function forgetChild(bool $explicit=true): void
    {
        foreach (['mochi_local','mochi_present','mochi_last_user'] as $name) {
            if ($name==='mochi_last_user' && !$explicit) continue;
            setcookie($name,'',[
                'expires'=>1,'path'=>$name==='mochi_present'?'/':self::path(''),
                'secure'=>true,'httponly'=>true,'samesite'=>'Strict'
            ]);
        }
    }

    public static function guardChild(array $urlViews): void
    {
        if (!MochiFamilyService::enabled()) return;
        // The public landing never receives the /learn/ session cookie.
        if (!$urlViews && session_status()!==PHP_SESSION_ACTIVE) return;
        $token=(string)($_COOKIE['mochi_local']??'');
        $child=isset($_SESSION['mochi_solo']) && !$_SESSION['mochi_solo']['demo'];
        $api=$urlViews===['api','mochi','play'];
        if ($token==='' && $api && ($child || isset($_COOKIE['mochi_present']))) {
            // A suspended WebView may make a request before its cookie store is ready.
            // Keep the device and its checkpoint intact while the player retries.
            http_response_code(503);
            header('Content-Type: application/json');
            echo '{"ok":false,"code":"device_pending"}';
            exit;
        }
        if (!$child && $token==='') {
            if (isset($_COOKIE['mochi_present'])) {
                if (session_status()!==PHP_SESSION_ACTIVE) {
                    header('Location: '.self::path('mochi-play?solo=1'),true,303);
                    exit;
                }
                $child=true;
            } elseif (!isset($_COOKIE['mochi_last_user']) || $urlViews===['login'] || session_status()!==PHP_SESSION_ACTIVE) {
                return;
            }
        }
        try {
            $child=(new MochiSoloService())->restore($token);
        } catch (\DomainException $e) {
            $child=false;
        }
        if (!$child) {
            unset($_SESSION['mochi_solo']);
            self::forgetChild(false);
            if ($api) {
                http_response_code(401);
                header('Content-Type: application/json');
                echo '{"ok":false,"code":"child_session_ended"}';
                exit;
            }
            if ($urlViews && $urlViews!==['login']) {
                header('Location: '.self::path('login'),true,303);
                exit;
            }
            return;
        }
        self::cookie('mochi_local',$token);
        if (isset($_COOKIE['mochi_last_user'])) self::cookie('mochi_last_user',$_COOKIE['mochi_last_user']);
        if ($api && ($_POST['action']??'')==='solo_demo') {
            http_response_code(409);
            exit;
        }
        if ($urlViews && $urlViews!==['mochi-play'] && !$api) {
            header('Location: '.self::path('mochi-play?solo=1'),true,303);
            exit;
        }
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
        $device=in_array($name,['mochi_local','mochi_last_user'],true) && MochiFamilyService::enabled();
        if ($name==='mochi_local' && $device) {
            // The public landing pages can detect a child without receiving the credential.
            setcookie('mochi_present','1',['expires'=>time()+MochiSoloService::DEVICE_SECONDS,
                'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
        }
        setcookie($name, $token, [
            'expires' => time() + ($device ? MochiSoloService::DEVICE_SECONDS : 3600),
            'path' => self::path(''),
            'secure' => true,
            'httponly' => true,
            'samesite' => $device ? 'Lax' : 'Strict',
        ]);
    }
}
