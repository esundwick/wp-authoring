<?php
$_SERVER['REQUEST_URI']='/.local/backups/original.sqlite';
ob_start();
if(!file_exists(dirname(__DIR__).'/scripts/dev-router.php')){fwrite(STDERR,"FAIL: private-file router missing\n");exit(1);}
require dirname(__DIR__).'/scripts/dev-router.php';
