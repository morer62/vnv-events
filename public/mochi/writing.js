(() => {
  'use strict';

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
  function cuaderno(c, filas, alFin, alPaso, {nota, bien, onResize, onFrame}={}) {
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
      const frame=requestAnimationFrame(ve);
      onFrame?.(frame);
    };
    const sig = () => {
      k = 0;
      tr++;
      nota?.(500 + tr * 90, 0.14, 0.14);
      if (tr >= cel[i].p.length) {
        tr = 0;
        i++;
        bien?.();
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
    onResize?.(mide);
    mide();
    const frame=requestAnimationFrame(ve);
    onFrame?.(frame);
    return {
      get e() {
        return { i, tr, k, cel, W, H, P };
      },
    };
  }
  window.MochiWriting={dedo,TR,cuaderno};
})();
