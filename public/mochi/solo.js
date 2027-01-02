(() => {
  'use strict';
  const el = id => document.getElementById(id);
  const player = el('player');
  const stage = el('stage');
  let csrf = player.dataset.csrf;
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
  let drawStore;
  let language = document.documentElement.lang==='en' ? 'en' : 'es';
  const child = player.dataset.child === '1';
  // Android reserves the lower edge for its system gestures, even in fullscreen.
  if (child && /Android/i.test(navigator.userAgent)) player.classList.add('android-touch');
  // The browser can change the visible area without resizing the layout viewport.
  // Keep the player and the pause dialog in the same rectangle.
  function fitScreen() {
    const view = window.visualViewport;
    if (!view?.width || !view.height) return;
    const style = document.documentElement.style;
    style.setProperty('--screen-width', view.width + 'px');
    style.setProperty('--screen-height', view.height + 'px');
    style.setProperty('--screen-left', view.offsetLeft + 'px');
    style.setProperty('--screen-top', view.offsetTop + 'px');
  }
  if (child && window.visualViewport) {
    fitScreen();
    window.visualViewport.addEventListener('resize', fitScreen);
    window.visualViewport.addEventListener('scroll', fitScreen);
    window.addEventListener('pageshow', fitScreen);
  }
  let sound = child;
  let shelf = '';
  let gamePlace=null;
  let progressMark = 0;
  let lastTouch = 0;
  let activity = false;
  let adultRequest = '';
  let pending = false;
  const guide = window.MochiGuide.create(base);
  const mathVoice = window.MochiGuide.create(base, true);
  let speechTimer = 0, speechTurn = 0, speechDone = null, nativeSpeaking = false;
  let greetingStep = 0, speakingGreeting = false;
  const queued = [];
  let pollTimer;
  let catalog = false;
  let arcade = null;
  let stopArcade = null;
  let films = false;
  let selectedFilm = null;
  let stopFilm = null;
  const params = new URLSearchParams(location.search);
  let initialView = params.get('view');
  let requestedGame = child && ['blocks','color-balloons','tubos','autobuses','vuelta','neon','aventura','encierra','arcoiris','flight','fruit','buddies','pandilla','memoria','lengua','paint','write','numbers','science'].includes(params.get('play')) ? params.get('play') : null;
  let connectionLost = false;
  let leaving = false;
  let retryDelay = 3000;
  let gameMaps = {}, library = [], practiceData = null;
  const localWorkshop = ['numbers','write','paint'];
  const snapshotKey = 'mochi:player:' + base;
  const offlineShell = player.dataset.offline === '1';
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
      // A child can reopen a shelf while the clock refreshes. This is local navigation;
      // the server still checks the time allowance when an activity starts.
      if (child && state?.phase === 'HOME' && item.closest('.child-tiles')) {
        callback();
        return;
      }
      if (item.classList.contains('talk-bar') || item.closest('.path-dialog,.path-entry')) {callback();return;}
      if (!pending || (child && player.classList.contains('remote-active')) || item.closest('.child-name,.drawing,.classic-book,.finish-actions,.child-shelf,.dj-booth,.letter-trace,.game-loading') || (arcade && item.closest('.arcade')) || (films && item.closest('.videos'))) callback();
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
  function guideEnabled() {
    return sound && state?.settings?.guide_voice !== false && state?.settings?.volume !== 0;
  }

  // Names and family-written text can only use a local voice.
  function localVoice(speech) {
    const quality = voice => {
      const name = (voice.name || '')+' '+(voice.voiceURI || '');
      let score = /premium|enhanced|natural|neural|high.quality/i.test(name) ? 12 : 0;
      if (/Paulina|Monica|Mónica|Marisol|Luciana|Samantha|Ava|Allison|Serena|Zira|Sabina|Helena|Jenny|Aria/i.test(name)) score+=6;
      if (/compact|espeak|robot|novelty/i.test(name)) score-=8;
      if (language==='es' && /es[-_](MX|US|VE|CO)/i.test(voice.lang)) score+=2;
      return score + Number(Boolean(voice.default));
    };
    return speech?.getVoices?.()
      .filter(voice=>voice.localService===true && voice.lang.toLowerCase().split(/[-_]/)[0]===language)
      .sort((a,b)=>quality(b)-quality(a))[0];
  }

  function speak(text = '', after, {greeting = false,rate=1,recordedOnly=false} = {}) {
    mathVoice.stop();
    const speech=window.speechSynthesis;
    const current=++speechTurn;
    speech?.cancel();
    if (nativeSpeaking) {
      window.ReactNativeWebView.postMessage(JSON.stringify({type:'mochi-speech',language,volume:0,text:''}));
      nativeSpeaking=false;
    }
    clearTimeout(speechTimer);
    const enabled=guideEnabled() && !document.hidden && (!state || state.status==='ACTIVE');
    const volume=Math.max(0,Math.min(1,Number(state?.settings?.volume??70)/100));
    speakingGreeting = greeting && enabled && !!text;
    const done=(spoken = false)=>{
      if (current!==speechTurn) return;
      clearTimeout(speechTimer);
      speechTurn++;
      speechDone=null;
      speakingGreeting=false;
      if (greeting) after?.(spoken);
      else after?.();
    };
    speechDone=after ? done : null;
    if (!enabled || !text) {
      guide.stop();
      if (after) speechTimer=setTimeout(done,0);
      return;
    }
    if (child && (state?.content==='numbers' || state?.content==='pandilla') && mathVoice.play(language,text,volume,rate,done)) {
      guide.stop();
      return;
    }
    if (guide.play(language,text,volume,rate,done)) return;
    if (recordedOnly) return done(false);
    if (child && window.ReactNativeWebView?.postMessage) {
      nativeSpeaking=true;
      window.ReactNativeWebView.postMessage(JSON.stringify({type:'mochi-speech',language,volume:volume*100,text}));
      // The native bridge sends no completion event. Leave extra time for the full name.
      if (after) {
        const delay = greeting ? Math.max(3500, text.length * 120) : Math.max(650, text.length * 65);
        speechTimer=setTimeout(()=>done(true),delay);
      }
      return;
    }
    if (!speech || !window.SpeechSynthesisUtterance) {
      if (after) speechTimer=setTimeout(done,0);
      return;
    }
    const local=localVoice(speech);
    if (!local) {
      if (after) speechTimer=setTimeout(done,0);
      return;
    }
    const utterance=new SpeechSynthesisUtterance(text);
    utterance.voice=local;
    utterance.lang=local.lang;
    utterance.rate=rate;
    utterance.pitch=1.04;
    utterance.volume=volume;
    if (after) {
      utterance.onend=()=>done(true);
      utterance.onerror=()=>done(false);
      // Only activity prompts need a timeout to continue to the next task.
      if (!greeting) speechTimer=setTimeout(done,Math.max(1800,text.length*95));
    }
    speech.speak(utterance);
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
  // The public tour is local to this tab. No profile, microphone or progress writes.
  const tour=!child && new URLSearchParams(location.search).get('demo')==='1';
  const guided=tour && new URLSearchParams(location.search).get('guided')==='1';
  let tourStep=0;
  const video={
    id:'episode-1',title:['La merienda','Snack time'],art:['word-1','word-2','word-3','word-4','word-5'],
    words:[['manzana','banana','agua','quiero','más'],['apple','banana','water','want','more']],
    audio:['word-1-1','word-1-2','word-1-3','word-1-4','word-1-5']
  };
  function gameLoader() {
    const loader=node('div','game-loading');
    const label=t('Preparando el juego…','Getting your game ready…');
    const heading=node('strong','',label);
    const percent=node('span','game-percent','0%');
    const track=node('progress');
    track.max=100;
    track.value=0;
    track.setAttribute('aria-label',label);
    loader.append(artwork('wave'),heading,track,percent);
    let target=0, animation=0;
    const count=()=>{
      track.value=Math.min(target,track.value+Math.max(1,Math.ceil((target-track.value)/5)));
      percent.textContent=track.value+'%';
      animation=track.value<target ? requestAnimationFrame(count) : 0;
      if (track.value===100) loader.onComplete();
    };
    loader.advance=value=>{
      target=Math.max(target,value);
      if (!animation) count();
    };
    loader.cancel=()=>cancelAnimationFrame(animation);
    return loader;
  }

  function savePlace() {
    if (!child || !state?.drawing_scope) return;
    try {
      sessionStorage.setItem('mochi:place:'+state.drawing_scope,JSON.stringify({shelf,page,gamePlace}));
      saveSnapshot();
    } catch {}
  }

  function restorePlace() {
    try {
      const saved=JSON.parse(sessionStorage.getItem('mochi:place:'+state.drawing_scope));
      if (saved && Object.hasOwn(categories,saved.shelf)) {
        shelf=saved.shelf;
        page=Math.max(0,Number(saved.page)||0);
      }
      if (state.phase==='ARCADE' && saved?.gamePlace?.game===state.content) {
        gamePlace=saved.gamePlace;
        if (gamePlace.screen==='result' && gamePlace.language!==state.language) {
          gamePlace={game:state.content,screen:'map',level:gamePlace.level};
        }
      }
    } catch {}
  }

  function workshop() {
    const panel=node('section','level-game workshop');
    const frame=node('iframe');
    frame.mochiAudio = state.settings;
    const writing = state.content === 'write';
    frame.title=t(...window.MochiStudio.items[state.content]);
    const url=base+'mochi-play?solo=1&workshop=1';
    const local=practiceData && localWorkshop.includes(state.content) && !state.time.limited && (connectionLost || !navigator.onLine);
    if (local) {
      localFrame(frame,url+'&offline=1',true).then(ok=>{
        if (!ok && frame.isConnected) goBack(true);
      }).catch(()=>{if (frame.isConnected) goBack(true);});
    } else frame.src=url;
    if (state.content==='numbers' && guideEnabled()) mathVoice.prepare(language);
    if (state.content==='numbers' || (practiceData && localWorkshop.includes(state.content))) frame.dataset.practiceQueue='true';
    frame.setAttribute('sandbox','allow-scripts allow-same-origin');
    frame.addEventListener('workshop-exit',()=>input('home'),{once:true});
    frame.addEventListener('load',()=>{
      if (alertNow || state?.pause) frame.contentWindow.postMessage({type:'routine',paused:true},location.origin);
      if (state.content==='write' && state.talk?.writing) {
        frame.contentWindow.postMessage({type:'write-word',word:state.talk.writing},location.origin);
      }
    });
    const receive=event=>{
      if (event.source!==frame.contentWindow || event.origin!==location.origin) return;
      if (state?.pause) return;
      if (event.data.type==='write-stop' && state.content==='write') speak();
      else if (event.data.type==='write-voice' && state.content==='write' && !alertNow) {
        const {text, id} = event.data.word || {};
        if (!Number.isSafeInteger(id) || typeof text !== 'string' || !/^[\p{L}]{1,24}$/u.test(text)) return;
        speak(text, () => {
          if (frame.isConnected && !state.pause) frame.contentWindow?.postMessage({type:'write-spoken',id},location.origin);
        });
      } else if (event.data.type==='speak' && !alertNow) speak(event.data.word);
      else if (event.data.type==='answer' && state.content==='numbers' && !alertNow) {
        const {praise, result}=event.data.word;
        speak(praise,()=>{
          if (!frame.isConnected || state.pause) return;
          speak(result,()=>frame.contentWindow?.postMessage({type:'answer-done'},location.origin));
        });
      } else if (event.data.type==='activity') activity=true;
      else if (event.data.type==='practice' && ['numbers','write'].includes(state.content)) {
        const {key,label,value}=event.data.word;
        if (practiceData) practiceData.e[key]=Math.max(value,practiceData.e[key]||0);
        input('practice',value,{label:key,sequence:label});
      } else if (event.data.type==='paint' && state.content==='paint') {
        const {drawing_id,label,preview,done}=event.data.word;
        input('paint-preview',done,{label,sequence:drawing_id,image:preview});
      }
    };
    window.addEventListener('message',receive);
    stopFilm=()=>{
      window.removeEventListener('message',receive);
      if (writing) speak();
    };
    panel.back=()=>frame.contentWindow.postMessage({type:'back'},location.origin);
    panel.append(frame);
    return panel;
  }
  async function dataUrl(response) {
    const bytes=new Uint8Array(await response.arrayBuffer());
    let binary='';
    for (let i=0;i<bytes.length;i+=8192) {
      binary+=String.fromCharCode(...bytes.subarray(i,i+8192));
    }
    return 'data:'+response.headers.get('content-type')+';base64,'+btoa(binary);
  }

  // WebKit can block even cached iframe requests during a network interruption.
  async function localFrame(frame,url,workshop=false) {
    if (!window.caches) return false;
    let saved=await caches.match(url);
    // A language change can arrive before the worker has cached the new game pages.
    if (!saved && !workshop) {
      saved=await caches.match(url.replace(/lang=(es|en)$/, 'lang='+(language==='en'?'es':'en')));
    }
    if (!saved) return false;
    const doc=new DOMParser().parseFromString(await saved.text(),'text/html');
    doc.documentElement.lang=language;
    doc.title=frame.title+' · Mochi';
    if (workshop) {
      if (!doc.getElementById('m') || !practiceData || doc.body.dataset.csrf!=='') return false;
      doc.body.dataset.entry=state.content;
      doc.body.dataset.profile=JSON.stringify({...practiceData,name:state.display_name,volume:state.settings.volume,projects:[]});
      doc.body.dataset.art=artPath('wave');
    } else {
      if (doc.body.dataset.game!==state.content || !doc.getElementById('c')) return false;
      doc.getElementById('c').setAttribute('aria-label',frame.title);
    }
    const file=async path=>{
      const asset=new URL(path,location.href);
      if (asset.origin!==location.origin || !asset.pathname.startsWith(base+'mochi/')) throw Error();
      const response=await caches.match(asset.href);
      if (!response) throw Error();
      return response;
    };
    const css=doc.querySelector('link[rel=stylesheet]');
    const style=doc.createElement('style');
    const font=await dataUrl(await file(base+'mochi/fredoka.woff2'));
    style.textContent=(await (await file(css.getAttribute('href'))).text()).replace('fredoka.woff2',font);
    css.replaceWith(style);
    const nonce=document.querySelector('script[nonce]')?.nonce;
    if (!nonce) return false;
    for (const script of doc.querySelectorAll('script[src]')) {
      const path=script.getAttribute('src');
      script.remove();
      if (new URL(path,location.href).pathname===base+'mochi/listen.js') continue;
      const source=await (await file(path)).text();
      if (/<\/script/i.test(source)) return false;
      const cached=doc.createElement('script');
      cached.setAttribute('nonce',nonce);
      cached.textContent=source;
      doc.body.append(cached);
    }
    doc.body.dataset.art=await dataUrl(await file(doc.body.dataset.art));
    if (frame.isConnected) frame.srcdoc='<!doctype html>'+doc.documentElement.outerHTML;
    return true;
  }

  function levelGame(game,demo=false) {
    if (game==='pandilla' && !demo && guideEnabled()) mathVoice.prepare(language);
    const panel=node('section','level-game');
    const loader=stage.querySelector('.child-shelf ~ .game-loading') || gameLoader();
    const frame=node('iframe');
    frame.title=t(...window.MochiGames.games[game].title);
    const url=base+'mochi-play?solo=1&game='+game+'&lang='+language+(demo?'&demo=1':'');
    const local=child && !demo && (connectionLost || !navigator.onLine);
    if (!local) frame.src=url;
    frame.setAttribute('allow',demo?'microphone none':'microphone self');
    frame.setAttribute('sandbox','allow-scripts allow-same-origin');
    frame.inert=true;
    frame.addEventListener('load',()=>{
      if (local && !frame.srcdoc && !frame.hasAttribute('src')) return;
      if (!frame.contentDocument?.getElementById('c')) fail();
    });
    if (local) {
      localFrame(frame,url).catch(()=>false).then(loaded=>{
        if (!loaded && frame.isConnected) frame.src=url;
      });
    }
    panel.append(frame,loader);
    loader.advance(10);
    const send=message=>frame.contentWindow?.postMessage(message,location.origin);
    let timer=setTimeout(fail,15000);
    // A slow score upload must never delay a family lock. This read is scoped
    // to the current child and does not change the game or its revision.
    let checkingPause = false;
    const pausePoll = child && !demo ? setInterval(async () => {
      if (checkingPause || document.hidden || !navigator.onLine || state?.pause || !frame.isConnected) return;
      checkingPause = true;
      const controller = new AbortController();
      const timeout = setTimeout(() => controller.abort(), 3500);
      try {
        const response = await fetch(base+'api/mochi/play?role=solo&pause=1', {
          cache:'no-store', credentials:'same-origin', signal:controller.signal
        });
        if (!response.ok) return;
        const {pause} = await response.json();
        if (pause && frame.isConnected && !state?.pause) {
          state.pause = pause;
          checkPause();
          saveSnapshot();
          if (!pending) request();
        }
      } catch {
        // The regular player poll also checks for a lock after reconnecting.
      } finally {
        clearTimeout(timeout);
        checkingPause = false;
      }
    }, 1200) : null;
    function cleanup() {
      clearInterval(pausePoll);
      clearTimeout(timer);
      loader.cancel();
      window.removeEventListener('message',receive);
    }
    function fail() {
      cleanup();
      frame.remove();
      const retry=button(t('Reintentar','Try again'),()=>{
        if (demo) demoTour();
        else render(true);
      });
      const back=button(t('Volver','Back'),goBack);
      const error=node('div','game-loading');
      if (child && (connectionLost || !navigator.onLine)) {
        error.append(artwork('wave'),node('strong','',t('¿Elegimos otro juego?','Let’s pick another game.')),back);
      } else {
        error.append(artwork('wave'),node('strong','',t('No pudimos abrir el juego.','We couldn’t open the game.')),retry,back);
      }
      panel.replaceChildren(error);
      retry.focus({preventScroll:true});
    }
    function receive(event) {
      if (event.origin!==location.origin || event.source!==frame.contentWindow) return;
      const {type,level,stars,falls,percent}=event.data;
      if (type==='ready') {
        loader.advance(20);
        if (alertNow || state?.pause) frame.inert=true;
        send({type:'init',demo,progress:demo?{n:1,e:{},f:{}}:state.game_map,
          settings:demo?{volume:65,calm:false}:state.settings,
          place:demo?null:gamePlace,voice:!demo && state.settings.microphone && (state.can_listen || ['brinca','fila','blocks','color-balloons','tubos','autobuses','vuelta','neon','aventura','encierra','arcoiris','flight','fruit','buddies','pandilla','memoria','lengua'].includes(game))});
      } else if (type==='loading' && Number.isInteger(percent) && percent>0 && percent<100) {
        loader.advance(percent);
      } else if (type==='loaded') {
        if (alertNow || state?.pause) send({type:'routine',paused:true,family:!!state?.pause});
        clearTimeout(timer);
        loader.onComplete=()=>{
          timer=setTimeout(()=>{
            loader.remove();
            frame.inert=false;
            if (!state?.pause) {
              frame.focus({preventScroll:true});
              send({type:'focus'});
            }
          },150);
        };
        loader.advance(100);
      } else if (type==='place' && !demo) {
        gamePlace={game,level,language,screen:event.data.screen,result:event.data.result};
        savePlace();
      } else if (type==='friend-save' && !demo) {
        const {action,choice,record,flag}=event.data;
        input('friend-'+action,stars,{label:String(level),sequence:[choice,record,flag,...(event.data.details||[])].join(':')});
      } else if (type==='crew-gate' && !demo && game==='pandilla') {
        input('crew-gate',Number(event.data.correct),{label:event.data.operation});
      } else if (type==='speak' && !state?.pause && !demo && !alertNow) speak(event.data.word);
      else if (type==='map-exit' && !demo) input('map-exit');
      else if (type==='activity') activity=true;
      else if (type==='load-error') fail();
      else if (type==='back') goBack(true);
      else if (demo && type==='result') {
        fetch(base+'?home_event=finished&lang='+language,{
          method:'POST',headers:{'X-Mochi-Home':'1'},keepalive:true,redirect:'manual'
        }).catch(()=>{});
      } else if (!demo && type==='start') input('map-start',0,{label:String(level)});
      else if (!demo && type==='result') input('map-result',stars,{label:String(level),sequence:String(falls)});
    }
    window.addEventListener('message',receive);
    panel.back=()=>send({type:'back'});
    panel.savedLocally=(level,stars)=>send({type:'sync',saved:true,localResult:{level,stars}});
    panel.sync=key=>send({type:'sync',progress:state.game_map,saved:key==='map-result',action:key,expiring:state.time.grace});
    stopArcade=cleanup;
    return panel;
  }

  function demoTour() {
    language=new URLSearchParams(location.search).get('lang')==='en'?'en':'es';
    sound=true;
    document.documentElement.lang=language;
    player.classList.add('tour','guided');
    stopArcade?.();
    stopArcade=null;
    const ui={
      base,button,node,artwork,language,t,guided:true,settings:{volume:65,calm:false,microphone:false},name:'Mochi',
      step:'M1',speak,progress:()=>{},canListen:false,award:0,finish:finishScreen,replay:demoTour,
      report:()=>{},stop:fn=>{stopArcade=fn;},leave:goBack
    };
    setBack(!!shelf);
    el('sound-toggle').hidden=true;
    el('adult-access').hidden=true;
    if (tourStep) {
      if (shelf==='games') stage.replaceChildren(levelGame('cars',true));
      else if (shelf==='videos') stage.replaceChildren(window.MochiWeekly.play(video,ui));
      else if (shelf==='stories') {
        const book=JSON.parse(el('sample-book').content.textContent);
        stage.replaceChildren(window.MochiBooks.play(book,ui));
      } else stage.replaceChildren(window.MochiStudio.play('letters',ui));
      revealControls();
      return;
    }
    const panel=node('section','child-home tour-home');
    const grid=node('div','child-tiles');
    panel.append(title('Mochi'));
    for (const key of ['videos','games','stories','studio']) {
      const label=t(...categories[key]);
      const tile=button(label,()=>{shelf=key;tourStep=1;demoTour();},'tile tile-'+key);
      const picture=artwork(categories[key][2]);
      picture.className='tile-art';
      tile.prepend(picture);
      grid.append(tile);
    }
    const signup=node('a','primary',t('Crear cuenta gratis','Create a free account'));
    signup.href=base+'signup?lang='+language;
    const login=node('a','',t('Iniciar sesión','Sign in'));
    login.href=base+'login?lang='+language;
    const actions=node('div','tour-actions');
    actions.append(signup,login);
    panel.append(grid,actions);
    stage.replaceChildren(panel);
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
  const categories = {
    videos: ['Videos','Videos','videos','Videos de la semana',"This week's videos"],
    games: ['Aventuras','Adventures','cars','¿A qué jugamos?','What should we play?'],
    stories: ['Cuentacuentos','Story Time','stories','¿Qué cuento leemos hoy?','Which story should we read today?'],
    studio: ['Mi taller','My Studio','studio','¿Qué creamos hoy?','What should we make today?'],
  };
  const artPath = key => base+'mochi/art/'+key+(['fruit','buddies','pandilla','memoria','lengua'].includes(key)?'.png':'.webp')+(key==='arcoiris'?'?v=think-4':'');
  const artwork = key => {
    const image = node('img');
    image.alt = '';
    const path=artPath(key);
    if (child && !navigator.onLine && window.caches) {
      caches.match(path).then(async saved=>{
        if (!saved) return;
        image.src=await dataUrl(saved);
      }).catch(()=>{});
    } else image.src=path;
    return image;
  };
  async function preparePlayer() {
    if (!navigator.serviceWorker || !window.isSecureContext) return;
    if (matchMedia('(display-mode: fullscreen), (display-mode: standalone)').matches || navigator.standalone) return;
    try {
      const registration = await navigator.serviceWorker.register(base+'mochi-play?worker=1', {
        scope:base+'mochi-play', updateViaCache:'none'
      });
      const ready=await navigator.serviceWorker.ready;
      const files=[...document.querySelectorAll('script[src],link[rel=stylesheet]')].map(el=>el.src||el.href);
      const icons=[state.avatar,'wave','sleep',...Object.values(categories).map(item=>item[2]),
        ...Object.values(window.MochiGames.games).map(item=>item.art),...Object.values(window.MochiStudio.items).map(item=>item[2])];
      for (const word of state.talk?.words||[]) icons.push(word.art,...(word.choices||[]));
      for (const icon of new Set(icons.filter(Boolean))) files.push(artPath(icon));
      for (const book of library) {
        if (book.pages[0]?.art) files.push(artPath(book.pages[0].art));
      }
      (registration.active||ready.active)?.postMessage({type:'prepare',lang:language,files});
    } catch {
      // A WebView can disable workers. Keep the running activity and its pending turns in memory.
    }
  }

  // Store only the current tab's progress, built-in books and public assets.
  function saveSnapshot() {
    if (!child || leaving || !state?.drawing_scope) return;
    try {
      if (state.status!=='ACTIVE' || state.time.limited) {
        practiceData=null;
        sessionStorage.removeItem(snapshotKey);
        return;
      }
      const {drawing_scope,display_name,avatar,language,settings,time,progress,map_progress,open_books}=state;
      const saved={path:state.path,talk:state.talk,pause:state.pause,routines:state.routines,drawing_scope,display_name,avatar,language,settings,time,progress,map_progress,open_books,
        maps:gameMaps,books:library,practice:practiceData,phase:'HOME',status:'ACTIVE',episodes:[],family_videos:[],album:[]};
      if (state.phase==='STUDIO' && localWorkshop.includes(state.content)) {
        Object.assign(saved,{phase:'STUDIO',content:state.content});
      }
      if (state.phase==='ARCADE') Object.assign(saved,{phase:'ARCADE',content:state.content,game_map:state.game_map});
      if (state.phase==='BOOK' && library.some(book=>book.id===state.content)) {
        Object.assign(saved,{phase:'BOOK',content:state.content,book:state.book});
      }
      sessionStorage.setItem(snapshotKey,JSON.stringify(saved));
    } catch {}
  }

  function restoreSnapshot() {
    try {
      const saved=JSON.parse(sessionStorage.getItem(snapshotKey));
      if (!saved?.drawing_scope || saved.time?.limited || saved.status!=='ACTIVE') return;
      state=saved;
      gameMaps=saved.maps;
      practiceData=saved.practice;
      library=saved.books;
      language=saved.language;
      restoreTurns();
      restorePlace();
      render(true);
      checkPause();
      checkAlerts();
    } catch {}
  }

  function forgetSnapshot() {
    leaving=true;
    clearTimeout(pollTimer);
    try { sessionStorage.removeItem(snapshotKey); } catch {}
  }

  let talkSession=null, sendingWords=false;
  const pendingWords=()=> 'mochi:words:'+state.talk.scope;
  function wordQueue() {
    try {return JSON.parse(localStorage.getItem(pendingWords())||'[]');}
    catch {return [];}
  }
  function storeWords(entries) {
    try {
      if (entries.length) localStorage.setItem(pendingWords(),JSON.stringify(entries));
      else localStorage.removeItem(pendingWords());
    } catch {}
  }
  async function syncWords() {
    if (!state?.talk || !navigator.onLine || !csrf || sendingWords) return;
    const scope=state.talk.scope;
    const words=wordQueue();
    if (!words.length) return;
    sendingWords=true;
    try {
      for (const word of words) {
        const result=await fetch(base+'api/mochi/play',{method:'POST',cache:'no-store',
          body:new URLSearchParams({action:'talk-practice',csrf,...word})});
        if (!result.ok || !(await result.json()).ok || state?.talk?.scope!==scope) return;
        storeWords(wordQueue().filter(item=>item.day!==word.day || item.word!==word.word));
      }
      if (!pending && !queued.length && !talkSession) request();
    } catch {} finally {sendingWords=false;}
  }
  function refreshWords() {
    if (!state?.talk) return;
    const entries=wordQueue();
    for (const word of state.talk.words) {
      if (entries.some(item=>item.result==='heard' && item.day===state.talk.day && item.word===word.word)) word.done=true;
    }
    state.talk.complete=state.talk.words.every(w=>w.done);
    syncWords();
  }
  const talkFirst=()=>state?.talk?.first && !state.talk.complete;
  function openTalk(required=false) {
    if (talkSession || !state?.talk) return;
    if (!required) pauseActivity(true);
    const plan=state.talk;
    const speechLanguage=language;
    talkSession=window.MochiTalkTime.open({
      plan,language,t,artwork,speak,base,required,microphone:state.settings.microphone,
      complete(word,result,seconds) {
        const event={word,day:plan.day,language:speechLanguage,result,seconds};
        storeWords([...wordQueue(),event]);
        refreshWords();
        saveSnapshot();
      },
      close() {
        talkSession=null;
        if (required) {
          endAlert();
          if (state.phase==='HOME' && !shelf && !alertNow) render();
        } else {
          pauseActivity(false);
          if (state.phase==='HOME') render();
          checkAlerts(true);
        }
        if (!pending && !queued.length) request();
      },
    });
  }
  let familyPause = null;
  function checkPause() {
    if (!child || !state) return;
    const item = state.pause;
    if (item?.id === familyPause?.id) {
      familyPause?.update(item);
      return;
    }
    const hadPause = !!familyPause;
    familyPause?.close();
    familyPause = null;
    if (!item) {
      player.inert = false;
      requestAnimationFrame(fitScreen);
      pauseActivity(false, true);
      checkAlerts(true);
      return;
    }
    if (!hadPause) {
      talkSession?.exit();
      for (const dialog of player.querySelectorAll('dialog[open]')) dialog.close();
      document.querySelector('.path-dialog')?.close();
      if (alertNow) {
        document.querySelector('.ru')?.remove();
        alertNow = null;
        bedtimeStories = false;
      }
      pauseActivity(true, true);
      player.inert = true;
    }
    familyPause = window.MochiPause.show({item, language, settings:state.settings, base, artwork, speak, csrf});
  }
  let alertNow=null, waitingAlert=null, bedtimeStories=false, resumeVideo=null;
  const alertStore=()=> 'mochi:routines:'+state.drawing_scope;
  function alertHistory() {
    try {return JSON.parse(localStorage.getItem(alertStore()))||{seen:[]};}
    catch {return {seen:[]};}
  }
  function rememberAlerts(history) {
    try {localStorage.setItem(alertStore(),JSON.stringify(history));} catch {}
  }
  function pauseActivity(paused, family = false) {
    if (paused) {
      window.MochiVoice.stop();
      speak();
      const video=stage.querySelector('video');
      resumeVideo=video && !video.paused ? video:null;
      resumeVideo?.pause();
      if (state.phase==='BOOK') window.MochiBooks.checkpoint?.();
    } else {
      if (resumeVideo?.isConnected) resumeVideo.play().catch(()=>{});
      resumeVideo=null;
    }
    stage.firstElementChild?.suspend?.(paused);
    stage.querySelector('iframe')?.contentWindow?.postMessage({type:'routine',paused,family},location.origin);
  }
  function endAlert(done=true) {
    const active=alertNow;
    if (!active) return;
    const history=alertHistory();
    if (done) history.seen=[...history.seen,active.key].slice(-100);
    delete history.active;
    rememberAlerts(history);
    document.querySelector('.ru')?.remove();
    alertNow=null;
    speak();
    if (active.item.k==='dor') {
      bedtimeStories=false;
      if (state.phase==='HOME' && stage.querySelector('.child-shelf.stories')) {shelf='';render();}
    }
    pauseActivity(false);
    checkAlerts(true);
    if (!pending && !queued.length) request();
  }
  function showAlert() {
    const active=alertNow;
    const item=active.item;
    window.MochiRoutines.show(item,language,artPath('wave'),speak,button=>{
      if (button==='hablar') {
        openTalk(true);
        return;
      }
      if (button==='cuentos') {
        bedtimeStories=true;
        shelf='stories';
        page=0;
        if (state.phase==='HOME') render(true);
        else if (state.phase!=='BOOK') input('home');
        else pauseActivity(false);
        return;
      }
      if (!item.c) return endAlert();
      const dialog=node('dialog','ru');
      dialog.style.background='#DCEBE1';
      const form=node('form');
      const password=node('input');
      password.type='password';
      password.autocomplete='current-password';
      password.required=true;
      password.setAttribute('aria-label',t('Contraseña del adulto','Grown-up password'));
      const error=node('p');
      const submit=node('button','g v',t('Continuar','Continue'));
      submit.type='submit';
      form.append(node('h2','',password.getAttribute('aria-label')),password,error,submit);
      form.onsubmit=async event=>{
        event.preventDefault();
        submit.disabled=true;
        try {
          const response=await fetch(base+'api/mochi/play',{method:'POST',cache:'no-store',
            body:new URLSearchParams({action:'routine-auth',csrf,password:password.value})});
          if (alertNow!==active) return;
          if (response.ok && (await response.json()).ok) return endAlert();
          error.textContent=response.status===429?t('Intenta de nuevo en 10 minutos.','Try again in 10 minutes.'):t('Revisa la contraseña.','Check the password.');
        } catch {error.textContent=t('Inténtalo de nuevo en un momento.','Please try again shortly.');}
        password.value='';
        submit.disabled=false;
      };
      dialog.append(form);
      dialog.oncancel=event=>event.preventDefault();
      document.body.append(dialog);
      dialog.showModal();
    });
  }
  function checkAlerts(boundary=false) {
    if (state?.pause || !child || !state?.drawing_scope || state.status!=='ACTIVE' || document.hidden) return;
    const now=new Date();
    if (talkSession && !alertNow) return;
    if (alertNow) {
      const current=state.routines?.[alertNow.id];
      if (!current?.on || !current.h.includes(alertNow.hour) || (current.k==='dor' && now>=alertNow.wake)) {
        if (talkSession) talkSession.exit();
        else endAlert(false);
      } else if (bedtimeStories && !current.cuentos) {
        bedtimeStories=false;
        pauseActivity(true);
        showAlert();
      }
      return;
    }
    if (el('parent-check').open || el('learning-break').open) return;
    const history=alertHistory();
    const items=window.MochiRoutines.due(state.routines,now,history.seen,history.active);
    const next=items.find(r=>r.key===history.active)||items[0];
    if (!next) {waitingAlert=null;return;}
    if (next.item.k==='hab' && state.talk?.complete) {
      history.seen.push(next.key);rememberAlerts(history);checkAlerts(boundary);return;
    }
    const busy=state.phase==='BOOK' || state.phase==='VIDEO' ||
      (state.phase==='STUDIO' && (state.content==='dj' || stage.querySelector('iframe')?.contentDocument?.querySelector('canvas'))) ||
      (state.phase==='ARCADE' && gamePlace?.screen==='level');
    if (!boundary && busy && history.active!==next.key) {
      if (waitingAlert?.key!==next.key) waitingAlert={key:next.key,at:Date.now()};
      if (Date.now()-waitingAlert.at<180000) return;
    }
    waitingAlert=null;
    document.querySelector('.path-dialog')?.close();
    alertNow=next;
    history.active=next.key;
    rememberAlerts(history);
    pauseActivity(true);
    showAlert();
    if (!pending && !queued.length) request();
  }
  let page = 0;
  const smallShelf=matchMedia('(max-width:550px) and (orientation:portrait)');
  smallShelf.addEventListener('change',event=>{
    if (!child || state?.phase!=='HOME' || shelf!=='stories') return;
    page=Math.floor(page*(event.matches?6:4)/(event.matches?4:6));
    render();
  });
  const hello = () => t('¡Hola, ', 'Hi, ') + state.display_name + '!';
  function greetChild() {
    if (speakingGreeting || !guideEnabled() || document.hidden) return;
    const phrases = [
      hello(),
      t('¡Qué alegría verte! ¿Jugamos?', 'I’m so happy to see you! Want to play?'),
      t('¡Elige una de las tarjetas de abajo y juguemos juntos!', 'Pick a card below and let’s play together!'),
    ];
    if (greetingStep >= phrases.length) return;
    speak(phrases[greetingStep], spoken => {
      if (spoken) greetingStep++;
    }, {greeting:true});
  }

  function pathButton() {
    const path=state.path;
    const label=path.finished?t('Ver mi diploma','See my diploma'):
      path.mode?t('Continuar','Continue'):
      path.placement?t('¡Vamos a descubrir tu mundo!','Let’s find your world!'):
      path.review?t('¡Tu gran repaso!','Your big review!'):path.worlds[path.level-1];
    const entry=button(label,()=>{
      if (!navigator.onLine || state?.pause || alertNow || talkSession || !csrf) return;
      window.MochiPath.open({base,node,button,t,artwork,speak,name:state.display_name,
        volume:()=>state.settings.volume/100,csrf:()=>csrf,path:()=>state.path,
        update:next=>{
          state.path=next;
          stage.querySelector('.path-entry')?.replaceWith(pathButton());
          saveSnapshot();
        }});
    },'path-entry');
    entry.prepend(window.MochiPath.worlds(path.worlds,path.level,path.finished));
    entry.disabled=!navigator.onLine || !csrf;
    return entry;
  }

  function childHome() {
    const panel = node('section','child-home');
    greetingStep = 0;
    const name = button('', greetChild,'child-name');
    name.id = 'title';
    name.setAttribute('aria-label',hello());
    const letters=node('span','letters');
    for (const [i,letter] of Array.from(state.display_name).entries()) {
      const part=node('span','letter',letter);
      part.style.setProperty('--n',i);
      letters.append(part);
    }
    const avatar = artwork(state.avatar || 'wave');
    avatar.className = 'waving';
    name.append(letters,avatar);
    const grid=node('div','child-tiles');
    for (const [key,labels] of Object.entries(categories)) {
      const label=t(...labels);
      const card=button(label,()=>{
        if (key==='games' && talkFirst()) {openTalk();return;}
        if (state.time.modules[key].seconds===0) {
          input('rest',0,{label:key});
          return;
        }
        shelf=key;
        page=0;
        speak(label);
        render(true);
      },'tile tile-'+key);
      const art=artwork(labels[2]);
      art.className='tile-art';
      const sun=node('span','tile-sun');
      sun.append(node('span'));
      card.dataset.module=key;
      const sleepy=artwork('sleep');
      sleepy.className='tile-asleep';
      card.prepend(art,sun,sleepy);
      grid.append(card);
    }
    panel.prepend(name,grid);
    if (state.path && !state.time.bedtime) panel.insertBefore(pathButton(),grid);
    if (state.talk) {
      const bar=button('',()=>openTalk(),'talk-bar');
      const label=node('span','',t('Hora de hablar','Talk Time'));
      label.append(window.MochiTalkTime.dots(state.talk.words));
      bar.innerHTML=window.MochiIcons.hab;
      bar.append(label);
      panel.insertBefore(bar,grid);
    }
    if (state.settings.both) {
      const toggle=button(t('English','Español'),()=>input('switch-language'),'language-switch');
      toggle.lang=t('en','es');
      panel.prepend(toggle);
    }
    return panel;
  }

  function pageButtons(current,total,go) {
    const nav=node('div','shelf-nav');
    for (const [step,label] of [[-1,t('Volver','Back')],[1,t('Ver más','See more')]]) {
      if (current+step<0 || current+step>=total) continue;
      const control=button(label,()=>go(current+step));
      control.dataset.direction=step<0?'previous':'next';
      control.setAttribute('aria-label',label);
      nav.append(control);
    }
    return nav;
  }

  function childShelf() {
    const panel=node('section','child-shelf '+shelf);
    const grid=node('div','circles');
    panel.append(title(t(...categories[shelf].slice(3))),grid);
    const cards=[];
    const add = (key,label,art) => {
      const value=Number(state.map_progress?.[key]?.percent??state.progress?.[key]??0);
      const card=button(label,()=>{
        if ((connectionLost || !navigator.onLine) && !state.time.limited &&
            (shelf==='videos' || key==='science' || (shelf==='stories' && !library.some(book=>book.id===key)))) {
          shelf='games';
          render(true);
          speak(t(...categories.games.slice(3)));
          return;
        }
        lastActivity=key;
        progressMark=0;
        if (shelf==='games' && window.MochiGames.games[key]) stage.append(gameLoader());
        if (!['stories','videos'].includes(shelf) && key!=='dj') speak(label);
        input(key);
      },'circle-card');
      const ring=node('span','ring');
      ring.style.setProperty('--progress',value+'%');
      ring.append(art);
      const map=state.map_progress?.[key];
      if (map?.stars) {
        const star=node('span','star earned');
        const stars=map.stars+' '+(map.stars===1?t('estrella','star'):t('estrellas','stars'));
        star.setAttribute('aria-label',stars);
        const count=node('span','star-count');
        count.dataset.count=String(map.stars);
        if (map.stars>=1000) {
          const compact=Number((map.stars/1000).toFixed(1));
          count.dataset.count=compact+t(' mil','k');
          count.classList.add('compact');
        }
        ring.append(star,count);
        const levels=map.total?map.levels+'/'+map.total+' '+t('niveles','levels'):t('Nivel ','Level ')+(map.levels+1);
        card.setAttribute('aria-label',label+' · '+levels+' · '+stars);
      } else if (value>=100) ring.append(node('span','star'));
      if (key===lastActivity) card.classList.add('just-played');
      if (key==='day-'+state.suggestion) card.classList.add('today');
      card.prepend(ring);
      cards.push(card);
      return card;
    };
    if (shelf==='studio') {
      for (const [key,item] of Object.entries(window.MochiStudio.items)) add(key,t(item[0],item[1]),artwork(item[2]));
      if (cards.length===5) {
        grid.append(...cards);
        return panel;
      }
    } else if (shelf==='stories') {
      panel.classList.add('book-shelf');
      grid.classList.add('wood-shelf');
      for (const book of state.books) {
        const first=book.pages[0];
        const art=artwork(first.art||'drawn');
        if(first.file) art.src=base+'mochi-play?media='+first.file;
        const card=add(book.id,t(...book.title),art);
        const marked=state.open_books.includes(book.id);
        card.disabled=!!state.time.resume_only && !marked;
        window.MochiBooks.cover(card,book,marked,node);
      }
      let next=state.books.findIndex(book=>state.open_books.includes(book.id));
      if (next<0 && !state.time.resume_only) next=state.books.findIndex(book=>state.progress[book.id]!==100);
      if (next>=0) cards[next].classList.add('today');
    } else if (shelf==='games') {
      const games=Object.entries(window.MochiGames.games);
      games.sort(([a],[b])=>(state.map_progress?.[b]?.recent||0)-(state.map_progress?.[a]?.recent||0));
      for (const [key,game] of games) {
        const card=add(key,t(...game.title),artwork(game.art));
        card.dataset.game=key;
        if (game.moreLevels) card.querySelector('.ring').append(node('span','game-more',t('Más niveles','More levels')));
        if (key==='neon') card.querySelector('.ring').append(node('span','game-more',t('Sin fin','Endless')));
        if (['blocks','color-balloons'].includes(key) || (game.isNew && !state.map_progress?.[key]?.played)) {
          card.querySelector('.ring').append(node('span','game-new',t('¡Nuevo!','New!')));
        }
        if (game.tip) {
          const tip=t(...game.tip);
          card.append(node('small','game-tip',tip));
          card.setAttribute('aria-label',(card.getAttribute('aria-label') || t(...game.title))+' · '+tip);
        }
      }
      grid.append(...cards);
      return panel;
    } else {
      panel.firstChild.textContent=t('Mis videos','My videos');
      const family=state.family_videos||[];
      const active=state.episodes;
      grid.remove();
      const addGroup=(items,heading,isFamily)=>{
        if (!items.length) return;
        const group=node('div','circles '+(isFamily?'family-circles':'mochi-circles'));
        panel.append(node('h2','video-heading',heading),group);
        for (const episode of items) {
          const art=artwork(episode.art?.[0]||'videos');
          if (isFamily) art.src=base+'mochi-play?family_video='+episode.id+'&part=cover';
          const card=add(episode.id,t(...episode.title),art);
          if (episode.language) {
            card.lang=episode.language;
            card.classList.add('speech-video');
            card.append(node('span','speech-language',episode.language==='es'?'Español':'English'));
          }
          card.dataset.video=episode.id;
          if (isFamily) card.firstChild.append(node('span','family-heart','♥'));
          if (episode.resume) card.classList.add('resume');
          if (episode.pinned) card.classList.add('today');
          group.append(card);
        }
      };
      addGroup(family,t('De mi familia','From my family'),true);
      addGroup(active,t('De Mochi','From Mochi'),false);
      const next=active.find(item=>state.progress[item.id]!==100);
      if (next && !panel.querySelector('.today')) panel.querySelector('[data-video="'+next.id+'"]').classList.add('today');
      if (!cards.length) {
        const empty=node('div','empty-videos');
        if (connectionLost || !navigator.onLine) {
          empty.append(artwork('wave'),title(t(...categories.games.slice(3))),button(t(...categories.games),()=>{
            shelf='games';
            render(true);
          }));
        } else {
          empty.append(artwork('videos'),node('h2','',t('Aquí van a estar tus videos.','Your videos will be here.')),
            node('p','',t('Pídele a mami o a papi que escoja el primero.','Ask mommy or daddy to pick the first one.')));
        }
        panel.append(empty);
      }
      return panel;
    }
    const compact=smallShelf.matches;
    const size=compact?4:6;
    page=Math.min(page,Math.floor((cards.length-1)/size));
    grid.append(...cards.slice(page*size,(page+1)*size));
    if (cards.length>size) {
      panel.append(pageButtons(page,Math.ceil(cards.length/size),next=>{
        page=next;
        render(true);
        window.scrollTo(0,0);
      }));
    }
    return panel;
  }

  function restScreen() {
    shelf='';
    const panel=node('section','results child-end');
    const message=t('¡Qué bien jugaste! Mochi va a descansar.','Great playing! Mochi is going to rest.');
    panel.append(artwork('sleep'),title(message));
    const actions=node('div','tour-actions');
    actions.append(button(t('Inicio','Home'),()=>{
      if (state.phase==='REST') input('home');
      else render(true);
    }));
    panel.append(actions);
    setBack(false);
    if (state.phase!=='REST') stage.replaceChildren(panel);
    speak(message);
    return panel;
  }

  function askAdult(action) {
    const dialog=el('parent-check');
    window.MochiVoice.stop();
    adultRequest=action;
    labelParentDialog();
    el('parent-form').reset();
    dialog.showModal();
    speak(el('parent-prompt').textContent);
  }

  function labelParentDialog() {
    el('parent-prompt').textContent=t('Para salir, un adulto debe escribir su contraseña.','To sign out, a grown-up needs to enter their password.');
    el('parent-cancel').textContent=t('Seguir en Mochi','Stay in Mochi');
    el('parent-submit').textContent=t('Cerrar sesión','Sign out');
    el('parent-error').textContent='';
  }

  function progress(percent) {
    if (pending || percent<=progressMark || (percent<100 && percent-progressMark<5)) return;
    progressMark=percent;
    request({action:'solo_input',key:'progress-'+state.content,percent,revision:state.revision,input_id:crypto.randomUUID()});
  }

  function childClock() {
    if (!child || !state?.time) return;
    const time=state.time;
    const pause=el('idle-pause');
    if (time.idle && !time.finished && !pause.open && !el('parent-check').open) {
      stage.querySelector('video')?.pause();
      const arcadePause=stage.querySelector('.arcade-header button[aria-pressed="false"]');
      arcadePause?.click();
      el('idle-resume').textContent='☀ '+t('Seguir jugando','Keep playing');
      pause.showModal();
    } else if ((!time.idle || time.finished) && pause.open) {
      pause.close();
    }
    const sun=el('sun');
    const rest=el('learning-break');
    if (rest && !rest.open && !alertNow && state.phase==='HOME' && time.break_due && !el('parent-check').open) {
      rest.querySelector('h2').textContent=t('¡Vamos a movernos un poquito!','Let’s move around a little!');
      rest.querySelector('button').textContent=t('¡Listo!','Done!');
      rest.showModal();
      speak(rest.querySelector('h2').textContent);
    }
    sun.hidden=time.duration===null || state.phase==='HOME' || state.phase==='REST';
    if (!sun.hidden) sun.style.setProperty('--light-left',time.seconds/Math.max(1,time.duration));
    for (const tile of stage.querySelectorAll('[data-module]')) {
      const clock=time.modules[tile.dataset.module];
      tile.classList.toggle('asleep',clock.seconds===0);
      tile.querySelector('.tile-sun').hidden=clock.duration===null;
      if (clock.duration!==null) tile.style.setProperty('--light-left',clock.seconds/Math.max(1,clock.duration));
    }
  }

  function home() {
    if (child) return shelf ? childShelf() : childHome();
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
    const labels = child ? '' : (intro ? book.dayTitle : t('Reto ', 'Challenge ') + book.number + ' / ' + book.total);
    panel.append(node('p','eyebrow',labels), progress, title(intro ? book.story : book.prompt));
    if (intro) panel.append(child ? artwork('story-'+book.day) : vocabulary(book.words));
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
        if (!child) option.prepend(emoji(choice.icon));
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
    if (guideEnabled() && (child || tour)) guide.prepare(language);
    document.title = t('Mochi · Juegos', 'Mochi · Play');
    player.style.setProperty('--light', Math.max(.65, Math.min(1, Number(state?.settings?.brightness ?? 80) / 80)));
    player.classList.toggle('still', Number(state?.settings?.motion ?? 80) < 30);
    const active = state?.status === 'ACTIVE' && !state?.time?.finished;
    if (child) {
      el('lock').setAttribute('aria-label',t('Cerrar sesión','Sign out'));
      if (el('parent-check').open) labelParentDialog();
      films = active && state.phase==='VIDEO';
      arcade = active && state.phase==='ARCADE' ? state.content : null;
      selectedFilm = films ? state.content : null;
      if (films) shelf='videos';
      if (state.phase==='STUDIO') shelf='studio';
      if (arcade || state.phase==='GAME' || state.phase==='CONTINUE') shelf='games';
      if (['BOOK','LESSON','DONE'].includes(state.phase)) shelf='stories';
      if (state?.time?.bedtime || bedtimeStories) shelf='stories';
      if (state?.time?.finished || state?.time?.expired || (state?.time?.limited && shelf && state.phase==='HOME' && state?.time?.modules?.[shelf]?.seconds===0 && !returnVoice)) shelf='';
    }
    if (!child && (!active || state.phase !== 'HOME')) { arcade = null; films = false; selectedFilm = null; }
    setBack(active && !(state.phase==='HOME' && !shelf && !catalog && !arcade && !films),child && state?.phase==='HOME' && !!shelf);
    el('brand-word').textContent = t('Juega','Play');
    if (!child) el('adult-access').textContent = t('Acceso de adultos','Adult login');
    if (!child) el('adult-access').hidden = !!state && state.status!=='ENDED' && !(state.phase==='HOME' && !films && !catalog && !arcade);
    el('sound-toggle').hidden = films || (!!state && (!active || state.settings?.volume === 0));
    el('sound-text').textContent = sound ? t('Silenciar', 'Mute') : t('Voz', 'Voice');
    el('reset').hidden = !active || !state.demo || state.phase !== 'HOME' || catalog || !!arcade || films;
    el('reset').textContent = t('Cambiar nivel', 'Change level');
    el('session').textContent = child || !active ? '' : (state.demo ? t('Prueba · ', 'Demo · ') : '')
      + t('Día ', 'Day ') + state.lesson.day + ' · ' + Math.ceil(state.seconds_remaining / 60) + ' min';
    const content = child && active && state.phase==='REST' ? restScreen()
      : child && active && state.phase==='STUDIO' && ['paint','write','science','numbers'].includes(state.content) ? workshop()
    : child && active && state.phase==='STUDIO' ? window.MochiStudio.play(state.content,{
      t,node,button,artwork,base,settings:state.settings,name:state.display_name,words:state.words,album:state.album,phrases:state.phrases,store:drawStore,templates:state.drawing_templates,
      pageButtons, setBack,expired:()=>state.time?.seconds===0,
      speak,report:input,leave:goBack,finish:finishScreen,replay:replayActivity,stop:fn=>{stopFilm=fn;}
    }) : child && active && state.phase==='BOOK' ? window.MochiBooks.play(state.book,{
      base,t,node,button,artwork,settings:state.settings,language,name:state.display_name,stop:fn=>{stopFilm=fn;},
      report:input,leave:goBack,finish:finishScreen,speak,expired:()=>state.time?.seconds===0,bedtime:state.time.bedtime,
      resume:state.progress['bookmark-'+state.book.id]||0,replay:()=>render(true)
    }) : films && child ? window.MochiWeekly.play(state.episode,{
      approved:true,wordIndex:state.word_index??0,
      t,node,button,artwork,base,settings:state.settings,step:state.step,name:state.display_name,language,
      progress,report:input,speak,guideEnabled,expired:()=>state.time?.seconds===0,leave:goBack,finish:finishScreen,replay:replayActivity,stop:fn=>{stopFilm=fn;}
    }) : films ? window.MochiVideos.show({
      base, node, button, title, t, settings: state.settings, current: selectedFilm, change: true,
      open: id => { if (child) input('home'); else { selectedFilm = id; render(true); } },
      progress: child ? progress : undefined,
      cleanup: fn => { stopFilm = fn; },
    }) : arcade && child && state.game_map ? levelGame(arcade) : arcade && child ? window.MochiGames.play(arcade, {
      t,node,button,artwork,base,settings:state.settings,challenge:state.challenge,flight:state.flight,best:state.car_best,roundFinished:state.round_finished,lastPoints:state.last_points,crashed:state.crashed,name:state.display_name,award:Number(state.awards?.[arcade]??0),
      canListen:state.can_listen && !state.voice_used, speak,
      voice:word=>new Promise(resolve=>speak(word,()=>window.MochiVoice.listen(state.settings.microphone).then(resolve))),
      report:input,leave:goBack,finish:finishScreen,next:()=>render(true),stop:fn=>{stopArcade=fn;},
    }) : arcade ? window.MochiArcade.play(arcade, {
      t, node, button, title, settings: state.settings,
      stop: cleanup => { stopArcade = cleanup; },
      progress: child ? progress : undefined,
    }) : !state ? demo() : !active || state.phase === 'DONE' ? summary()
      : state.phase === 'HOME' ? home() : state.phase === 'LESSON' ? lesson() : game();
    if (!content.matches('.level-game')) stage.querySelector('.game-loading')?.cancel();
    stage.replaceChildren(content);
    revealControls();
    if (child) {
      childClock();
      if (state.phase==='REST') setBack(false);
      else if (state.phase==='HOME' && !shelf && !returnVoice && !alertNow) {
        speak(t('¡Hola! ¡Qué alegría verte!', 'Hi! I’m so happy to see you!'));
      }
    }
    if (child) {
      if (state.phase!=='ARCADE') gamePlace=null;
      if (alertNow && !bedtimeStories && content.matches('.level-game')) content.querySelector('iframe')?.contentWindow?.postMessage({type:'routine',paused:true},location.origin);
      savePlace();
    }
    if (focus && !player.classList.contains('remote-active')) el('title')?.focus({preventScroll:true});
  }
  // A turn keeps its original ID until the server confirms it. Store only game controls and completed number activities.
  const turnPrefix = () => 'mochi:turn:' + state.drawing_scope + ':';
  let turnTime = 0;
  function saveTurn(turn) {
    try {
      localStorage.setItem(turnPrefix() + turn.input_id, JSON.stringify(turn));
      return true;
    } catch {
      return false;
    }
  }
  function removeTurn(turn) {
    try {
      localStorage.removeItem(turnPrefix() + turn.input_id);
    } catch {}
  }
  function restoreTurns() {
    if (!child || !state?.drawing_scope) return;
    try {
      const prefix = turnPrefix();
      const turns = [];
      for (let i = 0; i < localStorage.length; i++) {
        const key = localStorage.key(i);
        if (!key?.startsWith(prefix)) continue;
        const turn = JSON.parse(localStorage.getItem(key));
        if (turn?.action !== 'solo_input' || key !== prefix + turn.input_id) continue;
        const workshopTurn=localWorkshop.includes(turn.game) && ['practice','paint-preview','home'].includes(turn.key);
        const opening=turn.opening && (Object.hasOwn(window.MochiGames.games,turn.key) || localWorkshop.includes(turn.key));
        if (!opening && !workshopTurn && (!isGameAction(turn.key) || !Object.hasOwn(window.MochiGames.games,turn.game))) continue;
        turns.push(turn);
      }
      turns.sort((a, b) => a.time - b.time);
      queued.push(...turns);
      if (turns.length) turnTime = turns.at(-1).time;
    } catch {}
  }
  const isGameAction = key => /^(crew-gate$|friend-|map-|leap-|flight-|progress-|voice-|round-end$|home$)/.test(key);

  // Run supported activities locally while the original inputs wait for their server receipts.
  function playLocally(turn) {
    if (!child || !state || state.status!=='ACTIVE' || !turn) return;
    const key=turn.key;
    // Leaving a game is safe with a time limit. Starting one still requires the server.
    if (state.time.limited && !(key==='home' && state.phase==='ARCADE')) return;
    if (turn.opening && gameMaps[key] && state.phase==='HOME') {
      state={...state,phase:'ARCADE',content:key,game_map:gameMaps[key]};
    } else if (state.phase==='HOME' && library.some(book=>book.id===key)) {
      state={...state,phase:'BOOK',content:key,book:library.find(book=>book.id===key)};
    } else if ((key==='dj' || (practiceData && localWorkshop.includes(key))) && state.phase==='HOME') {
      state={...state,phase:'STUDIO',content:key};
    } else if (key==='home' && state.phase!=='HOME') {
      state={...state,phase:'HOME',content:null,game_map:null,book:null,episode:null};
    } else if (key==='bookmark' && state.phase==='BOOK') {
      state.progress['bookmark-'+state.content]=turn.percent;
      saveSnapshot();
      return;
    } else if (key==='book-complete' && state.phase==='BOOK') {
      delete state.progress['bookmark-'+state.content];
      state.progress[state.content]=100;
      saveSnapshot();
      return;
    } else {
      if (state.phase==='HOME' && stage.querySelector('.game-loading')) {
        stage.querySelector('.game-loading').cancel();
        stage.querySelector('.game-loading').remove();
      }
      return;
    }
    render(true);
    if (key==='home' && returnVoice) {
      speak(returnVoice);
      returnVoice='';
    }
  }

  function input(key,percent=0,extra={}) {
    if (!state || state.pause || (state.status !== 'ACTIVE' && key !== 'reset')) return;
    if (state.phase==='HOME' && !bedtimeStories && talkFirst() && Object.hasOwn(window.MochiGames.games,key)) {
      shelf='';
      render();
      openTalk();
      return;
    }
    if (bedtimeStories && state.phase==='HOME' && !state.books.some(b=>b.id===key) && key!=='home') return;
    const turn={action:'solo_input',key,percent,...extra,input_id:crypto.randomUUID()};
    const workshopTurn=state.phase==='STUDIO' && localWorkshop.includes(state.content)
      && ['practice','paint-preview','home'].includes(key);
    const opening=child && state.phase==='HOME' && (Object.hasOwn(window.MochiGames.games,key) || localWorkshop.includes(key));
    if (opening || (child && (workshopTurn || (state.phase==='ARCADE' && state.game_map && isGameAction(key))))) {
      if (opening) turn.opening=true;
      else turn.game=state.content;
      turn.time=turnTime=Math.max(Date.now(),turnTime+1);
      // Merge only turns still waiting in memory. An in-flight ID must never change its value.
      const last=queued.at(-1);
      if (key==='paint-preview' && last?.key===key && !last.percent && turn.sequence===last.sequence) {
        removeTurn(queued.pop());
      }
      if (last?.key==='friend-save' && last.game===turn.game && last.label===turn.label &&
          ['friend-save','friend-advance','friend-map'].includes(key) && last.percent+percent<=100) {
        const merged={...turn,input_id:last.input_id,time:last.time,percent:last.percent+percent};
        if (saveTurn(merged)) {
          queued[queued.length-1]=merged;
          return;
        }
      }
      if (saveTurn(turn) && key==='map-result' && !state.time.limited) {
        stage.querySelector('.level-game')?.savedLocally?.(Number(extra.label),percent);
      }
    }
    // Keep the exit behind the last score in the queue, but show the shelf on the first tap.
    const gameExit=key==='home' && turn.game && state.phase==='ARCADE';
    if (gameExit) playLocally(turn);
    if (child && (connectionLost || !navigator.onLine) && !state.time.limited) {
      // Rendering a book can immediately add a bookmark. Queue the opening first.
      if (opening || turn.game || ['home','bookmark','book-complete','dj','save-dj'].includes(key)
          || library.some(book=>book.id===key)) queued.push(turn);
      if (!gameExit) playLocally(turn);
      if (['map-result','bookmark','book-complete','home','practice'].includes(key)) checkAlerts(true);
      if (!pending && !pollTimer) request();
      return;
    }
    if (pending || retryInput || document.hidden || queued.length) {
      queued.push(turn);
      return;
    }
    request(turn);
  }
  function voiceFor(key) {
    if (!state || state.status !== 'ACTIVE') return '';
    if (state.phase==='HOME' && child) return '';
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
    if (child) {
      connectionLost=true;
      el('notice').replaceChildren();
      if (!state) restoreSnapshot();
      if (el('parent-check').open) {
        el('parent-error').textContent=t('Inténtalo de nuevo en un momento.','Please try again shortly.');
      }
      return;
    }
    const loading=stage.querySelector('.game-loading');
    loading?.cancel();
    loading?.remove();
    if (films) { films = false; selectedFilm = null; if (!child) render(true); }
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
  let retryInput=null;
  async function request(data = null) {
    if (leaving || pending || document.hidden) return;
    if (child && !navigator.onLine) {
      connectionLost=true;
      if (data?.action==='child_exit') showError();
      return;
    }
    clearTimeout(pollTimer);
    pollTimer=null;
    if (child && (!csrf || state?.pause)) data=null;
    else if (data?.action!=='child_exit') data=retryInput??data;
    if (child && data?.action==='solo_input') data.revision=state.revision;
    pending = true;
    const previous = state;
    const lockAtStart = previous?.pause?.id;
    const timeout = new AbortController();
    const timer = setTimeout(() => timeout.abort(), child ? 4000 : 8500);
    if (data && !data.game) {
      stage.setAttribute('aria-busy','true');
      stage.querySelectorAll('button:not(#home)').forEach(item => item.setAttribute('aria-disabled','true'));
    }
    try {
      const config = {credentials:'same-origin', cache:'no-store', signal:timeout.signal};
      if (data?.game && data.key!=='paint-preview') config.keepalive=true;
      const touch = activity;
      activity = false;
      const video = stage.querySelector('video');
      const position=video && !video.ended && Number.isFinite(video.currentTime) ? Math.floor(video.currentTime) : null;
      if (data) {
        if (data.action==='solo_input' && data.revision===undefined) data.revision=state.revision;
        if (position!==null) data.at=position;
        config.method = 'POST';
        config.body = new URLSearchParams({...data, csrf});
      }
      const playing = !!video && !video.paused && !video.ended;
      const response = await fetch(base + 'api/mochi/play' + (data ? '' : '?role=solo'+(child && (!state || !csrf || (connectionLost && !queued.length && !retryInput))?'&library=1':'')+(alertNow?'&routine='+encodeURIComponent(alertNow.id):'')+(playing?'&playing=1':'')+(touch?'&touch=1':'')+(position!==null?'&at='+position:'')), config);
      const body = await response.json();
      if (child && response.status===401 && body.code==='child_session_ended') {
        forgetSnapshot();
        location.replace(base+'login');
        return;
      }
      if (response.status>=500) throw new Error();
      if (data?.action==='child_exit') {
        if (!response.ok || !body.ok) {
          el('parent-error').textContent=response.status===429
            ? t('Mochi está descansando. Prueba otra vez en 10 minutos.','Mochi is taking a break. Try again in 10 minutes.')
            : t('Revisa la contraseña o los minutos disponibles.','Check the password or the available time.');
          return;
        }
        el('parent-check').close();
        if (data.action==='child_exit') {
          forgetSnapshot();
          stage.replaceChildren();
          location.replace(base+'login');
          return;
        }
      }
      retryInput=null;
      if (!response.ok || !body.ok || !Object.hasOwn(body,'state')) {
        if (child && response.status===400) {
          if (data?.game || data?.opening) removeTurn(data);
          return;
        }
        throw new Error();
      }
      if (child && (!body.state || body.state.demo)) throw new Error();
      if (child && body.csrf) csrf=body.csrf;
      // A request started before the lock cannot release it with an older reply.
      if (child && previous?.pause && lockAtStart !== previous.pause.id && !body.state.pause) {
        if (data?.game || data?.opening) retryInput=data;
        return;
      }
      state = body.state;
      if (child && state.pause && previous) {
        if (data?.game || data?.opening) retryInput=data;
        state={...previous, pause:state.pause, settings:state.settings, time:state.time};
        checkPause();
        saveSnapshot();
        connectionLost=false;
        retryDelay=3000;
        return;
      }
      if (familyPause && !state.pause) checkPause();
      if (child && state.talk) {
        if (talkSession && previous && (state.language!==previous.language || state.talk.day!==previous.talk?.day ||
            state.settings.microphone!==previous.settings.microphone || state.talk.recording!==previous.talk?.recording)) {
          talkSession.exit();
        }
        refreshWords();
      }
      if (child && state.maps) {
        gameMaps=state.maps;
        practiceData=state.practice??null;
        library=state.books.filter(book=>book.id.startsWith('book-') && book.pages.every(page=>!page.file));
        if (!previous || offlineShell || connectionLost) preparePlayer();
      }
      if (child && state.phase==='ARCADE' && state.game_map) {
        gameMaps[state.content]=state.game_map;
        const {k,a,s}=state.game_map;
        if (k!==undefined) for (const map of Object.values(gameMaps)) {
          if (map.k!==undefined) Object.assign(map,{k,a,s});
        }
      }
      if ((data?.game || data?.opening) && state.receipt!==data.input_id && state.status==='ACTIVE' && state.phase!=='REST') {
        retryInput=data;
        return;
      }
      if (data?.game || data?.opening) removeTurn(data);
      if (child && !previous) restoreTurns();
      if (child && !state.pause && connectionLost && previous && queued.length && state.status==='ACTIVE'
          && !state.time.limited && previous.drawing_scope===state.drawing_scope) {
        // Do not replace a live canvas with an older step in the replay.
        state={...previous,revision:state.revision};
        return;
      }
      // A delayed save must not reopen the game after the child has returned to the shelf.
      if (child && previous?.phase==='HOME' && state.phase==='ARCADE' &&
          queued.some(turn=>turn.key==='home' && turn.game===state.content)) {
        state={...state,phase:'HOME',content:null,game_map:null};
      }
      if (child && !previous && !initialView) restorePlace();
      if (child && state.return_to_games && state.phase==='HOME') shelf='games';
      if (child && state.return_to_stories && state.phase==='HOME') {
        shelf='stories';
        page=0;
      }
      // On reload, apply pending levels before the workshop reads its saved progress.
      if (!stage.querySelector('section') && queued[0]?.key==='practice') return;
      const languageChanged=child && previous && previous.language!==state.language;
      const voiceChanged=previous?.settings?.guide_voice!==state?.settings?.guide_voice;
      language = state?.language ?? language;
      if (languageChanged) {
        document.documentElement.lang=language;
        // The child's setting is authoritative even when the adult changes it on another device.
        window.MochiVoice.stop();
        speak();
        if (guideEnabled()) guide.prepare(language);
        returnVoice='';
        if (state.phase==='BOOK' && previous.content===state.content) {
          const page=stage.querySelector('.book')?.currentPage?.();
          if (page) state.progress['bookmark-'+state.content]=page;
        }
        if (gamePlace?.screen==='result') gamePlace={game:gamePlace.game,screen:'map',level:gamePlace.level};
        preparePlayer();
      }
      const limitsChanged=previous?.time?.limited!==state?.time?.limited;
      if (voiceChanged && previous) {
        if (!guideEnabled()) speechDone?.();
        else guide.prepare(language);
        if (state.content !== 'write') speak();
        stage.querySelector('.weekly')?.setGuide?.(guideEnabled());
      }
      if (state?.drawing_scope && !drawStore) drawStore=window.MochiDrawStore.connect(base,csrf,state.drawing_scope);
      const progressOnly = data?.key==='paint-preview' || data?.key==='crew-gate' || data?.key==='practice' || data?.key?.startsWith('friend-') || ['map-start','map-result','map-exit','video-complete','bookmark','book-complete','flight-pass','flight-crash','flight-voice','leap-fall','leap-retry','leap-help'].includes(data?.key) || data?.key?.startsWith('save-') || data?.key==='studio-voice' || data?.key?.startsWith('word-') || data?.key?.startsWith('progress-') || ['voice-yes','voice-no','round-end'].includes(data?.key);
      const videosChanged=child && shelf==='videos' && state?.phase==='HOME' && previous?.phase==='HOME'
        && JSON.stringify([state.episodes,state.family_videos])!==JSON.stringify([previous.episodes,previous.family_videos]);
      const sameActivity=child && connectionLost && state.phase!=='HOME' && previous?.phase===state?.phase && previous?.content===state?.content;
      // Let a child finish a drawing or a recording before rebuilding that activity.
      const editing=state?.phase==='STUDIO' && previous?.content===state.content &&
        (stage.querySelector('.dj-booth') || (state.content==='paint' && stage.querySelector('iframe')?.contentDocument?.querySelector('canvas#c')));
      if (languageChanged && editing) {
        setBack(true);
        el('sound-text').textContent = sound ? t('Silenciar', 'Mute') : t('Voz', 'Voice');
        const frame=stage.querySelector('iframe');
        if (frame && state.phase === 'STUDIO') frame.mochiAudio = state.settings;
        if (frame) {
          frame.title=t(...window.MochiStudio.items.paint);
          frame.contentWindow.postMessage({type:'language', language},location.origin);
        } else stage.querySelector('.dj-booth')?.localize();
      }
      const scienceChanged=state?.content==='science' && previous?.content==='science' && JSON.stringify(state.science)!==JSON.stringify(previous.science);
      if (scienceChanged && !languageChanged) {
        stage.querySelector('iframe')?.contentWindow?.postMessage({type:'science-update',science:state.science},location.origin);
      }
      const pathChanged=child && state?.phase==='HOME' && !shelf && JSON.stringify(state.path)!==JSON.stringify(previous?.path);
      if (pathChanged && !document.querySelector('.path-dialog')) stage.querySelector('.path-entry')?.replaceWith(pathButton());
      if (child && (languageChanged || state?.status!=='ACTIVE' || state.time?.finished || state.time?.bedtime)) document.querySelector('.path-dialog')?.close();
      const talkChanged=child && state?.phase==='HOME' && !shelf && !talkSession && JSON.stringify(previous?.talk)!==JSON.stringify(state.talk);
      const change = talkChanged || (languageChanged && !editing) || previous?.settings?.both!==state?.settings?.both || (limitsChanged && ['STATION','REWARD'].includes(state?.phase)) || (voiceChanged && state?.phase==='BOOK') || videosChanged || (!progressOnly && !sameActivity && (data || previous?.revision !== state?.revision)) || (connectionLost && !child)
        || previous?.time?.finished !== state?.time?.finished || previous?.time?.day !== state?.time?.day
        || (!state?.game_map && previous?.challenge?.board.nivel !== state?.challenge?.board.nivel)
        || previous?.settings?.mode !== state?.settings?.mode || previous?.settings?.arrows !== state?.settings?.arrows
        || previous?.status !== state?.status || previous?.phase !== state?.phase
        || previous?.demo !== state?.demo || !stage.querySelector('section');
      if (change && (languageChanged || !(stage.querySelector('.finish-screen') && state?.phase==='ARCADE' && state.content==='leap' && !state.time?.expired && !state.time?.finished))) {
        arcade = null;
        catalog = false;
        films = false;
        selectedFilm = null;
        if (child && ['STATION','MISSION','REWARD'].includes(state?.phase)) {
          shelf='games';
          input('home');
          return;
        }
        if (requestedGame && !state.pause && state?.status==='ACTIVE') {
          const section=['paint','write','science','numbers'].includes(requestedGame)?'studio':'games';
          if (state.phase==='HOME' && state.time.modules[section].seconds!==0) {
            shelf=section;
            lastActivity=requestedGame;
            input(requestedGame);
            requestedGame=null;
          } else if (state.content===requestedGame) requestedGame=null;
          else if (['ARCADE','STUDIO'].includes(state.phase)) input('home');
          else requestedGame=null;
        }
        if (child && initialView) {
          shelf=['videos','games','studio'].includes(initialView) ? initialView : '';
          initialView=null;
        }
        if (initialView && state?.status==='ACTIVE' && state.phase==='HOME' && !state.demo) {
          catalog = initialView==='games';
          films = initialView==='videos';
          initialView = null;
        }
        if (previous?.content==='paint' && state?.time?.expired && stage.querySelector('.workpad')) {
          const canvas=stage.querySelector('.workpad');
          if (canvas.dataset.painting) {
            canvas.addEventListener('lostpointercapture',()=>render(true),{once:true});
            return;
          }
        }
        render(Boolean(data || previous));
        if (returnVoice && state?.phase==='HOME') {
          speak(returnVoice);
          returnVoice='';
        } else if (data && !state?.time?.finished && !state?.time?.warning && !['VIDEO','ARCADE','BOOK','STUDIO','MISSION','STATION','REWARD'].includes(state?.phase)) {
          speak(voiceFor(data.key));
        } else if (state?.status !== 'ACTIVE' || (previous && state.language !== previous.language && !speakingGreeting)) speak();
      } else if (child) {
        if (state.time.limited && shelf && state.phase==='HOME' && state.time.modules[shelf].seconds===0 && shelf!=='stories') {
          shelf='';
          render();
        } else {
          childClock();
          if (!queued.some(turn=>turn.game)) stage.querySelector('.level-game')?.sync?.(data?.key);
        }
      } else if (state?.status === 'ACTIVE') {
        const minutes = Math.ceil(state.seconds_remaining / 60);
        el('session').textContent = (state.demo ? t('Prueba · ', 'Demo · ') : '')
          + t('Día ', 'Day ') + state.lesson.day + ' · ' + minutes + ' min';
      }
      if (data?.key==='save-dj' && state?.studio_saved) {
        stage.querySelector('.dj-booth')?.saved(true);
      }
      if (connectionLost && child) el('parent-error').textContent='';
      if (child) {
        checkPause();
        const changedSchedule=JSON.stringify(previous?.routines)!==JSON.stringify(state.routines);
        if (data || connectionLost || languageChanged || limitsChanged || !previous || changedSchedule || talkChanged || pathChanged || previous.pause?.id!==state.pause?.id) saveSnapshot();
        checkAlerts(['map-result','bookmark','book-complete','home','practice','video-complete'].includes(data?.key));
      }
      retryDelay=3000;
      connectionLost = false;
      el('notice').replaceChildren();
    } catch {
      if (child && data?.action==='solo_input') {
        retryInput=data;
        playLocally(data);
      }
      if (!child && data?.key==='save-dj') stage.querySelector('.dj-booth')?.saved(false);
      showError();
    } finally {
      clearTimeout(timer);
      pending = false;
      stage.removeAttribute('aria-busy');
      stage.querySelectorAll('[aria-disabled]').forEach(item => item.removeAttribute('aria-disabled'));
      if (leaving) return;
      if (child && !navigator.onLine) return;
      if (!document.hidden && !state?.pause && !retryInput && queued.length && (!child || csrf)) {
        request(queued.shift());
      } else if (!document.hidden && (connectionLost || (state && state.status !== 'ENDED'))) {
        pollTimer = setTimeout(() => request(), child ? (state?.pause ? 1200 : retryDelay) : 5000);
        if (child && connectionLost) retryDelay=Math.min(30000,retryDelay*2);
      }
    }
  }
  let lastActivity='',returnVoice='';
  function setBack(visible,toHome=false) {
    const back=el('home');
    if (back.parentNode!==el('sound-toggle').parentNode) el('sound-toggle').before(back);
    back.hidden=!visible;
    back.textContent=toHome?t('Inicio','Home'):t('Volver','Back');
    back.setAttribute('aria-label',back.textContent);
    if (child) el('lock').hidden=visible;
    player.classList.remove('dim-controls');
  }
  function replayActivity() {
    const key=state.content;
    input('home');
    input(key);
  }
  function finishScreen(section,again,next=false,result=null) {
    const actions=node('div','finish-actions');
    const lost=!!result?.crashed;
    const replay=button(lost?t('Vuelve a intentarlo','Try again'):next?t('Siguiente','Next'):t('Otra vez','Again'),again,'play-again');
    replay.prepend(node('span','',next?'➜':'↻'));
    actions.append(replay);
    if (lost) {
      const overlay=node('div','finish-screen collision');
      const heading=title(t('¡Se acabó la ronda!','Round over!'));
      const detail=state?.content==='blocks'?t('¡Se escapó la pelota!','The ball got away!'):
        state?.content==='bouncing-ball'?t('¡La pelota cayó!','The ball fell!'):t('¡Pum! ¡Chocaste!','Bonk! You crashed!');
      overlay.append(heading,node('p','collision-detail',detail),
        node('p','round-score','★ '+result.points+' · '+t('Récord','Best')+' '+Math.max(result.points,result.best)),actions);
      section.append(overlay);
      window.scrollTo(0,0);
      section.querySelector('canvas')?.setAttribute('inert','');
      player.classList.remove('dim-controls');
      replay.focus({preventScroll:true});
      speak(detail+' '+heading.textContent+' '+t('Vuelve a intentarlo','Try again'));
      return;
    }
    section.className='finish-screen';
    section.replaceChildren(title(t('¡Lo lograste!','You did it!')),actions,artwork('cheer'));
    if (result) {
      const {points,best}=result;
      const improved=points>best && best>0;
      const message=improved?t('¡Mejoraste tu récord!','You beat your best!'):
        points>0 && !best?t('¡Nuevo récord!','New best!'):
        t('¡Muy bien!','Well done!');
      const heading=section.firstChild;
      heading.textContent=message;
      const summary=node('p','round-score','★ '+points+' · '+t('Récord','Best')+' '+Math.max(points,best));
      heading.after(summary);
      speak(message+' '+points+' '+(points===1 ? t('punto','point') : t('puntos','points')));
    }
    player.classList.remove('dim-controls');
    replay.focus({preventScroll:true});
  }
  function goBack(fromMap=false) {
    if (state?.pause || talkSession || (alertNow && !bedtimeStories)) return;
    if (bedtimeStories && state.phase==='HOME') {
      bedtimeStories=false;
      shelf='';
      showAlert();
      return;
    }
    if (el('parent-check')?.open) {
      el('parent-check').close();
      return;
    }
    if (el('idle-pause')?.open) return;
    const level=stage.querySelector('.level-game');
    if (level && fromMap!==true && level.querySelector('iframe')) {
      level.back();
      return;
    }
    if (child && state?.phase==='REST') {input('home');return;}
    if (el('home').hidden && !(level && fromMap===true)) return;
    if (stage.querySelector('.pond-levels:not([hidden])')) {
      stage.querySelector('.pond-level').click();
      return;
    }
    if (stage.querySelector('.drawing') && window.MochiDraw.back()) {
      speak(t('Tu dibujo quedó guardado.','Your drawing is saved.'));
      return;
    }
    const homeVoice=t('¿Qué te apetece hacer?', 'What sounds fun?');
    const paths={
      games:t('¿Jugamos otra vez?', 'Play again?'),
      videos:t('¿Cuál vemos?', 'Which one?'),
      stories:t('¿Otro cuento?', 'Another story?'),
      studio:t('¿Qué hacemos ahora?', 'What’s next?')
    };

    if (tour) {
      const message=tourStep?paths[shelf]:homeVoice;
      lastActivity=shelf;tourStep=0;shelf='';
      demoTour();
      speak(message);
      return;
    }
    if (child) {
      if (state.phase==='HOME') {
        shelf='';
        render(true);
        speak(homeVoice);
      } else {
        lastActivity=state.content;
        returnVoice=paths[shelf]||homeVoice;
        if (state.content==='paint') shelf='';
        if (state.phase==='BOOK') window.MochiBooks.checkpoint?.();
        if (queued.at(-1)?.key!=='home') input('home');
      }
      return;
    }
    if (pending) return;
    if (films) {if (selectedFilm===null) films=false;selectedFilm=null;render(true);}
    else if (arcade) {arcade=null;catalog=true;render(true);}
    else if (catalog) {catalog=false;render(true);}
    else input('home');
  }
  el('home').addEventListener('click',goBack);
  if (child || tour) {
    window.MochiRemote.setup(player,stage,goBack);
    player.addEventListener('selectstart',event=>{
      if (stage.querySelector('.adventure,.arcade,.drawing')) event.preventDefault();
    });
    player.addEventListener('dragstart',event=>{
      if (stage.querySelector('.adventure,.arcade,.drawing')) event.preventDefault();
    });
    history.pushState({mochi:true},'',location.href);
    addEventListener('popstate',()=>{
      history.pushState({mochi:true},'',location.href);
      goBack();
    });
  }
  if (child) {
    setInterval(()=>checkAlerts(),1000);
    el('learning-break').addEventListener('cancel',event=>event.preventDefault());
    el('learning-break').querySelector('button').onclick=()=>{
      input('break-done');
      el('learning-break').close();
    };
    el('lock').addEventListener('click',()=>askAdult('child_exit'));
    el('idle-pause').addEventListener('cancel',event=>event.preventDefault());
    el('idle-resume').addEventListener('click',()=>{
      activity=true;
      if (!pending) request();
    });
    el('parent-cancel').addEventListener('click',()=>el('parent-check').close());
    el('parent-check').addEventListener('close',()=>el('parent-form').reset());
    el('parent-form').addEventListener('submit',event=>{
      event.preventDefault();
      if (!pending) request({action:adultRequest,password:event.currentTarget.elements.password.value});
    });
    document.addEventListener('pointerdown',()=>{
      if (!state || pending || state.time?.finished || Date.now()-lastTouch<15000) return;
      lastTouch=Date.now();
      activity=true;
    });
    window.addEventListener('pagehide',()=>{talkSession?.exit();saveSnapshot();document.documentElement.hidden=true;});
    window.addEventListener('pageshow',event=>{if(event.persisted) document.documentElement.hidden=false;});
    window.addEventListener('offline',()=>{
      document.querySelector('.path-dialog')?.close();
      if (stage.querySelector('.path-entry')) stage.querySelector('.path-entry').disabled=true;
      connectionLost=true;
      clearTimeout(pollTimer);
      pollTimer=null;
    });
    window.addEventListener('online',()=>{
      if (stage.querySelector('.path-entry')) stage.querySelector('.path-entry').disabled=false;
      retryDelay=3000;request();
    });

  }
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
    if (document.hidden) { document.querySelector('.path-dialog')?.close();talkSession?.exit();speak(); clearTimeout(pollTimer); }
    else if(!tour) {
      if (child) fitScreen();
      request();
    }
  });
  window.addEventListener('pageshow', event => { if (event.persisted&&!tour) request(); });
  const revealControls=()=>{
    player.classList.remove('dim-controls');
    clearTimeout(controlsTimer);
    if (stage.querySelector('.book,.weekly-video')) controlsTimer=setTimeout(()=>player.classList.add('dim-controls'),3000);
  };
  let controlsTimer;
  player.addEventListener('pointerdown',revealControls);
  player.addEventListener('keydown',revealControls);
  if(tour) {
    if(guided) {
      shelf='games';
      tourStep=1;
      fetch(base+'?home_event=opened&lang='+new URLSearchParams(location.search).get('lang'),{
        method:'POST',headers:{'X-Mochi-Home':'1'},keepalive:true,redirect:'manual'
      }).catch(()=>{});
    }
    demoTour();
  } else {
    if (child && (offlineShell || !navigator.onLine)) {
      connectionLost=true;
      restoreSnapshot();
    }
    request();
  }
})();
