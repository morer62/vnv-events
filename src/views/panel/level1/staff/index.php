<?php

use App\Repositories\VnvRecruitmentRepository;
use App\Services\LoginService;
use App\Services\VnvRecruitment;
use App\Utils\LocationUtils;
use App\Utils\Router;
use App\Utils\TemplateResponse;

$user = LoginService::getSession();
if (!VnvRecruitment::canManageStaff($user)) {
    http_response_code(403);
    return;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && array_key_exists('name', $_GET)
    && !isset($_GET['id']) && !isset($_GET['resume']) && !isset($_GET['certificate'])) {
    require dirname(__DIR__, 2) . '/shared/staff/lookup.php';
    return;
}

header('Cache-Control: private, no-store');
$repository = new VnvRecruitmentRepository(VnvRecruitment::owner());
$roles = VnvRecruitment::roles();
$rosterStages = VnvRecruitment::STAGES + ['inactive' => 'Inactive account or institution'];
$router = new Router();
$router->get(static function () use ($user, $repository, $roles, $rosterStages) {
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
    if (!isset(VnvRecruitment::DEPARTMENTS[$department]) && !($department === 'unassigned' && $scope !== 'applications')) {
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
    $filter = array_keys(VnvRecruitment::DEPARTMENTS[$department]['roles'] ?? []);
    $linkedMember = $selected && $selected->user_id ? $repository->member((int)$selected->user_id) : false;
    $roster = !$selected && $scope !== 'applications' ? $repository->roster() : [];
    $rosterRows = array_filter($roster, static function (object $member) use ($scope, $roles, $department): bool {
        $memberDepartment = $roles[$member->role_key]['department'] ?? 'unassigned';
        return ($member->status === 'staff') === ($scope === 'active')
            && ($department === '' || $department === $memberDepartment);
    });
    uasort($rosterRows, static fn (object $first, object $second): int => strcasecmp($first->name, $second->name));
    $rows = $selected || $scope === 'active' || $department === 'unassigned'
        ? [] : $repository->page($scope, $filter, ($page - 1) * 40, array_keys($roster));
    $groups = [];
    foreach (array_slice($rows, 0, 40) as $row) {
        $groups[$roles[$row->role_key]['department'] ?? 'production'][] = $row;
    }
    $notice = $_SESSION['vnv_staff_notice'] ?? null;
    unset($_SESSION['vnv_staff_notice']);
    return TemplateResponse::render(__DIR__ . '/index.twig', [
        'user' => $user, 'staff_csrf' => VnvRecruitment::token('staff'), 'notice' => $notice,
        'scope' => $scope, 'department' => $department, 'page' => $page, 'has_more' => count($rows) > 40,
        'stages' => $rosterStages, 'tracks' => VnvRecruitment::TRACKS, 'counties' => VnvRecruitment::COUNTIES,
        'roles' => $roles, 'departments' => VnvRecruitment::DEPARTMENTS, 'groups' => $groups, 'application' => $selected,
        'roster' => $rosterRows, 'linked_member' => $linkedMember,
        'lookup_name' => $selected && is_string($_GET['lookup'] ?? null) ? mb_substr($_GET['lookup'], 0, 100) : '',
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
    $redirect = VnvRecruitment::PANEL . '?id=' . $id;
    if (is_string($_POST['lookup'] ?? null) && $_POST['lookup'] !== '') {
        $redirect .= '&lookup=' . rawurlencode(mb_substr($_POST['lookup'], 0, 100));
    }
    $action = $_POST['action'] ?? '';
    try {
        VnvRecruitment::requireToken('staff', $_POST['_token'] ?? null);
        if (in_array($action, ['archive_member', 'restore_member'], true)) {
            $scope = $action === 'archive_member' ? 'active' : 'archived';
            $redirect = VnvRecruitment::PANEL . '?scope=' . $scope;
            $department = $_POST['department'] ?? '';
            if (is_string($department) && ($department === 'unassigned' || isset(VnvRecruitment::DEPARTMENTS[$department]))) {
                $redirect .= '&department=' . rawurlencode($department);
            }
        } elseif (!$repository->find($id)) {
            throw new DomainException('Application not found.');
        }
        switch ($action) {
            case 'archive_member':
            case 'restore_member':
                $archiving = $action === 'archive_member';
                $repository->setRosterStatus((int)($_POST['user_id'] ?? 0), $archiving ? 'archived' : 'staff');
                $message = $archiving ? 'Team member archived from the staff roster.' : 'Team member restored to the staff roster.';
                break;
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
    LocationUtils::redirectInternal($redirect);
});
$router->run();
