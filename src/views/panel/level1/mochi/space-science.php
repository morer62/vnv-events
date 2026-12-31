<?php
$runs=(array)$science['runs'];
$projects=array_column($science['projects'],null,'k');
if ($detail===''):
    $heading($sections['science'][0],$t('Ustedes hacen el proyecto en la mesa. Aquí guardas las fotos y ','Do the project together at the table. Save photos here and ').$name.$t(' las ve en su taller.',' sees them in My Studio.'),'cie','#BFE2F5');
    if ($runs): ?>
        <div class="car">
            <h2><?= $t('Los de ','Projects with ').$name ?></h2>
            <?php foreach (array_reverse($runs,true) as $key=>$run):
                $project=$projects[$key]??null;
                if (!$project) continue;
                $status=$run['finished']?$t('Terminado','Finished'):$t('En marcha','In progress').' · '.count($run['steps']).' '.$t('de','of').' '.count($project['p']).' '.$t('pasos','steps');
                $row($path('science',$id,$key),$esc($project['t'][$lang]),$status,'project-'.$key);
            endforeach ?>
        </div>
    <?php endif ?>
    <div class="car">
        <h2><?= $runs?$t('Empezar otro','Start another'):$t('Escoge el primero','Pick the first one') ?></h2>
        <?php foreach ($projects as $key=>$project):
            if (!isset($runs[$key])) $row($path('science',$id,$key),$esc($project['t'][$lang]),$esc($project['r'][$lang]),'project-'.$key);
        endforeach ?>
    </div>
<?php else:
    $project=$projects[$detail]??null;
    if (!$project) { http_response_code(404);exit; }
    $run=$runs[$detail]??null;
    $heading($esc($project['t'][$lang]),$esc($project['r'][$lang]),'project-'.$detail,$esc($project['f']));
    $form=static function(string $operation,bool $refresh=false) use ($fieldsFor,$panelForm,$id,$detail,$esc):void {
        echo '<form method="post" action="'.$panelForm.'" data-save '.($refresh?'data-refresh':'').'>'.$fieldsFor('space-science',$id);
        echo '<input type="hidden" name="operation" value="'.$operation.'"><input type="hidden" name="project" value="'.$esc($detail).'">';
    };
?>
    <div class="car">
        <h2><?= $t('Qué necesitan','What you need') ?></h2>
        <ul><?php foreach ($project['n'][$lang] as $item): ?><li><?= $esc($item) ?></li><?php endforeach ?></ul>
        <p class="science-tip"><?= $esc($project['a'][$lang]) ?></p>
    </div>
    <?php if (!$run): ?>
        <?php $form('start',true) ?>
            <button disabled data-ready class="btn"><?= $t('Empezar con ','Start with ').$name ?></button>
        </form>
    <?php else:
        $photos=[];
        $previous=[];
        foreach ($science['photos'] as $photo) {
            if ($photo['project']!==$detail) continue;
            if ($photo['attempt']===$run['attempt']) $photos[$photo['day']]=$photo;
            else $previous[]=$photo;
        }
        $photoLink=static fn($photo)=>$url('panel/mochi?profile='.$id.'&science_photo='.$photo['id']);
    ?>
        <div class="car">
            <h2><?= $t('Pasos','Steps') ?></h2>
            <?php $form('steps') ?>
            <?php foreach ($project['p'] as $index=>$step): ?>
                <label class="li">
                    <input type="checkbox" disabled data-ready name="steps[]" value="<?= $index ?>" <?= in_array($index,$run['steps'],true)?'checked':'' ?>>
                    <span class="ic"><?= $index+1 ?></span>
                    <span class="tx"><strong><?= $esc($step[$lang+1]) ?></strong><small><?= $step[0]?$t('Con un adulto','With a grown-up'):$t('Le toca a ','For ').$name ?></small></span>
                </label>
            <?php endforeach ?>
            </form>
        </div>
        <div class="car">
            <h2><?= $t('Fotos','Photos') ?></h2>
            <div class="fot">
            <?php foreach ($project['d'] as $day):
                $photo=$photos[$day]??null;
                $label=count($project['d'])>1?$t('Día ','Day ').$day:$t('Resultado','Result');
            ?>
                <div>
                    <?php if ($photo): ?>
                        <a href="<?= $photoLink($photo) ?>"><img alt="<?= $label ?>" src="<?= $photoLink($photo) ?>"></a>
                        <?php if ($photo['comment']): ?><p><?= $esc($photo['comment']) ?></p><?php endif ?>
                        <form method="post" data-save data-refresh action="<?= $panelForm ?>">
                            <?= $fieldsFor('delete-science-photo',$id) ?>
                            <input type="hidden" name="photo_id" value="<?= $photo['id'] ?>">
                            <button disabled data-ready class="btn b"><?= $t('Borrar','Delete') ?></button>
                        </form>
                    <?php else:
                        $form('photo',true);
                    ?>
                        <input type="hidden" name="day" value="<?= $day ?>">
                        <label>+ <?= $label ?><input type="file" disabled data-ready name="picture" accept="image/jpeg,image/png,image/webp" required></label>
                    </form>
                    <?php endif ?>
                </div>
            <?php endforeach ?>
            </div>
            <?php if ($previous): ?>
                <h3><?= $t('Fotos anteriores','Earlier photos') ?></h3>
                <div class="gal"><?php foreach ($previous as $photo): ?>
                    <a href="<?= $photoLink($photo) ?>"><img alt="" src="<?= $photoLink($photo) ?>"><?= $t('Día ','Day ').$photo['day'] ?></a>
                <?php endforeach ?></div>
            <?php endif ?>
        </div>
        <div class="car">
            <?php $form('note') ?>
                <label for="no"><?= $t('¿Qué pasó?','What happened?') ?></label>
                <textarea disabled data-ready id="no" name="observation" maxlength="300" placeholder="<?= $esc($project['q'][$lang]) ?>"><?= $esc($run['observation']) ?></textarea>
            </form>
        </div>
        <div class="hor">
            <?php $form($run['finished']?'reopen':'finish',true) ?>
                <button disabled data-ready class="btn"><?= $run['finished']?$t('Volver a abrirlo','Open it again'):$t('¡Terminamos!','We did it!') ?></button>
            </form>
            <?php if ($run['finished']): $form('restart',true) ?>
                <button disabled data-ready class="btn b"><?= $t('Empezar de nuevo','Start over') ?></button>
            </form><?php endif ?>
        </div>
    <?php endif ?>
<?php endif ?>
