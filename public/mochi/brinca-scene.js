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
          ya: '¡Salta!',
          luz: '¡Se prendió!',
          abre: '¡Ábrete!',
          sigue: 'Desde la bandera',
        }
      : {
          ya: 'Jump!',
          luz: 'Lights on!',
          abre: 'Open up!',
          sigue: 'Back to the flag',
        }),
  };
  const AJ = {
    porMundo: 4,
    get niveles() {
      return Math.ceil((datos.n + 80) / 20) * 20;
    },
    g: 48.9,
    salta: 14.7,
    muelle: 20.6,
    vel: (n) => 5.6 + 3.6 * (1 - Math.exp(-n / 45)), // sube siempre, cada vez más suave: nunca se vuelve imposible
    dura: (n) => 16 + Math.min(20, n * 0.5), // segundos por nivel
    calma: (n) => 0.42 + 0.62 * Math.exp(-n / 22), // respiro entre retos
    cargaEscudo: 12,
    paradaCada: 5,
  };
  const SAB = [
      [3, '¡Lluvia de púas!', 'Spike rain!', { op: ['pincho', 'dobles'] }],
      [3, '¡Cuántos resortes!', 'So many springs!', { op: ['muelle'] }],
      [4, '¡Arriba, arriba!', 'Up, up, up!', { op: ['escalera', 'mesa'] }],
      [6, '¡Abejas traviesas!', 'Cheeky bees!', { op: ['abeja'] }],
      [7, '¡Puentes en el aire!', 'Bridges in the air!', { op: ['puentes'] }],
      [8, '¡A toda velocidad!', 'Full speed!', { v: 1.12 }],
      [9, '¡Botones de luz!', 'Light buttons!', { op: ['boton', 'puerta'] }],
      [11, '¡Agacha la cabeza!', 'Duck your head!', { op: ['colgado', 'tunel'] }],
    ],
    GRAN = { v: 1.05, largo: 1.2 };
  difficulty.configure(SAB, GRAN);
  const hx = (c) => [1, 3, 5].map((i) => parseInt(c.substr(i, 2), 16)),
    mez = (a, b, k) => a.map((v, i) => v + (b[i] - v) * k),
    cs = (a) => `rgb(${a.map(Math.round)})`;
  sp('abeja', 220, 206, (x) => {
    x.fillStyle = '#ffffffc8';
    for (const [a, r] of [
      [92, -0.5],
      [134, 0.3],
    ]) {
      x.beginPath();
      x.ellipse(a, 56, 26, 46, r, 0, 7);
      x.fill();
    }
    x.fillStyle = gr(x, 0, 70, 0, 176, '#ff9a8a', '#e5383b', '#9c1420');
    x.beginPath();
    x.ellipse(108, 122, 76, 54, 0, 0, 7);
    x.fill();
    x.save();
    x.clip();
    x.fillStyle = '#4a0f18';
    for (const a of [104, 146]) x.fillRect(a, 50, 22, 150);
    x.restore();
    x.strokeStyle = '#fff';
    x.lineWidth = 7;
    x.beginPath();
    x.ellipse(108, 122, 76, 54, 0, 0, 7);
    x.stroke();
    x.fillStyle = '#fff';
    x.beginPath();
    x.arc(62, 108, 19, 0, 7);
    x.fill();
    x.fillStyle = '#1b2433';
    x.beginPath();
    x.arc(57, 110, 10, 0, 7);
    x.fill();
    x.strokeStyle = '#4a0f18';
    x.lineWidth = 8;
    x.lineCap = 'round';
    x.beginPath();
    x.moveTo(42, 84);
    x.lineTo(74, 92);
    x.moveTo(50, 142);
    x.quadraticCurveTo(64, 134, 78, 142);
    x.stroke();
  });
  let W,
    H,
    D,
    nivel = 1;

  /* ============ PASO DE FÍSICA: el mismo para el niño y para el programa que comprueba cada nivel ============ */
  const PA = 1 / 120; // paso fijo: el juego se comporta igual en cualquier pantalla
  const hay = (p, s) => !p.luz || s.luz >= p.luz; // las plataformas de luz solo existen si ya piso su boton
  const enX = (e, x) => e.x + (e.x - x) * 0.35;
  function paso1(s, brinca, L, dt) {
    s.ev = null;
    const x0 = s.x;
    s.x += L.v * dt;
    if (brinca && s.suelo) {
      s.vy = AJ.salta;
      s.suelo = false;
      s.ev = 'salta';
    }
    if (s.suelo && s.p && s.x - 0.3 > s.p.x + s.p.w) {
      s.suelo = false;
      s.vy = 0;
      s.p = null;
    }
    if (!s.suelo) {
      s.vy -= AJ.g * dt;
      const y = s.y + s.vy * dt;
      let t = null;
      if (s.vy <= 0) {
        for (const p of L.pl)
          if (
            hay(p, s) &&
            s.x + 0.34 > p.x &&
            s.x - 0.34 < p.x + p.w &&
            s.y >= p.y - 0.3 &&
            y <= p.y &&
            (!t || p.y > t.y)
          )
            t = p;
      }
      if (t) {
        s.y = t.y;
        s.vy = 0;
        s.suelo = true;
        s.p = t;
        s.ev = 'cae';
        if (t.bt && !(s.luz >= t.bt)) {
          s.luz = t.bt;
          s.ev = 'boton';
        }
      } else if (y <= 0) {
        s.y = 0;
        s.vy = 0;
        s.suelo = true;
        s.p = null;
        s.ev = 'cae';
      } else s.y = y;
    }
    for (const m of L.sp)
      if (!s.vuela && Math.abs(s.x - m.x) < 0.5 && Math.abs(s.y - m.y) < 0.12 && s.vy <= 0) {
        s.vy = AJ.muelle;
        s.suelo = false;
        s.p = null;
        s.ev = 'muelle';
      }
    for (const p of L.pl)
      if (hay(p, s) && s.x + 0.33 > p.x && s.x - 0.2 < p.x + 0.5 && s.y < p.y - 0.3 && s.y + 0.7 > p.y - p.h) {
        s.ev = 'muere';
        s.con = p;
        return;
      }
    for (const h of L.pi)
      if (
        !(h.pu && s.luz >= h.pu) &&
        s.x + 0.24 > h.x &&
        s.x - 0.24 < h.x + h.w &&
        s.y < h.y1 &&
        s.y + 0.66 > h.y0
      ) {
        s.ev = 'muere';
        s.con = h;
        return;
      }
    for (const e of L.en)
      if (!e.f && Math.abs(s.x - enX(e, s.x)) < 0.52 && Math.abs(s.y + 0.35 - e.y) < 0.56) {
        s.ev = 'muere';
        s.con = e;
        return;
      }
  }
  /* busca una forma de ganar el nivel. Si no existe, el nivel se descarta y se crea otro */
  function gana_(L, K = 5) {
    const v = new Set(),
      f = [],
      N = Math.ceil((((L.largo + 2) / L.v) * 60) / K);
    const st = [{ s: { x: 0, y: 0, vy: 0, suelo: true, p: null }, i: 0, c: null }];
    let c = 0;
    while (st.length && c++ < 60000) {
      const a = st.pop();
      if (a.s.x >= L.largo) {
        const r = [];
        for (let q = a; q; q = q.c) if (q.b) r.push(q.i - 1);
        return r.reverse();
      }
      if (a.i > N) continue;
      const k =
        a.i +
        '|' +
        Math.round(a.s.y * 16) +
        '|' +
        Math.round(a.s.vy * 3) +
        (a.s.suelo ? 's' : '') +
        (a.s.luz || 0);
      if (v.has(k)) continue;
      v.add(k);
      for (const b of a.s.suelo ? [1, 0] : [0]) {
        const s = { ...a.s };
        let mal = false;
        for (let q = 0; q < K * 2; q++) {
          paso1(s, b && q === 0, L, PA);
          if (s.ev === 'muere') {
            mal = true;
            break;
          }
        }
        if (!mal) st.push({ s, i: a.i + 1, c: a, b });
      }
    }
    return null;
  }
  /* ============ NIVELES INFINITOS ============ */
  function crea(N, sem) {
    const n = dif(N),
      sa = sabor(N),
      R = azar(N * 7919 + sem * 131 + 5),
      v = AJ.vel(n) * (sa.v || 1),
      L = { n: N, v, pl: [], pi: [], sp: [], en: [], mo: [], ck: [0], bt: 0 },
      fin = v * AJ.dura(n) * (sa.largo || 1);
    let x = v * 1.5,
      ult = '';
    const T_ = (t) => v * t,
      pin = (x, k, y = 0) => L.pi.push({ x, w: k * 0.62, y0: y, y1: y + 0.55, k, t: 'pincho' }),
      pl = (x, w, y, h = 0.5) => {
        const p = { x, w, y, h };
        L.pl.push(p);
        return p;
      },
      mon = (x, y) => L.mo.push({ x, y }),
      arco = (x, y = 0) => {
        for (let i = 0; i < 4; i++)
          mon(x + T_(0.1 + i * 0.13), y + 1.1 + Math.sin(((0.1 + i * 0.13) / 0.6) * Math.PI) * 1.45);
      };
    const C = {
      pincho() {
        const k = Math.min(1 + ((R() * (1 + n / 7)) | 0), 3);
        if (R() < 0.6) arco(x - T_(0.3) + k * 0.31);
        pin(x, k);
        x += k * 0.62;
      },
      dobles() {
        for (let i = 0; i < 2; i++) {
          pin(x, 1 + ((R() * Math.min(2, 1 + n / 20)) | 0));
          x += T_(0.86);
        }
        x -= T_(0.5);
      },
      mesa() {
        const w = T_(0.9 + R() * 0.5);
        pl(x, w, 1, 1);
        for (let i = 0; i < 3; i++) mon(x + w * (0.35 + i * 0.18), 1.55);
        if (n > 5 && R() < 0.5) pin(x + w * 0.62, 1, 1);
        x += w;
      },
      escalera() {
        const k = 2 + ((R() * Math.min(3, 1 + n / 6)) | 0),
          w = T_(0.62);
        for (let i = 0; i < k; i++) {
          pl(x, w, 1 + i);
          mon(x + w * 0.5, 1.6 + i);
          if (i < k - 1 || n > 8) pin(x + w + 0.1, Math.max(1, Math.floor(T_(0.16) / 0.62)), 0);
          x += w + T_(0.17);
        }
        if (R() < 0.6 && k > 2) {
          pl(x, w, k - 1.3);
          x += w;
        }
        x += T_(0.35);
      },
      puentes() {
        const k = 2 + ((R() * 3) | 0),
          a = x;
        pl(x, T_(0.6), 1, 1);
        x += T_(0.6);
        for (let i = 0; i < k; i++) {
          const h = T_(0.26 + Math.min(0.1, n * 0.002));
          x += h;
          const w = T_(0.55 + R() * 0.2),
            y = 1 + (R() < 0.4 && n > 6 ? 0.7 : 0);
          pl(x, w, y);
          if (R() < 0.7) mon(x + w * 0.5, y + 0.6);
          x += w;
        }
        for (let q = a + T_(0.6) + 0.3; q < x - 0.6; q += 1.24) pin(q, 2);
        x += 0.2;
      },
      muelle() {
        L.sp.push({ x, y: 0 });
        const a = x + T_(0.3),
          k = 2 + (n > 12 && R() < 0.5 ? 1 : 0);
        pl(a, 1, k, k);
        L.pi.push({ x: a + 0.2, w: 0.6, y0: k, y1: k + 0.5, k: 1, t: 'pincho' });
        for (let i = 0; i < 4; i++)
          mon(x + T_(0.18 + i * 0.16), 3.4 + Math.sin(((i + 0.5) / 4) * Math.PI) * 0.9);
        x = a + 1 + T_(0.35);
      },
      abeja() {
        L.en.push({ x: x + T_(0.2), y: R() < 0.55 || n < 9 ? 0.42 : 2.35, b: R() * 6 });
        x += T_(0.45);
      },
      colgado() {
        const w = T_(0.55);
        L.pi.push({ x, w, y0: 1.45, y1: 9, t: 'colgado' });
        for (let i = 0; i < 3; i++) mon(x + w * (0.2 + i * 0.3), 0.55);
        x += w;
      },
      boton() {
        const i = ++L.bt,
          b = pl(x, 1.05, 1, 1);
        b.bt = i;
        x += 1.05;
        const w0 = T_(0.42);
        pl(x, w0, 1, 1);
        x += w0;
        const a = x,
          h1 = T_(0.36),
          w1 = T_(0.5 + Math.max(0, 0.2 - n * 0.004)),
          h2 = T_(0.36),
          p = pl(x + h1, w1, 1.7, 0.24);
        p.luz = i;
        for (let q = 0; q < 3; q++) mon(x + h1 + w1 * (0.2 + q * 0.3), 2.3);
        x += h1 + w1 + h2;
        if (n > 17 && R() < 0.5) {
          const h = T_(0.3),
            w2 = T_(0.5);
          const p2 = pl(x, w2, 2.2, 0.24);
          p2.luz = i;
          x += w2 + h2;
        }
        for (let q = a + 0.15; q < x - 0.75; q += 0.62) pin(q, 1);
        const w3 = T_(0.5);
        pl(x, w3, 1, 1);
        x += w3;
      },
      puerta() {
        const i = ++L.bt,
          b = pl(x, 1.05, 1, 1);
        b.bt = i;
        x += 1.05 + T_(0.85);
        L.pi.push({ x, w: 0.55, y0: 0, y1: 12, t: 'puerta', pu: i });
        for (let q = 0; q < 3; q++) mon(x + 1 + q * 0.7, 0.55);
        x += 0.6 + T_(0.25);
        if (n > 14 && R() < 0.5) {
          pin(x + T_(0.2), 1);
          x += T_(0.35);
        }
      },
      tunel() {
        const w = T_(1.5);
        pl(x, w, 1, 1);
        L.pi.push({ x: x + w * 0.55, w: w * 0.4, y0: 2.5, y1: 9, t: 'colgado' });
        if (R() < 0.6) pin(x + w * 0.3, 1, 1);
        x += w;
      },
    };
    const op = ['pincho', 'pincho', 'mesa'];
    if (n > 1) op.push('escalera', 'muelle');
    if (n > 2) op.push('dobles', 'abeja');
    if (N > 2) op.push('boton');
    if (n > 3) op.push('puentes', 'puentes');
    if (N > 4) op.push('puerta', 'boton');
    if (n > 5) op.push('colgado', 'abeja', 'escalera');
    if (n > 9) op.push('tunel', 'puentes', 'dobles');
    while (x < fin) {
      L.ck.push(x - v * AJ.calma(n) * 0.9);
      let q;
      do q = sa.op && R() < 0.6 ? sa.op[(R() * sa.op.length) | 0] : op[(R() * op.length) | 0];
      while (q === ult && R() < (sa.op ? 0.35 : 0.8));
      if (N > 2 && !L.bt && x > fin * 0.42) q = N > 4 && N % 2 ? 'puerta' : 'boton';
      ult = q;
      C[q]();
      x += T_(AJ.calma(n) + 0.3);
    }
    L.largo = x + v * 0.4;
    return L;
  }
  const hechos = {};
  function nivelDe(n) {
    if (hechos[n]) return hechos[n];
    for (let i = 0; i < 40; i++) {
      const L = crea(n, i);
      const s = gana_(L, n < 10 ? 7 : 5);
      if (s) {
        L.sol = s;
        L.K = n < 10 ? 7 : 5;
        L.i = i;
        const c = [0];
        for (const f of [0.25, 0.5, 0.75]) c.push(L.ck.filter((q) => q <= L.largo * f).pop());
        L.ck = [...new Set(c)];
        return (hechos[n] = L);
      }
    }
    return (hechos[n] = nivelDe(Math.max(1, n - 1)));
  }
  /* ============ JUEGO ============ */
  const J = {
    modo: 'menu',
    t: 0,
    s: null,
    ck: 0,
    golpes: 0,
    escudo: 0,
    inm: 0,
    muere: 0,
    pasa: 0,
    carga: 0,
    pide: 0,
    giro: 0,
    sq: 0,
    sac: 0,
    man: false,
    buf: 0,
    camy: 0,
    falla: null,
  };
  let L = null,
    par = [],
    cielo = null;
  function arranca(n) {
    session.reset();
    nivel = n;
    L = nivelDe(n);
    L.mo.forEach((m) => (m.ok = 0));
    L.en.forEach((e) => (e.f = 0));
    Object.assign(J, {
      modo: 'juega',
      s: { x: -L.v * 1.2, y: 0, vy: 0, suelo: true, p: null },
      ck: 0,
      golpes: 0,
      escudo: 0,
      inm: 0,
      muere: 0,
      pasa: 0,
      carga: 0,
      pide: 0,
      giro: 0,
      sac: 0,
      man: false,
      buf: 0,
      falla: null,
    });
    cielo = null;
    par = [];
    if (session.restoring && datos.checkpoint && L.ck[datos.checkpoint] !== undefined) {
      J.ck = datos.checkpoint;
      J.s.x = L.ck[J.ck];
      J.s.luz = L.pl.filter(p => p.bt && p.x < J.s.x).at(-1)?.bt || 0;
      L.mo.forEach((m) => (m.ok = m.x < J.s.x));
    }
    clear();
    dice({ s: T.niv + ' ' + n, b: nomS(n), t: 1.3, g: 0.9 });
    cierra();
  }
  function cierra() {
    session.oye = false;
    document.body.classList.remove('menu');
    for (const i of ['menu', 'fin', 'pide', 'ropa']) $(i).classList.remove('on');
    pintaHud();
    cv.focus({ preventScroll: true });
  }
  function sigue() {
    const n = nivel + 1;
    nivel = n;
    L = nivelDe(n);
    L.mo.forEach((m) => (m.ok = 0));
    L.en.forEach((e) => (e.f = 0));
    J.s = { x: -L.v * 1.1, y: J.s.y, vy: J.s.vy, suelo: J.s.y <= 0, p: null };
    J.ck = 0;
    J.golpes = 0;
    J.modo = 'juega';
    J.falla = null;
    dice({ s: T.niv + ' ' + n, b: nomS(n), t: 1.4, g: 0.9 });
    if ((n - 1) % AJ.paradaCada === 0) {
      J.modo = 'parada';
      parada();
    }
  }
  const brinca = () => {
    J.buf = 0.13;
  };
  function chispa(n, c, o = {}) {
    for (let i = 0; i < n; i++)
      par.push({
        x: J.s.x + (Math.random() - 0.5) * 0.7,
        y: J.s.y + 0.4 + (Math.random() - 0.5) * 0.6,
        vx: (Math.random() - 0.5) * 9,
        vy: Math.random() * 8,
        t: 0.6,
        c: Array.isArray(c) ? c[i % c.length] : c,
        r: 0.1 + Math.random() * 0.08,
        ...o,
      });
  }
  function escudo(k) {
    J.escudo = k;
    son.burbuja();
    chispa(12, ['#bfeaff', '#fff']);
  }
  function pierde() {
    const c = J.s.con;
    if (J.inm > 0 && c.t !== 'puerta') return;
    if (J.escudo > 0) {
      J.escudo--;
      J.inm = 1.3;
      son.burbuja();
      chispa(16, ['#bfeaff', '#fff']);
      J.s.vy = AJ.salta * 1.05;
      J.s.suelo = false;
      J.s.p = null;
      if (c.f === 0 || c.b !== undefined) c.f = 1;
      return;
    }
    J.modo = 'muere';
    J.muere = 1.25;
    J.falla = c;
    J.golpes++;
    J.sac = 0.3;
    son.golpe();
    const k = AMIGOS[datos.k];
    chispa(26, [k[1], k[2], k[3]], { r: 0.17, t: 0.9 });
    dice({ s: T.pum, b: T.sigue, t: 1.15, g: 0.85, c: '#ffd84d' });
  }
  function actualiza(dt) {
    J.t += dt;
    musica();
    letreros(dt);
    J.sac = Math.max(0, J.sac - dt);
    J.sq = Math.max(0, J.sq - dt);
    J.inm = Math.max(0, J.inm - dt);
    for (const p of par) {
      p.t -= dt;
      p.x += p.vx * dt;
      p.y = Math.max(0.05, p.y + p.vy * dt);
      p.vy -= 22 * dt;
    }
    par = par.filter((p) => p.t > 0);
    const s = J.s;
    if (J.pide > 0) {
      J.pide -= dt;
      const v = escucha();
      if (v || J.pide <= 0) {
        J.pide = 0;
        session.oye = false;
        $('pide').classList.remove('on');
        escudo(v ? 2 : 1);
      }
    } else escucha();
    if (J.modo === 'muere') {
      if ((J.muere -= dt) <= 0) {
        const x = L.ck[J.ck];
        J.s = { x, y: 0, vy: 0, suelo: true, p: null, luz: L.pl.filter(p => p.bt && p.x < x).at(-1)?.bt || 0 };
        J.modo = 'juega';
        J.falla = null;
        J.giro = 0;
        J.buf = 0;
        J.man = false;
        L.en.forEach((e) => (e.f = 0));
        J.inm = 0.25;
        if (J.golpes % 4 === 0) {
          J.pide = session.mic ? 3 : 1.2;
          session.oye = !!session.mic;
          $('pide').classList.add('on');
        }
      }
      pintaHud();
      return;
    }
    if (J.modo === 'pasa') {
      J.pasa -= dt;
      s.x += L.v * dt * 1.15;
      s.vy -= 26 * dt;
      s.y = s.y + s.vy * dt;
      if (s.y <= 0) {
        s.y = 0;
        s.vy = J.pasa > 0.5 ? 11 : 0;
      }
      J.giro += dt * 9;
      if (Math.random() < 0.6) chispa(1, ['#ffd84d', '#ff8fc4', '#7ee0ff'], { vx: -4 });
      if (J.pasa <= 0) {
        J.giro = 0;
        sigue();
      }
      pintaHud();
      return;
    }
    if (J.modo !== 'juega') return;
    J.buf -= dt;
    J.ac = Math.min(0.05, (J.ac || 0) + dt);
    while (J.ac >= PA) {
      J.ac -= PA;
      const b = (J.buf > 0 || J.man) && s.suelo;
      if (b) J.buf = 0;
      paso1(s, b, L, PA);
      if (s.ev === 'salta') {
        son.salto();
        J.sq = 0.12;
        chispa(4, '#ffffffc0', { y: s.y + 0.1, vy: 2, r: 0.09 });
      } else if (s.ev === 'cae') {
        son.cae();
        J.sq = -0.12;
        J.giro = (Math.round(J.giro / (Math.PI / 2)) * Math.PI) / 2;
        chispa(3, '#ffffffa0', { y: s.y + 0.1, vy: 2, r: 0.08 });
      } else if (s.ev === 'boton') {
        son.cae();
        [659, 880, 1175].forEach((f, i) => nota(f, 0.22, 0.18, 'triangle', i * 0.07));
        J.sq = -0.12;
        J.giro = (Math.round(J.giro / (Math.PI / 2)) * Math.PI) / 2;
        J.luzT = J.t;
        chispa(14, ['#7df0a0', '#fff', '#ffd84d']);
        if (nivel < 8)
          dice({ s: L.pi.some((h) => h.pu === s.luz) ? T.abre : T.luz, t: 0.8, g: 0.55, c: '#ffd84d' });
      } else if (s.ev === 'muelle') {
        son.muelle();
        chispa(12, ['#ffd84d', '#fff']);
      } else if (s.ev === 'muere') {
        pierde();
        if (J.modo !== 'juega') break;
      }
    }
    if (!s.suelo) J.giro += (dt * Math.PI) / 0.6;
    else J.giro += ((Math.round(J.giro / (Math.PI / 2)) * Math.PI) / 2 - J.giro) * Math.min(1, dt * 20);
    for (const m of L.mo)
      if (!m.ok && Math.abs(m.x - s.x) < 0.62 && Math.abs(m.y - s.y - 0.4) < 0.72) {
        m.ok = 1;
        son.estrella();
        chispa(5, ['#ffd84d', '#fff3a8']);
        gana1();
        J.carga++;
        if (J.carga >= AJ.cargaEscudo && !J.escudo && !J.pide) {
          J.carga = 0;
          J.pide = session.mic ? 2.6 : 1.1;
          session.oye = !!session.mic;
          $('pide').classList.add('on');
        }
      }
    while (J.ck + 1 < L.ck.length && s.x >= L.ck[J.ck + 1]) {
      J.ck++;
      son.bandera();
      guarda();
    }
    if (s.x >= L.largo) {
      J.modo = 'pasa';
      J.pasa = 2.3;
      s.vy = 13;
      s.suelo = false;
      subeNivel();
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
  const TIERRA = [
    ['#7ccf6a', '#8a5a37', '#6f4529'],
    ['#ffe39a', '#d9a75a', '#b98242'],
    ['#ffffff', '#a9c9e6', '#7fa6cc'],
    ['#ff9cc8', '#a8562f', '#84401f'],
    ['#7ee0ff', '#3a3f86', '#272b63'],
  ];
  function pinta(dt) {
    const w = (((nivel - 1) / AJ.porMundo) | 0) % 5,
      m = M[ORDEN[w]],
      s = J.s,
      u = Math.min(H / 8.6, W / 6.4),
      px = W * (W > H ? 0.24 : 0.26),
      q = m.c.map(hx).concat(m.mon.map(hx), TIERRA[w].map(hx));
    cielo = cielo ? cielo.map((c, i) => mez(c, q[i], Math.min(1, dt * 1.6))) : q;
    J.camy += (Math.max(0, s.y - 2.3) - J.camy) * Math.min(1, dt * 6);
    const sue = H * (W > H ? 0.79 : 0.66),
      X = (x) => px + (x - s.x) * u,
      Y = (y) => sue - (y - J.camy) * u,
      sa = calma ? 0 : J.sac * u * 0.5;
    g.setTransform(1, 0, 0, 1, Math.round((Math.random() - 0.5) * sa), Math.round((Math.random() - 0.5) * sa));
    g.fillStyle = gr(g, 0, 0, 0, sue, cs(cielo[0]), cs(cielo[1]), cs(cielo[2]));
    g.fillRect(-30, -30, W + 60, H + 60);
    const mun = J.t * 0 + s.x + nivel * 300;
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
        g.lineTo(x, Y(0) - H * (0.13 - 0.05 * k) * (1 + Math.sin(a) * 0.5 + Math.sin(a * 2.3) * 0.3));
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
        g.drawImage(k, a, Y(0) - h, (h * k.width) / k.height, h);
      }
      g.globalAlpha = 1;
    }
    const [t0, t1, t2] = [cs(cielo[5]), cs(cielo[6]), cs(cielo[7])],
      y0 = Y(0);
    g.fillStyle = gr(g, 0, y0, 0, H, t1, t2);
    g.fillRect(-30, y0, W + 60, H - y0 + 40);
    g.fillStyle = '#ffffff1c';
    for (let i = Math.floor((s.x - 8) / 2); i < s.x / 2 + W / u / 2 + 2; i++) {
      rr(g, X(i * 2) + u * 0.2, y0 + u * (0.62 + (i & 1) * 0.5), u * 1.1, u * 0.3, u * 0.12);
      g.fill();
    }
    g.fillStyle = t0;
    g.fillRect(-30, y0, W + 60, u * 0.26);
    g.fillStyle = '#ffffff66';
    g.fillRect(-30, y0, W + 60, u * 0.06);
    const a0 = s.x - px / u - 2,
      a1 = s.x + (W - px) / u + 2,
      ve = (x, w = 0) => x + w > a0 && x < a1;
    for (let i = 1; i < L.ck.length; i++)
      if (ve(L.ck[i])) {
        const x = X(L.ck[i]),
          ok = J.ck >= i;
        g.fillStyle = '#fff';
        g.fillRect(x, Y(1.7), u * 0.09, u * 1.7);
        g.fillStyle = ok ? '#ffd23f' : '#ffffffb0';
        g.beginPath();
        g.moveTo(x + u * 0.09, Y(1.7));
        g.lineTo(x + u * 0.95, Y(1.35) + Math.sin(J.t * 6) * u * 0.05);
        g.lineTo(x + u * 0.09, Y(1));
        g.fill();
      }
    if (ve(L.largo)) {
      const x = X(L.largo);
      g.fillStyle = '#fff8';
      for (let i = 0; i < 3; i++) {
        g.beginPath();
        g.ellipse(x, Y(1.8), u * (0.9 - i * 0.2 + Math.sin(J.t * 5 + i) * 0.06), u * (2.1 - i * 0.35), 0, 0, 7);
        g.fill();
      }
      g.drawImage(S.estrella, x - u * 0.6, Y(2.4), u * 1.2, u * 1.2);
    }
    for (const p of L.pl)
      if (ve(p.x, p.w)) {
        const x = X(p.x),
          y = Y(p.y),
          wd = p.w * u,
          h = p.h * u;
        if (p.luz) {
          const on = s.luz >= p.luz;
          if (!on) {
            g.strokeStyle = '#ffffffa0';
            g.lineWidth = u * 0.05;
            g.setLineDash([u * 0.16, u * 0.14]);
            rr(g, x, y, wd, h, h / 2);
            g.stroke();
            g.setLineDash([]);
            continue;
          }
          const k = Math.min(1, (J.t - (J.luzT || 0)) * 5),
            c = x + wd / 2;
          g.shadowColor = '#ffe27a';
          g.shadowBlur = u * 0.6;
          g.fillStyle = gr(g, 0, y, 0, y + h, '#fff6b8', '#ffc21f');
          rr(g, c - (wd / 2) * k, y, wd * k, h, h / 2);
          g.fill();
          g.shadowBlur = 0;
          g.fillStyle = '#fff';
          rr(g,
            c - (wd / 2) * k + u * 0.1,
            y + u * 0.03,
            Math.max(0, wd * k - u * 0.2),
            u * 0.06,
            u * 0.03,
          );
          g.fill();
          for (let i = 0; i < 3; i++) {
            const a = x + wd * (0.2 + i * 0.3),
              b = y + h + u * (0.22 + Math.sin(J.t * 5 + i) * 0.03);
            g.strokeStyle = '#ffc21f';
            g.lineWidth = u * 0.04;
            g.beginPath();
            g.moveTo(a, y + h);
            g.lineTo(a, b);
            g.stroke();
            bola(g, a, b + u * 0.1, u * 0.12 * k, '#fffbe0', '#ffe27a', '#ffb703');
          }
          continue;
        }
        if (p.bt) {
          const on = s.luz >= p.bt,
            d = on ? u * 0.1 : Math.sin(J.t * 6) * u * 0.02;
          g.fillStyle = '#0b1d3326';
          g.fillRect(x + u * 0.1, y + h, wd - u * 0.2, u * 0.12);
          g.shadowColor = on ? '#5fe08a' : '#ffd84d';
          g.shadowBlur = u * 0.45;
          g.fillStyle = on
            ? gr(g, 0, y, 0, y + h, '#8ff0ac', '#2f9e66')
            : gr(g, 0, y, 0, y + h, '#fff0a0', '#f2a900');
          rr(g, x, y + d, wd, h - d, u * 0.18);
          g.fill();
          g.shadowBlur = 0;
          g.strokeStyle = '#fff';
          g.lineWidth = u * 0.07;
          g.stroke();
          g.strokeStyle = on ? '#fff' : '#7a4a00';
          g.lineWidth = u * 0.13;
          g.lineCap = g.lineJoin = 'round';
          g.beginPath();
          const c = x + wd / 2,
            e = y + h / 2 + d / 2;
          if (on) {
            g.moveTo(c - u * 0.24, e);
            g.lineTo(c - u * 0.06, e + u * 0.18);
            g.lineTo(c + u * 0.26, e - u * 0.18);
          } else {
            g.moveTo(c, e - u * 0.24);
            g.lineTo(c, e + u * 0.22);
            g.moveTo(c - u * 0.2, e + u * 0.03);
            g.lineTo(c, e + u * 0.23);
            g.lineTo(c + u * 0.2, e + u * 0.03);
          }
          g.stroke();
          continue;
        }
        g.fillStyle = '#0b1d3326';
        g.fillRect(x + u * 0.1, y + h, wd - u * 0.2, u * 0.12);
        g.fillStyle = gr(g, 0, y, 0, y + h, t1, t2);
        rr(g, x, y, wd, h, u * 0.16);
        g.fill();
        g.fillStyle = t0;
        rr(g, x - u * 0.04, y - u * 0.03, wd + u * 0.08, u * 0.27, u * 0.13);
        g.fill();
        g.fillStyle = '#ffffff80';
        rr(g, x + u * 0.08, y + u * 0.01, wd - u * 0.16, u * 0.07, u * 0.04);
        g.fill();
      }
    for (const z of L.sp)
      if (ve(z.x)) {
        const x = X(z.x),
          y = Y(z.y),
          k = Math.abs(s.x - z.x) < 1 && s.vy > 10 ? 0.55 : 0.3;
        g.fillStyle = '#c98a00';
        rr(g, x - u * 0.42, y - u * 0.14, u * 0.84, u * 0.16, u * 0.06);
        g.fill();
        g.strokeStyle = '#8a95a8';
        g.lineWidth = u * 0.07;
        g.beginPath();
        for (let i = 0; i < 5; i++) g.lineTo(x + (i % 2 ? 1 : -1) * u * 0.2, y - u * (0.14 + (i * k) / 4));
        g.stroke();
        g.fillStyle = gr(g, 0, y - u * (k + 0.34), 0, y - u * k, '#fff3a8', '#ffc21f');
        rr(g, x - u * 0.48, y - u * (k + 0.32), u * 0.96, u * 0.22, u * 0.1);
        g.fill();
      }
    for (const h of L.pi)
      if (ve(h.x, h.w)) {
        if (h.t === 'puerta') {
          const on = s.luz >= h.pu,
            k = on ? Math.min(1, (J.t - (J.luzT || 0)) * 3.5) : 0,
            x = X(h.x),
            wd = h.w * u,
            al = u * 4.2,
            y = Y(0) - al - k * al * 1.05;
          g.fillStyle = '#ffffffd0';
          g.fillRect(x - u * 0.12, Y(4.2) - u * 0.2, u * 0.12, u * 4.4);
          g.fillRect(x + wd, Y(4.2) - u * 0.2, u * 0.12, u * 4.4);
          g.save();
          g.beginPath();
          g.rect(x - u * 0.2, -50, wd + u * 0.4, Y(0) + 50);
          g.clip();
          g.fillStyle = gr(g, x, 0, x + wd, 0, '#ff9a8a', '#e5533d', '#b2341f');
          g.fillRect(x, y, wd, al);
          g.fillStyle = '#ffe0a8';
          for (let i = 0; i < 7; i++) g.fillRect(x, y + (al * (i + 0.35)) / 7, wd, u * 0.16);
          g.restore();
          if (!on) bola(g, x + wd / 2, Y(1.1), u * 0.3, '#fff3a8', '#ffc21f', '#c98a00');
        } else if (h.t === 'colgado') {
          const x = X(h.x),
            y = Y(h.y0),
            wd = h.w * u,
            k = Math.max(2, Math.round(h.w / 0.5)),
            a = wd / k;
          g.fillStyle = t1;
          rr(g, x - u * 0.1, -40, wd + u * 0.2, y - u * 0.5 + 40, u * 0.12);
          g.fill();
          g.fillStyle = t0;
          g.fillRect(x - u * 0.1, y - u * 0.7, wd + u * 0.2, u * 0.2);
          for (let i = 0; i < k; i++) pua(x + i * a, y - u * 0.52, a, u * 0.54, 1);
        } else for (let i = 0; i < h.k; i++) pua(X(h.x) + i * u * 0.62, Y(h.y0), u * 0.62, u * 0.62, -1);
      }
    function pua(x, y, a, h, d) {
      g.fillStyle = gr(g, x, 0, x + a, 0, '#ff8a7a', '#e5383b', '#9c1420');
      g.strokeStyle = '#fff';
      g.lineWidth = u * 0.045;
      g.lineJoin = 'round';
      g.beginPath();
      g.moveTo(x + a * 0.04, y);
      g.lineTo(x + a * 0.5, y + d * h);
      g.lineTo(x + a * 0.96, y);
      g.closePath();
      g.fill();
      g.stroke();
    }
    for (const z of L.mo)
      if (!z.ok && ve(z.x)) {
        const k = Math.abs(Math.cos(J.t * 3 + z.x * 0.4)) * 0.3 + 0.7;
        g.drawImage(
          S.estrella,
          X(z.x) - u * 0.29 * k,
          Y(z.y + 0.29 + Math.sin(J.t * 4 + z.x) * 0.05),
          u * 0.58 * k,
          u * 0.58,
        );
      }
    for (const e of L.en)
      if (!e.f && ve(enX(e, s.x)))
        g.drawImage(
          S.abeja,
          X(enX(e, s.x)) - u * 0.62,
          Y(e.y + 0.58 + Math.sin(J.t * 9 + e.b) * 0.05),
          u * 1.24,
          u * 1.16,
        );
    if (J.falla && J.modo === 'muere') {
      const c = J.falla,
        cx = c.b !== undefined ? enX(c, s.x) : c.x + Math.min(c.w, 1) / 2,
        cy =
          c.t === 'puerta'
            ? s.y + 0.4
            : c.b !== undefined
              ? c.y
              : c.y0 !== undefined
                ? c.t === 'colgado'
                  ? c.y0
                  : c.y0 + 0.3
                : c.y - 0.2;
      g.strokeStyle = '#ff3b30';
      g.lineWidth = u * 0.11;
      g.beginPath();
      g.arc(X(cx), Y(cy), u * (0.72 + Math.sin(J.t * 18) * 0.08), 0, 7);
      g.stroke();
    }
    if (J.modo !== 'muere') {
      const sq = J.sq > 0 ? J.sq : J.sq,
        ex = 1 + (J.sq > 0 ? -0.1 : 0),
        r = u * 1.56;
      g.fillStyle = '#0b1d3340';
      g.beginPath();
      g.ellipse(
        X(s.x),
        Y(s.p ? s.p.y : 0) + u * 0.05,
        u * 0.4 * Math.max(0.4, 1 - (s.y - (s.p ? s.p.y : 0)) * 0.15),
        u * 0.09,
        0,
        0,
        7,
      );
      g.fill();
      if (s.suelo && Math.random() < 0.5 && J.modo === 'juega')
        par.push({
          x: s.x - 0.42,
          y: s.y + 0.12,
          vx: -L.v * 0.25,
          vy: 1.5,
          t: 0.3,
          c: AMIGOS[datos.k][1],
          r: 0.09,
        });
      g.save();
      g.translate(X(s.x), Y(s.y + 0.4));
      g.rotate(J.giro);
      g.scale(ex, 2 - ex);
      g.globalAlpha = J.inm > 0 && ((J.t * 14) | 0) % 2 ? 0.45 : 1;
      g.drawImage(S['q' + datos.k], -r / 2, -r * 0.57, r, r);
      g.restore();
      if (J.escudo) {
        g.strokeStyle = '#e6f8ff';
        g.lineWidth = u * 0.06 * J.escudo;
        g.fillStyle = '#bfeaff38';
        g.beginPath();
        g.arc(X(s.x), Y(s.y + 0.42), u * (0.78 + Math.sin(J.t * 6) * 0.03), 0, 7);
        g.fill();
        g.stroke();
      }
    }
    for (const p of par) {
      g.globalAlpha = Math.min(1, p.t * 3);
      g.fillStyle = p.c;
      const r = p.r * u;
      g.fillRect(X(p.x) - r, Y(p.y) - r, r * 2, r * 2);
    }
    g.globalAlpha = 1;
    pintaLetreros(H * (W > H ? 0.34 : 0.3));
  }
  let hA = '';
  function pintaHud() {
    if (!L) return;
    const k = Math.max(0, Math.min(1, J.s.x / L.largo)),
      p = J.modo === 'pasa' ? 100 : Math.floor(k * 100),
      s = p + '|' + datos.s + '|' + nivel;
    if (s === hA) return;
    hA = s;
    $('barra').style.width = p + '%';
    $('mon').textContent = datos.s;
    $('lugar').textContent = nivel;
    $('luego').textContent = nivel + 1;
  }
  const toca = () => {
      if (J.modo === 'juega') brinca();
      J.man = true;
    },
    suelta = () => {
      J.man = false;
    },
    tecla = (k) => {
      if (k === ' ' || k === 'Enter' || k === 'ArrowUp' || k === 'ArrowRight') {
        brinca();
        return true;
      }
    },
    desliza = () => {};
  const PRUEBA = {
    paso1,
    crea,
    gana_,
    nivelDe,
    get L() {
      return L;
    },
  };
  let to = null;
  cv.addEventListener('pointerdown', (e) => {
    audio();
    to = { x: e.clientX, y: e.clientY };
    toca();
  });
  cv.addEventListener('pointermove', (e) => {
    if (!to) return;
    const x = e.clientX - to.x,
      y = e.clientY - to.y;
    if (Math.max(Math.abs(x), Math.abs(y)) > 26) {
      desliza(x, y);
      to = { x: e.clientX, y: e.clientY };
    }
  });
  for (const v of ['pointerup', 'pointercancel'])
    addEventListener(v, () => {
      to = null;
      suelta();
    });
  talla();
  return {
    T,
    AJ,
    J,
    actualiza,
    pinta,
    pintaHud,
    arranca,
    key(k, e) {
      if (e.repeat) return;
      audio();
      if (tecla(k)) e.preventDefault();
    },
    portrait: portrait(),
    get nivel() {
      return nivel;
    },
    get flag() {
      return J.ck;
    },
    stop() {
      if (J.modo === 'pasa') guarda('map', nivel + 1, 0);
      else guarda('map');
      session.oye = false;
    },
    resume() {
      J.modo = 'juega';
      J.sale = 0.6;
      dice({ s: T.niv + ' ' + nivel, b: nomS(nivel), t: 1.2, g: 0.9 });
      cv.focus({ preventScroll: true });
    },
    get test() {
      return PRUEBA;
    },
  };
};
