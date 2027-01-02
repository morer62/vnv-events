<?php
declare(strict_types=1);

use App\Services\MochiFamilyDeletion;
use App\Services\MochiFamilyService;
use App\Services\MochiFamilyVideos;
use App\Services\MochiPairingService;

if (PHP_SAPI !== 'cli') exit(1);
foreach (['Utils/SiteContext','Services/HashService','Services/MochiFamilyService','Services/MochiPairingService',
          'Services/MochiFamilyVideos','Services/MochiFamilyDeletion'] as $file) {
    require dirname(__DIR__).'/src/'.$file.'.php';
}
$dir = sys_get_temp_dir().'/mochi-delete-'.bin2hex(random_bytes(12));
$_ENV = ['SITE_KEY'=>'mochi','SITE_BUSINESS_USER_ID'=>'1','MOCHI_FAMILIES'=>'1',
    'VNV_SECRET_KEY'=>bin2hex(random_bytes(32)), 'DATABASE_URL'=>'sqlite:'.$dir.'/education.sqlite'];
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec('PRAGMA foreign_keys=ON');
foreach (['mochi_local_schema','mochi_family_schema'] as $schema) {
    $db->exec(file_get_contents(__DIR__.'/'.$schema.'.sql'));
}
$db->exec("INSERT INTO users(id,name,email,password,level,id_owner) VALUES(1,'Admin','admin@example.invalid','!',1,1)");
foreach (['family-v3','activities','module-time','free-play','persistent-play','endless-games','three-adventures',
          'rainbow-ball','missions','programs','album','dj','leap','game-levels','arcade-levels','adventure-laps',
          'flight-endless','adventure-lot-3','three-games','think-games','wardrobe','arcade-upgrade','workshop','guide-voice','flight','drawing','drawing-voice',
          'family-videos','video-approvals','video-lists','video-collections','voice-choice','video-suggestions','home-metrics','family-space','family-science','family-routines','family-talk','path'] as $migration) {
    $db->exec(file_get_contents(dirname(__DIR__).'/ops/mochi/'.$migration.'.sql'));
}
$checks = 0;
function check(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) throw new RuntimeException($label);
    $checks++;
}
function blocked(callable $operation, int $code = 0): void
{
    try { $operation(); } catch (DomainException $error) {
        check($error->getCode() === $code, 'Unexpected rejection.');
        return;
    }
    throw new RuntimeException('Expected rejection.');
}
$family = new MochiFamilyService($db);
$pairing = new MochiPairingService($db, bin2hex(random_bytes(32)));
$deletion = new MochiFamilyDeletion($db);
$password = bin2hex(random_bytes(18));
$family->register('a@example.invalid', 'A', $password, true);
$family->register('b@example.invalid', 'B', $password, true);
$a = (int)$db->query("SELECT id FROM users WHERE email='a@example.invalid'")->fetchColumn();
$b = (int)$db->query("SELECT id FROM users WHERE email='b@example.invalid'")->fetchColumn();
$childA = $pairing->createProfile($a,'Child A','en');
$childB = $pairing->createProfile($b,'Child B','es');
$childAdmin = $pairing->createProfile(1,'Admin child','en');
$loginA = $family->child($a,$childA);
$loginB = $family->child($b,$childB);
foreach ([$childA,$childB,$childAdmin] as $profile) {
    $db->exec("INSERT INTO mochi_rounds(profile_id,game,started) VALUES($profile,'reading',1)");
    $round = (int)$db->lastInsertId();
    $db->exec("INSERT INTO mochi_mission_results(round_id,number,assisted,target) VALUES($round,1,0,'sample')");
    $db->exec("INSERT INTO mochi_album(profile_id,kind,label,drawing,created_at) VALUES($profile,'paint','sample',X'01',1)");
    $db->exec("INSERT INTO mochi_experiments(profile_id,project,attempt,started) VALUES($profile,'sample',1,'2026-01-01')");
    $db->exec("INSERT INTO mochi_science_photos(profile_id,project,attempt,day,photo) VALUES($profile,'sample',1,1,X'01')");
    $db->exec("INSERT INTO mochi_play_sessions(profile_id,screen_token_hash,code_hash,code_expires_at,started_at,expires_at,device_access)
        VALUES ($profile,'session-$profile','code',0,1,2,1)");
    $session = (int)$db->lastInsertId();
    $db->exec("INSERT INTO mochi_play_events(session_id,input_id,event_type,happened_at) VALUES($session,'sample','game',1)");
}
$db->exec("INSERT INTO user_roles(user_id,role_id) VALUES($a,1),($b,1)");
$db->exec("INSERT INTO user_feature_permissions(id_user,feature_slug) VALUES($loginA,'test'),($loginB,'test')");
blocked(fn()=>$deletion->delete(1,$password));
blocked(fn()=>$deletion->delete($loginA,$password));
blocked(fn()=>$deletion->delete($a,'no'), 1004);
check((int)$db->query('SELECT attempts FROM mochi_login_limits')->fetchColumn()===1,'Failed attempts persist.');
$db->exec("UPDATE mochi_child_profiles SET owner_id=$b WHERE id=$childA");
blocked(fn()=>$deletion->delete($a,$password));
$db->exec("UPDATE mochi_child_profiles SET owner_id=$a WHERE id=$childA");
$db->exec("CREATE TRIGGER fail_delete BEFORE DELETE ON users WHEN OLD.id=$a BEGIN SELECT RAISE(ABORT,'test'); END");
try {
    $deletion->delete($a,$password);
    throw new RuntimeException('Unexpected success on failed transaction.');
} catch (PDOException) {
    check($family->child($a,$childA)===$loginA,'Failed deletion must roll back.');
}
$db->exec('DROP TRIGGER fail_delete');
$_ENV['MOCHI_FAMILIES'] = '0';
blocked(fn()=>new MochiFamilyDeletion($db));
$_ENV['MOCHI_FAMILIES'] = '1';
$_ENV['SITE_KEY'] = 'vnvevents';
blocked(fn()=>new MochiFamilyDeletion($db));
$_ENV['SITE_KEY'] = 'mochi';
check($deletion->delete($a,$password)===0,'A family without videos is removed immediately.');
blocked(fn()=>$family->adult($a));
blocked(fn()=>$family->adult($loginA));
check($family->child($b,$childB)===$loginB && $family->adult(1)===1,'Other families and admin intact.');
foreach (['mochi_mission_results','mochi_play_events','mochi_science_photos','mochi_album','mochi_rounds','mochi_play_sessions'] as $table) {
    check((int)$db->query("SELECT count(*) FROM $table")->fetchColumn()===2, "Scoped deletion: $table");
}
foreach (['mochi_adult_consents','user_roles','user_feature_permissions'] as $table) {
    check((int)$db->query("SELECT count(*) FROM $table")->fetchColumn()===1, "Scoped deletion: $table");
}
check($deletion->purgePending(time())===0,'Worker tolerates no queue.');
$video = 'family-'.bin2hex(random_bytes(8));
$path = MochiFamilyVideos::directory($video);
mkdir($path,0700,true);
file_put_contents($path.'/clip.mp4','fixture');
$db->prepare("INSERT INTO mochi_family_videos(id,owner_id,status,bytes,title,created_at,updated_at)
    VALUES(?,?,'saved',1,'sample',1,1)")->execute([$video,$b]);
$db->prepare("INSERT INTO mochi_video_suggestions(video_id,language,status,requested_at) VALUES(?,'en','queued',1)")->execute([$video]);
$db->exec("INSERT INTO mochi_video_lists(owner_id,title) VALUES($b,'sample')");
$db->prepare('INSERT INTO mochi_video_list_items(list_id,video_key,position) VALUES(?,?,1)')->execute([$db->lastInsertId(),$video]);
check($deletion->delete($b,$password)===1,'Pending video reported, not claimed as purged.');
check($deletion->purgePending(time())===0 && is_file($path.'/clip.mp4'),'Purge waits for in-flight requests.');
mkdir($path.'/unexpected');
check($deletion->purgePending(time()+3601)===0 && is_file($path.'/clip.mp4'),'Unrecognized entries block cleanup.');
check((int)$db->query('SELECT count(*) FROM mochi_media_deletion_queue')->fetchColumn()===1,'Failed media task stays queued.');
rmdir($path.'/unexpected');
check($deletion->purgePending(time()+3601)===1 && !is_dir($path),'Worker verifies removal before completing queue.');
check($deletion->purgePending(time()+3601)===0,'Worker is idempotent.');
check(!$db->query('PRAGMA foreign_key_check')->fetch(),'No broken references.');
check($family->adult(1)===1 && $family->child(1,$childAdmin)>0,'Administrator family unchanged.');
rmdir(dirname($path));
rmdir($dir);
require dirname(__DIR__).'/src/Services/MochiPlaySite.php';
require dirname(__DIR__).'/src/Services/MochiHome.php';
require dirname(__DIR__).'/src/Entity/User.php';
$_ENV['SITE_PUBLIC_BASE_URL'] = 'https://mochi.vnvevents.com/learn';
$_SERVER = ['REQUEST_METHOD'=>'GET','HTTP_HOST'=>'mochi.vnvevents.com'];
$render = static function(string $info, string $lang): string {
    $_GET = ['info'=>$info,'lang'=>$lang];
    ob_start();
    require dirname(__DIR__).'/src/views/public/auth/login/mochi-info.php';
    return ob_get_clean();
};
foreach (['en','es'] as $lang) {
    foreach (['privacy','support','delete'] as $info) {
        $page = $render($info,$lang);
        check(str_contains($page,'<html lang="'.$lang.'"') && str_contains($page,'info@vnvevents.com'), 'Localized public info.');
        check(!str_contains($page,'<form '), 'Visitors cannot perform a deletion.');
    }
    check(str_contains($page,'return=delete'), 'Guest login returns to the deletion page.');
}
foreach ([1,2] as $level) {
    $_SESSION['user'] = new \App\Entity\User(42,'Demo','','demo@example.invalid','!',null,0,null,$level,null,1,[],0,'FREE','1');
    $_SESSION['vnv_credentials_verified_for'] = 42;
    $page = $render('delete','en');
    check(str_contains($page,'name="csrf"') === ($level===2), 'Only the family adult sees a CSRF-protected form.');
    check(!str_contains($page,'name="adult_id"') && !str_contains($page,'name="user_id"'), 'No user-controlled target.');
}
echo "Mochi family deletion: $checks checks passed.\n";
