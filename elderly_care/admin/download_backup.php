<?php
require_once '../includes/config.php';
requireRole('admin');
$file=basename($_GET['file']??'');
if(!$file||!preg_match('/^backup_[\d_-]+\.sql$/',$file)) die('Invalid file');
$path=__DIR__.'/../backups/'.$file;
if(!file_exists($path)) die('File not found');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="'.$file.'"');
header('Content-Length: '.filesize($path));
readfile($path); exit;
