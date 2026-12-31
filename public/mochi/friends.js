'use strict';
// Shared characters and rewards for every adventure. The profile supplies the balance.
window.MochiFriends = ({ sp, rr, gr, bola, S, datos, LANG, IC, session, nota, son, fuegos, g, cv }) => {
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
  const order = [0, 10, 1, 2, 3, 4, 5, 6, 7, 8, 9];
  const abiertos = () => AMIGOS.filter((a) => a[0] <= datos.s).length;
  const sprite = () => S[FORMA + datos.k];
  const portrait = () => sprite().toDataURL();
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
  function ropa() {
    const grid = $('amigos');
    grid.replaceChildren();
    for (const i of order) {
      const a = AMIGOS[i];
      const ab = a[0] <= datos.s,
        b = document.createElement('button');
      b.disabled = !ab;
      b.className = (ab ? '' : 'x') + (i === datos.k ? ' a' : '');
      b.setAttribute('aria-label', names[i]);
      b.innerHTML =
        '<img alt="" src="' +
        S[FORMA + i].toDataURL() +
        '">' +
        (ab ? '' : '<small>' + IC.e + a[0] + '</small>');
      b.onclick = () => {
        datos.k = i;
        guarda('choose');
        $('r2').src = portrait();
        ropa();
        $('amigos').querySelector('.a').focus({ preventScroll: true });
        son.pasa();
        if ($('cocheMapa')) $('cocheMapa').src = portrait();
      };
      grid.append(b);
    }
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
    const p = AMIGOS.find((a) => a[0] > datos.s);
    $('est').innerHTML = p
      ? '<div class="falta"><img alt="" src="' +
        S[FORMA + AMIGOS.indexOf(p)].toDataURL() +
        '"><b><i style="width:' +
        (datos.s / p[0]) * 100 +
        '%"></i></b><span>' +
        datos.s +
        '/' +
        p[0] +
        '</span></div>'
      : '';
    $('sig').textContent = T.seguirya;
    $('sig').style.display = '';
    $('otra').style.display = 'none';
    $('cambia').hidden = false;
    $('sig').focus({ preventScroll: true });
  }
  function gana1(k = 1) {
    const a = abiertos();
    datos.s += k;
    earned += k;
    if (abiertos() > a) {
      const i = order[abiertos() - 1];
      dice({ s: T.nuevo, t: 2, g: 0.62, c: '#8be28a', im: FORMA + i });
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
  };
};
