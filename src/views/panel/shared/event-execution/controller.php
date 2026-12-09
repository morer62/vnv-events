<?php

use App\Repositories\OrdersRepository;
use App\Services\EventExecutionService;
use App\Services\LoginService;
use App\Utils\LocationUtils;
use App\Utils\MessageUtil;
use App\Utils\Router;
use App\Utils\TemplateResponse;
use chillerlan\QRCode\QRCode;

header('Cache-Control: private, no-store');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');

$user = LoginService::getSession();
if (!$user || !in_array((int)$user->getLevel(), [1,4,5], true)) {
    http_response_code(403);
    return;
}

$router = new Router();
$service = new EventExecutionService();
$csrf = $_SESSION['event_execution_csrf'] ??= bin2hex(random_bytes(32));
$base = 'panel/event-execution';
$orderId = (int)($_GET['order_id'] ?? 0);
$resolveSpace = static function () use ($service, $user, $orderId) {
    if ($orderId > 0) {
        $row = (new OrdersRepository())->getByIdWithoutOwnershipCheck($orderId);
        if (!$row || !empty(((object)$row)->is_archived) || !$service->canAccessOrder((object)$row, $user)) return null;
        return $service->getOrCreateForOrder($orderId, (int)$user->getId(), (int)((object)$row)->id_owner);
    }
    $code = $_GET['code'] ?? $_POST['code'] ?? '';
    return is_string($code) && preg_match('/^[0-9]{5,6}$/D', $code) ? $service->findByCode($code) : null;
};

$router->get(function () use ($service, $resolveSpace, $user, $base, $orderId, $csrf) {
    $space = $resolveSpace();
    if ($space && !$service->canOpen($space, $user)) $space = null;

    if (($_GET['format'] ?? '') === 'state') {
        header('Content-Type: application/json; charset=utf-8');
        if (!$space) http_response_code(404);
        echo json_encode($space
            ? ['success'=>true,'version'=>$service->stateVersion((int)$space->id)]
            : ['success'=>false]);
        exit;
    }

    $modules = $space ? $service->modules($space) : [];
    $module = EventExecutionService::visibleModule($_GET['module'] ?? '', $modules);
    if ($space) $service->join($space, $user);
    $data = $space ? $service->dashboard($space) : [];
    $payment = $space && in_array($module, ['tips','dj-requests'], true)
        ? $service->paymentOptions($space, $user)
        : ['provider'=>null, 'methods'=>[]];
    $eventUrl = $space
        ? LocationUtils::pathFor($base.($orderId ? '?order_id='.$orderId : '?code='.rawurlencode((string)$space->access_code)))
        : LocationUtils::pathFor($base);
    $joinUrl = $space ? LocationUtils::pathFor('join-event?code='.rawurlencode((string)$space->access_code)) : null;
    $joinQr = $space && !$module ? (new QRCode())->render($joinUrl) : null;
    $tipQrs = [];
    if ($module === 'tips') {
        foreach ($data['team_members'] as $member) {
            if ((int)$member->id_user === (int)$user->getId() || (int)$user->getLevel() === 1) {
                $tipQrs[(int)$member->id_user] = (new QRCode())->render($joinUrl.'&recipient='.(int)$member->id_user);
            }
        }
    }

    return TemplateResponse::render(__DIR__.'/index.twig', [
        'space'=>$space, 'eventUrl'=>$eventUrl, 'activeModule'=>$module, 'eventCsrf'=>$csrf,
        'karaoke'=>$data['karaoke']??[], 'songRequests'=>$data['song_requests']??[], 'photoFolders'=>$data['photo_folders']??[],
        'members'=>$data['members']??[], 'teamMembers'=>$data['team_members']??[], 'eventTipTotal'=>$data['tip_total']??0,
        'tipsByRecipient'=>$data['tips_by_recipient']??[], 'commentsByRequest'=>$data['comments_by_request']??[],
        'currentUserId'=>(int)$user->getId(), 'userLevel'=>(int)$user->getLevel(),
        'isClientOwner'=>$space && (int)$space->id_client === (int)$user->getId(),
        'isMusicManager'=>$space && $service->isMusicManager((int)$space->id,$user),
        'tipProvider'=>$payment['provider'], 'tipPaymentMethods'=>$payment['methods'],
        'stateVersion'=>$space ? $service->stateVersion((int)$space->id) : null,
        'isInteractive'=>$space && ($service->isInteractionOpen($space) || (int)$user->getLevel() === 1),
        'photoLimit'=>$space ? (int)($space->max_guest_photos??6) : 6,
        'myPhotoCount'=>count(array_filter($data['photos']??[],fn($photo)=>(int)$photo->id_user===(int)$user->getId())),
        'modules'=>$modules, 'joinUrl'=>$joinUrl, 'joinQr'=>$joinQr, 'tipQrs'=>$tipQrs,
        'selectedTipRecipient'=>max(0,(int)($_GET['recipient']??0)),
        'message'=>MessageUtil::getMessage(),
    ]);
});

$router->post(function () use ($service, $resolveSpace, $user, $orderId, $base, $csrf) {
    $token = $_POST['event_csrf'] ?? null;
    if (!is_string($token) || !hash_equals($csrf, $token)) {
        http_response_code(403);
        return 'Refresh the event page and try again.';
    }
    $space = $resolveSpace();
    $action = (string)($_POST['action'] ?? 'join');
    $target = $base;

    try {
        if (!$space) throw new RuntimeException('Event area unavailable.');
        if ($action === 'join') {
            $service->assertCanJoin($space, $user);
            if ((int)$user->getLevel() !== 5 && !$service->canOpen($space, $user)) {
                throw new RuntimeException('Event area unavailable.');
            }
            $service->join($space, $user);
        } elseif (!$service->canOpen($space, $user)) {
            throw new RuntimeException('Event area unavailable.');
        }

        $modules = $service->modules($space);
        $module = EventExecutionService::visibleModule($_GET['module'] ?? '', $modules);
        $target .= ($orderId ? '?order_id='.$orderId : '?code='.rawurlencode((string)$space->access_code))
            . ($module ? '&module='.$module : '');
        $spaceId = (int)$space->id;
        $requestId = (int)($_POST['request_id'] ?? 0);
        $photoId = (int)($_POST['photo_id'] ?? 0);
        $clientOwner = (int)$space->id_client === (int)$user->getId();
        if (!in_array($action, ['join','set_member_role'], true)) $service->assertInteractionAllowed($space, $user);
        match ($action) {
            'join' => null,
            'add_music' => $service->addMusic($spaceId,$user,$_POST),
            'delete_music' => $service->deleteMusic($spaceId,$requestId,$user),
            'update_music' => $service->updateMusic($spaceId,$requestId,$user,$_POST),
            'add_request_comment' => $service->addRequestComment($spaceId,$requestId,$user,$_POST),
            'set_member_role' => $service->setMemberRole($spaceId,(int)($_POST['member_id']??0),(string)($_POST['role']??''),$user),
            'pay_tip' => $service->payTip($spaceId,$requestId,(int)($_POST['saved_payment_method_id']??0),$user),
            'pay_team_tip' => $service->payTeamTip($spaceId,(int)($_POST['recipient_user_id']??0),(float)($_POST['amount']??0),(int)($_POST['saved_payment_method_id']??0),(string)($_POST['note']??''),$user),
            'add_photo' => $service->addPhoto($spaceId,$user,$_FILES['photo']??[],(string)($_POST['caption']??'')),
            'delete_photo' => $service->deletePhoto($spaceId,$photoId,$user,$clientOwner),
            'delete_all_photos' => $service->deleteAllPhotos($spaceId,$user,$clientOwner),
            default => throw new RuntimeException('That event action is unavailable.'),
        };
        MessageUtil::setMessage('Event area updated.');
    } catch (Throwable $error) {
        MessageUtil::setMessage($error->getMessage(),'Event area','error');
    }
    LocationUtils::redirectInternal($target);
});

$router->run();
