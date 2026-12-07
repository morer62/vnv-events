<?php

// Local visual fixture only. Never serves or modifies production data.
$root = dirname(__DIR__);
require_once (getenv('VNV_VENDOR_AUTOLOAD') ?: $root . '/vendor/autoload.php');
require_once $root . '/src/Services/VnvCommercialCatalog.php';
require_once $root . '/src/Services/VnvServiceLanding.php';
require_once $root . '/src/Services/CauseOnCueIntake.php';
require_once $root . '/src/Services/VnvCommercialIntake.php';
require_once $root . '/src/Utils/TemplateResponse.php';
require_once $root . '/src/Utils/VnvPublicTypography.php';

use App\Services\VnvServiceLanding;
use App\Utils\TemplateResponse;

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$_SERVER['HTTP_HOST'] = 'vnvevents.com';
$_SERVER['SERVER_NAME'] = 'vnvevents.com';
$_SERVER['REQUEST_SCHEME'] = 'https';
$_ENV['APP_URL'] = 'file:///' . str_replace('\\', '/', $root . '/public');

$products = [
    'cold-spark-machine-rental-south-florida' => (object)[
        'slug' => 'event-add-ons-cold-spark-machines',
        'price' => 300,
        'effective_price' => 300,
        'main_image' => 'https://res.cloudinary.com/djlzi8bdv/image/upload/v1776460234/store-products/6f707423-b0d6-42e7-99e8-7b4fb37cf55c.png',
        'description' => '<h3>What You Get:</h3><p>✅ Dazzling Cold Sparks</p><p>✅ Completely Safe</p><p>✅ Customizable Effects</p><p>✅ Professional Setup &amp; Operation</p><h3>Pricing &amp; Packages:</h3><p>Single Machine Rental: Starting at $250 per event</p>',
    ],
    'karaoke-party-rental-south-florida' => (object)[
        'slug' => 'dj-sound-services-for-events',
        'price' => 220,
        'effective_price' => 220,
        'main_image' => '',
        'description' => 'DJ and karaoke packages are priced per hour.',
        'variations' => [
            (object)['name' => 'Social & Corporate Gathering', 'effective_price' => 220],
            (object)['name' => 'Interactive Karaoke Party Experience', 'effective_price' => 250],
        ],
    ],
];
$config = require $root . '/config/vnv-service-landings.php';
foreach ($products as $slug => $product) {
    $_SERVER['REQUEST_URI'] = '/' . $slug . '/';
    $page = VnvServiceLanding::fromProduct($config[$slug], $slug, $product, '13053761210');
    $html = TemplateResponse::render($root . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'pages' . DIRECTORY_SEPARATOR . $slug . DIRECTORY_SEPARATOR . 'index.twig', [
        'page' => $page,
        'seo' => ['title' => $page['title'], 'description' => $page['meta_description'], 'canonical' => $page['canonical_url'], 'og_image' => $page['product_image']],
    ]);
    $output = sys_get_temp_dir() . '/vnv-' . ($slug === 'karaoke-party-rental-south-florida' ? 'karaoke' : 'cold-sparks') . '-preview.html';
    file_put_contents($output, $html);
    echo $output . PHP_EOL;
}
