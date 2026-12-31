'use strict';
window.MochiScene = ({
  $,
  cv,
  g,
  LANG,
  datos,
  session,
  nota,
  ruido,
  son,
  escucha,
  rr,
  gr,
  rad,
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
          ya: '¡Mira!',
          mira: '¡Mira otra vez!',
          mirab: '¡Mira bien!',
          donde: '¿Dónde está la igual?',
          junta: 'Busca las dos iguales',
          otra2: '¿Dónde está la otra?',
          mio: '¡Te toca!',
          suyo: 'Le toca a tu amigo',
        }
      : {
          casi: 'So close!',
          ya: 'Look!',
          mira: 'Look again!',
          mirab: 'Look closely!',
          donde: 'Where is the same one?',
          junta: 'Find two that match',
          otra2: 'Where is the other one?',
          mio: 'Your turn!',
          suyo: 'Your friend’s turn',
        }),
  };
  const AJ = {
    porMundo: 4,
    get niveles() {
      return Math.ceil((datos.n + 80) / 20) * 20;
    },
    PAR: [2, 3, 4, 5, 6, 8, 10], // 4, 6, 8, 10, 12, 16 y 20 cartas: nunca más
    pares: (n) => (n < 5 ? 2 : AJ.PAR[Math.min(6, Math.max(0, Math.floor(dif(n) / 5)))]),
    mira: (n, p) => p * 2 * Math.max(0.3, 0.8 - dif(n) * 0.008) + 0.8, // segundos para verlas antes de voltearlas
    memoria: (n, int) => Math.max(0.05, Math.min(0.75, 0.05 + dif(n) * 0.012 - int * 0.12)), // cuánto recuerda el rival
    paradaCada: 5,
  };
  const SAB = [
      [3, '¡Mira y recuerda!', 'Look and remember!', {}],
      [6, '¡Busca su sombra!', 'Find the shadow!', { ti: 'som' }],
      [7, '¡Número y cantidad!', 'Numbers and dots!', { ti: 'num' }],
      [8, '¡Mira la pelota!', 'Look at the ball!', { ti: 'cas' }],
      [9, '¡Dibujo y palabra!', 'Picture and word!', { ti: 'pal' }],
      [11, '¡Se cambian de lugar!', 'They switch places!', { mue: 1 }],
      [13, '¡Suma y resultado!', 'Add it up!', { ti: 'sum' }],
      [14, '¡Sin mirar antes!', 'No peeking!', { cie: 1 }],
      [16, '¡Grande y chiquita!', 'Big and small letters!', { ti: 'let' }],
    ],
    GRAN = { riv: 1 };
  difficulty.configure(SAB, GRAN);
  let W,
    H,
    D,
    nivel = 1;
  function habla(text) {
    if (!session.mudo) session.speak(text);
  }
  const FRU = [
    ['manzana', 'apple'],
    ['plátano', 'banana'],
    ['fresa', 'strawberry'],
    ['naranja', 'orange'],
    ['uva', 'grape'],
    ['pera', 'pear'],
    ['sandía', 'watermelon'],
    ['piña', 'pineapple'],
  ];
  const hojita = (x, a, b) => {
      x.fillStyle = '#4caf50';
      x.beginPath();
      x.ellipse(a, b, 17, 8, -0.6, 0, 7);
      x.fill();
    },
    palo = (x, a, b) => {
      x.strokeStyle = '#7a5033';
      x.lineWidth = 7;
      x.lineCap = 'round';
      x.beginPath();
      x.moveTo(a, b);
      x.lineTo(a + 5, b - 20);
      x.stroke();
    };
  [
    (x) => {
      bola(x, 62, 84, 38, '#ff9a8a', '#e5383b', '#9c1420');
      bola(x, 90, 84, 38, '#ff8a7a', '#e5383b', '#9c1420');
      palo(x, 76, 54);
      hojita(x, 96, 40);
    },
    (x) => {
      x.strokeStyle = '#e0a800';
      x.lineCap = 'round';
      x.lineWidth = 35;
      x.beginPath();
      x.arc(66, 36, 58, 0.35, 1.9);
      x.stroke();
      x.strokeStyle = '#ffd93b';
      x.lineWidth = 27;
      x.stroke();
      x.strokeStyle = '#fff3a0';
      x.lineWidth = 6;
      x.beginPath();
      x.arc(66, 30, 56, 0.6, 1.7);
      x.stroke();
    },
    (x) => {
      x.fillStyle = rad(x, 75, 80, 54, '#ff9d9d', '#ef3c4c', '#a3142a');
      x.beginPath();
      x.moveTo(75, 134);
      x.bezierCurveTo(18, 96, 22, 42, 75, 50);
      x.bezierCurveTo(128, 42, 132, 96, 75, 134);
      x.fill();
      x.fillStyle = '#ffe08a';
      for (const [a, b] of [
        [54, 72],
        [78, 68],
        [98, 76],
        [64, 94],
        [88, 96],
        [75, 114],
      ]) {
        x.beginPath();
        x.ellipse(a, b, 3, 5, 0, 0, 7);
        x.fill();
      }
      hojita(x, 60, 46);
      x.save();
      x.translate(150, 0);
      x.scale(-1, 1);
      hojita(x, 60, 46);
      x.restore();
    },
    (x) => {
      bola(x, 75, 82, 46, '#ffd49a', '#ff9626', '#c25a00');
      hojita(x, 90, 36);
    },
    (x) => {
      for (const [a, b] of [
        [52, 62],
        [76, 58],
        [100, 62],
        [62, 86],
        [88, 86],
        [75, 110],
      ])
        bola(x, a, b, 18, '#e0bdff', '#9350d8', '#54249a');
      palo(x, 76, 42);
    },
    (x) => {
      x.fillStyle = rad(x, 75, 88, 56, '#f3ffb0', '#b9d93c', '#72921a');
      x.beginPath();
      x.moveTo(75, 34);
      x.bezierCurveTo(100, 38, 94, 64, 112, 86);
      x.bezierCurveTo(134, 140, 16, 140, 38, 86);
      x.bezierCurveTo(56, 64, 50, 38, 75, 34);
      x.fill();
      palo(x, 74, 36);
    },
    (x) => {
      x.fillStyle = '#2e9e4f';
      x.beginPath();
      x.arc(75, 50, 62, 0.1, Math.PI - 0.1);
      x.fill();
      x.fillStyle = '#eaffd8';
      x.beginPath();
      x.arc(75, 50, 53, 0.1, Math.PI - 0.1);
      x.fill();
      x.fillStyle = '#ff5964';
      x.beginPath();
      x.arc(75, 50, 46, 0.1, Math.PI - 0.1);
      x.fill();
      x.fillStyle = '#3a1a1f';
      for (const [a, b] of [
        [52, 66],
        [75, 78],
        [98, 66],
        [64, 60],
        [87, 60],
      ]) {
        x.beginPath();
        x.ellipse(a, b, 3.5, 5.5, 0, 0, 7);
        x.fill();
      }
    },
    (x) => {
      x.fillStyle = rad(x, 75, 92, 48, '#ffe99a', '#f3b52c', '#a86c0c');
      x.beginPath();
      x.ellipse(75, 92, 33, 42, 0, 0, 7);
      x.fill();
      x.strokeStyle = '#a86c0c88';
      x.lineWidth = 3;
      for (let i = -3; i < 4; i++) {
        x.beginPath();
        x.moveTo(75 + i * 13 - 18, 60);
        x.lineTo(75 + i * 13 + 18, 124);
        x.moveTo(75 + i * 13 + 18, 60);
        x.lineTo(75 + i * 13 - 18, 124);
        x.stroke();
      }
      for (let i = -2; i < 3; i++) {
        x.fillStyle = i % 2 ? '#3aa655' : '#5fc56c';
        x.beginPath();
        x.ellipse(75 + i * 9, 34, 7, 24, i * 0.35, 0, 7);
        x.fill();
      }
    },
  ].forEach((f, i) => sp('f' + i, 150, 150, f));

  const COSAS = [
    ['o0', 'rana', 'frog'],
    ['o1', 'conejo', 'rabbit'],
    ['o2', 'gato', 'cat'],
    ['o3', 'oso', 'bear'],
    ['o4', 'panda', 'panda'],
    ['o5', 'pulpo', 'octopus'],
    ['o6', 'dragón', 'dragon'],
    ['o7', 'robot', 'robot'],
    ['o10', 'pingüino', 'penguin'],
    ...FRU.slice(0, 7).map((f, i) => ['f' + i, f[0], f[1]]),
    ['vaca', 'vaca', 'cow'],
    ['arbol', 'árbol', 'tree'],
    ['palma', 'palmera', 'palm tree'],
    ['helado', 'helado', 'ice cream'],
    ['nievito', 'muñeco de nieve', 'snowman'],
    ['estrella', 'estrella', 'star'],
    ['sombrilla', 'sombrilla', 'umbrella'],
    ['paleta', 'paleta', 'lollipop'],
  ].map((c) => ({
    s: c[0],
    w: LANG === 'en' ? (c[2] === 'grape' ? 'grapes' : c[2]) : c[1] === 'uva' ? 'uvas' : c[1],
  }));
  for (const c of COSAS) {
    const i = S[c.s];
    sp('n_' + c.s, i.width, i.height, (x, w, h) => {
      x.drawImage(i, 0, 0);
      x.globalCompositeOperation = 'source-in';
      x.fillStyle = '#34497a';
      x.fillRect(0, 0, w, h);
    });
  }
  sp('dorso', 240, 300, (x, w, h) => {
    x.fillStyle = '#176550';
    rr(x, 0, 0, w, h, 40);
    x.fill();
    x.fillStyle = gr(x, 0, 0, 0, h, '#46b889', '#1f8a6a');
    rr(x, 9, 9, w - 18, h - 18, 33);
    x.fill();
    x.strokeStyle = '#ffffff70';
    x.lineWidth = 6;
    rr(x, 22, 22, w - 44, h - 44, 24);
    x.stroke();
    for (const [a, b] of [
      [52, 56],
      [188, 56],
      [52, 244],
      [188, 244],
    ])
      x.drawImage(S.estrella, a - 20, b - 20, 40, 40);
    x.fillStyle = '#ffffff38';
    x.beginPath();
    x.arc(120, 150, 66, 0, 7);
    x.fill();
    x.fillStyle = '#fff';
    for (const [a, b, r] of [
      [120, 170, 34],
      [80, 132, 15],
      [106, 112, 16],
      [136, 112, 16],
      [162, 132, 15],
    ]) {
      x.beginPath();
      x.arc(a, b, r, 0, 7);
      x.fill();
    }
  });
  const PEL = ['#e5383b', '#2f7de0', '#f2b400', '#2f9e55', '#8f5ad8'];
  /* ============ BARAJA: reglas puras ============ */
  const baraja_ = (a, R) => {
    a = [...a];
    for (let i = a.length - 1; i > 0; i--) {
      const j = (R() * (i + 1)) | 0;
      [a[i], a[j]] = [a[j], a[i]];
    }
    return a;
  };
  const im = (c) => ({ t: 'im', s: c.s }),
    tx = (s, g) => ({ t: 'tx', s: '' + s, g });
  function pares_(ti, k, R) {
    const o = [],
      rr_ = baraja_(COSAS, R);
    if (ti === 'som') for (const c of rr_.slice(0, k)) o.push([im(c), { t: 'im', s: 'n_' + c.s }, c.w]);
    else if (ti === 'num')
      for (const v of baraja_([1, 2, 3, 4, 5, 6, 7, 8, 9, 10], R).slice(0, k))
        o.push([tx(v, 1), { t: 'pu', v }, '' + v]);
    else if (ti === 'pal')
      for (const c of rr_.filter((c) => c.w.length < 9).slice(0, k)) o.push([im(c), tx(c.w), c.w]);
    else if (ti === 'sum') {
      for (const v of baraja_([2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12], R).slice(0, k)) {
        const a = 1 + ((R() * (v - 1)) | 0);
        o.push([tx(a + '+' + (v - a), 1), tx(v, 1), `${a} ${LANG === 'en' ? 'plus' : 'más'} ${v - a}, ${v}`]);
      }
    } else if (ti === 'let')
      for (const l of baraja_([...'ABDEFGHMNQRT'], R).slice(0, k)) o.push([tx(l, 1), tx(l.toLowerCase(), 1), l]);
    else if (ti === 'cas') {
      const am = COSAS.slice(0, 9),
        q = baraja_(am, R).slice(0, Math.ceil(k / 3) + (k > 3 ? 0 : 0)),
        t = [];
      for (const c of q) for (let e = 0; e < 5; e++) t.push([c, e]);
      const u = [];
      for (const c of q)
        u.push(
          ...baraja_(
            t.filter((z) => z[0] === c),
            R,
          ).slice(0, 3),
        );
      for (const [c, e] of u.slice(0, k)) o.push([{ t: 'ca', s: c.s, c: e }, { t: 'ca', s: c.s, c: e }, c.w]);
    } else for (const c of rr_.slice(0, k)) o.push([im(c), im(c), c.w]);
    return o;
  }
  function crea(n, int = 0) {
    const R = azar(n * 5113 + int * 977 + 29),
      s = sabor(n);
    if (n === 1) {
      const r = [];
      const c = baraja_(COSAS.slice(0, 16), R);
      for (let i = 0; i < 4; i++) {
        const k = i < 2 ? 2 : 3,
          a = c[i * 4],
          o = baraja_([a, ...c.slice(i * 4 + 1, i * 4 + k)], R);
        r.push({
          fi: [1, k],
          c: [{ f: im(a), p: 0, w: a.w }, ...o.map((q, j) => ({ f: im(q), p: q === a ? 0 : j + 1, w: q.w }))],
        });
      }
      return { busca: 1, vista: 1, r };
    }
    if (n === 2) return { vista: 1, r: [2, 3].map((k) => mazo('dib', k, R)) };
    const k = AJ.pares(n);
    return { ti: s.ti, riv: s.riv, mue: s.mue, cie: s.cie && !int, r: [mazo(s.ti, k, R)] };
  }
  function mazo(ti, k, R) {
    const P = pares_(ti, k, R),
      c = [];
    P.forEach(([a, b, w], p) => {
      c.push({ f: a, p, w }, { f: b, p, w });
    });
    return { c: baraja_(c, R), k };
  }
  /* ============ JUEGO ============ */
  const J = {
    modo: 'menu',
    t: 0,
    f: '',
    ft: 0,
    sel: -1,
    ro: 0,
    fa: 0,
    to: 0,
    ne: 0,
    pide: 0,
    pd: 0,
    muere: 0,
    pasa: 0,
    sac: 0,
    int: 0,
    cu: -1,
    oc: 0,
    yo: 0,
    el: 0,
    tu: 0,
    ej: null,
  };
  let N_ = null,
    CA = [],
    par = [],
    cielo = null,
    ME = {};
  const RV = () => (datos.k === 10 ? 'o0' : 'o10');
  function empieza() {
    N_ = crea(nivel, J.int);
    Object.assign(J, { ro: 0, fa: 0, to: 0, ne: 0, pide: 0, pd: 0, yo: 0, el: 0, tu: 0 });
    J.ej = null;
    if (N_.ti) {
      const R = azar(nivel * 31 + 5),
        us = new Set(N_.r[0].c.map((c) => JSON.stringify(c.f)));
      const e =
        N_.ti === 'cas'
          ? null
          : pares_(N_.ti, 10, R).find(([a, b]) => !us.has(JSON.stringify(a)) && !us.has(JSON.stringify(b)));
      J.ej = e || pares_(N_.ti, 1, R)[0];
    }
    J.tot = N_.r.reduce((a, r) => a + (N_.busca ? 1 : r.k), 0);
    J.he = 0;
    reparte();
  }
  function reparte() {
    const r = N_.r[J.ro];
    ME = {};
    par = [];
    CA = r.c.map((c, i) => ({
      ...c,
      sl: i,
      an: N_.vista ? 1 : 0,
      ab: !!N_.vista,
      ok: 0,
      sa: 0,
      lle: -i * 0.06 - 0.1,
      vi: 0,
      wi: 0,
      dx: 0,
      dy: 0,
    }));
    J.sel = N_.busca ? 0 : -1;
    J.oc = 0;
    J.f = 'reparte';
    J.ft = 0.5 + CA.length * 0.06;
    cielo = null;
    talla();
  }
  function arranca(n) {
    session.reset();
    nivel = n;
    J.int = 0;
    Object.assign(J, { modo: 'juega', muere: 0, pasa: 0, sac: 0, cu: -1 });
    clear();
    empieza();
    dice({ s: T.niv + ' ' + n, b: nomS(n) || (n === 1 ? T.donde : T.junta), t: n < 3 ? 1.9 : 1.5, g: 0.8 });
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
        w = (80 + Math.random() * 260) * v * D;
      par.push({
        x,
        y,
        vx: Math.cos(a) * w,
        vy: Math.sin(a) * w - 60 * D,
        t: 0.7,
        c: Array.isArray(c) ? c[i % c.length] : c,
        r: (4 + Math.random() * 5) * D,
      });
    }
  };
  const viva = () => J.modo === 'juega' && J.f === 'turno' && !J.tu,
    quedan_ = () => CA.filter((c) => !c.ok);
  /* después de repartir: se miran, se voltean y se juega */
  function sigueF() {
    if (N_.vista && J.f === 'reparte') {
      J.f = 'turno';
      return;
    }
    if (J.f === 'reparte') {
      if (N_.cie) {
        J.f = 'turno';
        return;
      }
      for (const c of CA) c.ab = true;
      J.f = 'mira';
      J.ft = J.fm = AJ.mira(nivel, CA.length / 2);
      son.pasa();
      return;
    }
    if (J.f === 'mira') {
      for (const c of CA) c.ab = false;
      ruido(0.2, 0.2, 900, 400);
      if (N_.mue) {
        J.f = 'cambia';
        J.nc = Math.min(5, 2 + ((dif(nivel) / 14) | 0));
        J.ft = 0.6;
      } else J.f = 'turno';
      return;
    }
    if (J.f === 'cambia') {
      if (J.nc-- > 0) {
        const a = (Math.random() * CA.length) | 0;
        let b = (a + 1 + ((Math.random() * (CA.length - 1)) | 0)) % CA.length;
        const A_ = CA[a],
          B_ = CA[b],
          pa = pos(A_.sl),
          pb = pos(B_.sl);
        [A_.sl, B_.sl] = [B_.sl, A_.sl];
        A_.dx = pa[0] - pb[0];
        A_.dy = pa[1] - pb[1];
        B_.dx = -A_.dx;
        B_.dy = -A_.dy;
        A_.br = B_.br = 1;
        nota(440, 0.12, 0.14, 'triangle');
        nota(660, 0.14, 0.12, 'triangle', 0.12);
        J.ft = Math.max(0.6, 1.05 - dif(nivel) * 0.006);
      } else J.f = 'turno';
      return;
    }
    if (J.f === 'asoma') {
      for (const c of CA) if (!c.ok && c !== CA[J.sel]) c.ab = !!N_.vista;
      J.f = 'turno';
      return;
    }
    if (J.f === 'mide') resuelve();
    else if (J.f === 'falla') {
      for (const c of CA)
        if (c.mal) {
          c.mal = 0;
          if (!N_.vista) c.ab = false;
        }
      J.sel = N_.busca ? 0 : -1;
      J.f = 'turno';
      if (N_.riv) cambiaTurno();
      else if (!N_.vista) {
        if (J.fa === 2 && !J.pd) {
          J.pd = 1;
          J.pide = session.mic ? 2.8 : 1.4;
          session.oye = !!session.mic;
          $('pide').classList.add('on');
        } else if (J.fa >= 4) {
          J.fa = 0;
          asoma(1.7);
        }
      }
    }
  }
  function asoma(t) {
    for (const c of CA)
      if (!c.ok) {
        c.ab = true;
        c.vi = 1;
      }
    J.f = 'asoma';
    J.ft = t;
    son.muelle();
    dice({ s: T.mira, t: 1, g: 0.5, c: '#ffd84d' });
  }
  function cambiaTurno() {
    J.tu = J.tu ? 0 : 1;
    J.tq = 1;
    nota(J.tu ? 392 : 587, 0.16, 0.16, 'triangle');
  }
  function abre(i) {
    const c = CA[i];
    if (!c || c.ok || i === J.sel || c.mal) return;
    c.ab = true;
    c.vi = 1;
    ME[i] = 1;
    J.oc = 0;
    c.sa = 0.2;
    nota(523 + (i % 5) * 60, 0.09, 0.14, 'triangle');
    if (J.sel < 0) {
      J.sel = i;
      if (!J.tu && !/^(sum)$/.test(N_.ti || '')) habla(c.w);
      return;
    }
    J.o2 = i;
    J.f = 'mide';
    J.ft = N_.vista ? 0.35 : 0.6;
  }
  function resuelve() {
    const a = CA[J.sel],
      b = CA[J.o2];
    if (a.p === b.p) {
      a.ok = b.ok = 1;
      a.lu = b.lu = 1;
      J.he++;
      J.fa = 0;
      J.ra = (J.ra || 0) + 1;
      for (const c of [a, b]) {
        const [x, y] = pos(c.sl);
        chispa(x, y, ['#ffd84d', '#fff', '#8be28a', '#ff8fc4'], 12);
      }
      [523, 659, 784].forEach((f, k) => nota(f * (1 + Math.min(4, J.ra) * 0.06), 0.2, 0.18, 'triangle', k * 0.07));
      habla(b.w);
      if (J.tu) J.el++;
      else {
        J.yo++;
        gana1(2);
      }
      J.sel = -1;
      if (N_.busca || !quedan_().length) {
        J.f = 'lleno';
        J.ft = 0.9;
        return;
      }
      J.f = 'turno';
      if (J.tu) J.tq = 0.9;
      return;
    }
    J.ra = 0;
    J.to++;
    if (!J.tu) J.fa++;
    a.mal = N_.busca ? 0 : 1;
    b.mal = 1;
    a.sa = b.sa = 0.35;
    nota(220, 0.18, 0.14, 'triangle');
    J.f = 'falla';
    J.ft = N_.vista ? 0.6 : nivel < 10 ? 1.5 : 1.15;
  }
  /* el amigo rival juega limpio: solo sabe lo que ya se vio en la mesa */
  function juegaEl(dt) {
    if ((J.tq -= dt) > 0) return;
    const L = CA.map((c, i) => i).filter((i) => !CA[i].ok),
      m = AJ.memoria(nivel, J.int),
      sabe = (i) => ME[i] && (CA[i].sabe ??= Math.random() < m);
    let i;
    if (J.sel < 0) {
      for (const a of L) for (const b of L) if (a < b && CA[a].p === CA[b].p && sabe(a) && sabe(b)) i = a;
      if (i === undefined) {
        const q = L.filter((a) => !ME[a]);
        i = (q.length ? q : L)[(Math.random() * (q.length || L.length)) | 0];
      }
    } else {
      i = L.find((a) => a !== J.sel && CA[a].p === CA[J.sel].p && sabe(a));
      if (i === undefined) {
        const q = L.filter((a) => a !== J.sel);
        i = q[(Math.random() * q.length) | 0];
      }
    }
    J.tq = 1;
    abre(i);
  }
  function acaba() {
    if (N_.riv && J.el > J.yo) {
      J.modo = 'muere';
      J.muere = 2.6;
      son.pierde();
      dice({ s: T.casi, b: `${J.yo} - ${J.el}`, t: 2.4, g: 0.9, c: '#bfe0ff' });
      return;
    }
    J.modo = 'pasa';
    J.pasa = 2.8;
    gana1(J.to <= CA.length * 0.3 ? 8 : 5);
    subeNivel();
  }
  function actualiza(dt) {
    J.t += dt;
    musica();
    letreros(dt);
    J.sac = Math.max(0, J.sac - dt);
    for (const c of CA) {
      c.lle += dt * 2.6;
      c.an += ((c.ab ? 1 : 0) - c.an) * Math.min(1, dt * 13);
      c.sa = Math.max(0, c.sa - dt);
      c.lu = Math.max(0, (c.lu || 0) - dt * 0.8);
      const k = Math.exp(-dt * (c.br ? 4.5 : 9));
      c.dx *= k;
      c.dy *= k;
      if (Math.abs(c.dx) + Math.abs(c.dy) < 2) c.br = 0;
    }
    for (const p of par) {
      p.t -= dt;
      p.x += p.vx * dt;
      p.y += p.vy * dt;
      p.vy += 500 * D * dt;
    }
    par = par.filter((p) => p.t > 0);
    if (J.pide > 0) {
      J.pide -= dt;
      const v = escucha(dt);
      if (v || J.pide <= 0) {
        J.pide = 0;
        session.oye = false;
        $('pide').classList.remove('on');
        if (J.f === 'turno') {
          if (v) asoma(2.6);
          else {
            const L = quedan_().filter((c) => c !== CA[J.sel]),
              a = L[(Math.random() * L.length) | 0];
            for (const c of L) if (a && c.p === a.p) c.wi = 1.6;
          }
        }
      }
    } else escucha(dt);
    for (const c of CA) c.wi = Math.max(0, c.wi - dt);
    if (J.modo === 'muere') {
      if ((J.muere -= dt) <= 0) {
        J.int++;
        J.modo = 'juega';
        empieza();
        dice({ s: T.niv + ' ' + nivel, t: 1, g: 0.7 });
      }
      pintaHud();
      return;
    }
    if (J.modo === 'pasa') {
      if ((J.pasa -= dt) <= 0) {
        nivel++;
        J.int = 0;
        J.modo = 'juega';
        empieza();
        dice({ s: T.niv + ' ' + nivel, b: nomS(nivel) || T.junta, t: 1.5, g: 0.8 });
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
    if (J.f === 'turno') {
      if (J.tu) juegaEl(dt);
      else {
        J.oc += dt;
        if (J.oc > (N_.vista ? 3 : 3.8) && (nivel < 16 || N_.vista) && !N_.riv) {
          J.oc = 1;
          if (J.sel >= 0) {
            const c = CA.find((c, i) => i !== J.sel && !c.ok && c.p === CA[J.sel].p);
            if (c && (c.vi || N_.vista)) c.wi = 1.2;
          } else if (N_.vista) {
            const a = quedan_()[0];
            if (a) a.wi = 1.2;
          }
        }
      }
    } else if ((J.ft -= dt) <= 0) {
      if (J.f === 'lleno') {
        if (J.ro < N_.r.length - 1) {
          J.ro++;
          reparte();
        } else acaba();
      } else sigueF();
    }
    pintaHud();
  }

  /* ============ PINTAR ============ */
  const cam = {};
  function talla() {
    D = Math.min(devicePixelRatio || 1, 2);
    W = cv.width = (innerWidth * D) | 0;
    H = cv.height = (innerHeight * D) | 0;
    if (!N_) return;
    const pe = innerWidth < 700,
      ar = (pe ? (N_.riv ? 212 : 190) : N_.riv ? 166 : 150) * D * (innerHeight < 460 ? 0.86 : 1),
      ab = (pe ? 26 : 18) * D,
      la = 14 * D,
      AW = W - la * 2,
      AH = H - ar - ab,
      n = CA.length;
    let m = { h: 0 };
    const pr = (fi) => {
      const c = Math.max(...fi),
        h = Math.min(AH / fi.length, AW / c / 0.8, 300 * D);
      if (h > m.h) m = { h, fi };
    };
    if (N_.busca) pr(N_.r[J.ro].fi);
    else for (let c = 2; c <= n; c++) if (n % c === 0) pr(Array(n / c).fill(c));
    if (n === 10 && !N_.busca) pr([3, 4, 3]);
    const h = m.h * 0.94,
      w = h * 0.8;
    Object.assign(cam, {
      pe,
      ar,
      fi: m.fi,
      h,
      w,
      gh: m.h,
      gw: m.h * 0.8,
      x: W / 2,
      y: ar + (AH - m.h * m.fi.length) / 2,
    });
  }
  addEventListener('resize', talla);
  function pos(sl) {
    let f = 0,
      k = sl;
    while (k >= cam.fi[f]) {
      k -= cam.fi[f];
      f++;
    }
    const n = cam.fi[f];
    return [cam.x + (k - (n - 1) / 2) * cam.gw, cam.y + (f + 0.5) * cam.gh];
  }
  const TI = (n) => ORDEN[(((n - 1) / AJ.porMundo) | 0) % 5];
  function fondoC() {
    const m = M[TI(nivel)],
      c = document.createElement('canvas');
    c.width = W;
    c.height = H;
    const x = c.getContext('2d');
    x.fillStyle = gr(x, 0, 0, 0, H, ...m.c);
    x.fillRect(0, 0, W, H);
    if (m.luz) {
      x.fillStyle = '#fff';
      for (let i = 0; i < 60; i++)
        x.fillRect((((i * 137.5) % 997) / 997) * W, (((i * 53) % 100) / 100) * H * 0.7, 3 * D, 3 * D);
    }
    x.fillStyle = m.mon[0];
    x.beginPath();
    x.ellipse(W * 0.2, H * 1.02, W * 0.5, H * 0.32, 0, 0, 7);
    x.ellipse(W * 0.85, H * 1.04, W * 0.55, H * 0.38, 0, 0, 7);
    x.fill();
    x.fillStyle = m.a;
    x.beginPath();
    x.ellipse(W * 0.5, H * 1.18, W * 0.9, H * 0.36, 0, 0, 7);
    x.fill();
    cielo = c;
  }
  const texto = (t, x, y, f, c = '#1B3A4B', b) => {
    g.font = `700 ${f}px Fredoka`;
    g.textAlign = 'center';
    g.textBaseline = 'middle';
    if (b) {
      g.lineJoin = 'round';
      g.lineWidth = f * 0.2;
      g.strokeStyle = b;
      g.strokeText(t, x, y);
    }
    g.fillStyle = c;
    g.fillText(t, x, y);
    g.textBaseline = 'alphabetic';
  };
  /* la cara de una carta, dentro de w por h */
  function cara_(f, w, h) {
    if (f.t === 'im' || f.t === 'ca') {
      const s = S[f.s],
        k =
          Math.min((w * 0.88) / s.width, (h * (f.t === 'ca' ? 0.62 : 0.8)) / s.height) *
          (s.width === 200 && !f.s.startsWith('n_f') ? 1.18 : 1);
      g.drawImage(
        s,
        (-s.width * k) / 2,
        (-s.height * k) / 2 - (f.t === 'ca' ? h * 0.1 : 0),
        s.width * k,
        s.height * k,
      );
      if (f.t === 'ca') bola(g, 0, h * 0.31, h * 0.12, '#fff', PEL[f.c], PEL[f.c]);
    } else if (f.t === 'pu') {
      const c = Math.min(f.v, f.v < 5 ? 2 : f.v < 7 ? 3 : f.v < 9 ? 2 : f.v === 9 ? 3 : 5),
        q = f.v >= 7 && f.v < 9 ? 4 : 0,
        nf = q ? 2 : Math.ceil(f.v / c),
        cc = q || c,
        r = Math.min((w / cc) * 0.36, h * 0.1);
      for (let i = 0; i < f.v; i++) {
        const a = (i / cc) | 0,
          en = Math.min(cc, f.v - a * cc);
        bola(
          g,
          ((i % cc) - (en - 1) / 2) * r * 2.45,
          (a - (nf - 1) / 2) * r * 2.6,
          r,
          '#ffb6a8',
          '#ef5a4a',
          '#b8322a',
        );
      }
    } else {
      const f0 = f.g ? h * 0.52 : h * 0.24;
      g.font = `700 ${f0}px Fredoka`;
      const q = Math.min(f0, (f0 * w * 0.84) / g.measureText(f.s).width);
      texto(f.s, 0, h * 0.02, q, f.g ? '#2f62b8' : '#1B3A4B');
    }
  }
  function carta(c, i) {
    const { w, h } = cam;
    let [x, y] = pos(c.sl);
    x += c.dx;
    y += c.dy;
    const e = Math.min(1, Math.max(0, c.lle));
    if (e <= 0) return;
    y += (1 - e * (2 - e)) * H * 0.7;
    const se = i === J.sel,
      a = Math.abs(1 - 2 * Math.max(0, Math.min(1, c.an))),
      fr = c.an > 0.5;
    let k = 1 + (se ? 0.05 + Math.sin(J.t * 6) * 0.012 : 0) + (c.sa > 0 && !c.mal ? 0.05 : 0) + (c.lu || 0) * 0.1;
    if (c.ok) k *= 0.94;
    if (c.br) k *= 1.08;
    g.save();
    g.translate(x + (c.mal && c.sa > 0 ? Math.sin(J.t * 48) * w * 0.05 : 0), y);
    if (c.wi > 0) g.rotate(Math.sin(c.wi * 20) * 0.07);
    g.scale(Math.max(0.03, a) * k, k);
    g.globalAlpha = c.ok && !c.lu ? 0.62 : 1;
    g.fillStyle = '#143a5240';
    rr(g, -w / 2, -h / 2 + h * 0.035, w, h, w * 0.16);
    g.fill();
    if (fr) {
      g.fillStyle = '#fff';
      rr(g, -w / 2, -h / 2, w, h, w * 0.16);
      g.fill();
      g.fillStyle = c.ok ? '#d9f3d6' : '#e3f1fb';
      rr(g, -w * 0.43, -h / 2 + w * 0.07, w * 0.86, h - w * 0.14, w * 0.11);
      g.fill();
      g.lineWidth = w * 0.045;
      g.strokeStyle = c.ok ? '#4fb86a' : c.mal ? '#ff914a' : se ? '#F6B400' : '#d7e3ec';
      rr(g, -w / 2 + w * 0.03, -h / 2 + w * 0.03, w * 0.94, h - w * 0.06, w * 0.13);
      g.stroke();
      cara_(c.f, w * 0.9, h * 0.92);
    } else g.drawImage(S.dorso, -w / 2, -h / 2, w, h);
    g.globalAlpha = 1;
    if (c.ok && fr) {
      const r = w * 0.13;
      g.fillStyle = '#2f9e66';
      g.beginPath();
      g.arc(w * 0.36, -h * 0.38, r, 0, 7);
      g.fill();
      g.strokeStyle = '#fff';
      g.lineWidth = r * 0.3;
      g.lineCap = g.lineJoin = 'round';
      g.beginPath();
      g.moveTo(w * 0.36 - r * 0.45, -h * 0.38);
      g.lineTo(w * 0.36 - r * 0.08, -h * 0.38 + r * 0.38);
      g.lineTo(w * 0.36 + r * 0.48, -h * 0.38 - r * 0.36);
      g.stroke();
    }
    if (J.cu === i && J.modo === 'juega') {
      g.strokeStyle = '#ff4f6e';
      g.lineWidth = w * 0.06;
      rr(g, -w / 2 - w * 0.05, -h / 2 - w * 0.05, w * 1.1, h + w * 0.1, w * 0.2);
      g.stroke();
    }
    g.restore();
  }
  function pinta() {
    if (!cielo || cielo.width !== W || cielo.height !== H) fondoC();
    g.setTransform(1, 0, 0, 1, 0, 0);
    g.drawImage(cielo, 0, 0);
    if (N_.busca) {
      const [x, y] = pos(0);
      g.fillStyle = '#ffffff50';
      g.beginPath();
      g.arc(x, y, cam.h * 0.72, 0, 7);
      g.fill();
    }
    const o = CA.map((c, i) => i).sort(
      (a, b) => (CA[a].br || 0) - (CA[b].br || 0) || (a === J.sel) - (b === J.sel),
    );
    for (const i of o) carta(CA[i], i);
    for (const p of par) {
      g.globalAlpha = Math.min(1, p.t * 3);
      g.fillStyle = p.c;
      g.beginPath();
      g.arc(p.x, p.y, p.r, 0, 7);
      g.fill();
    }
    g.globalAlpha = 1;
    tira();
    pintaLetreros(H * 0.5);
  }
  /* la tira de arriba dice siempre qué hay que hacer */
  function tira() {
    const pe = cam.pe,
      h = (pe ? 56 : 54) * D * (innerHeight < 460 ? 0.8 : 1),
      y = (pe ? 120 : 84) * D * (innerHeight < 460 ? 0.9 : 1),
      b = (w, c = '#fffffff2') => {
        g.fillStyle = '#143a5230';
        rr(g, W / 2 - w / 2, y + 4 * D, w, h, h / 2);
        g.fill();
        g.fillStyle = c;
        rr(g, W / 2 - w / 2, y, w, h, h / 2);
        g.fill();
      },
      cy = y + h / 2;
    if (J.f === 'mira') {
      const w = Math.min(W * 0.8, 330 * D);
      b(w, '#1B3A4B');
      g.save();
      rr(g, W / 2 - w / 2, y, w, h, h / 2);
      g.clip();
      g.fillStyle = '#f0a100';
      g.fillRect(W / 2 - w / 2, y, w * Math.max(0, J.ft / J.fm), h);
      g.restore();
      g.strokeStyle = '#fff';
      g.lineWidth = 3 * D;
      rr(g, W / 2 - w / 2, y, w, h, h / 2);
      g.stroke();
      texto(T.mirab, W / 2, cy + 2 * D, h * 0.46, '#fff', '#1B3A4B');
      return;
    }
    if (N_.riv) {
      const w = Math.min(W * 0.86, 340 * D),
        l = (k, s, p, me) => {
          const x = W / 2 + k * w * 0.25,
            on = me === (J.tu ? 0 : 1) && J.modo === 'juega';
          g.fillStyle = on ? '#F6D88A' : '#fffffff0';
          rr(g, x - w * 0.24, y, w * 0.48, h, h / 2);
          g.fill();
          if (on) {
            g.strokeStyle = '#fff';
            g.lineWidth = 4 * D;
            g.stroke();
          }
          const e = h * (on ? 1.35 + Math.abs(Math.sin(J.t * 5)) * 0.1 : 1.1);
          g.drawImage(S[s], x - w * 0.17 - e / 2, cy - e * 0.54, e, e);
          texto(p, x + w * 0.1, cy + 2 * D, h * 0.62);
        };
      l(-1, 'o' + datos.k, J.yo, 1);
      l(1, RV(), J.el, 0);
      if (J.f === 'turno' && J.tu && J.sel < 0) texto(T.suyo, W / 2, y + h + 18 * D, 17 * D, '#fff', '#1B3A4B');
      else if (!J.tu && J.f === 'turno' && J.sel < 0 && J.oc < 2)
        texto(T.mio, W / 2, y + h + 18 * D, 17 * D, '#fff', '#1B3A4B');
      return;
    }
    if (J.ej && /turno|mide|falla|asoma|cambia|lleno|reparte/.test(J.f)) {
      const w = 230 * D,
        e = h * 1.12;
      b(w);
      for (const s of [-1, 1]) {
        g.save();
        g.translate(W / 2 + s * 62 * D, cy);
        g.fillStyle = '#fff';
        g.strokeStyle = '#c9d8e4';
        g.lineWidth = 3 * D;
        rr(g, -e * 0.48, -e * 0.52, e * 0.96, e * 1.04, 10 * D);
        g.fill();
        g.stroke();
        cara_(J.ej[s < 0 ? 0 : 1], e * 0.92, e);
        g.restore();
      }
      texto('=', W / 2, cy, h * 0.7);
      return;
    }
    const t = N_.busca
      ? T.donde
      : J.sel >= 0 && (nivel < 12 || N_.vista)
        ? T.otra2
        : N_.vista || nivel < 12
          ? T.junta
          : '';
    if (t) {
      g.font = `700 ${h * 0.42}px Fredoka`;
      const w = g.measureText(t).width + h * 1.1;
      b(w);
      texto(t, W / 2, cy + 2 * D, h * 0.42);
    }
  }
  let hA = '';
  function pintaHud() {
    if (!N_) return;
    const p = J.modo === 'pasa' ? 100 : (J.he / J.tot) * 100,
      s = (p | 0) + '|' + datos.s + nivel;
    if (s === hA) return;
    hA = s;
    $('barra').style.width = p + '%';
    $('mon').textContent = datos.s;
    $('lugar').textContent = nivel;
    $('luego').textContent = nivel + 1;
  }

  const cual = (x, y) =>
    CA.findIndex((c) => {
      const [a, b] = pos(c.sl);
      return Math.abs(x - a) < cam.gw * 0.5 && Math.abs(y - b) < cam.gh * 0.5;
    });
  cv.addEventListener('pointerdown', (e) => {
    audio();
    J.cu = -1;
    if (viva()) {
      const i = cual(e.clientX * D, e.clientY * D);
      if (i >= 0) abre(i);
    } else if (J.f === 'mira' && J.modo === 'juega' && J.fm - J.ft > 1.2 && nivel > 9) J.ft = Math.min(J.ft, 0.05);
  });
  const tecla = (k) => {
    const d = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1] }[k];
    if (d) {
      if (J.cu < 0 || !CA[J.cu]) {
        J.cu = CA.findIndex((c, i) => !c.ok && i !== J.sel);
        return true;
      }
      const [x, y] = pos(CA[J.cu].sl);
      let m = 1e9,
        q = -1;
      CA.forEach((c, i) => {
        if (i === J.cu) return;
        const [a, b] = pos(c.sl),
          u = (a - x) * d[0] + (b - y) * d[1],
          v = Math.abs((a - x) * d[1]) + Math.abs((b - y) * d[0]);
        if (u > 4 && u + v * 2 < m) {
          m = u + v * 2;
          q = i;
        }
      });
      if (q >= 0) {
        J.cu = q;
        nota(440, 0.04, 0.06);
      }
      return true;
    }
    if (k === ' ' || k === 'Enter') {
      if (J.cu < 0) J.cu = CA.findIndex((c, i) => !c.ok && i !== J.sel);
      if (viva() && J.cu >= 0) abre(J.cu);
      return true;
    }
  };
  const PRUEBA = {
    crea,
    pos,
    abre,
    viva,
    get CA() {
      return CA;
    },
    get N() {
      return N_;
    },
    get cam() {
      return cam;
    },
    cual,
  };

  return {
    title: LANG === 'es' ? 'Memoria de Mochi' : 'Mochi Memory',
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
