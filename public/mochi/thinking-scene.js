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
  rad,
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
  function autobusesConfig() {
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
        como: 'Saca el autobús del color que espera',
        ayudate: 'Usa una ayuda o prueba otra vez',
        regalo: '¡Una ayuda más!',
        masayu: '+1 de cada ayuda',
        ya: '¡Ayuda!',
        combo: ['¡Doble!', '¡Triple!', '¡Cuádruple!', '¡Increíble!'],
        puesto: '+1 puesto',
        lleno: '¡Se llenó!',
        ordena: 'Ordenar',
        grua: 'Grúa',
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
        como: 'Send the bus that matches the line',
        ayudate: 'Use a helper or try again',
        regalo: 'One more helper!',
        masayu: '+1 of each helper',
        ya: 'Help!',
        combo: ['Double!', 'Triple!', 'Quadruple!', 'Amazing!'],
        puesto: '+1 spot',
        lleno: 'All full!',
        ordena: 'Sort',
        grua: 'Crane',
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
        [4, '¡Autobuses sorpresa!', 'Mystery buses!', { oc: 1 }],
        [7, '¡Autobuses gigantes!', 'Giant buses!', { ta: [6, 10, 10], k: 0.8 }],
        [8, '¡Muchos chiquitos!', 'Lots of little ones!', { ta: [4, 4, 4, 6], k: 1.2 }],
        [11, '¡Lleno de colores!', 'Full of colors!', { mas: 2 }],
      ],
      GRAN = { k: 1.12, mas: 1 },
      SEM =
        '00q1i0k4a37x1b60eo91plzmn60af1i2bqh46pn07ctf2j30a57xcn2c39g027w5329pu9hu3xcvn7w1ce6929z6s7xc5dcbsy92kdgk9k7291oqx342aeid0nqf2v8td0k302b03yn7lg63gwrea17twmqh2747tvw66ggh50tll6adifo614e1rmf6r6m5vg8jb6b0juku0ne3b00uad53h1n0ocp86a3j60qc09cz61u5q15g03yl07t0ft5as9d2317d5kc7r01ecy03y775pro69q9ct22e2o2p0lq4';

    return { T, AJ, SAB, GRAN, SEM };
  }
  function vueltaConfig() {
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
        como: 'Manda autobuses del color que da vueltas',
        ayudate: 'Usa una ayuda o prueba otra vez',
        regalo: '¡Una ayuda más!',
        masayu: '+1 de cada ayuda',
        ya: '¡Ayuda!',
        combo: ['¡Doble!', '¡Triple!', '¡Cuádruple!', '¡Increíble!'],
        puesto: '+1 puesto',
        lleno: '¡Se llenó!',
        mezcla: 'Mezclar',
        saca: 'Sacar 6',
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
        como: 'Send buses that match the riders',
        ayudate: 'Use a helper or try again',
        regalo: 'One more helper!',
        masayu: '+1 of each helper',
        ya: 'Help!',
        combo: ['Double!', 'Triple!', 'Quadruple!', 'Amazing!'],
        puesto: '+1 spot',
        lleno: 'All full!',
        mezcla: 'Shuffle',
        saca: 'Take out 6',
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
        [4, '¡Autobuses sorpresa!', 'Mystery buses!', { oc: 1 }],
        [7, '¡Cinta cortita!', 'Short belt!', { cin: 10 }],
        [8, '¡Autobuses grandotes!', 'Big buses!', { ta: [8, 10, 10], k: 0.85 }],
        [11, '¡Lleno de colores!', 'Full of colors!', { mas: 2 }],
      ],
      GRAN = { k: 1.12, mas: 1, cin: 10 },
      SEM =
        '0000w010thux2xnz4iktvax5i9i37p44na0ubc5dznfx3djz6r0n5qga9bwrh2da3sdy97xtfzo5m6uk6yd7g6uvp6ckf0fk1gnxb9t7gnc9ivmhaw9hwcr4356jn65x8zb1ng972p3cf2sr8hiagvnh2vb91xtc4a61y7rozcbi2o233gbug286q661irbyj0yxk21iz0c5juhlb1kos856ge1dh68m0slhv45cnjfjenzekjih25k6aw1pq4rt2i4nty4j311gp71qsw83dowjineky6psk5xrrqw6szad';

    return { T, AJ, SAB, GRAN, SEM };
  }
  function globosConfig() {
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
        como: 'Junta tres del mismo color',
        ayudate: 'Usa una ayuda o prueba otra vez',
        regalo: '¡Una ayuda más!',
        masayu: '+1 de cada ayuda',
        ya: '¡Ayuda!',
        llegaron: '¡Llegaron abajo!',
        bajan: '¡Bajan!',
        lluvia: '¡Lluvia de globos!',
        increi: '¡Increíble!',
        racha: '¡Qué racha!',
        gracias: '¡Gracias!',
        arco: 'Arcoíris',
        bomba: 'Bomba',
        sopla: 'Soplar',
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
        como: 'Match three of the same color',
        ayudate: 'Use a helper or try again',
        regalo: 'One more helper!',
        masayu: '+1 of each helper',
        ya: 'Help!',
        llegaron: 'They reached the line!',
        bajan: 'Coming down!',
        lluvia: 'Balloon rain!',
        increi: 'Amazing!',
        racha: 'On a roll!',
        gracias: 'Thank you!',
        arco: 'Rainbow',
        bomba: 'Bomb',
        sopla: 'Blow',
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
        [3, '¡Rescata a los amigos!', 'Rescue the friends!', { pi: 2 }],
        [4, '¡Globos sorpresa!', 'Bomb balloons!', { bo: 4 }],
        [6, '¡Muchos colores!', 'Lots of colors!', { mc: 1 }],
        [7, '¡Torre alta!', 'Tall tower!', { mf: 2, ju: 0.75 }],
        [8, '¡Piedras en el cielo!', 'Rocks in the sky!', { ro: 5 }],
        [9, '¡Rescate doble!', 'Big rescue!', { pi: 4, mf: 1 }],
      ],
      GRAN = { mc: 1, mf: 1, bo: 2 },
      SEM =
        '0000000003480038273006548001146820174318880141507554712120202367276833366404031476033654700807650572020123126640453427137740203c3500576232120362654a1241451638282484469062856678728012526049800674551623';

    return { T, AJ, SAB, GRAN, SEM };
  }
  function globos() {
    /* ============ FIESTA DE GLOBOS: reglas puras. Un globo mide 1; las filas van encajadas ============ */
    const AL_ = 0.866,
      LIM = 11.8,
      ALT = 13.4,
      TX = 5.5,
      TY = ALT - 0.75;
    function paramG(n) {
      const d = dif(n),
        s = sabor(n);
      return {
        f: Math.min(9, Math.round((n < 2 ? 4 : 5) + d * 0.13) + (s.mf || 0)),
        c: Math.max(3, Math.min(7, Math.round(3 + d * 0.13) + (s.mc || 0))),
        ju: Math.max(0.12, (s.ju || 0.5) - d * 0.006),
        hu: n < 3 ? 0 : s.hu || 0.1,
        pi: s.pi || 0,
        ro: s.ro || 0,
        bo: s.bo ?? (n > 5 ? 1 : 0),
        k: Math.max(3, 6 - ((d / 12) | 0)),
        t: s.t,
      };
    }
    const anF = (f) => (f & 1 ? 10 : 11),
      pos = (f, c, te = 0) => [c + (f & 1 ? 1 : 0.5), (f + te) * AL_ + 0.5],
      cl = (f, c) => f * 16 + c;
    const veci = (f, c) => {
      const o = f & 1 ? 1 : 0;
      return [
        [f, c - 1],
        [f, c + 1],
        [f - 1, c - 1 + o],
        [f - 1, c + o],
        [f + 1, c - 1 + o],
        [f + 1, c + o],
      ].filter(([a, b]) => a >= 0 && b >= 0 && b < anF(a));
    };
    function creaG(n, sem = 0) {
      const p = paramG(n),
        R = azar(n * 3571 + sem * 103 + 9),
        G = new Map(),
        ty = p.t ?? (R() * 6) | 0;
      for (let f = 0; f < p.f; f++)
        for (let c = 0; c < anF(f); c++) {
          const [x] = pos(f, c),
            s = Math.abs(x - 5.5);
          let v = 1;
          if (n > 2) {
            if (ty === 1) v = s < 5.7 - f * 0.5 || f < 2;
            if (ty === 2) v = (s | 0) % 3 !== 1 || f < 2;
            if (ty === 3) v = f < 2 || s > f * 0.45;
            if (ty === 4) v = f % 4 !== 3 || s < 1.2 || s > 4;
            if (ty === 5) v = R() > p.hu * 1.5;
          }
          if (!v || (n > 2 && f > 1 && R() < p.hu * 0.5)) continue;
          let k = -1;
          if (R() < p.ju) {
            const q = veci(f, c)
              .map(([a, b]) => G.get(cl(a, b)))
              .filter(Boolean);
            if (q.length) k = q[(R() * q.length) | 0].c;
          }
          if (k < 0) k = (R() * p.c) | 0;
          G.set(cl(f, c), { f, c_: c, c: k, t: 'n' });
        }
      const T = { ...p, n, G, te: 0, fa: 0, rn: (n * 977 + sem * 31 + 5) | 0 };
      caen(T);
      const li = [...G.values()],
        po = (k, t, mi) => {
          let g = 0;
          while (k > 0 && g++ < 200) {
            const b = li[(R() * li.length) | 0];
            if (b.t === 'n' && b.f >= mi && G.has(cl(b.f, b.c_))) {
              b.t = t;
              b.c = -1;
              k--;
            }
          }
        };
      po(p.pi, 'p', Math.max(0, p.f - 5));
      po(p.ro, 'k', 1);
      po(p.bo, 'b', 1);
      T.me = p.pi ? 'p' : 'n';
      T.tot = p.pi || li.filter((b) => b.t === 'n').length;
      T.q = [];
      for (let i = 0; i < 2; i++) T.q.push(sacaG(T));
      return T;
    }
    const alG = (T) => {
      T.rn = (T.rn + 0x6d2b79f5) | 0;
      let t = Math.imul(T.rn ^ (T.rn >>> 15), 1 | T.rn);
      t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
      return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
    /* siempre llega un color que todavía está arriba, y casi siempre uno que se puede usar */
    function sacaG(T) {
      const h = Array(12).fill(0),
        e = Array(12).fill(0);
      for (const b of T.G.values())
        if (b.t === 'n') {
          h[b.c]++;
          if (veci(b.f, b.c_).some(([a, c]) => a > b.f && !T.G.has(cl(a, c))) || b.f === 0) e[b.c]++;
        }
      const hay = h.map((v, i) => (v ? i : -1)).filter((i) => i >= 0);
      if (!hay.length) return 0;
      const u = hay.filter((i) => e[i]);
      const q = u.length && alG(T) < 0.8 ? u : hay;
      return q[(alG(T) * q.length) | 0];
    }
    /* el camino del globo, con rebotes, hasta donde se pega */
    function tiro(T, a, pts) {
      let x = TX,
        y = TY,
        vx = Math.cos(a) * 0.1,
        vy = Math.sin(a) * 0.1;
      const L_ = [];
      for (const b of T.G.values()) {
        const [p, q] = pos(b.f, b.c_, T.te);
        L_.push([p, q]);
      }
      for (let i = 0; i < 900; i++) {
        x += vx;
        y += vy;
        if (x < 0.5) {
          x = 1 - x;
          vx = -vx;
        }
        if (x > 10.5) {
          x = 21 - x;
          vx = -vx;
        }
        if (pts && i % 4 === 0) pts.push([x, y]);
        let to = y <= T.te * AL_ + 0.5;
        if (!to)
          for (const q of L_)
            if ((q[0] - x) ** 2 + (q[1] - y) ** 2 < 0.76) {
              to = true;
              break;
            }
        if (to) {
          let m = 1e9,
            r = null;
          const f0 = Math.round((y - 0.5) / AL_ - T.te);
          for (let f = Math.max(0, f0 - 1); f <= f0 + 1; f++)
            for (let c = 0; c < anF(f); c++) {
              if (T.G.has(cl(f, c))) continue;
              if (f > 0 && !veci(f, c).some(([p, q]) => T.G.has(cl(p, q)))) continue;
              const [p, q] = pos(f, c, T.te),
                d = (p - x) ** 2 + (q - y) ** 2;
              if (d < m) {
                m = d;
                r = [f, c];
              }
            }
          return r && { f: r[0], c: r[1], x, y };
        }
      }
      return null;
    }
    const grupoG = (T, f, c, k) => {
      const v = new Set([cl(f, c)]),
        st = [[f, c]],
        r = [];
      while (st.length) {
        const [a, b] = st.pop(),
          o = T.G.get(cl(a, b));
        if (o) r.push(o);
        for (const [p, q] of veci(a, b)) {
          const z = T.G.get(cl(p, q));
          if (z && z.t === 'n' && z.c === k && !v.has(cl(p, q))) {
            v.add(cl(p, q));
            st.push([p, q]);
          }
        }
      }
      return r;
    };
    function caen(T) {
      const v = new Set(),
        st = [];
      for (let c = 0; c < 11; c++)
        if (T.G.has(c)) {
          v.add(c);
          st.push([0, c]);
        }
      while (st.length) {
        const [a, b] = st.pop();
        for (const [p, q] of veci(a, b)) {
          const k = cl(p, q);
          if (T.G.has(k) && !v.has(k)) {
            v.add(k);
            st.push([p, q]);
          }
        }
      }
      const r = [];
      for (const [k, b] of [...T.G])
        if (!v.has(k)) {
          T.G.delete(k);
          r.push(b);
        }
      return r;
    }
    /* pega el globo y resuelve: devuelve los que explotan y los que caen */
    function ponG(T, f, c, k, es) {
      const b = { f, c_: c, c: k, t: 'n' };
      T.G.set(cl(f, c), b);
      let ex = [];
      if (es === 'b')
        ex = [...T.G.values()].filter((o) => {
          const [p, q] = pos(f, c),
            [x, y] = pos(o.f, o.c_);
          return (p - x) ** 2 + (q - y) ** 2 < 5.3 && o.t !== 'p';
        });
      else {
        if (es === 'a') {
          let m = 0;
          for (const [p, q] of veci(f, c)) {
            const z = T.G.get(cl(p, q));
            if (z && z.t === 'n') {
              const g = grupoG(T, p, q, z.c);
              if (g.length > m) {
                m = g.length;
                b.c = z.c;
              }
            }
          }
        }
        ex = grupoG(T, f, c, b.c);
        if (ex.length < (es === 'a' ? 2 : 3)) ex = [];
      }
      const q = [...ex],
        v = new Set(q);
      while (q.length) {
        const o = q.pop();
        for (const [p, w] of veci(o.f, o.c_)) {
          const z = T.G.get(cl(p, w));
          if (z && z.t === 'b' && !v.has(z)) {
            v.add(z);
            ex.push(z);
            q.push(z);
            for (const [a, d] of veci(p, w)) {
              const y = T.G.get(cl(a, d));
              if (y && !v.has(y) && y.t !== 'p' && y.t !== 'b') {
                v.add(y);
                ex.push(y);
              }
            }
          }
        }
      }
      for (const o of ex) T.G.delete(cl(o.f, o.c_));
      const ca = ex.length ? caen(T) : [];
      let ba = 0;
      if (!ex.length && !es) {
        if (++T.fa >= T.k) {
          T.fa = 0;
          T.te++;
          ba = 1;
        }
      }
      return { ex, ca, ba };
    }
    const quedaG = (T) => {
      let k = 0;
      for (const b of T.G.values()) if (b.t === (T.me === 'p' ? 'p' : 'n')) k++;
      return k;
    };
    const listoG = (T) => (T.me === 'p' ? quedaG(T) === 0 : quedaG(T) <= 3);
    const pasado = (T) => {
      for (const b of T.G.values()) if (pos(b.f, b.c_, T.te)[1] > LIM) return true;
      return false;
    };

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

    /* globos de verdad: con su nudito y su brillo. Cada color lleva también una figura */
    CO.forEach((c, i) =>
      sp('gl' + i, 100, 112, (x) => {
        x.fillStyle = c[2];
        x.beginPath();
        x.moveTo(50, 90);
        x.lineTo(40, 108);
        x.quadraticCurveTo(50, 103, 60, 108);
        x.closePath();
        x.fill();
        x.fillStyle = rad(x, 50, 49, 48, ...c);
        x.beginPath();
        x.ellipse(50, 48, 46, 47, 0, 0, 7);
        x.fill();
        x.globalAlpha = 0.42;
        x.fillStyle = i === 11 || i === 3 || i === 10 ? c[2] : '#fff';
        x.save();
        x.translate(50, 52);
        x.scale(0.66, 0.66);
        x.translate(-45, -45);
        x.fill(new Path2D(MAR[i]));
        x.restore();
        x.globalAlpha = 1;
        x.fillStyle = '#ffffffb8';
        x.beginPath();
        x.ellipse(33, 23, 13, 7, -0.65, 0, 7);
        x.fill();
        x.beginPath();
        x.arc(20, 40, 4, 0, 7);
        x.fill();
      }),
    );
    sp('glp', 100, 112, (x) => {
      x.fillStyle = rad(x, 50, 48, 47, '#ffffff', '#c9f1ff', '#7fc7ea');
      x.globalAlpha = 0.75;
      x.beginPath();
      x.arc(50, 48, 46, 0, 7);
      x.fill();
      x.globalAlpha = 1;
      x.drawImage(S.o10, 2, -4, 96, 96);
      x.strokeStyle = '#fff';
      x.lineWidth = 5;
      x.beginPath();
      x.arc(50, 48, 45, 0, 7);
      x.stroke();
    });
    sp('glk', 100, 112, (x) => {
      x.fillStyle = rad(x, 50, 50, 46, '#e1e6ee', '#98a3b6', '#576275');
      x.beginPath();
      x.moveTo(14, 30);
      x.lineTo(40, 6);
      x.lineTo(78, 12);
      x.lineTo(96, 46);
      x.lineTo(82, 84);
      x.lineTo(42, 94);
      x.lineTo(8, 70);
      x.closePath();
      x.fill();
      x.strokeStyle = '#4b566b70';
      x.lineWidth = 5;
      x.beginPath();
      x.moveTo(40, 6);
      x.lineTo(48, 40);
      x.lineTo(96, 46);
      x.moveTo(48, 40);
      x.lineTo(42, 94);
      x.stroke();
    });
    sp('glb', 100, 112, (x) => {
      bola(x, 50, 52, 43, '#6b7488', '#2f3648', '#12151f');
      x.strokeStyle = '#c08a5c';
      x.lineWidth = 7;
      x.beginPath();
      x.moveTo(70, 16);
      x.quadraticCurveTo(80, 2, 90, 10);
      x.stroke();
      x.drawImage(S.estrella, 74, -8, 30, 30);
      for (const s of [-1, 1]) {
        x.fillStyle = '#fff';
        x.beginPath();
        x.ellipse(50 + s * 15, 48, 10, 13, 0, 0, 7);
        x.fill();
        x.fillStyle = '#1b2433';
        x.beginPath();
        x.arc(50 + s * 13, 51, 6, 0, 7);
        x.fill();
      }
      x.strokeStyle = '#fff';
      x.lineWidth = 4;
      x.beginPath();
      x.arc(50, 68, 9, 0.2, Math.PI - 0.2);
      x.stroke();
    });
    sp('gla', 100, 112, (x) => {
      ['#ff4d5e', '#ff9f3f', '#ffd62e', '#5fd84f', '#4a8dff', '#a531ee'].forEach((c, i) => {
        x.fillStyle = c;
        x.beginPath();
        x.moveTo(50, 48);
        x.arc(50, 48, 46, (i * Math.PI) / 3 - 0.5, ((i + 1) * Math.PI) / 3 - 0.5);
        x.fill();
      });
      x.fillStyle = '#ffffff50';
      x.beginPath();
      x.arc(50, 48, 24, 0, 7);
      x.fill();
      x.fillStyle = '#ffffffc0';
      x.beginPath();
      x.ellipse(33, 23, 13, 7, -0.65, 0, 7);
      x.fill();
      x.strokeStyle = '#fff';
      x.lineWidth = 5;
      x.beginPath();
      x.arc(50, 48, 44, 0, 7);
      x.stroke();
    });
    /* ============ JUEGO ============ */
    let L = null,
      vu = null,
      cae_ = [],
      pop = [],
      U = 40,
      X0 = 0,
      Y0 = 0,
      tr = [];
    const px = (x) => X0 + x * U,
      py = (y) => Y0 + y * U;
    function empieza() {
      pending = [];
      L = semilla(SEM, nivel <= 200 ? nivel : 101 + (((nivel - 201) * 37) % 100), creaG);
      vu = null;
      cae_ = [];
      pop = [];
      par = [];
      Object.assign(J, {
        modo: 'juega',
        usos: 0,
        atasco: 0,
        regalo: J.regalo && J.int ? 1 : 0,
        es: '',
        an: -Math.PI / 2,
        ap: 0,
        ra: 0,
        entra: 0.6,
        teV: L.te,
        fin_: 0,
        cam: 0,
      });
      talla();
    }

    /* un globo no sale volando de lado: el ángulo se queda entre diez grados y diez grados */
    const apunta = (x, y) => {
      const a = Math.atan2(y - py(TY), x - px(TX));
      J.an = Math.max(-Math.PI + 0.17, Math.min(-0.17, a > Math.PI / 2 ? -Math.PI + 0.17 : a > 0 ? -0.17 : a));
    };
    function dispara() {
      if (J.modo !== 'juega' || vu || J.atasco || J.entra > 0 || J.fin_) return;
      const pts = [],
        r = tiro(L, J.an, pts);
      if (!r) return;
      vu = { pts, i: 0, r, c: L.q[0], es: J.es, t: 0 };
      L.q.shift();
      J.es = '';
      J.cam = 0.18;
      nota(330, 0.1, 0.16, 'sine', 0, session.mas, 880);
      J.dis = 0.15;
    }
    const lugar = (f, c) => pos(f, c, J.teV);
    function llega() {
      const { r, c, es } = vu;
      vu = null;
      const R = ponG(L, r.f, r.c, c, es);
      L.q.push(0);
      L.q[1] = 0;
      const [x0, y0] = lugar(r.f, r.c);
      if (!R.ex.length) {
        nota(180, 0.09, 0.18, 'triangle');
        for (const [a, b] of veci(r.f, r.c)) {
          const z = L.G.get(cl(a, b));
          if (z) {
            z.em = 0.18;
            const [p, q] = pos(a, b);
            z.ex_ = p - pos(r.f, r.c)[0];
            z.ey_ = q - pos(r.f, r.c)[1];
          }
        }
        J.ra = 0;
      } else {
        J.ra++;
        if (es === 'b') {
          son.golpe();
          J.sac = 0.3;
        }
        R.ex.forEach((b, i) => {
          const [x, y] = lugar(b.f, b.c_);
          pop.push({ b, x, y, t: -Math.hypot(x - x0, y - y0) * 0.045, i });
        });
        R.ca.forEach((b, i) => {
          const [x, y] = lugar(b.f, b.c_);
          cae_.push({ b, x, y, vx: (Math.random() - 0.5) * 3, vy: -2 - Math.random() * 2, t: -0.25 - i * 0.02 });
        });
        const k = R.ex.length + R.ca.length * 2;
        gana1(Math.min(12, 1 + ((k / 3) | 0)));
        if (R.ca.length > 3)
          dice({ s: R.ca.length > 9 ? T.increi : T.lluvia, b: '+' + R.ca.length, t: 1, g: 0.65, c: '#ffd84d' });
        else if (J.ra > 2) dice({ s: T.racha, b: 'x' + J.ra, t: 0.8, g: 0.55, c: '#8be28a' });
      }
      if (R.ba) {
        J.sac = 0.15;
        nota(120, 0.3, 0.25, 'sawtooth');
        dice({ s: T.bajan, t: 0.8, g: 0.5, c: '#ff9aa6' });
      }
      if (listoG(L)) {
        J.fin_ = 1;
        for (const [k, b] of [...L.G]) {
          const [x, y] = lugar(b.f, b.c_);
          pop.push({ b, x, y, t: -0.35 - Math.random() * 0.5, i: 3 });
          L.G.delete(k);
        }
        after(() => ganaP(), 750);
        return;
      }
      L.q[1] = sacaG(L);
      if (!L.G.size || [...L.G.values()].every((b) => b.t !== 'n' || b.c !== L.q[0])) {
        const h = [...L.G.values()].filter((b) => b.t === 'n');
        if (h.length) L.q[0] = sacaG(L);
      }
      if (es && pasado(L)) {
        // Leave room for the next shot when a rescue power was used at the line.
        const last = Math.max(...Array.from(L.G.values(), b=>b.f));
        L.te=Math.max(0,12-last);
        L.fa=0;
      }
      if (pasado(L))
        after(() => {
          if (pasado(L)) atasca(T.llegaron);
        }, 250);
    }
    function sopla() {
      const m = Math.max(...[...L.G.values()].map((b) => b.f));
      for (const [k, b] of [...L.G])
        if (b.f >= m - 1 && b.t !== 'p') {
          const [x, y] = lugar(b.f, b.c_);
          cae_.push({ b, x, y, vx: (Math.random() - 0.5) * 10, vy: -4 - Math.random() * 4, t: 0 });
          L.G.delete(k);
        }
      for (const b of caen(L)) {
        const [x, y] = lugar(b.f, b.c_);
        cae_.push({ b, x, y, vx: 0, vy: -2, t: 0 });
      }
      L.te = Math.max(0, L.te - 1);
      L.fa = 0;
      ruido(0.6, 0.4, 1400, 300);
      if (listoG(L)) {
        J.fin_ = 1;
        after(() => ganaP(), 700);
      }
    }
    const libre_ = () => !vu && !J.es && !J.fin_;
    ayudas([
      {
        k: 'a',
        n: T.arco,
        s: '<svg viewBox="0 0 48 48"><g stroke="none"><path d="M24 24 42 24A18 18 0 0 0 33 8.400z" fill="#ff4d5e"/><path d="M24 24 33 8.400A18 18 0 0 0 15 8.400z" fill="#ffd62e"/><path d="M24 24 15 8.400A18 18 0 0 0 6 24z" fill="#5fd84f"/><path d="M24 24 6 24A18 18 0 0 0 15 39.600z" fill="#4a8dff"/><path d="M24 24 15 39.600A18 18 0 0 0 33 39.600z" fill="#a531ee"/><path d="M24 24 33 39.600A18 18 0 0 0 42 24z" fill="#ff9f3f"/></g></svg>',
        si: libre_,
        f: () => {
          J.es = 'a';
        },
      },
      {
        k: 'b',
        n: T.bomba,
        s: SV('<circle cx="22" cy="28" r="14" fill="#2f3648"/><path d="M32 17q4-9 10-5" stroke="#c08a5c"/>'),
        si: libre_,
        f: () => {
          J.es = 'b';
        },
      },
      {
        k: 'c',
        n: T.sopla,
        s: SV('<path d="M5 18h24a6 6 0 1 0-6-6M5 27h34a6 6 0 1 1-6 6M5 36h16"/>'),
        si: () => !vu && !J.fin_ && L && L.G.size > 0,
        f: sopla,
      },
    ]);
    function actualiza(dt) {
      J.t += dt;
      musica();
      letreros(dt);
      for (const k of ['sac', 'entra', 'cam', 'dis']) J[k] = Math.max(0, (J[k] || 0) - dt);
      J.teV += (L.te - J.teV) * Math.min(1, dt * 9);
      pideAyu(dt);
      if (J.dir && J.modo === 'juega') J.an = Math.max(-Math.PI + 0.17, Math.min(-0.17, J.an + J.dir * dt * 1.3));
      if (vu) {
        vu.i += dt * 58;
        if (Math.random() < 0.6) tr.push({ x: vu.x, y: vu.y, c: vu.c, t: 0.25 });
        if (vu.i >= vu.pts.length) llega();
        else {
          const a = vu.pts[vu.i | 0],
            b = vu.pts[Math.min(vu.pts.length - 1, (vu.i | 0) + 1)],
            k = vu.i % 1;
          vu.x = a[0] + (b[0] - a[0]) * k;
          vu.y = a[1] + (b[1] - a[1]) * k;
        }
      }
      for (const t of tr) t.t -= dt;
      tr = tr.filter((t) => t.t > 0 && t.x !== undefined);
      for (const p of pop) {
        const a = p.t;
        p.t += dt;
        if (a < 0 && p.t >= 0) {
          nota(ESC[Math.min(ESC.length - 1, p.i % 10)] || 660, 0.1, 0.17, 'triangle');
          ruido(0.05, 0.14, 3000, 1200);
          chispa(
            px(p.x),
            py(p.y),
            p.b.t === 'n' ? [CO[p.b.c][1], CO[p.b.c][0], '#fff'] : ['#ffd84d', '#ff6a3c', '#fff'],
            p.b.t === 'b' ? 24 : 9,
            p.b.t === 'b' ? 420 : 260,
          );
        }
      }
      pop = pop.filter((p) => p.t < 0.12);
      for (const c of cae_) {
        c.t += dt;
        if (c.t < 0) continue;
        c.vy += 26 * dt;
        c.x += c.vx * dt;
        c.y += c.vy * dt;
        if (c.b.t === 'p' && !c.sa) {
          c.sa = 1;
          gana1(5);
          dice({ s: T.gracias, t: 1.1, g: 0.6, c: '#7ee0ff', im: 'o10' });
          son.turbo && son.turbo();
        }
        if (c.y > TY + 0.2 && !c.no) {
          c.no = 1;
          if (c.b.t !== 'p') {
            chispa(px(c.x), py(c.y), c.b.t === 'n' ? CO[c.b.c][1] : '#98a3b6', 6, 200);
            nota(ESC[(Math.random() * 8) | 0] || 500, 0.07, 0.1, 'triangle');
          }
        }
      }
      cae_ = cae_.filter((c) => !c.no);
      for (const b of L.G.values()) if (b.em > 0) b.em -= dt;
      if (J.modo === 'pasa') sigueP(dt);
      pintaHud();
    }
    /* ============ PINTAR ============ */
    function talla() {
      D = Math.min(devicePixelRatio || 1, 1.75);
      W = cv.width = (innerWidth * D) | 0;
      H = cv.height = (innerHeight * D) | 0;
      const pe = innerWidth < 700,
        ar = (pe ? 122 : 78) * D,
        ab = (pe ? 102 : 106) * D,
        al = H - ar - ab;
      U = Math.min((W - 10 * D) / 11.1, al / ALT);
      X0 = W / 2 - 5.5 * U;
      Y0 = ar + (al - ALT * U) * 0.5;
    }
    const focos = () => [];
    function dibG(b, x, y, e = 1) {
      const k = b.t === 'p' ? 'glp' : b.t === 'k' ? 'glk' : b.t === 'b' ? 'glb' : 'gl' + b.c,
        s = U * 0.985 * e;
      g.drawImage(S[k], px(x) - s / 2, py(y) - s * 0.49, s, s * 1.12);
    }
    function pinta(dt) {
      if (!L) return;
      g.setTransform(1, 0, 0, 1, 0, 0);
      g.drawImage(paisaje(), 0, 0);
      const sa = calma ? 0 : J.sac * U * 0.6;
      g.translate((Math.random() - 0.5) * sa, (Math.random() - 0.5) * sa);
      g.fillStyle = '#ffffff4a';
      g.beginPath();
      rr(g, px(0) - U * 0.12, py(0) - U * 0.2, U * 11.24, U * (ALT + 0.2), U * 0.4);
      g.fill();
      const tc = py(J.teV * AL_);
      g.fillStyle = '#7a5fc4';
      g.beginPath();
      rr(g, px(0) - U * 0.12, py(0) - U * 0.2, U * 11.24, tc - py(0) + U * 0.2, U * 0.15);
      g.fill();
      for (let i = 0; i < 22; i++) {
        g.fillStyle = i % 2 ? '#ffd84d' : '#ff8fc4';
        g.beginPath();
        g.arc(px(i * 0.5 + 0.25), tc, U * 0.17, 0, Math.PI);
        g.fill();
      }
      const ce = [...L.G.values()].some((b) => pos(b.f, b.c_, L.te)[1] > LIM - 1.8);
      g.strokeStyle = ce ? `rgba(239,62,66,${0.55 + 0.4 * Math.sin(J.t * 7)})` : '#ffffff90';
      g.lineWidth = U * 0.07;
      g.setLineDash([U * 0.3, U * 0.25]);
      g.beginPath();
      g.moveTo(px(0), py(LIM + 0.5));
      g.lineTo(px(11), py(LIM + 0.5));
      g.stroke();
      g.setLineDash([]);
      const en = J.entra > 0 ? J.entra / 0.6 : 0;
      for (const b of L.G.values()) {
        const [x, y] = lugar(b.f, b.c_),
          z = b.em > 0 ? Math.sin((b.em / 0.18) * Math.PI) * 0.12 : 0,
          e = en ? Math.max(0, en * 1.5 - 0.5 + b.f * 0.05) : 0;
        dibG(b, x + (b.ex_ || 0) * z, y + (b.ey_ || 0) * z - e * e * 9 + Math.sin(J.t * 1.6 + b.f + b.c_) * 0.018);
      }
      /* la guía de puntos: enseña también el primer rebote */
      if (!vu && J.modo === 'juega' && !J.atasco && !en) {
        const pt = [];
        tiro(L, J.an, pt);
        const m = Math.min(pt.length, nivel < 6 ? 120 : 70);
        for (let i = 2; i < m; i += 2) {
          const k = (i + ((J.t * 9) % 2)) | 0;
          if (!pt[k]) break;
          g.globalAlpha = 1 - (i / m) * 0.6;
          g.fillStyle = '#fff';
          g.strokeStyle = '#1B3A4Ba0';
          g.lineWidth = U * 0.045;
          g.beginPath();
          g.arc(px(pt[k][0]), py(pt[k][1]), U * 0.14, 0, 7);
          g.fill();
          g.stroke();
        }
        g.globalAlpha = 1;
      }
      for (const t of tr) {
        g.globalAlpha = t.t * 2;
        g.fillStyle = CO[t.c][0];
        g.beginPath();
        g.arc(px(t.x), py(t.y), U * 0.3 * t.t * 4, 0, 7);
        g.fill();
      }
      g.globalAlpha = 1;
      /* el cañón y los dos globos que siguen */
      const bx = px(TX),
        by = py(TY);
      g.save();
      g.translate(bx, by);
      g.rotate(J.an + Math.PI / 2);
      const re = (J.dis || 0) * U * 1.5;
      g.fillStyle = '#a3161f';
      g.beginPath();
      rr(g, -U * 0.62, -U * 1.05 + re, U * 1.24, U * 1.5, U * 0.25);
      g.fill();
      g.fillStyle = gr(g, 0, -U, 0, U * 0.4, '#ff8a7c', '#e5383b');
      g.beginPath();
      rr(g, -U * 0.56, -U * 1.05 + re, U * 1.12, U * 1.4, U * 0.22);
      g.fill();
      g.fillStyle = '#ffd84d';
      g.fillRect(-U * 0.62, -U * 1.05 + re, U * 1.24, U * 0.2);
      g.restore();
      if (!vu && L.q.length && J.modo === 'juega') {
        const k = 1 - (J.cam || 0) / 0.18;
        if (J.es) dibG({ t: J.es === 'b' ? 'b' : 'n', c: 0 }, TX, TY - 0.1, J.es === 'b' ? 1.05 : 0);
        if (J.es === 'a') {
          const s = U * 1.05;
          g.drawImage(S.gla, bx - s / 2, by - U * 0.1 - s * 0.49, s, s * 1.12);
        } else if (!J.es) dibG({ t: 'n', c: L.q[0] }, TX + 1.9 * (1 - k), TY - 0.1, 0.75 + 0.25 * k);
      }
      if (L.q.length > 1 && J.modo === 'juega') {
        g.fillStyle = '#ffffffb0';
        g.beginPath();
        g.arc(px(TX + 2), by, U * 0.52, 0, 7);
        g.fill();
        dibG({ t: 'n', c: L.q[1] }, TX + 2, TY, 0.72);
        g.strokeStyle = '#1B3A4B';
        g.lineWidth = U * 0.07;
        g.beginPath();
        g.arc(px(TX + 2), by, U * 0.66, 0.5, 2);
        g.stroke();
      }
      {
        const e = U * 1.7;
        g.drawImage(
          S['o' + datos.k],
          px(TX - 2) - e / 2,
          by - e * 0.5 - Math.abs(Math.sin(J.t * (J.modo === 'pasa' ? 9 : 2))) * U * 0.1,
          e,
          e,
        );
      }
      /* cuántos fallos faltan para que baje el techo */
      for (let i = 0; i < L.k; i++) {
        g.fillStyle = i < L.k - L.fa ? '#ffd84d' : '#1B3A4B40';
        g.beginPath();
        g.arc(px(0.5 + i * 0.42), by + U * 0.2, U * 0.14, 0, 7);
        g.fill();
      }
      if (vu) {
        if (vu.es === 'a') {
          const s = U;
          g.drawImage(S.gla, px(vu.x) - s / 2, py(vu.y) - s / 2, s, s * 1.12);
        } else dibG({ t: vu.es === 'b' ? 'b' : 'n', c: vu.c }, vu.x || TX, vu.y || TY);
      }
      for (const p of pop) dibG(p.b, p.x, p.y, p.t < 0 ? 1 + Math.max(0, 0.1 + p.t) * 0.8 : 1.1 + p.t * 4);
      for (const c of cae_) dibG(c.b, c.x, c.y);
      pintaPar(dt || 0);
      pintaLetreros(py(ALT * 0.5));
    }
    function pintaHud() {
      if (!L) return;
      hud(J.modo === 'pasa' || J.fin_ ? 100 : (1 - quedaG(L) / L.tot) * 100);
    }
    /* dedo: se apunta al tocar y se suelta al levantar. Tocar el globito de al lado los cambia */
    const cambia_ = () => {
      if (vu || J.modo !== 'juega' || J.es) return;
      [L.q[0], L.q[1]] = [L.q[1], L.q[0]];
      J.cam = 0.18;
      nota(620, 0.08, 0.14);
    };
    cv.addEventListener('pointerdown', (e) => {
      if (J.modo !== 'juega') return;
      audio();
      cv.setPointerCapture(e.pointerId);
      const x = e.clientX * D,
        y = e.clientY * D;
      if (Math.hypot(x - px(TX + 2), y - py(TY)) < U * 0.95) {
        cambia_();
        return;
      }
      if (y < py(TY) + U * 0.6) {
        J.ap = 1;
        apunta(x, y);
      }
    });
    cv.addEventListener('pointermove', (e) => {
      if (J.modo === 'juega' && (J.ap || e.pointerType === 'mouse')) apunta(e.clientX * D, e.clientY * D);
    });
    addEventListener('pointerup', () => {
      if (J.ap) {
        J.ap = 0;
        dispara();
      }
    });
    addEventListener('pointercancel', () => {
      J.ap = 0;
    });
    addEventListener('keyup', () => {
      J.dir = 0;
    });
    addEventListener('blur', () => {
      J.dir = J.ap = 0;
    });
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
      if (k === 'ArrowLeft' || k === 'ArrowRight') {
        J.dir = k === 'ArrowLeft' ? -1 : 1;
        return true;
      }
      if (k === 'ArrowUp') {
        cambia_();
        return true;
      }
      if (k === 'ArrowDown') {
        c[0].focus();
        return true;
      }
      if (k === 'Enter' || k === ' ') {
        dispara();
        return true;
      }
    }
    const PRUEBA = {
      get L() {
        return L;
      },
      get vu() {
        return vu;
      },
      tiro,
      ponG,
      creaG,
      usa,
      dispara,
      listoG,
      pasado,
      sacaG,
      pos,
      veci,
      cl,
      get cae() {
        return cae_;
      },
    };

    return { empieza, actualiza, pinta, pintaHud, talla, focos, test: PRUEBA, tecla };
  }

  const key = document.body.dataset.game;
  const { T, AJ, SAB, GRAN, SEM } = {
    tubos: tubosConfig,
    autobuses: autobusesConfig,
    vuelta: vueltaConfig,
    'color-balloons': globosConfig,
  }[key]();
  difficulty.configure(SAB, GRAN);
  const J = { modo: 'menu', t: 0, int: 0, usos: 0, atasco: 0, pasa: 0, sac: 0, pide: 0 };
  let pending = [];
  function after(fn, ms) {
    pending.push({ fn, time: ms / 1000 });
  }
  const empieza = () => scene.empieza(),
    focos = () => scene.focos(),
    pintaHud = () => scene.pintaHud();
  /* ============ LO QUE COMPARTEN LOS CUATRO JUEGOS DE PENSAR ============ */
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
  /* gente de colores: la misma carita en la fila y dentro del autobús */
  CO.forEach((c, i) => {
    sp('g' + i, 84, 104, (x) => {
      for (const s of [-1, 1]) bola(x, 42 + s * 20, 18, 11, ...c);
      x.fillStyle = c[2];
      for (const s of [-1, 1]) {
        x.beginPath();
        x.ellipse(42 + s * 13, 97, 10, 6, 0, 0, 7);
        x.fill();
      }
      x.fillStyle = gr(x, 0, 40, 0, 98, c[0], c[1], c[2]);
      x.beginPath();
      x.moveTo(42, 38);
      x.bezierCurveTo(76, 44, 76, 92, 66, 96);
      x.lineTo(18, 96);
      x.bezierCurveTo(8, 92, 8, 44, 42, 38);
      x.fill();
      x.fillStyle = '#ffffff66';
      x.beginPath();
      x.ellipse(42, 78, 14, 15, 0, 0, 7);
      x.fill();
      cabe_(x, 42, 36, 28, c);
    });
    sp('h' + i, 64, 64, (x) => {
      for (const s of [-1, 1]) bola(x, 32 + s * 17, 13, 9, ...c);
      cabe_(x, 32, 34, 26, c);
    });
  });
  function cabe_(x, a, b, r, c) {
    bola(x, a, b, r, ...c);
    x.strokeStyle = '#ffffffb0';
    x.lineWidth = r * 0.09;
    x.beginPath();
    x.arc(a, b, r * 0.95, 0, 7);
    x.stroke();
    for (const s of [-1, 1]) {
      x.fillStyle = '#fff';
      x.beginPath();
      x.ellipse(a + s * r * 0.36, b - r * 0.08, r * 0.24, r * 0.3, 0, 0, 7);
      x.fill();
      x.fillStyle = '#1b2433';
      x.beginPath();
      x.ellipse(a + s * r * 0.32, b - r * 0.02, r * 0.14, r * 0.19, 0, 0, 7);
      x.fill();
    }
    x.strokeStyle = '#1b2433';
    x.lineWidth = r * 0.1;
    x.beginPath();
    x.arc(a, b + r * 0.3, r * 0.24, 0.25, Math.PI - 0.25);
    x.stroke();
  }
  /* autobús visto desde arriba, mirando hacia arriba. con asientos (parado) o con flecha (en el estacionamiento) */
  const LARGO = { 4: 1.78, 6: 2.38, 8: 2.95, 10: 3.5 },
    GRIS_ = ['#e4e8ef', '#a7b0c0', '#6d7789'];
  function busSp(c, z, as) {
    const k = 'bus' + c + '_' + z + (as ? 'a' : 'f');
    if (S[k]) return S[k];
    const w = 120,
      h = Math.round(120 * LARGO[z]),
      q = c < 0 ? GRIS_ : CO[c];
    sp(k, w, h, (x) => {
      x.fillStyle = '#2a3145';
      for (const s of [0, 1])
        for (const y of [h * 0.2, h * 0.76]) {
          rr(x, s ? w - 13 : 3, y - 13, 10, 26, 4);
          x.fill();
        }
      for (const s of [0, 1]) {
        x.fillStyle = q[2];
        rr(x, s ? w - 10 : 0, 24, 10, 13, 4);
        x.fill();
      }
      x.fillStyle = q[2];
      rr(x, 8, 5, w - 16, h - 9, 22);
      x.fill();
      x.fillStyle = gr(x, 8, 0, w - 8, 0, q[1], q[0], q[1]);
      rr(x, 8, 3, w - 16, h - 12, 22);
      x.fill();
      x.fillStyle = gr(x, 0, 12, 0, 40, '#e9fbff', '#7cc3e6');
      x.beginPath();
      x.moveTo(24, 16);
      x.quadraticCurveTo(w / 2, 8, w - 24, 16);
      x.lineTo(w - 20, 36);
      x.quadraticCurveTo(w / 2, 29, 20, 36);
      x.fill();
      x.fillStyle = '#fff6c9';
      for (const s of [18, w - 32]) {
        rr(x, s, 6, 14, 7, 3);
        x.fill();
      }
      x.fillStyle = '#ff6a5a';
      for (const s of [16, w - 30]) {
        rr(x, s, h - 16, 14, 6, 3);
        x.fill();
      }
      x.fillStyle = q[2] + '66';
      rr(x, 18, 42, w - 36, h - 64, 13);
      x.fill();
      x.fillStyle = '#ffffff38';
      rr(x, 18, 42, w - 36, 8, 4);
      x.fill();
      if (as) {
        for (let i = 0; i < z; i++) {
          const [a, b] = asiento(z, i, w, h);
          x.fillStyle = '#0d122a88';
          x.beginPath();
          x.arc(a, b, 17, 0, 7);
          x.fill();
          x.strokeStyle = '#ffffff55';
          x.lineWidth = 2.5;
          x.stroke();
        }
      } else {
        const m = (42 + h - 22) / 2,
          l = Math.min(36, h * 0.15);
        x.fillStyle = q[2];
        x.beginPath();
        x.moveTo(w / 2, m - l - 7);
        x.lineTo(w / 2 + 33, m - l + 28);
        x.lineTo(w / 2 + 13, m - l + 28);
        x.lineTo(w / 2 + 13, m + l + 9);
        x.lineTo(w / 2 - 13, m + l + 9);
        x.lineTo(w / 2 - 13, m - l + 28);
        x.lineTo(w / 2 - 33, m - l + 28);
        x.fill();
        x.fillStyle = '#fff';
        x.beginPath();
        x.moveTo(w / 2, m - l - 10);
        x.lineTo(w / 2 + 30, m - l + 22);
        x.lineTo(w / 2 + 11, m - l + 22);
        x.lineTo(w / 2 + 11, m + l + 4);
        x.lineTo(w / 2 - 11, m + l + 4);
        x.lineTo(w / 2 - 11, m - l + 22);
        x.lineTo(w / 2 - 30, m - l + 22);
        x.fill();
      }
    });
    return S[k];
  }
  function asiento(z, i, w, h) {
    const f = z / 2,
      r = i >> 1;
    return [w / 2 + (i % 2 ? 19.5 : -19.5), 62 + (h - 64 - 38) * (f === 1 ? 0.5 : r / (f - 1))];
  }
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

  const MAXL = 3.5;
  /* ============ AUTOBUSES QUE SE MUEVEN Y GENTE QUE SE SUBE (lo comparten dos juegos) ============ */
  let pk = [],
    V = [],
    vue = [],
    BH = [],
    YR = 0,
    BU = 40,
    u_ = 30;
  const medida = (v) => LARGO[v.z];
  function ruta(v, pts, u1, fin, rev) {
    const p = [[v.x, v.y], ...pts];
    let l = 0;
    const ac = [0];
    for (let i = 1; i < p.length; i++) {
      l += Math.hypot(p[i][0] - p[i - 1][0], p[i][1] - p[i - 1][1]);
      ac.push(l);
    }
    v.r = { p, ac, l, s: 0, v: Math.max(l / 0.95, 760 * D), u0: v.u, u1, fin, rev };
    chispa(v.x - Math.sin(v.a) * v.u, v.y + Math.cos(v.a) * v.u, ['#ffffffd0', '#dfe6ee'], 6, 90);
  }
  function enRuta(r, s) {
    if (s <= 0) return r.p[0];
    if (s >= r.l) return r.p[r.p.length - 1];
    let i = 1;
    while (r.ac[i] < s) i++;
    const k = (s - r.ac[i - 1]) / (r.ac[i] - r.ac[i - 1] || 1),
      a = r.p[i - 1],
      b = r.p[i];
    return [a[0] + (b[0] - a[0]) * k, a[1] + (b[1] - a[1]) * k];
  }
  function andar(v, dt) {
    const r = v.r;
    if (!r) return;
    r.s += r.v * dt * (r.s < r.l * 0.12 ? 0.6 : 1);
    const k = Math.min(1, r.s / r.l),
      e = Math.min(v.u * 0.8, r.s, Math.max(0, r.l - r.s)),
      a = enRuta(r, r.s - e),
      b = enRuta(r, r.s + e);
    v.x = (a[0] + b[0]) / 2;
    v.y = (a[1] + b[1]) / 2;
    v.u = r.u0 + (r.u1 - r.u0) * sua(k);
    if (Math.hypot(b[0] - a[0], b[1] - a[1]) > 1 && !(r.rev && r.s < r.ac[1] * 0.9)) {
      let d = Math.atan2(b[0] - a[0], a[1] - b[1]) - v.a;
      d = Math.atan2(Math.sin(d), Math.cos(d));
      v.a += d * Math.min(1, dt * 17);
    }
    if (r.s >= r.l) {
      v.r = null;
      [v.x, v.y] = r.p[r.p.length - 1];
      r.fin && r.fin();
    }
  }
  const libre = () => {
    for (let i = 0; i < J.es; i++) if (!pk.some((v) => v.h === i)) return i;
    return -1;
  };
  function aparca(v, pts) {
    v.h = libre();
    v.est = 'va';
    v.n = 0;
    v.f = v.z;
    v.as = 1;
    pk.push(v);
    const b = BH[v.h];
    son.brinca && son.brinca();
    nota(262, 0.14, 0.13, 'square');
    nota(330, 0.18, 0.12, 'square', 0.09);
    ruta(v, [...pts(b), [b.x, YR], [b.x, b.y]], BU, () => {
      v.est = 'pk';
      v.a = 0;
      nota(523, 0.09, 0.12, 'triangle');
      v.bo = 0.25;
    });
  }
  function sube(c, x, y, v) {
    v.f--;
    vue.push({ c, x, y, v, i: v.z - v.f - 1, t: 0 });
  }
  function seVa(v) {
    v.est = 'se';
    pk.splice(pk.indexOf(v), 1);
    const t = J.t;
    J.co = t - (J.ct || -9) < 3.2 ? (J.co || 1) + 1 : 1;
    J.ct = t;
    [523, 659, 784].forEach((f, i) =>
      nota(f * (1 + 0.12 * Math.min(5, J.co - 1)), 0.18, 0.18, 'triangle', i * 0.07),
    );
    chispa(v.x, v.y - v.u, [CO[v.c][1], '#ffd84d', '#fff'], 22);
    gana1(J.co);
    if (J.co > 1) dice({ s: T.combo[Math.min(3, J.co - 2)], b: '+' + J.co, t: 0.9, g: 0.62, c: '#ffd84d' });
    ruta(
      v,
      [
        [v.x, YR],
        [-v.u * 4, YR],
      ],
      BU,
      () => {
        v.est = 'ido';
      },
      1,
    );
  }
  function gente(dt) {
    for (const q of vue) {
      q.t += dt * 3.1;
      if (q.t >= 1) {
        q.v.n++;
        nota(ESC[Math.min(ESC.length - 1, q.v.n - 1)] || 880, 0.08, 0.12, 'triangle');
        q.v.bo = 0.14;
        if (q.v.n >= q.v.z) q.v.adios = 0.28;
      }
    }
    vue = vue.filter((q) => q.t < 1);
    for (const v of V) {
      if (v.adios > 0 && (v.adios -= dt) <= 0) seVa(v);
      if (v.bo > 0) v.bo -= dt;
      if (v.r) andar(v, dt);
    }
  }
  function dibBus(v, g_ = g) {
    const sp_ = busSp(v.oc ? -1 : v.c, v.z, v.as),
      u = v.u * (1 + (v.bo > 0 ? Math.sin((v.bo / 0.25) * Math.PI) * 0.07 : 0)),
      l = u * medida(v);
    g_.save();
    g_.translate(v.x + (v.dx || 0), v.y + (v.dy || 0));
    g_.rotate(v.a);
    g_.globalAlpha = 0.25;
    g_.fillStyle = '#0b1526';
    g_.beginPath();
    const s = u * 0.07;
    rr(
      g_,
      -u * 0.44 + s * Math.cos(v.a) + s * Math.sin(v.a),
      -l * 0.48 + s * Math.cos(v.a) - s * Math.sin(v.a),
      u * 0.88,
      l * 0.96,
      u * 0.18,
    );
    g_.fill();
    g_.globalAlpha = 1;
    g_.drawImage(sp_, -u / 2, -l / 2, u, l);
    if (v.as && v.n) {
      const w = sp_.width,
        h = sp_.height,
        k = u / w;
      for (let i = 0; i < v.n; i++) {
        const [a, b] = asiento(v.z, i, w, h),
          e = u * 0.33;
        g_.drawImage(S['h' + v.c], a * k - u / 2 - e / 2, b * k - l / 2 - e / 2, e, e);
      }
    }
    if (v.oc) {
      g_.translate(0, l * 0.5 - u * 0.48);
      g_.rotate(-v.a);
      g_.fillStyle = '#fff';
      g_.beginPath();
      g_.arc(0, 0, u * 0.27, 0, 7);
      g_.fill();
      g_.fillStyle = '#39465e';
      g_.font = `700 ${u * 0.44}px Fredoka`;
      g_.textAlign = 'center';
      g_.textBaseline = 'middle';
      g_.fillText('?', 0, u * 0.03);
    }
    g_.restore();
  }
  function pintaVuelo() {
    for (const q of vue) {
      const v = q.v,
        w = 120,
        h = w * medida(v),
        [a, b] = asiento(v.z, q.i, w, h),
        k = v.u / w,
        x1 = v.x + (a - w / 2) * k,
        y1 = v.y + (b - h / 2) * k,
        t = sua(q.t),
        e = BU * (0.62 - 0.28 * t);
      g.drawImage(
        S['g' + q.c],
        q.x + (x1 - q.x) * t - e / 2,
        q.y + (y1 - q.y) * t - Math.sin(t * Math.PI) * BU * 0.8 - e * 0.6,
        e,
        e * 1.24,
      );
    }
  }
  /* los puestos: los abiertos, los que se abren con ayuda y el aviso rojo cuando queda uno solo */
  function pintaPuestos(n, tot, x0, x1) {
    g.fillStyle = '#4b566b';
    g.beginPath();
    rr(g, x0, YR - BU * 0.62, x1 - x0, BU * 1.24, x0 < 0 ? 0 : BU * 0.3);
    g.fill();
    g.strokeStyle = '#ffffff70';
    g.lineWidth = BU * 0.06;
    g.setLineDash([BU * 0.4, BU * 0.35]);
    g.beginPath();
    g.moveTo(x0 + BU * 0.3, YR);
    g.lineTo(x1 - BU * 0.3, YR);
    g.stroke();
    g.setLineDash([]);
    const ult = pk.length >= n - 1 && J.modo === 'juega';
    for (let i = 0; i < tot; i++) {
      const b = BH[i],
        w = BU * 1.14,
        l = BU * MAXL,
        ab = i < n,
        lib = ab && !pk.some((v) => v.h === i);
      g.fillStyle = ab ? '#5b6880' : '#5b688055';
      g.beginPath();
      rr(g, b.x - w / 2, b.y - l / 2 - BU * 0.06, w, l + BU * 0.12, BU * 0.16);
      g.fill();
      g.lineWidth = BU * 0.06;
      g.strokeStyle =
        lib && ult ? `rgba(255,${(90 + 60 * Math.sin(J.t * 7)) | 0},80,1)` : ab ? '#ffffffd0' : '#ffffff60';
      g.stroke();
      if (!ab) {
        g.fillStyle = '#ffffffa8';
        g.fillRect(b.x - BU * 0.2, b.y - BU * 0.05, BU * 0.4, BU * 0.1);
        g.fillRect(b.x - BU * 0.05, b.y - BU * 0.2, BU * 0.1, BU * 0.4);
      } else if (lib) {
        g.fillStyle = '#ffffff50';
        g.font = `700 ${BU * 0.55}px Fredoka`;
        g.textAlign = 'center';
        g.textBaseline = 'middle';
        g.fillText('P', b.x, b.y);
      }
    }
  }
  function dedo(x, y) {
    const k = Math.abs(Math.sin(J.t * 4)) * BU * 0.35,
      r = BU * 0.5;
    g.save();
    g.translate(x + r * 0.3, y + r * 0.5 + k);
    g.rotate(-0.35);
    g.fillStyle = '#fff';
    g.strokeStyle = '#1B3A4B';
    g.lineWidth = r * 0.13;
    g.beginPath();
    rr(g, -r * 0.22, 0, r * 0.44, r * 1.2, r * 0.22);
    g.fill();
    g.stroke();
    g.beginPath();
    rr(g, -r * 0.45, r * 0.75, r * 1.15, r * 0.95, r * 0.35);
    g.fill();
    g.stroke();
    g.fillRect(-r * 0.15, r * 0.7, r * 0.3, r * 0.3);
    g.restore();
  }
  /* si un autobús ya está lleno y saliendo, el toque se guarda y se cumple en cuanto deja el puesto */
  function lleno(f) {
    if (pk.some((v) => v.f <= 0)) {
      J.cola = f;
      return;
    }
    nota(196, 0.12, 0.14, 'triangle');
    J.llen = 0.4;
  }
  function esperaP() {
    if (J.cola && pk.length < J.es) {
      const f = J.cola;
      J.cola = null;
      f();
    }
  }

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
  function autobuses() {
    /* ============ AUTOBUSES: reglas puras. El ancho de un autobús es 1 ============ */
    const LAR = { 4: 1.78, 6: 2.38, 10: 3.5 },
      GAP = 0.1;
    function paramB(n) {
      const d = dif(n),
        s = sabor(n);
      return {
        k: Math.min(30, Math.max(3, Math.round((3 + d * 0.85) * (s.k || 1)))),
        c: Math.max(2, Math.min(10, Math.round(1.8 + d * 0.34) + (s.mas || 0))),
        w: n < 3 ? 2 : n < 6 ? 3 : 4,
        es: 4,
        ta: s.ta || (n < 3 ? [4, 6] : n < 8 ? [4, 4, 6, 6, 10] : [4, 4, 6, 6, 6, 10, 10]),
        dg: n > 2,
        oc: s.oc || 0,
        ru: n < 3 ? 4 : n < 6 ? 3 : 2,
      };
    }
    const ejes = (b) => {
      const x = Math.sin(b.a),
        y = -Math.cos(b.a);
      return [x, y];
    };
    function toca2(a, b) {
      const A = a.e,
        B = b.e,
        dx = b.x - a.x,
        dy = b.y - a.y;
      for (const [ux, uy] of [A, [-A[1], A[0]], B, [-B[1], B[0]]]) {
        const p = Math.abs(dx * ux + dy * uy),
          r = (q, e) => q.l * Math.abs(e[0] * ux + e[1] * uy) + q.w * Math.abs(-e[1] * ux + e[0] * uy);
        if (p >= r(a, A) + r(b, B)) return false;
      }
      return true;
    }
    const camB = (b, S) => {
      const D = S * 1.5;
      return { x: b.x + b.e[0] * (D / 2), y: b.y + b.e[1] * (D / 2), e: b.e, l: b.l + D / 2, w: b.w - 0.07 };
    };
    const conGap = (b) => ({ ...b, l: b.l + GAP / 2, w: b.w + GAP / 2 });
    /* se colocan al revés: el último en entrar siempre puede salir. Así ningún estacionamiento queda trancado */
    function loteB(n, sem, p) {
      const R = azar(n * 7919 + sem * 331 + 11),
        z = [];
      for (let i = 0; i < p.k; i++) z.push(p.ta[(R() * p.ta.length) | 0]);
      z.sort((a, b) => b - a + (R() - 0.5) * 7);
      let S = Math.sqrt(z.reduce((a, v) => a + (LAR[v] + GAP) * (1 + GAP), 0) / 0.68);
      for (let q = 0; q < 30; q++, S *= 1.035) {
        const B = [];
        let ok = true;
        for (const v of z) {
          let m = 1e9,
            r = null;
          for (let i = 0; i < (B.length ? 420 : 1); i++) {
            const a = ((p.dg && R() < 0.62 ? ((R() * 4) | 0) * 2 + 1 : ((R() * 4) | 0) * 2) * Math.PI) / 4,
              b = { a, z: v, l: LAR[v] / 2, w: 0.5, x: 0, y: 0 };
            b.e = ejes(b);
            const mx = b.l * Math.abs(b.e[0]) + b.w * Math.abs(b.e[1]),
              my = b.l * Math.abs(b.e[1]) + b.w * Math.abs(b.e[0]);
            if (B.length) {
              b.x = (R() * 2 - 1) * (S / 2 - mx);
              b.y = (R() * 2 - 1) * (S / 2 - my);
            } else {
              b.x = (R() - 0.5) * S * 0.2;
              b.y = (R() - 0.5) * S * 0.2;
            }
            const s = Math.max(Math.abs(b.x), Math.abs(b.y)) + R() * 0.25;
            if (s >= m) continue;
            const g = conGap(b);
            if (B.some((o) => toca2(g, conGap(o)))) continue;
            const c = camB(b, S);
            if (B.some((o) => toca2(c, o))) continue;
            m = s;
            r = b;
          }
          if (!r) {
            ok = false;
            break;
          }
          B.push(r);
        }
        if (ok) return { S, B };
      }
      return null;
    }
    /* la fila se escribe jugando: por eso siempre hay una forma de ganar con 4 espacios y sin ayudas */
    function creaB(n, sem = 0) {
      const p = paramB(n),
        l = loteB(n, sem, p);
      if (!l) return null;
      const { S, B } = l,
        R = azar(n * 541 + sem * 77 + 3),
        k = B.length,
        cs = [];
      for (let i = 0; i < k; i++) cs.push(i % p.c);
      for (let i = k - 1; i > 0; i--) {
        const j = (R() * (i + 1)) | 0;
        [cs[i], cs[j]] = [cs[j], cs[i]];
      }
      B.forEach((b, i) => {
        b.i = i;
        b.c = cs[i];
      });
      const blo = B.map((b) => {
        const c = camB(b, S);
        return B.filter((o) => o !== b && toca2(c, o)).map((o) => o.i);
      });
      const fu = new Set(),
        or = [],
        Q = [];
      const pk = [];
      const sale = () => {
        const li = B.filter((b) => !fu.has(b.i) && blo[b.i].every((j) => fu.has(j)));
        if (!li.length) return false;
        li.sort(
          (a, b) =>
            (pk.some((q) => q.c === a.c) ? 1 : 0) - (pk.some((q) => q.c === b.c) ? 1 : 0) + (R() - 0.5) * 1.5,
        );
        const b = li[0];
        fu.add(b.i);
        or.push(b.i);
        pk.push({ c: b.c, f: b.z });
        return true;
      };
      while (pk.length < p.w && sale());
      while (pk.length) {
        const co = [...new Set(pk.map((q) => q.c))],
          u = Q[Q.length - 1],
          o = co.filter((c) => c !== u),
          c = (o.length ? o : co)[(R() * (o.length || co.length)) | 0];
        let g = 1 + ((R() * p.ru) | 0) + (R() < 0.3 ? 1 : 0);
        while (g--) {
          const q = pk.find((q) => q.c === c);
          if (!q) break;
          Q.push(c);
          if (!--q.f) {
            pk.splice(pk.indexOf(q), 1);
            while (pk.length < p.w && sale());
            break;
          }
        }
      }
      return { ...p, n, S, B, blo, Q, or };
    }

    /* ============ JUEGO ============ */
    let L = null,
      q = 0,
      fila = [],
      LT = { x: 0, y: 0, l: 100 },
      lote = null,
      loteK = '';
    const quedaE = (v) => L.blo[v.i].filter((j) => V[j].est === 'lote');
    const asoma = () => {
      for (const v of V)
        if (v.oc && v.est === 'lote' && !quedaE(v).length) {
          v.oc = 0;
          v.bo = 0.25;
          chispa(v.x, v.y, '#fff', 8, 150);
        }
    };
    function empieza() {
      pending = [];
      L = semilla(SEM, nivel, creaB);
      V = L.B.map((b) => ({
        i: b.i,
        c: b.c,
        z: b.z,
        b,
        a: b.a,
        est: 'lote',
        oc: L.oc && L.blo[b.i].length ? 1 : 0,
        n: 0,
        f: b.z,
      }));
      pk = [];
      vue = [];
      q = 0;
      fila = [...L.Q];
      Object.assign(J, {
        modo: 'juega',
        usos: 0,
        atasco: 0,
        es: 4,
        grua: 0,
        bt: 0,
        entra: 0.45,
        co: 0,
        ct: -9,
        cola: null,
        cam: 0,
      });
      talla();
    }

    /* choque: el autobús avanza hasta tocar al que estorba y vuelve. No cuesta nada */
    function topa(v) {
      const o = quedaE(v).map((j) => L.B[j]);
      let s = 0;
      const b = { ...v.b };
      while (s < L.S) {
        s += 0.07;
        b.x = v.b.x + v.b.e[0] * s;
        b.y = v.b.y + v.b.e[1] * s;
        const c = o.find((k) => toca2({ ...b, w: 0.465 }, k));
        if (c) {
          V[c.i].tem = 0.3;
          break;
        }
      }
      v.gol = { s: Math.max(0, s - 0.07), t: 0 };
      nota(196, 0.12, 0.16, 'square');
      son.golpe && after(() => son.golpe(), 110);
    }
    /* de la fila de salida al puesto, por la calle que rodea el estacionamiento */
    function camino(v) {
      return (b) => {
        const R = LT.l / 2 + u_ * 0.3,
          x = v.x - LT.x,
          y = v.y - LT.y,
          [ex, ey] = v.b.e;
        let t = 1e9;
        if (ex > 0.01) t = Math.min(t, (R - x) / ex);
        if (ex < -0.01) t = Math.min(t, (-R - x) / ex);
        if (ey > 0.01) t = Math.min(t, (R - y) / ey);
        if (ey < -0.01) t = Math.min(t, (-R - y) / ey);
        const P = [x + ex * t, y + ey * t],
          cl = (k) => Math.max(-R, Math.min(R, k)),
          E = LT.ver ? [cl(b.x - LT.x), -R] : [-R, cl(YR - LT.y)];
        const an = (p) => {
            const [a, c] = p;
            return Math.abs(c + R) < 1
              ? a + R
              : Math.abs(a - R) < 1
                ? 2 * R + c + R
                : Math.abs(c - R) < 1
                  ? 4 * R + R - a
                  : 6 * R + R - c;
          },
          pt = (s) => {
            s = ((s % (8 * R)) + 8 * R) % (8 * R);
            return s < 2 * R
              ? [s - R, -R]
              : s < 4 * R
                ? [R, s - 3 * R]
                : s < 6 * R
                  ? [5 * R - s, R]
                  : [-R, 7 * R - s];
          },
          a = an(P);
        let d = an(E) - a;
        d = ((d % (8 * R)) + 8 * R) % (8 * R);
        if (d > 4 * R) d -= 8 * R;
        const r = [P],
          es = [0, 2 * R, 4 * R, 6 * R, 8 * R, -2 * R, -4 * R, 10 * R, 12 * R]
            .map((k) => k - a)
            .filter((k) => (d > 0 ? k > 1 && k < d - 1 : k < -1 && k > d + 1))
            .sort((m, n) => Math.abs(m) - Math.abs(n));
        for (const k of es) r.push(pt(a + k));
        r.push(E);
        return r.map((p) => [p[0] + LT.x, p[1] + LT.y]);
      };
    }
    function tocaB(v) {
      if (J.modo !== 'juega' || J.entra > 0 || v.est !== 'lote' || v.gol) return;
      if (pk.length >= J.es) {
        lleno(() => tocaB(v));
        return;
      }
      const bl = quedaE(v).length;
      if (bl && !J.grua) {
        topa(v);
        return;
      }
      v.oc = 0;
      if (J.grua) {
        J.grua = 0;
        if (bl) {
          datos.bo.c--;
          guarda();
          J.usos++;
          v.est = 'va';
          v.sube = 0;
          v.h = libre();
          v.n = 0;
          v.f = v.z;
          pk.push(v);
          v.y0 = v.y;
          v.x0 = v.x;
          v.a0 = v.a;
          J.atasco = 0;
          nota(330, 0.5, 0.14, 'sine', 0, session.mas, 990);
          asoma();
          return;
        }
      }
      aparca(v, camino(v));
      J.atasco = 0;
      asoma();
    }
    const posF = (i) => {
      const c = LT.nf;
      return i < c
        ? { x: LT.fx - i * LT.fs, y: LT.fy }
        : { x: LT.fx - (2 * c - 1 - i) * LT.fs - (i === c ? 0 : 0), y: LT.fy - LT.fs * 1.2 };
    };
    /* ayudas */
    function ordena() {
      const qt = fila.slice(q),
        ad = [];
      for (const v of pk)
        for (let k = 0; k < v.f; k++) {
          const i = qt.indexOf(v.c);
          if (i < 0) break;
          qt.splice(i, 1);
          ad.push(v.c);
        }
      if (!ad.length) return false;
      fila = [...fila.slice(0, q), ...ad, ...qt];
      J.orden = 0.4;
    }
    ayudas([
      {
        k: 'a',
        n: T.puesto,
        s: SV('<rect x="10" y="8" width="28" height="32" rx="6"/><path d="M24 17v14M17 24h14" stroke="#33ad4b"/>'),
        si: () => J.es < 6,
        f: () => {
          J.es++;
        },
      },
      {
        k: 'b',
        n: T.ordena,
        s: SV(
          '<circle cx="10" cy="17" r="5" fill="#ee3b42" stroke="none"/><circle cx="24" cy="17" r="5" fill="#ee3b42" stroke="none"/><circle cx="38" cy="17" r="5" fill="#ee3b42" stroke="none"/><path d="M8 34h30M31 27l8 7-8 7"/>',
        ),
        si: () => pk.length > 0 && q < fila.length,
        f: ordena,
      },
      {
        k: 'c',
        n: T.grua,
        s: SV('<path d="M14 42V8h26M14 16h14M36 8v10M7 42h16"/><path d="M36 18a5 5 0 1 1-5 6" stroke="#ff861a"/>'),
        si: () => pk.length < J.es && V.some((v) => v.est === 'lote'),
        va: () => J.grua,
        q: () => datos.bo.c,
        libre: 1,
        f: () => {
          J.grua = J.grua ? 0 : 1;
        },
      },
    ]);
    function actualiza(dt) {
      J.t += dt;
      musica();
      letreros(dt);
      J.sac = Math.max(0, J.sac - dt);
      J.entra = Math.max(0, (J.entra || 0) - dt);
      J.llen = Math.max(0, (J.llen || 0) - dt);
      J.orden = Math.max(0, (J.orden || 0) - dt);
      J.cam = Math.max(0, (J.cam || 0) - dt * 9);
      pideAyu(dt);
      gente(dt);
      for (const v of V) {
        if (v.gol) {
          v.gol.t += dt * 3.3;
          const k = Math.sin(Math.min(1, v.gol.t) * Math.PI) * v.gol.s * u_;
          v.dx = v.b.e[0] * k;
          v.dy = v.b.e[1] * k;
          if (v.gol.t >= 1) {
            v.gol = null;
            v.dx = v.dy = 0;
          }
        }
        if (v.tem > 0) {
          v.tem -= dt;
          v.dx = Math.sin(J.t * 60) * u_ * 0.05 * (v.tem > 0 ? 1 : 0);
        }
        if (v.sube !== undefined) {
          v.sube += dt * 1.1;
          const t = sua(v.sube),
            b = BH[v.h];
          v.x = v.x0 + (b.x - v.x0) * t;
          v.y = v.y0 + (b.y - v.y0) * t - Math.sin(t * Math.PI) * u_ * 2;
          v.u = u_ + (BU - u_) * t + Math.sin(t * Math.PI) * u_ * 0.4;
          v.a = v.a0 * (1 - t);
          if (v.sube >= 1) {
            delete v.sube;
            v.as = 1;
            v.a = 0;
            v.est = 'pk';
            son.golpe();
          }
        }
      }
      if (J.modo === 'juega') {
        J.bt -= dt;
        if (q < fila.length && J.bt <= 0 && !J.entra) {
          const v = pk.find((v) => v.c === fila[q] && v.f > 0);
          if (v && v.est === 'pk') {
            const p = posF(0);
            sube(fila[q], p.x, p.y, v);
            q++;
            J.bt = 0.1;
            J.cam = 1;
          }
        }
        if (
          pk.length >= J.es &&
          q < fila.length &&
          !vue.length &&
          pk.every((v) => v.est === 'pk' && v.f > 0) &&
          !pk.some((v) => v.c === fila[q])
        )
          atasca(T.lleno);
        else if (J.atasco) J.atasco = 0;
        if (q >= fila.length && !vue.length && !pk.length) ganaP();
      }
      esperaP();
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
        y0 = (pe ? 122 : 80) * D,
        y1 = H - (pe ? 106 : 114) * D,
        al = y1 - y0,
        ver = W < H * 1.05;
      let T0, AW, x0;
      if (ver) {
        const l = Math.min(W - 14 * D, al * 0.6);
        LT = { x: W / 2, y: y1 - l / 2 - 2 * D, l, ver };
        T0 = al - l - 6 * D;
        AW = W;
        x0 = 0;
      } else {
        const l = Math.min(al, W * 0.5);
        LT = { x: W - l / 2 - 26 * D, y: y0 + al / 2, l, ver };
        T0 = Math.min(al, l * 1.05);
        AW = W - l - 26 * D - Math.min(60 * D, W * 0.06);
        x0 = 0;
      }
      u_ = LT.l / (L.S + 0.55);
      BU = Math.min((T0 * 0.52) / 3.62, (AW - 22 * D) / (6 * 1.24));
      const cx = x0 + AW / 2,
        base = ver ? y0 + T0 : y0 + al / 2 + T0 / 2;
      YR = base - BU * 0.62;
      const by = YR - BU * (0.72 + MAXL / 2);
      BH = [0, 1, 2, 3, 4, 5].map((i) => ({ x: cx + (i - 2.5) * BU * 1.24, y: by }));
      const fs = Math.min((by - (BU * MAXL) / 2 - y0) / 2.95, AW / 11, 54 * D);
      LT.fs = fs;
      LT.nf = Math.min(14, Math.floor((AW - fs * 1.3) / fs));
      LT.fx = cx + ((LT.nf - 1) / 2) * fs;
      LT.fy = by - (BU * MAXL) / 2 - fs * 0.86;
      LT.cx = cx;
      for (const v of V) {
        if (v.est === 'lote') {
          v.x = LT.x + v.b.x * u_;
          v.y = LT.y + v.b.y * u_;
          v.u = u_;
          v.a = v.b.a;
        } else if (v.est === 'va' || v.est === 'pk') {
          delete v.sube;
          v.r = null;
          v.est = 'pk';
          v.as = 1;
          v.a = 0;
          v.u = BU;
          v.x = BH[v.h].x;
          v.y = BH[v.h].y;
        } else {
          v.r = null;
          v.est = 'ido';
        }
      }
    }
    const focos = () =>
      V.filter((v) => v.est === 'lote').map((v) => ({
        id: v.i,
        x: v.x,
        y: v.y,
        r: u_ * 0.95,
        en: (x, y) => {
          const dx = (x - v.x) / u_,
            dy = (y - v.y) / u_,
            [a, b] = v.b.e;
          return Math.abs(dx * a + dy * b) < v.b.l + 0.12 && Math.abs(-dx * b + dy * a) < 0.62;
        },
        f: () => tocaB(v),
      }));
    function pintaLote() {
      const k = LT.x + '|' + LT.y + '|' + LT.l + nivel + W;
      if (lote && loteK === k) return lote;
      loteK = k;
      const c = document.createElement('canvas');
      c.width = W;
      c.height = H;
      const x = c.getContext('2d');
      x.drawImage(paisaje(), 0, 0);
      const R = LT.l / 2 + u_ * 0.3,
        f = (r, co, e) => {
          x.fillStyle = co;
          x.beginPath();
          rr(x, LT.x - r, LT.y - r, r * 2, r * 2, e);
          x.fill();
        };
      f(R + BU * 0.55, '#4b566b', BU * 0.5);
      f(LT.l / 2 + u_ * 0.02, '#8a96a8', u_ * 0.3);
      f(LT.l / 2 - u_ * 0.05, '#9aa6b8', u_ * 0.3);
      x.strokeStyle = '#ffffff38';
      x.lineWidth = u_ * 0.07;
      for (let i = -Math.ceil(L.S / 2); i < L.S / 2; i += 1.3) {
        if (i < -L.S / 2 + 0.3) continue;
        for (const s of [-1, 1]) {
          x.beginPath();
          x.moveTo(LT.x + i * u_, LT.y + s * LT.l * 0.47);
          x.lineTo(LT.x + i * u_, LT.y + s * LT.l * 0.3);
          x.stroke();
        }
      }
      return (lote = c);
    }
    function pinta(dt) {
      g.setTransform(1, 0, 0, 1, 0, 0);
      g.drawImage(pintaLote(), 0, 0);
      const sa = calma ? 0 : J.sac * BU * 0.4;
      g.translate((Math.random() - 0.5) * sa, (Math.random() - 0.5) * sa);
      pintaPuestos(J.es, 6, -20, LT.ver ? W + 20 : LT.x - LT.l / 2 - u_ * 0.3);
      /* la gente que espera: se ven las dos vueltas de la fila y cuántos faltan */
      const fs = LT.fs,
        an = LT.nf * fs;
      g.fillStyle = '#ffffff96';
      g.beginPath();
      rr(g, LT.cx - an / 2 - fs * 0.25, LT.fy - fs * 1.75, an + fs * 0.5, fs * 2.45, fs * 0.5);
      g.fill();
      const ve = LT.nf * 2;
      for (let i = Math.min(ve - 1, fila.length - q - 1); i >= 0; i--) {
        const a = posF(i),
          b = posF(i + 1),
          k = i + 1 < ve ? J.cam : 0,
          x = a.x + (b.x - a.x) * k,
          y = a.y + (b.y - a.y) * k,
          e = fs * (i ? 0.9 : 1.08),
          sa =
            J.orden > 0
              ? Math.abs(Math.sin(J.orden * 16 + i)) * fs * 0.3
              : i
                ? 0
                : Math.abs(Math.sin(J.t * 4)) * fs * 0.1;
        if (i === ve - 1 && fila.length - q > ve) {
          g.fillStyle = '#1B3A4B';
          g.beginPath();
          g.arc(a.x, a.y, fs * 0.46, 0, 7);
          g.fill();
          g.fillStyle = '#fff';
          g.font = `700 ${fs * 0.4}px Fredoka`;
          g.textAlign = 'center';
          g.textBaseline = 'middle';
          g.fillText('+' + (fila.length - q - ve + 1), a.x, a.y + fs * 0.03);
          continue;
        }
        g.drawImage(S['g' + fila[q + i]], x - e / 2, y - e * 0.75 - sa, e, e * 1.24);
      }
      for (const v of pk) if (v.est === 'pk') dibBus(v);
      const en = J.entra > 0 ? J.entra / 0.45 : 0;
      for (const v of V)
        if (v.est === 'lote') {
          if (en) {
            g.save();
            g.globalAlpha = 1 - en;
            g.translate(0, -en * en * 60 * D);
            dibBus(v);
            g.restore();
          } else dibBus(v);
          if (J.grua) {
            g.strokeStyle = '#FFD23F';
            g.lineWidth = 3 * D;
            g.globalAlpha = 0.5 + 0.4 * Math.sin(J.t * 8);
            g.save();
            g.translate(v.x, v.y);
            g.rotate(v.a);
            g.beginPath();
            rr(g, -u_ * 0.5, -v.b.l * u_, u_, v.b.l * 2 * u_, u_ * 0.2);
            g.stroke();
            g.restore();
            g.globalAlpha = 1;
          }
        }
      for (const v of V)
        if (v.est === 'va' || v.est === 'se') {
          dibBus(v);
          if (v.sube !== undefined) {
            g.strokeStyle = '#39465e';
            g.lineWidth = 4 * D;
            g.beginPath();
            g.moveTo(v.x, v.y - v.u * 0.3);
            g.lineTo(v.x, -10);
            g.stroke();
          }
        }
      pintaVuelo();
      if (nivel < 3 && J.modo === 'juega' && !J.entra && !pk.length) {
        const v =
          V.find((v) => v.est === 'lote' && v.c === fila[q] && !quedaE(v).length) ||
          V.find((v) => v.est === 'lote' && !quedaE(v).length);
        if (v) dedo(v.x, v.y);
      }
      if (J.llen > 0) {
        g.strokeStyle = '#ef3e42';
        g.lineWidth = 5 * D;
        g.globalAlpha = J.llen * 2.4;
        g.beginPath();
        rr(g, BH[0].x - BU * 0.7, BH[0].y - BU * 1.95, BH[J.es - 1].x - BH[0].x + BU * 1.4, BU * 3.9, BU * 0.3);
        g.stroke();
        g.globalAlpha = 1;
      }
      pintaPar(dt);
      aro();
      pintaLetreros(H * 0.34);
    }
    function pintaHud() {
      if (!L) return;
      hud(J.modo === 'pasa' ? 100 : ((q - vue.length) / fila.length) * 100);
    }
    const PRUEBA = {
      get L() {
        return L;
      },
      get V() {
        return V;
      },
      get pk() {
        return pk;
      },
      get q() {
        return q;
      },
      get fila() {
        return fila;
      },
      tocaB,
      quedaE,
      usa,
      get u() {
        return u_;
      },
    };

    return { empieza, actualiza, pinta, pintaHud, talla, focos, test: PRUEBA };
  }
  function vuelta() {
    /* ============ LA VUELTA: reglas puras ============ */
    function paramC(n) {
      const d = dif(n),
        s = sabor(n);
      return {
        k: Math.min(19, Math.max(4, Math.round((3.6 + d * 0.5) * (s.k || 1)))),
        c: Math.max(2, Math.min(9, Math.round(2.4 + d * 0.48) + (s.mas || 0))),
        co: 3 + (n > 19),
        cin: s.cin || Math.max(11, Math.round(16 - d * 0.35)),
        es: 5,
        w: n < 2 ? 2 : n < 4 ? 3 : n < 8 ? 4 : 5,
        ta: s.ta || (n < 3 ? [4] : n < 6 ? [4, 6] : [6, 8, 8, 10]),
        oc: s.oc || 0,
        mz: n < 4 ? 2 : 3,
      };
    }
    /* la cinta llega a su reposo: suben todos los que pueden y entran todos los que caben */
    function repC(L, st) {
      let ca = true;
      while (ca) {
        ca = false;
        for (let i = 0; i < st.pk.length; i++) {
          const a = st.pk[i],
            t = Math.min(a.f, st.b[a.c]);
          if (t && st.pk.findIndex((q) => q.c === a.c) === i) {
            st.b[a.c] -= t;
            st.nb -= t;
            a.f -= t;
            ca = true;
            if (!a.f) {
              st.pk.splice(i, 1);
              i--;
            }
          }
        }
        while (st.nb < L.cin && st.q < L.Q.length) {
          st.b[L.Q[st.q++]]++;
          st.nb++;
          ca = true;
        }
      }
    }
    const iniC = (L) => {
      const s = { b: Array(12).fill(0), nb: 0, q: 0, pk: [], fr: L.cols.map(() => 0) };
      repC(L, s);
      return s;
    };
    const ganC = (L, s) => s.q >= L.Q.length && !s.nb;
    function creaC(n, sem = 0) {
      const p = paramC(n);
      for (let q = 0; q < 60; q++) {
        const R = azar(n * 6151 + sem * 197 + q * 29 + 7),
          cs = [];
        for (let i = 0; i < p.k; i++) cs.push(i % p.c);
        for (let i = p.k - 1; i > 0; i--) {
          const j = (R() * (i + 1)) | 0;
          [cs[i], cs[j]] = [cs[j], cs[i]];
        }
        const cols = Array.from({ length: p.co }, () => []);
        cs.forEach((c, i) => cols[i % p.co].push({ c, z: p.ta[(R() * p.ta.length) | 0] }));
        const fr = cols.map(() => 0),
          or = [],
          pk = [];
        const sale = () => {
            const li = cols.map((_, i) => i).filter((i) => fr[i] < cols[i].length);
            if (!li.length) return false;
            const i = li[(R() * li.length) | 0],
              b = cols[i][fr[i]++];
            or.push(i);
            pk.push({ c: b.c, f: b.z });
            return true;
          },
          Q = [];
        while (pk.length < p.w && sale());
        while (pk.length) {
          const co = [...new Set(pk.map((a) => a.c))],
            c = co[(R() * co.length) | 0];
          let g = n < 5 ? 2 : 1 + (R() < 0.25 ? 1 : 0);
          while (g--) {
            const a = pk.find((a) => a.c === c);
            if (!a) break;
            Q.push(c);
            if (!--a.f) {
              pk.splice(pk.indexOf(a), 1);
              while (pk.length < p.w && sale());
              break;
            }
          }
        }
        for (let i = 0; i < Q.length; i++) {
          const j = Math.min(Q.length - 1, i + ((R() * p.mz) | 0));
          [Q[i], Q[j]] = [Q[j], Q[i]];
        }
        const L = { ...p, n, cols, Q, or };
        const s = iniC(L);
        let ok = true;
        for (const i of or) {
          if (s.pk.length >= p.es) {
            ok = false;
            break;
          }
          const b = cols[i][s.fr[i]++];
          s.pk.push({ c: b.c, f: b.z });
          repC(L, s);
        }
        if (ok && ganC(L, s)) return L;
      }
      return null;
    }

    /* ============ JUEGO ============ */
    let L = null,
      q = 0,
      fila = [],
      cinta = [],
      col = [],
      O = { x: 0, y: 0, r: 50, a: 100 },
      CX = [],
      fondo = null,
      fondoK = '';
    function empieza() {
      pending = [];
      L = semilla(SEM, nivel, creaC);
      V = [];
      col = L.cols.map((c, i) =>
        c.map((b, j) => {
          const v = { c: b.c, z: b.z, est: 'col', i, j, n: 0, f: b.z, a: 0, oc: L.oc && j ? 1 : 0 };
          V.push(v);
          return v;
        }),
      );
      pk = [];
      vue = [];
      q = 0;
      fila = [...L.Q];
      cinta = Array(L.cin).fill(null);
      Object.assign(J, {
        modo: 'juega',
        usos: 0,
        atasco: 0,
        es: 5,
        fa: 0,
        co: 0,
        ct: -9,
        cola: null,
        qui: 0,
        sale: [],
      });
      talla();
    }

    /* el óvalo: t de 0 a 1, en el sentido del reloj, empezando arriba a la izquierda de la recta */
    function ov(t) {
      const { x, y, r, a } = O,
        p = 2 * a + 2 * Math.PI * r;
      let s = (((t % 1) + 1) % 1) * p;
      if (s < a) return [x - a / 2 + s, y - r];
      s -= a;
      if (s < Math.PI * r) {
        const k = s / r - Math.PI / 2;
        return [x + a / 2 + Math.cos(k) * r, y + Math.sin(k) * r];
      }
      s -= Math.PI * r;
      if (s < a) return [x + a / 2 - s, y + r];
      s -= a;
      const k = s / r + Math.PI / 2;
      return [x - a / 2 + Math.cos(k) * r, y + Math.sin(k) * r];
    }
    /* entran por las dos esquinas de arriba, uno por cada lado */
    const PE = () => {
      const p = 2 * O.a + 2 * Math.PI * O.r;
      return [1 - (Math.PI * O.r * 0.24) / p, (O.a + Math.PI * O.r * 0.24) / p];
    };
    function mandaB(i) {
      if (J.modo !== 'juega') return;
      const v = col[i][0];
      if (!v) return;
      if (pk.length >= J.es) {
        lleno(() => mandaB(i));
        return;
      }
      col[i].shift();
      J.atasco = 0;
      aparca(v, () =>
        LT.ver
          ? [[v.x, YR]]
          : [
              [LT.xr, v.y],
              [LT.xr, YR],
            ],
      );
      if (col[i][0]) {
        if (col[i][0].oc) {
          col[i][0].oc = 0;
          col[i][0].bo = 0.25;
        }
      }
      acomoda();
    }
    const LT = {};
    /* ayudas */
    function mezcla() {
      const t = col.flat();
      if (t.length < 2) return false;
      const h = Array(12).fill(0);
      for (const c of cinta) if (c) h[c.c]++;
      const pn = (v) => Math.min(v.z, h[v.c]) - (pk.some((p) => p.c === v.c) ? 5 : 0) + Math.random();
      t.sort((a, b) => pn(b) - pn(a));
      const n = col.length;
      col = col.map(() => []);
      t.slice(0, n).forEach((v, i) => col[i].push(v));
      const r = t.slice(n).sort(() => Math.random() - 0.5);
      r.forEach((v, i) => col[i % n].push(v));
      col.forEach((c, i) =>
        c.forEach((v, j) => {
          v.i = i;
          v.oc = L.oc && j ? 1 : 0;
        }),
      );
      acomoda();
    }
    function saca() {
      const pc = (c) => pk.some((v) => v.c === c),
        fu = [];
      for (let i = 0; i < cinta.length && fu.length < 6; i++)
        if (cinta[i] && !pc(cinta[i].c)) {
          const [x, y] = ov(J.fa + i / L.cin);
          chispa(x, y, CO[cinta[i].c][1], 6, 150);
          fu.push(cinta[i].c);
          cinta[i] = null;
        }
      if (!fu.length) return false;
      const r = fila.slice(q),
        ad = [];
      for (const v of pk)
        for (let k = 0; k < v.f && ad.length < fu.length; k++) {
          const i = r.indexOf(v.c);
          if (i < 0) break;
          ad.push(...r.splice(i, 1));
        }
      fila = [...fila.slice(0, q), ...ad, ...r, ...fu];
    }
    ayudas([
      {
        k: 'a',
        n: T.puesto,
        s: SV('<rect x="10" y="8" width="28" height="32" rx="6"/><path d="M24 17v14M17 24h14" stroke="#33ad4b"/>'),
        si: () => J.es < 7,
        f: () => {
          J.es++;
        },
      },
      {
        k: 'b',
        n: T.mezcla,
        s: SV('<path d="M6 14h8c10 0 10 20 20 20h7M6 34h8c10 0 10-20 20-20h7M36 8l6 6-6 6M36 28l6 6-6 6"/>'),
        si: () => col.flat().length > 1,
        f: mezcla,
      },
      {
        k: 'c',
        n: T.saca,
        s: SV(
          '<circle cx="17" cy="16" r="8" fill="#8c4be0" stroke="none"/><path d="M6 40c0-18 22-18 22 0z" fill="#8c4be0" stroke="none"/><path d="M28 24h14M36 17l7 7-7 7"/>',
        ),
        si: () => q < fila.length && cinta.some((c) => c && !pk.some((v) => v.c === c.c)),
        f: saca,
      },
    ]);
    function actualiza(dt) {
      J.t += dt;
      musica();
      letreros(dt);
      J.sac = Math.max(0, J.sac - dt);
      J.llen = Math.max(0, (J.llen || 0) - dt);
      pideAyu(dt);
      gente(dt);
      for (const v of V)
        if (v.est === 'col') {
          const k = Math.min(1, dt * 9);
          v.x += (v.tx - v.x) * k;
          v.y += (v.ty - v.y) * k;
        }
      if (J.modo === 'juega') {
        const an = J.fa;
        J.ri =
          pk.some((v) => v.est === 'pk' && v.f > 0 && cinta.some((c) => c && c.c === v.c)) ||
          (cinta.filter(Boolean).length < L.cin && q < fila.length)
            ? 1
            : 0;
        J.vc = (J.vc || 0.3) + ((J.ri ? 0.46 : 0.27) - (J.vc || 0.3)) * Math.min(1, dt * 4);
        const av = dt * J.vc;
        J.fa += av;
        const pe = PE();
        let pas = false;
        for (let i = 0; i < L.cin; i++) {
          const t0 = (((an + i / L.cin) % 1) + 1) % 1,
            t1 = t0 + av,
            c = cinta[i];
          if (!c) {
            if (q < fila.length) {
              const e = pe[q % 2];
              if ((t0 <= e && t1 > e) || (t0 <= e + 1 && t1 > e + 1)) {
                cinta[i] = { c: fila[q], e: 0.3, l: q % 2 };
                q++;
                J['l' + ((q - 1) % 2)] = 1;
                nota(440 + (q % 5) * 40, 0.05, 0.05);
              }
            }
            continue;
          }
          if (c.e > 0) c.e -= dt;
          const v = pk.find((v) => v.c === c.c && v.f > 0);
          if (!v) continue;
          pas = true;
          if (v.est !== 'pk') continue;
          const [x, y] = ov(t1);
          const lx = O.a / 2 + O.r * 0.55,
            bx = Math.max(O.x - lx, Math.min(O.x + lx, BH[v.h].x));
          if (y > O.y && Math.abs(x - bx) < Math.max((2 * O.a + 6.3 * O.r) * av, BU * 0.3)) {
            cinta[i] = null;
            sube(c.c, x, y, v);
          }
        }
        for (const k of ['l0', 'l1']) J[k] = Math.max(0, (J[k] || 0) - dt * 5);
        const n = cinta.filter(Boolean).length;
        const mal =
          pk.length >= J.es &&
          !pas &&
          !vue.length &&
          pk.every((v) => v.est === 'pk' && v.f > 0) &&
          (n >= L.cin || q >= fila.length);
        J.qui = mal ? J.qui + dt : 0;
        if (J.qui > 0.5) atasca(T.lleno);
        else if (!mal && J.atasco) J.atasco = 0;
        if (q >= fila.length && !n && !vue.length && !pk.length) ganaP();
      }
      esperaP();
      if (J.modo === 'pasa') sigueP(dt);
      pintaHud();
    }
    /* ============ PINTAR ============ */
    function acomoda(ya) {
      col.forEach((c, i) => {
        let s = 0;
        for (const v of c) {
          const l = medida(v) * CU;
          if (LT.ver) {
            v.tx = CX[i];
            v.ty = LT.cy + s + l / 2;
            v.a = 0;
          } else {
            v.tx = LT.cx0 + s + l / 2;
            v.ty = CX[i];
            v.a = -Math.PI / 2;
          }
          s += l + CU * 0.14;
          v.u = CU;
          if (ya) {
            v.x = v.tx;
            v.y = v.ty;
          }
        }
      });
    }
    let CU = 40;
    function talla() {
      D = Math.min(devicePixelRatio || 1, 2);
      W = cv.width = (innerWidth * D) | 0;
      H = cv.height = (innerHeight * D) | 0;
      if (!L) return;
      const pe = innerWidth < 700,
        y0 = (pe ? 122 : 82) * D,
        y1 = H - (pe ? 106 : 114) * D,
        al = y1 - y0,
        ver = W < H * 1.05,
        nc = col.length;
      LT.ver = ver;
      const AW = ver ? W : W * 0.56,
        ho = al * (ver ? 0.33 : 0.42);
      LT.aw = AW;
      const e = Math.min(ho * 0.27, AW / 11);
      LT.e = e;
      const r = (ho - e * 1.7) / 2,
        an = Math.min(AW - e * 3.4, r * (ver ? 5.2 : 6.4)),
        x = AW / 2;
      O = { x, y: y0 + e * 0.95 + r, r, a: Math.max(r * 0.6, an - 2 * r) };
      const yb = y0 + ho + e * 0.15;
      BU = Math.min((AW - 10 * D) / (7 * 1.2), (ver ? al * 0.245 : y1 - yb - 10 * D) / (MAXL + 1.4));
      BH = [0, 1, 2, 3, 4, 5, 6].map((i) => ({ x: x + (i - 3) * BU * 1.2, y: yb + (BU * MAXL) / 2 }));
      YR = yb + BU * (MAXL + 0.75);
      if (ver) {
        LT.cy = YR + BU * 0.85;
        CU = Math.min(BU * 1.3, (W - 20 * D) / (nc * 1.35));
        CX = col.map((_, i) => W / 2 + (i - (nc - 1) / 2) * CU * (nc > 3 ? 1.33 : 1.55));
      } else {
        LT.xr = AW + BU * 0.5;
        LT.cx0 = AW + BU * 1.3;
        CU = Math.min(al / (nc * 1.33), (W - LT.cx0) / 4.9);
        CX = col.map((_, i) => y0 + al / 2 + (i - (nc - 1) / 2) * CU * 1.3);
      }
      LT.y0 = y0;
      LT.y1 = y1;
      for (const v of V) {
        if (v.est === 'va' || v.est === 'pk') {
          v.r = null;
          v.est = 'pk';
          v.as = 1;
          v.a = 0;
          v.u = BU;
          v.x = BH[v.h].x;
          v.y = BH[v.h].y;
        } else if (v.est === 'se') {
          v.r = null;
          v.est = 'ido';
        }
      }
      acomoda(1);
    }
    const focos = () =>
      col
        .map(
          (c, i) =>
            c[0] && {
              id: i,
              x: c[0].tx,
              y: c[0].ty,
              r: CU * 0.95,
              en: (x, y) =>
                LT.ver
                  ? Math.abs(x - CX[i]) < CU * 0.68 && y > LT.cy - CU * 0.3
                  : Math.abs(y - CX[i]) < CU * 0.65 && x > LT.cx0 - CU * 0.5,
              f: () => mandaB(i),
            },
        )
        .filter(Boolean);
    function traza(x, r) {
      x.beginPath();
      x.moveTo(O.x - O.a / 2, O.y - r);
      x.lineTo(O.x + O.a / 2, O.y - r);
      x.arc(O.x + O.a / 2, O.y, r, -Math.PI / 2, Math.PI / 2);
      x.lineTo(O.x - O.a / 2, O.y + r);
      x.arc(O.x - O.a / 2, O.y, r, Math.PI / 2, Math.PI * 1.5);
      x.closePath();
    }
    const puerta = (l) => {
        const [x, y] = ov(PE()[l]),
          s = l ? 1 : -1;
        return (i) => [
          x + s * (LT.e * 0.75 + i * LT.e * 0.62),
          y - LT.e * 0.3 - (ver_() ? 0 : 0) - Math.min(i, 1) * LT.e * 0.15,
        ];
      },
      ver_ = () => LT.ver;
    function pintaFondo() {
      const k = [W, H, nivel, col.length].join();
      if (fondo && fondoK === k) return fondo;
      fondoK = k;
      const c = document.createElement('canvas');
      c.width = W;
      c.height = H;
      const x = c.getContext('2d'),
        e = LT.e;
      x.drawImage(paisaje(), 0, 0);
      for (const l of [0, 1]) {
        const p = puerta(l),
          [a, b] = p(0);
        x.strokeStyle = '#f4ead2';
        x.lineWidth = e * 0.95;
        x.lineCap = 'round';
        x.beginPath();
        x.moveTo(a - (l ? 1 : -1) * e * 0.4, b + e * 0.3);
        x.lineTo(l ? LT.aw + (LT.ver ? e : 0) - e * 0.3 : -e, b + e * 0.3);
        x.stroke();
      }
      x.lineJoin = 'round';
      x.fillStyle = '#ffffffb8';
      traza(x, O.r);
      x.fill();
      x.strokeStyle = '#2c3852';
      x.lineWidth = e * 1.32;
      traza(x, O.r);
      x.stroke();
      x.strokeStyle = '#56658a';
      x.lineWidth = e * 1.16;
      traza(x, O.r);
      x.stroke();
      if (!LT.ver) {
        x.fillStyle = '#4b566b';
        x.fillRect(LT.xr - BU * 0.62, LT.y0 - 4 * D, BU * 1.24, YR - LT.y0 + BU * 0.62);
        x.fillStyle = '#9aa6b8';
        x.beginPath();
        rr(x, LT.cx0 - CU * 0.3, LT.y0 - 4 * D, W, LT.y1 - LT.y0 + 8 * D, CU * 0.3);
        x.fill();
      } else {
        x.fillStyle = '#9aa6b8';
        x.beginPath();
        rr(x, 6 * D, LT.cy - CU * 0.14, W - 12 * D, H, CU * 0.3);
        x.fill();
      }
      x.strokeStyle = '#ffffff60';
      x.lineWidth = CU * 0.05;
      for (let i = 1; i < CX.length; i++) {
        const m = (CX[i] + CX[i - 1]) / 2;
        x.beginPath();
        if (LT.ver) {
          x.moveTo(m, LT.cy);
          x.lineTo(m, H);
        } else {
          x.moveTo(LT.cx0, m);
          x.lineTo(W, m);
        }
        x.stroke();
      }
      return (fondo = c);
    }
    function pinta(dt) {
      g.setTransform(1, 0, 0, 1, 0, 0);
      g.drawImage(pintaFondo(), 0, 0);
      const sa = calma ? 0 : J.sac * BU * 0.4,
        e = LT.e;
      g.translate((Math.random() - 0.5) * sa, (Math.random() - 0.5) * sa);
      pintaPuestos(J.es, 7, -20, LT.ver ? W + 20 : LT.xr + BU * 0.62);
      const n = cinta.filter(Boolean).length,
        lle = n / L.cin;
      /* la cinta gira: huecos claros donde cabe alguien */
      for (let i = 0; i < L.cin; i++) {
        const [x, y] = ov(J.fa + i / L.cin);
        g.fillStyle = cinta[i] ? '#00000030' : '#ffffff4a';
        g.beginPath();
        g.ellipse(x, y + e * 0.25, e * 0.4, e * 0.24, 0, 0, 7);
        g.fill();
      }
      for (const l of [0, 1]) {
        const p = puerta(l),
          z = [];
        for (let i = 0; i < 9; i++) {
          const k = q + i;
          if (k < fila.length && k % 2 === l) z.push(fila[k]);
        }
        for (let i = z.length - 1; i >= 0; i--) {
          const a = p(i + (J['l' + l] || 0));
          g.drawImage(S['g' + z[i]], a[0] - e * 0.42, a[1] - e * 0.5, e * 0.84, e * 1.04);
        }
      }
      const or = [];
      for (let i = 0; i < L.cin; i++)
        if (cinta[i]) {
          const [x, y] = ov(J.fa + i / L.cin);
          or.push([x, y, cinta[i], i]);
        }
      or.sort((a, b) => a[1] - b[1]);
      for (const [x, y, c] of or) {
        const k = c.e > 0 ? c.e / 0.3 : 0,
          s = e * (1 + (pk.some((v) => v.c === c.c) ? Math.abs(Math.sin(J.t * 9)) * 0.1 : 0)),
          yy = y - Math.sin(k * Math.PI) * e * 0.5;
        g.drawImage(S['g' + c.c], x - s / 2, yy - s * 0.82, s, s * 1.24);
      }
      /* en el centro: cuántos faltan por subir, y se pone rojo si la cinta está llena */
      const fa = fila.length - q + n,
        cs = Math.min(O.r * 0.75, e * 1.05);
      g.fillStyle = lle >= 1 && pk.length >= J.es - 1 ? '#ef3e42' : '#1B3A4B';
      g.font = `700 ${cs}px Fredoka`;
      g.textAlign = 'left';
      g.textBaseline = 'middle';
      const tw = g.measureText(fa).width;
      if (fa) g.drawImage(S.g1, O.x - (tw + cs) / 2 - cs * 0.1, O.y - cs * 0.62, cs, cs * 1.24);
      if (fa) g.fillText(fa, O.x - (tw + cs) / 2 + cs, O.y + cs * 0.06);
      for (const v of pk) if (v.est === 'pk') dibBus(v);
      for (const c of col)
        for (let j = c.length - 1; j >= 0; j--) {
          const v = c[j];
          if (v.x > W + CU * 3 || v.y > H + CU * 3) continue;
          g.globalAlpha = j ? 0.78 : 1;
          if (j) {
            dibBus(v);
          } else dibBus(v);
          g.globalAlpha = 1;
        }
      for (const v of V) if (v.est === 'va' || v.est === 'se') dibBus(v);
      pintaVuelo();
      if (nivel < 3 && J.modo === 'juega' && !pk.length && n > L.cin * 0.5) {
        let m = -1,
          b = -1;
        col.forEach((c, i) => {
          if (!c[0]) return;
          const k = cinta.filter((x) => x && x.c === c[0].c).length;
          if (k > m) {
            m = k;
            b = i;
          }
        });
        if (b >= 0) dedo(col[b][0].x, col[b][0].y);
      }
      if (J.llen > 0) {
        g.strokeStyle = '#ef3e42';
        g.lineWidth = 5 * D;
        g.globalAlpha = J.llen * 2.4;
        g.beginPath();
        rr(g, BH[0].x - BU * 0.7, BH[0].y - BU * 1.95, BH[J.es - 1].x - BH[0].x + BU * 1.4, BU * 3.9, BU * 0.3);
        g.stroke();
        g.globalAlpha = 1;
      }
      pintaPar(dt);
      aro();
      pintaLetreros(H * 0.34);
    }
    function pintaHud() {
      if (!L) return;
      hud(J.modo === 'pasa' ? 100 : (1 - (fila.length - q + cinta.filter(Boolean).length) / fila.length) * 100);
    }
    const PRUEBA = {
      get L() {
        return L;
      },
      get V() {
        return V;
      },
      get pk() {
        return pk;
      },
      get q() {
        return q;
      },
      get fila() {
        return fila;
      },
      get col() {
        return col;
      },
      get cinta() {
        return cinta;
      },
      mandaB,
      usa,
    };

    return { empieza, actualiza, pinta, pintaHud, talla, focos, test: PRUEBA };
  }
  const scene = { tubos, autobuses, vuelta, 'color-balloons': globos }[key]();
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
      if (!e.repeat && J.modo === 'juega' && (scene.tecla || tecla)(k)) {
        e.preventDefault();
        audio();
      }
    },
    suspend(on) {
      if (on && scene.tecla) J.dir = J.ap = 0;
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
