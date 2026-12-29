<?php

use App\Repositories\VnvRecruitmentRepository;
use App\Repositories\VnvStaffRolesRepository;
use App\Services\VnvCandidateAccess;
use App\Services\VnvRecruitment;
use App\Services\VnvStaffRoles;
use App\Utils\LocationUtils;
use App\Utils\SiteContext;
use App\Utils\TemplateResponse;

header('Cache-Control: private, no-store');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');
header("Content-Security-Policy: frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
if (SiteContext::siteKey() !== SiteContext::DEFAULT_SITE_KEY || isset($_SESSION['user'])) {
    http_response_code(403);
    return;
}
$repo = new VnvRecruitmentRepository(VnvRecruitment::owner());
$roles = new VnvStaffRolesRepository(VnvRecruitment::owner());
$id = VnvCandidateAccess::currentId();
$account = $id ? $repo->candidateById($id) : false;
if ($id && !$account) {
    VnvCandidateAccess::end();
}
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['verify'])) {
    try {
        $_SESSION['candidate_challenge'] = VnvCandidateAccess::verificationHash($_GET['verify']);
    } catch (DomainException $e) {
        $_SESSION['candidate_notice'] = $e->getMessage();
    }
    LocationUtils::redirectInternal(VnvCandidateAccess::PATH);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        VnvRecruitment::requireToken('candidate', $_POST['_token'] ?? null);
        $action = $_POST['action'] ?? '';
        if ($action === 'logout') {
            VnvCandidateAccess::end();
            unset($_SESSION['candidate_challenge']);
            LocationUtils::redirectInternal('login');
        }
        if ($action === 'verify' && !$account && isset($_SESSION['candidate_challenge'])) {
            $hash = VnvCandidateAccess::passwordHash($_POST['password'] ?? null, $_POST['confirm'] ?? null);
            $id = $repo->verifyCandidate($_SESSION['candidate_challenge'], $hash);
            unset($_SESSION['candidate_challenge']);
            VnvCandidateAccess::start($id);
        } elseif ($action === 'request' && $account && is_string($_POST['role'] ?? null)) {
            $roles->change('a' . $id, $_POST['role'], 'requested', null, 0, false);
        } else {
            throw new DomainException('Please sign in again.');
        }
    } catch (DomainException $e) {
        $_SESSION['candidate_notice'] = $e->getMessage();
    } catch (Throwable $e) {
        error_log('Candidate action unavailable: ' . get_class($e));
        $_SESSION['candidate_notice'] = 'Please try again later.';
    }
    LocationUtils::redirectInternal(VnvCandidateAccess::PATH);
}
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    return;
}
$notice = $_SESSION['candidate_notice'] ?? '';
unset($_SESSION['candidate_notice']);
$choices = $account ? [$account->role_key, ...VnvRecruitment::additionalRoles(
    json_decode($account->additional_roles ?? '', true), $account->role_key
)] : [];
echo TemplateResponse::render(__DIR__ . '/index.twig', [
    'notice' => $notice, 'account' => $account,
    'verify' => isset($_SESSION['candidate_challenge']),
    'csrf' => VnvRecruitment::token('candidate'),
    'stages' => VnvRecruitment::STAGES, 'statuses' => VnvStaffRoles::STATUSES,
    'choices' => $choices, 'catalog' => $account ? $roles->catalog() : [],
    'reviews' => $account ? $roles->reviews('a' . $id) : [],
]);
