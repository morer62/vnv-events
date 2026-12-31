<?php
use App\Services\MochiGameLevels;
$days=$metrics['days'];
$day=$_GET['day']??$metrics['day'];
if (!isset($days[$day])) { http_response_code(404);exit; }
$selected=$days[$day];
$activity=$space->activity($id,$day);
$modules=[
    'talk'=>[$t('Hora de hablar','Talk Time'),'hab'],
    'games'=>[$t('Aventuras','Adventures'),'ava'],
    'studio'=>[$t('Mi taller','My Studio'),'cre'],
    'music'=>[$t('Música','Music'),'hab'],
    'stories'=>[$t('Cuentacuentos','Story Time'),'dar'],
    'videos'=>['Videos','vid'],
];
$usage=$selected['usage'];
$usage['studio']=($usage['studio']??0)+($usage['draw']??0);
$weekday=static fn(string $d):int=>(int)date('N',strtotime($d))-1;
$week=$panelEnglish?['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday']:['lunes','martes','miércoles','jueves','viernes','sábado','domingo'];
$dayName=ucfirst($week[$weekday($day)]);
$max=max(1,max(array_column($days,'minutes')));
$labels=MochiGameLevels::NAMES;
$items=[];
foreach ($selected['talk']??[] as $word) $items['talk'][]=[$word,''];
foreach ($activity['rounds'] as $round) {
    $game=$round['game'];
    $items[$game==='dj'?'music':'games'][]=[$labels[$game][$lang]??$game,$round['rounds'].' '.$t('rondas','rounds').' · '.$round['stars'].' ★'];
}
foreach ($activity['workshop'] as $item) $items['studio'][]=[$item['activity'],$item['stars'].' ★'];
foreach ((new \App\Services\MochiPrograms($db))->books() as $book) {
    if (in_array($book['id'],$activity['content'],true)) $items['stories'][]=[$book['title'][$lang],''];
}
foreach ($catalog as $key=>$item) {
    if (!in_array($key,$activity['content'],true)) continue;
    $items['videos'][]=[is_array($item['title'])?$item['title'][$lang]:$item['title'],''];
}
if (in_array($detail,['escalera','palabras','vabien'],true)) { require __DIR__.'/word-ladder.php';return; }
if ($detail!==''):
    if (!isset($modules[$detail])) { http_response_code(404);exit; }
    $heading($modules[$detail][0],$dayName.' · '.round(($usage[$detail]??0)/60,1).' min');
?>
    <div class="car">
        <?php foreach ($items[$detail]??[] as [$title,$hint]): ?>
            <div class="li"><span class="tx"><strong><?= $esc($title) ?></strong><small><?= $esc($hint) ?></small></span></div>
        <?php endforeach ?>
        <?php if ($detail==='videos'): foreach (array_diff(array_keys($selected['words']),$selected['talk']??[]) as $word): ?><p><?= $esc($word) ?></p><?php endforeach; endif ?>
    </div>
<?php else: ?>
    <?php $heading($sections['progress'][0],$t('Toca un día para ver qué hizo.','Tap a day to see what they did.'),'ava') ?>
    <?php $pathCard();require __DIR__.'/word-ladder.php' ?>
    <div class="car"><div class="dias">
        <?php foreach ($days as $date=>$values): ?>
            <a href="<?= $path('progress',$id,'',['day'=>$date]) ?>" aria-current="<?= $date===$day?'date':'false' ?>" aria-label="<?= $week[$weekday($date)] ?>, <?= $values['minutes'] ?> min">
                <small><?= $values['minutes'] ?></small><i style="height:<?= 14+84*$values['minutes']/$max ?>px"></i><?= strtoupper($week[$weekday($date)][0]) ?>
            </a>
        <?php endforeach ?>
    </div></div>
    <div class="car">
        <h2><?= $dayName ?></h2>
        <div class="num">
            <div><b><?= $selected['minutes'] ?></b><small><?= $t('minutos','minutes') ?></small></div>
            <div><b><?= count($selected['words']) ?></b><small><?= $t('palabras','words') ?></small></div>
            <div><b><?= $selected['stars'] ?></b><small><?= $t('estrellas','stars') ?></small></div>
        </div>
        <?php foreach ($modules as $key=>[$label,$symbol]):
            $seconds=(int)($usage[$key]??0);
            if (!$seconds && empty($items[$key])) continue;
            $hint=implode(' · ',array_column($items[$key]??[],0));
            $row($path('progress',$id,$key,['day'=>$day]),$label.' · '.round($seconds/60,1).' min',$esc($hint),$symbol);
        endforeach ?>
        <div class="pals"><?php foreach (array_keys($selected['words']) as $word): ?><span><?= $esc($word) ?></span><?php endforeach ?></div>
    </div>
    <div class="car">
        <h2><?= $t('Para hacer en casa','To do at home') ?></h2>
        <p lang="<?= $p['language'] ?>"><?= $esc($metrics['phrase']) ?></p>
        <?php foreach (array_keys($metrics['today']['words']) as $word): ?>
            <?php $startForm('review') ?>
                <input type="hidden" name="word" value="<?= $esc($word) ?>">
                <strong><?= $esc($word) ?></strong>
                <?php $choice('result',[$t('Todavía no','Not yet'),$t('Con ayuda','With help'),$t('La dijo solo','Said it alone')],$metrics['words'][$word]['review']??'') ?>
            </form>
        <?php endforeach ?>
    </div>
    <div class="car">
        <form method="post" action="<?= $panelForm ?>"><?= $fieldsFor('report',$id) ?>
            <label><?= $t('Desde','From') ?><input type="date" name="from" value="<?= array_key_first($days) ?>" required></label>
            <label><?= $t('Hasta','To') ?><input type="date" name="to" value="<?= $metrics['day'] ?>" required></label>
            <label><?= $t('Notas de la familia (opcional)','Family notes (optional)') ?><textarea name="notes" maxlength="2000"></textarea></label>
            <button class="btn b"><?= $t('Descargar reporte','Download report') ?></button>
        </form>
        <form method="post" action="<?= $panelForm ?>"><?= $fieldsFor('pdf',$id) ?><button class="btn b"><?= $t('Descargar PDF','Download PDF') ?></button></form>
    </div>
<?php endif ?>
