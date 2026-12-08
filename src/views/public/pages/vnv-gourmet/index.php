<?php

use App\Utils\Router;
use App\Utils\TemplateResponse;
use App\Services\CateringLandingProductService;
use App\Services\VnvCommercialCatalog;

$router = new Router();

$router->get(function () {
    $division = VnvCommercialCatalog::divisionLanding('gourmet-hospitality');
    $featuredPaths = [
        'vnv-gourmet/',
        'catering-stations-south-florida/',
        'corporate-boxed-meals-south-florida/',
        'gourmet-to-go',
        'bar-bartending-services-south-florida/',
        'event-staffing/',
    ];
    $pathDescriptions = [
        'vnv-gourmet/' => 'Full menus for weddings, parties and corporate events.',
        'catering-stations-south-florida/' => 'Pasta, appetizers, crepes and tacos, served live.',
        'corporate-boxed-meals-south-florida/' => 'One box per person for meetings and office events.',
        'gourmet-to-go' => 'Boxes and buffets to pick up or have delivered.',
        'bar-bartending-services-south-florida/' => 'Bartenders and bar setup for your guests.',
        'event-staffing/' => 'Servers and staff for setup, service and breakdown.',
    ];
    $cardsByUrl = array_column($division['cards'] ?? [], null, 'url');
    $gourmetPaths = [];
    foreach ($featuredPaths as $url) {
        if (isset($cardsByUrl[$url])) {
            $gourmetPaths[] = array_replace($cardsByUrl[$url], ['description' => $pathDescriptions[$url]]);
        }
    }
    return TemplateResponse::render(__DIR__ . "/index.twig", [
        'gourmet_catalog' => CateringLandingProductService::catalog(),
        'gourmet_paths' => $gourmetPaths,
        'seo' => [
            'title' => 'VNV Gourmet | Luxury Event Catering in South Florida',
            'description' => 'Premium event catering in South Florida with chef-led stations, appetizers, desserts and full VNV Gourmet service.',
            'canonical' => 'https://vnvevents.com/vnv-gourmet/',
            'og_type' => 'website',
            'og_image' => 'https://vnvevents.com/assets/images/vnv-gourmet-hero-small-fast.webp',
            'og_image_alt' => 'VNV Gourmet event catering in South Florida',
        ],
    ]);
});

try {
    $router->run();
} catch (Exception $e) {
    echo $e->getMessage();
}
