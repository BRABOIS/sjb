<?php
try{require __DIR__.'/auth-lib.php';$u=need(0);
$groups=$u['level']===1?q('SELECT ug.groupe_code FROM utilisateurs_groupes ug JOIN utilisateurs u ON u.id=ug.utilisateur_id WHERE u.email=?',[$u['email']])->fetchAll(PDO::FETCH_COLUMN):[];
$rows=q("SELECT id,date,salle_source AS salle,TIME_FORMAT(debut,'%H:%i') AS debut,TIME_FORMAT(fin,'%H:%i') AS fin,statut,controle,activite,groupe_code AS groupe,(SELECT demande_id FROM creneaux WHERE creneaux.id=occupations.creneau_id) AS demande_id FROM occupations ORDER BY date,debut,id")->fetchAll(PDO::FETCH_ASSOC);
foreach($rows as &$row){if($u['level']<2)unset($row['demande_id']);$row['controle']=(bool)$row['controle'];if($u['level']<2&&!in_array($row['groupe'],$groups,true)){$row['activite']=null;$row['groupe']=null;}}unset($row);out(['version'=>'MySQL OVH','reservations'=>$rows]);
}catch(Throwable $e){http_response_code(503);header('Content-Type: application/json');echo '{"error":"Planning temporairement indisponible"}';}
