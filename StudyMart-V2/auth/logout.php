<?php
require_once __DIR__ . '/../config/security.php';
require_post();
$_SESSION=[];
$params=session_get_cookie_params();
setcookie(session_name(),'', ['expires'=>time()-3600,'path'=>$params['path'],'domain'=>$params['domain'],'secure'=>$params['secure'],'httponly'=>true,'samesite'=>'Lax']);
session_destroy();
redirect_to('index.php');
