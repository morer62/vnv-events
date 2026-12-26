<?php
declare(strict_types=1);
header('X-Content-Type-Options: nosniff');
$asset = match ($_GET['file'] ?? '') {
    'style' => ['club.css', 'text/css'],
    'script' => ['club.js', 'text/javascript'],
    'panel' => ['panel.css', 'text/css'],
    'journal' => ['wf-journal.css', 'text/css'],
    'profiles' => ['wf-profiles.css', 'text/css'],
    'leaflet' => ['vendor/leaflet/leaflet.js', 'text/javascript'],
    'leaflet-style' => ['vendor/leaflet/leaflet.css', 'text/css'],
    'community-map' => ['wf-community.js', 'text/javascript'],
    'community-style' => ['wf-community.css', 'text/css'],
    'application' => ['wf-application.css', 'text/css'],
    'application-script' => ['wf-application.js', 'text/javascript'],
    'calendar' => ['wf-calendar.css', 'text/css'],
    'experience-media' => ['wf-media.css', 'text/css'],
    'journal-script' => ['wf-journal.js', 'text/javascript'],
    'billing' => ['wf-billing.css', 'text/css'],
    'billing-script' => ['wf-billing.js', 'text/javascript'],
    'messages' => ['../../public/assets/css/ophyra-chat.css', 'text/css'],
    'messages-script' => ['messages.js', 'text/javascript'],
    'vnv-theme' => ['../../public/template/css/app.css', 'text/css'],
    'vnv-panel' => ['../../public/assets/css/vnv-panel.css', 'text/css'],
    'home-terrace' => ['member-home-terrace-v1.webp', 'image/webp'],
    'home-morning-terrace' => ['../../public/waterfront/media/morning-terrace.webp', 'image/webp'],
    'home-mimosa-cruise' => ['../../public/waterfront/media/mimosa-cruise.webp', 'image/webp'],
    'home-mother-daughter-spa' => ['../../public/waterfront/media/mother-daughter-spa.webp', 'image/webp'],
    default => null,
};
if ($asset === null || !is_file(__DIR__ . '/' . $asset[0])) {
    http_response_code(404);
    exit;
}
header('Content-Type: ' . $asset[1] . (str_starts_with($asset[1], 'text/') ? '; charset=UTF-8' : ''));
header('Cache-Control: public, max-age=300');
readfile(__DIR__ . '/' . $asset[0]);
