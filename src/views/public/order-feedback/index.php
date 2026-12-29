<?php

declare(strict_types=1);

use App\Repositories\Connection;
use App\Services\OrderFeedbackService;

header('Cache-Control: private, no-store');
header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo json_encode(['success'=>false, 'message'=>'Use the feedback form on your order.']);
    return;
}
try {
    (new OrderFeedbackService(new Connection()))->submit($_POST);
    echo json_encode(['success'=>true, 'message'=>'Thank you. Your message was sent to our team.']);
} catch (DomainException $e) {
    http_response_code($e->getCode() ?: 403);
    echo json_encode(['success'=>false, 'message'=>$e->getMessage()]);
} catch (Throwable $e) {
    error_log('Order feedback unavailable: '.get_class($e));
    http_response_code(503);
    echo json_encode(['success'=>false, 'message'=>'Unable to send your message. Please try again.']);
}
