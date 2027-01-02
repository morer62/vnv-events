'use strict';

// The worker owns only the player. The API, the family panel and private media always use the network.
const player = new URL(self.registration.scope);
const assets = new URL('mochi/', player);
const cacheName = 'mochi-player-voice-3';
const workshop = player.href + '?solo=1&workshop=1&offline=1';
const shell = player.href + '?solo=1&offline=1';
const gameKeys = ['tubos','autobuses','vuelta','pandilla','memoria','lengua','arcoiris','fruit','buddies','brinca','neon','aventura',
  'flight','fila','encierra','leap','cars','blocks','bouncing-ball','color-balloons','stars'];

function staticFile(url) {
  return url.origin === player.origin && url.pathname.startsWith(assets.pathname)
    && /^(?:voces(?:-(?:cedar|shimmer|coral))?\.json|[a-z0-9-]+\.(?:js|css|woff2)|art\/[a-z0-9-]+\.(?:webp|png)|audio\/(?:marin|cedar|shimmer|coral)-(?:es|en)\.mp3)$/.test(url.pathname.slice(assets.pathname.length));
}

function gamePage(key,lang) {
  return player.href + '?solo=1&game=' + key + '&lang=' + lang;
}

async function prepare(lang,files) {
  const cache = await caches.open(cacheName);
  const voice = files.map(file=>new URL(file,assets)).find(file=>file.pathname.endsWith('/voz.js'))?.searchParams.get('voice')||'marin';
  const suffix=voice==='marin'?'':'-'+voice;
  const paths = [...files,'voz.js?v=voice-3','audio/'+voice+'-'+lang+'.mp3?v=marin-1','voces'+suffix+'.json?v=marin-1','solo.js?v=collections-1','weekly.js?v=collections-1','theme.css?v=1','fredoka.woff2','nunito.woff2','literata.woff2',
    'math-lessons.js?v=math-1','math-voices'+suffix+'.js?v=marin-1','guide.js?v=voice-2','family-pause.js?v=marin-1','routines.css?v=fit-1','workshop.css?v=spell-1','draw-art.js?v=4','coloring-pages.js?v=color-2','paint-films.js?v=color-2','writing.js?v=1','workshop.js?v=spell-1',
    'levels.css?v=fun-4','listen.js?v=setup-1','friends.js?v=fun-4','level-runtime.js?v=fun-4',
    'challenges.js?v=lot-4','challenges.js?v=patrol-1','star-patrol.js?v=patrol-1',
    'arcade-scene.js?v=pause-1','matter.js?v=0.20.0','thinking-scene.js?v=fun-4',
    ...gameKeys.filter(key=>!['tubos','autobuses','vuelta','stars','bouncing-ball','color-balloons'].includes(key))
      .map(key=>key+'-scene.js?v='+(['fruit','aventura','leap','cars'].includes(key)?'touch-1':['blocks','neon','flight'].includes(key)?'fun-4':key==='arcoiris'?'think-4':key==='pandilla'?'math-1':'lot-4'))];
  const urls = [shell,workshop, ...paths.map(path=>new URL(path,assets)).filter(staticFile).map(url=>url.href),
    ...gameKeys.map(key=>gamePage(key,lang))];
  // Keep the player responsive on slower phones. A missed download can be retried next visit.
  for (const url of new Set(urls)) {
    try {
      if (await cache.match(url)) continue;
      const response = await fetch(url,{cache:'no-store',redirect:'error'});
      if (!response.ok) continue;
      if (url.startsWith(player.href)) {
        const html = await response.clone().text();
        if (url===shell && !html.includes('data-offline="1" data-child="1" data-csrf=""')) continue;
        if (url===workshop && !html.includes('data-entry="" data-profile="[]"')) continue;
        if (url!==shell && url!==workshop && !html.includes('data-game=')) continue;
      }
      await cache.put(url,response);
    } catch {
      if (!self.navigator.onLine) break;
    }
  }
}

self.addEventListener('install',event=>event.waitUntil(self.skipWaiting()));
self.addEventListener('activate',event=>event.waitUntil((async()=>{
  for (const name of await caches.keys()) {
    if (name.startsWith('mochi-player-') && name!==cacheName) await caches.delete(name);
  }
  await self.clients.claim();
})()));

self.addEventListener('message',event=>{
  const {type,lang,files} = event.data || {};
  if (type==='prepare' && ['es','en'].includes(lang) && Array.isArray(files)) {
    event.waitUntil(prepare(lang,files));
  }
});

self.addEventListener('fetch',event=>{
  const request=event.request;
  if (request.method!=='GET') return;
  const url=new URL(request.url);
  if (staticFile(url)) {
    event.respondWith((async()=>{
      const cache=await caches.open(cacheName);
      const stored=await cache.match(request);
      if (stored) return stored;
      const response=await fetch(request);
      if (response.ok && !response.redirected) await cache.put(request,response.clone()).catch(()=>{});
      return response;
    })());
    return;
  }
  if (url.origin!==player.origin || url.pathname!==player.pathname || request.mode!=='navigate') return;
  const params=url.searchParams;
  if (params.get('solo')!=='1' || [...params.keys()].some(key=>!['solo','view','play','game','lang'].includes(key))) return;
  const game=params.get('game');
  if (game && !gameKeys.includes(game)) return;
  event.respondWith((async()=>{
    try {
      const response=await fetch(request);
      if (response.status<500) return response;
    } catch {}
    const cache=await caches.open(cacheName);
    const saved=await cache.match(game ? gamePage(game,params.get('lang')) : shell);
    return saved || Response.error();
  })());
});
