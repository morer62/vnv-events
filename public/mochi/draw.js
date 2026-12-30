(() => {
  'use strict';
  const {colors,palette,board}=window.MochiInk;
  const {templates}=window.MochiArt;
  let returnTo=null;

  function preview(art) {
    const pic=document.createElement('canvas');
    const sample=board(pic,art);
    art.parts.forEach((part,i)=>sample.fill(i,part.colors[0]));
    return pic;
  }
  function play(ui) {
    const {node,button,t,speak,artwork,settings,stop}=ui;
    window.MochiArt.include(ui.templates||[]);
    const panel=node('section','drawing');
    let disposed=false,clear=()=>{};
    stop(()=>{
      disposed=true;
      returnTo=null;
      clear();
      window.MochiVoice.stop();
      speak();
    });
    const label=art=>t(art.es,art.en);
    const blank={key:'blank',es:'Mi hoja en blanco',en:'My blank page',parts:[],animation:'blank'};
    const galleryItems=()=>ui.store.gallery(ui.album);
    const previewImage=item=>{
      const img=node('img');
      img.alt='';
      img.src=item.preview?'data:image/png;base64,'+item.preview:ui.base+'mochi-play?drawing='+item.id;
      return img;
    };
    let page=0,lastDrawing='';
    function gallery() {
      clear();
      returnTo=null;
      const title=node('h1','',t('¿Qué dibujamos hoy?','What should we draw today?'));
      title.id='title';
      const list=node('div','draw-list');
      const canDraw=navigator.maxTouchPoints>0 || matchMedia('(any-pointer: fine), (any-pointer: coarse)').matches;
      if (canDraw) {
        const sheet=button(label(blank),()=>open(blank),'draw-choice');
        sheet.dataset.art='blank';
        const paper=preview(blank);
        const ctx=paper.getContext('2d');
        ctx.lineWidth=16;
        ctx.strokeStyle=colors[6][0];
        ctx.stroke(new Path2D('M85 280 Q110 130 202 245 T367 155'));
        sheet.prepend(paper);
        list.append(sheet);
      }
      const choices=Object.values(templates);
      const capacity=matchMedia('(max-width:460px)').matches?4:6;
      const pageCount=Math.ceil(choices.length/capacity);
      page=Math.min(page,pageCount-1);
      for(const art of choices.slice(page*capacity,(page+1)*capacity)) {
        const entry=button(label(art),()=>open(art),'draw-choice');
        if (art.key===lastDrawing) entry.classList.add('just-played');
        entry.dataset.art=art.key;
        entry.prepend(preview(art));
        list.append(entry);
      }
      const history=button(t('Mis dibujos','My drawings'),wall,'draw-choice');
      history.dataset.art='history';
      history.prepend(artwork('drawn'));
      list.append(history);
      const navigation=node('div','draw-pages');
      for (const [step,text] of [[-1,t('← Atrás','← Back')],[1,t('Más →','More →')]]) {
        if (page+step<0 || page+step>=pageCount) continue;
        navigation.append(button(text,()=>{page+=step;gallery();}));
      }
      panel.replaceChildren(title,list,navigation);
      speak(title.textContent);
    }
    function wall() {
      clear();
      returnTo=gallery;
      const title=node('h1','',t('Mis dibujos','My drawings'));
      title.id='title';
      const list=node('div','draw-wall');
      for (const item of galleryItems()) {
        const picture=previewImage(item);
        const caption=item.label+(item.completed?'':t(' · Continuar',' · Continue'));
        const frame=button(caption,async()=>{
          if (item.completed || !item.drawing_id) {
            const view=previewImage(item);
            view.className='draw-full';
            returnTo=wall;
            panel.replaceChildren(view);
            return;
          }
          try {
            const data=await ui.store.read(item.drawing_id);
            if (!disposed) open(data.template==='blank'?blank:templates[data.template],{...data,label:item.label});
          } catch {
            speak(t('Inténtalo de nuevo.','Try again.'));
          }
        },'draw-frame');
        frame.prepend(picture);
        list.append(frame);
      }
      if (!list.children.length) list.append(node('p','',t('¡Vamos a pintar!','Let’s paint!')));
      panel.replaceChildren(title,list);
      speak(title.textContent);
    }
    function open(art, saved=null) {
      if (!art) return;
      lastDrawing=art.key;
      returnTo=gallery;
      const free=art===blank;
      const item=saved||{
        drawing_id:crypto.randomUUID(),template:art.key,label:label(art),strokes:[],version:0,completed:0
      };
      const canvas=node('canvas','workpad');
      canvas.tabIndex=0;
      canvas.setAttribute('aria-label',label(art));
      const message=node('p','draw-message');
      message.setAttribute('role','status');
      const figure=artwork('wave');
      const scene=node('div','draw-scene');
      const tools=node('div','draw-tools');
      const controls=node('div','draw-controls');
      let color=4,finished=false,part=0,idea=-1,width=10,magic=0,magicTimer;
      const say=text=>{
        message.textContent=text;
        speak(text);
      };
      function choose(i) {
        if (finished) return;
        clearHint();
        const name=t(...colors[i].slice(1));
        color=i;
        eraser.setAttribute('aria-pressed','false');
        swatches.forEach((el,n)=>{
          el.setAttribute('aria-pressed',String(i===n));
          el.classList.remove('suggested');
        });
        say(name);
        if (panel.closest('.remote-active')) canvas.focus();
      }
      const box=palette(ui,choose);
      const swatches=Array.from(box.children);
      swatches[color].setAttribute('aria-pressed','true');
      const undo=button('↶',()=>pad.undo());
      undo.setAttribute('aria-label',t('Deshacer','Undo'));
      const done=button('✓',finish,'draw-done');
      done.setAttribute('aria-label',t('Listo','Done'));
      const pad=board(canvas,{
        ...art,
        strokes:item.strokes,
        tool:()=>({color,width:color===-1?Math.max(16,width):width,magic:color===-1?0:magic}),
        started(index) {
          canvas.dataset.painting='1';
          checkpoint=Date.now();
          part=index;
          clearHint();
        },
        changed() {
          delete canvas.dataset.painting;
          ui.store.save(item,canvas);
        }
      });
      function clearHint() {
        idea=-1;
        if (figure.classList.contains('listening')) {
          figure.classList.remove('listening');
          figure.src=artwork('wave').src;
          window.MochiVoice.stop();
        }
        pad.highlight(-1);
        controls.querySelector('.draw-hint')?.setAttribute('aria-pressed','false');
        swatches.forEach(el=>el.classList.remove('suggested'));
        message.textContent='';
        speak();
      }
      async function magicBrush() {
        if (finished || pad.painting || figure.classList.contains('listening')) return;
        clearHint();
        item.voice_asked=1;
        ui.store.save(item,canvas);
        figure.src=artwork('listen').src;
        figure.classList.add('listening');
        message.textContent=t('¿Qué color quieres?','What color do you want?');
        const heard=await window.MochiVoice.listen(true,4000);
        if (disposed || finished || !figure.classList.contains('listening')) return;
        clearHint();
        if (!heard) return;
        magic=1+Math.floor(Math.random()*3);
        canvas.classList.add('magic');
        say(t('¡Pincel mágico!','Magic brush!'));
        clearTimeout(magicTimer);
        magicTimer=setTimeout(()=>{magic=0;canvas.classList.remove('magic');},30000);
      }
      function suggest() {
        if (finished || pad.painting || free) return;
        controls.querySelector('.draw-hint').setAttribute('aria-pressed','true');
        const index=Math.floor(Math.random()*art.parts.length);
        const target=art.parts[index];
        idea=target.colors[Math.floor(Math.random()*2)];
        const shade=t(...colors[idea].slice(1)).toLowerCase();
        const name=label(target);
        swatches.forEach((el,i)=>el.classList.toggle('suggested',i===idea));
        pad.highlight(index);
        say(t('¿Pintamos '+name+' de '+shade+'?','Shall we paint '+name+' '+shade+'?'));
      }
      function finish() {
        if (finished) return;
        pad.end();
        finished=true;
        clear();
        item.completed=1;
        pad.highlight(-1);
        ui.store.save(item,canvas,true);
        pad.animate();
        say(free?t('¡Qué lindo! ¿Qué es?','Beautiful! What is it?'):t('¡Está vivo!','It’s alive!'));
        canvas.classList.add('alive',art.animation);
        scene.dataset.animation=art.animation;
        scene.classList.add('alive');
        controls.replaceChildren();
        tools.replaceChildren(artwork('cheer'));
        setTimeout(()=>{
          if (!disposed) say(t('Ya está en tus dibujos.','It’s in your drawings.'));
        },1700);
      }
      canvas.addEventListener('keydown',event=>{
        if (finished || free) return;
        const key=event.key;
        if (key.startsWith('Arrow')) {
          part=(part+(key==='ArrowRight'||key==='ArrowDown'?1:-1)+art.parts.length)%art.parts.length;
          pad.highlight(part);
          say(label(art.parts[part]));
        } else if (['OK','Enter',' '].includes(key)) {
          pad.fill(part,color);
        } else if (['ColorF0Red','c','Color'].includes(key)) {
          swatches[Math.max(0,color)].focus();
        } else return;
        event.preventDefault();
        event.stopPropagation();
      });
      const hide=()=>{
        if (pad.painting) pad.end();
        ui.store.flush();
      };
      const visibility=()=>{if (document.hidden) hide();};
      document.addEventListener('visibilitychange',visibility);
      addEventListener('pagehide',hide);
      let checkpoint=Date.now();
      const timer=setInterval(()=>{
        if (pad.painting && Date.now()-checkpoint>=5000) {
          ui.store.save(item,canvas,true);
          checkpoint=Date.now();
        }
      },1000);
      clear=()=>{
        pad.end();
        ui.store.flush();
        document.removeEventListener('visibilitychange',visibility);
        removeEventListener('pagehide',hide);
        clearInterval(timer);
        clearTimeout(magicTimer);
        window.MochiVoice.stop();
        speak();
      };
      scene.append(canvas,message);
      controls.append(undo);
      const eraser=button('⌫',()=>{
        clearHint();
        color=-1;
        for (const swatch of swatches) swatch.setAttribute('aria-pressed','false');
        eraser.setAttribute('aria-pressed','true');
        say(t('Borrador','Eraser'));
      },'draw-eraser');
      eraser.setAttribute('aria-label',t('Borrador','Eraser'));
      eraser.setAttribute('aria-pressed','false');
      controls.append(eraser);
      const sizes=node('div','brush-sizes');
      for (const thickness of [5,10,18]) {
        const selector=button('',()=>{
          width=thickness;
          for (const b of sizes.children) b.setAttribute('aria-pressed',String(b===selector));
        });
        selector.setAttribute('aria-label',t('Grosor ','Thickness ')+thickness);
        selector.setAttribute('aria-pressed',String(width===thickness));
        const dot=node('span');
        dot.style.width=thickness+'px';
        selector.append(dot);
        sizes.append(selector);
      }
      if (!free) {
        const hint=button('?',()=>{
          if (idea>=0) clearHint();
          else suggest();
        },'draw-hint');
        hint.setAttribute('aria-label',t('Pista','Hint'));
        hint.setAttribute('aria-pressed','false');
        controls.append(hint);
      }
      if (free) {
        const guide=button('⋯',()=>{
          const next=guide.getAttribute('aria-pressed')!=='true';
          guide.setAttribute('aria-pressed',String(next));
          pad.guide(next?templates.fish.parts:null);
        });
        guide.setAttribute('aria-label',t('Repasar el dibujo','Trace the picture'));
        guide.setAttribute('aria-pressed','false');
        controls.append(guide);
      }
      controls.append(done);
      tools.append(box,sizes);
      if (settings.microphone) {
        const voice=button('',magicBrush,'magic-brush');
        voice.setAttribute('aria-label',t('Pincel mágico','Magic brush'));
        voice.append(figure);
        tools.append(voice);
      } else tools.append(figure);
      panel.replaceChildren(controls,scene,tools);
      say(t('¡A pintar!','Let’s paint!'));
    }
    gallery();
    return panel;
  }
  window.MochiDraw={play,icon:()=>preview(templates.fish),back(){
    if (!returnTo) return false;
    returnTo();
    return true;
  }};
})();
