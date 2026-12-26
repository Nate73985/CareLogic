<?php
declare(strict_types=1);
require dirname(__DIR__).'/vendor/autoload.php';
use CareLogic\{Validation,InputError,State,Resume,Pdf,Processor,Mailer};
function check(bool $ok,string $label): void {if(!$ok)throw new RuntimeException($label);}
function rejects(callable $fn,int $status=400): void {try{$fn();}catch(InputError $e){check($e->status===$status,'expected status '.$status.', got '.$e->status);return;}throw new RuntimeException('Expected rejection');}
$root=dirname(__DIR__,2);$tmp=$root.'/tmp/php-tests';$runtime=$tmp.'/runtime';
if(is_dir($runtime))Processor::removeWorkspace($runtime);
mkdir($runtime.'/tmp',0700,true);$cases=json_decode(file_get_contents($tmp.'/fixtures.json'),true,32,JSON_THROW_ON_ERROR);
$count=0;
foreach($cases as $case){$accepted=true;try{(new Validation())->validate($case['data']);}catch(InputError){$accepted=false;}check($accepted===$case['valid'],'PHP/TS mismatch: '.$case['name']);$count++;}
$data=(new Validation())->validate($cases[0]['data']);$data['personal']['fullName']='Zoë García';$data['signature']='Zoë García';$data['qualifications']['skills'].="\n".str_repeat('Long résumé responsibility and compassionate care. ',80);
$config=require dirname(__DIR__).'/config.example.php';$config['secret']=str_repeat('a',64);$state=new State($runtime,$config['secret']);
$file=['tmp_name'=>$tmp.'/resume.pdf','name'=>'original.pdf','type'=>'application/pdf','error'=>UPLOAD_ERR_OK];$resume=Resume::validate($file,2097152);
rejects(fn()=>Resume::validate([...$file,'name'=>'resume.exe'],2097152));rejects(fn()=>Resume::validate([...$file,'type'=>'text/plain'],2097152));rejects(fn()=>Resume::validate($file,1),413);
file_put_contents($tmp.'/bad.pdf','%PDF-fake');rejects(fn()=>Resume::validate([...$file,'tmp_name'=>$tmp.'/bad.pdf'],2097152));
file_put_contents($tmp.'/active.pdf',str_replace('%%EOF',"/JavaScript %%EOF",$resume['bytes']));rejects(fn()=>Resume::validate([...$file,'tmp_name'=>$tmp.'/active.pdf'],2097152));
$zip=new ZipArchive();$zip->open($tmp.'/resume.docx',ZipArchive::CREATE|ZipArchive::OVERWRITE);$zip->addFromString('[Content_Types].xml','<Types><Override ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');$zip->addFromString('word/document.xml','<w:document/>');$zip->close();
$docx=[...$file,'tmp_name'=>$tmp.'/resume.docx','name'=>'r.docx','type'=>'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];check(Resume::validate($docx,2097152)['filename']==='resume.docx','DOCX accepted');
$zip->open($tmp.'/resume.docx');$zip->addFromString('word/vbaProject.bin','macro');$zip->close();rejects(fn()=>Resume::validate($docx,2097152));
$origin='https://carelogichealth.com';$ip='192.0.2.1';$token=$state->issue($origin,$ip);rejects(fn()=>$state->verify($token,$origin,$ip));rejects(fn()=>$state->verify($token.'bad',$origin,$ip));
// Construct a correctly signed old-enough test token; never ship a test bypass in production.
$payload=rtrim(strtr(base64_encode(json_encode(['at'=>time()-5,'nonce'=>'synthetic','binding'=>$state->key($origin.'|'.$ip)])),'+/','-_'),'=');$token=$payload.'.'.$state->key($payload);$tokenId=$state->verify($token,$origin,$ip);rejects(fn()=>$state->verify($token,'https://evil.example',$ip));
$ownerCalls=0;$ackCalls=0;$captured='';
$owner=function($d,$ref,$pdf,$r)use(&$ownerCalls,&$captured,$resume){$ownerCalls++;check($r['bytes']===$resume['bytes'],'resume integrity');check(str_starts_with($pdf,'%PDF-'),'PDF bytes');$captured=$pdf;};
$ack=function()use(&$ackCalls){$ackCalls++;};
$processor=new Processor($config,$state,$runtime);$result=$processor->process($data,$resume,$tokenId,$ip,$owner,$ack);check($result['accepted']&&$ownerCalls===1&&$ackCalls===1,'accepted owner then ack');
$result=$processor->process($data,$resume,$tokenId,$ip,$owner,$ack);check($result['accepted']&&$ownerCalls===1,'duplicate suppressed');
file_put_contents($tmp.'/application.pdf',$captured);$text=(new Smalot\PdfParser\Parser())->parseContent($captured)->getText();
$text=str_replace(['CareLogic Health Services LLC','EMPLOYMENT APPLICATION | COMPASSION IN EVERY TOUCH','CONFIDENTIAL - Authorized hiring staff only'],'',$text);$text=preg_replace('/Page \d+ of \d+/','',$text);
$normalize=fn($s)=>preg_replace('/\s+/u',' ',trim($s));
$fields=[];$walk=function($v)use(&$walk,&$fields){foreach($v as $entry){if(is_array($entry))$walk($entry);elseif(is_string($entry)&&$entry!=='')$fields[]=$entry;}};$walk($data);
foreach($fields as $value){if(str_contains($value,':')&&preg_match('/^(Monday|Wednesday|Saturday):/',$value))continue;check(str_contains($normalize($text),$normalize($value)),'PDF field missing: '.substr($value,0,30));}
foreach([Validation::CERTIFICATION,Validation::PRIVACY,Validation::SIGNATURE] as $agreement)check(str_contains($normalize($text),$normalize($agreement)),'PDF agreement missing');
check(count(glob($runtime.'/tmp/*')?:[])===0,'temp deleted on success');
$data['personal']['position']='Different position';$failedAck=fn()=>throw new RuntimeException('synthetic acknowledgment refusal');$result=$processor->process($data,$resume,'another-token','192.0.2.2',$owner,$failedAck);check($result['accepted']&&!$result['acknowledgmentAccepted'],'ack failure preserves success');
$data['personal']['position']='SMTP failure';$before=$ackCalls;rejects(fn()=>$processor->process($data,$resume,'third-token','192.0.2.3',fn()=>throw new RuntimeException('synthetic SMTP failure'),$ack),502);check($ackCalls===$before,'no ack on failed owner');rejects(fn()=>$processor->process($data,$resume,'fourth-token','192.0.2.3',$owner,$ack),409);
check(count(glob($runtime.'/tmp/*')?:[])===0,'temp deleted on failure');
$stored=file_get_contents($runtime.'/controls.json');check(!str_contains($stored,'García')&&!str_contains($stored,$data['personal']['email'])&&!str_contains($stored,'192.0.2.'),'no applicant details in controls');
$state->transaction(function(array &$s){for($i=0;$i<3;$i++)State::rate($s,'synthetic-limit',3,60);});rejects(fn()=>$state->transaction(function(array &$s){State::rate($s,'synthetic-limit',3,60);}),429);
$config['smtp']['username']='test@example.org';$config['smtp']['password']='synthetic-only';$config['smtp']['from']='test@example.org';$mail=Mailer::create($config['smtp']);check($mail->Host==='netsol-smtp-oxcs.hostingplatform.com'&&$mail->Port===587&&$mail->SMTPSecure==='tls'&&$mail->SMTPAuth&&$mail->SMTPDebug===0,'SMTP defaults safe');
$budget=$config;$budget['max_email_bytes']=1024;$data['personal']['position']='Budget rejection';rejects(fn()=>(new Processor($budget,$state,$runtime))->process($data,$resume,'budget-token',$ip,$owner,$ack),413);check(count(glob($runtime.'/tmp/*')?:[])===0,'temp deleted on email budget rejection');
$restricted=$config;$restricted['test_mode']=true;$restricted['test_applicant']='tester@example.org';rejects(fn()=>(new Processor($restricted,$state,$runtime))->process($data,$resume,'test-only-token',$ip,$owner,$ack),503);
$auth=new CareLogic\TestAuth($runtime);$expires=$auth->provision();$credentials=json_decode(file_get_contents($runtime.'/tester-auth.json'),true);check(strlen($credentials['key'])===64,'256-bit tester credential');check($expires<=time()+7200,'bounded credential lifetime');check($auth->provision()===$expires,'init never extends active credential');
rejects(fn()=>$auth->authorize('',$state,$ip),401);rejects(fn()=>$auth->authorize('Bearer incorrect',$state,$ip),401);$auth->authorize('Bearer '.$credentials['key'],$state,$ip);
file_put_contents($runtime.'/tester-auth.json',json_encode([...$credentials,'expires'=>time()-1]));rejects(fn()=>$auth->authorize('Bearer '.$credentials['key'],$state,$ip),503);$auth->revoke();rejects(fn()=>$auth->headers(),503);
echo "PASS: $count schema parity cases; complete multi-page PDF; upload signatures/types/sizes/macros; signed tokens; rate/replay/duplicate controls; SMTP outcomes; temporary cleanup. No real SMTP messages sent.\n";
