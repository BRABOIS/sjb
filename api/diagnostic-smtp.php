<?php
ini_set('display_errors','0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$out=['version'=>3];
try {
 $path='/home/sjbneuilxg/salles-prive/config.php';
 $out['readable']=is_readable($path);
 if(function_exists('opcache_invalidate')) @opcache_invalidate($path,true);
 $c=require $path;
 $out['array']=is_array($c);
 foreach(['smtp_host','smtp_port','smtp_user','smtp_password','smtp_from','smtp_test_to'] as $k) $out['keys'][$k]=!empty($c[$k]);
 $out['filter_var']=function_exists('filter_var');
 $out['preg_match']=function_exists('preg_match');
 $out['emails_valid']=function_exists('filter_var') && filter_var($c['smtp_from']??'',FILTER_VALIDATE_EMAIL)!==false && filter_var($c['smtp_test_to']??'',FILTER_VALIDATE_EMAIL)!==false;
} catch(Throwable $e){$out['error_type']=get_class($e);}
echo json_encode($out);
