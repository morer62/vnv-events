<?php

use App\Services\CateringLandingProductService;
use App\Utils\Router;
use App\Utils\TemplateResponse;

$slug = basename(__DIR__);
$offer = (require dirname(__DIR__, 5) . '/config/vnv-commercial-offers.php')[$slug];
$page = [
    'slug' => $slug,
    'meta_keywords' => 'live burger catering, artisan burger station, South Florida, Miami-Dade, Broward, Palm Beach',
    'eyebrow' => 'Live catering in South Florida',
    'h1' => $offer['title'],
    'hero_copy' => $offer['description'],
    'hero_image' => $offer['image'],
    'secondary_image' => $offer['image'],
    'image_alt' => $offer['image_alt'],
    'image_credit' => 'AI concept of the poolside setup',
    'section_title' => 'You choose the protein. Guests build their burgers.',
    'section_copy' => 'We bring the grill and cook on site. Guests choose their cheese, toppings and sauces at the station.',
    'included' => $offer['included'],
    'inclusion_note' => 'A second protein option and crispy bacon are available separately for $2 each per guest.',
    'best_for' => ['Corporate events', 'Private celebrations', 'Pool parties', 'Birthdays'],
    'choices' => $offer['choices'],
    'faqs' => [
        ['question' => 'Can we serve both beef and chicken?', 'answer' => 'Yes. Adding the second protein costs $2 per guest and lets each guest choose one beef or chicken burger.'],
        ['question' => 'Do we need to provide the grill or serving supplies?', 'answer' => 'Our team brings the equipped and decorated station, disposable plates, utensils and napkins.'],
        ['question' => 'Where do you cater?', 'answer' => 'We serve Miami-Dade, Broward and Palm Beach counties.'],
    ],
    'cta_title' => 'Bring the grill to your event',
    'cta_copy' => 'Send us your date, location, guest count and protein choice.',
];

$router = new Router();
$router->get(fn() => TemplateResponse::render(
    __DIR__ . '/index.twig',
    CateringLandingProductService::viewData($page)
));
$router->run();
