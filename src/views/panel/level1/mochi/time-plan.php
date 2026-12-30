<?php
$english=($fields['language']??'es')==='en';
$plan=$fields ? json_decode($fields['time_plan'],true) : [
    'weekdays'=>['videos'=>10,'games'=>15,'studio'=>10,'draw'=>10],
    'weekend'=>['videos'=>10,'games'=>15,'studio'=>10,'draw'=>10],
    'refills'=>2
];
foreach (['weekdays','weekend'] as $period) $plan[$period]['draw']??=10;
$limited=($plan['enabled']??false)===true;
?>
<section class="time-plan" data-time-plan>
    <h4><?= $english?'Time limits':'Límites de tiempo' ?></h4>
    <label class="bedtime">
        <input type="hidden" name="plan[enabled]" value="0">
        <input type="checkbox" name="plan[enabled]" value="1" <?= $limited?'checked':'' ?>>
        <?= $english?'Enable daily limits':'Activar límites diarios' ?>
    </label>
    <p><?= $english?'With limits off, all activities stay open. Your schedule stays saved.':'Con los límites desactivados, todas las actividades están disponibles. Tu plan de minutos se conserva.' ?></p>
    <div data-limits <?= $limited?'':'hidden' ?>>
    <p><?= $english?'Choose how many minutes a day they use each module. You can change it anytime.':'Decide cuántos minutos al día usa cada módulo. Puedes cambiarlo cuando quieras.' ?></p>
    <div class="fields">
        <?php foreach (['weekdays'=>$english?'Weekdays':'Lunes a viernes','weekend'=>$english?'Weekend':'Fin de semana'] as $period=>$heading): ?>
            <fieldset data-period>
                <legend><?= $heading ?> · <output data-total><?= array_sum($plan[$period]) ?></output> min</legend>
                <?php foreach (['videos'=>'Videos','games'=>$english?'Adventures':'Aventuras','studio'=>$english?'My Studio':'Mi taller','draw'=>$english?'Draw':'Dibujar'] as $module=>$title): ?>
                    <label><span><?= $title ?> <strong><output><?= $plan[$period][$module] ?></output> min</strong></span>
                        <input type="range" min="0" max="120" step="5" name="plan[<?= $period ?>][<?= $module ?>]" value="<?= $plan[$period][$module] ?>">
                    </label>
                <?php endforeach ?>
            </fieldset>
        <?php endforeach ?>
    </div>
    <p><?= $english?'Story Time · One story per night, outside the daily total.':'Cuentacuentos · Un cuento por noche, sin descontar tiempo.' ?></p>
    <label><span><?= $english?'Adventure refills':'Recargas de Aventuras' ?> <strong><output><?= $plan['refills'] ?></output></strong></span>
        <input type="range" min="0" max="6" step="1" name="plan[refills]" value="<?= $plan['refills'] ?>">
    </label>
    <p><?= $english?'Each reading or math mission gives them 5 more minutes of Adventures.':'Cada misión de lectura o matemática le da 5 minutos más de Aventuras.' ?></p>
    </div>
    <label><span><?= $english?'Volume':'Volumen' ?> · Mochi DJ <strong><output><?= $fields['volume']??70 ?></output>%</strong></span>
        <input type="range" name="volume" min="0" max="100" value="<?= $fields['volume']??70 ?>">
    </label>
    <div class="fields">
        <?php foreach (['reading'=>$english?'Reading':'Lectura','math'=>$english?'Math':'Matemática'] as $skill=>$title): ?>
            <label><?= $english?'Starting level':'Nivel inicial' ?> · <?= $title ?>
                <select name="<?= $skill ?>_level">
                    <?php for ($i=1;$i<=5;$i++): ?>
                        <option value="<?= $i ?>" <?= (int)($fields[$skill.'_level']??1)===$i?'selected':'' ?>><?= $i ?></option>
                    <?php endfor ?>
                </select>
            </label>
        <?php endforeach ?>
    </div>
    <?php if ($fields): ?>
        <button class="button alt" name="action" value="copy-plan" formnovalidate><?= $english?'Copy to my other children':'Copiar a mis otros hijos' ?></button>
    <?php endif ?>
</section>
