<?php

use App\Services\LoginService;
use App\Services\VnvManualFoodOrder;
use App\Utils\CSRF;
use App\Utils\LocationUtils;
use App\Utils\MessageUtil;
use App\Utils\Router;
use App\Utils\SiteContext;
use App\Utils\TemplateResponse;

$user = LoginService::getSession();
if (!$user || $user->getLevel() !== 1 || (int)$user->getOwner() !== VnvManualFoodOrder::OWNER || SiteContext::siteKey() !== VnvManualFoodOrder::SITE) {
    http_response_code(403);
    return;
}

$router = new Router();
$router->get(function () {
    $type = (string)($_GET['type'] ?? 'GOURMET_TO_GO');
    return TemplateResponse::render(__DIR__ . '/index.twig', [
        'types' => VnvManualFoodOrder::NAMES,
        'type' => isset(VnvManualFoodOrder::NAMES[$type]) ? $type : 'GOURMET_TO_GO',
        'options' => (new VnvManualFoodOrder())->options(),
    ]);
});
$router->post(function () {
    CSRF::validateCSRF();
    try {
        $id = (new VnvManualFoodOrder())->create($_POST);
        MessageUtil::setMessage('Order saved for operational review. No payment has been initiated.');
        header('Location: ' . LocationUtils::pathFor('panel/planner-hub/store/orders/print?order_id=' . $id), true, 303);
        exit;
    } catch (DomainException $error) {
        MessageUtil::setMessage($error->getMessage());
    } catch (Throwable $error) {
        error_log('VNV manual food order: ' . $error->getMessage());
        MessageUtil::setMessage('The order could not be saved. Verify the schedule and product configuration.');
    }
    LocationUtils::reload();
});
$router->run();
