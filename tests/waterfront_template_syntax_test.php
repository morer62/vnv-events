<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$vendor = getenv('VNV_TEST_VENDOR_DIR') ?: $root . '/vendor';
require $vendor . '/autoload.php';

$loader = new Twig\Loader\FilesystemLoader($root . '/src/views');
$twig = new Twig\Environment($loader, ['cache' => false]);
foreach (['asset_for', 'path', 'trans', 'get_csrf', 'csrf_token', 'contain_permission', 'getTreeRoutes'] as $name) {
    $twig->addFunction(new Twig\TwigFunction($name, static fn(...$args) => ''));
}
$templates = [
    'panel/level1/event-productions/waterfront/index.twig',
    'panel/level5/waterfront/index.twig',
    'public/pages/vnv-events-productions/the-waterfront-mom-club/index.twig',
    'public/pages/community-privacy/index.twig',
    'public/commerce/order-access/index.twig',
];
foreach ($templates as $template) {
    $source = $loader->getSourceContext($template);
    $twig->parse($twig->tokenize($source));
    echo "PASS {$template}\n";
}
