<?php

declare(strict_types=1);

$autoload = getenv('VNV_TEST_VENDOR_AUTOLOAD') ?: dirname(__DIR__) . '/vendor/autoload.php';
require $autoload;

use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

$twig = new Environment(new FilesystemLoader(dirname(__DIR__) . '/src/views'), ['cache' => false]);
$twig->addFunction(new TwigFunction('asset_for', static fn (string $path): string => '/' . $path));

$html = $twig->render('public/pages/podcast-guest/index.twig', [
    'token' => 'test-csrf-token',
    'error' => '',
    'received' => false,
    'base_url' => 'https://vnvevents.com',
    'env' => ['RECAPTCHA_SITE_KEY' => 'test-site-key'],
]);

foreach ([
    'name="_token" value="test-csrf-token"',
    'name="website_confirm"',
    'name="recaptcha_token"',
    'data-vnv-production-action="vnv_podcast_guest_application"',
    'data-site-key="test-site-key"',
    'vnvProductionsFormSecurity.js',
] as $expected) {
    if (!str_contains($html, $expected)) {
        throw new RuntimeException('Podcast guest form is missing: ' . $expected);
    }
}

echo "Podcast guest form security template passed.\n";
