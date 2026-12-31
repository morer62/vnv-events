'use strict';
// Shared level screen for the five arcade games. The map owns input, audio and progress.
window.MochiScene = ({
  $,
  cv,
  g: ctx,
  MOCHI,
  LANG,
  calma,
  datos,
  session,
  friends,
  difficulty: { dif, sabor },
  azar,
  son,
  escucha,
  rr,
  bola,
  S,
  M,
  ORDEN,
  IC,
  fuegos,
  settings,
  audio,
}) => {
  const en = LANG === 'en';
  const t = (es, enText) => (en ? enText : es);
  const game = document.body.dataset.game;
  const base = document.body.dataset.base;
  const words = {
    flight: ['¡Arriba!', 'Up!'],
    blocks: ['¡Más!', 'More!'],
    'bouncing-ball': ['¡Salta!', 'Jump!'],
    'color-balloons': ['¡Pum!', 'Pop!'],
    stars: ['¡Fuego!', 'Fire!'],
  };
  const T = {
    v: t('Volver', 'Back'),
    mic: t('Jugar con mi voz', 'Play with my voice'),
    mic1: t('Mochi te escucha', 'Mochi is listening'),
    ya: t(...words[game]),
    sig: t('Siguiente', 'Next'),
    otra: t('Otra vez', 'Again'),
    mapa: t('Mapa', 'Map'),
    seguir: t('Jugar nivel', 'Play level'),
    w: t(['Campo', 'Playa', 'Nieve', 'Dulces', 'Ciudad'], ['Farm', 'Beach', 'Snow', 'Candy', 'City']),
    d: t(
      ['Fácil', 'Medio', 'Difícil', 'Muy difícil', 'Experto'],
      ['Easy', 'Medium', 'Hard', 'Very hard', 'Expert'],
    ),
  };
  const AJ = { niveles: 20, porMundo: 4 };
  // Each lap changes the scenery, while the challenge increases more gently.
  const difficulty = () => 1 - Math.exp(-(dif(nivel) - 1) / 30);
  let challengeLevel = {};
  const J = { modo: 'menu' };
  let freeze = 0;
  const colors = ['#ea7189', '#368fc8', '#64c699', '#ae80dc', '#ffad63', '#f6d88a'];
  const clamp = (x, min, max) => Math.min(max, Math.max(min, x));
  const limit = clamp;
  const random = (min, max) => min + Math.random() * (max - min);
  const neighborhoods = [
    ['pizzeria', 'La pizzería', 'The Pizzeria', '#282866', '#bd8ac1', '🍕'],
    ['cat-house', 'El gato dormido', 'The Sleeping Cat', '#222051', '#cf88a6', '💤'],
    ['tower', 'La torre del DJ', 'DJ Tower', '#1a2059', '#806ee4', '🎧'],
    ['castle', 'El castillo', 'The Castle', '#48245d', '#d67896', '👑'],
    ['wheel', 'El parque de diversiones', 'The Fun Fair', '#30356d', '#e4a466', '🎡'],
    ['port', 'El puerto', 'The Harbor', '#174477', '#73c1dd', '⚓'],
    ['pond', 'El estanque', 'The Pond', '#1e4052', '#82ac92', '🌸'],
  ];
  const images = {};
  for (const name of [
    ...neighborhoods.map((row) => row[0]),
    'balloon',
    'cape',
    'octopus',
    'cloud',
    'train',
    'rocket',
    'ball',
    'frog',
    'fish',
  ]) {
    images[name] = new Image();
    images[name].src = base + 'art/' + name + '.webp';
  }
  const tune = new Audio();
  tune.loop = true;
  const hue = '#12664e';
  let nivel = 1,
    world,
    w,
    h,
    x,
    y,
    px,
    py,
    velocity,
    elapsed,
    travel,
    zone,
    light,
    secret,
    stars,
    miss,
    shield,
    invulnerable,
    boost,
    asked,
    need,
    objects,
    particles,
    balls,
    shots,
    bursts,
    spawn,
    points,
    progress,
    held,
    keys = new Set();
  let randomBalloon;
  let timer = 0,
    goalX = 0,
    phase = 0,
    score = '',
    message = '',
    messageTime = 0,
    barSize = 0,
    streak = 0,
    combo = 0,
    requested = -1,
    extra = 0;
  const pointers = new Map();
  const difficult = () => settings.mode !== 'easy' && (datos.f?.[nivel] || 0) < 2;
  function resize() {
    const ratio = Math.min(2, devicePixelRatio || 1);
    const ow = w,
      oh = h;
    w = innerWidth;
    h = innerHeight;
    cv.width = Math.round(w * ratio);
    cv.height = Math.round(h * ratio);
    ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
    if (!ow || !oh || J.modo === 'menu') return;
    const sx = w / ow,
      sy = h / oh;
    x *= sx;
    px *= sx;
    y *= sy;
    py *= sy;
    for (const o of [...objects, ...balls, ...shots, ...bursts]) {
      if (o.x !== undefined) o.x *= sx;
      if (o.y !== undefined) o.y *= sy;
      if (o.width) o.width *= sx;
      if (o.height) o.height *= sy;
    }
  }
  addEventListener('resize', resize);
  resize();
  function rect(x, y, width, height, color, r = 0) {
    ctx.fillStyle = color;
    rr(ctx, x, y, width, height, r);
    ctx.fill();
  }
  function circle(x, y, r, color) {
    ctx.fillStyle = color;
    ctx.beginPath();
    ctx.arc(x, y, Math.max(0, r), 0, Math.PI * 2);
    ctx.fill();
  }
  function art(name, x, y, size) {
    const img = images[name];
    if (img?.naturalWidth) ctx.drawImage(img, x - size / 2, y - size / 2, size, size);
    else circle(x, y, size / 2, hue);
  }
  function star(x, y, r, color = '#F6D88A') {
    ctx.fillStyle = color;
    ctx.beginPath();
    for (let i = 0; i < 10; i++) {
      const angle = (i * Math.PI) / 5 - Math.PI / 2;
      const radius = i % 2 ? r * 0.53 : r;
      ctx.lineTo(x + Math.cos(angle) * radius, y + Math.sin(angle) * radius);
    }
    ctx.fill();
  }
  function cloud(x, y, r) {
    circle(x - r * 0.56, y, r * 0.56, '#fff');
    circle(x + r * 0.56, y, r * 0.58, '#fff');
    circle(x, y - r * 0.3, r * 0.8, '#fff');
    rect(x - r * 0.6, y, r * 1.2, r * 0.57, '#fff', 12);
  }
  function spark(x, y, color, count = 10) {
    for (let i = 0; i < (calma ? 2 : count); i++)
      particles.push({ x, y, dx: random(-115, 115), dy: random(-180, 25), color, life: 0.75 });
  }
  function sprite(key, cx, cy, d) {
    const image = images[key];
    if (image.naturalWidth) ctx.drawImage(image, cx - d / 2, cy - d / 2, d, d);
  }
  function landscape(offset=0) {
    const scenery=M[ORDEN[world]];
    const sky=ctx.createLinearGradient(0,0,0,h);
    sky.addColorStop(0,scenery.c[0]);
    sky.addColorStop(.65,scenery.c[1]);
    sky.addColorStop(1,scenery.c[2]);
    rect(0,0,w,h,sky);
    const ground=h*.85;
    const span=Math.max(85,Math.min(w*.24,h*.36));
    for (let layer=0; layer<2; layer++) {
      const step=span*(layer?1:1.4);
      const shift=offset*(layer?.28:.11);
      const first=Math.floor(shift/step);
      for (let i=-1;i<=w/step+1;i++) {
        const cx=i*step-shift%step;
        const height=(layer?.13:.22)*h;
        ctx.fillStyle=scenery.mon[layer];
        ctx.beginPath();
        ctx.ellipse(cx,ground,step*.8,height*(.7+.23*Math.cos(i+first)),0,Math.PI,2*Math.PI);
        ctx.fill();
      }
    }
    rect(0,ground,w,h-ground,scenery.a);
    rect(0,ground+14,w,h-ground,scenery.b);
    const items=scenery.p.filter(key=>key!=='mochiCartel');
    const shift=offset*.35;
    for (let i=-1;i<=w/span+1;i++) {
      const item=S[items[(i+1+Math.floor(shift/span))%items.length]];
      const height=span*(i%2?.84:1.04);
      const width=height*item.width/item.height;
      ctx.drawImage(item,i*span-shift%span+span*.5-width*.5,ground-height*.91,width,height);
    }
  }
  function city() {
    const row = neighborhoods[zone];
    ctx.save();
    ctx.filter='brightness(.73)';
    const sky = ctx.createLinearGradient(0, 0, 0, h);
    sky.addColorStop(0, row[3]);
    sky.addColorStop(1, row[4]);
    ctx.fillStyle = sky;
    ctx.fillRect(0, 0, w, h);
    for (let i = 0; i < 75; i++) {
      const sx = (w + ((i * 173 - travel * 0.034) % w)) % w;
      star(sx, (i * 89) % h, 2 + (i % 3), '#fffada');
    }
    const span = Math.min(w * 0.18, h * 0.24);
    for (let i = 0; i < Math.ceil(w / span) + 2; i++) {
      const j = i + Math.floor((travel * 0.14) / span);
      const left = i * span - ((travel * 0.14) % span);
      const high = h * (0.16 + ((j * 5) % 11) * 0.018);
      rect(left, h - high, span * 0.94, high, light ? '#bca7eb' : '#66578d', 8);
      for (let k = 0; k < 3; k++)
        for (let n = 0; n < 4; n++) {
          rect(
            left + span * (0.17 + k * 0.24),
            h - high + 12 + n * 17,
            span * 0.1,
            9,
            light || (j + k + n) % 3 === 0 ? '#ffeb99' : '#9985c2',
            3,
          );
        }
    }
    const side = Math.min(w * 0.28, h * 0.4);
    for (let i = 0; i < Math.ceil(w / side) + 2; i++) {
      const j = i + Math.floor((travel * 0.36) / side);
      const cx = i * side + side / 2 - ((travel * 0.36) % side);
      const key = neighborhoods[(j + zone) % 7][0];
      if (light) {
        ctx.shadowBlur = 25;
        ctx.shadowColor = '#ffe88c';
      }
      sprite(key, cx, h - side * 0.44, side);
      ctx.shadowBlur = 0;
    }
    ctx.restore();
    if (secret > 0) {
      ctx.font = Math.min(100, h * 0.18) + 'px sans-serif';
      ctx.fillText(row[5], w * 0.7, h * 0.25);
    }
  }
  function say(text) {
    message = text;
    messageTime = 1.2;
  }
  function challenge() {
    if (asked || !session.mic) return;
    asked = true;
    session.oye = true;
    timer = 3;
    $('pide').classList.add('on');
  }
  function grant(spoken) {
    timer = 0;
    session.oye = false;
    $('pide').classList.remove('on');
    boost = spoken ? 4 : 2;
    if (game === 'blocks' && balls.length===1) launch(x, h - 74, 2);
    if (game === 'bouncing-ball') velocity = -Math.sqrt(h) * 22;
    if (game === 'color-balloons')
      for (const o of objects) if (o.color === requested || requested < 0) pop(o);
    if (game === 'stars') for (let i = 0; i < 6; i++) bursts.push({ x: (w * (i + 1)) / 7, y: 80 });
    son.turbo();
  }
  $('pide').onclick = () => {
    if (timer) grant(false);
  };
  function arranca(n) {
    session.reset();
    session.start(n);
    nivel = n;
    challengeLevel = sabor(n);
    randomBalloon = azar(n*977+23);
    world = Math.floor((n - 1) / 4) % 5;
    J.modo = 'juega';
    zone = world;
    x = px = w / 2;
    y = py = h * 0.68;
    elapsed =
      travel =
      velocity =
      light =
      secret =
      stars =
      miss =
      boost =
      timer =
      extra =
      progress =
      spawn =
        0;
    invulnerable = freeze = 0;
    asked = held = false;
    points = 0;
    goalX = w * 0.22;
    phase = 0;
    shield = challengeLevel.shield ? 2 : 1;
    message = '';
    messageTime = 0;
    objects = [];
    particles = [];
    balls = [];
    shots = [];
    bursts = [];
    requested = -1;
    combo = streak = 0;
    keys.clear();
    pointers.clear();
    document.body.classList.remove('menu');
    $('menu').classList.remove('on');
    $('fin').classList.remove('on');
    $('pide').classList.remove('on');
    cv.focus({ preventScroll: true });
    if (game === 'flight') {
      x = goalX;
      y = h * 0.47;
      need = 12 + Math.floor(difficulty()*10);
      tune.src = base + 'audio/city-' + zone + '.mp3';
      tune.volume = settings.volume / 480;
      if (!session.mudo) tune.play().catch(() => {});
    } else if (game === 'blocks') {
      board();
      if (session.laps && n>1) serve();
    }
    else if (game === 'bouncing-ball') platforms();
    else if (game === 'stars') need = 11 + Math.floor(22 * difficulty()) + (challengeLevel.g ? 5 : 0);
    else need = 18 + Math.floor(30 * difficulty()) + (challengeLevel.g ? 5 : 0);
  }
  function lose(reason) {
    if (invulnerable > 0) return;
    miss++;
    son.golpe();
    freeze = 0.32;
    say(t('¡PUM!', 'CRASH!') + '  −1');
    if (miss === 3) {
      finish(false, reason);
      return;
    }
    invulnerable = 2;
  }
  function finish(won, reason) {
    if (J.modo !== 'juega') return;
    J.modo = 'resultado';
    J.resultado = { won, reason, left: 1.9 };
    tune.pause();
    session.oye = false;
    $('pide').classList.remove('on');
    if (won) {
      son.meta();
      son.publico();
      fuegos(6);
    } else son.pierde();
  }
  function result(won, reason) {
    J.modo = 'fin';
    const e = won ? 1 + Number(miss < 2) + Number(miss === 0) : 0;
    if (won) {
      datos.e[nivel] = Math.max(datos.e[nivel] || 0, e);
      if (nivel === datos.n && (session.laps || nivel < 20)) datos.n++;
      fuegos(nivel % 4 === 0 ? 16 : 8);
    }
    if (session.save(nivel,e,game==='bouncing-ball'?points:0)) return;
    $('fin').className = 'capa on ' + (won ? 'gana' : 'pierde') + (won && nivel % 4 === 0 ? ' copon' : '');
    $('ftit').textContent = won
      ? nivel % 4 === 0
        ? t('¡Mundo completo!', 'World complete!')
        : t('¡Ganaste!', 'You won!')
      : t('¡Casi!', 'So close!');
    $('fsub').textContent = reason;
    if (game==='blocks') blockSummary();
    $('est').innerHTML = IC.e.repeat(3);
    [...$('est').children].forEach((item, i) => {
      if (i < e) setTimeout(() => item.classList.add('on'), 220 + 320 * i);
    });
    $('sig').style.display = won ? '' : 'none';
    $('otra').className = won ? 'sec' : 'gran';
    $(won ? 'sig' : 'otra').focus({ preventScroll: true });
  }
  function drawStatus() {
    $('barra').style.width = Math.min(100, progress * 100) + '%';
    if (!session.laps) $('lugar').textContent = t('Nivel ', 'Level ') + nivel;
    $('mon').textContent = score;
    if (game !== 'color-balloons') {
      for (let i = 0; i < 3; i++)
        bola(
          ctx,
          25 + i * 26,
          h - 22,
          10,
          i < 3 - miss ? '#a4f7ff' : '#8ca7bc',
          i < 3 - miss ? '#3c87b9' : '#596b81',
        );
    }
    if (J.modo === 'resultado') {
      const won = J.resultado.won;
      ctx.fillStyle = won ? '#66420052' : '#14365d89';
      rect(0, 0, w, h, ctx.fillStyle);
      ctx.textAlign = 'center';
      ctx.font = '600 ' + Math.min(w * 0.14, 85) + 'px Fredoka';
      ctx.strokeStyle = '#1b3a4b';
      ctx.lineWidth = 8;
      const label = won ? t('¡Ganaste!', 'You won!') : t('¡Casi!', 'So close!');
      ctx.strokeText(label, w / 2, h / 2);
      ctx.fillStyle = won ? '#ffd84d' : '#c1ebff';
      ctx.fillText(label, w / 2, h / 2);
      ctx.textAlign = 'start';
      return;
    }
    if (messageTime > 0) {
      ctx.textAlign = 'center';
      ctx.font = '600 ' + Math.min(w * 0.1, 48) + 'px Fredoka';
      ctx.lineWidth = 5;
      ctx.strokeStyle = '#253961';
      ctx.fillStyle = '#ffd84d';
      ctx.strokeText(message, w * 0.5, h * 0.28);
      ctx.fillText(message, w * 0.5, h * 0.28);
      ctx.textAlign = 'start';
    }
  }
  function obstacle(kind,x,y,size,upper) {
    const width=size*.87;
    const left=x-width/2;
    const top=upper?y-size:y;
    const right=x+width/2;
    ctx.save();
    ctx.lineWidth=3;
    ctx.strokeStyle='#fff9d1';
    function part(px,py,w,h,paint,r=6) {
      rect(px,py,w,h,paint,r);
      ctx.stroke();
    }
    if (kind==='crane') {
      const mast=size*.24;
      part(x-mast/2,y+10,mast,h-y,'#ee9635',5);
      for (let n=y+size*.3;n<h;n+=size*.28) {
        ctx.beginPath();
        ctx.moveTo(x-mast/3,n);
        ctx.lineTo(x+mast/3,n+size*.22);
        ctx.lineTo(x-mast/3,n+size*.22);
        ctx.stroke();
      }
      part(left,y,width,size*.19,'#fdc03e',6);
      part(x-mast*.55,y+size*.19,mast*1.6,size*.29,'#dd6540');
      rect(x-mast*.4,y+size*.23,mast*1.2,size*.14,'#c6eef5',4);
      rect(left+7,y+size*.2,3,size*.41,'#fff9d1');
      part(left+1,y+size*.56,size*.16,size*.13,'#ee9635',3);
    } else if (kind==='tower') {
      part(left+size*.1,y+size*.16,width-size*.2,h-y,'#342f6c',8);
      part(left,y,width,size*.18,'#a760c9',8);
      for (let n=y+size*.3;n<h;n+=size*.34) {
        for (const i of [-1,0,1]) {
          rect(x+i*size*.18-4,n,8,size*.14,(n+i)%3<1?'#ffef95':'#94d4fb',3);
        }
      }
      rect(left+6,y+3,width-12,4,'#ffd884',2);
    } else if (kind==='balloon') {
      const center=top+size*.39;
      bola(ctx,x,center,size*.39,'#fff3c5','#ff7673','#aa2b62');
      ctx.stroke();
      ctx.beginPath();
      ctx.ellipse(x,center,size*.17,size*.39,0,0,2*Math.PI);
      ctx.fillStyle='#ffbb55';
      ctx.fill();
      ctx.stroke();
      for (const dx of [-1,1]) {
        ctx.beginPath();
        ctx.moveTo(x+dx*size*.15,center+size*.35);
        ctx.lineTo(x+dx*size*.08,y-size*.16);
        ctx.stroke();
      }
      part(x-size*.13,y-size*.18,size*.26,size*.18,'#a45c29',4);
    } else {
      const cy=top+size*.55;
      for (const [cx,dy,r] of [[-.28,.11,.17],[.26,.09,.19],[0,-.12,.31]]) {
        circle(x+cx*size,cy+dy*size,r*size,'#9480c8');
        ctx.stroke();
      }
      part(left,cy-size*.07,right-left,size*.44,'#8371b5',size*.2);
      for (const dx of [-1,1]) {
        circle(x+dx*size*.15,cy+size*.09,size*.054,'#2b204d');
        circle(x+dx*size*.16,cy+size*.07,size*.022,'white');
      }
      ctx.beginPath();
      ctx.arc(x,cy+size*.14,size*.11,.1,Math.PI-.1);
      ctx.strokeStyle='#2b204d';
      ctx.stroke();
    }
    ctx.restore();
  }
  function ring(x,y,r,flash) {
    ctx.save();
    ctx.shadowColor='#ffdb2b';
    ctx.shadowBlur=flash?26:8;
    for (const [color,width] of [['#a7651c',12],['#ffd045',9],['#fff7ae',3]]) {
      ctx.beginPath();
      ctx.arc(x,y,r+(flash?flash*16:0),0,2*Math.PI);
      ctx.strokeStyle=color;
      ctx.lineWidth=width;
      ctx.stroke();
    }
    ctx.restore();
  }
  function flight(dt) {
    const velocityX=clamp(w*.34,130,235)*(1+.32*difficulty());
    const spacing=velocityX*(3.25-.84*difficulty());
    const intro=elapsed<3;
    travel+=dt*velocityX;
    if (world===4) city();
    else landscape(travel);
    const size=Math.min(104,h*.2,w*.23);
    const radius=Math.min(44,h*.09,w*.1);
    if (intro) {
      y=h*.48+Math.sin(elapsed*3)*h*.026;
      velocity=0;
    } else {
      x+=(goalX-x)*Math.min(1,dt*10);
      const gravity=elapsed<5.2 && !points ? h*.075 : h*.32;
      velocity+=((keys.has('ArrowDown')?h*.58:held?-h*.58:gravity)-velocity)*dt*7;
      y=clamp(y+velocity*dt,Math.max(h*.17,88),h*.88);
    }
    const first=velocityX*3+w*.22+Math.min(w*.42,velocityX*1.7);
    while (phase<need && first+phase*spacing<travel+w+size) {
      objects.push({pos:first+phase*spacing,center:phase===0?.56:.49+.16*Math.sin(phase*1.8),
        kind:(phase+world)%2,phase:phase*1.9,marked:false,flash:0});
      phase++;
    }
    const gap=Math.max(122,h*((difficult()?.47:.55)-difficulty()*.16));
    for (const gate of objects) {
      const sx=gate.pos-travel;
      const cy=clamp(h*(gate.center+Math.sin(elapsed*1.6+gate.phase)*world*.018),
        gap/2+Math.min(size,90),h-gap/2-39);
      const top=cy-gap/2,bottom=cy+gap/2;
      obstacle(gate.kind?'cloud':'balloon',sx,top,size,true);
      obstacle(gate.kind?'crane':'tower',sx,bottom,size,false);
      gate.flash=Math.max(0,gate.flash-dt);
      if (!gate.marked || gate.flash) ring(sx,cy,radius,gate.flash);
      const near=Math.abs(sx-x)<size*.43+14;
      if (!intro && !gate.marked && near && !boost && !invulnerable &&
          ((y+15>bottom) || (y-15<top && y+15>top-size))) {
        lose(t('Aros cruzados ', 'Rings cleared ')+points+'/'+need);
        y=cy;
        velocity=0;
      }
      if (!gate.marked && sx<=x) {
        gate.marked=true;
        if (Math.abs(cy-y)<=radius+12 || boost) {
          points++;
          gate.flash=.48;
          spark(sx,cy,'#ffe580',18);
          son.pasa();
        }
      }
    }
    objects=objects.filter(o=>o.pos-travel>-size);
    if (boost || invulnerable) {
      ctx.beginPath();
      ctx.arc(x,y,size*.52,0,2*Math.PI);
      ctx.strokeStyle='#ccf4ff';
      ctx.lineWidth=4;
      ctx.stroke();
    }
    sprite('cape',x,y,size);
    if (friends) ctx.drawImage(friends.sprite(),x-size*.33,y-size*.5,size*.66,size*.66);
    progress=points/need;
    score=t('Aros ','Rings ')+points+'/'+need;
    if (intro) {
      const label=String(Math.ceil(3-elapsed));
      circle(x+size*.59,y-size*.44,19,'#253961');
      ctx.font='600 23px Fredoka';
      ctx.fillStyle='#fff';
      ctx.textAlign='center';
      ctx.fillText(label,x+size*.59,y-size*.44+8);
      ctx.textAlign='start';
    }
    if (phase===need && objects.every(o=>o.marked)) {
      finish(points===need,points===need?t('¡Cruzaste todos los aros!','You cleared every ring!'):
        t('Aros cruzados ','Rings cleared ')+points+'/'+need);
    }
  }

  function launch(x, y, count) {
    for (let i = 0; i < count; i++) {
      const angle = count === 1 ? 1.13 : (Math.PI * (i + 1)) / (count + 1);
      const speed = Math.min(530, Math.max(270, h * 0.64)) * (1 + difficulty()*.34);
      balls.push({ x, y, dx: Math.cos(angle) * speed, dy: -Math.sin(angle) * speed });
    }
  }
  function deflect(ball, obstacle) {
    const dx = ball.x - obstacle.x,
      dy = ball.y - obstacle.y;
    const overlapX = obstacle.width / 2 + ballRadius - Math.abs(dx);
    const overlapY = obstacle.height / 2 + ballRadius - Math.abs(dy);
    if (overlapX <= 0 || overlapY <= 0) return false;
    if (overlapX < overlapY) {
      const side = dx >= 0 ? 1 : -1;
      ball.x += side * overlapX;
      ball.dx = side * Math.abs(ball.dx);
    } else {
      const side = dy >= 0 ? 1 : -1;
      ball.y += side * overlapY;
      ball.dy = side * Math.abs(ball.dy);
    }
    return true;
  }
  // Each picture is made of actual bricks. A missing tile stays missing after a lost ball.
  const patterns = [
    ['000010000', '001111000', '011111101', '111111111', '011111101', '001111000', '000010000'],
    ['000010000', '000111000', '000111000', '000111000', '001111100', '011010110', '010010010'],
    ['010000010', '111000111', '111111111', '111111111', '111101111', '111101111', '111101111'],
  ];
  const ballRadius=18;
  let picture=[],readyBall=false;
  function board() {
    const pattern = patterns[(nivel - 1) % patterns.length];
    const cellW = Math.min(w * 0.1, h * 0.094),
      cellH = Math.min(h * 0.06, w * 0.065);
    const top = Math.max(h<500?92:115,h*.18);
    for (let j = 0; j < pattern.length; j++)
      for (let i = 0; i < 9; i++) {
        if (pattern[j][i] === '0') continue;
        const cx = w * 0.5 + (i - 4) * cellW,
          cy = top + j * cellH;
        const type = (j * 9 + i + nivel) % 12;
        objects.push({
          x: cx,
          base: cx,
          y: cy,
          width: cellW - 3,
          height: cellH - 3,
          color: colors[(j + world) % 6],
          col:i,row:j,
          solid: challengeLevel.hard ? type % 3 === 0 : challengeLevel.g && type % 4 === 0,
        });
      }
    need = objects.length;
    picture=[...objects];
    barSize=Math.min(w*.34,140)*1.4*(1-difficulty()*.36)*(difficult()?1:1.22);
    if (challengeLevel.short) barSize *= 0.65;
    readyBall=true;
  }
  function toyBlock(surface,x,y,width,height,color) {
    const round=Math.min(8,height*.23);
    const face=height*.82;
    function part(top,depth,paint) {
      surface.fillStyle=paint;
      rr(surface,x,top,width,depth,round);
      surface.fill();
    }
    part(y,height,color);
    part(y,height,'#1926434d');
    part(y,face,color);
    part(y+1,face*.32,'#ffffff52');
    const stud=Math.min(width*.15,height*.18);
    for (const center of [.28,.72]) {
      surface.beginPath();
      surface.ellipse(x+width*center,y+face*.46,stud,stud*.68,0,0,Math.PI*2);
      surface.fillStyle='#ffffffa3';
      surface.fill();
      surface.lineWidth=1.4;
      surface.strokeStyle='#26365136';
      surface.stroke();
    }
  }
  function blockSummary() {
    const canvas=$('picture');
    const surface=canvas.getContext('2d');
    surface.clearRect(0,0,canvas.width,canvas.height);
    for (const brick of picture) {
      toyBlock(surface,brick.col*40,brick.row*26,38,24,brick.used?brick.color:'#9faeb8');
    }
  }
  function missingBlocks() {
    const left=objects.length;
    return left===1?t('Te faltó 1 bloque','1 block to go'):t('Te faltaron '+left+' bloques',left+' blocks to go');
  }
  function serve() {
    if (!readyBall || J.modo!=='juega') return;
    readyBall=false;
    invulnerable=freeze=0;
    messageTime=0;
    launch(x,h-53-ballRadius,challengeLevel.double ? 2 : 1);
    son.bum();
  }
  function blocks(dt) {
    const bar = barSize * (extra > 0 ? 1.55 : 1);
    x = clamp(px, bar / 2, w - bar / 2);
    const left=x-bar/2;
    rect(left,h-53,bar,21,'#104936',10);
    rect(left,h-53,bar,16,extra?'#ed9231':hue,8);
    rect(left+6,h-51,bar-12,5,'#ffffff78',3);
    if (friends) ctx.drawImage(friends.sprite(),x-22,h-42,44,44);
    for (const o of objects) {
      if (challengeLevel.moving) o.x = o.base + Math.sin(elapsed * 2.4 + o.row) * o.width * 0.48;
      toyBlock(ctx,o.x-o.width/2,o.y-o.height/2,o.width,o.height,o.color);
      if (o.solid) rect(o.x - o.width * 0.4, o.y - 2, o.width * 0.8, 4, '#fff');
    }
    if (readyBall) {
      const label=t('Toca o pulsa OK','Tap or press OK');
      ctx.font='600 '+Math.min(23,w*.048)+'px Fredoka';
      ctx.textAlign='center';
      const width=ctx.measureText(label).width+34;
      rect(w/2-width/2,h-135,width,38,'#183552',19);
      ctx.fillStyle='white';
      ctx.fillText(label,w/2,h-109);
      ctx.textAlign='start';
      bola(ctx,x,h-53-ballRadius,ballRadius,'#fff','#f6d88a','#f09830');
    }
    for (const b of balls) {
      b.x += b.dx * dt;
      b.y += b.dy * dt;
      if (b.x < ballRadius || b.x > w-ballRadius) {
        b.dx *= -1;
        b.x = clamp(b.x,ballRadius,w-ballRadius);
      }
      if (b.y < ballRadius) {
        b.dy = Math.abs(b.dy);
        b.y = ballRadius;
      }
      if (b.dy > 0 && b.y >= h - 53-ballRadius && b.y <= h-40 && Math.abs(b.x-x)<bar/2+ballRadius) {
        let angle = clamp((b.x - x) / (bar / 2), -1, 1) * 1.18;
        // A centered return aims at a remaining brick instead of bouncing in an empty column.
        if (Math.abs(angle) < 0.45 && objects.length) {
          const target = objects.reduce((a, o) => (Math.abs(o.x - b.x) < Math.abs(a.x - b.x) ? o : a));
          angle = Math.atan2(target.x - b.x, Math.max(1, b.y - target.y));
        }
        const speed = Math.hypot(b.dx, b.dy);
        b.y = h-53-ballRadius;
        b.dx = Math.sin(angle) * speed;
        b.dy = -Math.cos(angle) * speed;
        son.bum();
      }
      if (b.y > h) {
        b.lost = true;
        continue;
      }
      const o = objects.find(item=>!item.used && (boost
        ? Math.abs(item.x-b.x)<item.width/2+ballRadius && Math.abs(item.y-b.y)<item.height/2+ballRadius
        : deflect(b,item)));
      if (o) {

        if (o.solid && !boost) o.solid = false;
        else {
          o.used = true;
          stars++;
          spark(o.x,o.y,o.color,14);
          if (stars%8===0) bursts.push({x:o.x,y:o.y,type:((stars/8)-1)%3});
          son.estrella();
        }
      }
      if (boost) {
        for (let i=1;i<=4;i++) circle(b.x-b.dx*i*.012,b.y-b.dy*i*.012,ballRadius-i*2,'#ff542b70');
      }
      bola(ctx,b.x,b.y,ballRadius,'#fff',boost?'#ffdc48':'#f6d88a',boost?'#ec3327':'#f09830');
    }
    balls = balls.filter((b) => !b.lost);
    objects = objects.filter((o) => !o.used);
    for (const gift of bursts) {
      gift.y += dt * 135;
      circle(gift.x, gift.y, 19, '#fff');
      if (gift.type===0) rect(gift.x-15,gift.y-5,30,10,hue,5);
      if (gift.type===1) for (const dx of [-9,0,9]) circle(gift.x+dx,gift.y,5,'#368fc8');
      if (gift.type===2) {
        circle(gift.x,gift.y,12,'#ef5932');
        circle(gift.x,gift.y+3,7,'#ffdb53');
      }
      if (gift.y > h - 72 && gift.y<h-28 && Math.abs(gift.x - x) < bar / 2 + 19 && !gift.used) {
        gift.used = true;
        if (gift.type === 0) extra = 7;
        if (gift.type === 1 && balls.length===1) launch(x,h-74,2);
        if (gift.type === 2) boost = 5;
        son.turbo();
      }
    }
    bursts = bursts.filter((o) => !o.used && o.y < h);
    score = '★ ' + stars + '/' + need;
    progress = stars / need;
    if (!objects.length) finish(true, t('¡Completaste el dibujo!', 'Picture completed!'));
    else if (!balls.length && !readyBall) {
      lose(missingBlocks());
      if (J.modo==='juega') {
        readyBall=true;
        bursts=[];
        boost=0;
      }
    }
  }
  let bestHeight=0,landingTime=0;
  const landed=new Set();
  function platforms() {
    need=15+Math.floor(25*difficulty())+(challengeLevel.high ? 18 : challengeLevel.g ? 7 : 0);
    landed.clear();
    bestHeight=datos.heights?.[nivel]||0;
    landingTime=0;
    const distance=Math.min(98,h*.14);
    for (let i=0;i<9;i++) {
      const cx=i ? clamp(w/2+Math.sin(i*1.2)*w*.26,65,w-65) : w/2;
      objects.push({x:cx,y:h-65-i*distance,kind:i%5,base:cx,id:i});
    }
    y=h-95;
    velocity=-Math.sqrt(distance*2.45*(740+175*difficulty()));
  }
  function skyClimb(gap) {
    const altitude=clamp(travel/(gap*need-h*.55),0,1);
    const blend=clamp((altitude-.25)*2.4,0,1);
    if (travel<h*.35) {
      ctx.save();
      ctx.translate(0,travel);
      landscape();
      ctx.restore();
    }
    const sky=ctx.createLinearGradient(0,0,0,h);
    const palette=M[ORDEN[world]].c;
    sky.addColorStop(0,palette[0]);
    sky.addColorStop(1,palette[1]);
    ctx.save();
    ctx.globalAlpha=clamp(travel/(h*.35),0,1);
    rect(0,0,w,h,sky);
    ctx.restore();
    ctx.save();
    ctx.globalAlpha=blend;
    const night=ctx.createLinearGradient(0,0,0,h);
    night.addColorStop(0,'#141b50');
    night.addColorStop(1,'#6c71ce');
    rect(0,0,w,h,night);
    for (let i=0;i<65;i++) {
      star((i*173)%w,(i*57+travel*.09)%h,2+i%3,'#ffeec0');
    }
    ctx.restore();
    if (altitude>.48) {
      const size=Math.min(w*.15,h*.12);
      const cy=h*(.35-(altitude-.48)*.32);
      bola(ctx,w*.8,cy,size,'#fff','#ffe79c','#f7cf7c');
      for (const [dx,dy,r] of [[-.36,-.24,.14],[.34,.31,.18],[.44,-.32,.09]]) {
        circle(w*.8+size*dx,cy+size*dy,size*r,'#d6af754d');
      }
    }
    ctx.save();
    ctx.globalAlpha=1-blend;
    for (let i=0;i<8;i++) {
      const y=(i*h*.3+travel*.4)%(h*1.3)-h*.2;
      cloud(w*(.06+(i*37%88)/100),y,Math.min(w*.1,60));
    }
    ctx.restore();
  }
  function platform(p,width) {
    const x=p.x-width/2,y=p.y;
    const palette=[['#946038','#6ec04a','#c9ed80'],['#d19652','#ffc965','#fff2bd'],
      ['#83bbe6','#dcf4ff','#ffffff'],['#d24b80','#ee82b7','#ffdbef'],['#485783','#6f80a3','#ffcd65']][world];
    const [shade,top,shine]=palette;
    const depth=Math.min(28,width*.22);
    rect(x,y,width,depth,shade,8);
    rect(x,y,width,depth*.6,top,7);
    rect(x+4,y+2,width-8,4,shine,2);
    for (let i=0;i<6;i++) {
      const cx=x+width*(i+.5)/6;
      if (world===0) {
        circle(cx,y+9,5,top);
        circle(cx+2,y+5,2,shine);
      } else if (world===1) {
        circle(cx,y+depth*.58+(i%2)*4,2,shade);
        circle(cx+3,y+depth*.35,2,shine);
      } else if (world===2) {
        circle(cx,y+7,6,shine);
        circle(cx,y+9,4,top);
      } else if (world===3) {
        rect(cx-3,y+7,7,3,i%2?'#62d7c1':'#fff1a5',2);
        circle(cx,y+14,4,top);
      } else {
        rect(cx-5,y+depth*.55,10,depth*.27,i%2?shine:'#253754',2);
      }
    }
  }
  function flag(x,y,small) {
    const size=small?22:42;
    rect(x,y-size*1.4,4,size*1.4,'#203953',2);
    rect(x+3,y-size*1.4,size,size*.63,small?'#2bc9e5':'#eb4866',5);
    star(x+size*.52,y-size*1.1,size*.22,'#ffef7d');
  }
  function bouncing(dt) {
    const gap=Math.min(98,h*.14);
    const bar=Math.min(140,w*.34)*(1-.24*difficulty())*(difficult()?1:1.22);
    x=clamp(px,22,w-22);
    const gravity=740+175*difficulty();
    velocity+=gravity*dt;
    let previous=y;
    y+=velocity*dt;
    landingTime=Math.max(0,landingTime-dt);
    if (y<h*.42) {
      const scroll=h*.42-y;
      y=h*.42;
      previous+=scroll;
      for (const p of objects) p.y+=scroll;
      travel+=scroll;
    }
    skyClimb(gap);
    for (const p of objects) {
      if (p.y>h+40) {
        p.y-=gap*9;
        p.id+=9;
        p.used=false;
        p.base=clamp(w*.5+Math.sin(p.id*1.38)*w*.29,bar/2,w-bar/2);
        p.x=p.base;
      }
      if (p.used || p.id>need) continue;
      if (challengeLevel.moving && p.kind===3)
        p.x=clamp(p.base+Math.sin(elapsed*(1.6+.7*difficulty())+p.id)*w*.12,bar/2,w-bar/2);
      const spring=challengeLevel.springs && p.kind===2;
      platform(p,bar);
      if (spring && !landed.has(p.id)) star(p.x,p.y-12,15);
      if (challengeLevel.crumbles && p.kind===1) {
        rect(p.x-8,p.y+1,4,12,'#493e50',2);
        rect(p.x-4,p.y+9,9,4,'#493e50',2);
      }
      if (p.id===need) flag(p.x+bar*.22,p.y,false);
      if (p.id===bestHeight && bestHeight>0) flag(p.x-bar*.35,p.y,true);
      if (Math.abs(x-p.x)<bar/2+18 && velocity>0 && y+24>=p.y && previous+24<p.y) {
        y=p.y-24;
        velocity=spring?-585:-Math.sqrt(gap*gravity*2.97);
        landingTime=.16;
        if (challengeLevel.crumbles && p.kind===1) p.used=true;
        if (!landed.has(p.id)) {
          landed.add(p.id);
          stars++;
          spark(p.x,p.y,'#ffe37b',6);
        }
        son.salto();
        points=Math.max(points,p.id);
        bestHeight=Math.max(bestHeight,points);
        if (points>=need) finish(true,t('¡Llegaste a la bandera!', 'You reached the flag!'));
      }
    }
    if (y>h-26) {
      lose(t('Altura ', 'Height ')+points+'/'+need);
      if (J.modo==='juega') {
        cloud(x,h-12,42);
        velocity=-520;
        y=h-34;
      }
    }
    const stretch=calma?1:landingTime>0?1-landingTime*1.85:1+clamp(-velocity/2400,-.06,.17);
    ctx.save();
    ctx.translate(x,y+24);
    ctx.scale(1/Math.sqrt(stretch),stretch);
    if (friends) ctx.drawImage(friends.sprite(),-54,-81,108,108);
    else art('ball',0,-25,84);
    if (!friends) for (const dx of [-8,8]) {
      circle(dx,-27,3.4,'#173447');
      circle(dx-1,-28,1.2,'white');
      circle(dx*1.6,-20,3.5,'#f49d8e');
    }
    ctx.beginPath();
    if (!friends) ctx.arc(0,-23,9,.26,Math.PI-.26);
    ctx.lineWidth=2.8;
    ctx.strokeStyle='#173447';
    ctx.stroke();
    ctx.restore();
    progress=points/need;
    score='★ '+stars+' · '+points+'/'+need;
  }
  function pop(o) {
    if (o.used) return;
    if (challengeLevel.red && o.color !== 0) return;
    o.used = true;
    ++points;
    stars += o.color === requested ? 2 : 1;
    if (o.color === requested) requested = -1;
    if (combo > 0 && streak > 0) stars++;
    streak++;
    combo = 0.7;
    spark(o.x, o.y, colors[o.color], o.gift ? 28 : 10);
    if (o.gift)
      for (let i = 0; i < 5; i++)
        objects.push({
          x: clamp(o.x + randomBalloon()*130-65, 24, w - 24),
          y: o.y + randomBalloon()*80-40,
          radius: 22,
          color: i,
        });
    son.bum();
  }
  function balloons(dt) {
    combo = Math.max(0, combo - dt);
    if (!combo) streak = 0;
    if (spawn <= 0) {
      const gift = !challengeLevel.red && phase % 11 === 8;
      const radius = gift ? 54 : (38 - 10*difficulty()) * (challengeLevel.tiny ? 0.64 : 1);
      objects.push({
        x: radius + randomBalloon() * (w - 2*radius),
        y: h + radius,
        radius,
        color: challengeLevel.red && phase % 3 === 0 ? 0 : phase % 6,
        gift,
        phase: phase++,
      });
      spawn = 0.8 - difficulty() * 0.31;
      if (challengeLevel.red) requested = 0;
      else if (phase % 8 === 0) requested = phase % 6;
    }
    for (const o of objects) {
      o.y -= dt * (95 + difficulty() * 80);
      if (o.phase !== undefined) {
        const wind = challengeLevel.wind ? 78 * Math.sin(elapsed * 1.8) : 0;
        const wiggle = challengeLevel.cheeky ? 96 * Math.cos(elapsed * 6 + o.phase) : 0;
        o.x = clamp(o.x + (wind + wiggle) * dt, o.radius, w - o.radius);
        if (challengeLevel.cheeky) o.y += 75 * Math.cos(elapsed * 5 + o.phase) * dt;
      }
      if ([...pointers.values()].some((p) => Math.hypot(o.x - p.x, o.y - p.y) < o.radius + 10)) pop(o);
      if (o.used) continue;
      rect(o.x - 1, o.y, 2, o.radius * 1.8, '#59788b');
      circle(o.x, o.y, o.radius, o.gift ? '#ffc834' : colors[o.color]);
      circle(o.x - o.radius * 0.31, o.y - o.radius * 0.36, o.radius * 0.24, '#ffffffa0');
      if (o.gift && friends) ctx.drawImage(friends.sprite(),o.x-36,o.y-36,72,72);
      else if (o.gift) star(o.x, o.y, 15);
    }
    objects = objects.filter((o) => !o.used && o.y > -90);
    if (requested >= 0) circle(w * 0.5, 105, 20, colors[requested]);
    if (keys.size) circle(px, py, 12, '#ffffffbb');
    score = points + '/' + need;
    progress = points / need;
    if (points >= need) finish(true, t('¡Explosión de colores!', 'A burst of color!'));
  }

  function patrol(dt) {
    x = clamp(px, 44, w - 44);
    y = clamp(py, h * 0.36, h - 64);
    for (let i = 0; i < 48; i++) circle((i * 43) % w, (i * 113 + elapsed * 26) % h, 2, '#ffffffbb');
    if (spawn <= 0 && phase < need) {
      const boss = phase === need - 1;
      const center = challengeLevel.line ? w * (0.2 + (phase % 5) * 0.15) : phase % 3 === 0 ? w / 2 : random(44, w - 44);
      const health = boss ? 6 + world + (challengeLevel.boss ? 10 : 0) : 1;
      objects.push({ x: center, center, y: -33, boss, health, maxHealth: health, id: phase++ });
      spawn = challengeLevel.line && phase % 5 ? 0.13 : 1.65 - difficulty() * 0.64;
      if (challengeLevel.rain) bursts.push({ x: random(22,w-22), y: -20, meteor: true });
    }
    if (Math.floor(elapsed * 7) > Math.floor((elapsed - dt) * 7)) shots.push({ x, y: y - 35 });
    for (const shot of shots) {
      shot.y -= dt * 480;
      circle(shot.x, shot.y, 8, '#aafce9');
    }
    for (const o of objects) {
      const radius = o.boss ? (challengeLevel.boss ? 86 : 62) : 29;
      o.y += dt * (o.boss ? 42 : 98 + difficulty() * 85);
      if (o.boss) o.y = Math.min(h * 0.28, o.y);
      const wave = Math.sin(elapsed * (1.6 + difficulty() * 1.5) + (challengeLevel.line ? 0 : o.id));
      o.x = clamp(o.center + wave * w * (o.boss ? 0.23 : 0.08 + world * 0.027), radius, w - radius);
      const shot = shots.find((s) => !s.used && Math.hypot(s.x - o.x, s.y - o.y) < radius + 10);
      if (shot || boost) {
        if (shot) shot.used = true;
        o.health -= boost ? 2 : 1;
        if (o.health <= 0) {
          o.used = true;
          points++;
          stars++;
          spark(o.x, o.y, '#ffdf72');
          son.estrella();
          if (!shield && stars >= 5) {
            shield = 1;
            stars = 0;
          }
          if (o.boss) {
            finish(true, t('¡El marciano se rindió!', 'The alien surrendered!'));
            return;
          }
          continue;
        }
      }
      if (Math.hypot(x - o.x, y - o.y) < radius + 33 && !invulnerable) {
        if (shield) {
          shield--;
          stars = 0;
          invulnerable = 1.6;
          son.golpe();
        } else lose(t('Marcianos que faltan ', 'Aliens left ') + (need - points));
        if (J.modo !== 'juega') return;
      }
      circle(o.x, o.y, radius, '#94dca6');
      for (const side of [-1, 1]) {
        circle(o.x + side * radius * 0.36, o.y - 5, radius * 0.28, '#fff');
        circle(o.x + side * radius * 0.36, o.y - 5, radius * 0.14, '#1b3a4b');
      }
      circle(o.x, o.y + radius * 0.45, 5, '#176550');
      if (o.boss)
        rect(o.x - radius, o.y - radius - 10, (2 * radius * o.health) / o.maxHealth, 6, '#ffd84d', 3);
    }
    objects = objects.filter((o) => o.y < h + 80 && !o.used);
    shots = shots.filter((o) => o.y > -10 && !o.used);
    for (const gift of bursts) {
      gift.y += dt * 180;
      if (gift.meteor) {
        circle(gift.x, gift.y - 12, 13, '#ff9c52');
        circle(gift.x, gift.y, 17, '#df6543');
        if (!invulnerable && Math.hypot(gift.x - x, gift.y - y) < 47) {
          gift.used = true;
          lose(t('¡Meteoro!', 'Meteor!'));
        }
        continue;
      }
      star(gift.x, gift.y, 14);
      if (gift.y > y - 36 && Math.abs(gift.x - x) < 52 && !gift.used) {
        stars++;
        gift.used = true;
        son.estrella();
      }
    }
    bursts = bursts.filter((o) => !o.used && o.y < h);
    art('rocket', x, y, 84);
    if (friends) ctx.drawImage(friends.sprite(), x - 19, y - 22, 38, 38);
    if (shield || invulnerable) {
      ctx.strokeStyle = '#a4f7ff';
      ctx.lineWidth = 4;
      ctx.beginPath();
      ctx.arc(x, y, 48, 0, Math.PI * 2);
      ctx.stroke();
    }
    progress = points / need;
    score = '★ ' + stars + ' · ' + points + '/' + need;
  }
  const games = { flight, blocks, 'bouncing-ball': bouncing, 'color-balloons': balloons, stars: patrol };
  function actualiza(dt) {
    if (J.modo === 'resultado') {
      const final = J.resultado;
      final.left -= dt;
      if (final.left <= 0) result(final.won, final.reason);
      return;
    }
    if (J.modo !== 'juega') return;
    if (freeze > 0) {
      freeze -= dt;
      return;
    }
    if (session.mudo && !tune.paused) tune.pause();
    if (!session.mudo && game === 'flight' && tune.paused && settings.volume) tune.play().catch(() => {});
    if (game!=='blocks' || !readyBall) elapsed += dt;
    spawn -= dt;
    if (elapsed > 12 && !asked) challenge();
    if (timer > 0) {
      timer -= dt;
      if (escucha()) grant(true);
      else if (timer <= 0) grant(false);
    }
    invulnerable = Math.max(0, invulnerable - dt);
    boost = Math.max(0, boost - dt);
    extra = Math.max(0, extra - dt);
    messageTime = Math.max(0, messageTime - dt);
    if (game==='blocks') landscape();
    else if (game!=='flight') rect(0, 0, w, h, game === 'stars' ? '#1f2a4d' : M[ORDEN[world]].c[1]);
    games[game](dt);
    if (J.modo !== 'juega') return;
    for (const p of particles) {
      p.y += p.dy * dt;
      p.x += p.dx * dt;
      p.dy += dt * 220;
      p.life -= dt;
      if (game==='blocks') rect(p.x,p.y,7,6,p.color,1);
      else circle(p.x, p.y, 4, p.color);
    }
    particles = particles.filter((p) => p.life > 0);
  }
  function key(k, e) {
    if (J.modo !== 'juega' || !['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Enter', ' '].includes(k))
      return;
    e.preventDefault();
    keys.add(k);
    if (game==='blocks' && !e.repeat && (k==='Enter' || k===' ')) serve();
    const dx = k === 'ArrowLeft' ? -1 : k === 'ArrowRight' ? 1 : 0;
    const dy = k === 'ArrowUp' ? -1 : k === 'ArrowDown' ? 1 : 0;
    px = clamp(px + dx * w * 0.07, 0, w);
    py = clamp(py + dy * h * 0.07, 0, h);
    if (game === 'flight' && elapsed>=3) {
      goalX = clamp(goalX + dx * w * 0.06, w * 0.14, w * 0.55);
      if (k === 'ArrowUp' || k === 'Enter' || k === ' ') held = true;
    }
    if (game === 'color-balloons')
      for (const o of objects) if (Math.hypot(px - o.x, py - o.y) < o.radius + 15) pop(o);
  }
  addEventListener('keyup', (e) => {
    keys.delete(e.key);
    if (['ArrowUp', 'Enter', ' '].includes(e.key)) held = false;
  });
  function pointer(e) {
    if (J.modo !== 'juega') return;
    e.preventDefault();
    px = e.clientX;
    py = e.clientY;
    if (e.type === 'pointerdown') {
      audio();
      cv.setPointerCapture(e.pointerId);
      if (game==='blocks' && readyBall) {
        x=clamp(px,barSize/2,w-barSize/2);
        serve();
      }
      if (game === 'color-balloons')
        for (const o of objects) if (Math.hypot(px - o.x, py - o.y) < o.radius + 10) pop(o);
    }
    if (e.type === 'pointerup' || e.type === 'pointercancel') pointers.delete(e.pointerId);
    else if (e.type === 'pointerdown' || pointers.has(e.pointerId))
      pointers.set(e.pointerId, { x: px, y: py });
    held = pointers.size > 0;
    if (game === 'flight' && held && elapsed>=3) goalX = clamp(px, w * 0.14, w * 0.55);
  }
  for (const event of ['pointerdown', 'pointermove', 'pointerup', 'pointercancel'])
    cv.addEventListener(event, pointer);
  addEventListener('pagehide', () => tune.pause());
  return {
    T,
    AJ,
    J,
    actualiza,
    pintaHud: drawStatus,
    arranca,
    key,
    // A missing illustration can still use the colored circle in art().
    assets: Promise.all(Object.values(images).map(img => img.decode?.().catch(() => {}))),
    portrait: MOCHI,
    resultData:()=>game==='blocks'?picture.map(o=>!!o.used):null,
    restoreResult(data) {
      if (game!=='blocks' || !Array.isArray(data)) return;
      picture.forEach((o,i)=>{o.used=data[i]===true;});
      blockSummary();
    },
    get nivel() {
      return nivel;
    },
    stop() {
      tune.pause();
    },
  };
};
