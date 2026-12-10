<?php

use App\Services\EventExecutionService;
use App\Utils\EventMusicQueueResponse;
use App\Utils\LocationUtils;
use App\Utils\MessageUtil;
use App\Utils\Router;
use App\Utils\TemplateResponse;

header('Cache-Control: private, no-store');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');

$router = new Router();
$csrf = $_SESSION['event_execution_csrf'] ??= bin2hex(random_bytes(32));
$eventId = (int)($_GET['event'] ?? 0);
$service = new EventExecutionService();

$join = static function (string $code) use ($service): void {
    $space = $service->findGuestEvent(trim($code));
    if (!$space) {
        MessageUtil::setMessage('Check the code with your host. Guest access opens the day before the event.', 'Event access', 'error');
        LocationUtils::redirectInternal('join-event');
    }

    $id = (int)$space->id;
    $previous = $_SESSION['event_guest_access'][$id] ?? [];
    $_SESSION['event_guest_access'][$id] = [
        'key' => $previous['key'] ?? hash('sha256', random_bytes(32)),
        'code' => (string)$space->access_code,
    ];
    LocationUtils::redirectInternal('join-event?event='.$id);
};

$resolve = static function () use ($service, $eventId): array {
    $grant = $_SESSION['event_guest_access'][$eventId] ?? null;
    $space = $grant ? $service->findByCode($grant['code']) : null;
    if (!$space || (int)$space->id !== $eventId || !$service->isInteractionOpen($space, guestAccess: true)) {
        return [null, null];
    }
    return [$space, $grant['key']];
};

$router->get(function () use ($join, $resolve, $service, $eventId, $csrf) {
    if (isset($_GET['code'])) $join(is_string($_GET['code']) ? $_GET['code'] : '');
    [$space, $key] = $resolve();
    if (($_GET['format'] ?? '') === 'queue') {
        if (!$space) {
            http_response_code(404);
            return 'The music queue is unavailable.';
        }
        $module = EventExecutionService::visibleModule($_GET['module'] ?? '', $service->modules($space, guestAccess: true));
        $requestType = EventExecutionService::musicRequestType($module);
        if ($requestType === null) {
            http_response_code(404);
            return 'The music queue is unavailable.';
        }
        $music = $service->musicQueue($eventId, $requestType, $key);
        return EventMusicQueueResponse::render(dirname(__DIR__, 3).'/panel/shared/event-execution/music-request-list.twig', [
            'activeModule'=>$module, 'eventCsrf'=>$csrf, 'guestView'=>true, 'isInteractive'=>true,
            'karaoke'=>$music['karaoke'], 'songRequests'=>$music['song_requests'],
        ], $_GET['version'] ?? '');
    }
    $version = $space ? hash('sha256', $service->stateVersion($eventId)."\0".($space->guest_display_name ?? $space->event_name ?? '')) : null;
    if (($_GET['format'] ?? '') === 'state') {
        header('Content-Type: application/json; charset=utf-8');
        if (!$space) http_response_code(404);
        echo json_encode($space
            ? ['success'=>true, 'version'=>$version]
            : ['success'=>false]);
        exit;
    }
    if (!$space) {
        if ($eventId) MessageUtil::setMessage('This event is unavailable. Enter your event code again.', 'Event access', 'error');
        return TemplateResponse::render(__DIR__.'/index.twig', ['message'=>MessageUtil::getMessage(), 'eventCsrf'=>$csrf]);
    }

    $modules = $service->modules($space, guestAccess: true);
    $module = EventExecutionService::visibleModule($_GET['module'] ?? '', $modules);
    $data = $module ? $service->guestDashboard($space, $key) : [];
    return TemplateResponse::render(dirname(__DIR__, 3).DIRECTORY_SEPARATOR.'panel/shared/event-execution/index.twig', [
        'space'=>$space, 'guestView'=>true, 'isInteractive'=>true,
        'modules'=>$modules, 'activeModule'=>$module, 'eventCsrf'=>$csrf,
        'eventUrl'=>LocationUtils::pathFor('join-event?event='.$eventId),
        'karaoke'=>$data['karaoke']??[], 'songRequests'=>$data['song_requests']??[],
        'photoFolders'=>$data['photo_folders']??[], 'myPhotoCount'=>count($data['photos']??[]),
        'photoLimit'=>(int)$space->max_guest_photos, 'stateVersion'=>$version,
        'message'=>MessageUtil::getMessage(),
    ]);
});

$router->post(function () use ($join, $resolve, $service, $eventId, $csrf) {
    $token = $_POST['event_csrf'] ?? null;
    if (!is_string($token) || !hash_equals($csrf, $token)) {
        http_response_code(403);
        return 'Refresh the event page and try again.';
    }

    $action = (string)($_POST['action'] ?? 'join');
    if ($action === 'join') $join(is_string($_POST['code'] ?? null) ? $_POST['code'] : '');

    [$space, $key] = $resolve();
    if (!$space) LocationUtils::redirectInternal('join-event');
    $modules = $service->modules($space, guestAccess: true);
    $module = EventExecutionService::visibleModule($_GET['module'] ?? '', $modules);
    $target = 'join-event?event='.$eventId.($module ? '&module='.$module : '');
    try {
        switch ($action) {
            case 'add_music':
                $type = EventExecutionService::musicRequestType($module);
                if (!$type) throw new RuntimeException('Open the music module to submit a song.');
                $service->addMusic($eventId, null, ['request_type'=>$type] + $_POST, $key);
                break;
            case 'delete_music':
                if (!in_array($module, ['karaoke','dj-requests'], true)) throw new RuntimeException('Open the music module to remove a request.');
                $service->deleteMusic($eventId, (int)($_POST['request_id']??0), null, $key);
                break;
            case 'edit_own_karaoke':
                if ($module !== 'karaoke') throw new RuntimeException('Open Karaoke to edit a request.');
                $service->editOwnKaraoke($eventId, (int)($_POST['request_id']??0), null, $_POST, $key);
                break;
            case 'add_photo':
                if ($module !== 'photos') throw new RuntimeException('Open Photos to upload an image.');
                $service->addPhoto($eventId, null, $_FILES['photo']??[], (string)($_POST['caption']??''), $key);
                break;
            case 'delete_photo':
                if ($module !== 'photos') throw new RuntimeException('Open Photos to remove an image.');
                $service->deletePhoto($eventId, (int)($_POST['photo_id']??0), null, false, $key);
                break;
            default:
                throw new RuntimeException('That action is unavailable to guests.');
        }
        MessageUtil::setMessage('Event area updated.');
    } catch (RuntimeException $error) {
        if ($error instanceof PDOException) {
            error_log('Guest event update failed. '.$error->getCode());
            MessageUtil::setMessage('The change could not be saved. Please try again.', 'Event area', 'error');
        } else {
            MessageUtil::setMessage($error->getMessage(), 'Event area', 'error');
        }
    } catch (Throwable $error) {
        error_log('Guest event upload or update failed. '.get_class($error));
        MessageUtil::setMessage('The change could not be saved. Please try again.', 'Event area', 'error');
    }
    LocationUtils::redirectInternal($target);
});

$router->run();
