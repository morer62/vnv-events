(() => {
  'use strict';

  // Only the two public recordings are fetched. Profile names and family text
  // never enter a request, including when there is no matching recording.
  const key = text => {
    const clean = text.normalize('NFC').replaceAll('’', "'").replace(/^[ .!¡?¿,:;]+|[ .!¡?¿,:;]+$/g, '');
    return /^[A-ZÑ]$/.test(clean) ? clean : clean.toLowerCase();
  };

  function segments(lang, text) {
    const index = window.MochiNarration?.[lang];
    if (!index || typeof text !== 'string') return [];
    const line = key(text);
    const exact = Object.hasOwn(index, line) && index[line];
    if (exact) return [exact];

    // Only compose known game, counting and practice prompts. Leave free-form
    // family messages intact, even when they contain a familiar word.
    const prompt = /^(?:vamos a escribir|let's write|busca |find |vamos a fabricar|let's make|pesca la palabra|catch the word|quiero |i want |dame |give me |feed me )/;
    if (!/\d/.test(line) && !prompt.test(line)) return [];
    const parts = line.split(/[ ,.!?¡¿:]+/).filter(Boolean);
    const result = [];
    for (let i = 0; i < parts.length;) {
      let end = Math.min(parts.length, i + 6);
      while (end > i && !Object.hasOwn(index, parts.slice(i, end).join(' '))) end--;
      if (end > i) {
        result.push(index[parts.slice(i, end).join(' ')]);
        i = end;
        continue;
      }
      if (!/^\d{2,3}$/.test(parts[i])) return [];
      const value = Number(parts[i++]);
      const hundreds = Math.floor(value / 100) * 100;
      const tens = Math.floor(value % 100 / 10) * 10;
      const units = value % 10;
      if (hundreds) result.push(index[hundreds]);
      if (tens + units && index[tens + units]) {
        result.push(index[tens + units]);
      } else if (tens && units) {
        result.push(index[tens]);
        if (lang === 'es') result.push(index.y);
        result.push(index[units]);
      }
    }
    return result;
  }

  // Some WebViews expose only HTML audio. Keep a single player and seek
  // within the same track on each prompt, including after a language change.
  function mediaPlayer(base) {
    let audio, lang, timeout, turn = 0, ready;
    function stop() {
      turn++;
      clearTimeout(timeout);
      if (audio) {
        audio.onplaying = audio.onended = audio.onerror = null;
        audio.pause();
      }
    }
    function prepare(language) {
      if (language === lang) return ready;
      stop();
      if (audio?.src) URL.revokeObjectURL(audio.src);
      lang = language;
      const player = audio = new Audio();
      player.preload = 'auto';
      // Fetch the whole recording once so the offline worker can serve it
      // even when the media engine would normally request byte ranges.
      ready = fetch(base + 'mochi/audio/guide-' + lang + '.mp3?v=guide-1').then(response => {
        if (!response.ok) throw new Error('Guide audio unavailable');
        return response.blob();
      }).then(blob => {
        if (player === audio) player.src = URL.createObjectURL(blob);
      }).catch(() => {
        if (player === audio) lang = null;
      });
      return ready;
    }
    function play(language, text, volume, rate, done) {
      stop();
      const clips = segments(language, text);
      if (!clips.length) return false;
      const loaded = prepare(language);
      const current = turn;
      audio.volume = volume;
      audio.playbackRate = rate;
      const finish = spoken => {
        if (turn !== current) return;
        stop();
        done?.(spoken);
      };
      const next = () => {
        if (turn !== current) return;
        clearTimeout(timeout);
        audio.pause();
        if (!clips.length) return finish(true);
        const [start, duration] = clips.shift();
        audio.currentTime = start;
        audio.onplaying = () => {
          clearTimeout(timeout);
          timeout = setTimeout(next, duration * 1000 / rate);
        };
        audio.onended = next;
        audio.onerror = () => finish(false);
        audio.play().catch(() => finish(false));
      };
      loaded.then(() => {
        if (turn !== current) return;
        if (audio.src) next();
        else finish(false);
      });
      return true;
    }
    return {prepare, play, stop};
  }

  function create(base) {
    const Context = window.AudioContext || window.webkitAudioContext;
    if (!Context) return mediaPlayer(base);
    let context, track, source, gain, turn = 0;
    function unlock() {
      if (context && context.state !== 'running') context.resume().catch(() => {});
    }
    document.addEventListener('pointerdown', unlock, true);
    document.addEventListener('keydown', unlock, true);

    function prepare(lang) {
      if (!window.MochiNarration?.[lang]) return;
      if (track?.lang === lang) return track.ready;
      if (!context) {
        try { context = new Context({sampleRate: 24000}); }
        catch {
          try { context = new Context(); }
          catch { return; }
        }
      }
      const path = base + 'mochi/audio/guide-' + lang + '.mp3?v=guide-1';
      const ready = fetch(path).then(response => {
        if (!response.ok) throw new Error('Guide audio unavailable');
        return response.arrayBuffer();
      }).then(bytes => context.decodeAudioData(bytes)).catch(() => {
        if (track?.ready === ready) track = null;
        return null;
      });
      track = {lang, ready};
      return ready;
    }

    function stop() {
      turn++;
      if (source) {
        source.onended = null;
        source.stop();
        source.disconnect();
        source = null;
        gain.disconnect();
        gain = null;
      }
    }

    function play(lang, text, volume, rate, done) {
      stop();
      const clips = segments(lang, text);
      if (!clips.length) return false;
      const current = turn;
      const ready = prepare(lang);
      if (!ready) return false;
      unlock();
      ready.then(buffer => {
        if (turn !== current) return;
        if (!buffer || context.state !== 'running') {
          done?.(false);
          return;
        }
        gain = context.createGain();
        gain.gain.value = volume;
        gain.connect(context.destination);
        let i = 0;
        const next = () => {
          if (turn !== current) return;
          source?.disconnect();
          source = null;
          if (i === clips.length) {
            gain.disconnect();
            gain = null;
            done?.(true);
            return;
          }
          const [start, length] = clips[i++];
          source = context.createBufferSource();
          source.buffer = buffer;
          source.playbackRate.value = rate;
          source.connect(gain);
          source.onended = next;
          source.start(0, start, length);
        };
        next();
      });
      return true;
    }
    return {prepare, play, stop};
  }
  window.MochiGuide = {create, has: (lang, text) => segments(lang, text).length > 0};
})();
