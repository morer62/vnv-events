<?php
declare(strict_types=1);

use App\Repositories\StoreProductsRepository;
use App\Repositories\StoreProductVariationsRepository;
use App\Services\VnvCommercialCatalog;
use App\Utils\SiteContext;
use App\Utils\TemplateResponse;

if (SiteContext::siteKey() !== SiteContext::DEFAULT_SITE_KEY) {
    http_response_code(404);
    return;
}

$pagePath = 'event-branding-printing-south-florida/';
$baseUrl = rtrim(SiteContext::publicBaseUrl(), '/');
$productSlugs = [
    'neon' => 'custom-neon-signs',
    'boards' => 'custom-welcome-boards-seating-charts',
    'floor' => 'custom-dance-floor-wraps',
];
$productPrices = [];
$productImages = [];

try {
    $products = new StoreProductsRepository();
    $variations = new StoreProductVariationsRepository();
    foreach ($productSlugs as $key => $slug) {
        $product = $products->getPublicBySlug($slug, SiteContext::businessOwnerId(), SiteContext::siteKey());
        if ($product === null) {
            continue;
        }
        $productImages[$key] = (string)($product->main_image ?? '');
        $basePrice = $products->getEffectivePrice($product);
        if ($basePrice > 0) {
            $productPrices[$key]['base'] = VnvCommercialCatalog::money($basePrice);
        }
        if ($key === 'boards') {
            continue;
        }
        foreach ($variations->getActiveByProduct((int)$product->id) as $option) {
            $name = strtolower(trim((string)($option->name ?? '')));
            $variant = match (true) {
                $key === 'neon' && preg_match('/^small\b/', $name) === 1 => 'small',
                $key === 'neon' && preg_match('/^medium\b/', $name) === 1 => 'medium',
                $key === 'neon' && preg_match('/^large\b/', $name) === 1 => 'large',
                $key === 'floor' && preg_match('/^8\s*x\s*8\b/', $name) === 1 => '8x8',
                $key === 'floor' && preg_match('/^10\s*x\s*10\b/', $name) === 1 => '10x10',
                default => null,
            };
            $promoPrice = (float)($option->promo_price ?? 0);
            $price = $promoPrice > 0 ? $promoPrice : (float)($option->price ?? 0);
            if ($variant !== null && $price > 0) {
                $productPrices[$key][$variant] = VnvCommercialCatalog::money($price);
            }
        }
    }
} catch (Throwable $exception) {
    error_log('Event Branding & Printing catalog lookup failed: ' . $exception->getMessage());
}

$faq = [
    ['question' => 'Can I keep the neon sign?', 'answer' => "Ask us when you order. We'll quote rental or purchase."],
    ['question' => 'Can you use my logo?', 'answer' => 'Yes. Send it as a PNG, SVG or PDF and we handle the rest.'],
    ['question' => 'How far ahead should I order?', 'answer' => '3 weeks for neon, 7 days for printed boards and charts.'],
    ['question' => 'Is the dance floor wrap safe to dance on?', 'answer' => "Yes. It's a non-slip floor vinyl, removed after the event."],
    ['question' => 'Do you deliver and install?', 'answer' => 'Delivery and installation are available; we confirm scope and any fee in your quote.'],
];

echo TemplateResponse::render(__DIR__ . '/index.twig', [
    'product_slugs' => $productSlugs,
    'product_prices' => $productPrices,
    'product_images' => $productImages,
    'faq' => $faq,
    'skip_base_inter_font' => true,
    'seo' => [
        'title' => 'Event Branding & Printing | Neon Signs, Welcome Boards & Floor Wraps | VNV Events',
        'description' => 'Custom neon signs, welcome boards, seating charts and dance floor wraps for weddings, parties and brand events in South Florida.',
        'canonical' => $baseUrl . '/' . $pagePath,
        'og_image' => $baseUrl . '/assets/images/planner5.jpg',
    ],
    'schemaJson' => [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Service',
                'name' => 'Event Branding & Printing',
                'serviceType' => 'Custom signs, welcome boards, seating charts and floor wraps',
                'description' => 'Custom neon signs, welcome boards, seating charts and dance floor wraps for events in South Florida.',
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
