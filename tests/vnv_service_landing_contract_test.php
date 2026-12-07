<?php

require_once (getenv('VNV_VENDOR_AUTOLOAD') ?: dirname(__DIR__) . '/vendor/autoload.php');
require_once dirname(__DIR__) . '/src/Services/VnvCommercialCatalog.php';
require_once dirname(__DIR__) . '/src/Services/VnvServiceLanding.php';

use App\Services\VnvCommercialCatalog;
use App\Services\VnvServiceLanding;

$root = dirname(__DIR__);
$copy = (require $root . '/config/vnv-service-landings.php')['cold-spark-machine-rental-south-florida'];
$product = (object)[
    'slug' => 'event-add-ons-cold-spark-machines',
    'price' => 300,
    'effective_price' => 300,
    'main_image' => 'https://res.cloudinary.com/example/cold-sparks.png',
    'description' => '<h3>What You Get:</h3><p>✅ Professional Setup &amp; Operation</p><h3>Pricing &amp; Packages:</h3><p>Starting at $250 per event</p>',
];
$page = VnvServiceLanding::fromProduct($copy, 'cold-spark-machine-rental-south-florida', $product, '13053761210');
assert($page['price_label'] === 'Request a quote', 'Conflicting product prices must not be published as a landing price');
assert($page['price_conflict'] === true);
assert($page['included'] === ['Professional Setup & Operation'], 'Inclusions must come from the product description');
assert($page['product_url'] === 'https://vnvevents.com/product/event-add-ons-cold-spark-machines');
assert(count($page['faq_schema']['mainEntity']) === 3);
$product->description = '<h3>What You Get:</h3><p>✅ Professional Setup &amp; Operation</p><h3>Pricing &amp; Packages:</h3><p>Starting at $300 per event</p>';
$page = VnvServiceLanding::fromProduct($copy, 'cold-spark-machine-rental-south-florida', $product, '13053761210');
assert($page['price_label'] === '$300', 'Consistent store price should be displayed from product data');

$karaokeCopy = (require $root . '/config/vnv-service-landings.php')['karaoke-party-rental-south-florida'];
$karaokeProduct = (object)[
    'slug' => 'dj-sound-services-for-events',
    'price' => 220,
    'effective_price' => 220,
    'main_image' => '',
    'description' => 'DJ and karaoke packages have different hourly rates.',
    'variations' => [
        (object)['name' => 'Social & Corporate Gathering', 'effective_price' => 220],
        (object)['name' => 'Interactive Karaoke Party Experience', 'effective_price' => 250],
    ],
];
$karaokePage = VnvServiceLanding::fromProduct($karaokeCopy, 'karaoke-party-rental-south-florida', $karaokeProduct, '13053761210');
assert($karaokePage['price_label'] === '$250 per hour', 'Karaoke price must come from its variation, never the DJ minimum');
assert($karaokePage['included'] === [], 'Do not attribute generic DJ inclusions to the karaoke variation');
assert($karaokePage['product_url'] === 'https://vnvevents.com/product/dj-sound-services-for-events?experience=karaoke');
$karaokeProduct->variations = [(object)['name' => 'Social & Corporate Gathering', 'effective_price' => 220]];
assert(VnvServiceLanding::fromProduct($karaokeCopy, 'karaoke-party-rental-south-florida', $karaokeProduct, '13053761210')['price_label'] === 'Request a quote');

$visual = VnvCommercialCatalog::divisionLanding('visual-experiences');
$media = VnvCommercialCatalog::divisionLanding('entertainment-media');
$planning = VnvCommercialCatalog::divisionLanding('event-production');
$gourmet = VnvCommercialCatalog::divisionLanding('gourmet-hospitality');
assert($visual['cards'][0]['url'] === 'vnv-deco-flowers/');
assert($visual['cards'][6]['secondary']['url'] === 'cold-spark-machine-rental-south-florida/');
assert($media['cards'][2]['url'] === 'photo-booth-rental-video-photography-services-in-south-florida/');
assert($media['cards'][0]['secondary']['url'] === 'karaoke-party-rental-south-florida/');
assert($planning['cards'][3]['url'] === 'party-tents-and-event-rental-services-in-south-florida/');
assert($gourmet['editorial']['featured'][1]['description'] === 'Seven chef-made bites per guest to open the night.');
assert($gourmet['cards'][0]['image'] !== $gourmet['editorial']['featured'][0]['image']);

assert(str_contains(file_get_contents($root . '/public/sitemap-pages.xml'), '/cold-spark-machine-rental-south-florida/'));
assert(str_contains(file_get_contents($root . '/public/sitemap-pages.xml'), '/karaoke-party-rental-south-florida/'));
assert(str_contains(file_get_contents($root . '/src/views/public/pages/vnv-live/index.twig'), "path('karaoke-party-rental-south-florida/')"));
assert(str_contains(file_get_contents($root . '/src/views/public/pages/product/index.twig'), 'catalog_landing_breadcrumb'));
$template = file_get_contents($root . '/src/views/templates/pages/vnvServiceLanding.twig');
assert(!str_contains($template, '<form'), 'No new form is permitted on the service landing');
assert(str_contains($template, 'publicEventRequestModal.html.twig'));
$twig = new Twig\Environment(new Twig\Loader\FilesystemLoader($root . '/src/views'));
$twig->addFunction(new Twig\TwigFunction('asset_for', static fn () => ''));
$twig->addFunction(new Twig\TwigFunction('path', static fn () => ''));
foreach (['templates/pages/vnvServiceLanding.twig', 'public/pages/cold-spark-machine-rental-south-florida/index.twig', 'public/pages/karaoke-party-rental-south-florida/index.twig', 'public/pages/product/index.twig', 'public/pages/vnv-live/index.twig'] as $name) {
    $source = $twig->getLoader()->getSourceContext($name);
    $twig->parse($twig->tokenize($source));
}
echo "VNV service landing contract passed.\n";
