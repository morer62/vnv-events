<?php

require_once dirname(__DIR__) . '/src/Services/VnvCommercialCatalog.php';

use App\Services\VnvCommercialCatalog;

$root = dirname(__DIR__);
$division = VnvCommercialCatalog::divisionLanding('gourmet-hospitality');
$cardsByUrl = array_column($division['cards'] ?? [], null, 'url');
$expected = [
    'vnv-gourmet/',
    'catering-stations-south-florida/',
    'corporate-boxed-meals-south-florida/',
    'gourmet-to-go',
    'bar-bartending-services-south-florida/',
    'event-staffing/',
];
foreach ($expected as $url) {
    if (!isset($cardsByUrl[$url])) {
        throw new RuntimeException("Missing Gourmet path: {$url}");
    }
    if (!is_file($root . '/public/' . $cardsByUrl[$url]['image'])) {
        throw new RuntimeException("Missing Gourmet card image: {$url}");
    }
}

$controller = file_get_contents($root . '/src/views/public/pages/vnv-gourmet/index.php');
$template = file_get_contents($root . '/src/views/public/pages/vnv-gourmet/index.twig');
$divisionTemplate = file_get_contents($root . '/src/views/templates/pages/vnv-service-division.twig');
if (!str_contains($template, 'for card in gourmet_paths')) {
    throw new RuntimeException('Gourmet cards must include supplied descriptions and destinations.');
}
foreach (['Full menus for weddings, parties and corporate events.', 'Pasta, appetizers, crepes and tacos, served live.', 'One box per person for meetings and office events.', 'Boxes to pick up or have delivered.', 'Bartenders and bar setup for your guests.', 'Servers and staff for setup, service and breakdown.'] as $copy) {
    if (!str_contains($controller, $copy)) {
        throw new RuntimeException("Missing supplied Gourmet copy: {$copy}");
    }
}
foreach (['vnv-division-card', 'vnv-division-card__shade', 'vnv-division-card__body', 'vnv-division-card__arrow', 'vnv-division-hero', 'vnv-division-button--gold', '"Playfair Display"', '"Plus Jakarta Sans"'] as $classOrFont) {
    if (!str_contains($template, $classOrFont)) {
        throw new RuntimeException("Missing shared division presentation: {$classOrFont}");
    }
}
if (!str_contains($template, '{% block title %}VNV Gourmet | Luxury Event Catering in South Florida{% endblock %}') || !str_contains($template, '<h1>Luxury Event Catering') || !str_contains($template, '<span class="text-gold">Fast, Elegant &amp; Unbeatable Value</span></h1>')) {
    throw new RuntimeException('Gourmet title or H1 changed.');
}
if (str_contains($divisionTemplate, 'From our recent events')) {
    throw new RuntimeException('Division photo proof strip is still rendered.');
}

$autoload = getenv('VNV_VENDOR_AUTOLOAD') ?: $root . '/vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;
    $twig = new Twig\Environment(new Twig\Loader\FilesystemLoader($root . '/src/views'));
    foreach (['asset_for', 'path'] as $name) {
        $twig->addFunction(new Twig\TwigFunction($name, static fn () => ''));
    }
    foreach (['public/pages/vnv-gourmet/index.twig', 'templates/pages/vnv-service-division.twig'] as $path) {
        $source = new Twig\Source(file_get_contents($root . '/src/views/' . $path), $path);
        $twig->parse($twig->tokenize($source));
    }
}

echo "VNV Gourmet paths contract passed.\n";
