<?php

$root = dirname(__DIR__);
$template = $root . '/src/views/public/pages/podcast-live-streaming-south-florida/index.twig';
$controller = $root . '/src/views/public/pages/podcast-live-streaming-south-florida/index.php';
$css = $root . '/public/assets/css/vnv-commercial-catalog.css';
$markup = file_get_contents($template);
$source = file_get_contents($controller);
$styles = file_get_contents($css);

foreach (['vnv-podcast-page', 'vnv-podcast-packages', 'vnv-podcast-package__features', 'vnv-podcast-facts--three', 'vnv-podcast-facts--four', 'vnv-podcast-studio', 'vnv-podcast-catalog'] as $class) {
    if (!str_contains($markup, $class) || !str_contains($styles, '.' . $class)) {
        throw new RuntimeException("Missing podcast layout component: {$class}");
    }
}

foreach (['podcast-events', 'podcast-packages', 'podcast-add-ons', 'podcast-before-booking', 'podcast-studio', 'podcast-faq', 'data-vnv-open-request', "path('product-category/live-streaming/')"] as $required) {
    if (!str_contains($markup, $required)) {
        throw new RuntimeException("Podcast landing lost a block or action: {$required}");
    }
}

if (substr_count(strtolower($markup), '<h1') !== 1 || substr_count($markup, 'vnv-podcast-catalog') !== 1) {
    throw new RuntimeException('Podcast landing must keep one H1 and one catalog link.');
}

foreach (['650', '950', '1450', '250', '350', '500', 'Raw files in 48 hours', 'Edited episode + 3 short clips', 'Live streaming, edited episode + 5 short clips'] as $offer) {
    if (!str_contains($source, $offer)) {
        throw new RuntimeException("Published package offer changed: {$offer}");
    }
}

$autoload = getenv('VNV_VENDOR_AUTOLOAD') ?: $root . '/vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;
    $twig = new Twig\Environment(new Twig\Loader\FilesystemLoader($root . '/src/views'));
    $twig->addFunction(new Twig\TwigFunction('asset_for', static fn () => ''));
    $twig->addFunction(new Twig\TwigFunction('path', static fn () => ''));
    $twig->parse($twig->tokenize(new Twig\Source($markup, 'podcast-live-streaming-south-florida/index.twig')));
}

echo "VNV Podcast landing layout contract passed.\n";
