<?php

use App\Services\VnvCommercialCatalog;
use App\Utils\Router;
use App\Utils\SiteContext;
use App\Utils\TemplateResponse;

$router = new Router();
$router->get(function () {
    if (SiteContext::siteKey() !== SiteContext::DEFAULT_SITE_KEY) {
        return TemplateResponse::render(__DIR__ . '/legacy.twig');
    }

    $cards = VnvCommercialCatalog::productCards();
    $featuredSlugs = [
        'gourmet-hospitality' => [
            'pasta-station',
            'artisan-burger-station',
            'corporate-boxed-meals',
            'appetizer-box',
            'drinks-bartender-40-per-hour-bar-setup-for-just-80-per-event',
            'professional-servers',
        ],
        'visual-experiences' => ['immersive-photo-rooms', 'led-screen-rental-high-definition-displays-for-your-event', 'custom-foam-board-or-fabric-backdrops', 'event-add-ons-dancing-on-the-clouds'],
        'entertainment-media' => ['dj-sound-services-for-events', 'photography-services', 'professional-videography-drone-services', 'streaming-services'],
        'event-production' => ['event-planner-packages', 'day-coordinator-packages', 'production-essential', 'brand-activation'],
    ];
    $featured = [];
    foreach ($featuredSlugs as $division => $slugs) {
        $featured[$division] = array_intersect_key($cards, array_flip($slugs));
    }

    return TemplateResponse::render(__DIR__ . '/index.twig', [
        'featured' => $featured,
        'seo' => [
            'title' => 'Event Services, Packages & Prices | VNV Events',
            'description' => 'Explore catering, décor, entertainment, media and event production. See current packages and request availability in South Florida.',
            'canonical' => 'https://vnvevents.com/store-categories/',
        ],
    ]);
});
$router->run();
