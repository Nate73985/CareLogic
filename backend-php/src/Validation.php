<?php
declare(strict_types=1);
namespace CareLogic;

/** Mirrors src/lib/employment-schema.ts; parity fixtures exercise both validators. */
final class Validation {
    public const NOTICE = '2026-11-employment-v1';
    public const CERTIFICATION = 'I certify that the information in this application is accurate and complete to the best of my knowledge. I understand that submitting an application does not guarantee an interview or employment.';
    public const PRIVACY = 'I have read the applicant privacy notice and agree that CareLogic may process this application and contact me about employment opportunities.';
    public const SIGNATURE = 'I agree that typing my full name below and selecting this checkbox is my electronic signature on this employment application.';
    public const DAYS = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
    public const SHIFTS = ['Morning','Afternoon','Evening','Overnight'];
    private array $errors = [];
    private function fail(string $path, string $message = 'Please check this field.'): void { $this->errors[] = ['path'=>$path,'message'=>$message]; }
    private function object(mixed $v, array $keys, string $path): array {
        if (!is_array($v) || array_is_list($v) || array_diff(array_keys($v), $keys) || array_diff($keys, array_keys($v))) {
            $this->fail($path, 'Invalid or missing application fields.'); return [];
        }
        return $v;
    }
    private function text(mixed $v, string $p, int $max=200, bool $required=false, bool $single=false): string {
        if (!is_string($v) || !mb_check_encoding($v, 'UTF-8')) { $this->fail($p); return ''; }
        $v=trim($v);
        // JavaScript string length is UTF-16 code units, not UTF-8 bytes.
        if (strlen(mb_convert_encoding($v,'UTF-16LE','UTF-8'))/2>$max || ($required && $v==='') || preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/u',$v) || ($single && preg_match('/[\r\n]/',$v))) $this->fail($p);
        return $v;
    }
    private function email(mixed $v,string $p,bool $optional=false): string {
        $s=$this->text($v,$p,200,!$optional,true);
        if ($s!=='' && !filter_var($s,FILTER_VALIDATE_EMAIL)) $this->fail($p,'Enter a valid email address.');
        return $s;
    }
    private function phone(mixed $v,string $p,bool $optional=false): string {
        $s=$this->text($v,$p,40,!$optional);
        if ($s!=='' && (!preg_match('/^[+()\d\s.\-x]+$/iu',$s) || strlen(preg_replace('/\D/','',$s))<7)) $this->fail($p,'Enter a valid phone number.');
        return $s;
    }
    private function bool(mixed $v,string $p): bool { if(!is_bool($v)) $this->fail($p); return $v===true; }
    private function choice(mixed $v,array $options,string $p): string { if(!in_array($v,$options,true)) {$this->fail($p);return '';} return $v; }
    private function list(mixed $v,string $p,int $min,int $max): array {
        if(!is_array($v)||!array_is_list($v)||count($v)<$min||count($v)>$max){$this->fail($p);return [];}
        return $v;
    }
    public function validate(mixed $input): array {
        $this->errors=[];
        $d=$this->object($input,['personal','qualifications','history','availability','certified','privacyConsent','signatureAgreement','signature','noticeVersion','submittedAt'],'application');
        $p=$this->object($d['personal']??null,['fullName','email','phone','address','position','employmentType','startDate'],'personal');
        $personal=['fullName'=>$this->text($p['fullName']??null,'personal.fullName',120,true,true),'email'=>$this->email($p['email']??null,'personal.email'),'phone'=>$this->phone($p['phone']??null,'personal.phone'),'address'=>$this->text($p['address']??null,'personal.address',500,true),'position'=>$this->text($p['position']??null,'personal.position',120,true,true),'employmentType'=>$this->choice($p['employmentType']??null,['Full-time','Part-time','Temporary'],'personal.employmentType'),'startDate'=>$this->text($p['startDate']??null,'personal.startDate',10,true)];
        $date=\DateTimeImmutable::createFromFormat('!Y-m-d',$personal['startDate']);
        if(!$date||$date->format('Y-m-d')!==$personal['startDate']||$personal['startDate']<'1900-01-01'||$personal['startDate']>'2200-12-31')$this->fail('personal.startDate');
        $q=$this->object($d['qualifications']??null,['education','licenses','skills','equipment'],'qualifications');$qual=[];
        foreach(['education'=>3000,'licenses'=>2000,'skills'=>3000,'equipment'=>2000] as $k=>$max)$qual[$k]=$this->text($q[$k]??null,"qualifications.$k",$max,$k==='education');
        $h=$this->object($d['history']??null,['noPreviousEmployment','employers','contactCurrent'],'history');
        $history=['noPreviousEmployment'=>$this->bool($h['noPreviousEmployment']??null,'history.noPreviousEmployment'),'employers'=>[],'contactCurrent'=>$this->choice($h['contactCurrent']??null,['Yes','No','Not applicable'],'history.contactCurrent')];
        foreach($this->list($h['employers']??null,'history.employers',0,6) as $i=>$raw){
            $base="history.employers.$i";$e=$this->object($raw,['employer','jobTitle','responsibilities','from','to','current','supervisor','supervisorEmail','supervisorPhone','reason'],$base);$out=[];
            foreach(['employer'=>200,'jobTitle'=>200,'responsibilities'=>2500,'from'=>7,'to'=>7,'supervisor'=>200,'reason'=>1000] as $k=>$max)$out[$k]=$this->text($e[$k]??null,"$base.$k",$max,in_array($k,['employer','jobTitle','responsibilities','from'],true));
            $out['current']=$this->bool($e['current']??null,"$base.current");$out['supervisorEmail']=$this->email($e['supervisorEmail']??null,"$base.supervisorEmail",true);$out['supervisorPhone']=$this->phone($e['supervisorPhone']??null,"$base.supervisorPhone",true);
            foreach(['from','to'] as $k)if(($out[$k]!==''||$k==='from')&&!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D',$out[$k]))$this->fail("$base.$k");
            if($out['from']<'1900-01'||$out['from']>gmdate('Y-m'))$this->fail("$base.from");
            if((!$out['current']&&!$out['to'])||($out['to']!==''&&$out['to']<$out['from']))$this->fail("$base.to");
            if(!$out['current']&&!$out['reason'])$this->fail("$base.reason");
            if($out['current']&&$history['contactCurrent']==='Not applicable')$this->fail('history.contactCurrent');
            $history['employers'][]=$out;
        }
        if($history['noPreviousEmployment'] ? count($history['employers'])!==0 : count($history['employers'])===0)$this->fail('history.employers');
        $a=$this->object($d['availability']??null,['weeklyHours','slots','transportation','references'],'availability');
        $hours=$a['weeklyHours']??null;if(!is_int($hours)||$hours<1||$hours>80)$this->fail('availability.weeklyHours');
        $slots=$this->list($a['slots']??null,'availability.slots',1,28);$valid=[];foreach(self::DAYS as $day)foreach(self::SHIFTS as $shift)$valid[]="$day:$shift";
        $seen=[];foreach($slots as $slot){if(!is_string($slot)||!in_array($slot,$valid,true)||in_array($slot,$seen,true))$this->fail('availability.slots');$seen[]=$slot;}
        $availability=['weeklyHours'=>$hours,'slots'=>$slots,'transportation'=>$this->text($a['transportation']??null,'availability.transportation',1000),'references'=>[]];
        foreach($this->list($a['references']??null,'availability.references',1,3) as $i=>$raw){$base="availability.references.$i";$r=$this->object($raw,['name','relationship','company','email','phone'],$base);$ref=[];foreach(['name','relationship','company'] as $k)$ref[$k]=$this->text($r[$k]??null,"$base.$k",200,$k!=='company');$ref['email']=$this->email($r['email']??null,"$base.email",true);$ref['phone']=$this->phone($r['phone']??null,"$base.phone",true);if(!$ref['email']&&!$ref['phone'])$this->fail("$base.phone");$availability['references'][]=$ref;}
        foreach(['certified','privacyConsent','signatureAgreement'] as $k)if(($d[$k]??null)!==true)$this->fail($k,'Please confirm this agreement.');
        $signature=$this->text($d['signature']??null,'signature',120,true);
        if(mb_strtolower($signature)!==mb_strtolower($personal['fullName']))$this->fail('signature','Type your full name exactly as entered in Step 1.');
        if(($d['noticeVersion']??null)!==self::NOTICE)$this->fail('noticeVersion');
        $submitted=$this->text($d['submittedAt']??null,'submittedAt',40,true);
        if(!preg_match('/^(\d{4})-(\d{2})-(\d{2})T([01]\d|2[0-3]):([0-5]\d):([0-5]\d)(?:\.\d+)?Z$/D',$submitted,$parts)||!checkdate((int)($parts[2]??0),(int)($parts[3]??0),(int)($parts[1]??0)))$this->fail('submittedAt');
        if($this->errors)throw new InputError('Please check the highlighted application fields.',400,$this->errors);
        return ['personal'=>$personal,'qualifications'=>$qual,'history'=>$history,'availability'=>$availability,'certified'=>true,'privacyConsent'=>true,'signatureAgreement'=>true,'signature'=>$signature,'noticeVersion'=>self::NOTICE,'submittedAt'=>$submitted];
    }
}
