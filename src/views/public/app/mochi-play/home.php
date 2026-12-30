<?php
declare(strict_types=1);
use App\Services\MochiPlaySite;
use App\Services\LoginService;

MochiPlaySite::requireSite();
$path = static fn(string $value) => htmlspecialchars(MochiPlaySite::path($value), ENT_QUOTES, 'UTF-8');
$logged = LoginService::getSession() !== null;
$child = isset($_SESSION['mochi_solo']) && !($_SESSION['mochi_solo']['demo'] ?? true);
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mochi Educativo · Juegos y videos para aprender en familia</title>
  <link rel="stylesheet" href="<?= $path('mochi/families.css?v=design1') ?>">
  <link rel="icon" href="<?= $path('mochi/art/wave.webp') ?>">
</head>
<body class="family-site">
  <header>
    <a class="brand" href="<?= $path('') ?>"><img src="<?= $path('mochi/art/wave.webp') ?>" alt="" width="48" height="48">Mochi</a>
    <nav aria-label="Cuenta familiar">
      <?php if ($logged): ?>
        <a class="cta" href="<?= $path('panel/mochi') ?>">Mi familia</a>
      <?php else: ?>
        <a href="<?= $path('login') ?>">Iniciar sesión</a>
        <a class="cta" href="<?= $path('signup') ?>">Crear cuenta</a>
      <?php endif; ?>
    </nav>
  </header>
  <main>
    <section class="welcome">
      <div>
        <p class="kicker">Mochi Educativo · Aprender en familia</p>
        <h1>¡Hola! Soy Mochi.<br><em>¿Jugamos?</em></h1>
        <p>Descubre animales, escucha palabras y juega con los colores. Une lo que ves con lo que dices, a tu ritmo.</p>
        <div class="options">
          <?php if ($logged): ?>
            <a class="cta" href="<?= $path('panel/mochi') ?>">Elegir un perfil</a>
          <?php elseif ($child): ?>
            <a class="cta" href="<?= $path('mochi-play?solo=1') ?>">Volver a jugar</a>
          <?php else: ?>
            <a class="cta" href="<?= $path('signup') ?>">Crear cuenta</a>
            <a class="cta light" href="<?= $path('login') ?>">Iniciar sesión</a>
            <a href="<?= $path('mochi-play?solo=1') ?>">Probar sin cuenta</a>
          <?php endif; ?>
        </div>
      </div>
      <img src="<?= $path('mochi/art/listen.webp') ?>" width="440" height="440" alt="Mochi, la ranita de ojos dorados" fetchpriority="high">
    </section>
    <section class="features" aria-label="Cómo funciona Mochi">
      <article><span>01</span><h2>Una cuenta familiar</h2><p>Entra con tu correo y contraseña. Crea un perfil para cada niño y elige el idioma y el tiempo de juego.</p></article>
      <article><span>02</span><h2>Juegos y videos</h2><p>Elige una historia, un juego o un video. Pueden señalar, repetir o jugar juntos.</p></article>
      <article><span>03</span><h2>Su propio espacio</h2><p>Cada niño entra con su usuario y contraseña. Para cerrar la sesión se necesita la contraseña del adulto.</p></article>
    </section>
  </main>
  <footer>Mochi Educational · Desarrollado por VNV Events</footer>
</body>
</html>
