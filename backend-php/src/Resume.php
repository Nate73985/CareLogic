<?php
declare(strict_types=1);
namespace CareLogic;
final class Resume {
    public static function validate(array $file,int $max): array {
        if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)throw new InputError('Attach a resume of up to 2 MB.',413);
        $path=$file['tmp_name']??'';
        if(!is_string($path)||!is_file($path))throw new InputError('Attach your resume.');
        $size=filesize($path);if(!$size||$size>$max)throw new InputError('Upload a resume no larger than 2 MB.',413);
        $ext=strtolower(pathinfo((string)($file['name']??''),PATHINFO_EXTENSION));
        $types=['pdf'=>'application/pdf','doc'=>'application/msword','docx'=>'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        if(!isset($types[$ext])||($file['type']??'')!==$types[$ext])throw new InputError('Resume filename and file type must match PDF, DOC or DOCX.');
        $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($path);
        $allowed=['pdf'=>['application/pdf'],'doc'=>['application/msword','application/x-ole-storage','application/CDFV2','application/vnd.ms-office'],'docx'=>[$types['docx'],'application/zip']];
        if(!in_array($mime,$allowed[$ext],true))throw new InputError('The resume content does not match its file type.');
        $bytes=file_get_contents($path);if($bytes===false)throw new \RuntimeException('resume_read');
        if($ext==='pdf'){
            // Decode PDF name escapes before screening executable/embedded actions.
            $names=preg_replace_callback('/#([a-f0-9]{2})/i',fn($m)=>chr(hexdec($m[1])),$bytes);
            if(!str_starts_with($bytes,'%PDF-')||!str_contains($bytes,'%%EOF')||preg_match('~/\s*(JavaScript|JS|Launch|EmbeddedFile|OpenAction|AA|Encrypt)\b~',$names))throw new InputError('Use an unencrypted PDF without scripts, actions or embedded files.');
            try{$pdf=(new \Smalot\PdfParser\Parser())->parseContent($bytes);$pages=count($pdf->getPages());if($pages<1||$pages>100)throw new \RuntimeException();}catch(\Throwable){throw new InputError('Use a valid, unencrypted PDF of at most 100 pages.');}
        }elseif($ext==='doc'){
            $text=mb_convert_encoding($bytes,'UTF-8','UTF-16LE');
            if(strlen($bytes)<512||substr($bytes,0,8)!==hex2bin('d0cf11e0a1b11ae1')||!in_array(ord($bytes[30]),[9,12],true)||!str_contains($text,'WordDocument')||preg_match('/VBA|_VBA_PROJECT|Macros/i',$text))throw new InputError('Use a valid macro-free Word DOC resume.');
        }else{
            $zip=new \ZipArchive();if($zip->open($path)!==true)throw new InputError('Invalid DOCX archive.');
            try{
                if($zip->numFiles<1||$zip->numFiles>1500)throw new InputError('DOCX archive is too complex.');
                $total=0;
                for($i=0;$i<$zip->numFiles;$i++){
                    $s=$zip->statIndex($i);if(!$s)throw new InputError('Invalid DOCX archive.');$total+=$s['size'];
                    if($s['size']>4194304||$total>8388608||($s['encryption_method']??0)!==0||str_contains($s['name'],'..')||str_starts_with($s['name'],'/')||str_contains($s['name'],'\\')||preg_match('~vbaProject|word/embeddings~i',$s['name']))throw new InputError('Use a macro-free DOCX without encryption or embedded files (expanded limit 8 MB).');
                }
                $typesXml=$zip->getFromName('[Content_Types].xml');$xml=$zip->getFromName('word/document.xml');
                if(!$typesXml||!$xml||!str_contains($typesXml,'application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml')||str_contains($typesXml,'macroEnabled')||preg_match('/<!DOCTYPE|<!ENTITY/i',$typesXml.$xml))throw new InputError('Invalid or unsupported DOCX resume.');
            }finally{$zip->close();}
        }
        return ['bytes'=>$bytes,'filename'=>'resume.'.$ext,'type'=>$types[$ext]];
    }
}
