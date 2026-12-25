<?php declare(strict_types=1);

if (PHP_SAPI!=='cli') exit(1);
require dirname(__DIR__).'/src/Club.php';
require dirname(__DIR__).'/src/EmbeddedSquare.php';

// Record the requests without a network, merchant credentials or a real card.
$check=static function(bool $ok,string $label): void {
    if (!$ok) throw new RuntimeException('FAIL: '.$label);
    echo "PASS $label\n";
};
$deny=static function(Closure $call,int $status,string $label) use ($check): void {
    try { $call(); } catch (ClubError $error) {
        $check($error->status===$status && !str_contains($error->getMessage(),'private_fixture'),$label);
        return;
    }
    throw new RuntimeException('Expected rejection: '.$label);
};
$provider=['id'=>str_repeat('a',32),'provider_type'=>'square','is_active'=>1,'is_verified'=>1,
    'environment'=>'sandbox','currency'=>'USD','public_key'=>'sandbox-sq0idb-fixture',
    'secret_key'=>'private_fixture','location_id'=>'LOCATION_QA'];
$offer=['id'=>str_repeat('b',32),'user_id'=>str_repeat('c',32),'amount_cents'=>'10150','attempted_at'=>time()];
$token='cnon:private_fixture';
$location=['id'=>$provider['location_id'],'currency'=>'USD','status'=>'ACTIVE','capabilities'=>['CREDIT_CARD_PROCESSING']];
$verify=static function(string $url,?array $body) use (&$location,$check): array {
    $check($url==='https://connect.squareupsandbox.com/v2/locations/LOCATION_QA' && $body===null,'Location verification uses the sandbox endpoint');
    return [200,['location'=>$location]];
};
EmbeddedSquare::verifyProvider($provider,$verify);
foreach (['status'=>'INACTIVE','currency'=>'EUR','capabilities'=>[],'id'=>'OTHER'] as $key=>$invalid) {
    $old=$location[$key];
    $location[$key]=$invalid;
    $deny(fn()=>EmbeddedSquare::verifyProvider($provider,$verify),409,'Reject mismatched location '.$key);
    $location[$key]=$old;
}
$deny(fn()=>new EmbeddedSquare(['environment'=>'production']+$provider,$verify),409,'Reject a test application in live mode');
$deny(fn()=>(new EmbeddedSquare(['is_active'=>0]+$provider,$verify))->prepare($offer,true),409,'Reject inactive provider');
$calls=[];
$status=200;
$response=[];
$transport=static function(string $url, ?array $body) use (&$calls,&$status,&$response): array {
    $calls[]=[$url,$body];
    if (str_contains($url,'/payments?')) {
        if (!str_contains($url,'cursor=')) return [200,['payments'=>[['reference_id'=>'unrelated']],'cursor'=>'second']];
        return [200,['payments'=>isset($response['payment']) ? [$response['payment']] : []]];
    }
    return [$status,$response];
};
$adapter=new EmbeddedSquare($provider,$transport);
$ready=$adapter->prepare($offer,true);
$ref=$ready['reference'];
$check($ready['status']==='ready' && !$calls && $ready===$adapter->prepare($offer,true)
    && strlen($ref)<=40 && $adapter->prepare(['checkout_attempt'=>'new']+$offer,true)['reference']!==$ref,
    'Preparation is local, idempotent and supports a new attempt after a definite decline');
$deny(fn()=>$adapter->prepare($offer,false),409,'Reject a live request against sandbox credentials');
$deny(fn()=>$adapter->charge(['amount_cents'=>5_000]+$offer,true,$ref,$token),409,'Reject a changed amount');
$deny(fn()=>$adapter->charge($offer,true,$ref,'CASH'),422,'Reject cash or external funds');
$deny(fn()=>$adapter->charge($offer,true,$ref,'ccof:fixture'),422,'Reject stored payment methods');
$check(!$calls,'No provider request on invalid data');
$money=['amount'=>10150,'currency'=>'USD'];
$payment=['id'=>'payment_qa','location_id'=>'LOCATION_QA','reference_id'=>$ref,'source_type'=>'CARD',
    'amount_money'=>$money,'total_money'=>$money,'status'=>'COMPLETED','card_details'=>['status'=>'CAPTURED'],
    'application_details'=>['application_id'=>$provider['public_key']]];
$response=['payment'=>$payment];
$result=$adapter->charge($offer,true,$ref,$token);
$check($result===['reference'=>$ref,'payment'=>'payment_qa','status'=>'confirmed']
    && $calls[0][0]==='https://connect.squareupsandbox.com/v2/payments' && $calls[0][1]=== [
        'source_id'=>$token,'idempotency_key'=>$ref,'reference_id'=>$ref,'amount_money'=>$money,
        'location_id'=>'LOCATION_QA','autocomplete'=>true,
    ],'Square captures the exact USD price with a stable key');
$retryRef=$adapter->prepare(['checkout_attempt'=>'new']+$offer,true)['reference'];
$response=['payment'=>['reference_id'=>$retryRef]+$payment];
$check($adapter->charge($offer,true,$retryRef,$token)['reference']===$retryRef,
    'A new request can recover the persisted attempt after a definite decline');
foreach (['location_id'=>'other','reference_id'=>'other','source_type'=>'CASH','amount_money'=>['amount'=>100,'currency'=>'USD'],
    'total_money'=>['amount'=>10150,'currency'=>'EUR'],'refunded_money'=>['amount'=>1,'currency'=>'USD'],
    'refund_ids'=>['refund'],'application_details'=>['application_id'=>'other']] as $key=>$invalid) {
    $response=['payment'=>[$key=>$invalid]+$payment];
    $deny(fn()=>$adapter->charge($offer,true,$ref,$token),409,'Refuse mismatched '.$key.' evidence');
}
$response=['payment'=>['status'=>'APPROVED']+$payment];
$check($adapter->charge($offer,true,$ref,$token)['status']==='pending','Authorization is not capture');
$status=400;
$response=['errors'=>[['code'=>'GENERIC_DECLINE','detail'=>'private_fixture']]];
$deny(fn()=>$adapter->charge($offer,true,$ref,$token),422,'Definite decline allows a fresh card');
$response=['errors'=>[['code'=>'CARD_TOKEN_USED','detail'=>'private_fixture']]];
$deny(fn()=>$adapter->charge($offer,true,$ref,$token),503,'Used token is ambiguous, never a new charge');
$status=503;
$deny(fn()=>$adapter->charge($offer,true,$ref,$token),503,'Do not retry blindly after a provider outage');
$status=200;
$calls=[];
$response=[];
$check($adapter->retrieve($offer,true,$ref)['status']==='pending','An empty listing is not proof of failure');
$response=['payment'=>$payment];
$check($adapter->retrieve($offer,true,$ref)===$result && $calls[4][0]==='https://connect.squareupsandbox.com/v2/payments/payment_qa'
    && !array_filter($calls,static fn(array $call):bool=>$call[1]!==null),'Paginated reconciliation verifies the precise payment without charging again');
