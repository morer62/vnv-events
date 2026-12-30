<?php
use App\Services\MochiPlaySite;

header('Content-Type: application/json; charset=utf-8');
MochiPlaySite::requireCsrf($_SERVER['HTTP_X_MOCHI_CSRF']??null);
if ($_SERVER['REQUEST_METHOD']!=='POST') {
    http_response_code(405);
    exit;
}
try {
    $action=$_GET['family_video'];
    $input=json_decode(file_get_contents('php://input',false,null,0,65536),true,16,JSON_THROW_ON_ERROR);
    if (!is_array($input)) throw new DomainException();
    if ($action==='toggle' && is_bool($input['enabled']??null)) {
        $library->toggle($ownerId,(int)$input['profile'],(string)$input['id'],$input['enabled']);
    } else {
        throw new DomainException();
    }
    echo '{}';
} catch (DomainException|JsonException $error) {
    http_response_code(422);
    echo '{}';
} catch (Throwable $error) {
    error_log('[Mochi videos] '.get_class($error));
    http_response_code(500);
    echo '{}';
}
