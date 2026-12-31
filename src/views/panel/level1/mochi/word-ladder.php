<?php
use App\Services\MochiPath;

$age=(int)date('Y')-(int)$p['birth_year'];
$eligible=$age>=3 && $age<=5;
$targets=MochiPath::curriculum()['N'];
$words=$learning->ladder($id);
$count=$words['counts'][0];
$countText=$count===1?$t('1 palabra comprobada','1 word checked'):$count.' '.$t('palabras comprobadas','words checked');
$colors=['#7CC4F2','#FF8F6B','#C9BDEB','#F6C94A'];
$labels=[$t('Reconoce','Knows'),$t('Dice','Says'),$t('Lee','Reads'),$t('Escribe','Writes')];
$next=[$t('decirla','say it'),$t('leerla','read it'),$t('escribirla','write it')];
$empty=$t('Cada palabra nueva es un paso más.','Every new word is one more step.');
$headingText=$t('La escalera de ','The ladder of ').$name;
$wordList=$path('progress',$id,'palabras');
$ladderPage=$path('progress',$id,'escalera');
if ($detail==='vabien') {
    if (!$eligible) { http_response_code(404);exit; }
    $years=min(5,max(3,(int)($_GET['age']??$age)));
    $checks=$learning->checks($id);
    $heading($t('¿Va bien?','Is everything on track?'),$t('Marca lo que ya ves en casa. Son señales que la mayoría de los niños muestra a los ','Check what you already see at home. These are things most children do by age ').$years.$t(' años.','.'));
    ?>
    <div class="car">
        <nav class="op">
            <?php foreach ([3,4,5] as $year): ?>
                <a class="btn <?= $year===$years?'':'b' ?>" href="<?= $path('progress',$id,'vabien',['age'=>$year]) ?>"><?= $year.' '.$t('años','years') ?></a>
            <?php endforeach ?>
        </nav>
        <?php foreach (MochiPath::milestones()[$years][$lang] as $i=>$text):
            $item=$years.'-'.$i;
            $marked=in_array($item,$checks,true); ?>
            <form data-save data-refresh method="post" action="<?= $panelForm ?>">
                <?= $fieldsFor('space-path',$id) ?>
                <input type="hidden" name="operation" value="check">
                <input type="hidden" name="item" value="<?= $item ?>">
                <input type="hidden" name="checked" value="<?= $marked?'0':'1' ?>">
                <button class="li" role="checkbox" aria-checked="<?= $marked?'true':'false' ?>">
                    <span class="ic"><?= $marked?'✓':'' ?></span><strong><?= $esc($text) ?></strong>
                </button>
            </form>
        <?php endforeach ?>
    </div>
    <div class="car">
        <h2><?= $t('¿Te queda alguna sin marcar?','Any left unchecked?') ?></h2>
        <p><?= $t('Cada niño tiene su ritmo, y vale la pena preguntar pronto. Habla con su pediatra, enséñale esta lista y pregúntale por una evaluación del desarrollo. Haz lo mismo si dejó de hacer algo que ya hacía o si algo te preocupa.','Every child has their own pace, and it’s worth asking early. Talk to their doctor, show them this list and ask about a developmental screening. Do the same if they stopped doing something they used to do, or if something worries you.') ?></p>
    </div>
    <p><?= $t('Basado en las señales del desarrollo de los CDC. No es un diagnóstico. Si habla dos idiomas, cuenta lo que hace en cualquiera de los dos.','Based on the CDC’s developmental milestones. This is not a diagnosis. If they speak two languages, count what they do in either one.') ?></p>
    <?php return;
}
if ($detail==='palabras') {
    $heading($t('Palabra por palabra','Word by word'),$t('Cuatro colores: la reconoce, la dice, la lee y la escribe.','Four colors: knows it, says it, reads it, writes it.'));
    ?>
    <div class="car">
        <?php if (!$words['entries']): ?><p><?= $empty ?></p><?php else: ?>
            <div class="word-legend"><?php foreach ($labels as $i=>$label): ?><span><i style="background:<?= $colors[$i] ?>"></i><?= $label ?></span><?php endforeach ?></div>
            <p><?= $countText ?></p>
            <?php foreach ($words['entries'] as $entry): $step=$entry['step']; ?>
                <div class="li">
                    <span class="tx"><strong lang="<?= $entry['lang'] ?>"><?= $esc($entry['word']) ?></strong>
                        <small><?= $entry['step']===4?$t('¡Ya es suya!','It’s all theirs!'):$t('Sigue: ','Next: ').($step?$next[$step-1]:$t('reconocerla','know it')) ?></small>
                    </span>
                    <span class="word-legend" aria-label="<?= implode(', ',array_slice($labels,0,$step)) ?>">
                        <?php foreach ($labels as $i=>$label): ?><i title="<?= $label ?>" style="background:<?= $i<$step?$colors[$i]:'#E9E4D8' ?>"></i><?php endforeach ?>
                    </span>
                </div>
            <?php endforeach ?>
        <?php endif ?>
    </div>
    <?php return;
}
$level=$journey['level'];
$start=$targets[$level-2]['w']??0;
$end=$targets[$level-1]['w'];
$step=max(0,min(5,(int)floor(6*($count-$start)/($end-$start))));
if ($detail==='escalera') $heading($headingText,$empty);
?>
<div class="car">
    <?php if (!$detail): ?><h2><?= $headingText ?></h2><?php endif ?>
    <div class="ladder-steps" aria-hidden="true">
        <?php foreach (range(0,5) as $i): ?>
            <i class="<?= $i<=$step && $count?'filled':'' ?>" style="height:<?= 28+$i*19 ?>px">
                <?php if ($i===$step): ?><img src="<?= $url('mochi/art/'.$p['avatar'].'.webp') ?>" alt=""><?php endif ?>
            </i>
        <?php endforeach ?>
    </div>
    <?php if (!$count): ?>
        <p><?= $empty ?></p>
    <?php elseif ($detail): ?>
        <div class="word-steps">
            <?php foreach ($labels as $i=>$label): ?>
                <div style="border-color:<?= $colors[$i] ?>"><b><?= $words['counts'][$i] ?></b><?= $label ?></div>
            <?php endforeach ?>
        </div>
        <p><?= $t('Son las palabras que Mochi ha podido comprobar. Tu hijo sabe muchas más.','These are the words Mochi has been able to check. Your child knows many more.') ?></p>
    <?php else: ?>
        <h3><?= $countText ?></h3>
    <?php endif ?>
    <?php if (!$detail) $row($ladderPage,$t('Habla, lectura y escritura','Speaking, reading and writing'),$t('En qué paso va y qué sigue','Which step they’re on and what’s next'),'ava') ?>
    <?php $row($wordList,$t('Palabra por palabra','Word by word'),$t('Cuáles reconoce, dice, lee y escribe','Which they know, say, read and write'),'hab') ?>
    <?php if ($eligible) $row($path('progress',$id,'vabien'),$t('¿Va bien?','Is everything on track?'),$t('Señales por edad y cuándo consultar','Signs by age and when to ask'),'ava') ?>
</div>
<?php if ($detail==='escalera' && $words['first'] && $words['dates']):
    $begin=new DateTimeImmutable($words['first']);
    $today=new DateTimeImmutable($metrics['day']);
    $monthly=$begin->modify('+1 month')<=$today;
    $cursor=$monthly?$begin->modify('first day of this month'):$begin;
    $values=[];
    while ($cursor<=$today) {
        $nextDate=$cursor->modify($monthly?'+1 month':'+7 days');
        $limit=$nextDate->format('Y-m-d');
        $values[$cursor->format($monthly?'m/Y':'d/m')]=count(array_filter($words['dates'],static fn($date)=>$date<$limit));
        $cursor=$nextDate;
    }
    ?>
    <div class="car">
        <h2><?= $t('Cómo ha crecido','How they’ve grown') ?></h2>
        <div class="word-history">
            <?php foreach ($values as $date=>$amount): ?>
                <div><b><?= $amount ?></b><i style="height:<?= 8+90*$amount/max(1,$count) ?>px"></i><?= $date ?></div>
            <?php endforeach ?>
        </div>
    </div>
<?php endif ?>
