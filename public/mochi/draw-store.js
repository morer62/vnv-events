(() => {
  'use strict';
  function connect(base,csrf,scope) {
    const prefix='mochi-draw:'+scope+':';
    const pending=new Map();
    const running=new Map();
    const cache=new Map();
    const entries=new Map();
    const send=(action,data,keepalive=false)=>fetch(base+'api/mochi/play',{
      method:'POST',credentials:'same-origin',cache:'no-store',keepalive,
      body:new URLSearchParams({action,csrf,scope,...data})
    }).then(async response=>{
      const data=await response.json();
      if (!response.ok || !data.ok) throw Error('Drawing unavailable');
      return data.drawing;
    });
    function restore() {
      try {
        for (const key of Object.keys(localStorage)) {
          if (!key.startsWith(prefix)) continue;
          const item=JSON.parse(localStorage.getItem(key));
          if (item?.drawing_id && item.strokes) pending.set(item.drawing_id,item);
        }
      } catch { /* A device can disable local persistence. Online saving still works. */ }
    }
    function sync(key,keepalive=false) {
      const item=pending.get(key);
      if (!item || running.has(key)) return;
      running.set(key,item.version);
      send('draw-save',item,keepalive && item.strokes.length+item.preview.length<54000)
        .then(data=>{
          if (data.deleted) {
            entries.delete(key);
            cache.delete(key);
          } else {
            entries.set(key,data);
          }
          if (data.deleted || pending.get(key)?.version===item.version) {
            pending.delete(key);
            try { localStorage.removeItem(prefix+key); } catch {}
          }
        })
        .catch(()=>{})
        .finally(()=>{
          running.delete(key);
          if (pending.has(key) && pending.get(key).version!==item.version) sync(key);
        });
    }
    function save(item,canvas,immediate=false) {
      const small=document.createElement('canvas');
      small.width=small.height=180;
      small.getContext('2d').drawImage(canvas,0,0,180,180);
      const draft={
        drawing_id:item.drawing_id,template:item.template,label:item.label,version:++item.version,
        completed:item.completed?1:0,voice_asked:item.voice_asked?1:0,
        strokes:JSON.stringify(item.strokes),preview:small.toDataURL('image/png').split(',')[1]
      };
      cache.set(item.drawing_id,item);
      pending.set(item.drawing_id,draft);
      try { localStorage.setItem(prefix+item.drawing_id,JSON.stringify(draft)); } catch {}
      if (immediate) sync(item.drawing_id,true);
    }
    function gallery(album) {
      const items=new Map();
      for (const item of album) if (item.kind==='paint') items.set(item.drawing_id||item.id,item);
      for (const [key,item] of entries) if ((items.get(key)?.version??-1)<item.version) items.set(key,item);
      for (const [key,item] of pending) items.set(key,item);
      return Array.from(items.values()).sort((a,b)=>(b.updated_at||b.created_at||Infinity)-(a.updated_at||a.created_at||Infinity) || (b.id||0)-(a.id||0));
    }
    async function read(key) {
      if (cache.has(key)) return cache.get(key);
      const item=pending.get(key);
      return item ? {...item,strokes:JSON.parse(item.strokes)} : send('draw-read',{drawing_id:key});
    }
    const flush=()=>{for (const key of pending.keys()) sync(key,true);};
    restore();
    flush();
    setInterval(flush,5000);
    addEventListener('online',flush);
    addEventListener('pagehide',flush);
    return {save,read,gallery,flush};
  }
  window.MochiDrawStore={connect};
})();
