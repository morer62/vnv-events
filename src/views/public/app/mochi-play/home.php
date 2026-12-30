<?php
declare(strict_types=1);
use App\Services\MochiPlaySite;

MochiPlaySite::requireSite();
header('X-Robots-Tag: index, follow');
$lang=($_GET['lang']??'')==='en'?'en':'es';
$en=$lang==='en';
$path=static fn(string $value)=>htmlspecialchars(MochiPlaySite::path($value),ENT_QUOTES,'UTF-8');
$copy=[
    ['Para niños que están encontrando su voz', 'For kids finding their voice'],
    ['Aquí, hablar hace que el juego avance.', 'Here, talking moves the game.'],
    ['Videos cortos, aventuras y cuentos que invitan a tu hijo a decir palabras nuevas. Sin anuncios y con un tiempo que tú decides.', 'Short videos, adventures and stories that invite your child to say new words. No ads, and you set the time.'],
    ['Probar Mochi', 'Try Mochi'],
    ['Crear cuenta', 'Create account'],
    ['La pantalla también sabe escuchar', 'A screen that listens, too'],
    ['<strong>Ve.</strong> Un video de 2 a 3 minutos presenta 5 palabras de todos los días: agua, ayuda, más.', '<strong>Watch.</strong> A 2 to 3 minute video introduces 5 everyday words: water, help, more.'],
    ['<strong>Dice.</strong> Mochi espera su turno y lo escucha. Un sonido, una palabra o una frase: cada intento cuenta.', '<strong>Say.</strong> Mochi waits and listens. A sound, a word or a phrase: every try counts.'],
    ['<strong>Juega.</strong> Su voz enciende el turbo del carrito, y las palabras vuelven a aparecer en el juego.', '<strong>Play.</strong> Their voice fires up the car\'s turbo, and the words come back in the game.'],
    ['Un espacio con su nombre', 'A place with their name on it'],
    ['5 palabras por video y un cierre para decirlas juntos.', '5 words per video, and time to say them together.'],
    ['Carritos, saltos y estrellas. Si choca, rebota y sigue.', 'Cars, jumps and stars. If they crash, they bounce and keep going.'],
    ['Historias cortas para dormir, con cada palabra iluminada al leerla.', 'Short bedtime stories, with each word lighting up as it\'s read.'],
    ['Un lugar para pintar, trazar letras y escribir sus palabras.', 'A place to paint, trace letters and write their words.'],
    ['Tú marcas el ritmo', 'You set the pace'],
    ['<strong>El tiempo.</strong> Eliges cuántos minutos juega. Cuando se acaban, Mochi se duerme.', '<strong>The time.</strong> You choose how many minutes they play. When time\'s up, Mochi goes to sleep.'],
    ['<strong>El punto de partida.</strong> Sonidos, palabras o frases: cada niño empieza donde está hoy.', '<strong>The starting point.</strong> Sounds, words or phrases: each child starts where they are today.'],
    ['<strong>El avance.</strong> Ves qué palabras practicó y qué frase usar en casa.', '<strong>The progress.</strong> See which words they practiced and which phrase to use at home.'],
    ['<strong>Su espacio.</strong> Entra con su propio usuario, y para salir hace falta tu contraseña.', '<strong>Their space.</strong> They have their own login, and signing out takes your password.'],
    ['Sin anuncios ni enlaces a otros sitios.', 'No ads or links to other sites.'],
    ['El micrófono se activa solo si tú quieres. No grabamos ni enviamos su voz.', 'The microphone is on only if you want it. We don\'t record or send their voice.'],
    ['Solo tu familia ve sus palabras y su avance.', 'Only your family sees their words and progress.'],
    ['Mochi nació en casa', 'Mochi started at home'],
    ['Lo hice para mis hijos. Quería que el rato de tablet tuviera sentido: que jugaran, se rieran y terminaran con ganas de contarme algo. Hoy lo comparto con familias amigas.', 'I built it for my kids. I wanted tablet time to mean something: to play, to laugh, and to finish with something they wanted to tell me. Today I\'m sharing it with families we know.'],
    ['Jonathan, papá y creador de Mochi', 'Jonathan, dad and creator of Mochi'],
    ['<strong>¿Para qué edades es?</strong> Está pensado para niños de 3 a 7 años. Cada uno empieza según cómo se comunica hoy.', '<strong>What ages is it for?</strong> It\'s designed for kids ages 3 to 7. Each one starts from how they communicate today.'],
    ['<strong>¿Y si mi hijo todavía no habla?</strong> Puede empezar con sonidos. Si se queda en silencio, Mochi dice la palabra con él y el juego continúa.', '<strong>What if my child isn\'t talking yet?</strong> They can start with sounds. If they stay quiet, Mochi says the word with them and the game goes on.'],
    ['<strong>¿Reemplaza la terapia?</strong> No. Es una forma de practicar jugando. Puedes descargar el avance y compartirlo con su terapeuta.', '<strong>Does it replace therapy?</strong> No. It\'s a way to practice through play. You can download their progress and share it with their therapist.'],
    ['<strong>¿Cuánto cuesta?</strong> Hoy es gratis.', '<strong>How much does it cost?</strong> It\'s free today.'],
    ['Dale unos minutos. Escucha qué pasa.', 'Give it a few minutes. Listen to what happens.'],
    ['Probar Mochi', 'Try Mochi'],
    ['Crear cuenta', 'Create account'],
    ['Mochi · Creado por VNV Events', 'Mochi · Created by VNV Events'],
];
$t=static fn(int $i)=>$copy[$i][(int)$en];
$title=$en?'Mochi · Games, videos and stories to encourage kids to talk':'Mochi · Juegos, videos y cuentos para animar a los niños a hablar';
$description=$t(2);
$media='https://mochi.vnvevents.com/learn/mochi/art/share-'. $lang .'.webp';
$actions=static function() use($path,$lang,$t) { ?>
    <div class="options">
        <a class="cta" href="<?= $path('mochi-play?solo=1&demo=1&lang='.$lang) ?>"><?= $t(3) ?></a>
        <a class="cta light" href="<?= $path('signup?lang='.$lang) ?>"><?= $t(4) ?></a>
    </div>
<?php };
?>
<!doctype html>
<html lang="<?= $lang ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $title ?></title>
  <meta name="description" content="<?= $description ?>">
  <meta property="og:title" content="<?= $title ?>">
  <meta property="og:description" content="<?= $description ?>">
  <meta property="og:image" content="<?= $media ?>">
  <meta property="og:type" content="website">
  <meta name="twitter:card" content="summary_large_image">
  <link rel="canonical" href="https://mochi.vnvevents.com/learn/<?= $en?'?lang=en':'' ?>">
  <link rel="alternate" hreflang="es" href="https://mochi.vnvevents.com/learn/">
  <link rel="alternate" hreflang="en" href="https://mochi.vnvevents.com/learn/?lang=en">
  <link rel="preload" href="<?= $path('mochi/fredoka.woff2') ?>" as="font" type="font/woff2" crossorigin>
  <link rel="preload" href="<?= $path('mochi/nunito.woff2') ?>" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= $path('mochi/families.css?v=parents1') ?>">
  <link rel="icon" href="<?= $path('mochi/art/logo.webp') ?>">
</head>
<body class="family-site">
  <header>
    <a class="brand" href="<?= $path('?lang='.$lang) ?>"><img src="<?= $path('mochi/art/logo.webp') ?>" alt="" width="64" height="64">Mochi</a>
    <nav>
      <a href="<?= $path('?lang='.($en?'es':'en')) ?>" lang="<?= $en?'es':'en' ?>"><?= $en?'Español':'English' ?></a>
      <a href="<?= $path('login'.($en?'?lang=en':'')) ?>"><?= $en?'Sign in':'Iniciar sesión' ?></a>
      <a class="cta" href="<?= $path('signup?lang='.$lang) ?>"><?= $t(4) ?></a>
    </nav>
  </header>
  <main>
    <section class="hero">
      <div>
        <p class="eyebrow"><?= $t(0) ?></p>
        <h1><?= $t(1) ?></h1>
        <p><?= $t(2) ?></p>
        <?php $actions(); ?>
      </div>
      <img class="listener" src="<?= $path('mochi/art/listen.webp') ?>" width="480" height="480" alt="Mochi" fetchpriority="high">
    </section>
    <section>
      <h2><?= $t(5) ?></h2>
      <div class="steps">
        <?php foreach (['videos','listen','cars'] as $i=>$key): ?>
            <article><img src="<?= $path('mochi/art/'.$key.'.webp') ?>" alt="" width="150" height="150"><p><?= $t(6+$i) ?></p></article>
        <?php endforeach; ?>
      </div>
    </section>
    <section>
      <h2><?= $t(9) ?></h2>
      <div class="modules">
        <?php foreach (['videos','cars','stories','studio'] as $i=>$key): ?>
            <article><img src="<?= $path('mochi/art/'.$key.'.webp') ?>" alt="" width="180" height="180">
                <h3><?= $en?['Videos','Adventures','Story Time','My Studio'][$i]:['Videos','Aventuras','Cuentacuentos','Mi taller'][$i] ?></h3>
                <p><?= $t(10+$i) ?></p>
            </article>
        <?php endforeach; ?>
      </div>
    </section>
    <section class="pace">
      <div><h2><?= $t(14) ?></h2>
        <?php for ($i=15;$i<=18;$i++): ?><p><?= $t($i) ?></p><?php endfor; ?>
      </div>
      <img src="<?= $path('mochi/art/dashboard-'.$lang.'.webp') ?>" alt="<?= $en?'Example family dashboard':'Ejemplo del panel familiar' ?>" width="880" height="680" loading="lazy">
    </section>
    <section class="safe">
      <?php foreach (['frog','listen','bear'] as $i=>$key): ?>
        <p><img src="<?= $path('mochi/art/'.$key.'.webp') ?>" width="68" height="68" alt=""><?= $t(19+$i) ?></p>
      <?php endforeach; ?>
    </section>
    <section class="origin">
      <img src="<?= $path('mochi/art/goodnight.webp') ?>" width="420" height="420" alt="" loading="lazy">
      <div><h2><?= $t(22) ?></h2><p><?= $t(23) ?></p><p><strong><?= $t(24) ?></strong></p></div>
    </section>
    <section class="faq">
      <?php for ($i=25;$i<=28;$i++):
        [$question,$answer]=explode('</strong>',$t($i)); ?>
        <details><summary><?= $question ?></strong></summary><p><?= $answer ?></p></details>
      <?php endfor; ?>
    </section>
    <section class="outro"><h2><?= $t(29) ?></h2><?php $actions(); ?></section>
  </main>
  <footer><?= $t(32) ?></footer>
</body>
</html>
