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
      },
      en: {
        w: ['City lights', 'The bay', 'Ice', 'Candy', 'Midnight'],
        casi: 'So close!',
        ya: 'GO!',
        sigue: 'Back to the flag',
        perfecto: 'PERFECT!',
      },
    }[LANG],
  };
  const AJ = {
    porMundo: 4,
    get niveles() {
      return Math.ceil(Math.max(datos.n, 1) / 20) * 20;
    },
    carril: 0.62,
    radio: 1000,
    seg: 200,
    ver: 165,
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
  let W,
    H,
    D,
    nivel = 1;

  /* carros de luz */
  AMIGOS.forEach((c, i) =>
    sp('n' + i, 320, 250, (x) => {
      const [, a, b, d] = c,
        ln = (w, s, f) => {
          x.lineWidth = w;
          x.strokeStyle = s;
          f();
          x.stroke();
        },
        cu = () => {
          x.beginPath();
          x.moveTo(28, 196);
          x.lineTo(16, 150);
          x.quadraticCurveTo(18, 126, 48, 120);
          x.lineTo(84, 58);
          x.quadraticCurveTo(92, 46, 110, 46);
          x.lineTo(210, 46);
          x.quadraticCurveTo(228, 46, 236, 58);
          x.lineTo(272, 120);
          x.quadraticCurveTo(302, 126, 304, 150);
          x.lineTo(292, 196);
          x.closePath();
        };
      for (const q of [26, 236]) {
        x.fillStyle = '#05070f';
        x.beginPath();
        rr(x, q, 164, 58, 60, 16);
        x.fill();
        ln(5, b, () => {
          x.beginPath();
          rr(x, q + 4, 168, 50, 52, 13);
        });
      }
      x.fillStyle = gr(x, 0, 40, 0, 200, d, '#0d1230');
      cu();
      x.fill();
      x.shadowColor = b;
      x.shadowBlur = 26;
      ln(9, b, cu);
      x.shadowBlur = 0;
      ln(3, '#ffffffe0', cu);
      x.fillStyle = '#070b1e';
      x.beginPath();
      x.moveTo(98, 64);
      x.lineTo(222, 64);
      x.lineTo(246, 114);
      x.lineTo(74, 114);
      x.closePath();
      x.fill();
      for (let k = 0; k < 4; k++)
        ln(4, b + 'cc', () => {
          x.beginPath();
          x.moveTo(94 - k * 5, 74 + k * 11);
          x.lineTo(226 + k * 5, 74 + k * 11);
        });
      x.drawImage(S['o' + i], 110, -6, 100, 100);
      x.shadowColor = '#ff3b6b';
      x.shadowBlur = 22;
      x.fillStyle = '#ff5d86';
      x.beginPath();
      rr(x, 38, 142, 244, 15, 8);
      x.fill();
      x.shadowBlur = 0;
      x.fillStyle = '#ffe3ea';
      x.beginPath();
      rr(x, 46, 146, 228, 5, 3);
      x.fill();
      for (const q of [126, 194]) {
        x.fillStyle = a;
        x.beginPath();
        x.arc(q, 184, 12, 0, 7);
        x.fill();
        x.fillStyle = '#fff';
        x.beginPath();
        x.arc(q, 184, 6, 0, 7);
        x.fill();
      }
    }),
  );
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
      c: ['#120a3a', '#4a1a86', '#ff5fa8'],
      s: ['#ffe27a', '#ff5f9e'],
      l: '#35f0a0',
      l2: '#ff5fd0',
      g: '#0a0c2c',
      r: '#141638',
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
  PN.forEach((p, w) => {
    for (let q = 0; q < 4; q++)
      sp('t' + w + q, 300, [560, 430, 640, 500][q], (x, W0, H0) => {
        const R = azar(w * 9 + q),
          y = 20;
        x.fillStyle = gr(x, 0, y, 0, H0, p.c[1], p.g);
        x.fillRect(24, y, 252, H0 - y);
        for (let r = 0; r < (H0 - 60) / 34; r++)
          for (let k = 0; k < 6; k++)
            if (R() < 0.5) {
              x.fillStyle = R() < 0.5 ? p.l + 'd8' : R() < 0.6 ? p.l2 + 'c8' : '#ffffff90';
              x.fillRect(42 + k * 38, y + 24 + r * 34, 26, 13);
            }
        x.shadowColor = p.l;
        x.shadowBlur = 18;
        x.strokeStyle = p.l;
        x.lineWidth = 5;
        x.strokeRect(24, y, 252, H0);
      });
  });
  PN.forEach((p, w) => {
    const m = M[ORDEN[w]];
    m.c = [p.c[0], p.c[1], p.c[2]];
    m.a = p.r;
    m.b = p.g;
    m.p = ['t' + w + '1', 't' + w + '3', 't' + w + '0'];
  });
  /* ============ PISTA: todo cae en el pulso de la música ============ */
  function pista(n, sem = 0) {
    const R = azar(n * 977 + sem * 31 + 7),
      v = AJ.vel(n),
      co = AJ.compas(n),
      pz = v * co,
      tot = AJ.pulsos(n),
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
        me = R() < 0.25 ? 0 : (R() * 2 - 1) * (2 + Math.min(3, n * 0.14));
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
      const p = k === 0 ? 'linea' : k === 1 ? 'uno' : op[(R() * op.length) | 0];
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
    for (let j = 8; j * pz < N * AJ.seg; j += 8) s[((j * pz) / AJ.seg) | 0].arco = 1;
    s[(largo / AJ.seg) | 0].meta = 1;
    return {
      n,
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
  function arranca(n) {
    session.reset();
    clear();
    nivel = n;
    P_ = pista(n);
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
    if (session.restoring && P_.ck[datos.checkpoint]) {
      J.ck = datos.checkpoint;
      J.pos = P_.ck[J.ck] - AJ.carroZ;
      J.escudo = 1.2;
    }
    dice({ s: T.niv + ' ' + n, t: 1.3, g: 0.9 });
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
      J.vy = 2050;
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
      dice({ s: T.casi, b: T.sigue, t: 1.8, g: 0.9, c: '#bfe0ff' });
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
    const ob = P_.v * (J.turbo > 0 ? AJ.turboVel : 1);
    J.vel += (ob - J.vel) * Math.min(1, dt * 5);
    const z0 = J.pos + AJ.carroZ;
    J.pos += J.vel * dt;
    const z1 = J.pos + AJ.carroZ,
      ax = J.x;
    J.x += (J.carril * AJ.carril - J.x) * Math.min(1, dt * 15);
    J.inc += (((J.x - ax) / dt) * 0.07 - J.inc) * Math.min(1, dt * 14);
    J.fov += ((J.turbo > 0 ? 1 : 0) - J.fov) * Math.min(1, dt * 5);
    if (J.y > 0 || J.vy > 0) {
      J.vy -= 5200 * dt;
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
      while (J.ck < 3 && z1 >= P_.ck[J.ck + 1]) {
        J.ck++;
        guarda();
        son.bandera();
        if (J.vida < AJ.corazones) {
          J.vida++;
          chispa(10, ['#ff8fc4', '#fff']);
        }
      }
      if (J.modo === 'juega' && z1 >= P_.largo) {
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
    for (const o of P_.ob) if (o.fu) o.fu += dt;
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
  function pinta(dt) {
    const w = (((nivel - 1) / AJ.porMundo) | 0) % 5,
      p = PN[w],
      sg = P_.s,
      z1 = Math.max(0, J.pos + AJ.carroZ),
      pos = J.pos,
      U = Math.min(W * 0.52, H * 0.62) * (1 - J.fov * 0.08),
      hy = H * 0.43,
      at = (i) => sg[Math.max(0, Math.min(sg.length - 1, i))],
      ps = at((z1 / AJ.seg) | 0),
      pn = at(((z1 / AJ.seg) | 0) + 1),
      py = ps.y + (pn.y - ps.y) * ((z1 % AJ.seg) / AJ.seg),
      camY = py + AJ.camH + J.y * 0.28,
      camX = J.x * 550,
      b = Math.floor(pos / AJ.seg);
    const sa = J.sac > 0 && !calma ? J.sac * 44 * D : 0;
    g.setTransform(
      1,
      0,
      0,
      1,
      Math.round((Math.random() - 0.5) * sa),
      Math.round((Math.random() - 0.5) * sa),
    );
    g.fillStyle = gr(g, 0, 0, 0, hy + H * 0.03, ...p.c);
    g.fillRect(-30, -30, W + 60, H + 60);
    g.fillStyle = '#fff';
    for (let i = 0; i < 60; i++) {
      g.globalAlpha = 0.25 + 0.6 * Math.abs(Math.sin(i + J.t * 0.8));
      g.fillRect((((i * 137.5) % 997) / 997) * W, (((i * 53) % 100) / 100) * hy * 0.75, 2.2 * D, 2.2 * D);
    }
    g.globalAlpha = 1;
    J.cx = (J.cx || 0) - ps.c * J.vel * dt * 0.00002;
    const sr = H * 0.19 * (1 + J.pul * 0.03),
      sx = W * 0.5 + Math.sin(J.cx) * W * 0.22,
      sy = hy - H * 0.02;
    g.save();
    g.beginPath();
    g.rect(0, 0, W, hy + 2);
    g.clip();
    g.shadowColor = p.s[1];
    g.shadowBlur = 60 * D;
    g.fillStyle = gr(g, 0, sy - sr, 0, sy + sr * 0.5, ...p.s);
    g.beginPath();
    g.arc(sx, sy, sr, 0, 7);
    g.fill();
    g.shadowBlur = 0;
    g.clip();
    for (let i = 0; i < 5; i++) {
      g.fillStyle = p.c[1];
      g.globalAlpha = 0.75;
      g.fillRect(sx - sr, sy - sr * 0.42 + i * sr * 0.17, sr * 2, sr * (0.03 + i * 0.012));
    }
    g.globalAlpha = 1;
    g.restore();
    g.fillStyle = p.g;
    for (let i = -1; i < 26; i++) {
      const a = ((((i * 0.05 + J.cx * 0.12) % 1.3) + 1.3) % 1.3) * W - W * 0.1,
        h = H * (0.03 + ((((i * 37) % 11) + 11) % 11) * 0.0075);
      g.fillRect(a, hy - h, W * 0.042, h + 4);
      g.fillStyle = p.l + '70';
      g.fillRect(a + W * 0.01, hy - h * 0.7, W * 0.006, H * 0.006);
      g.fillRect(a + W * 0.026, hy - h * 0.5, W * 0.006, H * 0.006);
      g.fillStyle = p.g;
    }
    g.fillRect(-30, hy - 1, W + 60, H - hy + 40);
    g.fillStyle = gr(g, 0, hy, 0, hy + H * 0.16, p.l2 + '55', p.l2 + '00');
    g.fillRect(-30, hy, W + 60, H * 0.16);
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
        g.fillStyle = p.g;
        g.fillRect(-30, y0, W + 60, y1 - y0);
        if (((a.i % 4) + 4) % 4 === 0) {
          g.fillStyle = p.l2 + '50';
          g.fillRect(-30, y0, W + 60, Math.max(1, (y1 - y0) * 0.12));
        }
        tr(-1.02, 1.02, p.r);
        const bp = Math.floor((z / P_.pz) % 2) === 0;
        if (bp) tr(-1, 1, p.l + '12');
        tr(-1.06, -1, p.l);
        tr(1, 1.06, p.l);
        tr(-1.18, -1.06, p.l + '38');
        tr(1.06, 1.18, p.l + '38');
        if ((a.i >> 1) % 2) {
          tr(-0.322, -0.298, '#ffffffb0');
          tr(0.298, 0.322, '#ffffffb0');
        }
      }
      for (const t of a.s.pa) dib(S['t' + w + t.q], t.x * 1000, 0, z + 1, 820 * t.k);
      if (a.s.arco || a.s.meta) {
        const A = pt(-1150, 0, z + 1),
          B = pt(1150, 0, z + 1);
        if (A && B) {
          const h = 1250 * A[2],
            me = a.s.meta;
          g.globalAlpha = A[3];
          g.shadowColor = me ? '#ffd84d' : p.l2;
          g.shadowBlur = (10 + J.pul * 24) * D;
          g.strokeStyle = me ? '#ffd84d' : p.l2;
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
            250 * (1 + J.pul * 0.14),
          );
        else dib(S[o.t], o.x * 1000, 0, o.z, 520);
      }
      if (!ya && a.i <= ((z1 / AJ.seg) | 0)) {
        ya = true;
        const q = pt(J.x * 1000, 0, Math.max(z1, pos + 400));
        if (q) {
          g.fillStyle = '#0009';
          g.beginPath();
          g.ellipse(q[0], q[1], q[2] * 250, q[2] * 38, 0, 0, 7);
          g.fill();
          g.fillStyle = AMIGOS[datos.k][2] + '55';
          g.beginPath();
          g.ellipse(q[0], q[1], q[2] * (300 + J.pul * 90), q[2] * 56, 0, 0, 7);
          g.fill();
        }
        if (!(J.escudo > 0 && ((J.t * 13) | 0) % 2 && J.modo === 'juega'))
          dib(
            S['n' + datos.k],
            J.x * 1000,
            J.y - 46 + Math.abs(Math.sin(J.t * 16)) * 5,
            Math.max(z1, pos + 400),
            500,
            {
              r: J.inc * 0.5 + (J.modo === 'muere' ? Math.sin(J.t * 20) * 0.1 : 0) + 0.0001,
              x: J.modo === 'pasa' ? Math.max(0.15, Math.abs(Math.cos(J.t * 7))) : 1,
            },
          );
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
      g.fillStyle = '#0b1030e0';
      g.beginPath();
      rr(g, x, y, wd, 16 * D, 99);
      g.fill();
      g.strokeStyle = '#fff';
      g.lineWidth = 3 * D;
      g.stroke();
      if (k > 0.03) {
        g.fillStyle = J.turbo > 0 ? '#ff7ad1' : '#46e6ff';
        g.beginPath();
        rr(g, x, y, Math.max(16 * D, wd * k), 16 * D, 99);
        g.fill();
      }
    }
    pintaLetreros();
  }
  let hA = '';
  function pintaHud() {
    if (!P_) return;
    const p = J.modo === 'pasa' ? 100 : Math.max(0, Math.min(100, ((J.pos + AJ.carroZ) / P_.largo) * 100)),
      s = (p | 0) + '|' + datos.s + nivel;
    if (s === hA) return;
    hA = s;
    $('barra').style.width = p + '%';
    $('mon').textContent = datos.s;
    $('lugar').textContent = nivel;
    $('luego').textContent = nivel + 1;
  }
  let td = null;
  const toca = () => {
      td = { x: to.x, h: 0 };
    },
    suelta = () => {
      if (td && !td.h) {
        const k = td.x / innerWidth;
        k < 0.36 ? mueve(-1) : k > 0.64 ? mueve(1) : salta();
      }
      td = null;
    },
    desliza = (x, y) => {
      if (td && !td.h) {
        td.h = 1;
        Math.abs(x) > Math.abs(y) ? mueve(Math.sign(x)) : y < 0 && salta();
      }
    },
    tecla = (k) => {
      if (k === 'ArrowLeft') {
        mueve(-1);
        return true;
      }
      if (k === 'ArrowRight') {
        mueve(1);
        return true;
      }
      if (k === 'ArrowUp' || k === ' ' || k === 'Enter') {
        salta();
        return true;
      }
    };
  const PRUEBA = {
    get P() {
      return P_;
    },
    mueve,
    salta,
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
      dice({ s: T.niv + ' ' + nivel, t: 1.2, g: 0.9 });
      cv.focus({ preventScroll: true });
    },
    get test() {
      return PRUEBA;
    },
  };
};
