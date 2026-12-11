<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/app.php';
start_app_session();
require_once __DIR__ . '/../../config/db.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(['error'=>'Method not allowed'],405);
verify_csrf();
$body=request_body();
$name=trim((string)($body['name']??''));
$url=trim((string)($body['url']??''));
$apiKey=trim((string)($body['apiKey']??''));
if($name===''||mb_strlen($name)>50||!filter_var($url,FILTER_VALIDATE_URL)) json_response(['error'=>'Enter a platform name and valid URL.'],400);
$parts=parse_url($url);
if(!in_array(strtolower((string)($parts['scheme']??'')),['http','https'],true)) json_response(['error'=>'Only HTTP or HTTPS endpoints are supported.'],400);
$apiKeyLength=strlen($apiKey);
if($apiKey!==''&&($apiKeyLength<16||$apiKeyLength>400)) json_response(['error'=>'API keys must contain 16 to 400 characters.'],400);
try{
    $pdo=db();
    $status=$apiKey===''?'Inactive':'Active';
    $storedKey=$apiKey===''?null:password_hash($apiKey,PASSWORD_DEFAULT);
    $q=$pdo->prepare('INSERT INTO apiconfiguration(userID,platformName,webhookURL,apiKey,status) VALUES(?,?,?,?,?)');
    $q->execute([(int)$_SESSION['user_id'],$name,$url,$storedKey,$status]);
    json_response([
        'success'=>true,
        'id'=>(int)$pdo->lastInsertId(),
        'message'=>$apiKey===''?'Channel saved. Add its API key from Credentials to activate it.':'Channel and API key saved.'
    ]);
}catch(Throwable $e){error_log('Endpoint create failed: '.$e->getMessage());json_response(['error'=>'Could not save the channel.'],500);}
