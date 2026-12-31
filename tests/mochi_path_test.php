<?php
declare(strict_types=1);

use App\Services\MochiPath;
use App\Services\MochiPathActivities;

foreach (['MochiPrograms','MochiTimeService','MochiPath','MochiPathActivities','MochiTalk'] as $class) {
    require dirname(__DIR__).'/src/Services/'.$class.'.php';
}
$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec('CREATE TABLE mochi_word_review(profile_id INTEGER,word TEXT,result INTEGER)');
$db->exec(file_get_contents(dirname(__DIR__).'/ops/mochi/path.sql'));
$path=new MochiPath($db);
$test=static function(bool $ok,string $message):void {
    if (!$ok) throw new RuntimeException($message);
};
$curriculum=MochiPath::curriculum();
$test(count($curriculum['N'])===10 && count($curriculum['A'])===7,'Ten levels, seven areas');
$test(array_column($curriculum['N'],'w')===[50,100,200,300,450,600,800,1000,1250,1500],'Word targets');
$profile=['profile_id'=>1,'birth_year'=>2022,'language'=>'es','display_name'=>'Luz'];
$day='2026-12-31';
$run=static function(array $profile,string $mode,int $wrong,string $day) use ($path,$db,$test): array {
    $state=$path->screen($profile,$day);
    $state=$path->child($profile,['revision'=>$state['revision'],'operation'=>'start','mode'=>$mode],$day);
    $seen=[];
    while (isset($state['question'])) {
        $stored=json_decode($db->query('SELECT run FROM mochi_path_state WHERE profile_id='.$profile['profile_id'])->fetchColumn(),true);
        $index=$stored['index'];
        $item=$stored['items'][$index];
        $q=MochiPathActivities::question($stored['level'],$item,$profile);
        $seen[$stored['level']][intdiv($item['goal'],2)]=true;
        $test(!isset($state['question']['answer']) && !isset($state['percent']),'No score or solution in the child view');
        $data=['operation'=>$index<$wrong?'skip':'answer','answer'=>$q['answer'],'revision'=>$state['revision']];
        $next=$path->child($profile,$data,$day);
        $test($next===$path->child($profile,$data,$day),'Idempotent retry and resume');
        $state=$next;
    }
    foreach ($seen as $areas) $test(count($areas)===7,'Each review covers all areas');
    return $state;
};
$first=$run($profile,'placement',3,$day);
$test($first['level']===1 && !$first['placement'],'Placement at the lower level');
$other=['profile_id'=>2,'language'=>'en','birth_year'=>2021,'display_name'=>'Sam'];
$test($run($other,'placement',0,$day)['level']===10,'Highest verified level');
$test($path->progress(1)['level']===1 && $path->progress(2)['level']===10,'Independent siblings');
$path->child($profile,['operation'=>'close','revision'=>$first['revision']],$day);
for ($i=0;$i<3;$i++) $path->mark(1,1,1,$day);
$test($path->progress(1)['scores'][1]===1/3,'Repeat on the same day counts once');
foreach (['2026-12-29','2026-12-30',$day] as $d) {
    $path->word(1,'es','agua',1,$d);
    $path->word(1,'en','water',1,$d);
}
$test($path->progress(1)['words']===1,'One bilingual concept');
$test($path->ladder(1)['counts']===[1,0,0,0],'Both languages count as one at the first step');
for ($i=0;$i<3;$i++) $path->word(1,'es','agua',2,$day);
$test($path->ladder(1)['counts']===[1,0,0,0],'No word promotion on repetitions in one day');
foreach (['2026-12-29','2026-12-30',$day] as $d) $path->word(1,'en','water',2,$d);
$test($path->ladder(1)['counts']===[1,1,0,0],'The most advanced step wins');
$test(count($path->ladder(1)['entries'])===2,'Each language keeps its own record');
for ($i=1;$i<50;$i++) $db->exec("INSERT INTO mochi_word_review VALUES(1,'word$i',2)");
foreach (range(1,12) as $goal) {
    foreach (['2026-12-29','2026-12-30',$day] as $d) $path->mark(1,1,$goal,$d);
}
$test($path->progress(1)['percent']<100,'13 goals never count as 100 percent');
foreach (['2026-12-29','2026-12-30',$day] as $d) $path->mark(1,1,13,$d);
$test($path->progress(1)['percent']===100,'All goals complete');
$review=$run($profile,'review',3,$day);
$test($review['level']===1 && $review['celebration']==='again' && !$review['review'] && count($review['practice'])===3,'Seven out of ten');
$path->child($profile,['operation'=>'close','revision'=>$review['revision']],$day);
$test($path->screen($profile,'2027-01-01')['review'],'Review opens the following day');
$review=$run($profile,'review',2,'2027-01-01');
$test($review['level']===2 && $review['celebration']==='up','Eight out of ten');
$test($path->progress(1,1)['percent']===100,'Completed goals persist');
$test($path->progress(2)['words']===0,'No cross-profile vocabulary');
foreach ([$profile,$other] as $p) {
    for ($level=1;$level<=10;$level++) {
        if ($level<=$path->progress((int)$p['profile_id'])['ready']) {
            $file=dirname(__DIR__).'/content/mochi/path-'.$level.'.json';
            $tasks=json_decode(file_get_contents($file),true,16,JSON_THROW_ON_ERROR);
            $test(count($tasks)===14,'Every goal has content');
            foreach ($tasks as $group) {
                $test(count($group)===12,'Twelve variants');
                $seen=[];
                foreach ($group as $entry) {
                    $test(count($entry)===2,'Both languages');
                    $v=$entry[(int)($p['language']==='en')];
                    $test($v['prompt']!=='' && $v['answer']!=='' && (!count($v['options']) || count(array_unique($v['options']))===3 && in_array($v['answer'],$v['options'],true)),'Unique correct answer');
                    $seen[json_encode([$v['prompt'],$v['reading'],$v['options'],$v['answer'],$v['art']??'',$v['sound']??'',$v['variant']??0,$v['context']??'',$v['staff']??0])]=true;
                }
                $test(count($seen)===12,'Distinct activities for level '.$level.' goal '.array_search($group,$tasks,true));
            }
        }
        for ($goal=0;$goal<14;$goal++) {
            for ($i=0;$i<12;$i++) {
                $q=MochiPathActivities::question($level,['goal'=>$goal,'variant'=>$i,'seed'=>$i+10],$p);
                $test($q['prompt']!=='' && ($q['kind']==='trace' || isset($q['options'][$q['answer']])), 'Valid activity and answer');
            }
        }
    }
}
$db->exec(file_get_contents(dirname(__DIR__).'/ops/mochi/family-talk.sql'));
$talk=new App\Services\MochiTalk($db);
foreach (['es'=>'pájaro','en'=>'bird'] as $lang=>$word) {
    $id=$lang==='es'?3:4;
    $db->exec("INSERT INTO mochi_path_state(profile_id,level,placement) VALUES($id,5,0)");
    $today=$talk->today($id,$lang,[])['day'];
    $db->prepare('UPDATE mochi_talk_days SET words=? WHERE profile_id=?')->execute([json_encode([$word]),$id]);
    $check=static fn()=> $talk->today($id,$lang,[])['words'][0];
    $test($check()['step']===1 && count(array_unique($check()['choices']))===3,'Three distinct drawings');
    foreach (['recognized','heard','read','written'] as $i=>$result) {
        $test($check()['step']===$i+1,'Word practice follows the ladder');
        foreach (['2026-11-01','2026-11-02','2026-11-03','2026-11-04'] as $j=>$d) {
            $db->prepare('INSERT OR IGNORE INTO mochi_talk_days VALUES(?,?,?,?)')->execute([$id,$d,$lang,json_encode([$word])]);
            $talk->practice($id,$lang,$d,$word,$j===0?'together':$result,3);
            $test(($path->ladder($id)['entries'][$lang.':'.$word]['step']??0)===$i+(int)($j===3),'Help does not raise a step');
        }
        $db->exec("DELETE FROM mochi_talk_practice WHERE profile_id=$id");
    }
}
$placed=$path->screen($other,$day);
$path->child($other,['operation'=>'close','revision'=>$placed['revision']],$day);
foreach (range(1,1500) as $i) $db->exec("INSERT INTO mochi_word_review VALUES(2,'fixture$i',2)");
foreach (range(1,13) as $goal) {
    foreach (['2026-12-29','2026-12-30',$day] as $d) $path->mark(2,10,$goal,$d);
}
$test($path->screen($other,$day)['review'],'Final review is available');
$completed=$run($other,'review',2,$day);
$test($completed['finished'] && $completed['celebration']==='finished','Diploma after level ten');
$test($path->progress(1)['level']===2,'Final review does not affect siblings');
echo "Mochi path checks passed.\n";
