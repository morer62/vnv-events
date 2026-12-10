<?php

namespace App\Utils;

use Twig\Environment;
use Twig\Loader\FilesystemLoader;

final class EventMusicQueueResponse
{
    public static function render(string $template, array $data, mixed $knownVersion, ?array $musicNotices = null): string
    {
        $twig = static fn (): string => (new Environment(new FilesystemLoader(dirname($template))))
            ->render(basename($template), $data);

        if (!is_string($knownVersion)) {
            return $twig();
        }

        $version = hash('sha256', serialize($data));
        header('Content-Type: application/json; charset=utf-8');
        return json_encode([
            'version'=>$version,
            'html'=>$knownVersion === $version ? null : $twig(),
            'musicNotices'=>$musicNotices,
            'latestDjRequest'=>$musicNotices === null ? null : ($musicNotices['SONG_REQUEST']['id'] ?? 0),
        ], JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    }
}
