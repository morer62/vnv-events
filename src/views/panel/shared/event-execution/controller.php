<?php

use App\Repositories\OrdersRepository;
use App\Services\EventExecutionService;
use App\Services\KaraokeStageService;
use App\Services\LoginService;
use App\Utils\EventMusicQueueResponse;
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
        if ($_SERVER['REQUEST_METHOD'] === 'GET' && in_array($_GET['format'] ?? '', ['state','queue'], true)) {
            $space = $service->findByOrderId($orderId);
            return empty($space?->order_archived) ? $space : null;
        }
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
    $modules = $space ? $service->modules($space) : [];
    $module = EventExecutionService::visibleModule($_GET['module'] ?? '', $modules);
    $administrator = (int)$user->getLevel() === 1;
    $staff = in_array((int)$user->getLevel(), [1,4], true);
    $karaokeControl = $administrator && $module === 'karaoke';
    $format = $_GET['format'] ?? '';

    if ($format === 'karaoke-preview') {
        header('Content-Type: application/json; charset=utf-8');
        if (!$space || !$karaokeControl) {
            http_response_code(404);
            return json_encode(['message'=>'Karaoke control is unavailable.']);
        }
        $link = $_GET['youtube_url'] ?? '';
        $video = is_string($link) ? KaraokeStageService::videoId($link) : null;
        if (!$video) {
            http_response_code(422);
            return json_encode(['message'=>'Enter a YouTube video link.']);
        }
        return json_encode(['videoId'=>$video, 'startSeconds'=>KaraokeStageService::videoStartSeconds($link)]);
    }

    $musicNotices = $space && $staff && array_intersect(['KARAOKE','REQUESTS'], $modules)
        ? $service->latestMusicRequests((int)$space->id, $modules) : null;
    $includeMusicInPageVersion = !$staff || EventExecutionService::musicRequestType($module) !== null;

    if ($format === 'state') {
        header('Content-Type: application/json; charset=utf-8');
        if (!$space) http_response_code(404);
        $state = ['success'=>false];
        if ($space) {
            $state = [
                'success'=>true,
                'version'=>$karaokeControl ? $service->karaokeVersion((int)$space->id) : $service->stateVersion((int)$space->id, $includeMusicInPageVersion),
                'musicNotices'=>$musicNotices,
                'latestDjRequest'=>$musicNotices === null ? null : ($musicNotices['SONG_REQUEST']['id'] ?? 0),
            ];
        }
        echo json_encode($state);
        exit;
    }

    if ($format === 'queue') {
        $requestType = EventExecutionService::musicRequestType($module);
        if (!$space || $requestType === null) {
            http_response_code(404);
            return 'The music queue is unavailable.';
        }
        $spaceId = (int)$space->id;
        if ($karaokeControl) {
            $stage = (new KaraokeStageService())->ensure($spaceId);
            return EventMusicQueueResponse::render(__DIR__.'/karaoke-queue.twig', [
                'eventCsrf'=>$csrf,
                'karaoke'=>$service->activeKaraokeRequests($spaceId),
                'stage'=>['playback'=>$stage->playback, 'active_request_id'=>$stage->active_request_id],
                'playerError'=>$stage->player_error === null ? null : KaraokeStageService::playerErrorMessage((int)$stage->player_error),
            ], $_GET['version'] ?? null, $musicNotices);
        }

        $music = $service->musicQueue($spaceId, $requestType);
        return EventMusicQueueResponse::render(__DIR__.'/music-request-list.twig', [
            'activeModule'=>$module, 'eventCsrf'=>$csrf, 'currentUserId'=>(int)$user->getId(),
            'karaoke'=>$music['karaoke'], 'songRequests'=>$music['song_requests'], 'commentsByRequest'=>$music['comments_by_request'],
            'isInteractive'=>$administrator || $service->isInteractionOpen($space),
            'isMusicManager'=>$service->isMusicManager($spaceId, $user),
        ], $_GET['version'] ?? null, $musicNotices);
    }

    if ($space) $service->join($space, $user);
    $data = $space ? $service->dashboard($space) : [];
    $eventUrl = $space
        ? LocationUtils::pathFor($base.($orderId ? '?order_id='.$orderId : '?code='.rawurlencode((string)$space->access_code)))
        : LocationUtils::pathFor($base);
    $joinUrl = $space ? LocationUtils::pathFor('join-event?code='.rawurlencode((string)$space->access_code)) : null;
    $joinQr = $space && !$module ? (new QRCode())->render($joinUrl) : null;
    $stage = $karaokeControl ? (new KaraokeStageService())->ensure((int)$space->id) : null;
    $stageQrLink = (string)($stage->qr_url ?? '');
    $stageQrProblem = null;
    if ($stage) {
        try {
            $stageQrLink = KaraokeStageService::eventQrLink($stageQrLink, $joinUrl, (int)$space->id);
        } catch (RuntimeException $error) {
            $stageQrProblem = $error->getMessage();
        }
    }
    $version = $space
        ? ($karaokeControl ? $service->karaokeVersion((int)$space->id) : $service->stateVersion((int)$space->id, $includeMusicInPageVersion))
        : null;

    return TemplateResponse::render(__DIR__.'/index.twig', [
        'space'=>$space, 'eventUrl'=>$eventUrl, 'activeModule'=>$module, 'eventCsrf'=>$csrf,
        'karaoke'=>$data['karaoke']??[], 'songRequests'=>$data['song_requests']??[], 'photoFolders'=>$data['photo_folders']??[],
        'members'=>$data['members']??[], 'commentsByRequest'=>$data['comments_by_request']??[],
        'currentUserId'=>(int)$user->getId(), 'userLevel'=>(int)$user->getLevel(),
        'isClientOwner'=>$space && (int)$space->id_client === (int)$user->getId(),
        'isMusicManager'=>$space && $service->isMusicManager((int)$space->id,$user),
        'stateVersion'=>$version, 'stage'=>$stage,
        'playerError'=>isset($stage->player_error) ? KaraokeStageService::playerErrorMessage((int)$stage->player_error) : null,
        'stageUrl'=>$stage ? LocationUtils::pathFor('karaoke-stage?screen='.$stage->stage_token) : null,
        'stageQrLink'=>$stageQrLink, 'stageQrProblem'=>$stageQrProblem,
        'musicNotices'=>$musicNotices,
        'isInteractive'=>$space && ($service->isInteractionOpen($space) || (int)$user->getLevel() === 1),
        'guestAccessOpen'=>$space && $service->isInteractionOpen($space, guestAccess: true),
        'photoLimit'=>$space ? (int)($space->max_guest_photos??6) : 6,
        'myPhotoCount'=>count(array_filter($data['photos']??[],fn($photo)=>(int)$photo->id_user===(int)$user->getId())),
        'modules'=>$modules, 'joinUrl'=>$joinUrl, 'joinQr'=>$joinQr,
        'message'=>MessageUtil::getMessage(),
    ]);
});

$router->post(function () use ($service, $resolveSpace, $user, $orderId, $base, $csrf) {
    $action = (string)($_POST['action'] ?? 'join');
    $ajax = strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
        && ($_GET['module'] ?? '') === 'karaoke' && in_array($action,['karaoke_control','add_music'],true);
    if ($ajax) header('Content-Type: application/json; charset=utf-8');

    $token = $_POST['event_csrf'] ?? null;
    if (!is_string($token) || !hash_equals($csrf, $token)) {
        http_response_code(403);
        return $ajax ? json_encode(['success'=>false,'message'=>'Refresh the event page and try again.']) : 'Refresh the event page and try again.';
    }
    $space = $resolveSpace();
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
        if (in_array($action, ['karaoke_announcement','karaoke_control'], true) && ((int)$user->getLevel() !== 1 || $module !== 'karaoke')) {
            throw new RuntimeException('Open the karaoke control panel as an administrator.');
        }
        unset($_POST['tip_amount']);
        match ($action) {
            'join' => null,
            'add_music' => $service->addMusic($spaceId,$user,$_POST),
            'edit_own_karaoke' => $service->editOwnKaraoke($spaceId,$requestId,$user,$_POST),
            'delete_music' => $service->deleteMusic($spaceId,$requestId,$user),
            'update_music' => $service->updateMusic($spaceId,$requestId,$user,$_POST),
            'add_request_comment' => $service->addRequestComment($spaceId,$requestId,$user,$_POST),
            'set_member_role' => $service->setMemberRole($spaceId,(int)($_POST['member_id']??0),(string)($_POST['role']??''),$user),
            'save_guest_display_name' => $service->saveGuestDisplayName($spaceId,$user,$_POST['guest_display_name']??null),
            'karaoke_announcement' => (new KaraokeStageService())->saveAnnouncement(
                $spaceId,
                (string)($_POST['announcement']??''),
                KaraokeStageService::eventQrLink(
                    (string)($_POST['qr_url']??''),
                    LocationUtils::pathFor('join-event?code='.rawurlencode((string)$space->access_code)),
                    $spaceId
                )
            ),
            'karaoke_control' => (new KaraokeStageService())->control(
                $spaceId, $requestId, (string)($_POST['stage_command']??''), (string)($_POST['youtube_url']??''), $_POST['start_seconds']??null
            ),
            'add_photo' => $service->addPhoto($spaceId,$user,$_FILES['photo']??[],(string)($_POST['caption']??'')),
            'delete_photo' => $service->deletePhoto($spaceId,$photoId,$user,$clientOwner),
            'delete_all_photos' => $service->deleteAllPhotos($spaceId,$user,$clientOwner),
            default => throw new RuntimeException('That event action is unavailable.'),
        };
        if ($ajax) return json_encode(['success'=>true]);
        MessageUtil::setMessage('Event area updated.');
    } catch (Throwable $error) {
        if ($ajax) {
            http_response_code($error instanceof PDOException ? 500 : 422);
            $message = $error instanceof RuntimeException && !$error instanceof PDOException
                ? $error->getMessage() : 'The karaoke change could not be saved. Try again.';
            return json_encode(['success'=>false,'message'=>$message]);
        }
        MessageUtil::setMessage($error->getMessage(),'Event area','error');
    }
    LocationUtils::redirectInternal($target);
});

$router->run();
