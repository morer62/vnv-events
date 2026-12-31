(() => {
  'use strict';
  let checkpoint=null;
  function play(book,ui) {
    const {base,t,node,button,artwork,settings,stop,report,speak}=ui;
    const lang=ui.language==='es'?0:1;
    const singlePage=book.format==='bedtime';
    const step=singlePage ? 1 : 2;
    const night=ui.bedtime && (singlePage || /^book-[1-3]$/.test(book.id));
    const reading=settings.guide_voice===false ? 0 : Number(settings.read_aloud??1);
    const mode=night && reading ? 1 : reading;
    const calm=settings.calm || settings.motion<30 || matchMedia('(prefers-reduced-motion:reduce)').matches;
    const view=node('section','book classic-book');
    if (singlePage) view.classList.add('bedtime-book');
    const cover=node('div','book-cover');
    const spread=node('div','spread');
    const paper=node('div','book-paper');
    const text=node('div','book-text');
    const picture=node('div','book-picture');
    const folio=node('span','folio');
    const rightFolio=node('span','folio');
    const ribbon=node('span','bookmark-ribbon');
    const hold=button('Ⅱ',togglePause,'book-pause');
    hold.setAttribute('aria-label',t('Pausa','Pause'));
    const previous=button('',()=>turn(-1),'book-edge');
    previous.setAttribute('aria-label',t('Hoja anterior','Previous page'));
    const forward=button('',()=>turn(1),'book-corner');
    forward.setAttribute('aria-label',t('Pasar la hoja','Turn the page'));
    const listener=artwork('listen');
    listener.className='reader-listener';
    const audio=new Audio();
    const music=new Audio(base+'mochi/audio/night.mp3');
    music.loop=true;
    music.volume=settings.volume/100*.13;
    audio.volume=settings.volume/100;
    const pages=book.pages.map((page,i)=>{
      const image=artwork(page.art||'drawn');
      if (page.file) image.src=base+'mochi-play?media='+page.file;
      image.className='book-art';
      image.alt='';
      image.decoding='async';
      if (!singlePage) image.decode().catch(()=>{});
      const ranges=navigator.onLine ? page.times?.[lang] : null;
      return {image,ranges,text:page.text[lang],clip:base+'mochi/audio/'+book.id+'-'+(i+1)+'-'+lang+'.mp3'};
    });
    let index=Math.max(0,Math.min(pages.length-1,Number(ui.resume||1)-1));
    let paused=false,done=false,disposed=false,turning=false,waiting=0,frame=0,epoch=0;
    let words=[],active=-1,prompted=-1,sessionAudio,voiceWaiting=false;
    const fit=()=>{
      text.style.fontSize='';
      const available=paper.clientHeight-parseFloat(getComputedStyle(paper).paddingTop)-parseFloat(getComputedStyle(paper).paddingBottom);
      if (available<=0) return;
      let size=parseFloat(getComputedStyle(text).fontSize);
      while (text.offsetHeight>available && size>14) {
        size-=1;
        text.style.fontSize=size+'px';
      }
    };
    const resize=new ResizeObserver(fit);
    resize.observe(paper);
    const playMusic=()=>{
      if (settings.bedtime_music && mode && !paused) music.play().catch(()=>{});
    };
    const mark=()=>{
      if (!disposed && !done) report('bookmark',index+1);
    };
    checkpoint=mark;
    function cancelReading(){
      epoch++;
      clearTimeout(waiting);
      cancelAnimationFrame(frame);
      audio.onended=audio.onerror=audio.onplaying=null;
      audio.pause();
      window.MochiVoice.stop();
      speak();
      voiceWaiting=false;
      view.classList.remove('listening');
    }
    function rustle(){
      if (!settings.volume || !window.AudioContext || !mode) return;
      sessionAudio??=new AudioContext();
      const ctx=sessionAudio;
      const source=ctx.createBufferSource();
      const noise=ctx.createBuffer(1,Math.round(ctx.sampleRate*.44),ctx.sampleRate);
      const samples=noise.getChannelData(0);
      for(let i=0;i<samples.length;i++) samples[i]=(Math.random()*2-1)*.12;
      const filter=ctx.createBiquadFilter();
      filter.type='bandpass';
      filter.frequency.value=1400;
      const gain=ctx.createGain();
      const now=ctx.currentTime;
      gain.gain.setValueAtTime(0,now);
      gain.gain.linearRampToValueAtTime(settings.volume/200,now+.16);
      gain.gain.linearRampToValueAtTime(0,now+.44);
      source.buffer=noise;
      source.connect(filter).connect(gain).connect(ctx.destination);
      source.start();
      ctx.resume().catch(()=>{});
    }
    function togglePause(){
      if (done || turning) return;
      paused=!paused;
      hold.textContent=paused?'▶':'Ⅱ';
      hold.setAttribute('aria-label',paused?t('Continuar','Resume'):t('Pausa','Pause'));
      if (paused) {
        clearTimeout(waiting);
        audio.pause();
        music.pause();
        window.MochiVoice.stop();
        speak();
        if (voiceWaiting) {
          epoch++;
          active=words.length-1;
          view.classList.remove('listening');
          words[active].classList.remove('waiting-word');
        }
      } else {
        playMusic();
        if (voiceWaiting) read(index,active);
        else if (audio.ended) advance();
        else if (audio.src && pages[index].ranges?.length) audio.play().catch(()=>{});
        else read(index,Math.max(0,active));
      }
    }
    function showWord(i){
      if (active===i) return;
      words[active]?.classList.remove('reading');
      active=i;
      words[active]?.classList.add('reading');
    }
    function end(){
      if (done) return;
      done=true;
      cancelReading();
      music.pause();
      if (!night) {
        report('book-complete',100);
        ui.finish(view,ui.replay);
        view.firstChild.textContent=t('Fin. ¡Qué lindo cuento!','The end. What a lovely story!');
        return;
      }
      view.classList.add('good-night');
      hold.hidden=true;
      const goodbye=node('p','goodbye',t('Buenas noches, ','Good night, ')+ui.name+'.');
      view.append(goodbye);
      waiting=setTimeout(()=>{if (!disposed) report('progress-'+book.id,100);},calm?1400:4000);
    }
    function advance(){
      if (paused || disposed || done || !mode) return;
      clearTimeout(waiting);
      waiting=setTimeout(()=>{
        if (index+1>=pages.length) end();
        else if (step===2 && index%2===0) read(index+1);
        else forward.focus({preventScroll:true});
      },650);
    }
    let leaf=null,flip=null;
    function copySide(source,side) {
      const copy=source.cloneNode(true);
      copy.classList.add('leaf-face',side);
      copy.querySelectorAll('button,.bookmark-ribbon').forEach(el=>el.remove());
      copy.querySelectorAll('.reading,.waiting-word').forEach(el=>el.classList.remove('reading','waiting-word'));
      return copy;
    }
    function turn(direction){
      if (turning || done) return;
      if (ui.expired?.()) { mark(); report('rest'); return; }
      const next=Math.floor(index/step)*step+direction*step;
      if (next<0) return;
      if (next>=pages.length) {end();return;}
      cancelReading();
      turning=true;
      rustle();
      const portrait=matchMedia('(orientation:portrait)').matches;
      const forwardTurn=direction>0;
      const outgoing=portrait?spread:forwardTurn?artPage:paper;
      const incoming=portrait?spread:forwardTurn?paper:artPage;
      const animate=!calm && !!spread.animate;
      const face=animate?copySide(outgoing,'leaf-front'):null;
      showSpread(next,false,true);
      if (!animate) {
        turning=false;
        read(next);
        return;
      }
      const back=copySide(incoming,'leaf-back');
      leaf=node('div','leaf '+(forwardTurn?'to-left':'to-right'));
      leaf.inert=true;
      leaf.setAttribute('aria-hidden','true');
      leaf.append(face,back);
      spread.append(leaf);
      const angle=forwardTurn?-180:180;
      flip=leaf.animate([
        {transform:'rotateY(0deg)',offset:0},
        {transform:'rotateY('+(angle*.46)+'deg) translateZ(12px)',offset:.48},
        {transform:'rotateY('+angle+'deg)',offset:1}
      ],{duration:660,easing:'cubic-bezier(.36,.04,.27,1)',fill:'forwards'});
      flip.onfinish=()=>{
        leaf.remove();
        leaf=null;
        flip=null;
        turning=false;
        if (!disposed) read(next);
      };
    }
    function showSpread(first,intro=false,turningPage=false){
      index=first;
      const group=pages.slice(first,first+step);
      text.replaceChildren();
      picture.replaceChildren();
      for (const [offset,item] of group.entries()){
        const line=node('p','book-line');
        if (/^[¡¿“"‘]/.test(item.text)) line.classList.add('dialogue');
        item.words=item.text.trim().split(/\s+/).map((word,i)=>{
          const el=node('span','book-word',word);
          if (mode) {
            el.tabIndex=0;
            el.setAttribute('role','button');
            const repeat=()=>{
              if (turning || done) return;
              if (paused) togglePause();
              prompted=first/step;
              read(first+offset,i);
            };
            el.addEventListener('click',repeat);
            el.addEventListener('keydown',e=>{
              if (['Enter',' '].includes(e.key)) {e.preventDefault();repeat();}
            });
          }
          line.append(el,' ');
          return el;
        });
        text.append(line);
        item.image.classList.remove('visible');
        picture.append(item.image);
      }
      fit();
      group[0].image.classList.add('visible');
      previous.disabled=first===0;
      folio.textContent=singlePage ? (first+1)+' / '+pages.length : String(first+2);
      rightFolio.textContent=singlePage ? '' : String(first+3);
      if (singlePage) {
        picture.classList.toggle('detail',first%2===1);
        pages[first+1]?.image.decode().catch(()=>{});
      }
      if (intro) {
        cancelReading();
        words=group[0].words;
        mark();
        const token=epoch;
        const start=()=>{if (!disposed && token===epoch) read(first);};
        if (ui.resume) speak(t('Seguimos aquí.','Here we go.'),start);
        else speak(book.title[lang],start);
      } else if (!turningPage) read(first);
    }
    const canInvite=()=>mode===2 && index%2===0 && prompted!==Math.floor(index/step);
    async function invite(item,token){
      if (disposed || paused || token!==epoch) return;
      prompted=Math.floor(index/step);
      voiceWaiting=true;
      audio.pause();
      const n=words.length-1;
      showWord(-1);
      words[n].classList.add('waiting-word');
      view.classList.add('listening');
      const heard=await window.MochiVoice.listen(settings.microphone,4000);
      if (disposed || paused || token!==epoch) return;
      voiceWaiting=false;
      view.classList.remove('listening');
      words[n].classList.remove('waiting-word');
      showWord(n);
      if (heard || !item.ranges?.length) {
        if (heard) picture.classList.add('answer');
        const prefix=heard?t('Sí… ','Yes… '):'';
        speak(prefix+words[n].textContent,()=>{if (token===epoch) advance();});
      } else {
        audio.currentTime=item.ranges[n][0];
        audio.play().catch(advance);
      }
    }
    function track(item,token){
      if (disposed || done || token!==epoch) return;
      const time=audio.currentTime;
      const at=item.ranges.findLastIndex(([from])=>from<=time);
      if (at>=0) showWord(at);
      if (canInvite() && !paused && time>=item.ranges.at(-1)[0]-.06) {
        invite(item,token);
        return;
      }
      frame=requestAnimationFrame(()=>track(item,token));
    }
    function read(n,from=0){
      cancelReading();
      index=n;
      const item=pages[index];
      const token=epoch;
      for (const line of text.children) for (const word of line.children) word.classList.remove('reading','waiting-word');
      active=-1;
      words=item.words;
      picture.classList.remove('answer');
      const showImage=()=>{
        for (const image of picture.children) image.classList.toggle('visible',image===item.image);
      };
      if (!mode || paused || !item.ranges?.length || !picture.querySelector('.visible')) showImage();
      mark();
      if (!mode || paused) return;
      if (!item.ranges?.length) {
        const next=i=>{
          if (disposed || paused || token!==epoch) return;
          if (i===words.length) {advance();return;}
          if (i===words.length-1 && canInvite()) {invite(item,token);return;}
          showWord(i);
          speak(words[i].textContent,()=>next(i+1));
        };
        next(from);
        return;
      }
      audio.src=item.clip;
      audio.currentTime=item.ranges[from][0];
      audio.onplaying=()=>{
        if (token!==epoch || disposed) return;
        if (item.image.src!==picture.querySelector('.visible')?.src) showImage();
        cancelAnimationFrame(frame);
        track(item,token);
      };
      audio.onended=advance;
      audio.onerror=()=>{
        if (disposed || token!==epoch) return;
        item.ranges=null;
        read(index,Math.max(0,active));
      };
      audio.play().catch(()=>{if (token===epoch && !disposed && !paused) togglePause();});
    }
    hold.hidden=!mode;
    paper.append(text,folio,previous);
    const artPage=node('div','book-page');
    artPage.append(picture,rightFolio,forward);
    spread.append(paper,artPage,ribbon);
    let gesture=null,swiped=false;
    spread.addEventListener('pointerdown',event=>{
      if (!event.isPrimary || turning) return;
      swiped=false;
      gesture={id:event.pointerId,x:event.clientX,y:event.clientY};
    });
    spread.addEventListener('pointercancel',()=>{gesture=null;});
    spread.addEventListener('pointerup',event=>{
      if (!gesture || event.pointerId!==gesture.id) return;
      const dx=event.clientX-gesture.x,dy=event.clientY-gesture.y;
      gesture=null;
      if (Math.abs(dx)<45 || Math.abs(dx)<Math.abs(dy)*1.5) return;
      swiped=true;
      turn(dx<0?1:-1);
    });
    spread.addEventListener('click',event=>{
      if (swiped && event.detail) {
        event.stopPropagation();
        swiped=false;
      }
    },true);
    view.addEventListener('keydown',event=>{
      if (event.key!=='ArrowLeft' && event.key!=='ArrowRight') return;
      event.preventDefault();
      event.stopPropagation();
      turn(event.key==='ArrowRight'?1:-1);
    });
    cover.append(spread);
    view.append(cover,hold);
    if (mode===2) view.append(listener);
    if (calm) view.classList.add('quiet-motion');
    else view.classList.add('opening');
    const begin=Math.floor(index/step)*step;
    view.currentPage=()=>index+1;
    showSpread(begin,!!mode);
    playMusic();
    if (ui.resume) {
      const hint=node('span','book-hint',t('Aquí nos quedamos.','This is where we stopped.'));
      view.append(hint);
      setTimeout(()=>hint.remove(),2000);
    }
    stop(()=>{
      disposed=true;
      if (flip) {flip.onfinish=null;flip.cancel();}
      leaf?.remove();
      resize.disconnect();
      checkpoint=null;
      cancelReading();
      music.pause();
      sessionAudio?.close().catch(()=>{});
    });
    let resumeAfterAlert=false;
    view.suspend=on=>{
      if (on) {
        resumeAfterAlert=!paused && !done && !turning;
        if (resumeAfterAlert) togglePause();
      } else if (resumeAfterAlert && paused) togglePause();
    };
    return view;
  }
  window.MochiReader={play,checkpoint:()=>checkpoint?.()};
})();
