<?php

use App\Services\MochiPairingService;
use App\Services\MochiPlaySite;

MochiPlaySite::requireSite();
if (isset($_GET['worker']) && \App\Services\MochiFamilyService::enabled()) {
    header('Content-Type: application/javascript; charset=utf-8');
    header('Service-Worker-Allowed: '.MochiPlaySite::path('mochi-play'));
    readfile(dirname(__DIR__,5).'/ops/mochi/offline.js');
    exit;
}
if (isset($_GET['episode'])) {
    try {
        (new \App\Services\MochiSoloService())->platformVideo((string)($_COOKIE['mochi_local']??''),(string)$_GET['episode']);
    } catch (DomainException) {
        http_response_code(404);
        exit;
    }
}
if (isset($_GET['science_photo'])) {
    try {
        (new \App\Services\MochiSoloService())->workshop((string)($_COOKIE['mochi_local']??''),'view',['id'=>$_GET['science_photo']]);
    } catch (DomainException) {
        http_response_code(404);
        exit;
    }
}
if (\App\Services\MochiFamilyService::enabled() && isset($_GET['family_video'])) {
    try {
        (new \App\Services\MochiSoloService())->familyMedia((string)($_COOKIE['mochi_local']??''),(string)$_GET['family_video'],(string)($_GET['part']??''));
    } catch (DomainException) {
        http_response_code(404);
        exit;
    }
}
if (\App\Services\MochiFamilyService::enabled() && isset($_GET['drawing'])) {
    if (empty($_SESSION['mochi_solo']) || $_SESSION['mochi_solo']['demo']) {http_response_code(403);exit;}
    (new \App\Services\MochiSoloService())->drawing((string)($_COOKIE['mochi_local']??''),(int)$_GET['drawing']);
}
if (\App\Services\MochiFamilyService::enabled() && isset($_GET['media'])) {
    if (!is_string($_GET['media']) || !str_ends_with($_GET['media'],'.webp')) {
        http_response_code(404);
        exit;
    }
    (new \App\Services\MochiPrograms((new \App\Repositories\Connection())->pdo()))->serve($_GET['media']);
}
if (\App\Services\MochiFamilyService::enabled() || (($_GET['solo'] ?? '') === '1' && !isset($_GET['remote']))) {
    require __DIR__ . '/solo.php';
    exit;
}
$remote = isset($_GET['remote']);
$profiles = [];
$error = '';
if (!$remote) {
    $user = MochiPlaySite::requireAdmin();
    try {
        $profiles = (new MochiPairingService())->profiles(MochiPlaySite::adultId($user));
    } catch (Throwable $e) {
        error_log('[Mochi screen] ' . get_class($e));
        $error = 'Play is temporarily unavailable.';
    }
}
$csrf = MochiPlaySite::csrf();
?>
<!doctype html>
<html lang="en">
<head>
    <?php require dirname(__DIR__,3).'/mochi-pwa.php'; ?>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex,nofollow"><title>Mochi Play</title>
<style>
*{box-sizing:border-box}html,body{margin:0;min-height:100%;font-family:system-ui,-apple-system,sans-serif}body{background:radial-gradient(circle at 70% 15%,#314482 0,#121b3d 44%,#090e22 100%);color:#fff}.shell{min-height:100dvh;display:grid;place-items:center;padding:clamp(20px,5vw,64px)}.panel{width:min(100%,800px);padding:clamp(24px,5vw,60px);border:1px solid #7a9eff55;border-radius:32px;background:#ffffff10;box-shadow:0 30px 100px #0008;backdrop-filter:blur(18px)}.eyebrow{font-size:.85rem;letter-spacing:.16em;text-transform:uppercase;color:#aed2ff;font-weight:800}h1{font-size:clamp(2.5rem,6vw,5rem);line-height:1.04;margin:14px 0 24px}p{font-size:clamp(1rem,2vw,1.3rem);line-height:1.5;color:#d7e5ff}label{display:block;margin:22px 0 8px;font-weight:750}input,select,button{font:inherit}input,select{width:100%;min-height:54px;padding:12px 16px;border-radius:15px;border:1px solid #9db8e0;background:#fff;color:#111e38}button{cursor:pointer;min-height:54px;border:0;border-radius:15px;background:#b8f26c;color:#10250b;font-weight:850;padding:12px 22px}button:focus-visible,input:focus-visible,select:focus-visible{outline:4px solid #fff;outline-offset:3px}.row{display:flex;gap:12px;flex-wrap:wrap;align-items:end}.row>*{flex:1 1 180px}.code{font-size:clamp(5rem,16vw,11rem);font-weight:900;letter-spacing:.06em;line-height:1;text-align:center;font-variant-numeric:tabular-nums;color:#c7f78a;margin:26px 0}.muted{opacity:.8}.hidden{display:none!important}.notice{min-height:1.5em;color:#ffde90}.digits{font-size:2.4rem;letter-spacing:.28em;text-align:center;font-weight:800}form{margin:0}.remote .panel{max-width:460px}.remote h1{font-size:2.5rem}.remote .code{font-size:4rem}@media(max-width:600px){.panel{border-radius:22px}.code{letter-spacing:0}}
.game-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;margin-top:25px}.game-card{min-height:180px;border:2px solid #ffffff55;border-radius:22px;padding:18px;background:linear-gradient(140deg,#4359aa,#1a2a56);transition:transform .2s,border-color .2s,box-shadow .2s}.game-card.selected{transform:scale(1.035);border-color:#d5fb86;box-shadow:0 0 0 5px #b8f26c55}.game-card strong{display:block;font-size:clamp(1.1rem,2.5vw,1.5rem);margin-top:18px}.game-card small{color:#d4e6ff}.art{position:relative;width:72px;height:72px;border-radius:50%;background:#b8f26c;box-shadow:inset -12px -10px 0 #3053a755,0 10px 20px #0004}.game-card:nth-child(2) .art{border-radius:18px;background:#fa905b}.game-card:nth-child(3) .art{background:#f865a7}.game-card:nth-child(4) .art{border-radius:14px;background:linear-gradient(90deg,#1deac1 30%,#2b347e 30% 36%,#1deac1 36% 64%,#2b347e 64% 70%,#1deac1 70%)}.game-card img{width:100%;height:108px;object-fit:cover;border-radius:14px}.game-card img+strong{margin-top:10px}.play-field{position:relative;min-height:260px;margin:20px 0;border-radius:22px;overflow:hidden;background:linear-gradient(#293e85,#638bc4 70%,#b9e9cb 70%);border:2px solid #a4c6f4}.play-field:after{content:'';position:absolute;bottom:22%;left:8%;width:84%;height:12px;background:#f7f3d7;border-radius:20px}.play-piece{position:absolute;left:45%;bottom:25%;width:76px;height:76px;border-radius:50%;background:#b8f26c;box-shadow:inset -10px -12px 0 #5caa71;transition:transform .25s}.play-field.jump .play-piece{animation:hop var(--hop-duration,.65s) ease-out}.play-field.car .play-piece{width:120px;height:56px;border-radius:20px;background:#ff9f5c}.play-field.balloons .play-piece{background:#f865a7}.play-field.lanes .play-piece{border-radius:18px;background:#71e9e0}@keyframes hop{50%{transform:translateY(-100px)}}.controls{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-top:25px}.controls button{min-height:92px;font-size:1.5rem}.controls .green{background:#b8f26c}.controls .red{background:#f36570}.controls .blue{background:#7bbfff}.controls .yellow{background:#ffdf70}.controls .left,.controls .right,.controls .up{background:#d7e6ff}.controls button.hint{animation:hint 1s ease-in-out infinite alternate}@keyframes hint{to{box-shadow:0 0 0 12px #fff8;filter:brightness(1.25)}}@media(max-width:600px){.game-grid{grid-template-columns:1fr 1fr;gap:10px}.game-card{min-height:140px;padding:12px}.art{width:50px;height:50px}.controls button{min-height:90px}}@media(prefers-reduced-motion:reduce){.play-field.jump .play-piece,.controls button.hint{animation:none}}
</style>
</head>
<body class="<?= $remote ? 'remote' : 'screen' ?>">
<main class="shell"><section class="panel" aria-live="polite">
<div class="eyebrow">Mochi · Play together</div>
<?php if ($remote): ?>
  <div id="pair"><h1>Connect your remote</h1><p>Type the five-digit code shown on the big screen.</p>
    <form id="join-form"><label for="pair-code">Screen code</label><input id="pair-code" class="digits" name="code" inputmode="numeric" pattern="[0-9]{5}" maxlength="5" autocomplete="one-time-code" required>
    <button type="submit" style="width:100%;margin-top:16px">Connect</button></form></div>
  <div id="connected" class="hidden"><h1 id="greeting">Connected!</h1><p id="remote-prompt">Your remote is ready.</p><div id="remote-controls" class="controls"></div><p id="remote-time" class="muted"></p></div>
<?php else: ?>
  <div id="setup"><h1>Ready to play together?</h1>
    <?php if ($error): ?><p class="notice"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
    <form id="start-form"><label for="profile">Choose a child profile</label><div class="row"><select id="profile" name="profile_id" required>
    <?php foreach ($profiles as $profile): ?><option value="<?= (int)$profile['id'] ?>"><?= htmlspecialchars($profile['display_name'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?>
    </select><button type="submit" <?= !$profiles ? 'disabled' : '' ?>>Show pairing code</button></div></form>
    <form id="profile-form" style="margin-top:36px"><label for="profile-name">Add a child profile</label><div class="row"><input id="profile-name" name="name" maxlength="80" required placeholder="First name"><select name="language" aria-label="Language"><option value="es">Español</option><option value="en">English</option></select><button type="submit">Add profile</button></div></form>
  </div>
  <div id="pairing" class="hidden"><h1>Type this code on your tablet</h1><div id="screen-code" class="code" aria-label="Pairing code">•••••</div><p id="countdown" class="muted"></p><p>On the tablet, open <strong>mochi.jonnys.media/mochi-play?remote=1</strong>.</p></div>
  <div id="playing" class="hidden"><h1 id="screen-greeting">Connected!</h1><button id="sound-toggle" type="button" aria-pressed="false">Enable gentle voice</button><small class="muted">Voice clips are AI-generated from fixed phrases.</small>
    <div id="home-view"><p>¿Qué quieres jugar hoy? Usa las flechas y presiona el verde.</p><div id="game-grid" class="game-grid"></div></div>
    <div id="game-view" class="hidden"><p id="game-prompt"></p><div id="play-field" class="play-field"><div class="play-piece"></div></div><p id="game-progress" class="muted"></p></div>
    <div id="continue-view" class="hidden"><p>¿Quieres continuar? Presiona el verde.</p></div>
    <p id="screen-time" class="muted"></p>
  </div>
<?php endif; ?>
<p id="notice" class="notice" role="status"></p>
</section></main>
<script>
(() => {
  const csrf = <?= json_encode($csrf, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  const remote = <?= $remote ? 'true' : 'false' ?>;
  const el = id => document.getElementById(id);
  async function api(method, params) {
    const options = {method, credentials:'same-origin', cache:'no-store'};
    const base = <?= json_encode(MochiPlaySite::path('')) ?>;
    let url = base + 'api/mochi/play';
    if (method === 'POST') {
      options.headers = {'Content-Type':'application/x-www-form-urlencoded'};
      options.body = new URLSearchParams({...params,csrf});
    } else url += '?' + new URLSearchParams(params);
    const response = await fetch(url, options), data = await response.json();
    if (!data.ok) throw Object.assign(new Error(data.error || 'Try again.'), {retryAfter:data.retry_after || 0});
    return data;
  }
  function show(id, all) { all.forEach(key => el(key).classList.toggle('hidden', key !== id)); }
  function notice(message) { el('notice').textContent = message; }
  let previousRounds = -1, submitting = false, lockUntil = 0;
  let soundEnabled = false, lastSoundRevision = -1, lastSoundPhase = null;
  const voice = new Audio();
  function speak(name, volume) {
    if (!soundEnabled) return;
    voice.pause(); voice.currentTime = 0;
    voice.src = base + 'mochi/audio/' + name + '.mp3';
    voice.volume = Math.max(0, Math.min(1, Number(volume ?? 70) / 100));
    voice.play().catch(() => notice('Tap Enable gentle voice to hear Mochi.'));
  }
  if (!remote) el('sound-toggle').addEventListener('click', () => {
    soundEnabled = !soundEnabled;
    el('sound-toggle').textContent = soundEnabled ? 'Voice on · tap to mute' : 'Enable gentle voice';
    el('sound-toggle').setAttribute('aria-pressed', String(soundEnabled));
    if (soundEnabled) speak('welcome', 70); else voice.pause();
  });
  const labels = {green:'●',left:'←',right:'→',up:'↑',red:'Rojo',blue:'Azul',yellow:'Amarillo'};
  function renderControls(state) {
    const controls = el('remote-controls'); controls.replaceChildren();
    if (state.status !== 'ACTIVE') { el('remote-prompt').textContent = state.status === 'PAUSED' ? 'Paused by Dad.' : 'Session ended.'; return; }
    const keys = state.phase === 'HOME' ? ['left','green','right'] : state.phase === 'CONTINUE' ? ['green'] : state.game.step === 'M2' ? ['red','blue','yellow'] : state.game.step === 'M3' ? ['left','right'] : ['green'];
    el('remote-prompt').textContent = state.phase === 'HOME' ? 'Choose a game with the arrows. Press green to play.' : state.phase === 'CONTINUE' ? '¿Quieres continuar? Presiona el verde.' : state.game.step === 'M1' ? 'Presiona el verde' : state.game.step === 'M2' ? 'Presiona el ' + labels[state.expected].toLowerCase() : 'Presiona la flecha ' + labels[state.expected];
    keys.forEach(key => { const button=document.createElement('button'); button.type='button'; button.className=key + (state.hints && state.expected===key ? ' hint' : ''); button.textContent=labels[key]; button.setAttribute('aria-label',key); button.addEventListener('click',()=>press(key)); controls.append(button); });
    el('remote-time').textContent = Math.ceil(state.seconds_remaining/60) + ' min left';
  }
  function renderScreen(state) {
    if (state.status !== 'ACTIVE') { voice.pause(); lastSoundPhase=null; el('screen-greeting').textContent=state.status === 'PAUSED' ? 'Pausa' : 'Session ended'; show('continue-view',['home-view','game-view','continue-view']); el('continue-view').textContent=state.status === 'PAUSED' ? 'Volvemos en un momento.' : '¡Gran trabajo hoy, ' + state.profile + '! Ahora ve a jugar con papá.'; return; }
    el('screen-greeting').textContent = '¡Hola, ' + state.profile + '!';
    const brightness = Number(state.settings?.brightness ?? 80);
    el('playing').style.filter = 'brightness(' + Math.max(0.65, Math.min(1.1, brightness / 80)) + ')';
    el('play-field').style.setProperty('--hop-duration', Number(state.settings?.motion ?? 80) < 30 ? '0s' : '.65s');
    if (state.revision !== lastSoundRevision) {
      if (state.phase === 'HOME' && lastSoundPhase !== 'HOME') speak('choose', state.settings?.volume);
      else if (state.phase === 'GAME' && lastSoundPhase !== 'GAME') speak('green', state.settings?.volume);
      else if (state.phase === 'GAME' && state.rounds > previousRounds) speak('good', state.settings?.volume);
      else if (state.phase === 'CONTINUE') speak('continue', state.settings?.volume);
      lastSoundRevision = state.revision;
      lastSoundPhase = state.phase;
    }
    el('screen-time').textContent = Math.ceil(state.seconds_remaining/60) + ' min left';
    show(state.phase === 'HOME' ? 'home-view' : state.phase === 'CONTINUE' ? 'continue-view' : 'game-view',['home-view','game-view','continue-view']);
    if (state.phase === 'HOME') {
      const grid=el('game-grid'); grid.replaceChildren();
      state.games.forEach((game,index)=>{const card=document.createElement('div'); card.className='game-card'+(index===state.selected?' selected':''); const art=document.createElement('img');art.src=base + 'mochi/games/'+game.key+'.png';art.alt='';art.width=300;art.height=108;art.loading='lazy';const title=document.createElement('strong');title.textContent=game.name;const tag=document.createElement('small');tag.textContent=game.group;card.append(art,title,tag);grid.append(card);});
    } else if (state.phase === 'GAME') {
      el('game-prompt').textContent=state.game.step==='M1'?'Presiona el verde':state.game.step==='M2'?'Presiona el '+labels[state.expected].toLowerCase():'Presiona la flecha '+labels[state.expected];
      el('game-progress').textContent=state.game.name+' · '+state.rounds+' aciertos';
      const field=el('play-field'); field.className='play-field '+({ 'jumping-car':'car','color-balloons':'balloons','lane-run':'lanes'}[state.game.key]||'');
      if (state.rounds!==previousRounds && previousRounds>=0){field.classList.remove('jump');void field.offsetWidth;field.classList.add('jump');} previousRounds=state.rounds;
    }
  }
  async function press(key) {
    if (submitting) return; submitting=true;
    try {const {state}=await api('POST',{action:'press',key,input_id:crypto.randomUUID()}); renderControls(state);}
    catch(error){notice(error.message);} finally {submitting=false;}
  }
  async function poll() {
    try {
      const {state} = await api('GET',{role:remote ? 'tablet' : 'screen'});
      if (Date.now()>lockUntil) notice('');
      if (remote) {
        show('connected',['pair','connected']);
        el('greeting').textContent = state.status === 'ENDED' ? 'Session ended' : 'Hi, ' + state.profile + '!';
        renderControls(state);
      } else if (state.status === 'PAIRING') {
        show('pairing',['setup','pairing','playing']);
        el('screen-code').textContent = state.code;
        el('countdown').textContent = 'New code in ' + state.seconds_remaining + ' seconds';
      } else {
        show('playing',['setup','pairing','playing']);
        renderScreen(state);
      }
    } catch (error) {
      if (error.message === 'Session unavailable.') {
        show(remote ? 'pair' : 'setup', remote ? ['pair','connected'] : ['setup','pairing','playing']);
      } else notice('Reconnecting…');
    }
  }
  if (remote) {
    el('join-form').addEventListener('submit', async event => {
      event.preventDefault();
      try { await api('POST',{action:'join',code:el('pair-code').value}); el('pair-code').value=''; await poll(); }
      catch (error) { if(error.retryAfter) lockUntil=Date.now()+error.retryAfter*1000; notice(error.retryAfter ? 'Let’s wait a little. Back in ' + Math.ceil(error.retryAfter/60) + ' min.' : error.message); }
    });
  } else {
    el('start-form').addEventListener('submit', async event => {
      event.preventDefault();
      try { const {state}=await api('POST',{action:'start',profile_id:el('profile').value}); show('pairing',['setup','pairing','playing']); el('screen-code').textContent=state.code; await poll(); }
      catch (error) { notice(error.message); }
    });
    el('profile-form').addEventListener('submit', async event => {
      event.preventDefault();
      try { const {id}=await api('POST',{action:'profile',name:el('profile-name').value,language:event.target.elements.namedItem('language').value}); const option=new Option(el('profile-name').value,id); el('profile').add(option); el('profile').value=String(id); el('start-form').querySelector('button').disabled=false; el('profile-name').value=''; notice('Profile added.'); }
      catch (error) { notice(error.message); }
    });
  }
  poll(); setInterval(poll, 2000);
})();
</script>
</body></html>
