<?php

declare(strict_types=1);

$template = file_get_contents(dirname(__DIR__) . '/src/views/public/pages/event-staffing/index.twig');
if ($template === false) {
    throw new RuntimeException('Event Staffing template is missing.');
}
if (preg_match('/href\s*=\s*["\']#["\']/', $template)) {
    throw new RuntimeException('Event Staffing still has a placeholder link.');
}
foreach ([
    "path('event-production/')",
    "path('product/professional-servers')",
    "path('store-categories/')",
    'request_service=professional-servers#vnvRequestModal',
    'data-vnv-request-service="professional-servers"',
] as $expected) {
    if (!str_contains($template, $expected)) {
        throw new RuntimeException('Event Staffing link is missing: ' . $expected);
    }
}
$catalog = file_get_contents(dirname(__DIR__) . '/src/views/public/pages/store-categories/index.php');
if ($catalog === false || !str_contains($catalog, "'professional-servers'")) {
    throw new RuntimeException('Professional Servers must appear in the Full catalog.');
}
$productTemplate = file_get_contents(dirname(__DIR__) . '/src/views/public/pages/product/index.twig');
if ($productTemplate === false || !str_contains($productTemplate, "path('event-staffing/')")) {
    throw new RuntimeException('Professional Servers must link back to its service landing.');
}
$divisions = require dirname(__DIR__) . '/config/vnv-commercial.php';
if (($divisions['gourmet-hospitality']['subdivisions']['event-staffing']['request'][0][0] ?? null) !== 'professional-servers') {
    throw new RuntimeException('The request modal cannot preselect Professional Servers.');
}

echo "PASS Event Staffing destinations and modal fallback links\n";
