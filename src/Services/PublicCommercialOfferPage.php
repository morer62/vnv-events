<?php

namespace App\Services;

use App\Repositories\StoreProductsRepository;
use App\Repositories\StoreProductVariationsRepository;
use App\Utils\SiteContext;
use App\Utils\TemplateResponse;

final class PublicCommercialOfferPage
{
    public static function render(string $slug): string
    {
        if (SiteContext::siteKey() !== SiteContext::DEFAULT_SITE_KEY) {
            http_response_code(404);
            return '';
        }

        $offers = require dirname(__DIR__, 2) . '/config/vnv-commercial-offers.php';
        $offer = $offers[$slug] ?? null;
        if ($offer === null) {
            http_response_code(404);
            return '';
        }

        $richPages = require dirname(__DIR__, 2) . '/config/vnv-gourmet-rich-landings.php';
        $rich = $richPages[$slug] ?? null;

        $product = null;
        $price = null;
        $variations = [];
        try {
            $products = new StoreProductsRepository();
            $product = $products->getPublicBySlug($offer['product'], SiteContext::businessOwnerId(), SiteContext::siteKey());
            if ($product) {
                if ($rich !== null) {
                    $variations = (new StoreProductVariationsRepository())->getActiveByProduct((int)$product->id);
                }
                if ($rich === null) {
                    $minimum = $products->getEffectivePrice($product);
                    if ($minimum > 0) {
                        $price = 'From $' . rtrim(rtrim(number_format($minimum, 2, '.', ','), '0'), '.') . ' per person';
                    }
                }
            }
        } catch (\Throwable $exception) {
            error_log('VNV commercial catalog lookup failed for ' . $slug);
        }

        $storeData = $rich === null ? null : VnvRichLandingProductData::resolve($product, $rich['base_variation'], $variations);

        $seo = [
            'title' => $rich['title'] ?? $offer['meta_title'],
            'description' => $rich['meta'] ?? $offer['description'],
            'canonical' => SiteContext::publicBaseUrl() . '/' . $slug . '/',
        ];
        if (isset($offer['image'])) {
            $seo['og_image'] = SiteContext::publicBaseUrl() . '/' . $offer['image'];
            $seo['og_image_alt'] = $offer['image_alt'];
        }

        $template = $rich === null
            ? dirname(__DIR__) . DIRECTORY_SEPARATOR . implode(DIRECTORY_SEPARATOR, ['views', 'public', 'pages', $slug, 'index.twig'])
            : dirname(__DIR__) . DIRECTORY_SEPARATOR . implode(DIRECTORY_SEPARATOR, ['views', 'templates', 'pages', 'vnv-rich-service-landing.twig']);
        return TemplateResponse::render($template, [
            'offer' => $offer,
            'catalog_product' => $product,
            'offer_price' => $rich === null ? ($offer['price'] ?? $price) : null,
            'rich' => $rich,
            'store_data' => $storeData,
            'seo' => $seo,
            'schemaJson' => $rich === null ? null : self::schema($slug, $offer, $rich, $storeData),
        ]);
    }

    private static function schema(string $slug, array $offer, array $rich, array $storeData): array
    {
        $base = rtrim(SiteContext::publicBaseUrl(), '/');
        $url = $base . '/' . $slug . '/';
        $service = [
            '@type' => 'Service',
            'name' => trim($rich['h1_before'] . $rich['h1_em'] . $rich['h1_after']),
            'description' => $rich['meta'],
            'url' => $url,
            'provider' => ['@type' => 'Organization', 'name' => 'VNV Events', 'url' => $base . '/'],
            'areaServed' => [
                ['@type' => 'AdministrativeArea', 'name' => 'Broward County, Florida'],
                ['@type' => 'AdministrativeArea', 'name' => 'Miami-Dade County, Florida'],
                ['@type' => 'AdministrativeArea', 'name' => 'Palm Beach County, Florida'],
            ],
        ];
        if ($storeData['price'] !== null) {
            $offerSchema = [
                '@type' => 'Offer',
                'price' => number_format($storeData['price'], 2, '.', ''),
                'priceCurrency' => 'USD',
                'url' => $base . '/product/' . $offer['product'],
            ];
            if ($storeData['minimum_guests'] !== null) {
                $offerSchema['eligibleQuantity'] = [
                    '@type' => 'QuantitativeValue',
                    'minValue' => $storeData['minimum_guests'],
                    'unitText' => 'guest',
                ];
            }
            $service['offers'] = $offerSchema;
        }
        $faq = [];
        foreach ($rich['faqs'] as [$question, $answer]) {
            $faq[] = ['@type' => 'Question', 'name' => $question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer]];
        }
        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                $service,
                ['@type' => 'BreadcrumbList', 'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Gourmet & Hospitality', 'item' => $base . '/services/gourmet-hospitality/'],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Live Food Stations', 'item' => $base . '/catering-stations-south-florida/'],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $offer['title'], 'item' => $url],
                ]],
                ['@type' => 'FAQPage', 'mainEntity' => $faq],
            ],
        ];
    }
}
