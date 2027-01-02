(() => {
  'use strict';
  const sleep = ms => new Promise(resolve => setTimeout(resolve, ms));

  function listen(context, stream, mic, record) {
    const source = context.createMediaStreamSource(stream);
    const processor = context.createScriptProcessor(1024, 1, 1);
    const rate = context.sampleRate;
    const samples = new Float32Array(rate * 6);
    const chunks = [];
    let size = 0, voiced = 0, lastVoice = 0, recorder, timer, resolve;
    const result = new Promise(done => { resolve = done; });

    function stop(cancelled = false) {
      if (!processor.onaudioprocess) return;
      clearTimeout(timer);
      processor.onaudioprocess = null;
      source.disconnect();
      processor.disconnect();
      stream.getAudioTracks().forEach(track => { track.enabled = false; });
      mic.classList.remove('listening');
      const finish = () => resolve({
        samples: !cancelled && voiced >= rate * .09 ? samples.slice(0, size) : null,
        blob: chunks.length ? new Blob(chunks, {type:recorder.mimeType}) : null
      });
      if (recorder?.state === 'recording') {
        recorder.onstop = finish;
        recorder.stop();
      } else finish();
    }

    stream.getAudioTracks().forEach(track => { track.enabled = true; });
    if (record && window.MediaRecorder) {
      try {
        recorder = new MediaRecorder(stream);
        recorder.ondataavailable = event => { if (event.data.size) chunks.push(event.data); };
        recorder.start();
      } catch { recorder = null; }
    }
    mic.classList.add('listening');
    processor.onaudioprocess = event => {
      const frame = event.inputBuffer.getChannelData(0);
      if (size + frame.length > samples.length) return stop();
      samples.set(frame, size);
      size += frame.length;
      let power = 0;
      for (const value of frame) power += value * value;
      const volume = Math.sqrt(power / frame.length);
      if (volume > .006) {
        voiced += frame.length;
        lastVoice = size;
      }
      mic.style.setProperty('--v', Math.min(.22, volume * 4));
      if (voiced >= rate * .09 && size - lastVoice > rate * .68) stop();
    };
    source.connect(processor);
    // The processor outputs silence. Never route the child's voice to the speakers.
    processor.connect(context.destination);
    timer = setTimeout(stop, 6200);
    return {result, cancel: () => stop(true)};
  }

  function dots(words) {
    const row=document.createElement('span');
    row.className='talk-dots';
    for (const word of words) {
      const dot=document.createElement('i');
      dot.classList.toggle('done',word.done);
      row.append(dot);
    }
    return row;
  }

  function open(ui) {
    const {plan, language, artwork, speak, t, complete, close} = ui;
    const dialog = document.createElement('dialog');
    dialog.className = 'talk-screen';
    dialog.setAttribute('aria-label', t('Hora de hablar','Talk Time'));
    const make = (tag, text = '', cls = '') => {
      const el = document.createElement(tag);
      el.textContent = text;
      el.className = cls;
      return el;
    };
    const words = plan.words.map(word => ({...word, done:plan.complete ? false : word.done}));
    const progress = dots(words);
    const back = make('button', t('Volver','Back'), 'talk-back');
    let closed = false, context, stream, recognizer, capture;
    const alive = () => !closed && dialog.isConnected;
    const show = (...content) => dialog.replaceChildren(back, ...content);
    const say = text => new Promise(resolve => speak(text, resolve, {recordedOnly:true}));

    function release() {
      capture?.cancel();
      capture = null;
      stream?.getTracks().forEach(track => track.stop());
      stream = null;
      recognizer?.close();
      recognizer = null;
      context?.close().catch(() => {});
      context = null;
    }
    function exit() {
      if (closed) return;
      closed = true;
      release();
      speak();
      dialog.close();
      dialog.remove();
      close();
    }
    dialog.oncancel = event => { event.preventDefault(); if (!ui.required) exit(); };
    back.onclick = exit;
    back.hidden = ui.required;

    async function round(word) {
      const since = Date.now();
      const display = make('div', word.word, 'talk-word');
      const prompt = make('div', '', 'talk-prompt');
      prompt.setAttribute('aria-live','polite');
      const mic = make('div', '', 'talk-mic');
      mic.innerHTML = window.MochiIcons.hab;
      const repeat = make('button', t('Escuchar otra vez','Listen again'), 'talk-repeat');
      const hasVoice = window.MochiGuide.has(language, word.word);
      const image = artwork(word.art || 'wave');
      show(progress, image, display, prompt, mic, repeat);
      let replay = false, misses = 0;
      repeat.onclick = () => {
        if (!capture) return;
        replay = true;
        capture.cancel();
      };
      while (alive()) {
        repeat.disabled = true;
        prompt.textContent = hasVoice ? t('Escucha','Listen') : t('Dila con un adulto','Say it with a grown-up');
        await say(hasVoice ? word.word : t('La decimos juntos', "Let's say it together"));
        if (!alive()) return;
        prompt.textContent = t('¡Ahora tú!', 'Your turn!');
        await say(prompt.textContent);
        await sleep(250);
        if (!alive()) return;
        replay = false;
        repeat.disabled = false;
        capture = listen(context, stream, mic, plan.recording);
        const attempt = await capture.result;
        capture = null;
        if (!alive()) return;
        if (replay) continue;
        repeat.disabled = true;
        if (!attempt.samples) {
          prompt.textContent = t('No te oí. Acércate un poquito.', "I didn't hear you. Come a little closer.");
          await say(prompt.textContent);
          if (++misses >= 2 && alive()) {
            repeat.disabled = false;
            await new Promise(resolve => { repeat.onclick = resolve; });
            repeat.onclick = () => { replay = true; capture?.cancel(); };
          }
          continue;
        }
        prompt.textContent = t('Te escucho…','Listening…');
        const correct = await recognizer.check(word.word, attempt.samples, context.sampleRate);
        if (!alive()) return;
        if (!correct) {
          prompt.textContent = t('¡Inténtalo otra vez!', 'Try it again!');
          await say(prompt.textContent);
          continue;
        }
        if (plan.recording && attempt.blob) {
          await window.MochiVoiceVault.save(plan.scope, plan.day, word.word, attempt.blob).catch(() => {});
        }
        if (!alive()) return;
        word.done = true;
        if (!plan.complete) complete(word.word, 'heard', Math.min(180, Math.round((Date.now() - since) / 1000)));
        progress.replaceChildren(...dots(words).children);
        prompt.textContent = t('¡Genial!', 'Great!');
        await say(prompt.textContent);
        return;
      }
    }

    function practiceTogether() {
      const title=make('h1',t('Repite conmigo','Say it with me'));
      let index=0;
      const word=make('div','','talk-word');
      const next=make('button',t('Siguiente','Next'),'talk-go');
      function prompt(){
        word.textContent=words[index].word;
        next.textContent=index===words.length-1?t('Terminar','Finish'):t('Siguiente','Next');
        say(word.textContent);
      }
      next.onclick=()=>{if(++index<words.length) prompt();else exit();};
      const repeat=make('button',t('Escuchar otra vez','Listen again'),'talk-repeat');
      repeat.onclick=prompt;
      back.hidden=false;
      show(artwork('wave'),title,word,repeat,next);
      if(words.length)prompt();
      else exit();
    }

    async function start() {
      go.disabled = true;
      if (!ui.microphone || !navigator.mediaDevices?.getUserMedia || !window.AudioContext) {
        practiceTogether();
        return;
      }
      show(artwork('wave'), make('h1', t('Mochi se está preparando…','Mochi is getting ready…')));
      try {
        context = new AudioContext({sampleRate:16000});
        await context.resume();
        if (!alive()) return;
        const current = await navigator.mediaDevices.getUserMedia({
          audio:{echoCancellation:true, noiseSuppression:true, autoGainControl:false}, video:false
        });
        if (!alive()) {
          current.getTracks().forEach(track => track.stop());
          return;
        }
        stream = current;
        stream.getAudioTracks().forEach(track => { track.enabled = false; });
        recognizer = window.MochiTalkRecognizer.create(ui.base, language, plan.vocabulary);
        await recognizer.ready;
        for (const word of words) {
          if (!alive()) return;
          if (!word.done) await round(word);
        }
        if (!alive()) return;
        release();
        const title = t('¡Dijiste '+words.length+' palabras!', 'You said '+words.length+' words!');
        const play = make('button', t('¡A jugar!', 'Let’s play!'), 'talk-go');
        play.onclick = exit;
        back.hidden = true;
        show(artwork('wave'), make('h1', title), progress, play);
        await say(title+' '+play.textContent);
      } catch (error) {
        if (!alive()) return;
        release();
        back.hidden = false;
        if (['NotAllowedError','NotFoundError'].includes(error.name)) return practiceTogether();
        const message=t('Vamos a intentarlo juntos otra vez.', 'Let’s try together again.');
        go.disabled = false;
        go.textContent = t('Volver a intentar', 'Try again');
        show(artwork('wave'), make('h1', message), go);
      }
    }
    const intro = make('h1', t('Yo digo una palabra y tú la repites', 'I say a word, you say it back'));
    const go = make('button', t('¡Vamos!', 'Let’s go!'), 'talk-go');
    go.onclick = start;
    show(artwork('wave'), intro, go);
    document.body.append(dialog);
    dialog.showModal();
    say(intro.textContent);
    return {exit, dialog};
  }
  window.MochiTalkTime = {dots, open};
})();
