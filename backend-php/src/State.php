<?php
declare(strict_types=1);
namespace CareLogic;
/** Only HMAC keys, counts, expiry times and delivery states; never applicant content. */
final class State {
    public function __construct(private string $directory, private string $secret) {}
    public function key(string $value): string { return hash_hmac('sha256',$value,$this->secret); }
    public function transaction(callable $fn): mixed {
        $f=fopen($this->directory.'/controls.lock','c+');
        if(!$f||!flock($f,LOCK_EX))throw new \RuntimeException('state_lock');
        try{
            chmod($this->directory.'/controls.lock',0600);
            $path=$this->directory.'/controls.json';$raw=is_file($path)?file_get_contents($path):null;
            $state=$raw===null?[]:json_decode($raw,true,64,JSON_THROW_ON_ERROR);
            if(!is_array($state))throw new \RuntimeException('state_corrupt');
            foreach($state as $key=>$value)if(($value['expires']??0)<time())unset($state[$key]);
            if(count($state)>10000)throw new InputError('Applications are temporarily busy. Please try later.',503);
            // Persist rate counters even when a later rate limit is exceeded.
            $error=null;$result=null;try{$result=$fn($state);}catch(\Throwable $e){$error=$e;}
            $encoded=json_encode($state,JSON_THROW_ON_ERROR);$temp=tempnam($this->directory,'control-');
            try{if($temp===false||file_put_contents($temp,$encoded,LOCK_EX)!==strlen($encoded)||!chmod($temp,0600)||!rename($temp,$path))throw new \RuntimeException('state_write');}
            finally{if($temp!==false&&is_file($temp))unlink($temp);}
            if($error)throw $error;return $result;
        }finally{flock($f,LOCK_UN);fclose($f);}
    }
    public static function rate(array &$state,string $key,int $limit,int $seconds): void {
        $v=$state[$key]??['count'=>0,'expires'=>time()+$seconds];
        if($v['count']>=$limit)throw new InputError('Too many attempts. Please wait and try again.',429);
        $v['count']++;$state[$key]=$v;
    }
    public function issue(string $origin,string $ip): string {
        $this->transaction(function(array &$s)use($ip){self::rate($s,'challenge-global',300,60);self::rate($s,$this->key('challenge:'.$ip),20,60);});
        $payload=rtrim(strtr(base64_encode(json_encode(['at'=>time(),'nonce'=>bin2hex(random_bytes(16)),'binding'=>$this->key($origin.'|'.$ip)])),'+/','-_'),'=');
        return $payload.'.'.$this->key($payload);
    }
    public function verify(string $token,string $origin,string $ip): string {
        if(strlen($token)>1024)throw new InputError('Refresh the security check and try again.');
        $parts=explode('.',$token);
        if(count($parts)!==2||!hash_equals($this->key($parts[0]),$parts[1]))throw new InputError('Refresh the security check and try again.');
        $p=json_decode(base64_decode(strtr($parts[0],'-_','+/'),true)?:'',true);
        if(!is_array($p)||!is_int($p['at']??null)||!is_string($p['binding']??null)||!hash_equals($this->key($origin.'|'.$ip),$p['binding'])||time()-$p['at']<3||time()-$p['at']>1800)throw new InputError('Security check expired or completed too quickly. Please wait a moment and try again.');
        return $this->key('token:'.$token);
    }
}
