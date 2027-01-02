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
  fuegos,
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
    ...{
      es: {
        w: ['Ciudad de luces', 'Bahía', 'Hielo', 'Caramelo', 'Medianoche'],
        casi: '¡Casi!',
        ya: '¡YA!',
        sigue: 'Desde la bandera',
        perfecto: '¡PERFECTO!',
        sinfin: 'Sin fin', record:'Récord', record2:'¡Nuevo récord!',
      },
      en: {
        w: ['City lights', 'The bay', 'Ice', 'Candy', 'Midnight'],
        casi: 'So close!',
        ya: 'GO!',
        sigue: 'Back to the flag',
        perfecto: 'PERFECT!',
        sinfin: 'Endless', record:'Record',record2:'New record!',
      },
    }[LANG],
  };
  const { dif, sabor, nomS } = difficulty;
  const AJ = {
    porMundo: 4,
    get niveles() {
      return Math.ceil((datos.n + 80) / 20) * 20;
    },
    carril: 0.62,
    radio: 1000,
    seg: 200,
    ver: 125,
    camH: 1000,
    camD: 0.84,
    carroZ: 1000,
    vel: (n) => 6500 + 4200 * (1 - Math.exp(-n / 26)),
    compas: (n) => 0.5 - 0.1 * (1 - Math.exp(-n / 30)),
    pulsos: (n) => 56 + Math.min(56, n * 3),
    hueco: (n) => (n < 3 ? 2.5 : n < 8 ? 2 : n < 16 ? 1.5 : 1), // en pulsos de la música
    turboVel: 1.45,
    turboS: 3,
    turboVozS: 4.8,
    racha: 14,
    corazones: 3,
    paradaCada: 5,
  };
  const SAB = [
      [3, '¡Lluvia de gemas!', 'Gem rain!', { op: ['linea', 'zig'] }],
      [3, '¡Pura curva!', 'All curves!', { cu: 1.7 }],
      [4, '¡A saltar!', 'Jump time!', { op: ['salto'] }],
      [6, '¡Escoge el camino!', 'Pick your lane!', { op: ['dos'] }],
      [7, '¡Zigzag!', 'Zigzag!', { op: ['eses', 'uno'] }],
      [8, '¡Turbo!', 'Turbo!', { v: 1.12 }],
      [11, '¡Doble salto!', 'Double jump!', { op: ['doble'] }],
    ],
    GRAN = { v: 1.05, largo: 1.2, cu: 1.3 };
  difficulty.configure(SAB, GRAN);
  let W,
    H,
    D,
    nivel = 1;

  // The garage renders each friend's car once, at a size suitable for high-density screens.
  function polygon(ctx, points, fill, stroke, width = 1) {
    ctx.beginPath();
    for (const [x, y] of points) ctx.lineTo(x, y);
    ctx.closePath();
    ctx.fillStyle = fill;
    ctx.fill();
    if (stroke) {
      ctx.strokeStyle = stroke;
      ctx.lineWidth = width;
      ctx.stroke();
    }
  }

  const chrome = (x, y, h, tone) => gr(x, 0, y, 0, y + h,
    '#ffffff', '#a8e6ff', '#415190', '#0d1534', tone, '#ffd7fa', '#6d2470', '#101027');
  AMIGOS.forEach((friend, i) => sp('n' + i, 640, 400, (x) => {
    x.scale(2, 2);
    const trim = i === 0 ? '#28efff' : friend[2];
    const body = gr(x, 0, 55, 0, 179,
      '#e7ffff', '#45e2ff', '#2749bd', '#1b1358', '#622f9a', '#151636', '#09091c');
    const edge = gr(x, 0, 0, 320, 0, '#fe3cb0', '#a970ff', trim, '#74dfff', '#ff6ec6');
    const plate = chrome(x, 153, 18, trim);
    // Deep wheel wells and a polished rim on each side.
    for (const side of [-1, 1]) {
      x.save();
      x.translate(160 + side * 119, 0);
      x.scale(side, 1);
      x.fillStyle = '#060719';
      x.beginPath();
      rr(x, -21, 131, 43, 58, 8);
      x.fill();
      for (let k = -15; k <= 15; k += 5) {
        x.fillStyle = k > 5 ? '#383463' : '#131329';
        x.fillRect(k, 158, 2, 28);
      }
      polygon(x, [[12, 124], [22, 139], [22, 180], [16, 185]], chrome(x, 122, 63, '#fa59cc'));
      polygon(x, [[-48, 80], [-14, 72], [8, 75], [6, 83], [-35, 93]], plate, '#151037', 3);
      x.restore();
    }
    // Glass canopy and louvers.
    polygon(x, [[45, 119], [74, 62], [98, 49], [222, 49], [246, 62], [275, 119]], body, '#090c22', 5);
    polygon(x, [[60, 105], [85, 62], [101, 55], [219, 55], [235, 62], [260, 105]],
      gr(x, 0, 51, 0, 103, '#97f8ff', '#2646a4', '#0e0932', '#101133'), trim, 2);
    for (let k = 0; k < 4; k++) {
      const y = 68 + k * 10;
      polygon(x, [[84 - k * 5, y], [236 + k * 5, y], [237 + k * 5, y + 5], [83 - k * 5, y + 5]], '#060921');
      x.fillStyle = '#8ebfff';
      x.fillRect(84 - k * 5, y, 152 + k * 10, 1);
    }
    x.drawImage(S['o' + i], 102, -12, 116, 116);
    // Wide fenders, recessed glass and reflected bands of light.
    polygon(x, [[22, 103], [47, 90], [70, 87], [91, 101], [229, 101], [250, 87], [273, 90],
      [298, 103], [300, 149], [280, 173], [40, 173], [20, 149]], body, '#09071a', 5);
    for (const side of [-1, 1]) {
      x.save();
      x.translate(160, 0);
      x.scale(side, 1);
      polygon(x, [[69, 101], [89, 88], [112, 91], [138, 104], [118, 119], [87, 113]], chrome(x, 90, 30, trim));
      polygon(x, [[114, 116], [139, 104], [139, 149], [120, 168], [118, 145]], gr(x, 120, 0, 142, 0,
        '#230a47', '#fb2dd2', '#ffa6f4', '#4634a7'), '#0e1035', 2);
      polygon(x, [[75, 108], [93, 98], [119, 101], [122, 104], [98, 103]], '#d8ffff');
      x.restore();
    }
    polygon(x, [[28, 112], [50, 107], [270, 107], [292, 112], [279, 149], [41, 149]], '#06091e', edge, 2);
    // Thin chrome spoiler and hot pink light bars.
    polygon(x, [[39, 94], [281, 94], [289, 102], [31, 102]], chrome(x, 94, 10, '#4eeaff'), '#090d26', 2);
    x.fillStyle = '#a4fbff';
    x.fillRect(43, 95, 234, 1.5);
    x.shadowColor = '#ff0062';
    x.shadowBlur = 18;
    for (const q of [43, 186]) {
      for (let j = 0; j < 3; j++) {
        x.fillStyle = '#ff146a';
        x.fillRect(q + j * 2, 116 + 8 * j, 91 - 2 * j, 5);
        x.fillStyle = '#fff3fc';
        x.fillRect(q + 2 + j * 2, 117 + 8 * j, 87 - 2 * j, 1.5);
      }
    }
    x.shadowBlur = 0;
    polygon(x, [[159, 114], [172, 126], [160, 140], [148, 126]], plate, '#bbf8ff', 1);
    polygon(x, [[52, 152], [268, 152], [280, 166], [252, 175], [68, 175], [40, 166]], '#0a0923', edge, 2);
    x.fillStyle = plate;
    x.fillRect(45, 150, 230, 6);
    for (let k = -3; k <= 3; k++) {
      x.fillStyle = '#353058';
      x.fillRect(158 + k * 12, 158, 4, 15);
    }
    for (const q of [90, 230]) {
      x.fillStyle = chrome(x, 153, 28, trim);
      x.beginPath();
      rr(x, q - 22, 156, 44, 20, 8);
      x.fill();
      x.fillStyle = '#0b0a23';
      x.beginPath();
      rr(x, q - 18, 158, 36, 15, 6);
      x.fill();
      x.shadowColor = trim;
      x.shadowBlur = 16;
      x.fillStyle = trim;
      x.fillRect(q - 15, 162, 30, 6);
      x.fillStyle = '#ffffff';
      x.fillRect(q - 11, 163, 22, 2);
      x.shadowBlur = 0;
    }
  }));

  const luz = (x, s, b, f) => {
    x.shadowColor = s;
    x.shadowBlur = b;
    x.strokeStyle = s;
    x.lineWidth = 9;
    f();
    x.stroke();
    x.shadowBlur = 0;
    x.strokeStyle = '#fff';
    x.lineWidth = 3;
    x.stroke();
  };
  sp('muro', 340, 190, (x) => {
    x.fillStyle = '#3d0718e0';
    x.beginPath();
    rr(x, 22, 52, 296, 116, 16);
    x.fill();
    for (let i = 0; i < 5; i++)
      luz(x, '#ff3b5c', 18, () => {
        x.beginPath();
        x.moveTo(48 + i * 58, 152);
        x.lineTo(78 + i * 58, 70);
      });
    luz(x, '#ff3b5c', 26, () => {
      x.beginPath();
      rr(x, 22, 52, 296, 116, 16);
    });
  });
  sp('puas', 300, 200, (x) => {
    for (let i = 0; i < 3; i++) {
      x.fillStyle = '#3d0718';
      x.beginPath();
      x.moveTo(30 + i * 82, 176);
      x.lineTo(70 + i * 82, 56);
      x.lineTo(110 + i * 82, 176);
      x.closePath();
      x.fill();
      luz(x, '#ff3b5c', 22, () => {
        x.beginPath();
        x.moveTo(30 + i * 82, 176);
        x.lineTo(70 + i * 82, 56);
        x.lineTo(110 + i * 82, 176);
        x.closePath();
      });
    }
  });
  sp('gema', 170, 170, (x) => {
    luz(x, '#46e6ff', 26, () => {
      x.beginPath();
      rr(x, 34, 34, 102, 102, 18);
    });
    x.fillStyle = '#46e6ff55';
    x.fill();
    x.drawImage(S.estrella, 42, 40, 86, 86);
  });
  const PN = [
    {
      c: ['#070525', '#6326c8', '#ff4eb0'],
      s: ['#ffe27a', '#ff5f9e'],
      l: '#15f3ff',
      l2: '#ff2da9',
      g: '#0a0c2c',
      r: '#160943',
    },
    {
      c: ['#041e40', '#0a5a8a', '#7af0e0'],
      s: ['#fff6c0', '#ff9a5a'],
      l: '#30d8ff',
      l2: '#ffd84d',
      g: '#04182e',
      r: '#0a2240',
    },
    {
      c: ['#0a0f38', '#2a3f9a', '#b8d4ff'],
      s: ['#ffffff', '#8ab4ff'],
      l: '#9cc0ff',
      l2: '#ff7ad1',
      g: '#0a1236',
      r: '#151f4a',
    },
    {
      c: ['#2a0838', '#8a1f7a', '#ffb0d8'],
      s: ['#fff0a8', '#ff6fae'],
      l: '#ff7ad1',
      l2: '#7ee0ff',
      g: '#220a32',
      r: '#301244',
    },
    {
      c: ['#0a0420', '#3a1470', '#ff7a4a'],
      s: ['#ffd84d', '#ff3b7a'],
      l: '#b48aff',
      l2: '#46e6ff',
      g: '#0c0624',
      r: '#1a1038',
    },
  ];
  // Draw the Art Deco façades and palm leaves once. Only their projections change in play.
  sp('palm', 460, 630, (x) => {
    x.fillStyle = '#090921';
    x.strokeStyle = '#f359bf';
    x.lineWidth = 3;
    x.beginPath();
    x.moveTo(183, 626);
    x.bezierCurveTo(188, 420, 201, 316, 233, 152);
    x.lineTo(250, 154);
    x.bezierCurveTo(214, 330, 225, 502, 216, 626);
    x.closePath();
    x.fill();
    x.stroke();
    // Fronds have drooping tips and alternating leaflets instead of a radial silhouette.
    for (const [endX, endY, crown, color] of [
      [20, 245, 104, '#ff4ea3'], [446, 252, 83, '#30ebff'],
      [63, 134, 49, '#fc84cb'], [404, 119, 55, '#28ecff'],
      [140, 65, 20, '#cb60ff'], [306, 47, 10, '#fc74b8'],
      [90, 308, 142, '#d22690'], [378, 324, 153, '#9e64ff'],
      [158, 268, 158, '#6549b0'], [311, 242, 148, '#f15cc5'],
    ]) {
      const startX = 241, startY = 160;
      const control = (startX + endX) * 0.5;
      x.strokeStyle = color;
      x.lineWidth = 2.4;
      x.beginPath();
      x.moveTo(startX, startY);
      x.quadraticCurveTo(control, crown, endX, endY);
      x.stroke();
      const sign = Math.sign(endX - startX);
      for (let k = 0.04; k < 1; k += 0.035) {
        const root = startX + k * (endX - startX);
        const height = (1 - k) ** 2 * startY + 2 * k * (1 - k) * crown + k * k * endY;
        const span = 15 + Math.sin(k * Math.PI) * 49;
        x.fillStyle = '#060821';
        x.beginPath();
        x.moveTo(root, height);
        x.lineTo(root + 11 * sign, height + 2);
        x.quadraticCurveTo(root + 22 * sign, height + span * 0.5, root + 25 * sign, height + span);
        x.lineTo(root + 3 * sign, height + span * 0.32);
        x.closePath();
        x.fill();
      }
    }
  });

  function hotel(x, width, h, p, q, w) {
    const R = azar(31 + w * 9 + q);
    const neon = q % 2 ? p.l : p.l2;
    const accent = q % 2 ? p.l2 : p.l;
    const left = 32, right = width - 34;
    const roof = q === 2 ? 104 : 52;
    const cross = gr(x, left, 0, right, 0, '#080a26', p.c[1], '#202153', '#090721');
    x.fillStyle = cross;
    x.fillRect(left, roof, right - left, h - roof);
    x.fillStyle = '#141139';
    x.fillRect(90, 32, 120, h - 32);
    if (q === 2) {
      x.fillRect(125, 13, 50, 60);
      x.fillStyle = neon;
      x.fillRect(148, 1, 4, 30);
    }
    // Stepped roof, glass panes, vertical fins and curved bands of light.
    for (let k = 0; k < 8; k++) {
      for (let y = roof + 16; y < h - 14; y += 25) {
        x.fillStyle = R() < 0.59 ? '#0a0b29' : (R() < 0.5 ? '#ffba7f' : accent);
        x.fillRect(42 + k * 28, y, 19, 13);
      }
    }
    x.shadowColor = neon;
    x.shadowBlur = 13;
    x.strokeStyle = neon;
    x.lineWidth = 4;
    x.beginPath();
    x.moveTo(left, h);
    x.lineTo(left, roof);
    x.lineTo(90, roof);
    x.lineTo(90, 32);
    x.lineTo(210, 32);
    x.lineTo(210, roof);
    x.lineTo(right, roof);
    x.lineTo(right, h);
    x.stroke();
    x.shadowBlur = 0;
    x.fillStyle = accent;
    for (const k of [90, 104, 196, 210]) x.fillRect(k, 50, 3, h - 50);
    for (let y = roof + 6; y < h - 55; y += 75) {
      x.fillStyle = '#100e37';
      x.fillRect(left - 7, y, right - left + 14, 12);
      x.fillStyle = neon;
      x.fillRect(left - 7, y + 1, right - left + 14, 3);
      x.fillStyle = '#eefbff';
      x.fillRect(left, y + 1, right - left, 1);
    }
    x.fillStyle = gr(x, 0, h - 62, 0, h, neon, '#250f43', '#121030');
    x.fillRect(left, h - 62, right - left, 62);
    x.fillStyle = accent;
    x.fillRect(left, h - 62, right - left, 4);
  }
  PN.forEach((p, w) => {
    for (let q = 0; q < 4; q++) {
      sp('t' + w + q, 300, [560, 430, 640, 500][q], (x, width, h) => hotel(x, width, h, p, q, w));
    }
  });

  // The skyline and the water are separate from the near buildings, so a turn creates parallax.
  function skyline(p, w) {
    const R = azar(49 + w);
    sp('city', 1600, 480, (x, width) => {
      const coast = 312;
      for (let layer = 0; layer < 2; layer++) {
        let left = 0;
        while (left < width) {
          const bw = 23 + R() * 56;
          const centre = Math.abs(left - width / 2) < 220;
          const h = (centre ? 36 : 118) + R() * (centre ? 54 : 145) - layer * 40;
          const y = coast - h;
          const tone = R() < 0.5 ? p.l : p.l2;
          x.fillStyle = layer ? '#090728' : '#261252';
          x.fillRect(left, y, bw, h);
          x.fillRect(left + 7, y - 9, bw - 14, 9);
          if (R() > 0.55) {
            x.fillRect(left + bw * 0.5, y - 34, 2, 34);
            x.fillStyle = '#ffa1da';
            x.fillRect(left + bw * 0.5, y - 35, 3, 3);
          }
          x.fillStyle = tone;
          x.fillRect(left, y, bw, 3);
          for (let row = y + 9; row < coast - 2; row += 12) {
            for (let col = left + 4; col < left + bw - 3; col += 9) {
              if (R() < 0.38) {
                x.fillStyle = R() < 0.3 ? '#fff3b2' : tone;
                x.fillRect(col, row, 4, 3);
              }
            }
          }
          left += bw + 4;
        }
      }
      x.fillStyle = gr(x, 0, coast, 0, 480, '#37115c', '#111861', '#050724');
      x.fillRect(0, coast, width, 168);
      for (let j = 0; j < 750; j++) {
        const y = coast + R() * 162;
        x.fillStyle = (R() < 0.5 ? p.l : p.l2) + (R() < 0.6 ? '66' : '22');
        x.fillRect(R() * width, y, 3 + R() * 48, 1 + R() * 3);
      }
      x.fillStyle = p.l2;
      x.fillRect(0, coast, width, 3);
    });
  }

  function sunset(p) {
    sp('sun', 640, 640, (x) => {
      const halo = x.createRadialGradient(320, 320, 150, 320, 320, 318);
      halo.addColorStop(0, p.s[1] + 'bc');
      halo.addColorStop(1, p.s[1] + '00');
      x.fillStyle = halo;
      x.fillRect(0, 0, 640, 640);
      x.beginPath();
      x.arc(320, 320, 218, 0, Math.PI * 2);
      x.clip();
      x.fillStyle = gr(x, 0, 102, 0, 536, '#fffbd2', p.s[0], '#ff977d', p.s[1], '#ff168e');
      x.fillRect(102, 102, 436, 436);
      for (let k = 0; k < 11; k++) x.clearRect(98, 246 + k * 24, 444, 3 + k * 1.6);
    });
  }

  PN.forEach((p, w) => {
    const m = M[ORDEN[w]];
    m.c = [p.c[0], p.c[1], p.c[2]];
    m.a = p.r;
    m.b = p.g;
    m.p = ['t' + w + '1', 'palm', 't' + w + '0'];
  });
  /* ============ PISTA: todo cae en el pulso de la música ============ */
  function pista(N_, sem = 0, endless = false) {
    const n = dif(N_),
      sa = endless ? {largo:8} : sabor(N_),
      R = azar(N_ * 977 + sem * 31 + 7),
      v = AJ.vel(n) * (sa.v || 1),
      co = AJ.compas(n),
      pz = v * co,
      tot = Math.round(AJ.pulsos(n) * (sa.largo || 1)),
      largo = tot * pz,
      N = ((largo / AJ.seg) | 0) + 300,
      s = [];
    let cu = 0,
      me = 0,
      q = 40,
      fa = R() * 6;
    for (let i = 0; i < N; i++) {
      if (--q < 0) {
        q = (50 + R() * 80) | 0;
        me = R() < 0.25 ? 0 : (R() * 2 - 1) * (2 + Math.min(3, n * 0.14)) * (sa.cu || 1);
      }
      cu += (me - cu) * 0.04;
      const am = Math.min(1, i / 80) * (360 + Math.min(500, n * 24));
      s.push({ c: cu, y: Math.sin(i * 0.045 + fa) * am + Math.sin(i * 0.019) * am, ob: [], pa: [] });
    }
    const ob = [],
      C = [-1, 0, 1],
      pon = (t, b, l, y = 0) => ob.push({ t, z: b * pz, l, x: l * AJ.carril, y });
    const otro = (l) => {
        let k;
        do k = C[(R() * 3) | 0];
        while (k === l);
        return k;
      },
      lado = (l) => (l === 0 ? C[R() < 0.5 ? 0 : 2] : 0);
    let b = 6,
      ul = 0,
      k = 0;
    while (b < tot - 5) {
      const op = ['linea', 'uno', 'zig', 'uno'];
      if (n > 1) op.push('dos', 'dos');
      if (n > 2) op.push('salto');
      if (n > 5) op.push('eses', 'dos', 'salto');
      if (n > 10) op.push('eses', 'doble');
      const p =
        k === 0
          ? 'linea'
          : k === 1
            ? 'uno'
            : sa.op && R() < 0.6
              ? sa.op[(R() * sa.op.length) | 0]
              : op[(R() * op.length) | 0];
      k++;
      if (p === 'linea') {
        for (let i = 0; i < 6; i++) pon('gema', b + i * 0.5, ul);
        b += 2.5;
      } else if (p === 'uno') {
        pon(R() < 0.5 ? 'muro' : 'puas', b, ul);
        const l = lado(ul);
        for (let i = 0; i < 4; i++) pon('gema', b + i * 0.5, l);
        ul = l;
        b += 1.5;
      } else if (p === 'dos') {
        const l = R() < 0.75 ? lado(ul) : ul;
        for (const e of C) if (e !== l) pon(R() < 0.5 ? 'muro' : 'puas', b, e);
        for (let i = 0; i < 3; i++) pon('gema', b + i * 0.5, l);
        ul = l;
        b += 1;
      } else if (p === 'zig') {
        for (let i = 0; i < 5; i++) {
          pon('gema', b + i, ul);
          if (i < 4) ul = lado(ul);
        }
        b += 4;
      } else if (p === 'eses') {
        for (let i = 0; i < 4; i++) {
          const l = lado(ul);
          for (const e of C) if (e !== l) pon('puas', b + i * 1.5, e);
          pon('gema', b + i * 1.5, l);
          ul = l;
        }
        b += 4.5;
      } else if (p === 'salto' || p === 'doble') {
        for (let j = 0; j < (p === 'doble' ? 2 : 1); j++) {
          for (const e of C) pon('muro', b + j * 2.5, e);
          for (let i = -1; i < 2; i++) pon('gema', b + j * 2.5 + i * 0.25, ul, 480);
        }
        b += p === 'doble' ? 2.5 : 0;
        b += 0.5;
      }
      b = Math.ceil((b + AJ.hueco(n)) * 2) / 2;
    }
    for (const o of ob) s[(o.z / AJ.seg) | 0].ob.push(o);
    for (let i = 8; i < N; i += 5)
      for (const L of [-1, 1])
        if (R() < 0.8) s[i].pa.push({ q: (R() * 4) | 0, x: L * (1.9 + R() * 1.2), k: 0.9 + R() * 0.6 });
    for (let i = 12; i < N; i += 18) {
      const side = i % 36 === 12 ? -1 : 1;
      s[i].pa.push({ palm: true, x: side * 1.48, k: 0.86 + (i % 7) * 0.05 });
    }
    for (let j = 8; j * pz < N * AJ.seg; j += 8) s[((j * pz) / AJ.seg) | 0].arco = 1;
    if (!endless) s[(largo / AJ.seg) | 0].meta = 1;
    return {
      n: N_,
      v,
      largo,
      pz,
      s,
      ob,
      ck: [0, 0.25, 0.5, 0.75].map((f) => {
        let z = f * largo;
        while (f && ob.some((o) => o.t !== 'gema' && o.z > z - pz && o.z < z + pz * 2.2)) z += pz * 0.5;
        return z;
      }),
    };
  }
  /* ============ JUEGO ============ */
  const J = {
    modo: 'menu',
    t: 0,
    pos: 0,
    vel: 0,
    x: 0,
    carril: 0,
    y: 0,
    vy: 0,
    inc: 0,
    vida: 3,
    golpe: 0,
    escudo: 0,
    turbo: 0,
    ra: 0,
    pide: 0,
    muere: 0,
    pasa: 0,
    sac: 0,
    ck: 0,
    pul: 0,
    ks: -1,
    fov: 0,
    hie: 0,
  };
  let P_ = null,
    par = [];
  let world = -1;
  const metros = () => Math.max(0,Math.floor((J.pos+AJ.carroZ+J.distance)/1000));
  function sinFin() {
    arranca(6,true);
    clear();
    dice({s:T.sinfin,b:datos.sf?T.record+' '+datos.sf+' m':'',t:1.3,g:.9});
    hA='';
    pintaHud();
  }
  function finSF() {
    const m=metros(), best=m>(datos.sf||0);
    if (best) {
      datos.sf=m;
      fuegos(4);
    }
    guarda();
    J.muere=2;
    dice({s:m+' m',b:best?T.record2:T.record+' '+datos.sf+' m',t:1.95,g:1,c:best?'#ffd84d':'#fff'});
  }
  // Replace the road behind the car while keeping the remaining visible stretch intact.
  function extendRoad() {
    const remove = Math.floor(P_.largo/AJ.seg);
    const offset = remove*AJ.seg;
    if (J.pos<offset+AJ.seg*10) return;
    const ahead = pista(6,Math.random()*900|0,true);
    const tail = P_.s.slice(remove);
    const shift = tail.length*AJ.seg;
    for (const o of ahead.ob) o.z+=shift;
    P_.s = tail.concat(ahead.s);
    P_.ob = ahead.ob;
    P_.largo = shift+ahead.largo;
    J.pos-=offset;
    J.distance+=offset;
    J.ks=-1;
  }
  function arranca(n, endless=false) {
    session.reset();
    clear();
    nivel = n;
    J.sf=endless;
    J.distance=J.vr=0;
    P_ = endless ? pista(6,Math.random()*900|0,true) : pista(n);
    Object.assign(J, {
      modo: 'juega',
      pos: -AJ.carroZ,
      vel: P_.v * 0.4,
      x: 0,
      carril: 0,
      y: 0,
      vy: 0,
      inc: 0,
      vida: AJ.corazones,
      golpe: 0,
      escudo: 0,
      turbo: 0,
      ra: 0,
      pide: 0,
      muere: 0,
      pasa: 0,
      sac: 0,
      ck: 0,
      ks: -1,
      hie: 0,
    });
    par = [];
    clear();
    if (!J.sf && session.restoring && P_.ck[datos.checkpoint]) {
      J.ck = datos.checkpoint;
      J.pos = P_.ck[J.ck] - AJ.carroZ;
      J.escudo = 1.2;
    }
    dice({ s: T.niv + ' ' + n, b: nomS(n), t: 1.4, g: 0.9 });
    cierra();
  }
  function cierra() {
    session.oye = false;
    document.body.classList.remove('menu');
    for (const i of ['menu', 'fin', 'pide', 'ropa']) $(i).classList.remove('on');
    pintaHud();
    cv.focus({ preventScroll: true });
  }
  const chispa = (n, c, o = {}) => {
    for (let i = 0; i < n; i++)
      par.push({
        x: J.x * 1000 + (Math.random() - 0.5) * 300,
        y: J.y + 100 + Math.random() * 180,
        z: 0,
        vx: (Math.random() - 0.5) * 1800,
        vy: 300 + Math.random() * 1300,
        vz: -300,
        t: 0.55,
        c: Array.isArray(c) ? c[i % c.length] : c,
        r: 20 + Math.random() * 16,
        ...o,
      });
  };
  function mueve(d) {
    if (!/juega|pasa/.test(J.modo)) return;
    const c = Math.max(-1, Math.min(1, J.carril + d));
    if (c !== J.carril) {
      J.carril = c;
      nota(500 + d * 60, 0.05, 0.05);
    }
  }
  function salta() {
    if (J.y <= 1 && J.modo === 'juega') {
      J.vy = 2360;
      J.y = 2;
      son.salto();
    }
  }
  /* la música avanza con el carro: con turbo suena más rápido y nunca se desfasa */
  const ESN = [
      [0, 3, 5, 7, 10],
      [0, 2, 4, 7, 9],
      [0, 3, 5, 7, 10],
      [0, 2, 4, 7, 9],
      [0, 3, 5, 6, 10],
    ],
    BA = [0, 0, -4, -2],
    hz = (b, s) => b * Math.pow(2, s / 12);
  function ritmo() {
    const k = Math.floor((J.pos + AJ.carroZ) / (P_.pz / 4));
    if (k === J.ks) return;
    J.ks = k;
    if (k < 0) return;
    const w = (((nivel - 1) / AJ.porMundo) | 0) % 5,
      e = ESN[w],
      r = [110, 123.5, 98, 130.8, 92.5][w],
      c = BA[(k >> 4) % 4];
    if (k % 4 === 0) {
      J.pul = 1;
      nota(120, 0.16, 0.5, 'sine', 0, session.mas, 42);
    }
    if (k % 8 === 4) ruido(0.11, 0.24, 1900, 900);
    if (k % 2 === 0) ruido(0.03, 0.06, 7000, 6000);
    if (k % 4 !== 0) nota(hz(r, c), 0.1, 0.15, 'sawtooth', 0, session.mus);
    const m = [0, 2, 4, 2, 1, 3, 2, 4, 0, 2, 3, 4, 1, 2, 4, 3];
    if (k >= 32 || nivel > 1)
      if (k % 2 === 0 || J.turbo > 0)
        nota(
          hz(r * 4, c + e[m[(k >> 1) % 16]] + (k % 32 > 23 ? 12 : 0)),
          0.13,
          0.12,
          'triangle',
          0,
          session.mas,
        );
    if (k % 64 === 0)
      for (const s of [0, 7, 12]) nota(hz(r * 2, c + s), 1.4, 0.05, 'sawtooth', 0, session.mus);
  }
  function choca(o) {
    if (J.escudo > 0 || J.turbo > 0) {
      if (J.turbo > 0) {
        o.fu = 0.001;
        chispa(8, ['#ff5d86', '#fff']);
        son.bum();
        J.sac = 0.12;
      }
      return;
    }
    o.fu = 0.001;
    J.vida--;
    J.ra = 0;
    J.sac = 0.4;
    J.escudo = 1.8;
    J.hie = 0.22;
    son.golpe();
    chispa(20, ['#ff5d86', '#fff', '#ffd84d']);
    J.vel *= 0.5;
    if (J.vida <= 0) {
      J.modo = 'muere';
      J.muere = 1.9;
      [523, 440, 392, 330].forEach((f, i) => nota(f, 0.4, 0.18, 'triangle', i * 0.2));
      if (J.sf) finSF();
      else dice({ s: T.casi, b: T.sigue, t: 1.8, g: 0.9, c: '#bfe0ff' });
    } else dice({ s: T.pum, t: 0.8, g: 0.8, c: '#ffd84d' });
  }
  function prende(v) {
    J.pide = 0;
    session.oye = false;
    $('pide').classList.remove('on');
    J.turbo = v ? AJ.turboVozS : AJ.turboS;
    J.tm = J.turbo;
    son.turbo();
    J.sac = 0.2;
  }
  function actualiza(dt) {
    J.t += dt;
    letreros(dt);
    if (J.hie > 0) {
      J.hie -= dt;
      return;
    }
    J.sac -= dt;
    J.pul = Math.max(0, J.pul - dt * 3.5);
    J.escudo -= dt;
    J.turbo -= dt;
    for (const p of par) {
      p.t -= dt;
      p.x += p.vx * dt;
      p.vy -= 3600 * dt;
      p.y = Math.max(10, p.y + p.vy * dt);
      p.z += p.vz * dt;
    }
    par = par.filter((p) => p.t > 0);
    if (J.pide > 0) {
      J.pide -= dt;
      if (escucha(dt)) prende(true);
      else if (J.pide <= 0) prende(false);
    } else escucha(dt);
    if (J.modo === 'muere') {
      J.vel *= 1 - Math.min(1, dt * 4);
      J.pos += J.vel * dt;
      if ((J.muere -= dt) <= 0) {
        if (J.sf) return sinFin();
        J.modo = 'juega';
        J.vida = AJ.corazones;
        J.pos = P_.ck[J.ck] - AJ.carroZ;
        J.vel = P_.v * 0.6;
        J.escudo = 1.2;
        J.carril = 0;
        J.y = J.vy = 0;
        J.ks = -1;
        for (const o of P_.ob)
          if (o.z > P_.ck[J.ck]) {
            o.fu = 0;
            o.ok = 0;
          }
      }
      pintaHud();
      return;
    }
    if (!/juega|pasa/.test(J.modo)) return;
    ritmo();
    if (J.sf) {
      extendRoad();
      const q=Math.floor(metros()/500);
      if (q>J.vr) {
        J.vr=q;
        dice({s:q*500+' m',t:1,g:.65,c:'#46e6ff'});
        son.turbo();
        J.vida=Math.min(AJ.corazones,J.vida+1);
      }
    }
    const ob = P_.v * (J.turbo > 0 ? AJ.turboVel : 1) * (J.sf ? 1+Math.min(.6,metros()/7000) : 1);
    J.vel += (ob - J.vel) * Math.min(1, dt * 5);
    const z0 = J.pos + AJ.carroZ;
    J.pos += J.vel * dt;
    const z1 = J.pos + AJ.carroZ,
      ax = J.x;
    J.x += (J.carril * AJ.carril - J.x) * (1 - Math.exp(-dt * 21));
    const steer = Math.max(-1, Math.min(1, (J.x - ax) * 0.09 / dt));
    J.inc += (steer - J.inc) * (1 - Math.exp(-dt * 16));
    J.fov += ((J.turbo > 0 ? 1 : 0) - J.fov) * Math.min(1, dt * 5);
    if (J.y > 0 || J.vy > 0) {
      J.vy -= 5450 * dt;
      J.y += J.vy * dt;
      if (J.y <= 0) {
        J.y = 0;
        J.vy = 0;
        son.cae();
        chispa(4, '#ffffffb0', { y: 20, vy: 200 });
      }
    }
    if (J.turbo > 0)
      for (const s of [-1, 1])
        par.push({
          x: J.x * 1000 + s * 105,
          y: J.y + 70,
          z: -50,
          vx: 0,
          vy: 100,
          vz: -1000,
          t: 0.25,
          c: ['#46e6ff', '#fff', '#ff7ad1'][(Math.random() * 3) | 0],
          r: 42,
        });
    if (J.modo === 'juega') {
      for (let i = Math.max(0, (z0 / AJ.seg) | 0); i <= ((z1 / AJ.seg) | 0) + 1; i++)
        for (const o of P_.s[i]?.ob || []) {
          if (
            o.ok ||
            o.fu ||
            (!(o.z <= z1 && o.z > z0 - 1) &&
              !(J.turbo > 0 && o.t === 'gema' && o.z < z1 + 250 && o.z > z0 - 1))
          )
            continue;
          const d = Math.abs(o.x - J.x);
          if (o.t === 'gema') {
            if (J.turbo > 0 || (d < 0.36 && Math.abs(o.y - J.y) < 520)) {
              o.ok = 1;
              J.ra++;
              gana1();
              nota(
                hz(440, ESN[(((nivel - 1) / AJ.porMundo) | 0) % 5][J.ra % 5] + (J.ra % 10 > 4 ? 12 : 0)),
                0.16,
                0.16,
              );
              chispa(5, ['#46e6ff', '#fff', '#ffd84d']);
              if (J.ra % 8 === 0) dice({ s: T.perfecto, t: 0.7, g: 0.55, c: '#46e6ff' });
              if (J.ra >= AJ.racha && J.turbo <= 0 && !J.pide) {
                J.ra = 0;
                J.pide = session.mic ? 2.4 : 0.9;
                session.oye = !!session.mic;
                $('pide').classList.add('on');
              }
            } else J.ra = 0;
          } else if (d < 0.42 && J.y < 230) choca(o);
        }
      while (!J.sf && J.ck < 3 && z1 >= P_.ck[J.ck + 1]) {
        J.ck++;
        guarda();
        son.bandera();
        if (J.vida < AJ.corazones) {
          J.vida++;
          chispa(10, ['#ff8fc4', '#fff']);
        }
      }
      if (!J.sf && J.modo === 'juega' && z1 >= P_.largo) {
        J.modo = 'pasa';
        J.pasa = 2.4;
        J.pide = 0;
        J.turbo = 0;
        session.oye = false;
        $('pide').classList.remove('on');
        subeNivel();
      }
    } else {
      if (J.y <= 0) (J.vy = 1500), (J.y = 1);
      if ((J.pasa -= dt) <= 0) {
        nivel++;
        P_ = pista(nivel);
        J.pos = -AJ.carroZ;
        J.ck = 0;
        J.ks = -1;
        J.vida = AJ.corazones;
        J.y = J.vy = 0;
        J.modo = 'juega';
        if ((nivel - 1) % AJ.paradaCada === 0) {
          J.modo = 'parada';
          clear();
          parada();
        }
      }
    }
    for (let i=Math.max(0,Math.floor(J.pos/AJ.seg)-20);i<Math.min(P_.s.length,Math.floor(J.pos/AJ.seg)+AJ.ver);i++) {
      for (const o of P_.s[i].ob) if (o.fu && o.fu<.7) o.fu+=dt;
    }
    pintaHud();
  }

  /* ============ PINTAR ============ */
  function talla() {
    D = Math.min(devicePixelRatio || 1, 1.5);
    W = cv.width = (innerWidth * D) | 0;
    H = cv.height = (innerHeight * D) | 0;
  }
  addEventListener('resize', talla);
  talla();
  function paintCar(q, p, curve) {
    const size = q[2] * 705;
    const x = q[0], y = q[1];
    const trim = datos.k === 0 ? '#28efff' : AMIGOS[datos.k][2];
    const turn = calma ? 0 : J.inc + curve * 0.065;
    const jump = J.y * q[2] * 0.94;
    const bodyY = y - jump - size * 0.29;
    const shadow = Math.max(0.35, 1 - J.y / 850);
    g.save();
    g.translate(x, y);
    g.scale(size, size);
    g.globalAlpha = shadow;
    g.fillStyle = '#030415bb';
    g.beginPath();
    g.ellipse(0, 0, 0.48, 0.076, 0, 0, Math.PI * 2);
    g.fill();
    const light = g.createRadialGradient(0, 0, 0.05, 0, 0, 0.63);
    light.addColorStop(0, trim + 'bc');
    light.addColorStop(1, trim + '00');
    g.scale(1, 0.21);
    g.fillStyle = light;
    g.fillRect(-0.63, -0.63, 1.26, 1.26);
    g.restore();
    // Two visible trails change direction with the steering, even without the turbo.
    g.save();
    g.translate(x, bodyY);
    const lean = turn * 0.24;
    const tilt = Math.max(-0.1, Math.min(0.1, J.vy / 18600));
    g.rotate(lean + (J.modo === 'muere' ? Math.sin(J.t * 20) * 0.1 : 0));
    g.scale(size, size);
    if (J.modo === 'pasa') g.scale(Math.max(0.16, Math.abs(Math.cos(J.t * 7))), 1);
    const boost = J.turbo > 0;
    for (const side of [-1, 1]) {
      const intensity = boost ? 0.88 : 0.23 + J.pul * 0.05 + Math.abs(turn) * 0.21;
      const tip = 0.235 + intensity;
      const mist = gr(g, 0, 0.21, 0, tip, '#ffffff', trim + 'b0', p.l2 + '00');
      const delta = -turn * 0.25 + side * 0.07;
      polygon(g, [[side * 0.22 - 0.071, 0.21], [side * 0.22 + 0.071, 0.21],
        [side * 0.22 + delta + 0.12, tip], [side * 0.22 + delta - 0.12, tip]], mist);
      if (boost) {
        polygon(g, [[side * 0.22 - 0.022, 0.21], [side * 0.22 + 0.022, 0.21],
          [side * 0.22 + delta * 0.55, 0.55]], '#fffbd9');
      }
    }
    g.transform(1, tilt * turn, -turn * 0.34, 1 - tilt, 0, 0);
    g.drawImage(S['n' + datos.k], -0.5, -0.3125, 1, 0.625);
    for (const side of [-1, 1]) {
      const flare = g.createRadialGradient(side * 0.24, 0.08, 0.015, side * 0.24, 0.08, 0.225);
      flare.addColorStop(0, '#ff174fb5');
      flare.addColorStop(1, '#ff006900');
      g.fillStyle = flare;
      g.fillRect(side * 0.24 - 0.24, -0.1, 0.48, 0.41);
    }
    const sweep = Math.sin(J.t * 3.5) * 0.2 + turn * 0.1;
    g.fillStyle = gr(g, -0.5, 0, 0.5, 0, '#ff69c000', '#f569c050', '#65fcff00');
    g.fillRect(-0.38, 0.102, 0.76, 0.038);
    if (!calma) {
      g.fillStyle = '#fbffff';
      g.fillRect(sweep - 0.032, -0.016, 0.064, 0.009);
      g.fillRect(sweep - 0.004, -0.039, 0.008, 0.056);
    }
    g.restore();
  }

  function pinta(dt) {
    const w = (((nivel - 1) / AJ.porMundo) | 0) % 5,
      p = PN[w],
      sg = P_.s,
      z1 = Math.max(0, J.pos + AJ.carroZ),
      pos = J.pos,
      U = Math.min(W * 0.66, H * 0.7) * (1 - J.fov * 0.08),
      hy = H * 0.43,
      at = (i) => sg[Math.max(0, Math.min(sg.length - 1, i))],
      ps = at((z1 / AJ.seg) | 0),
      pn = at(((z1 / AJ.seg) | 0) + 1),
      py = ps.y + (pn.y - ps.y) * ((z1 % AJ.seg) / AJ.seg),
      camY = py + AJ.camH + J.y * 0.13,
      camX = J.x * (W < H ? 620 : 470),
      b = Math.floor(pos / AJ.seg);
    if (world !== w) {
      world = w;
      skyline(p, w);
      sunset(p);
    }
    J.cx = (J.cx || 0) - ps.c * J.vel * dt * 0.000012;
    const sa = J.sac > 0 && !calma ? J.sac * 44 * D : 0;
    g.setTransform(
      1,
      0,
      0,
      1,
      Math.round((Math.random() - 0.5) * sa),
      Math.round((Math.random() - 0.5) * sa),
    );
    const angle = Math.sin(J.cx);
    const horizon = hy + H * 0.035;
    const sky = gr(g, 0, 0, 0, horizon, p.c[0], '#21125b', p.c[1], p.c[2], '#ff9f91');
    g.fillStyle = sky;
    g.fillRect(-30, -30, W + 60, H + 60);
    g.fillStyle = '#ffffff';
    for (let i = 0; i < 85; i++) {
      g.globalAlpha = 0.3 + 0.6 * Math.abs(Math.sin(i + J.t * 0.8));
      g.fillRect((((i * 137.5) % 997) / 997) * W, (((i * 53) % 100) / 100) * hy * 0.88, 1.8 * D, 1.8 * D);
    }
    g.globalAlpha = 1;
    const sun = Math.min(W * 0.94, H * 0.68) * (1 + J.pul * 0.015);
    const sx = W * 0.5 + W * (angle * 0.135 - J.x * 0.035);
    const sy = hy - Math.min(H * 0.061, W * 0.11);
    g.drawImage(S.sun, sx - sun / 2, sy - sun / 2, sun, sun);
    const cityWidth = Math.max(W * 1.4, H * 1.15);
    const cityHeight = Math.min(H * 0.46, W * 0.83);
    g.drawImage(S.city, (W - cityWidth) / 2 + angle * W * 0.17 - J.x * W * 0.06,
      horizon - cityHeight * 0.65, cityWidth, cityHeight);
    const waterY = horizon + cityHeight * 0.35;
    g.fillStyle = gr(g, 0, waterY, 0, H, '#04092d', '#221048', '#060521');
    g.fillRect(-30, waterY - 1, W + 60, H - waterY + 40);
    const gleam = gr(g, 0, hy, 0, H, p.l2 + '4d', p.l2 + '00');
    g.fillStyle = gleam;
    g.fillRect(-30, hy, W + 60, H - hy);
    const pavement = gr(g, 0, hy, 0, H, p.c[1], p.r, '#07071c', '#14123d');
    const pr = [];
    let ox = 0,
      dx = -at(b).c * (pos / AJ.seg - b);
    for (let n = 0; n < AJ.ver; n++) {
      const i = b + n,
        s = at(i),
        z = i * AJ.seg - pos,
        e = AJ.camD / Math.max(z, 60);
      pr.push({ s, i, e, X: W / 2 + e * (ox - camX) * U, Y: hy + e * (camY - s.y) * H * 0.5, ox });
      ox += dx;
      dx += s.c;
    }
    const pt = (wx, wy, wz) => {
      const rz = wz - pos;
      if (rz < 330) return;
      const i = Math.floor(wz / AJ.seg) - b,
        a = pr[i],
        c = pr[i + 1];
      if (!a || !c) return;
      const f = wz / AJ.seg - Math.floor(wz / AJ.seg),
        e = AJ.camD / rz;
      return [
        W / 2 + e * (a.ox + (c.ox - a.ox) * f + wx - camX) * U,
        hy + e * (camY - (a.s.y + (c.s.y - a.s.y) * f)) * H * 0.5 - wy * e * U,
        e * U,
        Math.min(1, (AJ.ver - i) / 16),
      ];
    };
    const dib = (im, wx, wy, wz, an, o = {}) => {
      const q = pt(wx, wy, wz);
      if (!q) return;
      const wd = an * q[2],
        h = (wd * im.height) / im.width;
      if (q[0] + wd < -80 || q[0] - wd > W + 80) return;
      g.save();
      g.globalAlpha = q[3] * (o.a ?? 1);
      g.translate(q[0], q[1] - (o.r ? h / 2 : 0));
      if (o.r) g.rotate(o.r);
      if (o.x) g.scale(o.x, 1);
      g.drawImage(im, -wd / 2, o.r ? -h / 2 : -h, wd, h);
      g.restore();
    };
    let ya = false;
    for (let n = pr.length - 2; n >= 0; n--) {
      const a = pr[n],
        c = pr[n + 1],
        r = a.e * 1000 * U,
        q = c.e * 1000 * U,
        z = a.i * AJ.seg;
      if (a.Y > c.Y) {
        const y0 = Math.floor(c.Y),
          y1 = Math.ceil(a.Y),
          tr = (k1, k2, f) => {
            g.fillStyle = f;
            g.beginPath();
            g.moveTo(a.X + r * k1, y1);
            g.lineTo(c.X + q * k1, y0);
            g.lineTo(c.X + q * k2, y0);
            g.lineTo(a.X + r * k2, y1);
            g.fill();
          };
        // Polished asphalt. The bands and the two light rails follow the same bends as the lane markings.
        const lit = ((a.i % 8) + 8) % 8;
        tr(-1.15, 1.15, p.r);
        tr(-1, 1, pavement);
        if (lit < 4) tr(-1, 1, '#6456e411');
        if (lit === 0) tr(-1.2, 1.2, '#b999ff1a');
        for (const side of [-1, 1]) {
          const rail = side < 0 ? p.l : p.l2;
          tr(side * 0.55, side * 1.08, rail + '12');
          tr(side * 0.87, side * 1.16, rail + '45');
          tr(side * 0.97, side * 1.04, rail);
          tr(side * 0.985, side * 1.01, '#edffff');
          tr(side * 1.12, side * 1.13, rail);
          if ((a.i >> 1) % 2) {
            tr(side * 0.287, side * 0.34, rail + '60');
            tr(side * 0.3, side * 0.326, '#e8faff');
          }
          if (lit === 0 || lit === 1) {
            tr(side * 1.16, side * 1.31, rail + 'a0');
            tr(side * 1.17, side * 1.25, '#fff8ff');
          }
        }
        if (lit === 3 || lit === 6) {
          tr(-0.88, -0.4, p.l + '19');
          tr(0.4, 0.88, p.l2 + '19');
        }
      }
      for (const t of a.s.pa) {
        if (t.palm) {
          dib(S.palm, t.x * 1000, 0, z + 1, 1150 * t.k, { x: Math.sign(t.x) });
        } else {
          const tower = S['t' + w + t.q];
          const width = 1050 * t.k;
          const point = pt(t.x * 1000, 0, z + 1);
          if (point && point[2] * width > 10) {
            const span = width * point[2];
            const height = Math.min(span * 0.8, H * 0.22);
            const pool = gr(g, 0, point[1], 0, point[1] + height, (t.q % 2 ? p.l : p.l2) + '77', '#1f104400');
            g.fillStyle = pool;
            g.fillRect(point[0] - span * 0.36, point[1], span * 0.72, height);
          }
          dib(tower, t.x * 1000, 0, z + 1, width);
        }
      }
      if (a.s.arco || a.s.meta) {
        const A = pt(-1150, 0, z + 1),
          B = pt(1150, 0, z + 1);
        if (A && B) {
          const h = 1250 * A[2],
            me = a.s.meta;
          g.globalAlpha = A[3];
          g.shadowColor = me ? '#ffd84d' : p.l2;
          g.shadowBlur = (10 + J.pul * 24) * D;
          g.strokeStyle = me ? '#ffd84d' : (a.i % 2 ? p.l2 : p.l);
          g.lineWidth = Math.max(1.5, A[2] * 46);
          g.beginPath();
          g.moveTo(A[0], A[1]);
          g.lineTo(A[0], A[1] - h);
          g.lineTo(B[0], B[1] - h);
          g.lineTo(B[0], B[1]);
          g.stroke();
          g.shadowBlur = 0;
          g.strokeStyle = '#fff';
          g.lineWidth = Math.max(0.7, A[2] * 14);
          g.stroke();
          if (me) {
            g.fillStyle = '#ffd84d';
            g.font = `700 ${A[2] * 330}px Fredoka`;
            g.textAlign = 'center';
            g.fillText(LANG === 'en' ? 'FINISH' : 'META', (A[0] + B[0]) / 2, A[1] - h * 1.08);
          }
          g.globalAlpha = 1;
        }
      }
      for (const o of a.s.ob) {
        if (o.ok) continue;
        if (o.fu) {
          if (o.fu < 0.7)
            dib(
              S[o.t],
              o.x * 1000 + (o.x >= J.x ? 1 : -1) * o.fu * 2600,
              o.fu * 1900 - o.fu * o.fu * 1500,
              o.z + o.fu * 3000,
              320,
              { r: o.fu * 9 + 0.01 },
            );
          continue;
        }
        if (o.t === 'gema')
          dib(
            S.gema,
            o.x * 1000,
            60 + o.y + Math.sin(J.t * 5 + o.z * 0.002) * 20,
            o.z,
            295 * (1 + J.pul * 0.12),
          );
        else dib(S[o.t], o.x * 1000, 0, o.z, 570);
      }
      if (!ya && a.i <= ((z1 / AJ.seg) | 0)) {
        ya = true;
        const q = pt(J.x * 1000, 0, Math.max(z1, pos + 400));
        if (q) paintCar(q, p, ps.c);
        for (const k of par) {
          const e = AJ.camD / Math.max(420, AJ.carroZ + k.z),
            X = W / 2 + e * (k.x - camX) * U,
            Y = hy + e * (camY - py) * H * 0.5 - k.y * e * U;
          g.globalAlpha = Math.min(1, k.t * 4);
          g.fillStyle = k.c;
          g.beginPath();
          g.arc(X, Y, Math.max(1, k.r * e * U), 0, 7);
          g.fill();
        }
        g.globalAlpha = 1;
      }
    }
    g.setTransform(1, 0, 0, 1, 0, 0);
    if (J.fov > 0.05 && !calma) {
      g.strokeStyle = p.l;
      g.lineCap = 'round';
      for (let i = 0; i < 26; i++) {
        const a = i * 2.399,
          k = (J.t * 2.6 + i * 0.37) % 1,
          r0 = Math.max(W, H) * (0.32 + k * 0.4);
        g.globalAlpha = J.fov * 0.6 * k;
        g.lineWidth = (2 + k * 5) * D;
        g.beginPath();
        g.moveTo(W / 2 + Math.cos(a) * r0, hy + Math.sin(a) * r0);
        g.lineTo(W / 2 + Math.cos(a) * r0 * 1.2, hy + Math.sin(a) * r0 * 1.2);
        g.stroke();
      }
      g.globalAlpha = 1;
    }
    if (J.pul > 0) {
      g.strokeStyle = p.l;
      g.globalAlpha = J.pul * 0.4;
      g.lineWidth = 10 * D;
      g.strokeRect(0, 0, W, H);
      g.globalAlpha = 1;
    }
    corazones(J.vida, AJ.corazones, J.t);
    if (J.modo === 'juega') {
      const wd = Math.min(W * 0.34, 300 * D),
        x = W / 2 - wd / 2,
        y = H - 34 * D,
        k = J.turbo > 0 ? J.turbo / J.tm : Math.min(1, J.ra / AJ.racha);
      g.fillStyle = '#090726d9';
      g.beginPath();
      rr(g, x, y, wd, 16 * D, 99);
      g.fill();
      g.strokeStyle = gr(g, x, 0, x + wd, 0, p.l, p.l2);
      g.lineWidth = 2 * D;
      g.stroke();
      if (k > 0.03) {
        g.fillStyle = gr(g, x, 0, x + wd, 0, p.l, '#b775ff', p.l2);
        g.beginPath();
        rr(g, x, y, Math.max(16 * D, wd * k), 16 * D, 99);
        g.fill();
      }
    }
    pintaLetreros(H * 0.31);
  }
  let hA = '';
  function pintaHud() {
    if (!P_) return;
    if (J.sf) {
      const m=metros(), q='s'+m+'|'+datos.s;
      if (q===hA) return;
      hA=q;
      $('barra').style.width=Math.min(100, m/Math.max(datos.sf||0,500*Math.ceil((m+1)/500))*100)+'%';
      $('mon').textContent=datos.s;
      $('lugar').textContent='∞';
      $('luego').textContent=m;
      return;
    }
    const p = J.modo === 'pasa' ? 100 : Math.max(0, Math.min(100, ((J.pos + AJ.carroZ) / P_.largo) * 100)),
      s = (p | 0) + '|' + datos.s + nivel;
    if (s === hA) return;
    hA = s;
    $('barra').style.width = p + '%';
    $('mon').textContent = datos.s;
    $('lugar').textContent = nivel;
    $('luego').textContent = nivel + 1;
  }
  // Keep a swipe under the original finger until release. Cancellation should never trigger a jump.
  let touch = null;
  const steer = (e) => {
    if (!touch || e.pointerId !== touch.id) return;
    const dx = e.clientX - touch.x;
    const dy = e.clientY - touch.y;
    const threshold = Math.max(15, Math.min(28, innerWidth * 0.035));
    if (!touch.axis && Math.max(Math.abs(dx), Math.abs(dy)) >= threshold) {
      touch.axis = Math.abs(dx) >= Math.abs(dy) ? 'x' : 'y';
      if (touch.axis === 'y') {
        if (dy < 0) salta();
        else land();
      }
    }
    if (touch.axis === 'x') {
      const steps = Math.abs(dx) > innerWidth * 0.4 ? 2 : 1;
      if (steps > touch.steps) {
        mueve(Math.sign(dx) * (steps - touch.steps));
        touch.steps = steps;
      }
    }
  };
  cv.addEventListener('pointerdown', (e) => {
    if (touch || e.button !== 0 || !['juega', 'pasa'].includes(J.modo)) return;
    audio();
    touch = { id: e.pointerId, x: e.clientX, y: e.clientY, steps: 0, axis: null };
    cv.setPointerCapture(e.pointerId);
  });
  cv.addEventListener('pointermove', steer);
  cv.addEventListener('pointerup', (e) => {
    if (!touch || e.pointerId !== touch.id) return;
    steer(e);
    if (!touch.axis) {
      const k = touch.x / innerWidth;
      if (k < 0.36) mueve(-1);
      else if (k > 0.64) mueve(1);
      else salta();
    }
    touch = null;
  });
  for (const event of ['pointercancel', 'lostpointercapture']) {
    cv.addEventListener(event, (e) => {
      if (touch?.id === e.pointerId) touch = null;
    });
  }
  function land() {
    if (J.modo === 'juega' && J.y > 0) J.vy = Math.min(J.vy, -2300);
  }
  const PRUEBA = {
    get P() {
      return P_;
    },
    mueve,
    salta,
    metros,
    sinFin,
  };
  return {
    title: LANG === 'en' ? 'Neon Cars' : 'Carritos Neón',
    T,
    AJ,
    J,
    actualiza,
    pinta,
    pintaHud,
    arranca,
    portrait: portrait(),
    extra:{label:T.sinfin,start:sinFin},
    resize:talla,
    key(k, e) {
      if (e.repeat) return;
      audio();
      if (k === 'ArrowLeft') mueve(-1);
      else if (k === 'ArrowRight') mueve(1);
      else if (k === 'ArrowDown') land();
      else if (k === 'ArrowUp' || k === ' ' || k === 'Enter') salta();
      else return;
      e.preventDefault();
    },
    get nivel() {
      return J.sf ? datos.n : nivel;
    },
    get flag() {
      return J.sf ? 0 : J.ck || 0;
    },
    stop() {
      if (J.sf) datos.sf=Math.max(datos.sf||0,metros());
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
