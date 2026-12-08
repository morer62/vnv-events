<?php

use App\Utils\Router;
use App\Utils\TemplateResponse;
use App\Services\CateringLandingProductService;
use App\Services\VnvCommercialCatalog;

$router = new Router();

$router->get(function () {
    $division = VnvCommercialCatalog::divisionLanding('gourmet-hospitality');
    $featuredPaths = ['catering-stations-south-florida/', 'corporate-boxed-meals-south-florida/', 'gourmet-to-go'];
    $pathDescriptions = [
        'catering-stations-south-florida/' => 'Pasta, appetizers, crepes and tacos, served live.',
        'corporate-boxed-meals-south-florida/' => 'One box per person for meetings and office events.',
        'gourmet-to-go' => 'Boxes and buffets to pick up or have delivered.',
    ];
    return TemplateResponse::render(__DIR__ . "/index.twig", [
        'gourmet_catalog' => CateringLandingProductService::catalog(),
        'gourmet_paths' => array_map(
            static fn (array $card): array => array_replace($card, ['description' => $pathDescriptions[$card['url']]]),
            array_values(array_filter(
                $division['cards'] ?? [],
                static fn (array $card): bool => in_array($card['url'], $featuredPaths, true)
            ))
        ),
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
