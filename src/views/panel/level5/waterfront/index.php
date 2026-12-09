<?php
use App\Services\BreakClubPanel;
use App\Services\WaterfrontClub;
use App\Services\WaterfrontExperiences;
use App\Utils\LocationUtils;
use App\Utils\TemplateResponse;

$user = BreakClubPanel::requireUser(5);
$service = new WaterfrontClub();
$clubSection = (string) ($_GET['club_section'] ?? 'membership');
if (!in_array($clubSection, ['events', 'membership', 'profile'], true)) {
    $clubSection = 'membership';
}
if (($_GET["photo"] ?? "") === "1") {
    try {
        $photo = $service->photo($user);
        header("Content-Type: image/jpeg");
        header("X-Content-Type-Options: nosniff");
        readfile($photo);
    } catch (DomainException $e) {
        http_response_code(404);
    }
    return;
}
if (($_SERVER["REQUEST_METHOD"] ?? "GET") === "POST") {
    BreakClubPanel::requireToken($user, $_POST["csrf_token"] ?? null);
    try {
        if (($_POST["action"] ?? "") === "profile") {
            WaterfrontClub::text($_POST, "biography", 1000);
            WaterfrontClub::text($_POST, "interests", 500);
            if (
                ($_FILES["photo"]["error"] ?? UPLOAD_ERR_NO_FILE) !==
                UPLOAD_ERR_NO_FILE
            ) {
                $service->savePhoto($user, $_FILES["photo"]);
            }
            $service->updateProfile($user, $_POST);
        } elseif (($_POST["action"] ?? "") === "apply") {
            $service->applyFromAccount($user, $_POST);
        } elseif (($_POST["action"] ?? "") === "resend") {
            $service->resendVerificationForUser($user);
        } else {
            throw new DomainException("Choose an action.");
        }
        $action = $_POST["action"] ?? "";
        BreakClubPanel::flash(in_array($action, ["apply", "resend"], true)
            ? ($service->pendingVerificationForUser($user) ? "Check your email to confirm your application." : "Your request is with the club team.")
            : "Your profile has been saved.");
    } catch (DomainException $e) {
        BreakClubPanel::flash($e->getMessage(), "danger");
    } catch (Throwable $e) {
        error_log("Waterfront member: " . get_class($e));
        BreakClubPanel::flash(
            "We could not complete this action. Please try again.",
            "danger",
        );
    }
    LocationUtils::redirectInternal(WaterfrontClub::MEMBER . '?club_section=' . $clubSection);
}
$application = $service->applicationForUser($user);
$membershipLink = null;
if ($application && $application["status"] === "APPROVED" && !empty($application["membership_order_id"])) {
    try {
        $membershipLink = $service->membershipLink((int) $application["id"]);
    } catch (Throwable $e) {
        error_log("Waterfront member payment link: " . get_class($e));
    }
}
echo TemplateResponse::render(__DIR__ . "/index.twig", [
    "member" => $service->member($user),
    "application" => $application,
    "pending_verification" => $service->pendingVerificationForUser($user),
    "membership_link" => $membershipLink,
    "experiences" => WaterfrontExperiences::all(),
    "events" => $service->memberEvents($user),
    "token" => BreakClubPanel::token($user),
    "notice" => BreakClubPanel::notice(),
    "club_url" => WaterfrontClub::url(),
    "club_section" => $clubSection,
]);
