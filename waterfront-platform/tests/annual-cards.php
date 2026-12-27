<?php declare(strict_types=1);

// Exercise the production billing, approval and access services only against an in-memory database.
if (PHP_SAPI !== 'cli') exit(1);
$_ENV['WATERFRONT_ENV']='local';
$_ENV['WATERFRONT_URL']='https://waterfront.example.test/club';
$_ENV['WATERFRONT_PAYMENT_SETTINGS_KEY']=base64_encode(random_bytes(32));
$_ENV['WATERFRONT_LIVE_CHECKOUT_ENABLED']='0';
$_ENV['WATERFRONT_TEST_CHECKOUT_ENABLED']='0';
$_ENV['WATERFRONT_ANNUAL_SANDBOX_QA_EMAIL']='';
$_ENV['WATERFRONT_ANNUAL_SANDBOX_QA_EMAILS']='';
require dirname(__DIR__).'/src/bootstrap.php';

final class CardFixture
{
    public int $attempts=0;
    public int $charges=0;
    public int $expired=0;
    public string $state='ready';
    public bool $decline=false;
    public bool $loseReply=false;
    public bool $paidHosted=false;
    public function __construct(private readonly string $type, private readonly bool $sandbox) {}

    public function createCustomer(array $offer): string
    {
        return 'cus_checkout_fixture';
    }

    public function prepare(array $offer,bool $sandbox): array
    {
        if ($sandbox!==$this->sandbox || (int)$offer['amount_cents']!==($offer['concept']==='Waterfront monthly membership'?2900:10150)) throw new RuntimeException('Wrong charge details');
        $this->attempts++;
        $id=($this->type==='stripe'?'pi_':'sq_').substr(hash('sha256',$offer['id'].($offer['checkout_attempt']??'1')),0,36);
        return ['status'=>'ready','reference'=>$id,'client_secret'=>null];
    }

    public function expirePrior(string $id,array $offer,bool $sandbox): void
    {
        if ($this->type!=='stripe' || $sandbox!==$this->sandbox || $this->paidHosted) throw new ClubError('Review',409);
        $this->expired++;
    }

    public function retrieve(array $offer,bool $sandbox,string $reference): array
    {
        if ($sandbox!==$this->sandbox) throw new RuntimeException('Wrong mode');
        $result=['reference'=>$reference,'status'=>$this->state,'payment'=>$reference];
        if ($this->state==='confirmed' && $this->type==='stripe') {
            $result['card']=(object)['id'=>'pm_checkout_fixture','type'=>'card','customer'=>'cus_checkout_fixture',
                'livemode'=>!$sandbox,'card'=>(object)['brand'=>'visa','last4'=>'4242','exp_month'=>12,'exp_year'=>2035]];
        }
        return $result;
    }

    public function chargeSaved(array $offer,bool $sandbox,string $reference,string $method): array
    {
        if ($sandbox!==$this->sandbox || $method!=='pm_phone_fixture' || $offer['customer']!=='cus_phone_fixture') {
            throw new RuntimeException('Unexpected saved card.');
        }
        $this->charges++;
        $this->state='confirmed';
        return $this->retrieve($offer,$sandbox,$reference);
    }

    public function charge(array $offer,bool $sandbox,string $reference,string $token): array
    {
        if ($this->type!=='square' || $sandbox!==$this->sandbox || $token!=='cnon:fixture') throw new RuntimeException('Unexpected charge');
        $this->charges++;
        if ($this->decline) throw new ClubError('Declined',422);
        $this->state='confirmed';
        if ($this->loseReply) throw new ClubError('Unknown result',503);
        return $this->retrieve($offer,$sandbox,$reference);
    }
}

function checkCard(bool $ok,string $label): void
{
    if (!$ok) throw new RuntimeException("FAIL: $label");
    echo "PASS: $label\n";
}

function denyCard(Closure $run,int $status,string $label): void
{
    try { $run(); } catch (ClubError $error) { checkCard($error->status===$status,$label); return; }
    throw new RuntimeException("Expected denial: $label");
}

function cardSetup(string $type,bool $sandbox): array
{
    $_ENV['WATERFRONT_ENV']='local';
    $_ENV['WATERFRONT_LIVE_CHECKOUT_ENABLED']='0';
    $db=new PDO('sqlite::memory:',options:[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    $db->exec('PRAGMA foreign_keys=ON');
    $db->exec(file_get_contents(dirname(__DIR__).'/database/schema.sql'));
    MembershipBilling::install($db);
    $mail=[];
    $club=new Club($db,static function($email,$purpose,$token) use (&$mail) { $mail[$email]=$token; });
    $user=static function(string $name,string $role) use ($db,$club,&$mail): array {
        $email=$name.'@example.test';
        $password='Synthetic membership fixture 51';
        $club->signup(['email'=>$email,'name'=>$name,'program'=>'member','password'=>$password,'county'=>'Broward','adult_terms'=>true]);
        $club->confirm(['token'=>$mail[$email]],true);
        if ($role!=='member') $db->prepare("UPDATE club_users SET role=?,status='active' WHERE email=?")->execute([$role,$email]);
        return $club->user($club->login(['email'=>$email,'password'=>$password])['token']);
    };
    $admin=$user('admin','admin');
    $staff=$user('staff','staff');
    $member=$user('member','member');
    $other=$user('other','member');
    $club->billing()->save($admin,'101.50','200','29','40');
    $club->billing()->toggle($admin,true);
    ob_start(); imagepng(imagecreatetruecolor(24,24)); $image=ob_get_clean();
    $club->applicationProfiles()->save($member,'Test applicant for embedded payment.','9545550100',$image);
    $club->billing()->request($member,[]);
    $request=$db->query('SELECT id FROM club_membership_requests')->fetchColumn();
    $providers=new PaymentProviders($db,$club,static fn()=>null);
    $environment=$sandbox?'sandbox':'production';
    $providerId=$providers->save($admin,[
        'provider_type'=>$type,'provider_name'=>'Offline fixture','environment'=>$environment,
        'public_key'=>$type==='stripe'?($sandbox?'pk_test_fixture':'pk_live_fixture'):($sandbox?'sandbox-sq0idb-fixture':'sq0idp-fixture'),
        'secret_key'=>$type==='stripe'?($sandbox?'sk_test_fixture':'sk_live_fixture'):'fixture',
        'webhook_secret'=>$type==='stripe'?'whsec_fixture':'','location_id'=>'LOCATION1',
    ]);
    $providers->verify($admin,$providerId);
    $providers->activate($admin,$providerId);
    $_ENV['WATERFRONT_ENV']='production';
    $_ENV['WATERFRONT_LIVE_CHECKOUT_ENABLED']=$sandbox?'0':'1';
    $_ENV['WATERFRONT_ANNUAL_SANDBOX_QA_EMAIL']=$sandbox?$member['email']:'';
    $adapter=new CardFixture($type,$sandbox);
    $cards=new AnnualCardPayments($db,$club,static function(array $provider) use ($adapter,$type) {
        if ($provider['provider_type']!==$type) throw new RuntimeException('Wrong provider');
        return $adapter;
    });
    denyCard(fn()=>$cards->prepare($member,$request),403,'A submitted application is not an approved offer');
    $club->billing()->approve($admin,$request,false);
    $offer=$club->billing()->statements($member)[0]['id'];
    return [$db,$club,$admin,$staff,$member,$other,$cards,$adapter,$offer];
}

foreach ([true,false] as $sandbox) {
    [$db,$club,$admin,$staff,$member,$other,$cards,$stripe,$offer]=cardSetup('stripe',$sandbox);
    $provider=$club->paymentProviders()->activeCredentials();
    $wallet=$club->paymentMethods();
    $subs=$club->subscriptions();
    denyCard(fn()=>$cards->prepare($member,$offer,'month','',false,true),422,'Renewals require permission to save a new card');
    $ready=$cards->prepare($member,$offer,'month','',true,true,true);
    checkCard(!$wallet->list($member['id'],$provider['id']) && !$subs->running($member['id']),'Consent alone cannot add a card or start a renewal');
    $stripe->state='confirmed';
    $cards->webhook($provider,$offer,$ready['reference'],$sandbox);
    $cards->confirm($member,$offer,$ready['reference'],'');
    $cards->webhook($provider,$offer,$ready['reference'],$sandbox);
    $plan=$subs->running($member['id']);
    checkCard(count($wallet->forPhone($member['id'],$provider['id']))===1 && count($wallet->forRenewal($member['id'],$provider['id']))===1
        && $plan['state']==='scheduled' && $plan['interval_unit']==='month' && (int)$plan['amount_cents']===2900
        && $plan['payment_method_id']==='pm_checkout_fixture' && (int)$db->query('SELECT COUNT(*) FROM club_membership_subscriptions')->fetchColumn()===1,
        'The first payment saves one authorized card and schedules one renewal across webhook retries');
    checkCard($club->memberAccess()->active($member['id'])===!$sandbox,'Only a verified production payment activates the paid term');
    checkCard(count($club->billing()->paymentHistory($member,$sandbox))===1 && !$club->billing()->paymentHistory($member,!$sandbox),
        'Monthly history includes the confirmed payment once in the correct environment');
    checkCard((int)$subs->running($member['id'])['due_at']===$subs->renewalDate($member['id'],$sandbox),
        'The first renewal is due at the end of the paid term');
    $subs->cancel($member);
    checkCard(!$subs->running($member['id']) && count($wallet->forPhone($member['id'],$provider['id']))===1,
        'Turning off renewal keeps independent phone permission');
}

[$db,$club,$admin,$staff,$member,$other,$cards,$stripe,$offer]=cardSetup('stripe',true);
$ready=$cards->prepare($member,$offer,'year','',true,true,true);
$cards->prepare($member,$offer,'year','',true,false,true);
$stripe->state='confirmed';
$cards->confirm($member,$offer,$ready['reference'],'');
$wallet=$club->paymentMethods();
$provider=$club->paymentProviders()->activeCredentials();
checkCard(count($wallet->forPhone($member['id'],$provider['id']))===1 && !$wallet->forRenewal($member['id'],$provider['id'])
    && !$club->subscriptions()->running($member['id']),'Phone-only consent never schedules an automatic payment');

[$db,$club,$admin,$staff,$member,$other,$cards,$stripe,$offer]=cardSetup('stripe',true);
$old='cs_test_previous_link';
$db->prepare("INSERT INTO club_membership_sandbox_checkouts (offer_id,provider_account,provider_session,checkout_url,created_at) VALUES (?, 'platform', ?, 'https://checkout.stripe.com/fixture', ?)")->execute([$offer,$old,time()]);
denyCard(fn()=>$cards->prepare($other,$offer),403,'Another account cannot start the payment');
$stripe->paidHosted=true;
denyCard(fn()=>$cards->prepare($member,$offer),409,'A paid hosted session cannot be replaced');
$stripe->paidHosted=false;
$ready=$cards->prepare($member,$offer);
$ref=$ready['reference'];
$again=$cards->prepare($member,$offer);
$row=$db->query('SELECT * FROM club_membership_sandbox_checkouts')->fetchAll();
checkCard(count($row)===1 && $row[0]['provider_session']===$ref && $row[0]['checkout_url']===''
    && $ref===$again['reference'] && $stripe->expired===1 && $stripe->attempts===1,'Replace an unpaid hosted session once and reuse the intent');
denyCard(fn()=>$cards->confirm($other,$offer,$ref,''),403,'Another account cannot confirm the payment');
denyCard(fn()=>$cards->confirm($member,$offer,$old,''),409,'Reject an obsolete reference');
$result=$cards->confirm($member,$offer,$ref,'');
checkCard($result['status']==='pending' && !$club->memberAccess()->active($member['id'])
    && !$db->query('SELECT 1 FROM club_membership_sandbox_payments')->fetchColumn(),'Browser confirmation cannot fake a successful charge');
$stripe->state='confirmed';
$cards->confirm($member,$offer,$ref,'');
$cards->confirm($member,$offer,$ref,'');
$cards->webhook($club->paymentProviders()->activeCredentials(),$offer,$ref,true);
checkCard((int)$db->query('SELECT COUNT(*) FROM club_membership_sandbox_payments')->fetchColumn()===1
    && !$db->query('SELECT 1 FROM club_membership_verified_payments')->fetchColumn()
    && !$club->memberAccess()->active($member['id']),'Sandbox and webhook replays record exactly one test payment and grant no access');
denyCard(fn()=>$club->manualMemberships()->grant($admin,$offer,'verified_checkout','','No activation from test payments',''),409,'A test payment cannot activate a paid term');

[$db,$club,$admin,$staff,$member,$other,$cards,$square,$offer]=cardSetup('square',true);
$ref=$cards->prepare($member,$offer)['reference'];
denyCard(fn()=>$cards->confirm($member,$offer,$ref,''),422,'A Square payment requires a token');
$square->decline=true;
denyCard(fn()=>$cards->confirm($member,$offer,$ref,'cnon:fixture'),422,'A declined card is not paid');
$new=$cards->prepare($member,$offer)['reference'];
checkCard($new!==$ref && $square->attempts===2,'Rotate the Square reference only on a definitive decline');
denyCard(fn()=>$cards->confirm($member,$offer,$ref,'cnon:fixture'),409,'A declined reference is no longer chargeable');
$square->decline=false;
$square->loseReply=true;
denyCard(fn()=>$cards->confirm($member,$offer,$new,'cnon:fixture'),503,'Uncertain Square result is not treated as a decline');
$result=$cards->confirm($member,$offer,$new,'cnon:fixture');
$cards->confirm($member,$offer,$new,'cnon:fixture');
checkCard($result['status']==='confirmed' && $square->charges===2 && $square->attempts===2
    && (int)$db->query('SELECT COUNT(*) FROM club_membership_sandbox_payments')->fetchColumn()===1,
    'Reconcile a lost Square response without charging again');

foreach (['stripe','square'] as $type) {
    [$db,$club,$admin,$staff,$member,$other,$cards,$provider,$offer]=cardSetup($type,false);
    $ref=$cards->prepare($member,$offer,$type==='stripe'?'month':'year')['reference'];
    if ($type==='stripe') $provider->state='confirmed';
    $cards->confirm($member,$offer,$ref,$type==='square'?'cnon:fixture':'');
    checkCard($club->memberAccess()->active($member['id']) && $club->billing()->statements($member)[0]['verified_at']!==null,
        "$type: a verified and approved payment activates the membership");
    denyCard(fn()=>$cards->verify($staff,$offer),403,"$type: only Level 1 can verify for activation");
    $cards->verify($admin,$offer);
    denyCard(fn()=>$club->manualMemberships()->grant($admin,$offer,'verified_checkout','','Annual membership reviewed and activated.',''),409,'A repeated approval cannot create a second term');
    checkCard($club->memberAccess()->active($member['id']) && (int)$db->query('SELECT COUNT(*) FROM club_membership_terms')->fetchColumn()===1
        && (int)$db->query('SELECT COUNT(*) FROM club_membership_verified_payments')->fetchColumn()===1,
        "$type: the receipt activates exactly one verified term");
    $statement=$club->billing()->statements($member)[0];
    checkCard((int)$statement['amount_cents']===($type==='stripe'?2900:10150)
        && (int)$statement['ends_at']===MembershipSubscriptions::nextPeriod((int)$statement['starts_at'],$type==='stripe'?'month':'year',(int)$statement['starts_at']),
        "$type: the selected price and calendar term match");
}

foreach ([true,false] as $sandbox) {
    [$db,$club,$admin,$staff,$member,$other,$cards,$stripe,$offer]=cardSetup('stripe',$sandbox);
    $provider=$club->paymentProviders()->activeCredentials();
    $method=(object)['id'=>'pm_phone_fixture','type'=>'card','customer'=>'cus_phone_fixture','livemode'=>!$sandbox,
        'card'=>(object)['brand'=>'visa','last4'=>'4242','exp_month'=>12,'exp_year'=>2035]];
    $wallet=$club->paymentMethods();
    $wallet->save($member['id'],$provider,$method->customer,$method,true,true);
    $card=$wallet->list($member['id'],$provider['id'])[0]['id'];
    $charge=static fn(array $actor,bool $confirmed=true,string $amount='2900',?string $owner=null,?string $mode=null)
        =>$cards->chargeByPhone($actor,$offer,$owner ?? $member['id'],$card,'month',$mode ?? $provider['environment'],$amount,$confirmed);
    denyCard(fn()=>$charge($staff),403,'Staff cannot charge a saved card');
    denyCard(fn()=>$charge($admin),403,'Renewal authorization alone cannot authorize a phone payment');
    $wallet->change($member,$card,'authorize-phone');
    denyCard(fn()=>$charge($admin,false),422,'A call requires the operator to confirm the card and amount');
    denyCard(fn()=>$charge($admin,true,'2900',$other['id']),403,'The card must belong to the profile being charged');
    denyCard(fn()=>$charge($admin,true,'2900',null,$sandbox?'production':'sandbox'),409,'An outdated payment mode cannot charge a card');
    denyCard(fn()=>$charge($admin,true,'10150'),409,'A stale amount cannot be charged');
    $wallet->change($member,$card,'revoke-phone');
    denyCard(fn()=>$charge($admin),403,'Revoked phone approval stops a charge');
    $wallet->change($member,$card,'authorize-phone');
    $cards->prepare($member,$offer,'month');
    $charge($admin);
    $charge($admin);
    $statement=$club->billing()->statements($member)[0];
    checkCard($stripe->charges===1 && $stripe->attempts===1
        && ($sandbox ? $statement['test_amount']===2900 && !$statement['verified_at'] : $statement['verified_at'] && $statement['amount_cents']===2900)
        && $club->memberAccess()->active($member['id'])===!$sandbox,'Phone checkout reuses the member intent and records the payment exactly once');
    checkCard((int)$db->query("SELECT COUNT(*) FROM club_audit WHERE action='membership_phone_payment_verified'")->fetchColumn()===1,
        'The Level 1 phone payment is recorded for review');

    $billing=$club->billing();
    $subscriptions=new MembershipSubscriptions($db,$club,static fn()=>new stdClass());
    if (!$sandbox) {
        $member['status']='active';
    }
    $due=$subscriptions->renewalDate($member['id'],$sandbox);
    denyCard(fn()=>$billing->manualRenewal($staff,$member['id'],$provider['environment'],(string)$due),403,'Staff cannot start manual renewal');
    denyCard(fn()=>$billing->manualRenewal($other,$member['id'],$provider['environment'],(string)$due),403,'Renewal is scoped to the account');
    $billing->manualRenewal($member,$member['id'],$provider['environment'],(string)$due);
    $billing->manualRenewal($admin,$member['id'],$provider['environment'],(string)$due);
    $renewal=$billing->operatorOffer($admin,$member,$sandbox);
    checkCard($renewal['id']!==$offer && $renewal['id']===MembershipBilling::currentOffer($billing->statements($member),$sandbox)['id']
        && count($billing->statements($member))===2,'Both views share one manual renewal');
    $stripe->state='ready';
    $cards->chargeByPhone($admin,$renewal['id'],$member['id'],$card,'month',$provider['environment'],'2900',true);
    $cards->chargeByPhone($admin,$renewal['id'],$member['id'],$card,'month',$provider['environment'],'2900',true);
    $terms=(int)$db->query('SELECT COUNT(*) FROM club_membership_terms')->fetchColumn();
    checkCard($stripe->charges===2 && $terms===($sandbox?0:2) && !$billing->pendingRenewal($member['id'],$sandbox),
        'One payment per renewal and no live term in Sandbox');
    if (!$sandbox) {
        checkCard($subscriptions->dueDate($member['id'])===MembershipSubscriptions::nextPeriod($due,'month',$due),
            'A paid manual renewal extends the term from its existing end date');
        denyCard(fn()=>$billing->manualRenewal($member,$member['id'],'production',(string)$due),409,'Reject a stale renewal form');
    } else {
        checkCard(MembershipBilling::currentOffer($billing->statements($member),false)['id']===$offer,
            'A sandbox renewal cannot replace the original production authorization');
        $next=$subscriptions->renewalDate($member['id'],true);
        $subscriptions->start($member,'month','2900',(string)$next,true);
        checkCard($subscriptions->running($member['id'])['state']==='scheduled','After a test payment, schedule a test renewal with a saved card');
        $subscriptions->cancel($member);
        checkCard(!$subscriptions->running($member['id']),'Return to manual renewal without creating a charge');
    }
}
