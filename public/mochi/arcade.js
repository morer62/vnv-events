(() => {
  'use strict';
  // Single-screen play: no identifiers, browser storage, network or score submission.
  const games = {
    flight: ['Vuelo de nube', 'Cloud flight'],
    cars: ['Carritos', 'Little cars'],
    stars: ['Patrulla estelar', 'Star patrol'],
  };
  const W = 640, H = 400, lanes = [175, 320, 465];
  const clamp = (n, low, high) => Math.max(low, Math.min(high, n));
  const pick = n => Math.floor(Math.random() * n);
  const rainbow = ['#f89182', '#ffcc61', '#65d5b4', '#86c7f4', '#bc9bef'];
  const canvas = () => {
    const view = document.createElement('canvas');
    view.width = W;
    view.height = H;
    return view;
  };

  function scene(view, game) {
    const ctx = view.getContext('2d');
    const fill = color => { ctx.fillStyle = color; ctx.fill(); };
    function box(x, y, w, h, r, color) {
      ctx.beginPath();
      ctx.roundRect(x, y, w, h, r);
      fill(color);
    }
    function oval(x, y, w, h, color) {
      ctx.beginPath();
      ctx.ellipse(x, y, w, h, 0, 0, Math.PI * 2);
      fill(color);
    }
    function star(x, y, size, color) {
      ctx.beginPath();
      for (let i = 0; i < 10; i++) {
        const angle = i * Math.PI / 5 - Math.PI / 2;
        const length = size * (i % 2 ? .52 : 1);
        ctx.lineTo(x + Math.cos(angle) * length, y + Math.sin(angle) * length);
      }
      ctx.closePath();
      fill(color);
    }
    function face(x, y) {
      oval(x - 9, y, 3, 4, '#213653');
      oval(x + 9, y, 3, 4, '#213653');
      oval(x - 16, y + 6, 4, 2, '#ff9797');
      oval(x + 16, y + 6, 4, 2, '#ff9797');
      ctx.beginPath();
      ctx.arc(x, y + 4, 5, 0, Math.PI);
      ctx.strokeStyle = '#213653';
      ctx.lineWidth = 2;
      ctx.stroke();
    }
    function cloud(x, y, size) {
      const white = '#fffdf7';
      oval(x, y, size, size * .32, white);
      oval(x + size * .23, y - size * .21, size * .45, size * .47, white);
      oval(x - size * .4, y - size * .12, size * .36, size * .34, white);
    }
    function bird(x, y, flap) {
      oval(x - 29, y - 8, 15, 8, '#ffac50');
      oval(x, y, 30, 24, '#ffe281');
      oval(x - 9, y + 8, 20, 13, '#fffcdb');
      oval(x - 14, y + flap, 16, 10, '#ffa94c');
      oval(x + 27, y - 2, 9, 5, '#ff9943');
      face(x + 5, y - 7);
    }
    function car(x, y, color) {
      box(x - 29, y - 35, 58, 76, 15, '#283a53');
      box(x - 25, y - 44, 50, 88, 16, color);
      box(x - 19, y - 22, 38, 20, 8, '#dffaff');
      face(x, y - 14);
      box(x - 18, y + 18, 36, 12, 6, '#dffaff');
      for (const side of [-1, 1]) {
        oval(x + side * 14, y - 35, 6, 4, '#fffad7');
        box(x + side * 14 - 4, y + 34, 8, 5, 2, '#ffec9f');
      }
    }
    function ship(x, y, pilot, color) {
      if (pilot) {
        oval(x, y + 30, 9, 18, '#ffbf62');
        oval(x, y + 29, 5, 9, '#fff6a5');
        oval(x, y + 13, 32, 13, '#fa838e');
        oval(x, y - 6, 24, 34, '#f3faff');
        oval(x, y - 8, 17, 16, '#7de1e6');
        star(x, y - 8, 9, '#fff');
      } else {
        oval(x, y - 7, 24, 20, '#c3f3f4');
        oval(x, y + 6, 36, 12, color);
        face(x, y - 8);
        for (const side of [-1, 0, 1]) oval(x + side * 18, y + 8, 4, 4, '#fff7b6');
      }
    }
    const sky = ctx.createLinearGradient(0, 0, 0, H);
    const colors = game === 'flight' ? ['#77cff9', '#e0fff3']
      : game === 'cars' ? ['#bddf90', '#e2f2a8'] : ['#192a5a', '#594a94'];
    sky.addColorStop(0, colors[0]);
    sky.addColorStop(1, colors[1]);
    return state => {
      ctx.fillStyle = sky;
      ctx.fillRect(0, 0, W, H);
      if (game === 'flight') {
        oval(503, 87, 43, 43, '#fff9b1');
        cloud(140 - state.travel % 820 * .14, 87, 65);
        cloud(510 - state.travel % 820 * .25, 314, 85);
        for (const gate of state.things) {
          const gap = gate.gap;
          for (const edge of [gate.y - gap, gate.y + gap]) {
            const upper = edge < gate.y;
            box(gate.x - 26, upper ? -24 : edge, 52, upper ? edge + 24 : H, 20, '#48be94');
            oval(gate.x, edge + (upper ? -12 : 12), 34, 15, '#5cce99');
            oval(gate.x - 14, edge + (upper ? -9 : 9), 8, 5, '#9fe3a7');
          }
          star(gate.x, gate.y, 17, '#f8ac3d');
        }
        bird(135, state.y, Math.sin(state.travel / 12) * 6);
      } else if (game === 'cars') {
        box(96, -5, 448, H + 10, 0, '#f1d69d');
        box(104, -5, 432, H + 10, 0, '#576b83');
        for (let i = -1; i <= 5; i++) {
          const y = i * 88 + state.travel % 88;
          for (const x of [248, 392]) box(x - 3, y, 6, 43, 3, '#f8ecd8');
          for (const x of [48, 592]) {
            oval(x, y, 30, 32, '#54b798');
            oval(x - 8, y - 9, 17, 19, '#7fd1a5');
            oval(x + 8, y + 5, 6, 5, '#ffed9d');
          }
        }
        for (const vehicle of state.things) car(vehicle.x, vehicle.y, vehicle.color);
        car(state.x, 330, '#ff8d7c');
      } else {
        for (let i = 0; i < 48; i++) {
          const x = (i * 137 + 12) % W;
          const y = (i * 59 + state.travel * .3) % H;
          oval(x, y, 1 + i % 3, 1 + i % 3, '#e9dcff');
        }
        oval(534, 96, 39, 39, '#e1abf4');
        oval(534, 103, 72, 8, '#aa85d8');
        for (const saucer of state.things) ship(saucer.x, saucer.y, false, saucer.color);
        for (const spark of state.shots) star(spark.x, spark.y, 12, '#ffe279');
        ship(state.x, 337, true);
      }
      for (const sparkle of state.sparks) star(sparkle.x, sparkle.y, 22 * sparkle.life, '#fff4a1');
    };
  }

  function model(game) {
    const state = { game, x: 320, y: 200, lane: 1, velocity: 0, time: 0, travel: 0,
      score: 0, cooldown: 0, things: [], shots: [], sparks: [] };
    const add = (x, y, gap = 96) => state.things.push({ x, y, gap, color: rainbow[pick(5)] });
    if (game === 'flight') {
      add(380, 200);
      add(650, 156);
    } else {
      add(lanes[game === 'stars' ? 1 : 0], 98);
      add(lanes[2], 192);
    }
    return state;
  }

  function move(state, direction) {
    if (state.game === 'flight') state.velocity = -218;
    else if (direction === 'fire') {
      if (state.cooldown > 0) return;
      state.shots.push({ x: state.x, y: 292 });
      state.cooldown = .28;
    } else {
      state.lane = clamp(state.lane + (direction === 'left' ? -1 : 1), 0, 2);
      state.x = lanes[state.lane];
    }
  }

  function tick(s, seconds) {
    s.time += seconds;
    const difficulty = Math.min(1, s.time / 100);
    const speed = (s.game === 'stars' ? 55 : 112) + 62 * difficulty;
    const distance = speed * seconds;
    s.travel += distance;
    s.cooldown -= seconds;
    const reward = (x, y) => {
      s.score++;
      s.sparks.push({ x, y, life: 1 });
    };
    s.sparks = s.sparks.filter(star => (star.life -= seconds * 1.8) > 0);
    if (s.game === 'flight') {
      s.velocity = Math.min(180, s.velocity + 395 * seconds);
      s.y = clamp(s.y + s.velocity * seconds, 30, H - 30);
      for (const gate of s.things) {
        gate.x -= distance;
        if (!gate.scored && gate.x <= 135) {
          gate.scored = true;
          if (Math.abs(gate.y - s.y) < gate.gap - 20) reward(135, s.y);
        }
      }
      s.things = s.things.filter(gate => gate.x > -38);
      if (s.things.at(-1)?.x < W - 245 + 40 * difficulty) {
        s.things.push({ x: W + 35, y: 142 + pick(117), gap: 96 - 22 * difficulty });
      }
    } else {
      for (const target of s.things) {
        target.y += distance;
        if (s.game === 'cars' && !target.scored && target.y >= 330) {
          target.scored = true;
          if (Math.abs(target.x - s.x) > 55) reward(s.x, 275);
        }
      }
      for (const spark of s.shots) {
        spark.y -= 330 * seconds;
        const hit = s.things.find(target => !target.hit && Math.abs(target.x - spark.x) < 35
          && Math.abs(target.y - spark.y) < 28);
        if (hit) {
          reward(hit.x, hit.y);
          hit.hit = true;
          spark.hit = true;
        }
      }
      s.shots = s.shots.filter(spark => !spark.hit && spark.y > -12);
      s.things = s.things.filter(target => !target.hit && target.y < H + 46);
      if (!s.things.length || Math.min(...s.things.map(target => target.y)) > 140 - 35 * difficulty) {
        s.things.push({ x: lanes[pick(3)], y: -44, color: rainbow[pick(5)] });
      }
    }
  }

  function cover(game) {
    const view = canvas();
    view.className = 'art';
    view.setAttribute('aria-hidden', 'true');
    scene(view, game)(model(game));
    return view;
  }

  function play(game, { node, button, t, title, settings, stop, progress }) {
    const panel = node('section', 'arcade');
    const state = model(game);
    const view = canvas();
    const paint = scene(view, game);
    const score = node('span', 'arcade-score', t('Puntos: 0', 'Score: 0'));
    const label = t(...games[game]);
    const header = node('div', 'arcade-header');
    const controls = node('div', 'arcade-controls');
    const help = node('p', 'subtle arcade-help', game === 'flight'
      ? t('Toca para volar entre las nubes.', 'Tap to fly through the gaps.')
      : game === 'cars' ? t('Cambia de carril para pasar.', 'Change lanes to pass.')
        : t('Alinea tu nave y lanza estrellas.', 'Line up and shoot stars.'));
    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const pace = reduced ? .6 : clamp(Number(settings?.motion ?? 80) / 80, .55, 1);
    let paused = false, last = 0, frame = 0;
    const pause = button(t('Pausa', 'Pause'), () => setPaused(!paused));
    function setPaused(value) {
      paused = value;
      pause.textContent = paused ? t('Seguir', 'Resume') : t('Pausa', 'Pause');
      pause.setAttribute('aria-pressed', String(paused));
      controls.querySelectorAll('button').forEach(item => { item.disabled = paused; });
      view.classList.toggle('paused', paused);
      cancelAnimationFrame(frame);
      last = 0;
      if (!paused) frame = requestAnimationFrame(loop);
    }
    function loop(now) {
      if (paused) return;
      if (last) {
        const before = state.score;
        tick(state, Math.min(.045, (now - last) / 1000) * pace);
        if (state.score !== before) {
          score.textContent = t('Puntos: ', 'Score: ') + state.score;
          progress?.(Math.min(100,state.score*20));
        }
      }
      last = now;
      paint(state);
      frame = requestAnimationFrame(loop);
    }
    const input = key => {
      if (!paused) {
        move(state, key);
        paint(state);
      }
    };
    const bindings = game === 'flight' ? [['fly', t('Volar', 'Fly'), '↑']]
      : [['left', t('Izquierda', 'Left'), '←'], ...game === 'stars' ? [['fire', t('Estrella', 'Star'), '✦']] : [],
        ['right', t('Derecha', 'Right'), '→']];
    for (const [key, text, symbol] of bindings) {
      const item = button(symbol + ' ' + text, () => input(key), key === 'fire' || key === 'fly' ? 'primary' : 'secondary');
      item.setAttribute('aria-label', text);
      controls.append(item);
    }
    view.setAttribute('role', 'img');
    view.setAttribute('aria-label', label + '. ' + help.textContent);
    view.addEventListener('pointerdown', event => {
      if (event.button !== 0) return;
      event.preventDefault();
      const rect = view.getBoundingClientRect();
      const pos = (event.clientX - rect.left) / rect.width;
      if (game === 'flight') input('fly');
      else if (game === 'stars' && pos >= .33 && pos <= .67) input('fire');
      else input(pos < .5 ? 'left' : 'right');
    });
    const keydown = event => {
      if (event.altKey || event.ctrlKey || event.metaKey) return;
      const key = event.key;
      const action = key === 'p' || key === 'P' || key === 'Escape' ? 'pause'
        : game === 'flight' && ['ArrowUp', ' '].includes(key) ? 'fly'
          : game !== 'flight' && key === 'ArrowLeft' ? 'left'
            : game !== 'flight' && key === 'ArrowRight' ? 'right'
              : game === 'stars' && ['ArrowUp', ' '].includes(key) ? 'fire' : null;
      if (!action || (key === ' ' && event.target.closest('button'))) return;
      event.preventDefault();
      if (action === 'pause') {
        if (!event.repeat) setPaused(!paused);
      } else input(action);
    };
    const hide = () => { if (document.hidden) setPaused(true); };
    document.addEventListener('visibilitychange', hide);
    panel.addEventListener('keydown', keydown);
    header.append(title(label), score, pause);
    panel.append(header, view, controls, help);
    paint(state);
    setPaused(false);
    stop(() => {
      paused = true;
      cancelAnimationFrame(frame);
      document.removeEventListener('visibilitychange', hide);
      panel.removeEventListener('keydown', keydown);
    });
    return panel;
  }
  if (typeof window === 'undefined') module.exports = { games, model, move, tick };
  else window.MochiArcade = { games, cover, play };
})();
