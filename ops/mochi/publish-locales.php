<?php
declare(strict_types=1);

// Only the dedicated Mochi domain's public entry point accepts these two locale routes.
$base=dirname(__DIR__,3);
if (PHP_SAPI!=='cli' || $base!=='/home/ophyra/mochi-education') exit(1);
$site=dirname($base).'/public_html/mochi.vnvevents.com';
$rules=$site.'/.htaccess';
$entry=$site.'/public/learn/index.php';
$before=file_get_contents($rules);
$old='RewriteRule ^$ public/learn/index.php [L,QSA]';
$new='RewriteRule ^(?:es|en)?$ public/learn/index.php [L,QSA]';
if ($before===false || substr_count($before,$old)!==1 || !is_file($entry)) {
    throw new RuntimeException('Unexpected Mochi routing.');
}
$backup=$base.'/backups/locales-'.bin2hex(random_bytes(6));
if (!mkdir($backup,0700) || !copy($entry,$backup.'/entry.php') || !copy($rules,$backup.'/htaccess')) {
    throw new RuntimeException('Unable to back up the public entry.');
}
foreach ([$entry=>file_get_contents(__DIR__.'/entry.php'),$rules=>str_replace($old,$new,$before)] as $path=>$content) {
    $original=file_get_contents($backup.($path===$entry?'/entry.php':'/htaccess'));
    $tmp=tempnam(dirname($path),'mochi-');
    if (!$content || !$tmp || file_put_contents($tmp,$content,LOCK_EX)!==strlen($content)
        || !chmod($tmp,fileperms($path)&0777) || file_get_contents($path)!==$original || !rename($tmp,$path)) {
        throw new RuntimeException('Unable to install '.basename($path));
    }
}
echo "Mochi public routes installed.\n";
