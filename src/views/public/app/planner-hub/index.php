<?php

use App\Repositories\StoreProductsAudiencesRepository;
use App\Services\CauseOnCueIntake;
use App\Services\PublicSeoService;
use App\Services\VnvBrandAuthority;
use App\Utils\Router;
use App\Utils\TemplateResponse;
$router = new Router();

$router->get(function () {
    if (empty($_SESSION['quick_request_csrf'])) {
        $_SESSION['quick_request_csrf'] = bin2hex(random_bytes(24));
    }
    $audiencesRepo = new StoreProductsAudiencesRepository();

    $professionalProducts = $audiencesRepo->getProductsByAudience('professional') ?: [];
    $healthyProducts      = $audiencesRepo->getProductsByAudience('healthy_active') ?: [];
    $familyProducts       = $audiencesRepo->getProductsByAudience('family_kids') ?: [];
    $corporateProducts    = $audiencesRepo->getProductsByAudience('corporate') ?: [];

    $audienceBlocks = [
        'professional' => [
            'key' => 'professional',
            'title' => 'Busy Professionals',
            'description' => 'Reliable, balanced meals for people with demanding schedules.',
            'count' => count($professionalProducts),
            'products' => array_slice($professionalProducts, 0, 4),
        ],
        'healthy_active' => [
            'key' => 'healthy_active',
            'title' => 'Healthy & Active',
            'description' => 'Protein-forward and cleaner meal options for more structure and consistency.',
            'count' => count($healthyProducts),
            'products' => array_slice($healthyProducts, 0, 4),
        ],
        'family_kids' => [
            'key' => 'family_kids',
            'title' => 'Family & Kids',
            'description' => 'Practical and family-friendly meals for busy weeks at home.',
            'count' => count($familyProducts),
            'products' => array_slice($familyProducts, 0, 4),
        ],
        'corporate' => [
            'key' => 'corporate',
            'title' => 'Corporate Meals',
            'description' => 'Meal solutions for offices, teams, and recurring workplace food service.',
            'count' => count($corporateProducts),
            'products' => array_slice($corporateProducts, 0, 4),
        ],
    ];

    $seo = [
        'title' => 'South Florida Event Production & Catering | VNV Events',
        'description' => 'Event production, planning, catering and entertainment in Broward, Miami-Dade and Palm Beach. Experienced teams, personal accountability and reliable service.',
        'canonical' => 'https://vnvevents.com/',
        'og_image' => 'https://vnvevents.com/' . VnvBrandAuthority::IMAGE,
        'og_image_alt' => VnvBrandAuthority::IMAGE_ALT,
    ];
    $podcastPrograms = require dirname(__DIR__, 5) . '/config/podcasts.php';

    return TemplateResponse::render(__DIR__ . "/index.twig", [
        "audienceBlocks" => $audienceBlocks,
        "seo" => $seo,
        "schemaJson" => PublicSeoService::homepageSchema($seo),
        "businessDescription" => PublicSeoService::BUSINESS_DESCRIPTION,
        'commitment_slogan' => VnvBrandAuthority::SLOGAN,
        'commitment_image' => VnvBrandAuthority::IMAGE,
        'commitment_image_alt' => VnvBrandAuthority::IMAGE_ALT,
        'founders' => VnvBrandAuthority::founderProfiles(),
        'cause_on_cue_open' => CauseOnCueIntake::APPLICATIONS_OPEN,
        'podcastPrograms' => $podcastPrograms,
        'quick_request_csrf' => $_SESSION['quick_request_csrf'],
        'quick_submitted' => isset($_GET['quick_submitted']),
    ]);
});

try {
    $router->run();
} catch (Exception $e) {
    echo $e->getMessage();
}
