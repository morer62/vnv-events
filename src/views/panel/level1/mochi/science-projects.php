<details class="card" id="science-projects">
    <summary>Nuevo proyecto de Ciencias · New science project</summary>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
        <p>Materiales y pasos en líneas separadas. Empieza con * los pasos que requieren un adulto. / One item or step per line. Start adult steps with *.</p>
        <div class="fields">
        <?php foreach (['es'=>'Español','en'=>'English'] as $lang=>$heading): ?>
            <fieldset><legend><?= $heading ?></legend>
            <?php foreach (['t'=>'Título / Title','r'=>'Resumen / Summary','n'=>'Materiales / Materials','a'=>'Para el adulto / For the grown-up','p'=>'Pasos / Steps','q'=>'Pregunta / Question','x'=>'Descubrimiento / Discovery'] as $key=>$label): ?>
                <label><?= $label ?><textarea required name="project[<?= $key ?>][<?= $lang ?>]" rows="<?= in_array($key,['p','n'])?5:2 ?>"></textarea></label>
            <?php endforeach; ?>
            </fieldset>
        <?php endforeach; ?>
        </div>
        <label>Días de foto / Photo days<input required name="project[days]" placeholder="1, 3, 5, 7"></label>
        <button class="button" name="action" value="add-science-project">Guardar proyecto / Save project</button>
    </form>
</details>
