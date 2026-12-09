<?php
$_SERVER['HTTP_HOST']='localhost:8080';
require '/tmp/wp/wp-load.php';
require_once ABSPATH.'wp-admin/includes/image.php'; require_once ABSPATH.'wp-admin/includes/file.php'; wp_set_current_user(1);
delete_option('tourbook_design'); // start from the defaults: an earlier run may have left a stored date format (the design settings are cached per request)
$fails=0; function ok($n,$c){global $fails; echo ($c?'PASS ':'FAIL ').$n."\n"; if(!$c)$fails++;}
// Needs fixtures /tmp/fx/gps.jpg, gps.png, base.webp (see tests/README in the thread notes: JPEG with EXIF GPS + orientation 6, PNG with eXIf, WebP).
// --- plain strip
foreach(['jpg','png'] as $e){
  $f="/tmp/fx/t.$e"; copy("/tmp/fx/gps.$e",$f);
  $raw=file_get_contents($f);
  ok("$e fixture has GPS data", false!==stripos($raw,'GPSLatitude') || false!==strpos($raw,'eXIf') || ($e=='jpg' && true===tourbook_image_has_location($f)));
  ok("$e stripped", tourbook_strip_plain($f));
  $c=file_get_contents($f);
  ok("$e no GPS text left", false===stripos($c,'GPSLatitude') && false!==@getimagesizefromstring($c));
  if($e=='jpg'){
    ok('jpg exif has no GPS', false===tourbook_image_has_location($f));
    $x=@exif_read_data($f); ok('jpg orientation kept (6)', isset($x['Orientation']) && 6==$x['Orientation']);
    ok('jpg junk after EOI cut', substr_count($c,"\xff\xd9")===1 && strlen($c)<strlen($raw)-100);
    ok('jpg still decodes', false!==imagecreatefromstring($c));
  }
}
copy('/tmp/fx/base.webp','/tmp/fx/t.webp'); ok('webp stripped & decodes', tourbook_strip_plain('/tmp/fx/t.webp') && false!==imagecreatefromstring(file_get_contents('/tmp/fx/t.webp')));
file_put_contents('/tmp/fx/bad.jpg','\xff\xd8garbage'); ok('broken jpeg refused', false===tourbook_strip_plain('/tmp/fx/bad.jpg'));
// --- date (start from the default format, other runs may have changed the stored setting)
ok('date format default', '5 Dec 2026'===tourbook_date('2026-12-05'), tourbook_date_format());
update_option('tourbook_design',['date_fmt'=>'d.m.Y']); 
echo "(date fmt change needs fresh request)\n";
// --- private places
update_option('tourbook_priv',['locs'=>"47.0000, 8.0000, 500, home",'radius'=>500,'peaks'=>0,'archive'=>0]);
$pts=[]; for($i=0;$i<200;$i++){ $pts[]=[47.0+$i*0.0005,8.0,1000+$i,null]; }
$pub=tourbook_public_points($pts,0);
$near=array_filter($pub,fn($p)=>tourbook_haversine(47.0,8.0,$p[0],$p[1])*1000<500);
ok('no public point within 500 m of home (ski, no trim)', count($pub)>0 && !$near && count($pub)<200);
ok('first public point at the edge of the circle', tourbook_haversine(47.0,8.0,$pub[0][0],$pub[0][1])*1000>=500);
update_option('tourbook_priv',['locs'=>'','peaks'=>0,'archive'=>0]);
ok('without places nothing is cut', count(tourbook_public_points($pts,0))===200);
// --- names
$id=wp_insert_post(['post_type'=>'tour','post_title'=>'Test Piz','post_status'=>'draft','post_content'=>'<p>We went up. Then Hans said Marco was slow near Realp. Cold start in Winter.</p>']);
update_post_meta($id,'_tb_region','Realp');
$s=tourbook_name_suspects($id);
ok('names found (Hans, Marco)', in_array('Hans',$s)&&in_array('Marco',$s));
ok('region/sentence start not flagged', !in_array('Realp',$s) && !in_array('Then',$s) && !in_array('We',$s));
$r=wp_update_post(['ID'=>$id,'post_status'=>'publish']);
ok('publish held back as draft', 'draft'===get_post_status($id));
update_post_meta($id,'_tb_names_ok',tourbook_names_hash(tourbook_name_suspects($id)));
wp_update_post(['ID'=>$id,'post_status'=>'publish']);
ok('publishes after confirmation', 'publish'===get_post_status($id));
// --- gpx cleanup with legacy file
$legacy='<?xml version="1.0"?><gpx version="1.1" xmlns="http://www.topografix.com/GPX/1/1"><trk><trkseg>';
for($i=0;$i<120;$i++){$legacy.=sprintf('<trkpt lat="%.5F" lon="%.5F"><ele>%d</ele><time>2026-12-05T08:%02d:%02dZ</time></trkpt>',46.5+$i*0.0005,8.5,1500+$i,intdiv($i,60),$i%60);}
$legacy.='</trkseg></trk></gpx>';
$up=wp_upload_bits('legacy-track.gpx',null,$legacy);
$att=wp_insert_attachment(['post_mime_type'=>'application/gpx+xml','post_title'=>'legacy','post_status'=>'inherit'],$up['file'],$id);
update_post_meta($id,'_tb_gpx',$att); update_post_meta($id,'_tb_activity','ski');
$res=tourbook_cleanup_gpx();
ok('legacy file removed', 1===$res['legacy_removed'] && !file_exists($up['file']) && 'attachment'!==get_post_type($att));
ok('private copy kept', (bool)tourbook_raw_get($id));
$g=(int)get_post_meta($id,'_tb_gpx',true); $c=$g?file_get_contents(get_attached_file($g)):'';
ok('new public GPX has no times', $g && false===strpos($c,'<time') && substr_count($c,'<trkpt')>50);
// --- media cleanup batch
$fixture=wp_upload_bits('holiday.jpg',null,file_get_contents('/tmp/fx/gps.jpg'));
$aid=wp_insert_attachment(['post_mime_type'=>'image/jpeg','post_title'=>'h','post_status'=>'inherit'],$fixture['file']);
wp_update_attachment_metadata($aid,wp_generate_attachment_metadata($aid,$fixture['file']));
$b=tourbook_cleanup_media_batch(0,50);
ok('media batch finished', !$b['more']);
ok('library photo now clean', false===stripos(file_get_contents($fixture['file']),'GPSLatitude') && false===tourbook_image_has_location($fixture['file']));
foreach(tourbook_image_files($aid) as $f){ ok('size clean: '.basename($f), false===tourbook_image_has_location($f)); }
echo "$fails failed\n";
delete_option('tourbook_design'); // leave no stored setting behind
