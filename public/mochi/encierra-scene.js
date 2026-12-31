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
          w: ['Verde','Azul','Cielo','Rosado','Morado'],
          casi: '¡Casi!',
          ya: '¡Para!',
          toco: 'La bolita tocó tu raya',
          atrapa: '¡Atrapada!',
          wow: '¡Wow!',
        }
      : {
          w: ['Green','Blue','Sky','Pink','Purple'],
          casi: 'So close!',
          ya: 'Stop!',
          toco: 'The ball touched your line',
          atrapa: 'Caught it!',
          wow: 'Wow!',
        }),
  };
  const AJ = {
    porMundo: 4,
    get niveles() {
      return Math.ceil((datos.n + 80) / 20) * 20;
    },
    bola: (n) => (15 + 27 * (1 - Math.exp(-dif(n) / 24))) * (sabor(n).b || 1),
    bolas: (n) => {
      const d = dif(n);
      return Math.min(5, 1 + (d > 9) + (d > 24) + (d > 50) + (sabor(n).mas || 0));
    },
    meta: (n) => Math.min(0.86, 0.62 + dif(n) * 0.007 + (sabor(n).m || 0)),
    camina: (n) => 27 + Math.min(12, dif(n) * 0.4),
    raya: (n) => Math.max(52, 88 - dif(n) * 1.05),
    get r() {
      return 2.3 * (sabor(nivel).r || 1);
    },
    corazones: 3,
    vozCada: 5,
    paradaCada: 5,
  };
  const SAB = [
      [3, '¡Bolita veloz!', 'Speedy ball!', { b: 1.3 }],
      [3, '¡Bolita gigante!', 'Giant ball!', { r: 1.7, b: 0.85 }],
      [4, '¡Llénala casi toda!', 'Fill almost all of it!', { m: 0.1, b: 0.9 }],
      [6, '¡Una bolita más!', 'One more ball!', { mas: 1, b: 0.85 }],
      [8, '¡Chiquitas y traviesas!', 'Tiny and cheeky!', { mas: 2, r: 0.65, b: 0.9 }],
    ],
    GRAN = { b: 1.12, m: 0.05, mas: 1 };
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


  /* figuras propias: contorno, nombre, colores, ojos y boca */
  const FIG = [
    [
      'corazón',
      'heart',
      'M50 74C18 52 8 38 12 22C16 8 38 6 50 24C62 6 84 8 88 22C92 38 82 52 50 74Z',
      '#ff9db0',
      '#f0305a',
      [
        [38, 32],
        [62, 32],
      ],
      [50, 42],
    ],
    [
      'casa',
      'house',
      'M50 6L90 40L78 40L78 74L22 74L22 40L10 40Z',
      '#ffd88a',
      '#ff8f3f',
      [
        [40, 44],
        [60, 44],
      ],
      [50, 54],
    ],
    [
      'manzana',
      'apple',
      'M50 22C52 12 58 6 66 4C66 12 60 18 54 20C70 12 86 22 84 42C82 62 68 76 58 75C52 73 48 73 42 75C32 76 18 62 16 42C14 22 32 14 50 22Z',
      '#ff9a8a',
      '#e5383b',
      [
        [40, 42],
        [60, 42],
      ],
      [50, 52],
    ],
    [
      'nube',
      'cloud',
      'M22 64C6 64 4 44 18 40C16 24 36 18 44 28C52 10 78 16 78 34C94 34 98 62 80 64Z',
      '#ffffff',
      '#8fc6ff',
      [
        [40, 44],
        [60, 44],
      ],
      [50, 52],
    ],
    [
      'pez',
      'fish',
      'M8 40C18 18 48 12 68 34L90 18C86 34 86 46 90 62L68 46C48 68 18 62 8 40Z',
      '#ffd07a',
      '#ff7b2e',
      [[27, 34]],
      [21, 46],
    ],
    [
      'luna',
      'moon',
      'M62 5C34 6 14 22 14 41C14 60 34 76 64 74C46 66 38 54 38 40C38 26 44 14 62 5Z',
      '#fff3a8',
      '#ffc21f',
      [[26, 38]],
      [28, 50],
    ],
    [
      'gato',
      'cat',
      'M20 8L38 20C46 17 54 17 62 20L80 8L82 42C82 62 68 74 50 74C32 74 18 62 18 42Z',
      '#ffd0a0',
      '#ff9f3f',
      [
        [37, 42],
        [63, 42],
      ],
      [50, 54],
    ],
    [
      'estrella',
      'star',
      'M50 4L61 29L88 31L67 48L74 75L50 60L26 75L33 48L12 31L39 29Z',
      '#fff3a8',
      '#ffb703',
      [
        [43, 38],
        [57, 38],
      ],
      [50, 47],
    ],
    [
      'corona',
      'crown',
      'M12 70L6 20L30 42L50 8L70 42L94 20L88 70Z',
      '#ffe98a',
      '#f2a900',
      [
        [38, 52],
        [62, 52],
      ],
      [50, 60],
    ],
    [
      'pato',
      'duck',
      'M22 30C18 12 40 6 46 20C50 30 44 36 48 40C60 46 72 38 90 34C90 56 78 72 50 72C28 72 18 58 24 44C26 40 26 38 22 36L6 36C6 30 12 28 22 30Z',
      '#fff08a',
      '#ffc51f',
      [[33, 22]],
      null,
    ],
    [
      'carro',
      'car',
      'M6 57C6 44 14 40 24 38C32 22 40 16 56 16C70 16 76 26 80 38C92 40 95 46 95 57L86 57C86 70 66 70 66 57L36 57C36 70 16 70 16 57Z',
      '#ff9a8a',
      '#e5383b',
      [
        [40, 42],
        [62, 42],
      ],
      [51, 50],
    ],
    [
      'conejo',
      'bunny',
      'M34 34C24 14 26 2 34 3C42 4 46 18 46 28L54 28C54 18 58 4 66 3C74 2 76 14 66 34C78 42 80 54 74 64C66 76 34 76 26 64C20 54 22 42 34 34Z',
      '#ffffff',
      '#b9d4ff',
      [
        [40, 48],
        [60, 48],
      ],
      [50, 58],
    ],
    [
      'barco',
      'boat',
      'M8 52L44 52L44 47L16 44C30 34 40 20 44 4L50 4C54 22 66 36 84 44L50 47L50 52L92 52C88 66 80 74 72 75L28 75C18 74 12 66 8 52Z',
      '#9ff0ff',
      '#2a9fd8',
      [
        [40, 61],
        [60, 61],
      ],
      [50, 67],
    ],
    [
      'árbol',
      'tree',
      'M42 76L44 56C26 60 12 50 16 36C10 22 26 12 36 14C44 2 64 4 68 14C82 14 90 28 84 38C86 52 72 60 56 56L58 76Z',
      '#b9f5a0',
      '#3aa655',
      [
        [40, 32],
        [60, 32],
      ],
      [50, 42],
    ],
    [
      'ballena',
      'whale',
      'M8 46C8 24 30 16 52 18C70 20 76 34 80 40C84 34 84 26 78 18C86 18 90 22 91 28C94 22 97 20 99 20C99 34 94 44 88 50C84 66 66 72 44 72C22 72 8 64 8 46Z',
      '#b5e4ff',
      '#3b86f0',
      [[26, 42]],
      [20, 54],
    ],
    [
      'mariposa',
      'butterfly',
      'M50 28C58 8 84 4 90 16C95 30 80 42 66 42C82 46 84 64 74 71C62 76 54 62 50 50C46 62 38 76 26 71C16 64 18 46 34 42C20 42 5 30 10 16C16 4 42 8 50 28Z',
      '#ffc4f2',
      '#b04be0',
      [
        [30, 24],
        [70, 24],
      ],
      null,
    ],
    [
      'cohete',
      'rocket',
      'M50 3C64 14 68 30 66 50L80 64L80 74L62 66L38 66L20 74L20 64L34 50C32 30 36 14 50 3Z',
      '#ffffff',
      '#9775ee',
      [
        [44, 34],
        [56, 34],
      ],
      [50, 43],
    ],
    [
      'dinosaurio',
      'dinosaur',
      'M6 62C14 60 20 54 24 46C30 34 42 30 52 32C58 32 58 24 58 18C58 8 66 4 78 6C90 8 94 14 92 22L76 26C74 38 78 48 72 56L74 75L62 75L60 64L42 64L42 75L30 75L28 62C20 68 12 68 6 62Z',
      '#c8f7a0',
      '#35b06a',
      [[74, 13]],
      [84, 19],
    ],
  ];
  const area = (p) => {
    let a = 0;
    for (let i = 0; i < p.length; i++) {
      const q = p[(i + 1) % p.length];
      a += p[i][0] * q[1] - q[0] * p[i][1];
    }
    return a / 2;
  };
  const adentro = (p, x, y) => {
    let c = false;
    for (let i = 0, j = p.length - 1; i < p.length; j = i++)
      if (
        p[i][1] > y !== p[j][1] > y &&
        x < ((p[j][0] - p[i][0]) * (y - p[i][1])) / (p[j][1] - p[i][1]) + p[i][0]
      )
        c = !c;
    return c;
  };
  const cerca = (a, b, x, y) => {
    const dx = b[0] - a[0],
      dy = b[1] - a[1],
      t = Math.max(0, Math.min(1, ((x - a[0]) * dx + (y - a[1]) * dy) / (dx * dx + dy * dy || 1)));
    return [a[0] + dx * t, a[1] + dy * t, t];
  };
  function puntos(d) {
    const s = document.createElementNS('http://www.w3.org/2000/svg', 'path');
    s.setAttribute('d', d);
    const L = s.getTotalLength(),
      n = Math.round(L / 2.6),
      p = [];
    for (let i = 0; i < n; i++) {
      const q = s.getPointAtLength((i / n) * L);
      p.push([q.x, q.y]);
    }
    return area(p) < 0 ? p.reverse() : p;
  }
  const NEO = [
    ['#0b2b2a', '#04100f', '#46f0a8'],
    ['#062a3d', '#030f1a', '#3fd8ff'],
    ['#121f52', '#060a22', '#86a8ff'],
    ['#3a0f3c', '#150418', '#ff7ad1'],
    ['#22104e', '#0a0420', '#b48aff'],
  ];
  FIG.forEach((f, i) =>
    sp('f' + i, 230, 190, (x) => {
      x.translate(15, 8);
      x.scale(2, 2.15);
      const q = new Path2D(f[2]);
      x.fillStyle = gr(x, 0, 4, 0, 76, f[3], f[4]);
      x.globalAlpha = 0.85;
      x.fill(q);
      x.globalAlpha = 1;
      x.lineJoin = 'round';
      x.shadowColor = f[4];
      x.shadowBlur = 12;
      x.strokeStyle = '#fff';
      x.lineWidth = 2.2;
      x.stroke(q);
      x.shadowBlur = 0;
      for (const [a, b] of f[5]) {
        x.fillStyle = '#1b2433';
        x.beginPath();
        x.ellipse(a, b, 2.6, 3.6, 0, 0, 7);
        x.fill();
      }
    }),
  );
  NEO.forEach((e, w) => {
    const m = M[ORDEN[w]];
    m.c = [e[1], e[0], e[0]];
    m.a = e[0];
    m.b = e[1];
    m.p = [0, 1, 2, 3].map((i) => 'f' + ((w * 4 + i) % FIG.length));
  });
  /* ============ JUEGO ============ */
  const J = {
    modo: 'menu',
    t: 0,
    vida: 3,
    ll: 0,
    pide: 0,
    quieta: 0,
    muere: 0,
    pasa: 0,
    sac: 0,
    cor: 0,
    cu: null,
    dir: 1,
    e: 0,
    k: 0,
    gana: 0,
  };
  let F = null,
    P = [],
    Pt = [],
    A0 = 1,
    LL = [],
    B = [],
    par = [],
    cam = {},
    fondo = null;
  function figura(n) {
    F = FIG[(n - 1) % FIG.length];
    P = puntos(F[2]);
    Pt = P.map((a) => [...a]);
    A0 = area(P);
    LL = [];
    J.ll = 0;
    J.cu = null;
    J.e = 0;
    J.k = 0;
    J.dir = 1;
    B = [];
    const R = azar(n * 131 + (J.int || 0) * 7),
      v = AJ.bola(n);
    for (let i = 0; i < AJ.bolas(n); i++) {
      let x,
        y,
        g = 0;
      do {
        x = 20 + R() * 60;
        y = 14 + R() * 52;
      } while ((!adentro(P, x, y) || P.some((a, i) => Math.hypot(a[0] - x, a[1] - y) < 6)) && g++ < 500);
      const a = R() * 6.283;
      B.push({ x, y, vx: Math.cos(a) * v, vy: Math.sin(a) * v, c: [] });
    }
    J.nac = J.t;
  }
  function arranca(n) {
    session.reset();
    nivel = n;
    J.int = 0;
    Object.assign(J, {
      modo: 'juega',
      vida: AJ.corazones,
      pide: 0,
      quieta: 1,
      muere: 0,
      pasa: 0,
      sac: 0,
      cor: 0,
      gana: 0,
    });
    figura(n);
    par = [];
    clear();
    talla();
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
  const yo = () => {
    const a = P[J.e % P.length],
      b = P[(J.e + 1) % P.length];
    return [a[0] + (b[0] - a[0]) * J.k, a[1] + (b[1] - a[1]) * J.k];
  };
  /* por dónde pasaría la raya: derecho hacia adentro, hasta el otro borde */
  function ruta() {
    const n = P.length,
      a = P[(J.e - 1 + n) % n],
      b = P[(J.e + 2) % n],
      [x, y] = yo(),
      l = Math.hypot(b[0] - a[0], b[1] - a[1]) || 1,
      dx = -(b[1] - a[1]) / l,
      dy = (b[0] - a[0]) / l;
    let m = 1e9,
      q = -1,
      qk = 0;
    for (let i = 0; i < n; i++) {
      if (i === J.e) continue;
      const c = P[i],
        d = P[(i + 1) % n],
        ex = d[0] - c[0],
        ey = d[1] - c[1],
        D = dx * ey - dy * ex;
      if (Math.abs(D) < 1e-9) continue;
      const t = ((c[0] - x) * ey - (c[1] - y) * ex) / D,
        s = ((c[0] - x) * dy - (c[1] - y) * dx) / D;
      if (t > 0.9 && s >= 0 && s <= 1 && t < m) {
        m = t;
        q = i;
        qk = s;
      }
    }
    if (q < 0 || m < 3) return null;
    if (!adentro(P, x + dx * m * 0.5, y + dy * m * 0.5)) return null;
    return { x, y, dx, dy, m, q, qk };
  }
  function corta() {
    if (J.modo !== 'juega' || J.cu || J.t - J.nac < 0.35) return;
    const r = ruta();
    if (!r) {
      nota(170, 0.1, 0.12, 'triangle');
      return;
    }
    J.cu = { ...r, l: 0, e: J.e };
    nota(392, 0.12, 0.14, 'triangle');
  }
  const chispa = (x, y, c, n = 10) => {
    for (let i = 0; i < n; i++) {
      const a = Math.random() * 6.283,
        v = 8 + Math.random() * 30;
      par.push({
        x,
        y,
        vx: Math.cos(a) * v,
        vy: Math.sin(a) * v,
        t: 0.6,
        c: Array.isArray(c) ? c[i % c.length] : c,
      });
    }
  };
  function cierraRaya() {
    const c = J.cu,
      n = P.length,
      a = [c.x, c.y],
      b = [c.x + c.dx * c.m, c.y + c.dy * c.m],
      i = c.e,
      j = c.q;
    J.cu = null;
    const p1 = [a],
      p2 = [b];
    for (let k = (i + 1) % n; ; k = (k + 1) % n) {
      p1.push(P[k]);
      if (k === j) break;
    }
    p1.push(b);
    for (let k = (j + 1) % n; ; k = (k + 1) % n) {
      p2.push(P[k]);
      if (k === i) break;
    }
    p2.push(a);
    const lim = (p) =>
        p.filter((q, k) => {
          const r = p[(k + 1) % p.length];
          return Math.hypot(q[0] - r[0], q[1] - r[1]) > 0.05;
        }),
      q1 = lim(p1),
      q2 = lim(p2),
      d1 = B.filter((o) => adentro(q1, o.x, o.y)),
      d2 = B.filter((o) => !d1.includes(o));
    let ll, qd;
    if (!d1.length) {
      ll = q1;
      qd = q2;
    } else if (!d2.length) {
      ll = q2;
      qd = q1;
    } else if (Math.abs(area(q1)) < Math.abs(area(q2))) {
      ll = q1;
      qd = q2;
    } else {
      ll = q2;
      qd = q1;
    }
    const cap = ll === q1 ? d1 : d2;
    if (d1.length && d2.length && cap.length)
      for (const o of cap) {
        B.splice(B.indexOf(o), 1);
        chispa(o.x, o.y, ['#ff8fc4', '#fff'], 20);
        gana1(3);
        dice({ s: T.atrapa, t: 1, g: 0.55, c: '#ff8fc4' });
      }
    const pa = Math.abs(area(ll)) / A0;
    LL.push({ p: ll, t: 0 });
    P = qd;
    if (area(P) < 0) P.reverse();
    J.ll += pa;
    let m = 1e9;
    P.forEach((q, k) => {
      const r = cerca(q, P[(k + 1) % P.length], b[0], b[1]),
        d = Math.hypot(r[0] - b[0], r[1] - b[1]);
      if (d < m) {
        m = d;
        J.e = k;
        J.k = r[2];
      }
    });
    const es = Math.max(1, Math.round(pa * 10));
    gana1(es);
    son.estrella();
    nota(523 + pa * 700, 0.3, 0.2, 'triangle');
    chispa((a[0] + b[0]) / 2, (a[1] + b[1]) / 2, ['#fff', F[3]], 14);
    J.sac = 0.12;
    if (pa > 0.24) dice({ s: T.wow, t: 0.9, g: 0.6, c: '#ffd84d' });
    if (J.ll >= AJ.meta(nivel) || !B.length) {
      J.modo = 'pasa';
      J.pasa = 3.2;
      J.gana = 0;
      J.quieta = 0;
      subeNivel();
      clear();
      J.nom = F[LANG === 'en' ? 1 : 0];
      setTimeout(() => habla(J.nom), 350);
      return;
    }
    if (++J.cor >= AJ.vozCada && !J.pide) {
      J.cor = 0;
      J.pide = session.mic ? 2.6 : 1.2;
      session.oye = !!session.mic;
      $('pide').classList.add('on');
    }
  }
  function actualiza(dt) {
    J.t += dt;
    musica();
    letreros(dt);
    J.sac = Math.max(0, J.sac - dt);
    J.quieta = Math.max(0, J.quieta - dt);
    for (const p of par) {
      p.t -= dt;
      p.x += p.vx * dt;
      p.y += p.vy * dt;
    }
    par = par.filter((p) => p.t > 0);
    for (const l of LL) l.t += dt;
    if (J.pide > 0) {
      J.pide -= dt;
      const v = escucha();
      if (v || J.pide <= 0) {
        J.pide = 0;
        session.oye = false;
        $('pide').classList.remove('on');
        J.quieta = v ? 5 : 2.5;
        son.burbuja();
      }
    } else escucha();
    if (J.modo === 'muere') {
      if ((J.muere -= dt) <= 0) {
        if (J.vida <= 0) {
          J.vida = AJ.corazones;
          J.int++;
          figura(nivel);
          J.quieta = 0.8;
        }
        J.modo = 'juega';
      }
      pintaHud();
      return;
    }
    if (J.modo === 'pasa') {
      J.gana += dt;
      if ((J.pasa -= dt) <= 0) {
        nivel++;
        J.int = 0;
        J.vida = AJ.corazones;
        fondo = null;
        figura(nivel);
        J.quieta = 0.8;
        J.modo = 'juega';
        dice({ s: T.niv + ' ' + nivel, b: nomS(nivel), t: 1.1, g: 0.8 });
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
    if (!J.cu) {
      let d = AJ.camina(nivel) * dt;
      const n = P.length;
      let g = 0;
      while (d > 0 && g++ < 60) {
        const a = P[J.e],
          b = P[(J.e + 1) % n],
          l = Math.hypot(b[0] - a[0], b[1] - a[1]) || 0.001,
          r = J.dir > 0 ? (1 - J.k) * l : J.k * l;
        if (d < r) {
          J.k += (J.dir * d) / l;
          break;
        }
        d -= r;
        if (J.dir > 0) {
          J.e = (J.e + 1) % n;
          J.k = 0;
        } else {
          J.e = (J.e - 1 + n) % n;
          J.k = 1;
        }
      }
    } else {
      J.cu.l += AJ.raya(nivel) * dt;
      if (J.cu.l >= J.cu.m) cierraRaya();
    }
    if (J.modo !== 'juega') return;
    const pa = 4,
      h = dt / pa;
    for (const o of B) {
      if (J.quieta <= 0)
        for (let q = 0; q < pa; q++) {
          o.x += o.vx * h;
          o.y += o.vy * h;
          for (let i = 0; i < P.length; i++) {
            const c = cerca(P[i], P[(i + 1) % P.length], o.x, o.y),
              dx = o.x - c[0],
              dy = o.y - c[1],
              d = Math.hypot(dx, dy);
            if (d < AJ.r && d > 1e-6) {
              const nx = dx / d,
                ny = dy / d,
                v = o.vx * nx + o.vy * ny;
              if (v < 0) {
                o.vx -= 2 * v * nx;
                o.vy -= 2 * v * ny;
              }
              o.x = c[0] + nx * AJ.r;
              o.y = c[1] + ny * AJ.r;
            }
          }
          if (!adentro(P, o.x, o.y)) {
            let m = 1e9,
              z = null;
            P.forEach((a, i) => {
              const c = cerca(a, P[(i + 1) % P.length], o.x, o.y),
                d = Math.hypot(c[0] - o.x, c[1] - o.y);
              if (d < m) {
                m = d;
                z = [i, c];
              }
            });
            const a = P[z[0]],
              b = P[(z[0] + 1) % P.length],
              l = Math.hypot(b[0] - a[0], b[1] - a[1]) || 1,
              nx = -(b[1] - a[1]) / l,
              ny = (b[0] - a[0]) / l;
            o.x = z[1][0] + nx * AJ.r;
            o.y = z[1][1] + ny * AJ.r;
            const v = o.vx * nx + o.vy * ny;
            if (v < 0) {
              o.vx -= 2 * v * nx;
              o.vy -= 2 * v * ny;
            }
          }
        }
      o.c.unshift([o.x, o.y]);
      if (o.c.length > 9) o.c.pop();
      if (J.cu) {
        const c = J.cu,
          q = cerca([c.x, c.y], [c.x + c.dx * c.l, c.y + c.dy * c.l], o.x, o.y);
        if (Math.hypot(q[0] - o.x, q[1] - o.y) < AJ.r) {
          J.falla = [q[0], q[1]];
          chispa(q[0], q[1], ['#ff5a6e', '#fff'], 22);
          J.cu = null;
          J.vida--;
          J.sac = 0.3;
          son.golpe();
          J.modo = 'muere';
          J.muere = J.vida > 0 ? 0.9 : 1.9;
          if (J.vida <= 0) son.pierde && son.pierde();
          dice(
            J.vida > 0
              ? { s: T.pum, b: T.toco, t: 0.95, g: 0.8, c: '#ffd84d' }
              : {
                  s: T.casi,
                  b: Math.floor((J.ll / AJ.meta(nivel)) * 100) + ' %',
                  t: 1.8,
                  g: 0.9,
                  c: '#bfe0ff',
                },
          );
          break;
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
    const ar = (innerWidth < 700 ? 170 : 118) * D,
      ab = (innerWidth < 700 ? 90 : 96) * D,
      u = Math.min((W - 46 * D) / 100, (H - ar - ab) / 78);
    cam = { u, x: (W - u * 100) / 2, y: ar + (H - ar - ab - u * 78) / 2 };
    fondo = null;
  }
  addEventListener('resize', talla);
  function hazFondo() {
    const c = document.createElement('canvas');
    c.width = W;
    c.height = H;
    const x = c.getContext('2d'),
      n = NEO[(((nivel - 1) / AJ.porMundo) | 0) % 5],
      q = x.createRadialGradient(W / 2, H * 0.55, 10, W / 2, H * 0.55, Math.max(W, H) * 0.7);
    q.addColorStop(0, n[0]);
    q.addColorStop(1, n[1]);
    x.fillStyle = q;
    x.fillRect(0, 0, W, H);
    x.strokeStyle = n[2] + '14';
    x.lineWidth = D;
    for (let i = 0; i < W; i += cam.u * 6) {
      x.beginPath();
      x.moveTo(i, 0);
      x.lineTo(i, H);
      x.stroke();
    }
    for (let i = 0; i < H; i += cam.u * 6) {
      x.beginPath();
      x.moveTo(0, i);
      x.lineTo(W, i);
      x.stroke();
    }
    const R = azar(nivel);
    for (let i = 0; i < 70; i++) {
      x.fillStyle = '#ffffff' + ((20 + R() * 60) | 0).toString(16);
      x.beginPath();
      x.arc(R() * W, R() * H, (0.6 + R() * 1.4) * D, 0, 7);
      x.fill();
    }
    fondo = c;
  }
  function pinta(dt) {
    if (!fondo) hazFondo();
    const u = cam.u,
      ne = NEO[(((nivel - 1) / AJ.porMundo) | 0) % 5][2],
      X = (x) => cam.x + x * u,
      Y = (y) => cam.y + y * u,
      sa = calma ? 0 : J.sac * u * 7;
    g.setTransform(1, 0, 0, 1, 0, 0);
    g.drawImage(fondo, 0, 0);
    const ez = J.modo === 'pasa' ? 1 + Math.sin(Math.min(1, J.gana * 2.5) * Math.PI) * 0.09 : 1;
    g.translate(W / 2 + (Math.random() - 0.5) * sa, Y(40) + (Math.random() - 0.5) * sa);
    g.scale(ez, ez);
    g.translate(-W / 2, -Y(40));
    const tr = (p) => {
      g.beginPath();
      p.forEach((a, i) => (i ? g.lineTo(X(a[0]), Y(a[1])) : g.moveTo(X(a[0]), Y(a[1]))));
      g.closePath();
    };
    g.lineJoin = g.lineCap = 'round';
    tr(Pt);
    g.fillStyle = '#050a18c8';
    g.fill();
    const gf = gr(g, 0, Y(4), 0, Y(76), F[3], F[4]);
    for (const l of LL) {
      tr(l.p);
      g.globalAlpha = Math.min(1, l.t * 3) * 0.92;
      g.fillStyle = gf;
      g.fill();
      if (l.t < 0.4) {
        g.globalAlpha = 1 - l.t / 0.4;
        g.fillStyle = '#fff';
        g.fill();
      }
      g.globalAlpha = 1;
      g.strokeStyle = '#ffffff50';
      g.lineWidth = u * 0.3;
      g.stroke();
    }
    if (J.modo === 'pasa') {
      const k = Math.min(1, J.gana * 2);
      g.globalAlpha = k;
      tr(Pt);
      g.fillStyle = gf;
      g.fill();
      for (const [x, y] of F[5]) {
        const b = J.gana % 1.6 > 1.48 ? 0.15 : 1;
        g.fillStyle = '#fff';
        g.beginPath();
        g.ellipse(X(x), Y(y), u * 4 * k, u * 5 * k * b, 0, 0, 7);
        g.fill();
        g.fillStyle = '#1b2433';
        g.beginPath();
        g.ellipse(X(x), Y(y + 0.6), u * 2.4 * k, u * 3.2 * k * b, 0, 0, 7);
        g.fill();
        g.fillStyle = '#fff';
        g.beginPath();
        g.arc(X(x - 1), Y(y - 0.8), u * 0.9 * k * b, 0, 7);
        g.fill();
      }
      if (F[6]) {
        g.fillStyle = '#7c1f2d';
        g.beginPath();
        g.arc(X(F[6][0]), Y(F[6][1]), u * 4 * k, 0, Math.PI);
        g.fill();
      }
      g.globalAlpha = 1;
    }
    g.shadowColor = ne;
    g.shadowBlur = u * 2.2;
    g.strokeStyle = ne;
    g.lineWidth = u * 0.95;
    tr(Pt);
    g.stroke();
    if (J.modo !== 'pasa') {
      tr(P);
      g.stroke();
    }
    g.shadowBlur = 0;
    g.strokeStyle = '#ffffffd0';
    g.lineWidth = u * 0.32;
    tr(Pt);
    g.stroke();
    if (J.modo !== 'pasa') {
      tr(P);
      g.stroke();
      if (J.modo === 'juega' && !J.cu) {
        const r = ruta();
        if (r) {
          g.setLineDash([u * 1.5, u * 1.8]);
          g.lineDashOffset = -J.t * u * 9;
          g.strokeStyle = '#ffffff70';
          g.lineWidth = u * 0.45;
          g.beginPath();
          g.moveTo(X(r.x), Y(r.y));
          g.lineTo(X(r.x + r.dx * r.m), Y(r.y + r.dy * r.m));
          g.stroke();
          g.setLineDash([]);
        }
      }
      let [x, y] = yo();
      if (J.cu) {
        const c = J.cu;
        x = c.x + c.dx * c.l;
        y = c.y + c.dy * c.l;
        g.shadowColor = '#ffd84d';
        g.shadowBlur = u * 2;
        g.strokeStyle = '#ffd84d';
        g.lineWidth = u * 1.1;
        g.beginPath();
        g.moveTo(X(c.x), Y(c.y));
        g.lineTo(X(x), Y(y));
        g.stroke();
        g.shadowBlur = 0;
        g.strokeStyle = '#fff';
        g.lineWidth = u * 0.4;
        g.stroke();
      }
      for (const o of B) {
        o.c.forEach((c, i) => {
          g.globalAlpha = (1 - i / 9) * 0.35;
          g.fillStyle = '#ff4f7e';
          g.beginPath();
          g.arc(X(c[0]), Y(c[1]), u * AJ.r * (1 - i * 0.08), 0, 7);
          g.fill();
        });
        g.globalAlpha = 1;
        g.shadowColor = J.quieta > 0 ? '#bfeaff' : '#ff4f7e';
        g.shadowBlur = u * 2.5;
        bola(
          g,
          X(o.x),
          Y(o.y),
          u * AJ.r * 1.15,
          ...(J.quieta > 0 ? ['#fff', '#c9f1ff', '#6cc3ea'] : ['#ffd0dc', '#ff4f7e', '#b3123f']),
        );
        g.shadowBlur = 0;
        for (const s of [-1, 1]) {
          g.fillStyle = '#fff';
          g.beginPath();
          g.arc(X(o.x + s * 0.8), Y(o.y - 0.2), u * 0.62, 0, 7);
          g.fill();
          g.fillStyle = '#1b2433';
          g.beginPath();
          g.arc(X(o.x + s * 0.8), Y(o.y - 0.1), u * 0.32, 0, 7);
          g.fill();
        }
      }
      const e = u * 13;
      g.shadowColor = '#fff';
      g.shadowBlur = u * 1.5;
      g.drawImage(S['o' + datos.k], X(x) - e / 2, Y(y) - e * 0.56, e, e);
      g.shadowBlur = 0;
      if (J.modo === 'muere' && J.falla) {
        g.strokeStyle = '#ff3b30';
        g.lineWidth = u * 0.9;
        g.beginPath();
        g.arc(X(J.falla[0]), Y(J.falla[1]), u * (5 + Math.sin(J.t * 18) * 0.6), 0, 7);
        g.stroke();
      }
    }
    for (const p of par) {
      g.globalAlpha = Math.min(1, p.t * 3);
      g.fillStyle = p.c;
      g.beginPath();
      g.arc(X(p.x), Y(p.y), u * 0.6, 0, 7);
      g.fill();
    }
    g.globalAlpha = 1;
    corazones(J.vida, AJ.corazones);
    if (J.modo === 'pasa' && J.gana > 0.3) {
      const f = Math.min(W * 0.13, H * 0.13),
        k = Math.min(1, (J.gana - 0.3) * 4);
      g.setTransform(1, 0, 0, 1, 0, 0);
      g.font = `700 ${f * k}px Fredoka`;
      g.textAlign = 'center';
      g.lineWidth = f * 0.2;
      g.strokeStyle = '#1B3A4B';
      const s = J.nom + '!',
        a = LANG === 'es' ? '¡' + s[0].toUpperCase() + s.slice(1) : s[0].toUpperCase() + s.slice(1),
        y = Math.min(H - f * 0.35, Y(77) + f * 1.05);
      g.strokeText(a, W / 2, y);
      g.fillStyle = '#ffd84d';
      g.fillText(a, W / 2, y);
    }
    pintaLetreros();
  }
  let hA = '';
  function pintaHud() {
    const p = J.modo === 'pasa' ? 100 : Math.min(100, (J.ll / AJ.meta(nivel)) * 100),
      s = (p | 0) + '|' + datos.s + nivel;
    if (s === hA) return;
    hA = s;
    $('barra').style.width = p + '%';
    $('mon').textContent = datos.s;
    $('lugar').textContent = nivel;
    $('luego').textContent = nivel + 1;
  }
  const toca = () => corta(),
    suelta = () => {},
    desliza = () => {},
    tecla = (k) => {
      if (k === 'ArrowLeft' || k === 'ArrowRight') {
        J.dir *= -1;
        nota(520, 0.05, 0.06);
        return true;
      }
      if (k === ' ' || k === 'Enter' || k === 'ArrowUp' || k === 'ArrowDown') {
        corta();
        return true;
      }
    };
  const PRUEBA = {
    ruta,
    get B() {
      return B;
    },
    get P() {
      return P;
    },
    FIG,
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
  return {
    T,
    AJ,
    J,
    actualiza,
    pinta,
    pintaHud,
    arranca,
    portrait: portrait(),
    key(k, e) {
      if (e.repeat) return;
      audio();
      if (tecla(k)) e.preventDefault();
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
