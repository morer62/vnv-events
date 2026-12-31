<?php
$english=$panelEnglish;
$plan=$fields ? json_decode($fields['time_plan'],true) : [
    'weekdays'=>['videos'=>10,'games'=>15,'studio'=>10,'draw'=>10],
    'weekend'=>['videos'=>10,'games'=>15,'studio'=>10,'draw'=>10],
    'refills'=>2
];
foreach (['weekdays','weekend'] as $period) $plan[$period]['draw']??=10;
$limited=($plan['enabled']??false)===true;
?>
<?php if (empty($preferences)): ?>
<section class="time-plan" data-time-plan>
    <h4><?= $english?'Time limits':'Límites de tiempo' ?></h4>
    <label class="bedtime">
        <input type="hidden" name="plan[enabled]" value="0">
        <input type="checkbox" name="plan[enabled]" value="1" <?= $limited?'checked':'' ?>>
        <?= $english?'Enable daily limits':'Activar límites diarios' ?>
    </label>
    <p data-free <?= $limited?'hidden':'' ?>><?= $english?'Plays freely, no limit.':'Juega libremente, sin límite.' ?></p>
    <div data-limits <?= $limited?'':'hidden' ?>>
        <p><?= $english?'You choose the minutes for each part.':'Tú eliges los minutos de cada parte.' ?></p>
        <div class="fields">
            <?php foreach (['videos'=>'Videos','games'=>$english?'Adventures':'Aventuras','stories'=>$english?'Story Time':'Cuentacuentos','studio'=>$english?'My Studio':'Mi taller','draw'=>$english?'Draw':'Dibujar'] as $module=>$title):
                $value=(int)($plan['weekdays'][$module]??0);
                $choices=\App\Services\MochiTimeService::MINUTES;
                if (!in_array($value,$choices,true)) { $choices[]=$value; sort($choices); }
            ?>
                <label><?= $title ?>
                    <select name="plan[weekdays][<?= $module ?>]" data-module="<?= $module ?>">
                        <?php foreach ($choices as $minutes): ?>
                            <option value="<?= $minutes ?>" <?= $minutes===$value?'selected':'' ?>><?= $minutes?$minutes.' min':($english?'No limit':'Sin límite') ?></option>
                        <?php endforeach ?>
                    </select>
                    <input type="hidden" data-weekend="<?= $module ?>" name="plan[weekend][<?= $module ?>]" value="<?= (int)($plan['weekend'][$module]??0) ?>">
                </label>
            <?php endforeach ?>
        </div>
        <input type="hidden" name="plan[refills]" value="<?= (int)$plan['refills'] ?>">
        <?php if ($fields && $limited): ?>
            <button class="button alt" name="action" value="extra-time" formnovalidate><?= $english?'+15 minutes today':'+15 minutos hoy' ?></button>
        <?php endif ?>
    </div>
</section>
<?php endif ?>
<section class="time-plan">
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
