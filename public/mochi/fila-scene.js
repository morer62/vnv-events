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
          ya: '¡Más!',
          amigo: 'amigo',
          amigos: 'amigos',
          record: '¡Nuevo récord!',
          mejor: 'Récord',
        }
      : {
          ya: 'More!',
          amigo: 'friend',
          amigos: 'friends',
          record: 'New record!',
          mejor: 'Best',
        }),
  };
  const AJ = {
    porMundo: 4,
    get niveles() {
      return Math.ceil((datos.n + 80) / 20) * 20;
    },
    paso: (n) => Math.max(0.12, (0.29 - 0.0072 * Math.min(24, dif(n))) * (sabor(n).p || 1)), // segundos por casilla: cada nivel un poco más rápido
    pide: (n) => Math.min(14, 4 + Math.floor(dif(n) / 2.5)) + (sabor(n).f || 0), // frutas para pasar de nivel
    piedras: (n) => (n < 3 ? 0 : Math.min(20, 2 + Math.floor((dif(n) - 3) * 0.7)) + (sabor(n).r || 0)),
    cerca: (n) => n >= 4, // antes del 4, sale por un lado y entra por el otro
    gracia: 0.17,
    vozCada: 5,
    paradaCada: 5,
  };
  const SAB = [
      [3, '¡Jardín de piedras!', 'Rock garden!', { r: 5 }],
      [3, '¡Canasta llena!', 'Fill the basket!', { f: 4, d: 1 }],
      [4, '¡Rapidito!', 'Quick, quick!', { p: 0.84 }],
      [7, '¡Laberinto!', 'Maze!', { r: 9, p: 1.12 }],
    ],
    GRAN = { f: 3, r: 3, p: 0.93 };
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
  sp('roca', 150, 150, (x) => {
    x.fillStyle = '#0002';
    x.beginPath();
    x.ellipse(75, 126, 58, 13, 0, 0, 7);
    x.fill();
    x.fillStyle = gr(x, 0, 26, 0, 130, '#e3e8f0', '#a3adbd', '#6b7689');
    x.beginPath();
    x.moveTo(18, 112);
    x.quadraticCurveTo(14, 64, 48, 40);
    x.quadraticCurveTo(80, 18, 112, 48);
    x.quadraticCurveTo(140, 76, 132, 112);
    x.quadraticCurveTo(76, 136, 18, 112);
    x.fill();
    x.fillStyle = '#ffffff66';
    x.beginPath();
    x.ellipse(60, 58, 22, 10, -0.5, 0, 7);
    x.fill();
  });
  /* ============ JUEGO ============ */
  const DI = { ArrowUp: [0, -1], ArrowDown: [0, 1], ArrowLeft: [-1, 0], ArrowRight: [1, 0] };
  const J = {
    modo: 'menu',
    t: 0,
    cu: [],
    d: [1, 0],
    q: [],
    k: 0,
    com: 0,
    muere: 0,
    pasa: 0,
    carga: 0,
    pide: 0,
    sac: 0,
    gra: 0,
    sale: 0,
    cel: 0,
    cuenta: 0,
    num: 0,
  };
  let C = 17,
    F = 11,
    fr = [],
    ro = [],
    par = [],
    nom = null,
    cam = {},
    fondo = null;
  const es = (a, b) => a[0] === b[0] && a[1] === b[1],
    llena = (x, y) =>
      ro.some((r) => r[0] === x && r[1] === y) ||
      J.cu.some((c) => c[0] === x && c[1] === y) ||
      fr.some((f) => f.x === x && f.y === y);
  function rocas(n, sem = 0) {
    const R = azar(n * 571 + sem * 17 + 3),
      h = J.cu[0],
      l = [],
      k = Math.round((AJ.piedras(n) * C * F) / 187);
    let g = 0;
    while (l.length < k && g++ < 900) {
      const a = 2 + ((R() * (C - 4)) | 0),
        b = 2 + ((R() * (F - 4)) | 0),
        v = R() < 0.5,
        m = 1 + ((R() * Math.min(3, 1 + n / 8)) | 0);
      for (let i = 0; i < m && l.length < k; i++) {
        const x = v ? a : a + i,
          y = v ? b + i : b;
        if (x > C - 2 || y > F - 2) break;
        const del = (x - h[0]) * J.d[0] + (y - h[1]) * J.d[1],
          lat = Math.abs((x - h[0]) * J.d[1]) + Math.abs((y - h[1]) * J.d[0]);
        if (
          Math.abs(x - h[0]) + Math.abs(y - h[1]) < 3 ||
          (del >= 0 && del < 7 && lat < 2) ||
          J.cu.some((c) => c[0] === x && c[1] === y) ||
          l.some((r) => r[0] === x && r[1] === y)
        )
          continue;
        l.push([x, y]);
      }
    }
    /* ningún rincón cerrado ni callejón sin salida */
    const oc = (x, y) => x < 0 || y < 0 || x >= C || y >= F || l.some((r) => r[0] === x && r[1] === y);
    for (let y = 0; y < F; y++)
      for (let x = 0; x < C; x++)
        if (
          !oc(x, y) &&
          [
            [1, 0],
            [-1, 0],
            [0, 1],
            [0, -1],
          ].filter((d) => oc(x + d[0], y + d[1])).length > 2
        ) {
          if (sem < 60) return rocas(n, sem + 1);
          return [];
        }
    const v = new Set(),
      s = [h];
    while (s.length) {
      const [x, y] = s.pop(),
        k = x + ',' + y;
      if (oc(x, y) || v.has(k)) continue;
      v.add(k);
      s.push([x + 1, y], [x - 1, y], [x, y + 1], [x, y - 1]);
    }
    return v.size === C * F - l.length ? l : sem < 60 ? rocas(n, sem + 1) : [];
  }
  function fruta(o = {}) {
    let x,
      y,
      g = 0;
    do {
      x = (1 + Math.random() * (C - 2)) | 0;
      y = (1 + Math.random() * (F - 2)) | 0;
    } while ((llena(x, y) || Math.abs(x - J.cu[0][0]) + Math.abs(y - J.cu[0][1]) < 3) && g++ < 200);
    let k;
    do k = (Math.random() * 8) | 0;
    while (fr.some((f) => f.k === k));
    fr.push({ x, y, k, t: 0, ...o });
  }
  function nace() {
    const y = F >> 1;
    J.cu = [
      [4, y],
      [3, y],
      [2, y],
    ];
    J.am = [datos.k, (datos.k + 1) % AMIGOS.length, (datos.k + 2) % AMIGOS.length];
    J.d = [1, 0];
    J.q = [];
    J.k = 0;
    J.gra = 0;
  }
  function arranca(n) {
    session.reset();
    nivel = n;
    talla();
    nace();
    fr = [];
    ro = rocas(n);
    par = [];
    clear();
    Object.assign(J, {
      modo: 'juega',
      com: 0,
      muere: 0,
      pasa: 0,
      carga: 0,
      pide: 0,
      sac: 0,
      sale: 1.1,
      cel: 0,
      num: 0,
    });
    fruta();
    if (n > 5 || sabor(n).d) fruta();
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
  const chispa = (x, y, c, n = 10) => {
    for (let i = 0; i < n; i++) {
      const a = Math.random() * 6.283,
        v = 1 + Math.random() * 3;
      par.push({
        x: x + 0.5,
        y: y + 0.5,
        vx: Math.cos(a) * v,
        vy: Math.sin(a) * v - 1.5,
        t: 0.6,
        c: Array.isArray(c) ? c[i % c.length] : c,
      });
    }
  };
  function mueve(d) {
    if (J.modo !== 'juega') return;
    const u = J.q.length ? J.q[J.q.length - 1] : J.d;
    if ((d[0] === -u[0] && d[1] === -u[1]) || es(d, u) || J.q.length > 1) return;
    J.q.push(d);
    J.sale = Math.min(J.sale, 0.05);
    nota(520, 0.05, 0.06);
  }
  function habla(p) {
    if (!session.mudo && settings.guide_voice !== false) session.speak(p);
  }
  function anda() {
    const h = J.cu[0],
      d = J.q[0] || J.d;
    let x = h[0] + d[0],
      y = h[1] + d[1];
    const cer = AJ.cerca(nivel);
    if (!cer) {
      x = (x + C) % C;
      y = (y + F) % F;
    }
    const mal =
      x < 0 ||
      y < 0 ||
      x >= C ||
      y >= F ||
      ro.some((r) => r[0] === x && r[1] === y) ||
      J.cu.slice(0, -1).some((c) => c[0] === x && c[1] === y);
    if (mal) {
      if (J.q.length && !es(J.q[0], J.d)) {
        /* giro imposible: se ignora y sigue */ const a = J.d,
          nx = h[0] + a[0],
          ny = h[1] + a[1];
        if (!(nx < 0 || ny < 0 || nx >= C || ny >= F || llena(nx, ny))) {
          J.q.shift();
          return anda();
        }
      }
      if (J.gra < AJ.gracia) {
        J.gra += 0.02;
        return false;
      }
      J.con = [Math.max(-0.4, Math.min(C - 0.6, x)), Math.max(-0.4, Math.min(F - 0.6, y))];
      pierde();
      return false;
    }
    J.gra = 0;
    if (J.q.length) J.d = J.q.shift();
    J.cola = J.cu[J.cu.length - 1];
    J.cu.unshift([x, y]);
    const f = fr.find((f) => f.x === x && f.y === y);
    if (f) {
      fr.splice(fr.indexOf(f), 1);
      J.am.push((J.am[J.am.length - 1] + 1 + ((Math.random() * 8) | 0)) % AMIGOS.length);
      J.com++;
      J.crece = 1;
      son.estrella();
      nota(660, 0.18, 0.18, 'triangle');
      chispa(x, y, ['#ffd84d', '#fff', '#ff8fc4'], 14);
      gana1(f.oro ? 3 : 1);
      const p = FRU[f.k][LANG === 'en' ? 1 : 0];
      nom = { s: p, x, y, t: 1.3 };
      habla(p);
      J.carga++;
      if (J.com >= AJ.pide(nivel)) {
        J.modo = 'pasa';
        J.pasa = 2.5;
        J.cel = 0;
        subeNivel();
        return true;
      }
      if (J.carga >= AJ.vozCada && !J.pide) {
        J.carga = 0;
        J.pide = session.mic ? 2.6 : 1.1;
        session.oye = !!session.mic;
        $('pide').classList.add('on');
      }
      if (!fr.some((f) => !f.oro) || fr.length < (nivel > 5 ? 2 : 1)) fruta();
    } else {
      J.cu.pop();
      J.crece = 0;
    }
    return true;
  }
  function pierde() {
    J.modo = 'muere';
    J.muere = 0;
    J.num = 0;
    J.sac = 0.3;
    son.golpe();
    const a = J.cu.length - 3;
    J.rec = a > datos.r;
    if (J.rec) datos.r = a;
    guarda();
    dice({ s: T.pum, t: 0.9, g: 0.85, c: '#ffd84d' });
  }
  function actualiza(dt) {
    J.t += dt;
    musica();
    letreros(dt);
    J.sac = Math.max(0, J.sac - dt);
    for (const p of par) {
      p.t -= dt;
      p.x += p.vx * dt;
      p.y += p.vy * dt;
      p.vy += 9 * dt;
    }
    par = par.filter((p) => p.t > 0);
    if (nom && (nom.t -= dt) <= 0) nom = null;
    for (const f of fr) {
      f.t += dt;
      if (f.oro) f.v -= dt;
    }
    fr = fr.filter((f) => !f.oro || f.v > 0);
    if (J.pide > 0) {
      J.pide -= dt;
      const v = escucha();
      if (v || J.pide <= 0) {
        J.pide = 0;
        session.oye = false;
        $('pide').classList.remove('on');
        son.burbuja();
        for (let i = 0; i < (v ? 4 : 1); i++) fruta({ oro: 1, v: v ? 12 : 9 });
      }
    } else escucha();
    if (J.modo === 'muere') {
      J.muere += dt;
      const n = J.cu.length;
      if (J.muere > 0.8 && n > 1 && (J.cel += dt) > 0.13) {
        J.cel = 0;
        const c = J.cu.pop();
        J.am.pop();
        if (n > 3) {
          J.num++;
          nota(ESC[Math.min(9, J.num)], 0.15, 0.18);
        }
        chispa(c[0], c[1], '#fff', 6);
        if (J.num)
          dice({
            s: J.num + ' ' + (J.num === 1 ? T.amigo : T.amigos),
            b: J.rec ? T.record : T.mejor + ' ' + datos.r,
            t: 1.5,
            g: 0.62,
            c: J.rec ? '#ffd84d' : '#fff',
          });
      }
      if (n <= 1 && (J.cel += dt) > 1.15) arranca(nivel);
      pintaHud();
      return;
    }
    if (J.modo === 'pasa') {
      J.pasa -= dt;
      if (J.pasa < 1.5 && J.cu.length > 3 && (J.cel += dt) > 0.09) {
        J.cel = 0;
        const c = J.cu.pop();
        J.am.pop();
        chispa(c[0], c[1], ['#ffd84d', '#8be28a', '#7ee0ff'], 8);
        nota(ESC[Math.min(9, J.cu.length)], 0.12, 0.12);
      }
      if (J.pasa <= 0 && J.cu.length <= 3) {
        nivel++;
        J.com = 0;
        fr = [];
        fondo = null;
        ro = rocas(nivel);
        J.nac = J.t;
        fruta();
        if (nivel > 5) fruta();
        J.modo = 'juega';
        J.sale = 0.5;
        J.k = 0;
        if ((nivel - 1) % AJ.paradaCada === 0) {
          J.modo = 'parada';
          parada();
        }
      }
      pintaHud();
      return;
    }
    if (J.modo !== 'juega') return;
    if (J.sale > 0) {
      J.sale -= dt;
      return;
    }
    J.k += dt / AJ.paso(nivel);
    if (J.k >= 1) {
      const g0 = J.gra;
      if (anda()) J.k -= 1;
      else if (J.modo === 'juega') {
        J.gra = g0 + dt;
        J.k = 1;
      }
    }
    pintaHud();
  }
  /* ============ PINTAR ============ */
  function talla() {
    D = Math.min(devicePixelRatio || 1, 2);
    W = cv.width = (innerWidth * D) | 0;
    H = cv.height = (innerHeight * D) | 0;
    const v = W < H;
    if (J.modo === 'menu' || (J.modo === 'juega' && !J.t) || !cam.u || cam.v !== v) {
      C = v ? 11 : 17;
      F = v ? 16 : 11;
      cam.v = v;
    }
    const ar = (innerWidth < 700 ? 128 : 92) * D,
      u = Math.min((W - 44 * D) / C, (H - ar - 34 * D) / F);
    cam.u = u;
    cam.x = (W - u * C) / 2;
    cam.y = ar + (H - ar - 34 * D - u * F) / 2 + 6 * D;
    fondo = null;
  }
  addEventListener('resize', talla);
  const SUE = [
      ['#a9e08c', '#9bd77e'],
      ['#ffe9b5', '#fbdf9f'],
      ['#eef7ff', '#dfeefb'],
      ['#ffd9ea', '#ffcbe1'],
      ['#4a4f96', '#434788'],
    ],
    FUE = ['#5fb86a', '#2fa8c4', '#7fa6d8', '#e077ae', '#23265a'];
  function hazFondo() {
    const c = document.createElement('canvas');
    c.width = W;
    c.height = H;
    const x = c.getContext('2d'),
      w = (((nivel - 1) / AJ.porMundo) | 0) % 5,
      m = M[ORDEN[w]],
      { u } = cam,
      X = cam.x,
      Y = cam.y;
    x.fillStyle = FUE[w];
    x.fillRect(0, 0, W, H);
    const im = m.p.filter((k) => k !== 'mochiCartel'),
      R = azar(nivel * 7);
    for (let i = 0; i < 12; i++) {
      const s = S[im[i % im.length]],
        h = u * (1.9 + R() * 0.6),
        wd = (h * s.width) / s.height,
        l = i % 2;
      const px =
          X > u * 1.3
            ? l
              ? X + u * C + (W - X - u * C) * (0.15 + R() * 0.5)
              : X * (0.1 + R() * 0.5)
            : R() * W,
        py = X > u * 1.3 ? H * (0.16 + (i >> 1) * 0.15) : i % 3 ? H - h * 0.5 : Y - h * 1.02;
      x.drawImage(s, px - (X > u * 1.3 ? 0 : wd / 2), py, wd, h);
    }
    x.fillStyle = '#0b1d3338';
    rr(x, X - u * 0.35, Y - u * 0.2, u * (C + 0.7), u * (F + 0.65), u * 0.5);
    x.fill();
    const cer = AJ.cerca(nivel);
    x.fillStyle = cer ? '#8a5a37' : '#ffffff';
    rr(x, X - u * 0.35, Y - u * 0.35, u * (C + 0.7), u * (F + 0.7), u * 0.5);
    x.fill();
    if (cer) {
      x.fillStyle = '#d9a066';
      for (let i = 0; i < C; i++)
        for (const y of [-0.32, F + 0.04]) {
          rr(x, X + (i + 0.12) * u, Y + y * u, u * 0.74, u * 0.27, u * 0.12);
          x.fill();
        }
      for (let i = 0; i < F; i++)
        for (const a of [-0.32, C + 0.04]) {
          rr(x, X + a * u, Y + (i + 0.12) * u, u * 0.27, u * 0.74, u * 0.12);
          x.fill();
        }
    }
    x.save();
    rr(x, X, Y, u * C, u * F, u * 0.24);
    x.clip();
    for (let y = 0; y < F; y++)
      for (let i = 0; i < C; i++) {
        x.fillStyle = SUE[w][(i + y) & 1];
        x.fillRect(X + i * u, Y + y * u, u + 1, u + 1);
      }
    x.restore();
    fondo = c;
  }
  function pinta(dt) {
    if (!fondo) hazFondo();
    const { u, x: X0, y: Y0 } = cam,
      sa = calma ? 0 : J.sac * u * 0.5;
    g.setTransform(1, 0, 0, 1, Math.round((Math.random() - 0.5) * sa), Math.round((Math.random() - 0.5) * sa));
    g.drawImage(fondo, 0, 0);
    const P = (x, y) => [X0 + (x + 0.5) * u, Y0 + (y + 0.5) * u];
    const na = Math.min(1, (J.t - (J.nac || 0)) / 0.4);
    for (const r of ro) {
      const [x, y] = P(...r),
        e = u * 1.12 * na;
      g.drawImage(S.roca, x - e / 2, y - e * 0.55, e, e);
    }
    for (const f of fr) {
      const [x, y] = P(f.x, f.y),
        e = u * (1.38 + Math.sin(J.t * 5 + f.x) * 0.07) * Math.min(1, f.t * 5);
      if (f.oro) {
        g.globalAlpha = f.v < 2 && ((J.t * 8) | 0) % 2 ? 0.4 : 1;
        const q = g.createRadialGradient(x, y, 2, x, y, u * 0.85);
        q.addColorStop(0, '#fff6b0');
        q.addColorStop(1, '#ffd84d00');
        g.fillStyle = q;
        g.beginPath();
        g.arc(x, y, u * 0.85, 0, 7);
        g.fill();
      }
      g.fillStyle = '#0b1d332e';
      g.beginPath();
      g.ellipse(x, y + u * 0.38, u * 0.28, u * 0.08, 0, 0, 7);
      g.fill();
      g.drawImage(S['f' + f.k], x - e / 2, y - e / 2 - u * 0.04, e, e);
      g.globalAlpha = 1;
    }
    const k = J.modo === 'juega' && J.sale <= 0 ? Math.min(1, J.k) : 1,
      n = J.cu.length,
      wrap = (a, b) => Math.abs(a - b) > 1;
    if (J.modo !== 'muere' || J.muere < 9)
      for (let i = n - 1; i >= 0; i--) {
        const a = J.cu[i],
          b = J.cu[i + 1] || J.cola || a;
        let ox = a[0],
          oy = a[1];
        if (J.modo === 'juega' && !wrap(a[0], b[0]) && !wrap(a[1], b[1]) && (i < n - 1 || !J.crece)) {
          ox = b[0] + (a[0] - b[0]) * k;
          oy = b[1] + (a[1] - b[1]) * k;
        }
        const [x, y] = P(ox, oy),
          cb = i === 0,
          bo =
            Math.abs(Math.sin(J.t * (J.modo === 'pasa' ? 11 : 9) - i * 0.7)) *
            u *
            (J.modo === 'pasa' ? 0.3 : 0.09),
          e = u * (cb ? 1.95 : 1.56);
        g.fillStyle = '#0b1d3338';
        g.beginPath();
        g.ellipse(x, y + u * 0.4, u * 0.36, u * 0.1, 0, 0, 7);
        g.fill();
        g.save();
        g.translate(x, y - bo);
        if (cb && J.d[0] < 0) g.scale(-1, 1);
        if (J.modo === 'muere') g.rotate(Math.sin(J.t * 20 + i) * 0.14);
        g.drawImage(S['o' + J.am[i]], -e / 2, -e * 0.58, e, e);
        g.restore();
      }
    if (J.modo === 'muere' && J.con) {
      const [x, y] = P(...J.con);
      g.strokeStyle = '#ff3b30';
      g.lineWidth = u * 0.12;
      g.beginPath();
      g.arc(x, y, u * (0.62 + Math.sin(J.t * 18) * 0.07), 0, 7);
      g.stroke();
    }
    for (const p of par) {
      g.globalAlpha = Math.min(1, p.t * 3);
      g.fillStyle = p.c;
      g.beginPath();
      g.arc(X0 + p.x * u, Y0 + p.y * u, u * 0.08, 0, 7);
      g.fill();
    }
    g.globalAlpha = 1;
    if (nom) {
      const [x, y] = P(nom.x, nom.y),
        f = u * 0.8;
      g.font = `700 ${f}px Fredoka`;
      g.textAlign = 'center';
      g.lineJoin = 'round';
      g.globalAlpha = Math.min(1, nom.t * 3);
      g.lineWidth = f * 0.24;
      g.strokeStyle = '#1B3A4B';
      const yy = Math.max(Y0 + u * 0.9, y - u * (0.8 + (1.3 - nom.t) * 0.7)),
        xx = Math.max(X0 + u * 2.2, Math.min(X0 + u * (C - 2.2), x));
      g.strokeText(nom.s, xx, yy);
      g.fillStyle = '#fff';
      g.fillText(nom.s, xx, yy);
      g.globalAlpha = 1;
    }
    const h = J.cu[0] ? P(...J.cu[0])[1] : 0;
    pintaLetreros(J.modo === 'muere' && h < H * 0.5 ? H * 0.68 : H * 0.36);
  }
  let hA = '';
  function pintaHud() {
    const p = AJ.pide(nivel),
      s = J.com + '|' + p + '|' + datos.s + nivel;
    if (s === hA) return;
    hA = s;
    $('barra').style.width = (J.modo === 'pasa' ? 100 : (J.com / p) * 100) + '%';
    $('mon').textContent = datos.s;
    $('lugar').textContent = nivel;
    $('luego').textContent = nivel + 1;
  }
  const toca = () => {},
    suelta = () => {},
    tecla = (k) => {
      if (DI[k]) {
        mueve(DI[k]);
        return true;
      }
    },
    desliza = (x, y) => mueve(Math.abs(x) > Math.abs(y) ? [Math.sign(x), 0] : [0, Math.sign(y)]);
  const PRUEBA = {
    get fr() {
      return fr;
    },
    get ro() {
      return ro;
    },
    get C() {
      return C;
    },
    get F() {
      return F;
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
      return 0;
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
      J.am[0] = datos.k;
      cv.focus({ preventScroll: true });
    },
    get test() {
      return PRUEBA;
    },
  };
};
