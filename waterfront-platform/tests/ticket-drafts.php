<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/bootstrap.php';
$db=new PDO('sqlite::memory:',options:[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$db->exec('PRAGMA foreign_keys=ON');
$db->exec(file_get_contents(dirname(__DIR__).'/database/schema.sql'));
$mail=[];
$club=new Club($db,static function ($email,$purpose,$token) use (&$mail): void {$mail[$email][$purpose]=$token;});
$info=['email'=>'admin@example.test','name'=>'Admin','password'=>'Strong-QA-phrase-84','adult_terms'=>true,'county'=>'Broward'];
$club->signup($info); $club->confirm(['token'=>$mail[$info['email']]['verify']],true);
$db->exec("UPDATE club_users SET role='admin',status='active'");
$admin=$club->user($club->login($info)['token']);
$start=(new DateTimeImmutable('+30 days',new DateTimeZone('America/New_York')))->setTime(10,0);
$club->newExperience($admin,['title'=>'QA tier event','description'=>'Disposable test','category'=>'family','location'=>'Test venue','capacity'=>30,
    'starts'=>$start->format('Y-m-d\TH:i'),'ends'=>$start->modify('+3 hours')->format('Y-m-d\TH:i'),'deadline'=>$start->modify('-1 day')->format('Y-m-d\TH:i')]);
$event=$db->query('SELECT id FROM club_experiences')->fetchColumn();
foreach ([['General','35.50'],['Sponsor Gold','125.00'],['Custom Tier','0']] as [$name,$price]) $club->saveTicketConfiguration($admin,$event,'type',['name'=>$name,'description'=>'Test','price'=>$price]);
$club->saveTicketConfiguration($admin,$event,'stage',['name'=>'Early access','starts'=>$start->modify('-10 days')->format('Y-m-d\TH:i'),'ends'=>$start->modify('-2 days')->format('Y-m-d\TH:i'),'discount'=>'10']);
$config=$club->ticketConfiguration($admin,$event);
if (count($config['types'])!==3 || count($config['stages'])!==1) throw new RuntimeException('Custom configuration missing.');
$club->saveTicketConfiguration($admin,$event,'inventory',['ticket_type'=>array_column($config['types'],'id','name')['General'],'stage'=>$config['stages'][0]['id'],'quantity'=>'12']);
if ((int)$club->ticketConfiguration($admin,$event)['inventory'][0]['quantity']!==12) throw new RuntimeException('Inventory missing.');
try {$club->publishExperience($admin,$event,true); throw new RuntimeException('Ticket draft was published.');} catch (ClubError $e) {if ($e->status!==409) throw $e;}
try {$club->saveTicketConfiguration(['id'=>$admin['id'],'role'=>'member','status'=>'active'],$event,'type',['name'=>'Forbidden','price'=>'1']); throw new RuntimeException('Member configured tickets.');} catch (ClubError $e) {if ($e->status!==403) throw $e;}
$memberInfo=['email'=>'buyer@example.test','name'=>'Buyer','password'=>'Strong-QA-phrase-85','adult_terms'=>true,'county'=>'Broward'];
$club->signup($memberInfo);
$club->confirm(['token'=>$mail[$memberInfo['email']]['verify']],true);
$db->exec("UPDATE club_users SET status='active' WHERE role='member'");
$buyer=$club->user($club->login($memberInfo)['token']);
$club->saveTicketConfiguration($admin,$event,'type',['name'=>'Partner','price'=>'125.00','ticket_category'=>'sponsor']);
$types=array_column($club->ticketConfiguration($admin,$event)['types'],null,'name');
$allocation=['ticket_type'=>$types['Partner']['id'],'stage'=>$config['stages'][0]['id'],'quantity'=>'19'];
$club->saveTicketConfiguration($admin,$event,'inventory',$allocation);
try {$club->publishExperience($admin,$event,true,false,null,true); throw new RuntimeException('Exceeded event capacity.');}
catch (ClubError $e) {if ($e->status!==409) throw $e;}
$allocation['quantity']='18';
$club->saveTicketConfiguration($admin,$event,'inventory',$allocation);
$club->publishExperience($admin,$event,true,false,null,true);
$listing=$club->experiences(true,$buyer['id'])[0];
$options=$club->ticketSales()->options($buyer,$listing);
if (!$listing['club_event'] || $listing['method']!=='paid' || !in_array(11250,array_column($options['rows'],'amount_cents'),true)) {
    throw new RuntimeException('Missing discounted sponsor tier.');
}
foreach ([fn()=>$club->reserve($buyer,$event),fn()=>$club->cancel($buyer,$event),fn()=>$club->publishExperience($admin,$event,false)] as $change) {
    try {$change(); throw new RuntimeException('RSVP workflow changed a ticketed event.');}
    catch (ClubError $e) {if ($e->status!==409) throw $e;}
}
$club->sendEventMessage($buyer,$event,'','Can I bring a guest?');
$club->sendEventMessage($admin,$event,$buyer['id'],'One admission per ticket.');
if (count($club->eventConversation($buyer,$event,$admin['id'])['messages'])!==2) throw new RuntimeException('Missing private conversation.');
echo "PASS custom tiers, capacity, paid publication, access and private event messages\n";
