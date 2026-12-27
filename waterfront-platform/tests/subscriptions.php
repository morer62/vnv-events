<?php declare(strict_types=1);

if (PHP_SAPI!=='cli') exit(1);
$_ENV['WATERFRONT_ENV']='local';
$_ENV['WATERFRONT_URL']='https://waterfront.example.test/club';
$_ENV['WATERFRONT_PAYMENT_SETTINGS_KEY']=base64_encode(random_bytes(32));
$_ENV['WATERFRONT_LIVE_CHECKOUT_ENABLED']='1';
require dirname(__DIR__).'/src/bootstrap.php';

final class StripeRenewalFixture
{
    public object $checkout;
    public object $customers;
    public object $setupIntents;
    public object $paymentIntents;
    public array $objects=[];
    public array $requests=[];
    public int $charges=0;
    public bool $loseReply=false;
    public bool $decline=false;
    public bool $live=true;

    public function __construct()
    {
        $this->checkout=(object)['sessions'=>$this];
        $this->customers=$this->setupIntents=$this->paymentIntents=$this;
    }

    public function create(array $data,array $options=[]): object
    {
        $n=count($this->requests)+1;
        $this->requests[]=$data;
        $type=isset($data['email'])?'cus_':(isset($data['usage'])?'seti_':(isset($data['mode'])?($this->live?'cs_live_':'cs_test_'):'pi_'));
        $id=$type.'fixture'.$n;
        return $this->objects[$id]=(object)([
            'id'=>$id,'livemode'=>$this->live,'metadata'=>(object)$data['metadata'],
            'status'=>isset($data['mode'])?'open':'requires_confirmation','url'=>'https://checkout.stripe.com/c/pay/'.$id,
            'client_secret'=>$id.'_secret_fixture',
        ]+$data);
    }

    public function retrieve(string $id,array $params=[]): object
    {
        return $this->objects[$id];
    }

    public function cancel(string $id): object
    {
        $this->objects[$id]->status='canceled';
        return $this->objects[$id];
    }

    public function expire(string $id): object
    {
        $this->objects[$id]->status='expired';
        return $this->objects[$id];
    }

    public function saveCard(string $sessionId): void
    {
        $session=$this->objects[$sessionId];
        $session->status='complete';
        $session->setup_intent=str_starts_with($sessionId,'seti_')?$sessionId:'seti_'.$sessionId;
        $method=(object)['id'=>'pm_'.$sessionId,'type'=>'card','customer'=>$session->customer,'livemode'=>$this->live,
            'card'=>(object)['brand'=>'visa','last4'=>'4242','exp_month'=>12,'exp_year'=>2035]];
        $this->objects[$session->setup_intent]=(object)[
            'id'=>$session->setup_intent,'status'=>'succeeded','usage'=>'off_session','payment_method'=>$method,
            'customer'=>$session->customer,'metadata'=>$session->metadata,'livemode'=>$this->live,
        ];
    }

    public function confirm(string $id,array $params,array $options): object
    {
        if (!$params['off_session'] || !str_starts_with($options['idempotency_key'],'wf-renewal-confirm-')) {
            throw new RuntimeException('Missing off-session confirmation details.');
        }
        $this->charges++;
        $intent=$this->objects[$id];
        if ($this->decline) {
            $intent->status='requires_payment_method';
            $intent->amount_received=0;
            $intent->last_payment_error=(object)['code'=>'card_declined','decline_code'=>'insufficient_funds'];
            return $intent;
        }
        $intent->status='succeeded';
        $intent->amount_received=$intent->amount;
        $intent->latest_charge=(object)['paid'=>true,'captured'=>true,'amount_captured'=>$intent->amount,
            'amount_refunded'=>0,'disputed'=>false,'created'=>time()];
        if ($this->loseReply) throw new RuntimeException('Simulated network interruption.');
        return $intent;
    }
}

function expectCheck(bool $ok,string $message): void
{
    if (!$ok) throw new RuntimeException($message);
    echo "PASS $message\n";
}
function denied(Closure $op,int $status): void
{
    try { $op(); } catch (ClubError $e) {
        if ($e->status===$status) return;
        throw $e;
    }
    throw new RuntimeException('Expected a denied subscription operation.');
}
$db=new PDO('sqlite::memory:',options:[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$db->exec('PRAGMA foreign_keys=ON');
$db->exec(file_get_contents(dirname(__DIR__).'/database/schema.sql'));
MembershipBilling::install($db);
$mail=[];
$club=new Club($db,static function($email,$purpose,$token)use(&$mail){$mail[$email]=$token;});
$add=static function(string $name,string $program) use ($club,&$mail): array {
    $email=$name.'@example.test';
    $password='Waterfront-Subscription-Check-654';
    $club->signup(['email'=>$email,'name'=>$name,'password'=>$password,'county'=>'Broward','adult_terms'=>true,'program'=>$program]);
    $club->confirm(['token'=>$mail[$email]],true);
    return $club->user($club->login(['email'=>$email,'password'=>$password])['token']);
};
$admin=$add('admin','member');
$db->prepare("UPDATE club_users SET role='admin',status='active' WHERE id=?")->execute([$admin['id']]);
$admin['role']='admin';
$admin['status']='active';
$billing=$club->billing();
$billing->save($admin,'300','600','29','60');
$billing->toggle($admin,true);
$providers=new PaymentProviders($db,$club,static fn()=>null);
$providerId=$providers->save($admin,['provider_name'=>'Local simulation','provider_type'=>'stripe','environment'=>'production',
    'public_key'=>'pk_live_fixture123','secret_key'=>'sk_live_fixture123','webhook_secret'=>'whsec_fixture123']);
$providers->verify($admin,$providerId);
$providers->activate($admin,$providerId);
$provider=$providers->activeCredentials();
$fake=new StripeRenewalFixture();
$subs=new MembershipSubscriptions($db,$club,static fn()=> $fake);
$wallet=new ClientPaymentMethods($db,$club,static fn()=> $fake);
$member=$add('member','member');
$other=$add('other','member');
denied(fn()=>$subs->start($member,'month','2900','0',true),403);
$club->grantCourtesyTerm($admin,$member['id'],'member',date('Y-m-d',time()+86400*30),'QA current membership term');
$member['status']='active';
$due=$subs->dueDate($member['id']);
denied(fn()=>$subs->start($member,'month','2900',(string)$due,false),422);
denied(fn()=>$subs->start($member,'month','100',(string)$due,true),409);
denied(fn()=>$subs->start($member,'month','2900','0',true),409);
$link=$subs->start($member,'month','2900',(string)$due,true);
$plan=$subs->running($member['id']);
expectCheck($fake->requests[1]['usage']==='off_session' && !isset($fake->requests[1]['subscription_data'],$fake->requests[1]['line_items'])
    && str_starts_with($plan['checkout_id'],'seti_') && str_starts_with($link,'https://waterfront.example.test/club/membership-access.php'),
    'Card setup creates no Stripe subscription or charge');
expectCheck($subs->cardSetup($member,$plan['id'],false)['status']==='ready','The renewal card is collected in the dashboard');
denied(fn()=>$subs->cardSetup($other,$plan['id'],false),403);
expectCheck($subs->start($member,'month','2900',(string)$due,true)===$link && count($fake->requests)===2,'Repeated checkout uses one session');
denied(fn()=>$club->membership()->requestRenewal($member),409);
denied(fn()=>$club->grantCourtesyTerm($admin,$member['id'],'member',date('Y-m-d',time()+86400*70),'QA duplicate membership'),409);
$subs->sync($plan['id'],$provider);
expectCheck(!$billing->statements($member),'An open checkout does not create a term');
$fake->saveCard($plan['checkout_id']);
expectCheck($subs->cardSetup($member,$plan['id'],true)['status']==='confirmed','The browser verifies the saved renewal card');
expectCheck($subs->cardSetup($member,$plan['id'],true)['status']==='confirmed','A webhook arriving before the browser preserves confirmation');
$subs->sync($plan['id'],$provider);
$subs->runDue();
expectCheck($subs->running($member['id'])['state']==='scheduled' && !$billing->statements($member) && !$fake->charges,
    'A saved card cannot collect before the current term ends');
$billing->save($admin,'310','600','32','60');
$expire=static function(array $user)use($db):int{
    $due=time()-10;
    $db->prepare('UPDATE club_complimentary_terms SET ends_at=? WHERE user_id=?')->execute([$due,$user['id']]);
    $db->prepare('UPDATE club_membership_subscriptions SET due_at=?,cycle_anchor=? WHERE user_id=?')->execute([$due,$due,$user['id']]);
    return $due;
};
$due=$expire($member);
$fake->decline=true;
$subs->runDue();
$subs->runDue();
expectCheck($subs->running($member['id'])['state']==='past_due' && !$billing->statements($member) && $fake->charges===1,
    'A declined card does not grant access or trigger repeated charges');
denied(fn()=>$subs->manage($other),403);
$subs->manage($member);
$plan=$subs->running($member['id']);
$fake->saveCard($plan['setup_checkout_id']);
$subs->sync($plan['id'],$provider,$plan['setup_checkout_id']);
$fake->decline=false;
$fake->loseReply=true;
$subs->runDue();
$plan=$subs->running($member['id']);
expectCheck($plan['state']==='processing' && !$billing->statements($member),'An uncertain result preserves the intent for reconciliation');
$fake->objects[$plan['intent_id']]->latest_charge->amount_refunded=100;
denied(fn()=>$subs->sync($plan['id'],$provider,$plan['intent_id']),409);
$fake->objects[$plan['intent_id']]->latest_charge->amount_refunded=0;
$subs->runDue();
$subs->sync($plan['id'],$provider,$plan['intent_id']);
$subs->runDue();
$end=MembershipSubscriptions::nextPeriod($due,'month',$due);
expectCheck(count($billing->statements($member))===1 && $subs->dueDate($member['id'])===$end && $fake->charges===2
    && (int)$billing->statements($member)[0]['amount_cents']===2900,'A lost response and webhook replay produce a single term at the original price');
$subs->cancel($member);
expectCheck(!$subs->running($member['id']) && $subs->dueDate($member['id'])===$end,'Cancellation preserves paid access');
$sponsor=$add('sponsor','sponsor');
$club->sponsors()->save($sponsor,['organization'=>'QA partner','description'=>'A local business supporting the community.']);
$club->sponsors()->review($admin,$sponsor['id'],true);
$club->grantCourtesyTerm($admin,$sponsor['id'],'sponsor',date('Y-m-d',time()+86400*90),'QA sponsor term');
$sponsor['status']='active';
$setupResult=$wallet->add($sponsor,true,true);
expectCheck($setupResult['status']==='ready' && str_starts_with($setupResult['client_secret'],'seti_')
    && $setupResult===$wallet->add($sponsor,true,true),'Retrying an embedded card setup reuses the original intent');
$setup=$db->query("SELECT * FROM club_client_saved_payment_methods WHERE state='pending'")->fetch();
expectCheck($wallet->confirm($sponsor,$setup['id'])['status']==='pending','A browser cannot confirm an incomplete setup');
$fake->saveCard($setup['setup_checkout_id']);
$wallet->sync($setup['id'],$provider,null,$member['id']);
expectCheck(!$wallet->list($sponsor['id'],$providerId),'A different member cannot confirm the card');
$wallet->sync($setup['id'],$provider,$setup['setup_checkout_id']);
$wallet->sync($setup['id'],$provider,$setup['setup_checkout_id']);
expectCheck($wallet->confirm($sponsor,$setup['id'])['status']==='confirmed'
    && count($wallet->forPhone($sponsor['id'],$providerId))===1,'A verified card retains the separate phone authorization');
$wallet->add($sponsor,true);
$second=$db->query("SELECT * FROM club_client_saved_payment_methods WHERE state='pending'")->fetch();
$fake->saveCard($second['setup_checkout_id']);
$wallet->sync($second['id'],$provider,$second['setup_checkout_id']);
denied(fn()=>$wallet->change($member,$second['id'],'default'),403);
$wallet->change($sponsor,$second['id'],'default');
$wallet->change($sponsor,$setup['id'],'revoke');
expectCheck(count($wallet->forRenewal($sponsor['id'],$providerId))===1,'Revoked cards are excluded from renewals');
$wallet->change($sponsor,$setup['id'],'authorize');
expectCheck(array_column($wallet->forRenewal($sponsor['id'],$providerId),'id')===[$second['id'],$setup['id']],
    'The authorized default card precedes the authorized backup');
$due=$subs->dueDate($sponsor['id']);
$subs->start($sponsor,'year','60000',(string)$due,true);
$plan=$subs->running($sponsor['id']);
expectCheck($plan['state']==='scheduled' && $plan['payment_method_id']==='pm_'.$second['setup_checkout_id'],
    'An authorized saved card is reused without a new checkout');
$fake->loseReply=false;
$due=$expire($sponsor);
$fake->decline=true;
$subs->runDue();
expectCheck($subs->running($sponsor['id'])['payment_method_id']==='pm_'.$setup['setup_checkout_id']
    && !$billing->statements($sponsor),'A definitive decline selects the authorized backup without granting access');
$fake->decline=false;
$subs->runDue();
$subs->runDue();
expectCheck((int)$db->query('SELECT COUNT(*) FROM club_sponsor_terms')->fetchColumn()===1
    && $billing->statements($sponsor)[0]['program']==='sponsor'
    && $subs->dueDate($sponsor['id'])===MembershipSubscriptions::nextPeriod($due,'year',$due),
    'Annual sponsor payments extend both ledgers');
$subs->cancel($sponsor);
$wallet->change($sponsor,$second['id'],'remove');
expectCheck(count($wallet->list($sponsor['id'],$providerId))===1 && $wallet->list($sponsor['id'],$providerId)[0]['is_default'],
    'Removing the default promotes the remaining card');
$billing->toggle($admin,false);
denied(fn()=>$subs->start($member,'year','31000',(string)$end,true),409);
$billing->toggle($admin,true);
$testId=$providers->save($admin,['provider_name'=>'Sandbox simulation','provider_type'=>'stripe','environment'=>'sandbox',
    'public_key'=>'pk_test_fixture123','secret_key'=>'sk_test_fixture123','webhook_secret'=>'whsec_fixture123']);
$providers->verify($admin,$testId);
$providers->activate($admin,$testId);
$fake->live=false;
expectCheck(!$wallet->list($member['id'],$testId),'Test and production cards remain separate');
$subs->start($member,'month','3200',(string)$end,true);
$fake->saveCard($subs->running($member['id'])['checkout_id']);
$db->prepare('UPDATE club_membership_terms SET ends_at=? WHERE user_id=?')->execute([time()-20,$member['id']]);
$expire($member);
$subs->runDue();
expectCheck($subs->latest($member['id'])['state']==='test_complete' && count($billing->statements($member))===1
    && !$club->memberAccess()->active($member['id']),'Sandbox renewal does not generate paid access');
$anchor=strtotime('2027-01-31 09:00 America/New_York');
$feb=MembershipSubscriptions::nextPeriod($anchor,'month',$anchor);
expectCheck($feb===strtotime('2027-02-28 09:00 America/New_York')
    && MembershipSubscriptions::nextPeriod($feb,'month',$anchor)===strtotime('2027-03-31 09:00 America/New_York'),
    'Monthly renewals retain the intended day through February and daylight saving time');
echo "Renewal checks passed with simulated Stripe objects. No payments were made.\n";
