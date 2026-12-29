<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\InstitutionProfileRepository;
use App\Repositories\UserInstitutionsRepository;
use App\Repositories\VnvStaffRolesRepository;
use App\Utils\SiteContext;
use DomainException;

final class VnvStaffInvitations
{
    public static function applies(object $order): bool
    {
        return SiteContext::siteKey() === SiteContext::DEFAULT_SITE_KEY
            && (int)$order->id_owner === VnvRecruitment::owner();
    }

    public static function filter(object $order, array $staff): array
    {
        if (!self::applies($order)) {
            return ['staff' => $staff];
        }
        $role = is_string($_GET['role'] ?? null) ? $_GET['role'] : '';
        $repo = new VnvStaffRolesRepository(VnvRecruitment::owner());
        return ['staff' => $repo->matchingStaff($order, $staff, $role), 'role_filter' => $role,
            'catalog' => $repo->catalog(), 'invite_csrf' => VnvRecruitment::token('staff_invites')];
    }

    public static function authorize(object $order, int $staffId, string $action): void
    {
        if (!self::applies($order)) {
            return;
        }
        $user = LoginService::getSession();
        if (!VnvRecruitment::canManageStaff($user)
            || (int)($_SESSION['vnv_credentials_verified_for'] ?? 0) !== (int)$user->getId()) {
            throw new DomainException('Please sign in again to manage invitations.');
        }
        VnvRecruitment::requireToken('staff_invites', $_POST['_token'] ?? null);
        if ($action !== 'invite') {
            return;
        }
        $owner = VnvRecruitment::owner();
        $institution = (new InstitutionProfileRepository())->getByOwner($owner);
        $role = $_POST['role'] ?? '';
        if (!$institution || !is_string($role)) {
            throw new DomainException('Choose a valid role.');
        }
        $staff = (new UserInstitutionsRepository())->getUsersForInstitution((int)$institution->id,
            ['level' => 4, 'user_id' => $staffId]);
        if (!isset((new VnvStaffRolesRepository($owner))->matchingStaff($order, $staff, $role)[$staffId])) {
            throw new DomainException('This team member is not approved or available for this shift.');
        }
    }
}
