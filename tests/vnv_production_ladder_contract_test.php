<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/Services/VnvProductionCatalog.php';

use App\Services\VnvProductionCatalog;

$services = VnvProductionCatalog::services();
$pairs = [
    [100, 850, 1500, 2350, 'production-essential'],
    [300, 1400, 2950, 4350, 'full-event-production'],
    [500, 1750, 3750, 5500, 'full-event-production-plus'],
];
foreach ($pairs as [$guests, $coordination, $planning, $production, $slug]) {
    $index = array_search($guests, VnvProductionCatalog::GUEST_CAPS, true);
    if ($services['day-coordinator']['tiers'][VnvProductionCatalog::GUEST_TIERS[$index]] !== $coordination
        || $services['event-planner']['tiers'][VnvProductionCatalog::GUEST_TIERS[$index]] !== $planning
        || $services['wedding-planner']['tiers'][VnvProductionCatalog::GUEST_TIERS[$index]] !== $planning
        || $coordination + $planning !== $production
        || VnvProductionCatalog::productionQuote($guests, 1)['first_day'] !== $production
        || VnvProductionCatalog::productionQuote($guests, 1)['service'] !== $slug
        || VnvProductionCatalog::productionQuote($guests, 2)['total'] !== $production + 1500) {
        throw new RuntimeException('Production ladder mismatch at ' . $guests . ' guests.');
    }
}
if (VnvProductionCatalog::productionQuote(501, 1)['total'] !== null
    || VnvProductionCatalog::productionQuote(501, 1)['first_day'] !== 6500
    || VnvProductionCatalog::CUSTOM_GUEST_TIER !== '501+ guests'
    || $services['brand-activation']['price'] !== '$1,500 for the first event day + $500 for each additional day') {
    throw new RuntimeException('Custom Production or standalone activation changed unexpectedly.');
}

$viewRoot = dirname(__DIR__) . '/src/views/';
$pages = [
    'public/pages/event-production/index.twig',
    'public/pages/event-planners/index.twig',
    'public/pages/corporate-events/index.twig',
    'public/pages/sponsor-activation-production/index.twig',
];
foreach ($pages as $page) {
    $source = file_get_contents($viewRoot . $page);
    if (!str_contains($source, 'vnvProductionPriceTable.html.twig') && !str_contains($source, 'vnvProductionFees.html.twig')) {
        throw new RuntimeException('Missing shared price table on ' . $page);
    }
}

$autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (!is_file($autoload)) $autoload = dirname(__DIR__, 2) . '/vnv-events/vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;
    $twig = new Twig\Environment(new Twig\Loader\FilesystemLoader($viewRoot));
    foreach (['path', 'asset_for', 'trans'] as $function) {
        $twig->addFunction(new Twig\TwigFunction($function, static fn (...$arguments) => (string)($arguments[0] ?? '')));
    }
    foreach (array_merge($pages, [
        'templates/components/vnvProductionFees.html.twig',
        'templates/components/vnvProductionPriceTable.html.twig',
        'templates/layout/publicHeaderVnv.html.twig',
        'public/pages/product/proposal.twig',
        'public/pages/faq/index.twig',
    ]) as $page) {
        $twig->parse($twig->tokenize(new Twig\Source(file_get_contents($viewRoot . $page), $page)));
        $twig->load($page);
    }
    $table = $twig->render('templates/components/vnvProductionPriceTable.html.twig', ['services' => $services]);
    foreach (['$850', '$1,500', '$2,350', '$1,400', '$2,950', '$4,350', '$1,750', '$3,750', '$5,500', '$6,500'] as $price) {
        if (!str_contains($table, $price)) throw new RuntimeException('Shared price table omitted ' . $price);
    }
    echo "Twig syntax passed.\n";
} else {
    echo "Twig syntax skipped: Composer dependencies unavailable.\n";
}
echo "Production ladder pricing, day rules and page connections passed.\n";
