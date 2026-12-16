<?php
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
try {
    $path = '/home/sjbneuilxg/salles-prive/config.php';
    if (!is_readable($path)) { throw new RuntimeException('config'); }
    $c = require $path;
    $pdo = new PDO('mysql:host='.$c['db_host'].';port='.$c['db_port'].';dbname='.$c['db_name'].';charset=utf8mb4', $c['db_user'], $c['db_password'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES=>false]);
    $counts = [];
    foreach (['occupations','salles','groupes'] as $table) {
        $counts[$table] = (int)$pdo->query('SELECT COUNT(*) FROM '.$table)->fetchColumn();
    }
    echo json_encode(['ok'=>true,'counts'=>$counts]);
} catch (Throwable $e) {
    http_response_code(503);
    echo json_encode(['ok'=>false,'stage'=>isset($pdo)?'query':(isset($c)?'database':'config')]);
}
