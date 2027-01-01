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
  ruido,
  son,
  ESC,
  musica,
  escucha,
  rr,
  rad,
  S,
  bola,
  M,
  azar,
  ORDEN,
  IC,
  fuegos,
  settings,
  audio,
}) => {
  const T = {
    es: {
      v: 'Volver',
      mic: 'Jugar con mi voz',
      mic1: 'Mochi te escucha',
      ya: '¡Ayuda!',
      sig: 'Siguiente',
      otra: 'Otra vez',
      mapa: 'Mapa',
      seguir: 'Jugar nivel',
      niv: 'Nivel',
      w: ['Campo', 'Playa', 'Nieve', 'Dulces', 'Ciudad'],
      d: ['Fácil', 'Medio', 'Difícil', 'Muy difícil', 'Experto'],
      mundo: '¡Mundo completo!',
      gana: '¡Ganaste!',
      todas: 'Pisaste todas las hojas',
      quedan: 'Faltan',
      plop: '¡PLOP!',
      falto: '¡Faltó esta!',
      por: { apagado: 'Estaba apagado', hundido: 'Se hundió' },
    },
    en: {
      v: 'Back',
      mic: 'Play with my voice',
      mic1: 'Mochi is listening',
      ya: 'Help!',
      sig: 'Next',
      otra: 'Again',
      mapa: 'Map',
      seguir: 'Play level',
      niv: 'Level',
      w: ['Farm', 'Beach', 'Snow', 'Candy', 'City'],
      d: ['Easy', 'Medium', 'Hard', 'Very hard', 'Expert'],
      mundo: 'World complete!',
      gana: 'You won!',
      todas: 'You landed on every leaf',
      quedan: 'Left:',
      plop: 'SPLASH!',
      falto: 'You missed this one!',
      por: { apagado: 'It was off', hundido: 'It sank' },
    },
  }[LANG];
  /* H hoja · P piedra · session.A y B parpadean por turnos · I hielo · S inicio · F flor */
  const AJ = {
    niveles: 60,
    porMundo: 12,
    salto: 0.17,
    hoja: 3,
    on: 2.1,
    ciclo: 3.4,
    aviso: 0.55,
    ayudaTras: 4,
    encendido: (x, t) => (((t + (x === 'B' ? AJ.ciclo / 2 : 0)) % AJ.ciclo) + AJ.ciclo) % AJ.ciclo < AJ.on,
    resto: (x, t) => AJ.on - ((((t + (x === 'B' ? AJ.ciclo / 2 : 0)) % AJ.ciclo) + AJ.ciclo) % AJ.ciclo),
  };
  const NIV = JSON.parse($('boards').content.textContent);
  // Continue the verified paths through new layouts without a hard stop at the last pond.
  function board(n) {
    if (n <= NIV.length) return NIV[n - 1];
    const pond = NIV[(n - 1) % NIV.length];
    const cycle = Math.floor((n - 1) / NIV.length);
    const horizontal = cycle % 2 === 1;
    const vertical = cycle % 4 >= 2;
    const rows = pond.t.map(row => horizontal ? [...row].reverse().join('') : row);
    if (vertical) rows.reverse();
    const solution = [...pond.sol].map(move => {
      if (horizontal && move === 'L') return 'R';
      if (horizontal && move === 'R') return 'L';
      if (vertical && move === 'U') return 'D';
      if (vertical && move === 'D') return 'U';
      return move;
    }).join('');
    return { ...pond, t: rows, sol: solution };
  }
  let challenge = {};
  const DI = { ArrowUp: [-1, 0], ArrowDown: [1, 0], ArrowLeft: [0, -1], ArrowRight: [0, 1] },
    LE = { U: [-1, 0], D: [1, 0], L: [0, -1], R: [0, 1] };
  const J = {
    modo: 'menu',
    t: 0,
    reloj: 0,
    marcha: false,
    p: [0, 0],
    de: null,
    s: 1,
    cola: [],
    caidas: 0,
    falla: null,
    fin: 0,
    guia: 0,
    pide: 0,
    nota: 0,
    mira: 0,
    sac: 0,
    sq: 0,
  };
  let G = [],
    N = null,
    nivel = 1,
    par = [],
    on2 = [],
    cam = {},
    txt = [];
  const cas = (r, c) => G[r] && G[r][c],
    dice = (o) => {
      txt = [o];
    };
  function arranca(n, otra) {
    session.reset();
    if (!otra) {
      session.start(n);
      J.caidas = 0;
    }
    nivel = n;
    N = board(n);
    challenge = sabor(n);
    const intensity = 1 - Math.exp(-(dif(n) - 1) / 32);
    AJ.salto = (0.17 - 0.055 * intensity) * (challenge.quick ? 0.76 : 1);
    AJ.ciclo = (3.4 - 0.65 * intensity) * (challenge.quick ? 0.72 : 1);
    AJ.on = AJ.ciclo * 0.62;
    AJ.hoja = 3 - intensity * 0.6;
    G = N.t.map((f, r) =>
      [...f].map((x, c) => (x === '.' ? null : { x, r, c, pis: -1, fuera: 0, nace: (r + c) * 0.035, av: 0 })),
    );
    let s;
    G.flat().forEach((k) => {
      if (k && k.x === 'S') s = k;
    });
    Object.assign(J, {
      modo: 'juega',
      t: 0,
      reloj: 0,
      marcha: false,
      p: [s.r, s.c],
      de: null,
      s: 1,
      cola: [],
      falla: null,
      fin: 0,
      nota: 0,
      guia: 0,
      pide: 0,
      sac: 0,
      ult: s,
      baile: 0,
      esp: otra ? 0.25 : 0.7,
    });
    s.pis = -2;
    par = [];
    on2 = [];
    txt = [];
    session.oye = false;
    document.body.classList.remove('menu');
    $('menu').classList.remove('on');
    $('fin').classList.remove('on');
    $('pide').classList.remove('on');
    talla();
    pintaHud();
    if (settings.arrows || settings.mode === 'easy') J.guia = 4;
    if (J.caidas >= AJ.ayudaTras && J.caidas % AJ.ayudaTras === 0) {
      J.pide = session.mic ? 4 : 2.2;
      session.oye = !!session.mic;
      $('pide').classList.add('on');
      nota(784, 0.2, 0.15);
    }
    cv.focus({ preventScroll: true });
  }
  const faltan = () => G.flat().filter((k) => k && 'HABI'.includes(k.x) && k.pis < 0 && !k.fuera).length;
  const firme = (k) => k && !k.fuera && (!'AB'.includes(k.x) || AJ.encendido(k.x, J.t));
  function mueve(d) {
    if (J.modo !== 'juega' || J.falla || J.esp > 0.3) return;
    if (J.cola.length < 2) J.cola.push(d);
    sigue();
  }
  function sigue() {
    if (J.s < 1 || !J.cola.length || J.falla || J.modo !== 'juega') return;
    const [a, b] = J.cola.shift();
    let r = J.p[0] + a, c = J.p[1] + b;
    if (challenge.long && !cas(r, c) && cas(r + a, c + b)) {
      r += a;
      c += b;
    }
    const k = cas(r, c);
    if (b) J.mira = b;
    if (!k) {
      J.tope = [a, b, 0.16];
      nota(150, 0.08, 0.12, 'triangle');
      return;
    }
    if (k.x === 'F' && faltan()) {
      J.tope = [a, b, 0.16];
      k.av = 0.5;
      nota(220, 0.12, 0.14, 'triangle');
      nota(196, 0.16, 0.14, 'triangle', 0.1);
      dice({ s: faltan() + ' ', t: 0.7, g: 0.5, hoja: 1 });
      return;
    }
    const de = cas(...J.p);
    if (de && de.x === 'S' && de.pis === -2) de.pis = J.reloj;
    J.marcha = true;
    J.de = J.p;
    J.p = [r, c];
    J.s = 0;
    J.sq = 0.12;
    if (!k.fuera) nota(ESC[Math.min(9, J.nota % 10)] * 0.5, 0.1, 0.08);
  }
  function llega() {
    const k = cas(...J.p);
    J.sq = 0.16;
    if (!firme(k)) {
      cae(k, 'AB'.includes(k.x) && !k.fuera ? 'apagado' : 'hundido');
      return;
    }
    k.golpe = 0.18;
    anillo(k, '#fff');
    if (k.x === 'F') {
      gana();
      return;
    }
    if ('HABI'.includes(k.x) && k.pis < 0) {
      k.pis = J.reloj;
      nota(ESC[J.nota % 10], 0.24, 0.2);
      nota(ESC[J.nota % 10] * 2, 0.16, 0.06);
      J.nota++;
      brillo(k, '#ffd84d', 7);
      if (!faltan()) {
        [784, 988, 1175].forEach((f, i) => nota(f, 0.3, 0.16, 'sine', i * 0.09));
        G.flat().forEach((q) => {
          if (q && q.x === 'F') brillo(q, '#ff8fc4', 18);
        });
      }
    } else nota(330, 0.1, 0.1);
    sigue();
  }
  function cae(k, por) {
    J.falla = { k, por, t: 0 };
    J.cola = [];
    J.caidas++;
    J.sac = 0.25;
    J.hielo = 0.3;
    son.plop();
    dice({ s: T.plop, t: 1.5, g: 0.8, c: '#ffd84d', b: T.por[por] });
  }
  function gana() {
    J.modo = 'gana';
    J.fin = 2.3;
    J.baile = 1;
    son.meta();
    son.publico();
    fuegos(6);
    dice({ s: T.gana, t: 2.1, g: 0.9, c: '#ffd84d' });
  }
  /* ¿queda alguna hoja a la que ya no se puede llegar? */
  function atascado() {
    if (J.falla || J.s < 1) return null;
    const v = new Set(),
      st = [cas(...J.p)];
    while (st.length) {
      const k = st.pop();
      if (!k || k.fuera || v.has(k)) continue;
      v.add(k);
      if (k.x === 'F') continue;
      for (const d of Object.values(LE)) st.push(cas(k.r + d[0], k.c + d[1]));
    }
    return (
      G.flat().find((k) => k && (k.x === 'F' || ('HABI'.includes(k.x) && k.pis < 0)) && !v.has(k)) || null
    );
  }
  Object.assign(son, {
    plop() {
      nota(520, 0.3, 0.28, 'sine', 0, session.mas, 90);
      ruido(0.4, 0.3, 900, 200);
    },
    hunde() {
      nota(240, 0.22, 0.09, 'sine', 0, session.mas, 90);
      ruido(0.18, 0.1, 700, 250);
    },
    prende() {
      nota(988, 0.07, 0.035);
    },
    apaga() {
      nota(392, 0.07, 0.035);
    },
  });
  const cen = (k) => {
    const drift = challenge.moving && 'HABI'.includes(k.x) ? 0.14 * Math.sin(J.t * 2.6 + k.c + k.r) : 0;
    return [cam.x + (k.c + 0.5 + drift) * cam.u, cam.y + (k.r + 0.5) * cam.u];
  };
  const brillo = (k, c, n) => {
      for (let i = 0; i < n; i++) {
        const a = Math.random() * 6.283,
          v = 0.8 + Math.random() * 2.2;
        par.push({
          x: k.c + 0.5,
          y: k.r + 0.5,
          vx: Math.cos(a) * v,
          vy: Math.sin(a) * v - 1.2,
          t: 0.6,
          c,
          g: 5,
        });
      }
    },
    anillo = (k, c) => on2.push({ k, t: 0.6, c });
  const salpica = (k) => {
    for (let i = 0; i < 9; i++) {
      const a = (i / 9) * 6.283;
      par.push({
        x: k.c + 0.5,
        y: k.r + 0.5,
        vx: Math.cos(a) * 1.5,
        vy: Math.sin(a) * 1.2 - 2,
        t: 0.5,
        c: '#d8f3ff',
        g: 9,
      });
    }
  };
  function actualiza(dt) {
    J.t += dt;
    musica();
    J.sq = Math.max(0, J.sq - dt);
    J.sac = Math.max(0, J.sac - dt);
    if (J.tope && (J.tope[2] -= dt) <= 0) J.tope = null;
    for (const t of txt) t.t -= dt;
    txt = txt.filter((t) => t.t > 0);
    for (const p of par) {
      p.t -= dt;
      p.x += p.vx * dt;
      p.y += p.vy * dt;
      p.vy += p.g * dt;
    }
    par = par.filter((p) => p.t > 0);
    for (const o of on2) o.t -= dt;
    on2 = on2.filter((o) => o.t > 0);
    for (const f of G)
      for (const k of f)
        if (k) {
          k.golpe = Math.max(0, (k.golpe || 0) - dt);
          k.av = Math.max(0, k.av - dt);
          if (k.fuera) k.fuera += dt;
        }
    if (J.esp > 0) J.esp -= dt;
    if (J.pide > 0) {
      J.pide -= dt;
      const v = escucha(dt);
      if (v || J.pide <= 0) {
        J.guia = v ? 8 : 4;
        J.pide = 0;
        session.oye = false;
        $('pide').classList.remove('on');
        nota(1047, 0.3, 0.18);
      }
    } else escucha(dt);
    if (J.modo === 'juega') {
      if (J.marcha && !J.falla) J.reloj += dt;
      if (J.s < 1 && !J.falla) {
        J.s = Math.min(1, J.s + dt / AJ.salto);
        if (J.s === 1) llega();
      }
      if (!J.falla)
        for (const f of G)
          for (const k of f) {
            if (!k || k.fuera) continue;
            const dura =
              k.x === 'I' ? (k.pis < 0 ? N.hielo : Math.min(N.hielo, k.pis + AJ.hoja)) : k.pis + AJ.hoja;
            if (J.marcha && (k.x === 'I' || ('HABS'.includes(k.x) && k.pis >= 0)) && J.reloj >= dura) {
              k.fuera = 0.001;
              salpica(k);
              anillo(k, '#d8f3ff');
              son.hunde();
            }
            if ('AB'.includes(k.x)) {
              const e = AJ.encendido(k.x, J.t);
              if (k.e !== undefined && e !== k.e) k.cam = J.t;
              k.e = e;
            }
          }
      const k = cas(...J.p);
      if (!J.falla && J.s === 1 && !firme(k)) cae(k, k.fuera ? 'hundido' : 'apagado');
      if (!J.falla && J.marcha && J.s === 1) {
        const q = atascado();
        if (q) {
          J.at = (J.at || 0) + dt;
          if (J.at > 0.25) {
            J.at = 0;
            J.caidas++;
            J.falla = { k: q, por: 'falto', t: 0, quieto: 1 };
            J.cola = [];
            nota(330, 0.2, 0.2, 'triangle');
            nota(247, 0.35, 0.2, 'triangle', 0.18);
            dice({ s: T.falto, t: 1.5, g: 0.6, c: '#ffd84d' });
          }
        } else J.at = 0;
      }
      if (J.falla && (J.falla.t += dt) > (J.falla.quieto ? 1.5 : 1.35)) arranca(nivel, true);
    } else if (J.modo === 'gana' && (J.fin -= dt) <= 0 && !$('fin').classList.contains('on')) final();
    pintaHud();
  }
  /* ============ PINTAR ============ */
  let W, H, D;
  function talla() {
    D = Math.min(devicePixelRatio || 1, 2);
    W = cv.width = (innerWidth * D) | 0;
    H = cv.height = (innerHeight * D) | 0;
    if (!N) return;
    const f = N.t.length,
      c = N.t[0].length,
      ar = (innerWidth < 700 ? 150 : 104) * D,
      ab = 30 * D,
      u = Math.min((W - 36 * D) / c, (H - ar - ab) / (f + 0.35), 150 * D);
    cam = { u, x: (W - u * c) / 2, y: ar + u * 0.3 + Math.max(0, (H - ar - ab - u * (f + 0.35)) / 2) };
    fondo = null;
  }
  addEventListener('resize', talla);
  let fondo = null;
  const AGUA = [
    ['#1f7f7a', '#114e58'],
    ['#1a8fb0', '#0f5278'],
    ['#3d6fb0', '#223f78'],
    ['#b3569b', '#6a2f73'],
    ['#2c2f73', '#161a45'],
  ];
  function hazFondo() {
    const c = document.createElement('canvas');
    c.width = W;
    c.height = H;
    const x = c.getContext('2d'),
      w = Math.floor((nivel - 1) / AJ.porMundo) % 5,
      a = AGUA[w],
      q = x.createRadialGradient(W / 2, H * 0.5, 20, W / 2, H * 0.5, Math.max(W, H) * 0.75);
    q.addColorStop(0, a[0]);
    q.addColorStop(1, a[1]);
    x.fillStyle = q;
    x.fillRect(0, 0, W, H);
    const m = M[ORDEN[w]],
      im = m.p.filter((k) => k !== 'mochiCartel'),
      R = azar(nivel * 31);
    const libre = (W - cam.u * N.t[0].length) / 2;
    if (libre > 90 * D)
      for (const L of [0, 1]) {
        x.fillStyle = m.b;
        x.beginPath();
        x.moveTo(L ? W : 0, 0);
        for (let y = 0; y <= H + 40; y += 40) {
          const o = libre * 0.62 + Math.sin(y / (90 * D) + L * 2) * libre * 0.1;
          x.lineTo(L ? W - o : o, y);
        }
        x.lineTo(L ? W : 0, H);
        x.fill();
        for (let i = 0; i < 5; i++) {
          const s = S[im[(i + w) % im.length]],
            h = Math.min(libre * 0.62, H * 0.2) * (0.8 + R() * 0.4),
            wd = (h * s.width) / s.height,
            px = libre * (0.12 + R() * 0.26);
          x.drawImage(s, (L ? W - px : px) - wd / 2, H * (0.14 + i * 0.2) - h * 0.4, wd, h);
        }
      }
    fondo = c;
  }
  /* silueta de cada bloque: cada tipo se reconoce por su forma, además del color */
  const forma = {
    hoja(x, r) {
      x.beginPath();
      x.arc(0, 0, r, -0.95, -0.95 + 5.65);
      x.lineTo(r * 0.12, -r * 0.08);
      x.closePath();
    },
    hex(x, r) {
      x.beginPath();
      for (let i = 0; i < 6; i++) {
        const a = (i * Math.PI) / 3 + Math.PI / 6;
        x.lineTo(Math.cos(a) * r * 1.02, Math.sin(a) * r * 1.02);
      }
      x.closePath();
    },
    estrella(x, r) {
      x.beginPath();
      for (let i = 0; i < 16; i++) {
        const a = (i * Math.PI) / 8,
          q = i % 2 ? r * 0.86 : r * 1.08;
        x.lineTo(Math.cos(a) * q, Math.sin(a) * q);
      }
      x.closePath();
    },
    cubo(x, r) {
      rr(x, -r * 0.88, -r * 0.88, r * 1.76, r * 1.76, r * 0.24);
    },
    flor(x, r) {
      x.beginPath();
      for (let i = 0; i < 6; i++) {
        const a = (i * Math.PI) / 3;
        x.moveTo(Math.cos(a) * r * 0.52 + r * 0.5, Math.sin(a) * r * 0.52);
        x.arc(Math.cos(a) * r * 0.52, Math.sin(a) * r * 0.52, r * 0.5, 0, 6.283);
      }
    },
  };
  const HOJ = [
    ['#a6ec85', '#3fae5a', '#1c6b3a'],
    ['#a8f0dc', '#2fb39a', '#136a66'],
    ['#c9e6ff', '#6aa8ee', '#2f5fae'],
    ['#ffd0ea', '#f075b4', '#a33277'],
    ['#bfb2ff', '#7d6bf0', '#4634a8'],
  ];
  function bloque(k) {
    const u = cam.u,
      [X, Y] = cen(k),
      w = Math.floor((nivel - 1) / AJ.porMundo) % 5,
      R = u * (challenge.tiny && 'HABI'.includes(k.x) ? 0.29 : 0.44),
      al = u * 0.13;
    let e = 1,
      sx = 0,
      dy = 0,
      gir = 0,
      alfa = 1,
      cols,
      f,
      tipo = k.x;
    const nac = Math.min(1, Math.max(0, (J.t - k.nace) / 0.28));
    if (nac <= 0) return;
    if (J.caidas === 0) e = nac < 1 ? 1 - Math.pow(1 - nac, 2) * Math.cos(nac * 7) : 1;
    let queda = 1;
    if (k.x === 'I') queda = J.marcha ? Math.max(0, 1 - J.reloj / N.hielo) : 1;
    if (k.pis >= 0 && k.x !== 'F' && k.x !== 'P')
      queda = Math.min(k.x === 'I' ? queda : 1, Math.max(0, 1 - (J.reloj - k.pis) / AJ.hoja));
    if (k.fuera) {
      const a = k.fuera / 0.55;
      if (a >= 1) return;
      e *= 1 - a * 0.75;
      alfa = 1 - a;
      dy = a * u * 0.16;
      gir = a * 1.2;
    } else if (queda < 0.36) {
      sx = Math.sin(J.t * 46 + k.c) * u * 0.022 * (1 - queda);
    }
    if (k.golpe) dy += Math.sin((k.golpe / 0.18) * 3.14) * u * 0.05;
    g.save();
    g.translate(X + sx, Y + dy);
    g.scale(e, e);
    g.rotate(gir);
    g.globalAlpha = alfa;
    if ('AB'.includes(tipo) && !k.fuera) {
      const en = AJ.encendido(tipo, J.t),
        re = AJ.resto(tipo, J.t),
        dv = AJ.ciclo - AJ.on + re;
      f = 'estrella';
      if (!en) {
        const vu = dv < 0.5;
        g.globalAlpha = vu ? 0.35 + 0.35 * Math.abs(Math.sin(J.t * 18)) : 0.55;
        g.setLineDash([u * 0.09, u * 0.07]);
        g.lineWidth = u * 0.035;
        g.strokeStyle = '#ffe9a3';
        forma.estrella(g, R * 0.9);
        g.stroke();
        g.setLineDash([]);
        g.restore();
        return;
      }
      const ap = re < AJ.aviso && Math.sin(J.t * 34) > 0;
      cols = ap ? ['#7c6a3c', '#5c4d2a', '#3d331b'] : ['#fff6b8', '#ffd23f', '#c98a00'];
      if (!ap) {
        g.shadowColor = '#ffe27a';
        g.shadowBlur = u * 0.22;
      }
    } else if (tipo === 'P') {
      f = 'hex';
      cols = ['#d9c8f2', '#9a83c9', '#5a4590'];
    } else if (tipo === 'I') {
      f = 'cubo';
      cols = ['#ffffff', '#a9e4ff', '#4a9fd0'];
      g.scale(0.62 + 0.38 * queda, 0.62 + 0.38 * queda);
    } else if (tipo === 'S') {
      f = 'hoja';
      cols = ['#ffffff', '#cfe8d8', '#7ba88f'];
    } else if (tipo === 'F') {
      f = 'flor';
      const ab = !faltan();
      cols = ab ? ['#ffd0e8', '#ff5fa8', '#b32470'] : ['#c79bb2', '#8f5f78', '#5c3a4d'];
      if (ab) {
        const p = 1 + 0.07 * Math.sin(J.t * 6);
        g.scale(p, p);
        g.shadowColor = '#ff8fc4';
        g.shadowBlur = u * 0.35;
      }
      if (k.av) g.rotate(Math.sin(k.av * 40) * 0.16);
    } else {
      f = 'hoja';
      cols = HOJ[w];
    }
    if (k.pis >= 0 && 'HABS'.includes(tipo) && !k.fuera)
      cols = cols.map((c) => {
        const m = mez([239, 122, 90], hx(c), Math.max(0, queda * 1.15 - 0.15));
        return cs(m);
      });
    g.save();
    g.translate(0, al);
    g.shadowBlur = 0;
    g.shadowColor = 'transparent';
    g.fillStyle = '#0003';
    g.save();
    g.translate(0, al * 0.8);
    forma[f](g, R);
    g.fill();
    g.restore();
    g.fillStyle = cols[2];
    forma[f](g, R);
    g.fill();
    g.restore();
    g.fillStyle = rad(g, 0, 0, R * 1.25, cols[0], cols[1]);
    forma[f](g, R);
    g.fill();
    g.shadowBlur = 0;
    g.shadowColor = 'transparent';
    g.lineWidth = u * 0.03;
    g.strokeStyle = '#ffffff8c';
    forma[f](g, R * 0.93);
    g.stroke();
    if (f === 'hoja' && tipo === 'H') {
      g.strokeStyle = '#ffffff55';
      g.lineWidth = u * 0.022;
      for (let i = 0; i < 6; i++) {
        const a = -0.6 + i * 0.95 + 0.5;
        g.beginPath();
        g.moveTo(Math.cos(a) * R * 0.18, Math.sin(a) * R * 0.18);
        g.lineTo(Math.cos(a) * R * 0.74, Math.sin(a) * R * 0.74);
        g.stroke();
      }
    }
    if (tipo === 'I') {
      g.fillStyle = '#fff';
      g.beginPath();
      g.ellipse(-R * 0.38, -R * 0.42, R * 0.26, R * 0.1, -0.7, 0, 7);
      g.fill();
    }
    if (tipo === 'F') bola(g, 0, 0, R * 0.3, '#fff3a8', '#ffc53d', '#d98a00');
    if ('AB'.includes(tipo)) {
      g.fillStyle = '#ffffffb0';
      g.beginPath();
      g.arc(0, 0, R * 0.3, 0, 7);
      g.fill();
    }
    /* grietas + aro de 3 segundos: se ve venir */
    if (k.pis >= 0 && 'HABIS'.includes(tipo) && !k.fuera) {
      g.strokeStyle = '#5a1f12';
      g.lineCap = 'round';
      g.lineWidth = u * 0.032;
      const n = Math.ceil((1 - queda) * 6);
      for (let i = 0; i < n; i++) {
        const a = i * 2.4 + k.r + k.c * 2;
        g.beginPath();
        g.moveTo(Math.cos(a) * R * 0.08, Math.sin(a) * R * 0.08);
        g.lineTo(Math.cos(a + 0.35) * R * 0.42, Math.sin(a + 0.35) * R * 0.42);
        g.lineTo(Math.cos(a) * R * 0.8, Math.sin(a) * R * 0.8);
        g.stroke();
      }
      g.lineWidth = u * 0.055;
      g.strokeStyle = queda < 0.34 ? '#ff4d3d' : '#fff';
      g.beginPath();
      g.arc(0, 0, R * 1.05, -1.571, -1.571 + 6.283 * queda);
      g.stroke();
    }
    g.restore();
    g.globalAlpha = 1;
  }
  const hx = (c) => [1, 3, 5].map((i) => parseInt(c.substr(i, 2), 16)),
    mez = (a, b, k) => a.map((v, i) => v + (b[i] - v) * k),
    cs = (a) => `rgb(${a.map(Math.round)})`;
  const imM = new Image();
  imM.src = MOCHI;
  function pinta() {
    if (!fondo) hazFondo();
    const u = cam.u;
    g.setTransform(1, 0, 0, 1, 0, 0);
    const s = calma ? 0 : J.sac * u * 0.35;
    g.translate(Math.round((Math.random() - 0.5) * s), Math.round((Math.random() - 0.5) * s));
    g.drawImage(fondo, 0, 0);
    g.strokeStyle = '#ffffff1c';
    g.lineWidth = 2 * D;
    for (let i = 0; i < 9; i++) {
      const a = (J.t * 0.16 + i * 0.11) % 1;
      g.globalAlpha = 1 - a;
      g.beginPath();
      g.ellipse(((i * 0.37) % 1) * W, ((i * 0.61) % 1) * H, a * u * 1.3, a * u * 0.7, 0, 0, 7);
      g.stroke();
    }
    g.globalAlpha = 1;
    for (const o of on2) {
      const [X, Y] = cen(o.k),
        a = 1 - o.t / 0.6;
      g.globalAlpha = 1 - a;
      g.strokeStyle = o.c;
      g.lineWidth = u * 0.05 * (1 - a) + 1;
      g.beginPath();
      g.arc(X, Y, u * (0.4 + a * 0.5), 0, 7);
      g.stroke();
    }
    g.globalAlpha = 1;
    for (const f of G) for (const k of f) if (k) bloque(k);
    if (J.guia && !J.marcha) {
      let [r, c] = J.p;
      g.fillStyle = '#fff';
      [...N.sol].slice(0, J.guia).forEach((m, i) => {
        const a = [r, c];
        r += LE[m][0];
        c += LE[m][1];
        const [X, Y] = cen({ r, c });
        const b = 0.65 + 0.35 * Math.sin(J.t * 7 - i * 0.8);
        g.globalAlpha = b;
        g.save();
        g.translate(X, Y);
        g.rotate(Math.atan2(r - a[0], c - a[1]));
        g.lineWidth = u * 0.1;
        g.lineCap = g.lineJoin = 'round';
        g.strokeStyle = '#1B3A4B';
        for (const q of [u * 0.17, u * 0.09]) {
          g.lineWidth = q;
          g.beginPath();
          g.moveTo(-u * 0.08, -u * 0.15);
          g.lineTo(u * 0.1, 0);
          g.lineTo(-u * 0.08, u * 0.15);
          g.stroke();
          g.strokeStyle = '#ffd84d';
        }
        g.restore();
      });
      g.globalAlpha = 1;
    }
    if (J.falla) {
      const [X, Y] = cen(J.falla.k),
        p = 1 + 0.12 * Math.sin(J.t * 16);
      g.strokeStyle = '#ff4d3d';
      g.lineWidth = u * 0.08;
      g.beginPath();
      g.arc(X, Y, u * 0.52 * p, 0, 7);
      g.stroke();
    }
    /* Mochi */
    {
      const a = J.de || J.p,
        q = J.s < 1 ? J.s : 1,
        su = q * q * (3 - 2 * q);
      let r = a[0] + (J.p[0] - a[0]) * su,
        c = a[1] + (J.p[1] - a[1]) * su,
        al = J.s < 1 ? Math.sin(q * Math.PI) * (challenge.long ? 0.88 : 0.42) : 0;
      if (challenge.moving && J.s === 1) c = (cen(cas(...J.p))[0] - cam.x) / u - 0.5;
      if (J.tope) {
        const z = Math.sin((J.tope[2] / 0.16) * 3.14) * 0.14;
        r += J.tope[0] * z;
        c += J.tope[1] * z;
      }
      let e = 1,
        gi = 0,
        op = 1;
      if (J.falla && !J.falla.quieto) {
        const z = Math.min(1, J.falla.t / 0.6);
        e = 1 - z * 0.9;
        gi = z * 5;
        op = 1 - z * z;
      }
      const X = cam.x + (c + 0.5) * u,
        Y = cam.y + (r + 0.62) * u;
      if (J.modo === 'gana') al = Math.abs(Math.sin(J.t * 6.5)) * 0.45;
      g.fillStyle = `rgba(10,25,40,${0.3 * op})`;
      g.beginPath();
      g.ellipse(X, Y + u * 0.06, u * 0.24 * (1 - al * 0.6) * e, u * 0.1 * (1 - al * 0.6) * e, 0, 0, 7);
      g.fill();
      if (imM.complete && imM.width) {
        const h = u * 1.12,
          w = (h * imM.width) / imM.height,
          sq = J.sq > 0 && J.s === 1 ? (J.sq / 0.16) * 0.2 : 0,
          pr = J.s < 1 ? 0.1 : 0;
        g.save();
        g.globalAlpha = op;
        g.translate(X, Y + u * 0.1 - al * u);
        g.rotate(gi);
        g.scale((J.mira < 0 ? -1 : 1) * e * (1 + sq - pr * 0.5), e * (1 - sq + pr));
        g.drawImage(friends?.sprite() || imM, -w / 2, -h, w, h);
        g.restore();
      }
    }
    for (const p of par) {
      g.globalAlpha = Math.min(1, p.t * 3);
      g.fillStyle = p.c;
      g.beginPath();
      g.arc(cam.x + p.x * u, cam.y + p.y * u, u * 0.05, 0, 7);
      g.fill();
    }
    g.globalAlpha = 1;
    g.setTransform(1, 0, 0, 1, 0, 0);
    g.textAlign = 'center';
    g.lineJoin = 'round';
    for (const t of txt) {
      const f =
          Math.min(W * 0.17, H * 0.15) *
          t.g *
          (1 + 0.25 * Math.max(0, 1 - (1 - (t.t % 1)) * 8) * (t.t > 1 ? 1 : 0)),
        kf = J.falla ? J.falla.k : cas(...J.p),
        y = kf && cen(kf)[1] > H * 0.52 ? H * 0.27 : H * 0.76;
      g.globalAlpha = Math.min(1, t.t * 4);
      const es = (s, f, y, c) => {
        g.font = `700 ${f}px Fredoka`;
        g.lineWidth = f * 0.2;
        g.strokeStyle = '#1B3A4B';
        g.strokeText(s, W / 2, y);
        g.fillStyle = c;
        g.fillText(s, W / 2, y);
      };
      es(t.hoja ? T.quedan + ' ' + t.s : t.s, f, y, t.c || '#fff');
      if (t.b) es(t.b, Math.min(f * 0.45, W * 0.06), y + f * 0.75, '#fff');
    }
    g.globalAlpha = 1;
  }
  let hA = '';
  function pintaHud() {
    if (!N) return;
    const tot = [...N.t.join('')].filter((x) => 'HABI'.includes(x)).length,
      q = tot - faltan(),
      s = q + '|' + J.reloj.toFixed(0) + nivel;
    if (s === hA) return;
    hA = s;
    $('barra').style.width = (q / tot) * 100 + '%';
    $('mon').textContent = q + '/' + tot;
    if (!session.laps) $('lugar').textContent = T.niv + ' ' + nivel;
  }
  function final() {
    const e = J.caidas === 0 ? 3 : J.caidas <= 2 ? 2 : 1,
      ult = nivel >= AJ.niveles;
    datos.e[nivel] = Math.max(datos.e[nivel] || 0, e);
    if (nivel === datos.n && !ult) datos.n++;
    if (session.save(nivel, e, J.caidas)) return;
    const mundo = nivel % AJ.porMundo === 0;
    fuegos(mundo ? 14 : 4);
    $('fin').className = 'capa on gana' + (mundo ? ' copon' : '');
    $('ftit').textContent = mundo ? T.mundo : T.gana;
    $('fsub').textContent = T.todas;
    $('est').innerHTML = IC.e.repeat(3);
    [...$('est').children].forEach((s, i) => {
      if (i < e)
        setTimeout(
          () => {
            s.classList.add('on');
            nota(ESC[2 + i * 2], 0.35, 0.22, 'triangle');
          },
          200 + i * 300,
        );
    });
    $('sig').style.display = ult ? 'none' : '';
    $('otra').className = ult ? 'gran' : 'sec';
    $(ult ? 'otra' : 'sig').focus({ preventScroll: true });
  }
  $('pide').onclick = () => {
    J.pide = Math.min(J.pide, 0.01);
  };
  function key(k, e) {
    if (DI[k]) {
      audio();
      mueve(DI[k]);
      e.preventDefault();
    }
  }
  let to = null;
  cv.addEventListener('pointerdown', (e) => {
    if (!e.isPrimary) return;
    audio();
    to = { x: e.clientX, y: e.clientY, h: 0 };
  });
  cv.addEventListener('pointermove', (e) => {
    if (!e.isPrimary || !to) return;
    const x = e.clientX - to.x,
      y = e.clientY - to.y;
    if (Math.max(Math.abs(x), Math.abs(y)) > 30) {
      mueve(Math.abs(x) > Math.abs(y) ? [0, Math.sign(x)] : [Math.sign(y), 0]);
      to = { x: e.clientX, y: e.clientY, h: 1 };
    }
  });
  function cancelGesture() { to = null; }
  cv.addEventListener('pointercancel', cancelGesture);
  addEventListener('blur', cancelGesture);
  addEventListener('pointerup', (e) => {
    if (!e.isPrimary) return;
    if (to && !to.h && J.modo === 'juega') {
      const x = (to.x * D - cam.x) / cam.u - J.p[1] - 0.5,
        y = (to.y * D - cam.y) / cam.u - J.p[0] - 0.5;
      if (Math.max(Math.abs(x), Math.abs(y)) > 0.45)
        mueve(Math.abs(x) > Math.abs(y) ? [0, Math.sign(x)] : [Math.sign(y), 0]);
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
    portrait: MOCHI,
    get nivel() {
      return nivel;
    },
  };
};
