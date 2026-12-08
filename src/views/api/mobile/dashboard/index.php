<?php

use App\Repositories\Connection;
use App\Repositories\EventRequestRepository;
use App\Entity\UserPermissions;
use App\Services\ApiAuthService;
use App\Services\LoyaltyRewardsService;
use App\Utils\Cors;
use App\Utils\JsonResponse;
use App\Utils\Router;

Cors::handle();
$router = new Router();

function mobileDashboardScalar(Connection $db, string $sql, array $bindings): int
{
    try {
        $db->query($sql);
        foreach ($bindings as $name => $value) $db->bind($name, $value);
        return (int)($db->fetchOne()->total ?? 0);
    } catch (Throwable $e) {
        error_log('[Mobile Dashboard] ' . $e->getMessage());
        return 0;
    }
}

function mobileDashboardManagementModules($user): array
{
    if ((int)$user->getLevel() !== 4) return [];

    $routes = [
        UserPermissions::MOCHI => ['route'=>'panel/planner-hub/settings/automation','icon'=>'comments'],
        UserPermissions::CRM_CLIENTS => ['route'=>'panel/planner-hub/management/crm/lead','icon'=>'users'],
        UserPermissions::STORAGE => ['route'=>'panel/planner-hub/management/storage','icon'=>'boxes'],
        UserPermissions::ORDERS => ['route'=>'panel/planner-hub/management/orders','icon'=>'briefcase'],
        UserPermissions::PAYROLL => ['route'=>'panel/planner-hub/management/payroll','icon'=>'money-check-alt'],
        UserPermissions::GROWTH_HUB => ['route'=>'panel/growth-hub','icon'=>'chart-line'],
    ];
    $modules = [];
    foreach (UserPermissions::managementModules() as $module) {
        $slug = (string)$module['slug'];
        if (!$user->hasPermissionForModule($slug)) continue;
        $modules[] = array_merge($module, $routes[$slug] ?? []);
    }
    return $modules;
}

$router->get(function () {
    $user = ApiAuthService::getAuthenticatedUser();
    if (!$user) return JsonResponse::createResponse(['success'=>false,'message'=>'Unauthorized'], 401);

    $level=(int)$user->getLevel(); $userId=(int)$user->getId(); $ownerId=(int)$user->getOwner();
    $db=new Connection(); $metrics=[]; $alerts=[];
    $waterfrontMember = false;

    if ($level===1) {
        $requests=new EventRequestRepository();
        $metrics=[
            'pending_orders'=>mobileDashboardScalar($db,"SELECT COUNT(*) total FROM orders WHERE id_owner=:owner AND is_archived=0 AND (status_workflow IS NULL OR status_workflow<>'INVOICE_PAID')",[':owner'=>$ownerId]),
            'unread_requests'=>$requests->countUnreadForOwner($ownerId),
            'pending_proposals'=>mobileDashboardScalar($db,"SELECT COUNT(*) total FROM orders o LEFT JOIN order_proposals p ON p.id_order=o.id WHERE o.id_owner=:owner AND o.is_archived=0 AND o.proposal_requires_approval=1 AND (p.status IS NULL OR p.status<>'APPROVED')",[':owner'=>$ownerId]),
            'upcoming_events'=>mobileDashboardScalar($db,"SELECT COUNT(*) total FROM orders WHERE id_owner=:owner AND is_archived=0 AND event_date>=CURDATE()",[':owner'=>$ownerId]),
            'pending_deliveries'=>mobileDashboardScalar($db,"SELECT COUNT(*) total FROM store_orders WHERE id_owner=:owner AND fulfillment_method='DELIVERY' AND payment_status='PAID' AND status NOT IN ('DELIVERED','COMPLETED','CANCELLED','CLOSED')",[':owner'=>$ownerId]),
            'open_requests'=>$requests->countForOwner($ownerId,false),
        ];
        try { $balance=(new LoyaltyRewardsService())->settings($ownerId,'vnvevents'); $metrics['reward_percent']=(float)$balance->reward_percent; $metrics['point_value']=(float)$balance->point_value; } catch(Throwable $e) {}
        if($metrics['unread_requests']>0)$alerts[]=['label'=>'New Requests','value'=>$metrics['unread_requests'],'route'=>'panel/home#event-requests'];
    } elseif ($level===4) {
        $metrics=[
            'assigned_orders'=>mobileDashboardScalar($db,"SELECT COUNT(DISTINCT o.id) total FROM orders o LEFT JOIN orders_suborders os ON os.id_order=o.id LEFT JOIN orders_suborders_staff oss ON oss.id_suborder=os.id WHERE o.id_owner=:owner AND o.event_date>=CURDATE() AND (o.main_manager_id=:user OR oss.id_user=:user)",[':owner'=>$ownerId,':user'=>$userId]),
            'upcoming_events'=>mobileDashboardScalar($db,"SELECT COUNT(*) total FROM orders WHERE id_owner=:owner AND main_manager_id=:user AND event_date>=CURDATE()",[':owner'=>$ownerId,':user'=>$userId]),
        ];
    } else {
        $metrics=[
            'orders'=>mobileDashboardScalar($db,"SELECT COUNT(*) total FROM orders WHERE id_client=:user AND is_archived=0",[':user'=>$userId]),
            'upcoming_events'=>mobileDashboardScalar($db,"SELECT COUNT(*) total FROM orders WHERE id_client=:user AND is_archived=0 AND event_date>=CURDATE()",[':user'=>$userId]),
            'store_orders'=>mobileDashboardScalar($db,"SELECT COUNT(*) total FROM store_orders WHERE id_user=:user",[':user'=>$userId]),
            'pending_proposals'=>mobileDashboardScalar($db,"SELECT COUNT(*) total FROM orders o INNER JOIN order_proposals p ON p.id_order=o.id WHERE o.id_client=:user AND o.is_archived=0 AND o.proposal_requires_approval=1 AND p.status='PENDING_APPROVAL'",[':user'=>$userId]),
        ];
        try { $loyalty=new LoyaltyRewardsService();$rewards=$loyalty->balance($ownerId,$userId);$settings=$loyalty->settings($ownerId); $metrics['available_points']=(float)$rewards['available_points']; $metrics['available_value']=(float)$rewards['available_value'];$metrics['processing_points']=(float)$rewards['pending_points'];$metrics['processing_value']=(float)$rewards['pending_value'];$metrics['reward_release_hours']=(int)($settings->release_hours??48); } catch(Throwable $e) {}
        if ($level === 5 && \App\Utils\SiteContext::siteKey() === 'vnvevents') {
            $waterfrontMember = mobileDashboardScalar(
                $db,
                "SELECT COUNT(*) total FROM vnv_waterfront_applications a
                 JOIN orders o ON o.id=a.membership_order_id AND o.id_owner=a.owner_id
                   AND o.id_client=:order_user AND o.is_waterfront_membership=1 AND o.status_workflow='INVOICE_PAID'
                 WHERE a.owner_id=:owner AND a.vnv_user_id=:app_user AND a.email=:email AND a.status='APPROVED'
                   AND a.verified_at IS NOT NULL AND a.suspended_at IS NULL
                   AND a.membership_starts_at<=UTC_TIMESTAMP() AND a.membership_expires_at>UTC_TIMESTAMP()
                   AND EXISTS (SELECT 1 FROM document_logs d WHERE d.id_order=o.id AND d.id_user=o.id_client AND d.doc_type='contract_signed')",
                [':owner'=>$ownerId, ':order_user'=>$userId, ':app_user'=>$userId, ':email'=>strtolower(trim($user->getEmail()))]
            ) > 0;
        }
    }

    return JsonResponse::createResponse(['success'=>true,'data'=>[
        'level'=>$level,
        'metrics'=>$metrics,
        'alerts'=>$alerts,
        'management_modules'=>mobileDashboardManagementModules($user),
        'waterfront_member'=>$waterfrontMember,
        'generated_at'=>date(DATE_ATOM),
    ]]);
});
$router->run();
