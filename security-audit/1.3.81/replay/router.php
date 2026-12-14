<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if(is_file($_SERVER['DOCUMENT_ROOT'].$path) || (is_dir($_SERVER['DOCUMENT_ROOT'].$path) && $path!='/')) return false;
require '/tmp/wp/index.php';
