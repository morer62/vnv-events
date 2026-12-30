(() => {
  'use strict';
  const $=selector=>document.querySelector(selector);
  const lang=document.documentElement.lang;
  const en=lang==='en';
  const base=document.body.dataset.base;
  const t=(es,english)=>en?english:es;
  const status=$('#st');
  const demo=$('#demo');
  const mic=$('#mic');
  const menu=$('#mm');
  const toggle=$('#nm');
  const message={
    listening:t('Te escucho…','I’m listening…'),
    heard:t('¡Te escuché! ¡Turbo!','I heard you! Turbo!'),
    quiet:t('No alcancé a oírte. Prueba otra vez.','I didn’t catch that. Try again.'),
    watch:t('Así se ve cuando dice “¡Vamos!”.','This is what happens when they say “Go!”.'),
    denied:t('El micrófono está apagado. Míralo sin micrófono.','The microphone is off. Watch it without one.')
  };
  let timer=0,turn=0;
  async function metric(name){
    try {
      const response=await fetch(base+'?home_event='+name+'&lang='+lang,{
        cache:'no-store',method:'POST',headers:{'X-Mochi-Home':'1'},keepalive:true,redirect:'manual'
      });
      if (response.type==='opaqueredirect') return base+'mochi-play?solo=1';
      if (!response.ok) return null;
      if ((await response.json()).active) return base+'panel/mochi';
    } catch { return null; }
    return '';
  }
  function openSpace(url){
    if (!url) return;
    for (const link of document.querySelectorAll('[data-action]')) {
      link.hidden=link.dataset.action==='signup' || (link.dataset.action==='login' && link.classList.contains('l'));
      link.href=url;
      link.textContent=t('Ir a mi espacio','Go to my space');
    }
  }
  async function checkSession(){
    const destination=await metric('visit');
    if (destination===null && document.body.hasAttribute('data-checking')) {
      $('#checking span').textContent=t('Mochi está buscando la conexión…','Mochi is looking for the connection…');
      setTimeout(checkSession,3000);
      return;
    }
    if (destination===base+'mochi-play?solo=1') {
      location.replace(destination);
      return;
    }
    openSpace(destination);
    document.body.removeAttribute('data-checking');
  }
  checkSession();
  function closeMenu(){
    menu.classList.remove('ab');
    toggle.setAttribute('aria-expanded','false');
  }
  toggle.addEventListener('click',()=>{
    toggle.setAttribute('aria-expanded',String(menu.classList.toggle('ab')));
  });
  menu.addEventListener('click',closeMenu);
  document.addEventListener('keydown',event=>{
    if (event.key==='Escape' && menu.classList.contains('ab')) {closeMenu();toggle.focus();}
  });
  function stopListening(){
    turn++;
    window.MochiVoice.stop();
    mic.disabled=false;
    demo.classList.remove('on');
  }
  function turbo(key){
    clearTimeout(timer);
    demo.classList.remove('go');
    void demo.offsetWidth;
    demo.classList.add('go');
    status.textContent=message[key];
    timer=setTimeout(()=>demo.classList.remove('go'),3800);
  }
  $('#ver').addEventListener('click',()=>{
    stopListening();
    metric('voice');
    turbo('watch');
  });
  mic.addEventListener('click',async()=>{
    if (mic.disabled) return;
    metric('voice');
    clearTimeout(timer);
    demo.classList.remove('go');
    demo.classList.add('on');
    mic.disabled=true;
    status.textContent=message.listening;
    const id=++turn;
    const started=performance.now();
    const heard=await window.MochiVoice.listen(true,6000);
    if (turn!==id) return;
    stopListening();
    if (heard) turbo('heard');
    else status.textContent=message[performance.now()-started<5700?'denied':'quiet'];
  });
  window.addEventListener('pagehide',stopListening);
  document.addEventListener('visibilitychange',()=>{if(document.hidden)stopListening();});

  // Restore the same section, including any expanded questions, when the language changes.
  const sections=Array.from(document.querySelectorAll('main > section,footer'));
  const questions=Array.from(document.querySelectorAll('.fq details'));
  for (const link of document.querySelectorAll('[data-l]')) {
    link.addEventListener('click',()=>{
      try {
        const index=sections.findIndex(section=>section.getBoundingClientRect().bottom>90);
        sessionStorage.setItem('mochi-translate',JSON.stringify({
          lang:link.dataset.l,index,offset:sections[index]?.getBoundingClientRect().top,
          open:questions.map(item=>item.open)
        }));
      } catch {}
    });
  }
  try {
    const saved=JSON.parse(sessionStorage.getItem('mochi-translate'));
    sessionStorage.removeItem('mochi-translate');
    if (saved?.lang===lang && sections[saved.index]) {
      questions.forEach((item,i)=>item.open=!!saved.open[i]);
      document.fonts.ready.then(()=>{
        const section=sections[saved.index];
        window.scrollBy({top:section.getBoundingClientRect().top-saved.offset,behavior:'instant'});
      });
    }
  } catch {}
})();
