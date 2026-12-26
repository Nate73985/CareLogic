<?php
declare(strict_types=1);
// Private CLI diagnostic. Never copy into the forms document root.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
ini_set('display_errors','0');ini_set('log_errors','0');ini_set('zend.exception_ignore_args','1');umask(0077);
$workspace=null;
try{
    $app=require dirname(__DIR__).'/bootstrap.php';$c=$app['config'];
    if($c['enabled']||!$c['test_mode'])throw new RuntimeException('restricted_mode_required');
    $mode=$argv[1]??'checks';if(!in_array($mode,['checks','budget'],true))throw new RuntimeException('command');
    $data=json_decode(file_get_contents(__DIR__.'/synthetic-application.json'),true,32,JSON_THROW_ON_ERROR);
    $data['personal']['email']=$c['test_applicant'];$data['submittedAt']=gmdate('Y-m-d\TH:i:s.000\Z');
    $workspace=$app['runtime'].'/tmp/job-'.bin2hex(random_bytes(16));mkdir($workspace,0700);register_shutdown_function(static function()use($workspace){CareLogic\Processor::removeWorkspace($workspace);});
    $path=$workspace.'/dummy.pdf';file_put_contents($path,CareLogic\Pdf::generate($data,'SYNTHETIC-CONTROL-TEST',$workspace));
    $origin='https://carelogichealth.com';$base='https://forms.carelogichealth.com/';
    $testHeaders=(new CareLogic\TestAuth($app['runtime']))->headers();
    $request=static function(string $method,string $url,string $origin,?array $fields=null,string $auth='valid')use($testHeaders):array{
        $h=[];$ch=curl_init($url);
        $authHeaders=$auth==='valid'?$testHeaders:($auth==='wrong'?['X-CareLogic-Test-Authorization: Bearer invalid']:[]);
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_TIMEOUT=>120,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_HTTPHEADER=>array_merge(['Origin: '.$origin],$authHeaders),CURLOPT_HEADERFUNCTION=>static function($ch,$line)use(&$h){$p=explode(':',$line,2);if(count($p)===2)$h[strtolower(trim($p[0]))]=trim($p[1]);return strlen($line);}]);
        if($fields!==null)curl_setopt($ch,CURLOPT_POSTFIELDS,$fields);
        $raw=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);curl_close($ch);
        if(!is_string($raw)||!$status)throw new RuntimeException('https_connection');
        return ['status'=>$status,'headers'=>$h,'body'=>$raw];
    };
    $expect=static function(string $name,array $r,int $expected):void{
        echo $name.': '.($r['status']===$expected?'PASS':'FAIL').' HTTP='.$r['status'].' expected='.$expected."\n";
        if($r['status']!==$expected)throw new RuntimeException('unexpected_status');
    };
    $expect('TESTER_AUTH_MISSING',$request('GET',$base.'?action=challenge',$origin,null,'missing'),401);
    $expect('TESTER_AUTH_WRONG',$request('GET',$base.'?action=challenge',$origin,null,'wrong'),401);
    $r=$request('GET',$base.'?action=challenge',$origin);$expect('HTTPS_AUTHENTICATED_CHALLENGE',$r,200);
    $token=json_decode($r['body'],true,32,JSON_THROW_ON_ERROR)['token']??null;
    if(!is_string($token))throw new RuntimeException('challenge_response');
    // Token remains only in process memory. Never echo the response or token.
    $post=static function(array $input,string $token,array $options=[])use($request,$base,$origin,$path):array{
        return $request('POST',$base,$origin,['application'=>json_encode($input,JSON_THROW_ON_ERROR),'website'=>$options['website']??'','securityToken'=>$token,'resume'=>new CURLFile($options['path']??$path,$options['type']??'application/pdf',$options['name']??'dummy.pdf')]);
    };
    sleep(4);
    if($mode==='budget'){
        if($c['max_email_bytes']!==1024)throw new RuntimeException('set_budget_to_1024_for_this_test_only');
        $expect('EMAIL_BUDGET',$post($data,$token),413);
        echo "RESTORE max_email_bytes=5242880 before any delivery test.\n";
    }else{
        foreach([$origin,'https://www.carelogichealth.com'] as $o){$r=$request('OPTIONS',$base,$o);$expect('CORS_ALLOWED',$r,204);if(($r['headers']['access-control-allow-origin']??'')!==$o||isset($r['headers']['access-control-allow-credentials']))throw new RuntimeException('cors_headers');}
        $r=$request('GET',$base.'?action=challenge','https://not-carelogic.example');$expect('CORS_FORBIDDEN',$r,403);if(isset($r['headers']['access-control-allow-origin']))throw new RuntimeException('cors_forbidden_header');
        $invalid=$data;$invalid['signature']='Incorrect signature';$expect('SERVER_SIGNATURE_VALIDATION',$post($invalid,$token),400);
        $invalid=$data;$invalid['ssn']='FORBIDDEN-SYNTHETIC-FIELD';$expect('UNKNOWN_SCREENING_FIELD',$post($invalid,$token),400);
        $expect('HONEYPOT',$post($data,$token,['website'=>'synthetic-spam']),400);
        $expect('FORGED_TOKEN',$post($data,'deliberately-invalid-token'),400);
        $parts=explode('.',$token);$expired=json_decode(base64_decode(strtr($parts[0],'-_','+/')),true,32,JSON_THROW_ON_ERROR);$expired['at']=time()-1801;
        $payload=rtrim(strtr(base64_encode(json_encode($expired,JSON_THROW_ON_ERROR)),'+/','-_'),'=');
        $expect('EXPIRED_TOKEN',$post($data,$payload.'.'.hash_hmac('sha256',$payload,$c['secret'])),400);
        $expect('UNSUPPORTED_EXTENSION',$post($data,$token,['name'=>'dummy.exe']),400);
        $expect('WRONG_UPLOAD_MIME',$post($data,$token,['type'=>'text/plain']),400);
        // A genuine upload over the application limit but below PHP 10M / POST 16M.
        $large=$workspace.'/oversize.pdf';$f=fopen($large,'wb');fwrite($f,'%PDF-');ftruncate($f,2097153);fclose($f);
        $expect('RESUME_SIZE_LIMIT',$post($data,$token,['path'=>$large]),413);
        $largeBody=$workspace.'/oversize-body.pdf';$f=fopen($largeBody,'wb');fwrite($f,'%PDF-');ftruncate($f,3145729);fclose($f);
        $expect('REQUEST_SIZE_LIMIT',$post($data,$token,['path'=>$largeBody]),413);
        // Only invalid honeypot requests: no accepted message is needed to test throttling.
        $limited=false;for($i=0;$i<12;$i++){$r=$post($data,$token,['website'=>'rate-test']);if($r['status']===429){$limited=true;break;}if($r['status']!==400)throw new RuntimeException('rate_test_unexpected');}
        if(!$limited)throw new RuntimeException('rate_limit_missing');echo "RATE_LIMIT: PASS HTTP=429\n";
    }
    echo "CONTROL_TESTS_PASSED. No successful mail submission was requested by this diagnostic. Wait 65 seconds before another test.\n";
}catch(Throwable){echo "CONTROL_TEST_STOPPED: review only the status lines above; do not publish tokens, credentials or response bodies. Check IP restrictions and private configuration if no HTTP status was recorded.\n";exit(1);}
finally{if($workspace!==null)CareLogic\Processor::removeWorkspace($workspace);}
