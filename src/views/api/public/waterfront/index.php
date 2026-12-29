<?php
use App\Services\BreakClubService;
use App\Services\GourmetLeadRateLimiter;
use App\Services\VnvProductionsFormGuard;
use App\Services\WaterfrontClub;
use App\Services\WaterfrontInterestLocation;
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
$action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
$partnerPage = $waterfront_partners_page ?? false;
$proofBucket = 'wf_interest_locations';
if (in_array($action, ['suggest_location', 'verify_location', 'signup'], true)) {
    if (!($waterfront_front_door ?? false)) {
        http_response_code(404);
        return;
    }
    $lookup = $action !== 'signup';
    $status = 422;
    require_once dirname(__DIR__, 5) . '/waterfront-platform/src/bootstrap.php';
    try {
        BreakClubService::requireCsrf($_POST['_token'] ?? null);
        if (!empty($_POST['website_confirm'])) throw new DomainException('Please refresh and try again.');
        $club = new Club(connectClub(), sendClubLink(...));
        $ip = GourmetLeadRateLimiter::resolveClientIp($_SERVER);
        if ($action === 'suggest_location') {
            $club->rate('public-interest-suggest', $ip, 65, 300);
            $counties = $club->serviceArea()->enabled();
            session_write_close();
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['suggestions'=>WaterfrontInterestLocation::suggest($_POST['location'] ?? null, $counties)], JSON_THROW_ON_ERROR);
            return;
        }
        if ($lookup) {
            $club->rate('public-interest-location', $ip, 25, 300);
            $location = WaterfrontInterestLocation::verify(WaterfrontInterestLocation::query($_POST['location'] ?? null), $club->serviceArea()->enabled());
            $id = Club::issueId();
            $proofs = array_filter($_SESSION[$proofBucket] ?? [], static fn (array $proof) => $proof['expires'] >= time());
            $_SESSION[$proofBucket] = array_slice($proofs, -4, null, true) + [$id => ['location'=>$location,'expires'=>time() + 1800]];
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['location'=>$location,'proof'=>$id], JSON_THROW_ON_ERROR);
            return;
        }
        $id = is_string($_POST['location_proof'] ?? null) ? $_POST['location_proof'] : '';
        $proof = $_SESSION['wf_interest_locations'][$id] ?? null;
        if (!$proof || $proof['expires'] < time()) throw new DomainException('Confirm your location again.');
        $club->rate('public-interest-submit', $ip, 10, 600);
        VnvProductionsFormGuard::requireVerified(SiteContext::businessOwnerId(), VnvProductionsFormGuard::WATERFRONT, $_POST['recaptcha_token'] ?? null);
        $club->signup($_POST, ['id'=>$id, 'location'=>$proof['location']]);
        unset($_SESSION[$proofBucket][$id]);
        header('Location: /club/index.php?view=signup-sent', true, 303);
        return;
    } catch (DomainException|ClubError $e) {
        $error = $e->getMessage();
        $status = $e instanceof ClubError ? $e->status : 422;
    } catch (Throwable $e) {
        error_log('Waterfront website interest: ' . get_class($e));
        $error = 'We couldn’t complete that step right now. Please try again shortly.';
        $status = 503;
    }
    if ($lookup) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error'=>$error], JSON_THROW_ON_ERROR);
    } else {
        $draft = [];
        foreach (['name'=>120,'email'=>190,'phone'=>32,'organization'=>140,'proposal'=>1600,'format'=>24,'location_proof'=>32,'program'=>7] as $key=>$length) {
            $draft[$key] = is_string($_POST[$key] ?? null) ? mb_substr($_POST[$key], 0, $length) : '';
        }
        foreach (['interests'=>WebsiteRequests::INTERESTS, 'partner_interests'=>WebsiteRequests::PARTNER_INTERESTS] as $key=>$options) {
            $values = is_array($_POST[$key] ?? null) ? array_filter($_POST[$key], 'is_string') : [];
            $draft[$key] = array_values(array_intersect(array_keys($options), $values));
        }
        foreach (['consent','adult_terms','commitment'] as $key) {
            $draft[$key] = ($_POST[$key] ?? '') === '1';
        }
        $_SESSION['wf_interest_flash'] = ['error'=>$error,'draft'=>$draft];
        $returnPage = $partnerPage ? '/partners/' : '/';
        header('Location: ' . $returnPage . '?join=1' . (($_POST['app'] ?? '') === '1' ? '&app=1' : ''), true, 303);
    }
    return;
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
    if (!in_array($action, ["confirm", "update_interest"], true)) {
        throw new DomainException("Use the club registration form to create an account.");
    }
    $rate = (new GourmetLeadRateLimiter())->consume(SiteContext::businessOwnerId(), "waterfront_application");
    if (!$rate["allowed"]) throw new DomainException("Please try again later.");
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
