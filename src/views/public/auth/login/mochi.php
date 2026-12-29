<?php
declare(strict_types=1);

use App\Services\LoginService;
use App\Services\MochiPlaySite;
use App\Utils\SiteContext;

MochiPlaySite::requireSite();
$error = false;
if ($_SERVER['REQUEST_METHOD']==='POST') {
    MochiPlaySite::requireCsrf($_POST['csrf']??null);
    try {
        $login = new LoginService();
        $email = trim((string)($_POST['email']??''));
        $password = (string)($_POST['password']??'');
        $verified = $login->verifyCredentials($email,$password);
        if ((int)$verified->level!==1 || (int)($verified->id_owner?:$verified->id)!==SiteContext::businessOwnerId()) {
            throw new DomainException('Not a parent account.');
        }
        $login->authenticate($email,$password);
        session_regenerate_id(true);
        unset($_SESSION['mochi_play_csrf'],$_SESSION['post_auth_redirect'],$_SESSION['mochi_solo']);
        header('Location: /panel/mochi',true,303);
        exit;
    } catch (Throwable) {
        $error=true;
    }
}
?>
<!doctype html><html lang="es"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Mochi · Familias</title><link rel="stylesheet" href="/mochi/parents.css">
</head><body class="mochi-parent">
<main class="content"><section class="card">
<h1>Mochi · Familias</h1><p>Entra con tu cuenta de adulto para gestionar los perfiles.</p>
<?php if ($error): ?><p role="alert">No pudimos iniciar sesión. Revisa tu correo y contraseña.</p><?php endif; ?>
<form method="post" action="/login">
<input type="hidden" name="csrf" value="<?= htmlspecialchars(MochiPlaySite::csrf(),ENT_QUOTES,'UTF-8') ?>">
<label>Correo electrónico<input name="email" type="email" autocomplete="username" required></label>
<label>Contraseña<input name="password" type="password" autocomplete="current-password" required></label>
<button class="button launch" type="submit">Entrar al panel</button>
</form>
</section></main></body></html>
