'use strict';
// Shared characters and rewards for every adventure. The profile supplies the balance.
window.MochiFriends = ({ sp, rr, gr, rad, bola, S, datos, LANG, IC, session, nota, son, fuegos, g, cv }) => {
  const $ = (id) => document.getElementById(id);
  const english = LANG === 'en';
  const names = english
    ? ['Frog', 'Bunny', 'Cat', 'Bear', 'Panda', 'Octopus', 'Dragon', 'Robot', 'Sun', 'Monster', 'Penguin']
    : ['Rana', 'Conejo', 'Gato', 'Oso', 'Panda', 'Pulpo', 'Dragón', 'Robot', 'Sol', 'Monstruo', 'Pingüino'];
  const FORMA = { brinca: 'q', neon: 'n' }[document.body.dataset.game] || 'o';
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
      nuevo: '¡Amigo nuevo!',
      cambia: 'Cambiar amigo',
      elige: '¿Con quién juegas?',
      listo: '¡Listo!',
      pum: '¡PUM!',
      ya: '¡Salta!',
      sigue: 'Desde la bandera',
      record: '¡Nuevo récord!',
      mejor: 'Récord',
      amigo: 'amigo',
      amigos: 'amigos',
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
      nuevo: 'New friend!',
      cambia: 'Change friend',
      elige: 'Who are you playing with?',
      listo: 'Done!',
      pum: 'CRASH!',
      ya: 'Jump!',
      sigue: 'Back to the flag',
      record: 'New best!',
      mejor: 'Best',
      amigo: 'friend',
      amigos: 'friends',
    },
  }[LANG];
  const AMIGOS = [
    [0, '#b9f5a0', '#62c66a', '#2f8a4c', 'rana'],
    [30, '#cfe6ff', '#6aa5f2', '#2f62b8', 'conejo'],
    [80, '#ffd9a0', '#ff9f3f', '#c4600f', 'gato'],
    [150, '#e3bd94', '#b57d4e', '#74481f', 'oso'],
    [250, '#ffffff', '#e3e6ee', '#9aa3b5', 'panda'],
    [400, '#ffc4dd', '#ff78ae', '#c43878', 'pulpo'],
    [600, '#d9ccff', '#9775ee', '#5835b5', 'dragon'],
    [850, '#c9f7ff', '#4fd0e6', '#17869c', 'robot'],
    [1200, '#fff2a6', '#ffcb30', '#c98a00', 'sol'],
    [1600, '#ffb0a3', '#f05145', '#a51d18', 'monstruo'],
    [0, '#9db8ee', '#34497a', '#182544', 'pinguino'],
  ];
  /* cada amigo tiene sus propios rasgos, para que se reconozca de lejos */
  const cara = (x, c, r, t, cx = 100, cy = 104) => {
    const [, a, b, d, k] = c,
      q = t === 'cubo',
      P = [-1, 1];
    const forma = (e = 0) => {
      x.beginPath();
      q ? rr(x, cx - r + e, cy - r + e, 2 * (r - e), 2 * (r - e), r * 0.34) : x.arc(cx, cy, r - e, 0, 7);
    };
    const o = (dx, dy, R, f = b, a1 = a, d1 = d) => bola(x, cx + dx * r, cy + dy * r, R * r, a1, f, d1),
      el = (dx, dy, w, h, f, g = 0) => {
        x.fillStyle = f;
        x.beginPath();
        x.ellipse(cx + dx * r, cy + dy * r, w * r, h * r, g, 0, 7);
        x.fill();
      },
      tri = (f, ...p) => {
        x.fillStyle = f;
        x.beginPath();
        p.forEach(([u, v], i) => x[i ? 'lineTo' : 'moveTo'](cx + u * r, cy + v * r));
        x.closePath();
        x.fill();
      },
      li = (w, f, ...p) => {
        x.strokeStyle = f;
        x.lineWidth = w * r;
        x.lineCap = x.lineJoin = 'round';
        x.beginPath();
        p.forEach(([u, v], i) => x[i ? 'lineTo' : 'moveTo'](cx + u * r, cy + v * r));
        x.stroke();
      };
    const ojo = (dx, dy, e = 1) => {
      el(dx, dy, 0.21 * e, 0.26 * e, '#fff');
      const p = dx - Math.sign(dx) * 0.045;
      el(p, dy + 0.04 * e, 0.135 * e, 0.18 * e, '#1b2433');
      el(p - 0.045 * e, dy - 0.04 * e, 0.055 * e, 0.055 * e, '#fff');
    };
    const boca = (y = 0.24, w = 0.22) => {
        x.fillStyle = '#7c1f2d';
        x.beginPath();
        x.arc(cx, cy + r * y, r * w, 0, Math.PI);
        x.fill();
        el(0, y + w * 0.72, w * 0.55, w * 0.27, '#ff8a94');
      },
      cach = (y = 0.24) => P.forEach((s) => el(s * 0.66, y, 0.16, 0.1, '#ff8fa070'));
    const cuerpo = () => {
      x.save();
      forma();
      x.fillStyle = gr(x, 0, cy - r, 0, cy + r, a, b, b, d);
      x.fill();
      x.clip();
      el(-0.1, -0.78, 0.78, 0.2, '#ffffff5c', -0.05);
      if (k === 'panda') P.forEach((s) => el(s * 0.38, -0.08, 0.27, 0.33, '#3a3f4c', s * 0.4));
      if (k === 'gato') for (const u of [-0.24, 0, 0.24]) li(0.1, d, [u, -1], [u * 0.8, u ? -0.62 : -0.52]);
      x.restore();
      x.lineWidth = r * 0.07;
      x.strokeStyle = '#ffffffa0';
      forma(r * 0.06);
      x.stroke();
    };
    if (k === 'pinguino') {
      const n = b,
        al = q ? 0.92 : 1;
      P.forEach((s) => {
        el(s * 0.42, 1.04, 0.36, 0.17, '#c96a00');
        el(s * 0.42, 0.99, 0.34, 0.15, '#ff9f1c');
        for (const u of [-0.16, 0, 0.16]) el(s * 0.42 + u, 1.05, 0.07, 0.07, '#ffc45e');
      });
      P.forEach((s) => el(s * 1.04, 0.3, 0.2, 0.58, n, -s * 0.42));
      P.forEach((s) => el(s * 1.02, 0.26, 0.1, 0.42, '#5a76b4', -s * 0.42));
      li(0.13, n, [-0.05, -0.9], [-0.24, -1.26]);
      li(0.13, n, [0.03, -0.9], [0.05, -1.34]);
      li(0.13, n, [0.1, -0.9], [0.3, -1.22]);
      x.save();
      forma();
      x.fillStyle = gr(x, 0, cy - r, 0, cy + r, '#5874b6', n, d);
      x.fill();
      x.clip();
      el(0, 0.62, 0.72 * al, 0.74, '#fff');
      P.forEach((s) => el(s * 0.35, -0.1, 0.42, 0.46, '#fff'));
      el(-0.3, -0.86, 0.5, 0.1, '#ffffff45', -0.12);
      x.restore();
      P.forEach((s) => ojo(s * 0.33, -0.14, 1.05));
      cach(0.16);
      tri('#d97900', [-0.25, 0.06], [0.25, 0.06], [0, 0.42]);
      tri('#ffb02e', [-0.25, 0.06], [0, -0.07], [0.25, 0.06], [0, 0.2]);
      el(-0.06, 0.03, 0.07, 0.03, '#fff3c4');
      x.fillStyle = '#e5383b';
      x.beginPath();
      x.moveTo(cx - 0.82 * r, cy + 0.5 * r);
      x.quadraticCurveTo(cx, cy + 0.86 * r, cx + 0.82 * r, cy + 0.5 * r);
      x.lineTo(cx + 0.78 * r, cy + 0.7 * r);
      x.quadraticCurveTo(cx, cy + 1.06 * r, cx - 0.78 * r, cy + 0.7 * r);
      x.fill();
      tri('#e5383b', [0.3, 0.7], [0.56, 0.64], [0.62, 1.08], [0.36, 1.12]);
      li(0.045, '#fff', [0.37, 1.02], [0.61, 0.98]);
      return;
    }
    if (k === 'rana') {
      for (const s of P) o(s * 0.52, -0.8, 0.4);
      cuerpo();
      for (const s of P) ojo(s * 0.52, -0.82, 1.15);
      cach(0.02);
      el(-0.1, -0.2, 0.035, 0.045, d);
      el(0.1, -0.2, 0.035, 0.045, d);
      x.strokeStyle = '#7c1f2d';
      x.lineWidth = r * 0.08;
      x.lineCap = 'round';
      x.beginPath();
      x.moveTo(cx - r * 0.52, cy + r * 0.08);
      x.quadraticCurveTo(cx, cy + r * 0.62, cx + r * 0.52, cy + r * 0.08);
      x.stroke();
      el(0, 0.45, 0.2, 0.11, '#ff8a94');
      return;
    }
    if (k === 'conejo') {
      for (const s of P) {
        x.fillStyle = gr(x, 0, cy - r * 2, 0, cy - r * 0.5, a, b);
        x.beginPath();
        x.ellipse(cx + s * r * 0.4, cy - r * 1.2, r * 0.25, r * 0.56, s * 0.16, 0, 7);
        x.fill();
        el(s * 0.4, -1.15, 0.12, 0.38, '#ffc2d6', s * 0.16);
      }
      cuerpo();
      P.forEach((s) => ojo(s * 0.4, -0.16));
      cach();
      P.forEach((s) => el(s * 0.15, 0.26, 0.2, 0.17, '#fff'));
      x.fillStyle = '#fff';
      x.strokeStyle = '#8fa3c4';
      x.lineWidth = r * 0.03;
      rr(x, cx - r * 0.13, cy + r * 0.36, r * 0.26, r * 0.24, r * 0.05);
      x.fill();
      x.stroke();
      li(0.03, '#8fa3c4', [0, 0.37], [0, 0.59]);
      tri('#ff7ea8', [-0.1, 0.12], [0.1, 0.12], [0, 0.24]);
      return;
    }
    if (k === 'gato') {
      for (const s of P) {
        tri(b, [s * 0.95, -0.4], [s * 0.88, -1.44], [s * 0.14, -0.85]);
        tri('#ffc2d6', [s * 0.8, -0.66], [s * 0.79, -1.18], [s * 0.38, -0.86]);
      }
      cuerpo();
      P.forEach((s) => ojo(s * 0.38, -0.12));
      cach();
      P.forEach((s) => el(s * 0.13, 0.27, 0.19, 0.15, '#fff3df'));
      tri('#ff6f91', [-0.1, 0.12], [0.1, 0.12], [0, 0.23]);
      for (const s of P)
        for (const v of [0, 0.13]) li(0.035, '#fff', [s * 0.38, 0.24 + v], [s * 0.92, 0.16 + v * 1.9]);
      x.strokeStyle = '#7c3a10';
      x.lineWidth = r * 0.05;
      for (const s of P) {
        x.beginPath();
        x.arc(cx + s * r * 0.1, cy + r * 0.29, r * 0.1, 0, Math.PI);
        x.stroke();
      }
      return;
    }
    if (k === 'oso' || k === 'panda') {
      const g = k === 'panda' ? '#3a3f4c' : b;
      for (const s of P) {
        o(s * 0.7, -0.8, 0.34, g, k === 'panda' ? '#5b6272' : a, k === 'panda' ? '#22262f' : d);
        if (k === 'oso') el(s * 0.7, -0.8, 0.18, 0.18, '#f0cfa4');
      }
      cuerpo();
      P.forEach((s) => ojo(s * 0.37, -0.12));
      cach();
      el(0, 0.32, 0.36, 0.29, k === 'oso' ? '#f7dfbd' : '#fff');
      el(0, 0.18, 0.14, 0.1, '#2b2330');
      el(-0.04, 0.15, 0.04, 0.025, '#fff');
      li(0.045, '#2b2330', [0, 0.26], [0, 0.36]);
      x.strokeStyle = '#2b2330';
      x.lineWidth = r * 0.045;
      for (const s of P) {
        x.beginPath();
        x.arc(cx + s * r * 0.1, cy + r * 0.36, r * 0.1, 0, Math.PI);
        x.stroke();
      }
      return;
    }
    if (k === 'pulpo') {
      for (let i = 0; i < 5; i++) {
        const u = -0.84 + i * 0.42;
        o(u, 0.96, 0.25);
        el(u, 1.08, 0.07, 0.06, '#ffe3ee');
      }
      cuerpo();
      P.forEach((s) => ojo(s * 0.34, -0.14, 1.1));
      cach();
      el(0, 0.34, 0.13, 0.15, '#7c1f2d');
      el(0, 0.4, 0.08, 0.07, '#ff8a94');
      for (const [u, v, w] of [
        [-0.5, -0.62, 0.09],
        [-0.26, -0.76, 0.06],
        [0.52, -0.58, 0.07],
      ])
        el(u, v, w, w, '#ffffff80');
      return;
    }
    if (k === 'dragon') {
      for (const s of P)
        tri(d, [s * 0.8, 0.2], [s * 1.46, -0.42], [s * 1.34, 0.08], [s * 1.48, 0.42], [s * 0.8, 0.55]);
      for (let i = 0; i < 3; i++)
        tri('#ffd84d', [-0.6 + i * 0.42, -0.82], [-0.39 + i * 0.42, -1.38], [-0.18 + i * 0.42, -0.82]);
      cuerpo();
      P.forEach((s) => ojo(s * 0.38, -0.14));
      cach();
      el(0, 0.34, 0.42, 0.27, a);
      for (const s of P) el(s * 0.15, 0.24, 0.05, 0.06, d);
      x.strokeStyle = '#5a2a7a';
      x.lineWidth = r * 0.05;
      x.beginPath();
      x.arc(cx, cy + r * 0.3, r * 0.22, 0.3, Math.PI - 0.3);
      x.stroke();
      for (const s of P) tri('#fff', [s * 0.2, 0.45], [s * 0.1, 0.48], [s * 0.15, 0.6]);
      return;
    }
    if (k === 'robot') {
      li(0.09, d, [0, -1], [0, -1.36]);
      o(0, -1.42, 0.17, '#ff6f61', '#ffd0c8', '#c0342a');
      for (const s of P) {
        x.fillStyle = d;
        rr(x, cx + s * r * 1.02 - r * 0.12, cy - r * 0.26, r * 0.24, r * 0.52, r * 0.08);
        x.fill();
      }
      cuerpo();
      x.fillStyle = '#12323d';
      rr(x, cx - r * 0.72, cy - r * 0.46, r * 1.44, r * 0.62, r * 0.22);
      x.fill();
      for (const s of P) {
        x.fillStyle = '#7dfcff';
        rr(x, cx + s * r * 0.33 - r * 0.14, cy - r * 0.34, r * 0.28, r * 0.36, r * 0.1);
        x.fill();
        el(s * 0.33 - 0.05, -0.24, 0.05, 0.06, '#fff');
      }
      x.fillStyle = '#fff';
      rr(x, cx - r * 0.36, cy + r * 0.32, r * 0.72, r * 0.26, r * 0.08);
      x.fill();
      for (let i = 0; i < 4; i++) li(0.035, d, [-0.22 + i * 0.147, 0.33], [-0.22 + i * 0.147, 0.57]);
      return;
    }
    if (k === 'sol')
      for (let i = 0; i < 12; i++) {
        const g = (i * Math.PI) / 6,
          h = g + 0.2,
          f = g - 0.2;
        tri(
          i % 2 ? '#ffb300' : '#ffd84d',
          [Math.cos(f) * 0.96, Math.sin(f) * 0.96],
          [Math.cos(g) * 1.38, Math.sin(g) * 1.38],
          [Math.cos(h) * 0.96, Math.sin(h) * 0.96],
        );
      }
    if (k === 'monstruo') {
      for (const s of P) tri('#fff3d0', [s * 0.84, -0.66], [s * 1.06, -1.36], [s * 0.36, -0.92]);
      cuerpo();
      el(0, -0.2, 0.42, 0.44, '#fff');
      el(0, -0.14, 0.23, 0.27, '#1b2433');
      el(-0.08, -0.26, 0.09, 0.09, '#fff');
      cach(0.3);
      x.fillStyle = '#5a1020';
      rr(x, cx - r * 0.42, cy + r * 0.36, r * 0.84, r * 0.3, r * 0.13);
      x.fill();
      for (const u of [-0.24, 0, 0.24]) tri('#fff', [u - 0.09, 0.36], [u + 0.09, 0.36], [u, 0.53]);
      return;
    }
    cuerpo();
    P.forEach((s) => ojo(s * 0.36, -0.12));
    cach();
    boca();
  };
  AMIGOS.forEach((c, i) => {
    sp('q' + i, 200, 200, (x) => cara(x, c, 62, 'cubo', 100, 114));
    sp('o' + i, 200, 200, (x) => cara(x, c, 62, 'bola', 100, 112));
  });
  function starPortraits() {
    // The selected friend pilots the ship on the cover and the level map.
    AMIGOS.forEach((c, i) =>
      sp('n' + i, 260, 300, (x) => {
        const [, a, b, d] = c;
        for (const s of [-1, 1]) {
          x.fillStyle = gr(x, 130, 0, 130 + s * 120, 0, '#fff', '#c9d6ea');
          x.beginPath();
          x.moveTo(130 + s * 34, 120);
          x.quadraticCurveTo(130 + s * 112, 168, 130 + s * 120, 232);
          x.lineTo(130 + s * 40, 214);
          x.fill();
          x.fillStyle = gr(x, 0, 150, 0, 240, a, b, d);
          x.beginPath();
          x.moveTo(130 + s * 60, 158);
          x.quadraticCurveTo(130 + s * 108, 188, 130 + s * 120, 232);
          x.lineTo(130 + s * 66, 219);
          x.fill();
          x.fillStyle = '#31405f';
          x.beginPath();
          rr(x, 130 + s * 84 - 10, 140, 20, 64, 9);
          x.fill();
          x.fillStyle = '#7ef3ff';
          x.beginPath();
          rr(x, 130 + s * 84 - 6, 134, 12, 26, 6);
          x.fill();
        }
        x.fillStyle = '#31405f';
        x.beginPath();
        rr(x, 92, 214, 76, 38, 12);
        x.fill();
        x.fillStyle = gr(x, 70, 0, 190, 0, a, b, d);
        x.beginPath();
        x.moveTo(130, 8);
        x.bezierCurveTo(196, 66, 200, 170, 176, 232);
        x.lineTo(84, 232);
        x.bezierCurveTo(60, 170, 64, 66, 130, 8);
        x.fill();
        x.fillStyle = '#ffffff66';
        x.beginPath();
        x.ellipse(98, 110, 12, 58, 0.1, 0, 7);
        x.fill();
        x.fillStyle = '#fff';
        x.beginPath();
        x.moveTo(130, 8);
        x.quadraticCurveTo(158, 34, 168, 66);
        x.quadraticCurveTo(130, 82, 92, 66);
        x.quadraticCurveTo(102, 34, 130, 8);
        x.fill();
        x.fillStyle = '#31405f';
        x.beginPath();
        x.arc(130, 138, 50, 0, 7);
        x.fill();
        x.fillStyle = rad(x, 130, 138, 44, '#dff9ff', '#7fd4f2', '#2b7fb0');
        x.beginPath();
        x.arc(130, 138, 43, 0, 7);
        x.fill();
        x.save();
        x.clip();
        x.drawImage(S['o' + i], 82, 84, 96, 96);
        x.restore();
        x.strokeStyle = '#ffffffb0';
        x.lineWidth = 6;
        x.beginPath();
        x.arc(130, 138, 36, 3.7, 4.9);
        x.stroke();
      }),
    );

    const alienColors = [
      ['#d8ffb0', '#6fdc5a', '#2b8a3a'],
      ['#f0ccff', '#b36bff', '#6527b5'],
      ['#ffe0a8', '#ff9a3c', '#c2500c'],
      ['#ffd0e4', '#ff6fae', '#b82a6e'],
      ['#c6f6ff', '#3cc8f0', '#136f9e'],
    ];
    const alienEye = (x, a, b, r, m = 0) => {
      x.fillStyle = '#fff';
      x.beginPath();
      x.arc(a, b, r, 0, 7);
      x.fill();
      x.fillStyle = '#1b2040';
      x.beginPath();
      x.arc(a, b + r * 0.16, r * 0.58, 0, 7);
      x.fill();
      x.fillStyle = '#fff';
      x.beginPath();
      x.arc(a - r * 0.2, b - r * 0.1, r * 0.2, 0, 7);
      x.fill();
      if (m) {
        x.strokeStyle = '#1b2040';
        x.lineWidth = r * 0.34;
        x.beginPath();
        x.moveTo(a - r * m, b - r * 1.15);
        x.lineTo(a + r * m, b - r * 0.72);
        x.stroke();
      }
    };
    const smile = (x, a, b, r) => {
      x.fillStyle = '#5a1030';
      x.beginPath();
      x.arc(a, b, r, 0, Math.PI);
      x.fill();
      x.fillStyle = '#fff';
      x.beginPath();
      rr(x, a - r * 0.62, b, r * 1.24, r * 0.32, r * 0.1);
      x.fill();
    };
    sp('m0', 200, 200, (x) => {
      const c = alienColors[0];
      x.strokeStyle = c[2];
      x.lineWidth = 8;
      for (const s of [-1, 1]) {
        x.beginPath();
        x.moveTo(100 + s * 26, 62);
        x.quadraticCurveTo(100 + s * 34, 30, 100 + s * 52, 24);
        x.stroke();
        bola(x, 100 + s * 54, 22, 13, '#fff7c0', '#ffd23f', '#d98900');
      }
      for (const s of [-1, 0, 1]) bola(x, 100 + s * 42, 160, 20, ...c);
      bola(x, 100, 110, 66, ...c);
      alienEye(x, 100, 98, 32);
      smile(x, 100, 140, 18);
    });
    sp('m1', 200, 200, (x) => {
      const c = alienColors[1];
      for (let i = 0; i < 4; i++) {
        x.strokeStyle = c[i % 2 ? 1 : 2];
        x.lineWidth = 20;
        x.beginPath();
        x.moveTo(52 + i * 32, 130);
        x.quadraticCurveTo(44 + i * 36, 160, (i % 2 ? 64 : 36) + i * 34, 186);
        x.stroke();
      }
      bola(x, 100, 90, 70, ...c);
      x.fillStyle = '#ffffff50';
      for (const [a, b, r] of [
        [60, 50, 10],
        [84, 36, 6],
        [142, 54, 8],
      ]) {
        x.beginPath();
        x.arc(a, b, r, 0, 7);
        x.fill();
      }
      alienEye(x, 74, 88, 22, 0.9);
      alienEye(x, 126, 88, 22, -0.9);
      smile(x, 100, 122, 17);
    });
  }
  const isPatrol = document.body.dataset.game === 'stars';
  if (isPatrol) starPortraits();

  const order = [0, 10, 1, 2, 3, 4, 5, 6, 7, 8, 9];
  const sprite = () => S[FORMA + datos.k];
  const portrait = () => (isPatrol ? S['n' + datos.k] : sprite()).toDataURL();
  let txt = [],
    earned = 0;
  const dice = (o) => {
    txt = [o];
  };
  const clear = () => {
    txt = [];
  };
  const guarda = (action = 'save', level = session.level, flag = session.flag) => {
    session.saveProgress(action, level, earned, datos.k, datos.r || 0, flag || 0);
    earned = 0;
  };
  const el = function (x, a, b, w, h, f, g) {
      x.fillStyle = f;
      x.beginPath();
      x.ellipse(a, b, w, h, g || 0, 0, 7);
      x.fill();
    },
    po = function (x, f, p) {
      x.fillStyle = f;
      x.beginPath();
      p.forEach(function (q, i) {
        x[i ? 'lineTo' : 'moveTo'](q[0], q[1]);
      });
      x.closePath();
      x.fill();
    },
    gd = function (x, a, b, c, e) {
      let z = x.createLinearGradient(0, a, 0, b);
      z.addColorStop(0, c);
      z.addColorStop(1, e);
      return z;
    };
  const ACC = [
    [0, 'Nada', 'None', null],
    [
      60,
      'Gorra',
      'Cap',
      function (x, c, y, r) {
        x.fillStyle = gd(x, y - r * 1.3, y - r * 0.5, '#ff7a6b', '#d92632');
        x.beginPath();
        x.arc(c, y - r * 0.52, r * 0.74, Math.PI, 0);
        x.fill();
        el(x, c + r * 0.5, y - r * 0.52, r * 0.72, r * 0.15, '#a3161f');
        el(x, c, y - r * 1.25, r * 0.1, r * 0.07, '#fff');
      },
    ],
    [
      120,
      'Lazo',
      'Bow',
      function (x, c, y, r) {
        for (let s = -1; s < 2; s += 2)
          po(x, s < 0 ? '#ff70b8' : '#ff8fc8', [
            [c, y - r * 0.92],
            [c + s * r * 0.62, y - r * 1.24],
            [c + s * r * 0.62, y - r * 0.58],
          ]);
        el(x, c, y - r * 0.91, r * 0.16, r * 0.18, '#c43878');
      },
    ],
    [
      220,
      'Lentes de sol',
      'Sunglasses',
      function (x, c, y, r) {
        x.strokeStyle = '#14192a';
        x.lineWidth = r * 0.1;
        x.beginPath();
        x.moveTo(c - r * 0.9, y - r * 0.2);
        x.lineTo(c + r * 0.9, y - r * 0.2);
        x.stroke();
        for (let s = -1; s < 2; s += 2) {
          x.fillStyle = gd(x, y - r * 0.35, y + r * 0.2, '#3b4a78', '#14192a');
          x.beginPath();
          rr(x, c + s * r * 0.4 - r * 0.3, y - r * 0.36, r * 0.6, r * 0.46, r * 0.17);
          x.fill();
          po(x, '#ffffff60', [
            [c + s * r * 0.4 - r * 0.18, y - r * 0.3],
            [c + s * r * 0.4, y - r * 0.3],
            [c + s * r * 0.4 - r * 0.12, y],
          ]);
        }
      },
    ],
    [
      350,
      'Flor',
      'Flower',
      function (x, c, y, r) {
        let a = c + r * 0.58,
          b = y - r * 0.82;
        for (let i = 0; i < 6; i++)
          el(
            x,
            a + Math.cos(i * 1.047) * r * 0.2,
            b + Math.sin(i * 1.047) * r * 0.2,
            r * 0.17,
            r * 0.17,
            i % 2 ? '#ffb3d6' : '#ff8fc4',
          );
        el(x, a, b, r * 0.14, r * 0.14, '#ffd23f');
      },
    ],
    [
      500,
      'Gorro de fiesta',
      'Party hat',
      function (x, c, y, r) {
        x.save();
        x.beginPath();
        x.moveTo(c - r * 0.48, y - r * 0.68);
        x.lineTo(c, y - r * 1.62);
        x.lineTo(c + r * 0.48, y - r * 0.68);
        x.quadraticCurveTo(c, y - r * 0.5, c - r * 0.48, y - r * 0.68);
        x.fillStyle = '#8c4be0';
        x.fill();
        x.clip();
        x.strokeStyle = '#ffd23f';
        x.lineWidth = r * 0.14;
        for (let i = 0; i < 4; i++) {
          x.beginPath();
          x.moveTo(c - r, y - r * (0.55 + i * 0.32));
          x.lineTo(c + r, y - r * (0.9 + i * 0.32));
          x.stroke();
        }
        x.restore();
        el(x, c, y - r * 1.6, r * 0.15, r * 0.15, '#ff70b8');
      },
    ],
    [
      700,
      'Audífonos',
      'Headphones',
      function (x, c, y, r) {
        x.strokeStyle = '#2b3350';
        x.lineWidth = r * 0.15;
        x.beginPath();
        x.arc(c, y - r * 0.1, r * 1.06, Math.PI * 1.08, -Math.PI * 0.08);
        x.stroke();
        for (let s = -1; s < 2; s += 2) {
          x.fillStyle = gd(x, y - r * 0.3, y + r * 0.3, '#5fe0ff', '#1683b8');
          x.beginPath();
          rr(x, c + s * r * 1.03 - r * 0.17, y - r * 0.3, r * 0.34, r * 0.62, r * 0.15);
          x.fill();
        }
      },
    ],
    [
      1000,
      'Corona',
      'Crown',
      function (x, c, y, r) {
        po(x, '#e09a00', [
          [c - r * 0.64, y - r * 0.58],
          [c - r * 0.72, y - r * 1.28],
          [c - r * 0.34, y - r * 0.95],
          [c, y - r * 1.46],
          [c + r * 0.34, y - r * 0.95],
          [c + r * 0.72, y - r * 1.28],
          [c + r * 0.64, y - r * 0.58],
        ]);
        po(x, '#ffd23f', [
          [c - r * 0.58, y - r * 0.66],
          [c - r * 0.64, y - r * 1.14],
          [c - r * 0.32, y - r * 0.86],
          [c, y - r * 1.32],
          [c + r * 0.32, y - r * 0.86],
          [c + r * 0.64, y - r * 1.14],
          [c + r * 0.58, y - r * 0.66],
        ]);
        el(x, c, y - r * 0.84, r * 0.1, r * 0.12, '#ee3b42');
        for (let s = -1; s < 2; s += 2) el(x, c + s * r * 0.36, y - r * 0.78, r * 0.07, r * 0.08, '#2f7df0');
      },
    ],
    [
      1400,
      'Antifaz',
      'Hero mask',
      function (x, c, y, r) {
        x.save();
        x.beginPath();
        x.moveTo(c - r * 0.96, y - r * 0.42);
        x.quadraticCurveTo(c, y - r * 0.62, c + r * 0.96, y - r * 0.42);
        x.quadraticCurveTo(c + r * 0.86, y + r * 0.22, c + r * 0.34, y + r * 0.14);
        x.quadraticCurveTo(c, y - r * 0.02, c - r * 0.34, y + r * 0.14);
        x.quadraticCurveTo(c - r * 0.86, y + r * 0.22, c - r * 0.96, y - r * 0.42);
        for (let s = -1; s < 2; s += 2) {
          x.moveTo(c + s * r * 0.37 + r * 0.23, y - r * 0.13);
          x.ellipse(c + s * r * 0.37, y - r * 0.13, r * 0.23, r * 0.25, 0, 0, 7);
        }
        x.fillStyle = '#2f62d8';
        x.fill('evenodd');
        x.restore();
      },
    ],
    [
      2000,
      'Mago',
      'Wizard hat',
      function (x, c, y, r) {
        el(x, c, y - r * 0.66, r * 1.02, r * 0.2, '#33206e');
        po(x, '#5a35c4', [
          [c - r * 0.6, y - r * 0.7],
          [c - r * 0.12, y - r * 1.3],
          [c + r * 0.34, y - r * 1.72],
          [c + r * 0.24, y - r * 1.28],
          [c + r * 0.6, y - r * 0.7],
        ]);
        for (let i = 0; i < 3; i++)
          el(x, c - r * 0.22 + i * r * 0.22, y - r * (0.86 + (i % 2) * 0.24), r * 0.07, r * 0.07, '#ffd23f');
      },
    ],
    [
      3000,
      'Vaquero',
      'Cowboy hat',
      function (x, c, y, r) {
        x.fillStyle = '#7a4a22';
        x.beginPath();
        x.moveTo(c - r * 1.22, y - r * 0.84);
        x.quadraticCurveTo(c - r * 0.7, y - r * 0.42, c, y - r * 0.52);
        x.quadraticCurveTo(c + r * 0.7, y - r * 0.42, c + r * 1.22, y - r * 0.84);
        x.quadraticCurveTo(c + r * 0.7, y - r * 0.66, c, y - r * 0.72);
        x.quadraticCurveTo(c - r * 0.7, y - r * 0.66, c - r * 1.22, y - r * 0.84);
        x.fill();
        x.fillStyle = gd(x, y - r * 1.5, y - r * 0.6, '#c98a4e', '#9a6230');
        x.beginPath();
        x.moveTo(c - r * 0.58, y - r * 0.62);
        x.quadraticCurveTo(c - r * 0.56, y - r * 1.5, c - r * 0.2, y - r * 1.38);
        x.quadraticCurveTo(c, y - r * 1.2, c + r * 0.2, y - r * 1.38);
        x.quadraticCurveTo(c + r * 0.56, y - r * 1.5, c + r * 0.58, y - r * 0.62);
        x.quadraticCurveTo(c, y - r * 0.5, c - r * 0.58, y - r * 0.62);
        x.fill();
        x.strokeStyle = '#5b3415';
        x.lineWidth = r * 0.1;
        x.beginPath();
        x.moveTo(c - r * 0.58, y - r * 0.74);
        x.quadraticCurveTo(c, y - r * 0.62, c + r * 0.58, y - r * 0.74);
        x.stroke();
      },
    ],
    [
      4500,
      'Explorador',
      'Explorer',
      function (x, c, y, r) {
        x.fillStyle = gd(x, y - r * 1.35, y - r * 0.5, '#ffd94f', '#e8a400');
        x.beginPath();
        x.arc(c, y - r * 0.5, r * 0.82, Math.PI, 0);
        x.fill();
        el(x, c, y - r * 0.5, r * 0.98, r * 0.13, '#c98600');
        x.fillStyle = '#39465e';
        x.beginPath();
        rr(x, c - r * 0.24, y - r * 1.16, r * 0.48, r * 0.4, r * 0.1);
        x.fill();
        el(x, c, y - r * 0.96, r * 0.15, r * 0.15, '#fff8c9');
      },
    ],
    [
      6500,
      'Pirata',
      'Pirate hat',
      function (x, c, y, r) {
        x.fillStyle = '#1d2233';
        x.beginPath();
        x.moveTo(c - r * 1.12, y - r * 0.58);
        x.quadraticCurveTo(c - r * 0.7, y - r * 1.36, c, y - r * 1.46);
        x.quadraticCurveTo(c + r * 0.7, y - r * 1.36, c + r * 1.12, y - r * 0.58);
        x.quadraticCurveTo(c, y - r * 0.8, c - r * 1.12, y - r * 0.58);
        x.fill();
        x.strokeStyle = '#ffd23f';
        x.lineWidth = r * 0.07;
        x.stroke();
        for (let i = 0; i < 5; i++) {
          let a = -1.571 + i * 1.2566,
            b = a + 0.628;
          if (!i) x.beginPath();
          x[i ? 'lineTo' : 'moveTo'](c + Math.cos(a) * r * 0.24, y - r * 1.04 + Math.sin(a) * r * 0.24);
          x.lineTo(c + Math.cos(b) * r * 0.1, y - r * 1.04 + Math.sin(b) * r * 0.1);
        }
        x.closePath();
        x.fillStyle = '#fff';
        x.fill();
      },
    ],
    [
      9000,
      'Astronauta',
      'Astronaut',
      function (x, c, y, r) {
        x.lineWidth = r * 0.17;
        x.strokeStyle = '#eef3fa';
        x.beginPath();
        x.arc(c, y - r * 0.06, r * 1.2, 0, 7);
        x.stroke();
        x.lineWidth = r * 0.05;
        x.strokeStyle = '#8fa3c4';
        x.beginPath();
        x.arc(c, y - r * 0.06, r * 1.1, 0, 7);
        x.stroke();
        x.strokeStyle = '#ffffffa0';
        x.lineWidth = r * 0.1;
        x.beginPath();
        x.arc(c, y - r * 0.06, r * 0.96, 3.5, 4.3);
        x.stroke();
        el(x, c, y - r * 1.4, r * 0.09, r * 0.09, '#ee3b42');
      },
    ],
    [
      12000,
      'Arcoíris',
      'Rainbow',
      function (x, c, y, r) {
        ['#ff4d5e', '#ff9f3f', '#ffd62e', '#5fd84f', '#4a8dff', '#a531ee'].forEach(function (f, i) {
          x.strokeStyle = f;
          x.lineWidth = r * 0.1;
          x.beginPath();
          x.arc(c, y - r * 0.55, r * (1 - i * 0.095), Math.PI, 0);
          x.stroke();
        });
        for (let s = -1; s < 2; s += 2)
          for (let i = 0; i < 3; i++)
            el(
              x,
              c + s * r * 0.76 + (i - 1) * r * 0.17,
              y - r * 0.55 - (i === 1 ? r * 0.06 : 0),
              r * 0.17,
              r * 0.14,
              '#fff',
            );
      },
    ],
  ];

  const original = new WeakMap();
  const frames = { o: [100, 112, 62], q: [100, 114, 62], n: [160, 50, 31], p: [75, 80, 57] };
  const hasWardrobe = !['cars', 'leap'].includes(document.body.dataset.game);
  function drawAccessory(canvas, id, shape) {
    const x = canvas.getContext('2d');
    x.save();
    x.lineJoin = x.lineCap = 'round';
    ACC[id][3]?.(x, ...shape);
    x.restore();
  }
  function applyOutfit() {
    if (!hasWardrobe) return;
    for (const [key, canvas] of Object.entries(S)) {
      const match = /^([oqnp])(\d+)$/.exec(key);
      if (!match || !canvas.getContext) continue;
      const type = match[1];
      const index = Number(type === 'p' ? key.slice(1, -1) : match[2]);
      if (index >= AMIGOS.length || (type === 'p' && canvas.width !== 150)) continue;
      if (type === 'n' && ![260, 320, 640].includes(canvas.width)) continue;
      if (!original.has(canvas)) {
        const base = document.createElement('canvas');
        base.width = canvas.width;
        base.height = canvas.height;
        base.getContext('2d').drawImage(canvas, 0, 0);
        original.set(canvas, base);
      }
      const x = canvas.getContext('2d');
      x.save();
      x.resetTransform();
      x.clearRect(0, 0, canvas.width, canvas.height);
      x.drawImage(original.get(canvas), 0, 0);
      if (index === datos.k && datos.a) {
        const shape = type === 'n' && canvas.width === 260 ? [130, 138, 30]
          : type === 'n' && canvas.width === 640 ? [320, 100, 62] : frames[type];
        drawAccessory(canvas, datos.a, shape);
      }
      x.restore();
    }
    for (const id of ['r2', 'retrato', 'cocheMapa']) if ($(id)) $(id).src = portrait();
  }
  function preview(id) {
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = 200;
    const x = canvas.getContext('2d');
    if (id) {
      const base = S['o' + datos.k];
      x.drawImage(original.get(base) || base, 0, 0);
      drawAccessory(canvas, id, frames.o);
    } else {
      x.strokeStyle = '#fff';
      x.lineWidth = 12;
      x.beginPath();
      x.arc(100, 100, 46, 0, 7);
      x.moveTo(67, 67);
      x.lineTo(133, 133);
      x.stroke();
    }
    return canvas;
  }
  function nextPrize() {
    const prizes = [
      ...AMIGOS.map(([cost], i) => ({ cost, friend: i })),
      ...ACC.map(([cost], i) => ({ cost, accessory: i })),
    ]
      .filter((p) => p.cost > datos.s)
      .sort((a, b) => a.cost - b.cost);
    return prizes[0];
  }
  const prizeImage = (p) => (p.friend === undefined ? preview(p.accessory) : S[FORMA + p.friend]);
  function ropa() {
    const grid = $('amigos');
    grid.replaceChildren();
    const group = (label, items, selected, image, name) => {
      const heading = document.createElement('h2');
      heading.textContent = label;
      const list = document.createElement('div');
      list.className = 'fi';
      grid.append(heading, list);
      let locked = 0;
      for (const i of items) {
        const cost = (selected === 'k' ? AMIGOS : ACC)[i][0];
        const remaining = Math.max(0, cost - datos.s);
        if (selected === 'a' && remaining && ++locked > 3) break;
        const button = document.createElement('button');
        button.disabled = remaining > 0;
        button.className = remaining ? 'x' : i === (datos[selected] || 0) ? 'a' : '';
        button.setAttribute('aria-pressed', String(button.className === 'a'));
        button.setAttribute('aria-label', name(i) + (remaining ? ' · ★ ' + remaining : ''));
        button.innerHTML =
          '<img alt="" src="' +
          image(i).toDataURL() +
          '">' +
          (remaining ? '<small>' + IC.e + remaining + '</small>' : '');
        button.onclick = () => {
          datos[selected] = i;
          applyOutfit();
          guarda('choose');
          ropa();
          grid
            .querySelectorAll('.fi')
            [selected === 'k' ? 0 : 1].querySelector('.a')
            .focus({ preventScroll: true });
          son.pasa();
        };
        list.append(button);
      }
    };
    group(
      english ? 'Friends' : 'Amigos',
      order,
      'k',
      (i) => S[FORMA + i],
      (i) => names[i],
    );
    group(english ? 'Accessories' : 'Accesorios', ACC.keys(), 'a', preview, (i) => ACC[i][english ? 2 : 1]);
    $('ropat').textContent = T.elige + ' · ★ ' + datos.s;
  }
  function abreRopa() {
    ropa();
    $('ropa').classList.add('on');
    $('amigos').querySelector('.a').focus({ preventScroll: true });
  }
  $('ropab').textContent = $('cambia').textContent = T.cambia;
  $('ropab').onclick = $('cambia').onclick = abreRopa;
  $('listo').textContent = T.listo;
  $('listo').onclick = () => {
    $('ropa').classList.remove('on');
    $($('menu').classList.contains('on') ? 'jugar' : 'sig').focus({ preventScroll: true });
  };
  function subeNivel() {
    const n = session.level + 1;
    datos.n = Math.max(datos.n, n);
    guarda('advance', n - 1, 0);
    fuegos(5);
    son.meta();
    son.publico();
    dice({ s: T.niv + ' ' + n, b: T.gana, t: 2.2, g: 1, c: '#ffd84d' });
  }
  function parada(level = session.level) {
    fuegos(12);
    if ($('podio')) $('podio').replaceChildren();
    if ($('picture')) $('picture').hidden = true;
    $('fin').className = 'capa on gana copon';
    $('ftit').textContent = T.parada;
    $('fsub').textContent = T.llegas.replace('#', level);
    const p = nextPrize();
    $('est').innerHTML = p
      ? '<div class="falta"><img alt="" src="' +
        prizeImage(p).toDataURL() +
        '"><b><i style="width:' +
        (datos.s / p.cost) * 100 +
        '%"></i></b><span>' +
        datos.s +
        '/' +
        p.cost +
        '</span></div>'
      : '';
    $('sig').textContent = T.seguirya;
    $('sig').style.display = '';
    $('otra').style.display = 'none';
    $('cambia').hidden = !hasWardrobe;
    $('sig').focus({ preventScroll: true });
  }
  function gana1(k = 1) {
    const next = nextPrize();
    datos.s += k;
    earned += k;
    if (next && datos.s >= next.cost) {
      S.unlocked = prizeImage(next);
      const label = next.friend === undefined ? (english ? 'New outfit!' : '¡Algo nuevo!') : T.nuevo;
      dice({ s: label, t: 2, g: 0.62, c: '#8be28a', im: 'unlocked' });
      son.pasa();
    }
    guarda();
  }
  function balance(value) {
    datos.s = Math.max(datos.s, value);
  }
  function letreros(dt) {
    for (const t of txt) t.t -= dt;
    txt = txt.filter((t) => t.t > 0);
  }
  function pintaLetreros(y0) {
    // The banner uses canvas pixels. Preserve the scene's scale for the next level.
    g.save();
    g.setTransform(1, 0, 0, 1, 0, 0);
    g.textAlign = 'center';
    g.lineJoin = 'round';
    for (const t of txt) {
      const f = Math.min(cv.width * 0.15, cv.height * 0.16) * t.g,
        y = y0 || cv.height * 0.36;
      g.globalAlpha = Math.min(1, t.t * 4);
      const es = (s, f, y, c) => {
        g.font = `700 ${f}px Fredoka`;
        g.lineWidth = f * 0.2;
        g.strokeStyle = '#1B3A4B';
        g.strokeText(s, cv.width / 2, y, cv.width * 0.92);
        g.fillStyle = c;
        g.fillText(s, cv.width / 2, y, cv.width * 0.92);
      };
      es(t.s, f, y, t.c || '#fff');
      if (t.b) es(t.b, f * 0.5, y + f * 0.72, '#fff');
      if (t.im) g.drawImage(S[t.im], cv.width / 2 - f * 0.9, y + f * 0.05, f * 1.8, f * 1.8);
    }
    g.restore();
  }
  function corazones(n, m, t) {
    g.setTransform(1, 0, 0, 1, 0, 0);
    const D = cv.width / innerWidth,
      r = 13 * D,
      y = (innerWidth < 700 ? 128 : 88) * D;
    for (let i = 0; i < m; i++) {
      const x = cv.width / 2 + (i - (m - 1) / 2) * r * 2.7,
        v = i < n,
        k = v && n === 1 ? 1 + Math.sin(t * 9) * 0.12 : 1;
      g.save();
      g.translate(x, y);
      g.scale((k * r) / 12, (k * r) / 12);
      g.beginPath();
      g.moveTo(0, 10);
      g.bezierCurveTo(-18, -3, -9, -16, 0, -6);
      g.bezierCurveTo(9, -16, 18, -3, 0, 10);
      g.lineWidth = 5;
      g.strokeStyle = '#fff';
      g.lineJoin = 'round';
      g.stroke();
      g.fillStyle = v ? '#ff3f6c' : '#5b6785';
      g.fill();
      g.restore();
    }
  }
  return {
    T,
    AMIGOS,
    corazones,
    dice,
    clear,
    guarda,
    subeNivel,
    parada,
    gana1,
    letreros,
    pintaLetreros,
    portrait,
    sprite,
    balance,
    hasWardrobe,
    applyOutfit,
  };
};
