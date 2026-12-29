<?php

declare(strict_types=1);

use App\Repositories\Connection;
use App\Services\LoginService;
use App\Services\VnvPayrollProof;

header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; sandbox");
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    exit;
}
try {
    $user = LoginService::getSession();
    $ref = $_GET['ref'] ?? null;
    if (!$user || !is_string($ref)) {
        throw new DomainException('Receipt unavailable.');
    }
    $file = VnvPayrollProof::read($user, $ref, new Connection());
    header('Content-Type: ' . $file['mime']);
    header('Content-Disposition: attachment; filename="payroll-receipt.' . $file['extension'] . '"');
    header('Content-Length: ' . strlen($file['bytes']));
    echo $file['bytes'];
} catch (Throwable $error) {
    http_response_code(404);
    if (!$error instanceof DomainException) {
        error_log('Payroll receipt lookup failed: ' . get_class($error));
    }
}
exit;
