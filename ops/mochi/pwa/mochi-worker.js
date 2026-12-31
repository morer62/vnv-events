'use strict';

self.addEventListener('install', event => event.waitUntil(self.skipWaiting()));
self.addEventListener('activate', event => event.waitUntil(self.clients.claim()));

function offline(request) {
  const url = new URL(request.url);
  const lang = url.searchParams.get('lang') || url.pathname.split('/')[1];
  const english = lang === 'en' || (lang !== 'es' && (request.headers.get('Accept-Language') || self.navigator.language || '').startsWith('en'));
  const message = english
    ? 'Mochi needs the internet. Check the wifi and tap here.'
    : 'Mochi necesita internet. Revisa el wifi y toca aquí.';
  return new Response(`<!doctype html>
<html lang="${english ? 'en' : 'es'}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#FBF6EC">
  <title>Mochi</title>
  <style>
    body { margin: 0; min-height: 100dvh; display: grid; place-items: center; background: #FBF6EC; }
    a { max-width: 21rem; margin: 1rem; padding: 1.4rem; color: #fff; background: #165c4a;
        text-align: center; font: 600 1.35rem/1.5 system-ui, sans-serif; border-radius: 1.6rem; }
  </style>
</head>
<body><a href="">${message}</a></body>
</html>`, {headers: {'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'no-store'}});
}

self.addEventListener('fetch', event => {
  const request = event.request;
  if (request.mode !== 'navigate' || request.method !== 'GET' || new URL(request.url).origin !== self.location.origin) return;
  // Only the network can supply a signed-in page. The fallback contains no account information.
  event.respondWith(fetch(request, {cache: 'no-store'}).catch(() => offline(request)));
});
