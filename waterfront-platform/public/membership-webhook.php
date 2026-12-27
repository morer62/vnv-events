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
try {
    $raw = file_get_contents('php://input', false, null, 0, 1048577);
    if ($raw === false || strlen($raw) > 1048576) {
        http_response_code(413);
        exit;
    }
    $club = new Club(connectClub(), sendClubLink(...));
    $candidates = $club->paymentProviders()->webhookCandidates();
    $legacySecret = setting('WATERFRONT_STRIPE_WEBHOOK_SECRET');
    if (PaymentSettings::testKeyConfigured() && str_starts_with($legacySecret, 'whsec_')) {
        $candidates[] = ['webhook_secret'=>$legacySecret, 'legacy'=>true];
    }
    if (!$candidates) { http_response_code(503); exit; }
    $event = null;
    $matched = null;
    foreach ($candidates as $candidate) {
        try {
            $event = Stripe\Webhook::constructEvent($raw, $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '', $candidate['webhook_secret']);
            $matched = $candidate;
            break;
        } catch (Throwable) { /* Try the next dedicated signing secret. */ }
    }
    if (!$event || !$matched) { http_response_code(400); exit; }
} catch (Throwable) {
    http_response_code(503);
    exit;
}
if (in_array($event->type,['checkout.session.completed','checkout.session.expired','payment_intent.succeeded','setup_intent.succeeded','setup_intent.canceled'],true)) {
    $object=$event->data->object;
    $metadata=$object->metadata;
    if (($metadata->waterfront_program ?? '')==='club_ticket') {
        if ($event->type!=='payment_intent.succeeded' || !empty($event->account) || !isset($matched['environment'])
            || ($event->livemode ?? null)!==($matched['environment']==='production')
            || !preg_match('/\A[a-f0-9]{32}\z/D',$metadata->ticket_id ?? '')) {
            http_response_code(400);
            exit;
        }
        try {
            $club->ticketSales()->webhook($matched,$metadata->ticket_id,(string)$object->id);
        } catch (Throwable $error) {
            error_log('Waterfront ticket reconciliation failed ('.get_class($error).').');
            http_response_code(503);
            exit;
        }
        http_response_code(204);
        exit;
    }
    if (($metadata->waterfront_program ?? '')==='saved_card' && in_array($object->object,['checkout.session','setup_intent'],true)) {
        if (!empty($event->account) || !isset($matched['environment']) || ($event->livemode ?? null)!==($matched['environment']==='production')
            || !preg_match('/\A[a-f0-9]{32}\z/D',$metadata->card_setup ?? '')) {
            http_response_code(400);
            exit;
        }
        try {
            $club->paymentMethods()->sync($metadata->card_setup,$matched,(string)$object->id);
        } catch (Throwable $error) {
            error_log('Waterfront saved card reconciliation failed ('.get_class($error).').');
            http_response_code(503);
            exit;
        }
        http_response_code(204);
        exit;
    }
    if (($metadata->waterfront_program ?? '')==='renewal') {
        if (!empty($event->account) || !isset($matched['environment']) || ($event->livemode ?? null)!==($matched['environment']==='production')
            || !preg_match('/\A[a-f0-9]{32}\z/D',$metadata->enrollment ?? '')) {
            http_response_code(400);
            exit;
        }
        try {
            $club->subscriptions()->sync($metadata->enrollment,$matched,(string)$object->id);
        } catch (Throwable $error) {
            error_log('Waterfront renewal reconciliation failed ('.get_class($error).').');
            http_response_code(503);
            exit;
        }
        http_response_code(204);
        exit;
    }
}
if ($event->type==='payment_intent.succeeded' && ($event->data->object->metadata->waterfront_flow ?? '')==='embedded') {
    $intent=$event->data->object;
    $program=$intent->metadata->waterfront_program ?? '';
    $sandbox=$program==='membership_sandbox';
    if (!in_array($program,['membership','membership_sandbox'],true) || !empty($event->account)
        || ($event->livemode ?? null)!==!$sandbox || ($matched['environment'] ?? '')!==($sandbox?'sandbox':'production')) {
        http_response_code(400);
        exit;
    }
    try {
        $club->annualCards()->webhook($matched,(string)$intent->metadata->offer_id,(string)$intent->id,$sandbox);
    } catch (Throwable $error) {
        error_log('Waterfront annual card reconciliation failed ('.get_class($error).').');
        http_response_code(503);
        exit;
    }
}
if (in_array($event->type, ['checkout.session.completed','checkout.session.async_payment_succeeded'],true)) {
    $session = $event->data->object;
    $program = $session->metadata->waterfront_program ?? '';
    if (in_array($program,['membership','membership_sandbox'],true) && ($session->payment_status ?? '') === 'paid') {
        try {
            $sandbox = $program==='membership_sandbox';
            if ($sandbox && (($matched['environment'] ?? '') !== 'sandbox' || ($event->livemode ?? null)!==false)) {
                throw new RuntimeException('Sandbox membership payment from an unexpected environment.');
            }
            $account = (string)($event->account ?? 'platform');
            if ($account !== 'platform' && !preg_match('/\Aacct_[A-Za-z0-9]{8,95}\z/D',$account)) {
                throw new RuntimeException('Invalid payment account.');
            }
            $gateway = $club->membershipPayments($matched);
            $gateway->reconcile((string)$session->id,$account,$sandbox);
        } catch (Throwable $error) {
            error_log('Waterfront membership payment reconciliation failed (' . get_class($error) . ').');
            http_response_code(503);
            exit;
        }
    }
}
http_response_code(204);
