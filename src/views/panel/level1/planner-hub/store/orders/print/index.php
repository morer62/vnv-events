<?php

use App\Repositories\StoreOrderItemsRepository;
use App\Repositories\StoreOrdersRepository;
use App\Services\LoginService;
use App\Services\VnvManualFoodOrder;
use App\Utils\SiteContext;
use App\Utils\TemplateResponse;

$user = LoginService::getSession();
if (!$user || $user->getLevel() !== 1 || (int)$user->getOwner() !== VnvManualFoodOrder::OWNER || SiteContext::siteKey() !== VnvManualFoodOrder::SITE) {
    http_response_code(403);
    return;
}

$id = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);
$order = $id ? (new StoreOrdersRepository())->getById($id) : null;
if (!$order || (int)$order->id_owner !== VnvManualFoodOrder::OWNER || $order->site_key !== VnvManualFoodOrder::SITE
    || !isset(VnvManualFoodOrder::NAMES[$order->operational_order_type ?? ''])) {
    http_response_code(404);
    return;
}

$items = array_filter((new StoreOrderItemsRepository())->getByOrder((int)$id), static fn (object $item): bool =>
    (int)$item->id_owner === VnvManualFoodOrder::OWNER && $item->site_key === VnvManualFoodOrder::SITE);
header('Cache-Control: private, no-store');
echo TemplateResponse::render(__DIR__ . '/index.twig', [
    'order' => $order,
    'items' => $items,
    'type_label' => VnvManualFoodOrder::NAMES[$order->operational_order_type],
    'document_title' => in_array($order->status, ['NEW', 'CANCELLED'], true) ? 'Food Order Estimate' : 'Food Order Invoice',
]);
