<?php
declare(strict_types=1);

// Only the domain root changes. /learn/ keeps its session boundary;
// all private routes, including the command center login, stay untouched.
$base = dirname(__DIR__, 3);
if (PHP_SAPI !== 'cli' || $base !== '/home/ophyra/mochi-education') exit(1);
$site = dirname($base).'/public_html/mochi.vnvevents.com';
$entry = $site.'/public/learn/index.php';
$rules = $site.'/.htaccess';
$source = __DIR__.'/entry.php';
$old = 'RewriteRule ^$ public/index.php [L]';
$new = 'RewriteRule ^$ public/learn/index.php [L,QSA]';
$before = file_get_contents($rules);
if ($before === false || substr_count($before, $old) !== 1 || !is_file($entry)
    || !str_contains($before, 'login|signup|logout|panel/mochi|mochi-play|api/mochi/play')) {
    throw new RuntimeException('Unexpected routing. No changes applied.');
}
$backup = $base.'/backups/home-'.bin2hex(random_bytes(6));
if (!mkdir($backup, 0700) || !copy($entry, $backup.'/entry.php') || !copy($rules, $backup.'/htaccess')) {
    throw new RuntimeException('Backup failed.');
}
echo 'Previous entry and rules backed up: '.basename($backup).PHP_EOL;
foreach ([$entry => file_get_contents($source), $rules => str_replace($old, $new, $before)] as $path => $content) {
    $original = $path === $entry ? file_get_contents($backup.'/entry.php') : $before;
    $tmp = tempnam(dirname($path), 'mochi-');
    if (!$content || !$tmp || file_put_contents($tmp, $content, LOCK_EX) !== strlen($content)
        || !chmod($tmp, fileperms($path) & 0777) || file_get_contents($path) !== $original
        || !rename($tmp, $path)) {
        throw new RuntimeException('Cannot install '.basename($path));
    }
}
echo "Mochi Educational home installed.\n";
