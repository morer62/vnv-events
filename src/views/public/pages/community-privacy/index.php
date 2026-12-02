<?php
use App\Utils\SiteContext;
use App\Utils\TemplateResponse;

if (SiteContext::siteKey() !== 'vnvevents') {
    http_response_code(404);
    return;
}
header('X-Robots-Tag: noindex,nofollow');
echo TemplateResponse::render(__DIR__ . '/index.twig', [
    'vnv_url' => SiteContext::publicBaseUrl(),
    'club_url' => App\Services\WaterfrontClub::url(),
]);
