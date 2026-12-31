<?php

use App\Repositories\UserRepository;
use App\Repositories\PayrollHoursRepository;
use App\Services\LoginService;
use App\Services\VnvPayrollController;
use App\Repositories\Connection;
use App\Utils\TemplateResponse;
use App\Utils\Router;

use App\Services\VnvPayrollSettlement;
use App\Utils\CSRF;
use App\Utils\LocationUtils;
use App\Utils\MessageUtil;

$user = LoginService::getSession();
if (!$user) {
    LocationUtils::redirectInternal('login');
}
$institutions = new \App\Repositories\InstitutionProfileRepository();
$isTeam = $user->getLevel() === 4;
$institutionId = $isTeam ? (int)($_SESSION['current_institution_id'] ?? 0) : 0;
$recoverInstitution = $isTeam && !$institutionId && $user->getOwner() === 2 && ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET';
if ($recoverInstitution) {
    $institutionId = VnvPayrollController::soleInstitution($user, new Connection());
    if (!$institutionId) {
        http_response_code(403);
        echo 'Select your active company in the dashboard before opening Payroll.';
        return;
    }
}
$institution = $isTeam ? ($institutionId ? $institutions->getById($institutionId) : null)
    : $institutions->getByOwner((int)$user->getId());
$ownerId = (int)($institution->id_owner ?? $user->getId());
$vnv = $ownerId === 2;
if ($recoverInstitution && !$vnv) {
    http_response_code(403);
    echo 'Select your active company in the dashboard before opening Payroll.';
    return;
}
$institutionId = (int)($institution->id ?? 0);
if ($vnv) {
    header('Cache-Control: private, no-store');
    $status = VnvPayrollController::pendingAccess($user, $institutionId, true, new Connection());
    if ($status !== 200) {
        http_response_code($status);
        if ($status === 401 && ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
            echo 'Please sign in again to view payroll. <a href="' .
                htmlspecialchars(LocationUtils::pathFor('logout'), ENT_QUOTES, 'UTF-8') . '">Log out and sign in again</a>';
        } else {
            echo 'Payroll access is unavailable. Check your active company and Payroll permissions.';
        }
        return;
    }
    if ($isTeam && empty($_SESSION['current_institution_id'])) {
        $_SESSION['current_institution_id'] = $institutionId;
    }
}
if ($isTeam && !$institutionId && (int)$user->getOwner() === 2) {
    http_response_code(403);
    return;
}
$payroll = $vnv ? new VnvPayrollSettlement() : null;
if ($vnv) {
    try {
        $payroll->assertEmployee((int)$user->getId());
    } catch (\Throwable) {
        http_response_code(403);
        return;
    }
}

$router = new Router();

$router->get(function () use ($user, $ownerId, $institutionId, $vnv, $payroll) {
    try {
        $repoHours = new PayrollHoursRepository();
        $repoUsers = new UserRepository();

        $employeeId = $_GET["user_id"] ?? null;
        $from = $_GET["from"] ?? "";
        $to = $_GET["to"] ?? "";

        $hours = $repoHours->getHistoryWithUserAndStatus($from, $to, $employeeId, idOwner: $ownerId);
        $grouped = [];

        foreach ($hours as $h) {
            if ($h->start_time && $h->end_time) {
                try {
                    $start = new DateTime($h->start_time);
                    $end = new DateTime($h->end_time);

                    if ($end > $start) {
                        $diff = $end->diff($start);
                        $totalSeconds = $vnv ? $end->getTimestamp() - $start->getTimestamp()
                            : $diff->days * 86400 + $diff->h * 3600 + $diff->i * 60 + $diff->s;
                        $grouped[$h->id_user]['seconds'] = ($grouped[$h->id_user]['seconds'] ?? 0) + $totalSeconds;
                        $totalHours = $totalSeconds / 3600;

                        $grouped[$h->id_user]["total_hours_sum"] = ($grouped[$h->id_user]["total_hours_sum"] ?? 0) + $totalHours;
                        $grouped[$h->id_user]["email"] = $h->email;
                        $grouped[$h->id_user]["min"][] = $h->start_time;
                        $grouped[$h->id_user]["max"][] = $h->end_time;
                    }
                } catch (\Exception $e) {
                    continue;
                }
            }
        }

        foreach ($grouped as $id => &$data) {
            try {
                $data["user_id"] = $id;
                $data["total_hours"] = round($data["total_hours_sum"] ?? 0, 2);

                if (!empty($data["min"]) && !empty($data["max"])) {
                    $data["from"] = (new DateTime(min($data["min"])))->format("c");
                    $data["to"] = (new DateTime(max($data["max"])))->format("c");
                } else {
                    $data["from"] = "";
                    $data["to"] = "";
                }

                if ($vnv) {
                    continue;
                }
                $userData = $repoUsers->getOne(["id" => $id]);
                $data["hourly_rate"] = $userData->hourly_rate ?? null;

                if ($data["hourly_rate"] !== null && $data["total_hours"] > 0) {
                    $data["total_payment"] = round($data["total_hours"] * $data["hourly_rate"], 2);
                } else {
                    $data["total_payment"] = 0;
                }
            } catch (\Exception $e) {
                $data["total_hours"] = 0;
                $data["total_payment"] = 0;
                $data["from"] = "";
                $data["to"] = "";
            }
        }
        unset($data);

        $linkedUsers = $vnv ? $payroll->pendingRoster($institutionId)
            : (new \App\Repositories\UserInstitutionsRepository())->getUsersForInstitution($institutionId ?: (int)$user->getId());
        $controls = $vnv ? $payroll->pendingControls($user) : [];
        $employees = [];
        $allEmployees = [];
        $records = [];
        foreach ($linkedUsers as $linkedUser) {
            $employee = $vnv ? $linkedUser : $repoUsers->getOne(["id" => $linkedUser->id]);
            if (!$employee) {
                continue;
            }

            $data = $grouped[$employee->id] ?? [];
            if ($vnv) {
                $rate = $linkedUser->institution_hourly_rate ?? null;
                $data['total_payment'] = is_numeric($rate) && $rate > 0
                    ? round(($data['seconds'] ?? 0) * round((float)$rate * 100) / 3600) / 100 : null;
            }
            if (!$vnv || ($controls['canManage'] && (int)$employee->id !== (int)$user->getId())) {
                $allEmployees[] = $employee;
            }
            $totalHours = round($data["total_hours"] ?? 0, 2);
            
            // Solo incluir usuarios que tienen horas registradas
            if ($totalHours > 0 || ($vnv && !empty($data['seconds']))) {
                $employees[] = $employee;
                $records[] = [
                    "user_id" => $employee->id,
                    "email" => $employee->email,
                    "total_hours" => $totalHours,
                    "from" => $data["from"] ?? "",
                    "to" => $data["to"] ?? "",
                    "total_payment" => $data["total_payment"] ?? ($vnv ? null : 0)
                ];
            }
        }
        
        return TemplateResponse::render(__DIR__ . "/index.twig", [
            'vnv' => $vnv,
            'approvalUnavailable' => $controls['approvalUnavailable'] ?? false,
            'csrf_token' => $vnv ? CSRF::generateCSRF() : null,
            "employees" => $employees,
            "allEmployees" => $allEmployees,
            "employeeId" => $employeeId,
            "from" => $from,
            "to" => $to,
            "records" => $records
        ]);
        
    } catch (\Throwable $e) {
        if ($vnv) {
            error_log('VNV pending payroll list failed: '.$e->getCode());
        }
        return TemplateResponse::render(__DIR__ . "/index.twig", [
            'vnv' => $vnv,
            "employees" => [],
            "allEmployees" => [],
            "employeeId" => null,
            "from" => "",
            "to" => "",
            "records" => [],
            "error" => $vnv ? "Unable to load payroll. Please try again." : "Error loading payroll data: " . $e->getMessage()
        ]);
    }
});

$router->post(function () use ($user, $ownerId, $vnv, $payroll) {
    $repoHours = new PayrollHoursRepository();
    $action = $_POST["action"] ?? "";
    if ($vnv) {
        CSRF::validateCSRF();
        $employeeId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        try {
            if (!$employeeId) {
                throw new \DomainException();
            }
            if ($action !== 'addManualHour') {
                throw new \DomainException();
            }
            $payroll->assertEmployee($employeeId);
            if (!$payroll->canApprove($user, $employeeId)) {
                throw new \DomainException();
            }
        } catch (\Throwable) {
            MessageUtil::setMessage('Unable to update payroll. Check the team member and your approval permissions.', 'Payroll', 'error');
            LocationUtils::redirectInternal('panel/planner-hub/management/payroll/pending');
        }
    }
    if ($action === "addManualHour") {
        $userId = isset($_POST["user_id"]) ? (int)$_POST["user_id"] : 0;
        $startInput = $_POST["manual_start_time"] ?? "";
        $endInput = $_POST["manual_end_time"] ?? "";
        $notes = trim($_POST["manual_notes"] ?? "");
        if ($vnv) {
            foreach ([$startInput, $endInput] as $value) {
                $time = is_string($value) ? DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value) : false;
                if (!$time || $time->format('Y-m-d\TH:i') !== $value) {
                    MessageUtil::setMessage('Enter a valid start and end time.', 'Payroll', 'error');
                    LocationUtils::redirectInternal('panel/planner-hub/management/payroll/pending');
                }
            }
        }
        
        if (!$userId || !$startInput || !$endInput) {
            \App\Utils\MessageUtil::setMessage("Please provide start time, end time, and a valid user.");
            \App\Utils\LocationUtils::reload();
        }
        
        $startTime = str_replace('T', ' ', $startInput) . ':00';
        $endTime = str_replace('T', ' ', $endInput) . ':00';
        
        if (strtotime($endTime) <= strtotime($startTime)) {
            \App\Utils\MessageUtil::setMessage("End time must be later than start time.");
            \App\Utils\LocationUtils::reload();
        }
        
        $created = $repoHours->createManualHour($userId, $ownerId, $startTime, $endTime, $notes ?: null);
        
        if ($created) {
            \App\Utils\MessageUtil::setMessage("Manual hours added successfully.");
        } else {
            \App\Utils\MessageUtil::setMessage("Unable to add manual hours.", "Error", "error");
        }
        
        \App\Utils\LocationUtils::redirectInternal("panel/planner-hub/management/payroll/pending");
    }
});

try {
    $router->run();
} catch (\Exception $e) {
    echo $vnv ? 'Unable to load payroll. Please try again.' : "Error: " . $e->getMessage();
}
