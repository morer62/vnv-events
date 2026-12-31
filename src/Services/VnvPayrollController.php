<?php
declare(strict_types=1);

namespace App\Services;

use App\Entity\User;
use App\Repositories\Connection;
use App\Utils\CSRF;
use App\Utils\LocationUtils;
use App\Utils\MessageUtil;
use App\Utils\SiteContext;
use App\Utils\TemplateResponse;
use DomainException;
use Throwable;

final class VnvPayrollController
{
    /** A direct link can resolve a single active employer, never guess between companies. */
    public static function soleInstitution(User $user, Connection $db): int
    {
        $db->query('SELECT DISTINCT COALESCE(secondary_institution_id, institution_id) AS id
            FROM user_institutions WHERE user_id=:actor AND is_active=1 LIMIT 2');
        $db->bind(':actor', (int)$user->getId());
        $links = $db->fetchAll();
        return count($links) === 1 ? (int)$links[0]->id : 0;
    }

    /** Return a status before loading payroll data, including on direct links. */
    public static function pendingAccess(User $user, ?int $institution, bool $team, Connection $db): int
    {
        $actor = (int)$user->getId();
        $level = $team ? 4 : 1;
        if (($team || $institution !== null) && $institution <= 0) return 403;
        if ($user->getIsActive() !== 1 || $user->getLevel() !== $level
            || SiteContext::siteKey() !== SiteContext::DEFAULT_SITE_KEY || VnvRecruitment::owner() !== 2
            || (!$team && ($actor !== 2 || $user->getOwner() !== 2))
            || ($team && !$user->hasPermissionForModule('payroll'))
            || (new PayrollTipService($db))->ownerFor($actor, $level, $team ? $institution : 0) !== 2) {
            return 403;
        }
        if ($team) {
            $db->query("SELECT 1 FROM user_feature_permissions WHERE id_user=:id AND feature_slug='payroll' LIMIT 1");
            $db->bind(':id', $actor);
            if (!$db->fetchOne()) return 403;
        }
        return (int)($_SESSION['vnv_credentials_verified_for'] ?? 0) === $actor ? 200 : 401;
    }

    public static function scope(User $user, int $owner, int $target): bool
    {
        if ($owner!==2) return false;
        $level = $user->getLevel();
        $institution = (int)($_SESSION['current_institution_id'] ?? 0);
        if ($target<=0 || self::pendingAccess($user,$level===4 ? $institution : null,$level===4,new Connection())!==200) {
            http_response_code(403);
            exit;
        }
        try {
            (new VnvPayrollSettlement())->assertEmployee($target);
        } catch (DomainException) {
            http_response_code(403);
            exit;
        }
        header('Cache-Control: private, no-store');
        return true;
    }

    public static function data(User $user, int $target): array
    {
        $service = new VnvPayrollSettlement();
        try {
            $canApprove = $service->canApprove($user,$target);
            $pendingReview = $service->pendingReview($user,$target);
        } catch (\PDOException $e) {
            error_log('VNV payroll detail approval lookup failed: '.$e->getCode());
            return ['vnv'=>true,'canApprove'=>false,'recipientReady'=>false,'pendingReview'=>[],
                'approvalUnavailable'=>true,'csrf_token'=>CSRF::generateCSRF()];
        }
        $ready = false;
        try {
            $ready = $canApprove && VnvPayrollConnect::recipient($target,true)!==null;
        } catch (Throwable) {
            // Keep the manual payment path available.
        }
        return ['vnv'=>true,'canApprove'=>$canApprove,
            'recipientReady'=>$ready,'pendingReview'=>$pendingReview,
            'csrf_token'=>CSRF::generateCSRF()];
    }

    public static function submit(User $user, int $target, string $action): array|string|null
    {
        CSRF::validateCSRF();
        $service = new VnvPayrollSettlement();
        try {
            if (!$service->canApprove($user,$target)) throw new DomainException('Payment approval is not authorized.');
            if ($action==='reviewPayroll') {
                $quote = $service->review($user,$target,is_array($_POST['selected_ids']??null)?$_POST['selected_ids']:[],
                    (string)($_POST['additional_info']??''));
                return TemplateResponse::render(dirname(__DIR__).'/views/panel/shared/payroll/review.twig',
                    ['review'=>$quote,'csrf_token'=>CSRF::generateCSRF()]);
            }
            if ($action==='reconcilePayroll') {
                return $service->reconcile($user,$target,(string)($_POST['settlement']??''));
            }
            if ($action==='approvePayroll' && ($_POST['confirmed']??'')==='1') {
                return $service->pay($user,$target,(string)($_POST['method']??''),(string)($_POST['reference']??''),
                    $_FILES['payment_proof_file']??[],(string)($_POST['nonce']??''));
            }
            if (!in_array($action,['editStatDate','editEndDate','editNotes','deleteManualHour','addManualHour'],true)) {
                throw new DomainException('Review the selected hours before making a payment.');
            }
            return null;
        } catch (DomainException $e) {
            MessageUtil::setMessage($e->getMessage(),'Payroll','error');
        } catch (Throwable $e) {
            error_log('VNV Payroll: '.$e->getCode());
            MessageUtil::setMessage('Unable to verify payment. Check the history before trying again.','Payroll','error');
        }
        LocationUtils::redirectInternal('panel/planner-hub/management/payroll/pending/details?id='.$target);
    }
}
