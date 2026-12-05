<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

if (PHP_SAPI !== 'cli' || setting('WATERFRONT_ENV') !== 'local'
    || !preg_match('~[/\\\\]waterfront-http-[^/\\\\]+[/\\\\]sandbox\.sqlite\z~', setting('WATERFRONT_DSN'))) exit(1);
$db = connectClub();
if (in_array($argv[1] ?? '', ['event-id', 'open-check-in'], true)) {
    $event = $db->query("SELECT id FROM club_experiences WHERE title='Waterfront Founding Brunch — local QA'")->fetchColumn();
    if (!$event) exit(1);
    if ($argv[1] === 'open-check-in') {
        $db->prepare("UPDATE club_experiences SET starts_at=?,ends_at=?,deadline=? WHERE id=? AND status='published'")
            ->execute([time()-600, time()+1800, time()-1200, $event]);
    }
    echo $event;
    exit;
}
if (($argv[1] ?? '') === 'join-gallery') {
    $event = $db->query("SELECT id FROM club_experiences WHERE title='QA private album'")->fetchColumn();
    $guest = $db->query("SELECT id FROM club_users WHERE email='guest@example.test' AND status='active'")->fetchColumn();
    if (!$event || !$guest) exit(1);
    $db->prepare("INSERT INTO club_reservations (id,user_id,experience_id,status,created_at,checked_in_at)
        VALUES (?,?,?,'confirmed',?,?)")->execute([Club::issueId(),$guest,$event,time()-9000,time()-7200]);
    echo $event;
    exit;
}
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
