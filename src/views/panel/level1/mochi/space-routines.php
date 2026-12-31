<?php
$labels=['des'=>$t('Desayunar','Breakfast'),'alm'=>$t('Almorzar','Lunch'),'cen'=>$t('Cenar en familia','Family dinner'),'ban'=>$t('Ir al baño','Bathroom'),'hab'=>$t('Hora de hablar','Talk Time'),'dor'=>$t('Hora de dormir','Bedtime')];
$hour=static function(string $h) use ($t):string {
    [$hours,$minutes]=explode(':',$h);
    return ((int)$hours%12?:12).':'.$minutes.' '.($hours>=12?$t('p. m.','PM'):$t('a. m.','AM'));
};
$form=static function(string $key) use ($startForm,$esc):void {
    $startForm('space-routine');
    echo '<input type="hidden" name="routine" value="'.$esc($key).'">';
};
if ($detail===''):
    $heading($sections['routines'][0],$t('A la hora que tú pongas, Mochi se detiene y le avisa.','At the time you set, Mochi stops and lets them know.'),'hor','#A9D0EA');
?>
<div class="car">
    <?php foreach ($routines as $key=>$r):
        $label=$labels[$r['k']]??($r['t']?:$t('Otro aviso','Another alert'));
        $time=implode(' · ',array_map($hour,$r['h'])).($r['k']==='dor'?$t(' a ',' to ').$hour($r['hasta']):'');
    ?>
        <div class="li">
            <a class="li" href="<?= $path('routines',$id,$key) ?>">
                <span class="ic"><?= $iconHtml($r['k']) ?></span>
                <span class="tx"><strong><?= $esc($label) ?></strong><small><?= $time ?></small></span>
            </a>
            <?php $form($key) ?>
                <button type="button" class="sw" data-field="on" role="switch" aria-checked="<?= $r['on']?'true':'false' ?>" aria-label="<?= $esc($label) ?>"></button>
            </form>
        </div>
    <?php endforeach ?>
</div>
<a class="btn b" href="<?= $path('routines',$id,'new') ?>">+ <?= $t('Crear otro aviso','Create another alert') ?></a>
<?php else:
    $r=$routines[$detail]??null;
    if ($detail==='new') {
        $r=$routines['des'];
        $r['k']='otro';
        $r['h']=['19:00'];
    }
    if (!$r) { http_response_code(404);exit; }
    $custom=$r['k']==='otro';
    $bed=$r['k']==='dor';
    $heading($labels[$r['k']]??$t('Tu aviso','Your alert'),'',$r['k'],'#A9D0EA');
    $form($detail);
?>
    <div class="car" id="routine" data-preview="<?= $esc(json_encode($r,JSON_THROW_ON_ERROR)) ?>" data-language="<?= $p['language'] ?>">
        <?php if ($custom): ?>
            <label for="tx"><?= $t('¿Qué le decimos?','What should we say?') ?></label>
            <input name="t" id="tx" type="text" maxlength="40" value="<?= $esc($r['t']) ?>" placeholder="<?= $t('Es hora de bañarse','It’s bath time') ?>" required>
        <?php endif ?>
        <h2><?= $bed?$t('¿De qué hora a qué hora?','From when to when?'):$t('¿A qué hora?','What time?') ?></h2>
        <div class="hor">
            <?php foreach ($r['h'] as $index=>$hour): ?>
                <span><input type="time" name="hours[]" value="<?= $hour ?>" aria-label="<?= $t('Hora','Time').' '.($index+1) ?>" required>
                    <?php if (!$bed): ?><button class="q" type="button" data-remove aria-label="<?= $t('Quitar','Remove').' '.$hour ?>">✕</button><?php endif ?>
                </span>
            <?php endforeach ?>
            <?php if ($bed): ?>
                <b><?= $t('a','to') ?></b><input name="hasta" type="time" value="<?= $r['hasta'] ?>" aria-label="<?= $t('Despierta','Wakes up') ?>" required>
            <?php else: ?>
                <button type="button" class="btn b" data-add>+ <?= $t('Otra hora','Another time') ?></button>
            <?php endif ?>
        </div>
        <h2><?= $t('¿Qué días?','Which days?') ?></h2>
        <input type="hidden" name="days[]" value="-">
        <div class="op d7">
            <?php foreach ($panelEnglish?['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday']:['lunes','martes','miércoles','jueves','viernes','sábado','domingo'] as $i=>$day): ?>
                <button type="button" data-day="<?= $i ?>" aria-pressed="<?= $r['d'][$i]?'true':'false' ?>" aria-label="<?= $day ?>"><?= strtoupper($day[0]) ?></button>
            <?php endforeach ?>
        </div>
        <?php if ($bed):
            $toggle('cuentos',$r['cuentos'],$t('Dejar los cuentos abiertos','Keep stories open'),$t('Todo lo demás se duerme hasta la mañana.','Everything else sleeps until morning.'));
        ?>
            <p class="gris"><?= $t('Esto duerme a Mochi. Para que no abra otras aplicaciones, usa Acceso guiado en iPad o Fijar aplicación en Android.','This puts Mochi to sleep. To keep other apps closed, use Guided Access on iPad or App pinning on Android.') ?></p>
        <?php elseif ($r['k']==='hab'): ?>
            <p><?= $t('Mochi termina lo que está haciendo y abre Hora de hablar. Lo demás espera hasta que diga sus palabras.','Mochi finishes what’s open, then opens Talk Time. Everything else waits until the words are done.') ?></p>
        <?php else: ?>
            <h2><?= $t('¿Quién le da a «Listo»?','Who taps “Done”?') ?></h2>
            <?php $choice('c',[$p['display_name'],$t('Yo, con mi contraseña','Me, with my password')],(int)$r['c']) ?>
            <?php if ($r['k']==='ban') $toggle('ense',$r['ense'],$t('Enseñarle los pasos','Show the steps'),$t('Seis dibujos, desde sentarse hasta lavarse las manos.','Six pictures, from sitting down to washing hands.')) ?>
        <?php endif ?>
        <?php $toggle('on',$r['on'],$t('Activar','Turn on')) ?>
    </div>
    <div class="hor">
        <button type="button" class="btn" id="routine-preview"><?= $t('Ver cómo lo ve ','See what ').$name.$t('',' sees') ?></button>
        <?php if ($custom && $detail!=='new'): ?><button type="button" class="btn b" data-remove-routine><?= $t('Eliminar','Delete') ?></button><?php endif ?>
    </div>
</form>
<?php endif ?>
