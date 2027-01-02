<?php
// Local-only browser QA harness. Not a production router or a real login.
if (getenv('MOCHI_LOCAL_E2E') !== '1' || !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1'], true)) {
    http_response_code(404);
    exit;
}
$root = dirname(__DIR__);
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/',PHP_URL_PATH);
if (getenv('MOCHI_TEST_SPEECH_DIR') && preg_match('~^/mochi/speech-v1/(worker\.js|(?:es|en)\.tar\.gz)$~D',$path,$matches)) {
    if ($matches[1]==='worker.js') {
        header('Content-Type: application/javascript');
        header("Content-Security-Policy: default-src 'none'; script-src 'unsafe-eval'; connect-src 'self'");
    } else header('Content-Type: application/gzip');
    readfile(getenv('MOCHI_TEST_SPEECH_DIR').'/'.$matches[1]);
    exit;
}
if (preg_match('~^/(?:manifest\.webmanifest|mochi-(?:worker|pwa)\.js|(?:mochi-(?:192|512|maskable-512)|apple-touch-icon)\.png)$~D',$path)) {
    header('Content-Type: '.match(pathinfo($path,PATHINFO_EXTENSION)) {
        'webmanifest'=>'application/manifest+json', 'js'=>'application/javascript', default=>'image/png'
    });
    readfile($root.'/ops/mochi/pwa'.$path);
    exit;
}
if (preg_match('~^/mochi/videos/(?:episode-[0-9]+-[01]|semana-[1-7]|animales(?:-muestra)?)\.mp4$~D',$path)) {http_response_code(403);exit;}
if (preg_match('~^/(?:mochi/(?:[a-z-]+\.woff2|art/[a-z0-9-]+\.(?:webp|png))|mochi/(?:voces(?:-(?:coral|shimmer|cedar))?\.json|[a-z-]+\.(?:js|css|png)|(?:audio|games)/[a-z0-9-]+\.(?:mp3|png)|videos/[a-z0-9-]+\.(?:mp4|png|vtt))|template/css/app\.css|assets/css/vnv-panel\.css)$~D',$path)
    && is_file($root . '/public' . $path)) {
    return false;
}
if (getenv('MOCHI_TEST_FAMILIES') === '1' && preg_match('~^/mochi/(?:videos/)?([a-z0-9-]+\.(?:mp4|png|vtt))$~D',$path,$matches)) {
    $file=$root.'/artifacts/mochi/studio/family-media/'.$matches[1];
    if (preg_match('/^episode-[0-9]+-[01]\.mp4$/D',$matches[1])) $file=$root.'/artifacts/mochi/studio/episodes/'.$matches[1];
    if (is_file($file)) {
        header('Content-Type: '.match(pathinfo($file,PATHINFO_EXTENSION)){'mp4'=>'video/mp4','vtt'=>'text/vtt',default=>'image/png'});
        $length=filesize($file);
        $start=0;
        $end=$length-1;
        header('Accept-Ranges: bytes');
        if (preg_match('/^bytes=(\d+)-(\d*)$/', $_SERVER['HTTP_RANGE']??'', $range)) {
            $start=(int)$range[1];
            $end=$range[2]===''?$end:min($end,(int)$range[2]);
            if ($start>$end) { http_response_code(416); exit; }
            http_response_code(206);
            header("Content-Range: bytes $start-$end/$length");
        }
        header('Content-Length: '.($end-$start+1));
        $stream=fopen($file,'rb');
        fseek($stream,$start);
        while($start<=$end && !feof($stream)) {
            $bytes=fread($stream,min(65536,$end-$start+1));
            echo $bytes;
            $start+=strlen($bytes);
        }
        fclose($stream);
        exit;
    }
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
$_ENV['VNV_SECRET_KEY'] = hash('sha256', (string)getenv('MOCHI_TEST_DB_PATH'));
if (getenv('MOCHI_TEST_FAMILIES') === '1') $_ENV['MOCHI_FAMILIES'] = '1';
$_ENV['CORS_ALLOWED_ORIGINS'] = '~^http://localhost:[0-9]+$~D';
$loginFixture = getenv('MOCHI_TEST_PARENT_PASSWORD');
if (!is_file(getenv('MOCHI_TEST_DB_PATH'))) {
    $db = new PDO($_ENV['DATABASE_URL']);
    $db->exec(file_get_contents(__DIR__ . '/mochi_local_schema.sql'));
    if ($loginFixture) {
        if (getenv('MOCHI_TEST_FAMILIES') === '1') {
            $db->exec(file_get_contents(__DIR__.'/mochi_family_schema.sql'));
        } else $db->exec('CREATE TABLE users(id INTEGER PRIMARY KEY, name TEXT, lastname TEXT, email TEXT, password TEXT,
            phone TEXT,phone_validation INTEGER, membership_due_date TEXT,level INTEGER,phone_code TEXT,id_owner INTEGER,
            membership_type TEXT,is_active INTEGER,api_token TEXT,allow_chat_with_clients INTEGER);
            CREATE TABLE user_roles(user_id INTEGER, role_id INTEGER);
            CREATE TABLE user_feature_permissions(id_user INTEGER,feature_slug TEXT)');
        $query=$db->prepare("INSERT INTO users(id,name,lastname,email,password,level,id_owner,membership_type,is_active,phone,phone_validation)
            VALUES(2,'Demo','Parent','parent@example.invalid',?,1,2,'FREE',1,'',1)");
        $query->execute([password_hash($loginFixture,PASSWORD_BCRYPT)]);
        if (getenv('MOCHI_TEST_FAMILIES') === '1') {
            $db->exec(file_get_contents($root.'/ops/mochi/family-v3.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/activities.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/module-time.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/free-play.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/persistent-play.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/endless-games.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/three-adventures.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/rainbow-ball.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/missions.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/programs.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/album.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/dj.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/leap.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/game-levels.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/arcade-levels.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/adventure-laps.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/flight-endless.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/adventure-lot-3.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/three-games.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/think-games.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/wardrobe.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/arcade-upgrade.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/workshop.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/guide-voice.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/flight.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/drawing.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/drawing-voice.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/family-videos.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/video-approvals.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/video-lists.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/video-collections.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/voice-choice.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/video-suggestions.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/family-space.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/family-talk.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/path.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/family-routines.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/family-science.sql'));
            $db->exec(file_get_contents($root.'/ops/mochi/home-metrics.sql'));
        }
    }
}
session_start();
if ($loginFixture) {
    $_GET['url']=in_array($path,['/es','/en'],true)?'':trim($path,'/');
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
