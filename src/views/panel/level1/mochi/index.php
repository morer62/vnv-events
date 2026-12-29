<?php

use App\Services\MochiLesson;
use App\Services\MochiFamilyService;
use App\Services\MochiPairingService;
use App\Services\MochiParentService;
use App\Services\MochiPlaySite;
use App\Utils\SiteContext;

$user = MochiPlaySite::requireAdmin();
$ownerId = MochiPlaySite::adultId($user);
$families = MochiFamilyService::enabled();
$admin = $families && $user->getLevel()===1;
$invitation = '';
$service = new MochiParentService();
$csrf = MochiPlaySite::csrf();
$esc = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$notice = $_SESSION['mochi_parent_notice'] ?? '';
unset($_SESSION['mochi_parent_notice']);
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    MochiPlaySite::requireCsrf($_POST['csrf'] ?? null);
    try {
        $action = (string)($_POST['action'] ?? '');
        $profileId = (int)($_POST['profile_id'] ?? 0);
        if ($action === 'invite' && $admin) {
            $invitation = (new MochiFamilyService())->invite($ownerId);
        } elseif ($action === 'create') {
            $profileId = (new MochiPairingService())->createProfile(
                $ownerId, (string)($_POST['display_name'] ?? ''), (string)($_POST['language'] ?? '')
            );
            $notice = 'Profile created. Ready to play.';
        } elseif ($action === 'profile') {
            $service->saveProfile($ownerId, $profileId, $_POST);
            $notice = 'Profile saved.';
        } elseif ($action === 'solo') {
            MochiPlaySite::launchSolo($ownerId, $profileId);
        } elseif ($action === 'print') {
            $unit = MochiLesson::unit();
            require __DIR__ . '/sheet.php';
            exit;
        } elseif (in_array($action, ['pause', 'resume', 'end'], true)) {
            $service->control($ownerId, (int)($_POST['session_id'] ?? 0), $action);
            $notice = 'Session updated.';
        } elseif ($action === 'report') {
            $from = strtotime((string)($_POST['from'] ?? '') . ' 00:00:00');
            $to = strtotime((string)($_POST['to'] ?? '') . ' 23:59:59');
            if ($from === false || $to === false || date('Y-m-d', $from) !== $_POST['from']
                || date('Y-m-d', $to) !== $_POST['to']) {
                throw new DomainException('Choose a valid date range.');
            }
            $markdown = $service->report($ownerId, $profileId, $from, $to, (string)($_POST['notes'] ?? ''));
            header('Content-Type: text/markdown; charset=utf-8');
            header('Content-Disposition: attachment; filename="mochi-parent-report.md"');
            header('Content-Length: ' . strlen($markdown));
            echo $markdown;
            exit;
        } else {
            throw new DomainException('Choose an action.');
        }
        if (!$invitation) {
            $_SESSION['mochi_parent_notice'] = $notice;
            $anchor = in_array($action, ['profile', 'create'], true) ? '#profile-' . $profileId : '#sessions';
            header('Location: '.MochiPlaySite::path('panel/mochi') . $anchor, true, 303);
            exit;
        }
    } catch (DomainException $e) {
        $notice = $e->getMessage();
    } catch (Throwable $e) {
        error_log('[Mochi parent] ' . get_class($e));
        $notice = 'The action could not be completed. Please try again.';
    }
}
$profiles = $service->profiles($ownerId);
$sessions = $service->live($ownerId);
$unit = MochiLesson::unit();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Mochi · Parent dashboard</title>


    <link rel="stylesheet" href="<?= \App\Services\MochiPlaySite::path('mochi/parents.css?v=week-01') ?>">
    <script>
        // Never restore private dashboard content from a cached history entry.
        addEventListener('pagehide', () => { document.documentElement.hidden = true; });
        addEventListener('pageshow', event => { if (event.persisted) location.reload(); });
    </script>
</head>
<body class="mochi-parent">
<div class="layout">
    <nav class="side" aria-label="Parent navigation">
        <div class="brand"><span>VNV core</span>Mochi</div>
        <a class="active" href="<?= \App\Services\MochiPlaySite::path('panel/mochi') ?>" aria-current="page">Dashboard</a>
        <a href="#profiles">Profiles</a>
        <a href="#week-words" lang="es">Palabras de la semana</a>
        <a href="#sessions">Sessions</a>
        <?php if ($admin): ?><a href="#families">Familias</a><?php endif; ?>
        <?php if ($families): ?><a href="<?= MochiPlaySite::path('login?password=1') ?>">Cambiar contraseña</a>
        <?php else: ?><a href="<?= MochiPlaySite::path('mochi-play') ?>">Pair a remote</a><?php endif; ?>
        <a href="<?= \App\Services\MochiPlaySite::path('logout') ?>">Log out</a>
    </nav>
    <div>
        <header class="top"><strong><?= $admin ? 'Nivel 1 · Administración' : ($families?'Nivel 2 · Mi familia':'Parent workspace') ?></strong><span><?= $esc(SiteContext::siteName()) ?></span></header>
        <main class="content">
            <section class="hero">
                <span class="eyebrow">This week · <?= $esc($unit['title']) ?></span>
                <h1>Play, together.</h1>
                <p>Choose a profile to play on this device, or practice together offline.</p>
                <div class="actions">
                    <form action="<?= \App\Services\MochiPlaySite::path('panel/mochi') ?>" method="post" target="_blank" rel="noopener">
                        <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
                        <button name="action" value="print" class="button light">Print learning sheet ↗</button>
                    </form>
                    <a class="button outline" href="<?= \App\Services\MochiPlaySite::path('mochi-play?solo=1') ?>">Try the demo</a>
                </div>
            </section>
            <?php if ($notice): ?><p class="notice" role="status"><?= $esc($notice) ?></p><?php endif; ?>
            <?php if ($admin): ?>
                <section id="families" class="section card">
                    <h2>Invitar a una familia</h2>
                    <p>Comparte el código con un adulto. Solo se puede usar una vez y vence en 24 horas.</p>
                    <form method="post" action="<?= MochiPlaySite::path('panel/mochi') ?>#families">
                        <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
                        <button name="action" value="invite" class="button">Generar invitación</button>
                    </form>
                    <?php if ($invitation): ?>
                        <p class="notice" role="status">Código: <code style="overflow-wrap:anywhere"><?= $esc($invitation) ?></code></p>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
            <section id="profiles" class="section">
                <div class="heading">
                    <h2>Child profiles</h2>
                    <details class="create" <?= !$profiles ? 'open' : '' ?>>
                        <summary>Add a profile</summary>
                        <form class="card" action="<?= \App\Services\MochiPlaySite::path('panel/mochi') ?>" method="post">
                            <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
                            <label>First name or nickname<input name="display_name" maxlength="80" required autocomplete="off"></label>
                            <label>Language
                                <select name="language"><option value="es">Español</option><option value="en">English</option></select>
                            </label>
                            <button name="action" value="create" class="button">Create profile</button>
                        </form>
                    </details>
                </div>
                <p class="muted">Playing on this device signs you out of the parent dashboard. Sign in again when you return.</p>
                <div class="grid">
                    <?php foreach ($profiles as $p): ?>
                        <?php require __DIR__ . '/profile.php'; ?>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php require __DIR__ . '/week.php'; ?>
            <section id="sessions" class="section">
                <h2>Live sessions</h2>
                <div class="card">
                    <?php if (!$sessions): ?><p class="muted">No active play sessions.</p><?php endif; ?>
                    <?php foreach ($sessions as $session): ?>
                        <article class="session">
                            <div>
                                <strong><?= $esc($session['display_name']) ?></strong> · <?= $esc($session['status']) ?>
                                <p class="muted"><?= $esc($session['phase']) ?><?= $session['game_key'] ? ' · ' . $esc($session['game_key']) : '' ?> · <?= (int)$session['rounds_completed'] ?> correct actions</p>
                            </div>
                            <form action="<?= \App\Services\MochiPlaySite::path('panel/mochi') ?>" method="post" class="actions">
                                <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
                                <input type="hidden" name="session_id" value="<?= (int)$session['id'] ?>">
                                <?php if ($session['status'] === 'ACTIVE'): ?>
                                    <button class="button alt" name="action" value="pause">Pause</button>
                                <?php elseif ($session['status'] === 'PAUSED'): ?>
                                    <button class="button alt" name="action" value="resume">Resume</button>
                                <?php endif; ?>
                                <button class="button danger" name="action" value="end">End</button>
                            </form>
                        </article>
                    <?php endforeach; ?>
                    <?php if (!$families): ?><a class="button alt" href="<?= MochiPlaySite::path('mochi-play') ?>">Open TV screen for pairing</a><?php endif; ?>
                </div>
            </section>
        </main>
    </div>
</div>
</body>
</html>
