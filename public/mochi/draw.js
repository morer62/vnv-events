(() => {
  'use strict';
  const {colors,palette,board}=window.MochiInk;
  const {templates}=window.MochiArt;

  function play(ui) {
    const {node,button,t,speak,artwork,settings,stop,leave,report}=ui;
    const panel=node('section','drawing');
    let disposed=false,clear=()=>{};
    stop(()=>{
      disposed=true;
      clear();
      window.MochiVoice.stop();
      speak();
    });
    const label=art=>t(art.es,art.en);
    function preview(art) {
      const pic=node('canvas');
      const sample=board(pic,art);
      art.parts.forEach((part,i)=>sample.fill(i,part.colors[0]));
      return pic;
    }
    function gallery() {
      clear();
      const title=node('h1','',t('¿Qué dibujamos hoy?','What should we draw today?'));
      title.id='title';
      const list=node('div','draw-list');
      for(const art of Object.values(templates)) {
        const entry=button(label(art),()=>open(art),'draw-choice');
        entry.dataset.art=art.key;
        entry.prepend(preview(art));
        list.append(entry);
      }
      panel.replaceChildren(title,list);
      speak(title.textContent);
    }
    function open(art) {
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
      let color=0,magic=0,chosen=false,finished=false,part=0,idea=-1,lastHint=Date.now();
      let question=false,magicTimer,walkthrough=0;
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
      const guided=ui.album.filter(item=>item.kind==='paint').length<2;
      const undo=button('↶',()=>pad.undo());
      undo.setAttribute('aria-label',t('Deshacer','Undo'));
      const done=button('✓',finish,'draw-done');
      done.setAttribute('aria-label',t('Listo','Done'));
      const pad=board(canvas,{
        ...art,
        tool:()=>({color,width:42,magic}),
        started(index) {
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
          lastHint=Date.now();
          if (guided && walkthrough===0 && pad.strokes.length) {
            walkthrough++;
            say(t('¿Otro color? Toca una bolita.','Another color? Tap a circle.'));
            box.append(lesson);
          }
        }
      });
      function suggest() {
        if (finished || pad.painting || document.hidden || Date.now()-lastHint<25000) return;
        lastHint=Date.now();
        if (!question && settings.microphone) {
          question=true;
          figure.src=artwork('wave').src;
          figure.classList.add('listening');
          say(t('¿Qué color quieres?','What color do you want?'),async()=>{
            const heard=await window.MochiVoice.listen(true,4000);
            if (disposed || finished) return;
            figure.classList.remove('listening');
            if (heard) {
              magic=1+Math.floor(Math.random()*3);
              canvas.classList.add('magic');
              say(t('¡Te escuché! Pincel mágico.','I heard you! Magic brush.'));
              magicTimer=setTimeout(()=>{magic=0;canvas.classList.remove('magic');},30000);
            } else if (ui.phrases) say(t('Quiero azul','I want blue'));
          });
          return;
        }
        const index=Math.floor(Math.random()*art.parts.length);
        const item=art.parts[index];
        idea=item.colors[Math.floor(Math.random()*2)];
        const shade=t(...colors[idea].slice(1)).toLowerCase();
        const name=label(item);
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
        pad.animate();
        report('save-paint',100,{label:label(art),image:canvas.toDataURL('image/png').split(',')[1]});
        say(t('¡Está vivo!','It’s alive!'));
        canvas.classList.add('alive',art.animation);
        scene.classList.add('alive');
        controls.replaceChildren(button(t('Volver','Back'),leave,'draw-back'));
        tools.replaceChildren(artwork('cheer'));
        setTimeout(()=>{
          if (!disposed) say(t('Ya está en tus dibujos.','It’s in your drawings.'));
        },1700);
      }
      canvas.addEventListener('keydown',event=>{
        if (finished) return;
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
      const timer=setInterval(suggest,1000);
      clear=()=>{
        clearInterval(timer);
        clearTimeout(magicTimer);
        window.MochiVoice.stop();
        speak();
      };
      scene.append(canvas,message);
      controls.append(undo,done);
      tools.append(box,figure);
      panel.replaceChildren(controls,scene,tools);
      if (guided) box.append(lesson);
      say(t('¡Toca un color!','Tap a color!'));
    }
    gallery();
    return panel;
  }
  window.MochiDraw={play};
})();
