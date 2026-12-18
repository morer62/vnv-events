<?php

use App\Utils\Router;
use App\Utils\TemplateResponse;
use App\Services\PublicEventRequestReceipt;

$router = new Router();

$router->get(function () {
    header('Cache-Control: private, no-store');
    header('Referrer-Policy: no-referrer');
    return TemplateResponse::render(__DIR__ . "/index.twig", [
        'public_event_request_receipt' => PublicEventRequestReceipt::take($_SESSION, $_GET['receipt'] ?? null),
        'seo' => [
            'title' => 'Request Received | VNV Events',
            'description' => 'Your request has been received by the VNV Events team.',
            'canonical' => 'https://vnvevents.com/sucess-request/',
            'robots' => 'noindex, nofollow',
        ],
    ]);
});

try {
    $router->run();
} catch (Exception $e) {
    echo $e->getMessage();
}
