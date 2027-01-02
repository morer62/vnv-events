<?php
$lists=$library->lists($ownerId);
$default=0;
$profileNames=array_column($profiles,'display_name','id');
foreach ($lists as &$list) {
    if ($list['default_profile'] && (int)$list['default_profile']===(int)($id??0)) $default=$list['id'];
    $list['viewer']=$profileNames[$list['default_profile']]??'';
    if ($list['title']==='') $list['title']=$translate('Mis videos','My videos');
}
unset($list);
$mascots=\App\Services\MochiFamilyVideos::MASCOTS;
$colors=\App\Services\MochiFamilyVideos::COLORS;
$art=static fn(string $key):string=>$url('mochi/art/'.$key.'.webp');
?>
<div class="fv-lists" data-current="<?= $default ?>" data-lists="<?= $esc(json_encode($lists,JSON_THROW_ON_ERROR)) ?>">
    <div class="fv-top">
        <h2><?= $translate('Colecciones','Collections') ?></h2>
        <button type="button" class="button alt" data-new-list>+ <?= $translate('Nueva colección','New collection') ?></button>
    </div>
    <div class="fv-collections"></div>
    <div class="fv-top">
        <h3 data-selected-title></h3>
        <button type="button" class="button alt" data-edit-list><?= $translate('Editar y ordenar','Edit and reorder') ?></button>
    </div>
</div>
<div class="fv-top fv-library-title">
    <h2><?= $translate('Biblioteca','Library') ?></h2>
    <div class="fv-buttons">
        <button type="button" class="button" data-upload>+ <?= $translate('Subir videos','Upload videos') ?></button>
        <button type="button" class="button alt" data-youtube>+ YouTube</button>
        <button type="button" class="button alt fv-record" data-upload="record"><?= $translate('Grabar ahora','Record now') ?></button>
    </div>
</div>
<div class="fv-filters">
    <input type="search" aria-label="<?= $translate('Buscar videos','Search videos') ?>" placeholder="<?= $translate('Buscar por nombre','Search by name') ?>" data-search>
    <select data-theme aria-label="<?= $translate('Tema','Topic') ?>"><option value=""><?= $translate('Todos los temas','All topics') ?></option></select>
    <select data-lang aria-label="<?= $translate('Idioma','Language') ?>">
        <option value=""><?= $translate('Todos los idiomas','All languages') ?></option>
        <option value="es"><?= $translate('Español','Spanish') ?></option>
        <option value="en"><?= $translate('Inglés','English') ?></option>
        <option value="both"><?= $translate('Ambos','Both') ?></option>
    </select>
    <select data-origin aria-label="<?= $translate('Origen','Source') ?>">
        <option value=""><?= $translate('Todos los orígenes','All sources') ?></option>
        <option value="mochi">Mochi</option><option value="family"><?= $translate('Mi familia','My family') ?></option><option value="youtube">YouTube</option>
    </select>
    <label class="fv-check"><input type="checkbox" data-unassigned> <?= $translate('Sin colección','Without a collection') ?></label>
</div>
<div class="fv-top fv-actions">
    <span data-results></span>
    <button class="button alt" type="button" data-add-all><?= $translate('Agregar los que faltan','Add missing videos') ?></button>
    <button class="button alt" type="button" data-undo hidden><?= $translate('Deshacer','Undo') ?></button>
</div>
<dialog class="fv-dialog" id="fv-list-editor">
    <form>
        <div class="fv-top">
            <h3><?= $translate('Mi colección','My collection') ?></h3>
            <button type="button" data-close aria-label="<?= $translate('Cerrar','Close') ?>">×</button>
        </div>
        <label><?= $translate('Nombre de la colección','Collection name') ?>
            <input name="title" required maxlength="70" list="fv-names">
        </label>
        <datalist id="fv-names">
            <?php foreach ([$translate('Mis compañeritos','My friends'),$translate('La familia','My family'),$translate('Mis canciones','My songs'),$translate('Para dormir','Bedtime'),$translate('Mis paseos','My outings')] as $suggestion): ?>
                <option value="<?= $esc($suggestion) ?>">
            <?php endforeach; ?>
        </datalist>
        <fieldset><legend><?= $translate('Muñequito','Character') ?></legend>
            <div class="fv-mascots">
                <?php foreach ($mascots as $key): ?>
                    <label><input type="radio" name="mascot" value="<?= $key ?>" required aria-label="<?= str_replace('-',' ',$key) ?>"><img src="<?= $art($key) ?>" alt=""></label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <fieldset><legend><?= $translate('Color','Color') ?></legend>
            <div class="fv-colors">
                <?php foreach ($colors as $n=>$key): ?>
                    <label><input type="radio" name="color" value="<?= $key ?>" required aria-label="<?= $translate(['Menta','Melocotón','Azul','Amarillo','Violeta','Rosa'][$n],['Mint','Peach','Blue','Yellow','Purple','Pink'][$n]) ?>"><span data-color="<?= $key ?>"></span></label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <fieldset><legend><?= $translate('¿Quién la ve?','Who can watch?') ?></legend>
            <?php foreach ($profiles as $profile): ?>
                <label class="fv-check"><input type="checkbox" name="viewer" value="<?= (int)$profile['id'] ?>"> <?= $esc($profile['display_name']) ?></label>
            <?php endforeach; ?>
        </fieldset>
        <p><?= $translate('Elige los videos y cambia el orden con las flechas.','Choose videos and reorder them with the arrows.') ?></p>
        <div class="fv-order">
            <?php foreach ($catalog as $key=>$item):
                $label=$item['title'];
            ?>
                <div class="fv-order-row" data-key="<?= $esc($key) ?>">
                    <label class="fv-check"><input type="checkbox" name="item" value="<?= $esc($key) ?>"> <?= $esc(is_array($label)?$label[(int)$en]:$label) ?></label>
                    <button type="button" data-move="-1" aria-label="<?= $translate('Subir','Move up') ?>">↑</button>
                    <button type="button" data-move="1" aria-label="<?= $translate('Bajar','Move down') ?>">↓</button>
                </div>
            <?php endforeach; ?>
        </div>
        <p role="status"></p>
        <button type="submit" class="button"><?= $translate('Guardar','Save') ?></button>
        <button type="button" class="fv-delete" data-delete-list><?= $translate('Borrar colección','Delete collection') ?></button>
    </form>
</dialog>
<dialog class="fv-dialog" id="fv-preview">
    <div class="fv-top"><h3></h3><button type="button" data-close aria-label="<?= $translate('Cerrar','Close') ?>">×</button></div>
    <div data-preview-media></div>
    <fieldset><legend><?= $translate('Colecciones','Collections') ?></legend><div data-preview-lists></div></fieldset>
    <p role="status"></p>
</dialog>
<dialog class="fv-dialog" id="fv-youtube">
    <form>
        <div class="fv-top"><h3>YouTube</h3><button type="button" data-close aria-label="<?= $translate('Cerrar','Close') ?>">×</button></div>
        <label><?= $translate('Enlace del video','Video link') ?><input type="url" name="url" required placeholder="https://www.youtube.com/watch?v=…"></label>
        <label><?= $translate('Título','Title') ?><input name="title" required maxlength="100"></label>
        <label><?= $translate('Idioma','Language') ?><select name="language"><option value="both"><?= $translate('Ambos','Both') ?></option><option value="es">Español</option><option value="en">English</option></select></label>
        <label><?= $translate('Colección','Collection') ?><select name="list"></select></label>
        <p><?= $translate('YouTube reproduce este video. Revisa el contenido antes de compartirlo con tu hijo.','YouTube plays this video. Review it before sharing it with your child.') ?></p>
        <button class="button"><?= $translate('Guardar','Save') ?></button>
        <p role="status"></p>
    </form>
</dialog>