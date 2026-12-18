<?php
try{require __DIR__.'/auth-lib.php';$u=need(0);same_origin();if($_SERVER['REQUEST_METHOD']!=='POST')out(['error'=>'Méthode interdite'],405);
$b=json_decode(file_get_contents('php://input'),true);if(!is_array($b))out(['error'=>'Données invalides'],400);
function field($k,$max,$required=false){global $b;$v=trim((string)($b[$k]??''));if(strlen($v)>$max||($required&&$v===''))out(['error'=>'Champ invalide : '.$k],400);return $v;}
$nom=field('nom',150,true);$titre=field('titre',200,true);$org=field('organisme',200);$tel=field('telephone',40);$resp=field('responsable',150);$desc=field('description',10000);$besoins=field('besoins',10000);$type=field('type_evenement',100);$cat=field('categorie',3,true);
$n=filter_var($b['participants']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>65535]]);$sid=(int)($b['salle']??0);
if(!$n||!in_array($cat,['PAR','ASS','PRT','ENT','AUT'],true)||empty($b['engagement']))out(['error'=>'Participants, catégorie ou engagement invalide'],400);
if($sid&&!q('SELECT id FROM salles WHERE id=? AND active=1 AND reservable=1',[$sid])->fetchColumn())out(['error'=>'Salle invalide'],400);
$slots=$b['creneaux']??[];if(!is_array($slots)||count($slots)<1||count($slots)>52)out(['error'=>'Créneaux invalides'],400);
foreach($slots as &$s){foreach(['installation','debut','fin','remise_en_etat'] as $k){$v=$s[$k]??'';$dt=DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i',$v,new DateTimeZone('Europe/Paris'));if(!$dt||$dt->format('Y-m-d\\TH:i')!==$v)out(['error'=>'Horaire invalide'],400);$s[$k]=$dt->format('Y-m-d H:i:s');}if($s['installation']>$s['debut']||$s['debut']>=$s['fin']||$s['fin']>$s['remise_en_etat']||substr($s['installation'],0,10)<date('Y-m-d'))out(['error'=>'Ordre des horaires invalide'],400);}unset($s);
$pdo->beginTransaction();q('INSERT INTO demandeurs(nom,organisme,email,telephone,responsable,categorie) VALUES (?,?,?,?,?,?)',[$nom,$org,$u['email'],$tel,$resp,$cat]);$pid=$pdo->lastInsertId();$ref='RES-'.date('Y').'-'.strtoupper(bin2hex(random_bytes(6)));
q('INSERT INTO demandes(reference,demandeur_id,salle_souhaitee_id,titre,type_evenement,description,participants,besoins,engagement_at,conditions_version) VALUES (?,?,?,?,?,?,?,?,NOW(),?)',[$ref,$pid,$sid?:null,$titre,$type,$desc,$n,$besoins,'engagement-formulaire-v1']);$id=$pdo->lastInsertId();
foreach($slots as $s)q('INSERT INTO creneaux(demande_id,installation,debut,fin,remise_en_etat) VALUES (?,?,?,?,?)',[$id,$s['installation'],$s['debut'],$s['fin'],$s['remise_en_etat']]);
foreach(($b['equipements']??[]) as $eid=>$qty){$qty=filter_var($qty,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>10000]]);if($qty)q('INSERT INTO demandes_equipements VALUES (?,?,?)',[$id,(int)$eid,$qty]);}
q('INSERT INTO historique(demande_id,action) VALUES (?,?)',[$id,'creation']);$pdo->commit();out(['reference'=>$ref],201);
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();out(['error'=>'Enregistrement impossible'],503);}
