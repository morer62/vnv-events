(() => {
  'use strict';
  const el = id => document.getElementById(id);
  const player = el('player');
  const stage = el('stage');
  const csrf = player.dataset.csrf;
  const base = player.dataset.base || '/';
  const games = {
    'bouncing-ball': ['Pelota saltarina', 'Bouncing ball'],
    'jumping-car': ['Carrito saltador', 'Jumping car'],
    'color-balloons': ['Globos de colores', 'Color balloons'],
    'lane-run': ['Carrera de carriles', 'Lane run'],
  };
  const controls = {
    green: ['Verde', 'Green'], red: ['Rojo', 'Red'], blue: ['Azul', 'Blue'],
    yellow: ['Amarillo', 'Yellow'], left: ['Izquierda', 'Left'], right: ['Derecha', 'Right'],
  };
  const scenes = ['🍎🍌💧', '🍎🍌🥤', '🍽️🍎🥛', '🙋💧🙏', '🥛💧🥤', '🍌🍎💧', '🌳🧺🍎'];
  let state = null;
  let language = 'es';
  let sound = false;
  let pending = false;
  let pollTimer;
  let catalog = false;
  let arcade = null;
  let stopArcade = null;
  let films = false;
  let selectedFilm = null;
  let stopFilm = null;
  let initialView = new URLSearchParams(location.search).get('view');
  let connectionLost = false;
  const t = (es, en) => language === 'es' ? es : en;
  const node = (tag, cls = '', text = '') => {
    const element = document.createElement(tag);
    element.className = cls;
    element.textContent = text;
    return element;
  };
  const button = (label, callback, cls = 'secondary') => {
    const item = node('button', cls, label);
    item.type = 'button';
    // A read-only session refresh must not swallow a local game control.
    item.addEventListener('click', () => {
      if (!pending || (arcade && item.closest('.arcade')) || (films && item.closest('.videos'))) callback();
    });
    return item;
  };
  const action = (label, key, cls) => button(label, () => input(key), cls);
  function title(text) {
    const heading = node('h1', '', text);
    heading.id = 'title';
    heading.tabIndex = -1;
    return heading;
  }
  function picture(key) {
    const img = node('img', 'art');
    img.alt = '';
    img.src = base + 'mochi/games/' + key + '.png';
    img.width = img.height = 400;
    return img;
  }
  function emoji(text) {
    const icon = node('span', 'icon', text);
    icon.setAttribute('aria-hidden', 'true');
    return icon;
  }
  function scene(symbols) {
    const art = node('div', 'scene');
    art.setAttribute('aria-hidden', 'true');
    const parts = typeof Intl.Segmenter === 'function'
      ? Array.from(new Intl.Segmenter(language, {granularity:'grapheme'}).segment(symbols), s => s.segment)
      : [symbols];
    art.append(...parts.map(emoji));
    return art;
  }
  function speak(text = '') {
    const speech = window.speechSynthesis;
    if (!speech) return;
    speech.cancel();
    if (!sound || !text || document.hidden || (state && state.status !== 'ACTIVE')
      || !window.SpeechSynthesisUtterance) return;
    // Never fall back to an online voice or to the wrong language.
    const local = speech.getVoices().find(item =>
      item.localService === true && item.lang.toLowerCase().split(/[-_]/)[0] === language);
    if (!local) return;
    const utterance = new SpeechSynthesisUtterance(text);
    utterance.voice = local;
    utterance.lang = local.lang;
    utterance.rate = .8;
    utterance.volume = Math.max(0, Math.min(1, Number(state?.settings?.volume ?? 70) / 100));
    if (utterance.volume > 0) speech.speak(utterance);
  }
  function vocabulary(words) {
    const list = node('div','scene words');
    for (const word of words) {
      const item = node('span','word',word.label);
      item.lang = language;
      item.prepend(emoji(word.icon));
      list.append(item);
    }
    return list;
  }
  function demo() {
    const card = node('section','hero');
    const copy = node('div');
    const profiles = node('div','grid');
    for (const [step, label, icon] of [
      ['M1', t('Dos opciones', 'Two choices'), '🍎🍌'],
      ['M3', t('Cuatro opciones', 'Four choices'), '🍎🍌💧🔴'],
    ]) {
      const option = button(label, () => request({action:'solo_demo', step, language}));
      option.prepend(emoji(icon));
      profiles.append(option);
    }
    const switchLanguage = button(t('Cambiar a inglés', 'Switch to Spanish'), () => {
      language = t('en','es');
      speak();
      render(true);
    });
    copy.append(node('p','eyebrow',t('Demostración', 'Demo')), title(t('¡Vamos a jugar!', 'Let’s play!')),
      node('p','',t('Elige cómo quieres jugar.', 'Choose how you want to play.')), profiles,
      node('p','subtle',t('Sin cuenta ni nombres.', 'No account or names needed.')));
    const tools = node('div','actions');
    tools.append(switchLanguage);
    copy.append(tools);
    card.append(picture('bouncing-ball'), copy);
    return card;
  }
  function home() {
    if (catalog) {
      const grid = node('div','grid games');
      // These games have no server inputs or persistent score. Only the
      // existing lesson and the four guided games send solo_input actions.
      for (const [key, label] of Object.entries(window.MochiArcade?.games ?? {})) {
        const option = button(t(...label), () => {
          arcade = key;
          catalog = false;
          speak();
          render(true);
        }, 'game-card arcade-card');
        option.prepend(window.MochiArcade.cover(key));
        grid.append(option);
      }
      for (const game of state.games ?? []) {
        if (!Object.hasOwn(games, game.key)) continue;
        const option = action(t(...games[game.key]), game.key, 'game-card');
        option.prepend(picture(game.key));
        grid.append(option);
      }
      const list = node('section');
      list.append(title(t('Elige un juego', 'Choose a game')), grid);
      return list;
    }
    const section = node('section','hero');
    const copy = node('div');
    const options = node('div','actions');
    const lesson = state.lesson;
    options.append(action(t('Empezar el cuento', 'Start the story'), 'lesson', 'primary'),
      button(t('Jugar libremente', 'Free play'), () => { catalog = true; render(true); }),
      button(t('Ver videos', 'Watch videos'), () => { films = true; speak(); render(true); }));
    copy.append(node('p','eyebrow',state.display_name?t('¡Hola, ', 'Hello, ')+state.display_name+'!':t('Tu cuento de hoy', 'Today’s story')),
      title(lesson?.title || t('La merienda', 'Snack time')),
      node('p','',t('Descubre palabras jugando.', 'Discover words as you play.')), options);
    section.append(picture('bouncing-ball'),copy);
    return section;
  }
  function lesson() {
    const book = state.lesson;
    const panel = node('section','lesson');
    const intro = !book.number;
    const progress = node('div','progress');
    progress.setAttribute('aria-hidden','true');
    for (let n = 1; n <= book.total; n++) progress.append(node('span',n <= book.number ? 'filled' : ''));
    const labels = intro ? book.dayTitle : t('Reto ', 'Challenge ') + book.number + ' / ' + book.total;
    panel.append(node('p','eyebrow',labels), progress, title(intro ? book.story : book.prompt));
    if (intro) panel.append(book.words?.length ? vocabulary(book.words) : scene(scenes[book.day - 1] || scenes[0]));
    if (book.feedback) panel.append(node('p','feedback',book.feedback));
    if (book.hint && !book.canAdvance) panel.append(node('p','tip',t('Pista: ', 'Hint: ') + book.hint));
    if (book.canAdvance) {
      const next = node('div','actions');
      const label = intro ? t('¡Vamos!', 'Let’s go!') : book.number === book.total
        ? t('Ver resultado', 'See results') : t('Siguiente reto', 'Next challenge');
      next.append(action(label,'next','primary'));
      panel.append(next);
    } else {
      const options = node('div','grid');
      for (const choice of book.choices) {
        const option = action(choice.label, choice.key, book.hint?.endsWith(' ' + choice.label) ? 'hint' : '');
        option.setAttribute('aria-label', choice.label);
        option.lang = language;
        option.prepend(emoji(choice.icon));
        options.append(option);
      }
      panel.append(options);
    }
    const help = node('div','actions');
    if (!book.canAdvance || intro) help.append(action(t('Repetir','Repeat'),'repeat'));
    if (!book.canAdvance && !book.hint) help.append(action(t('Pista','Hint'),'hint'));
    if (!book.canAdvance || intro) help.append(action(t('Explorar','Explore'),'explore'));
    panel.append(help);
    return panel;
  }
  function game() {
    const panel = node('section','game');
    const name = games[state.game.key];
    const expected = state.expected;
    const keys = state.phase === 'CONTINUE' ? ['green'] : state.game.step === 'M3' ? ['left','right']
      : state.game.step === 'M2' ? ['red','blue','yellow'] : ['green'];
    const prompt = state.phase === 'CONTINUE' ? t('¿Jugamos otra vez?', 'Play again?')
      : controls[expected] ? t('Toca ', 'Tap ') + t(...controls[expected]).toLowerCase() : t('¡Juega!', 'Play!');
    panel.append(node('p','eyebrow',name ? t(...name) : state.game.name), title(prompt));
    if (name) panel.append(picture(state.game.key));
    const options = node('div','grid ' + (keys.length === 1 ? 'single' : keys.length === 3 ? 'three' : ''));
    for (const key of keys) {
      const label = state.phase === 'CONTINUE' ? t('¡Sí!', 'Yes!') : t(...controls[key]);
      const option = action(label,key,key + (state.hints && expected === key ? ' hint' : ''));
      if (key === 'left' || key === 'right') option.prepend(emoji(key === 'left' ? '←' : '→'));
      options.append(option);
    }
    panel.append(options, node('p','subtle',state.rounds + t(state.rounds === 1 ? ' acierto' : ' aciertos', ' correct')));
    return panel;
  }
  function summary() {
    const panel = node('section','results');
    const paused = state.status === 'PAUSED';
    const ended = state.status === 'ENDED';
    const options = node('div','actions');
    if (paused) {
      panel.append(title(t('Una pausa', 'A little break')), scene('🌙'),
        node('p','',t('Volvemos en un momento.', 'We’ll be back soon.')));
    } else if (ended) {
      panel.append(title(t('¡Hasta pronto!', 'See you soon!')), scene('⭐'),
        node('p','',t('Terminamos por hoy.', 'That’s all for today.')));
      if (state.demo) options.append(action(t('Otra demostración', 'Another demo'),'reset','primary'));
      else options.append(button(t('Actualizar', 'Refresh'), () => location.reload()));
    } else {
      panel.append(title(t('¡Lo lograste!', 'You did it!')), scene('🍎🍌💧'),
        node('p','',state.lesson.total + t(' retos completados', ' challenges completed')));
      options.append(action(state.lesson.day === 7 ? t('Repetir cuento', 'Repeat story') : t('Siguiente cuento', 'Next story'),'lesson','primary'),
        action(t('Inicio','Home'),'home'));
    }
    panel.append(options);
    return panel;
  }
  function render(focus = false) {
    stopFilm?.();
    stopFilm = null;
    stopArcade?.();
    stopArcade = null;
    document.documentElement.lang = language;
    document.title = t('Mochi · Juegos', 'Mochi · Play');
    player.style.setProperty('--light', Math.max(.65, Math.min(1, Number(state?.settings?.brightness ?? 80) / 80)));
    player.classList.toggle('still', Number(state?.settings?.motion ?? 80) < 30);
    const active = state?.status === 'ACTIVE';
    if (!active || state.phase !== 'HOME') { arcade = null; films = false; selectedFilm = null; }
    el('home').hidden = !active || (state.phase === 'HOME' && !catalog && !arcade && !films);
    el('brand-word').textContent = t('Juega','Play');
    el('adult-access').textContent = t('Acceso de adultos','Adult login');
    el('adult-access').hidden = !!state && state.status!=='ENDED' && !(state.phase==='HOME' && !films && !catalog && !arcade);
    el('home').textContent = t('Inicio', 'Home');
    el('sound-toggle').hidden = films || (!!state && (!active || state.settings?.volume === 0));
    el('sound-text').textContent = sound ? t('Silenciar', 'Mute') : t('Voz', 'Voice');
    el('reset').hidden = !active || !state.demo || state.phase !== 'HOME' || catalog || !!arcade || films;
    el('reset').textContent = t('Cambiar nivel', 'Change level');
    el('session').textContent = !active ? '' : (state.demo ? t('Prueba · ', 'Demo · ') : '')
      + t('Día ', 'Day ') + state.lesson.day + ' · ' + Math.ceil(state.seconds_remaining / 60) + ' min';
    const content = films ? window.MochiVideos.show({
      base, node, button, title, t, settings: state.settings, current: selectedFilm, change: true,
      open: id => { selectedFilm = id; render(true); },
      cleanup: fn => { stopFilm = fn; },
    }) : arcade ? window.MochiArcade.play(arcade, {
      t, node, button, title, settings: state.settings,
      stop: cleanup => { stopArcade = cleanup; },
    }) : !state ? demo() : !active || state.phase === 'DONE' ? summary()
      : state.phase === 'HOME' ? home() : state.phase === 'LESSON' ? lesson() : game();
    stage.replaceChildren(content);
    if (focus) el('title').focus();
  }
  function input(key) {
    if (!state || (state.status !== 'ACTIVE' && key !== 'reset')) return;
    request({action:'solo_input', key, revision:state.revision, input_id:crypto.randomUUID()});
  }
  function voiceFor(key) {
    if (!state || state.status !== 'ACTIVE') return '';
    if (state.phase === 'LESSON') {
      const book = state.lesson;
      if (book.feedback) return book.feedback;
      if (key === 'hint' && book.hint) return t('Pista: ', 'Hint: ') + book.hint;
      if (key === 'repeat' && !book.number) return book.words.map(item => item.label).join(', ');
      return book.number ? book.prompt : book.story;
    }
    return el('title').textContent;
  }
  function showError() {
    if (films) { films = false; selectedFilm = null; render(true); }
    stopArcade?.();
    if (arcade) {
      arcade = null;
      catalog = true;
      render(true);
    }
    connectionLost = true;
    speak();
    const reload = button(t('Reintentar', 'Retry'), () => request());
    el('notice').replaceChildren(node('p','',t('No se pudo conectar.', 'Unable to connect.')), reload);
    if (!state) {
      stage.replaceChildren(title(t('Un momento…', 'One moment…')));
    }
  }
  async function request(data = null) {
    if (pending || document.hidden) return;
    clearTimeout(pollTimer);
    pending = true;
    const previous = state;
    const timeout = new AbortController();
    const timer = setTimeout(() => timeout.abort(), 8500);
    if (data) {
      stage.setAttribute('aria-busy','true');
      stage.querySelectorAll('button').forEach(item => item.setAttribute('aria-disabled','true'));
    }
    try {
      const config = {credentials:'same-origin', cache:'no-store', signal:timeout.signal};
      if (data) {
        config.method = 'POST';
        config.body = new URLSearchParams({...data, csrf});
      }
      const response = await fetch(base + 'api/mochi/play' + (data ? '' : '?role=solo'), config);
      const body = await response.json();
      if (!response.ok || !body.ok || !Object.hasOwn(body,'state')) throw new Error();
      state = body.state;
      language = state?.language ?? language;
      const change = data || connectionLost || previous?.revision !== state?.revision
        || previous?.status !== state?.status || previous?.phase !== state?.phase
        || previous?.demo !== state?.demo || !stage.querySelector('section');
      if (change) {
        arcade = null;
        catalog = false;
        films = false;
        selectedFilm = null;
        if (initialView && state?.status==='ACTIVE' && state.phase==='HOME' && !state.demo) {
          catalog = initialView==='games';
          films = initialView==='videos';
          initialView = null;
        }
        render(Boolean(data || previous));
        if (data) {
          speak(voiceFor(data.key));
        } else if (state?.status !== 'ACTIVE' || state?.language !== previous?.language) speak();
      } else if (state?.status === 'ACTIVE') {
        const minutes = Math.ceil(state.seconds_remaining / 60);
        el('session').textContent = (state.demo ? t('Prueba · ', 'Demo · ') : '')
          + t('Día ', 'Day ') + state.lesson.day + ' · ' + minutes + ' min';
      }
      connectionLost = false;
      el('notice').replaceChildren();
    } catch {
      showError();
    } finally {
      clearTimeout(timer);
      pending = false;
      stage.removeAttribute('aria-busy');
      stage.querySelectorAll('[aria-disabled]').forEach(item => item.removeAttribute('aria-disabled'));
      if (!document.hidden && (connectionLost || (state && state.status !== 'ENDED'))) {
        pollTimer = setTimeout(() => request(), 5000);
      }
    }
  }
  el('home').addEventListener('click', () => {
    if (pending && !arcade && !films) return;
    speak();
    if (films) { if (selectedFilm===null) films=false; selectedFilm=null; render(true); }
    else if (arcade) { arcade = null; catalog = true; render(true); }
    else if (catalog) { catalog = false; render(true); }
    else input('home');
  });
  el('reset').addEventListener('click', () => { if (!pending) input('reset'); });
  el('sound-toggle').addEventListener('click', () => {
    sound = !sound;
    el('sound-toggle').setAttribute('aria-pressed', String(sound));
    el('sound-text').textContent = sound ? t('Silenciar', 'Mute') : t('Voz', 'Voice');
    speak(sound ? el('title').textContent : '');
  });
  stage.addEventListener('keydown', event => {
    if (event.defaultPrevented) return;
    const key = event.key;
    if (!['ArrowLeft','ArrowRight','ArrowUp','ArrowDown'].includes(key)) return;
    const grid = event.target.closest('.grid');
    if (!grid) return;
    const options = Array.from(grid.querySelectorAll('button'));
    const columnCount = getComputedStyle(grid).gridTemplateColumns.split(' ').length;
    const delta = {ArrowRight:1, ArrowLeft:-1, ArrowUp:-columnCount, ArrowDown:columnCount}[key];
    const destination = options[options.indexOf(event.target.closest('button')) + delta];
    if (destination) {
      event.preventDefault();
      destination.focus();
    }
  });
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) { speak(); clearTimeout(pollTimer); }
    else request();
  });
  window.addEventListener('pageshow', event => { if (event.persisted) request(); });
  request();
})();
