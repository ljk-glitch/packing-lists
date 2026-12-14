<?php
$_SERVER['HTTP_HOST']='localhost:8080';$_SERVER['REQUEST_URI']='/';
require $argv[1].'/wp-load.php';
global $wpdb;echo "WordPress $wp_version theme ".get_template()." ".wp_get_theme()->get('Version')." plugin ".TOURBOOK_VERSION." Elementor ".ELEMENTOR_VERSION."\n";
echo "SQLite ".(new PDO('sqlite::memory:'))->query('select sqlite_version()')->fetchColumn()." image engine ".Imagick::getVersion()['versionString']."\n";
echo 'Tours '.$wpdb->get_var("SELECT count(*) FROM {$wpdb->posts} WHERE post_type='tour'")."\n";
foreach(['blocks','builder','old'] as $which){
 $id=(int)file_get_contents('tmp/'.$which);
 $post=get_post($id);$layout=get_post_meta($id,'_elementor_data',true);$file=get_attached_file(get_post_meta($id,'_tb_gpx',true));
 echo json_encode([$which,$post->post_status,hash('sha256',$post->post_content),hash('sha256',$layout),boolval(str_contains($layout,'Local edit verified')),count((array)tourbook_raw_get($id)),$file&&is_readable($file)?hash_file('sha256',$file):'missing'])."\n";
}
foreach(tourbook_photo_ids(get_post_meta((int)file_get_contents('tmp/blocks'),'_tb_photos',true)) as $a){echo "photo $a ".hash_file('sha256',get_attached_file($a))."\n";}
echo "seen ".json_encode(array_keys(tourbook_seen()))."\n";
