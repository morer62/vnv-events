<?php

use App\Services\MochiLesson;
use App\Services\MochiFamilyService;
use App\Services\MochiPairingService;
use App\Services\MochiParentService;
use App\Services\MochiPlaySite;
use App\Services\MochiPlayEngine;
use App\Services\MochiTimeService;
use App\Utils\SiteContext;

$user = MochiPlaySite::requireAdmin();
$ownerId = MochiPlaySite::adultId($user);
$families = MochiFamilyService::enabled();
$videoLanguage = \App\Services\MochiHome::language();
$panelEnglish = $videoLanguage === 'en';
if (isset($_GET['lang']) && !isset($_GET['family_video'])) \App\Services\MochiHome::rememberLanguage($videoLanguage);
$panelText = static fn(string $es, string $en): string => $panelEnglish ? $en : $es;
$admin = $families && $user->getLevel() === 1;
$family = $families ? new MochiFamilyService() : null;
$service = new MochiParentService();
$csrf = MochiPlaySite::csrf();
$esc = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$url = static fn(string $path): string => $esc(MochiPlaySite::path($path));
$panel = $url('panel/mochi');
$inSpace=$families && (!$admin || isset($_GET['space']));
$panelForm = $panel.'?lang='.$videoLanguage.($inSpace?'&amp;space=':'');
$autosave=$inSpace && ($_SERVER['HTTP_X_MOCHI_SAVE']??'')==='1';
if ($families) {
    $library=new \App\Services\MochiFamilyVideos((new \App\Repositories\Connection())->pdo());

    $gameLevels=new \App\Services\MochiGameLevels((new \App\Repositories\Connection())->pdo());
    $workshop=new \App\Services\MochiWorkshop((new \App\Repositories\Connection())->pdo());
    if (isset($_GET['science_photo'])) {
        $profile=(int)($_GET['profile']??0);
        $family->child($ownerId,$profile);
        $workshop->photo($profile,(int)$_GET['science_photo']);
    }
    if (isset($_GET['family_video'])) {
        require __DIR__.'/family-video-api.php';
        exit;
    }
}
if ($families && isset($_GET['drawing_data'])) {
    $profile=(int)($_GET['profile']??0);
    $family->child($ownerId,$profile);
    $db=(new \App\Repositories\Connection())->pdo();
    $drawing=(new \App\Services\MochiDrawings($db))->read($profile,(string)$_GET['drawing_data']);
    $templates=(new \App\Services\MochiDrawingTemplates($db))->all();
    header('Cache-Control: private, no-store');
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['drawing'=>$drawing,'templates'=>$templates],JSON_THROW_ON_ERROR);
    exit;
}
if ($families && isset($_GET['creation'])) {
    (new \App\Services\MochiAlbum((new \App\Repositories\Connection())->pdo()))->display($ownerId,(int)$_GET['profile'],(int)$_GET['creation'],true);
}
$notice = $_SESSION['mochi_parent_notice'] ?? '';
unset($_SESSION['mochi_parent_notice']);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    MochiPlaySite::requireCsrf($_POST['csrf'] ?? null);
    try {
        $action = (string)($_POST['action'] ?? '');
        $profileId = (int)($_POST['profile_id'] ?? 0);
        if ($admin && !$inSpace && $action==='choose-voice') {
            \App\Services\MochiVoiceChoice::request($ownerId,(string)($_POST['voice']??''));
            $notice=$panelText('Selección guardada.','Selection saved.');
        } elseif ($inSpace && $action==='space-pause') {
            (new \App\Services\MochiRoutines((new \App\Repositories\Connection())->pdo()))->setPause($ownerId,$profileId,$_POST);
            $notice=($_POST['command']??'')==='pause'?$panelText('Pausa activada.','Pause activated.'):$panelText('Mochi puede continuar.','Mochi can continue.');
        } elseif ($inSpace && $action==='space-path') {
            (new \App\Services\MochiPath((new \App\Repositories\Connection())->pdo()))->parent($ownerId,$profileId,$_POST);
            $notice=$panelText('Guardado','Saved');
        } elseif ($inSpace && $action==='diploma') {
            (new \App\Services\MochiProgress((new \App\Repositories\Connection())->pdo()))->pdf($ownerId,$profileId,$videoLanguage,true);
        } elseif ($inSpace && $action==='space-talk') {
            (new \App\Services\MochiTalk((new \App\Repositories\Connection())->pdo()))->save($ownerId,$profileId,$_POST);
            $notice=$panelText('Guardado','Saved');
        } elseif ($inSpace && $action==='space-routine') {
            $routineId=(new \App\Services\MochiRoutines((new \App\Repositories\Connection())->pdo()))->save($ownerId,$profileId,$_POST);
            $notice=$panelText('Guardado','Saved');
        } elseif ($inSpace && $action==='space-science') {
            $family->child($ownerId,$profileId);
            $op=(string)($_POST['operation']??'');
            if (!in_array($op,['start','steps','photo','note','finish','reopen','restart'],true)) throw new DomainException('Invalid action.');
            $data=['project'=>(string)($_POST['project']??''),'day'=>(int)($_POST['day']??0),
                'steps'=>json_encode(array_map('intval',$_POST['steps']??[])), 'observation'=>(string)($_POST['observation']??'')];
            $workshop->action($profileId,$op,$data);
            $notice=$panelText('Guardado','Saved');
        } elseif ($inSpace && $action==='space-setting') {
            (new \App\Services\MochiFamilySpace((new \App\Repositories\Connection())->pdo()))->update($ownerId,$profileId,$_POST);
            $notice=$panelText('Guardado','Saved');
        } elseif ($inSpace && $action==='delete-profile') {
            $family->child($ownerId,$profileId);
            $q=(new \App\Repositories\Connection())->pdo()->prepare('SELECT scope FROM mochi_talk_settings WHERE profile_id=?');
            $q->execute([$profileId]);
            $voiceScope=$q->fetchColumn();
            (new \App\Services\MochiFamilyDeletion((new \App\Repositories\Connection())->pdo()))->deleteProfile($ownerId,$profileId,(string)($_POST['password']??''));
            if ($voiceScope) $_SESSION['mochi_voice_delete']=$voiceScope;
            $notice=$panelText('Perfil eliminado.','Profile deleted.');
        } elseif ($families && in_array($action,['reset-level','undo-level'],true)) {
            $family->child($ownerId,$profileId);
            $game=$_POST['games']??(string)($_POST['game']??'');
            $change=$gameLevels->change($profileId,$game,$action==='undo-level');
            $en=$videoLanguage==='en';
            $name=is_array($game)?$panelText('Juegos','Games'):($game==='all'?($en?'All games':'Todos los juegos'):\App\Services\MochiGameLevels::NAMES[$game][(int)$en]);
            $notice=$en?"Done. {$name} is on level 1.":"Listo. {$name} está en el nivel 1.";
            if (is_array($game)) $notice=$panelText('Listo. Ya están en el nivel 1.','Done. They’re on level 1.');
            if ($game==='all') $notice=$en?'Done. All games are on level 1.':'Listo. Todos los juegos están en el nivel 1.';
            if ($change['pending']) $notice=$en?'The active game will return to level 1 when play ends.':'El juego activo volverá al nivel 1 al salir.';
            if ($action==='undo-level') $notice=$en?'Previous level restored.':'Nivel anterior restaurado.';
            $_SESSION['mochi_level_message'][$profileId]=$notice;
        } elseif ($families && $action==='profile-language') {
            $adultId=(int)($_POST['adult_id']??$ownerId);
            $family->setProfileLanguage($ownerId,$adultId,$profileId,(string)($_POST['language']??''));
            $notice=$panelText('Idioma del niño actualizado.','Child’s language updated.');
        } elseif ($admin && $action==='video-storage') {
            $library->setStorageLimit(isset($_POST['storage_limit_enabled']));
            $notice=$panelText('Ajuste de almacenamiento guardado.', 'Storage settings saved.');
        } elseif ($admin && $action==='add-science-project') {
            $workshop->addProject($_POST['project']??[]);
            $notice=$panelText('Proyecto guardado.','Project saved.');
        } elseif ($families && in_array($action,['workshop-settings','delete-science-photo'],true)) {
            $family->child($ownerId,$profileId);
            if ($action==='workshop-settings') $workshop->settings($profileId,$_POST);
            else $workshop->deletePhoto($profileId,(int)($_POST['photo_id']??0));
            $notice=$panelText('Cambios guardados.', 'Changes saved.');
        } elseif ($families && in_array($action,['pdf','review'],true)) {
            $stats=new \App\Services\MochiProgress((new \App\Repositories\Connection())->pdo());
            if ($action==='pdf') $stats->pdf($ownerId,$profileId,$videoLanguage);
            $stats->review($ownerId,$profileId,(string)$_POST['word'],(int)$_POST['result']);
            $notice=$panelText('Avance actualizado.', 'Progress updated.');
        } elseif ($action==='title-creation' && $families) {
            (new \App\Services\MochiDrawings((new \App\Repositories\Connection())->pdo()))
                ->rename($ownerId,$profileId,(int)$_POST['creation_id'],(string)$_POST['title']);
            $notice=$panelText('Título actualizado.', 'Title updated.');
        } elseif ($admin && in_array($action,['new-template','publish-template'],true)) {
            $templates=new \App\Services\MochiDrawingTemplates((new \App\Repositories\Connection())->pdo());
            if ($action==='new-template') $templates->create($ownerId,$_POST);
            else $templates->publish($ownerId,(int)$_POST['template_id']);
            $notice=$action==='new-template' && ($_POST['publish']??'')!=='1'?$panelText('Borrador guardado.','Draft saved.'):$panelText('Dibujo publicado.','Drawing published.');
        } elseif ($action==='remove-creation' && $families) {
            (new \App\Services\MochiAlbum((new \App\Repositories\Connection())->pdo()))->remove($ownerId,$profileId,(int)$_POST['creation_id']);
            $notice=$panelText('Creación eliminada.', 'Creation deleted.');
        } elseif (in_array($action,['book','publish-book'],true) && $admin) {
            $programs=new \App\Services\MochiPrograms((new \App\Repositories\Connection())->pdo());
            if ($action==='book') $programs->saveBook($ownerId,$_POST);
            else $programs->publishBook($ownerId,(int)$_POST['book_id']);
            $notice=$action==='book'?$panelText('Borrador guardado.','Draft saved.'):$panelText('Cuento publicado.','Story published.');
        } elseif ($action==='episode' && $admin) {
            (new \App\Services\MochiPrograms((new \App\Repositories\Connection())->pdo()))->saveEpisode($ownerId,$_POST);
            $notice=$panelText('Video guardado.','Video saved.');
        } elseif ($action === 'family-status' && $admin) {
            $family->setActive($ownerId,(int)$_POST['adult_id'],($_POST['enabled']??'')==='1');
            $notice = $panelText('Estado de la familia actualizado.', 'Family status updated.');
        } elseif ($action==='skip-leap' && $families) {
            (new \App\Services\MochiChallenges((new \App\Repositories\Connection())->pdo()))->skip($ownerId,$profileId,(int)($_POST['level']??0));
            $notice=$panelText('Nivel superado con ayuda de la familia.', 'Level completed with family help.');
        } elseif ($action==='extra-time' && $families) {
            $service->addTime($ownerId,$profileId);
            $notice=$panelText('Listo. El cambio ya está activo.', 'Done. The change is on now.');
        } elseif ($action==='copy-plan' && $families) {
            $service->savePlan($ownerId,$profileId,$_POST['plan']??[],true);
            $notice=$panelText('Plan de tiempo guardado para todos tus hijos.', 'Time plan saved for all your children.');
        } elseif ($action === 'create') {
            $target=$admin && isset($_POST['adult_id']) ? (int)$_POST['adult_id'] : $ownerId;
            if ($families) $family->adult($target);
            if ($families && !isset($_POST['username'])) throw new DomainException('Invalid username.');
            $profileId = (new MochiPairingService())->createProfile(
                $target, (string)($_POST['display_name'] ?? ''), (string)($_POST['language'] ?? ''), $families ? $_POST : []
            );
            $notice = $target===$ownerId ? $panelText('Perfil creado. Ya puedes entrar a su espacio.','Profile created. You can open their space now.') : $panelText('Perfil creado para la familia.','Family profile created.');
        } elseif ($action === 'profile') {
            if ($families && !isset($_POST['username'])) throw new DomainException('Invalid username.');
            $service->saveProfile($ownerId, $profileId, $_POST);
            $notice = $panelText('Listo. El cambio ya está activo.', 'Done. The change is on now.');
        } elseif ($action === 'solo') {
            if (!in_array($_POST['destination'] ?? 'default', ['default', 'games', 'videos'], true)) {
                throw new DomainException('Destino no disponible.');
            }
            MochiPlaySite::launchSolo($ownerId, $profileId);
        } elseif ($action === 'print') {
            $unit = MochiLesson::unit($videoLanguage);
            require __DIR__ . '/sheet.php';
            exit;
        } elseif (in_array($action, ['pause', 'resume', 'end'], true)) {
            $service->control($ownerId, (int)($_POST['session_id'] ?? 0), $action);
            $notice = $panelText('Sesión actualizada.','Session updated.');
        } elseif ($action === 'report') {
            $fromDate = (string)($_POST['from'] ?? '');
            $toDate = (string)($_POST['to'] ?? '');
            $from = strtotime($fromDate . ' 00:00:00');
            $to = strtotime($toDate . ' 23:59:59');
            if ($from === false || $to === false || date('Y-m-d', $from) !== $fromDate
                || date('Y-m-d', $to) !== $toDate) {
                throw new DomainException('Choose a valid date range.');
            }
            $markdown = $service->report($ownerId, $profileId, $from, $to, (string)($_POST['notes'] ?? ''), $videoLanguage);
            header('Content-Type: text/markdown; charset=utf-8');
            header('Content-Disposition: attachment; filename="mochi-parent-report.md"');
            header('Content-Length: ' . strlen($markdown));
            echo $markdown;
            exit;
        } else {
            throw new DomainException('Acción no disponible.');
        }
        if ($autosave) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok'=>true,'routine'=>$routineId??null]);
            exit;
        }
        $_SESSION['mochi_parent_notice'] = $notice;
        if ($inSpace) {
            $page=match ($action) {
                'reset-level','undo-level','skip-leap'=>'settings&detail=games',
                'remove-creation'=>'creations',
                'create','space-pause'=>'child',
                default=>'',
            };
            $suffix=$page!==''?'&profile='.$profileId:'';
            header('Location: '.MochiPlaySite::path('panel/mochi?lang='.$videoLanguage.'&space='.$page.$suffix),true,303);
            exit;
        }
        $anchor = match ($action) {
            'choose-voice'=>'#mochi-voice',
            'book','publish-book'=>'#books',
            'new-template','publish-template'=>'#drawings',
            'episode' => '#programs',
            'family-status','video-storage' => '#families',
            'profile-language' => $adultId===$ownerId ? '#profile-'.$profileId : '#family-'.$adultId,
            'create' => $target===$ownerId ? '#profile-'.$profileId : '#families',
            'reset-level','undo-level'=>'#levels-'.$profileId,
            'workshop-settings','delete-science-photo'=>'#workshop-'.$profileId,
            'add-science-project'=>'#science-projects',
            'profile','extra-time','copy-plan','skip-leap','remove-creation','title-creation','review' => '#profile-'.$profileId,
            default => '#sessions',
        };
        header('Location: ' . MochiPlaySite::path('panel/mochi?lang='.$videoLanguage) . $anchor, true, 303);
        exit;
    } catch (DomainException $e) {
        $notice = match ($e->getMessage()) {
            'Pause changed.' => $panelText('La pausa cambió. Revisa el estado actual.','The pause changed. Check the current status.'),
            'Invalid pause caregiver.' => $panelText('Elige a quién debe mencionar Mochi.','Choose who Mochi should mention.'),
            'Invalid pause message.' => $panelText('Elige un aviso o escribe un mensaje de hasta 120 caracteres.','Choose a preset or write a message up to 120 characters.'),
            'Choose a valid date range.', 'Choose a valid profile and date range.' => $panelText('Elige un período válido de hasta un año.','Choose a valid date range of up to one year.'),
            'Check the profile name and language.', 'Please check the profile settings.' => $panelText('Revisa los datos del perfil.','Check the profile details.'),
            'Invalid username.' => $panelText('El usuario debe tener entre 3 y 40 letras, números, puntos, guiones o guiones bajos.','Use 3–40 letters, numbers, dots, hyphens or underscores for the username.'),
            'Username already in use.' => $panelText('Ese usuario ya está en uso. Elige otro.','That username is taken. Choose another.'),
            'Usa como máximo 16 palabras por hoja.' => $panelText('Usa como máximo 16 palabras por hoja.','Use up to 16 words per page.'),
            'Invalid password length or content.', 'Child password required.' => $panelText('Escribe una contraseña de al menos 4 caracteres.','Use a password of at least 4 characters.'),
            'Bonus already used.' => $panelText('Ya regalaste 5 minutos a este perfil hoy.','This profile already received extra time today.'),
            'Session unavailable or already changed.', 'Session changed. Refresh the page.' => $panelText('La sesión cambió. Actualiza el panel.','The session changed. Refresh the dashboard.'),
            default => $panelText('No se pudo completar esta acción. Revisa los datos y vuelve a intentarlo.','Check the details and try again.'),
        };
    } catch (Throwable $e) {
        error_log('[Mochi parent] ' . get_class($e));
        $notice = $panelText('No se pudo completar la acción. Vuelve a intentarlo.','Could not complete this action. Try again.');
    }
}

if ($autosave) {
    http_response_code(422);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok'=>false,'message'=>$notice]);
    exit;
}
$profiles = $service->profiles($ownerId);
if ($inSpace) {
    if (($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
        if (($action??'')==='space-pause') { $_GET['space']='child'; $_GET['profile']=$profileId; }
        if (($action??'')==='create') $_GET['space']='add';
        if (($action??'')==='delete-profile') { $_GET['space']='settings'; $_GET['profile']=$profileId; }
    }
    require __DIR__.'/family-space.php';
    exit;
}
$sessions = $service->live($ownerId);
$unit = MochiLesson::unit($videoLanguage);
$games = array_column(MochiPlayEngine::GAMES, 'name', 'key');
if ($panelEnglish) {
    $games = ['jumping-car'=>'Jumping car', 'lane-run'=>'Lane race'];
    foreach (\App\Services\MochiGameLevels::NAMES as $key=>$names) $games[$key]=$names[1];
}
$statusLabels = ['ACTIVE' => $panelText('Activa', 'Active'), 'PAUSED' => $panelText('En pausa', 'Paused'), 'PAIRING' => $panelText('Conectando', 'Connecting')];
$phaseLabels = ['HOME' => $panelText('Inicio', 'Home'), 'GAME' => $panelText('Juego', 'Game'), 'LESSON' => $panelText('Lección', 'Lesson'), 'DONE' => $panelText('Finalizada', 'Finished'),
    'ARCADE' => $panelText('Aventuras','Adventures'), 'BOOK' => $panelText('Cuentacuentos','Story Time'),
    'STUDIO' => $panelText('Mi taller','My Studio'), 'REST' => $panelText('Descanso','Rest'),
    'CONTINUE' => $panelText('Pausa de juego', 'Game paused'), 'VIDEOS' => 'Videos', 'VIDEO' => 'Video', 'GAMES' => $panelText('Juegos', 'Games')];
$icon = static function (string $name): string {
    $shapes = [
        'menu' => 'M3 6h18M3 12h18M3 18h18',
        'close' => 'M5 5l14 14M5 19L19 5',
        'home' => 'M3 10l9-7 9 7v11h-6v-8H9v8H3z',
        'family' => 'M15 20v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M12.5 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0M16 4a4 4 0 0 1 0 7M17 14a5 5 0 0 1 5 5v1',
        'book' => 'M12 6Q8 3 3 5v15q5-2 9 1 4-3 9-1V5q-5-2-9 1v15',
        'clock' => 'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0M12 6v6l4 2',
        'lock' => 'M5 10h14v11H5zM8 10V7a4 4 0 1 1 8 0v3M12 14v3',
        'exit' => 'M10 3H3v18h7M9 12h12m-5-5 5 5-5 5',
        'add' => 'M5 12h14M12 5v14',
        'arrow' => 'M4 12h16m-6-6 6 6-6 6',
        'games' => 'M7 6h10q4 0 5 12-1 5-6-1H8q-5 6-6 1Q3 6 7 6M6 11h5M8.5 8.5v5M15 12h.1M18 10h.1',
        'videos' => 'M3 5h18v14H3zM10 9l5 3-5 3z',
        'print' => 'M6 8V3h12v5M6 17H3V8h18v9h-3M6 14h12v7H6zM17 11h1',
    ];
    return '<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"'
        . ' stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="' . $shapes[$name] . '"/></svg>';
};
$navigation = [
    $panelText('Mi familia', 'My family') => [
        ['#inicio', $panelText('Inicio', 'Home'), 'home'],
        ['#profiles', $panelText('Perfiles infantiles', 'Child profiles'), 'family'],
        ['#adventures', $panelText('Aventuras', 'Adventures'), 'games'],
        ['#sessions', $panelText('Sesiones', 'Sessions'), 'clock'],
    ],
    $panelText('Cuenta', 'Account') => [
        $families ? [$url('login?password=1&lang='.$videoLanguage), $panelText('Cambiar contraseña', 'Change password'), 'lock'] : [$url('mochi-play?lang='.$videoLanguage), $panelText('Conectar un control', 'Connect a controller'), 'games'],
        [$url('logout?lang='.$videoLanguage), $panelText('Cerrar sesión', 'Sign out'), 'exit'],
    ],
];
if ($families) {
    $navigation[$panelText('Mi familia', 'My family')][]=['#family-videos','Videos','videos'];
}
if ($admin) {
    $videoTotals=$library->totals();
    $navigation[$panelText('Mi familia', 'My family')][] = [$panel.'?space=&amp;lang='.$videoLanguage,$panelText('Mis hijos','My kids'),'family'];
    $navigation[$panelText('Administración', 'Administration')] = [['#families', $panelText('Familias', 'Families'), 'family'],['#mochi-voice',$panelText('La voz de Mochi','Mochi’s voice'),'videos'],['#home-totals',$panelText('Inicio público', 'Public homepage'),'home'],['#programs',$panelText('Plan de Mochi', 'Mochi’s program'),'videos'],['#books',$panelText('Cuentos', 'Stories'),'book'],['#drawings',$panelText('Dibujar', 'Drawing'),'family']];
}
?>
<!doctype html>
<html lang="<?= $videoLanguage ?>">
<head>
    <?php require dirname(__DIR__,3).'/mochi-pwa.php'; ?>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Mochi · <?= $panelText('Panel familiar','Family dashboard') ?></title>
    <link rel="stylesheet" href="<?= $url('mochi/parents.css?v=locale-1') ?>">
    <?php if ($families): ?>
        <link rel="stylesheet" href="<?= $url('mochi/family-videos.css?v=collections-1') ?>">
        <script defer src="<?= $url('mochi/family-videos.js?v=collections-1') ?>"></script>
        <script defer src="<?= $url('mochi/game-levels.js?v=1') ?>"></script>
        <script defer src="<?= $url('mochi/ink.js?v=5') ?>"></script>
        <script defer src="<?= $url('mochi/draw-art.js?v=4') ?>"></script>
        <script defer src="<?= $url('mochi/draw-print.js?v=locale-1') ?>"></script>
        <?php if ($admin): ?><script defer src="<?= $url('mochi/draw-editor.js?v=locale-1') ?>"></script><?php endif; ?>
    <?php endif; ?>
    <script>
        // A child must never see an adult dashboard restored from browser history.
        addEventListener('pagehide', () => { document.documentElement.hidden = true; });
        addEventListener('pageshow', event => { if (event.persisted) location.reload(); });
    </script>
</head>
<body class="mochi-parent">
<div class="layout" id="inicio">
    <nav id="sidebar" class="sidebar" aria-label="<?= $panelText('Menú familiar','Family menu') ?>">
        <div class="sidebar-content">
            <div class="sidebar-brand">
                <div class="wordmark">
                    <img src="<?= $url('mochi/art/logo.webp') ?>" width="60" height="56" alt="">
                    Mochi
                </div>
                <p><?= $panelText('Hola,','Hello,') ?> <?= $esc($user->getName()) ?></p>
                <div class="panel-language" role="group" aria-label="<?= $panelText('Idioma del panel','Dashboard language') ?>">
                    <?php foreach (['es'=>'Español','en'=>'English'] as $locale=>$label): ?>
                        <a href="<?= $panel ?>?lang=<?= $locale ?>" lang="<?= $locale ?>" hreflang="<?= $locale ?>"
                           <?= $locale===$videoLanguage?'aria-current="page"':'' ?>><?= $label ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
            <button type="button" class="menu-close" aria-label="<?= $panelText('Cerrar menú','Close menu') ?>"><?= $icon('close') ?></button>
            <div class="sidebar-nav">
                <?php foreach ($navigation as $label => $links): ?>
                    <details open class="sidebar-item">
                        <summary class="sidebar-link"><?= $esc($label) ?></summary>
                        <ul class="sidebar-dropdown">
                            <?php foreach ($links as [$href, $text, $glyph]): ?>
                                <li class="sidebar-item">
                                    <a class="sidebar-link" href="<?= $href ?>"><?= $icon($glyph) ?><span><?= $esc($text) ?></span></a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </details>
                <?php endforeach; ?>
            </div>
        </div>
    </nav>
    <div class="shade" hidden></div>
    <div class="workspace">
        <header class="top">
            <button type="button" class="menu-toggle" aria-controls="sidebar" aria-label="<?= $panelText('Mostrar u ocultar el menú','Toggle menu') ?>" aria-expanded="false"><?= $icon('menu') ?></button>
            <strong><?= $panelText('Panel familiar','Family dashboard') ?></strong>
            <?php if ($families): ?><span><?= $admin ? $panelText('Nivel 1 · Administración','Level 1 · Administration') : $panelText('Nivel 2 · Mi familia','Level 2 · My family') ?></span><?php endif; ?>
        </header>
        <main class="content">
            <section class="hero">
                <img class="hero-scene" src="<?= $url('mochi/art/family-reading.webp') ?>" width="2172" height="724" alt="" fetchpriority="high">
                <div class="hero-copy">
                    <span class="eyebrow"><?= $esc(SiteContext::siteName()) ?> · <?= $esc($unit['title']) ?></span>
                    <h1><?= $panelText('Aprendamos juntos','Let’s learn together') ?></h1>
                    <p><?= $panelText('Elige un perfil para entrar a su espacio, jugar o ver videos.','Choose a profile to open their space, play games or watch videos.') ?></p>
                    <div class="actions">
                        <a class="button light" href="#profiles"><?= $panelText('Mi familia','My family') ?> <?= $icon('arrow') ?></a>
                        <form action="<?= $panelForm ?>" method="post" target="_blank" rel="noopener">
                            <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
                            <button name="action" value="print" class="button outline"><?= $icon('print') ?> <?= $panelText('Imprimir ficha','Print worksheet') ?></button>
                        </form>
                        <a class="button outline" href="<?= $url('mochi-play?solo=1&lang='.$videoLanguage) ?>"><?= $panelText('Probar sin guardar','Try without saving') ?></a>
                    </div>
                </div>
            </section>
            <?php if ($notice): ?><p class="notice" role="status"><?= $esc($notice) ?></p><?php endif; ?>
            <section id="profiles" class="section">
                <div class="heading">
                    <h2><?= $panelText('Perfiles infantiles','Child profiles') ?></h2>
                    <?php if (!$profiles): ?><p><?= $panelText('Agrega a tu hijo o hija y prepara su espacio.','Add a child and set up their space.') ?></p><?php endif; ?>
                    <details class="create" <?= !$profiles || ($action ?? '') === 'create' ? 'open' : '' ?>>
                        <summary><?= $icon('add') ?> <?= $panelText('Crear su espacio','Set up a child’s space') ?></summary>
                        <form class="card" action="<?= $panelForm ?>" method="post">
                            <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
                            <label><?= $panelText('Nombre o apodo','Name or nickname') ?><input name="display_name" maxlength="80" required autocomplete="off"></label>
                            <label><?= $panelText('Idioma del niño','Child’s language') ?>
                                <select name="language">
                                    <option value="es"><?= $panelText('Español','Spanish') ?></option>
                                    <option value="en" <?= $panelEnglish?'selected':'' ?>><?= $panelText('Inglés','English') ?></option>
                                </select>
                            </label>
                            <?php if ($families): $fields=[]; require __DIR__.'/child-fields.php'; endif; ?>
                            <button name="action" value="create" class="button"><?= $panelText('Crear perfil','Create profile') ?></button>
                        </form>
                    </details>
                </div>
                <p class="muted"><?= $panelText('Al entrar al espacio infantil se cierra tu sesión. Para volver al panel, inicia sesión de nuevo.','Opening a child’s space signs you out. Sign in again to return to this dashboard.') ?></p>
                <?php if ($families && $profiles): ?>
                    <div class="profile-tabs">
                        <?php foreach ($profiles as $profile): ?>
                            <a href="#profile-<?= (int)$profile['id'] ?>" data-profile="<?= (int)$profile['id'] ?>" data-color="<?= $esc($profile['color']) ?>">
                                <img width="65" height="65" src="<?= $url('mochi/art/'.$profile['avatar'].'.webp') ?>" alt="">
                                <?= $esc($profile['display_name']) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <div class="grid profile-grid">
                    <?php foreach ($profiles as $p): ?>
                        <?php require __DIR__ . '/profile.php'; ?>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php if ($families) require __DIR__.'/family-videos.php'; ?>
            <?php if (!$families) require __DIR__ . '/week.php'; ?>
            <?php if ($admin): ?>
                <section class="section card" id="home-totals">
                    <h2><?= $panelText('Inicio público · Actividad semanal','Public homepage · Weekly activity') ?></h2>
                    <div style="overflow-x:auto"><table>
                        <thead><tr><th><?= $panelText('Semana del','Week of') ?></th><th><?= $panelText('Idioma','Language') ?></th><th><?= $panelText('Visitas','Visits') ?></th><th><?= $panelText('Pruebas de voz','Voice trials') ?></th><th><?= $panelText('Demos abiertas','Demos opened') ?></th><th><?= $panelText('Demos terminadas','Demos completed') ?></th><th><?= $panelText('Cuentas creadas','Accounts created') ?></th></tr></thead>
                        <tbody>
                        <?php foreach (\App\Services\MochiHome::report($ownerId) as $week): ?>
                            <tr><td><?= $esc($week['week']) ?></td><td><?= $week['language']==='es'?$panelText('Español','Spanish'):'English' ?></td>
                                <td><?= (int)$week['visits'] ?></td><td><?= (int)$week['voices'] ?></td>
                                <td><?= (int)$week['opened'] ?></td><td><?= (int)$week['finished'] ?></td><td><?= (int)$week['signups'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table></div>
                </section>
                <?php require __DIR__.'/voice.php'; ?>
                <?php require __DIR__.'/programs.php'; ?>
                <?php require __DIR__.'/science-projects.php'; ?>
                <?php require __DIR__.'/drawings.php'; ?>
            <?php endif; ?>
            <?php if ($families): ?>
                <section class="section card" id="adventures">
                    <h2><?= $panelText('Aventuras','Adventures') ?><?= $admin?$panelText(' · Todas las familias',' · All families'):'' ?></h2>
                    <?php
                    $activities = new \App\Services\MochiActivities((new \App\Repositories\Connection())->pdo());
                    $groups = $admin ? [null] : $profiles;
                    $gameNames = ['dj'=>'Mochi DJ'];
                    foreach (\App\Services\MochiGameLevels::NAMES as $key=>$names) $gameNames[$key]=$names[(int)$panelEnglish];
                    $missions=(new \App\Services\MochiMissions((new \App\Repositories\Connection())->pdo()))->games();
                    foreach ($missions as $key=>$game) $gameNames[$key]=$game['title'][(int)$panelEnglish];
                    foreach ($groups as $childProfile):
                        $stats=$activities->stats($ownerId,$childProfile['id']??null);
                    ?>
                        <?php if ($childProfile): ?><h3><?= $esc($childProfile['display_name']) ?></h3><?php endif; ?>
                        <div style="overflow-x:auto"><table>
                            <thead><tr><th><?= $panelText('Juego','Game') ?></th><th><?= $panelText('Minutos','Minutes') ?></th><th><?= $panelText('Veces','Opens') ?></th><th><?= $panelText('Rondas','Rounds') ?></th><th><?= $panelText('Repeticiones','Replays') ?></th><th><?= $panelText('Con voz','With voice') ?></th><?php if ($admin): ?><th><?= $panelText('Sin necesitar recarga','Without a refill') ?></th><?php endif ?></tr></thead>
                            <tbody><?php foreach ($stats as $key=>$row): ?>
                                <tr><td><?= $gameNames[$key] ?></td><td><?= round($row['seconds']/60,1) ?></td>
                                    <td><?= $row['opened'] ?></td><td><?= $row['completed'] ?></td><td><?= $row['repeated'] ?></td><td><?= $row['spoke'] ?></td>
                                    <?php if ($admin): ?><td><?= isset($missions[$key])?$row['voluntary']:'—' ?></td><?php endif ?>
                                </tr>
                            <?php endforeach; ?></tbody>
                        </table></div>
                    <?php endforeach; ?>
                </section>
            <?php endif; ?>
            <?php if ($admin): ?>
                <section class="card section" id="leap-report">
                    <h2><?= $panelText('Salta hojas · Todas las familias','Lily Leap · All families') ?></h2>
                    <div style="overflow-x:auto"><table>
                        <thead><tr><th><?= $panelText('Nivel','Level') ?></th><th><?= $panelText('Intentos','Attempts') ?></th><th><?= $panelText('Caídas','Falls') ?></th><th><?= $panelText('Superados','Wins') ?></th><th><?= $panelText('Reintentos en 2 s','Retries within 2 s') ?></th><th><?= $panelText('En este nivel','On this level') ?></th></tr></thead>
                        <tbody>
                        <?php foreach ((new \App\Services\MochiChallenges((new \App\Repositories\Connection())->pdo()))->aggregate($ownerId) as $row): ?>
                            <tr><td><?= $row['level'] ?></td><td><?= $row['attempts'] ?></td><td><?= $row['falls'] ?></td>
                                <td><?= $row['wins'] ?></td><td><?= $row['retries'] ?></td><td><?= $row['current'] ?></td></tr>
                        <?php endforeach ?>
                        </tbody>
                    </table></div>
                </section>
            <?php endif ?>
            <section id="sessions" class="section">
                <h2><?= $panelText('Sesiones','Sessions') ?></h2>
                <div class="card">
                    <?php if (!$sessions): ?><p class="muted"><?= $panelText('No hay sesiones activas.','No active sessions.') ?></p><?php endif; ?>
                    <?php foreach ($sessions as $session): ?>
                        <article class="session">
                            <div>
                                <strong><?= $esc($session['display_name']) ?></strong> · <?= $esc($statusLabels[$session['status']] ?? $panelText('En curso', 'In progress')) ?>
                                <p class="muted"><?= $esc($phaseLabels[$session['phase']] ?? $panelText('Actividad', 'Activity')) ?><?= isset($games[$session['game_key']]) ? ' · ' . $esc($games[$session['game_key']]) : '' ?> · <?= (int)$session['rounds_completed'] ?> <?= $panelText('aciertos','correct answers') ?></p>
                            </div>
                            <form action="<?= $panelForm ?>" method="post" class="actions">
                                <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
                                <input type="hidden" name="session_id" value="<?= (int)$session['id'] ?>">
                                <?php if ($session['status'] === 'ACTIVE'): ?>
                                    <button class="button alt" name="action" value="pause"><?= $panelText('Pausar','Pause') ?></button>
                                <?php elseif ($session['status'] === 'PAUSED'): ?>
                                    <button class="button alt" name="action" value="resume"><?= $panelText('Reanudar','Resume') ?></button>
                                <?php endif; ?>
                                <button class="button danger" name="action" value="end"><?= $panelText('Finalizar','End session') ?></button>
                            </form>
                        </article>
                    <?php endforeach; ?>
                    <?php if (!$families): ?><a class="button alt" href="<?= $url('mochi-play?lang='.$videoLanguage) ?>"><?= $panelText('Conectar un control','Connect a controller') ?></a><?php endif; ?>
                </div>
            </section>
            <?php if ($admin): ?>
                <section id="families" class="section card">
                    <h2><?= $panelText('Familias','Families') ?></h2>
                    <?php $storage=$library->storageLimit(); ?>
                    <form method="post" class="fv-buttons">
                        <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
                        <label class="fv-check">
                            <input type="checkbox" name="storage_limit_enabled" value="1" <?= $storage['storage_limit_enabled']?'checked':'' ?>>
                            <?= $videoLanguage==='en'?'Limit video storage per family':'Limitar espacio de videos por familia' ?>
                            (<?= number_format($storage['family_max_bytes']/1073741824,1) ?> GB)
                        </label>
                        <button class="button alt" name="action" value="video-storage"><?= $videoLanguage==='en'?'Save':'Guardar' ?></button>
                    </form>
                    <?php foreach ($family->families($ownerId) as $account): ?>
                        <article class="family-row" id="family-<?= (int)$account['id'] ?>">
                            <h3><?= $esc($account['name']) ?> · <?= $account['is_active']?$panelText('Activa', 'Active'):$panelText('En pausa', 'Paused') ?></h3>
                            <p><?= $esc($account['email']) ?></p>
                            <?php $total=$videoTotals[$account['id']]??['total'=>0,'bytes'=>0]; ?>
                            <p><?= (int)$total['total'] ?> videos · <?= number_format($total['bytes']/1048576,2) ?> MB</p>
                            <p><?= $panelText('Registro','Registered') ?> <?= $account['registered_at'] ? date('d/m/Y',(int)$account['registered_at']) : $panelText('Sin fecha', 'No date') ?>
                                · <?= $esc($account['label']) ?> · <?= (int)$account['children'] ?> <?= $panelText('perfiles','profiles') ?>
                                · <?= $panelText('Último uso','Last active') ?> <?= $account['last_use'] ? date('d/m/Y H:i',(int)$account['last_use']) : $panelText('Sin sesiones', 'No sessions') ?></p>
                            <?php if ((int)$account['id']!==$ownerId): ?>
                                <form method="post" action="<?= $panelForm ?>#families">
                                    <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
                                    <input type="hidden" name="adult_id" value="<?= (int)$account['id'] ?>">
                                    <input type="hidden" name="enabled" value="<?= $account['is_active']?'0':'1' ?>">
                                    <button class="button alt" name="action" value="family-status"><?= $account['is_active']?$panelText('Pausar', 'Pause'):$panelText('Reactivar', 'Reactivate') ?> <?= $panelText('familia','family') ?></button>
                                </form>
                                <?php if ($account['is_active']): ?>
                                    <?php foreach ($account['profiles'] as $childProfile): ?>
                                        <form method="post" action="<?= $panelForm ?>" class="actions child-language">
                                            <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
                                            <input type="hidden" name="adult_id" value="<?= (int)$account['id'] ?>">
                                            <input type="hidden" name="profile_id" value="<?= (int)$childProfile['id'] ?>">
                                            <label><?= $esc($childProfile['display_name']) ?> · <?= $panelText('Idioma del niño','Child’s language') ?>
                                                <select name="language">
                                                    <option value="es" <?= $childProfile['language']==='es'?'selected':'' ?>><?= $panelText('Español','Spanish') ?></option>
                                                    <option value="en" <?= $childProfile['language']==='en'?'selected':'' ?>><?= $panelText('Inglés','English') ?></option>
                                                </select>
                                            </label>
                                            <button class="button alt" name="action" value="profile-language"><?= $panelText('Guardar idioma','Save language') ?></button>
                                        </form>
                                    <?php endforeach; ?>
                                    <details class="create">
                                        <summary><?= $panelText('Agregar niño a esta familia','Add a child to this family') ?></summary>
                                        <form class="card" method="post" action="<?= $panelForm ?>#families">
                                            <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
                                            <input type="hidden" name="adult_id" value="<?= (int)$account['id'] ?>">
                                            <label><?= $panelText('Nombre o apodo','Name or nickname') ?><input name="display_name" required maxlength="80"></label>
                                            <label><?= $panelText('Idioma del niño','Child’s language') ?><select name="language">
                                                <option value="es"><?= $panelText('Español','Spanish') ?></option>
                                                <option value="en" <?= $panelEnglish?'selected':'' ?>><?= $panelText('Inglés','English') ?></option>
                                            </select></label>
                                            <?php $fields=[]; require __DIR__.'/child-fields.php'; ?>
                                            <button class="button" name="action" value="create"><?= $panelText('Crear perfil','Create profile') ?></button>
                                        </form>
                                    </details>
                                <?php endif; ?>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </section>
            <?php endif; ?>
            <?php if ($families) require dirname(__DIR__,3).'/public/auth/login/mochi-info-links.php'; ?>
        </main>
    </div>
</div>
<script>
    for (const plan of document.querySelectorAll('[data-time-plan]')) {
        const enabled = plan.querySelector('input[type=checkbox][name="plan[enabled]"]');
        const refresh = () => {
            plan.querySelector('[data-limits]').hidden = !enabled.checked;
            plan.querySelector('[data-free]').hidden = enabled.checked;
            for (const input of plan.querySelectorAll('input[type=range]')) {
                input.parentElement.querySelector('output').value = input.value;
            }

        };
        plan.addEventListener('input', event => {
            const choice=event.target;
            if (choice.dataset.module) {
                plan.querySelector('[data-weekend="'+choice.dataset.module+'"]').value=choice.value;
            }
            refresh();
        });
        refresh();
    }
    for (const field of document.querySelectorAll('form [data-credentials]')) {
        const name = field.closest('form').elements.display_name;
        name.addEventListener('input', () => {
            field.querySelector('span').textContent = name.value.trim() || <?= json_encode($panelText('tu hijo','your child')) ?>;
        });
    }
    for (const field of document.querySelectorAll('select[name="art[]"]')) {
        field.addEventListener('change',()=>{
            const img=field.closest('.fields').querySelector('img[data-art]');
            img.hidden=!field.value;
            if(field.value) img.src=img.dataset.art+field.value+'.webp';
        });
    }
    document.getElementById('add-page')?.addEventListener('click',event=>{
        const pages=document.getElementById('book-pages');
        for (let n=0;n<2;n++) {
            const next=pages.firstElementChild.cloneNode(true);
            next.querySelectorAll('textarea,input').forEach(field=>field.value='');
            next.querySelector('input').name='picture_'+pages.children.length;
            next.querySelector('h4').textContent=<?= json_encode($panelText('Hoja ','Page ')) ?>+(Math.floor(pages.children.length/2)+1)+<?= json_encode($panelText(' · Escena ',' · Scene ')) ?>+(n+1);
            pages.append(next);
        }
        event.target.hidden=pages.children.length>=16;
    });
    for (const link of document.querySelectorAll('.panel-language a')) {
        link.addEventListener('click', () => { link.hash = location.hash; });
    }
    const tabs = document.querySelectorAll('.profile-tabs a');
    function viewProfile() {
        const hash=location.hash.replace(/^#(?:levels|workshop)-/, '#profile-');
        const active=Array.from(tabs).find(a=>a.hash===hash)||tabs[0];
        for (const tab of tabs) {
            tab.setAttribute('aria-current',tab===active?'true':'false');
            document.getElementById('profile-'+tab.dataset.profile).hidden=tab!==active;
        }
    }
    if (tabs.length) {
        viewProfile();
        addEventListener('hashchange',viewProfile);
    }
    const layout = document.querySelector('.layout');
    const sidebar = document.querySelector('#sidebar');
    const toggle = document.querySelector('.menu-toggle');
    const close = document.querySelector('.menu-close');
    const shade = document.querySelector('.shade');
    const workspace = document.querySelector('.workspace');
    const mobile = matchMedia('(max-width: 991.98px)');
    function setMenu(open, focus = false) {
        const modal = open && mobile.matches;
        layout.classList.toggle('menu-open', open);
        toggle.setAttribute('aria-expanded', String(open));
        sidebar.inert = !open;
        workspace.inert = modal;
        shade.hidden = !modal;
        document.body.classList.toggle('locked', modal);
        if (focus) (modal ? close : toggle).focus();
    }
    setMenu(!mobile.matches);
    mobile.addEventListener('change', () => setMenu(!mobile.matches));
    toggle.addEventListener('click', () => setMenu(!layout.classList.contains('menu-open'), true));
    close.addEventListener('click', () => setMenu(false, true));
    shade.addEventListener('click', () => setMenu(false, true));
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && mobile.matches && !shade.hidden) setMenu(false, true);
    });
    sidebar.addEventListener('click', event => {
        if (mobile.matches && event.target.closest('a')) setMenu(false);
    });
    function markSection() {
        const section = /^#(?:profile|levels|workshop)-/.test(location.hash) ? '#profiles' : (location.hash || '#inicio');
        for (const link of sidebar.querySelectorAll('.sidebar-nav a')) {
            if (link.getAttribute('href') === section) link.setAttribute('aria-current', 'location');
            else link.removeAttribute('aria-current');
        }
    }
    markSection();
    addEventListener('hashchange', markSection);
</script>
</body>
</html>
