<?php
declare(strict_types=1);

use App\Repositories\StoreProductsRepository;
use App\Services\VnvCommercialCatalog;
use App\Utils\SiteContext;
use App\Utils\TemplateResponse;

if (SiteContext::siteKey() !== SiteContext::DEFAULT_SITE_KEY) {
    http_response_code(404);
    return;
}

$baseUrl = rtrim(SiteContext::publicBaseUrl(), '/');
$price = null;
try {
    $products = new StoreProductsRepository();
    $product = $products->getPublicBySlug('immersive-photo-rooms', SiteContext::businessOwnerId(), SiteContext::siteKey());
    if ($product !== null) {
        $amount = $products->getEffectivePrice($product);
        if ($amount > 0) {
            $price = VnvCommercialCatalog::money($amount);
        }
    }
} catch (Throwable $exception) {
    error_log('Immersive Event Experiences catalog lookup failed: ' . $exception->getMessage());
}

$faq = [
    ['question' => "What's the difference between a room and a photo wall?", 'answer' => 'A wall is one backdrop. A room surrounds your guests on several sides.'],
    ['question' => 'How much space do I need?', 'answer' => 'It depends on the experience. We measure your venue and confirm before we build.'],
    ['question' => 'Can it carry my brand?', 'answer' => 'Yes. Colors, logo and product can be part of the design.'],
    ['question' => 'Do you set it up and take it down?', 'answer' => 'Yes. Our team installs before guests arrive and removes it after.'],
    ['question' => 'Which areas do you serve?', 'answer' => 'Broward, Miami-Dade and Palm Beach.'],
];

echo TemplateResponse::render(__DIR__ . '/index.twig', [
    'photo_room_price' => $price,
    'faq' => $faq,
    'skip_base_inter_font' => true,
    'seo' => [
        'title' => 'Immersive Event Experiences | Photo Rooms in South Florida | VNV Events',
        'description' => 'Walk-in photo rooms for private parties and corporate events in South Florida. Designed, built, installed and removed by VNV Events.',
        'canonical' => $baseUrl . '/immersive-event-experiences/',
        'og_image' => $baseUrl . '/assets/images/commercial-2027/immersive-mirror-room-2026.webp',
    ],
    'schemaJson' => [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(static fn (array $item): array => [
            '@type' => 'Question',
            'name' => $item['question'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['answer']],
        ], $faq),
    ],
]);
