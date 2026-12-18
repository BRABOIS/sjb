<?php
require __DIR__.'/room-images-lib.php';
require __DIR__.'/auth-lib.php';
$slug=$_GET['salle']??'';$name=$_GET['photo']??'';
if(!is_string($slug)||!is_string($name)||!q('SELECT id FROM salles WHERE slug=? AND active=1 AND reservable=1',[$slug])->fetchColumn()){http_response_code(404);exit;}
$files=room_images($slug);if(!isset($files[$name])){http_response_code(404);exit;}
$p=$files[$name];$info=@getimagesize($p);$mime=$info['mime']??'';
if(!in_array($mime,['image/png','image/jpeg','image/webp'],true)){http_response_code(404);exit;}
header('Content-Type: '.$mime);header('Content-Length: '.filesize($p));header('Cache-Control: public, max-age=300');readfile($p);
