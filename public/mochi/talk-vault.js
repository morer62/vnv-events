(() => {
  'use strict';
  const expiration=30*86400000;
  const db=new Promise((resolve,reject)=>{
    const open=indexedDB.open('mochi-voice',1);
    open.onupgradeneeded=()=>{
      const store=open.result.createObjectStore('words',{keyPath:['scope','day','word']});
      store.createIndex('expiry','expires');
      store.createIndex('scope','scope');
    };
    open.onsuccess=()=>resolve(open.result);
    open.onerror=()=>reject(open.error);
  });
  async function use(mode,action) {
    const connection=await db;
    return new Promise((resolve,reject)=>{
      const tx=connection.transaction('words',mode);
      const result=action(tx.objectStore('words'));
      tx.oncomplete=()=>resolve(result?.result);
      tx.onabort=()=>reject(tx.error);
    });
  }
  const purge=()=>use('readwrite',store=>{
    const cursor=store.index('expiry').openCursor(IDBKeyRange.upperBound(Date.now()));
    cursor.onsuccess=()=>{
      if (!cursor.result) return;
      cursor.result.delete();
      cursor.result.continue();
    };
  }).catch(()=>{});
  purge();
  window.addEventListener('pageshow',purge);
  setInterval(purge,60000);
  const clear=scope=>use('readwrite',store=>{
    const cursor=store.index('scope').openCursor(IDBKeyRange.only(scope));
    cursor.onsuccess=()=>{
      if (!cursor.result) return;
      cursor.result.delete();
      cursor.result.continue();
    };
  });
  const remove=document.querySelector('[data-voice-remove]');
  if (remove) {
    for (const scope of remove.dataset.voiceRemove.split(',')) {
      if (scope) {
        clear(scope).catch(()=>{});
        try {localStorage.removeItem('mochi:words:'+scope);} catch {}
      }
    }
  }
  window.MochiVoiceVault={
    save:(scope,day,word,blob)=>use('readwrite',store=>store.put({scope,day,word,blob,expires:Date.now()+expiration})),
    async get(scope,day,word) {
      const entry=await use('readonly',store=>store.get([scope,day,word]));
      return entry?.expires>Date.now()?entry.blob:null;
    },
    clear,
  };
})();
