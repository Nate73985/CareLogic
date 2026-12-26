<?php
declare(strict_types=1);
$preview=require dirname(__DIR__,2).'/carelogic-private/preview/bootstrap.php';[$status,$data]=$preview->relay();http_response_code($status);header('Content-Type: application/json');echo json_encode($data,JSON_INVALID_UTF8_SUBSTITUTE);
