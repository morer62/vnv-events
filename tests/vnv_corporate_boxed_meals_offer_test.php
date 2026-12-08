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
$expected = ['corporate-boxed-meals', 'appetizer-box-breakfast-brunch', 'appetizer-box'];
if (array_column($boxed['menu_cards'] ?? [], 'product') !== $expected) {
    throw new RuntimeException('The menu must link to the three approved Store products in order.');
}
$template = file_get_contents($root . '/src/views/templates/pages/vnv-commercial-offer.twig');
$renderer = file_get_contents($root . '/src/Services/PublicCommercialOfferPage.php');
if ($template === false || $renderer === false
    || !str_contains($template, 'offer_menu_cards')
    || !str_contains($renderer, 'getEffectivePrice($menuProduct)')
    || str_contains($template, 'vnv-events-entree-sides-from-18-00-per-guest-min-25')) {
    throw new RuntimeException('The landing menu must use Store pricing and must not link to the unrelated $18 entrée.');
}
require_once $root . '/src/Services/PublicCommercialOfferPage.php';
$format = new ReflectionMethod(App\Services\PublicCommercialOfferPage::class, 'formatAmount');
if ($format->invoke(null, 13.50) !== '13.50' || $format->invoke(null, 79.00) !== '79') {
    throw new RuntimeException('Store prices must retain meaningful cents without adding .00.');
}

echo "PASS Corporate Boxed Meals menu and Store price contract\n";
