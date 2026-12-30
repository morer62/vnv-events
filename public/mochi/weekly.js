(() => {
  'use strict';

  function play(episode,ui) {
    const {base,node,button,artwork,settings,report,leave,stop,t}=ui;
    const lang=ui.language==='es'?0:1;
    const words=episode.words[lang].slice();
    if (episode.id==='episode-10' && settings.family_word) {
      const names={'papá':'dad','mamá':'mom','abuelo':'grandpa','abuela':'grandma'};
      words[0]=lang?(names[settings.family_word]||settings.family_word):settings.family_word;
    }
    const section=node('section','videos weekly');
    const video=node('video','weekly-video');
    video.playsInline=true;
    video.disablePictureInPicture=true;
    video.disableRemotePlayback=true;
    video.setAttribute('controlslist','nodownload noremoteplayback');
    video.volume=settings.volume/100;
    const media=part=>base+'mochi-play?family_video='+episode.id+'&part='+part;
    video.poster=episode.family?media('cover'):artwork(episode.art[0]).src;
    video.src=episode.family?media('clip'):ui.approved?base+'mochi-play?episode='+encodeURIComponent(episode.id):base+'mochi/videos/preview-'+lang+'.mp4';
    if (episode.legacy) {
      const name=episode.id.startsWith('semana-')?episode.id+'-miniatura':'animales';
      video.poster=base+'mochi/videos/'+name+'.png';
      const captions=node('track');
      captions.kind='captions';
      captions.srclang='es';
      captions.label='Español';
      captions.src=base+'mochi/videos/'+episode.id+'.vtt';
      captions.default=true;
      video.append(captions);
    }
    if (episode.resume) video.addEventListener('loadedmetadata',()=>{
      if (episode.resume<video.duration) video.currentTime=episode.resume;
    },{once:true});
    function picture(i) {
      const image=artwork(episode.art?.[i]||'videos');
      if (episode.family && !episode.art[i]) image.src=media(String(i%3+1));
      return image;
    }
    video.setAttribute('aria-label',episode.title[lang]);
    let disposed=false, waiting=false, timer, index=0, silent=0, audio=null, choices, rings;
    const delay=ms=>new Promise(resolve=>{timer=setTimeout(resolve,ms);});
    const speak=word=>new Promise(resolve=>ui.speak(word,resolve));
    let guidance=ui.guideEnabled?.() ?? true;
    let finishClip=null;
    section.setGuide=enabled=>{
      guidance=enabled;
      if (!guidance && audio && finishClip) {
        audio.pause();
        finishClip();
      }
    };
    function audioClip(name) {
      if (!guidance || disposed) return Promise.resolve();
      return new Promise(resolve=>{
        audio=new Audio(base+'mochi/audio/'+name+'-'+lang+'.mp3');
        audio.volume=settings.volume/100;
        const clip=audio;
        const complete=()=>{
          if (finishClip===complete) finishClip=null;
          clip.onended=clip.onerror=null;
          resolve();
        };
        finishClip=complete;
        clip.onended=clip.onerror=complete;
        clip.play().catch(complete);
      });
    }
    function wordSound(i) {
      if (!episode.audio?.[i] || (episode.id==='episode-10'&&i===0&&settings.family_word!=='papá')) return speak(words[i]);
      return audioClip(episode.audio[i]);
    }
    async function prompt() {
      for (const option of choices.children) option.disabled=true;
      await audioClip('tap');
      if (!disposed) await wordSound(index);
      waiting=false;
      if (!disposed) for (const option of choices.children) option.disabled=false;
    }
    function showOptions() {
      const count=Math.min(words.length,ui.step==='M1'?2:4);
      const options=[index];
      while (options.length<count) {
        const j=Math.floor(Math.random()*words.length);
        if (!options.includes(j)) options.push(j);
      }
      for (let j=options.length-1;j>0;j--) {
        const k=Math.floor(Math.random()*(j+1));
        [options[j],options[k]]=[options[k],options[j]];
      }
      choices.replaceChildren(...options.map(i=>{
        const option=button('',()=>choose(i),'word-choice');
        option.setAttribute('aria-label',words[i]);
        if (ui.guided) option.disabled=true;
        option.append(picture(i));
        return option;
      }));
      waiting=true;
      prompt();
    }
    async function choose(i) {
      if (waiting||disposed) return;
      waiting=true;
      if (i!==index) {
        await wordSound(i);
        if (!disposed) await prompt();
        return;
      }
      choices.replaceChildren(picture(i));
      silent=0;
      await wordSound(index);
      if (disposed) return;
      await audioClip('turn');
      if (disposed) return;
      const mic=settings.microphone;
      let heard=ui.guided?false:await window.MochiVoice.listen(mic,3500);
      while (!heard && !disposed && mic && ++silent<3) {
        await delay(300);
        if (disposed) return;
        if (guidance) await audioClip('again');
        if (disposed) return;
        await wordSound(index);
        if (disposed) return;
        heard=await window.MochiVoice.listen(true,3500);
      }
      if (disposed) return;
      if (!heard && mic) await wordSound(index);
      if (disposed) return;
      rings.children[index].classList.add('filled');
      if (heard) {
        rings.children[index].append(node('span','star'));
        await audioClip('success');
      }
      if (disposed) return;
      report('word-'+(index+1),Number(heard));
      index++;
      if (index<words.length) showOptions();
      else {
        ui.finish(section,()=>ui.replay());
        if (!ui.guided) await audioClip('finish');
      }
    }
    async function challenge() {
      if (disposed) return;
      video.pause();
      if (ui.expired?.()) {
        report('video-complete');
        return;
      }
      if (!words.length) {
        report('video-complete');
        ui.finish(section,()=>ui.replay());
        audio=new Audio(base+'mochi/audio/dj-clap.mp3');
        audio.volume=settings.volume/100;
        audio.play().catch(()=>{});
        return;
      }
      section.classList.add('practice');
      rings=node('div','word-rings');
      for(let i=0;i<words.length;i++) {
        const ring=node('span','ring');
        ring.append(picture(i));
        rings.append(ring);
      }
      choices=node('div','word-choices');
      section.replaceChildren(rings,choices);
      await audioClip('voice');
      if (!disposed) showOptions();
    }
    video.addEventListener('ended',challenge,{once:true});
    const play=button('▶',()=>video.play().catch(()=>{}),'play-video');
    play.setAttribute('aria-label',t('Reproducir','Play'));
    play.hidden=true;
    video.addEventListener('playing',()=>{play.hidden=true;});
    video.addEventListener('pause',()=>{if(!video.ended)play.hidden=false;});
    video.addEventListener('error',()=>{if (ui.guided) challenge(); else play.hidden=false;});
    video.addEventListener('timeupdate',()=>{if(video.duration)ui.progress(Math.floor(video.currentTime/video.duration*45));});
    section.append(video,play);
    const start=()=>{ if (!disposed) video.play().catch(()=>{play.hidden=false;}); };
    if (ui.guided) start();
    else if (guidance) ui.speak(episode.title[lang],start);
    else start();
    stop(()=>{
      disposed=true;
      clearTimeout(timer);
      video.pause();
      video.removeAttribute('src');
      video.load();
      audio?.pause();
      finishClip?.();
      window.MochiVoice.stop();
      ui.speak();
    });
    return section;
  }
  window.MochiWeekly={play};
})();
