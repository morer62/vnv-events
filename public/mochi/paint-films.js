'use strict';
(() => {
  // Stable English sheet names select the subject, even when the child changes language.
  const films = {
    'Guinea pig': 'guinea-pig', 'Two guinea pigs': 'guinea-pig',
    'Capybara': 'capybara', 'Capybara family': 'capybara', 'Capybara with an orange': 'capybara',
    'Camel': 'camel', 'Crocodile': 'crocodile', 'Hippopotamus': 'hippo', 'Zebra': 'zebra', 'Panda': 'panda',
    'Standing flamingo': 'flamingo', 'Flamingo in the water': 'flamingo',
    'Penguin': 'penguin', 'Penguin with a scarf': 'penguin', 'Penguin family': 'penguin',
    'Dolphin': 'dolphin', 'Two dolphins': 'dolphin', 'Dolphin with a ball': 'dolphin',
    'School of fish': 'fish', 'Striped fish': 'fish'
  };
  const button = document.getElementById('paint-video');
  const dialog = document.getElementById('paint-film');
  const video = dialog.querySelector('video');
  const close = dialog.querySelector('.film-close');
  const again = dialog.querySelector('.film-again');
  const status = dialog.querySelector('[role=status]');
  const base = document.body.dataset.base;
  const narration = new Audio();
  const music = new Audio();
  let subject, settings, name, language;
  const label = (es, en) => language === 'en' ? en : es;

  function silence() {
    narration.pause();
    music.pause();
  }
  function stop() {
    video.pause();
    silence();
    for (const media of [video, narration, music]) {
      media.removeAttribute('src');
      media.load();
    }
    if (dialog.open) dialog.close();
  }
  function failed() {
    if (!dialog.open) return;
    video.pause();
    silence();
    status.textContent = label('Inténtalo de nuevo.', 'Try again.');
    again.textContent = label('Volver a intentar', 'Try again');
    again.hidden = false;
  }
  function play() {
    window.parent.postMessage({type:'speak', word:''}, location.origin);
    status.textContent = label('Un momento…', 'One moment…');
    again.hidden = true;
    if (video.hasAttribute('src')) {
      silence();
      for (const track of [narration, music]) if (track.src) track.currentTime = 0;
    }
    video.src = base + 'videos/paint-' + subject + '.mp4';
    const volume = Math.min(1, Math.max(0, Number(settings.volume) / 100));
    if (volume && settings.guide_voice !== false) {
      narration.src = base + 'audio/paint-' + subject + '-' + language + '.mp3';
      narration.volume = volume;
    }
    if (volume && settings.bedtime_music !== false) {
      music.src = base + 'audio/night.mp3';
      music.volume = volume * 0.13;
    }
    video.play().catch(error => {
      if (error.name !== 'AbortError') failed();
    });
  }
  video.onplaying = () => {
    if (!dialog.open) return;
    status.textContent = '';
    for (const track of [narration, music]) {
      if (!track.hasAttribute('src') || track.ended) continue;
      if (Math.abs(track.currentTime - video.currentTime) > 0.3) track.currentTime = video.currentTime;
      track.play().catch(() => {});
    }
  };
  video.onwaiting = video.onpause = silence;
  video.onerror = failed;
  video.onended = () => {
    silence();
    again.textContent = label('Ver otra vez', 'Watch again');
    again.hidden = false;
  };
  button.onclick = () => {
    if (!subject || dialog.open) return;
    dialog.querySelector('h2').textContent = name;
    close.textContent = label('Cerrar', 'Close');
    dialog.showModal();
    play();
  };
  close.onclick = stop;
  again.onclick = play;
  dialog.oncancel = event => {
    event.preventDefault();
    stop();
  };
  document.addEventListener('visibilitychange', () => {
    if (document.hidden && dialog.open) stop();
  });
  window.addEventListener('pagehide', stop);

  window.MochiPaintFilm = {
    show(sheet, profile) {
      if (dialog.open) stop();
      language = document.documentElement.lang;
      settings = profile;
      subject = sheet && films[sheet[1]];
      name = sheet?.[language === 'en' ? 1 : 0];
      button.hidden = !subject;
      button.setAttribute('aria-label', label('Ver video de ', 'Watch video of ') + name);
    },
    close() {
      if (!dialog.open) return false;
      stop();
      return true;
    }
  };
})();
