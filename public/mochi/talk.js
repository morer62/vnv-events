(() => {
  'use strict';
  const sleep=ms=>new Promise(resolve=>setTimeout(resolve,ms));
  const simple=s=>s.toLowerCase().normalize('NFD').replace(/[^a-z ]/g,'');
  function similar(word,alternatives) {
    const target=simple(word);
    return alternatives.some(text=>simple(text).split(' ').some(sound=>{
      if (!sound) return false;
      const row=Array.from({length:target.length+1},(_,i)=>i);
      for (let i=1;i<=sound.length;i++) {
        let last=row[0];
        row[0]=i;
        for (let j=1;j<=target.length;j++) {
          const old=row[j];
          row[j]=Math.min(row[j]+1,row[j-1]+1,last+Number(sound[i-1]!==target[j-1]));
          last=old;
        }
      }
      return row.at(-1)<=Math.floor(target.length*.34);
    }));
  }

  async function localRecognition(lang) {
    const R=window.SpeechRecognition||window.webkitSpeechRecognition;
    if (!R?.available || !('processLocally' in R.prototype)) return null;
    try {
      const locale=lang==='en'?'en-US':'es-US';
      if (await R.available({langs:[locale],processLocally:true})!=='available') return null;
      const engine=new R();
      engine.processLocally=true;
      if (engine.processLocally!==true) return null;
      engine.lang=locale;
      engine.interimResults=false;
      engine.maxAlternatives=5;
      return engine;
    } catch {return null;}
  }

  function capture(stream,context,recog,mic,alive) {
    const input=context.createMediaStreamSource(stream);
    const analyser=context.createAnalyser();
    input.connect(analyser);
    const samples=new Float32Array(analyser.fftSize);
    const chunks=[];
    let recorder,heard=[],began=0,last=0,level=0,frames=0;
    if (recog) {
      recog.onresult=event=>{heard=Array.from(event.results[0],entry=>entry.transcript);};
      try {recog.start(stream.getAudioTracks()[0]);} catch {recog=null;}
    }
    try {
      recorder=new MediaRecorder(stream);
      recorder.ondataavailable=event=>{if(event.data.size)chunks.push(event.data);};
      recorder.start();
    } catch {recorder=null;}
    const started=performance.now();
    return new Promise(resolve=>{
      let stopped=false;
      const finish=()=>{
        if (stopped) return;
        stopped=true;
        input.disconnect();
        mic.classList.remove('listening');
        try {recog?.stop();} catch {}
        const complete=()=>resolve({heard,spoken:!!began,blob:chunks.length?new Blob(chunks,{type:recorder.mimeType}):null});
        if (recorder && recorder.state!=='inactive') {
          recorder.onstop=complete;
          recorder.stop();
          setTimeout(complete,1000);
        } else complete();
      };
      const step=()=>{
        const now=performance.now();
        if (!alive() || now-started>5500 || (began && (now-last>750 || now-began>3600))) return finish();
        analyser.getFloatTimeDomainData(samples);
        let power=0;
        for (const sample of samples) power+=sample*sample;
        const volume=Math.sqrt(power/samples.length);
        if (now-started<180) level=Math.min(.025,Math.max(.004,volume));
        if (now-started>180 && volume>Math.max(.014,level*2.4)) {
          if (++frames>3) began||=now;
          last=now;
        } else frames=Math.max(0,frames-1);
        mic.style.setProperty('--v',Math.min(.55,volume*6));
        requestAnimationFrame(step);
      };
      step();
    });
  }

  function dots(words) {
    const row=document.createElement('span');
    row.className='talk-dots';
    for (const word of words) {
      const dot=document.createElement('i');
      dot.classList.toggle('done',word.done);
      row.append(dot);
    }
    return row;
  }

  function parts(word,language) {
    const marks=language==='en'?{water:'wa-ter',table:'ta-ble',sugar:'sug-ar',apple:'ap-ple',yellow:'yel-low',purple:'pur-ple',orange:'or-ange',banana:'ba-na-na',cookie:'cook-ie',mommy:'mom-my',daddy:'dad-dy'}:
      {agua:'a-gua',pájaro:'pá-ja-ro',pequeño:'pe-que-ño',cuchara:'cu-cha-ra',pelota:'pe-lo-ta',caballo:'ca-ba-llo',ojos:'o-jos',parque:'par-que',perro:'pe-rro',baño:'ba-ño',banana:'ba-na-na',gato:'ga-to',casa:'ca-sa',manzana:'man-za-na',oso:'o-so',luna:'lu-na',pato:'pa-to',carro:'ca-rro',mamá:'ma-má',papá:'pa-pá',galleta:'ga-lle-ta',leche:'le-che',mesa:'me-sa',vaso:'va-so',plato:'pla-to',pan:'pan',rojo:'ro-jo',amarillo:'a-ma-ri-llo',verde:'ver-de',azul:'a-zul',naranja:'na-ran-ja'};
    return (marks[word]||word).split('-');
  }

  function open(ui) {
    const {plan,language,artwork,speak,t,complete,close}=ui;
    const dialog=document.createElement('dialog');
    dialog.className='talk-screen';
    const words=plan.words.map(w=>({...w}));
    const label=t('Hora de hablar','Talk Time');
    dialog.setAttribute('aria-label',label);
    const make=(tag,text='',cls='')=>{
      const el=document.createElement(tag);
      el.textContent=text;
      el.className=cls;
      return el;
    };
    const back=make('button',t('Volver','Back'),'talk-back');
    let closed=false,context,stream,playing,playUrl,started=false,recognition;
    const alive=()=>!closed && dialog.isConnected;
    function stop() {
      stream?.getTracks().forEach(track=>track.stop());
      stream=null;
      try {recognition?.abort();} catch {}
      recognition=null;
      if (playing) playing.pause();
      if (playUrl) URL.revokeObjectURL(playUrl);
      playing=null;
      playUrl=null;
    }
    function exit() {
      if (closed) return;
      closed=true;
      stop();
      context?.close().catch(()=>{});
      speak();
      dialog.close();
      dialog.remove();
      close();
    }
    dialog.oncancel=event=>{event.preventDefault();if (!ui.required) exit();};
    back.onclick=exit;
    back.hidden=ui.required;
    const show=(...content)=>dialog.replaceChildren(back,...content);
    const say=(text,rate=.85)=>new Promise(resolve=>speak(text,resolve,{rate}));
    async function sayWord(word,rate) {
      const clip=ui.clip(word);
      if (!clip) return say(word.word,rate);
      const audio=playing=new Audio(clip);
      audio.playbackRate=rate;
      await new Promise(resolve=>{
        audio.onended=audio.onerror=resolve;
        audio.play().catch(resolve);
        setTimeout(resolve,3500);
      });
      audio.pause();
      playing=null;
    }
    const replay=async blob=>{
      if (!blob || !alive()) return;
      playUrl=URL.createObjectURL(blob);
      const audio=playing=new Audio(playUrl);
      audio.volume=1;
      await new Promise(resolve=>{
        audio.onended=audio.onerror=resolve;
        audio.play().catch(resolve);
        setTimeout(resolve,4500);
      });
      audio.pause();
      URL.revokeObjectURL(playUrl);
      playing=null;
      playUrl=null;
    };
    const progress=dots(words);
    async function visualRound(word) {
      const writing=word.step===4;
      const reading=word.step===3;
      const prompt=make('div',writing?t('Escríbela tú','You write it'):reading?t('Léela y toca su dibujo','Read it and tap the picture'):t('¿Dónde está?','Where is it?'),'talk-prompt');
      const line=make('div',reading?word.word:'','talk-word');
      const options=make('div','',writing?'talk-letters':'talk-pictures');
      const letters=Array.from(word.word.normalize('NFC'));
      let index=0,errors=0,assisted=false;
      const setBusy=waiting=>{
        options.inert=waiting;
        options.setAttribute('aria-busy',String(waiting));
      };
      setBusy(true);
      const target=()=>writing?letters[index]:word.art;
      const choices=writing?[...letters]:word.choices;
      if (writing) {
        for (let i=choices.length-1;i>0;i--) {
          const j=Math.floor(Math.random()*(i+1));
          [choices[i],choices[j]]=[choices[j],choices[i]];
        }
        if (choices.join('')===word.word) choices.reverse();
        line.textContent='·'.repeat(letters.length);
      }
      const repeat=make('button',t('Escuchar','Listen'),'talk-repeat');
      const replayWord=async()=>{
        if (options.inert || !alive()) return;
        setBusy(true);
        await sayWord(word,.78);
        setBusy(false);
      };
      repeat.onclick=replayWord;
      const answer=new Promise(resolve=>{
        const select=async (value,button)=>{
          if (options.inert || !alive() || button.disabled) return;
          setBusy(true);
          if (value===target()) {
            button.disabled=true;
            if (writing) {
              index++;
              line.textContent=letters.slice(0,index).join('')+'·'.repeat(letters.length-index);
              if (index<letters.length) {
                if (errors>=2) hint();
                setBusy(false);
                return;
              }
            }
            dialog.onkeydown=null;
            resolve(assisted?'together':writing?'written':reading?'read':'recognized');
            return;
          }
          errors++;
          if (reading) {
            assisted=true;
            const pieces=parts(word.word,language);
            line.textContent=pieces.join(' · ');
            for (const piece of pieces) {
              if (!alive()) return;
              await say(piece,.7);
            }
          } else if (errors>=2) hint();
          else await say(t('¡Otra vez!','Try again!'));
          setBusy(false);
        };
        function hint() {
          assisted=true;
          for (const button of options.children) {
            button.classList.toggle('hint',!button.disabled && button.dataset.value===target());
          }
        }
        choices.forEach((value,i)=>{
          const button=make('button',writing?value:'');
          button.dataset.value=value;
          if (!writing) {
            button.append(artwork(value));
            button.setAttribute('aria-label',t('Dibujo ','Picture ')+(i+1));
          }
          button.onclick=()=>select(value,button);
          options.append(button);
        });
        dialog.onkeydown=event=>{
          if (event.repeat || event.ctrlKey || event.metaKey || event.altKey) return;
          const key=event.key.normalize('NFC').toLocaleLowerCase(language);
          const button=Array.from(options.children).find((b,i)=>!b.disabled && (writing?b.dataset.value===key:String(i+1)===key));
          if (button) {event.preventDefault();button.click();}
        };
      });
      show(progress,prompt,...(writing?[artwork(word.art)]:[]),line,options,...(reading?[]:[repeat]));
      await say(prompt.textContent);
      if (alive() && !reading) await sayWord(word,.78);
      setBusy(false);
      dialog.focus({preventScroll:true});
      return answer;
    }

    async function finishWord(word,outcome,since,prompt) {
      if (!alive()) return;
      word.done=true;
      if (!plan.complete) complete(word.word,outcome,Math.min(180,Math.round((Date.now()-since)/1000)));
      progress.replaceChildren(...dots(words).children);
      const remaining=words.filter(w=>!w.done).length;
      const praise=remaining>1?t('¡Genial! Te faltan '+remaining+' palabras.','Great! '+remaining+' words to go.'):
        remaining?t('¡Genial! Te falta 1 palabra.','Great! 1 word to go.'):t('¡Genial!','Great!');
      prompt.textContent=praise;
      await say(praise);
    }
    async function round(word) {
      const since=Date.now();
      if (word.step && word.step!==2) {
        const outcome=await visualRound(word);
        return finishWord(word,outcome,since,dialog.querySelector('.talk-prompt'));
      }
      const display=make('div','','talk-word');
      const syllables=parts(word.word,language).map(s=>make('span',s));
      display.append(...syllables);
      const art=artwork(word.art||'wave');
      const prompt=make('div',t('Escucha…','Listen…'),'talk-prompt');
      prompt.setAttribute('aria-live','polite');
      const mic=make('div','','talk-mic');
      mic.innerHTML=window.MochiIcons.hab;
      const button=make('button',t('¡La dije!','I said it!'),'talk-go');
      show(progress,art,display,prompt,button);
      button.hidden=true;
      const explain=async message=>{
        if (!alive()) return;
        prompt.textContent=message;
        await say(message);
      };
      const slow=async()=>{
        for (const part of syllables) {
          if (!alive()) return;
          part.classList.add('on');
          await say(part.textContent,.7);
          part.classList.remove('on');
        }
        if (alive() && syllables.length>1) await sayWord(word,.75);
      };
      await sayWord(word,.75);
      if (!alive()) return;
      let best=null,outcome='practice',silent=0;
      for (let attempt=0;attempt<2 && alive();attempt++) {
        await explain(t('¡Ahora tú!','Your turn!'));
        if (!alive()) return;
        mic.classList.add('listening');
        button.replaceWith(mic);
        if (ui.microphone && context && navigator.mediaDevices?.getUserMedia) {
          try {
            const pending=navigator.mediaDevices.getUserMedia({audio:{echoCancellation:true,noiseSuppression:true},video:false});
            const current=await Promise.race([pending,sleep(10000).then(()=>null)]);
            if (!current || !alive()) {
              pending.then(s=>s.getTracks().forEach(track=>track.stop())).catch(()=>{});
            } else stream=current;
          } catch {}
        }
        if (!alive()) return;
        if (!stream) {
          mic.replaceWith(button);
          button.hidden=false;
          prompt.textContent=t('¡Ahora dila tú!','Now you say it!');
          await new Promise(resolve=>{button.onclick=resolve;});
          break;
        }
        recognition=await Promise.race([localRecognition(language),sleep(700).then(()=>null)]);
        if (!alive()) return;
        const result=await capture(stream,context,recognition,mic,alive);
        stop();
        if (!alive()) return;
        mic.replaceWith(button);
        if (!result.spoken) {
          silent++;
          if (silent===2) {
            await explain(t('La decimos juntos','Let’s say it together'));
            await slow();
            outcome='together';
          } else {
            await explain(t('No te oí. Acércate un poquito.','I didn’t hear you. Come a little closer.'));
            if (alive()) await sayWord(word,.7);
          }
          continue;
        }
        best=result.blob||best;
        if (result.blob) {
          await explain(t('Así la dijiste tú:','This is how you said it:'));
          await replay(result.blob);
        }
        if (similar(word.word,result.heard)) {outcome=attempt===0?'heard':'together';break;}
        if (attempt===0) {
          await explain(t('¡Buen intento! Ahora óyela así:','Good try! Now hear it like this:'));
          await slow();
          await explain(t('¡Inténtalo otra vez!','Try it again!'));
        }
      }
      if (!alive()) return;
      if (best && plan.recording) await window.MochiVoiceVault.save(plan.scope,plan.day,word.word,best).catch(()=>{});
      if (!alive()) return;
      button.hidden=true;
      await finishWord(word,outcome,since,prompt);
    }
    const start=async()=>{
      if (started) return;
      started=true;
      if (plan.complete) {
        for (const word of words) word.done=false;
        progress.replaceChildren(...dots(words).children);
      }
      if (ui.microphone && window.AudioContext) {
        try {context=new AudioContext();await context.resume();} catch {}
      }
      for (const word of words) {
        if (!alive()) return;
        if (!word.done) await round(word);
      }
      if (!alive()) return;
      const n=words.length;
      if (plan.reading) {
        const read=make('div',plan.reading,'talk-passage');
        const next=make('button',t('¡Listo!','Done!'),'talk-go');
        const prompt=make('div',t('Lee en voz alta','Read aloud'),'talk-prompt');
        show(progress,prompt,read,next);
        speak(prompt.textContent);
        await new Promise(resolve=>{next.onclick=resolve;});
        if (!alive()) return;
      }
      const title=words.every(w=>w.step===2)?t('¡Dijiste '+n+' palabras!','You said '+n+' words!'):t('¡Muy bien!','Great job!');
      const play=make('button',t('¡A jugar!','Let’s play!'),'talk-go');
      play.onclick=exit;
      back.hidden=true;
      show(artwork('wave'),make('h1',title),progress,play);
      speak(title+' '+play.textContent);
    };
    const intro=make('h1',words.some(w=>w.step!==2)?t('¡Vamos a jugar con las palabras!','Let’s play with words!'):plan.complete?t('¿Decimos más palabras?','Want to say more words?'):t('Yo digo una palabra y tú la repites','I say a word, you say it back'));
    const go=make('button',t('¡Vamos!','Let’s go!'),'talk-go');
    go.onclick=start;
    show(artwork('wave'),intro,go);
    document.body.append(dialog);
    dialog.showModal();
    speak(intro.textContent);
    return {exit,dialog};
  }
  window.MochiTalkTime={dots,open};
})();
