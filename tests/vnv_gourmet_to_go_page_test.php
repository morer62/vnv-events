<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$page = file_get_contents($root . '/src/views/public/pages/vnv-events-to-go/index.twig');
$controller = file_get_contents($root . '/src/views/public/pages/gourmet-to-go/index.php');
$product = file_get_contents($root . '/src/views/public/pages/product/index.twig');
if ($page === false || $controller === false || $product === false) {
    throw new RuntimeException('Gourmet To Go files are missing.');
}
foreach ([
    "{% extends 'templates/base.twig' %}",
    'Gourmet To Go in South Florida | VNV Events',
    '<h1>Party bites, ready when you are.</h1>',
    'vnv-division-hero',
    'vnv-division-section',
    'vnv-division-card',
    'vnv-division-button--gold',
    'data-vnv-request-service="gourmet-to-go"',
    'publicEventRequestModal.html.twig',
    'Appetizer Boxes',
    'Desserts',
    'Buffet Drop-Off',
    'Pickup or delivery',
    'Heating &amp; serving',
    'Frequently asked questions',
    'product.menu_sizes',
    'product.min_price',
] as $required) {
    if (!str_contains($page, $required)) {
        throw new RuntimeException("Gourmet To Go is missing: {$required}");
    }
}
foreach (['base.store.twig', 'How it works', 'store-header', 'gtg-tabs', '<style>', '/api/public/event-request-new'] as $forbidden) {
    if (str_contains($page, $forbidden)) {
        throw new RuntimeException("Old storefront or new endpoint remains: {$forbidden}");
    }
}
if (substr_count($controller, "'question' =>") !== 6
    || !str_contains($controller, "'mainEntity' => array_map")
    || !str_contains($page, '{% for item in faq %}')
    || !str_contains($product, "choice.serve_label|default('')|upper starts with 'OVEN'")) {
    throw new RuntimeException('FAQ schema or catalog-driven OVEN badges are missing.');
}

$autoload = getenv('VNV_VENDOR_AUTOLOAD') ?: $root . '/vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;
    $twig = new Twig\Environment(new Twig\Loader\FilesystemLoader($root . '/src/views'));
    foreach (['asset_for', 'path'] as $name) {
        $twig->addFunction(new Twig\TwigFunction($name, static fn () => ''));
    }
    foreach (['public/pages/vnv-events-to-go/index.twig', 'public/pages/product/index.twig'] as $name) {
        $twig->parse($twig->tokenize(new Twig\Source(file_get_contents($root . '/src/views/' . $name), $name)));
    }
}
echo "PASS Gourmet To Go landing and OVEN badge contract\n";
