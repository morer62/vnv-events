<?php
declare(strict_types=1);

// Raster export of the existing navy/gold Waterfront WM monogram for native launchers.
if (PHP_SAPI !== 'cli') exit;
$serif = $argv[1] ?? '';
$sans = $argv[2] ?? '';
if (!is_file($serif) || !is_file($sans)) {
    fwrite(STDERR, "Usage: php bin/render-mobile-brand.php <serif.ttf> <sans.ttf>\n");
    exit(1);
}

function centerText(GdImage $image, float $size, int $y, int $color, string $font, string $text): void
{
    $bbox = imageftbbox($size, 0, $font, $text);
    $x = (int) ((imagesx($image) - ($bbox[2] - $bbox[0])) / 2 - $bbox[0]);
    imagefttext($image, $size, 0, $x, $y, $color, $font, $text);
}
foreach (['icon', 'adaptive', 'splash'] as $type) {
    $canvas = imagecreatetruecolor(1024, 1024);
    imageantialias($canvas, true);
    $navy = imagecolorallocate($canvas, 20, 47, 58);
    $cream = imagecolorallocate($canvas, 247, 244, 236);
    $gold = imagecolorallocate($canvas, 214, 196, 162);
    if ($type !== 'icon') {
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefilledrectangle($canvas, 0, 0, 1023, 1023, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
        imagealphablending($canvas, true);
    } else {
        imagefill($canvas, 0, 0, $navy);
    }
    $d = $type === 'adaptive' ? 636 : 854;
    imagefilledellipse($canvas, 512, 512, $d + 4, $d + 4, $gold);
    imagefilledellipse($canvas, 512, 512, $d - 2, $d - 2, $navy);
    centerText($canvas, $d * .22, 567, $cream, $serif, 'WM');
    centerText($canvas, $d * .036, 655, $gold, $sans, 'M O M   C L U B');
    $dir = dirname(__DIR__) . '/mobile/assets';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) exit(1);
    if (!imagepng($canvas, $dir . '/' . $type . '.png')) exit(1);
}
