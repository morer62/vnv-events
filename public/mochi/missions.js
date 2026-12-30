(() => {
  'use strict';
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
    if (m.step===0 && m.wrong===null && !m.help && !m.voice && !m.quiet) speak(m.prompt);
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
      const pizza=artwork('pizza');
      pizza.className='oven';
      goal.append(pizza);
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
      if (m.done) slots.append(node('span','object','😋'));
    }
    if (m.done && ['factory','fishing'].includes(m.game)) slots.replaceChildren(art(m.art));
    if (m.done) {
      panel.classList.add('celebrate');
      sound(m.sound);
      if (m.game==='pizza') goal.append(node('span','object',['😋','🤩','😜'][m.round%3]));
      if (m.game==='factory') goal.append(node('span','steam','☁️'));
      timers.push(setTimeout(()=>report('mission-next'),m.wait*1000+180));
    } else {
      const n=m.placed.length;
      if (m.game==='pizza' && n && m.wrong===null) speak(String(n));
      let ready=m.wait===0;
      if (!ready) timers.push(setTimeout(()=>{ready=true;},m.wait*1000+100));
      m.options.forEach((item,index)=>{
        const piece=node('div','mission-piece');
        piece.setAttribute('role','button');
        piece.tabIndex=0;
        if (m.game==='pizza') piece.append(artwork(item));
        else if (m.game==='monster') {
          const food=node('span','plate','🍓'.repeat(Number(item)));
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
          if(m.game==='monster') goal.append(node('span','object','😝'));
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
    goal.append(slots);
    board.append(goal,objects);
    panel.append(board);
    const controls=node('div','mission-controls');
    const help=button('👂',()=>{speak(m.prompt); report('mission-help');});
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
    return panel;
  };
  window.MochiStation={station};
})();
