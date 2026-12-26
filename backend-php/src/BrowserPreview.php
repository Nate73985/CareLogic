<?php
declare(strict_types=1);
namespace CareLogic;

/** Temporary session-protected preview; it never returns the backend tester key. */
final class BrowserPreview {
    public const ORIGIN='https://forms.carelogichealth.com';
    public const PREFIX='/controlled-preview/';
    public function __construct(private array $app) {
        if($app['config']['enabled']!==false||$app['config']['test_mode']!==true)throw new InputError('The controlled preview is unavailable.',503);
        (new TestAuth($app['runtime']))->validUntil();
        $this->auth();
    }
    public static function provision(array $app,int $expires): string {
        if(PHP_SAPI!=='cli'||$app['config']['enabled']!==false)throw new \RuntimeException('private_setup_required');
        $dir=$app['runtime'].'/preview-sessions';if(!is_dir($dir))mkdir($dir,0700);chmod($dir,0700);
        $password=rtrim(strtr(base64_encode(random_bytes(24)),'+/','-_'),'=');
        $d=['hash'=>password_hash($password,PASSWORD_DEFAULT),'expires'=>min($expires,time()+7200),'generation'=>bin2hex(random_bytes(16)),'claimed'=>false];
        $lock=fopen($app['runtime'].'/preview-auth.lock','c+');if(!$lock||!flock($lock,LOCK_EX))throw new \RuntimeException('preview_lock');
        try{chmod($app['runtime'].'/preview-auth.lock',0600);self::write($app['runtime'],$d);}
        finally{flock($lock,LOCK_UN);fclose($lock);}return $password;
    }
    private static function write(string $runtime,array $data): void {
        $tmp=tempnam($runtime,'preview-');
        try{$bytes=json_encode($data,JSON_THROW_ON_ERROR);if($tmp===false||file_put_contents($tmp,$bytes,LOCK_EX)!==strlen($bytes)||!chmod($tmp,0600)||!rename($tmp,$runtime.'/preview-auth.json'))throw new \RuntimeException('preview_write');}
        finally{if($tmp!==false&&is_file($tmp))unlink($tmp);}
    }
    public static function revoke(string $runtime): void {
        if(PHP_SAPI!=='cli')throw new \RuntimeException('private_revoke_required');
        $lock=fopen($runtime.'/preview-auth.lock','c+');if(!$lock||!flock($lock,LOCK_EX))throw new \RuntimeException('preview_lock');
        try{$p=$runtime.'/preview-auth.json';if(is_file($p)&&!unlink($p))throw new \RuntimeException('preview_revoke');}
        finally{flock($lock,LOCK_UN);fclose($lock);}
    }
    private function auth(): array {
        $p=$this->app['runtime'].'/preview-auth.json';
        if(!is_file($p)||is_link($p)||(DIRECTORY_SEPARATOR==='/'&&(fileperms($p)&0077)!==0))throw new InputError('The controlled preview is unavailable.',503);
        $d=json_decode(file_get_contents($p),true,8,JSON_THROW_ON_ERROR);
        if(!is_array($d)||!is_int($d['expires']??null)||$d['expires']<=time()||!is_string($d['hash']??null)||!is_string($d['generation']??null))throw new InputError('The controlled preview has expired.',503);
        return $d;
    }
    public function session(): void {
        if(session_status()===PHP_SESSION_ACTIVE)return;
        if(!isset($_COOKIE['__Secure-CareLogicPreview']))$this->app['state']->transaction(function(array &$s){State::rate($s,'preview-session-global',120,60);State::rate($s,$this->app['state']->key('preview-session:'.($_SERVER['REMOTE_ADDR']??'')),20,60);});
        ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');ini_set('session.use_trans_sid','0');
        session_save_path($this->app['runtime'].'/preview-sessions');session_name('__Secure-CareLogicPreview');
        session_set_cookie_params(['lifetime'=>0,'path'=>self::PREFIX,'domain'=>'','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);
        if(!session_start())throw new \RuntimeException('session_start');
        $_SESSION['csrf']??=bin2hex(random_bytes(32));
    }
    public function csrf(): string {$this->session();return $_SESSION['csrf'];}
    public function checkCsrf(string $csrf): void {
        if(!hash_equals($this->csrf(),$csrf))throw new InputError('The preview session could not be verified. Sign in again.',403);
    }
    public function requireAuthenticated(): void {
        $this->session();$d=$this->auth();
        $binding=$this->app['state']->key('preview-ip:'.($_SERVER['REMOTE_ADDR']??''));
        if(!is_string($_SESSION['generation']??null)||!hash_equals($d['generation'],$_SESSION['generation'])||!hash_equals($binding,$_SESSION['binding']??'')||time()-($_SESSION['last']??0)>1200)throw new InputError('Sign in to the controlled preview.',401);
        $_SESSION['last']=time();
    }
    public function login(string $password,string $csrf): void {
        $this->session();$this->checkCsrf($csrf);
        if(($_SERVER['HTTP_ORIGIN']??'')!==self::ORIGIN)throw new InputError('Invalid preview login origin.',403);
        $this->app['state']->transaction(function(array &$s){State::rate($s,$this->app['state']->key('preview-login:'.($_SERVER['REMOTE_ADDR']??'')),5,60);});
        $lock=fopen($this->app['runtime'].'/preview-auth.lock','c+');if(!$lock||!flock($lock,LOCK_EX))throw new \RuntimeException('preview_lock');
        try{
            $d=$this->auth();if(strlen($password)>100||$d['claimed']!==false||!password_verify($password,$d['hash']))throw new InputError('Preview login failed or the single-use password was already used.',401);
            $d['claimed']=true;self::write($this->app['runtime'],$d);session_regenerate_id(true);
            $_SESSION=['generation'=>$d['generation'],'binding'=>$this->app['state']->key('preview-ip:'.($_SERVER['REMOTE_ADDR']??'')),'last'=>time(),'csrf'=>bin2hex(random_bytes(32))];
        }finally{flock($lock,LOCK_UN);fclose($lock);}
    }
    public function logout(): void {
        $this->session();$_SESSION=[];session_destroy();setcookie(session_name(),'', ['expires'=>time()-3600,'path'=>self::PREFIX,'domain'=>'','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);
    }
    public function relay(?callable $transport=null): array {
        $this->requireAuthenticated();$this->checkCsrf($_SERVER['HTTP_X_CARELOGIC_PREVIEW_CSRF']??'');
        $method=$_SERVER['REQUEST_METHOD']??'';$action=$_GET['action']??'';
        if($method==='POST'&&($_SERVER['HTTP_ORIGIN']??'')!==self::ORIGIN)throw new InputError('Invalid preview submission origin.',403);
        if(($method==='GET'&&$action!=='challenge')||!in_array($method,['GET','POST'],true)||($method==='POST'&&$action!==''))throw new InputError('Unsupported preview request.',405);
        $fields=null;
        if($method==='POST'){
            if((int)($_SERVER['CONTENT_LENGTH']??0)>3145728)throw new InputError('Submission exceeds 3 MB.',413);
            $keys=array_keys($_POST);sort($keys);if($keys!==['application','securityToken','website']||array_keys($_FILES)!==['resume'])throw new InputError('Invalid preview fields.');
            foreach($_POST as $v)if(!is_string($v))throw new InputError('Invalid preview fields.');
            if(strlen($_POST['application'])>90000)throw new InputError('Application data is too large.');
            $file=$_FILES['resume'];if(($file['error']??-1)!==UPLOAD_ERR_OK||!is_string($file['tmp_name']??null)||!is_uploaded_file($file['tmp_name'])||filesize($file['tmp_name'])>2097152||realpath(dirname($file['tmp_name']))!==realpath($this->app['runtime'].'/uploads'))throw new InputError('Attach a resume of up to 2 MB.',413);
            // The canonical endpoint performs the complete schema/file validation.
            $ext=strtolower(pathinfo($file['name'],PATHINFO_EXTENSION));$types=['pdf'=>'application/pdf','doc'=>'application/msword','docx'=>'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
            if(!isset($types[$ext])||$file['type']!==$types[$ext])throw new InputError('Use a PDF, DOC or DOCX resume.');
            $fields=['application'=>$_POST['application'],'securityToken'=>$_POST['securityToken'],'website'=>$_POST['website'],'resume'=>new \CURLFile($file['tmp_name'],$types[$ext],'resume.'.$ext)];
        }
        // Fixed destination, fixed upstream Origin, fixed headers. Never a general proxy.
        $headers=array_merge(['Origin: https://carelogichealth.com'],(new TestAuth($this->app['runtime']))->previewHeaders($this));
        session_write_close();
        $url=self::ORIGIN.'/'.($method==='GET'?'?action=challenge':'');
        // The optional callable is dependency injection for local tests only;
        // the public route always uses this fixed HTTPS cURL transport.
        $transport??=static function($url,$method,$headers,$fields):array{
        $ch=curl_init($url);
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>120,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_HTTPHEADER=>$headers]);
        if($fields!==null)curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$fields]);
        $body=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);curl_close($ch);
        return [$body,$status];};
        [$body,$status]=$transport($url,$method,$headers,$fields);
        if(!is_string($body)||$status<200||$status>=600)throw new InputError('The preview could not confirm a response. Check the inbox before retrying.',502);
        try{$data=json_decode($body,true,32,JSON_THROW_ON_ERROR);}catch(\Throwable){throw new InputError('The preview received an unexpected response. Check the inbox before retrying.',502);}
        // Whitelist response keys: no upstream headers or tester credentials reach the browser.
        $safe=[];foreach(['token','expiresIn','accepted','message','errors','reference','acknowledgmentAccepted'] as $key)if(array_key_exists($key,$data))$safe[$key]=$data[$key];
        return [$status,$safe];
    }
}
