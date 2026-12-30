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
$publicHome=in_array($request,['/','/es','/en'],true);
if (!$publicHome && (!is_string($request) || !preg_match('~^/learn(?:/([a-z0-9/-]*))?$~D',$request,$parts))) {
    http_response_code(404);
    exit;
}
if ($publicHome && !in_array($_SERVER['REQUEST_METHOD']??'GET',['GET','HEAD'],true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}
$route=trim($parts[1]??'','/');
if (!in_array($route,['','login','signup','logout','panel/mochi','mochi-play','api/mochi/play'],true)) {
    http_response_code(404);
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
// The public home must not replace an existing family cookie scoped to /learn/.
if (!$publicHome) session_start();
$_GET['url']=$route;
(new \App\Kernel())->run();
