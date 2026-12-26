<?php
declare(strict_types=1);
// CLI ONLY. Run from cPanel Terminal or a one-time cron, never from a public URL.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
ini_set('display_errors','0');ini_set('log_errors','0');ini_set('zend.exception_ignore_args','1');umask(0077);
require dirname(__DIR__).'/vendor/autoload.php';
try{
    $command=$argv[1]??'';$root=dirname(__DIR__);$runtime=$root.'/runtime';
    if(in_array($command,['preview-init','preview-revoke'],true)){
        $app=require $root.'/bootstrap.php';if($app['config']['enabled']!==false)throw new RuntimeException('public_submissions_must_be_disabled');
        if($command==='preview-revoke'){CareLogic\BrowserPreview::revoke($runtime);echo "BROWSER_PREVIEW_REVOKED\n";}
        else{$expires=(new CareLogic\TestAuth($runtime))->provision();$password=CareLogic\BrowserPreview::provision($app,$expires);echo 'BROWSER_PREVIEW_READY expires_utc='.gmdate('c',$expires)."\nSINGLE_USE_PREVIEW_PASSWORD=".$password."\nRead privately, then delete this password log. Never publish or record browser requests.\n";}
        exit;
    }
    if(in_array($command,['tester-init','tester-status','tester-revoke'],true)){
        $c=require $root.'/config.php';if(($c['enabled']??null)!==false)throw new RuntimeException('public_submissions_must_be_disabled');
        $tester=new CareLogic\TestAuth($runtime);
        if($command==='tester-init')echo 'TESTER_AUTH_READY: expires_utc='.gmdate('c',$tester->provision())."; credential stored privately, not printed.\n";
        elseif($command==='tester-revoke'){$tester->revoke();echo "TESTER_AUTH_REVOKED\n";}
        else{$tester->headers();echo "TESTER_AUTH_ACTIVE: secret not printed.\n";}
        exit;
    }
    if($command==='init'){
        foreach(['','/tmp','/uploads','/logs'] as $dir){if(!is_dir($runtime.$dir))mkdir($runtime.$dir,0700,true);chmod($runtime.$dir,0700);}
        if(!file_exists($root.'/config.php')){
            $c=require $root.'/config.example.php';$c['secret']=bin2hex(random_bytes(32));
            file_put_contents($root.'/config.php',"<?php\nreturn ".var_export($c,true).";\n");chmod($root.'/config.php',0600);
        }
        echo "INIT_OK: private configuration created if absent. Credentials are blank; submissions disabled.\n";exit;
    }
    if($command==='cleanup'){
        // Only generated private paths. Never follows symlinks or traverses another directory.
        foreach(glob($runtime.'/tmp/job-*')?:[] as $dir)if(!is_link($dir)&&is_dir($dir)&&filemtime($dir)<time()-3600)CareLogic\Processor::removeWorkspace($dir);
        foreach(glob($runtime.'/uploads/*')?:[] as $f)if(is_file($f)&&!is_link($f)&&filemtime($f)<time()-3600)unlink($f);
        foreach(glob($runtime.'/preview-sessions/sess_*')?:[] as $f)if(is_file($f)&&!is_link($f)&&filemtime($f)<time()-7200)unlink($f);
        $c=require $root.'/config.php';(new CareLogic\State($runtime,$c['secret']))->transaction(static fn(array &$s)=>null);
        $log=$runtime.'/logs/events.log';if(is_file($log)&&filesize($log)>1048576)file_put_contents($log,'');
        echo "CLEANUP_OK\n";exit;
    }
    if(!in_array($command,['check','auth','send-test','e2e'],true))throw new RuntimeException('command');
    $app=require $root.'/bootstrap.php';$c=$app['config'];
    foreach(['openssl','mbstring','fileinfo','dom','zip','gd'] as $ext)if(!extension_loaded($ext))throw new RuntimeException('extension');
    if(PHP_VERSION_ID<80300)throw new RuntimeException('version');
    echo "CONFIG_OK: PHP/extensions/private folders/SMTP transport configured. No delivery proof.\n";
    if($command==='check')exit;
    if($command==='e2e'){
        if(!$c['test_mode']||$c['enabled'])throw new RuntimeException('Use isolated test mode, not live activation.');
        $data=json_decode(file_get_contents(__DIR__.'/synthetic-application.json'),true,32,JSON_THROW_ON_ERROR);
        $data['personal']['email']=$c['test_applicant'];$data['submittedAt']=gmdate('Y-m-d\TH:i:s.000\Z');
        $workspace=$runtime.'/tmp/job-'.bin2hex(random_bytes(16));mkdir($workspace,0700);register_shutdown_function(static fn()=>CareLogic\Processor::removeWorkspace($workspace));
        try{
            $url='https://forms.carelogichealth.com/';
            $testHeaders=(new CareLogic\TestAuth($runtime))->headers();
            $fetch=static function(string $url,?array $body=null)use($testHeaders):array{
                $ch=curl_init($url);curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>120,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_HTTPHEADER=>array_merge(['Origin: https://carelogichealth.com'],$testHeaders)]);
                if($body!==null)curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$body]);
                $raw=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);curl_close($ch);
                if(!is_string($raw)||$status<200||$status>=300){echo 'E2E_HTTP_NOT_ACCEPTED: HTTP='.$status."; response body withheld.\n";throw new RuntimeException('HTTP test not accepted.');}
                return json_decode($raw,true,32,JSON_THROW_ON_ERROR);
            };
            $challenge=$fetch($url.'?action=challenge');sleep(4);
            // Deliberately synthetic resume; no actual applicant files are read.
            $resume=file_get_contents(__DIR__.'/dummy-resume.pdf');if($resume===false)throw new RuntimeException('dummy_resume_missing');$path=$workspace.'/synthetic-resume.pdf';file_put_contents($path,$resume);
            $result=$fetch($url,['application'=>json_encode($data,JSON_THROW_ON_ERROR),'website'=>'','securityToken'=>$challenge['token'],'resume'=>new CURLFile($path,'application/pdf','synthetic-resume.pdf')]);
            if(($result['accepted']??false)!==true)throw new RuntimeException('No SMTP acceptance.');
            echo 'E2E_SMTP_ACCEPTED: reference='.($result['reference']??'unknown').'. synthetic_resume_sha256='.hash('sha256',$resume).". Confirm inbox receipt, PDF fields, resume hash, acknowledgment and temporary cleanup before activation.\n";
        }finally{CareLogic\Processor::removeWorkspace($workspace);}
        exit;
    }
    $m=CareLogic\Mailer::create($c['smtp']);
    try{
        if($command==='auth'){
            if(!$m->smtpConnect())throw new RuntimeException('authentication');$m->smtpClose();
            echo "AUTH_OK: TLS certificate and SMTP authentication succeeded. Sender authorization and inbox delivery still require send-test.\n";
        }else{
            // No arbitrary recipient/subject/body arguments; cannot act as an email relay.
            $m->addAddress(CareLogic\Mailer::OWNER);$m->Subject='CareLogic SMTP setup test - synthetic data only';
            $m->Body='This is an authorized technical setup test. No applicant data is included. Please confirm receipt to the website administrator. SMTP acceptance does not prove inbox delivery.';
            $m->send();echo "SMTP_ACCEPTED: setup test accepted. Verify actual receipt at info@carelogichealth.com, including spam/quarantine.\n";
        }
    }catch(Throwable){
        // A numeric response code is useful without disclosing AUTH contents or server transcripts.
        $reply=$m->getSMTPInstance()->getLastReply();preg_match('/^(\d{3})/',$reply,$matches);
        echo 'SMTP_NOT_CONFIRMED: response_code='.($matches[1]??'none').". Check private credentials, permitted sender and provider support. No debug transcript is emitted.\n";exit(1);
    }
}catch(Throwable){echo "SETUP_FAILED: check configuration, dependencies, PHP extensions and private directory permissions. No secrets or exception details emitted.\n";exit(1);}
