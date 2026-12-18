<?php
try { require __DIR__.'/auth-lib.php'; require __DIR__.'/room-images-lib.php';
$r=q('SELECT id,nom,slug,capacite,description,batiment,etage,surface_m2,accessible_pmr,couleur FROM salles WHERE active=1 AND reservable=1 ORDER BY ordre_affichage')->fetchAll(PDO::FETCH_ASSOC);
foreach($r as &$s){$s['photos']=q('SELECT chemin,legende FROM salles_photos WHERE salle_id=? ORDER BY principale DESC,ordre_affichage',[$s['id']])->fetchAll(PDO::FETCH_ASSOC);$local=[];foreach(room_images($s['slug']) as $name=>$file){$local[]=['chemin'=>'/api/room-image.php?salle='.rawurlencode($s['slug']).'&photo='.rawurlencode($name),'legende'=>$s['nom']];}if($local)$s['photos']=$local;$s['equipements']=q('SELECT e.nom,se.quantite FROM salles_equipements se JOIN equipements e ON e.id=se.equipement_id WHERE se.salle_id=?',[$s['id']])->fetchAll(PDO::FETCH_ASSOC);}unset($s);
out(['salles'=>$r,'equipements'=>q('SELECT id,nom FROM equipements ORDER BY id')->fetchAll(PDO::FETCH_ASSOC)]);
}catch(Throwable $e){out(['error'=>'Catalogue indisponible'],503);}
