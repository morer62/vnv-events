<?php

namespace App\Services;

use App\Repositories\StoreProductsRepository;
use App\Repositories\StoreProductVariationsRepository;
use App\Utils\SiteContext;

final class VnvCommercialCatalog
{
    private const AVAILABILITY = [
        'custom-photo-sets' => ['Red carpet photo experiences', 'Sponsor photo sets', 'Printed photography environments'],
        'backdrops-scenic-design' => ['Modular scenic panels', 'Pipe and drape', 'Decorative walls', 'Custom entrances', 'Scenic fabrication'],
        'event-branding-printing' => ['Custom vinyl graphics', 'Printed panels', 'Step-and-repeat backdrops', 'Banners and event signage', 'Floor graphics', 'Sponsor branding'],
        'led-digital-experiences' => ['LED video walls', 'Vertical LED screens', 'Digital LED posters', 'Illuminated entrance tunnels', 'LED DJ booths', 'Projection equipment', 'Holographic experiences'],
        'staging-dance-floors' => ['Event staging and risers', 'White, black and checkered dance floors', 'Pixel LED and infinity floors', 'Custom floor graphics', 'Runways'],
        'photo-booth-experiences' => ['Classic Print Booth', '360-degree Video Booth', 'Premium Glam Booth'],
        'professional-audio' => ['Event sound systems', 'Wireless microphones', 'Live and conference audio'],
        'content-production' => ['Event recap footage', 'Sponsor content', 'Interviews and event highlights'],
    ];

    private const PROJECT_QUOTE_DESCRIPTIONS = [
        'custom-foam-board-or-fabric-backdrops' => 'Foam board or fabric with your design.',
    ];

    private const PRIMARY = [
        'pasta-station' => ['Pasta Station', 'From $19 per person', '25-guest minimum', 'Three pastas, three sauces, two proteins and live chefs.'],
        'taco-station' => ['Taco Station', 'From $19 per person', '25-guest minimum'],
        'pizza-station' => ['Pizza Station', 'From $19 per person', '25-guest minimum'],
        'paella-tapas-station-from-27-77-per-guest-min-25' => ['Paella Station', 'From $19 per person', '25-guest minimum'],
        'crepes-station-1999-per-guest-25-guest-minimum-buffet-style' => ['Crepes Station', 'From $19 per person', '25-guest minimum'],
        'shawarma-station' => ['Shawarma Station', 'From $19 per person', '25-guest minimum'],
        'salad-station-19-77-per-guest-minimum-25-guests' => ['Salad Station', 'From $19.77 per person', '25-guest minimum'],
        'd-e-s-s-e-r-t-s-19-00-per-guest-min-25' => ['Dessert Station', 'From $21.77 per person', '25-guest minimum'],
        'hors-doeuvres-21-77-per-guest-min-25' => ['Appetizer Station', 'From $21.77 per person', '25-guest minimum', 'Seven pieces per guest. Choose Signature or Ocean Blue.'],
        'brunch-specials' => ['Brunch Stations', 'From $35 per person', '25-guest minimum', 'Choose two stations for $35 or three for $40. Pancake, omelet, salad or fruit options.'],
        'luxury-caviar-bar-experience' => ['Luxury Caviar Bar', 'From $36 per person', '20-guest minimum', 'One hour of service with a choice of caviar and accompaniments.'],
        'artisan-burger-station' => ['Artisan Burger Station', 'From $19 per guest', '25-guest minimum', 'Two hours of live grilling with beef or chicken, brioche buns, toppings and kettle chips.'],
        'corporate-boxed-meals' => ['Corporate Boxed Meals', 'From $13.50 per person', '', 'Individually packaged meals for meetings, conferences and teams.'],
        'immersive-photo-rooms' => ['Immersive Photo Rooms', 'From $1,000', '', 'Design, fabrication, installation and breakdown available by quote.'],
        'dj-sound-services-for-events' => ['DJ & Karaoke Services', 'From $750 for 3 hours', 'Booking minimum varies by package', 'Social or corporate DJ and karaoke packages have a 3-hour minimum. Community packages have a 4-hour minimum.'],
        'photography-services' => ['Event Photography', 'From $200 per hour', '', 'One photographer, edited high-resolution images and a private digital gallery.'],
        'professional-videography-drone-services' => ['Event Videography', 'From $250 per hour', '', 'One videographer and an edited highlight reel. Drone and editing options are quoted separately.'],
    ];

    public static function divisions(): array
    {
        static $tree;
        return $tree ??= require dirname(__DIR__, 2) . '/config/vnv-commercial.php';
    }

    public static function subdivision(string $slug): ?array
    {
        foreach (self::divisions() as $divisionKey => $division) {
            if (isset($division['subdivisions'][$slug])) {
                return $division['subdivisions'][$slug] + ['division' => $division['name'], 'division_key' => $divisionKey, 'slug' => $slug, 'availability' => self::AVAILABILITY[$slug] ?? []];
            }
        }
        return null;
    }

    public static function divisionLanding(string $key): ?array
    {
        $division = self::divisions()[$key] ?? null;
        if ($division === null) return null;

        $landing = $division['landing'];
        $editorial = $division['editorial'];
        $cards = [];
        foreach ($editorial['services'] as $service) {
            $category = $division['subdivisions'][$service['key']];
            $photo = $category['card'][0] ?? null;
            $cards[] = [
                'name' => $service['name'] ?? $category['name'],
                'url' => $service['url'] ?? $category['url'],
                'image' => $service['image'] ?? ($photo ? 'assets/images/' . $photo : $editorial['hero_image']),
                'alt' => $service['alt'] ?? ($category['card'][1] ?? $editorial['hero_alt']),
                'description' => $service['description'],
            ];
        }

        $related = [];
        foreach (self::divisions() as $otherKey => $other) {
            if ($otherKey === $key) continue;
            $related[] = [
                'name' => $other['landing']['name'],
                'url' => $other['landing']['url'],
                'description' => $editorial['related_descriptions'][$otherKey] ?? [
                    'gourmet-hospitality' => 'Food, bar and staff for your guests.',
                    'visual-experiences' => 'Décor, lighting and scenic design.',
                    'entertainment-media' => 'Music, sound, photo and video.',
                    'event-production' => 'Planning, coordination and VNV-Q.',
                ][$otherKey],
                'image' => $other['editorial']['hero_image'],
                'alt' => $other['editorial']['hero_alt'],
            ];
        }

        return [
            'name' => $landing['name'],
            'url' => $landing['url'],
            'summary' => $landing['summary'] ?? $division['summary'],
            'cards' => $cards,
            'editorial' => $editorial,
            'related' => $related,
        ];
    }

    public static function productSubdivision(string $slug): ?array
    {
        foreach (self::divisions() as $division) {
            foreach ($division['subdivisions'] as $key => $category) {
                if (in_array($slug, $category['products'], true)) {
                    return $category + ['slug' => $key];
                }
            }
        }
        return null;
    }

    public static function hiddenCatalogProductSlugs(): array
    {
        $contentProduction = self::subdivision('content-production');
        return ($contentProduction['public'] ?? true) === false ? $contentProduction['products'] : [];
    }

    public static function productCards(): array
    {
        $repo = new StoreProductsRepository();
        $cards = [];
        $variants = new StoreProductVariationsRepository();
        foreach ($repo->getActivePublic(300, SiteContext::DEFAULT_BUSINESS_OWNER_ID, SiteContext::DEFAULT_SITE_KEY) as $product) {
            if ($product->site_key === SiteContext::DEFAULT_SITE_KEY && self::productSubdivision($product->slug)) {
                $product->variations = ($product->is_variable ?? false) ? $variants->getActiveByProduct((int)$product->id) : [];
                $cards[$product->slug] = self::displayProduct($product);
            }
        }
        foreach (VnvProductionCatalog::services() as $key => $service) {
            if (!isset($service['product_slug']) && !in_array($key, VnvStoreProduction::PROPOSALS, true)) continue;
            $slug = $service['product_slug'] ?? $key;
            $cards[$slug] = [
                'slug' => $slug,
                'name' => $service['name'],
                'price' => $service['price'],
                'minimum' => $service['eligibility'] ?? '',
                'description' => $service['summary'],
                'image' => $service['image'],
                'concept' => $key === 'brand-activation',
            ];
        }
        return array_diff_key($cards, array_flip(self::hiddenCatalogProductSlugs()));
    }

    public static function isQuotedPerProject(string $slug): bool
    {
        return isset(self::PROJECT_QUOTE_DESCRIPTIONS[$slug]);
    }

    public static function displayProduct(object $product): array
    {
        $slug = $product->slug;
        $published = self::PRIMARY[$slug] ?? null;
        $projectQuote = self::isQuotedPerProject($slug);
        $amount = (float)($product->effective_price ?? $product->price ?? 0);
        if (($product->product_type ?? null) === StoreProductsRepository::PRODUCT_TYPE_VARIABLE) {
            $amount = !empty($product->is_addon_only) || ($product->product_role ?? '') === 'ADDON'
                ? 0 : (float)($product->min_price ?? 0);
        }
        $price = $amount > 0 ? (!empty($product->is_variable) ? 'From ' : '') . self::money($amount) : 'Request a Quote';
        $description = trim(html_entity_decode(strip_tags((string)($product->short_description ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $primary = self::primaryPrice($slug, (array)($product->variations ?? []));
        if ($slug === 'artisan-burger-station' && ($product->product_type ?? '') !== StoreProductsRepository::PRODUCT_TYPE_VARIABLE) {
            $base = (float)($product->display_price ?? $amount);
            if ($base > 0) {
                $primary = 'From ' . self::money($base) . ' per guest';
            }
        }
        $photo = match ($slug) {
            'dj-sound-services-for-events' => '/assets/images/commercial-2027/production.webp',
            'immersive-photo-rooms' => '/assets/images/commercial-2027/metallic-photo-room.webp',
            'corporate-boxed-meals' => '',
            'artisan-burger-station' => '/assets/images/service_photos/artisan-burger-poolside.webp',
            default => (string)($product->main_image ?? ''),
        };
        return [
            'slug' => $slug,
            'name' => $published[0] ?? $product->name,
            'price' => $projectQuote ? 'Quoted per project' : ($primary ?? $published[1] ?? $price),
            'quote_only' => $projectQuote,
            'minimum' => $published[2] ?? '',
            'description' => self::PROJECT_QUOTE_DESCRIPTIONS[$slug] ?? $published[3] ?? mb_strimwidth($description, 0, 155, '...'),
            'image' => $photo,
            'concept' => in_array($slug, ['immersive-photo-rooms', 'printed-photo-op-backdrop-floor-graphic'], true),
            'options' => $projectQuote ? [] : self::priceOptions($slug, (array)($product->variations ?? [])),
        ];
    }

    private static function primaryPrice(string $slug, array $variations): ?string
    {
        $patterns = [
            'pasta-station' => ['~^Pasta Station$~i', ' per person'],
            'photography-services' => ['~^Hourly Rate\b~i', ' per hour'],
            'professional-videography-drone-services' => ['~^Hourly Rate\b~i', ' per hour'],
            'dj-sound-services-for-events' => ['~^(Social & Corporate Gathering|Interactive Karaoke Party Experience)\b~i', ' for 3 hours'],
        ];
        if (!isset($patterns[$slug])) return null;
        [$pattern, $unit] = $patterns[$slug];
        $amounts = [];
        foreach ($variations as $option) {
            if (!preg_match($pattern, trim((string)$option->name))) continue;
            $price = (float)($option->effective_price ?? ((float)($option->promo_price ?? 0) ?: $option->price ?? 0));
            if ($price > 0) $amounts[] = $price;
        }
        if (!$amounts) return null;
        $minimum = min($amounts) * ($slug === 'dj-sound-services-for-events' ? 3 : 1);
        return 'From ' . self::money($minimum) . $unit;
    }

    public static function optionName(string $name, string $slug): string
    {
        if ($slug !== 'dj-sound-services-for-events') return $name;
        $prefix = preg_replace('~\s*.?\$[0-9].*$~u', '', $name) ?? $name;
        if (str_starts_with($prefix, 'Social & Corporate')) return 'Social & Corporate DJ (3-hour minimum)';
        if (str_starts_with($prefix, 'Interactive Karaoke')) return 'Interactive Karaoke (3-hour minimum)';
        if (str_starts_with($prefix, 'Community')) return 'Community & Neighborhood Party (4-hour minimum)';
        return trim($prefix);
    }

    private static function priceOptions(string $slug, array $variations): array
    {
        return array_values(array_map(static function (object $option) use ($slug): array {
            $price = (float)($option->effective_price ?? ((float)($option->promo_price ?? 0) ?: $option->price ?? 0));
            return ['name' => self::optionName((string)$option->name, $slug), 'price' => $price > 0 ? self::money($price) : null];
        }, $variations));
    }

    public static function money(float $price): string
    {
        return '$' . number_format($price, floor($price) === $price ? 0 : 2);
    }
}
