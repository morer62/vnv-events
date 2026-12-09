<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}
$secret = setting('WATERFRONT_STRIPE_WEBHOOK_SECRET');
if (!PaymentSettings::testKeyConfigured() || !str_starts_with($secret,'whsec_')) {
    http_response_code(503);
    exit;
}
try {
    $raw = file_get_contents('php://input', false, null, 0, 1048577);
    if ($raw === false || strlen($raw) > 1048576) {
        http_response_code(413);
        exit;
    }
    $event = Stripe\Webhook::constructEvent($raw, $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '', $secret);
} catch (Throwable) {
    http_response_code(400);
    exit;
}
if (in_array($event->type, ['checkout.session.completed','checkout.session.async_payment_succeeded'],true)) {
    $session = $event->data->object;
    if (($session->metadata->waterfront_program ?? '') === 'membership' && ($session->payment_status ?? '') === 'paid') {
        try {
            $account = (string)($event->account ?? 'platform');
            if ($account !== 'platform' && !preg_match('/\Aacct_[A-Za-z0-9]{8,95}\z/D',$account)) {
                throw new RuntimeException('Invalid payment account.');
            }
            $club = new Club(connectClub(), sendClubLink(...));
            $club->membershipPayments()->reconcile((string)$session->id,$account);
        } catch (Throwable $error) {
            error_log('Waterfront membership payment reconciliation failed (' . get_class($error) . ').');
            http_response_code(503);
            exit;
        }
    }
}
http_response_code(204);
