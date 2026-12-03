<?php

use App\Services\VnvCommercialCatalog;
use App\Utils\SiteContext;
use App\Utils\TemplateResponse;

if (SiteContext::siteKey() !== SiteContext::DEFAULT_SITE_KEY) {
    http_response_code(404);
    return;
}

$division = VnvCommercialCatalog::divisionLanding($divisionKey);
echo TemplateResponse::render(__DIR__ . '/vnv-service-division.twig', [
    'division' => $division,
    'seo' => [
        'title' => $division['name'] . ' for South Florida Events | VNV Events',
        'description' => $division['summary'] . ' Explore options and check availability for your event in South Florida.',
        'canonical' => SiteContext::DEFAULT_PUBLIC_BASE_URL . '/' . $division['url'],
    ],
]);
