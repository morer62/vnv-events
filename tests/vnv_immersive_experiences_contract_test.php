<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$template = file_get_contents($root . '/src/views/public/pages/immersive-event-experiences/index.twig');
$controller = file_get_contents($root . '/src/views/public/pages/immersive-event-experiences/index.php');
$autoload = getenv('VNV_TEST_AUTOLOAD') ?: $root . '/vendor/autoload.php';
if (is_file($autoload)) {
    require $autoload;
    $twig = new Twig\Environment(new Twig\Loader\FilesystemLoader($root . '/src/views'));
    $twig->addFunction(new Twig\TwigFunction('asset_for', static fn (string $path): string => $path));
    $twig->addFunction(new Twig\TwigFunction('path', static fn (string $path): string => $path));
    $twig->parse($twig->tokenize(new Twig\Source($template, 'public/pages/immersive-event-experiences/index.twig')));
}

$check = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};

$check(substr_count($template, '<h1>') === 1, 'Exactly one H1 is required');
$check(str_contains($template, '<h1>Immersive Event Experiences</h1>'), 'The existing H1 must remain');
$check(str_contains($template, 'vnv-division-grid--visual'), 'Use the parent visual card grid');
$check(str_contains($template, 'vnv-division-button--gold'), 'Use the parent CTA style');
$check(str_contains($template, 'data-vnv-request-service="immersive-experiences"'), 'Preselect the existing request service');
$check(str_contains($template, "path('product/immersive-photo-rooms')"), 'All experience cards must link to the existing product');
$check(str_contains($template, "path('set-space-design-south-florida/')"), 'Link to Set & Space Design');
$check(str_contains($template, "path('event-branding-printing-south-florida/')"), 'Link to Event Branding & Printing');
$check(!str_contains($template, '<small>Concept image</small>'), 'Keep the concept label out of the visible cards');
$check(!str_contains($template, 'Concept image</p>'), 'Keep the concept label out of the visible hero');
$check(str_contains($controller, "getPublicBySlug('immersive-photo-rooms'"), 'Read price from the published Store product');
$check(str_contains($controller, "'@type' => 'FAQPage'"), 'Emit FAQPage schema');
$check(!preg_match('/\bLED\b|\bstaging\b|retro broadcast|sponsor installation/i', $template . $controller), 'Remove obsolete offerings from this page');
foreach (['mirror-room', 'magazine-cover', 'tropical-garden', 'brand-lounge'] as $image) {
    $path = $root . '/public/assets/images/commercial-2027/immersive-' . $image . '-2026.webp';
    $check(is_file($path), 'Missing generated image: ' . $image);
    $size = getimagesize($path);
    $check($size !== false && $size[0] === 1600 && $size['mime'] === 'image/webp', 'Image must be 1600px WebP: ' . $image);
}

echo "Immersive Event Experiences contract passed.\n";
