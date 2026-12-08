<?php

declare(strict_types=1);

$offers = require dirname(__DIR__) . '/config/vnv-commercial-offers.php';
$boxed = $offers['corporate-boxed-meals-south-florida'] ?? null;

if (!is_array($boxed)) {
    throw new RuntimeException('Corporate Boxed Meals landing is missing.');
}
if (array_key_exists('price', $boxed)) {
    throw new RuntimeException('The landing must read its price from the Store product.');
}
if ($boxed['product'] !== 'corporate-boxed-meals' || count($boxed['faq'] ?? []) !== 3) {
    throw new RuntimeException('The product binding or approved FAQ is missing.');
}
foreach ($boxed['related'] as $link) {
    if (str_starts_with($link[1], 'product/') || str_starts_with($link[1], 'product-category/')) {
        throw new RuntimeException('Related cards must open a service landing.');
    }
}

echo "PASS Corporate Boxed Meals approved copy, Store price source and landing links\n";
