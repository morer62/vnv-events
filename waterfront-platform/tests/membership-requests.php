<?php
declare(strict_types=1);

$_ENV['WATERFRONT_MEMBERSHIP_WORKFLOW_ENABLED'] = '1';
require dirname(__DIR__) . '/src/bootstrap.php';
require dirname(__DIR__) . '/src/actions.php';

$db = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$db->exec('PRAGMA foreign_keys=ON');
$db->exec(file_get_contents(dirname(__DIR__) . '/database/schema.sql'));
$mail = [];
$club = new Club($db, static function ($email,$purpose,$token) use (&$mail): void { $mail[$email][$purpose] = $token; });
$checks = 0;
$assert = static function (bool $ok, string $label) use (&$checks): void {
    if (!$ok) throw new RuntimeException('FAIL: ' . $label);
    echo "PASS $label\n";
    $checks++;
};
$deny = static function (Closure $call, int $status, string $label) use ($assert): void {
    try { $call(); } catch (ClubError $error) { $assert($error->status === $status, $label); return; }
    $assert(false,$label);
};
$create = static function (string $tag, string $role='member') use ($club,$db,&$mail): array {
    $email = $tag . '@example.test';
    $club->signup(['email'=>$email,'name'=>ucfirst($tag),'password'=>'QA-strong-phrase-88','adult_terms'=>true,'county'=>'Broward']);
    $club->confirm(['token'=>$mail[$email]['verify']],true);
    if ($role !== 'member') $db->prepare("UPDATE club_users SET role=?,status='active' WHERE email=?")->execute([$role,$email]);
    return $club->user($club->login(['email'=>$email,'password'=>'QA-strong-phrase-88'])['token']);
};
$admin = $create('administrator','admin');
$staff = $create('manager','staff');
$applicant = $create('applicant');
$membership = $club->membership();
$assert(MembershipRequests::enabled(), 'review workflow enabled in isolated test');
$deny(fn()=>$membership->queue($applicant),403,'member cannot read application queue');
$deny(fn()=>$club->setMember($admin,$applicant['id'],'active'),409,'direct activation is blocked before contract and payment');
$assert(count($membership->queue($staff)['applicants'])===1,'Level 4 can review the application queue');
$membership->review($staff,$applicant['id'],'initial','offer_pending');
$queue = $membership->queue($admin);
$assert($queue['applicants'][0]['review_state']==='offer_pending','Level 4 can approve for contract');
$assert($club->user($club->login(['email'=>'applicant@example.test','password'=>'QA-strong-phrase-88'])['token'])['status']==='pending','offer approval never grants access');
$deny(fn()=>$membership->review($admin,$applicant['id'],'initial','offer_pending'),409,'application cannot be reviewed twice');
$deny(fn()=>$membership->review($applicant,$applicant['id'],'initial','declined'),403,'member cannot decide own application');
$second = $create('second');
$membership->review($admin,$second['id'],'initial','declined');
$reviewedSecond = array_values(array_filter($membership->queue($admin)['applicants'], static fn($row) => $row['id'] === $second['id']));
$assert(($reviewedSecond[0]['review_state'] ?? '')==='declined','declined application remains auditable');
$deny(fn()=>$membership->review($staff,$second['id'],'initial','offer_pending'),409,'declined application cannot be silently reopened');
$deny(fn()=>$membership->requestRenewal($applicant),403,'pending applicant cannot request renewal');
// Existing active fixture: no term or payment is created by this request workflow.
$db->prepare("UPDATE club_users SET status='active' WHERE id=?")->execute([$applicant['id']]);
$applicant['status'] = 'active';
$id = $membership->requestRenewal($applicant);
$assert($id === $membership->requestRenewal($applicant),'repeated renewal request is idempotent');
$assert(count($membership->queue($staff)['renewals'])===1,'renewal is visible to Level 4');
$membership->review($staff,$applicant['id'],'renewal','offer_pending');
$assert($membership->memberRequests($applicant)[0]['state']==='offer_pending','member can see latest renewal review');
$deny(fn()=>$membership->review($staff,$applicant['id'],'renewal','declined'),409,'renewal cannot be reviewed twice');
$paidAt = strtotime('2026-12-09 15:00:00 UTC');
$expiry = strtotime('2027-02-01 00:00:00 UTC');
[$start,$end] = MembershipRequests::renewalDates($paidAt,$expiry);
$assert($start===$expiry && $end===strtotime('2028-02-01 00:00:00 UTC'),'early renewal begins at current expiry');
$assert(MembershipRequests::renewalDates($paidAt,$paidAt-1)[0]===$paidAt,'expired renewal begins at verified payment time');
echo "$checks membership checks passed.\n";
