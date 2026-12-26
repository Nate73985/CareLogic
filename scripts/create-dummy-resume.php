<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/backend-php/vendor/autoload.php';
$o=new Dompdf\Options();$o->setIsRemoteEnabled(false);$o->setIsPhpEnabled(false);$o->setIsJavascriptEnabled(false);
$pdf=new Dompdf\Dompdf($o);$pdf->setPaper('letter');
$pdf->loadHtml('<html><head><style>@page{margin:50pt}body{font-family:DejaVu Sans;font-size:11pt;color:#071D49;line-height:1.6}h1{font-size:23pt}h2{font-size:14pt;color:#078B9A}.notice{border:2px solid #078B9A;padding:12pt;margin-bottom:25pt}</style></head><body><div class="notice">SYNTHETIC TEST ONLY - NOT AN EMPLOYMENT APPLICATION</div><h1>CareLogic Setup Test</h1><h2>Dummy resume for attachment verification</h2><p>This document contains fictional information solely for testing the CareLogic employment application upload and email workflow.</p><h2>Demonstration experience</h2><p>Example Community Care<br>Care assistant, May 2024 - January 2026<br>Demonstrated daily-routine support, communication, and appointment coordination.</p><h2>Demonstration education and skills</h2><p>Example College - Home Care Certificate, 2025.<br>Care coordination, respectful communication, and mobility support.</p><h2>Test verification</h2><p>Compare the downloaded email attachment SHA-256 with the private Cron result. Do not use this dummy document for a real application.</p></body></html>');
$pdf->render();$bytes=$pdf->output();file_put_contents(dirname(__DIR__).'/backend-php/bin/dummy-resume.pdf',$bytes);
echo 'Synthetic dummy PDF created; bytes='.strlen($bytes).'; sha256='.hash('sha256',$bytes)."\n";
