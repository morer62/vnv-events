<?php
use App\Services\MochiTimeService;
$media=static fn($entry)=>$url('panel/mochi?profile='.$id.'&creation='.$entry['id']);
if ($detail===''):
    $heading($sections['creations'][0],$t('Sus dibujos, lo que escribe y sus canciones.','Drawings, writing and songs.'),'cre','#C9BDEB');
?>
    <div class="gal">
    <?php foreach ($creations as $entry): ?>
        <a href="<?= $path('creations',$id,(string)$entry['id']) ?>">
            <?php if ($entry['kind']==='paint'): ?><img loading="lazy" alt="" src="<?= $media($entry) ?>">
            <?php elseif ($entry['kind']==='dj'): ?><?= $iconHtml('hab') ?>
            <?php else: ?><span class="es"><?= $esc($entry['label']) ?></span><?php endif ?>
            <?= $esc($entry['label']) ?><small><?= $esc(MochiTimeService::day((int)$entry['created_at'])) ?></small>
        </a>
    <?php endforeach ?>
    </div>
<?php else:
    $entry=array_column($creations,null,'id')[$detail]??null;
    if (!$entry) { http_response_code(404);exit; }
    $heading($esc($entry['label']),MochiTimeService::day((int)$entry['created_at']));
?>
    <div class="car">
        <?php if ($entry['kind']==='paint'): ?>
            <img class="creation-preview" src="<?= $media($entry) ?>" alt="<?= $esc($entry['label']) ?>">
            <?php $startForm('title-creation') ?>
                <input type="hidden" name="creation_id" value="<?= $entry['id'] ?>">
                <label><?= $t('¿Qué te dijo que era? Ponle título.','What did they say it was? Give it a title.') ?><input name="title" maxlength="70" value="<?= $esc($entry['label']) ?>" required></label>
            </form>
        <?php elseif ($entry['kind']==='dj'): ?>
            <button class="btn" data-song="<?= $media($entry) ?>"><?= $t('Oír','Play') ?></button>
        <?php else: ?><h1><?= $esc($entry['label']) ?></h1><?php endif ?>
    </div>
    <div class="hor">
        <a class="btn b" href="<?= $media($entry) ?>" download><?= $entry['kind']==='paint'?$t('Guardar en mis fotos','Save to my photos'):$t('Descargar','Download') ?></a>
        <button class="btn b" data-confirm="delete-creation"><?= $t('Borrar','Delete') ?></button>
    </div>
    <dialog id="delete-creation">
        <h2><?= $t('¿Borrar esta creación?','Delete this creation?') ?></h2>
        <p><?= $t('Ya no podrás recuperarla.','You won’t be able to get it back.') ?></p>
        <form method="post" action="<?= $panelForm ?>"><?= $fieldsFor('remove-creation',$id) ?>
            <input type="hidden" name="creation_id" value="<?= $entry['id'] ?>">
            <button class="btn r"><?= $t('Sí, borrar','Yes, delete') ?></button>
            <button type="button" class="btn b" data-cancel><?= $t('Dejarlo como está','Leave it as is') ?></button>
        </form>
    </dialog>
<?php endif ?>
