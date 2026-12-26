<?php
declare(strict_types=1);

$_ENV['WATERFRONT_MEMBERSHIP_WORKFLOW_ENABLED'] = '1';
require dirname(__DIR__) . '/src/bootstrap.php';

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
$admin = $create('owner','admin');
$staff = $create('manager','staff');
$member = $create('member');
$other = $create('other');
$offers = $club->membershipOffers();
$requests = $club->membership();
$deny(fn()=>$offers->saveDraft($staff,Club::issueId(),'Annual membership','99.00','Approved legal text.'),409,'unreviewed application cannot receive agreement');
$requests->review($staff,$member['id'],'initial','offer_pending');
$requestId = array_values(array_filter($requests->queue($staff)['applicants'], static fn($row)=>$row['id']===$member['id']))[0]['request_id'];
$deny(fn()=>$offers->saveDraft($member,$requestId,'Annual membership','99.00','Approved legal text.'),403,'member cannot author agreement');
$deny(fn()=>$offers->saveDraft($staff,$requestId,'Annual membership','99.00',''),422,'agreement text is required');
$deny(fn()=>$offers->saveDraft($staff,$requestId,'Annual membership','0.00','Approved legal text.'),422,'positive amount is required');
$id = $offers->saveDraft($staff,$requestId,'Annual membership','99.00','Approved legal text.');
$assert($offers->forMember($member)===[],'draft is private to staff');
$offers->saveDraft($admin,$requestId,'Annual membership 2027','101.25','Final approved text.');
$draft = $offers->forRequest($staff,$requestId);
$assert($draft['id']===$id && (int)$draft['amount_cents']===10125 && $draft['agreement_text']==='Final approved text.','staff may edit the draft');
$offers->issue($staff,$requestId);
$assert(count($offers->forMember($member))===1 && $offers->forMember($member)[0]['state']==='offered','issued exact offer is visible to member');
$deny(fn()=>$offers->saveDraft($admin,$requestId,'Changed','1.00','Changed.'),409,'issued offer is immutable');
$deny(fn()=>$offers->issue($admin,$requestId),409,'offer cannot be issued twice');
$deny(fn()=>$offers->sign($other,$id,'Other Person',true),409,'another member cannot sign');
$deny(fn()=>$offers->sign($member,$id,'Member',false),422,'electronic consent is mandatory');
$deny(fn()=>$offers->signedPdf($member,$id),404,'PDF unavailable before signing');
$offers->sign($member,$id,'Member Example',true);
$pdf = $offers->signedPdf($member,$id);
if (is_string(getenv('WATERFRONT_PDF_QA_PATH')) && getenv('WATERFRONT_PDF_QA_PATH') !== '') {
    file_put_contents(getenv('WATERFRONT_PDF_QA_PATH'),$pdf);
}
$assert(str_starts_with($pdf,'%PDF-') && strlen($pdf)>1000,'signed agreement renders a PDF');
$assert($offers->signedPdf($staff,$id)===$pdf,'staff receives exact signed PDF');
$assert($offers->forMember($member)[0]['state']==='signed','agreement state is signed');
$deny(fn()=>$offers->sign($member,$id,'Member Example',true),409,'signature cannot be replayed');
$deny(fn()=>$offers->signedPdf($other,$id),404,'another member cannot read PDF');
$assert($club->user($club->login(['email'=>'member@example.test','password'=>'QA-strong-phrase-88'])['token'])['status']==='pending','signature never grants membership access');
$deny(fn()=>$club->deleteAccount($member,'QA-strong-phrase-88'),409,'self-service deletion cannot erase signed agreement');
$assert($offers->signedPdf($admin,$id)===$pdf,'signed PDF survives attempted account deletion');
$club->community()->saveArea($member,'Private test location');
$club->deleteAccount($member,'QA-strong-phrase-88',true);
$assert($offers->signedPdf($admin,$id)===$pdf,'confirmed deletion retains the original signed agreement');
$assert(!(new WaterfrontIdentityRepository($db))->byEmail($member['email'])
    && !$db->query("SELECT 1 FROM club_profiles WHERE user_id='{$member['id']}'")->fetchColumn()
    && !$db->query("SELECT 1 FROM club_tokens WHERE user_id='{$member['id']}'")->fetchColumn(),
    'deletion removes personal data and sessions even when an agreement must be retained');
$db->prepare('UPDATE club_membership_offers SET signed_pdf=? WHERE id=?')->execute(['tampered',$id]);
try { $offers->signedPdf($admin,$id); $assert(false,'tampering detected'); }
catch (RuntimeException $error) { $assert(str_contains($error->getMessage(),'integrity'),'tampering detected'); }
echo "$checks membership-offer checks passed.\n";
