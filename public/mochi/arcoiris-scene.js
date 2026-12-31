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
          w: ['Blanco','Durazno','Menta','Rosa','Noche'],
          casi: '¡Casi!',
          ya: '¡Color!',
          uy: '¡Uy!',
          plaf: '¡PLAF!',
          atras: '¡No te quedes atrás!',
          arco: '¡Lluvia de color!',
        }
      : {
          w: ['White','Peach','Mint','Pink','Night'],
          casi: 'So close!',
          ya: 'Color!',
          uy: 'Oops!',
          plaf: 'SPLAT!',
          atras: 'Keep up!',
          arco: 'Color rain!',
        }),
  };
  const AJ = {
    porMundo: 4,
    get niveles() {
      return Math.ceil((datos.n + 80) / 20) * 20;
    },
    g: 55,
    salta: 21,
    rebote: 0.52,
    alcanza: 1.3,
    r: 0.27,
    vel: (n) => 5.2 + 2.6 * (1 - Math.exp(-n / 28)),
    trozos: (n) => 7 + Math.min(11, Math.floor(n * 0.5)),
    vozCada: 20,
    premioVoz: 10,
    brilloS: 6,
    paradaCada: 5,
  };
  const SAB = [
      [3, '¡Islas en el cielo!', 'Islands in the sky!', { op: ['islas'] }],
      [3, '¡Escaleras de color!', 'Color stairs!', { op: ['escalera', 'bajada'] }],
      [4, '¡Cajitas saltarinas!', 'Bouncy boxes!', { op: ['cajas'] }],
      [6, '¡Por el túnel!', 'Into the tunnel!', { op: ['tunel', 'puerta'] }],
      [7, '¡Muros altos!', 'Tall walls!', { op: ['muro', 'pisos'] }],
      [8, '¡A toda velocidad!', 'Full speed!', { v: 1.12 }],
    ],
    GRAN = { v: 1.05, largo: 1.25 };
  difficulty.configure(SAB, GRAN);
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


  const RA = ['#ff4d5e', '#ff8f4f', '#ffd62e', '#5fd84f', '#4a8dff', '#5a2fe6', '#a531ee'],
    GRIS = ['#c3c4df', '#e0c9c0', '#bcd6cf', '#dcc2dc', '#454a7d'];
  const FON = [
    ['#ffffff', '#e4e5fa'],
    ['#fffdf8', '#ffe9d8'],
    ['#fbfffd', '#dcf3ea'],
    ['#fffaff', '#fbe1f3'],
    ['#1a1c48', '#0d0e2a'],
  ];
  RA.forEach((c, i) =>
    sp('bl' + i, 150, [120, 210, 150, 90, 180, 130, 160][i], (x, w, h) => {
      x.fillStyle = c;
      rr(x, 8, 8, 134, h - 8, 12);
      x.fill();
      x.fillStyle = '#ffffff50';
      rr(x, 18, 16, 114, 12, 6);
      x.fill();
    }),
  );
  FON.forEach((f, w) => {
    const m = M[ORDEN[w]];
    m.c = [f[0], f[1], f[1]];
    m.a = f[1];
    m.b = w === 4 ? f[1] : f[0];
    m.p = [0, 1, 2, 3].map((i) => 'bl' + ((w + i * 2) % 7));
  });
  /* canciones populares de siempre: cada bloque nuevo toca la nota siguiente */
  const CAN = [
    '0 0 7 7 9 9 7 5 5 4 4 2 2 0 7 7 5 5 4 4 2 7 7 5 5 4 4 2 0 0 7 7 9 9 7 5 5 4 4 2 2 0',
    '4 4 5 7 7 5 4 2 0 0 2 4 4 2 2 4 4 5 7 7 5 4 2 0 0 2 4 2 0 0',
    '0 2 4 0 0 2 4 0 4 5 7 4 5 7 7 9 7 5 4 0 7 9 7 5 4 0 0 -5 0 0 -5 0',
    '7 9 7 5 4 5 7 2 4 5 4 5 7 7 9 7 5 4 5 7 2 7 4 0',
    '4 4 4 4 4 4 4 7 0 2 4 5 5 5 5 5 4 4 4 4 2 2 4 2 7 4 4 4 4 4 4 4 7 0 2 4 5 5 5 5 5 4 4 4 7 7 5 2 0',
  ].map((s) => s.split(' ').map(Number));
  /* ============ NIVELES INFINITOS ============ */
  function crea(N, sem = 0) {
    const n = dif(N),
      sa = sabor(N),
      R = azar(N * 7411 + sem * 53 + 3),
      v = AJ.vel(n) * (sa.v || 1),
      al = (v * 2 * AJ.salta) / AJ.g,
      L = { n: N, v, bl: [], ck: [0], largo: 0 },
      ent = (a, b) => a + ((R() * (b - a + 1)) | 0),
      az = (a, b) => a + R() * (b - a);
    let x = 0,
      y = 0.9;
    const pon = (x, y, w, h) => {
        L.bl.push({ x, y, w, h });
      },
      fila = (x, y, k, h = 1.1, w = 2.2) => {
        for (let i = 0; i < k; i++) pon(x + i * w, y, w, h);
      },
      lim = (q) => Math.max(0.9, Math.min(5.3, q)),
      hu = (a = 0.42, b = 0.62) => al * az(a, b) * (n < 4 ? 0.85 : 1);
    const T_ = {
      piso() {
        x += hu(0.3, 0.5);
        y = lim(Math.min(y, 1.8));
        const w = az(6, 9);
        pon(x, y, w, y + 2);
        x += w;
      },
      escalera() {
        const k = ent(3, n < 12 ? 3 : 4),
          s = az(0.9, 1.3);
        y = 0.9;
        x += hu(0.25, 0.4);
        for (let i = 0; i < k; i++) {
          pon(x, y, 2.4, y + 2);
          x += 2.4;
          y += s;
        }
        y -= s;
      },
      islas() {
        const k = ent(2, n > 8 ? 4 : 3);
        for (let i = 0; i < k; i++) {
          x += hu();
          y = lim(y + az(-1.6, n < 7 ? 0.7 : 1.5));
          const c = n > 10 ? ent(1, 3) : ent(2, 3);
          fila(x, y, c);
          x += c * 2.2;
        }
      },
      tunel() {
        x += hu(0.25, 0.4);
        y = lim(Math.min(y, 2.6));
        const k = ent(3, 4),
          h = az(2.7, 3.2);
        fila(x, y, k);
        fila(x + 1.1, y + h + 1.1, n < 13 ? k - 2 : k - 1);
        x += k * 2.2;
      },
      bajada() {
        const y0 = y;
        if (y < 4) y = lim(y + 1.5);
        const k = Math.max(2, Math.min(ent(3, 5), Math.floor((y0 + 1.7) / 0.85)));
        x += hu(0.3, 0.45);
        const w = n > 12 ? 1.3 : 1.7;
        y = Math.max(y, k * 0.85);
        for (let i = 0; i < k; i++) {
          pon(x, y, w, 0.7);
          x += w + az(0.8, 1.2);
          y -= 0.85;
        }
        y += 0.85;
        y = lim(y);
        x -= 0.3;
      },
      cajas() {
        const k = ent(2, 3);
        for (let i = 0; i < k; i++) {
          x += hu(0.4, 0.58);
          y = lim(y + az(-1.3, 1.3));
          pon(x, y, 2.2, 2.2);
          x += 2.2;
        }
      },
      muro() {
        x += hu(0.25, 0.4);
        y = lim(Math.min(y, 2));
        const a = az(3, 4),
          b = az(3.5, 4.5),
          h = n > 9 ? az(2, 4.3) : az(1.2, 2.2);
        pon(x, y, a, y + 2);
        pon(x + a, y + h, 1.2, y + h + 2);
        pon(x + a + 1.2, y, b, y + 2);
        x += a + 1.2 + b;
      },
      puerta() {
        x += hu(0.3, 0.45);
        y = lim(Math.min(y, 2.2));
        const w = 3;
        fila(x, y, 3, 1.1, w);
        pon(x + 4.6, 11, 0.8, 11 - (y + az(2.3, 2.8)));
        x += w * 3;
      },
      pisos() {
        x += hu(0.35, 0.5);
        y = lim(Math.min(y, 1.6));
        fila(x, y, 4);
        fila(x + 2.2, y + 3.3, n < 13 ? 2 : 3, 0.8);
        x += 8.8;
      },
    };
    pon(-12, 0.9, 24, 3);
    x = 12;
    const op = ['piso', 'escalera', 'islas', 'islas'];
    if (n > 1) op.push('tunel', 'cajas');
    if (n > 2) op.push('bajada', 'muro');
    if (n > 4) op.push('puerta', 'pisos', 'islas');
    if (n > 8) op.push('cajas', 'muro', 'bajada');
    let u = 'piso';
    const k = Math.round(AJ.trozos(n) * (sa.largo || 1));
    for (let i = 0; i < k; i++) {
      let q;
      if (i === 0) q = 'escalera';
      else {
        let z = 0;
        do q = sa.op && R() < 0.6 ? sa.op[(R() * sa.op.length) | 0] : op[(R() * op.length) | 0];
        while (q === u && z++ < 3);
      }
      u = q;
      if (i === Math.ceil(k / 2) || (k > 8 && (i === Math.ceil(k / 4) || i === Math.ceil(k * 0.75)))) {
        x += hu(0.3, 0.42);
        y = 0.9;
        L.ck.push(x + 1);
        pon(x, y, 10, 3);
        x += 10;
      }
      T_[q]();
    }
    x += hu(0.3, 0.42);
    pon(x, 0.9, 40, 3);
    L.largo = x + 6;
    L.bl.sort((a, b) => a.x - b.x);
    return L;
  }
  /* física: la misma para jugar y para comprobar que cada nivel se puede ganar */
  const PA = 1 / 120;
  const LV = 3.6; // atraso permitido al comprobar niveles; en pantalla siempre hay un poquito session.mas
  const nace = (L, x) => ({ at: 0, lim: LV, x: x + 1.5, y: 9.8, vy: -4, co: 0, ja: 0, i: 0, su: false });
  function fis(s, L, ex) {
    const r = AJ.r,
      B = L.bl;
    s.ev = null;
    s.b = null;
    s.co = Math.max(0, s.co - PA);
    s.ja = Math.max(0, s.ja - PA);
    while (s.i < B.length && B[s.i].x + B[s.i].w < s.x - 14) s.i++;
    const x0 = s.x;
    let nx = s.x + L.v * (s.at > 0.03 ? AJ.alcanza : 1) * PA,
      pa = 0;
    const ve = (f) => {
      for (let k = s.i; k < B.length && B[k].x < s.x + 2; k++) f(B[k]);
      if (B[0].w > 20) f(B[0]);
      if (ex) f(ex);
    };
    ve((b) => {
      if (nx + r > b.x && s.x + r <= b.x + 0.001 && s.y - r < b.y - 0.001 && s.y + r > b.y - b.h) {
        if (b.y - (s.y - r) < 0.3 && s.vy <= 0) {
          s.y = b.y + r;
          return;
        }
        nx = b.x - r;
        pa = b;
      }
    });
    s.x = nx;
    s.at = Math.max(0, s.at + L.v * PA - (nx - x0));
    if (pa) {
      s.co = 0.1;
      s.b = pa;
      s.ev = 'pared';
      if (s.vy < -4.5) s.vy = -4.5;
    }
    s.vy = Math.max(-24, s.vy - AJ.g * PA);
    let ny = s.y + s.vy * PA,
      to = null,
      ar = null;
    ve((b) => {
      if (s.x + r > b.x + 0.001 && s.x - r < b.x + b.w - 0.001) {
        if (
          s.vy <= 0 &&
          s.y - r >= b.y - 0.02 &&
          ny - r <= b.y &&
          (!to || b.y > to.y || (b.y === to.y && s.x >= b.x))
        )
          to = b;
        else if (s.vy > 0 && s.y + r <= b.y - b.h + 0.02 && ny + r >= b.y - b.h) ar = b;
      }
    });
    if (to) {
      ny = to.y + r;
      s.b = to;
      s.ev = s.su ? 'rueda' : 'piso';
      s.fu = -s.vy;
      if (s.vy < -4) {
        s.vy *= -AJ.rebote;
        s.su = false;
      } else {
        s.vy = 0;
        s.su = true;
      }
      s.co = 0.1;
    } else {
      if (ar) {
        ny = ar.y - ar.h - r;
        s.vy *= -0.6;
        s.b = ar;
        s.ev = 'techo';
      }
      s.su = false;
    }
    s.y = ny;
    if (s.ja > 0 && s.co > 0) {
      s.vy = AJ.salta;
      s.co = s.ja = 0;
      s.su = false;
      s.sa = 1;
    } else s.sa = 0;
    s.ap = s.at > s.lim;
    return s.ap || s.y < -1.2;
  }
  const pulsa = (s) => {
    s.ja = 0.13;
  };
  /* ¿desde aquí se puede seguir al menos 6 casillas más? */
  function sigueV(s, L) {
    const v = new Set(),
      st = [s];
    let c = 0;
    while (st.length && c++ < 140) {
      const e = st.pop();
      if (e.x - s.x > 6) return true;
      const h = ((e.x * 2) | 0) + '|' + ((e.y * 2) | 0) + '|' + ((e.vy / 4) | 0) + (e.at | 0);
      if (v.has(h)) continue;
      v.add(h);
      for (const k of [0, 1]) {
        if (k && e.co <= 0 && e.vy > -3) continue;
        const z = { ...e };
        if (k) pulsa(z);
        let f = false;
        for (let q = 0; q < 14 && !f; q++) f = fis(z, L);
        if (!f) st.push(z);
      }
    }
    return false;
  }
  /* margen justo: si el niño toca un poquito tarde, el salto igual sirve */
  const TARDE = (n) => (n < 13 ? 19 : n < 25 ? 15 : 11);
  function holgado(s, L) {
    const z = { ...s };
    for (let q = 0; q < TARDE(L.n); q++) if (fis(z, L)) return false;
    pulsa(z);
    return sigueV(z, L);
  }
  /* busca un camino tocando solo cada doceavo de segundo: si existe, hay margen de sobra */
  function camino(L, ck = 0) {
    const v = new Set(),
      st = [{ s: nace(L, L.ck[ck]), p: null, k: 0, t: 0 }];
    let c = 0;
    while (st.length && c++ < 60000) {
      const e = st.pop();
      if (e.s.x >= L.largo) {
        const r = [];
        for (let q = e; q; q = q.p) if (q.k) r.push(q.t - 10);
        return r.reverse();
      }
      const h =
        ((e.s.x * 3) | 0) +
        '|' +
        ((e.s.y * 4) | 0) +
        '|' +
        ((e.s.vy / 2) | 0) +
        (e.s.co > 0 ? 'c' : '') +
        ((e.s.at * 1.5) | 0);
      if (v.has(h)) continue;
      v.add(h);
      for (const k of !ck && e.s.x < 9 ? [0] : [1, 0]) {
        if (k && ((e.s.co <= 0 && e.s.vy > -3) || !holgado(e.s, L))) continue;
        const s = { ...e.s };
        if (k) pulsa(s);
        let m = false;
        for (let q = 0; q < 10 && !m; q++) m = fis(s, L);
        if (!m) st.push({ s, p: e, k, t: e.t + 10 });
      }
    }
    return null;
  }
  const hechos = {};
  function nivelDe(n) {
    for (let i = hechos[n] || 0; i < 60; i++) {
      const L = crea(n, i),
        s = camino(L);
      if (s && s.length > 3 && L.ck.every((_, q) => !q || camino(L, q))) {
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
    pide: 0,
    ca: 0,
    muere: 0,
    pasa: 0,
    sac: 0,
    ck: 0,
    no: 0,
    brillo: 0,
    n: 0,
    ti: 0,
  };
  let L = null,
    par = [],
    cola = [],
    on = [],
    cam = 0;
  /* cada nivel tiene su propio color del arcoíris: rojo, anaranjado, amarillo, verde, azul, añil, morado y vuelve a empezar */
  const colorNivel = () => RA[(nivel - 1) % 7];
  function lanza(ck = 0) {
    J.s = nace(L, L.ck[ck]);
    J.ck = ck;
    J.n = 0;
    cola = [];
    J.modo = 'juega';
    J.listo = 0;
  }
  function arranca(n) {
    session.reset();
    nivel = n;
    L = nivelDe(n);
    Object.assign(J, { pide: 0, ca: 0, muere: 0, pasa: 0, sac: 0, no: 0, brillo: 0, ac: 0, fa: 0 });
    par = [];
    clear();
    on = [];
    lanza(session.restoring && L.ck[datos.checkpoint] ? datos.checkpoint : 0);
    cam = J.s.x;
    dice({ s: T.niv + ' ' + n, b: nomS(n), t: 1.2, g: 0.8 });
    cierra();
  }
  function cierra() {
    session.oye = false;
    document.body.classList.remove('menu');
    for (const i of ['menu', 'fin', 'pide', 'ropa']) $(i).classList.remove('on');
    pintaHud();
    cv.focus({ preventScroll: true });
  }
  const color = () => (((J.t * 7) | 0) + nivel * 3) % 7,
    chispa = (x, y, n, c) => {
      for (let i = 0; i < n; i++)
        par.push({
          x,
          y,
          vx: (Math.random() - 0.5) * 9,
          vy: Math.random() * 8 - 1,
          t: 0.6,
          c: c || RA[i % 7],
          r: 0.06 + Math.random() * 0.1,
        });
    },
    hz = (s) => 261.6 * Math.pow(2, s / 12);
  function toquen(b, s, ev) {
    const nu = b.c === undefined;
    if (nu) {
      b.c = color();
      b.t0 = J.t;
      gana1();
      const k = CAN[(((nivel - 1) / AJ.porMundo) | 0) % 5],
        h = hz(k[J.no++ % k.length]);
      nota(h, 0.5, 0.2, 'triangle');
      nota(h * 2, 0.3, 0.07);
      nota(h / 2, 0.4, 0.08);
      chispa(s.x, s.y, 6, RA[b.c]);
      on.push({ x: s.x, y: s.y, t: 0, c: RA[b.c] });
      if (++J.ca >= AJ.vozCada && !J.pide && J.brillo <= 0 && J.modo === 'juega') {
        J.ca = 0;
        J.pide = session.mic ? 2.6 : 1.2;
        session.oye = !!session.mic;
        $('pide').classList.add('on');
      }
    } else if (ev !== 'rueda' && ev !== 'pared' && s.fu > 5) nota(hz(-12), 0.12, 0.09, 'triangle');
  }
  function actualiza(dt) {
    J.t += dt;
    letreros(dt);
    J.sac = Math.max(0, J.sac - dt);
    for (const p of par) {
      p.t -= dt;
      p.x += p.vx * dt;
      p.y += p.vy * dt;
      p.vy -= 18 * dt;
    }
    par = par.filter((p) => p.t > 0);
    for (const o of on) o.t += dt;
    on = on.filter((o) => o.t < 0.6);
    if (J.pide > 0) {
      J.pide -= dt;
      const v = escucha();
      if (v || J.pide <= 0) {
        J.pide = 0;
        session.oye = false;
        $('pide').classList.remove('on');
        if (v) {
          J.brillo = AJ.brilloS;
          gana1(AJ.premioVoz);
          son.turbo && son.turbo();
          chispa(J.s.x, J.s.y, 30);
          dice({ s: T.arco, b: '+' + AJ.premioVoz, t: 1.1, g: 0.6, c: '#ffd62e' });
        }
      }
    } else escucha();
    if (J.modo === 'muere') {
      if ((J.muere -= dt) <= 0) lanza(J.ck);
      pintaHud();
      return;
    }
    if (!/juega|pasa/.test(J.modo)) return;
    const s = J.s;
    J.brillo = Math.max(0, J.brillo - dt);
    J.ac = Math.min(0.05, (J.ac || 0) + dt);
    while (J.ac >= PA - 1e-9) {
      J.ac -= PA;
      J.n++;
      if (J.modo === 'pasa' && s.su && J.n % 20 === 0) pulsa(s);
      const cae = fis(s, L);
      if ((s.b && s.b !== J.ub) || s.ev === 'piso') if (s.b) toquen(s.b, s, s.ev);
      J.ub = s.b || J.ub;
      if (s.sa) {
        son.salto();
        chispa(s.x, s.y - 0.2, 4, '#ffffffd0');
      }
      if (J.n % 2 === 0) {
        cola.push({ x: s.x, y: s.y, c: color() });
        if (cola.length > 76) cola.shift();
      }
      if (cae) {
        J.modo = 'muere';
        J.muere = 0.85;
        J.sac = 0.2;
        if (s.ap) {
          J.muere = 1.05;
          son.golpe();
          chispa(s.x + 0.2, s.y, 30);
          dice({ s: T.plaf, b: T.atras, t: 1, g: 0.7, c: '#ff7a8a' });
          break;
        }
        son.burbuja();
        nota(220, 0.35, 0.16, 'sine', 0, session.mas, 90);
        chispa(s.x, 0.2, 26);
        dice({
          s: T.uy,
          b: Math.min(99, Math.floor((s.x / L.largo) * 100)) + ' %',
          t: 0.8,
          g: 0.7,
          c: '#ff7a8a',
        });
        break;
      }
    }
    if (J.modo === 'juega') {
      while (J.ck + 1 < L.ck.length && s.x >= L.ck[J.ck + 1]) {
        J.ck++;
        son.bandera();
        guarda();
        chispa(L.ck[J.ck], 2.4, 14);
      }
      if (s.x >= L.largo) {
        J.modo = 'pasa';
        J.pasa = 2.7;
        J.pide = 0;
        session.oye = false;
        $('pide').classList.remove('on');
        subeNivel();
        [0, 4, 7, 12, 16, 19, 24].forEach((f, i) => nota(hz(f), 0.4, 0.14, 'triangle', i * 0.09));
      }
    } else if (J.modo === 'pasa') {
      if (Math.random() < 0.5) chispa(s.x + (Math.random() - 0.5) * 8, 6 + Math.random() * 3, 2);
      if ((J.pasa -= dt) <= 0) {
        nivel++;
        L = nivelDe(nivel);
        J.no = 0;
        J.brillo = 0;
        on = [];
        par = [];
        lanza();
        cam = J.s.x;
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
    D = Math.min(devicePixelRatio || 1, 2);
    W = cv.width = (innerWidth * D) | 0;
    H = cv.height = (innerHeight * D) | 0;
  }
  addEventListener('resize', talla);
  talla();
  function pinta(dt) {
    const w = (((nivel - 1) / AJ.porMundo) | 0) % 5,
      s = J.s,
      ve = W < H,
      u = ve ? Math.min(W / 11, H / 12) : H / 9.8,
      base = ve ? H * 0.5 + u * 4.2 : H,
      vx = W / u;
    cam = s.x + s.at;
    const off = Math.max(vx * (ve ? 0.38 : 0.36), 3.95),
      cx = cam - off;
    s.lim = off - 0.3;
    const X = (x) => (x - cx) * u,
      Y = (y) => base - y * u,
      sa = calma ? 0 : J.sac * u * 0.5;
    g.setTransform(1, 0, 0, 1, 0, 0);
    const lc = colorNivel(),
      me = (a, b, k) => {
        const p = (c) => [1, 3, 5].map((i) => parseInt(c.substr(i, 2), 16)),
          x = p(a),
          y = p(b);
        return `rgb(${x.map((v, i) => (v + (y[i] - v) * k) | 0)})`;
      };
    g.fillStyle = gr(
      g,
      0,
      0,
      0,
      H,
      w === 4 ? FON[4][0] : me('#ffffff', lc, 0.04),
      w === 4 ? me(FON[4][1], lc, 0.25) : me('#ffffff', lc, 0.24),
    );
    g.fillRect(0, 0, W, H);
    g.translate((Math.random() - 0.5) * sa, (Math.random() - 0.5) * sa);
    if (w === 4) {
      g.fillStyle = '#fff';
      for (let i = 0; i < 60; i++) {
        g.globalAlpha = 0.2 + 0.6 * Math.abs(Math.sin(i + J.t));
        g.fillRect(
          ((((i * 137.5) % 997) / 997) * W - ((cx * u * 0.03) % W) + W) % W,
          (((i * 53) % 100) / 100) * H,
          2.5 * D,
          2.5 * D,
        );
      }
      g.globalAlpha = 1;
    }
    for (const b of L.bl) {
      if (b.x + b.w < cx - 1) continue;
      if (b.x > cx + vx + 1) break;
      const k = b.c === undefined ? 0 : Math.max(0, 1 - (J.t - b.t0) * 4),
        fi = J.modo === 'pasa' && b.c !== undefined ? Math.max(0, Math.sin(J.t * 9 - b.x)) * 0.22 : 0,
        e = k * 0.09 * u,
        x = X(b.x) + u * 0.02,
        y = Y(b.y + fi),
        wd = b.w * u - u * 0.04,
        h = b.y - b.h < 0 ? H - y + u : b.h * u;
      g.fillStyle = b.c === undefined ? GRIS[w] : J.modo === 'pasa' ? RA[(b.c + ((J.t * 8) | 0)) % 7] : RA[b.c];
      rr(g, x - e, y - e, wd + e * 2, h + e * 2, u * 0.1);
      g.fill();
      if (k > 0) {
        g.globalAlpha = k * 0.7;
        g.fillStyle = '#fff';
        g.fill();
        g.globalAlpha = 1;
      }
    }
    for (let i = 1; i < L.ck.length; i++) {
      const x = X(L.ck[i]);
      if (x < -u * 2 || x > W + u) continue;
      const k = J.ck >= i;
      g.fillStyle = '#1B3A4B';
      g.fillRect(x - u * 0.05, Y(3.1), u * 0.1, u * 2.2);
      if (k) {
        g.fillStyle = lc;
        g.beginPath();
        g.moveTo(x + u * 0.05, Y(3.1));
        for (let q = 0; q <= 8; q++)
          g.lineTo(x + u * (0.05 + q * 0.17), Y(3.1) + (Math.sin(J.t * 7 - q * 0.7) * u * 0.07 * q) / 8);
        for (let q = 8; q >= 0; q--)
          g.lineTo(x + u * (0.05 + q * 0.17), Y(2.15) + (Math.sin(J.t * 7 - q * 0.7) * u * 0.07 * q) / 8);
        g.fill();
      } else {
        g.fillStyle = GRIS[w];
        g.strokeStyle = '#1B3A4B60';
        g.lineWidth = u * 0.04;
        g.fillRect(x + u * 0.05, Y(3.1), u * 1.2, u * 0.9);
        g.strokeRect(x + u * 0.05, Y(3.1), u * 1.2, u * 0.9);
      }
    }
    {
      const x = X(L.largo),
        y = Y(0.9);
      if (x > -u * 6 && x < W + u * 6) {
        g.lineWidth = u * 0.95;
        g.strokeStyle = lc;
        g.beginPath();
        g.arc(x, y, u * 2.9, Math.PI, 0);
        g.stroke();
        g.lineWidth = u * 0.14;
        g.strokeStyle = '#ffffff90';
        for (const [q, z] of [
          [1.08, 1.4],
          [1.6, 1.92],
        ]) {
          g.beginPath();
          g.arc(x, y, u * 3.12, Math.PI * q, Math.PI * z);
          g.stroke();
        }
        g.fillStyle = '#fff';
        g.font = `700 ${u * 0.72}px Fredoka`;
        g.textAlign = 'center';
        g.textBaseline = 'middle';
        g.fillText(nivel, x, y - u * 2.9);
        g.textBaseline = 'alphabetic';
      }
    }
    const lo = (J.modo === 'pasa' ? 1.3 : 1) * (J.brillo > 0 ? 1.55 : 1);
    cola.forEach((c, i) => {
      if (i === cola.length - 1) return;
      g.globalAlpha = Math.min(1, 0.25 + i / 28);
      g.fillStyle = RA[c.c];
      g.beginPath();
      g.arc(X(c.x), Y(c.y), u * AJ.r * lo * (0.55 + (0.42 * i) / cola.length), 0, 7);
      g.fill();
    });
    g.globalAlpha = 1;
    for (const o of on) {
      g.globalAlpha = 1 - o.t / 0.6;
      g.strokeStyle = o.c;
      g.lineWidth = u * 0.1;
      g.beginPath();
      g.arc(X(o.x), Y(o.y), u * (0.4 + o.t * 2.6), 0, 7);
      g.stroke();
    }
    g.globalAlpha = 1;
    if (s.at > 0.5 && J.modo !== 'pasa') {
      const k = Math.min(1, s.at / s.lim),
        z = g.createLinearGradient(0, 0, u * 1.6, 0);
      z.addColorStop(0, lc);
      z.addColorStop(1, lc + '00');
      g.globalAlpha = k * (0.65 + 0.35 * Math.sin(J.t * 22));
      g.fillStyle = z;
      g.fillRect(-20, 0, u * 1.6 + 20, H);
      g.globalAlpha = 1;
    }
    if (J.modo === 'muere' && s.ap) {
      const e = u * 1.15,
        k = Math.min(1, (1.05 - J.muere) * 9);
      g.save();
      g.translate(u * 0.42, Y(s.y));
      g.scale(1 - 0.58 * k, 1 + 0.6 * k);
      g.drawImage(S['o' + datos.k], -e / 2, -e * 0.56, e, e);
      g.restore();
    }
    if (J.modo !== 'muere') {
      const e = u * 1.15 * (J.modo === 'pasa' ? 1.25 : 1),
        y = Y(s.y);
      g.save();
      g.translate(X(s.x), Math.max(u * 0.5, y));
      g.rotate(s.vy * -0.012);
      const q = s.ev === 'pared' ? 0.2 : Math.max(-0.16, Math.min(0.16, Math.abs(s.vy) * 0.006));
      g.scale(1 - q, 1 + q);
      g.drawImage(S['o' + datos.k], -e / 2, -e * 0.56, e, e);
      g.restore();
    }
    for (const p of par) {
      g.globalAlpha = Math.min(1, p.t * 3);
      g.fillStyle = p.c;
      g.beginPath();
      g.arc(X(p.x), Y(p.y), p.r * u, 0, 7);
      g.fill();
    }
    g.globalAlpha = 1;
    pintaLetreros(ve ? H * 0.24 : H * 0.3);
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
    $('lugar').style.background = colorNivel();
    $('lugar').style.color = (nivel - 1) % 7 === 2 ? '#1B3A4B' : '#fff';
    $('barra').style.background = colorNivel();
    $('luego').textContent = nivel + 1;
  }
  const brinca = () => {
      if (J.modo === 'juega') pulsa(J.s);
    },
    toca = brinca,
    suelta = () => {},
    desliza = () => {},
    tecla = (k) => {
      if (k === ' ' || k === 'Enter' || k === 'ArrowUp' || k === 'ArrowRight') {
        brinca();
        return true;
      }
    };
  const PRUEBA = {
    get L() {
      return L;
    },
    holgado,
    fis,
    pulsa,
    nivelDe,
    camino,
    crea,
  };
  cv.addEventListener('pointerdown', () => {
    audio();
    brinca();
  });
  return {
    title: LANG === 'es' ? 'Bolita Arcoíris' : 'Rainbow Ball',
    T,
    AJ,
    J,
    actualiza,
    pinta,
    pintaHud,
    arranca,
    portrait: portrait(),
    key(k, e) {
      if (!e.repeat && [' ', 'Enter', 'ArrowUp', 'ArrowRight'].includes(k)) {
        e.preventDefault();
        audio();
        brinca();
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
