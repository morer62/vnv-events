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
    "request_service=professional-servers#vnvRequestModal",
    'data-vnv-request-service="professional-servers"',
] as $expected) {
    if (!str_contains($template, $expected)) {
        throw new RuntimeException('Event Staffing link is missing: ' . $expected);
    }
}

echo "PASS Event Staffing destinations and modal fallback links\n";
