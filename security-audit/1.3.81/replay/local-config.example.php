<?php
define('DB_NAME','synthetic');define('DB_USER','synthetic');define('DB_PASSWORD','');define('DB_HOST','localhost');
define('DB_CHARSET','utf8mb4');define('DB_COLLATE','');$table_prefix='aud_';
define('DB_PATH',dirname(__DIR__).'/audit.sqlite');
define('WP_HTTP_BLOCK_EXTERNAL',true);define('DISABLE_WP_CRON',true);define('AUTOMATIC_UPDATER_DISABLED',true);
define('WP_DEBUG',false);define('WP_DEBUG_LOG',true);define('WP_ENVIRONMENT_TYPE','local');
define('WP_HOME','http://localhost:8080');define('WP_SITEURL',WP_HOME);
if(!defined('ABSPATH')) define('ABSPATH',__DIR__.'/');
require_once ABSPATH.'wp-settings.php';
