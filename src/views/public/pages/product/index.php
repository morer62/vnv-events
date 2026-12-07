<?php

use App\Repositories\StoreProductsRepository;
use App\Repositories\Connection;
use App\Services\PublicSeoService;
use App\Services\GourmetExpressService;
use App\Services\StoreProductOptionsService;
use App\Services\VnvCommercialCatalog;
use App\Services\VnvRichLandingProductData;
use App\Utils\AvomealContext;
use App\Utils\SiteContext;
use App\Utils\TemplateResponse;

$url = trim($_GET['url'] ?? '', '/');
$parts = $url !== '' ? explode('/', $url) : [];
$slug = $parts[1] ?? null;

$legacyPackage = array_search($slug, \App\Services\VnvStoreProduction::LEGACY_PACKAGES, true);
if ($legacyPackage !== false && SiteContext::siteKey() === 'vnvevents') {
    $query = $_GET;
    unset($query['url']);
    $destination = \App\Utils\LocationUtils::pathFor('product/' . \App\Services\VnvProductionCatalog::PACKAGE_SLUGS[$legacyPackage]);
    header('Location: ' . $destination . ($query ? '?' . http_build_query($query) : ''), true, 301);
    exit;
}
$requestPath = (string)(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '');
if ($requestPath !== '/' && str_ends_with($requestPath, '/')) {
    header('Location: ' . rtrim($requestPath, '/'), true, 301);
    exit;
}

if ($slug === 'ensaimada-family-recipe') {
    header('Location: /gourmet-to-go#desserts', true, 301);
    exit;
}

$legacyProductRedirects = [
    'pasta-al-horno' => 'baked-ziti',
    'latin-holiday-dinner' => 'nochebuena-dinner',
    'thanksgiving-feast' => null,
    'extra-dessert-add-on' => null,
    'extra-hallaca' => 'hallacas-by-the-dozen',
    'signature-appetizer-box' => null,
    'latin-bites-box' => null,
    'cream-profiteroles' => 'dessert-box',
    'pastry-cream-tartlets' => 'dessert-box',
    'charcuterie-to-go' => null,
    'chicken-chorizo-paella' => null,
    'seafood-paella' => null,
    'homemade-lasagna-pasticho' => null,
    'nochebuena-dinner' => null,
    'thanksgiving-dinner' => null,
];
if ($slug !== null && array_key_exists($slug, $legacyProductRedirects)) {
    $target = $legacyProductRedirects[$slug];
    header('Location: ' . ($target ? '/product/' . $target : '/gourmet-to-go'), true, 301);
    exit;
}

function product_not_found_debug(string $reason, ?string $slug = null, ?int $ownerId = null, ?string $siteKey = null, array $debug = []): never
{
    http_response_code(404);

    if (($_ENV['APP_ENV'] ?? '') === 'debug') {
        header('Content-Type: text/plain; charset=utf-8');
        echo "Product not found\n";
        echo "Reason: {$reason}\n";
        echo "URL: " . ($_GET['url'] ?? '') . "\n";
        echo "Slug: " . ($slug ?? '') . "\n";
        echo "Owner ID: " . ($ownerId !== null ? (string)$ownerId : '') . "\n";
        echo "Site Key: " . ($siteKey ?? '') . "\n";
        if ($debug !== []) {
            echo "\nDebug:\n";
            echo json_encode($debug, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            echo "\n";
        }
        exit;
    }

    echo "Product not found";
    exit;
}

if (!$slug) {
    product_not_found_debug('missing_slug', $slug);
}

function product_text_from_node(DOMNode $node): string
{
    return trim(preg_replace('/\s+/', ' ', html_entity_decode($node->textContent ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
}

function product_extract_faqs_from_html(?string $html): array
{
    $html = trim((string)$html);
    if ($html === '') {
        return [];
    }

    $previous = libxml_use_internal_errors(true);
    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    $xpath = new DOMXPath($dom);
    $sectionNodes = [];
    $sections = $xpath->query("//*[contains(concat(' ', normalize-space(@class), ' '), ' cms-block-faq ') or contains(translate(@class, 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz'), 'faq')]");
    foreach ($sections ?: [] as $section) {
        $sectionNodes[] = $section;
    }

    $faqHeadings = $xpath->query("//*[self::h2 or self::h3][contains(translate(normalize-space(.), 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz'), 'frequently asked') or contains(translate(normalize-space(.), 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz'), 'faq')]");
    foreach ($faqHeadings ?: [] as $heading) {
        $parent = $heading->parentNode;
        if ($parent instanceof DOMElement) {
            $sectionNodes[] = $parent;
        }
    }

    $faqs = [];
    foreach ($sectionNodes as $section) {
        $detailsNodes = $xpath->query(".//details", $section);
        foreach ($detailsNodes ?: [] as $details) {
            $summary = $xpath->query("./summary", $details)->item(0);
            $question = $summary ? product_text_from_node($summary) : '';
            $answerParts = [];

            foreach ($details->childNodes as $child) {
                if ($child->isSameNode($summary)) {
                    continue;
                }

                if ($child instanceof DOMElement && in_array(strtolower($child->tagName), ['p', 'div', 'ul', 'ol'], true)) {
                    $text = product_text_from_node($child);
                    if ($text !== '') {
                        $answerParts[] = $text;
                    }
                }
            }

            $answer = trim(implode(' ', $answerParts));
            if ($question !== '' && $answer !== '') {
                $faqs[] = [
                    'question' => $question,
                    'answer' => $answer,
                ];
            }
        }

        $headings = $xpath->query(".//h3|.//h4|.//h5", $section);
        foreach ($headings ?: [] as $heading) {
            $question = product_text_from_node($heading);
            if ($question === '') {
                continue;
            }

            $answerParts = [];
            for ($node = $heading->nextSibling; $node !== null; $node = $node->nextSibling) {
                if ($node instanceof DOMElement && preg_match('/^h[1-6]$/i', $node->tagName)) {
                    break;
                }

                if ($node instanceof DOMElement && in_array(strtolower($node->tagName), ['p', 'ul', 'ol'], true)) {
                    $text = product_text_from_node($node);
                    if ($text !== '') {
                        $answerParts[] = $text;
                    }
                }
            }

            $answer = trim(implode(' ', $answerParts));
            if ($answer !== '') {
                $faqs[] = [
                    'question' => $question,
                    'answer' => $answer,
                ];
            }
        }
    }

    $deduped = [];
    foreach ($faqs as $faq) {
        $key = strtolower($faq['question']);
        if (!isset($deduped[$key])) {
            $deduped[$key] = $faq;
        }
    }

    return array_values($deduped);
}

$ownerId = AvomealContext::ownerId();
$siteKey = SiteContext::siteKey();

$packagePrices = \App\Services\VnvStoreProduction::packagePrices($siteKey);
if ($siteKey === 'vnvevents' && in_array($slug, \App\Services\VnvProductionCatalog::PACKAGE_SLUGS, true)) {
    $serviceKey = array_search($slug, \App\Services\VnvProductionCatalog::PACKAGE_SLUGS, true);
    $service = \App\Services\VnvProductionCatalog::services()[$serviceKey];
    echo TemplateResponse::render(__DIR__ . '/proposal.twig', [
        'service' => $service, 'slug' => $slug,
        'direct_costs' => \App\Services\VnvProductionCatalog::DIRECT_COSTS,
        'fee_includes' => \App\Services\VnvProductionCatalog::FEE_INCLUDES,
        'coordinator_slug' => \App\Services\VnvProductionCatalog::PACKAGE_SLUGS['day-coordinator'],
        'seo' => ['canonical' => 'https://vnvevents.com/product/' . rawurlencode($slug)],
    ]);
    return;
}
if ($siteKey === 'vnvevents' && in_array($slug, \App\Services\VnvStoreProduction::PROPOSALS, true)) {
    $service = \App\Services\VnvProductionCatalog::services()[$slug];
    echo TemplateResponse::render(__DIR__ . '/proposal.twig', [
        'service' => $service, 'slug' => $slug, 'direct_costs' => \App\Services\VnvProductionCatalog::DIRECT_COSTS,
        'fee_includes' => \App\Services\VnvProductionCatalog::FEE_INCLUDES,
        'coordinator_slug' => \App\Services\VnvProductionCatalog::PACKAGE_SLUGS['day-coordinator'],
        'seo' => ['canonical' => 'https://vnvevents.com/product/' . rawurlencode($slug)],
    ]);
    return;
}
$productsRepository = new StoreProductsRepository();
$productBase = $productsRepository->getPublicBySlug($slug, $ownerId, $siteKey);

if (!$productBase) {
    $rawProduct = $productsRepository->getBySlug($slug, $ownerId, $siteKey);
    if ($rawProduct && in_array((string)($rawProduct->brand_name ?? ''), ['VNV Gourmet Express', 'VNV Gourmet To Go'], true)) {
        header('Location: ' . \App\Utils\LocationUtils::pathFor('gourmet-to-go'), true, 301);
        exit;
    }
    $reason = $rawProduct
        ? 'public_visibility_or_public_status_failed_for_product_id_' . (int)$rawProduct->id
        : 'slug_owner_site_lookup_failed';

    $debug = method_exists($productsRepository, 'debugPublicProductLookup')
        ? $productsRepository->debugPublicProductLookup($slug, $ownerId, $siteKey)
        : [];

    product_not_found_debug($reason, $slug, $ownerId, $siteKey, $debug);
}

$product = $productsRepository->getFullPublicProductDetails((int)$productBase->id, $ownerId, $siteKey);

if (!$product) {
    product_not_found_debug('full_public_product_details_failed_for_product_id_' . (int)$productBase->id, $slug, $ownerId, $siteKey);
}

// Add-ons can be selected inside an eligible product flow, but do not have a
// standalone commercial landing page or indexable URL.
if ((int)($product->is_addon_only ?? 0) === 1 || strtoupper((string)($product->product_role ?? 'MAIN')) === 'ADDON') {
    header('X-Robots-Tag: noindex, nofollow', true);
    header('Location: ' . \App\Utils\LocationUtils::pathFor('gourmet-to-go'), true, 302);
    exit;
}

$relatedProducts = method_exists($productsRepository, 'getPublicRelatedProducts')
    ? $productsRepository->getPublicRelatedProducts((int)$product->id, 8)
    : [];

$storeActiveRaw = $_ENV['STORE_ACTIVE'] ?? getenv('STORE_ACTIVE') ?? 'YES';
$allowsImmediatePurchase = StoreProductsRepository::allowsImmediatePurchase($product);
$storeActive = strtoupper(trim((string)$storeActiveRaw)) === 'YES' || $allowsImmediatePurchase;

$requestServiceKey = null;
if ($siteKey === SiteContext::DEFAULT_SITE_KEY) {
    $offers = require dirname(__DIR__, 5) . '/config/vnv-commercial-offers.php';
    foreach ($offers as $offer) {
        if ($offer['product'] === $slug) {
            $requestServiceKey = $offer['key'];
            break;
        }
    }
}
$productFaqs = product_extract_faqs_from_html($product->description ?? '');
$foodProfile = null;
$productRecommendations = [];
$productAddons = [];
$productMedia = [];
$productOptionGroups = [];
try {
    $db = new Connection();
    $db->query('SELECT * FROM store_product_food_profiles WHERE id_owner=:owner AND site_key=:site AND id_product=:product LIMIT 1');
    $db->bind(':owner', $ownerId, \PDO::PARAM_INT);
    $db->bind(':site', $siteKey);
    $db->bind(':product', (int)$product->id, \PDO::PARAM_INT);
    $foodProfile = $db->fetchOne() ?: null;
    if ($foodProfile) {
        $foodProfile->cooking_preferences = json_decode((string)($foodProfile->cooking_preferences_json ?? '[]'), true) ?: [];
    }
    $db->query("SELECT * FROM store_product_recommendations WHERE id_owner=:owner AND site_key=:site AND id_product=:product AND status='ACTIVE' ORDER BY sort_order,id");
    $db->bind(':owner', $ownerId, \PDO::PARAM_INT);
    $db->bind(':site', $siteKey);
    $db->bind(':product', (int)$product->id, \PDO::PARAM_INT);
    $productRecommendations = $db->fetchAll() ?: [];
    $db->query("SELECT p.*,r.price_override,r.sort_order,r.size_match FROM store_product_relationships r INNER JOIN store_products p ON p.id=r.id_related_product WHERE r.id_owner=:owner AND r.site_key=:site AND r.id_product=:product AND r.relationship_type IN ('ADD_ON','OPTIONAL_SIDE','PAID_SIDE') AND r.status='ACTIVE' AND p.status='ACTIVE' AND p.is_public=1 ORDER BY r.sort_order,r.id");
    $db->bind(':owner', $ownerId, \PDO::PARAM_INT);
    $db->bind(':site', $siteKey);
    $db->bind(':product', (int)$product->id, \PDO::PARAM_INT);
    $productAddons = $db->fetchAll() ?: [];
    $variationsRepo = new \App\Repositories\StoreProductVariationsRepository();
    foreach ($productAddons as $addon) {
        $addon->variations = strtoupper((string)$addon->product_type) === 'VARIABLE' ? $variationsRepo->getActiveByProduct((int)$addon->id) : [];
        foreach ($addon->variations as $variation) $variation->effective_price = $variationsRepo->getEffectivePrice($variation);
    }
    try {
        $db->query("SELECT * FROM store_product_media WHERE id_owner=:owner AND site_key=:site AND id_product=:product AND status='ACTIVE' ORDER BY FIELD(slot,'HERO','IN_THE_BOX','SCALE_CONTEXT','OG'),sort_order,id");
        $db->bind(':owner', $ownerId, \PDO::PARAM_INT);
        $db->bind(':site', $siteKey);
        $db->bind(':product', (int)$product->id, \PDO::PARAM_INT);
        $productMedia = $db->fetchAll() ?: [];
    } catch (Throwable $mediaError) {
        $productMedia = [];
    }
    $productOptionGroups = (new StoreProductOptionsService($db))->groupsForProduct($ownerId, $siteKey, (int)$product->id);
} catch (Throwable $e) {
    error_log('[Product food profile] ' . $e->getMessage());
}

$isGourmet = in_array((string)($product->brand_name ?? ''), ['VNV Gourmet Express', 'VNV Gourmet To Go'], true)
    || (strtoupper((string)($product->purchase_mode ?? '')) === 'DIRECT' && strtoupper((string)($product->fulfillment_type ?? '')) === 'DELIVERY');
$isVnvGourmetService = (string)($product->brand_name ?? '') === 'VNV Gourmet';
foreach (($product->categories ?? []) as $productCategory) {
    if ((string)($productCategory->slug ?? '') === 'catering-services') {
        $isVnvGourmetService = true;
        break;
    }
}
$imageUrl = trim((string)($productMedia[0]->image_url ?? $product->main_image ?? ''));
if ($imageUrl !== '' && !preg_match('#^https?://#i', $imageUrl)) $imageUrl = 'https://vnvevents.com/' . ltrim($imageUrl, '/');
$canonicalUrl = 'https://vnvevents.com/product/' . rawurlencode((string)$product->slug);
$catalogDisplay = $siteKey === SiteContext::DEFAULT_SITE_KEY
    ? VnvCommercialCatalog::displayProduct($product) : null;
$catalogSubdivision = $catalogDisplay ? VnvCommercialCatalog::productSubdivision($slug) : null;
$requestServiceKey ??= match ($slug) {
    'pasta-station', 'taco-station', 'pizza-station', 'shawarma-station' => $slug,
    'paella-tapas-station-from-27-77-per-guest-min-25' => 'paella-station',
    'crepes-station-1999-per-guest-25-guest-minimum-buffet-style' => 'crepes-station',
    'professional-videography-drone-services' => 'videography',
    'vnv-events-entree-sides-from-18-00-per-guest-min-25' => 'entr-es-sides',
    default => $catalogSubdivision['request'][0][0] ?? null,
};
$categoryAnchorMap = [
    'appetizer-boxes' => ['appetizer-boxes', 'Appetizer Boxes'],
    'party-trays' => ['appetizer-boxes', 'Appetizer Boxes'],
    'family-meals' => ['appetizer-boxes', 'Appetizer Boxes'],
    'party-boxes' => ['appetizer-boxes', 'Appetizer Boxes'],
    'desserts' => ['desserts', 'Desserts'],
    'desserts-add-ons' => ['desserts', 'Desserts'],
    'seasonal-holiday-packages' => ['desserts', 'Desserts'],
];
$dessertSlugs = ['dessert-box', 'brazo-gitano'];
$gourmetCategory = in_array((string)$product->slug, $dessertSlugs, true)
    ? ['desserts', 'Desserts']
    : ['appetizer-boxes', 'Appetizer Boxes'];
foreach (($product->categories ?? []) as $category) {
    if (isset($categoryAnchorMap[(string)$category->slug])) { $gourmetCategory = $categoryAnchorMap[(string)$category->slug]; break; }
}
$variationAxes = [];
$variationSizes = [];
if ($isGourmet) {
    foreach (($product->variations ?? []) as $variation) {
        foreach (($variation->attribute_values ?? []) as $attribute) {
            $axis = (string)($attribute['attribute_slug'] ?? '');
            $valueSlug = (string)($attribute['attribute_value_slug'] ?? '');
            if ($axis !== '' && $valueSlug !== '') $variationAxes[$axis][$valueSlug] = (string)($attribute['attribute_value'] ?? $valueSlug);
        }
        $sizeCode = (string)($variation->size_code ?? '');
        if ($sizeCode !== '' && !isset($variationSizes[$sizeCode])) {
            $pieceCount = (int)($variation->piece_count ?? 0);
            $guestsMin = (int)($variation->guests_min ?? 0);
            $guestsMax = (int)($variation->guests_max ?? 0);
            $servesLabel = $guestsMin > 0
                ? ($guestsMax > 0 && $guestsMax !== $guestsMin ? $guestsMin . '–' . $guestsMax : (string)$guestsMin)
                : '';
            $sizeLabel = $pieceCount > 0
                ? $pieceCount . ' pieces' . ($servesLabel !== '' ? ' · serves ' . $servesLabel : '')
                : trim((string)($variation->name ?? $sizeCode));
            $variationSizes[$sizeCode] = [
                'code' => $sizeCode,
                'label' => $sizeLabel,
                'slug' => strtolower($sizeCode === 'S' ? 'small' : ($sizeCode === 'M' ? 'medium' : ($sizeCode === 'L' ? 'large' : $sizeCode))),
                'piece_count' => $pieceCount,
                'guests_min' => $guestsMin,
                'guests_max' => $guestsMax,
                'price' => (float)($variation->effective_price ?? $variation->price ?? 0),
            ];
        }
    }
}

$gourmetSeoDescription = (string)$product->slug === 'brazo-gitano'
    ? 'Light sponge rolled with pastry cream, topped with fresh strawberries. Serves 10–12. Pickup in Sunrise.'
    : html_entity_decode(strip_tags((string)$product->short_description), ENT_QUOTES | ENT_HTML5, 'UTF-8');

$defaultProductSeo = ['canonical' => $canonicalUrl];
if ($imageUrl !== '') {
    $defaultProductSeo += ['og_image' => $imageUrl, 'og_image_alt' => $product->name, 'og_type' => 'product'];
}

$experienceLanding = null;
if ($siteKey === 'vnvevents') {
    $richContext = VnvRichLandingProductData::contextForProduct($product);
    if ($richContext !== null) {
        $experienceLanding = ['name' => $richContext['name'], 'url' => $richContext['url']];
    }
}

echo TemplateResponse::render(__DIR__ . "/index.twig", [
    'product' => $product,
    'package_prices' => $packagePrices,
    'package_start' => $packagePrices[$slug] ?? null,
    'package_service' => $siteKey === 'vnvevents' ? array_search($slug, \App\Services\VnvProductionCatalog::PACKAGE_SLUGS, true) : null,
    'related_products' => $relatedProducts,
    'food_profile' => $foodProfile,
    'product_recommendations' => $productRecommendations,
    'product_addons' => $productAddons,
    'product_media' => $productMedia,
    'product_option_groups' => $productOptionGroups,
    'store_active' => $storeActive,
    'allows_immediate_purchase' => $allowsImmediatePurchase,
    'offer_request_service_key' => $requestServiceKey,
    'catalog_display' => $catalogDisplay,
    'catalog_subdivision' => $catalogSubdivision,
    'gourmet_settings' => (new GourmetExpressService())->settings($ownerId, $siteKey),
    'is_gourmet_express' => $isGourmet,
    'is_vnv_gourmet_service' => $isVnvGourmetService,
    'gourmet_category_anchor' => $gourmetCategory[0],
    'gourmet_category_name' => $gourmetCategory[1],
    'variation_axes' => $variationAxes,
    'variation_sizes' => array_values($variationSizes),
    'experience_landing' => $experienceLanding,
    'service_area_label' => 'Broward, Miami-Dade and south Palm Beach (Boca Raton, Delray Beach, Boynton Beach)',
    'seo' => $experienceLanding
        ? ['title' => $experienceLanding['name'] . ' — Menu, Options & Pricing | VNV Events', 'description' => html_entity_decode(strip_tags((string)$product->short_description), ENT_QUOTES | ENT_HTML5, 'UTF-8'), 'canonical' => $canonicalUrl, 'og_type' => 'product', 'og_image' => $imageUrl, 'og_image_alt' => $product->name, 'site_name' => 'VNV Events']
        : ($isGourmet
        ? ['title' => $product->name . ' | VNV Gourmet To Go', 'description' => $gourmetSeoDescription, 'canonical' => $canonicalUrl, 'og_type' => 'product', 'og_image' => $imageUrl, 'og_image_alt' => $product->name . ' from VNV Gourmet To Go', 'site_name' => 'VNV Gourmet To Go']
        : ($isVnvGourmetService
            ? ['title' => $product->name . ' | VNV Gourmet', 'description' => html_entity_decode(strip_tags((string)$product->short_description), ENT_QUOTES | ENT_HTML5, 'UTF-8'), 'canonical' => $canonicalUrl, 'og_type' => 'product', 'og_image' => $imageUrl, 'og_image_alt' => $product->name, 'site_name' => 'VNV Gourmet']
            : $defaultProductSeo)),
    'schemaJson' => PublicSeoService::productSchema($product, $productFaqs, $catalogDisplay),
]);
