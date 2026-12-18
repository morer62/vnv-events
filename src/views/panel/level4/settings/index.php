<?php

use App\Repositories\UserRepository;
use App\Repositories\VnvRecruitmentRepository;
use App\Services\HashService;
use App\Services\LoginService;
use App\Services\VnvRecruitment;
use App\Utils\LocationUtils;
use App\Utils\MessageUtil;
use App\Utils\Router;
use App\Utils\SiteContext;
use App\Utils\TemplateResponse;

$router = new Router();

$router->get(function () {
    $user = LoginService::getSession();
    $staffMembership = false;
    if ($user && (int)$user->getLevel() === 4 && SiteContext::siteKey() === SiteContext::DEFAULT_SITE_KEY) {
        try {
            $staffMembership = (new VnvRecruitmentRepository(VnvRecruitment::owner()))->member((int)$user->getId());
        } catch (Throwable $e) {
            error_log('Staff roster settings are unavailable.');
        }
    }

    return TemplateResponse::render(__DIR__ . "/index.twig", [
        'user' => $user,
        'staff_membership' => $staffMembership,
        'roster_csrf' => $staffMembership ? VnvRecruitment::token('withdrawal') : '',
    ]);
});

$router->post(function () {
    $user = LoginService::getSession();
    if (($_POST['action'] ?? '') === 'withdraw_roster') {
        if (!$user || (int)$user->getLevel() !== 4 || SiteContext::siteKey() !== SiteContext::DEFAULT_SITE_KEY) {
            http_response_code(403);
            return;
        }
        try {
            VnvRecruitment::requireToken('withdrawal', $_POST['_token'] ?? null);
            if (($_POST['confirm_withdrawal'] ?? '') !== '1') {
                throw new DomainException('Confirm that you want to leave the staff roster.');
            }
            (new VnvRecruitmentRepository(VnvRecruitment::owner()))->setRosterStatus((int)$user->getId(), 'withdrawn');
            MessageUtil::setMessage('You are no longer on the active VNV staff roster.');
        } catch (DomainException $e) {
            MessageUtil::setMessage($e->getMessage());
        } catch (Throwable $e) {
            MessageUtil::setMessage('The roster could not be updated. Please try again.');
        }
        LocationUtils::redirectInternal('panel/settings');
    }
    $userRepository = new UserRepository();

    $name = $_POST["name"];
    $lastname = $_POST["lastname"];
    $email = $_POST["email"];
    $password = $_POST["password"] ?? '';
    $passwordRepeat = $_POST["password_repeat"] ?? '';

    if ($password && $password !== $passwordRepeat) {
        MessageUtil::setMessage("Passwords do not match.");
        LocationUtils::redirectInternal("panel/settings");
    }

    $updateData = [
        'name' => $name,
        'lastname' => $lastname,
        'email' => $email,
    ];

    if (!empty($password)) {
        $updateData['password'] = HashService::hashPassword($password);
    }

    $userRepository->updateData($user->getId(), $updateData);

    // cerrar sesión y forzar re-login
    LoginService::logout();
    MessageUtil::setMessage("Profile updated successfully. Please log in again to continue.");
    LocationUtils::redirectInternal("login");
});

try {
    $router->run();
} catch (Exception $e) {
    echo $e->getMessage();
}
