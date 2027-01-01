(() => {
  'use strict';

  const instruments = [
    { name: ['Piano', 'Piano'], harmonics: [1, 0.48, 0.28, 0.14, 0.07], decay: 0.76 },
    { name: ['Marimba', 'Marimba'], harmonics: [1, 0, 0, 0.42], decay: 0.26 },
    { name: ['Campanas', 'Bells'], harmonics: [1, 0.24, 0.6, 0.12, 0.25], decay: 1.1 },
  ];
  const white = [0, 2, 4, 5, 7, 9, 11, 12];
  const shortcuts = 'awsedftgyhujk';
  // A short original tune in four phrases of three notes, in piano key offsets.
  const melody = [0, 4, 7, 5, 2, 4, 7, 9, 5, 4, 2, 0];
  const phraseSize = 3;
  const maxDuration = 180000;

  // The first DJ stored pad toggles on a 16-step loop. Keep those songs playable.
  function legacyPlayer(ui, context, output, toggles) {
    const pads = ['kick', 'hat', 'bass', 'melody', 'clap', 'bubble', 'shake', 'horn'];
    const pattern = ui.settings.calm
      ? [[0, 8], [4, 12], [0, 8], [0, 4, 8, 12], [8], [6, 14], [2, 10], [4, 12]]
      : [
          [0, 4, 8, 12],
          [2, 6, 10, 14],
          [0, 3, 6, 8, 11, 14],
          [0, 2, 5, 8, 10, 14],
          [4, 12],
          [3, 7, 11, 15],
          [1, 5, 9, 13],
          [6, 14],
        ];
    const notes = [[0], [0], [0, 7, 0, 12], [0, 4, 7, 9, 7, 4], [0], [0, 7, 12], [0], [0, 7, 4]];
    const stepSeconds = 0.15;
    const gains = [0.42, 0.13, 0.26, 0.22, 0.15, 0.12, 0.1, 0.16];
    const samples = {};
    const active = new Set();
    let cursor = 0;
    const playing = new Set();
    let step = 0;
    const ready = Promise.all(
      pads
        .filter((key) => key !== 'bass')
        .map(async (key) => {
          const response = await fetch(ui.base + 'mochi/audio/dj-' + key + '.mp3');
          if (!response.ok) throw Error('Audio');
          samples[key] = await context.decodeAudioData(await response.arrayBuffer());
        }),
    );
    function start() {
      cursor = step = 0;
      active.clear();
    }
    function stop() {
      for (const source of playing) source.stop();
    }
    function update(elapsed) {
      while (step * stepSeconds <= elapsed) {
        while (cursor < toggles.length && toggles[cursor][0] <= Math.round(step * stepSeconds * 1000)) {
          const pad = toggles[cursor++][1];
          if (active.has(pad)) active.delete(pad);
          else active.add(pad);
        }
        if (cursor === toggles.length && !active.size) return true;
        for (const i of active) {
          const index = pattern[i].indexOf(step % 16);
          if (index < 0) continue;
          const source = context.createBufferSource();
          const gain = context.createGain();
          source.buffer = samples[i === 2 ? 'melody' : pads[i]];
          const octave = i === 2 ? 0.25 : i === 7 ? 0.5 : 1;
          source.playbackRate.value = octave * 2 ** (notes[i][index % notes[i].length] / 12);
          gain.gain.value = gains[i];
          source.connect(gain).connect(output);
          playing.add(source);
          source.onended = () => playing.delete(source);
          source.start();
          source.stop(context.currentTime + (i === 2 ? 0.54 : 0.46));
        }
        step++;
      }
      return false;
    }
    return { ready, start, update, stop };
  }

  function play(ui, recording = null) {
    const { node, button, t, settings, stop, speak, report } = ui;
    const panel = node('section', 'dj-booth');
    const heading = node('h1', '', 'Mochi DJ');
    heading.id = 'title';
    const status = node('p', 'dj-status');
    status.setAttribute('role', 'status');
    const keyboard = node('div', 'dj-keyboard');
    const tools = node('div', 'dj-tools');
    const choices = node('div', 'dj-instruments');
    const context = new AudioContext();
    const output = context.createGain();
    output.gain.value = settings.volume / 100;
    output.connect(context.createDynamicsCompressor()).connect(context.destination);
    const waves = instruments.map(({ harmonics }) =>
      context.createPeriodicWave(new Float32Array(harmonics.length + 1), new Float32Array([0, ...harmonics])),
    );
    const saved = recording && JSON.parse(recording);
    const legacy = Array.isArray(saved) ? legacyPlayer(ui, context, output, saved) : null;
    const notes = saved?.notes ?? [];
    const held = new Map();
    const sounds = new Set();
    const keys = [];
    let playbackCount = 0;
    let instrument = 0,
      mode = 'idle',
      cursor = 0,
      started = 0,
      duration = saved?.duration ?? 0;
    let dirty = false,
      saving = false,
      disposed = false,
      loaded = !legacy;
    let metronome = false,
      nextBeat = 0,
      beat = 0,
      frame = 0;
    const clock = () => context.currentTime;
    const elapsed = () => Math.min(maxDuration, Math.round((clock() - started) * 1000));
    const timer = node('span', 'dj-clock', '0:00');
    const hint = ['Toca una tecla.', 'Play a key.'];
    let currentMessage = hint;
    let lesson = null, suspended = false;
    const practiceBar = node('div', 'dj-practice');
    const pattern = node('div', 'dj-pattern');
    const steps = Array.from({length: phraseSize}, () => node('span', 'dj-step'));
    pattern.append(...steps);

    function wake() {
      speak();
      if (context.state === 'suspended') context.resume().catch(() => {});
    }

    function tone(key, voice, length = 0) {
      const oscillator = context.createOscillator();
      const envelope = context.createGain();
      const at = clock();
      const decay = instruments[voice].decay;
      oscillator.setPeriodicWave(waves[voice]);
      oscillator.frequency.value = 261.626 * 2 ** (key / 12);
      envelope.gain.setValueAtTime(0, at);
      envelope.gain.linearRampToValueAtTime(0.32, at + 0.008);
      envelope.gain.setTargetAtTime(0, at + 0.008, decay);
      oscillator.connect(envelope).connect(output);
      const sound = { key, start: at, end: at + (length || 3000) / 1000, oscillator, envelope };
      sounds.add(sound);
      oscillator.onended = () => sounds.delete(sound);
      oscillator.start(at);
      oscillator.stop(at + 4);
      return sound;
    }

    function release(sound) {
      if (sound.released) return;
      sound.released = true;
      const at = Math.max(clock(), sound.start + 0.095);
      sound.envelope.gain.cancelScheduledValues(at);
      sound.envelope.gain.setTargetAtTime(0, at, 0.055);
      sound.oscillator.stop(at + 0.25);
    }

    function down(id, key) {
      if (saved || saving || suspended || mode === 'play' || held.has(id)) return;
      if (lesson) return answerNote(key);
      wake();
      const sound = tone(key, instrument);
      held.set(id, sound);
      keys[key].classList.add('lit');
      if (mode === 'record' && notes.length < 2048 && elapsed() < maxDuration) {
        sound.note = [elapsed(), key, 1, instrument];
        notes.push(sound.note);
        dirty = true;
      }
    }

    function up(id) {
      const sound = held.get(id);
      if (!sound) return;
      held.delete(id);
      if (sound.note) {
        const start = sound.note[0];
        sound.note[2] = Math.max(1, Math.min(3000, elapsed() - start));
        duration = Math.max(duration, start + sound.note[2]);
      }
      release(sound);
    }

    function showPattern() {
      const {phase, start, index} = lesson;
      const labels = keyNames();
      steps.forEach((step, pos) => {
        const note = melody[start + pos];
        step.textContent = labels[white.indexOf(note)];
        const playing = phase === 'listen' || phase === 'song';
        step.classList.toggle('done', !playing && pos < index);
        step.classList.toggle('current', playing ? pos === index - 1 : phase === 'echo' && pos === index);
      });
      keys.forEach((key, i) => key.classList.toggle('target', phase === 'echo' && i === melody[start + index]));
      panel.dataset.lesson = phase;
    }

    function playPhrase(start, whole = false) {
      wake();
      for (const sound of sounds) release(sound);
      lesson = {start, index: 0, next: clock(), phase: whole ? 'song' : 'listen'};
      refresh(whole ? ['¡La canción completa!', 'The whole song!'] : ['Escucha las tres notas', 'Listen to the three notes']);
      showPattern();
    }

    function answerNote(key) {
      if (lesson.phase !== 'echo' || document.hidden) return;
      wake();
      tone(key, instrument, 330);
      if (key !== melody[lesson.start + lesson.index]) {
        refresh(['Inténtalo otra vez', 'Try again']);
        return;
      }
      lesson.index++;
      if (lesson.index === phraseSize) {
        lesson.phase = 'praise';
        lesson.next = clock() + 1.35;
        refresh(['¡Muy bien!', 'Great job!']);
        speak(t(...currentMessage));
      } else refresh(['Tu turno', 'Your turn']);
      showPattern();
    }

    function updateLesson(at) {
      if (suspended || document.hidden || at < lesson.next || lesson.phase === 'echo' || lesson.phase === 'done') return;
      if (lesson.phase === 'praise') {
        const next = lesson.start + phraseSize;
        if (next === melody.length) playPhrase(0, true);
        else playPhrase(next);
        return;
      }
      if (lesson.index === phraseSize) {
        if (lesson.phase === 'listen') {
          lesson.phase = 'echo';
          lesson.index = 0;
          refresh(['Tu turno', 'Your turn']);
        } else if (lesson.start + phraseSize === melody.length) {
          lesson.phase = 'done';
          refresh(['¡Lo lograste!', 'You did it!']);
        } else {
          lesson.start += phraseSize;
          lesson.index = 0;
        }
        showPattern();
        if (lesson.phase !== 'song') return;
      }
      tone(melody[lesson.start + lesson.index], instrument, 390);
      lesson.index++;
      lesson.next = at + (lesson.phase === 'song' ? 0.46 : 0.65);
      showPattern();
    }

    function refresh(message = currentMessage) {
      currentMessage = message;
      const busy = mode !== 'idle';
      record.textContent =
        mode === 'record'
          ? t('■ Detener', '■ Stop')
          : notes.length
            ? t('● Añadir', '● Add')
            : t('● Grabar', '● Record');
      record.disabled = saving || mode === 'play' || notes.length >= 2048;
      listen.textContent = mode === 'play' ? t('■ Detener', '■ Stop') : t('▶ Escuchar', '▶ Play');
      listen.disabled = saving || !loaded || mode === 'record' || (!legacy && !notes.length);
      save.disabled = busy || !dirty || saving;
      fresh.disabled = busy || !notes.length || saving;
      choices.querySelectorAll('button').forEach((item) => (item.disabled = saving || mode === 'play'));
      practice.disabled = busy || saving;
      repeat.textContent = lesson?.phase === 'done' ? t('Otra vez', 'Again') : t('Repetir', 'Repeat');
      repeat.disabled = lesson?.phase === 'praise' || lesson?.phase === 'song';
      panel.dataset.mode = mode;
      status.textContent = t(...message);
    }

    function finish() {
      legacy?.stop();
      if (lesson) {
        speak();
        lesson = null;
        delete panel.dataset.lesson;
        keys.forEach(key => key.classList.remove('target'));
      }
      for (const id of held.keys()) up(id);
      for (const sound of sounds) release(sound);
      if (mode === 'record') notes.sort((a, b) => a[0] - b[0]);
      mode = 'idle';
      timer.textContent = '0:00';
      refresh(notes.length || legacy ? ['¡Escucha tu canción!', 'Listen to your song!'] : hint);
    }

    function begin(action) {
      if (mode === action) return finish();
      if (mode !== 'idle' || saving) return;
      for (const id of held.keys()) up(id);
      wake();
      mode = action;
      cursor = 0;
      playbackCount = notes.length;
      started = clock();
      nextBeat = started;
      beat = 0;
      legacy?.start();
      // Play only the previous take while recording the new instrument.
      refresh(
        action === 'record' ? ['¡Toca para grabar!', 'Play to record!'] : ['¡Tu canción!', 'Your song!'],
      );
    }

    const practice = button(t('Toca conmigo', 'Play along'), () => {
      if (mode !== 'idle' || saving || suspended) return;
      for (const id of held.keys()) up(id);
      mode = 'practice';
      playPhrase(0);
    }, 'dj-learn');
    const repeat = button(t('Repetir', 'Repeat'), () => {
      if (lesson && !suspended) playPhrase(lesson.phase === 'done' ? 0 : lesson.start);
    }, 'dj-repeat');
    const free = button(t('Piano libre', 'Free play'), finish, 'dj-free');
    practiceBar.append(repeat, pattern, free);
    const record = button('', () => begin('record'), 'dj-record');
    const listen = button('', () => begin('play'), 'dj-play');
    const save = button(
      t('Guardar en Mi libro', 'Save to My Book'),
      () => {
        saving = true;
        refresh(['Guardando…', 'Saving…']);
        report('save-dj', 0, { sequence: JSON.stringify({ version: 2, duration, notes }) });
      },
      'dj-save',
    );
    panel.saved = (ok) => {
      saving = false;
      if (ok) dirty = false;
      refresh(
        ok
          ? ['¡Tu canción está en Mi libro!', 'Your song is in My Book!']
          : ['Inténtalo de nuevo.', 'Try again.'],
      );
    };
    const fresh = button(
      t('Nueva', 'New'),
      () => {
        if (
          dirty &&
          !confirm(t('¿Empezar otra canción sin guardar esta?', 'Start a new song without saving this one?'))
        )
          return;
        finish();
        notes.length = duration = 0;
        dirty = false;
        refresh(hint);
      },
      'dj-new',
    );
    const tick = button(
      t('Metrónomo', 'Metronome'),
      () => {
        wake();
        metronome = !metronome;
        nextBeat = clock();
        beat = 0;
        tick.setAttribute('aria-pressed', String(metronome));
      },
      'dj-meter',
    );
    tick.setAttribute('aria-pressed', 'false');
    const light = node('span', 'dj-pulse');
    tick.prepend(light);

    function update() {
      const at = clock();
      if (metronome && !lesson && at >= nextBeat) {
        const click = context.createOscillator();
        const gain = context.createGain();
        click.frequency.value = beat % 4 === 0 ? 1160 : 820;
        gain.gain.setValueAtTime(0.095, at);
        gain.gain.exponentialRampToValueAtTime(0.0001, at + 0.045);
        click.connect(gain).connect(output);
        click.start(at);
        click.stop(at + 0.05);
        light.classList.toggle('on', beat % 2 === 0);
        beat++;
        nextBeat += 60 / 90;
        if (nextBeat < at) nextBeat = at + 60 / 90;
      }
      if (lesson) updateLesson(at);
      else if (mode !== 'idle') {
        const ms = elapsed();
        const seconds = Math.floor(ms / 1000);
        timer.textContent = Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0');
        if (legacy) {
          if (legacy.update(ms / 1000)) finish();
        } else {
          while (cursor < playbackCount && notes[cursor][0] <= ms) {
            const [, key, length, voice] = notes[cursor++];
            tone(key, voice, length);
          }
          if (
            (mode === 'play' && ms >= duration) ||
            (mode === 'record' && (ms >= maxDuration || notes.length >= 2048))
          )
            finish();
        }
      }
      const active = new Set();
      for (const sound of sounds) {
        if (!sound.released && sound.end <= at) release(sound);
        if (!sound.released) active.add(sound.key);
      }
      for (const sound of held.values()) active.add(sound.key);
      keys.forEach((key, i) => key.classList.toggle('lit', active.has(i)));
      frame = requestAnimationFrame(update);
    }

    const keyNames = () => t(
      ['Do', 'Re', 'Mi', 'Fa', 'Sol', 'La', 'Si', 'Do'],
      ['C', 'D', 'E', 'F', 'G', 'A', 'B', 'C'],
    );
    const names = keyNames();
    for (let i = 0; i < 13; i++) {
      const index = white.indexOf(i);
      const key = node('button', index < 0 ? 'dj-black' : 'dj-white', names[index] ?? '');
      key.type = 'button';
      key.setAttribute('aria-label', index < 0 ? names[white.indexOf(i - 1)] + ' ♯' : names[index]);
      key.style.setProperty('--position', String(index < 0 ? white.indexOf(i - 1) + 1 : index));
      key.disabled = !!saved;
      key.addEventListener('pointerdown', (event) => {
        event.preventDefault();
        key.setPointerCapture(event.pointerId);
        down(event.pointerId, i);
      });
      for (const name of ['pointerup', 'pointercancel', 'lostpointercapture']) {
        key.addEventListener(name, (event) => up(event.pointerId));
      }
      key.addEventListener('click', (event) => {
        if (!event.detail) {
          down('tap', i);
          up('tap');
        }
      });
      keyboard.append(key);
      keys.push(key);
    }
    const keyboardInput = (event) => {
      const index = shortcuts.indexOf(event.key.toLowerCase());
      if (index < 0 || event.key.length !== 1 || event.altKey || event.ctrlKey || event.metaKey) return;
      if (event.type === 'keyup') up(event.code);
      else if (!event.repeat) down(event.code, index);
    };
    const pause = () => {
      if (!document.hidden) {
        if (lesson && !suspended) context.resume().catch(() => {});
        return;
      }
      if (!lesson && (mode !== 'idle' || held.size)) finish();
      if (metronome) {
        metronome = false;
        tick.setAttribute('aria-pressed', 'false');
      }
      context.suspend().catch(() => {});
    };
    if (!saved) {
      instruments.forEach(({ name }, i) => {
        const choice = button(
          t(...name),
          () => {
            instrument = i;
            choices
              .querySelectorAll('button')
              .forEach((item, n) => item.setAttribute('aria-pressed', String(n === i)));
          },
          'dj-instrument',
        );
        choice.setAttribute('aria-pressed', String(!i));
        choices.append(choice);
      });
      choices.append(practice);
      tools.append(record, listen, tick);
      document.addEventListener('keydown', keyboardInput);
      document.addEventListener('keyup', keyboardInput);
    } else {
      tools.append(listen);
    }
    panel.append(heading, choices, practiceBar, keyboard, tools);
    const footer = node('div', 'dj-footer');
    if (!saved) footer.append(save, fresh);
    footer.append(timer);
    panel.append(footer, status);
    // Keep the same audio context and notes when the family switches languages.
    panel.suspend = on => {
      suspended = on;
      if (on) return context.suspend();
      if (!document.hidden) return context.resume();
    };
    panel.localize = () => {
      const labels = keyNames();
      keys.forEach((key, i) => {
        const index = white.indexOf(i);
        key.textContent = labels[index] ?? '';
        key.setAttribute('aria-label', index < 0 ? labels[white.indexOf(i - 1)] + ' ♯' : labels[index]);
      });
      choices.querySelectorAll('.dj-instrument').forEach((choice, i) => {
        choice.textContent = t(...instruments[i].name);
      });
      practice.textContent = t('Toca conmigo', 'Play along');
      free.textContent = t('Piano libre', 'Free play');
      if (lesson) showPattern();
      save.textContent = t('Guardar en Mi libro', 'Save to My Book');
      fresh.textContent = t('Nueva', 'New');
      tick.lastChild.textContent = t('Metrónomo', 'Metronome');
      refresh();
    };
    refresh(saved ? ['Tu canción', 'Your song'] : hint);
    legacy?.ready
      .then(() => {
        if (disposed) return;
        loaded = true;
        refresh(['Tu canción', 'Your song']);
      })
      .catch(() => {
        refresh(['No se pudo cargar la canción.', 'Could not load the song.']);
      });
    document.addEventListener('visibilitychange', pause);
    stop(() => {
      disposed = true;
      cancelAnimationFrame(frame);
      document.removeEventListener('keydown', keyboardInput);
      document.removeEventListener('keyup', keyboardInput);
      document.removeEventListener('visibilitychange', pause);
      context.close().catch(() => {});
      speak();
    });
    frame = requestAnimationFrame(update);
    if (!saved) speak(t(...hint));
    return panel;
  }

  function replay(context,mix,base,done) {
    const output=context.createGain();
    output.gain.value=.7;
    output.connect(context.destination);
    const start=context.currentTime;
    let timer;
    const stop=()=>{
      clearInterval(timer);
      context.close().catch(()=>{});
      done();
    };
    if (Array.isArray(mix)) {
      const legacy=legacyPlayer({settings:{},base},context,output,mix);
      legacy.ready.then(()=>{
        if (context.state==='closed') return;
        legacy.start();
        const origin=context.currentTime;
        timer=setInterval(()=>{
          const elapsed=context.currentTime-origin;
          if (elapsed>=180 || legacy.update(elapsed)) stop();
        },40);
      }).catch(stop);
    } else {
      const waves=instruments.map(({harmonics})=>context.createPeriodicWave(
        new Float32Array(harmonics.length+1),new Float32Array([0,...harmonics])));
      for (const [offset,key,length,voice] of mix.notes) {
        const tone=context.createOscillator();
        const gain=context.createGain();
        const at=start+offset/1000;
        const end=at+length/1000;
        tone.setPeriodicWave(waves[voice]);
        tone.frequency.value=261.626*2**(key/12);
        gain.gain.setValueAtTime(0,at);
        gain.gain.linearRampToValueAtTime(.32,at+.008);
        gain.gain.setTargetAtTime(0,at+.008,instruments[voice].decay);
        gain.gain.setTargetAtTime(0,end,.04);
        tone.connect(gain).connect(output);
        tone.start(at);
        tone.stop(end+.25);
      }
      timer=setTimeout(stop,mix.duration+300);
    }
    return stop;
  }

  window.MochiDJ = { play, replay };
})();
