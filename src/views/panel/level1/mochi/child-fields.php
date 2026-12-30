<?php
use App\Services\MochiParentService;
$existing = !empty($fields['username']);
?>
<p class="muted" data-credentials <?= $existing?'hidden':'' ?>>Crea el usuario y la contraseña de <span><?= $esc($fields['display_name']??'tu hijo') ?></span>. Los usará para entrar a su espacio.</p>
<div class="fields child-fields">
    <label>Usuario del niño
        <input name="username" required minlength="3" maxlength="40" pattern="[a-zA-Z0-9._\-]{3,40}"
               autocomplete="off" autocapitalize="none" value="<?= $esc($fields['username']??'') ?>">
    </label>
    <label><?= $existing?'Nueva contraseña (opcional)':'Contraseña del niño' ?>
        <input name="child_password" type="password" minlength="4" maxlength="72" autocomplete="new-password"
               placeholder="Mínimo 4 caracteres" <?= $existing?'':'required' ?>>
    </label>
    <label>Año de nacimiento
        <input name="birth_year" type="number" min="1900" max="<?= date('Y') ?>" required value="<?= $esc($fields['birth_year']??'') ?>">
    </label>
    <label>Avatar de Mochi
        <select name="avatar">
        <?php foreach (MochiParentService::AVATARS as $key=>$avatar): ?>
            <option value="<?= $key ?>" <?= ($fields['avatar']??'bear')===$key?'selected':'' ?>><?= $avatar ?></option>
        <?php endforeach; ?>
        </select>
    </label>
    <label>¿Cómo se comunica hoy?
        <select name="communication" required>
            <option value="">Elige una opción</option>
            <?php foreach (MochiParentService::COMMUNICATION as $key=>$label): ?>
                <option value="<?= $key ?>" <?= ($fields['communication']??'')===$key?'selected':'' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>¿Qué le gusta?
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
    <label class="bedtime"><input name="calm" type="checkbox" value="1" <?= ($fields['calm']??0)?'checked':'' ?>> Modo calma</label>
    <p>Menos movimiento, sonidos más bajos y celebraciones tranquilas.</p>
    <label class="bedtime">
        <input type="hidden" name="guide_voice" value="0">
        <input name="guide_voice" type="checkbox" value="1" <?= ($fields['guide_voice']??1)?'checked':'' ?>>
        <?= $english?'Mochi’s voice':'Voz de Mochi' ?>
    </label>
    <p><?= $english?'Hear greetings, hints and instructions. You can still use the microphone, play music and watch videos with sound.':'Activa los saludos, las pistas y las indicaciones. El micrófono, la música y el sonido de los videos se controlan por separado.' ?></p>
    <label class="bedtime"><input name="microphone" type="checkbox" value="1" <?= ($fields['microphone']??0)?'checked':'' ?>> Activar micrófono</label>
    <p><strong>Que su voz mueva el juego</strong><br>Mochi usa el micrófono solo en el turno de hablar y solo para saber si hubo voz. No grabamos, no guardamos y no enviamos el audio. Puedes apagarlo cuando quieras.</p>
    <label>Color de su espacio
        <select name="color">
            <?php foreach (['blue'=>'Azul','lavender'=>'Lavanda','coral'=>'Coral','sage'=>'Salvia'] as $key=>$text): ?>
                <option value="<?= $key ?>" <?= ($fields['color']??'blue')===$key?'selected':'' ?>><?= $text ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>¿A quién llama en «Mi familia»?
        <input name="family_word" list="family-names" value="<?= $esc($fields['family_word']??'papá') ?>" maxlength="20" required>
    </label>
    <datalist id="family-names"><option value="papá"><option value="mamá"><option value="abuelo"><option value="abuela"></datalist>
    <label>Escritura
        <select name="writing_level">
            <?php foreach (['Completar la letra','Ordenar letras','Escribir la palabra'] as $i=>$level): ?>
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
    <label class="bedtime"><input name="bedtime_music" type="checkbox" value="1" <?= ($fields['bedtime_music']??1)?'checked':'' ?>> Música de fondo</label>
    <label class="bedtime"><input name="bedtime" type="checkbox" value="1" <?= ($fields['bedtime']??1)?'checked':'' ?>> Cuento antes de dormir</label>
</div>
