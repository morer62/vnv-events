<?php

use App\Services\VnvCommercialCatalog;
use App\Utils\SiteContext;
use App\Utils\TemplateResponse;

if (SiteContext::siteKey() !== SiteContext::DEFAULT_SITE_KEY) {
    http_response_code(404);
    return;
}

$division = VnvCommercialCatalog::divisionLanding($divisionKey);
echo TemplateResponse::render($divisionTemplate ?? __DIR__ . '/vnv-service-division.twig', [
    'division' => $division,
    'skip_base_inter_font' => true,
    'vnv_show_recruitment_banner' => true,
    'seo' => [
        'title' => $division['name'] . ' for South Florida Events | VNV Events',
        'description' => $division['editorial']['meta_description'],
        'canonical' => SiteContext::DEFAULT_PUBLIC_BASE_URL . '/' . $division['url'],
        'og_image' => SiteContext::DEFAULT_PUBLIC_BASE_URL . '/' . $division['editorial']['hero_image'],
    ],
]);
