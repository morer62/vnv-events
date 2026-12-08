<?php

use App\Services\MochiPairingService;
use App\Services\MochiPlayEngine;
use App\Services\MochiPlaySite;

MochiPlaySite::requireSite();
header('Content-Type: application/json; charset=utf-8');
try {
    $service = new MochiPairingService();
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method === 'POST') {
        MochiPlaySite::requireCsrf($_POST['csrf'] ?? null);
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'profile') {
            $user = MochiPlaySite::requireAdmin();
            $id = $service->createProfile((int)$user->getOwner(), (string)($_POST['name'] ?? ''), (string)($_POST['language'] ?? 'es'));
            echo json_encode(['ok' => true, 'id' => $id]);
        } elseif ($action === 'start') {
            $user = MochiPlaySite::requireAdmin();
            $result = $service->openScreen((int)$user->getOwner(), (int)($_POST['profile_id'] ?? 0));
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
        $role = (string)($_GET['role'] ?? '');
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
    $locked = str_starts_with($message, 'PAIR_LOCK:');
    http_response_code($locked ? 429 : 400);
    echo json_encode(['ok' => false, 'error' => $locked ? 'Let\'s wait a little.' : $message, 'retry_after' => $locked ? (int)substr($message, 10) : 0]);
} catch (Throwable $e) {
    error_log('[Mochi pairing] ' . get_class($e) . ': ' . $e->getMessage());
    http_response_code(503);
    echo json_encode(['ok' => false, 'error' => 'Play is temporarily unavailable.']);
}
