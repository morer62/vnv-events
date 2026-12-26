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
    public object $subscriptions;
    public object $invoices;
    public object $paymentIntents;
    public object $billingPortal;
    public array $objects=[];
    public array $requests=[];

    public function __construct()
    {
        $this->checkout=(object)['sessions'=>$this];
        $this->subscriptions=$this->invoices=$this->paymentIntents=$this;
        $this->billingPortal=(object)['sessions'=>$this];
    }

    public function create(array $data,array $options=[]): object
    {
        if (isset($data['flow_data'])) return (object)['url'=>'https://billing.stripe.com/p/session/fixture'];
        $n=count($this->requests)+1;
        $this->requests[]=$data;
        $id='cs_live_fixture'.$n;
        return $this->objects[$id]=(object)['id'=>$id,'mode'=>'subscription','status'=>'open',
            'metadata'=>(object)$data['metadata'],'url'=>'https://checkout.stripe.com/c/pay/'.$id,'livemode'=>true];
    }

    public function retrieve(string $id,array $params=[]): object
    {
        return $this->objects[$id];
    }

    public function cancel(string $id,array $params=[]): object
    {
        $this->objects[$id]->status='canceled';
        return $this->objects[$id];
    }

    public function expire(string $id): object
    {
        $this->objects[$id]->status='expired';
        return $this->objects[$id];
    }

    public function confirm(array $plan): object
    {
        $session=$this->objects[$plan['checkout_id']];
        $session->status='complete';
        $session->subscription='sub_'.$plan['id'];
        $session->customer='cus_'.$plan['id'];
        $price=(object)['unit_amount'=>(int)$plan['amount_cents'],'currency'=>'usd',
            'recurring'=>(object)['interval'=>$plan['interval_unit'],'interval_count'=>1]];
        return $this->objects[$session->subscription]=(object)[
            'id'=>$session->subscription,'customer'=>$session->customer,'livemode'=>true,
            'metadata'=>$session->metadata,'collection_method'=>'charge_automatically',
            'items'=>(object)['data'=>[(object)['price'=>$price,'quantity'=>1]]],
            'status'=>'trialing','cancel_at_period_end'=>false,
            'current_period_end'=>(int)$plan['due_at'],'latest_invoice'=>null,
        ];
    }

    public function invoice(object $sub,string $id,int $start,int $end,bool $paid): object
    {
        $sub->status=$paid?'active':'past_due';
        $sub->latest_invoice='in_'.$id;
        $sub->current_period_end=$end;
        $price=$sub->items->data[0]->price;
        $cents=$price->unit_amount;
        $intent='pi_'.$id;
        $this->objects[$intent]=(object)['id'=>$intent,'customer'=>$sub->customer,'livemode'=>true,'currency'=>'usd',
            'status'=>'succeeded','amount_received'=>$cents,'latest_charge'=>(object)['paid'=>true,'amount_refunded'=>0,'disputed'=>false]];
        $line=(object)['price'=>$price,'amount'=>$cents,'type'=>'subscription','period'=>(object)['start'=>$start,'end'=>$end]];
        return $this->objects[$sub->latest_invoice]=(object)['id'=>$sub->latest_invoice,'subscription'=>$sub->id,
            'customer'=>$sub->customer,'livemode'=>true,'currency'=>'usd','status'=>$paid?'paid':'open','paid'=>$paid,
            'amount_paid'=>$paid?$cents:0,'amount_due'=>$cents,'total'=>$cents,'paid_out_of_band'=>false,'payment_intent'=>$intent,
            'lines'=>(object)['data'=>[$line]],'status_transitions'=>(object)['paid_at'=>time()],
            'hosted_invoice_url'=>'https://invoice.stripe.com/i/fixture'];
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
expectCheck($fake->requests[0]['subscription_data']['trial_end']===$due
    && $fake->requests[0]['payment_method_collection']==='always'
    && $fake->requests[0]['line_items'][0]['price_data']['recurring']['interval']==='month','Collect a card now and start monthly billing after existing access');
expectCheck($subs->start($member,'month','2900',(string)$due,true)===$link && count($fake->requests)===1,'Repeated checkout uses one session');
denied(fn()=>$club->membership()->requestRenewal($member),409);
denied(fn()=>$club->grantCourtesyTerm($admin,$member['id'],'member',date('Y-m-d',time()+86400*70),'QA duplicate membership'),409);
$subs->sync($plan['id'],$provider);
expectCheck(!$billing->statements($member),'An open checkout does not create a term');
$sub=$fake->confirm($plan);
$subs->sync($plan['id'],$provider);
expectCheck($subs->running($member['id'])['state']==='scheduled' && !$billing->statements($member),'Setup alone does not add paid access');
$billing->save($admin,'310','600','32','60');
$end=$due+86400*31;
$invoice=$fake->invoice($sub,'first',$due,$end,false);
$subs->sync($plan['id'],$provider,$invoice->id);
expectCheck($subs->running($member['id'])['state']==='past_due' && !$billing->statements($member)
    && str_starts_with($subs->manage($member),'https://invoice.stripe.com/'),'Unpaid invoice offers recovery without extending access');
$invoice=$fake->invoice($sub,'first',$due,$end,true);
$invoice->amount_paid=100;
denied(fn()=>$subs->sync($plan['id'],$provider,$invoice->id),409);
$invoice->amount_paid=2900;
$fake->objects[$invoice->payment_intent]->latest_charge->amount_refunded=100;
denied(fn()=>$subs->sync($plan['id'],$provider,$invoice->id),409);
$fake->objects[$invoice->payment_intent]->latest_charge->amount_refunded=0;
$subs->sync($plan['id'],$provider,$invoice->id);
$subs->sync($plan['id'],$provider,$invoice->id);
expectCheck(count($billing->statements($member))===1 && $subs->dueDate($member['id'])===$end
    && (int)$billing->statements($member)[0]['amount_cents']===2900,'A verified invoice extends one term once at the agreed rate');
expectCheck(str_starts_with($subs->manage($member),'https://billing.stripe.com/'),'Payment updates use the member’s Stripe customer');
denied(fn()=>$subs->manage($other),403);
$subs->cancel($member);
expectCheck(!$subs->running($member['id']) && $subs->dueDate($member['id'])===$end && $sub->status==='canceled','Cancellation preserves the paid period and stops future charges');
$sponsor=$add('sponsor','sponsor');
$club->sponsors()->save($sponsor,['organization'=>'QA partner','description'=>'A local business supporting the community.']);
$club->sponsors()->review($admin,$sponsor['id'],true);
$club->grantCourtesyTerm($admin,$sponsor['id'],'sponsor',date('Y-m-d',time()+86400*90),'QA sponsor term');
$sponsor['status']='active';
$due=$subs->dueDate($sponsor['id']);
$subs->start($sponsor,'year','60000',(string)$due,true);
$plan=$subs->running($sponsor['id']);
$sub=$fake->confirm($plan);
$invoice=$fake->invoice($sub,'annual',$due,$due+86400*365,true);
$subs->sync($plan['id'],$provider,$invoice->id);
expectCheck((int)$db->query('SELECT COUNT(*) FROM club_sponsor_terms')->fetchColumn()===1
    && $billing->statements($sponsor)[0]['program']==='sponsor','Annual sponsor payment extends both the club and sponsor ledgers');
$subs->cancel($sponsor);
$billing->toggle($admin,false);
denied(fn()=>$subs->start($member,'year','31000',(string)$end,true),409);
echo "Subscription checks passed with simulated Stripe objects. No payments were made.\n";
