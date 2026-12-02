<?php

use App\Repositories\CommercialPartnershipRepository;
use App\Services\LoginService;
use App\Utils\LocationUtils;
use App\Utils\Router;
use App\Utils\SiteContext;
use App\Utils\TemplateResponse;

$router = new Router();
$router->get(function () {
    $user = LoginService::getSession();
    if (!$user || $user->getLevel() !== 1) {
        LocationUtils::redirectInternal('panel/planner-hub/management/crm/lead');
    }

    header('Cache-Control: private, no-store');
    $filters = [
        'pipeline' => preg_replace('/[^A-Z_]/', '', strtoupper((string)($_GET['pipeline'] ?? ''))),
        'stage' => preg_replace('/[^A-Z_]/', '', strtoupper((string)($_GET['stage'] ?? ''))),
        'q' => mb_substr(trim((string)($_GET['q'] ?? '')), 0, 120),
    ];
    $dashboard = ['items' => [], 'counts' => []];
    $error = null;
    try {
        $dashboard = (new CommercialPartnershipRepository())->dashboard(
            (int)$user->getOwner(), SiteContext::siteKey(), $filters
        );
    } catch (Throwable $e) {
        error_log('Partnership archive read failed: ' . $e->getMessage());
        $error = 'The partnership records could not be loaded.';
    }

    return TemplateResponse::render(__DIR__ . '/index.twig', [
        'archive' => $dashboard,
        'filters' => $filters,
        'load_error' => $error,
    ]);
});
$router->post(function () {
    http_response_code(405);
    header('Allow: GET');
    exit('Partnership records are read-only. Use the CRM to manage active leads.');
});
$router->run();
