<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/Services/VnvCommercialCatalog.php';

use App\Services\VnvCommercialCatalog;

$root = dirname(__DIR__);
$template = file_get_contents($root . '/src/views/public/pages/event-branding-printing-south-florida/index.twig');
$controller = file_get_contents($root . '/src/views/public/pages/event-branding-printing-south-florida/index.php');
$autoload = getenv('VNV_TEST_AUTOLOAD') ?: $root . '/vendor/autoload.php';
if (is_file($autoload)) {
    require $autoload;
    $twig = new Twig\Environment(new Twig\Loader\FilesystemLoader($root . '/src/views'));
    $twig->addFunction(new Twig\TwigFunction('asset_for', static fn (string $path): string => $path));
    $twig->addFunction(new Twig\TwigFunction('path', static fn (string $path): string => $path));
    $twig->parse($twig->tokenize(new Twig\Source($template, 'public/pages/event-branding-printing-south-florida/index.twig')));
}

assert(substr_count($template, '<h1>') === 1);
assert(str_contains($template, '<h1>Event Branding &amp; Printing</h1>'));
assert(substr_count($template, 'class="vnv-division-card"') === 4);
assert(str_contains($template, 'product_prices.photo_op.base'));
assert(str_contains($template, 'product_slugs.photo_op'));
assert(str_contains($template, 'What we can print'));
assert(str_contains($template, 'How it works'));
assert(str_contains($template, 'Concept image'));
assert(str_contains($template, 'assets/images/commercial-2027/printed-photo-op-concept-v2.webp'));
assert(str_contains($controller, 'assets/images/commercial-2027/printed-photo-op-concept-v2.webp'));
assert(is_file($root . '/public/assets/images/commercial-2027/printed-photo-op-concept-v2.webp'));
assert(str_contains($template, 'assets/images/commercial-2027/seating-chart-concept.webp'));
assert(str_contains($template, "product_prices.neon.small"));
assert(str_contains($template, "product_prices.boards.base"));
assert(str_contains($template, "product_prices.floor['8x8']"));
assert(str_contains($template, "product-category/event-branding-printing/"));
assert(str_contains($template, "set-space-design-south-florida/"));
assert(str_contains($template, 'data-vnv-open-request'));
assert(str_contains($template, 'Concept image'));
assert(str_contains($controller, 'getPublicBySlug'));
assert(str_contains($controller, 'getActiveByProduct'));
assert(str_contains($controller, "'@type' => 'FAQPage'"));
assert(str_contains($controller, "'@type' => 'Service'"));
assert(str_contains($controller, "What's a printed photo op?"));
assert(str_contains($controller, 'Can I keep the printed backdrop?'));
assert(str_contains($controller, "'og_image_alt' => 'Concept image"));
assert(str_contains($controller, 'Delivery and installation are available; we confirm scope and any fee'));
assert(str_contains($controller, "'canonical' => \$baseUrl . '/' . \$pagePath"));
assert(VnvCommercialCatalog::divisionLanding('visual-experiences')['cards'][3]['url'] === 'event-branding-printing-south-florida/');

echo "Event Branding & Printing contract passed.\n";
