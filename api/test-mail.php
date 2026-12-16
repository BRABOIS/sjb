<?php
ini_set('display_errors','0');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
 header('Content-Type: text/html; charset=utf-8');
 echo '<!doctype html><meta charset="utf-8"><title>Test SMTP SJB</title><form method="post"><button>Envoyer le message de test unique</button></form>';
 exit;
}
header('Content-Type: application/json; charset=utf-8');
$stage='config';
try {
 $c=require '/home/sjbneuilxg/salles-prive/config.php';
 foreach(['smtp_host','smtp_port','smtp_user','smtp_password','smtp_from','smtp_test_to'] as $k) if(empty($c[$k])) {echo json_encode(['ok'=>false,'stage'=>'config','missing'=>$k]);exit;}
 foreach(['smtp_from','smtp_test_to'] as $k) if(!filter_var($c[$k],FILTER_VALIDATE_EMAIL)||preg_match('/[\r\n]/',$c[$k])) {echo json_encode(['ok'=>false,'stage'=>'config','invalid'=>$k]);exit;}
 $stage='lock';
 $lock=@fopen('/home/sjbneuilxg/salles-prive/logs/smtp-test.lock','x');
 if(!$lock){echo json_encode(['ok'=>false,'stage'=>'already_attempted']);exit;}
 fclose($lock);
 $stage='connect';
 $s=stream_socket_client('ssl://'.$c['smtp_host'].':'.(int)$c['smtp_port'],$errno,$errstr,15,STREAM_CLIENT_CONNECT,stream_context_create(['ssl'=>['verify_peer'=>true,'verify_peer_name'=>true]]));
 if(!$s)throw new RuntimeException();
 stream_set_timeout($s,15);
 $read=function($expected)use($s){do{$line=fgets($s,2048);if($line===false)throw new RuntimeException();}while(isset($line[3])&&$line[3]==='-');if(!in_array((int)substr($line,0,3),(array)$expected,true))throw new RuntimeException();};
 $cmd=function($line,$expected)use($s,$read){if(fwrite($s,$line."\r\n")===false)throw new RuntimeException();$read($expected);};
 $read(220);
 $cmd('EHLO salles.sjbneuilly.fr',250);
 $stage='auth';
 $cmd('AUTH LOGIN',334);
 $cmd(base64_encode($c['smtp_user']),334);
 $cmd(base64_encode($c['smtp_password']),235);
 $stage='send';
 $cmd('MAIL FROM:<'.$c['smtp_from'].'>',250);
 $cmd('RCPT TO:<'.$c['smtp_test_to'].'>',[250,251]);
 $cmd('DATA',354);
 $msg='From: SJB - Reservation des salles <'.$c['smtp_from'].">\r\n".'To: <'.$c['smtp_test_to'].">\r\n".'Subject: SJB - Test SMTP OVH'."\r\n".'Date: '.date(DATE_RFC2822)."\r\n".'Message-ID: <'.bin2hex(random_bytes(16))."@sjbneuilly.fr>\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\nTest de messagerie SJB. Connexion SMTP authentifiee.\r\n.";
 $cmd($msg,250);
 fclose($s);
 echo json_encode(['ok'=>true,'status'=>'accepted']);
} catch(Throwable $e){http_response_code(503);echo json_encode(['ok'=>false,'stage'=>$stage]);}
