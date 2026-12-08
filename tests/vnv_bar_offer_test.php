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
if ($bar['price'] !== '' || count($bar['faq']) !== 3 || $bar['request_key'] !== 'bartenders') {
    throw new RuntimeException('Bar pricing, FAQ or request routing is incorrect.');
}
if (!is_file(dirname(__DIR__) . '/src/views/public/pages/bar-bartending-services-south-florida/index.php')) {
    throw new RuntimeException('The bar landing route is missing.');
}

echo "PASS Bar & Beverage landing, navigation and existing product binding\n";
