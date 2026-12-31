<?php
use App\Services\MochiParentService;
$existing = !empty($fields['username']);
$english=$panelEnglish;
?>
<?php if (empty($preferences)): ?>
<p class="muted" data-credentials <?= $existing?'hidden':'' ?>><?= $panelText('Crea el usuario y la contraseña de','Set a username and password for') ?> <span><?= $esc($fields['display_name']??$panelText('tu hijo','your child')) ?></span>. <?= $panelText('Los usará para entrar a su espacio.','They will use them to sign in.') ?></p>
<div class="fields child-fields">
    <label><?= $panelText('Usuario del niño','Child’s username') ?>
        <input name="username" required minlength="3" maxlength="40" pattern="[a-zA-Z0-9._\-]{3,40}"
               autocomplete="off" autocapitalize="none" value="<?= $esc($fields['username']??'') ?>">
    </label>
    <label><?= $existing?$panelText('Nueva contraseña (opcional)','New password (optional)'):$panelText('Contraseña del niño','Child’s password') ?>
        <input name="child_password" type="password" minlength="4" maxlength="72" autocomplete="new-password"
               placeholder="<?= $panelText('Mínimo 4 caracteres','At least 4 characters') ?>" <?= $existing?'':'required' ?>>
    </label>
    <?php else: ?><div class="fields child-fields"><?php endif ?>
    <label><?= $panelText('Año de nacimiento','Birth year') ?>
        <input name="birth_year" type="number" min="1900" max="<?= date('Y') ?>" required value="<?= $esc($fields['birth_year']??'') ?>">
    </label>
    <?php if (empty($preferences)): ?>
    <label><?= $panelText('Avatar de Mochi','Mochi avatar') ?>
        <select name="avatar">
        <?php foreach (MochiParentService::AVATARS as $key=>$avatar): ?>
            <option value="<?= $key ?>" <?= ($fields['avatar']??'bear')===$key?'selected':'' ?>><?= $panelEnglish ? ($key==='frog'?'Mochi':'Mochi with a '.$key) : $avatar ?></option>
        <?php endforeach; ?>
        </select>
    </label>
    <?php endif ?>
    <label><?= $panelText('¿Cómo se comunica hoy?','How does your child communicate today?') ?>
        <select name="communication" required>
            <option value=""><?= $panelText('Elige una opción','Choose an option') ?></option>
            <?php foreach (MochiParentService::COMMUNICATION as $key=>$label): ?>
                <option value="<?= $key ?>" <?= ($fields['communication']??'')===$key?'selected':'' ?>><?= $panelEnglish ? ['sounds'=>'Sounds','words'=>'Single words','short'=>'Two or three words','sentences'=>'Sentences'][$key] : $label ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label><?= $panelText('¿Qué le gusta?','Interests') ?>
        <input name="interests" maxlength="400" value="<?= $esc($fields['interests']??'') ?>">
    </label>
    <?php require __DIR__.'/time-plan.php'; ?>
    <label><?= $english?'Adventure mode':'Modo de Aventuras' ?>
        <select name="challenge_mode">
            <option value="easy" <?= ($fields['challenge_mode']??'')==='easy'?'selected':'' ?>><?= $english?'Easygoing':'Tranquilo' ?></option>
            <option value="challenge" <?= ($fields['challenge_mode']??'challenge')==='challenge'?'selected':'' ?>><?= $english?'Challenge':'Reto' ?></option>
        </select>
    </label>
    <p><?= $english?'Easygoing forgives mistakes. Challenge has levels, time and records. Change it anytime.':'Tranquilo perdona los errores. Reto tiene niveles, tiempo y récords. Cámbialo cuando quieras.' ?></p>
    <label class="bedtime"><input name="show_arrows" type="checkbox" value="1" <?= ($fields['show_arrows']??0)?'checked':'' ?>> <?= $english?'Large on-screen arrows':'Flechas grandes en pantalla' ?></label>
    <label class="bedtime"><input name="calm" type="checkbox" value="1" <?= ($fields['calm']??0)?'checked':'' ?>> <?= $panelText('Modo calma','Calm mode') ?></label>
    <p><?= $panelText('Menos movimiento, sonidos más bajos y celebraciones tranquilas.','Less motion, softer sounds and quiet celebrations.') ?></p>
    <label class="bedtime">
        <input type="hidden" name="guide_voice" value="0">
        <input name="guide_voice" type="checkbox" value="1" <?= ($fields['guide_voice']??1)?'checked':'' ?>>
        <?= $english?'Mochi’s voice':'Voz de Mochi' ?>
    </label>
    <p><?= $english?'Hear greetings, hints and instructions. You can still use the microphone, play music and watch videos with sound.':'Activa los saludos, las pistas y las indicaciones. El micrófono, la música y el sonido de los videos se controlan por separado.' ?></p>
    <label class="bedtime"><input name="microphone" type="checkbox" value="1" <?= ($fields['microphone']??0)?'checked':'' ?>> <?= $panelText('Activar micrófono','Enable microphone') ?></label>
    <p><strong><?= $panelText('Que su voz mueva el juego','Use their voice to play') ?></strong><br><?= $panelText('En los juegos, Mochi detecta si hubo voz. En Hora de hablar, tu hijo puede oírse. Solo se guarda en este aparato si activas «Guardar su voz». Puedes apagar el micrófono cuando quieras.','In games, Mochi detects a voice. In Talk Time, your child can hear themselves. Recordings stay on this device only if you turn on “Save their voice”. You can turn off the microphone anytime.') ?></p>
    <label><?= $panelText('Color de su espacio','Room color') ?>
        <select name="color">
            <?php foreach (['blue'=>$panelText('Azul','Blue'),'lavender'=>$panelText('Lavanda','Lavender'),'coral'=>'Coral','sage'=>$panelText('Salvia','Sage')] as $key=>$text): ?>
                <option value="<?= $key ?>" <?= ($fields['color']??'blue')===$key?'selected':'' ?>><?= $text ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label><?= $panelText('¿A quién llama en «Mi familia»?','Who do they call in “My Family”?') ?>
        <input name="family_word" list="family-names-<?= (int)($fields['id']??0) ?>-<?= (int)($account['id']??0) ?>" value="<?= $esc(\App\Services\MochiFamilyVideos::familyWord($fields['family_word']??'papá',$videoLanguage)) ?>" maxlength="20" required>
    </label>
    <datalist id="family-names-<?= (int)($fields['id']??0) ?>-<?= (int)($account['id']??0) ?>"><option value="<?= $panelText('papá','Dad') ?>"><option value="<?= $panelText('mamá','Mom') ?>"><option value="<?= $panelText('abuelo','Grandpa') ?>"><option value="<?= $panelText('abuela','Grandma') ?>"></datalist>
    <label><?= $panelText('Escritura','Writing') ?>
        <select name="writing_level">
            <?php foreach ($panelEnglish ? ['Fill in the missing letter','Arrange the letters','Write the word'] : ['Completar la letra','Ordenar letras','Escribir la palabra'] as $i=>$level): ?>
                <option value="<?= $i+1 ?>" <?= ($fields['writing_level']??1)===$i+1?'selected':'' ?>><?= $level ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <?php $reading=(int)($fields['read_aloud']??1); ?>
    <label><?= $english?'Story time':'Lectura de cuentos' ?>
        <select name="read_aloud">
            <option value="1" <?= $reading===1?'selected':'' ?>><?= $english?'Mochi reads':'Mochi lee' ?></option>
            <option value="2" <?= $reading===2?'selected':'' ?>><?= $english?'We read together':'Leemos juntos' ?></option>
            <option value="0" <?= $reading===0?'selected':'' ?>><?= $english?'I’ll read it':'Lo leo yo' ?></option>
        </select>
    </label>
    <p><?= $english?'We read together gives your child four seconds to finish a phrase. At bedtime, Mochi reads softly unless you choose to read aloud yourself.':'En Leemos juntos, Mochi espera cuatro segundos para que tu hijo termine una frase. A la hora de dormir, Mochi lee en voz baja o puedes leer tú.' ?></p>
    <label class="bedtime"><input name="bedtime_music" type="checkbox" value="1" <?= ($fields['bedtime_music']??1)?'checked':'' ?>> <?= $panelText('Música de fondo','Background music') ?></label>
    <label class="bedtime"><input name="bedtime" type="checkbox" value="1" <?= ($fields['bedtime']??1)?'checked':'' ?>> <?= $panelText('Cuento antes de dormir','Bedtime story') ?></label>
</div>
