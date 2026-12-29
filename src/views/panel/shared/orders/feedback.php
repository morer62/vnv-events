<?php

declare(strict_types=1);

use App\Repositories\Connection;
use App\Services\LoginService;
use App\Services\OrderFeedbackService;
use App\Utils\LocationUtils;
use App\Utils\TemplateResponse;

header('Cache-Control: private, no-store');
$user = LoginService::getSession();
if (!$user || $user->getLevel() !== $feedbackLevel || (int)$user->getId() !== (int)($_SESSION['vnv_credentials_verified_for'] ?? 0)) {
    http_response_code(403);
    return;
}
$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET' && ($method !== 'POST' || $feedbackLevel !== 1)) {
    http_response_code(405);
    return;
}
$archived = ($_GET['tab'] ?? '') === 'archived';
$page = (int)filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1, 'max_range'=>100000]]);
try {
    $feedback = new OrderFeedbackService(new Connection());
    if ($method === 'POST') {
        $id = (int)filter_var($_POST['feedback_id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        $action = $_POST['action'] ?? '';
        if (!in_array($action, ['archive', 'restore'], true)) {
            throw new DomainException('Invalid feedback action.', 422);
        }
        $feedback->changeArchive($user, $id, $action === 'archive', $_POST['csrf_token'] ?? null);
        LocationUtils::redirectInternal('panel/planner-hub/management/orders/feedback?tab='.($action === 'archive' ? 'pending' : 'archived'));
    }
    $data = $feedback->inbox($user, $archived, $page);
    echo TemplateResponse::render(__DIR__.'/feedback.twig', $data);
} catch (DomainException $e) {
    http_response_code($e->getCode() ?: 403);
    echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
} catch (Throwable $e) {
    error_log('Feedback inbox unavailable: '.get_class($e));
    http_response_code(503);
    echo 'Unable to load feedback. Please try again.';
}
