<?php

declare(strict_types=1);

use App\Repositories\Connection;
use App\Services\LoginService;
use App\Services\PayrollTipService;
use App\Utils\Router;
use App\Utils\TemplateResponse;

$router = new Router();
$router->get(function (): string {
    $user = LoginService::getSession();
    if (!$user || $user->getLevel() !== 4 || $user->getIsActive() !== 1) {
        http_response_code(403);
        exit;
    }
    header('Cache-Control: private, no-store');
    try {
        $actor = $user->getId();
        $service = new PayrollTipService(new Connection());
        $institution = filter_var($_SESSION['current_institution_id'] ?? 0, FILTER_VALIDATE_INT, ['options'=>['min_range'=>0]]);
        $owner = $institution === false ? 0 : $service->ownerFor($actor, 4, $institution);
        if (!$owner) {
            http_response_code(403);
            exit;
        }
        return TemplateResponse::render(__DIR__.'/index.twig', ['tips'=>$service->personal($owner,$actor)]);
    } catch (Throwable $e) {
        error_log('Personal tips lookup failed: '.$e->getCode());
        http_response_code(500);
        return TemplateResponse::render(__DIR__.'/index.twig', ['error'=>'Unable to load tips. Please try again.']);
    }
});
$router->run();
