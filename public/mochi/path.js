(() => {
  'use strict';

  function worlds(names, level, finished, avatar) {
    const row=document.createElement('div');
    row.className='path-worlds';
    names.forEach((name,index)=>{
      const dot=document.createElement('span');
      dot.title=name;
      dot.className=finished || index+1<level?'past':index+1===level?'now':'';
      if (dot.className==='now' && avatar) dot.append(avatar);
      row.append(dot);
    });
    return row;
  }

  function open(ui) {
    const {node,button,artwork,t,speak}=ui;
    const dialog=node('dialog','path-dialog');
    const back=button(t('Volver','Back'),()=>dialog.close(),'path-back');
    const body=node('div','path-body');
    dialog.append(back,body);
    document.body.append(dialog);
    let busy=false, context, tones=[], active=ui.path();
    const stop=()=>{
      tones.forEach(tone=>tone.stop());
      tones=[];
      speak();
    };
    dialog.onclose=()=>{
      stop();
      context?.close().catch(()=>{});
      dialog.remove();
    };
    const title=(text)=>node('h1','',text);
    const choice=(text,fn)=>button(text,fn,'path-action');
    function show(...pieces) {
      body.replaceChildren(...pieces);
      body.scrollTop=0;
      body.querySelector('button')?.focus({preventScroll:true});
    }
    async function move(operation,data={}) {
      if (busy || !dialog.open) return;
      busy=true;
      stop();
      const params=new URLSearchParams({csrf:ui.csrf(),action:'path',operation,revision:active.revision,...data});
      try {
        const response=await fetch(ui.base+'api/mochi/play',{method:'POST',body:params,cache:'no-store'});
        const result=await response.json();
        if (!response.ok || !result.ok) throw new Error();
        ui.update(result.path);
        active=result.path;
        if (dialog.open) render();
      } catch {
        if (dialog.open) show(title(t('Inténtalo de nuevo.','Try again.')),choice(t('¡Vamos!','Let’s go!'),()=>move(operation,data)));
      } finally {busy=false;}
    }
    function beat(sound) {
      if (!sound || !window.AudioContext || !ui.volume()) return;
      context??=new AudioContext();
      context.resume().catch(()=>{});
      const gap=sound==='fast'?.19:.5;
      const volume=(sound==='soft'?.025:.14)*ui.volume();
      for (let i=0;i<4;i++) {
        const start=context.currentTime+.04+i*gap;
        const tone=context.createOscillator(), gain=context.createGain();
        tone.frequency.value=440;
        gain.gain.setValueAtTime(volume,start);
        gain.gain.exponentialRampToValueAtTime(.001,start+.12);
        tone.connect(gain).connect(context.destination);
        tone.start(start);
        tone.stop(start+.13);
        tones.push(tone);
      }
    }
    function trace(q) {
      const canvas=node('canvas','path-trace');
      canvas.width=480;canvas.height=210;
      const ctx=canvas.getContext('2d');
      const shape=q.reading;
      const routes={
        line:[[45,110],[150,110],[240,110],[330,110],[435,110]],
        cross:[[155,105],[240,105],[325,105],[240,105],[240,20],[240,105],[240,190]],
        circle:Array.from({length:13},(_,i)=>[240+80*Math.cos(i*Math.PI/6),105+80*Math.sin(i*Math.PI/6)])
      };
      const points=routes[shape];
      if (!points) {
        const field=node('input','path-write');
        field.autocomplete='off';
        field.autocapitalize='off';
        field.setAttribute('aria-label',q.prompt);
        const submit=choice(t('¡Listo!','Done!'),()=>move('answer',{answer:field.value.normalize('NFC').trim()}));
        field.onkeydown=event=>{if (event.key==='Enter') submit.click();};
        return [title(shape),field,submit];
      }
      ctx.lineCap='round';
      ctx.lineJoin='round';
      ctx.strokeStyle='#c9bdeb';
      ctx.lineWidth=22;
      ctx.beginPath();
      points.forEach(([x,y])=>ctx.lineTo(x,y));
      ctx.stroke();
      let cursor=0;
      const mark=()=>{
        const [x,y]=points[cursor];
        ctx.beginPath();ctx.arc(x,y,13,0,2*Math.PI);
        ctx.fillStyle='#f6c94a';ctx.fill();
      };
      mark();
      canvas.onpointerdown=event=>{
        canvas.setPointerCapture(event.pointerId);
        canvas.onpointermove=e=>{
          if (cursor>=points.length) return;
          const box=canvas.getBoundingClientRect();
          const x=(e.clientX-box.left)*480/box.width,y=(e.clientY-box.top)*210/box.height;
          if (Math.hypot(x-points[cursor][0],y-points[cursor][1])<35) {
            ctx.beginPath();ctx.arc(...points[cursor],10,0,2*Math.PI);ctx.fillStyle='#24765b';ctx.fill();
            cursor++;
            if (cursor===points.length) move('answer',{answer:shape});
            else mark();
          }
        };
        canvas.onpointermove(event);
      };
      return [canvas];
    }
    function question() {
      const q=active.question;
      const options=node('div','path-options');
      const heading=title(q.prompt);
      const repeat=()=> {
        stop();
        const line=q.reading && q.kind==='choice'?q.reading+' '+q.prompt:q.prompt;
        speak(line,()=>beat(q.sound));
      };
      const prompt=choice(t('Oír otra vez','Hear it again'),repeat);
      if (q.kind==='trace') options.append(...trace(q));
      else q.options.forEach((label,i)=>{
        const item=choice(label,()=>move('answer',{answer:i}));
        if (q.images[i]) {
          item.textContent='';
          item.setAttribute('aria-label',label);
          item.append(artwork(q.images[i]));
        }
        if (active.help && q.answer===i) item.classList.add('guided-answer');
        options.append(item);
      });
      const parts=[node('small','path-label',active.world+' · '+active.area)];
      if (q.art) parts.push(artwork(q.art));
      if (q.reading && q.kind!=='trace') parts.push(node('p','path-reading',q.reading));
      if (active.retry) parts.push(node('p','',t('¡Otra vez!','Again!')));
      const tools=node('div','path-tools');
      tools.append(prompt,choice(t('Ayuda','Help'),()=>move('help')),choice(t('Siguiente','Next'),()=>move('skip')));
      show(...parts,heading,options,tools);
      repeat();
    }
    function render() {
      const state=active;
      if (state.question) return question();
      const names=state.worlds;
      const path=worlds(names,state.level,state.finished,artwork('wave'));
      const world=names[state.level-1];
      const say=(message,label,fn)=>{
        show(artwork('wave'),path,title(message),choice(label,fn));
        speak(message);
      };
      if (state.celebration==='again') {
        return say(t('¡Qué bien lo hiciste! Vamos a practicar un poquito más.','You did so well! Let’s practice a little more.'),t('¡Vamos!','Let’s go!'),()=>move('close'));
      }
      if (state.celebration==='practice') return say(t('¡Muy bien!','Well done!'),t('¡Vamos!','Let’s go!'),()=>move('close'));
      if (state.celebration==='placed' || state.celebration==='up') {
        const es=world.startsWith('El ')?'al '+world.slice(3):'a '+world.replace(/^L/,'l');
        return say(t('¡Llegaste '+es+'!','You made it to '+world.replace('The','the')+'!'),t('¡A descubrir!','Let’s explore!'),()=>move('close'));
      }
      if (state.celebration==='finished') return say(t('¡Completaste todo Mochi!','You finished all of Mochi!'),t('Ver mi diploma','See my diploma'),()=>move('close'));
      if (state.finished) {
        const award=node('div','path-diploma');
        award.append(artwork('wave'),node('p','',t('Diploma de Mochi','Mochi Diploma')),title(ui.name),node('p','',t('Completó los 10 niveles','Completed all 10 levels')),path);
        show(award,choice(t('¡A descubrir!','Let’s explore!'),()=>dialog.close()));
        return;
      }
      if (state.placement || state.review) {
        const intro=state.placement?t('¡Vamos a descubrir tu mundo!','Let’s find your world!'):t('Muéstrale a Mochi todo lo que sabes','Show Mochi everything you know');
        return say(intro,t('¡Vamos!','Let’s go!'),()=>move('start',{mode:state.placement?'placement':'review'}));
      }
      const list=node('div','path-practice');
      for (const task of state.practice) {
        const entry=choice(task.label,()=>move('start',{mode:'practice',goal:task.goal,level:task.level}));
        entry.prepend(node('small','',task.area));
        list.append(entry);
      }
      show(path,title(world),list);
      speak(world);
    }
    dialog.showModal();
    render();
  }
  window.MochiPath={open,worlds};
})();
