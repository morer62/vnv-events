<?php

declare(strict_types=1);

use App\Repositories\Connection;
use App\Services\LoginService;
use App\Services\PayrollTipAllocation;
use App\Services\PayrollTipService;
use App\Utils\CSRF;
use App\Utils\LocationUtils;
use App\Utils\MessageUtil;
use App\Utils\Router;
use App\Utils\TemplateResponse;

$user = LoginService::getSession();
if (!$user || $user->getLevel() !== 1 || $user->getIsActive() !== 1) {
    http_response_code(403);
    exit;
}
$actor = $user->getId();
$service = new PayrollTipService(new Connection());
$owner = $service->ownerFor($actor, 1);
if (!$owner || $owner !== $user->getOwner()) {
    http_response_code(403);
    exit;
}
header('Cache-Control: private, no-store');
$router = new Router();
$router->get(function () use ($service,$owner): string {
    $payment = filter_var($_GET['payment'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
    $history = ($_GET['tab'] ?? '') === 'history';
    try {
        $data = $payment ? $service->detail($owner,$payment)
            : ($history ? ['history'=>$service->history($owner)] : ['pending'=>$service->pending($owner)]);
        if (isset($data['roster'])) {
            $data['expected_cents'] = PayrollTipAllocation::cents((string)$data['tip']->amount);
        }
        $data['csrf_token'] = CSRF::generateCSRF();
        return TemplateResponse::render(__DIR__.'/index.twig', $data);
    } catch (DomainException $e) {
        http_response_code(404);
        return TemplateResponse::render(__DIR__.'/index.twig', ['error'=>$e->getMessage()]);
    } catch (Throwable $e) {
        error_log('Payroll tip lookup failed: '.$e->getCode());
        http_response_code(500);
        return TemplateResponse::render(__DIR__.'/index.twig', ['error'=>'Unable to load tips. Please try again.']);
    }
});
$router->post(function () use ($service,$actor): never {
    CSRF::validateCSRF();
    $positive = static fn(string $key): int => (int)filter_var($_POST[$key] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
    $payment = $positive('payment');
    try {
        if (($_POST['action'] ?? '') === 'distribute' && ($_POST['confirmed'] ?? '') === '1') {
            $service->confirm($actor,$payment,$positive('expected_cents'),
                is_array($_POST['attendees'] ?? null) ? $_POST['attendees'] : [],
                is_string($_POST['mode'] ?? null) ? $_POST['mode'] : '',
                is_array($_POST['percent'] ?? null) ? $_POST['percent'] : []);
            MessageUtil::setMessage('Attendance and distribution recorded. No money was transferred.');
        } elseif (($_POST['action'] ?? '') === 'mark-paid' && ($_POST['paid'] ?? '') === '1') {
            $service->recordPaid($actor,$payment,$positive('recipient'));
            MessageUtil::setMessage('Payment recorded. No money was transferred.');
        } else {
            throw new DomainException('Please confirm the requested action.');
        }
    } catch (DomainException $e) {
        MessageUtil::setMessage($e->getMessage(),'Payroll tips','error');
    } catch (Throwable $e) {
        error_log('Payroll tip action failed: '.$e->getCode());
        MessageUtil::setMessage('Unable to save the change. Review the distribution before retrying.','Payroll tips','error');
    }
    LocationUtils::redirectInternal('panel/planner-hub/management/payroll/pending-tips'.($payment ? '?payment='.$payment : ''));
});
$router->run();
