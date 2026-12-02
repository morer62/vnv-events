<?php
use App\Services\BreakClubPanel;
use App\Services\WaterfrontClub;
use App\Services\WaterfrontExperiences;
use App\Utils\LocationUtils;
use App\Utils\TemplateResponse;

$user = BreakClubPanel::requireUser(1);
$service = new WaterfrontClub();
if (($_SERVER["REQUEST_METHOD"] ?? "GET") === "POST") {
    BreakClubPanel::requireToken($user, $_POST["csrf_token"] ?? null);
    try {
        switch ($_POST["action"] ?? "") {
            case "review":
                $service->review(
                    (int) ($_POST["application_id"] ?? 0),
                    (string) ($_POST["decision"] ?? ""),
                    (int) $user->getId(),
                );
                break;
            case "welcome":
                $service->sendWelcome((int) ($_POST["application_id"] ?? 0));
                break;
            case "event":
                $service->saveEvent($_POST);
                break;
            case "invite":
                $service->invite(
                    (int) ($_POST["event_id"] ?? 0),
                    (int) ($_POST["application_id"] ?? 0),
                );
                break;
            default:
                throw new DomainException("Choose an action.");
        }
        BreakClubPanel::flash(
            "Club records updated. Membership approval is free.",
        );
    } catch (DomainException $e) {
        BreakClubPanel::flash($e->getMessage(), "danger");
    } catch (Throwable $e) {
        error_log("Waterfront admin: " . get_class($e));
        BreakClubPanel::flash(
            "We could not complete this action. Please refresh and try again.",
            "danger",
        );
    }
    LocationUtils::redirectInternal(WaterfrontClub::ADMIN);
}
echo TemplateResponse::render(__DIR__ . "/index.twig", [
    "applications" => $service->applications(),
    "events" => $service->events(),
    "experiences" => WaterfrontExperiences::all(),
    "token" => BreakClubPanel::token($user),
    "notice" => BreakClubPanel::notice(),
]);
