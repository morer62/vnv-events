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
$admin = $families && $user->getLevel() === 1;
$family = $families ? new MochiFamilyService() : null;
$service = new MochiParentService();
$csrf = MochiPlaySite::csrf();
$esc = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$url = static fn(string $path): string => $esc(MochiPlaySite::path($path));
$panel = $url('panel/mochi');
if ($families) {
    $library=new \App\Services\MochiFamilyVideos((new \App\Repositories\Connection())->pdo());
    $videoLanguage=\App\Services\MochiHome::language();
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
        if ($families && in_array($action,['reset-level','undo-level'],true)) {
            $family->child($ownerId,$profileId);
            $game=(string)($_POST['game']??'');
            $change=$gameLevels->change($profileId,$game,$action==='undo-level');
            $en=$videoLanguage==='en';
            $name=$game==='all'?($en?'All games':'Todos los juegos'):\App\Services\MochiGameLevels::NAMES[$game][(int)$en];
            $notice=$en?"Done. {$name} is on level 1.":"Listo. {$name} está en el nivel 1.";
            if ($game==='all') $notice=$en?'Done. All games are on level 1.':'Listo. Todos los juegos están en el nivel 1.';
            if ($change['pending']) $notice=$en?'The active game will return to level 1 when play ends.':'El juego activo volverá al nivel 1 al salir.';
            if ($action==='undo-level') $notice=$en?'Previous level restored.':'Nivel anterior restaurado.';
            $_SESSION['mochi_level_message'][$profileId]=$notice;
        } elseif ($admin && $action==='video-storage') {
            $library->setStorageLimit(isset($_POST['storage_limit_enabled']));
            $notice='Ajuste de almacenamiento guardado.';
        } elseif ($admin && $action==='add-science-project') {
            $workshop->addProject($_POST['project']??[]);
            $notice='Proyecto guardado.';
        } elseif ($families && in_array($action,['workshop-settings','delete-science-photo'],true)) {
            $family->child($ownerId,$profileId);
            if ($action==='workshop-settings') $workshop->settings($profileId,$_POST);
            else $workshop->deletePhoto($profileId,(int)($_POST['photo_id']??0));
            $notice='Cambios guardados.';
        } elseif ($families && in_array($action,['pdf','review'],true)) {
            $stats=new \App\Services\MochiProgress((new \App\Repositories\Connection())->pdo());
            if ($action==='pdf') $stats->pdf($ownerId,$profileId);
            $stats->review($ownerId,$profileId,(string)$_POST['word'],(int)$_POST['result']);
            $notice='Avance actualizado.';
        } elseif ($action==='title-creation' && $families) {
            (new \App\Services\MochiDrawings((new \App\Repositories\Connection())->pdo()))
                ->rename($ownerId,$profileId,(int)$_POST['creation_id'],(string)$_POST['title']);
            $notice='Título actualizado.';
        } elseif ($admin && in_array($action,['new-template','publish-template'],true)) {
            $templates=new \App\Services\MochiDrawingTemplates((new \App\Repositories\Connection())->pdo());
            if ($action==='new-template') $templates->create($ownerId,$_POST);
            else $templates->publish($ownerId,(int)$_POST['template_id']);
            $notice=$action==='new-template' && ($_POST['publish']??'')!=='1'?'Borrador guardado.':'Dibujo publicado.';
        } elseif ($action==='remove-creation' && $families) {
            (new \App\Services\MochiAlbum((new \App\Repositories\Connection())->pdo()))->remove($ownerId,$profileId,(int)$_POST['creation_id']);
            $notice='Creación eliminada.';
        } elseif (in_array($action,['book','publish-book'],true) && $admin) {
            $programs=new \App\Services\MochiPrograms((new \App\Repositories\Connection())->pdo());
            if ($action==='book') $programs->saveBook($ownerId,$_POST);
            else $programs->publishBook($ownerId,(int)$_POST['book_id']);
            $notice=$action==='book'?'Borrador guardado.':'Cuento publicado.';
        } elseif ($action==='episode' && $admin) {
            (new \App\Services\MochiPrograms((new \App\Repositories\Connection())->pdo()))->saveEpisode($ownerId,$_POST);
            $notice='Video guardado.';
        } elseif ($action === 'family-status' && $admin) {
            $family->setActive($ownerId,(int)$_POST['adult_id'],($_POST['enabled']??'')==='1');
            $notice = 'Estado de la familia actualizado.';
        } elseif ($action==='skip-leap' && $families) {
            (new \App\Services\MochiChallenges((new \App\Repositories\Connection())->pdo()))->skip($ownerId,$profileId,(int)($_POST['level']??0));
            $notice='Nivel superado con ayuda de la familia.';
        } elseif ($action==='extra-time' && $families) {
            $service->addTime($ownerId,$profileId);
            $notice='Listo. El cambio ya está activo.';
        } elseif ($action==='copy-plan' && $families) {
            $service->savePlan($ownerId,$profileId,$_POST['plan']??[],true);
            $notice='Plan de tiempo guardado para todos tus hijos.';
        } elseif ($action === 'create') {
            $target=$admin && isset($_POST['adult_id']) ? (int)$_POST['adult_id'] : $ownerId;
            if ($families) $family->adult($target);
            if ($families && !isset($_POST['username'])) throw new DomainException('Invalid username.');
            $profileId = (new MochiPairingService())->createProfile(
                $target, (string)($_POST['display_name'] ?? ''), (string)($_POST['language'] ?? ''), $families ? $_POST : []
            );
            $notice = $target===$ownerId ? 'Perfil creado. Ya puedes entrar a su espacio.' : 'Perfil creado para la familia.';
        } elseif ($action === 'profile') {
            if ($families && !isset($_POST['username'])) throw new DomainException('Invalid username.');
            $service->saveProfile($ownerId, $profileId, $_POST);
            $notice = ($_POST['language']??'es')==='en'?'Done. The change is on now.':'Listo. El cambio ya está activo.';
        } elseif ($action === 'solo') {
            if (!in_array($_POST['destination'] ?? 'default', ['default', 'games', 'videos'], true)) {
                throw new DomainException('Destino no disponible.');
            }
            MochiPlaySite::launchSolo($ownerId, $profileId);
        } elseif ($action === 'print') {
            $unit = MochiLesson::unit();
            require __DIR__ . '/sheet.php';
            exit;
        } elseif (in_array($action, ['pause', 'resume', 'end'], true)) {
            $service->control($ownerId, (int)($_POST['session_id'] ?? 0), $action);
            $notice = 'Sesión actualizada.';
        } elseif ($action === 'report') {
            $fromDate = (string)($_POST['from'] ?? '');
            $toDate = (string)($_POST['to'] ?? '');
            $from = strtotime($fromDate . ' 00:00:00');
            $to = strtotime($toDate . ' 23:59:59');
            if ($from === false || $to === false || date('Y-m-d', $from) !== $fromDate
                || date('Y-m-d', $to) !== $toDate) {
                throw new DomainException('Choose a valid date range.');
            }
            $markdown = $service->report($ownerId, $profileId, $from, $to, (string)($_POST['notes'] ?? ''));
            header('Content-Type: text/markdown; charset=utf-8');
            header('Content-Disposition: attachment; filename="mochi-parent-report.md"');
            header('Content-Length: ' . strlen($markdown));
            echo $markdown;
            exit;
        } else {
            throw new DomainException('Acción no disponible.');
        }
        $_SESSION['mochi_parent_notice'] = $notice;
        $anchor = match ($action) {
            'book','publish-book'=>'#books',
            'new-template','publish-template'=>'#drawings',
            'episode' => '#programs',
            'family-status','video-storage' => '#families',
            'create' => $target===$ownerId ? '#profile-'.$profileId : '#families',
            'reset-level','undo-level'=>'#levels-'.$profileId,
            'workshop-settings','delete-science-photo'=>'#workshop-'.$profileId,
            'add-science-project'=>'#science-projects',
            'profile','extra-time','copy-plan','skip-leap','remove-creation','title-creation','review' => '#profile-'.$profileId,
            default => '#sessions',
        };
        header('Location: ' . MochiPlaySite::path('panel/mochi') . $anchor, true, 303);
        exit;
    } catch (DomainException $e) {
        $notice = match ($e->getMessage()) {
            'Choose a valid date range.', 'Choose a valid profile and date range.' => 'Elige un período válido de hasta un año.',
            'Check the profile name and language.', 'Please check the profile settings.' => 'Revisa los datos del perfil.',
            'Invalid username.' => 'El usuario debe tener entre 3 y 40 letras, números, puntos, guiones o guiones bajos.',
            'Username already in use.' => 'Ese usuario ya está en uso. Elige otro.',
            'Usa como máximo 16 palabras por hoja.' => 'Usa como máximo 16 palabras por hoja.',
            'Invalid password length or content.', 'Child password required.' => 'Escribe una contraseña de al menos 4 caracteres.',
            'Bonus already used.' => 'Ya regalaste 5 minutos a este perfil hoy.',
            'Session unavailable or already changed.', 'Session changed. Refresh the page.' => 'La sesión cambió. Actualiza el panel.',
            default => 'No se pudo completar esta acción. Revisa los datos y vuelve a intentarlo.',
        };
    } catch (Throwable $e) {
        error_log('[Mochi parent] ' . get_class($e));
        $notice = 'No se pudo completar la acción. Vuelve a intentarlo.';
    }
}

$profiles = $service->profiles($ownerId);
$sessions = $service->live($ownerId);
$unit = MochiLesson::unit();
$games = array_column(MochiPlayEngine::GAMES, 'name', 'key');
$statusLabels = ['ACTIVE' => 'Activa', 'PAUSED' => 'En pausa', 'PAIRING' => 'Conectando'];
$phaseLabels = ['HOME' => 'Inicio', 'GAME' => 'Juego', 'LESSON' => 'Lección', 'DONE' => 'Finalizada',
    'CONTINUE' => 'Pausa de juego', 'VIDEOS' => 'Videos', 'VIDEO' => 'Video', 'GAMES' => 'Juegos'];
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
    'Mi familia' => [
        ['#inicio', 'Inicio', 'home'],
        ['#profiles', 'Perfiles infantiles', 'family'],
        ['#adventures', 'Aventuras', 'games'],
        ['#sessions', 'Sesiones', 'clock'],
    ],
    'Cuenta' => [
        $families ? [$url('login?password=1'), 'Cambiar contraseña', 'lock'] : [$url('mochi-play'), 'Conectar un control', 'games'],
        [$url('logout'), 'Cerrar sesión', 'exit'],
    ],
];
if ($families) {
    $navigation['Mi familia'][]=['#family-videos','Videos','videos'];
}
if ($admin) {
    $videoTotals=$library->totals();
    $navigation['Administración'] = [['#families', 'Familias', 'family'],['#home-totals','Inicio público','home'],['#programs','Plan de Mochi','videos'],['#books','Cuentos','book'],['#drawings','Dibujar','family']];
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Mochi · Panel familiar</title>
    <link rel="stylesheet" href="<?= $url('mochi/parents.css?v=draw') ?>">
    <?php if ($families): ?>
        <link rel="stylesheet" href="<?= $url('mochi/family-videos.css?v=approvals-1') ?>">
        <script defer src="<?= $url('mochi/family-videos.js?v=approvals-1') ?>"></script>
        <script defer src="<?= $url('mochi/game-levels.js?v=1') ?>"></script>
        <script defer src="<?= $url('mochi/ink.js?v=5') ?>"></script>
        <script defer src="<?= $url('mochi/draw-art.js?v=4') ?>"></script>
        <script defer src="<?= $url('mochi/draw-print.js?v=1') ?>"></script>
        <?php if ($admin): ?><script defer src="<?= $url('mochi/draw-editor.js?v=1') ?>"></script><?php endif; ?>
    <?php endif; ?>
    <script>
        // A child must never see an adult dashboard restored from browser history.
        addEventListener('pagehide', () => { document.documentElement.hidden = true; });
        addEventListener('pageshow', event => { if (event.persisted) location.reload(); });
    </script>
</head>
<body class="mochi-parent">
<div class="layout" id="inicio">
    <nav id="sidebar" class="sidebar" aria-label="Menú familiar">
        <div class="sidebar-content">
            <div class="sidebar-brand">
                <div class="wordmark">
                    <img src="<?= $url('mochi/art/logo.webp') ?>" width="60" height="56" alt="">
                    Mochi
                </div>
                <p>Hola, <?= $esc($user->getName()) ?></p>
            </div>
            <button type="button" class="menu-close" aria-label="Cerrar menú"><?= $icon('close') ?></button>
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
            <button type="button" class="menu-toggle" aria-controls="sidebar" aria-label="Mostrar u ocultar el menú" aria-expanded="false"><?= $icon('menu') ?></button>
            <strong>Panel familiar</strong>
            <?php if ($families): ?><span><?= $admin ? 'Nivel 1 · Administración' : 'Nivel 2 · Mi familia' ?></span><?php endif; ?>
        </header>
        <main class="content">
            <section class="hero">
                <img class="hero-scene" src="<?= $url('mochi/art/family-reading.webp') ?>" width="2172" height="724" alt="" fetchpriority="high">
                <div class="hero-copy">
                    <span class="eyebrow"><?= $esc(SiteContext::siteName()) ?> · <?= $esc($unit['title']) ?></span>
                    <h1>Aprendamos juntos</h1>
                    <p>Elige un perfil para entrar a su espacio, jugar o ver videos.</p>
                    <div class="actions">
                        <a class="button light" href="#profiles">Mi familia <?= $icon('arrow') ?></a>
                        <form action="<?= $panel ?>" method="post" target="_blank" rel="noopener">
                            <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
                            <button name="action" value="print" class="button outline"><?= $icon('print') ?> Imprimir ficha</button>
                        </form>
                        <a class="button outline" href="<?= $url('mochi-play?solo=1') ?>">Probar sin guardar</a>
                    </div>
                </div>
            </section>
            <?php if ($notice): ?><p class="notice" role="status"><?= $esc($notice) ?></p><?php endif; ?>
            <section id="profiles" class="section">
                <div class="heading">
                    <h2>Perfiles infantiles</h2>
                    <?php if (!$profiles): ?><p>Agrega a tu hijo o hija y prepara su espacio.</p><?php endif; ?>
                    <details class="create" <?= !$profiles || ($action ?? '') === 'create' ? 'open' : '' ?>>
                        <summary><?= $icon('add') ?> Crear su espacio</summary>
                        <form class="card" action="<?= $panel ?>" method="post">
                            <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
                            <label>Nombre o apodo<input name="display_name" maxlength="80" required autocomplete="off"></label>
                            <label>Idioma
                                <select name="language"><option value="es">Español</option><option value="en">Inglés</option></select>
                            </label>
                            <?php if ($families): $fields=[]; require __DIR__.'/child-fields.php'; endif; ?>
                            <button name="action" value="create" class="button">Crear perfil</button>
                        </form>
                    </details>
                </div>
                <p class="muted">Al entrar al espacio infantil se cierra tu sesión. Para volver al panel, inicia sesión de nuevo.</p>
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
                    <h2>Inicio público · Actividad semanal</h2>
                    <div style="overflow-x:auto"><table>
                        <thead><tr><th>Semana del</th><th>Idioma</th><th>Visitas</th><th>Pruebas de voz</th><th>Demos abiertas</th><th>Demos terminadas</th><th>Cuentas creadas</th></tr></thead>
                        <tbody>
                        <?php foreach (\App\Services\MochiHome::report($ownerId) as $week): ?>
                            <tr><td><?= $esc($week['week']) ?></td><td><?= $week['language']==='es'?'Español':'English' ?></td>
                                <td><?= (int)$week['visits'] ?></td><td><?= (int)$week['voices'] ?></td>
                                <td><?= (int)$week['opened'] ?></td><td><?= (int)$week['finished'] ?></td><td><?= (int)$week['signups'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table></div>
                </section>
                <?php require __DIR__.'/programs.php'; ?>
                <?php require __DIR__.'/science-projects.php'; ?>
                <?php require __DIR__.'/drawings.php'; ?>
            <?php endif; ?>
            <?php if ($families): ?>
                <section class="section card" id="adventures">
                    <h2>Aventuras<?= $admin?' · Todas las familias':'' ?></h2>
                    <?php
                    $activities = new \App\Services\MochiActivities((new \App\Repositories\Connection())->pdo());
                    $groups = $admin ? [null] : $profiles;
                    $gameNames = ['leap'=>'Salta hojas','dj'=>'Mochi DJ','cars'=>'Carritos','blocks'=>'Rompebloques','flight'=>'Vuelo de Mochi',
                        'bouncing-ball'=>'Pelota saltarina','color-balloons'=>'Fiesta de globos','stars'=>'Patrulla estelar'];
                    $missions=(new \App\Services\MochiMissions((new \App\Repositories\Connection())->pdo()))->games();
                    foreach ($missions as $key=>$game) $gameNames[$key]=$game['title'][0];
                    foreach ($groups as $childProfile):
                        $stats=$activities->stats($ownerId,$childProfile['id']??null);
                    ?>
                        <?php if ($childProfile): ?><h3><?= $esc($childProfile['display_name']) ?></h3><?php endif; ?>
                        <div style="overflow-x:auto"><table>
                            <thead><tr><th>Juego</th><th>Minutos</th><th>Veces</th><th>Rondas</th><th>Repeticiones</th><th>Con voz</th><?php if ($admin): ?><th>Sin necesitar recarga</th><?php endif ?></tr></thead>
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
                    <h2>Salta hojas · Todas las familias</h2>
                    <div style="overflow-x:auto"><table>
                        <thead><tr><th>Nivel</th><th>Intentos</th><th>Caídas</th><th>Superados</th><th>Reintentos en 2 s</th><th>En este nivel</th></tr></thead>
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
                <h2>Sesiones</h2>
                <div class="card">
                    <?php if (!$sessions): ?><p class="muted">No hay sesiones activas.</p><?php endif; ?>
                    <?php foreach ($sessions as $session): ?>
                        <article class="session">
                            <div>
                                <strong><?= $esc($session['display_name']) ?></strong> · <?= $esc($statusLabels[$session['status']] ?? 'En curso') ?>
                                <p class="muted"><?= $esc($phaseLabels[$session['phase']] ?? 'Actividad') ?><?= isset($games[$session['game_key']]) ? ' · ' . $esc($games[$session['game_key']]) : '' ?> · <?= (int)$session['rounds_completed'] ?> aciertos</p>
                            </div>
                            <form action="<?= $panel ?>" method="post" class="actions">
                                <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
                                <input type="hidden" name="session_id" value="<?= (int)$session['id'] ?>">
                                <?php if ($session['status'] === 'ACTIVE'): ?>
                                    <button class="button alt" name="action" value="pause">Pausar</button>
                                <?php elseif ($session['status'] === 'PAUSED'): ?>
                                    <button class="button alt" name="action" value="resume">Reanudar</button>
                                <?php endif; ?>
                                <button class="button danger" name="action" value="end">Finalizar</button>
                            </form>
                        </article>
                    <?php endforeach; ?>
                    <?php if (!$families): ?><a class="button alt" href="<?= $url('mochi-play') ?>">Conectar un control</a><?php endif; ?>
                </div>
            </section>
            <?php if ($admin): ?>
                <section id="families" class="section card">
                    <h2>Familias</h2>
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
                        <article class="family-row">
                            <h3><?= $esc($account['name']) ?> · <?= $account['is_active']?'Activa':'En pausa' ?></h3>
                            <p><?= $esc($account['email']) ?></p>
                            <?php $total=$videoTotals[$account['id']]??['total'=>0,'bytes'=>0]; ?>
                            <p><?= (int)$total['total'] ?> videos · <?= number_format($total['bytes']/1048576,2) ?> MB</p>
                            <p>Registro <?= $account['registered_at'] ? date('d/m/Y',(int)$account['registered_at']) : 'Sin fecha' ?>
                                · <?= $esc($account['label']) ?> · <?= (int)$account['children'] ?> perfiles
                                · Último uso <?= $account['last_use'] ? date('d/m/Y H:i',(int)$account['last_use']) : 'Sin sesiones' ?></p>
                            <?php if ((int)$account['id']!==$ownerId): ?>
                                <form method="post" action="<?= $panel ?>#families">
                                    <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
                                    <input type="hidden" name="adult_id" value="<?= (int)$account['id'] ?>">
                                    <input type="hidden" name="enabled" value="<?= $account['is_active']?'0':'1' ?>">
                                    <button class="button alt" name="action" value="family-status"><?= $account['is_active']?'Pausar':'Reactivar' ?> familia</button>
                                </form>
                                <?php if ($account['is_active']): ?>
                                    <details class="create">
                                        <summary>Agregar niño a esta familia</summary>
                                        <form class="card" method="post" action="<?= $panel ?>#families">
                                            <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
                                            <input type="hidden" name="adult_id" value="<?= (int)$account['id'] ?>">
                                            <label>Nombre o apodo<input name="display_name" required maxlength="80"></label>
                                            <label>Idioma<select name="language"><option value="es">Español</option><option value="en">Inglés</option></select></label>
                                            <?php $fields=[]; require __DIR__.'/child-fields.php'; ?>
                                            <button class="button" name="action" value="create">Crear perfil</button>
                                        </form>
                                    </details>
                                <?php endif; ?>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </section>
            <?php endif; ?>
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
            field.querySelector('span').textContent = name.value.trim() || 'tu hijo';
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
            next.querySelector('h4').textContent='Hoja '+(Math.floor(pages.children.length/2)+1)+' · Escena '+(n+1);
            pages.append(next);
        }
        event.target.hidden=pages.children.length>=16;
    });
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
        for (const link of sidebar.querySelectorAll('a')) {
            if (link.getAttribute('href') === section) link.setAttribute('aria-current', 'location');
            else link.removeAttribute('aria-current');
        }
    }
    markSection();
    addEventListener('hashchange', markSection);
</script>
</body>
</html>
