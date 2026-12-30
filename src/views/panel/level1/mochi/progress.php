<?php
$metrics=(new \App\Services\MochiProgress((new \App\Repositories\Connection())->pdo()))->summary($ownerId,$id);
$en=$p['language']==='en';
$today=$metrics['today'];
$labels=$en?['Not yet','With help','Independently']:['Todavía no','Con ayuda','La dijo solo'];
?>
<div class="family-progress" data-color="<?= $esc($p['color']) ?>">
    <section class="today-summary">
        <img class="today-mochi" src="<?= $url('mochi/art/'.($today['minutes']?'cheer':'wave').'.webp') ?>" alt="" width="84" height="84">
        <div><h4><?= $en?'Today':'Hoy' ?></h4>
        <p><?php if (!$today['minutes'] && !$today['words']): ?>
            <?= $en?'Today Mochi rested.':'Hoy Mochi descansó.' ?>
        <?php else: ?>
            <?= $en?'Today':'Hoy' ?> <?= $esc($p['display_name']) ?> <?= $en?'spoke in':'habló en' ?> <?= $today['voice'] ?>
            <?= $en?'turns and practiced':'turnos y practicó' ?> <?= count($today['words']) ?> <?= $en?'words.':'palabras.' ?>
        <?php endif; ?></p></div>
        <?php if ($metrics['limited']): ?>
            <strong class="day-sun"><?= (int)ceil($metrics['remaining']/60) ?> min <small><?= $en?'left':'restantes' ?></small></strong>
        <?php else: ?>
            <strong class="day-sun"><small><?= $en?'No limits':'Sin límite' ?></small></strong>
        <?php endif; ?>
    </section>
    <?php require __DIR__.'/challenges.php'; ?>
    <section class="time-used">
        <h4><?= $en?'Their time today':'Su tiempo hoy' ?></h4>
        <div class="time-stats">
            <?php foreach (['videos'=>'Videos','games'=>$en?'Adventures':'Aventuras','studio'=>$en?'My Studio':'Mi taller','draw'=>$en?'Draw':'Dibujar'] as $key=>$label): ?>
                <span><?= $label ?><strong><?= round(($metrics['usage'][$key]??0)/60,1) ?> min</strong></span>
            <?php endforeach ?>
            <?php if ($metrics['limited']): ?>
            <span><?= $en?'Story Time':'Cuentacuentos' ?><strong><?= (int)($metrics['usage']['bedtime_used']??0) ?> / 1</strong></span>
            <span><?= $en?'Refills earned':'Recargas ganadas' ?><strong><?= (int)($metrics['usage']['refills']??0) ?> / <?= $metrics['plan']['refills'] ?></strong></span>
            <?php endif; ?>
        </div>
    </section>
    <?php $missions=$metrics['missions']; $lang=(int)$en; ?>
    <section class="reading-summary">
        <h4><?= $en?'Reading and counting':'Leyendo y contando' ?></h4>
        <?php if ($missions['favorite']): ?>
            <p><?= $en?'Favorite mission':'Misión favorita' ?> · <?= $esc($missions['favorite']['title'][$lang]) ?></p>
        <?php endif ?>
        <?php foreach (['reading'=>$en?'Reading':'Lectura','math'=>$en?'Math':'Matemática'] as $skill=>$title): ?>
            <p><strong><?= $title ?></strong>
                <?php foreach ([$en?'Independently':'Sin ayuda',$en?'With help':'Con ayuda'] as $help=>$label): ?>
                    · <?= $label ?>: <?= $esc($missions['skills'][$skill][$help]??'—') ?>
                <?php endforeach ?>
            </p>
        <?php endforeach ?>
    </section>
    <section class="home-practice">
        <h4><?= $en?'At home':'Para hacer en casa' ?></h4>
        <p><?= $esc($metrics['phrase']) ?></p>
        <?php if ($latest=$missions['latest']): ?>
            <p><?= $esc($latest['target']) ?> · <?= $esc($metrics['missions']['games'][$latest['game']]['home'][$lang]) ?></p>
        <?php endif ?>
    </section>
    <section>
        <h4><?= $en?'How did these words go?':'¿Cómo le fue con estas palabras?' ?></h4>
        <?php foreach ($today['words'] as $word=>$_): ?>
            <form class="word-review" method="post" action="<?= $panel ?>">
                <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
                <input type="hidden" name="profile_id" value="<?= $id ?>">
                <input type="hidden" name="action" value="review">
                <input type="hidden" name="word" value="<?= $esc($word) ?>">
                <strong><?= $esc($word) ?></strong>
                <?php foreach ($labels as $n=>$caption): ?>
                    <button class="button alt" name="result" value="<?= $n ?>" aria-pressed="<?= ($metrics['words'][$word]['review']??null)===$n?'true':'false' ?>"><?= $caption ?></button>
                <?php endforeach; ?>
            </form>
        <?php endforeach; ?>
    </section>
    <section class="words-summary">
        <h4><?= $en?'Their words':'Sus palabras' ?></h4>
        <div class="word-cloud">
            <?php foreach ($metrics['words'] as $word=>$status): ?>
                <span data-level="<?= $status['review']===null?($status['practiced']?1:0):1+$status['review'] ?>"><?= $esc($word) ?></span>
            <?php endforeach; ?>
        </div>
    </section>
    <section class="week-summary">
        <h4><?= $en?'This week':'Esta semana' ?></h4>
        <div class="week-bars">
            <?php foreach ($metrics['days'] as $date=>$day): ?>
                <div>
                    <span><?= $esc(substr($date,8)) ?></span>
                    <meter max="<?= max(1,$metrics['limit']/60,$day['minutes']) ?>" value="<?= $day['minutes'] ?>"></meter>
                    <span><?= $day['minutes'] ?> min</span>
                    <meter max="<?= max(5,$day['voice']) ?>" value="<?= $day['voice'] ?>"></meter>
                    <span><?= $day['voice'] ?> <?= $en?'turns':'turnos' ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <form method="post" action="<?= $panel ?>">
        <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
        <input type="hidden" name="profile_id" value="<?= $id ?>">
        <button class="button" name="action" value="pdf"><?= $en?'Download progress':'Descargar avance' ?> · PDF</button>
    </form>
</div>
