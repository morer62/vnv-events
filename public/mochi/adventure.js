(() => {
  'use strict';
  const games={
    leap:{title:['Salta hojas','Lily Leap'],art:'leap'},
    cars:{title:['Carritos','Cars'],word:['¡Vamos!','Go!'],art:'cars',speed:185,size:100,gap:140,reward:5,difficulty:1},
    blocks:{title:['Rompebloques','Block Buster'],word:['¡Más!','More!'],art:'blocks',speed:235,size:10,gap:4,reward:12,difficulty:1},
    flight:{title:['Vuelo de Mochi','Mochi Flies'],art:'cape'},
    'bouncing-ball':{title:['Pelota saltarina','Bouncy Ball'],word:['¡Salta!','Jump!'],art:'ball',speed:90,size:25,gap:105,reward:3,difficulty:1},
    'color-balloons':{title:['Fiesta de globos','Balloon Party'],word:['¡Pum!','Pop!'],art:'balloons',speed:88,size:38,gap:65,reward:4,difficulty:1},
    stars:{title:['Patrulla estelar','Star Patrol'],word:['¡Luz!','Light!'],art:'stars',speed:110,size:86,gap:120,reward:6,difficulty:1},
  };
  const colors=['#ea7189','#368fc8','#64c699','#ae80dc','#ffad63','#f6d88a'];
  const clamp=(x,min,max)=>Math.min(max,Math.max(min,x));
  const random=(min,max)=>min+Math.random()*(max-min);
  const roundLength=90;

  function play(key,ui) {
    if (key==='leap') return window.MochiLeap.play(ui);
    if (key==='flight') return window.MochiFlight.play(ui);
    const {node,button,t,artwork,settings,award,voice,report,leave,stop}=ui;
    const config=games[key], calm=settings.calm, easy=settings.mode==='easy';
    const section=node('section','arcade adventure');
    const canvas=node('canvas');
    canvas.tabIndex=0;
    canvas.setAttribute('aria-label',t(...config.title));
    const ctx=canvas.getContext('2d',{alpha:false});
    const images={};
    for (const name of [config.art,'fly','listen','cheer','cars','stars','frog','fish','hand','rear','rocket']) images[name]=artwork(name);
    const effects={};
    for (const name of ['pop','bounce','star','blocks','turbo','cheer']) {
      const sound=effects[name]=new Audio(ui.base+'mochi/audio/'+name+'.mp3');
      sound.volume=Math.min(1,settings.volume/100);
    }
    function sound(key) {
      if (!settings.volume || listening || document.hidden) return;
      const effect=effects[key];
      effect.currentTime=0;
      effect.play().catch(()=>{});
    }
    let w,h,x,y,vy=0,px,py,lane=0,held=false,elapsed=0,last=0,frame=0,spawn=0,stars=0,power=0,boost=0;
    let done=false,disposed=false,asked=false,listening=false,miss=0,level=1,travel=0,board=0,show=0,requested=-1;
    let objects=[],particles=[],balls=[],walls=[],bursts=[],shots=[];
    const pointers=new Map();
    const hue=colors[Math.floor(award/10)%colors.length];
    const prize=colors[(Math.floor(award/10)+1)%colors.length];
    function resize() {
      const {width,height}=canvas.getBoundingClientRect();
      if (!width || !height) return;
      const ratio=Math.min(2,devicePixelRatio);
      const oldW=w,oldH=h;
      w=width;
      h=height;
      canvas.width=Math.ceil(w*ratio);
      canvas.height=Math.ceil(h*ratio);
      ctx.scale(ratio,ratio);
      if (!oldW) {
        x=px=w/2;
        y=py=h*.65;
        if (key==='blocks') resetBoard();
        if (key==='bouncing-ball') platforms();
      } else {
        x*=w/oldW;px*=w/oldW;y*=h/oldH;py*=h/oldH;
        for (const obj of [...objects,...balls,...shots,...bursts]) {obj.x*=w/oldW;obj.y*=h/oldH;}
        if (key==='blocks') resetBoard();
      }
    }
    function rect(x,y,width,height,color,r=0) {
      ctx.fillStyle=color;
      ctx.beginPath();
      ctx.roundRect(x,y,width,height,r);
      ctx.fill();
    }
    function circle(x,y,r,color) {
      ctx.fillStyle=color;
      ctx.beginPath();
      ctx.arc(x,y,Math.max(0,r),0,Math.PI*2);
      ctx.fill();
    }
    function art(name,x,y,size) {
      const img=images[name];
      if (img?.naturalWidth) ctx.drawImage(img,x-size/2,y-size/2,size,size);
      else circle(x,y,size/2,hue);
    }
    function star(x,y,r,color='#F6D88A') {
      ctx.fillStyle=color;
      ctx.beginPath();
      for (let i=0;i<10;i++) {
        const angle=i*Math.PI/5-Math.PI/2;
        const radius=i%2?r*.53:r;
        ctx.lineTo(x+Math.cos(angle)*radius,y+Math.sin(angle)*radius);
      }
      ctx.fill();
    }
    function cloud(x,y,r) {
      circle(x-r*.56,y,r*.56,'#fff');
      circle(x+r*.56,y,r*.58,'#fff');
      circle(x,y-r*.3,r*.8,'#fff');
      rect(x-r*.6,y,r*1.2,r*.57,'#fff',12);
    }
    function spark(x,y,color,count=10) {
      for (let i=0;i<(calm?2:count);i++) particles.push({x,y,dx:random(-115,115),dy:random(-180,25),color,life:.75});
    }
    function collect(obj,count=1) {
      stars+=count;
      spark(obj.x,obj.y,'#ffdf72');
      sound('star');
      obj.used=true;
    }
    function launch(x,y,n) {
      for (let i=0;i<n && balls.length<60;i++) {
        const a=random(.4,Math.PI-.4);
        balls.push({x,y,dx:Math.cos(a)*config.speed,dy:-Math.sin(a)*config.speed});
      }
    }
    function resetBoard() {
      objects=[];walls=[];bursts=[];balls=[];
      const columns=20,rows=12;
      const cellW=w*.88/columns,cellH=h*.52/rows;
      const offset=w*.06;
      for (let i=0;i<columns;i++) for (let j=0;j<rows;j++) {
        const zone=(i>=10?1:0)+(j>=6?2:0);
        if ((i===9||i===10)&&j%6!==2 || (j===5||j===6)&&i%10!==3) continue;
        if ((i+j+board)%17===0) continue;
        objects.push({x:offset+(i+.5)*cellW,y:h*.12+(j+.5)*cellH,
          width:cellW-2,height:cellH-2,zone,color:colors[(zone+board)%6]});
      }
      walls=[{x:w*.5,y:h*.12,end:h*.22},{x:w*.5,y:h*.29,end:h*.48},{x:w*.5,y:h*.55,end:h*.64}];
      launch(w/2,h*.81,1);
    }
    function blockGame(dt) {
      const bar=Math.min(w*.5,230);
      x=clamp(px,bar/2,w-bar/2);
      art(['fish','stars','frog'][board%3],w/2,h*.39,Math.min(w*.62,h*.6)*(show?1.12:1));
      for (const wall of walls) rect(wall.x-3,wall.y,6,wall.end-wall.y,'#6585ad',4);
      for (const obj of objects) rect(obj.x-obj.width/2,obj.y-obj.height/2,obj.width,obj.height,obj.color,5);
      for (const ball of balls) {
        ball.x+=ball.dx*dt;ball.y+=ball.dy*dt;
        if (ball.x<9 || ball.x>w-9) {ball.dx*=-1;ball.x=clamp(ball.x,9,w-9);}
        if (ball.y<10) {ball.dy=Math.abs(ball.dy);ball.y=10;}
        if (ball.y>h-12) {
          ball.dy=-Math.abs(ball.dy);ball.y=h-12;
          if (!easy) {stars=Math.max(0,stars-1);miss++;}
        }
        if (ball.dy>0 && ball.y>h-55 && ball.y<h-35 && Math.abs(ball.x-x)<bar/2) {
          ball.dy=-Math.abs(ball.dy);
          ball.dx=clamp((ball.x-x)*2,-250,250);
        }
        for (const wall of walls) if (ball.y>wall.y && ball.y<wall.end && Math.abs(ball.x-wall.x)<6) {
          ball.x=wall.x+(ball.dx>0?-7:7);ball.dx*=-1;
        }
        const hit=objects.find(o=>!o.used&&Math.abs(o.x-ball.x)<o.width/2+7&&Math.abs(o.y-ball.y)<o.height/2+7);
        if (hit) {
          ball.dy*=-1;
          stars++;
          if (stars%config.reward===0) bursts.push({x:hit.x,y:hit.y});
          hit.used=true;
          if (ball.y<h*.54 && ball.y>h*.18) {
            const zone=objects.filter(o=>!o.used && o.zone===hit.zone);
            for (const item of zone) {
              item.used=true;
              if (!calm && Math.random()<.2) spark(item.x,item.y,item.color,4);
            }
            bursts.push({x:hit.x,y:hit.y});
            sound('blocks');
          }
        }
        circle(ball.x,ball.y,9,'#fff');
        circle(ball.x-2,ball.y-2,5,'#f6d88a');
      }
      objects=objects.filter(o=>!o.used);
      for (const bubble of bursts) {
        bubble.y+=130*dt;
        circle(bubble.x,bubble.y,23,'#ffffffcf');
        ctx.fillStyle='#1b3a4b';ctx.font='bold 20px Fredoka';ctx.fillText('+3',bubble.x-14,bubble.y+7);
        if (bubble.y>h-68 && Math.abs(bubble.x-x)<bar/2+20 && !bubble.used) {
          bubble.used=true;launch(x,h-72,3);sound('pop');
        }
      }
      bursts=bursts.filter(o=>!o.used&&o.y<h);
      rect(0,h-8,w,8,'#fff');
      rect(x-bar/2,h-50,bar,18,hue,10);
      if (!objects.length) {
        if (!show) {show=2;stars+=5;sound('cheer');}
        show-=dt;
        if (show<=0) {board=(board+1)%10;show=0;resetBoard();}
      }
    }
    function platforms() {
      for(let i=0;i<7;i++) objects.push({x:i?random(80,w-80):w/2,y:h-55-i*config.gap,kind:i%3});
      vy=0;y=h-100;
    }
    function ballGame(dt) {
      x=clamp(px,24,w-24);
      vy+=740*dt;
      y+=vy*dt;
      if (y<h*.42) {
        const scroll=h*.42-y;
        y=h*.42;
        for (const platform of objects) platform.y+=scroll;
        travel+=scroll;
      }
      for (const p of objects) {
        if (p.y>h+30) {p.y-=config.gap*7;p.x=random(80,w-80);p.used=false;}
        if (p.used) continue;
        if (p.kind===1) cloud(p.x,p.y+14,38);
        else rect(p.x-68,p.y,136,16,p.kind===2?'#fba75e':'#198e77',10);
        if (p.kind===2) star(p.x,p.y-15,18);
        if (Math.abs(p.x-x)<84&&vy>0&&y+25>=p.y&&y+25-vy*dt<p.y) {
          vy=p.kind===2?-565:-420;
          if (p.kind===1 && !easy) p.used=true;
          collect(p);
          if (p.kind!==1) p.used=false;
          sound('bounce');
        }
      }
      if (y>h-32) {cloud(x,h-11,48);vy=-490;y=h-32;sound('bounce');miss++;}
      art('ball',x,y,68);
    }
    function road(x,y) {
      const place=Math.floor(elapsed/22)%4;
      rect(0,0,w,h,['#9cdbaf','#ffe19d','#88c9a1','#293867'][place]);
      rect(0,0,w,h*.24,place===3?'#1f2a4d':'#a9d0ea');
      if (place===1) rect(0,h*.24,w,h*.2,'#57bed4');
      for(let i=0;i<10;i++) {
        const p=(travel/470+i/10)%1;
        const yy=h*(.22+.78*p*p);
        const edge=w*(.085+.37*p);
        for (const side of [-1,1]) {
          if (place===0) rect(w/2+side*(edge+35*p)-35*p,yy-75*p,70*p,75*p,'#f5b990',5);
          else if (place===2) circle(w/2+side*(edge+27*p),yy-58*p,60*p,'#418a77');
          else if (place===3) star(w/2+side*(edge+25*p),yy-38*p,8*p);
          else cloud(w/2+side*(edge+60*p),yy-34*p,30*p);
        }
      }
      ctx.fillStyle='#536779';ctx.beginPath();ctx.moveTo(w*.42,h*.22);ctx.lineTo(w*.58,h*.22);ctx.lineTo(w,h);ctx.lineTo(0,h);ctx.fill();
      for (const side of [-1,1]) for (let i=0;i<16;i++){
        const p=(travel/500+i/16)%1;
        rect(w/2+side*w*(.03+.14*p)-2,h*(.22+.78*p*p),5,22*p,'#fff');
      }
      if (boost>0||power>0) for (let i=0;i<6;i++) rect(x-35+i*12,y,11,h-y,colors[i],4);
    }
    function roadCar(x,y) {
      const size=Math.min(config.size,w*.2);
      art('rear',x,y,size*1.4);
      rect(x-size*.22,y+size*.13,size*.44,6,hue,4);
      if(award>=10) star(x,y-5,15);
    }
    function drive(dt) {
      const speed=config.speed*level*(boost||power?1.75:1);
      travel+=speed*dt;
      y=Math.min(h*.8,y+vy*dt);vy+=850*dt;
      if (y>=h*.8) vy=0;
      x+=(w/2+lane*w*.21-x)*Math.min(1,dt*14);
      road(x,y);
      if (spawn<=0) {
        const type=['star','ramp','star','pool','star','tunnel','turbo'][Math.floor(travel/100)%7];
        objects.push({x:Math.floor(random(-1,2)),y:h*.22,type,pass:0});
        spawn=config.gap/config.speed+random(.15,.5);
      }
      for (const obj of objects) {
        obj.pass+=dt*speed/(h*.85);
        obj.y=h*(.22+obj.pass*.78);
        const xx=w/2+obj.x*(.06+.19*obj.pass)*w;
        const size=10+obj.pass*24;
        if (obj.type==='star') star(xx,obj.y,size);
        if (obj.type==='pool') {circle(xx,obj.y,size,'#76d3f9');rect(xx-size,obj.y,size*2,10,'#8bf4ff',6);}
        if (obj.type==='ramp'||obj.type==='turbo') {
          rect(xx-size,obj.y,size*2,size*.65,obj.type==='ramp'?'#ffbd59':'#6ad8aa',5);
          star(xx,obj.y,12);
        }
        if (obj.type==='tunnel') {
          ctx.strokeStyle='#314e66';ctx.lineWidth=13;
          ctx.beginPath();ctx.arc(w/2,obj.y,w*(.1+.38*obj.pass),Math.PI,2*Math.PI);ctx.stroke();
        }
        if (obj.y>h*.73 && obj.y<h*.88 && (obj.x===lane||obj.type==='tunnel') && !obj.used) {
          if (obj.type==='turbo'||obj.type==='tunnel') {boost=2;sound('turbo');}
          if (obj.type==='ramp' && y<h*.75) {vy=-350;sound('bounce');}
          if (obj.type==='pool') {
            spark(x,y,'#a9d0ea');
            if (!easy && y>=h*.79) {boost=0;miss++;obj.used=true;continue;}
          }
          collect({x:xx,y:obj.y});obj.used=true;
        }
      }
      objects=objects.filter(o=>o.y<h+40);
      roadCar(x,y);
    }
    function pop(o) {
      if (o.used) return;
      o.used=true;stars+=requested===o.color?2:easy||requested<0?1:0;
      if (o.color===requested) requested=-1;
      spark(o.x,o.y,colors[o.color],o.gift===1?26:10);
      if (o.gift===2) particles.push({x:o.x,y:o.y,dx:75,dy:-40,life:1.2,fish:true});
      if (o.gift===3) for(let i=0;i<6;i++) objects.push({x:o.x+random(-50,50),y:o.y+random(-40,40),radius:23,color:i,gift:0});
      sound('pop');
    }
    function balloons(dt) {
      if (spawn<=0) {
        const gift=Math.floor(random(0,10));
        const radius=gift===3?config.size*1.6:config.size;
        objects.push({x:random(radius,w-radius),y:h+radius,radius,color:Math.floor(random(0,6)),gift});
        spawn=.58/level;
        if (Math.floor(elapsed)%13===0 && requested<0 && !listening) {
          requested=Math.floor(random(0,4));
          ui.speak(t(['Rosa','Azul','Verde','Morado'][requested],['Pink','Blue','Green','Purple'][requested]));
        }
      }
      for (const o of objects) {
        o.y-=dt*config.speed*level;
        if (power>0 || [...pointers.values()].some(p=>Math.hypot(o.x-p.x,o.y-p.y)<o.radius+10)) pop(o);
        if(o.used) continue;
        rect(o.x-1,o.y,2,o.radius*1.8,'#59788b');
        circle(o.x,o.y,o.radius,colors[o.color]);circle(o.x-o.radius*.31,o.y-o.radius*.36,o.radius*.24,'#ffffffa0');
        if (o.gift>0&&o.gift<=3) star(o.x,o.y,15);
      }
      if (requested>=0) {art('frog',48,53,73);circle(100,55,22,colors[requested]);}
      objects=objects.filter(o=>!o.used&&o.y>-90);
    }
    function patrol(dt) {
      x=clamp(px,46,w-46);y=clamp(py,h*.28,h-45);
      for (let i=0;i<48;i++) circle((i*43)%w,(i*113+elapsed*26)%h,2,'#ffffffbb');
      if (spawn<=0) {
        const kind=Math.random()>.6?'alien':'rock';
        objects.push({x:random(42,w-42),y:-40,kind,hit:0});
        spawn=.85/level;
      }
      if (Math.floor(elapsed/16)>Math.floor((elapsed-dt)/16)) objects.push({x:w/2,y:-70,kind:'planet',hit:0});
      const rate=easy?10:7;
      if (Math.floor(elapsed*rate)>Math.floor((elapsed-dt)*rate)) shots.push({x,y:y-35});
      for (const shot of shots) {shot.y-=dt*430;circle(shot.x,shot.y,9,'#aafce9');}
      for(const o of objects) {
        const radius=o.kind==='planet'?74:29;
        o.y+=dt*config.speed*(o.kind==='planet'?.45:level);
        const shot=shots.find(s=>!s.used&&Math.hypot(s.x-o.x,s.y-o.y)<radius+10);
        if((shot||power>0||Math.hypot(x-o.x,y-o.y)<radius+35)&&!o.hit) {
          if(shot) shot.used=true;
          collect(o);o.hit=elapsed;
        }
        if(o.kind==='planet'){
          circle(o.x,o.y,radius,'#ca9ff6');
          if(o.hit) for(let i=0;i<10;i++) {
            const dx=o.x+Math.sin(i)*45,dy=o.y+Math.cos(i)*45;
            for(let j=0;j<6;j++) circle(dx+Math.sin(j)*9,dy+Math.cos(j)*9,7,colors[i%6]);
            circle(dx,dy,6,'#fff');
          }
        } else if(o.kind==='alien'){
          const ax=o.x+(o.hit?Math.sin(elapsed*18)*20:0);
          circle(ax,o.y,29,'#94dca6');
          for(const side of [-1,1]) {circle(ax+side*11,o.y-4,8,'#fff');circle(ax+side*11,o.y-4,4,'#1b3a4b');}
          circle(ax,o.y+13,6,'#176550');
        } else if(o.hit) star(o.x,o.y,30);
        else {circle(o.x,o.y,28,'#b5c3cf');circle(o.x-9,o.y-10,9,'#7f92ab');}
      }
      objects=objects.filter(o=>o.y<h+80&&(!o.hit||elapsed-o.hit<1.6));
      shots=shots.filter(o=>o.y>-10&&!o.used);
      art('rocket',x,y,config.size);
      if(award>=10) star(x,y+4,15,hue);
      if(power>0) rect(x-42,0,84,y,'#e0ffffa8');
    }
    function draw(dt) {
      rect(0,0,w,h,key==='stars'?'#1f2a4d':'#a9d0ea');
      spawn-=dt;power=Math.max(0,power-dt);boost=Math.max(0,boost-dt);
      level=easy ? .78 : clamp(1+config.difficulty*elapsed/92-miss*.035,.85,1.9);
      if (key==='blocks') blockGame(dt);
      else if (key==='bouncing-ball') ballGame(dt);
      else if (key==='color-balloons') balloons(dt);
      else if (key==='stars') patrol(dt);
      else drive(dt);
      for(const p of particles) {
        p.y+=p.dy*dt;p.x+=p.dx*dt;p.dy+=dt*220;p.life-=dt;
        if(p.fish) art('fish',p.x,p.y,55); else circle(p.x,p.y,4,p.color);
      }
      particles=particles.filter(p=>p.life>0);
      if (keys.size && key==='color-balloons') {
        ctx.strokeStyle='white';ctx.lineWidth=4;
        ctx.beginPath();ctx.arc(px,py,19,0,Math.PI*2);ctx.stroke();
      }
      if (listening) art('listen',w*.83,h*.26,Math.min(w*.28,164));
      if (!calm && elapsed<2.5) art('hand',w*.55+Math.sin(elapsed*4)*35,h*.67,70);
      for(let i=0;i<10;i++) star(24+i*22,24,10,i<(stars+award)%10?'#f6d88a':'#ffffff90');
      star(255,24,15,prize);
      if(power>0) for(let i=0;i<8;i++) star(w*(i+.5)/8,h*.16,19,colors[i%6]);
    }
    function pointer(event) {
      const bounds=canvas.getBoundingClientRect();
      px=event.clientX-bounds.left;py=event.clientY-bounds.top;
      if (event.type==='pointerdown') {
        canvas.setPointerCapture(event.pointerId);
        pointers.set(event.pointerId,{x:px,y:py});
        if (key==='color-balloons') {
          for (const o of objects) if (Math.hypot(px-o.x,py-o.y)<o.radius+12) pop(o);
        }
      } else if (event.type==='pointermove') {
        const start=pointers.get(event.pointerId);
        if (!start) return;
        if (key==='cars' && Math.abs(px-start.x)>32) {
          lane=clamp(lane+Math.sign(px-start.x),-1,1);
          start.x=px;start.swipe=true;
        } else if(key!=='cars') pointers.set(event.pointerId,{x:px,y:py});
      } else {
        if (key==='cars'&&event.type==='pointerup'&&!pointers.get(event.pointerId)?.swipe&&y>=h*.8-1) {
          vy=-455;sound('bounce');
        }
        pointers.delete(event.pointerId);
      }
      held=!!pointers.size;
    }
    async function ask() {
      asked=listening=true;
      for(const s of Object.values(effects)) s.pause();
      const heard=await voice(t(...config.word));
      if(disposed||done) return;
      listening=false;
      report(heard?'voice-yes':'voice-no');
      if (!heard) return;
      power=4;
      if(key==='blocks') launch(x,h-65,20);
      if(key==='bouncing-ball') vy=-850;
      if(key==='color-balloons') for(const o of [...objects]) pop(o);
      sound('turbo');
    }
    function end() {
      done=true;
      window.MochiVoice.stop();
      report('round-end',stars);
      sound('cheer');
      const party=node('div','party');
      const replay=button(t('Otra vez','Again'),()=>report('again'));
      const back=button(t('Volver','Back'),leave);
      replay.prepend(node('span','','↻ ')); back.prepend(node('span','','← '));
      party.append(artwork('cheer'),replay,back);
      section.append(party);
    }
    function tick(now) {
      if (disposed || done) return;
      if (!w || !h) {frame=requestAnimationFrame(tick);return;}
      const dt=last?Math.min(.04,(now-last)/1000):0;
      last=now;
      if (!document.hidden && !document.querySelector('dialog[open]')) {
        elapsed+=dt;
        draw(dt);
        if (elapsed>20 && ui.canListen && !asked) ask();
        if (elapsed>=roundLength) return end();
      }
      frame=requestAnimationFrame(tick);
    }
    const keys=new Set();
    function keyDown(event) {
      if (!['ArrowLeft','ArrowRight','ArrowUp','ArrowDown','Enter',' '].includes(event.key)
          || done || document.querySelector('dialog[open]')) return;
      event.preventDefault();
      event.stopPropagation();
      keys.add(event.key);
      const dx=event.key==='ArrowLeft'?-1:event.key==='ArrowRight'?1:0;
      const dy=event.key==='ArrowUp'?-1:event.key==='ArrowDown'?1:0;
      if (key==='cars') {
        if (dx) lane=clamp(lane+dx,-1,1);
        else if (event.key!=='ArrowDown' && y>=h*.8-1) {vy=-455;sound('bounce');}
      } else {
        px=clamp(px+dx*w*.08,0,w);
        py=clamp(py+dy*h*.08,0,h);
        held=true;
        if (key==='color-balloons') {
          for(const o of objects) if(Math.hypot(px-o.x,py-o.y)<o.radius+15) pop(o);
        }
      }
    }
    function keyUp(event) {
      keys.delete(event.key);
      if (!keys.size) held=!!pointers.size;
    }
    window.addEventListener('keydown',keyDown,true);
    window.addEventListener('keyup',keyUp,true);
    for (const event of ['pointerdown','pointermove','pointerup','pointercancel']) canvas.addEventListener(event,pointer);
    section.append(canvas);
    const observer=new ResizeObserver(resize);
    observer.observe(canvas);
    frame=requestAnimationFrame(tick);
    stop(()=>{
      disposed=true;
      cancelAnimationFrame(frame);
      observer.disconnect();
      window.removeEventListener('keydown',keyDown,true);
      window.removeEventListener('keyup',keyUp,true);
      window.MochiVoice.stop();
      for(const s of Object.values(effects)) s.pause();
    });
    return section;
  }
  window.MochiGames={games,play};
})();
