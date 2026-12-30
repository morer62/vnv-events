<?php
declare(strict_types=1);

use App\Services\LoginService;
use App\Services\MochiFamilyService;
use App\Services\MochiPlaySite;
use App\Utils\SiteContext;

MochiPlaySite::requireSite();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$language=\App\Services\MochiHome::language();
$english=$language==='en';
$t=static fn(string $es,string $en)=>$english?$en:$es;
if (!in_array($method, ['GET','POST'], true)) {
    header('Allow: GET, POST');
    http_response_code(405);
    exit;
}

$signup = ($mochiSignup ?? false) || ($_GET['signup'] ?? '') === '1';
$change = ($_GET['password'] ?? '') === '1';
$families = MochiFamilyService::enabled();
if ($signup && $change) {
    http_response_code(400);
    exit;
}
if (($signup || $change) && !$families) {
    http_response_code(404);
    exit;
}
$loginPath = MochiPlaySite::path('login');
$signupPath = MochiPlaySite::path('signup');
$panelPath = MochiPlaySite::path('panel/mochi');
$action = $signup ? $signupPath : $loginPath . ($change ? '?password=1' : '');
$action.=($change?'&':'?').'lang='.$language;
$adult = $change ? MochiPlaySite::requireAdmin() : null;
if ($signup && isset($_SESSION['user'])) {
    http_response_code(403);
    exit($t('Cierra la sesión antes de registrar otra cuenta.','Sign out before registering another account.'));
}

$notice = (string)($_SESSION['mochi_auth_notice'] ?? '');
unset($_SESSION['mochi_auth_notice']);
$error = '';
$email = $name = '';
if (!$signup && !$change && preg_match('/^[a-zA-Z0-9._-]{3,40}$/D',$_COOKIE['mochi_last_user']??'')) {
    $email = $_COOKIE['mochi_last_user'];
}
$minimum = $signup ? MochiFamilyService::SIGNUP_PASSWORD_MIN : MochiFamilyService::CHANGE_PASSWORD_MIN;
if ($method === 'POST') {
    MochiPlaySite::requireCsrf($_POST['csrf'] ?? null);
    $field = static fn(string $name): string => is_string($_POST[$name] ?? null) ? $_POST[$name] : '';
    $password = $field('password');
    $email = mb_strtolower(trim($field('email')));
    $name = trim($field('name'));
    try {
        $family = $families ? new MochiFamilyService() : null;
        $family?->limitLogin((string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
        if ($signup || $change) {
            if ($password !== $field('confirm')) throw new DomainException('Password mismatch.', 1001);
            if ($signup && $field('adult_consent') !== '1') throw new DomainException('Consent required.', 1002);
            if ($signup) {
                $family->register($email, $name, $password, true);
                \App\Services\MochiHome::count($language,'signup');
                (new LoginService())->authenticate($email,$password);
                session_regenerate_id(true);
                unset($_SESSION['mochi_play_csrf'],$_SESSION['post_auth_redirect'],$_SESSION['mochi_solo']);
                header('Location: '.$panelPath.'?lang='.$language.'#profiles',true,303);
                exit;
            } else {
                $family->changePassword((int)$adult->getId(), $field('old_password'), $password);
                LoginService::logout();
                $_SESSION['mochi_auth_notice'] = $t('Contraseña actualizada. Entra con tu nueva contraseña.','Password updated. Sign in with your new password.');
            }
            unset($_SESSION['mochi_play_csrf'], $_SESSION['post_auth_redirect']);
            session_regenerate_id(true);
            header('Location: ' . $loginPath.'?lang='.$language, true, 303);
            exit;
        }

        if ($families && !str_contains($email,'@')) {
            [$owner,$profile]=$family->childLogin($email,$password);
            MochiPlaySite::startChild($owner,$profile);
        }
        $login = new LoginService();
        $rate='adult:'.$email;
        $family?->checkAttempts($rate);
        try {
            $verified = $login->verifyCredentials($email, $password);
        } catch (Throwable $e) {
            $family?->limitLogin($rate,4);
            throw $e;
        }
        if ((int)$verified->is_active !== 1 || !in_array((int)$verified->level, $families ? [1,2] : [1], true)
            || (int)($verified->id_owner ?: $verified->id) !== SiteContext::businessOwnerId()) {
            throw new DomainException('Not an adult account.');
        }
        if ($families && $family->adult((int)$verified->id) !== (int)$verified->level) {
            throw new DomainException('Not an adult account.');
        }
        $login->authenticate($email, $password);
        MochiPlaySite::forgetChild();
        unset($_SESSION['mochi_recover_id']);
        $family?->clearAttempts($rate);
        session_regenerate_id(true);
        unset($_SESSION['mochi_play_csrf'], $_SESSION['post_auth_redirect'], $_SESSION['mochi_solo']);
        header('Location: ' . $panelPath.'?lang='.$language, true, 303);
        exit;
    } catch (Throwable $exception) {
        $error = match ($exception->getCode()) {
            429 => $t('Mochi está descansando. Prueba otra vez en 10 minutos.','Mochi is taking a break. Try again in 10 minutes.'),
            1001 => $t('Las contraseñas no coinciden. Vuelve a escribirlas.','The passwords do not match. Please try again.'),
            1002 => $t('Confirma que eres una persona adulta y que autorizas el uso de Mochi.','Confirm that you are an adult and authorize the use of Mochi.'),
            1003 => $t("Usa una contraseña de al menos $minimum caracteres y hasta 72 bytes.","Use at least $minimum characters and no more than 72 bytes."),
            default => $signup
                ? $t('No pudimos crear la cuenta. Revisa tu nombre, correo y contraseña.','We couldn’t create your account. Check your name, email and password.')
                : ($change ? 'No pudimos cambiar la contraseña. Revisa la actual y confirma la nueva.'
                    : $t('¡Casi! Revisa el usuario y la contraseña.','Almost! Check the username and password.')),
        };
        if ($exception->getCode() === 429) http_response_code(429);
    }
}
$esc = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$title = $signup ? $t('Crear cuenta de adulto','Create an adult account') : ($change ? 'Cambiar contraseña' : $t('Iniciar sesión','Sign in'));
$nonce = base64_encode(random_bytes(18));
header("Content-Security-Policy: default-src 'self'; script-src 'nonce-$nonce'; style-src 'self' 'nonce-$nonce'; "
    . "img-src 'self'; object-src 'none'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
$passwordField = static function (string $id, string $label, bool $new) use ($esc, $minimum, $english): void { ?>
    <label for="<?= $esc($id) ?>"><?= $esc($label) ?></label>
    <div class="password-field">
        <input type="password" name="<?= $esc($id) ?>" id="<?= $esc($id) ?>"
            autocomplete="<?= $new ? 'new-password' : 'current-password' ?>"
            <?php if ($new): ?>minlength="<?= $minimum ?>" maxlength="72" aria-describedby="password-help"<?php endif; ?> required>
        <button type="button" class="reveal" aria-controls="<?= $esc($id) ?>" aria-pressed="false"
                aria-label="<?= $english?'Show':'Mostrar' ?> <?= $esc(mb_strtolower($label)) ?>" hidden>
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                 stroke-linecap="round" aria-hidden="true">
                <path d="M2 12 Q12 -4 22 12 Q12 28 2 12Z"/><circle cx="12" cy="12" r="3"/>
                <path class="slash" d="M3 3L21 21"/>
            </svg>
        </button>
    </div>
<?php };
?>
<!doctype html>
<html lang="<?= $english?'en':'es' ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= $esc($title) ?> · Mochi</title>
    <link rel="stylesheet" href="<?= $esc(MochiPlaySite::path('mochi/parents.css?v=design1')) ?>">
    <style nonce="<?= $esc($nonce) ?>">
        .mochi-parent .auth-shell {
            display: grid; grid-template-columns: 1fr 1fr; gap: clamp(16px, 3vw, 34px);
            align-items: stretch; max-width: 1060px; min-height: 100svh; align-content: center;
        }
        .auth-shell .hero, .auth-shell .card { padding: clamp(20px, 4vw, 42px); }
        .auth-shell .hero { display: flex; flex-direction: column; justify-content: center; }
        .auth-shell .welcome-frog { width: min(32vh,65%); height:auto; align-self:center; }
        .auth-shell .hero h1 { line-height: 1.15; letter-spacing: -.035em; }
        .auth-shell .card { align-self: center; }
        .auth-shell .card h2 { font-size: clamp(1.4rem, 3vw, 2rem); }
        .auth-shell .card p { line-height: 1.55; }
        .auth-shell form { margin-top: 1.3rem; }
        .auth-shell label { margin-top: 15px; }
        .auth-shell .password-field { position: relative; }
        .auth-shell .password-field input { padding-right: 52px; }
        .auth-shell .reveal {
            position: absolute; inset: 0 2px 0 auto; width: 44px; padding: 0;
            background: transparent; border: 0; border-radius: 10px; color: #173c71;
            cursor: pointer;
        }
        .auth-shell .reveal[aria-pressed="false"] .slash { display: none; }
        .auth-shell .reveal svg { vertical-align: middle; }
        .auth-shell .consent { display: flex; gap: 12px; align-items: flex-start; font-weight: 500; }
        .auth-shell .consent input { flex: 0 0 20px; width: 20px; min-height: 20px; margin: 2px 0 0; }
        .auth-shell .switch { text-align: center; font-size: .92rem; }
        .auth-shell .switch a { color: #173c71; font-weight: 700; text-underline-offset: 3px; }
        .auth-shell .notice[role="alert"] { color: var(--ink); background: var(--sky); }
        @media (max-width: 48rem) {
            .mochi-parent .auth-shell { grid-template-columns: minmax(0, 1fr); max-width: 34rem; min-height: auto; }
            .auth-shell .welcome-frog { width: 92px; }
            .auth-shell .hero h1 { font-size: 1.65rem; }
            .auth-shell .hero p { font-size: .92rem; }
        }
    </style>
</head>
<body class="mochi-parent">
<main class="content auth-shell">
    <section class="hero">
        <a class="button light" href="<?= $esc('/'.$language) ?>"><?= $t('Inicio de Mochi','Mochi home') ?></a>
        <img class="welcome-frog" src="<?= $esc(MochiPlaySite::path('mochi/art/wave.webp')) ?>" alt="" width="200" height="200">
        <span class="eyebrow"><?= $t('Mochi · Familias','Mochi · Families') ?></span>
        <h1><?= $signup ? $t('Un espacio para aprender en familia.','A place to learn together.') : ($change ? 'Protege tu cuenta.' : $t('Qué bueno tenerte de vuelta.','Welcome back.')) ?></h1>
        <p><?= $signup ? $t('Crea tu cuenta de adulto para preparar juegos, elegir cuentos y acompañar el progreso de tus hijos.','Create your adult account to set up games, choose stories and follow your children’s progress.') : ($change
            ? 'Después del cambio, vuelve a iniciar sesión con tu nueva contraseña.'
            : $t('Desde tu panel puedes elegir una actividad, iniciar una sesión y revisar el progreso de cada perfil.','Choose an activity, start a session and see each child’s progress.')) ?></p>
    </section>
    <section class="card" aria-labelledby="auth-title">
        <h2 id="auth-title"><?= $esc($title) ?></h2>
        <p class="muted"><?= $signup ? $t('Después de registrarte, crea un perfil para cada niño desde tu panel.','After signing up, create a profile for each child in your dashboard.') : ($change
            ? 'Escribe la contraseña actual y elige una nueva.'
            : $t('Niños, escriban su usuario. Adultos, usen su correo electrónico.','Kids, enter your username. Grown-ups, use your email address.')) ?></p>
        <?php if ($error !== ''): ?>
            <p class="notice" role="alert"><?= $esc($error) ?></p>
        <?php elseif ($notice !== ''): ?>
            <p class="notice" role="status"><?= $esc($notice) ?></p>
        <?php endif; ?>
        <form method="post" action="<?= $esc($action) ?>">
            <input type="hidden" name="csrf" value="<?= $esc(MochiPlaySite::csrf()) ?>">
            <?php if ($signup): ?>
                <label for="name"><?= $t('Tu nombre','Your name') ?></label>
                <input id="name" name="name" autocomplete="name" maxlength="80" required
                       value="<?= $esc(mb_substr($name, 0, 80)) ?>">
            <?php endif; ?>
            <?php if (!$change): ?>
                <label for="email"><?= $signup ? $t('Correo electrónico','Email') : $t('Correo o usuario','Email or username') ?></label>
                <input id="email" name="email" type="<?= $signup ? 'email' : 'text' ?>" autocomplete="username" maxlength="254"
                       autocapitalize="none" spellcheck="false" value="<?= $esc(mb_substr($email, 0, 254)) ?>" required>
            <?php else: ?>
                <?php $passwordField('old_password', 'Contraseña actual', false); ?>
            <?php endif; ?>
            <?php $passwordField('password', $change ? 'Nueva contraseña' : $t('Contraseña','Password'), $signup || $change); ?>
            <?php if ($signup || $change): ?>
                <p class="muted" id="password-help"><?= $t('Mínimo '.$minimum.' caracteres.','At least '.$minimum.' characters.') ?></p>
                <?php $passwordField('confirm', $t('Confirmar contraseña','Confirm password'), true); ?>
            <?php endif; ?>
            <?php if ($signup): ?>
                <label class="consent">
                    <input type="checkbox" name="adult_consent" value="1" required>
                    <span><?= $t('Confirmo que soy mayor de edad y autorizo el uso de Mochi para crear y gestionar los perfiles infantiles a mi cargo y registrar su progreso.','I confirm I am an adult and authorize Mochi to create and manage profiles for the children in my care and track their progress.') ?></span>
                </label>
            <?php endif; ?>
            <button class="button launch" type="submit"><?= $signup ? $t('Crear cuenta','Create account') : ($change ? 'Guardar contraseña' : $t('Iniciar sesión','Sign in')) ?></button>
        </form>
        <?php if ($change): ?>
            <p class="switch"><a href="<?= $esc($panelPath) ?>">Volver al panel</a></p>
        <?php elseif ($signup): ?>
            <p class="switch"><?= $t('¿Ya tienes cuenta?','Already have an account?') ?> <a href="<?= $esc($loginPath.'?lang='.$language) ?>"><?= $t('Iniciar sesión','Sign in') ?></a></p>
        <?php elseif ($families): ?>
            <p class="switch"><?= $t('¿Es tu primera vez en Mochi?','New to Mochi?') ?> <a href="<?= $esc($signupPath.'?lang='.$language) ?>"><?= $t('Crear cuenta de adulto','Create an adult account') ?></a></p>
        <?php endif; ?>
    </section>
</main>
<script nonce="<?= $esc($nonce) ?>">
    for (const toggle of document.querySelectorAll('.reveal')) {
        const input = document.getElementById(toggle.getAttribute('aria-controls'));
        const label = toggle.getAttribute('aria-label');
        toggle.hidden = false;
        toggle.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            toggle.setAttribute('aria-pressed', String(show));
            toggle.setAttribute('aria-label', show ? label.replace('Mostrar', 'Ocultar').replace('Show','Hide') : label);
        });
    }
</script>
</body>
</html>
