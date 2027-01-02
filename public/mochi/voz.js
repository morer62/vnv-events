(() => {
  'use strict';
  const script = new URL(document.currentScript.src || 'mochi/voz.js', location.href);
  const base = new URL('.', script);
  const voice = script.searchParams.get('voice') || 'marin';
  const suffix = voice === 'marin' ? '' : '-' + voice;
  const clave = (text, lang) => (lang === 'en' ? 'en' : 'es') + '|' + text.normalize('NFC').toLowerCase()
    .replace(/[¡!¿?.,;:«»"“”()…]/g, '').replace(/\s+/g, ' ').trim();
  let index, player, bell, timer;
  const load = () => {
    if (!index) index = fetch(new URL('voces' + suffix + '.json?v=marin-1', base))
      .then(r => r.ok ? r.json() : {}).catch(() => ({}));
    return index;
  };
  function calla() {
    clearTimeout(timer);
    player?.stop();
    if (bell) {
      bell.close().catch(() => {});
      bell = null;
    }
  }
  function missing(text, lang, done) {
    // A missing family name or custom notice stays on the device.
    window.MochiFalta?.(text, lang);
    try {
      bell = new (window.AudioContext || window.webkitAudioContext)();
      const gain = bell.createGain();
      gain.connect(bell.destination);
      for (const [i, hz] of [784, 1047].entries()) {
        const tone = bell.createOscillator();
        const at = bell.currentTime + i * .13;
        tone.frequency.value = hz;
        gain.gain.setValueAtTime(.001, at);
        gain.gain.linearRampToValueAtTime(.06, at + .02);
        gain.gain.exponentialRampToValueAtTime(.001, at + .29);
        tone.connect(gain);
        tone.start(at);
        tone.stop(at + .3);
      }
    } catch {}
    timer = setTimeout(() => { calla(); done?.(false); }, 480);
  }
  function play(text, lang, {volume = .8, rate = 1, done} = {}) {
    calla();
    if (!text) return;
    player ??= window.MochiGuide.create(new URL('..', base).href);
    const finish = ok => ok ? done?.(true) : missing(text, lang, done);
    if (!player.play(lang, text, volume, rate, finish)) finish(false);
  }
  function di(text, lang, options = {}) {
    return new Promise(done => play(text, lang, {...options, rate: options.lento ? .85 : 1, done}));
  }
  window.MochiVoz = {clave, calla, play, di, carga: load, missing, voice, suffix};
  if (script.searchParams.has('voice')) load();
})();