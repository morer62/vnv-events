<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
if (setting('WATERFRONT_TICKET_SANDBOX_WEBHOOK_ENABLED','0')!=='1') {
    http_response_code(404);
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? '')!=='POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}
try {
    if (setting('WATERFRONT_ENV')!=='local' && in_array($_SERVER['HTTPS'] ?? '',['','off'],true)) {
        http_response_code(400);
        exit;
    }
    $raw=file_get_contents('php://input',false,null,0,262145);
    $signature=(string)($_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '');
    if ($raw===false || strlen($raw)>262144 || strlen($signature)>2048) {
        http_response_code(413);
        exit;
    }
    $account=setting('WATERFRONT_TICKET_SANDBOX_ACCOUNT');
    $secret=setting('WATERFRONT_TICKET_SANDBOX_WEBHOOK_SECRET');
    if ($account==='' || $secret===setting('WATERFRONT_STRIPE_WEBHOOK_SECRET')) {
        throw new RuntimeException('A separate ticket webhook must be configured.');
    }
    $notice=TicketWebhookInbox::notice($raw,$signature,$secret,$account);
    if ($notice!==null) (new TicketWebhookInbox(connectClub(),$account))->enqueue($notice);
    http_response_code(204);
} catch (ClubError $err) {
    http_response_code($err->status);
} catch (Throwable $err) {
    error_log('Waterfront ticket sandbox webhook could not persist the notice ('.get_class($err).').');
    http_response_code(503);
}
