<?php
declare(strict_types=1);
$preview=require dirname(__DIR__,2).'/carelogic-private/preview/bootstrap.php';$preview->requireAuthenticated();
if($_SERVER['REQUEST_METHOD']!=='POST')throw new CareLogic\InputError('POST required.',405);$preview->checkCsrf($_SERVER['HTTP_X_CARELOGIC_PREVIEW_CSRF']??'');$preview->logout();header('Content-Type: application/json');echo '{"loggedOut":true}';
