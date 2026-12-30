(() => {
  'use strict';
  const pads=['kick','hat','bass','melody','clap','bubble','shake','horn'];
  const colors=['#ef8761','#66c7e9','#f3c752','#ae83eb','#f184af','#6fd4cd','#98cd7c','#ffb067'];
  const labels=[['Bombo','Kick'],['Platillos','Cymbals'],['Bajo','Bass'],['Melodía','Melody'],
    ['Palmas','Claps'],['Burbujas','Bubbles'],['Maracas','Maracas'],['Trompeta','Trumpet']];
  // All loops share a 16-step bar. Melodic tones use C major pentatonic.
  const rhythms=[
    {icon:'🎉',title:['Fiesta','Party'],pattern:[[0,4,8,12],[2,6,10,14],[0,3,6,8,11,14],[0,2,5,8,10,14],[4,12],[3,7,11,15],[1,5,9,13],[6,14]]},
    {icon:'🌴',title:['Tropical','Tropical'],pattern:[[0,6,10],[0,4,8,12],[0,5,8,13],[0,3,6,10,12],[4,12],[3,11],[1,3,5,7,9,11,13,15],[3,9,14]]},
    {icon:'🌙',title:['Suave','Soft'],pattern:[[0,8],[4,12],[0,8],[0,4,8,12],[8],[6,14],[2,10],[4,12]]},
  ];
  const notes=[[0],[0],[0,7,0,12],[0,4,7,9,7,4],[0],[0,7,12],[0],[0,7,4]];
  const stepSeconds=.15;
  const gains=[.42,.13,.26,.22,.15,.12,.10,.16];

  function play(ui,recording=null) {
    const {node,button,artwork,t,settings,base,stop,speak,report}=ui;
    const panel=node('section','dj-booth');
    const heading=node('h1','',t('¡Sube el ritmo, ','Turn it up, ')+ui.name+'!');
    heading.id='title';
    const stage=node('div','dj-stage');
    const performers=node('div','dj-band');
    const desk=node('div','dj-desk');
    const grid=node('div','dj-pads');
    const controls=node('div','dj-tools');
    const status=node('p','dj-status');
    status.setAttribute('aria-live','polite');
    const mixer=node('div','dj-rhythms');
    const active=new Set();
    const pending=new Set();
    const punches=[];
    const samples={};
    const padButtons=[];
    let interval,chorus=0,disposed=false,ready=false;
    let step=0,when=0,theme=settings.calm?2:0,nextTheme=theme,cursor=0;
    let replay=recording?JSON.parse(recording):null;
    const figure=artwork('dj');
    figure.className='dj-host';
    stage.append(figure,performers);
    panel.append(heading,stage,mixer,desk,controls,status);
    const ctx=new AudioContext();
    const context=ctx;
    const master=ctx.createGain();
    master.gain.value=.48*settings.volume/100;
    const filter=ctx.createBiquadFilter();
    filter.type='lowpass';
    filter.frequency.value=12500;
    const limiter=ctx.createDynamicsCompressor();
    limiter.threshold.value=-14;
    limiter.knee.value=9;
    limiter.ratio.value=10;
    filter.connect(limiter).connect(master).connect(ctx.destination);

    const load=async key=>{
      const response=await fetch(base+'mochi/audio/dj-'+key+'.mp3');
      if (!response.ok) throw Error('Audio');
      samples[key]=await context.decodeAudioData(await response.arrayBuffer());
    };
    Promise.all(pads.filter(key=>key!=='bass').map(load)).then(()=>{
      ready=true;
      playButton?.removeAttribute('disabled');
    }).catch(()=>{status.textContent=t('Toca de nuevo para escuchar.','Tap again to listen.');});
    let playButton=null;
    function wake() {
      if (disposed) return;
      context.resume().catch(()=>{});
      if (interval) return;
      when=context.currentTime+.035;
      interval=setInterval(schedule,25);
      schedule();
    }
    function sample(key,at,rate,volume,limit=1) {
      const buffer=samples[key];
      if (!buffer) return;
      const source=context.createBufferSource();
      source.buffer=buffer;
      source.playbackRate.value=rate;
      const gain=context.createGain();
      const end=at+Math.min(limit,buffer.duration/rate);
      gain.gain.setValueAtTime(volume,at);
      gain.gain.setTargetAtTime(0,Math.max(at,end-.07),.014);
      source.connect(gain).connect(filter);
      source.start(at);
      source.stop(end);
    }
    function toggle(i) {
      if (active.has(i)) active.delete(i);
      else active.add(i);
      padButtons[i]?.classList.remove("queued");
      padButtons[i]?.setAttribute('aria-pressed',String(active.has(i)));
      const dancer=performers.querySelector('[data-pad="'+i+'"]');
      if (dancer) dancer.remove();
      else {
        const character=artwork('dj-'+pads[i]);
        character.dataset.pad=i;
        character.style.setProperty('--beat',stepSeconds*4+'s');
        performers.append(character);
      }
    }
    function schedule() {
      if (disposed || !ready || document.hidden || context.state!=='running') return;
      if (when<context.currentTime) when=context.currentTime+.02;
      while (when<context.currentTime+.09) {
        const position=step%16;
        if (!position) theme=nextTheme;
        if (replay) {
          while (cursor<replay.length && replay[cursor][0]<=Math.round(step*stepSeconds*1000)) {
            toggle(replay[cursor++][1]);
          }
          if (cursor===replay.length && !active.size) {
            clearInterval(interval);
            interval=null;
            playButton.disabled=false;
            return;
          }
        } else {
          for (const i of pending) {
            toggle(i);
            punches.push([Math.round(step*stepSeconds*1000),i]);
          }
          pending.clear();
        }
        for (const i of active) {
          const pattern=rhythms[theme].pattern[i];
          const index=pattern.indexOf(position);
          if (index<0) continue;
          const semitone=notes[i][index%notes[i].length];
          const source=i===2?'melody':pads[i];
          const octave=i===2 ? .25 : i===7 ? .5 : 1;
          const rate=octave*Math.pow(2,semitone/12);
          sample(source,when,rate,gains[i],i===2 ? .54 : .46);
        }
        if (chorus && position%2===0) {
          for (const rate of [.31,.39,.46]) sample('bubble',when,rate,.08,.28);
          chorus--;
          if (!chorus) panel.classList.remove('singing');
        }
        step++;
        when+=stepSeconds;
      }
    }
    function platter(index) {
      const disk=node('div','dj-disc');
      disk.setAttribute('role','slider');
      disk.tabIndex=0;
      disk.setAttribute('aria-label',index?t('Filtro','Filter'):t('Disco','Scratch'));
      disk.setAttribute('aria-valuemin','0');
      disk.setAttribute('aria-valuemax','100');
      disk.setAttribute('aria-valuenow','50');
      disk.append(node('span','disc-label',index?'🎚️':'🎵'));
      let turn=0,last=null,pointer=null,played=0;
      function rotate(delta) {
        turn+=delta;
        disk.style.transform='rotate('+turn+'deg)';
        if (index) {
          const value=Math.max(0,Math.min(100,Number(disk.getAttribute('aria-valuenow'))+delta/3));
          disk.setAttribute('aria-valuenow',String(Math.round(value)));
          filter.frequency.setTargetAtTime(350*Math.pow(38,value/100),context.currentTime,.02);
        } else if (context.currentTime-played>.05) {
          played=context.currentTime;
          sample('hat',played,.45+Math.min(2,Math.abs(delta)*.05),.22,.13);
        }
      }
      const angle=event=>{
        const box=disk.getBoundingClientRect();
        return Math.atan2(event.clientY-box.y-box.height/2,event.clientX-box.x-box.width/2)*180/Math.PI;
      };
      disk.addEventListener('pointerdown',event=>{
        wake();
        pointer=event.pointerId;
        last=angle(event);
        disk.setPointerCapture(pointer);
      });
      disk.addEventListener('pointermove',event=>{
        if (pointer!==event.pointerId) return;
        const current=angle(event);
        rotate((current-last+540)%360-180);
        last=current;
      });
      disk.addEventListener('lostpointercapture',()=>{pointer=null;});
      disk.addEventListener('keydown',event=>{
        if (!['ArrowUp','ArrowDown','ArrowLeft','ArrowRight'].includes(event.key)) return;
        event.preventDefault();
        wake();
        rotate(['ArrowUp','ArrowRight'].includes(event.key)?15:-15);
      });
      return disk;
    }

    function confetti() {
      const party=button('🎊',()=>{
        party.disabled=true;
        const shower=node('div','dj-confetti');
        for(let i=0;i<64;i++) {
          const bit=node('i');
          bit.style.left=Math.random()*100+'%';
          bit.style.backgroundColor=colors[i%8];
          bit.style.animationDelay=Math.random()*.55+'s';
          shower.append(bit);
        }
        stage.append(shower);
        setTimeout(()=>shower.remove(),3000);
        setTimeout(()=>{party.disabled=false;},15000);
      });
      party.setAttribute('aria-label',t('Confeti','Confetti'));
      controls.append(party);
    }

    function choose(i) {
      wake();
      nextTheme=i;
      Array.from(mixer.children).forEach((item,index)=>item.setAttribute('aria-pressed',String(i===index)));
    }
    rhythms.forEach((rhythm,i)=>{
      const style=button(rhythm.icon,()=>choose(i),'dj-style');
      style.setAttribute('aria-pressed',String(i===theme));
      style.setAttribute('aria-label',t(...rhythm.title));
      mixer.append(style);
    });
    pads.forEach((key,i)=>{
      const tile=node('button','dj-pad');
      tile.type='button';
      tile.style.setProperty('--pad',colors[i]);
      tile.setAttribute('aria-label',t(...labels[i]));
      tile.setAttribute('aria-pressed','false');
      tile.append(artwork('dj-'+key));
      const press=()=>{
        wake();
        if (pending.has(i)) pending.delete(i);
        else pending.add(i);
        tile.classList.toggle('queued',pending.has(i));
      };
      tile.addEventListener('pointerdown',event=>{event.preventDefault();press();});
      tile.addEventListener('click',event=>{if (!event.detail) press();});
      tile.disabled=!!replay;
      grid.append(tile);
      padButtons.push(tile);
    });
    desk.append(platter(0),grid,platter(1));
    if (recording) {
      playButton=button('▶ '+t('Escuchar','Play'),()=>{
        cursor=step=0;
        playButton.disabled=true;
        for (const i of [...active]) toggle(i);
        wake();
      });
      playButton.disabled=true;
      controls.append(playButton);
    } else {
      if (settings.microphone) {
        const listen=button('🎙️ '+t('¡Canta conmigo!','Sing with me!'),()=>{
          wake();
          listen.disabled=true;
          speak(t('¡Canta conmigo!','Sing with me!'),async()=>{
            if (disposed) return;
            const heard=await window.MochiVoice.listen(true,3200);
            if (disposed) return;
            if (heard) {
              chorus=6;
              panel.classList.add('singing');
            }
            listen.disabled=false;
          });
        });
        controls.append(listen);
      }
      if (!settings.calm) confetti();
      const save=button('♫ '+t('Guardar en Mi libro','Save to My Book'),()=>{
        if (!punches.length || save.disabled) return;
        save.disabled=true;
        const end=Math.ceil((step+1)/16)*16*stepSeconds*1000;
        const sequence=[...punches,...[...active].map(i=>[Math.round(end),i])];
        report('save-dj',0,{sequence:JSON.stringify(sequence)});
      });
      save.classList.add('dj-save');
      controls.append(save);
    }
    const onVisibility=()=>{
      if (document.hidden) context.suspend().catch(()=>{});
      else if (interval) context.resume().catch(()=>{});
    };
    document.addEventListener('visibilitychange',onVisibility);
    stop(()=>{
      disposed=true;
      clearInterval(interval);
      document.removeEventListener('visibilitychange',onVisibility);
      window.MochiVoice.stop();
      context.close().catch(()=>{});
      speak();
    });
    speak(heading.textContent);
    return panel;
  }
  window.MochiDJ={play};
})();
