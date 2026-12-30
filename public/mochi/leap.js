(() => {
  'use strict';
  const delta={L:[-1,0],R:[1,0],U:[0,-1],D:[0,1]};
  const arrows={ArrowLeft:'L',ArrowRight:'R',ArrowUp:'U',ArrowDown:'D'};
  const sprites={H:'leaf',P:'rock',T:'turtle',I:'ice-cube',F:'bud'};
  const jumpMs=160;
  const cell=(x,y)=>x+':'+y;
  function play(ui) {
    const {node,button,artwork,settings,challenge,t,report,stop,speak,base}=ui;
    const board=challenge.board;
    const easy=settings.mode==='easy';
    const grid=board.tablero;
    const width=grid[0].length,height=grid.length;
    const panel=node('section','adventure pond');
    const canvas=node('canvas');
    canvas.tabIndex=0;
    canvas.setAttribute('aria-label',t('Salta hojas','Lily Leap'));
    const ctx=canvas.getContext('2d',{alpha:false});
    const label=board.nivel>60?t('Estanque infinito','Endless Pond'):t('Nivel ','Level ')+board.nivel;
    const header=node('div','pond-head');
    const select=button(label,()=>showLevels(),'pond-level');
    const watch=node('span','pond-watch');
    const target=node('span','pond-target','★ '+board.estrella_seg+' s');
    header.append(select);
    if (!easy) header.append(watch,target);
    const banner=node('div','pond-message');
    banner.hidden=true;
    const helper=node('div','pond-helper');
    helper.hidden=true;
    const prompt=node('span');
    helper.append(artwork('penguin'),prompt);
    const levels=node('div','pond-levels');
    levels.hidden=true;
    const images={};
    for(const name of [...Object.values(sprites),'flower','leap']) images[name]=artwork(name);
    const plop=new Audio(base+'mochi/audio/pop.mp3');
    const cheer=new Audio(base+'mochi/audio/cheer.mp3');
    plop.volume=cheer.volume=settings.volume/140;
    let audio,pluck,frame,disposed=false,locked=false,offered=challenge.help;
    let x,y,started,previous,leaves,falls=challenge.falls,step=0,last,held='',queue=[],moveLog=[],sink=new Map();
    let w,h,size,ox,oy,drip=null,fallenAt=-Infinity,winning=false,delay=0;
    let from=null,repeatOn=false,attempted=false;
    const path=[];
    const startY=grid.findIndex(row=>row.includes('S')),startX=grid[startY].indexOf('S');
    const initial=grid.join('').split('H').length-1;
    const position=(i,j)=>[ox+(i+.5)*size,oy+(j+.5)*size];
    function reset() {
      x=startX;y=startY;
      leaves=initial;started=null;step=0;previous=null;last=-Infinity;
      sink.clear();queue=[];moveLog=[];held='';from=null;
      locked=false;drip=null;banner.hidden=true;attempted=false;
      watch.textContent='0 s';
    }
    reset();
    function showLevels() {
      levels.hidden=!levels.hidden;
      if (!levels.hidden) {
        held='';queue=[];
        levels.replaceChildren();
        for (const row of challenge.won) {
          const choice=button(row.level+(row.star?' ★':''),()=>report('leap-level-'+row.level));
          levels.append(choice);
        }
        levels.append(button(t('Continuar','Continue'),()=>report('leap-level-'+challenge.level)));
        levels.firstElementChild?.focus();
      } else canvas.focus();
    }
    function resize() {
      const bounds=canvas.getBoundingClientRect();
      w=bounds.width;h=bounds.height;
      if (!w||!h) return;
      const ratio=Math.min(2,window.devicePixelRatio||1);
      canvas.width=Math.round(w*ratio);
      canvas.height=Math.round(h*ratio);
      ctx.setTransform(ratio,0,0,ratio,0,0);
      size=Math.min((w-22)/width,(h-16)/height,132);
      ox=(w-width*size)/2;
      oy=(h-height*size)/2;
    }
    function draw(name,cx,cy,scale=1) {
      const img=images[name];
      const d=size*scale;
      if(img.naturalWidth) ctx.drawImage(img,cx-d/2,cy-d/2,d,d);
    }
    function ring(cx,cy,r,color) {
      ctx.strokeStyle=color;
      ctx.lineWidth=Math.max(1,size*.022);
      ctx.beginPath();ctx.arc(cx,cy,r,0,Math.PI*2);ctx.stroke();
    }
    function paint(now) {
      const elapsed=started===null?0:now-started;
      ctx.fillStyle='#1b284e';ctx.fillRect(0,0,w,h);
      for (let i=0;i<60;i++) {
        const px=(i*149)%w,py=(i*83)%h;
        ctx.fillStyle='#516d9c70';ctx.fillRect(px,py,9,2);
      }
      for (let j=0;j<height;j++) for (let i=0;i<width;i++) {
        const kind=grid[j][i];
        if(kind==='.') continue;
        const [cx,cy]=position(i,j);
        const left=sink.get(cell(i,j));
        let scale=1.05;
        if (kind==='S') {
          ctx.fillStyle='#e0ffef';ctx.strokeStyle='#52e3ad';ctx.lineWidth=4;
          ctx.beginPath();ctx.roundRect(cx-size*.37,cy-size*.37,size*.74,size*.74,size*.2);ctx.fill();ctx.stroke();
        } else if (kind==='H' && left!==undefined) {
          const age=now-left;
          ring(cx,cy,size*.36,'#597ab7');ring(cx,cy,size*.19,'#597ab7');
          if(age<300) draw('leaf',cx,cy,scale*(1-age/300));
        } else {
          const phase=elapsed%4000;
          if(kind==='T') {
            if (phase>=2600) {ctx.globalAlpha=.24;ring(cx,cy,size*.38,'#668ccc');}
            if (phase>=2100 && phase<2600) {
              for(let k=0;k<3;k++) ring(cx+size*(k-1)*.24,cy-size*.35,size*.09,'#a0efff');
            }
          }
          if (kind==='I' && !easy) scale*=Math.max(0,1-elapsed/(board.hielo_seg*1000));
          if (scale>0) draw(kind==='F'&&!leaves?'flower':sprites[kind],cx,cy,scale);
          ctx.globalAlpha=1;
        }
      }
      for (const [i,j,n] of path) {
        const [cx,cy]=position(i,j);
        ring(cx,cy,size*.42,'#fff3a0');
        ctx.fillStyle='#17234d';ctx.beginPath();ctx.arc(cx,cy,size*.19,0,Math.PI*2);ctx.fill();
        ctx.fillStyle='#fff';ctx.textAlign='center';ctx.textBaseline='middle';ctx.font='bold '+size*.29+'px sans-serif';
        ctx.fillText(String(n),cx,cy);
      }
      const [cx,cy]=position(x,y);
      if(drip) {
        const age=Math.min(1,(now-fallenAt)/700);
        ring(drip[0],drip[1]-size*age,size*.3*(1-age),'#b4f4ff');
      } else {
        const lift=Math.sin(Math.PI*Math.min(1,(now-last)/jumpMs))*size*.19;
        draw('leap',cx,cy-lift,1.05);
      }
      if (!easy && !winning && !locked) watch.textContent=(elapsed/1000).toFixed(1)+' s';
    }
    async function help() {
      if (offered || !settings.microphone) return;
      offered=true;helper.hidden=false;
      prompt.textContent=t('¿Me pides ayuda? Di: ¡Ayuda!','Need a hand? Say: Help!');
      const heard=await ui.voice(prompt.textContent);
      if (disposed||!heard) return;
      report('leap-help');
      let a=startX,b=startY;
      for (const [i,key] of Array.from(board.solucion.slice(0,5)).entries()) {
        a+=delta[key][0];b+=delta[key][1];
        path.push([a,b,i+1]);
      }
      prompt.textContent=t('¡Te escuché! ¡Mira por aquí!','I heard you! Look over here!');
      speak(prompt.textContent);
    }
    function fall(now,cx,cy) {
      if (locked) return;
      queue=[];held='';from=null;
      if (easy) {
        plop.play().catch(()=>{});
        last=now;
        return;
      }
      locked=true;fallenAt=now;drip=[cx,cy];
      repeatOn=true;
      const text=[t('¡Plop!','Plop!'),t('¡Al agua!','Splash!'),t('¡Otra vez!','Again!')];
      banner.textContent=text[falls%3];banner.hidden=false;
      falls++;
      plop.currentTime=0;plop.play().catch(()=>{});
      report('leap-fall');
      delay=setTimeout(()=>{
        reset();
        if(falls>=5) help();
      },690);
    }
    function win(now) {
      locked=winning=true;
      const star=!easy && now-started<=board.estrella_seg*1000;
      banner.textContent=star?t('¡Rapidísimo! Ganaste la estrella.','So fast! You got the star.'):
        [t('¡Lo lograste!','You did it!'),t('¡Qué camino!','What a path!'),t('¡Siguiente!','Next!')][board.nivel%3];
      banner.hidden=false;cheer.play().catch(()=>{});
      speak(banner.textContent);
      report('leap-win',0,{sequence:JSON.stringify(moveLog)});
      ui.finish(panel,ui.next,true);
    }
    function note() {
      if (!settings.volume || !audio || !pluck) return;
      const source=audio.createBufferSource(),gain=audio.createGain();
      source.buffer=pluck;
      source.playbackRate.value=Math.pow(2,[0,2,4,7,9][step%5]/12+Math.floor(step/5)/10);
      gain.gain.value=settings.volume/230;
      source.connect(gain).connect(audio.destination);
      source.start();
    }
    function move(direction,now) {
      const [dx,dy]=delta[direction];
      const nx=x+dx,ny=y+dy;
      const here=grid[y][x];
      const target=grid[ny]?.[nx];
      const returning=easy && previous===cell(nx,ny);
      if (target==='F' && leaves) {
        held='';queue=[];
        return;
      }
      if (started===null) started=now;
      const elapsed=Math.round(now-started);
      if (!target || target==='.' || target==='S' || (sink.has(cell(nx,ny))&&!returning)
          || (target==='T' && elapsed%4000>=2600) || (!easy && target==='I' && elapsed>=board.hielo_seg*1000)) {
        fall(now,...position(nx,ny));
        return;
      }
      if (!attempted && repeatOn) report('leap-retry');
      attempted=true;repeatOn=false;
      if(here==='H') sink.set(cell(x,y),now);
      previous=here==='H'?cell(x,y):null;
      if(target==='H') {
        if(returning) sink.delete(cell(nx,ny));
        else leaves--;
        note();step++;
      }
      x=nx;y=ny;
      moveLog.push([direction,elapsed]);
      last=now;
      if(target==='F') win(now);
    }
    function tick(now) {
      if(disposed) return;
      if (!document.hidden && !document.querySelector('dialog[open]') && w && h) {
        if (!locked && levels.hidden) {
          const elapsed=now-started;
          const here=grid[y][x];
          if (started!==null && ((here==='T' && elapsed%4000>=2600) || (!easy && here==='I' && elapsed>=board.hielo_seg*1000))) {
            if(easy) {
              const [back]=moveLog.pop();
              x-=delta[back][0];y-=delta[back][1];
              sink.delete(cell(x,y));previous=null;last=now;
            } else fall(now,...position(x,y));
          }
          if (!locked && now-last>=jumpMs && (queue.length||held)) move(queue.shift()||held,now);
        }
        paint(now);
      }
      frame=requestAnimationFrame(tick);
    }
    function command(key,hold=false) {
      if(locked || !levels.hidden) return;
      if(!audio && settings.volume && window.AudioContext) {
        audio=new AudioContext();
        fetch(base+'mochi/audio/dj-melody.mp3').then(r=>r.arrayBuffer()).then(b=>audio.decodeAudioData(b))
          .then(buffer=>{pluck=buffer;}).catch(()=>{});
      }
      audio?.resume().catch(()=>{});
      if (hold) held=key;
      if (queue.length<2) queue.push(key);
    }
    const down=event=>{
      if (event.key==='Enter' && event.target===canvas && !event.repeat) {
        event.preventDefault();
        showLevels();
        return;
      }
      const key=arrows[event.key];
      if(!key || !levels.hidden || document.querySelector('dialog[open]')) return;
      event.preventDefault();event.stopPropagation();
      if (!event.repeat) command(key,true);
    };
    const up=event=>{if(held===arrows[event.key])held='';};
    canvas.addEventListener('pointerdown',ev=>{
      canvas.focus({preventScroll:true});
      canvas.setPointerCapture(ev.pointerId);
      from={x:ev.clientX,y:ev.clientY};
    });
    canvas.addEventListener('pointermove',ev=>{
      if(!from) return;
      const dx=ev.clientX-from.x,dy=ev.clientY-from.y;
      if(Math.max(Math.abs(dx),Math.abs(dy))<Math.max(16,size*.38)) return;
      const key=Math.abs(dx)>Math.abs(dy)?(dx<0?'L':'R'):(dy<0?'U':'D');
      command(key);
      from={x:ev.clientX,y:ev.clientY,moved:true};
    });
    canvas.addEventListener('pointerup',ev=>{
      if(from && !from.moved) {
        const [cx,cy]=position(x,y),rect=canvas.getBoundingClientRect();
        const dx=ev.clientX-rect.left-cx,dy=ev.clientY-rect.top-cy;
        if(Math.max(Math.abs(dx),Math.abs(dy))>size*.4) command(Math.abs(dx)>Math.abs(dy)?(dx<0?'L':'R'):(dy<0?'U':'D'));
      }
      from=null;
    });
    canvas.addEventListener('pointercancel',()=>{from=null;held='';});
    window.addEventListener('keydown',down,true);
    window.addEventListener('keyup',up,true);
    panel.append(header,canvas,banner,helper,levels);
    if (settings.arrows) {
      const pad=node('div','pond-pad');
      for (const [key,text] of Object.entries({U:'▲',L:'◀',D:'▼',R:'▶'})) {
        const arrow=button(text,()=>{});
        arrow.addEventListener('pointerdown',ev=>{arrow.setPointerCapture(ev.pointerId);command(key,true);});
        arrow.addEventListener('lostpointercapture',()=>{held='';});
        pad.append(arrow);
      }
      panel.append(pad);
    }
    const observer=new ResizeObserver(resize);
    observer.observe(canvas);
    frame=requestAnimationFrame(tick);
    if(falls>=5) help();
    stop(()=>{
      disposed=true;
      observer.disconnect();
      window.removeEventListener('keydown',down,true);
      window.removeEventListener('keyup',up,true);
      cancelAnimationFrame(frame);
      clearTimeout(delay);
      window.MochiVoice.stop();
      audio?.close().catch(()=>{});
      plop.pause();cheer.pause();
    });
    return panel;
  }
  window.MochiLeap={play};
})();
