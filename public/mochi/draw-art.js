(() => {
  'use strict';
  const templates = {};
  const circle = (x,y,r) => `M${x-r} ${y}a${r} ${r} 0 1 0 ${2*r} 0a${r} ${r} 0 1 0 ${-2*r} 0Z`;
  const oval = (x,y,w,h) => `M${x-w} ${y}a${w} ${h} 0 1 0 ${2*w} 0a${w} ${h} 0 1 0 ${-2*w} 0Z`;
  const part = (path,es,en,a,b) => ({path:new Path2D(path),es,en,colors:[a,b]});
  function face(ctx,x,y,scale=1,one=false) {
    ctx.save();
    ctx.translate(x,y);
    ctx.scale(scale,scale);
    for (const offset of one ? [0] : [-28,28]) {
      ctx.fillStyle='#1b3a4b';
      ctx.fill(new Path2D(circle(offset,0,13)));
      ctx.fillStyle='white';
      ctx.fill(new Path2D(circle(offset-4,-4,4)));
      ctx.fillStyle='#ff7698a6';
      ctx.fill(new Path2D(oval(offset+(offset>0?13:-13),23,14,7)));
    }
    ctx.lineWidth=5;
    ctx.stroke(new Path2D('M-15 27 Q0 48 15 27'));
    ctx.restore();
  }
  function add(key,es,en,parts,decorate,animation=key) {
    templates[key]={key,es,en,parts,decorate,animation};
  }

  add('fish','Pez','Fish',[
    part('M340 245 Q404 179 445 181 Q426 246 445 313 Q392 312 340 245Z','la cola','the tail',4,5),
    part('M137 166 Q190 62 253 144L250 178Z','la aleta de arriba','the top fin',3,2),
    part('M177 349 Q215 417 260 387L228 336Z','la aleta de abajo','the bottom fin',3,1),
    part('M214 141 Q111 133 59 204 Q20 261 78 311 Q131 360 214 354 Q235 245 214 141Z','la cabeza','the head',1,0),
    part('M214 141 Q249 142 266 151 Q287 243 266 343 Q240 353 214 354 Q235 245 214 141Z','la primera raya','the first stripe',2,6),
    part('M266 151 Q292 159 307 168 Q326 245 307 326 Q287 338 266 343 Q287 243 266 151Z','la segunda raya','the second stripe',1,4),
    part('M307 168 Q329 181 348 202 Q359 247 348 294 Q333 312 307 326 Q326 245 307 168Z','la tercera raya','the third stripe',2,3),
    part('M348 202 Q398 245 348 294 Q359 247 348 202Z','el cuerpo','the body',1,6)
  ],ctx=>face(ctx,130,224,1.4,true));
  add('car','Carro','Car',[
    part('M106 229 Q135 126 199 126 H242 V229Z','la ventana de atrás','the back window',4,5),
    part('M242 126 H278 Q334 126 367 229 H242Z','la ventana de adelante','the front window',4,6),
    part('M65 226 H380 Q441 227 441 284 V330 H39 V270 Q39 226 65 226Z','el carro','the car',0,1),
    part(circle(119,330,48),'la rueda de atrás','the back wheel',8,5),
    part(circle(355,330,48),'la rueda de adelante','the front wheel',8,7),
    part('M411 262 H439 V302 H411 Q383 282 411 262Z','la luz','the light',2,6)
  ],ctx=>{
    face(ctx,235,259,.84);
    ctx.fillStyle='#fff';
    for(const x of [119,355]) ctx.fill(new Path2D(circle(x,330,16)));
  });
  add('sun','Sol','Sun',[
    ...Array.from({length:6},(_,i)=>{
      const a=i*Math.PI/3;
      const at=(r,angle)=>[Math.round(240+r*Math.cos(angle)),Math.round(249+r*Math.sin(angle))].join(' ');
      return part(`M${at(119,a-.35)} Q${at(181,a-.17)} ${at(191,a)} Q${at(181,a+.17)} ${at(119,a+.35)}Z`,
        'el rayo','the ray',1,2);
    }),
    part(circle(240,249,112),'el sol','the sun',2,1)
  ],ctx=>face(ctx,240,226,1.58));
  add('flower','Flor','Flower',[
    part('M228 239 H252 V426 Q240 438 228 426Z','el tallo','the stem',3,7),
    part('M229 378 Q133 377 125 306 Q208 300 229 378Z','la hoja','the leaf',3,4),
    part('M251 401 Q269 318 365 329 Q343 396 251 401Z','la otra hoja','the other leaf',3,2),
    ...Array.from({length:4},(_,i)=>part(oval(240+91*Math.cos(i*Math.PI/2),193+91*Math.sin(i*Math.PI/2),66,66),
        'el pétalo','the petal',6,5)),
    part(circle(240,193,68),'el centro','the center',2,1)
  ],ctx=>face(ctx,240,180,.95));
  add('rocket','Cohete','Rocket',[
    part('M189 326 Q154 399 240 447 Q327 396 291 326Z','la llama','the flame',1,2),
    part('M154 237 Q67 276 92 370 L173 317Z','el ala izquierda','the left wing',4,5),
    part('M326 237 Q413 276 388 370 L307 317Z','el ala derecha','the right wing',4,5),
    part('M155 171 Q135 248 179 330 H301 Q342 245 325 171Z','el cuerpo','the body',0,3),
    part('M155 171 Q174 109 240 60 Q306 109 325 171Z','la punta','the tip',0,6),
    part(circle(240,237,56),'la ventana','the window',4,2),
    part('M179 330 H301 L286 355 H194Z','la base','the base',7,5)
  ],ctx=>face(ctx,240,228,.72));
  add('dog','Perro','Dog',[
    part('M192 296 H289 Q328 349 319 403 H161 Q152 349 192 296Z','el cuerpo','the body',7,5),
    part('M170 124 Q36 105 71 285 Q127 323 180 217Z','la oreja izquierda','the left ear',7,1),
    part('M310 124 Q444 105 409 285 Q353 323 300 217Z','la oreja derecha','the right ear',7,6),
    part(oval(240,210,128,107),'la cara','the face',1,5),
    part(oval(240,260,66,40),'el hocico','the muzzle',2,6),
    part('M180 317 Q240 340 300 317 L304 341 Q240 364 176 341Z','el collar','the collar',0,4)
  ],ctx=>{
    face(ctx,240,194,1.55);
    ctx.fillStyle='#1b3a4b';
    ctx.fill(new Path2D(oval(240,248,19,13)));
  });
  add('cat','Gato','Cat',[
    part('M302 330 Q440 340 384 213 Q436 185 440 282 Q447 391 304 387Z','la cola','the tail',7,4),
    part(oval(240,342,94,78),'el cuerpo','the body',1,3),
    part('M120 180 L110 74 Q167 84 199 129Z','la oreja izquierda','the left ear',6,5),
    part('M360 180 L370 74 Q313 84 281 129Z','la oreja derecha','the right ear',6,5),
    part(oval(240,209,139,115),'la cara','the face',2,1),
    part(oval(240,264,59,37),'el hocico','the muzzle',6,9)
  ],ctx=>{
    face(ctx,240,203,1.55);
    ctx.stroke(new Path2D('M88 222L147 232 M88 259L147 248 M333 232L392 222 M333 248L392 259'));
  });
  add('frog','Rana','Frog',[
    part(oval(136,355,72,45),'la pata izquierda','the left foot',3,7),
    part(oval(344,355,72,45),'la pata derecha','the right foot',3,4),
    part(oval(240,330,89,86),'el cuerpo','the body',3,5),
    part(oval(240,344,51,62),'la barriga','the belly',2,6),
    part('M106 198 Q89 76 183 88 Q220 95 240 124 Q260 95 297 88 Q391 76 374 198 Q373 298 240 302 Q107 298 106 198Z','la cabeza','the head',3,4),
    part(circle(167,151,45),'el ojo izquierdo','the left eye',2,1),
    part(circle(313,151,45),'el ojo derecho','the right eye',2,1)
  ],ctx=>{
    for(const x of [167,313]) {
      ctx.fillStyle='#1b3a4b';
      ctx.fill(new Path2D(circle(x,151,25)));
      ctx.fillStyle='#fff';
      ctx.fill(new Path2D(circle(x-7,144,7)));
    }
    ctx.stroke(new Path2D('M192 214 Q240 265 288 214'));
  });
  add('elephant','Elefante','Elephant',[
    part(oval(119,228,94,129),'la oreja izquierda','the left ear',5,6),
    part(oval(361,228,94,129),'la oreja derecha','the right ear',5,6),
    part(oval(240,222,128,127),'la cabeza','the head',4,5),
    part('M201 241H279 Q278 396 333 364 L353 396 Q216 467 201 241Z','la trompa','the trunk',4,6),
    part(oval(150,318,22,42),'el colmillo izquierdo','the left tusk',9,2),
    part(oval(330,318,22,42),'el colmillo derecho','the right tusk',9,2)
  ],ctx=>face(ctx,240,191,1.65));
  add('octopus','Pulpo','Octopus',[
    ...Array.from({length:6},(_,i)=>{
      const x=75+i*66;
      return part(oval(x,330+(i%2)*24,40,71),'el brazo','the arm',i%2?5:6,4);
    }),
    part(oval(240,221,165,126),'la cabeza','the head',5,1)
  ],ctx=>face(ctx,240,209,2));
  add('train','Tren','Train',[
    part('M72 123 H231 V293 H72Z','la cabina','the cab',4,3),
    part('M38 113 H258 Q268 115 255 150 H38Z','el techo','the roof',0,6),
    part('M308 138 H380 L365 230 H330Z','la chimenea','the chimney',8,5),
    part('M58 218 H414 Q440 219 439 265 V328 H58Z','el tren','the train',1,0),
    part('M108 165 H191 V216 H108Z','la ventana','the window',2,4),
    ...[113,239,365].map(x=>part(circle(x,338,48),'la rueda','the wheel',8,7))
  ],ctx=>face(ctx,344,260,.96));
  add('boat','Barco','Boat',[
    part('M234 80 L69 275 H234Z','la vela grande','the big sail',2,0),
    part('M249 115 L390 275 H249Z','la vela pequeña','the little sail',6,3),
    part('M57 285 H423 Q389 401 304 401 H178 Q97 401 57 285Z','el barco','the boat',4,1),
    part('M234 74 H327 L300 101 H234Z','la bandera','the flag',0,5)
  ],ctx=>face(ctx,240,326,1.07));
  add('plane','Avión','Plane',[
    part('M152 220 L70 128 H133 L218 220Z','la cola','the tail',4,6),
    part('M172 228 L213 91 H274 L302 228Z','el ala de arriba','the top wing',0,1),
    part('M43 230 Q247 175 371 217 Q469 248 424 288 Q400 309 305 310 Q98 300 43 230Z','el cuerpo','the body',4,2),
    part('M205 258 H320 L257 415 H175Z','el ala de abajo','the bottom wing',0,5),
    part(circle(162,239,21),'la ventana','the window',5,3)
  ],ctx=>face(ctx,370,255,.88));
  add('truck','Camión','Truck',[
    part('M43 135 H254 V291 H43Z','la caja','the box',1,4),
    part('M260 179 H358 L432 256 V316 H260Z','la cabina','the cab',0,3),
    part('M286 204 H350 L390 246 H286Z','la ventana','the window',4,2),
    part('M40 290 H439 V332 H40Z','la base','the base',5,1),
    part(circle(128,331,48),'la rueda trasera','the back wheel',8,7),
    part(circle(359,331,48),'la rueda delantera','the front wheel',8,7)
  ],ctx=>face(ctx,146,200,1.09));
  add('tree','Árbol','Tree',[
    part('M204 226 H276 L303 422 H177Z','el tronco','the trunk',7,1),
    part(oval(135,227,88,90),'la rama izquierda','the left branch',3,2),
    part(oval(345,227,88,90),'la rama derecha','the right branch',3,4),
    part(oval(240,159,105,99),'la copa','the crown',3,5),
    part(oval(240,232,106,81),'las hojas','the leaves',3,2)
  ],ctx=>face(ctx,240,212,1.42));
  add('butterfly','Mariposa','Butterfly',[
    part(oval(139,200,101,107),'el ala izquierda','the left wing',6,4),
    part(oval(341,200,101,107),'el ala derecha','the right wing',6,5),
    part(oval(140,328,79,78),'el ala de abajo','the lower wing',1,2),
    part(oval(340,328,79,78),'la otra ala','the other wing',1,3),
    part(oval(240,285,35,97),'el cuerpo','the body',5,0),
    part(circle(240,180,59),'la cara','the face',2,6)
  ],ctx=>{
    face(ctx,240,163,.95);
    ctx.stroke(new Path2D('M215 130Q212 69 174 65 M265 130Q268 69 306 65'));
  });
  add('rainbow','Arcoíris','Rainbow',[
    ...[0,1,2,3,4,5].map((c,i)=>{
      const r=207-i*25,inside=r-25;
      return part(`M${240-r} 310 A${r} ${r} 0 0 1 ${240+r} 310 H${240+inside} A${inside} ${inside} 0 0 0 ${240-inside} 310Z`,'la franja','the stripe',c,(c+2)%7);
    }),
    part(oval(106,326,83,52),'la nube izquierda','the left cloud',9,6),
    part(oval(374,326,83,52),'la nube derecha','the right cloud',9,4)
  ],ctx=>{face(ctx,106,315,.95);face(ctx,374,315,.95);});
  add('moon','Luna','Moon',[
    part('M311 78 Q117 158 249 299 Q326 362 416 281 Q372 461 179 418 Q48 380 61 231 Q76 65 311 78Z','la luna','the moon',2,5),
    ...[[350,147,39],[396,217,23],[251,200,26]].map(([x,y,r])=>part(circle(x,y,r),'la estrella','the star',2,1))
  ],ctx=>face(ctx,148,287,1.28));
  add('pizza','Pizza','Pizza',[
    part('M92 85 Q240 54 388 85 L240 425Z','el queso','the cheese',2,1),
    part('M74 74 Q240 16 406 74 L388 134 Q240 86 92 134Z','la orilla','the crust',7,1),
    ...[[168,174,30],[310,172,30],[238,332,22]].map(([x,y,r])=>part(circle(x,y,r),'la rodaja','the slice',0,3))
  ],ctx=>face(ctx,240,226,1.2));
  add('ice-cream','Helado','Ice cream',[
    part('M135 242 H345 L240 445Z','el cono','the cone',7,1),
    part(oval(240,230,124,66),'el helado','the ice cream',6,5),
    part(oval(240,155,108,89),'la bola','the scoop',6,4),
    part(circle(240,77,29),'la cereza','the cherry',0,6)
  ],ctx=>face(ctx,240,150,1.52));
  add('apple','Manzana','Apple',[
    part('M228 134 Q228 70 273 55 L285 79 Q252 91 250 134Z','el tallo','the stem',7,4),
    part('M245 113 Q269 48 356 58 Q342 122 245 113Z','la hoja','the leaf',3,2),
    part('M240 148 Q65 50 62 241 Q71 397 189 408 Q240 386 291 408 Q409 397 418 241 Q415 50 240 148Z','la manzana','the apple',0,3),
    part(oval(123,207,18,37),'el brillo','the shine',9,2)
  ],ctx=>face(ctx,240,239,2.1));
  add('banana','Banana','Banana',[
    part('M73 107 Q59 327 260 359 Q378 377 414 267 Q214 362 111 102Z','la banana','the banana',2,3),
    part('M66 68 L107 59 L120 108 L75 117Z','el tallo','the stem',7,3),
    part('M413 263 Q465 245 438 299 L395 316Z','la punta','the tip',7,1),
    part('M88 183 Q181 372 382 300 Q184 418 88 183Z','la cáscara','the peel',1,2)
  ],ctx=>face(ctx,235,301,.72));
  add('cake','Pastel','Cake',[
    part('M71 258 H409 V385 H71Z','el pastel','the cake',1,6),
    part('M69 198 H411 V284 Q365 309 323 282 Q287 305 240 282 Q196 305 156 282 Q113 308 69 284Z','la crema','the frosting',6,5),
    part(oval(240,199,171,41),'la parte de arriba','the top',9,2),
    part('M219 104 H261 V195 H219Z','la vela','the candle',4,0),
    part('M240 47 Q200 80 240 108 Q281 80 240 47Z','la llama','the flame',2,1)
  ],ctx=>face(ctx,240,322,1.2));
  add('cupcake','Cupcake','Cupcake',[
    part('M128 260 H352 L312 413 H168Z','el molde','the liner',5,4),
    part(oval(240,243,143,54),'la crema','the frosting',6,1),
    part(oval(240,192,112,49),'la otra capa','the next layer',2,6),
    part(oval(240,146,72,40),'la punta','the tip',6,5),
    part(circle(240,87,30),'la cereza','the cherry',0,4)
  ],ctx=>face(ctx,240,324,1.24));

  function polygon(points) {
    const path=new Path2D();
    path.moveTo(points[0],points[1]);
    for(let i=2;i<points.length;i+=2) path.lineTo(points[i],points[i+1]);
    path.closePath();
    return path;
  }
  function include(items) {
    for (const item of items) {
      const parts=item.regions.map(region=>({...region,path:polygon(region.points)}));
      add('custom-'+item.id,item.name_es,item.name_en,parts,null,'custom');
    }
  }
  window.MochiArt={templates,polygon,include};
})();
