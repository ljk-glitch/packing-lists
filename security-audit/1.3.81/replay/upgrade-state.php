<?php
$_SERVER['HTTP_HOST']='localhost:8080';$_SERVER['REQUEST_URI']='/';
require_once '/tmp/wp/wp-load.php';
if ( PHP_SAPI !== 'cli' || wp_get_environment_type() !== 'local' ) exit( 2 );
echo "plugin ".TOURBOOK_VERSION."\n";
$ids = array_merge( [(int)file_get_contents('tmp/blocks')], get_option('audit_legacy') );
foreach ($ids as $pidCheck) {
 if (!get_post($pidCheck)) exit(1);
 echo "$pidCheck ".hash('sha256',get_post_field('post_content',$pidCheck,'raw')).' '.hash('sha256',get_post_meta($pidCheck,'_elementor_data',true)).' '.hash('sha256',wp_json_encode(tourbook_raw_get($pidCheck)))."\n";
}
echo "attachments ".get_post_meta($ids[0],'_tb_photos',true)."\n";
