(() => {
  'use strict';
  const caregivers = {
    grandma: ["abuelita","Grandma"],
    grandpa: ["abuelito","Grandpa"],
    dad: ["papá","Dad"],
    mom: ["mamá","Mom"],
    teacher: ["tu maestra","your teacher"],
    nanny: ["tu nanny","your nanny"],
  };
  const phrases = {
  "diaper": ["Es hora de cambiar el pañal. Vamos con {person} y luego seguimos jugando.", "Time for a diaper change. Let’s find {person}, then we can play again."],
  "meal": ["¡A comer! Vamos a la mesa. Después de comer, seguimos jugando.", "Time to eat! Let’s go to the table. We can play again after we eat."],
  "bath": ["Hora del baño. Vamos a buscar la toalla y a pedirle ayuda a {person}.", "It’s bath time. Let’s get a towel and ask {person} for help."],
  "bed": ["Buenas noches. Es hora de ponernos el pijama y descansar.", "Good night. It’s time to put on pajamas and get some rest."],
  "toys": ["Vamos a recoger los juguetes. Cada uno vuelve a su lugar.", "Let’s put our toys away. Each toy goes back in its place."],
  "pee-boy": ["Vamos a hacer pipí. Pide ayuda si la necesitas. Después, lávate las manos.", "Time to pee. Ask for help if you need it. Then wash your hands."],
  "poop-boy": ["Vamos a hacer popó. Tómate tu tiempo y pide ayuda si la necesitas.", "Time to poop. Take your time and ask for help if you need it."],
  "pee-girl": ["Vamos a hacer pipí. Pide ayuda si la necesitas. Después, lávate las manos.", "Time to pee. Ask for help if you need it. Then wash your hands."],
  "poop-girl": ["Vamos a hacer popó. Tómate tu tiempo y pide ayuda si la necesitas.", "Time to poop. Take your time and ask for help if you need it."],
  "park": ["¡Vamos al parque! Ponte los zapatos y busca a {person} para salir juntos.", "Let’s go to the park! Put on your shoes and find {person}."],
  "walk": ["¡Vamos a pasear! Ponte los zapatos. Caminaremos juntos.", "Let’s go for a walk! Put on your shoes. We’ll walk together."],
  "pool": ["¡Vamos a la piscina! Busca tu traje de baño y quédate junto a {person}.", "Time for the pool! Get your swimsuit and stay close to {person}."],
  "school": ["¡Vamos al colegio! Busca tu mochila. Es hora de salir.", "Time for school! Grab your backpack. It’s time to go."],
  "break": ["Vamos a descansar un ratito. Te espero aquí.", "Let’s take a little break. I’ll wait for you here."],
  "first": ["Primero vamos a hacer lo que nos pidieron. Después seguimos jugando.", "Let’s do what we were asked first. Then we can play again."],
  "second": ["Ve con {person}. Yo te espero aquí.", "Go find {person}. I’ll wait right here."],
  "third": ["Cuando termines, pídele a {person} que abra Mochi.", "When you’re done, ask {person} to let us play again."],
  "fourth": ["Ya casi. Tómate tu tiempo. Nos vemos después.", "Take your time. I’ll see you when you’re ready."]
};
  const replies = ['first', 'second', 'third', 'fourth'];

  function show({item, language, settings, base, artwork, speak, csrf}) {
    const en = language === 'en';
    const caregiver = Object.hasOwn(caregivers, item.caregiver) ? item.caregiver : null;
    const person = caregiver ? caregivers[caregiver][Number(en)] : (en ? 'your grown-up' : 'un adulto');
    const words = key => phrases[key][Number(en)].replace('{person}', person);
    const recording = key => {
      const suffix = caregiver && phrases[key][Number(en)].includes('{person}') ? '-' + caregiver : '';
      return base + 'mochi/audio/pause-' + key + suffix + '-' + language + '.mp3';
    };
    const message = item.message || words(item.preset);
    const dialog = document.createElement('dialog');
    dialog.className = 'family-hold';
    dialog.setAttribute('aria-labelledby', 'pause-message');
    dialog.oncancel = event => event.preventDefault();
    const image = artwork('wave');
    const title = document.createElement('h2');
    title.id = 'pause-message';
    title.textContent = message;
    const controls = document.createElement('div');
    const exit = document.createElement('button');
    exit.textContent = en ? 'Exit' : 'Salir';
    exit.type = 'button';
    controls.append(exit);
    const video = document.createElement('video');
    video.muted = true;
    video.playsInline = true;
    video.hidden = true;
    const clip = document.createElement('button');
    clip.type = 'button';
    clip.textContent = en ? 'Watch video' : 'Ver video';
    clip.hidden = !item.video || item.plays >= 2;
    controls.prepend(clip);
    dialog.append(image, video, title, controls);
    document.body.append(dialog);
    dialog.showModal();

    const voice = new Audio();
    const volume = Math.min(1, Math.max(0, Number(settings.volume) / 100));
    voice.volume = volume;
    const canSpeak = volume && settings.guide_voice !== false;
    const key = 'mochi:pause-replies:' + item.id;
    let count = 0;
    try { count = Math.min(4, Math.max(0, Number(localStorage.getItem(key)) || 0)); } catch {}
    function finish() {
      image.classList.remove('talking');
      image.hidden = false;
      video.pause();
      video.hidden = true;
      clip.hidden = !item.video || item.plays >= 2;
      clip.disabled = false;
      exit.disabled = count >= replies.length;
    }
    function say(id) {
      if (!canSpeak || !dialog.open) return finish();
      image.classList.add('talking');
      exit.disabled = true;
      clip.disabled = true;
      if (id === 'custom') {
        speak(message, finish);
        return;
      }
      voice.src = recording(id);
      voice.play().catch(finish);
    }
    voice.onended = voice.onerror = finish;
    exit.onclick = () => {
      if (count >= replies.length || !dialog.open || exit.disabled) return;
      const reply = replies[count++];
      try { localStorage.setItem(key, String(count)); } catch {}
      say(reply);
    };
    clip.onclick = async () => {
      if (clip.disabled || item.plays >= 2) return;
      exit.disabled = clip.disabled = true;
      try {
        const response = await fetch(base + 'api/mochi/play', {
          method:'POST', cache:'no-store', credentials:'same-origin',
          body:new URLSearchParams({action:'pause-video', csrf, pause_id:item.id})
        });
        const result = await response.json();
        if (!dialog.open) return;
        if (!response.ok || !result.ok) return finish();
        item.plays = result.pause.plays;
        video.src = base + 'mochi/videos/pause-' + item.preset + '.mp4';
        image.hidden = true;
        video.hidden = false;
        video.onplaying = () => {
          if (!canSpeak || !dialog.open) return;
          voice.src = recording(item.preset);
          voice.onended = () => {};
          voice.play().catch(() => {});
        };
        await video.play();
      } catch { finish(); }
    };
    video.onended = video.onerror = () => {
      voice.pause();
      voice.onended = finish;
      finish();
    };
    function stop() {
      voice.pause();
      video.pause();
      speak();
      finish();
    }
    function hide() {
      if (document.hidden) stop();
    }
    document.addEventListener('visibilitychange', hide);
    say(item.preset);
    return {
      id:item.id,
      update(next) {
        item.plays = Math.max(next.plays,item.plays);
        if (item.plays >= 2) clip.hidden = true;
      },
      close() {
        document.removeEventListener('visibilitychange', hide);
        dialog.close();
        stop();
        dialog.remove();
        try { localStorage.removeItem(key); } catch {}
      }
    };
  }
  window.MochiPause = {show};
})();
