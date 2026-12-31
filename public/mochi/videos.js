(() => {
  'use strict';
  // The public demo only plays the short preview. Family videos require approval.
  const episodes = [['preview','La merienda','2 min','../art/word-1.webp']];
  const englishTitles = ['Snack time'];
  function show({base, node, title, button, settings, t, open, current, change, cleanup, progress}) {
    const section=node('section','videos');
    const prefix=base+'mochi/videos/';
    if (current===null) {
      const grid=node('div','grid film-grid');
      section.append(title(t('Elige un video','Choose a video')),
        node('p','subtle',t('Escucha, señala o repite conmigo.','Spanish videos · Listen, point or repeat.')),grid);
      for(const [id,label,duration,picture] of episodes) {
        const card=button(label,()=>open(id),'film-card');
        card.textContent=t(label,englishTitles[0]);
        card.lang=t('es','en');
        const cover=node('img','film-cover');
        cover.loading='lazy';cover.alt='';cover.src=prefix+picture;
        cover.width=320;cover.height=180;
        card.prepend(cover);
        card.append(node('span','subtle',duration));
        grid.append(card);
      }
      return section;
    }
    const row=episodes.find(e=>e[0]===current);
    if(!row)throw Error('Invalid video');
    const film=node('video','film-player');
    film.controls=true;film.playsInline=true;film.preload='metadata';
    film.poster=prefix+row[3];film.lang=t('es','en');
    film.setAttribute('aria-label',t(row[1],englishTitles[0]));film.setAttribute('controlslist','nodownload noremoteplayback');
    film.disablePictureInPicture=true;film.disableRemotePlayback=true;
    film.volume=Math.max(0,Math.min(1,Number(settings?.volume??70)/100));
    if(film.volume===0) film.muted=true;
    film.src=prefix+'preview-'+t('0','1')+'.mp4';
    const heading=title(t(row[1],englishTitles[episodes.indexOf(row)]));
    const back=button(t('Ver más videos','More videos'),()=>open(null));
    const notice=node('p','subtle');
    film.addEventListener('error',()=>{notice.textContent=t('No se pudo cargar este video. Elige otro.','Video unavailable. Choose a different one.')});
    if (progress) {
      film.addEventListener('timeupdate',()=> {
        if (film.duration>0) progress(Math.min(99,Math.floor(film.currentTime/film.duration*100)));
      });
      film.addEventListener('ended',()=>progress(100));
    }
    section.append(heading,film,notice,back);
    const onHide=()=>{if(document.hidden)film.pause()};
    document.addEventListener('visibilitychange',onHide);
    cleanup(()=>{
      document.removeEventListener('visibilitychange',onHide);
      film.pause();film.removeAttribute('src');film.load();
    });
    if(change)film.play().catch(()=>{});
    return section;
  }
  window.MochiVideos={show,episodes,englishTitles};
})();
