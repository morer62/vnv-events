'use strict';
window.MochiScene = ({
  $,
  cv,
  g,
  MOCHI,
  LANG,
  calma,
  datos,
  session,
  friends,
  difficulty: { dif, sabor },
  nota,
  son,
  ESC,
  musica,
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
  IC,
  fuegos,
  settings,
  demo,
  audio,
}) => {
  const T = {
    es: {
      v: 'Volver',
      t: 'Carritos',
      j: '¡Jugar!',
      mic: 'Jugar con mi voz',
      mic1: 'Mochi te escucha',
      ya: '¡YA!',
      sig: 'Siguiente',
      otra: 'Otra vez',
      mapa: 'Mapa',
      seguir: 'Jugar nivel',
      w: ['Campo', 'Playa', 'Nieve', 'Dulces', 'Ciudad'],
      d: ['Fácil', 'Medio', 'Difícil', 'Muy difícil', 'Experto'],
      mundo: '¡Mundo completo!',
      gana: '¡Ganaste!',
      casi: '¡Casi!',
      sub: ['Llegaste primero', 'Llegaste segundo', 'Llegaste tercero', 'Te pasaron los tres. ¡Otra vez!'],
      pum: '¡PUM!',
      n: ['Mochi', 'Luna', 'Tigre', 'Coco'],
      o: ['1.º', '2.º', '3.º', '4.º'],
    },
    en: {
      v: 'Back',
      t: 'Little Cars',
      j: 'Play!',
      mic: 'Play with my voice',
      mic1: 'Mochi is listening',
      ya: 'GO!',
      sig: 'Next',
      otra: 'Again',
      mapa: 'Map',
      seguir: 'Play level',
      w: ['Farm', 'Beach', 'Snow', 'Candy', 'City'],
      d: ['Easy', 'Medium', 'Hard', 'Very hard', 'Expert'],
      mundo: 'World complete!',
      gana: 'You won!',
      casi: 'So close!',
      sub: [
        'You came in first',
        'You came in second',
        'You came in third',
        'All three passed you. Try again!',
      ],
      pum: 'CRASH!',
      n: ['Mochi', 'Luna', 'Tiger', 'Coco'],
      o: ['1st', '2nd', '3rd', '4th'],
    },
  }[LANG];
  // Smooth out speed, track length and opponent pace together.
  const difficulty = n => 1 + 32 * (1 - Math.exp(-(dif(n)-1)/32));
  const AJ = {
    niveles: 20,
    porMundo: 4,
    semilla: { 4: 1, 5: 2, 6: 1, 7: 3, 8: 2, 14: 2, 19: 3, 20: 2 },
    carril: 0.62,
    radio: 1000,
    seg: 200,
    ver: 170,
    camH: 1000,
    camD: 0.84,
    carroZ: 1000,
    vel: (n) => (6500 + difficulty(n) * 245) * (sabor(n).fast ? 1.18 : sabor(n).g ? 1.08 : 1), // velocidad base por nivel
    dura: (n) => (43 + difficulty(n) * 1.4) * (sabor(n).g ? 1.18 : 1), // segundos de carrera
    hueco: (n) => Math.max(0.8, 1.48 - difficulty(n) * 0.037), // segundos entre retos
    turboVel: 1.65,
    turboS: 2.6,
    turboVozS: 4.2,
    estrellasTurbo: (n) => 11 + Math.floor(difficulty(n) / 5),
    esperaVoz: 2.6,
    golpeVel: 0.3,
    golpeS: 0.75,
    escudoS: 2.2,
  };
  function auto(x, c1, c2, c3, conduce, placa = 'MOCHI') {
    // 320x300, visto desde atrás
    x.fillStyle = gr(x, 0, 215, 0, 292, '#3a4250', '#12161d');
    rr(x, 30, 196, 62, 92, 20);
    x.fill();
    rr(x, 228, 196, 62, 92, 20);
    x.fill();
    x.fillStyle = '#596273';
    for (let i = 0; i < 4; i++) {
      x.fillRect(38, 214 + i * 18, 46, 5);
      x.fillRect(236, 214 + i * 18, 46, 5);
    }
    conduce(x);
    x.fillStyle = gr(x, 0, 118, 0, 262, c1, c2, c3);
    x.beginPath();
    x.moveTo(40, 252);
    x.quadraticCurveTo(14, 250, 16, 205);
    x.quadraticCurveTo(18, 146, 70, 136);
    x.quadraticCurveTo(160, 118, 250, 136);
    x.quadraticCurveTo(302, 146, 304, 205);
    x.quadraticCurveTo(306, 250, 280, 252);
    x.closePath();
    x.fill();
    x.fillStyle = '#ffffff55';
    x.beginPath();
    x.ellipse(160, 143, 96, 9, 0, 0, 7);
    x.fill();
    x.fillStyle = '#fff7e0';
    x.fillRect(138, 126, 16, 92);
    x.fillRect(166, 126, 16, 92);
    x.fillStyle = gr(x, 0, 100, 0, 124, c1, c3);
    rr(x, 28, 96, 264, 24, 12);
    x.fill();
    x.fillStyle = c3;
    x.fillRect(66, 116, 14, 26);
    x.fillRect(240, 116, 14, 26);
    x.fillStyle = '#ffffff66';
    rr(x, 40, 100, 240, 6, 3);
    x.fill();
    for (const a of [60, 260]) {
      bola(x, a, 188, 23, '#fff', '#ffd2c2', '#f2553d');
      bola(x, a, 188, 12, '#fff6d6', '#ffd25a');
    }
    x.fillStyle = '#fff';
    rr(x, 112, 180, 96, 38, 8);
    x.fill();
    x.fillStyle = '#1B3A4B';
    x.font = '700 25px Fredoka';
    x.textAlign = 'center';
    x.fillText(placa, 160, 208);
    x.fillStyle = gr(x, 0, 226, 0, 256, '#fff', '#cfd6de', '#8a94a3');
    rr(x, 30, 228, 260, 24, 12);
    x.fill();
    for (const a of [124, 196]) {
      bola(x, a, 258, 14, '#e8edf2', '#7d8795');
      bola(x, a, 258, 8, '#333', '#111');
    }
  }
  function ranaAtras(x) {
    x.fillStyle = rad(x, 160, 96, 74, '#b9efad', '#7ccb7c', '#4a9a57');
    x.beginPath();
    x.ellipse(160, 98, 72, 58, 0, 0, 7);
    x.fill();
    for (const a of [116, 204]) bola(x, a, 48, 27, '#c6f5ba', '#7ccb7c', '#4a9a57');
    x.fillStyle = '#4a9a5744';
    x.beginPath();
    x.ellipse(160, 84, 30, 8, 0, 0, 7);
    x.fill();
    x.fillStyle = '#d62839';
    rr(x, 104, 122, 112, 18, 9);
    x.fill();
  }
  function osoAtras(c1, c2, oreja) {
    return (x) => {
      if (oreja === 'g') {
        x.fillStyle = c2;
        x.beginPath();
        x.moveTo(100, 80);
        x.lineTo(104, 22);
        x.lineTo(148, 54);
        x.moveTo(220, 80);
        x.lineTo(216, 22);
        x.lineTo(172, 54);
        x.fill();
      } else if (oreja === 'c') {
        for (const a of [130, 190]) {
          x.fillStyle = gr(x, a - 16, 0, a + 16, 0, c1, c2);
          x.beginPath();
          x.ellipse(a, 38, 17, 42, a < 160 ? -0.12 : 0.12, 0, 7);
          x.fill();
        }
      } else for (const a of [108, 212]) bola(x, a, 52, 25, c1, c2);
      bola(x, 160, 96, 64, c1, c1, c2);
    };
  }
  sp('yo', 320, 300, (x) => auto(x, '#ff7a6e', '#e5383b', '#a4161a', ranaAtras));
  sp('r0', 320, 300, (x) =>
    auto(x, '#8ec5ff', '#3b82f6', '#1d4ed8', osoAtras('#f1f1f4', '#b9bccb', 'c'), 'LUNA'),
  );
  sp('r1', 320, 300, (x) =>
    auto(x, '#cdb8ff', '#8b5cf6', '#5b34b8', osoAtras('#ffc27d', '#e08a35', 'g'), 'TIGRE'),
  );
  sp('r2', 320, 300, (x) =>
    auto(x, '#ffd88a', '#f59e0b', '#b86d03', osoAtras('#c79369', '#8a5a37', 'o'), 'COCO'),
  );
  sp('cono', 180, 200, (x) => {
    x.fillStyle = gr(x, 0, 166, 0, 194, '#ff9b54', '#b4460b');
    rr(x, 14, 164, 152, 28, 12);
    x.fill();
    x.fillStyle = gr(x, 40, 0, 140, 0, '#ffb27a', '#ff7b2e', '#c9500e');
    x.beginPath();
    x.moveTo(74, 18);
    x.quadraticCurveTo(90, 4, 106, 18);
    x.lineTo(144, 172);
    x.quadraticCurveTo(90, 186, 36, 172);
    x.fill();
    x.fillStyle = '#fff8ea';
    x.beginPath();
    x.moveTo(62, 68);
    x.quadraticCurveTo(90, 78, 118, 68);
    x.lineTo(126, 102);
    x.quadraticCurveTo(90, 114, 54, 102);
    x.fill();
  });
  sp('valla', 340, 190, (x) => {
    x.fillStyle = gr(x, 0, 60, 0, 186, '#8d99ae', '#4a5568');
    rr(x, 42, 50, 20, 136, 8);
    x.fill();
    rr(x, 278, 50, 20, 136, 8);
    x.fill();
    for (const y of [36, 96]) {
      x.save();
      rr(x, 8, y, 324, 46, 16);
      x.fillStyle = gr(x, 0, y, 0, y + 46, '#fff', '#e2e2e2');
      x.fill();
      x.clip();
      x.fillStyle = gr(x, 0, y, 0, y + 46, '#ff7a6e', '#d62839');
      for (let i = -1; i < 7; i++) {
        x.beginPath();
        x.moveTo(i * 62, y + 46);
        x.lineTo(i * 62 + 30, y + 46);
        x.lineTo(i * 62 + 60, y);
        x.lineTo(i * 62 + 30, y);
        x.fill();
      }
      x.restore();
    }
    for (const a of [52, 288]) bola(x, a, 24, 18, '#fff6d6', '#ffd25a', '#e09a00');
  });
  sp('heno', 240, 220, (x) => {
    bola(x, 120, 112, 104, '#ffe9a3', '#f0be4c', '#b97f1d');
    x.strokeStyle = '#b97f1d';
    x.lineWidth = 7;
    for (const r of [24, 48, 72]) {
      x.beginPath();
      x.arc(120, 112, r, r / 20, r / 20 + 5);
      x.stroke();
    }
  });
  sp('charco', 340, 110, (x) => {
    x.fillStyle = '#2f6fb0';
    x.beginPath();
    x.ellipse(170, 60, 162, 46, 0, 0, 7);
    x.fill();
    x.fillStyle = gr(x, 0, 16, 0, 100, '#bfe6ff', '#6bb8f0');
    x.beginPath();
    x.ellipse(170, 56, 146, 38, 0, 0, 7);
    x.fill();
    x.fillStyle = '#ffffffb0';
    x.beginPath();
    x.ellipse(112, 42, 40, 8, -0.1, 0, 7);
    x.fill();
  });
  sp('rampa', 340, 170, (x) => {
    x.fillStyle = '#1b3a4b55';
    x.beginPath();
    x.ellipse(170, 156, 166, 12, 0, 0, 7);
    x.fill();
    x.fillStyle = gr(x, 0, 30, 0, 160, '#7ee0ff', '#2f9be0', '#1768a8');
    x.beginPath();
    x.moveTo(6, 160);
    x.lineTo(44, 30);
    x.lineTo(296, 30);
    x.lineTo(334, 160);
    x.fill();
    x.fillStyle = '#ffffff';
    for (const y of [62, 102]) {
      x.beginPath();
      x.moveTo(170, y - 24);
      x.lineTo(226, y + 20);
      x.lineTo(226, y + 38);
      x.lineTo(170, y - 4);
      x.lineTo(114, y + 38);
      x.lineTo(114, y + 20);
      x.fill();
    }
    x.fillStyle = '#ffd84d';
    rr(x, 40, 20, 260, 16, 8);
    x.fill();
  });
  sp('mochiCartel', 400, 360, (x) => {
    x.fillStyle = '#8a5a37';
    x.fillRect(90, 190, 20, 168);
    x.fillRect(290, 190, 20, 168);
    x.fillStyle = '#176550';
    rr(x, 10, 10, 380, 220, 28);
    x.fill();
    x.fillStyle = '#F6D88A';
    rr(x, 24, 24, 352, 192, 20);
    x.fill();
  });
  sp('arco', 1200, 700, (x) => {
    for (const a of [20, 1096]) {
      x.fillStyle = gr(x, a, 0, a + 84, 0, '#ff8a7d', '#d62839');
      rr(x, a, 120, 84, 580, 20);
      x.fill();
      x.fillStyle = '#fff';
      for (let i = 0; i < 5; i++) x.fillRect(a, 190 + i * 110, 84, 40);
    }
    x.save();
    rr(x, 0, 40, 1200, 170, 34);
    x.fillStyle = '#fff';
    x.fill();
    x.clip();
    x.fillStyle = '#1B3A4B';
    for (let i = 0; i < 24; i++)
      for (let k = 0; k < 2; k++) if ((i + k) % 2) x.fillRect(i * 50, 40 + k * 42, 50, 42);
    x.restore();
    x.fillStyle = '#F6D88A';
    x.fillRect(0, 124, 1200, 86);
    x.fillStyle = '#1B3A4B';
    x.font = '700 76px Fredoka';
    x.textAlign = 'center';
    x.fillText(LANG === 'en' ? 'FINISH' : 'META', 600, 193);
  });
  const imM = new Image();
  imM.onload = () => {
    const x = S.mochiCartel.getContext('2d');
    x.drawImage(imM, 125, 34, 150, 174);
  };
  imM.src = MOCHI;
  function pista(n) {
    const challenge = sabor(n);
    const R = azar(n * 977 + 13 + (AJ.semilla[n] || 0) * 101),
      v = AJ.vel(n),
      largo = Math.round((v * AJ.dura(n)) / AJ.seg) * AJ.seg,
      N = largo / AJ.seg + 260,
      s = [];
    const mu = Math.floor((n - 1) / AJ.porMundo) % 5,
      m1 = ORDEN[mu],
      m2 = n % AJ.porMundo === 0 ? ORDEN[(mu + 1) % 5] : m1; // el último nivel de cada mundo termina entrando al siguiente
    let curva = 0,
      meta = 0,
      queda = 30,
      y = 0,
      fase = R() * 6;
    for (let i = 0; i < N; i++) {
      if (--queda < 0) {
        queda = (50 + R() * 80) | 0;
        meta = !challenge.curves && R() < 0.25 ? 0 : (R() * 2 - 1) * (2.2 + difficulty(n) * 0.18);
        if (challenge.curves) meta *= 1.65;
      }
      curva += (meta - curva) * 0.04;
      const amp = Math.min(1, i / 80) * (380 + difficulty(n) * 30);
      y = Math.sin(i * 0.045 + fase) * amp + Math.sin(i * 0.019) * amp * 1.1;
      s.push({ c: curva, y, m: i < N * 0.5 ? m1 : m2, ob: [], pa: [] });
    }
    const ob = [];
    let total = 0;
    const pon = (t, z, l, o = {}) => {
      const q = { t, z, l, x: l * AJ.carril, y: 0, ...o };
      ob.push(q);
      if (t === 'estrella') total++;
      return q;
    };
    const C = [-1, 0, 1],
      otro = (l) => {
        let k;
        do k = C[(R() * 3) | 0];
        while (k === l);
        return k;
      };
    let z = v * 2.6,
      ult = 0,
      k = 0;
    const fin = largo - v * 2.2;
    while (z < fin) {
      const h = AJ.hueco(n) * v * (challenge.traffic ? 0.78 : 1),
        d = v * 0.085;
      let op = ['linea', 'cono', 'cono', 'rampa', 'linea'];
      if (n > 1) op.push('dos', 'dos', 'zig');
      if (n > 4) op.push('charco', 'charco', 'dos');
      if (n > 8) op.push('heno', 'heno', 'dos');
      if (n > 12) op.push('muro', 'muro', 'heno');
      if (n > 16) op.push('muro', 'dos', 'heno', 'zig');
      let q = k === 0 ? 'linea' : k === 1 ? 'cono' : k === 3 ? 'rampa' : op[(R() * op.length) | 0];
      if (challenge.rain && k % 2 === 0) q = 'linea';
      if (challenge.traffic && k % 2 === 1) q = 'dos';
      k++;
      const l = R() < 0.7 ? otro(ult) : ult;
      if (q === 'linea') {
        for (let i = 0; i < 6; i++) pon('estrella', z + i * d, l);
        if (challenge.rain) {
          for (let i = 0; i < 6; i++) pon('estrella', z + i * d, otro(l));
        }
        z += 5 * d;
        ult = l;
      } else if (q === 'zig') {
        const l2 = l === 0 ? C[R() < 0.5 ? 0 : 2] : 0;
        for (let i = 0; i < 4; i++) pon('estrella', z + i * d, l);
        for (let i = 0; i < 4; i++) pon('estrella', z + (6 + i) * d, l2);
        z += 9 * d;
        ult = l2;
      } else if (q === 'cono') {
        const m = ult;
        pon('cono', z, m);
        const e = otro(m);
        for (let i = 0; i < 4; i++) pon('estrella', z + (i - 1) * d, e);
        z += 2 * d;
        ult = e;
      } else if (q === 'dos') {
        for (const e of C) if (e !== l) pon(R() < 0.6 ? 'valla' : 'cono', z, e);
        for (let i = 0; i < 4; i++) pon('estrella', z + (i - 1) * d, l);
        z += 2 * d;
        ult = l;
      } else if (q === 'charco') {
        pon('charco', z, ult);
        const e = otro(ult);
        for (let i = 0; i < 3; i++) pon('estrella', z + i * d, e);
        z += 2 * d;
        ult = e;
      } else if (q === 'heno') {
        pon('heno', z, 0, { va: R() < 0.5 ? 1 : -1 });
        z += d;
      } else if (q === 'muro') {
        for (const e of C) pon('valla', z, e, { bajo: 1 });
        for (let i = 0; i < 3; i++) pon('estrella', z + (i - 1) * d * 1.2, l, { y: 560 });
        z += 2 * d;
        ult = l;
      } else if (q === 'rampa') {
        pon('rampa', z, l);
        const g0 = 5200,
          vy = 2850;
        for (let i = 1; i < 8; i++) {
          const t = i * 0.125;
          pon('estrella', z + t * v, l, { y: Math.max(0, vy * t - (g0 * t * t) / 2) + 90 });
        }
        for (const e of C) if (e !== l && R() < 0.5) pon('cono', z + v * 0.4, e);
        z += v * 1.1;
        ult = l;
      }
      z += h;
    }
    for (const q of ob) {
      const i = (q.z / AJ.seg) | 0;
      s[i].ob.push(q);
    }
    for (let i = 6; i < N; i += 4) {
      const w = M[s[i].m],
        ci = w.luz;
      for (const L of [-1, 1])
        if (R() < (ci ? 0.85 : 0.6)) {
          const p = w.p[(R() * w.p.length) | 0];
          s[i].pa.push({ p, x: L * (ci ? 1.75 + R() * 0.5 : 1.6 + R() * 2.2), k: 0.85 + R() * 0.4 });
        }
    }
    s[(largo / AJ.seg) | 0].arco = 1;
    return { n, v, largo, s, ob, total, challenge };
  }
  /* ============ JUEGO ============ */
  let P = pista(Math.min(datos.n, AJ.niveles)),
    nivel = Math.min(datos.n, AJ.niveles);
  const J = {
    modo: 'menu',
    t: 0,
    pos: 0,
    vel: 0,
    x: 0,
    carril: 0,
    y: 0,
    vy: 0,
    giro: 0,
    golpe: 0,
    escudo: 0,
    turbo: 0,
    super: 0,
    mon: 0,
    carga: 0,
    pide: 0,
    des: 0,
    sac: 0,
    lugar: 4,
    cuenta: 0,
    fin: 0,
    fov: 0,
    inc: 0,
    golpes: 0,
  };
  let riv = [],
    par = [],
    txt = [],
    cielo = null;
  function arranca(n) {
    session.reset();
    session.start(n);
    nivel = n;
    P = pista(n);
    if (friends) {
      sp('yo',320,300,x=>auto(x,'#ff7a6e','#e5383b','#a4161a',ctx=>ctx.drawImage(friends.sprite(),77,0,166,166)));
      FOTO[0]=S.yo.toDataURL();
    }
    Object.assign(J, {
      modo: 'cuenta',
      t: 0,
      pos: 0,
      vel: 0,
      x: 0,
      carril: 0,
      y: 0,
      vy: 0,
      giro: 0,
      golpe: 0,
      escudo: 0,
      turbo: 0,
      super: 0,
      mon: 0,
      carga: 0,
      pide: 0,
      des: 0,
      sac: 0,
      lugar: 4,
      cuenta: session.laps && n>1 ? 0.8 : 2.4,
      fin: 0,
      fov: 0,
      inc: 0,
      golpes: 0,
      cn: 4,
      hielo: 0,
      baile: false,
    });
    riv = [0, 1, 2].map((i) => ({
      i,
      z: AJ.carroZ + [700, 1500, 2300][i],
      l: [-1, 1, 0][i],
      x: [-1, 1, 0][i] * AJ.carril,
      y: 0,
      vy: 0,
      f:
        [1.02, 1.07, 1.12][i] +
        difficulty(n) * 0.003 -
        0.035 * Math.min(3, Math.max(0, (datos.f?.[n] || 0) - 1) + (settings.mode === 'easy' ? 2 : 0)),
      pasado: false,
    }));
    par = [];
    txt = [];
    cielo = null;
    document.body.classList.remove('menu');
    $('menu').classList.remove('on');
    $('fin').classList.remove('on');
    $('pide').classList.remove('on');
    session.oye = false;
    pintaHud();
    cv.focus({ preventScroll: true });
  }
  const salta = (f = 1950) => {
    if (J.y <= 1 && J.golpe <= 0) {
      J.vy = f;
      J.y = 2;
      son.salto();
      polvo(6);
    }
  };
  function mueve(d) {
    if (J.modo !== 'corre' && J.modo !== 'cuenta') return;
    const c = Math.max(-1, Math.min(1, J.carril + d));
    if (c !== J.carril) {
      J.carril = c;
      nota(420 + d * 60, 0.07, 0.06);
    }
  }
  function chispa(n, c, o = {}) {
    for (let i = 0; i < n; i++)
      par.push({
        x: J.x * AJ.radio + (Math.random() - 0.5) * 300,
        y: J.y + 120 + Math.random() * 160,
        z: 0,
        vx: (Math.random() - 0.5) * 1500,
        vy: 300 + Math.random() * 1200,
        vz: -200 - Math.random() * 300,
        t: 0.55 + Math.random() * 0.3,
        c: Array.isArray(c) ? c[i % c.length] : c,
        r: 22 + Math.random() * 18,
        ...o,
      });
  }
  const dice = (o) => {
    txt = [o];
  };
  const polvo = (n) => chispa(n, '#ffffffb0', { y: 20, vy: 200, r: 34, t: 0.35 });
  function golpea(o) {
    J.ult = o;
    if (J.escudo > 0 || J.turbo > 0) {
      if (J.turbo > 0) {
        o.vuela = 0.001;
        son.bum();
        chispa(6, '#ff9b54');
        J.sac = 0.15;
      }
      return;
    }
    J.golpe = AJ.golpeS;
    J.escudo = AJ.escudoS;
    J.golpes++;
    J.vel *= AJ.golpeVel;
    J.sac = 0.45;
    son.golpe();
    o.vuela = 0.001;
    const p = Math.min(3, J.mon);
    J.mon -= p;
    chispa(10, '#fff');
    J.hielo = 0.32;
    dice({ s: T.pum, b: p ? '−' + p : '', t: 1, g: 1, c: '#ffd84d' });
    for (let i = 0; i < p; i++)
      par.push({ x: J.x * 1000, y: 260, z: 0, vx: (i - 1) * 900, vy: 1700, vz: 300, t: 0.9, est: 1, r: 90 });
  }
  function enciende(voz) {
    J.pide = 0;
    session.oye = false;
    $('pide').classList.remove('on');
    J.turbo = voz ? AJ.turboVozS : AJ.turboS;
    J.super = voz;
    J.carga = 0;
    son.turbo();
    J.sac = 0.25;
    dice({ s: T.ya, t: 1, g: voz ? 1.3 : 1 });
  }
  function actualiza(dt) {
    if (J.hielo > 0) {
      J.hielo -= dt;
      J.sac -= dt;
      return;
    }
    J.t += dt;
    musica();
    const v = P.v;
    if (J.modo === 'cuenta') {
      const a = Math.ceil(J.cuenta / 0.8);
      J.cuenta -= dt;
      if (a !== J.cn) {
        J.cn = a;
        son.cuenta(440);
      }
      if (J.cuenta <= 0) {
        J.modo = 'corre';
        son.cuenta(880);
        dice({ s: T.ya, t: 0.8, g: 1.2 });
      }
      J.vel = 0;
    }
    const corre = J.modo === 'corre',
      lle = J.modo === 'llega';
    if (corre || lle) {
      J.golpe -= dt;
      J.escudo -= dt;
      J.turbo -= dt;
      J.des -= dt;
      J.sac -= dt;
      const obj = lle ? v * 0.7 : J.golpe > 0 ? v * AJ.golpeVel : J.turbo > 0 ? v * AJ.turboVel : v;
      J.vel += (obj - J.vel) * Math.min(1, dt * (J.golpe > 0 ? 8 : J.turbo > 0 ? 5 : 2.6));
      const z0 = J.pos + AJ.carroZ;
      J.pos += J.vel * dt;
      const z1 = J.pos + AJ.carroZ;
      const ax = J.x;
      J.x += (J.carril * AJ.carril - J.x) * Math.min(1, dt * 13);
      J.inc += (((J.x - ax) / dt) * 0.075 - J.inc) * Math.min(1, dt * 14);
      if (J.y > 0 || J.vy > 0) {
        J.vy -= 5200 * dt;
        J.y += J.vy * dt;
        if (J.y <= 0) {
          J.y = 0;
          J.vy = 0;
          son.cae();
          polvo(8);
          J.apl = 0.18;
        }
      }
      if (lle && J.baile && J.y <= 0) {
        J.vy = 1750;
        J.y = 1;
      }
      J.apl = Math.max(0, (J.apl || 0) - dt);
      J.giro = J.golpe > 0 ? (1 - J.golpe / AJ.golpeS) * Math.PI * 2 : 0;
      if (J.turbo > 0 && Math.random() < dt * 60)
        par.push({
          x: J.x * 1000 + (Math.random() < 0.5 ? -1 : 1) * 95,
          y: J.y + 60,
          z: -60,
          vx: (Math.random() - 0.5) * 200,
          vy: 100,
          vz: -900,
          t: 0.28,
          c: J.super
            ? ['#7ee0ff', '#fff', '#8b5cf6'][(Math.random() * 3) | 0]
            : ['#ffd84d', '#ff7b2e', '#fff'][(Math.random() * 3) | 0],
          r: 44,
        });
      for (let i = Math.max(0, ((z0 / AJ.seg) | 0) - 1); i <= ((z1 / AJ.seg) | 0) + 2; i++)
        for (const o of P.s[i]?.ob || []) {
          if (o.ok || o.vuela) continue;
          const iman = J.turbo > 0 && o.t === 'estrella' && o.z < z1 + 300;
          if (!(o.z <= z1 && o.z > z0 - 1) && !iman) continue;
          const dx = Math.abs(o.x - J.x);
          if (o.t === 'estrella') {
            if (iman || (dx < 0.36 && Math.abs(o.y - J.y) < 430)) {
              o.ok = 1;
              J.mon++;
              if (J.turbo <= 0 && !J.pide) J.carga++;
              son.estrella();
              chispa(5, ['#ffd84d', '#fff3a8'], { r: 20 });
              J.late = 0.15;
            }
          } else if (dx < (o.t === 'heno' ? 0.4 : 0.42)) {
            if (o.t === 'rampa') {
              if (J.y < 120) {
                J.y = 130;
                J.vy = 2850;
                son.salto();
                polvo(8);
              }
            } else if (o.t === 'charco') {
              if (J.y < 60 && J.escudo <= 0) {
                J.des = 0.8;
                son.charco();
                chispa(14, ['#bfe6ff', '#6bb8f0'], { y: 30 });
                o.ok = 1;
              }
            } else if (J.y < (o.t === 'heno' ? 250 : 230)) golpea(o);
          }
        }
      J.late = Math.max(0, (J.late || 0) - dt);
      if (corre && J.carga >= AJ.estrellasTurbo(P.n) && !J.pide && J.turbo <= 0) {
        J.pide = session.mic ? AJ.esperaVoz : 1.3;
        session.oye = !!session.mic;
        $('pide').classList.add('on');
        nota(784, 0.2, 0.15);
        nota(1047, 0.25, 0.15, 'sine', 0.12);
      }
      if (J.pide > 0) {
        J.pide -= dt;
        if (escucha(dt)) enciende(true);
        else if (J.pide <= 0) enciende(false);
      } else escucha(dt);
      let lug = 1;
      for (const r of riv) {
        const de = r.z > z1;
        let f = r.f;
        if (de && r.z - z1 > 7000) f = 0.93;
        else if (!de && z1 - r.z > 9000) f += 0.1;
        r.z += v * f * dt * (J.t < 4 ? 0.98 : 1);
        for (let i = (r.z / AJ.seg) | 0; i < ((r.z / AJ.seg) | 0) + 6; i++)
          for (const o of P.s[i]?.ob || [])
            if (o.t !== 'estrella' && !o.vuela && Math.abs(o.x - r.x) < 0.4 && r.y <= 0) {
              r.vy = 1900;
              r.y = 1;
            }
        if (r.y > 0) {
          r.vy -= 5200 * dt;
          r.y += r.vy * dt;
          if (r.y < 0) r.y = 0;
        }
        if (Math.abs(r.z - z1) < 260 && Math.abs(r.x - J.x) < 0.4 && J.y < 250 && !(r.bT > 0)) {
          r.l = r.l === 0 ? (J.x > 0 ? -1 : 1) : 0;
          r.bT = 1;
          J.vel *= 0.93;
          son.bum();
          chispa(6, '#fff');
          r.vy = 1200;
          r.y = 1;
        }
        r.bT = (r.bT || 0) - dt;
        r.x += (r.l * AJ.carril - r.x) * Math.min(1, dt * 7);
        if (!r.pasado && r.z < z1 && J.t > 1) {
          r.pasado = true;
          if (corre && J.t > 1.5) {
            son.pasa();
            dice({ s: '¡'.repeat(LANG === 'es') + (LANG === 'es' ? 'Bien!' : 'Nice!'), t: 0.6, g: 0.6 });
          }
        }
        if (r.z > z1 + 100) r.pasado = false;
        if (r.z > z1) lug++;
      }
      if (corre) J.lugar = lug;
      for (const o of P.ob) {
        if (o.va && !o.vuela) {
          const f = (o.z - z1) / v;
          if (f < 4) o.x = Math.sin(f * 2.3) * o.va * 0.75;
        }
        if (o.vuela) o.vuela += dt;
      }
      if (corre && z1 >= P.largo) {
        J.modo = 'llega';
        J.fin = J.lugar < 4 ? 2.3 : 1.9;
        J.baile = J.lugar < 4;
        J.orden = [{ i: 0, z: z1 }, ...riv.map((r) => ({ i: r.i + 1, z: r.z }))]
          .sort((a, b) => b.z - a.z)
          .map((o) => o.i);
        dice({
          s: J.lugar < 4 ? T.gana : T.casi,
          t: J.lugar < 4 ? 2.1 : 1.7,
          g: 1.15,
          c: J.lugar < 4 ? '#ffd84d' : '#bfe0ff',
        });
        J.pide = 0;
        session.oye = false;
        $('pide').classList.remove('on');
        if (J.lugar < 4) {
          son.meta();
          son.publico();
          fuegos(7);
        } else son.pierde();
        if (J.lugar < 4)
          for (let i = 0; i < 70; i++)
            par.push({
              ui: 1,
              x: Math.random(),
              y: -Math.random() * 0.6,
              vx: (Math.random() - 0.5) * 0.2,
              vy: 0.45 + Math.random() * 0.4,
              t: 3,
              c: ['#F6D88A', '#A9D0EA', '#F6B8A6', '#C9BDEB', '#5fb86a'][i % 5],
              r: 6 + Math.random() * 7,
              a: Math.random() * 6,
            });
      }
      if (lle && (J.fin -= dt) <= 0 && !$('fin').classList.contains('on')) final();
    }
    if (session.motorG)
      (session.motorG.gain.setTargetAtTime(corre && !session.mudo ? 0.055 : 0, session.A.currentTime, 0.08),
        session.motor.frequency.setTargetAtTime(60 + (J.vel / v) * 70, session.A.currentTime, 0.06));
    J.fov += ((J.turbo > 0 ? 1 : 0) - J.fov) * Math.min(1, dt * 5);
    for (const p of par) {
      p.t -= dt;
      p.x += p.vx * dt;
      if (p.ui) p.y += p.vy * dt;
      else {
        p.vy -= (p.est ? 4200 : 3600) * dt;
        p.y = Math.max(10, p.y + p.vy * dt);
        p.z += p.vz * dt;
      }
    }
    par = par.filter((p) => p.t > 0);
    for (const t of txt) t.t -= dt;
    txt = txt.filter((t) => t.t > 0);
  }
  /* ============ PINTAR ============ */
  let W, H, D;
  function talla() {
    D = Math.min(devicePixelRatio || 1, 1.5);
    W = cv.width = (innerWidth * D) | 0;
    H = cv.height = (innerHeight * D) | 0;
  }
  addEventListener('resize', talla);
  talla();
  const hx = (c) => [1, 3, 5].map((i) => parseInt(c.substr(i, 2), 16)),
    mez = (a, b, k) => a.map((v, i) => v + (b[i] - v) * k),
    cs = (a) => `rgb(${a.map(Math.round)})`;
  function pinta(dt) {
    const z1 = J.pos + AJ.carroZ,
      b = (J.pos / AJ.seg) | 0,
      frac = (J.pos % AJ.seg) / AJ.seg,
      U = Math.min(W * 0.52, H * 0.62) * (1 - J.fov * 0.08),
      hy = H * 0.42;
    const sg = P.s,
      ps = sg[(z1 / AJ.seg) | 0],
      pn = sg[((z1 / AJ.seg) | 0) + 1],
      pf = (z1 % AJ.seg) / AJ.seg,
      py = ps.y + (pn.y - ps.y) * pf,
      camY = py + AJ.camH + J.y * 0.28,
      camX = J.x * AJ.radio * 0.55;
    let sx = 0,
      sy = 0;
    if (J.sac > 0 && !calma) {
      sx = Math.round((Math.random() - 0.5) * J.sac * 50 * D);
      sy = Math.round((Math.random() - 0.5) * J.sac * 40 * D);
    }
    g.setTransform(1, 0, 0, 1, sx, sy);
    const m = M[ps.m],
      q = m.c.map(hx).concat(m.mon.map(hx));
    cielo = cielo ? cielo.map((c, i) => mez(c, q[i], Math.min(1, dt * 1.5))) : q;
    g.fillStyle = gr(g, 0, 0, 0, hy + H * 0.06, cs(cielo[0]), cs(cielo[1]), cs(cielo[2]));
    g.fillRect(-40, -40, W + 80, H + 80);
    const giroC = (J.cx = (J.cx || 0) - ps.c * J.vel * dt * 0.000022);
    if (m.luz) {
      g.fillStyle = '#fff';
      for (let i = 0; i < 60; i++) {
        g.globalAlpha = 0.4 + 0.5 * Math.abs(Math.sin(i + J.t));
        g.fillRect(
          (((((i * 137.5) / 360 + giroC * 0.2) % 1) + 1) % 1) * W,
          (((i * 53) % 100) / 100) * hy * 0.8,
          2.5 * D,
          2.5 * D,
        );
      }
      g.globalAlpha = 1;
      bola(g, W * 0.8, H * 0.14, H * 0.05, '#fffbe6', '#ffe9a3');
    } else {
      bola(g, W * 0.82, H * 0.15, H * 0.055, '#fffbe0', '#ffe27a');
      g.fillStyle = '#ffffffe0';
      for (let i = 0; i < 6; i++) {
        const a = ((((i * 0.21 + giroC * 0.4 + J.t * 0.004) % 1.3) + 1.3) % 1.3) * W - W * 0.12,
          c = H * (0.08 + ((i * 37) % 20) / 100),
          r = H * 0.035 * (1 + (i % 3) * 0.3);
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
      g.moveTo(-50, H);
      for (let x = -50; x <= W + 60; x += W / 40) {
        const u = (x / W) * 6 + giroC * (4 + k * 4) + k * 2;
        g.lineTo(
          x,
          hy + H * 0.03 - H * (0.05 - 0.018 * k) * (1 + Math.sin(u) * 0.6 + Math.sin(u * 2.3) * 0.4),
        );
      }
      g.lineTo(W + 60, H);
      g.fill();
    }
    /* proyección */
    const pr = [];
    let ox = 0,
      dx = -sg[b].c * frac;
    for (let n = 0; n < AJ.ver; n++) {
      const s = sg[b + n];
      if (!s) break;
      const z = (b + n) * AJ.seg - J.pos;
      const e = AJ.camD / Math.max(z, 60);
      pr.push({ s, n, e, X: W / 2 + e * (ox - camX) * U, Y: hy + e * (camY - s.y) * H * 0.5, ox, i: b + n });
      ox += dx;
      dx += s.c;
    }
    const dib = (im, wx, wy, wz, anc, al = 1, rot = 0, ex = 1, ey = 1) => {
      const rz = wz - J.pos;
      if (rz < 330) return;
      const i = ((wz / AJ.seg) | 0) - b,
        a = pr[i],
        c = pr[i + 1];
      if (!a || !c) return;
      const f = (wz % AJ.seg) / AJ.seg,
        e = AJ.camD / rz,
        o = a.ox + (c.ox - a.ox) * f,
        yy = a.s.y + (c.s.y - a.s.y) * f,
        X = W / 2 + e * (o + wx - camX) * U,
        Y = hy + e * (camY - yy) * H * 0.5 - wy * e * U,
        w = anc * e * U,
        h = (w * im.height) / im.width;
      if (X + w < -100 || X - w > W + 100) return;
      g.globalAlpha = al * Math.min(1, (AJ.ver - i) / 14);
      if (rot || ex !== 1 || ey !== 1) {
        g.save();
        g.translate(X, Y - (rot ? h / 2 : 0));
        g.rotate(rot);
        g.scale(ex, ey);
        g.drawImage(im, -w / 2, rot ? -h / 2 : -h, w, h);
        g.restore();
      } else g.drawImage(im, X - w / 2, Y - h, w, h);
      g.globalAlpha = 1;
      return { X, Y, w, h, e };
    };
    const sombra = (wx, wz, anc, al) => {
      const rz = wz - J.pos,
        i = ((wz / AJ.seg) | 0) - b,
        a = pr[i],
        c = pr[i + 1];
      if (!a || !c || rz < 330) return;
      const f = (wz % AJ.seg) / AJ.seg,
        e = AJ.camD / rz,
        X = W / 2 + e * (a.ox + (c.ox - a.ox) * f + wx - camX) * U,
        Y = hy + e * (camY - a.s.y - (c.s.y - a.s.y) * f) * H * 0.5;
      g.fillStyle = `rgba(20,30,50,${al})`;
      g.beginPath();
      g.ellipse(X, Y - 2, (anc * e * U) / 2, anc * e * U * 0.09, 0, 0, 7);
      g.fill();
    };
    let yoHecho = false;
    for (let n = pr.length - 2; n >= 0; n--) {
      const a = pr[n],
        c = pr[n + 1],
        w = M[a.s.m],
        alt = ((a.i / 3) | 0) % 2,
        ra = a.e * AJ.radio * U,
        rc = c.e * AJ.radio * U;
      if (a.Y > c.Y) {
        const y0 = Math.floor(c.Y),
          y1 = Math.ceil(a.Y);
        g.fillStyle = alt ? w.a : w.b;
        g.fillRect(-40, y0, W + 80, y1 - y0);
        const tr = (k1, k2, f) => {
          g.fillStyle = f;
          g.beginPath();
          g.moveTo(a.X + ra * k1, y1);
          g.lineTo(c.X + rc * k1, y0);
          g.lineTo(c.X + rc * k2, y0);
          g.lineTo(a.X + ra * k2, y1);
          g.fill();
        };
        tr(-1.12, 1.12, w.o[alt]);
        tr(-1.01, 1.01, w.r[alt]);
        if (alt && n < 110) {
          tr(-0.325, -0.295, '#ffffffc0');
          tr(0.295, 0.325, '#ffffffc0');
        }
      }
      const z = a.i * AJ.seg;
      for (const p of a.s.pa)
        dib(
          S[p.p],
          p.x * AJ.radio,
          0,
          z + 1,
          ({
            arbol: 620,
            vaca: 380,
            palma: 640,
            sombrilla: 480,
            pino: 560,
            nievito: 360,
            paleta: 420,
            helado: 440,
            farol: 240,
            mochiCartel: 700,
          }[p.p] || 860) * p.k,
        );
      if (a.s.arco) dib(S.arco, 0, 0, z + 1, 2700);
      for (const o of a.s.ob)
        if (!o.ok) {
          if (o.vuela) {
            if (o.vuela < 0.8)
              dib(
                S[o.t],
                o.x * 1000 + (o.x >= J.x ? 1 : -1) * o.vuela * 2600,
                o.vuela * 1900 - o.vuela * o.vuela * 1500,
                o.z + o.vuela * 3000,
                320,
                1,
                o.vuela * 9,
              );
            continue;
          }
          if (o.t === 'estrella') {
            sombra(o.x * 1000, o.z, 150, 0.22);
            dib(
              S.estrella,
              o.x * 1000,
              70 + o.y + Math.sin(J.t * 5 + o.z * 0.002) * 22,
              o.z,
              190,
              1,
              0,
              Math.cos(J.t * 3.5 + o.z * 0.0009) * 0.35 + 0.75,
            );
          } else {
            if (o.t !== 'charco' && o.t !== 'rampa') sombra(o.x * 1000, o.z, 340, 0.28);
            dib(
              S[o.t],
              o.x * 1000,
              0,
              o.z,
              { cono: 270, valla: o.bajo ? 580 : 480, heno: 360, charco: 500, rampa: 560 }[o.t],
              1,
              o.t === 'heno' ? J.t * 5 * o.va + 0.001 : 0,
            );
          }
        }
      for (const r of riv)
        if (((r.z / AJ.seg) | 0) === a.i) {
          sombra(r.x * 1000, r.z, 440, 0.3);
          dib(S['r' + r.i], r.x * 1000, r.y + Math.abs(Math.sin(J.t * 18 + r.i)) * 5, r.z, 420);
        }
      if (!yoHecho && a.i <= ((z1 / AJ.seg) | 0)) {
        yoHecho = true;
        yo();
      }
    }
    function yo() {
      sombra(J.x * 1000, z1, 440 * (1 - Math.min(0.5, J.y / 2200)), 0.34);
      const par2 = J.escudo > 0 && J.golpe <= 0 && ((J.t * 12) | 0) % 2;
      const ap = J.apl ? J.apl / 0.18 : 0,
        cu = J.modo === 'cuenta';
      const res = J.des > 0 ? Math.sin(J.des * 16) * 0.28 * J.des : 0,
        rot = J.inc * 0.55 + res + (J.y > 0 ? -J.vy * 0.00004 * (J.x >= 0 ? 1 : 1) : 0) + 0.0001;
      dib(
        S.yo,
        J.x * 1000,
        J.y + (J.y ? 0 : Math.abs(Math.sin(J.t * (cu ? 30 : 20))) * 6),
        z1,
        440,
        par2 ? 0.45 : 1,
        rot,
        J.modo === 'llega' && J.baile
          ? Math.max(0.15, Math.abs(Math.cos(J.t * 7)))
          : J.golpe > 0
            ? Math.max(0.12, Math.abs(Math.cos(J.giro * 2)))
            : 1 + ap * 0.14,
        1 - ap * 0.18 + (J.y > 0 ? 0.05 : 0),
      );
      for (const p of par)
        if (!p.ui) {
          const e = AJ.camD / Math.max(420, AJ.carroZ + p.z),
            X = W / 2 + e * (p.x - camX) * U + (pr[5]?.ox || 0) * e * U,
            Y = hy + e * (camY - py) * H * 0.5 - p.y * e * U,
            r = p.r * e * U * Math.min(1, p.t * 4);
          if (p.est) g.drawImage(S.estrella, X - r, Y - r, r * 2, r * 2);
          else {
            g.fillStyle = p.c;
            g.beginPath();
            g.arc(X, Y, Math.max(1, r), 0, 7);
            g.fill();
          }
        }
    }
    g.setTransform(1, 0, 0, 1, 0, 0);
    if (J.fov > 0.05 && !calma) {
      g.strokeStyle = '#ffffff';
      g.lineCap = 'round';
      for (let i = 0; i < 26; i++) {
        const a = i * 2.399 + J.t * 0.3,
          k = (J.t * 2.6 + i * 0.37) % 1,
          r0 = Math.max(W, H) * (0.32 + k * 0.4),
          r1 = r0 + Math.max(W, H) * 0.09;
        g.globalAlpha = J.fov * 0.4 * k;
        g.lineWidth = (2 + k * 5) * D;
        g.beginPath();
        g.moveTo(W / 2 + Math.cos(a) * r0, hy + Math.sin(a) * r0);
        g.lineTo(W / 2 + Math.cos(a) * r1, hy + Math.sin(a) * r1);
        g.stroke();
      }
      g.globalAlpha = 1;
    }
    for (const p of par)
      if (p.ui) {
        g.save();
        g.translate(p.x * W, p.y * H);
        g.rotate(p.a + J.t * 4);
        g.fillStyle = p.c;
        g.fillRect(-p.r * D, -p.r * D * 0.5, p.r * 2 * D, p.r * D);
        g.restore();
      }
    g.textAlign = 'center';
    g.lineJoin = 'round';
    const gran = (s, k, al, y, c = '#fff', b) => {
      const f = Math.min(W * 0.2, H * 0.17) * k;
      g.globalAlpha = al;
      g.font = `700 ${f}px Fredoka`;
      g.lineWidth = f * 0.16;
      g.strokeStyle = '#1B3A4B';
      g.strokeText(s, W / 2, y);
      g.fillStyle = c;
      g.fillText(s, W / 2, y);
      if (b) {
        const f2 = f * 0.62;
        g.font = `700 ${f2}px Fredoka`;
        g.strokeText(b, W / 2 - f2 * 0.35, y + f * 0.85);
        g.fillStyle = '#fff';
        g.fillText(b, W / 2 - f2 * 0.35, y + f * 0.85);
        g.drawImage(S.estrella, W / 2 + f2 * 0.25, y + f * 0.85 - f2 * 0.86, f2, f2);
      }
      g.globalAlpha = 1;
    };
    if (J.modo === 'cuenta') {
      const n = Math.ceil(J.cuenta / 0.8),
        f = 1 - ((J.cuenta / 0.8) % 1);
      gran(n, 1.7 - f * 0.5, 1, H * 0.4);
    }
    for (const t of txt)
      gran(t.s, t.g * (1 + 0.25 * Math.max(0, 1 - (1 - t.t) * 8)), Math.min(1, t.t * 4), H * 0.36, t.c, t.b);
    /* tanque de turbo junto al carro */
    if (J.modo === 'corre') {
      const w = Math.min(W * 0.34, 300 * D),
        h = 20 * D,
        x = W / 2 - w / 2,
        y = H - h - 20 * D,
        k =
          J.turbo > 0
            ? J.turbo / (J.super ? AJ.turboVozS : AJ.turboS)
            : Math.min(1, J.carga / AJ.estrellasTurbo(P.n));
      rr(g, x - 4 * D, y - 4 * D, w + 8 * D, h + 8 * D, 99);
      g.fillStyle = '#fff';
      g.fill();
      rr(g, x, y, w, h, 99);
      g.fillStyle = '#1B3A4B';
      g.fill();
      if (k > 0.02) {
        rr(g, x, y, Math.max(h, w * k), h, 99);
        g.fillStyle =
          J.turbo > 0
            ? gr(g, x, 0, x + w, 0, '#7ee0ff', '#8b5cf6')
            : gr(g, x, 0, x + w, 0, '#ffd84d', '#ff7b2e');
        g.fill();
      }
      g.drawImage(S.estrella, x - 26 * D, y - 13 * D, 46 * D, 46 * D);
    }
  }
  let hA = '';
  function pintaHud() {
    const k = J.pos / (P.largo - AJ.carroZ),
      s = J.mon + '|' + J.lugar;
    if (s !== hA) {
      hA = s;
      $('mon').textContent = J.mon;
      $(session.laps ? 'position' : 'lugar').textContent = T.o[J.lugar - 1];
    }
    const p = $('pista'),
      c = (v) => Math.max(0, Math.min(100, v * 100)) + '%';
    p.children[0].style.width = c(k);
    riv.forEach((r, i) => (p.children[1 + i].style.left = c((r.z - AJ.carroZ) / (P.largo - AJ.carroZ))));
    $('yo').style.left = c(k);
  }
  function final() {
    const gano = J.lugar < 4,
      e = gano ? 1 + (J.mon >= P.total * 0.55 ? 1 : 0) + (J.lugar === 1 ? 1 : 0) : 0,
      ult = !session.laps && nivel >= AJ.niveles;
    datos.f = datos.f || {};
    if (gano) {
      datos.f[nivel] = 0;
      datos.e[nivel] = Math.max(datos.e[nivel] || 0, e);
      if (nivel === datos.n && !ult) datos.n++;
    } else datos.f[nivel] = (datos.f[nivel] || 0) + 1;
    if (session.save(nivel, e)) return;
    const mundo = gano && nivel % AJ.porMundo === 0;
    if (gano) fuegos(mundo ? 16 : 8);
    $('fin').className = 'capa on ' + (gano ? 'gana' : 'pierde') + (mundo ? ' copon' : '');
    $('ftit').textContent = gano ? (mundo ? T.mundo : T.gana) : T.casi;
    $('fsub').textContent = T.sub[J.lugar - 1];
    $('podio').innerHTML = J.orden
      .map((k, i) => `<div class="${k ? '' : 'yo'}"><img alt="" src="${FOTO[k]}">${T.o[i]} ${T.n[k]}</div>`)
      .join('');
    $('est').innerHTML = IC.e.repeat(3);
    [...$('est').children].forEach((s, i) => {
      if (i < e)
        setTimeout(
          () => {
            s.classList.add('on');
            nota(ESC[2 + i * 2], 0.35, 0.22, 'triangle');
          },
          250 + i * 350,
        );
    });
    const sig = demo || (gano && !ult);
    $('sig').style.display = sig || demo ? '' : 'none';
    $('otra').className = sig ? 'sec' : 'gran';
    $(sig ? 'sig' : 'otra').focus({ preventScroll: true });
  }
  const FOTO = ['yo', 'r0', 'r1', 'r2'].map((k) => S[k].toDataURL());
  $('pide').onclick = () => {
    if (J.pide > 0) enciende(false);
  };
  function key(k, e) {
    if (k === 'ArrowLeft') mueve(-1);
    else if (k === 'ArrowRight') mueve(1);
    else if (k === 'ArrowUp' || k === ' ' || k === 'Enter') J.modo === 'corre' && salta();
    else return;
    e.preventDefault();
  }
  let to = null;
  cv.addEventListener('pointerdown', (e) => {
    if (!e.isPrimary) return;
    audio();
    to = { x: e.clientX, y: e.clientY, h: 0 };
  });
  cv.addEventListener('pointermove', (e) => {
    if (!e.isPrimary || !to || to.h) return;
    const x = e.clientX - to.x,
      y = e.clientY - to.y;
    if (y < -34 && -y > Math.abs(x)) {
      to.h = 1;
      salta();
    } else if (Math.abs(x) > 34) {
      to.h = 1;
      mueve(Math.sign(x));
    }
  });
  function cancelGesture() { to = null; }
  cv.addEventListener('pointercancel', cancelGesture);
  addEventListener('blur', cancelGesture);
  addEventListener('pointerup', (e) => {
    if (!e.isPrimary) return;
    if (to && !to.h && J.modo === 'corre') {
      const k = to.x / innerWidth;
      k < 0.36 ? mueve(-1) : k > 0.64 ? mueve(1) : salta();
    }
    to = null;
  });
  return {
    T,
    AJ,
    J,
    actualiza,
    pinta,
    pintaHud,
    arranca,
    key,
    suspend: cancelGesture,
    portrait: FOTO[0],
    get nivel() {
      return nivel;
    },
  };
};
