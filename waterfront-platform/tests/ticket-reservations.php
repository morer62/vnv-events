<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';
$_ENV['WATERFRONT_MEMBERSHIP_WORKFLOW_ENABLED']='0';
$_ENV['WATERFRONT_URL']='https://waterfront.vnvevents.com/club';
$schema = file_get_contents(dirname(__DIR__).'/database/schema.sql');
$dsn = getenv('WATERFRONT_QA_MYSQL_DSN');
$options = [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false];
if ($dsn !== false && $dsn !== '') {
    if (!preg_match('/\Amysql:host=127\.0\.0\.1;port=[1-9][0-9]{3,4};dbname=waterfront_qa_[a-f0-9]{12}\z/', $dsn)) {
        throw new RuntimeException('Use a disposable local Waterfront database.');
    }
    $db=new PDO($dsn,'root','',$options);
    $db->exec('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');
    if (($argv[1] ?? '') === '--race-worker') {
        if (count($argv) !== 6) exit(3);
        try {
            (new TicketReservations($db))->hold(['id'=>$argv[2]],$argv[3],$argv[4],$argv[5]);
            exit(0);
        } catch (ClubError $e) {
            exit($e->status===409 && str_contains($e->getMessage(),'No seats') ? 2 : 3);
        }
    }
    if ($db->query('SHOW TABLES')->fetchColumn() !== false) throw new RuntimeException('QA database must be empty.');
    foreach(explode(';',preg_replace('/^[ \t]*--[^\r\n]*\r?$/m','',$schema)) as $statement) {
        if (trim($statement)) $db->exec($statement . ' ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    }
} else {
    $db = new PDO('sqlite::memory:', options:$options);
    $db->exec('PRAGMA foreign_keys=ON');
    $db->exec($schema);
}
$club = new Club($db, static function (): void { throw new RuntimeException('No mail expected.'); });
$tickets = new TicketReservations($db);
$n = 0;
$assert = static function (bool $ok, string $label) use (&$n): void {
    if (!$ok) throw new RuntimeException('FAIL: '.$label);
    $n++;
    echo 'PASS ', $label, PHP_EOL;
};
$deny = static function (Closure $op, int $status, string $label) use ($assert): void {
    try { $op(); } catch (ClubError $e) { $assert($e->status===$status,$label); return; }
    $assert(false,$label);
};
$sql=static function (string $sql,array $args=[]) use ($db): PDOStatement {
    $stmt=$db->prepare($sql); $stmt->execute($args); return $stmt;
};
$user = static function (string $tag, string $role='member', string $status='active') use ($sql): array {
    $id=Club::issueId();
    $sql('INSERT INTO club_users (id,email,name,password_hash,role,status,verified_at,created_at,terms_version,terms_at)
        VALUES (?,?,?,?,?,?,?,?,?,?)', [$id,$tag.'@example.test',$tag,'not-a-valid-authentication-hash',$role,$status,time(),time(),Club::TERMS,time()]);
    return ['id'=>$id,'role'=>$role,'status'=>$status];
};
$event = static function (int $capacity, string $method='tickets') use ($sql): string {
    $id=Club::issueId();
    $sql("INSERT INTO club_experiences (id,title,description,category,location,starts_at,ends_at,deadline,capacity,status,method)
        VALUES (?,'QA ticket reservation','QA only','solo','QA only',?,?,?,?,'published',?)",
        [$id,time()+4000,time()+7600,time()+3900,$capacity,$method]);
    return $id;
};
$tier = static function (string $event,int $inventory,int $stageOffset=0) use ($sql): array {
    $type=Club::issueId(); $stage=Club::issueId();
    $sql("INSERT INTO club_event_ticket_types (id,experience_id,name,description,price_cents) VALUES (?,?,'Custom QA tier','QA',3555)", [$type,$event]);
    $sql("INSERT INTO club_event_ticket_stages (id,experience_id,name,starts_at,ends_at,discount_percent) VALUES (?,?,'Early QA',?,?,10)",
        [$stage,$event,time()-100+$stageOffset,time()+3600+$stageOffset]);
    $sql('INSERT INTO club_event_ticket_inventory (ticket_type_id,stage_id,quantity) VALUES (?,?,?)', [$type,$stage,$inventory]);
    return [$type,$stage];
};

$a=$user('A'); $b=$user('B'); $c=$user('C'); $admin=$user('Admin','admin'); $pending=$user('Pending','member','pending');
$e=$event(2); [$t,$s]=$tier($e,1); [$t2,$s2]=$tier($e,2); [$lateType,$lateStage]=$tier($e,1,200);
$other=$event(3); [$otherType,$otherStage]=$tier($other,5);
$deny(fn()=>$tickets->hold($pending,$e,$t,$s),403,'pending Level 5 cannot hold a seat');
$deny(fn()=>$tickets->hold($admin,$e,$t,$s),403,'only active verified members hold seats');
$deny(fn()=>$tickets->hold($a,$e,$t,$otherStage),404,'stage must belong to this event');
$deny(fn()=>$tickets->hold($a,$e,$lateType,$lateStage),404,'unopened stages cannot sell');
$hold=$tickets->hold($a,$e,$t,$s);
$assert($hold['state']==='held' && (int)$hold['amount_cents']===3200,'hold locks server price and rounds the stage discount in cents');
$assert($tickets->hold($a,$e,$t,$s)['id']===$hold['id'],'retry reuses the same hold');
$deny(fn()=>$tickets->hold($a,$e,$t2,$s2),409,'one member cannot hold multiple tiers for the same event');
$deny(fn()=>$tickets->hold($b,$e,$t,$s),409,'another member cannot take the last seat in this tier');
$deny(fn()=>$tickets->beginCheckout($b,$hold['id'],'platform'),404,'checkout belongs only to its hold owner');
$sql('UPDATE club_event_ticket_holds SET expires_at=? WHERE id=?',[time()-1,$hold['id']]);
$deny(fn()=>$tickets->beginCheckout($a,$hold['id'],'platform'),409,'an untouched expired hold cannot start checkout');
$hold=$tickets->hold($b,$e,$t,$s);
$id=$hold['id'];
$assert($tickets->beginCheckout($b,$id,'platform')['state']==='checkout_pending','provider handoff locks the seat durably');
$assert($tickets->beginCheckout($b,$id,'platform')['id']===$id,'provider handoff can retry with the same idempotency key');
$deny(fn()=>$tickets->beginCheckout($b,$id,'acct_wrongaccount'),409,'pending checkout may not switch provider accounts');
$sql('UPDATE club_event_ticket_holds SET expires_at=? WHERE id=?',[time()-1,$id]);
$deny(fn()=>$tickets->hold($a,$e,$t,$s),409,'a pending provider checkout never releases solely on the local clock');
$tickets->recordVerifiedCheckout($id,'cs_test_ticket1','open',3200,'usd');
$deny(fn()=>$tickets->recordVerifiedCheckout($id,'cs_test_wrong','expired',3200,'usd'),409,'unrelated provider session cannot release the hold');
$deny(fn()=>$tickets->recordVerifiedCheckout($id,'cs_test_ticket1','paid',100,'usd','pi_test_short'),409,'wrong paid amount never issues admission');
$deny(fn()=>$tickets->recordVerifiedCheckout($id,'cs_test_ticket1','paid',3200,'eur','pi_test_wrong_currency'),409,'wrong currency never issues admission');
$assert((int)$db->query('SELECT COUNT(*) FROM club_reservations')->fetchColumn()===0,'no admission before payment verification');
$tickets->recordVerifiedCheckout($id,'cs_test_ticket1','expired',3200,'usd');
$assert($tickets->recordVerifiedCheckout($id,'cs_test_ticket1','expired',3200,'usd')['state']==='released','verified expiry releases the hold and is replay safe');
$deny(fn()=>$tickets->recordVerifiedCheckout($id,'cs_test_ticket1','paid',3200,'usd','pi_test_too_late'),409,'inconsistent late payment is held for manual review');
$paid=$tickets->hold($a,$e,$t,$s); $tickets->beginCheckout($a,$paid['id'],'platform');
$receipt=$tickets->recordVerifiedCheckout($paid['id'],'cs_test_ticket2','paid',3200,'usd','pi_test_ticket2');
$assert($receipt['state']==='confirmed' && $receipt['reservation_id'] && count($club->roster($admin,$e))===1,'verified payment creates one admission in the existing roster');
$assert($tickets->recordVerifiedCheckout($paid['id'],'cs_test_ticket2','paid',3200,'usd','pi_test_ticket2')['reservation_id']===$receipt['reservation_id']
    && count($club->roster($admin,$e))===1,'duplicate payment delivery creates no second admission');
$deny(fn()=>$club->cancel($a,$e),409,'free RSVP cancellation cannot cancel a paid admission');
$deny(fn()=>$club->publishExperience($admin,$e,false),409,'free event workflow cannot cancel a ticketed event');
$deny(fn()=>$tickets->hold($a,$e,$t2,$s2),409,'an existing confirmed admission cannot be purchased twice');
$tickets->hold($b,$e,$t2,$s2);
$deny(fn()=>$tickets->hold($c,$e,$t2,$s2),409,'overall event capacity applies across different tiers');
$free=$event(1,'free'); [$ft,$fs]=$tier($free,1);
$deny(fn()=>$tickets->hold($c,$free,$ft,$fs),409,'ticket holds are unavailable for free RSVP events');
$assert($club->reserve($c,$free)==='confirmed','existing free RSVP still works');

$fake = new class implements SandboxTicketGateway {
    public bool $loseFirstResponse = false;
    public bool $completeDuringClose = false;
    public bool $refundPending = false;
    public bool $delaySessionLookup = false;
    public bool $unrelatedPayment = false;
    public ?object $session = null;
    public array $requests = [];
    public array $readOptions = [];
    public function create(array $params,array $options): object
    {
        $this->requests[]=[$params,$options];
        $this->session ??= (object)[
            'object'=>'checkout.session','id'=>'cs_test_'.bin2hex(random_bytes(12)),'livemode'=>false,
            'status'=>'open','payment_status'=>'unpaid','mode'=>'payment','currency'=>'usd','payment_intent'=>null,
            'client_reference_id'=>$params['client_reference_id'],'metadata'=>(object)$params['metadata'],
            'amount_total'=>$params['line_items'][0]['price_data']['unit_amount'],'expires_at'=>$params['expires_at'],
            'url'=>'https://checkout.stripe.com/c/pay/test-only',
        ];
        if ($this->loseFirstResponse) { $this->loseFirstResponse=false; throw new RuntimeException('TEST timeout after provider creation'); }
        return clone $this->session;
    }
    public function retrieve(string $session,array $options): object
    {
        $this->readOptions[]=$options;
        if ($session!==($this->session->id ?? null)) throw new RuntimeException('Unexpected sandbox session.');
        return clone $this->session;
    }
    public function expire(string $session,array $options): object
    {
        if ($this->completeDuringClose) { $this->paid(); throw new RuntimeException('Session already complete.'); }
        $this->session->status='expired';
        return clone $this->session;
    }
    public function paid(int $refunded=0): void
    {
        $session=$this->session;
        $pi=$session->payment_intent->id ?? 'pi_test_'.bin2hex(random_bytes(12));
        $session->status='complete'; $session->payment_status='paid';
        $session->payment_intent=(object)[
            'id'=>$pi,'livemode'=>false,'status'=>'succeeded','currency'=>'usd','amount_received'=>$session->amount_total,
            'latest_charge'=>(object)[
                'id'=>'ch_test_'.substr($pi,8),'livemode'=>false,'paid'=>true,'captured'=>true,'disputed'=>false,'status'=>'succeeded','currency'=>'usd',
                'payment_intent'=>$pi,'amount_captured'=>$session->amount_total,'amount_refunded'=>$refunded,
                'refunded'=>$refunded===$session->amount_total,
            ],
        ];
    }
    public function refunds(string $charge,array $options): object
    {
        $pi=$this->session->payment_intent;
        $amount=$pi->latest_charge->amount_refunded;
        return (object)['has_more'=>false,'data'=>$amount===0?[]:[(object)[
            'id'=>'re_test_Refund123','charge'=>$charge,'payment_intent'=>$pi->id,'currency'=>'usd','amount'=>$amount,
            'status'=>$this->refundPending?'pending':'succeeded',
        ]]];
    }
    public function sessionsForPayment(string $intent,array $options): object
    {
        if ($this->delaySessionLookup || $this->unrelatedPayment) return (object)['has_more'=>false,'data'=>[]];
        return (object)['has_more'=>false,'data'=>[$this->session]];
    }
    public function payment(string $intent,array $options): object
    {
        return (object)['id'=>$intent,'livemode'=>false,'metadata'=>(object)[
            'waterfront_program'=>$this->unrelatedPayment?'membership':'event_ticket',
        ]];
    }
};
$adapter=new SandboxTicketCheckout($tickets,$fake);
$se=$event(1); [$st,$ss]=$tier($se,1);
$sandboxHold=$tickets->hold($a,$se,$st,$ss);
$sandboxId=$sandboxHold['id'];
$fake->loseFirstResponse=true;
try {
    $adapter->start($a,$sandboxId,'acct_SandboxFixture');
    $assert(false,'simulated response loss');
} catch (RuntimeException $error) {
    $assert($error->getMessage()==='TEST timeout after provider creation','simulated response loss leaves a durable checkout claim');
}
$deny(fn()=>$tickets->hold($b,$se,$st,$ss),409,'a provider timeout does not give the seat to a second buyer');
$assert($adapter->start($a,$sandboxId,'acct_SandboxFixture')==='https://checkout.stripe.com/c/pay/test-only'
    && count($fake->requests)===2 && $fake->requests[0]===$fake->requests[1]
    && $fake->readOptions[0]===['stripe_account'=>'acct_SandboxFixture'],'retry uses the same Stripe key, payload, expiry and account');
$ref=$fake->session->id;
$fake->session->metadata->experience_id=$other;
$deny(fn()=>$adapter->reconcile($sandboxId,$ref),409,'Stripe metadata from another event is refused');
$fake->session->metadata->experience_id=$se;
$fake->session->livemode=true;
$deny(fn()=>$adapter->reconcile($sandboxId,$ref),409,'live-mode evidence in the sandbox is refused');
$fake->session->livemode=false;
$fake->completeDuringClose=true;
$payment=$adapter->closeUnpaid($sandboxId);
$assert($payment['state']==='confirmed' && count($club->roster($admin,$se))===1,'payment winning the expiry race is reconciled, not released');
$fake->paid(200);
$partial=$adapter->reconcile($sandboxId,$ref);
$assert($partial['state']==='confirmed' && (int)$partial['refunded_cents']===200,'partial Stripe refund is recorded and does not free the admission');
$fake->paid(3200);
$fake->refundPending=true;
$deny(fn()=>$adapter->reconcile($sandboxId,$ref),409,'refund still pending at the provider does not revoke or release a seat');
$assert(count($club->roster($admin,$se))===1,'admission remains in place until the refund succeeds');
$fake->refundPending=false;
$full=$adapter->reconcile($sandboxId,$ref);
$assert($full['state']==='refunded' && (int)$full['refunded_cents']===3200 && $club->roster($admin,$se)===[],'full Stripe refund retracts an unused admission');
$fake->paid(0);
$assert($adapter->reconcile($sandboxId,$ref)['state']==='refunded','out-of-order payment replay cannot restore a refunded admission');
$rebook=$tickets->hold($a,$se,$st,$ss);
$fake->session=null; $fake->completeDuringClose=false;
$adapter->start($a,$rebook['id'],'platform');
$fake->paid();
$rebooked=$adapter->reconcile($rebook['id'],$fake->session->id);
$assert($rebooked['reservation_id']===$full['reservation_id'] && $tickets->checkoutClaim($sandboxId)['state']==='refunded',
    'a fresh purchase after refund can rebook the same member without overwriting the old receipt');
$fake->paid(3200);
$adapter->reconcile($rebook['id'],$fake->session->id);
$fake->session=null; $fake->completeDuringClose=false;
$next=$tickets->hold($b,$se,$st,$ss);
$adapter->start($b,$next['id'],'platform');
$assert($adapter->closeUnpaid($next['id'])['state']==='released','Stripe-confirmed expiry frees an unpaid hold');
$before=$tickets->hold($b,$se,$st,$ss);
$fake->session=null;
$adapter->start($b,$before['id'],'platform');
$fake->paid(200);
$early=$adapter->reconcile($before['id'],$fake->session->id);
$assert($early['state']==='checkout_pending' && (int)$early['refunded_cents']===200 && $club->roster($admin,$se)===[],
    'partial refund observed before fulfillment requires review and issues no ticket');
$fake->paid(3200);
$assert($adapter->reconcile($before['id'],$fake->session->id)['state']==='refunded','full refund before fulfillment releases without issuing a ticket');
$used=$tickets->hold($c,$se,$st,$ss);
$fake->session=null;
$adapter->start($c,$used['id'],'platform');
$fake->paid();
$usedReceipt=$adapter->reconcile($used['id'],$fake->session->id);
$sql('UPDATE club_reservations SET checked_in_at=? WHERE id=?',[time(),$usedReceipt['reservation_id']]);
$fake->paid(3200);
$usedRefund=$adapter->reconcile($used['id'],$fake->session->id);
$assert($usedRefund['state']==='confirmed' && (int)$usedRefund['refunded_cents']===3200 && count($club->roster($admin,$se))===1,
    'a full refund after check-in preserves the attendance record and does not release its seat');
try { new StripeSandboxTicketGateway('sk_live_NotARealKey'); $assert(false,'reject live keys'); }
catch (InvalidArgumentException) { $assert(true,'sandbox adapter refuses live keys before making requests'); }

$whEvent=$event(1);
[$wt,$ws]=$tier($whEvent,1);
$whHold=$tickets->hold($a,$whEvent,$wt,$ws);
$fake->session=null;
$adapter->start($a,$whHold['id'],'platform');
$fake->paid(3200);
$checkoutRef=$fake->session->id;
$intentRef=$fake->session->payment_intent->id;
$inbox=new TicketWebhookInbox($db,'platform');
$secret='whsec_LocalTicketWebhookFixture';
$signed=static function (string $id,string $type,array $object,array $override=[],?int $when=null) use ($secret): array {
    $time=$when??time();
    $raw=json_encode(array_replace([
        'id'=>$id,'object'=>'event','livemode'=>false,'type'=>$type,'data'=>['object'=>$object],
    ],$override),JSON_THROW_ON_ERROR);
    return [$raw,'t='.$time.',v1='.hash_hmac('sha256',$time.'.'.$raw,$secret)];
};
$envelope=['object'=>'checkout.session','id'=>$checkoutRef,
    'customer_details'=>['email'=>'qa-private@example.test'],
    'payment_status'=>'paid','amount_total'=>1,
    'metadata'=>['waterfront_program'=>'event_ticket','hold_id'=>$whHold['id']]];
[$raw,$sig]=$signed('evt_QaCompleted00','checkout.session.completed',$envelope);
$deny(fn()=>TicketWebhookInbox::notice($raw.' ',$sig,$secret,'platform'),400,'a modified Stripe webhook body fails signature verification');
[$oldBody,$oldSig]=$signed('evt_QaExpiredSig0','checkout.session.completed',$envelope,[],time()-600);
$deny(fn()=>TicketWebhookInbox::notice($oldBody,$oldSig,$secret,'platform'),400,'a stale Stripe webhook signature fails verification');
[$liveBody,$liveSig]=$signed('evt_QaLiveIgnored','checkout.session.completed',$envelope,['livemode'=>true]);
$assert(TicketWebhookInbox::notice($liveBody,$liveSig,$secret,'platform')===null,'signed live-mode webhook is ignored by the sandbox');
[$otherBody,$otherSig]=$signed('evt_QaWrongAccount','checkout.session.completed',$envelope,['account'=>'acct_NotThisAccount']);
$assert(TicketWebhookInbox::notice($otherBody,$otherSig,$secret,'platform')===null,'a signed event for another account is ignored');
[$membershipBody,$membershipSig]=$signed('evt_QaNonTicket00','checkout.session.completed',array_replace($envelope,[
    'metadata'=>['waterfront_program'=>'membership','hold_id'=>$whHold['id']],
]));
$assert(TicketWebhookInbox::notice($membershipBody,$membershipSig,$secret,'platform')===null,'membership checkout stays outside the ticket inbox');

[$refundRaw,$refundSig]=$signed('evt_QaRefundFirst','refund.created',['object'=>'refund','payment_intent'=>$intentRef]);
$notice=TicketWebhookInbox::notice($refundRaw,$refundSig,$secret,'platform');
$inbox->enqueue($notice); $inbox->enqueue($notice);
$assert((int)$db->query('SELECT COUNT(*) FROM club_event_ticket_notifications')->fetchColumn()===1
    && $tickets->checkoutClaim($whHold['id'])['state']==='checkout_pending','duplicate signed notification queues once without issuing or releasing a seat');
$fake->delaySessionLookup=true;
$assert($inbox->process($adapter)['retry']===1 && $tickets->checkoutClaim($whHold['id'])['state']==='checkout_pending','refund lookup delay backs off and retains the seat');
$fake->delaySessionLookup=false;
$sql('UPDATE club_event_ticket_notifications SET next_at=? WHERE event_id=?',[time()-1,$notice['id']]);
$assert($inbox->process($adapter)['done']===1 && $tickets->checkoutClaim($whHold['id'])['state']==='refunded'
    && $club->roster($admin,$whEvent)===[],'signed full refund before completion releases without issuing admission');
$completed=TicketWebhookInbox::notice($raw,$sig,$secret,'platform');
$inbox->enqueue($completed);
$stored=$sql('SELECT * FROM club_event_ticket_notifications WHERE event_id=?',[$completed['id']])->fetch();
$assert(!str_contains(json_encode($stored,JSON_THROW_ON_ERROR),'qa-private@example.test')
    && !in_array('amount_total',array_keys($stored),true),'durable notification stores no payload, amounts or customer data');
$assert($inbox->process($adapter)['done']===1 && $tickets->checkoutClaim($whHold['id'])['state']==='refunded','out-of-order signed completion does not reopen a fully refunded ticket');

[$retryRaw,$retrySig]=$signed('evt_QaNeedsReview','refund.updated',['object'=>'refund','payment_intent'=>$intentRef]);
$retryNotice=TicketWebhookInbox::notice($retryRaw,$retrySig,$secret,'platform');
$inbox->enqueue($retryNotice);
$sql('UPDATE club_event_ticket_notifications SET lease_until=?,lease_token=? WHERE event_id=?',[time()+120,Club::issueId(),$retryNotice['id']]);
$assert($inbox->process($adapter)['done']===0,'processing respects a current worker lease');
$sql('UPDATE club_event_ticket_notifications SET attempts=7,lease_until=? WHERE event_id=?',[time()-1,$retryNotice['id']]);
$fake->delaySessionLookup=true;
$assert($inbox->process($adapter)['review']===1 && $inbox->reviewQueue()[0]['event_id']===$retryNotice['id'],'a stuck event is leased again and eventually moved to operator review');
$fake->delaySessionLookup=false;
$assert($inbox->retryReviewed($retryNotice['id']) && $inbox->process($adapter)['done']===1,'operator can replay a reviewed event without reviving a refunded seat');
$fake->unrelatedPayment=true;
[$unrelatedRaw,$unrelatedSig]=$signed('evt_QaOtherRefund','refund.updated',['object'=>'refund','payment_intent'=>$intentRef]);
$inbox->enqueue(TicketWebhookInbox::notice($unrelatedRaw,$unrelatedSig,$secret,'platform'));
$assert($inbox->process($adapter)['ignored']===1,'refund confirmed as non-ticket activity is ignored');
$fake->unrelatedPayment=false;

$paidViaWebhook=$tickets->hold($b,$whEvent,$wt,$ws);
$fake->session=null;
$adapter->start($b,$paidViaWebhook['id'],'platform');
$noticeFor=static function (string $id,string $type,array $hold) use ($signed,$fake,$secret,$inbox): array {
    [$raw,$signature]=$signed($id,$type,[
        'object'=>'checkout.session','id'=>$fake->session->id,'payment_status'=>'paid','amount_total'=>1,
        'metadata'=>['waterfront_program'=>'event_ticket','hold_id'=>$hold['id']],
    ]);
    $notice=TicketWebhookInbox::notice($raw,$signature,$secret,'platform');
    $inbox->enqueue($notice);
    return $notice;
};
$paidNotice=$noticeFor('evt_QaPaidSecond0','checkout.session.completed',$paidViaWebhook);
$assert($inbox->process($adapter)['retry']===1 && $club->roster($admin,$whEvent)===[],'webhook snapshot alone cannot fulfill while Stripe says unpaid');
$fake->paid();
$sql('UPDATE club_event_ticket_notifications SET next_at=? WHERE event_key=?',[time()-1,hash('sha256',$paidNotice['id'])]);
$assert($inbox->process($adapter)['done']===1 && count($club->roster($admin,$whEvent))===1,'worker issues exactly one admission from canonical Stripe payment');
$inbox->enqueue($paidNotice);
$assert($inbox->process($adapter)['done']===0 && count($club->roster($admin,$whEvent))===1,'post-fulfillment Stripe replay is a no-op');

$expiringEvent=$event(1); [$expType,$expStage]=$tier($expiringEvent,1);
$expiring=$tickets->hold($b,$expiringEvent,$expType,$expStage);
$fake->session=null;
$adapter->start($b,$expiring['id'],'platform');
$expiredNotice=$noticeFor('evt_QaExpirySecond','checkout.session.expired',$expiring);
$assert($inbox->process($adapter)['retry']===1,'an expiry notification cannot release a checkout that is still open');
$fake->session->status='expired';
$sql('UPDATE club_event_ticket_notifications SET next_at=? WHERE event_key=?',[time()-1,hash('sha256',$expiredNotice['id'])]);
$assert($inbox->process($adapter)['done']===1 && $tickets->hold($c,$expiringEvent,$expType,$expStage)['state']==='held','canonical expiry makes the tier seat available again');

$realSandbox = getenv('WATERFRONT_RUN_STRIPE_TICKET_SMOKE') === '1';
if ($realSandbox) {
    $key=setting('WATERFRONT_STRIPE_KEY');
    $account=setting('WATERFRONT_STRIPE_TEST_ACCOUNT');
    if (!preg_match('/\Ask_test_[A-Za-z0-9]+\z/D',$key) || ($account!=='platform' && !preg_match('/\Aacct_[A-Za-z0-9]{8,95}\z/D',$account))) {
        fwrite(STDERR,"Stripe sandbox smoke requires a dedicated test key and destination. No request was made.\n");
        exit(2);
    }
    $liveTest=new SandboxTicketCheckout($tickets,new StripeSandboxTicketGateway($key));
    $providerEvent=$event(1); [$pt,$ps]=$tier($providerEvent,1);
    $p=$tickets->hold($a,$providerEvent,$pt,$ps);
    try {
        $url=$liveTest->start($a,$p['id'],$account);
        $assert($url!==null && str_starts_with($url,'https://checkout.stripe.com/'),'real Stripe sandbox creates and retrieves a hosted session');
        $assert($liveTest->closeUnpaid($p['id'])['state']==='released','real Stripe sandbox expires the unpaid session and releases its hold');
    } catch (Throwable $error) {
        fwrite(STDERR,'Stripe sandbox smoke failed ('.get_class($error)."). No card was used.\n");
        exit(1);
    }
}
if ($dsn !== false && $dsn !== '') {
    $race=$event(1); [$rt,$rs]=$tier($race,1);
    $workers=[];
    try {
        $db->beginTransaction();
        $sql('UPDATE club_experiences SET capacity=capacity WHERE id=?', [$race]);
        foreach ([$a,$b] as $person) {
            $process=proc_open([PHP_BINARY,__FILE__,'--race-worker',$person['id'],$race,$rt,$rs],
                [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
            if (!is_resource($process)) throw new RuntimeException('Could not launch a QA reservation worker.');
            $workers[]=[$process,$pipes];
        }
    } finally {
        if ($db->inTransaction()) $db->commit();
    }
    $exits=[];
    foreach ($workers as [$process,$pipes]) {
        foreach ($pipes as $pipe) fclose($pipe);
        $exits[]=proc_close($process);
    }
    sort($exits);
    $assert($exits===[0,2] && (int)$sql('SELECT COUNT(*) FROM club_event_ticket_holds WHERE experience_id=?',[$race])->fetchColumn()===1,
        'two independent MySQL connections competing for the last seat create only one hold');
}
echo $n, ' reservation and sandbox checkout checks passed. No payment was attempted.', PHP_EOL;
