<?php

require_once dirname(__DIR__) . '/src/Services/VnvCommercialCatalog.php';

use App\Services\VnvCommercialCatalog;

$root = dirname(__DIR__);
$expected = [
    'gourmet-hospitality' => [6, 4],
    'visual-experiences' => [8, 0],
    'entertainment-media' => [8, 0],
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
