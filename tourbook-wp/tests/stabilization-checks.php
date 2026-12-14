<?php
$_SERVER['HTTP_HOST']='localhost:8080';$_SERVER['REQUEST_URI']='/';
require '/tmp/wp/wp-load.php';
require_once ABSPATH.'wp-admin/includes/plugin.php';wp_set_current_user(1);
if ( PHP_SAPI !== 'cli' || wp_get_environment_type() !== 'local' ) exit( 2 );
function check_fixture( $ok, $label ) {
	if ( ! $ok ) { echo "FAIL $label\n"; exit( 1 ); }
	echo "PASS $label\n";
}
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
if ( ( $argv[1] ?? '' ) === 'reload' ) {
	$ids = tourbook_imported_ids();
	$big_id = $ids['highgain'] ?? 0;
	$draft = $ids['partial'] ?? 0;
	check_fixture( $big_id && 21500 === (int) get_post_meta( $big_id, '_tb_vert', true )
		&& 1200 === (int) get_post_meta( $big_id, '_tb_distance', true ), 'A12 stored 1200 km and 21500 m retained on a new WP boot' );
	check_fixture( $draft && count( tourbook_raw_get( $draft ) ) === 160 &&
		! get_post_meta( $draft, '_tb_partial_route', true ), 'A13 completed primary tracks persisted and partial marker cleared' );
	exit;
}
$input=json_decode(file_get_contents(__DIR__ . '/../../tests/fixtures/mixed.json'),true);
$input['partners']='PrivateMarker1';$input['story']='PrivateMarker2';$input['passesNote']='PrivateMarker3';
$input['stages'][0]['name']='PrivateMarker4';$input['stages'][0]['trk']=coded(points(46.2));$input['stages'][1]['trk']=coded(points(47.2));
$t=tourbook_debrief_public($input);
$id=tourbook_create_from_debrief($t);

check_fixture( 'draft' === get_post_status( $id ) && 200 === (int) tourbook_trim_m( $id ) &&
	'backpack' === get_post_meta( $id, '_tb_activity', true ) && ! get_post_meta( $id, '_tb_gpx', true ) &&
	! str_contains( wp_json_encode( get_post_meta( $id ) ), 'PrivateMarker' ), 'A06 mixed draft, private markers absent and no GPX file' );
wp_update_post( [ 'ID' => $id, 'post_status' => 'publish' ] );
$file = get_attached_file( get_post_meta( $id, '_tb_gpx', true ) );
$xml = file_get_contents( $file );
$public = tourbook_gpx_points( $file );
check_fixture( ! is_wp_error( $public ) && count( $public ) > 100 && ! str_contains( $xml, '<time' ) &&
	2 === substr_count( $xml, '<trkseg>' ), 'A06 A07 exported GPX has two segments and no times' );
$closest = INF;
foreach ( $public as $point ) {
	foreach ( [ points(46.2)[0], points(47.2)[79] ] as $end ) {
		$closest = min( $closest, tourbook_haversine( $point[0], $point[1], $end[0], $end[1] ) );
	}
}
check_fixture( $closest >= 0.2, 'A06 both endpoints protected, minimum distance in km ' . round( $closest, 4 ) );
wp_update_post( [ 'ID' => $id, 'post_status' => 'draft' ] );
check_fixture( ! file_exists( $file ) && 160 === count( tourbook_raw_get( $id ) ), 'A06 unpublish keeps private route only' );
$ski = $input;
foreach ( [0,1] as $i ) $ski['stages'][$i]['sport'] = 'spt_FtGBUhCPwm4igvW';
check_fixture( 'ski' === tourbook_debrief_public( $ski )['activity'], 'A06 known winter stages stay winter' );

$pts = tourbook_gpx_points( __DIR__ . '/../../tests/fixtures/gap.gpx' );
tourbook_raw_set( $id, $pts );
$stored = tourbook_raw_get( $id );
$tr = tourbook_track_from_points( $stored );
check_fixture( count( $tr['lines'] ) === 2 && abs( $tr['dist'] - 8.265 ) < .02 &&
	2 === substr_count( tourbook_public_gpx( tourbook_public_points( $stored, 0 ), 'test' ), '<trkseg>' ), 'A07 no transport distance or line after storage and export' );

$big = $input;
$big['stages'][0]['gain'] = '11000';
$big['stages'][1]['gain'] = '10500';
$big['gain'] = '21500';
check_fixture( 21500 === (int) tourbook_debrief_public( $big )['vert'], 'A12 high aggregate preserved' );
$big['id'] = 'highgain';
$big['dist'] = '1200';
$big['stages'][0]['dist'] = '1190';
$big_id = tourbook_create_from_debrief( tourbook_debrief_public( $big ) );
check_fixture( 21500 === (int) get_post_meta( $big_id, '_tb_vert', true ) &&
	1200 === (int) get_post_meta( $big_id, '_tb_distance', true ), 'A12 WordPress persists staged totals through field and meta sanitizers' );
tourbook_save_fields( $big_id, [ 'vert' => 21500, 'distance' => 1200 ], true );
check_fixture( '' === tourbook_sanitize_field( 'vert', 50001 ) && '' === tourbook_sanitize_field( 'distance', 5001 ), 'A12 above-limit field values refused' );
$big['gain'] = '50001';
check_fixture( ! tourbook_debrief_public( $big ), 'A12 excessive aggregate refused' );
$only = $input;
$only['stages'][0]['sup'] = 1;
$only['stages'][1]['sup'] = 1;
check_fixture( ! tourbook_debrief_public( $only ), 'A12 supplementary only cannot supply the primary route' );
$list = tourbook_debrief_list( [ $input, $only ], $skipped );
check_fixture( 1 === $skipped && 1 === count( $list ), 'A12 mixed batch reports skipped journey and keeps the valid one' );
$big['gain'] = '';
$big['stages'][0]['gain'] = '45000';
check_fixture( ! tourbook_debrief_public( $big ), 'A12 missing headline cannot bypass aggregate limit' );
$only = $input;
$only['stages'][1]['nolio'] = $only['stages'][0]['nolio'];
check_fixture( ! tourbook_debrief_public( $only ), 'A12 duplicate workout refused' );

$input['id'] = 'partial';
$later = tourbook_debrief_public( $input );
$partial = $later;
$partial['stages'][1]['trk'] = null;
$draft = tourbook_create_from_debrief( $partial );
$original = tourbook_raw_get( $draft );
$changed = $later;
$changed['stages'][0]['trk'] = $later['stages'][1]['trk'];
tourbook_fill_draft( $draft, $changed );
tourbook_fill_draft( $draft, $partial );
check_fixture( 80 === count( $original ) && $original === tourbook_raw_get( $draft ), 'A13 changed source or still incomplete leaves first stage intact' );
update_post_meta( $draft, '_tb_edited', 1 );
tourbook_fill_draft( $draft, $later );
check_fixture( $original === tourbook_raw_get( $draft ), 'A13 edited draft protected' );
delete_post_meta( $draft, '_tb_edited' );
tourbook_fill_draft( $draft, $later );
$filled = tourbook_raw_get( $draft );
check_fixture( 160 === count( $filled ) && $original === array_map( fn( $pt ) => array_slice( $pt, 0, 4 ), array_slice( $filled, 0, 80 ) )
	&& 0 === $filled[79][4] && 1 === $filled[80][4] &&
	abs( $filled[80][0] - 47.2 ) < .00001, 'A13 same draft and first stage, missing 80 points recovered' );
update_option( 'tourbook_nolio', [ 'token'=>'dummy','run'=>'spt_YprHS7jgV5vdsz0' ] );
$reads = 0;
$loop = true;
add_filter( 'pre_http_request', function( $v, $args, $url ) use ( &$reads, &$loop ) {
	if ( ! str_contains( $url, 'nolio.io' ) ) return $v;
	++$reads;
	$w = [ 'id'=>'wk_repeat','date_start'=>'2026-04-01','distance'=>['value'=>8],'elevation_gain'=>['value'=>100] ];
	$data = [ $w ];
	if ( ! $loop ) { $w['id'] = 'wk_next'; $data[] = $w; }
	return [ 'headers'=>[], 'body'=>json_encode( [ 'data'=>$data, 'has_more'=>$loop ] ),
		'response'=>[ 'code'=>200, 'message'=>'ok' ], 'cookies'=>[] ];
}, 10, 3 );
$sum = tourbook_nolio_fetch( '', '', 'run' );
check_fixture( $reads === 2 && ! empty( $sum['error'] ) && ! isset( $sum['n'] ), 'A14 repeated cursor stopped without publishing totals' );
$loop = false;
$state = [ 'after'=>'wk_repeat', 'seen'=>[hash('sha256','wk_repeat')=>true], 'pages'=>1, 'n'=>1, 'km'=>8, 'vert'=>100 ];
$sum = tourbook_nolio_fetch( '', '', 'run', $state );
check_fixture( 2 === $sum['n'] && 16 == $sum['km'] && $sum['vert'] === 200, 'A14 overlap on resume counted once' );
$state['pages'] = 30;
check_fixture( ! empty( tourbook_nolio_fetch( '', '', 'run', $state )['error'] ), 'A14 incomplete page cap returns error' );
tourbook_nolio_flush();
tourbook_nolio_totals( '2026-01-01', '2026-12-31', 'run' );
$k = tourbook_nolio_key( '2026-01-01', '2026-12-31', 'run' );
do_action( 'tourbook_nolio_refresh', $k );
$loop = true;
do_action( 'tourbook_nolio_refresh', $k );
$entry = get_option( 'tourbook_nolio_cache' )[ $k ];
check_fixture( 2 === $entry['n'] && 16 == $entry['km'] && ! empty( $entry['error'] ), 'A14 repeated page leaves last complete cached counts with warning' );
delete_option( 'tourbook_nolio' );
