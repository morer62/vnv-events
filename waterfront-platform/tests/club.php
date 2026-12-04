<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';
require dirname(__DIR__) . '/src/actions.php';

$qaDsn = getenv('WATERFRONT_QA_MYSQL_DSN');
if ($qaDsn) {
    if (!preg_match('/\Amysql:host=127\.0\.0\.1;port=[1-9][0-9]{3,4};dbname=waterfront_qa_[a-f0-9]{12}\z/', $qaDsn)) {
        throw new RuntimeException('MySQL QA requires a disposable local Waterfront database.');
    }
    $db = new PDO($qaDsn, 'root', '', [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    if ($db->query('SHOW TABLES')->fetchColumn()) throw new RuntimeException('The QA database must be empty.');
    $db->exec('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');
    foreach (explode(';', file_get_contents(dirname(__DIR__) . '/database/schema.sql')) as $sql) {
        if (trim($sql)) $db->exec($sql . ' ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    }
} else {
    $db = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    $db->exec('PRAGMA foreign_keys=ON');
    $db->exec(file_get_contents(dirname(__DIR__) . '/database/schema.sql'));
}
$mail = [];
$club = new Club($db, static function ($email, $purpose, $token) use (&$mail): void { $mail[$email][$purpose] = $token; });
$checks = 0;
$assert = function (bool $condition, string $name) use (&$checks): void {
    if (!$condition) throw new RuntimeException('FAIL: ' . $name);
    echo "PASS $name\n";
    $checks++;
};
$deny = function (Closure $operation, int $status, string $name) use ($assert): void {
    try { $operation(); } catch (ClubError $error) { $assert($error->status === $status, $name); return; }
    $assert(false, $name);
};
$goodPassword = 'a long QA phrase 79';
$account = fn(string $tag) => ['email'=>$tag.'@example.test', 'name'=>ucfirst($tag), 'password'=>$goodPassword, 'adult_terms'=>true];
$adminInfo = $account('admin');
$deny(fn() => $club->signup(array_replace($adminInfo, ['adult_terms'=>false])), 422, 'explicit adult and terms checkbox required');
$deny(fn() => $club->signup(array_replace($adminInfo, ['password'=>'short'])), 422, 'minimum password length');
$create = function (string $tag, string $role = 'member') use ($db,$club,&$mail,$account): array {
    $info = $account($tag);
    $club->signup($info);
    $club->confirm(['token'=>$mail[$info['email']]['verify']], true);
    if ($role !== 'member') {
        $stmt = $db->prepare("UPDATE club_users SET role=?,status='active' WHERE email=?");
        $stmt->execute([$role, $info['email']]);
    }
    return $club->login($info);
};
$adminSession = $create('admin','admin');
$admin = $club->user($adminSession['token']);
$a = $account('alba');
$club->signup($a);
$deny(fn() => $club->login($a), 403, 'login blocked until mailbox confirmation');
$firstEmail = $mail[$a['email']]['verify'];
$club->signup(array_replace($a, ['name'=>'Attempted overwrite']));
$assert($mail[$a['email']]['verify'] === $firstEmail, 'duplicate signup cannot overwrite account or token');
$club->recovery($a, true);
$assert($mail[$a['email']]['verify'] !== $firstEmail, 'verification resend produces fresh link');
$club->confirm(['token'=>$mail[$a['email']]['verify']],true);
$deny(fn() => $club->confirm(['token'=>$firstEmail],true), 422, 'verification links cannot be replayed');
$created = $club->login($a);
$alba = $club->user($created['token']);
$assert($alba['status'] === 'pending' && $alba['name'] === 'Alba', 'new club account requires administrator approval');
$assert(!isset(Club::profile($alba)['password_hash']), 'auth data excluded from API profile');
$deny(fn() => $club->applicants($alba),403,'members cannot access the admin directory');
$staffSession = $create('staff','staff');
$staff = $club->user($staffSession['token']);
$deny(fn() => $club->applicants($staff),403,'staff cannot access the admin directory');
$time = new DateTimeImmutable('now', new DateTimeZone('America/New_York'));
$club->newExperience($admin, [
    'title'=>'QA zero-priced brunch','category'=>'family','description'=>'Local-only fixture.',
    'location'=>'South Florida','capacity'=>1,'starts'=>$time->modify('+90 minutes')->format('Y-m-d\TH:i'),
    'ends'=>$time->modify('+4 hours')->format('Y-m-d\TH:i'),'deadline'=>$time->modify('+60 minutes')->format('Y-m-d\TH:i'),
]);
$event = $club->staffEvents($admin)[0]['id'];
$assert($club->experiences() === [], 'draft is not discoverable');
$club->publishExperience($admin,$event,true);
$assert(count($club->experiences()) === 1, 'admin publishes a free experience');
$deny(fn() => $club->reserve($alba,$event),403,'unapproved member cannot reserve');
$club->setMember($admin,$alba['id'],'active');
$alba = $club->user($created['token']);
$bSession = $create('beatriz');
$bea = $club->user($bSession['token']);
$club->setMember($admin,$bea['id'],'active');
$bea = $club->user($bSession['token']);
$assert($club->reserve($alba,$event) === 'confirmed', 'approved member gets free RSVP');
$assert($club->reserve($alba,$event) === 'confirmed' && count($club->myExperiences($alba))===1, 'duplicate RSVP is idempotent');
$assert($club->reserve($bea,$event) === 'waitlist', 'capacity sends next member to waitlist');
$deny(fn() => $club->roster($staff,$event),403,'unassigned staff cannot see attendees');
$db->prepare('INSERT INTO club_staff_assignments (user_id,experience_id) VALUES (?,?)')->execute([$staff['id'],$event]);
$assert(count($club->roster($staff,$event))===1 && !isset($club->roster($staff,$event)[0]['email']), 'assigned staff sees minimal roster');
$club->cancel($alba,$event);
$assert($club->myExperiences($bea)[0]['status'] === 'confirmed', 'reservation cancellation promotes oldest eligible waiting guest');
$ref = $club->myExperiences($bea)[0]['id'];
$deny(fn() => $club->checkIn($alba,$event,$ref),403,'member cannot use staff check-in');
$club->checkIn($staff,$event,$ref);
$deny(fn() => $club->checkIn($staff,$event,$ref),409,'duplicate check-in rejected');
$assert((int)$db->query("SELECT COUNT(*) FROM club_audit WHERE action='free_rsvp_checkin'")->fetchColumn()===1,'check-in audited once');
$assert($club->myExperiences($alba)[0]['id'] !== $ref, 'reservation views scoped to the signed-in member');
$assert(in_array('waitlist_promoted', array_column($club->notices($bea),'kind'),true),'waiting list promotion creates a private update');
$deny(fn() => $club->invite($staff,$alba['id'],$event),403,'only club admin can issue complimentary invitations');
$deny(fn() => $club->invite($admin,$alba['id'],$event),409,'invitation cannot oversell a full experience');
$club->newExperience($admin, [
    'title'=>'QA complimentary experience','category'=>'mom-kids','description'=>'Local-only fixture.',
    'location'=>'South Florida','capacity'=>1,'starts'=>$time->modify('+2 days')->format('Y-m-d\TH:i'),
    'ends'=>$time->modify('+2 days +2 hours')->format('Y-m-d\TH:i'),'deadline'=>$time->modify('+1 day')->format('Y-m-d\TH:i'),
]);
$inviteEvent = $club->staffEvents($admin)[0]['id'];
$club->publishExperience($admin,$inviteEvent,true);
$club->invite($admin,$alba['id'],$inviteEvent);
$club->invite($admin,$alba['id'],$inviteEvent);
$assert(count(array_filter($club->notices($alba), fn($n) => $n['kind']==='club_invitation')) === 1,'issuing same invitation twice creates one notice');
$assert($club->reserve($bea,$inviteEvent)==='waitlist','complimentary invitation holds one spot');
$assert($club->reserve($alba,$inviteEvent)==='confirmed','approved member can accept held complimentary invitation');
$club->readNotices($alba);
$assert(!in_array(null,array_column($club->notices($alba),'read_at'),true) && in_array(null,array_column($club->notices($bea),'read_at'),true),'notification read status is private');
$club->publishExperience($admin,$inviteEvent,false);
$assert($club->myExperiences($alba)[0]['status']==='cancelled' && in_array('experience_cancelled',array_column($club->notices($bea),'kind'),true),'event cancellation updates reservations and inbox');

$tip = Editorial::today(new DateTimeImmutable('2026-12-04T04:59:00Z'));
$assert($tip['date'] === '2026-12-03','daily tip uses Eastern date, not UTC');
$key = Editorial::today()['id'];
$club->mark($alba,$key,true);
$club->mark($alba,$key,true);
$assert($club->marks($alba)===[$key] && !$club->marks($bea), 'daily tip checkbox persists only for current user');
$club->mark($alba,$key,false);
$assert(!$club->marks($alba), 'daily tip can be unchecked');
$assert(!array_diff(array_keys(Club::CATEGORIES),array_column(Editorial::activities(),'category')), 'all three editorial categories have activities');

$club->recovery($a,false);
$reset = $mail[$a['email']]['reset'];
$club->confirm(['token'=>$reset,'password'=>'new QA password 2030'],false);
$assert($club->user($created['token']) === null,'password reset revokes previous sessions');
$deny(fn() => $club->confirm(['token'=>$reset,'password'=>'new QA password 2030'],false),422,'reset link is single use');
$updated = array_replace($a,['password'=>'new QA password 2030']);
$newToken = $club->login($updated)['token'];
$alba = $club->user($newToken);
$deny(fn() => $club->deleteAccount($alba,$a['password']),403,'account deletion requires current password');
$club->mark($alba,$key,true);
$club->deleteAccount($alba,$updated['password']);
$assert(!$club->user($newToken) && !$club->myExperiences($alba) && !$club->marks($alba),'deletion clears session, reservations and preferences');
$club->setMember($admin,$bea['id'],'suspended');
$assert(!$club->user($bSession['token']), 'suspension revokes active sessions');
$club->rate('test','fixture',1,60);
$deny(fn() => $club->rate('test','fixture',1,60),429,'database rate limiter enforces quota');
echo "$checks checks passed.\n";
