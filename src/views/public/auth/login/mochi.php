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

$signup = ($_GET['signup'] ?? '') === '1';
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
$panelPath = MochiPlaySite::path('panel/mochi');
$action = $loginPath . ($signup ? '?signup=1' : ($change ? '?password=1' : ''));
$adult = $change ? MochiPlaySite::requireAdmin() : null;
if ($signup && isset($_SESSION['user'])) {
    http_response_code(403);
    exit('Cierra la sesión antes de registrar otra cuenta.');
}

$notice = (string)($_SESSION['mochi_auth_notice'] ?? '');
unset($_SESSION['mochi_auth_notice']);
$error = '';
if ($method === 'POST') {
    MochiPlaySite::requireCsrf($_POST['csrf'] ?? null);
    $field = static fn(string $name): string => is_string($_POST[$name] ?? null) ? $_POST[$name] : '';
    $password = $field('password');
    $email = trim($field('email'));
    try {
        if (MochiFamilyService::enabled()) {
            (new MochiFamilyService())->limitLogin((string)($_SERVER['REMOTE_ADDR']??'unknown'));
        }
        if ($signup || $change) {
            if ($password !== $field('confirm') || strlen($password) < 12 || strlen($password) > 72
                || str_contains($password, "\0") || trim($password) === '') {
                throw new DomainException('Invalid password.');
            }
            $family = new MochiFamilyService();
            if ($signup) {
                $invite = trim($field('invite'));
                if (!preg_match('/\A[a-f0-9]{32}\z/D', $invite)) {
                    throw new DomainException('Invalid invitation.');
                }
                $family->register($email, trim($field('name')), $password, $invite);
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
        if ($families && (new MochiFamilyService())->adult((int)$verified->id) !== (int)$verified->level) {
            throw new DomainException('Not an adult account.');
        }
        $login->authenticate($email, $password);
        session_regenerate_id(true);
        unset($_SESSION['mochi_play_csrf'], $_SESSION['post_auth_redirect'], $_SESSION['mochi_solo']);
        header('Location: ' . $panelPath, true, 303);
        exit;
    } catch (Throwable) {
        $error = $signup
            ? 'No pudimos crear la cuenta. Revisa los datos y confirma que tu invitación siga vigente.'
            : ($change ? 'No pudimos cambiar la contraseña. Revisa la actual y confirma la nueva.'
                : 'No pudimos iniciar sesión. Revisa tu correo y contraseña.');
    }
}
$esc = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$title = $signup ? 'Crear cuenta de adulto' : ($change ? 'Cambiar contraseña' : 'Iniciar sesión');
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= $esc($title) ?> · Mochi</title>
    <link rel="stylesheet" href="<?= $esc(MochiPlaySite::path('mochi/parents.css')) ?>">
</head>
<body class="mochi-parent">
<main class="content">
    <section class="hero">
        <span class="eyebrow">Mochi · Familias</span>
        <h1><?= $esc($title) ?></h1>
        <p><?= $signup ? 'Usa el código de invitación que recibiste.' : ($change
            ? 'Después del cambio, vuelve a iniciar sesión.'
            : 'Entra con tu cuenta de adulto para gestionar los perfiles.') ?></p>
    </section>
    <section class="card section">
        <?php if ($error !== ''): ?>
            <p class="notice" role="alert"><?= $esc($error) ?></p>
        <?php elseif ($notice !== ''): ?>
            <p class="notice" role="status"><?= $esc($notice) ?></p>
        <?php endif; ?>
        <form method="post" action="<?= $esc($action) ?>">
            <input type="hidden" name="csrf" value="<?= $esc(MochiPlaySite::csrf()) ?>">
            <?php if ($signup): ?>
                <label>Nombre del adulto
                    <input name="name" autocomplete="name" maxlength="80" required>
                </label>
            <?php endif; ?>
            <?php if (!$change): ?>
                <label>Correo electrónico
                    <input name="email" type="email" autocomplete="username" maxlength="254" required>
                </label>
            <?php endif; ?>
            <?php if ($signup): ?>
                <label>Código de invitación
                    <input name="invite" autocomplete="off" autocapitalize="none" spellcheck="false"
                           minlength="32" maxlength="32" pattern="[a-f0-9]{32}" required>
                </label>
            <?php elseif ($change): ?>
                <label>Contraseña actual
                    <input name="old_password" type="password" autocomplete="current-password" required>
                </label>
            <?php endif; ?>
            <?php if ($signup || $change): ?>
                <label><?= $change ? 'Nueva contraseña' : 'Contraseña' ?>
                    <input name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72"
                           aria-describedby="password-help" required>
                </label>
                <p class="muted" id="password-help">Usa al menos 12 caracteres, con un máximo de 72 bytes.</p>
                <label>Confirmar contraseña
                    <input name="confirm" type="password" autocomplete="new-password" minlength="12" maxlength="72" required>
                </label>
            <?php else: ?>
                <label>Contraseña
                    <input name="password" type="password" autocomplete="current-password" required>
                </label>
            <?php endif; ?>
            <button class="button launch" type="submit"><?= $signup ? 'Crear cuenta' : ($change ? 'Guardar contraseña' : 'Entrar al panel') ?></button>
        </form>
        <?php if ($change): ?>
            <a class="button alt" href="<?= $esc($panelPath) ?>">Volver al panel</a>
        <?php elseif ($signup): ?>
            <a class="button alt" href="<?= $esc($loginPath) ?>">Ya tengo cuenta</a>
        <?php elseif ($families): ?>
            <a class="button alt" href="<?= $esc($loginPath) ?>?signup=1">Tengo una invitación</a>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
