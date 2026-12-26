<?php
declare(strict_types=1);

$_ENV['WATERFRONT_ENV']='local';
$_ENV['WATERFRONT_MEMBERSHIP_WORKFLOW_ENABLED']='0';
$_ENV['WATERFRONT_TEST_CHECKOUT_ENABLED']='1';
$_ENV['WATERFRONT_LIVE_CHECKOUT_ENABLED']='0';
$_ENV['WATERFRONT_PAYMENT_SETTINGS_KEY']=base64_encode(random_bytes(32));
require dirname(__DIR__).'/src/bootstrap.php';
require dirname(__DIR__).'/src/actions.php';

final class AnnualFixtureGateway implements MembershipPaymentGateway
{
    public array $rows = [];
    public function create(array $offer, string $account): object
    {
        $sid='cs_test_'.bin2hex(random_bytes(12));
        return $this->rows[$sid]=(object)[
            'id'=>$sid,'url'=>'https://checkout.stripe.com/c/pay/'.$sid,'status'=>'open','mode'=>'payment',
            'payment_status'=>'unpaid','currency'=>'usd','amount_total'=>(int)$offer['amount_cents'],'livemode'=>false,
            'metadata'=>(object)['waterfront_program'=>empty($offer['isolated_sandbox'])?'membership':'membership_sandbox','offer_id'=>$offer['id'],'user_id'=>$offer['user_id']],
        ];
    }
    public function retrieve(string $sessionId, string $account): object { return $this->rows[$sessionId]; }
    public function paid(string $sessionId): void
    {
        $s=$this->rows[$sessionId];
        $s->status='complete'; $s->payment_status='paid';
        $s->payment_intent=(object)['id'=>'pi_test_'.bin2hex(random_bytes(12)), 'status'=>'succeeded',
            'latest_charge'=>(object)['amount_captured'=>$s->amount_total,'amount_refunded'=>0]];
    }
}

$db=new PDO('sqlite::memory:',options:[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$db->exec('PRAGMA foreign_keys=ON');
$db->exec(file_get_contents(dirname(__DIR__).'/database/schema.sql'));
$mail=[];
$club=new Club($db,static function($email,$purpose,$token)use(&$mail){$mail[$email]=$token;});
$billing=$club->billing();
$check=static function(bool $condition,string $label):void {
    if (!$condition) throw new RuntimeException("FAIL: $label");
    echo "PASS $label\n";
};
$deny=static function(Closure $run,int $status)use($check):void {
    try { $run(); } catch (ClubError $e) { $check($e->status===$status,$e->getMessage()); return; }
    throw new RuntimeException("Expected rejection: $status");
};
$user=static function(string $tag,string $program='',string $role='member')use($db,$club,&$mail):array{
    $email=$tag.'@example.test';
    $club->signup(['email'=>$email,'name'=>ucfirst($tag),'password'=>'Annual-Presale-Check-654','county'=>'Broward','adult_terms'=>true,'program'=>$program]);
    $club->confirm(['token'=>$mail[$email]],true);
    if ($role!=='member') $db->prepare("UPDATE club_users SET role=?,status='active' WHERE email=?")->execute([$role,$email]);
    return $club->user($club->login(['email'=>$email,'password'=>'Annual-Presale-Check-654'])['token']);
};
$legacy=$user('registered-before-launch');
$admin=$user('owner','','admin');
$staff=$user('manager','','staff');
MembershipBilling::install($db);
$check($billing->path($legacy)['program']===null && !isset($billing->path($legacy)['founder_cents']),'No rate is reserved at registration');
$check((int)$billing->configuration()['member_cents']===29000 && !$billing->gate()['open'] && $billing->gate()['status']==='paused','USD annual rates installed with the switch initially off');
$deny(fn()=>$billing->toggle($staff,true),403);
$deny(fn()=>$billing->save($admin,'290','','0.99'),422);
$member=$user('member','member');
$other=$user('other','member');
$sponsor=$user('vendor','sponsor');
$db->exec('UPDATE club_membership_paths SET founder_cents=10150');
$billing->save($admin,'300','','29.00');
MembershipBilling::install($db);
$check(MembershipBilling::rate($billing->configuration(),'member')===30000,'Repeat migration preserves the current member rate');
$check(MembershipBilling::rate($billing->configuration(),'member','month')===2900,'Monthly rate is independent of the annual rate');
$check($billing->gate()['status']==='paused','Saving rates does not toggle checkout');
$billing->toggle($admin,true);
$check($billing->gate()['status']==='unavailable' && !$billing->gate()['open'],'An active switch needs a ready provider');
$deny(fn()=>$billing->request($legacy,[]),422);
$billing->profile($legacy,'member');
$deny(fn()=>$billing->request($member,[]),422);
ob_start(); imagepng(imagecreatetruecolor(20,20)); $profilePhoto=(string)ob_get_clean();
$club->applicationProfiles()->save($member,'A fictitious member for application QA.','9545550110',$profilePhoto);
$check((bool)$club->applicationProfiles()->details($admin,$member['id']),'Level 1 can read the application profile');
$profiles = $club->applicationProfiles();
$deny(fn()=>$profiles->savePreferences($member,['application_interests'=>array_fill(0,9,'Yoga')]),422);
$deny(fn()=>$profiles->savePreferences($member,['application_interests'=>['Yoga',' yoga ']]),422);
$deny(fn()=>$profiles->savePreferences($member,['social_instagram'=>'https://example.test/profile']),422);
$deny(fn()=>$profiles->savePreferences($member,['outings'=>['unknown']]),422);
$profiles->savePreferences($member, [
    'application_interests'=>['Yoga','Sailing','Picnics','Pottery','Brunch','Jazz','Cooking','Custom interest'],
    'outings'=>['son','partner'], 'social_facebook'=>'https://www.facebook.com/profile.php?id=123',
]);
$preferences = $profiles->details($admin,$member['id'])['preferences'];
$check(count($preferences['interests'])===8 && $preferences['outings']===['son','partner']
    && $preferences['social']['facebook']==='https://www.facebook.com/profile.php?id=123',
    'Application preferences retain custom interests, companions and full social links');
$deny(fn()=>$profiles->details($staff,$member['id']),403);
$deny(fn()=>$profiles->details($other,$member['id']),403);
$deny(fn()=>$club->applicationProfiles()->photo($staff,$member['id']),403);
$deny(fn()=>$club->applicationProfiles()->photo($other,$member['id']),403);
$billing->request($member,[]);
$deny(fn()=>$billing->request($member,[]),409);
$deny(fn()=>$billing->profile($member,'sponsor'),409);
$profiles->save($member,'A corrected introduction for review.','9545550111',null,[
    'county'=>'Palm Beach','name'=>'Updated Member','contact_email'=>'contact@example.test','area'=>'Private address',
]);
$profiles->savePreferences($member,['application_interests'=>['Sailing']]);
$contact=$club->managedAccount($admin,$member['id']);
$check($contact['name']==='Updated Member' && $contact['email']===$member['email'] && $contact['contact_email']==='contact@example.test'
    && $contact['phone']==='+1 (954) 555-0111' && $contact['county']==='Palm Beach','Requested application contact details are editable, preserving login identity');
$deny(fn()=>$profiles->save($member,'An invalid update to the county.','9545550112',null,['name'=>'Invalid','county'=>'Outside Florida']),422);
$check($club->managedAccount($admin,$member['id'])['name']==='Updated Member','A rejected update rolls back all contact changes');
$find=static function(array $who) use($db): string {
    $q=$db->prepare("SELECT id FROM club_membership_requests WHERE user_id=? AND kind='initial'"); $q->execute([$who['id']]);
    return (string)$q->fetchColumn();
};
$deny(fn()=>$billing->approve($staff,$find($member),false),403);
$billing->approve($admin,$find($member),false);
$deny(fn()=>$profiles->savePreferences($member,[]),409);
$deny(fn()=>$profiles->save($member,'A change after approval.','9545550112',null,['county'=>'Broward']),409);
$deny(fn()=>$billing->profile($member,'sponsor',true),409);
$check($profiles->details($admin,$member['id'])['preferences']['interests']===['Sailing'],'Approval freezes the submitted application');
$statement=$billing->statements($member)[0];
$offer=$statement['id'];
$check((int)$statement['amount_cents']===30000 && $statement['state']==='direct','Approval uses the current rate even with an old reservation');
$check(!$billing->statements($other),'Statements are scoped to account');
$giftMember=$user('complimentary-member','member');
$profiles->save($giftMember,'A fictitious member for courtesy QA.','9545550110',$profilePhoto);
$billing->request($giftMember,[]);
$billing->approve($admin,$find($giftMember),false);
$giftOffer=$billing->offerForRequest($find($giftMember));
$club->grantCourtesyTerm($admin,$giftMember['id'],'member','2027-12-31','Complimentary membership for QA');
$check($billing->statements($giftMember)[0]['request_state']==='fulfilled'
    && $club->memberAccess()->term($giftMember['id'])['complimentary'],'Complimentary access closes an unpaid member authorization');
$vendor=['organization'=>'Fixture Vendor','description'=>'Fixture business','vendor'=>'1','vendor_title'=>'Waterfront morning',
    'vendor_plan'=>'Monthly small-group wellness experience','vendor_price'=>'$15.00'];
$deny(fn()=>$billing->request($sponsor,array_diff_key($vendor,['vendor_title'=>true])),422);
$sponsorOnly=$user('sponsor-only','sponsor');
$billing->request($sponsorOnly,['organization'=>'Fixture Sponsor','description'=>'Sponsor without vendor commitments.','vendor'=>'0']);
$check($billing->path($sponsorOnly)['vendor_title']===null,'Sponsors can submit without a vendor experience');
$billing->request($sponsor,array_diff_key($vendor,['vendor'=>true]));
$deny(fn()=>$billing->approve($admin,$find($sponsor),true),422);
$billing->save($admin,'310','400','29','40');
$deny(fn()=>$billing->save($staff,'500','250','50','25'),403);
$deny(fn()=>$billing->save($admin,'300','','29','40'),422);
$check(MembershipBilling::rate($billing->configuration(),'sponsor')===40000,'An invalid or unauthorized edit cannot clear the sponsor rate');
$check((int)$billing->statements($member)[0]['amount_cents']===30000,'Changing rates preserves authorized payments');
$deny(fn()=>$billing->approve($admin,$find($sponsor),false),422);
$deny(fn()=>$billing->approve($admin,$find($sponsor),true),422);
$club->sponsors()->review($admin,$sponsor['id'],true);
$billing->approve($admin,$find($sponsor),true);
$sponsorOffer=$billing->statements($sponsor)[0];
$check((int)$sponsorOffer['amount_cents']===40000,'An experience host uses the sponsor rate');
$club->sponsors()->review($admin,$sponsorOnly['id'],true);
$billing->approve($admin,$find($sponsorOnly),false);
$check((int)$billing->statements($sponsorOnly)[0]['amount_cents']===40000,'A sponsor without an experience uses the same rate');

$providers=new PaymentProviders($db,$club,static fn()=>null);
$providerId=$providers->save($admin,['provider_type'=>'stripe','provider_name'=>'Sandbox fixture',
    'environment'=>'sandbox','public_key'=>'pk_test_fixture123','secret_key'=>'sk_test_fixture123','webhook_secret'=>'whsec_fixture123']);
$providers->verify($admin,$providerId); $providers->activate($admin,$providerId);
$db->exec('UPDATE club_membership_billing SET opens_at=2051875800');
$check($billing->gate()['sandbox'],'The legacy opening date cannot block test checkout');
$gateway=new AnnualFixtureGateway();
$payments=new MembershipPayments($db,$club,$gateway);
$deny(fn()=>$payments->createForMember($giftMember,$giftOffer['id'],'platform'),409);
$db->exec('UPDATE club_membership_billing SET opens_at=NULL,payments_enabled=0');
$_ENV['WATERFRONT_ENV']='production';
$_ENV['WATERFRONT_ANNUAL_SANDBOX_QA_EMAIL']=$member['email'];
$check(!$billing->gate()['open'] && $billing->gate($member['email'])['status']==='sandbox'
    && !$billing->gate($sponsor['email'])['sandbox'],'Hosted Sandbox opens immediately without a date only for the authorized account');
$_ENV['WATERFRONT_LIVE_CHECKOUT_ENABLED']='1';
$deny(fn()=>$payments->createForMember($member,$offer,'platform'),409);
$_ENV['WATERFRONT_LIVE_CHECKOUT_ENABLED']='0';
$deny(fn()=>$payments->createForMember($other,$offer,'platform'),409);
$deny(fn()=>$payments->createForMember($sponsor,$sponsorOffer['id'],'platform'),409);
$_ENV['WATERFRONT_ANNUAL_SANDBOX_QA_EMAILS']=$sponsor['email'].', another@example.test';
$check($billing->gate($sponsor['email'])['sandbox'] && $billing->gate($member['email'])['sandbox']
    && !$billing->gate($other['email'])['sandbox'],'Additional private addresses preserve the existing QA account and exclude other members');
unset($_ENV['WATERFRONT_ANNUAL_SANDBOX_QA_EMAILS']);
$link=$payments->createForMember($member,$offer,'platform');
$check($payments->createForMember($member,$offer,'platform')===$link && count($gateway->rows)===1,'Opening checkout twice reuses the current provider session');
$session=array_key_first($gateway->rows);
$gateway->rows[$session]->status='expired';
$replacement=$payments->createForMember($member,$offer,'platform');
$check($link!==$replacement && count($gateway->rows)===2,'An unpaid expired checkout can be replaced');
$session=array_key_last($gateway->rows);
$gateway->paid($session);
$deny(fn()=>$payments->reconcile($session,'platform'),404);
$gateway->rows[$session]->livemode=true;
$deny(fn()=>$payments->reconcile($session,'platform',true),409);
$gateway->rows[$session]->livemode=false;
$payments->reconcile($session,'platform',true);
$payments->reconcile($session,'platform',true);
$check($billing->sandboxTestConfirmed($member,$offer) && !$billing->sandboxTestConfirmed($other,$offer)
    && !$club->memberAccess()->active($member['id']) && $billing->statements($member)[0]['verified_at']===null
    && (int)$db->query('SELECT COUNT(*) FROM club_membership_sandbox_payments')->fetchColumn()===1
    && (int)$db->query('SELECT COUNT(*) FROM club_membership_verified_payments')->fetchColumn()===0
    && (int)$db->query('SELECT COUNT(*) FROM club_membership_checkouts')->fetchColumn()===0,
    'Sandbox webhook records the test once, without marking the real offer paid or disclosing the result to another user');
$deny(fn()=>$club->manualMemberships()->grant($admin,$offer,'verified_checkout','','Test payment cannot activate',''),409);
$deny(fn()=>$payments->createForMember($member,$offer,'platform'),409);
$qaSponsor=$user('sandbox-workshop','sponsor');
$billing->request($qaSponsor,['organization'=>'QA Studio','description'=>'Fictional business for a test of the sponsor workflow.','vendor'=>'0']);
$club->sponsors()->review($admin,$qaSponsor['id'],true);
$qaRequest=$db->query("SELECT id FROM club_membership_requests WHERE user_id=".$db->quote($qaSponsor['id']))->fetchColumn();
$db->exec('UPDATE club_membership_billing SET sponsor_cents=NULL');
$_ENV['WATERFRONT_ANNUAL_SANDBOX_SPONSOR_CENTS']='100';
$deny(fn()=>$billing->approve($admin,$qaRequest,false),422);
$_ENV['WATERFRONT_ANNUAL_SANDBOX_QA_EMAILS']=$qaSponsor['email'];
$billing->approve($admin,$qaRequest,false);
$qaOffer=$billing->statements($qaSponsor)[0];
$check($qaOffer['concept']===MembershipBilling::SANDBOX_SPONSOR_CONCEPT && (int)$qaOffer['amount_cents']===100
    && $billing->configuration()['sponsor_cents']===null,'Sandbox sponsor approval does not create a commercial price');
$payments->createForMember($qaSponsor,$qaOffer['id'],'platform');
$qaSession=array_key_last($gateway->rows);
$gateway->paid($qaSession);
$payments->reconcile($qaSession,'platform',true);
$check(!$club->memberAccess()->active($qaSponsor['id']),'Test charge alone does not activate a sponsor');
$club->grantCourtesyTerm($admin,$qaSponsor['id'],'sponsor',date('Y-m-d',strtotime('+1 year')),'Sandbox sponsor courtesy access for isolated QA');
$qaSponsor=$club->user($club->login(['email'=>$qaSponsor['email'],'password'=>'Annual-Presale-Check-654'])['token']);
$check($club->sponsors()->active($qaSponsor) && $billing->statements($qaSponsor)[0]['request_state']==='fulfilled'
    && !$billing->statements($qaSponsor)[0]['verified_at'],'Courtesy activation closes only the matching test application');
unset($_ENV['WATERFRONT_ANNUAL_SANDBOX_QA_EMAILS'],$_ENV['WATERFRONT_ANNUAL_SANDBOX_SPONSOR_CENTS']);
$db->exec('UPDATE club_membership_billing SET sponsor_cents=40000');
unset($_ENV['WATERFRONT_ANNUAL_SANDBOX_QA_EMAIL']);
$_ENV['WATERFRONT_ENV']='local';
$_ENV['WATERFRONT_LIVE_CHECKOUT_ENABLED']='1';
$live=$providers->save($admin,['provider_type'=>'stripe','provider_name'=>'Simulated live account',
    'environment'=>'production','public_key'=>'pk_live_fixture123','secret_key'=>'sk_live_fixture123','webhook_secret'=>'whsec_fixture123']);
$providers->verify($admin,$live);
$providers->activate($admin,$live);
$db->exec('UPDATE club_membership_billing SET payments_enabled=1');
$check($billing->gate()['open'],'The active production provider accepts live payments independently of previous test results.');
$payments->createForMember($member,$offer,'platform');
$session=array_key_last($gateway->rows);
$gateway->paid($session);
$billing->toggle($admin,false);
$deny(fn()=>$payments->createForMember($sponsor,$sponsorOffer['id'],'platform'),409);
$gateway->rows[$session]->amount_total--;
$deny(fn()=>$payments->reconcile($session,'platform'),409);
$gateway->rows[$session]->amount_total++;
$payments->reconcile($session,'platform');
$payments->reconcile($session,'platform');
$check(!$club->memberAccess()->active($member['id']) && $billing->statements($member)[0]['verified_at']!==null
    && (int)$db->query('SELECT COUNT(*) FROM club_membership_verified_payments')->fetchColumn()===1,
    'Payment appears on statement but never activates access; webhook replay is idempotent');
$deny(fn()=>$club->manualMemberships()->grant($staff,$offer,'verified_checkout','','Fixture verification',''),403);
$term=$club->manualMemberships()->grant($admin,$offer,'verified_checkout','','Fixture verification','');
$check($club->memberAccess()->active($member['id']) && (int)$term['ends_at']>(int)$term['starts_at']
    && $billing->statements($member)[0]['paid_at']!==null,'Level 1 activates the verified annual term and statement');
$member=$club->user($club->login(['email'=>$member['email'],'password'=>'Annual-Presale-Check-654'])['token']);
$renewal=$club->membership()->requestRenewal($member);
$billing->approve($admin,$renewal,false);
$charges=$billing->statements($member);
$check(count($charges)===2 && array_sum(array_column($charges,'amount_cents'))===61000,'Renewal uses the new rate and preserves the paid statement');
$now=time();
$bucket=static fn(int $start): string => hash('sha256','annual-checkout|'.$member['id'].'|'.$start);
$insertLimit=$db->prepare('INSERT INTO club_limits(bucket,hits,expires_at) VALUES (?,?,?)');
$start=intdiv($now,300)*300;
$insertLimit->execute([$bucket($start-300),12,$start]);
$club->rate('annual-checkout',$member['id'],8,300);
$check(true,'A spent bucket from the previous window does not block checkout');
$limited=false;
try {
    for ($i=0;$i<9;$i++) $club->rate('annual-checkout',$member['id'],8,300);
} catch (ClubError $e) {
    $limited=$e->status===429 && $e->retryAfter>0 && $e->retryAfter<=300;
}
$check($limited,'Checkout rate limiting stays enabled and exposes a bounded Retry-After');
$business=$user('organization','sponsor');
$sponsors=$club->sponsors();
$org=['organization'=>'Studio QA','description'=>'A local business.','phone'=>'9545550123','vendor'=>'1',
    'business_address'=>'Private test address','show_phone'=>'1','show_photo'=>'1'];
$sponsors->saveOrganization($business,$org,$profilePhoto);
$deny(fn()=>$sponsors->savePreferences($business,['categories'=>['unknown']]),422);
$sponsors->savePreferences($business,['categories'=>['dining-social'],'social_instagram'=>'https://instagram.com/testqa']);
$check($sponsors->canDraft($business),'All organizations can draft after completing their profile');
$deny(fn()=>$sponsors->review($admin,$business['id'],true),409);
$deny(fn()=>$sponsors->details($other,$business['id']),404);
$service=['title'=>'Workshop','min_price'=>'$75.00','max_price'=>'150','description'=>str_repeat('a',2000)];
$deny(fn()=>$sponsors->saveService($business,array_replace($service,['max_price'=>'4']),$profilePhoto),422);
$deny(fn()=>$sponsors->saveService($business,array_replace($service,['description'=>str_repeat('a',2001)]),$profilePhoto),422);
$sponsors->saveService($business,$service,$profilePhoto);
$listing=$sponsors->services($business,$business['id'])[0];
$deny(fn()=>$sponsors->servicePhoto($other,$listing['id']),404);
$check($listing['max_cents']==15000 && $listing['min_cents']==7500,'Portfolio prices are stored in cents');
$event=['title'=>'Monthly brunch','description'=>'An experience for the family.','location'=>'QA venue','category'=>'family',
    'capacity'=>'16','starts'=>'2030-01-10T10:00','ends'=>'2030-01-10T12:00','deadline'=>'2030-01-09T10:00',
    'street_address'=>'100 Main Street, Fort Lauderdale, FL','vendor_price'=>'$1,234.56'];
$deny(fn()=>$club->saveHostedExperience($business,array_replace($event,['vendor_price'=>'invalid'])),422);
$check(!$club->hostedExperiences($business),'Invalid pricing rolls back the entire experience');
$id=$club->saveHostedExperience($business,$event);
$check($billing->path($business)['vendor_price']==='$1,234.56','The first experience keeps USD grouping and exact cents');
$check(MembershipBilling::parseDollars('23')===2300 && MembershipBilling::parseDollars('0.01')===1 && MembershipBilling::dollars(123456)==='$1,234.56','Whole dollars, cents and grouped prices agree');
$check(MembershipBilling::displayVendorPrice('$15 for members; $25 regular')==='$15 for members; $25 regular','Historical pricing notes are preserved');
foreach (['1,25','23.123','-23','1e3','abc','$1,234,567.89'] as $invalid) $deny(fn()=>MembershipBilling::parseDollars($invalid),422);
$deny(fn()=>$club->submitHostedExperience($business,$id),403);
$deny(fn()=>$club->publishExperience($admin,$id,true),409);
$check($sponsors->details($business,$business['id'])['first_experience_id']===$id && $billing->path($business)['vendor_title']==='Monthly brunch','First draft is linked to the application');
$sponsors->review($admin,$business['id'],true);
$club->grantCourtesyTerm($admin,$business['id'],'sponsor','2027-12-31','QA sponsor membership');
$viewer=$user('portfolio-viewer','member');
$club->grantCourtesyTerm($admin,$viewer['id'],'member','2027-12-31','QA viewer membership');
$viewer['status']='active';
$public=$sponsors->details($viewer,$business['id']);
$check($public['phone']==='+1 (954) 555-0123' && $public['business_address']==='' && !$public['social'],'Only opted-in contacts are shared');
$check(str_starts_with($sponsors->servicePhoto($viewer,$listing['id']),"\xff\xd8"),'Approved members see the normalized service image');
$deny(fn()=>$sponsors->saveService($viewer,['service'=>$listing['id']],null,true),403);
$only=$user('organization-only','sponsor');
$sponsors->saveOrganization($only,array_replace($org,['vendor'=>'0']),$profilePhoto);
$sponsors->savePreferences($only,['categories'=>['fitness-lifestyle']]);
$billing->submitSponsor($only);
$check($sponsors->canDraft($only) && $sponsors->profile($only)['state']==='pending'
    && !$sponsors->details($only,$only['id'])['first_experience_id'],'Sponsors can apply without an event and add one later');
$onlyId=$club->membership()->workspace($admin,'applications',$only['email'],1)['rows'][0]['request_id'];
$deny(fn()=>$sponsors->approvePublication($viewer,$onlyId,false),403);
$sponsors->approvePublication($admin,$onlyId,false);
$check(isset(array_column($sponsors->directory($viewer),null,'user_id')[$only['id']])
    && !$club->memberAccess()->active($only['id']) && !$sponsors->canDraft($only),'Publication is visible inside the club without granting a membership');
$deny(fn()=>$sponsors->approvePublication($admin,$onlyId,false),409);
$club->membership()->review($admin,$only['id'],'initial','declined');
$deny(fn()=>$sponsors->details($viewer,$only['id']),404);
$later=$user('host-later','sponsor');
$sponsors->saveOrganization($later,array_diff_key($org,['vendor'=>true]),$profilePhoto);
$sponsors->savePreferences($later,['categories'=>['dining-social']]);
$billing->submitSponsor($later);
$club->grantCourtesyTerm($admin,$later['id'],'sponsor','2027-12-31','QA sponsor membership',true,false);
$later['status']='active';
$laterId=$club->saveHostedExperience($later,array_replace($event,['title'=>'First event after activation']));
$deny(fn()=>$club->publishExperience($admin,$laterId,true),409);
$club->submitHostedExperience($later,$laterId);
$check($club->hostedExperiences($later)[0]['review_state']==='submitted','A sponsor who joined without an event can host after activation');
$giftSponsor=$user('complimentary-sponsor','sponsor');
$sponsors->saveOrganization($giftSponsor,$org,$profilePhoto);
$sponsors->savePreferences($giftSponsor,['categories'=>['dining-social']]);
$billing->submitSponsor($giftSponsor);
$draft=$event+['organizer_checkout'=>'https://example.com/booking'];
$first=$club->saveHostedExperience($giftSponsor,$draft);
$second=$club->saveHostedExperience($giftSponsor,array_replace($draft,['title'=>'Second brunch']));
$deny(fn()=>$club->grantCourtesyTerm($admin,$giftSponsor['id'],'sponsor','2027-12-31','Sponsor courtesy for QA',true,false),422);
$check(!$sponsors->publication($giftSponsor['id']) && !$club->memberAccess()->active($giftSponsor['id']),'Sponsor review requires first experience verification');
$club->grantCourtesyTerm($admin,$giftSponsor['id'],'sponsor','2027-12-31','Sponsor courtesy for QA',true,true);
$check($sponsors->publication($giftSponsor['id']) && $club->memberAccess()->active($giftSponsor['id'])
    && $club->membership()->memberRequests($giftSponsor)[0]['state']==='fulfilled'
    && $club->workspaceEvent($admin,$first)['status']==='published'
    && $club->workspaceEvent($admin,$second)['status']==='draft'
    && !$billing->statements($giftSponsor),'Granting sponsor access publishes only the reviewed first experience and creates no charge');
echo "Annual billing checks passed. No real payments or emails.\n";
