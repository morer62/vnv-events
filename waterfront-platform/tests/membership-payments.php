<?php
declare(strict_types=1);

$_ENV['WATERFRONT_MEMBERSHIP_WORKFLOW_ENABLED'] = '1';
require dirname(__DIR__) . '/src/bootstrap.php';

final class FakeMembershipGateway implements MembershipPaymentGateway
{
    public array $sessions = [];
    public function create(array $offer, string $account): object
    {
        $id = 'cs_test_' . bin2hex(random_bytes(12));
        return $this->sessions[$id] = (object)[
            'id'=>$id,'status'=>'open','url'=>'https://checkout.stripe.com/c/pay/' . $id,
            'mode'=>'payment','payment_status'=>'unpaid','currency'=>'usd','amount_total'=>(int)$offer['amount_cents'],
            'metadata'=>(object)['waterfront_program'=>'membership','offer_id'=>$offer['id'],'user_id'=>$offer['user_id']],
            'payment_intent'=>null,
        ];
    }
    public function retrieve(string $sessionId, string $account): object
    {
        return $this->sessions[$sessionId] ?? throw new RuntimeException('Provider session not found.');
    }
    public function markPaid(string $sessionId): void
    {
        $session = $this->sessions[$sessionId];
        $session->status = 'complete';
        $session->payment_status = 'paid';
        $session->payment_intent = (object)[
            'id'=>'pi_test_' . bin2hex(random_bytes(12)),'status'=>'succeeded',
            'latest_charge'=>(object)['amount_captured'=>$session->amount_total,'amount_refunded'=>0],
        ];
    }
}

$db = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$db->exec('PRAGMA foreign_keys=ON');
$db->exec(file_get_contents(dirname(__DIR__) . '/database/schema.sql'));
$mail = [];
$club = new Club($db, static function ($email,$purpose,$token) use (&$mail): void { $mail[$email][$purpose] = $token; });
$gateway = new FakeMembershipGateway();
$payments = new MembershipPayments($db,$club,$gateway);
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
$settings = new PaymentSettings($db,$club,static fn(string $id): object =>
    (object)['charges_enabled'=>true,'details_submitted'=>true]);
$deny(fn()=>$settings->current($staff),403,'Level 4 cannot view payment settings');
$deny(fn()=>$settings->save($staff,'acct_test12345',false),403,'Level 4 cannot change payment settings');
$deny(fn()=>$settings->save($admin,'acct_test12345',true),409,'server gate blocks test checkout by default');
$_ENV['WATERFRONT_STRIPE_KEY']='sk_test_OnlyForAutomatedChecks';
$_ENV['WATERFRONT_TEST_CHECKOUT_ENABLED']='1';
$deny(fn()=>$settings->save($admin,'acct_test12345',true),409,'webhook secret is required before enabling checkout');
$_ENV['WATERFRONT_STRIPE_WEBHOOK_SECRET']='whsec_OnlyForAutomatedChecks';
$unreadySettings = new PaymentSettings($db,$club,static fn(string $id): object =>
    (object)['charges_enabled'=>false,'details_submitted'=>false]);
$deny(fn()=>$unreadySettings->save($admin,'acct_test12345',true),409,'unready Stripe test account cannot be enabled');
$settings->save($admin,'platform',true);
$assert($settings->activeTestAccount()==='platform','Level 1 can select VNV platform TEST destination');
$settings->save($admin,'acct_test12345',true);
$assert($settings->current($admin)['enabled'] && $settings->activeTestAccount()==='acct_test12345','Level 1 configures test account without storing secrets');
$requests = $club->membership();
$offers = $club->membershipOffers();
$requests->review($staff,$member['id'],'initial','offer_pending');
$requestId = $requests->queue($staff)['applicants'][0]['request_id'];
$offerId = $offers->saveDraft($admin,$requestId,'One-year club membership','125.00','Approved member terms.');
$deny(fn()=>$payments->createLink($staff,$offerId,'acct_test12345'),409,'unsigned offer cannot be charged');
$offers->issue($staff,$requestId);
$offers->sign($member,$offerId,'Member Example',true);
$deny(fn()=>$payments->createLink($member,$offerId,'acct_test12345'),403,'member cannot issue payment link');
$link = $payments->createLink($staff,$offerId,'acct_test12345');
$assert(str_starts_with($link,'https://checkout.stripe.com/'),'hosted link is private and provider-issued');
$assert($offers->forMember($member)[0]['checkout_url']===$link,'signed member sees private TEST link when gate is open');
$_ENV['WATERFRONT_TEST_CHECKOUT_ENABLED']='0';
$assert($offers->forMember($member)[0]['checkout_url']===null,'member API hides link when server gate closes');
$_ENV['WATERFRONT_TEST_CHECKOUT_ENABLED']='1';
$assert($payments->createLink($admin,$offerId,'acct_test12345')===$link,'checkout creation is idempotent');
$sessionId = array_key_first($gateway->sessions);
$deny(fn()=>$payments->reconcile($sessionId,'acct_other12345'),404,'foreign account cannot settle');
$deny(fn()=>$payments->reconcile($sessionId,'acct_test12345'),409,'open checkout does not activate membership');
$assert($db->query('SELECT COUNT(*) FROM club_membership_terms')->fetchColumn() === 0,'no term exists before payment');
$gateway->markPaid($sessionId);
$session = $gateway->sessions[$sessionId];
$session->amount_total--;
$deny(fn()=>$payments->reconcile($sessionId,'acct_test12345'),409,'wrong amount rejected');
$session->amount_total++;
$session->metadata->user_id='other';
$deny(fn()=>$payments->reconcile($sessionId,'acct_test12345'),409,'wrong member rejected');
$session->metadata->user_id=$member['id'];
$session->payment_intent->latest_charge->amount_refunded=100;
$deny(fn()=>$payments->reconcile($sessionId,'acct_test12345'),409,'refunded charge rejected');
$session->payment_intent->latest_charge->amount_refunded=0;
$receipt = $payments->reconcile($sessionId,'acct_test12345');
$assert($receipt['offer_id']===$offerId && $receipt['provider_session']===$sessionId,'provider capture creates a verified receipt');
$assert($offers->forMember($member)[0]['verified_at']!==null,'member offer reports verified payment');
$assert($db->query("SELECT status FROM club_users WHERE id='".$member['id']."'")->fetchColumn()==='pending','payment alone does not activate membership');
$assert((int)$db->query('SELECT COUNT(*) FROM club_membership_terms')->fetchColumn()===0,'payment alone creates no active term');
$assert($payments->reconcile($sessionId,'acct_test12345')['offer_id']===$offerId,'webhook replay preserves same receipt');
$assert((int)$db->query('SELECT COUNT(*) FROM club_membership_verified_payments')->fetchColumn()===1,'replay never duplicates receipt');
$session->payment_intent->latest_charge->amount_refunded=100;
$deny(fn()=>$payments->verifyOffer($admin,$offerId),409,'fresh Level 1 verification detects refund after receipt');
$session->payment_intent->latest_charge->amount_refunded=0;
$assert($payments->verifyOffer($admin,$offerId)['offer_id']===$offerId,'Level 1 can verify the recorded checkout again');
$manual = new ManualMembershipGrants($db,$club);
$expiry = static function (): string { return (new DateTimeImmutable('now',new DateTimeZone('America/New_York')))->modify('+1 year')->format('Y-m-d'); };
$deny(fn()=>$manual->grant($staff,$offerId,'verified_checkout','','Provider paid and reviewed.',$expiry()),403,'Level 4 cannot activate a paid term');
$deny(fn()=>$manual->grant($admin,$offerId,'external_payment','outside','Provider paid and reviewed.',$expiry()),409,'provider checkout cannot be relabeled external');
$term = $manual->grant($admin,$offerId,'verified_checkout','','Provider paid and reviewed.',$expiry());
$assert($term['offer_id']===$offerId && (int)$term['ends_at'] > (int)$term['starts_at'],'Level 1 activates an annual term');
$assert($db->query("SELECT status FROM club_users WHERE id='".$member['id']."'")->fetchColumn()==='active','Level 1 activation grants membership');
$assert($payments->reconcile($sessionId,'acct_test12345')['offer_id']===$offerId,'webhook replay after activation remains safe');
$assert((int)$db->query('SELECT COUNT(*) FROM club_membership_terms')->fetchColumn()===1,'activation and replay never duplicate term');
$deny(fn()=>$payments->createLink($staff,$offerId,'acct_test12345'),409,'paid offer cannot be charged again');
$member = $club->user($club->login(['email'=>'member@example.test','password'=>'QA-strong-phrase-88'])['token']);
$requests->requestRenewal($member);
$renewalRequest = $requests->queue($staff)['renewals'][0]['id'];
$requests->review($staff,$member['id'],'renewal','offer_pending');
$renewalOffer = $offers->saveDraft($staff,$renewalRequest,'Renewal','125.00','Renewal agreement.');
$offers->issue($staff,$renewalRequest);
$offers->sign($member,$renewalOffer,'Member Example',true);
$payments->createLink($staff,$renewalOffer,'platform');
$renewalSession = array_key_last($gateway->sessions);
$gateway->markPaid($renewalSession);
$deny(fn()=>$payments->reconcile($renewalSession,'acct_test12345'),404,'platform payment cannot settle as a connected account');
$payments->reconcile($renewalSession,'platform');
$renewalExpiry = (new DateTimeImmutable('@'.$term['ends_at']))->setTimezone(new DateTimeZone('America/New_York'))->modify('+1 year')->modify('-1 day')->format('Y-m-d');
$renewalTerm = $manual->grant($admin,$renewalOffer,'verified_checkout','','Renewal payment reviewed.',$renewalExpiry);
$assert((int)$renewalTerm['starts_at']===(int)$term['ends_at'],'paid renewal begins at previous expiry');
$another = $create('another');
$requests->review($staff,$another['id'],'initial','offer_pending');
$anotherRequest = array_values(array_filter($requests->queue($staff)['applicants'],static fn($row)=>$row['id']===$another['id']))[0]['request_id'];
$anotherOffer = $offers->saveDraft($staff,$anotherRequest,'One-year club membership','125.00','Approved member terms.');
$offers->issue($staff,$anotherRequest);
$offers->sign($another,$anotherOffer,'Another Member',true);
$payments->createLink($staff,$anotherOffer,'acct_test12345');
$anotherSession = array_key_last($gateway->sessions);
$gateway->markPaid($anotherSession);
$db->prepare('UPDATE club_capacities SET max_members=1 WHERE scope=?')->execute(['Broward']);
$payments->reconcile($anotherSession,'acct_test12345');
$deny(fn()=>$manual->grant($admin,$anotherOffer,'verified_checkout','','Capacity review required.',$expiry()),409,'full county pauses activation after verified payment');
$assert((int)$db->query('SELECT COUNT(*) FROM club_membership_terms')->fetchColumn()===2,'capacity failure adds no false term');
$db->prepare('UPDATE club_membership_terms SET ends_at=? WHERE user_id=?')->execute([time()-1,$member['id']]);
$expired = $club->user($club->login(['email'=>'member@example.test','password'=>'QA-strong-phrase-88'])['token']);
$assert($expired['status']==='expired','expired paid terms remove member access without deleting the account');
$assert($requests->requestRenewal($expired)!=='','expired member can still request renewal review');
echo "$checks membership-payment checks passed. No live charge was created.\n";
