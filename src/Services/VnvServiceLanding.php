<?php

namespace App\Services;

use App\Repositories\Connection;
use App\Repositories\StoreProductsRepository;
use App\Repositories\StoreProductVariationsRepository;
use App\Utils\AvomealContext;
use App\Utils\SiteContext;

final class VnvServiceLanding
{
    public static function coldSparks(): ?array
    {
        return self::landing('cold-spark-machine-rental-south-florida');
    }

    public static function karaoke(): ?array
    {
        return self::landing('karaoke-party-rental-south-florida');
    }

    private static function landing(string $slug): ?array
    {
        $config = require dirname(__DIR__, 2) . '/config/vnv-service-landings.php';
        if (!isset($config[$slug])) return null;
        $product = (new StoreProductsRepository())->getPublicBySlug(
            $config[$slug]['product_slug'],
            AvomealContext::ownerId(),
            SiteContext::siteKey()
        );
        if (!$product) return null;
        if (isset($config[$slug]['price_variation_pattern'])) {
            $product->variations = (new StoreProductVariationsRepository())->getDetailedActiveByProduct((int)$product->id);
        }

        return self::fromProduct($config[$slug], $slug, $product, self::whatsappNumber());
    }

    public static function fromProduct(array $copy, string $slug, object $product, string $whatsappNumber): array
    {
        $description = (string)($product->description ?? '');
        $variationPattern = $copy['price_variation_pattern'] ?? null;
        if ($variationPattern) {
            $price = self::variationPrice((array)($product->variations ?? []), $variationPattern);
            $priceConflict = false;
            $priceLabel = $price > 0 ? VnvCommercialCatalog::money($price) . ' per hour' : 'Request a quote';
        } else {
            $price = (float)($product->effective_price ?? $product->price ?? 0);
            $priceConflict = self::hasConflictingPublishedPrice($description, $price);
            $priceLabel = $price > 0 && !$priceConflict ? VnvCommercialCatalog::money($price) : 'Request a quote';
        }
        $image = trim((string)($copy['image_override'] ?? $product->main_image ?? ''));
        if ($image !== '' && !preg_match('~^https://~i', $image)) {
            $image = SiteContext::DEFAULT_PUBLIC_BASE_URL . '/' . ltrim($image, '/');
        }
        $canonical = SiteContext::DEFAULT_PUBLIC_BASE_URL . '/' . $slug . '/';

        return $copy + [
            'slug' => $slug,
            'canonical_url' => $canonical,
            'product_url' => SiteContext::DEFAULT_PUBLIC_BASE_URL . '/product/' . rawurlencode((string)$product->slug)
                . (isset($copy['product_context']) ? '?experience=' . rawurlencode($copy['product_context']) : ''),
            'product_image' => $image,
            'included' => $variationPattern ? [] : self::publishedInclusions($description),
            'price_label' => $priceLabel,
            'price_conflict' => $priceConflict,
            'whatsapp_url' => 'https://wa.me/' . preg_replace('/\D+/', '', $whatsappNumber)
                . '?text=' . rawurlencode('Hi VNV Events, I would like to ask about ' . $copy['breadcrumb_name'] . ' for my event.'),
            'faq_schema' => [
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => array_map(static fn (array $faq): array => [
                    '@type' => 'Question',
                    'name' => $faq['question'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['answer']],
                ], $copy['faqs']),
            ],
        ];
    }

    public static function variationPrice(array $variations, string $pattern): float
    {
        foreach ($variations as $variation) {
            if (!is_object($variation) || !preg_match($pattern, trim((string)($variation->name ?? '')))) continue;
            $price = (float)($variation->effective_price ?? ((float)($variation->promo_price ?? 0) ?: $variation->price ?? 0));
            if ($price > 0) return $price;
        }
        return 0.0;
    }

    public static function hasConflictingPublishedPrice(string $description, float $price): bool
    {
        if ($price <= 0) return false;
        $text = html_entity_decode(strip_tags($description), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (!preg_match_all('/(?:starting at|from)\s*\$\s*([\d,]+(?:\.\d{1,2})?)/i', $text, $matches)) return false;
        foreach ($matches[1] as $amount) {
            if (abs((float)str_replace(',', '', $amount) - $price) > 0.009) return true;
        }
        return false;
    }

    public static function publishedInclusions(string $description): array
    {
        $text = preg_replace('~</(?:p|li|h[1-6]|div)>~i', "\n", $description) ?? $description;
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (!preg_match('/What You Get\s*:?\s*(.*?)\s*Pricing\s*&\s*Packages\s*:/isu', $text, $match)) return [];
        $items = preg_split('/\s*✅\s*/u', trim($match[1]));
        if (!is_array($items)) return [];
        $items = array_values(array_filter(array_map(static function (string $item): string {
            return trim(preg_replace('/\s+/u', ' ', $item) ?? $item, " \t\n\r\0\x0B–-:");
        }, $items)));
        // Safety claims are not package contents and need venue-specific review.
        return array_values(array_filter($items, static fn (string $item): bool =>
            !preg_match('/\b(completely safe|no heat|no smoke|no odor)\b/i', $item)
        ));
    }

    private static function whatsappNumber(): string
    {
        try {
            $db = new Connection();
            $db->query('SELECT staff_whatsapp FROM store_gourmet_settings WHERE id_owner=:owner AND site_key=:site ORDER BY id LIMIT 1');
            $db->bind(':owner', AvomealContext::ownerId());
            $db->bind(':site', SiteContext::siteKey());
            $number = preg_replace('/\D+/', '', (string)($db->fetchOne()->staff_whatsapp ?? ''));
            if ($number !== '') return $number;
        } catch (\Throwable $error) {
            error_log('VNV service landing WhatsApp setting: ' . $error->getMessage());
        }
        return '13053761210';
    }
}
