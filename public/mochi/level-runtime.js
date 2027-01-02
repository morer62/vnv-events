// Shared map, audio and controls for the canvas games. Progress belongs to the parent player.
(() => {
  'use strict';
  const $ = (id) => document.getElementById(id);
  const cv = $('c'),
    g = cv.getContext('2d');
  const MOCHI = document.body.dataset.art;
  const LANG = document.documentElement.lang;
  // An offline frame shares the player's voice engine and microphone lifecycle.
  const voiceEngine = location.href === 'about:srcdoc' ? parent.MochiVoice : window.MochiVoice;
  const tell = (type, data = {}) => parent.postMessage({ type, ...data }, window.origin);
  let ready = false;
  let scene;
  let failed = false;
  const fail = () => {
    if (failed) return;
    failed = true;
    tell('load-error');
  };
  // A missing script or a failed draw must never leave a blank canvas.
  window.addEventListener('error', fail);
  window.addEventListener('unhandledrejection', fail);
  window.MochiVolver = () => tell('back');
  window.addEventListener('message', (event) => {
    if (event.source !== parent || event.origin !== window.origin) return;
    const payload = event.data;
    if (payload.type === 'init' && !ready) {
      ready = true;
      tell('loading', { percent: 25 });
      scene = setup(payload);
    } else if (payload.type === 'sync' && scene) scene.sync(payload);
    else if (payload.type === 'back' && scene) $('volver').click();
    else if (payload.type === 'focus' && scene) scene.focus();
    else if (payload.type==='routine' && scene) scene.suspend(payload.paused, payload.family);
  });
  window.addEventListener('DOMContentLoaded', () => {
    if (!window.MochiScene || !voiceEngine) return fail();
    tell('ready');
  }, { once: true });
  function setup({ progress, settings, demo, voice, place }) {
    const calma = settings.calm || matchMedia('(prefers-reduced-motion:reduce)').matches;
    const datos = progress;
    const pond = document.body.classList.contains('leap');
    const gameKey=document.body.dataset.game;
    const newGame=['blocks','color-balloons','tubos','autobuses','vuelta','neon','aventura','encierra','arcoiris','flight','fruit','buddies','pandilla','memoria','lengua'].includes(gameKey);
    const endless=newGame || ['brinca','fila'].includes(gameKey);
    const laps = !demo && !!datos.laps;
    if (laps && !place) place=datos.resume;
    // A fresh visit offers the saved level. An already open game can still resume on reload.
    const savedLevel = endless && !place && datos.playing > 0 ? datos.playing : null;
    const volume = Math.min(1, Math.max(0, settings.volume / 100));
    let mic = false,
      oye = false,
      heard = false,
      listenId = 0;
    let A,
      mas,
      mus,
      mudo = !volume,
      motor,
      motorG,
      paso = 0,
      prox = 0;
    const cancelVoice = () => {
      listenId++;
      oye = heard = false;
      voiceEngine.stop();
    };
    function escucha() {
      if (!mic || !oye) return false;
      if (heard) {
        resetVoice();
        return true;
      }
      if (!windowListening) {
        windowListening = true;
        const id = ++listenId;
        voiceEngine.listen(true, pond ? 3800 : 2400).then((result) => {
          if (id === listenId) heard = result;
        });
      }
      return false;
    }
    let windowListening = false;
    function resetVoice() {
      cancelVoice();
      windowListening = false;
    }
    function audio() {
      if (A) {
        A.resume();
        return;
      }
      if (!window.AudioContext && !window.webkitAudioContext) return;
      A = new (window.AudioContext || window.webkitAudioContext)();
      mas = A.createGain();
      mas.gain.value = mudo ? 0 : volume * 0.5;
      mas.connect(A.destination);
      mus = A.createGain();
      mus.gain.value = 0.32;
      mus.connect(mas);
      motor = A.createOscillator();
      motor.type = 'triangle';
      motorG = A.createGain();
      motorG.gain.value = 0;
      const f = A.createBiquadFilter();
      f.type = 'lowpass';
      f.frequency.value = 420;
      motor.connect(f).connect(motorG).connect(mas);
      motor.start();
    }
    function nota(f, d = 0.15, v = 0.2, tipo = 'sine', cuando = 0, des = mas, f2) {
      if (!A) return;
      const t = A.currentTime + cuando,
        o = A.createOscillator(),
        q = A.createGain();
      o.type = tipo;
      o.frequency.setValueAtTime(f, t);
      if (f2) o.frequency.exponentialRampToValueAtTime(f2, t + d);
      q.gain.setValueAtTime(0, t);
      q.gain.linearRampToValueAtTime(v, t + 0.01);
      q.gain.exponentialRampToValueAtTime(0.0001, t + d);
      o.connect(q).connect(des);
      o.start(t);
      o.stop(t + d + 0.02);
    }
    function ruido(d, v, f1, f2) {
      if (!A) return;
      const n = (A.sampleRate * d) | 0,
        b = A.createBuffer(1, n, A.sampleRate),
        x = b.getChannelData(0);
      for (let i = 0; i < n; i++) x[i] = (Math.random() * 2 - 1) * (1 - i / n);
      const s = A.createBufferSource(),
        q = A.createGain(),
        f = A.createBiquadFilter();
      f.type = 'bandpass';
      f.frequency.setValueAtTime(f1, A.currentTime);
      f.frequency.exponentialRampToValueAtTime(f2, A.currentTime + d);
      q.gain.value = v;
      s.buffer = b;
      s.connect(f).connect(q).connect(mas);
      s.start();
    }
    const ESC = [523, 587, 659, 784, 880, 1047, 1175, 1319, 1568, 1760];
    let racha = 0,
      rachaT = 0;
    const son = {
      estrella() {
        racha = J.t - rachaT < 0.9 ? Math.min(9, racha + 1) : 0;
        rachaT = J.t;
        nota(ESC[racha], 0.22, 0.22);
        nota(ESC[racha] * 2, 0.16, 0.07);
      },
      salto() {
        nota(280, 0.28, 0.2, 'sine', 0, mas, 760);
      },
      cae() {
        ruido(0.12, 0.25, 300, 120);
      },
      golpe() {
        ruido(0.35, 0.6, 500, 90);
        nota(190, 0.4, 0.25, 'triangle', 0, mas, 70);
      },
      turbo() {
        ruido(1.1, 0.5, 300, 3200);
        [392, 523, 659, 784].forEach((f, i) => nota(f, 0.25, 0.18, 'triangle', i * 0.07));
      },
      pasa() {
        nota(659, 0.12, 0.18, 'triangle');
        nota(988, 0.22, 0.18, 'triangle', 0.1);
      },
      charco() {
        ruido(0.45, 0.4, 1400, 350);
      },
      cuenta(f) {
        nota(f, 0.3, 0.25, 'triangle');
      },
      pierde() {
        [523, 440, 392, 330].forEach((f, i) => nota(f, 0.42, 0.2, 'triangle', i * 0.24));
      },
      publico() {
        for (let i = 0; i < 4; i++) setTimeout(() => ruido(1.3, 0.16, 900 + i * 250, 1900), i * 420);
        for (let i = 0; i < 34; i++)
          setTimeout(() => ruido(0.05, 0.2, 1500 + Math.random() * 1400, 900), i * 75 + Math.random() * 50);
      },
      cohete() {
        nota(300, 0.35, 0.07, 'sine', 0, mas, 1300);
        setTimeout(() => ruido(0.5, 0.22, 900, 160), 330);
      },
      meta() {
        [523, 659, 784, 1047, 784, 1047, 1319].forEach((f, i) => nota(f, 0.35, 0.22, 'triangle', i * 0.13));
      },
      bandera() { this.pasa(); },
      muelle() { this.salto(); },
      burbuja() { this.turbo(); },
      bum() {
        nota(330, 0.12, 0.2, 'square', 0, mas, 120);
      },
    };
    const BAJO = [131, 131, 175, 196, 110, 131, 175, 196],
      MEL = [
        659, 0, 784, 659, 587, 0, 523, 0, 698, 0, 880, 784, 659, 587, 0, 0, 440, 0, 523, 659, 587, 0, 523,
        440, 523, 0, 698, 659, 784, 0, 587, 0,
      ];
    /* ============ DIBUJOS ============ */
    const rr = (x, a, b, w, h, r) => {
      x.beginPath();
      if (typeof x.roundRect === 'function') return x.roundRect(a, b, w, h, r);
      // Older Android WebViews and Safari lack CanvasRenderingContext2D.roundRect.
      const limit = Math.min(w, h) / 2;
      const [tl, tr, br, bl] = (Array.isArray(r) ? r : [r, r, r, r]).map(n => Math.min(n, limit));
      x.moveTo(a + tl, b);
      x.arcTo(a + w, b, a + w, b + h, tr);
      x.arcTo(a + w, b + h, a, b + h, br);
      x.arcTo(a, b + h, a, b, bl);
      x.arcTo(a, b, a + w, b, tl);
      x.closePath();
    };
    const gr = (x, a, b, c, d, ...k) => {
      const q = x.createLinearGradient(a, b, c, d);
      k.forEach((v, i) => q.addColorStop(i / (k.length - 1), v));
      return q;
    };
    const rad = (x, a, b, r, ...k) => {
      const q = x.createRadialGradient(a - r * 0.35, b - r * 0.4, r * 0.08, a, b, r);
      k.forEach((v, i) => q.addColorStop(i / (k.length - 1), v));
      return q;
    };
    const S = {};
    function sp(n, w, h, f) {
      const c = document.createElement('canvas');
      c.width = w;
      c.height = h;
      const x = c.getContext('2d');
      x.lineJoin = x.lineCap = 'round';
      f(x, w, h);
      S[n] = c;
    }
    function bola(x, a, b, r, ...k) {
      x.fillStyle = rad(x, a, b, r, ...k);
      x.beginPath();
      x.arc(a, b, r, 0, 7);
      x.fill();
    }
    sp('estrella', 160, 160, (x) => {
      const p = (R, r, f) => {
        x.beginPath();
        for (let i = 0; i < 10; i++) {
          const a = -Math.PI / 2 + (i * Math.PI) / 5,
            q = i % 2 ? r : R;
          x.lineTo(80 + Math.cos(a) * q, 82 + Math.sin(a) * q);
        }
        x.closePath();
        x.fillStyle = f;
        x.fill();
        x.strokeStyle = f;
        x.lineWidth = 16;
        x.stroke();
      };
      p(62, 32, gr(x, 0, 10, 0, 150, '#ffb703', '#d97a00'));
      x.translate(0, -5);
      p(54, 27, gr(x, 0, 10, 0, 140, '#fff3a8', '#ffd23f', '#ffb703'));
      x.fillStyle = '#ffffffb0';
      x.beginPath();
      x.ellipse(62, 62, 9, 16, 0.6, 0, 7);
      x.fill();
    });
    /* paisaje */
    sp('arbol', 300, 380, (x) => {
      x.fillStyle = gr(x, 120, 0, 180, 0, '#a9744f', '#6f4529');
      rr(x, 130, 230, 40, 146, 14);
      x.fill();
      for (const [a, b, r] of [
        [88, 190, 72],
        [212, 190, 72],
        [150, 120, 96],
        [150, 220, 70],
      ])
        bola(x, a, b, r, '#b5e8a0', '#5fb86a', '#2f8052');
      for (const [a, b] of [
        [96, 160],
        [190, 110],
        [206, 206],
        [140, 196],
      ])
        bola(x, a, b, 13, '#ffb3a8', '#e5383b');
    });
    sp('vaca', 260, 200, (x) => {
      x.fillStyle = '#fff';
      rr(x, 40, 60, 160, 90, 40);
      x.fill();
      x.fillStyle = '#3a3f4c';
      x.beginPath();
      x.ellipse(90, 86, 28, 20, 0.3, 0, 7);
      x.ellipse(160, 118, 24, 17, 0, 0, 7);
      x.fill();
      x.fillStyle = '#e6e1da';
      for (const a of [58, 88, 150, 178]) {
        rr(x, a, 136, 18, 56, 8);
        x.fill();
      }
      bola(x, 206, 74, 38, '#fff', '#e6e1da');
      x.fillStyle = '#ffb9b0';
      x.beginPath();
      x.ellipse(214, 92, 25, 17, 0, 0, 7);
      x.fill();
      x.fillStyle = '#222';
      for (const a of [196, 220]) {
        x.beginPath();
        x.arc(a, 66, 5, 0, 7);
        x.fill();
      }
    });
    sp('palma', 320, 420, (x) => {
      x.strokeStyle = gr(x, 0, 120, 0, 410, '#c89a66', '#8a5a37');
      x.lineWidth = 30;
      x.beginPath();
      x.moveTo(150, 408);
      x.quadraticCurveTo(130, 260, 170, 130);
      x.stroke();
      for (let i = 0; i < 7; i++) {
        const a = -Math.PI + (i * Math.PI) / 6;
        x.strokeStyle = i % 2 ? '#2f9e66' : '#4cc27e';
        x.lineWidth = 26;
        x.beginPath();
        x.moveTo(170, 128);
        x.quadraticCurveTo(
          170 + Math.cos(a) * 90,
          128 + Math.sin(a) * 90 - 36,
          170 + Math.cos(a) * 138,
          150 + Math.sin(a) * 62 + 18,
        );
        x.stroke();
      }
      for (const a of [152, 184]) bola(x, a, 146, 17, '#b98457', '#6b4226');
    });
    sp('sombrilla', 280, 260, (x) => {
      x.fillStyle = '#e9e2d0';
      x.fillRect(135, 60, 10, 190);
      const c = ['#ff7a6e', '#fff', '#ff7a6e', '#fff', '#ff7a6e'];
      for (let i = 0; i < 5; i++) {
        x.fillStyle = c[i];
        x.beginPath();
        x.moveTo(140, 24);
        x.quadraticCurveTo(20 + i * 48, 40, 16 + i * 50, 122);
        x.quadraticCurveTo(41 + i * 50, 104, 66 + i * 50, 122);
        x.quadraticCurveTo(68 + i * 48, 40, 140, 24);
        x.fill();
      }
    });
    sp('pino', 260, 400, (x) => {
      x.fillStyle = '#7a5033';
      x.fillRect(114, 330, 32, 66);
      [
        [230, 150, 124],
        [150, 130, 104],
        [70, 110, 78],
      ].forEach(([y, h, w]) => {
        x.fillStyle = gr(x, 130 - w, 0, 130 + w, 0, '#6fc0a4', '#2c7a68');
        x.beginPath();
        x.moveTo(130, y - 60);
        x.lineTo(130 + w, y + h - 20);
        x.quadraticCurveTo(130, y + h + 10, 130 - w, y + h - 20);
        x.fill();
        x.fillStyle = '#fff';
        x.beginPath();
        x.moveTo(130, y - 60);
        x.lineTo(130 + w * 0.5, y + h * 0.32);
        x.quadraticCurveTo(140, y + h * 0.2, 130, y + h * 0.42);
        x.quadraticCurveTo(110, y + h * 0.2, 130 - w * 0.5, y + h * 0.32);
        x.fill();
      });
    });
    sp('nievito', 220, 300, (x) => {
      bola(x, 110, 220, 74, '#fff', '#eaf4ff', '#b7d0e6');
      bola(x, 110, 104, 54, '#fff', '#eaf4ff', '#b7d0e6');
      x.fillStyle = '#d62839';
      rr(x, 60, 142, 100, 20, 10);
      x.fill();
      x.fillStyle = '#222';
      for (const a of [92, 128]) {
        x.beginPath();
        x.arc(a, 94, 7, 0, 7);
        x.fill();
      }
      x.fillStyle = '#ff8c3a';
      x.beginPath();
      x.moveTo(110, 102);
      x.lineTo(150, 114);
      x.lineTo(110, 118);
      x.fill();
      x.fillStyle = '#34495e';
      rr(x, 72, 14, 76, 46, 8);
      x.fill();
      rr(x, 54, 52, 112, 12, 6);
      x.fill();
    });
    sp('paleta', 240, 400, (x) => {
      x.fillStyle = gr(x, 108, 0, 132, 0, '#fff', '#d8d8e6');
      x.fillRect(110, 200, 20, 196);
      bola(x, 120, 120, 108, '#ffd1e8', '#ff7ab8', '#d63c8a');
      x.strokeStyle = '#ffffffd0';
      x.lineWidth = 16;
      x.beginPath();
      for (let a = 0; a < 16; a += 0.2) {
        const r = 8 + a * 5.2;
        x.lineTo(120 + Math.cos(a) * r, 120 + Math.sin(a) * r);
      }
      x.stroke();
    });
    sp('helado', 240, 380, (x) => {
      x.fillStyle = gr(x, 60, 0, 180, 0, '#f5cd8f', '#c98a3d');
      x.beginPath();
      x.moveTo(44, 190);
      x.lineTo(196, 190);
      x.lineTo(120, 376);
      x.fill();
      bola(x, 78, 160, 58, '#fff6d6', '#ffe08a', '#e0ac3a');
      bola(x, 162, 160, 58, '#d9f7e4', '#8fdcb0', '#4ba876');
      bola(x, 120, 94, 62, '#ffe1ee', '#ff9cc8', '#d9609a');
      bola(x, 120, 26, 20, '#ff9a9a', '#d62839');
    });
    ['#5b6ee1', '#e0669b', '#3fa7a0', '#f09a4a'].forEach((c, i) =>
      sp('casa' + i, 320, 560, (x) => {
        const h = [470, 380, 530, 420][i],
          y = 560 - h;
        x.fillStyle = gr(x, 30, 0, 290, 0, c, '#1f2a4d');
        rr(x, 30, y, 260, h, [18, 18, 4, 4]);
        x.fill();
        for (let r = 0; (r < (h - 110) / 62) | 0; r++)
          for (let k = 0; k < 4; k++) {
            x.fillStyle = (r * 3 + k * 5 + i) % 4 ? '#ffe08a' : '#ffffff2e';
            rr(x, 54 + k * 56, y + 30 + r * 62, 38, 40, 7);
            x.fill();
          }
        x.fillStyle = '#12182f';
        rr(x, 130, 496, 60, 64, [14, 14, 0, 0]);
        x.fill();
        x.fillStyle = ['#7ee0ff', '#ffd84d', '#ff8fc4', '#b7f58a'][i];
        rr(x, 44, 470, 232, 18, 9);
        x.fill();
      }),
    );
    sp('farol', 120, 420, (x) => {
      x.fillStyle = '#8f9bc4';
      x.fillRect(54, 70, 12, 346);
      bola(x, 60, 52, 50, '#fff7d0cc', '#ffe08a66', '#ffe08a00');
      bola(x, 60, 52, 24, '#fff', '#ffe89a');
    });
    /* ============ MUNDOS ============ */
    const M = [
      {
        c: ['#4fb3f6', '#bfe8ff', '#fff3d9'],
        a: '#8bd48a',
        b: '#7cc97d',
        r: ['#5b6a7d', '#546375'],
        o: ['#fff', '#ff7a6e'],
        p: ['arbol', 'arbol', 'vaca', 'arbol', 'mochiCartel'],
        mon: ['#79c48c', '#5fae7b'],
      },
      {
        c: ['#22b8cf', '#a5f0f0', '#fff1c9'],
        a: '#ffe3a6',
        b: '#fbd891',
        r: ['#6a7488', '#636d81'],
        o: ['#fff', '#2fa8d8'],
        p: ['palma', 'sombrilla', 'palma', 'mochiCartel'],
        mon: ['#46c6cf', '#2aa9b8'],
      },
      {
        c: ['#1b1f4b', '#5a3f94', '#ff9d8a'],
        a: '#3a3f7a',
        b: '#343970',
        r: ['#3c4263', '#363c5b'],
        o: ['#ffd84d', '#ff6fae'],
        p: ['casa0', 'farol', 'casa1', 'casa2', 'farol', 'casa3'],
        mon: ['#39306f', '#2a2559'],
        luz: 1,
      },
      {
        c: ['#5aa9e6', '#cfeaff', '#ffffff'],
        a: '#f3faff',
        b: '#e3f0fa',
        r: ['#7388a0', '#6b8098'],
        o: ['#d62839', '#fff'],
        p: ['pino', 'pino', 'nievito', 'pino', 'mochiCartel'],
        mon: ['#c3dcef', '#a9c9e2'],
      },
      {
        c: ['#c77dff', '#ffc6e8', '#fff4d6'],
        a: '#ffcfe5',
        b: '#ffc2dd',
        r: ['#a86f86', '#a0687f'],
        o: ['#fff', '#7edcc0'],
        p: ['paleta', 'helado', 'paleta', 'mochiCartel'],
        mon: ['#f5a3cf', '#e58ac0'],
      },
    ];
    function azar(s) {
      return () => {
        s |= 0;
        s = (s + 0x6d2b79f5) | 0;
        let t = Math.imul(s ^ (s >>> 15), 1 | s);
        t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
      };
    }
    const ORDEN = [0, 1, 3, 4, 2]; // campo, playa, nieve, dulces, ciudad
    const IC = {
      m: '<svg viewBox="0 0 24 24" fill="none" stroke="#1B3A4B" stroke-width="2.4" stroke-linecap="round"><rect x="9" y="2.500" width="6" height="12" rx="3" fill="#1B3A4B"/><path d="M5 11.500a7 7 0 0 0 14 0M12 18.500V22"/></svg>',
      s: '<svg viewBox="0 0 24 24" fill="none" stroke="#1B3A4B" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M4 9.500v5h3.500L12 19V5L7.500 9.500z" fill="#1B3A4B"/><path d="M15.500 9a4.500 4.500 0 0 1 0 6M18.500 6.500a8.500 8.500 0 0 1 0 11"/></svg>',
      n: '<svg viewBox="0 0 24 24" fill="none" stroke="#1B3A4B" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M4 9.500v5h3.500L12 19V5L7.500 9.500z" fill="#1B3A4B"/><path d="m16 9.500 5 5M21 9.500l-5 5"/></svg>',
      e: '<svg viewBox="0 0 24 24"><path d="m12 1.500 3.200 6.700 7.300 1-5.300 5.100 1.300 7.300L12 18l-6.500 3.600 1.300-7.300L1.500 9.200l7.300-1z" fill="#FFD23F" stroke="#E09A00" stroke-width="1" stroke-linejoin="round"/></svg>',
    };
    const FOTOS = {};
    const clearEffects = () => {
      quedan = 0;
      ch = [];
    };
    function musica() {
      if (!A || (newGame ? !['juega','pasa'].includes(J.modo) : pond ? J.modo !== 'juega' : J.modo !== 'corre' && J.modo !== 'cuenta')) return;
      const bpm = gameKey==='flight' ? 0.16 : gameKey==='aventura' ? 0.14 : gameKey==='encierra' ? 0.15 : pond ? 0.17 : J.turbo > 0 ? 0.105 : 0.13;
      while (prox < A.currentTime + 0.15) {
        if (prox < A.currentTime) prox = A.currentTime + 0.02;
        const w = prox - A.currentTime,
          k = paso % 64;
        if (k % 4 === 0) nota(BAJO[(k >> 3) % 8], 0.24, 0.38, 'triangle', w, mus);
        if (k % 4 === 2) nota(BAJO[(k >> 3) % 8] * 2, 0.1, 0.18, 'triangle', w, mus);
        if (k % 2 === 0 && MEL[k >> 1]) nota(MEL[k >> 1], 0.2, 0.17, 'sine', w, mus);
        prox += bpm;
        paso++;
      }
    }

    let transition = null;
    let pauseLevel = 0;
    const session = {
      get laps(){return laps;},
      get level(){return game.nivel;},
      get flag(){return game.flag;},
      get restoring(){return resuming;},
      speak(word){tell('speak',{word});},
      practice(operation,correct){tell('crew-gate',{operation,correct});},
      saveProgress(action,level,stars,choice,record,flag){
        if (demo || (!endless && action!=='choose')) return;
        const details=[];
        if (action==='choose') details.push('a'+(datos.a||0));
        else if (datos.bo) details.push(datos.e[level]||0,datos.bo.a,datos.bo.b,datos.bo.c);
        else if (gameKey==='neon') details.push(datos.sf||0);
        else if (gameKey==='arcoiris') details.push(datos.e[level]||0,datos.p?.[level]||0,datos.sf||0);
        tell('friend-save',{action,level,stars,choice,record,flag,details});
        if (action==='advance') tell('place',{screen:level%5===0?'pause':'level',level:level+1});
      },
      start(n) {
        resetVoice();
        if (!demo) {
          if (!resuming) {
            tell('place',{screen:'level',level:n});
            tell('start', { level: n });
          }
        }
      },
      save(n, stars, falls = 0) {
        resetVoice();
        if (laps && stars>0) {
          transition={level:n+1,delay:1.45};
          waiting=true;
          J.modo='celebrating';
          friends.dice({s:friends.T.niv+' '+(n+1),b:friends.T.gana,t:1.5,g:1,c:'#ffd84d'});
          tell('result',{level:n,stars,falls});
          return true;
        }
        if (demo) tell('result');
        else {
          requestAnimationFrame(()=>tell('place',{screen:'result',level:n,result:{
            stars,data:game.resultData?.(),title:$('ftit').textContent,subtitle:$('fsub').textContent,
            next:$('sig').style.display!=='none',style:$('fin').className
          }}));
          waiting = true;
          enableButtons();
          tell('result', { level: n, stars, falls });
        }
      },
      get mic() {
        return mic;
      },
      get mudo() {
        return mudo;
      },
      get oye() {
        return oye;
      },
      set oye(on) {
        if (!on) resetVoice();
        else oye = true;
      },
      get A() {
        return A;
      },
      get motor() {
        return motor;
      },
      get motorG() {
        return motorG;
      },
      get mus() { return mus; },
      get mas() {
        return mas;
      },
      reset() {
        clearEffects();
        paso = 0;
      },
    };
    tell('loading', { percent: 45 });
    const friends=(endless || laps)?window.MochiFriends({sp,rr,gr,rad,bola,S,datos,LANG,IC,session,nota,son,fuegos,g,cv}):null;
    const difficulty = window.MochiDifficulty(LANG, gameKey);
    const game = window.MochiScene({
      difficulty,
      friends,
      $,
      cv,
      g,
      MOCHI,
      LANG,
      calma,
      datos,
      session,
      nota,
      ruido,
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
    });
    const { T, AJ, J, actualiza, pinta, pintaHud, arranca } = game;
    let challengeUntil = 0;
    function announce(level) {
      const title = difficulty.nomS(level);
      $('challenge').textContent = title;
      $('challenge').hidden = !title;
      challengeUntil = performance.now() + 2200;
    }
    cv.setAttribute('aria-label',game.title || T.t || document.title);
    const FOTO = game.portrait;
    if (laps) {
      T.vuelta=friends.T.vuelta;
      const span = AJ.porMundo * 5;
      Object.defineProperty(AJ,'niveles',{get:()=>Math.ceil((datos.n+80)/span)*span});
    }
    $('ropab').hidden=!friends?.hasWardrobe;
    friends?.applyOutfit();

    $('volver').lastElementChild.textContent = T.v;
    $('amapa').textContent = T.mapa;
    $('sig').textContent = T.sig;
    $('otra').textContent = T.otra;
    $('pide').firstElementChild.textContent = T.ya;
    $('son').innerHTML = IC.s;
    $('son').setAttribute('aria-label',LANG==='en'?'Sound':'Sonido');
    $('r2').src = friends?.portrait()||MOCHI;
    $('retrato').src = gameKey === 'cars' ? FOTO : friends?.portrait() || FOTO;
    $('inicio-juego').classList.toggle('calma', calma);
    const ornaments = {
      stars: ['m0', 'm1'], aventura: ['arbol', 'vaca'], leap: ['estrella', 'estrella'],
      neon: ['palm', 'palm'], lengua: ['florM', 'florT'], fruit: ['iris', 'estrella'],
      buddies: ['b1', 'b3'], cars: ['cono', 'valla'], flight: ['nube1', 'nube2']
    }[gameKey] || ['estrella', 'estrella'];
    $('adorno-izq').src = (S[ornaments[0]] || S.estrella).toDataURL();
    $('adorno-der').src = (S[ornaments[1]] || S.estrella).toDataURL();
    if (gameKey === 'stars') $('planeta').src = S.planet0.toDataURL();
    $('pide').lastElementChild.src = MOCHI;
    if (newGame) {
      $('pide').onclick = () => { J.pide = Math.min(J.pide, 0.01); };
    }
    const pintaMic = () => {
      $('mic').innerHTML = IC.m;
      $('mic').title = mic ? T.mic1 : T.mic;
      $('mic').setAttribute('aria-label', $('mic').title);
      $('mic').setAttribute('aria-pressed', String(mic));
      $('mic').classList.toggle('si', !!mic);
    };
    pintaMic();
    /* A scene can extend the shared map with its own worlds. */
    const mapWorlds = game.worlds || ORDEN.map(i => M[i]);
    const COL = ['#2f9e66', '#1b8fb3', '#5b7fd1', '#d14b95', '#7a3fd1'],
      mapColor = w => mapWorlds[w % mapWorlds.length].color || COL[w % COL.length],
      AN = AJ.porMundo * 213 + 28;
    let elegido = 1;
    let mapCenter, mapSwing;
    const mapOpen = () => J.modo === 'menu' && !$('mapa').hidden;
    const CANDADO =
      '<svg viewBox="0 0 24 24"><path d="M7 11V8a5 5 0 0 1 10 0v3" fill="none" stroke="#fff" stroke-width="3"/><rect x="4" y="10" width="16" height="12" rx="3" fill="#fff"/></svg>';
    const nodo = (n) => {
      const i = n - 1,
        w = (i / AJ.porMundo) | 0;
      return { x: w * AN + 120 + (i % AJ.porMundo) * 213, y: mapCenter + mapSwing * [1, -1, 0.7, -0.85, 0][i % AJ.porMundo] };
    };
    function pintaMapa() {
      const L = $('lienzo'),
        h = innerHeight,
        tope = Math.min(datos.n, AJ.niveles);
      // The map is its own screen. Only the top navigation and the selected avatar need space.
      const top = h <= 540 ? 155 : 225;
      const bottom = h - 92;
      mapCenter = (top + bottom) / 2;
      mapSwing = Math.min(h * 0.08, Math.max(0, (bottom - top) / 2));
      const worlds=AJ.niveles/AJ.porMundo;
      L.style.width = AN * worlds + 'px';
      let s = '';
      for (let w=0;w<worlds;w++) {
        const index = w % mapWorlds.length,
          q = mapWorlds[index],
          z = w * AJ.porMundo + 1 > datos.n,
          im = [...new Set(q.p)].filter((k) => k !== 'mochiCartel');
        s += `<div class="mundo${z ? ' z' : ''}" style="left:${w * AN}px;width:${AN + 1}px;background:linear-gradient(${q.c[0]},${q.c[1]} 36%,${q.a} 36%,${q.b})">`;
        for (let i = 0; i < (pond ? 27 : 9); i++) {
          const k = im[(i + w) % im.length],
            ar = i < (pond ? 14 : 5),
            g = ar ? 0.13 + (i % 3) * 0.02 : 0.17 + (i % 2) * 0.03,
            x = ar ? 20 + i * 185 : 40 + (i - (pond ? 14 : 5)) * 200,
            y = ar ? h * 0.36 + (i % 2) * h * 0.02 : h * (0.8 + (i % 2) * 0.05);
          if (!FOTOS[k]) FOTOS[k] = S[k].toDataURL();
          s += `<img alt="" src="${FOTOS[k]}" style="left:${x}px;top:${y - h * g * 0.75}px;height:${h * g}px">`;
        }
        const tag = w < mapWorlds.length && T.d[w] ? T.d[w] : T.vuelta+' '+(Math.floor(w/mapWorlds.length)+1);
        s += `<div class="cartel">${q.name || T.w[index]}<em style="background:${mapColor(w)}">${tag}</em></div></div>`;
      }
      let d = '',
        hecho = '';
      for (let n = 1; n <= AJ.niveles; n++) {
        const p = nodo(n),
          a = n > 1 && nodo(n - 1),
          t = n === 1 ? `M${p.x} ${p.y}` : `C${a.x + 100} ${a.y} ${p.x - 100} ${p.y} ${p.x} ${p.y}`;
        d += t;
        if (n <= tope) hecho += t;
      }
      s += `<svg class="ruta" width="${AN * worlds}" height="${h}" fill="none" stroke-linecap="round"><path d="${d}" stroke="#46566b" stroke-width="44"/><path d="${d}" stroke="#ffffff90" stroke-width="5" stroke-dasharray="16 20"/><path d="${hecho}" stroke="#FFD84D" stroke-width="9" stroke-dasharray="16 20"/></svg>`;
      for (let n = 1; n <= AJ.niveles; n++) {
        const p = nodo(n),
          ab = n <= datos.n,
          e = datos.e[n] || 0;
        s += `<button class="nodo" data-n="${n}" ${ab ? '' : 'disabled'} aria-label="${LANG === 'es' ? 'Nivel' : 'Level'} ${n}" style="left:${p.x}px;top:${p.y}px;background:${mapColor(Math.floor((n - 1) / AJ.porMundo))}">${ab ? n : CANDADO}${e ? '<span class="st">' + [1, 2, 3].map((i) => IC.e.replace('<svg', '<svg class="' + (i <= e ? '' : 'no') + '"')).join('') + '</span>' : ''}</button>`;
      }
      L.innerHTML = s + `<img id="cocheMapa" alt="" src="${friends?.portrait()||FOTO}">`;
      for (const b of L.querySelectorAll('.nodo'))
        b.onclick = () => {
          elige(+b.dataset.n);
          playSelected();
        };
    }
    function elige(n, suave) {
      elegido = n;
      $('nivel-elegido').textContent = (LANG === 'es' ? 'Nivel ' : 'Level ') + n;
      if (!demo && J.modo === 'menu') tell('place', {screen:'map', level:n});
      if (!mapOpen()) return;
      const p = nodo(n),
        c = $('cocheMapa');
      c.style.left = p.x + 'px';
      c.style.top = p.y + 'px';
      $('lienzo').querySelector('.hoy')?.classList.remove('hoy');
      $('lienzo').querySelector('[data-n="' + n + '"]').classList.add('hoy');
      $('mapa').scrollTo({ left: p.x - innerWidth / 2, behavior: suave && !calma ? 'smooth' : 'auto' });
    }
    let resuming=false;
    function showLevels() {
      $('inicio-juego').hidden = true;
      $('mapa').hidden = false;
      pintaMapa();
      elige(elegido);
      focus();
    }
    function showCover() {
      $('mapa').hidden = true;
      $('inicio-juego').hidden = false;
      focus();
    }
    $('niveles').onclick = showLevels;
    function menu(sale,selected) {
      if (manuallyPaused) {
        manuallyPaused = false;
        updatePause();
      }
      resetVoice();
      if (motorG) motorG.gain.value = 0;
      if (J.modo!=='menu') {
        game.stop?.();
        if (laps) tell('map-exit');
      }
      pauseLevel=0;
      $('challenge').hidden = true;
      transition=null;
      friends?.clear();
      $('cambia').hidden=true;
      if ($('picture')) $('picture').hidden=false;
      J.modo = 'menu';
      oye = false;
      document.body.classList.add('menu');
      $('fin').classList.remove('on');
      $('ropa').classList.remove('on');
      $('pide').classList.remove('on');
      $('menu').classList.add('on');
      showCover();
      elige(Math.min(selected || (sale ? sale + 1 : datos.n), datos.n, AJ.niveles));
      if (sale) showLevels();
    }
    addEventListener('resize', () => {
      if (mapOpen()) {
        pintaMapa();
        elige(elegido);
      }
    });
    $('amapa').onclick = () => {
      menu();
      showLevels();
    };

    $('son').onclick = () => {
      mudo = !mudo;
      $('son').innerHTML = mudo ? IC.n : IC.s;
      if (mas) mas.gain.value = mudo ? 0 : volume * 0.5;
      focus();
    };
    addEventListener('keydown', (e) => {
      const k = e.key;
      if (suspended) return;
      if (pauseButton && !pauseButton.hidden && pauseButton.offsetParent &&
          (k === 'p' || k === 'P' || (e.target === pauseButton && ['OK','Enter',' '].includes(k)))) {
        e.preventDefault();
        if (!e.repeat) pauseButton.click();
        return;
      }
      if (manuallyPaused && !['Escape','Backspace','BrowserBack','GoBack','Back','Tab'].includes(k)) return;
      if ($('ropa').classList.contains('on')) {
        if (['Escape','Backspace','BrowserBack','GoBack','Back'].includes(k)) {
          e.preventDefault();
          $('listo').click();
        } else if (k==='OK') {
          e.preventDefault();
          document.activeElement.click();
        } else if (k.startsWith('Arrow')) {
          const buttons=[...$('ropa').querySelectorAll('button:not(:disabled)')];
          const index=buttons.indexOf(document.activeElement);
          const step=['ArrowLeft','ArrowUp'].includes(k)?-1:1;
          buttons[(index+step+buttons.length)%buttons.length].focus();
          e.preventDefault();
        }
        return;
      }
      if (['Escape','Backspace','BrowserBack','GoBack','Back'].includes(k)) {
        e.preventDefault();
        $('volver').click();
        return;
      }
      if ((k==='OK' || k==='Enter' || k===' ') && (J.modo==='menu' || $('fin').classList.contains('on'))) {
        e.preventDefault();
        if (!e.repeat) {
          const target=document.activeElement;
          if (target?.matches('button:not(:disabled)')) target.click();
          else if (J.modo==='menu') playSelected();
        }
        return;
      }
      if (mapOpen() && /^Arrow(Left|Right)$/.test(k)) {
        const n = elegido + (k === 'ArrowRight' ? 1 : -1);
        if (n >= 1 && n <= Math.min(datos.n, AJ.niveles)) {
          elige(n, true);
          nota(660, 0.1, 0.12);
        }
        focus();
        e.preventDefault();
        return;
      }
      if (J.modo === 'menu' || $('fin').classList.contains('on')) {
        const c = [...document.querySelectorAll('.capa.on button:not(:disabled)')].filter(
            (b) => b.offsetParent,
          ),
          i = c.indexOf(document.activeElement);
        const d = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[k];
        if (d) {
          c[(i + d + c.length) % c.length]?.focus();
          e.preventDefault();
        }
        return;
      }
      game.key(k==='OK'?'Enter':k, e);
    });

    let an = 0,
      quieto = false;
    // The adult's lock is independent of the child's play/pause button.
    // Releasing the lock must leave a game exactly where the child stopped.
    const pauseButton = $('game-pause');
    // Keep the display awake only while a child is actively playing.
    // A screen lock or a browser interruption can revoke the request at any time.
    let requested = false, screenLock = null;
    function keepAwake(active) {
      if (!navigator.wakeLock || active === requested) return;
      requested = active;
      if (!active) {
        screenLock?.release().catch(() => {});
        screenLock = null;
        return;
      }
      navigator.wakeLock.request('screen').then(lock => {
        if (!requested || screenLock || document.hidden) {
          lock.release().catch(() => {});
          return;
        }
        screenLock = lock;
        lock.addEventListener('release', () => {
          if (screenLock === lock) screenLock = null;
        }, { once: true });
      }).catch(() => {}); // Unsupported or disabled by the device's power policy.
    }
    let suspended = false, manuallyPaused = false;
    let frozenFrame;
    function updatePause() {
      quieto = document.hidden || suspended || manuallyPaused;
      if (quieto) {
        resetVoice();
        keepAwake(false);
      }
      // Older arcade scenes draw and advance in the same function. Keep their
      // last frame available for rotation without advancing the simulation.
      if (quieto && !pinta && !frozenFrame && J.modo !== 'menu') {
        frozenFrame = document.createElement('canvas');
        frozenFrame.width = cv.width;
        frozenFrame.height = cv.height;
        frozenFrame.getContext('2d').drawImage(cv, 0, 0);
      } else if (!quieto) frozenFrame = null;
      game.suspend?.(quieto);
      if (A) quieto ? A.suspend() : A.resume();
      if (!pauseButton) return;
      pauseButton.disabled = suspended;
      pauseButton.setAttribute('aria-pressed', String(manuallyPaused));
      pauseButton.textContent = manuallyPaused ? (LANG === 'en' ? 'Resume' : 'Seguir') : (LANG === 'en' ? 'Pause' : 'Pausa');
      document.body.classList.toggle('game-paused', manuallyPaused);
      cv.inert = quieto;
      if ($('ayu')) $('ayu').inert = quieto;
      if (manuallyPaused && !suspended && !document.hidden) pauseButton.focus({preventScroll:true});
    }
    function suspend(paused, family = false) {
      suspended = paused;
      if (family && paused && J.modo !== 'menu' && !$('fin').classList.contains('on')) {
        manuallyPaused = true;
      }
      updatePause();
    }
    if (pauseButton) {
      pauseButton.onclick = () => {
        if (suspended || J.modo === 'menu' || $('fin').classList.contains('on')) return;
        manuallyPaused = !manuallyPaused;
        updatePause();
        if (!manuallyPaused) focus();
      };
    }
    document.addEventListener('visibilitychange', updatePause);
    // A resize clears the canvas even while the simulation is stopped.
    window.addEventListener('resize', () => {
      if (!quieto || J.modo === 'menu' || $('fin').classList.contains('on')) return;
      if (pinta) { game.resize?.(); pinta(0); }
      else if (frozenFrame) {
        g.save();
        g.setTransform(1, 0, 0, 1, 0, 0);
        const scale = Math.min(cv.width / frozenFrame.width, cv.height / frozenFrame.height);
        const w = frozenFrame.width * scale, h = frozenFrame.height * scale;
        g.drawImage(frozenFrame, (cv.width - w) / 2, (cv.height - h) / 2, w, h);
        g.restore();
      }
    });
    /* fuegos artificiales y confeti, por encima de todo */
    const fx = $('fiesta'),
      fg = fx.getContext('2d');
    let ch = [],
      quedan = 0,
      fT = 0;
    function fuegos(n) {
      quedan = n;
      fT = 0;
    }
    function pintaFiesta(dt) {
      if (quedan > 0 && (fT -= dt) <= 0) {
        fT = 0.42;
        quedan--;
        son.cohete();
        const x = innerWidth * (0.12 + Math.random() * 0.76),
          y = innerHeight * (0.12 + Math.random() * 0.36),
          c = ['#ffd84d', '#ff6fae', '#7ee0ff', '#8be28a', '#c9a6ff'][(Math.random() * 5) | 0];
        for (let i = 0; i < (calma ? 14 : 46); i++) {
          const a = (i / 46) * 6.283,
            v = (i % 2 ? 300 : 190) * (0.85 + Math.random() * 0.3);
          ch.push({
            x,
            y,
            vx: Math.cos(a) * v,
            vy: Math.sin(a) * v,
            t: 1.25,
            c: i % 5 ? c : '#fff',
            r: 5,
            g: 170,
          });
        }
        for (let i = 0; i < 16; i++)
          ch.push({
            x: Math.random() * innerWidth,
            y: -20,
            vx: (Math.random() - 0.5) * 90,
            vy: 150 + Math.random() * 170,
            t: 4,
            c: ['#F6D88A', '#A9D0EA', '#F6B8A6', '#C9BDEB', '#5fb86a'][i % 5],
            r: 8,
            g: 0,
            p: Math.random() * 6,
          });
      }
      if (!ch.length) {
        if (fx.width > 1) fx.width = 1;
        return;
      }
      if (fx.width !== innerWidth || fx.height !== innerHeight) {
        fx.width = innerWidth;
        fx.height = innerHeight;
      }
      fg.clearRect(0, 0, fx.width, fx.height);
      for (const p of ch) {
        p.t -= dt;
        p.x += p.vx * dt;
        p.y += p.vy * dt;
        p.vy += p.g * dt;
        if (p.g) {
          p.vx *= 0.985;
          p.vy *= 0.985;
        }
        fg.globalAlpha = Math.min(1, p.t * 1.5);
        fg.fillStyle = p.c;
        if (p.p !== undefined) {
          fg.save();
          fg.translate(p.x, p.y);
          fg.rotate(p.p + p.t * 4);
          fg.fillRect(-8, -4, 16, 9);
          fg.restore();
        } else {
          fg.beginPath();
          fg.arc(p.x, p.y, p.r * Math.min(1, p.t + 0.2), 0, 7);
          fg.fill();
        }
      }
      fg.globalAlpha = 1;
      ch = ch.filter((p) => p.t > 0 && p.y < innerHeight + 30);
    }
    let lastSeen = 0;
    let leaving = false;
    let lastMode, modeTime=0;
    function skipWait(event) {
      if (quieto || event.repeat || event.target.closest?.('button') || lastMode!==J.modo) return;
      if (event.type==='keydown' && !/^(OK|Enter| |Arrow.*)$/.test(event.key)) return;
      if (J.modo==='pasa' && modeTime>.9 && J.pasa>.05) J.pasa=.03;
      if (J.modo==='muere' && modeTime>.55 && J.muere>.05) J.muere=.03;
      if (transition && modeTime>.9) transition.delay=0;
    }
    addEventListener('pointerdown',skipWait,true);
    addEventListener('keydown',skipWait,true);
    function cuadro(t) {
      if (leaving) return;
      if (!demo && navigator.wakeLock) {
        keepAwake(!quieto && J.modo !== 'menu' && !document.hidden &&
          !$('fin').classList.contains('on') && !$('ropa').classList.contains('on'));
      }
      if (!quieto && challengeUntil && t >= challengeUntil) {
        $('challenge').hidden = true;
        challengeUntil = 0;
      }
      if (!demo && !quieto && J.modo !== 'menu' && !$('fin').classList.contains('on') && t-lastSeen>15000) {
        lastSeen=t;
        tell('activity');
      }
      const dt = Math.min(0.034, (t - an) / 1000 || 0.016);
      an = t;
      if (!quieto) {
        if (J.modo !== 'menu' && !$('fin').classList.contains('on') && !$('ropa').classList.contains('on')) {
          if (lastMode!==J.modo) {
            lastMode=J.modo;
            modeTime=0;
          }
          modeTime+=dt;
          if (transition) {
            transition.delay-=dt;
            friends.pintaLetreros();
            if (transition.delay<=0 && !waiting) {
              const next=transition.level;
              transition=null;
              friends.clear();
              if ((next-1)%5===0) pause(next);
              else start(next);
            }
          } else {
            actualiza(dt);
            pintaHud();
            pinta?.(dt);
          }
          if ($('fin').classList.contains('on')) {
            g.save();
            g.setTransform(1,0,0,1,0,0);
            g.clearRect(0,0,cv.width,cv.height);
            g.restore();
          }
        }
        pintaFiesta(dt);
      }
      requestAnimationFrame(cuadro);
    }
    window.addEventListener('pagehide', () => {
      keepAwake(false);
      resetVoice();
      if (A) A.close();
    });
    let waiting = false;
    function sync(payload) {
      if (payload.localResult) {
        const {level,stars}=payload.localResult;
        if (stars>0) {
          datos.e[level]=Math.max(stars,datos.e[level]||0);
          datos.n=Math.max(datos.n,level+1);
        }
      } else if (friends && payload.progress) {
        const {n,s,k,r}=payload.progress;
        datos.n=Math.max(datos.n,n);
        friends.balance(s);
        datos.r=Math.max(datos.r||0,r||0);
        if (payload.action==='friend-choose' && (datos.k!==k || datos.a!==payload.progress.a)) {
          datos.k=k;
          datos.a=payload.progress.a;
          friends.applyOutfit();
        }
        if (['neon','arcoiris'].includes(gameKey)) datos.sf=Math.max(datos.sf||0,payload.progress.sf||0);
        if (datos.bo || gameKey==='arcoiris') {
          for (const [level,value] of Object.entries(payload.progress.e||{})) {
            datos.e[level]=Math.max(datos.e[level]||0,value);
          }
        }
        if (laps) {
          datos.e=payload.progress.e;
          datos.f=payload.progress.f;
          datos.heights=payload.progress.heights;
        }
      } else Object.assign(datos, payload.progress);
      if (payload.expiring) {
        $('otra').hidden = $('sig').hidden = $('amapa').hidden = true;
      }
      if (waiting && payload.saved) {
        waiting = false;
        enableButtons();
      }
      if (
        mapOpen() &&
        $('lienzo').querySelectorAll('.nodo:not(:disabled)').length !== datos.n
      ) {
        pintaMapa();
        elige(Math.min(elegido, datos.n));
      }
    }
    function focus() {
      if (suspended || waiting || transition) return;
      let primary = cv;
      if (manuallyPaused) primary = pauseButton;
      else if (mapOpen()) primary = $('lienzo').querySelector('.hoy');
      else if (J.modo === 'menu') primary = $('jugar');
      else if ($('fin').classList.contains('on')) primary = $('sig').offsetParent ? $('sig') : $('otra');
      primary.focus({preventScroll:true});
    }
    function enableButtons() {
      for (const b of document.querySelectorAll('#fin button')) b.disabled = waiting;
      if (!waiting) focus();
    }
    function pause(next) {
      pauseLevel=next;
      J.modo='parada';
      document.body.classList.remove('menu');
      $('menu').classList.remove('on');
      $('lugar').textContent=next;
      $('luego').textContent=next+1;
      friends.parada(next);
      tell('place',{screen:'pause',level:next});
    }
    function start(n) {
      if (waiting || n > datos.n || (demo && n!==1)) return;
      audio();
      if (endless) session.start(n);
      if (laps) {
        pauseLevel=0;
        $('cambia').hidden=true;
        if ($('picture')) $('picture').hidden=false;
        $('lugar').textContent=n;
        $('luego').textContent=n+1;
      }
      arranca(n);
      if (suspended) updatePause();
      if (laps) announce(n);
    }
    // Keep the saved checkpoint until the child starts a level.
    let resumeFlag = savedLevel !== null || (gameKey==='aventura' && datos.resume?.screen==='level' && datos.checkpoint>0);
    function playSelected() {
      if (waiting || J.modo !== 'menu') return;
      resuming = resumeFlag && elegido===datos.playing;
      resumeFlag = false;
      start(elegido);
      resuming = false;
    }
    $('jugar').onclick = playSelected;
    if (game.extra) {
      const button=document.createElement('button');
      button.type='button';
      button.className='sec';
      button.textContent=game.extra.label;
      button.onclick=()=>{
        if (waiting || J.modo!=='menu' || suspended) return;
        audio();
        session.start(datos.n);
        game.extra.start();
      };
      $('ropab').before(button);
    }
    $('otra').onclick = () => start(game.nivel);
    $('sig').onclick = () => {
      if (demo) window.MochiVolver();
      else if (pauseLevel) start(pauseLevel);
      else if (endless) {
        $('fin').classList.remove('on');
        clearEffects();
        game.resume();
        tell('place',{screen:'level',level:game.nivel});
      } else menu(game.nivel);
    };
    $('mic').hidden = !voice || demo;
    $('mic').onclick = () => {
      mic = !mic;
      resetVoice();
      pintaMic();
      focus();
    };
    $('volver').onclick = () => {
      if (leaving || suspended) return;
      resetVoice();
      if ($('ropa').classList.contains('on')) {$('listo').click();return;}
      if (mapOpen()) {
        showCover();
        return;
      }
      if (J.modo === 'menu' || demo || (newGame && gameKey!=='aventura')) {
        leaving = true;
        keepAwake(false);
        try {
          if (newGame && J.modo!=='menu') game.stop();
        } finally {
          window.MochiVolver();
        }
      }
      else menu(null,pauseLevel || transition?.level || (J.modo==='pasa'?game.nivel+1:game.nivel));
    };
    $('son').hidden = !volume;
    if (mudo) $('son').innerHTML = IC.n;
    if (demo) {
      $('sig').textContent = LANG === 'es' ? 'Explorar Mochi' : 'Explore Mochi';
      $('amapa').hidden = true;
    }
    tell('loading', { percent: 65 });
    const resources = [document.fonts?.ready, game.assets];
    Promise.all(resources).then(() => {
      tell('loading', { percent: 85 });
      if (demo) start(1);
      else if (gameKey==='aventura' || savedLevel !== null) menu(null,place?.level || savedLevel || datos.playing);
      else if (laps && place?.screen==='pause' && place.level<=datos.n) pause(place.level);
      else if (endless && (place?.screen==='pause' || place?.screen==='level')) {
        resuming=true;
        start(place?.level||datos.playing);
        resuming=false;
        if (place?.screen==='pause') {
          J.modo='parada';
          friends.parada();
        }
      } else if (place?.screen==='level' && place.level<=datos.n) {
        resuming=!laps || !datos.resume?.completed;
        start(place.level);
        resuming=false;
      } else if (place?.screen==='result' && place.result && place.level<=datos.n) {
        resuming=true;
        start(place.level);
        resuming=false;
        game.stop?.();
        J.modo='fin';
        const {title,subtitle,stars,next,style}=place.result;
        $('fin').className=style;
        game.restoreResult?.(place.result.data);
        $('ftit').textContent=title;
        $('fsub').textContent=subtitle;
        $('est').innerHTML=IC.e.repeat(3);
        [...$('est').children].forEach((item,i)=>item.classList.toggle('on',i<stars));
        $('sig').style.display=next?'':'none';
        $('otra').className=next?'sec':'gran';
        tell('place',{screen:'result',level:place.level,result:place.result});
      } else menu(null,place?.level);
      requestAnimationFrame(time => {
        cuadro(time);
        if (!failed) tell('loaded');
      });
    }).catch(fail);
    return { suspend, sync,focus };
  }
})();
