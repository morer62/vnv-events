<?php

use App\Repositories\VnvRecruitmentRepository;
use App\Services\EmailService;
use App\Services\PublicRequestNotification;
use App\Services\PublicSeoService;
use App\Services\VnvProductionsFormGuard;
use App\Services\VnvRecruitment;
use App\Services\VnvCandidateAccess;
use App\Utils\LocationUtils;
use App\Utils\Router;
use App\Utils\SiteContext;
use App\Utils\TemplateResponse;

if (SiteContext::siteKey() !== SiteContext::DEFAULT_SITE_KEY) {
    http_response_code(404);
    echo TemplateResponse::render(dirname(__DIR__, 3) . '/templates/404.twig');
    return;
}

header('Cache-Control: private, no-store');
$router = new Router();
$router->get(static function () {
    $state = $_SESSION['vnv_recruitment_result'] ?? [];
    unset($_SESSION['vnv_recruitment_result']);
    $seo = [
        'title' => 'Work With Us | South Florida Event Crew & Internships | VNV Events',
        'description' => 'Join the VNV Events freelance roster or apply for our internship program. Explore event production, hospitality, entertainment and décor roles in South Florida.',
        'canonical' => 'https://vnvevents.com' . VnvRecruitment::PATH,
        'og_image' => 'https://vnvevents.com/assets/images/production2.jpg',
    ];
    return TemplateResponse::render(__DIR__ . '/index.twig', [
        'seo' => $seo,
        'schemaJson' => PublicSeoService::defaultSchema($seo['canonical'], $seo),
        'departments' => VnvRecruitment::DEPARTMENTS,
        'counties' => VnvRecruitment::COUNTIES,
        'tracks' => VnvRecruitment::TRACKS,
        'weekdays' => VnvRecruitment::WEEKDAYS,
        'application_csrf' => VnvRecruitment::token('application'),
        'security_action' => VnvProductionsFormGuard::RECRUITMENT,
        'resume_max_bytes' => VnvRecruitment::MAX_RESUME_BYTES,
        'state' => $state,
        'skip_public_stripe' => true,
    ]);
});

$router->post(static function () {
    $owner = VnvRecruitment::owner();
    $formFields = array_flip(['first_name', 'last_name', 'email', 'phone', 'county', 'track', 'role_key',
        'portfolio_url', 'video_url', 'experience', 'driving_confirmed', 'consent', 'bartender_age_confirmed', 'bartender_guest_capacity',
        'english_confirmed', 'expected_hourly_min', 'expected_hourly_max', 'candidate_access']);
    $old = array_filter(array_intersect_key($_POST, $formFields), 'is_string');
    $old = array_map(static fn(string $value): string => mb_substr($value, 0, 1600), $old);
    $old['additional_roles'] = VnvRecruitment::additionalRoles($_POST['additional_roles'] ?? [], $old['role_key'] ?? '');
    $old['references'] = array_map(
        static fn(array $reference): array => array_map(static fn(string $value): string => mb_substr($value, 0, 120), $reference),
        VnvRecruitment::referenceFields($_POST['references'] ?? [])
    );
    $old['availability'] = array_map(
        static fn(array $hours): array => array_map(static fn(string $value): string => substr($value, 0, 16), $hours),
        VnvRecruitment::availabilityFields($_POST['availability'] ?? [])
    );
    $resumeFile = $_FILES['resume'] ?? [];
    $reselectResume = ($resumeFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    try {
        if ($_POST === [] && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > VnvRecruitment::MAX_RESUME_BYTES) {
            throw new DomainException('The upload was too large. Choose a PDF or DOCX résumé up to 2 MB and try again.');
        }
        VnvRecruitment::requireToken('application', $_POST['_token'] ?? null);
        if (($_POST['website_confirm'] ?? '') !== '') {
            $_SESSION['vnv_recruitment_result'] = ['submitted' => true];
            LocationUtils::redirectTo(LocationUtils::pathFor(VnvRecruitment::PATH) . '#apply');
        }
        $application = VnvRecruitment::application($_POST);
        VnvProductionsFormGuard::requireVerified($owner, VnvProductionsFormGuard::RECRUITMENT, $_POST['recaptcha_token'] ?? null);
        $resume = VnvRecruitment::resume($resumeFile);
        $repository = new VnvRecruitmentRepository($owner);
        $id = $repository->submit($application, $resume);
        $requested = ($old['candidate_access'] ?? '') === '1';
        $sent = false;
        if ($id !== null) {
            if ($requested && !isset($_SESSION['user'])) {
                try {
                    $sent = VnvCandidateAccess::sendVerification($repository, $id, $application['email']);
                } catch (Throwable $e) {
                    error_log('Candidate verification unavailable: ' . get_class($e));
                }
            }
            $role = VnvRecruitment::roles()[$application['role_key']]['label'];
            $track = VnvRecruitment::TRACKS[$application['track']];
            $county = VnvRecruitment::COUNTIES[$application['county']];
            $payRange = sprintf('$%s–$%s/hr',
                number_format((float)$application['expected_hourly_min'], 2),
                number_format((float)$application['expected_hourly_max'], 2)
            );
            $link = SiteContext::DEFAULT_PUBLIC_BASE_URL . '/' . VnvRecruitment::PANEL . '?id=' . $id;
            $body = '<p>A new Work With Us application is ready for review.</p><p>'
                . htmlspecialchars($role . ' · ' . $track . ' · ' . $county, ENT_QUOTES, 'UTF-8')
                . '</p><p>Hourly pay expectation: ' . $payRange . '</p><p><a href="'
                . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">Review in VNV Dashboard</a></p>';
            try {
                if (PublicRequestNotification::sendRecruitment(new EmailService($owner), 'New VNV Work With Us application', $body, 'staff #' . $id)) {
                    $repository->notified($id);
                }
            } catch (Throwable $e) {
                error_log('Recruitment notification failed for application #' . $id);
            }
        }
        $_SESSION['vnv_recruitment_result'] = ['submitted' => true, 'requested' => $requested, 'sent' => $sent];
    } catch (DomainException $e) {
        $_SESSION['vnv_recruitment_result'] = ['error' => $e->getMessage(), 'old' => $old, 'reselect_resume' => $reselectResume];
    } catch (Throwable $e) {
        error_log('Recruitment application could not be stored: ' . get_class($e));
        $_SESSION['vnv_recruitment_result'] = ['error' => 'We could not save your application. Please try again.',
            'old' => $old, 'reselect_resume' => $reselectResume];
    }
    LocationUtils::redirectTo(LocationUtils::pathFor(VnvRecruitment::PATH) . '#apply');
});
$router->run();
