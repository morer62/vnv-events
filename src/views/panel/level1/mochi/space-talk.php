<?php
$labels=[$t('Por descubrir','To discover'),$t('Practicando','Practicing'),$t('Ya la dice','Says it')];
$review=static function(string $word,bool $today=false) use ($startForm,$labels,$talk,$esc,$t,$name,$admin):void {
    $status=(int)($talk['reviews'][$word]??(isset($talk['practiced'][$word])?1:0));
    $startForm('space-talk');
    echo '<input type="hidden" name="word" value="'.$esc($word).'">';
    echo '<div class="sol"><div class="c"><b>'.$esc($word).'</b><span class="est '.($status===2?'si':'').'">'.$labels[$status].'</span></div>';
    if ($today) {
        echo '<div class="oir">';
        if (!$admin && $talk['recording']) {
            echo '<button type="button" data-listen="'.$esc($word).'" hidden>'.$t('Oír a ','Hear ').$name.'</button>';
            echo '<span data-other>'.$t('Su voz está en la tableta donde practicó.','Their voice is on the tablet they used.').'</span>';
        }
        echo '<button type="button" data-say="'.$esc($word).'" data-audio="'.$esc($talk['audio'][$word]??'').'">'.$t('Oír a Mochi','Hear Mochi').'</button>';
        echo '<button type="button" data-field="result" data-value="'.($status===2?1:2).'" aria-pressed="false" data-review>'.$t($status===2?'Seguir practicando':'Ya la dice',$status===2?'Keep practicing':'Says it').'</button>';
        echo '</div>';
    } else {
        echo '<button type="button" class="btn b" data-field="result" data-value="'.(($status+1)%3).'" aria-pressed="false" data-review>'.$labels[($status+1)%3].'</button>';
    }
    echo '</div></form>';
};
?>
<div id="talk" data-scope="<?= $admin?'':$esc($talk['scope']) ?>" data-day="<?= $esc($talk['day']) ?>" data-language="<?= $esc($p['language']) ?>">
<?php if ($detail==='words'): ?>
    <?php $heading($t('Sus palabras','Their words'),$t('Toca una para cambiar cómo va.','Tap one to change how it’s going.')) ?>
    <div class="car">
        <?php $startForm('space-talk') ?>
            <label for="np"><?= $t('Agrega una palabra que usan en casa','Add a word you use at home') ?></label>
            <div class="hor">
                <input name="word" type="text" id="np" maxlength="24" required>
                <button class="btn"><?= $t('Agregar','Add') ?></button>
            </div>
        </form>
    </div>
    <div class="car"><?php foreach ($talk['all'] as $word) $review($word) ?></div>
<?php elseif ($detail==='options'): ?>
    <?php $heading($t('Opciones de hablar','Talk options')) ?>
    <?php $startForm('space-talk') ?>
        <div class="car">
            <h2><?= $t('Palabras por día','Words a day') ?></h2>
            <?php $choice('limit',[3=>3,5=>5,10=>10,20=>20],count($talk['words'])) ?>
            <p class="gris"><?= $t('Mochi escucha cada palabra y la repite hasta reconocerla. La primera vez descarga el idioma en este dispositivo.',
                'Mochi listens to each word and repeats it until it recognizes it. The first session downloads the language on this device.') ?></p>
        </div>
        <div class="car">
            <?php $toggle('first',$talk['first'],$t('Primero hablar, después jugar','Talk first, then play'),$t('Aventuras se abre cuando termina sus palabras del día.','Adventures opens when today’s words are done.')) ?>
            <?php if (!$admin): $toggle('recording',$talk['recording'],$t('Guardar su voz','Save their voice'),$t('Para que oigas cómo dijo cada palabra.','So you can hear how each word sounded.')); endif ?>
            <?php $row($path('settings',$id,'preferences'),$t('Activar micrófono','Enable microphone'),$t('Ajustes','Settings'),'hab') ?>
        </div>
    </form>
    <?php if (!$admin): ?>
    <div class="car">
        <h2><?= $t('Dónde queda su voz','Where their voice stays') ?></h2>
        <p><?= $t('En esta tableta. Mochi no la envía ni la guarda en internet, y nadie más la puede oír. Tú la borras cuando quieras.','On this tablet. Mochi doesn’t send it or store it online, and no one else can hear it. You can delete it anytime.') ?></p>
        <button class="btn b" data-confirm="clear-voice"><?= $t('Borrar las grabaciones','Delete the recordings') ?></button>
    </div>
    <dialog id="save-voice">
        <h2><?= $t('¿Guardar la voz de ','Save the voice of ').$name ?>?</h2>
        <p><?= $t('Se graba solo cuando practica una palabra. Queda en esta tableta por 30 días y después se borra sola.','It records only while practicing a word. It stays on this tablet for 30 days, then deletes itself.') ?></p>
        <button class="btn" data-accept><?= $t('Sí, guardar','Yes, save it') ?></button>
        <button class="btn b" data-cancel><?= $t('Dejarlo como está','Leave it as is') ?></button>
    </dialog>
    <dialog id="clear-voice">
        <h2><?= $t('¿Borrar las grabaciones?','Delete the recordings?') ?></h2>
        <p><?= $t('Se borran todas. Sus palabras y su avance se quedan.','All of them. Words and progress stay.') ?></p>
        <button class="btn r" data-accept><?= $t('Sí, borrar','Yes, delete') ?></button>
        <button class="btn b" data-cancel><?= $t('Dejarlo como está','Leave it as is') ?></button>
    </dialog>
    <?php endif ?>
<?php else:
    $heading($sections['talk'][0],$t('Hoy lleva ','Today: ').count($talk['today']).$t(' de ',' of ').count($talk['words']).$t(' palabras.',' words.'),'hab','#F6B8A6');
?>
    <div class="car">
        <h2><?= $t('Lo que dijo hoy','What they said today') ?></h2>
        <?php if (!$admin && !$talk['recording']): ?>
            <p class="gris"><?= $t('Para oír su voz aquí, enciende «Guardar su voz» en Opciones.','To hear their voice here, turn on “Save their voice” in Options.') ?></p>
        <?php endif ?>
        <?php foreach ($talk['today'] as $word) $review($word,true) ?>
    </div>
    <div class="car">
        <?php $row($path('talk',$id,'words'),$t('Sus palabras','Their words'),count($talk['all']).' '.$t('en su lista','on the list'),'otro') ?>
        <?php $row($path('talk',$id,'options'),$t('Opciones','Options'),$t('Cuántas por día, su voz','How many a day, their voice'),'aju') ?>
    </div>
<?php endif ?>
</div>
