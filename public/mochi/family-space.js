(() => {
  'use strict';
  const page = document.body;
  const root = location.pathname.replace(/panel\/mochi$/, '');
  const guide = window.MochiGuide.create(root);
  function say(text, language, rate = 1, audio = '') {
    const engine = window.speechSynthesis;
    engine?.cancel();
    if (!text) { guide.stop(); return; }
    if (guide.play(language, text, 0.8, rate)) return;
    const voice = engine?.getVoices().find(v => v.localService && v.lang.startsWith(language));
    if (voice) {
      const speech = new SpeechSynthesisUtterance(text);
      speech.voice = voice;
      speech.lang = voice.lang;
      speech.rate = rate;
      engine.speak(speech);
    } else if (audio) {
      new Audio(root+'mochi/audio/'+audio+'-'+Number(language==='en')+'.mp3').play().catch(()=>{});
    }
  }
  const status = document.getElementById('space-status');
  let timer, saving = Promise.resolve();
  function show(message) {
    clearTimeout(timer);
    const feedback = document.querySelector('.sound-setup[open] [data-save-result]') || status;
    feedback.textContent = message;
    timer = setTimeout(() => { feedback.textContent = ''; }, 2700);
  }
  if (sessionStorage.getItem('mochi-saved')===location.href) {
    sessionStorage.removeItem('mochi-saved');
    show(page.dataset.saved);
  }
  if (status.textContent) show(status.textContent);
  document.querySelectorAll('[data-icon]').forEach(node => {
    node.innerHTML = window.MochiIcons[node.dataset.icon] || '';
  });
  window.addEventListener('pagehide', () => { document.documentElement.hidden = true; });
  window.addEventListener('pageshow', event => { if (event.persisted) location.reload(); });

  function save(form, values = new FormData(form)) {
    if (!form.reportValidity()) return;
    for (const day of form.querySelectorAll('[data-day][aria-pressed=true]')) values.append('days[]',day.dataset.day);
    for (const choice of form.querySelectorAll('[data-field][aria-pressed=true]')) {
      values.set(choice.dataset.field, choice.dataset.value);
    }
    for (const control of form.querySelectorAll('[data-field][role=switch]')) {
      values.set(control.dataset.field, control.getAttribute('aria-checked') === 'true' ? '1' : '0');
    }
    saving = saving.then(async () => {
      const response = await fetch(form.getAttribute('action'), {
        method: 'POST', body: values, headers: {'X-Mochi-Save': '1'}, cache: 'no-store',
      });
      const result = await response.json();
      if (!response.ok || !result.ok) {
        show(result.message || page.dataset.failed);
        return;
      }
      if (result.routine && form.elements.routine.value==='new') {
        form.elements.routine.value=result.routine;
        const link=new URL(location.href);
        link.searchParams.set('detail',result.routine);
        history.replaceState(null,'',link);
      }
      if (values.has('remove')) {
        location.assign(document.querySelector('.vol').href);
        return;
      }
      if (form.elements.child_password && values.get('child_password')===form.elements.child_password.value) form.elements.child_password.value = '';
      if (form.hasAttribute('data-refresh') || values.has('word') && values.get('action')==='space-talk') {
        sessionStorage.setItem('mochi-saved',location.href);
        location.reload();
        return;
      }
      show(page.dataset.saved);
    }).catch(() => show(page.dataset.failed));
  }
  const setup=document.querySelector('.sound-setup');
  if (setup) {
    const form=setup.querySelector('form');
    const en=document.documentElement.lang==='en';
    const t=(es,english)=>en?english:es;
    const result=setup.querySelector('[data-sound-result]');
    const mic=setup.querySelector('[data-test-mic]');
    const hear=setup.querySelector('[data-listen]');
    const enabled=form.querySelector('[name=microphone]');
    const language=setup.dataset.language;
    let attempt=0;
    function cancel() {
      attempt++;
      window.MochiVoice.stop();
      guide.stop();
      mic.disabled=hear.disabled=false;
      result.textContent='';
    }
    setup.addEventListener('close',cancel);
    setup.querySelector('.close-setup').onclick=()=>setup.close();
    setup.querySelector('[data-finish-setup]').onclick=()=>setup.close();
    form.addEventListener('change',cancel);
    window.addEventListener('pagehide',cancel);
    hear.onclick=()=>{
      cancel();
      const turn=attempt;
      const finish=ok=>{
        if (attempt!==turn) return;
        hear.disabled=false;
        result.textContent=ok?t('¿Oíste a Mochi? Si no, sube el volumen de la tableta.','Did you hear Mochi? If not, turn up the tablet volume.'):t('Revisa el volumen y vuelve a tocar «Escuchar a Mochi».','Check the volume and tap “Hear Mochi” again.');
      };
      hear.disabled=true;
      if (!guide.play(language,language==='en'?'Great job!':'¡Muy bien!',.8,1,finish)) finish(false);
    };
    mic.onclick=async()=>{
      cancel();
      if (!enabled.checked) {
        enabled.checked=true;
        enabled.dispatchEvent(new Event('change',{bubbles:true}));
      }
      const current=attempt;
      mic.disabled=true;
      result.textContent=t('Elige «Permitir» si aparece el aviso del navegador.','Choose “Allow” if your browser asks.');
      let listening=false, failure='';
      const heard=await window.MochiVoice.listen(true,20000,{
        ready(){
          if (current!==attempt) return;
          listening=true;
          result.textContent=t('Te escucho. Di «Hola, Mochi».','I’m listening. Say “Hello, Mochi”.');
        },
        error(name){failure=name;}
      });
      if (current!==attempt) return;
      mic.disabled=false;
      if (heard) result.textContent=t('¡Te escuché! El micrófono funciona en esta tableta.','I heard you! The microphone works on this tablet.');
      else if (failure==='NotAllowedError') result.textContent=t('En el navegador, toca el icono junto a la dirección → Permisos → Micrófono → Permitir. Vuelve a probar.','In your browser, tap the icon next to the address → Permissions → Microphone → Allow. Try again.');
      else if (failure==='NotFoundError') result.textContent=t('No encuentro un micrófono. Revisa la tableta y vuelve a probar.','No microphone found. Check the tablet and try again.');
      else result.textContent=listening?t('No oí tu voz. Acércate y vuelve a probar.','I didn’t hear you. Move closer and try again.'):t('Revisa el permiso de micrófono de este sitio y vuelve a probar.','Check this site’s microphone permission and try again.');
    };
  }
  document.querySelectorAll('form[data-save]').forEach(form => {
    form.querySelectorAll('[data-ready]').forEach(field=>{field.disabled=false;});
    form.addEventListener('submit', event => { event.preventDefault(); save(form); });
    form.addEventListener('change', event => {
      if (event.target.name==='hours[]') form.querySelector('[data-field=on]').setAttribute('aria-checked','true');
      if (event.target.name) save(form);
    });
    form.addEventListener('click', event => {
      const button = event.target.closest('button[data-field]');
      if (!button) return;
      if (button.dataset.field==='recording' && button.getAttribute('aria-checked')==='false') {
        document.getElementById('save-voice').showModal();
        return;
      }
      if (button.getAttribute('role') === 'switch') {
        const on = button.getAttribute('aria-checked') !== 'true';
        button.setAttribute('aria-checked',String(on));
        if (button.dataset.field === 'plan[enabled]') form.querySelector('[data-limits]').hidden = !on;
      } else {
        for (const choice of form.querySelectorAll('button[data-field]')) {
          if (choice.dataset.field === button.dataset.field) choice.setAttribute('aria-pressed',String(choice === button));
        }
      }
      save(form);
    });
  });
  document.querySelectorAll('[data-confirm]').forEach(button => {
    button.addEventListener('click',event => {
      event.preventDefault();
      document.getElementById(button.dataset.confirm).showModal();
    });
  });
  document.querySelectorAll('[data-cancel]').forEach(button => {
    button.addEventListener('click',() => button.closest('dialog').close());
  });
  const levels = document.getElementById('levels');
  if (levels) {
    const boxes = [...levels.querySelectorAll('input[type=checkbox]')];
    const all = document.getElementById('all-games');
    const selectAll = all.textContent;
    function update() {
      const count = boxes.filter(box => box.checked).length;
      document.getElementById('count').textContent = count;
      levels.querySelector('.pie').hidden = count === 0;
      all.textContent = count === boxes.length ? all.dataset.clear : selectAll;
    }
    levels.addEventListener('change',update);
    all.addEventListener('click',() => {
      const mark = boxes.some(box => !box.checked);
      boxes.forEach(box => { box.checked = mark; });
      update();
    });
    update();
  }
  const talk=document.getElementById('talk');
  if (talk) {
    const {scope,day,language}=talk.dataset;
    const vault=window.MochiVoiceVault;
    const confirm=document.querySelector('#save-voice [data-accept]');
    if (confirm) confirm.onclick=()=>{
      const toggle=talk.querySelector('[data-field=recording]');
      toggle.setAttribute('aria-checked','true');
      confirm.closest('dialog').close();
      save(toggle.form);
    };
    const erase=document.querySelector('#clear-voice [data-accept]');
    if (erase) erase.onclick=async()=>{
      try {
        await vault.clear(scope);
        erase.closest('dialog').close();
        show(page.dataset.saved);
      } catch {show(page.dataset.failed);}
    };
    guide.prepare(language);
    for (const button of talk.querySelectorAll('[data-say]')) {
      button.onclick=()=>say(button.dataset.say,language,.9,button.dataset.audio);
    }
    for (const button of talk.querySelectorAll('[data-listen]')) {
      vault.get(scope,day,button.dataset.listen).then(blob=>{
        if (!blob) return;
        button.hidden=false;
        button.nextElementSibling.hidden=true;
        button.onclick=async()=>{
          const data=await vault.get(scope,day,button.dataset.listen);
          if (!data) return;
          const url=URL.createObjectURL(data);
          const player=new Audio(url);
          const stop=()=>{player.pause();URL.revokeObjectURL(url);};
          player.onended=stop;
          window.addEventListener('pagehide',stop,{once:true});
          player.play().catch(stop);
        };
      }).catch(()=>{});
    }
  }
  const routine=document.getElementById('routine');
  if (routine && document.getElementById('routine-preview')) {
    const form=routine.closest('form');
    const add=form.querySelector('[data-add]');
    const hours=()=>[...form.querySelectorAll('input[name="hours[]"]')];
    function updateHours() {
      for (const b of form.querySelectorAll('[data-remove]')) b.hidden=hours().length===1;
      if (add) add.hidden=hours().length>=24;
    }
    updateHours();
    form.addEventListener('click',event=>{
      const target=event.target.closest('button');
      if (!target) return;
      if (target.hasAttribute('data-day')) {
        target.setAttribute('aria-pressed',String(target.getAttribute('aria-pressed')!=='true'));
      } else if (target.hasAttribute('data-add')) {
        const next=hours().at(-1).parentNode.cloneNode(true);
        const start=Number(hours().at(-1).value.slice(0,2));
        const input=next.querySelector('input');
        input.value=String((start+2)%24).padStart(2,'0')+':00';
        add.before(next);
        input.focus();
      } else if (target.hasAttribute('data-remove')) {
        target.parentNode.remove();
      } else if (target.hasAttribute('data-remove-routine')) {
        const data=new FormData(form);
        data.set('remove','1');
        save(form,data);
        return;
      } else return;
      updateHours();
      save(form);
    });
    guide.prepare(routine.dataset.language);
    document.getElementById('routine-preview').onclick=()=>{
      const item=JSON.parse(routine.dataset.preview);
      const enabled=key=>form.querySelector('[data-field='+key+']')?.getAttribute('aria-checked')==='true';
      Object.assign(item,{t:form.elements.t?.value,ense:enabled('ense'),cuentos:enabled('cuentos'),
        c:!!form.querySelector('[data-field=c][data-value="1"][aria-pressed=true]')});
      window.MochiRoutines.show(item,routine.dataset.language,document.querySelector('.tit img')?.src||location.pathname.replace(/panel\/mochi$/,'mochi/art/wave.webp'),text=>say(text,routine.dataset.language),()=>{},true);
    };
  }
  const plan = document.querySelector('.create [data-time-plan]');
  document.querySelectorAll('.time-plan input[name=volume]').forEach(input=>{
    input.addEventListener('input',()=>{input.closest('label').querySelector('output').textContent=input.value;});
  });
  if (plan) {
    plan.addEventListener('change',event => {
      const field = event.target;
      if (field.name === 'plan[enabled]') plan.querySelector('[data-limits]').hidden = !field.checked;
      if (field.dataset.module) plan.querySelector('[data-weekend="'+field.dataset.module+'"]').value = field.value;
      if (field.name === 'volume') field.closest('label').querySelector('output').textContent = field.value;
    });
  }
  const song = document.querySelector('[data-song]');
  if (song) {
    let stop;
    song.addEventListener('click',async () => {
      if (stop) {
        stop();
        stop = null;
        song.textContent = song.dataset.play;
        return;
      }
      const audio = new AudioContext();
      audio.resume();
      try {
        const response = await fetch(song.dataset.song,{cache:'no-store'});
        if (!response.ok) throw new Error();
        const mix = await response.json();
        stop = window.MochiDJ.replay(audio,mix,location.pathname.replace(/panel\/mochi$/, ''),()=>{
          stop = null;
          song.textContent = song.dataset.play;
        });
        song.dataset.play = song.textContent;
        song.textContent = document.documentElement.lang === 'en' ? 'Stop' : 'Detener';
      } catch {
        audio.close();
        show(page.dataset.failed);
      }
    });
    window.addEventListener('pagehide',()=>stop?.());
  }
})();
