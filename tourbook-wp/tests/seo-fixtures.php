<?php
$_SERVER['HTTP_HOST']='localhost:8080';
require '/tmp/wp/wp-load.php';
require_once ABSPATH.'wp-admin/includes/plugin.php';
activate_plugin('tourbook/tourbook.php');
tourbook_register_types();
update_option('permalink_structure','/%postname%/');
flush_rewrite_rules();
wp_set_current_user(1);
function mk($title,$status,$meta,$peaks=array(),$extra=array()){
  $id=wp_insert_post(array_merge(array('post_type'=>'tour','post_title'=>$title,'post_status'=>$status,'post_content'=>'<p>Story.</p>'),$extra));
  foreach($meta as $k=>$v){update_post_meta($id,'_tb_'.$k,$v);}
  if($peaks){wp_set_object_terms($id,$peaks,'tour_peak');}
  return $id;
}
$a=mk('Pizzo Lucendro + Couloirs','publish',array('date'=>'2026-12-05','activity'=>'ski','region'=>'Gotthard','distance'=>22,'vert'=>1681,'high'=>2972,'subtitle'=>'First couloirs of the season','conditions'=>'Wind slab.'),array('Pizzo Lucendro'));
mk('Pizzo Lucendro again','publish',array('date'=>'2026-03-01','activity'=>'ski','region'=>'Gotthard','vert'=>1500),array('Pizzo Lucendro'));
mk('Julian Alps 50K','publish',array('date'=>'2026-09-12','activity'=>'race','distance'=>50,'vert'=>2800,'time'=>'6:12','result'=>'8th · first ultra','race_cat'=>'trail ultra'));
mk('Summer <Trails> & "Andorra"','publish',array('date'=>'2026-07-20','activity'=>'run'));
mk('Draft tour','draft',array('date'=>'2026-12-01','activity'=>'ski'));
$pw=mk('Secret tour','publish',array('date'=>'2026-12-02','activity'=>'ski'),array(),array('post_password'=>'x'));
$m=mk('Manual desc','publish',array('date'=>'2026-11-02','activity'=>'ski','seo_desc'=>'My own <b>words</b> about it.'));
update_option('tourbook_seo',array('name'=>'Loris J. Kaufmann','same_as'=>"https://www.strava.com/athletes/1\njavascript:alert(1)\nhttp://insecure.example",'photo'=>'https://example.com/me.jpg'));
echo "ok $a\n";
