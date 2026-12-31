<?php
use App\Services\MochiPath;

$levels=MochiPath::curriculum();
$current=$journey['level'];
$selected=min(10,max(1,(int)($_GET['level']??$current)));
$level=$levels['N'][$selected-1];
$atLevel=$selected===$current;
$stats=$atLevel?$journey:$learning->progress($id,$selected);
$heading($t('Su camino en Mochi','Their path in Mochi'),$t('Diez niveles, a su ritmo. Toca uno para ver qué se aprende.','Ten levels, at their own pace. Tap one to see what it teaches.'),'ava');
?>
<div class="car">
    <nav class="path-route">
        <?php foreach ($levels['N'] as $i=>$world): $n=$i+1; ?>
            <a href="<?= $path('path',$id,'',['level'=>$n]) ?>" aria-current="<?= $n===$selected?'page':'false' ?>"
                class="<?= $n<$current?'past':($n===$current?'now':'') ?>"
                aria-label="<?= $t('Nivel','Level').' '.$n.' · '.$esc($world['m'][$lang]) ?>"><?= $n<$current?'✓':$n ?></a>
        <?php endforeach ?>
    </nav>
</div>
<div class="car">
    <h2><?= $t('Nivel','Level').' '.$selected.' · '.$esc($level['m'][$lang]) ?></h2>
    <?php if ($atLevel): ?>
        <div class="path-meter"><i><u style="width:<?= $stats['percent'] ?>%"></u></i><b><?= $stats['percent'] ?>%</b></div>
        <?php if (!$journey['placed']): ?><p><?= $t('Mochi buscará su nivel en su espacio.','Mochi will find their level in their space.') ?></p><?php endif ?>
    <?php elseif ($selected<$current): ?>
        <p><?= $t('Nivel completado','Level completed') ?></p>
    <?php else: ?><p><?= $t('Todavía por delante','Still ahead') ?></p><?php endif ?>
    <?php if ($selected>$journey['ready']): ?><p class="path-soon"><?= $t('Muy pronto','Coming soon') ?></p><?php endif ?>
    <?php foreach ($levels['A'] as $area=>$title):
        $fractions=array_slice($stats['scores'],$area*2,2); ?>
        <div class="path-area">
            <h3><i style="background:<?= $title[2] ?>"></i><?= $title[$lang] ?><?php if ($atLevel): ?><b><?= MochiPath::percent($fractions) ?>%</b><?php endif ?></h3>
            <?php foreach ($level['g'][$area] as $offset=>$goal):
                $index=$area*2+$offset;
                $done=$fractions[$offset]>=1;
                $practicing=$atLevel && in_array($index,$journey['missed'],true); ?>
                <div class="path-goal">
                    <i class="<?= $done?'done':'' ?>"><?= $done?'✓':'' ?></i>
                    <span><?= $goal[$lang] ?>
                        <?php if ($atLevel && $index===0): ?><small><?= $stats['words'].' / '.$level['w'] ?></small><?php endif ?>
                        <?php if ($practicing): ?><small><?= $t('En práctica','Practicing') ?></small><?php endif ?>
                    </span>
                    <?php if ($atLevel && !$done && $index>0): ?>
                        <form data-save data-refresh method="post" action="<?= $panelForm ?>">
                            <?= $fieldsFor('space-path',$id) ?>
                            <input type="hidden" name="operation" value="mark">
                            <input type="hidden" name="goal" value="<?= $index ?>">
                            <input type="hidden" name="level" value="<?= $selected ?>">
                            <button class="btn b" aria-label="<?= $t('Lo logró hoy','Did it today').' · '.$goal[$lang] ?>"><?= $t('Lo logró hoy','Did it today') ?></button>
                        </form>
                    <?php endif ?>
                </div>
            <?php endforeach ?>
        </div>
    <?php endforeach ?>
</div>
<?php if ($atLevel && !$journey['finished']): ?>
    <div class="car">
        <h2><?= $t('Al llegar al 100 %','When they reach 100%') ?></h2>
        <p><?= $selected<10?$t('Hace un repaso corto de todo el nivel. Si le sale bien, pasa al siguiente. Si algo le falta, Mochi lo practica con él y lo repasa otro día.','They do a short review of the whole level. If it goes well, they move up. If something needs work, Mochi practices it with them and reviews it another day.'):$t('Hace su repaso final y recibe su diploma de Mochi.','They do their final review and get their Mochi diploma.') ?></p>
        <button class="li" data-confirm="place"><span class="tx"><strong><?= $t('¿Le queda muy fácil o muy difícil?','Is it too easy or too hard?') ?></strong><small><?= $t('Buscar de nuevo su nivel','Find their level again') ?></small></span><?= $iconHtml('next') ?></button>
        <dialog id="place">
            <h2><?= $t('¿Buscamos otra vez su nivel?','Find their level again?') ?></h2>
            <p><?= $t('Son unos minutos de actividades en su espacio. Lo que ya aprendió se queda guardado.','It takes a few minutes of activities in their space. Everything they’ve learned stays saved.') ?></p>
            <form method="post" action="<?= $panelForm ?>" data-save data-refresh>
                <?= $fieldsFor('space-path',$id) ?>
                <input type="hidden" name="operation" value="place">
                <button class="btn"><?= $t('Sí, buscarlo','Yes, find it') ?></button>
                <button type="button" class="btn b" data-cancel><?= $t('Volver','Back') ?></button>
            </form>
        </dialog>
    </div>
<?php elseif ($journey['finished']): ?>
    <form method="post" action="<?= $panelForm ?>">
        <?= $fieldsFor('diploma',$id) ?>
        <button class="btn"><?= $t('Descargar diploma','Download diploma') ?> · PDF</button>
    </form>
<?php endif ?>
