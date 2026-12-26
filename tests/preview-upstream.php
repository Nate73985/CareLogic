<?php
declare(strict_types=1);
// Local test double, NEVER packaged or installed on hosting.
return static function($url,$method,$headers,$fields):array{
    $app=require dirname(__DIR__).'/bootstrap.php';$state=$app['state'];$c=$app['config'];$ip='198.54.116.232';$origin='https://carelogichealth.com';
    $stored=json_decode(file_get_contents($app['runtime'].'/tester-auth.json'),true);
    if(!in_array('X-CareLogic-Test-Authorization: Bearer '.$stored['key'],$headers,true)||!in_array('Origin: '.$origin,$headers,true)||!str_starts_with($url,'https://forms.carelogichealth.com/'))throw new RuntimeException('incorrect_private_upstream');
    if($method==='GET')return [json_encode(['token'=>$state->issue($origin,$ip),'expiresIn'=>1800]),200];
    try{
        $id=$state->verify($fields['securityToken'],$origin,$ip);
        $d=(new CareLogic\Validation())->validate(json_decode($fields['application'],true));
        $r=CareLogic\Resume::validate(['tmp_name'=>$fields['resume']->getFilename(),'name'=>$fields['resume']->getPostFilename(),'type'=>$fields['resume']->getMimeType(),'error'=>0],2097152);
        $result=(new CareLogic\Processor($c,$state,$app['runtime']))->process($d,$r,$id,$ip,
            static function($d,$ref,$pdf,$resume)use($app){if(!str_starts_with($pdf,'%PDF-'))throw new RuntimeException('PDF missing');file_put_contents($app['runtime'].'/synthetic-receipt.json',json_encode(['hash'=>hash('sha256',$resume['bytes']),'reference'=>$ref,'pdf'=>true]));},static fn()=>null);
        return [json_encode($result),202];
    }catch(CareLogic\InputError $e){return [json_encode(['message'=>$e->getMessage(),'errors'=>$e->errors]),$e->status];}
};
