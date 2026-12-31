'use strict';
window.MochiScene = ({
  $,
  cv,
  g,
  LANG,
  calma,
  datos,
  session,
  nota,
  ruido,
  son,
  escucha,
  rr,
  gr,
  sp,
  S,
  bola,
  M,
  azar,
  ORDEN,
  musica,
  audio,
  friends,
  difficulty,
}) => {
  const { dice, clear, guarda, subeNivel, parada, gana1, letreros, pintaLetreros, portrait } = friends;
  const { dif, sabor, nomS } = difficulty;
  const T = {
    ...friends.T,
    ...(LANG === 'es'
      ? {
          casi: '¡Casi!',
          ya: '¡Pum!',
          como: 'Toca para soltarte y toca para agarrarte',
          suelta: '¡Suelta!',
          agarra: '¡Toca!',
          torre: '¡A tumbar la torre!',
          perfecto: '¡Perfecto!',
          fuego: '¡En llamas!',
          gigante: '¡Mochi gigante!',
          plop: '¡PLOP!',
          fuerza: '¡Más fuerza!',
          fuerza1: 'Fuerza',
          otrav: '¡Otra vez!',
          abajo: '¡Torre abajo!',
          faltan: 'Faltaron # amigos',
          falta1: 'Faltó 1 amigo',
        }
      : {
          casi: 'So close!',
          ya: 'Boom!',
          como: 'Tap to let go, tap to grab on',
          suelta: 'Let go!',
          agarra: 'Tap!',
          torre: 'Knock the tower down!',
          perfecto: 'Perfect!',
          fuego: 'On fire!',
          gigante: 'Giant Mochi!',
          plop: 'SPLASH!',
          fuerza: 'More power!',
          fuerza1: 'Power',
          otrav: 'One more time!',
          abajo: 'Tower down!',
          faltan: '# friends to go',
          falta1: '1 friend to go',
        }),
  };
  const AJ = {
    porMundo: 4,
    get niveles() {
      return Math.ceil((datos.n + 80) / 20) * 20;
    },
    g: 17,
    alcance: (n) => 5.6 - Math.min(0.9, dif(n) * 0.012),
    largo: 3.1,
    corazones: 3,
    tiros: 3,
    ramas: (n) => Math.min(15, (n < 3 ? 4 : 6) + Math.floor(dif(n) * 0.17)),
    paso: (n) => 5.2 + Math.min(2, dif(n) * 0.05),
    pisos: (n) => Math.min(4, n < 3 ? 1 : 2 + Math.floor(dif(n) / 11)),
    paradaCada: 5,
  };
  const SAB = [
      [3, '¡Aros de fuerza!', 'Power rings!', { aro: 1 }],
      [4, '¡Ramas altas y bajas!', 'High and low!', { alt: 1 }],
      [6, '¡Ramas que se rompen!', 'Snapping vines!', { ro: 1 }],
      [7, '¡Torre de hielo!', 'Ice tower!', { ma: 'hielo' }],
      [8, '¡Soplan los vientos!', 'Windy day!', { vi: 1 }],
      [9, '¡Cajas sorpresa!', 'Surprise boxes!', { pum: 1 }],
      [11, '¡Ramas que se mueven!', 'Moving vines!', { mu: 1 }],
      [13, '¡Dos torres!', 'Two towers!', { dos: 1 }],
      [16, '¡Torre de gelatina!', 'Jelly tower!', { ma: 'gel' }],
      [18, '¡Torre de piedra!', 'Stone tower!', { ma: 'piedra', pum: 1 }],
    ],
    GRAN = { gr: 1, pum: 1 };
  difficulty.configure(SAB, GRAN);
  const hx = (c) => [1, 3, 5].map((i) => parseInt(c.substr(i, 2), 16)),
    cs = (a) => `rgb(${a.map(Math.round)})`;
  let W,
    H,
    D,
    nivel = 1;
  function fondoMundo(m, mun, u, sue, y0) {
    g.fillStyle = gr(g, 0, 0, 0, sue, cs(cielo[0]), cs(cielo[1]), cs(cielo[2]));
    g.fillRect(-30, -30, W + 60, H + 60);
    if (m.luz) {
      g.fillStyle = '#fff';
      for (let i = 0; i < 50; i++) {
        g.globalAlpha = 0.3 + 0.6 * Math.abs(Math.sin(i + J.t));
        g.fillRect(
          ((((i * 137.5) % 997) / 997) * W - ((mun * u * 0.02) % W) + W) % W,
          (((i * 53) % 100) / 100) * sue * 0.8,
          3 * D,
          3 * D,
        );
      }
      g.globalAlpha = 1;
      bola(g, W * 0.84, H * 0.16, H * 0.055, '#fffbe6', '#ffe9a3');
    } else {
      bola(g, W * 0.86, H * 0.17, H * 0.06, '#fffbe0', '#ffe27a');
      g.fillStyle = '#ffffffd8';
      for (let i = 0; i < 5; i++) {
        const a = ((((i * 0.27 * W - mun * u * 0.06) % (W * 1.35)) + W * 1.35) % (W * 1.35)) - W * 0.16,
          c = H * (0.13 + ((i * 37) % 19) / 100),
          r = H * 0.03 * (1 + (i % 3) * 0.3);
        g.beginPath();
        g.arc(a, c, r, 0, 7);
        g.arc(a + r * 1.2, c - r * 0.4, r * 1.2, 0, 7);
        g.arc(a + r * 2.5, c, r * 0.95, 0, 7);
        g.rect(a, c, r * 2.5, r * 0.95);
        g.fill();
      }
    }
    for (let k = 0; k < 2; k++) {
      g.fillStyle = cs(cielo[3 + k]);
      g.beginPath();
      g.moveTo(-40, sue + 5);
      for (let x = -40; x <= W + 60; x += W / 36) {
        const a = (x / W) * 5 + ((mun * u * (0.1 + k * 0.12)) / W) * 5 + k * 2;
        g.lineTo(x, y0 - H * (0.13 - 0.05 * k) * (1 + Math.sin(a) * 0.5 + Math.sin(a * 2.3) * 0.3));
      }
      g.lineTo(W + 60, sue + 5);
      g.fill();
    }
    {
      const im = [...new Set(m.p)].filter((k) => k !== 'mochiCartel'),
        pa = u * 3.4;
      const o = mun * u * 0.45,
        i0 = Math.floor(o / pa);
      g.globalAlpha = 0.6;
      for (let i = i0 - 1; i < i0 + W / pa + 2; i++) {
        const k = S[im[((i % im.length) + im.length) % im.length]],
          h = u * (k.height > 300 ? 2.5 : 1.5) * (0.85 + ((((i * 7) % 5) + 5) % 5) * 0.06),
          a = i * pa - o;
        g.drawImage(k, a, y0 - h, (h * k.width) / k.height, h);
      }
      g.globalAlpha = 1;
    }
  }

  /* ============ DIBUJOS ============ */
  const flor = (x, c, k) => {
    x.translate(80, 80);
    for (let i = 0; i < 7; i++) {
      x.save();
      x.rotate(i * 0.8976);
      x.fillStyle = gr(x, 0, -70, 0, 0, c[0], c[1]);
      x.beginPath();
      x.ellipse(0, -42, 21, 29, 0, 0, 7);
      x.fill();
      x.restore();
    }
    bola(x, 0, 0, 27, '#fff6c0', '#ffd23f', '#e09a00');
    if (k)
      for (const s of [-1, 1]) {
        x.fillStyle = '#1b2433';
        x.beginPath();
        x.ellipse(s * 9, -3, 3.5, 5, 0, 0, 7);
        x.fill();
      }
    if (k) {
      x.strokeStyle = '#1b2433';
      x.lineWidth = 3;
      x.beginPath();
      x.arc(0, 5, 7, 0.2, Math.PI - 0.2);
      x.stroke();
    }
  };
  sp('flor', 160, 160, (x) => flor(x, ['#ffc4dd', '#ff5f9e'], 1));
  sp('florM', 160, 160, (x) => flor(x, ['#cfe6ff', '#4f8ff0'], 1));
  sp('florT', 160, 160, (x) => flor(x, ['#ffe7a8', '#ff9626'], 1));
  sp('florR', 160, 160, (x) => {
    flor(x, ['#e6d3b4', '#a98256'], 0);
    x.strokeStyle = '#5a3d22';
    x.lineWidth = 6;
    x.beginPath();
    x.moveTo(-52, -30);
    x.lineTo(-20, -10);
    x.lineTo(-30, 16);
    x.lineTo(6, 6);
    x.lineTo(20, 34);
    x.lineTo(50, 26);
    x.stroke();
  });
  sp('hoja', 300, 120, (x) => {
    x.fillStyle = '#1c6b40';
    x.beginPath();
    x.ellipse(150, 72, 142, 42, 0, 0, 7);
    x.fill();
    x.fillStyle = gr(x, 0, 20, 0, 100, '#8be28a', '#3fae5f');
    x.beginPath();
    x.ellipse(150, 60, 142, 42, 0, 0, 7);
    x.fill();
    x.strokeStyle = '#2c8a4c';
    x.lineWidth = 5;
    for (const a of [-100, -50, 0, 50, 100]) {
      x.beginPath();
      x.moveTo(150, 62);
      x.lineTo(150 + a * 1.25, 60 - (100 - Math.abs(a)) * 0.28);
      x.stroke();
    }
    x.fillStyle = '#ffffff60';
    x.beginPath();
    x.ellipse(100, 40, 54, 9, -0.1, 0, 7);
    x.fill();
  });
  const MAT = {
    madera: { d: 0.0011, c: ['#e9b878', '#c98a45', '#8f5a24'], re: 0.05 },
    hielo: { d: 0.0008, c: ['#f2fcff', '#a8e2ff', '#5fb4e6'], re: 0.05 },
    piedra: { d: 0.0021, c: ['#d9dfe8', '#a5afbf', '#6b7689'], re: 0.02 },
    gel: { d: 0.0008, c: ['#ffd0e6', '#ff78ae', '#c43878'], re: 0.85 },
    pum: { d: 0.0009, c: ['#ff9a8a', '#e5383b', '#9c1420'], re: 0.1 },
  };
  /* ============ CAMINO Y TORRE: reglas puras ============ */
  function crea(n, int = 0) {
    const R = azar(n * 4211 + 31),
      s = sabor(n),
      d = dif(n),
      K = AJ.ramas(n),
      r = [],
      ex = [];
    let x = 0;
    for (let i = 0; i < K; i++) {
      const y = 6.3 + (n < 3 ? 0 : (R() - 0.5) * (s.alt ? 3.2 : 1.4));
      r.push({
        x,
        y,
        y0: y,
        t:
          i && i < K - 1 && (s.ro ? R() < 0.65 : n > 6 && R() < 0.15)
            ? 'ro'
            : i && i < K - 1 && (s.mu ? R() < 0.65 : n > 11 && R() < 0.15)
              ? 'mu'
              : '',
        f: R() * 6,
        ro: 0,
      });
      if (i < K - 1) {
        const a = AJ.paso(n) + (R() - 0.3) * 0.8;
        const mx = x + a / 2 + 0.6;
        for (let k = 0; k < 3; k++)
          ex.push({ t: 'es', x: mx + (k - 1) * 0.95, y: 5.3 + (k === 1 ? 0.45 : 0) + (R() - 0.5) * 0.3 });
        if (s.aro ? R() < 0.8 : n > 3 && R() < 0.28) ex.push({ t: 'aro', x: mx + 0.2, y: 5.2 + R() * 0.8 });
        if (s.vi ? R() < 0.75 : n > 8 && R() < 0.15) ex.push({ t: 'vi', x: mx, f: R() * 6 });
        if (n > 2 && !int && R() < Math.max(0.35, 0.8 - d * 0.012)) ex.push({ t: 'ho', x: mx + R() * 1.2 });
        x += a;
      }
    }
    r[K - 1].y = r[K - 1].y0 = 6.9;
    r[K - 1].t = 'T';
    return { n, r, ex, agua: n > 2 && !int, xT: x, to: torre(n, R, s, d) };
  }
  /* cada pieza: x, y del centro, ancho, alto y material. Los amigos van en burbujas */
  function torre(n, R, s, d) {
    const b = [],
      am = [],
      ma = () => {
        const q =
          s.ma ||
          (n < 7
            ? 'madera'
            : R() < 0.6
              ? 'madera'
              : ['hielo', n > 17 ? 'piedra' : 'madera', n > 15 ? 'gel' : 'hielo'][(R() * 3) | 0]);
        return q;
      },
      una = (x0, p, c) => {
        const S_ = 2.05,
          w = S_ * (c - 1) + 0.9;
        let y = 0;
        for (let f = 0; f < p; f++) {
          const cc = f && f === p - 1 && c > 2 ? c - 1 : c,
            x1 = x0 + ((c - cc) * S_) / 2,
            m = ma();
          for (let k = 0; k < cc; k++) b.push({ x: x1 + k * S_, y: y + 0.68, w: 0.56, h: 1.36, m });
          b.push({
            x: x1 + ((cc - 1) * S_) / 2,
            y: y + 1.36 + 0.2,
            w: S_ * (cc - 1) + 0.9,
            h: 0.4,
            m: s.ma || (R() < 0.7 ? 'madera' : m),
          });
          for (let k = 0; k < cc - 1; k++)
            b.hue = (b.hue || []).concat({ x: x1 + (k + 0.5) * S_, y, a: f * 10 + k });
          y += 1.76;
        }
        b.cima = (b.cima || []).concat({ x: x0 + ((c - 1) * S_) / 2, y });
        return x0 + w;
      };
    let p = AJ.pisos(n) + (s.gr ? 1 : 0);
    p = Math.min(5, p);
    if (s.dos || (n > 18 && !s.gr && R() < 0.4)) {
      const e = una(6.6, Math.min(3, p), 2);
      una(e + 0.9, Math.min(4, p), 2);
    } else una(6.6, p, (n > 9 && R() < 0.5) || (s.gr && n > 5) ? 3 : 2);
    const hu = [...b.hue].sort(() => R() - 0.5),
      k = Math.min(hu.length, n < 3 ? 1 : n < 7 ? 2 : n < 16 ? 3 : n < 35 ? 4 : 5);
    for (let i = 0; i < k - (n > 2 ? 1 : 0); i++) am.push({ x: hu[i].x, y: hu[i].y + 0.5 });
    if (n > 2) {
      const c = b.cima[b.cima.length - 1];
      am.push({ x: c.x, y: c.y + 0.5 });
    }
    if (!am.length) am.push({ x: hu[0].x, y: hu[0].y + 0.5 });
    if (s.pum || (n > 10 && R() < 0.3))
      for (const h of hu.slice(k, k + (s.gr ? 2 : 1) + (n > 20 ? 1 : 0)))
        b.push({ x: h.x, y: h.y + 0.45, w: 0.9, h: 0.9, m: 'pum' });
    return {
      b: [...b],
      am,
      x2: Math.max(...b.map((q) => q.x + q.w / 2)),
      y2: Math.max(...b.map((q) => q.y + q.h / 2)) + 1,
    };
  }
  /* ============ FÍSICA DE LA TORRE ============ */
  const PX = 50,
    { Engine, Bodies, Body, Composite, Events, Sleeping } = window.Matter;
  let E_ = null,
    PZ_ = [],
    AM = [],
    MO = null;
  function levanta() {
    E_ = Engine.create({ enableSleeping: true, positionIterations: 10, velocityIterations: 8 });
    E_.gravity.y = (AJ.g * PX) / 1000;
    const x0 = N_.xT,
      P = (b) => [(x0 + b.x) * PX, -b.y * PX];
    Composite.add(
      E_.world,
      Bodies.rectangle((x0 + 8) * PX, 60, 60 * PX, 120, { isStatic: true, friction: 0.9, label: 'suelo' }),
    );
    PZ_ = N_.to.b.map((b) => {
      const m = MAT[b.m],
        q = Bodies.rectangle(...P(b), b.w * PX - 0.6, b.h * PX - 0.2, {
          density: m.d,
          friction: 0.75,
          frictionStatic: 1.2,
          restitution: m.re,
          label: b.m,
          sleepThreshold: 30,
        });
      q.b = b;
      return q;
    });
    AM = N_.to.am.map((a, i) => {
      const q = Bodies.circle((x0 + a.x) * PX, -a.y * PX, 0.47 * PX, {
        density: 0.0004,
        friction: 0.9,
        frictionStatic: 2,
        restitution: 0.2,
        label: 'amigo',
        sleepThreshold: 30,
      });
      q.k = [2, 10, 1, 4, 3][(i + nivel) % 5];
      if (q.k === datos.k) q.k = 0;
      q.li = 0;
      return q;
    });
    Composite.add(E_.world, [...PZ_, ...AM]);
    MO = null;
    for (let i = 0; i < 70; i++) Engine.update(E_, 1000 / 60);
    for (const q of [...PZ_, ...AM]) {
      q.x0 = q.position.x;
      q.y0 = q.position.y;
      q.a0 = q.angle;
    }
    Events.on(E_, 'collisionStart', (e) => {
      if (!J.tv) return;
      for (const p of e.pairs) {
        const a = p.bodyA,
          b = p.bodyB,
          v = (Math.hypot(a.velocity.x - b.velocity.x, a.velocity.y - b.velocity.y) * 60) / PX,
          mo = a === MO || b === MO;
        if (v > 2.2) {
          const o = a === MO ? b : a;
          if (J.so <= 0) {
            J.so = 0.06;
            mo ? son.golpe() : ruido(0.09, Math.min(0.4, v * 0.03), o.label === 'hielo' ? 2600 : 420, 120);
          }
          if (mo) {
            J.sac = Math.min(0.5, v * 0.03);
            chispa(MO.position.x / PX, -MO.position.y / PX, ['#ffd84d', '#fff', '#ff8fc4'], 8);
          }
        }
        for (const o of [a, b]) {
          if (o.label === 'amigo' && mo) libera(o);
          if (o.label === 'hielo' && v > (mo ? 2.5 : 5.5)) o.rompe = 1;
          if (o.label === 'pum' && v > (mo ? 1 : 3.5)) o.rompe = 1;
        }
      }
    });
  }
  function libera(q) {
    if (q.li) return;
    q.li = 1;
    const x = q.position.x / PX,
      y = -q.position.y / PX;
    J.li++;
    par.push({ im: 'o' + q.k, x, y, vx: (Math.random() - 0.5) * 1.5, vy: 4.5, t: 2.2, r: 0.62, g: 0 });
    chispa(x, y, ['#7ee0ff', '#fff', '#ffd84d'], 16);
    son.estrella();
    [659, 784, 1047].forEach((f, i) => nota(f, 0.2, 0.18, 'triangle', i * 0.07));
    gana1(2);
    Composite.remove(E_.world, q);
  }
  function rompe(q) {
    q.ya = 1;
    Composite.remove(E_.world, q);
    const x = q.position.x / PX,
      y = -q.position.y / PX;
    if (q.label === 'pum') {
      J.sac = 0.6;
      son.turbo();
      son.golpe();
      chispa(x, y, ['#ffd84d', '#ff6fae', '#7ee0ff', '#8be28a', '#fff'], 34, 1.7);
      dice({ s: T.pum, t: 0.9, g: 0.7, c: '#ffd84d' });
      for (const o of [...PZ_, ...AM]) {
        if (o.ya || o.li) continue;
        const a = o.position.x - q.position.x,
          b = o.position.y - q.position.y,
          l = Math.hypot(a, b);
        if (l < 3 * PX) {
          Sleeping.set(o, false);
          const f = (1 - l / (3.4 * PX)) * 11;
          Body.setVelocity(o, { x: o.velocity.x + (a / (l || 1)) * f, y: o.velocity.y + (b / (l || 1)) * f - 4 });
          if (o.label === 'amigo') libera(o);
        }
      }
    } else {
      ruido(0.18, 0.35, 3200, 1500);
      chispa(x, y, ['#e6f8ff', '#a8e2ff', '#fff'], 12);
    }
    for (const o of [...PZ_, ...AM]) Sleeping.set(o, false);
  }
  const caidas = () =>
    PZ_.filter(
      (q) =>
        q.ya || Math.hypot(q.position.x - q.x0, q.position.y - q.y0) > 0.5 * PX || Math.abs(q.angle - q.a0) > 0.6,
    ).length / PZ_.length;
  /* ============ JUEGO ============ */
  const J = {
    modo: 'menu',
    t: 0,
    f: '',
    x: 0,
    y: 0,
    vx: 0,
    vy: 0,
    an: 0,
    w: 0,
    L: 3,
    i: 0,
    ul: 0,
    au: 1,
    ab: 0,
    qu: 0,
    vida: 3,
    po: 0,
    muere: 0,
    pasa: 0,
    sac: 0,
    int: 0,
    pide: 0,
    pd: 0,
    tiros: 3,
    li: 0,
    tv: 0,
    so: 0,
    gi: 0,
    es: 0,
    bu: 0,
    ra: 0,
    le: 1,
    dn: 0,
  };
  let N_ = null,
    par = [],
    cielo = null;
  const cam = { x: 0, u: 0 };
  function empieza() {
    N_ = crea(nivel, J.int);
    Object.assign(J, {
      f: 'corre',
      ab: 1,
      au: 1,
      i: 0,
      ul: 0,
      an: -1.15,
      w: 0,
      L: AJ.largo,
      qu: 0,
      vida: AJ.corazones,
      po: 0,
      pide: 0,
      pd: 0,
      tiros: AJ.tiros,
      li: 0,
      tv: 0,
      gi: 0,
      es: 0,
      bu: 0,
      ra: 0,
      le: 1,
      dn: 0,
      cae: 0,
    });
    par = [];
    sitio();
    levanta();
    talla();
    cam.x = J.x;
    cam.u = cam.ur;
  }
  function otraTorre() {
    N_.to.am = N_.to.am;
    J.li = 0;
    levanta();
    Object.assign(J, { f: 'torre', tv: 0, tiros: AJ.tiros + 1, po: Math.max(J.po, 0.35 + J.int * 0.2) });
    cuelga(N_.r.length - 1, 1);
    J.an = -1.1;
    J.w = 0;
  }
  function sitio() {
    const a = N_.r[J.i];
    J.x = a.x + Math.sin(J.an) * J.L;
    J.y = a.y - Math.cos(J.an) * J.L;
  }
  function arranca(n) {
    session.reset();
    nivel = n;
    J.int = 0;
    Object.assign(J, { modo: 'juega', muere: 0, pasa: 0, sac: 0 });
    clear();
    empieza();
    dice({ s: T.niv + ' ' + n, b: nomS(n) || (n < 3 ? T.como : ''), t: n < 3 ? 2 : 1.5, g: 0.8 });
    cierra();
  }
  function cierra() {
    session.oye = false;
    document.body.classList.remove('menu');
    for (const i of ['menu', 'fin', 'pide', 'ropa']) $(i).classList.remove('on');
    hA = '';
    pintaHud();
    cv.focus({ preventScroll: true });
  }
  const chispa = (x, y, c, n = 8, v = 1) => {
    for (let i = 0; i < n; i++) {
      const a = Math.random() * 6.283,
        w = (1.5 + Math.random() * 5) * v;
      par.push({
        x,
        y,
        vx: Math.cos(a) * w,
        vy: Math.sin(a) * w + 2,
        t: 0.6,
        c: Array.isArray(c) ? c[i % c.length] : c,
        r: 0.06 + Math.random() * 0.08,
        g: 14,
      });
    }
  };
  /* agarrarse: elige la rama que sigue; si no alcanza, vuelve a la misma */
  function blanco() {
    for (const i of [J.ul + 1, J.ul + 2, J.ul]) {
      const a = N_.r[i];
      if (!a || a.ro > 1 || (i === J.ul && J.dn < 0.55)) continue;
      if (Math.hypot(a.x - J.x, a.y - J.y) <= AJ.alcance(nivel) && a.y > J.y - 0.8) return i;
    }
    return -1;
  }
  function cuelga(i, au = 0) {
    const a = N_.r[i];
    J.ab = 1;
    J.au = au;
    J.i = i;
    const nu = i > J.ul;
    J.ul = i;
    const dx = J.x - a.x,
      dy = a.y - J.y;
    J.L = Math.max(1.6, Math.hypot(dx, dy));
    J.an = Math.atan2(dx, dy);
    J.w = (J.vx * Math.cos(J.an) + J.vy * Math.sin(J.an)) / J.L;
    if (J.an < 0 && J.w < 0.4) J.w = 0.4;
    J.qu = 0;
    J.es = 0.18;
    nota(300, 0.14, 0.22, 'sine', 0, session.mas, 900);
    a.to = J.t;
    if (nu) {
      gana1(1);
      chispa(a.x, a.y, ['#ffd84d', '#fff'], 6);
    }
    if (i === N_.r.length - 1 && J.f === 'corre') {
      J.f = 'torre';
      J.au = 1;
      J.vida = AJ.corazones;
      son.bandera();
      dice({ s: T.torre, t: 1.6, g: 0.62, c: '#ffd84d' });
      if (!J.pd) {
        J.pd = 1;
        J.pide = session.mic ? 3.2 : 1.5;
        session.oye = !!session.mic;
        $('pide').classList.add('on');
      }
    }
  }
  function suelta_() {
    const p = J.an > 0.42 && J.an < 1.12,
      k = J.f === 'torre' ? 1.2 : 1.12;
    J.vx = J.w * J.L * Math.cos(J.an) * k;
    J.vy = J.w * J.L * Math.sin(J.an) * k + (J.f === 'torre' ? 0 : 1);
    J.ab = 0;
    J.au = 0;
    J.dn = 0;
    J.qu = 0;
    J.es = -0.18;
    son.salto();
    if (J.f === 'torre') {
      lanza();
      return;
    }
    J.vx = Math.max(3.6, J.vx);
    if (p) {
      J.ra++;
      J.po = Math.min(1, J.po + 0.2);
      gana1(1);
      dice({ s: J.ra > 2 ? T.fuego : T.perfecto, t: 0.7, g: 0.5, c: J.ra > 2 ? '#ff914a' : '#8be28a' });
      chispa(J.x, J.y, ['#ffd84d', '#ff914a', '#fff'], 10);
      nota(784, 0.12, 0.15, 'triangle');
      nota(1175, 0.18, 0.13, 'triangle', 0.07);
    } else J.ra = 0;
  }
  const radio = () => 0.5 * (1 + 0.75 * J.po);
  function lanza() {
    J.f = 'vuela';
    J.tv = 0.001;
    J.qt = 0;
    J.pide = 0;
    session.oye = false;
    $('pide').classList.remove('on');
    const r = radio();
    MO = Bodies.circle(J.x * PX, -J.y * PX, r * PX, {
      density: 0.0042 * (1 + J.po * 0.7),
      friction: 0.5,
      frictionAir: 0,
      restitution: 0.35,
      label: 'mochi',
      sleepThreshold: Infinity,
    });
    Body.setVelocity(MO, { x: (J.vx * PX) / 60, y: (-J.vy * PX) / 60 });
    Composite.add(E_.world, MO);
    for (const o of [...PZ_, ...AM]) Sleeping.set(o, false);
    J.ac = 0;
  }
  /* un toque suelta o agarra. También sirve mantener apretado y soltar */
  function pulsa() {
    if (J.modo !== 'juega' || J.f === 'vuela' || J.bu > 0) return;
    J.pu = J.t;
    if (J.ab) {
      J.qs = 1;
    } else {
      J.qu = 0.9;
      J.hold = 1;
    }
  }
  function levantaDedo() {
    J.hold = 0;
    if (J.ab && !J.au && J.pu !== undefined) {
      if (J.t - J.pu > 0.32) J.qs = 1;
      else J.au = 1;
    }
    J.pu = undefined;
  }
  function actualiza(dt0) {
    let dt = dt0;
    J.t += dt;
    musica();
    letreros(dt);
    J.sac = Math.max(0, J.sac - dt);
    J.so -= dt;
    J.es *= Math.exp(-dt * 9);
    for (const p of par) {
      p.t -= dt;
      p.x += p.vx * dt;
      p.y += p.vy * dt;
      p.vy -= (p.g || 0) * dt;
    }
    par = par.filter((p) => p.t > 0);
    for (const a of N_.r) {
      if (a.t === 'mu') a.y = a.y0 + Math.sin(J.t * 1.3 + a.f) * 0.9;
    }
    if (J.pide > 0) {
      J.pide -= dt;
      const v = escucha(dt);
      if (v || J.pide <= 0) {
        J.pide = 0;
        session.oye = false;
        $('pide').classList.remove('on');
        J.po = v ? 1 : Math.min(1, J.po + 0.15);
        son.turbo();
        if (v) dice({ s: T.gigante, t: 1.2, g: 0.6, c: '#8be28a' });
        chispa(J.x, J.y, ['#8be28a', '#fff', '#ffd84d'], v ? 24 : 8);
      }
    } else escucha(dt);
    if (J.modo === 'muere') {
      if (J.f === 'vuela') fisica(dt);
      if ((J.muere -= dt) <= 0) {
        J.int++;
        J.modo = 'juega';
        if (J.f === 'vuela') otraTorre();
        else {
          empieza();
          dice({ s: T.niv + ' ' + nivel, t: 1, g: 0.7 });
        }
      }
      pintaHud();
      return;
    }
    if (J.modo === 'pasa') {
      fisica(dt);
      if ((J.pasa -= dt) <= 0) {
        nivel++;
        J.int = 0;
        J.modo = 'juega';
        empieza();
        dice({ s: T.niv + ' ' + nivel, b: nomS(nivel), t: 1.5, g: 0.8 });
        if ((nivel - 1) % AJ.paradaCada === 0) {
          J.modo = 'parada';
          clear();
          parada();
        }
      }
      pintaHud();
      return;
    }
    if (J.modo !== 'juega') return;
    if (J.f === 'vuela') {
      fisica(dt);
      J.tv += dt;
      const qu = [...PZ_.filter((q) => !q.ya), ...AM.filter((q) => !q.li), MO].every(
        (q) => Math.hypot(q.velocity.x, q.velocity.y) < 0.35,
      );
      J.qt = qu ? J.qt + dt : 0;
      if (J.li < AM.length && (nivel < 12 || J.int > 1) && J.tv > 1.2 && caidas() > 0.5)
        for (const q of AM) libera(q);
      const to = J.li >= AM.length;
      if ((to && J.tv > 1.3) || (J.tv > 1 && J.qt > 0.35) || J.tv > 5 || Math.abs(J.x - N_.xT) > 26) {
        if (to) {
          J.modo = 'pasa';
          J.pasa = 3;
          const k = caidas();
          gana1(5 + (J.tiros - 1) * 3 + (k > 0.7 ? 5 : 0));
          subeNivel();
          if (k > 0.7) dice({ s: T.niv + ' ' + (nivel + 1), b: T.abajo, t: 2.2, g: 1, c: '#ffd84d' });
          return;
        }
        J.tiros--;
        if (J.tiros <= 0) {
          J.modo = 'muere';
          J.muere = 2.6;
          son.pierde();
          const f = AM.length - J.li;
          dice({ s: T.casi, b: (f === 1 ? T.falta1 : T.faltan).replace('#', f), t: 2.4, g: 0.85, c: '#bfe0ff' });
          return;
        }
        Composite.remove(E_.world, MO);
        chispa(J.x, J.y, ['#7ee0ff', '#fff'], 10);
        MO = null;
        J.tv = 0;
        J.f = 'torre';
        J.vx = J.vy = 0;
        const a = N_.r[N_.r.length - 1];
        J.x = a.x - 2.6;
        J.y = a.y - 1.5;
        cuelga(N_.r.length - 1, 1);
        J.an = -1.1;
        J.w = 0;
        J.L = AJ.largo;
        sitio();
        dice({ s: T.otrav, t: 0.9, g: 0.55 });
      }
      pintaHud();
      return;
    }
    if (J.bu > 0) {
      J.bu -= dt;
      const a = N_.r[J.ul],
        tx_ = a.x - 2.5,
        ty = a.y - 1.7;
      J.x += (tx_ - J.x) * Math.min(1, dt * 5);
      J.y += (ty - J.y) * Math.min(1, dt * 5);
      if (J.bu <= 0) {
        a.ro = 0;
        J.vx = J.vy = 0;
        cuelga(J.ul, 1);
        J.L = AJ.largo;
      }
      pintaHud();
      return;
    }
    const fa = nivel < 4 || J.int > 0,
      ve = J.ab && J.w > 0 && J.an > 0.42 && J.an < 1;
    J.le += ((fa && ve && J.f === 'corre' && J.i < N_.r.length - 1 ? 0.45 : 1) - J.le) * Math.min(1, dt * 9);
    dt *= J.le;
    if (J.ab) {
      const a = N_.r[J.i],
        k = AJ.g / J.L;
      J.L += (AJ.largo - J.L) * Math.min(1, dt * 3);
      const A = J.f === 'torre' ? 1.36 : 1.3,
        en = (J.w * J.w) / 2 - k * Math.cos(J.an),
        et = -k * Math.cos(A);
      J.w += (-k * Math.sin(J.an) + (en < et ? Math.sign(J.w || 1) * 2.6 : en > et + 0.8 ? -J.w * 1.6 : 0)) * dt;
      J.an += J.w * dt;
      if (Math.abs(J.an) > 1.75) {
        J.an = Math.sign(J.an) * 1.75;
        J.w *= -0.2;
      }
      const ox = J.x,
        oy = J.y;
      sitio();
      J.vx = (J.x - ox) / dt;
      J.vy = (J.y - oy) / dt;
      J.gi += (J.an * 0.7 - J.gi) * Math.min(1, dt * 10);
      if (a.t === 'ro') {
        a.ro += dt / 2.6;
        if (a.ro > 1) {
          a.ro = 9;
          chispa(a.x, a.y, ['#a98256', '#e6d3b4'], 14);
          ruido(0.2, 0.4, 900, 200);
          if (J.w <= 0) J.w = 1;
          J.qs = 1;
          J.an = Math.max(J.an, 0.1);
        }
      }
      if (J.qs && J.w > 0 && J.an > (J.f === 'torre' ? -0.25 : 0.05)) {
        J.qs = 0;
        suelta_();
      }
    } else {
      J.dn += dt;
      J.vy -= AJ.g * dt;
      for (const e of N_.ex)
        if (e.t === 'vi' && Math.abs(e.x - J.x) < 1.1 && J.y < 7) J.vy += (J.vy < 5 ? 34 : 0) * dt;
      J.x += J.vx * dt;
      J.y += J.vy * dt;
      J.gi += J.vx * dt * 0.9;
      if (J.qu > 0 || J.hold) {
        J.qu -= dt;
        const i = blanco();
        if (i >= 0) cuelga(i, J.hold ? 0 : 1);
      }
      const uT = N_.r.length - 1;
      if (!J.ab && J.ul < uT && J.x > N_.xT - 1.2) {
        const a = N_.r[uT];
        if (Math.hypot(a.x - J.x, a.y - J.y) < AJ.alcance(1) + 1.5) cuelga(uT, 1);
      }
      if (!J.ab && J.y < 0.5) {
        const ho = !N_.agua || N_.ex.find((e) => e.t === 'ho' && Math.abs(e.x - J.x) < 1.45);
        if (ho) {
          J.y = 0.5;
          J.vy = 11.8;
          J.vx = Math.max(3.8, Math.min(6, J.vx));
          J.es = 0.3;
          if (ho.t) ho.sq = 0.3;
          son.muelle();
          chispa(J.x, 0.2, ['#fff', '#8be28a'], 6);
          J.dn = 1;
        } else if (J.y < -0.6) {
          J.vida--;
          son.charco();
          J.ra = 0;
          chispa(J.x, 0.1, ['#7ee0ff', '#fff', '#4fb3f6'], 22);
          if (J.vida <= 0) {
            J.modo = 'muere';
            J.muere = 2;
            son.pierde();
            dice({ s: T.casi, b: T.otra, t: 1.9, g: 0.9, c: '#bfe0ff' });
          } else {
            J.bu = 0.9;
            dice({ s: T.plop, t: 0.8, g: 0.6, c: '#7ee0ff' });
          }
        }
      }
    }
    for (const e of N_.ex) {
      if (e.sq) e.sq = Math.max(0, e.sq - dt);
      if (e.ya) continue;
      const l = Math.hypot(e.x - J.x, e.y - J.y);
      if (e.t === 'es' && l < 0.95) {
        e.ya = 1;
        gana1();
        son.estrella();
        chispa(e.x, e.y, ['#ffd84d', '#fff'], 5);
      } else if (e.t === 'aro' && l < 1.15) {
        e.ya = 1;
        J.po = Math.min(1, J.po + 0.25);
        gana1(2);
        son.turbo();
        dice({ s: T.fuerza, t: 0.8, g: 0.5, c: '#ff914a' });
        chispa(e.x, e.y, ['#ff914a', '#ffd84d', '#fff'], 16);
      }
    }
    pintaHud();
  }
  function fisica(dt) {
    J.ac = (J.ac || 0) + dt;
    let k = 0;
    while (J.ac >= 1 / 60 && k++ < 4) {
      J.ac -= 1 / 60;
      Engine.update(E_, 1000 / 60);
      for (const q of PZ_) if (q.rompe && !q.ya) rompe(q);
      for (const q of AM)
        if (
          !q.li &&
          Math.hypot(q.position.x - q.x0, q.position.y - q.y0) >
            (J.int > 1 ? 0.55 : nivel < 8 ? 0.75 : nivel < 20 ? 1 : 1.3) * PX
        )
          libera(q);
    }
    if (MO) {
      J.x = MO.position.x / PX;
      J.y = -MO.position.y / PX;
      J.gi = MO.angle;
    }
  }

  /* ============ PINTAR ============ */
  function talla() {
    D = Math.min(devicePixelRatio || 1, 2);
    W = cv.width = (innerWidth * D) | 0;
    H = cv.height = (innerHeight * D) | 0;
    if (!N_) return;
    const pe = H > W;
    cam.pe = pe;
    cam.su = pe ? H * 0.8 : H * 0.88;
    cam.ur = pe ? Math.min(W / 8.8, (H * 0.62) / 8.6) : Math.min((H * 0.7) / 8.6, W / 13);
    const an = N_.to.x2 + 4.3;
    cam.ut = Math.min(
      cam.ur * 1.08,
      W / an,
      (cam.su * 0.84) / 8.8,
      (cam.su - (pe ? 180 : 128) * D) / Math.max(7.5, N_.to.y2 + 0.2),
    );
  }
  addEventListener('resize', talla);
  const TI = (n) => ORDEN[(((n - 1) / AJ.porMundo) | 0) % 5];
  function camino_() {
    const k = J.f === 'torre' ? 1.2 : 1.12,
      p = [];
    let x = J.x,
      y = J.y,
      vx = J.w * J.L * Math.cos(J.an) * k,
      vy = J.w * J.L * Math.sin(J.an) * k + (J.f === 'torre' ? 0 : 1);
    if (J.f !== 'torre') vx = Math.max(3.6, vx);
    for (let i = 0; i < 60 && y > 0.3; i++) {
      for (let j = 0; j < 4; j++) {
        vy -= AJ.g / 60;
        x += vx / 60;
        y += vy / 60;
      }
      p.push([x, y]);
      if (
        J.f === 'torre' &&
        PZ_.some(
          (q) =>
            !q.ya &&
            Math.abs(q.position.x / PX - x) < q.b.w / 2 + 0.3 &&
            Math.abs(-q.position.y / PX - y) < q.b.h / 2 + 0.3,
        )
      )
        break;
    }
    return p;
  }
  function pinta(dt = 0.016) {
    const m = M[TI(nivel)],
      to = J.f !== 'corre',
      ut = to ? cam.ut : cam.ur,
      k = Math.min(1, dt * (to ? 2.6 : 5));
    cam.u += (ut - cam.u) * k;
    const u = cam.u,
      vw = W / u,
      tx_ = to
        ? N_.xT - 3.5 + Math.max(0, (vw - (N_.to.x2 + 4.3)) / 2) * -1 + vw / 2
        : J.x + vw * (cam.pe ? 0.22 : 0.2);
    cam.x += (tx_ - cam.x) * (cam.x === J.x ? 1 : k * 1.5 > 1 ? 1 : k * 1.5);
    const cx = cam.x - vw / 2,
      su = cam.su,
      X = (x) => (x - cx) * u,
      Y = (y) => su - y * u,
      sa = calma ? 0 : J.sac * u * 0.5;
    cielo = m.c.map(hx).concat(m.mon.map(hx));
    g.setTransform(1, 0, 0, 1, (Math.random() - 0.5) * sa, (Math.random() - 0.5) * sa);
    fondoMundo(m, cam.x + nivel * 17, Math.min(u, cam.ur), su, su);
    const xo = Math.max(-40, X(N_.xT + 3.6));
    if (N_.agua && xo > 0) {
      g.fillStyle = gr(g, 0, su, 0, H, '#4fc3f0', '#1f7fc0');
      g.fillRect(-30, su + u * 0.1, xo + 30, H - su + 30);
      g.strokeStyle = '#ffffffb0';
      g.lineWidth = u * 0.08;
      g.beginPath();
      for (let x = -20; x <= xo; x += 8 * D)
        g.lineTo(x, su + u * 0.12 + Math.sin(x / (u * 0.45) + J.t * 2.5) * u * 0.07);
      g.stroke();
    } else if (xo > 0) {
      g.fillStyle = m.a;
      g.fillRect(-30, su, xo + 40, H - su + 30);
      g.fillStyle = '#ffffff50';
      g.fillRect(-30, su, xo + 40, u * 0.14);
    }
    g.fillStyle = m.b;
    g.fillRect(xo, su, W - xo + 40, H - su + 30);
    g.fillStyle = '#00000014';
    g.fillRect(xo, su + u * 0.9, W - xo + 40, H);
    g.fillStyle = '#ffffff60';
    g.fillRect(xo, su, W - xo + 40, u * 0.13);
    const di = (s, x, y, e, r = 0, sx = 1, sy = 1) => {
      const i = S[s];
      g.save();
      g.translate(X(x), Y(y));
      if (r) g.rotate(r);
      g.scale(sx, sy);
      g.drawImage(i, (-e * u) / 2, (-e * u * i.height) / i.width / 2, e * u, (e * u * i.height) / i.width);
      g.restore();
    };
    for (const e of N_.ex) {
      const px = X(e.x);
      if (px < -u * 3 || px > W + u * 3) continue;
      if (e.t === 'ho')
        di('hoja', e.x, 0.12 - (e.sq || 0) * 0.6, 3, 0, 1 + (e.sq || 0) * 0.4, 1 - (e.sq || 0) * 1.3);
      else if (e.t === 'vi') {
        for (let i = 0; i < 7; i++) {
          const f = (J.t * 0.6 + i / 7 + e.f) % 1;
          g.globalAlpha = 0.7 * Math.sin(f * Math.PI);
          g.strokeStyle = '#fff';
          g.lineWidth = u * 0.1;
          g.lineCap = 'round';
          g.beginPath();
          const y = f * 7,
            xx = e.x + Math.sin(i * 2.1) * 0.8;
          g.moveTo(X(xx), Y(y));
          g.quadraticCurveTo(X(xx + 0.25), Y(y + 0.5), X(xx), Y(y + 1));
          g.stroke();
        }
        g.globalAlpha = 1;
      } else if (e.t === 'aro') {
        const a = e.ya ? 0 : 1;
        if (a) {
          g.lineWidth = u * 0.26;
          g.strokeStyle = '#d9541a';
          g.beginPath();
          g.ellipse(px, Y(e.y), u * 0.62, u * 1.05, 0.25, 0, 7);
          g.stroke();
          g.lineWidth = u * 0.13;
          g.strokeStyle = '#ffd84d';
          g.beginPath();
          g.ellipse(px, Y(e.y), u * (0.62 + Math.sin(J.t * 6) * 0.04), u * 1.05, 0.25, 0, 7);
          g.stroke();
        }
      } else if (!e.ya) di('estrella', e.x, e.y + Math.sin(J.t * 3 + e.x) * 0.08, 0.75);
    }
    const bl = !J.ab && J.f === 'corre' && J.modo === 'juega' ? blanco() : -1;
    N_.r.forEach((a, i) => {
      const px = X(a.x);
      if (px < -u * 2 || px > W + u * 2 || a.ro > 1) return;
      const t = a.ro > 0.0 && a.t === 'ro' ? Math.sin(J.t * 40) * a.ro * 0.08 : 0;
      g.strokeStyle = '#4c8a3c';
      g.lineWidth = u * 0.13;
      g.lineCap = 'round';
      g.beginPath();
      g.moveTo(px + u * 0.3, -10);
      g.quadraticCurveTo(px - u * 0.35, Y(a.y) * 0.5, px, Y(a.y));
      g.stroke();
      for (let q = 0; q < 3; q++) {
        g.fillStyle = '#6fbf56';
        g.beginPath();
        g.ellipse(
          px + (q % 2 ? 1 : -1) * u * 0.2,
          Y(a.y) * (0.25 + q * 0.24),
          u * 0.24,
          u * 0.1,
          q % 2 ? 0.5 : -0.5,
          0,
          7,
        );
        g.fill();
      }
      if (i === bl) {
        g.strokeStyle = '#fff';
        g.lineWidth = u * 0.1;
        g.globalAlpha = 0.6 + 0.4 * Math.sin(J.t * 12);
        g.beginPath();
        g.arc(px, Y(a.y), u * (0.95 + Math.sin(J.t * 9) * 0.08), 0, 7);
        g.stroke();
        g.globalAlpha = 1;
      }
      const es = a.to && J.t - a.to < 0.25 ? 1.25 : 1;
      di(
        a.t === 'ro' ? 'florR' : a.t === 'mu' ? 'florM' : a.t === 'T' ? 'florT' : 'flor',
        a.x + t,
        a.y,
        1.5 * es,
        Math.sin(J.t * 2 + a.f) * 0.08,
      );
    });
    /* torre */
    for (const q of PZ_) {
      if (q.ya) continue;
      const b = q.b,
        c = MAT[b.m].c,
        w = b.w * u,
        h = b.h * u;
      g.save();
      g.translate(X(q.position.x / PX), Y(-q.position.y / PX));
      g.rotate(q.angle);
      const r = Math.min(w, h) * 0.22;
      g.fillStyle = c[2];
      rr(g, -w / 2, -h / 2, w, h, r);
      g.fill();
      g.fillStyle = gr(g, 0, -h / 2, 0, h / 2, c[0], c[1]);
      g.globalAlpha = b.m === 'hielo' ? 0.86 : 1;
      rr(g, -w / 2 + u * 0.03, -h / 2 + u * 0.03, w - u * 0.06, h - u * 0.1, r);
      g.fill();
      g.globalAlpha = 1;
      if (b.m === 'madera') {
        g.strokeStyle = c[2] + '90';
        g.lineWidth = u * 0.035;
        g.beginPath();
        if (w > h) {
          g.moveTo(-w * 0.38, -h * 0.08);
          g.lineTo(w * 0.3, -h * 0.12);
          g.moveTo(-w * 0.2, h * 0.16);
          g.lineTo(w * 0.4, h * 0.14);
        } else {
          g.moveTo(-w * 0.12, -h * 0.38);
          g.lineTo(-w * 0.08, h * 0.3);
          g.moveTo(w * 0.18, -h * 0.2);
          g.lineTo(w * 0.16, h * 0.38);
        }
        g.stroke();
      } else if (b.m === 'hielo') {
        g.strokeStyle = '#fff';
        g.lineWidth = u * 0.06;
        g.beginPath();
        g.moveTo(-w * 0.25, -h * 0.1);
        g.lineTo(-w * 0.05, -h * 0.32);
        g.moveTo(-w * 0.05, h * 0.12);
        g.lineTo(w * 0.2, -h * 0.2);
        g.stroke();
      } else if (b.m === 'piedra') {
        g.strokeStyle = '#6b7689';
        g.lineWidth = u * 0.04;
        g.beginPath();
        g.moveTo(-w * 0.2, -h * 0.4);
        g.lineTo(0, -h * 0.05);
        g.lineTo(-w * 0.1, h * 0.25);
        g.stroke();
      } else if (b.m === 'gel') {
        g.fillStyle = '#ffffff70';
        rr(g, -w * 0.36, -h * 0.36, w * 0.72, Math.min(h * 0.2, u * 0.12), u * 0.05);
        g.fill();
      } else if (b.m === 'pum') {
        g.fillStyle = '#ffd84d';
        g.fillRect(-w * 0.1, -h / 2 + u * 0.03, w * 0.2, h - u * 0.1);
        g.fillRect(-w / 2 + u * 0.03, -h * 0.1, w - u * 0.06, h * 0.2);
        g.drawImage(S.estrella, -w * 0.27, -h * 0.3, w * 0.54, w * 0.54);
      }
      g.restore();
    }
    for (const q of AM) {
      if (q.li) continue;
      const x = q.position.x / PX,
        y = -q.position.y / PX;
      di('o' + q.k, x, y + 0.03, 1.15, q.angle * 0.4);
      g.fillStyle = '#bfeaff48';
      g.strokeStyle = '#ffffffe0';
      g.lineWidth = u * 0.05;
      g.beginPath();
      g.arc(X(x), Y(y), u * 0.52, 0, 7);
      g.fill();
      g.stroke();
    }
    const fa = nivel < 4 || J.int > 0;
    if (J.modo === 'juega' && J.ab && J.w > 0 && (J.f === 'torre' ? J.an > -0.25 : fa && J.an > 0.05)) {
      const p = camino_(),
        n = J.f === 'torre' && nivel > 14 && !J.int ? Math.ceil(p.length * 0.6) : p.length;
      for (let i = 0; i < n; i++) {
        g.globalAlpha = 0.95 - (0.5 * i) / n;
        g.fillStyle = '#fff';
        g.strokeStyle = '#1B3A4B';
        g.lineWidth = u * 0.04;
        g.beginPath();
        g.arc(X(p[i][0]), Y(p[i][1]), u * (0.15 - (0.06 * i) / n), 0, 7);
        g.fill();
        g.stroke();
      }
      g.globalAlpha = 1;
    }
    /* lengua y Mochi */
    const R_ = radio(),
      bx = X(J.x),
      by = Y(J.y);
    if (J.ab && N_.r[J.i]) {
      const a = N_.r[J.i],
        ax = X(a.x),
        ay = Y(a.y),
        q = J.es > 0 ? Math.sin(J.t * 50) * J.es * u : 0;
      for (const [w, c] of [
        [0.3, '#b8264a'],
        [0.2, '#ff6f8f'],
      ]) {
        g.strokeStyle = c;
        g.lineWidth = u * w;
        g.lineCap = 'round';
        g.beginPath();
        g.moveTo(bx, by);
        g.quadraticCurveTo((ax + bx) / 2 + q, (ay + by) / 2, ax, ay + u * 0.12);
        g.stroke();
      }
      bola(g, ax, ay + u * 0.12, u * 0.24, '#ffb3c4', '#ff6f8f', '#d03a60');
    }
    if ((!J.ab && J.ra > 1 && J.f === 'corre') || (J.f === 'vuela' && J.po > 0.5 && J.tv < 1.3))
      par.push({
        x: J.x,
        y: J.y,
        vx: Math.random() - 0.5,
        vy: Math.random(),
        t: 0.35,
        c: ['#ff914a', '#ffd84d', '#ff5f3e'][(Math.random() * 3) | 0],
        r: R_ * 0.42,
        g: 0,
      });
    for (const p of par) {
      g.globalAlpha = Math.min(1, p.t * 3);
      if (p.im) di(p.im, p.x, p.y, p.r * 2.6);
      else {
        g.fillStyle = p.c;
        g.beginPath();
        g.arc(X(p.x), Y(p.y), p.r * u, 0, 7);
        g.fill();
      }
    }
    g.globalAlpha = 1;
    if (J.f !== 'vuela' || MO) {
      const v = Math.min(0.22, Math.hypot(J.vx, J.vy) * 0.012);
      g.save();
      g.translate(bx, by);
      g.rotate(J.f === 'vuela' ? J.gi : J.ab ? -J.gi * 0.6 : Math.sin(J.gi) * 0.5);
      const e = ((R_ * 2 * 200) / 124) * u;
      g.scale(1 + J.es * 0.6 - (J.ab ? 0 : 0), 1 - J.es * 0.6);
      g.drawImage(S['o' + datos.k], -e / 2, -e * 0.56, e, e);
      g.restore();
      if (J.bu > 0) {
        g.fillStyle = '#d7f3ff50';
        g.strokeStyle = '#fff';
        g.lineWidth = u * 0.06;
        g.beginPath();
        g.arc(bx, by, u * 0.85, 0, 7);
        g.fill();
        g.stroke();
      }
    }
    if (fa && J.modo === 'juega' && J.f === 'corre' && J.bu <= 0) {
      const t =
        J.ab && J.w > 0 && J.an > 0.42 && J.an < 1.15 && J.i < N_.r.length - 1
          ? T.suelta
          : bl > J.ul || (bl >= 0 && J.vy < 0)
            ? T.agarra
            : '';
      if (t) pala(t, Math.max(u * 2.5, Math.min(W - u * 2.5, bx)), by + u * 1.7, u * 0.85);
    } else if (J.f === 'torre' && J.modo === 'juega' && nivel < 6 && J.w > 0 && J.an > -0.1)
      pala(T.suelta, Math.max(u * 3, bx), by + u * 1.9, u * 1.05);
    marca();
    pintaLetreros(H * (cam.pe ? 0.33 : 0.36));
  }
  const pala = (t, x, y, f) => {
    g.font = `700 ${f}px Fredoka`;
    g.textAlign = 'center';
    g.textBaseline = 'middle';
    g.lineJoin = 'round';
    g.lineWidth = f * 0.22;
    g.strokeStyle = '#1B3A4B';
    g.strokeText(t, x, y);
    g.fillStyle = '#ffd84d';
    g.fillText(t, x, y);
    g.textBaseline = 'alphabetic';
  };
  /* arriba: corazones en el camino; intentos y amigos por salvar en la torre; y la fuerza que ya juntó */
  function marca() {
    g.setTransform(1, 0, 0, 1, 0, 0);
    const y = (cam.pe && innerWidth < 700 ? 128 : 92) * D,
      e = 40 * D;
    if (J.f === 'corre') {
      if (N_.agua) friends.corazones(J.vida, AJ.corazones, J.t);
    } else {
      const a = AM.length,
        t = J.tiros,
        w = (t + a) * e * 0.86 + e * 1.3;
      g.fillStyle = '#1B3A4Bd8';
      rr(g, W / 2 - w / 2, y - e * 0.62, w, e * 1.24, e * 0.62);
      g.fill();
      let x = W / 2 - w / 2 + e * 0.65;
      for (let i = 0; i < t; i++, x += e * 0.86) g.drawImage(S['o' + datos.k], x - e * 0.5, y - e * 0.52, e, e);
      x += e * 0.02;
      g.fillStyle = '#fff';
      g.fillRect(x - e * 0.28, y - e * 0.35, 2 * D, e * 0.7);
      x += e * 0.25;
      for (let i = 0; i < a; i++, x += e * 0.86) {
        g.globalAlpha = AM[i].li ? 1 : 0.4;
        g.drawImage(S['o' + AM[i].k], x - e * 0.5, y - e * 0.52, e, e);
        g.globalAlpha = 1;
        if (AM[i].li) {
          g.fillStyle = '#2f9e66';
          g.beginPath();
          g.arc(x + e * 0.26, y + e * 0.26, e * 0.2, 0, 7);
          g.fill();
          g.strokeStyle = '#fff';
          g.lineWidth = e * 0.07;
          g.lineCap = 'round';
          g.beginPath();
          g.moveTo(x + e * 0.17, y + e * 0.27);
          g.lineTo(x + e * 0.24, y + e * 0.34);
          g.lineTo(x + e * 0.36, y + e * 0.19);
          g.stroke();
        }
      }
    }
    if (J.modo === 'juega' && J.f !== 'vuela') {
      const w = Math.min(W * 0.42, 220 * D),
        x = cam.pe ? W / 2 - w / 2 : 22 * D,
        yy = H - 44 * D,
        h = 24 * D;
      g.fillStyle = '#1B3A4Bd8';
      rr(g, x, yy, w, h, h / 2);
      g.fill();
      if (J.po > 0.02) {
        g.fillStyle = gr(g, x, 0, x + w, 0, '#ffd84d', '#ff5f3e');
        rr(g, x + 3 * D, yy + 3 * D, Math.max(h - 6 * D, (w - 6 * D) * J.po), h - 6 * D, h / 2);
        g.fill();
      }
      g.font = `700 ${15 * D}px Fredoka`;
      g.textAlign = 'center';
      g.fillStyle = '#fff';
      g.strokeStyle = '#1B3A4B';
      g.lineWidth = 3 * D;
      g.strokeText(T.fuerza1, x + w / 2, yy + h * 0.72);
      g.fillText(T.fuerza1, x + w / 2, yy + h * 0.72);
    }
  }
  let hA = '';
  function pintaHud() {
    if (!N_) return;
    const p =
        J.modo === 'pasa'
          ? 100
          : J.f === 'corre'
            ? Math.max(0, Math.min(68, (J.x / N_.xT) * 68))
            : 70 + (30 * J.li) / AM.length,
      s = (p | 0) + '|' + datos.s + nivel;
    if (s === hA) return;
    hA = s;
    $('barra').style.width = p + '%';
    $('mon').textContent = datos.s;
    $('lugar').textContent = nivel;
    $('luego').textContent = nivel + 1;
  }

  let te = 0;
  const suelta = () => {
      te = 0;
      levantaDedo();
    },
    tecla = (k) => {
      if (/^( |Enter|ArrowUp|ArrowDown|ArrowRight|ArrowLeft)$/.test(k)) {
        if (!te) {
          te = 1;
          pulsa();
        }
        return true;
      }
    };
  const PRUEBA = {
    crea,
    blanco,
    pulsa,
    levantaDedo,
    caidas,
    get N() {
      return N_;
    },
    get AM() {
      return AM;
    },
    get PZ() {
      return PZ_;
    },
    get E() {
      return E_;
    },
    levanta,
  };

  cv.addEventListener('pointerdown', (e) => {
    if (J.modo !== 'juega' || !e.isPrimary) return;
    audio();
    cv.setPointerCapture(e.pointerId);
    pulsa();
  });
  cv.addEventListener('pointerup', (e) => {
    if (e.isPrimary) suelta();
  });
  cv.addEventListener('pointercancel', (e) => {
    if (e.isPrimary) suelta();
  });
  addEventListener('keyup', (e) => {
    if (['Enter', 'OK', ' '].includes(e.key) || e.key.startsWith('Arrow')) suelta();
  });
  addEventListener('blur', suelta);
  return {
    title: LANG === 'es' ? 'La lengua de Mochi' : 'Mochi Swing',
    T,
    AJ,
    J,
    actualiza,
    pinta,
    pintaHud,
    arranca,
    portrait: portrait(),
    key(k, e) {
      if (e.repeat || J.modo !== 'juega') return;
      audio();
      if (tecla(k)) e.preventDefault();
    },
    get nivel() {
      return nivel;
    },
    get flag() {
      return 0;
    },
    stop() {
      if (J.modo === 'pasa') guarda('map', nivel + 1, 0);
      else guarda('map');
      session.oye = false;
    },
    resume() {
      J.modo = 'juega';
      dice({ s: T.niv + ' ' + nivel, b: nomS(nivel), t: 1.4, g: 0.8 });
      cv.focus({ preventScroll: true });
    },
    get test() {
      return PRUEBA;
    },
  };
};
