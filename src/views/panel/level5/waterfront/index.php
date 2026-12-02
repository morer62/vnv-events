<?php
use App\Services\BreakClubPanel;
use App\Services\WaterfrontClub;
use App\Utils\LocationUtils;
use App\Utils\TemplateResponse;

$user = BreakClubPanel::requireUser(5);
$service = new WaterfrontClub();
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
        } elseif (($_POST["action"] ?? "") === "checkout") {
            LocationUtils::redirectTo(
                $service->checkout($user, (int) ($_POST["event_id"] ?? 0)),
            );
        } else {
            throw new DomainException("Choose an action.");
        }
        BreakClubPanel::flash("Your profile has been saved.");
    } catch (DomainException $e) {
        BreakClubPanel::flash($e->getMessage(), "danger");
    } catch (Throwable $e) {
        error_log("Waterfront member: " . get_class($e));
        BreakClubPanel::flash(
            "We could not complete this action. Please try again.",
            "danger",
        );
    }
    LocationUtils::redirectInternal(WaterfrontClub::MEMBER);
}
echo TemplateResponse::render(__DIR__ . "/index.twig", [
    "member" => $service->member($user),
    "events" => $service->memberEvents($user),
    "token" => BreakClubPanel::token($user),
    "notice" => BreakClubPanel::notice(),
    "club_url" => WaterfrontClub::url(),
]);
