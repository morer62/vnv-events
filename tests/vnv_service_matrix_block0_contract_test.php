<?php

require_once dirname(__DIR__) . '/src/Services/VnvCommercialCatalog.php';

use App\Services\VnvCommercialCatalog;

$root = dirname(__DIR__);
$cardByName = static function (string $division, string $name): array {
    foreach (VnvCommercialCatalog::divisionLanding($division)['cards'] as $card) {
        if ($card['name'] === $name) return $card;
    }
    throw new RuntimeException("Missing {$name} card in {$division}");
};

assert(str_contains(file_get_contents($root . '/src/views/public/404.php'), 'http_response_code(404);'));
assert($cardByName('visual-experiences', 'Décor & Floral Design')['url'] === 'vnv-deco-flowers/');
assert($cardByName('visual-experiences', 'Set & Space Design')['url'] === 'product-category/backdrops-scenic-design/');
assert($cardByName('visual-experiences', 'Set & Space Design')['image'] === 'assets/images/deco4.png');
assert($cardByName('visual-experiences', 'Event Branding & Printing')['url'] === 'product-category/event-branding-printing/');
assert(count(VnvCommercialCatalog::divisionLanding('visual-experiences')['cards']) === 4);
$visual = VnvCommercialCatalog::divisions()['visual-experiences'];
foreach (['custom-photo-sets', 'led-digital-experiences', 'lighting-special-effects', 'staging-dance-floors'] as $hidden) {
    assert($visual['subdivisions'][$hidden]['public'] === false);
    assert(!isset($visual['links'][$visual['subdivisions'][$hidden]['name']]));
}
assert($cardByName('entertainment-media', 'Photo Booth Experiences')['url'] === 'photo-booth-rental-video-photography-services-in-south-florida/');
assert($cardByName('entertainment-media', 'Photography')['url'] === 'photo-booth-rental-video-photography-services-in-south-florida/');
assert($cardByName('entertainment-media', 'Videography')['url'] === 'photo-booth-rental-video-photography-services-in-south-florida/');
assert($cardByName('event-production', 'Logistics & Infrastructure')['url'] === 'party-tents-and-event-rental-services-in-south-florida/');

$gourmet = VnvCommercialCatalog::divisionLanding('gourmet-hospitality');
$featured = array_column($gourmet['editorial']['featured'], null, 'name');
assert($featured['Appetizer Station']['description'] === 'Seven chef-made bites per guest to open the night.');
assert($cardByName('gourmet-hospitality', 'Live Food Stations')['image'] !== $featured['Pasta Station']['image']);
assert(!in_array('Podcast Production', array_column(VnvCommercialCatalog::divisionLanding('entertainment-media')['cards'], 'name'), true));

foreach (['vnv-deco-flowers', 'photo-booth-rental-video-photography-services-in-south-florida', 'party-tents-and-event-rental-services-in-south-florida'] as $page) {
    $twig = file_get_contents($root . '/src/views/public/pages/' . $page . '/index.twig');
    assert(str_contains($twig, '{% block og_image %}'));
}

echo "VNV service matrix block 0 contract passed.\n";
