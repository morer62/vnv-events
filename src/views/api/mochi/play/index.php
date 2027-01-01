<?php

use App\Services\MochiPairingService;
use App\Services\MochiPlayEngine;
use App\Services\MochiPlaySite;
use App\Services\MochiSoloService;

MochiPlaySite::requireSite();
header('Content-Type: application/json; charset=utf-8');
try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $action = (string)($_POST['action'] ?? '');
    $role = (string)($_GET['role'] ?? '');
    if ($method==='POST' && $action==='path') {
        MochiPlaySite::requireCsrf($_POST['csrf']??null);
        header('Cache-Control: private, no-store');
        $path=(new MochiSoloService())->path((string)($_COOKIE['mochi_local']??''),$_POST);
        echo json_encode(['ok'=>true,'path'=>$path],JSON_THROW_ON_ERROR);
        exit;
    }
    if ($method==='POST' && $action==='talk-practice') {
        MochiPlaySite::requireCsrf($_POST['csrf']??null);
        (new MochiSoloService())->practiceWord((string)($_COOKIE['mochi_local']??''),$_POST);
        echo json_encode(['ok'=>true]);
        exit;
    }
    if ($method==='POST' && $action==='pause-video') {
        MochiPlaySite::requireCsrf($_POST['csrf']??null);
        header('Cache-Control: private, no-store');
        $pause=(new MochiSoloService())->playPauseVideo((string)($_COOKIE['mochi_local']??''),(string)($_POST['pause_id']??''));
        echo json_encode(['ok'=>true,'pause'=>$pause],JSON_THROW_ON_ERROR);
        exit;
    }
    if ($method==='POST' && $action==='routine-auth') {
        MochiPlaySite::requireCsrf($_POST['csrf']??null);
        (new MochiSoloService())->confirmRoutine((string)($_COOKIE['mochi_local']??''),(string)($_POST['password']??''));
        echo json_encode(['ok'=>true]);
        exit;
    }
    if ($method==='POST' && $action==='workshop') {
        MochiPlaySite::requireCsrf($_POST['csrf']??null);
        $result=(new MochiSoloService())->workshop((string)($_COOKIE['mochi_local']??''),(string)($_POST['operation']??''),$_POST);
        header('Cache-Control: private, no-store');
        echo json_encode(['ok'=>true,'workshop'=>$result],JSON_THROW_ON_ERROR);
        exit;
    }
    if ($method==='POST' && in_array($action,['draw-read','draw-save'],true)) {
        MochiPlaySite::requireCsrf($_POST['csrf']??null);
        $drawing=(new MochiSoloService())->drawingData((string)($_COOKIE['mochi_local']??''),$action,$_POST);
        header('Cache-Control: private, no-store');
        echo json_encode(['ok'=>true,'drawing'=>$drawing],JSON_THROW_ON_ERROR);
        exit;
    }
    if (($method === 'GET' && $role === 'solo') || ($method === 'POST' && in_array($action,['solo_demo','solo_input','child_exit'],true))) {
        $solo = new MochiSoloService();
        $token = (string)($_COOKIE['mochi_local'] ?? '');
        if ($method === 'GET' && ($_GET['pause'] ?? '') === '1') {
            header('Cache-Control: private, no-store');
            echo json_encode(['ok'=>true,'pause'=>$solo->familyPause($token)], JSON_THROW_ON_ERROR);
            exit;
        }
        if ($method === 'POST') {
            MochiPlaySite::requireCsrf($_POST['csrf'] ?? null);
            if ($action==='child_exit') {
                if (empty($_SESSION['mochi_solo']) || $_SESSION['mochi_solo']['demo']) throw new DomainException('Session unavailable.');
                $solo->adultAction($token,(string)($_POST['password']??''));
                echo json_encode(['ok'=>true,'state'=>null],JSON_THROW_ON_ERROR);
                exit;
            }
            $state = $action === 'solo_demo'
                ? $solo->demo((string)($_POST['step'] ?? ''),(string)($_POST['language'] ?? 'es'))
                : $solo->input($token,(string)($_POST['key'] ?? ''),(int)($_POST['revision'] ?? -1),(string)($_POST['input_id'] ?? ''),(int)($_POST['percent']??0),(string)($_POST['label']??''),(string)($_POST['image']??''),(string)($_POST['sequence']??''),isset($_POST['at'])?(int)$_POST['at']:null,(string)($_POST['game']??''));
        } else {
            $state = $solo->state($token,($_GET['playing']??'')==='1',($_GET['touch']??'')==='1',
                isset($_GET['at'])?(int)$_GET['at']:null,($_GET['library']??'')==='1',(string)($_GET['routine']??''));
        }
        $result=['ok'=>true,'state'=>$state];
        if ($method==='GET' && isset($_SESSION['mochi_solo']['child_id']) && empty($_SESSION['mochi_solo']['demo'])) {
            $result['csrf']=MochiPlaySite::csrf();
        }
        echo json_encode($result,JSON_THROW_ON_ERROR);
        exit;
    }
    if (\App\Services\MochiFamilyService::enabled()) {
        http_response_code(404);
        echo json_encode(['ok'=>false, 'error'=>'Use the local play screen.']);
        exit;
    }
    $service = new MochiPairingService();
    if ($method === 'POST') {
        MochiPlaySite::requireCsrf($_POST['csrf'] ?? null);
        if ($action === 'profile') {
            $user = MochiPlaySite::requireAdmin();
            $id = $service->createProfile(MochiPlaySite::adultId($user), (string)($_POST['name'] ?? ''), (string)($_POST['language'] ?? 'es'));
            echo json_encode(['ok' => true, 'id' => $id]);
        } elseif ($action === 'start') {
            $user = MochiPlaySite::requireAdmin();
            $result = $service->openScreen(MochiPlaySite::adultId($user), (int)($_POST['profile_id'] ?? 0));
            MochiPlaySite::cookie('mochi_screen', $result['token']);
            echo json_encode(['ok' => true, 'state' => $result['state']]);
        } elseif ($action === 'press') {
            $state = (new MochiPlayEngine())->press((string)($_COOKIE['mochi_tablet'] ?? ''), (string)($_POST['key'] ?? ''), (string)($_POST['input_id'] ?? ''));
            echo json_encode(['ok' => true, 'state' => $state]);
        } elseif ($action === 'join') {
            $result = $service->join((string)($_POST['code'] ?? ''), (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
            MochiPlaySite::cookie('mochi_tablet', $result['token']);
            echo json_encode(['ok' => true, 'state' => (new MochiPlayEngine())->state($result['token'], 'tablet')]);
        } else {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Unknown action.']);
        }
    } elseif ($method === 'GET') {
        if ($role === 'screen') {
            MochiPlaySite::requireAdmin();
            $token = (string)($_COOKIE['mochi_screen'] ?? '');
            $state = $service->screenState($token);
            echo json_encode(['ok' => true, 'state' => $state['status'] === 'PAIRING' ? $state : (new MochiPlayEngine())->state($token, 'screen')]);
        } elseif ($role === 'tablet') {
            echo json_encode(['ok' => true, 'state' => (new MochiPlayEngine())->state((string)($_COOKIE['mochi_tablet'] ?? ''), 'tablet')]);
        } else {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Unknown role.']);
        }
    } else {
        header('Allow: GET, POST');
        http_response_code(405);
        echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
    }
} catch (DomainException $e) {
    $message = $e->getMessage();
    $locked = str_starts_with($message, 'PAIR_LOCK:') || $e->getCode()===429;
    http_response_code($locked ? 429 : 400);
    echo json_encode(['ok' => false, 'error' => $locked ? 'Let\'s wait a little.' : $message, 'retry_after' => $locked ? (int)substr($message, 10) : 0]);
} catch (Throwable $e) {
    error_log('[Mochi play] ' . get_class($e));
    http_response_code(503);
    echo json_encode(['ok' => false, 'error' => 'Play is temporarily unavailable.']);
}
