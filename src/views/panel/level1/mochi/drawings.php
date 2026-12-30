<?php
$templateService=new \App\Services\MochiDrawingTemplates((new \App\Repositories\Connection())->pdo());
?>
<section id="drawings" class="section card">
    <h2>Dibujar</h2>
    <details>
        <summary>Agregar un dibujo</summary>
        <form method="post" action="<?= $panel ?>" data-new-template>
            <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
            <input type="hidden" name="action" value="new-template">
            <input type="hidden" name="regions">
            <div class="fields">
                <label>Nombre en español<input required name="name_es" maxlength="50"></label>
                <label>Nombre en inglés<input required name="name_en" maxlength="50"></label>
            </div>
            <label>Sube un dibujo de líneas oscuras con 4 a 8 zonas cerradas
                <input required type="file" accept="image/png,image/jpeg,image/webp">
            </label>
            <p class="muted" role="status">Usa un fondo blanco y deja espacio entre las líneas.</p>
            <canvas width="480" height="480" aria-label="Vista previa de las partes detectadas"></canvas>
            <div class="draw-regions"></div>
            <div class="actions">
                <button class="button alt" name="publish" value="0">Guardar borrador</button>
                <button class="button" name="publish" value="1">Publicar dibujo</button>
            </div>
        </form>
    </details>
    <?php foreach ($templateService->all(false) as $template): ?>
        <form class="session" method="post" action="<?= $panel ?>">
            <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
            <input type="hidden" name="template_id" value="<?= (int)$template['id'] ?>">
            <span><?= $esc($template['name_es']) ?> · <?= $esc($template['name_en']) ?> · <?= count($template['regions']) ?> partes</span>
            <?php if ($template['published']): ?>
                <strong>Publicado</strong>
            <?php else: ?>
                <button class="button" name="action" value="publish-template">Publicar</button>
            <?php endif; ?>
        </form>
    <?php endforeach; ?>
</section>
