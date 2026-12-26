<?php
declare(strict_types=1);
namespace CareLogic;
final class Processor {
    public function __construct(private array $config,private State $state,private string $runtime) {}
    public static function removeWorkspace(string $directory): void {
        // Caller supplies only a random directory created by this process, never user input.
        if(!is_dir($directory))return;
        foreach(new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory,\FilesystemIterator::SKIP_DOTS),\RecursiveIteratorIterator::CHILD_FIRST) as $f){if($f->isDir()&&!$f->isLink())rmdir($f->getPathname());else unlink($f->getPathname());}rmdir($directory);
    }
    public function process(array $data,array $resume,string $tokenId,string $ip,?callable $owner=null,?callable $ack=null): array {
        if(strtolower($data['personal']['email'])===Mailer::OWNER)throw new InputError('Use the applicant’s own email address.');
        if($this->config['test_mode']&&!hash_equals(strtolower($this->config['test_applicant']),strtolower($data['personal']['email'])))throw new InputError('Online submission is not available yet.',503);
        $digest=$this->state->key(json_encode($data,JSON_THROW_ON_ERROR).'|'.hash('sha256',$resume['bytes']).'|'.$resume['type']);$ref=strtoupper(substr($digest,0,16));$key='delivery:'.$digest;
        $existing=$this->state->transaction(function(array &$s)use($key){return $s[$key]['status']??null;});
        if($existing==='accepted')return self::accepted($ref,false,true);
        if($existing!==null)throw new InputError('A previous delivery attempt may still be processing or may have been accepted. Please contact our team before submitting again.',409);
        $workspace=$this->runtime.'/tmp/job-'.bin2hex(random_bytes(16));if(!mkdir($workspace,0700))throw new \RuntimeException('workspace');
        register_shutdown_function(static fn()=>self::removeWorkspace($workspace));
        try{
            $pdf=Pdf::generate($data,$ref,$workspace);
            // CRLF base64 wrapping plus conservative headers/body overhead.
            $encoded=fn(int $n)=>(int)(ceil($n/3)*4+ceil(ceil($n/3)*4/76)*2);
            if($encoded(strlen($pdf))+$encoded(strlen($resume['bytes']))+65536>$this->config['max_email_bytes'])throw new InputError('The PDF and resume exceed the email attachment limit. Please reduce the resume size.',413);
            $this->state->transaction(function(array &$s)use($key,$tokenId,$ip,$data){
                if(isset($s[$key]))throw new InputError('Delivery already attempted. Please contact our team before submitting again.',409);
                if(isset($s[$tokenId]))throw new InputError('Refresh the security check and try again.');
                State::rate($s,'send-global',30,60);State::rate($s,$this->state->key('send-ip:'.$ip),3,60);State::rate($s,$this->state->key('send-email:'.strtolower($data['personal']['email'])),3,60);
                $s[$tokenId]=['expires'=>time()+1800];$s[$key]=['status'=>'sending','expires'=>time()+86400];
            });
            try{
                ($owner??fn()=>Mailer::owner($this->config['smtp'],$data,$ref,$pdf,$resume))($data,$ref,$pdf,$resume);
            }catch(\Throwable){
                $this->state->transaction(function(array &$s)use($key){$s[$key]=['status'=>'uncertain','expires'=>time()+86400];});
                throw new InputError('We could not confirm SMTP acceptance. Please contact our team before resubmitting, as the message may have been accepted.',502);
            }
            // If this state write fails after SMTP acceptance, never return a false failure.
            try{$this->state->transaction(function(array &$s)use($key){$s[$key]=['status'=>'accepted','expires'=>time()+86400];});}catch(\Throwable){return self::accepted($ref,false);}
            $acknowledged=false;
            if($this->config['acknowledgment'])try{($ack??fn()=>Mailer::acknowledge($this->config['smtp'],$data,$ref))($data,$ref);$acknowledged=true;}catch(\Throwable){/* No raw SMTP exception logging. Owner already accepted. */}
            return self::accepted($ref,$acknowledged);
        }finally{self::removeWorkspace($workspace);}
    }
    private static function accepted(string $ref,bool $ack,bool $duplicate=false): array {
        return ['accepted'=>true,'reference'=>$ref,'acknowledgmentAccepted'=>$ack,'message'=>$duplicate?'This unchanged application was already accepted for delivery. Please do not submit it again.':'Thank you. Your application was accepted by our SMTP server for delivery to the hiring team. '.($ack?'An acknowledgment was also accepted for delivery to you.':'An acknowledgment could not be confirmed; please do not resubmit to request one.')];
    }
}
