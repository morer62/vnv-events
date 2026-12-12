<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/bootstrap.php';
require dirname(__DIR__).'/src/actions.php';
$_ENV['WATERFRONT_MEMBERSHIP_WORKFLOW_ENABLED']='0';
$_ENV['WATERFRONT_ENV']='production';
$_ENV['WATERFRONT_COMMUNITY_ENABLED']='0';

$opts=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false];
$dsn=getenv('WATERFRONT_QA_MYSQL_DSN')?:'';
$sql=file_get_contents(dirname(__DIR__).'/database/schema.sql');
if($dsn!==''){
    if(!preg_match('/\Amysql:host=127\.0\.0\.1;port=[1-9][0-9]{3,4};dbname=waterfront_qa_[a-f0-9]{12}\z/',$dsn)) throw new RuntimeException('Use an isolated local test database.');
    $db=new PDO($dsn,'root','',$opts);
    if($db->query('SHOW TABLES')->fetchColumn()!==false) throw new RuntimeException('Test database is not empty.');
    $db->exec('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');
    foreach(explode(';',preg_replace('/^[ \t]*--[^\r\n]*\r?$/m','',$sql)) as $stmt)
        if(trim($stmt)) $db->exec($stmt.' ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
}else{
    $db=new PDO('sqlite::memory:',options:$opts);
    $db->exec('PRAGMA foreign_keys=ON');
    $db->exec($sql);
}
$mail=[]; $n=0;
$club=new Club($db,static function($email,$purpose,$token) use (&$mail){$mail[$email][$purpose]=$token;});
$assert=static function(bool $ok,string $label) use (&$n){if(!$ok) throw new RuntimeException('FAIL: '.$label); $n++; echo "PASS $label\n";};
$deny=static function(Closure $f,int $status,string $label) use ($assert){try{$f();}catch(ClubError $e){$assert($e->status===$status,$label);return;}$assert(false,$label);};
$make=static function(string $tag,string $role='member') use ($club,$db,&$mail):array {
    $p=['email'=>$tag.'@example.test','name'=>'QA '.$tag,'password'=>'strong QA fixture password 98','county'=>'Broward','adult_terms'=>true];
    $club->signup($p); $club->confirm(['token'=>$mail[$p['email']]['verify']],true);
    if ($role!=='member') $db->prepare("UPDATE club_users SET role=?,status='active' WHERE email=?")->execute([$role,$p['email']]);
    $token=$club->login($p)['token'];
    return [$club->user($token),$token,$p];
};
[$owner]=$make('owner','admin');
[$staff]=$make('staff','staff');
[$member,$mt,$info]=$make('member');
[$sponsor,$st,$sponsorInfo]=$make('sponsor');
$zone=new DateTimeZone('America/New_York');
$date=static fn(string $offset)=>(new DateTimeImmutable('now',$zone))->modify($offset)->format('Y-m-d');
$reason='Synthetic courtesy audit reason.';
$deny(fn()=>$club->grantCourtesyTerm($staff,$member['id'],'member',$date('+7 days'),$reason),403,'Level 4 cannot grant a membership');
$deny(fn()=>$club->grantCourtesyTerm($owner,$member['id'],'member',$date('-2 days'),$reason),409,'past valid-through date is rejected');
$deny(fn()=>$club->grantCourtesyTerm($owner,$member['id'],'member','2029-02-30',$reason),422,'invalid calendar date is rejected');
$deny(fn()=>$club->grantCourtesyTerm($owner,$member['id'],'member',$date('+3 years'),$reason),409,'an arbitrary multi-year term is rejected');
$club->setCapacity($owner,'Broward',1);
$club->grantCourtesyTerm($owner,$member['id'],'member',$date('+7 days'),$reason);
$club->grantCourtesyTerm($owner,$member['id'],'member',$date('+7 days'),$reason);
$first=$db->query("SELECT * FROM club_complimentary_terms WHERE program='member'")->fetch();
$assert($club->user($mt)['status']==='active' && $first['reason']===$reason && $first['recorded_by']===$owner['id']
    && (int)$db->query('SELECT COUNT(*) FROM club_complimentary_terms')->fetchColumn()===1,'Level 1 grants one auditable term while paid workflow is off');
$profile=clubHome($club,$club->user($mt));
$assert($profile['access_term']['state']==='active' && $profile['access_term']['complimentary']
    && !array_key_exists('reason',$profile['access_term']) && $profile['membership_offers']===[],'profile shows courtesy term without audit details or payment offer');
$club->grantCourtesyTerm($owner,$member['id'],'member',$date('+14 days'),$reason);
$extension=$db->query("SELECT * FROM club_complimentary_terms WHERE program='member' ORDER BY ends_at DESC")->fetch();
$assert((int)$extension['starts_at']===(int)$first['ends_at'],'renewal starts at the exact previous expiry');
$assert($club->memberAccess()->nextExpiry($member['id'],(int)$first['ends_at'])===(int)$extension['ends_at'],
    'web renewal summary can show the next term without replacing the current term');
$club->sponsors()->save($sponsor,['organization'=>'QA studio','description'=>'A synthetic test organization.']);
$club->sponsors()->review($owner,$sponsor['id'],true);
$deny(fn()=>$club->grantCourtesyTerm($owner,$sponsor['id'],'sponsor',$date('+7 days'),$reason),409,'sponsor courtesy respects county capacity');
$db->prepare('UPDATE club_complimentary_terms SET starts_at=?,ends_at=? WHERE user_id=? AND id=?')->execute([time()-7200,time()-3600,$member['id'],$first['id']]);
$assert($club->user($mt)['status']==='expired' && $club->capacities($owner)['active']['Broward']===0
    && $club->memberAccess()->term($member['id'])['state']==='scheduled','an elapsed term with a future gap does not confer current access');
$deny(fn()=>$club->community()->saveProfile($club->user($mt),'QA','Broward',false),403,'expired account cannot edit its private member profile');
$club->grantCourtesyTerm($owner,$sponsor['id'],'sponsor',$date('+7 days'),$reason);
$assert($club->user($st)['status']==='active' && $club->sponsors()->active($club->user($st)),'approved sponsor courtesy activates sponsor and club access separately from payment');
$club->sponsors()->save($club->user($st),['organization'=>'QA studio revised','description'=>'Revised sponsor content for review.']);
$assert(!$club->sponsors()->active($club->user($st)) && $club->memberAccess()->active($sponsor['id']),'sponsor revisions pause sponsor privileges without revoking club access');
$club->sponsors()->review($owner,$sponsor['id'],true);
$db->prepare('UPDATE club_complimentary_terms SET starts_at=?,ends_at=? WHERE user_id=?')->execute([time()-7200,time()-3600,$sponsor['id']]);
$assert($club->user($st)['status']==='expired' && !$club->sponsors()->active($club->user($st)),'expired sponsorship cannot remain visible or grant club access');
$club->setMember($owner,$sponsor['id'],'suspended');
$deny(fn()=>$club->grantCourtesyTerm($owner,$sponsor['id'],'sponsor',$date('+7 days'),$reason),409,'courtesy grant cannot override suspension');
$club->restoreSuspendedMember($owner,$sponsor['id']);
$assert(!$club->memberAccess()->active($sponsor['id']),'restoring an expired account does not renew its term');
$assert($club->user($st)===null,'suspension revoked the old session even after restoration');
$club->grantCourtesyTerm($owner,$sponsor['id'],'sponsor',$date('+7 days'),$reason);
$st=$club->login($sponsorInfo)['token'];
$eventStart=(new DateTimeImmutable('+30 days',$zone))->setTime(10,0);
$field=static fn(DateTimeImmutable $v)=>$v->format('Y-m-d\TH:i');
$club->newExperience($owner,['title'=>'QA courtesy brunch','description'=>'Disposable brunch fixture.','category'=>'family','location'=>'Test venue','capacity'=>1,
    'starts'=>$field($eventStart),'ends'=>$field($eventStart->modify('+3 hours')),'deadline'=>$field($eventStart->modify('-1 day'))]);
$event=$db->query('SELECT id FROM club_experiences')->fetchColumn();
$club->saveTicketConfiguration($owner,$event,'type',['name'=>'QA sponsor seat','description'=>'Test tier.','price'=>'50.00']);
$club->saveTicketConfiguration($owner,$event,'stage',['name'=>'QA stage','starts'=>$field($eventStart->modify('-7 days')),
    'ends'=>$field($eventStart->modify('-2 days')),'discount'=>'0']);
$config=$club->ticketConfiguration($owner,$event);
$type=$config['types'][0]['id']; $stage=$config['stages'][0]['id'];
$club->saveTicketConfiguration($owner,$event,'inventory',['ticket_type'=>$type,'stage'=>$stage,'quantity'=>'1']);
$club->publishExperience($owner,$event,true,true);
$club->grantComplimentaryTicket($owner,$sponsor['id'],$event,$type.':'.$stage);
$ticket=$club->myExperiences($club->user($st))[0];
$assert((int)$ticket['complimentary']===1 && $ticket['ticket_type']==='QA sponsor seat','manual courtesy ticket uses a real reservation and selected tier');
$club->cancel($club->user($st),$event);
$club->grantComplimentaryTicket($owner,$sponsor['id'],$event,$type.':'.$stage);
$assert($club->myExperiences($club->user($st))[0]['id']===$ticket['id'] && (int)$db->query('SELECT COUNT(*) FROM club_courtesy_tickets')->fetchColumn()===1,
    'cancellation releases inventory and reissue updates the original ticket');
foreach(['club_membership_offers','club_membership_verified_payments','club_membership_checkouts','club_membership_terms'] as $table)
    $assert((int)$db->query("SELECT COUNT(*) FROM $table")->fetchColumn()===0,"manual courtesy leaves $table empty");
$club->deleteAccount($club->user($mt),$info['password']);
$assert((int)$db->query("SELECT COUNT(*) FROM club_complimentary_terms WHERE program='member'")->fetchColumn()===0,'account deletion removes the complimentary member terms without a ledger conflict');
echo "$n courtesy access checks passed. No payment was made.\n";
