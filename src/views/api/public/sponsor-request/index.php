<?php

use App\Services\EmailService;
use App\Services\PublicRequestNotification;
use App\Services\VnvProductionsFormGuard;
use App\Repositories\CommercialPartnershipRepository;
use App\Utils\LocationUtils;
use App\Utils\MessageUtil;
use App\Utils\Router;
use App\Utils\SiteContext;

$router = new Router();

function sponsorRequestRedirectBack(): void
{
    $fallback = LocationUtils::pathFor('');
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    if ($referer !== '') {
        LocationUtils::redirectTo($referer);
    }
    LocationUtils::redirectTo($fallback);
}

function sponsorRequestRedirectSuccess(): void
{
    LocationUtils::redirectTo(LocationUtils::pathFor('sucess-request'));
}

function sponsorRequestMailTo(): string
{
    $candidates = [
        trim((string)($_ENV['SPONSOR_REQUEST_EMAIL'] ?? '')),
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

function sponsorRequestDecodeJsonArray(string $raw): array
{
    $items = json_decode($raw, true);

    if (!is_array($items)) {
        return [];
    }

    $items = array_map(function ($item) {
        return trim((string)$item);
    }, $items);

    $items = array_filter($items, function ($item) {
        return $item !== '';
    });

    return array_values(array_unique($items));
}

$router->post(function () {
    if (SiteContext::siteKey() !== SiteContext::DEFAULT_SITE_KEY) {
        http_response_code(404);
        return;
    }

    $company = trim((string)($_POST['company'] ?? ''));
    $role = trim((string)($_POST['role'] ?? ''));
    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $details = trim((string)($_POST['details'] ?? ''));
    $formSource = trim((string)($_POST['form_source'] ?? 'public_sponsor_modal'));
    $selectedEventsRaw = (string)($_POST['selected_events'] ?? '[]');
    $selectedPackagesRaw = (string)($_POST['selected_packages'] ?? '[]');
    $contactConsent = (string)($_POST['contact_consent'] ?? '');

    if (
        $company === '' ||
        $role === '' ||
        $fullName === '' ||
        $email === '' ||
        $phone === ''
    ) {
        MessageUtil::setMessage('Please complete required fields before sending your sponsor request.', 'Validation', 'warning');
        sponsorRequestRedirectBack();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        MessageUtil::setMessage('Please enter a valid email address.', 'Validation', 'warning');
        sponsorRequestRedirectBack();
    }

    if ($contactConsent !== '1') {
        MessageUtil::setMessage('Please confirm that VNV Events may contact you about this sponsorship request.', 'Consent', 'warning');
        sponsorRequestRedirectBack();
    }

    $selectedEvents = sponsorRequestDecodeJsonArray($selectedEventsRaw);
    $selectedPackages = sponsorRequestDecodeJsonArray($selectedPackagesRaw);

    if (empty($selectedEvents)) {
        MessageUtil::setMessage('Please select at least one event.', 'Validation', 'warning');
        sponsorRequestRedirectBack();
    }

    if (empty($selectedPackages)) {
        MessageUtil::setMessage('Please select at least one sponsor package.', 'Validation', 'warning');
        sponsorRequestRedirectBack();
    }

    $ownerId = max(1, (int)($_ENV['VNV_EVENTS_OWNER_ID'] ?? 2));
    try {
        $recaptchaScore = VnvProductionsFormGuard::requireVerified($ownerId, VnvProductionsFormGuard::SPONSOR, $_POST['recaptcha_token'] ?? null);
    } catch (DomainException $e) {
        MessageUtil::setMessage($e->getMessage(), 'Security', 'warning');
        sponsorRequestRedirectBack();
    }

    try {
        $submission = (new CommercialPartnershipRepository())->submitPublicOpportunity($ownerId, 'vnvevents', 'SPONSORSHIP', [
            'organization_name' => $company,
            'contact_name' => $fullName,
            'contact_role' => $role,
            'email' => $email,
            'phone' => $phone,
            'event_name' => implode(', ', $selectedEvents),
            'requested_services' => $selectedPackages,
            'desired_outcomes' => $details,
            'source' => $formSource,
            'consent_text' => 'I agree that VNV Events may contact me about this sponsorship request.',
            '_remote_ip' => (string)($_SERVER['REMOTE_ADDR'] ?? ''),
            '_ip_salt' => (string)($_ENV['APP_KEY'] ?? 'vnv-events'),
            '_user_agent' => (string)($_SERVER['HTTP_USER_AGENT'] ?? ''),
        ]);
    } catch (\Throwable $e) {
        error_log('Public sponsor CRM save error: ' . $e->getMessage());
        MessageUtil::setMessage('Could not save your sponsor request. Please try again.', 'Request', 'error');
        sponsorRequestRedirectBack();
    }

    $opportunityId = $submission['id'];
    if (!$submission['created']) {
        MessageUtil::setMessage('Your sponsor request was already received. Reference VNV-' . $opportunityId . '.', 'Success', 'success');
        sponsorRequestRedirectSuccess();
    }

    $mailTo = sponsorRequestMailTo();

    $subject = 'New Sponsor Request #' . $opportunityId . ' - ' . $company . ' - ' . $fullName;

    $eventsHtml = '<ul style="margin:8px 0 0;padding-left:18px;"><li>' .
        implode('</li><li>', array_map('htmlspecialchars', $selectedEvents)) .
        '</li></ul>';

    $packagesHtml = '<ul style="margin:8px 0 0;padding-left:18px;"><li>' .
        implode('</li><li>', array_map('htmlspecialchars', $selectedPackages)) .
        '</li></ul>';

    $body = '
    <div style="font-family:Arial,sans-serif;line-height:1.55;color:#111827;max-width:760px;margin:0 auto;">
        <h2 style="margin:0 0 10px;">New sponsor request received</h2>
        <p style="margin:0 0 16px;color:#4b5563;">A visitor completed the public sponsor modal.</p>

        <table style="width:100%;border-collapse:collapse;">
            <tr>
                <td style="padding:8px;border:1px solid #e5e7eb;"><strong>Company</strong></td>
                <td style="padding:8px;border:1px solid #e5e7eb;">' . htmlspecialchars($company) . '</td>
            </tr>
            <tr>
                <td style="padding:8px;border:1px solid #e5e7eb;"><strong>Role / Title</strong></td>
                <td style="padding:8px;border:1px solid #e5e7eb;">' . htmlspecialchars($role) . '</td>
            </tr>
            <tr>
                <td style="padding:8px;border:1px solid #e5e7eb;"><strong>Full name</strong></td>
                <td style="padding:8px;border:1px solid #e5e7eb;">' . htmlspecialchars($fullName) . '</td>
            </tr>
            <tr>
                <td style="padding:8px;border:1px solid #e5e7eb;"><strong>Email</strong></td>
                <td style="padding:8px;border:1px solid #e5e7eb;">' . htmlspecialchars($email) . '</td>
            </tr>
            <tr>
                <td style="padding:8px;border:1px solid #e5e7eb;"><strong>Phone</strong></td>
                <td style="padding:8px;border:1px solid #e5e7eb;">' . htmlspecialchars($phone) . '</td>
            </tr>
            <tr>
                <td style="padding:8px;border:1px solid #e5e7eb;"><strong>Form source</strong></td>
                <td style="padding:8px;border:1px solid #e5e7eb;">' . htmlspecialchars($formSource) . '</td>
            </tr>
            <tr>
                <td style="padding:8px;border:1px solid #e5e7eb;"><strong>reCAPTCHA score</strong></td>
                <td style="padding:8px;border:1px solid #e5e7eb;">' . htmlspecialchars((string)$recaptchaScore) . '</td>
            </tr>
        </table>

        <div style="margin-top:14px;">
            <strong>Selected events</strong>
            ' . $eventsHtml . '
        </div>

        <div style="margin-top:14px;">
            <strong>Selected sponsor packages</strong>
            ' . $packagesHtml . '
        </div>

        <div style="margin-top:14px;">
            <strong>Observations / notes</strong>
            <p style="margin:6px 0 0;color:#374151;">' . nl2br(htmlspecialchars($details !== '' ? $details : 'No additional details provided.')) . '</p>
        </div>
    </div>';

    $emailDelivered = false;
    try {
        $emailDelivered = PublicRequestNotification::send(
            new EmailService(), $subject, $body, 'sponsor #' . $opportunityId, $mailTo
        );
    } catch (\Throwable $e) {
        error_log('Public sponsor request email error: ' . $e->getMessage());
    }

    MessageUtil::setMessage(
        $emailDelivered
            ? 'Your sponsor request was sent successfully. Reference VNV-' . $opportunityId . '.'
            : 'Your sponsor request was saved successfully. Reference VNV-' . $opportunityId . '.',
        'Success',
        'success'
    );
    sponsorRequestRedirectSuccess();
});

$router->run();
