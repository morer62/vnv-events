<?php
declare(strict_types=1);

require dirname(__DIR__).'/src/bootstrap.php';
$db=new PDO('sqlite::memory:',options:[PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec(file_get_contents(dirname(__DIR__).'/database/schema.sql'));
$club=new Club($db,static function():void { throw new RuntimeException('No emails expected'); });
$requests=$club->websiteRequests();
$now=1_800_000_000;
$admin=['id'=>Club::issueId(),'role'=>'admin','status'=>'active'];
$put=static function(string $email,string $county,array $values,int $age,string $status='new') use($db,$now):void {
    $q=$db->prepare('INSERT INTO club_website_requests (id,name,email,phone,city,county,interests,status,received_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?)');
    $at=$now-$age*86400;
    $q->execute([Club::issueId(),'Synthetic name',$email,'5555550123','Testing',$county,json_encode($values,JSON_THROW_ON_ERROR),$status,$at,$at]);
};
$assert=static function(bool $ok,string $why):void {
    if (!$ok) throw new RuntimeException($why);
    echo "PASS $why\n";
};
$put('fixture-a@example.test','Broward',['with-the-kids'],20);
$put('Fixture-A@example.test','Miami-Dade',['move-together','move-together','fresh-air','unknown'],5,'reviewed');
$put('fixture-b@example.test','Broward',['move-together'],2);
$put('fixture-c@example.test','Broward',[],1);
$put('fixture-d@example.test','Broward',['night-out'],0,'archived');
$put('fixture-e@example.test','Palm Beach',['waterfront-brunch'],55);
$put('fixture-f@example.test','',['with-the-kids'],4);
$put('fixture-g@example.test','Miami-Dade',['type'=>'unknown-format','categories'=>['beauty']],7);
$put('fixture-a@example.test','Broward',['type'=>'partner_proposal_v1','organization'=>'QA Studio','categories'=>['wellness','food']],1);
$put('fixture-h@example.test','Broward',['type'=>'partner_proposal_v1','organization'=>'QA Catering','categories'=>['food']],3);
$audit=$requests->interestInsights($admin,'30','',$now);
$mom=$audit['groups']['member'];
$vendor=$audit['groups']['sponsor'];
$assert($mom['responses']===4 && $mom['answered']===3 && $mom['selections']===4,'Latest normalized email, multi-select de-duplication, empty and archived rows');
$assert($mom['counts']['move-together']===2 && $mom['counts']['night-out']===0 && array_key_first($mom['counts'])==='move-together','Member ranking uses distinct respondents');
$assert($vendor['responses']===2 && $vendor['counts']['food']===2 && $vendor['selections']===3,'Partner proposals are counted separately even if an email occurs in both forms');
$assert(!str_contains(json_encode($audit,JSON_THROW_ON_ERROR),'@example.test'),'Report does not expose contact data');
$broward=$requests->interestInsights($admin,'30','Broward',$now);
$assert($broward['groups']['member']['responses']===2 && $broward['groups']['member']['counts']['with-the-kids']===0,'County is filtered after deduplication; old requests do not resurface');
$assert($audit['areas']['Miami-Dade']['member']===1 && $audit['areas']['unassigned']['member']===1,'County breakdown retains unassigned submissions');
$assert($requests->interestInsights($admin,'90','Palm Beach',$now)['groups']['member']['counts']['waterfront-brunch']===1,'Period scopes older valid submissions');
foreach (['staff','member'] as $role) {
    try { $requests->interestInsights(array_replace($admin,['role'=>$role]),'30','',$now); throw new RuntimeException('Non-admin authorized'); }
    catch (ClubError $e) { $assert($e->status===403,'Report denies '.$role); }
}
