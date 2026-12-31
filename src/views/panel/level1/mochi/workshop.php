<?php
$wLang=$videoLanguage==='en'?1:0;
$wT=static fn($es,$en)=>$wLang?$en:$es;
$wReport=$workshop->report($id);
$numbers=['contar'=>['Contar','Count'],'trazar'=>['Escribir números','Write numbers'],'mas'=>['¿Dónde hay más?','Which has more?'],'junta'=>['Juntar','Put together'],'quita'=>['Quitar','Take away'],'diez'=>['Llegar a 10','Make 10']];
$activityLabels=['name'=>['Mi nombre','My name'],'paint'=>['Colorear','Color']];
foreach ($numbers as $key=>$names) $activityLabels[$key]=$names;
foreach ($wReport['projects'] as $project) $activityLabels[$project['k']]=$project['t'];
$translated=[];
foreach ($activityLabels as $names) {
    foreach ($names as $label) $translated[trim($label,'¿?')]=$names[$wLang];
}
$wProjects=array_column($wReport['projects'],null,'k');
$wFields='<input type="hidden" name="csrf" value="'.$esc($csrf).'"><input type="hidden" name="profile_id" value="'.$id.'">';
?>
<details id="workshop-<?= $id ?>">
    <summary><?= $wT('Lo que practicó esta semana','What they practiced this week') ?></summary>
    <p><?= round($wReport['seconds']/60,1) ?> min · <?= (int)$wReport['s'] ?> <?= $wT('estrellas del taller','workshop stars') ?></p>
    <?php foreach ($wReport['practice'] as $activity): ?>
        <p><?= $esc($translated[$activity['activity']]??$activity['activity']) ?> · <?= (int)$activity['stars'] ?> ★</p>
    <?php endforeach; ?>
    <h3><?= $wT('Números','Numbers') ?></h3>
    <?php foreach ($numbers as $key=>$title): ?>
        <?php
        $completed=(int)($wReport['e']->{'n'.$key}??0);
        $total=\App\Services\MochiWorkshop::NUMBER_LEVELS;
        ?>
        <p><?= $wT(...$title) ?> · <?= $completed >= $total
            ? $wT('Completado','Completed').' · '.$total.'/'.$total
            : $wT('Nivel','Level').' '.($completed+1).$wT(' de ',' of ').$total ?></p>
    <?php endforeach; ?>
    <?php if ($wReport['crew']): ?>
        <h3><?= $wT('Matemática en Pandilla Mochi',"Math in Mochi's Crew") ?></h3>
        <?php foreach ([
            'sum'=>['Sumas','Adding'], 'res'=>['Restas','Taking away'],
            'mul'=>['Dobles y triples','Doubles and triples'], 'div'=>['Mitades y repartos','Halves and sharing'],
        ] as $operation=>$title): ?>
            <?php if (isset($wReport['crew'][$operation])): ?>
                <?php $result=$wReport['crew'][$operation]; ?>
                <p><?= $wT(...$title) ?>: <?= $wT('escogió bien','chose well') ?> <?= (int)$result['hits'] ?>
                    <?= $wT('de','out of') ?> <?= (int)$result['attempts'] ?></p>
            <?php endif; ?>
        <?php endforeach; ?>
    <?php endif; ?>
    <h3><?= $wT('Ciencias en casa','Science at home') ?></h3>
    <form method="post" action="<?= $panelForm ?>">
        <?= $wFields ?>
        <label><input type="checkbox" name="reminders" value="1" <?= $wReport['settings']['reminders']?'checked':'' ?>> <?= $wT('Recordatorios por correo del semillero en los días 3, 5 y 7','Seed jar email reminders on days 3, 5 and 7') ?></label>
        <label><input type="checkbox" name="comments" value="1" <?= $wReport['settings']['comments']?'checked':'' ?> <?= $workshop->commentsAvailable()?'':'disabled' ?>> <?= $wT('Mochi puede comentar las fotos de los experimentos. La foto se envía sin el nombre de tu hijo.',"Mochi can comment on experiment photos. The photo is sent without your child's name.") ?></label>
        <?php if (!$workshop->commentsAvailable()): ?><p><?= $wT('Comentarios pendientes de la activación de retención cero.','Comments are pending zero data retention activation.') ?></p><?php endif; ?>
        <button class="button" name="action" value="workshop-settings"><?= $wT('Guardar','Save') ?></button>
    </form>
    <?php foreach ($wReport['runs'] as $key=>$run): ?>
        <h4><?= $esc($wProjects[$key]['t'][$wLang]) ?> · <?= count($run['steps']) ?>/<?= count($wProjects[$key]['p']) ?> · <?= $run['finished']?$wT('Terminado','Finished'):$wT('En curso','In progress') ?></h4>
        <div class="fields">
        <?php foreach ($wReport['photos'] as $photo): if ($photo['project']!==$key) continue; ?>
            <form method="post" action="<?= $panelForm ?>">
                <?= $wFields ?>
                <input type="hidden" name="photo_id" value="<?= (int)$photo['id'] ?>">
                <img width="160" loading="lazy" alt="<?= $esc($wProjects[$key]['t'][$wLang]) ?>" src="<?= $panel ?>?profile=<?= $id ?>&amp;science_photo=<?= (int)$photo['id'] ?>">
                <p><?= $wT('Vez','Try') ?> <?= (int)$photo['attempt'] ?> · <?= $wT('Día','Day') ?> <?= (int)$photo['day'] ?></p>
                <button class="button" name="action" value="delete-science-photo"><?= $wT('Borrar foto','Delete photo') ?></button>
            </form>
        <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
</details>
