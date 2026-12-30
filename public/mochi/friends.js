'use strict';
// Shared characters and rewards for every adventure. The profile supplies the balance.
window.MochiFriends = ({ sp, rr, gr, bola, S, datos, LANG, IC, session, nota, son, fuegos, g, cv }) => {
  const $ = (id) => document.getElementById(id);
  const english = LANG === 'en';
  const names = english
    ? ['Frog', 'Bunny', 'Cat', 'Bear', 'Panda', 'Octopus', 'Dragon', 'Robot', 'Sun', 'Monster']
    : ['Rana', 'Conejo', 'Gato', 'Oso', 'Panda', 'Pulpo', 'Dragón', 'Robot', 'Sol', 'Monstruo'];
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
  ];
  const cara = (x, c, r, t, cx = 100, cy = 104) => {
    const [, a, b, d] = c;
    const q = t === 'cubo';
    const forma = (e = 0) => {
      x.beginPath();
      q ? rr(x, cx - r + e, cy - r + e, 2 * (r - e), 2 * (r - e), r * 0.34) : x.arc(cx, cy, r - e, 0, 7);
    };
    const o = (dx, dy, R, f = b) => bola(x, cx + dx * r, cy + dy * r, R * r, a, f, d);
    switch (c[4]) {
      case 'rana':
        o(-0.52, -0.92, 0.34);
        o(0.52, -0.92, 0.34);
        break;
      case 'conejo':
        for (const s of [-1, 1]) {
          x.fillStyle = gr(x, 0, cy - r * 2, 0, cy - r * 0.5, a, b);
          x.beginPath();
          x.ellipse(cx + s * r * 0.42, cy - r * 1.2, r * 0.22, r * 0.52, s * 0.16, 0, 7);
          x.fill();
          x.fillStyle = '#ffc2d6';
          x.beginPath();
          x.ellipse(cx + s * r * 0.42, cy - r * 1.15, r * 0.1, r * 0.34, s * 0.16, 0, 7);
          x.fill();
        }
        break;
      case 'gato':
        for (const s of [-1, 1]) {
          x.fillStyle = b;
          x.beginPath();
          x.moveTo(cx + s * r * 0.95, cy - r * 0.45);
          x.lineTo(cx + s * r * 0.86, cy - r * 1.42);
          x.lineTo(cx + s * r * 0.18, cy - r * 0.85);
          x.fill();
        }
        break;
      case 'oso':
      case 'panda':
        o(-0.7, -0.8, 0.33, c[4] === 'panda' ? '#3a3f4c' : b);
        o(0.7, -0.8, 0.33, c[4] === 'panda' ? '#3a3f4c' : b);
        break;
      case 'pulpo':
        for (let i = 0; i < 4; i++) o(-0.72 + i * 0.48, 0.95, 0.24);
        break;
      case 'dragon':
        for (let i = 0; i < 3; i++) {
          x.fillStyle = '#ffd84d';
          x.beginPath();
          x.moveTo(cx + (-0.6 + i * 0.42) * r, cy - r * 0.85);
          x.lineTo(cx + (-0.39 + i * 0.42) * r, cy - r * 1.36);
          x.lineTo(cx + (-0.18 + i * 0.42) * r, cy - r * 0.85);
          x.fill();
        }
        break;
      case 'robot':
        x.fillStyle = d;
        x.fillRect(cx - 4, cy - r * 1.45, 8, r * 0.5);
        o(0, -1.45, 0.17, '#ff6f61');
        break;
      case 'sol':
        for (let i = 0; i < 12; i++) {
          const g = (i * Math.PI) / 6;
          o(Math.cos(g) * 1.12, Math.sin(g) * 1.12, 0.2);
        }
        break;
      case 'monstruo':
        for (const s of [-1, 1]) {
          x.fillStyle = '#fff3d0';
          x.beginPath();
          x.moveTo(cx + s * r * 0.8, cy - r * 0.8);
          x.lineTo(cx + s * r * 0.92, cy - r * 1.42);
          x.lineTo(cx + s * r * 0.42, cy - r * 0.92);
          x.fill();
        }
    }
    x.save();
    forma();
    x.fillStyle = gr(x, 0, cy - r, 0, cy + r, a, b, b, d);
    x.fill();
    x.clip();
    x.fillStyle = '#ffffff5c';
    x.beginPath();
    x.ellipse(cx - r * 0.1, cy - r * 0.78, r * 0.78, r * 0.2, -0.05, 0, 7);
    x.fill();
    if (c[4] === 'panda') {
      x.fillStyle = '#3a3f4c';
      for (const s of [-1, 1]) {
        x.beginPath();
        x.ellipse(cx + s * r * 0.38, cy - r * 0.08, r * 0.27, r * 0.33, s * 0.4, 0, 7);
        x.fill();
      }
    }
    x.restore();
    x.lineWidth = r * 0.07;
    x.strokeStyle = '#ffffffa0';
    forma(r * 0.06);
    x.stroke();
    for (const s of [-1, 1]) {
      x.fillStyle = '#fff';
      x.beginPath();
      x.ellipse(cx + s * r * 0.36, cy - r * 0.12, r * 0.21, r * 0.26, 0, 0, 7);
      x.fill();
      x.fillStyle = '#1b2433';
      x.beginPath();
      x.ellipse(cx + s * r * 0.33, cy - r * 0.08, r * 0.13, r * 0.18, 0, 0, 7);
      x.fill();
      x.fillStyle = '#fff';
      x.beginPath();
      x.arc(cx + s * r * 0.33 - r * 0.04, cy - r * 0.15, r * 0.05, 0, 7);
      x.fill();
      x.fillStyle = '#ff8fa066';
      x.beginPath();
      x.ellipse(cx + s * r * 0.64, cy + r * 0.24, r * 0.16, r * 0.1, 0, 0, 7);
      x.fill();
    }
    x.fillStyle = '#7c1f2d';
    x.beginPath();
    x.arc(cx, cy + r * 0.24, r * 0.22, 0, Math.PI);
    x.fill();
    x.fillStyle = '#ff8a94';
    x.beginPath();
    x.ellipse(cx, cy + r * 0.4, r * 0.12, r * 0.06, 0, 0, 7);
    x.fill();
  };
  AMIGOS.forEach((c, i) => {
    sp('q' + i, 200, 200, (x) => cara(x, c, 62, 'cubo', 100, 114));
    sp('o' + i, 200, 200, (x) => cara(x, c, 62, 'bola', 100, 112));
  });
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
    AMIGOS.forEach((a, i) => {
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
    });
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
      const i = abiertos() - 1;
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
        g.strokeText(s, cv.width / 2, y);
        g.fillStyle = c;
        g.fillText(s, cv.width / 2, y);
      };
      es(t.s, f, y, t.c || '#fff');
      if (t.b) es(t.b, f * 0.5, y + f * 0.72, '#fff');
      if (t.im) g.drawImage(S[t.im], cv.width / 2 - f * 0.9, y + f * 0.05, f * 1.8, f * 1.8);
    }
    g.globalAlpha = 1;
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
