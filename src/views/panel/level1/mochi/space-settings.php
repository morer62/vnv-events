<?php
use App\Services\{MochiActivities,MochiGameLevels,MochiParentService};
$language=empty($plan['both'])?$p['language']:'both';
$languages=['es'=>$t('Español','Spanish'),'en'=>$t('Inglés','English'),'both'=>$t('Los dos','Both')];
$settings=[
    'name'=>[$t('Nombre y personaje','Name and character'),$name,'dar'],
    'language'=>[$t('Idioma de Mochi','Mochi’s language'),$languages[$language],'otro'],
    'time'=>[$t('Tiempo','Time'),!empty($plan['enabled'])?$t('Límites de tiempo','Time limits'):$t('Sin límite','No limit'),'hor'],
    'games'=>[$t('Niveles de los juegos','Game levels'),$t('Volver al nivel 1 uno, varios o todos','Move one, some or all back to level 1'),'ava'],
    'access'=>[$t('Usuario y contraseña','Username and password'),$esc($p['username']),'aju'],
    'preferences'=>[$t('Voz y aprendizaje','Voice and learning'),$t('Voz de Mochi, micrófono y lectura','Mochi’s voice, microphone and reading'),'hab'],
];
if ($detail!=='' && !isset($settings[$detail])) { http_response_code(404);exit; }
$heading($detail?$settings[$detail][0]:$sections['settings'][0],'','aju','#E6E1D5');
?>
<?php if (!$detail): ?>
    <div class="car">
        <?php foreach ($settings as $key=>[$title,$hint,$symbol]) $row($path('settings',$id,$key),$title,$hint,$symbol); ?>
    </div>
    <button class="btn b" data-confirm="delete-profile"><?= $t('Eliminar el perfil','Delete profile') ?></button>
    <dialog id="delete-profile">
        <h2><?= $t('¿Eliminar el perfil de ','Delete the profile of ') ?><?= $name ?>?</h2>
        <p><?= $t('Se borran su avance, sus dibujos y sus fotos.','This erases their progress, drawings and photos.') ?></p>
        <form method="post" action="<?= $panelForm ?>">
            <?= $fieldsFor('delete-profile',$id) ?>
            <label><?= $t('Tu contraseña','Your password') ?><input required type="password" autocomplete="current-password" name="password"></label>
            <button class="btn r"><?= $t('Sí, eliminar','Yes, delete') ?></button>
            <button type="button" class="btn b" data-cancel><?= $t('Dejarlo como está','Leave it as is') ?></button>
        </form>
    </dialog>
<?php elseif ($detail==='games'): ?>
    <?php $games=MochiGameLevels::NAMES; $levels=new MochiActivities($db); $saved=$gameLevels->resets($id); ?>
    <p class="data-note"><?= $t('Marca los que quieras volver al nivel 1. Conserva las estrellas y los amigos.','Check the ones to move back to level 1. Stars and friends stay.') ?></p>
    <form method="post" action="<?= $panelForm ?>" id="levels">
        <?= $fieldsFor('reset-level',$id) ?>
        <button type="button" class="btn b" id="all-games" data-clear="<?= $t('Quitar todos','Clear all') ?>"><?= $t('Marcar todos','Select all') ?></button>
        <div class="jue">
        <?php foreach ($games as $key=>$titles): ?>
            <label class="li"><input type="checkbox" name="games[]" value="<?= $key ?>"><span class="tx"><strong><?= $esc($titles[$lang]) ?></strong><small><?= $t('Nivel','Level') ?> <?= $levels->map($id,$key)['n'] ?></small></span></label>
        <?php endforeach ?>
        </div>
        <div class="pie" hidden><button type="button" class="btn" data-confirm="reset"><?= $t('Volver al nivel 1','Back to level 1') ?> (<span id="count">0</span>)</button></div>
        <dialog id="reset">
            <h2><?= $t('¿Volver al nivel 1?','Move back to level 1?') ?></h2>
            <p><?= $name ?> <?= $t('conserva las estrellas y los amigos.','keeps the stars and friends.') ?></p>
            <button class="btn"><?= $t('Sí, volver al nivel 1','Yes, back to level 1') ?></button>
            <button type="button" class="btn b" data-cancel><?= $t('Dejarlo como está','Leave it as is') ?></button>
        </dialog>
    </form>
    <?php if ($saved): ?>
        <form method="post" action="<?= $panelForm ?>"><?= $fieldsFor('undo-level',$id) ?>
            <?php foreach (array_keys($saved) as $key): ?><input type="hidden" name="games[]" value="<?= $esc($key) ?>"><?php endforeach ?>
            <button class="btn b"><?= $t('Deshacer','Undo') ?></button>
        </form>
    <?php endif ?>
    <?php $en=$panelEnglish; require __DIR__.'/challenges.php' ?>
<?php else: ?>
    <div class="car">
    <?php $startForm('space-setting',$detail) ?>
        <?php if ($detail==='name'): ?>
            <label><?= $t('Nombre o apodo','Name or nickname') ?><input name="display_name" value="<?= $name ?>" required maxlength="80"></label>
            <h2><?= $t('Su personaje','Their character') ?></h2>
            <div class="op">
                <?php foreach (MochiParentService::AVATARS as $key=>$title): ?>
                    <button type="button" data-field="avatar" data-value="<?= $key ?>" aria-pressed="<?= $key===$p['avatar']?'true':'false' ?>" aria-label="<?= $esc($t($title,$key)) ?>"><?= $avatar(['avatar'=>$key]) ?></button>
                <?php endforeach ?>
            </div>
        <?php elseif ($detail==='language'): ?>
            <?php $choice('language',$languages,$language) ?>
            <p class="gris"><?= $t('Con «Los dos», ','With “Both”, ') ?><?= $name ?><?= $t(' puede cambiar cuando quiera.',' can switch anytime.') ?></p>
        <?php elseif ($detail==='time'): ?>
            <?php $toggle('plan[enabled]',!empty($plan['enabled']),$t('Límites de tiempo','Time limits'),$t('Tú eliges los minutos.','You choose the minutes.')) ?>
            <div data-limits <?= empty($plan['enabled'])?'hidden':'' ?>>
                <h2><?= $t('Máximo por día','Daily maximum') ?></h2>
                <?php $choice('plan[maximum]',[0=>$t('Sin límite','No limit'),30=>'30 min',45=>'45 min',60=>$t('1 hora','1 hour'),90=>$t('1 hora y media','1.5 hours'),120=>$t('2 horas','2 hours')],$plan['maximum']??0) ?>
                <h2><?= $t('Descansar cada','Take a break every') ?></h2>
                <?php $choice('plan[break]',[15=>'15 min',20=>'20 min',30=>'30 min',0=>$t('Sin descanso','No breaks')],$plan['break']??0) ?>
                <p><?= $t('Termina su nivel y Mochi le propone moverse un rato.','They finish the level, then Mochi suggests moving around.') ?></p>
                <h2><?= $t('Minutos de cada parte','Minutes for each part') ?></h2>
                <?php foreach (['games'=>$t('Aventuras','Adventures'),'videos'=>'Videos','stories'=>$t('Cuentacuentos','Story Time'),'studio'=>$t('Mi taller','My Studio')] as $key=>$title): ?>
                    <h3><?= $title ?></h3>
                    <?php $choice("plan[weekdays][$key]",[0=>$t('Sin límite','No limit'),10=>'10',15=>'15',20=>'20',30=>'30',45=>'45',60=>'60'],$plan['weekdays'][$key]??0) ?>
                <?php endforeach ?>
                <?php $toggle('plan[earn]',!empty($plan['earn']),$t('Ganar tiempo aprendiendo','Earn time by learning'),$t('Cada 5 palabras o 5 ejercicios suman 5 minutos de Aventuras, sin pasar el máximo del día.','Every 5 words or 5 exercises add 5 minutes of Adventures, up to the daily maximum.')) ?>
                <p><?= $t('Hora de hablar no gasta tiempo','Talk Time doesn’t use up time') ?></p>
            </div>
        <?php elseif ($detail==='access'): ?>
            <label><?= $t('Usuario','Username') ?><input required name="username" value="<?= $esc($p['username']) ?>" autocomplete="off" minlength="3" maxlength="40" pattern="[a-zA-Z0-9._\-]{3,40}"></label>
            <label><?= $t('Cambiar su contraseña','Change their password') ?><input type="password" name="child_password" autocomplete="new-password" minlength="4" maxlength="72"></label>
        <?php elseif ($detail==='preferences'): ?>
            <p><?= $t('La voz de Mochi está hecha con inteligencia artificial.','Mochi’s voice is made with artificial intelligence.') ?></p>
            <?php $fields=$p; $preferences=true; require __DIR__.'/child-fields.php' ?>
            <input type="hidden" name="username" value="<?= $esc($p['username']) ?>">
            <input type="hidden" name="language" value="<?= $p['language'] ?>">
            <div class="fields">
                <?php foreach (['brightness'=>$t('Brillo','Brightness'),'motion'=>$t('Movimiento','Motion'),'hint_fade_after'=>$t('Aciertos antes de reducir las pistas','Correct answers before reducing hints')] as $field=>$caption): ?>
                    <label><?= $caption ?><input type="number" name="<?= $field ?>" value="<?= (int)$p[$field] ?>" required min="<?= $field==='brightness'?20:($field==='motion'?0:2) ?>" max="<?= $field==='hint_fade_after'?12:100 ?>"></label>
                <?php endforeach ?>
                <label><?= $t('Etapa de aprendizaje','Learning stage') ?><select name="step"><?php foreach (['M1','M2','M3'] as $step): ?><option <?= $step===$p['step']?'selected':'' ?>><?= $step ?></option><?php endforeach ?></select></label>
            </div>
        <?php endif ?>
    </form>
    <?php if ($detail==='time' && !empty($plan['enabled'])): ?>
        <form method="post" data-save action="<?= $panelForm ?>"><?= $fieldsFor('extra-time',$id) ?><button class="btn b"><?= $t('+15 minutos hoy','+15 minutes today') ?></button></form>
    <?php endif ?>
    </div>
<?php endif ?>
