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
  const { AMIGOS, dice, clear, guarda, subeNivel, parada, gana1, letreros, pintaLetreros, portrait } = friends;
  const { dif, sabor, nomS } = difficulty;
  const T = {
    ...friends.T,
    ...(LANG === 'es'
      ? {
          casi: '¡Casi!',
          ya: '¡Vamos!',
          como: 'Busca la puerta que da más',
          bordo: '¡Todos a bordo!',
          faltan: 'Faltaron #',
          falta1: 'Faltó 1',
          extra: '¡Sobran! +# estrellas',
          sobra: 'sobra #',
          di: { '+': 'más', '-': 'menos', x: 'por', '/': 'entre' },
        }
      : {
          casi: 'So close!',
          ya: 'Let’s go!',
          como: 'Find the gate that gives you more',
          bordo: 'All aboard!',
          faltan: '# more to go',
          falta1: '1 more to go',
          extra: 'Extra friends! +# stars',
          sobra: '# left over',
          di: { '+': 'plus', '-': 'minus', x: 'times', '/': 'divided by' },
        }),
  };
  const AJ = {
    porMundo: 4,
    get niveles() {
      return Math.ceil((datos.n + 80) / 20) * 20;
    },
    vel: (n) => 880 + 320 * (1 - Math.exp(-n / 40)), // pasos por segundo
    piensa: (n) => (n < 5 ? 0.4 : n < 15 ? 0.48 : n < 40 ? 0.56 : 0.64), // cuánto baja la velocidad al acercarse a unas puertas
    puertas: (n) => Math.min(9, (n < 3 ? 3 : 4) + Math.floor(dif(n) * 0.12)),
    tope: (n) => (n < 3 ? 15 : n < 6 ? 25 : n < 11 ? 45 : n < 21 ? 100 : n < 41 ? 200 : n < 81 ? 400 : 999), // hasta qué número se cuenta
    meta: (n) => Math.min(0.92, 0.5 + dif(n) * 0.014), // qué parte del mejor camino hace falta para llenar el bus
    paradaCada: 5,
  };
  const SAB = [
      [3, '¡Unas suman y otras quitan!', 'Some add, some take away!', { op: ['sr'] }],
      [4, '¡El doble!', 'Double it!', { op: ['d'] }],
      [6, '¡Nubes gruñonas!', 'Grumpy clouds!', { nub: 1, op: ['r'] }],
      [7, '¡Tres puertas!', 'Three gates!', { tres: 1 }],
      [8, '¡Charcos resbalosos!', 'Slippery puddles!', { cha: 1 }],
      [9, '¡Pingüinos perdidos!', 'Lost penguins!', { pin: 1 }],
      [11, '¡A la mitad!', 'Cut in half!', { op: ['h'] }],
      [13, '¡Puertas que se mueven!', 'Moving gates!', { mue: 1 }],
      [16, '¡Doble cuenta!', 'Two in one!', { op: ['e'] }],
      [21, '¡Por tres!', 'Times three!', { op: ['t'] }],
    ],
    GRAN = { op: ['d', 'r'], nub: 1, largo: 1 };
  difficulty.configure(SAB, GRAN);
  let W,
    H,
    D,
    nivel = 1;
  function habla(text) {
    if (!session.mudo) session.speak(text);
  }
  /* ============ DIBUJOS ============ */
  AMIGOS.forEach((c, i) => {
    for (const f of [0, 1])
      sp('p' + i + f, 150, 170, (x) => {
        for (const s of [-1, 1]) {
          const up = s > 0 === !!f;
          x.fillStyle = c[3];
          x.beginPath();
          x.ellipse(75 + s * 24, up ? 142 : 154, 19, 11, 0, 0, 7);
          x.fill();
        }
        x.drawImage(S['o' + i], -18, -24, 186, 186);
      });
  });
  sp('nube', 190, 170, (x) => {
    const b = (a, q, r, ...k) => bola(x, a, q, r, ...k);
    x.fillStyle = '#5d6886';
    x.beginPath();
    for (const [a, q, r] of [
      [52, 100, 38],
      [94, 78, 50],
      [138, 100, 38],
      [94, 108, 44],
    ]) {
      x.moveTo(a + r, q + 6);
      x.arc(a, q + 6, r, 0, 7);
    }
    x.fill();
    for (const [a, q, r] of [
      [52, 98, 37],
      [138, 98, 37],
      [94, 106, 42],
      [94, 76, 49],
    ])
      b(a, q, r, '#dfe5f2', '#a9b4cf', '#8792b3');
    for (const s of [-1, 1]) {
      x.fillStyle = '#fff';
      x.beginPath();
      x.ellipse(94 + s * 21, 88, 13, 15, 0, 0, 7);
      x.fill();
      x.fillStyle = '#1b2433';
      x.beginPath();
      x.arc(94 + s * 18, 91, 7, 0, 7);
      x.fill();
      x.strokeStyle = '#46506e';
      x.lineWidth = 7;
      x.beginPath();
      x.moveTo(94 + s * 36, 64);
      x.lineTo(94 + s * 10, 74);
      x.stroke();
    }
    x.strokeStyle = '#46506e';
    x.lineWidth = 6;
    x.beginPath();
    x.arc(94, 126, 12, Math.PI * 1.15, Math.PI * 1.85);
    x.stroke();
    x.fillStyle = '#ffd84d';
    x.beginPath();
    x.moveTo(104, 138);
    x.lineTo(84, 156);
    x.lineTo(95, 156);
    x.lineTo(86, 169);
    x.lineTo(112, 150);
    x.lineTo(100, 150);
    x.closePath();
    x.fill();
  });
  sp('bus', 460, 440, (x) => {
    for (const a of [56, 338]) {
      x.fillStyle = '#1c2230';
      rr(x, a, 346, 66, 86, 20);
      x.fill();
    }
    x.fillStyle = '#b77400';
    rr(x, 24, 52, 412, 342, 54);
    x.fill();
    x.fillStyle = gr(x, 0, 40, 0, 380, '#ffe27a', '#ffc531', '#f0a100');
    rr(x, 24, 40, 412, 340, 54);
    x.fill();
    x.fillStyle = '#fff3c4';
    rr(x, 60, 52, 340, 14, 7);
    x.fill();
    x.fillStyle = '#2a3a55';
    rr(x, 58, 118, 344, 132, 30);
    x.fill();
    x.fillStyle = gr(x, 0, 118, 0, 250, '#bfe8ff', '#7cc4f2');
    rr(x, 66, 126, 328, 116, 24);
    x.fill();
    x.save();
    rr(x, 66, 126, 328, 116, 24);
    x.clip();
    x.drawImage(S.o10, 84, 112, 150, 150);
    x.drawImage(S.o2, 232, 122, 140, 140);
    x.restore();
    x.fillStyle = '#ffffff60';
    x.beginPath();
    x.moveTo(110, 126);
    x.lineTo(150, 126);
    x.lineTo(100, 242);
    x.lineTo(66, 242);
    x.lineTo(66, 226);
    x.closePath();
    x.fill();
    x.fillStyle = '#2a3a55';
    rr(x, 152, 282, 156, 60, 16);
    x.fill();
    for (let i = 0; i < 4; i++) {
      x.fillStyle = '#8fa3c4';
      rr(x, 164, 291 + i * 12, 132, 6, 3);
      x.fill();
    }
    for (const a of [98, 362]) {
      bola(x, a, 312, 31, '#fff', '#fff2b8', '#ffd25a');
      x.strokeStyle = '#b77400';
      x.lineWidth = 6;
      x.beginPath();
      x.arc(a, 312, 31, 0, 7);
      x.stroke();
    }
    x.fillStyle = '#e8edf5';
    rr(x, 36, 362, 388, 28, 14);
    x.fill();
    x.fillStyle = '#ff6f61';
    for (const a of [44, 392]) {
      x.beginPath();
      x.arc(a + 12, 70, 13, 0, 7);
      x.fill();
    }
    for (const a of [4, 428]) {
      x.fillStyle = '#2a3a55';
      rr(x, a, 150, 28, 58, 10);
      x.fill();
    }
  });
  /* ============ CUENTAS: reglas puras ============ */
  const SIG = { '+': '+', '-': '−', x: '×', '/': '÷' },
    COP = {
      '+': ['#3fbf6b', '#1f8a47'],
      '-': ['#ff914a', '#c9571a'],
      x: ['#8f6cf0', '#5835b5'],
      '/': ['#ff6fa3', '#c43878'],
    };
  const ap = (c, o) =>
    o.reduce(
      (a, [s, v]) => (s === '+' ? a + v : s === '-' ? Math.max(0, a - v) : s === 'x' ? a * v : Math.floor(a / v)),
      c,
    );
  const escribe = (o) => o.map(([s, v]) => SIG[s] + v).join(' ');
  /* un nivel es un camino con puertas, amigos sueltos, charcos y nubes, y un bus que necesita cierta cantidad */
  function crea(n, int = 0) {
    let N,
      q = 0;
    do N = traza(n, q);
    while (!vale(N, n) && ++q < 400);
    N.int_ = q;
    /* la meta: siempre se llena por el buen camino, y quien acierta 8 de cada 10 puertas casi siempre llega */
    let G = Math.max(
      4,
      Math.floor(N.m * AJ.meta(n) * Math.pow(0.955, N.ev.filter((e) => e.t === 'charco').length)),
    );
    const pa = n < 6 ? 0.95 : n < 20 ? 0.86 : n < 60 ? 0.76 : 0.68;
    let ps = new Map([[N.c0, 1]]);
    for (const e of N.ev) {
      if (e.t === 'suelto') continue;
      const u = new Map(),
        su = (c, p) => u.set(c, (u.get(c) || 0) + p);
      for (const [c, p] of ps) {
        if (e.t === 'charco') {
          su(c, p * 0.6);
          su(c - Math.ceil(c * 0.08), p * 0.4);
          continue;
        }
        if (c <= 0) {
          su(0, p);
          continue;
        }
        if (e.t === 'nubes') {
          su(Math.max(0, c - e.r), p);
          continue;
        }
        const v = e.o.map((o) => ap(c, o)),
          mx = Math.max(...v);
        v.forEach((x) => su(x, (p * 0.2) / v.length));
        su(mx, p * 0.8);
      }
      ps = u;
    }
    const lle = (G) => {
      let t = 0;
      for (const [c, p] of ps) if (c >= G) t += p;
      return t;
    };
    while (G > 4 && lle(G) < pa) G--;
    if (n > 2) {
      let p = N.c0;
      for (const e of N.ev)
        p =
          e.t === 'puerta'
            ? Math.min(...e.o.map((o) => ap(p, o)))
            : e.t === 'nubes'
              ? Math.max(1, p - e.r)
              : e.t === 'suelto'
                ? p + e.k
                : p;
      G = Math.max(G, Math.min(Math.floor(N.m * 0.88), p + 2 + Math.round(p * 0.1)));
    }
    N.G = Math.max(3, Math.floor(G * Math.max(0.4, 1 - int * 0.14)));
    return N;
  }
  /* un nivel vale si crece de verdad, si trae lo que promete su nombre y si nunca deja la pandilla en nada */
  function vale(N, n) {
    const s = sabor(n),
      tp = AJ.tope(n);
    let c = N.c0,
      mi = 1e9,
      ca = 0;
    for (const e of N.ev) {
      if (e.t === 'puerta') {
        const v = e.o.map((o) => ap(c, o));
        c = Math.max(...v);
        if (new Set(v).size < v.length) return false;
      } else if (e.t === 'nubes') c -= e.r;
      mi = Math.min(mi, c);
      if (c > Math.min(980, tp * 1.3)) return false;
    }
    if (mi < N.c0 || c < tp * (n < 6 ? 0.45 : 0.38)) return false;
    const g = N.ev.filter((e) => e.t === 'puerta');
    if (
      g.filter((e) => e.g === 'r' || e.g === 'h').length >
      g.length * (s.op?.includes('h') || s.nub ? 0.55 : 0.4)
    )
      return false;
    if (s.op)
      for (const o of s.op)
        if (g.filter((e) => e.g === o).length < (s.op.length > 1 || n < 6 ? 1 : 2)) return false;
    if (s.nub && !N.ev.some((e) => e.t === 'nubes')) return false;
    if (s.cha && N.ev.filter((e) => e.t === 'charco').length < 2) return false;
    return true;
  }
  function traza(n, sem) {
    const R = azar(n * 3571 + 17 + sem * 7919),
      d = dif(n),
      s = sabor(n),
      tp = AJ.tope(n),
      K = AJ.puertas(n) + (s.largo || 0),
      en = (a, b) => a + Math.floor(R() * (b - a + 1)),
      ev = [];
    let c0 = n < 4 ? 1 + (n > 2) : en(2, Math.min(8, 3 + ((d * 0.2) | 0))),
      b = c0,
      w = c0,
      z = 2300,
      ul = '';
    const jun = Math.max(0.14, 0.55 - d * 0.012); // mientras más sube el nivel, más parecidas son las dos puertas
    for (let i = 0; i < K; i++) {
      const P = ['s'];
      if (n > 2) P.push('sr');
      if (n > 3) P.push('d', 'd', 's');
      if (n > 5) P.push('r');
      if (n > 10) P.push('h');
      if (n > 15) P.push('e');
      if (n > 20) P.push('t', 't');
      let t = s.op && R() < 0.62 ? s.op[(R() * s.op.length) | 0] : P[(R() * P.length) | 0];
      if (t === ul && R() < 0.6) t = P[(R() * P.length) | 0];
      if (b > tp * 0.75 && n > 3) t = n > 10 && R() < 0.5 ? 'h' : 'r';
      if ((t === 'r' || t === 'h') && (b < 7 || (i === K - 1 && R() < 0.7))) t = n > 3 ? 'd' : 's';
      if ((t === 'd' || t === 't') && b * (t === 't' ? 3 : 2) > tp * 1.15) t = 's';
      if (i === 0 && n < 9) t = 's';
      ul = t;
      const mx = Math.max(4, Math.min(tp * 0.22, n < 8 ? 9 : 99) | 0),
        cerca = (v) => {
          const q = Math.max(1, Math.round(v * jun * (0.6 + R() * 0.6)));
          return Math.max(1, R() < 0.5 ? v + q : v - q) === v ? v + 1 : Math.max(1, R() < 0.5 ? v + q : v - q);
        };
      let o;
      if (t === 's') {
        const a = en(1, mx),
          q = Math.max(n < 6 ? 2 : 1, Math.round(a * jun));
        o = [[['+', a]], [['+', a + q + en(0, 2)]]];
      } else if (t === 'sr') o = [[['+', en(2, mx)]], [['-', en(1, Math.max(1, Math.min(mx, (b * 0.5) | 0)))]]];
      else if (t === 'd') {
        const k = d > 42 && R() < 0.3 ? en(4, 5) : 2;
        o = [[['x', k]], [['+', cerca(b * (k - 1))]]];
      } else if (t === 't')
        o =
          R() < 0.4
            ? [
                [['x', 3]],
                [
                  ['x', 2],
                  ['+', Math.max(1, cerca(b))],
                ],
              ]
            : [[['x', 3]], [['+', cerca(b * 2)]]];
      else if (t === 'r') {
        const a = en(Math.max(1, (b * 0.12) | 0), Math.max(2, (b * (b > tp * 0.6 ? 0.35 : 0.22)) | 0));
        o = [[['-', a]], [['-', a + Math.max(1, Math.round(a * jun))]]];
      } else if (t === 'h') {
        const k = d > 34 && R() < 0.35 ? 3 : 2,
          l = b - Math.floor(b / k);
        o = [[['/', k]], [['-', Math.min(b - 1, cerca(l))]]];
      } else {
        const p = en(2, mx),
          q = en(2, mx);
        o =
          R() < 0.55 || b * 2 > tp
            ? [
                [
                  ['+', p],
                  ['+', q],
                ],
                [['+', Math.max(1, p + q + (R() < 0.5 ? 1 : -1) * en(1, 3))]],
              ]
            : (() => {
                const m = en(1, Math.max(1, (b * 0.6) | 0));
                return [
                  [
                    ['x', 2],
                    ['-', m],
                  ],
                  [['+', cerca(Math.max(2, b - m))]],
                ];
              })();
      }
      if ((s.tres || (n > 9 && R() < 0.22)) && t !== 'h') {
        const v = o.map((q) => ap(b, q) - b),
          m = Math.max(...v);
        o.push(
          m > 1
            ? [['+', Math.max(1, m - en(1, Math.max(2, (m * 0.5) | 0)))]]
            : [['-', Math.min(b - 1, Math.max(1, -Math.min(...v) + en(1, 2)))]],
        );
      }
      const ig = new Set();
      o = o.filter((q) => {
        const v = escribe(q);
        if (ig.has(v)) return false;
        ig.add(v);
        return true;
      });
      for (let j = o.length - 1; j > 0; j--) {
        const k = (R() * (j + 1)) | 0;
        [o[j], o[k]] = [o[k], o[j]];
      }
      ev.push({
        t: 'puerta',
        z,
        o,
        g: t,
        nub: t === 'r' && !!(s.nub || R() < 0.3),
        mue: s.mue && i % 2 ? 1 : n > 24 && R() < 0.2 ? 1 : 0,
        f: R() * 6,
      });
      b = Math.max(...o.map((q) => ap(b, q)));
      w = Math.min(...o.map((q) => ap(w, q)));
      z += 1650;
      if (i < K - 1 && (s.pin || R() < 0.55)) {
        const k = n < 12 ? en(1, n < 6 ? 2 : 3) : en(2, Math.max(3, (b * 0.1) | 0));
        ev.push({ t: 'suelto', z, x: en(-330, 330), k, pin: s.pin || R() < 0.35, f: (R() * 9) | 0 });
        z += 900;
      }
      if (n > 5 && i < K - 1 && (s.cha ? R() < 0.85 : R() < 0.22)) {
        ev.push({ t: 'charco', z, x: [-270, 0, 270][en(0, 2)], w: 150 + Math.min(50, d) });
        z += 950;
      }
      if (n > 2 && i && i < K - 1 && R() < (s.nub ? 0.5 : 0.24)) {
        let r = Math.max(1, Math.round(b * (0.15 + R() * 0.2)));
        if (n < 9) r = Math.min(r, w - 1);
        if (r > 0) {
          ev.push({ t: 'nubes', z: z + 250, r });
          b -= r;
          w = Math.max(1, w - r);
          z += 1250;
        }
      }
      z += n < 4 ? 150 : 0;
    }
    let m = c0;
    for (const e of ev)
      m = e.t === 'puerta' ? Math.max(...e.o.map((q) => ap(m, q))) : e.t === 'nubes' ? m - e.r : m;
    return { n, c0, ev, m, largo: z + 500 };
  }
  /* ============ JUEGO ============ */
  const J = {
    modo: 'menu',
    t: 0,
    f: '',
    x: 0,
    tx: 0,
    z: 0,
    c: 1,
    pide: 0,
    pd: 0,
    muere: 0,
    pasa: 0,
    sac: 0,
    int: 0,
    kd: 0,
    kt: 0,
    bz: 0,
    sb: 0,
    pen: 0,
    pop: 0,
    cu: null,
    ql: 0,
  };
  let N_ = null,
    me = [],
    par = [];
  datos.m = datos.m || {};
  const RX = () => Math.min(56, 330 / Math.sqrt(Math.max(1, me.length))),
    VIS = () => AMIGOS.map((_, i) => i).filter((i) => AMIGOS[i][0] <= datos.s);
  function junta(dx = 0, k = -1) {
    const q = Math.min(130, J.c),
      v = VIS();
    while (me.length < q) {
      const i = me.length;
      me.push({
        k: i === 0 ? datos.k : k >= 0 ? k : v[(i * 7 + ((i / 3) | 0)) % v.length],
        x: dx + (Math.random() - 0.5) * 60,
        z: -60 + (Math.random() - 0.5) * 60,
        p: -Math.random() * 0.25,
        f: Math.random() * 6,
      });
    }
    while (me.length > q && me.length > 1) me.pop();
    if (J.c <= 0) me = [];
  }
  function seVa(m, al = 1) {
    par.push({
      im: 'o' + m.k,
      x: J.x + m.x,
      y: 60,
      z: m.z,
      vx: (Math.random() - 0.5) * 260,
      vy: 420 + Math.random() * 260,
      vz: 0,
      t: 1.3,
      r: 70,
      bu: 1,
    });
  }
  function quita(k, cual) {
    k = Math.min(k, J.c);
    const a = me.length;
    J.c -= k;
    const q = J.c <= 0 ? 0 : Math.min(130, J.c);
    let n = Math.min(Math.max(a - q, Math.min(6, k)), 14);
    for (let i = 0; i < n && me.length; i++) seVa((cual && cual[i]) || me[(Math.random() * me.length) | 0]);
    if (cual) me = me.filter((m) => !cual.includes(m));
    junta();
  }
  function empieza() {
    N_ = crea(nivel, J.int);
    Object.assign(J, {
      f: 'corre',
      x: 0,
      tx: 0,
      z: 0,
      c: N_.c0,
      pide: 0,
      pd: 0,
      kd: 0,
      bz: 0,
      sb: 0,
      cu: null,
      ql: 0,
      pop: 0,
      arr: 0.6,
    });
    par = [];
    me = [];
    junta();
    talla();
  }
  function arranca(n) {
    session.reset();
    nivel = n;
    J.int = 0;
    Object.assign(J, { modo: 'juega', muere: 0, pasa: 0, sac: 0, pen: 0 });
    clear();
    empieza();
    dice({ s: T.niv + ' ' + n, b: nomS(n) || (n < 3 ? T.como : ''), t: n < 3 ? 2.2 : 1.5, g: 0.8 });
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
  const chispa = (x, y, z, c, n = 8) => {
    for (let i = 0; i < n; i++)
      par.push({
        x: x + (Math.random() - 0.5) * 80,
        y,
        z,
        vx: (Math.random() - 0.5) * 900,
        vy: 200 + Math.random() * 700,
        vz: (Math.random() - 0.5) * 300,
        t: 0.6,
        c: Array.isArray(c) ? c[i % c.length] : c,
        r: 12 + Math.random() * 12,
        g: 1700,
      });
  };
  /* la cuenta completa, escrita y dicha */
  function cuenta(a, o, r, voz = 1) {
    let q = a,
      so = 0;
    for (const [s, v] of o) {
      if (s === '/') so = q % v;
      q = ap(q, [[s, v]]);
    }
    J.cu = {
      s: `${a} ${o.map(([s, v]) => SIG[s] + ' ' + v).join(' ')} = ${r}`,
      b: so ? T.sobra.replace('#', so) : '',
      t: 2.1,
      c: COP[o[0][0]][1],
    };
    if (voz) habla(`${a} ${o.map(([s, v]) => T.di[s] + ' ' + v).join(' ')} ${LANG === 'es' ? 'es igual a' : 'equals'} ${r}`);
  }
  function pasaPuerta(e) {
    const L = lim(e);
    let i = 0;
    while (i < e.o.length - 1 && J.x > L[i + 1]) i++;
    const a = J.c,
      r = ap(a, e.o[i]),
      mj = Math.max(...e.o.map((q) => ap(a, q))),
      bien = r === mj,
      ti = e.o.flat().map((q) => q[0]),
      tp = ti.includes('/') ? 'div' : ti.includes('x') ? 'mul' : ti.includes('-') ? 'res' : 'sum';
    e.ya = i;
    session.practice(tp, bien);
    J.pen = Math.max(0, Math.min(1, J.pen + (bien ? -0.25 : 0.4)));
    cuenta(a, e.o[i], r);
    if (r >= a) {
      J.c = r;
      junta(0);
      J.pop = 0.35;
      son.pasa();
      [523, 659, 784].forEach((f, k) => nota(f, 0.18, 0.16, 'triangle', 0.05 + k * 0.06));
      chispa(J.x, 200, 0, ['#ffd84d', '#fff', COP[e.o[i][0][0]][0]], 12);
    } else {
      quita(a - r);
      son.burbuja();
    }
    if (bien) gana1(1);
    if (J.c <= 0) pierde();
  }
  function pierde() {
    J.modo = 'muere';
    J.muere = 2.6;
    son.pierde();
    dice({ s: T.casi, b: T.otra, t: 2.4, g: 0.9, c: '#bfe0ff' });
  }
  const lim = (e) => {
    const k = e.o.length,
      o = e.mue ? Math.sin(J.t * 1.1 + e.f) * (k === 2 ? 190 : 80) : 0;
    return Array.from({ length: k + 1 }, (_, i) => (i === 0 ? -500 : i === k ? 500 : -500 + (1000 / k) * i + o));
  };
  function toca1(e) {
    e.ok = 1;
    const a = J.c;
    if (e.t === 'suelto') {
      const r = RX() * Math.sqrt(me.length) + 110;
      if (Math.abs(e.x - J.x) < r) {
        e.co = 1;
        J.c += e.k;
        junta(e.x - J.x, e.pin ? 10 : e.f % 2 ? 2 : 1);
        J.pop = 0.3;
        son.estrella();
        cuenta(a, [['+', e.k]], J.c, 0);
        gana1(1);
      }
    }
    if (e.t === 'charco') {
      const q = me
        .filter((m) => Math.abs(J.x + m.x - e.x) < e.w * 0.8 && m !== me[0])
        .slice(0, Math.ceil(me.length * 0.08));
      if (q.length) {
        const k = Math.max(q.length, Math.round((q.length * J.c) / me.length));
        quita(k, q);
        son.charco();
        J.sac = 0.2;
        cuenta(a, [['-', a - J.c]], J.c, 0);
      }
    }
    if (e.t === 'nubes') {
      J.f = 'nubes';
      J.nu = { e, a, q: 0, t: 0, u: 0 };
      son.muelle();
    }
  }
  function actualiza(dt) {
    J.t += dt;
    musica();
    letreros(dt);
    J.sac = Math.max(0, J.sac - dt);
    J.pop = Math.max(0, J.pop - dt);
    if (J.cu && (J.cu.t -= dt) <= 0) J.cu = null;
    const sp_ = RX();
    me.forEach((m, i) => {
      const r = sp_ * Math.sqrt(i) * 1.02,
        a = i * 2.399;
      m.x += (Math.cos(a) * r * 1.12 - m.x) * Math.min(1, dt * 7);
      m.z += (Math.sin(a) * r - m.z) * Math.min(1, dt * 7);
      m.p = Math.min(1, m.p + dt * 4);
    });
    for (const p of par) {
      p.t -= dt;
      p.x += p.vx * dt;
      p.y += p.vy * dt;
      p.z += p.vz * dt;
      if (p.g) p.vy -= p.g * dt;
    }
    par = par.filter((p) => p.t > 0);
    if (J.pide > 0) {
      J.pide -= dt;
      const v = escucha(dt);
      if (v || J.pide <= 0) {
        J.pide = 0;
        session.oye = false;
        $('pide').classList.remove('on');
        const a = J.c,
          k = Math.max(v ? 2 : 1, Math.round(a * (v ? 0.25 : 0.08)));
        J.c += k;
        junta();
        J.pop = 0.35;
        son.turbo();
        cuenta(a, [['+', k]], J.c, 0);
        if (v) chispa(J.x, 200, 0, ['#ffd84d', '#8be28a', '#fff'], 20);
      }
    } else escucha(dt);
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
      J.bz += dt * Math.min(2600, (2.6 - J.pasa) * 2200);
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
    if (J.kd && (J.kt -= dt) <= 0) J.tx += J.kd * 1000 * dt;
    J.tx = Math.max(-420, Math.min(420, J.tx));
    J.x += (J.tx - J.x) * Math.min(1, dt * 13);
    if (J.f === 'nubes') {
      const q = J.nu;
      q.t += dt;
      if (q.t > 0.25) {
        const v = Math.max(7, q.e.r / 1.3);
        q.u += dt * v;
        while (q.u >= 1 && q.q < q.e.r && J.c > 0) {
          q.u--;
          q.q++;
          const m = me.length > 1 && J.c - 1 < me.length ? me[me.length - 1] : null;
          J.c--;
          if (m) {
            if (q.q % Math.ceil(q.e.r / 14) === 0 || q.e.r < 15) seVa(m);
            me.pop();
          } else if (J.c <= 0) me = [];
          if (q.q % 2 || q.e.r < 12) {
            nota(520 - Math.min(260, q.q * 9), 0.08, 0.12, 'triangle');
            chispa((Math.random() - 0.5) * 300, 120, 330, ['#fff', '#c9a6ff', '#7ee0ff', '#ffd84d'], 3);
          }
        }
      }
      if (J.c <= 0) {
        cuenta(q.a, [['-', q.a]], 0, 0);
        pierde();
        return;
      }
      if (q.q >= q.e.r) {
        q.e.fin = 1;
        J.f = 'corre';
        cuenta(q.a, [['-', q.e.r]], J.c);
        son.pasa();
      }
      pintaHud();
      return;
    }
    if (J.f === 'sube') {
      J.tx = 0;
      J.bt += dt;
      const du = Math.min(3.2, 0.5 + N_.G * 0.09),
        q = Math.min(N_.G, Math.floor((J.bt / du) * N_.G));
      while (J.sb < q && J.c > 0) {
        J.sb++;
        J.c--;
        const m = me[me.length - 1];
        if (me.length > J.c || (me.length < 130 && me.length > 1)) {
          par.push({
            im: 'o' + (m ? m.k : 0),
            x: J.x + (m ? m.x : 0),
            y: 60,
            z: m ? m.z : 0,
            vx: -(J.x + (m ? m.x : 0)) / 0.45,
            vy: 900,
            vz: 900,
            t: 0.45,
            r: 62,
            g: 2600,
          });
          me.pop();
        }
        if (J.sb % Math.ceil(N_.G / 24) === 0 || J.sb === N_.G)
          nota(330 * Math.pow(2, Math.min(24, (J.sb / N_.G) * 24) / 12), 0.1, 0.15, 'triangle');
        J.pop = 0.12;
      }
      if (J.sb >= N_.G) {
        const s = J.c;
        J.modo = 'pasa';
        J.pasa = 3;
        nota(392, 0.3, 0.25, 'square', 0.1);
        nota(494, 0.5, 0.25, 'square', 0.15);
        gana1(5 + Math.min(10, s));
        subeNivel();
        if (s) {
          J.cu = {
            s: `${J.lle} − ${N_.G} = ${s}`,
            b: T.extra.replace('#', Math.min(10, s)),
            t: 2.8,
            c: '#1f8a47',
          };
        }
        habla(T.bordo);
        return;
      }
      if (J.c <= 0) {
        const f = N_.G - J.sb;
        J.cu = { s: `${J.lle} + ${f} = ${N_.G}`, b: '', t: 3, c: '#2f62b8' };
        J.modo = 'muere';
        J.muere = 3;
        son.pierde();
        dice({ s: T.casi, b: (f === 1 ? T.falta1 : T.faltan).replace('#', f), t: 2.8, g: 0.85, c: '#bfe0ff' });
        habla((f === 1 ? T.falta1 : T.faltan).replace('#', f));
      }
      pintaHud();
      return;
    }
    /* corre: frena un poco antes de cada puerta para dar tiempo de pensar */
    const pr = N_.ev.find((e) => e.t === 'puerta' && e.ya === undefined && e.z > J.z),
      di = pr ? pr.z - J.z : 9e9,
      le = di < 1500 ? AJ.piensa(nivel) * (1 - J.pen * 0.3) * (J.int ? 0.85 : 1) : 1;
    J.ql += (le - J.ql) * Math.min(1, dt * 6);
    J.arr = Math.max(0, J.arr - dt);
    J.z += AJ.vel(nivel) * Math.max(0.25, J.ql) * (J.arr > 0 ? 0.3 : 1) * dt;
    for (const e of N_.ev) {
      if (e.ok || e.ya !== undefined) continue;
      const z = e.t === 'nubes' ? e.z - 330 : e.z;
      if (J.z >= z) {
        if (e.t === 'puerta') pasaPuerta(e);
        else toca1(e);
        if (J.modo !== 'juega' || J.f !== 'corre') break;
      }
    }
    if (!J.pd && J.f === 'corre' && J.modo === 'juega' && J.z > N_.largo * 0.45 && !J.pide && di > 1500) {
      J.pd = 1;
      J.pide = session.mic ? 2.8 : 1.4;
      session.oye = !!session.mic;
      $('pide').classList.toggle('iz', J.tx > 0);
      $('pide').classList.add('on');
    }
    if (J.f === 'corre' && J.modo === 'juega' && J.z >= N_.largo - 520) {
      J.f = 'sube';
      J.bt = 0;
      J.sb = 0;
      J.lle = J.c;
      J.pide = 0;
      session.oye = false;
      $('pide').classList.remove('on');
      J.cu = { s: T.bordo, b: '', t: 1.6, c: '#a86a00' };
    }
    pintaHud();
  }

  /* ============ PINTAR ============ */
  const cam = {};
  function talla() {
    D = Math.min(devicePixelRatio || 1, 2);
    W = cv.width = (innerWidth * D) | 0;
    H = cv.height = (innerHeight * D) | 0;
    const pe = innerHeight > innerWidth;
    Object.assign(cam, {
      pe,
      hy: H * (pe ? 0.27 : 0.31),
      yc: H * (pe ? 0.8 : 0.83),
      zc: 1700,
      s: Math.min(W * (pe ? 0.9 : 0.62), H * 0.86) / 1000,
    });
  }
  addEventListener('resize', talla);
  const TI = (n) => ORDEN[(((n - 1) / AJ.porMundo) | 0) % 5];
  function pinta() {
    const m = M[TI(nivel)],
      { hy, yc, zc, s: S0, pe } = cam,
      sa = calma ? 0 : J.sac * 40 * D,
      cx = J.x * 0.22,
      F = (z) => zc / (zc + z),
      X = (x, z) => W / 2 + (x - cx) * S0 * F(z),
      Y = (y, z) => hy + (yc - hy) * F(z) - y * S0 * F(z);
    g.setTransform(1, 0, 0, 1, (Math.random() - 0.5) * sa, (Math.random() - 0.5) * sa);
    g.fillStyle = gr(g, 0, 0, 0, hy, ...m.c);
    g.fillRect(-20, -20, W + 40, hy + 24);
    if (m.luz) {
      g.fillStyle = '#fff';
      for (let i = 0; i < 40; i++)
        g.fillRect((((i * 137.5) % 997) / 997) * W, (((i * 53) % 100) / 100) * hy * 0.8, 2 * D, 2 * D);
    } else {
      g.fillStyle = '#ffffffd0';
      for (let i = 0; i < 4; i++) {
        const a = ((i * 0.31 * W + J.t * 8 * D) % (W * 1.3)) - W * 0.15,
          r = hy * 0.075 * (1 + (i % 2) * 0.4),
          c = hy * (0.5 + ((i * 37) % 5) * 0.07);
        g.beginPath();
        g.arc(a, c, r, 0, 7);
        g.arc(a + r * 1.2, c - r * 0.4, r * 1.2, 0, 7);
        g.arc(a + r * 2.5, c, r, 0, 7);
        g.fill();
      }
    }
    g.fillStyle = m.mon[0];
    g.beginPath();
    g.ellipse(W * 0.22 - cx * 0.05, hy + 4, W * 0.42, hy * 0.3, 0, 0, 7);
    g.ellipse(W * 0.85 - cx * 0.05, hy + 4, W * 0.5, hy * 0.38, 0, 0, 7);
    g.fill();
    g.fillStyle = m.a;
    g.fillRect(-20, hy, W + 40, H - hy + 20);
    const zn = -zc * 0.42,
      PA = 420,
      z0 = Math.floor((J.z + zn) / PA);
    for (let i = 26; i >= 0; i--) {
      const k = z0 + i,
        a = Math.max(zn, k * PA - J.z),
        b = (k + 1) * PA - J.z;
      if (b <= zn) continue;
      const ya = Y(0, a),
        yb = Y(0, b);
      if (k % 2) {
        g.fillStyle = m.b;
        g.fillRect(-20, yb, W + 40, ya - yb + 1);
      }
      const tr = (l, r, c) => {
        g.fillStyle = c;
        g.beginPath();
        g.moveTo(X(l, a), ya + 0.5);
        g.lineTo(X(l, b), yb - 0.5);
        g.lineTo(X(r, b), yb - 0.5);
        g.lineTo(X(r, a), ya + 0.5);
        g.fill();
      };
      tr(-580, 580, k % 2 ? m.o[0] : m.o[1]);
      tr(-530, 530, k % 2 ? '#f6ead2' : '#efe0c3');
    }
    const L = [],
      im = [...new Set(m.p)].filter((k) => k !== 'mochiCartel');
    for (let i = 0; i < 16; i++) {
      const k = Math.floor((J.z - 600) / 520) + i,
        z = k * 520 - J.z;
      if (z < zn + 50) continue;
      for (const s of [-1, 1]) {
        const q = S[im[(((k * 2 + (s > 0 ? 1 : 0)) % im.length) + im.length) % im.length]],
          h = q.height > 300 ? 620 : 400;
        L.push([
          z,
          () => {
            const e = S0 * F(z);
            g.globalAlpha = Math.min(1, (8000 - z) / 1500);
            g.drawImage(
              q,
              X(s * (860 + ((((k * 37) % 5) + 5) % 5) * 70), z) - (((h * q.width) / q.height) * e) / 2,
              Y(0, z) - h * e,
              ((h * q.width) / q.height) * e,
              h * e,
            );
            g.globalAlpha = 1;
          },
        ]);
      }
    }
    const tex = (t, x, y, f, c = '#fff', b = '#1B3A4B', an = 0.18) => {
      g.font = `700 ${f}px Fredoka`;
      g.textAlign = 'center';
      g.textBaseline = 'middle';
      g.lineJoin = 'round';
      if (b) {
        g.lineWidth = f * an;
        g.strokeStyle = b;
        g.strokeText(t, x, y);
      }
      g.fillStyle = c;
      g.fillText(t, x, y);
      g.textBaseline = 'alphabetic';
    };
    for (const e of N_.ev) {
      const z = e.z - J.z;
      if (z < zn + 80 || z > 7000) continue;
      const al = Math.min(1, (7000 - z) / 1200),
        q = S0 * F(z);
      if (e.t === 'puerta') {
        if (z < -160) continue;
        L.push([
          z,
          () => {
            const l = lim(e);
            e.o.forEach((o, i) => {
              const x1 = X(l[i] + 10, z),
                x2 = X(l[i + 1] - 10, z),
                w = x2 - x1,
                h = 430 * q,
                y = Y(0, z),
                c = COP[o[0][0]],
                el = e.ya === i;
              if (el && z < -20) return;
              g.globalAlpha = al * (e.ya !== undefined ? 0.35 : 1);
              if (e.nub) {
                const v = Math.min(9, o[0][1]);
                g.fillStyle = '#5b678850';
                rr(g, x1, y - h, w, h, 28 * q);
                g.fill();
                for (let k = 0; k < v; k++) {
                  const s = 150 * q,
                    fi = (k / 5) | 0,
                    co = Math.min(5, v - fi * 5);
                  g.drawImage(
                    S.nube,
                    (x1 + x2) / 2 + ((k % 5) - (co - 1) / 2) * Math.min(s * 0.62, w / 5.2) - s / 2,
                    y - s * (0.9 + fi * 0.5) + Math.sin(J.t * 4 + k) * 6 * q,
                    s,
                    s * 0.9,
                  );
                }
              } else {
                g.fillStyle = gr(g, 0, y - h, 0, y, c[0] + 'f0', c[0] + 'a0');
                rr(g, x1, y - h, w, h, 28 * q);
                g.fill();
              }
              g.strokeStyle = e.nub ? '#5b6788' : c[1];
              g.lineWidth = Math.max(2, 20 * q);
              rr(g, x1, y - h, w, h, 28 * q);
              g.stroke();
              g.strokeStyle = '#ffffffb0';
              g.lineWidth = Math.max(1, 6 * q);
              g.stroke();
              const s = escribe(o),
                ayu = J.int > 0,
                pun = nivel < 5 && o.length === 1 && o[0][0] === '+' && o[0][1] <= 10,
                f = Math.min(h * 0.46, ((w * (o.length > 1 ? 1.5 : 1.35)) / Math.max(2, s.length)) * 1.15);
              tex(
                s,
                (x1 + x2) / 2,
                y - h * (e.nub ? 0.72 : pun || ayu ? 0.64 : 0.52),
                e.nub ? f * 0.85 : f,
                '#fff',
                e.nub ? '#46506e' : c[1],
              );
              if (ayu && !e.nub && z < 2600)
                tex('= ' + ap(J.c, o), (x1 + x2) / 2, y - h * 0.22, f * 0.5, '#fff8d0', c[1]);
              else if (pun) {
                const v = o[0][1],
                  r = Math.min(30 * q, w / 14);
                for (let k = 0; k < v; k++) {
                  const fi = (k / 5) | 0,
                    co = Math.min(5, v - fi * 5);
                  g.fillStyle = '#fff';
                  g.beginPath();
                  g.arc(
                    (x1 + x2) / 2 + ((k % 5) - (co - 1) / 2) * r * 2.3,
                    y - h * 0.3 + fi * r * 2.3,
                    r * 0.9,
                    0,
                    7,
                  );
                  g.fill();
                }
              }
              g.globalAlpha = 1;
            });
          },
        ]);
      }
      if (e.t === 'suelto' && !e.co)
        L.push([
          z,
          () => {
            const nk = Math.min(4, e.k);
            for (let k = 0; k < nk; k++) {
              const s = 190 * q,
                x = X(e.x + (k - (nk - 1) / 2) * 105, z),
                y = Y(0, z),
                b = Math.abs(Math.sin(J.t * 6 + k)) * 34 * q;
              g.fillStyle = '#0002';
              g.beginPath();
              g.ellipse(x, y, 48 * q, 14 * q, 0, 0, 7);
              g.fill();
              g.globalAlpha = al;
              g.drawImage(S['p' + (e.pin ? 10 : e.f % 2 ? 2 : 1) + '0'], x - s * 0.44, y - s - b, s * 0.88, s);
              g.globalAlpha = 1;
            }
            if (z > 0) tex('+' + e.k, X(e.x, z), Y(255, z), 78 * q, '#ffd84d');
          },
        ]);
      if (e.t === 'charco')
        L.push([
          z + 200,
          () => {
            g.fillStyle = '#2f8fd0';
            g.beginPath();
            g.ellipse(X(e.x, z), Y(0, z), e.w * 1.08 * q, e.w * 0.4 * q, 0, 0, 7);
            g.fill();
            g.fillStyle = '#6cc4f5';
            g.beginPath();
            g.ellipse(X(e.x, z), Y(4, z), e.w * q, e.w * 0.35 * q, 0, 0, 7);
            g.fill();
            g.fillStyle = '#ffffffa0';
            g.beginPath();
            g.ellipse(X(e.x - e.w * 0.35, z), Y(12, z), e.w * 0.32 * q, e.w * 0.07 * q, -0.1, 0, 7);
            g.fill();
            g.beginPath();
            g.ellipse(X(e.x + e.w * 0.3, z), Y(-14, z), e.w * 0.2 * q, e.w * 0.05 * q, 0, 0, 7);
            g.fill();
          },
        ]);
      if (e.t === 'nubes' && !e.fin) {
        const vi = J.nu && J.nu.e === e ? e.r - J.nu.q : e.r,
          k = Math.min(60, vi),
          sp2 = Math.min(95, 330 / Math.sqrt(Math.max(1, k)));
        for (let i = 0; i < k; i++) {
          const a = i * 2.399,
            r = sp2 * Math.sqrt(i),
            zz = z + Math.sin(a) * r * 0.7;
          L.push([
            zz,
            () => {
              const q = S0 * F(zz),
                s = Math.max(120, sp2 * 2.1) * q;
              g.globalAlpha = al;
              g.drawImage(
                S.nube,
                X(Math.cos(a) * r, zz) - s / 2,
                Y(0, zz) - s * 0.92 + Math.sin(J.t * 5 + i) * 8 * q,
                s,
                s * 0.9,
              );
              g.globalAlpha = 1;
            },
          ]);
        }
        L.push([
          z - 330,
          () => {
            if (vi > 0) tex(vi, X(0, z), Y(330, z), Math.max(30 * D, 120 * q), '#fff', '#46506e');
          },
        ]);
      }
    }
    {
      const z = N_.largo - J.z + J.bz;
      if (z < 7500)
        L.push([
          z,
          () => {
            const q = S0 * F(z),
              s = 620 * q,
              x = X(0, z),
              y = Y(0, z) + (J.modo === 'pasa' ? Math.sin(J.t * 30) * 5 * q : 0);
            g.fillStyle = '#0003';
            g.beginPath();
            g.ellipse(x, y, 300 * q, 40 * q, 0, 0, 7);
            g.fill();
            const k = J.pop > 0 && J.f === 'sube' ? 1.03 : 1;
            g.drawImage(S.bus, x - (s / 2) * k, y - s * 0.96 * k, s * k, s * 0.957 * k);
            if (J.modo !== 'juega') return;
            const t = J.f === 'sube' ? J.sb + ' / ' + N_.G : '' + N_.G,
              f = 100 * q,
              w = (t.length * 0.62 + 0.9) * f;
            g.fillStyle = '#fff';
            g.strokeStyle = '#1B3A4B';
            g.lineWidth = 10 * q;
            rr(g, x - w / 2, y - s * 0.96 - f * 0.9, w, f * 1.3, f * 0.4);
            g.fill();
            g.stroke();
            tex(t, x, y - s * 0.96 - f * 0.2, f, '#1B3A4B', null);
          },
        ]);
    }
    const dm = Math.max(84, RX() * 2.15),
      es = dm * 1.5;
    if (me.length)
      for (const mm of me) {
        if (mm.p <= 0) continue;
        L.push([
          mm.z,
          () => {
            const q = S0 * F(mm.z),
              k = mm.p < 1 ? mm.p * (1.5 - mm.p * 0.5) : 1,
              co = J.f !== 'corre' && J.modo !== 'pasa',
              b = co
                ? Math.abs(Math.sin(J.t * 4 + mm.f)) * 8
                : Math.abs(Math.sin(J.t * (J.modo === 'pasa' ? 9 : 11 * Math.max(0.55, J.ql)) + mm.f)) *
                  (J.modo === 'pasa' ? 70 : 26),
              s = es * q * k * (mm === me[0] ? 1.18 : 1),
              x = X(J.x + mm.x, mm.z),
              y = Y(0, mm.z);
            g.fillStyle = '#00000026';
            g.beginPath();
            g.ellipse(x, y, s * 0.27, s * 0.08, 0, 0, 7);
            g.fill();
            g.drawImage(
              S['p' + mm.k + (co ? 0 : ((J.t * 9 + mm.f) | 0) % 2)],
              x - s * 0.44,
              y - s * 0.96 - b * q,
              s * 0.88,
              s,
            );
          },
        ]);
      }
    L.sort((a, b) => b[0] - a[0]);
    for (const l of L) l[1]();
    for (const p of par) {
      const q = S0 * F(p.z),
        x = X(p.x, p.z),
        y = Y(p.y, p.z);
      g.globalAlpha = Math.min(1, p.t * 3);
      if (p.im) {
        const s = p.r * 3.2 * q;
        g.drawImage(S[p.im], x - s / 2, y - s / 2, s, s);
        if (p.bu) {
          g.fillStyle = '#d7f3ff50';
          g.strokeStyle = '#ffffffd0';
          g.lineWidth = 4 * q;
          g.beginPath();
          g.arc(x, y, s * 0.5, 0, 7);
          g.fill();
          g.stroke();
        }
      } else {
        g.fillStyle = p.c;
        g.beginPath();
        g.arc(x, y, Math.max(1, p.r * q), 0, 7);
        g.fill();
      }
    }
    g.globalAlpha = 1;
    if (me.length && J.modo !== 'pasa') {
      const r = RX() * Math.sqrt(me.length),
        z = r,
        f = (pe ? 34 : 42) * D * (1 + J.pop * 0.8),
        x = X(J.x, z),
        y = Math.min(H - f * 1.1, Y(0, -r * 1.08) + f * 1.05),
        t = '' + J.c,
        w = (t.length * 0.6 + 1) * f;
      g.fillStyle = '#1B3A4B';
      rr(g, x - w / 2, y - f * 0.72, w, f * 1.42, f * 0.7);
      g.fill();
      g.strokeStyle = '#fff';
      g.lineWidth = 3.5 * D;
      g.stroke();
      tex(t, x, y + f * 0.04, f, '#fff', null);
    }
    g.setTransform(1, 0, 0, 1, 0, 0);
    {
      const ys = (pe && innerWidth < 700 ? 116 : 82) * D,
        h = (pe ? 44 : 50) * D,
        w = (pe ? 178 : 220) * D,
        x = W / 2 - w / 2,
        ll = J.f === 'sube' || J.modo === 'pasa' ? 1 : Math.min(1, J.c / N_.G),
        ok = J.modo === 'pasa' || (J.f !== 'sube' && J.c >= N_.G);
      g.fillStyle = '#1B3A4B';
      rr(g, x, ys, w, h, h / 2);
      g.fill();
      g.save();
      g.clip();
      g.fillStyle = ok ? '#2f9e66' : '#4f8fd6';
      g.fillRect(x, ys, w * ll, h);
      g.restore();
      g.strokeStyle = '#fff';
      g.lineWidth = 3 * D;
      rr(g, x, ys, w, h, h / 2);
      g.stroke();
      g.drawImage(S.bus, x - h * 0.28, ys - h * 0.18, h * 1.4, h * 1.34);
      tex(
        (J.f === 'sube' || J.modo === 'pasa' ? J.sb : J.c) + ' / ' + N_.G,
        x + w * 0.6,
        ys + h * 0.54,
        h * 0.56,
        '#fff',
        null,
      );
    }
    if (J.cu) {
      const f = Math.min(W * 0.085, 44 * D, H * 0.075),
        y = Math.max(pe ? hy - f * 0.1 : H * 0.24, (pe && innerWidth < 700 ? 160 : 132) * D + f * 1.05),
        k = Math.min(1, J.cu.t * 4),
        t = J.cu.s;
      g.globalAlpha = k;
      g.font = `700 ${f}px Fredoka`;
      const w = g.measureText(t).width + f * 1.3;
      g.fillStyle = '#fff';
      rr(g, W / 2 - w / 2, y - f * 0.8, w, f * 1.6, f * 0.8);
      g.fill();
      g.strokeStyle = J.cu.c;
      g.lineWidth = 4 * D;
      g.stroke();
      tex(t, W / 2, y + f * 0.05, f, J.cu.c, null);
      if (J.cu.b) tex(J.cu.b, W / 2, y + f * 1.25, f * 0.62, '#fff');
      g.globalAlpha = 1;
    }
    pintaLetreros(H * (pe ? 0.44 : 0.6));
  }
  let hA = '';
  function pintaHud() {
    if (!N_) return;
    const p =
        J.modo === 'pasa' || J.f === 'sube' ? 100 : Math.max(0, Math.min(100, (J.z / (N_.largo - 520)) * 100)),
      s = (p | 0) + '|' + datos.s + nivel;
    if (s === hA) return;
    hA = s;
    $('barra').style.width = p + '%';
    $('mon').textContent = datos.s;
    $('lugar').textContent = nivel;
    $('luego').textContent = nivel + 1;
  }

  /* ============ MOVER: el dedo arrastra la pandilla, o un toque la manda a ese lado ============ */
  let ag = null;
  cv.addEventListener('pointerdown', (e) => {
    if (J.modo !== 'juega' || ag) return;
    audio();
    cv.setPointerCapture(e.pointerId);
    ag = { id: e.pointerId, x: e.clientX, b: J.tx, m: 0 };
  });
  cv.addEventListener('pointermove', (e) => {
    if (!ag || e.pointerId !== ag.id || J.modo !== 'juega') return;
    const d = ((e.clientX - ag.x) * D) / cam.s;
    if (Math.abs(d) > 14) ag.m = 1;
    J.tx = Math.max(-420, Math.min(420, ag.b + d * 1.2));
  });
  cv.addEventListener('pointerup', (e) => {
    if (ag?.id !== e.pointerId) return;
    if (!ag.m && J.modo === 'juega') {
      const k = (e.clientX / innerWidth - 0.5) * 2;
      J.tx = Math.abs(k) < 0.22 ? 0 : Math.sign(k) * 300;
    }
    ag = null;
  });
  const tecla = (k) => {
    const d = k === 'ArrowLeft' ? -1 : k === 'ArrowRight' ? 1 : 0;
    if (d) {
      if (J.modo === 'juega') {
        J.tx = Math.max(-420, Math.min(420, J.tx + d * 270));
        J.kd = d;
        J.kt = 0.24;
      }
      return true;
    }
    return /^( |Enter|ArrowUp|ArrowDown)$/.test(k);
  };
  const PRUEBA = {
    crea,
    ap,
    lim,
    escribe,
    vale,
    get N() {
      return N_;
    },
    get me() {
      return me;
    },
  };

  cv.addEventListener('pointercancel', () => {
    ag = null;
  });
  addEventListener('keyup', (e) => {
    if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') J.kd = 0;
  });
  addEventListener('blur', () => {
    ag = null;
    J.kd = 0;
  });
  return {
    title: LANG === 'es' ? 'Pandilla Mochi' : "Mochi's Crew",
    T,
    AJ,
    J,
    actualiza,
    pinta,
    pintaHud,
    arranca,
    portrait: portrait(),
    key(k, e) {
      if (J.modo !== 'juega') return;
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
