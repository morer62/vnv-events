<?php

use App\Repositories\OrdersRepository;
use App\Repositories\OrdersPaymentsRepository;
use App\Repositories\PaymentProvidersRepository;
use App\Repositories\DocumentsLogsRepository;
use App\Services\Payment\PaymentProviderFactory;
use App\Services\OrderAccessSavedPaymentMethodService;
use App\Services\TipReceiptPdfGenerator;
use App\Services\ConfigService;
use App\Services\TranslationService;
use App\Utils\Response;
use App\Utils\LocationUtils;

try {
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    header('Content-Type: application/json');
    
    ConfigService::init();
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => TranslationService::trans('planner_hub.initialization_error') . ' ' . $e->getMessage()]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => TranslationService::trans('planner_hub.invalid_request_method')]);
    exit;
}

$token = $_POST["token"] ?? null;
$cardToken = $_POST["customer_token"] ?? null;
$savedPaymentMethodId = (int)($_POST["saved_payment_method_id"] ?? 0);
try {
    $decoded = \App\Services\OrderAccessLink::verify((string)$token);
} catch (\InvalidArgumentException) {
    http_response_code(403);
    echo json_encode(['success'=>false, 'error'=>'Invalid or expired order link.']);
    exit;
}
$orderId = intval($decoded["order_id"]);
$userId = intval($decoded["user_id"]);

$orderRepo = new OrdersRepository();
$order = $orderRepo->getByIdWithoutOwnershipCheck($orderId);

if ($order) {
    $order = (object)$order;
}

if (!$order || !\App\Services\OrderAccessLink::belongsTo($order, $decoded)) {
    echo json_encode(['success' => false, 'error' => TranslationService::trans('planner_hub.no_orders_found')]);
    exit;
}

// Obtener información del cliente desde la base de datos para obtener el email si no se proporcionó
$userRepo = new \App\Repositories\UserRepository();
$client = $userRepo->getOneWithoutOwnership(["id" => $order->id_client]);

$customerEmail = trim((string)($client->email ?? ''));
try {
    $tipCents = \App\Services\EventOrderSettlement::requestedTip($order, $_POST);
    $tipAmount = $tipCents / 100;
} catch (\Throwable $error) {
    http_response_code(409);
    echo json_encode(['success'=>false,'error'=>'This order is not available for a tip. Refresh your link.']);
    exit;
}
$paymentProvidersRepo = new PaymentProvidersRepository();
$paymentOwnerId = $paymentProvidersRepo->getPaymentOwnerIdForOrder($order);
    $activeProvider = $paymentProvidersRepo->getActiveProviderForOwner($paymentOwnerId);

if (!$activeProvider || !$activeProvider->is_verified || !in_array($activeProvider->provider_type, ['stripe', 'square', 'paypal'], true)) {
    echo json_encode(['success' => false, 'error' => TranslationService::trans('planner_hub.payment_provider_not_configured')]);
    exit;
}

if ((!$cardToken && $savedPaymentMethodId <= 0) || !filter_var($customerEmail, FILTER_VALIDATE_EMAIL)
    || ($savedPaymentMethodId > 0 && (int)($_SESSION['vnv_credentials_verified_for'] ?? 0) !== $userId)
    || !empty($_POST['save_payment_method']) || !empty($_POST['auto_charge_consent'])) {
    echo json_encode(['success'=>false,'error'=>'Check the payment method and try again.']);
    exit;
}
// Construir nombre completo del cliente
$customerName = "";
if ($client) {
    $nameParts = [];
    if (!empty($client->name)) $nameParts[] = trim($client->name);
    if (!empty($client->lastname)) $nameParts[] = trim($client->lastname);
    $customerName = implode(" ", $nameParts);
}

try {
    $provider = PaymentProviderFactory::create($activeProvider);
    $paymentOwnerId = $paymentProvidersRepo->getPaymentOwnerIdForOrder($order);
    $savedPaymentService = new OrderAccessSavedPaymentMethodService();
    if ($tipAmount < $provider->getMinimumAmount()) {
        echo json_encode(['success'=>false, 'error'=>'Please enter an amount of at least $' . number_format($provider->getMinimumAmount(), 2) . '.']);
        exit;
    }
    $attempt = \App\Services\EventOrderSettlement::reserveTip($order, $tipCents, $activeProvider->provider_type);
    $chargeResult = $savedPaymentService->chargeFromPost($provider, $activeProvider, $order, (int)$paymentOwnerId, $tipAmount, [
        'note' => TranslationService::trans('planner_hub.gratuity_tip_order', ['order_id' => $order->id]),
        'reference_id' => 'VNV-341' . $order->id,
        'customer_email' => $customerEmail,
        'customer_name' => $customerName,
        'source' => 'order_access_tip',
        'order_id' => $order->id,
        'payment_type' => 'tip',
        'idempotency_key' => $attempt,
    ]);
    $charge = $chargeResult['charge'] ?? false;

    if ($charge && in_array(strtolower((string)($charge->status ?? '')), ['payment_failed','failed','declined','canceled'], true)) {
        \App\Services\EventOrderSettlement::finishTip($order, $attempt, null);
        echo json_encode(['success'=>false, 'error'=>'The payment was declined. Please check your card.']);
        exit;
    }
    if (!$charge || empty($charge->paid) || empty($charge->id)
        || (int)round((float)($charge->amount ?? 0)*100) !== $tipCents
        || strtoupper((string)($charge->currency ?? '')) !== strtoupper((string)($activeProvider->currency ?? 'USD'))) {
        throw new \RuntimeException('Unconfirmed payment.');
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

    $cardDetails = [
        'brand' => $cardBrand,
        'last4' => $cardLast4,
        'exp_month' => $cardExpMonth,
        'exp_year' => $cardExpYear
    ];

    $providerName = $activeProvider->provider_type === 'stripe' ? 'Stripe' : ($activeProvider->provider_type === 'square' ? 'Square' : $activeProvider->provider_type);
    // Persist a successful charge before attempting a PDF; a document failure must not trigger another charge.
    $paymentsRepo = new OrdersPaymentsRepository();
    if (!$paymentsRepo->add([
        'id_order' => $orderId,
        'amount' => $tipAmount,
        'method' => $activeProvider->provider_type,
        'stripe_charge_id' => $charge->id ?? null,
        'paid_at' => date('Y-m-d H:i:s'),
        'card_brand' => $cardBrand,
        'card_last4' => $cardLast4,
        'card_exp_month' => $cardExpMonth,
        'card_exp_year' => $cardExpYear,
        'payment_concept' => \App\Services\EventOrderSettlement::TIP_CONCEPT,
    ])) {
        throw new \RuntimeException('Payment recording needs reconciliation.');
    }
    $paymentId = $paymentsRepo->getLastId();
    if ($paymentId <= 0) throw new \RuntimeException('Missing payment reference.');
    \App\Services\EventOrderSettlement::finishTip($order, $attempt, $paymentId);
    try {
        $pdfPath = TipReceiptPdfGenerator::generateAndSave($orderId, $tipAmount, $providerName, $cardDetails);
        if ($pdfPath) {
            $paymentsRepo->update(['receipt_pdf'=>$pdfPath], ['id'=>$paymentId, 'id_order'=>$orderId]);
            $docRepo = new DocumentsLogsRepository();
            $isUrl = filter_var($pdfPath, FILTER_VALIDATE_URL) !== false;
            $hash = !$isUrl && file_exists($pdfPath) ? hash_file('sha256', $pdfPath) : null;
            $docRepo->add([
                'id_order' => $orderId,
                'id_user' => $userId,
                'file_path' => $pdfPath,
                'doc_type' => 'tip_receipt',
                'hash' => $hash,
                'ip' => $_SERVER["REMOTE_ADDR"] ?? null,
                'user_agent' => $_SERVER["HTTP_USER_AGENT"] ?? null,
                'extra' => json_encode(['tip_amount' => $tipAmount, 'payment_id' => $charge->id])
            ]);
        }
    } catch (\Throwable $error) {
        error_log('[Tips] Receipt needs regeneration for payment #' . $paymentId);
    }
    echo json_encode(['success'=>true, 'message'=>TranslationService::trans('planner_hub.tip_processed_successfully')]);
    exit;
} catch (\Throwable $e) {
    error_log('[Tips] Check payment status for order #' . $orderId . ' (' . get_class($e) . ')');
    http_response_code(409);
    echo json_encode(['success'=>false, 'error'=>'Please contact VNV Events to confirm the payment status before trying again.']);
    exit;
}

