<?php
declare(strict_types=1);
namespace CareLogic;
use PHPMailer\PHPMailer\PHPMailer;
final class Mailer {
    public const OWNER = 'info@carelogichealth.com';
    public static function create(array $config): PHPMailer {
        $m=new PHPMailer(true);$m->isSMTP();$m->SMTPDebug=0;$m->Host=$config['host'];$m->Port=$config['port'];$m->SMTPAuth=true;$m->Username=$config['username'];$m->Password=$config['password'];
        $m->SMTPSecure=$config['encryption']==='starttls'?PHPMailer::ENCRYPTION_STARTTLS:PHPMailer::ENCRYPTION_SMTPS;
        $m->SMTPOptions=['ssl'=>['verify_peer'=>true,'verify_peer_name'=>true,'allow_self_signed'=>false,'crypto_method'=>STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT|STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT]];
        $m->Timeout=15;$m->getSMTPInstance()->Timelimit=30;$m->CharSet='UTF-8';$m->setFrom($config['from'],$config['name']);$m->isHTML(false);
        return $m;
    }
    public static function owner(array $config,array $d,string $reference,string $pdf,array $resume): void {
        $m=self::create($config);$m->addAddress(self::OWNER);$m->addReplyTo($d['personal']['email']);
        $m->Subject='New CareLogic Employment Application — '.$d['personal']['position'].' — '.$d['personal']['fullName'];
        $m->Body="A new employment application has been submitted through carelogichealth.com.\n\nApplicant Name: {$d['personal']['fullName']}\nPosition Applied For: {$d['personal']['position']}\nEmail: {$d['personal']['email']}\nPhone: {$d['personal']['phone']}\nSubmission Date (server UTC): ".gmdate('c')."\nReference: $reference\n\nAttachments: Completed Employment Application.pdf and Applicant Resume.\nConfidential: authorized hiring staff only. Open documents in protected viewers.";
        $m->addStringAttachment($pdf,'Completed Employment Application.pdf','base64','application/pdf');$m->addStringAttachment($resume['bytes'],$resume['filename'],'base64',$resume['type']);$m->send();
    }
    public static function acknowledge(array $config,array $d,string $reference): void {
        $m=self::create($config);$m->addAddress($d['personal']['email']);$m->addReplyTo(self::OWNER);$m->Subject='CareLogic employment application received';
        $m->Body="Thank you for applying to CareLogic Health Services LLC.\nYour application was accepted by our SMTP server for delivery to the hiring team. This does not guarantee inbox delivery, an interview or employment.\n\nReference: $reference\nContact info@carelogichealth.com with questions; do not send sensitive screening information.";$m->send();
    }
}
