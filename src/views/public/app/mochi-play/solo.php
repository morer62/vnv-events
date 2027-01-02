<?php
declare(strict_types=1);

use App\Services\MochiPlaySite;

MochiPlaySite::requireSite();
if (isset($_GET['workshop'])) {
    require __DIR__.'/workshop.php';
    exit;
}
if (isset($_GET['game'])) {
    require __DIR__.'/level-screen.php';
    exit;
}
if (($_GET['solo'] ?? '') === '1' &&
    !isset($_GET['demo']) && empty($_SESSION['mochi_solo']) && !isset($_GET['remote'])) {
    $lang=($_GET['lang']??'es')==='en' ? 'en' : 'es';
    header('Location: '.MochiPlaySite::path('mochi-play?solo=1&demo=1&guided=1&lang='.$lang),true,302);
    exit;
}
$child=isset($_SESSION['mochi_solo']) && !$_SESSION['mochi_solo']['demo'];
$offlineShell=$child && isset($_GET['offline']);
$csrf = $offlineShell ? '' : MochiPlaySite::csrf();
$english=($_SESSION['mochi_solo']['language']??$_GET['lang']??'es')==='en';
if (isset($_SESSION['mochi_solo']) && !$_SESSION['mochi_solo']['demo']) {
    header('Permissions-Policy: camera=(), microphone=(self), geolocation=()');
}
$nonce = $child ? base64_encode(random_bytes(18)) : '';
$scripts = $child ? "'self' 'nonce-{$nonce}'" : "'self'";
$styles = $child ? "'self' 'unsafe-inline'" : "'self'";
header("Content-Security-Policy: default-src 'self'; script-src {$scripts}; style-src {$styles}; media-src 'self' blob:; img-src 'self' data:; font-src 'self' data:; connect-src 'self'; frame-src 'self' https://www.youtube-nocookie.com; object-src 'none'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
?>
<!doctype html>
<html lang="<?= $english?'en':'es' ?>">
<head>
    <?php require dirname(__DIR__,3).'/mochi-pwa.php'; ?>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex,nofollow">
    <title>Mochi · <?= $english?'Games and videos':'Juegos y videos' ?></title>
    <link rel="stylesheet" href="<?= MochiPlaySite::path('mochi/solo.css') ?>?v=collections-1">
    <?php $voiceAssets=\App\Services\MochiVoiceChoice::assets(); ?>
    <script src="<?= MochiPlaySite::path('mochi/voz.js') ?>?v=voice-2&amp;voice=<?= $voiceAssets['voice'] ?>" defer></script>
    <script src="<?= MochiPlaySite::path('mochi/videos.js') ?>?v=speech-2" defer></script>
    <script src="<?= MochiPlaySite::path('mochi/arcade.js') ?>?v=family5" defer></script>
    <script src="<?= MochiPlaySite::path('mochi/listen.js') ?>?v=setup-1" defer></script>
    <script src="<?= MochiPlaySite::path('mochi/leap.js') ?>?v=back" defer></script>
    <script src="<?= MochiPlaySite::path('mochi/flight.js') ?>?v=play-20261230b" defer></script>
    <script src="<?= MochiPlaySite::path('mochi/adventure.js') ?>?v=think-4" defer></script>
    <script src="<?= MochiPlaySite::path('mochi/weekly.js') ?>?v=collections-1" defer></script>
    <link rel="stylesheet" href="<?= MochiPlaySite::path('mochi/reader.css') ?>?v=bedtime-1">
    <script src="<?= MochiPlaySite::path('mochi/reader.js') ?>?v=space-3" defer></script>
    <script src="<?= MochiPlaySite::path('mochi/books.js') ?>?v=shelf" defer></script>
    <script src="<?= MochiPlaySite::path('mochi/dj.js') ?>?v=piano-1" defer></script>
    <link rel="stylesheet" href="<?= MochiPlaySite::path('mochi/draw.css') ?>?v=shelf-20261230">
    <script src="<?= MochiPlaySite::path('mochi/ink.js') ?>?v=play-20261230b" defer></script>
    <script src="<?= MochiPlaySite::path('mochi/draw-art.js') ?>?v=4" defer></script>
    <script src="<?= MochiPlaySite::path('mochi/draw-store.js') ?>?v=2" defer></script>
    <script src="<?= MochiPlaySite::path('mochi/draw.js') ?>?v=free-1" defer></script>
    <script src="<?= MochiPlaySite::path('mochi/studio.js') ?>?v=space-2" defer></script>
    <script src="<?= MochiPlaySite::path('mochi/remote.js') ?>?v=nav-1" defer></script>
    <?php if ($child): ?>
        <link rel="stylesheet" href="<?= MochiPlaySite::path('mochi/routines.css') ?>?v=fit-1">
        <script src="<?= MochiPlaySite::path('mochi/space-icons.js') ?>?v=3" defer></script>
        <script src="<?= MochiPlaySite::path('mochi/family-pause.js') ?>?v=marin-1" defer></script>
        <script src="<?= MochiPlaySite::path('mochi/routines.js') ?>?v=space-4" defer></script>
        <link rel="stylesheet" href="<?= MochiPlaySite::path('mochi/talk.css') ?>?v=voice-1">
        <script src="<?= MochiPlaySite::path('mochi/talk-vault.js') ?>?v=space-4" defer></script>
        <script src="<?= MochiPlaySite::path('mochi/talk-recognition.js') ?>?v=voice-1" defer></script>
        <script src="<?= MochiPlaySite::path('mochi/talk.js') ?>?v=setup-1" defer></script>
        <script src="<?= MochiPlaySite::path('mochi/writing.js') ?>?v=1" defer></script>
        <script src="<?= MochiPlaySite::path('mochi/path.js') ?>?v=path-10" defer></script>
    <?php endif ?>
    <script src="<?= MochiPlaySite::path('mochi/'.$voiceAssets['guide']) ?>?v=marin-1" defer></script>
    <script src="<?= MochiPlaySite::path('mochi/'.$voiceAssets['math']) ?>?v=marin-1" defer></script>
    <script src="<?= MochiPlaySite::path('mochi/guide.js') ?>?v=voice-2" defer></script>
    <script src="<?= MochiPlaySite::path('mochi/solo.js') ?>?v=collections-1"<?= $child ? ' nonce="'.$nonce.'"' : '' ?> defer></script>
</head>
<body>
<?php if (isset($_GET['demo']) && empty($_SESSION['mochi_solo'])): ?>
    <template id="sample-book"><?= htmlspecialchars(json_encode(json_decode(file_get_contents(dirname(__DIR__,5).'/content/mochi/books.json'),true)[0]), ENT_QUOTES, 'UTF-8') ?></template>
<?php endif; ?>
<div id="player" data-base="<?= MochiPlaySite::path('') ?>" data-offline="<?= $offlineShell?'1':'0' ?>" data-child="<?= $child?'1':'0' ?>" data-csrf="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
    <header>
        <div class="brand"><img alt="" src="<?= MochiPlaySite::path('mochi/art/wave.webp') ?>" width="56" height="56"> Mochi <b id="brand-word"><?= $english?'Play':'Juega' ?></b></div>
        <div class="tools">
            <?php if (!$child): ?><a id="adult-access" href="<?= MochiPlaySite::path('login') ?>"><?= $english?'Adult login':'Acceso de adultos' ?></a><?php endif; ?>
            <?php if ($child): ?>
                <button type="button" id="lock" aria-label="<?= $english?'Sign out':'Cerrar sesión' ?>"><span class="lock-icon" aria-hidden="true"></span></button>
                <div id="sun" aria-hidden="true"><span></span></div>
            <?php endif; ?>
            <button type="button" id="home" hidden><?= $english?'Back':'Volver' ?></button>
            <button type="button" id="sound-toggle" aria-pressed="false">
                <span aria-hidden="true">♪</span> <span id="sound-text"><?= $english?'Voice':'Voz' ?></span>
            </button>
        </div>
    </header>
    <main id="stage" aria-labelledby="title">
        <h1 id="title" tabindex="-1"><?= $english?'One moment…':'Un momento…' ?></h1>
        <noscript><?= $english?'Enable JavaScript to play.':'Activa JavaScript para jugar.' ?></noscript>
    </main>
    <div id="notice" role="status" aria-live="polite"></div>
    <?php if ($child): ?>
        <dialog id="learning-break"><h2></h2><button type="button"></button></dialog>
        <dialog id="idle-pause">
            <button type="button" id="idle-resume"><?= $english?'Keep playing':'Seguir jugando' ?></button>
        </dialog>
        <dialog id="parent-check">
            <form id="parent-form" method="post">
                <p id="parent-prompt"></p>
                <input type="password" name="password" required autocomplete="off" maxlength="72" aria-labelledby="parent-prompt">
                <p role="alert" id="parent-error"></p>
                <button type="button" id="parent-cancel"></button>
                <button type="submit" id="parent-submit"></button>
            </form>
        </dialog>
    <?php endif; ?>
    <footer>
        <span id="session"></span>
        <button type="button" id="reset" hidden><?= $english?'Another demo':'Otra demostración' ?></button>
    </footer>
</div>
</body>
</html>
