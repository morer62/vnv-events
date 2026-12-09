<?php
use App\Services\BreakClubPanel;
use App\Services\WaterfrontClub;
use App\Services\WaterfrontExperiences;
use App\Utils\LocationUtils;
use App\Utils\TemplateResponse;

$user = BreakClubPanel::requireUser(1);
$service = new WaterfrontClub();
$clubSection = (string) ($_GET['club_section'] ?? 'events');
if (!in_array($clubSection, ['events', 'create', 'members', 'settings'], true)) {
    $clubSection = 'events';
}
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
                $service->sendWelcome(
                    (int) ($_POST["application_id"] ?? 0),
                    (string) ($_POST["email_subject"] ?? ""),
                    (string) ($_POST["email_message"] ?? ""),
                );
                break;
            case "attach_order":
                $service->attachMembershipOrder(
                    (int) ($_POST["application_id"] ?? 0),
                    (int) ($_POST["order_id"] ?? 0),
                    (int) $user->getId(),
                );
                break;
            case "create_membership_order":
                $service->createMembershipOrder(
                    (int) ($_POST["application_id"] ?? 0),
                    (int) ($_POST["contract_id"] ?? 0),
                    (string) ($_POST["annual_fee"] ?? ""),
                    (int) $user->getId(),
                );
                break;
            case "activate":
                $service->activateMembership(
                    (int) ($_POST["application_id"] ?? 0),
                    (int) $user->getId(),
                    (string) ($_POST["start_day"] ?? ""),
                );
                break;
            case "suspend":
                $service->suspendMembership(
                    (int) ($_POST["application_id"] ?? 0),
                    (int) $user->getId(),
                    (string) ($_POST["reason"] ?? ""),
                );
                break;
            case "event":
                $service->saveEvent($_POST);
                break;
            default:
                throw new DomainException("Choose an action.");
        }
        BreakClubPanel::flash(
            "Club records updated.",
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
    LocationUtils::redirectInternal(WaterfrontClub::ADMIN . '?club_section=' . $clubSection);
}
$applications = $service->applications();
foreach ($applications as &$application) {
    $application["membership_link"] = null;
    if ($application["status"] === "APPROVED" && !empty($application["membership_order_id"])) {
        try {
            $application["membership_link"] = $service->membershipLink((int) $application["id"]);
        } catch (Throwable $e) {
            error_log("Waterfront membership link: " . get_class($e));
        }
    }
}
unset($application);
echo TemplateResponse::render(__DIR__ . "/index.twig", [
    "applications" => $applications,
    "membership_contracts" => $service->membershipContracts(),
    "events" => $service->events(),
    "experiences" => WaterfrontExperiences::all(),
    "token" => BreakClubPanel::token($user),
    "notice" => BreakClubPanel::notice(),
    "club_section" => $clubSection,
]);
