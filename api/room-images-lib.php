<?php
// Only public catalogue images, never arbitrary private files.
function room_images($slug){
 if(!is_string($slug)||!preg_match('/^[a-z0-9-]+$/D',$slug))return [];
 $base=realpath('/home/sjbneuilxg/salles-prive/images/salles');
 if(!$base)return [];
 $dir=realpath($base.'/'.$slug);
 if(!$dir||dirname($dir)!==$base||!is_dir($dir))return [];
 $files=[];
 foreach(scandir($dir)?:[] as $name){
  if(!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9._ -]*\.(png|jpe?g|webp)$/iD',$name))continue;
  $p=$dir.'/'.$name;
  if(is_link($p)||!is_file($p)||!is_readable($p))continue;
  $files[$name]=$p;
 }
 uksort($files,'strnatcasecmp');return $files;
}
