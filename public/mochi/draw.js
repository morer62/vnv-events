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
      const lesson=node('span','draw-hand','☞');
      lesson.setAttribute('aria-hidden','true');
      let color=0,magic=0,chosen=false,finished=false,part=0,idea=-1,lastHint=Date.now(),width=free?22:42;
      let magicTimer,walkthrough=0;
      const say=(text,after)=>{
        message.textContent=text;
        speak(text,after);
      };
      function choose(i) {
        if (finished) return;
        lastHint=Date.now();
        lesson.remove();
        const name=t(...colors[i].slice(1));
        const alternate=idea>=0 && idea!==i;
        color=i;
        controls.querySelector('[aria-pressed="true"]')?.setAttribute('aria-pressed','false');
        idea=-1;
        swatches.forEach((el,n)=>{
          el.setAttribute('aria-pressed',String(i===n));
          el.classList.remove('suggested');
        });
        const text=alternate?t('¡'+name+'! Me encanta.',name+'! I love it.')
          : !chosen?t('¡'+name+'! Ahora pinta aquí.',name+'! Now paint here.')
          : t('¡'+name+'! Ahora pinta.',name+'! Now paint.');
        say(text);
        if (!chosen && guided) scene.append(lesson);
        chosen=true;
        if (panel.closest('.remote-active')) canvas.focus();
      }
      const box=palette(ui,choose);
      const swatches=Array.from(box.children);
      const guided=galleryItems().filter(item=>item.completed).length<2;
      const undo=button('↶',()=>pad.undo());
      undo.setAttribute('aria-label',t('Deshacer','Undo'));
      const done=button('✓',finish,'draw-done');
      done.setAttribute('aria-label',t('Listo','Done'));
      const pad=board(canvas,{
        ...art,
        strokes:item.strokes,
        tool:()=>({color,width,magic:color===-1?0:magic}),
        started(index) {
          canvas.dataset.painting='1';
          checkpoint=Date.now();
          part=index;
          lastHint=Date.now();
          lesson.remove();
          if (figure.classList.contains('listening')) {
            speak();
            figure.classList.remove('listening');
            window.MochiVoice.stop();
            figure.src=artwork('wave').src;
          }
        },
        completed() {
          canvas.animate([{filter:'brightness(1.25)'},{filter:'none'}],{duration:350});
        },
        changed() {
          delete canvas.dataset.painting;
          ui.store.save(item,canvas);
          lastHint=Date.now();
          if (guided && walkthrough===0 && pad.strokes.length) {
            walkthrough++;
            say(t('¿Otro color? Toca una bolita.','Another color? Tap a circle.'));
            box.append(lesson);
          }
        }
      });
      function suggest() {
        if (finished || pad.painting || document.hidden || document.querySelector('dialog[open]') || Date.now()-lastHint<25000) return;
        lastHint=Date.now();
        if (!item.voice_asked && settings.microphone) {
          item.voice_asked=1;
          ui.store.save(item,canvas);
          figure.src=artwork('listen').src;
          figure.classList.add('listening');
          say(t('¿Qué color quieres?','What color do you want?'),async()=>{
            const heard=await window.MochiVoice.listen(true,4000);
            if (disposed || finished) return;
            figure.classList.remove('listening');
            figure.src=artwork('wave').src;
            if (heard) {
              magic=1+Math.floor(Math.random()*3);
              canvas.classList.add('magic');
              say(t('¡Te escuché! Pincel mágico.','I heard you! Magic brush.'));
              magicTimer=setTimeout(()=>{magic=0;canvas.classList.remove('magic');},30000);
            } else if (ui.phrases) say(t('Quiero azul','I want blue'));
          });
          return;
        }
        if (free) return;
        const index=Math.floor(Math.random()*art.parts.length);
        const target=art.parts[index];
        idea=target.colors[Math.floor(Math.random()*2)];
        const shade=t(...colors[idea].slice(1)).toLowerCase();
        const name=label(target);
        swatches.forEach((el,i)=>el.classList.toggle('suggested',i===idea));
        pad.highlight(index);
        say([
          t('¡Prueba '+shade+' aquí!','Try '+shade+' here!'),
          t('¿Pintamos '+name+' de '+shade+'?','Shall we paint '+name+' '+shade+'?'),
          t('¿De qué color quieres '+name+'?','What color do you want for '+name+'?')
        ][walkthrough++%3]);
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
          swatches[color].focus();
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
        suggest();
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
      if (free) {
        const eraser=button('⌫',()=>{
          color=-1;
          for(const swatch of swatches) swatch.setAttribute('aria-pressed','false');
          eraser.setAttribute('aria-pressed','true');
        });
        eraser.setAttribute('aria-label',t('Goma','Eraser'));
        controls.append(eraser);
        const sizes=node('div','brush-sizes');
        for (const thickness of [8,22,42]) {
          const selector=button('',()=>{
            width=thickness;
            for (const b of sizes.children) b.setAttribute('aria-pressed',String(b===selector));
          });
          selector.setAttribute('aria-label',t('Grosor ','Thickness ')+thickness);
          selector.setAttribute('aria-pressed',String(width===thickness));
          const dot=node('span');
          dot.style.width=thickness/2+'px';
          selector.append(dot);
          sizes.append(selector);
        }
        const guide=button('⋯',()=>{
          const next=guide.getAttribute('aria-pressed')!=='true';
          guide.setAttribute('aria-pressed',String(next));
          pad.guide(next?templates.fish.parts:null);
        });
        guide.setAttribute('aria-label',t('Repasar el dibujo','Trace the picture'));
        guide.setAttribute('aria-pressed','false');
        controls.append(guide);
        scene.append(sizes);
      }
      controls.append(done);
      tools.append(box,figure);
      panel.replaceChildren(controls,scene,tools);
      if (guided) box.append(lesson);
      say(t('¡Toca un color!','Tap a color!'));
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
