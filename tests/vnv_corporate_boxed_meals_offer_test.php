<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$offers = require $root . '/config/vnv-commercial-offers.php';
$boxed = $offers['corporate-boxed-meals-south-florida'] ?? null;
if (!is_array($boxed) || $boxed['product'] !== 'corporate-boxed-meals') {
    throw new RuntimeException('Corporate Boxed Meals must resolve its price from the official Store product.');
}
if (isset($boxed['price']) || ($boxed['price_unit'] ?? null) !== 'per person') {
    throw new RuntimeException('The landing must not hardcode a boxed-meals base price.');
}
$expected = ['appetizer-box-breakfast-brunch', 'appetizer-box', 'dessert-box'];
if (array_column($boxed['menu_cards'] ?? [], 'product') !== $expected) {
    throw new RuntimeException('Shared boxes must link to the three published Store products in order.');
}
$template = file_get_contents($root . '/src/views/public/pages/corporate-boxed-meals-south-florida/index.twig');
$renderer = file_get_contents($root . '/src/Services/PublicCommercialOfferPage.php');
if ($template === false || $renderer === false
    || !str_contains($template, 'offer_menu_cards')
    || !str_contains($renderer, 'getEffectivePrice($menuProduct)')
    || str_contains($template, '$13.50')
    || str_contains($template, 'vnv-events-entree-sides-from-18-00-per-guest-min-25')) {
    throw new RuntimeException('The landing must use Store pricing and the approved product links.');
}
if (($boxed['meta_title'] ?? null) !== 'Corporate Boxed Meals in South Florida | VNV Gourmet'
    || ($boxed['headline_start'] ?? null) !== 'Lunch for the whole team,'
    || ($boxed['headline_emphasis'] ?? null) !== 'one box'
    || ($boxed['headline_end'] ?? null) !== 'each') {
    throw new RuntimeException('The existing title or H1 changed.');
}
if (count($boxed['faq'] ?? []) !== 6
    || count($boxed['details'] ?? []) !== 3
    || count($boxed['good_to_know'] ?? []) !== 6
    || !str_contains($template, 'offer_faq_schema|json_encode|raw')
    || !str_contains($renderer, "'mainEntity' => array_map")) {
    throw new RuntimeException('Boxed meal sections and FAQ JSON-LD must match the approved copy.');
}
foreach (['vnv-division-hero', 'vnv-division-section', 'vnv-division-card', 'vnv-division-button--gold', 'data-vnv-open-request', 'publicEventRequestModal.html.twig'] as $required) {
    if (!str_contains($template, $required)) {
        throw new RuntimeException("Missing shared presentation or request flow: {$required}");
    }
}
if (str_contains($template, '<style>') || str_contains($template, '/api/public/event-request-new')) {
    throw new RuntimeException('This landing must reuse existing styles and the existing request form.');
}

require_once $root . '/src/Services/PublicCommercialOfferPage.php';
$format = new ReflectionMethod(App\Services\PublicCommercialOfferPage::class, 'formatAmount');
if ($format->invoke(null, 13.50) !== '13.50' || $format->invoke(null, 79.00) !== '79') {
    throw new RuntimeException('Store prices must retain meaningful cents without adding .00.');
}

$autoload = getenv('VNV_VENDOR_AUTOLOAD') ?: $root . '/vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;
    $twig = new Twig\Environment(new Twig\Loader\FilesystemLoader($root . '/src/views'));
    foreach (['asset_for', 'path'] as $name) {
        $twig->addFunction(new Twig\TwigFunction($name, static fn () => ''));
    }
    $source = new Twig\Source($template, 'public/pages/corporate-boxed-meals-south-florida/index.twig');
    $twig->parse($twig->tokenize($source));
}

echo "PASS Corporate Boxed Meals page, Store price and FAQ contract\n";
