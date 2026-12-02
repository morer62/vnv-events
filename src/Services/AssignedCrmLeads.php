<?php

namespace App\Services;

use App\Entity\UserPermissions;
use App\Repositories\InstitutionProfileRepository;
use App\Repositories\UserInstitutionsRepository;
use App\Utils\LocationUtils;

final class AssignedCrmLeads
{
    public static function scope(): array
    {
        $user = LoginService::getSession();
        if (!$user || $user->getLevel() !== 4 || !$user->hasPermissionForModule(UserPermissions::CRM_CLIENTS)) {
            LocationUtils::redirectInternal('panel/home');
        }

        $userId = (int)$user->getId();
        $ownerId = (int)$user->getOwner();
        $institutionId = (int)($_SESSION['current_institution_id'] ?? 0);
        if ($institutionId > 0 && (new UserInstitutionsRepository())->userBelongsToInstitution($userId, $institutionId)) {
            $institution = (new InstitutionProfileRepository())->getById($institutionId);
            $ownerId = (int)($institution->id_owner ?? $ownerId);
        }

        return ['id_owner' => $ownerId, 'id_user' => $userId];
    }
}
