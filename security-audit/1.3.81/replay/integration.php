<?php
$_SERVER['HTTP_HOST']='localhost:8080';$_SERVER['REQUEST_URI']='/';
require '/tmp/wp/wp-load.php';
require_once ABSPATH.'wp-admin/includes/plugin.php';wp_set_current_user(1);
function show($label,$v){echo "$label ".json_encode($v,JSON_UNESCAPED_SLASHES)."\n";}
function points($lat){
 $pts=[];for($i=0;$i<80;$i++)$pts[]=array($lat+$i*.00045,8.2+.0002*$i,1300+10*min($i,80-$i),10*$i);return $pts;
}
function coded($pts){
 $p='';$prev=[0,0,0,0];foreach($pts as $q){
 $cur=[(int)round(1e5*$q[0]),(int)round(1e5*$q[1]),$q[2],$q[3]];
 for($i=0;$i<4;$i++){$v=$cur[$i]-$prev[$i];$v=$v<0?~($v<<1):$v<<1;while($v>=32){$p.=chr(63+(32|($v&31)));$v>>=5;}$p.=chr(63+$v);}
 $prev=$cur;
 }return ['t0'=>1769999900,'p'=>$p,'v'=>1];
}
$input=json_decode(file_get_contents('mixed.json'),true);
$input['partners']='PrivateMarker1';$input['story']='PrivateMarker2';$input['passesNote']='PrivateMarker3';
$input['stages'][0]['name']='PrivateMarker4';$input['stages'][0]['trk']=coded(points(46.2));$input['stages'][1]['trk']=coded(points(47.2));
$t=tourbook_debrief_public($input);
$id=tourbook_create_from_debrief($t);
$tr=tourbook_track($id);
show('Mixed draft',['status'=>get_post_status($id),'activity'=>get_post_meta($id,'_tb_activity',true),'distance'=>$t['distance'],'trim'=>tourbook_trim_m($id),'firstLine'=>$tr['line'][0],'rawStart'=>[46.2,8.2],'GPX'=>get_post_meta($id,'_tb_gpx',true),'canaryInMeta'=>str_contains(json_encode(get_post_meta($id)),'PrivateMarker')]);
$att=tourbook_inbox_store(file_get_contents('/tmp/wptools/nogps.jpg'),$id,'samplezzzzzz','jpg');
show('Synthetic draft media',['parentStatus'=>get_post_status($id),'file'=>is_wp_error($att)?$att->get_error_message():wp_get_attachment_url($att)]);
wp_update_post(['ID'=>$id,'post_status'=>'publish']);tourbook_sync_track($id);
$gpx=get_attached_file(get_post_meta($id,'_tb_gpx',true));$xml=file_get_contents($gpx);
show('Mixed after manual publication',['status'=>get_post_status($id),'seg'=>substr_count($xml,'<trkseg>'),'start'=>str_contains($xml,'46.20000'),'time'=>str_contains($xml,'<time>'),'raw'=>count(tourbook_raw_get($id))]);
wp_update_post(['ID'=>$id,'post_status'=>'draft']);tourbook_sync_track($id);show('GPX after revert to draft',['exists'=>file_exists($gpx)]);
$input['kind']='ride';$input['id']='partial';$later=tourbook_debrief_public($input);$partial=$later;$partial['stages'][1]['trk']=null;
$pd=tourbook_create_from_debrief($partial);$a=count(tourbook_raw_get($pd));$changed=tourbook_fill_draft($pd,$later);
show('Track recovered later',['edited'=>get_post_meta($pd,'_tb_edited',true),'before'=>$a,'update'=>$changed,'after'=>count(tourbook_raw_get($pd)),'expected'=>160,'stageCount'=>count(tourbook_stages($pd))]);
$xml='<gpx version="1.1"><trk>';foreach([46.2,47.2] as $lat){$xml.='<trkseg>';foreach(points($lat) as $pt)$xml.='<trkpt lat="'.$pt[0].'" lon="'.$pt[1].'"><ele>'.$pt[2].'</ele></trkpt>';$xml.='</trkseg>';}$xml.='</trk></gpx>';
file_put_contents('gap.gpx',$xml);$pts=tourbook_gpx_points(realpath('gap.gpx'));$tr=tourbook_track_from_points($pts);$sep=tourbook_track_from_points(points(46.2))['dist']+tourbook_track_from_points(points(47.2))['dist'];
$pub=tourbook_public_points($pts,0);
show('GPX transport gap',['inputSegs'=>2,'outputSegs'=>substr_count(tourbook_public_gpx($pub,'sample'),'<trkseg>'),'dist'=>$tr['dist'],'individualSum'=>$sep,'firstPublicPoint'=>$pub[0],'lines'=>count($tr['lines'])]);
$input['gain']='21500';$input['stages'][0]['gain']='11000';$input['stages'][1]['gain']='10500';$big=tourbook_debrief_public($input);
show('High ascent',['source'=>$input['gain'],'top'=>$big['vert'],'sum'=>array_sum(array_column($big['stages'],'gain'))]);
$input['stages'][0]['sup']=1;$input['stages'][1]['sup']=1;$input['id']='sup';$only=tourbook_create_from_debrief(tourbook_debrief_public($input));show('All supplementary',['WP track points'=>count((array)tourbook_raw_get($only)),'distance'=>get_post_meta($only,'_tb_distance',true)]);
update_option('tourbook_nolio',['token'=>'dummy','run'=>'spt_YprHS7jgV5vdsz0']);$reads=0;
add_filter('pre_http_request',function($v,$args,$url)use(&$reads){if(!str_contains($url,'nolio.io'))return $v;$reads++;return ['headers'=>[],'body'=>json_encode(['data'=>[['id'=>'wk_repeat','date_start'=>'2026-04-01','distance'=>['value'=>8],'elevation_gain'=>['value'=>100]]],'has_more'=>true]),'response'=>['code'=>200,'message'=>'ok'],'cookies'=>[]];},10,3);
$result=tourbook_nolio_fetch('2026-01-01','2026-12-31','run');show('Repeated cursor mock',['reads'=>$reads,'totals'=>$result]);delete_option('tourbook_nolio');
foreach(glob('pkg/patterns/*.json') as $file){$item=json_decode(file_get_contents($file),true);$key=preg_replace('/-1.3.80.json$/','',substr(basename($file),17));$html=in_array($key,['stage','section'])?tourbook_stage_markup(true,$key==='stage'):tourbook_element_markup($key);show('Pattern '.$key,trim($item['content'])===trim($html));}
