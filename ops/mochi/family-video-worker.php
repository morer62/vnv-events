<?php
declare(strict_types=1);

use App\Services\MochiVideoProcessor;

if (PHP_SAPI!=='cli') exit;
$root=dirname(__DIR__,2);
$private=dirname($root).'/private';
umask(0077);
$lock=fopen($private.'/family-video-worker.lock','c');
if (!$lock || !flock($lock,LOCK_EX|LOCK_NB)) exit;
require $root.'/vendor/autoload.php';
Dotenv\Dotenv::createImmutable($private)->safeLoad();
$_ENV['DATABASE_URL']='sqlite:'.$private.'/education.sqlite';
$db=new PDO($_ENV['DATABASE_URL']);
$db->exec('PRAGMA busy_timeout=5000');
// The existing exclusive worker lock prevents concurrent video processing during a media purge.
if (($_ENV['SITE_KEY']??'')==='mochi' && ($_ENV['MOCHI_FAMILIES']??'')==='1') {
    try {
        (new App\Services\MochiFamilyDeletion($db))->purgePending(time());
    } catch (\Throwable $error) {
        error_log('[Mochi deletion] Worker needs review: '.get_class($error));
    }
}
(new MochiVideoProcessor($db))->process();
(new App\Services\MochiVideoSuggestions($db))->process();


if ((bool)$db->query("SELECT 1 FROM sqlite_master WHERE name='mochi_seed_reminders'")->fetchColumn()) {
    (new App\Services\MochiWorkshop($db))->seedReminders();
}
