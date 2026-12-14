<?php
declare(strict_types=1);

namespace App\Services {
    // Loopback-only test double for the external Google CAPTCHA service.
    final class VnvProductionsFormGuard
    {
        public const WATERFRONT = 'vnv_waterfront_apply';
        public static function requireVerified(int $owner, string $action, mixed $token): float
        {
            if ($owner !== 2 || $action !== self::WATERFRONT || $token !== 'local-fixture-token') {
                throw new \DomainException('Security verification failed.');
            }
            return 1.0;
        }
    }
}

namespace {
    if (PHP_SAPI !== 'cli-server' || ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1'
        || getenv('WATERFRONT_ENV') !== 'local' || !str_starts_with(getenv('WATERFRONT_DSN') ?: '', 'sqlite:')) {
        http_response_code(404);
        exit;
    }
    $project = dirname(__DIR__, 2);
    require (getenv('WATERFRONT_QA_AUTOLOAD') ?: $project . '/vendor/autoload.php');
    spl_autoload_register(static function (string $name) use ($project): void {
        if (!str_starts_with($name, 'App\\')) return;
        $path = $project . '/src/' . str_replace('\\', '/', substr($name, 4)) . '.php';
        if (is_file($path)) require $path;
    }, true, true);
    $_ENV['APP_URL'] = 'http://' . $_SERVER['HTTP_HOST'];
    $_ENV['RECAPTCHA_SITE_KEY'] = 'local-fixture-site-key';
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if ($path === '/') {
        session_start();
        $waterfront_front_door = true;
        require $project . (($_GET['action'] ?? '') === 'apply'
            ? '/src/views/api/public/waterfront/index.php'
            : '/src/views/public/pages/vnv-events-productions/the-waterfront-mom-club/index.php');
        return;
    }
    if (in_array($path, ['/assets/waterfront/club.css','/assets/waterfront/club.js','/assets/js/vnvProductionsFormSecurity.js'], true)) {
        header('Content-Type: ' . (str_ends_with($path, '.css') ? 'text/css' : 'application/javascript'));
        readfile($project . '/public' . $path);
        return;
    }
    http_response_code(404);
}
