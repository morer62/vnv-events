<?php

use App\Services\CateringLandingProductService;
use App\Utils\Router;
use App\Utils\TemplateResponse;

$router = new Router();
$router->get(function () {
    $catalog = CateringLandingProductService::catalog();
    $title = 'Large Event Catering in South Florida';
    $canonical = 'https://vnvevents.com/large-event-catering-south-florida/';
    return TemplateResponse::render(dirname(__DIR__) . '/catering-stations-south-florida/index.twig', [
        ...CateringLandingProductService::comparisonContext(),
        'large_event' => true,
        'gourmet_catalog' => $catalog,
        'corporate_overview' => CateringLandingProductService::corporateOverview(),
        'comparison_schema' => CateringLandingProductService::comparisonSchema($catalog, $title, $canonical),
        'seo' => [
            'title' => $title . ' | VNV Events',
            'description' => 'Planning for 100 or more guests? Compare live food stations and plan timing, staffing and layout for a company lunch, banquet or wedding in South Florida.',
            'canonical' => $canonical,
            'og_type' => 'website',
            'og_image' => 'https://vnvevents.com/assets/images/service_photos/pasta_station_1.webp',
            'og_image_alt' => 'Live pasta catering by VNV Events',
        ],
    ]);
});
$router->run();
