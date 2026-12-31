'use strict';
// Ships are positioned in formation slots. Attacks and shots use the same
// logical pixels as the touch controls, including on high density screens.
window.MochiStarPatrol = ({ctx, t, rect, circle, star, art, spark, say, son, friends, calma, sp, S, hit, finish}) => {
  const systems = [
    ['Órbita lunar', 'Moon orbit', '#15183f', '#553b8f', '#68e6ff'],
    ['Nebulosa', 'Nebula', '#241239', '#85366c', '#ffb078'],
    ['Anillos de hielo', 'Ice rings', '#0b2445', '#116484', '#a8faff'],
    ['Sol de oro', 'Golden sun', '#2d183b', '#a14439', '#ffdc75'],
    ['Galaxia verde', 'Green galaxy', '#0e263a', '#236069', '#a0f2b4'],
  ];
  const worlds = systems.map(([es, en, night, sky, light], index) => {
    const name = 'planet' + index;
    sp(name, 180, 180, g => {
      const paint = g.createRadialGradient(66, 55, 2, 90, 90, 62);
      paint.addColorStop(0, '#fff9e2');
      paint.addColorStop(.33, light);
      paint.addColorStop(1, sky);
      g.fillStyle = paint;
      g.beginPath();
      g.arc(90, 90, 58, 0, Math.PI * 2);
      g.fill();
      g.strokeStyle = light;
      g.lineWidth = 7;
      g.beginPath();
      g.ellipse(90, 90, 85, 22, -.35, 0, Math.PI);
      g.stroke();
    });
    return {name: t(es, en), c: [night, sky], a: sky, b: night, color: sky, p: [name, 'estrella']};
  });
  const formations = [
    [[-1,0], [0,0], [1,0]],
    [[-1,0], [-.5,1], [0,2], [.5,1], [1,0]],
    [[-1,1], [-.5,0], [.5,0], [1,1]],
    [[-1,1], [0,0], [1,1], [0,2]],
    [[-1,0], [0,1], [1,2], [-1,2], [1,0]],
  ];
  const colors = ['#7eecc5', '#e7adff', '#ffb657'];
  const clamp = (x, min, max) => Math.max(min, Math.min(max, x));
  const state = {targets: [], hazards: [], shots: [], prizes: []};
  let level, system, planet, waves, wave, speed, easy, challenge, shield, points, spread;
  let width, height, radius, top, span, sky, elapsed, waveTime, nextShot, nextAttack, attack, interlude;
  let boss, aim, pattern;

  function resize(w, h) {
    if (width && height) {
      for (const obj of [...state.shots, ...state.hazards, ...state.prizes]) {
        obj.x *= w / width;
        obj.y *= h / height;
      }
      if (aim) {
        aim.x *= w / width;
        aim.y *= h / height;
      }
    }
    width = w;
    height = h;
    top = w <= 700 ? 128 : 80;
    radius = clamp(Math.min(w / 16, (h - top) / 13), 14, 31);
    span = Math.min(w * .35, 340);
    sky = ctx.createLinearGradient(0, 0, w * .4, h);
    sky.addColorStop(0, system[2]);
    sky.addColorStop(.5, system[3]);
    sky.addColorStop(1, '#0c1632');
  }

  function start(n, difficulty, relaxed, modifiers, w, h) {
    level = n;
    const index = Math.floor((n - 1) / 5) % systems.length;
    system = systems[index];
    planet = S[worlds[index].p[0]];
    const stage = (n - 1) % 5;
    waves = [3, 4, 4, 5, 6][stage];
    speed = 1 + difficulty * .46;
    easy = relaxed;
    challenge = modifiers;
    shield = modifiers.shield || easy ? 2 : 1;
    points = wave = elapsed = nextShot = spread = 0;
    state.prizes = [];
    boss = null;
    resize(w, h);
    nextWave();
  }

  function nextWave() {
    waveTime = attack = 0;
    nextAttack = easy ? 4.2 : level < 3 ? 3.2 : 2.65;
    interlude = 0;
    state.shots = [];
    state.hazards = [];
    aim = null;
    if (wave === waves) {
      // The two wing crystals protect the core. Each must be hit separately.
      const wing = easy ? 6 : 10 + Math.floor(speed * 4);
      const core = easy ? 12 : 17 + Math.floor(speed * 6);
      boss = {parts: [wing, wing, core], total: 2 * wing + core, x: width / 2, y: 0, guard: 0};
      state.targets = [];
      say(t('¡Apunta a las estrellas!', 'Aim for the stars!'));
      son.pasa();
      return;
    }
    pattern = challenge.line && wave === 0 ? 0 : (wave + level - 1) % formations.length;
    const slots = formations[pattern];
    state.targets = slots.map(([lane, row], i) => {
      const kind = level > 1 && i === 0 ? 1 : level > 2 && i === slots.length - 1 ? 2 : 0;
      const armor = kind === 1 ? 2 : 0;
      const health = 1 + armor + (level > 3 && !easy ? 2 : 0);
      return {lane, row, kind, health, x: width / 2, y: -100, entry: i * .15};
    });
    if (wave) son.pasa();
  }

  function positionFleet() {
    const cycle = waveTime * speed;
    const gap = Math.min(radius * 2.4, (height - top) * .115);
    for (const ship of state.targets) {
      const enter = clamp((waveTime - ship.entry) / 1.1, 0, 1);
      const sway = Math.sin(cycle * 1.45 + ship.row * .6);
      const squeeze = pattern === 2 ? .8 + .19 * Math.sin(cycle) : .94;
      const lane = ship.lane * squeeze + sway * .16;
      const offset = pattern === 4 ? .15 * Math.sin(cycle * 2 + ship.lane) : 0;
      ship.x = width / 2 + span * (lane + offset);
      const pulse = pattern === 3 ? .36 : .19;
      ship.y = top + radius + gap * (ship.row + .4 + pulse * Math.sin(cycle * 2 + ship.lane));
      const dive = Math.max(0, Math.sin(cycle * 1.1 + ship.lane)) ** 4;
      if (ship.kind === 2) ship.y += gap * dive;
      ship.y -= (ship.y + radius * 2) * (1 - enter) ** 2;
    }
  }

  function positionBoss() {
    const size = Math.min(width * .23, (height - top) * .29, 140);
    const swing = Math.sin(waveTime * speed * .83);
    boss.x = width / 2 + swing * Math.min(width * .13, 135);
    boss.y = top + size * .55 - (top + size * 1.5) * Math.max(0, 1 - waveTime / 1.65) ** 2;
    boss.size = size;
    const [left, right] = boss.parts;
    const offsets = left || right ? [-.86,.86] : [0];
    state.targets = offsets.map((offset, i) => {
      const part = offset ? i : 2;
      return {x: boss.x + size * offset, y: boss.y + (offset ? 0 : size * .15), part, health: boss.parts[part]};
    }).filter(p => p.health);
  }

  function fire(x, y, dt, boosted) {
    nextShot -= dt;
    if (nextShot > 0) return;
    nextShot = .19;
    for (const angle of boosted || spread > 0 ? [-.23, 0, .23] : [0]) {
      state.shots.push({x, y: y - 30, dx: angle * 540});
    }
  }

  function shootTargets(dt) {
    const shotSpeed = Math.max(540, height * .95);
    for (const shot of state.shots) {
      shot.x += shot.dx * dt;
      shot.y -= shotSpeed * dt;
      const enemy = state.targets.find(o => o.health > 0 && o.y > top &&
        Math.hypot(shot.x - o.x, shot.y - o.y) < (boss ? boss.size * .29 : radius) + 7);
      if (!enemy) continue;
      shot.used = true;
      if (boss && boss.guard > 0) continue;
      enemy.health--;
      if (boss) {
        boss.parts[enemy.part] = enemy.health;
        if (enemy.part === 2 && enemy.health && enemy.health % 8 === 0) boss.guard = .95;
      }
      if (enemy.health) continue;
      points++;
      spark(enemy.x, enemy.y, '#ffdf72');
      son.estrella();
      if (!boss && wave + 1 < waves && state.targets.every(o => !o.health)) {
        state.prizes.push({x: enemy.x, y: enemy.y, shield: wave % 2 === 1});
      }
    }
    state.shots = state.shots.filter(s => !s.used && s.y > top - 16 && s.x > 0 && s.x < width);
    state.targets = state.targets.filter(o => o.health > 0);
  }

  function attackShip(x, y) {
    if (!state.targets.length || waveTime < nextAttack - .7) return;
    if (aim && !aim.attacker.health) {
      aim = null;
      nextAttack = waveTime + 1.1;
      return;
    }
    if (!aim) {
      const attacker = state.targets[attack % state.targets.length];
      aim = {x, y, attacker};
      son.cuenta(330);
    }
    if (waveTime < nextAttack) return;
    const meteor = challenge.rain && !boss && attack % 2 === 0;
    const fan = (boss && !boss.parts[0] && !boss.parts[1]) || challenge.fan || aim.attacker.kind === 2;
    const rate = easy ? .45 : .57 * speed;
    const velocity = Math.max(135, height * rate);
    const startX = meteor ? aim.x : aim.attacker.x;
    const startY = meteor ? top : aim.attacker.y;
    const angle = Math.atan2(aim.x - startX, Math.max(45, aim.y - startY));
    for (const offset of fan && !easy ? [-.32, 0, .32] : [0]) {
      state.hazards.push({
        x: startX, y: startY, meteor,
        dx: velocity * Math.sin(angle + offset), dy: velocity * Math.cos(angle + offset)
      });
    }
    attack++;
    nextAttack = waveTime + (easy ? 3.5 : (boss ? 2.25 : 2.3) / speed);
    aim = null;
  }

  function collect(x, y, dt, protectedShip) {
    for (const prize of state.prizes) {
      prize.y += dt * Math.max(130, height * .38);
      if (Math.hypot(prize.x - x, prize.y - y) < 51) {
        prize.used = true;
        if (prize.shield) shield = Math.min(2, shield + 1);
        else spread = 5;
        son.turbo();
        say(prize.shield ? t('¡Escudo!', 'Shield!') : t('¡Triple!', 'Triple!'));
      }
    }
    state.prizes = state.prizes.filter(p => !p.used && p.y < height + 20);
    for (const hazard of state.hazards) {
      hazard.x += hazard.dx * dt;
      hazard.y += hazard.dy * dt;
      if (protectedShip || Math.hypot(hazard.x - x, hazard.y - y) > (hazard.meteor ? 40 : 31)) continue;
      hazard.used = true;
      protectedShip = true;
      if (shield) {
        shield--;
        son.golpe();
        spark(x, y, '#7aeaff');
      } else hit(t('Esquiva los disparos', 'Dodge the shots'));
    }
    state.hazards = state.hazards.filter(o => !o.used && o.y < height + 25 && o.x > -20 && o.x < width + 20);
  }

  function background() {
    rect(0, 0, width, height, sky);
    const size = Math.min(width * .54, height * .4);
    ctx.save();
    ctx.globalAlpha = .25;
    ctx.drawImage(planet, width - size * .66, height * .52, size, size);
    ctx.restore();
    for (let i = 0; i < 86; i++) {
      const y = (i * 137 + (calma ? 0 : elapsed * (12 + i % 3 * 20))) % height;
      const x = (i * 79 + i * i * 3) % width;
      if (i % 11 === 0) star(x, y, 3.6, '#fffad3');
      else circle(x, y, i % 3 === 0 ? 1.7 : .9, '#ffffffad');
    }
  }

  function alien(x, y, r, kind) {
    const trim = colors[kind];
    ctx.save();
    ctx.translate(x, y);
    ctx.scale(r, r);
    circle(0, -.12, .85, '#191e46');
    circle(0, -.25, .76, trim);
    circle(-.3, -.64, .12, '#ffffffb0');
    for (const side of [-1, 1]) {
      circle(side * .31, -.23, .21, '#fff');
      circle(side * .31, -.19, .12, '#1b3a4b');
      circle(side * .27, -.23, .04, '#fff');
      rect(side * .92 - .16, .1, .32, .55, trim, .14);
    }
    rect(-1, .22, 2, .53, '#20244e', .24);
    rect(-.91, .27, 1.82, .3, '#8299d4', .15);
    for (const light of [-.6, 0, .6]) circle(light, .43, .095, '#fff7ad');
    if (kind === 2) {
      rect(-.22, .64, .44, .31, '#ffe898', .13);
      circle(0, .96, .14, '#ff8666');
    }
    ctx.restore();
  }

  function drawBoss() {
    const {x, y, size, parts, total} = boss;
    const armor = parts[0] || parts[1] || boss.guard > 0;
    const color = system[4];
    ctx.save();
    ctx.translate(x, y);
    ctx.scale(size, size);
    for (const side of [-1, 1]) {
      rect(side * .74 - .46, -.29, .92, .58, '#363a73', .24);
      rect(side * .74 - .42, -.22, .84, .22, '#7388bf', .12);
      rect(side * .63 - .13, .17, .26, .39, '#f39955', .1);
    }
    ctx.restore();
    alien(x, y - size * .2, size * .6, 1);
    circle(x, y + size * .15, size * .37, '#182050');
    circle(x, y + size * .15, size * .28, armor ? '#637099' : '#ffca58');
    if (armor) {
      rect(x - size * .12, y + size * .12, size * .24, size * .17, '#e0eaff', 4);
      ctx.lineWidth = 3;
      ctx.strokeStyle = '#e0eaff';
      ctx.beginPath();
      ctx.arc(x, y + size * .12, size * .067, Math.PI, 2 * Math.PI);
      ctx.stroke();
    }
    for (const point of state.targets) {
      if (point.part === 2 && boss.guard > 0) continue;
      const cy = point.y;
      circle(point.x, cy, size * .28, '#102340');
      circle(point.x, cy, size * .22, point.part === 2 ? '#ffca58' : color);
      star(point.x, cy, size * .15, '#fff');
      ctx.strokeStyle = '#fff';
      ctx.lineWidth = 2;
      ctx.beginPath();
      ctx.arc(point.x, cy, size * (.27 + .035 * Math.sin(waveTime * 5)), 0, Math.PI * 2);
      ctx.stroke();
    }
    const remaining = parts[0] + parts[1] + parts[2];
    rect(x - size, y + size * .69, size * 2, 10, '#191b42', 5);
    rect(x - size, y + size * .69, size * 2 * remaining / total, 10, '#ffda77', 5);
  }

  function draw(x, y, protectedShip) {
    background();
    for (const ship of state.targets) {
      if (boss) break;
      alien(ship.x, ship.y, radius, ship.kind);
      if (ship.kind === 1 && ship.health > 1) {
        ctx.strokeStyle = '#eabaff';
        ctx.lineWidth = 3;
        ctx.beginPath();
        ctx.arc(ship.x, ship.y, radius + 3, 0, Math.PI * 2);
        ctx.stroke();
      }
    }
    if (boss) drawBoss();
    if (aim && aim.attacker.health) {
      ctx.save();
      ctx.strokeStyle = '#ff927a';
      ctx.lineWidth = 2;
      ctx.setLineDash([5, 8]);
      ctx.beginPath();
      ctx.moveTo(aim.attacker.x, aim.attacker.y);
      ctx.lineTo(aim.x, aim.y);
      ctx.stroke();
      ctx.restore();
      circle(aim.attacker.x, aim.attacker.y + radius, 7, '#ff754f');
      circle(aim.x, aim.y, 5, '#ffb883');
    }
    for (const shot of state.shots) {
      rect(shot.x - 4, shot.y - 12, 8, 23, '#5af6e4', 4);
      rect(shot.x - 2, shot.y - 10, 4, 14, '#fff', 2);
    }
    for (const hazard of state.hazards) {
      const r = hazard.meteor ? 16 : 10;
      circle(hazard.x, hazard.y - r, r, '#ff764793');
      circle(hazard.x, hazard.y, r, '#ff785a');
      circle(hazard.x, hazard.y, r * .62, '#fff2a4');
    }
    for (const prize of state.prizes) {
      circle(prize.x, prize.y, 21, '#152a49');
      if (prize.shield) {
        circle(prize.x, prize.y, 17, '#64e6ff');
        circle(prize.x, prize.y, 12, '#1e5271');
        star(prize.x, prize.y, 9, '#fff');
      } else star(prize.x, prize.y, 18, '#ffda65');
    }
    const size = Math.min(86, height * .23);
    if (shield || protectedShip) {
      ctx.strokeStyle = protectedShip ? '#fff' : '#a4f7ff';
      ctx.lineWidth = 3;
      ctx.beginPath();
      ctx.arc(x, y, size * .56, 0, Math.PI * 2);
      ctx.stroke();
      if (shield > 1) {
        ctx.beginPath();
        ctx.arc(x, y, size * .63, 0, Math.PI * 2);
        ctx.stroke();
      }
    }
    art('rocket', x, y, size);
    if (friends) ctx.drawImage(friends.sprite(), x - size * .22, y - size * .25, size * .44, size * .44);
  }

  function play(dt, x, y, boosted, protectedShip) {
    elapsed += dt;
    waveTime += dt;
    spread = Math.max(0, spread - dt);
    if (interlude > 0) {
      interlude -= dt;
      if (interlude <= 0) nextWave();
    }
    if (boss) {
      boss.guard = Math.max(0, boss.guard - dt);
      positionBoss();
    } else positionFleet();
    fire(x, y, dt, boosted);
    shootTargets(dt);
    // Breaking the last wing opens the core. Only an empty core ends the fight.
    if (boss && !state.targets.length && boss.parts[2] > 0) {
      boss.guard = 1.1;
      positionBoss();
      say(t('¡Al centro!', 'Aim for the core!'));
    }
    attackShip(x, y);
    collect(x, y, dt, protectedShip);
    draw(x, y, protectedShip);
    if (!state.targets.length && interlude <= 0) {
      if (boss) {
        finish(true, t('¡Venciste al jefe!', 'Boss defeated!'));
      } else if (++wave === waves && level % 5 !== 0) {
        finish(true, t('¡Patrulla completa!', 'Patrol complete!'));
      } else {
        interlude = 1.55;
        aim = null;
        state.hazards = [];
      }
    }
    const fraction = boss ? 1 - boss.parts.reduce((sum, hp) => sum + hp, 0) / boss.total : 0;
    const progress = (wave + fraction) / (waves + Number(level % 5 === 0));
    const counter = boss ? t('Jefe', 'Boss') : Math.min(wave + 1, waves) + '/' + waves;
    return {score: '★ ' + points + ' · ' + counter, progress};
  }
  return {start, resize, play, worlds, state};
};
