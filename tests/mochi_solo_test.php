<?php
declare(strict_types=1);

use App\Services\MochiLesson;
use App\Services\MochiPairingService;
use App\Services\MochiPlayEngine;
use App\Services\MochiParentService;
use App\Services\MochiSoloService;

foreach (['Utils/SiteContext','Services/MochiLesson','Services/MochiParentService','Services/MochiSoloService',
    'Services/MochiPairingService','Services/MochiPlayEngine'] as $file) {
    require dirname(__DIR__).'/src/'.$file.'.php';
}
$_ENV=['SITE_KEY'=>'mochi','SITE_BUSINESS_USER_ID'=>'99'];
$_SESSION=[];
$db=new PDO('sqlite::memory:');
$db->exec(file_get_contents(__DIR__.'/mochi_local_schema.sql'));
$parent=new MochiParentService($db);
$profiles=new MochiPairingService($db,str_repeat('test',10));
$service=new MochiSoloService();
(new ReflectionProperty($service,'db'))->setValue($service,$db);
$checkCount=0;
function check(bool $pass,string $label): void {
    global $checkCount;
    if (!$pass) throw new RuntimeException($label);
    $checkCount++;
}
function denied(callable $fn): void {
    try { $fn(); } catch (DomainException) { check(true,'Blocked');return; }
    throw new RuntimeException('Unexpected authorization');
}
function press(string $token,string $key,?int $revision=null): ?array {
    global $service;
    return $service->input($token,$key,$revision??$service->state($token)['revision'],bin2hex(random_bytes(18)));
}
function solve(string $token,int $count): void {
    global $service;
    $state=$service->state($token);
    if ($state['phase']!=='LESSON') $state=press($token,'lesson');
    check(count($state['lesson']['words'])===3,'Shared vocabulary');
    for ($n=1;$n<=3;$n++) {
        $state=press($token,'next');
        check(count($state['lesson']['choices'])===$count,'Correct choice count');
        $hint=press($token,'hint')['lesson']['hint'];
        $answer=array_values(array_filter($state['lesson']['choices'],fn($c)=>$hint===$c['icon'].' '.$c['label']))[0];
        $state=press($token,$answer['key']);
        check($state['lesson']['canAdvance'],'Matched picture');
    }
    check(press($token,'next')['phase']==='DONE','Completion');
}
check($service->state('')===null,'Empty demo');
$service->demo('M1','es');
solve('',2);
foreach (range(2,7) as $day) {
    solve('',2);
    check($service->state('')['lesson']['day']===$day,'Progression');
}
check(press('','reset')===null,'Reset demo');
$service->demo('M3','en');
solve('',4);
check((int)$db->query('SELECT count(*) FROM mochi_play_events')->fetchColumn()===0,'Demo has no history');
$_SESSION=[];
$a=$profiles->createProfile(99,'Demo A');
$b=$profiles->createProfile(99,'Demo B','en');
$parent->saveProfile(99,$b,['display_name'=>'Demo B','step'=>'M3','language'=>'en','session_minutes'=>15,
    'brightness'=>80,'motion'=>20,'volume'=>65,'hint_fade_after'=>5]);
denied(fn()=>$service->launch(100,$a));
denied(fn()=>$service->launch(99,123));
$t1=$service->launch(99,$a);
$context1=$_SESSION;
$_SESSION=[];
$t2=$service->launch(99,$b);
$context2=$_SESSION;
denied(fn()=>$service->state($t1));
denied(fn()=>$service->demo('M1','es'));
denied(fn()=>(new MochiPlayEngine($db))->state($t2,'screen'));
solve($t2,4);
check($parent->learning(99,$b)['assisted']===3,'Four choices with help');
$_SESSION=$context1;
denied(fn()=>$service->state($t2));
check($service->state($t1)['step']==='M1','Independent contexts');
press($t1,'lesson');
press($t1,'next');
$r=press($t1,'explore');
check(press($t1,'apple',$r['revision']-1)['revision']===$r['revision'],'Stale revision');
press($t1,'apple');
press($t1,'next');
press($t1,'repeat');
press($t1,'banana');
press($t1,'next');
press($t1,'hint');
press($t1,'water');
press($t1,'next');
$history=$parent->learning(99,$a);
check($history['attempts']===3 && $history['independent']===1 && $history['repeated']===1 && $history['assisted']===1,'Separate types');
check($history['explored']===1 && $history['day']===2,'Exploration and progression');
check($parent->learning(99,$b)['independent']===0,'No crossed profile data');
denied(fn()=>$parent->learning(100,$b));
$report=$parent->report(99,$a,time()-60,time()+60);
check(str_contains($report,'La merienda') && str_contains($report,'apple') && !str_contains($report,'Demo B'),'Report isolation');
$parent->control(99,1,'pause');
check(press($t1,'home')['status']==='PAUSED','Pause');
$parent->control(99,1,'resume');
check(press($t1,'home')['phase']==='HOME','Resume');
$parent->control(99,1,'end');
check(press($t1,'lesson')['status']==='ENDED','End');
$_SESSION=$context2;
$db->exec('UPDATE mochi_play_sessions SET expires_at=1 WHERE profile_id=2');
check($service->state($t2)['status']==='ENDED','Expiry');
echo "Mochi solo: $checkCount checks passed.\n";
