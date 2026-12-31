<?php
declare(strict_types=1);

use App\Repositories\Connection;
use App\Services\LoginService;
use App\Services\MochiFamilyDeletion;
use App\Services\MochiFamilyService;
use App\Services\MochiHome;
use App\Services\MochiPlaySite;

MochiPlaySite::requireSite();
$info = $_GET['info'] ?? null;
if (!MochiFamilyService::enabled() || !in_array($info, ['privacy','support','delete'], true)) {
    http_response_code(404);
    exit;
}
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET','HEAD'], true) && !($method === 'POST' && $info === 'delete')) {
    http_response_code(405);
    exit;
}
if (isset($_SESSION['mochi_solo']['child_id'])) {
    http_response_code(403);
    exit;
}
$language = MochiHome::language();
$t = static fn(string $es, string $en): string => $language === 'en' ? $en : $es;
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$link = static fn(string $path): string => $escape(MochiPlaySite::path($path));
$login = 'login?lang='.$language;
$signedIn = MochiHome::signedIn();
$admin = $signedIn && (int)$_SESSION['user']->getLevel() === 1;
$error = '';
$pending = null;
if ($method === 'POST') {
    MochiPlaySite::requireCsrf($_POST['csrf'] ?? null);
    if (!$signedIn || $admin || ($_POST['confirm'] ?? null) !== 'delete' || !is_string($_POST['password'] ?? null)) {
        http_response_code(403);
        exit;
    }
    $adult = MochiPlaySite::requireAdmin();
    try {
        $query=(new Connection())->pdo()->prepare('SELECT s.scope FROM mochi_talk_settings s JOIN mochi_child_profiles p ON p.id=s.profile_id WHERE p.owner_id=?');
        $query->execute([(int)$adult->getId()]);
        $deleting=$query->fetchAll(PDO::FETCH_COLUMN);
        $pending = (new MochiFamilyDeletion((new Connection())->pdo()))->delete((int)$adult->getId(), $_POST['password']);
        $scopes=$deleting;
        LoginService::logout();
        MochiPlaySite::forgetChild();
        $_SESSION = [];
        session_regenerate_id(true);
        $signedIn = false;
    } catch (\Throwable $failure) {
        $error = match ($failure->getCode()) {
            1004 => $t('Revisa la contraseña de adulto.', 'Check the adult password.'),
            429 => $t('Espera diez minutos antes de volver a intentarlo.', 'Wait ten minutes before trying again.'),
            default => $t('No se pudo confirmar la eliminación. Contacta con ayuda.', 'Deletion could not be confirmed. Contact support.'),
        };
        http_response_code($failure->getCode() === 429 ? 429 : 400);
    }
}
$title = match ($info) {
    'privacy' => $t('Privacidad de Mochi', 'Mochi privacy'),
    'support' => $t('Ayuda de Mochi', 'Mochi support'),
    'delete' => $t('Eliminar cuenta familiar', 'Delete family account'),
};
?>
<!doctype html>
<html lang="<?= $language ?>">
<head>
    <?php require dirname(__DIR__,3).'/mochi-pwa.php'; ?>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= $escape($title) ?> · Mochi Learning</title>
    <?php if ($pending!==null): ?><script defer src="<?= $link('mochi/talk-vault.js?v=space-4') ?>"></script><?php endif ?>
    <link rel="stylesheet" href="<?= $link('mochi/auth.css?v=1') ?>">
    <link rel="icon" href="<?= $link('mochi/art/logo.webp') ?>">
</head>
<body data-voice-remove="<?= $escape(implode(',',$scopes??[])) ?>">
<main class="auth-shell">
    <nav class="auth-nav">
        <a class="brand" href="/<?= $language ?>"><img src="<?= $link('mochi/art/logo.webp') ?>" alt="">Mochi</a>
        <a class="home-link" href="<?= $link($signedIn ? 'panel/mochi?lang='.$language : $login) ?>">
            <?= $signedIn ? $t('Volver al panel', 'Back to dashboard') : $t('Iniciar sesión', 'Sign in') ?>
        </a>
    </nav>
    <section class="auth-card">
        <h1><?= $escape($title) ?></h1>
        <?php if ($info === 'privacy'): ?>
            <p class="muted"><?= $t('Mochi Learning es una aplicación educativa de VNV Events. La persona adulta crea la cuenta con su nombre, correo y contraseña y decide qué perfiles infantiles crear.', 'Mochi Learning is an educational app by VNV Events. An adult creates an account with their name, email and password and decides which child profiles to create.') ?></p>
            <p class="muted"><?= $t('Guardamos los datos del perfil, las preferencias y el progreso en juegos, lecturas y actividades. El panel familiar permite consultar el progreso. Los perfiles infantiles no necesitan correo electrónico.', 'We store profile details, preferences and progress in games, reading and activities. Adults can review progress in the family dashboard. Child profiles do not need an email address.') ?></p>
            <p class="muted"><?= $t('La práctica con micrófono detecta sonido en el dispositivo. Los dibujos, fotos y videos que decidas guardar se asocian al perfil o a la cuenta familiar. Los recordatorios opcionales se envían al correo de la persona adulta.', 'Microphone practice detects sound on the device. Drawings, photos and videos you choose to save are linked to the profile or family account. Optional reminders go to the adult’s email address.') ?></p>
            <p class="muted"><strong><?= $t('La voz de tu hijo.','Your child’s voice.') ?></strong>
                <?= $t('Mochi escucha solo cuando el micrófono está encendido y la pantalla lo muestra. La voz se procesa en el aparato y no se envía a nuestros servidores ni a otras empresas. Si activas «Guardar su voz», las grabaciones quedan en ese aparato hasta por 30 días. Solo se pueden oír desde ahí, con tu cuenta. Puedes borrarlas cuando quieras. Nosotros guardamos qué palabras practicó y qué día, para mostrarte su avance.','Mochi listens only when the microphone is on and the screen shows it. Voice is processed on the device and is not sent to our servers or to other companies. If you turn on "Save their voice", recordings stay on that device for up to 30 days. They can only be played there, with your account. You can delete them anytime. We store which words were practiced and on what day, to show you their progress.') ?>
            </p>
            <p class="muted"><?= $t('Si autorizas las sugerencias de IA, Mochi puede enviar a OpenAI fotos de experimentos o, para los videos familiares, audio, fragmentos de imagen y la transcripción. Puedes usar las actividades sin solicitar sugerencias.', 'If you enable AI suggestions, Mochi may send experiment photos to OpenAI or, for family videos, audio, still frames and a transcript. You can use activities without requesting suggestions.') ?></p>
            <p class="muted"><?= $t('Las cookies mantienen la sesión y el idioma. Para proteger el acceso se registran intentos de inicio de sesión. La portada cuenta usos por semana e idioma.', 'Cookies keep you signed in and remember your language. Sign-in attempts are counted to protect access. The home page counts visits and activity by week and language.') ?></p>
            <p class="muted"><?= $t('Puedes modificar los perfiles desde el panel y eliminar tu cuenta familiar desde el enlace de esta página. Si necesitas ayuda con tus datos, escribe a VNV Events.', 'You can edit profiles in the dashboard and delete your family account using the link on this page. For help with your data, contact VNV Events.') ?></p>
        <?php elseif ($info === 'support'): ?>
            <p class="muted"><?= $t('Las personas adultas entran con su correo. Los niños usan el nombre de usuario creado por un adulto. Si estás en un perfil infantil, cierra la sesión antes de entrar en el panel familiar.', 'Adults sign in with their email. Children use the username set by an adult. If you are in a child profile, sign out before opening the family dashboard.') ?></p>
            <p class="muted"><?= $t('Para recibir ayuda con el acceso o la privacidad, indica el dispositivo y el paso en el que apareció el problema. No envíes contraseñas ni imágenes de menores.', 'For sign-in or privacy help, tell us your device and the step where you ran into trouble. Do not send passwords or pictures of children.') ?></p>
        <?php elseif ($pending !== null): ?>
            <p class="notice" role="status"><?= $pending
                ? $t('Se cerró tu cuenta y se eliminaron los perfiles. Los archivos de video siguen pendientes de eliminación.', 'Your account is closed and profiles have been removed. Video files are still queued for deletion.')
                : $t('Se eliminaron tu cuenta familiar y sus perfiles de Mochi Learning.', 'Your family account and profiles have been removed from Mochi Learning.') ?></p>
        <?php elseif ($admin): ?>
            <p class="muted"><?= $t('Esta opción solo está disponible para cuentas familiares, no para administradores.', 'This option is for family accounts, not administrator accounts.') ?></p>
        <?php else: ?>
            <p class="muted"><?= $t('Esta acción elimina tu cuenta de Mochi Learning, los perfiles infantiles que administras, su progreso, dibujos, fotos y videos. No se puede deshacer. Los archivos de video se eliminan por separado y pueden quedar pendientes.', 'This deletes your Mochi Learning account, the child profiles you manage, their progress, drawings, photos and videos. It cannot be undone. Video files are removed separately and may still be pending.') ?></p>
            <?php if (!$signedIn): ?>
                <p class="notice"><a href="<?= $link($login.'&return=delete') ?>"><?= $t('Inicia sesión como adulto para eliminar tu cuenta', 'Sign in as an adult to delete your account') ?></a></p>
            <?php else: ?>
                <?php if ($error !== ''): ?><p class="notice" role="alert"><?= $escape($error) ?></p><?php endif; ?>
                <form method="post" action="<?= $link($login.'&info=delete') ?>">
                    <input type="hidden" name="csrf" value="<?= $escape(MochiPlaySite::csrf()) ?>">
                    <div class="field">
                        <label for="family-password"><?= $t('Contraseña actual', 'Current password') ?></label>
                        <input type="password" id="family-password" name="password" autocomplete="current-password" required>
                    </div>
                    <label class="consent"><input type="checkbox" name="confirm" value="delete" required>
                        <?= $t('Confirmo que quiero eliminar mi cuenta familiar y todos sus perfiles.', 'I confirm that I want to delete my family account and all its profiles.') ?>
                    </label>
                    <button type="submit" class="launch"><?= $escape($title) ?></button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
        <p class="muted">VNV Events · <a href="mailto:info@vnvevents.com">info@vnvevents.com</a></p>
        <?php require __DIR__.'/mochi-info-links.php'; ?>
    </section>
</main>
</body>
</html>
