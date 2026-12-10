<?php
declare(strict_types=1);

$_ENV['WATERFRONT_MEMBERSHIP_WORKFLOW_ENABLED'] = '1';
require dirname(__DIR__) . '/src/bootstrap.php';

$db = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$db->exec('PRAGMA foreign_keys=ON');
$db->exec(file_get_contents(dirname(__DIR__) . '/database/schema.sql'));
$mail = [];
$club = new Club($db, static function ($email,$purpose,$token) use (&$mail): void { $mail[$email][$purpose]=$token; });
$checks=0;
$assert=static function (bool $ok,string $label) use (&$checks): void { if (!$ok) throw new RuntimeException('FAIL '.$label); echo "PASS $label\n"; $checks++; };
$deny=static function (Closure $call,int $status,string $label) use ($assert): void {
    try { $call(); } catch (ClubError $error) { $assert($error->status===$status,$label); return; }
    $assert(false,$label);
};
$create=static function (string $tag,string $role='member') use ($club,$db,&$mail): array {
    $email=$tag.'@example.test';
    $club->signup(['email'=>$email,'name'=>ucfirst($tag),'password'=>'QA-strong-phrase-88','adult_terms'=>true,'county'=>'Broward']);
    $club->confirm(['token'=>$mail[$email]['verify']],true);
    if ($role!=='member') $db->prepare("UPDATE club_users SET role=?,status='active' WHERE email=?")->execute([$role,$email]);
    return $club->user($club->login(['email'=>$email,'password'=>'QA-strong-phrase-88'])['token']);
};
$admin=$create('owner','admin'); $staff=$create('staff','staff'); $member=$create('member');
$requests=$club->membership(); $offers=$club->membershipOffers(); $manual=$club->manualMemberships();
$requests->review($admin,$member['id'],'initial','offer_pending');
$requestId=$requests->queue($admin)['applicants'][0]['request_id'];
$offerId=$offers->saveDraft($admin,$requestId,'Annual membership','120.00','Approved agreement text for this test.');
$expires=(new DateTimeImmutable('now',new DateTimeZone('America/New_York')))->modify('+1 year')->format('Y-m-d');
$deny(fn()=>$manual->grant($admin,$offerId,'complimentary','','Approved for launch testing',$expires),409,'unsigned offer cannot be manually activated');
$offers->issue($admin,$requestId);
$offers->sign($member,$offerId,'Test Member',true);
$deny(fn()=>$manual->grant($staff,$offerId,'complimentary','','Approved for launch testing',$expires),403,'Level 4 cannot grant a term');
$deny(fn()=>$manual->grant($admin,$offerId,'external_payment','','External payment confirmed',$expires),422,'external payment needs a reference');
$deny(fn()=>$manual->grant($admin,$offerId,'complimentary','','Short',$expires),422,'reason is mandatory');
$term=$manual->grant($admin,$offerId,'complimentary','','Approved for launch testing',$expires);
$assert(str_starts_with($term['provider_session'],'manual_') && (int)$term['amount_cents']===0,'complimentary term is never a Stripe payment');
$assert($db->query("SELECT grant_type FROM club_manual_membership_grants")->fetchColumn()==='complimentary','manual grant provenance is durable');
$assert($db->query("SELECT status FROM club_users WHERE email='member@example.test'")->fetchColumn()==='active','member gains access after signed manual approval');
$assert($offers->forRequest($admin,$requestId)['grant_type']==='complimentary','offer shows correct fulfillment source');
$deny(fn()=>$manual->grant($admin,$offerId,'complimentary','','Again for duplicate test',$expires),409,'same offer cannot be fulfilled twice');
$assert((int)$db->query('SELECT COUNT(*) FROM club_membership_terms')->fetchColumn()===1,'duplicate does not add a term');
$second=$create('second');
$requests->review($admin,$second['id'],'initial','offer_pending');
$secondRequest=$db->query("SELECT id FROM club_membership_requests WHERE user_id='".$second['id']."'")->fetchColumn();
$secondOffer=$offers->saveDraft($admin,$secondRequest,'Annual membership','150.00','Second approved agreement.');
$offers->issue($admin,$secondRequest);
$offers->sign($second,$secondOffer,'Second Member',true);
$paid=$manual->grant($admin,$secondOffer,'external_payment','MANUAL-RECEIPT-001','Confirmed external receipt for this member',$expires);
$assert((int)$paid['amount_cents']===15000 && $offers->forRequest($admin,$secondRequest)['grant_type']==='external_payment','external payment is labeled and linked to the offer');
$assert((int)$db->query("SELECT COUNT(*) FROM club_membership_checkouts")->fetchColumn()===0,'manual grants create no Stripe checkout');
$member=$club->user($club->login(['email'=>'member@example.test','password'=>'QA-strong-phrase-88'])['token']);
$renewal=$requests->requestRenewal($member);
$requests->review($admin,$member['id'],'renewal','offer_pending');
$renewalOffer=$offers->saveDraft($admin,$renewal,'Annual renewal','120.00','Renewal agreement text.');
$offers->issue($admin,$renewal);
$offers->sign($member,$renewalOffer,'Test Member',true);
$renewalExpiry=(new DateTimeImmutable('now',new DateTimeZone('America/New_York')))->modify('+2 years')->format('Y-m-d');
$renewalTerm=$manual->grant($admin,$renewalOffer,'complimentary','','Approved member renewal exception',$renewalExpiry);
$assert((int)$renewalTerm['starts_at']===(int)$term['ends_at'],'manual renewal begins when existing term ends');
$assert((int)$db->query('SELECT COUNT(*) FROM club_membership_terms')->fetchColumn()===3,'initial and renewal terms remain recorded');
echo "$checks manual membership checks passed.\n";
