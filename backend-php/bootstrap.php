<?php
declare(strict_types=1);
ini_set('display_errors','0');ini_set('zend.exception_ignore_args','1');
require __DIR__.'/vendor/autoload.php';
umask(0077);
$config=require __DIR__.'/config.php';
if(!is_bool($config['enabled']??null)||!is_bool($config['test_mode']??null)||($config['enabled']&&$config['test_mode']))throw new RuntimeException('activation_configuration');
$runtime=__DIR__.'/runtime';
foreach(['','/tmp','/uploads','/logs'] as $dir)if(!is_dir($runtime.$dir)||!is_writable($runtime.$dir))throw new RuntimeException('Run bin/manage.php init first.');
if(!is_array($config)||strlen($config['secret']??'')!==64||!ctype_xdigit($config['secret']))throw new RuntimeException('secret_configuration');
$smtp=$config['smtp']??[];
if(($smtp['host']??'')!=='netsol-smtp-oxcs.hostingplatform.com'||!in_array([$smtp['port']??0,$smtp['encryption']??''],[[587,'starttls'],[465,'smtps']],true))throw new RuntimeException('smtp_transport_configuration');
foreach(['username','password','from','name'] as $key)if(!is_string($smtp[$key]??null)||$smtp[$key]===''||preg_match('/[\r\n\x00]/',$smtp[$key]))throw new RuntimeException('smtp_identity_configuration');
if(!filter_var($smtp['from'],FILTER_VALIDATE_EMAIL))throw new RuntimeException('sender_configuration');
if(($config['test_mode']??false)&&!filter_var($config['test_applicant']??'',FILTER_VALIDATE_EMAIL))throw new RuntimeException('test_identity_configuration');
if(!is_int($config['max_resume_bytes']??null)||$config['max_resume_bytes']<1||$config['max_resume_bytes']>2097152||!is_int($config['max_email_bytes']??null)||$config['max_email_bytes']<1024||$config['max_email_bytes']>8388608)throw new RuntimeException('limits_configuration');
foreach($config['allowed_origins']??[] as $origin)if(!in_array($origin,['https://carelogichealth.com','https://www.carelogichealth.com'],true))throw new RuntimeException('origin_configuration');
return ['config'=>$config,'runtime'=>$runtime,'state'=>new CareLogic\State($runtime,$config['secret'])];
