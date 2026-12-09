<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit(1);
$_ENV['WATERFRONT_ENV'] = 'local';
require dirname(__DIR__) . '/src/bootstrap.php';

$db = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$db->exec('PRAGMA foreign_keys=ON');
$db->exec(file_get_contents(dirname(__DIR__) . '/database/schema.sql'));
$links = [];
$club = new Club($db, static function ($email,$purpose,$token) use (&$links): void { $links[$email][$purpose]=$token; });
$checks = 0;
$assert = static function (bool $valid, string $label) use (&$checks): void {
    if (!$valid) throw new RuntimeException('FAIL: ' . $label);
    echo "PASS $label\n";
    $checks++;
};
$deny = static function (Closure $call, int $status, string $label) use ($assert): void {
    try { $call(); } catch (ClubError $error) { $assert($error->status===$status,$label); return; }
    $assert(false,$label);
};
$make = static function (string $name, string $role) use ($club,$db,&$links): array {
    $email=$name.'@example.test';
    $club->signup(['email'=>$email,'name'=>ucfirst($name),'password'=>'Long-qa-passphrase-28','adult_terms'=>true,'county'=>'Broward']);
    $club->confirm(['token'=>$links[$email]['verify']],true);
    $db->prepare("UPDATE club_users SET role=?,status='active' WHERE email=?")->execute([$role,$email]);
    return $club->user($club->login(['email'=>$email,'password'=>'Long-qa-passphrase-28'])['token']);
};
$owner = $make('owner','admin');
$manager = $make('manager','staff');
$payload = ['smtp_host'=>'smtp.example.test','smtp_port'=>'587','smtp_security'=>'tls',
    'smtp_user'=>'owner@example.test','smtp_password'=>'private-test-secret',
    'from_email'=>'club@example.test','from_name'=>'Waterfront Club'];
$sent = [];
$smtp = new SmtpSettings($db,$club,static function (array $config,string $to) use (&$sent): void {
    $sent[]=['host'=>$config['host'],'recipient'=>$to];
    if ($config['host']==='reject.example.test') throw new RuntimeException('Simulated provider rejection.');
});
$deny(fn()=>$smtp->current($manager),403,'Level 4 cannot view SMTP settings');
$deny(fn()=>$smtp->saveAndTest($manager,$payload),403,'Level 4 cannot change SMTP settings');
$deny(fn()=>$smtp->saveAndTest($owner,$payload),409,'private encryption key is required');
$_ENV['WATERFRONT_SMTP_SETTINGS_KEY_FILE']=sys_get_temp_dir().'/waterfront-smtp-key-'.bin2hex(random_bytes(8));
$deny(fn()=>$smtp->initializeKey($manager),403,'Level 4 cannot initialize SMTP storage');
$smtp->initializeKey($owner);
$assert(SmtpSettings::keyReady() && is_file($_ENV['WATERFRONT_SMTP_SETTINGS_KEY_FILE']),'Level 1 can initialize a private SMTP key without a terminal');
$smtp->initializeKey($owner);
$assert(SmtpSettings::keyReady(),'SMTP key initialization does not rotate an existing key');
$invalid=$payload; $invalid['smtp_port']='25';
$deny(fn()=>$smtp->saveAndTest($owner,$invalid),422,'insecure SMTP port is refused');
$smtp->saveAndTest($owner,$payload);
$row=$db->query('SELECT smtp_password_cipher,verified_at FROM club_smtp_settings WHERE id=1')->fetch();
$assert($row && !str_contains($row['smtp_password_cipher'],'private-test-secret'),'SMTP password is encrypted in the isolated database');
$assert((int)$row['verified_at']>0 && count($sent)===1 && $sent[0]['recipient']===$owner['email'],'test email is sent only to Level 1 before activation');
$public=$smtp->current($owner);
$assert($public['configured'] && !array_key_exists('password',$public) && !array_key_exists('smtp_password_cipher',$public),'dashboard never returns the SMTP secret');
$assert(SmtpSettings::transport($db)['password']==='private-test-secret','verified settings supply the transactional mailer');
$failed=$payload; $failed['smtp_host']='reject.example.test'; $failed['smtp_password']='replacement-secret';
$deny(fn()=>$smtp->saveAndTest($owner,$failed),409,'failed provider test keeps the previous settings');
$assert(SmtpSettings::transport($db)['host']==='smtp.example.test','failed replacement leaves active transport intact');
$reuse=$payload; $reuse['smtp_host']='new.example.test'; $reuse['smtp_password']='';
$deny(fn()=>$smtp->saveAndTest($owner,$reuse),429,'SMTP verification is rate limited');
$db->exec('DELETE FROM club_limits'); // Advance the disposable fixture to another rate-limit window.
$smtp->saveAndTest($owner,$reuse);
$assert(SmtpSettings::transport($db)['password']==='private-test-secret','blank edit keeps the existing SMTP password');
$_ENV['WATERFRONT_SMTP_SETTINGS_KEY']=base64_encode(random_bytes(32));
try { SmtpSettings::transport($db); $assert(false,'wrong encryption key fails closed'); }
catch (RuntimeException) { $assert(true,'wrong encryption key fails closed'); }
unlink($_ENV['WATERFRONT_SMTP_SETTINGS_KEY_FILE']);
echo "$checks SMTP settings checks passed. No real email was sent.\n";
