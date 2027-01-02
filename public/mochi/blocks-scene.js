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
  ESC,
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
  const { AMIGOS, dice, clear, guarda, subeNivel, parada, gana1, letreros, pintaLetreros, portrait, corazones } = friends;
  const { dif, sabor, nomS } = difficulty;
  let W,
    H,
    D,
    nivel = 1;
  const T = {
    es: {
      w: ['Campo', 'Playa', 'Nieve', 'Dulces', 'Ciudad'],
      d: ['Fácil', 'Medio', 'Difícil', 'Muy difícil', 'Experto'],
      vuelta: 'Vuelta',
      v: 'Volver',
      mic: 'Jugar con mi voz',
      mic1: 'Mochi te escucha',
      sig: '¡Seguir!',
      seguirya: '¡Seguir!',
      otra: 'Otra vez',
      mapa: 'Mapa',
      seguir: 'Jugar nivel',
      niv: 'Nivel',
      gana: '¡Lo lograste!',
      parada: '¡Qué lejos llegaste!',
      llegas: 'Ya estás en el nivel #',
      cambia: 'Cambiar amigo',
      elige: '¿Con quién juegas?',
      listo: '¡Listo!',
      pum: '¡PUM!',
      casi: '¡Casi!',
      ya: '¡Pum!',
      como: 'Mueve la tabla con el dedo',
      uy: '¡Uy!',
      sigue: 'Sigue donde ibas',
      hola: '¡Gracias!',
      jefe: '¡Lo venciste!',
      genial: '¡Genial!',
      increi: '¡Increíble!',
      xtres: '¡Más pelotas!',
      xlarga: '¡Tabla larga!',
      xfuego: '¡Pelota de fuego!',
      xrayo: '¡Rayos!',
      xred: '¡Red!',
      ximan: '¡Imán!',
    },
    en: {
      w: ['Farm', 'Beach', 'Snow', 'Candy', 'City'],
      d: ['Easy', 'Medium', 'Hard', 'Very hard', 'Expert'],
      vuelta: 'Lap',
      v: 'Back',
      mic: 'Play with my voice',
      mic1: 'Mochi is listening',
      sig: 'Keep going!',
      seguirya: 'Keep going!',
      otra: 'Again',
      mapa: 'Map',
      seguir: 'Play level',
      niv: 'Level',
      gana: 'You did it!',
      parada: 'Look how far you got!',
      llegas: 'You are on level #',
      cambia: 'Change friend',
      elige: 'Who are you playing with?',
      listo: 'Done!',
      pum: 'CRASH!',
      casi: 'So close!',
      ya: 'Boom!',
      como: 'Move the paddle with your finger',
      uy: 'Oops!',
      sigue: 'Keep going from here',
      hola: 'Thank you!',
      jefe: 'You beat it!',
      genial: 'Great!',
      increi: 'Amazing!',
      xtres: 'More balls!',
      xlarga: 'Long paddle!',
      xfuego: 'Fireball!',
      xrayo: 'Lasers!',
      xred: 'Safety net!',
      ximan: 'Magnet!',
    },
  }[LANG];
  const AJ = {
    porMundo: 4,
    get niveles() {
      return Math.ceil((datos.n + 80) / 20) * 20;
    },
    vel: (n) => 7.2 + 4.3 * (1 - Math.exp(-dif(n) / 34)),
    tabla: (n) => Math.max(2, 2.9 - dif(n) * 0.016),
    r: 0.25,
    corazones: 3,
    vozCada: 22,
    paradaCada: 5,
  };
  const SAB = [
      [3, '¡Lluvia de regalos!', 'Gift rain!', { re: 3 }],
      [3, '¡Bloques duros!', 'Tough bricks!', { du: 0.4 }],
      [4, '¡Cadena de bombas!', 'Bomb chain!', { bo: 0.14 }],
      [6, '¡Rescata al pingüino!', 'Rescue the penguin!', { pi: 3 }],
      [7, '¡Bloques bailarines!', 'Dancing bricks!', { mu: 1 }],
      [8, '¡Dos pelotas!', 'Two balls!', { pe: 2 }],
      [9, '¡Muro de acero!', 'Steel wall!', { ac: 1 }],
    ],
    GRAN = { du: 0.35, bo: 0.06, re: 1, mas: 1 };

  difficulty.configure(SAB, GRAN);
  let pending = [];
  function schedule(fn, ms) {
    pending.push({ fn, delay: ms / 1000 });
  }
  const TI = (n) => ORDEN[(((n - 1) / AJ.porMundo) | 0) % 5];
  let cielo = null,
    cieloN = 0;
  function paisaje() {
    const w = TI(nivel);
    if (cielo && cielo.width === W && cielo.height === H && cieloN === w) return cielo;
    cieloN = w;
    const m = M[w],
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
    x.ellipse(W * 0.2, H * 1.02, W * 0.62, H * 0.32, 0, 0, 7);
    x.fill();
    x.beginPath();
    x.ellipse(W * 0.85, H * 1.04, W * 0.6, H * 0.38, 0, 0, 7);
    x.fill();
    x.fillStyle = m.a;
    x.beginPath();
    x.ellipse(W * 0.5, H * 1.18, W * 0.9, H * 0.36, 0, 0, 7);
    x.fill();
    return (cielo = c);
  }
  let par = [];
  const chispa = (x, y, c, n = 10, v = 260) => {
    if (par.length > 240) n = Math.min(n, 3);
    if (par.length > 420) return;
    for (let i = 0; i < n; i++) {
      const a = Math.random() * 6.283,
        q = (v * 0.3 + Math.random() * v) * D;
      par.push({
        x,
        y,
        vx: Math.cos(a) * q,
        vy: Math.sin(a) * q - v * 0.4 * D,
        t: 0.5 + Math.random() * 0.3,
        c: Array.isArray(c) ? c[i % c.length] : c,
        r: (3 + Math.random() * 4) * D,
      });
    }
  };
  function pintaPar(dt) {
    for (const p of par) {
      p.t -= dt;
      p.x += p.vx * dt;
      p.y += p.vy * dt;
      p.vy += 900 * D * dt;
      g.globalAlpha = Math.max(0, Math.min(1, p.t * 3));
      g.fillStyle = p.c;
      g.beginPath();
      g.arc(p.x, p.y, p.r, 0, 7);
      g.fill();
    }
    g.globalAlpha = 1;
    par = par.filter((p) => p.t > 0);
  }

  const CL = [
    ['#ff9aa6', '#f0435a', '#a81c33'],
    ['#ffc48a', '#ff8a24', '#b95200'],
    ['#ffeb94', '#ffc91f', '#c48d00'],
    ['#a9eda0', '#3dbb55', '#1d7434'],
    ['#9ed2ff', '#3b8ef0', '#1b55a6'],
    ['#d9bfff', '#9158e6', '#55259c'],
    ['#ffc6e4', '#ff6fb6', '#b92d76'],
  ];
  const lad = (x, c, o = 0) => {
    x.fillStyle = c[2];
    rr(x, 2, 6, 116, 60, 15);
    x.fill();
    x.fillStyle = gr(x, 0, 2, 0, 58, c[0], c[1], c[1]);
    rr(x, 2, 2, 116, 57, 15);
    x.fill();
    x.fillStyle = '#ffffff85';
    rr(x, 13, 8, 94, 9, 5);
    x.fill();
    if (!o)
      for (const a of [36, 84]) {
        x.fillStyle = c[2] + '55';
        x.beginPath();
        x.ellipse(a, 37, 15, 9, 0, 0, 7);
        x.fill();
        x.fillStyle = c[0];
        x.beginPath();
        x.ellipse(a, 34, 15, 9, 0, 0, 7);
        x.fill();
      }
  };
  CL.forEach((c, i) => sp('l' + i, 120, 68, (x) => lad(x, c)));
  const GR = ['#eef2f8', '#a9b4c6', '#67738a'];
  sp('l7', 120, 68, (x) => {
    lad(x, GR, 1);
    x.strokeStyle = '#7d89a0';
    x.lineWidth = 4;
    for (const a of [24, 96])
      for (const b of [20, 46]) {
        x.fillStyle = '#7d89a0';
        x.beginPath();
        x.arc(a, b, 4.5, 0, 7);
        x.fill();
      }
  });
  sp('l8', 120, 68, (x) => {
    x.drawImage(S.l7, 0, 0);
    x.strokeStyle = '#4f5b72';
    x.lineWidth = 5;
    x.beginPath();
    x.moveTo(30, 4);
    x.lineTo(50, 26);
    x.lineTo(40, 42);
    x.lineTo(62, 60);
    x.moveTo(50, 26);
    x.lineTo(84, 18);
    x.moveTo(84, 18);
    x.lineTo(104, 40);
    x.stroke();
  });
  sp('l9', 120, 68, (x) => {
    lad(x, ['#5d6780', '#343c52', '#181d2c'], 1);
    x.fillStyle = '#ffcf3a';
    for (let i = 0; i < 4; i++) {
      x.beginPath();
      x.moveTo(12 + i * 28, 56);
      x.lineTo(26 + i * 28, 56);
      x.lineTo(40 + i * 28, 22);
      x.lineTo(26 + i * 28, 22);
      x.fill();
    }
  });
  sp('l10', 120, 68, (x) => {
    lad(x, ['#5b6177', '#2b3044', '#12151f'], 1);
    x.fillStyle = '#ff6a3c';
    x.beginPath();
    for (let i = 0; i < 16; i++) {
      const a = (i * Math.PI) / 8,
        r = i % 2 ? 12 : 25;
      x.lineTo(60 + Math.cos(a) * r * 1.3, 33 + Math.sin(a) * r);
    }
    x.fill();
    x.fillStyle = '#ffe27a';
    x.beginPath();
    x.ellipse(60, 33, 12, 9, 0, 0, 7);
    x.fill();
  });
  sp('l11', 120, 68, (x) => {
    lad(x, CL[2], 1);
    x.fillStyle = '#e5383b';
    x.fillRect(50, 2, 20, 57);
    x.fillRect(2, 24, 116, 13);
    x.beginPath();
    x.ellipse(46, 16, 15, 9, 0.5, 0, 7);
    x.ellipse(74, 16, 15, 9, -0.5, 0, 7);
    x.fill();
    x.fillStyle = '#ff8a8a';
    x.beginPath();
    x.arc(60, 18, 7, 0, 7);
    x.fill();
  });
  sp('l12', 120, 68, (x) => {
    lad(x, ['#f3fcff', '#aee2fb', '#5aa9d6'], 1);
    x.save();
    rr(x, 2, 2, 116, 57, 15);
    x.clip();
    x.drawImage(S.o10, 20, -12, 80, 80);
    x.restore();
    x.strokeStyle = '#ffffffd0';
    x.lineWidth = 5;
    rr(x, 5, 5, 110, 51, 13);
    x.stroke();
  });
  /* premios que caen: cada uno con su dibujo */
  const PR = ['tres', 'larga', 'fuego', 'rayo', 'red', 'iman'],
    PC_ = [
      ['#9ed2ff', '#3b8ef0', '#1b55a6'],
      ['#a9eda0', '#3dbb55', '#1d7434'],
      ['#ffc48a', '#ff6a24', '#b93a00'],
      ['#ffeb94', '#ffc91f', '#c48d00'],
      ['#d9bfff', '#9158e6', '#55259c'],
      ['#ffc6e4', '#ff6fb6', '#b92d76'],
    ];
  PR.forEach((k, i) =>
    sp('p_' + k, 110, 110, (x) => {
      bola(x, 55, 57, 46, ...PC_[i]);
      x.strokeStyle = '#fff';
      x.lineWidth = 6;
      x.beginPath();
      x.arc(55, 57, 46, 0, 7);
      x.stroke();
      x.fillStyle = x.strokeStyle = '#fff';
      x.lineWidth = 9;
      if (i === 0)
        for (const [a, b] of [
          [55, 38],
          [36, 70],
          [74, 70],
        ]) {
          x.beginPath();
          x.arc(a, b, 13, 0, 7);
          x.fill();
        }
      if (i === 1) {
        x.beginPath();
        x.moveTo(24, 57);
        x.lineTo(86, 57);
        x.moveTo(36, 44);
        x.lineTo(23, 57);
        x.lineTo(36, 70);
        x.moveTo(74, 44);
        x.lineTo(87, 57);
        x.lineTo(74, 70);
        x.stroke();
      }
      if (i === 2) {
        x.beginPath();
        x.moveTo(55, 22);
        x.bezierCurveTo(88, 50, 86, 88, 55, 90);
        x.bezierCurveTo(24, 88, 26, 60, 42, 48);
        x.bezierCurveTo(44, 58, 52, 54, 55, 22);
        x.fill();
      }
      if (i === 3) {
        x.beginPath();
        x.moveTo(62, 22);
        x.lineTo(32, 62);
        x.lineTo(52, 62);
        x.lineTo(46, 92);
        x.lineTo(80, 48);
        x.lineTo(58, 48);
        x.fill();
      }
      if (i === 4) {
        x.lineWidth = 6;
        for (let q = 0; q < 4; q++) {
          x.beginPath();
          x.moveTo(28 + q * 18, 38);
          x.lineTo(28 + q * 18, 78);
          x.moveTo(26, 40 + q * 12);
          x.lineTo(84, 40 + q * 12);
          x.stroke();
        }
      }
      if (i === 5) {
        x.lineWidth = 13;
        x.beginPath();
        x.arc(55, 56, 20, Math.PI, 0);
        x.moveTo(35, 56);
        x.lineTo(35, 78);
        x.moveTo(75, 56);
        x.lineTo(75, 78);
        x.stroke();
      }
    }),
  );
  /* ============ DIBUJOS DE LADRILLO: cada número es un color ============ */
  const FIG = [
    '..11...11..|.1111.1111.|11111111111|11111111111|.111111111.|..1111111..|...11111...|....111....|.....1.....',
    '.....3.....|....333....|....333....|33333333333|.333333333.|..3333333..|..3333333..|.333...333.|.33.....33.',
    '......55...|..555555.5.|.55555555.5|5577555555.|55555555555|5555555555.|.55555555.5|..555555.5.|......55...',
    '...77.77...|..7777777..|.777333777.|.773333377.|.777333777.|..7777777..|...77477...|..4.444.4..|...44444...',
    '.....1.....|....111....|...44444...|...45554...|...44444...|..1444441..|.114444411.|....222....|.....3.....',
    '.....1.....|...11111...|..1111111..|.111111111.|11111111111|.333333333.|.335533553.|.333332233.|.333332233.',
    '..3.....3..|.333.3.333.|33333333333|31333733313|33333333333|.222222222.',
    '66.......66|6666...6666|66766.66766|.666646666.|...66466...|.776646677.|7766.4.6677|.77.....77.',
    '..3333333..|.333333333.|33.33333.33|33333333333|33133333133|333111113 33|.333333333.|..3333333..'.replace(
      ' ',
      '',
    ),
    '.....5.....|....555....|...55555...|..5555555..|.555555555.|..5555555..|...55555...|....555....|.....5.....',
    '...11111...|.111171111.|11711111711|11111711111|...33333...|...33433...|...33333...|...33333...',
    '2.........2|22.......22|222.222.222|.222222222.|.224222422.|.222222222.|.2227772222|..2222222..',
    '.....4.....|....444....|...44144...|....444....|...44444...|..4414444..|...44444...|..4444444..|.....2.....',
    '5.5.5.5.5.5|.6.6.6.6.6.|7.7.7.7.7.7|.1.1.1.1.1.|2.2.2.2.2.2|.3.3.3.3.3.',
  ];
  /* niveles sin fin: uno de cada dos es un dibujo; el resto son formas parejas de los dos lados */
  function crea(N) {
    const n = dif(N),
      s = sabor(N),
      R = azar(N * 6151 + 41),
      L = { n: N, b: [], C: 11, jefe: N % 10 === 0 };
    let fi = [];
    if (N % 2 === 1 || N < 3) {
      const f = (
          N === 1
            ? '...11111...|..3333333..|...44444...|....555....'
            : N === 2
              ? '....333....|...11111...|..1555551..|..1555551..|...44444...'
              : FIG[((N >> 1) * 5 + N) % FIG.length]
        ).split('|'),
        gi = R() < 0.35 && N > 6 ? 1 + ((R() * 6) | 0) : 0;
      fi = f.map((r) => [...r].slice(0, 11).map((c) => (c === '.' ? 0 : ((+c - 1 + gi) % 7) + 1)));
    } else {
      const F = Math.min(9, 4 + Math.round(n * 0.09) + (s.mas || 0)),
        t = (R() * 6) | 0,
        a = (R() * 7) | 0,
        hu = 0.1 + R() * 0.14;
      for (let y = 0; y < F; y++) {
        const r = Array(11).fill(0);
        for (let x = 0; x <= 5; x++) {
          let v = 1;
          if (t === 0) v = (x + y) % 3 ? 1 : 0;
          if (t === 1) v = x % 3 === 2 ? 0 : 1;
          if (t === 2) v = x >= 5 - y ? 1 : 0;
          if (t === 3) v = Math.max(Math.abs(5 - x), Math.abs((F - 1) / 2 - y) * 1.3) % 2 < 1.1 ? 1 : 0;
          if (t === 4) v = y % 3 === 2 ? 0 : 1;
          if (R() < hu * 0.6) v = v ? 0 : v;
          if (v) r[x] = r[10 - x] = ((a + (t % 2 ? x : y)) % 7) + 1;
        }
        fi.push(r);
      }
    }
    if (L.jefe) fi = fi.slice(0, 4);
    fi.forEach((r, y) =>
      r.forEach((c, x) => {
        if (!c) return;
        L.b.push({ x: x - 5, y: y * 0.6, c: c - 1, h: 1, t: 'n' });
      }),
    );
    const al = () => L.b[(R() * L.b.length) | 0],
      duros = Math.min(0.55, (s.du || 0) + (N > 4 ? n * 0.0045 : 0));
    for (const b of L.b)
      if (R() < duros) {
        b.t = 'd';
        b.h = 2;
      }
    const po = (k, t) => {
      let g = 0;
      while (k > 0 && g++ < 80) {
        const b = al();
        if (b.t === 'n') {
          b.t = t;
          k--;
        }
      }
    };
    po(Math.round(L.b.length * (s.bo || (N > 5 ? 0.03 : 0))), 'b');
    po(1 + (s.re || 0) + (N > 3 ? 1 : 0), 'r');
    po(s.pi || 0, 'p');
    if (s.ac && N > 8)
      for (const x of [-4, -2, 2, 4]) L.b.push({ x, y: fi.length * 0.6 + 0.7, c: 0, h: 1e9, t: 'a' });
    L.mu = s.mu || (N > 14 && R() < 0.3) ? 1 : 0;
    L.al = fi.length * 0.6;
    L.pe = s.pe || 1;
    L.me = L.b.filter((b) => b.t !== 'a').length;
    return L;
  }
  /* ============ JUEGO ============ */
  const J = {
    modo: 'menu',
    t: 0,
    px: 0,
    tx: 0,
    dir: 0,
    vida: 3,
    muere: 0,
    pasa: 0,
    sac: 0,
    pide: 0,
    ca: 0,
    co: 0,
    la: 0,
    fu: 0,
    ra: 0,
    red: 0,
    im: 0,
    per: 0,
    sl: 0,
  };
  let L = null,
    pel = [],
    cap = [],
    bal = [],
    jefe = null,
    F = { w: 12, h: 12 },
    U = 40,
    X0 = 0,
    Y0 = 0;
  const quedan_ = () => L.b.filter((b) => b.t !== 'a').length + (jefe ? jefe.v : 0);
  const px = (x) => X0 + x * U,
    py = (y) => Y0 + y * U,
    pw = () => AJ.tabla(nivel) * (J.la > 0 ? 1.6 : 1) + (J.ayu || 0) * 0.35;
  function nuevaPel(x, y, a) {
    return { x, y, a, pe: 0, g: 0, tr: [], q: 0 };
  }
  const TOP = 1;
  function sirve(k = 1) {
    pel = [];
    for (let i = 0; i < k; i++) pel.push({ ...nuevaPel(J.px, F.h - 1.3, 0), pe: 1, of: (i - (k - 1) / 2) * 0.7 });
    J.sal = 1.1;
  }
  function empieza() {
    pending = [];
    L = crea(nivel);
    jefe = L.jefe ? { x: 0, y: L.al + 2.2, v: 8 + Math.min(22, (nivel * 0.5) | 0), m: 0, g: 0, t: 0 } : null;
    if (jefe) jefe.m = jefe.v;
    L.tot = L.me + (jefe ? jefe.m : 0);
    Object.assign(J, {
      modo: 'juega',
      px: 0,
      tx: 0,
      co: 0,
      la: 0,
      fu: 0,
      ra: 0,
      red: 0,
      im: 0,
      pide: 0,
      ca: 0,
      ayu: 0,
      sl: 0,
      entra: 0.6,
    });
    cap = [];
    bal = [];
    par = [];
    talla();
    sirve(L.pe);
  }
  function arranca(n) {
    session.reset();
    nivel = n;
    Object.assign(J, { vida: AJ.corazones, per: 0, muere: 0, pasa: 0, sac: 0 });
    clear();
    empieza();
    dice({ s: T.niv + ' ' + n, b: n < 3 ? T.como : nomS(n), t: 1.5, g: 0.85 });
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
  const lanza = () => {
    for (const p of pel)
      if (p.pe) {
        p.pe = 0;
        p.a = -Math.PI / 2 + (p.of || 0) * 0.5 + (Math.random() - 0.5) * 0.5;
        son.salto();
      }
  };
  const vel = () => AJ.vel(nivel) * (1 + Math.min(0.22, J.sl * 0.004)) * (J.ayu ? 0.9 : 1);
  /* romper: nota que sube con cada golpe seguido, y las bombas encadenan */
  function rompe(b, fz) {
    if (b.t === 'a' && !fz) {
      nota(1200, 0.05, 0.08, 'square');
      b.te = 0.12;
      return;
    }
    if (!L.b.includes(b)) return;
    b.h -= fz ? 9 : 1;
    b.te = 0.15;
    if (b.h > 0 && b.h < 99) {
      nota(300, 0.08, 0.14, 'square');
      chispa(px(b.x), py(b.y + TOP), GR[0], 4, 160);
      return;
    }
    L.b.splice(L.b.indexOf(b), 1);
    J.co++;
    nota(ESC[Math.min(ESC.length - 1, (J.co - 1) % 10)] * (J.co > 10 ? 1 : 0.5) || 440, 0.12, 0.16, 'triangle');
    chispa(px(b.x), py(b.y + TOP), b.t === 'd' ? GR[1] : [CL[b.c][1], CL[b.c][0]], 7, 230);
    if (J.co % 4 === 0) gana1();
    if (J.co % 12 === 0) {
      gana1(3);
      dice({ s: J.co % 24 ? T.genial : T.increi, b: 'x' + J.co, t: 0.8, g: 0.55, c: '#ffd84d' });
    }
    if (b.t === 'b') {
      son.golpe();
      J.sac = 0.25;
      chispa(px(b.x), py(b.y + TOP), ['#ffe27a', '#ff6a3c', '#fff'], 26, 420);
      for (const o of [...L.b])
        if (o !== b && Math.abs(o.x - b.x) < 1.6 && Math.abs(o.y - b.y) < 1.1 && o.t !== 'a')
          schedule(() => J.modo === 'juega' && rompe(o, 1), 90);
    }
    if (b.t === 'p') {
      gana1(5);
      dice({ s: T.hola, t: 1.2, g: 0.55, c: '#7ee0ff', im: 'o10' });
      son.turbo && son.turbo();
    }
    if (b.t === 'r' || Math.random() < 0.085)
      cap.push({ x: b.x, y: b.y + TOP, k: PR[(Math.random() * PR.length) | 0], t: 0 });
    if (++J.ca >= AJ.vozCada && !J.pide && L.b.length > 6) {
      J.ca = 0;
      J.pide = session.mic ? 2.6 : 1.2;
      session.oye = !!session.mic;
      $('pide').classList.add('on');
    }
  }
  function premio(k) {
    gana1(2);
    son.turbo && son.turbo();
    dice({ s: T['x' + k], t: 0.9, g: 0.55, c: '#8be28a' });
    if (k === 'tres') {
      for (const p of [...pel])
        if (pel.length < 14 && !p.pe) for (const d of [-0.45, 0.45]) pel.push({ ...nuevaPel(p.x, p.y, p.a + d) });
      if (pel.every((p) => p.pe)) lanza();
    }
    if (k === 'larga') J.la = 12;
    if (k === 'fuego') J.fu = 7;
    if (k === 'rayo') J.ra = 8;
    if (k === 'red') J.red = 2;
    if (k === 'iman') J.im = 12;
  }
  function golpeJefe() {
    if (!jefe) return;
    jefe.v--;
    jefe.g = 0.2;
    J.co++;
    son.golpe();
    nota(200 + jefe.v * 8, 0.12, 0.2, 'square');
    chispa(px(jefe.x), py(jefe.y), ['#ff9a8a', '#ffd84d'], 10);
    if (jefe.v <= 0) {
      const j = jefe;
      jefe = null;
      J.sac = 0.5;
      gana1(15);
      chispa(px(j.x), py(j.y), ['#ffd84d', '#ff6a3c', '#fff', '#8be28a'], 60, 620);
      dice({ s: T.jefe, b: '+15', t: 1.5, g: 0.8, c: '#ffd84d' });
      for (const b of [...L.b])
        if (b.t !== 'a') schedule(() => J.modo === 'juega' && rompe(b, 1), Math.random() * 700);
    }
  }
  function mueve1(p, dt) {
    const v = vel();
    let vx = Math.cos(p.a) * v,
      vy = Math.sin(p.a) * v;
    if (Math.abs(vy) < v * 0.3) {
      vy = (vy < 0 ? -1 : 1) * v * 0.3;
      vx = Math.sign(vx || 1) * v * 0.954;
    }
    /* cuando quedan pocos, la pelota los busca sola: se acabó perseguir el último ladrillo */
    const q = quedan_();
    if ((q <= 6 || p.stalled >= 2) && vy < 0 && J.modo === 'juega') {
      let m = 1e9,
        o = null;
      for (const b of L.b)
        if (b.t !== 'a') {
          const d = Math.hypot(b.x - p.x, b.y + TOP - p.y);
          if (d < m) {
            m = d;
            o = { x: b.x + (L.mu ? J.ba : 0), y: b.y + TOP };
          }
        }
      if (jefe) o = jefe;
      if (o) {
        const t = Math.atan2(o.y - p.y, o.x - p.x);
        let d = t - Math.atan2(vy, vx);
        d = Math.atan2(Math.sin(d), Math.cos(d));
        const turn = (q <= 6 ? 5 : 2.5) * dt;
        const a = Math.atan2(vy, vx) + Math.max(-turn, Math.min(turn, d));
        vx = Math.cos(a) * v;
        vy = Math.sin(a) * v;
      }
    }
    const R_ = AJ.r,
      hw = F.w / 2;
    p.x += vx * dt;
    p.y += vy * dt;
    if (p.x < -hw + R_) {
      p.x = -hw + R_;
      vx = Math.abs(vx);
      nota(260, 0.03, 0.05);
    }
    if (p.x > hw - R_) {
      p.x = hw - R_;
      vx = -Math.abs(vx);
      nota(260, 0.03, 0.05);
    }
    if (p.y < R_) {
      p.y = R_;
      vy = Math.abs(vy);
    }
    const ba = L.mu ? J.ba : 0;
    for (const b of L.b) {
      const dx = p.x - b.x - ba,
        dy = p.y - b.y - TOP,
        ax = Math.abs(dx) - 0.49 - R_ * 0.8,
        ay = Math.abs(dy) - 0.27 - R_ * 0.8;
      if (ax < 0 && ay < 0) {
        if (!(J.fu > 0 && b.t !== 'a')) {
          if (ax > ay) {
            vx = Math.sign(dx) * Math.abs(vx);
            p.x = b.x + ba + Math.sign(dx) * (0.5 + R_ * 0.8);
          } else {
            vy = Math.sign(dy) * Math.abs(vy);
            p.y = b.y + TOP + Math.sign(dy) * (0.28 + R_ * 0.8);
          }
        }
        if (b.t !== 'a') p.stalled = 0;
        p.te = 0.1;
        rompe(b, J.fu > 0);
        break;
      }
    }
    if (jefe) {
      const dx = p.x - jefe.x,
        dy = p.y - jefe.y,
        d = Math.hypot(dx, dy);
      if (d < 1.25 + R_) {
        const a = Math.atan2(dy, dx),
          n = vx * Math.cos(a) + vy * Math.sin(a);
        if (n < 0) {
          vx -= 2 * n * Math.cos(a);
          vy -= 2 * n * Math.sin(a);
        }
        p.x = jefe.x + Math.cos(a) * (1.26 + R_);
        p.y = jefe.y + Math.sin(a) * (1.26 + R_);
        golpeJefe();
      }
    }
    const w = pw(),
      ty = F.h - 1;
    if (vy > 0 && p.y + R_ > ty && p.y < ty + 0.35 && Math.abs(p.x - J.px) < w / 2 + R_ * 0.9) {
      const k = Math.max(-1, Math.min(1, (p.x - J.px) / (w / 2)));
      p.y = ty - R_;
      // Two consecutive empty returns can otherwise repeat the same vertical path indefinitely.
      p.stalled = (p.stalled || 0) + 1;
      const a = -Math.PI / 2 + k * 1.02;
      vx = Math.cos(a) * v;
      vy = Math.sin(a) * v;
      J.co = 0;
      J.sl++;
      J.gt = 0.14;
      nota(392, 0.07, 0.14, 'triangle');
      chispa(px(p.x), py(ty), '#ffffffc0', 3, 120);
    } else if (J.red > 0 && vy > 0 && p.y + R_ > F.h - 0.25) {
      p.y = F.h - 0.25 - R_;
      vy = -Math.abs(vy);
      J.red--;
      son.muelle && son.muelle();
      chispa(px(p.x), py(F.h - 0.2), '#c9a6ff', 14);
    }
    p.a = Math.atan2(vy, vx);
    p.q += vx * dt * 1.4;
    return p.y < F.h + 0.6;
  }
  function actualiza(dt) {
    for (const task of pending) task.delay -= dt;
    const due = pending.filter((task) => task.delay <= 0);
    pending = pending.filter((task) => task.delay > 0);
    for (const task of due) task.fn();
    J.t += dt;
    musica();
    letreros(dt);
    for (const k of ['sac', 'la', 'fu', 'ra', 'im', 'gt', 'entra']) J[k] = Math.max(0, (J[k] || 0) - dt);
    J.ba = Math.sin(J.t * 0.9) * Math.min(1.2, (F.w - 11.2) / 2);
    if (J.pide > 0) {
      J.pide -= dt;
      const v = escucha(dt);
      if (v || J.pide <= 0) {
        J.pide = 0;
        session.oye = false;
        $('pide').classList.remove('on');
        if (v || Math.random() < 0.5) {
          const k = v ? 7 : 3,
            q = L.b
              .filter((b) => b.t !== 'a')
              .sort(() => Math.random() - 0.5)
              .slice(0, k);
          q.forEach((b, i) =>
            schedule(() => {
              if (J.modo === 'juega') {
                J.zap = { x: b.x, y: b.y + TOP, t: 0.18 };
                rompe(b, 1);
              }
            }, i * 90),
          );
          if (v) dice({ s: T.pum, t: 1, g: 0.8, c: '#ffd84d' });
        }
      }
    } else escucha(dt);
    if (J.zap) (J.zap.t -= dt) < 0 && (J.zap = 0);
    const mx = F.w / 2 - pw() / 2;
    if (J.dir) J.tx = Math.max(-mx, Math.min(mx, J.tx + J.dir * dt * 15));
    J.tx = Math.max(-mx, Math.min(mx, J.tx));
    const ax = J.px;
    J.px += (J.tx - J.px) * Math.min(1, dt * 26);
    J.vx = (J.px - ax) / dt;
    for (const b of L.b) if (b.te > 0) b.te -= dt;
    if (J.modo === 'muere') {
      if ((J.muere -= dt) <= 0) {
        J.modo = 'juega';
        J.vida = AJ.corazones;
        J.ayu = Math.min(3, (J.ayu || 0) + 1);
        J.red = 2;
        J.la = 10;
        sirve(1);
      }
      pintaHud();
      return;
    }
    if (J.modo === 'juega' && !J.entra) {
      if (pel.some((p) => p.pe)) {
        for (const p of pel)
          if (p.pe) {
            p.x = J.px + p.of;
            p.y = F.h - 1 - AJ.r;
          }
        if ((J.sal -= dt) <= 0) lanza();
      }
      if (jefe) {
        const j = jefe;
        j.t += dt;
        j.g = Math.max(0, j.g - dt);
        j.x = Math.sin(j.t * (0.7 + nivel * 0.004)) * (F.w / 2 - 1.7);
        j.y = L.al + 2.3 + Math.sin(j.t * 1.7) * 0.4;
      }
      J.ac = Math.min(0.05, (J.ac || 0) + dt);
      while (J.ac >= 1 / 180) {
        J.ac -= 1 / 180;
        for (let i = pel.length - 1; i >= 0; i--) {
          const p = pel[i];
          if (!p.pe && !mueve1(p, 1 / 180)) pel.splice(i, 1);
        }
      }
      for (const p of pel) {
        p.tr.push([p.x, p.y]);
        if (p.tr.length > (J.fu > 0 ? 16 : 9)) p.tr.shift();
      }
      for (const c of cap) {
        c.t += dt;
        c.y += dt * (3 + (J.im > 0 && 0));
        if (J.im > 0 || J.ayu) c.x += (J.px - c.x) * Math.min(1, dt * (J.im > 0 ? 4 : 1));
        if (c.y > F.h - 1.25 && c.y < F.h - 0.4 && Math.abs(c.x - J.px) < pw() / 2 + 0.45) {
          c.no = 1;
          premio(c.k);
        }
      }
      cap = cap.filter((c) => !c.no && c.y < F.h + 1);
      if (J.im > 0)
        for (const p of pel)
          if (!p.pe && Math.sin(p.a) > 0 && p.y > F.h * 0.5) {
            const d = J.px - p.x;
            p.x += Math.sign(d) * Math.min(Math.abs(d), dt * 2.6);
          }
      if (J.ra > 0 && (J.rt = (J.rt || 0) - dt) <= 0) {
        J.rt = 0.32;
        for (const s of [-1, 1]) bal.push({ x: J.px + s * pw() * 0.4, y: F.h - 1.3 });
        nota(1100, 0.06, 0.07, 'square', 0, session.mas, 500);
      }
      for (const b of bal) {
        b.y -= dt * 17;
        const o = L.b.find(
          (o) => Math.abs(o.x + (L.mu ? J.ba : 0) - b.x) < 0.55 && Math.abs(o.y + TOP - b.y) < 0.32,
        );
        if (o) {
          b.no = 1;
          rompe(o);
        } else if (jefe && Math.hypot(jefe.x - b.x, jefe.y - b.y) < 1.25) {
          b.no = 1;
          golpeJefe();
        }
      }
      bal = bal.filter((b) => !b.no && b.y > 0);
      if (!pel.length && quedan_() > 0) {
        J.vida--;
        J.per++;
        J.sac = 0.3;
        J.co = 0;
        cap = [];
        son.golpe();
        if (J.vida <= 0) {
          J.modo = 'muere';
          J.muere = 1.7;
          dice({ s: T.casi, b: T.sigue, t: 1.6, g: 0.9, c: '#bfe0ff' });
        } else {
          dice({ s: T.uy, t: 0.8, g: 0.7, c: '#ff9aa6' });
          sirve(1);
        }
      }
      if (quedan_() <= 0) {
        J.modo = 'pasa';
        J.pasa = 2.5;
        J.pide = 0;
        session.oye = false;
        $('pide').classList.remove('on');
        datos.e[nivel] = Math.max(datos.e[nivel] || 0, J.per === 0 ? 3 : J.per < 3 ? 2 : 1);
        gana1(5);
        subeNivel();
      }
    } else if (J.modo === 'pasa') {
      for (const p of pel) if (!p.pe) mueve1(p, dt);
      for (const c of cap) c.y += dt * 3;
      if ((J.pasa -= dt) <= 0) {
        nivel++;
        J.vida = AJ.corazones;
        J.per = 0;
        empieza();
        dice({ s: T.niv + ' ' + nivel, b: nomS(nivel), t: 1.2, g: 0.8 });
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
    const pe = innerWidth < 700,
      ar = (pe ? 120 : 78) * D,
      al = H - ar - (pe ? 26 : 8) * D;
    U = Math.min(W / 11.7, al / (pe ? 10 : 10.6));
    F = { w: Math.min(W / U, 15.5), h: al / U };
    X0 = W / 2;
    Y0 = ar;
  }
  function pinta(dt = 0) {
    if (!L) return;
    g.setTransform(1, 0, 0, 1, 0, 0);
    g.drawImage(paisaje(), 0, 0);
    const sa = calma ? 0 : J.sac * U * 0.5;
    g.translate((Math.random() - 0.5) * sa, (Math.random() - 0.5) * sa);
    const hw = F.w / 2;
    g.fillStyle = '#ffffff38';
    g.beginPath();
    rr(g, px(-hw), py(0), F.w * U, F.h * U + 60, U * 0.25);
    g.fill();
    g.strokeStyle = '#ffffffb0';
    g.lineWidth = U * 0.07;
    g.stroke();
    const ba = L.mu ? J.ba || 0 : 0,
      en = J.entra > 0 ? J.entra / 0.6 : 0;
    for (const b of L.b) {
      const k =
          b.t === 'd'
            ? b.h > 1
              ? 'l7'
              : 'l8'
            : b.t === 'b'
              ? 'l10'
              : b.t === 'r'
                ? 'l11'
                : b.t === 'p'
                  ? 'l12'
                  : b.t === 'a'
                    ? 'l9'
                    : 'l' + b.c,
        z = 1 + (b.te > 0 ? b.te * 0.9 : 0),
        e = en ? Math.max(0, en * 1.6 - 0.6 + (b.x + 5) * 0.05) : 0;
      g.drawImage(
        S[k],
        px(b.x + ba) - U * 0.485 * z,
        py(b.y + TOP) - U * 0.275 * z - e * e * U * 9,
        U * 0.97 * z,
        U * 0.55 * z,
      );
    }
    if (jefe) {
      const j = jefe,
        e = U * 3.2 * (1 + j.g * 0.5),
        x = px(j.x),
        y = py(j.y);
      g.save();
      g.translate(x, y);
      g.rotate(Math.sin(j.t * 5) * 0.08);
      if (j.g > 0) g.filter = 'brightness(1.5)';
      g.drawImage(S.o9, -e / 2, -e * 0.56, e, e);
      g.restore();
      g.fillStyle = '#1B3A4B';
      g.beginPath();
      rr(g, x - U * 1.3, y - U * 1.95, U * 2.6, U * 0.3, 99);
      g.fill();
      g.fillStyle = '#ff5a6e';
      g.beginPath();
      rr(g, x - U * 1.25, y - U * 1.9, U * 2.5 * Math.max(0.08, j.v / j.m), U * 0.2, 99);
      g.fill();
    }
    if (J.zap) {
      g.strokeStyle = '#ffe27a';
      g.lineWidth = U * 0.14;
      g.beginPath();
      let zx = px(J.zap.x),
        zy = py(0);
      g.moveTo(zx, zy);
      while (zy < py(J.zap.y)) {
        zy += U * 0.5;
        g.lineTo(zx + (Math.random() - 0.5) * U * 0.6, Math.min(zy, py(J.zap.y)));
      }
      g.stroke();
    }
    if (J.red > 0) {
      g.strokeStyle = '#9158e6';
      g.lineWidth = U * 0.1;
      g.globalAlpha = 0.6 + 0.3 * Math.sin(J.t * 6);
      g.beginPath();
      for (let x = -hw; x < hw; x += 0.5)
        g.lineTo(px(x), py(F.h - 0.2) + (((x * 2) | 0) % 2 ? U * 0.08 : -U * 0.08));
      g.stroke();
      g.globalAlpha = 1;
    }
    for (const c of cap) {
      const e = U * 1.05 * (1 + Math.sin(c.t * 8) * 0.06);
      g.drawImage(S['p_' + c.k], px(c.x) - e / 2, py(c.y) - e / 2, e, e);
    }
    for (const b of bal) {
      g.fillStyle = '#ffe27a';
      g.beginPath();
      rr(g, px(b.x) - U * 0.06, py(b.y) - U * 0.3, U * 0.12, U * 0.5, 9);
      g.fill();
    }
    const w = pw() * U,
      x = px(J.px),
      y = py(F.h - 1),
      c = AMIGOS[datos.k],
      hh = U * 0.42 * (1 - (J.gt || 0) * 1.5);
    g.fillStyle = '#00000025';
    g.beginPath();
    g.ellipse(x, y + U * 0.62, w * 0.48, U * 0.1, 0, 0, 7);
    g.fill();
    g.fillStyle = c[3];
    g.beginPath();
    rr(g, x - w / 2, y + U * 0.06, w, hh, hh / 2);
    g.fill();
    g.fillStyle = gr(g, 0, y, 0, y + hh, c[1], c[2]);
    g.beginPath();
    rr(g, x - w / 2, y, w, hh * 0.88, hh / 2);
    g.fill();
    g.fillStyle = '#ffffff70';
    g.beginPath();
    rr(g, x - w * 0.42, y + hh * 0.14, w * 0.84, hh * 0.18, 9);
    g.fill();
    if (J.ra > 0)
      for (const s of [-1, 1]) {
        g.fillStyle = '#ffc91f';
        g.fillRect(x + s * w * 0.4 - U * 0.1, y - U * 0.2, U * 0.2, U * 0.3);
      }
    {
      const e = U * 1.15;
      g.save();
      g.translate(x, y + U * 0.3);
      g.rotate(Math.max(-0.2, Math.min(0.2, (J.vx || 0) * 0.008)));
      g.drawImage(S['o' + datos.k], -e / 2, -e * 0.5, e, e);
      g.restore();
    }
    for (const p of pel) {
      p.tr.forEach((q, i) => {
        g.globalAlpha = (i / p.tr.length) * 0.5;
        g.fillStyle = J.fu > 0 ? ['#ff6a24', '#ffc91f'][i % 2] : '#fff';
        g.beginPath();
        g.arc(px(q[0]), py(q[1]), (U * AJ.r * (J.fu > 0 ? 1.2 : 0.8) * i) / p.tr.length, 0, 7);
        g.fill();
      });
      g.globalAlpha = 1;
      bola(
        g,
        px(p.x),
        py(p.y),
        U * AJ.r,
        ...(J.fu > 0 ? ['#fff2b0', '#ff8a24', '#d23a00'] : ['#ffffff', '#ffd75e', '#e09a00']),
      );
      g.strokeStyle = '#ffffffd0';
      g.lineWidth = U * 0.04;
      g.beginPath();
      g.arc(px(p.x), py(p.y), U * AJ.r, 0, 7);
      g.stroke();
    }
    pintaPar(dt);
    corazones(J.vida, AJ.corazones);
    pintaLetreros(py(F.h * 0.58));
  }
  let hA = '';
  function pintaHud() {
    if (!L) return;
    const p = J.modo === 'pasa' ? 100 : (1 - quedan_() / L.tot) * 100,
      s = (p | 0) + '|' + datos.s + nivel;
    if (s === hA) return;
    hA = s;
    $('barra').style.width = p + '%';
    $('mon').textContent = datos.s;
    $('lugar').textContent = nivel;
    $('luego').textContent = nivel + 1;
  }
  /* el dedo manda la tabla desde cualquier parte de la pantalla */
  const sig_ = (e) => {
    if (J.modo === 'juega' || J.modo === 'muere') J.tx = (e.clientX * D - X0) / U;
  };
  cv.addEventListener('pointermove', sig_);
  cv.addEventListener('pointerdown', (e) => {
    if (J.modo === 'juega') {
      audio();
      sig_(e);
      cv.setPointerCapture(e.pointerId);
    }
  });
  addEventListener('keyup', (e) => {
    if (['ArrowLeft', 'ArrowRight'].includes(e.key)) J.dir = 0;
  });
  addEventListener('blur', () => {
    J.dir = 0;
  });
  const PRUEBA = {
    get L() {
      return L;
    },
    get pel() {
      return pel;
    },
    get F() {
      return F;
    },
    get cap() {
      return cap;
    },
    get boss() {
      return jefe;
    },
    crea,
    pw,
    premio,
    quedan_,
  };

  return {
    T,
    AJ,
    J,
    pinta,
    pintaHud,
    arranca,
    actualiza,
    resize: talla,
    portrait: portrait(),
    key(k, e) {
      if (J.modo !== 'juega' && J.modo !== 'muere') return;
      if (k === 'ArrowLeft' || k === 'ArrowRight') {
        J.dir = k === 'ArrowLeft' ? -1 : 1;
        e.preventDefault();
      } else if ([' ', 'Enter', 'ArrowUp'].includes(k) && !e.repeat) {
        e.preventDefault();
        lanza();
      }
    },
    suspend(on) {
      if (on) J.dir = 0;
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
      dice({ s: T.niv + ' ' + nivel, b: nomS(nivel), t: 1.2, g: 0.9 });
      cv.focus({ preventScroll: true });
    },
    test: PRUEBA,
  };
};
