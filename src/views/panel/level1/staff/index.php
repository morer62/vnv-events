<?php

use App\Repositories\VnvRecruitmentRepository;
use App\Services\LoginService;
use App\Services\VnvRecruitment;
use App\Utils\LocationUtils;
use App\Utils\Router;
use App\Utils\SiteContext;
use App\Utils\TemplateResponse;

$user = LoginService::getSession();
if (!$user || (int)$user->getLevel() !== 1 || (int)$user->getOwner() !== VnvRecruitment::owner()
    || SiteContext::siteKey() !== SiteContext::DEFAULT_SITE_KEY) {
    http_response_code(403);
    return;
}

header('Cache-Control: private, no-store');
$repository = new VnvRecruitmentRepository(VnvRecruitment::owner());
$roles = VnvRecruitment::roles();
$router = new Router();
$router->get(static function () use ($user, $repository, $roles) {
    $id = max(0, (int)($_GET['id'] ?? 0));
    if (isset($_GET['resume'])) {
        $resume = $repository->resume($id);
        if (!$resume || !in_array($resume->file_extension, ['pdf', 'docx'], true)) {
            http_response_code(404);
            return;
        }
        header('Content-Type: application/octet-stream');
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: attachment; filename="resume-application-' . $id . '.' . $resume->file_extension . '"');
        header('Content-Length: ' . strlen($resume->file_data));
        echo $resume->file_data;
        return;
    }
    $scope = in_array($_GET['scope'] ?? '', ['active', 'archived'], true) ? $_GET['scope'] : 'applications';
    $department = is_string($_GET['department'] ?? null) ? $_GET['department'] : '';
    if (!isset(VnvRecruitment::DEPARTMENTS[$department])) {
        $department = '';
    }
    $page = max(1, min(10000, (int)($_GET['page'] ?? 1)));
    $selected = $id > 0 ? $repository->find($id) : false;
    if ($id > 0 && !$selected) {
        http_response_code(404);
    }
    if (isset($_GET['certificate'])) {
        if (!$selected || $selected->track !== 'internship' || !$selected->completed_at) {
            http_response_code(404);
            return;
        }
        return TemplateResponse::render(__DIR__ . '/certificate.twig', [
            'application' => $selected, 'role' => $roles[$selected->role_key]['label'] ?? $selected->role_key,
        ]);
    }
    $filter = $department === '' ? [] : array_keys(VnvRecruitment::DEPARTMENTS[$department]['roles']);
    $rows = $selected ? [] : $repository->page($scope, $filter, ($page - 1) * 40);
    $groups = [];
    foreach (array_slice($rows, 0, 40) as $row) {
        $groups[$roles[$row->role_key]['department'] ?? 'production'][] = $row;
    }
    $notice = $_SESSION['vnv_staff_notice'] ?? null;
    unset($_SESSION['vnv_staff_notice']);
    return TemplateResponse::render(__DIR__ . '/index.twig', [
        'user' => $user, 'staff_csrf' => VnvRecruitment::token('staff'), 'notice' => $notice,
        'scope' => $scope, 'department' => $department, 'page' => $page, 'has_more' => count($rows) > 40,
        'stages' => VnvRecruitment::STAGES, 'tracks' => VnvRecruitment::TRACKS, 'counties' => VnvRecruitment::COUNTIES,
        'roles' => $roles, 'departments' => VnvRecruitment::DEPARTMENTS, 'groups' => $groups, 'application' => $selected,
        'references' => $selected ? (json_decode($selected->reference_contacts ?? '', true) ?: []) : [],
        'weekdays' => VnvRecruitment::WEEKDAYS,
        'availability' => $selected ? (json_decode($selected->availability_schedule ?? '', true) ?: []) : [],
        'additional_roles' => $selected ? VnvRecruitment::additionalRoles(
            json_decode($selected->additional_roles ?? '', true) ?: [], $selected->role_key
        ) : [],
    ]);
});

$router->post(static function () use ($repository) {
    $id = max(0, (int)($_POST['id'] ?? 0));
    try {
        VnvRecruitment::requireToken('staff', $_POST['_token'] ?? null);
        if (!$repository->find($id)) {
            throw new DomainException('Application not found.');
        }
        $action = $_POST['action'] ?? '';
        switch ($action) {
            case 'schedule':
                $repository->schedule($id, $_POST);
                $message = 'Application schedule saved.';
                break;
            case 'link':
                if (!$repository->linkExisting($id)) {
                    throw new DomainException('An active VNV Level 4 account with the same email and completed training is required.');
                }
                $message = 'Team Member linked to the staff roster.';
                break;
            case 'archive':
            case 'withdraw':
                $repository->archive($id, $action === 'withdraw');
                $message = $action === 'withdraw' ? 'Withdrawal recorded.' : 'Application archived.';
                break;
            default:
                throw new DomainException('Unknown action.');
        }
        $_SESSION['vnv_staff_notice'] = ['ok' => true, 'message' => $message];
    } catch (DomainException $e) {
        $_SESSION['vnv_staff_notice'] = ['ok' => false, 'message' => $e->getMessage()];
    } catch (Throwable $e) {
        error_log('Staff recruitment update failed: ' . get_class($e));
        $_SESSION['vnv_staff_notice'] = ['ok' => false, 'message' => 'The update could not be saved. Please try again.'];
    }
    LocationUtils::redirectInternal(VnvRecruitment::PANEL . '?id=' . $id);
});
$router->run();
