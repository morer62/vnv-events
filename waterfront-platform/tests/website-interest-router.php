<?php
declare(strict_types=1);

namespace App\Services {
    function file_get_contents($url, $includePath = false, $context = null) {
        if ($url === 'https://places.googleapis.com/v1/places:autocomplete') {
            return json_encode(['suggestions'=>[['placePrediction'=>['text'=>['text'=>'100 N Andrews Ave, Fort Lauderdale, FL, USA']]]]], JSON_THROW_ON_ERROR);
        }
        if (str_starts_with($url, 'https://maps.googleapis.com/maps/api/geocode/json?')) {
            parse_str(parse_url($url, PHP_URL_QUERY), $params);
            $tampa = in_array($params['address'] ?? '', ['Tampa','33602'], true);
            $components = [];
            foreach (array_replace([
                'street_number'=>['100','100'], 'route'=>['North Andrews Avenue','N Andrews Ave'],
                'locality'=>['Fort Lauderdale','Fort Lauderdale'], 'administrative_area_level_2'=>['Broward County','Broward'],
                'administrative_area_level_1'=>['Florida','FL'], 'country'=>['United States','US'],
            ], $tampa ? ['locality'=>['Tampa','Tampa'], 'administrative_area_level_2'=>['Hillsborough County','Hillsborough'],
                'postal_code'=>['33602','33602']] : []) as $type => [$long,$short]) $components[] = ['types'=>[$type], 'long_name'=>$long,'short_name'=>$short];
            return json_encode(['status'=>'OK','results'=>[[
                'address_components'=>$components,'types'=>[$tampa?'locality':'street_address'],
                'geometry'=>['location'=>$tampa?['lat'=>27.94,'lng'=>-82.46]:['lat'=>26.1237,'lng'=>-80.1441]],
            ]]], JSON_THROW_ON_ERROR);
        }
        return \file_get_contents($url,$includePath,$context);
    }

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
    $_ENV['WATERFRONT_PUBLIC_URL'] = $_ENV['APP_URL'];
    $_ENV['RECAPTCHA_SITE_KEY'] = 'local-fixture-site-key';
    $_ENV['GOOGLE_MAPS_API_KEY'] = 'local-fixture-google-key';
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (in_array($path,['/club/index.php','/club/api.php','/club/membership-access.php'],true)) {
        require $project . '/public/waterfront' . $path;
        return;
    }
    if ($path === '/club/assets.php') {
        require $project . '/public/waterfront/club/assets.php';
        return;
    }
    if ($path === '/' || $path === '/partners/') {
        session_start();
        $waterfront_front_door = true;
        $waterfront_partners_page = $path === '/partners/';
        require $project . (($_GET['action'] ?? '') === 'apply'
            ? '/src/views/api/public/waterfront/index.php'
            : '/src/views/public/pages/vnv-events-productions/the-waterfront-mom-club/' . ($waterfront_partners_page ? 'partners.php' : 'index.php'));
        return;
    }
    if (preg_match('#^/media/[a-z-]+\.(?:mp4|webp|vtt)$#D',$path) && is_file($project.'/public/waterfront'.$path)) return false;
    if (in_array($path, ['/assets/waterfront/club.css','/assets/waterfront/club.js','/assets/waterfront/phone.js','/assets/js/vnvProductionsFormSecurity.js'], true)) {
        header('Content-Type: ' . (str_ends_with($path, '.css') ? 'text/css' : 'application/javascript'));
        readfile($project . '/public' . $path);
        return;
    }
    http_response_code(404);
}
