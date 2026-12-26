<?php
declare(strict_types=1);
$preview=require dirname(__DIR__,2).'/carelogic-private/preview/bootstrap.php';
if(($_SERVER['REQUEST_METHOD']??'')==='POST'){
    $preview->login(is_string($_POST['password']??null)?$_POST['password']:'',is_string($_POST['csrf']??null)?$_POST['csrf']:'');
    header('Location: /controlled-preview/careers/',true,303);exit;
}
if(($_SERVER['REQUEST_METHOD']??'')!=='GET'&&($_SERVER['REQUEST_METHOD']??'')!=='HEAD')throw new CareLogic\InputError('Unsupported method.',405);
try{$preview->requireAuthenticated();}catch(CareLogic\InputError $e){
    if($e->status!==401)throw $e;
    $path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
    if(!in_array($path,['/controlled-preview/','/controlled-preview/careers/'],true))throw $e;
    $csrf=htmlspecialchars($preview->csrf(),ENT_QUOTES,'UTF-8');header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>CareLogic controlled preview</title><body style="font:18px system-ui;color:#071D49;max-width:520px;margin:10vh auto;padding:24px"><h1>Controlled application test</h1><p>Synthetic applicants only. Enter the single-use password from your private Cron log.</p><form method="post" action="/controlled-preview/"><input type="hidden" name="csrf" value="'.$csrf.'"><label>Preview password <input type="password" name="password" required maxlength="100" autocomplete="off"></label><button type="submit">Sign in</button></form></body></html>';exit;
}
$uri=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);$relative=rawurldecode(substr($uri,strlen('/controlled-preview/')));
if($relative===''||$relative==='router.php'){header('Location: /controlled-preview/careers/',true,302);exit;}
if(str_contains($relative,'..')||str_contains($relative,'\\')||str_contains($relative,"\0"))throw new CareLogic\InputError('Not found.',404);
$root=realpath(dirname(__DIR__,2).'/carelogic-private/preview-site');$file=$root?realpath($root.'/'.$relative):false;
if($file&&is_dir($file))$file=realpath($file.'/index.html');
if(!$root||!$file||!is_file($file)||!str_starts_with($file,$root.DIRECTORY_SEPARATOR))throw new CareLogic\InputError('Not found.',404);
$types=['html'=>'text/html; charset=utf-8','js'=>'text/javascript','css'=>'text/css','woff2'=>'font/woff2','woff'=>'font/woff','png'=>'image/png','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','svg'=>'image/svg+xml','ico'=>'image/x-icon','txt'=>'text/plain','mp4'=>'video/mp4'];$ext=strtolower(pathinfo($file,PATHINFO_EXTENSION));
if(!isset($types[$ext]))throw new CareLogic\InputError('Not found.',404);
header('Content-Type: '.$types[$ext]);if($_SERVER['REQUEST_METHOD']!=='HEAD')readfile($file);
