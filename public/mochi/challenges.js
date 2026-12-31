'use strict';
// The games share the five-level difficulty curve and deterministic challenge rotation.
const mochiChallenges = {
  'leap': [
    [3, '¡Hojas que se mueven!', 'Moving leaves!', { moving: true }],
    [4, '¡Hojas chiquitas!', 'Tiny leaves!', { tiny: true }],
    [6, '¡Salto largo!', 'Long jumps!', { long: true }],
    [8, '¡Rapidito!', 'Quick, quick!', { quick: true }],
  ],
  'cars': [
    [3, '¡Pura curva!', 'All curves!', { curves: true }],
    [4, '¡Lluvia de estrellas!', 'Star rain!', { rain: true }],
    [6, '¡Mucho tráfico!', 'Lots of traffic!', { traffic: true }],
    [8, '¡A toda velocidad!', 'Full speed!', { fast: true }],
  ],
  'blocks': [
    [3, '¡Bloques duros!', 'Tough blocks!', { hard: true }],
    [4, '¡Dos pelotas!', 'Two balls!', { double: true }],
    [6, '¡Bloques que se mueven!', 'Moving blocks!', { moving: true }],
    [8, '¡Barrita corta!', 'Short paddle!', { short: true }],
  ],
  'bouncing-ball': [
    [3, '¡Nubes que se mueven!', 'Moving clouds!', { moving: true }],
    [4, '¡Resortes!', 'Springs!', { springs: true }],
    [6, '¡Pisos que se rompen!', 'Crumbling floors!', { crumbles: true }],
    [8, '¡Bien alto!', 'Way up high!', { high: true }],
  ],
  'color-balloons': [
    [3, '¡Solo los rojos!', 'Red ones only!', { red: true }],
    [4, '¡Globos chiquitos!', 'Tiny balloons!', { tiny: true }],
    [6, '¡Con viento!', 'Windy!', { wind: true }],
    [8, '¡Globos traviesos!', 'Cheeky balloons!', { cheeky: true }],
  ],
  'stars': [
    [3, '¡Lluvia de meteoros!', 'Meteor rain!', { rain: true }],
    [4, '¡Naves en fila!', 'Ships in line!', { line: true }],
    [6, '¡Escudo espacial!', 'Space shield!', { shield: true }],
    [8, '¡Ataque en abanico!', 'Spread attack!', { fan: true }],
  ],
};

window.MochiDifficulty = (LANG, game) => {
  const dif = (n) => 1 + (((n - 1) / 5) | 0) * 6 + [0, 1.5, 2.7, 4, 7][(n - 1) % 5];
  const SM = [];
  function sabor(n) {
    if (SM[n]) return SM[n];
    // Fill the cache iteratively even when an existing profile opens a distant level.
    for (let j = SM.length; j < n; j++) sabor(j);
    let r = { i: -1 };
    if (n > 2) {
      if (n % 5 === 0) r = { i: -2, g: 1, es: '¡Gran reto!', en: 'Big challenge!', ...GRAN };
      else {
        const ab = SAB.filter((s) => s[0] <= n),
          a = n > 3 ? sabor(n - 1).i : -1,
          b = n > 4 ? sabor(n - 2).i : -1,
          p = ab.map((_, i) => i).filter((i) => i !== a && (i !== b || ab.length < 3)),
          nu = ab.findIndex((s) => s[0] === n),
          i = nu >= 0 ? nu : p.length ? p[(n * 7 + ((n / 5) | 0) * 3) % p.length] : 0;
        if (ab[i]) r = { i, es: ab[i][1], en: ab[i][2], ...ab[i][3] };
      }
    }
    return (SM[n] = r);
  }
  const nomS = (n) => {
    if (game === 'stars' && n <= 2) return LANG === 'es' ? '¡Mueve la nave!' : 'Move your ship!';
    return sabor(n)[LANG] || '';
  };
  let SAB = mochiChallenges[game];
  let GRAN = {};
  return {
    dif,
    sabor,
    nomS,
    configure(challenges, challenge) {
      SAB = challenges;
      GRAN = challenge;
    },
  };
};
