<?php

use App\Repositories\StoreCategoriesRepository;
use App\Repositories\StoreProductsRepository;
use App\Services\VnvStoreProduction;
use App\Services\VnvCommercialCatalog;
use App\Services\VnvProductionCatalog;
use App\Utils\AvomealContext;
use App\Utils\SiteContext;
use App\Utils\TemplateResponse;

$url = trim($_GET['url'] ?? '', '/');
$parts = $url !== '' ? explode('/', $url) : [];
$slug = $parts[1] ?? null;

function category_not_found_debug(string $reason, ?string $slug = null, ?int $ownerId = null, ?string $siteKey = null, array $debug = []): never
{
    http_response_code(404);

    if (($_ENV['APP_ENV'] ?? '') === 'debug') {
        header('Content-Type: text/plain; charset=utf-8');
        echo "Category not found\n";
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

    echo "Category not found";
    exit;
}

if (!$slug) {
    category_not_found_debug('missing_slug', $slug);
}

if (SiteContext::siteKey() === SiteContext::DEFAULT_SITE_KEY) {
    $commercial = VnvCommercialCatalog::subdivision($slug);
    if ($commercial !== null && ($commercial['public'] ?? true) === false) {
        $division = VnvCommercialCatalog::divisions()[$commercial['division_key']];
        header('Location: /' . $division['landing']['url'], true, 301);
        exit;
    }
    if ($commercial !== null && !str_starts_with($commercial['url'], 'product-category/')) {
        header('Location: /' . $commercial['url'], true, 301);
        exit;
    }
    if ($commercial !== null) {
        $products = VnvCommercialCatalog::productCards();
        $items = [];
        foreach ($commercial['products'] as $productSlug) {
            if (isset($products[$productSlug])) {
                $items[] = $products[$productSlug];
            }
        }
        echo TemplateResponse::render(__DIR__ . '/commercial.twig', [
            'category' => $commercial,
            'items' => $items,
            'seo' => [
                'title' => $commercial['name'] . ' | VNV Events',
                'description' => 'Explore ' . $commercial['name'] . ' for South Florida events. Review service options and check availability with VNV Events.',
                'canonical' => 'https://vnvevents.com/' . $commercial['url'],
            ],
        ]);
        return;
    }
}

$gourmetCategoryAnchors = ['party-trays' => 'appetizer-boxes', 'family-meals' => 'appetizer-boxes', 'party-boxes' => 'appetizer-boxes', 'desserts-add-ons' => 'desserts', 'seasonal-holiday-packages' => 'appetizer-boxes'];
if (isset($gourmetCategoryAnchors[$slug])) {
    header('Location: /gourmet-to-go#' . $gourmetCategoryAnchors[$slug], true, 301);
    exit;
}

$categoriesRepository = new StoreCategoriesRepository();
$productsRepository = new StoreProductsRepository();
$ownerId = AvomealContext::ownerId();
$siteKey = SiteContext::siteKey();

$category = $categoriesRepository->getPublicBySlug($slug, $ownerId, $siteKey);

if (!$category || ($category->status ?? null) !== StoreCategoriesRepository::STATUS_ACTIVE) {
    $rawCategory = $categoriesRepository->getBySlug($slug, $ownerId, $siteKey);
    $reason = $rawCategory
        ? 'public_visibility_or_status_failed_for_category_id_' . (int)$rawCategory->id
        : 'slug_owner_site_lookup_failed';

    $debug = method_exists($categoriesRepository, 'debugPublicCategoryLookup')
        ? $categoriesRepository->debugPublicCategoryLookup($slug, $ownerId, $siteKey)
        : [];

    category_not_found_debug($reason, $slug, $ownerId, $siteKey, $debug);
}

$products = $productsRepository->getPublicByCategory((int)$category->id, 120, $ownerId, $siteKey);

$blocks = [];
if (!empty($category->page_builder_json)) {
    $decoded = json_decode((string)$category->page_builder_json, true);
    if (is_array($decoded)) {
        $blocks = $decoded;
    }
}

if (empty($blocks)) {
    $blocks = [
        [
            'type' => 'hero',
            'title' => $category->name ?? 'Category',
            'subtitle' => $category->description ?? ''
        ],
        [
            'type' => 'product_grid',
            'title' => 'Products',
            'limit' => 24,
            'columns' => 3
        ]
    ];
}

$proposalServices = [];
$packagePrices = VnvStoreProduction::packagePrices($siteKey);
if ($siteKey === 'vnvevents' && $slug === VnvStoreProduction::CATEGORY) {
    $proposalServices = array_intersect_key(VnvProductionCatalog::services(), array_flip(VnvStoreProduction::PROPOSALS));
    $category->name = 'Planning, Coordination & Production';
    $category->meta_title = $category->name . ' | VNV Events';
    $category->meta_description = 'Compare planning packages, day-of coordination and fixed fees for event production and brand activation in South Florida.';
    $blocks = [
        ['type' => 'hero', 'title' => $category->name, 'subtitle' => $category->meta_description],
        ['type' => 'product_grid', 'title' => 'Planning and event-day coordination', 'columns' => 3],
    ];
}

echo TemplateResponse::render(__DIR__ . "/index.twig", [
    'category' => $category,
    'package_prices' => $packagePrices,
    'proposal_services' => $proposalServices,
    'coordinator_slug' => VnvProductionCatalog::PACKAGE_SLUGS['day-coordinator'],
    'planning_packages' => $proposalServices ? array_column(array_intersect_key(VnvProductionCatalog::services(), VnvProductionCatalog::PACKAGE_SLUGS), null, 'product_slug') : [],
    'products' => $products,
    'blocks' => $blocks
]);
