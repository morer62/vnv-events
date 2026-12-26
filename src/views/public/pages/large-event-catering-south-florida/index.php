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
            'description' => 'South Florida catering for galas, weddings, private celebrations and corporate events. Plan your menu, service staff and event timeline with VNV Events.',
            'canonical' => $canonical,
            'og_type' => 'website',
            'og_image' => 'https://vnvevents.com/assets/images/commitment/reception.webp',
            'og_image_alt' => 'Reception tables set for dinner under chandeliers',
        ],
    ]);
});
$router->run();
