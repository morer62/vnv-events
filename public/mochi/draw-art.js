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
  window.MochiArt={templates,add,part,face,oval,circle};
})();
