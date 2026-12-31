<?php
$templateService=new \App\Services\MochiDrawingTemplates((new \App\Repositories\Connection())->pdo());
?>
<section id="drawings" class="section card">
    <h2><?= $panelText('Dibujar','Drawing') ?></h2>
    <details>
        <summary><?= $panelText('Agregar un dibujo','Add a drawing') ?></summary>
        <form method="post" action="<?= $panelForm ?>" data-new-template>
            <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
            <input type="hidden" name="action" value="new-template">
            <input type="hidden" name="regions">
            <div class="fields">
                <label><?= $panelText('Nombre en español','Name in Spanish') ?><input required name="name_es" maxlength="50"></label>
                <label><?= $panelText('Nombre en inglés','Name in English') ?><input required name="name_en" maxlength="50"></label>
            </div>
            <label><?= $panelText('Sube un dibujo de líneas oscuras con 4 a 8 zonas cerradas','Upload a drawing with dark outlines and 4 to 8 enclosed areas') ?>
                <input required type="file" accept="image/png,image/jpeg,image/webp">
            </label>
            <p class="muted" role="status"><?= $panelText('Usa un fondo blanco y deja espacio entre las líneas.','Use a white background and leave space between the lines.') ?></p>
            <canvas width="480" height="480" aria-label="<?= $panelText('Vista previa de las partes detectadas','Preview of detected areas') ?>"></canvas>
            <div class="draw-regions"></div>
            <div class="actions">
                <button class="button alt" name="publish" value="0"><?= $panelText('Guardar borrador','Save draft') ?></button>
                <button class="button" name="publish" value="1"><?= $panelText('Publicar dibujo','Publish drawing') ?></button>
            </div>
        </form>
    </details>
    <?php foreach ($templateService->all(false) as $template): ?>
        <form class="session" method="post" action="<?= $panelForm ?>">
            <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
            <input type="hidden" name="template_id" value="<?= (int)$template['id'] ?>">
            <span><?= $esc($template['name_es']) ?> · <?= $esc($template['name_en']) ?> · <?= count($template['regions']) ?> <?= $panelText('partes','parts') ?></span>
            <?php if ($template['published']): ?>
                <strong><?= $panelText('Publicado','Published') ?></strong>
            <?php else: ?>
                <button class="button" name="action" value="publish-template"><?= $panelText('Publicar','Publish') ?></button>
            <?php endif; ?>
        </form>
    <?php endforeach; ?>
</section>
