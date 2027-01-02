<?php
declare(strict_types=1);

use App\Services\MochiPlaySite;

$game = $_GET['game'] ?? '';
$child = isset($_SESSION['mochi_solo']) && !$_SESSION['mochi_solo']['demo'];
if (!is_string($game) || !isset(\App\Services\MochiActivities::LEVELS[$game]) || (!$child && ($game !== 'cars' || !isset($_GET['demo'])))) {
    http_response_code(404);
    exit;
}
$english = ($_SESSION['mochi_solo']['language'] ?? $_GET['lang'] ?? 'es') === 'en';
$base = MochiPlaySite::path('mochi/');
$pond = $game === 'leap';
$endless = in_array($game, \App\Services\MochiActivities::ENDLESS, true);
$laps = $child && in_array($game, \App\Services\MochiActivities::LAPS, true);
$arcade = !$pond && !$endless && $game !== 'cars';
$thinking = in_array($game, ['tubos','autobuses','vuelta','color-balloons'], true);
$version = $game === 'stars' ? 'patrol-1' : 'lot-4';
$sceneVersion = match ($game) {
    'blocks', 'neon', 'flight' => 'fun-4',
    'tubos', 'autobuses', 'vuelta', 'color-balloons' => 'fun-4',
    'arcoiris' => 'think-4',
    'fruit', 'aventura', 'leap', 'cars' => 'touch-1',
    'pandilla' => 'math-1',
    default => $version,
};
$title = htmlspecialchars(\App\Services\MochiGameLevels::NAMES[$game][(int)$english], ENT_QUOTES, 'UTF-8');
header('Permissions-Policy: camera=(), microphone='.($child ? '(self)' : '()').', geolocation=()');
header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; media-src 'self'; font-src 'self'; frame-ancestors 'self'; base-uri 'none'; form-action 'none'");
header('Cache-Control: private, no-store');
?>
<!doctype html>
<html lang="<?= $english ? 'en' : 'es' ?>">
<head>
    <script defer src="<?= $base ?>voz.js?v=voice-3"></script>
    <?php require dirname(__DIR__,3).'/mochi-pwa.php'; ?>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
    <title><?= $title ?> · Mochi</title>
    <link rel="stylesheet" href="<?= $base ?>levels.css?v=fun-4">
    <script src="<?= $base ?>listen.js?v=setup-1" defer></script>
    <script src="<?= $base ?>friends.js?v=fun-4" defer></script>
    <script src="<?= $base ?>challenges.js?v=<?= $version ?>" defer></script>
    <script src="<?= $base ?>level-runtime.js?v=fun-4" defer></script>
    <?php if ($arcade): ?>
        <?php if ($game === 'stars'): ?>
            <script src="<?= $base ?>star-patrol.js?v=<?= $version ?>" defer></script>
        <?php endif; ?>
        <script src="<?= $base ?>arcade-scene.js?v=pause-1" defer></script>
    <?php else: ?>
        <?php if ($game === 'lengua'): ?>
            <script src="<?= $base ?>matter.js?v=0.20.0" defer></script>
        <?php endif; ?>
        <script src="<?= $base ?><?= $thinking ? 'thinking' : $game ?>-scene.js?v=<?= $sceneVersion ?>" defer></script>
    <?php endif; ?>
</head>
<body class="<?= $game ?><?= $laps ? ' laps' : '' ?><?= $child ? '' : ' demo' ?>" data-art="<?= $base ?>art/wave.webp" data-base="<?= $base ?>" data-game="<?= $game ?>">
<?php if ($pond): ?>
    <template id="boards"><?= htmlspecialchars(file_get_contents(dirname(__DIR__,5).'/content/mochi/pond.json'), ENT_QUOTES, 'UTF-8') ?></template>
<?php endif; ?>
<canvas id="c" tabindex="0" aria-label="<?= $title ?>"></canvas>
<div class="hud">
 <button class="volver" id="volver"><svg width="24" height="20" viewBox="0 0 24 20" fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"><path d="M10 3 3 10l7 7M4 10h18"/></svg><span></span></button>
<?php if ($laps): ?><b class="tope" id="lugar"></b><?php endif; ?>
<?php if ($endless): ?>
 <b class="tope" id="lugar"></b><div class="pista"><i id="barra"></i></div><b class="tope b" id="luego"></b>
 <div class="dato">★ <span id="mon">0</span></div>
<?php elseif ($arcade): ?>
 <div class="pista"><i id="barra"></i></div>
 <?php if ($laps): ?><b class="tope b" id="luego"></b><?php endif; ?>
 <?php if (!$laps || $game==='cars'): ?><div class="dato lugar" id="<?= $laps ? 'position' : 'lugar' ?>"></div><?php endif; ?>
 <div class="dato" id="mon"></div>
<?php elseif ($pond): ?>
 <div class="pista"><i id="barra" style="background:#8be28a"></i></div>
 <?php if ($laps): ?><b class="tope b" id="luego"></b><?php endif; ?>
 <?php if (!$laps || $game==='cars'): ?><div class="dato lugar" id="<?= $laps ? 'position' : 'lugar' ?>"></div><?php endif; ?>
 <div class="dato"><svg width="26" height="26" viewBox="0 0 24 24"><path d="M12 12 19 5a10 10 0 1 1-4-2.500z" fill="#6fd77d"/></svg><span id="mon">0</span></div>
<?php else: ?>
 <div class="pista" id="pista"><i></i><b class="r" style="background:#3b82f6"></b><b class="r" style="background:#8b5cf6"></b><b class="r" style="background:#f59e0b"></b><b id="yo"></b><em><svg viewBox="0 0 26 30"><path d="M4 1v28" stroke="#1B3A4B" stroke-width="4" stroke-linecap="round"/><path d="M5 2h19v14H5z" fill="#fff"/><path d="M5 2h6.300v7H5zM17.600 2H24v7h-6.400zM11.300 9h6.300v7h-6.300z" fill="#1B3A4B"/></svg></em></div>
 <?php if ($laps): ?><b class="tope b" id="luego"></b><?php endif; ?>
 <?php if (!$laps || $game==='cars'): ?><div class="dato lugar" id="<?= $laps ? 'position' : 'lugar' ?>"></div><?php endif; ?>
 <div class="dato"><svg width="26" height="26" viewBox="0 0 24 24"><path d="m12 1.500 3.200 6.700 7.300 1-5.300 5.100 1.300 7.300L12 18l-6.500 3.600 1.300-7.300L1.500 9.200l7.300-1z" fill="#FFD84D"/></svg><span id="mon">0</span></div>
<?php endif; ?>
 <button class="redondo" id="son" aria-label="<?= $english ? 'Sound' : 'Sonido' ?>"></button>
 <?php if ($child): ?>
 <button type="button" id="game-pause" aria-pressed="false"><?= $english ? 'Pause' : 'Pausa' ?></button>
 <?php endif; ?>
</div>
<div id="challenge" role="status" hidden></div>
<button class="pide" id="pide"><span></span><img alt=""></button>
<div class="capa on" id="menu">
 <section id="inicio-juego" aria-labelledby="titulo-juego">
  <h1 id="titulo-juego"><?= $title ?></h1>
  <div class="escena-inicio" aria-hidden="true">
   <img id="adorno-izq" alt="">
   <?php if ($game === 'stars'): ?>
    <img id="planeta" alt="">
   <?php endif; ?>
   <img id="retrato" alt="">
   <img id="adorno-der" alt="">
  </div>
  <div class="inicio-accion">
   <button class="gran" id="jugar" type="button" aria-describedby="nivel-elegido">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4a2 2 0 0 1 3-1.7l13 8a2 2 0 0 1 0 3.4l-13 8A2 2 0 0 1 5 20Z" fill="currentColor"/></svg>
    <?= $english ? 'Play!' : '¡Jugar!' ?>
   </button>
   <div id="nivel-elegido"></div>
  </div>
  <div class="fila inicio-opciones">
   <button class="sec" id="niveles" type="button" aria-controls="mapa"><?= $english ? 'Levels' : 'Niveles' ?></button>
   <button class="sec" id="ropab" type="button" hidden></button>
  </div>
  <button class="redondo" id="mic" type="button" hidden></button>
 </section>
 <div class="mapa" id="mapa" hidden><div class="lienzo" id="lienzo"></div></div>
</div>
<div class="capa" id="ropa"><div class="centro"><h1 id="ropat"></h1><div id="amigos"></div><button class="gran" id="listo"></button></div></div>
<div class="capa" id="fin" role="status"><div class="centro">
 <img class="rana" id="r2" alt=""><svg class="copa" viewBox="0 0 200 200"><path d="M46 40H14c0 44 18 66 46 68M154 40h32c0 44-18 66-46 68" fill="none" stroke="#e09a00" stroke-width="14" stroke-linecap="round"/><path d="M42 22h116c4 66-12 104-58 112C54 126 38 88 42 22z" fill="#ffd23f"/><path d="M58 32h22c-2 40 4 70 12 88-24-12-36-46-34-88z" fill="#fff3a8"/><path d="M88 130h24v28H88z" fill="#e09a00"/><path d="M60 156h80v26H60z" fill="#176550"/></svg><h1 id="ftit"></h1><p class="fsub" id="fsub"></p><div class="estrellas" id="est"></div><?php if ($game === 'blocks'): ?><canvas id="picture" width="360" height="182" aria-hidden="true"></canvas><?php endif; ?><?php if ($game === 'cars'): ?><div class="podio" id="podio"></div><?php endif; ?>
 <div class="fila"><button class="gran" id="sig"></button><button class="gran" id="otra"></button><button class="sec" id="cambia" hidden></button><button class="sec" id="amapa"></button></div></div></div>
<?php if ($thinking): ?>
<div class="ayu" id="ayu"></div>
<?php endif; ?>
<canvas id="fiesta"></canvas>
</body>
</html>
