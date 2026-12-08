<?php
use App\Services\BreakClubService;
use App\Services\GourmetLeadRateLimiter;
use App\Services\WaterfrontClub;
use App\Utils\SiteContext;

header("Cache-Control: private, no-store");
if (SiteContext::siteKey() !== "vnvevents") {
    http_response_code(404);
    return;
}
if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") {
    header("Allow: POST");
    http_response_code(405);
    return;
}
$action = $_POST["action"] ?? "";
if (!in_array($action, ["confirm", "update_interest"], true)) {
    header("Location: " . SiteContext::publicBaseUrl() . "/panel/waterfront", true, 303);
    exit();
}
$suffix = "#interest";
try {
    BreakClubService::requireCsrf($_POST["_token"] ?? null);
    if (!empty($_POST["website_confirm"])) {
        throw new DomainException("Please refresh and try again.");
    }
    if ((int) ($_SESSION["waterfront_next_submit"] ?? 0) > time()) {
        throw new DomainException(
            "Please wait a few seconds before trying again.",
        );
    }
    $rate = (new GourmetLeadRateLimiter())->consume(SiteContext::businessOwnerId(), "waterfront_application");
    if (!$rate["allowed"]) {
        throw new DomainException("Please try again later.");
    }
    $_SESSION["waterfront_next_submit"] = time() + 10;
    $service = new WaterfrontClub();
    if ($action === "confirm") {
        $verification = WaterfrontClub::text($_POST, "verification", 64);
        $service->confirm($verification);
        $suffix = "?verify=" . rawurlencode($verification) . "#interest";
        $_SESSION["waterfront_notice"] = [
            "text" =>
                "Your email is confirmed. Our team will review your application.",
        ];
    } elseif ($action === "update_interest") {
        $verification = WaterfrontClub::text($_POST, "verification", 64);
        $service->updateApplication($verification, $_POST);
        $suffix = "?verify=" . rawurlencode($verification) . "#interest";
        $_SESSION["waterfront_notice"] = [
            "text" => "Your interests have been updated.",
        ];
    }
} catch (DomainException $e) {
    $_SESSION["waterfront_notice"] = [
        "error" => true,
        "text" => $e->getMessage(),
    ];
} catch (Throwable $e) {
    error_log("Waterfront application: " . get_class($e));
    $_SESSION["waterfront_notice"] = [
        "error" => true,
        "text" =>
            "We could not complete your request. Please try again shortly.",
    ];
}
header("Location: " . WaterfrontClub::url() . $suffix, true, 303);
exit();
