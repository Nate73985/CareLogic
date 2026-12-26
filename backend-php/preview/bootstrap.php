<?php
declare(strict_types=1);
ini_set('display_errors','0');ini_set('log_errors','0');ini_set('zend.exception_ignore_args','1');
header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');header('Referrer-Policy: no-referrer');header('X-Robots-Tag: noindex, nofollow, noarchive');
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' https://images.unsplash.com data:; font-src 'self'; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'; object-src 'none'");
set_exception_handler(static function(Throwable $e){http_response_code($e instanceof CareLogic\InputError?$e->status:503);header('Content-Type: application/json');echo json_encode(['message'=>$e instanceof CareLogic\InputError?$e->getMessage():'The controlled preview is unavailable.']);});
register_shutdown_function(static function(){foreach($_FILES as $f){$p=$f['tmp_name']??null;if(is_string($p)&&is_uploaded_file($p))unlink($p);}});
if(($_SERVER['HTTPS']??'')!=='on'&&($_SERVER['HTTPS']??'')!=='1'){http_response_code(400);exit('HTTPS is required.');}
$app=require dirname(__DIR__).'/bootstrap.php';
return new CareLogic\BrowserPreview($app);
