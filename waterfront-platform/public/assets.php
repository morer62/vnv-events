<?php
declare(strict_types=1);
header('X-Content-Type-Options: nosniff');
$asset = match ($_GET['file'] ?? '') {
    'style' => ['club.css', 'text/css'],
    'script' => ['club.js', 'text/javascript'],
    default => null,
};
if ($asset === null) {
    http_response_code(404);
    exit;
}
header('Content-Type: ' . $asset[1] . '; charset=UTF-8');
header('Cache-Control: public, max-age=300');
readfile(__DIR__ . '/' . $asset[0]);
