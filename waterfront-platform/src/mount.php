<?php
declare(strict_types=1);

const WATERFRONT_MOUNT_URL = 'https://waterfront.vnvevents.com/club';

function waterfrontPortalLive(): bool
{
    $root = dirname(__DIR__);
    return is_file($root . '/var/portal-ready') && is_file($root . '/vendor/autoload.php');
}

function waterfrontAccessRedirect(string $view): never
{
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    $target = waterfrontPortalLive()
        ? WATERFRONT_MOUNT_URL . '/index.php?' . http_build_query(['view' => $view])
        : 'https://vnvevents.com/panel/waterfront';
    header('Location: ' . $target, true, 302);
    exit;
}

function waterfrontMountedRequest(bool $api = false): void
{
    try {
        $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
        $configured = storefrontUrl();
        $local = setting('WATERFRONT_ENV') === 'local';
        $expected = parse_url($configured, PHP_URL_HOST);
        $port = parse_url($configured, PHP_URL_PORT);
        if ($port !== null) $expected .= ':' . $port;
        if ($host === $expected && ($local ? $host !== 'waterfront.vnvevents.com' : $configured === WATERFRONT_MOUNT_URL)) return;
    } catch (Throwable) {
        // This mount must never fall back to the VNV application database/session.
    }
    http_response_code(503);
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    header('X-Content-Type-Options: nosniff');
    if ($api) {
        header('Content-Type: application/json; charset=UTF-8');
        exit('{"message":"The Waterfront portal is not available yet."}');
    }
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>Waterfront Member Access</title>'
        . '<h1>The new Waterfront portal is not available yet.</h1>'
        . '<p><a href="https://vnvevents.com/panel/waterfront">Existing member sign-in</a></p></html>';
    exit;
}
