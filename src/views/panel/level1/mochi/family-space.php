<?php
use App\Services\{MochiActivities,MochiAlbum,MochiFamilySpace,MochiGameLevels,MochiParentService,MochiPlaySite,MochiProgress,MochiTimeService};

$db=(new \App\Repositories\Connection())->pdo();
$space=new MochiFamilySpace($db);
$stats=new MochiProgress($db);
$album=new MochiAlbum($db);
$t=$panelText;
$lang=(int)$panelEnglish;
$section=(string)($_GET['space']??'');
$detail=(string)($_GET['detail']??'');
$id=(int)($_GET['profile']??0);
$profilesById=array_column($profiles,null,'id');
$p=$profilesById[$id]??null;
$sections=[
    'path'=>[$t('Su camino en Mochi','Their path in Mochi'),'ava','#F6C94A'],
    'progress'=>[$t('Cómo va','How it’s going'),'ava','#DCEBE1'],
    'talk'=>[$t('Hora de hablar','Talk Time'),'hab','#F6B8A6'],
    'routines'=>[$t('Horarios','Routines'),'hor','#A9D0EA'],
    'science'=>[$t('Ciencias','Science'),'cie','#BFE2F5'],
    'creations'=>[$t('Sus creaciones','Creations'),'cre','#C9BDEB'],
    'videos'=>['Videos','vid','#F6D88A'],
    'settings'=>[$t('Ajustes','Settings'),'aju','#E6E1D5'],
];
$pages=['','add','account','child',...array_keys($sections)];
$needsChild=$section==='child'||isset($sections[$section]);
if (!in_array($section,$pages,true) || ($needsChild && !$p) || ($id && !$p)) {
    http_response_code(404);
    exit;
}
if ($needsChild) $family->child($ownerId,$id);
$path=static function (string $page='',int $child=0,string $item='',array $params=[]) use ($url,$videoLanguage): string {
    $query=['lang'=>$videoLanguage,'space'=>$page];
    if ($child) $query['profile']=$child;
    if ($item!=='') $query['detail']=$item;
    return $url('panel/mochi?'.http_build_query($query+$params));
};
$root=$path();
$childLink=$path('child',$id);
$sectionLink=$path($section,$id);
$kids=$t('Mis hijos','My kids');
$name=$p?$esc($p['display_name']):'';
$back=$detail!==''?($section==='progress'?$path('progress',$id,'',['day'=>$_GET['day']??\App\Services\MochiTimeService::day(time())]):$sectionLink):($needsChild && $section!=='child'?$childLink:$root);
$backName=$detail!==''?($sections[$section][0]??$t('Mi cuenta','My account')):($needsChild && $section!=='child'?$name:$kids);
$avatar=static fn(array $row):string=>'<span class="av"><img src="'.$url('mochi/art/'.$row['avatar'].'.webp').'" alt=""></span>';
$iconHtml=static fn(string $key):string=>'<span data-icon="'.$key.'" aria-hidden="true"></span>';
$heading=static function (string $title,string $hint='',string $icon='',string $color='#DCEBE1') use ($iconHtml): void {
    echo '<div class="tit">'.($icon?'<span class="d" style="background:'.$color.'">'.$iconHtml($icon).'</span>':'').'<div><h1>'.$title.'</h1>'.($hint?'<p>'.$hint.'</p>':'').'</div></div>';
};
$row=static function (string $link,string $label,string $hint='',string $icon='aju') use ($iconHtml): void {
    echo '<a class="li" href="'.$link.'"><span class="ic">'.$iconHtml($icon).'</span><span class="tx"><strong>'.$label.'</strong><small>'.$hint.'</small></span>'.$iconHtml('next').'</a>';
};
$fieldsFor=static fn(string $action,int $child=0):string=>'<input type="hidden" name="csrf" value="'.$esc($csrf).'"><input type="hidden" name="profile_id" value="'.$child.'"><input type="hidden" name="action" value="'.$action.'">';
$startForm=static function(string $action,string $setting='') use ($fieldsFor,$panelForm,$id):void {
    echo '<form method="post" data-save action="'.$panelForm.'">'.$fieldsFor($action,$id);
    if ($setting) echo '<input type="hidden" name="setting" value="'.$setting.'">';
};
$choice=static function(string $field,array $labels,string|int $current) use ($esc):void {
    echo '<div class="op" role="group">';
    foreach ($labels as $value=>$label) {
        echo '<button type="button" data-field="'.$esc($field).'" data-value="'.$esc($value).'" aria-pressed="'.((string)$current===(string)$value?'true':'false').'">'.$esc($label).'</button>';
    }
    echo '</div>';
};
$toggle=static function(string $field,bool $enabled,string $label,string $hint='') use ($esc):void {
    echo '<div class="li"><span class="tx"><strong>'.$label.'</strong><small>'.$hint.'</small></span><button type="button" role="switch" class="sw" aria-checked="'.($enabled?'true':'false').'" aria-label="'.$esc($label).'" data-field="'.$esc($field).'"></button></div>';
};
$learning=new \App\Services\MochiPath($db);
$pathLabel=static fn(array $progress):string=>$t('Nivel','Level').' '.$progress['level'].' '.$t('de','of').' 10 · '.$progress['percent'].'%';
if ($p) {
    $journey=$learning->progress($id);
    $pathCard=static function () use ($journey,$id,$path,$pathLabel,$lang):void {
        $title=\App\Services\MochiPath::curriculum()['N'][$journey['level']-1]['m'][$lang];
        echo '<a class="path-card" href="'.$path('path',$id).'"><span>'.$pathLabel($journey).'</span><strong>'.$title.'</strong><i><u style="width:'.$journey['percent'].'%"></u></i></a>';
    };
    $plan=json_decode($p['time_plan'],true,512,JSON_THROW_ON_ERROR);
    $metrics=$stats->summary($ownerId,$id);
    $creations=$album->items($id);
    $options=$library->options($id);
    $catalog=$library->catalog($ownerId);
    $approved=count(array_intersect_key($catalog,array_filter($options,static fn($v)=>$v['enabled'])));
    if (in_array($section,['talk','child'],true)) {
        $episodes=$library->weekly($id,[]);
        foreach ($episodes as &$episode) {
            if ($episode['id']==='episode-10') $episode['words'][(int)($p['language']==='en')][0]=\App\Services\MochiFamilyVideos::familyWord($p['family_word'],$p['language']);
        }
        unset($episode);
        $talk=(new \App\Services\MochiTalk($db))->today($id,$p['language'],$episodes,$library->familyForChild($ownerId,$options),true);
    }
    if (in_array($section,['routines','child'],true)) $routines=(new \App\Services\MochiRoutines($db))->list($id);
    if (in_array($section,['science','child'],true)) $science=$workshop->open($id);
    $minutes=$metrics['today']['minutes'];
}
header('Cache-Control: private, no-store');
if ($section==='child') header('Permissions-Policy: camera=(), microphone=(self), geolocation=()');
?>
<!doctype html>
<html lang="<?= $videoLanguage ?>">
<head>
    <?php require dirname(__DIR__,3).'/mochi-pwa.php'; ?>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
    <meta name="robots" content="noindex,nofollow">
    <title>Mochi · <?= $sections[$section][0]??$kids ?></title>
    <?php if ($section==='videos'): ?>
        <link rel="stylesheet" href="<?= $url('mochi/family-videos.css?v=collections-1') ?>">
        <script defer src="<?= $url('mochi/family-videos.js?v=collections-1') ?>"></script>
    <?php endif ?>
    <?php $voiceAssets=\App\Services\MochiVoiceChoice::assets(); ?>
    <script defer src="<?= $url('mochi/voz.js?v=voice-3&voice='.$voiceAssets['voice']) ?>"></script>
    <link rel="stylesheet" href="<?= $url('mochi/family-space.css?v=collections-1') ?>">
    <?php if ($section==='creations'): ?><script defer src="<?= $url('mochi/dj.js?v=space-3') ?>"></script><?php endif ?>
    <script defer src="<?= $url('mochi/space-icons.js?v=3') ?>"></script>
    <?php if ($section==='routines'): ?>
        <link rel="stylesheet" href="<?= $url('mochi/routines.css?v=space-3') ?>">
        <script defer src="<?= $url('mochi/routines.js?v=space-4') ?>"></script>
    <?php endif ?>
    <script defer src="<?= $url('mochi/talk-vault.js?v=space-4') ?>"></script>
    <script defer src="<?= $url('mochi/'.$voiceAssets['guide'].'?v=marin-1') ?>"></script>
    <script defer src="<?= $url('mochi/guide.js?v=voice-2') ?>"></script>
    <?php if ($section==='child'): ?><script defer src="<?= $url('mochi/listen.js?v=setup-1') ?>"></script><?php endif ?>
    <script defer src="<?= $url('mochi/family-space.js?v=marin-1') ?>"></script>
</head>
<body class="space" data-voice-remove="<?= $esc($_SESSION['mochi_voice_delete']??'') ?>" data-saved="<?= $t('Guardado','Saved') ?>" data-failed="<?= $t('No se pudo guardar. Revisa los datos e inténtalo de nuevo.','Could not save. Check the details and try again.') ?>">
<?php unset($_SESSION['mochi_voice_delete']); ?>
<header><div>
    <?php if ($section===''): ?>
        <span class="logo"><img src="<?= $url('mochi/art/wave.webp') ?>" alt="">Mochi</span>
    <?php else: ?>
        <a class="vol" href="<?= $back ?>"><?= $iconHtml('back') ?><span><?= $backName ?></span></a>
    <?php endif ?>
    <?php if ($section!=='account'): ?><a class="yo" href="<?= $path('account') ?>"><?= $iconHtml('account') ?><?= $t('Mi cuenta','My account') ?></a><?php endif ?>
</div></header>
<?php if ($needsChild && $section!=='child'): ?>
<nav class="mig" aria-label="<?= $t('Ubicación','Location') ?>">
    <a href="<?= $root ?>"><?= $kids ?></a> › <a href="<?= $childLink ?>"><?= $name ?></a> › <a href="<?= $sectionLink ?>"><?= $sections[$section][0] ?></a>
</nav>
<?php endif ?>
<main id="profiles">
    <div role="status" id="space-status" class="avi"><?= $esc($notice) ?></div>
    <?php if ($section===''): ?>
        <?php $heading($kids,$t('Entra desde la tableta de tu hijo y elige su perfil para probar la voz y el micrófono.','Sign in on your child’s tablet and choose their profile to test sound and microphone.')) ?>
        <div class="nin">
        <?php foreach ($profiles as $child):
            $summary=$stats->summary($ownerId,(int)$child['id']);
            $words=$learning->ladder((int)$child['id'])['counts'][0];
        ?>
            <a class="profile" href="<?= $path('child',(int)$child['id']) ?>"><?= $avatar($child) ?>
                <strong><?= $esc($child['display_name']) ?></strong>
                <span class="dato"><?= $pathLabel($learning->progress((int)$child['id'])) ?></span>
                <span class="dato"><?= $t('Hoy','Today') ?>: <?= $summary['today']['minutes'] ?> min · <?= $words ?> <?= $t('palabras comprobadas','words checked') ?></span>
            </a>
        <?php endforeach ?>
            <a class="mas" href="<?= $path('add') ?>">+ <?= $t('Agregar un niño','Add a child') ?></a>
        </div>
        <?php if ($admin): ?><a class="li" href="<?= $panel ?>"><?= $t('Administración','Administration') ?></a><?php endif ?>
    <?php elseif ($section==='add'): ?>
        <?php $heading($t('Agregar un niño','Add a child')) ?>
        <div class="car">
            <form method="post" action="<?= $panelForm ?>" class="create">
                <?= $fieldsFor('create') ?>
                <label><?= $t('Nombre o apodo','Name or nickname') ?><input name="display_name" required maxlength="80"></label>
                <label><?= $t('Idioma de Mochi','Mochi’s language') ?>
                    <select name="language"><option value="es"><?= $t('Español','Spanish') ?></option><option value="en" <?= $panelEnglish?'selected':'' ?>><?= $t('Inglés','English') ?></option></select>
                </label>
                <?php $fields=[]; require __DIR__.'/child-fields.php' ?>
                <button class="btn" name="action" value="create"><?= $t('Crear perfil','Create profile') ?></button>
            </form>
        </div>
    <?php elseif ($section==='child'): ?>
        <div class="tit"><?= $avatar($p) ?><div><h1><?= $name ?></h1><p><?= $t('¿Qué quieres ver?','What would you like to see?') ?></p></div></div>
        <?php
        $pause=(new \App\Services\MochiRoutines($db))->pause($id);
        $caregivers=\App\Services\MochiRoutines::CAREGIVERS;
        $choices=[
            'diaper'=>$t('Hora de cambiar el pañal','Time for a diaper change'),
            'meal'=>$t('Hora de comer','Time to eat'),
            'bath'=>$t('Hora del baño','Bath time'),
            'bed'=>$t('Hora de dormir','Bedtime'),
            'toys'=>$t('Recoger los juguetes','Put toys away'),
            'pee-boy'=>$t('Hacer pipí · niño','Potty time · boy'),
            'poop-boy'=>$t('Hacer popó · niño','Poop time · boy'),
            'pee-girl'=>$t('Hacer pipí · niña','Potty time · girl'),
            'poop-girl'=>$t('Hacer popó · niña','Poop time · girl'),
            'park'=>$t('Ir al parque','Go to the park'),
            'walk'=>$t('Salir a pasear','Go for a walk'),
            'pool'=>$t('Ir a la piscina','Go to the pool'),
            'school'=>$t('Ir al colegio','Go to school'),
            'break'=>$t('Vamos a descansar','Let’s take a break'),
        ];
        ?>
        <button type="button" class="tablet-link" data-confirm="tablet-setup" aria-haspopup="dialog">
            <?= $t('Prepara esta tableta','Set up this tablet') ?> <span aria-hidden="true">›</span>
        </button>
        <dialog id="tablet-setup" class="car sound-setup" data-language="<?= $esc($p['language']) ?>" aria-labelledby="sound-title">
            <button type="button" class="close-setup" aria-label="<?= $t('Cerrar','Close') ?>" autofocus>×</button>
            <h2 id="sound-title"><?= $t('Prepara esta tableta','Set up this tablet') ?></h2>
            <p><?= $t('Inicia sesión con tu cuenta en la tableta de tu hijo. Prueba el sonido y el micrófono aquí antes de darle la tableta.','Sign in with your account on your child’s tablet. Check sound and microphone here before handing it over.') ?></p>
            <?php $startForm('space-setting','sound') ?>
                <label class="bedtime"><input type="hidden" name="guide_voice" value="0"><input type="checkbox" name="guide_voice" value="1" <?= $p['guide_voice']?'checked':'' ?>> <?= $t('Voz de Mochi','Mochi’s voice') ?></label>
                <button type="button" class="btn b" data-listen><?= $t('Escuchar a Mochi','Hear Mochi') ?></button>
                <label class="bedtime"><input type="checkbox" name="microphone" value="1" <?= $p['microphone']?'checked':'' ?>> <?= $t('Usar el micrófono en juegos y Hora de hablar','Use the microphone in games and Talk Time') ?></label>
                <p><?= $t('Toca «Probar micrófono» y elige «Permitir» si el navegador lo pide. Di «Hola, Mochi». Esta prueba no graba ni envía audio.','Tap “Test microphone” and choose “Allow” if prompted. Say “Hello, Mochi”. This check never records or sends audio.') ?></p>
                <button type="button" class="btn b" data-test-mic><?= $t('Probar micrófono','Test microphone') ?></button>
                <div role="status" aria-live="polite" data-sound-result></div>
                <noscript><button class="btn"><?= $t('Guardar','Save') ?></button></noscript>
            </form>
            <div role="status" data-save-result></div>
            <button type="button" class="btn" data-finish-setup><?= $t('Listo','Done') ?></button>
        </dialog>
        <section class="car family-pause" aria-labelledby="pause-title">
            <h2 id="pause-title"><?= $t('Pausa de Mochi','Pause Mochi') ?></h2>
            <form method="post" action="<?= $panelForm ?>">
                <?= $fieldsFor('space-pause',$id) ?>
                <?php if ($pause): ?>
                    <p><strong><?= $t('Pausa activa','Paused') ?></strong> · <?= $esc($choices[$pause['preset']]??$pause['message']) ?></p>
                    <?php if (isset($caregivers[$pause['caregiver']??''])): ?>
                        <p><?= $t('Con','With') ?> <?= $esc($caregivers[$pause['caregiver']][$lang]) ?></p>
                    <?php endif ?>
                    <input type="hidden" name="pause_id" value="<?= $esc($pause['id']) ?>">
                    <button class="btn" name="command" value="resume"><?= $t('Reanudar Mochi','Resume Mochi') ?></button>
                <?php else: ?>
                    <p><?= $t('Mochi se detendrá hasta que tú lo reanudes.','Mochi will pause until you resume it.') ?></p>
                    <label><?= $t('¿A quién debe mencionar Mochi?', 'Who should Mochi mention?') ?>
                        <select name="caregiver" required>
                            <?php foreach ($caregivers as $key=>$names): ?>
                                <option value="<?= $key ?>" <?= $key==='mom'?'selected':'' ?>><?= $esc($names[$lang]) ?></option>
                            <?php endforeach ?>
                        </select>
                    </label>
                    <label><?= $t('Elige un aviso','Choose a message') ?>
                        <select name="preset">
                            <?php foreach ($choices as $key=>$label): ?>
                                <option value="<?= $key ?>"><?= $esc($label) ?></option>
                            <?php endforeach ?>
                        </select>
                    </label>
                    <label class="pause-option"><input type="checkbox" name="clip" value="1">
                        <?= $t('Mostrar el video del aviso (máximo dos veces)','Show the routine video (twice at most)') ?>
                    </label>
                    <label><?= $t('O escribe tu propio mensaje','Or write your own message') ?>
                        <input name="message" maxlength="120" autocomplete="off" placeholder="<?= $t('¡Vamos a la mesa!','Let’s go to the table!') ?>">
                    </label>
                    <small><?= $t('Si escribes un mensaje, se enviará solo el texto.','A custom message replaces the preset and its video.') ?></small>
                    <button class="btn" name="command" value="pause"><?= $t('Enviar y pausar','Send and pause') ?></button>
                <?php endif ?>
            </form>
        </section>
        <?php
        $pathCard();
        $subtitles=[
            'progress'=>$t('Hoy','Today').': '.$minutes.' min',
            'talk'=>count(array_filter($talk['words'],static fn($w)=>$w['done'])).' '.$t('de','of').' '.count($talk['words']).' '.$t('palabras','words'),
            'routines'=>count(array_filter($routines,static fn($r)=>$r['on'])).' '.$t('activos','on'),
            'science'=>count((array)$science['runs']).' '.$t('proyectos','projects'),
            'creations'=>count($creations).' '.$t('creaciones','creations'),
            'videos'=>$approved.' '.$t('videos','videos').' · '.$t('Biblioteca y colecciones','Library and collections'),
            'settings'=>$t('Tiempo, juegos, idioma','Time, games, language'),
        ];
        ?>
        <div class="fic">
            <?php foreach ($sections as $key=>[$label,$symbol,$color]): if ($key==='path') continue; ?>
                <a href="<?= $path($key,$id) ?>" data-section="<?= $key ?>" style="background:<?= $color ?>"><?= $iconHtml($symbol) ?><strong><?= $label ?></strong><small><?= $esc($subtitles[$key]) ?></small></a>
            <?php endforeach ?>
            <a href="#handoff" data-confirm="handoff" style="background:var(--verde);color:white"><?= $iconHtml('dar') ?><strong><?= $t('Darle la tableta','Hand it over') ?></strong><small><?= $t('Abre su espacio','Opens their space') ?></small></a>
        </div>
        <dialog id="handoff">
            <h2><?= $t('¿Le das la tableta a ','Hand the tablet to ') ?><?= $name ?>?</h2>
            <p><?= $t('Tu sesión se cierra aquí y se abre su espacio. Para salir de ahí hace falta tu contraseña.','You’ll be signed out here and their space opens. Leaving it requires your password.') ?></p>
            <form method="post" action="<?= $panelForm ?>">
                <?= $fieldsFor('solo',$id) ?>
                <button class="btn"><?= $t('Sí, darle la tableta','Yes, hand it over') ?></button>
                <button type="button" class="btn b" data-cancel><?= $t('Dejarlo como está','Leave it as is') ?></button>
            </form>
        </dialog>
    <?php elseif ($section==='account'): ?>
        <?php $heading($t('Mi cuenta','My account')) ?>
        <div class="car">
            <h2><?= $t('Mi idioma','My language') ?></h2>
            <div class="op"><a class="btn <?= $panelEnglish?'b':'' ?>" href="<?= $panel ?>?space=account&amp;lang=es">Español</a><a class="btn <?= $panelEnglish?'':'b' ?>" href="<?= $panel ?>?space=account&amp;lang=en">English</a></div>
        </div>
        <?php if ($detail===''): ?>
        <div class="car">
            <?php $row($path('account',0,'alerts'),$t('Avisos por correo','Email alerts'),$t('Recordatorios de ciencias','Science reminders'),'otro') ?>
            <?php $row($url('login?password=1&lang='.$videoLanguage),$t('Cambiar mi contraseña','Change my password')) ?>
            <?php $row($url('logout?lang='.$videoLanguage),$t('Cerrar sesión','Sign out')) ?>
        </div>
        <?php endif ?>
        <?php if ($detail==='alerts'): foreach ($profiles as $child):
            $cid=(int)$child['id'];
            $settings=$workshop->report($cid)['settings'];
        ?>
            <div class="car"><?php $startForm('workshop-settings') ?>
                <input type="hidden" name="profile_id" value="<?= $cid ?>">
                <input type="hidden" name="comments" value="<?= (int)$settings['comments'] ?>">
                <?php $toggle('reminders',(bool)$settings['reminders'],$esc($child['display_name']),$t('Recordatorios de ciencias','Science reminders')) ?>
            </form></div>
        <?php endforeach; endif ?>
        <?php if (is_file(dirname(__DIR__,3).'/public/auth/login/mochi-info-links.php')) require dirname(__DIR__,3).'/public/auth/login/mochi-info-links.php'; ?>
    <?php else: ?>
        <?php require __DIR__.'/space-'.$section.'.php' ?>
    <?php endif ?>
</main>
</body>
</html>
