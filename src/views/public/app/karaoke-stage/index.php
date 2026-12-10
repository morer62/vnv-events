<?php

use App\Services\KaraokeStageService;
use App\Utils\LocationUtils;
use App\Utils\Router;
use App\Utils\TemplateResponse;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

header('Cache-Control: private, no-store');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: strict-origin');
header('X-Frame-Options: DENY');

$service = new KaraokeStageService();
$token = $_GET['screen'] ?? '';
$stage = is_string($token) ? $service->getForDisplay($token) : null;
if (!$stage) {
    http_response_code(404);
    echo 'This karaoke screen is unavailable.';
    return;
}

$router = new Router();
$screenUrl = LocationUtils::pathFor('karaoke-stage?screen='.$token);
$guestUrl = LocationUtils::pathFor('join-event?code='.rawurlencode((string)$stage->guest_event_code));
try {
    $qrLink = KaraokeStageService::eventQrLink((string)$stage->qr_url, $guestUrl, (int)$stage->id_space);
} catch (RuntimeException $error) {
    $qrLink = '';
}
$router->get(function () use ($stage, $screenUrl, $token, $qrLink) {
    $format = $_GET['format'] ?? '';
    if ($format === 'state') {
        header('Content-Type: application/json; charset=utf-8');
        $activeUrl = (string)$stage->active_youtube_url;
        echo json_encode([
            'revision'=>(int)$stage->revision,
            'playback'=>$stage->playback,
            'videoId'=>$stage->video_id,
            'startSeconds'=>$stage->video_id && KaraokeStageService::videoId($activeUrl) === $stage->video_id
                ? KaraokeStageService::videoStartSeconds($activeUrl) : 0,
            'playerError'=>$stage->player_error === null ? null : (int)$stage->player_error,
            'song'=>$stage->song_title,
            'message'=>$stage->announcement,
            'qr'=>$qrLink ? $screenUrl.'&format=qr&v='.substr(hash('sha256',$qrLink),0,12) : null,
        ]);
        return;
    }

    if ($format === 'qr') {
        if (!$qrLink) {
            http_response_code(404);
            return;
        }
        header('Content-Type: image/svg+xml; charset=utf-8');
        echo (new QRCode(new QROptions(['outputBase64'=>false])))->render($qrLink);
        return;
    }

    $csrf = $_SESSION['karaoke_display_csrf'][$token] ??= bin2hex(random_bytes(32));
    return TemplateResponse::render(__DIR__.'/index.twig', ['screenUrl'=>$screenUrl,'csrf'=>$csrf]);
});

$router->post(function () use ($service,$stage,$token) {
    $csrf = $_POST['csrf'] ?? null;
    $sessionToken = $_SESSION['karaoke_display_csrf'][$token] ?? null;
    $state = $_POST['playback'] ?? null;
    if (!is_string($csrf) || !is_string($sessionToken) || !hash_equals($sessionToken,$csrf)
        || !in_array($state,['ended','unavailable','playing'],true)) {
        http_response_code(403);
        return;
    }
    $spaceId = (int)$stage->id_space;
    $revision = (int)($_POST['revision']??-1);
    if ($state === 'ended') {
        $service->reportPlaybackEnd($spaceId,$revision);
    } else {
        $code = $state === 'playing' ? null : max(0,min(65535,(int)($_POST['error_code']??0)));
        $service->reportPlayerError($spaceId,$revision,$code);
    }
    http_response_code(204);
});
$router->run();
