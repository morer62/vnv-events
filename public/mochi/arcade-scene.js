'use strict';
// Shared level screen for the five arcade games. The map owns input, audio and progress.
window.MochiScene = ({
  $,
  cv,
  g: ctx,
  MOCHI,
  LANG,
  calma,
  datos,
  session,
  son,
  escucha,
  rr,
  bola,
  M,
  ORDEN,
  IC,
  fuegos,
  settings,
  audio,
}) => {
  const en = LANG === 'en';
  const t = (es, enText) => (en ? enText : es);
  const game = document.body.dataset.game;
  const base = document.body.dataset.base;
  const words = {
    flight: ['¡Arriba!', 'Up!'],
    blocks: ['¡Más!', 'More!'],
    'bouncing-ball': ['¡Salta!', 'Jump!'],
    'color-balloons': ['¡Pum!', 'Pop!'],
    stars: ['¡Fuego!', 'Fire!'],
  };
  const T = {
    v: t('Volver', 'Back'),
    mic: t('Jugar con mi voz', 'Play with my voice'),
    mic1: t('Mochi te escucha', 'Mochi is listening'),
    ya: t(...words[game]),
    sig: t('Siguiente', 'Next'),
    otra: t('Otra vez', 'Again'),
    mapa: t('Mapa', 'Map'),
    seguir: t('Jugar nivel', 'Play level'),
    w: t(['Campo', 'Playa', 'Nieve', 'Dulces', 'Ciudad'], ['Farm', 'Beach', 'Snow', 'Candy', 'City']),
    d: t(
      ['Fácil', 'Medio', 'Difícil', 'Muy difícil', 'Experto'],
      ['Easy', 'Medium', 'Hard', 'Very hard', 'Expert'],
    ),
  };
  const AJ = { niveles: 20, porMundo: 4 };
  const J = { modo: 'menu' };
  let freeze = 0;
  const colors = ['#ea7189', '#368fc8', '#64c699', '#ae80dc', '#ffad63', '#f6d88a'];
  const clamp = (x, min, max) => Math.min(max, Math.max(min, x));
  const limit = clamp;
  const random = (min, max) => min + Math.random() * (max - min);
  const neighborhoods = [
    ['pizzeria', 'La pizzería', 'The Pizzeria', '#282866', '#bd8ac1', '🍕'],
    ['cat-house', 'El gato dormido', 'The Sleeping Cat', '#222051', '#cf88a6', '💤'],
    ['tower', 'La torre del DJ', 'DJ Tower', '#1a2059', '#806ee4', '🎧'],
    ['castle', 'El castillo', 'The Castle', '#48245d', '#d67896', '👑'],
    ['wheel', 'El parque de diversiones', 'The Fun Fair', '#30356d', '#e4a466', '🎡'],
    ['port', 'El puerto', 'The Harbor', '#174477', '#73c1dd', '⚓'],
    ['pond', 'El estanque', 'The Pond', '#1e4052', '#82ac92', '🌸'],
  ];
  const images = {};
  for (const name of [
    ...neighborhoods.map((row) => row[0]),
    'balloon',
    'cape',
    'octopus',
    'cloud',
    'train',
    'rocket',
    'ball',
    'frog',
    'fish',
  ]) {
    images[name] = new Image();
    images[name].src = base + 'art/' + name + '.webp';
  }
  const tune = new Audio();
  tune.loop = true;
  const hue = '#12664e';
  let nivel = 1,
    world,
    w,
    h,
    x,
    y,
    px,
    py,
    velocity,
    elapsed,
    travel,
    zone,
    light,
    secret,
    stars,
    miss,
    shield,
    invulnerable,
    boost,
    asked,
    need,
    objects,
    particles,
    balls,
    shots,
    bursts,
    spawn,
    points,
    progress,
    held,
    keys = new Set();
  let timer = 0,
    goalX = 0,
    phase = 0,
    score = '',
    message = '',
    messageTime = 0,
    barSize = 0,
    streak = 0,
    combo = 0,
    requested = -1,
    extra = 0;
  const pointers = new Map();
  const difficult = () => settings.mode !== 'easy' && (datos.f?.[nivel] || 0) < 2;
  function resize() {
    const ratio = Math.min(2, devicePixelRatio || 1);
    const ow = w,
      oh = h;
    w = innerWidth;
    h = innerHeight;
    cv.width = Math.round(w * ratio);
    cv.height = Math.round(h * ratio);
    ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
    if (!ow || !oh || J.modo === 'menu') return;
    const sx = w / ow,
      sy = h / oh;
    x *= sx;
    px *= sx;
    y *= sy;
    py *= sy;
    for (const o of [...objects, ...balls, ...shots, ...bursts]) {
      if (o.x !== undefined) o.x *= sx;
      if (o.y !== undefined) o.y *= sy;
      if (o.width) o.width *= sx;
      if (o.height) o.height *= sy;
    }
  }
  addEventListener('resize', resize);
  resize();
  function rect(x, y, width, height, color, r = 0) {
    ctx.fillStyle = color;
    rr(ctx, x, y, width, height, r);
    ctx.fill();
  }
  function circle(x, y, r, color) {
    ctx.fillStyle = color;
    ctx.beginPath();
    ctx.arc(x, y, Math.max(0, r), 0, Math.PI * 2);
    ctx.fill();
  }
  function art(name, x, y, size) {
    const img = images[name];
    if (img?.naturalWidth) ctx.drawImage(img, x - size / 2, y - size / 2, size, size);
    else circle(x, y, size / 2, hue);
  }
  function star(x, y, r, color = '#F6D88A') {
    ctx.fillStyle = color;
    ctx.beginPath();
    for (let i = 0; i < 10; i++) {
      const angle = (i * Math.PI) / 5 - Math.PI / 2;
      const radius = i % 2 ? r * 0.53 : r;
      ctx.lineTo(x + Math.cos(angle) * radius, y + Math.sin(angle) * radius);
    }
    ctx.fill();
  }
  function cloud(x, y, r) {
    circle(x - r * 0.56, y, r * 0.56, '#fff');
    circle(x + r * 0.56, y, r * 0.58, '#fff');
    circle(x, y - r * 0.3, r * 0.8, '#fff');
    rect(x - r * 0.6, y, r * 1.2, r * 0.57, '#fff', 12);
  }
  function spark(x, y, color, count = 10) {
    for (let i = 0; i < (calma ? 2 : count); i++)
      particles.push({ x, y, dx: random(-115, 115), dy: random(-180, 25), color, life: 0.75 });
  }
  function sprite(key, cx, cy, d) {
    const image = images[key];
    if (image.naturalWidth) ctx.drawImage(image, cx - d / 2, cy - d / 2, d, d);
  }
  function city() {
    const row = neighborhoods[zone];
    const sky = ctx.createLinearGradient(0, 0, 0, h);
    sky.addColorStop(0, row[3]);
    sky.addColorStop(1, row[4]);
    ctx.fillStyle = sky;
    ctx.fillRect(0, 0, w, h);
    for (let i = 0; i < 75; i++) {
      const sx = (w + ((i * 173 - travel * 0.034) % w)) % w;
      star(sx, (i * 89) % h, 2 + (i % 3), '#fffada');
    }
    const span = Math.min(w * 0.18, h * 0.24);
    for (let i = 0; i < Math.ceil(w / span) + 2; i++) {
      const j = i + Math.floor((travel * 0.14) / span);
      const left = i * span - ((travel * 0.14) % span);
      const high = h * (0.16 + ((j * 5) % 11) * 0.018);
      rect(left, h - high, span * 0.94, high, light ? '#bca7eb' : '#66578d', 8);
      for (let k = 0; k < 3; k++)
        for (let n = 0; n < 4; n++) {
          rect(
            left + span * (0.17 + k * 0.24),
            h - high + 12 + n * 17,
            span * 0.1,
            9,
            light || (j + k + n) % 3 === 0 ? '#ffeb99' : '#9985c2',
            3,
          );
        }
    }
    const side = Math.min(w * 0.28, h * 0.4);
    for (let i = 0; i < Math.ceil(w / side) + 2; i++) {
      const j = i + Math.floor((travel * 0.36) / side);
      const cx = i * side + side / 2 - ((travel * 0.36) % side);
      const key = neighborhoods[(j + zone) % 7][0];
      if (light) {
        ctx.shadowBlur = 25;
        ctx.shadowColor = '#ffe88c';
      }
      sprite(key, cx, h - side * 0.44, side);
      ctx.shadowBlur = 0;
    }
    if (secret > 0) {
      ctx.font = Math.min(100, h * 0.18) + 'px sans-serif';
      ctx.fillText(row[5], w * 0.7, h * 0.25);
    }
  }
  function say(text) {
    message = text;
    messageTime = 1.2;
  }
  function challenge() {
    if (asked || !session.mic) return;
    asked = true;
    session.oye = true;
    timer = 3;
    $('pide').classList.add('on');
  }
  function grant(spoken) {
    timer = 0;
    session.oye = false;
    $('pide').classList.remove('on');
    boost = spoken ? 4 : 2;
    if (game === 'blocks') launch(x, h - 70, 2);
    if (game === 'bouncing-ball') velocity = -Math.sqrt(h) * 22;
    if (game === 'color-balloons')
      for (const o of objects) if (o.color === requested || requested < 0) pop(o);
    if (game === 'stars') for (let i = 0; i < 6; i++) bursts.push({ x: (w * (i + 1)) / 7, y: 80 });
    son.turbo();
  }
  $('pide').onclick = () => {
    if (timer) grant(false);
  };
  function arranca(n) {
    session.reset();
    session.start(n);
    nivel = n;
    world = Math.floor((n - 1) / 4);
    J.modo = 'juega';
    zone = world;
    x = px = w / 2;
    y = py = h * 0.68;
    elapsed =
      travel =
      velocity =
      light =
      secret =
      stars =
      miss =
      boost =
      timer =
      extra =
      progress =
      spawn =
        0;
    invulnerable = freeze = 0;
    asked = held = false;
    points = 0;
    goalX = w * 0.22;
    phase = 0;
    shield = 1;
    message = '';
    messageTime = 0;
    objects = [];
    particles = [];
    balls = [];
    shots = [];
    bursts = [];
    requested = -1;
    combo = streak = 0;
    keys.clear();
    pointers.clear();
    document.body.classList.remove('menu');
    $('menu').classList.remove('on');
    $('fin').classList.remove('on');
    $('pide').classList.remove('on');
    cv.focus({ preventScroll: true });
    if (game === 'flight') {
      x = goalX;
      y = h * 0.47;
      need = 12 + Math.floor(n / 3);
      tune.src = base + 'audio/city-' + zone + '.mp3';
      tune.volume = settings.volume / 480;
      if (!session.mudo) tune.play().catch(() => {});
    } else if (game === 'blocks') board();
    else if (game === 'bouncing-ball') platforms();
    else if (game === 'stars') need = 10 + n;
    else need = 18 + Math.floor(n * 0.8);
  }
  function lose(reason) {
    if (invulnerable > 0) return;
    miss++;
    son.golpe();
    freeze = 0.32;
    say(t('¡PUM!', 'CRASH!') + '  −1');
    if (miss === 3) {
      finish(false, reason);
      return;
    }
    invulnerable = 2;
  }
  function finish(won, reason) {
    if (J.modo !== 'juega') return;
    J.modo = 'resultado';
    J.resultado = { won, reason, left: 1.9 };
    tune.pause();
    session.oye = false;
    $('pide').classList.remove('on');
    if (won) {
      son.meta();
      son.publico();
      fuegos(6);
    } else son.pierde();
  }
  function result(won, reason) {
    J.modo = 'fin';
    const e = won ? 1 + Number(miss < 2) + Number(miss === 0) : 0;
    if (won) {
      datos.e[nivel] = Math.max(datos.e[nivel] || 0, e);
      if (nivel === datos.n && nivel < 20) datos.n++;
      fuegos(nivel % 4 === 0 ? 16 : 8);
    }
    session.save(nivel, e);
    $('fin').className = 'capa on ' + (won ? 'gana' : 'pierde') + (won && nivel % 4 === 0 ? ' copon' : '');
    $('ftit').textContent = won
      ? nivel % 4 === 0
        ? t('¡Mundo completo!', 'World complete!')
        : t('¡Ganaste!', 'You won!')
      : t('¡Casi!', 'So close!');
    $('fsub').textContent = reason;
    $('est').innerHTML = IC.e.repeat(3);
    [...$('est').children].forEach((item, i) => {
      if (i < e) setTimeout(() => item.classList.add('on'), 220 + 320 * i);
    });
    $('sig').style.display = won && nivel < 20 ? '' : 'none';
    $('otra').className = won && nivel < 20 ? 'sec' : 'gran';
    $(won && nivel < 20 ? 'sig' : 'otra').focus({ preventScroll: true });
  }
  function drawStatus() {
    $('barra').style.width = Math.min(100, progress * 100) + '%';
    $('lugar').textContent = t('Nivel ', 'Level ') + nivel;
    $('mon').textContent = score;
    if (game !== 'color-balloons') {
      for (let i = 0; i < 3; i++)
        bola(
          ctx,
          25 + i * 26,
          h - 22,
          10,
          i < 3 - miss ? '#a4f7ff' : '#8ca7bc',
          i < 3 - miss ? '#3c87b9' : '#596b81',
        );
    }
    if (J.modo === 'resultado') {
      const won = J.resultado.won;
      ctx.fillStyle = won ? '#66420052' : '#14365d89';
      rect(0, 0, w, h, ctx.fillStyle);
      ctx.textAlign = 'center';
      ctx.font = '600 ' + Math.min(w * 0.14, 85) + 'px Fredoka';
      ctx.strokeStyle = '#1b3a4b';
      ctx.lineWidth = 8;
      const label = won ? t('¡Ganaste!', 'You won!') : t('¡Casi!', 'So close!');
      ctx.strokeText(label, w / 2, h / 2);
      ctx.fillStyle = won ? '#ffd84d' : '#c1ebff';
      ctx.fillText(label, w / 2, h / 2);
      ctx.textAlign = 'start';
      return;
    }
    if (messageTime > 0) {
      ctx.textAlign = 'center';
      ctx.font = '600 ' + Math.min(w * 0.1, 48) + 'px Fredoka';
      ctx.lineWidth = 5;
      ctx.strokeStyle = '#253961';
      ctx.fillStyle = '#ffd84d';
      ctx.strokeText(message, w * 0.5, h * 0.28);
      ctx.fillText(message, w * 0.5, h * 0.28);
      ctx.textAlign = 'start';
    }
  }
  function flight(dt) {
    city();
    const velocityX = Math.max(135, Math.min(250, w * 0.38));
    const spacing = velocityX * (3.7 - world * 0.14);
    travel += dt * velocityX;
    x += (goalX - x) * Math.min(1, dt * 10);
    velocity += ((keys.has('ArrowDown') ? h * 0.6 : held ? -h * 0.62 : h * 0.35) - velocity) * dt * 7;
    y = clamp(y + velocity * dt, h * 0.15, h * 0.88);
    if (phase < need && phase * spacing < travel + w + 250) {
      const kind = (phase + world) % 5;
      objects.push({
        pos: phase * spacing + w * 0.8,
        center: 0.49 + 0.16 * Math.sin(phase * 1.8),
        kind,
        phase: phase * 1.9,
        marked: false,
        stars: [],
      });
      phase++;
    }
    const gap = Math.max(120, h * ((difficult() ? 0.49 : 0.58) - world * 0.035));
    for (const gate of objects) {
      const sx = gate.pos - travel,
        cy = limit(
          h * (gate.center + Math.sin(elapsed * 1.6 + gate.phase) * world * 0.02),
          gap / 2 + 44,
          h - gap / 2 - 36,
        );
      const top = cy - gap / 2,
        bottom = cy + gap / 2;
      const side = Math.min(105, h * 0.22, w * 0.25);
      const extra = gate.kind === 2 ? 'cloud' : gate.kind === 3 ? 'octopus' : 'balloon';
      if (gate.kind === 1) {
        rect(sx - 7, 0, 14, top, '#ffce67');
        ctx.save();
        ctx.translate(sx, top - 30);
        ctx.rotate(Math.sin(elapsed * 2) * 0.48);
        rect(-side / 2, -6, side, 12, '#f3ba50', 6);
        ctx.restore();
      } else if (gate.kind === 4) {
        rect(sx - side * 0.65, top - 9, side * 1.3, 9, '#efbb71', 4);
        sprite('train', sx, top - side * 0.48, side);
      } else sprite(extra, sx, top - side * 0.46, side);
      if (gate.kind === 3) sprite('octopus', sx, bottom + side * 0.44, side);
      else if (gate.kind === 2) sprite('cloud', sx, bottom + side * 0.34, side);
      else {
        rect(sx - side * 0.24, bottom, side * 0.48, h, '#695187', 10);
        rect(sx - side * 0.31, bottom, side * 0.62, 13, '#ffd38c', 6);
      }
      for (let i = 0; i < 5; i++) {
        const rx = sx - 120 + i * 28,
          ry = cy + Math.sin(i + gate.phase) * gap * 0.19;
        if (gate.stars[i]) continue;
        if (Math.hypot(rx - x, ry - y) < 32 || boost) {
          gate.stars[i] = true;
          stars++;
          son.estrella();
        } else star(rx, ry, 11, '#ffdc46');
      }
      if (
        !gate.marked &&
        Math.abs(sx - x) < 32 &&
        Math.abs(y - cy) > gap / 2 - 20 &&
        !boost &&
        !invulnerable
      ) {
        lose(t('Aros cruzados ', 'Rings cleared ') + points + '/' + need);
        y = cy;
        velocity = 0;
      }
      if (!gate.marked && sx <= x) {
        points++;
        gate.marked = true;
      }
    }
    objects = objects.filter((o) => o.pos - travel > -160);
    if (boost || invulnerable) {
      ctx.strokeStyle = '#ccf4ff';
      ctx.lineWidth = 4;
      ctx.beginPath();
      ctx.arc(x, y, 46, 0, Math.PI * 2);
      ctx.stroke();
    }
    sprite('cape', x, y, Math.min(95, h * 0.2, w * 0.26));
    progress = points / need;
    score = '★ ' + stars + ' · ' + points + '/' + need;
    if (phase === need) {
      const roof = objects.find((o) => o.pos >= (need - 1) * spacing + w * 0.8);
      if (roof) {
        const landing = roof.pos - travel + 90;
        rect(landing - 42, h * 0.74, 84, h * 0.26, '#66578d', 8);
        rect(landing - 48, h * 0.74, 96, 10, '#ffd84d', 6);
        for (let i = 0; i < 3; i++) star(landing - 27 + i * 27, h * 0.74 - 24, 12, '#ffd84d');
      }
    }
    if (points === need) {
      finish(true, t('¡Llegaste a la azotea!', 'You reached the rooftop!'));
    }
  }

  function launch(x, y, count) {
    for (let i = 0; i < count; i++) {
      const angle = count === 1 ? 1.13 : (Math.PI * (i + 1)) / (count + 1);
      const speed = Math.min(530, Math.max(270, h * 0.64)) * (1 + world * 0.075);
      balls.push({ x, y, dx: Math.cos(angle) * speed, dy: -Math.sin(angle) * speed });
    }
  }
  function deflect(ball, obstacle) {
    const dx = ball.x - obstacle.x,
      dy = ball.y - obstacle.y;
    const overlapX = obstacle.width / 2 + 8 - Math.abs(dx);
    const overlapY = obstacle.height / 2 + 8 - Math.abs(dy);
    if (overlapX <= 0 || overlapY <= 0) return false;
    if (overlapX < overlapY) {
      const side = dx >= 0 ? 1 : -1;
      ball.x += side * overlapX;
      ball.dx = side * Math.abs(ball.dx);
    } else {
      const side = dy >= 0 ? 1 : -1;
      ball.y += side * overlapY;
      ball.dy = side * Math.abs(ball.dy);
    }
    return true;
  }
  // Each picture is made of actual bricks. A missing tile stays missing after a lost ball.
  const patterns = [
    ['000010000', '001111000', '011111101', '111111111', '011111101', '001111000', '000010000'],
    ['000010000', '000111000', '000111000', '000111000', '001111100', '011010110', '010010010'],
    ['010000010', '111000111', '111111111', '111111111', '111101111', '111101111', '111101111'],
  ];
  function board() {
    const pattern = patterns[(nivel - 1) % patterns.length];
    const cellW = Math.min(w * 0.1, h * 0.094),
      cellH = Math.min(h * 0.06, w * 0.065);
    const top = Math.max(112, h * 0.18);
    for (let j = 0; j < pattern.length; j++)
      for (let i = 0; i < 9; i++) {
        if (pattern[j][i] === '0') continue;
        const cx = w * 0.5 + (i - 4) * cellW,
          cy = top + j * cellH;
        const type = (j * 9 + i + nivel) % 12;
        objects.push({
          x: cx,
          y: cy,
          width: cellW - 3,
          height: cellH - 3,
          color: colors[(j + world) % 6],
          type: type < 3 ? type : -1,
          solid: world >= 2 && type === 8,
        });
      }
    need = objects.length;
    barSize = Math.min(w * 0.34, 140) * (difficult() ? 1 : 1.35);
    launch(x, h - 74, 1);
  }
  function blocks(dt) {
    const bar = barSize * (extra > 0 ? 1.55 : 1);
    x = clamp(px, bar / 2, w - bar / 2);
    rect(x - bar / 2, h - 53, bar, 18, hue, 8);
    for (const o of objects) {
      rect(o.x - o.width / 2, o.y - o.height / 2, o.width, o.height, o.color, 6);
      if (o.type >= 0) star(o.x, o.y, Math.min(8, o.height * 0.3), '#ffe88f');
      if (o.solid) rect(o.x - o.width * 0.4, o.y - 2, o.width * 0.8, 4, '#fff');
    }
    for (const b of balls) {
      b.x += b.dx * dt;
      b.y += b.dy * dt;
      if (b.x < 9 || b.x > w - 9) {
        b.dx *= -1;
        b.x = clamp(b.x, 9, w - 9);
      }
      if (b.y < 12) {
        b.dy = Math.abs(b.dy);
        b.y = 12;
      }
      if (b.dy > 0 && b.y >= h - 63 && b.y <= h - 37 && Math.abs(b.x - x) < bar / 2 + 9) {
        let angle = clamp((b.x - x) / (bar / 2), -1, 1) * 1.18;
        // A centered return aims at a remaining brick instead of bouncing in an empty column.
        if (Math.abs(angle) < 0.15 && objects.length) {
          const target = objects.reduce((a, o) => (Math.abs(o.x - b.x) < Math.abs(a.x - b.x) ? o : a));
          angle = Math.atan2(target.x - b.x, Math.max(1, b.y - target.y));
        }
        const speed = Math.hypot(b.dx, b.dy);
        b.y = h - 64;
        b.dx = Math.sin(angle) * speed;
        b.dy = -Math.cos(angle) * speed;
        son.bum();
      }
      if (b.y > h) {
        b.lost = true;
        continue;
      }
      const o = objects.find((item) => !item.used && deflect(b, item));
      if (o) {
        if (boost > 0) b.dy = -Math.abs(b.dy);
        if (o.solid && !boost) o.solid = false;
        else {
          o.used = true;
          stars++;
          spark(o.x, o.y, o.color);
          if (o.type >= 0) bursts.push({ x: o.x, y: o.y, type: o.type });
          son.estrella();
        }
      }
      circle(b.x, b.y, 9, boost ? '#ff6d42' : '#fff');
      circle(b.x - 2, b.y - 2, 5, '#f6d88a');
    }
    balls = balls.filter((b) => !b.lost);
    objects = objects.filter((o) => !o.used);
    for (const gift of bursts) {
      gift.y += dt * 135;
      circle(gift.x, gift.y, 19, '#fff');
      star(gift.x, gift.y, 13, colors[gift.type]);
      if (gift.y > h - 72 && Math.abs(gift.x - x) < bar / 2 + 19 && !gift.used) {
        gift.used = true;
        if (gift.type === 0) extra = 7;
        if (gift.type === 1) launch(x, h - 74, 2);
        if (gift.type === 2) boost = 5;
        son.turbo();
      }
    }
    bursts = bursts.filter((o) => !o.used && o.y < h);
    score = '★ ' + stars + '/' + need;
    progress = stars / need;
    if (!objects.length) finish(true, t('¡Completaste el dibujo!', 'Picture completed!'));
    else if (!balls.length) {
      lose(t('Bloques que faltan ', 'Blocks left ') + objects.length);
      if (J.modo === 'juega') launch(x, h - 74, 1);
    }
  }
  function platforms() {
    need = 14 + nivel;
    const distance = Math.min(98, h * 0.14);
    for (let i = 0; i < 9; i++) {
      const cx = i ? clamp(w / 2 + Math.sin(i * 1.2) * w * 0.26, 65, w - 65) : w / 2;
      objects.push({ x: cx, y: h - 65 - i * distance, kind: i % 5, base: cx, id: i });
    }
    y = h - 95;
    velocity = -Math.sqrt(distance * 1800);
  }
  function bouncing(dt) {
    const gap = Math.min(98, h * 0.14);
    const bar = Math.min(140, w * 0.34) * (difficult() ? 1 : 1.22);
    x = clamp(px, 22, w - 22);
    velocity += 740 * dt;
    let previous = y;
    y += velocity * dt;
    if (y < h * 0.42) {
      const scroll = h * 0.42 - y;
      y = h * 0.42;
      previous += scroll;
      for (const p of objects) p.y += scroll;
      travel += scroll;
    }
    for (const p of objects) {
      if (p.y > h + 40) {
        p.y -= gap * 9;
        p.id += 9;
        p.used = false;
        p.base = clamp(w * 0.5 + Math.sin(p.id * 1.38) * w * 0.29, bar / 2, w - bar / 2);
        p.x = p.base;
      }
      if (p.used) continue;
      if (world > 0 && p.kind === 3)
        p.x = clamp(p.base + Math.sin(elapsed * 1.6 + p.id) * w * 0.12, bar / 2, w - bar / 2);
      const spring = p.kind === 2;
      if (p.kind === 1 && world >= 2) cloud(p.x, p.y + 12, 35);
      else rect(p.x - bar / 2, p.y, bar, 16, spring ? '#fba75e' : '#198e77', 8);
      if (spring) star(p.x, p.y - 12, 16);
      if (p.id === need) {
        rect(p.x, p.y - 54, 5, 54, '#1b3a4b');
        rect(p.x + 5, p.y - 54, 39, 22, '#e25065');
      }
      if (Math.abs(x - p.x) < bar / 2 + 18 && velocity > 0 && y + 24 >= p.y && previous + 24 < p.y) {
        velocity = spring ? -585 : -Math.sqrt(gap * 2200);
        if (world >= 2 && p.kind === 1) p.used = true;
        stars++;
        son.salto();
        points = Math.max(points, p.id);
        if (points >= need) finish(true, t('¡Llegaste a la bandera!', 'You reached the flag!'));
      }
    }
    if (y > h - 26) {
      lose(t('Altura ', 'Height ') + points + '/' + need);
      if (J.modo === 'juega') {
        cloud(x, h - 12, 42);
        velocity = -520;
        y = h - 34;
      }
    }
    art('ball', x, y, 60);
    progress = points / need;
    score = '★ ' + stars + ' · ' + points + '/' + need;
  }
  function pop(o) {
    if (o.used) return;
    o.used = true;
    ++points;
    stars += o.color === requested ? 2 : 1;
    if (o.color === requested) requested = -1;
    if (combo > 0 && streak > 0) stars++;
    streak++;
    combo = 0.7;
    spark(o.x, o.y, colors[o.color], o.gift ? 28 : 10);
    if (o.gift)
      for (let i = 0; i < 5; i++)
        objects.push({
          x: clamp(o.x + random(-65, 65), 24, w - 24),
          y: o.y + random(-40, 40),
          radius: 22,
          color: i,
        });
    son.bum();
  }
  function balloons(dt) {
    combo = Math.max(0, combo - dt);
    if (!combo) streak = 0;
    if (spawn <= 0) {
      const gift = phase % 11 === 8;
      const radius = gift ? 54 : Math.max(24, 38 - world * 2);
      objects.push({
        x: random(radius, w - radius),
        y: h + radius,
        radius,
        color: phase % 6,
        gift,
        phase: phase++,
      });
      spawn = 0.8 - world * 0.06;
      if (phase % 8 === 0) requested = phase % 6;
    }
    for (const o of objects) {
      o.y -= dt * (95 + world * 16);
      if (world >= 1 && o.phase !== undefined)
        o.x = clamp(o.x + Math.sin(elapsed * 2 + o.phase) * dt * 30, o.radius, w - o.radius);
      if ([...pointers.values()].some((p) => Math.hypot(o.x - p.x, o.y - p.y) < o.radius + 10)) pop(o);
      if (o.used) continue;
      rect(o.x - 1, o.y, 2, o.radius * 1.8, '#59788b');
      circle(o.x, o.y, o.radius, o.gift ? '#ffc834' : colors[o.color]);
      circle(o.x - o.radius * 0.31, o.y - o.radius * 0.36, o.radius * 0.24, '#ffffffa0');
      if (o.gift) star(o.x, o.y, 15);
    }
    objects = objects.filter((o) => !o.used && o.y > -90);
    if (requested >= 0) circle(w * 0.5, 105, 20, colors[requested]);
    if (keys.size) circle(px, py, 12, '#ffffffbb');
    score = points + '/' + need + ' · ' + Math.max(0, Math.ceil(55 - elapsed)) + 's';
    progress = points / need;
    if (points >= need) finish(true, t('¡Explosión de colores!', 'A burst of color!'));
    else if (elapsed >= 55) finish(false, t('Globos que faltan ', 'Balloons left ') + (need - points));
  }

  function patrol(dt) {
    x = clamp(px, 44, w - 44);
    y = clamp(py, h * 0.36, h - 64);
    for (let i = 0; i < 48; i++) circle((i * 43) % w, (i * 113 + elapsed * 26) % h, 2, '#ffffffbb');
    if (spawn <= 0 && phase < need) {
      const boss = phase === need - 1;
      const center = phase % 3 === 0 ? w / 2 : random(44, w - 44);
      objects.push({ x: center, center, y: -33, boss, health: boss ? 6 + world : 1, id: phase++ });
      spawn = 1.65 - world * 0.14;
    }
    if (Math.floor(elapsed * 7) > Math.floor((elapsed - dt) * 7)) shots.push({ x, y: y - 35 });
    for (const shot of shots) {
      shot.y -= dt * 480;
      circle(shot.x, shot.y, 8, '#aafce9');
    }
    for (const o of objects) {
      const radius = o.boss ? 62 : 29;
      o.y += dt * (o.boss ? 42 : 98 + world * 13);
      if (o.boss) o.y = Math.min(h * 0.28, o.y);
      const wave = Math.sin(elapsed * (1.6 + world * 0.34) + o.id);
      o.x = clamp(o.center + wave * w * (o.boss ? 0.23 : 0.08 + world * 0.027), radius, w - radius);
      const shot = shots.find((s) => !s.used && Math.hypot(s.x - o.x, s.y - o.y) < radius + 10);
      if (shot || boost) {
        if (shot) shot.used = true;
        o.health -= boost ? 2 : 1;
        if (o.health <= 0) {
          o.used = true;
          points++;
          stars++;
          spark(o.x, o.y, '#ffdf72');
          son.estrella();
          if (!shield && stars >= 5) {
            shield = 1;
            stars = 0;
          }
          if (o.boss) {
            finish(true, t('¡El marciano se rindió!', 'The alien surrendered!'));
            return;
          }
          continue;
        }
      }
      if (Math.hypot(x - o.x, y - o.y) < radius + 33 && !invulnerable) {
        if (shield) {
          shield = 0;
          stars = 0;
        }
        lose(t('Marcianos que faltan ', 'Aliens left ') + (need - points));
        if (J.modo !== 'juega') return;
      }
      circle(o.x, o.y, radius, '#94dca6');
      for (const side of [-1, 1]) {
        circle(o.x + side * radius * 0.36, o.y - 5, radius * 0.28, '#fff');
        circle(o.x + side * radius * 0.36, o.y - 5, radius * 0.14, '#1b3a4b');
      }
      circle(o.x, o.y + radius * 0.45, 5, '#176550');
      if (o.boss)
        rect(o.x - radius, o.y - radius - 10, (2 * radius * o.health) / (6 + world), 6, '#ffd84d', 3);
    }
    objects = objects.filter((o) => o.y < h + 80 && !o.used);
    shots = shots.filter((o) => o.y > -10 && !o.used);
    for (const gift of bursts) {
      gift.y += dt * 180;
      star(gift.x, gift.y, 14);
      if (gift.y > y - 36 && Math.abs(gift.x - x) < 52 && !gift.used) {
        stars++;
        gift.used = true;
        son.estrella();
      }
    }
    bursts = bursts.filter((o) => !o.used && o.y < h);
    art('rocket', x, y, 84);
    if (shield || invulnerable) {
      ctx.strokeStyle = '#a4f7ff';
      ctx.lineWidth = 4;
      ctx.beginPath();
      ctx.arc(x, y, 48, 0, Math.PI * 2);
      ctx.stroke();
    }
    progress = points / need;
    score = '★ ' + stars + ' · ' + points + '/' + need;
  }
  const games = { flight, blocks, 'bouncing-ball': bouncing, 'color-balloons': balloons, stars: patrol };
  function actualiza(dt) {
    if (J.modo === 'resultado') {
      const final = J.resultado;
      final.left -= dt;
      if (final.left <= 0) result(final.won, final.reason);
      return;
    }
    if (J.modo !== 'juega') return;
    if (freeze > 0) {
      freeze -= dt;
      return;
    }
    if (session.mudo && !tune.paused) tune.pause();
    if (!session.mudo && game === 'flight' && tune.paused && settings.volume) tune.play().catch(() => {});
    elapsed += dt;
    spawn -= dt;
    if (elapsed > 12 && !asked) challenge();
    if (timer > 0) {
      timer -= dt;
      if (escucha()) grant(true);
      else if (timer <= 0) grant(false);
    }
    invulnerable = Math.max(0, invulnerable - dt);
    boost = Math.max(0, boost - dt);
    extra = Math.max(0, extra - dt);
    messageTime = Math.max(0, messageTime - dt);
    rect(0, 0, w, h, game === 'stars' ? '#1f2a4d' : M[ORDEN[world]].c[1]);
    games[game](dt);
    if (J.modo !== 'juega') return;
    for (const p of particles) {
      p.y += p.dy * dt;
      p.x += p.dx * dt;
      p.dy += dt * 220;
      p.life -= dt;
      circle(p.x, p.y, 4, p.color);
    }
    particles = particles.filter((p) => p.life > 0);
    if (elapsed > 72) {
      if (game === 'blocks') finish(false, t('Bloques que faltan ', 'Blocks left ') + objects.length);
      if (game === 'bouncing-ball') finish(false, t('Altura ', 'Height ') + points + '/' + need);
      if (game === 'stars') finish(false, t('Marcianos que faltan ', 'Aliens left ') + (need - points));
    }
  }
  function key(k, e) {
    if (J.modo !== 'juega' || !['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Enter', ' '].includes(k))
      return;
    e.preventDefault();
    keys.add(k);
    const dx = k === 'ArrowLeft' ? -1 : k === 'ArrowRight' ? 1 : 0;
    const dy = k === 'ArrowUp' ? -1 : k === 'ArrowDown' ? 1 : 0;
    px = clamp(px + dx * w * 0.07, 0, w);
    py = clamp(py + dy * h * 0.07, 0, h);
    if (game === 'flight') {
      goalX = clamp(goalX + dx * w * 0.06, w * 0.14, w * 0.55);
      if (k === 'ArrowUp' || k === 'Enter' || k === ' ') held = true;
    }
    if (game === 'color-balloons')
      for (const o of objects) if (Math.hypot(px - o.x, py - o.y) < o.radius + 15) pop(o);
  }
  addEventListener('keyup', (e) => {
    keys.delete(e.key);
    if (['ArrowUp', 'Enter', ' '].includes(e.key)) held = false;
  });
  function pointer(e) {
    if (J.modo !== 'juega') return;
    e.preventDefault();
    px = e.clientX;
    py = e.clientY;
    if (e.type === 'pointerdown') {
      audio();
      cv.setPointerCapture(e.pointerId);
      if (game === 'color-balloons')
        for (const o of objects) if (Math.hypot(px - o.x, py - o.y) < o.radius + 10) pop(o);
    }
    if (e.type === 'pointerup' || e.type === 'pointercancel') pointers.delete(e.pointerId);
    else if (e.type === 'pointerdown' || pointers.has(e.pointerId))
      pointers.set(e.pointerId, { x: px, y: py });
    held = pointers.size > 0;
    if (game === 'flight' && held) goalX = clamp(px, w * 0.14, w * 0.55);
  }
  for (const event of ['pointerdown', 'pointermove', 'pointerup', 'pointercancel'])
    cv.addEventListener(event, pointer);
  addEventListener('pagehide', () => tune.pause());
  return {
    T,
    AJ,
    J,
    actualiza,
    pintaHud: drawStatus,
    arranca,
    key,
    // A missing illustration can still use the colored circle in art().
    assets: Promise.all(Object.values(images).map(img => img.decode?.().catch(() => {}))),
    portrait: MOCHI,
    get nivel() {
      return nivel;
    },
    stop() {
      tune.pause();
    },
  };
};
