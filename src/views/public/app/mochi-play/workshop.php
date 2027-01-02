<?php
declare(strict_types=1);
use App\Services\MochiPlaySite;
use App\Services\MochiSoloService;
use App\Services\MochiWorkshop;
$state=$_SESSION['mochi_solo']??null;
$offline=isset($_GET['offline']);
if (!$state || $state['demo'] || (!$offline && ($state['phase']!=='STUDIO' || !in_array($state['content'],['paint','write','numbers','science'],true)))) {
    http_response_code(404);
    exit;
}
$base=MochiPlaySite::path('mochi/');
$profile=$offline ? [] : (new MochiSoloService())->workshop((string)($_COOKIE['mochi_local']??''),'open',[]);
header('Cache-Control: private, no-store');
header("Content-Security-Policy: default-src 'none'; script-src 'self'; media-src 'self'; connect-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self'; frame-ancestors 'self'; base-uri 'none'; form-action 'none'");
?>
<!doctype html>
<html lang="<?= $state['language']==='en'?'en':'es' ?>">
<head>
    <script defer src="<?= $base ?>voz.js?v=voice-3"></script>
    <?php require dirname(__DIR__,3).'/mochi-pwa.php'; ?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Mochi · <?= $state['language']==='en'?'Workshop':'Mi taller' ?></title>
<link rel="stylesheet" href="<?= $base ?>workshop.css?v=spell-1">
<script defer src="<?= $base ?>draw-art.js?v=4"></script>
<?php if ($offline || $state['content'] === 'paint'): ?>
<script defer src="<?= $base ?>coloring-pages.js?v=color-2"></script>
<script defer src="<?= $base ?>paint-films.js?v=color-2"></script>
<?php endif; ?>
<?php if ($offline || $state['content'] === 'numbers'): ?>
<script defer src="<?= $base ?>math-lessons.js?v=math-1"></script>
<?php endif; ?>
<script defer src="<?= $base ?>writing.js?v=1"></script>
<script defer src="<?= $base ?>workshop.js?v=spell-1"></script>
</head>
<body data-levels="<?= MochiWorkshop::NUMBER_LEVELS ?>" data-csrf="<?= $offline ? '' : htmlspecialchars(MochiPlaySite::csrf(),ENT_QUOTES) ?>" data-base="<?= $base ?>" data-entry="<?= $offline ? '' : $state['content'] ?>" data-profile="<?= htmlspecialchars(json_encode($profile,JSON_THROW_ON_ERROR),ENT_QUOTES) ?>">
<header>
  <button class="volver" id="v"></button><h1 id="t"></h1><span class="est" id="e"></span>
<?php if ($offline || $state['content'] === 'paint'): ?>
  <button id="paint-video" type="button" aria-haspopup="dialog" aria-controls="paint-film" hidden>
    <svg viewBox="0 0 32 32" aria-hidden="true" fill="currentColor">
      <rect x="2" y="6" width="21" height="20" rx="5"/>
      <path d="M22 13L30 8V24L22 19Z"/>
      <path d="M10 11L18 16L10 21Z" fill="#fff"/>
    </svg>
  </button>
<?php endif; ?>
</header>
<main id="m"></main>
<?php if ($offline || $state['content'] === 'paint'): ?>
<dialog id="paint-film" aria-labelledby="film-title">
  <div class="film-heading"><h2 id="film-title"></h2><button type="button" class="film-close" autofocus></button></div>
  <video playsinline muted preload="none" disablepictureinpicture></video>
  <div role="status"></div>
  <button type="button" class="film-again" hidden></button>
</dialog>
<?php endif; ?>
</body></html>
