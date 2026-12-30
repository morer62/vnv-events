(() => {
  'use strict';
  function play(book,ui) {
    if (book.id==='book-1') return window.MochiReader.play(book,ui);
    const {base,t,node,button,artwork,settings,stop,report,leave}=ui;
    const language=ui.language==='es'?0:1;
    const section=node('section','book');
    const spread=node('div','spread');
    const text=node('div','book-text');
    const illustration=node('img','book-art');
    illustration.alt='';
    const controls=node('div','book-controls');
    const audio=new Audio();
    const music=new Audio(base+'mochi/audio/night.mp3');
    music.loop=true;music.volume=settings.volume/100*.18;
    let index=0,paused=false,ended=false,disposed=false,waiting=0,segment=null,words=[],ranges=[];
    const speak=!!settings.read_aloud;
    const control=(icon,label,handler)=>{
      const b=button(icon,handler);
      b.setAttribute('aria-label',label);
      return b;
    };
    function pause() {
      paused=!paused;
      hold.textContent=paused?'▶':'Ⅱ';
      hold.setAttribute('aria-label',paused?t('Continuar','Resume'):t('Pausa','Pause'));
      clearTimeout(waiting);
      if(paused) {audio.pause();music.pause();}
      else {
        if(settings.bedtime_music&&!quiet) music.play().catch(()=>{});
        if(speak && !audio.ended) audio.play().catch(()=>{});
        else if(speak) auto();
      }
    }
    const back=control('←',t('Atrás','Back'),()=>page(index-1));
    const hold=control('Ⅱ',t('Pausa','Pause'),pause);
    const forward=control('→',t('Adelante','Next'),()=>page(index+1));
    let quiet=false;
    const musicButton=control('♪',t('Música','Music'),()=>{
      quiet=!quiet;
      musicButton.setAttribute('aria-pressed',String(!quiet));
      if (quiet) music.pause(); else if(!paused) music.play().catch(()=>{});
    });
    musicButton.hidden=!settings.bedtime_music;
    hold.hidden=!speak;
    function end() {
      ended=true;
      clearTimeout(waiting);
      audio.pause();
      music.pause();
      report('progress-'+book.id,100);
      section.classList.add('good-night');
      section.replaceChildren(node('h1','',t('Buenas noches, ','Good night, ')+ui.name+'.'));
      if(speak) {
        audio.src=base+'mochi/audio/end-'+language+'.mp3';
        audio.volume=settings.volume/200;
        audio.play().catch(()=>{});
      }
      waiting=setTimeout(leave,4600);
    }
    function auto() {
      if (disposed||paused||ended||!speak)return;
      clearTimeout(waiting);
      waiting=setTimeout(()=>page(index+1),2000);
    }
    function page(n) {
      if (disposed||ended||n<0) return;
      audio.onended=auto;
      if (n>=book.pages.length) return end();
      clearTimeout(waiting);
      index=n;
      segment=null;
      audio.pause();
      const item=book.pages[index];
      illustration.src=item.file?base+'mochi-play?media='+item.file:artwork(item.art).src;
      back.disabled=index===0;
      ranges=item.times?.[language]||[];
      words=item.text[language].split(/\s+/).map((word,i)=>{
        if(!speak || !ranges[i])return node('span','',word);
        return button(word,()=>{
          clearTimeout(waiting);
          segment=ranges[i][1];
          audio.currentTime=ranges[i][0];
          audio.play().catch(()=>{});
        },'book-word');
      });
      text.replaceChildren(...words);
      if(speak && ranges.length) {
        audio.src=base+'mochi/audio/'+book.id+'-'+(index+1)+'-'+language+'.mp3';
        audio.volume=settings.volume/100;
        if(!paused) audio.play().catch(()=>{});
      }
      report('progress-'+book.id,Math.floor(index/book.pages.length*100));
    }
    function highlight() {
      if(disposed||ended) return;
      const time=audio.currentTime;
      if (segment!==null && time>=segment) {
        segment=null;audio.pause();auto();
      }
      for(let i=0;i<words.length;i++) {
        if(ranges[i]) words[i].classList.toggle('reading',time>=ranges[i][0] && time<ranges[i][1]);
      }
      frame=requestAnimationFrame(highlight);
    }
    let frame=requestAnimationFrame(highlight);
    audio.onended=auto;
    spread.append(illustration,text);
    controls.append(back,hold,forward,musicButton);
    section.append(spread,controls);
    if(settings.bedtime_music)music.play().catch(()=>{});
    if(speak && book.pages[0].times) {
      audio.volume=settings.volume/100;
      audio.src=base+'mochi/audio/intro-'+language+'.mp3';
      audio.onended=()=>{audio.onended=auto;page(0);};
      illustration.src=artwork(book.pages[0].art).src;
      text.textContent=t('Ponte cómodo. Vamos a leer.',"Get cozy. Let's read.");
      audio.play().catch(()=>{audio.onended=auto;page(0);});
    } else page(0);
    stop(()=>{
      disposed=true;
      cancelAnimationFrame(frame);
      clearTimeout(waiting);
      audio.pause();music.pause();
    });
    return section;
  }
  window.MochiBooks={play,checkpoint:()=>window.MochiReader.checkpoint()};
})();
