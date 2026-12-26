<?php
declare(strict_types=1);
namespace CareLogic;
final class Pdf {
    public static function html(array $d,string $reference,?callable $format=null): string {
        $esc=fn(string $s)=>htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
        $format??=$esc;
        $h='<html><head><meta charset="utf-8"><style>@font-face{font-family:CareLogic;src:url("NotoSans-Regular.ttf")}@page{size:letter;margin:85pt 48pt 60pt}body{font-family:CareLogic;font-size:10pt;color:#4f5e6e;line-height:1.45}header{position:fixed;top:-65pt;left:-48pt;right:-48pt;height:28pt;background:#071D49;color:white;padding:8pt 48pt;font-size:16pt}.tag{position:fixed;top:-12pt;color:#078B9A;font-size:8pt}h2{font-size:14pt;color:#078B9A;margin-top:20pt;page-break-after:avoid}.label{font-size:8pt;color:#071D49;margin-top:8pt;page-break-after:avoid}.value{white-space:pre-wrap;overflow-wrap:break-word;margin-bottom:8pt}footer{position:fixed;bottom:-38pt;border-top:1px solid #d1e0e0;padding-top:8pt;font-size:8pt}.agreement{margin:10pt 0}</style></head><body><header>CareLogic Health Services LLC</header><div class="tag">EMPLOYMENT APPLICATION | COMPASSION IN EVERY TOUCH</div><footer>CONFIDENTIAL - Authorized hiring staff only</footer>';
        $h=str_replace('h2{font-size:14pt;','h2{font-weight:normal;font-size:14pt;',$h);
        $field=function(string $label,string $value)use(&$h,$esc,$format){$h.='<div class="label">'.$esc(mb_strtoupper($label)).'</div><div class="value">'.$format($value!==''?$value:'Not provided').'</div>';};
        $section=function(string $title)use(&$h,$esc){$h.='<h2>'.$esc($title).'</h2>';};
        $field('Application reference',$reference);$field('Applicant-signed date (UTC)',$d['submittedAt']);
        $section('1. Personal Information');
        foreach(['fullName'=>'Full name','email'=>'Email','phone'=>'Phone','address'=>'Residential address','position'=>'Position applied for','employmentType'=>'Employment type','startDate'=>'Available start date'] as $k=>$label)$field($label,$d['personal'][$k]);
        $section('2. Education and Qualifications');foreach(['education'=>'Education history','licenses'=>'Professional licenses and certifications','skills'=>'Relevant skills and training','equipment'=>'Equipment experience'] as $k=>$label)$field($label,$d['qualifications'][$k]);
        $section('3. Employment History');$field('Permission to contact current employer',$d['history']['contactCurrent']);$field('No previous employment',$d['history']['noPreviousEmployment']?'Yes':'No');
        foreach($d['history']['employers'] as $i=>$e){$field('Employer '.($i+1),$e['employer']);foreach(['jobTitle'=>'Job title','responsibilities'=>'Responsibilities','from'=>'From','to'=>'To','supervisor'=>'Supervisor','supervisorEmail'=>'Supervisor email','supervisorPhone'=>'Supervisor phone','reason'=>'Reason for leaving / seeking change'] as $k=>$label)$field($label,$k==='to'&&$e['current']?'Present':$e[$k]);$field('Current employer',$e['current']?'Yes':'No');}
        $section('4. Availability and References');$field('Preferred weekly hours',(string)$d['availability']['weeklyHours']);
        foreach(Validation::DAYS as $day){$shifts=[];foreach(Validation::SHIFTS as $shift)if(in_array("$day:$shift",$d['availability']['slots'],true))$shifts[]=$shift;$field($day,implode(', ',$shifts)?:'Not available');}
        $field('Transportation arrangements',$d['availability']['transportation']);foreach($d['availability']['references'] as $i=>$r){$field('Professional reference '.($i+1),$r['name']);foreach(['relationship','company','email','phone'] as $k)$field(ucfirst($k),$r[$k]);}
        $section('5. Applicant Certification and Electronic Signature');foreach([Validation::CERTIFICATION,Validation::PRIVACY,Validation::SIGNATURE] as $text)$h.='<div class="agreement">'.$format($text).'</div>';
        $field('Certification / privacy consent / signature agreement','All three agreement checkboxes selected by applicant.');$field('Typed electronic signature',$d['signature']);$field('Notice version',$d['noticeVersion']);
        return $h.'<p>This application does not authorize background checks, medical screening, or release of sensitive screening information.</p></body></html>';
    }
    public static function generate(array $data,string $reference,string $workspace): string {
        $assets=realpath(__DIR__.'/../assets');
        $font=\FontLib\Font::load($assets.'/NotoSans-Regular.ttf');$font->parse();$map=$font->getUnicodeCharMap();$widths=$font->getData('hmtx');$units=$font->getData('head','unitsPerEm');$font->close();
        foreach(mb_str_split(json_encode($data,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)) as $ch){$cp=mb_ord($ch);if($cp>=32&&!isset($map[$cp]))throw new InputError('A character is not supported by our PDF font. Please contact our team for an accessible application method.');}
        // Font metrics contain only the bundled font, never applicant content.
        // A stable private cache also avoids upstream static font-path reuse bugs.
        $fontCache=dirname($workspace,2).'/fonts';if(!is_dir($fontCache))mkdir($fontCache,0700,true);
        $lock=fopen($fontCache.'/font.lock','c+');if(!$lock||!flock($lock,LOCK_EX))throw new \RuntimeException('font_lock');
        try{
        $o=new \Dompdf\Options();$o->setIsRemoteEnabled(false);$o->setIsPhpEnabled(false);$o->setIsJavascriptEnabled(false);$o->setChroot([$assets]);$o->setTempDir($workspace);$o->setFontDir($fontCache);$o->setFontCache($fontCache);$o->setIsFontSubsettingEnabled(true);
        // Explicit measured breaks prevent long applicant words or consent lines
        // from extending beyond the printable area in different PDF engines.
        $format=static function(string $value)use($map,$widths,$units):string{
            $lines=[];$line='';$width=0;
            foreach(mb_str_split(str_replace(["\r\n","\r","\t"],["\n","\n",'    '],$value)) as $ch){
                if($ch==="\n"){$lines[]=$line;$line='';$width=0;continue;}
                $w=($widths[$map[mb_ord($ch)]??0][0]??0)*10/$units;
                if($width+$w>470){$space=mb_strrpos($line,' ');if($space!==false){$lines[]=mb_substr($line,0,$space);$line=mb_substr($line,$space+1);$width=0;foreach(mb_str_split($line) as $c)$width+=($widths[$map[mb_ord($c)]??0][0]??0)*10/$units;}else{$lines[]=$line;$line='';$width=0;}}
                $line.=$ch;$width+=$w;
            }
            $lines[]=$line;return implode('<br>',array_map(static fn($s)=>htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'),$lines));
        };
        $pdf=new \Dompdf\Dompdf($o);$pdf->setBasePath($assets.'/');$pdf->loadHtml(self::html($data,$reference,$format),'UTF-8');$pdf->setPaper('letter');$pdf->render();
        $pdf->getCanvas()->page_text(465,756,'Page {PAGE_NUM} of {PAGE_COUNT}',null,8,[.31,.37,.43]);
        return $pdf->output();
        }finally{flock($lock,LOCK_UN);fclose($lock);}
    }
}
