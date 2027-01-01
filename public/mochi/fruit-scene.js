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
          como: 'Junta tres frutas iguales',
          doble: '¡Doble Pum!',
          cadena: '¡Cadena',
          junta: '¡Junta los dos poderes!',
          poderes: '¡Dos poderes!',
          flor: '¡Flor Pum!',
          hola: '¡A salvo!',
          mezcla: '¡A mezclar!',
          masj: 'Ahora con más jugadas',
          jug: 'jugadas',
        }
      : {
          casi: 'So close!',
          ya: 'Pop!',
          como: 'Match three fruits',
          doble: 'Double Pop!',
          cadena: 'Chain',
          junta: 'Combine the two powers!',
          poderes: 'Two powers!',
          flor: 'Flower Pop!',
          hola: 'Safe!',
          mezcla: 'Mix it up!',
          masj: 'Now with more moves',
          jug: 'moves',
        }),
  };
  const AJ = {
    porMundo: 4,
    get niveles() {
      return Math.ceil((datos.n + 80) / 20) * 20;
    },
    lado: (n) => {
      const d = dif(n);
      return d < 3 ? 5 : d < 9 ? 6 : 7;
    }, // casillas de ancho
    frutas: (n) => {
      const d = dif(n);
      return d < 4 ? 4 : d < 60 ? 5 : n % 3 ? 5 : 6;
    }, // cuántas frutas distintas
    pista: (n) => (n < 4 ? 3.5 : 6), // segundos quieto antes de enseñar una jugada
    ayuda: (n) => MOVS[(n > 200 ? 101 + ((n - 101) % 100) : n) - 1] || 20,
    vozCada: 7,
    paradaCada: 5,
  };
  const SAB = [
      [3, '¡Rompe el hielo!', 'Break the ice!', { t: ['hielo'] }],
      [4, '¡Baja al pingüino!', 'Bring the penguin down!', { t: ['pin'] }],
      [6, '¡Cajas sorpresa!', 'Surprise boxes!', { t: ['caja'] }],
      [7, '¡Canasta de frutas!', 'Fruit basket!', { t: ['junta'], k: 3 }],
      [8, '¡Hielo grueso!', 'Thick ice!', { t: ['hielo'], g: 2 }],
      [11, '¡Pingüinos en el hielo!', 'Penguins on ice!', { t: ['pin', 'hielo'] }],
      [16, '¡Cajas y más cajas!', 'Boxes and more boxes!', { t: ['caja', 'junta'], k: 1 }],
    ],
    GRAN = { t: ['pin', 'junta'], k: 2 };
  difficulty.configure(SAB, GRAN);
  const hx = (c) => [1, 3, 5].map((i) => parseInt(c.substr(i, 2), 16)),
    mez = (a, b, k) => a.map((v, i) => v + (b[i] - v) * k),
    cs = (a) => `rgb(${a.map(Math.round)})`;
  let W,
    H,
    D,
    nivel = 1;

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

  sp('caja', 150, 150, (x) => {
    x.fillStyle = gr(x, 0, 10, 0, 140, '#e9b878', '#c98744', '#8f5620');
    rr(x, 8, 8, 134, 134, 22);
    x.fill();
    x.strokeStyle = '#7a4518';
    x.lineWidth = 7;
    x.beginPath();
    x.moveTo(30, 30);
    x.lineTo(120, 120);
    x.moveTo(120, 30);
    x.lineTo(30, 120);
    x.stroke();
    rr(x, 16, 16, 118, 118, 16);
    x.stroke();
    x.fillStyle = '#ffffff40';
    rr(x, 22, 20, 106, 12, 6);
    x.fill();
  });
  sp('hielo1', 150, 150, (x) => {
    x.fillStyle = gr(x, 0, 0, 150, 150, '#e8fbffcc', '#9fe0ffcc', '#6fc4f2cc');
    rr(x, 5, 5, 140, 140, 24);
    x.fill();
    x.strokeStyle = '#fff';
    x.lineWidth = 6;
    rr(x, 8, 8, 134, 134, 22);
    x.stroke();
    x.strokeStyle = '#ffffffd0';
    x.lineWidth = 7;
    x.beginPath();
    x.moveTo(26, 56);
    x.lineTo(56, 26);
    x.moveTo(28, 82);
    x.lineTo(44, 66);
    x.moveTo(96, 124);
    x.lineTo(124, 96);
    x.stroke();
  });
  sp('hielo2', 150, 150, (x) => {
    x.drawImage(S.hielo1, 0, 0);
    x.fillStyle = '#3f9fe080';
    rr(x, 5, 5, 140, 140, 24);
    x.fill();
    x.strokeStyle = '#fff';
    x.lineWidth = 5;
    x.beginPath();
    for (let i = 0; i < 3; i++) {
      const a = (i * Math.PI) / 3;
      x.moveTo(75 - Math.cos(a) * 44, 75 - Math.sin(a) * 44);
      x.lineTo(75 + Math.cos(a) * 44, 75 + Math.sin(a) * 44);
    }
    x.stroke();
  });
  sp('iris', 150, 150, (x) => {
    const c = ['#ff4d5e', '#ff9b3d', '#ffd62e', '#5fd84f', '#4a8dff', '#a531ee'];
    for (let i = 0; i < 6; i++) {
      x.fillStyle = c[i];
      x.beginPath();
      x.moveTo(75, 75);
      x.arc(75, 75, 60, i * 1.047, i * 1.047 + 1.08);
      x.fill();
    }
    bola(x, 75, 75, 36, '#fff', '#fff6c8', '#ffd84d');
    x.drawImage(S.estrella, 45, 43, 60, 60);
    x.strokeStyle = '#fff';
    x.lineWidth = 7;
    x.beginPath();
    x.arc(75, 75, 60, 0, 7);
    x.stroke();
  });
  /* ============ TABLERO: reglas puras, las mismas para el niño y para el programa que prueba los niveles ============ */
  const al = (T) => {
    T.r = (T.r + 0x6d2b79f5) | 0;
    let t = Math.imul(T.r ^ (T.r >>> 15), 1 | T.r);
    t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
    return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
  };
  const VEC = [
    [1, 0],
    [-1, 0],
    [0, 1],
    [0, -1],
  ];
  let ID = 1;
  const fru = (T, y = -9) => ({ k: (al(T) * T.K) | 0, e: 0, id: ID++, y, v: 0 });
  const val = (T, x, y) => x >= 0 && x < T.C && y >= T.a[x] && y <= T.b[x],
    en = (T, x, y) => (val(T, x, y) ? T.c[y * T.L + x] : null);
  /* siluetas de tablero: cada columna empieza y termina donde le toca */
  const FORM = [
    (x, C) => [0, 0],
    (x, C) => [
      Math.abs(x - (C - 1) / 2) > (C - 3) / 2 ? 1 : 0,
      Math.abs(x - (C - 1) / 2) > (C - 3) / 2 ? 1 : 0,
    ],
    (x, C) => [x === C >> 1 && C % 2 ? 1 : 0, 0],
    (x, C) => [0, Math.abs(x - (C - 1) / 2) > (C - 3) / 2 ? 2 : 0],
    (x, C) => [x % 2, 0],
    (x, C) => [
      Math.max(0, Math.round(Math.abs(x - (C - 1) / 2) - 1)),
      Math.max(0, Math.round(Math.abs(x - (C - 1) / 2) - 1)),
    ],
  ];
  function creaT(n, int = 0) {
    const m = n > 200 ? 101 + ((n - 101) % 100) : n,
      R = azar(m * 3571 + 17),
      d = dif(m),
      sa = sabor(m),
      L = AJ.lado(m),
      C = L,
      F = L + (L < 7 ? 0 : 1),
      ti = sa.t || ['junta'],
      T = {
        C,
        F,
        L: C,
        n,
        K: AJ.frutas(m),
        a: [],
        b: [],
        c: [],
        h: [],
        r: (m * 9176 + int * 7717) | 0,
        me: {},
        mv: AJ.ayuda(m) + Math.min(9, int * 3),
      };
    const fo = m < 6 ? FORM[0] : FORM[(m * 5 + ((m / 7) | 0)) % FORM.length];
    for (let x = 0; x < C; x++) {
      const q = fo(x, C);
      T.a[x] = q[0];
      T.b[x] = F - 1 - q[1];
    }
    for (let y = 0; y < F; y++)
      for (let x = 0; x < C; x++) {
        if (!val(T, x, y)) {
          T.c.push(null);
          T.h.push(0);
          continue;
        }
        let f,
          g = 0;
        do f = fru(T, y);
        while (
          g++ < 30 &&
          ((en(T, x - 1, y)?.k === f.k && en(T, x - 2, y)?.k === f.k) ||
            (en(T, x, y - 1)?.k === f.k && en(T, x, y - 2)?.k === f.k))
        );
        T.c.push(f);
        T.h.push(0);
      }
    const to = () => {
      let x,
        y,
        g = 0;
      do {
        x = (R() * C) | 0;
        y = (R() * F) | 0;
      } while (!val(T, x, y) && g++ < 99);
      return [x, y];
    };
    if (ti.includes('junta')) {
      const k = sa.k || (m > 1 ? 2 : 1),
        l = [...Array(T.K).keys()].sort(() => R() - 0.5).slice(0, k);
      for (const f of l)
        T.me['f' + f] = Math.round(
          (7 + Math.min(10, d * 0.32)) * (k > 2 ? 0.8 : k < 2 ? 1 : 0.9) * (ti.length > 1 ? 0.75 : 1),
        );
    }
    if (ti.includes('hielo')) {
      const q = Math.min(18, 5 + d * 0.45) | 0,
        gr = sa.g || (d > 70 ? 2 : 1);
      let c = 0,
        g = 0;
      while (c < q && g++ < 600) {
        const [x, y] = to(),
          i = y * C + x;
        if (!T.h[i]) {
          T.h[i] = gr > 1 && R() < 0.6 ? 2 : 1;
          c++;
          const s = C - 1 - x;
          if (val(T, s, y) && !T.h[y * C + s] && c < q) {
            T.h[y * C + s] = T.h[i];
            c++;
          }
        }
      }
      T.me.hielo = T.h.reduce((a, b) => a + b, 0);
    }
    if (ti.includes('caja')) {
      const q = Math.min(10, 4 + d * 0.25) | 0;
      let c = 0,
        g = 0;
      while (c < q && g++ < 600) {
        const [x, y] = to(),
          i = y * C + x;
        if (y >= T.F / 2 - 1 && !T.c[i].b) {
          T.c[i] = { b: 1, id: ID++, y, v: 0, k: -2, e: 0 };
          c++;
        }
      }
      T.me.caja = c;
    }
    if (ti.includes('pin')) {
      const q = m < 6 ? 1 : d < 45 || ti.length > 1 ? 2 : 3,
        l = [...Array(C).keys()]
          .filter((x) => T.b[x] - T.a[x] > 2)
          .sort(() => R() - 0.5)
          .slice(0, q);
      for (const x of l) T.c[T.a[x] * C + x] = { p: 1, id: ID++, y: T.a[x], v: 0, k: -3, e: 0 };
      T.me.pin = l.length;
    }
    T.meta = { ...T.me };
    let z = 0;
    while (!jugadas(T).length && z++ < 20) mezcla(T);
    return T;
  }
  const CRUZ = 1, IRIS = 2, FLOR = 3;
  const es3 = (c) => c && c.k >= 0;
  function premio(g) {
    if (g.mx >= 5) return IRIS;
    if (g.s.size > g.mx) return FLOR; // dos líneas que se cruzan en L o T
    return g.mx === 4 ? CRUZ : 0;
  }
  function grupos(T) {
    const m = new Map(),
      g = [],
      { C, F } = T;
    const pon = (l, k) => {
      let u = null;
      for (const i of l) {
        const o = m.get(i);
        if (o && o !== u) {
          if (!u) u = o;
          else {
            for (const j of o.s) {
              u.s.add(j);
              m.set(j, u);
            }
            u.mx = Math.max(u.mx, o.mx);
            o.x = 1;
          }
        }
      }
      if (!u) {
        u = { s: new Set(), mx: 0, k };
        g.push(u);
      }
      for (const i of l) {
        u.s.add(i);
        m.set(i, u);
      }
      u.mx = Math.max(u.mx, l.length);
    };
    for (const [A, B_, ix] of [
      [F, C, (a, b) => a * C + b],
      [C, F, (a, b) => b * C + a],
    ])
      for (let a = 0; a < A; a++) {
        let r = [],
          k = -9;
        for (let b = 0; b <= B_; b++) {
          const i = b < B_ ? ix(a, b) : -1,
            c = i >= 0 ? T.c[i] : null,
            q = es3(c) ? c.k : -9;
          if (q !== k || q < 0) {
            if (r.length > 2) pon(r, k);
            r = [];
            k = q;
          }
          if (q >= 0) r.push(i);
        }
      }
    return g.filter((q) => !q.x);
  }
  /* qué revienta. Devuelve casillas, premios nuevos y lo que se juntó */
  function revienta(T, gs, foco, extra) {
    const q = new Set(),
      n = [],
      { C, F } = T,
      cola = [];
    const efectos = [], tiempos = new Map();
    const mete = (i, retraso = 0) => {
      const x = i % C,
        y = (i / C) | 0,
        c = T.c[i];
      if (!val(T, x, y) || !c || c.p) return;
      if (q.has(i)) {
        tiempos.set(i, Math.min(tiempos.get(i), retraso));
        return;
      }
      q.add(i);
      tiempos.set(i, retraso);
      if (c.e) cola.push(i);
    };
    for (const g of gs) {
      for (const i of g.s) mete(i);
      const t = premio(g);
      if (t) {
        const l = [...g.s],
          i = foco?.find((i) => g.s.has(i)) ?? l[l.length >> 1];
        n.push([i, t, g.k]);
      }
    }
    const doble = extra?.length === 2 && extra.some(i => T.c[i].e === CRUZ)
      && extra.some(i => T.c[i].e === FLOR);
    if (doble) {
      // La flor marca el centro. La cruz se ensancha a tres filas y tres columnas.
      const centro = extra.find(i => T.c[i].e === FLOR);
      const x = centro % C, y = Math.floor(centro / C);
      T.c.forEach((c, i) => {
        if (c && (Math.abs(i % C - x) <= 1 || Math.abs(Math.floor(i / C) - y) <= 1)) mete(i);
      });
    } else {
      for (const i of extra || []) mete(i);
    }
    while (cola.length) {
      const i = cola.shift(), x = i % C, y = Math.floor(i / C), c = T.c[i];
      const inicio = tiempos.get(i);
      efectos.push({ x, y, tipo: c.e, inicio });
      if (c.e === CRUZ) {
        for (let a = 0; a < C; a++) mete(y * C + a, inicio + Math.abs(a - x) * 0.035);
        for (let a = 0; a < F; a++) mete(a * C + x, inicio + Math.abs(a - y) * 0.035);
      } else if (c.e === FLOR) {
        for (let dy = -1; dy <= 1; dy++)
          for (let dx = -1; dx <= 1; dx++)
            if (val(T, x + dx, y + dy)) mete((y + dy) * C + x + dx, inicio + 0.09);
      } else {
        const k = c.con ?? masHay(T);
        T.c.forEach((o, j) => {
          if (o && o.k === k) mete(j, inicio + 0.05 + Math.hypot(j % C - x, Math.floor(j / C) - y) * 0.025);
        });
      }
    }
    const ca = new Set();
    for (const i of [...q])
      if (!T.c[i].b)
        for (const [a, b] of VEC) {
          const x = (i % C) + a,
            y = ((i / C) | 0) + b,
            j = y * C + x;
          if (val(T, x, y) && T.c[j]?.b) ca.add(j);
        }
    for (const i of ca) q.add(i);
    const r = { q: [...q], n, m: 0, efectos, tiempos, doble };
    for (const i of q) {
      const c = T.c[i];
      if (c.b) {
        if (T.me.caja) T.me.caja--, r.m++;
      } else if (T.me['f' + c.k] > 0) {
        T.me['f' + c.k]--;
        r.m++;
      }
      if (T.h[i]) {
        T.h[i]--;
        if (T.me.hielo) T.me.hielo--, r.m++;
      }
    }
    return r;
  }
  const masHay = (T) => {
    const v = {};
    let m = 0,
      k = 0;
    for (const c of T.c)
      if (es3(c)) {
        v[c.k] = (v[c.k] || 0) + 1 + (T.me['f' + c.k] ? 0.5 : 0);
        if (v[c.k] > m) {
          m = v[c.k];
          k = c.k;
        }
      }
    return k;
  };
  function quita(T, r) {
    for (const i of r.q) T.c[i] = null;
    for (const [i, t, k] of r.n)
      T.c[i] = { k: t === IRIS ? -1 : k, e: t, id: ID++, y: (i / T.C) | 0, v: 0, na: 0.3 };
  }
  /* caen las de arriba; el pingüino que llega abajo sale */
  function cae(T) {
    const sa = [];
    for (let x = 0; x < T.C; x++) {
      let y = T.b[x],
        nu = 0;
      for (let j = T.b[x]; j >= T.a[x]; j--) {
        const c = T.c[j * T.L + x];
        if (c) {
          T.c[j * T.L + x] = null;
          T.c[y * T.L + x] = c;
          y--;
        }
      }
      for (; y >= T.a[x]; y--) {
        nu++;
        T.c[y * T.L + x] = fru(T, T.a[x] - nu);
      }
      const c = T.c[T.b[x] * T.L + x];
      if (c.p) {
        sa.push([x, T.b[x]]);
        T.me.pin--;
        T.c[T.b[x] * T.L + x] = null;
      }
    }
    if (sa.length) {
      const m = cae(T);
      sa.push(...m);
    }
    return sa;
  }
  const cambia = (T, i, j) => {
    const a = T.c[i];
    T.c[i] = T.c[j];
    T.c[j] = a;
  };
  const sirve = (T, i, j) => {
    const a = T.c[i],
      b = T.c[j];
    if (!a || !b || a.b || b.b) return false;
    if ((a.e === IRIS && b.k !== -3) || (b.e === IRIS && a.k !== -3) || (a.e && b.e)) return true;
    cambia(T, i, j);
    const g = grupos(T).length;
    cambia(T, i, j);
    return g > 0;
  };
  function jugadas(T) {
    const r = [];
    for (let y = 0; y < T.F; y++)
      for (let x = 0; x < T.C; x++)
        for (const [a, b] of [
          [1, 0],
          [0, 1],
        ])
          if (val(T, x, y) && val(T, x + a, y + b)) {
            const i = y * T.C + x,
              j = (y + b) * T.C + x + a;
            if (sirve(T, i, j)) r.push([i, j]);
          }
    return r;
  }
  function mezcla(T) {
    const l = [];
    T.c.forEach((c, i) => {
      if (es3(c) && !c.e) l.push(i);
    });
    for (let i = l.length - 1; i > 0; i--) {
      const j = (al(T) * (i + 1)) | 0;
      cambia(T, l[i], l[j]);
    }
    let g,
      z = 0;
    while ((g = grupos(T)).length && z++ < 60)
      for (const q of g) {
        const i = [...q.s][1],
          j = l[(al(T) * l.length) | 0];
        cambia(T, i, j);
      }
  }
  /* el cambio de dos casillas: con premio, el premio explota */
  function enciende(T, i, j) {
    const a = T.c[i],
      b = T.c[j];
    if (a.e === IRIS || b.e === IRIS) {
      const s = a.e === IRIS ? a : b,
        o = s === a ? b : a;
      s.con = o.k >= 0 ? o.k : masHay(T);
      return o.e === IRIS ? T.c.map((c, k) => (c ? k : -1)).filter((k) => k >= 0) : [s === a ? i : j];
    }
    if (a.e && b.e) return [i, j];
    return null;
  }
  const listo = (T) => Object.values(T.me).every((v) => v <= 0);
  /* una jugada completa, sin dibujos: para probar niveles */
  function juegaT(T, i, j) {
    cambia(T, i, j);
    let ex = enciende(T, i, j),
      g = grupos(T),
      s = 0,
      f = [j, i],
      z = 0;
    while ((g.length || ex) && z++ < 40) {
      const r = revienta(T, g, f, ex);
      s += r.q.length + r.m * 8 + r.n.reduce((a, b) => a + b[1] * 5, 0);
      quita(T, r);
      s += cae(T).length * 60;
      ex = null;
      f = null;
      g = grupos(T);
    }
    let y = 0;
    T.c.forEach((c, k) => {
      if (c?.p) y += (k / T.C) | 0;
    });
    return s + y * 9;
  }
  // La pista prioriza lo que el niño puede construir con este movimiento.
  function pista(T) {
    let mejor = null, prioridad = -1, puntos = -1;
    for (const [i, j] of jugadas(T)) {
      const a = T.c[i], b = T.c[j];
      let nivel = 0;
      if (a.e && b.e) nivel = 3;
      else if (a.e === IRIS || b.e === IRIS) nivel = 2;
      else {
        cambia(T, i, j);
        const gs = grupos(T);
        if (gs.some(g => premio(g))) nivel = 2;
        else if (gs.some(g => [...g.s].some(k => T.c[k].e))) nivel = 1;
        cambia(T, i, j);
      }
      if (nivel < prioridad) continue;
      const valor = juegaT(copia(T), i, j);
      if (nivel > prioridad || valor > puntos) {
        mejor = [i, j];
        prioridad = nivel;
        puntos = valor;
      }
    }
    return mejor;
  }
  const copia = (T) => ({ ...T, c: T.c.map((c) => c && { ...c }), h: [...T.h], me: { ...T.me } });
  /* ============ JUEGO ============ */
  const J = {
    modo: 'menu',
    t: 0,
    f: 'quieto',
    ft: 0,
    mov: 0,
    cad: 0,
    pide: 0,
    ca: 0,
    muere: 0,
    pasa: 0,
    sac: 0,
    ocio: 0,
    cur: 0,
    sel: -1,
    int: 0,
    pi: null,
    ver: false,
    fe: 0,
  };
  let T_ = null,
    par = [],
    pops = [],
    cam = {},
    cielo = null,
    vue = [];
  function empieza() {
    T_ = creaT(nivel, J.int);
    Object.assign(J, {
      f: 'cae',
      ft: 0,
      mov: T_.mv,
      cad: 0,
      pide: 0,
      ocio: 0,
      sel: -1,
      pi: null,
      ju: null,
      cur: (T_.F >> 1) * T_.C + (T_.C >> 1),
    });
    for (let y = 0; y < T_.F; y++)
      for (let x = 0; x < T_.C; x++) {
        const c = en(T_, x, y);
        if (c) {
          c.y = y - T_.F - 1 - x * 0.25;
          c.v = 0;
        }
      }
    pops = [];
    vue = [];
    J.aviso = null;
    cielo = null;
    talla();
  }
  function arranca(n) {
    session.reset();
    nivel = n;
    J.int = 0;
    Object.assign(J, { modo: 'juega', muere: 0, pasa: 0, sac: 0, ca: 0, fe: 0 });
    empieza();
    par = [];
    clear();
    J.aviso = { texto: nomS(n) || (n < 3 ? T.como : T.niv + ' ' + n), t: 2.1 };
    cierra();
  }
  function cierra() {
    session.oye = false;
    document.body.classList.remove('menu');
    for (const i of ['menu', 'fin', 'pide', 'ropa']) $(i).classList.remove('on');
    hA = '';
    pintaHud();
    talla();
    cv.focus({ preventScroll: true });
  }
  const chispa = (x, y, c, n = 8) => {
    for (let i = 0; i < n; i++) {
      const a = Math.random() * 6.283,
        v = 2 + Math.random() * 5;
      par.push({ x, y, vx: Math.cos(a) * v, vy: Math.sin(a) * v - 2, t: 0.55, c });
    }
  };
  const COLF = ['#e5383b', '#ffd93b', '#ef3c4c', '#ff9626', '#9350d8', '#b9d93c', '#2e9e4f', '#f3b52c'];
  function intenta(i, j) {
    if (J.modo !== 'juega' || J.f !== 'quieto') return;
    const x = j % T_.C,
      y = (j / T_.C) | 0;
    if (j < 0 || !val(T_, x, y) || !T_.c[i] || !T_.c[j] || T_.c[i].b || T_.c[j].b) {
      nota(170, 0.1, 0.12, 'triangle');
      return;
    }
    J.ju = [i, j];
    J.ok = sirve(T_, i, j);
    J.f = 'cambia';
    J.ft = 0.17;
    J.sel = -1;
    J.pi = null;
    J.aviso = null;
    clear();
    J.ocio = 0;
    nota(392, 0.09, 0.12, 'triangle');
  }
  const POP = 0.32, ONDA = 0.52;
  function rompe(g, f, ex) {
    const r = revienta(T_, g, f, ex), C = T_.C;
    J.cad++;
    J.f = 'pop';
    J.ft = POP;
    const centro = r.doble && r.efectos.find(p => p.tipo === FLOR);
    for (const efecto of r.efectos) {
      const inicio = calma ? 0 : Math.min(0.3, efecto.inicio);
      const doble = r.doble && (efecto.tipo === CRUZ || efecto.tipo === FLOR);
      const origen = doble ? centro : efecto;
      vue.push({ ...efecto, x: origen.x, y: origen.y, t: ONDA + inicio, doble });
      J.ft = Math.max(J.ft, ONDA + inicio);
    }
    for (const i of r.q) {
      const c = T_.c[i], x = i % C, y = Math.floor(i / C);
      const distancia = centro ? Math.hypot(x - centro.x, y - centro.y) * 0.055 : r.tiempos.get(i) || 0;
      const delay = calma ? 0 : Math.min(0.3, distancia);
      pops.push({ c, x, y, t: POP + delay, activo: false });
      J.ft = Math.max(J.ft, POP + delay);
    }
    const extra = (J.cad > 1 ? 1 : 0) + (r.doble ? 2 : 0);
    gana1(Math.max(1, Math.round(r.q.length / 3)) + extra);
    const b = ESC[Math.min(ESC.length - 1, J.cad - 1)];
    nota(b, 0.22, 0.2, 'triangle');
    nota(b * 1.5, 0.2, 0.1, 'sine', 0.06);
    if (r.n.length) nota(b * 2, 0.3, 0.16, 'sine', 0.1);
    if (r.efectos.length) {
      J.sac = 0.12;
      son.golpe();
      if (r.doble) nota(b * 2, 0.27, 0.14, 'sine', 0.18);
    }
    const texto = r.doble ? T.doble : r.n.length > 1 ? T.poderes
      : r.n.some(([, tipo]) => tipo === FLOR) ? T.flor
      : J.cad > 1 ? T.cadena + ' ×' + J.cad + (LANG === 'es' ? '!' : '') : '';
    if (texto) J.aviso = { texto, t: r.doble ? 1.15 : 0.85 };
    quita(T_, r);
  }
  function cayo() {
    const s = cae(T_);
    for (const [x, y] of s) {
      J.fe = 2;
      chispa(x + 0.5, y + 0.5, '#fff', 22);
      son.muelle();
      gana1(5);
      dice({ s: T.hola, t: 1.3, g: 0.6, c: '#7ee0ff', im: 'o10' });
    }
    J.f = 'cae';
  }
  function calma_() {
    J.cad = 0;
    if (listo(T_)) {
      J.modo = 'pasa';
      J.pasa = 2.7;
      const x = J.mov;
      if (x > 0) gana1(x);
      subeNivel();
      return;
    }
    if (J.mov <= 0) {
      J.modo = 'muere';
      J.muere = 2.2;
      son.pierde();
      dice({ s: T.casi, b: T.masj, t: 2, g: 0.85, c: '#bfe0ff' });
      return;
    }
    if (!jugadas(T_).length) {
      mezcla(T_);
      dice({ s: T.mezcla, t: 1, g: 0.6 });
      T_.c.forEach((c, i) => {
        if (c && !c.b && !c.p) c.y = ((i / T_.C) | 0) - 1.5;
      });
      J.f = 'cae';
      return;
    }
    J.f = 'quieto';
    if (++J.ca >= AJ.vozCada && !J.pide && !J.voz) {
      J.ca = 0;
      J.pide = session.mic ? 2.6 : 1.2;
      session.oye = !!session.mic;
      $('pide').classList.add('on');
    }
  }
  /* la voz regala una estrella arcoíris; en silencio, un cohete. Nunca detiene el juego */
  function regalo(v) {
    const l = [];
    T_.c.forEach((c, i) => {
      if (es3(c) && !c.e) l.push(i);
    });
    if (!l.length) return;
    const i = l[(Math.random() * l.length) | 0],
      c = T_.c[i];
    if (v) {
      c.k = -1;
      c.e = IRIS;
    } else c.e = CRUZ;
    J.pi = null;
    c.na = 0.4;
    son.burbuja();
    chispa((i % T_.C) + 0.5, ((i / T_.C) | 0) + 0.5, '#fff', 16);
  }
  function actualiza(dt) {
    J.t += dt;
    musica();
    letreros(dt);
    J.sac = Math.max(0, J.sac - dt);
    J.fe = Math.max(0, J.fe - dt);
    for (const p of par) {
      p.t -= dt;
      p.x += p.vx * dt;
      p.y += p.vy * dt;
      p.vy += 14 * dt;
    }
    par = par.filter((p) => p.t > 0);
    if (J.aviso && (J.aviso.t -= dt) <= 0) J.aviso = null;
    for (const p of pops) {
      if (!p.activo && p.t - dt <= POP && !calma) {
        p.activo = true;
        const c = p.c;
        chispa(p.x + 0.5, p.y + 0.5, c.b ? '#c98744' : c.k < 0 ? '#fff' : COLF[c.k], c.e ? 12 : 5);
      }
      p.t -= dt;
    }
    pops = pops.filter((p) => p.t > 0);
    for (const p of vue) p.t -= dt;
    vue = vue.filter((p) => p.t > 0);
    let mu = false;
    for (let i = 0; i < T_.c.length; i++) {
      const c = T_.c[i];
      if (!c) continue;
      const y = (i / T_.C) | 0;
      if (c.na && J.f !== 'pop') c.na = Math.max(0, c.na - dt);
      if (J.f !== 'pop' && c.y < y) {
        c.v += 46 * dt;
        c.y += c.v * dt;
        if (c.y >= y) {
          c.y = y;
          c.v = 0;
          c.sq = 0.14;
        } else mu = true;
      } else if (c.y > y && J.f !== 'pop') c.y = y;
      if (c.sq) c.sq = Math.max(0, c.sq - dt);
    }
    if (J.pide > 0) {
      J.pide -= dt;
      const v = escucha();
      if ((v || J.pide <= 0) && J.f === 'quieto') {
        J.pide = 0;
        session.oye = false;
        $('pide').classList.remove('on');
        regalo(v);
      } else if (J.pide <= 0) J.pide = 0.05;
    } else escucha();
    if (J.modo === 'muere') {
      if ((J.muere -= dt) <= 0) {
        J.int++;
        empieza();
        J.modo = 'juega';
        dice({ s: T.otra, t: 1, g: 0.6 });
      }
      pintaHud();
      return;
    }
    if (J.modo === 'pasa') {
      if ((J.pasa -= dt) <= 0) {
        nivel++;
        J.int = 0;
        empieza();
        J.modo = 'juega';
        J.aviso = { texto: nomS(nivel) || T.niv + ' ' + nivel, t: 1.8 };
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
    if (J.f === 'cambia') {
      if ((J.ft -= dt) <= 0) {
        const [i, j] = J.ju;
        if (J.ok) {
          cambia(T_, i, j);
          T_.c[i].y = (i / T_.C) | 0;
          T_.c[j].y = (j / T_.C) | 0;
          J.mov--;
          const ex = enciende(T_, i, j);
          rompe(grupos(T_), [j, i], ex);
        } else {
          J.f = 'vuelve';
          J.ft = 0.17;
          nota(196, 0.14, 0.12, 'triangle');
        }
      }
    } else if (J.f === 'vuelve') {
      if ((J.ft -= dt) <= 0) J.f = 'quieto';
    } else if (J.f === 'pop') {
      if ((J.ft -= dt) <= 0) cayo();
    } else if (J.f === 'cae') {
      if (!mu) {
        son.cae();
        const g = grupos(T_);
        if (g.length) rompe(g);
        else calma_();
      }
    } else {
      J.ocio += dt;
      if (J.ocio > AJ.pista(nivel) && !J.pi && J.sel < 0) {
        J.pi = pista(T_);
      }
    }
    pintaHud();
  }
  /* ============ PINTAR ============ */
  function talla() {
    D = Math.min(devicePixelRatio || 1, 2);
    W = cv.width = (innerWidth * D) | 0;
    H = cv.height = (innerHeight * D) | 0;
    if (!T_) return;
    const pe = W <= H;
    const hud = document.querySelector('.hud').getBoundingClientRect();
    const top = Math.max(60, hud.bottom + 10) * D;
    const meta = Math.min(78 * D, (H - top) * 0.19);
    const ar = pe ? top + meta + 12 * D : top;
    const ab = pe ? 44 * D : 12 * D;
    const la = pe ? 10 * D : Math.min(200 * D, W * 0.21);
    const u = Math.min((W - la * 2) / (T_.C + 0.4), (H - ar - ab) / (T_.F + 0.4), 118 * D);
    cam = { u, pe, top, meta, x: (W - u * T_.C) / 2, y: ar + (H - ar - ab - u * T_.F) / 2 };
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
  function dibF(c, x, y, e) {
    const im = c.b ? 'caja' : c.p ? null : c.e === IRIS ? 'iris' : 'f' + c.k;
    if (c.p) {
      const q = e * 1.42;
      g.drawImage(S.o10, x - q / 2, y - q * 0.57 + Math.sin(J.t * 4) * e * 0.02, q, q);
      return;
    }
    if (c.e === FLOR) {
      g.save();
      g.translate(x, y);
      if (!calma) g.rotate(J.t * 0.5);
      g.fillStyle = '#ffb739';
      g.strokeStyle = '#fff';
      g.lineWidth = e * 0.04;
      for (let f = 0; f < 6; f++) {
        g.rotate(Math.PI / 3);
        g.beginPath();
        g.ellipse(0, -e * 0.30, e * 0.14, e * 0.21, 0, 0, Math.PI * 2);
        g.fill();
        g.stroke();
      }
      g.restore();
      g.drawImage(S[im], x - e * 0.34, y - e * 0.34, e * 0.68, e * 0.68);
      return;
    }
    if (c.e === IRIS) {
      g.save();
      g.translate(x, y);
      if (!calma) g.rotate(J.t * 1.2);
      g.drawImage(S.iris, -e / 2, -e / 2, e, e);
      g.restore();
      return;
    }
    if (c.e === CRUZ) {
      g.beginPath();
      g.arc(x, y, e * 0.46, 0, Math.PI * 2);
      g.fillStyle = '#21b7ba';
      g.fill();
    }
    g.drawImage(S[im], x - e / 2, y - e / 2, e, e);
    if (c.e === CRUZ) {
      const k = 0.5 + 0.5 * Math.sin(J.t * 7);
      g.strokeStyle = '#fff';
      g.lineWidth = e * 0.07;
      g.lineCap = 'round';
      g.globalAlpha = 0.65 + 0.35 * k;
      const r = e * 0.46;
      g.beginPath();
      for (const [a, b] of VEC) {
        g.moveTo(x + a * r * 0.72, y + b * r * 0.72);
        g.lineTo(x + a * r * 1.08, y + b * r * 1.08);
      }
      g.stroke();
      g.beginPath();
      g.arc(x, y, e * 0.44, 0, 7);
      g.stroke();
      g.globalAlpha = 1;
    }
  }
  function pinta() {
    if (!cielo || cielo.width !== W || cielo.height !== H) fondoC();
    const { u, x: X0, y: Y0 } = cam,
      T0 = T_,
      sa = calma ? 0 : J.sac * u * 0.4;
    g.setTransform(1, 0, 0, 1, 0, 0);
    g.drawImage(cielo, 0, 0);
    g.translate((Math.random() - 0.5) * sa, (Math.random() - 0.5) * sa);
    const X = (x) => X0 + x * u,
      Y = (y) => Y0 + y * u;
    /* tablero */
    g.fillStyle = '#143a5230';
    for (let x = 0; x < T0.C; x++) {
      rr(g,
        X(x) - u * 0.13,
        Y(T0.a[x]) - u * 0.07,
        u * 1.26,
        (T0.b[x] - T0.a[x] + 1) * u + u * 0.26,
        u * 0.3,
      );
      g.fill();
    }
    g.fillStyle = '#fff';
    for (let x = 0; x < T0.C; x++) {
      rr(g,
        X(x) - u * 0.13,
        Y(T0.a[x]) - u * 0.13,
        u * 1.26,
        (T0.b[x] - T0.a[x] + 1) * u + u * 0.26,
        u * 0.3,
      );
      g.fill();
    }
    for (let y = 0; y < T0.F; y++)
      for (let x = 0; x < T0.C; x++)
        if (val(T0, x, y)) {
          g.fillStyle = (x + y) % 2 ? '#d8ecf7' : '#e8f5fb';
          rr(g, X(x) + u * 0.03, Y(y) + u * 0.03, u * 0.94, u * 0.94, u * 0.2);
          g.fill();
          const h = T0.h[y * T0.C + x];
          if (h) g.drawImage(S['hielo' + h], X(x) + u * 0.02, Y(y) + u * 0.02, u * 0.96, u * 0.96);
        }
    for (let x = 0; x < T0.C; x++)
      if (T0.meta.pin) {
        const y = Y(T0.b[x] + 1) + u * 0.02;
        g.fillStyle = '#3fc1f0';
        g.beginPath();
        g.moveTo(X(x) + u * 0.34, y);
        g.lineTo(X(x) + u * 0.66, y);
        g.lineTo(X(x) + u * 0.5, y + u * (0.13 + 0.03 * Math.sin(J.t * 5)));
        g.fill();
      }
    g.save();
    g.beginPath();
    for (let x = 0; x < T0.C; x++)
      g.rect(X(x) - 1, Y(T0.a[x]) - u * 0.05, u + 2, (T0.b[x] - T0.a[x] + 1) * u + u * 0.6);
    g.clip();
    const k = J.f === 'cambia' ? 1 - J.ft / 0.17 : J.f === 'vuelve' ? J.ft / 0.17 : 0;
    for (let i = 0; i < T0.c.length; i++) {
      const c = T0.c[i];
      if (!c || (J.f === 'pop' && c.na)) continue;
      let x = i % T0.C,
        y = c.y,
        e = c.k >= 0 ? 1.08 : 0.9;
      if (k && J.ju) {
        const [a, b] = J.ju,
          q = i === a ? b : i === b ? a : -1;
        if (q >= 0) {
          x += ((q % T0.C) - x) * k;
          y += (((q / T0.C) | 0) - ((i / T0.C) | 0)) * k;
        }
      }
      if (c.na) e *= 1 + 0.5 * Math.sin((c.na / 0.4) * Math.PI);
      if (J.pi && J.pi.includes(i) && !calma) e *= 1 + 0.1 * Math.sin(J.t * 9);
      if (J.sel === i) e *= 1.12;
      const s = c.sq ? Math.sin((c.sq / 0.14) * Math.PI) * 0.12 : 0;
      g.save();
      g.translate(X(x + 0.5), Y(y + 0.5 + s * 0.4));
      g.scale(1 + s, 1 - s);
      dibF(c, 0, 0, u * e);
      g.restore();
    }
    g.restore();
    for (const p of pops) {
      const q = Math.min(1, p.t / POP);
      g.save();
      g.globalAlpha = q;
      g.translate(X(p.x + 0.5), Y(p.y + 0.5));
      dibF(p.c, 0, 0, u * (calma ? 1 : 1.3 - 0.35 * q));
      g.restore();
    }
    for (const p of vue) {
      if (p.t > ONDA) continue;
      const x = X(p.x + 0.5), y = Y(p.y + 0.5);
      const t = 1 - p.t / ONDA;
      g.save();
      g.globalAlpha = Math.min(1, (1 - t) * 2);
      if (p.tipo === CRUZ) {
        const alcance = u * 8 * (calma ? 1 : Math.min(1, t * 1.85));
        g.lineCap = 'round';
        for (const [color, grosor] of [['#4ae1ff', 0.46], ['#fffad8', 0.19]]) {
          g.strokeStyle = color;
          g.lineWidth = u * grosor * (1 - t * 0.8);
          g.beginPath();
          const radio = p.doble ? 1 : 0;
          for (let i = -radio; i <= radio; i++) {
            const a = x + i * u, b = y + i * u;
            if (b > Y(0) && b < Y(T0.F)) {
              g.moveTo(Math.max(X(0), x - alcance), b);
              g.lineTo(Math.min(X(T0.C), x + alcance), b);
            }
            if (a > X(0) && a < X(T0.C)) {
              g.moveTo(a, Math.max(Y(0), y - alcance));
              g.lineTo(a, Math.min(Y(T0.F), y + alcance));
            }
          }
          g.stroke();
        }
      } else {
        const radio = p.tipo === IRIS ? 3.3 : p.doble ? 2 : 1.1;
        g.strokeStyle = p.tipo === IRIS ? '#c97cf5' : '#ffcb47';
        g.lineWidth = u * 0.22 * (1 - t);
        for (let j = 0; j < 2; j++) {
          g.beginPath();
          g.arc(x, y, u * (0.32 + radio * (calma ? 1 : t) + j * 0.34), 0, Math.PI * 2);
          g.stroke();
        }
      }
      g.restore();
    }
    const marca = (i, c) => {
      g.strokeStyle = c;
      g.lineWidth = u * 0.08;
      rr(g, X(i % T0.C) + u * 0.04, Y((i / T0.C) | 0) + u * 0.04, u * 0.92, u * 0.92, u * 0.22);
      g.stroke();
    };
    if (J.modo === 'juega' && J.f === 'quieto') {
      if (J.sel >= 0) marca(J.sel, '#ff8f3f');
      else if (J.ver) marca(J.cur, '#1b8fb3');
    }
    if (J.pi && J.f === 'quieto') {
      const [a, b] = J.pi,
        q = (Math.sin(J.t * 3) + 1) / 2,
        hx_ = X((a % T0.C) + 0.5) + (X((b % T0.C) + 0.5) - X((a % T0.C) + 0.5)) * q,
        hy = Y(((a / T0.C) | 0) + 0.62) + (((b / T0.C) | 0) - ((a / T0.C) | 0)) * u * q,
        r = u * 0.17;
      g.fillStyle = '#fff';
      g.strokeStyle = '#1B3A4B';
      g.lineWidth = u * 0.05;
      g.beginPath();
      g.arc(hx_, hy, r, Math.PI, 0);
      g.lineTo(hx_ + r, hy + u * 0.4);
      g.arc(hx_, hy + u * 0.4, r, 0, Math.PI);
      g.closePath();
      g.fill();
      g.stroke();
    }
    for (const p of par) {
      g.globalAlpha = Math.min(1, p.t * 3);
      g.fillStyle = p.c;
      g.beginPath();
      g.arc(X(p.x), Y(p.y), u * 0.07, 0, 7);
      g.fill();
    }
    g.globalAlpha = 1;
    metas();
    pintaLetreros(cam.y + cam.u * T0.F * 0.45);
    const hayPareja = J.f === 'quieto' && J.pi && J.pi.every(i => T0.c[i].e);
    const texto = hayPareja ? T.junta : J.aviso?.texto;
    if (texto && J.modo === 'juega' && !J.pide) {
      const ancho = cam.pe ? W - 28 * D : cam.x - 20 * D;
      const x = cam.pe ? W / 2 : W - cam.x / 2;
      const h = Math.min(40 * D, ancho * 0.32);
      const y = cam.pe ? Math.min(H - h / 2 - 6 * D, Y(T0.F) + h / 2 + 14 * D) : H - h / 2 - 9 * D;
      g.fillStyle = hayPareja || J.cad === 0 ? '#fff' : '#ffdf59';
      rr(g, x - ancho / 2, y - h / 2, ancho, h, h / 2);
      g.fill();
      g.textAlign = 'center';
      g.textBaseline = 'middle';
      g.font = '700 ' + Math.min(21 * D, h * 0.58) + 'px Fredoka';
      g.fillStyle = '#1B3A4B';
      g.fillText(texto, x, y, ancho - 14 * D);
      g.textBaseline = 'alphabetic';
    }
  }
  /* lo que falta: dibujos grandes con su número, y las jugadas que quedan */
  function metas() {
    g.setTransform(1, 0, 0, 1, 0, 0);
    const l = Object.keys(T_.meta),
      pe = cam.pe,
      paso = Math.min(72 * D, (W - 38 * D) / (l.length + 1.3)),
      alto = Math.min(100 * D, (H - cam.top - 22 * D) / l.length),
      e = pe ? Math.min(52 * D, cam.meta * 0.69, paso * 0.72) : Math.min(76 * D, alto * 0.72, cam.x * 0.55);
    g.textAlign = 'center';
    g.textBaseline = 'middle';
    const ic = (k, x, y, e) => {
        if (k === 'pin') g.drawImage(S.o10, x - e * 0.72, y - e * 0.8, e * 1.44, e * 1.44);
        else g.drawImage(S[k === 'hielo' ? 'hielo1' : k === 'caja' ? 'caja' : k], x - e / 2, y - e / 2, e, e);
      },
      bur = (x, y, w, h) => {
        g.fillStyle = '#143a5238';
        rr(g, x, y + 5 * D, w, h, h * 0.3);
        g.fill();
        g.fillStyle = '#fffffff0';
        rr(g, x, y, w, h, h * 0.3);
        g.fill();
      },
      num = (t, x, y, f, c = '#1B3A4B') => {
        g.font = `700 ${f}px Fredoka`;
        g.fillStyle = c;
        g.fillText(t, x, y);
      };
    const pocas = J.mov <= 3 && J.modo === 'juega',
      cm = pocas ? '#d62839' : '#1B3A4B',
      un = (k, x, y) => {
        const v = T_.me[k];
        ic(k, x, y, e);
        const r = e * 0.27,
          a = x + e * 0.4,
          b = y + e * 0.36;
        g.fillStyle = v > 0 ? '#1B3A4B' : '#2f9e66';
        g.beginPath();
        g.arc(a, b, r, 0, 7);
        g.fill();
        if (v > 0) num(v, a, b + D, r * 1.15, '#fff');
        else {
          g.strokeStyle = '#fff';
          g.lineWidth = r * 0.28;
          g.beginPath();
          g.moveTo(a - r * 0.45, b);
          g.lineTo(a - r * 0.1, b + r * 0.38);
          g.lineTo(a + r * 0.48, b - r * 0.36);
          g.stroke();
        }
      };
    if (pe) {
      const w = paso * l.length + 18 * D,
        h = cam.meta,
        y = cam.top,
        jug = paso * 1.15,
        x = (W - w - jug - 10 * D) / 2;
      bur(x, y, w, h);
      l.forEach((k, i) => un(k, x + 9 * D + (i + 0.5) * paso, y + h / 2 - 3 * D));
      bur(x + w + 10 * D, y, jug, h);
      const cx = x + w + 10 * D + jug / 2;
      num(J.mov, cx, y + h * 0.4, h * 0.49, cm);
      num(T.jug, cx, y + h * 0.8, Math.min(14 * D, h * 0.19, jug * 0.18));
    } else {
      const w = Math.min(132 * D, cam.x - 18 * D);
      const h = alto * l.length + 8 * D;
      const y = cam.top + (H - cam.top - h) / 2;
      const x = (cam.x - w) / 2;
      bur(x, y, w, h);
      l.forEach((k, i) => un(k, x + w * 0.45, y + 4 * D + (i + 0.5) * alto));
      const cx = W - cam.x / 2;
      const h2 = Math.min(124 * D, w, (H - cam.top) * 0.48);
      const y2 = cam.top + 6 * D;
      bur(cx - w / 2, y2, w, h2);
      num(J.mov, cx, y2 + h2 * 0.4, h2 * 0.49, cm);
      num(T.jug, cx, y2 + h2 * 0.8, Math.min(h2 * 0.18, w * 0.17));
      const q = Math.min(170 * D, cam.x, H - y2 - h2 - 64 * D);
      if (q > 48 * D) {
        const s = J.fe > 0 || J.modo === 'pasa' ? Math.abs(Math.sin(J.t * 8)) * 10 * D : 0;
        g.drawImage(S['o' + datos.k], cx - q / 2, y2 + h2 + 12 * D - s, q, q);
      }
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
  /* dedo: arrastra una fruta hacia su vecina, o toca una y después la otra */
  let ag = -1,
    px = 0,
    py = 0;
  const donde = (e) => {
    const x = Math.floor((e.clientX * D - cam.x) / cam.u),
      y = Math.floor((e.clientY * D - cam.y) / cam.u);
    return T_ && val(T_, x, y) ? y * T_.C + x : -1;
  };
  cv.addEventListener('pointerdown', (e) => {
    if (!e.isPrimary) return;
    audio();
    cv.setPointerCapture(e.pointerId);
    if (J.modo !== 'juega') return;
    J.ver = false;
    J.ocio = 0;
    const i = donde(e);
    if (i < 0 || J.f !== 'quieto') {
      ag = -1;
      return;
    }
    if (J.sel >= 0 && J.sel !== i) {
      const s = J.sel,
        d = Math.abs((s % T_.C) - (i % T_.C)) + Math.abs(((s / T_.C) | 0) - ((i / T_.C) | 0));
      if (d === 1) {
        intenta(s, i);
        ag = -1;
        return;
      }
    }
    J.sel = J.sel === i ? -1 : i;
    J.pi = null;
    ag = i;
    px = e.clientX;
    py = e.clientY;
    nota(523, 0.06, 0.07);
  });
  cv.addEventListener('pointermove', (e) => {
    if (!e.isPrimary) return;
    if (ag < 0 || J.f !== 'quieto') return;
    const dx = (e.clientX - px) * D,
      dy = (e.clientY - py) * D;
    if (Math.max(Math.abs(dx), Math.abs(dy)) < cam.u * 0.36) return;
    const h = Math.abs(dx) > Math.abs(dy),
      x = (ag % T_.C) + (h ? Math.sign(dx) : 0),
      y = ((ag / T_.C) | 0) + (h ? 0 : Math.sign(dy));
    const i = ag;
    ag = -1;
    intenta(i, val(T_, x, y) ? y * T_.C + x : -1);
    J.sel = -1;
  });
  function cancelGesture() {
    if (ag >= 0) J.sel = -1;
    ag = -1;
  }
  cv.addEventListener('pointercancel', cancelGesture);
  addEventListener('blur', cancelGesture);
  cv.addEventListener('pointerup', () => {
    ag = -1;
  });
  const toca = () => {},
    suelta = () => {},
    desliza = () => {},
    tecla = (k) => {
      const d = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1] }[k];
      J.ocio = 0;
      J.ver = true;
      if (d) {
        const b = J.sel >= 0 ? J.sel : J.cur,
          x = (b % T_.C) + d[0],
          y = ((b / T_.C) | 0) + d[1];
        if (J.sel >= 0) {
          const s = J.sel;
          J.sel = -1;
          if (val(T_, x, y) && J.f === 'quieto') {
            J.cur = y * T_.C + x;
            intenta(s, J.cur);
          }
          return true;
        }
        if (val(T_, x, y)) {
          J.cur = y * T_.C + x;
          nota(523, 0.05, 0.06);
        }
        return true;
      }
      if (k === ' ' || k === 'Enter') {
        if (J.f === 'quieto') {
          J.sel = J.sel === J.cur ? -1 : J.cur;
          J.pi = null;
          nota(660, 0.08, 0.1);
        }
        return true;
      }
    };
  const PRUEBA = {
    get T() {
      return T_;
    },
    mezcla,
    creaT,
    jugadas,
    pista,
    juegaT,
    copia,
    listo,
    al,
    intenta,
    donde,
    get cam() {
      return cam;
    },
  };
  const MOVS = /*MOVS*/ [
    11, 10, 13, 22, 19, 14, 11, 16, 18, 15, 26, 18, 10, 22, 20, 13, 10, 17, 27, 21, 10, 22, 29, 15, 20, 11, 15,
    13, 23, 25, 22, 14, 12, 20, 15, 25, 23, 9, 9, 19, 20, 13, 19, 18, 16, 19, 10, 22, 18, 19, 34, 21, 22, 38,
    17, 10, 22, 21, 11, 36, 19, 9, 37, 10, 18, 18, 23, 19, 14, 18, 11, 38, 16, 21, 37, 9, 9, 44, 27, 22, 16, 21,
    11, 35, 14, 10, 30, 10, 10, 30, 16, 11, 57, 23, 17, 16, 24, 14, 38, 17, 10, 38, 9, 26, 26, 20, 10, 15, 22,
    18, 38, 27, 11, 25, 16, 26, 28, 20, 18, 33, 20, 8, 38, 24, 16, 35, 33, 20, 31, 16, 14, 42, 21, 13, 27, 23,
    11, 36, 12, 14, 18, 32, 19, 25, 17, 10, 38, 20, 18, 44, 11, 9, 33, 23, 27, 15, 24, 10, 38, 15, 10, 30, 9,
    10, 36, 22, 9, 36, 25, 17, 17, 28, 20, 32, 19, 13, 32, 9, 30, 33, 22, 8, 17, 24, 24, 38, 21, 10, 20, 17, 22,
    31, 22, 18, 38, 20, 12, 38, 23, 20,
  ];
  return {
    title: LANG === 'es' ? 'Fruta Pum' : 'Fruit Pop',
    T, AJ, J, actualiza, pinta, pintaHud, arranca,
    portrait: portrait(),
    suspend: cancelGesture,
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
      J.aviso = { texto: nomS(nivel) || T.niv + ' ' + nivel, t: 1.8 };
      cv.focus({ preventScroll: true });
    },
    get test() { return PRUEBA; },
  };
};
