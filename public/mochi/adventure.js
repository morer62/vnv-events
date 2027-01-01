(() => {
  'use strict';
  const games={
    tubos:{title:['Tubos de colores','Color Tubes'],art:'tubos',tip:['Junta cada color en su tubo.','Put each color in its own tube.'],isNew:true},
    autobuses:{title:['Autobuses locos','Crazy Buses'],art:'autobuses',tip:['Saca los autobuses y recoge a todos.','Clear the lot and pick everyone up.'],isNew:true},
    vuelta:{title:['La vuelta de los amigos','Friends Go Round'],art:'vuelta',tip:['Manda el autobús correcto antes de que se llene.','Send the right bus before it fills up.'],isNew:true},
    arcoiris:{title:['Bolita Arcoíris','Rainbow Ball'],art:'arcoiris',tip:['Rebota, escoge tu camino y píntalo todo.','Bounce, pick your path and paint it all.'],moreLevels:true},
    pandilla:{title:['Pandilla Mochi',"Mochi's Crew"],art:'pandilla',tip:['Elige la puerta que da más.','Choose the gate that gives you more.']},
    memoria:{title:['Memoria de Mochi','Mochi Memory'],art:'memoria',tip:['Encuentra las parejas.','Match the pairs.']},
    lengua:{title:['La lengua de Mochi','Mochi Swing'],art:'lengua',tip:['Balancéate y tumba la torre.','Swing and topple the tower.']},
    fruit:{title:['Fruta Pum','Fruit Pop'],art:'fruit',tip:['Junta tres frutas iguales.','Match three fruits.']},
    buddies:{title:['Bloquecitos','Block Buddies'],art:'buddies',tip:['Gira las piezas y llena filas.','Turn the pieces and fill rows.']},
    brinca:{title:['Brinca Mochi','Mochi Hop'],art:'brinca'},
    neon:{title:['Carritos Neón','Neon Cars'],art:'neon',tip:['Corre al ritmo de la música.','Race to the beat of the music.']},
    aventura:{title:['La aventura de Mochi',"Mochi's Adventure"],art:'aventura',tip:['Corre, salta y abre regalos.','Run, jump and open presents.']},
    flight:{title:['Vuelo de Mochi','Mochi Flies'],art:'cape'},
    fila:{title:['La fila de amigos','Friends in Line'],art:'fila'},
    encierra:{title:['Encierra la bolita','Trap the Ball'],art:'encierra',tip:['Llena la figura sin que te toquen.','Fill the shape without getting hit.']},
    leap:{title:['Salta hojas','Lily Leap'],art:'leap'},
    cars:{title:['Carritos','Cars'],word:['¡Vamos!','Go!'],art:'cars',speed:185,size:100,gap:140,reward:5,difficulty:1},
    blocks:{title:['Rompebloques','Block Buster'],word:['¡Más!','More!'],art:'blocks',speed:235,size:10,gap:4,reward:12,difficulty:1},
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
    const score=node('strong'),best=node('span');
    let steering=0,roadStep=0,started=!['cars','blocks','bouncing-ball'].includes(key);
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
      if (done && w) return;
      const oldW=w,oldH=h;
      w=width;
      h=height;
      canvas.width=Math.ceil(w*ratio);
      canvas.height=Math.ceil(h*ratio);
      ctx.scale(ratio,ratio);
      if (!oldW) {
        x=px=w/2;
        y=py=h*(key==='cars'?.8:.65);
        if (key==='blocks') resetBoard();
        if (key==='bouncing-ball') platforms();
      } else {
        x*=w/oldW;px*=w/oldW;y*=h/oldH;py*=h/oldH;
        for (const obj of [...objects,...balls,...shots,...bursts]) {obj.x*=w/oldW;obj.y*=h/oldH;}
        if (key==='blocks') {
          for (const item of [...objects,...walls]) {
            item.width*=w/oldW;
            item.height*=h/oldH;
          }
          for (const wall of walls) {wall.x*=w/oldW;wall.y*=h/oldH;}
        }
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
      const columns=w<480?13:19, rows=11;
      const cellW=w*.9/columns,cellH=h*.51/rows;
      const left=w*.05, top=h*.1;
      const middle=Math.floor(columns/2);
      // Alternating passages and pockets leave room for the ball to change direction.
      for (let i=0;i<columns;i++) for (let j=0;j<rows;j++) {
        const middleLane=i===middle && j!==3 && j!==7;
        const sideLane=(i===3 || i===columns-4) && j>1 && j<9;
        const path=j%4===2 && (j===2?i<middle:i>middle);
        if (middleLane || sideLane || path || (i+j+board)%11===0) continue;
        const cx=left+(i+.5)*cellW, cy=top+(j+.5)*cellH;
        if (Math.abs(cx-w*.5)<cellW && (j<3 || j>6)) continue;
        if ((cx<w*.3 && Math.abs(cy-h*.32)<cellH*.8) || (cx>w*.7 && Math.abs(cy-h*.41)<cellH*.8)) continue;
        objects.push({x:cx,y:cy,
          width:cellW-3,height:cellH-3,color:colors[(Math.floor(j/2)+board)%6]});
      }
      const wall=(x,y,width,height)=>walls.push({x:w*x,y:h*y,width:w*width,height:h*height});
      wall(.5,.17,.018,.14);
      wall(.5,.49,.018,.16);
      wall(.17,.32,.24,.022);
      wall(.83,.41,.24,.022);
      wall(.31,.68,.22,.022);
      wall(.69,.68,.22,.022);
      wall(.20,.75,.016,.16);
      wall(.80,.75,.016,.16);
      launch(w/2,h*.81,1);
    }
    function deflect(ball,obstacle) {
      const dx=ball.x-obstacle.x, dy=ball.y-obstacle.y;
      const overlapX=obstacle.width/2+8-Math.abs(dx);
      const overlapY=obstacle.height/2+8-Math.abs(dy);
      if (overlapX<=0 || overlapY<=0) return false;
      if (overlapX<overlapY) {
        const side=dx>=0?1:-1;
        ball.x+=side*overlapX;
        ball.dx=side*Math.abs(ball.dx);
      } else {
        const side=dy>=0?1:-1;
        ball.y+=side*overlapY;
        ball.dy=side*Math.abs(ball.dy);
      }
      return true;
    }
    function blockGame(dt) {
      const bar=easy?Math.min(w*.5,230):Math.min(w*.25,115);
      x=clamp(px,bar/2,w-bar/2);
      if (show) art(['fish','stars','frog'][board%3],w/2,h*.39,Math.min(w*.62,h*.6));
      for (const wall of walls) rect(wall.x-wall.width/2,wall.y-wall.height/2,wall.width,wall.height,'#416c91',5);
      for (const obj of objects) rect(obj.x-obj.width/2,obj.y-obj.height/2,obj.width,obj.height,obj.color,5);
      rect(x-bar/2,h-50,bar,18,hue,10);
      for (const ball of balls) {
        ball.x+=ball.dx*dt;ball.y+=ball.dy*dt;
        if (ball.x<9 || ball.x>w-9) {ball.dx*=-1;ball.x=clamp(ball.x,9,w-9);}
        if (ball.y<10) {ball.dy=Math.abs(ball.dy);ball.y=10;}
        if (ball.dy>0 && ball.y>=h-59 && ball.y<=h-39 && Math.abs(ball.x-x)<bar/2+7) {
          const angle=clamp((ball.x-x)/(bar/2),-1,1)*1.14;
          const speed=config.speed*(easy?.8:Math.min(1.6,1+stars/140));
          ball.y=h-59;
          ball.dx=Math.sin(angle)*speed;
          ball.dy=-Math.cos(angle)*speed;
          sound('bounce');
        }
        if (ball.y>=h-9) {
          if (!easy) {ball.lost=true;continue;}
          ball.dy=-Math.abs(ball.dy);ball.y=h-9;
        }
        for (const wall of walls) deflect(ball,wall);
        const hit=objects.find(o=>!o.used && deflect(ball,o));
        if (hit) {
          stars++;
          if (stars%config.reward===0) bursts.push({x:hit.x,y:hit.y});
          hit.used=true;
          spark(hit.x,hit.y,hit.color,4);
          sound('blocks');
        }
        circle(ball.x,ball.y,9,'#fff');
        circle(ball.x-2,ball.y-2,5,'#f6d88a');
      }
      balls=balls.filter(ball=>!ball.lost);
      if (!balls.length) {end(true);return;}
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
      if (y>h-32) {
        if (!easy) {art('ball',x,h-32,68);end(true);return;}
        cloud(x,h-11,48);vy=-490;y=h-32;sound('bounce');miss++;
      }
      art('ball',x,y,68);
    }
    function roadCenter(depth) {
      const horizon=travel/1250+depth*1.15;
      return w*(.5+.14*(Math.sin(horizon)-Math.sin(travel/1250+1.15))*(1-depth));
    }
    function roadX(lane,depth) {
      return roadCenter(depth)+lane*w*(.055+.215*depth);
    }
    function road() {
      const place=Math.floor(elapsed/22)%4;
      const sky=ctx.createLinearGradient(0,0,0,h*.3);
      sky.addColorStop(0,place===3?'#283162':'#79c4f9');
      sky.addColorStop(1,place===3?'#c283bd':'#fff7df');
      rect(0,0,w,h,['#87ce91','#ffe19d','#8ccca3','#293867'][place]);
      rect(0,0,w,h*.24,sky);
      for (let i=0;i<4;i++) cloud((w+i*w*.4-travel*.04%w)%w,h*(.09+i%2*.07),Math.min(38,w*.08));
      if (place===1) rect(0,h*.24,w,h*.2,'#57bed4');
      for (let i=0;i<10;i++) {
        const p=(travel/470+i/10)%1;
        const yy=h*(.22+.78*p*p);
        const edge=w*(.085+.37*p);
        for (const side of [-1,1]) {
          const xx=roadCenter(p)+side*(edge+38*p);
          if (place===3) star(xx,yy-38*p,9*p);
          else {
            rect(xx-6*p,yy-54*p,12*p,54*p,'#865a45',3);
            circle(xx,yy-66*p,30*p,'#388566');
            circle(xx-9*p,yy-76*p,20*p,'#64b578');
          }
        }
      }
      function stripe(offset,width,color) {
        ctx.fillStyle=color;
        ctx.beginPath();
        for(let i=0;i<=30;i++) {
          const p=i/30;
          ctx.lineTo(roadX(offset-width,p),h*(.22+.78*p*p));
        }
        for(let i=30;i>=0;i--) {
          const p=i/30;
          ctx.lineTo(roadX(offset+width,p),h*(.22+.78*p*p));
        }
        ctx.closePath();
        ctx.fill();
      }
      stripe(0,1.73,'#fff2cf');
      stripe(0,1.65,'#42596d');
      for (const side of [-1,1]) {
        stripe(side*1.57,.018,'#ffda83');
        for (let i=0;i<13;i++){
          const p=(travel/500+i/13)%1;
          const yy=h*(.22+.78*p*p);
          rect(roadX(side*.5,p)-2,yy,Math.max(1,6*p),h*.055*p,'#fff7e3',3);
        }
      }
    }
    function roadCar(ground) {
      const size=Math.min(config.size,w*.24,h*.24);
      const lift=ground-y;
      ctx.save();
      ctx.globalAlpha=.25;
      ctx.fillStyle='#122d40';
      ctx.beginPath();
      ctx.ellipse(x,ground+size*.33,size*.55-lift*.05,size*.16,0,0,Math.PI*2);
      ctx.fill();
      ctx.restore();
      if (boost>0||power>0) {
        for (let i=0;i<6;i++) rect(x-size*.36+i*size*.12,y,Math.ceil(size*.12),h-y,colors[i],4);
      }
      ctx.save();
      ctx.translate(x,y);
      ctx.rotate(calm?0:steering*.19);
      ctx.transform(1,0,calm?0:-steering*.22,1,0,0);
      art('rear',0,0,size*1.4);
      ctx.restore();
    }
    function drive(dt) {
      const speed=config.speed*level*(boost||power?1.5:1);
      travel+=speed*dt;
      const ground=h*.8;
      y=Math.min(ground,y+vy*dt);
      vy+=h*1.95*dt;
      if (y>=ground) vy=0;
      const target=roadX(lane,.86);
      const delta=(target-x)/Math.max(1,w*.22);
      steering+=(clamp(delta*1.65,-1,1)-steering)*Math.min(1,dt*11);
      x+=(target-x)*Math.min(1,dt*9);
      road();
      if (started && spawn<=0) {
        const hazard=roadStep%3===2 || (elapsed>25 && roadStep%3===1);
        const type=hazard?'pool':['star','star','ramp','turbo'][roadStep%4];
        const column=roadStep<3?0:Math.floor(random(-1,2));
        objects.push({x:column,type,pass:0});
        if (hazard && elapsed>12) objects.push({x:column===1?0:column+1,type:'star',pass:0});
        if (hazard && elapsed>30) objects.push({x:column===1?-1:column===0?-1:1,type:'pool',pass:0});
        roadStep++;
        spawn=Math.max(.78,1.26-elapsed*.008);
      }
      for (const obj of objects) {
        obj.pass+=dt*speed/Math.max(380,h*.8);
        const p=obj.pass;
        const xx=roadX(obj.x,p);
        const yy=h*(.22+.78*p*p);
        const size=Math.min(w*.096,10+p*28);
        if (obj.type==='star' && !obj.used) star(xx,yy,size);
        if (obj.type==='pool') {
          rect(xx-size,yy-size*.5,size*2,size,'#f78d45',6);
          for(let k=-1;k<2;k++) rect(xx+k*size*.65-size*.13,yy-size*.46,size*.26,size*.92,'#fff0c5',3);
          rect(xx-size,yy+size*.39,size*2,size*.17,'#9c4433',3);
        }
        if (obj.type==='ramp'||obj.type==='turbo') {
          rect(xx-size,yy-size*.32,size*2,size*.65,obj.type==='ramp'?'#ffbd59':'#6ad8aa',5);
          star(xx,yy,Math.min(size,14));
        }
        if (obj.used || p<.83 || p>.96 || Math.abs(x-xx)>w*.115) continue;
        if (obj.type==='pool' && y>=ground-h*.045 && !power) {
          if (!easy) {
            roadCar(ground);
            end(true);
            return;
          }
          miss++;
          boost=0;
          spark(x,y,'#fff3d1');
        } else {
          if (obj.type==='turbo') {boost=1.8;sound('turbo');}
          if (obj.type==='ramp' && y>=ground-1) jump();
          collect({x:xx,y:yy});
        }
        obj.used=true;
      }
      objects=objects.filter(o=>o.pass<1.08);
      roadCar(ground);
      score.textContent='★ '+stars;
      best.textContent=t('Récord','Best')+' '+Math.max(stars,ui.best||0);
    }
    function jump(){
      if (y<h*.8-1) return;
      vy=-h*.76;
      sound('bounce');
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
      if (done) return;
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
      if (!calm && elapsed<2.5 && key!=='blocks') art('hand',w*.55+Math.sin(elapsed*4)*35,h*.67,70);
      if (!['blocks','cars','bouncing-ball'].includes(key)) {
        for(let i=0;i<10;i++) star(24+i*22,24,10,i<(stars+award)%10?'#f6d88a':'#ffffff90');
        star(255,24,15,prize);
      }
      if (key==='blocks'||key==='bouncing-ball') {
        score.textContent='★ '+stars;
        best.textContent=t('Récord','Best')+' '+Math.max(stars,ui.best||0);
      }
      if (!started && ['blocks','bouncing-ball'].includes(key)) {
        ctx.fillStyle='#183954';
        ctx.textAlign='center';
        ctx.font='600 20px Fredoka';
        ctx.fillText(t('Toca para jugar','Tap to play'),w/2,key==='blocks'?h*.8-32:h*.55);
        ctx.textAlign='start';
      }
      if(power>0) for(let i=0;i<8;i++) star(w*(i+.5)/8,h*.16,19,colors[i%6]);
    }
    function pointer(event) {
      if (done) return;
      event.preventDefault();
      const bounds=canvas.getBoundingClientRect();
      px=event.clientX-bounds.left;py=event.clientY-bounds.top;
      if (event.type==='pointerdown') {
        started=true;
        canvas.setPointerCapture(event.pointerId);
        pointers.set(event.pointerId,{x:px,y:py});
        if (key==='color-balloons') {
          for (const o of objects) if (Math.hypot(px-o.x,py-o.y)<o.radius+12) pop(o);
        }
      } else if (event.type==='pointermove') {
        const start=pointers.get(event.pointerId);
        if (!start) return;
        if (key==='cars' && Math.abs(px-start.x)>Math.min(40,w*.10)) {
          lane=clamp(lane+Math.sign(px-start.x),-1,1);
          start.x=px;start.swipe=true;
        } else if(key!=='cars') pointers.set(event.pointerId,{x:px,y:py});
      } else {
        if (key==='cars'&&event.type==='pointerup'&&!pointers.get(event.pointerId)?.swipe&&y>=h*.8-1) {
          jump();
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
    function end(crashed=false) {
      if (done) return;
      done=true;
      window.MochiVoice.stop();
      report('round-end',Math.min(stars,300),{label:crashed?'crash':''});
      listening=false;
      sound(crashed?'bounce':'cheer');
      const result=['cars','blocks','bouncing-ball'].includes(key)?{points:stars,best:ui.best||0,crashed}:null;
      ui.finish(section,()=>report('again'),false,result);
    }
    function tick(now) {
      if (disposed || done) return;
      if (!w || !h) {frame=requestAnimationFrame(tick);return;}
      const dt=last?Math.min(.04,(now-last)/1000):0;
      last=now;
      if (!document.hidden && !document.querySelector('dialog[open]')) {
        if (started) elapsed+=dt;
        draw(started?dt:0);
        if (done) return;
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
      started=true;
      const dx=event.key==='ArrowLeft'?-1:event.key==='ArrowRight'?1:0;
      const dy=event.key==='ArrowUp'?-1:event.key==='ArrowDown'?1:0;
      if (key==='cars') {
        if (dx && !event.repeat) lane=clamp(lane+dx,-1,1);
        else if (!dx && event.key!=='ArrowDown' && !event.repeat) jump();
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
    if (['cars','blocks','bouncing-ball'].includes(key)) {
      const header=node('div','sky-head');
      header.append(score,best);
      section.append(header);
    }
    if (ui.roundFinished && ['cars','blocks','bouncing-ball'].includes(key)) {
      done=true;
      ui.finish(section,()=>report('again'),false,{points:ui.lastPoints,best:ui.best||0,crashed:ui.crashed});
    }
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
