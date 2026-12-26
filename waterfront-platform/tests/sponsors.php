<?php
declare(strict_types=1);

$_ENV['WATERFRONT_MEMBERSHIP_WORKFLOW_ENABLED']='1';
$_ENV['WATERFRONT_ENV']='production';
$_ENV['WATERFRONT_COMMUNITY_ENABLED']='0';
require dirname(__DIR__) . '/src/bootstrap.php';
require dirname(__DIR__) . '/src/actions.php';
$db=new PDO('sqlite::memory:',options:[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$db->exec('PRAGMA foreign_keys=ON');
$db->exec(file_get_contents(dirname(__DIR__).'/database/schema.sql'));
$mail=[];
$club=new Club($db,static function ($email,$purpose,$token) use (&$mail): void {$mail[$email][$purpose]=$token;});
$checks=0;
$assert=static function (bool $ok,string $label) use (&$checks): void {if (!$ok) throw new RuntimeException('FAIL '.$label); echo "PASS $label\n"; $checks++;};
$deny=static function (Closure $call,int $status,string $label) use ($assert): void {
    try {$call();} catch (ClubError $error) {$assert($error->status===$status,$label);return;}
    $assert(false,$label);
};
$create=static function (string $tag,string $role='member') use ($club,$db,&$mail): array {
    $email=$tag.'@example.test';
    $club->signup(['email'=>$email,'name'=>ucfirst($tag),'password'=>'Strong-QA-phrase-84','adult_terms'=>true,'county'=>'Broward']);
    $club->confirm(['token'=>$mail[$email]['verify']],true);
    if ($role!=='member') $db->prepare("UPDATE club_users SET role=?,status='active' WHERE email=?")->execute([$role,$email]);
    $token=$club->login(['email'=>$email,'password'=>'Strong-QA-phrase-84'])['token'];
    return [$club->user($token),$token];
};
[$admin,$adminToken]=$create('admin','admin');
[$member,$memberToken]=$create('member');
[$other,$otherToken]=$create('other');
$sponsors=$club->sponsors();
$description = "**Studio**\r\n- ".str_repeat('é', 1987);
[, $savedDescription] = Sponsors::organizationDetails(['organization'=>'QA Studio','description'=>$description]);
$assert(mb_strlen($savedDescription)===2000 && !str_contains($savedDescription,"\r"),'2,000 characters including a normalized line break are accepted');
$deny(fn()=>Sponsors::organizationDetails(['organization'=>'QA Studio','description'=>$description.'x']),422,'overlong business description is rejected');
$assert(Partners::suggestedSummary($savedDescription)==='' && Partners::suggestedSummary('**Studio**')==='Studio','short listing suggestions stay plain and within their own limit');
$deny(fn()=>$sponsors->save($admin,['organization'=>'Wrong','description'=>'No']),403,'only Level 5 can submit sponsor profile');
$deny(fn()=>$sponsors->save($member,['organization'=>'QA Studio','description'=>'Local-only fixture','website'=>'javascript:alert(1)']),422,'unsafe sponsor URL rejected');
$sponsors->save($member,['organization'=>'QA Studio','description'=>'Disposable sponsor fixture','website'=>'https://example.test/']);
$assert($sponsors->profile($member)['state']==='pending' && !$sponsors->active($member),'submission alone never grants sponsor access');
$deny(fn()=>$sponsors->directory($member),403,'pending member cannot browse sponsor directory');
$deny(fn()=>$sponsors->review($member,$member['id'],true),403,'member cannot approve own sponsor profile');
$request=$club->membership(); $offers=$club->membershipOffers();
$request->review($admin,$member['id'],'initial','offer_pending');
$requestId=array_values(array_filter($request->queue($admin)['applicants'],static fn($row)=>$row['id']===$member['id']))[0]['request_id'];
$deny(fn()=>$offers->saveDraft($admin,$requestId,'Sponsor 2027','125.00','Disposable signed agreement.','sponsor'),409,'unapproved sponsor profile cannot receive sponsor offer');
$sponsors->review($admin,$member['id'],true);
$assert($sponsors->profile($member)['state']==='approved' && !$sponsors->active($member),'profile approval alone does not activate sponsor');
$offer=$offers->saveDraft($admin,$requestId,'Sponsor 2027','125.00','Disposable signed sponsor agreement.','sponsor');
$assert($offers->forRequest($admin,$requestId)['program']==='sponsor','offer program is separately marked');
$offers->issue($admin,$requestId);
$assert($offers->forMember($member)[0]['program']==='sponsor' && !$sponsors->active($member),'issued sponsor offer alone grants nothing');
$offers->sign($member,$offer,'Member Example',true);
$assert(!$sponsors->active($member),'signed sponsor agreement alone grants nothing');
$expires=(new DateTimeImmutable('now',new DateTimeZone('America/New_York')))->modify('+1 year')->format('Y-m-d');
$club->manualMemberships()->grant($admin,$offer,'complimentary','','Disposable test sponsor activation',$expires);
$member=$club->user($memberToken);
$assert($sponsors->active($member),'fulfilled sponsor agreement activates annual sponsor program');
$assert(!$club->hostCrm()->available($member),'Complimentary activation does not grant the organizer CRM');
$assert(count($sponsors->directory($member))===1 && !isset($sponsors->directory($member)[0]['email']),
    'approved member sees only entitled sponsor business fields');
$club->community()->saveProfile($member,'Short private introduction','Broward',false);
$assert($club->community()->profile($member)['bio']==='Short private introduction','Level 5 private profile works while photo galleries are disabled');
$assert($club->community()->connections($member)['suggestions']===[],'optional private connections load without a public directory');
$club->community()->setConnectionVisibility($member,true);
$assert($club->community()->connections($member)['enabled']===true,'Level 5 can opt into private connection requests');
$assert(!$sponsors->active($other),'ordinary Level 5 never inherits sponsor program');
$sponsors->save($member,['organization'=>'QA Studio','description'=>'Edited, requires another review']);
$assert(!$sponsors->active($member),'editing sponsor profile suspends sponsor privileges until reviewed');
$assert($sponsors->directory($member)===[],'pending edited profile disappears from sponsor directory');
$sponsors->review($admin,$member['id'],true);
$assert($sponsors->active($member),'approved edit restores existing current sponsor term');
$assert(!$sponsors->save($member,['organization'=>'QA Studio','description'=>'Edited, requires another review']) && $sponsors->active($member),
    'resubmitting the same information does not undo sponsor approval');
$club->setMember($admin,$member['id'],'suspended');
$assert(!$sponsors->active($club->user($memberToken) ?? ['role'=>'member','status'=>'suspended','id'=>$member['id']]),'suspension revokes sponsor access');
$club->community()->saveProfile($other,'Mi presentación privada','Sunrise',true);
$pendingProfile = clubHome($club,$other);
$assert($pendingProfile['member_profile']['bio']==='Mi presentación privada' && !(int)$pendingProfile['member_profile']['tag_opt_in'],
    'verified applicants can set up a private profile before approval, without photo-tag eligibility');
$assert($pendingProfile['user']['status']==='pending' && $pendingProfile['connections']===null && $pendingProfile['sponsor_directory']===[],
    'creating a profile never grants membership, connections or directory access');
$deny(fn()=>$club->community()->profile($admin),403,'operator has no access to another person’s private profile');
$assert((int)$db->query("SELECT COUNT(*) FROM club_sponsor_profiles")->fetchColumn()===1,'sponsor record remains auditable after suspension');
$gateway=new class implements MembershipPaymentGateway {
    public ?object $session=null;
    public function create(array $offer,string $account): object {
        return $this->session=(object)['id'=>'cs_test_'.bin2hex(random_bytes(10)),'status'=>'open',
            'url'=>'https://checkout.stripe.com/c/pay/test_sponsor','payment_status'=>'unpaid','mode'=>'payment',
            'currency'=>'usd','amount_total'=>(int)$offer['amount_cents'],
            'metadata'=>(object)['waterfront_program'=>'membership','offer_id'=>$offer['id'],'user_id'=>$offer['user_id']],
            'payment_intent'=>null];
    }
    public function retrieve(string $sessionId,string $account): object {return $this->session;}
};
[$paidSponsor,$paidToken]=$create('paidsponsor');
$sponsors->save($paidSponsor,['organization'=>'Paid QA Sponsor','description'=>'Disposable checkout test']);
$sponsors->review($admin,$paidSponsor['id'],true);
$request->review($admin,$paidSponsor['id'],'initial','offer_pending');
$paidRequest=array_values(array_filter($request->queue($admin)['applicants'],static fn($row)=>$row['id']===$paidSponsor['id']))[0]['request_id'];
$paidOffer=$offers->saveDraft($admin,$paidRequest,'Sponsor membership','250.00','Signed sponsor test agreement.','sponsor');
$offers->issue($admin,$paidRequest);
$offers->sign($paidSponsor,$paidOffer,'Paid Sponsor',true);
$payments=new MembershipPayments($db,$club,$gateway);
$assert(str_starts_with($payments->createLink($admin,$paidOffer,'platform'),'https://checkout.stripe.com/'),'sponsor can receive private payment link after signing');
$gateway->session->status='complete'; $gateway->session->payment_status='paid';
$gateway->session->payment_intent=(object)['id'=>'pi_test_'.bin2hex(random_bytes(10)),'status'=>'succeeded',
    'latest_charge'=>(object)['amount_captured'=>25000,'amount_refunded'=>0]];
$payments->reconcile($gateway->session->id,'platform');
$assert($club->user($paidToken)['status']==='pending' && !$sponsors->active($paidSponsor),'verified sponsor payment does not activate access');
$club->manualMemberships()->grant($admin,$paidOffer,'verified_checkout','','Verified sponsor payment reviewed.',$expires);
$assert($sponsors->active($club->user($paidToken)),'Level 1 activates sponsor after provider payment');
$paid=$club->user($paidToken);
$crm=$club->hostCrm();
$assert($crm->available($paid) && !$crm->available($other),'Paid CRM is restricted to the eligible sponsor');
$crm->save($paid,['name'=>'QA guest','phone'=>'+1 305 555 0101','category'=>'guests','notes'=>'=1+2']);
$contact=$crm->contacts($paid,'qa','guests')[0];
$deny(fn()=>$crm->csv($other,'','',''),403,'A different member cannot export the sponsor CRM');
$deny(fn()=>$crm->save($paid,['name'=>'QA guest','category'=>'guests','source'=>Club::issueId()]),403,'A contact cannot reference an unrelated event');
$assert(str_contains($crm->csv($paid,'qa','guests',''),"'=1+2") && !str_contains($crm->csv($paid,'','attendees',''),'QA guest'),'Filtered CSV neutralizes spreadsheet formulas');
$crm->save($paid,['contact'=>$contact['id'],'name'=>'QA guest','category'=>'attendees']);
$assert(count($crm->contacts($paid,'','attendees'))===1,'Editing updates the original contact');
$crm->remove($paid,$contact['id']);
$assert(!$crm->contacts($paid),'A sponsor can remove a manual contact');
$club->setMember($admin,$paid['id'],'suspended');
$assert(!$crm->available($paid),'A suspended sponsor loses CRM access immediately');
echo "$checks sponsor checks passed.\n";
