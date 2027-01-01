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
  const {
    AMIGOS,
    dice,
    clear,
    guarda,
    subeNivel,
    parada,
    gana1,
    letreros,
    pintaLetreros,
    portrait,
    corazones,
  } = friends;
  const T = {
    ...friends.T,
    d: [...friends.T.d, ...(LANG === 'es' ? ['Saltos', 'Vuelo', 'Alturas'] : ['Jumps', 'Flight', 'Heights'])],
    ...{
      es: { casi: '¡Casi!', ya: '¡Vuela!', sigue: 'Desde la bandera', plop: '¡PLOP!', alas: '¡A volar!' },
      en: { casi: 'So close!', ya: 'Fly!', sigue: 'Back to the flag', plop: 'SPLASH!', alas: 'Time to fly!' },
    }[LANG],
  };
  const worlds = [
    ...ORDEN.map((i) => M[i]),
    {
      name: LANG === 'es' ? 'Selva' : 'Jungle',
      color: '#007d66',
      c: ['#127368', '#70d9b8', '#ffe993'],
      a: '#83d787', b: '#399563', mon: ['#349f86', '#207967'],
      p: ['helecho', 'hongo'],
    },
    {
      name: LANG === 'es' ? 'Cristales' : 'Crystals',
      color: '#7243b6',
      c: ['#151538', '#363374', '#b083dc'],
      a: '#9277cc', b: '#5b408a', mon: ['#36326b', '#211c49'],
      p: ['cristal', 'geoda'], luz: 1,
    },
    {
      name: LANG === 'es' ? 'Cielo' : 'Sky',
      color: '#be4b56',
      c: ['#356add', '#79cffa', '#ffedc2'],
      a: '#ffe9cf', b: '#ffbc92', mon: ['#bdcafd', '#91b7ef'],
      p: ['globo', 'nube'],
    },
  ];
  const mundo = (n) => Math.floor((n - 1) / AJ.porMundo) % worlds.length;
  const bonus = LANG === 'es'
    ? { flor: '¡Ramo!', mon: '+3', vida: '¡Vida!', vuelo: '¡Alas!', iman: '¡Imán!', escudo: '¡Escudo!', puente: '¡Camino!' }
    : { flor: 'Bouquet!', mon: '+3', vida: 'Life!', vuelo: 'Wings!', iman: 'Magnet!', escudo: 'Shield!', puente: 'Path!' };
  const tintes = { flor: '#ff83b0', mon: '#ffdc53', vida: '#ff6689', vuelo: '#59b2fa', iman: '#be7cef', escudo: '#56e1cf', puente: '#8de063' };
  const { dif, sabor, nomS } = difficulty;
  const AJ = {
    porMundo: 4,
    get niveles() {
      const vuelta = worlds.length * this.porMundo;
      return Math.ceil((datos.n + 80) / vuelta) * vuelta;
    },
    vel: 6,
    acel: 34,
    g: 46,
    gs: 33,
    salta: 15.4,
    corazones: 3,
    florEspera: 0.85,
    florAlcance: 4.4,
    vozCada: 18,
    vueloS: 4,
    vueloVozS: 8,
    paradaCada: 5,
    trozos: (n) => 9 + Math.min(14, Math.floor(n * 0.7)),
    bichos: (n) => Math.min(0.85, 0.3 + n * 0.03),
    rapido: (n) => 1.1 + Math.min(1.5, n * 0.04),
  };
  const SAB = [
      [3, '¡Saltos largos!', 'Long jumps!', { op: ['hueco'] }],
      [3, '¡Caracoles al paso!', 'Snails on the way!', { op: ['llano', 'tocones'] }],
      [4, '¡Pelotas cuesta abajo!', 'Rolling downhill!', { op: ['rampa'] }],
      [6, '¡Puentes que se mueven!', 'Moving bridges!', { op: ['puentes'], mv: 1 }],
      [7, '¡Hasta arriba!', 'All the way up!', { op: ['escalera', 'repisa', 'escalon'] }],
      [8, '¡Cuidado, abejas!', 'Watch out, bees!', { op: ['abejas'] }],
    ],
    GRAN = { largo: 1.3 };
  difficulty.configure(SAB, GRAN);
  let W,
    H,
    D,
    nivel = 1;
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
  /* ============ BICHOS Y OBJETOS PROPIOS ============ */
  sp('caracol', 200, 160, (x) => {
    x.fillStyle = gr(x, 0, 100, 0, 150, '#ffe0a8', '#e8a85c');
    x.beginPath();
    x.moveTo(14, 146);
    x.quadraticCurveTo(10, 104, 40, 100);
    x.lineTo(46, 66);
    x.lineTo(56, 66);
    x.lineTo(60, 104);
    x.lineTo(176, 128);
    x.quadraticCurveTo(196, 144, 180, 146);
    x.fill();
    bola(x, 34, 86, 24, '#ffe9c2', '#f3bd74', '#d18b3e');
    for (const a of [26, 46]) {
      x.strokeStyle = '#e8a85c';
      x.lineWidth = 6;
      x.beginPath();
      x.moveTo(a, 70);
      x.lineTo(a - 6, 40);
      x.stroke();
      bola(x, a - 6, 36, 10, '#fff', '#fff', '#ddd');
      x.fillStyle = '#1b2433';
      x.beginPath();
      x.arc(a - 9, 37, 5, 0, 7);
      x.fill();
    }
    x.strokeStyle = '#8a4a2a';
    x.lineWidth = 4;
    x.beginPath();
    x.arc(22, 92, 8, 0.2, 2.2);
    x.stroke();
    bola(x, 116, 82, 54, '#ffb3d6', '#e85a9e', '#9c2a63');
    x.strokeStyle = '#ffffffa8';
    x.lineWidth = 8;
    x.lineCap = 'round';
    x.beginPath();
    for (let a = 0; a < 13; a += 0.3) {
      const r = 5 + a * 3.1;
      x.lineTo(116 + Math.cos(a) * r, 82 + Math.sin(a) * r);
    }
    x.stroke();
  });
  sp('erizo', 200, 150, (x) => {
    x.fillStyle = '#e5383b';
    x.strokeStyle = '#fff';
    x.lineWidth = 4;
    x.lineJoin = 'round';
    for (let i = 0; i < 9; i++) {
      const a = Math.PI + 0.12 + i * 0.36;
      x.beginPath();
      x.moveTo(104 + Math.cos(a - 0.2) * 56, 112 + Math.sin(a - 0.2) * 56);
      x.lineTo(104 + Math.cos(a) * 98, 112 + Math.sin(a) * 98);
      x.lineTo(104 + Math.cos(a + 0.2) * 56, 112 + Math.sin(a + 0.2) * 56);
      x.closePath();
      x.fill();
      x.stroke();
    }
    x.fillStyle = gr(x, 0, 56, 0, 140, '#8a6fd1', '#4b3590');
    x.beginPath();
    x.arc(104, 112, 62, Math.PI, 0);
    x.lineTo(166, 138);
    x.lineTo(42, 138);
    x.fill();
    x.fillStyle = '#ffe0c2';
    x.beginPath();
    x.ellipse(50, 118, 34, 24, 0, 0, 7);
    x.fill();
    x.fillStyle = '#1b2433';
    x.beginPath();
    x.arc(20, 116, 8, 0, 7);
    x.arc(52, 108, 7, 0, 7);
    x.fill();
    x.strokeStyle = '#1b2433';
    x.lineWidth = 5;
    x.beginPath();
    x.moveTo(40, 94);
    x.lineTo(64, 100);
    x.stroke();
  });
  sp('regalo', 150, 150, (x) => {
    x.fillStyle = gr(x, 0, 8, 0, 142, '#ffd98a', '#f59e0b', '#b86d03');
    x.beginPath();
    rr(x, 6, 6, 138, 138, 24);
    x.fill();
    x.fillStyle = '#ffffff4d';
    x.beginPath();
    rr(x, 16, 14, 118, 20, 10);
    x.fill();
    x.fillStyle = '#e5383b';
    x.fillRect(62, 6, 26, 138);
    x.fillRect(6, 62, 138, 26);
    bola(x, 54, 46, 20, '#ff9a8a', '#e5383b', '#9c1420');
    bola(x, 96, 46, 20, '#ff9a8a', '#e5383b', '#9c1420');
    bola(x, 75, 56, 14, '#ffc2b8', '#e5383b', '#9c1420');
  });
  sp('vacio', 150, 150, (x) => {
    x.fillStyle = gr(x, 0, 8, 0, 142, '#cfd6e2', '#97a2b5');
    x.beginPath();
    rr(x, 6, 6, 138, 138, 24);
    x.fill();
    x.strokeStyle = '#7d889b';
    x.lineWidth = 6;
    x.beginPath();
    rr(x, 28, 28, 94, 94, 14);
    x.stroke();
  });
  sp('casita', 420, 460, (x) => {
    x.fillStyle = gr(x, 150, 0, 270, 0, '#a9744f', '#6f4529');
    x.beginPath();
    x.moveTo(160, 456);
    x.quadraticCurveTo(178, 330, 160, 220);
    x.lineTo(262, 220);
    x.quadraticCurveTo(246, 330, 266, 456);
    x.fill();
    for (const [a, b, r] of [
      [90, 170, 78],
      [330, 170, 78],
      [210, 110, 104],
      [140, 90, 74],
      [290, 90, 74],
    ])
      bola(x, a, b, r, '#c2f0aa', '#5fb86a', '#2f8052');
    x.fillStyle = gr(x, 0, 150, 0, 300, '#ffe0b0', '#e8a85c');
    x.beginPath();
    rr(x, 118, 160, 186, 140, 16);
    x.fill();
    x.fillStyle = '#e5383b';
    x.beginPath();
    x.moveTo(96, 168);
    x.lineTo(211, 82);
    x.lineTo(326, 168);
    x.closePath();
    x.fill();
    x.fillStyle = '#8a4a2a';
    x.beginPath();
    rr(x, 180, 206, 62, 94, [31, 31, 0, 0]);
    x.fill();
    x.fillStyle = '#ffd23f';
    x.beginPath();
    x.arc(228, 256, 6, 0, 7);
    x.fill();
    for (const a of [138, 260]) {
      x.fillStyle = '#bfeaff';
      x.beginPath();
      rr(x, a, 200, 30, 34, 8);
      x.fill();
      x.strokeStyle = '#fff';
      x.lineWidth = 5;
      x.stroke();
    }
  });
  // Each new landscape uses its own silhouettes on both the map and the course.
  sp('helecho', 280, 300, (x) => {
    for (let i = 0; i < 7; i++) {
      x.save();
      x.translate(140, 282);
      x.rotate((i - 3) * 0.4);
      x.scale(1, 1 - Math.abs(i - 3) * 0.15);
      x.fillStyle = gr(x, 0, -220, 0, 0, '#e0ff82', '#30b983', '#07545a');
      x.beginPath();
      x.moveTo(0, 0);
      x.bezierCurveTo(-48, -75, -42, -179, 0, -232);
      x.bezierCurveTo(44, -166, 50, -63, 0, 0);
      x.fill();
      x.strokeStyle = '#f7ffad80';
      x.lineWidth = 4;
      x.beginPath();
      x.moveTo(0, -7);
      x.lineTo(0, -212);
      x.stroke();
      x.restore();
    }
  });
  sp('hongo', 220, 235, (x) => {
    x.fillStyle = gr(x, 60, 0, 160, 0, '#efac86', '#fff9d8', '#ffb88a');
    x.beginPath();
    rr(x, 75, 93, 70, 138, 34);
    x.fill();
    x.fillStyle = gr(x, 0, 15, 0, 130, '#ffb034', '#ff6679', '#aa345d');
    x.beginPath();
    x.moveTo(9, 117);
    x.bezierCurveTo(15, -19, 205, -19, 211, 117);
    x.quadraticCurveTo(110, 146, 9, 117);
    x.fill();
    for (const [a,b,r] of [[71,60,15],[132,44,13],[107,97,18],[172,89,11],[44,99,8]]) {
      bola(x,a,b,r,'#fffdf2','#ffefce');
    }
  });
  function gemas(x, colors) {
    for (const [a, h, angle] of [[58,155,-0.5],[111,237,0.04],[174,138,0.5]]) {
      x.save();
      x.translate(a, 245);
      x.rotate(angle);
      for (const [i, c] of colors.entries()) {
        x.fillStyle = c;
        x.beginPath();
        x.moveTo(0, -h);
        x.lineTo(i ? 34 : -34, -h * 0.68);
        x.lineTo(i ? 30 : -30, 0);
        x.lineTo(0, -h * 0.55);
        x.fill();
      }
      x.fillStyle = '#ffffff8a';
      x.beginPath();
      x.moveTo(0, -h);
      x.lineTo(-34, -h * 0.68);
      x.lineTo(0, -h * 0.55);
      x.fill();
      x.restore();
    }
  }
  sp('cristal', 230, 250, (x) => gemas(x, ['#5eeaf4','#4786e8']));
  sp('geoda', 230, 250, (x) => gemas(x, ['#ff8ed9','#9252df']));
  sp('globo', 200, 270, (x) => {
    x.fillStyle = gr(x, 0, 20, 0, 200, '#ffdd81','#ff767d','#bd3452');
    x.beginPath();
    x.moveTo(85, 196);
    x.bezierCurveTo(-112, -50, 312, -50, 115, 196);
    x.fill();
    x.fillStyle = '#fff4cd';
    x.beginPath();
    x.moveTo(93, 196);
    x.bezierCurveTo(12, -50, 188, -50, 107, 196);
    x.fill();
    x.strokeStyle = '#6f4343';
    x.lineWidth = 4;
    x.beginPath();
    x.moveTo(85, 196);
    x.lineTo(80, 229);
    x.moveTo(115, 196);
    x.lineTo(120, 229);
    x.stroke();
    x.fillStyle = '#a05c32';
    x.fillRect(76, 225, 48, 28);
  });
  sp('nube', 260, 144, (x) => {
    x.fillStyle = gr(x, 0, 26, 0, 140, '#fff','#fffcf5','#bbc5fd');
    x.beginPath();
    for (const [a,b,r] of [[55,96,42],[113,70,61],[180,84,49],[219,100,35]]) {
      x.moveTo(a+r,b);
      x.arc(a,b,r,0,7);
    }
    x.fill();
  });

  // Three opponents with distinct silhouettes and movement.
  sp('cangrejo', 220, 168, (x) => {
    for (const side of [-1, 1]) {
      x.save();
      x.translate(110, 0);
      x.scale(side, 1);
      x.strokeStyle = '#bc3823';
      x.lineWidth = 10;
      for (let i = 0; i < 3; i++) {
        x.beginPath();
        x.moveTo(23 + i*12, 120);
        x.lineTo(35 + i*19, 151);
        x.stroke();
      }
      x.beginPath();
      x.moveTo(55, 100);
      x.lineTo(80, 77);
      x.stroke();
      x.fillStyle = '#ff6338';
      x.beginPath();
      x.arc(80, 50, 27, -0.5, Math.PI * 1.5);
      x.lineTo(80, 50);
      x.fill();
      x.restore();
    }
    x.fillStyle = gr(x,0,72,0,140,'#ffbc57','#ff653b','#d33528');
    x.beginPath();
    x.ellipse(110,104,70,41,0,0,7);
    x.fill();
    for (const a of [89,131]) {
      bola(x,a,65,18,'#fff','#fff','#ffdbce');
      bola(x,a-4,68,8,'#45526a','#19253b');
    }
    x.strokeStyle = '#792022';
    x.lineWidth = 5;
    x.beginPath();
    x.arc(110, 110, 15, 0.35, 2.8);
    x.stroke();
  });
  sp('saltarin', 188, 158, (x) => {
    x.fillStyle = gr(x,0,22,0,148,'#f9ffae','#8adb31','#229a68');
    x.beginPath();
    x.moveTo(18, 130);
    x.bezierCurveTo(0, -10, 183, -10, 170, 130);
    x.quadraticCurveTo(94,166,18,130);
    x.fill();
    for (const a of [62,126]) {
      bola(x,a,74,18,'#fff','#fff','#b3edab');
      bola(x,a-3,78,9,'#45526a','#19253b');
      bola(x,a-6,74,3,'#fff','#fff');
    }
    x.fillStyle = '#fff9';
    x.beginPath();
    x.ellipse(68,35,22,7,-0.45,0,7);
    x.fill();
    x.strokeStyle = '#174d3d';
    x.lineWidth = 5;
    x.beginPath();
    x.arc(94, 95, 13, 0.4, 2.8);
    x.stroke();
  });
  sp('murcielago', 240, 158, (x) => {
    for (const side of [-1, 1]) {
      x.save();
      x.translate(120, 0);
      x.scale(side, 1);
      x.fillStyle = gr(x, 0, 12, 0, 124, '#ac8dea', '#7950bd', '#4e2d76');
      x.beginPath();
      x.moveTo(21, 80);
      x.quadraticCurveTo(67, 18, 116, 25);
      x.lineTo(100, 113);
      x.quadraticCurveTo(84, 76, 58, 119);
      x.quadraticCurveTo(45, 84, 26, 130);
      x.fill();
      x.beginPath();
      x.moveTo(12, 65);
      x.lineTo(38, 15);
      x.lineTo(44, 78);
      x.fill();
      x.restore();
    }
    bola(x,120,93,45,'#d6c3ff','#8467ee','#4c34a9');
    for (const a of [103,137]) {
      bola(x,a,86,13,'#fff','#eee6ff');
      bola(x,a-3,89,6,'#32476c','#151c37');
    }
    x.fillStyle = '#fff';
    x.beginPath();
    x.moveTo(103,109);
    x.lineTo(112,109);
    x.lineTo(108,119);
    x.moveTo(128,109);
    x.lineTo(137,109);
    x.lineTo(132,119);
    x.fill();
  });
  // The icon on the box previews the power. It pops out above the block on impact.
  for (const type of Object.keys(tintes)) {
    sp('bonus-' + type, 120, 120, (x) => {
      x.fillStyle = tintes[type];
      x.strokeStyle = '#fff';
      x.lineWidth = 7;
      x.beginPath();
      if (type === 'mon') {
        x.drawImage(S.estrella, 0, 0, 120, 120);
        return;
      }
      if (type === 'flor') {
        for (let i = 0; i < 6; i++) {
          const a = i * Math.PI / 3;
          bola(x, 60 + Math.cos(a) * 32, 60 + Math.sin(a) * 32, 23, '#ffd7ea', '#ff8db8', '#c84380');
        }
        bola(x, 60, 60, 23, '#fff4aa', '#ffd13b', '#f08b3a');
        return;
      }
      if (type === 'vida') {
        x.moveTo(60, 109);
        x.bezierCurveTo(-48, 24, 41, -4, 60, 39);
        x.bezierCurveTo(79, -4, 168, 24, 60, 109);
      } else if (type === 'escudo') {
        x.moveTo(60, 7);
        x.lineTo(104, 24);
        x.quadraticCurveTo(106, 91, 60, 111);
        x.quadraticCurveTo(14, 91, 16, 24);
        x.closePath();
      } else if (type === 'iman') {
        x.moveTo(18, 17);
        x.lineTo(18, 64);
        x.bezierCurveTo(18, 121, 102, 121, 102, 64);
        x.lineTo(102, 17);
        x.lineTo(76, 17);
        x.lineTo(76, 62);
        x.bezierCurveTo(76, 84, 44, 84, 44, 62);
        x.lineTo(44, 17);
        x.closePath();
      } else if (type === 'vuelo') {
        x.moveTo(14, 103);
        x.quadraticCurveTo(13, 33, 105, 12);
        x.quadraticCurveTo(93, 67, 59, 72);
        x.lineTo(80, 79);
        x.quadraticCurveTo(63, 101, 14, 103);
      } else {
        x.moveTo(22, 102);
        x.lineTo(22, 58);
        x.quadraticCurveTo(22, 11, 60, 11);
        x.quadraticCurveTo(98, 11, 98, 58);
        x.lineTo(98, 102);
        x.lineTo(78, 102);
        x.lineTo(78, 56);
        x.quadraticCurveTo(60, 17, 42, 56);
        x.lineTo(42, 102);
        x.closePath();
      }
      x.fill();
      x.stroke();
    });
  }
  sp('resorte', 180, 72, (x) => {
    x.strokeStyle = '#445876';
    x.lineWidth = 8;
    x.beginPath();
    x.moveTo(30, 66);
    x.lineTo(146, 47);
    x.lineTo(28, 31);
    x.lineTo(146, 14);
    x.stroke();
    x.fillStyle = gr(x, 0, 0, 0, 31, '#ffed83', '#fd7245', '#be384e');
    x.beginPath();
    rr(x, 3, 2, 174, 30, 14);
    x.fill();
    x.fillStyle = '#fff8cc';
    x.fillRect(22, 6, 136, 5);
  });
  /* ============ NIVELES INFINITOS ============ */
  function crea(N, sem = 0) {
    const n = dif(N),
      sa = sabor(N),
      R = azar(N * 6101 + sem * 97 + 11),
      L = { n: N, su: [], pl: [], ca: [], mo: [], bi: [], balls: [], ban: [0], largo: 0 };
    let x = 0, y = 0;
    const mon = (x, y) => L.mo.push({ x, y }),
      ent = (a, b) => a + ((R() * (b - a + 1)) | 0);
    const suelo = (w) => {
        const u = L.su.filter((o) => !o.t).pop();
        if (u && !u.slope && Math.abs(u.x + u.w - x) < 0.01 && u.y === y) u.w += w;
        else L.su.push({ x, w, y, s: 1 });
        x += w;
      },
      bicho = (a, b, t) =>
        L.bi.push({
          x: (a + b) / 2,
          a,
          b,
          y,
          y0: y,
          t,
          d: R() < 0.5 ? -1 : 1,
          f: R() * 6,
          v: AJ.rapido(n) * (t === 'erizo' ? 0.55 : 1),
        }),
      fila = (x, y, k) => {
        for (let i = 0; i < k; i++) mon(x + i, y);
      };
    const caja = (x, y, c) => {
      const block = { x, y, w: 1, h: 1, c, g: 0 };
      L.ca.push(block);
      return block;
    };
    const quien = () => {
      const w = mundo(N);
      if (n > 4 && R() < 0.2) return 'erizo';
      if (w === 1 && R() < 0.8) return 'cangrejo';
      if (n >= 3 && R() < (w === 5 ? 0.85 : 0.38)) return 'saltarin';
      return 'caracol';
    };
    const T_ = {
      llano() {
        const w = ent(5, 7),
          x0 = x;
        suelo(w);
        fila(x0 + 1.5, y + 0.7, 3);
        if (x0 === 6 || R() < AJ.bichos(n)) {
          const firstEnemy = mundo(N) === 1 ? 'cangrejo' : n < 3 ? 'caracol' : 'saltarin';
          bicho(x0 + 2, x0 + w - 1, x0 === 6 ? firstEnemy : quien());
        }
      },
      hueco() {
        const w = 2 + R() * Math.min(1.6, 0.4 + n * 0.08);
        for (let i = 0; i < 3; i++) mon(x + w * (0.15 + i * 0.35), y + 2.1 + (i === 1 ? 0.5 : 0));
        x += w;
        suelo(ent(3, 4));
      },
      rampa() {
        const world = mundo(N);
        const width = world === 2 ? 6 : 5;
        const height = world === 7 ? 1.5 : 2;
        suelo(4);
        const ramp = { x, y, w: width, slope: height / width };
        L.su.push(ramp);
        L.balls.push({ ramp, x: x + width, y: y + height, wait: N < 3 ? 1.1 : 0.8, speed: 0 });
        if (world === 6) {
          L.balls.push({ ramp, x: x + width, y: y + height, wait: 2.1, speed: 0 });
        }
        for (let i = 1; i < width; i += 2) mon(x + i, groundY(ramp, x + i) + 1.2);
        x += width;
        y += height;
        suelo(4);
        L.su.push({ x, y, w: width, slope: -height / width });
        x += width;
        y -= height;
        suelo(3);
      },
      regalos() {
        const x0 = x;
        suelo(7);
        const premios = ['mon', 'flor', 'iman', 'escudo'].filter((p) => p !== firstGift);
        caja(x0 + 2, y + 2.2, premios[ent(0, premios.length - 1)]);
        if (R() < AJ.bichos(n)) bicho(x0 + 4, x0 + 6, quien());
      },
      escalon() {
        const s = y <= 0 ? ent(1, 2) : y >= 3 ? -ent(1, 3) : R() < 0.5 ? 1 : -1;
        suelo(2);
        y = Math.max(0, y + s);
        const x0 = x;
        suelo(ent(4, 5));
        fila(x0 + 1, y + 0.7, 2);
      },
      escalera() {
        const k = ent(2, 3);
        suelo(2);
        for (let i = 0; i < k; i++) {
          y += 1;
          const x0 = x;
          suelo(1.5);
          mon(x0 + 0.75, y + 0.7);
        }
        suelo(2);
        y = 0;
        suelo(3);
      },
      puentes() {
        const k = ent(2, n > 8 ? 4 : 3);
        let px = x + 1.6;
        for (let i = 0; i < k; i++) {
          const w = n > 12 ? 1.8 : 2.4,
            h = y + (R() * 2.4 - 0.4);
          L.pl.push({ x: px, w, y: Math.max(0.4, h), m: n > 9 && R() < 0.45 ? 1 : 0, x0: px, f: R() * 6 });
          mon(px + w / 2, Math.max(0.4, h) + 0.8);
          px += w + 1.5 + R() * 0.5;
        }
        x = px;
        suelo(ent(4, 5));
      },
      repisa() {
        const x0 = x;
        suelo(9);
        L.pl.push({ x: x0 + 1.5, w: 2.5, y: y + 1.9 }, { x: x0 + 4.6, w: 3, y: y + 3.5 });
        fila(x0 + 4.9, y + 4.3, 3);
        mon(x0 + 2.7, y + 2.7);
        bicho(x0 + 2, x0 + 8, quien());
      },
      tocones() {
        suelo(3);
        for (let i = 0; i < 2; i++) {
          const h = ent(1, 2),
            x0 = x;
          suelo(3.4);
          L.su.push({ x: x0, w: 1, y: y + h, s: 1, t: 1 });
          mon(x0 + 0.5, y + h + 0.8);
          if (R() < AJ.bichos(n)) bicho(x0 + 1.6, x0 + 3.2, 'caracol');
        }
      },
      rebote() {
        const x0 = x;
        suelo(10);
        L.pl.push({ x: x0 + 1.6, w: 1.5, y: y + 0.35, muelle: true });
        L.pl.push({ x: x0 + 4.8, w: 3.7, y: y + 3.6 });
        fila(x0 + 5.2, y + 4.4, 3);
        mon(x0 + 3.5, y + 2.5);
        bicho(x0 + 4, x0 + 8, quien());
      },
      pasarela() {
        const x0 = x;
        suelo(12);
        const llave = caja(x0 + 1.8, y + 2.05, 'puente');
        // The bridge is an optional upper route. The ground route always stays open.
        for (let i = 0; i < 3; i++) {
          const px = x0 + 3.3 + i * 2.55;
          L.pl.push({ x: px, w: 2.55, y: y + 2.4, llave });
          L.mo.push({ x: px + 1.25, y: y + 3.15, llave });
        }
        bicho(x0 + 5, x0 + 10, quien());
      },
      abejas() {
        const x0 = x;
        suelo(7);
        for (let i = 0; i < (n > 10 ? 2 : 1); i++)
          L.bi.push({
            x: x0 + 3 + i * 2.5,
            a: 0,
            b: 0,
            y: y + 1.7,
            y0: y + 1.7,
            x0: x0 + 3 + i * 2.5,
            t: N >= 9 && (mundo(N) === 6 || (i === 0 && n % 2 === 0)) ? 'murcielago' : 'abeja',
            f: R() * 6,
            d: -1,
            v: 1,
          });
        fila(x0 + 1.5, y + 0.7, 4);
      },
    };
    // The first gift is visible even on a narrow phone and has room for a full jump.
    suelo(6);
    const premios = ['mon', 'flor', 'escudo', 'mon', 'iman', 'vida', 'flor', 'vuelo'];
    const firstGift = premios[(N - 1) % premios.length];
    caja(3.65, 2.1, firstGift);
    mon(2.8, 0.65);
    const op = ['llano', 'hueco', 'escalon'];
    const terrain = ['tocones', 'llano', 'rampa', 'rebote', 'puentes', 'escalera', 'abejas', 'repisa'];
    if (N > 4) op.push(terrain[mundo(N)]);
    if (n > 1) op.push('tocones', 'repisa', 'rebote');
    if (n > 2) op.push('puentes', 'escalera', 'hueco', 'pasarela');
    if (n > 4) op.push('abejas', 'puentes');
    if (n > 8) op.push('hueco', 'abejas', 'puentes', 'pasarela');
    const obligatorios = ['llano', 'rampa'];
    if (N % 2 === 0) obligatorios.push('regalos');
    if (N >= 2) obligatorios.push('rebote');
    if (N >= 3) obligatorios.push('pasarela');
    if (N >= 5) obligatorios.push('abejas');
    if (sa.op && !obligatorios.includes(sa.op[0])) obligatorios.push(sa.op[0]);
    let u = '';
    const k = Math.round(AJ.trozos(n) * (sa.largo || 1));
    for (let i = 0; i < k; i++) {
      let q = obligatorios[i];
      if (!q) {
        let z = 0;
        do q = sa.op && sa.op[0] !== 'rampa' && R() < 0.6 ? sa.op[(R() * sa.op.length) | 0] : op[(R() * op.length) | 0];
        while (q === u && z++ < 3);
      }
      if (q === 'rampa' && u === q) q = 'llano';
      u = q;
      if (i && i % Math.ceil(k / 3) === 0) {
        suelo(1.5);
        L.ban.push(x - 0.8);
        suelo(1.5);
      }
      T_[q]();
    }
    suelo(2);
    L.largo = x + 5;
    suelo(12);
    L.fin = y;
    return L;
  }
  /* física del terreno: la usan el juego y el programa que comprueba los niveles */
  const PA = 1 / 120,
    ANC = 0.31,
    AL = 0.82;
  const groundY = (o, x) => o.y + (o.slope || 0) * Math.max(0, Math.min(o.w, x - o.x));
  function fis(s, e, L, dt) {
    s.ev = null;
    const ob = (e.r ? 1 : 0) - (e.l ? 1 : 0),
      tv = ob * AJ.vel,
      ac = AJ.acel * (s.su ? 1 : 0.8) * dt;
    s.vx += Math.max(-ac, Math.min(ac, tv - s.vx));
    if (ob) s.m = ob;
    s.co = s.su ? 0.09 : Math.max(0, (s.co || 0) - dt);
    if (e.j && !s.ja) {
      if (s.co > 0) {
        s.vy = AJ.salta;
        s.su = false;
        s.co = 0;
        s.pl = null;
        s.ev = 'salta';
      } else if (s.vu > 0) {
        s.vy = 11;
        s.ev = 'ala';
      }
    }
    s.ja = e.j;
    if (!s.su || s.pl) s.vy -= (e.j && s.vy > 0 ? AJ.gs : s.vu > 0 && s.vy < 0 ? 16 : AJ.g) * dt;
    s.vy = Math.max(s.vy, s.vu > 0 ? -5 : -20);
    let nx = s.x + s.vx * dt + (s.pl && s.pl.m ? s.pl.vx * dt : 0);
    for (const o of L.su)
      if (!o.slope && nx + ANC > o.x && nx - ANC < o.x + o.w && s.y < o.y - 0.02 && s.y + AL > o.y - 30) {
        // Let the feet reach the crest before treating a ledge as a wall.
        if (s.su && !s.pl && L.su.some((r) => r.slope && s.x >= r.x && s.x <= r.x + r.w &&
          Math.abs(groundY(r, s.x) - s.y) < 0.06 && Math.abs(groundY(r, nx) - o.y) < 0.15)) continue;
        if (s.x + ANC <= o.x + 0.001) {
          nx = o.x - ANC;
          s.vx = 0;
        } else if (s.x - ANC >= o.x + o.w - 0.001) {
          nx = o.x + o.w + ANC;
          s.vx = 0;
        }
      }
    for (const o of L.ca)
      if (nx + ANC > o.x && nx - ANC < o.x + 1 && s.y < o.y + 0.98 && s.y + AL > o.y + 0.02) {
        if (s.x < o.x + 0.5) nx = o.x - ANC;
        else nx = o.x + 1 + ANC;
        s.vx = 0;
      }
    s.x = Math.max(ANC, nx);
    let ny = s.y + s.vy * dt,
      su = false,
      pl = null;
    if (s.vy <= 0) {
      for (const o of L.su) {
        const margin = o.slope ? 0 : ANC * 0.8;
        if (s.x + margin < o.x || s.x - margin > o.x + o.w) continue;
        const h = groundY(o, s.x);
        const followsSlope = o.slope && s.su && !s.pl && Math.abs(h - s.y) <= 0.08;
        if ((followsSlope || (s.y >= h - 0.03 && ny <= h)) && (!su || h > ny)) {
          ny = h;
          su = true;
          pl = null;
        }
      }
      for (const o of L.ca)
        if (s.x + ANC * 0.8 > o.x && s.x - ANC * 0.8 < o.x + 1 && s.y >= o.y + 0.97 && ny <= o.y + 1) {
          ny = o.y + 1;
          su = true;
          pl = null;
        }
      for (const o of L.pl)
        if (
          (!o.llave || o.llave.ab) &&
          s.x + ANC * 0.8 > o.x &&
          s.x - ANC * 0.8 < o.x + o.w &&
          s.y >= o.y - 0.06 &&
          ny <= o.y &&
          (!su || o.y > ny)
        ) {
          ny = o.y;
          su = true;
          pl = o;
        }
    } else
      for (const o of L.ca)
        if (s.x + ANC * 0.7 > o.x && s.x - ANC * 0.7 < o.x + 1 && s.y + AL <= o.y + 0.05 && ny + AL > o.y) {
          ny = o.y - AL;
          s.vy = 0;
          s.ev = 'caja';
          s.caja = o;
        }
    if (pl?.muelle) {
      su = false;
      s.vy = 19.5;
      s.ev = 'muelle';
      pl = null;
    }
    if (su) {
      if (!s.su && s.vy < -3) s.ev = 'cae';
      s.vy = 0;
    }
    s.su = su;
    s.pl = pl;
    s.y = ny;
    if (s.y < -2.3) s.ev = 'hueco';
  }
  const mueveP = (L, t, dt) => {
    for (const p of L.pl)
      if (p.m) {
        const a = p.x;
        p.x = p.x0 + Math.sin(t * 1.1 + p.f) * 0.6;
        p.vx = (p.x - a) / dt;
      }
  };
  /* ¿se puede llegar al final? Busca un camino corriendo y saltando */
  function llega(n, L) {
    const v = new Set();
    let c = 0;
    const st = [{ x: 1.5, y: 0, vx: 0, vy: 0, su: true, ja: 0, co: 0, m: 1 }];
    const LQ = { ...L, pl: L.pl.map((p) => ({ ...p, x: p.x0 ?? p.x, m: 0 })) };
    while (st.length && c++ < 40000) {
      const a = st.pop();
      if (a.x >= L.largo) return true;
      const k =
        ((a.x * 3) | 0) +
        '|' +
        ((a.y * 3) | 0) +
        '|' +
        ((a.vy * 0.7) | 0) +
        '|' +
        ((a.vx * 0.6) | 0) +
        (a.ja ? 'j' : '');
      if (v.has(k)) continue;
      v.add(k);
      for (const e of [
        { r: 1, j: 0 },
        { r: 0, j: 0 },
        { r: 1, j: 1 },
      ]) {
        const s = { ...a };
        let mal = 0;
        for (let q = 0; q < 16 && !mal; q++) {
          fis(s, e, LQ, PA);
          if (s.ev === 'hueco') mal = 1;
        }
        if (!mal) st.push(s);
      }
    }
    return false;
  }
  const hechos = {};
  function nivelDe(n) {
    for (let i = hechos[n] || 0; i < 40; i++) {
      const L = crea(n, i);
      if (hechos[n] !== undefined || llega(n, L)) {
        hechos[n] = i;
        return L;
      }
    }
    return crea(1, 0);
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
      muere: 0,
      pasa: 0,
      sac: 0,
      ck: 0,
      sq: 0,
      pie: 0,
      seg: null,
      hie: 0,
    },
    K = { l: 0, r: 0, j: 0 };
  let L = null,
    par = [],
    cielo = null,
    cam = { x: 0, y: 0 };
  const nace = (x) => ({
    x,
    y: (L.su.filter((o) => !o.t && x >= o.x && x <= o.x + o.w)[0] || { y: 0 }).y,
    vx: 0,
    vy: 0,
    su: true,
    ja: 1,
    co: 0,
    m: 1,
    vu: 0,
    iman: 0,
    escudo: false,
  });
  function arranca(n) {
    session.reset();
    clear();
    K.l = K.r = K.j = 0;
    J.toque = false;
    nivel = n;
    L = nivelDe(n);
    Object.assign(J, {
      modo: 'juega',
      s: nace(1.5),
      vida: AJ.corazones,
      inm: 0,
      pide: 0,
      ca: 0,
      muere: 0,
      pasa: 0,
      sac: 0,
      ck: 0,
      sq: 0,
      hie: 0,
      flowers: [],
      cooldown: 0,
      bouquet: 0,
    });
    if (session.restoring && L.ban[datos.checkpoint]) {
      J.ck = datos.checkpoint;
      J.s = nace(L.ban[J.ck]);
      J.inm = 1.5;
    }
    J.seg = [J.s.x, J.s.y];
    cam = { x: 0, y: 0 };
    cielo = null;
    par = [];
    clear();
    const w = mundo(n);
    dice({ s: T.niv + ' ' + n, b: nomS(n) || worlds[w].name || T.w[w], t: 1.4, g: 0.8 });
    cierra();
  }
  function cierra() {
    session.oye = false;
    document.body.classList.remove('menu');
    for (const i of ['menu', 'fin', 'pide', 'ropa']) $(i).classList.remove('on');
    pintaHud();
    cv.focus({ preventScroll: true });
  }
  const chispa = (x, y, n, c, o = {}) => {
    for (let i = 0; i < n; i++)
      par.push({
        x: x + (Math.random() - 0.5) * 0.6,
        y: y + (Math.random() - 0.5) * 0.6,
        vx: (Math.random() - 0.5) * 8,
        vy: Math.random() * 7,
        t: 0.55,
        c: Array.isArray(c) ? c[i % c.length] : c,
        r: 0.07 + Math.random() * 0.07,
        ...o,
      });
  };
  function estrella(k = 1) {
    gana1(k);
    son.estrella();
    if ((J.ca += k) >= AJ.vozCada && !J.pide && !(J.s.vu > 0)) {
      J.ca = 0;
      J.pide = session.mic ? 2.6 : 1.2;
      session.oye = !!session.mic;
      $('pide').classList.add('on');
    }
  }
  function abrir(c, s) {
    c.ab = true;
    c.g = 0.32;
    c.show = 1.1;
    c.reward = c.c;
    if (c.c === 'flor') {
      J.bouquet = 6;
      son.pasa();
    } else if (c.c === 'vida' && J.vida < AJ.corazones) {
      J.vida++;
      son.muelle();
    } else if (c.c === 'vuelo') {
      s.vu = 5;
      son.burbuja();
    } else if (c.c === 'iman') {
      s.iman = 7;
      son.pasa();
    } else if (c.c === 'escudo' && !s.escudo) {
      s.escudo = true;
      son.burbuja();
    } else if (c.c === 'puente') {
      son.bandera();
      for (const p of L.pl) {
        if (p.llave === c) chispa(p.x + p.w / 2, p.y, 7, ['#7fe69a', '#ffdf73']);
      }
    } else {
      c.reward = 'mon';
      estrella(3);
    }
    chispa(c.x + 0.5, c.y + 1.1, 16, [tintes[c.reward], '#fff', '#ffd84d']);
    J.sac = 0.08;
  }
  function lanzar() {
    if (J.modo !== 'juega' || J.cooldown > 0) return;
    const s = J.s;
    J.cooldown = AJ.florEspera;
    for (const vy of J.bouquet > 0 ? [1, 4, 7] : [2]) {
      J.flowers.push({ x: s.x + s.m * 0.42, y: s.y + 0.52, vx: s.m * 9, vy, t: AJ.florAlcance / 9 });
    }
    nota(650, 0.12, 0.08, 'sine', 0, session.mas, 920);
  }
  function mueveFlores(dt) {
    J.cooldown = Math.max(0, J.cooldown - dt);
    J.bouquet = Math.max(0, J.bouquet - dt);
    for (const f of J.flowers) {
      f.t -= dt;
      f.x += f.vx * dt;
      f.y += f.vy * dt;
      f.vy -= 10 * dt;
      if (L.su.some((o) => f.x >= o.x && f.x <= o.x + o.w && f.y <= groundY(o, f.x)) ||
        L.ca.some((o) => f.x >= o.x && f.x <= o.x + o.w && f.y >= o.y && f.y <= o.y + 1)) f.t = 0;
    }
    J.flowers = J.flowers.filter((f) => f.t > 0);
  }
  function muevePelotas(q, dt) {
    for (const ball of L.balls) {
      if (ball.done) continue;
      const ramp = ball.ramp;
      if (!ball.started && q.x < ramp.x - 2) continue;
      ball.started = true;
      if (ball.wait > 0) {
        ball.wait -= dt;
        continue;
      }
      const downhill = ball.x > ramp.x;
      ball.speed = Math.min(5.4, ball.speed + (downhill ? 5 : -2.5) * dt);
      ball.x -= ball.speed * dt;
      ball.y = groundY(ramp, ball.x);
      if (ball.x < ramp.x - 3 || ball.speed <= 0) {
        ball.done = true;
      } else if (Math.hypot(ball.x - q.x, ball.y + 0.44 - (q.y + AL / 2)) < 0.77) {
        ball.done = true;
        hiere(ball);
        break;
      }
    }
  }
  function mueveBicho(b, q, dt) {
    if (b.t === 'abeja') {
      b.y = b.y0 + Math.sin(J.t * 2.2 + b.f) * 1.1;
      return;
    }
    if (b.t === 'murcielago') {
      // A pause overhead telegraphs the dive.
      const phase = (J.t + b.f) % 3;
      b.aviso = phase < 0.55;
      const dive = Math.sin(Math.PI * Math.max(0, phase - 0.55) / 2.45);
      b.y = b.y0 + 1.1 - 2.58 * dive;
      b.x = b.x0 + 1.1 * Math.cos(phase * Math.PI * 2 / 3);
      return;
    }
    if (Math.abs(b.x - q.x) > 16) return;
    const phase = (J.t + b.f) % 1.8;
    if (b.t === 'saltarin') {
      b.y = b.y0 + 1.45 * Math.sin(Math.PI * Math.max(0, phase - 0.7) / 1.1);
      b.aviso = phase > 0.4 && phase < 0.7;
    }
    const speed = b.t === 'cangrejo' ? (phase < 0.6 ? 0 : 1.8) : 1;
    b.x += b.d * b.v * speed * dt;
    if (b.x <= b.a || b.x >= b.b) {
      b.x = Math.max(b.a, Math.min(b.x, b.b));
      b.d = b.x === b.a ? 1 : -1;
    }
  }
  function hiere(o, hueco) {
    if (!hueco && J.inm > 0) return;
    if (!hueco && J.s.escudo) {
      J.s.escudo = false;
      J.inm = 1.5;
      son.burbuja();
      chispa(J.s.x, J.s.y + 0.5, 22, ['#78f5ff','#fff']);
      return;
    }
    J.vida--;
    J.sac = 0.3;
    son.golpe();
    J.falla = o;
    const s = J.s;
    if (J.vida <= 0) {
      J.modo = 'muere';
      J.muere = 1.9;
      s.vy = 9;
      [523, 440, 392, 330].forEach((f, i) => nota(f, 0.4, 0.18, 'triangle', i * 0.2));
      dice({ s: T.casi, b: T.sigue, t: 1.8, g: 0.9, c: '#bfe0ff' });
      return;
    }
    dice({ s: hueco ? T.plop : T.pum, t: 0.8, g: 0.75, c: '#ffd84d' });
    J.inm = 2;
    J.hie = 0.12;
    chispa(s.x, s.y + 0.4, 14, ['#ff8fa8', '#fff']);
    if (hueco) {
      J.s = nace(J.seg[0]);
      Object.assign(J.s, { vu: s.vu, iman: s.iman, escudo: s.escudo });
      J.s.y = J.seg[1];
      son.burbuja();
    } else {
      s.vy = 10;
      s.vx = -s.m * 5;
      s.su = false;
    }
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
    J.sq = Math.max(0, J.sq - dt);
    J.inm = Math.max(0, J.inm - dt);
    const s = J.s;
    for (const p of par) {
      p.t -= dt;
      p.x += p.vx * dt;
      p.y += p.vy * dt;
      p.vy -= 20 * dt;
    }
    par = par.filter((p) => p.t > 0);
    for (const c of L.ca) {
      c.g = Math.max(0, c.g - dt);
      if (c.show > 0) c.show -= dt;
    }
    for (const b of L.bi) if (b.k) b.k += dt;
    if (J.pide > 0) {
      J.pide -= dt;
      const v = escucha(dt);
      if (v || J.pide <= 0) {
        J.pide = 0;
        session.oye = false;
        $('pide').classList.remove('on');
        s.vu = v ? AJ.vueloVozS : AJ.vueloS;
        son.burbuja();
        dice({ s: T.alas, t: 1, g: 0.55, c: '#7ee0ff' });
      }
    } else escucha(dt);
    if (J.modo === 'muere') {
      s.vy -= 26 * dt;
      s.y += s.vy * dt;
      if ((J.muere -= dt) <= 0) {
        J.vida = AJ.corazones;
        J.s = nace(Math.max(1.5, L.ban[J.ck]));
        J.flowers = [];
        J.bouquet = J.cooldown = 0;
        J.seg = [J.s.x, J.s.y];
        J.inm = 1.5;
        J.modo = 'juega';
      }
      pintaHud();
      return;
    }
    if (J.modo === 'pasa') {
      J.ac = Math.min(0.05, (J.ac || 0) + dt);
      while (J.ac >= PA) {
        J.ac -= PA;
        const fuera = s.x > L.largo + 1.2;
        fis(s, { r: !fuera, l: 0, j: s.su ? 0 : 1 }, L, PA);
        if (fuera && s.su) {
          s.vy = 11;
          s.su = false;
        }
      }
      if (Math.random() < 0.4) chispa(s.x, s.y + 0.5, 1, ['#ffd84d', '#ff8fc4', '#7ee0ff']);
      if ((J.pasa -= dt) <= 0) {
        nivel++;
        L = nivelDe(nivel);
        J.flowers = [];
        J.bouquet = J.cooldown = 0;
        J.s = nace(1.5);
        J.s.vu = 0;
        J.vida = Math.min(AJ.corazones, J.vida + 1);
        J.ck = 0;
        J.seg = [1.5, J.s.y];
        cam.x = 0;
        J.modo = 'juega';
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
    s.vu = Math.max(0, s.vu - dt);
    s.iman = Math.max(0, s.iman - dt);
    J.ac = Math.min(0.05, (J.ac || 0) + dt);
    while (J.ac >= PA) {
      J.ac -= PA;
      mueveP(L, J.t, PA);
      fis(s, J.toque ? { ...K, j: 1 } : K, L, PA);
      J.toque = false;
      if (s.ev === 'salta') {
        son.salto();
        J.sq = 0.14;
        chispa(s.x, s.y + 0.1, 4, '#ffffffb0');
      } else if (s.ev === 'muelle') {
        son.muelle();
        J.sq = 0.18;
        chispa(s.x, s.y, 14, ['#ff9ace', '#fff', '#ffda54']);
      } else if (s.ev === 'ala') {
        nota(700, 0.12, 0.1, 'sine', 0, session.mas, 1100);
        chispa(s.x, s.y + 0.2, 3, '#bfeaff');
      } else if (s.ev === 'cae') {
        son.cae();
        J.sq = -0.14;
        chispa(s.x, s.y + 0.1, 3, '#ffffffa0');
      } else if (s.ev === 'caja' && !s.caja.ab) {
        abrir(s.caja, s);
      } else if (s.ev === 'hueco') {
        hiere(null, 1);
        if (J.modo !== 'juega') break;
        J.ac = 0;
        break;
      }
    }
    if (J.modo !== 'juega') {
      pintaHud();
      return;
    }
    const q = J.s;
    mueveFlores(dt);
    muevePelotas(q, dt);
    if (J.modo !== 'juega') return;
    if (q.su && !q.pl) {
      const o = L.su.find((o) => !o.slope && q.x - 0.8 > o.x && q.x + 0.8 < o.x + o.w && Math.abs(o.y - q.y) < 0.05);
      if (o) J.seg = [q.x - 0.3, o.y];
    }
    if (q.su && Math.abs(q.vx) > 1) J.pie += dt * Math.abs(q.vx) * 2.6;
    for (const m of L.mo) {
      if (m.ok || (m.llave && !m.llave.ab)) continue;
      if (q.iman > 0 && Math.hypot(q.x - m.x, q.y + 0.35 - m.y) < 3.7) {
        const pull = Math.min(1, dt * 10);
        m.x += (q.x - m.x) * pull;
        m.y += (q.y + 0.35 - m.y) * pull;
      }
      if (Math.abs(m.x - q.x) < 0.6 && Math.abs(m.y - q.y - 0.35) < 0.7) {
        m.ok = 1;
        estrella();
        chispa(m.x, m.y, 4, ['#ffd84d', '#fff3a8']);
      }
    }
    for (const b of L.bi) {
      if (b.k) continue;
      mueveBicho(b, q, dt);
      const hit = J.flowers.find((f) => f.t > 0 && Math.abs(f.x - b.x) < 0.63 && f.y > b.y - 0.1 && f.y < b.y + 1);
      if (hit) {
        hit.t = 0;
        b.k = 0.001;
        son.bum();
        estrella();
        chispa(b.x, b.y + 0.4, 10, ['#fff', '#ff8fc4', '#ffda54']);
        continue;
      }
      const dx = Math.abs(b.x - q.x),
        al = b.t === 'abeja' ? 0.7 : 0.72;
      if (dx < 0.62 && q.y < b.y + al && q.y + AL > b.y + 0.08) {
        if (b.t !== 'erizo' && q.vy < -0.5 && q.y > b.y + 0.22) {
          b.k = 0.001;
          q.vy = K.j ? 14 : 10.5;
          q.su = false;
          q.pl = null;
          son.bum();
          estrella(2);
          chispa(b.x, b.y + 0.4, 12, ['#fff', '#ffd84d', '#ff8fc4']);
          J.sq = 0.12;
        } else {
          hiere(b);
          break;
        }
      }
    }
    while (J.ck + 1 < L.ban.length && J.s.x >= L.ban[J.ck + 1]) {
      J.ck++;
      son.bandera();
      guarda();
      chispa(L.ban[J.ck], J.s.y + 1.2, 10, ['#ffd84d', '#fff']);
    }
    if (J.modo === 'juega' && J.s.x >= L.largo) {
      J.modo = 'pasa';
      J.pasa = 2.7;
      J.pide = 0;
      session.oye = false;
      $('pide').classList.remove('on');
      J.s.vu = J.s.iman = 0;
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
  const TIE = [
    ['#7ccf6a', '#9a6540', '#6f4529'],
    ['#ffe39a', '#dfae62', '#b98242'],
    ['#ffffff', '#b5d2ec', '#7fa6cc'],
    ['#ff9cc8', '#b5623a', '#84401f'],
    ['#7ee0ff', '#454ca0', '#272b63'],
    ['#9bed57', '#30795e', '#134740'],
    ['#cba3fc', '#6653ae', '#362c76'],
    ['#fff7de', '#efae88', '#ab6495'],
  ];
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
      if (m !== worlds[6]) bola(g, W * 0.84, H * 0.16, H * 0.055, '#fffbe6', '#ffe9a3');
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

  function detalles(w, u, X, Y, vx) {
    // A second, slower layer behind the platforms gives each world a different skyline.
    const start = Math.floor(cam.x / 8) - 1;
    for (let i = start; i <= start + vx / 8 + 3; i++) {
      const a = X(i * 8 + 1.5);
      if (w === 5) {
        g.strokeStyle = '#105f4e99';
        g.lineWidth = u * 0.06;
        g.beginPath();
        g.moveTo(a, -10);
        g.quadraticCurveTo(a - u, H * 0.32, a + 0.8 * u, H * 0.42);
        g.stroke();
        for (let k = 0; k < 5; k++) {
          const y = H * (0.11 + k * 0.06);
          g.fillStyle = k % 2 ? '#158761a6' : '#4eb87299';
          g.beginPath();
          g.ellipse(a + (k % 2 ? 0.35 : -0.35) * u, y, u * 0.44, u * 0.17, k % 2 ? 0.6 : -0.6, 0, 7);
          g.fill();
        }
      } else if (w === 6) {
        g.fillStyle = '#161537c4';
        g.beginPath();
        g.moveTo(a - 2 * u, -10);
        g.lineTo(a, H * (i % 2 ? 0.25 : 0.32));
        g.lineTo(a + u, H * 0.11);
        g.lineTo(a + 2 * u, H * 0.21);
        g.lineTo(a + 4 * u, -10);
        g.fill();
      } else if (w === 7) {
        g.drawImage(S.nube, a, Y(3.7), u * 3.4, u * 1.7);
        g.drawImage(S.globo, a + 4 * u, Y(5.3), u * 1.7, u * 2.3);
      }
      const float = calma ? 0 : Math.sin(J.t * 1.6 + i) * 0.12;
      const r = u * 0.05;
      for (let k = 0; k < 4; k++) {
        const x = a + (k * 1.9) * u;
        const y = Y(1.2 + k * 0.9 + float);
        g.fillStyle = w === 5 ? '#ffff7d' : '#ffffffa1';
        g.beginPath();
        g.arc(x, y, r, 0, 7);
        g.fill();
      }
    }
  }

  function dibujaCaja(c, x, y, u) {
    const b = c.g > 0 ? Math.sin((c.g / 0.32) * Math.PI) * 0.35 : 0;
    const top = y - b * u;
    g.drawImage(S[c.ab ? 'vacio' : 'regalo'], x, top, u, u);
    if (!c.ab) {
      const scale = calma ? 0.58 : 0.58 + Math.sin(J.t * 4 + c.x) * 0.04;
      g.drawImage(S['bonus-' + c.c], x + u * (1 - scale) / 2, y + 0.34 * u, u * scale, u * scale);
      if (nivel === 1 && c === L.ca[0] && J.s.x < c.x + 1) {
        const offset = calma ? 0 : Math.sin(J.t * 5) * 0.08 * u;
        g.save();
        g.translate(x + u / 2, y + u * 1.25 + offset);
        g.lineJoin = g.lineCap = 'round';
        g.beginPath();
        g.moveTo(-u * 0.14, u * 0.14);
        g.lineTo(0, 0);
        g.lineTo(u * 0.14, u * 0.14);
        g.moveTo(0, 0);
        g.lineTo(0, u * 0.32);
        g.strokeStyle = '#1b3a4b';
        g.lineWidth = u * 0.13;
        g.stroke();
        g.strokeStyle = '#fff';
        g.lineWidth = u * 0.064;
        g.stroke();
        g.restore();
      }
      return;
    }
    if (!(c.show > 0)) return;
    const t = 1 - c.show / 1.1;
    const h = y - u * (0.75 + Math.min(1,t * 3) * 0.8);
    g.save();
    g.globalAlpha = Math.min(1, c.show * 4);
    g.drawImage(S['bonus-' + c.reward], x + 0.05 * u, h, 0.9 * u, 0.9 * u);
    g.font = '700 ' + Math.max(17 * D, u * 0.48) + 'px Fredoka, sans-serif';
    g.textAlign = 'center';
    g.lineWidth = 5 * D;
    g.strokeStyle = '#1b3a4b';
    g.strokeText(bonus[c.reward], x + u / 2, h - u * 0.1);
    g.fillStyle = '#fff';
    g.fillText(bonus[c.reward], x + u / 2, h - u * 0.1);
    g.restore();
  }
  function pinta(dt) {
    const w = mundo(nivel),
      m = worlds[w],
      s = J.s,
      ve = W < H,
      u = Math.min(H / 9.5, W / (ve ? 7.4 : 12.5)),
      q = m.c.map(hx).concat(m.mon.map(hx));
    cielo = q;
    const vx = W / u;
    cam.x += (Math.max(0, s.x - vx * (ve ? 0.34 : 0.36) + s.m * 0.7) - cam.x) * Math.min(1, dt * 6);
    cam.y += (Math.max(0, s.y - 2.4) - cam.y) * Math.min(1, dt * 4);
    const base = H * (ve ? 0.6 : 0.78),
      X = (x) => (x - cam.x) * u,
      Y = (y) => base - (y - cam.y) * u,
      sa = calma ? 0 : J.sac * u * 0.4;
    g.setTransform(
      1,
      0,
      0,
      1,
      Math.round((Math.random() - 0.5) * sa),
      Math.round((Math.random() - 0.5) * sa),
    );
    fondoMundo(m, cam.x + nivel * 40, u, base, Y(0) + u * 0.4);
    detalles(w, u, X, Y, vx);
    const [t0, t1, t2] = TIE[w],
      vi = (x, wd = 1) => x + wd > cam.x - 1 && x < cam.x + vx + 1;
    {
      const y = Y(-0.75);
      g.fillStyle = ['#3b9ae0', '#1f9fc4', '#5d9fd8', '#e76aa8', '#2b2f7d', '#176c60', '#271b58', '#89bcf2'][w];
      g.fillRect(-30, y, W + 60, H - y + 60);
      g.fillStyle = '#ffffff55';
      for (let i = -1; i < vx + 2; i++) {
        const a = X(Math.floor(cam.x) + i) + Math.sin(J.t * 2 + i) * u * 0.1;
        g.beginPath();
        g.ellipse(a + u * 0.5, y + u * 0.05, u * 0.42, u * 0.09, 0, 0, 7);
        g.fill();
      }
    }
    for (const o of L.su)
      if (vi(o.x, o.w)) {
        const x = X(o.x),
          y = Y(o.y),
          wd = o.w * u;
        if (o.slope) {
          const end = Y(groundY(o, o.x + o.w));
          g.fillStyle = gr(g, 0, Math.min(y, end), 0, Math.max(y, end) + u * 2, t1, t2);
          g.beginPath();
          g.moveTo(x, y);
          g.lineTo(x + wd, end);
          g.lineTo(x + wd, H + 60);
          g.lineTo(x, H + 60);
          g.closePath();
          g.fill();
          g.strokeStyle = t0;
          g.lineWidth = u * 0.2;
          g.beginPath();
          g.moveTo(x, y + u * 0.09);
          g.lineTo(x + wd, end + u * 0.09);
          g.stroke();
          continue;
        }
        if (o.t) {
          const h = Y(o.y - (o.y - 0)) - y + u * 0.2,
            b = L.su.find((k) => !k.t && o.x >= k.x && o.x < k.x + k.w),
            hh = Y(b ? b.y : 0) - y + 2;
          g.fillStyle = gr(g, x, 0, x + wd, 0, '#c08a5c', '#8a5a37', '#5f3a20');
          g.beginPath();
          rr(g, x, y, wd, hh, [u * 0.14, u * 0.14, 0, 0]);
          g.fill();
          g.fillStyle = '#e9c596';
          g.beginPath();
          g.ellipse(x + wd / 2, y + u * 0.1, wd * 0.5, u * 0.16, 0, 0, 7);
          g.fill();
          g.strokeStyle = '#b98457';
          g.lineWidth = u * 0.03;
          for (const r of [0.33, 0.17]) {
            g.beginPath();
            g.ellipse(x + wd / 2, y + u * 0.1, wd * r, u * 0.1 * r * 2.6, 0, 0, 7);
            g.stroke();
          }
          continue;
        }
        g.fillStyle = gr(g, 0, y, 0, y + u * 3.6, t1, t2);
        g.beginPath();
        rr(g, x, y, wd, H - y + 60, u * 0.22);
        g.fill();
        // Pebbles and highlights follow the terrain rather than the camera.
        const left = Math.max(0, Math.floor(cam.x - o.x));
        const right = Math.min(o.w, left + vx + 3);
        for (let i = left; i < right; i++) {
          const px = x + (i + 0.5) * u;
          const py = y + (0.66 + (i * 13 % 5) * 0.23) * u;
          g.fillStyle = '#13244326';
          g.beginPath();
          g.ellipse(px, py, u * 0.24, u * 0.14, i * 0.35, 0, 7);
          g.fill();
          g.fillStyle = '#fff3cd38';
          g.beginPath();
          g.ellipse(px - u * 0.045, py - u * 0.05, u * 0.16, u * 0.075, i * 0.35, 0, 7);
          g.fill();
          g.fillStyle = '#fff6dc29';
          g.beginPath();
          g.arc(px - u * 0.27, py + u * 0.32, u * 0.07, 0, 7);
          g.fill();
          if (i % 3 === 0) {
            const floor = y + u * (2.3 + (i % 5) * 0.22);
            g.fillStyle = '#12263614';
            g.beginPath();
            g.ellipse(px, floor, u * 0.63, u * 0.24, -0.32, 0, 7);
            g.fill();
          }
        }
        g.fillStyle = gr(g, 0, y, 0, y + u * 0.46, '#ffffff90', t0);
        g.beginPath();
        rr(g, x - u * 0.06, y - u * 0.05, wd + u * 0.12, u * 0.36, u * 0.17);
        g.fill();
        g.fillStyle = t0;
        for (let i = 0.3; i < o.w - 0.2; i += 0.62) {
          g.beginPath();
          g.arc(x + i * u, y + u * 0.3, u * 0.16, 0, 7);
          g.fill();
        }
        for (let i = left; i < right; i++) {
          if ((i + Math.floor(o.x)) % 3 !== 0) continue;
          const px = x + (i + 0.33) * u;
          const tip = y - u * 0.17;
          g.fillStyle = t0;
          g.beginPath();
          g.moveTo(px, y);
          g.quadraticCurveTo(px - u * 0.26, tip, px - u * 0.21, tip - u * 0.09);
          g.lineTo(px, tip);
          g.lineTo(px + u * 0.09, tip - u * 0.11);
          g.lineTo(px + u * 0.12, tip);
          g.lineTo(px + u * 0.28, tip - u * 0.02);
          g.lineTo(px + u * 0.19, y);
          g.fill();
        }
        g.fillStyle = '#ffffff70';
        g.beginPath();
        rr(g, x + u * 0.08, y, wd - u * 0.16, u * 0.08, u * 0.04);
        g.fill();
      }
    for (const p of L.pl)
      if (vi(p.x, p.w)) {
        const x = X(p.x),
          y = Y(p.y),
          wd = p.w * u;
        if (p.muelle) {
          g.drawImage(S.resorte, x, y, wd, u * 0.5);
          continue;
        }
        if (p.llave) {
          g.save();
          g.lineWidth = 0.06 * u;
          if (p.llave.ab) {
            g.fillStyle = gr(g, 0, y, 0, y + u * 0.5, '#fbffca', '#89e799', '#168774');
            g.beginPath();
            rr(g, x, y, wd, u * 0.35, u * 0.16);
            g.fill();
            g.strokeStyle = '#fff';
          } else {
            g.strokeStyle = '#ffffffda';
            g.setLineDash([u * 0.19, u * 0.15]);
          }
          g.strokeRect(x, y, wd, 0.35 * u);
          g.restore();
          continue;
        }
        g.fillStyle = gr(g, 0, y, 0, y + u * 0.6, t1, t2);
        g.beginPath();
        rr(g, x, y, wd, u * 0.52, u * 0.24);
        g.fill();
        g.fillStyle = t0;
        g.beginPath();
        rr(g, x - u * 0.05, y - u * 0.04, wd + u * 0.1, u * 0.3, u * 0.15);
        g.fill();
        g.fillStyle = '#ffffff80';
        g.beginPath();
        rr(g, x + u * 0.1, y + u * 0.01, wd - u * 0.2, u * 0.07, u * 0.04);
        g.fill();
      }
    for (let i = 1; i < L.ban.length; i++)
      if (vi(L.ban[i])) {
        const o = L.su.find((o) => !o.t && L.ban[i] >= o.x && L.ban[i] <= o.x + o.w),
          b = o ? o.y : 0,
          x = X(L.ban[i]),
          k = J.ck >= i;
        g.fillStyle = '#1B3A4B';
        g.fillRect(x - u * 0.03, Y(b + 1.95), u * 0.16, u * 1.95);
        g.fillStyle = '#fff';
        g.fillRect(x, Y(b + 1.92), u * 0.1, u * 1.92);
        g.strokeStyle = '#1B3A4B';
        g.lineWidth = u * 0.07;
        g.lineJoin = 'round';
        g.fillStyle = k ? '#ffc21f' : '#e5383b';
        g.beginPath();
        g.moveTo(x + u * 0.1, Y(b + 1.9));
        g.lineTo(x + u * 1.05, Y(b + 1.5) + Math.sin(J.t * 6) * u * 0.05);
        g.lineTo(x + u * 0.1, Y(b + 1.1));
        g.closePath();
        g.stroke();
        g.fill();
      }
    if (vi(L.largo, 6)) g.drawImage(S.casita, X(L.largo + 0.2), Y(L.fin) - u * 4.9, u * 4.5, u * 4.93);
    for (const c of L.ca)
      if (vi(c.x)) {
        dibujaCaja(c, X(c.x), Y(c.y + 1), u);
      }
    for (const z of L.mo)
      if (!z.ok && (!z.llave || z.llave.ab) && vi(z.x)) {
        const k = Math.abs(Math.cos(J.t * 3 + z.x * 0.4)) * 0.3 + 0.7;
        g.drawImage(
          S.estrella,
          X(z.x) - u * 0.3 * k,
          Y(z.y + 0.3 + Math.sin(J.t * 4 + z.x) * 0.05),
          u * 0.6 * k,
          u * 0.6,
        );
      }
    for (const ball of L.balls) {
      if (ball.done || (!ball.started && ball.wait > 1.1)) continue;
      if (ball.started && X(ball.x) > W - 0.44 * u) {
        // The crest can be beyond the edge of a phone in portrait mode.
        g.save();
        g.translate(W - 0.48 * u, Y(ball.y + 0.44));
        bola(g, 0, 0, 0.34 * u, '#ffceb5', '#ee6c47', '#a42943');
        g.font = 'bold ' + u * 0.48 + 'px Fredoka, sans-serif';
        g.textAlign = 'center';
        g.fillStyle = '#fff';
        g.fillText('!', 0, u * 0.16);
        g.restore();
        continue;
      }
      if (!vi(ball.x - 1, 2)) continue;
      g.save();
      g.translate(X(ball.x), Y(ball.y + 0.44));
      if (ball.started && ball.wait > 0) {
        g.font = 'bold ' + u * 0.52 + 'px Fredoka, sans-serif';
        g.textAlign = 'center';
        g.fillStyle = '#842a42';
        g.fillText('!', 0, -u * 0.58);
      }
      g.rotate((ball.x - ball.ramp.x) / 0.44);
      bola(g, 0, 0, u * 0.44, '#ffceb5', '#ee6c47', '#a42943');
      g.strokeStyle = '#ffe297';
      g.lineWidth = u * 0.09;
      g.beginPath();
      g.ellipse(0, 0, u * 0.19, u * 0.4, 0, 0, 7);
      g.stroke();
      g.restore();
    }
    for (const f of J.flowers) {
      if (f.t <= 0) continue;
      g.save();
      g.translate(X(f.x), Y(f.y));
      g.rotate(f.t * 10);
      g.drawImage(S['bonus-flor'], -u * 0.27, -u * 0.27, u * 0.54, u * 0.54);
      g.restore();
    }
    for (const b of L.bi)
      if (vi(b.x - 1, 2) && (!b.k || b.k < 0.5)) {
        const a = b.k ? 1 - b.k / 0.5 : 1,
          wd = u * (b.t === 'abeja' ? 1.15 : 1.2),
          im = S[b.t],
          h = ((wd * im.height) / im.width) * (b.k ? 0.35 : 1 + Math.sin(J.t * 8 + b.f) * 0.05);
        g.save();
        g.globalAlpha = a;
        g.translate(X(b.x), Y(b.y) + (b.t === 'abeja' ? u * 0.1 : u * 0.06));
        if (b.aviso && !b.k) {
          g.fillStyle = '#fb5739';
          g.strokeStyle = '#fff';
          g.lineWidth = u * 0.08;
          g.beginPath();
          g.arc(0, -h - 0.3 * u, u * 0.21, 0, 7);
          g.fill();
          g.stroke();
          g.fillStyle = '#fff';
          g.font = '700 ' + u * 0.36 + 'px Fredoka, sans-serif';
          g.textAlign = 'center';
          g.fillText('!', 0, -h - 0.18 * u);
        }
        if (b.d > 0) g.scale(-1, 1);
        g.drawImage(im, -wd / 2, -h, wd, h);
        g.restore();
      }
    if (J.modo === 'muere' && J.falla) {
      g.strokeStyle = '#ff3b30';
      g.lineWidth = u * 0.1;
      g.beginPath();
      g.arc(X(J.falla.x), Y(J.falla.y + 0.4), u * (0.8 + Math.sin(J.t * 18) * 0.06), 0, 7);
      g.stroke();
    }
    /* el amigo camina con pies y lazo */
    {
      const x = X(s.x),
        y = Y(s.y),
        r = u * 0.4,
        sq = J.sq > 0 ? 0.12 : J.sq < 0 ? -0.12 : 0,
        c = AMIGOS[datos.k];
      g.fillStyle = '#0b1d3330';
      if (s.su) {
        g.beginPath();
        g.ellipse(x, y + u * 0.03, u * 0.36, u * 0.08, 0, 0, 7);
        g.fill();
      }
      if (s.escudo || s.iman > 0) {
        g.fillStyle = s.escudo ? '#60e5ff4d' : '#b47cff2b';
        g.strokeStyle = s.escudo ? '#38d5f6' : '#e292ff';
        g.lineWidth = u * 0.055;
        g.beginPath();
        g.arc(x, y - u * 0.52, u * 0.68, 0, 7);
        g.fill();
        g.stroke();
      }
      if (!(J.inm > 0 && ((J.t * 14) | 0) % 2)) {
        g.save();
        g.translate(x, y);
        g.scale(s.m, 1);
        for (const k of [0, 1]) {
          const f = J.pie + k * Math.PI,
            co = s.su && Math.abs(s.vx) > 1;
          bola(
            g,
            (co ? Math.cos(f) * u * 0.2 : (k ? 0.15 : -0.15) * u) + (s.su ? 0 : (k ? 0.12 : -0.12) * u),
            -(co ? Math.max(0, Math.sin(f)) * u * 0.16 : 0) - u * 0.07 - (s.su ? 0 : u * (k ? 0.02 : 0.1)),
            u * 0.13,
            c[1],
            c[2],
            c[3],
          );
        }
        g.translate(0, -u * 0.14 + (s.su && Math.abs(s.vx) > 1 ? Math.abs(Math.sin(J.pie)) * -u * 0.05 : 0));
        g.rotate(s.su ? s.vx * s.m * 0.012 : s.vy * -0.012);
        g.scale(1 - sq, 1 + sq);
        const e = (r * 2 * 200) / 124;
        if (s.vu > 0) {
          g.fillStyle = '#e8f8ffd8';
          for (const k of [-1, 1]) {
            g.save();
            g.translate(k * u * 0.32, -u * 0.5);
            g.rotate(k * (-0.5 + Math.sin(J.t * 24) * 0.5));
            g.beginPath();
            g.ellipse(k * u * 0.26, 0, u * 0.34, u * 0.15, 0, 0, 7);
            g.fill();
            g.restore();
          }
        }
        g.drawImage(S['o' + datos.k], -e / 2, -r - e * 0.56, e, e);
        g.fillStyle = '#e5383b';
        g.beginPath();
        g.moveTo(0, -u * 0.08);
        g.lineTo(-u * 0.2, -u * 0.18);
        g.lineTo(-u * 0.2, u * 0.03);
        g.closePath();
        g.moveTo(0, -u * 0.08);
        g.lineTo(u * 0.2, -u * 0.18);
        g.lineTo(u * 0.2, u * 0.03);
        g.closePath();
        g.fill();
        bola(g, 0, -u * 0.08, u * 0.06, '#ff9a8a', '#e5383b', '#9c1420');
        g.restore();
      }
    }
    for (const p of par) {
      g.globalAlpha = Math.min(1, p.t * 3);
      g.fillStyle = p.c;
      g.beginPath();
      g.arc(X(p.x), Y(p.y), p.r * u, 0, 7);
      g.fill();
    }
    g.globalAlpha = 1;
    corazones(J.vida, AJ.corazones, J.t);
    if ((s.vu > 0 || s.iman > 0) && J.modo === 'juega') {
      g.fillStyle = '#fff';
      const wd = u * 1.1;
      g.fillRect(X(s.x) - wd / 2, Y(s.y + 1.35), wd, u * 0.12);
      g.fillStyle = s.vu > 0 ? '#35b8ff' : '#954ada';
      const remaining = s.vu > 0 ? s.vu / AJ.vueloVozS : s.iman / 7;
      g.fillRect(X(s.x) - wd / 2, Y(s.y + 1.35), wd * Math.min(1, remaining), u * 0.12);
    }
    pintaLetreros(H * (ve ? 0.3 : 0.32));
  }
  let hA = '';
  function pintaHud() {
    flowerButton.classList.toggle('charging', J.cooldown > 0);
    flowerButton.classList.toggle('bouquet', J.bouquet > 0);
    if (!L) return;
    const p = J.modo === 'pasa' ? 100 : Math.max(0, Math.min(100, (J.s.x / L.largo) * 100)),
      s = (p | 0) + '|' + datos.s + '|' + nivel;
    if (s === hA) return;
    hA = s;
    $('barra').style.width = p + '%';
    $('mon').textContent = datos.s;
    $('lugar').textContent = nivel;
    $('barra').style.background = worlds[mundo(nivel)].color || TIE[mundo(nivel)][0];
    $('luego').textContent = nivel + 1;
  }
  /* teclado, control de TV y botones para el dedo */
  const TE = { ArrowLeft: 'l', ArrowRight: 'r', ArrowUp: 'j', ' ': 'j', Enter: 'j', OK: 'j', a: 'l', d: 'r', w: 'j', f: 'f', F: 'f' };
  addEventListener('keyup', (e) => {
    if (TE[e.key]) K[TE[e.key]] = 0;
  });
  function cancelGesture() {
    K.l = K.r = K.j = K.f = 0;
    J.toque = false;
    document.querySelectorAll('.mandos .on').forEach(b => b.classList.remove('on'));
  }
  addEventListener('blur', cancelGesture);
  document.body.insertAdjacentHTML(
    'beforeend',
    '<div class="mandos">' +
      [
        ['l', 'M34 14 14 32l20 18M16 32h36'],
        ['r', 'M30 14l20 18-20 18M48 32H12'],
        ['f', ''],
        ['j', 'M14 32 32 14l18 18M32 16v36'],
      ]
        .map(
          ([k, d]) => k === 'f'
            ? `<button data-k="f" tabindex="-1"><img alt="" src="${S['bonus-flor'].toDataURL()}"></button>`
            : `<button data-k="${k}" tabindex="-1"><svg viewBox="0 0 64 64" fill="none" stroke="#1B3A4B" stroke-width="8" stroke-linecap="round" stroke-linejoin="round"><path d="${d}"/></svg></button>`,
        )
        .join('') +
      '</div>',
  );
  const flowerButton = document.querySelector('.mandos [data-k="f"]');
  for (const b of document.querySelectorAll('.mandos button')) {
    b.setAttribute(
      'aria-label',
      {
        l: LANG === 'es' ? 'Izquierda' : 'Left',
        r: LANG === 'es' ? 'Derecha' : 'Right',
        f: LANG === 'es' ? 'Lanzar flor' : 'Throw flower',
        j: LANG === 'es' ? 'Saltar' : 'Jump',
      }[b.dataset.k],
    );
    const p = (v) => (e) => {
      e.preventDefault();
      audio();
      if (v && b.dataset.k === 'f') lanzar();
      if (v && b.dataset.k === 'j') J.toque = true;
      K[b.dataset.k] = v;
      b.classList.toggle('on', !!v);
    };
    b.addEventListener('pointerdown', (e) => {
      b.setPointerCapture(e.pointerId);
      p(1)(e);
    });
    for (const v of ['pointerup', 'pointercancel', 'lostpointercapture']) b.addEventListener(v, p(0));
  }
  const tecla = (k) => {
    if (!TE[k]) return false;
    if (J.modo === 'juega') {
      K[TE[k]] = 1;
      if (TE[k] === 'f') lanzar();
      if (TE[k] === 'j') J.toque = true;
    }
    return true;
  };
  const PRUEBA = {
    fis,
    groundY,
    AL,
    PA,
    get L() {
      return L;
    },
    K,
    crea,
    llega,
    nivelDe,
  };

  return {
    title: LANG === 'es' ? 'La aventura de Mochi' : "Mochi’s Adventure",
    worlds,
    T,
    AJ,
    J,
    actualiza,
    pinta,
    pintaHud,
    arranca,
    portrait: portrait(),
    suspend: cancelGesture,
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
      K.l = K.r = K.j = 0;
      dice({ s: T.niv + ' ' + nivel, b: nomS(nivel), t: 1.2, g: 0.9 });
      cv.focus({ preventScroll: true });
    },
    get test() {
      return PRUEBA;
    },
  };
};
