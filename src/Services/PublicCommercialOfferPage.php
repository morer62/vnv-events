<?php

namespace App\Services;

use App\Repositories\StoreProductsRepository;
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

        $product = null;
        $price = null;
        $menuCards = [];
        try {
            $products = new StoreProductsRepository();
            $product = $products->getPublicBySlug($offer['product'], SiteContext::businessOwnerId(), SiteContext::siteKey());
            if ($product) {
                $minimum = $products->getEffectivePrice($product);
                if ($minimum > 0) {
                    $price = 'From ' . self::money($minimum) . ' ' . ($offer['price_unit'] ?? 'per person');
                }
            }
            foreach ($offer['menu_cards'] ?? [] as $card) {
                $menuProduct = $card[3] === $offer['product']
                    ? $product
                    : $products->getPublicBySlug($card[3], SiteContext::businessOwnerId(), SiteContext::siteKey());
                $menuPrice = $menuProduct ? $products->getEffectivePrice($menuProduct) : 0;
                $menuCards[] = [
                    'title' => $card[0],
                    'line' => $card[1],
                    'inline_price' => $card[2],
                    'product_slug' => $card[3],
                    'image' => $menuProduct && !empty($menuProduct->main_image) && !str_contains($menuProduct->main_image, 'logo')
                        ? $menuProduct->main_image : $card[4],
                    'price' => $menuPrice > 0 ? self::money($menuPrice) : null,
                ];
            }
        } catch (\Throwable $exception) {
            error_log('VNV commercial catalog lookup failed for ' . $slug);
        }

        $seo = [
            'title' => $offer['meta_title'],
            'description' => $offer['description'],
            'canonical' => SiteContext::publicBaseUrl() . '/' . $slug . '/',
        ];
        if (isset($offer['image'])) {
            $seo['og_image'] = SiteContext::publicBaseUrl() . '/' . $offer['image'];
            $seo['og_image_alt'] = $offer['image_alt'];
        }

        $faqSchema = null;
        if (!empty($offer['faq'])) {
            $faqSchema = [
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => array_map(
                    static fn (array $item): array => [
                        '@type' => 'Question',
                        'name' => $item[0],
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item[1]],
                    ],
                    $offer['faq']
                ),
            ];
        }

        $template = dirname(__DIR__) . DIRECTORY_SEPARATOR
            . implode(DIRECTORY_SEPARATOR, ['views', 'public', 'pages', $slug, 'index.twig']);
        return TemplateResponse::render($template, [
            'offer' => $offer,
            'catalog_product' => $product,
            'offer_price' => $offer['price'] ?? $price,
            'offer_menu_cards' => $menuCards,
            'offer_faq_schema' => $faqSchema,
            'seo' => $seo,
        ]);
    }

    private static function money(float $amount): string
    {
        return '$' . rtrim(rtrim(number_format($amount, 2, '.', ','), '0'), '.');
    }
}
