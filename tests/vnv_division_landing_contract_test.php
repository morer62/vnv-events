<?php

require_once dirname(__DIR__) . '/src/Services/VnvCommercialCatalog.php';

use App\Services\VnvCommercialCatalog;

$root = dirname(__DIR__);
$expected = [
    'gourmet-hospitality' => [6, 4],
    'visual-experiences' => [4, 0],
    'entertainment-media' => [10, 0],
    'event-production' => [4, 0],
];

foreach ($expected as $key => [$serviceCount, $featuredCount]) {
    $division = VnvCommercialCatalog::divisionLanding($key);
    assert($division !== null, "Missing division: {$key}");
    assert(count($division['cards']) === $serviceCount, "Wrong service count: {$key}");
    assert(count($division['editorial']['featured'] ?? []) === $featuredCount, "Wrong featured count: {$key}");
    assert(count($division['related']) === 3, "Wrong cross-sell count: {$key}");
    assert(count($division['editorial']['pillars']) === 3, "Wrong pillar count: {$key}");
    assert(is_file($root . '/public/' . $division['editorial']['hero_image']), "Missing hero: {$key}");

    foreach ($division['cards'] as $card) {
        assert(!isset($card['price']), "Division card exposed a price: {$key}");
        assert($card['url'] !== '', "Missing service URL: {$key}");
        assert(is_file($root . '/public/' . $card['image']), "Missing service image: {$key} {$card['image']}");
    }
    foreach ($division['editorial']['featured'] ?? [] as $card) {
        assert(is_file($root . '/public/' . $card['image']), "Missing featured image: {$card['image']}");
    }
    foreach ($division['editorial']['proof'] ?? [] as $photo) {
        assert(is_file($root . '/public/' . $photo['image']), "Missing proof image: {$photo['image']}");
        assert(str_contains($photo['image'], 'victoria-venezuela-2026-'), 'Unverified proof image');
    }
}

$visual = VnvCommercialCatalog::divisionLanding('visual-experiences');
$visualUrls = array_column($visual['cards'], 'url');
if ($visualUrls !== [
    'vnv-deco-flowers/',
    'immersive-event-experiences/',
    'backdrops-scenic-design-south-florida/',
    'event-branding-printing-south-florida/',
]) {
    throw new RuntimeException('Visual Experiences must lead to its four service landings.');
}
foreach ($visualUrls as $url) {
    if (str_starts_with($url, 'product-category/')) {
        throw new RuntimeException('A Visual Experiences card bypasses its landing.');
    }
}
if (str_contains(file_get_contents($root . '/src/views/templates/pages/vnv-service-division.twig'), 'From our recent events')) {
    throw new RuntimeException('The removed event-photo block is still in the shared division template.');
}

$autoload = getenv('VNV_VENDOR_AUTOLOAD') ?: $root . '/vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;
    $twig = new Twig\Environment(new Twig\Loader\FilesystemLoader($root . '/src/views'));
    $twig->addFunction(new Twig\TwigFunction('asset_for', static fn () => ''));
    $twig->addFunction(new Twig\TwigFunction('path', static fn () => ''));
    $template = $root . '/src/views/templates/pages/vnv-service-division.twig';
    $source = new Twig\Source(file_get_contents($template), 'vnv-service-division.twig');
    $twig->parse($twig->tokenize($source));
}

echo "VNV division landing contract passed.\n";
