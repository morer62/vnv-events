<?php
use App\Utils\Router;
use App\Utils\TemplateResponse;
use App\Services\EmailService;
use App\Services\SupportRequestForm;
use App\Services\VnvProductionsFormGuard;
use App\Utils\SiteContext;

$router = new Router();
// This page contains a per-session CSRF token and must not be shared by caches.
header('Cache-Control: private, no-store');

$router->get(function () {
    return TemplateResponse::render(__DIR__ . '/index.twig', [
        'sent' => false,
        'error' => '',
        'csrf_token' => SupportRequestForm::csrfToken($_SESSION),
        'form_values' => [],
    ]);
});

$router->post(function () {
    try {
        $submission = SupportRequestForm::validate($_POST, $_SESSION);
        if ($submission['discard']) {
            return TemplateResponse::render(__DIR__ . '/index.twig', [
                'sent' => true,
                'error' => '',
                'csrf_token' => SupportRequestForm::renewCsrfToken($_SESSION),
                'form_values' => [],
            ]);
        }
        VnvProductionsFormGuard::requireVerified(
            SiteContext::businessOwnerId(),
            VnvProductionsFormGuard::SUPPORT,
            $_POST['recaptcha_token'] ?? null
        );
    } catch (\DomainException $exception) {
        http_response_code(400);
        return TemplateResponse::render(__DIR__ . '/index.twig', [
            'sent' => false,
            'error' => $exception->getMessage(),
            'csrf_token' => SupportRequestForm::csrfToken($_SESSION),
            'form_values' => $submission ?? [],
        ]);
    }

    $to = "info@vnvevents.com";
    $subject = "Support Request from VNV Events";
    $body = "Name: {$submission['name']}\nEmail: {$submission['email']}\n\nMessage:\n{$submission['message']}\n";

    try {
        $sent = (new EmailService(SiteContext::businessOwnerId()))
            ->sendSimpleEmail($to, $subject, $body, false);
    } catch (\Throwable $exception) {
        error_log('Support request email failed: ' . $exception->getMessage());
        $sent = false;
    }

    if (!$sent) http_response_code(503);
    return TemplateResponse::render(__DIR__ . '/index.twig', [
        'sent' => $sent,
        'error' => $sent ? '' : 'We could not send your message right now. Please email us directly.',
        'csrf_token' => $sent
            ? SupportRequestForm::renewCsrfToken($_SESSION)
            : SupportRequestForm::csrfToken($_SESSION),
        'form_values' => $sent ? [] : $submission,
    ]);
});

try {
    $router->run();
} catch (\Throwable $exception) {
    error_log('Support form unavailable: ' . $exception->getMessage());
    http_response_code(503);
    echo 'Support is temporarily unavailable. Please email info@vnvevents.com directly.';
}
