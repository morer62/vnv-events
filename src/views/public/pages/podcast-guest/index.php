<?php
use App\Services\BreakClubService;
use App\Services\GourmetLeadRateLimiter;
use App\Services\PodcastGuestApplication;
use App\Utils\SiteContext;
use App\Utils\TemplateResponse;

if (SiteContext::siteKey() !== "vnvevents") {
    http_response_code(404);
    return;
}
header("Cache-Control: private, no-store");
header("X-Robots-Tag: noindex,nofollow");
$error = "";
if (($_SERVER["REQUEST_METHOD"] ?? "GET") === "POST") {
    try {
        BreakClubService::requireCsrf($_POST["_token"] ?? null);
        if (!empty($_POST["website_confirm"])) {
            throw new DomainException("Please refresh and try again.");
        }
        if ((int) ($_SESSION["podcast_next_submit"] ?? 0) > time()) {
            throw new DomainException("Please wait before submitting again.");
        }
        $rate = (new GourmetLeadRateLimiter())->consume(
            SiteContext::businessOwnerId(),
            "podcast_guest_application",
        );
        if (!$rate["allowed"]) {
            throw new DomainException("Please try again later.");
        }
        PodcastGuestApplication::save($_POST);
        $_SESSION["podcast_next_submit"] = time() + 30;
        $_SESSION["podcast_application_received"] = true;
        header(
            "Location: " .
                SiteContext::publicBaseUrl() .
                "/podcast-guest#apply",
            true,
            303,
        );
        exit();
    } catch (DomainException $e) {
        $error = $e->getMessage();
    } catch (Throwable $e) {
        error_log("Podcast application: " . get_class($e));
        $error =
            "We could not save your application. Please try again shortly.";
    }
}
$received = !empty($_SESSION["podcast_application_received"]);
unset($_SESSION["podcast_application_received"]);
echo TemplateResponse::render(__DIR__ . "/index.twig", [
    "token" => BreakClubService::csrfToken(),
    "error" => $error,
    "received" => $received,
    "base_url" => SiteContext::publicBaseUrl(),
]);
