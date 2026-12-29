<?php

use App\Repositories\InstitutionProfileRepository;
use App\Repositories\VnvRecruitmentRepository;
use App\Repositories\VnvStaffRolesRepository;
use App\Services\LoginService;
use App\Services\VnvRecruitment;
use App\Services\VnvStaffRoles;
use App\Utils\LocationUtils;
use App\Utils\SiteContext;
use App\Utils\TemplateResponse;

header('Cache-Control: private, no-store');
$user = LoginService::getSession();
$id = (int)$user?->getId();
$owner = VnvRecruitment::owner();
if (!$user || $user->getLevel() !== 4 || SiteContext::siteKey() !== SiteContext::DEFAULT_SITE_KEY
    || (int)($_SESSION['vnv_credentials_verified_for'] ?? 0) !== $id) {
    http_response_code(403);
    return;
}
$institution = (new InstitutionProfileRepository())->getByOwner($owner);
$selected = (int)($_SESSION['current_institution_id'] ?? 0);
$member = (new VnvRecruitmentRepository($owner))->member($id);
if (!$institution || ($selected && $selected !== (int)$institution->id) || !$member || $member->status !== 'staff') {
    http_response_code(403);
    return;
}
$repo = new VnvStaffRolesRepository($owner);
$subject = VnvStaffRolesRepository::subject($id, $member->application_id);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        VnvRecruitment::requireToken('staff_roles', $_POST['_token'] ?? null);
        if (($_POST['action'] ?? '') === 'request' && is_string($_POST['role'] ?? null)) {
            $repo->change($subject, $_POST['role'], 'requested', null, $id, false);
            $message = 'Interview requested.';
        } elseif (($_POST['action'] ?? '') === 'availability') {
            $repo->saveSchedule($id, $_POST['availability'] ?? []);
            $message = 'Availability saved.';
        } else {
            throw new DomainException('Unknown action.');
        }
        $_SESSION['staff_roles_notice'] = ['ok' => true, 'message' => $message];
    } catch (DomainException $e) {
        $_SESSION['staff_roles_notice'] = ['ok' => false, 'message' => $e->getMessage()];
    } catch (Throwable $e) {
        error_log('Role update failed: ' . get_class($e));
        $_SESSION['staff_roles_notice'] = ['ok' => false, 'message' => 'Please try again later.'];
    }
    LocationUtils::redirectInternal('panel/staff-roles');
}
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    return;
}
$notice = $_SESSION['staff_roles_notice'] ?? null;
unset($_SESSION['staff_roles_notice']);
$areas = [];
foreach ($repo->catalog() as $role) {
    $areas[$role->area_label][] = $role;
}
echo TemplateResponse::render(__DIR__ . '/index.twig', [
    'user' => $user, 'notice' => $notice, 'csrf' => VnvRecruitment::token('staff_roles'),
    'areas' => $areas, 'reviews' => $repo->reviews($subject),
    'statuses' => VnvStaffRoles::STATUSES, 'weekdays' => VnvRecruitment::WEEKDAYS,
    'schedule' => $repo->schedule($id, $member->availability_schedule),
]);
