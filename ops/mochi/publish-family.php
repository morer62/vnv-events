<?php
declare(strict_types=1);

// CLI deployment only. Stage files beside a verified private backup, never in the web root.
if (PHP_SAPI !== 'cli' || !preg_match('~^family-v2\.[A-Za-z0-9]+$~D', $argv[1] ?? '')) exit(1);
$root = dirname(__DIR__, 2);
$base = dirname($root);
if ($base !== '/home/ophyra/mochi-education') exit(1);
$backup = $base.'/backups/'.$argv[1];
$site = dirname($base).'/public_html/mochi.vnvevents.com';
$dest = $site.'/public/learn';
$media = $backup.'/media';
$rule = $site.'/.htaccess';
$original = file_get_contents($rule);
$old = '(?:login|logout|panel/mochi|mochi-play|api/mochi/play)';
$new = '(?:login|signup|logout|panel/mochi|mochi-play|api/mochi/play)';
if ($original !== file_get_contents($backup.'/htaccess') || substr_count($original, $old) !== 1
    || !is_file($backup.'/education.sqlite') || is_dir($dest.'/mochi/videos')) {
    throw new RuntimeException('Unexpected live files or missing backup.');
}
$files = [];
foreach (['animales-muestra', 'animales', ...array_map(fn($n) => 'semana-'.$n, range(1, 7))] as $id) {
    $files[$id.'.mp4'] = $media.'/'.$id.'.mp4';
    $cover = str_starts_with($id, 'semana-') ? $id.'-miniatura.png' : 'animales.png';
    $files[$cover] = $media.'/'.$cover;
    $srt = file_get_contents($media.'/'.$id.'.srt');
    if (!$srt || !str_contains($srt, ' --> ')) throw new RuntimeException('Missing caption: '.$id);
    $vtt = "WEBVTT\n\n".preg_replace('/(\d{2}:\d{2}:\d{2}),(\d{3})/', '$1.$2', str_replace("\r", '', $srt));
    $caption = $media.'/'.$id.'.vtt';
    if (file_put_contents($caption, $vtt, LOCK_EX) !== strlen($vtt)) throw new RuntimeException('Caption conversion failed.');
    $files[$id.'.vtt'] = $caption;
}
$copies = [];
foreach ($files as $file => $src) $copies[$dest.'/mochi/videos/'.$file] = $src;
foreach (['mochi/families.css', 'mochi/parents.css', 'mochi/solo.css', 'mochi/solo.js', 'mochi/videos.js',
          'template/css/app.css', 'assets/css/vnv-panel.css'] as $file) {
    $copies[$dest.'/'.$file] = $root.'/public/'.$file;
}
$copies[$dest.'/mochi/mochi-icon.png'] = $media.'/mochi-icon.png';
$copies[$dest.'/index.php'] = __DIR__.'/entry.php';
foreach ($copies as $src) {
    if (!is_file($src) || !filesize($src)) throw new RuntimeException('Missing file: '.basename($src));
}
$db = new PDO('sqlite:'.$base.'/private/education.sqlite');
$db->exec('PRAGMA foreign_keys=ON');
$db->exec(file_get_contents(__DIR__.'/family-v2.sql'));
if ($db->query('PRAGMA integrity_check')->fetchColumn() !== 'ok') throw new RuntimeException('Database check failed.');
foreach ($copies as $to => $src) {
    $dir = dirname($to);
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) throw new RuntimeException('Cannot create media directory.');
    $tmp = tempnam($dir, 'mochi-');
    if (!$tmp || !copy($src, $tmp) || hash_file('sha256',$src) !== hash_file('sha256',$tmp)
        || !chmod($tmp, 0644) || !rename($tmp, $to)) throw new RuntimeException('Copy failed: '.basename($to));
}
$tmp = tempnam($site, 'mochi-');
$updated = str_replace($old, $new, $original);
if (!$tmp || file_put_contents($tmp, $updated, LOCK_EX) !== strlen($updated)
    || !chmod($tmp, fileperms($rule) & 0777) || file_get_contents($rule) !== $original
    || !rename($tmp, $rule)) throw new RuntimeException('Could not publish signup route.');
echo "Mochi family routes and media installed. Database integrity OK.\n";
