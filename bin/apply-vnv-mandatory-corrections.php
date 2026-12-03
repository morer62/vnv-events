<?php
declare(strict_types=1);

use App\Services\VnvCommercialCatalog;
use App\Utils\SiteContext;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}
$action = $argv[1] ?? '';
if (count($argv) !== 2 || !in_array($action, ['--apply', '--backup'], true)) {
    fwrite(STDERR, "Usage: php bin/apply-vnv-mandatory-corrections.php --apply|--backup\n");
    exit(1);
}

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
Dotenv\Dotenv::createImmutable($root)->safeLoad();
if (SiteContext::siteKey() !== SiteContext::DEFAULT_SITE_KEY || SiteContext::businessOwnerId() !== 2) {
    throw new RuntimeException('This migration is restricted to the VNV Events catalog.');
}

$db = new PDO($_ENV['DATABASE_URL']);
if ($action === '--backup') {
    $data = [
        'store_categories' => $db->query("SELECT * FROM store_categories WHERE id_owner=2 AND site_key='vnvevents'")->fetchAll(PDO::FETCH_ASSOC),
        'store_products_categories' => $db->query("SELECT pc.* FROM store_products_categories pc JOIN store_products p ON p.id=pc.id_product WHERE pc.id_owner=2 AND p.id_owner=2 AND p.site_key='vnvevents'")->fetchAll(PDO::FETCH_ASSOC),
        'store_orders_schema' => $db->query('SHOW CREATE TABLE store_orders')->fetch(PDO::FETCH_NUM)[1],
    ];
    $file = dirname($root, 2) . '/.vnv-commercial-backup-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.json';
    $previousMask = umask(0077);
    try {
        $payload = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
        if (file_put_contents($file, $payload, LOCK_EX) !== strlen($payload)) {
            throw new RuntimeException('The VNV categorization backup could not be written.');
        }
    } finally {
        umask($previousMask);
    }
    echo "Private backup verified for VNV category links and the Store Orders schema.\n";
    exit(0);
}
if ($db->query("SHOW COLUMNS FROM store_orders LIKE 'operational_order_type'")->fetch() === false) {
    $db->exec(file_get_contents($root . '/db/20261202_vnv_manual_food_orders.sql'));
}

$insert = $db->prepare("INSERT INTO store_categories (id_owner, site_key, name, slug, status)
    SELECT 2, 'vnvevents', :name, :new_slug, 'ACTIVE'
    WHERE NOT EXISTS (SELECT 1 FROM store_categories c WHERE c.id_owner=2 AND c.site_key='vnvevents' AND c.slug=:existing_slug)");
$findCategory = $db->prepare("SELECT id FROM store_categories WHERE id_owner=2 AND site_key='vnvevents' AND slug=:slug AND status='ACTIVE'");
$findProduct = $db->prepare("SELECT id FROM store_products WHERE id_owner=2 AND site_key='vnvevents' AND slug=:slug");
$link = $db->prepare("INSERT INTO store_products_categories (id_owner,id_product,id_category)
    SELECT 2,:product,:category WHERE NOT EXISTS (
        SELECT 1 FROM store_products_categories pc
        WHERE pc.id_owner=2 AND pc.id_product=:existing_product AND pc.id_category=:existing_category
    )");

$required = [
    'led-screen-rental-high-definition-displays-for-your-event' => 'led-digital-experiences',
    'event-add-ons-dancing-on-the-clouds' => 'lighting-special-effects',
    'moving-head-wash-light-led' => 'lighting-special-effects',
    'event-add-ons-monogram-projection' => 'lighting-special-effects',
    'fog-and-bubble-machine' => 'lighting-special-effects',
    'uplighting-rental-min-6' => 'lighting-special-effects',
    'event-add-ons-confetti-cannons' => 'lighting-special-effects',
    'event-add-ons-cold-spark-machines' => 'lighting-special-effects',
    'event-add-ons-co2-cannons' => 'lighting-special-effects',
];

$db->beginTransaction();
try {
    $checked = [];
    $added = 0;
    foreach (VnvCommercialCatalog::divisions() as $division) {
        foreach ($division['subdivisions'] as $slug => $category) {
            if (!$category['products'] && !str_starts_with($category['url'], 'product-category/')) {
                continue;
            }
            $insert->execute(['name' => $category['name'], 'new_slug' => $slug, 'existing_slug' => $slug]);
            $findCategory->execute(['slug' => $slug]);
            $ids = $findCategory->fetchAll(PDO::FETCH_COLUMN);
            if (count($ids) !== 1) {
                throw new RuntimeException("Expected one active VNV category for $slug.");
            }
            $categoryId = (int)$ids[0];
            foreach ($category['products'] as $productSlug) {
                $findProduct->execute(['slug' => $productSlug]);
                $products = $findProduct->fetchAll(PDO::FETCH_COLUMN);
                if (count($products) > 1) {
                    throw new RuntimeException("Duplicate VNV product slug $productSlug.");
                }
                if (!$products) {
                    continue;
                }
                $productId = (int)$products[0];
                $link->execute(['product' => $productId, 'category' => $categoryId, 'existing_product' => $productId, 'existing_category' => $categoryId]);
                $added += $link->rowCount();
                if (($required[$productSlug] ?? null) === $slug) {
                    $checked[$productSlug] = true;
                }
            }
        }
    }
    if (count($checked) !== count($required)) {
        throw new RuntimeException('One or more required VNV reclassifications were not found.');
    }
    $db->commit();
    printf("%d required visual reclassifications verified, %d category links added.\n", count($checked), $added);
} catch (Throwable $error) {
    $db->rollBack();
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
