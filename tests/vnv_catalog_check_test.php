<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/Services/VnvCatalogCheck.php';

use App\Services\VnvCatalogCheck;

function expect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$dsn = 'sqlite:file:vnv_catalog_check_fixture?mode=memory&cache=shared';
$fixture = new PDO($dsn);
$fixture->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$fixture->exec('CREATE TABLE store_products (id INTEGER PRIMARY KEY, id_owner INTEGER, site_key TEXT, name TEXT, slug TEXT, price REAL, promo_price REAL, product_type TEXT, main_image TEXT, status TEXT, is_public INTEGER)');
$fixture->exec('CREATE TABLE store_product_variations (id INTEGER PRIMARY KEY, id_product INTEGER, price REAL, promo_price REAL, status TEXT)');
$fixture->exec("INSERT INTO store_products VALUES (1,2,'vnvevents','Unlisted Service','unlisted-service',40,NULL,'VARIABLE','', 'ACTIVE',1)");
$fixture->exec("INSERT INTO store_product_variations VALUES (1,1,40,NULL,'ACTIVE')");
$fixture->exec("INSERT INTO store_product_variations VALUES (2,1,3,NULL,'INACTIVE')");
$fixture->exec("INSERT INTO store_products VALUES (2,2,'vnvevents','Pasta Station','pasta-station',0,NULL,'VARIABLE','assets/images/service_photos/pasta_station_1.webp','ACTIVE',1)");
$fixture->exec("INSERT INTO store_product_variations VALUES (3,2,19,NULL,'ACTIVE')");
$fixture->exec("INSERT INTO store_product_variations VALUES (4,2,3,NULL,'ACTIVE')");
$before = (int)$fixture->query('SELECT COUNT(*) FROM store_products')->fetchColumn();
$prior = $_ENV['DATABASE_URL'] ?? null;
$_ENV['DATABASE_URL'] = $dsn;
ob_start();
$status = (new VnvCatalogCheck(dirname(__DIR__), true, true))->run();
$report = ob_get_clean();
if ($prior === null) unset($_ENV['DATABASE_URL']); else $_ENV['DATABASE_URL'] = $prior;

expect($status === 1, 'Known gaps must make the check fail');
for ($rule = 1; $rule <= 12; $rule++) {
    expect((bool)preg_match('/^[✅❌] ' . $rule . '\. /mu', $report), 'Rule ' . $rule . ' is missing');
}
expect(str_contains($report, '/product/unlisted-service is published but absent'), 'Published-but-unlisted product was not detected');
expect(str_contains($report, '/product/unlisted-service has 0 division/subpillar assignments'), 'Missing assignment was not detected');
expect(str_contains($report, '/product/unlisted-service has no verifiable photograph provenance'), 'Photo provenance was not detected');
expect(str_contains($report, '/product/pasta-station catalog price $19 differs from raw Store base $3'), 'Add-on contamination of raw From price was not detected');
expect(!str_contains($report, 'DATABASE_URL is not configured'), 'Fixture database was not read');
expect((int)$fixture->query('SELECT COUNT(*) FROM store_products')->fetchColumn() === $before, 'Checker changed products');
expect((int)$fixture->query('SELECT COUNT(*) FROM store_product_variations')->fetchColumn() === 4, 'Checker changed variations');

echo "vnv_catalog_check_test: OK\n";
