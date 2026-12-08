<?php

declare(strict_types=1);

$offers = require dirname(__DIR__) . '/config/vnv-commercial-offers.php';
$divisions = require dirname(__DIR__) . '/config/vnv-commercial.php';
$bar = $offers['bar-bartending-services-south-florida'] ?? null;
require_once dirname(__DIR__) . '/src/Services/VnvCommercialCatalog.php';
$gourmetCards = \App\Services\VnvCommercialCatalog::divisionLanding('gourmet-hospitality')['cards'];
$featuredUrls = [
    'vnv-gourmet/',
    'catering-stations-south-florida/',
    'corporate-boxed-meals-south-florida/',
    'gourmet-to-go',
    'bar-bartending-services-south-florida/',
    'event-staffing/',
];
$featuredCards = array_values(array_filter($gourmetCards, static fn (array $card): bool => in_array($card['url'], $featuredUrls, true)));
$gourmetSource = file_get_contents(dirname(__DIR__) . '/src/views/public/pages/vnv-gourmet/index.php');
$gourmetTemplate = file_get_contents(dirname(__DIR__) . '/src/views/public/pages/vnv-gourmet/index.twig');

if (!is_array($bar)) {
    throw new RuntimeException('Bar & Beverage landing configuration is missing.');
}
if ($divisions['gourmet-hospitality']['subdivisions']['bar-beverage']['url'] !== 'bar-bartending-services-south-florida/') {
    throw new RuntimeException('The Bar & Beverage division card must point to its landing.');
}
if (($divisions['gourmet-hospitality']['subdivisions']['bar-beverage']['request'][0][0] ?? null) !== 'bartenders') {
    throw new RuntimeException('The request modal cannot preselect Bartenders.');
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
$fullCatalog = file_get_contents(dirname(__DIR__) . '/src/views/public/pages/store-categories/index.php');
if ($fullCatalog === false || !str_contains($fullCatalog, "'drinks-bartender-40-per-hour-bar-setup-for-just-80-per-event'")) {
    throw new RuntimeException('Bartending must appear in the Full catalog.');
}
if (count($featuredCards) !== 6 || $gourmetSource === false || $gourmetTemplate === false) {
    throw new RuntimeException('VNV Gourmet must promote all six approved landing paths.');
}
foreach ($featuredUrls as $url) {
    if (!str_contains($gourmetSource, "'" . $url . "'")) {
        throw new RuntimeException('VNV Gourmet card is missing: ' . $url);
    }
}
foreach (['Full menus for weddings, parties and corporate events.', 'Bartenders and bar setup for your guests.', 'Servers and staff for setup, service and breakdown.'] as $line) {
    if (!str_contains($gourmetSource, $line)) {
        throw new RuntimeException('VNV Gourmet card copy is missing: ' . $line);
    }
}
if (!str_contains($gourmetTemplate, "#menu-services{% endif %}")) {
    throw new RuntimeException('The Catering card must jump to its menu section, not reload the page top.');
}

echo "PASS Gourmet primary paths and Bar & Beverage landing binding\n";
