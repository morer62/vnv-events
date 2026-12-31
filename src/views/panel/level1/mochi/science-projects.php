<details class="card" id="science-projects">
    <summary><?= $panelText('Nuevo proyecto de ciencias','New science project') ?></summary>
    <form method="post" action="<?= $panelForm ?>">
        <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
        <p><?= $panelText('Materiales y pasos en líneas separadas. Empieza con * los pasos que requieren un adulto.','One item or step per line. Start adult steps with *.') ?></p>
        <div class="fields">
        <?php foreach (['es'=>$panelText('Español','Spanish'),'en'=>$panelText('Inglés','English')] as $lang=>$heading): ?>
            <fieldset><legend><?= $heading ?></legend>
            <?php foreach (['t'=>$panelText('Título','Title'),'r'=>$panelText('Resumen','Summary'),'n'=>$panelText('Materiales','Materials'),'a'=>$panelText('Para el adulto','For the grown-up'),'p'=>$panelText('Pasos','Steps'),'q'=>$panelText('Pregunta','Question'),'x'=>$panelText('Descubrimiento','Discovery')] as $key=>$label): ?>
                <label><?= $label ?><textarea required name="project[<?= $key ?>][<?= $lang ?>]" rows="<?= in_array($key,['p','n'])?5:2 ?>"></textarea></label>
            <?php endforeach; ?>
            </fieldset>
        <?php endforeach; ?>
        </div>
        <label><?= $panelText('Días de foto','Photo days') ?><input required name="project[days]" placeholder="1, 3, 5, 7"></label>
        <button class="button" name="action" value="add-science-project"><?= $panelText('Guardar proyecto','Save project') ?></button>
    </form>
</details>
