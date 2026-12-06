<?php

use App\Services\CauseOnCueIntake;

use App\Repositories\LeadIntakeRepository;
use App\Services\EmailService;
use App\Services\GourmetLeadRateLimiter;
use App\Services\PublicRequestNotification;
use App\Services\RetroGlamEditions;
use App\Services\VnvProductionsFormGuard;
use App\Utils\LocationUtils;
use App\Utils\MessageUtil;
use App\Utils\Router;
use App\Utils\SiteContext;

$router = new Router();

function quickRequestField(string $key, int $limit = 1200): string
{
    $value = $_POST[$key] ?? '';
    if (is_array($value)) {
        return '';
    }

    return mb_substr(trim((string)$value), 0, $limit);
}

function quickRequestOwnerId(): int
{
    $owner = (int)($_ENV['VNV_EVENTS_OWNER_ID'] ?? $_ENV['SITE_BUSINESS_USER_ID'] ?? 2);
    return $owner > 0 ? $owner : 2;
}

function quickRequestRedirect(bool $success = false): void
{
    if (!$success && quickRequestField('form_source', 80) === 'header_event_request') {
        LocationUtils::redirectTo(LocationUtils::pathFor('') . '?request_service=general#vnvRequestModal');
    }
    if (quickRequestField('form_source', 80) === 'retro_glam_private_event') {
        LocationUtils::redirectInternal(RetroGlamEditions::requestPath(quickRequestField('retro_edition', 80), 'host', $success));
    }
    $rawPath = (string)parse_url(quickRequestField('return_path', 240), PHP_URL_PATH);
    $route = trim($rawPath, '/');
    $allowed = [
        '',
        'event-production',
        'nonprofit-partnerships',
        'corporate-events',
        'sponsor-activation-production',
        'vnv-support',
        'vnv-events-productions',
    ];
    if (!in_array($route, $allowed, true)) {
        $route = '';
    }

    $target = LocationUtils::pathFor($route);
    if ($success) {
        $target .= (str_contains($target, '?') ? '&' : '?') . 'quick_submitted=1#quick-request-result';
    }
    LocationUtils::redirectTo($target);
}

$router->post(function () {
    $requestType = strtoupper(quickRequestField('request_type', 30));
    $allowedTypes = ['EVENT', 'PRODUCTION', 'NONPROFIT', 'CORPORATE', 'ACTIVATION'];
    if (!in_array($requestType, $allowedTypes, true)) {
        http_response_code(422);
        exit('Unsupported request.');
    }

    if (!CauseOnCueIntake::APPLICATIONS_OPEN && ($requestType === 'NONPROFIT' || quickRequestField('form_source', 80) === 'nonprofit_exploratory_2027')) {
        CauseOnCueIntake::rejectClosed();
    }

    if (quickRequestField('website_confirm', 200) !== '') {
        quickRequestRedirect(true);
    }

    $csrf = quickRequestField('_token', 128);
    $sessionToken = (string)($_SESSION['quick_request_csrf'] ?? '');
    if ($csrf === '' || $sessionToken === '' || !hash_equals($sessionToken, $csrf)) {
        MessageUtil::setMessage('Your form session expired. Please refresh the page and try again.', 'Security', 'warning');
        quickRequestRedirect();
    }

    $now = time();
    $lastSubmit = (int)($_SESSION['quick_request_last_submit'] ?? 0);
    if ($lastSubmit > 0 && ($now - $lastSubmit) < 15) {
        MessageUtil::setMessage('Please wait a few seconds before sending another request.', 'Request', 'warning');
        quickRequestRedirect();
    }

    $name = quickRequestField('contact_name', 191);
    $email = strtolower(quickRequestField('email', 191));
    $phone = quickRequestField('phone', 80);
    $organization = quickRequestField('organization_name', 191);
    $brief = quickRequestField('project_brief', 1800);
    $consent = quickRequestField('consent', 4) === '1';
    $organizationRequired = in_array($requestType, ['NONPROFIT', 'CORPORATE', 'ACTIVATION'], true);
    $isRetroHost = quickRequestField('form_source', 80) === 'retro_glam_private_event';
    $retroSlug = quickRequestField('retro_edition', 80);
    $retroTitle = RetroGlamEditions::TITLES[$retroSlug] ?? null;

    $errors = [];
    if (($isRetroHost || isset($_POST['retro_edition'])) && (!$isRetroHost || $requestType !== 'PRODUCTION' || $retroTitle === null)) {
        $errors[] = 'a valid Retro Glam private edition';
    }
    if ($name === '') $errors[] = 'name';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'valid email';
    if ($organizationRequired && $organization === '') $errors[] = 'organization or brand';
    if (mb_strlen($brief) < 10) $errors[] = 'a short project description';
    if (!$consent) $errors[] = 'contact consent';

    if ($errors !== []) {
        MessageUtil::setMessage('Please complete: ' . implode(', ', $errors) . '.', 'Request', 'warning');
        quickRequestRedirect();
    }

    $ownerId = quickRequestOwnerId();
    // Keep the no-JavaScript New Request fallback, but never leave it unthrottled.
    $isNativeNewRequest = $requestType === 'EVENT' && quickRequestField('form_source', 80) === 'header_event_request';
    if (SiteContext::siteKey() === SiteContext::DEFAULT_SITE_KEY) {
        try {
            if ($isNativeNewRequest) {
                $rate = (new GourmetLeadRateLimiter())->consume($ownerId, 'vnv_new_request_native_fallback');
                if (!$rate['allowed']) {
                    throw new DomainException('Too many requests. Please wait a few minutes before trying again.');
                }
            } else {
                VnvProductionsFormGuard::requireVerified($ownerId, VnvProductionsFormGuard::QUICK, $_POST['recaptcha_token'] ?? null);
            }
        } catch (DomainException $e) {
            MessageUtil::setMessage($e->getMessage(), 'Security', 'warning');
            quickRequestRedirect();
        }
    }

    $labels = [
        'EVENT' => 'Event planning request',
        'PRODUCTION' => 'Full event production consultation',
        'NONPROFIT' => 'Nonprofit support application',
        'CORPORATE' => 'Corporate event invitation request',
        'ACTIVATION' => 'Sponsor activation invitation request',
    ];
    $label = $labels[$requestType];
    $source = preg_replace('/[^a-zA-Z0-9_-]/', '', quickRequestField('form_source', 80)) ?: 'public_quick_request';
    $isExploratoryRequest = $requestType === 'NONPROFIT' && $source === 'nonprofit_exploratory_2027';
    if ($isExploratoryRequest) {
        $label = 'Cause on Cue 2027 exploratory meeting request';
    }
    if ($isRetroHost) {
        $label = 'Retro Glam private event request · ' . $retroTitle;
    }
    $externalId = 'quick-' . strtolower($requestType) . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(3));
    $landingUrl = quickRequestField('landing_url', 500);

    $payload = [
        'request_type' => $requestType,
        'organization_name' => $organization,
        'project_brief' => $brief,
        'form_source' => $source,
        'landing_url' => $landingUrl,
        'utm_source' => quickRequestField('utm_source', 120),
        'utm_medium' => quickRequestField('utm_medium', 120),
        'utm_campaign' => quickRequestField('utm_campaign', 191),
        'utm_term' => quickRequestField('utm_term', 191),
        'utm_content' => quickRequestField('utm_content', 191),
        'gclid' => quickRequestField('gclid', 255),
        'gbraid' => quickRequestField('gbraid', 255),
        'wbraid' => quickRequestField('wbraid', 255),
        'consent' => true,
    ];
    if ($isExploratoryRequest) {
        $payload['campaign_key'] = 'nonprofit_support_2027';
        $payload['request_kind'] = 'exploratory_meeting';
    }
    if ($isRetroHost) {
        $payload['request_kind'] = 'host';
        $payload['retro_edition'] = $retroSlug;
        $payload['retro_edition_title'] = $retroTitle;
        $payload['consent_text'] = 'I agree that VNV Events may contact me about this private event request.';
    }

    try {
        $leadId = (new LeadIntakeRepository())->upsert($ownerId, [
            'source' => 'public_quick_request',
            'external_id' => $externalId,
            'channel' => 'website',
            'contact_name' => $name,
            'email' => $email,
            'phone' => $phone !== '' ? $phone : null,
            'service_requested' => $label,
            'guest_count' => null,
            'venue' => $organization !== '' ? $organization : null,
            'event_date' => null,
            'start_time' => null,
            'end_time' => null,
            'setup_minutes' => 60,
            'availability_status' => 'NEEDS_MANUAL_REVIEW',
            'suggested_manager_id' => null,
            'availability_checked_at' => null,
            'status' => 'NEW',
            'payload_json' => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        ]);
    } catch (Throwable $e) {
        error_log('Public quick request save error: ' . $e->getMessage());
        MessageUtil::setMessage('We could not save your request. Please try again or call (305) 204-5427.', 'Request', 'error');
        quickRequestRedirect();
    }

    try {
        $emailService = new EmailService($ownerId);
        $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
        $safeLabel = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
        $safeOrganization = htmlspecialchars($organization, ENT_QUOTES, 'UTF-8');
        $safeBrief = nl2br(htmlspecialchars($brief, ENT_QUOTES, 'UTF-8'));
        $reference = 'VNV-Q' . $leadId;
        PublicRequestNotification::send(
            $emailService,
            'New ' . $label . ' ' . $reference,
            '<div style="font-family:Arial,sans-serif;max-width:720px"><h2>' . $safeLabel . '</h2><p><strong>Contact:</strong> ' . $safeName . ' &middot; ' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . ($phone !== '' ? ' &middot; ' . htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') : '') . '</p>' . ($organization !== '' ? '<p><strong>Organization / brand:</strong> ' . $safeOrganization . '</p>' : '') . '<p><strong>Brief:</strong><br>' . $safeBrief . '</p><p>Open Level 1 &rarr; Lead Intake to review this request.</p></div>',
            $reference,
            (string)($_ENV['EVENT_REQUEST_EMAIL'] ?? $_ENV['CONTACT_EMAIL'] ?? '')
        );

        $emailService->sendSimpleEmail(
            $email,
            'We received your VNV Events request ' . $reference,
            '<div style="font-family:Arial,sans-serif;max-width:680px;margin:auto;color:#162124"><h2>Thank you, ' . $safeName . '.</h2><p>We received your <strong>' . $safeLabel . '</strong>. Our team will review the brief and contact you for the next appropriate details.</p><p>Reference: <strong>' . $reference . '</strong></p></div>',
            true
        );

    } catch (Throwable $e) {
        error_log('Public quick request email error #' . $leadId . ': ' . $e->getMessage());
    }

    $_SESSION['quick_request_last_submit'] = $now;
    $_SESSION['quick_request_csrf'] = bin2hex(random_bytes(24));
    if ($isRetroHost) {
        $_SESSION['retro_confirmation'][$retroSlug]['host'] = true;
    }
    MessageUtil::setMessage('Your request was received. Reference VNV-Q' . $leadId . '.', 'Thank you', 'success');
    quickRequestRedirect(true);
});

$router->run();
