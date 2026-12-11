<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/app.php';
start_app_session();
require_once __DIR__ . '/../../config/db.php';
require_auth();
if($_SERVER['REQUEST_METHOD']!=='POST')json_response(['error'=>'Method not allowed'],405);
verify_csrf();
$body=request_body();$isbn=trim((string)($body['ISBN']??$body['sku_id']??''));$type=trim((string)($body['type']??''));$qty=filter_var($body['qty']??null,FILTER_VALIDATE_INT);$note=trim((string)($body['note']??''));
if($isbn===''||!in_array($type,['in','out','correction'],true)||$qty===false||$qty<0||($type!=='correction'&&$qty<1)||$note==='')json_response(['error'=>'Invalid ISBN, adjustment type, quantity, or note.'],400);
try{
    $pdo=db();$pdo->beginTransaction();
    $q=$pdo->prepare('SELECT stockQuantity FROM book WHERE ISBN=? AND isActive=1 FOR UPDATE');$q->execute([$isbn]);$row=$q->fetch();
    if(!$row){$pdo->rollBack();json_response(['error'=>'Book ISBN not found.'],404);}
    $before=(int)$row['stockQuantity'];
    $after=match($type){'in'=>$before+$qty,'out'=>$before-$qty,'correction'=>$qty};
    if($after<0){$pdo->rollBack();json_response(['error'=>'Stock out quantity exceeds the current database balance.'],409);}
    $delta=$after-$before;
    $q=$pdo->prepare('UPDATE book SET stockQuantity=?,updatedAt=NOW() WHERE ISBN=?');$q->execute([$after,$isbn]);
    $q=$pdo->prepare('INSERT INTO stockmovements(ISBN,type,quantity,note,operator) VALUES(?,?,?,?,?)');$q->execute([$isbn,$type,$delta,$note,substr((string)($_SESSION['user_name']??'Staff'),0,100)]);
    $pdo->commit();json_response(['success'=>true,'previous_stock'=>$before,'stock'=>$after,'delta'=>$delta]);
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();error_log('Stock adjustment failed: '.$e->getMessage());json_response(['error'=>'Stock adjustment could not be saved.'],500);}
