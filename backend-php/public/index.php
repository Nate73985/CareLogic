<?php
declare(strict_types=1);
ini_set('display_errors','0');ini_set('zend.exception_ignore_args','1');
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');header('Vary: Origin');
$origin=$_SERVER['HTTP_ORIGIN']??'';$allowed=['https://carelogichealth.com','https://www.carelogichealth.com'];
if(in_array($origin,$allowed,true)){header('Access-Control-Allow-Origin: '.$origin);header('Access-Control-Allow-Methods: GET, POST, OPTIONS');header('Access-Control-Allow-Headers: Content-Type');}
function respond(int $status,array $data): never {http_response_code($status);echo json_encode($data,JSON_INVALID_UTF8_SUBSTITUTE);exit;}
// PHP creates upload files before this script starts. Remove them on EVERY exit path.
register_shutdown_function(static function(){foreach($_FILES as $f){$p=$f['tmp_name']??null;if(is_string($p)&&is_uploaded_file($p))unlink($p);}});
$phase='request';
try{
    if(($_SERVER['HTTPS']??'')!=='on'&&($_SERVER['HTTPS']??'')!=='1')respond(400,['message'=>'Use the secure application endpoint.']);
    if(!in_array($origin,$allowed,true))respond(403,['message'=>'Please submit from the CareLogic website.']);
    if($_SERVER['REQUEST_METHOD']==='OPTIONS')respond(204,[]);
    // Kept outside /home/carehihn/forms.carelogichealth.com and every other document root.
    $app=require dirname(__DIR__).'/carelogic-private/bootstrap.php';
    $c=$app['config'];$state=$app['state'];
    if(!$c['enabled']&&!$c['test_mode'])respond(503,['message'=>'Applications are temporarily unavailable. No information has been sent. Please contact our team.']);
    $ip=$_SERVER['REMOTE_ADDR']??'';if(!filter_var($ip,FILTER_VALIDATE_IP))throw new RuntimeException('client_connection');
    if($c['test_mode']){
        // Independent of IP allowlists, Origin and applicant email. This header
        // is intentionally NOT included in Access-Control-Allow-Headers.
        (new CareLogic\TestAuth($app['runtime']))->authorize($_SERVER['HTTP_X_CARELOGIC_TEST_AUTHORIZATION']??'',$state,$ip);
    }
    // upload_tmp_dir is PHP_INI_SYSTEM; .user.ini alone cannot configure it.
    // Require the effective web PHP setting before accepting any test/live upload.
    if(realpath((string)ini_get('upload_tmp_dir'))!==realpath($app['runtime'].'/uploads'))throw new RuntimeException('private_upload_directory');
    // Never trust visitor-supplied forwarding headers on shared hosting.
    $action=$_GET['action']??'';
    if($_SERVER['REQUEST_METHOD']==='GET'&&$action==='challenge')respond(200,['token'=>$state->issue($origin,$ip),'expiresIn'=>1800]);
    if($_SERVER['REQUEST_METHOD']!=='POST'||$action!=='')respond(405,['message'=>'Use the employment application form.']);
    $state->transaction(function(array &$s)use($state,$ip){CareLogic\State::rate($s,'request-global',120,60);CareLogic\State::rate($s,$state->key('request:'.$ip),10,60);});
    $length=$_SERVER['CONTENT_LENGTH']??'';
    if(!ctype_digit((string)$length))respond(411,['message'=>'A bounded upload is required. Please use the application form.']);
    if((int)$length>3145728)respond(413,['message'=>'Submission exceeds 3 MB. Resume limit: 2 MB.']);
    if(!str_starts_with($_SERVER['CONTENT_TYPE']??'','multipart/form-data;'))respond(415,['message'=>'Use the application form to upload your resume.']);
    $keys=array_keys($_POST);sort($keys);if($keys!==['application','securityToken','website']||array_keys($_FILES)!==['resume'])throw new CareLogic\InputError('Invalid submission fields.');
    if($_POST['website']!=='')throw new CareLogic\InputError('Unable to accept this submission.');
    if(!is_string($_POST['securityToken'])||!is_string($_POST['application'])||strlen($_POST['application'])>90000)throw new CareLogic\InputError('Invalid application data.');
    $tokenId=$state->verify($_POST['securityToken'],$origin,$ip);$phase='validation';
    try{$raw=json_decode($_POST['application'],true,32,JSON_THROW_ON_ERROR);}catch(JsonException){throw new CareLogic\InputError('Unable to read the application.');}
    $data=(new CareLogic\Validation())->validate($raw);$phase='resume';
    if(!is_string($_FILES['resume']['tmp_name']??null)||!is_uploaded_file($_FILES['resume']['tmp_name'])||realpath(dirname($_FILES['resume']['tmp_name']))!==realpath($app['runtime'].'/uploads'))throw new CareLogic\InputError('Attach your resume.');
    $resume=CareLogic\Resume::validate($_FILES['resume'],$c['max_resume_bytes']);$phase='processing';
    $result=(new CareLogic\Processor($c,$state,$app['runtime']))->process($data,$resume,$tokenId,$ip);respond(202,$result);
}catch(Throwable $e){
    if($e instanceof CareLogic\InputError){if($e->status===429)header('Retry-After: 60');respond($e->status,['message'=>$e->getMessage(),'errors'=>$e->errors]);}
    // Fixed phase/class only: NEVER exception messages, traces, SMTP transcripts or request data.
    if(isset($app['runtime']))file_put_contents($app['runtime'].'/logs/events.log',gmdate('c').' phase='.$phase.' category='.get_class($e)."\n",FILE_APPEND|LOCK_EX);
    respond(503,['message'=>'Applications are temporarily unavailable. Please contact our team.']);
}
