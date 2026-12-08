<?php

declare(strict_types=1);

$offers = require dirname(__DIR__) . '/config/vnv-commercial-offers.php';
$divisions = require dirname(__DIR__) . '/config/vnv-commercial.php';
$bar = $offers['bar-bartending-services-south-florida'] ?? null;
require_once dirname(__DIR__) . '/src/Services/VnvCommercialCatalog.php';
$gourmetCards = \App\Services\VnvCommercialCatalog::divisionLanding('gourmet-hospitality')['cards'];
$featuredUrls = ['catering-stations-south-florida/', 'corporate-boxed-meals-south-florida/', 'gourmet-to-go'];
$featuredCards = array_values(array_filter($gourmetCards, static fn (array $card): bool => in_array($card['url'], $featuredUrls, true)));

if (!is_array($bar)) {
    throw new RuntimeException('Bar & Beverage landing configuration is missing.');
}
if ($divisions['gourmet-hospitality']['subdivisions']['bar-beverage']['url'] !== 'bar-bartending-services-south-florida/') {
    throw new RuntimeException('The Bar & Beverage division card must point to its landing.');
}
if ($bar['product'] !== 'drinks-bartender-40-per-hour-bar-setup-for-just-80-per-event') {
    throw new RuntimeException('The bar landing must reference the existing store product.');
}
if (array_key_exists('price', $bar) || $bar['price_unit'] !== 'per hour' || count($bar['faq']) !== 3 || $bar['request_key'] !== 'bartenders') {
    throw new RuntimeException('Bar pricing, FAQ or request routing is incorrect.');
}
if (!is_file(dirname(__DIR__) . '/src/views/public/pages/bar-bartending-services-south-florida/index.php')) {
    throw new RuntimeException('The bar landing route is missing.');
}
if (count($featuredCards) !== 3) {
    throw new RuntimeException('VNV Gourmet must promote exactly the three approved landing paths.');
}

echo "PASS Gourmet primary paths and Bar & Beverage landing binding\n";
