<?php
$_SERVER['HTTP_HOST']='localhost:8080';$_SERVER['REQUEST_URI']='/';
require '/tmp/wp/wp-load.php';
require_once ABSPATH.'wp-admin/includes/plugin.php';wp_set_current_user(1);
function report(){
 $story=tourbook_stage_markup();$story=str_replace(['dd.mm.yyyy','section title','Write what happened on this stage: the way, the weather, the people, the views. Press Enter for a new paragraph; add photos or a gallery wherever you want them.'],['03.06.2026','the upper ridge','We followed the ridge until the path turned east. Below the saddle, the last of the snow had melted. The long descent led back to the valley.'],$story);
 return $story;
}
function makefixture($title,$kind='run'){
 $id=wp_insert_post(['post_type'=>'tour','post_status'=>'draft','post_title'=>$title,'post_content'=>report()]);
 tourbook_save_fields($id,['date'=>'2026-06-03','activity'=>$kind,'region'=>'Alps','distance'=>12,'vert'=>820,'time'=>'3:20','high'=>2320],true);
 $pts=[];for($i=0;$i<120;$i++)$pts[]=array(46.3+$i*.00043,8.3+.0002*$i+.001*sin($i/10),1500+13.6*min($i,120-$i),1779950000+100*$i);
 tourbook_raw_set($id,$pts);tourbook_sync_track($id);
 wp_update_post(['ID'=>$id,'post_status'=>'publish']);tourbook_sync_track($id);return $id;
}
switch($argv[1]){
case 'blocks':
 update_option('tourbook_editor','blocks');
 $id=makefixture('June traverse');
 // The stage pattern contains text only. The gallery must be an actual block.
 wp_update_post(['ID'=>$id,'post_content'=>wp_slash(report()."\n\n".tourbook_element_markup('gallery-2'))]);
 $ids=[];foreach(['aa','bb','cc'] as $idx=>$suffix){
  $img=tourbook_inbox_store(file_get_contents('/tmp/wptools/nogps.jpg'),$id,'scene00000'.$suffix,'jpg');
  if(is_numeric($img)){$ids[]=$img;update_post_meta($img,'_wp_attachment_image_alt','Geometric test image '.($idx+1));}}
 update_post_meta($id,'_tb_photos',implode(',',$ids));
 $legacy=wp_insert_post(['post_type'=>'tour','post_status'=>'draft','post_title'=>'Pre-block layout','post_content'=>'<p>Original classic narrative.</p>']);
 update_post_meta($legacy,'_elementor_edit_mode','builder');update_post_meta($legacy,'_elementor_data','[]');
 $rev=_wp_put_post_revision($legacy);
 $valid=wp_insert_post(['post_type'=>'tour','post_status'=>'draft','post_title'=>'Custom style','post_content'=>'<!-- wp:paragraph {"className":"elementor-widget-note"} --><p class="elementor-widget-note">Original block story</p><!-- /wp:paragraph -->']);
 echo "Block post $id ".get_permalink($id)." attachments ".count($ids)."\n";
 update_option('audit_legacy',[$legacy,$rev,$valid]);
 if (defined('TOURBOOK_VERSION') && TOURBOOK_VERSION==='1.3.80') {
  file_put_contents('tmp/blocks', (string) $id);ob_start();require 'upgrade-state.php';file_put_contents('logs/upgrade-before.log',ob_get_clean());
 }
 delete_option('tourbook_copied_pages_fixed_2');
 $pwd=bin2hex(random_bytes(25));wp_set_password($pwd,1);file_put_contents('tmp/login',$pwd);chmod('tmp/login',0600);file_put_contents('tmp/blocks',"$id");
 break;
case 'legacy':
 [$legacy,$rev,$valid]=get_option('audit_legacy');
 echo 'After first init, classic narrative present='.(int)str_contains(get_post_field('post_content',$legacy),'Original classic').' revision present='.(int)(bool)get_post($rev).' valid block story present='.(int)str_contains(get_post_field('post_content',$valid),'Original block').' marked complete='.(int)get_option('tourbook_copied_pages_fixed_2')."\n";
 break;
case 'enable':
 $r=activate_plugin('elementor/elementor.php');if(is_wp_error($r))echo $r->get_error_message();echo 'Plugins '.implode(',',get_option('active_plugins'))."\n";break;
case 'builder':
 update_option('tourbook_editor','elementor');
 $id=makefixture('Granite traverse');tourbook_apply_elementor_design($id);
 $old=makefixture('Legacy traverse');tourbook_apply_elementor_design($old);delete_post_meta($old,'_tb_clean');
 $data=json_decode(get_post_meta($old,'_elementor_data',true),true);
 $data[4]['elements'][0]['elements']=[tourbook_el_widget('text-editor',['editor'=>'<p>Original legacy narrative. We crossed the pass and returned before noon.</p>'])];
 $raw=wp_json_encode($data);update_post_meta($old,'_elementor_data',wp_slash($raw));
 $content=get_post_field('post_content',$old);
 wp_update_post(['ID'=>$old,'post_title'=>'Legacy traverse edited']);
 echo 'Metadata edit preserved layout='.(int)($raw===get_post_meta($old,'_elementor_data',true)).' content='.(int)($content===get_post_field('post_content',$old))."\n";
 tourbook_clean_set($old,true);$backup=get_post_meta($old,'_tb_clean_backup',true);tourbook_clean_set($old,false);
 echo 'Clean cycle backup exact='.(int)($backup===$raw).' restored='.(int)($raw===get_post_meta($old,'_elementor_data',true))."\n";
 echo 'Elementor '.ELEMENTOR_VERSION." $id ".get_permalink($id)." old $old ".get_permalink($old)."\n";
 file_put_contents('tmp/builder',"$id");file_put_contents('tmp/old',"$old");break;
}
