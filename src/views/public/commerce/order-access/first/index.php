<?php

use App\Repositories\OrdersRepository;
use App\Repositories\OrdersPaymentsRepository;
use App\Repositories\OrdersStatusHistoryRepository;
use App\Repositories\PaymentProvidersRepository;
use App\Repositories\TipsRepository;
use App\Services\OrderCalculatorService;
use App\Services\PaymentNotificationService;
use App\Services\PostResponseTaskService;
use App\Services\Payment\PaymentProviderFactory;
use App\Services\OrderAccessSavedPaymentMethodService;
use App\Utils\LocationUtils;
use App\Utils\TemplateResponse;
use App\Utils\Response;
use App\Utils\Router;
use App\Repositories\DocumentsLogsRepository;
use App\Services\PaymentReceiptPdfGenerator;
use App\Services\TranslationService;
use App\Services\OrderDateBlockService;
use App\Services\ManagerAvailabilityService;
use App\Utils\ProcessingModal;

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


$router = new Router();

$router->get(function () {
    $token = $_GET["token"] ?? null;
    if (!$token) LocationUtils::redirectInternal("/404");

    try {
        $decoded = \App\Services\OrderAccessLink::verify((string)$token);
    } catch (\InvalidArgumentException) {
        LocationUtils::redirectInternal('/404');
        return;
    }

    $orderId = intval($decoded["order_id"]);
    $orderRepo = new OrdersRepository();
    $order = $orderRepo->getByIdWithoutOwnershipCheck($orderId);
    if ($order) {
        $order = (object)$order;
    }
    if (!$order || !\App\Services\OrderAccessLink::belongsTo($order, $decoded)) LocationUtils::redirectInternal("/404");
    if ((new OrderDateBlockService())->isBlocked($order)) {
        return OrderDateBlockService::blockedPage();
    }

    $paymentProvidersRepo = new PaymentProvidersRepository();
    $paymentOwnerId = $paymentProvidersRepo->getPaymentOwnerIdForOrder($order);
    $activeProvider = $paymentProvidersRepo->getActiveProviderForOwner($paymentOwnerId);
    if (!$activeProvider || !$activeProvider->is_verified || !in_array($activeProvider->provider_type, ['stripe', 'square', 'paypal'], true)) {
        LocationUtils::redirectInternal("/404");
    }

    // Calcular total usando precios variables reales
    $assignedRepo = new \App\Repositories\OrdersServicesAssignedRepository();
    $serviceRepo = new \App\Repositories\OrdersServiceRepository();
    
    $assigned = $assignedRepo->getAllWithoutOwner(["id_order" => $order->id]);
    $subtotalCalculated = 0;
    
    foreach ($assigned as $a) {
        $service = $serviceRepo->getByIdWithoutOwnershipCheck($a->id_service);
        
        // Usar el precio histórico almacenado (unit_price) si existe
        if (isset($a->unit_price) && $a->unit_price > 0) {
            $unitPrice = $a->unit_price;
        } else {
            // Fallback para órdenes antiguas que no tienen unit_price
            $unitPrice = ($a->is_variable === 'YES' && $a->variable_price !== null) 
                ? $a->variable_price 
                : $service->price;
        }
        
        $subtotalCalculated += $a->quantity * $unitPrice;
    }
    
    // Calculate amounts using real subtotal with variable prices
    $discountType = $order->discount_type ?? 'amount';
    $discountValue = $order->discount_value ?? 0;
    
    // El discount_value ya es el monto real calculado, no necesitamos recalcular
    $descuento = $discountValue;
    
    $base = max($subtotalCalculated - $descuento, 0);
    $taxRate = $order->tax_percentage ?? 0;
    $tax = $base * ($taxRate / 100);
    
    $tipAmount = 0;
    if (!empty($order->id_tip)) {
        $tipsRepo = new TipsRepository();
        $tip = $tipsRepo->getOne(["id" => $order->id_tip]);
        if ($tip && $tip->is_active == 1) {
            $tipAmount = $base * ($tip->percentage / 100);
        }
    }
    
    $total = $base + $tax + $tipAmount;
    
    // Subtract registered advances
    try {
        $db = new \App\Repositories\Connection();
        $db->query("SELECT COALESCE(SUM(amount),0) AS total_advanced FROM orders_advances WHERE id_order = :id AND is_suborder = 0");
        $db->bind(":id", $order->id);
        $db->execute();
        $row = $db->fetchAll()[0] ?? null;
        $sumAdvances = (float)($row->total_advanced ?? 0);
    } catch (\Throwable $e) {
        $sumAdvances = 0;
    }
    $total = max($total - $sumAdvances, 0);
    
    $firstPercent = $order->payment_split_percent_1 ?? 50;
    
        // For first installment, calculate on remaining balance after advances
    $firstAmount = round($total * $firstPercent / 100, 2);
    $paymentRequestLabel = TranslationService::trans('planner_hub.order_first_payment', ['order_id' => $order->id]);
    $firstAmountCents = (int) round($firstAmount * 100);

    $squareAppId = ($activeProvider->provider_type === 'square') ? ($activeProvider->public_key ?? '') : '';
    $squareLocId = ($activeProvider->provider_type === 'square') ? ($activeProvider->location_id ?? '') : '';
    $squareEnv = ($activeProvider->provider_type === 'square') ? ($activeProvider->environment ?? 'sandbox') : 'sandbox';
    $stripePublishableKey = ($activeProvider->provider_type === 'stripe') ? ($activeProvider->public_key ?? '') : '';
    $paypalClientId = ($activeProvider->provider_type === 'paypal') ? ($activeProvider->api_key ?? '') : '';
    $paypalEnvironment = ($activeProvider->provider_type === 'paypal') ? ($activeProvider->environment ?? 'sandbox') : 'sandbox';
    $baseUrl = $_ENV["APP_URL"] ?? 'http://localhost/vnv-venue';
    $savedPaymentService = new OrderAccessSavedPaymentMethodService();
    $savedPaymentViewData = $savedPaymentService->viewDataForOrder($order, (int)$paymentOwnerId, (string)$activeProvider->provider_type);

    return TemplateResponse::render(__DIR__ . "/index.twig", [
        "token" => $token,
        "order" => $order,
        "base_url" => $baseUrl,
        "first_payment_amount" => $firstAmount,
        "payment_amount" => $firstAmount,
        "active_provider_type" => $activeProvider->provider_type,
        "square_application_id" => $squareAppId,
        "square_location_id" => $squareLocId,
        "square_environment" => $squareEnv,
        "stripe_publishable_key" => $stripePublishableKey,
        "paypal_client_id" => $paypalClientId,
        "paypal_environment" => $paypalEnvironment,
        "currency_code" => strtoupper($order->currency ?? ($activeProvider ? $activeProvider->currency : null) ?? 'USD'),
        "payment_request_label" => $paymentRequestLabel,
        "total_amount_cents" => $firstAmountCents,
        "processingModal" => ProcessingModal::render("orderAccessProcessingModal", [
            "title" => TranslationService::trans('planner_hub.processing_first_payment'),
            "message" => TranslationService::trans('planner_hub.we_are_confirming_payment')
        ]),
        "processingModalScript" => ProcessingModal::script("orderAccessProcessingModal")
    ] + $savedPaymentViewData);
});

$router->post(function () {
    $token = $_POST["token"] ?? null;
    try {
        $decoded = \App\Services\OrderAccessLink::verify((string)$token);
    } catch (\InvalidArgumentException) {
        return Response::createResponse('Invalid token');
    }

    $orderId = intval($decoded["order_id"]);
    $orderRepo = new OrdersRepository();
    $order = $orderRepo->getByIdWithoutOwnershipCheck($orderId);
    if ($order) {
        $order = (object)$order;
    }
    if (!$order || !\App\Services\OrderAccessLink::belongsTo($order, $decoded)) {
        return TemplateResponse::render(__DIR__ . "/error.twig", [
            "error" => TranslationService::trans('planner_hub.no_orders_found')
        ]);
    }
    if ((new OrderDateBlockService())->isBlocked($order)) {
        return OrderDateBlockService::blockedPage();
    }

    if (in_array($order->status_workflow, ['INVOICE_PAID', 'INVOICE_PARTIAL'], true)) {
        return TemplateResponse::render(__DIR__ . '/error.twig', [
            'error' => 'A payment was already recorded. Please reopen your order for the latest balance.'
        ]);
    }

    // Manager availability is operational information only. It must never
    // prevent a customer from paying through public Order Access.
    try {
        $availabilityEngine = new ManagerAvailabilityService();
        $availability = $availabilityEngine->evaluateOrder($order);
        $availabilityEngine->record((int)$order->id_owner, 'FIRST_PAYMENT', (int)$order->id, $availability, $order->main_manager_id ? (int)$order->main_manager_id : null, null);
        if (($availability['status'] ?? '') !== ManagerAvailabilityService::AVAILABLE) {
            $availabilityEngine->notifyLevelOne((int)$order->id_owner, 'Manager scheduling review required for order #'.$order->id.'. Customer payment remains available.', 'panel/planner-hub/management/orders/orders/edit?id='.$order->id);
        }
        if (empty($order->main_manager_id) && !empty($availability['suggested_manager_id'])) {
            $assignedManager=(int)$availability['suggested_manager_id'];
            $assignmentDb=new \App\Repositories\Connection();
            $assignmentDb->query("UPDATE orders SET main_manager_id=:manager,manager_assignment_status='ASSIGNED',availability_status='AVAILABLE',availability_checked_at=NOW() WHERE id=:id AND id_owner=:owner AND main_manager_id IS NULL");
            $assignmentDb->bind(':manager',$assignedManager);$assignmentDb->bind(':id',(int)$order->id);$assignmentDb->bind(':owner',(int)$order->id_owner);$assignmentDb->execute();
            $assignmentDb->query("INSERT INTO manager_assignment_history(id_owner,order_id,previous_manager_id,new_manager_id,action,note,changed_by) VALUES(:owner,:order,NULL,:manager,'AUTO_ASSIGNED_FIRST_PAYMENT','Final availability recheck before first payment',0)");
            $assignmentDb->bind(':owner',(int)$order->id_owner);$assignmentDb->bind(':order',(int)$order->id);$assignmentDb->bind(':manager',$assignedManager);$assignmentDb->execute();
            $order->main_manager_id=$assignedManager;
        }
    } catch (\Throwable $e) {
        // Payment intentionally continues if the operational scheduling check
        // is unavailable. Level 1 can review the assignment independently.
        error_log('[ManagerAvailability] Non-blocking first-payment check failed for order '.$orderId.': '.$e->getMessage());
    }

    $paymentProvidersRepo = new PaymentProvidersRepository();
    $paymentOwnerId = $paymentProvidersRepo->getPaymentOwnerIdForOrder($order);
    $activeProvider = $paymentProvidersRepo->getActiveProviderForOwner($paymentOwnerId);
    if (!$activeProvider || !$activeProvider->is_verified || !in_array($activeProvider->provider_type, ['stripe', 'square', 'paypal'], true)) {
        return TemplateResponse::render(__DIR__ . "/error.twig", [
            "error" => TranslationService::trans('planner_hub.payment_system_not_configured')
        ]);
    }

    // Calcular total usando precios variables reales
    $assignedRepo = new \App\Repositories\OrdersServicesAssignedRepository();
    $serviceRepo = new \App\Repositories\OrdersServiceRepository();
    
    $assigned = $assignedRepo->getAllWithoutOwner(["id_order" => $order->id]);
    $subtotalCalculated = 0;
    
    foreach ($assigned as $a) {
        $service = $serviceRepo->getByIdWithoutOwnershipCheck($a->id_service);
        
        // Usar el precio histórico almacenado (unit_price) si existe
        if (isset($a->unit_price) && $a->unit_price > 0) {
            $unitPrice = $a->unit_price;
        } else {
            // Fallback para órdenes antiguas que no tienen unit_price
            $unitPrice = ($a->is_variable === 'YES' && $a->variable_price !== null) 
                ? $a->variable_price 
                : $service->price;
        }
        
        $subtotalCalculated += $a->quantity * $unitPrice;
    }
    
    // Calculate amounts using real subtotal with variable prices
    $discountType = $order->discount_type ?? 'amount';
    $discountValue = $order->discount_value ?? 0;
    
    // El discount_value ya es el monto real calculado, no necesitamos recalcular
    $descuento = $discountValue;
    
    $base = max($subtotalCalculated - $descuento, 0);
    $taxRate = $order->tax_percentage ?? 0;
    $tax = $base * ($taxRate / 100);
    
    $tipAmount = 0;
    if (!empty($order->id_tip)) {
        $tipsRepo = new TipsRepository();
        $tip = $tipsRepo->getOne(["id" => $order->id_tip]);
        if ($tip && $tip->is_active == 1) {
            $tipAmount = $base * ($tip->percentage / 100);
        }
    }
    
    $total = $base + $tax + $tipAmount;
    
    // Subtract registered advances
    try {
        $db = new \App\Repositories\Connection();
        $db->query("SELECT COALESCE(SUM(amount),0) AS total_advanced FROM orders_advances WHERE id_order = :id AND is_suborder = 0");
        $db->bind(":id", $order->id);
        $db->execute();
        $row = $db->fetchAll()[0] ?? null;
        $sumAdvances = (float)($row->total_advanced ?? 0);
    } catch (\Throwable $e) {
        $sumAdvances = 0;
    }
    $total = max($total - $sumAdvances, 0);
    
    $firstPercent = $order->payment_split_percent_1 ?? 50;
    $firstAmount = round($total * $firstPercent / 100, 2);

    // Obtener información del cliente desde la base de datos
    $userRepo = new \App\Repositories\UserRepository();
    $client = $userRepo->getOne(["id" => $order->id_client]);
    
    // Construir nombre completo del cliente
    $customerName = "";
    if ($client) {
        $nameParts = [];
        if (!empty($client->name)) $nameParts[] = trim($client->name);
        if (!empty($client->lastname)) $nameParts[] = trim($client->lastname);
        $customerName = implode(" ", $nameParts);
    }
    
    // Si no hay nombre en la BD, usar el del POST como fallback
    if (empty($customerName)) {
        $customerName = trim($_POST["customer_name"] ?? "");
    }

    $cardToken = $_POST["customer_token"] ?? null;
    $savedPaymentMethodId = (int)($_POST["saved_payment_method_id"] ?? 0);
    $customerEmail = trim($_POST["customer_email"] ?? "");
    $billingAddress = trim($_POST["billing_address"] ?? "");
    $billingZip = trim((string)($_POST["billing_zip"] ?? ""));

    if ((!$cardToken && $savedPaymentMethodId <= 0 && (float)($_POST['loyalty_points'] ?? 0) <= 0) || !$customerEmail) {
        $logDir = \App\Utils\LocationUtils::getRootLocation() . '/.logs';
        $logFile = $logDir . '/app_error_' . date('Y-m-d') . '.log';
        if (is_dir($logDir)) {
            $msg = "\n[order-access/first POST] Missing payment data. order_id=" . ($order->id ?? '') . " has_token=" . ($cardToken ? 'yes' : 'no') . " has_email=" . ($customerEmail !== '' ? 'yes' : 'no') . " provider=" . ($activeProvider->provider_type ?? '') . "\n";
            @file_put_contents($logFile, date('c') . $msg, FILE_APPEND);
        }
        return TemplateResponse::render(__DIR__ . "/error.twig", [
            "error" => TranslationService::trans('planner_hub.missing_payment_data')
        ]);
    }

    $paymentRequestLabel = TranslationService::trans('planner_hub.order_first_payment', ['order_id' => $order->id]);
    $provider = PaymentProviderFactory::create($activeProvider);
    $savedPaymentService = new OrderAccessSavedPaymentMethodService();
    $chargeResult = $savedPaymentService->chargeFromPost($provider, $activeProvider, $order, (int)$paymentOwnerId, $firstAmount, [
        'note' => $paymentRequestLabel,
        'reference_id' => 'VNV-341' . $order->id,
        'customer_email' => $customerEmail,
        'customer_name' => $customerName,
        'billing_address' => $billingAddress,
        'billing_zip' => $billingZip,
        'source' => 'order_access_first',
        'order_id' => $order->id,
        'payment_type' => 'first',
    ]);
    $charge = $chargeResult['charge'] ?? false;

    if ($charge === false) {
        return TemplateResponse::render(__DIR__ . "/error.twig", [
            "error" => $chargeResult['error'] ?? TranslationService::trans('planner_hub.payment_could_not_be_processed')
        ]);
    }
    if (isset($charge->status) && $charge->status === 'payment_failed') {
        $errorMessage = $charge->_error_details['message'] ?? TranslationService::trans('planner_hub.payment_failed');
        return TemplateResponse::render(__DIR__ . "/error.twig", ["error" => $errorMessage]);
    }
    if (empty($charge->paid) && (empty($charge->status) || !in_array($charge->status, ['completed', 'succeeded', 'COMPLETED'], true))) {
        return TemplateResponse::render(__DIR__ . "/error.twig", [
            "error" => TranslationService::trans('planner_hub.payment_was_not_completed', ['status' => $charge->status ?? 'unknown'])
        ]);
    }

    $cardBrand = null;
    $cardLast4 = null;
    $cardExpMonth = null;
    $cardExpYear = null;
    if (isset($charge->raw)) {
        $raw = $charge->raw;
        if (isset($raw->payment_method_details->card)) {
            $cardBrand = $raw->payment_method_details->card->brand ?? null;
            $cardLast4 = $raw->payment_method_details->card->last4 ?? null;
            $cardExpMonth = $raw->payment_method_details->card->exp_month ?? null;
            $cardExpYear = $raw->payment_method_details->card->exp_year ?? null;
        } elseif (is_object($raw) && method_exists($raw, 'getCardDetails') && $raw->getCardDetails() && method_exists($raw->getCardDetails(), 'getCard') && $raw->getCardDetails()->getCard()) {
            $cardObj = $raw->getCardDetails()->getCard();
            $cardBrand = method_exists($cardObj, 'getCardBrand') ? $cardObj->getCardBrand() : null;
            $cardLast4 = method_exists($cardObj, 'getLast4') ? $cardObj->getLast4() : null;
        }
    }

    $paymentRepo = new OrdersPaymentsRepository();
    $paymentData = [
        "id_order" => $orderId,
        "id_suborder" => null,
        "is_suborder" => 0,
        "amount" => (float)($chargeResult['charged_amount'] ?? $firstAmount),
        "method" => ((float)($chargeResult['charged_amount'] ?? $firstAmount) <= 0.009) ? 'manual' : $activeProvider->provider_type,
        "stripe_charge_id" => $charge->id ?? null,
        "paid_at" => date("Y-m-d H:i:s"),
        "created_at" => date("Y-m-d H:i:s")
    ];
    $paymentData['loyalty_points_redeemed'] = (float)($chargeResult['loyalty']['points'] ?? 0);
    $paymentData['loyalty_discount_amount'] = (float)($chargeResult['loyalty']['discount'] ?? 0);
    $paymentData['loyalty_reservation_token'] = $chargeResult['loyalty']['token'] ?? null;
    if ($cardBrand) $paymentData["card_brand"] = $cardBrand;
    if ($cardLast4) $paymentData["card_last4"] = $cardLast4;
    if ($cardExpMonth) $paymentData["card_exp_month"] = $cardExpMonth;
    if ($cardExpYear) $paymentData["card_exp_year"] = $cardExpYear;
    if (!empty($billingAddress)) {
        $paymentData["billing_address"] = $billingAddress;
    }

    if (!$paymentRepo->add($paymentData)) {
        $savedPaymentService->releaseRewards($chargeResult['loyalty']['token'] ?? null);
        return TemplateResponse::render(__DIR__ . "/error.twig", ["error" => "The payment was authorized, but its accounting record could not be saved. Please contact support before trying again."]);
    }
    $savedPaymentService->commitRewards($chargeResult['loyalty']['token'] ?? null, (int)$order->id_client);

    $orderRepo->update([
        "status_workflow" => "INVOICE_PARTIAL",
        "payment_status" => "paid_half",
    ], ["id" => $orderId]);

    $statusRepo = new OrdersStatusHistoryRepository();
    $statusRepo->add([
        "id_order" => $orderId,
        "status" => "INVOICE_PARTIAL",
        "action_type" => $activeProvider->provider_type . '_payment',
        "note" => TranslationService::trans('planner_hub.client_paid_first_installment'),
        "created_by" => 0,
        "created_at" => date("Y-m-d H:i:s")
    ]);

    $providerName = $activeProvider->provider_type === 'stripe' ? 'Stripe' : ($activeProvider->provider_type === 'square' ? 'Square' : $activeProvider->provider_type);
    $receiptOrderId = (int)$order->id;
    $receiptClientId = (int)$order->id_client;
    $receiptAmount = (float)$firstAmount;
    $receiptChargeId = $charge->id ?? null;
    $receiptIp = $_SERVER["REMOTE_ADDR"] ?? null;
    $receiptUserAgent = $_SERVER["HTTP_USER_AGENT"] ?? null;

    PostResponseTaskService::enqueue(static function () use (
        $orderId,
        $receiptOrderId,
        $receiptClientId,
        $receiptAmount,
        $receiptChargeId,
        $providerName,
        $receiptIp,
        $receiptUserAgent
    ): void {
        try {
            PaymentNotificationService::generatePaymentNotifications($orderId);
        } catch (\Throwable $e) {
            error_log("Failed to generate payment notifications: " . $e->getMessage());
        }

        try {
            $docRepo = new DocumentsLogsRepository();
            $receiptPath = PaymentReceiptPdfGenerator::generateAndSave($receiptOrderId, null, $receiptAmount, $providerName, TranslationService::trans('planner_hub.first_installment_payment'));
            $docRepo->add([
                "id_order" => $receiptOrderId,
                "id_user" => $receiptClientId,
                "doc_type" => "pay_first",
                "file_path" => $receiptPath,
                "hash" => hash_file("sha256", $receiptPath),
                "ip" => $receiptIp,
                "user_agent" => $receiptUserAgent,
                "extra" => json_encode(["order_id" => $receiptOrderId, "charge_id" => $receiptChargeId, "payment_type" => "first"]),
            ]);
        } catch (\Throwable $e) {
            error_log("Failed to generate payment receipt: " . $e->getMessage());
        }
    });

    LocationUtils::redirectInternal("/order-access/success/?token=" . urlencode($token) . "&next=second");
});

$router->run();
