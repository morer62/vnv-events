<?php

declare(strict_types=1);

use App\Repositories\PayrollHoursRepository;
use App\Services\VnvPayrollConnect;
use App\Services\VnvRecruitment;
use App\Utils\LocationUtils;
use App\Utils\Router;
use App\Utils\TemplateResponse;

header('Cache-Control: private, no-store');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: frame-ancestors 'none'");
try {
    $employee = VnvPayrollConnect::employee();
} catch (Throwable $error) {
    http_response_code(403);
    exit;
}
$csrfScope = 'payroll_connect_' . $employee;
$router = new Router();

$router->get(static function () use ($employee, $csrfScope): string {
    $hours = [];
    $totalSeconds = 0;
    $hoursUnavailable = false;
    try {
        foreach ((new PayrollHoursRepository())->getUnpaidByUser($employee, 2) as $hour) {
            if (!$hour->start_time || !$hour->end_time || $hour->end_time <= $hour->start_time) {
                continue;
            }
            $start = new DateTimeImmutable($hour->start_time, new DateTimeZone('UTC'));
            $end = new DateTimeImmutable($hour->end_time, new DateTimeZone('UTC'));
            $duration = $end->getTimestamp() - $start->getTimestamp();
            $hours[] = ['start'=>$start, 'end'=>$end, 'hours'=>$duration / 3600];
            $totalSeconds += $duration;
        }
    } catch (Throwable $error) {
        $hoursUnavailable = true;
    }
    try {
        $status = VnvPayrollConnect::status();
    } catch (Throwable $error) {
        $status = 'unavailable';
    }
    $failed = !empty($_SESSION['vnv_payroll_connect_error'][$employee]);
    unset($_SESSION['vnv_payroll_connect_error'][$employee]);
    return TemplateResponse::render(__DIR__ . '/index.twig', [
        'hours'=>$hours, 'totalHours'=>$totalSeconds / 3600, 'hoursUnavailable'=>$hoursUnavailable,
        'status'=>$status, 'failed'=>$failed, 'refresh'=>isset($_GET['refresh']),
        'csrf'=>VnvRecruitment::token($csrfScope),
    ]);
});

$router->post(static function () use ($employee, $csrfScope): never {
    try {
        VnvRecruitment::requireToken($csrfScope, $_POST['_token'] ?? null);
        if (($_POST['action'] ?? '') !== 'onboard' || array_diff(array_keys($_POST), ['action','_token'])) {
            throw new DomainException('Invalid request.');
        }
    } catch (DomainException $error) {
        http_response_code(403);
        exit;
    }
    unset($_SESSION['vnv_recruitment_csrf'][$csrfScope]);
    try {
        $link = VnvPayrollConnect::onboarding();
    } catch (Throwable $error) {
        $_SESSION['vnv_payroll_connect_error'][$employee] = true;
        LocationUtils::redirectInternal(VnvPayrollConnect::PATH);
    }
    header('Location: ' . $link, true, 303);
    exit;
});

$router->run();
