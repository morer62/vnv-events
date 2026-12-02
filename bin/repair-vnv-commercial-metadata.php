<?php
declare(strict_types=1);

use App\Utils\SiteContext;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

if (array_slice($argv, 1) !== ['--apply']) {
    fwrite(STDERR, "Usage: php bin/repair-vnv-commercial-metadata.php --apply\n");
    exit(1);
}

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
Dotenv\Dotenv::createImmutable($root)->safeLoad();
if (SiteContext::siteKey() !== SiteContext::DEFAULT_SITE_KEY || SiteContext::businessOwnerId() !== 2) {
    fwrite(STDERR, "The repair is only for the VNV Events catalog.\n");
    exit(1);
}

$db = new PDO($_ENV['DATABASE_URL']);
$db->beginTransaction();
try {
    $locationSlug = 'crepes-catering-surfside';
    $location = $db->prepare("SELECT id, body_html FROM cms_contents
        WHERE id_owner = 2 AND site_key = 'vnvevents' AND slug = :slug FOR UPDATE");
    $location->execute(['slug' => $locationSlug]);
    $locations = $location->fetchAll(PDO::FETCH_ASSOC);
    if (count($locations) !== 1) {
        throw new RuntimeException('Surfside landing record does not match the audit.');
    }
    $body = (string)$locations[0]['body_html'];
    $fixedBody = str_replace('"@type":"Question":""', '"@type":"Question"', $body);
    preg_match_all('~<script\b[^>]*type=["\x27]application/ld\+json["\x27][^>]*>(.*?)</script>~is', $fixedBody, $schemas);
    if (!$schemas[1]) {
        throw new RuntimeException('The Surfside landing has unexpected structured data.');
    }
    foreach ($schemas[1] as $schema) {
        json_decode($schema, true, 512, JSON_THROW_ON_ERROR);
    }
    if ($fixedBody !== $body) {
        $update = $db->prepare("UPDATE cms_contents SET body_html = :body
            WHERE id = :id AND id_owner = 2 AND site_key = 'vnvevents'");
        $update->execute(['body' => $fixedBody, 'id' => $locations[0]['id']]);
    }

    $productSlug = 'luxury-table-decoration-service-price-per-hour';
    $product = $db->prepare("SELECT id, description FROM store_products
        WHERE id_owner = 2 AND site_key = 'vnvevents' AND slug = :slug FOR UPDATE");
    $product->execute(['slug' => $productSlug]);
    $products = $product->fetchAll(PDO::FETCH_ASSOC);
    if (count($products) !== 1) {
        throw new RuntimeException('Table decoration listing does not match the audit.');
    }
    $description = (string)$products[0]['description'];
    $fixedDescription = preg_replace('~(<\/?)h1(?=[\s>])~i', '$1h2', $description, -1, $headings);
    if ($fixedDescription === null || !in_array($headings, [0, 2], true)) {
        throw new RuntimeException('The table decoration listing has unexpected heading markup.');
    }
    if ($fixedDescription !== $description) {
        $update = $db->prepare("UPDATE store_products SET description = :description
            WHERE id = :id AND id_owner = 2 AND site_key = 'vnvevents'");
        $update->execute(['description' => $fixedDescription, 'id' => $products[0]['id']]);
    }
    $db->commit();
    echo "Surfside structured data and table decoration heading verified.\n";
} catch (Throwable $error) {
    $db->rollBack();
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
