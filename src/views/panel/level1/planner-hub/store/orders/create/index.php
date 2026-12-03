<?php

use App\Services\GourmetToGoOrder;
use App\Services\LoginService;
use App\Utils\LocationUtils;
use App\Utils\MessageUtil;

$user = LoginService::getSession();
if (!$user || !GourmetToGoOrder::allowed($user->getLevel(), (int)$user->getOwner())) {
    http_response_code(403);
    return;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    MessageUtil::setMessage('This form has moved. To save your request, use Create Order and select Gourmet To Go Order.', 'Create Order', 'warning');
}
header('Location: ' . LocationUtils::pathFor('panel/planner-hub/management/orders/orders/create'), true, 303);
exit;
