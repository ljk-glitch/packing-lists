<?php
define('WP_INSTALLING',true);
$_SERVER['HTTP_HOST']='localhost:8080';$_SERVER['SERVER_PROTOCOL']='HTTP/1.1';$_SERVER['REQUEST_URI']='/';$_SERVER['SERVER_NAME']='localhost';
require '/tmp/wp/wp-load.php';
require_once ABSPATH.'wp-admin/includes/upgrade.php';
require_once ABSPATH.'wp-admin/includes/plugin.php';
wp_install('Local fixture','fixture','fixture@example.invalid',true,'',bin2hex(random_bytes(20)));
wp_set_current_user(1);
$r=activate_plugin('tourbook/tourbook.php');
if(is_wp_error($r))echo $r->get_error_message();
echo "wp=$wp_version theme=".get_template()." plugins=".implode(',',get_option('active_plugins'))."\n";
