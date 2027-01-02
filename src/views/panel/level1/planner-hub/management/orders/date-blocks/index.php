<?php

declare(strict_types=1);

use App\Services\LoginService;
use App\Services\OrderDateBlockService;
use App\Utils\LocationUtils;
use App\Utils\MessageUtil;
use App\Utils\TemplateResponse;

header('Cache-Control: private, no-store');
$user = LoginService::getSession();
$owner = (int)$user?->getOwner();
$actor = (int)$user?->getId();
$service = new OrderDateBlockService();
if (!$user || $user->getLevel() !== 1 || $user->getIsActive() !== 1 || $actor < 1
    || !$service->isEnabledForOwner($owner)) {
    http_response_code(403);
    return;
}
if ((int)($_SESSION['vnv_credentials_verified_for'] ?? 0) !== $actor) {
    http_response_code(403);
    echo 'Please sign out and sign in again to manage blocked dates.';
    return;
}

$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    http_response_code(405);
    return;
}

// Keep this token scoped to the administrator and separate from other open forms.
$token = $_SESSION['vnv_date_blocks_csrf'][$owner.'/'.$actor] ??= bin2hex(random_bytes(32));
if ($method === 'POST') {
    $provided = $_POST['csrf_token'] ?? null;
    if (!is_string($provided) || !hash_equals($token, $provided)) {
        http_response_code(403);
        echo 'Refresh the page before changing a date.';
        return;
    }
    $date = $_POST['event_date'] ?? null;
    $action = $_POST['action'] ?? null;
    if (!is_string($date) || !preg_match('/\A\d{4}-\d{2}-\d{2}\z/D', $date)
        || !checkdate((int)substr($date, 5, 2), (int)substr($date, 8, 2), (int)substr($date, 0, 4))
        || !in_array($action, ['block', 'reopen'], true)) {
        http_response_code(422);
        echo 'Choose a valid event date and action.';
        return;
    }
    try {
        $service->setBlocked($owner, $date, $action === 'block', $actor);
        MessageUtil::setMessage($date.($action === 'block' ? ' is blocked.' : ' is open again.'), 'Blocked Dates');
    } catch (Throwable $e) {
        error_log('Unable to update blocked dates: '.get_class($e));
        MessageUtil::setMessage('Could not update this date. Please try again.', 'Blocked Dates', 'error');
    }
    LocationUtils::redirectInternal('panel/planner-hub/management/orders/date-blocks');
}

try {
    $dates = $service->dates($owner);
    usort($dates, static fn(array $a, array $b): int =>
        $b['is_blocked'] <=> $a['is_blocked'] ?: $a['event_date'] <=> $b['event_date']);
    echo TemplateResponse::render(__DIR__.'/index.twig', ['dates' => $dates, 'csrf_token' => $token]);
} catch (Throwable $e) {
    error_log('Unable to load blocked dates: '.get_class($e));
    http_response_code(503);
    echo 'Blocked dates are temporarily unavailable. Please try again.';
}
