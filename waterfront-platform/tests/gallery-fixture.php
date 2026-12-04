<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

if (PHP_SAPI !== 'cli' || setting('WATERFRONT_ENV') !== 'local'
    || !preg_match('~[/\\\\]waterfront-http-[^/\\\\]+[/\\\\]sandbox\.sqlite\z~', setting('WATERFRONT_DSN'))) exit(1);
$db = connectClub();
$db->exec("UPDATE club_users SET status='active' WHERE email='test-local@example.test' AND verified_at IS NOT NULL");
$user = $db->query("SELECT id FROM club_users WHERE email='test-local@example.test' AND status='active'")->fetchColumn();
if (!$user) exit(1);
$event = Club::issueId();
$db->prepare("INSERT INTO club_experiences (id,title,description,category,location,starts_at,ends_at,deadline,capacity,status,method)
    VALUES (?,'QA private album','Disposable fixture','family','Local',?,?,?,2,'published','free')")
    ->execute([$event,time()-7200,time()-3600,time()-9000]);
$db->prepare("INSERT INTO club_reservations (id,user_id,experience_id,status,created_at,checked_in_at)
    VALUES (?,?,?,'confirmed',?,?)")->execute([Club::issueId(),$user,$event,time()-9000,time()-7200]);
$db->prepare('INSERT INTO club_galleries (experience_id,enabled) VALUES (?,1)')->execute([$event]);
echo $event;
