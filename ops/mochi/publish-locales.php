<?php
declare(strict_types=1);

// Route public home aliases to the educational landing on the dedicated Mochi domain.
$base=dirname(__DIR__,3);
if (PHP_SAPI!=='cli' || $base!=='/home/ophyra/mochi-education') exit(1);
$site=dirname($base).'/public_html/mochi.vnvevents.com';
$rules=$site.'/.htaccess';
$entry=$site.'/public/learn/index.php';
$before=file_get_contents($rules);
$old='RewriteRule ^$ public/learn/index.php [L,QSA]';
$canonical='RewriteRule ^(?:es|en)?$ public/learn/index.php [L,QSA]';
$aliases=[
    'RewriteRule ^(?:learn/)?home/?$ / [R=302,L]',
    'RewriteRule ^(es|en)/$ /$1 [R=302,L]',
];
if ($before===false || !is_file($entry) || substr_count($before,$old)+substr_count($before,$canonical)!==1) {
    throw new RuntimeException('Unexpected Mochi routing.');
}
$updated=str_replace($old,$canonical,$before);
$missing=array_filter($aliases,static fn($rule)=>!str_contains($updated,$rule));
if ($missing) {
    $newline=str_contains($updated,"\r\n")?"\r\n":"\n";
    $updated=str_replace($canonical,implode($newline,$missing).$newline.$canonical,$updated);
}
if ($before===$updated && file_get_contents(__DIR__.'/entry.php')===file_get_contents($entry)) {
    echo "Mochi public routes already installed.\n";
    exit;
}
$backup=$base.'/backups/locales-'.bin2hex(random_bytes(6));
if (!mkdir($backup,0700) || !copy($entry,$backup.'/entry.php') || !copy($rules,$backup.'/htaccess')) {
    throw new RuntimeException('Unable to back up the public entry.');
}
foreach ([$entry=>file_get_contents(__DIR__.'/entry.php'),$rules=>$updated] as $path=>$content) {
    $original=file_get_contents($backup.($path===$entry?'/entry.php':'/htaccess'));
    $tmp=tempnam(dirname($path),'mochi-');
    if (!$content || !$tmp || file_put_contents($tmp,$content,LOCK_EX)!==strlen($content)
        || !chmod($tmp,fileperms($path)&0777) || file_get_contents($path)!==$original || !rename($tmp,$path)) {
        throw new RuntimeException('Unable to install '.basename($path));
    }
}
echo "Mochi public routes installed.\n";
