<?php
declare(strict_types=1);

use App\Services\LoginService;
use App\Services\MochiFamilyService;
use App\Services\MochiPlaySite;
use App\Utils\SiteContext;

MochiPlaySite::requireSite();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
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
$adult = $change ? MochiPlaySite::requireAdmin() : null;
if ($signup && isset($_SESSION['user'])) {
    http_response_code(403);
    exit('Cierra la sesión antes de registrar otra cuenta.');
}

$notice = (string)($_SESSION['mochi_auth_notice'] ?? '');
unset($_SESSION['mochi_auth_notice']);
$error = '';
$email = $name = '';
$hasInvite = false;
if ($method === 'POST') {
    MochiPlaySite::requireCsrf($_POST['csrf'] ?? null);
    $field = static fn(string $name): string => is_string($_POST[$name] ?? null) ? $_POST[$name] : '';
    $password = $field('password');
    $email = mb_strtolower(trim($field('email')));
    $name = trim($field('name'));
    $hasInvite = $signup && trim($field('invite')) !== '';
    try {
        $family = $families ? new MochiFamilyService() : null;
        $family?->limitLogin((string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
        if ($signup || $change) {
            if ($password !== $field('confirm')) throw new DomainException('Password mismatch.', 1001);
            if ($signup && $field('adult_consent') !== '1') throw new DomainException('Consent required.', 1002);
            if (isset($_POST['invite']) && !is_string($_POST['invite'])) throw new DomainException('Invalid invitation.');
            if ($signup) {
                $family->register($email, $name, $password, $field('invite'), true);
                $_SESSION['mochi_auth_notice'] = 'Tu cuenta está lista. Entra con tu correo y contraseña.';
            } else {
                $family->changePassword((int)$adult->getId(), $field('old_password'), $password);
                LoginService::logout();
                $_SESSION['mochi_auth_notice'] = 'Contraseña actualizada. Entra con tu nueva contraseña.';
            }
            unset($_SESSION['mochi_play_csrf'], $_SESSION['post_auth_redirect']);
            session_regenerate_id(true);
            header('Location: ' . $loginPath, true, 303);
            exit;
        }

        $login = new LoginService();
        $verified = $login->verifyCredentials($email, $password);
        if ((int)$verified->is_active !== 1 || !in_array((int)$verified->level, $families ? [1,2] : [1], true)
            || (int)($verified->id_owner ?: $verified->id) !== SiteContext::businessOwnerId()) {
            throw new DomainException('Not an adult account.');
        }
        if ($families && $family->adult((int)$verified->id) !== (int)$verified->level) {
            throw new DomainException('Not an adult account.');
        }
        $login->authenticate($email, $password);
        session_regenerate_id(true);
        unset($_SESSION['mochi_play_csrf'], $_SESSION['post_auth_redirect'], $_SESSION['mochi_solo']);
        header('Location: ' . $panelPath, true, 303);
        exit;
    } catch (Throwable $exception) {
        $error = match ($exception->getCode()) {
            429 => 'Hay demasiados intentos. Espera unos minutos antes de volver a intentarlo.',
            1001 => 'Las contraseñas no coinciden. Vuelve a escribirlas.',
            1002 => 'Confirma que eres una persona adulta y que autorizas el uso de Mochi.',
            default => $signup
                ? 'No pudimos crear la cuenta. Revisa tu nombre, correo y contraseña.'
                    . ($hasInvite ? ' Comprueba también tu código de invitación.' : '')
                : ($change ? 'No pudimos cambiar la contraseña. Revisa la actual y confirma la nueva.'
                    : 'No pudimos iniciar sesión. Revisa tu correo y contraseña.'),
        };
        if ($exception->getCode() === 429) http_response_code(429);
    }
}
$esc = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$title = $signup ? 'Crear cuenta de adulto' : ($change ? 'Cambiar contraseña' : 'Iniciar sesión');
$nonce = base64_encode(random_bytes(18));
header("Content-Security-Policy: default-src 'self'; script-src 'nonce-$nonce'; style-src 'self' 'nonce-$nonce'; "
    . "img-src 'self'; object-src 'none'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
$passwordField = static function (string $id, string $label, bool $new) use ($esc): void { ?>
    <label for="<?= $esc($id) ?>"><?= $esc($label) ?></label>
    <div class="password-field">
        <input type="password" name="<?= $esc($id) ?>" id="<?= $esc($id) ?>"
            autocomplete="<?= $new ? 'new-password' : 'current-password' ?>"
            <?= $new ? 'minlength="12" maxlength="72" aria-describedby="password-help"' : '' ?> required>
        <button type="button" class="reveal" aria-controls="<?= $esc($id) ?>" aria-pressed="false"
                aria-label="Mostrar <?= $esc(mb_strtolower($label)) ?>" hidden>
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
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= $esc($title) ?> · Mochi</title>
    <link rel="stylesheet" href="<?= $esc(MochiPlaySite::path('mochi/parents.css')) ?>">
    <style nonce="<?= $esc($nonce) ?>">
        .mochi-parent .auth-shell {
            display: grid; grid-template-columns: 1fr 1fr; gap: clamp(16px, 3vw, 34px);
            align-items: stretch; max-width: 1060px; min-height: 100svh; align-content: center;
        }
        .auth-shell .hero, .auth-shell .card { padding: clamp(20px, 4vw, 42px); }
        .auth-shell .hero { display: flex; flex-direction: column; justify-content: center; }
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
        .auth-shell details { margin: 12px 0; font-size: .9rem; }
        .auth-shell summary { cursor: pointer; color: #173c71; font-weight: 650; padding: 8px 0; }
        .auth-shell .switch { text-align: center; font-size: .92rem; }
        .auth-shell .switch a { color: #173c71; font-weight: 700; text-underline-offset: 3px; }
        .auth-shell .notice[role="alert"] { color: #7c2635; background: #fff0ef; }
        @media (max-width: 48rem) {
            .mochi-parent .auth-shell { grid-template-columns: minmax(0, 1fr); max-width: 34rem; min-height: auto; }
            .auth-shell .hero h1 { font-size: 1.65rem; }
            .auth-shell .hero p { font-size: .92rem; }
        }
    </style>
</head>
<body class="mochi-parent">
<main class="content auth-shell">
    <section class="hero">
        <a class="button light" href="<?= $esc(MochiPlaySite::path('')) ?>">Inicio de Mochi</a>
        <span class="eyebrow">Mochi Educativo · Familias</span>
        <h1><?= $signup ? 'Un espacio para aprender en familia.' : ($change ? 'Protege tu cuenta.' : 'Qué bueno tenerte de vuelta.') ?></h1>
        <p><?= $signup ? 'Crea tu cuenta de adulto para preparar juegos, elegir cuentos y acompañar el progreso de tus hijos.' : ($change
            ? 'Después del cambio, vuelve a iniciar sesión con tu nueva contraseña.'
            : 'Desde tu panel puedes elegir una actividad, iniciar una sesión y revisar el progreso de cada perfil.') ?></p>
    </section>
    <section class="card" aria-labelledby="auth-title">
        <h2 id="auth-title"><?= $esc($title) ?></h2>
        <p class="muted"><?= $signup ? 'No necesitas una invitación. Los perfiles infantiles se crean después, desde tu panel.' : ($change
            ? 'Escribe la contraseña actual y elige una nueva.'
            : 'Entra con el correo y la contraseña de tu cuenta de adulto.') ?></p>
        <?php if ($error !== ''): ?>
            <p class="notice" role="alert"><?= $esc($error) ?></p>
        <?php elseif ($notice !== ''): ?>
            <p class="notice" role="status"><?= $esc($notice) ?></p>
        <?php endif; ?>
        <form method="post" action="<?= $esc($action) ?>">
            <input type="hidden" name="csrf" value="<?= $esc(MochiPlaySite::csrf()) ?>">
            <?php if ($signup): ?>
                <label for="name">Tu nombre</label>
                <input id="name" name="name" autocomplete="name" maxlength="80" required
                       value="<?= $esc(mb_substr($name, 0, 80)) ?>">
            <?php endif; ?>
            <?php if (!$change): ?>
                <label for="email">Correo electrónico</label>
                <input id="email" name="email" type="email" autocomplete="username" maxlength="254"
                       autocapitalize="none" spellcheck="false" value="<?= $esc(mb_substr($email, 0, 254)) ?>" required>
            <?php else: ?>
                <?php $passwordField('old_password', 'Contraseña actual', false); ?>
            <?php endif; ?>
            <?php $passwordField('password', $change ? 'Nueva contraseña' : 'Contraseña', $signup || $change); ?>
            <?php if ($signup || $change): ?>
                <p class="muted" id="password-help">Usa al menos 12 caracteres, con un máximo de 72 bytes.</p>
                <?php $passwordField('confirm', 'Confirmar contraseña', true); ?>
            <?php endif; ?>
            <?php if ($signup): ?>
                <details <?= $hasInvite ? 'open' : '' ?>>
                    <summary>¿Tienes un código de invitación? (Opcional)</summary>
                    <label for="invite">Código de invitación</label>
                    <input id="invite" name="invite" autocomplete="off" autocapitalize="none" spellcheck="false"
                           minlength="32" maxlength="32" pattern="[a-f0-9]{32}">
                </details>
                <label class="consent">
                    <input type="checkbox" name="adult_consent" value="1" required>
                    <span>Confirmo que soy mayor de edad y autorizo el uso de Mochi para crear y gestionar los perfiles infantiles a mi cargo y registrar su progreso.</span>
                </label>
            <?php endif; ?>
            <button class="button launch" type="submit"><?= $signup ? 'Crear cuenta' : ($change ? 'Guardar contraseña' : 'Iniciar sesión') ?></button>
        </form>
        <?php if ($change): ?>
            <p class="switch"><a href="<?= $esc($panelPath) ?>">Volver al panel</a></p>
        <?php elseif ($signup): ?>
            <p class="switch">¿Ya tienes cuenta? <a href="<?= $esc($loginPath) ?>">Iniciar sesión</a></p>
        <?php elseif ($families): ?>
            <p class="switch">¿Es tu primera vez en Mochi? <a href="<?= $esc($signupPath) ?>">Crear cuenta de adulto</a></p>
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
            toggle.setAttribute('aria-label', show ? label.replace('Mostrar', 'Ocultar') : label);
        });
    }
</script>
</body>
</html>
