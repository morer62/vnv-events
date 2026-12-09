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

$pagePath = 'set-space-design-south-florida/';
$baseUrl = rtrim(SiteContext::publicBaseUrl(), '/');
$productSlugs = [
    'luxury' => 'luxury-event-backdrops-champagne-wall-grass-wall-floral-walls',
    'printed' => 'custom-foam-board-or-fabric-backdrops',
    'drapes' => 'event-drapes-curtains',
    'ceiling' => 'fabric-ceiling-draping-price-per-linear-foot',
];
$productPrices = [];
$productImages = [];

try {
    $products = new StoreProductsRepository();
    foreach ($productSlugs as $key => $slug) {
        $product = $products->getPublicBySlug($slug, SiteContext::businessOwnerId(), SiteContext::siteKey());
        if ($product === null) {
            continue;
        }
        $productImages[$key] = (string)($product->main_image ?? '');
        if (VnvCommercialCatalog::isQuotedPerProject($slug)) {
            continue;
        }

        $amount = $products->getEffectivePrice($product);
        if ($amount > 0) {
            $productPrices[$key] = VnvCommercialCatalog::money($amount);
        }
    }
} catch (Throwable $exception) {
    error_log('Set & Space Design catalog lookup failed: ' . $exception->getMessage());
}

$faq = [
    ['question' => "What's the difference between a photo set and a backdrop?", 'answer' => 'A backdrop is one wall. A photo set is a full spot: wall, props, signage and styling designed together.'],
    ['question' => 'Can you match my brand colors?', 'answer' => 'Yes. Printed backdrops and photo sets are designed with your colors and logo.'],
    ['question' => 'What sizes do your walls come in?', 'answer' => 'From 8x4 ft to 8x10 ft. Larger sets are quoted per project.'],
    ['question' => 'Is delivery and setup included?', 'answer' => 'Not always. We confirm installation availability and any delivery or setup fee with your quote.'],
    ['question' => 'Can I combine it with florals?', 'answer' => 'Yes. Pair it with Décor & Floral Design.', 'link' => 'vnv-deco-flowers/'],
];

echo TemplateResponse::render(__DIR__ . '/index.twig', [
    'product_slugs' => $productSlugs,
    'product_prices' => $productPrices,
    'product_images' => $productImages,
    'faq' => $faq,
    'skip_base_inter_font' => true,
    'seo' => [
        'title' => 'Set & Space Design | Photo Sets & Backdrops in South Florida | VNV Events',
        'description' => 'Custom photo sets, luxury walls, printed backdrops and draping for weddings, parties and brand events in Broward, Miami-Dade and Palm Beach.',
        'canonical' => $baseUrl . '/' . $pagePath,
        'og_image' => $baseUrl . '/assets/images/deco5.jpg',
    ],
    'schemaJson' => [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Service',
                'name' => 'Set & Space Design',
                'serviceType' => 'Photo sets, backdrops and draping',
                'description' => 'Photo sets, backdrops and draping built around your theme, your brand and your venue.',
                'url' => $baseUrl . '/' . $pagePath,
                'provider' => ['@type' => 'Organization', 'name' => 'VNV Events', 'url' => $baseUrl . '/'],
                'areaServed' => array_map(static fn (string $name): array => ['@type' => 'AdministrativeArea', 'name' => $name], ['Broward County, Florida', 'Miami-Dade County, Florida', 'Palm Beach County, Florida']),
            ],
            [
                '@type' => 'FAQPage',
                'mainEntity' => array_map(static fn (array $item): array => [
                    '@type' => 'Question',
                    'name' => $item['question'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['answer']],
                ], $faq),
            ],
        ],
    ],
]);
