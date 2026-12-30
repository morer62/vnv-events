(() => {
  'use strict';
  const items={
    paint:['Colorear','Color','paint-fish'],
    write:['Escribir','Write','word-1'],
    numbers:['Números','Numbers','word-2'],
    science:['Ciencias','Science','studio'],
    dj:['Música','Music','dj'],
    album:['Mi libro','My book','legacy-1'],
  };
  const shuffled=values=>values.map(value=>[Math.random(),value]).sort((a,b)=>a[0]-b[0]).map(row=>row[1]);

  function play(key,ui) {
    const {node,button,t,artwork,settings,report,leave,stop,speak}=ui;
    if (key==='dj') return window.MochiDJ.play(ui);
    if (key==='paint') return window.MochiDraw.play(ui);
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
      ui.finish(panel,ui.replay);
    };
    const voiceTurn=(label,callback,word=label)=>{
      speak(label,async()=>{
        if(disposed) return;
        const heard=await window.MochiVoice.listen(settings.microphone,3500);
        if(disposed) return;
        report('studio-voice',Number(heard),{label:word});
        callback(heard);
      });
    };
    function letters() {
      panel.classList.add('letter-trace');
      const chars=Array.from(new Set(ui.name.toUpperCase().match(/\p{L}/gu)||['M']));
      const canvas=node('canvas','workpad');
      canvas.width=canvas.height=480;
      const ctx=canvas.getContext('2d',{willReadFrequently:true});
      const show=node('div','letter-picker');
      let chosen=chars[0],pointer=null;
      const done=button('✓ '+t('Listo','Done'),()=>finish(chosen));
      done.disabled=true;

      function reset(letter) {
        if (pointer!==null || waiting) return;
        chosen=letter;
        done.disabled=true;
        for (const item of show.children) item.setAttribute('aria-pressed',String(item.textContent===letter));
        ctx.fillStyle='#fff';
        ctx.fillRect(0,0,480,480);
        ctx.font='600 340px Fredoka';
        ctx.textAlign='center';
        ctx.textBaseline='middle';
        ctx.fillStyle='#dcebe1';
        ctx.fillText(letter,240,248,420);
        ctx.strokeStyle='#a9d0ea';
        ctx.lineWidth=2;
        ctx.strokeText(letter,240,248,420);

        // Use the filled letter for the guide. A thin outline can fall between samples.
        const pixels=ctx.getImageData(0,0,480,480).data;
        const stars=[];
        for (let y=12;y<468;y+=6) for (let x=12;x<468;x+=6) {
          if (pixels[(y*480+x)*4]!==220 || stars.some(([sx,sy])=>Math.hypot(sx-x,sy-y)<42)) continue;
          stars.push([x,y]);
        }
        ctx.fillStyle='#f6d88a';
        for (const [x,y] of stars) {
          ctx.beginPath();
          for (let i=0;i<10;i++) {
            const angle=i*Math.PI/5-Math.PI/2, radius=i%2?5:11;
            ctx.lineTo(x+radius*Math.cos(angle),y+radius*Math.sin(angle));
          }
          ctx.fill();
        }
        speak(letter);
      }

      for (const char of chars) show.append(button(char,()=>reset(char)));
      function trace(event,first=false) {
        const box=canvas.getBoundingClientRect();
        const x=(event.clientX-box.left)*480/box.width;
        const y=(event.clientY-box.top)*480/box.height;
        if (first) ctx.moveTo(x,y);
        ctx.lineTo(x,y);
        ctx.stroke();
        ctx.beginPath();
        ctx.moveTo(x,y);
      }
      canvas.onpointerdown=event=>{
        if (pointer!==null || waiting || event.button!==0) return;
        event.preventDefault();
        pointer=event.pointerId;
        canvas.setPointerCapture(pointer);
        ctx.strokeStyle='#176550';
        ctx.lineWidth=22;
        ctx.lineCap='round';
        ctx.beginPath();
        trace(event,true);
        done.disabled=false;
      };
      canvas.onpointermove=event=>{if (pointer===event.pointerId) trace(event);};
      canvas.onlostpointercapture=event=>{if (pointer===event.pointerId) pointer=null;};
      panel.append(show,canvas,done);
      document.fonts.ready.then(()=>{if(!disposed && done.disabled) reset(chosen);});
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
            voiceTurn(t('¡Lo escribiste! Ahora dilo conmigo.','You wrote it! Now say it with me.'),()=>finish(item.label),item.label);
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
    ({letters,write,album})[key]();
    return panel;
  }
  window.MochiStudio={items,play};
})();
