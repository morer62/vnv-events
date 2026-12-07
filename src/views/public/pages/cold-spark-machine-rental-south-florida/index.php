<?php

use App\Services\VnvServiceLanding;
use App\Utils\Router;
use App\Utils\SiteContext;
use App\Utils\TemplateResponse;

$router = new Router();
$router->get(static function () {
    if (SiteContext::siteKey() !== SiteContext::DEFAULT_SITE_KEY) {
        http_response_code(404);
        return;
    }

    $page = VnvServiceLanding::coldSparks();
    if ($page === null) {
        http_response_code(503);
        return 'This service is temporarily unavailable.';
    }

    return TemplateResponse::render(
        __DIR__ . DIRECTORY_SEPARATOR . 'index.twig',
        [
            'page' => $page,
            'seo' => [
                'title' => $page['title'],
                'description' => $page['meta_description'],
                'canonical' => $page['canonical_url'],
                'og_image' => $page['product_image'],
                'og_image_alt' => $page['image_alt'],
            ],
        ]
    );
});
$router->run();
