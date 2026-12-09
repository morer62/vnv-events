<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/Services/VnvCommercialCatalog.php';

use App\Services\VnvCommercialCatalog;

$root = dirname(__DIR__);
$template = file_get_contents($root . '/src/views/public/pages/set-space-design-south-florida/index.twig');
$controller = file_get_contents($root . '/src/views/public/pages/set-space-design-south-florida/index.php');
$autoload = getenv('VNV_TEST_AUTOLOAD') ?: $root . '/vendor/autoload.php';
if (is_file($autoload)) {
    require $autoload;
    $twig = new Twig\Environment(new Twig\Loader\FilesystemLoader($root . '/src/views'));
    $twig->addFunction(new Twig\TwigFunction('asset_for', static fn (string $path): string => $path));
    $twig->addFunction(new Twig\TwigFunction('path', static fn (string $path): string => $path));
    $twig->parse($twig->tokenize(new Twig\Source($template, 'public/pages/set-space-design-south-florida/index.twig')));
}

assert(substr_count($template, '<h1>') === 1);
assert(str_contains($template, '<h1>Set &amp; Space Design</h1>'));
assert(str_contains($template, 'vnv-division-grid--visual'));
assert(substr_count($template, 'class="vnv-division-card"') === 4);
assert(str_contains($template, 'vnv-set-space-know__grid'));
assert(substr_count($template, 'class="vnv-set-space-know__card"') === 4);
assert(str_contains($template, '.vnv-set-space-page .vnv-set-space-know'));
assert(str_contains($template, 'Foam board or fabric with your design. Quoted per project.'));
$printedBackdrop = (object) [
    'slug' => 'custom-foam-board-or-fabric-backdrops',
    'name' => 'Custom Foam Board or Fabric Backdrops',
    'product_type' => 'VARIABLE',
    'is_variable' => true,
    'min_price' => 160,
    'max_price' => 250,
];
$display = VnvCommercialCatalog::displayProduct($printedBackdrop);
assert($display['quote_only']);
assert($display['price'] === 'Quoted per project');
assert($display['options'] === []);
assert(str_contains($template, 'product_prices.drapes'));
assert(str_contains($template, 'product_prices.ceiling'));
assert(str_contains($template, 'product-category/backdrops-scenic-design/'));
assert(str_contains($template, 'product-category/event-branding-printing/'));
assert(str_contains($template, 'data-vnv-open-request'));
assert(str_contains($template, "assets/images/commercial-2027/printed-backdrop-natural.webp"));
assert(str_contains($template, "assets/images/commercial-2027/ceiling-draping-natural.webp"));
assert(is_file($root . '/public/assets/images/commercial-2027/printed-backdrop-natural.webp'));
assert(is_file($root . '/public/assets/images/commercial-2027/ceiling-draping-natural.webp'));
assert(substr_count($template, '<small>Concept image</small>') === 3);
assert(str_contains($controller, 'getPublicBySlug'));
assert(str_contains($controller, "'@type' => 'FAQPage'"));
assert(str_contains($controller, "'@type' => 'Service'"));
assert(str_contains($controller, 'Not always. We confirm installation availability'));
assert(str_contains($controller, "'canonical' => \$baseUrl . '/' . \$pagePath"));
assert(VnvCommercialCatalog::divisionLanding('visual-experiences')['cards'][1]['url'] === 'set-space-design-south-florida/');

echo "Set & Space Design contract passed.\n";
