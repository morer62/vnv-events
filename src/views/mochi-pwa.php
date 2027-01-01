<?php if (\App\Services\MochiFamilyService::enabled()): ?>
    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="theme-color" content="#FBF6EC">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <script src="/mochi-pwa.js"<?= !empty($nonce)?' nonce="'.htmlspecialchars($nonce, ENT_QUOTES, 'UTF-8').'"':'' ?> defer></script>
<?php endif; ?>
