(() => {
  'use strict';
  // Draw the same food and controls on every device, including TVs without emoji fonts.
  function symbol(name) {
    const canvas=document.createElement('canvas');
    canvas.className='mission-symbol '+name;
    canvas.width=canvas.height=96;
    const pen=canvas.getContext('2d');
    const disk=(x,y,r,color)=>{
      pen.fillStyle=color;
      pen.beginPath();
      pen.arc(x,y,r,0,Math.PI*2);
      pen.fill();
    };
    const line=(color,width,shape)=>{
      pen.strokeStyle=color;
      pen.lineWidth=width;
      pen.lineCap='round';
      pen.beginPath();
      shape();
      pen.stroke();
    };
    if (name==='berry') {
      const red=pen.createLinearGradient(24,26,63,88);
      red.addColorStop(0,'#ff7b76');
      red.addColorStop(1,'#be2649');
      pen.fillStyle=red;
      pen.beginPath();
      pen.moveTo(48,89);
      pen.bezierCurveTo(32,87,-12,15,48,28);
      pen.bezierCurveTo(108,15,64,87,48,89);
      pen.fill();
      for (const [x,y] of [[28,44],[49,40],[66,44],[36,57],[55,57],[47,71]]) disk(x,y,3,'#ffe4a7');
      line('#287352',7,()=>{pen.moveTo(48,30);pen.lineTo(55,10);});
      for (const angle of [-1.25,0,1.25]) {
        pen.beginPath();
        pen.ellipse(48+Math.sin(angle)*15,26+Math.cos(angle)*9,7,16,-angle,0,Math.PI*2);
        pen.fillStyle='#61b551';
        pen.fill();
      }
    } else if (name==='ear') {
      line('#e99364',17,()=>{
        pen.moveTo(22,40);pen.bezierCurveTo(21,4,76,3,73,42);
        pen.bezierCurveTo(72,57,55,60,52,74);pen.quadraticCurveTo(44,94,32,73);
      });
      line('#ffdab0',10,()=>{
        pen.moveTo(22,40);pen.bezierCurveTo(21,4,76,3,73,42);
        pen.bezierCurveTo(72,57,55,60,52,74);pen.quadraticCurveTo(44,94,32,73);
      });
      line('#dc8654',7,()=>{pen.moveTo(38,40);pen.quadraticCurveTo(52,22,57,40);pen.quadraticCurveTo(53,54,43,57);});
    } else {
      disk(48,48,42,'#e89826');
      disk(48,45,40,'#ffdb6a');
      for (const x of [33,63]) {
        disk(x,37,5,'#283450');
        disk(x-1,35,1.5,'white');
        disk(x+(x<48?-9:9),50,6,'#f59d86');
      }
      line('#523043',6,()=>pen.arc(48,48,18,.23,Math.PI-.23));
      disk(53,66,7,'#ff778a');
    }
    return canvas;
  }

  const station = (state,ui) => {
    const {node,artwork,button,t,report,speak,settings,stop,base}=ui;
    const panel=node('section','station');
    const timers=[];
    const effect=new Audio();
    effect.volume=settings.volume/160;
    const sound=key=>{
      effect.src=base+'mochi/audio/'+key+'.mp3';
      effect.play().catch(()=>{});
    };
    stop(()=>{
      timers.forEach(clearTimeout);
      effect.pause();
      window.MochiVoice.stop();
    });
    const title=message=>{
      const heading=node('h1','',message);
      heading.id='title';
      panel.append(heading);
    };
    const tank=node('div','tank');
    tank.append(artwork('station'));
    if (!state.time.limited) tank.append(node('strong','mission-stars','★ '+state.time.stars));
    for(let i=0;i<state.time.refillLimit;i++) {
      tank.append(node('span',i<state.time.refills?'fuel':'fuel used'));
    }
    if (state.phase==='STATION') {
      title(t('La Estación de Mochi',"Mochi's Station"));
      const phrase=t('¿Cuál quieres jugar?','Which one do you want to play?');
      panel.append(tank,node('p','',phrase));
      speak(phrase);
      const choices=node('div','mission-choices');
      for (const [key,label] of Object.entries(state.offers)) {
        const card=button(t(...label),()=>report('mission-start-'+key),'mission-choice');
        card.prepend(artwork(key));
        choices.append(card);
      }
      panel.append(choices);
      return panel;
    }
    if (state.phase==='REWARD') {
      const phrase=state.reward?t('¡Tanque lleno! ¡Vamos a jugar!',"Full tank! Let's play!"):t('¡Lo hicimos!','We did it!');
      title(phrase);
      panel.append(tank);
      if(state.reward) sound('tank');
      speak(phrase);
      const next=state.time.modules.games.seconds!==0?state.favorite:'station';
      const game=window.MochiGames.games[next];
      const play=button(game?t(...game.title):t('Otra misión','Another mission'),()=>report(next),'mission-choice');
      play.prepend(artwork(game?.art||'station'));
      panel.append(play);
      return panel;
    }
    const m=state.mission;
    panel.classList.add('mission',m.game);
    const art=value=>{
      if (value.startsWith('word-')) return artwork(value);
      return node('span','object',value);
    };
    const goal=node('div','mission-goal');
    const animal=artwork(m.game==='pizza'?['cat','penguin','frog'][m.round%3]:m.game);
    animal.className='actor';
    if (m.game!=='scene') goal.append(animal);
    title(m.prompt);
    if (m.step===0 && m.wrong===null && !m.help && (!m.voice || m.game==='pizza') && !m.quiet) speak(m.prompt);
    const board=node('div','mission-board');
    const objects=node('div','mission-pieces');
    const slots=node('div','mission-slots');
    const put=value=>{
      const item=node('span','placed');
      if (m.game==='pizza') item.append(artwork(value));
      else if (m.game==='train') item.append(node('span','wagon',String(value)));
      else if (m.game==='scene') item.append(art(value));
      else item.textContent=value;
      return item;
    };
    for (const value of m.placed) slots.append(put(value));
    if (m.game==='factory') {
      const letters=Array.from(m.target.toUpperCase()).slice(m.step);
      for (const letter of letters) slots.append(node('span','missing',letter));
    }
    if (m.game==='pizza') {
      const oven=artwork('pizza');
      oven.className='oven';
      const plate=node('div','pizza-plate');
      slots.classList.add('dough');
      for (const [i,item] of Array.from(slots.children).entries()) {
        const angle=i*2.4;
        const radius=Math.sqrt(i/Math.max(1,m.placed.length))*35;
        item.style.left=50+Math.cos(angle)*radius+'%';
        item.style.top=50+Math.sin(angle)*radius+'%';
      }
      plate.append(slots);
      goal.append(plate,oven);
    }
    if (m.game==='train') {
      const bridge=node('div','bridge');
      goal.append(bridge);
    }
    if (m.game==='fishing') goal.append(node('span','hook','🪝'));
    if (m.game==='scene') goal.append(node('span','scenery',['🌳','🪨','🌊','🌺'][m.round%4]));
    if (m.game==='factory' && m.shelf.length) {
      const shelf=node('div','factory-shelf');
      for (const object of m.shelf) shelf.append(art(object));
      panel.append(shelf);
    }
    if (m.game==='monster') {
      slots.replaceChildren();
      if (m.done) {
        slots.append(symbol('smile'));
        timers.push(setTimeout(()=>speak(t('¡Ja, ja, ja!','Ha, ha, ha!')),850));
      }
    }
    if (m.done && ['factory','fishing'].includes(m.game)) slots.replaceChildren(art(m.art));
    if (m.done) {
      panel.classList.add('celebrate');
      sound(m.sound);
      if (m.game==='pizza') goal.append(symbol('smile'));
      if (m.game==='factory') goal.append(node('span','steam','☁️'));
      const next=button(m.round+1===m.total?t('Terminar','Finish'):t('Siguiente','Next'),()=>report('mission-next'),'mission-next');
      next.disabled=true;
      objects.append(next);
      timers.push(setTimeout(()=>{
        next.disabled=false;
        next.focus({preventScroll:true});
      },Math.max(m.wait*1000+100,m.game==='pizza'?2700:1250)));
    } else {
      const n=m.placed.length;
      if (m.game==='pizza' && n && m.wrong===null && !m.help) speak(String(n));
      let ready=m.wait===0;
      if (!ready) timers.push(setTimeout(()=>{ready=true;},m.wait*1000+100));
      m.options.forEach((item,index)=>{
        const piece=node('div','mission-piece');
        piece.setAttribute('role','button');
        piece.tabIndex=0;
        if (m.game==='pizza') {
          piece.append(artwork(item));
          piece.setAttribute('aria-label',item==='tomato'?t('Tomate','Tomato'):t('Queso','Cheese'));
        }
        else if (m.game==='monster') {
          const food=node('div','plate');
          for (let i=0;i<Number(item);i++) food.append(symbol('berry'));
          piece.setAttribute('aria-label',item+' '+t(item===1?'fresa':'fresas',item===1?'strawberry':'strawberries'));
          piece.append(food);
        } else if (m.game==='train') {
          piece.append(node('span','wagon',String(item)));
          if (index===0) piece.classList.add('surprise');
          if (m.placed.includes(item)) piece.hidden=true;
        } else if (m.game==='scene') piece.append(art(item));
        else {
          if (m.game==='fishing') piece.append(artwork('fishing'));
          if (m.pictures?.[item]) piece.append(art(m.pictures[item]));
          piece.append(node('span','word-piece',item));
        }
        if (m.hint===index) piece.classList.add('glow');
        if (m.wrong===index) {
          piece.classList.add('wrong');
          if(m.game==='monster') goal.append(symbol('smile'));
        }
        const move=()=>{
          if (!ready) return;
          ready=false;
          report('piece-'+m.round+'-'+m.step+'-'+index);
        };
        let start=null;
        piece.addEventListener('pointerdown',event=>{
          if(!ready || start) return;
          start=event;
          piece.setPointerCapture(event.pointerId);
        });
        piece.addEventListener('pointermove',event=>{
          if(start?.pointerId!==event.pointerId) return;
          piece.style.translate=(event.clientX-start.clientX)+'px '+(event.clientY-start.clientY)+'px';
        });
        piece.addEventListener('pointercancel',()=>{start=null;piece.style.translate='';});
        piece.addEventListener('pointerup',event=>{
          if(start?.pointerId!==event.pointerId) return;
          const distance=Math.hypot(event.clientX-start.clientX,event.clientY-start.clientY);
          start=null;
          piece.style.translate='';
          const box=goal.getBoundingClientRect();
          const hit=event.clientX>=box.left-24 && event.clientX<=box.right+24 && event.clientY>=box.top-24 && event.clientY<=box.bottom+24;
          if (distance<14 || hit || (m.game==='monster' && distance>45)) move();
          else piece.animate([{transform:'scale(.95)'},{transform:'scale(1)'}],180);
        });
        piece.addEventListener('keydown',event=>{
          if (event.key==='Enter'||event.key===' ') {event.preventDefault(); move();}
        });
        objects.append(piece);
      });
    }
    if (m.game!=='pizza') goal.append(slots);
    board.append(goal,objects);
    panel.append(board);
    const controls=node('div','mission-controls');
    const help=button('',()=>{speak(m.prompt); report('mission-help');});
    help.append(symbol('ear'));
    help.setAttribute('aria-label',t('Escuchar','Listen'));
    controls.append(help);
    if(settings.microphone && !m.voice && !m.done) {
      const mic=button('🎙️',async()=>{
        mic.disabled=true;
        speak(m.target,async()=>{
          if(await window.MochiVoice.listen(true,3500)) report('mission-voice');
          else mic.disabled=false;
        });
      });
      mic.setAttribute('aria-label',t('Mi turno','My turn'));
      controls.append(mic);
    }
    if (m.voice) goal.classList.add('big-voice');
    const dots=node('div','mission-dots');
    for(let i=0;i<m.total;i++) dots.append(node('span',i<m.round+Number(m.done)?'filled':''));
    controls.append(dots);
    panel.append(controls);
    if (m.game==='pizza' && m.placed.length && m.wrong===null && !m.help && !m.voice) {
      const last=slots.lastElementChild;
      const index=m.options.indexOf(m.placed.at(-1));
      const source=objects.children[index]||objects.firstElementChild;
      requestAnimationFrame(()=>{
        if (!last?.isConnected || !source || settings.calm || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        const from=source.getBoundingClientRect();
        const to=last.getBoundingClientRect();
        const dx=from.x+from.width/2-to.x-to.width/2;
        const dy=from.y+from.height/2-to.y-to.height/2;
        last.animate([
          {transform:'translate('+dx+'px,'+dy+'px) scale(1.65)'},
          {transform:'translate('+(dx*.5)+'px,'+(dy*.5-45)+'px) scale(1.4)',offset:.56},
          {transform:'translate(0,0) scale(1)'}
        ],{duration:520,easing:'ease-out'});
      });
    }
    return panel;
  };
  window.MochiStation={station};
})();
