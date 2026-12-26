<?php

use App\Repositories\EventRequestRepository;
use App\Repositories\LeadIntakeRepository;
use App\Repositories\CommercialPartnershipRepository;
use App\Services\EmailService;
use App\Services\GourmetLandingAttributionService;
use App\Services\PublicRequestNotification;
use App\Services\PublicEventRequestReceipt;
use App\Services\LoginService;
use App\Utils\LocationUtils;
use App\Utils\MessageUtil;
use App\Utils\Router;

$router = new Router();

function eventRequestRedirectBack(): void
{
    $fallback = LocationUtils::pathFor('');
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    if ($referer !== '') {
        LocationUtils::redirectTo($referer);
    }
    LocationUtils::redirectTo($fallback);
}

function eventRequestRedirectSuccess(int $requestId = 0, string $formSource = 'public_event_request'): void
{
    $session = LoginService::getSession();
    if ($session && (int)$session->getLevel() === 5) {
        LocationUtils::redirectInternal('panel/home');
    }

    $receipt = PublicEventRequestReceipt::issue($_SESSION, $requestId, $formSource);
    LocationUtils::redirectTo(LocationUtils::pathFor('sucess-request/') . ($receipt ? '?receipt=' . $receipt : ''));
}

function eventRequestMailTo(): string
{
    $candidates = [
        trim((string)($_ENV['EVENT_REQUEST_EMAIL'] ?? '')),
        trim((string)($_ENV['CONTACT_EMAIL'] ?? '')),
        trim((string)($_ENV['MAIL_FROM_EMAIL'] ?? '')),
        trim((string)($_ENV['STRIPE_SUPPORT_EMAIL'] ?? '')),
        trim((string)($_ENV['SQUARE_SUPPORT_EMAIL'] ?? '')),
    ];

    foreach ($candidates as $email) {
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $email;
        }
    }

    return '';
}

function eventRequestOwnerId(): int
{
    $envOwner = (int)($_ENV['VNV_EVENTS_OWNER_ID'] ?? 0);
    if ($envOwner > 0) {
        return $envOwner;
    }

    $session = LoginService::getSession();
    if ($session && (int)$session->getOwner() > 0) {
        return (int)$session->getOwner();
    }

    return 1;
}

function eventRequestRecaptchaSecret(): string
{
    return trim((string)($_ENV['RECAPTCHA_SECRET_KEY'] ?? ''));
}

function eventRequestRecaptchaMinScore(): float
{
    $value = $_ENV['RECAPTCHA_MIN_SCORE'] ?? 0.5;
    $score = is_numeric($value) ? (float)$value : 0.5;

    if ($score < 0) {
        return 0.0;
    }

    if ($score > 1) {
        return 1.0;
    }

    return $score;
}

function eventRequestVerifyRecaptcha(string $token, string $remoteIp = ''): array
{
    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    if (str_contains($host, 'localhost') || str_contains($host, '127.0.0.1')) {
        return [
            'success' => true,
            'message' => 'local bypass',
            'score' => null,
            'response' => null,
        ];
    }

    $secret = eventRequestRecaptchaSecret();
    $minScore = eventRequestRecaptchaMinScore();

    if ($secret === '') {
        return [
            'success' => false,
            'message' => 'Missing RECAPTCHA_SECRET_KEY.',
            'score' => null,
            'response' => null,
        ];
    }

    if ($token === '') {
        return [
            'success' => false,
            'message' => 'Missing recaptcha token.',
            'score' => null,
            'response' => null,
        ];
    }

    $payload = [
        'secret'   => $secret,
        'response' => $token,
    ];

    if ($remoteIp !== '') {
        $payload['remoteip'] = $remoteIp;
    }

    $postData = http_build_query($payload);

    $options = [
        'http' => [
            'method'  => 'POST',
            'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
            'content' => $postData,
            'timeout' => 10,
        ],
    ];

    $context = stream_context_create($options);
    $result = @file_get_contents('https://www.google.com/recaptcha/api/siteverify', false, $context);

    if ($result === false) {
        return [
            'success' => false,
            'message' => 'Could not contact Google reCAPTCHA.',
            'score' => null,
            'response' => null,
        ];
    }

    $decoded = json_decode($result, true);

    if (!is_array($decoded)) {
        return [
            'success' => false,
            'message' => 'Invalid reCAPTCHA response.',
            'score' => null,
            'response' => $result,
        ];
    }

    $success = (bool)($decoded['success'] ?? false);
    $score = isset($decoded['score']) && is_numeric($decoded['score']) ? (float)$decoded['score'] : null;
    $action = trim((string)($decoded['action'] ?? ''));

    if (!$success) {
        return [
            'success' => false,
            'message' => 'Google rejected the reCAPTCHA token.',
            'score' => $score,
            'response' => $decoded,
        ];
    }

    if ($action !== '' && $action !== 'public_event_request') {
        return [
            'success' => false,
            'message' => 'Invalid reCAPTCHA action.',
            'score' => $score,
            'response' => $decoded,
        ];
    }

    if ($score !== null && $score < $minScore) {
        return [
            'success' => false,
            'message' => 'Low reCAPTCHA score.',
            'score' => $score,
            'response' => $decoded,
        ];
    }

    return [
        'success' => true,
        'message' => 'ok',
        'score' => $score,
        'response' => $decoded,
    ];
}

$router->post(function () {
    $eventAddress = trim((string)($_POST['event_address'] ?? ''));
    $eventDate = trim((string)($_POST['event_date'] ?? ''));
    $eventTime = trim((string)($_POST['event_time'] ?? ''));
    $guestCount = (int)($_POST['guest_count'] ?? 0);
    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $details = trim((string)($_POST['details'] ?? ''));
    $formSource = trim((string)($_POST['form_source'] ?? 'public_home_modal'));
    $servicesRaw = (string)($_POST['selected_services'] ?? '[]');
    $recaptchaToken = trim((string)($_POST['recaptcha_token'] ?? ''));
    $contactConsent = (string)($_POST['contact_consent'] ?? '');

    if ($eventAddress === '' || $eventDate === '' || $eventTime === '' || $fullName === '' || $email === '' || $phone === '') {
        MessageUtil::setMessage('Please complete required fields before sending your request.', 'Validation', 'warning');
        eventRequestRedirectBack();
    }

    if ($contactConsent !== '1') {
        MessageUtil::setMessage('Please confirm that VNV Events may contact you about this request.', 'Consent', 'warning');
        eventRequestRedirectBack();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        MessageUtil::setMessage('Please enter a valid email address.', 'Validation', 'warning');
        eventRequestRedirectBack();
    }

    $recaptchaCheck = eventRequestVerifyRecaptcha(
        $recaptchaToken,
        (string)($_SERVER['REMOTE_ADDR'] ?? '')
    );

    if (!$recaptchaCheck['success']) {
        error_log(
            'Public event request reCAPTCHA failed: '
            . $recaptchaCheck['message']
            . ' | score=' . var_export($recaptchaCheck['score'], true)
            . ' | response=' . json_encode($recaptchaCheck['response'])
        );

        MessageUtil::setMessage('Security verification failed. Please try again.', 'Security', 'warning');
        eventRequestRedirectBack();
    }

    $services = json_decode($servicesRaw, true);
    if (!is_array($services)) {
        $services = [];
    }

    $services = array_values(array_filter(array_map(function ($service) {
        return is_string($service) ? trim($service) : '';
    }, $services), function ($service) {
        return $service !== '';
    }));

    try {
        $commercial = \App\Services\VnvCommercialIntake::project($services, $_POST);
    } catch (\InvalidArgumentException $e) {
        MessageUtil::setMessage($e->getMessage(), 'Validation', 'warning');
        eventRequestRedirectBack();
    }
    $guestCount = $commercial['peak_daily_guests'] ?? $guestCount;
    if ($commercial['notes'] !== '') {
        $details = trim($details . "\n" . $commercial['notes']);
    }

    $sessionUser = LoginService::getSession();
    $ownerId = eventRequestOwnerId();
    $requestId = null;

    try {
        $requestRepo = new EventRequestRepository();
        $requestId = $requestRepo->createFromPublicForm([
            'id_owner' => $ownerId,
            'id_user' => $sessionUser ? (int)$sessionUser->getId() : null,
            'full_name' => $fullName,
            'email' => $email,
            'phone' => $phone,
            'event_address' => $eventAddress,
            'event_date' => $eventDate,
            'event_time' => $eventTime,
            'guest_count' => $guestCount > 0 ? $guestCount : null,
            'selected_services' => json_encode($services, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'details' => $details,
            'form_source' => $formSource,
            'status' => 'NEW',
            'is_archived' => 0,
        ]);
    } catch (\Throwable $e) {
        error_log('Public event request save error: ' . $e->getMessage());
        MessageUtil::setMessage('Could not save your request. Please try again.', 'Request', 'error');
        eventRequestRedirectBack();
    }

    // Feed the same pre-CRM queue used by ManyChat. This is intentionally
    // best-effort so a temporary scheduling/Lead Intake issue never loses the
    // already-persisted public request.
    try {
        $leadPayload = [
            'event_request_id' => $requestId,
            'source' => $formSource,
            'selected_services' => $services,
            'details' => $details,
            'event_address' => $eventAddress,
            'event_date' => $eventDate,
            'event_time' => $eventTime,
            'guest_count' => $guestCount > 0 ? $guestCount : null,
            'recaptcha_score' => $recaptchaCheck['score'] ?? null,
        ];
        if ($commercial['peak_daily_guests'] !== null) $leadPayload['peak_daily_guests'] = $commercial['peak_daily_guests'];
        if ($commercial['event_days'] !== null) $leadPayload['event_days'] = $commercial['event_days'];
        if (is_array($_POST['gourmet_campaign'] ?? null)) {
            $leadPayload += GourmetLandingAttributionService::modalMetadata($formSource, $services, $_POST['gourmet_campaign']);
        }

        (new LeadIntakeRepository())->upsert($ownerId, [
            'source' => 'public_multistep',
            'external_id' => 'event-request-' . $requestId,
            'channel' => 'website',
            'contact_name' => $fullName,
            'email' => $email,
            'phone' => $phone,
            'service_requested' => $services !== [] ? mb_substr(implode(', ', $services), 0, 191) : null,
            'guest_count' => $guestCount > 0 ? $guestCount : null,
            'venue' => $eventAddress,
            'event_date' => $eventDate,
            'start_time' => $eventTime,
            'end_time' => null,
            'setup_minutes' => 60,
            'availability_status' => 'NEEDS_MANUAL_REVIEW',
            'suggested_manager_id' => null,
            'availability_checked_at' => null,
            'status' => 'NEW',
            'payload_json' => json_encode($leadPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        ]);
    } catch (\Throwable $e) {
        error_log('Public event request Lead Intake sync error for request #' . $requestId . ': ' . $e->getMessage());
    }

    // Preserve the proven Event Request and Lead Intake workflows while also
    // representing corporate enquiries in the commercial pipeline.
    if ($formSource === 'corporate_events' || $commercial['program'] !== null) {
        try {
            (new CommercialPartnershipRepository())->createPublicOpportunity($ownerId, 'vnvevents', $commercial['program'] ?? 'CORPORATE', [
                'organization_name' => $commercial['organization_name'],
                'budget_range' => $commercial['budget_range'],
                'contact_name' => $fullName,
                'email' => $email,
                'phone' => $phone,
                'event_name' => ($commercial['event_type'] ?: 'Event request') . ' #' . $requestId,
                'event_date' => $eventDate,
                'venue' => $eventAddress,
                'guest_count' => $guestCount > 0 ? $guestCount : null,
                'requested_services' => $services,
                'desired_outcomes' => $details,
                'source' => $formSource,
                'consent_text' => 'I agree that VNV Events may contact me about this event request.',
                '_remote_ip' => (string)($_SERVER['REMOTE_ADDR'] ?? ''),
                '_ip_salt' => (string)($_ENV['APP_KEY'] ?? 'vnv-events'),
                '_user_agent' => (string)($_SERVER['HTTP_USER_AGENT'] ?? ''),
            ]);
        } catch (\Throwable $e) {
            error_log('Corporate commercial pipeline sync error for request #' . $requestId . ': ' . $e->getMessage());
        }
    }

    $subject = 'New VNV Event Request #' . $requestId . ' - ' . $fullName;

    $servicesHtml = $services
        ? '<ul style="margin:8px 0 0;padding-left:18px;"><li>' . implode('</li><li>', array_map('htmlspecialchars', $services)) . '</li></ul>'
        : '<span style="color:#6b7280;">No services selected</span>';

    $body = '
    <div style="font-family:Arial,sans-serif;line-height:1.55;color:#111827;max-width:760px;margin:0 auto;">
        <h2 style="margin:0 0 10px;">New event request received</h2>
        <p style="margin:0 0 16px;color:#4b5563;">A visitor/client completed the VNV Events request popup. This request is now saved in the Level 1 dashboard.</p>
        <table style="width:100%;border-collapse:collapse;">
            <tr><td style="padding:8px;border:1px solid #e5e7eb;"><strong>Request ID</strong></td><td style="padding:8px;border:1px solid #e5e7eb;">' . htmlspecialchars((string)$requestId) . '</td></tr>
            <tr><td style="padding:8px;border:1px solid #e5e7eb;"><strong>Full name</strong></td><td style="padding:8px;border:1px solid #e5e7eb;">' . htmlspecialchars($fullName) . '</td></tr>
            <tr><td style="padding:8px;border:1px solid #e5e7eb;"><strong>Email</strong></td><td style="padding:8px;border:1px solid #e5e7eb;">' . htmlspecialchars($email) . '</td></tr>
            <tr><td style="padding:8px;border:1px solid #e5e7eb;"><strong>Phone</strong></td><td style="padding:8px;border:1px solid #e5e7eb;">' . htmlspecialchars($phone) . '</td></tr>
            <tr><td style="padding:8px;border:1px solid #e5e7eb;"><strong>Event date</strong></td><td style="padding:8px;border:1px solid #e5e7eb;">' . htmlspecialchars($eventDate) . '</td></tr>
            <tr><td style="padding:8px;border:1px solid #e5e7eb;"><strong>Event time</strong></td><td style="padding:8px;border:1px solid #e5e7eb;">' . htmlspecialchars($eventTime) . '</td></tr>
            <tr><td style="padding:8px;border:1px solid #e5e7eb;"><strong>Guest count</strong></td><td style="padding:8px;border:1px solid #e5e7eb;">' . ($guestCount > 0 ? (string)$guestCount : 'Not provided') . '</td></tr>
            <tr><td style="padding:8px;border:1px solid #e5e7eb;"><strong>Event address</strong></td><td style="padding:8px;border:1px solid #e5e7eb;">' . htmlspecialchars($eventAddress) . '</td></tr>
            <tr><td style="padding:8px;border:1px solid #e5e7eb;"><strong>Form source</strong></td><td style="padding:8px;border:1px solid #e5e7eb;">' . htmlspecialchars($formSource) . '</td></tr>
            <tr><td style="padding:8px;border:1px solid #e5e7eb;"><strong>reCAPTCHA score</strong></td><td style="padding:8px;border:1px solid #e5e7eb;">' . htmlspecialchars((string)($recaptchaCheck['score'] ?? 'n/a')) . '</td></tr>
        </table>
        <div style="margin-top:14px;">
            <strong>Selected services</strong>
            ' . $servicesHtml . '
        </div>
        <div style="margin-top:14px;">
            <strong>Details</strong>
            <p style="margin:6px 0 0;color:#374151;">' . nl2br(htmlspecialchars($details !== '' ? $details : 'No additional details provided.')) . '</p>
        </div>
    </div>';

    $emailDelivered = false;
    try {
        $emailService = new EmailService($ownerId);
        $emailDelivered = PublicRequestNotification::send($emailService, $subject, $body, 'event #' . $requestId);
    } catch (\Throwable $e) {
        error_log('Public event request email error: ' . $e->getMessage());
    }

    MessageUtil::setMessage(
        $emailDelivered
            ? 'Your request was sent successfully.'
            : 'Your request was received successfully. Our team can already see it in the dashboard.',
        'Success',
        'success'
    );
    eventRequestRedirectSuccess((int)$requestId, $formSource);
});

$router->run();
