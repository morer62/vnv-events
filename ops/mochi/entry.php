<?php
declare(strict_types=1);

// This is the only PHP file placed in the public subdirectory. The app, DB and settings stay private.
$root='/home/ophyra/mochi-education/app';
$private=dirname($root).'/private';
if (($_SERVER['HTTP_HOST']??'')!=='mochi.vnvevents.com'
    || strtolower((string)($_SERVER['HTTPS']??''))!=='on') {
    http_response_code(403);
    exit;
}
$request=parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH);
if (!is_string($request) || !preg_match('~^/learn(?:/([a-z0-9/-]*))?$~D',$request,$parts)) {
    http_response_code(404);
    exit;
}
$route=trim($parts[1]??'','/');
if (!in_array($route,['','login','logout','panel/mochi','mochi-play','api/mochi/play'],true)) {
    http_response_code(404);
    exit;
}
if ($route==='') {
    header('Cache-Control: private, no-store');
    header('X-Robots-Tag: noindex, nofollow');
    header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; base-uri 'none'");
    header('Referrer-Policy: no-referrer');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Mochi Educational</title><link rel="stylesheet" href="/learn/mochi/parents.css"></head><body class="mochi-parent"><main class="content"><section class="hero"><span class="eyebrow">Mochi Educational · VNV Events</span><h1>¿Jugamos?</h1><p>Descubre palabras en inglés con un cuento y tres retos.</p><div class="actions"><a class="button light" href="/learn/mochi-play?solo=1">Probar sin cuenta</a><a class="button outline" href="/learn/login">Acceso de adultos</a></div></section></main></body></html>';
    exit;
}
ini_set('display_errors','0');
ini_set('session.use_strict_mode','1');
ini_set('session.use_only_cookies','1');
ini_set('session.gc_maxlifetime','3600');
session_save_path($private.'/sessions');
session_name('MOCHI_EDU');
session_set_cookie_params(['lifetime'=>0,'path'=>'/learn/','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);
require $root.'/vendor/autoload.php';
\Dotenv\Dotenv::createImmutable($private)->load();
if (($_ENV['SITE_KEY']??'')!=='mochi' || ($_ENV['MOCHI_FAMILIES']??'')!=='1'
    || ($_ENV['DATABASE_URL']??'')!=='sqlite:'.$private.'/education.sqlite'
    || ($_ENV['SITE_PUBLIC_BASE_URL']??'')!=='https://mochi.vnvevents.com/learn'
    || ($_ENV['APP_URL']??'')!==$_ENV['SITE_PUBLIC_BASE_URL']) {
    http_response_code(503);
    exit;
}
session_start();
$_GET['url']=$route;
(new \App\Kernel())->run();
