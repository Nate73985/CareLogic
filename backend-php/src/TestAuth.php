<?php
declare(strict_types=1);
namespace CareLogic;

/** Short-lived tester credential, generated on the hosting account, never in JS. */
final class TestAuth {
    private const TTL = 7200;
    private const HEADER = 'X-CareLogic-Test-Authorization';
    public function __construct(private string $runtime) {}
    private function read(): array {
        $path=$this->runtime.'/tester-auth.json';
        if(!is_file($path)||is_link($path))throw new InputError('Tester authentication is unavailable. Contact the administrator.',503);
        // The cPanel owner alone must be able to read the bearer credential.
        if(DIRECTORY_SEPARATOR==='/'&&(fileperms($path)&0077)!==0)throw new InputError('Tester authentication is unavailable. Contact the administrator.',503);
        try{$d=json_decode(file_get_contents($path),true,8,JSON_THROW_ON_ERROR);}catch(\Throwable){throw new InputError('Tester authentication is unavailable. Contact the administrator.',503);}
        if(!is_array($d)||!is_string($d['key']??null)||!preg_match('/^[a-f0-9]{64}$/D',$d['key'])||!is_int($d['expires']??null)||$d['expires']<=time())throw new InputError('Tester authentication has expired or is unavailable. Contact the administrator.',503);
        return $d;
    }
    public function provision(): int {
        if(PHP_SAPI!=='cli'||!is_dir($this->runtime))throw new \RuntimeException('private_cli_required');
        $lock=fopen($this->runtime.'/tester-auth.lock','c+');if(!$lock||!flock($lock,LOCK_EX))throw new \RuntimeException('tester_lock');
        $temp=false;
        try{
            chmod($this->runtime.'/tester-auth.lock',0600);
            // Re-running init does not rotate an active credential or extend its life.
            try{return $this->read()['expires'];}catch(InputError){}
            $d=['key'=>bin2hex(random_bytes(32)),'expires'=>time()+self::TTL];$encoded=json_encode($d,JSON_THROW_ON_ERROR);
            $temp=tempnam($this->runtime,'tester-');
            if($temp===false||file_put_contents($temp,$encoded,LOCK_EX)!==strlen($encoded)||!chmod($temp,0600)||!rename($temp,$this->runtime.'/tester-auth.json'))throw new \RuntimeException('tester_write');
            return $d['expires'];
        }finally{if($temp!==false&&is_file($temp))unlink($temp);flock($lock,LOCK_UN);fclose($lock);}
    }
    public function revoke(): void {
        if(PHP_SAPI!=='cli')throw new \RuntimeException('private_cli_required');
        $lock=fopen($this->runtime.'/tester-auth.lock','c+');if(!$lock||!flock($lock,LOCK_EX))throw new \RuntimeException('tester_lock');
        try{$path=$this->runtime.'/tester-auth.json';if(is_file($path)&&!unlink($path))throw new \RuntimeException('tester_revoke');}
        finally{flock($lock,LOCK_UN);fclose($lock);}
    }
    public function headers(): array {
        if(PHP_SAPI!=='cli')throw new \RuntimeException('private_cli_required');
        return [self::HEADER.': Bearer '.$this->read()['key']];
    }
    public function validUntil(): int { return $this->read()['expires']; }
    public function previewHeaders(BrowserPreview $preview): array {
        $preview->requireAuthenticated();
        return [self::HEADER.': Bearer '.$this->read()['key']];
    }
    public function authorize(string $header, State $state, string $ip): void {
        $d=$this->read();$supplied=str_starts_with($header,'Bearer ')?substr($header,7):'';
        if(!hash_equals($d['key'],$supplied)){
            $state->transaction(function(array &$s)use($state,$ip){State::rate($s,$state->key('tester-auth:'.$ip),10,60);});
            throw new InputError('Tester authentication is required.',401);
        }
    }
}
