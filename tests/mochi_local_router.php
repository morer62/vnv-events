<?php
// Local-only browser QA harness. Not a production router or a real login.
if (getenv('MOCHI_LOCAL_E2E') !== '1' || !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1'], true)) {
    http_response_code(404);
    exit;
}
$root = dirname(__DIR__);
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/',PHP_URL_PATH);
if (preg_match('~^/mochi/(?:[a-z-]+\.(?:js|css)|(?:audio|games)/[a-z-]+\.(?:mp3|png))$~D',$path)
    && is_file($root . '/public' . $path)) {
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
$_ENV['SITE_PUBLIC_BASE_URL'] = 'http://localhost:' . (int)$_SERVER['SERVER_PORT'];
$_ENV['SITE_BUSINESS_USER_ID'] = '2';
$_ENV['MOCHI_PAIRING_SECRET'] = str_repeat('local-test-secret-', 3);
$_ENV['DATABASE_URL'] = 'sqlite:' . getenv('MOCHI_TEST_DB_PATH');
$_ENV['APP_URL'] = $_ENV['SITE_PUBLIC_BASE_URL'];
$_ENV['VNV_SECRET_KEY'] = bin2hex(random_bytes(32));
$_ENV['CORS_ALLOWED_ORIGINS'] = '~^http://localhost:[0-9]+$~D';
$loginFixture = getenv('MOCHI_TEST_PARENT_PASSWORD');
if (!is_file(getenv('MOCHI_TEST_DB_PATH'))) {
    $db = new PDO($_ENV['DATABASE_URL']);
    $db->exec(file_get_contents(__DIR__ . '/mochi_local_schema.sql'));
    if ($loginFixture) {
        $db->exec('CREATE TABLE users(id INTEGER PRIMARY KEY, name TEXT, lastname TEXT, email TEXT, password TEXT,
            phone TEXT,phone_validation INTEGER, membership_due_date TEXT,level INTEGER,phone_code TEXT,id_owner INTEGER,
            membership_type TEXT,is_active INTEGER,api_token TEXT,allow_chat_with_clients INTEGER);
            CREATE TABLE user_roles(user_id INTEGER, role_id INTEGER);
            CREATE TABLE user_feature_permissions(id_user INTEGER,feature_slug TEXT)');
        $query=$db->prepare("INSERT INTO users(id,name,lastname,email,password,level,id_owner,membership_type,is_active,phone,phone_validation)
            VALUES(2,'Demo','Parent','parent@example.invalid',?,1,2,'FREE',1,'',1)");
        $query->execute([password_hash($loginFixture,PASSWORD_BCRYPT)]);
    }
}
session_start();
if ($loginFixture) {
    $_GET['url']=trim($path,'/');
    (new \App\Kernel())->run();
    exit;
}
$remote = $path === '/mochi-play' && isset($_GET['remote']);
$tabletApi = $path === '/api/mochi/play' && (($_POST['action'] ?? '') === 'join' || ($_POST['action'] ?? '') === 'press' || ($_GET['role'] ?? '') === 'tablet');
$solo = ($path === '/mochi-play' && isset($_GET['solo'])) ||
    ($path === '/api/mochi/play' && (($_GET['role'] ?? '') === 'solo' || in_array($_POST['action'] ?? '', ['solo_demo','solo_input'],true)));
if (!$remote && !$tabletApi && !$solo && (empty($_SESSION['mochi_solo']) || $_SESSION['mochi_solo']['demo'])) {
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
