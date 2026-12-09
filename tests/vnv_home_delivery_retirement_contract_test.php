<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$level1Page = file_get_contents($root . '/src/views/panel/level1/home/index.twig');
$level1Controller = file_get_contents($root . '/src/views/panel/level1/home/index.php');
$level5Page = file_get_contents($root . '/src/views/panel/level5/home/index.twig');
$level5Controller = file_get_contents($root . '/src/views/panel/level5/home/index.php');

foreach ([$level1Page, $level1Controller, $level5Page, $level5Controller] as $source) {
    if ($source === false) {
        throw new RuntimeException('A dashboard source file could not be read.');
    }
    foreach (['pending_delivery_orders', 'store_orders', 'store_subscriptions', 'gourmet-status-modal', 'Store / To Go Orders'] as $obsolete) {
        if (str_contains($source, $obsolete)) {
            throw new RuntimeException("Obsolete delivery/store home element remains: {$obsolete}");
        }
    }
}

if (!str_contains($level1Page, "path('panel/planner-hub/management/orders')")
    || !str_contains($level5Page, "path('panel/planner-hub/orders/orders')")) {
    throw new RuntimeException('The ordinary orders entry point must remain visible on both dashboards.');
}

$autoload = getenv('VNV_VENDOR_AUTOLOAD') ?: $root . '/vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;
    $twig = new Twig\Environment(new Twig\Loader\FilesystemLoader($root . '/src/views'));
    foreach (['asset_for', 'path'] as $name) {
        $twig->addFunction(new Twig\TwigFunction($name, static fn () => ''));
    }
    $twig->addFilter(new Twig\TwigFilter('json_decode', static fn ($value) => json_decode((string) $value, true)));
    foreach (['panel/level1/home/index.twig' => $level1Page, 'panel/level5/home/index.twig' => $level5Page] as $name => $source) {
        $twig->parse($twig->tokenize(new Twig\Source($source, $name)));
    }
}

echo "PASS Level 1 and Level 5 homes use ordinary orders without delivery widgets\n";
