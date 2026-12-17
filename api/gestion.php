<?php
try{require __DIR__.'/auth-lib.php';
if(($_GET['view']??'')==='history'){need(2);out(q('SELECT h.created_at,h.action,h.details,d.reference,u.email FROM historique h JOIN demandes d ON d.id=h.demande_id LEFT JOIN utilisateurs u ON u.id=h.utilisateur_id ORDER BY h.id DESC LIMIT 200')->fetchAll(PDO::FETCH_ASSOC));}
$me=need(3);
if($_SERVER['REQUEST_METHOD']==='GET')out(['users'=>q('SELECT u.id,u.email,u.role,u.actif,(SELECT GROUP_CONCAT(groupe_code) FROM utilisateurs_groupes WHERE utilisateur_id=u.id) AS groupes FROM utilisateurs u ORDER BY email')->fetchAll(PDO::FETCH_ASSOC),'groups'=>q('SELECT code FROM groupes ORDER BY code')->fetchAll(PDO::FETCH_COLUMN),'level'=>$me['level']]);
same_origin();if($_SERVER['REQUEST_METHOD']!=='POST')out([],405);
$b=json_decode(file_get_contents('php://input'),true)?:[];$email=strtolower(trim($b['email']??''));$r=$b['role']??'';$levels=['member'=>1,'supervisor'=>2,'manager'=>3,'admin'=>4];if(!filter_var($email,FILTER_VALIDATE_EMAIL)||!isset($levels[$r])||$email===$me['email']||$email===strtolower($c['admin']??''))out(['error'=>'Modification interdite'],403);
$pdo->beginTransaction();$old=q('SELECT id,role FROM utilisateurs WHERE email=? FOR UPDATE',[$email])->fetch(PDO::FETCH_ASSOC);
if($me['level']===3&&($levels[$r]>=3||($old&&($levels[$old['role']]??4)>=3))){$pdo->rollBack();out(['error'=>'Droits insuffisants'],403);}
q('INSERT INTO utilisateurs(email,role,actif) VALUES (?,?,?) ON DUPLICATE KEY UPDATE role=VALUES(role),actif=VALUES(actif)',[$email,$r,!empty($b['active'])?1:0]);$id=q('SELECT id FROM utilisateurs WHERE email=?',[$email])->fetchColumn();q('DELETE FROM utilisateurs_groupes WHERE utilisateur_id=?',[$id]);foreach(array_unique($b['groups']??[]) as $g)q('INSERT INTO utilisateurs_groupes VALUES (?,?)',[$id,$g]);q('DELETE FROM auth_sessions WHERE email=?',[$email]);q('DELETE FROM auth_requests WHERE email=?',[$email]);q('INSERT INTO journal_connexions(email,action) VALUES (?,?)',[$me['email'],'gestion_utilisateur']);$pdo->commit();out(['ok'=>true]);
}catch(Throwable $e){http_response_code(503);header('Content-Type: application/json');echo '{"error":"Service indisponible"}';}
