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
  const { dice, clear, guarda, subeNivel, parada, gana1, letreros, pintaLetreros, portrait } = friends;
  const { dif, sabor, nomS } = difficulty;
  let W,
    H,
    D,
    nivel = 1;
  function tubosConfig() {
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
        como: 'Junta cada color en su tubo',
        ayudate: 'Usa una ayuda o prueba otra vez',
        regalo: '¡Una ayuda más!',
        masayu: '+1 de cada ayuda',
        ya: '¡Ayuda!',
        atras: 'Atrás',
        tubo: 'Otro tubo',
        pista: 'Pista',
        trancado: '¡Ya no hay jugadas!',
        regresa: '¡Mejor da un paso atrás!',
        abrio: '¡Se abrió!',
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
        como: 'Put each color in its own tube',
        ayudate: 'Use a helper or try again',
        regalo: 'One more helper!',
        masayu: '+1 of each helper',
        ya: 'Help!',
        atras: 'Undo',
        tubo: 'Extra tube',
        pista: 'Hint',
        trancado: 'No moves left!',
        regresa: 'Better take a step back!',
        abrio: 'Unlocked!',
      },
    }[LANG];
    const AJ = {
      porMundo: 4,
      get niveles() {
        return Math.ceil((datos.n + 80) / 20) * 20;
      },
      paradaCada: 5,
    };
    const SAB = [
        [3, '¡Un color más!', 'One more color!', { mas: 1 }],
        [4, '¡Bolitas sorpresa!', 'Mystery balls!', { oc: 1 }],
        [8, '¡Tubo con candado!', 'Locked tube!', { ll: 1 }],
        [9, '¡Tubos altos!', 'Tall tubes!', { cap: 5 }],
        [11, '¡Solo un tubo vacío!', 'Only one empty tube!', { uno: 1 }],
      ],
      GRAN = { mas: 1 },
      SEM =
        '00520i13214b22f0j7l0zkv806bua00j5ry1e0l09f6c1t9yx07mdambup30ho2g4id7o9i7x00romw3zgeh3qph52q90j07adt1ge0kbf10m0od9hl1ej271e3pf95bk00m7e4aayje34w4dxg43137d77x04m6k3qep4r9r3ea7k7k67l4jqppaogn02801bbpmai4u112derpw6pr42j6ol786eu8l0idk3e103k154663dmz3qvg52j5u05pdvy23hg1fd9443nmghppfkibh5bg0dadz3o6l14s2m3f';

    return { T, AJ, SAB, GRAN, SEM };
  }
  const key = document.body.dataset.game;
  const { T, AJ, SAB, GRAN, SEM } = { tubos: tubosConfig }[key]();
  difficulty.configure(SAB, GRAN);
  const J = { modo: 'menu', t: 0, int: 0, usos: 0, atasco: 0, pasa: 0, sac: 0, pide: 0 };
  let pending = [];
  function after(fn, ms) {
    pending.push({ fn, time: ms / 1000 });
  }
  const empieza = () => scene.empieza(),
    focos = () => scene.focos(),
    pintaHud = () => scene.pintaHud();
  /* ============ LO QUE COMPARTEN LOS TRES JUEGOS DE PENSAR ============ */
  const CO = [
    ['#ffaaa0', '#ee3b42', '#a3161f'],
    ['#9ccbff', '#2f7df0', '#1a4c9c'],
    ['#b4f0a4', '#33ad4b', '#1a6a2c'],
    ['#fff3ac', '#ffcc14', '#c58a00'],
    ['#dcc2ff', '#8c4be0', '#4f1f90'],
    ['#ffd3a3', '#ff861a', '#b34e00'],
    ['#ffd0e7', '#ff70b8', '#bd2c7a'],
    ['#c8f8ff', '#25c5e6', '#0d7c9c'],
    ['#ddba98', '#8f5b33', '#523116'],
    ['#98a2c4', '#36416a', '#161c38'],
    ['#f0ffb0', '#b2dd28', '#6b8d00'],
    ['#ffffff', '#e9edf5', '#98a3b8'],
  ];
  /* ---- ayudas: se ganan jugando, nunca se compran ---- */
  datos.bo = datos.bo || { a: 2, b: 2, c: 2 };
  let DEF = [],
    hB = '';

  const SV = (p) =>
      `<svg viewBox="0 0 48 48" fill="none" stroke="#1B3A4B" stroke-width="4" stroke-linecap="round" stroke-linejoin="round">${p}</svg>`,
    OTRA = SV('<path d="M38 24a14 14 0 1 1-4.500-10.300" /><path d="M35 5v10H25"/>');
  function ayudas(d) {
    DEF = d;
    $('ayu').innerHTML =
      d
        .map((a) => `<button data-k="${a.k}" aria-label="${a.n}">${a.s}<span>${a.n}</span><b></b></button>`)
        .join('') + `<button data-k="otra" aria-label="${T.otra}">${OTRA}<span>${T.otra}</span></button>`;
    for (const b of $('ayu').children)
      b.onclick = () => {
        audio();
        usa(b.dataset.k);
        if (!TEC) cv.focus({ preventScroll: true });
      };
  }
  const cuantas = (a) => (a.q ? a.q() : datos.bo[a.k]),
    puede = (a) => J.modo === 'juega' && cuantas(a) > 0 && (!a.si || a.si());
  function pintaAyu() {
    const h =
      DEF.map((a) => cuantas(a) + (puede(a) ? 's' : 'n') + (a.va && a.va() ? 'v' : '')).join() +
      (J.atasco ? '!' : '');
    if (h === hB) return;
    hB = h;
    const c = $('ayu').children;
    DEF.forEach((a, i) => {
      c[i].lastElementChild.textContent = cuantas(a);
      c[i].className = (puede(a) ? '' : 'no') + (a.va && a.va() ? ' va' : '');
    });
    $('ayu').classList.toggle('llama', !!J.atasco);
  }
  function usa(k) {
    if (J.modo !== 'juega') return;
    if (k === 'otra') {
      J.int++;
      nota(523, 0.1, 0.15);
      empieza();
      return;
    }
    const a = DEF.find((a) => a.k === k);
    if (!puede(a)) {
      nota(196, 0.1, 0.12, 'triangle');
      return;
    }
    if (a.f() === false) return;
    if (!a.q) {
      datos.bo[k]--;
      guarda();
    }
    if (!a.libre) J.usos++;
    J.atasco = 0;
    [659, 880, 1175].forEach((f, i) => nota(f, 0.16, 0.18, 'triangle', i * 0.06));
  }
  /* se trancó: se dice por qué y se ofrecen las ayudas. Con la voz encendida, pedir «¡Ayuda!» regala una */
  function atasca(por) {
    if (J.atasco) return;
    J.atasco = 1;
    J.sac = 0.25;
    son.golpe();
    nota(392, 0.4, 0.2, 'triangle', 0.2);
    nota(311, 0.6, 0.2, 'triangle', 0.5);
    dice({ s: por, b: T.ayudate, t: 2.6, g: 0.55, c: '#ffd84d' });
    if (!session.mic && J.int > 1 && !DEF.some(puede)) {
      datos.bo[DEF.find((a) => !a.q).k]++;
      guarda();
      dice({ s: T.regalo, t: 1.6, g: 0.45, c: '#8be28a' });
    }
    if (session.mic && !J.regalo) {
      J.regalo = 1;
      J.pide = 5;
      session.oye = true;
      $('pide').classList.add('on');
    }
  }
  function pideAyu(dt) {
    if (J.pide > 0) {
      J.pide -= dt;
      const v = escucha(dt);
      if (v || J.pide <= 0) {
        J.pide = 0;
        session.oye = false;
        $('pide').classList.remove('on');
        if (v) {
          const k = DEF.find((a) => !a.q).k;
          datos.bo[k]++;
          guarda();
          dice({ s: T.regalo, t: 1.4, g: 0.6, c: '#8be28a' });
          son.turbo();
        }
      }
    } else escucha(dt);
  }
  function ganaP() {
    if (J.modo !== 'juega') return;
    const e = J.usos ? 1 : J.int ? 2 : 3;
    J.modo = 'pasa';
    J.pasa = 2.7;
    J.atasco = 0;
    J.pide = 0;
    session.oye = false;
    $('pide').classList.remove('on');
    datos.e[nivel] = Math.max(datos.e[nivel] || 0, e);
    if (nivel % AJ.paradaCada === 0 && nivel === datos.n) {
      for (const k of ['a', 'b', 'c']) datos.bo[k] = Math.min(5, datos.bo[k] + 1);
    }
    gana1(5 + e * 5);
    subeNivel();
  }
  function sigueP(dt) {
    if ((J.pasa -= dt) > 0) return;
    nivel++;
    J.int = 0;
    empieza();
    dice({ s: T.niv + ' ' + nivel, b: nomS(nivel), t: 1.3, g: 0.8 });
    if ((nivel - 1) % AJ.paradaCada === 0) {
      J.modo = 'parada';
      clear();
      parada();
      $('fsub').textContent += ' · ' + T.masayu;
    }
  }
  function cierra() {
    session.oye = false;
    document.body.classList.remove('menu');
    for (const i of ['menu', 'fin', 'pide', 'ropa']) $(i).classList.remove('on');
    hA = hB = '';
    pintaHud();
    cv.focus({ preventScroll: true });
  }
  function arrancaP(n) {
    session.reset();
    nivel = n;
    Object.assign(J, { modo: 'juega', int: 0, pasa: 0, sac: 0, pide: 0 });
    clear();
    empieza();
    dice({ s: T.niv + ' ' + n, b: n < 3 ? T.como : nomS(n), t: n < 3 ? 2.4 : 1.3, g: 0.8 });
    cierra();
  }
  let hA = '';
  function hud(p) {
    const s = (p | 0) + '|' + datos.s + nivel;
    pintaAyu();
    if (s === hA) return;
    hA = s;
    $('barra').style.width = p + '%';
    $('mon').textContent = datos.s;
    $('lugar').textContent = nivel;
    $('luego').textContent = nivel + 1;
  }
  /* ---- semillas medidas: 300 niveles escogidos por lo difíciles que salieron. Después siguen sin fin ---- */
  const semilla = (s, n, crea) => {
    let i = n <= s.length ? parseInt(s[n - 1], 36) : 0,
      L = null;
    for (let q = 0; q < 30 && !L; q++) L = crea(n, i + q);
    return L;
  };
  /* ---- control y teclado: las flechas buscan lo más cercano en esa dirección ---- */
  let TEC = 0,
    cur = null;
  addEventListener(
    'pointerdown',
    () => {
      TEC = 0;
    },
    true,
  );
  function tecla(k) {
    TEC = 1;
    const c = [...$('ayu').children],
      ac = c.indexOf(document.activeElement);
    if (ac >= 0) {
      if (k === 'ArrowLeft' || k === 'ArrowRight') {
        c[(ac + (k === 'ArrowRight' ? 1 : -1) + c.length) % c.length].focus();
        return true;
      }
      if (k === 'ArrowUp' || k === 'ArrowDown') {
        cv.focus({ preventScroll: true });
        return true;
      }
      return false;
    }
    if (J.modo !== 'juega') return;
    const f = focos();
    if (!f.length) return;
    let a = f.find((q) => q.id === cur);
    if (!a) {
      const b = f[0];
      cur = b.id;
      if (k !== 'Enter' && k !== ' ') return true;
      a = b;
    }
    if (k === 'Enter' || k === ' ') {
      a.f();
      return true;
    }
    const d = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1] }[k];
    if (!d) return;
    let m = 1e9,
      r = null;
    for (const q of f) {
      if (q === a) continue;
      const x = q.x - a.x,
        y = q.y - a.y,
        p = x * d[0] + y * d[1],
        l = Math.abs(x * d[1] - y * d[0]);
      if (p < 4) continue;
      const s = p + l * 2.2;
      if (s < m) {
        m = s;
        r = q;
      }
    }
    if (r) {
      cur = r.id;
      nota(660, 0.06, 0.08);
    } else if (k === 'ArrowDown') c[0].focus();
    return true;
  }
  function aro() {
    if (!TEC || J.modo !== 'juega' || document.activeElement !== cv) return;
    const a = focos().find((q) => q.id === cur);
    if (!a) return;
    g.strokeStyle = '#FFD23F';
    g.lineWidth = 6 * D;
    g.globalAlpha = 0.7 + 0.3 * Math.sin(J.t * 8);
    g.beginPath();
    g.arc(a.x, a.y, a.r, 0, 7);
    g.stroke();
    g.globalAlpha = 1;
  }
  cv.addEventListener('pointerdown', (e) => {
    if (J.modo !== 'juega') return;
    audio();
    const x = e.clientX * D,
      y = e.clientY * D;
    let m = 1e9,
      r = null;
    for (const q of focos()) {
      const d = Math.hypot(q.x - x, q.y - y);
      if (q.en ? q.en(x, y) : d < q.r * 1.25) {
        const s = q.en ? d * 0.1 : d;
        if (s < m) {
          m = s;
          r = q;
        }
      }
    }
    if (r) {
      cur = r.id;
      r.f();
    }
  });
  /* ---- paisaje y chispas ---- */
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
  const sua = (t) => (t < 0 ? 0 : t > 1 ? 1 : t * t * (3 - 2 * t));

  function tubos() {
    /* ============ TUBOS: reglas puras. Un tubo es una lista de colores, el último es el de arriba ============ */
    function paramA(n) {
      const d = dif(n),
        s = sabor(n);
      const cap = s.cap || 4,
        c = Math.max(2, Math.min(12, n < 3 ? n + 1 : Math.round(2.2 + Math.pow(d, 0.6)) + (s.mas || 0)));
      return {
        c: s.cap ? Math.min(c, 9) : s.uno ? Math.min(c, 6) : c,
        cap,
        va: n < 2 ? 1 : s.uno ? 1 : 2,
        oc: s.oc || 0,
        ll: s.ll || 0,
      };
    }
    const quepa = (a, b, cap) => b.length < cap && (!b.length || b[b.length - 1] === a[a.length - 1]);
    const grupo = (a) => {
      let k = 0;
      const c = a[a.length - 1];
      while (k < a.length && a[a.length - 1 - k] === c) k++;
      return k;
    };
    const unoA = (a, cap) => a.length === cap && a.every((v) => v === a[0]);
    const finA = (t, cap) => t.every((a) => !a.length || unoA(a, cap));
    /* un tubo con candado no recibe ni da hasta que se completa el primer color */
    const cerrado = (t, i, p) => p.ll && i === t.length - 1 && !t.some((a, j) => j !== i && unoA(a, p.cap));
    function jugA(t, p) {
      const r = [];
      for (let i = 0; i < t.length; i++) {
        const a = t[i];
        if (!a.length || unoA(a, p.cap) || cerrado(t, i, p)) continue;
        const g = grupo(a),
          solo = g === a.length;
        let v = false;
        for (let j = 0; j < t.length; j++) {
          if (i === j || cerrado(t, j, p)) continue;
          const b = t[j];
          if (!quepa(a, b, p.cap)) continue;
          if (!b.length) {
            if (solo || v) continue;
            v = true;
          }
          r.push([i, j]);
        }
      }
      return r;
    }
    function echaA(t, i, j, cap) {
      const u = t.map((a) => a);
      const a = (u[i] = [...u[i]]),
        b = (u[j] = [...u[j]]);
      let k = Math.min(grupo(a), cap - b.length);
      const m = k;
      while (k--) b.push(a.pop());
      return [u, m];
    }
    /* busca una solución; primero prueba lo que junta colores */
    function resA(t0, p, max = 40000) {
      const v = new Set(),
        pa = [];
      let c = 0;
      const dfs = (t) => {
        if (finA(t, p.cap)) return true;
        if (c++ > max) return false;
        const h = t
          .map((a) => a.join())
          .sort()
          .join('|');
        if (v.has(h)) return false;
        v.add(h);
        const m = jugA(t, p)
          .map(([i, j]) => {
            const a = t[i],
              b = t[j],
              g = grupo(a),
              q = Math.min(g, p.cap - b.length);
            return [i, j, (b.length ? 10 + b.length : 0) + (q === g ? 4 : -6) + (g === a.length ? 5 : 0)];
          })
          .sort((x, y) => y[2] - x[2]);
        for (const [i, j] of m) {
          const [u] = echaA(t, i, j, p.cap);
          pa.push([i, j]);
          if (dfs(u)) return true;
          pa.pop();
          if (c > max) return false;
        }
        return false;
      };
      return dfs(t0) ? pa : null;
    }
    function creaA(n, sem = 0) {
      const p = paramA(n);
      for (let q = 0; q < 40; q++) {
        const R = azar(n * 9173 + sem * 131 + q * 17 + 5),
          b = [];
        for (let i = 0; i < p.c; i++) for (let k = 0; k < p.cap; k++) b.push(i);
        for (let i = b.length - 1; i > 0; i--) {
          const j = (R() * (i + 1)) | 0;
          [b[i], b[j]] = [b[j], b[i]];
        }
        const t = [];
        for (let i = 0; i < p.c; i++) t.push(b.slice(i * p.cap, (i + 1) * p.cap));
        if (t.some((a) => unoA(a, p.cap))) continue;
        for (let i = 0; i < p.va; i++) t.push([]);
        const sol = resA(t, p, n > 100 ? 15000 : 40000);
        if (sol) return { ...p, n, t, sol };
      }
      return null;
    }

    /* cada color lleva también una marca, para quien no distingue bien los colores */
    const MAR = [
      'M45 27c-9-12-26-2-17 13 4 7 11 12 17 17 6-5 13-10 17-17 9-15-8-25-17-13z',
      'M45 22c8 11 15 18 15 27a15 15 0 0 1-30 0c0-9 7-16 15-27z',
      'M24 62c-2-26 12-40 42-40 0 28-14 42-34 38 6-12 14-20 24-26-14 4-24 14-28 28z',
      'M45 20l7 16 17 2-13 12 4 17-15-9-15 9 4-17-13-12 17-2z',
      'M52 20a26 26 0 1 0 16 38c-20 4-32-18-16-38z',
      'M45 31a14 14 0 1 1 0 28 14 14 0 0 1 0-28zM42 18h6v9h-6zM42 63h6v9h-6zM18 42h9v6h-9zM63 42h9v6h-9z',
      'M45 38c-4-18 14-18 10-3 16-7 17 13 2 11 8 14-11 18-12 4-4 14-22 6-11-5-16-1-10-19 3-11-3-4 3-2 8 4z',
      'M20 34c8-9 14 9 25 0s16 6 25-2v9c-9 8-15-6-25 2s-17-7-25 0zM20 52c8-9 14 9 25 0s16 6 25-2v9c-9 8-15-6-25 2s-17-7-25 0z',
      'M28 28h34v34H28z',
      'M50 18L28 50h14l-6 24 26-34H46z',
      'M45 20l24 42H21z',
      'M39 22h12v17h17v12H51v17H39V51H22V39h17z',
    ];
    CO.forEach((c, i) =>
      sp('t' + i, 90, 90, (x) => {
        x.fillStyle = '#00000026';
        x.beginPath();
        x.ellipse(45, 82, 26, 6, 0, 0, 7);
        x.fill();
        bola(x, 45, 45, 42, ...c);
        x.globalAlpha = 0.5;
        x.fillStyle = i === 11 || i === 3 || i === 10 ? c[2] : '#fff';
        x.save();
        x.translate(45, 47);
        x.scale(0.72, 0.72);
        x.translate(-45, -45);
        x.fill(new Path2D(MAR[i]));
        x.restore();
        x.globalAlpha = 1;
        x.fillStyle = '#ffffffa0';
        x.beginPath();
        x.ellipse(30, 22, 13, 7, -0.6, 0, 7);
        x.fill();
      }),
    );
    sp('tq', 90, 90, (x) => {
      bola(x, 45, 45, 42, '#dfe5ee', '#8b97ab', '#525e74');
      x.fillStyle = '#fff';
      x.font = '700 54px Fredoka';
      x.textAlign = 'center';
      x.textBaseline = 'middle';
      x.fillText('?', 45, 49);
    });
    sp('tapon', 110, 60, (x) => {
      x.fillStyle = '#a86a2c';
      rr(x, 12, 10, 86, 46, 14);
      x.fill();
      x.fillStyle = gr(x, 0, 6, 0, 50, '#f6cf96', '#cf9350');
      rr(x, 12, 5, 86, 42, 14);
      x.fill();
      x.fillStyle = '#ffffff60';
      rr(x, 20, 10, 70, 8, 4);
      x.fill();
    });
    /* ============ JUEGO ============ */
    let L = null,
      B = [],
      hist = [],
      vu = [],
      lug = [],
      U = 40,
      pis = null;
    const col = () => B.map((a) => a.map((b) => b.c));
    const revela = () => {
      for (const a of B)
        if (a.length && a[a.length - 1].o) {
          a[a.length - 1].o = 0;
          a[a.length - 1].re = 0.3;
        }
    };
    function empieza() {
      pending = [];
      L = semilla(SEM, nivel, creaA);
      B = L.t.map((a) => a.map((c, i) => ({ c, o: L.oc && i < a.length - 1 ? 1 : 0 })));
      hist = [];
      vu = [];
      pis = null;
      Object.assign(J, {
        modo: 'juega',
        sel: -1,
        usos: 0,
        atasco: 0,
        des: 5,
        ex: 0,
        hechos: B.map(() => 0),
        entra: 0.5,
        regalo: J.regalo && J.int ? 1 : 0,
        ab: 0,
      });
      revela();
      for (const a of B) for (const b of a) b.re = 0;
      talla();
    }

    /* el candado siempre está en el último tubo de los que trae el nivel; el tubo extra va aparte */
    const cerr = (i) =>
      L.ll &&
      i === L.t.length - 1 &&
      !B.some(
        (a, j) =>
          j !== i &&
          unoA(
            a.map((b) => b.c),
            L.cap,
          ),
      );
    const gV = (a) => {
      let k = 0;
      const c = a[a.length - 1];
      while (k < a.length && a[a.length - 1 - k].c === c.c && !a[a.length - 1 - k].o) k++;
      return k;
    };
    const entraEn = (i, j) =>
      i !== j &&
      !cerr(i) &&
      !cerr(j) &&
      B[i].length &&
      B[j].length < L.cap &&
      (!B[j].length || B[j][B[j].length - 1].c === B[i][B[i].length - 1].c);
    function foto() {
      hist.push(B.map((a) => a.map((b) => ({ c: b.c, o: b.o }))));
      if (hist.length > 40) hist.shift();
    }
    function echa(i, j) {
      foto();
      const a = B[i],
        b = B[j];
      let k = 0;
      while (k < a.length && a[a.length - 1 - k].c === a[a.length - 1].c) k++;
      k = Math.min(k, L.cap - b.length);
      let q = 0;
      const de = a.length;
      while (k--) {
        const v = a.pop();
        b.push(v);
        vu.push({ b: v, i, j, y0: de - 1 - q, y1: b.length - 1, t: -q * 0.06 });
        v.vu = 1;
        q++;
      }
      J.sel = -1;
      J.atasco = 0;
      revela();
      if (
        unoA(
          b.map((v) => v.c),
          L.cap,
        )
      ) {
        J.cae = J.cae || [];
        const ab = L.ll && !J.ab;
        after(
          () => {
            if (B[j] !== b || J.modo === 'menu') return;
            b.lis = 1;
            const p = lug[j];
            chispa(p.x, p.y - U * L.cap * 0.9, CO[b[0].c], 26);
            [523, 659, 784, 1047].forEach((f, i) => nota(f, 0.2, 0.17, 'triangle', i * 0.06));
            gana1(2);
            if (ab && J.modo === 'juega') {
              J.ab = 1;
              dice({ s: T.abrio, t: 1.2, g: 0.55, c: '#ffd84d' });
              nota(988, 0.3, 0.2, 'square', 0.25);
            }
          },
          330 + q * 50,
        );
      }
      if (finA(col(), L.cap))
        after(
          () => {
            if (finA(col(), L.cap)) ganaP();
          },
          620 + q * 50,
        );
      else if (!jugadas().length)
        after(() => {
          if (J.modo === 'juega' && !jugadas().length && !finA(col(), L.cap)) atasca(T.trancado);
        }, 700);
    }
    const jugadas = () => {
      const r = [];
      for (let i = 0; i < B.length; i++)
        if (
          B[i].length &&
          !unoA(
            B[i].map((b) => b.c),
            L.cap,
          )
        )
          for (let j = 0; j < B.length; j++)
            if (entraEn(i, j) && (B[j].length || gV(B[i]) < B[i].length)) r.push([i, j]);
      return r;
    };
    function tocaT(i) {
      if (J.modo !== 'juega' || J.entra > 0) return;
      pis = null;
      const s = J.sel;
      if (s === i) {
        J.sel = -1;
        nota(330, 0.08, 0.1);
        return;
      }
      if (s >= 0 && entraEn(s, i)) {
        nota(440, 0.1, 0.14, 'sine', 0, session.mas, 660);
        echa(s, i);
        return;
      }
      if (cerr(i)) {
        nota(196, 0.12, 0.14, 'triangle');
        J.mal = 0.3;
        J.malo = i;
        J.sel = -1;
        return;
      }
      if (
        !B[i].length ||
        unoA(
          B[i].map((b) => b.c),
          L.cap,
        )
      ) {
        nota(220, 0.08, 0.1, 'triangle');
        if (s >= 0) {
          J.mal = 0.3;
          J.malo = i;
        }
        J.sel = -1;
        return;
      }
      if (s >= 0) {
        J.mal = 0.25;
        J.malo = i;
      }
      J.sel = i;
      nota(587, 0.09, 0.14);
    }
    function atras() {
      const h = hist.pop();
      B = h.map((a) => a.map((b) => ({ ...b })));
      vu = [];
      J.sel = -1;
      J.des--;
      B.forEach(
        (a) =>
          (a.lis = unoA(
            a.map((b) => b.c),
            L.cap,
          )),
      );
      talla();
    }
    function masTubo() {
      B.push([]);
      J.ex = 1;
      hist = [];
      talla();
    }
    /* la pista se calcula en el momento. Si desde aquí ya no se puede, lo dice y no se gasta */
    function daPista() {
      const t = col(),
        p = { ...L };
      let r = resA(t, { ...p, ll: 0 }, 12000);
      if (!r) {
        dice({ s: T.regresa, t: 1.8, g: 0.5, c: '#ffd84d' });
        return false;
      }
      const [i, j] = r[0];
      if (!entraEn(i, j)) {
        const q = jugadas();
        if (!q.length) return false;
        pis = q[0];
      } else pis = [i, j];
      J.sel = -1;
    }
    ayudas([
      {
        k: 'z',
        n: T.atras,
        s: SV('<path d="M18 12 7 22l11 10"/><path d="M8 22h20a11 11 0 0 1 0 22h-8"/>'),
        q: () => J.des,
        si: () => hist.length > 0 && !vu.length,
        f: atras,
        libre: 1,
      },
      {
        k: 'a',
        n: T.tubo,
        s: SV('<path d="M14 6h20M17 6v28a7 7 0 0 0 14 0V6"/><path d="M39 28v12M33 34h12" stroke="#33ad4b"/>'),
        si: () => !J.ex,
        f: masTubo,
      },
      {
        k: 'b',
        n: T.pista,
        s: SV(
          '<path d="M24 5a13 13 0 0 1 8 23c-2 2-2 4-2 6H18c0-2 0-4-2-6a13 13 0 0 1 8-23z" fill="#FFE08A"/><path d="M19 41h10"/>',
        ),
        f: daPista,
      },
    ]);
    function actualiza(dt) {
      J.t += dt;
      musica();
      letreros(dt);
      J.sac = Math.max(0, J.sac - dt);
      J.mal = Math.max(0, J.mal - dt);
      J.entra = Math.max(0, (J.entra || 0) - dt);
      pideAyu(dt);
      for (const v of vu) {
        v.t += dt;
        if (v.t >= 0.36 && v.b.vu) {
          v.b.vu = 0;
          v.b.bo = 0.22;
          nota(ESC[Math.min(9, v.y1 * 2)] * 0.75, 0.12, 0.13, 'triangle');
        }
      }
      vu = vu.filter((v) => v.t < 0.36);
      for (const a of B)
        for (const b of a) {
          if (b.bo > 0) b.bo -= dt;
          if (b.re > 0) b.re -= dt;
        }
      if (J.modo === 'pasa') sigueP(dt);
      pintaHud();
    }
    /* ============ PINTAR ============ */
    function talla() {
      D = Math.min(devicePixelRatio || 1, 2);
      W = cv.width = (innerWidth * D) | 0;
      H = cv.height = (innerHeight * D) | 0;
      if (!L) return;
      const pe = innerWidth < 700,
        ar = (pe ? 118 : 78) * D,
        ab = (pe ? 104 : 112) * D,
        m = B.length,
        alto = H - ar - ab,
        an = Math.min(W - 16 * D, 1180 * D);
      let me = 0;
      for (let f = 1; f <= 3; f++) {
        const c = Math.ceil(m / f),
          u = Math.min(an / (c * 1.3), alto / (f * (L.cap + 1.65)), 104 * D);
        if (u > me) {
          me = u;
          J.fi = f;
        }
      }
      U = me;
      const c = Math.ceil(m / J.fi);
      lug = B.map((_, i) => {
        const f = (i / c) | 0,
          en = Math.min(c, m - f * c),
          hf = alto / J.fi;
        return {
          x: W / 2 + ((i % c) - (en - 1) / 2) * Math.min(U * 1.48, an / en),
          y: ar + hf * (f + 0.5) + (U * (L.cap + 0.3)) / 2 + U * 0.3,
        };
      });
    }
    const focos = () =>
      lug.map((p, i) => ({
        id: i,
        x: p.x,
        y: p.y - U * L.cap * 0.5,
        r: U * L.cap * 0.62,
        en: (x, y) => Math.abs(x - p.x) < U * 0.68 && y < p.y + U * 0.6 && y > p.y - U * (L.cap + 1.5),
        f: () => tocaT(i),
      }));
    function pinta(dt) {
      g.setTransform(1, 0, 0, 1, 0, 0);
      g.drawImage(paisaje(), 0, 0);
      const sa = calma ? 0 : J.sac * U * 0.5;
      g.translate((Math.random() - 0.5) * sa, (Math.random() - 0.5) * sa);
      const r = U / 2,
        cap = L.cap;
      const yB = (p, k) => p.y - r - k * U * 0.985,
        dib = (b, x, y, s = 1) => {
          const e = U * 0.97 * s,
            q = b.bo > 0 ? Math.sin((b.bo / 0.22) * Math.PI) * 0.14 : 0;
          if (b.re > 0) chis(b, x, y);
          g.drawImage(
            S[b.o ? 'tq' : 't' + b.c],
            x - (e / 2) * (1 + q),
            y - (e / 2) * (1 - q) + q * r,
            e * (1 + q),
            e * (1 - q),
          );
        },
        chis = (b, x, y) => {
          g.globalAlpha = (b.re / 0.3) * 0.8;
          g.fillStyle = '#fff';
          g.beginPath();
          g.arc(x, y, r * (1.5 - b.re), 0, 7);
          g.fill();
          g.globalAlpha = 1;
        };
      B.forEach((a, i) => {
        const p = lug[i],
          ce = cerr(i),
          z = J.entra > 0 ? Math.max(0, J.entra - 0.1 - (i % 7) * 0.03) * 900 * D : 0,
          tx = J.mal > 0 && J.malo === i ? Math.sin(J.t * 70) * U * 0.07 : 0,
          x = p.x + tx,
          y = p.y - z,
          an = U * 1.12,
          al = U * (cap + 0.3),
          se = J.sel === i;
        g.fillStyle = '#1b3a4b2e';
        g.beginPath();
        g.ellipse(x, y + r * 0.25, an * 0.52, r * 0.24, 0, 0, 7);
        g.fill();
        g.beginPath();
        g.moveTo(x - an / 2, y - al);
        g.lineTo(x - an / 2, y - an / 2);
        g.arc(x, y - an / 2, an / 2, Math.PI, 0, true);
        g.lineTo(x + an / 2, y - al);
        g.closePath();
        g.fillStyle = se ? '#fffbe0c8' : i >= L.t.length ? '#d9ffd9a0' : '#ffffff8c';
        g.fill();
        const k = se ? gV(a) : 0;
        a.forEach((b, q) => {
          if (b.vu) return;
          let yy = yB({ y: y - U * 0.06 }, q);
          if (se && q >= a.length - k) yy -= U * (cap - a.length + 0.95) + Math.sin(J.t * 7) * U * 0.06;
          dib(b, x, yy);
        });
        g.lineWidth = U * 0.075;
        g.strokeStyle = se ? '#FFD23F' : '#ffffffee';
        g.beginPath();
        g.moveTo(x - an / 2, y - al);
        g.lineTo(x - an / 2, y - an / 2);
        g.arc(x, y - an / 2, an / 2, Math.PI, 0, true);
        g.lineTo(x + an / 2, y - al);
        g.stroke();
        g.lineWidth = U * 0.16;
        g.lineCap = 'round';
        g.beginPath();
        g.moveTo(x - an * 0.58, y - al);
        g.lineTo(x + an * 0.58, y - al);
        g.stroke();
        g.strokeStyle = '#ffffff70';
        g.lineWidth = U * 0.07;
        g.beginPath();
        g.moveTo(x - an * 0.36, y - al * 0.86);
        g.lineTo(x - an * 0.36, y - al * 0.3);
        g.stroke();
        if (a.lis) {
          g.drawImage(S.tapon, x - U * 0.62, y - al - U * 0.42, U * 1.24, U * 0.68);
          g.drawImage(
            S.estrella,
            x - U * 0.34,
            y - al - U * 0.98 + Math.sin(J.t * 4 + i) * U * 0.04,
            U * 0.68,
            U * 0.68,
          );
        }
        if (ce) {
          g.fillStyle = '#3a4660b8';
          g.beginPath();
          g.moveTo(x - an / 2, y - al);
          g.lineTo(x - an / 2, y - an / 2);
          g.arc(x, y - an / 2, an / 2, Math.PI, 0, true);
          g.lineTo(x + an / 2, y - al);
          g.fill();
          const q = U * 0.4,
            cy = y - al * 0.5;
          g.strokeStyle = '#ffe08a';
          g.lineWidth = q * 0.26;
          g.beginPath();
          g.arc(x, cy - q * 0.35, q * 0.5, Math.PI, 0);
          g.stroke();
          g.fillStyle = '#ffd23f';
          g.beginPath();
          rr(g, x - q * 0.85, cy - q * 0.35, q * 1.7, q * 1.4, q * 0.3);
          g.fill();
          g.fillStyle = '#8a5a00';
          g.beginPath();
          g.arc(x, cy + q * 0.25, q * 0.22, 0, 7);
          g.fill();
        }
      });
      for (const v of vu) {
        if (!v.b.vu) continue;
        const a = lug[v.i],
          b = lug[v.j],
          t = Math.max(0, v.t) / 0.36,
          y0 = yB(a, v.y0) - U * 0.06,
          y1 = yB(b, v.y1) - U * 0.06,
          to = Math.min(a.y, b.y) - U * (cap + 0.95);
        let x, y;
        if (t < 0.25) {
          x = a.x;
          y = y0 + (to - y0) * sua(t / 0.25);
        } else if (t < 0.65) {
          const k = sua((t - 0.25) / 0.4);
          x = a.x + (b.x - a.x) * k;
          y = to - Math.sin(k * Math.PI) * U * 0.45;
        } else {
          const k = (t - 0.65) / 0.35;
          x = b.x;
          y = to + (y1 - to) * k * k;
        }
        dib(v.b, x, y);
      }
      if (pis && J.modo === 'juega') {
        const f = (i, c) => {
          const p = lug[i],
            y = p.y - U * (cap + 1) - Math.abs(Math.sin(J.t * 5)) * U * 0.3;
          g.fillStyle = c;
          g.strokeStyle = '#1B3A4B';
          g.lineWidth = U * 0.07;
          g.beginPath();
          g.moveTo(p.x, y + U * 0.5);
          g.lineTo(p.x - U * 0.38, y);
          g.lineTo(p.x - U * 0.15, y);
          g.lineTo(p.x - U * 0.15, y - U * 0.35);
          g.lineTo(p.x + U * 0.15, y - U * 0.35);
          g.lineTo(p.x + U * 0.15, y);
          g.lineTo(p.x + U * 0.38, y);
          g.closePath();
          g.fill();
          g.stroke();
        };
        f(J.sel === pis[0] ? pis[1] : pis[0], '#FFD23F');
      }
      pintaPar(dt);
      aro();
      pintaLetreros(H * 0.34);
    }
    function pintaHud() {
      if (!L) return;
      hud(
        J.modo === 'pasa'
          ? 100
          : (B.filter((a) =>
              unoA(
                a.map((b) => b.c),
                L.cap,
              ),
            ).length /
              L.c) *
              100,
      );
    }
    const PRUEBA = {
      get L() {
        return L;
      },
      get B() {
        return B;
      },
      get lug() {
        return lug;
      },
      tocaT,
      resA,
      col,
      cerr,
    };

    return { empieza, actualiza, pinta, pintaHud, talla, focos, test: PRUEBA };
  }
  const scene = { tubos }[key]();
  addEventListener('resize', scene.talla);
  scene.talla();
  return {
    T,
    AJ,
    J,
    pinta: scene.pinta,
    pintaHud,
    arranca: arrancaP,
    portrait: portrait(),
    resize: scene.talla,
    actualiza(dt) {
      for (const task of pending) task.time -= dt;
      const due = pending.filter((task) => task.time <= 0);
      pending = pending.filter((task) => task.time > 0);
      for (const task of due) task.fn();
      scene.actualiza(dt);
    },
    key(k, e) {
      if (!e.repeat && J.modo === 'juega' && tecla(k)) {
        e.preventDefault();
        audio();
      }
    },
    get nivel() {
      return nivel;
    },
    stop() {
      pending = [];
      if (J.modo === 'pasa') guarda('map', nivel + 1, 0);
      else guarda('map');
      session.oye = false;
    },
    resume() {
      J.modo = 'juega';
      dice({ s: T.niv + ' ' + nivel, b: nomS(nivel), t: 1.2, g: 0.9 });
      cv.focus({ preventScroll: true });
    },
    test: scene.test,
  };
};
