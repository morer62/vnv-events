<?php
use App\Services\BreakClubService;
use App\Services\WaterfrontClub;
use App\Services\WaterfrontExperiences;
use App\Utils\SiteContext;
use App\Utils\TemplateResponse;

if (SiteContext::siteKey() !== "vnvevents") {
    http_response_code(404);
    return;
}
header("Cache-Control: private, no-store");
if (!($waterfront_front_door ?? false)) {
    header('Location: ' . WaterfrontClub::url(), true, 301);
    return;
}
$partnerPage = $waterfront_partners_page ?? false;
$joining = ($_GET['join'] ?? '') === '1' && empty($_GET['verify']);
$app = $joining && ($_GET['app'] ?? '') === '1';
header("X-Robots-Tag: " . ($joining || !empty($_GET['verify']) ? 'noindex, nofollow' : 'index, follow'));
$notice = $_SESSION["waterfront_notice"] ?? null;
unset($_SESSION["waterfront_notice"]);
$verify = is_string($_GET["verify"] ?? null) ? $_GET["verify"] : "";
$application = null;
if ($verify !== "") {
    header("Referrer-Policy: no-referrer");
    try {
        $application = (new WaterfrontClub())->verify($verify);
    } catch (DomainException $e) {
        $notice = ["error" => true, "text" => $e->getMessage()];
    } catch (Throwable $e) {
        error_log("Waterfront verification: " . get_class($e));
        $notice = [
            "error" => true,
            "text" =>
                "Your application link is temporarily unavailable. Please try again shortly.",
        ];
    }
}
$projectRoot = dirname(__DIR__, 6);
require_once $projectRoot . '/waterfront-platform/src/bootstrap.php';
$counties = ServiceArea::publicCounties();
$homeMediaDirectory = $projectRoot . '/public/waterfront/media/';
$interestFlash = $_SESSION['wf_interest_flash'] ?? [];
unset($_SESSION['wf_interest_flash']);
$interestDraft = $interestFlash['draft'] ?? [];
$interestProof = $_SESSION['wf_interest_locations'][$interestDraft['location_proof'] ?? ''] ?? null;
if (!$interestProof || $interestProof['expires'] < time() || !in_array($interestProof['location']['county'], $counties, true)) {
    $interestProof = null;
    unset($interestDraft['location_proof']);
}
$program = $interestDraft['program'] ?? $_GET['program'] ?? ($partnerPage ? 'sponsor' : '');
$media = [];
foreach (array_keys(WaterfrontExperiences::all()) as $slug) {
    $media[$slug] = [
        "poster" => is_file(
            $homeMediaDirectory . $slug . ".webp",
        ),
        "video" => is_file(
            $homeMediaDirectory . $slug . ".mp4",
        ),
    ];
}
echo TemplateResponse::render(__DIR__ . ($partnerPage ? '/partners.twig' : '/index.twig'), [
    "app" => $app,
    "joining" => $joining,
    "program" => in_array($program, ['member', 'sponsor'], true) ? $program : '',
    "partner_choices" => WebsiteRequests::PARTNER_INTERESTS,
    "formats" => WebsiteRequests::PARTNER_FORMATS,
    "experiences" => WaterfrontExperiences::all(),
    "media" => $media,
    "preview_ready" => is_file($homeMediaDirectory . "club-preview.mp4")
        && is_file($homeMediaDirectory . "club-preview.webp"),
    "film_ready" => is_file($homeMediaDirectory . "club-film.mp4"),
    "media_url" => ($waterfront_front_door ?? false)
        ? WaterfrontClub::url() . "/media"
        : SiteContext::publicBaseUrl() . "/waterfront/media",
    "token" => BreakClubService::csrfToken(),
    "notice" => $notice,
    "verification" => $verify,
    "application" => $application,
    "private_link" => $verify !== '',
    "club_url" => WaterfrontClub::url(),
    "submit_url" =>
        $waterfront_front_door ?? false
            ? ($partnerPage ? '/partners/' : '/') . '?action=apply'
            : SiteContext::publicBaseUrl() . "/api/public/waterfront",
    "vnv_url" => SiteContext::publicBaseUrl(),
    "interest_choices" => WebsiteRequests::INTERESTS,
    "interest_flash" => $interestFlash,
    "interest_draft" => $interestDraft,
    "interest_location" => $interestProof['location'] ?? null,
    "coverage_label" => ServiceArea::coverageLabel($counties),
    "coverage_expanded" => (bool)array_diff($counties, ServiceArea::DEFAULTS),
]);
