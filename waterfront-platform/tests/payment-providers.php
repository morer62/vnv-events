<?php
declare(strict_types=1);

$_ENV['WATERFRONT_ENV'] = 'local';
$_ENV['WATERFRONT_MEMBERSHIP_WORKFLOW_ENABLED'] = '1';
$_ENV['WATERFRONT_TEST_CHECKOUT_ENABLED'] = '1';
$_ENV['WATERFRONT_LIVE_CHECKOUT_ENABLED'] = '0';
$_ENV['WATERFRONT_PAYMENT_SETTINGS_KEY'] = '';
$private = sys_get_temp_dir() . '/waterfront-payment-qa-' . bin2hex(random_bytes(6));
mkdir($private, 0700);
$_ENV['WATERFRONT_PAYMENT_SETTINGS_KEY_FILE'] = $private . '/payment-settings.key';
require dirname(__DIR__) . '/src/bootstrap.php';

$db = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$db->exec('PRAGMA foreign_keys=ON');
$db->exec(file_get_contents(dirname(__DIR__) . '/database/schema.sql'));
$mail = [];
$club = new Club($db, static function ($email,$purpose,$token) use (&$mail): void { $mail[$email][$purpose]=$token; });
$checks = 0;
$assert = static function (bool $ok, string $label) use (&$checks): void {
    if (!$ok) throw new RuntimeException('FAIL: ' . $label);
    echo "PASS $label\n";
    ++$checks;
};
$deny = static function (Closure $call, int $status, string $label) use ($assert): void {
    try { $call(); } catch (ClubError $error) { $assert($error->status===$status,$label); return; }
    $assert(false,$label);
};
$create = static function (string $tag, string $role) use ($club,$db,&$mail): array {
    $email=$tag.'@example.test';
    $club->signup(['email'=>$email,'name'=>ucfirst($tag),'password'=>'QA-long-phrase-772','adult_terms'=>true,'county'=>'Broward']);
    $club->confirm(['token'=>$mail[$email]['verify']],true);
    $db->prepare("UPDATE club_users SET role=?,status='active' WHERE email=?")->execute([$role,$email]);
    return $club->user($club->login(['email'=>$email,'password'=>'QA-long-phrase-772'])['token']);
};
$admin=$create('paymentowner','admin');
$staff=$create('paymentmanager','staff');
$verifyCount=0;
$failVerify=false;
$registry=new PaymentProviders($db,$club,static function (array $provider,string $secret) use (&$verifyCount,&$failVerify): void {
    if ($failVerify) throw new RuntimeException('Provider temporarily unavailable');
    if ($provider['provider_type']==='stripe' && !str_starts_with($secret,'sk_')) throw new RuntimeException('Invalid key');
    ++$verifyCount;
});
$deny(fn()=>$registry->list($staff),403,'Level 4 cannot view provider list');
$deny(fn()=>$registry->initializeKey($staff),403,'Level 4 cannot initialize payment vault');
$registry->initializeKey($admin);
$assert(PaymentProviders::keyReady() && is_file($private.'/payment-settings.key'),'Level 1 initializes private provider key');
if (DIRECTORY_SEPARATOR !== '\\') {
    $assert((fileperms($private.'/payment-settings.key') & 0777)===0600,'private provider key has restrictive permissions');
}
$sandbox=[
    'provider_type'=>'stripe','provider_name'=>'Stripe Sandbox','environment'=>'sandbox',
    'public_key'=>'pk_test_Example123','secret_key'=>'sk_test_Example123',
    'webhook_secret'=>'',
];
$deny(fn()=>$registry->save($staff,$sandbox),403,'Level 4 cannot save provider');
$deny(fn()=>$registry->save($admin,array_replace($sandbox,['provider_type'=>'unsupported'])),422,'invalid provider data is rejected');
$id=$registry->save($admin,$sandbox);
$cipher=$db->query("SELECT secret_cipher FROM club_payment_providers WHERE id='$id'")->fetchColumn();
$assert(!str_contains($cipher,'sk_test_') && !str_contains($cipher,'Example123'),'secret is encrypted at rest');
$listing=$registry->list($admin);
$assert(count($listing)===1 && !array_key_exists('secret_cipher',$listing[0]),'list never exposes secret ciphertext or plaintext');
$deny(fn()=>$registry->activate($staff,$id),403,'Level 4 cannot activate provider');
$deny(fn()=>$registry->activate($admin,$id),409,'unverified provider cannot activate');
$registry->verify($admin,$id);
$deny(fn()=>$registry->activate($admin,$id),409,'provider without webhook secret cannot activate');
$assert($registry->webhookCandidates()===[],'an incomplete provider cannot interrupt other webhook verification');
$registry->save($admin,array_replace($sandbox,['provider_id'=>$id,'webhook_secret'=>'whsec_Example123']));
$registry->verify($admin,$id);
$registry->activate($admin,$id);
$assert($registry->checkoutReady() && $registry->activeCredentials()['secret_key']==='sk_test_Example123',
    'verified sandbox provider powers gated membership checkout');
$deny(fn()=>$registry->save($admin,$sandbox+['provider_id'=>$id]),409,'active credentials cannot be edited');
$production=[
    'provider_type'=>'stripe','provider_name'=>'Stripe Production','environment'=>'production',
    'public_key'=>'pk_live_Example123','secret_key'=>'sk_live_Example123',
    'webhook_secret'=>'whsec_Production123',
];
$liveId=$registry->save($admin,$production);
$registry->verify($admin,$liveId);
$registry->activate($admin,$liveId);
$assert(!$registry->checkoutReady() && $registry->activeCredentials()['environment']==='production',
    'production provider is closed until server live gate is explicitly enabled');
$assert(count($registry->webhookCandidates())===2,'inactive signing secret remains for late webhooks');
$registry->save($admin,array_replace($sandbox,['provider_name'=>'Incomplete sandbox fixture']));
$assert(count($registry->webhookCandidates())===2,'an incomplete provider does not hide configured webhook secrets');
try {
    new StripeMembershipGateway('sk_test_wrong','production');
    $assert(false,'checkout gateway rejects an environment mismatch');
} catch (RuntimeException) {
    $assert(true,'checkout gateway rejects an environment mismatch');
}
$registry->deactivate($admin,$liveId);
$assert($registry->activeCredentials()===null,'Level 1 can deactivate provider without deleting credentials');
$failVerify=true;
$deny(fn()=>$registry->verify($admin,$id),409,'failed provider test closes new checkouts');
$assert(count($registry->webhookCandidates())===2,'verification failure retains signing keys for already-issued payment events');
@unlink($private.'/payment-settings.key');
@rmdir($private);
echo "$checks payment-provider checks passed. No live payment was made.\n";
