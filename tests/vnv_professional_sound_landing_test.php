<?php

$root = dirname(__DIR__);
$template = $root . '/src/views/public/pages/professional-sound-south-florida/index.twig';
$controller = $root . '/src/views/public/pages/professional-sound-south-florida/index.php';
$css = $root . '/public/assets/css/vnv-commercial-catalog.css';
$markup = file_get_contents($template);
$source = file_get_contents($controller);
$styles = file_get_contents($css);

foreach (['vnv-sound-reasons__grid', 'vnv-sound-levels__grid', 'vnv-sound-steps__grid', 'vnv-sound-before__grid', 'vnv-sound-faq__catalog'] as $class) {
    if (!str_contains($markup, $class) || !str_contains($styles, '.' . $class)) {
        throw new RuntimeException("Missing sound component: {$class}");
    }
}

foreach (['{{ price.label }}', '{{ price.price }}', 'path(level.product_url)', 'data-vnv-open-request'] as $required) {
    if (!str_contains($markup, $required)) {
        throw new RuntimeException("Missing dynamic offer or request: {$required}");
    }
}

if (preg_match('/\$\s*\d/', $markup)) {
    throw new RuntimeException('Sound landing must not hardcode Store prices.');
}

if (!str_contains($source, 'getEffectivePrice($variation)') || !str_contains($source, "'sound-coordinator'") || !str_contains($source, "'sound-planner'")) {
    throw new RuntimeException('Sound offer must resolve both existing products from Store variations.');
}

$autoload = getenv('VNV_VENDOR_AUTOLOAD') ?: $root . '/vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;
    $twig = new Twig\Environment(new Twig\Loader\FilesystemLoader($root . '/src/views'));
    $twig->addFunction(new Twig\TwigFunction('asset_for', static fn () => ''));
    $twig->addFunction(new Twig\TwigFunction('path', static fn () => ''));
    $twig->parse($twig->tokenize(new Twig\Source($markup, 'professional-sound-south-florida/index.twig')));
}

echo "VNV Professional Sound landing contract passed.\n";
