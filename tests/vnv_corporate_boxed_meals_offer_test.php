<?php

$offers = require dirname(__DIR__) . '/config/vnv-commercial-offers.php';
$corporate = $offers['corporate-boxed-meals-south-florida'] ?? null;
if (!is_array($corporate)) {
    throw new RuntimeException('Corporate Boxed Meals landing is missing.');
}
if ($corporate['product'] !== 'corporate-boxed-meals' || array_key_exists('price', $corporate)) {
    throw new RuntimeException('Corporate Boxed Meals must read its price from the published Store product.');
}
if (array_column($corporate['menu_cards'], 3) !== [
    'corporate-boxed-meals',
    'appetizer-box-breakfast-brunch',
    'appetizer-box',
]) {
    throw new RuntimeException('Corporate menu cards do not point to the approved product pages.');
}
foreach ($corporate['menu_cards'] as $card) {
    if (!is_file(dirname(__DIR__) . '/public/' . $card[4])) {
        throw new RuntimeException('Corporate menu image is missing: ' . $card[4]);
    }
}
echo "PASS Corporate Boxed Meals Store bindings and menu images\n";
