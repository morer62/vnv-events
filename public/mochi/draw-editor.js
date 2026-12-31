(() => {
  'use strict';
  const form=document.querySelector('[data-new-template]');
  if (!form) return;
  const canvas=form.querySelector('canvas');
  const ctx=canvas.getContext('2d',{willReadFrequently:true});
  const status=form.querySelector('[role=status]');
  const fields=form.querySelector('.draw-regions');
  const size=480;
  const t=(es,en)=>document.documentElement.lang==='en'?en:es;
  const labels=t(['Rojo','Naranja','Amarillo','Verde','Azul','Morado','Rosa','Marrón','Negro','Blanco'],['Red','Orange','Yellow','Green','Blue','Purple','Pink','Brown','Black','White']);
  let parts=[];
  function outline(pixels) {
    const edges=new Map();
    const add=(a,b)=>edges.set(a,b);
    for (const i of pixels) {
      if (!pixels.has(i-size)) add(i,i+1);
      if (!pixels.has(i+1)) add(i+1,i+1+size);
      if (!pixels.has(i+size)) add(i+1+size,i+size);
      if (!pixels.has(i-1)) add(i+size,i);
    }
    let longest=[];
    while (edges.size) {
      const points=[];
      let current=edges.keys().next().value;
      while(edges.has(current)) {
        const next=edges.get(current);
        edges.delete(current);
        points.push(current);
        current=next;
      }
      if (points.length>longest.length) longest=points;
    }
    const result=[];
    for (let i=0;i<longest.length;i++) {
      const here=longest[i];
      if (here-longest[i-1]===longest[i+1]-here) continue;
      result.push(here%size,Math.floor(here/size));
    }
    return result;
  }
  function detect() {
    const data=ctx.getImageData(0,0,size,size).data;
    const visited=new Uint8Array(size*size);
    const regions=[];
    for(let i=0;i<visited.length;i++) {
      if (visited[i]) continue;
      const stack=[i];
      const pixels=new Set();
      let outside=false;
      while(stack.length) {
        const p=stack.pop();
        if (visited[p] || p<0 || p>=visited.length) continue;
        visited[p]=1;
        if (data[4*p]+data[4*p+1]+data[4*p+2]<525) continue;
        pixels.add(p);
        if (p<size || p>=size*size-size || p%size===0 || p%size===size-1) outside=true;
        stack.push(p-size,p+size,p-1,p+1);
      }
      if (outside || pixels.size<900) continue;
      regions.push({points:outline(pixels),area:pixels.size});
    }
    return regions.sort((a,b)=>b.area-a.area);
  }
  function describe(region,index) {
    const group=document.createElement('fieldset');
    group.className='fields';
    const legend=document.createElement('legend');
    legend.textContent=t('Parte ','Part ')+(index+1);
    group.append(legend);
    const titles=[t('Nombre en español','Name in Spanish'),t('Nombre en inglés','Name in English'),t('Primer color','First color'),t('Segundo color','Second color')];
    for(const [i,title] of titles.entries()) {
      const label=document.createElement('label');
      label.textContent=title;
      const input=document.createElement(i>=2?'select':'input');
      input.required=true;
      if(input.tagName==='SELECT') {
        labels.forEach((name,i)=>input.add(new Option(name,i)));
        input.value=i===2?'2':'4';
      } else input.maxLength=50;
      label.append(input);
      group.append(label);
    }
    const path=window.MochiArt.polygon(region.points);
    ctx.fillStyle=['#ffd9b2','#b4e2f5','#edf8b6','#f4bed1','#c4e7be','#d1bef2','#ffc5b2','#f9dfa7'][index];
    ctx.fill(path);
    const coords=region.points;
    let x=0,y=0;
    for(let i=0;i<coords.length;i+=2){x+=coords[i];y+=coords[i+1];}
    ctx.fillStyle='#1b3a4b';
    ctx.font='bold 20px Nunito';
    ctx.textAlign='center';
    ctx.fillText(index+1,x*2/coords.length,y*2/coords.length);
    return group;
  }
  form.querySelector('input[type=file]').addEventListener('change',async e=>{
    fields.replaceChildren();
    parts=[];
    const file=e.target.files[0];
    if (!file) return;
    try {
      if(file.size>4*1024*1024) throw Error();
      const bitmap=await createImageBitmap(file);
      if (file!==e.target.files[0]) return;
      const scale=450/Math.max(bitmap.width,bitmap.height);
      const w=bitmap.width*scale,h=bitmap.height*scale;
      ctx.fillStyle='white';
      ctx.fillRect(0,0,size,size);
      ctx.drawImage(bitmap,(size-w)/2,(size-h)/2,w,h);
      bitmap.close();
      const regions=detect();
      if (regions.length<4 || regions.length>8) {
        status.textContent=t('Encontré '+regions.length+' zonas. Usa un dibujo con 4 a 8 áreas grandes y cerradas.', 'Found '+regions.length+' areas. Choose a drawing with 4 to 8 large enclosed areas.');
        return;
      }
      parts=regions;
      fields.append(...parts.map(describe));
      status.textContent=parts.length+t(' partes. Nombra cada una y elige dos colores.',' parts. Name each one and choose two colors.');
    } catch {
      status.textContent=t('Elige un PNG, JPG o WebP de hasta 4 MB.','Choose a PNG, JPG or WebP up to 4 MB.');
    }
  });
  form.addEventListener('submit',event=>{
    if (!parts.length) {
      event.preventDefault();
      status.textContent=t('Primero selecciona un dibujo con 4 a 8 partes.','First choose a drawing with 4 to 8 parts.');
      return;
    }
    const regions=parts.map((part,i)=>{
      const [es,en,a,b]=Array.from(fields.children[i].querySelectorAll('input,select'),el=>el.value);
      return {es,en,colors:[+a,+b],points:part.points};
    });
    if (regions.some(p=>p.colors[0]===p.colors[1])) {
      event.preventDefault();
      status.textContent=t('Elige dos colores distintos para cada parte.','Choose two different colors for each part.');
      return;
    }
    form.elements.regions.value=JSON.stringify(regions);
  });
})();
