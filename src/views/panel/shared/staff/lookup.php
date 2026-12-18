<?php

use App\Repositories\VnvRecruitmentRepository;
use App\Services\LoginService;
use App\Services\VnvRecruitment;
use App\Utils\TemplateResponse;

header('Cache-Control: private, no-store');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');

$user = LoginService::getSession();
$canManage = VnvRecruitment::canManageStaff($user);
if ($_SERVER['REQUEST_METHOD'] !== 'GET'
    || (!$canManage && !VnvRecruitment::canLookUpInterviews($user))
    || isset($_GET['id']) || isset($_GET['resume']) || isset($_GET['certificate'])) {
    http_response_code(403);
    return;
}

$name = is_string($_GET['name'] ?? null) ? mb_substr($_GET['name'], 0, 100) : '';
$name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');
$page = max(1, min(10000, (int)($_GET['page'] ?? 1)));
$matches = mb_strlen($name) >= 2
    ? (new VnvRecruitmentRepository(VnvRecruitment::owner()))->findByName($name, ($page - 1) * 40, !$canManage)
    : [];

echo TemplateResponse::render(__DIR__ . '/lookup.twig', [
    'user' => $user, 'can_manage' => $canManage, 'name' => $name, 'page' => $page,
    'matches' => array_slice($matches, 0, 40), 'has_more' => count($matches) > 40,
    'roles' => VnvRecruitment::roles(), 'stages' => VnvRecruitment::STAGES,
]);
