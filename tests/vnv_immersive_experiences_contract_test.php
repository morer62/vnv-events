<?php
declare(strict_types=1);

use App\Services\VnvCommercialCatalog;

$root = dirname(__DIR__);
require_once $root . '/src/Services/VnvCommercialCatalog.php';

$path = $root . '/src/views/public/pages/immersive-event-experiences/';
$controller = file_get_contents($path . 'index.php');
$destination = 'event-branding-printing-south-florida/';
$visual = VnvCommercialCatalog::divisionLanding('visual-experiences');

assert(!is_file($path . 'index.twig'));
assert(str_contains($controller, "LocationUtils::pathFor('{$destination}'), true, 301"));
assert(str_contains($controller, 'SiteContext::DEFAULT_SITE_KEY'));
assert(array_column($visual['cards'], 'name') === ['Décor & Floral Design', 'Set & Space Design', 'Event Branding & Printing']);
assert($visual['cards'][2]['url'] === $destination);
assert(VnvCommercialCatalog::subdivision('immersive-experiences')['url'] === $destination);
assert(VnvCommercialCatalog::productSubdivision('immersive-photo-rooms')['slug'] === 'immersive-experiences');

echo "Immersive Event Experiences retirement contract passed.\n";
