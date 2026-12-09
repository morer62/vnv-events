<?php
declare(strict_types=1);

// Disposable local-only visual QA. Never point this fixture at a live database.
$_ENV['WATERFRONT_MEMBERSHIP_WORKFLOW_ENABLED'] = '1';
require dirname(__DIR__) . '/src/bootstrap.php';
$path = $argv[1] ?? '';
if ($path === '' || is_file($path) || !str_ends_with($path,'.sqlite')) {
    fwrite(STDERR,"Pass a new .sqlite file path.\n");
    exit(1);
}
$db = new PDO('sqlite:' . $path, options: [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$db->exec('PRAGMA foreign_keys=ON');
$db->exec(file_get_contents(dirname(__DIR__) . '/database/schema.sql'));
$mail = [];
$club = new Club($db, static function ($email,$purpose,$token) use (&$mail): void { $mail[$email][$purpose] = $token; });
$create = static function (string $tag, string $role) use ($club,$db,&$mail): array {
    $email = $tag . '@example.test';
    $club->signup(['email'=>$email,'name'=>'Local ' . ucfirst($tag),'password'=>'QA-strong-phrase-88','adult_terms'=>true,'county'=>'Broward']);
    $club->confirm(['token'=>$mail[$email]['verify']],true);
    if ($role !== 'member') $db->prepare("UPDATE club_users SET role=?,status='active' WHERE email=?")->execute([$role,$email]);
    return $club->user($club->login(['email'=>$email,'password'=>'QA-strong-phrase-88'])['token']);
};
$owner = $create('owner','admin');
$member = $create('member','member');
$club->membership()->review($owner,$member['id'],'initial','offer_pending');
$requestId = $club->membership()->queue($owner)['applicants'][0]['request_id'];
$club->membershipOffers()->saveDraft($owner,$requestId,'One-year club membership','125.00',"Local visual QA agreement.\n\nThis is sample text for a disposable test account only.");
$club->membershipOffers()->issue($owner,$requestId);
echo "Local fixture ready: owner@example.test and member@example.test.\n";
