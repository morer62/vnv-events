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
    $schema=preg_replace('/^[ \t]*--[^\r\n]*\r?$/m','',file_get_contents(dirname(__DIR__) . '/database/schema.sql'));
    foreach (explode(';', $schema) as $sql) {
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
$migrationDb=new PDO('sqlite::memory:',options:[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$migrationSql=preg_replace('/^[ \t]*--[^\r\n]*\r?$/m','',file_get_contents(dirname(__DIR__).'/database/schema.sql'));
foreach (explode(';',$migrationSql) as $statement) if (trim($statement)) $migrationDb->exec($statement);
$assert((int)$migrationDb->query("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name IN ('club_partner_logos','club_partner_codes')")->fetchColumn()===2,
    'additive schema parser creates partner logo and benefit code tables');
$goodPassword = 'a long QA phrase 79';
$account = fn(string $tag) => ['email'=>$tag.'@example.test', 'name'=>ucfirst($tag), 'password'=>$goodPassword, 'adult_terms'=>true, 'county'=>'Broward'];
$adminInfo = $account('admin');
$deny(fn() => $club->signup(array_replace($adminInfo, ['adult_terms'=>false])), 422, 'explicit adult and terms checkbox required');
$deny(fn() => $club->signup(array_replace($adminInfo, ['password'=>'short'])), 422, 'minimum password length');
$deny(fn() => $club->signup(array_replace($adminInfo, ['password'=>'12345678'])), 422, 'numeric-only passwords are rejected');
$club->signup(array_replace($account('eightchar'), ['password'=>'Mix8-Tap']));
$assert(isset($mail['eightchar@example.test']['verify']), 'eight-character password can register');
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
$assert(!isset($alba['password']) && !isset($alba['password_hash']), 'authenticated session never selects credentials');
WaterfrontIdentityRepository::install($db);
WaterfrontIdentityRepository::install($db);
$mappedAdmin = $db->query("SELECT id,level,is_active FROM users WHERE email='admin@example.test'")->fetch();
$assert($mappedAdmin['id'] === $admin['id'] && (int) $mappedAdmin['level'] === 1 && (int) $mappedAdmin['is_active'] === 1, 'VNV identity projection preserves the original administrator');
$assert($club->user($created['token'])['id'] === $alba['id'], 'identity migration preserves active sessions and member IDs');
$mappedMember = $club->login($a)['user'];
$assert($mappedMember['id'] === $alba['id'] && !isset($mappedMember['password']) && !isset($mappedMember['password_hash']), 'same password works after additive migration and never leaves the service');
$assert(App\Services\HashService::verifyPassword($goodPassword, $db->query("SELECT password FROM users WHERE email='alba@example.test'")->fetchColumn()), 'stored password uses the shared VNV verifier');
$deny(fn() => $club->applicants($alba),403,'members cannot access the admin directory');
$staffSession = $create('staff','staff');
$staff = $club->user($staffSession['token']);
$assert((int) $staff['level'] === 4 && (int) $alba['level'] === 5, 'Waterfront reads the canonical VNV team and client levels');
$deny(fn()=>$club->inviteOperator($staff,'new-team@example.test','New Team','staff'),403,'only Level 1 can invite team users');
$deny(fn()=>$club->inviteOperator($admin,'new-team@example.test','New Team','member'),422,'operator invitation cannot create a member without terms');
$club->inviteOperator($admin,'new-team@example.test','New Team','staff');
$staffInvite=$mail['new-team@example.test']['activate-staff'];
$assert(count($club->operators($admin,'New Team'))===1,'Level 1 directory includes pending team invitations');
$deny(fn()=>$club->activateAdmin(['token'=>$staffInvite,'password'=>$goodPassword]),422,'staff invitation cannot activate Level 1');
$club->activateOperator(['token'=>$staffInvite,'password'=>$goodPassword],'staff');
$newTeamSession=$club->login(['email'=>'new-team@example.test','password'=>$goodPassword]);
$assert((int)$club->user($newTeamSession['token'])['level']===4,'invited team account activates at Level 4');
$deny(fn()=>$club->activateOperator(['token'=>$staffInvite,'password'=>$goodPassword],'staff'),422,'team invitation cannot be replayed');
$deny(fn()=>$club->inviteOperator($admin,'new-team@example.test','New Team','staff'),409,'active team account cannot be reinvited');
$assert(count($club->operators($admin,'new-team@example.test'))===1,'Level 1 can filter team directory by email');
$deny(fn()=>$club->operators($staff),403,'Level 4 cannot list operator accounts');
$deny(fn() => $club->applicants($staff),403,'staff cannot access the admin directory');
$deny(fn() => $club->overview($staff),403,'summary is only available to Level 1');
$deny(fn()=>$club->renameUser($staff,$alba['id'],'Changed'),403,'Level 4 cannot edit user names');
$deny(fn()=>$club->renameUser($admin,$alba['id'],''),422,'user name edit requires a nonempty name');
$assert(clubAction($club,'user-rename',['user'=>$alba['id'],'name'=>'Alba Updated'],$adminSession['token'])['message']==='User name updated.',
    'Level 1 can edit a member name through the panel action');
$assert($club->applicants($admin,'Alba Updated')[0]['email']===$a['email'],
    'name edit preserves the member email and identity');
$club->renameUser($admin,$alba['id'],'Alba');
$deny(fn()=>$club->setOperatorStatus($admin,$admin['id'],'suspended'),403,'administrator cannot suspend their own account');
$deny(fn()=>$club->setOperatorStatus($admin,$staff['id'],'unknown'),422,'team status rejects unexpected values');
$deny(fn()=>$club->setOperatorStatus($staff,$admin['id'],'suspended'),403,'Level 4 cannot suspend administrators');
$deny(fn()=>$club->suspendedUsers($staff),403,'Level 4 cannot browse suspended accounts');
$time = new DateTimeImmutable('now', new DateTimeZone('America/New_York'));
$club->newExperience($admin, [
    'title'=>'QA zero-priced brunch','category'=>'family','description'=>'Local-only fixture.',
    'location'=>'South Florida','capacity'=>1,'starts'=>$time->modify('+90 minutes')->format('Y-m-d\TH:i'),
    'ends'=>$time->modify('+4 hours')->format('Y-m-d\TH:i'),'deadline'=>$time->modify('+60 minutes')->format('Y-m-d\TH:i'),
]);
$event = $club->staffEvents($admin)[0]['id'];
$assert($club->experiences() === [], 'draft is not discoverable');
$deny(fn()=>$club->duplicateExperience(['role'=>'member','status'=>'active'], $event),403,'only Level 1 can duplicate an experience');
$copy = $club->duplicateExperience($admin,$event);
$assert($copy !== $event && (int)$db->query("SELECT COUNT(*) FROM club_experiences WHERE id='$copy' AND status='draft'")->fetchColumn()===1, 'duplication creates a separate unpublished draft');
$assert((int)$db->query("SELECT COUNT(*) FROM club_reservations WHERE experience_id='$copy'")->fetchColumn()===0, 'duplicated draft never inherits attendees');
$club->archiveExperience($admin,$copy,true);
$assert(count($club->archivedEvents($admin))===1 && count($club->staffEvents($admin))===1, 'archived draft leaves active operations');
$deny(fn()=>$club->publishExperience($admin,$copy,true),409,'archived draft cannot be published before restoration');
$club->archiveExperience($admin,$copy,false);
$assert($club->archivedEvents($admin)===[] && count($club->staffEvents($admin))===2, 'admin can restore an archived draft');
$club->publishExperience($admin,$event,true);
$assert(count($club->experiences()) === 1, 'admin publishes a free experience');
$deny(fn()=>$club->archiveExperience($admin,$event,true),409,'upcoming published experience cannot be hidden from execution');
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
$assert((int)$db->query("SELECT COUNT(*) FROM club_reservations WHERE id='$ref' AND checked_in_at IS NOT NULL")->fetchColumn()===1,
    'local registration-to-attendance journey stores the actual arrival');
$newTeam = $club->login(['email'=>'new-team@example.test','password'=>$goodPassword]);
$newTeamId = $newTeam['user']['id'];
$club->assignStaff($admin,$event,$newTeamId,true);
$assert((int)$db->query("SELECT COUNT(*) FROM club_staff_assignments WHERE user_id='$newTeamId'")->fetchColumn()===1,
    'team account can be assigned to an experience before suspension');
$assert(clubAction($club,'operator-status',['operator'=>$newTeamId,'status'=>'suspended'],$adminSession['token'])['message']==='Team access updated. Event assignments must be reviewed after a suspension.',
    'Level 1 suspends a team member through the panel action');
$assert(!$club->user($newTeam['token']) && count($club->operators($admin,'new-team@example.test',false))===0,
    'suspended team access and sessions are revoked and hidden from active directory');
$assert((int)$db->query("SELECT COUNT(*) FROM club_staff_assignments WHERE user_id='$newTeamId'")->fetchColumn()===0,
    'suspending team member removes event assignments');
$assert(count($club->suspendedUsers($admin,'new-team@example.test'))===1,
    'suspended team account appears in dedicated directory');
$deny(fn()=>$club->login(['email'=>'new-team@example.test','password'=>$goodPassword]),401,
    'suspended team member cannot sign in');
clubAction($club,'operator-status',['operator'=>$newTeamId,'status'=>'active'],$adminSession['token']);
$assert((int)$db->query("SELECT COUNT(*) FROM club_staff_assignments WHERE user_id='$newTeamId'")->fetchColumn()===0,
    'restoring team access does not silently restore event assignments');
$assert($club->login(['email'=>'new-team@example.test','password'=>$goodPassword])['user']['status']==='active',
    'restored verified team member can sign in again');
$deny(fn()=>$club->setOperatorStatus($admin,$admin['id'],'suspended'),403,
    'last current administrator still cannot be suspended');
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

$club->newExperience($admin, [
    'title'=>'QA manual ticket experience','category'=>'family','description'=>'Local-only fixture.',
    'location'=>'South Florida','capacity'=>1,'starts'=>$time->modify('+3 days')->format('Y-m-d\TH:i'),
    'ends'=>$time->modify('+3 days +2 hours')->format('Y-m-d\TH:i'),'deadline'=>$time->modify('+2 days')->format('Y-m-d\TH:i'),
]);
$ticketEvent=$club->staffEvents($admin)[0]['id'];
$club->publishExperience($admin,$ticketEvent,true);
$deny(fn()=>$club->grantComplimentaryTicket($staff,$alba['id'],$ticketEvent),403,'only Level 1 can confirm a complimentary ticket');
$club->grantComplimentaryTicket($admin,$alba['id'],$ticketEvent);
$club->grantComplimentaryTicket($admin,$alba['id'],$ticketEvent);
$assert(count($club->roster($admin,$ticketEvent))===1,'manual complimentary ticket confirms exactly one place');
$assert((int)$db->query("SELECT COUNT(*) FROM club_audit WHERE action='complimentary_ticket_granted'")->fetchColumn()===1,'manual ticket has one audit record');
$assert((int)$db->query("SELECT COUNT(*) FROM club_audit a JOIN club_reservations r ON r.id=a.subject
    WHERE a.action='complimentary_ticket_granted' AND LENGTH(a.subject)<=40")->fetchColumn()===1,'audit references the reservation within the MySQL subject limit');
$deny(fn()=>$club->grantComplimentaryTicket($admin,$bea['id'],$ticketEvent),409,'manual ticket cannot exceed capacity');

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
$settings = $create('settings');
$member = $club->user($settings['token']);
$nextEmail = 'updated@example.test';
$deny(fn()=>$club->requestEmailChange($member,'wrong password',$nextEmail),403,'email changes require the current password');
$deny(fn()=>$club->requestEmailChange($member,$goodPassword,$admin['email']),409,'a member cannot take another account email');
$club->requestEmailChange($member,$goodPassword,$nextEmail);
$link = $mail[$nextEmail]['confirm-email'];
$deny(fn()=>$club->confirmEmailChange($link,'different@example.test'),422,'email confirmation is bound to the intended address');
$assert($club->user($settings['token'])['email']===$member['email'],'pending confirmation keeps the original sign-in');
$club->confirmEmailChange($link,$nextEmail);
$deny(fn()=>$club->confirmEmailChange($link,$nextEmail),422,'email confirmation cannot be replayed');
$assert(!$club->user($settings['token']),'email change revokes existing sessions');
$updatedLogin = ['email'=>$nextEmail,'password'=>$goodPassword];
$session = $club->login($updatedLogin);
$member = $club->user($session['token']);
$deny(fn()=>$club->changePassword($member,$goodPassword,'new passphrase','mismatch'),422,'password confirmation must match');
$deny(fn()=>$club->changePassword($member,'incorrect','new passphrase','new passphrase'),403,'password change needs the current password');
$club->changePassword($member,$goodPassword,'new passphrase','new passphrase');
$assert(!$club->user($session['token']),'changing a password signs out existing devices');
$deny(fn()=>$club->login($updatedLogin),401,'old password cannot sign in');
$updatedLogin['password']='new passphrase';
$assert($club->login($updatedLogin)['user']['id']===$member['id'],'the new credentials keep the same member identity');
$club->deleteAccount($member,$updatedLogin['password']);
$club->setMember($admin,$bea['id'],'suspended');
$assert(!$club->user($bSession['token']), 'suspension revokes active sessions');
$assert(count($club->applicants($admin,$bea['email'],false))===0 && count($club->suspendedUsers($admin,$bea['email']))===1,
    'suspended member is visible only in the suspended directory');
$deny(fn()=>$club->login($account('beatriz')),401,'suspended member cannot sign in');
clubAction($club,'member-restore',['member'=>$bea['id']],$adminSession['token']);
$assert(count($club->suspendedUsers($admin,$bea['email']))===0 && $club->login($account('beatriz'))['user']['status']==='active',
    'verified member can be restored without changing credentials');
$assert((int)$db->query("SELECT COUNT(*) FROM club_reservations WHERE user_id='".$bea['id']."' AND checked_in_at IS NOT NULL")->fetchColumn()===1,
    'suspension and restoration preserve historical attendance records');
$club->rate('test','fixture',1,60);
$deny(fn() => $club->rate('test','fixture',1,60),429,'database rate limiter enforces quota');

$_ENV['WATERFRONT_ENV']='local';
$community = $club->community();
$approved = function (string $tag) use ($club,$create,$admin): array {
    $session = $create($tag);
    $u = $club->user($session['token']);
    $club->setMember($admin,$u['id'],'active');
    return $club->user($session['token']);
};
$iris = $approved('iris');
$diana = $approved('diana');
$eva = $approved('eva');
$archiveEvent = Club::issueId();
$currentEvent = Club::issueId();
$extra = Club::issueId();
$insert = $db->prepare("INSERT INTO club_experiences (id,title,description,category,location,starts_at,ends_at,deadline,capacity,status,method)
    VALUES (?,?,'QA fixture','family','South Florida',?,?,?,10,'published','free')");
$insert->execute([$archiveEvent,'Completed QA event',time()-7200,time()-3600,time()-10000]);
$insert->execute([$currentEvent,'Upcoming QA event',time()+6000,time()+10800,time()+2000]);
$insert->execute([$extra,'Other completed QA event',time()-7000,time()-3400,time()-9000]);
$attendance = $db->prepare("INSERT INTO club_reservations (id,user_id,experience_id,status,created_at,checked_in_at)
    VALUES (?,?,?,'confirmed',?,?)");
$attendance->execute([Club::issueId(),$iris['id'],$archiveEvent,time()-9000,time()-7100]);
$attendance->execute([Club::issueId(),$diana['id'],$archiveEvent,time()-9000,time()-7050]);
$attendance->execute([Club::issueId(),$eva['id'],$archiveEvent,time()-9000,null]);
$attendance->execute([Club::issueId(),$eva['id'],$extra,time()-9000,time()-7100]);
$assert(array_column($club->reportableExperiences($iris,'',true),'id')===[$archiveEvent], 'only completed reservations prompt for feedback');
$club->dismissExperiencePrompt($iris,$archiveEvent);
$assert(!$club->reportableExperiences($iris,'',true) && !$club->marks($iris), 'dismissal stays private and does not remove the event from history');
$deny(fn()=>$club->submitExperienceReport($iris,$currentEvent,'great',''),403,'future experiences cannot be rated');
$deny(fn()=>$club->submitExperienceReport($iris,$extra,'incident','Not my event'),403,'members cannot report an unreserved experience');
$deny(fn()=>$club->submitExperienceReport($iris,$archiveEvent,'incident','  '),422,'an incident requires an explanation');
$club->submitExperienceReport($iris,$archiveEvent,'great','');
$club->submitExperienceReport($iris,$archiveEvent,'incident','Private incident report');
$deny(fn()=>$club->submitExperienceReport($iris,$archiveEvent,'incident','Duplicate'),409,'duplicate incidents cannot overwrite a report');
$assert(!$club->experienceReports($diana,$archiveEvent)['items'], 'other guests cannot read private reports');
$deny(fn()=>$club->experienceReports($staff),403,'Level 4 cannot review guest reports');
$report=$club->experienceReports($admin,$archiveEvent,'open')['items'][0];
$assert($report['message']==='Private incident report' && $club->openExperienceCaseCount($admin)===1,'Level 1 can review an open incident');
$deny(fn()=>$club->changeExperienceCase($iris,$report['id'],'open','closed'),403,'a member cannot close a case');
$club->changeExperienceCase($admin,$report['id'],'open','closed');
$deny(fn()=>$club->changeExperienceCase($admin,$report['id'],'open','closed'),409,'stale case changes are rejected');
$club->changeExperienceCase($admin,$report['id'],'closed','open');
$assert($club->experienceReports($iris,$archiveEvent)['items'][0]['status']==='open','a reopened case is visible to its author');
$deny(fn()=>$community->setGallery($staff,$archiveEvent,true),403,'only Level 1 can open albums');
$deny(fn()=>$community->setGallery($admin,$currentEvent,true),409,'future events cannot open albums early');
$community->setGallery($admin,$archiveEvent,true);
$community->setGallery($admin,$extra,true);
$assert(count($community->galleries($iris))===1 && array_column($community->galleries($eva),'id')===[$extra], 'albums limited to checked-in attendees');
$assert($community->connections($iris)['suggestions']===[], 'connections require explicit opt-in from both attendees');
$deny(fn()=>$community->setConnectionVisibility($staff,true),403,'staff cannot join attendee connections');
$community->setConnectionVisibility($iris,true);
$assert($community->connections($iris)['suggestions']===[], 'one-sided opt-in reveals no attendee');
$community->setConnectionVisibility($diana,true);
$community->setConnectionVisibility($eva,true);
$assert(array_column($community->connections($iris)['suggestions'],'id')===[$diana['id']], 'only jointly opted-in checked-in attendees of same completed event are suggested');
$assert($community->connections($eva)['suggestions']===[], 'another completed event does not expose unrelated attendee');
$deny(fn()=>$community->requestConnection($staff,$diana['id']),403,'staff cannot request member connection');
$deny(fn()=>$community->requestConnection($iris,$eva['id']),404,'cross-event connection is rejected');
$map=$club->communityMap();
$deny(fn()=>$map->data($admin,[]),403,'staff cannot browse the member map');
$deny(fn()=>$map->save($eva,'123 Main St'),422,'only a city can be shared');
$map->save($eva,'Weston');
$entries=$club->memberProfiles()->directory($iris,$eva['name']);
$assert(count($entries)===1 && $entries[0]['id']===$eva['id'] && !isset($entries[0]['email'],$entries[0]['city']), 'the directory lists opted-in profiles without private data');
$assert(!$map->data($iris,[])['profiles'],'the experience map excludes member profiles');
$assert($club->memberProfiles()->peer($iris,$eva['id'])['relation']==='available','An opted-in club profile can accept a connection from another event');
$club->memberProfiles()->shareLink($eva,false);
$assert(!$club->memberProfiles()->directory($iris,$eva['name']),'disabling the club link removes the member from search');
$deny(fn()=>$club->memberProfiles()->peer($iris,$eva['id']),404,'Turning off the link removes discovery for unrelated members');
$deny(fn()=>$community->requestConnection($iris,$iris['id']),404,'self-connection is rejected');
$community->requestConnection($iris,$diana['id']);
$assert(array_column($community->connections($diana)['incoming'],'id')===[$iris['id']], 'recipient sees private incoming request');
$assert(array_column($community->connections($iris)['outgoing'],'id')===[$diana['id']], 'requester sees private outgoing request');
$assert(count(array_filter($club->notices($diana),fn($n)=>$n['kind']==='connection_request'))===1, 'connection request creates private notice');
$deny(fn()=>$community->requestConnection($diana,$iris['id']),409,'crossed duplicate request rejected');
$deny(fn()=>$community->respondConnection($iris,$diana['id'],true),404,'requester cannot accept own request');
$community->respondConnection($diana,$iris['id'],true);
$assert(array_column($community->connections($iris)['accepted'],'id')===[$diana['id']], 'mutual accepted connection visible to requester');
$assert(array_column($community->connections($diana)['accepted'],'id')===[$iris['id']], 'mutual accepted connection visible to recipient');
$assert(count(array_filter($club->notices($iris),fn($n)=>$n['kind']==='connection_accepted'))===1, 'accepted connection notifies requester');
$community->removeConnection($iris,$diana['id']);
$assert($community->connections($iris)['accepted']===[] && count($community->connections($iris)['suggestions'])===1, 'removal clears connection without a lingering record');
$community->requestConnection($iris,$diana['id']);
$community->blockMember($diana,$iris['id']);
$assert($community->connections($iris)['incoming']===[] && $community->connections($iris)['outgoing']===[] && $community->connections($iris)['suggestions']===[], 'blocking revokes request and visibility immediately');
$deny(fn()=>$community->requestConnection($iris,$diana['id']),404,'blocked member cannot reconnect');
$community->unblock($diana,$iris['id']);
$community->requestConnection($iris,$diana['id']);
$community->setConnectionVisibility($diana,false);
$assert($community->connections($iris)['outgoing']===[] && $community->connections($iris)['suggestions']===[], 'opt-out deletes existing request and hides attendee');
$community->setConnectionVisibility($diana,true);
$deny(fn()=>$community->gallery($eva,$archiveEvent),404,'reservation without check-in does not unlock an album');
$deny(fn()=>$community->gallery($staff,$archiveEvent),403,'staff do not inherit private album access');
$deny(fn()=>$community->upload($eva,$archiveEvent,'x',true),404,'cannot upload into another event album');
$deny(fn()=>$community->upload($iris,$archiveEvent,'x',false),422,'explicit photo terms and consent required');
$deny(fn()=>$community->upload($iris,$archiveEvent,'not an image',true),422,'non-image upload refused');
$large = imagecreatetruecolor(1800,1000);
ob_start(); imagejpeg($large); $image = ob_get_clean();
$metadata = 'Do not preserve this private EXIF-style fixture';
$withMetadata = substr($image,0,2) . "\xFF\xFE" . pack('n', strlen($metadata)+2) . $metadata . substr($image,2);
$photo = $community->upload($iris,$archiveEvent,$withMetadata,true);
$assert(getimagesizefromstring($community->image($iris,$photo))[0] === 1280
    && !str_contains($community->image($iris,$photo),$metadata),'image resized and raw metadata removed before storage');
$assert($community->gallery($iris,$archiveEvent)['photos'][0]['state']==='pending','owner can see own pending upload status');
$assert($community->gallery($diana,$archiveEvent)['photos']===[],'pending photo not listed for another attendee');
$deny(fn()=>$community->image($diana,$photo),404,'pending photo cannot be read by ID by another attendee');
$assert($community->pending($admin)[0]['id']===$photo,'moderation queue contains pending photo');
$community->moderate($admin,$photo,'approve');
$assert($community->gallery($diana,$archiveEvent)['photos'][0]['id']===$photo,'approved photo appears for eligible attendees');
$deny(fn()=>$community->image($eva,$photo),404,'approved media refuses cross-album access');
$assert(!$community->timeline($eva),'Private album photos never appear in the club timeline');
$post=$community->upload($iris,$archiveEvent,$image,true,true,'Our brunch');
$community->moderate($admin,$post,'approve');
$assert(array_column($community->timeline($eva),'id')===[$post],'Only deliberately shared posts appear for other active members');
$community->requestConnection($eva,$iris['id']);
$assert(array_column($community->connections($iris)['incoming'],'id')===[$eva['id']],'A shared post can receive a private connection request');
$community->respondConnection($iris,$eva['id'],true);
$club->memberChat()->send($eva,$iris['id'],'A private reply',$post);
$assert($club->memberChat()->thread($eva,$iris['id'])['messages'][0]['photo']['post'],'Non-attendees reply privately through the club post');
$community->blockMember($iris,$eva['id']);
$assert(!$community->timeline($eva),'Blocking hides profile posts');
$deny(fn()=>$community->image($eva,$post),404,'Blocking also hides the image URL');
$community->unblock($iris,$eva['id']);
$community->removeOwn($iris,$post);
$deny(fn()=>$community->tag($iris,$photo,$diana['id']),403,'tags require opt-in');
$community->saveProfile($diana,'Private profile text','Broward',true);
$community->saveProfile($eva,'From another event','Weston',true);
$assert($community->gallery($iris,$archiveEvent)['taggable']===[['id'=>$diana['id'],'name'=>$diana['name']]],
    'only opted-in fellow attendees are listed, with name but no biography or email');
$deny(fn()=>$community->tag($iris,$photo,$eva['id']),403,'cannot tag someone in an unrelated album');
$community->tag($iris,$photo,$diana['id']);
$community->tag($iris,$photo,$diana['id']);
$assert(count(array_filter($club->notices($diana), fn($n)=>$n['kind']==='photo_tag'))===1,'tag request notifies once');
$assert($community->gallery($iris,$archiveEvent)['photos'][0]['tags']===[],'pending tag never shown publicly in album');
$community->tagResponse($diana,$photo,true);
$assert($community->gallery($iris,$archiveEvent)['photos'][0]['tags']===[$diana['name']],'approved tag visible inside private album');
$community->tagResponse($diana,$photo,false);
$assert($community->gallery($iris,$archiveEvent)['photos'][0]['tags']===[],'recipient can remove approved tag');
$community->report($diana,$photo,'privacy',false);
$community->report($diana,$photo,'harassment',true);
$assert(count($community->pending($admin)[0]['reasons'])===2,'photo and uploader reports reach moderation with reasons');
$community->blockUploader($diana,$photo);
$deny(fn()=>$community->image($diana,$photo),404,'blocking prevents image delivery');
$assert(count($community->blockedMembers($diana))===1 && $community->blockedMembers($iris)===[],'block settings are private');
$community->unblock($diana,$iris['id']);
$assert($community->image($diana,$photo)!=='','member can unblock from own profile');
$community->moderate($admin,$photo,'hide');
$deny(fn()=>$community->image($diana,$photo),404,'moderator hide revokes image authorization immediately');
$assert(!$community->pending($admin),'resolved reports leave the queue');
$club->archiveExperience($admin,$archiveEvent,true);
$assert(count($community->gallery($iris,$archiveEvent)['photos'])===1, 'archiving a completed event preserves private memories');
$assert(in_array($archiveEvent,array_column($club->archivedEvents($admin),'id'),true), 'completed event appears in admin archive');
$deny(fn()=>$club->archivedEvents($staff),403,'staff cannot browse admin archive');
$community->setGallery($admin,$archiveEvent,false);
$deny(fn()=>$community->image($iris,$photo),404,'closing an album revokes media delivery to members');
$community->removeOwn($iris,$photo);
$deny(fn()=>$community->image($admin,$photo),404,'owner removal deletes server copy');
$community->requestConnection($iris,$diana['id']);
$club->setMember($admin,$diana['id'],'suspended');
$club->setMember($admin,$diana['id'],'active');
$assert($community->connections($iris)['outgoing']===[] && $community->connections($iris)['suggestions']===[], 'suspension removes requests and revokes connection opt-in after restoration');
$region = $club->memberRegion($iris);
$assert($region['county']==='Broward' && preg_match('/\A[A-F0-9]{10}\z/',$region['referral_code'])===1, 'approved member receives private county and referral code');
$deny(fn()=>$club->signup(array_replace($account('invalidcounty'),['county'=>'Other'])),422,'registration rejects unsupported county');
$deny(fn()=>$club->signup(array_replace($account('badreferral'),['referral_code'=>'0000000000'])),422,'registration rejects unavailable referral code');
$referred = $account('referred');
$club->signup(array_replace($referred,['county'=>'Miami-Dade','referral_code'=>$region['referral_code']]));
$club->confirm(['token'=>$mail[$referred['email']]['verify']],true);
$referredSession = $club->login($referred);
$referredUser = $club->user($referredSession['token']);
$club->setMember($admin,$referredUser['id'],'active');
$referredUser = $club->user($referredSession['token']);
$assert($club->memberRegion($iris)['referrals']===1 && $club->memberRegion($referredUser)['county']==='Miami-Dade', 'verified referral is counted without bypassing admin approval');
$deny(fn()=>$club->setCapacity($staff,'Miami-Dade',1),403,'staff cannot alter county capacity');
$deny(fn()=>$club->serviceArea()->save($staff,'Hillsborough',true),403,'Level 4 cannot configure service counties');
$club->setCapacity($admin,'Miami-Dade',1);
$limitUser = $create('capacitycase');
$limitMember = $club->user($limitUser['token']);
$club->setCounty($admin,$limitMember['id'],'Miami-Dade');
$deny(fn()=>$club->setMember($admin,$limitMember['id'],'active'),409,'county limit blocks over-capacity approval');
$club->setCounty($admin,$limitMember['id'],'Palm Beach');
$club->setMember($admin,$limitMember['id'],'active');
$assert($club->memberRegion($club->user($limitUser['token']))['county']==='Palm Beach', 'administrator can move applicant to an available county');
$legacySession = $create('legacycounty');
$legacyMember = $club->user($legacySession['token']);
$db->prepare('DELETE FROM club_member_regions WHERE user_id=?')->execute([$legacyMember['id']]);
$deny(fn()=>$club->setMember($admin,$legacyMember['id'],'active'),409,'legacy account needs county assignment before new approval');
$club->setCounty($admin,$legacyMember['id'],'Broward');
$club->setMember($admin,$legacyMember['id'],'active');
$activeTotal = $club->capacities($admin)['active']['total'];
$club->setCapacity($admin,'total',$activeTotal);
$fullSession = $create('totalcapacity');
$fullMember = $club->user($fullSession['token']);
$deny(fn()=>$club->setMember($admin,$fullMember['id'],'active'),409,'overall club limit blocks over-capacity approval');
$club->setCapacity($admin,'total',600);
$club->setCapacity($admin,'Miami-Dade',200);
$deny(fn()=>$club->setCapacity($admin,'Broward',1),409,'capacity cannot be lowered below existing active members');
$partners=$club->partners();
$assert(count($partners->publicDirectory($iris))===4 && array_sum(array_map(fn($c)=>count($c['partners']),$partners->publicDirectory($iris)))===0,
    'only four approved partner categories appear and no business is fabricated');
$deny(fn()=>$partners->publicDirectory($fullMember),403,'pending member cannot browse private partners');
$deny(fn()=>$partners->adminDirectory($staff),403,'staff cannot manage the partner guide');
$deny(fn()=>$partners->saveCategory($staff,['category'=>'dining-social']),403,'only Level 1 can edit partner categories');
$deny(fn()=>$partners->savePartner($staff,['category'=>'dining-social']),403,'only Level 1 can create partner profiles');
$deny(fn()=>$partners->savePartner($admin,['category'=>'other','name'=>'Invalid','summary'=>'No listing','status'=>'published','sort_order'=>0]),422,
    'partner categories cannot be invented');
$deny(fn()=>$partners->savePartner($admin,['category'=>'dining-social','name'=>'QA Local Partner','summary'=>'Disposable QA only','website'=>'javascript:alert(1)','status'=>'published','sort_order'=>0]),422,
    'unsafe partner website is refused');
$invitation = ['program'=>'sponsor','name'=>'QA partner contact','email'=>'invited-partner@example.test','phone'=>'9545550110',
    'county'=>'Broward','organization'=>'QA Local Partner','description'=>'Disposable local-only profile','website'=>'https://example.test/qa'];
MembershipBilling::install($db);
$deny(fn()=>$club->inviteMember($staff,$invitation),403,'Level 4 cannot invite a Waterfront member or partner');
$linkedPartnerAccount = $club->inviteMember($admin,$invitation);
$deny(fn()=>$club->inviteMember($admin,$invitation),409,'Linking a preferred partner never duplicates a Waterfront account');
$firstInvite=$mail[$invitation['email']]['activate-member'];
$club->resendMemberInvite($admin,$linkedPartnerAccount);
$secondInvite=$mail[$invitation['email']]['activate-member'];
$activate=['token'=>$secondInvite,'password'=>$goodPassword,'adult_terms'=>'1'];
$deny(fn()=>$club->activateMemberAccount(array_replace($activate,['token'=>$firstInvite])),422,'Resend replaces the old member invitation');
$deny(fn()=>$club->activateMemberAccount(array_replace($activate,['adult_terms'=>'0'])),422,'Invitee must personally accept terms');
$club->activateMemberAccount($activate);
$deny(fn()=>$club->activateMemberAccount($activate),422,'Member invitation is single use');
$partnerContact=$club->user($club->login(['email'=>$invitation['email'],'password'=>$goodPassword])['token']);
$assert($partnerContact['id']===$linkedPartnerAccount && $partnerContact['status']==='pending' && !$club->memberAccess()->active($linkedPartnerAccount),'Partner invitation creates a Level 5 account without approving or granting membership');
$assert($club->sponsors()->profile($partnerContact)['organization']===$invitation['organization'],'Invited partner receives its organization details');
$deny(fn()=>$partners->savePartner($admin,['category'=>'dining-social','name'=>'QA Local Partner','summary'=>'Disposable local-only profile','status'=>'draft','sort_order'=>1]),422,'New listings require an existing Vendor / Sponsor account');
$draftPartner=$partners->savePartner($admin,['account'=>$linkedPartnerAccount,'category'=>'dining-social','name'=>'QA Local Partner','summary'=>'Disposable local-only profile','status'=>'draft','sort_order'=>1]);
$assert(array_sum(array_map(fn($c)=>count($c['partners']),$partners->publicDirectory($iris)))===0,'draft partner is private to Level 1');
$deny(fn()=>$partners->issueCode($referredUser,$draftPartner),404,'draft partner cannot issue a member code');
$deny(fn()=>$partners->issueCode($fullMember,$draftPartner),403,'pending account cannot issue a member code');
$deny(fn()=>$partners->savePartner($admin,['partner'=>$draftPartner,'category'=>'dining-social','name'=>'QA Local Partner','summary'=>'Disposable local-only profile','benefit'=>'Test offer','status'=>'published']),422,'Unreviewed partner cannot publish a benefit');
$club->sponsors()->review($admin,$linkedPartnerAccount,true);
$partners->savePartner($admin,['partner'=>$draftPartner,'category'=>'dining-social','name'=>'QA Local Partner','summary'=>'Disposable local-only profile',
    'area'=>'Broward','benefit'=>'Local QA benefit','website'=>'https://example.test/qa','status'=>'published','sort_order'=>1]);
$logoImage=imagecreatetruecolor(12,8); imagefill($logoImage,0,0,imagecolorallocate($logoImage,250,240,220));
ob_start(); imagepng($logoImage); $logoBytes=ob_get_clean(); imagedestroy($logoImage);
$deny(fn()=>$partners->saveLogo($staff,$draftPartner,$logoBytes),403,'Level 4 cannot upload a partner logo');
$partners->saveLogo($admin,$draftPartner,$logoBytes);
$assert(str_starts_with($partners->logo($referredUser,$draftPartner),"\xff\xd8"),
    'approved member can receive a normalized real uploaded logo');
$deny(fn()=>$partners->logo($fullMember,$draftPartner),403,'pending account cannot fetch a partner logo');
$assert(clubAction($club,'partner-code-issue',['partner'=>$draftPartner],$referredSession['token'])['message']==='Your private benefit code is ready below. Show it when you use the offer.',
    'member can request a code through the real panel action');
$code=$partners->issueCode($referredUser,$draftPartner);
$assert(preg_match('/\AWM-[A-F0-9]{10}\z/',$code)===1 && $partners->issueCode($referredUser,$draftPartner)===$code,
    'member receives one stable unredeemed partner code on demand');
$referredGuide=$partners->publicDirectory($referredUser);
$referredDining=array_values(array_filter($referredGuide,fn($c)=>$c['slug']==='dining-social'))[0];
$irisDining=array_values(array_filter($partners->publicDirectory($iris),fn($c)=>$c['slug']==='dining-social'))[0];
$assert($referredDining['partners'][0]['member_code']===$code && $irisDining['partners'][0]['member_code']==='',
    'private member guide shows the code only to its owner');
$assert($partners->codes($admin,$code)[0]['member_email']===$referredUser['email'],
    'Level 1 can look up the actual member and offer behind a code');
$assert($partners->codes($staff,$code)[0]['member_email']===$referredUser['email'],
    'Level 4 can verify a member benefit code without editing partners');
$deny(fn()=>$partners->redeemCode($referredUser,$code),403,'member cannot mark own code as used');
$assert(clubAction($club,'partner-code-redeem',['code'=>$code],$staffSession['token'])['message']==='Benefit code marked as used.',
    'Level 4 manager can mark a verified code used through the panel action');
$deny(fn()=>$partners->redeemCode($admin,$code),409,'single-use partner code cannot be redeemed twice');
$assert($partners->codes($admin,$code)[0]['redeemed_at']!==null,
    'redemption is persisted for manager review');
$newCode=$partners->issueCode($referredUser,$draftPartner);
$assert($newCode!==$code,'a later visit can issue a new code after the prior code is used');
$club->setMember($admin,$referredUser['id'],'suspended');
$deny(fn()=>$partners->redeemCode($admin,$newCode),409,'suspended member code cannot be redeemed');
$club->restoreSuspendedMember($admin,$referredUser['id']);
$publicPartners=$partners->publicDirectory($iris);
$dining=array_values(array_filter($publicPartners,fn($c)=>$c['slug']==='dining-social'))[0];
$assert(count($dining['partners'])===1 && $dining['partners'][0]['name']==='QA Local Partner' && !isset($dining['partners'][0]['email']),
    'published partner appears in correct member category without private contact data');
$club->deleteAccount($referredUser,$referred['password']);
$assert($partners->codes($admin,$newCode)===[] && $club->user($referredSession['token'])===null,
    'member account deletion also removes issued benefit codes');
$partners->saveCategory($admin,['category'=>'dining-social','description'=>'Curated local restaurants.','sort_order'=>0,'image_url'=>'']);
$assert($partners->publicDirectory($iris)[0]['slug']==='dining-social' && $partners->publicDirectory($iris)[0]['description']==='Curated local restaurants.',
    'Level 1 can reorder and edit approved category copy');
$deny(fn()=>$partners->saveCategory($admin,['category'=>'dining-social','description'=>'Valid','sort_order'=>0,'image_url'=>'https://example.test/fake.jpg']),422,
    'unapproved remote category image is rejected');
$partners->savePartner($admin,['partner'=>$draftPartner,'category'=>'dining-social','name'=>'QA Local Partner','summary'=>'Disposable local-only profile','status'=>'draft','sort_order'=>1]);
$assert($partners->publicDirectory($iris)[0]['partners']===[],'unpublishing removes partner from member directory');

$crm=$club->crm();
$deny(fn()=>$crm->options($iris),403,'members cannot browse private Waterfront CRM configuration');
$assert($crm->options($admin)===['category'=>[],'stage'=>[],'status'=>[]],
    'Waterfront CRM starts empty and does not import VNV Events contacts or taxonomies');
$category=$crm->saveOption($admin,['type'=>'category','name'=>'Preferred partner']);
$stage=$crm->saveOption($staff,['type'=>'stage','name'=>'Initial outreach','sort_order'=>'10']);
$status=$crm->saveOption($admin,['type'=>'status','name'=>'To Be Contacted']);
$assert(count($crm->options($staff)['category'])===1 && count($crm->options($staff)['stage'])===1,
    'Levels 1 and 4 can create CRM categories, stages and statuses');
$deny(fn()=>$crm->saveOption($iris,['type'=>'category','name'=>'Unauthorized']),403,
    'members cannot change CRM configuration');
$deny(fn()=>$crm->saveOption($admin,['type'=>'category','name'=>'Preferred partner']),409,
    'CRM taxonomy rejects duplicate names');
$crmLead=$crm->saveLead($staff,['name'=>'QA Waterfront Contact','email'=>'waterfront-crm@example.test','phone'=>'+13055550111',
    'address'=>'Broward','language'=>'english','comments'=>'Disposable local-only CRM test',
    'category'=>$category,'stage'=>$stage,'status'=>$status]);
$assert($crm->lead($admin,$crmLead)['name']==='QA Waterfront Contact' && count($crm->leads($staff))===1,
    'Level 4 creates an isolated lead visible to Level 1');
$deny(fn()=>$crm->saveLead($admin,['name'=>'Duplicate','email'=>'waterfront-crm@example.test','phone'=>'+13055550112',
    'category'=>$category,'stage'=>$stage,'status'=>$status]),409,
    'CRM prevents duplicate lead email addresses');
$deny(fn()=>$crm->lead($iris,$crmLead),403,'member cannot read lead contact data');
$deny(fn()=>$crm->saveLead($admin,['name'=>'Invalid','email'=>'bad','phone'=>'1','category'=>$category,'stage'=>$stage,'status'=>$status]),422,
    'lead creation validates contact fields on the server');
$assert(count($crm->leads($admin,['search'=>'waterfront-crm@example.test','category'=>$category,'stage'=>$stage,'status'=>$status]))===1,
    'CRM lead filters work across contact, category, stage and status');
$secondStage=$crm->saveOption($admin,['type'=>'stage','name'=>'Proposal','sort_order'=>'20']);
$secondStatus=$crm->saveOption($admin,['type'=>'status','name'=>'In Progress']);
$crm->saveLead($staff,['lead'=>$crmLead,'name'=>'QA Waterfront Contact','email'=>'waterfront-crm@example.test','phone'=>'+13055550111',
    'address'=>'Broward','language'=>'english','comments'=>'Follow-up needed','change_note'=>'Client requested details',
    'category'=>$category,'stage'=>$secondStage,'status'=>$secondStatus]);
$history=$crm->history($admin,$crmLead);
$assert(count($history)===2 && $history[0]['old_status']==='To Be Contacted' && $history[0]['new_status']==='In Progress'
    && $history[0]['old_stage']==='Initial outreach' && $history[0]['new_stage']==='Proposal',
    'stage and status changes retain a dated audit trail with prior values');
$crm->archive($admin,$crmLead,true);
$assert($crm->leads($admin)===[] && count($crm->leads($staff,['archived'=>'1']))===1,
    'archived leads leave the active table and remain searchable');
$crm->archive($staff,$crmLead,false);
$assert(count($crm->leads($admin))===1,'Level 4 can restore an archived lead');

$_ENV['WATERFRONT_ENV']='production';
$_ENV['WATERFRONT_COMMUNITY_ENABLED']='0';
$deny(fn()=>$community->galleries($iris),404,'private media endpoints fail closed when disabled in production');
echo "$checks checks passed.\n";
