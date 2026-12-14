<?php
$_SERVER['HTTP_HOST']='localhost:8080';$_SERVER['REQUEST_URI']='/';
require '/tmp/wp/wp-load.php';
if (PHP_SAPI!=='cli'||wp_get_environment_type()!=='local') exit(2);
wp_set_current_user(1);
$xml=file_get_contents('gap.gpx');
$xml=str_replace('</ele>', '</ele><time>2026-01-01T12:00:00Z</time>',$xml);
$file=tempnam(sys_get_temp_dir(),'media');
file_put_contents($file,$xml);
$up=apply_filters('wp_handle_upload_prefilter',['name'=>'sample.gpx','size'=>filesize($file),'tmp_name'=>$file,'error'=>0]);
$clean=file_get_contents($file);
unlink($file);
if(!empty($up['error']) || str_contains($clean,'<time') || substr_count($clean,'<trkseg>')!==2) exit(1);
$r=wp_upload_bits($up['name'],null,$clean);
if(!empty($r['error'])) exit(1);
$points=tourbook_gpx_points($r['file']);
if(abs($points[0][0]-46.2)>.000001 || count($points)!==160) exit(1);
echo "Unattached upload prefilter then wp_upload_bits. Two segments, no time, untrimmed first coordinate 46.2\n";
echo $r['url'].' '.hash_file('sha256',$r['file'])."\n";
