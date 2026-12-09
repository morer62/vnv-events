<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$retro = file_get_contents($root . '/src/views/public/pages/vnv-events-productions/retro-glam/index.twig');
$originals = file_get_contents($root . '/src/views/public/pages/vnv-events-productions/index.twig');

foreach ([
    'public/assets/video/production-films/v9/retro-glam.mp4',
    'public/assets/video/production-films/v9/retro-glam.webp',
    'public/assets/video/production-films/v9/retro-glam-en.vtt',
    'public/assets/video/waterfront-launch/v2/original-experiences.mp4',
    'public/assets/video/waterfront-launch/v2/original-experiences.webp',
    'public/assets/video/waterfront-launch/v2/original-experiences-en.vtt',
    'public/assets/video/waterfront-launch/v2/experiences-preview.mp4',
    'public/assets/video/waterfront-launch/v2/experiences-preview-mobile.mp4',
    'public/assets/video/waterfront-launch/v2/experiences-preview.webp',
] as $asset) {
    if (!is_file($root . '/' . $asset) || filesize($root . '/' . $asset) === 0) {
        throw new RuntimeException("Missing or empty media asset: $asset");
    }
}

foreach ([
    [$retro, "media: 'assets/video/production-films/v9/retro-glam'"],
    [$retro, 'assets/video/production-films/v9/retro-glam.webp'],
    [$retro, 'Illustrative licensed stock footage; not a VNV event.'],
    [$originals, "media: 'assets/video/waterfront-launch/v2/original-experiences'"],
    [$originals, "preview_media: 'assets/video/waterfront-launch/v2/experiences-preview'"],
    [$originals, 'assets/video/production-films/v9/retro-glam.webp'],
] as [$template, $needle]) {
    if (!str_contains($template, $needle)) {
        throw new RuntimeException("Missing media reference or disclosure: $needle");
    }
}

if (str_contains($retro, 'A vinyl record on a turntable')) {
    throw new RuntimeException('The old vinyl poster description is still on the Retro Glam page');
}

echo "Retro Glam media contract OK\n";
