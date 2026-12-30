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
      es: { casi: '¡Casi!', ya: '¡Vuela!', sigue: 'Desde la bandera', plop: '¡PLOP!', alas: '¡A volar!' },
      en: { casi: 'So close!', ya: 'Fly!', sigue: 'Back to the flag', plop: 'SPLASH!', alas: 'Time to fly!' },
    }[LANG],
  };
  const AJ = {
    porMundo: 4,
    get niveles() {
      return Math.ceil(Math.max(datos.n, 1) / 20) * 20;
    },
    vel: 6,
    acel: 34,
    g: 46,
    gs: 33,
    salta: 15.4,
    corazones: 3,
    vozCada: 18,
    vueloS: 4,
    vueloVozS: 8,
    paradaCada: 5,
    trozos: (n) => 9 + Math.min(14, Math.floor(n * 0.7)),
    bichos: (n) => Math.min(0.85, 0.3 + n * 0.03),
    rapido: (n) => 1.1 + Math.min(1.5, n * 0.04),
  };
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
  /* ============ NIVELES INFINITOS ============ */
  function crea(n, sem = 0) {
    const R = azar(n * 6101 + sem * 97 + 11),
      L = { n, su: [], pl: [], ca: [], mo: [], bi: [], ban: [0], largo: 0 },
      dif = n;
    let x = 0,
      y = 0,
      a = 0;
    const mon = (x, y) => L.mo.push({ x, y }),
      ent = (a, b) => a + ((R() * (b - a + 1)) | 0);
    const suelo = (w) => {
        const u = L.su.filter((o) => !o.t).pop();
        if (u && Math.abs(u.x + u.w - x) < 0.01 && u.y === y) u.w += w;
        else L.su.push({ x, w, y, s: 1 });
        x += w;
      },
      bicho = (a, b, t) =>
        L.bi.push({
          x: (a + b) / 2,
          a,
          b,
          y,
          t,
          d: R() < 0.5 ? -1 : 1,
          f: R() * 6,
          v: AJ.rapido(n) * (t === 'erizo' ? 0.55 : 1),
        }),
      fila = (x, y, k) => {
        for (let i = 0; i < k; i++) mon(x + i, y);
      };
    const quien = () => (dif > 4 && R() < 0.35 ? 'erizo' : 'caracol');
    const T_ = {
      llano() {
        const w = ent(5, 7),
          x0 = x;
        suelo(w);
        fila(x0 + 1.5, y + 0.7, 3);
        if (R() < AJ.bichos(n)) bicho(x0 + 1, x0 + w - 1, quien());
      },
      hueco() {
        const w = 2 + R() * Math.min(1.6, 0.4 + n * 0.08);
        for (let i = 0; i < 3; i++) mon(x + w * (0.15 + i * 0.35), y + 2.1 + (i === 1 ? 0.5 : 0));
        x += w;
        suelo(ent(3, 4));
      },
      regalos() {
        const x0 = x,
          k = ent(2, 3);
        suelo(k + 5);
        for (let i = 0; i < k; i++)
          L.ca.push({ x: x0 + 2 + i * 1.05, y: y + 2.7, w: 1, h: 1, c: R() < 0.22 ? 'vida' : 'mon', g: 0 });
        if (R() < AJ.bichos(n)) bicho(x0 + 1, x0 + k + 4, 'caracol');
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
            t: 'abeja',
            f: R() * 6,
            d: -1,
            v: 1,
          });
        fila(x0 + 1.5, y + 0.7, 4);
      },
    };
    suelo(6);
    const op = ['llano', 'hueco', 'regalos', 'escalon'];
    if (n > 1) op.push('tocones', 'repisa');
    if (n > 2) op.push('puentes', 'escalera', 'hueco');
    if (n > 4) op.push('abejas', 'puentes');
    if (n > 8) op.push('hueco', 'abejas', 'puentes');
    let u = '';
    const k = AJ.trozos(n);
    for (let i = 0; i < k; i++) {
      let q;
      do q = op[(R() * op.length) | 0];
      while (q === u);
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
      if (nx + ANC > o.x && nx - ANC < o.x + o.w && s.y < o.y - 0.02 && s.y + AL > o.y - 30) {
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
      for (const o of L.su)
        if (s.x + ANC * 0.8 > o.x && s.x - ANC * 0.8 < o.x + o.w && s.y >= o.y - 0.03 && ny <= o.y) {
          ny = o.y;
          su = true;
          pl = null;
        }
      for (const o of L.ca)
        if (s.x + ANC * 0.8 > o.x && s.x - ANC * 0.8 < o.x + 1 && s.y >= o.y + 0.97 && ny <= o.y + 1) {
          ny = o.y + 1;
          su = true;
          pl = null;
        }
      for (const o of L.pl)
        if (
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
    let mejor = 0,
      c = 0;
    const st = [{ x: 1.5, y: 0, vx: 0, vy: 0, su: true, ja: 0, co: 0, m: 1 }];
    const LQ = { ...L, pl: L.pl.map((p) => ({ ...p, x: p.x0, m: 0 })) };
    while (st.length && c++ < 40000) {
      const a = st.pop();
      mejor = Math.max(mejor, a.x);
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
        for (let q = 0; q < 8 && !mal; q++) {
          fis(s, e, LQ, 1 / 60);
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
  });
  function arranca(n) {
    session.reset();
    clear();
    K.l = K.r = K.j = 0;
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
  function hiere(o, hueco) {
    if (!hueco && J.inm > 0) return;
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
      const v = s.vu;
      J.s = nace(J.seg[0]);
      J.s.vu = v;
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
    for (const c of L.ca) c.g = Math.max(0, c.g - dt);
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
    J.ac = Math.min(0.05, (J.ac || 0) + dt);
    while (J.ac >= PA) {
      J.ac -= PA;
      mueveP(L, J.t, PA);
      fis(s, K, L, PA);
      if (s.ev === 'salta') {
        son.salto();
        J.sq = 0.14;
        chispa(s.x, s.y + 0.1, 4, '#ffffffb0');
      } else if (s.ev === 'ala') {
        nota(700, 0.12, 0.1, 'sine', 0, session.mas, 1100);
        chispa(s.x, s.y + 0.2, 3, '#bfeaff');
      } else if (s.ev === 'cae') {
        son.cae();
        J.sq = -0.14;
        chispa(s.x, s.y + 0.1, 3, '#ffffffa0');
      } else if (s.ev === 'caja' && !s.caja.ab) {
        const c = s.caja;
        c.ab = 1;
        c.g = 0.25;
        if (c.c === 'vida' && J.vida < AJ.corazones) {
          J.vida++;
          son.muelle();
          chispa(c.x + 0.5, c.y + 1.3, 14, ['#ff5d86', '#fff']);
        } else {
          estrella(3);
          chispa(c.x + 0.5, c.y + 1.3, 14, ['#ffd84d', '#fff3a8']);
        }
        J.sac = 0.08;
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
    if (q.su && !q.pl) {
      const o = L.su.find((o) => q.x - 0.8 > o.x && q.x + 0.8 < o.x + o.w && Math.abs(o.y - q.y) < 0.05);
      if (o) J.seg = [q.x - 0.3, o.y];
    }
    if (q.su && Math.abs(q.vx) > 1) J.pie += dt * Math.abs(q.vx) * 2.6;
    for (const m of L.mo)
      if (!m.ok && Math.abs(m.x - q.x) < 0.6 && Math.abs(m.y - q.y - 0.35) < 0.7) {
        m.ok = 1;
        estrella();
        chispa(m.x, m.y, 4, ['#ffd84d', '#fff3a8']);
      }
    for (const b of L.bi) {
      if (b.k) continue;
      if (b.t === 'abeja') {
        b.y = b.y0 + Math.sin(J.t * 2.2 + b.f) * 1.1;
      } else {
        if (Math.abs(b.x - q.x) < 16) b.x += b.d * b.v * dt;
        if (b.x < b.a) b.d = 1;
        if (b.x > b.b) b.d = -1;
      }
      const dx = Math.abs(b.x - q.x),
        al = b.t === 'abeja' ? 0.7 : 0.72;
      if (dx < 0.62 && q.y < b.y + al && q.y + AL > b.y + 0.08) {
        if (b.t !== 'erizo' && q.vy < -0.5 && q.y > b.y + 0.22) {
          b.k = 0.001;
          q.vy = K.j ? 14 : 10.5;
          q.su = false;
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
      J.s.vu = 0;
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
      bola(g, W * 0.84, H * 0.16, H * 0.055, '#fffbe6', '#ffe9a3');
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

  function pinta(dt) {
    const w = (((nivel - 1) / AJ.porMundo) | 0) % 5,
      m = M[ORDEN[w]],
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
    const [t0, t1, t2] = TIE[w],
      vi = (x, wd = 1) => x + wd > cam.x - 1 && x < cam.x + vx + 1;
    {
      const y = Y(-0.75);
      g.fillStyle = ['#3b9ae0', '#1f9fc4', '#5d9fd8', '#e76aa8', '#2b2f7d'][w];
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
        g.fillStyle = gr(g, 0, y, 0, H, t1, t2);
        g.beginPath();
        rr(g, x, y, wd, H - y + 60, u * 0.22);
        g.fill();
        g.fillStyle = '#ffffff1f';
        for (let i = 0; i < o.w - 1; i += 1.7)
          for (let k = 0; k < 4; k++) {
            g.beginPath();
            rr(g, x + (i + 0.25 + (k & 1) * 0.7) * u, y + (0.75 + k * 0.8) * u, u * 0.7, u * 0.24, u * 0.1);
            if (i + 0.25 + (k & 1) * 0.7 + 0.7 < o.w) g.fill();
          }
        g.fillStyle = t0;
        g.beginPath();
        rr(g, x - u * 0.06, y - u * 0.05, wd + u * 0.12, u * 0.36, u * 0.17);
        g.fill();
        for (let i = 0.3; i < o.w - 0.2; i += 0.62) {
          g.beginPath();
          g.arc(x + i * u, y + u * 0.3, u * 0.16, 0, 7);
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
        const b = c.g > 0 ? Math.sin((c.g / 0.25) * Math.PI) * 0.35 : 0;
        g.drawImage(S[c.ab ? 'vacio' : 'regalo'], X(c.x), Y(c.y + 1 + b), u * 1.01, u * 1.01);
      }
    for (const z of L.mo)
      if (!z.ok && vi(z.x)) {
        const k = Math.abs(Math.cos(J.t * 3 + z.x * 0.4)) * 0.3 + 0.7;
        g.drawImage(
          S.estrella,
          X(z.x) - u * 0.3 * k,
          Y(z.y + 0.3 + Math.sin(J.t * 4 + z.x) * 0.05),
          u * 0.6 * k,
          u * 0.6,
        );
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
    if (s.vu > 0 && J.modo === 'juega') {
      g.fillStyle = '#fff';
      const wd = u * 1.1;
      g.fillRect(X(s.x) - wd / 2, Y(s.y + 1.35), wd, u * 0.12);
      g.fillStyle = '#35b8ff';
      g.fillRect(X(s.x) - wd / 2, Y(s.y + 1.35), wd * Math.min(1, s.vu / AJ.vueloVozS), u * 0.12);
    }
    pintaLetreros(H * (ve ? 0.3 : 0.32));
  }
  let hA = '';
  function pintaHud() {
    if (!L) return;
    const p = J.modo === 'pasa' ? 100 : Math.max(0, Math.min(100, (J.s.x / L.largo) * 100)),
      s = (p | 0) + '|' + datos.s + nivel;
    if (s === hA) return;
    hA = s;
    $('barra').style.width = p + '%';
    $('mon').textContent = datos.s;
    $('lugar').textContent = nivel;
    $('luego').textContent = nivel + 1;
  }
  /* teclado, control de TV y botones para el dedo */
  const TE = { ArrowLeft: 'l', ArrowRight: 'r', ArrowUp: 'j', ' ': 'j', Enter: 'j', OK: 'j', a: 'l', d: 'r', w: 'j' };
  addEventListener('keyup', (e) => {
    if (TE[e.key]) K[TE[e.key]] = 0;
  });
  addEventListener('blur', () => {
    K.l = K.r = K.j = 0;
  });
  document.body.insertAdjacentHTML(
    'beforeend',
    '<div class="mandos">' +
      [
        ['l', 'M34 14 14 32l20 18M16 32h36'],
        ['r', 'M30 14l20 18-20 18M48 32H12'],
        ['j', 'M14 32 32 14l18 18M32 16v36'],
      ]
        .map(
          ([k, d]) =>
            `<button data-k="${k}" tabindex="-1"><svg viewBox="0 0 64 64" fill="none" stroke="#1B3A4B" stroke-width="8" stroke-linecap="round" stroke-linejoin="round"><path d="${d}"/></svg></button>`,
        )
        .join('') +
      '</div>',
  );
  for (const b of document.querySelectorAll('.mandos button')) {
    b.setAttribute(
      'aria-label',
      {
        l: LANG === 'es' ? 'Izquierda' : 'Left',
        r: LANG === 'es' ? 'Derecha' : 'Right',
        j: LANG === 'es' ? 'Saltar' : 'Jump',
      }[b.dataset.k],
    );
    const p = (v) => (e) => {
      e.preventDefault();
      audio();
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
    if (J.modo === 'juega') K[TE[k]] = 1;
    return true;
  };
  const PRUEBA = {
    fis,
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
      K.l = K.r = K.j = 0;
      dice({ s: T.niv + ' ' + nivel, t: 1.2, g: 0.9 });
      cv.focus({ preventScroll: true });
    },
    get test() {
      return PRUEBA;
    },
  };
};
