(() => {
  'use strict';
  const english=document.documentElement.lang==='en';
  document.addEventListener('click',async event=>{
    const link=event.target.closest('a[data-drawing]');
    if (!link || event.defaultPrevented || event.ctrlKey || event.metaKey) return;
    event.preventDefault();
    if (link.dataset.busy) return;
    link.dataset.busy='1';
    const before=link.textContent;
    link.textContent=english?'Preparing…':'Preparando…';
    try {
      const url=new URL(link.href);
      url.searchParams.delete('creation');
      url.searchParams.set('drawing_data',link.dataset.drawing);
      const response=await fetch(url,{cache:'no-store',credentials:'same-origin'});
      if (!response.ok) throw Error();
      const {drawing,templates}=await response.json();
      window.MochiArt.include(templates);
      const art=window.MochiArt.templates[drawing.template]||{};
      const canvas=document.createElement('canvas');
      window.MochiInk.board(canvas,{...art,strokes:drawing.strokes,scale:4});
      const png=await new Promise(resolve=>canvas.toBlob(resolve,'image/png'));
      if (!png) throw Error();
      const save=document.createElement('a');
      save.download='mochi-'+link.dataset.id+'.png';
      save.href=URL.createObjectURL(png);
      save.click();
      setTimeout(()=>URL.revokeObjectURL(save.href),10000);
    } catch {
      link.textContent=english?'Try again':'Reintentar';
      delete link.dataset.busy;
      return;
    }
    link.textContent=before;
    delete link.dataset.busy;
  });
})();
