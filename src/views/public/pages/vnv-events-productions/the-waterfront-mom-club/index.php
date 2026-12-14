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
header("X-Robots-Tag: " . (!empty($_GET['verify']) ? 'noindex, nofollow' : 'index, follow'));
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
$root = dirname(__DIR__, 6);
require_once $root . '/waterfront-platform/src/WebsiteRequests.php';
$foundingRates = null;
try {
    require_once $root . '/waterfront-platform/src/bootstrap.php';
    $db = connectClub();
    $foundingRates = (new Club($db, sendClubLink(...)))->billing()->configuration();
} catch (Throwable $e) {
    error_log('Waterfront public membership rates unavailable: ' . get_class($e));
}
$interestFlash = $_SESSION['wf_interest_flash'] ?? [];
unset($_SESSION['wf_interest_flash']);
$interestDraft = $interestFlash['draft'] ?? [];
$interestProof = $_SESSION['wf_interest_locations'][$interestDraft['location_proof'] ?? ''] ?? null;
if (!$interestProof || $interestProof['expires'] < time()) {
    $interestProof = null;
    unset($interestDraft['location_proof']);
}
$media = [];
foreach (array_keys(WaterfrontExperiences::all()) as $slug) {
    $media[$slug] = [
        "poster" => is_file(
            $root . "/public/waterfront/media/" . $slug . ".webp",
        ),
        "video" => is_file(
            $root . "/public/waterfront/media/" . $slug . ".mp4",
        ),
    ];
}
echo TemplateResponse::render(__DIR__ . "/index.twig", [
    "experiences" => WaterfrontExperiences::all(),
    "media" => $media,
    "film_ready" => is_file($root . "/public/waterfront/media/club-film.mp4"),
    "media_url" => ($waterfront_front_door ?? false)
        ? WaterfrontClub::url() . "/media"
        : SiteContext::publicBaseUrl() . "/waterfront/media",
    "token" => BreakClubService::csrfToken(),
    "notice" => $notice,
    "verification" => $verify,
    "application" => $application,
    "private_link" => $verify !== '',
    "club_url" => WaterfrontClub::url(),
    "founding_rates" => $foundingRates,
    "founding_available" => $foundingRates && time() < MembershipBilling::cutoff(),
    "submit_url" =>
        $waterfront_front_door ?? false
            ? "/?action=apply"
            : SiteContext::publicBaseUrl() . "/api/public/waterfront",
    "vnv_url" => SiteContext::publicBaseUrl(),
    "interest_choices" => WebsiteRequests::INTERESTS,
    "interest_flash" => $interestFlash,
    "interest_draft" => $interestDraft,
    "interest_location" => $interestProof['location'] ?? null,
]);
