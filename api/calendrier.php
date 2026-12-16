<?php
ini_set('display_errors','0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
try {
    $c = require '/home/sjbneuilxg/salles-prive/config.php';
    $pdo = new PDO('mysql:host='.$c['db_host'].';port='.$c['db_port'].';dbname='.$c['db_name'].';charset=utf8mb4', $c['db_user'], $c['db_password'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES=>false]);
    $rows = $pdo->query("SELECT id, date, salle_source AS salle, TIME_FORMAT(debut,'%H:%i') AS debut, TIME_FORMAT(fin,'%H:%i') AS fin, statut, controle FROM occupations ORDER BY date,debut,id")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$row) { $row['controle'] = (bool)$row['controle']; $row['activite'] = null; $row['groupe'] = null; }
    unset($row);
    echo json_encode(['version'=>'MySQL OVH','reservations'=>$rows], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
    http_response_code(503);
    echo json_encode(['error'=>'Planning temporairement indisponible']);
}
