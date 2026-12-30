(() => {
  'use strict';
  const items={
    paint:['Pintar','Paint','paint-mochi'],
    letters:['Mis letras','My Letters','drawn'],
    write:['Escribir','Write','word-1'],
    album:['Mi libro','My Book','legacy-1'],
    dj:['Mochi DJ','Mochi DJ','dj'],
  };
  const drawings=[['fish','Pez','Fish'],['car','Carrito','Car'],['mochi','Mochi','Mochi'],['rocket','Cohete','Rocket']];
  const colors=['#f78874','#f6d88a','#5ec7ad','#59a2f3','#ae81d4','#ffb052','#754a45'];
  const shuffled=values=>values.map(value=>[Math.random(),value]).sort((a,b)=>a[0]-b[0]).map(row=>row[1]);

  function play(key,ui) {
    const {node,button,t,artwork,settings,report,leave,stop,speak}=ui;
    if (key==='dj') return window.MochiDJ.play(ui);
    const panel=node('section','studio');
    let disposed=false,waiting=false;
    let timer;
    const cleanup=()=>{disposed=true;clearTimeout(timer);window.MochiVoice.stop();speak();};
    stop(cleanup);
    const finish=(label,image='')=>{
      if (disposed||waiting) return;
      waiting=true;
      report('save-'+key,100,{label,image});
      speak(t('Ya está en tu libro.',"It's in your book."));
      const saved=node('div','saved',t('Ya está en tu libro.',"It's in your book."));
      saved.prepend(artwork('drawn'));
      saved.append(button('← '+t('Volver','Back'),leave));
      panel.replaceChildren(saved);
    };
    const voiceTurn=(label,callback)=>{
      speak(label,async()=>{
        if(disposed) return;
        const heard=await window.MochiVoice.listen(settings.microphone,3500);
        if(disposed) return;
        report('studio-voice',Number(heard),{label});
        callback(heard);
      });
    };
    function paint() {
      const gallery=node('div','paint-list');
      for (const row of drawings) {
        const b=button('',()=>open(row));
        b.setAttribute('aria-label',t(row[1],row[2]));
        b.append(artwork('paint-'+row[0]));
        gallery.append(b);
      }
      panel.append(gallery);
      function open([art,es,en]) {
        const name=t(es,en);
        const canvas=node('canvas','workpad');
        canvas.width=canvas.height=480;
        const ctx=canvas.getContext('2d',{willReadFrequently:true});
        const image=artwork('paint-'+art);
        image.onload=()=>{ctx.fillStyle='#fff';ctx.fillRect(0,0,480,480);ctx.drawImage(image,0,0,480,480);};
        let color=colors[0],painting=false;
        const palette=node('div','palette');
        for (const [i,c] of colors.entries()) {
          const b=button('',()=>{
            color=c;
            for (const swatch of palette.children) swatch.setAttribute('aria-pressed',String(swatch===b));
          });
          b.setAttribute('aria-label',t(['Rojo','Amarillo','Verde','Azul','Morado','Naranja','Marrón'][i],['Red','Yellow','Green','Blue','Purple','Orange','Brown'][i]));
          b.setAttribute('aria-pressed',String(i===0));
          b.style.background=c;
          palette.append(b);
        }
        const brush=event=>{
          if (!painting || waiting) return;
          const rect=canvas.getBoundingClientRect();
          const x=(event.clientX-rect.left)*480/rect.width,y=(event.clientY-rect.top)*480/rect.height;
          ctx.fillStyle=color;ctx.beginPath();ctx.arc(x,y,13,0,Math.PI*2);ctx.fill();
        };
        canvas.onpointerdown=e=>{canvas.setPointerCapture(e.pointerId);painting=true;brush(e);};
        canvas.onpointermove=brush;
        canvas.onpointerup=canvas.onpointercancel=()=>{painting=false;};
        const done=button('✓ '+t('Listo','Done'),()=>{
          done.disabled=true;
          const drawing=canvas.toDataURL('image/png').split(',')[1];
          canvas.classList.add('alive',art);
          palette.hidden=true;
          voiceTurn(t('¡Qué lindo! ¿Qué es?','Beautiful! What is it?'),heard=>{
            if (heard) canvas.classList.add('trick');
            timer=setTimeout(()=>finish(name,drawing),heard?1800:800);
          });
        });
        panel.replaceChildren(canvas,palette,done);
        speak(name);
      }
    }
    function letters() {
      const chars=Array.from(new Set(ui.name.toUpperCase().match(/\p{L}/gu)||['M']));
      const canvas=node('canvas','workpad');
      canvas.width=canvas.height=480;
      const ctx=canvas.getContext('2d',{willReadFrequently:true});
      const show=node('div','letter-picker');
      let chosen=chars[0],points=[],index=0;
      const reached=new Set();
      const reset=letter=>{
        chosen=letter;
        reached.clear();
        index=0;
        ctx.fillStyle='#fff';ctx.fillRect(0,0,480,480);
        ctx.font='600 340px Fredoka';ctx.textAlign='center';ctx.textBaseline='middle';
        ctx.strokeStyle='#a9d0ea';ctx.lineWidth=2;
        ctx.strokeText(letter,240,248,420);
        const pixels=ctx.getImageData(0,0,480,480).data;
        points=[];
        for (let y=90;y<412;y+=30) for (let x=24;x<460;x+=24) {
          const p=(y*480+x)*4;
          if (pixels[p]<225) points.push([x,y]);
        }
        if (!points.length) points=[[240,220]];
        ctx.fillStyle='#dcebe1';ctx.fillText(letter,240,248,420);
        for (const [x,y] of points) {
          ctx.fillStyle='#f6d88a';
          ctx.beginPath();
          for(let i=0;i<10;i++){const angle=i*Math.PI/5-Math.PI/2,r=i%2?5:11;ctx.lineTo(x+r*Math.cos(angle),y+r*Math.sin(angle));}
          ctx.fill();
        }
        speak(letter);
      };
      for(const char of chars) show.append(button(char,()=>reset(char)));
      const trace=e=>{
        const r=canvas.getBoundingClientRect();
        const x=(e.clientX-r.left)*480/r.width,y=(e.clientY-r.top)*480/r.height;
        ctx.fillStyle='#176550';ctx.beginPath();ctx.arc(x,y,11,0,Math.PI*2);ctx.fill();
        points.forEach(([xx,yy],i)=>{
          if (!reached.has(i)&&Math.hypot(xx-x,yy-y)<30) {reached.add(i);index++;}
        });
        if (index>=Math.ceil(points.length*.6)) finish(chosen);
      };
      canvas.onpointerdown=e=>{canvas.setPointerCapture(e.pointerId);trace(e);};
      canvas.onpointermove=e=>{if(e.buttons) trace(e);};
      panel.append(show,canvas,button('✓ '+t('Listo','Done'),()=>{if(index)finish(chosen);}));
      document.fonts.ready.then(()=>{if(!disposed) reset(chosen);});
    }
    function write() {
      const choices=ui.words;
      const grid=node('div','write-list');
      for (const item of choices) {
        const b=button(item.label,()=>word(item));
        b.prepend(artwork(item.art));
        grid.append(b);
      }
      panel.append(grid);
      function word(item) {
        const target=Array.from(item.label.toUpperCase());
        const stage=node('div','word-line'),keys=node('div','letter-picker');
        const level=settings.writing_level;
        const missing=level===1?target.findIndex(ch=>ch!==' '):-1;
        const slots=target.map((ch,i)=>node('span','',ch===' '||level===1&&i!==missing?ch:'_'));
        stage.append(...slots);
        let next=level===1?missing:0;
        function place(letter,key) {
          if(waiting||key.disabled) return;
          if(letter!==target[next]) {
            key.animate([{transform:'translateY(-6px)'},{transform:'none'}],{duration:260});
            return;
          }
          slots[next].textContent=letter;
          speak(letter);
          if(level===2) key.disabled=true;
          next=level===1?target.length:next+1;
          if(target[next]===' ') next++;
          if(next===target.length) {
            keys.replaceChildren();
            voiceTurn(t('¡Lo escribiste! Ahora dilo conmigo.','You wrote it! Now say it with me.'),()=>finish(item.label));
          }
        }
        const available=level===1?[target[missing],...['A','E','O','R'].filter(c=>c!==target[missing]).slice(0,3)]
          : level===2?target.filter(c=>c!=='') : Array.from(new Set([...target,...'AEIOUMLP']));
        for (const ch of shuffled(available.filter(c=>c!==' '))) {
          const b=button(ch,()=>place(ch,b));
          keys.append(b);
        }
        panel.replaceChildren(artwork(item.art),stage,keys);
        speak(t('¡Vamos a escribir ','Let’s write ')+item.label+'!');
      }
    }
    function album() {
      const grid=node('div','album-grid');
      for(const item of ui.album) {
        const entry=node('div','creation',item.label);
        if (item.kind==='dj') {
          const replay=button('▶ '+t('Escuchar','Play'),()=>{
            cleanup();
            panel.replaceChildren(window.MochiDJ.play(ui,item.sequence));
          });
          replay.prepend(artwork('dj'));
          entry.replaceChildren(replay);
        }
        if (item.kind==='paint') {
          const image=node('img');
          image.src=ui.base+'mochi-play?drawing='+item.id;
          image.alt='';
          entry.prepend(image);
        }
        grid.append(entry);
      }
      if(!ui.album.length)grid.append(artwork('drawn'),node('p','',t('¡Vamos a pintar!','Let’s paint!')));
      panel.append(grid);
    }
    ({paint,letters,write,album})[key]();
    return panel;
  }
  window.MochiStudio={items,play};
})();
