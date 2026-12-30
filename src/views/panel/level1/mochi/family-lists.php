<?php
$lists=$library->lists($ownerId);
?>
<div class="fv-lists" hidden>
    <button class="button" type="button" data-new-list>+ <?= $translate('Nueva lista','New list') ?></button>
    <?php foreach ($lists as $listId=>$list): ?>
        <article class="fv-item fv-info" data-id="<?= (int)$listId ?>" data-keys="<?= $esc(json_encode($list['items'])) ?>">
            <h3><?= $esc($list['title']) ?></h3>
            <ol>
                <?php foreach ($list['items'] as $key):
                    if (!isset($catalog[$key])) continue;
                    $name=$catalog[$key]['title'];
                ?>
                    <li><?= $esc(is_array($name)?$name[(int)$en]:$name) ?></li>
                <?php endforeach; ?>
            </ol>
            <?php foreach ($profiles as $profile):
                $values=[];
                foreach ($list['items'] as $key) {
                    $values[]=(bool)($settings[$profile['id']][$key]['enabled']??!str_starts_with($key,'family-'));
                }
                $all=!in_array(false,$values,true);
            ?>
                <label class="fv-row">
                    <?= $esc($profile['display_name']) ?>
                    <input role="switch" type="checkbox" data-action="toggle-list" data-profile="<?= (int)$profile['id'] ?>"
                        <?= $all?'checked':'' ?> <?= !$all && in_array(true,$values,true)?'data-mixed':'' ?>>
                </label>
            <?php endforeach; ?>
            <button class="button alt" type="button" data-edit-list><?= $translate('Editar','Edit') ?></button>
            <button type="button" class="fv-delete" data-delete-list><?= $translate('Borrar lista','Delete list') ?></button>
        </article>
    <?php endforeach; ?>
</div>
<dialog class="fv-dialog" id="fv-list-editor">
    <form>
        <div class="fv-top">
            <h3><?= $translate('Lista de videos','Video list') ?></h3>
            <button type="button" data-close aria-label="<?= $translate('Cerrar','Close') ?>">×</button>
        </div>
        <label><?= $translate('Nombre de la lista','List name') ?>
            <input name="title" required maxlength="70">
        </label>
        <p><?= $translate('Elige los videos y arrástralos para ordenarlos.','Select videos and drag them to reorder.') ?></p>
        <div class="fv-order">
            <?php foreach ($catalog as $key=>$item):
                $name=$item['title'];
            ?>
                <div class="fv-order-row" data-key="<?= $esc($key) ?>">
                    <label class="fv-check">
                        <input type="checkbox" name="item" value="<?= $esc($key) ?>">
                        <?= $esc(is_array($name)?$name[(int)$en]:$name) ?>
                    </label>
                    <button type="button" data-move="-1" aria-label="<?= $translate('Subir','Move up') ?>">↑</button>
                    <button type="button" data-move="1" aria-label="<?= $translate('Bajar','Move down') ?>">↓</button>
                </div>
            <?php endforeach; ?>
        </div>
        <p role="status"></p>
        <button type="submit" class="button"><?= $translate('Guardar','Save') ?></button>
    </form>
</dialog>
