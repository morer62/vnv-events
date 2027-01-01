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
  const G = { e: data.e, s: data.s || 0 };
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
  let resize = null, canvasObserver = null, paintSheet = null, saveDrawing = null;
  window.addEventListener('resize', () => resize?.());
  // Keep the child's pace independent from the voice. Each clip finishes before
  // the next one starts, even when several letters are traced in quick succession.
  const reading = [];
  let readingId = 0, readingPaused = false;
  const letterName = letter => letter.toUpperCase().replace(/[ÁÉÍÓÚÜ]/g, vowel => vowel.normalize('NFD')[0]);
  function readNext() {
    if (!reading.length || readingPaused || document.hidden) return;
    const {text, position} = reading[0];
    if (position !== undefined) markLetters(position);
    tell('write-voice', {text, id: ++readingId});
  }
  function readLetter(text, position) {
    reading.push({text, position});
    if (reading.length === 1) readNext();
  }
  function afterReading(finish) {
    if (reading.length) reading.at(-1).finish = finish;
    else finish();
  }
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) readingId++;
    else readNext();
  });
  window.addEventListener('message', (event) => {
    if (event.origin !== window.origin || event.source !== parent) return;
    if (event.data?.type === 'write-spoken' && event.data.id === readingId && reading.length) {
      const {finish} = reading.shift();
      finish?.();
      readNext();
    }
    if (event.data?.type === 'routine') {
      readingPaused = event.data.paused;
      if (readingPaused) readingId++;
      else readNext();
    }
    if (event.data?.type==='routine' && event.data.paused) {
      lessonPlayer?.pause();
      window.MochiPaintFilm?.close();
      // The server blocks workshop writes during a family pause.
      if (!event.data.family) saveDrawing?.();
      A?.suspend();
    } else if (event.data?.type==='routine') {
      A?.resume();
      requestAnimationFrame(() => {
        resize?.();
        if (event.data.family) saveDrawing?.();
      });
    }
    if (event.data?.type==='write-word' && config.entry==='write' && /^[\p{L}]{1,24}$/u.test(event.data.word)) {
      const word=event.data.word;
      escribeP(word,null,()=>{
        G.e.pal=(G.e.pal||0)+1;
        complete('pal',word);
        escribir();
      },escribir);
    }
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
    if (config.entry === 'write') {
      reading.length = 0;
      readingId++;
      tell('write-stop');
    }
    reloj.forEach(clearTimeout);
    reloj = [];
    cancelAnimationFrame(cuadro);
    resize = null;
    canvasObserver?.disconnect();
    thumbnails?.disconnect();
    canvasObserver = null;
    $('t').textContent = t;
    lessonPlayer?.release();
    window.MochiPaintFilm?.show(null);
    paintSheet = null;
    saveDrawing = null;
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
    if (window.MochiPaintFilm?.close()) return;
    const dialog = document.querySelector('.bien');
    if (dialog) {
      dialog.remove();
      if (config.entry === 'numbers') numeros();
      if (config.entry === 'write') atras?.();
    } else if (atras) atras();
    else aviso(_('Aquí vuelve al inicio del niño', 'This goes back to the child’s home'));
  };
  addEventListener('keydown', (e) => {
    if (e.key === 'OK') {
      e.preventDefault();
      document.activeElement.click();
    }
    if ($('paint-film')?.open) return;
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
  const {dedo,TR}=window.MochiWriting;
  /* ---------- COLOREAR ---------- */
  const ci = (x, y, r) => `M${x - r} ${y}a${r} ${r} 0 1 0 ${2 * r} 0a${r} ${r} 0 1 0 ${-2 * r} 0Z`;
  const HOJ = [
    [
      ['Pez de rayas', 'Striped fish'],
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
      ['Mariposa con lunares', 'Spotted butterfly'],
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
      ['Cohete y estrellas', 'Rocket and stars'],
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
      ['Margarita', 'Daisy'],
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
    window.MochiPaintFilm?.show(sheet[0], { ...data, ...window.frameElement?.mochiAudio });
    $('t').textContent = name;
    $('c').setAttribute('aria-label', name);
    $('v').innerHTML = FL + _('Volver', 'Back');
    const labels = colors();
    m.querySelectorAll('.col').forEach((button, i) => button.setAttribute('aria-label', labels[i]));
    for (const [id, tool] of Object.entries(paintTools)) {
      const button = $(id);
      button.title = _(...tool.name);
      button.setAttribute('aria-label', button.title);
    }
    $('gr').setAttribute('aria-label', _('Tamaño del trazo', 'Stroke size'));
    $('gr').title = $('gr').getAttribute('aria-label');
    $('de').setAttribute('aria-label', _('Deshacer', 'Undo'));
    $('li').setAttribute('aria-label', _('Listo', 'Done'));
  }
  const mini = (h) =>
    `<svg viewBox="0 0 100 100">${h[1].length ? h[1].map((d, i) => `<path d="${d}" fill="${h[4]?.[i] || CO[(i * 3 + 1) % 7]}" stroke="#1B3A4B" stroke-width="2.600" stroke-linejoin="round"/>`).join('') + h[2].map(([x, y]) => `<circle cx="${x}" cy="${y}" r="3" fill="#1b2433"/>`).join('') : '<path d="M14 66C26 18 40 24 48 50S76 78 86 30" fill="none" stroke="#ff7ab8" stroke-width="7" stroke-linecap="round"/>'}</svg>`;
  const paintTools = {
    pencil: {
      name: ['Lápiz fino', 'Thin pencil'],
      icon: '<path d="M5 25 8 18 23 3 29 9 14 24Z" fill="#facd52"/><path d="M5 25 8 18 14 24Z" fill="#ffe2bb"/><path d="M5 25 7 21 9 24Z" fill="currentColor"/><path d="M20 6 26 12"/>'
    },
    marker: {
      name: ['Lápiz grueso', 'Thick pencil'],
      icon: '<path d="M4 28 6 18 21 3Q23 1 25 3L30 8Q32 10 30 12L15 27Z" fill="#42b4a1"/><path d="M4 28 6 18 15 27Z" fill="#ffe2bb"/><path d="M4 28 5 22 10 27Z" fill="currentColor"/><path d="M18 6 27 15"/>'
    },
    spray: {
      name: ['Aerosol de salpicaduras', 'Speckled spray'],
      icon: '<rect x="4" y="12" width="16" height="17" rx="3" fill="#ad90ef"/><path d="M7 12V9H17V12M10 9V5H15V9M4 18H20V23H4Z" fill="#fff"/><g fill="#7c4ddb" stroke="none"><circle cx="21" cy="6" r="1.8"/><circle cx="27" cy="3" r="1.7"/><circle cx="26" cy="10" r="2"/><circle cx="30" cy="16" r="1.4"/><circle cx="23" cy="15" r="1.2"/></g>'
    },
    eraser: {
      name: ['Borrador', 'Eraser'],
      icon: '<path d="M3 18 18 3Q20 1 22 3L30 11Q32 13 30 15L16 29H12L3 20Q2 19 3 18Z" fill="#fa8db1"/><path d="M3 18 10 11 21 22 14 29H12L3 20Z" fill="#fff"/><path d="M14 29H29"/>'
    }
  };
  const toolButtons = Object.entries(paintTools).map(([id, tool]) =>
    `<button class="ic tool" id="${id}" aria-pressed="${id === 'pencil'}"><svg viewBox="0 0 34 34" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">${tool.icon}</svg></button>`
  ).join('');

  if (config.entry === 'paint') {
    guarda();
    HOJ.push(...window.MochiColoringPages);
    window.MochiArt.include(data.templates || []);
    for (const item of Object.values(window.MochiArt.templates)) {
      const shape = item.parts.map((part) => {
        const p = new Path2D();
        p.addPath(part.path, new DOMMatrix().scale(100 / 480));
        return p;
      });
      HOJ.push([[item.es, item.en], shape, [], item]);
    }
  }
  let thumbnails, galleryScroll = 0, lastSheet;
  function colorear() {
    const locale = _('es', 'en');
    const collator = new Intl.Collator(locale, { sensitivity: 'base' });
    const groups = new Map();
    for (const [i, sheet] of HOJ.entries()) {
      const name = _(...sheet[0]);
      const letter = name[0].toLocaleUpperCase(locale).normalize('NFD').replace(/\u0301/g, '').normalize('NFC');
      if (!groups.has(letter)) groups.set(letter, []);
      groups.get(letter).push({ name, i });
    }
    const sections = [...groups].sort(([a], [b]) => collator.compare(a, b)).map(([letter, sheets]) => {
      const buttons = sheets.sort((a,b) => collator.compare(a.name, b.name)).map(({name, i}) =>
        `<button class="bola" data-sheet="${i}"><i aria-hidden="true"></i>${clean(name)}</button>`
      ).join('');
      return `<section><h2>${clean(letter)}</h2><div class="bolas">${buttons}</div></section>`;
    });
    pon(_('¿Qué pintamos?', 'What shall we paint?'), sections.join(''), inicio);
    m.className = 'coloring-catalog';
    if (lastSheet !== undefined) {
      requestAnimationFrame(() => {
        const previous = m.querySelector('[data-sheet="' + lastSheet + '"]');
        if (!previous) return;
        scrollTo(0, galleryScroll);
        previous.focus({ preventScroll: true });
      });
    }
    const preview = (button) => {
      const sheet = HOJ[button.dataset.sheet];
      button.firstElementChild.innerHTML = icon(sheet);
    };
    if ('IntersectionObserver' in window) {
      thumbnails = new IntersectionObserver((entries, observer) => {
        for (const { target, isIntersecting } of entries) {
          if (!isIntersecting) continue;
          preview(target);
          observer.unobserve(target);
        }
      }, { rootMargin: '450px' });
    }
    on('.bola', (button) => {
      galleryScroll = window.scrollY;
      lastSheet = Number(button.dataset.sheet);
      pinta(lastSheet);
    });
    for (const button of m.querySelectorAll('.bola')) {
      if (thumbnails) thumbnails.observe(button);
      else preview(button);
    }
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
    let col = 0, gr = 2.5, tool = 'pencil', lastTool = tool;
    pon(
      '',
      `<div class="fija"><div class="hoja tj"><canvas id="c"></canvas></div><div class="tray tj">${CO.map((c, i) => `<button class="col${i ? '' : ' a'}" style="background:${c}"></button>`).join('')}</div><div class="hr">${toolButtons}<button class="ic" id="gr"></button><button class="ic" id="de">${I('M9 14 4 9l5-5M4 9h10a6 6 0 0 1 0 12h-3')}</button><button class="ic v" id="li">${I('M5 13l5 5L20 6')}</button></div></div>`,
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
    saveDrawing=save;
    const di_ = () => {
      const D = Math.min(2, devicePixelRatio || 1),
        r = c.getBoundingClientRect(),
        width = Math.round(r.width * D),
        height = Math.round(r.height * D);
      // Ignore temporary zero-sized frames during orientation and dialog changes.
      if (Math.min(r.width, r.height) < 24 || (p && c.width === width && c.height === height)) return;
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
    const radius = () => tool === 'marker' || tool === 'eraser' ? gr * 2 : gr;
    function spray(a, b) {
      q.fillStyle = CO[col];
      q.beginPath();
      for (let i = 0; i < 22; i++) {
        const angle = Math.random() * Math.PI * 2;
        const distance = Math.sqrt(Math.random()) * gr * 2.6;
        const px = a + Math.cos(angle) * distance, py = b + Math.sin(angle) * distance;
        const size = 0.18 + Math.random() * 0.62;
        q.moveTo(px + size, py);
        q.arc(px, py, size, 0, Math.PI * 2);
      }
      q.fill();
    }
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
        if (tool !== 'eraser') recorta(z);
        if (tool === 'spray') {
          const steps = Math.ceil(Math.hypot(a - u[0], b - u[1]) / gr);
          for (let step = 1; step <= steps; step++) {
            spray(u[0] + (a - u[0]) * step / steps, u[1] + (b - u[1]) * step / steps);
          }
        } else {
          q.strokeStyle = tool === 'eraser' ? '#fff' : CO[col];
          q.lineWidth = radius() * 2;
          q.beginPath();
          q.moveTo(...u);
          q.lineTo(a, b);
          q.stroke();
        }
        q.restore();
        u = [a, b];
        ve();
      },
      (cancelled) => {
        if (!u) return;
        if (!cancelled && lar < 1.5) {
          q.save();
          if (tool !== 'eraser') recorta(z);
          q.fillStyle = tool === 'eraser' ? '#fff' : CO[col];
          if (tool === 'spray') spray(...ini);
          else {
            q.beginPath();
            q.arc(...ini, radius(), 0, 7);
            q.fill();
          }
          q.restore();
          nota(440 + col * 50, 0.18);
        }
        u = null;
        ve();
        save();
      },
    );
    function selectTool(id) {
      tool = id;
      if (tool !== 'eraser') lastTool = id;
      for (const button of m.querySelectorAll('.tool')) {
        button.setAttribute('aria-pressed', String(button.id === tool));
      }
    }
    on('.tool', (button) => selectTool(button.id));
    on('.col', (b, i) => {
      if (tool === 'eraser') selectTool(lastTool);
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
    resize = di_;
    resize();
    canvasObserver = new ResizeObserver(di_);
    canvasObserver.observe(c);
  }
  function cuaderno(c,filas,alFin,alPaso) {
    return window.MochiWriting.cuaderno(c,filas,alFin,alPaso,{
      nota,bien,
      onResize:fn=>{resize=fn;},
      onFrame:id=>{cuadro=id;}
    });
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
        [fig(8), _('Completar palabras', 'Complete words')],
        [DIB.esc, _('Escribir letras', 'Write letters')],
        [`<img alt="" src="${MOCHI}">`, _('Mi nombre', 'My name')],
      ]
        .map((b) => `<button class="bola"><i>${b[0]}</i>${b[1]}</button>`)
        .join('')}</div>`,
      inicio,
    );
    on('.bola', (b, i) => [() => palabra(G.e.pal || 0), letras, nombre][i]());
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
    if (!pg) di(L);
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
        afterReading(() => {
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
        }),
      () => readLetter(L),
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
  function markLetters(i) {
    m.querySelectorAll('.pal u').forEach((u, j) => (u.className = j < i ? 'ya' : j === i ? 'hoy' : ''));
  }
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
      _('Completa la palabra', 'Complete the word'),
      `${cab(f, p, 0)}<div class="fich" style="margin-top:26px">${mz.map((c) => `<button>${c}</button>`).join('')}</div>`,
      escribir,
    );
    di(p);
    on('.fich button', (b) => {
      if (b.textContent === L[i]) {
        b.disabled = true;
        i++;
        nota(440 + i * 70);
        markLetters(i);
        if (i === L.length) {
          bien();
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
        di(letterName(L[i]));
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
        // Read the whole spelling again, highlighting each letter, then say the word.
        L.forEach((letter, index) => readLetter(letterName(letter), index));
        readLetter(p, L.length);
        afterReading(() => {
          fiesta();
          fin();
        });
      },
      (i) => {
        markLetters(i);
        readLetter(letterName(L[i - 1]));
      },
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

  function numberFeedback(correct, text) {
    m.querySelector('.number-feedback')?.remove();
    const feedback = document.createElement('div');
    feedback.className = 'number-feedback' + (correct ? ' good' : ' retry');
    feedback.setAttribute('role','status');
    const face = document.createElement('span');
    face.setAttribute('aria-hidden','true');
    face.innerHTML = '<svg viewBox="0 0 44 44"><circle cx="22" cy="22" r="21" fill="#ffcf51"/>' +
      '<circle cx="15" cy="17" r="2.5"/><circle cx="29" cy="17" r="2.5"/>' +
      '<path d="' + (correct ? 'M12 25Q22 39 32 25' : 'M12 32Q22 20 32 32') +
      '" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" fill="none"/></svg>';
    feedback.append(face,document.createTextNode(text));
    if (correct && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
      for (let i = 0; i < 22; i++) {
        const piece = document.createElement('i');
        piece.style.setProperty('--x', (i % 2 ? 1 : -1) * (40 + Math.random() * 210) + 'px');
        piece.style.setProperty('--y', (Math.random() * 160 - 80) + 'px');
        piece.style.background = CO[i % 7];
        feedback.append(piece);
      }
    }
    m.append(feedback);
    luego(()=>feedback.remove(),correct ? 2100 : 1750);
  }
  const lessons = [
    ['add', _('Sumar', 'Add'), '+', 'junta'],
    ['subtract', _('Restar', 'Subtract'), '−', 'quita'],
    ['compare', _('Comparar', 'Compare'), '>', 'mas'],
    ['groups', _('Multiplicar', 'Multiply'), '×', 'groups'],
    ['share', _('Dividir', 'Divide'), '÷', 'share'],
    ['ten', _('Llegar a 10', 'Make 10'), '10', 'diez']
  ];
  let lessonPlayer = null;
  function lessonList() {
    const items = lessons.map(([key, name, symbol]) =>
      `<button data-lesson="${key}"><strong>${symbol}</strong><span>${name}</span><small>3:16</small></button>`
    ).join('');
    pon(_('Aprende con videos', 'Learn with videos'), `<div class="math-list">${items}</div>`, numeros);
    on('[data-lesson]', (button,index) => watchLesson(lessons[index]));
  }

  function watchLesson([key, name, , practice]) {
    pon(name, `<section class="math-video">
      <video playsinline muted preload="none" disablepictureinpicture></video>
      <div class="lesson-caption"></div>
      <div role="status"></div>
      <div class="lesson-controls">
        <button class="gran v" id="lesson-toggle"></button>
        <button class="gran" id="lesson-play" hidden>${_('¡Jugar!', 'Play!')}</button>
      </div>
    </section>`, lessonList);
    const video = m.querySelector('video');
    const narration = new Audio();
    const play = $('lesson-toggle');
    const start = $('lesson-play');
    const status = m.querySelector('[role=status]');
    const captions = window.MochiMathLessons[key];
    const caption = m.querySelector('.lesson-caption');
    let paragraph = -1;
    const profile = window.frameElement?.mochiAudio || data;
    const volume = Math.min(1,Math.max(0,Number(profile.volume)/100));
    const voice = volume && profile.guide_voice !== false;
    const pause = () => { video.pause(); narration.pause(); };
    const release = () => {
      pause();
      for (const media of [video,narration]) {
        media.removeAttribute('src');
        media.load();
      }
      lessonPlayer = null;
    };
    lessonPlayer = {pause, release};
    video.src = config.base + 'videos/math-' + key + '.mp4';
    if (voice) {
      narration.src = config.base + 'audio/math-' + key + '-' + _('es', 'en') + '.mp3';
      narration.volume = volume;
    }
    const failed = () => {
      pause();
      status.textContent = _('Vuelve a intentarlo.', 'Try again.');
      play.textContent = _('Reintentar', 'Retry');
    };
    const resume = () => {
      tell('speak', '');
      if (video.error) video.load();
      status.textContent = _('Un momento…', 'One moment…');
      video.play().catch(error => { if (error.name !== 'AbortError') failed(); });
    };
    video.onplaying = () => {
      status.textContent = '';
      play.textContent = _('Pausa', 'Pause');
      if (voice) {
        narration.currentTime = video.currentTime;
        narration.play().catch(() => {});
      }
    };
    video.onwaiting = () => narration.pause();
    video.onpause = () => {
      narration.pause();
      play.textContent = _('Continuar', 'Continue');
    };
    video.onerror = failed;
    video.onended = () => {
      pause();
      play.textContent = _('Ver de nuevo', 'Watch again');
      start.hidden = false;
      start.focus({preventScroll:true});
    };
    video.ontimeupdate = () => {
      if (!video.paused && !narration.paused && Math.abs(video.currentTime - narration.currentTime)>0.35) {
        narration.currentTime = video.currentTime;
      }
      const step = Math.min(captions.length - 1, Math.floor(video.currentTime / 14));
      if (step !== paragraph) {
        caption.textContent = _(...captions[step]);
        paragraph = step;
      }
      start.hidden = video.currentTime < 182;
    };
    play.onclick = () => video.paused ? resume() : pause();
    start.onclick = () => serie(practice);
    video.onclick = () => {
      if (!start.hidden) start.click();
      else play.click();
    };
    resume();
  }
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) lessonPlayer?.pause();
  });
  window.addEventListener('pagehide', () => lessonPlayer?.release());

  function numeros() {
    guarda();
    const cards = NU.map(([k, t], i) => {
      const done = terminado(k);
      const badge = done ? '✓ ' + totalNiveles + '/' + totalNiveles : textoNivel(k);
      return `<button class="bola"><i>${icn[i]}</i>${t}<small class="${done ? 'done' : ''}">${badge}</small></button>`;
    });
    const videos = `<button class="learn-videos"><svg viewBox="0 0 32 32" aria-hidden="true"><rect x="1" y="4" width="30" height="24" rx="7" fill="#ffe27b"/><path fill="#1b3a4b" d="M13 10L23 16 13 22Z"/></svg>${_('Aprende con videos', 'Learn with videos')}</button>`;
    pon(_('Números', 'Numbers'), videos + `<div class="bolas">${cards.join('')}</div>`, inicio);
    on('.learn-videos', lessonList);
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
        di(_('¡Muy bien!', 'Great job!'));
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
    const grouping = k === 'groups' || k === 'share';
    const name = grouping ? lessons.find(item => item[3] === k)[1] : NU.find(item => item[0] === k)[1];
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
      if (grouping) {
        a = az(2, 4);
        b = az(1, 4);
        r = k === 'groups' ? a * b : b;
      } else if (k === 'junta') {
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
    if (grouping) {
      t = k === 'groups' ? _('¿Cuántos hay en total?', 'How many in all?') : _('¿Cuántos recibe cada uno?', 'How many for each?');
      const expression = k === 'groups' ? a + ' × ' + b : (a * b) + ' ÷ ' + a;
      h = `<div class="group-question">${expression} = ?</div>` +
        Array.from({length:a}, () => `<div class="gr">${rep(b)}</div>`).join('');
    } else if (k === 'contar') {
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
      name,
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
      const praise = q % 2 ? _('¡Lo lograste!', 'You did it!') : _('¡Muy bien!', 'Great job!');
      numberFeedback(true, praise);
      const result = grouping
        ? (k === 'groups' ? [a, _('por', 'times'), b] : [a*b, _('entre', 'divided by'), a])
            .concat([_('es igual a', 'equals'), r]).join(' ')
        : ['junta', 'quita', 'diez'].includes(k)
        ? [a, k === 'quita' ? _('menos', 'minus') : _('más', 'plus'), k === 'diez' ? r : b,
          _('es igual a', 'equals'), k === 'diez' ? 10 : r].join(' ')
        : String(r);
      m.querySelectorAll('button').forEach((x) => (x.disabled = true));
      const next = () => {
        if (q < 4) return serie(k, q + 1, fa);
        if (grouping) {
          premio(_('¡Muy bien!', 'Great job!'), _('¡Completaste los cinco retos!', 'You finished all five challenges!'),
            [verNumeros, [_('Practicar de nuevo', 'Practice again'), () => serie(k)]], 0);
          return;
        }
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
      };
      const round = m.querySelector('.pts');
      let finished = false;
      const advance = () => {
        if (finished || !round.isConnected) return;
        finished = true;
        next();
      };
      const started = Date.now();
      const after = event => {
        if (event.source !== parent || event.origin !== location.origin || event.data?.type !== 'answer-done') return;
        window.removeEventListener('message', after);
        luego(advance, Math.max(0, 1550 - (Date.now() - started)));
      };
      window.addEventListener('message', after);
      tell('answer', {praise, result});
      luego(() => {
        window.removeEventListener('message', after);
        advance();
      }, 8500);
    };
    const mal = (x) => {
      fa++;
      casi();
      const retry = _('Casi. ¡Inténtalo de nuevo!', 'Almost! Try again.');
      numberFeedback(false, retry);
      di(retry);
      x.classList.remove('no');
      void x.offsetWidth;
      x.classList.add('no');
      cu = 0;
      obs.forEach((d) => {
        d.classList.remove('c');
        d.querySelector('span').textContent = '';
      });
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
  const url = (id) => new URL('mochi-play?science_photo=' + id, root).href;
  const picture = p => esc(ESCENA[p.k] ? p.k : 'frasco');
  let viewedProject=null;
  window.addEventListener('message',event=>{
    if (event.source!==parent || event.origin!==window.origin || config.entry!=='science' || event.data?.type!=='science-update') return;
    Object.assign(data,event.data.science);
    if (viewedProject && data.runs[viewedProject.k]) experimento(viewedProject,false);
    else ciencias();
  });
  function ciencias() {
    viewedProject=null;
    const projects = PR.filter(p => data.runs[p.k]);
    if (!projects.length) {
      const message = _('Dile a tu papá o a tu mamá: ¡vamos a hacer un experimento!', 'Tell your mom or dad: let’s do an experiment!');
      pon(_('Ciencias', 'Science'), `<div class="science-empty">${picture(PR[0])}<h2>${message}</h2>
        <button class="gran" id="oi">${_('Oír otra vez', 'Hear it again')}</button></div>`, inicio);
      di(message);
      $('oi').onclick=()=>di(message);
      return;
    }
    pon(_('Mis experimentos', 'My experiments'), `<div class="py">${projects.map(p =>
      `<button><div class="dib" style="background:${p.f}">${picture(p)}</div><b>${_(...p.t)}</b>
        ${data.runs[p.k].finished ? EST : ''}</button>`).join('')}</div>`, inicio);
    on('.py button', (button,i) => experimento(projects[i]));
  }
  function experimento(p,read=true) {
    viewedProject=p;
    const run=data.runs[p.k];
    const note=run.observation || p.r[LANG];
    const photos=data.photos.filter(f=>f.project===p.k && f.attempt===run.attempt);
    const gallery=photos.length ? photos.map(f=>`<figure><img alt="" src="${url(f.id)}">
      <figcaption>${p.d.length>1 ? _('Día ','Day ')+f.day : _('¡Así quedó!', 'Here it is!')}</figcaption></figure>`).join('') : picture(p);
    pon(_(...p.t),`<div class="science-photos">${gallery}</div><button class="nota" id="no">${I('M4 9v6h4l5 4V5L8 9zM16 9a5 5 0 0 1 0 6M19 6a8 8 0 0 1 0 12')}
      <span>${run.observation ? clean(note) : note}</span></button>`,ciencias);
    if (read) di(_(...p.t)+'. '+note);
    $('no').onclick=()=>di(note);
  }
  ({ paint: colorear, write: escribir, numbers: numeros, science: ciencias })[config.entry]();
})();
