<?php
use App\Services\BreakClubService;
use App\Services\WaterfrontClub;
use App\Utils\SiteContext;
use App\Utils\TemplateResponse;

if (SiteContext::siteKey() !== 'vnvevents' || !($waterfront_front_door ?? false)) {
    http_response_code(404);
    return;
}
header('Cache-Control: private, no-store');
$root = dirname(__DIR__, 6);
require_once $root . '/waterfront-platform/src/WebsiteRequests.php';
$flash = $_SESSION['wf_partner_flash'] ?? [];
unset($_SESSION['wf_partner_flash']);
$_SESSION['wf_partner_request'] ??= bin2hex(random_bytes(16));
$clubUrl = WaterfrontClub::url();
echo TemplateResponse::render(__DIR__ . '/partners.twig', [
    'club_url' => $clubUrl,
    'vnv_url' => SiteContext::publicBaseUrl(),
    'token' => BreakClubService::csrfToken(),
    'request_id' => $_SESSION['wf_partner_request'],
    'partner_choices' => WebsiteRequests::PARTNER_INTERESTS,
    'counties' => ['Broward', 'Miami-Dade', 'Palm Beach'],
    'formats' => WebsiteRequests::PARTNER_FORMATS,
    'flash' => $flash,
    'draft' => $flash['draft'] ?? [],
]);
