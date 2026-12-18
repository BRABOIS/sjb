<?php
try{require __DIR__.'/auth-lib.php';$u=need(2);
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);if(!$id)out(['demande'=>null]);
$d=q('SELECT d.*,p.nom,p.email,p.telephone,p.organisme,p.responsable,p.categorie FROM demandes d JOIN demandeurs p ON p.id=d.demandeur_id WHERE d.id=?',[$id])->fetch(PDO::FETCH_ASSOC);
if(!$d)out(['demande'=>null],404);
unset($d['suivi_token_hash']);
out(['demande'=>$d,'creneaux'=>q('SELECT c.*,s.nom AS salle FROM creneaux c LEFT JOIN salles s ON s.id=c.salle_attribuee_id WHERE demande_id=? ORDER BY debut',[$id])->fetchAll(PDO::FETCH_ASSOC),'equipements'=>q('SELECT e.nom,de.quantite FROM demandes_equipements de JOIN equipements e ON e.id=de.equipement_id WHERE demande_id=?',[$id])->fetchAll(PDO::FETCH_ASSOC),'historique'=>q('SELECT action,details,created_at FROM historique WHERE demande_id=? ORDER BY id DESC',[$id])->fetchAll(PDO::FETCH_ASSOC)]);
}catch(Throwable $e){out(['error'=>'Fiche indisponible'],503);}
