<?php
declare(strict_types=1);

use App\Utils\SiteContext;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

$action = $argv[1] ?? '--check';
if (!in_array($action, ['--check', '--apply', '--rollback'], true)) {
    fwrite(STDERR, "Usage: php bin/update-vnv-set-space-product-images.php [--check|--apply|--rollback]\n");
    exit(1);
}

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
Dotenv\Dotenv::createImmutable($root)->safeLoad();
if (SiteContext::siteKey() !== SiteContext::DEFAULT_SITE_KEY || SiteContext::businessOwnerId() !== 2) {
    fwrite(STDERR, "This update is only for the VNV Events catalog.\n");
    exit(1);
}

$images = [
    'custom-foam-board-or-fabric-backdrops' => [
        'id' => 48,
        'old' => 'https://res.cloudinary.com/djlzi8bdv/image/upload/v1776807472/store-products/35a7401a-04d7-4488-8dd1-7d57e1defdf1.webp',
        'new' => 'https://vnvevents.com/assets/images/commercial-2027/printed-backdrop-natural.webp',
        'file' => $root . '/public/assets/images/commercial-2027/printed-backdrop-natural.webp',
    ],
    'fabric-ceiling-draping-price-per-linear-foot' => [
        'id' => 53,
        'old' => 'https://res.cloudinary.com/djlzi8bdv/image/upload/v1776882695/store-products/234db743-003a-4b34-a9e2-584f158a3205.png',
        'new' => 'https://vnvevents.com/assets/images/commercial-2027/ceiling-draping-natural.webp',
        'file' => $root . '/public/assets/images/commercial-2027/ceiling-draping-natural.webp',
    ],
];

foreach ($images as $image) {
    if (!is_file($image['file'])) {
        fwrite(STDERR, "The replacement image is missing: {$image['file']}\n");
        exit(1);
    }
}

$db = new PDO($_ENV['DATABASE_URL'], options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$write = $action !== '--check';
if ($write) {
    $db->beginTransaction();
}

try {
    $select = $db->prepare('SELECT id, main_image FROM store_products WHERE id_owner = 2 AND site_key = \'vnvevents\' AND slug = :slug' . ($write ? ' FOR UPDATE' : ''));
    $update = $db->prepare('UPDATE store_products SET main_image = :replacement WHERE id = :id AND id_owner = 2 AND site_key = \'vnvevents\' AND main_image = :expected');
    foreach ($images as $slug => $image) {
        $select->execute(['slug' => $slug]);
        $rows = $select->fetchAll(PDO::FETCH_ASSOC);
        if (count($rows) !== 1 || (int)$rows[0]['id'] !== $image['id']) {
            throw new RuntimeException("Product identity did not match for {$slug}.");
        }

        $expected = $action === '--rollback' ? $image['new'] : $image['old'];
        $replacement = $action === '--rollback' ? $image['old'] : $image['new'];
        $current = (string)$rows[0]['main_image'];
        if ($current === $replacement) {
            echo "{$slug}: already at target image.\n";
            continue;
        }
        if ($current !== $expected) {
            throw new RuntimeException("Unexpected current image for {$slug}; nothing was changed.");
        }
        if (!$write) {
            echo "{$slug}: ready to update.\n";
            continue;
        }

        $update->execute(['replacement' => $replacement, 'expected' => $expected, 'id' => $image['id']]);
        if ($update->rowCount() !== 1) {
            throw new RuntimeException("Concurrent image change detected for {$slug}; rolling back.");
        }
        echo "{$slug}: image updated.\n";
    }
    if ($write) {
        $db->commit();
    }
} catch (Throwable $error) {
    if ($write && $db->inTransaction()) {
        $db->rollBack();
    }
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
