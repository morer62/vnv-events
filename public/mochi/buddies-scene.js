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
          ya: '¡Pum!',
          como: 'Llena una fila completa',
          wow: '¡Wow!',
          dos: '¡Dos filas!',
          tres: '¡Tres filas!',
          hola: '¡A salvo!',
          sopla: '¡Fuuu! Mochi sopló',
          bomba: '¡Viene una bomba!',
          sigue: 'Sigue',
          man: {'l':'Izquierda','r':'Derecha','g':'Girar','b':'Soltar'},
        }
      : {
          casi: 'So close!',
          ya: 'Pop!',
          como: 'Fill a whole row',
          wow: 'Wow!',
          dos: 'Two rows!',
          tres: 'Three rows!',
          hola: 'Safe!',
          sopla: 'Whoosh! Mochi blew',
          bomba: 'Here comes a bomb!',
          sigue: 'Next',
          man: {'l':'Left','r':'Right','g':'Turn','b':'Drop'},
        }),
  };
  const AJ = {
    porMundo: 4,
    get niveles() {
      return Math.ceil((datos.n + 80) / 20) * 20;
    },
    ancho: (n) => sabor(n).an || (n < 3 ? 6 : n < 12 ? 7 : 8),
    alto: (n) => (n < 3 ? 10 : 12),
    cae: (n) => Math.max(0.42, (1.15 - 0.62 * (1 - Math.exp(-dif(n) / 30))) * (sabor(n).ve || 1)), // segundos por casilla
    filas: (n) => Math.min(9, 2 + Math.round(dif(n) * 0.2)),
    corazones: 3,
    vozCada: 16,
    paradaCada: 5,
  };
  const SAB = [
      [3, '¡Rompe las piedras!', 'Break the rocks!', { t: ['piedra'] }],
      [4, '¡Rescata al pingüino!', 'Rescue the penguin!', { t: ['pin'] }],
      [6, '¡Piezas chiquitas!', 'Tiny pieces!', { chi: 1, mas: 1.2 }],
      [7, '¡Torre angostita!', 'Skinny tower!', { an: 5, mas: 0.8 }],
      [8, '¡Caen rapidito!', 'Falling fast!', { ve: 0.72 }],
      [9, '¡Piezas raras!', 'Funny pieces!', { ra: 1, mas: 0.75 }],
      [11, '¡Pingüinos entre piedras!', 'Penguins in the rocks!', { t: ['pin', 'piedra'] }],
    ],
    GRAN = { t: ['piedra', 'fila'], ve: 0.88, mas: 0.7 };
  difficulty.configure(SAB, GRAN);
  const hx = (c) => [1, 3, 5].map((i) => parseInt(c.substr(i, 2), 16)),
    mez = (a, b, k) => a.map((v, i) => v + (b[i] - v) * k),
    cs = (a) => `rgb(${a.map(Math.round)})`;
  let W,
    H,
    D,
    nivel = 1;

  /* piezas propias: de una a cinco casillas. Cada tamaño entra cuando el niño ya domina el anterior */
  const PZ = [
    [[0, 0]],
    [
      [0, 0],
      [1, 0],
    ],
    [
      [0, 0],
      [1, 0],
      [2, 0],
    ],
    [
      [0, 0],
      [1, 0],
      [0, 1],
    ],
    [
      [0, 0],
      [1, 0],
      [0, 1],
      [1, 1],
    ],
    [
      [0, 0],
      [1, 0],
      [2, 0],
      [0, 1],
    ],
    [
      [0, 0],
      [1, 0],
      [2, 0],
      [2, 1],
    ],
    [
      [0, 0],
      [1, 0],
      [2, 0],
      [1, 1],
    ],
    [
      [0, 1],
      [1, 1],
      [1, 0],
      [2, 0],
    ],
    [
      [0, 0],
      [1, 0],
      [1, 1],
      [2, 1],
    ],
    [
      [0, 0],
      [1, 0],
      [2, 0],
      [3, 0],
    ],
    [
      [0, 0],
      [2, 0],
      [0, 1],
      [1, 1],
      [2, 1],
    ],
    [
      [1, 0],
      [0, 1],
      [1, 1],
      [2, 1],
      [1, 2],
    ],
    [
      [0, 0],
      [0, 1],
      [1, 1],
      [2, 1],
      [2, 0],
    ],
  ];
  const CP = [
    ['#ffd0e2', '#ff78ae', '#c43878'],
    ['#ffe7a8', '#ffc531', '#d08f00'],
    ['#c9f3b0', '#5fc768', '#2f8a4c'],
    ['#cfe6ff', '#5aa0f5', '#2a5fb8'],
    ['#ffd3b0', '#ff914a', '#c9571a'],
    ['#ddd0ff', '#9775ee', '#5835b5'],
    ['#bdf6f0', '#2fc4bb', '#12827c'],
  ];
  const PC = [0, 1, 2, 3, 4, 5, 6, 1, 2, 3, 4, 5, 6, 0];
  const cub = (x, c, cara_) => {
    x.fillStyle = c[2];
    rr(x, 3, 8, 114, 109, 26);
    x.fill();
    x.fillStyle = gr(x, 0, 3, 0, 108, c[0], c[1], c[1]);
    rr(x, 3, 3, 114, 106, 26);
    x.fill();
    x.fillStyle = '#ffffff8c';
    rr(x, 16, 11, 88, 15, 8);
    x.fill();
    if (cara_)
      for (const s of [-1, 1]) {
        x.fillStyle = '#fff';
        x.beginPath();
        x.ellipse(60 + s * 21, 56, 13, 16, 0, 0, 7);
        x.fill();
        x.fillStyle = '#1b2433';
        x.beginPath();
        x.ellipse(60 + s * 19, 59, 7.5, 10.5, 0, 0, 7);
        x.fill();
        x.fillStyle = '#fff';
        x.beginPath();
        x.arc(60 + s * 19 - 3, 54, 3.3, 0, 7);
        x.fill();
      }
    if (cara_) {
      x.strokeStyle = '#1b2433';
      x.lineWidth = 4.5;
      x.beginPath();
      x.arc(60, 75, 9, 0.3, Math.PI - 0.3);
      x.stroke();
      x.fillStyle = '#ff6f9166';
      for (const s of [-1, 1]) {
        x.beginPath();
        x.ellipse(60 + s * 39, 77, 9, 6, 0, 0, 7);
        x.fill();
      }
    }
  };
  CP.forEach((c, i) => {
    sp('b' + i, 120, 120, (x) => cub(x, c));
    sp('c' + i, 120, 120, (x) => cub(x, c, 1));
  });
  sp('b7', 120, 120, (x) => {
    x.fillStyle = '#5c6679';
    rr(x, 3, 6, 114, 111, 20);
    x.fill();
    x.fillStyle = gr(x, 0, 3, 0, 108, '#d9dfe8', '#a5afbf', '#8a95a8');
    rr(x, 3, 3, 114, 106, 20);
    x.fill();
    x.strokeStyle = '#6b7689';
    x.lineWidth = 5;
    x.beginPath();
    x.moveTo(30, 4);
    x.lineTo(44, 34);
    x.lineTo(32, 58);
    x.moveTo(116, 46);
    x.lineTo(88, 58);
    x.lineTo(80, 86);
    x.stroke();
    x.fillStyle = '#ffffff80';
    rr(x, 16, 11, 60, 10, 5);
    x.fill();
  });
  sp('b8', 120, 120, (x) => {
    x.fillStyle = '#4a9fd0';
    rr(x, 3, 6, 114, 111, 24);
    x.fill();
    x.fillStyle = gr(x, 0, 3, 0, 108, '#f2fcff', '#bfeaff');
    rr(x, 3, 3, 114, 106, 24);
    x.fill();
    x.save();
    rr(x, 3, 3, 114, 106, 24);
    x.clip();
    x.drawImage(S.o10, -14, -20, 148, 148);
    x.restore();
    x.strokeStyle = '#fff';
    x.lineWidth = 6;
    rr(x, 6, 6, 108, 100, 22);
    x.stroke();
  });
  sp('b9', 120, 120, (x) => {
    bola(x, 60, 66, 46, '#6b7488', '#2f3648', '#12151f');
    x.strokeStyle = '#c08a5c';
    x.lineWidth = 8;
    x.beginPath();
    x.moveTo(84, 28);
    x.quadraticCurveTo(94, 10, 106, 18);
    x.stroke();
    for (const s of [-1, 1]) {
      x.fillStyle = '#fff';
      x.beginPath();
      x.ellipse(58 + s * 16, 62, 11, 14, 0, 0, 7);
      x.fill();
      x.fillStyle = '#1b2433';
      x.beginPath();
      x.arc(58 + s * 15, 65, 6, 0, 7);
      x.fill();
    }
    x.strokeStyle = '#fff';
    x.lineWidth = 4;
    x.beginPath();
    x.arc(58, 82, 9, 0.2, Math.PI - 0.2);
    x.stroke();
    x.drawImage(S.estrella, 88, 0, 34, 34);
  });
  /* ============ TABLERO: reglas puras ============ */
  const al = (T) => {
    T.r = (T.r + 0x6d2b79f5) | 0;
    let t = Math.imul(T.r ^ (T.r >>> 15), 1 | T.r);
    t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
    return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
  };
  const gira = (p) => {
    const h = Math.max(...p.map((c) => c[1]));
    return p.map(([x, y]) => [h - y, x]);
  };
  function bolsa(n) {
    const s = sabor(n),
      d = dif(n);
    if (s.chi) return [0, 1, 1, 2, 3, 3];
    if (s.ra) return [1, 2, 3, 4, 7, 1, 11, 3, d > 14 ? 12 : 2, d > 20 ? 13 : 3];
    const b = n < 3 ? [1, 2, 3, 3, 4] : [2, 3, 4, 5, 6, 1];
    if (d > 5) b.push(7, 10);
    if (d > 12) b.push(8, 9, 1, 3);
    if (d > 40) b.push(11, 0);
    return b;
  }
  function creaT(n, int = 0) {
    const C = AJ.ancho(n),
      F = AJ.alto(n),
      R = azar(n * 2741 + 13),
      d = dif(n),
      s = sabor(n),
      ti = s.t || ['fila'],
      T = { C, F, n, c: Array(C * F).fill(null), r: (n * 6007 + int * 991) | 0, b: bolsa(n), q: [], me: {} };
    if (ti.includes('piedra') || ti.includes('pin')) {
      const k = Math.min(5, (d < 4 ? 2 : ti.includes('pin') ? 4 : 3) + Math.floor(d / 22)),
        h = [];
      let u = -1;
      for (let i = 0; i < k; i++) {
        let a;
        do a = (R() * C) | 0;
        while (a === u && R() < 0.7);
        u = a;
        h.push(a);
        const a2 = d > 9 && R() < 0.45 ? (a + 1) % C : a;
        for (let x = 0; x < C; x++) if (x !== a && x !== a2) T.c[(F - 1 - i) * C + x] = 7;
      }
      if (ti.includes('pin')) {
        const q = d < 6 ? 1 : d < 24 ? 2 : 3;
        let c = 0,
          g = 0;
        while (c < q && g++ < 200) {
          const y = F - 1 - (c % 2),
            x = (R() * C) | 0;
          if (T.c[y * C + x] === 7) {
            T.c[y * C + x] = 8;
            c++;
          }
        }
        T.me.pin = c;
      }
      if (ti.includes('piedra')) T.me.piedra = T.c.filter((v) => v === 7).length;
    }
    if (ti.includes('fila')) T.me.fila = Math.max(2, Math.round(AJ.filas(n) * (s.mas || 1)));
    T.meta = { ...T.me };
    for (let i = 0; i < 3; i++) T.q.push(saca(T));
    return T;
  }
  /* saca de la bolsa sin repetir hasta vaciarla: siempre llega la pieza que hace falta */
  function saca(T) {
    if (!T.bo || !T.bo.length) {
      T.bo = [...T.b];
      for (let i = T.bo.length - 1; i > 0; i--) {
        const j = (al(T) * (i + 1)) | 0;
        [T.bo[i], T.bo[j]] = [T.bo[j], T.bo[i]];
      }
    }
    return T.bo.pop();
  }
  const cabe = (T, p, x, y) =>
    p.every(([a, b]) => {
      const u = x + a,
        v = y + b;
      return u >= 0 && u < T.C && v < T.F && (v < 0 || T.c[v * T.C + u] === null);
    });
  const fondo_ = (T, p, x, y) => {
    while (cabe(T, p, x, y + 1)) y++;
    return y;
  };
  const llenas = (T) => {
    const r = [];
    for (let y = 0; y < T.F; y++) {
      let k = true;
      for (let x = 0; x < T.C; x++)
        if (T.c[y * T.C + x] === null) {
          k = false;
          break;
        }
      if (k) r.push(y);
    }
    return r;
  };
  function cuenta(T, v) {
    if (v === 7 && T.me.piedra > 0) T.me.piedra--;
    if (v === 8) T.me.pin--;
  }
  function borra(T, ys) {
    for (const y of ys) {
      for (let x = 0; x < T.C; x++) cuenta(T, T.c[y * T.C + x]);
    }
    const q = new Set(ys),
      n = [];
    for (let y = 0; y < T.F; y++) if (!q.has(y)) n.push(...T.c.slice(y * T.C, (y + 1) * T.C));
    T.c = [...Array(ys.length * T.C).fill(null), ...n];
    if (T.me.fila > 0) T.me.fila = Math.max(0, T.me.fila - ys.length);
  }
  const listo = (T) => Object.values(T.me).every((v) => v <= 0);
  function pega(T, p, x, y, v) {
    let f = false;
    for (const [a, b] of p) {
      if (y + b < 0) f = true;
      else T.c[(y + b) * T.C + x + a] = v;
    }
    return f;
  }
  /* el programa que prueba los niveles: busca el mejor lugar para cada pieza */
  function mejor(T, k, ru = 0) {
    let m = 1e9,
      r = null,
      p = PZ[k];
    for (let g = 0; g < 4; g++) {
      const w = Math.max(...p.map((c) => c[0]));
      for (let x = 0; x < T.C - w; x++) {
        const h0 = -Math.max(...p.map((c) => c[1])) - 1;
        if (!cabe(T, p, x, h0)) continue;
        const y = fondo_(T, p, x, h0),
          U = { ...T, c: [...T.c], me: { ...T.me } },
          f = pega(U, p, x, y, 0),
          l = llenas(U);
        if (f && !l.length) continue;
        let a = 0,
          hu = 0,
          bu = 0,
          an = 0;
        const n = U.c;
        for (let q = 0; q < T.C; q++) {
          let t = 0,
            v = false;
          for (let e = 0; e < T.F; e++) {
            const o = n[e * T.C + q] !== null;
            if (o && !v) {
              v = true;
              t = T.F - e;
            } else if (!o && v) hu++;
          }
          a += t;
          if (q) bu += Math.abs(t - an);
          an = t;
        }
        const s = a * 0.51 + hu * 3.6 * 1 + bu * 0.18 - l.length * 3 + (Math.random() - 0.5) * ru - y * 0.1;
        if (s < m) {
          m = s;
          r = { p, x, y, g };
        }
      }
      p = gira(p);
    }
    return r;
  }
  /* ============ JUEGO ============ */
  const J = {
    modo: 'menu',
    t: 0,
    f: '',
    ft: 0,
    p: null,
    x: 0,
    y: 0,
    k: 0,
    ca: 0,
    tq: 0,
    pide: 0,
    vz: 0,
    vida: 3,
    muere: 0,
    pasa: 0,
    sac: 0,
    int: 0,
    sq: 0,
    fe: 0,
    gi: 0,
    dx: 0,
    vio: 0,
  };
  let T_ = null,
    par = [],
    cam = {},
    cielo = null,
    lin = null;
  const DAS = { d: 0, t: 0, b: 0 };
  function empieza() {
    T_ = creaT(nivel, J.int);
    Object.assign(J, { f: 'juega', ft: 0, pide: 0, vz: 0, bom: 0, vio: 0, sq: 0 });
    DAS.d = DAS.b = 0;
    lin = null;
    cielo = null;
    talla();
    nueva();
  }
  function nueva() {
    if (J.bom) {
      J.k = -1;
      J.p = [[0, 0]];
      J.v = 9;
      J.bom = 0;
    } else {
      J.k = T_.q.shift();
      T_.q.push(saca(T_));
      J.p = PZ[J.k];
      J.v = J.k < 0 ? 9 : PC[J.k];
    }
    const w = Math.max(...J.p.map((c) => c[0])) + 1,
      h = Math.max(...J.p.map((c) => c[1])) + 1;
    J.x = (T_.C - w) >> 1;
    J.y = -h;
    J.dx = J.x;
    J.gi = 0;
    J.tq = AJ.cae(nivel) * 0.5;
    J.pos = 0;
    if (!cabe(T_, J.p, J.x, -h + 1) || (T_.c.slice(0, T_.C).some((v) => v !== null) && !cabe(T_, J.p, J.x, 0)))
      lleno();
  }
  /* se llenó: Mochi sopla las de arriba y se sigue jugando, pero cuesta un corazón */
  function lleno() {
    J.vida--;
    J.sac = 0.3;
    son.golpe();
    if (J.vida <= 0) {
      J.modo = 'muere';
      J.muere = 2;
      son.pierde();
      dice({ s: T.casi, b: T.otra, t: 1.9, g: 0.9, c: '#bfe0ff' });
      return;
    }
    const q = Math.ceil(T_.F * 0.5);
    for (let y = 0; y < q; y++)
      for (let x = 0; x < T_.C; x++) {
        const i = y * T_.C + x,
          v = T_.c[i];
        if (v !== null && v < 7) {
          chispa(x + 0.5, y + 0.5, CP[v][1], 3);
          T_.c[i] = null;
        }
      }
    dice({ s: T.sopla, t: 1.2, g: 0.6, c: '#7ee0ff' });
    ruido(0.7, 0.5, 1400, 300);
    J.y = -Math.max(...J.p.map((c) => c[1])) - 1;
  }
  function arranca(n) {
    session.reset();
    nivel = n;
    J.int = 0;
    Object.assign(J, { modo: 'juega', vida: AJ.corazones, muere: 0, pasa: 0, sac: 0, ca: 0, fe: 0 });
    par = [];
    clear();
    empieza();
    dice({ s: T.niv + ' ' + n, b: nomS(n) || (n < 3 ? T.como : ''), t: n < 3 ? 2 : 1.4, g: 0.8 });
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
  const chispa = (x, y, c, n = 8) => {
    for (let i = 0; i < n; i++) {
      const a = Math.random() * 6.283,
        v = 2 + Math.random() * 6;
      par.push({ x, y, vx: Math.cos(a) * v, vy: Math.sin(a) * v - 2, t: 0.6, c });
    }
  };
  const viva = () => J.modo === 'juega' && J.f === 'juega';
  function mueve(d) {
    if (!viva()) return false;
    if (cabe(T_, J.p, J.x + d, J.y)) {
      J.x += d;
      J.pos = Math.max(0, J.pos - 0.12);
      nota(440, 0.04, 0.06);
      return true;
    }
    return false;
  }
  function rota() {
    if (!viva() || J.k < 0) return;
    const q = gira(J.p);
    for (const [a, b] of [
      [0, 0],
      [-1, 0],
      [1, 0],
      [0, -1],
      [-2, 0],
      [2, 0],
      [-1, -1],
      [1, -1],
    ])
      if (cabe(T_, q, J.x + a, J.y + b)) {
        J.p = q;
        J.x += a;
        J.y += b;
        J.gi = 0.13;
        J.pos = Math.max(0, J.pos - 0.15);
        nota(587, 0.07, 0.1, 'triangle');
        return;
      }
    nota(196, 0.08, 0.08, 'triangle');
  }
  function suelta1() {
    if (!viva()) return;
    const y = fondo_(T_, J.p, J.x, J.y);
    J.caida = y - J.y;
    J.y = y;
    J.sq = 0.16;
    J.sac = 0.1;
    fija();
  }
  function fija() {
    son.cae();
    nota(150, 0.12, 0.2, 'triangle');
    for (const [a] of J.p) chispa(J.x + a + 0.5, J.y + 1, '#ffffffb0', 1);
    DAS.b = 0;
    if (J.k < 0) {
      const cx = J.x,
        cy = J.y;
      for (let y = cy - 1; y <= cy + 1; y++)
        for (let x = cx - 1; x <= cx + 1; x++)
          if (x >= 0 && x < T_.C && y >= 0 && y < T_.F) {
            const i = y * T_.C + x,
              v = T_.c[i];
            if (v !== null) {
              cuenta(T_, v);
              chispa(x + 0.5, y + 0.5, '#ffd84d', 5);
              T_.c[i] = null;
            }
          }
      son.golpe();
      J.sac = 0.35;
      dice({ s: T.pum, t: 0.9, g: 0.7, c: '#ffd84d' });
      sigue1();
      return;
    }
    const f = pega(T_, J.p, J.x, J.y, J.v),
      l = llenas(T_);
    if (l.length) {
      lin = { y: l, t: 0.42 };
      J.f = 'linea';
      son.estrella();
      [523, 659, 784, 1047].slice(0, l.length + 1).forEach((q, i) => nota(q, 0.25, 0.2, 'triangle', i * 0.06));
      gana1([0, 3, 8, 15, 24][Math.min(4, l.length)]);
      J.fe = 1;
      if (l.length > 1)
        dice({ s: l.length === 2 ? T.dos : l.length === 3 ? T.tres : T.wow, t: 1.1, g: 0.6, c: '#ffd84d' });
      return;
    }
    if (f) {
      lleno();
      if (J.modo === 'juega') sigue1();
      return;
    }
    sigue1();
  }
  function sigue1() {
    if (listo(T_)) {
      J.modo = 'pasa';
      J.pasa = 2.8;
      J.p = null;
      gana1(J.vida * 2);
      subeNivel();
      return;
    }
    J.f = 'juega';
    if (++J.ca >= AJ.vozCada && !J.pide) {
      J.ca = 0;
      J.pide = session.mic ? 2.8 : 1.3;
      session.oye = !!session.mic;
      $('pide').classList.add('on');
    }
    nueva();
  }
  function actualiza(dt) {
    J.t += dt;
    musica();
    letreros(dt);
    J.sac = Math.max(0, J.sac - dt);
    J.fe = Math.max(0, J.fe - dt);
    J.sq = Math.max(0, J.sq - dt);
    J.gi = Math.max(0, J.gi - dt);
    J.dx += (J.x - J.dx) * Math.min(1, dt * 26);
    for (const p of par) {
      p.t -= dt;
      p.x += p.vx * dt;
      p.y += p.vy * dt;
      p.vy += 16 * dt;
    }
    par = par.filter((p) => p.t > 0);
    if (J.pide > 0) {
      J.pide -= dt;
      const v = escucha();
      if (v || J.pide <= 0) {
        J.pide = 0;
        session.oye = false;
        $('pide').classList.remove('on');
        if (v) {
          J.bom = 1;
          son.burbuja();
          dice({ s: T.bomba, t: 1.1, g: 0.55, c: '#ffd84d' });
        } else {
          T_.q[0] = n1(T_);
        }
      }
    } else escucha();
    if (J.modo === 'muere') {
      if ((J.muere -= dt) <= 0) {
        J.int++;
        J.vida = AJ.corazones;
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
        J.vida = AJ.corazones;
        J.modo = 'juega';
        empieza();
        dice({ s: T.niv + ' ' + nivel, b: nomS(nivel), t: 1.4, g: 0.8 });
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
    if (J.f === 'linea') {
      if ((lin.t -= dt) <= 0) {
        for (const y of lin.y)
          for (let x = 0; x < T_.C; x++) {
            const v = T_.c[y * T_.C + x];
            if (v === 8) {
              chispa(x + 0.5, y + 0.5, '#fff', 20);
              dice({ s: T.hola, t: 1.3, g: 0.6, c: '#7ee0ff', im: 'o10' });
              gana1(5);
              J.fe = 2;
            }
          }
        borra(T_, lin.y);
        lin = null;
        sigue1();
      }
      pintaHud();
      return;
    }
    if (DAS.d && (DAS.t -= dt) <= 0) {
      DAS.t = 0.075;
      mueve(DAS.d);
    }
    const pi = !cabe(T_, J.p, J.x, J.y + 1);
    if (pi) {
      J.pos += dt;
      if (J.pos > (nivel < 4 ? 0.75 : 0.5)) fija();
    } else {
      J.tq -= dt * (DAS.b ? 12 : 1);
      if (J.tq <= 0) {
        J.tq += AJ.cae(nivel);
        J.y++;
        J.pos = 0;
      }
    }
    pintaHud();
  }
  const n1 = () => 0; // en silencio llega una pieza de una casilla, que cabe en cualquier hueco
  /* ============ PINTAR ============ */
  function talla() {
    D = Math.min(devicePixelRatio || 1, 2);
    W = cv.width = (innerWidth * D) | 0;
    H = cv.height = (innerHeight * D) | 0;
    if (!T_) return;
    const pe = innerWidth < 700 || innerHeight > innerWidth,
      to = matchMedia('(pointer:coarse)').matches,
      ar = (pe ? 200 : 92) * D,
      ab = (pe && to ? 116 : 22) * D,
      la = pe ? 14 * D : Math.min(320 * D, W * 0.26),
      u = Math.min((W - la * 2) / (T_.C + 0.3), (H - ar - ab) / (T_.F + 0.3), 78 * D);
    cam = { u, pe, x: (W - u * T_.C) / 2, y: ar + (H - ar - ab - u * T_.F) / 2 };
  }
  addEventListener('resize', talla);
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
    const im = [...new Set(m.p)].filter((k) => k !== 'mochiCartel');
    [
      [0.07, 0.3],
      [0.93, 0.34],
      [0.2, 0.2],
      [0.82, 0.2],
    ].forEach(([a, h], i) => {
      const s = S[im[i % im.length]],
        hh = H * h * (cam.pe ? 0.7 : 1);
      x.drawImage(
        s,
        W * a - (hh * s.width) / s.height / 2,
        H * (i < 2 ? 0.98 : 0.9) - hh,
        (hh * s.width) / s.height,
        hh,
      );
    });
    cielo = c;
  }
  /* la carita va en la casilla de en medio de cada pieza, para que se sienta una sola */
  const carade = (p) => {
    const mx = p.reduce((a, c) => a + c[0], 0) / p.length,
      my = p.reduce((a, c) => a + c[1], 0) / p.length;
    let m = 9,
      r = 0;
    p.forEach((c, i) => {
      const d = Math.hypot(c[0] - mx, c[1] - my);
      if (d < m - 0.01) {
        m = d;
        r = i;
      }
    });
    return r;
  };
  function pinta() {
    if (!cielo || cielo.width !== W || cielo.height !== H) fondoC();
    const { u, x: X0, y: Y0 } = cam,
      T0 = T_,
      sa = calma ? 0 : J.sac * u * 0.8,
      X = (x) => X0 + x * u,
      Y = (y) => Y0 + y * u;
    g.setTransform(1, 0, 0, 1, 0, 0);
    g.drawImage(cielo, 0, 0);
    g.translate((Math.random() - 0.5) * sa, (Math.random() - 0.5) * sa);
    g.fillStyle = '#143a5238';
    rr(g, X(0) - u * 0.16, Y(0) - u * 0.06, u * (T0.C + 0.32), u * (T0.F + 0.32), u * 0.34);
    g.fill();
    g.fillStyle = '#fff';
    rr(g, X(0) - u * 0.16, Y(0) - u * 0.16, u * (T0.C + 0.32), u * (T0.F + 0.32), u * 0.34);
    g.fill();
    for (let x = 0; x < T0.C; x++)
      for (let y = 0; y < T0.F; y++) {
        g.fillStyle = x % 2 ? '#dcebf6' : '#eaf4fb';
        g.fillRect(X(x), Y(y), u + 1, u + 1);
      }
    const d = (k, x, y, e = u) => g.drawImage(S[k], x - e * 0.02, y - e * 0.02, e * 1.04, e * 1.04);
    if (J.modo === 'juega' && J.f === 'juega' && J.p) {
      /* luz que enseña dónde va a caer */
      const y = fondo_(T0, J.p, J.x, J.y),
        c = J.k < 0 ? '#ffb02e' : CP[J.v][1];
      const cs_ = new Map();
      for (const [a, b] of J.p) cs_.set(a, Math.max(cs_.get(a) ?? -9, b));
      for (const [a, b] of cs_) {
        const y1 = Y(Math.max(0, J.y + b + 1)),
          y2 = Y(y + b + 1);
        if (y2 > y1) {
          g.fillStyle = c + '26';
          g.fillRect(X(J.x + a), y1, u, y2 - y1);
        }
      }
      for (const [a, b] of J.p)
        if (y + b >= 0) {
          g.strokeStyle = c;
          g.lineWidth = u * 0.07;
          g.setLineDash([u * 0.16, u * 0.12]);
          rr(g, X(J.x + a) + u * 0.07, Y(y + b) + u * 0.07, u * 0.86, u * 0.86, u * 0.2);
          g.stroke();
          g.setLineDash([]);
          g.fillStyle = c + '38';
          g.fill();
        }
    }
    for (let y = 0; y < T0.F; y++) {
      const li = lin && lin.y.includes(y),
        k = li ? Math.max(0, lin.t / 0.42) : 1;
      for (let x = 0; x < T0.C; x++) {
        const v = T0.c[y * T0.C + x];
        if (v === null) continue;
        if (li) {
          const e = u * (k < 0.6 ? k / 0.6 : 1 + (1 - k) * 0.3);
          g.globalAlpha = k;
          d('b' + v, X(x + 0.5) - e / 2, Y(y + 0.5) - e / 2, e);
          g.globalAlpha = 1;
        } else d('b' + v, X(x), Y(y));
      }
      if (li) {
        g.fillStyle =
          '#ffffff' +
          Math.round(200 * Math.abs(Math.sin(k * 9)))
            .toString(16)
            .padStart(2, '0');
        g.fillRect(X(0), Y(y), u * T0.C, u);
      }
    }
    if (J.p && J.f === 'juega' && J.modo !== 'pasa') {
      g.save();
      g.beginPath();
      g.rect(X(0) - u, Y(0) - u * 0.16, u * (T0.C + 2), u * (T0.F + 1));
      g.clip();
      const q = carade(J.p),
        w = Math.max(...J.p.map((c) => c[0])) + 1,
        h = Math.max(...J.p.map((c) => c[1])) + 1,
        ba = J.pos > 0 ? 0 : (1 - Math.max(0, Math.min(1, J.tq / AJ.cae(nivel)))) * 0.0;
      g.translate(X(J.dx + w / 2), Y(J.y + h / 2 + ba));
      if (J.gi > 0) g.rotate((((-J.gi / 0.13) * Math.PI) / 2) * 0.6);
      J.p.forEach(([a, b], i) =>
        d(J.k < 0 ? 'b9' : (i === q ? 'c' : 'b') + J.v, (a - w / 2) * u, (b - h / 2) * u),
      );
      g.restore();
    }
    for (const p of par) {
      g.globalAlpha = Math.min(1, p.t * 3);
      g.fillStyle = p.c;
      g.beginPath();
      g.arc(X(p.x), Y(p.y), u * 0.09, 0, 7);
      g.fill();
    }
    g.globalAlpha = 1;
    lados();
    pintaLetreros(cam.pe ? H * 0.42 : 0);
  }
  function pieza(k, cx, cy, e) {
    if (k < 0) {
      g.drawImage(S.b9, cx - e * 0.6, cy - e * 0.6, e * 1.2, e * 1.2);
      return;
    }
    const p = PZ[k],
      w = Math.max(...p.map((c) => c[0])) + 1,
      h = Math.max(...p.map((c) => c[1])) + 1,
      q = carade(p);
    e *= Math.min(1, 2.6 / Math.max(w, h));
    p.forEach(([a, b], i) =>
      g.drawImage(
        S[(i === q ? 'c' : 'b') + PC[k]],
        cx + (a - w / 2) * e,
        cy + (b - h / 2) * e,
        e * 1.02,
        e * 1.02,
      ),
    );
  }
  function lados() {
    g.setTransform(1, 0, 0, 1, 0, 0);
    const l = Object.keys(T_.meta),
      pe = cam.pe;
    g.textAlign = 'center';
    g.textBaseline = 'middle';
    const bur = (x, y, w, h) => {
        g.fillStyle = '#143a5238';
        rr(g, x, y + 5 * D, w, h, 22 * D);
        g.fill();
        g.fillStyle = '#fffffff0';
        rr(g, x, y, w, h, 22 * D);
        g.fill();
      },
      num = (t, x, y, f, c = '#1B3A4B') => {
        g.font = `700 ${f}px Fredoka`;
        g.fillStyle = c;
        g.fillText(t, x, y);
      };
    const un = (k, x, y, e) => {
      const v = T_.me[k];
      if (k === 'fila') {
        const q = e * 0.3;
        for (let i = 0; i < 4; i++)
          g.drawImage(
            S[(i === 1 ? 'c' : 'b') + [3, 1, 2, 0][i]],
            x + (i - 2) * q,
            y - q * 0.5,
            q * 1.03,
            q * 1.03,
          );
      } else {
        const q = k === 'pin' ? e * 0.9 : e * 0.8;
        g.drawImage(S[k === 'pin' ? 'b8' : 'b7'], x - q / 2, y - q / 2, q, q);
      }
      const r = e * 0.27,
        a = x + e * 0.44,
        b = y + e * 0.34;
      g.fillStyle = v > 0 ? '#1B3A4B' : '#2f9e66';
      g.beginPath();
      g.arc(a, b, r, 0, 7);
      g.fill();
      if (v > 0) num(v, a, b + D, r * 1.15, '#fff');
      else {
        g.strokeStyle = '#fff';
        g.lineWidth = r * 0.28;
        g.lineCap = 'round';
        g.beginPath();
        g.moveTo(a - r * 0.45, b);
        g.lineTo(a - r * 0.1, b + r * 0.38);
        g.lineTo(a + r * 0.48, b - r * 0.36);
        g.stroke();
      }
    };
    const cor = (x, y, e) => {
      for (let i = 0; i < AJ.corazones; i++) {
        g.save();
        g.translate(x + (i - 1) * e * 1.25, y);
        g.scale(e / 24, e / 24);
        g.beginPath();
        g.moveTo(0, 10);
        g.bezierCurveTo(-14, 0, -11, -11, -5, -11);
        g.bezierCurveTo(-2, -11, 0, -9, 0, -6);
        g.bezierCurveTo(0, -9, 2, -11, 5, -11);
        g.bezierCurveTo(11, -11, 14, 0, 0, 10);
        g.fillStyle = i < J.vida ? '#ff4f6e' : '#c9d3de';
        g.fill();
        g.restore();
      }
    };
    const ne = J.bom ? -1 : T_.q[0];
    if (pe) {
      const h = 72 * D,
        y = 120 * D,
        w1 = (l.length > 1 ? 148 : 94) * D,
        w2 = (l.length > 1 ? 92 : 104) * D,
        w3 = (l.length > 1 ? 88 : 100) * D,
        x = (W - w1 - w2 - w3 - 20 * D) / 2;
      bur(x, y, w1, h);
      l.forEach((k, i) =>
        un(k, x + (l.length > 1 ? 36 + i * 68 : 43) * D, y + h / 2 - 3 * D, (l.length > 1 ? 48 : 54) * D),
      );
      bur(x + w1 + 10 * D, y, w2, h);
      cor(x + w1 + 10 * D + w2 / 2, y + h / 2, (l.length > 1 ? 21 : 24) * D);
      bur(x + w1 + w2 + 20 * D, y, w3, h);
      num(T.sigue, x + w1 + w2 + 20 * D + w3 / 2, y + 13 * D, 13 * D);
      pieza(ne, x + w1 + w2 + 20 * D + w3 / 2, y + h * 0.6, 19 * D);
    } else {
      const w = 150 * D,
        x = Math.max(18 * D, (cam.x - w) / 2),
        h = (l.length * 104 + 86) * D,
        y = H * 0.24;
      bur(x, y, w, h);
      l.forEach((k, i) => un(k, x + w * 0.44, y + (58 + i * 104) * D, 84 * D));
      cor(x + w / 2, y + h - 36 * D, 30 * D);
      const R = cam.x + cam.u * T_.C,
        x2 = Math.min(W - w - 18 * D, R + (W - R - w) / 2);
      bur(x2, H * 0.24, w, 150 * D);
      num(T.sigue, x2 + w / 2, H * 0.24 + 22 * D, 20 * D);
      pieza(ne, x2 + w / 2, H * 0.24 + 90 * D, 40 * D);
      const s = J.fe > 0 || J.modo === 'pasa' ? Math.abs(Math.sin(J.t * 8)) * 24 * D : 0,
        q = 170 * D;
      g.drawImage(S['o' + datos.k], x2 + w / 2 - q / 2, H * 0.24 + 172 * D - s, q, q);
    }
    g.textBaseline = 'alphabetic';
  }
  let hA = '';
  function pintaHud() {
    let a = 0,
      b = 0;
    for (const k in T_.meta) {
      a += T_.meta[k];
      b += Math.max(0, T_.me[k]);
    }
    const p = J.modo === 'pasa' ? 100 : a ? (1 - b / a) * 100 : 0,
      s = (p | 0) + '|' + datos.s + nivel;
    if (s === hA) return;
    hA = s;
    $('barra').style.width = p + '%';
    $('mon').textContent = datos.s;
    $('lugar').textContent = nivel;
    $('luego').textContent = nivel + 1;
  }
  document.body.insertAdjacentHTML(
    'beforeend',
    '<div class="mandos bq">' +
      [
        ['l', 'M34 14 14 32l20 18M16 32h36'],
        ['r', 'M30 14l20 18-20 18M48 32H12'],
        ['g', 'M50 32a18 18 0 1 1-6-13.500M46 8v12H34'],
        ['b', 'M14 26l18 18 18-18M32 42V8M12 56h40'],
      ]
        .map(
          ([k, d]) =>
            `<button data-k="${k}" tabindex="-1" aria-label="${T.man[k]}"><svg viewBox="0 0 64 64" fill="none" stroke="#1B3A4B" stroke-width="8" stroke-linecap="round" stroke-linejoin="round" width="100%" height="100%"><path d="${d}"/></svg></button>`,
        )
        .join('') +
      '</div>',
  );
  for (const b of document.querySelectorAll('.mandos.bq button')) {
    const k = b.dataset.k,
      fin = () => {
        b.classList.remove('on');
        if (k === 'l' || k === 'r') DAS.d = 0;
      };
    b.addEventListener('pointerdown', (e) => {
      e.preventDefault();
      audio();
      b.setPointerCapture(e.pointerId);
      b.classList.add('on');
      if (k === 'g') rota();
      else if (k === 'b') suelta1();
      else {
        DAS.d = k === 'l' ? -1 : 1;
        DAS.t = 0.24;
        mueve(DAS.d);
      }
    });
    for (const v of ['pointerup', 'pointercancel', 'lostpointercapture']) b.addEventListener(v, fin);
  }
  /* dedo sobre el tablero: arrastra para mover, toca para girar, desliza hacia abajo para soltar */
  let ag = null;
  cv.addEventListener('pointerdown', (e) => {
    if (!e.isPrimary) return;
    audio();
    cv.setPointerCapture(e.pointerId);
    if (viva()) ag = { x: e.clientX, y: e.clientY, c: J.x, t: performance.now(), m: 0 };
  });
  cv.addEventListener('pointermove', (e) => {
    if (!e.isPrimary) return;
    if (!ag || !viva()) return;
    const dx = (e.clientX - ag.x) * D,
      dy = (e.clientY - ag.y) * D;
    if (!ag.m && dy > cam.u * 1.3 && dy > Math.abs(dx) * 1.6) {
      ag = null;
      suelta1();
      return;
    }
    const q = ag.c + Math.round(dx / cam.u);
    let g = 0;
    while (J.x !== q && g++ < 9) if (!mueve(Math.sign(q - J.x))) break;
    if (Math.abs(dx) > cam.u * 0.5) ag.m = 1;
  });
  cv.addEventListener('pointercancel', () => { ag = null; });
  cv.addEventListener('pointerup', (e) => {
    if (ag && !ag.m && performance.now() - ag.t < 420 && Math.hypot(e.clientX - ag.x, e.clientY - ag.y) < 14)
      rota();
    ag = null;
  });
  const toca = () => {},
    suelta = () => {
      DAS.d = 0;
      DAS.b = 0;
    },
    desliza = () => {},
    tecla = (k) => {
      if (k === 'ArrowLeft' || k === 'ArrowRight') {
        DAS.d = k === 'ArrowLeft' ? -1 : 1;
        DAS.t = 0.22;
        mueve(DAS.d);
        return true;
      }
      if (k === 'ArrowUp' || k === ' ' || k === 'Enter') {
        rota();
        return true;
      }
      if (k === 'ArrowDown') {
        suelta1();
        return true;
      }
    };
  const PRUEBA = {
    get T() {
      return T_;
    },
    creaT,
    mejor,
    pega,
    llenas,
    borra,
    listo,
    saca,
    PZ,
    suelta1,
    rota,
    mueve,
    get cam() {
      return cam;
    },
  };
  return {
    title: LANG === 'es' ? 'Bloquecitos' : 'Block Buddies',
    T, AJ, J, actualiza, pinta, pintaHud, arranca,
    portrait: portrait(),
    key(k, e) {
      if (e.repeat || J.modo !== 'juega') return;
      audio();
      if (tecla(k)) e.preventDefault();
    },
    get nivel() { return nivel; },
    get flag() { return 0; },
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
    get test() { return PRUEBA; },
  };
};
