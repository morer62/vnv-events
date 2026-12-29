<?php
declare(strict_types=1);

use App\Services\MochiPlaySite;

MochiPlaySite::requireSite();
$csrf = MochiPlaySite::csrf();
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; media-src 'self'; img-src 'self'; connect-src 'self'; object-src 'none'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex,nofollow">
    <meta name="theme-color" content="#f8f6ee">
    <title>Mochi · Juegos y videos</title>
    <link rel="stylesheet" href="<?= \App\Services\MochiPlaySite::path('mochi/solo.css') ?>?v=family3">
    <script src="<?= MochiPlaySite::path('mochi/videos.js') ?>?v=family3" defer></script>
    <script src="<?= \App\Services\MochiPlaySite::path('mochi/arcade.js') ?>?v=arcade1" defer></script>
    <script src="<?= \App\Services\MochiPlaySite::path('mochi/solo.js') ?>?v=family4" defer></script>
</head>
<body>
<div id="player" data-base="<?= MochiPlaySite::path('') ?>" data-csrf="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
    <header>
        <div class="brand"><span aria-hidden="true">✦</span> Mochi <b id="brand-word">Juega</b></div>
        <div class="tools">
            <a id="adult-access" href="<?= MochiPlaySite::path('login') ?>">Acceso de adultos</a>
            <button type="button" id="home" hidden>Inicio</button>
            <button type="button" id="sound-toggle" aria-pressed="false">
                <span aria-hidden="true">♪</span> <span id="sound-text">Voz</span>
            </button>
        </div>
    </header>
    <main id="stage" aria-labelledby="title">
        <h1 id="title" tabindex="-1">Un momento…</h1>
        <noscript>Activa JavaScript para jugar. Enable JavaScript to play.</noscript>
    </main>
    <div id="notice" role="status" aria-live="polite"></div>
    <footer>
        <span id="session"></span>
        <button type="button" id="reset" hidden>Otra demostración</button>
    </footer>
</div>
</body>
</html>
