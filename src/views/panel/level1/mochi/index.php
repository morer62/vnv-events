<?php

use App\Services\MochiParentService;
use App\Services\MochiPlaySite;
use App\Utils\SiteContext;

$user = MochiPlaySite::requireAdmin();
$ownerId = (int)$user->getOwner();
$service = new MochiParentService();
$notice = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    MochiPlaySite::requireCsrf($_POST['csrf'] ?? null);
    try {
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'profile') {
            $service->saveProfile($ownerId,(int)($_POST['profile_id'] ?? 0),$_POST);
            $notice = 'Profile saved.';
        } elseif (in_array($action,['pause','resume','end'],true)) {
            $service->control($ownerId,(int)($_POST['session_id'] ?? 0),$action);
            $notice = 'Session updated.';
        } elseif ($action === 'report') {
            $from = strtotime((string)($_POST['from'] ?? '') . ' 00:00:00');
            $to = strtotime((string)($_POST['to'] ?? '') . ' 23:59:59');
            if ($from === false || $to === false) {
                throw new DomainException('Choose a valid date range.');
            }
            $markdown = $service->report($ownerId,(int)($_POST['profile_id'] ?? 0),$from,$to,(string)($_POST['notes'] ?? ''));
            header('Content-Type: text/markdown; charset=utf-8');
            header('Content-Disposition: attachment; filename="mochi-parent-report.md"');
            header('Content-Length: ' . strlen($markdown));
            echo $markdown;
            exit;
        } else {
            throw new DomainException('Choose an action.');
        }
    } catch (DomainException $e) {
        $notice = $e->getMessage();
    } catch (Throwable $e) {
        error_log('[Mochi parent] ' . get_class($e) . ': ' . $e->getMessage());
        $notice = 'The action could not be completed. Please try again.';
    }
}
$profiles = $service->profiles($ownerId);
$sessions = $service->live($ownerId);
$csrf = MochiPlaySite::csrf();
function esc(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Mochi · Parent dashboard</title>
<link rel="stylesheet" href="/template/css/app.css"><link rel="stylesheet" href="/assets/css/vnv-panel.css">
<style>
body{margin:0;background:#f4f7fb;color:#122745;font-family:Inter,system-ui,-apple-system,sans-serif}.layout{display:grid;grid-template-columns:250px minmax(0,1fr);min-height:100vh}.side{background:linear-gradient(160deg,#17253f,#101a31);color:white;padding:25px 17px}.brand{font-size:1.45rem;font-weight:900;letter-spacing:-.03em;padding:14px 12px 28px}.brand span{display:block;color:#aeea80;font-size:.7rem;letter-spacing:.15em;text-transform:uppercase}.side a{display:block;color:#e4edff;text-decoration:none;padding:14px;border-radius:12px;margin-bottom:7px}.side a:hover,.side a:focus-visible,.side a.active{background:#ffffff1e}.top{background:#fff;min-height:70px;display:flex;align-items:center;justify-content:space-between;padding:15px clamp(20px,4vw,56px);border-bottom:1px solid #e1e7f0}.content{padding:clamp(20px,4vw,56px);max-width:1250px;margin:auto}.hero{background:linear-gradient(120deg,#213c74,#1b6380);border-radius:24px;padding:clamp(24px,4vw,42px);color:#fff}.hero h1{font-size:clamp(2rem,4vw,3rem);margin:0 0 8px;color:#fff}.hero p{margin:0;color:#dcefff}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,320px),1fr));gap:20px;margin-top:25px}.card{background:#fff;border:1px solid #dce5f0;border-radius:22px;padding:24px;box-shadow:0 18px 38px #182b4710}.card h2{font-size:1.3rem;margin:0 0 14px}.card p{line-height:1.45}label{display:block;font-size:.83rem;font-weight:800;margin:12px 0 5px}input,select,textarea{width:100%;border:1px solid #b7c6d7;border-radius:10px;padding:10px;min-height:43px;background:#fff;color:#14233e}button,.button{display:inline-block;border:0;border-radius:11px;background:#173c71;color:#fff;font-weight:800;padding:11px 17px;min-height:44px;text-decoration:none;cursor:pointer}.button.alt{background:#d8efff;color:#173c71}.button.danger{background:#8a3340}.row{display:flex;gap:10px;flex-wrap:wrap}.row>*{flex:1}.notice{background:#e6f8ee;border-radius:12px;padding:15px;margin:22px 0}.muted{color:#5d6c80}a:focus-visible,button:focus-visible,input:focus-visible,select:focus-visible,textarea:focus-visible{outline:3px solid #317bd8;outline-offset:2px}@media(max-width:700px){.layout{display:block}.side{display:flex;gap:8px;align-items:center;overflow-x:auto;padding:10px}.brand{padding:8px;margin-right:8px;white-space:nowrap}.side a{white-space:nowrap;margin:0}.top{min-height:56px}}
</style></head><body><div class="layout"><nav class="side" aria-label="Parent navigation"><div class="brand"><span>VNV core</span>Mochi</div><a class="active" href="/panel/mochi">Dashboard</a><a href="/mochi-play">Play screen</a><a href="/logout">Log out</a></nav><div><header class="top"><strong>Parent workspace</strong><span><?= esc(SiteContext::siteName()) ?></span></header><main class="content">
<section class="hero"><h1>Play, together.</h1><p>See the live session, adjust each profile, and download factual activity records.</p></section>
<?php if ($notice): ?><p class="notice" role="status"><?= esc($notice) ?></p><?php endif; ?>
<div class="grid"><section class="card"><h2>Live sessions</h2>
<?php if (!$sessions): ?><p class="muted">No active play sessions.</p><?php endif; ?>
<?php foreach ($sessions as $session): ?><article style="border-top:1px solid #e3eaf3;padding:15px 0"><strong><?= esc($session['display_name']) ?></strong> · <?= esc($session['status']) ?><p class="muted"><?= esc($session['phase']) ?><?= $session['game_key'] ? ' · '.esc($session['game_key']) : '' ?> · <?= (int)$session['rounds_completed'] ?> correct actions</p><div class="row">
<?php foreach ($session['status'] === 'ACTIVE' ? ['pause','end'] : ($session['status'] === 'PAUSED' ? ['resume','end'] : ['end']) as $action): ?><form method="post"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="session_id" value="<?= (int)$session['id'] ?>"><button class="<?= $action === 'end' ? 'button danger' : 'button' ?>" name="action" value="<?= esc($action) ?>"><?= ucfirst($action) ?></button></form><?php endforeach; ?></div></article><?php endforeach; ?>
<a class="button alt" href="/mochi-play">Open TV screen</a></section>
<section class="card"><h2>Report for parent</h2><p class="muted">A factual download only. Child activity is not sent to an AI provider while zero-retention status is unverified.</p><form method="post"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="action" value="report"><label for="report-profile">Profile</label><select id="report-profile" name="profile_id" required><?php foreach ($profiles as $p): ?><option value="<?= (int)$p['id'] ?>"><?= esc($p['display_name']) ?></option><?php endforeach; ?></select><div class="row"><div><label for="from">From</label><input id="from" type="date" name="from" value="<?= date('Y-m-01') ?>" required></div><div><label for="to">To</label><input id="to" type="date" name="to" value="<?= date('Y-m-d') ?>" required></div></div><label for="notes">Parent notes (optional)</label><textarea id="notes" name="notes" rows="3" maxlength="2000"></textarea><button type="submit" <?= !$profiles ? 'disabled' : '' ?>>Download report</button></form></section></div>
<section style="margin-top:25px"><h2>Child profiles</h2><p class="muted">Children use a paired remote, never a login account.</p><div class="grid">
<?php foreach ($profiles as $p): ?><form class="card" method="post"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="action" value="profile"><input type="hidden" name="profile_id" value="<?= (int)$p['id'] ?>"><h2><?= esc($p['display_name']) ?></h2><label>Name<input name="display_name" value="<?= esc($p['display_name']) ?>" required maxlength="80"></label><div class="row"><label>Language<select name="language"><option value="es" <?= $p['language'] === 'es' ? 'selected' : '' ?>>Español</option><option value="en" <?= $p['language'] === 'en' ? 'selected' : '' ?>>English</option></select></label><label>Current step<select name="step"><?php foreach (['M1','M2','M3'] as $step): ?><option value="<?= $step ?>" <?= $p['step'] === $step ? 'selected' : '' ?>><?= $step ?></option><?php endforeach; ?></select></label></div><div class="row"><label>Session minutes<input type="number" name="session_minutes" min="5" max="30" value="<?= (int)$p['session_minutes'] ?>"></label><label>Correct responses before hints fade<input type="number" name="hint_fade_after" min="2" max="12" value="<?= (int)$p['hint_fade_after'] ?>"></label></div><div class="row"><label>Brightness %<input type="number" name="brightness" min="20" max="100" value="<?= (int)$p['brightness'] ?>"></label><label>Motion %<input type="number" name="motion" min="0" max="100" value="<?= (int)$p['motion'] ?>"></label><label>Volume %<input type="number" name="volume" min="0" max="100" value="<?= (int)$p['volume'] ?>"></label></div><button type="submit">Save profile</button></form><?php endforeach; ?>
<?php if (!$profiles): ?><p class="card">Create a profile from the Play screen to begin.</p><?php endif; ?>
</div></section></main></div></div></body></html>
