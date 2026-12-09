<?php
$_SERVER['HTTP_HOST']='localhost:8080'; require '/tmp/wp/wp-load.php';
foreach(['image','file','media'] as $f) require_once ABSPATH."wp-admin/includes/$f.php";
wp_set_current_user(1);
$fails=0; function ok($n,$c){global $fails; echo ($c?'PASS ':'FAIL ').$n."\n"; if(!$c)$fails++;}
ok('webp supported', tourbook_webp_on());
copy('/tmp/fx/big.jpg','/tmp/fx/up1.jpg');
$tmp=['name'=>'IMG_9001.jpg','tmp_name'=>'/tmp/fx/up1.jpg','type'=>'image/jpeg','error'=>0,'size'=>filesize('/tmp/fx/up1.jpg')];
$aid=media_handle_sideload($tmp,0);
ok('sideload ok', !is_wp_error($aid)); if(is_wp_error($aid)){echo $aid->get_error_message()."\n";exit;}
$f=get_attached_file($aid); $m=wp_get_attachment_metadata($aid);
ok('stored as webp', 'image/webp'===get_post_mime_type($aid) && 'webp'===pathinfo($f,PATHINFO_EXTENSION));
[$w,$h]=getimagesize($f); ok("long edge <=3000 ($w x $h)", max($w,$h)===3000);
ok('rotated upright (portrait)', $h>$w);
ok('no unscaled original, no -scaled', empty($m['original_image']) && false===strpos($f,'-scaled'));
$allwebp=true; foreach($m['sizes'] as $k=>$s){ if(!preg_match('/\.webp$/',$s['file'])) $allwebp=false; }
ok('all sizes webp ('.count($m['sizes']).')', $allwebp && count($m['sizes'])>=3);
foreach(tourbook_image_files($aid) as $x){ if(false!==tourbook_image_has_location($x) ) {ok('GPS in '.basename($x),false);} }
ok('no GPS in any file', !array_filter(tourbook_image_files($aid), fn($x)=>false!==tourbook_image_has_location($x)));
ok('orig jpg removed', !file_exists(dirname($f).'/IMG_9001.jpg'));
// existing conversion
copy('/tmp/fx/big.jpg','/tmp/fx/old.jpg');
add_filter('tourbook_webp_on','__return_false');
$up=wp_upload_bits('old-holiday.jpg',null,file_get_contents('/tmp/fx/old.jpg'));
remove_filter('wp_handle_upload', 'x'); 
$old=wp_insert_attachment(['post_mime_type'=>'image/jpeg','post_title'=>'old','post_status'=>'inherit'],$up['file']);
wp_update_attachment_metadata($old,wp_generate_attachment_metadata($old,$up['file']));
remove_filter('tourbook_webp_on','__return_false');
$om=wp_get_attachment_metadata($old); $url=wp_get_attachment_url($old);
$sz=wp_get_attachment_image_src($old,'medium')[0];
$pid=wp_insert_post(['post_title'=>'Home','post_status'=>'publish','post_type'=>'page','post_content'=>'<img src="'.$url.'"><img src="'.$sz.'">']);
update_post_meta($pid,'_elementor_data',wp_slash(wp_json_encode([['settings'=>['image'=>['id'=>$old,'url'=>$url]]]])));
echo "old: ".basename(get_attached_file($old)).' '.($om['original_image']??'-')."\n";
ok('converted', 'converted'===tourbook_convert_existing($old));
$nf=get_attached_file($old); $nu=wp_get_attachment_url($old);
[$nw,$nh]=getimagesize($nf); ok("now webp <=3000 ($nw x $nh)", 'webp'===pathinfo($nf,PATHINFO_EXTENSION) && max($nw,$nh)<=3000);
$c=get_post_field('post_content',$pid); 
ok('page content links updated', false!==strpos($c,basename($nu)) && false===strpos($c,'old-holiday.jpg') && false===strpos($c,'old-holiday-scaled.jpg'));
$e=get_post_meta($pid,'_elementor_data',true);
ok('elementor data links updated (escaped)', false!==strpos($e,'old-holiday') && 0===preg_match('/old-holiday[^"]*\.jpe?g/',$e) && false!==strpos($e,'.webp'));
ok('old jpeg files deleted', !file_exists($up['file']) && !file_exists(dirname($up['file']).'/old-holiday-scaled.jpg'));
ok('clean mark', tourbook_image_marked_clean($old));
echo "$fails failed\n";
