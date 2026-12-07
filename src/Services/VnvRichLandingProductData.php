<?php

declare(strict_types=1);

namespace App\Services;

/** Read-only presentation of a published Store product for service landings. */
final class VnvRichLandingProductData
{
    public static function contextForProduct(object $product): ?array
    {
        $slug = (string)($product->slug ?? '');
        if ($slug === '') {
            return null;
        }
        static $richLandings = null;
        static $commercialOffers = null;
        $richLandings ??= require dirname(__DIR__, 2) . '/config/vnv-gourmet-rich-landings.php';
        $commercialOffers ??= require dirname(__DIR__, 2) . '/config/vnv-commercial-offers.php';
        foreach ($richLandings as $landingSlug => $copy) {
            $offer = $commercialOffers[$landingSlug] ?? null;
            if (($offer['product'] ?? '') !== $slug) {
                continue;
            }
            return [
                'name' => $offer['title'],
                'url' => $landingSlug . '/',
                'data' => self::resolve($product, $copy['base_variation'], (array)($product->variations ?? [])),
            ];
        }
        return null;
    }

    /** @param array<int,object> $variations */
    public static function resolve(?object $product, string $baseVariation, array $variations = []): array
    {
        if ($product === null) {
            return ['price' => null, 'unit' => null, 'minimum_guests' => null, 'included_text' => null];
        }

        $price = null;
        if (strtoupper((string)($product->product_type ?? 'FIXED')) === 'VARIABLE') {
            foreach ($variations as $variation) {
                if (strcasecmp(trim((string)($variation->name ?? '')), $baseVariation) !== 0
                    || strtoupper((string)($variation->status ?? 'ACTIVE')) !== 'ACTIVE') {
                    continue;
                }
                $candidate = (float)(($variation->promo_price ?? null) ?: ($variation->price ?? 0));
                if ($candidate > 0) {
                    $price = $candidate;
                }
                break;
            }
        } else {
            $candidate = (float)(($product->promo_price ?? null) ?: ($product->price ?? 0));
            if ($candidate > 0) {
                $price = $candidate;
            }
        }

        $name = (string)($product->name ?? '');
        $minimum = null;
        if (preg_match('/\b(\d{1,4})[\s-]*guest\s+minimum\b/i', $name, $matches)
            || preg_match('/\bmin(?:imum)?\s*(\d{1,4})\b/i', $name, $matches)) {
            $minimum = (int)$matches[1];
        }

        $description = (string)($product->description ?? '');
        $unit = preg_match('/(?:\/\s*guest\b|per\s+guest\b)/i', $name . ' ' . $description) ? 'per guest' : null;
        $shortDescription = trim(html_entity_decode(strip_tags((string)($product->short_description ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $included = preg_match('/\bincludes?\b/i', $shortDescription) ? $shortDescription : null;

        return ['price' => $price, 'unit' => $unit, 'minimum_guests' => $minimum, 'included_text' => $included];
    }
}
