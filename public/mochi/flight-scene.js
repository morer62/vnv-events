'use strict';
window.MochiScene = ({
  $, cv, g, LANG, calma, datos, session, nota, ruido, son, ESC, escucha, rr, gr, rad,
  sp, S, bola, M, azar, ORDEN, musica, audio, friends, difficulty, settings,
}) => {
  const { AMIGOS, dice, clear, guarda, subeNivel, parada, gana1, letreros, pintaLetreros, portrait, corazones } = friends;
  const { dif, sabor, nomS } = difficulty;
  const T = {
    ...friends.T,
    ...(LANG === 'es'
      ? {
          casi: '¡Casi!',
          ya: '¡Arriba!',
          como: 'Toca el botón para subir',
          arr: '¡Sube!',
          boing: '¡BOING!',
          sigue: 'Desde la bandera',
          super: '¡Súper capa!',
        }
      : {
          casi: 'So close!',
          ya: 'Up!',
          como: 'Tap the button to go up',
          arr: 'Up!',
          boing: 'BOING!',
          sigue: 'Back to the flag',
          super: 'Super cape!',
        }),
  };
  const AJ = {
    porMundo: 4,
    get niveles() {
      return Math.ceil((datos.n + 80) / 20) * 20;
    },
    g: 9.5,
    toque: 4.3,
    sube: 6.2,
    baja: -4.6,
    r: 0.5, // cada toque empuja hacia arriba; varios seguidos suben más rápido
    vel: (n) => 3.3 + 2.6 * (1 - Math.exp(-n / 26)),
    hueco: (n) => 3.1 + 2.3 * Math.exp(-n / 11),
    aros: (n) => Math.min(24, 10 + n),
    corazones: 3,
    vozCada: 12,
    capaS: 4,
    capaVozS: 8,
    paradaCada: 5,
  };
  const SAB = [
      [3, '¡Fiesta de aros!', 'Ring party!', { aros: 8, ob: 0.2 }],
      [3, '¡Sube y baja!', 'Up and down!', { dy: 1.5 }],
      [4, '¡Cielo de nubes!', 'Cloudy sky!', { ob: 1 }],
      [6, '¡Viento a favor!', 'Tailwind!', { v: 1.15 }],
      [8, '¡Pasa por lo angostito!', 'Squeeze through!', { h: 0.86 }],
    ],
    GRAN = { v: 1.05, aros: 6, ob: 1 };
  difficulty.configure(SAB, GRAN);
  const cape = new Image();
  cape.src = document.body.dataset.base + 'art/cape.webp';
  const assets = cape.decode().catch(() => {});
  const hx = (c) => [1, 3, 5].map((i) => parseInt(c.substr(i, 2), 16)),
    mez = (a, b, k) => a.map((v, i) => v + (b[i] - v) * k),
    cs = (a) => `rgb(${a.map(Math.round)})`;
  let W,
    H,
    D,
    nivel = 1;

  function habla(p) {
    if (!session.mudo && settings.guide_voice !== false) session.speak(p);
  }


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

  const nubeC = (x, h, a, b, ojo, boca) => {
    const c = (X, Y, R) => {
      x.beginPath();
      x.arc(X, Y, R, 0, 7);
      x.fill();
    };
    for (const [f, k] of [
      ['#fff', 7],
      [a, 0],
    ]) {
      x.fillStyle = k ? f : gr(x, 0, 10, 0, h, a, b);
      c(70, h * 0.58, 46 + k);
      c(128, h * 0.42, 58 + k);
      c(190, h * 0.56, 48 + k);
      rr(x, 28 - k, h * 0.56 - k, 204 + k * 2, h * 0.32 + k * 2, 36 + k);
      x.fill();
    }
    for (const X of [104, 156]) {
      x.fillStyle = '#fff';
      x.beginPath();
      x.ellipse(X, h * 0.52, 14, ojo, 0, 0, 7);
      x.fill();
      x.fillStyle = '#2b2350';
      x.beginPath();
      x.arc(X, h * 0.54, 7, 0, 7);
      x.fill();
    }
    x.strokeStyle = '#2b2350';
    x.fillStyle = '#2b2350';
    x.lineWidth = 6;
    x.lineCap = 'round';
    x.beginPath();
    boca === 1 ? x.arc(130, h * 0.64, 12, 0.15, Math.PI - 0.15) : x.ellipse(130, h * 0.7, 10, 13, 0, 0, 7);
    boca === 1 ? x.stroke() : x.fill();
    x.fillStyle = '#ff8fb866';
    for (const X of [80, 180]) {
      x.beginPath();
      x.ellipse(X, h * 0.64, 12, 8, 0, 0, 7);
      x.fill();
    }
  };
  sp('nube1', 260, 190, (x, w, h) => nubeC(x, h, '#b79cf0', '#7a5fc4', 17, 1));
  sp('nube2', 260, 190, (x, w, h) => nubeC(x, h, '#ffd0e6', '#f07fb4', 24, 2));
  sp('globo', 170, 250, (x) => {
    x.strokeStyle = '#8a5a37';
    x.lineWidth = 4;
    for (const a of [52, 118]) {
      x.beginPath();
      x.moveTo(a, 150);
      x.lineTo(a === 52 ? 68 : 102, 196);
      x.stroke();
    }
    x.fillStyle = gr(x, 0, 10, 0, 170, '#ff9a8a', '#e5383b');
    x.beginPath();
    x.moveTo(85, 172);
    x.bezierCurveTo(10, 120, 4, 12, 85, 10);
    x.bezierCurveTo(166, 12, 160, 120, 85, 172);
    x.fill();
    x.save();
    x.clip();
    x.fillStyle = '#ffd84d';
    x.beginPath();
    x.ellipse(85, 90, 24, 88, 0, 0, 7);
    x.fill();
    x.restore();
    x.strokeStyle = '#fff';
    x.lineWidth = 6;
    x.beginPath();
    x.moveTo(85, 172);
    x.bezierCurveTo(10, 120, 4, 12, 85, 10);
    x.bezierCurveTo(166, 12, 160, 120, 85, 172);
    x.stroke();
    x.fillStyle = '#c08a5c';
    rr(x, 62, 194, 46, 40, 8);
    x.fill();
    x.strokeStyle = '#fff';
    x.stroke();
  });
  /* ============ NIVELES: primero el camino, después lo que estorba, siempre fuera del camino ============ */
  function crea(N, sem = 0) {
    const n = dif(N),
      sa = sabor(N),
      R = azar(N * 4703 + sem * 61 + 5),
      v = AJ.vel(n) * (sa.v || 1),
      h = Math.max(2.9, AJ.hueco(n) * (sa.h || 1)),
      L = { n: N, v, h, ob: [], ar: [], ck: [0], largo: 0 };
    let x = 9,
      y = 5;
    const NA = AJ.aros(n) + (sa.aros || 0);
    for (let i = 0; i < NA; i++) {
      const d = v * (1.05 + R() * 0.45) * (n < 4 ? 1.25 : 1),
        dy = (R() * 2 - 1) * Math.min(3.2, 0.9 + n * 0.16) * (sa.dy || 1) * (d / v);
      x += d;
      y = Math.max(2.1, Math.min(7.9, y + dy));
      if (Math.abs(y - (L.ar[i - 1]?.y ?? 5)) < 0.3) y += y > 5 ? -0.8 : 0.8;
      L.ar.push({ x, y });
      if (i > 0 && R() < (sa.ob ?? Math.min(0.95, 0.42 + n * 0.05))) {
        const k = R();
        const ar = (n > 1 && k < 0.45) || k < 0.2;
        if (ar || R() < 0.4)
          L.ob.push({
            x: x + (R() - 0.5) * 0.6,
            y: y + h / 2 + 1.05,
            t: R() < 0.6 ? 'nube1' : 'nube2',
            r: 0.92,
            f: R() * 6,
          });
        if (!ar || R() < 0.35 + n * 0.02)
          L.ob.push({
            x: x + (R() - 0.5) * 0.6,
            y: y - h / 2 - 1.15,
            t: R() < 0.45 ? 'globo' : 'nube1',
            r: 0.95,
            f: R() * 6,
          });
      }
      if (i === NA >> 1 || (NA > 16 && i === (NA >> 2) * 3)) {
        x += v * 0.6;
        L.ck.push(x);
        x += v * 0.4;
      }
    }
    L.ob = L.ob.filter((o) => o.y > 0.4 && o.y < 10.3);
    L.largo = x + v * 1.7;
    return L;
  }
  const PA = 1 / 120,
    toco = (s) => {
      s.vy = Math.min(AJ.sube, Math.max(s.vy, -0.6) + AJ.toque);
    };
  function fis(s, L) {
    s.x += L.v * PA;
    s.vy = Math.max(AJ.baja, s.vy - AJ.g * PA);
    s.y += s.vy * PA;
    s.ev = null;
    if (s.y < 0.75) {
      s.y = 0.75;
      s.vy = 3.6;
      s.ev = 'piso';
    }
    if (s.y > 9.5) {
      s.y = 9.5;
      s.vy = -1;
    }
  }
  const pega = (s, L) => {
    for (const o of L.ob)
      if (!o.k && Math.abs(o.x - s.x) < 1.6 && Math.hypot(o.x - s.x, (o.y - s.y) * 1.05) < o.r + AJ.r * 0.72)
        return o;
  };
  /* ¿hay camino sin chocar y con al menos 8 de cada 10 aros? */
  function camino(L) {
    let be = [{ s: { x: 0, y: 5, vy: 0 }, p: null, k: 0, t: 0, a: 0 }];
    for (let t = 0; be.length && t < 4000; t++) {
      const nx = [],
        vi = {};
      for (const e of be)
        for (const k of [0, 1]) {
          const s = { ...e.s };
          if (k) toco(s);
          let m = 0,
            a = e.a;
          for (let q = 0; q < 15 && !m; q++) {
            const x0 = s.x;
            fis(s, L);
            if (pega(s, L)) m = 1;
            for (const o of L.ar) if (o.x > x0 && o.x <= s.x && Math.abs(o.y - s.y) < 0.95) a++;
          }
          if (m) continue;
          const c = ((s.y * 3) | 0) + '|' + (s.vy | 0),
            z = { s, p: e, k, t, a };
          if (!vi[c] || vi[c].a < a) vi[c] = z;
        }
      be = Object.values(vi);
      const w = be.find((z) => z.s.x >= L.largo);
      if (w) {
        be.sort((p, q) => q.a - p.a);
        const z = be[0];
        if (z.a < L.ar.length * 0.8) return null;
        const r = [];
        for (let q = z; q.p; q = q.p) if (q.k) r.push(q.t * 15);
        return r.reverse();
      }
    }
    return null;
  }
  const hechos = {};
  function nivelDe(n) {
    for (let i = hechos[n] || 0; i < 40; i++) {
      const L = crea(n, i),
        s = camino(L);
      if (s) {
        hechos[n] = i;
        L.sol = s;
        return L;
      }
    }
    const L = crea(1, 0);
    L.sol = camino(L) || [];
    return L;
  }
  /* ============ JUEGO ============ */
  const J = {
    modo: 'menu',
    t: 0,
    s: null,
    vida: 3,
    inm: 0,
    pide: 0,
    ca: 0,
    capa: 0,
    muere: 0,
    pasa: 0,
    sac: 0,
    ck: 0,
    gi: 0,
    aro: 0,
    hie: 0,
    n: 0,
    li: 0,
  };
  let L = null,
    par = [],
    on = [],
    cielo = null;
  function lanza(x) {
    J.s = { x, y: 5, vy: 0 };
    J.n = 0;
    J.li = 1.1;
  }
  function arranca(n) {
    session.reset();
    nivel = n;
    L = nivelDe(n);
    Object.assign(J, {
      modo: 'juega',
      vida: AJ.corazones,
      inm: 0,
      pide: 0,
      ca: 0,
      capa: 0,
      muere: 0,
      pasa: 0,
      sac: 0,
      ck: 0,
      gi: 0,
      aro: 0,
      hie: 0,
      ac: 0,
    });
    if (session.restoring && L.ck[datos.checkpoint]) J.ck = datos.checkpoint;
    lanza(L.ck[J.ck]);
    par = [];
    on = [];
    clear();
    dice({ s: T.niv + ' ' + n, b: n < 3 ? T.como : nomS(n), t: 1.9, g: 0.8 });
    cierra();
  }
  function cierra() {
    session.oye = false;
    document.body.classList.remove('menu');
    for (const i of ['menu', 'fin', 'pide', 'ropa']) $(i).classList.remove('on');
    pintaHud();
    cv.focus({ preventScroll: true });
  }
  const chispa = (x, y, n, c) => {
    for (let i = 0; i < n; i++)
      par.push({
        x,
        y,
        vx: (Math.random() - 0.5) * 8,
        vy: (Math.random() - 0.3) * 7,
        t: 0.65,
        c: Array.isArray(c) ? c[i % c.length] : c,
        r: 0.07 + Math.random() * 0.1,
        e: Math.random() < 0.4,
      });
  };
  function sube() {
    if (J.modo !== 'juega') return;
    J.li = 0;
    toco(J.s);
    J.ala = 0.18;
    nota(420 + J.s.y * 45, 0.09, 0.1, 'sine', 0, session.mas, 560 + J.s.y * 55);
    chispa(J.s.x - 0.4, J.s.y - 0.4, 2, '#ffffffd0');
    bot.classList.add('on');
    clearTimeout(bot.q);
    bot.q = setTimeout(() => bot.classList.remove('on'), 90);
  }
  /* el choque es un rebote chistoso, no un castigo */
  function boing(o) {
    const s = J.s;
    o.k = 0.001;
    o.d = Math.sign(o.y - s.y) || 1;
    son.muelle();
    nota(180, 0.25, 0.2, 'triangle', 0.05, session.mas, 700);
    J.sac = 0.12;
    chispa((o.x + s.x) / 2, (o.y + s.y) / 2, 16, ['#ffd84d', '#fff', '#ff8fc4', '#7ee0ff']);
    on.push({ x: (o.x + s.x) / 2, y: (o.y + s.y) / 2, t: 0 });
    if (J.capa > 0) {
      gana1();
      return;
    }
    J.vida--;
    J.gi = 0.8;
    J.inm = 1.6;
    J.hie = 0.1;
    s.vy = o.d > 0 ? -2.5 : 4;
    if (J.vida <= 0) {
      J.modo = 'muere';
      J.muere = 1.7;
      dice({ s: T.casi, b: T.sigue, t: 1.6, g: 0.9, c: '#bfe0ff' });
    } else dice({ s: T.boing, t: 0.8, g: 0.75, c: '#ffd84d' });
  }
  function actualiza(dt) {
    J.t += dt;
    musica();
    letreros(dt);
    if (J.hie > 0) {
      J.hie -= dt;
      return;
    }
    J.sac = Math.max(0, J.sac - dt);
    J.inm = Math.max(0, J.inm - dt);
    J.gi = Math.max(0, J.gi - dt);
    J.ala = Math.max(0, (J.ala || 0) - dt);
    J.capa = Math.max(0, J.capa - dt);
    for (const p of par) {
      p.t -= dt;
      p.x += p.vx * dt;
      p.y += p.vy * dt;
      p.vy -= 9 * dt;
    }
    par = par.filter((p) => p.t > 0);
    for (const o of on) o.t += dt;
    on = on.filter((o) => o.t < 0.5);
    const s = J.s;
    if (!L) return;
    for (const o of L.ob) if (o.k) o.k += dt;
    if (J.pide > 0) {
      J.pide -= dt;
      const v = escucha();
      if (v || J.pide <= 0) {
        J.pide = 0;
        session.oye = false;
        $('pide').classList.remove('on');
        J.capa = v ? AJ.capaVozS : AJ.capaS;
        son.turbo && son.turbo();
        dice({ s: T.super, t: 1, g: 0.6, c: '#ff8a7a' });
      }
    } else escucha();
    if (J.modo === 'muere') {
      s.y += (5 - s.y) * dt * 2;
      if ((J.muere -= dt) <= 0) {
        J.vida = AJ.corazones;
        J.modo = 'juega';
        J.inm = 1.5;
        for (const o of L.ob) o.k = 0;
        lanza(J.ck ? L.ck[J.ck] : 0);
      }
      pintaHud();
      return;
    }
    if (!/juega|pasa/.test(J.modo)) return;
    J.ac = Math.min(0.05, (J.ac || 0) + dt);
    while (J.ac >= PA - 1e-9) {
      J.ac -= PA;
      const x0 = s.x;
      if (J.li > 0) {
        J.li -= PA;
        s.x += L.v * PA * 0.5;
        s.y = 5 + Math.sin(J.t * 4) * 0.15;
        continue;
      }
      J.n++;
      if (J.modo === 'pasa') {
        s.x += L.v * PA * 1.6;
        s.y += (5.5 + Math.sin(J.t * 9) * 1.5 - s.y) * 0.03;
        continue;
      }
      fis(s, L);
      if (s.ev === 'piso') {
        nota(150, 0.14, 0.12, 'sine', 0, session.mas, 300);
        chispa(s.x, 0.3, 5, ['#8fe07a', '#fff']);
      }
      for (const o of L.ar)
        if (
          !o.ok &&
          (J.capa > 0 ? Math.abs(o.x - s.x) < 1.5 : o.x > x0 && o.x <= s.x && Math.abs(o.y - s.y) < 1)
        ) {
          o.ok = 1;
          J.aro++;
          gana1();
          son.estrella();
          nota(523 * Math.pow(2, [0, 2, 4, 7, 9][J.aro % 5] / 12), 0.2, 0.12, 'triangle');
          chispa(o.x, o.y, 8, ['#ffd84d', '#fff']);
          if (++J.ca >= AJ.vozCada && !J.pide && J.capa <= 0) {
            J.ca = 0;
            J.pide = session.mic ? 2.6 : 1.2;
            session.oye = !!session.mic;
            $('pide').classList.add('on');
          }
        }
      if (J.inm <= 0 || J.capa > 0) {
        const o = pega(s, L);
        if (o) {
          boing(o);
          if (J.modo !== 'juega' || J.hie > 0) break;
        }
      }
    }
    if (J.modo === 'juega') {
      while (J.ck + 1 < L.ck.length && s.x >= L.ck[J.ck + 1]) {
        J.ck++;
        son.bandera();
        guarda();
        chispa(s.x, s.y, 10, ['#7ee0ff', '#fff']);
        if (J.vida < AJ.corazones) J.vida++;
      }
      if (s.x >= L.largo) {
        J.modo = 'pasa';
        J.pasa = 2.6;
        J.pide = 0;
        session.oye = false;
        $('pide').classList.remove('on');
        J.capa = 0;
        subeNivel();
      }
    } else if (J.modo === 'pasa') {
      if (Math.random() < 0.5) chispa(s.x - 0.5, s.y, 1, ['#ff5a6e', '#ffd84d', '#5fd84f', '#4a8dff']);
      if ((J.pasa -= dt) <= 0) {
        nivel++;
        L = nivelDe(nivel);
        J.aro = 0;
        J.ck = 0;
        J.vida = AJ.corazones;
        J.modo = 'juega';
        lanza(0);
        dice({ s: T.niv + ' ' + nivel, b: nomS(nivel), t: 1.1, g: 0.8 });
        if ((nivel - 1) % AJ.paradaCada === 0) {
          J.modo = 'parada';
          clear();
          parada();
        }
      }
    }
    pintaHud();
  }
  /* ============ PINTAR ============ */
  function talla() {
    D = Math.min(devicePixelRatio || 1, 1.75);
    W = cv.width = (innerWidth * D) | 0;
    H = cv.height = (innerHeight * D) | 0;
  }
  addEventListener('resize', talla);
  talla();
  const SU = [
    ['#8edc78', '#5fb35a'],
    ['#ffe39a', '#dfae62'],
    ['#ffffff', '#b5d2ec'],
    ['#ff9cc8', '#d9609a'],
    ['#454ca0', '#272b63'],
  ];
  function pinta(dt) {
    if (!L) return;
    const w = (((nivel - 1) / AJ.porMundo) | 0) % 5,
      m = M[ORDEN[w]],
      s = J.s,
      ve = W < H,
      arr = (ve ? 118 : 88) * D,
      su = ve ? H * 0.76 : H * 0.9,
      u = (su - arr) / 10,
      fx = ve ? 0.2 : 0.24,
      cx = s.x - (W / u) * fx,
      X = (x) => (x - cx) * u,
      Y = (y) => su - y * u,
      q = m.c.map(hx).concat(m.mon.map(hx));
    cielo = q;
    const sa = calma ? 0 : J.sac * u * 0.5;
    g.setTransform(1, 0, 0, 1, (Math.random() - 0.5) * sa, (Math.random() - 0.5) * sa);
    fondoMundo(m, s.x + nivel * 30, u, su, su);
    g.fillStyle = gr(g, 0, su, 0, H, ...SU[w]);
    g.fillRect(-30, su, W + 60, H - su + 60);
    g.fillStyle = '#ffffff60';
    g.fillRect(-30, su, W + 60, u * 0.08);
    const an = (o) => {
      const x = X(o.x);
      return x > -u * 3 && x < W + u * 3;
    };
    for (let i = 1; i < L.ck.length; i++) {
      const x = X(L.ck[i]);
      if (x < -u * 3 || x > W + u) continue;
      const k = J.ck >= i;
      g.fillStyle = '#fff';
      g.fillRect(x - u * 0.06, Y(3.4), u * 0.12, u * 3.4);
      g.fillStyle = k ? '#ffc21f' : '#e5383b';
      g.beginPath();
      g.moveTo(x, Y(3.4));
      g.lineTo(x + u * 1.3, Y(2.95) + Math.sin(J.t * 6) * u * 0.06);
      g.lineTo(x, Y(2.5));
      g.fill();
    }
    {
      const x = X(L.largo),
        R = ['#ff5a6e', '#ff9f3f', '#ffd84d', '#5fd84f', '#4a8dff', '#8b5cf6'];
      if (x > -u * 8 && x < W + u * 8)
        R.forEach((c, k) => {
          g.strokeStyle = c;
          g.lineWidth = u * 0.4;
          g.beginPath();
          g.arc(x, su, u * (7 - k * 0.39), Math.PI, 0);
          g.stroke();
        });
    }
    const aro = (o, tras) => {
      const x = X(o.x),
        y = Y(o.y);
      if (o.ok) return;
      g.save();
      g.translate(x, y);
      g.scale(0.42, 1);
      g.lineWidth = u * 0.26;
      for (const [c, k] of [
        ['#d98900', 1.06],
        ['#ffd23f', 1],
      ]) {
        g.strokeStyle = c;
        g.beginPath();
        g.arc(0, 0, u * 0.98 * k, tras ? Math.PI / 2 : -Math.PI / 2, tras ? Math.PI * 1.5 : Math.PI / 2);
        g.stroke();
      }
      g.restore();
      if (tras) g.drawImage(S.estrella, x - u * 0.24, y - u * 0.24, u * 0.48, u * 0.48);
    };
    for (const o of L.ar) if (an(o)) aro(o, 1);
    for (const o of L.ob) {
      if (!an(o) || o.k > 1) continue;
      const im = S[o.t],
        wd = u * (o.t === 'globo' ? 1.75 : 2.5),
        h = (wd * im.height) / im.width,
        k = o.k || 0;
      g.save();
      g.globalAlpha = k ? Math.max(0, 1 - k) : 1;
      g.translate(
        X(o.x) + k * u * 4,
        Y(o.y + (k ? o.d * Math.sin(k * 3) * 2 : Math.sin(J.t * 1.6 + o.f) * 0.08)),
      );
      g.rotate(k * 7);
      const z = k ? 1 + Math.sin(k * 20) * 0.15 : 1 + Math.sin(J.t * 2 + o.f) * 0.02;
      g.scale(z, 2 - z);
      g.drawImage(im, -wd / 2, -h * (o.t === 'globo' ? 0.4 : 0.52), wd, h);
      g.restore();
    }
    for (const o of on) {
      const k = o.t / 0.5,
        r = u * (1 + k * 1.2);
      g.save();
      g.translate(X(o.x), Y(o.y));
      g.rotate(k);
      g.globalAlpha = 1 - k;
      g.fillStyle = '#ffd84d';
      g.strokeStyle = '#fff';
      g.lineWidth = u * 0.12;
      g.beginPath();
      for (let i = 0; i < 18; i++) {
        const a = (i * Math.PI) / 9,
          R = i % 2 ? r * 0.55 : r;
        g.lineTo(Math.cos(a) * R, Math.sin(a) * R);
      }
      g.closePath();
      g.fill();
      g.stroke();
      g.restore();
    }
    /* el amigo siempre está en el mismo sitio de la pantalla: solo sube y baja */
    {
      const x = X(s.x),
        y = Y(s.y),
        e = u * 2.15,
        gi = J.gi > 0 ? (1 - J.gi / 0.8) * Math.PI * 2 : 0,
        su_ = J.capa > 0;
      if (!(J.inm > 0 && J.gi <= 0 && ((J.t * 12) | 0) % 2)) {
        g.save();
        g.translate(x, y);
        if (su_) {
          g.fillStyle = '#ffd84d55';
          g.beginPath();
          g.arc(0, 0, u * (1.15 + Math.sin(J.t * 14) * 0.08), 0, 7);
          g.fill();
        }
        g.rotate(gi + Math.max(-0.42, Math.min(0.35, -(s.vy || 0) * 0.065)));
        const f = Math.sin(J.t * 16) * 0.12 + (J.ala > 0 ? -0.25 : 0);
        g.fillStyle = gr(g, 0, -u * 0.6, 0, u * 0.6, '#ff6a62', '#c41f2c');
        g.beginPath();
        g.moveTo(u * 0.1, -u * 0.36);
        g.bezierCurveTo(-u * 0.7, -u * (0.75 + f), -u * 1.1, -u * (0.45 - f), -u * 1.75, -u * (0.35 + f * 2));
        g.lineTo(-u * 1.55, u * (0.05 + f));
        g.lineTo(-u * 1.8, u * (0.38 - f));
        g.bezierCurveTo(-u * 1.05, u * (0.35 + f), -u * 0.6, u * 0.5, u * 0.1, u * 0.4);
        g.fill();
        const c = AMIGOS[datos.k];
        const bz = (a, b, r) => bola(g, a, b, r, c[1], c[2], c[3]);
        bz(-u * 0.42, u * 0.5, u * 0.16);
        bz(-u * 0.12, u * 0.58, u * 0.16);
        const z = J.gi > 0 ? 1 + Math.sin(J.gi * 22) * 0.14 : J.ala > 0 ? 1.06 : 1;
        g.scale(z, 2 - z);
        if (datos.k === 0 && cape.naturalWidth) {
          const size = u * 3.05;
          g.drawImage(cape, -size * 0.65, -size * 0.5, size, size);
        } else {
          g.drawImage(S['o' + datos.k], -e / 2, -e * 0.56, e, e);
        }
        bz(u * 0.72, u * (0.2 - (J.ala > 0 ? 0.18 : 0)), u * 0.17);
        g.restore();
        if (J.gi > 0)
          for (let i = 0; i < 3; i++) {
            const a = J.t * 7 + i * 2.1;
            g.drawImage(
              S.estrella,
              x + Math.cos(a) * u * 0.9 - u * 0.18,
              y - u * 1.05 + Math.sin(a) * u * 0.22 - u * 0.18,
              u * 0.36,
              u * 0.36,
            );
          }
      }
    }
    for (const o of L.ar) if (an(o)) aro(o, 0);
    for (const p of par) {
      g.globalAlpha = Math.min(1, p.t * 3);
      if (p.e) g.drawImage(S.estrella, X(p.x) - p.r * u * 2, Y(p.y) - p.r * u * 2, p.r * u * 4, p.r * u * 4);
      else {
        g.fillStyle = p.c;
        g.beginPath();
        g.arc(X(p.x), Y(p.y), p.r * u, 0, 7);
        g.fill();
      }
    }
    g.globalAlpha = 1;
    corazones(J.vida, AJ.corazones);
    if (J.capa > 0) {
      g.fillStyle = '#ffffffc0';
      g.fillRect(X(s.x) - u * 0.7, Y(s.y + 1.5), u * 1.4, u * 0.14);
      g.fillStyle = '#e5383b';
      g.fillRect(X(s.x) - u * 0.7, Y(s.y + 1.5), u * 1.4 * Math.min(1, J.capa / AJ.capaVozS), u * 0.14);
    }
    pintaLetreros(H * (ve ? 0.3 : 0.34));
  }
  let hA = '';
  function pintaHud() {
    if (!L) return;
    const p = J.modo === 'pasa' ? 100 : Math.max(0, Math.min(100, (J.s.x / L.largo) * 100)),
      s = (p | 0) + '|' + datos.s + nivel;
    if (s === hA) return;
    hA = s;
    $('barra').style.width = p + '%';
    $('mon').textContent = datos.s;
    $('lugar').textContent = nivel;
    $('luego').textContent = nivel + 1;
  }
  const toca = () => sube(),
    suelta = () => {},
    desliza = () => {},
    tecla = (k) => {
      if (k === ' ' || k === 'Enter' || k === 'ArrowUp') {
        sube();
        return true;
      }
    };
  document.body.insertAdjacentHTML(
    'beforeend',
    `<button class="sube" tabindex="-1"><svg viewBox="0 0 64 64" fill="none" stroke="#fff" stroke-width="9" stroke-linecap="round" stroke-linejoin="round"><path d="M14 32 32 14l18 18M32 16v36"/></svg>${T.arr}</button>`,
  );
  cv.addEventListener('pointerdown', (e) => {
    e.preventDefault();
    audio();
    sube();
  });
  const bot = document.querySelector('.sube');
  bot.addEventListener('pointerdown', (e) => {
    e.preventDefault();
    audio();
    sube();
  });
  const PRUEBA = {
    get L() {
      return L;
    },
    nivelDe,
    toco,
    fis,
    pega,
  };
  return {
    title: LANG === 'es' ? 'Vuelo de Mochi' : 'Mochi Flies',
    assets,
    T,
    AJ,
    J,
    actualiza,
    pinta,
    pintaHud,
    arranca,
    portrait: portrait(),
    key(k, e) {
      if (!e.repeat && tecla(k)) {
        audio();
        e.preventDefault();
      }
    },
    get nivel() {
      return nivel;
    },
    get flag() {
      return J.ck || 0;
    },
    stop() {
      if (J.modo === 'pasa') guarda('map', nivel + 1, 0);
      else guarda('map');
      session.oye = false;
    },
    resume() {
      J.modo = 'juega';
      dice({ s: T.niv + ' ' + nivel, b: nomS(nivel), t: 1.2, g: 0.9 });
      cv.focus({ preventScroll: true });
    },
    get test() {
      return PRUEBA;
    },
  };
};
