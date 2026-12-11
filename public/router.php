<?php
// Router exclusivo del servidor de desarrollo; producción usa Apache.
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
if($path!=='/' && is_file(__DIR__.$path) && pathinfo($path,PATHINFO_EXTENSION)!=='php') return false;
require __DIR__.'/index.php';
