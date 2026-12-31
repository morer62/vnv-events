'use strict';
(() => {
  const config = document.body.dataset;
  const root = new URL('../', new URL(config.base, document.baseURI));
  const data = JSON.parse(config.profile);
  let LANG = document.documentElement.lang === 'en' ? 1 : 0;
  const _ = (a, b) => (LANG ? b : a),
    $ = (i) => document.getElementById(i),
    m = $('m'),
    MOCHI = config.art || config.base + 'art/wave.webp';
  const NOMBRE = [...data.name.normalize('NFC')].filter((c) => /[a-zA-ZñÑáéíóú]/.test(c)).join('');
  const G = { e: data.e, s: data.s };
  const clean = (value) =>
    String(value)
      .replaceAll('&', '&amp;')
      .replaceAll('<', '&lt;')
      .replaceAll('>', '&gt;')
      .replaceAll('"', '&quot;');
  const tell = (type, word) => parent.postMessage({ type, word }, window.origin);
  const di = (word) => tell('speak', word);
  const touch = navigator.maxTouchPoints > 0 || matchMedia('(any-pointer:fine)').matches ||
    ('ontouchstart' in window && matchMedia('(any-pointer:coarse)').matches);
  const unavailable = () =>
    pon(
      _('Para esta parte, usa la tableta o el teléfono.', 'For this part, use the tablet or phone.'),
      '',
      inicio,
    );
  let queue = Promise.resolve();
  function send(action, values = {}) {
    if (action === 'paint' && window.frameElement?.dataset.practiceQueue) {
      tell('paint', values);
      return Promise.resolve(true);
    }
    const body = new FormData();
    body.append('action', 'workshop');
    body.append('csrf', config.csrf);
    body.append('operation', action);
    for (const [key, value] of Object.entries(values)) body.append(key, value);
    const persist = async () => {
      const res = await fetch(new URL('api/mochi/play', root), {
        method: 'POST',
        body,
        credentials: 'same-origin',
        cache: 'no-store',
        keepalive: action !== 'photo' && action !== 'paint',
      });
      if (!res.ok) throw Error('Workshop');
      const result = await res.json();
      if (!result.ok) throw Error('Workshop');
      Object.assign(data, result.workshop);
      tell('activity');
      return true;
    };
    queue = queue.then(persist).catch(() => {
      aviso(_('Vuelve a intentarlo.', 'Try again.'));
      return false;
    });
    return queue;
  }
  const guarda = () => {
    $('e').innerHTML = EST + G.s;
  };
  function complete(key, label) {
    const value = G.e[key] || 0;
    if (window.frameElement?.dataset.practiceQueue) {
      tell('practice', { key, label, value: config.entry === 'numbers' ? Math.min(value, totalNiveles) : value });
    } else {
      send('practice', { key, label, value });
    }
  }
  const inicio = () => {
    queue.then(() => window.frameElement?.dispatchEvent(new Event('workshop-exit')));
  };
  let resize = null, canvasObserver = null, paintSheet = null;
  window.addEventListener('resize', () => resize?.());
  window.addEventListener('message', (event) => {
    if (event.origin !== window.origin || event.source !== parent) return;
    if (event.data?.type === 'back') $('v').click();
    if (event.data?.type === 'language' && config.entry === 'paint' && ['es', 'en'].includes(event.data.language)) {
      document.documentElement.lang = event.data.language;
      LANG = event.data.language === 'en' ? 1 : 0;
      document.title = 'Mochi · ' + _('Mi taller', 'Workshop');
      if (paintSheet && $('c')) paintLabels(paintSheet);
      else colorear();
    }
  });
  const EST =
      '<svg viewBox="0 0 24 24"><path d="M12 1.500l3.200 6.700 7.300 1-5.300 5.100 1.300 7.300L12 18l-6.500 3.600 1.300-7.300L1.500 9.200l7.300-1z" fill="#ffd23f" stroke="#d98900"/></svg>',
    I = (d) =>
      `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.600" stroke-linecap="round" stroke-linejoin="round"><path d="${d}"/></svg>`,
    FL = I('M20 12H5m6-7-7 7 7 7'),
    CAM = I('M4 8h3l2-3h6l2 3h3v11H4zM12 16.500a3.200 3.200 0 1 0 0-6.400 3.200 3.200 0 0 0 0 6.400z');
  const FIG = [
    [
      'corazón',
      'heart',
      'M50 74C18 52 8 38 12 22C16 8 38 6 50 24C62 6 84 8 88 22C92 38 82 52 50 74Z',
      '#ff9db0',
      '#f0305a',
      [
        [38, 32],
        [62, 32],
      ],
      [50, 42],
    ],
    [
      'casa',
      'house',
      'M50 6L90 40L78 40L78 74L22 74L22 40L10 40Z',
      '#ffd88a',
      '#ff8f3f',
      [
        [40, 44],
        [60, 44],
      ],
      [50, 54],
    ],
    [
      'manzana',
      'apple',
      'M50 22C52 12 58 6 66 4C66 12 60 18 54 20C70 12 86 22 84 42C82 62 68 76 58 75C52 73 48 73 42 75C32 76 18 62 16 42C14 22 32 14 50 22Z',
      '#ff9a8a',
      '#e5383b',
      [
        [40, 42],
        [60, 42],
      ],
      [50, 52],
    ],
    [
      'nube',
      'cloud',
      'M22 64C6 64 4 44 18 40C16 24 36 18 44 28C52 10 78 16 78 34C94 34 98 62 80 64Z',
      '#ffffff',
      '#8fc6ff',
      [
        [40, 44],
        [60, 44],
      ],
      [50, 52],
    ],
    [
      'pez',
      'fish',
      'M8 40C18 18 48 12 68 34L90 18C86 34 86 46 90 62L68 46C48 68 18 62 8 40Z',
      '#ffd07a',
      '#ff7b2e',
      [[27, 34]],
      [21, 46],
    ],
    [
      'luna',
      'moon',
      'M62 5C34 6 14 22 14 41C14 60 34 76 64 74C46 66 38 54 38 40C38 26 44 14 62 5Z',
      '#fff3a8',
      '#ffc21f',
      [[26, 38]],
      [28, 50],
    ],
    [
      'gato',
      'cat',
      'M20 8L38 20C46 17 54 17 62 20L80 8L82 42C82 62 68 74 50 74C32 74 18 62 18 42Z',
      '#ffd0a0',
      '#ff9f3f',
      [
        [37, 42],
        [63, 42],
      ],
      [50, 54],
    ],
    [
      'estrella',
      'star',
      'M50 4L61 29L88 31L67 48L74 75L50 60L26 75L33 48L12 31L39 29Z',
      '#fff3a8',
      '#ffb703',
      [
        [43, 38],
        [57, 38],
      ],
      [50, 47],
    ],
    [
      'corona',
      'crown',
      'M12 70L6 20L30 42L50 8L70 42L94 20L88 70Z',
      '#ffe98a',
      '#f2a900',
      [
        [38, 52],
        [62, 52],
      ],
      [50, 60],
    ],
    [
      'pato',
      'duck',
      'M22 30C18 12 40 6 46 20C50 30 44 36 48 40C60 46 72 38 90 34C90 56 78 72 50 72C28 72 18 58 24 44C26 40 26 38 22 36L6 36C6 30 12 28 22 30Z',
      '#fff08a',
      '#ffc51f',
      [[33, 22]],
      null,
    ],
    [
      'carro',
      'car',
      'M6 57C6 44 14 40 24 38C32 22 40 16 56 16C70 16 76 26 80 38C92 40 95 46 95 57L86 57C86 70 66 70 66 57L36 57C36 70 16 70 16 57Z',
      '#ff9a8a',
      '#e5383b',
      [
        [40, 42],
        [62, 42],
      ],
      [51, 50],
    ],
    [
      'conejo',
      'bunny',
      'M34 34C24 14 26 2 34 3C42 4 46 18 46 28L54 28C54 18 58 4 66 3C74 2 76 14 66 34C78 42 80 54 74 64C66 76 34 76 26 64C20 54 22 42 34 34Z',
      '#ffffff',
      '#b9d4ff',
      [
        [40, 48],
        [60, 48],
      ],
      [50, 58],
    ],
    [
      'barco',
      'boat',
      'M8 52L44 52L44 47L16 44C30 34 40 20 44 4L50 4C54 22 66 36 84 44L50 47L50 52L92 52C88 66 80 74 72 75L28 75C18 74 12 66 8 52Z',
      '#9ff0ff',
      '#2a9fd8',
      [
        [40, 61],
        [60, 61],
      ],
      [50, 67],
    ],
    [
      'árbol',
      'tree',
      'M42 76L44 56C26 60 12 50 16 36C10 22 26 12 36 14C44 2 64 4 68 14C82 14 90 28 84 38C86 52 72 60 56 56L58 76Z',
      '#b9f5a0',
      '#3aa655',
      [
        [40, 32],
        [60, 32],
      ],
      [50, 42],
    ],
    [
      'ballena',
      'whale',
      'M8 46C8 24 30 16 52 18C70 20 76 34 80 40C84 34 84 26 78 18C86 18 90 22 91 28C94 22 97 20 99 20C99 34 94 44 88 50C84 66 66 72 44 72C22 72 8 64 8 46Z',
      '#b5e4ff',
      '#3b86f0',
      [[26, 42]],
      [20, 54],
    ],
    [
      'mariposa',
      'butterfly',
      'M50 28C58 8 84 4 90 16C95 30 80 42 66 42C82 46 84 64 74 71C62 76 54 62 50 50C46 62 38 76 26 71C16 64 18 46 34 42C20 42 5 30 10 16C16 4 42 8 50 28Z',
      '#ffc4f2',
      '#b04be0',
      [
        [30, 24],
        [70, 24],
      ],
      null,
    ],
    [
      'cohete',
      'rocket',
      'M50 3C64 14 68 30 66 50L80 64L80 74L62 66L38 66L20 74L20 64L34 50C32 30 36 14 50 3Z',
      '#ffffff',
      '#9775ee',
      [
        [44, 34],
        [56, 34],
      ],
      [50, 43],
    ],
    [
      'dinosaurio',
      'dinosaur',
      'M6 62C14 60 20 54 24 46C30 34 42 30 52 32C58 32 58 24 58 18C58 8 66 4 78 6C90 8 94 14 92 22L76 26C74 38 78 48 72 56L74 75L62 75L60 64L42 64L42 75L30 75L28 62C20 68 12 68 6 62Z',
      '#c8f7a0',
      '#35b06a',
      [[74, 13]],
      [84, 19],
    ],
  ];
  const fig = (i, cara = 1) => {
    const f = FIG[i];
    return `<svg class="f" viewBox="-2 0 104 80" aria-hidden="true"><path d="${f[2]}" fill="${f[4]}" stroke="#1B3A4B" stroke-width="2.600" stroke-linejoin="round"/>${cara ? f[5].map(([x, y]) => `<ellipse cx="${x}" cy="${y}" rx="3.200" ry="4.200" fill="#1b2433"/><circle cx="${x - 1}" cy="${y - 1.5}" r="1.200" fill="#fff"/>`).join('') + (f[6] ? `<path d="M${f[6][0] - 4} ${f[6][1]}a4 4 0 0 0 8 0z" fill="#7c1f2d"/>` : '') : ''}</svg>`;
  };
  let A = null;
  const audio = () => {
    try {
      A = A || new (window.AudioContext || webkitAudioContext)();
      if (A.state === 'suspended') A.resume();
    } catch (e) {}
  };
  addEventListener('pointerdown', audio, true);
  addEventListener('keydown', audio, true);
  const nota = (f, d = 0.16, v = 0.16, t = 0, ty = 'triangle') => {
      if (!A) return;
      const o = A.createOscillator(),
        g = A.createGain(),
        x = A.currentTime + t;
      o.type = ty;
      o.frequency.value = f;
      g.gain.setValueAtTime(0, x);
      g.gain.linearRampToValueAtTime((v * data.volume) / 100, x + 0.01);
      g.gain.exponentialRampToValueAtTime(0.0001, x + d);
      o.connect(g).connect(A.destination);
      o.start(x);
      o.stop(x + d + 0.02);
    },
    bien = () => [523, 659, 784].forEach((f, i) => nota(f, 0.22, 0.15, i * 0.07)),
    fiesta = () => [523, 659, 784, 1047, 1319].forEach((f, i) => nota(f, 0.35, 0.16, i * 0.09)),
    casi = () => nota(220, 0.2, 0.1);
  let atras = null,
    reloj = [],
    cuadro = 0;
  const luego = (f, t) => reloj.push(setTimeout(f, t));
  function pon(t, h, at, fijo) {
    reloj.forEach(clearTimeout);
    reloj = [];
    cancelAnimationFrame(cuadro);
    resize = null;
    canvasObserver?.disconnect();
    canvasObserver = null;
    $('t').textContent = t;
    paintSheet = null;
    m.innerHTML = h;
    atras = at;
    m.className = /class="(bolas|fich|preg)"/.test(h) && !fijo ? 'cen' : '';
    document.body.classList.toggle('fijo', !!fijo);
    $('v').innerHTML =
      FL +
      (at === inicio || !at ? _(at ? 'Taller' : 'Inicio', at ? 'Workshop' : 'Home') : _('Volver', 'Back'));
    if (!fijo) scrollTo(0, 0);
    requestAnimationFrame(() => m.querySelector('button:not(:disabled)')?.focus({ preventScroll: true }));
  }
  $('v').onclick = () => {
    const dialog = document.querySelector('.bien');
    if (dialog) {
      dialog.remove();
      if (config.entry === 'numbers') numeros();
    } else if (atras) atras();
    else aviso(_('Aquí vuelve al inicio del niño', 'This goes back to the child’s home'));
  };
  addEventListener('keydown', (e) => {
    if (e.key === 'OK') {
      e.preventDefault();
      document.activeElement.click();
    }
    if (e.key === 'Escape') $('v').click();
    const d = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[e.key];
    if (d && e.target.type !== 'file') {
      const b = [...document.querySelectorAll('.bien button')],
        c = b.length ? b : [...document.querySelectorAll('main button:not(:disabled)'), $('v')];
      c[(c.indexOf(document.activeElement) + d + c.length) % c.length]?.focus();
      e.preventDefault();
    }
  });
  const aviso = (s) => {
    document.querySelector('.aviso')?.remove();
    const d = document.createElement('div');
    d.className = 'aviso';
    d.setAttribute('role', 'status');
    d.textContent = s;
    document.body.append(d);
    setTimeout(() => d.remove(), 2600);
  };
  const on = (s, f) => m.querySelectorAll(s).forEach((b, i) => (b.onclick = () => f(b, i)));
  function premio(t, p, bs, n = 1) {
    G.s += n;
    guarda();
    fiesta();
    const d = document.createElement('div');
    d.className = 'bien';
    d.innerHTML = `<div role="dialog" aria-label="${t}"><div class="f3">${EST.repeat(Math.min(3, n))}</div><h2>${t}</h2><p>${p}</p><div class="bt">${bs.map((b, i) => `<button class="${i ? 'sec' : 'gran'}">${b[0]}</button>`).join('')}</div></div>`;
    document.body.append(d);
    d.querySelectorAll('button').forEach(
      (b, i) =>
        (b.onclick = () => {
          d.remove();
          bs[i][1]();
        }),
    );
    d.querySelector('button').focus();
  }
  /* ---------- INICIO DEL TALLER ---------- */
  const DIB = {
    col: '<svg viewBox="0 0 100 100"><path d="M20 74c-8-20 6-48 34-50 26-2 36 18 30 32-5 11-18 4-24 10-7 7 4 14-6 20-10 5-28 2-34-12z" fill="#ffe0b0" stroke="#1B3A4B" stroke-width="4"/><circle cx="38" cy="48" r="7" fill="#e5533d"/><circle cx="55" cy="38" r="7" fill="#ffc21f"/><circle cx="71" cy="46" r="7" fill="#3b86f0"/><circle cx="36" cy="67" r="7" fill="#5fb86a"/></svg>',
    esc: '<svg viewBox="0 0 100 100"><path d="M6 30h88M6 74h88" stroke="#8fc6ff" stroke-width="3"/><path d="M6 52h88" stroke="#ff9db0" stroke-width="3" stroke-dasharray="7 6"/><g fill="none" stroke="#1B3A4B" stroke-width="7" stroke-linecap="round" stroke-linejoin="round"><path d="M14 74 30 30 46 74M20 60h20M78 58c-7-9-22-6-22 6s15 15 22 6M80 52v22"/></g></svg>',
    num: '<svg viewBox="0 0 100 100"><g fill="none" stroke-width="9" stroke-linecap="round" stroke-linejoin="round"><path d="M14 30l10-9v40" stroke="#e5533d"/><path d="M42 30c2-13 24-12 22 3-1 10-13 17-21 28h23" stroke="#3b86f0"/><path d="M76 24c8-7 20-3 17 7-2 6-7 7-10 7 14 0 13 19 0 20-6 0-9-3-10-7" stroke="#2f9e66"/></g><g fill="#ffc21f" stroke="#1B3A4B" stroke-width="2.500"><circle cx="20" cy="82" r="7"/><circle cx="44" cy="82" r="7"/><circle cx="60" cy="82" r="7"/><circle cx="80" cy="82" r="7"/></g></svg>',
  };
  const ESCENA = {
    frasco:
      '<path d="M34 24h32v10c8 4 10 10 10 18v30c0 8-4 12-12 12H36c-8 0-12-4-12-12V52c0-8 2-14 10-18z" fill="#dff4ff" stroke="#1B3A4B" stroke-width="3"/><path d="M27 66c14-6 32 6 46 0v17c0 5-3 8-9 8H36c-6 0-9-3-9-8z" fill="#fff" stroke="#c9dbe4" stroke-width="2"/><path d="M50 74c0-20-2-38 0-58" stroke="#3aa655" stroke-width="4" fill="none"/><path d="M50 28c-14 2-20-6-20-14 12-2 20 4 20 14zM50 22c12 0 18-6 18-14-11 0-18 5-18 14z" fill="#5fcf74" stroke="#1B3A4B" stroke-width="2.500"/><ellipse cx="50" cy="75" rx="8" ry="5.500" fill="#a5673f" stroke="#1B3A4B" stroke-width="2.500"/>',
    flota:
      '<path d="M12 40h76l-6 46c-1 5-4 7-9 7H27c-5 0-8-2-9-7z" fill="#dff4ff" stroke="#1B3A4B" stroke-width="3"/><path d="M14 54c8-5 14 5 24 0s14 5 24 0 14 4 24 0l-4 31c-1 4-3 6-8 6H27c-5 0-7-2-8-6z" fill="#6cc6f5"/><path d="M34 50l16-26v26zM28 52h32l-5 9H34z" fill="#ffc21f" stroke="#1B3A4B" stroke-width="2.500" stroke-linejoin="round"/><circle cx="68" cy="82" r="7" fill="#8a94a6" stroke="#1B3A4B" stroke-width="2.500"/>',
    color:
      '<g stroke="#1B3A4B" stroke-width="3"><path d="M8 46h24l-3 40H11zM38 46h24l-3 40H41zM68 46h24l-3 40H71z" fill="#fff"/></g><path d="M9.500 58h21l-2 26H12z" fill="#ffd23f"/><path d="M39.500 58h21l-2 26H42z" fill="#5fb86a"/><path d="M69.500 58h21l-2 26H72z" fill="#3b86f0"/><path d="M20 50V30c0-10 30-10 30 0v22M80 50V30c0-10-30-10-30 0" fill="none" stroke="#f3efe4" stroke-width="8"/><path d="M20 50V30c0-10 30-10 30 0v22M80 50V30c0-10-30-10-30 0" fill="none" stroke="#1B3A4B" stroke-width="1.500" stroke-dasharray="3 4"/>',
    sombra:
      '<circle cx="80" cy="20" r="12" fill="#ffd23f" stroke="#1B3A4B" stroke-width="2.500"/><ellipse cx="34" cy="88" rx="30" ry="6" fill="#1b3a4b55"/><g fill="#5fcf74" stroke="#1B3A4B" stroke-width="3" stroke-linejoin="round"><path d="M50 84V46c0-8 14-8 14 0v18c0 6-6 8-14 8zM50 84V34c0-10-14-10-14 0v50zM36 74c-9 0-14-3-14-9V54c0-7 9-7 9 0v8h5z"/></g>',
    rampa:
      '<path d="M8 86h84L8 40z" fill="#ffd9a0" stroke="#1B3A4B" stroke-width="3" stroke-linejoin="round"/><g transform="rotate(28.700 40 45)"><path d="M24 46c0-7 5-8 9-8 4-8 18-8 22 0 5 0 8 3 8 8z" fill="#e5533d" stroke="#1B3A4B" stroke-width="2.500"/><circle cx="33" cy="48" r="5" fill="#1B3A4B"/><circle cx="54" cy="48" r="5" fill="#1B3A4B"/></g><path d="M70 40l14 8m-3-8 3 8-8 2" fill="none" stroke="#2f9e66" stroke-width="4" stroke-linecap="round"/>',
    liga: '<path d="M14 40h72l-5 46H19z" fill="#ffb8d2" stroke="#1B3A4B" stroke-width="3"/><path d="M12 40h76" stroke="#1B3A4B" stroke-width="4"/><g fill="none" stroke-width="3.500"><path d="M12 48c20-7 55-7 76 0" stroke="#e5533d"/><path d="M13 57c20 7 54 7 74 0" stroke="#3b86f0"/><path d="M14 67h72" stroke="#2f9e66"/></g><path d="M34 26c4-5 8 5 12 0s8 5 12 0 8 5 12 0" fill="none" stroke="#8b5cf6" stroke-width="4" stroke-linecap="round"/>',
    hielo:
      '<path d="M26 34l24-12 24 12v28L50 74 26 62z" fill="#c9efff" stroke="#1B3A4B" stroke-width="3" stroke-linejoin="round"/><path d="M26 34l24 12 24-12M50 46v28" fill="none" stroke="#1B3A4B" stroke-width="2.500"/><path d="M14 86c10-10 24-4 36-6s28-4 36 6c-14 9-58 9-72 0z" fill="#6cc6f5" stroke="#1B3A4B" stroke-width="2.500"/>',
    sentido:
      '<path d="M30 60c-4-20 6-36 22-36s26 12 24 28c-1 10-8 12-10 20-2 9-8 14-16 14" fill="#ffe0c2" stroke="#1B3A4B" stroke-width="3" stroke-linecap="round"/><path d="M42 54c0-10 6-16 12-16s10 5 9 12c-1 6-7 7-8 13" fill="none" stroke="#1B3A4B" stroke-width="3" stroke-linecap="round"/><g fill="none" stroke="#e5533d" stroke-width="4" stroke-linecap="round"><path d="M20 40c-4 6-4 14 0 20M10 34c-6 10-6 22 0 32"/></g>',
  };
  const esc = (k) => `<svg viewBox="0 0 100 100" aria-hidden="true">${ESCENA[k]}</svg>`;
  /* ---------- EL DEDO: una sola capa para colorear y para escribir. Funciona con dedo, lápiz y ratón ---------- */
  function dedo(c, abajo, mueve, arriba) {
    let id = null;
    const pt = (e) => {
      const r = c.getBoundingClientRect();
      return [(e.clientX - r.left) / r.width, (e.clientY - r.top) / r.height];
    }; // se mide en cada toque: la barra del navegador cambia el tamaño de la página
    for (const t of ['touchstart', 'touchmove'])
      c.addEventListener(t, (e) => e.preventDefault(), { passive: false }); // iPhone: que la página no se mueva ni robe el trazo
    c.addEventListener('pointerdown', (e) => {
      if (id !== null && e.pointerId !== id) return;
      id = e.pointerId;
      try {
        c.setPointerCapture(id);
      } catch (x) {}
      e.preventDefault();
      abajo(...pt(e));
    });
    c.addEventListener('pointermove', (e) => {
      if (e.pointerId !== id) return;
      e.preventDefault();
      const l = e.getCoalescedEvents?.();
      for (const q of l?.length ? l : [e]) mueve(...pt(q));
    });
    const f = (e) => {
      if (e.pointerId !== id) return;
      id = null;
      arriba(e.type !== 'pointerup');
    };
    for (const t of ['pointerup', 'pointercancel', 'lostpointercapture']) c.addEventListener(t, f);
    c.addEventListener('contextmenu', (e) => e.preventDefault());
  }
  /* ---------- COLOREAR ---------- */
  const ci = (x, y, r) => `M${x - r} ${y}a${r} ${r} 0 1 0 ${2 * r} 0a${r} ${r} 0 1 0 ${-2 * r} 0Z`;
  const HOJ = [
    [
      ['Pez', 'Fish'],
      [
        'M74 50L94 30C90 44 90 56 94 70Z',
        'M34 32C42 12 60 14 66 34Z',
        'M42 68C46 88 58 88 62 66Z',
        'M8 50C20 20 60 18 80 50C60 82 20 80 8 50Z',
        'M42 27.500C47 27 51 27.600 55 28.800C60 42 60 58 55 71.200C51 72.400 47 73 42 72.500C47 57 47 43 42 27.500Z',
        'M62 32C66 34.500 70 38 73 41.500C76 47 76 53 73 58.500C70 62 66 65.500 62 68C66 56 66 44 62 32Z',
      ],
      [[25, 45]],
    ],
    [
      ['Casa', 'House'],
      [
        'M0 86H100V100H0Z',
        ci(14, 18, 9),
        'M66 32L66 16L75 16L75 40Z',
        'M22 48H78V88H22Z',
        'M12 48L50 16L88 48Z',
        'M42 88V66C42 56 58 56 58 66V88Z',
        'M26 56H37V68H26Z',
        'M63 56H74V68H63Z',
        ci(50, 36, 6),
      ],
      [],
    ],
    [
      ['Mariposa', 'Butterfly'],
      [
        'M48 44C38 12 7 12 7 32C7 48 30 52 48 48Z',
        'M52 44C62 12 93 12 93 32C93 48 70 52 52 48Z',
        'M48 52C30 52 14 60 19 76C26 94 46 82 48 56Z',
        'M52 52C70 52 86 60 81 76C74 94 54 82 52 56Z',
        ci(25, 31, 7),
        ci(75, 31, 7),
        ci(33, 70, 6),
        ci(67, 70, 6),
        'M50 34C56 34 56 86 50 86C44 86 44 34 50 34Z',
        ci(50, 28, 7),
      ],
      [
        [47.5, 27],
        [52.5, 27],
      ],
    ],
    [
      ['Cohete', 'Rocket'],
      [
        ci(17, 22, 10),
        ci(84, 30, 5),
        'M40 66C37 80 46 84 50 97C54 84 63 80 60 66Z',
        'M34 46L17 68L20 80L36 67Z',
        'M66 46L83 68L80 80L64 67Z',
        'M50 6C67 20 69 44 66 68L34 68C31 44 33 20 50 6Z',
        'M50 6C58 12.500 62.500 21 65 30L35 30C37.500 21 42 12.500 50 6Z',
        ci(50, 46, 9),
      ],
      [
        [47, 45],
        [53, 45],
      ],
    ],
    [
      ['Flor', 'Flower'],
      [
        'M47.500 48H52.500V94H47.500Z',
        'M52 80C58 62 74 60 82 64C78 80 64 86 52 84Z',
        'M48 88C42 70 26 68 18 72C22 88 36 92 48 91Z',
        ...[0, 1, 2, 3, 4, 5].map((i) =>
          ci(50 + Math.cos((i * Math.PI) / 3) * 17, 34 + Math.sin((i * Math.PI) / 3) * 17, 11.5),
        ),
        ci(50, 34, 11),
      ],
      [
        [46, 33],
        [54, 33],
      ],
    ],
    [['Hoja en blanco', 'Blank page'], [], []],
  ];
  const CO = [
      '#e5383b',
      '#ff8a2b',
      '#ffce1f',
      '#3aa655',
      '#2f86ea',
      '#7c4ddb',
      '#ff7ab8',
      '#9a5f3c',
      '#26303a',
      '#ffffff',
    ],
    colors = () => _(
      'Rojo,Anaranjado,Amarillo,Verde,Azul,Morado,Rosado,Marrón,Negro,Blanco',
      'Red,Orange,Yellow,Green,Blue,Purple,Pink,Brown,Black,White',
    ).split(',');
  function paintLabels(sheet) {
    const name = _(...sheet[0]);
    $('t').textContent = name;
    $('c').setAttribute('aria-label', name);
    $('v').innerHTML = FL + _('Volver', 'Back');
    const labels = colors();
    m.querySelectorAll('.col').forEach((button, i) => button.setAttribute('aria-label', labels[i]));
    $('gr').setAttribute('aria-label', _('Tamaño del pincel', 'Brush size'));
    $('de').setAttribute('aria-label', _('Deshacer', 'Undo'));
    $('li').setAttribute('aria-label', _('Listo', 'Done'));
  }
  const mini = (h) =>
    `<svg viewBox="0 0 100 100">${h[1].length ? h[1].map((d, i) => `<path d="${d}" fill="${CO[(i * 3 + 1) % 7]}" stroke="#1B3A4B" stroke-width="2.600" stroke-linejoin="round"/>`).join('') + h[2].map(([x, y]) => `<circle cx="${x}" cy="${y}" r="3" fill="#1b2433"/>`).join('') : '<path d="M14 66C26 18 40 24 48 50S76 78 86 30" fill="none" stroke="#ff7ab8" stroke-width="7" stroke-linecap="round"/>'}</svg>`;
  function colorear() {
    pon(
      _('¿Qué pintamos?', 'What shall we paint?'),
      `<div class="bolas">${HOJ.map((h) => `<button class="bola"><i>${icon(h)}</i>${clean(_(...h[0]))}</button>`).join('')}</div>`,
      inicio,
    );
    on('.bola', (b, i) => pinta(i));
  }
  window.MochiArt.include(data.templates || []);
  for (const item of Object.values(window.MochiArt.templates)) {
    const shape = item.parts.map((part) => {
      const p = new Path2D();
      p.addPath(part.path, new DOMMatrix().scale(100 / 480));
      return p;
    });
    HOJ.push([[item.es, item.en], shape, [], item]);
  }
  function icon(h) {
    if (!h[3]) return mini(h);
    const pic = document.createElement('canvas');
    pic.width = pic.height = 160;
    const ctx = pic.getContext('2d');
    ctx.scale(1.6, 1.6);
    h[1].forEach((p, i) => {
      ctx.fillStyle = CO[(i * 3 + 1) % 7];
      ctx.fill(p);
      ctx.stroke(p);
    });
    return '<img alt="" src="' + pic.toDataURL() + '">';
  }
  function pinta(n) {
    if (!touch) return unavailable();
    const id = crypto.randomUUID();
    const h = HOJ[n],
      R = h[1].map((d) => new Path2D(d));
    let col = 0,
      gr = 5;
    pon(
      '',
      `<div class="fija"><div class="hoja tj"><canvas id="c"></canvas></div><div class="tray tj">${CO.map((c, i) => `<button class="col${i ? '' : ' a'}" style="background:${c}"></button>`).join('')}</div><div class="hr"><button class="ic" id="gr"></button><button class="ic" id="de">${I('M9 14 4 9l5-5M4 9h10a6 6 0 0 1 0 12h-3')}</button><button class="ic v" id="li">${I('M5 13l5 5L20 6')}</button></div></div>`,
      colorear,
      1,
    );
    paintSheet = h;
    paintLabels(h);
    const c = $('c'),
      x = c.getContext('2d'),
      N = 760;
    let p = null,
      q = null,
      hist = [],
      V = {},
      todo = !h[1].length;
    const save = (done = false) => {
      const image = document.createElement('canvas');
      image.width = image.height = 180;
      const ctx = image.getContext('2d');
      ctx.fillStyle = '#fff';
      ctx.fillRect(0, 0, 180, 180);
      const scale = 180 / Math.max(c.width, c.height);
      ctx.drawImage(
        c,
        (180 - c.width * scale) / 2,
        (180 - c.height * scale) / 2,
        c.width * scale,
        c.height * scale,
      );
      const label = _(...h[0]);
      return send('paint', {
        drawing_id: id,
        label,
        preview: image.toDataURL().split(',')[1],
        done: done ? 1 : 0,
      });
    };
    const di_ = () => {
      const D = Math.min(2, devicePixelRatio || 1),
        r = c.getBoundingClientRect(),
        width = Math.round(r.width * D),
        height = Math.round(r.height * D);
      if (!width || !height || (p && c.width === width && c.height === height)) return;
      c.width = width;
      c.height = height;
      const e = Math.min(c.width, c.height) * 0.96;
      V = { e, x: (c.width - e) / 2, y: (c.height - e) / 2 };
      const k = N / e,
        n = document.createElement('canvas');
      n.width = Math.ceil(c.width * k);
      n.height = Math.ceil(c.height * k);
      const z = n.getContext('2d', { willReadFrequently: true });
      z.fillStyle = '#fff';
      z.fillRect(0, 0, n.width, n.height);
      if (p) {
        // Keep the template aligned. A free drawing can extend to the edges of the page.
        const scale = todo ? Math.min(n.width / p.width, n.height / p.height) : 1;
        const w = p.width * scale, h = p.height * scale;
        z.drawImage(p, (n.width - w) / 2, (n.height - h) / 2, w, h);
      }
      z.setTransform(N / 100, 0, 0, N / 100, V.x * k, V.y * k);
      z.lineCap = z.lineJoin = 'round';
      p = n;
      q = z;
      hist = [];
      ve();
    };
    const ve = () => {
      x.setTransform(1, 0, 0, 1, 0, 0);
      x.fillStyle = '#fff';
      x.fillRect(0, 0, c.width, c.height);
      x.drawImage(p, 0, 0, c.width, c.height);
      x.setTransform(V.e / 100, 0, 0, V.e / 100, V.x, V.y);
      x.strokeStyle = '#1B3A4B';
      x.lineWidth = 1.5;
      x.lineJoin = 'round';
      const fu = new Path2D('M-400-400H500V500H-400Z');
      R.forEach((r, i) => {
        x.save();
        for (let k = i + 1; k < R.length; k++) {
          const s = new Path2D(fu);
          s.addPath(R[k]);
          x.clip(s, 'evenodd');
        }
        x.stroke(r);
        x.restore();
      });
      if (h[3]?.decorate) {
        x.save();
        x.scale(100 / 480, 100 / 480);
        h[3].decorate(x);
        x.restore();
      }
      for (const [a, b] of h[2]) {
        x.fillStyle = '#1b2433';
        x.beginPath();
        x.arc(a, b, 2.6, 0, 7);
        x.fill();
        x.fillStyle = '#fff';
        x.beginPath();
        x.arc(a - 0.8, b - 0.9, 0.9, 0, 7);
        x.fill();
      }
    };
    const recorta = (i) => {
      const fu = new Path2D('M-400-400H500V500H-400Z');
      if (i >= 0) q.clip(R[i]);
      for (let k = i + 1; k < R.length; k++) {
        const s = new Path2D(fu);
        s.addPath(R[k]);
        q.clip(s, 'evenodd');
      }
    };
    const zona = (a, b) => {
      let z = -1;
      q.save();
      const T = q.getTransform();
      q.setTransform(1, 0, 0, 1, 0, 0);
      for (let i = R.length - 1; i >= 0; i--)
        if (q.isPointInPath(R[i], a, b)) {
          z = i;
          break;
        }
      q.setTransform(T);
      q.restore();
      return z;
    };
    let u = null,
      z = -1,
      lar = 0,
      ini = null;
    const co = (a, b) => [((a * c.width - V.x) / V.e) * 100, ((b * c.height - V.y) / V.e) * 100];
    dedo(
      c,
      (a, b) => {
        [a, b] = co(a, b);
        hist.push(q.getImageData(0, 0, p.width, p.height));
        if (hist.length > 8) hist.shift();
        u = ini = [a, b];
        lar = 0;
        z = zona(a, b);
      },
      (a, b) => {
        if (!u) return;
        [a, b] = co(a, b);
        lar += Math.hypot(a - u[0], b - u[1]);
        if (lar < 1.5) return;
        q.save();
        recorta(z);
        q.strokeStyle = CO[col];
        q.lineWidth = gr * 2;
        q.beginPath();
        q.moveTo(...u);
        q.lineTo(a, b);
        q.stroke();
        q.restore();
        u = [a, b];
        ve();
      },
      (cancelled) => {
        if (!u) return;
        if (!cancelled && lar < 1.5) {
          q.save();
          recorta(z);
          q.fillStyle = CO[col];
          if (todo) {
            q.beginPath();
            q.arc(...ini, gr, 0, 7);
            q.fill();
          } else q.fillRect(-400, -400, 900, 900);
          q.restore();
          nota(440 + col * 50, 0.18);
        }
        u = null;
        ve();
        save();
      },
    );
    on('.col', (b, i) => {
      col = i;
      m.querySelectorAll('.col').forEach((k, j) => k.classList.toggle('a', j === i));
      di(colors()[i]);
      nota(440 + i * 50);
    });
    const pg = () =>
      ($('gr').innerHTML =
        `<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="${gr}" fill="#1B3A4B"/></svg>`);
    pg();
    $('gr').onclick = () => {
      gr = gr === 5 ? 9 : gr === 9 ? 2.5 : 5;
      pg();
    };
    $('de').onclick = () => {
      const k = hist.pop();
      if (k) {
        q.putImageData(k, 0, 0);
        ve();
        save();
      }
    };
    $('li').onclick = async () => {
      if (!(await save(true))) return;
      premio(
        _('¡Qué bonito!', 'Beautiful!'),
        _('Tu dibujo queda en Mis dibujos.', 'Your picture is in My drawings.'),
        [
          [_('Otro dibujo', 'Another one'), colorear],
          [_('Seguir pintando', 'Keep painting'), () => {}],
        ],
      );
    };
    di_();
    canvasObserver = new ResizeObserver(di_);
    canvasObserver.observe(c);
  }
  /* ---------- LETRAS: cada trazo en el orden en que se enseña a escribir. 0 arriba, 50 la mitad, 100 el renglón ---------- */
  const cc = 'M46 60C34 44 6 48 6 75C6 102 34 106 46 90',
    TR = {
      A: [70, 'M35 0L5 100', 'M35 0L65 100', 'M17 62L53 62'],
      B: [66, 'M10 0L10 100', 'M10 0L32 0C60 0 60 48 32 48L10 48', 'M32 48C70 48 70 100 32 100L10 100'],
      C: [72, 'M66 18C52 -6 8 -6 8 50C8 106 52 106 66 82'],
      D: [72, 'M10 0L10 100', 'M10 0L26 0C76 0 76 100 26 100L10 100'],
      E: [62, 'M10 0L10 100', 'M10 0L56 0', 'M10 48L48 48', 'M10 100L56 100'],
      F: [60, 'M10 0L10 100', 'M10 0L56 0', 'M10 48L48 48'],
      G: [74, 'M66 18C52 -6 8 -6 8 50C8 106 66 108 66 72L66 56L42 56'],
      H: [70, 'M10 0L10 100', 'M60 0L60 100', 'M10 48L60 48'],
      I: [60, 'M30 0L30 100', 'M12 0L48 0', 'M12 100L48 100'],
      J: [56, 'M46 0L46 70C46 108 8 108 8 74'],
      K: [64, 'M10 0L10 100', 'M56 0L10 52L58 100'],
      L: [60, 'M10 0L10 100L54 100'],
      M: [84, 'M8 0L8 100', 'M8 0L42 66L76 0', 'M76 0L76 100'],
      N: [70, 'M10 0L10 100', 'M10 0L60 100', 'M60 0L60 100'],
      O: [80, 'M40 0C-4 0 -4 100 40 100C84 100 84 0 40 0'],
      P: [62, 'M10 0L10 100', 'M10 0L32 0C66 0 66 52 32 52L10 52'],
      Q: [82, 'M40 0C-4 0 -4 100 40 100C84 100 84 0 40 0', 'M48 74L76 106'],
      R: [66, 'M10 0L10 100', 'M10 0L32 0C66 0 66 52 32 52L10 52', 'M34 52L60 100'],
      S: [66, 'M58 14C44 -8 8 -4 10 25C12 52 58 46 58 74C58 106 14 108 6 84'],
      T: [68, 'M34 0L34 100', 'M4 0L64 0'],
      U: [72, 'M10 0L10 64C10 112 62 112 62 64L62 0'],
      V: [68, 'M6 0L34 100L62 0'],
      W: [88, 'M4 0L24 100L44 14L64 100L84 0'],
      X: [68, 'M8 0L60 100', 'M60 0L8 100'],
      Y: [68, 'M6 0L34 48', 'M62 0L34 48L34 100'],
      Z: [68, 'M8 0L60 0L8 100L60 100'],
      a: [56, cc, 'M46 50L46 100'],
      b: [56, 'M8 0L8 100', 'M8 62C20 44 48 48 48 75C48 102 20 106 8 88'],
      c: [52, cc],
      d: [56, cc, 'M46 0L46 100'],
      e: [52, 'M8 74L46 74C46 42 6 42 6 75C6 104 34 106 45 90'],
      f: [46, 'M42 10C34 -6 20 0 20 18L20 100', 'M6 50L38 50'],
      g: [56, cc, 'M46 50L46 118C46 146 14 144 8 128'],
      h: [54, 'M8 0L8 100', 'M8 66C16 44 44 44 44 68L44 100'],
      i: [26, 'M13 50L13 100', '.13 30'],
      j: [38, 'M28 50L28 120C28 142 9 142 5 132', '.28 30'],
      k: [50, 'M8 0L8 100', 'M40 50L8 78L42 100'],
      l: [26, 'M13 0L13 100'],
      m: [74, 'M8 50L8 100', 'M8 64C14 44 36 44 36 66L36 100', 'M36 64C42 44 64 44 64 66L64 100'],
      n: [54, 'M8 50L8 100', 'M8 66C16 44 44 44 44 68L44 100'],
      o: [56, 'M28 50C-2 50 -2 100 28 100C58 100 58 50 28 50'],
      p: [56, 'M8 50L8 140', 'M8 62C20 44 48 48 48 75C48 102 20 106 8 88'],
      q: [56, cc, 'M46 50L46 140'],
      r: [42, 'M8 50L8 100', 'M8 68C12 50 26 46 36 54'],
      s: [46, 'M38 58C30 46 6 46 8 62C10 76 40 74 38 88C36 104 10 104 4 92'],
      t: [42, 'M18 14L18 88C18 102 30 102 36 96', 'M4 50L34 50'],
      u: [54, 'M8 50L8 82C8 104 36 106 44 86', 'M44 50L44 100'],
      v: [52, 'M6 50L26 100L46 50'],
      w: [64, 'M4 50L18 100L32 58L46 100L60 50'],
      x: [50, 'M8 50L42 100', 'M42 50L8 100'],
      y: [52, 'M6 50L26 98', 'M46 50L14 140'],
      z: [52, 'M8 50L42 50L8 100L44 100'],
      0: [68, 'M34 0C0 0 0 100 34 100C68 100 68 0 34 0'],
      1: [46, 'M12 20L32 0L32 100'],
      2: [66, 'M8 24C10 -8 58 -8 56 26C54 50 20 74 8 100L60 100'],
      3: [64, 'M8 14C22 -8 56 -4 54 24C52 44 36 48 26 48C66 46 66 100 30 100C18 100 8 94 5 84'],
      4: [70, 'M44 0L6 66L64 66', 'M46 40L46 100'],
      5: [66, 'M14 0L10 44C24 34 60 36 60 68C60 104 18 106 6 86', 'M14 0L56 0'],
      6: [64, 'M50 4C24 8 6 40 6 70C6 106 58 108 58 72C58 42 14 42 8 68'],
      7: [64, 'M6 0L60 0L24 100'],
      8: [64, 'M52 18C44 -6 8 -4 10 24C12 50 58 46 58 74C58 108 6 108 6 74C6 46 50 50 52 18'],
      9: [62, 'M54 30C50 62 8 58 8 28C8 -8 54 -8 54 30L50 100'],
    };
  TR.ñ = [...TR.n, 'M14 32C22 20 28 38 38 26'];
  TR.Ñ = [...TR.N, 'M20 -16C28 -28 40 -6 50 -18'];
  for (const [a, b] of ['áa', 'ée', 'óo', 'úu'])
    TR[a] = [...TR[b], `M${TR[b][0] / 2} 34L${TR[b][0] / 2 + 12} 20`];
  TR.í = [26, TR.i[1], 'M13 34L23 20'];
  const PU = {};
  const puntos = (ch) =>
    PU[ch] ||
    (PU[ch] = TR[ch].slice(1).map((d) => {
      if (d[0] === '.') {
        const [x, y] = d.slice(1).split(' ');
        return [[+x, +y]];
      }
      const s = document.createElementNS('http://www.w3.org/2000/svg', 'path');
      s.setAttribute('d', d);
      const L = s.getTotalLength(),
        n = Math.max(2, Math.round(L / 2.5)),
        r = [];
      for (let i = 0; i <= n; i++) {
        const q = s.getPointAtLength((i / n) * L);
        r.push([q.x, q.y]);
      }
      return r;
    }));
  /* La hoja con renglones. fil: filas de {t, g}. g: 0 guía gruesa, 1 punteada, 2 solo el punto de salida */
  function cuaderno(c, filas, alFin, alPaso) {
    const x = c.getContext('2d');
    let D = 1,
      W,
      H,
      cel = [],
      i = 0,
      tr = 0,
      k = 0,
      t0 = 0,
      quieto = 0,
      ab = false,
      vi = true;
    const mide = () => {
      D = Math.min(2, devicePixelRatio || 1);
      const r = c.getBoundingClientRect();
      W = r.width;
      H = r.height;
      c.width = W * D;
      c.height = H * D;
      const an = (f) => f.reduce((s, q) => s + TR[q.t][0] + 22, 10);
      let u = Math.min(...filas.map((f) => (W - 24) / an(f)), H / (filas.length * 205));
      u = Math.min(u, 2.7);
      const al = Math.min(H / filas.length, u * 235);
      cel = [];
      filas.forEach((f, r_) => {
        const y = (H - al * filas.length) / 2 + al * r_ + (al - u * 205) / 2 + u * 38;
        let X = (W - an(f) * u) / 2 + 14 * u;
        cel.push(
          ...f.map((q) => {
            const z = { ...q, x: X, y, u, ch: q.t, p: puntos(q.t) };
            X += (TR[q.t][0] + 22) * u;
            return z;
          }),
        );
        cel['r' + r_] = { y, u };
      });
      cel.n = filas.length;
    };
    const P = (z, q) => [z.x + q[0] * z.u, z.y + q[1] * z.u],
      lin = (z, p, a = 0, b = p.length - 1) => {
        x.beginPath();
        for (let j = a; j <= b; j++) x.lineTo(...P(z, p[j]));
        if (b === a) {
          const q = P(z, p[a]);
          x.lineTo(q[0] + 0.1, q[1]);
        }
      };
    const ve = (t) => {
      if (!c.isConnected) return;
      const dt = Math.min(0.05, (t - t0) / 1000 || 0);
      t0 = t;
      quieto += ab ? 0 : dt;
      x.setTransform(D, 0, 0, D, 0, 0);
      x.fillStyle = '#fffdf8';
      x.fillRect(0, 0, W, H);
      x.lineCap = x.lineJoin = 'round';
      for (let r = 0; r < cel.n; r++) {
        const { y, u } = cel['r' + r];
        x.lineWidth = 2.5;
        for (const [a, co, da] of [
          [0, '#9ccbf5', 0],
          [50, '#ff9db0', 1],
          [100, '#4f9be0', 0],
        ]) {
          x.setLineDash(da ? [9, 8] : []);
          x.strokeStyle = co;
          x.beginPath();
          x.moveTo(8, y + a * u);
          x.lineTo(W - 8, y + a * u);
          x.stroke();
        }
        x.setLineDash([]);
      }
      cel.forEach((z, j) => {
        const u = z.u,
          hoy = j === i;
        z.p.forEach((p, s) => {
          const he = j < i || (hoy && s < tr);
          if (!he) {
            x.setLineDash([]);
            if (z.g === 0) {
              x.strokeStyle = '#dfe9ee';
              x.lineWidth = u * 15;
              lin(z, p);
              x.stroke();
            } else if (z.g === 1) {
              x.strokeStyle = '#b9c7d1';
              x.lineWidth = u * 3.6;
              x.setLineDash([0.1, u * 8]);
              lin(z, p);
              x.stroke();
              x.setLineDash([]);
            }
          }
          if (he || (hoy && s === tr && k > 0)) {
            x.strokeStyle = j < i ? '#2f9e66' : '#1B3A4B';
            x.lineWidth = u * 9;
            lin(z, p, 0, he ? p.length - 1 : k);
            x.stroke();
          }
        });
        if (hoy && z.p[tr]) {
          const p = z.p[tr],
            q = P(z, p[k]),
            la = Math.sin(t / 220) * 2;
          if (quieto > 1.3 && p.length > 1) {
            const f = ((quieto - 1.3) % 2.2) / 1.6,
              w = Math.min(p.length - 1, Math.floor(k + (p.length - 1 - k) * Math.min(1, f)));
            if (z.g === 2) {
              x.strokeStyle = '#ffce1f70';
              x.lineWidth = u * 7;
              lin(z, p, k, w);
              x.stroke();
            }
            const a = P(z, p[w]);
            x.fillStyle = '#ffce1f';
            x.strokeStyle = '#1B3A4B';
            x.lineWidth = 2.5;
            x.beginPath();
            x.arc(...a, Math.max(9, u * 7), 0, 7);
            x.fill();
            x.stroke();
          }
          x.fillStyle = '#e5533d';
          x.beginPath();
          x.arc(...q, Math.max(11, u * 8) + la, 0, 7);
          x.fill();
          x.strokeStyle = '#fff';
          x.lineWidth = 3;
          x.stroke();
          if (k === 0 && z.p.length > 1) {
            x.fillStyle = '#fff';
            x.font = `700 ${Math.max(13, u * 11)}px Fredoka`;
            x.textAlign = 'center';
            x.textBaseline = 'middle';
            x.fillText(tr + 1, q[0], q[1] + 1);
          }
        }
      });
      cuadro = requestAnimationFrame(ve);
    };
    const sig = () => {
      k = 0;
      tr++;
      nota(500 + tr * 90, 0.14, 0.14);
      if (tr >= cel[i].p.length) {
        tr = 0;
        i++;
        bien();
        ab = false;
        alPaso?.(i);
        if (i >= cel.length) alFin();
      }
    };
    const va = (a, b) => {
      const z = cel[i];
      if (!z) return;
      const p = z.p[tr],
        tol = Math.max(26, z.u * (z.g === 2 ? 21 : 17));
      const d = (j) => {
        const q = P(z, p[j]);
        return Math.hypot(q[0] - a * W, q[1] - b * H);
      };
      if (!ab) {
        if (d(k) > tol * 1.35) return;
        ab = true;
        if (p.length === 1) {
          sig();
          return;
        }
      }
      quieto = 0;
      let me = k;
      for (let j = k; j <= Math.min(p.length - 1, k + Math.ceil(26 / 2.5)); j++)
        if (d(j) < tol && d(j) <= d(me) + 1) me = j;
      k = me;
      if (k >= p.length - 2 && d(p.length - 1) < tol) sig();
    };
    dedo(
      c,
      (a, b) => {
        ab = false;
        va(a, b);
      },
      (a, b) => {
        if (ab || k > 0) va(a, b);
      },
      () => {
        ab = false;
        quieto = 0;
      },
    );
    resize = mide;
    mide();
    cuadro = requestAnimationFrame(ve);
    return {
      get e() {
        return { i, tr, k, cel, W, H, P };
      },
    };
  }
  let CU = null;
  const GRU = _(
      [
        ['Las vocales', 'OIUAE'],
        ['Rectas y curvas', 'LTCSVX'],
        ['Montañitas', 'MNÑPD'],
        ['Con patitas', 'RFHKJ'],
        ['Las últimas', 'BGQYWZ'],
      ],
      [
        ['The vowels', 'OIUAE'],
        ['Lines and curves', 'LTCSVX'],
        ['Little hills', 'MNPD'],
        ['With legs', 'RFHKJ'],
        ['The last ones', 'BGQYWZ'],
      ],
    ),
    TODAS = GRU.map((g) => g[1]).join('');
  const est3 = (n) => EST.repeat(n || 0);
  function escribir() {
    pon(
      _('Escribir', 'Write'),
      `<div class="bolas">${[
        [DIB.esc, _('Letras', 'Letters')],
        [fig(8), _('Palabras', 'Words')],
        [`<img alt="" src="${MOCHI}">`, _('Mi nombre', 'My name')],
      ]
        .map((b) => `<button class="bola"><i>${b[0]}</i>${b[1]}</button>`)
        .join('')}</div>`,
      inicio,
    );
    on('.bola', (b, i) => [letras, () => palabra(G.e.pal || 0), nombre][i]());
  }
  function letras() {
    pon(
      _('Elige una letra', 'Pick a letter'),
      GRU.map(
        ([t, l]) =>
          `<p class="gl">${t}</p><div class="let">${[...l].map((c) => `<button data-l="${c}">${c}${c.toLowerCase()}<em>${est3(G.e['l' + c])}</em></button>`).join('')}</div>`,
      ).join(''),
      escribir,
    );
    on('.let button', (b) => letra(b.dataset.l));
  }
  const fija = (ar = '') =>
    `<div class="fija">${ar}<div class="hoja tj"><canvas id="c"></canvas></div></div>`;
  function letra(L, pg = 0) {
    if (!touch) return unavailable();
    const l = L.toLowerCase();
    pon(pg ? _('La plana', 'Your line') : _('Mira y repasa', 'Watch and trace'), fija(), letras, 1);
    const an = $('c').getBoundingClientRect(),
      cu = (ch) =>
        Math.max(3, Math.min(7, Math.floor(an.width / ((TR[ch][0] + 22) * Math.min(1.5, an.height / 410)))));
    di(L);
    const fila = (ch) =>
      Array.from({ length: cu(ch) }, (_, j) => ({ t: ch, g: j === 0 ? 0 : j < 3 && j < cu(ch) - 1 ? 1 : 2 }));
    CU = cuaderno(
      $('c'),
      pg
        ? [fila(L), fila(l)]
        : [
            [
              { t: L, g: 0 },
              { t: l, g: 0 },
            ],
          ],
      () =>
        luego(() => {
          if (!pg) return letra(L, 1);
          G.e['l' + L] = Math.min(3, (G.e['l' + L] || 0) + 1);
          complete('l' + L, L + l);
          const s = TODAS[(TODAS.indexOf(L) + 1) % TODAS.length];
          premio(
            _('¡Muy bien!', 'Well done!'),
            _('Hiciste la plana de la ', 'You wrote a whole line of ') + L + l + '.',
            [
              [_('Sigue la ', 'Next: ') + s + s.toLowerCase(), () => letra(s)],
              [_('Otra vez', 'Again'), () => letra(L, 1)],
              [_('Ver las letras', 'See the letters'), letras],
            ],
            2,
          );
        }, 700),
    );
  }
  /* palabras con dibujo: primero se arma con fichas y después se escribe */
  const PAL = _(
    [
      [4, 'pez'],
      [5, 'luna'],
      [6, 'gato'],
      [9, 'pato'],
      [1, 'casa'],
      [10, 'carro'],
      [3, 'nube'],
      [8, 'corona'],
      [12, 'barco'],
      [13, 'árbol'],
      [11, 'conejo'],
      [16, 'cohete'],
    ],
    [
      [6, 'cat'],
      [4, 'fish'],
      [10, 'car'],
      [5, 'moon'],
      [9, 'duck'],
      [13, 'tree'],
      [7, 'star'],
      [12, 'boat'],
      [1, 'house'],
      [8, 'crown'],
      [2, 'apple'],
      [11, 'bunny'],
    ],
  );
  const cab = (f, p, i) =>
    `<div class="pal tj">${f === null ? '' : fig(f)}<b aria-label="${p}">${[...p].map((c, j) => `<u class="${j < i ? 'ya' : j === i ? 'hoy' : ''}">${c}</u>`).join('')}</b></div>`;
  function palabra(n) {
    n %= PAL.length;
    const [f, p] = PAL[n],
      L = [...p];
    let i = 0;
    const mz = L.map((c, j) => [c, Math.sin(n * 9 + j * 5.3)])
      .sort((a, b) => a[1] - b[1])
      .map((q) => q[0]);
    if (mz.join('') === p) mz.reverse();
    pon(
      _('Arma la palabra', 'Build the word'),
      `${cab(f, p, 0)}<div class="fich" style="margin-top:26px">${mz.map((c) => `<button>${c}</button>`).join('')}</div>`,
      escribir,
    );
    di(p);
    on('.fich button', (b) => {
      if (b.textContent === L[i]) {
        b.disabled = true;
        i++;
        nota(440 + i * 70);
        m.querySelectorAll('.pal u').forEach((u, j) => (u.className = j < i ? 'ya' : j === i ? 'hoy' : ''));
        if (i === L.length) {
          bien();
          di(p);
          luego(
            () =>
              escribeP(
                p,
                f,
                () => {
                  G.e.pal = n + 1;
                  complete('pal', p);
                  G.s++;
                  guarda();
                  luego(() => palabra(n + 1), 1500);
                },
                escribir,
              ),
            1000,
          );
        } else m.querySelector('.fich button:not(:disabled)')?.focus({ preventScroll: true });
      } else {
        casi();
        b.classList.remove('no');
        void b.offsetWidth;
        b.classList.add('no');
        di(L[i]);
      }
    });
    m.querySelector('.fich button').focus({ preventScroll: true });
  }
  function escribeP(p, f, fin, at) {
    if (!touch) return unavailable();
    pon(_('Ahora escríbela', 'Now write it'), fija(cab(f, p, 0)), at, 1);
    const L = [...p],
      mx = innerWidth < 600 ? 6 : 12,
      fil = [];
    for (let j = 0; j < L.length; j += mx) fil.push(L.slice(j, j + mx).map((c) => ({ t: c, g: 1 })));
    CU = cuaderno(
      $('c'),
      fil,
      () => {
        di(p);
        fiesta();
        fin();
      },
      (i) =>
        m.querySelectorAll('.pal u').forEach((u, j) => (u.className = j < i ? 'ya' : j === i ? 'hoy' : '')),
    );
  }
  function nombre() {
    if (!NOMBRE) return escribir();
    di(NOMBRE);
    escribeP(
      NOMBRE,
      null,
      () =>
        luego(() => {
          complete('name', _('Mi nombre', 'My name'));
          premio(
            _('¡Ese es tu nombre!', 'That is your name!'),
            _('Lo escribiste tú, letra por letra.', 'You wrote it letter by letter.'),
            [
              [_('Otra vez', 'Again'), nombre],
              [_('Volver', 'Back'), escribir],
            ],
            2,
          );
        }, 900),
      escribir,
    );
  }
  /* ---------- NÚMEROS ---------- */
  const NU = [
      ['contar', _('Contar', 'Count')],
      ['trazar', _('Escribir números', 'Write numbers')],
      ['mas', _('¿Dónde hay más?', 'Which has more?')],
      ['junta', _('Juntar', 'Put together')],
      ['quita', _('Quitar', 'Take away')],
      ['diez', _('Llegar a 10', 'Make 10')],
    ],
    OB = [7, 2, 4, 0, 9, 15, 3, 6];
  const icn = [
    '<svg viewBox="0 0 100 100"><g fill="#ffc21f" stroke="#1B3A4B" stroke-width="3">' +
      [
        [26, 30],
        [54, 24],
        [78, 40],
        [34, 66],
        [66, 72],
      ]
        .map(([a, b]) => `<circle cx="${a}" cy="${b}" r="12"/>`)
        .join('') +
      '</g></svg>',
    '<svg viewBox="0 0 100 100"><path d="M30 34C34 8 74 10 70 38C66 58 40 68 30 88H74" fill="none" stroke="#3b86f0" stroke-width="12" stroke-linecap="round" stroke-linejoin="round" stroke-dasharray=".1 17"/></svg>',
    '<svg viewBox="0 0 100 100"><path d="M34 22L70 50L34 78" fill="none" stroke="#e5533d" stroke-width="13" stroke-linecap="round" stroke-linejoin="round"/></svg>',
    '<svg viewBox="0 0 100 100"><path d="M50 20V80M20 50H80" stroke="#2f9e66" stroke-width="15" stroke-linecap="round"/></svg>',
    '<svg viewBox="0 0 100 100"><path d="M20 50H80" stroke="#8b5cf6" stroke-width="15" stroke-linecap="round"/></svg>',
    '<svg viewBox="0 0 100 100"><g fill="#fff" stroke="#1B3A4B" stroke-width="3">' +
      [0, 1, 2, 3, 4, 5, 6, 7, 8, 9]
        .map((i) => `<rect x="${8 + (i % 5) * 17}" y="${32 + ((i / 5) | 0) * 18}" width="17" height="18"/>`)
        .join('') +
      '</g><g fill="#e5533d">' +
      [0, 1, 2, 3, 4, 5, 6]
        .map((i) => `<circle cx="${16.5 + (i % 5) * 17}" cy="${41 + ((i / 5) | 0) * 18}" r="6"/>`)
        .join('') +
      '</g></svg>',
  ];
  const totalNiveles = Number(config.levels);
  const nivelActual = (k) => Math.min(G.e['n' + k] || 0, totalNiveles - 1);
  const terminado = (k) => G.e['n' + k] >= totalNiveles;
  const textoNivel = (k) => _('Nivel ', 'Level ') + (nivelActual(k) + 1) + _(' de ', ' of ') + totalNiveles;
  const verNumeros = [_('Ver los números', 'See numbers'), numeros];

  function numeros() {
    const cards = NU.map(([k, t], i) => {
      const done = terminado(k);
      const badge = done ? '✓ ' + totalNiveles + '/' + totalNiveles : textoNivel(k);
      return `<button class="bola"><i>${icn[i]}</i>${t}<small class="${done ? 'done' : ''}">${badge}</small></button>`;
    });
    pon(_('Números', 'Numbers'), `<div class="bolas">${cards.join('')}</div>`, inicio);
    on('.bola', (b, i) => (NU[i][0] === 'trazar' ? trazaN() : serie(NU[i][0])));
  }

  function finNumeros(k, stars) {
    const all = NU.every(([id]) => terminado(id));
    premio(
      all ? _('¡Completaste Números!', 'You finished Numbers!') : _('¡Lo lograste!', 'You did it!'),
      all
        ? _('¡Terminaste las seis actividades!', 'You finished all six activities!')
        : _(`¡Completaste los ${totalNiveles} niveles!`, `You finished all ${totalNiveles} levels!`),
      [verNumeros, [_('Practicar de nuevo', 'Practice again'), () => (k === 'trazar' ? trazaN() : serie(k))]],
      stars,
    );
  }

  function trazaN(d = terminado('trazar') ? 0 : nivelActual('trazar')) {
    if (!touch) return unavailable();
    pon(_('Escribe el ', 'Write number ') + d, fija(), numeros, 1);
    di(String(d));
    const n = innerWidth < 600 ? 3 : 5,
      f = (a) =>
        Array.from({ length: n }, (_, j) => ({ t: String(d), g: Math.min(2, a + (j ? 1 : 0)) }));
    CU = cuaderno($('c'), [f(0), f(1)], () =>
      luego(() => {
        G.e.ntrazar = Math.max(G.e.ntrazar || 0, d + 1);
        complete('ntrazar', _('Escribir números', 'Write numbers'));
        if (d + 1 === totalNiveles) return finNumeros('trazar', 2);
        premio(
          _('¡Muy bien!', 'Well done!'),
          _('Ya escribes el ', 'You can write ') + d + '.',
          [[_('Sigue el ', 'Next: ') + (d + 1), () => trazaN(d + 1)], verNumeros],
          2,
        );
      }, 700),
    );
  }
  const az = (a, b) => a + Math.floor(Math.random() * (b - a + 1));
  let ult = '';
  function serie(k, q = 0, fa = 0) {
    const nv = nivelActual(k),
      mx = 5 + Math.ceil(nv * 15 / (totalNiveles - 1)),
      min = Math.max(1, mx - 9),
      o = OB[az(0, OB.length - 1)],
      O = (c = '', s = '') => `<div class="ob ${c}">${fig(o)}<span>${s}</span></div>`,
      rep = (n, c) => Array.from({ length: n }, () => O(c)).join('');
    let a,
      b,
      r,
      h,
      t,
      op = null,
      g = 0;
    do {
      a = az(min, mx);
      b = az(min, mx);
      if (k === 'junta') {
        r = az(Math.max(2, min), mx);
        a = az(1, r - 1);
        b = r - a;
      } else if (k === 'quita') {
        a = az(Math.max(2, min), mx);
        b = az(1, a - 1);
        r = a - b;
      } else if (k === 'diez') {
        a = az(nv === totalNiveles - 1 ? 0 : Math.max(1, 5 - nv), 9);
        r = 10 - a;
      } else if (k === 'mas') {
        r = Math.max(a, b);
      } else r = a;
    } while (
      (k + a + '-' + (k === 'contar' || k === 'diez' ? '' : b) === ult ||
        (k === 'mas' && (a === b || (nv < 2 && Math.abs(a - b) < 2)))) &&
      g++ < 40
    );
    if (k === 'mas' && a === b) {
      b = a === mx ? a - 1 : a + 1;
      r = Math.max(a, b);
    }
    ult = k + a + '-' + (k === 'contar' || k === 'diez' ? '' : b);
    if (k === 'contar') {
      t = _('¿Cuántos hay?', 'How many are there?');
      h = rep(a);
    } else if (k === 'mas') {
      t = _('¿Dónde hay más?', 'Which one has more?');
      h = `<button class="gr b">${rep(a)}</button><button class="gr b">${rep(b)}</button>`;
    } else if (k === 'junta') {
      t = _('¿Cuántos son en total?', 'How many in all?');
      h = `<div class="gr">${rep(a)}</div><span class="sig">+</span><div class="gr">${rep(b)}</div>`;
    } else if (k === 'quita') {
      t = _(
        b === 1 ? 'Se fue 1. ¿Cuántos quedan?' : `Se fueron ${b}. ¿Cuántos quedan?`,
        `${b} went away. How many are left?`,
      );
      h = rep(r) + rep(b, 'f_');
    } else {
      t = _('¿Cuántos faltan para llegar a 10?', 'How many more to make 10?');
      h = `<div class="diez">${Array.from({ length: 10 }, (_, i) => `<div>${i < a ? O() : ''}</div>`).join('')}</div>`;
    }
    if (k !== 'mas') {
      const s = new Set([r]);
      while (s.size < 3) {
        const v = r + az(-3, 3);
        if (v >= 0 && v !== r && v <= 20) s.add(v);
      }
      op = [...s].sort((x, y) => x - y);
    }
    pon(
      NU.find((z) => z[0] === k)[1],
      `<div class="pts" role="img" aria-label="${q + 1}/5">${[0, 1, 2, 3, 4].map((i) => `<i class="${i < q ? 'y' : i === q ? 'h' : ''}"></i>`).join('')}</div><p class="preg">${t}</p><div class="esc tj${k !== 'mas' && k !== 'junta' && a < 7 ? ' pocos' : ''}">${h}</div>${op ? `<div class="ops">${op.map((v) => `<button data-v="${v}">${v}</button>`).join('')}</div>` : ''}`,
      numeros,
    );
    di(t);
    let cu = 0;
    const obs = [...m.querySelectorAll('.ob:not(.f_)')];
    if (k !== 'mas')
      obs.forEach(
        (d) =>
          (d.onclick = () => {
            if (d.classList.contains('c')) return;
            d.classList.add('c');
            d.querySelector('span').textContent = ++cu;
            nota(380 + cu * 45);
            di(String(cu));
          }),
      );
    const ok = () => {
      bien();
      di(
        k === 'junta'
          ? `${a} ${_('más', 'plus')} ${b}, ${r}`
          : k === 'quita'
            ? `${a} ${_('menos', 'minus')} ${b}, ${r}`
            : k === 'diez'
              ? `${a} ${_('más', 'plus')} ${r}, 10`
              : _('¡Sí! ', 'Yes! ') + r,
      );
      m.querySelectorAll('button').forEach((x) => (x.disabled = true));
      luego(() => {
        if (q < 4) return serie(k, q + 1, fa);
        const su = fa <= 1 && !terminado(k);
        if (su) G.e['n' + k] = nv + 1;
        complete('n' + k, NU.find((z) => z[0] === k)[1].replace(/[¿?]/g, ''));
        if (terminado(k)) return finNumeros(k, su ? 3 : 2);
        premio(
          su ? _('¡Lo lograste!', 'You did it!') : _('¡Buen trabajo!', 'Good work!'),
          su
            ? _('Pasaste al nivel ', 'You reached level ') + (nv + 2) + '.'
            : _('Practica una vez más y subes de nivel.', 'Practice once more to level up.'),
          [
            [_('¡Seguir!', 'Keep going!'), () => serie(k)],
            verNumeros,
          ],
          su ? 3 : 2,
        );
      }, 1500);
    };
    const mal = (x) => {
      fa++;
      casi();
      x.classList.remove('no');
      void x.offsetWidth;
      x.classList.add('no');
      /* no se regaña: se cuenta junto con él */ cu = 0;
      obs.forEach((d) => {
        d.classList.remove('c');
        d.querySelector('span').textContent = '';
      });
      if (k === 'mas') {
        obs.forEach((d, i) =>
          luego(
            () => {
              d.classList.add('c');
              d.querySelector('span').textContent = i + 1;
              di(String(i + 1));
            },
            500 + i * 750,
          ),
        );
        return di(_('Mira bien. ¿Cuál tiene más?', 'Look closely. Which has more?'));
      }
      if (k === 'diez') {
        const v = [...m.querySelectorAll('.diez>div')].filter((d) => !d.innerHTML);
        v.forEach((d, i) =>
          luego(
            () => {
              d.innerHTML = `<b style="font-size:30px;color:#e5533d">${i + 1}</b>`;
              nota(400 + i * 50);
              di(String(i + 1));
            },
            500 + i * 750,
          ),
        );
        return;
      }
      obs.forEach((d, i) =>
        luego(
          () => {
            if (cu !== i) return;
            d.classList.add('c');
            d.querySelector('span').textContent = ++cu;
            nota(380 + cu * 45);
            di(String(cu));
          },
          500 + i * 750,
        ),
      );
    };
    on('.ops button', (x) => (+x.dataset.v === r ? (x.classList.add('si'), ok()) : mal(x)));
    on('button.gr', (x, i) => ([a, b][i] === r ? ok() : mal(x)));
    m.querySelector('main button,.ops button,button.gr')?.focus({ preventScroll: true });
  }
  const PR = data.projects.map((p) => ({
    ...p,
    t: p.t.map(clean),
    r: p.r.map(clean),
    a: p.a.map(clean),
    x: p.x.map(clean),
    q: p.q.map(clean),
    n: p.n.map((list) => list.map(clean)),
    p: p.p.map(([flag, es, en]) => [flag, clean(es), clean(en)]),
  }));
  const SE = () => data.week;
  const url = (id) => new URL('mochi-play?science_photo=' + id, root).href;
  const attemptName = (n) =>
    _(
      ['Primera vez', 'Segunda vez', 'Tercera vez'][n - 1] || n + 'ª vez',
      ['First time', 'Second time', 'Third time'][n - 1] || 'Try ' + n,
    );
  function photos(p) {
    const n = Number(data.runs[p.k]?.attempt || 1);
    const shots = data.photos.filter((f) => f.project === p.k);
    const label = (d) => (p.d.length > 1 ? _('Día ', 'Day ') + d : _('El resultado', 'The result'));
    const current = p.d
      .map((d) => {
        const f = shots.find((x) => Number(x.day) === d && Number(x.attempt) === n);
        const input = (camera) =>
          '<span class="capture">' +
          (camera ? _('Cámara', 'Camera') : _('Galería', 'Gallery')) +
          '<input type="file" accept="image/*" ' +
          (camera ? 'capture="environment"' : '') +
          ' data-d="' +
          d +
          '"></span>';
        return (
          '<div class="photo-choice"><label class="' +
          (f ? 'y' : '') +
          '">' +
          (f ? '<img alt="" src="' + url(f.id) + '">' : CAM) +
          '<span>' +
          label(d) +
          '</span></label>' +
          input(true) +
          input(false) +
          '</div>'
        );
      })
      .join('');
    const prior = shots
      .filter((f) => Number(f.attempt) < n)
      .map(
        (f) =>
          '<figure><img src="' +
          url(f.id) +
          '" alt=""><figcaption>' +
          attemptName(Number(f.attempt)) +
          ' · ' +
          label(f.day) +
          '</figcaption></figure>',
      )
      .join('');
    return current + '</div><div class="history">' + prior + '</div><div>';
  }
  async function imageFile(file) {
    const img = new Image();
    const url = URL.createObjectURL(file);
    try {
      img.src = url;
      await img.decode();
      const scale = Math.min(1, 1600 / Math.max(img.width, img.height));
      const buf = document.createElement('canvas');
      buf.width = Math.max(1, Math.round(img.width * scale));
      buf.height = Math.max(1, Math.round(img.height * scale));
      buf.getContext('2d').drawImage(img, 0, 0, buf.width, buf.height);
      return await new Promise((resolve) => buf.toBlob(resolve, 'image/jpeg', 0.91));
    } finally {
      URL.revokeObjectURL(url);
    }
  }
  function ciencias() {
    const s = SE() % PR.length,
      p = PR[s],
      ot = PR.map((x, i) => [x, i]).filter((q) => q[1] !== s);
    pon(
      _('Ciencias en casa', 'Science at home'),
      `<button class="hoyp tj"><div class="dib" style="background:${p.f}">${esc(ESCENA[p.k] ? p.k : 'frasco')}</div><div><span class="tag">${_('El proyecto de esta semana', 'This week’s project')}</span><h2>${_(...p.t)}</h2><p>${_(...p.r)}</p><span class="gran" style="display:inline-block">${_('Empezar', 'Start')}</span></div></button><h3>${_('Más proyectos', 'More projects')}</h3><div class="py">${ot.map(([x]) => `<button><div class="dib" style="background:${x.f}">${esc(ESCENA[x.k] ? x.k : 'frasco')}</div><b>${_(...x.t)}</b><span>${data.runs[x.k] && !Number(data.runs[x.k].finished) ? _('Continuar', 'Continue') : G.e['c' + x.k] ? est3(1).replace('<svg', '<svg style="width:17px;vertical-align:-2px"') + ' ' + _('Ya lo hiciste. Repítelo cuando quieras.', 'You did it. Repeat it any time.') : _(...x.r)}</span></button>`).join('')}</div>`,
      inicio,
    );
    on('.hoyp', () => proyecto(s));
    on('.py button', (b, i) => proyecto(ot[i][1]));
  }
  function proyecto(n) {
    const p = PR[n],
      k = 'p' + p.k;
    const H = G.e[k] || [];
    pon(
      _(...p.t),
      `<div class="hoyp tj" style="margin-bottom:16px"><div class="dib" style="background:${p.f}">${esc(p.k)}</div><div><p style="font-size:20px">${_(...p.r)}</p><b>${_('Van a necesitar', 'You will need')}</b><ul style="padding:6px 0 0 22px">${_(
        ...p.n,
      )
        .map((x) => `<li>${x}</li>`)
        .join(
          '',
        )}</ul></div></div><p class="nota"><b>${_('Para el adulto: ', 'For the grown-up: ')}</b>${_(...p.a)}</p><h3>${_('Paso a paso', 'Step by step')}</h3>${p.p.map((q, i) => `<button class="paso tj${H.includes(i) ? ' y' : ''}"><i>${H.includes(i) ? '✓' : i + 1}</i><div><p>${_(q[1], q[2])}</p><small class="${q[0] ? 'ad' : ''}">${q[0] ? _('Con un adulto', 'With a grown-up') : _('Te toca a ti', 'Your turn')}</small></div></button>`).join('')}<div class="habla tj"><img alt="" src="${MOCHI}"><div><b>${_('Mochi pregunta', 'Mochi asks')}</b><br>${_(...p.q)}</div></div><h3>${_('Tus fotos', 'Your photos')}</h3><div class="dias">${photos(p)}</div><p class="nota" style="margin-top:14px">${_('Toma la foto al experimento, sin que salga la cara.', 'Take the photo of the experiment, with no faces in it.')}</p><div style="display:grid;justify-items:center;gap:12px;margin-top:18px"><button class="gran" id="fi">${_('¡Terminamos!', 'We finished!')}</button><button class="sec" id="re">${_('Empezar de nuevo', 'Start over')}</button></div>`,
      ciencias,
    );
    on('.paso', (b, i) => {
      const h = new Set(G.e[k] || []);
      h.has(i) ? h.delete(i) : h.add(i);
      G.e[k] = [...h];
      send('steps', { project: p.k, steps: JSON.stringify(G.e[k]) });
      guarda();
      di(_(p.p[i][1], p.p[i][2]));
      nota(520 + i * 60);
      const y = h.has(i);
      b.classList.toggle('y', y);
      b.querySelector('i').textContent = y ? '✓' : i + 1;
    });
    m.querySelectorAll('input').forEach(
      (q) =>
        (q.onchange = async () => {
          if (!q.files[0]) return;
          const picture = await imageFile(q.files[0]).catch(() => null);
          if (!picture || !(await send('photo', { project: p.k, day: q.dataset.d, picture })))
            return di(_(...p.q));
          if (!q.isConnected) return;
          bien();
          const y = scrollY;
          proyecto(n);
          scrollTo(0, y);
          aviso(_('¡Foto guardada!', 'Photo saved!'));
          const last = data.photos.find(
            (f) =>
              f.project === p.k &&
              Number(f.day) === Number(q.dataset.d) &&
              Number(f.attempt) === Number(data.runs[p.k].attempt),
          );
          const answer = last?.comment || _(...p.q);
          m.querySelector('.habla div').lastChild.textContent = answer;
          di(answer);
        }),
    );
    $('fi').onclick = async () => {
      if (!(await send('finish', { project: p.k }))) return;
      G.e['c' + p.k] = 1;
      G.s = data.s - 3;
      premio(
        _('¡Eres un científico!', 'You are a scientist!'),
        _(...p.x),
        [
          [_('Ver más proyectos', 'See more projects'), ciencias],
          [_('Quedarme aquí', 'Stay here'), () => {}],
        ],
        3,
      );
    };
    $('re').onclick = async () => {
      if (!(await send('restart', { project: p.k }))) return;
      delete G.e[k];
      delete G.e['c' + p.k];
      proyecto(n);
    };
  }
  guarda();
  ({ paint: colorear, write: escribir, numbers: numeros, science: ciencias })[config.entry]();
})();
