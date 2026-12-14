<?php
$_SERVER['HTTP_HOST']='localhost:8080';require '/tmp/wp/wp-load.php';wp_set_current_user(1);
$id=wp_insert_post(['post_type'=>'tour','post_status'=>'draft','post_title'=>'Legacy layout cycle','post_content'=>'<!-- wp:paragraph --><p>Keep text</p><!-- /wp:paragraph -->']);
$raw=wp_json_encode([tourbook_el_section([tourbook_el_widget('tourbook-logo'),tourbook_el_widget('tourbook-header',['show_title'=>'','show_kicker'=>'yes'])]),tourbook_el_section([tourbook_el_widget('text-editor',['editor'=>'<p>Preserve this</p>'])])]);
update_post_meta($id,'_elementor_data',wp_slash($raw));update_post_meta($id,'_elementor_edit_mode','builder');delete_post_meta($id,'_tb_clean');
$get=fn($k)=>get_post_meta($id,$k,true);tourbook_clean_set($id,true);
echo 'Layout modified='.(int)($raw!==$get('_elementor_data')).' backup exact='.(int)($raw===$get('_tb_clean_backup'))."\n";
tourbook_clean_set($id,false); echo 'Restore exact without intervening edit='.(int)($raw===$get('_elementor_data'))."\n";
tourbook_clean_set($id,true);$new=str_replace('Preserve this','Updated text',$get('_elementor_data'));update_post_meta($id,'_elementor_data',wp_slash($new));tourbook_clean_set($id,false);
echo 'Intervening edit retained='.(int)($new===$get('_elementor_data')).' backup after toggle off='.(int)(bool)$get('_tb_clean_backup')."\n";
