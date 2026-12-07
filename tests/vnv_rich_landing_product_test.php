<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/src/Services/VnvRichLandingProductData.php';
require_once dirname(__DIR__) . '/src/Services/VnvCommercialCatalog.php';

use App\Services\VnvCommercialCatalog;
use App\Services\VnvRichLandingProductData;

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$dessert = (object)[
    'slug' => 'd-e-s-s-e-r-t-s-19-00-per-guest-min-25',
    'product_type' => 'VARIABLE',
    'name' => 'Desserts $21.77 Per guest (Min 25)',
    'short_description' => 'Each package includes a 6-ft decorated sweet table.',
    'variations' => [],
];
$dessertVariations = [
    (object)['name' => '1 Additional', 'price' => '3.00', 'promo_price' => '3.00', 'status' => 'ACTIVE'],
    (object)['name' => 'Dessert Station (7 units per Guest)', 'price' => '21.77', 'promo_price' => '21.77', 'status' => 'ACTIVE'],
];
$result = VnvRichLandingProductData::resolve($dessert, 'Dessert Station (7 units per Guest)', $dessertVariations);
check($result['price'] === 21.77, 'An add-on must not become the base price.');
check($result['minimum_guests'] === 25, 'Minimum must be read from the product.');
check($result['unit'] === 'per guest', 'Unit must be read from the product.');
check(str_contains($result['included_text'], '6-ft'), 'Only a published inclusion is displayed.');
$dessert->variations = $dessertVariations;
$dessertDisplay = VnvCommercialCatalog::displayProduct($dessert);
check($dessertDisplay['price'] === 'From $21.77 per guest', 'The product card must not advertise the $3 add-on.');
check($dessertDisplay['minimum'] === '25-guest minimum', 'The product card must use the same minimum.');
check(VnvRichLandingProductData::contextForProduct($dessert)['url'] === 'dessert-station-catering-south-florida/', 'The product needs its reciprocal landing link.');

$brunch = (object)[
    'slug' => 'brunch-specials',
    'product_type' => 'VARIABLE',
    'name' => 'Brunch Specials (25-guest minimum)',
    'description' => 'Select Two (2) Stations for $35.00/guest or Three (3) for $40.00',
    'short_description' => 'Guests enjoy a buffet-style selection.',
    'variations' => [],
];
$brunchVariations = [
    (object)['name' => 'Three (3) Stations', 'price' => '40.00', 'status' => 'ACTIVE'],
    (object)['name' => 'Two (2) Stations', 'price' => '35.00', 'status' => 'ACTIVE'],
];
$result = VnvRichLandingProductData::resolve($brunch, 'Two (2) Stations', $brunchVariations);
check($result['price'] === 35.0, 'Brunch must use its base Store variation.');
check($result['minimum_guests'] === 25, 'Brunch minimum must be read from its product.');
check($result['included_text'] === null, 'Unspecified inclusions must be omitted.');
$brunch->variations = $brunchVariations;
$brunchDisplay = VnvCommercialCatalog::displayProduct($brunch);
check($brunchDisplay['price'] === 'From $35 per guest', 'Brunch card must use the Store base option.');
check($brunchDisplay['minimum'] === '25-guest minimum', 'Brunch card must use the Store minimum.');

$missing = VnvRichLandingProductData::resolve(null, 'Two (2) Stations');
check($missing['price'] === null && $missing['minimum_guests'] === null, 'Missing Store data must not fall back to a hardcoded price.');

echo "VNV rich landing product tests passed.\n";
