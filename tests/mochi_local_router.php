<?php
// Local-only browser QA harness. Not a production router or a real login.
if (getenv('MOCHI_LOCAL_E2E') !== '1' || !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1'], true)) {
    http_response_code(404);
    exit;
}
$root = dirname(__DIR__);
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/',PHP_URL_PATH);
if ($path !== '/' && is_file($root . '/public' . $path)) {
    return false;
}
$autoload = getenv('VNV_TEST_VENDOR_DIR') . '/autoload.php';
require $autoload;
spl_autoload_register(static function (string $class) use ($root): void {
    if (!str_starts_with($class,'App\\')) return;
    $file = $root . '/src/' . str_replace('\\','/',substr($class,4)) . '.php';
    if (is_file($file)) require $file;
}, true, true);
$_ENV['SITE_KEY'] = 'mochi';
$_ENV['SITE_NAME'] = 'Mochi';
$_ENV['SITE_PUBLIC_BASE_URL'] = 'http://localhost:8099';
$_ENV['SITE_BUSINESS_USER_ID'] = '2';
$_ENV['MOCHI_PAIRING_SECRET'] = str_repeat('local-test-secret-', 3);
$_ENV['DATABASE_URL'] = 'sqlite:' . getenv('MOCHI_TEST_DB_PATH');
if (!is_file(getenv('MOCHI_TEST_DB_PATH'))) {
    $db = new PDO($_ENV['DATABASE_URL']);
    $db->exec(file_get_contents(__DIR__ . '/mochi_local_schema.sql'));
}
session_start();
$remote = $path === '/mochi-play' && isset($_GET['remote']);
$tabletApi = $path === '/api/mochi/play' && (($_POST['action'] ?? '') === 'join' || ($_POST['action'] ?? '') === 'press' || ($_GET['role'] ?? '') === 'tablet');
if (!$remote && !$tabletApi) {
    $user = new \App\Entity\User(1,'Test','Parent','test@example.invalid','',null,null,null,1,null,2,[],0,'FREE','1');
    \App\Services\LoginService::setSession($user);
    $_SESSION['vnv_credentials_verified_for'] = 1;
}
$routes = [
    '/mochi-play' => $root . '/src/views/public/app/mochi-play/index.php',
    '/api/mochi/play' => $root . '/src/views/api/mochi/play/index.php',
    '/panel/mochi' => $root . '/src/views/panel/level1/mochi/index.php',
];
if (!isset($routes[$path])) {
    http_response_code(404);
    exit;
}
require $routes[$path];
