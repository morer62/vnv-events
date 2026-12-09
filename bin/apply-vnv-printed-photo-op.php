<?php
declare(strict_types=1);

use App\Utils\SiteContext;

if (PHP_SAPI !== 'cli' || ($argv[1] ?? '') !== '--apply' || count($argv) !== 2) {
    fwrite(STDERR, "Usage: php bin/apply-vnv-printed-photo-op.php --apply\n");
    exit(1);
}

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
Dotenv\Dotenv::createImmutable($root)->safeLoad();

if (
    SiteContext::siteKey() !== SiteContext::DEFAULT_SITE_KEY
    || SiteContext::businessOwnerId() !== SiteContext::DEFAULT_BUSINESS_OWNER_ID
) {
    fwrite(STDERR, "This product belongs only to the VNV Events Store.\n");
    exit(1);
}

$slug = 'printed-photo-op-backdrop-floor-graphic';
$image = '/assets/images/commercial-2027/printed-photo-op-concept.webp';
$db = new PDO((string) $_ENV['DATABASE_URL'], null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->beginTransaction();
try {
    $categoryQuery = $db->prepare("SELECT id FROM store_categories WHERE id_owner = 2 AND site_key = 'vnvevents' AND slug = 'event-branding-printing' LIMIT 1");
    $categoryQuery->execute();
    $categoryId = $categoryQuery->fetchColumn();
    if ($categoryId === false) {
        throw new RuntimeException('The Event Branding & Printing Store category is missing.');
    }

    $productQuery = $db->prepare("SELECT id, price, status, is_public, purchase_mode, main_image FROM store_products WHERE id_owner = 2 AND site_key = 'vnvevents' AND slug = :slug FOR UPDATE");
    $productQuery->execute(['slug' => $slug]);
    $product = $productQuery->fetch(PDO::FETCH_ASSOC);
    if ($product === false) {
        $insert = $db->prepare("INSERT INTO store_products
            (id_owner, site_key, slug, name, short_description, description,
             product_type, price, currency_code, is_public, status, purchase_mode,
             allow_immediate_payment, allow_recurring_purchase, fulfillment_type,
             product_role, main_image)
            VALUES
            (2, 'vnvevents', :slug, 'Printed Photo Op (Backdrop + Floor Graphic)',
             'Fabric backdrop, floor graphic and printed drapes designed as one scene.',
             'A coordinated printed photo spot with a fabric backdrop, floor graphic and printed drapes. Tell us your theme, artwork and venue; we confirm the final scope, production and any delivery or installation fee in your quote. The image is an AI-generated concept, not a photograph of completed work.',
             'FIXED', 450.00, 'USD', 1, 'ACTIVE', 'REQUEST', 0, 0, 'SERVICE', 'MAIN', :image)");
        $insert->execute(['slug' => $slug, 'image' => $image]);
        $productId = (int) $db->lastInsertId();
    } else {
        if (
            (float) $product['price'] !== 450.0
            || $product['status'] !== 'ACTIVE'
            || (int) $product['is_public'] !== 1
            || $product['purchase_mode'] !== 'REQUEST'
            || $product['main_image'] !== $image
        ) {
            throw new RuntimeException('Existing Printed Photo Op differs from the approved product; no changes made.');
        }
        $productId = (int) $product['id'];
    }

    $link = $db->prepare("INSERT INTO store_products_categories (id_owner, id_product, id_category)
        SELECT 2, :product_id, :category_id
        WHERE NOT EXISTS (SELECT 1 FROM store_products_categories WHERE id_owner = 2 AND id_product = :existing_product_id AND id_category = :existing_category_id)");
    $link->execute([
        'product_id' => $productId,
        'category_id' => (int) $categoryId,
        'existing_product_id' => $productId,
        'existing_category_id' => (int) $categoryId,
    ]);

    $media = $db->prepare("INSERT INTO store_product_media
        (id_owner, site_key, id_product, slot, image_url, alt_text, is_real_photo, status, sort_order)
        SELECT 2, 'vnvevents', :product_id, 'HERO', :image,
               'Concept image of a printed backdrop, fabric drape and floor graphic', 0, 'ACTIVE', 10
        WHERE NOT EXISTS (SELECT 1 FROM store_product_media WHERE id_owner = 2 AND site_key = 'vnvevents' AND id_product = :existing_product_id AND slot = 'HERO')");
    $media->execute(['product_id' => $productId, 'image' => $image, 'existing_product_id' => $productId]);

    $db->commit();
    echo "VNV Printed Photo Op verified: product {$productId}, $450, quote-only, Event Branding & Printing.\n";
} catch (Throwable $error) {
    $db->rollBack();
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
