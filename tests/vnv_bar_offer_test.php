<?php

declare(strict_types=1);

$offers = require dirname(__DIR__) . '/config/vnv-commercial-offers.php';
$divisions = require dirname(__DIR__) . '/config/vnv-commercial.php';
$bar = $offers['bar-bartending-services-south-florida'] ?? null;

if (!is_array($bar)) {
    throw new RuntimeException('Bar & Beverage landing configuration is missing.');
}
if ($divisions['gourmet-hospitality']['subdivisions']['bar-beverage']['url'] !== 'bar-bartending-services-south-florida/') {
    throw new RuntimeException('The Bar & Beverage division card must point to its landing.');
}
if ($bar['product'] !== 'drinks-bartender-40-per-hour-bar-setup-for-just-80-per-event') {
    throw new RuntimeException('The bar landing must reference the existing store product.');
}
if (array_key_exists('price', $bar) || $bar['price_unit'] !== 'per hour' || count($bar['faq']) !== 6 || $bar['request_key'] !== 'bartenders') {
    throw new RuntimeException('Bar pricing, FAQ or request routing is incorrect.');
}
if (($bar['menu_cards'][0]['product'] ?? null) !== 'mobile-bar-rental'
    || !in_array('mobile-bar-rental', $divisions['gourmet-hospitality']['subdivisions']['bar-beverage']['products'], true)) {
    throw new RuntimeException('Mobile bar must resolve from Store under Bar & Beverage.');
}
if (!is_file(dirname(__DIR__) . '/src/views/public/pages/bar-bartending-services-south-florida/index.php')) {
    throw new RuntimeException('The bar landing route is missing.');
}
$landing = file_get_contents(dirname(__DIR__) . '/src/views/public/pages/bar-bartending-services-south-florida/index.twig');
if ($landing === false || !str_contains($landing, 'vnv-division-hero')
    || !str_contains($landing, "data-vnv-request-service=\"{{ offer.request_key }}\"")
    || !str_contains($landing, 'offer_menu_cards[0].amount')
    || !str_contains($landing, 'offer_faq_schema')) {
    throw new RuntimeException('Bar landing must use the approved layout, existing request route and Store pricing.');
}
$autoload = getenv('VNV_VENDOR_AUTOLOAD') ?: dirname(__DIR__) . '/vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;
    $twig = new Twig\Environment(new Twig\Loader\FilesystemLoader(dirname(__DIR__) . '/src/views'));
    foreach (['asset_for', 'path'] as $name) {
        $twig->addFunction(new Twig\TwigFunction($name, static fn () => ''));
    }
    $twig->parse($twig->tokenize(new Twig\Source($landing, 'public/pages/bar-bartending-services-south-florida/index.twig')));
}
$catalog = file_get_contents(dirname(__DIR__) . '/src/views/public/pages/store-categories/index.php');
if ($catalog === false || !str_contains($catalog, "'drinks-bartender-40-per-hour-bar-setup-for-just-80-per-event'")) {
    throw new RuntimeException('Bartending must appear in the Full catalog.');
}
$offerPage = file_get_contents(dirname(__DIR__) . '/src/Services/PublicCommercialOfferPage.php');
if ($offerPage === false || !str_contains($offerPage, "\$offer['price_unit'] ?? 'per person'")) {
    throw new RuntimeException('Bar price must resolve from Store with an hourly unit.');
}
$productTemplate = file_get_contents(dirname(__DIR__) . '/src/views/public/pages/product/index.twig');
if ($productTemplate === false || !str_contains($productTemplate, "path('bar-bartending-services-south-florida/')")) {
    throw new RuntimeException('Bartending must link back to its service landing.');
}

echo "PASS Bar & Beverage landing, navigation and existing product binding\n";
