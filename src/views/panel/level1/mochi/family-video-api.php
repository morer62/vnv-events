<?php
use App\Services\MochiPlaySite;

$action=$_GET['family_video'];
if ($action==='media' && $_SERVER['REQUEST_METHOD']==='GET') {
    try {
        if (isset($_GET['platform'])) $library->platformMedia($ownerId,(string)$_GET['id'],(int)($_GET['lang']??0));
        $library->media($ownerId,(string)$_GET['id'],(string)$_GET['part']);
    } catch (DomainException) {
        http_response_code(404);
        exit;
    }
}
header('Content-Type: application/json; charset=utf-8');
MochiPlaySite::requireCsrf($_SERVER['HTTP_X_MOCHI_CSRF']??null);
if ($_SERVER['REQUEST_METHOD']!=='POST') {
    http_response_code(405);
    exit;
}
try {
    $result=[];
    if ($action==='chunk') {
        $bytes=file_get_contents('php://input',false,null,0,4194305);
        $result['uploaded']=$library->chunk($ownerId,(string)$_GET['id'],(int)$_GET['offset'],$bytes);
    } elseif ($action==='save') {
        $photo=$_FILES['photo']??null;
        if ($photo && $photo['error']!==UPLOAD_ERR_NO_FILE && $photo['error']!==UPLOAD_ERR_OK) throw new DomainException('photo');
        $library->save($ownerId,(string)$_POST['id'],$_POST,$photo['tmp_name']??null);
    } else {
        $input=json_decode(file_get_contents('php://input',false,null,0,65536),true,16,JSON_THROW_ON_ERROR);
        if (!is_array($input)) throw new DomainException();
        $id=(string)($input['id']??'');
        if ($action==='toggle' && is_bool($input['enabled']??null)) {
            $library->toggle($ownerId,(int)$input['profile'],$id,$input['enabled']);
        } elseif ($action==='speech-language') {
            $library->setSpeechLanguages($ownerId,(int)$input['profile'],(string)($input['language']??''));
        } elseif (in_array($action,['suggest','suggestion'],true)) {
            $suggestions=new \App\Services\MochiVideoSuggestions((new \App\Repositories\Connection())->pdo());
            if ($action==='suggest') {
                $suggestions->request($ownerId,$id,(string)$input['language'],($input['consent']??false)===true);
            }
            $result=$suggestions->status($ownerId,$id);
        } elseif ($action==='save-list') {
            $library->saveList($ownerId,(int)$id,(string)$input['title'],$input['items']);
        } elseif ($action==='delete-list') {
            $library->deleteList($ownerId,(int)$id);
        } elseif ($action==='toggle-list' && is_bool($input['enabled']??null)) {
            $library->toggleList($ownerId,(int)$input['profile'],(int)$id,$input['enabled']);
        } elseif ($action==='pin' && is_bool($input['enabled']??null)) {
            $library->pin($ownerId,(int)$input['profile'],$id,$input['enabled']);
        } elseif ($action==='finish' && is_bool($input['enabled']??null)) {
            $library->finish($ownerId,(int)$input['profile'],$id,$input['enabled']);
        } elseif ($action==='begin') {
            $result['id']=$library->begin($ownerId,(string)$input['name'],(int)$input['bytes'],($input['permission']??false)===true);
        } elseif ($action==='status') {
            $row=$library->get($ownerId,$id);
            $result=['uploaded'=>(int)$row['uploaded'],'status'=>$row['status'],'bytes'=>(int)$row['bytes']];
        } elseif ($action==='delete') {
            $library->delete($ownerId,$id);
        } else {
            throw new DomainException();
        }
    }
    echo json_encode($result,JSON_THROW_ON_ERROR);
} catch (DomainException|JsonException $error) {
    http_response_code(422);
    echo json_encode(['error'=>$error->getMessage()]);
} catch (Throwable $error) {
    error_log('[Mochi videos] '.get_class($error));
    http_response_code(500);
    echo '{}';
}
