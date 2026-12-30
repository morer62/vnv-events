(() => {
  'use strict';
  const neighborhoods=[
    ['pizzeria','La pizzería','The Pizzeria','#282866','#bd8ac1','🍕'],
    ['cat-house','El gato dormido','The Sleeping Cat','#222051','#cf88a6','💤'],
    ['tower','La torre del DJ','DJ Tower','#1a2059','#806ee4','🎧'],
    ['castle','El castillo','The Castle','#48245d','#d67896','👑'],
    ['wheel','El parque de diversiones','The Fun Fair','#30356d','#e4a466','🎡'],
    ['port','El puerto','The Harbor','#174477','#73c1dd','⚓'],
    ['pond','El estanque','The Pond','#1e4052','#82ac92','🌸']
  ];
  const limit=(x,min,max)=>Math.min(max,Math.max(min,x));
  function play(ui) {
    const {node,artwork,settings,flight,report,stop,t,base}=ui;
    const panel=node('section','adventure sky');
    const canvas=node('canvas');
    canvas.tabIndex=0;
    canvas.setAttribute('aria-label',t('Vuelo de Mochi','Mochi Flies'));
    const ctx=canvas.getContext('2d',{alpha:false});
    const images={};
    for (const key of [...neighborhoods.map(row=>row[0]),'balloon','cape','octopus','cloud','train']) images[key]=artwork(key);
    const header=node('div','sky-head');
    const score=node('strong'),best=node('span'),message=node('div','sky-message');
    header.append(score,best);
    panel.append(canvas,header,message);
    const tune=new Audio(),boing=new Audio(base+'mochi/audio/bounce.mp3');
    tune.loop=true;
    tune.volume=settings.volume/480;
    boing.volume=settings.volume/150;
    const easy=settings.mode==='easy';
    let distance=flight.distance,record=flight.record,points=flight.score,zone=Math.floor(distance/20)%7;
    const previousBest=Number(flight.points||0);
    let w,h,x,y,travel=0,velocity=0,frame,last=0,elapsed=0,held=false,started=false;
    let direction=0,goalX=0,pointer=null;
    const keys=new Set();
    let crashed=flight.crashed,disposed=false,asked=false,rainbow=0,light=0,secret=0,timeout=0;
    let gates=[],next=0,prevGap=.48,serial=distance;
    const cap=()=>Math.min(1,distance/140);
    function size() {
      const rect=canvas.getBoundingClientRect();
      if (!rect.width || !rect.height) return;
      const ratio=Math.min(2,window.devicePixelRatio||1);
      if (crashed && h) return;
      const previous=h;
      w=rect.width;h=rect.height;
      x=goalX=previous ? limit(x,w*.14,w*.55) : w*.23;
      y=previous?y*h/previous:h*.41;
      canvas.width=Math.round(w*ratio);canvas.height=Math.round(h*ratio);
      ctx.setTransform(ratio,0,0,ratio,0,0);
      if(!previous) next=w*.94;
      if (crashed) {city();sprite('cape',x,y,Math.min(110,h*.21,w*.28));}
    }
    function sprite(key,cx,cy,d) {
      const image=images[key];
      if (image.naturalWidth) ctx.drawImage(image,cx-d/2,cy-d/2,d,d);
    }
    function rect(x1,y1,width,height,color,r=0) {
      ctx.fillStyle=color;ctx.beginPath();ctx.roundRect(x1,y1,width,height,r);ctx.fill();
    }
    function star(cx,cy,r,color) {
      ctx.fillStyle=color;ctx.beginPath();
      for(let i=0;i<10;i++) {
        const angle=i*Math.PI/5-Math.PI/2;
        const d=i%2?r*.46:r;
        ctx.lineTo(cx+Math.cos(angle)*d,cy+Math.sin(angle)*d);
      }
      ctx.fill();
    }
    function announce(text) {
      message.textContent=text;message.hidden=false;
      clearTimeout(timeout);
      timeout=setTimeout(()=>{if(!crashed) message.hidden=true;},2200);
    }
    function music() {
      tune.src=base+'mochi/audio/city-'+zone+'.mp3';
      if(settings.volume) tune.play().catch(()=>{});
    }
    function city() {
      const row=neighborhoods[zone];
      const sky=ctx.createLinearGradient(0,0,0,h);
      sky.addColorStop(0,row[3]);sky.addColorStop(1,row[4]);
      ctx.fillStyle=sky;ctx.fillRect(0,0,w,h);
      for(let i=0;i<75;i++) {
        const sx=(w+((i*173-travel*.034)%w))%w;
        star(sx,(i*89)%h,2+i%3,'#fffada');
      }
      const span=Math.min(w*.18,h*.24);
      for(let i=0;i<Math.ceil(w/span)+2;i++) {
        const j=i+Math.floor(travel*.14/span);
        const left=i*span-travel*.14%span;
        const high=h*(.16+(j*5%11)*.018);
        rect(left,h-high,span*.94,high,light?'#bca7eb':'#66578d',8);
        for(let k=0;k<3;k++) for(let n=0;n<4;n++) {
          rect(left+span*(.17+k*.24),h-high+12+n*17,span*.1,9,light||((j+k+n)%3===0)?'#ffeb99':'#9985c2',3);
        }
      }
      const side=Math.min(w*.28,h*.4);
      for(let i=0;i<Math.ceil(w/side)+2;i++) {
        const j=i+Math.floor(travel*.36/side);
        const cx=i*side+side/2-travel*.36%side;
        const key=neighborhoods[(j+zone)%7][0];
        if(light) {ctx.shadowBlur=25;ctx.shadowColor='#ffe88c';}
        sprite(key,cx,h-side*.44,side);
        ctx.shadowBlur=0;
      }
      if(secret>0) {
        ctx.font=Math.min(100,h*.18)+'px sans-serif';
        ctx.fillText(row[5],w*.7,h*.25);
      }
    }
    function addGate() {
      prevGap=limit(prevGap+Math.sin(serial*3.5+.4)*.17,.31,.67);
      const gate={pos:next,center:prevGap,kind:serial%5,phase:serial*1.9,id:serial++,count:0,marked:false,stars:[]};
      for(let i=0;i<5;i++) gate.stars.push({pos:next-150+i*31,offset:Math.sin(i*.8+gate.phase),taken:false});
      gates.push(gate);
      next+=Math.max(215,Math.min(w*.58,420));
    }
    function obstacle(gate,px,cy,gap) {
      const top=cy-gap/2,bottom=cy+gap/2;
      const side=Math.min(105,h*.22,w*.25);
      const extra=gate.kind===2?'cloud':gate.kind===3?'octopus':'balloon';
      if(gate.kind===1) {
        rect(px-7,0,14,top,'#ffce67');
        ctx.save();ctx.translate(px,top-30);ctx.rotate(Math.sin(elapsed*2)*.48);
        rect(-side/2,-6,side,12,'#f3ba50',6);
        ctx.restore();
      } else if(gate.kind===4) {
        rect(px-side*.65,top-9,side*1.3,9,'#efbb71',4);
        sprite('train',px,top-side*.48,side);
      } else sprite(extra,px,top-side*.46,side);
      if(gate.kind===3) sprite('octopus',px,bottom+side*.44,side);
      else if(gate.kind===2) sprite('cloud',px,bottom+side*.34,side);
      else {
        rect(px-side*.24,bottom,side*.48,h,'#695187',10);
        rect(px-side*.31,bottom,side*.62,13,'#ffd38c',6);
      }
      for(const item of gate.stars) {
        const sx=item.pos-travel;
        const sy=cy+item.offset*gap*.28;
        if (!item.taken && Math.abs(x-sx)<26 && Math.abs(y-sy)<24) {
          item.taken=true;gate.count++;
        }
        if (!item.taken) star(sx,sy,13,'#ffdc46');
      }
    }
    function pass(gate) {
      gate.marked=true;
      distance++;
      const earned=1+gate.count+(gate.count===5?4:0);
      points+=earned;
      report('flight-pass',earned);
      if (distance>record) {
        if(record>0 && !light) announce(t('¡Más lejos!','Farther than before!'));
        record=distance;light=1.6;
      }
      if (distance%20===0) {
        zone=Math.floor(distance/20)%7;
        secret=3;
        music();
        announce(t('¡Llegaste a ','You made it to ')+neighborhoods[zone][t(1,2)]+'!');
      }
    }
    function crash(cy) {
      if (settings.volume) {
        boing.currentTime=0;
        boing.play().catch(()=>{});
      }
      if (easy) {
        y=cy;velocity=0;rainbow=1;
        return;
      }
      crashed=true;
      held=false;
      tune.pause();
      report('flight-crash');
      window.MochiVoice.stop();
      ui.finish(panel,()=>report('flight-retry'),false,{points,best:previousBest,crashed:true});
    }
    async function listen() {
      asked=true;
      const heard=await ui.voice(t('¡Arriba!','Up!'));
      if (disposed || crashed || !heard) return;
      report('flight-voice');
      rainbow=4;
    }
    function draw(dt) {
      if (started && !crashed) {
        elapsed+=dt;
        rainbow=Math.max(0,rainbow-dt);light=Math.max(0,light-dt);secret=Math.max(0,secret-dt);
        travel+=dt*((easy?135:188)+cap()*115+Math.min(45,elapsed*.8));
        goalX=limit(goalX+direction*dt*w*.48,w*.14,w*.55);
        x+=(goalX-x)*Math.min(1,dt*10);
        if (elapsed>=7 && settings.microphone && !asked) listen();
        const target=keys.has('ArrowDown')?h*.8:held?-h*.72:h*.48;
        velocity+=(target-velocity)*Math.min(1,dt*7);
        y=limit(y+velocity*dt,h*.085,h*.9);
      }
      city();
      if (next-travel<w+220) addGate();
      const gap=Math.max(108,h*((easy?.55:.44)-.18*cap()-Math.min(.09,elapsed*.002)));
      for (const gate of gates) {
        const px=gate.pos-travel;
        const cy=limit(h*(gate.center+Math.sin(elapsed*1.6+gate.phase)*(gate.kind===0 ? .09 : .035)),gap/2+36,h-gap/2-36);
        obstacle(gate,px,cy,gap);
        if (!started || gate.marked || crashed || Math.abs(px-x)>36) continue;
        if (rainbow) y+=(cy-y)*Math.min(1,dt*10);
        if (Math.abs(y-cy)>gap/2-21 && !rainbow) {
          sprite('cape',x,y,Math.min(110,h*.21,w*.28));
          crash(cy);
        }
        if (crashed) return;
        if (px<=x) pass(gate);
      }
      gates=gates.filter(gate=>gate.pos-travel>-120);
      if(rainbow) for(const [i,c] of ['#ff7d99','#ffcc56','#fdfa97','#66ecb7','#4f9bea','#ba87e5'].entries()) {
        rect(0,y-18+i*6,x,7,c);
      }
      ctx.save();
      ctx.translate(x,y);
      ctx.rotate(settings.calm?0:limit(velocity/h*.5,-.35,.35));
      sprite('cape',0,0,Math.min(110,h*.21,w*.28));
      ctx.restore();
      score.textContent='★ '+points;
      best.textContent=t('Récord','Best')+' '+Math.max(points,previousBest);
    }
    function tick(now) {
      if(disposed || crashed) return;
      const dt=last?Math.min(.045,(now-last)/1000):0;
      last=now;
      if(w && h && !document.hidden && !document.querySelector('dialog[open]')) draw(dt);
      frame=requestAnimationFrame(tick);
    }
    function rise() {
      if (crashed) return;
      held=true;
      velocity=-h*.58;
      if(!started) {started=true;music();}
    }
    const release=()=>{held=false;pointer=null;};
    const down=ev=>{
      if(crashed || !['ArrowUp','ArrowDown','ArrowLeft','ArrowRight','Enter',' '].includes(ev.key)
          || document.querySelector('dialog[open]')) return;
      ev.preventDefault();ev.stopPropagation();
      if (ev.repeat) return;
      keys.add(ev.key);
      if (ev.key==='ArrowLeft' || ev.key==='ArrowRight') direction=ev.key==='ArrowRight'?1:-1;
      else if (ev.key!=='ArrowDown') rise();
    };
    const up=ev=>{
      keys.delete(ev.key);
      if (['ArrowUp','Enter',' '].includes(ev.key)) release();
      direction=Number(keys.has('ArrowRight'))-Number(keys.has('ArrowLeft'));
    };
    canvas.addEventListener('pointerdown',ev=>{
      if (crashed) return;
      ev.preventDefault();
      canvas.focus({preventScroll:true});
      canvas.setPointerCapture(ev.pointerId);
      pointer={x:ev.clientX,start:goalX};
      rise();
    });
    canvas.addEventListener('pointermove',ev=>{
      if (pointer) goalX=limit(pointer.start+ev.clientX-pointer.x,w*.14,w*.55);
    });
    canvas.addEventListener('lostpointercapture',release);
    canvas.addEventListener('pointerup',release);
    window.addEventListener('keydown',down,true);
    window.addEventListener('keyup',up,true);
    if (crashed) ui.finish(panel,()=>report('flight-retry'),false,{points,best:previousBest,crashed:true});
    const observer=new ResizeObserver(size);
    observer.observe(canvas);
    frame=requestAnimationFrame(tick);
    stop(()=>{
      disposed=true;clearTimeout(timeout);cancelAnimationFrame(frame);
      observer.disconnect();
      window.removeEventListener('keydown',down,true);
      window.removeEventListener('keyup',up,true);
      window.MochiVoice.stop();
      tune.pause();boing.pause();
    });
    return panel;
  }
  window.MochiFlight={play};
})();
