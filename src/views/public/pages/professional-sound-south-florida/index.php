<?php

use App\Repositories\StoreProductsRepository;
use App\Repositories\StoreProductVariationsRepository;
use App\Services\VnvCommercialCatalog;
use App\Utils\SiteContext;
use App\Utils\TemplateResponse;

$siteKey = SiteContext::siteKey();
if ($siteKey !== SiteContext::DEFAULT_SITE_KEY) {
    http_response_code(404);
    return;
}

$title = 'Professional Sound & Audio Engineer for Events | South Florida | VNV Events';
$description = 'A sound engineer who plans your room, mics and speakers before the day and runs them on the day. Weddings, corporate events and celebrations.';
$baseUrl = SiteContext::DEFAULT_PUBLIC_BASE_URL;
$canonical = $baseUrl . '/professional-sound-south-florida/';
$category = VnvCommercialCatalog::subdivision('professional-audio');
$heroImage = 'assets/images/' . $category['card'][0];

$levels = [
    'sound-coordinator' => [
        'name' => 'Sound Coordinator',
        'summary' => 'Runs the sound on the day',
        'features' => [
            'Sound system for your guest count',
            'Wireless mics for speeches',
            'Setup, sound check and breakdown',
            'Engineer on site, start to finish',
        ],
    ],
    'sound-planner' => [
        'name' => 'Sound Planner',
        'summary' => 'Plans it before and runs it on the day',
        'features' => [
            'Everything in Sound Coordinator',
            'Planning meeting with you',
            'Venue walkthrough and room review',
            'Mic, speaker and stage plan',
            'Coordination with your DJ, band and video team',
        ],
    ],
];

$products = new StoreProductsRepository();
$variations = new StoreProductVariationsRepository();
$ownerId = SiteContext::businessOwnerId();
foreach ($levels as $slug => $level) {
    $product = $products->getPublicBySlug($slug, $ownerId, $siteKey);
    $levels[$slug]['product_url'] = $product ? 'product/' . $slug : $category['url'];
    $levels[$slug]['prices'] = [];
    if ($product) {
        foreach ($variations->getActiveByProduct((int) $product->id) as $variation) {
            $levels[$slug]['prices'][] = [
                'label' => $variation->name,
                'price' => VnvCommercialCatalog::money($variations->getEffectivePrice($variation)),
            ];
        }
    }
}

$faqs = [
    ['Do I need a sound engineer if I have a DJ?', 'For music only, your DJ covers it. For speeches, live music or video, you need an engineer.'],
    ['Is the equipment included?', 'Yes. Speakers, mixer and wireless mics sized to your guest count.'],
    ["What's the difference between Coordinator and Planner?", 'The Coordinator runs the day. The Planner also plans the room before.'],
    ['Can you work with my band or AV team?', 'Yes. The Sound Planner coordinates with every music and video vendor.'],
    ['Which areas do you serve?', 'Broward, Miami-Dade and Palm Beach.'],
];

echo TemplateResponse::render(__DIR__ . '/index.twig', [
    'hero_image' => $heroImage,
    'hero_alt' => $category['card'][1],
    'levels' => $levels,
    'faqs' => $faqs,
    'skip_base_inter_font' => true,
    'seo' => [
        'title' => $title,
        'description' => $description,
        'canonical' => $canonical,
        'og_image' => $baseUrl . '/' . $heroImage,
        'og_image_alt' => $category['card'][1],
    ],
    'schemaJson' => [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Service',
                '@id' => $canonical . '#service',
                'name' => 'Professional Sound',
                'serviceType' => 'Sound engineering and audio production for events',
                'url' => $canonical,
                'description' => $description,
                'provider' => ['@type' => 'Organization', 'name' => 'VNV Events', 'url' => $baseUrl . '/'],
                'areaServed' => array_map(
                    static fn (string $county): array => ['@type' => 'AdministrativeArea', 'name' => $county],
                    ['Broward County', 'Miami-Dade County', 'Palm Beach County'],
                ),
            ],
            [
                '@type' => 'FAQPage',
                '@id' => $canonical . '#faq',
                'mainEntity' => array_map(static fn (array $faq): array => [
                    '@type' => 'Question',
                    'name' => $faq[0],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq[1]],
                ], $faqs),
            ],
        ],
    ],
]);
