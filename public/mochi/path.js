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
    function beat(sound,bass=false) {
      if (!sound || !window.AudioContext || !ui.volume()) return;
      context??=new AudioContext();
      context.resume().catch(()=>{});
      const [kind,variation]=sound.split('-');
      const variant=Number(variation||0);
      const rhythm=/^[●· ]+$/.test(sound)?sound.split(' '):null;
      const notes=/^[1-7 ]+$/.test(sound)?sound.split(' '):null;
      const meter=kind==='meter3'?3:kind==='meter4'?4:0;
      const gap=kind==='fast'?.19:kind==='slow'?.58:.34;
      const volume=(kind==='soft'?.025:.14)*ui.volume();
      const pitches=[262,294,330,349,392,440,494];
      for (let i=0;i<(meter?meter*3:rhythm?.length||notes?.length||3+variant%4);i++) {
        if (rhythm?.[i]==='·') continue;
        const start=context.currentTime+.04+i*gap;
        const tone=context.createOscillator(), gain=context.createGain();
        tone.frequency.value=notes?pitches[Number(notes[i])-1]:kind==='high'?784:kind==='low'?196:440;
        if (variation) tone.frequency.value=220*2**((variant%12+i%3)/12);
        if (meter) tone.frequency.value=i%meter?330:660;
        if (kind==='high' || kind==='low') tone.frequency.value=(kind==='high'?784:196)*2**(variant/24);
        const harmonics={piano:[1,.48,.28,.14,.07],marimba:[1,0,0,.42],bells:[1,.24,.6,.12,.25],flute:[1,.05,.01],drum:[1,.3,.1,.04]};
        tone.type=kind==='strings'?'sawtooth':kind==='wind'?'sine':kind==='brass'?'square':'triangle';
        if (harmonics[kind]) {
          const partials=harmonics[kind];
          tone.setPeriodicWave(context.createPeriodicWave(new Float32Array(partials.length+1),new Float32Array([0,...partials])));
          if (kind==='drum') {
            tone.frequency.setValueAtTime(150,start);
            tone.frequency.exponentialRampToValueAtTime(45,start+.11);
          }
        }
        gain.gain.setValueAtTime(volume,start);
        gain.gain.exponentialRampToValueAtTime(.001,start+.12);
        tone.connect(gain).connect(context.destination);
        tone.start(start);
        tone.stop(start+.13);
        tones.push(tone);
        if (bass) {
          const low=context.createOscillator(),amp=context.createGain();
          low.frequency.value=i%2?196:131;
          amp.gain.setValueAtTime(.08*ui.volume(),start);
          amp.gain.exponentialRampToValueAtTime(.001,start+.28);
          low.connect(amp).connect(context.destination);
          low.start(start);
          low.stop(start+.3);
          tones.push(low);
        }
      }
    }
    function trace(q) {
      const canvas=node('canvas','path-trace');
      canvas.width=480;canvas.height=210;
      const ctx=canvas.getContext('2d');
      const shape=q.reading;
      if (q.cursive) {
        const field=node('textarea','path-write');
        field.rows=4;
        field.maxLength=400;
        const titleLine=title(shape);
        titleLine.style.fontFamily='cursive';
        const done=choice(t('¡Listo!','Done!'),()=>move('answer',{answer:field.value.normalize('NFC').trim()}));
        return [titleLine,field,done];
      }
      const routes={
        line:[[45,110],[150,110],[240,110],[330,110],[435,110]],
        cross:[[155,105],[240,105],[325,105],[240,105],[240,20],[240,105],[240,190]],
        circle:Array.from({length:13},(_,i)=>[240+80*Math.cos(i*Math.PI/6),105+80*Math.sin(i*Math.PI/6)])
      };
      const points=routes[shape];
      if (points) {
        const offset=(q.variant%4-1.5)*18;
        for (const point of points) point[0]+=offset;
        if (shape==='line') points.forEach((point,i)=>{point[1]+=((q.variant%3)-1)*(i-2)*32;});
        if (q.variant%2) points.reverse();
      }
      if (!points && !q.creative && active.activity_level<=4 && window.MochiWriting) {
        const {TR,cuaderno}=window.MochiWriting;
        const letters=[...shape.normalize('NFC')].filter(c=>c!==' ');
        if (letters.length && letters.length<=24 && letters.every(c=>TR[c])) {
          const rows=[];
          const perLine=innerWidth<600?5:8;
          for (let i=0;i<letters.length;i+=perLine) {
            rows.push(letters.slice(i,i+perLine).map(t=>({t,g:1})));
          }
          canvas.classList.add('path-notebook');
          canvas.setAttribute('aria-label',shape);
          requestAnimationFrame(()=>{
            if (!canvas.isConnected) return;
            cuaderno(canvas,rows,()=>move('answer',{answer:shape}),null,{
              onResize:fn=>{
                const observer=new ResizeObserver(()=>{
                  if (canvas.isConnected) fn();
                  else observer.disconnect();
                });
                observer.observe(canvas);
              }
            });
          });
          return [canvas];
        }
      }
      if (!points) {
        const field=node(q.creative?'textarea':'input','path-write');
        if (q.creative) {
          field.rows=4;
          field.maxLength=1800;
        }
        field.autocomplete='off';
        field.autocapitalize='off';
        field.setAttribute('aria-label',q.prompt);
        const submit=choice(t('¡Listo!','Done!'),()=>move('answer',{answer:field.value.normalize('NFC').trim()}));
        field.onkeydown=event=>{if (!q.creative && event.key==='Enter') submit.click();};
        return q.creative?[field,submit]:[title(shape),field,submit];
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
    function clock(time) {
      const canvas=node('canvas','path-clock');
      canvas.width=canvas.height=240;
      const ctx=canvas.getContext('2d');
      ctx.translate(120,120);
      ctx.fillStyle='#fff';
      ctx.beginPath();
      ctx.arc(0,0,115,0,Math.PI*2);
      ctx.fill();
      ctx.textAlign='center';
      ctx.textBaseline='middle';
      ctx.font='bold 21px Nunito, sans-serif';
      ctx.fillStyle='#203348';
      for (let n=1;n<=12;n++) {
        const angle=n*Math.PI/6;
        ctx.fillText(n,92*Math.sin(angle),-92*Math.cos(angle));
      }
      ctx.lineCap='round';
      const [hour,minute]=time;
      for (const [angle,len,width] of [[(hour+minute/60)*Math.PI/6,52,8],[minute*Math.PI/30,78,5]]) {
        ctx.lineWidth=width;
        ctx.beginPath();
        ctx.moveTo(0,0);
        ctx.lineTo(len*Math.sin(angle),-len*Math.cos(angle));
        ctx.stroke();
      }
      return canvas;
    }
    function staff(position) {
      const canvas=node('canvas','path-clock');
      canvas.width=300;
      canvas.height=180;
      const ctx=canvas.getContext('2d');
      ctx.strokeStyle='#203348';
      ctx.fillStyle='#203348';
      ctx.lineWidth=2;
      for (let i=0;i<5;i++) {
        ctx.beginPath();ctx.moveTo(15,45+i*22);ctx.lineTo(285,45+i*22);ctx.stroke();
      }
      ctx.font='96px serif';
      ctx.fillText('𝄞',20,125);
      const y=133-(position-1)*11;
      ctx.beginPath();ctx.ellipse(176,y,13,9,-.4,0,2*Math.PI);ctx.fill();
      ctx.beginPath();ctx.moveTo(187,y);ctx.lineTo(187,y-54);ctx.stroke();
      return canvas;
    }
    function compose(options) {
      const keys=node('div','path-keys');
      const labels=t(['Do','Re','Mi','Fa','Sol','La','Si'],['C','D','E','F','G','A','B']);
      const strip=node('p','path-reading');
      let entered='';
      const save=choice(t('Guardar','Save'),()=>move('answer',{answer:entered}));
      const update=()=>{
        strip.textContent=Array.from(entered,key=>labels[Number(key)-1]).join(' ');
        save.disabled=entered.length<2;
      };
      labels.forEach((label,i)=>keys.append(choice(label,()=>{
        if (entered.length>=32) return;
        entered+=i+1;
        beat(String(i+1));
        update();
      })));
      const undo=choice(t('Borrar la última','Undo last note'),()=>{entered=entered.slice(0,-1);update();});
      const listen=choice(t('Escuchar','Listen'),()=>{if (entered) beat(entered.split('').join(' '));});
      update();
      options.append(strip,keys,undo,listen,save);
    }
    function piano(q,options) {
      const keys=node('div','path-keys');
      const notes=t(['Do','Re','Mi','Fa','Sol'],['C','D','E','F','G']);
      const colors=['#ffb4ae','#f9d48a','#e3ed9a','#91dac6','#93c2e9'];
      const sequence=q.sound.split(' ').map(Number);
      let entered=[];
      const strip=node('div','path-notes');
      for (const n of sequence) {
        const note=node('span','',notes[n-1]);
        note.style.backgroundColor=colors[n-1];
        strip.append(note);
      }
      notes.forEach((name,i)=>{
        const key=choice(name,()=>{
          if (q.bass) beat(entered.length%2?'5':'1',true);
          beat(String(i+1));
          entered.push(i+1);
          strip.children[entered.length-1].classList.add('played');
          if (entered.length===sequence.length) {
            const matched=entered.join(' ')===q.sound;
            const answer=q.options.findIndex(option=>option===sequence.map(n=>notes[n-1]).join(' '));
            move('answer',{answer:matched?answer:-1});
            entered=[];
          }
        });
        key.style.backgroundColor=colors[i];
        keys.append(key);
      });
      options.append(strip,keys);
    }
    function question() {
      const q=active.question;
      dialog.classList.toggle('path-older',active.activity_level>=7);
      const options=node('div','path-options');
      const heading=title(q.prompt);
      if (q.kind==='trace' && active.activity_level<=4 && !q.creative) {
        heading.textContent=t('Repasa el trazo','Trace the shape');
      }
      const repeat=()=> {
        stop();
        const line=q.reading && ['choice','phrase'].includes(q.kind)?q.reading+' '+q.prompt:q.prompt;
        speak(q.context?q.context+' '+line:line,()=>beat(q.sound,q.bass));
      };
      const prompt=choice(t('Oír otra vez','Hear it again'),repeat);
      if (q.compose) compose(options);
      else if (q.kind==='trace') options.append(...trace(q));
      else if (q.kind==='music' && /^[1-5]( [1-5]){4}$/.test(q.sound)) piano(q,options);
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
      if (q.clock) parts.push(clock(q.clock));
      if (q.staff) parts.push(staff(q.staff));
      if (q.context) parts.push(node('p','path-reading',q.context));
      if (q.reading && q.kind!=='trace') parts.push(node('p','path-reading',q.reading));
      if (active.retry) parts.push(node('p','',t('¡Otra vez!','Again!')));
      const tools=node('div','path-tools');
      tools.append(prompt,choice(t('Ayuda','Help'),()=>move('help')),choice(t('Siguiente','Next'),()=>move('skip')));
      if (q.page && q.reading.includes('\n') && !active.help && !active.retry) {
        const pages=q.reading.split('\n');
        let index=0;
        const turn=()=>{
          const line=pages[index++];
          show(node('p','path-reading',line),choice(t('Pasar la página','Turn the page'),()=>{
            if (index<pages.length) turn();
            else show(heading,options,tools);
          }));
          speak(line);
        };
        turn();
        return;
      }
      if (q.page && !active.help && !active.retry) {
        const page=choice(t('Pasar la página','Turn the page'),()=>{
          show(...parts,heading,options,tools);
          repeat();
        });
        show(...parts,page);
        speak(q.reading+' '+page.textContent);
        return;
      }
      show(...parts,heading,options,tools);
      repeat();
    }
    function render() {
      const state=active;
      if (state.question) return question();
      dialog.classList.toggle('path-older',state.level>=7);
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
