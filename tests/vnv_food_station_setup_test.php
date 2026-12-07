<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';
// Local worktrees share vendor via a junction to the primary checkout.
require_once dirname(__DIR__) . '/src/Services/VnvFoodStationSetupPolicy.php';

use App\Services\VnvFoodStationSetupPolicy as Policy;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

$assert = static function (bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
};

$catalog = require dirname(__DIR__) . '/config/vnv-commercial.php';
$stationSlugs = $catalog['gourmet-hospitality']['subdivisions']['live-food-stations']['products'];
foreach ($stationSlugs as $slug) {
    $assert(in_array($slug, Policy::PRODUCT_SLUGS, true), "Missing station product: $slug");
}
foreach (['hors-doeuvres-21-77-per-guest-min-25', 'brunch-specials', 'luxury-caviar-bar-experience'] as $slug) {
    $assert(in_array($slug, Policy::PRODUCT_SLUGS, true), "Missing food station format: $slug");
}
$assert(!in_array('corporate-boxed-meals', Policy::PRODUCT_SLUGS, true), 'Boxed meals must not inherit station setup terms.');
$previous = '<p>' . Policy::LEGACY_SETUP_SENTENCE . ' A 50% deposit is required.</p>';
$next = Policy::replaceLegacySetupText($previous);
$assert(str_contains($next, Policy::PUBLIC_MESSAGE), 'Approved station setup copy was not inserted.');
$assert(str_contains($next, 'A 50% deposit is required.'), 'Unrelated product terms were changed.');
$assert(Policy::replaceLegacySetupText($next) === $next, 'Product-description update must be idempotent.');

$twig = new Environment(new FilesystemLoader(dirname(__DIR__) . '/src/views'), ['cache' => false]);
foreach (['path', 'asset_for', 'trans'] as $name) {
    $twig->addFunction(new TwigFunction($name, static fn (...$arguments) => (string)($arguments[0] ?? '')));
}
$twig->registerUndefinedFunctionCallback(static fn (string $name) => new TwigFunction($name, static fn () => ''));
foreach ([
    'templates/components/vnvFoodStationSetupNotice.html.twig',
    'templates/pages/cateringServiceLanding.twig',
    'templates/pages/vnv-commercial-offer.twig',
    'templates/pages/vnv-service-division.twig',
    'public/pages/product/index.twig',
    'public/pages/product-category/commercial.twig',
    'public/pages/store-categories/index.twig',
    'public/pages/catering-stations-south-florida/index.twig',
    'public/pages/vnv-gourmet/index.twig',
    'public/pages/faq/index.twig',
] as $template) {
    $twig->load($template);
}

echo "VNV food-station setup policy and Twig compilation passed.\n";
