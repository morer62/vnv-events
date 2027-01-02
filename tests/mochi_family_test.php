<?php
declare(strict_types=1);

use App\Services\MochiFamilyService;
use App\Services\MochiFamilyVideos;
use App\Services\MochiPairingService;
use App\Services\MochiParentService;
use App\Services\MochiSoloService;

foreach (['Utils/SiteContext', 'Services/HashService', 'Services/LoginService', 'Services/MochiFamilyService', 'Services/MochiLesson',
    'Services/MochiAlbum','Services/MochiDrawings','Services/MochiDrawingTemplates','Services/MochiPrograms','Services/MochiFamilyVideos','Services/MochiVideoSuggestions','Services/MochiActivities','Services/MochiGameLevels','Services/MochiMissions','Services/MochiChallenges','Services/MochiTimeService','Services/MochiParentService', 'Services/MochiPairingService', 'Services/MochiPlayEngine',
    'Services/MochiPath','Services/MochiPathActivities','Services/MochiTalk','Services/MochiRoutines','Services/MochiWorkshop','Services/MochiFamilyDeletion','Services/MochiSoloService'] as $file) {
    require dirname(__DIR__) . '/src/' . $file . '.php';
}

$_ENV = ['SITE_KEY' => 'mochi', 'SITE_BUSINESS_USER_ID' => '1', 'MOCHI_FAMILIES' => '1'];
$_ENV['VNV_SECRET_KEY'] = bin2hex(random_bytes(32));
session_start();
$_SESSION = [];
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec('PRAGMA foreign_keys = ON');
$db->exec(file_get_contents(__DIR__ . '/mochi_local_schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/mochi_family_schema.sql'));
$family = new MochiFamilyService($db);
$pairing = new MochiPairingService($db, bin2hex(random_bytes(32)));
$parent = new MochiParentService($db);
$solo = new MochiSoloService();
(new ReflectionProperty($solo, 'db'))->setValue($solo, $db);

$checks = 0;
function check(bool $passed, string $message): void
{
    global $checks;
    if (!$passed) {
        throw new RuntimeException($message);
    }
    $checks++;
}

function blocked(callable $action, string $message): void
{
    try {
        $action();
    } catch (DomainException) {
        check(true, $message);
        return;
    }
    throw new RuntimeException('Unexpected authorization: ' . $message);
}

function user(PDO $db, string $email): array
{
    $query = $db->prepare('SELECT * FROM users WHERE email=?');
    $query->execute([$email]);
    $row = $query->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        throw new RuntimeException('Expected a registered user.');
    }
    return $row;
}

$admin = 1;
$db->prepare("INSERT INTO users(id,name,email,password,level,id_owner) VALUES(1,'Admin','admin@example.invalid',?,1,1)")
    ->execute([password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT)]);
$firstEmail = 'family-a@example.invalid';
$secondEmail = 'family-b@example.invalid';
$passA = bin2hex(random_bytes(16)) . 'Az!';
$passB = bin2hex(random_bytes(16)) . 'Az!';
$next = bin2hex(random_bytes(16)) . 'Az!';
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/family-v3.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/activities.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/module-time.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/free-play.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/persistent-play.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/endless-games.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/three-adventures.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/rainbow-ball.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/missions.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/programs.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/album.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/dj.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/leap.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/game-levels.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/arcade-levels.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/adventure-laps.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/flight-endless.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/adventure-lot-3.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/three-games.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/think-games.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/wardrobe.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/arcade-upgrade.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/workshop.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/guide-voice.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/flight.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/drawing.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/drawing-voice.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/family-videos.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/video-approvals.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/video-lists.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/video-collections.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/voice-choice.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/video-suggestions.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/family-space.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/family-talk.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/path.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/family-routines.sql'));
$db->exec(file_get_contents(__DIR__.'/../ops/mochi/family-science.sql'));
blocked(fn() => $family->register($firstEmail, 'Adult A', 'short', true), 'Short password');
blocked(fn() => $family->register($firstEmail, 'Adult A', str_repeat('x', 73), true), 'Oversized password');
$family->register($firstEmail, 'Adult A', $passA, true);
$family->register($secondEmail, 'Adult B', $passB, true);
$openEmail = 'family-open@example.invalid';
blocked(fn() => $family->register($openEmail, 'Adult C', $passB), 'Open registration requires adult consent');
blocked(fn() => $family->register($openEmail, 'Adult C', str_repeat(' ', 12), true), 'Blank password');
blocked(fn() => $family->register($openEmail, 'Adult C', str_repeat('é', 7), true), 'Seven characters are too short even when they occupy more bytes');
blocked(fn() => $family->register('admin@example.invalid', 'Adult C', $passB, true), 'Cannot overwrite administrator');
$_ENV['MOCHI_FAMILIES'] = '0';
blocked(fn() => $family->register($openEmail, 'Adult C', $passB, true), 'Registration disabled outside families');
$_ENV['MOCHI_FAMILIES'] = '1';
$openPassword = bin2hex(random_bytes(4));
$family->register('  ' . strtoupper($openEmail) . '  ', 'Adult C', $openPassword, true);
$openAdult = user($db, $openEmail);
check((int)$openAdult['level'] === 2 && (int)$openAdult['id_owner'] === $admin, 'Public registration creates only a tenant adult');
check(password_verify($openPassword, $openAdult['password']) && $openAdult['api_token'] === null, 'Open registration hashes an eight-character password and issues no token');
check($parent->profiles((int)$openAdult['id']) === [], 'New family starts with no profiles');
blocked(fn() => $family->register(strtoupper($openEmail), 'Adult C', $passA, true), 'Duplicate public signup rejected');
$consents = $db->query('SELECT adult_id,accepted_at,version FROM mochi_adult_consents ORDER BY adult_id')->fetchAll(PDO::FETCH_ASSOC);
check(count($consents) === 3, 'Only successful signups have consent records');
foreach ($consents as $consent) {
    check($consent['version'] === 'family-v1' && (int)$consent['accepted_at'] > 0, 'Versioned consent recorded');
    check($family->adult((int)$consent['adult_id']) === 2, 'Consent belongs to an adult account');
}
$db->exec("CREATE TRIGGER refuse_consent BEFORE INSERT ON mochi_adult_consents BEGIN SELECT RAISE(ABORT,'refused'); END");
blocked(fn() => $family->register('rollback@example.invalid', 'Adult D', $passA, true), 'Consent insertion is mandatory');
check((int)$db->query("SELECT COUNT(*) FROM users WHERE email='rollback@example.invalid'")->fetchColumn() === 0, 'Failed consent rolls back user');
$db->exec('DROP TRIGGER refuse_consent');
for ($attempt = 0; $attempt < 15; $attempt++) $family->limitLogin('192.0.2.1');
blocked(fn() => $family->limitLogin('192.0.2.1'), 'Repeated signup/login requests are throttled');
$family->limitLogin('192.0.2.2');
check((int)$db->query('SELECT COUNT(*) FROM mochi_login_limits')->fetchColumn() === 2, 'Separate source limits');
$db->exec('UPDATE mochi_login_limits SET expires_at=0');
$family->limitLogin('192.0.2.1');
check((int)$db->query('SELECT attempts FROM mochi_login_limits')->fetchColumn() === 1, 'Throttling expires');
$adultA = user($db, $firstEmail);
$adultB = user($db, $secondEmail);
$a = (int)$adultA['id'];
$b = (int)$adultB['id'];
check($a !== $b && (int)$adultA['level'] === 2 && (int)$adultB['level'] === 2, 'Two separate level 2 parents');
check((int)$adultA['id_owner'] === $admin && (int)$adultB['id_owner'] === $admin, 'Shared tenant');
check(password_verify($passA, $adultA['password']) && password_verify($passB, $adultB['password']), 'Passwords hashed');
blocked(fn() => $family->changePassword($a, $passB, $next), 'Wrong current password');
blocked(fn() => $family->changePassword($a, $passA, $openPassword), 'Existing accounts retain their password change policy');
$family->changePassword($a, $passA, $next);
check(password_verify($next, user($db, $firstEmail)['password']), 'New password works');
check(!password_verify($passA, user($db, $firstEmail)['password']), 'Old password revoked');
check(password_verify($passB, user($db, $secondEmail)['password']), 'Other account unchanged');

$profileA = $pairing->createProfile($a, 'Child A', 'en');
$profileB = $pairing->createProfile($b, 'Child B', 'es');
$membership = $db->prepare('SELECT adult_id,child_id FROM mochi_family_members WHERE profile_id=?');
$children = [];
foreach ([$profileA => $a, $profileB => $b] as $profile => $adult) {
    $membership->execute([$profile]);
    $rows = $membership->fetchAll(PDO::FETCH_ASSOC);
    check(count($rows) === 1 && (int)$rows[0]['adult_id'] === $adult, 'Profile automatically bound to its parent');
    $children[] = (int)$rows[0]['child_id'];
}
check($children[0] > 0 && $children[1] > 0 && $children[0] !== $children[1], 'Different child identities');
check(!array_intersect($children, [$admin, $a, $b]), 'Children are not adult accounts');
foreach ($children as $child) {
    $row = $db->query('SELECT level,id_owner,email,api_token FROM users WHERE id=' . $child)->fetch(PDO::FETCH_ASSOC);
    check((int)$row['level'] === 5 && (int)$row['id_owner'] === $admin, 'Level 5 child belongs to shared tenant');
    check($row['email'] === null && $row['api_token'] === null, 'Child has no direct login');
    blocked(fn() => $family->families($child), 'Child cannot open the family directory');
    blocked(fn() => $family->changePassword($child, $passA, $next), 'Child cannot change password');
    blocked(fn() => $pairing->createProfile($child, 'Child of child', 'en'), 'Child cannot create a profile');
    check($pairing->profiles($child) === [], 'Failed child creation rolled back');
    blocked(fn() => $solo->launch($child, $profileA), 'Child cannot launch its own screen directly');
}
check($parent->profiles($admin) === [], 'Tenant account does not inherit family profiles');
$kidPassword=bin2hex(random_bytes(2));
blocked(fn()=>$family->updateChildLogin($a,$profileA,'child.a','abc'), 'Three characters are too short');
$family->updateChildLogin($a,$profileA,'child.a',$kidPassword);
check($family->childLogin('CHILD.A',$kidPassword)===[$a,$profileA], 'Child gets the original profile by username');
blocked(fn()=>$family->updateChildLogin($b,$profileB,'child.a',$kidPassword), 'Duplicate child username');
blocked(fn()=>$family->updateChildLogin($b,$profileA,'child.b',$kidPassword), 'Other family cannot set password');
blocked(fn()=>$family->childLogin('child.a',$passA), 'Child password differs from the parent password');
$family->updateChildLogin($a,$profileA,'child.a',$next);
blocked(fn()=>$family->childLogin('child.a',$kidPassword), 'Password change invalidates old credentials');
check($family->childLogin('child.a',$next)===[$a,$profileA], 'New child password works');
blocked(fn()=>$family->confirmAdult($a,$passB), 'Unrelated adult cannot authorize exit');
$family->confirmAdult($a,$next);
blocked(fn()=>$family->families($a), 'Only level 1 can list families');
check(count($family->families($admin))===4, 'Level 1 sees all adults');
$family->setActive($admin,$a,false);
blocked(fn()=>$family->childLogin('child.a',$next), 'Paused family cannot log in');
$family->setActive($admin,$a,true);
check($family->childLogin('child.a',$next)===[$a,$profileA], 'Family activation preserves the child login');
blocked(fn() => $parent->learning($admin, $profileA), 'Tenant account cannot read a different family');
blocked(fn() => $solo->launch($admin, $profileA), 'Tenant account cannot launch a different family');

foreach ([[$a, $profileA, $profileB], [$b, $profileB, $profileA]] as [$adult, $mine, $other]) {
    foreach ([$pairing, $parent] as $service) {
        $ids = array_map('intval', array_column($service->profiles($adult), 'id'));
        check($ids === [$mine], 'Only own profile listed');
    }
    blocked(fn() => $parent->report($adult, $other, 0, time()), 'Cannot download another family report');
    blocked(fn() => $parent->learning($adult, $other), 'Cannot read another family activity');
    blocked(fn() => $family->child($adult, $other), 'Cannot resolve another child identity');
    blocked(fn() => $pairing->openScreen($adult, $other), 'Cannot pair a different family');
    blocked(fn() => $solo->launch($adult, $other), 'Cannot launch a different family lesson');
    blocked(fn() => $parent->saveProfile($adult, $other, [
        'display_name' => 'Unauthorised edit', 'language' => 'en', 'step' => 'M1',
        'session_minutes' => 15, 'brightness' => 80, 'motion' => 80, 'volume' => 70, 'hint_fade_after' => 5,
    ]), 'Cannot edit another family profile');
}

$tokenA = $solo->launch($a, $profileA);
$contextA = $_SESSION;
$_SESSION = [];
$tokenB = $solo->launch($b, $profileB);
$contextB = $_SESSION;
check($tokenA !== $tokenB, 'Different screen tokens');
check($solo->state($tokenB)['language'] === 'es', 'Correct profile launched');
blocked(fn() => $solo->state($tokenA), 'Token alone cannot cross family context');
$_SESSION = $contextA;
check($solo->state($tokenA)['language'] === 'en', 'First family still active');
blocked(fn()=>$family->setProfileLanguage($b,$a,$profileA,'es'), 'A different parent cannot change a child’s language');
blocked(fn()=>$family->setProfileLanguage($admin,$b,$profileA,'es'), 'The selected child must belong to the selected family');
blocked(fn()=>$family->setProfileLanguage($admin,$a,$profileA,'de'), 'Unsupported languages are rejected');
$family->setProfileLanguage($admin,$a,$profileA,'es');
check($solo->restore($tokenA) && $_SESSION['mochi_solo']['language']==='es', 'Device keeps its session and reads the new language');
check($solo->state($tokenA)['lesson']['title']==='La merienda', 'Activity language follows the profile');
$family->setProfileLanguage($a,$a,$profileA,'en');
check($solo->state($tokenA)['language']==='en', 'A parent can switch the same profile back');
check(MochiFamilyVideos::familyWord('Dad','es')==='papá' && MochiFamilyVideos::familyWord('Mamá','en')==='mom'
    && MochiFamilyVideos::familyWord('Lulu','en')==='Lulu', 'Only built-in relationship labels are translated');
$db->exec("UPDATE mochi_play_sessions SET expires_at=1 WHERE profile_id=".$profileA);
$_SESSION=[];
check($solo->restore($tokenA), 'A registered device survives an expired timestamp and missing PHP session');
check($solo->state($tokenA)['status']==='ACTIVE', 'The new session restores the same child');
check((int)$db->query("SELECT expires_at FROM mochi_play_sessions WHERE profile_id=".$profileA)->fetchColumn()>time(),
    'The device lifetime is renewed');
blocked(fn() => $solo->state($tokenB), 'Second family token rejected');
$liveA = $parent->live($a);
$liveB = $parent->live($b);
check(count($liveA) === 1 && (int)$liveA[0]['profile_id'] === $profileA, 'First family session list');
check(count($liveB) === 1 && (int)$liveB[0]['profile_id'] === $profileB, 'Second family session list');
$sessionA = (int)$liveA[0]['id'];
$sessionB = (int)$liveB[0]['id'];
blocked(fn() => $parent->control($b, $sessionA, 'pause'), 'Another parent cannot pause');
blocked(fn() => $parent->control($a, $sessionB, 'end'), 'Another parent cannot end');
blocked(fn() => $solo->launch($b, $profileA), 'Another parent cannot replace a running session');
check($solo->state($tokenA)['status'] === 'ACTIVE', 'Denied actions did not mutate session');
$parent->control($a, $sessionA, 'pause');
check($solo->state($tokenA)['status'] === 'PAUSED', 'Parent paused own session');
blocked(fn() => $parent->control($b, $sessionA, 'resume'), 'Another parent cannot resume');
$parent->control($a, $sessionA, 'resume');
check($solo->state($tokenA)['status'] === 'ACTIVE', 'Parent resumed own session');

foreach (['lesson', 'next', 'apple'] as $key) {
    $solo->input($tokenA, $key, $solo->state($tokenA)['revision'], bin2hex(random_bytes(18)));
}
check($parent->learning($a, $profileA)['attempts'] === 1, 'First family activity recorded');
check($parent->learning($b, $profileB)['attempts'] === 0, 'Activity does not leak between families');
$from = time() - 3600;
$to = time() + 3600;
$reportA = $parent->report($a, $profileA, $from, $to);
$reportB = $parent->report($b, $profileB, $from, $to);
check(str_contains($parent->report($b,$profileB,$from,$to,'','en'),'## Summary'), 'The report follows the dashboard language');
check(str_contains($reportA, 'Child A') && !str_contains($reportA, 'Child B'), 'First family report isolated');
check(str_contains($reportB, 'Child B') && !str_contains($reportB, 'Child A'), 'Second family report isolated');
// A crew gate must be counted once, for its own child and only in the current week.
$play = static function(string $key, int $correct=0, string $label='', string $id='') use ($solo,$tokenA): void {
    $solo->input($tokenA,$key,$solo->state($tokenA)['revision'],$id ?: bin2hex(random_bytes(18)),
        $correct,$label,'','',null,in_array($key,['pandilla','home'],true) ? '' : 'pandilla');
};
$play('home');
$play('pandilla');
$play('map-start',0,'1');
$gate=bin2hex(random_bytes(18));
$play('crew-gate',1,'sum',$gate);
$play('crew-gate',1,'sum',$gate);
$play('crew-gate',0,'sum');
$play('crew-gate',1,'div');
$db->exec("UPDATE mochi_play_events SET happened_at=happened_at-864000 WHERE requested='div' AND event_type='crew_gate'");
$talk=new \App\Services\MochiTalk($db);
$talk->save($b,$profileB,['word'=>'caracol']);
$day=$talk->today($profileB,'es',[]);
check(count($day['words'])===5 && $day['words'][0]['word']==='caracol' && !$day['first'] && !$day['recording'],'Daily words, opt-in settings');
$talk->practice($profileB,'es',$day['day'],'caracol','practice',8);
check(!$talk->today($profileB,'es',[])['words'][0]['done'],'An attempt without a match does not finish a word');
$talk->practice($profileB,'es',$day['day'],'caracol','heard',8);
$talk->practice($profileB,'es',$day['day'],'caracol','heard',8);
check($talk->today($profileB,'es',[])['words'][0]['done'],'Practice survives a reload');
blocked(fn()=>$talk->practice($profileA,'es',$day['day'],'caracol','practice',8),'Cannot report another child’s words');
$testCount=$db->query('SELECT count(*) FROM mochi_talk_practice')->fetchColumn();
check((int)$testCount===1,'Practice is idempotent');
$routine=new \App\Services\MochiRoutines($db);
check(!array_filter($routine->list($profileA),static fn($r)=>$r['on']),'Routines default to off');
$routine->save($b,$profileB,['routine'=>'ban','hours'=>['15:10','08:30'],'days'=>['0','3']]);
check($routine->list($profileB)['ban']['h']===['08:30','15:10'],'Multiple reminders');
blocked(fn()=>$routine->save($a,$profileB,['routine'=>'ban','on'=>'0']),'No edits outside family');
$workshop=new \App\Services\MochiWorkshop($db);
$workshop->action($profileB,'start',['project'=>'frasco']);
$workshop->action($profileB,'note',['project'=>'frasco','observation'=>'¡Creció!']);
$workshop->action($profileB,'finish',['project'=>'frasco']);
$workshop->action($profileB,'reopen',['project'=>'frasco']);
$run=$workshop->open($profileB)['runs']->frasco;
check($run['observation']==='¡Creció!' && !$run['finished'],'Reopening a project preserves observations');
check(!isset($workshop->open($profileA)['runs']->frasco),'Science projects are private');
$crew=$workshop->report($profileA)['crew'];
check(count($crew)===1 && (int)$crew['sum']['hits']===1 && (int)$crew['sum']['attempts']===2,'Weekly gates exclude retries and past weeks');
check($workshop->report($profileB)['crew']===[],'Crew results are private to each profile');
blocked(fn()=>$play('crew-gate',2,'sum'),'Invalid gate score');
blocked(fn()=>$play('crew-gate',1,'other'),'Unknown mathematics group');
$parent->control($a, $sessionA, 'end');
check(!$solo->restore($tokenA), 'A parent can still revoke the device');
check($parent->live($a) === [], 'No first family session after ending it');
$_SESSION = $contextB;
check($solo->state($tokenB)['status'] === 'ACTIVE', 'Ending one session does not affect the other');
$db->prepare('UPDATE users SET is_active=0 WHERE id=?')->execute([$b]);
blocked(fn() => $family->changePassword($b, $passB, $next), 'Disabled parent cannot reset password');
blocked(fn() => $solo->launch($b, $profileB), 'Disabled parent cannot start a new session');
$db->prepare('UPDATE users SET is_active=0 WHERE id=?')->execute([$children[0]]);
blocked(fn() => $solo->launch($a, $profileA), 'Disabled child cannot start a new session');

$clockNow=1700000000;
$time=new \App\Services\MochiTimeService($db,static function() use (&$clockNow): int { return $clockNow; });
$row=['profile_id'=>$profileA,'id'=>$sessionA,'status'=>'ACTIVE','bedtime'=>1,
    'time_plan'=>$db->query('SELECT time_plan FROM mochi_child_profiles WHERE id='.$profileA)->fetchColumn()];
$tick=static function(int $elapsed,bool $touch=true,?string $module='games',string $action='') use (&$clockNow,$time,&$row): array {
    $clockNow+=$elapsed;
    return $time->tick($row,$touch,$module,$action,true);
};
$free=$tick(0);
check(!$free['limited'] && !$free['expired'] && !$free['finished'] && $free['seconds']===null,'Old and new profiles start without time limits');
check(!$tick(150,false)['idle'],'Unrestricted profiles are not interrupted by the idle timer');
check(!$tick(0,true,'stories','start')['bedtime'] && !$tick(0,true,'stories','start')['expired'],'Story access is unrestricted');
$clockNow=1700000000;
$db->prepare('DELETE FROM mochi_usage_days WHERE profile_id=?')->execute([$profileA]);
$plan=json_decode($row['time_plan'],true);
$plan['enabled']=true;
$row['time_plan']=json_encode(\App\Services\MochiTimeService::plan($plan));
check($tick(0)['seconds']===900,'Opting in restores the saved fifteen minutes');
check(!$tick(150,false)['idle'] && $tick(90,false)['seconds']===780,'Idle time stops at two minutes without interrupting play');
$tick(0);
for ($i=0;$i<4;$i++) $tick(120);
$row['id']+=1;
check($tick(120)['seconds']===180,'Switching devices preserves time');
check($tick(120)['seconds']===60,'Final minute');
check($tick(60)['grace'],'One minute to finish an activity');
check($tick(59)['grace'],'Grace period continues');
check($tick(300)['grace'],'No hard deadline for the last round');
check($tick(0,true,'games','start')['expired'],'No new round');
check($tick(0,true,'videos')['seconds']===600,'Videos remain available');
check($tick(30,true,'studio')['seconds']===900,'Studio remains available');
check($tick(0,true,'stories','start')['seconds']===null,'Stories independent of timed modules');
check($tick(30,true,null,'home')['modules']['videos']['seconds']===570,'Story does not spend video time');
check(!$tick(0,true,'stories','start')['expired'],'Reading is unlimited by default');
$clockNow+=86400;
check($tick(0)['seconds']===900,'New calendar day starts with the regular allowance');
$row['profile_id']=$profileB;
check($tick(0)['seconds']===900,'Different child has an independent clock');
$db->prepare('UPDATE users SET is_active=1 WHERE id=?')->execute([$b]);
$plan=json_decode($row['time_plan'],true);
$plan['enabled']=true;
$plan['weekend']['games']=0;
$plan['weekdays']['studio']=25;
$parent->savePlan($b,$profileB,$plan,true);
check(json_decode($db->query('SELECT time_plan FROM mochi_child_profiles WHERE id='.$profileB)->fetchColumn(),true)['enabled']===true,'Family plan preserves the enabled flag');
check(\App\Services\MochiTimeService::limits($plan,'2026-12-26',0)['games']===0,'Weekend limit');
check(\App\Services\MochiTimeService::limits($plan,'2026-12-28',0)['studio']===1500,'Weekday limit');
blocked(fn()=>$parent->savePlan($a,$profileB,$plan,true),'Another family cannot copy a plan');
$plan['enabled']='yes';
blocked(fn()=>$parent->savePlan($b,$profileB,$plan,false),'Reject invalid time-limit flag');
$plan['enabled']=true;
$plan['refills']=7;
blocked(fn()=>$parent->savePlan($b,$profileB,$plan,false),'Refill cap validated');
$programs=new \App\Services\MochiPrograms($db);
check(count($programs->available([]))===5,'Only first week is available');
check(count($programs->available(array_fill_keys(['episode-1','episode-2','episode-3','episode-4','episode-5'],100)))===10,'Five completed episodes unlock week two');
$library=new \App\Services\MochiFamilyVideos($db);
$catalog=$library->catalog($b);
check(count($catalog)===24 && !isset($catalog['episode-1']),'Only the new recordings are offered');
blocked(fn()=>$library->setSpeechLanguages($a,$profileB,'es'),'Only the parent can choose languages');
foreach (['es'=>12,'en'=>12,'both'=>24] as $choice=>$count) {
    $library->setSpeechLanguages($b,$profileB,$choice);
    $active=$library->weekly($profileB,[]);
    check(count($active)===$count && !$library->weekly($profileA,[]),'Language selection belongs to one profile');
    check($choice==='both' || array_unique(array_column($active,'language'))===[$choice],'Only the selected recordings are shown');
}
foreach ($catalog as $id=>$recording) $library->toggle($b,$profileB,$id,false);
check($library->weekly($profileB,[])===[],'New profiles have no approved videos');
check($library->weekly($profileA,[])===[],'No default videos for other profiles');
blocked(fn()=>$library->toggle($a,$profileB,'mochi-speech-01-0',true),'Only the parent can change video access');
$library->toggle($b,$profileB,'mochi-speech-01-0',true);
check(array_column($library->weekly($profileB,[]),'id')===['mochi-speech-01-0'] && !$library->weekly($profileA,[]),'Explicit approval stays private');
$library->finish($b,$profileB,'mochi-speech-01-0',true);
$library->position($profileB,'mochi-speech-01-0',17);
check((int)$library->options($profileB)['mochi-speech-01-0']['seconds']===17,'Saved position belongs to this child');
$videoTime=new \App\Services\MochiTimeService($db);
$videoTime->record($profileB,'mochi-speech-01-0',45);
check((int)$videoTime->progress($profileB)['mochi-speech-01-0']===45,'Recording progress is saved');
check(!isset($library->options($profileA)['mochi-speech-01-0']),'No bookmark leaks to the next child');
blocked(fn()=>$library->finish($a,$profileB,'mochi-speech-01-0',true),'Another family cannot grant extra time');
$videoNow=1900000000;
$videoTime=new \App\Services\MochiTimeService($db,static function() use (&$videoNow):int {return $videoNow;});
$videoTime->tick($row,true,'videos','start');
$videoNow+=60;
$db->prepare("UPDATE mochi_usage_days SET videos=599 WHERE profile_id=? AND day=?")->execute([$profileB,$videoTime::day($videoNow)]);
check($videoTime->tick($row,true,'videos','',true)['grace'],'An active video can finish');
$videoNow+=86400;
check($videoTime->tick($row,true,'videos','start',true)['seconds']===600,'Video resumes with a fresh allowance');
$db->prepare("UPDATE mochi_usage_days SET videos=599 WHERE profile_id=? AND day=?")->execute([$profileB,$videoTime::day($videoNow)]);
$videoNow++;
check($videoTime->tick($row,true,'videos','',true)['grace'],'Parent can allow the current video to finish');
$videoTime->tick($row,true,null,'home');
check($videoTime->tick($row,true,'videos','start',true)['expired'],'Extra time cannot start another video');
$library->position($profileB,'mochi-speech-01-0',0);
$library->finish($b,$profileB,'mochi-speech-01-0',false);
$listId=$library->saveList($b,0,'Travel',['mochi-speech-03-0','mochi-speech-01-0']);
check(!isset($library->lists($a)[$listId]),'Lists are private');
$main=array_values(array_filter($library->lists($b),fn($list)=>$list['default_profile']===$profileB))[0];
blocked(fn()=>$library->deleteList($b,$main['id']),'Default collection cannot be deleted');
blocked(fn()=>$library->saveList($b,$listId,'Travel',[],[$profileA]),'Cannot share between families');
blocked(fn()=>$library->toggleList($a,$profileA,$listId,false),'Cannot toggle a foreign list');
blocked(fn()=>$library->saveList($a,$listId,'Travel',['mochi-speech-02-0']),'Cannot edit a foreign list');
$library->toggleList($b,$profileB,$listId,false);
check(array_column($library->weekly($profileB,[]),'id')===['mochi-speech-01-0'],'An overlapping collection keeps the video available');
$library->toggleList($b,$profileB,$listId,true);
$library->pin($b,$profileB,'mochi-speech-01-0',true);
$library->pin($b,$profileB,'mochi-speech-03-0',true);
$ordered=$library->order($b,$library->weekly($profileB,[]),$library->options($profileB));
check($ordered[0]['id']==='mochi-speech-03-0' && $ordered[0]['pinned'] && !$ordered[1]['pinned'],'One daily favorite per profile');
$library->deleteList($b,$listId);
check(array_column($library->weekly($profileB,[]),'id')===['mochi-speech-01-0'],'Deletion removes only the collection');
check(isset($library->catalog($b)['mochi-speech-03-0']),'Videos remain in the library');
$library->pin($b,$profileB,'mochi-speech-03-0',false);
$ai=new \App\Services\MochiVideoSuggestions($db);
$videoKey='family-1122334455667788';
$db->prepare("INSERT INTO mochi_family_videos(id,owner_id,status,bytes,title,created_at,updated_at)
    VALUES(?,?,'ready',100,'Demo',1,1)")->execute([$videoKey,$b]);
blocked(fn()=>$ai->request($b,$videoKey,'es',false),'AI requires explicit consent');
blocked(fn()=>$ai->request($b,$videoKey,'es',true),'An unconfigured service never schedules a transfer');
$_ENV['OPENAI_API_KEY']='fixture-only';
blocked(fn()=>$ai->request($a,$videoKey,'en',true),'Cannot send another family video');
$ai->request($b,$videoKey,'en',true);
unset($_ENV['OPENAI_API_KEY']);
check($ai->status($b,$videoKey)['status']==='queued','Explicit consent enables one request');
blocked(fn()=>$ai->status($a,$videoKey),'No cross-family suggestions');
$sample=['description'=>'A picnic in the park.','words'=>['park','picnic','tree','sun','grass']];
check($ai::parse(['output'=>[['content'=>[['type'=>'output_text','text'=>json_encode($sample)]]]]])===$sample,'Five editable words');
$db->prepare('DELETE FROM mochi_video_suggestions WHERE video_id=?')->execute([$videoKey]);
$db->prepare('DELETE FROM mochi_family_videos WHERE id=?')->execute([$videoKey]);
$missions=new \App\Services\MochiMissions($db,static function() use (&$clockNow): int {return $clockNow;});
$plan['refills']=2;
$parent->savePlan($b,$profileB,$plan,false);
$row['time_plan']=json_encode($plan);
$run=['language'=>'es','episodes'=>$programs->available([]),'progress'=>[],'settings'=>['microphone'=>false]];
foreach (array_keys($missions->games()) as $index=>$game) {
    $run['time']=$tick(0,true,null);
    $run['offers']=[$game=>true];
    $missions->start($run,$profileB,$game);
    check(!isset($missions->offers($profileB)[$game]),'No consecutive offer of '.$game);
    $start=$clockNow;
    $missions->move($run,$profileB,'mission-next');
    check($run['mission']['round']===0,'No unattended progress');
    if ($index===0) {
        $wrong=array_search($run['run']['answer'][0],$run['mission']['options'],true)===0?1:0;
        for ($attempt=1;$attempt<=3;$attempt++) {
            $missions->move($run,$profileB,'piece-0-0-'.$wrong);
            if ($attempt<3) check($run['mission']['step']===0,'No advance on random touch');
            if ($attempt===2) check($run['mission']['hint']!==null,'Hint after two errors');
            $clockNow++;
        }
        check($run['mission']['step']===1,'Third try assists');
    }
    while ($run['phase']==='MISSION') {
        $m=$run['mission'];
        if ($m['done']) {
            $clockNow+=$m['wait'];
            $missions->move($run,$profileB,'mission-next');
        } else {
            $choice=array_search($run['run']['answer'][$m['step']],$m['options'],true);
            check($choice!==false,'Reachable choice in '.$game);
            $missions->move($run,$profileB,'piece-'.$m['round'].'-'.$m['step'].'-'.$choice);
        }
    }
    check($clockNow-$start>=120,'Minimum duration');
    check($run['reward']===($index<2),'Daily cap applies to '.$game);
    check($tick(0,true,null)['modules']['games']['duration']===900+300*min($index+1,2),'Exact refill');
}
check(count($missions->summary($profileB,$run['time']['day'])['skills'])===2,'Both skills summarized');
$album=new \App\Services\MochiAlbum($db);
$album->addMix($profileB,'[[0,0],[0,1],[2400,0],[2400,1]]');
check($album->items($profileB,true)[0]['sequence']==='[[0,0],[0,1],[2400,0],[2400,1]]','Only pad timing saved');
check(!isset($album->items($profileB)[0]['sequence']),'No mix payload in the parent list');
check(!$album->items($profileA,true),'A different child cannot access the mix');
foreach (['[[0,8]]','[[1,2],[0,1]]','{"audio":"bad"}','[[0,0,"sample"]]'] as $bad) {
    blocked(fn()=>$album->addMix($profileB,$bad),'Reject non-pad data');
}
$song='{"version":2,"duration":1250,"notes":[[0,0,500,0],[0,4,400,1],[900,12,350,2]]}';
$album->addMix($profileB,$song);
check($album->items($profileB,true)[0]['sequence']===$song,'All layers saved with their original timing');
check(!$album->items($profileA,true),'Piano recordings remain private');
foreach (['[0,13,1,0]','[0,1,0,1]','[1249,0,2,0]','[0,0,1,3]','[20,2,40,1],[1,4,40,0]'] as $bad) {
    blocked(fn()=>$album->addMix($profileB,'{"version":2,"duration":1250,"notes":['.$bad.']}'),'Reject invalid piano data');
}
$leap=new \App\Services\MochiChallenges($db);
check(count($leap::levels())===60,'Original boards');
foreach ($leap::levels() as $board) {
    $moves=$leap::route($board);
    check($leap->validate($board,$moves,false)<=$board['estrella_seg']*1000,'Timed path '.$board['nivel']);
}
for ($i=61;$i<=100;$i++) {
    $board=$leap->board($profileB,$i);
    check($leap->validate($board,$leap::route($board),false)>0,'Verified generated pond');
}
blocked(fn()=>$leap->open($profileB,2),'Locked level');
blocked(fn()=>$leap->validate($leap::levels()[0],[['L',0],['L',160]],false),'Flower stays shut');
$flight=['flight'=>$leap->flight($profileB),'round_id'=>0,'content'=>'flight'];
for ($i=0;$i<21;$i++) $leap->fly($profileB,$flight,'flight-pass',3);
check($leap->flight($profileB)['distance']===20,'Flight checkpoint after twenty obstacles');
check($leap->flight($profileB)['record']===21 && $leap->flight($profileB)['points']===63,'Flight record and points');
check($leap->flight($profileA)['record']===0,'Private flight records');
$leap->skip($b,$profileB,1);
check($leap->parent($b,$profileB)['level']===2 && $leap->parent($b,$profileB)['stars']===0,'Skip without a star');
blocked(fn()=>$leap->skip($b,$profileB,1),'Cannot skip twice by resubmitting');
blocked(fn()=>$leap->skip($a,$profileB,2),'Cannot skip another family level');
blocked(fn()=>$leap->aggregate($b),'Only Level 1 can see aggregate stats');
check(is_array($leap->aggregate($admin)),'Administrator stats');
echo "Mochi family isolation: $checks checks passed.\n";
