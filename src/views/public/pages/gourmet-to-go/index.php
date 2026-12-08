<?php

use App\Services\GourmetStorefrontService;
use App\Utils\AvomealContext;
use App\Utils\SiteContext;
use App\Utils\TemplateResponse;

$requestPath = (string)(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '');
if ($requestPath !== '/' && str_ends_with($requestPath, '/')) {
    header('Location: ' . rtrim($requestPath, '/'), true, 301);
    exit;
}

$data = (new GourmetStorefrontService())->build(AvomealContext::ownerId(), SiteContext::siteKey());
$absoluteHero = trim((string)($data['hero_image'] ?? ''));
if ($absoluteHero !== '' && !preg_match('#^https?://#i', $absoluteHero)) {
    $absoluteHero = 'https://vnvevents.com/' . ltrim($absoluteHero, '/');
}
$faq = [
    ['question' => 'How much is delivery?', 'answer' => 'It depends on your address. We quote it with your order. Pickup is free.'],
    ['question' => 'How far ahead should I order?', 'answer' => '24 hours for boxes, 48 hours for buffet drop-off.'],
    ['question' => 'How many boxes do I need?', 'answer' => 'Each box says how many it serves. More guests, add another box.'],
    ['question' => 'Does the buffet come with staff?', 'answer' => "No, that's why it costs less. Need staff? Book a Live Food Station."],
    ['question' => 'Can I customize the menu?', 'answer' => 'Each box has four picks. For a fully custom menu, see Catering Menus.', 'link_label' => 'Catering Menus.', 'link_path' => 'vnv-gourmet', 'link_fragment' => 'menu-services'],
    ['question' => 'Feeding a team at the office?', 'answer' => 'See Corporate Boxed Meals.', 'link_label' => 'Corporate Boxed Meals.', 'link_path' => 'corporate-boxed-meals-south-florida/'],
];

echo TemplateResponse::render(dirname(__DIR__) . '/vnv-events-to-go/index.twig', [
    'categories' => $data['categories'],
    'gourmet_settings' => $data['settings'],
    'delivery_zones' => $data['zones'],
    'delivery_windows' => $data['windows'],
    'lowest_box_price' => $data['lowest_box_price'],
    'lowest_tray_price' => $data['lowest_tray_price'],
    'store_hero_image' => $data['hero_image'],
    'store_hero_image_absolute' => $absoluteHero,
    'faq' => $faq,
    'service_area_label' => 'Broward, Miami-Dade and south Palm Beach (Boca Raton, Delray Beach, Boynton Beach)',
    'seasonal_products' => $data['seasonal_products'],
    'schemaJson' => [
        '@context' => 'https://schema.org',
        '@graph' => [
            ['@type' => 'FoodEstablishment', 'name' => 'VNV Gourmet To Go', 'url' => 'https://vnvevents.com/gourmet-to-go', 'telephone' => '+1-305-204-5427', 'address' => ['@type' => 'PostalAddress', 'streetAddress' => $data['settings']['pickup_address_1'] ?? '10258 NW 47th St', 'addressLocality' => $data['settings']['pickup_city'] ?? 'Sunrise', 'addressRegion' => 'FL', 'postalCode' => $data['settings']['pickup_zip'] ?? '33351', 'addressCountry' => 'US']],
            ['@type' => 'FAQPage', 'mainEntity' => array_map(static fn (array $item): array => [
                '@type' => 'Question',
                'name' => $item['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['answer']],
            ], $faq)],
        ],
    ],
]);
