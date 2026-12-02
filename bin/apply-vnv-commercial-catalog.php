<?php
declare(strict_types=1);

use App\Services\SeoFilesGeneratorService;
use App\Utils\SiteContext;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

$action = $argv[1] ?? '';
if (count($argv) !== 2 || !in_array($action, ['--apply', '--sitemaps'], true)) {
    fwrite(STDERR, "Usage: php bin/apply-vnv-commercial-catalog.php --apply|--sitemaps\n");
    exit(1);
}

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
Dotenv\Dotenv::createImmutable($root)->safeLoad();

if (
    SiteContext::siteKey() !== SiteContext::DEFAULT_SITE_KEY
    || SiteContext::businessOwnerId() !== SiteContext::DEFAULT_BUSINESS_OWNER_ID
) {
    fwrite(STDERR, "This release belongs to the VNV Events catalog.\n");
    exit(1);
}

if ($action === '--sitemaps') {
    $generator = new SeoFilesGeneratorService();
    foreach (['sitemap_pages', 'sitemap_store', 'sitemap_locations'] as $target) {
        $result = $generator->generate($target);
        printf("%s: %s (%d URLs)\n", $target, $result['status'], $result['items_count']);
        if ($result['status'] !== 'success') {
            exit(1);
        }
    }
    exit(0);
}

$expected = [
    'artisan-burger-station' => [19.00, 'SERVICE', 'catering-services'],
    'corporate-boxed-meals' => [13.50, 'DELIVERY', 'catering-services'],
    'immersive-photo-rooms' => [1000.00, 'SERVICE', 'balloons-and-flower'],
];
$sql = file_get_contents($root . '/db/20261202_vnv_commercial_quote_products.sql');
if ($sql === false) {
    throw new RuntimeException('VNV commercial catalog migration is missing.');
}
$statements = preg_split('/;\s*(?:\r?\n|$)/', trim($sql), -1, PREG_SPLIT_NO_EMPTY);
$db = new PDO($_ENV['DATABASE_URL']);
$db->beginTransaction();
try {
    foreach ($statements as $statement) {
        $db->exec($statement);
    }
    $check = $db->prepare("
        SELECT p.price, p.fulfillment_type, p.purchase_mode, p.allow_immediate_payment,
               p.site_key, p.is_public, p.status,
               EXISTS (
                   SELECT 1 FROM store_products_categories pc
                   JOIN store_categories c ON c.id = pc.id_category
                   WHERE pc.id_product = p.id AND pc.id_owner = p.id_owner
                     AND c.id_owner = p.id_owner AND c.site_key = p.site_key AND c.slug = :category
               ) AS has_category
        FROM store_products p
        WHERE p.id_owner = 2 AND p.site_key IN ('vnvevents', 'shared', 'global', 'all_sites')
          AND p.slug = :slug
    ");
    foreach ($expected as $slug => [$price, $fulfillment, $category]) {
        $check->execute(['slug' => $slug, 'category' => $category]);
        $rows = $check->fetchAll(PDO::FETCH_ASSOC);
        if (count($rows) !== 1) {
            throw new RuntimeException("Expected one scoped catalog product for $slug.");
        }
        $product = $rows[0];
        if (
            (float) $product['price'] !== $price || $product['fulfillment_type'] !== $fulfillment
            || $product['purchase_mode'] !== 'REQUEST' || (int) $product['allow_immediate_payment'] !== 0
            || $product['site_key'] !== 'vnvevents' || (int) $product['is_public'] !== 1
            || $product['status'] !== 'ACTIVE' || (int) $product['has_category'] !== 1
        ) {
            throw new RuntimeException("Unexpected price, checkout mode or category for $slug.");
        }
    }
    $db->commit();
    echo "Three VNV quote-only products verified.\n";
} catch (Throwable $error) {
    $db->rollBack();
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
