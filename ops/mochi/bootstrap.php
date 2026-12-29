<?php
declare(strict_types=1);

use App\Services\HashService;
use App\Services\MochiFamilyService;
use App\Services\MochiPairingService;

if (PHP_SAPI!=='cli' || isset($_SERVER['REMOTE_ADDR'])) exit(1);
$root=dirname(__DIR__,2);
$private=dirname($root).'/private';
if (realpath($root)!=='/home/ophyra/mochi-education/app' || !is_dir($private) || is_link($private)) exit(2);
require $root.'/vendor/autoload.php';
umask(0077);
$target=$private.'/education.sqlite';
$source=dirname($root).'/backups/learn-before.sqlite';
if (file_exists($target) || file_exists($private.'/.env') || !is_file($source)) exit(3);
$legacy=new PDO('sqlite:file:'.$source.'?mode=ro');
if ($legacy->query('PRAGMA integrity_check')->fetchColumn()!=='ok') exit(4);
$old=$legacy->query('SELECT id,name,preferred_language FROM learn_profiles ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
if (array_column($old,'id')!==['christopher','vivian'] || $legacy->query('SELECT COUNT(*) FROM learn_progress')->fetchColumn()!=0) exit(5);
// The source is a completed, read-only SQLite backup, not an open live database.
$legacy=null;
if (!copy($source,$target) || hash_file('sha256',$target)!==hash_file('sha256',$source)) exit(7);
$db=new PDO('sqlite:'.$target);
$db->exec('PRAGMA foreign_keys=ON');
$_ENV=['SITE_KEY'=>'mochi','MOCHI_FAMILIES'=>'1','SITE_BUSINESS_USER_ID'=>'1',
    'SITE_NAME'=>'Mochi Educational','SITE_PUBLIC_BASE_URL'=>'https://mochi.vnvevents.com/learn',
    'APP_URL'=>'https://mochi.vnvevents.com/learn','APP_ENV'=>'production','APP_TIMEZONE'=>'America/New_York',
    'DATABASE_URL'=>'sqlite:'.$target,'VNV_SECRET_KEY'=>bin2hex(random_bytes(32)),
    'MOCHI_PAIRING_SECRET'=>bin2hex(random_bytes(32))];
$schema=file_get_contents($root.'/tests/mochi_local_schema.sql')."\n".file_get_contents($root.'/tests/mochi_family_schema.sql');
$db->exec($schema);
$credentials = [];
$db->beginTransaction();
try {
    $q=$db->prepare('INSERT INTO users(id,name,email,password,level,id_owner) VALUES(?,?,?,?,?,1)');
    foreach ([[1,'Jonathan','info@vnvevents.com'],[2,'Familia de prueba','familia-prueba@mochi.vnvevents.com']] as [$id,$name,$email]) {
        $pass=bin2hex(random_bytes(20));
        $q->execute([$id,$name,$email,HashService::hashPassword($pass),$id]);
        $credentials[]='Nivel '.$id.': '.$email."\r\nContraseña: ".$pass;
    }
    $service=new MochiFamilyService($db);
    foreach ($old as $p) {
        $id=$p['id'];
        $step=$id==='christopher'?'M1':'M3';
        $q=$db->prepare('INSERT INTO mochi_child_profiles(owner_id,display_name,language,step) VALUES(1,?,?,?)');
        $q->execute([$p['name'],$p['preferred_language'],$step]);
        $service->link(1,(int)$db->lastInsertId(),$p['name'],$id);
    }
    $q=$db->prepare("INSERT INTO mochi_child_profiles(owner_id,display_name,language,step) VALUES(2,'Demostración','es','M1')");
    $q->execute();
    $service->link(2,(int)$db->lastInsertId(),'Demostración');
    if ($db->query('PRAGMA integrity_check')->fetchColumn()!=='ok' || $db->query('PRAGMA foreign_key_check')->fetch()) {
        throw new RuntimeException('Database verification failed.');
    }
    $db->commit();
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    throw $e;
}
$env='';
foreach ($_ENV as $name=>$value) $env.=$name.'="'.$value.'"'."\n";
if (!mkdir($private.'/sessions',0700) || !file_put_contents($private.'/.env',$env,LOCK_EX)) exit(6);
chmod($private.'/.env',0600);
chmod($target,0600);
// Only the encrypted SSH channel is used for the initial credentials. Never log these values.
echo implode("\r\n\r\n",$credentials)."\r\n";
