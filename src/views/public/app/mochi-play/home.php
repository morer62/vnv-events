<?php
declare(strict_types=1);

use App\Services\MochiHome;
use App\Services\MochiPlaySite;

MochiPlaySite::requireSite();
$lang=MochiHome::language();
$en=$lang==='en';
$base=MochiPlaySite::path('');
$site=parse_url(\App\Utils\SiteContext::publicBaseUrl());
$origin=$site['scheme'].'://'.$site['host'].(isset($site['port'])?':'.$site['port']:'');
if (isset($_GET['home_event'])) {
    MochiHome::event($lang);
}
if (parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH)==='/' && $base!=='/') {
    header('Vary: Accept-Language, Cookie');
    header('Location: /'.$lang,true,302);
    exit;
}
header('X-Robots-Tag: index, follow');
header('Permissions-Policy: camera=(), microphone=(self), geolocation=()');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self'; connect-src 'self'; object-src 'none'; frame-ancestors 'none'; base-uri 'none'");
setcookie('mochi_lang',$lang,['path'=>'/','expires'=>time()+31536000,'secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
$t=static fn(string $es,string $enText): string=>$en?$enText:$es;
$path=static fn(string $url):string=>htmlspecialchars($base.$url,ENT_QUOTES,'UTF-8');
$canonical=$origin.'/'.$lang;
$title=$t('Mochi | Aprendizaje y Apoyo al Habla para niños','Mochi Learning & Speech Support for Kids');
$description=$t('Aventuras, videos, cuentos y dibujos que invitan a tu hijo a decir palabras nuevas. Sin anuncios y con un tiempo que tú decides.',
    'Adventures, videos, stories and drawings that invite your child to say new words. No ads, and you set the time.');
$try=$path('mochi-play?solo=1&demo=1&guided=1&lang='.$lang);
$login=$path('login?lang='.$lang);
$signup=$path('signup?lang='.$lang);
$space=$path('panel/mochi');
$active=MochiHome::signedIn();
$share='https://wa.me/?text='.rawurlencode($t('Mira Mochi, un juego donde los niños avanzan hablando: ','Take a look at Mochi, a game kids move by talking: ').$canonical);
?>
<!doctype html>
<html lang="<?= $lang ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= $title ?></title>
  <meta name="description" content="<?= $description ?>">
  <meta property="og:title" content="<?= $title ?>">
  <meta property="og:description" content="<?= $description ?>">
  <meta property="og:url" content="<?= $canonical ?>">
  <meta property="og:image" content="<?= $origin.$path('mochi/art/home-share-'.$lang.'.webp') ?>">
  <meta property="og:type" content="website">
  <meta property="og:locale" content="<?= $en?'en_US':'es_US' ?>">
  <meta name="twitter:card" content="summary_large_image">
  <link rel="canonical" href="<?= $canonical ?>">
  <link rel="alternate" hreflang="es" href="<?= $origin ?>/es">
  <link rel="alternate" hreflang="en" href="<?= $origin ?>/en">
  <link rel="alternate" hreflang="x-default" href="<?= $origin ?>/">
  <link rel="icon" href="<?= $path('mochi/art/logo.webp') ?>">
  <link rel="preload" href="<?= $path('mochi/fredoka.woff2') ?>" as="font" type="font/woff2" crossorigin>
  <link rel="preload" href="<?= $path('mochi/nunito.woff2') ?>" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= $path('mochi/home.css?v=4') ?>">
  <script src="<?= $path('mochi/listen.js?v=2') ?>" defer></script>
  <script src="<?= $path('mochi/home.js?v=3') ?>" defer></script>
</head>
<body data-base="<?= $base ?>" data-active="<?= (int)$active ?>" <?= $base!=='/' && session_status()!==PHP_SESSION_ACTIVE?'data-checking':'' ?>>
<div id="checking" role="status"><img src="<?= $path('mochi/art/logo.webp') ?>" alt="Mochi">
<span><?= $t('Cargando…','Loading…') ?></span></div>
<header>
<div class="w nav" role="navigation">
<a class="logo" href="#top">
<img src="<?= $path('mochi/art/logo.webp') ?>"  alt="">
<span>
<b>Mochi</b>
<small>
<?= $t('Aprendizaje y Apoyo al Habla','Learning & Speech Support') ?>
</small>
</span>
</a>
<a class="l" href="#como">
<?= $t('Cómo funciona','How it works') ?>
</a>
<a class="l" href="#adentro">
<?= $t('Qué hay adentro','What’s inside') ?>
</a>
<a class="l" href="#papas">
<?= $t('Para papás','For parents') ?>
</a>
<div class="lang" role="group" aria-label="<?= $t('Idioma','Language') ?>">
<a href="/es" hreflang="es" data-l="es" <?= $en?'':'aria-current="page"' ?>>ES</a>
    <a href="/en" hreflang="en" data-l="en" <?= $en?'aria-current="page"':'' ?>>EN</a>
</div>
<a class="l" <?= $active?'hidden':'' ?> data-action="login" href="<?= $active?$space:$login ?>">
<?= $active?$t('Ir a mi espacio','Go to my space'):$t('Iniciar sesión','Log in') ?>
</a>
<a class="bt n" data-action="try" href="<?= $active?$space:$try ?>">
<?= $active?$t('Ir a mi espacio','Go to my space'):$t('Probar Mochi','Try Mochi') ?>
</a>
<button class="nm" aria-label="<?= $t('Menú','Menu') ?>" aria-controls="mm" aria-expanded="false" id="nm">
<svg viewBox="0 0 22 18" stroke="#1B3A4B" stroke-width="3" stroke-linecap="round">
<path d="M2 3h18M2 9h18M2 15h18"/>
</svg>
</button>
</div>
<div class="mm" id="mm">
<a href="#como">
<?= $t('Cómo funciona','How it works') ?>
</a>
<a href="#adentro">
<?= $t('Qué hay adentro','What’s inside') ?>
</a>
<a href="#papas">
<?= $t('Para papás','For parents') ?>
</a>
<a data-action="login" href="<?= $active?$space:$login ?>">
<?= $active?$t('Ir a mi espacio','Go to my space'):$t('Iniciar sesión','Log in') ?>
</a>
<a <?= $active?'hidden':'' ?> data-action="signup" href="<?= $active?$space:$signup ?>">
<?= $t('Crear cuenta gratis','Create a free account') ?>
</a>
</div>
</header>
<main id="top">
<section class="hero">
<div class="w hg">
<div>
<div class="eb">
<?= $t('Para niños que están encontrando su voz','For kids finding their voice') ?>
</div>
<h1>
<?= $t('Aquí, <em>hablar</em> hace que el juego avance.','Here, <em>talking</em> moves the game.') ?>
</h1>
<p class="ld">
<?= $t('Aventuras, videos, cuentos y dibujos que invitan a tu hijo a decir palabras nuevas. Sin anuncios y con un tiempo que tú decides.','Adventures, videos, stories and drawings that invite your child to say new words. No ads, and you set the time.') ?>
</p>
<div class="cta">
<a class="bt" data-action="try" href="<?= $active?$space:$try ?>">
<?= $active?$t('Ir a mi espacio','Go to my space'):$t('Probar Mochi','Try Mochi') ?>
</a>
<a class="bt s" <?= $active?'hidden':'' ?> data-action="signup" href="<?= $active?$space:$signup ?>">
<?= $t('Crear cuenta gratis','Create a free account') ?>
</a>
</div>
<p class="fine">
<?= $t('En español e inglés. Para tablet, teléfono y computadora.','In English and Spanish. For tablet, phone and computer.') ?>
</p>
</div>
<div class="mo">
<span class="ch a">
<?= $t('¡Vamos!','Go!') ?>
</span>
<span class="ch b">
<?= $t('más agua','more water') ?>
</span>
<span class="ch c">
<?= $t('¡Ayuda!','Help!') ?>
</span>
<img src="<?= $path('mochi/art/listen.webp') ?>" fetchpriority="high" alt="">
</div>
</div>
</section>
<section class="voice-section">
<div class="w">
<div class="demo" id="demo">
<h2>
<?= $t('Pruébalo con tu voz','Try it with your voice') ?>
</h2>
<p>
<?= $t('Toca el micrófono y di “¡Vamos!”. Así enciende tu hijo el turbo de su carrito.','Tap the microphone and say “Go!”. That’s how your child fires up the car’s turbo.') ?>
</p>
<div class="cta db">
<button class="bt" id="mic">
<svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round">
<rect x="9" y="3" width="6" height="11" rx="3" fill="currentColor"/>
<path d="M5 11a7 7 0 0 0 14 0M12 18v3"/>
</svg>
<span>
<?= $t('Hablar','Talk') ?>
</span>
<span class="wv" aria-hidden="true">
<i>
</i>
<i>
</i>
<i>
</i>
<i>
</i>
<i>
</i>
</span>
</button> <button class="bt s" id="ver">
<?= $t('Verlo sin micrófono','Watch without a microphone') ?>
</button>
</div>
<div class="st" id="st" aria-live="polite">
<?= $t('Tu voz no se graba ni se envía.','Your voice isn’t recorded or sent.') ?>
</div>
<div class="road" aria-hidden="true">
<div class="car">
<div class="tr2">
</div>
<img src="<?= $path('mochi/art/cars.webp') ?>"  alt="">
</div>
</div>
</div>
</div>
</section>
<section id="como">
<div class="w">
<h2>
<?= $t('La pantalla también sabe escuchar','A screen that listens, too') ?>
</h2>
<div class="g3">
<div>
<div class="pc sage">
<img src="<?= $path('mochi/art/word-1.webp') ?>" width="192" height="192" loading="lazy" alt="">
</div>
<h3>
<?= $t('Ve','Watch') ?>
</h3>
<p>
<?= $t('Un video corto presenta 5 palabras de todos los días.','A short video introduces 5 everyday words.') ?>
</p>
</div>
<div>
<div class="pc corn">
<div class="pic2">
<img loading="lazy" src="<?= $path('mochi/art/listen.webp') ?>"  alt="">
<b>
<?= $t('¡agua!','water!') ?>
</b>
</div>
</div>
<h3>
<?= $t('Dice','Say') ?>
</h3>
<p>
<?= $t('Mochi espera su turno y lo escucha. Un sonido, una palabra o una frase: cada intento cuenta.','Mochi waits and listens. A sound, a word or a phrase: every try counts.') ?>
</p>
</div>
<div>
<div class="pc blue">
<img src="<?= $path('mochi/art/cars.webp') ?>" width="212" height="212" loading="lazy" alt="">
</div>
<h3>
<?= $t('Juega','Play') ?>
</h3>
<p>
<?= $t('Su voz enciende superpoderes. Si hoy no quiere hablar, el juego sigue.','Their voice unlocks superpowers. If they don’t feel like talking today, the game goes on.') ?>
</p>
</div>
</div>
</div>
</section>
<section class="in" id="adentro">
<div class="w">
<h2>
<?= $t('Un espacio con su nombre','A place with their name on it') ?>
</h2>
<div class="g2">
<article class="card blue">
<div class="shot">
          <img loading="lazy" decoding="async" width="1100" height="704" src="<?= $path('mochi/art/home-adventures-'.$lang.'.webp') ?>" alt="">
        </div>
<h3>
<?= $t('Aventuras','Adventures') ?>
</h3>
<p>
<?= $t('Juegos con reto de verdad. Si se cae, vuelve a jugar en un segundo.','Games with a real challenge. If they fall, they’re back in a second.') ?>
</p>
</article>
<article class="card sage">
<div class="shot">
          <img loading="lazy" decoding="async" width="1100" height="704" src="<?= $path('mochi/art/home-videos-'.$lang.'.webp') ?>" alt="">
        </div>
<h3>
<?= $t('Videos','Videos') ?>
</h3>
<p>
<?= $t('5 palabras de todos los días y un cierre para decirlas juntos.','5 everyday words, and time to say them together.') ?>
</p>
</article>
<article class="card lavender">
<div class="shot">
          <img loading="lazy" decoding="async" width="1100" height="704" src="<?= $path('mochi/art/home-stories-'.$lang.'.webp') ?>" alt="">
        </div>
<h3>
<?= $t('Cuentacuentos','Story Time') ?>
</h3>
<p>
<?= $t('Un libro que se lee solo, con cada palabra iluminada.','A book that reads itself, with each word lighting up.') ?>
</p>
</article>
<article class="card coral">
<div class="shot">
          <img loading="lazy" decoding="async" width="1100" height="704" src="<?= $path('mochi/art/home-draw-'.$lang.'.webp') ?>" alt="">
        </div>
<h3>
<?= $t('Dibujar','Draw') ?>
</h3>
<p>
<?= $t('Elige un color, pinta y el dibujo cobra vida.','Pick a color, paint, and the drawing comes to life.') ?>
</p>
</article>
</div>
<p class="more">
<?= $t('Y Mi taller, para trazar letras, escribir y hacer música.','And My Studio, for tracing letters, writing and making music.') ?>
</p>
</div>
</section>
<section class="pa" id="papas">
<div class="w">
<div class="pg">
<div>
<h2>
<?= $t('Tú marcas el ritmo','You set the pace') ?>
</h2>
<ul>
<li>
<b>
<?= $t('El tiempo','The time') ?>
</b>
<?= $t('Al principio, explora libremente. Cuando quieras, pones minutos a cada parte.','At first, they explore freely. Whenever you want, set minutes for each part.') ?>
</li>
<li>
<b>
<?= $t('El punto de partida','The starting point') ?>
</b>
<?= $t('Sonidos, palabras o frases: cada niño empieza donde está hoy.','Sounds, words or phrases: each child starts where they are today.') ?>
</li>
<li>
<b>
<?= $t('El avance','The progress') ?>
</b>
<?= $t('Ves qué palabras practicó y qué frase usar en casa.','See which words they practiced and which phrase to use at home.') ?>
</li>
</ul>
</div>
<div class="dash">
<div class="dh">
<span class="av">S</span>
<div>
<b>Sofía</b>
<small>
<?= $t('Ejemplo de perfil','Example profile') ?>
</small>
</div>
</div>
<h4>
<?= $t('Su tiempo','Their time') ?>
</h4>
<div class="sl">
<div>
<b>
<?= $t('Aventuras','Adventures') ?>
</b>
<span>15 min</span>
</div>
<div class="tr">
<i class="meter-45">
</i>
<u class="marker-45">
</u>
</div>
</div>
<div class="sl">
<div>
<b>
<?= $t('Videos','Videos') ?>
</b>
<span>10 min</span>
</div>
<div class="tr">
<i class="meter-30">
</i>
<u class="marker-30">
</u>
</div>
</div>
<div class="sl">
<div>
<b>
<?= $t('Dibujar','Draw') ?>
</b>
<span>10 min</span>
</div>
<div class="tr">
<i class="meter-30">
</i>
<u class="marker-30">
</u>
</div>
</div>
<div class="hm">
<small>
<?= $t('Para hacer en casa','To do at home') ?>
</small>
<b>
<?= $t('“Quiero más agua”','“I want more water”') ?>
</b>
</div>
</div>
</div>
<div class="tq">
<div>
<svg width="38" height="38" viewBox="0 0 38 38">
<circle cx="19" cy="19" r="19" fill="#176550"/>
<g fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
<path d="M11 19l6 6 11-12"/>
</g>
</svg>
<span>
<?= $t('Sin anuncios ni enlaces a otros sitios.','No ads or links to other sites.') ?>
</span>
</div>
<div>
<svg width="38" height="38" viewBox="0 0 38 38">
<circle cx="19" cy="19" r="19" fill="#176550"/>
<g fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
<rect x="15.5" y="9" width="7" height="12" rx="3.5"/>
<path d="M11 18a8 8 0 0 0 16 0M19 26v3"/>
</g>
</svg>
<span>
<?= $t('El micrófono se activa solo si tú quieres. No grabamos ni enviamos su voz.','The microphone is on only if you want it. We don’t record or send their voice.') ?>
</span>
</div>
<div>
<svg width="38" height="38" viewBox="0 0 38 38">
<circle cx="19" cy="19" r="19" fill="#176550"/>
<g fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
<rect x="11" y="17" width="16" height="11" rx="3"/>
<path d="M14 17v-3a5 5 0 0 1 10 0v3"/>
</g>
</svg>
<span>
<?= $t('Solo tu familia ve sus palabras. Para cerrar su sesión hace falta tu contraseña.','Only your family sees their words. Signing out takes your password.') ?>
</span>
</div>
</div>
</div>
</section>
<section>
<div class="w hi">
<img loading="lazy" src="<?= $path('mochi/art/wave.webp') ?>"  alt="">
<div>
<h2>
<?= $t('Mochi nació en casa','Mochi started at home') ?>
</h2>
<p>
<?= $t('Lo hice para mis hijos. Quería que el rato de tablet tuviera sentido: que jugaran, se rieran y terminaran con ganas de contarme algo. Hoy lo comparto con otras familias.','I built it for my kids. I wanted tablet time to mean something: to play, to laugh, and to finish with something they wanted to tell me. Today I’m sharing it with other families.') ?>
</p>
<div class="sg">
<?= $t('Jonathan, papá y creador de Mochi','Jonathan, dad and creator of Mochi') ?>
</div>
</div>
</div>
</section>
<section class="faq-section">
<div class="w">
<h2 class="center">
<?= $t('Lo que preguntan los papás','What parents ask') ?>
</h2>
<div class="fq">
<details open>
<summary>
<?= $t('¿Para qué edades es?','What ages is it for?') ?>
</summary>
<p>
<?= $t('Está pensado para niños de 3 a 7 años. Cada uno empieza según cómo se comunica hoy.','It’s designed for kids ages 3 to 7. Each one starts from how they communicate today.') ?>
</p>
</details>
<details>
<summary>
<?= $t('¿Y si mi hijo todavía no habla?','What if my child isn’t talking yet?') ?>
</summary>
<p>
<?= $t('Puede empezar con sonidos. Si se queda en silencio, Mochi dice la palabra con él y el juego continúa.','They can start with sounds. If they stay quiet, Mochi says the word with them and the game goes on.') ?>
</p>
</details>
<details>
<summary>
<?= $t('¿Reemplaza la terapia?','Does it replace therapy?') ?>
</summary>
<p>
<?= $t('No. Es una forma de practicar jugando. Puedes descargar el avance y compartirlo con su terapeuta.','No. It’s a way to practice through play. You can download their progress and share it with their therapist.') ?>
</p>
</details>
<details>
<summary>
<?= $t('¿Está en inglés y en español?','Is it in English and Spanish?') ?>
</summary>
<p>
<?= $t('Sí, todo. Eliges el idioma de cada niño y lo cambias cuando quieras.','Yes, all of it. You choose each child’s language and change it anytime.') ?>
</p>
</details>
<details>
<summary>
<?= $t('¿Cuánto cuesta?','How much does it cost?') ?>
</summary>
<p>
<?= $t('Hoy es gratis.','It’s free today.') ?>
</p>
</details>
</div>
</div>
</section>
<section class="fin">
<div class="w">
<h2>
<?= $t('Dale unos minutos. Escucha qué pasa.','Give it a few minutes. Listen to what happens.') ?>
</h2>
<p>
<?= $t('¿Conoces a una familia a la que le vendría bien?','Know a family who would like it?') ?>
</p>
<div class="cta">
<a class="bt" data-action="try" href="<?= $active?$space:$try ?>">
<?= $active?$t('Ir a mi espacio','Go to my space'):$t('Probar Mochi','Try Mochi') ?>
</a>
<a class="bt s" id="wa" href="<?= $share ?>" rel="noopener noreferrer" target="_blank">
<?= $t('Enviar por WhatsApp','Share on WhatsApp') ?>
</a>
</div>
<img loading="lazy" src="<?= $path('mochi/art/cheer.webp') ?>"  alt="">
</div>
</section>
</main>
<footer>
<div class="w">
<p>
<?= $t('Mochi · Aprendizaje y Apoyo al Habla. Creado por VNV Events. Mochi es una herramienta de práctica y juego. No ofrece terapia del habla ni reemplaza a un profesional.','Mochi Learning & Speech Support. Created by VNV Events. Mochi is a practice and play tool. It does not provide speech therapy or replace a professional.') ?>
</p>
<a data-action="login" href="<?= $active?$space:$login ?>">
<?= $active?$t('Ir a mi espacio','Go to my space'):$t('Iniciar sesión','Log in') ?>
</a>
</div>
</footer>
<div class="stick">
<a class="bt" data-action="try" href="<?= $active?$space:$try ?>">
<?= $active?$t('Ir a mi espacio','Go to my space'):$t('Probar Mochi','Try Mochi') ?>
</a>
</div>
</body>
</html>
