(() => {
  'use strict';
  if (!window.isSecureContext || !navigator.serviceWorker || window.self !== window.top) return;

  async function register() {
    await navigator.serviceWorker.register('/mochi-worker.js', {scope: '/', updateViaCache: 'none'});
    // The installed app needs the root worker even when Chrome has an older player-only registration.
    if (matchMedia('(display-mode: fullscreen), (display-mode: standalone)').matches || navigator.standalone) {
      const player = await navigator.serviceWorker.getRegistration('/learn/mochi-play');
      if (player?.scope === new URL('/learn/mochi-play', location.origin).href) await player.unregister();
    }
  }
  register().catch(() => {
    // Browsers without worker access can still use the website normally.
  });
})();
