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

// The identifiers in the learning log are stable even when the visible labels change.
$expectedTargets=[
    1=>['apple','banana','water'], 2=>['red','yellow','blue'], 3=>['eat','drink','want'],
    4=>['i','you','please'], 5=>['big','small','more'], 6=>['banana','drink','please'],
    7=>['apple','water','more'],
];
$vocabulary=MochiLesson::unit()['items'];
foreach (['es','en'] as $language) {
    $es=$language==='es';
    $foreign=$es
        ? '/\b(apple|water|red|yellow|blue|eat|drink|want|I|you|please|big|small|more|the|with|find|snack|cup|pack|fruit|kitchen|complete|ask|color[s]? at|today|day|story|play|try|choose|together)\b/i'
        : '/\b(manzana|agua|rojo|roja|amarillo|amarilla|azul|comer|beber|quiero|yo|tú|por favor|grande|pequeño|más|merienda|cocina|vaso|mesa|busca|completa|encontraste|juntos|vamos)\b/iu';
    foreach (['M1'=>2,'M2'=>3,'M3'=>4] as $step=>$choiceCount) {
        foreach ($expectedTargets as $day=>$targets) {
            $state=MochiLesson::start($day);
            $intro=MochiLesson::view($state,$step,$language);
            $ctx="$language $step day $day";
            check($intro['day']===$day && $intro['title']===($es?'La merienda':'Snack time'),"$ctx: day and title");
            check($intro['dayTitle']!=='' && $intro['story']!=='' && !preg_match($foreign,$intro['dayTitle'].' '.$intro['story']),"$ctx: day and story language");
            check(array_column($intro['words'],'label')===array_map(fn($key)=>$vocabulary[$key][$language],$targets),"$ctx: intro labels");
            foreach ($targets as $target) {
                MochiLesson::input($state,$step,$language,'next');
                $challenge=MochiLesson::view($state,$step,$language);
                check($challenge['prompt']!=='' && !preg_match($foreign,$challenge['prompt']),"$ctx: prompt $target");
                check(count($challenge['choices'])===$choiceCount && !$challenge['canAdvance'],"$ctx: choices $target");
                $wrong=null;
                foreach ($challenge['choices'] as $choice) {
                    check($choice['label']===$vocabulary[$choice['key']][$language],"$ctx: label {$choice['key']}");
                    if ($choice['key']!==$target) $wrong=$choice['key'];
                }
                check(in_array($target,array_column($challenge['choices'],'key'),true),"$ctx: stable answer $target");
                $miss=MochiLesson::input($state,$step,$language,$wrong);
                check($miss['correct']===0 && $state['feedback']===($es?'Probemos juntos.':'Let’s try together.'),"$ctx: retry");
                MochiLesson::input($state,$step,$language,'repeat');
                MochiLesson::input($state,$step,$language,'hint');
                $hint=MochiLesson::view($state,$step,$language)['hint'];
                check($hint===$vocabulary[$target]['icon'].' '.$vocabulary[$target][$language],"$ctx: hint $target");
                $event=MochiLesson::input($state,$step,$language,$target);
                $solved=MochiLesson::view($state,$step,$language);
                check($event['requested']===$target && $event['correct']===1 && $solved['canAdvance'],"$ctx: success $target");
                check($solved['feedback']===($es?'¡Lo encontraste! ':'You found it! ').$vocabulary[$target][$language],"$ctx: feedback $target");
                if ($es && $target==='red') {
                    $state['feedback']='¡Lo encontraste! red';
                    check(MochiLesson::view($state,$step,$language)['feedback']==='¡Lo encontraste! rojo',"$ctx: older session");
                }
            }
            MochiLesson::input($state,$step,$language,'next');
            $done=MochiLesson::view($state,$step,$language);
            check($done['complete'] && $done['feedback']===($es?'Busquemos una merienda juntos.':'Let’s find a snack together.'),"$ctx: completion");
        }
    }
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
foreach (range(1,7) as $day) {
    solve('',4);
    check($service->state('')['lesson']['day']===$day,'English progression');
}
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
check(str_contains($report,'La merienda') && str_contains($report,'manzana') && !str_contains($report,'Demo B'),'Report isolation');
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
