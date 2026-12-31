(() => {
'use strict';
function show(item,language,MOCHI,di,fin,preview=false) {
 const _=(es,en)=>language==='en'?en:es;
 const RD=window.MochiIcons;
 const op={previa:preview,ense:item.ense,cuentos:item.cuentos,clave:item.c,texto:item.t|| (item.k==='otro'?_('Es hora de bañarse','It’s bath time'):'')};
 const nota=()=>{};
const PASOS=q=>[['ropa',_('Bájate la ropa.','Pull your pants down.')],['ban',_('Siéntate en el inodoro.','Sit on the toilet.')],q==='pip'?['pip',_('Haz pipí con calma.','Go pee. Take your time.')]:['pop',_('Haz popó con calma. No hay apuro.','Go poop. No rush.')],['papel',_('Límpiate con papel. Si necesitas ayuda, llama a un adulto.','Wipe with paper. If you need help, call a grown-up.')],['agua',_('Súbete la ropa y baja el agua.','Pull your pants up and flush.')],['mano',_('Lávate las manos con jabón.','Wash your hands with soap.')]];
/* lo que ve el niño cuando llega la hora. op: {ense, cuentos, clave, texto} */
const MSG=t=>({des:[_('¡A desayunar!','Breakfast time!'),_('Deja la tableta y ve a la mesa.','Leave the tablet and go to the table.'),'#FFE7B0'],alm:[_('¡A almorzar!','Lunch time!'),_('Deja la tableta y ve a la mesa.','Leave the tablet and go to the table.'),'#CFE9D8'],cen:[_('¡A cenar en familia!','Family dinner time!'),_('Deja la tableta. Cuéntales qué hiciste hoy.','Leave the tablet. Tell them what you did today.'),'#F9CBB9'],ban:[_('¡Vamos al baño!','Bathroom time!'),_('¿Pipí o popó?','Pee or poop?'),'#BFE2F5'],hab:[_('¡Es hora de hablar!','It’s talk time!'),_('Primero hablamos y después jugamos.','First we talk, then we play.'),'#F9CBB9'],dor:[_('Es hora de dormir','It’s bedtime'),_('Dile a tu papá o a tu mamá que te cuente un cuento.','Ask your mom or dad to tell you a story.'),'#1F2A4D'],otro:['','','#E3DAF7']}[t]);
function rutina(t,op={},fin=()=>{}){document.querySelector('.ru')?.remove();const[a,b,f]=MSG(t),r=document.createElement('dialog');r.className='ru'+(t==='dor'?' noche':'');r.style.background=f;r.setAttribute('role','dialog');const sale=x=>{try{di("")}catch(e){}r.close();r.remove();fin(x)},cl=op.previa?`<button class="x">${_('Cerrar vista previa','Close preview')}</button>`:'';
 const pon=(h,voz)=>{r.innerHTML=h+cl;const x=r.querySelector('.x');if(x)x.onclick=()=>sale('x');r.querySelectorAll('[data-a]').forEach(z=>z.onclick=()=>{nota(587);ac(z.dataset.a)});if(voz)di(voz);r.querySelector('[data-a]')?.focus()};
 const M=`<img class="mo" src="${MOCHI}" alt="">`,g=(k,s,c='')=>`<button class="g ${c}" data-a="${k}">${s}</button>`;let q='',i=0;
 const sigue=()=>op.clave?`<p class="ped">${_('Para seguir, un adulto escribe su contraseña.','To continue, a grown-up enters their password.')}</p>${g('listo',_('Llamé a un adulto','I called a grown-up'),'v')}`:g('listo',_('¡Listo!','Done!'),'v');
 const paso=()=>{const P=PASOS(q),[k,s]=P[i];pon(`<div class="pun" aria-label="${i+1} / ${P.length}">${P.map((z,j)=>`<i class="${j<=i?'y':''}"></i>`).join('')}</div><div class="paso">${RD[k]}</div><h1 style="font-size:clamp(28px,5.500vw,46px)">${s}</h1><div class="fi">${g('sig',i<P.length-1?_('Ya','Did it'):_('¡Manos limpias!','Clean hands!'),'v')}</div>`,s)};
 const ac=k=>{if(k==='pip'||k==='pop'){q=k;i=0;op.ense===false?pon(`<div class="paso">${RD[k]}</div><h1>${_('¡Ve tranquilo!','Take your time!')}</h1>${sigue()}`,_('¡Ve tranquilo!','Take your time!')):paso()}else if(k==='sig'){if(++i<PASOS(q).length)paso();else{[523,659,784,1047].forEach((n,j)=>nota(n,.22,.16,j*.1));pon(`${M}<h1>${_('¡Muy bien!','Well done!')}</h1><div class="fi">${sigue()}</div>`,_('¡Muy bien!','Well done!'))}}else sale(k)};
 if(t==='ban')pon(`${M}<h1>${a}</h1><p>${b}</p><div class="fi">${g('pip',RD.pip+_('Pipí','Pee'))}${g('pop',RD.pop+_('Popó','Poop'))}</div>`,a+' '+b);
 else if(t==='dor')pon(`${RD.dor.replace('<svg','<svg style="width:min(30vw,150px)"')}<h1>${a}</h1><p>${b}</p>${op.cuentos===false?'':`<div class="fi">${g('cuentos',_('Escuchar un cuento','Hear a story'))}</div>`}`,a+'. '+b);
 else if(t==='hab')pon(`${M}<h1>${a}</h1><p>${b}</p><div class="fi">${g('hablar',_('¡Vamos!','Let’s go!'),'v')}</div>`,a+' '+b);
 else{const h=(op.texto||a).replaceAll('&','&amp;').replaceAll('<','&lt;');pon(`<div class="paso">${RD[t]}</div><h1>${h}</h1><p>${b}</p><div class="fi">${sigue()}</div>`,(op.texto||a)+' '+b)}
 document.body.append(r);r.addEventListener('cancel',event=>{event.preventDefault();if(op.previa)sale('x')});r.showModal();r.querySelector('[data-a]')?.focus()}
 rutina(item.k,op,fin);
}
function due(items,now,seen,active='') {
 const pending=[];
 for (const [id,item] of Object.entries(items||{})) {
   if (!item.on) continue;
   for (const hour of item.h) {
     const [h,m]=hour.split(':').map(Number);
     const at=new Date(now);
     at.setHours(h,m,0,0);
     if (at>now) at.setDate(at.getDate()-1);
     if (!item.d[(at.getDay()+6)%7]) continue;
     const key=id+'@'+at.getTime();
     if (seen.includes(key)) continue;
     const wake=new Date(at);
     const [wh,wm]=item.hasta.split(':').map(Number);
     wake.setHours(wh,wm,0,0);
     if (wake<=at) wake.setDate(wake.getDate()+1);
     if (item.k==='dor' ? now>=wake : (key!==active && now-at>=1800000)) continue;
     pending.push({item,key,id,hour,at:at.getTime(),wake:wake.getTime()});
   }
 }
 const priority=k=>k==='ban'?0:k==='dor'?2:1;
 return pending.sort((a,b)=>priority(a.item.k)-priority(b.item.k)||a.at-b.at);
}
window.MochiRoutines={show,due};
})();
