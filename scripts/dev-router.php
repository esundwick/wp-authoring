<?php
// Development only: never serve private files through PHP's built-in server.
// Fatal REST errors must not expose provider credentials in stack arguments.
ini_set('zend.exception_ignore_args', '1');
// Allow the 45-second AI request plus WordPress startup/error handling locally.
ini_set('max_execution_time', '60');
$root=realpath(dirname(__DIR__));
$path=rawurldecode(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH) ?: '/');
$deny=preg_match('~(?:^|/)(?:\.[^/]*|wp-config[^/]*|database|scripts|tests|docs|node_modules)(?:/|$)|\x00|\\\\~i',$path);
$file=realpath($root.$path);
if($deny || ($file && !str_starts_with($file,$root.'/') && $file!==$root)){
 http_response_code(403);echo 'Forbidden';return true;
}
if($file && is_file($file)){
 $ext=strtolower(pathinfo($file,PATHINFO_EXTENSION));
 if($ext==='php'){
  if(str_starts_with($file,$root.'/wp-content/')||str_starts_with($file,$root.'/wp-includes/')){http_response_code(403);echo 'Forbidden';return true;}
  require $file;return true;
 }
 if(in_array($ext,['css','js','jpg','jpeg','png','gif','webp','avif','ico','svg','woff','woff2','ttf','eot','mp4','mp3','pdf'],true))return false;
 http_response_code(403);echo 'Forbidden';return true;
}
if(is_dir($root.$path)&&is_file($root.rtrim($path,'/').'/index.php')){
 if(!str_ends_with($path,'/')){header('Location: '.$path.'/');return true;}
 require $root.rtrim($path,'/').'/index.php';return true;
}
require $root.'/index.php';
