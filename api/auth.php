<?php
try{
require __DIR__.'/auth-lib.php';
if($_SERVER['REQUEST_METHOD']==='GET')out(identity());
same_origin();
if($_SERVER['REQUEST_METHOD']!=='POST')out([],405);
$b=json_decode(file_get_contents('php://input'),true)?:[];$a=$b['action']??'';
if($a==='logout'){q('DELETE FROM auth_sessions WHERE token_hash=?',[hash('sha256',$_COOKIE['sjb_session']??'')]);cookie('sjb_session','',-3600);out(['ok'=>true]);}
if($a==='approve'){$t=$b['token']??'';if(!preg_match('/^[a-f0-9]{64}$/D',$t))out([],400);$s=q('UPDATE auth_requests SET approved=1 WHERE token_hash=? AND expires_at>NOW() AND approved=0 AND consumed=0',[hash('sha256',$t)]);out(['ok'=>$s->rowCount()===1]);}
if($a==='poll'){$id=$b['id']??'';$h=hash('sha256',$_COOKIE['sjb_pending']??'');$pdo->beginTransaction();$s=q('SELECT email,approved FROM auth_requests WHERE id=? AND browser_hash=? AND expires_at>NOW() AND consumed=0 FOR UPDATE',[$id,$h])->fetch(PDO::FETCH_ASSOC);if(!$s){$pdo->rollBack();out(['expired'=>true]);}if(!$s['approved']){$pdo->commit();out(['pending'=>true]);}q('UPDATE auth_requests SET consumed=1 WHERE id=?',[$id]);session_for($s['email'],true);$pdo->commit();cookie('sjb_pending','',-3600);out(['ok'=>true]);}
$email=strtolower(trim($b['email']??''));if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>254||preg_match('/[\r\n]/',$email))out(['error'=>'Email invalide'],400);
if($a==='access'){$level=role($email);if($level===0){session_for($email,false);out(['level'=>0]);}$a='start';}
if($a==='guest'){session_for($email,false);out(['ok'=>true]);}
if($a==='start'){if((int)q('SELECT COUNT(*) FROM auth_requests WHERE email=? AND created_at>DATE_SUB(NOW(),INTERVAL 15 MINUTE)',[$email])->fetchColumn()>=3 || (int)q('SELECT COUNT(*) FROM auth_requests WHERE created_at>DATE_SUB(NOW(),INTERVAL 1 MINUTE)')->fetchColumn()>=10)out(['error'=>'Réessayer plus tard'],429);$id=bin2hex(random_bytes(32));$t=bin2hex(random_bytes(32));$browser=bin2hex(random_bytes(32));q('INSERT INTO auth_requests(id,token_hash,email,browser_hash,expires_at) VALUES (?,?,?,?,DATE_ADD(NOW(),INTERVAL 15 MINUTE))',[$id,hash('sha256',$t),$email,hash('sha256',$browser)]);cookie('sjb_pending',$browser,900);if(role($email)>0)smtp_link($email,$t);out(['id'=>$id,'level'=>role($email)]);}
out([],400);
}catch(Throwable $e){http_response_code(503);header('Content-Type: application/json');echo '{"error":"Service indisponible"}';}
