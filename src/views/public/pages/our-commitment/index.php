<?php

use App\Services\PublicSeoService;
use App\Services\VnvBrandAuthority;
use App\Utils\Router;
use App\Utils\SiteContext;
use App\Utils\TemplateResponse;

$router = new Router();
$router->get(static function () {
    if (SiteContext::siteKey() !== SiteContext::DEFAULT_SITE_KEY) {
        http_response_code(404);
        return TemplateResponse::render(dirname(__DIR__, 3) . '/templates/404.twig');
    }
    $seo = VnvBrandAuthority::seo();
    $faqs = VnvBrandAuthority::questions();
    return TemplateResponse::render(__DIR__ . '/index.twig', [
        'seo' => $seo, 'schemaJson' => PublicSeoService::commitmentSchema($seo, $faqs),
        'pillars' => VnvBrandAuthority::pillars(), 'cases' => VnvBrandAuthority::cases(), 'faqs' => $faqs,
        'commitment_image' => VnvBrandAuthority::IMAGE, 'commitment_image_alt' => VnvBrandAuthority::IMAGE_ALT,
        'commitment_slogan' => VnvBrandAuthority::SLOGAN, 'founding_year' => VnvBrandAuthority::FOUNDING_YEAR,
        'founders' => VnvBrandAuthority::founderProfiles(),
        'skip_public_stripe' => true,
    ]);
});
$router->run();
