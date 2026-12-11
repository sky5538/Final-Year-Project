<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/app.php';
start_app_session();
require_once __DIR__ . '/../../config/db.php';
require_admin();
if($_SERVER['REQUEST_METHOD']!=='POST')json_response(['error'=>'Method not allowed'],405);
verify_csrf();
$body=request_body();$channel=trim((string)($body['channel']??''));$token=trim((string)($body['token']??''));
if($channel===''||$token===''||strlen($token)<16||strlen($token)>400)json_response(['error'=>'Enter a valid channel and an API key of at least 16 characters.'],400);
try{
    $pdo=db();$q=$pdo->prepare("UPDATE apiconfiguration SET apiKey=?,status='Active' WHERE LOWER(platformName)=LOWER(?)");$q->execute([password_hash($token,PASSWORD_DEFAULT),$channel]);
    if($q->rowCount()===0){$ins=$pdo->prepare("INSERT INTO apiconfiguration(userID,platformName,apiKey,status) VALUES(?,?,?,'Active')");$ins->execute([(int)$_SESSION['user_id'],$channel,password_hash($token,PASSWORD_DEFAULT)]);}
    json_response(['success'=>true]);
}catch(Throwable $e){error_log('Credential save failed: '.$e->getMessage());json_response(['error'=>'Credential could not be saved.'],500);}
