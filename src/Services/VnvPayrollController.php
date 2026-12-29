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
    public static function scope(User $user, int $owner, int $target): bool
    {
        if ($owner!==2) return false;
        $level = $user->getLevel();
        $actor = (int)$user->getId();
        $institution = (int)($_SESSION['current_institution_id'] ?? 0);
        $service = new PayrollTipService(new Connection());
        if ($target<=0 || !in_array($level,[1,4],true) || $user->getIsActive()!==1
            || (int)($_SESSION['vnv_credentials_verified_for'] ?? 0)!==$actor
            || SiteContext::siteKey()!==SiteContext::DEFAULT_SITE_KEY || VnvRecruitment::owner()!==2
            || ($level===4 && (!$institution || !$user->hasPermissionForModule('payroll')))
            || $service->ownerFor($actor,$level,$level===4?$institution:0)!==2) {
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
        $ready = false;
        try {
            $ready = VnvPayrollConnect::recipient($target,true)!==null;
        } catch (Throwable) {
            // Keep the manual payment path available.
        }
        return ['vnv'=>true,'canApprove'=>$service->canApprove($user,$target),
            'recipientReady'=>$ready,'pendingReview'=>$service->pendingReview($user,$target),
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
