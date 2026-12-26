<?php
declare(strict_types=1);
$preview=require dirname(__DIR__,2).'/carelogic-private/preview/bootstrap.php';$preview->requireAuthenticated();header('Content-Type: application/json');
echo json_encode(['csrf'=>$preview->csrf()]);
