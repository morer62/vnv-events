<?php declare(strict_types=1);

namespace Stripe {
    // No network or real credentials. Simulate an SDK replay and authoritative lookup.
    final class StripeClient
    {
        public static self $current;
        public object $paymentIntents;
        public object $checkout;
        public function __construct(string $key)
        {
            self::$current = $this;
            $this->paymentIntents = new class {
                public array $keys = [];
                public object $intent;
                public function create(array $params, array $options): object
                {
                    $this->keys[]=$options['idempotency_key'];
                    if (!isset($this->intent)) {
                        $this->intent=(object)($params+[
                            'id'=>'pi_membershiptest1','livemode'=>false,'status'=>'requires_payment_method',
                            'amount_received'=>0,'latest_charge'=>null,'client_secret'=>'pi_membershiptest1_secret_fixture',
                        ]);
                        $this->intent->metadata=(object)$params['metadata'];
                    }
                    return (object)['id'=>$this->intent->id,'status'=>'requires_payment_method'];
                }
                public function retrieve(string $id, array $params): object
                {
                    if ($params!==['expand'=>['latest_charge','payment_method']]) throw new \RuntimeException('Missing charge details');
                    return $this->intent;
                }
            };
            $this->checkout = (object)['sessions'=>new class {
                public object $session;
                public int $expired=0;
                public function retrieve(string $id): object { return $this->session; }
                public function expire(string $id): object
                {
                    $this->expired++;
                    $this->session->status='expired';
                    return $this->session;
                }
            }];
        }
    }
}

namespace {
    if (PHP_SAPI !== 'cli') exit(1);
    require dirname(__DIR__).'/src/Club.php';
    require_once dirname(__DIR__).'/src/EmbeddedStripe.php';
    $check = static function(bool $ok, string $label): void {
        if (!$ok) throw new RuntimeException('FAIL '.$label);
        echo "PASS $label\n";
    };
    $deny = static function(Closure $call, string $label) use ($check): void {
        try { $call(); } catch (ClubError $error) { $check($error->status===409,$label); return; }
        throw new RuntimeException('Expected rejection: '.$label);
    };
    $provider=['provider_type'=>'stripe','is_verified'=>1,'is_active'=>1,'environment'=>'sandbox',
        'secret_key'=>'sk_test_fixture','public_key'=>'pk_test_fixture'];
    $offer=['id'=>str_repeat('a',32),'user_id'=>str_repeat('b',32),'amount_cents'=>'10150',
        'concept'=>'Fixture','member_email'=>'fixture@example.test'];
    $deny(fn()=>new EmbeddedStripe(['environment'=>'production']+$provider),'Reject mismatched mode and credentials');
    $deny(fn()=>new EmbeddedStripe(['is_active'=>0]+$provider),'Reject inactive providers');
    $adapter=new EmbeddedStripe($provider);
    $sdk=Stripe\StripeClient::$current;
    $deny(fn()=>$adapter->prepare($offer,false),'Never issue a live payment using a test provider');
    $ready=$adapter->prepare($offer,true);
    $intent=$sdk->paymentIntents->intent;
    $check($ready['status']==='ready' && $ready['client_secret']===$intent->client_secret
        && $intent->metadata->waterfront_program==='membership_sandbox' && !isset($intent->receipt_email),'Create a private card-only test intent');
    $intent->latest_charge=(object)['amount_captured'=>0,'amount_refunded'=>0,'paid'=>false,'disputed'=>false,'status'=>'failed'];
    $check($adapter->prepare($offer,true)['status']==='ready' && count(array_unique($sdk->paymentIntents->keys))===1,
        'Retry a failed card against the same intent');
    $intent->status='requires_action';
    $check($adapter->retrieve($offer,true,$intent->id)['action_required'],'Resume bank authentication');
    $intent->status='processing';
    $check($adapter->retrieve($offer,true,$intent->id)['status']==='pending','Processing does not confirm a payment');
    $intent->status='succeeded';
    $intent->amount_received=10150;
    $intent->latest_charge=(object)['amount_captured'=>10150,'amount_refunded'=>0,'amount'=>10150,
        'currency'=>'usd','livemode'=>false,'payment_intent'=>$intent->id,'status'=>'succeeded','paid'=>true,
        'captured'=>true,'disputed'=>false,'refunded'=>false,'payment_method_details'=>(object)['type'=>'card']];
    $confirmed=$adapter->prepare($offer,true);
    $check($confirmed['status']==='confirmed' && $confirmed['payment']===$intent->id
        && !isset($confirmed['client_secret']),'Recheck cached creation responses and confirm only a captured charge');
    $deny(fn()=>$adapter->retrieve(['user_id'=>str_repeat('c',32)]+$offer,true,$intent->id),'Reject a different member');
    $deny(fn()=>$adapter->retrieve(['amount_cents'=>100]+$offer,true,$intent->id),'Reject a different amount');
    $deny(fn()=>$adapter->retrieve($offer,true,'pi_unrelated123'),'Reject a different payment ID');
    $intent->livemode=true;
    $deny(fn()=>$adapter->retrieve($offer,true,$intent->id),'Reject a live intent in sandbox');
    $intent->livemode=false;
    $intent->latest_charge->disputed=true;
    $deny(fn()=>$adapter->retrieve($offer,true,$intent->id),'Reject disputed charges');
    $intent->latest_charge->disputed=false;
    $intent->latest_charge->amount_refunded=50;
    $deny(fn()=>$adapter->retrieve($offer,true,$intent->id),'Reject partial refunds');
    $prior=$sdk->checkout->sessions;
    $prior->session=(object)['id'=>'cs_test_membership1','status'=>'open','payment_status'=>'unpaid','mode'=>'payment',
        'amount_total'=>10150,'currency'=>'usd','livemode'=>false,'client_reference_id'=>$offer['id'],'metadata'=>$intent->metadata];
    $deny(fn()=>$adapter->expirePrior($prior->session->id,['id'=>str_repeat('d',32)]+$offer,true),'Do not expire a different offer');
    $prior->session->payment_status='paid';
    $deny(fn()=>$adapter->expirePrior($prior->session->id,$offer,true),'Do not replace a paid session');
    $prior->session->payment_status='unpaid';
    $adapter->expirePrior($prior->session->id,$offer,true);
    $adapter->expirePrior($prior->session->id,$offer,true);
    $check($prior->expired===1,'Expire only the old unpaid link and tolerate retries');
}
