<?php
/* Security + integration checks against a REAL WordPress (disposable local database), GitHub mocked via the pre_http_request filter.
   Synthetic tour, dummy token, a dummy photo. Needs /tmp/wp (see tests/README.md). Run: php tourbook-wp/tests/wp-handoff-checks.php */
$_SERVER['HTTP_HOST'] = 'localhost:8080';
require '/tmp/wp/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/file.php'; require_once ABSPATH . 'wp-admin/includes/image.php'; require_once ABSPATH . 'wp-admin/includes/media.php'; require_once ABSPATH . 'wp-admin/includes/plugin.php'; require_once ABSPATH . 'wp-admin/includes/user.php';
$fails = 0; function ok( $n, $c, $x = '' ) { global $fails; echo ( $c ? 'PASS ' : 'FAIL ' ) . $n . ( $c || '' === $x ? '' : '  -> ' . $x ) . "\n"; if ( ! $c ) { $fails++; } }
$DUMMY = 'github_pat_DUMMY_TEST_TOKEN_0000'; $CANARY = array( 'PRIVATE_PARTNER_CANARY', 'PRIVATE_STORY_CANARY', 'PRIVATE_DECISION_CANARY', 'PRIVATE_LESSON_CANARY' );

/* ---- clean slate: only this script's synthetic data in the throw-away test database ---- */
foreach ( get_posts( array( 'post_type' => array( 'tour', 'attachment' ), 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $old ) { wp_delete_post( $old, true ); }
foreach ( array( 'tourbook_seen', 'tourbook_inbox_done', 'tourbook_inbox_sha', 'tourbook_inbox_last', 'tourbook_auto_etag', 'tourbook_auto_last', 'tourbook_import_lock' ) as $o ) { delete_option( $o ); }
/* ---- synthetic debrief + mocked GitHub ---- */
function enc_track( $pts ) { $prev = array( 0, 0, 0, 0 ); $s = ''; $e = function ( $v ) { $v = $v < 0 ? ~( $v << 1 ) : $v << 1; $o = ''; while ( $v >= 0x20 ) { $o .= chr( ( 0x20 | ( $v & 0x1f ) ) + 63 ); $v >>= 5; } return $o . chr( $v + 63 ); };
	foreach ( $pts as $q ) { $cur = array( (int) round( $q[0] * 1e5 ), (int) round( $q[1] * 1e5 ), (int) $q[2], (int) $q[3] ); for ( $i = 0; $i < 4; $i++ ) { $s .= $e( $cur[ $i ] - $prev[ $i ] ); } $prev = $cur; } return array( 'v' => 1, 't0' => 1767000000, 'p' => $s ); }
$pts = array(); for ( $i = 0; $i < 120; $i++ ) { $pts[] = array( 46.50 + $i * 0.0004, 9.80 + $i * 0.0002, 2000 + $i * 5, $i * 20 ); }
$tour = array( 'id' => 'e2e1', 'name' => 'Synthetic Piz <b>Test</b>', 'date' => '2026-01-10', 'created' => 1, 'updated' => 2, 'kind' => 'run', 'region' => 'Davos', 'danger' => 3,
	'partners' => $CANARY[0], 'story' => $CANARY[1], 'keyDecision' => $CANARY[2], 'lesson' => $CANARY[3], 'gain' => '1200', 'dist' => '14.5', 'maxElev' => '2600', 'dur' => '3:10',
	'peaks' => array( array( 'n' => 'Piz Test', 'e' => 2600 ) ), 'trk' => enc_track( $pts ), 'turnReasons' => array( 'gut' ), 'human' => array( 'tired' ) );
$X = array( '<img src=x onerror=window.__x=1>', '"><svg onload=window.__x=2>', '</script><script>window.__x=3</script>', "';alert(1);//" );
$hostile = $tour; $hostile['id'] = 'xss1'; $hostile['name'] = $X[0] . ' ' . $X[2]; $hostile['region'] = $X[1]; $hostile['startCity'] = $X[3]; $hostile['peaks'] = array( array( 'n' => $X[0], 'e' => 2600 ), array( 'n' => $X[1], 'e' => 2700 ) ); $hostile['nolioName'] = $X[1];
$doc = json_encode( array( 'app' => 'debrief', 'data' => array( 'avy.tours.v1' => array( $tour, $hostile ) ), 't' => new stdClass ) );
$webp = file_get_contents( '/tmp/wptools/nogps.jpg' ); $gpsjpg = file_get_contents( '/tmp/wptools/gps.jpg' ); $webp_sha = sha1( 'blob ' . strlen( $webp ) . "\0" . $webp );
$inbox = array( 'inbox/e2e1/k1-aaaaaaaaaaaa.jpg' => $webp, 'inbox/e2e1/k2-bbbbbbbbbbbb.jpg' => $gpsjpg,
	'inbox/e2e1/k3-cccccccccccc.jpg' => "\xFF\xD8\xFF" . str_repeat( 'broken', 200 ) );
$calls = array();
add_filter( 'pre_http_request', function ( $pre, $args, $url ) use ( &$calls, $doc, &$inbox, $DUMMY ) {
	if ( false !== $pre ) { return $pre; } $calls[] = $url; $auth = $args['headers']['Authorization'] ?? '';
	$resp = function ( $code, $body, $h = array() ) { return array( 'headers' => $h, 'body' => $body, 'response' => array( 'code' => $code, 'message' => '' ), 'cookies' => array(), 'filename' => null ); };
	if ( false === strpos( $url, 'api.github.com' ) ) { return $resp( 404, '' ); }
	if ( 'Bearer ' . $DUMMY !== $auth ) { return $resp( 401, '{}' ); }
	if ( preg_match( '#/contents/debrief\.json#', $url ) ) { return $resp( 200, $doc, array( 'etag' => '"x1"' ) ); }
	if ( preg_match( '#/git/trees/photo-inbox#', $url ) ) { $t = array(); foreach ( $inbox as $p => $b ) { $t[] = array( 'path' => $p, 'type' => 'blob', 'size' => strlen( $b ), 'sha' => sha1( 'blob ' . strlen( $b ) . "\0" . $b ) ); } return $resp( 200, json_encode( array( 'tree' => $t ) ) ); }
	if ( preg_match( '#/contents/(inbox/[^?]+)#', $url, $m ) && isset( $inbox[ urldecode( $m[1] ) ] ) ) { return $resp( 200, $inbox[ urldecode( $m[1] ) ] ); }
	return $resp( 404, '{}' );
}, 10, 3 );

/* ---- settings: token never leaves the server ---- */
update_option( 'tourbook_auto', array( 'enabled' => 1, 'repo' => 'dummy/app-data', 'path' => 'debrief.json', 'token' => $DUMMY, 'since' => '' ) );
global $wpdb; $count = function () use ( $wpdb ) { return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type='tour' AND post_status NOT IN ('trash','auto-draft')" ); };
$before = $count();
$res = tourbook_run_auto_import( true );
$ids = get_posts( array( 'post_type' => 'tour', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ); $pid = (int) ( tourbook_imported_ids()['e2e1'] ?? 0 );
ok( 'E2E: import (GitHub mocked) created the synthetic tours', $count() === $before + 2 && $pid, json_encode( $res ) );
ok( 'E2E: imported tour is a DRAFT, not published', 'draft' === get_post_status( $pid ) );
$dump = function ( $pid ) { $m = get_post_meta( $pid ); $p = get_post( $pid ); return json_encode( array( $m, $p->post_content, $p->post_title, $p->post_excerpt ) ); };
$all = $dump( $pid );
foreach ( $CANARY as $c ) { ok( "E2E: private debrief field $c not stored in the WordPress tour", false === strpos( $all, $c ) ); }
ok( 'E2E: token not stored on the tour', false === strpos( $all, $DUMMY ) );
tourbook_run_auto_import( true ); tourbook_run_auto_import( false );
ok( 'E2E: repeated imports create no duplicate', $count() === $before + 2 );
/* ---- photo import, acknowledgement, no duplicates ---- */
delete_transient( 'tourbook_inbox_lock' ); tourbook_inbox_run();
$att1 = (array) get_option( 'tourbook_inbox_done' );
ok( 'E2E: clean photo imported and recorded', isset( $att1['aaaaaaaaaaaa'] ) && $att1['aaaaaaaaaaaa'] > 0, json_encode( get_option( 'tourbook_inbox_last' ) ) );
$expected = array( 'aaaaaaaaaaaa' => $webp_sha );
if ( class_exists( 'Imagick' ) ) {
	$expected['bbbbbbbbbbbb'] = sha1( 'blob ' . strlen( $gpsjpg ) . "\0" . $gpsjpg );
}
ok( 'E2E: tagged source really has GPS', true === tourbook_image_has_location( '/tmp/wptools/gps.jpg' ) );
ok( 'E2E: broken input rejected and only cleanable images accepted', ! array_diff_key( $expected, $att1 ) && ! array_diff_key( $att1, $expected ) );
foreach ( $expected as $key => $digest ) {
	$attachment = (int) ( $att1[ $key ] ?? 0 );
	$files = $attachment ? tourbook_image_files( $attachment ) : array();
	$clean = $files && (int) wp_get_post_parent_id( $attachment ) === $pid;
	foreach ( $files as $file ) {
		$clean = $clean && getimagesize( $file ) && false === tourbook_image_has_location( $file );
		echo 'Stored ' . basename( $file ) . ' ' . hash_file( 'sha256', $file ) . "\n";
	}
	ok( "E2E: readable GPS-free files on the correct parent for $key", $clean );
}
ok( 'E2E: photo attached to the tour it belongs to', (int) wp_get_post_parent_id( (int) $att1['aaaaaaaaaaaa'] ) === $pid );
ok( 'E2E: draft photo list contains it', ! empty( $att1['aaaaaaaaaaaa'] ) && in_array( (int) $att1['aaaaaaaaaaaa'], array_map( 'intval', explode( ',', (string) get_post_meta( $pid, '_tb_photos', true ) ) ), true ) );
$children = function () use ( $pid ) {
	$ids = get_posts( array( 'post_type' => 'attachment', 'post_parent' => $pid, 'numberposts' => -1, 'post_status' => 'any', 'fields' => 'ids' ) );
	$ids = array_map( 'intval', $ids );
	sort( $ids );
	return $ids;
};
$initial = $children();
$expected_ids = array_map( 'intval', array_values( $att1 ) );
sort( $expected_ids );
delete_transient( 'tourbook_inbox_lock' ); tourbook_inbox_run();
echo 'Attachment IDs before and after retry ' . wp_json_encode( array( $initial, $children() ) ) . "\n";
ok( 'E2E: exactly one distinct attachment per accepted input and identical IDs after retry',
	count( $initial ) === count( $expected ) && $initial === $expected_ids &&
	$initial === $children() && $att1 === get_option( 'tourbook_inbox_done' ) );
$rest = function ( $m, $route, $params = array() ) { $rq = new WP_REST_Request( $m, $route ); foreach ( $params as $k => $v ) { $rq->set_param( $k, $v ); } return rest_do_request( $rq ); };
wp_set_current_user( 0 );
$a = $rest( 'GET', '/tourbook/v1/photo-ack', array( 'ids' => 'aaaaaaaaaaaa,bbbbbbbbbbbb,cccccccccccc' ) )->get_data();
$ack = (array) ( $a['ack'] ?? array() );
ksort( $ack );
ok( 'ACK: exact source blob fingerprints of accepted files only', $ack === $expected, json_encode( $a ) );
ok( 'ACK: bad / list-style requests rejected', 400 === $rest( 'GET', '/tourbook/v1/photo-ack', array( 'ids' => '*' ) )->get_status() && 400 === $rest( 'GET', '/tourbook/v1/photo-ack', array() )->get_status() );
ok( 'ACK: the old public id list no longer exists', 404 === $rest( 'GET', '/tourbook/v1/photo-ids' )->get_status() );
/* ---- draft invisible to the public; publish: no private data in any public surface ---- */
$r = $rest( 'GET', '/wp/v2/tour' ); ok( 'REST anon: draft not listed', ! in_array( $pid, wp_list_pluck( (array) $r->get_data(), 'id' ), true ) );
$r = $rest( 'GET', '/wp/v2/tour/' . $pid ); ok( 'REST anon: draft not readable', in_array( $r->get_status(), array( 401, 403, 404 ), true ), (string) $r->get_status() );
$sm = wp_sitemaps_get_server(); $urls = $sm->registry->get_provider( 'posts' ) ? wp_list_pluck( $sm->registry->get_provider( 'posts' )->get_url_list( 1, 'tour' ), 'loc' ) : array();
ok( 'Sitemap: draft tour not listed', ! in_array( get_permalink( $pid ), $urls, true ) );
wp_update_post( array( 'ID' => $pid, 'post_status' => 'publish' ) );
$pub = array( json_encode( $rest( 'GET', '/wp/v2/tour/' . $pid )->get_data() ), json_encode( $rest( 'GET', '/wp/v2/tour' )->get_data() ), json_encode( rest_do_request( new WP_REST_Request( 'GET', '/' ) )->get_data() ), apply_filters( 'the_content', get_post( $pid )->post_content ), json_encode( get_post_meta( $pid ) ) );
$gpx = ''; $gid = (int) get_post_meta( $pid, '_tb_gpx', true ); if ( $gid && get_attached_file( $gid ) ) { $gpx = file_get_contents( get_attached_file( $gid ) ); }
ok( 'Publish: public GPX exists, has no timestamps', $gpx && false === strpos( $gpx, '<time>' ) );
$first = tourbook_gpx_points( get_attached_file( $gid ) ); if ( is_wp_error( $first ) || ! $first ) { ok( 'Publish: public GPX readable', false, is_wp_error( $first ) ? $first->get_error_message() : 'empty' ); $first = array( array( 0, 0 ) ); } $d0 = 111320 * hypot( $first[0][0] - 46.50, ( $first[0][1] - 9.80 ) * cos( deg2rad( 46.5 ) ) );
ok( 'Publish: summer-activity public route starts >= 200 m from the true start', $d0 >= 190, round( $d0 ) . ' m' );
foreach ( $pub as $i => $out ) { foreach ( array_merge( $CANARY, array( $DUMMY, 'github_pat_' ) ) as $c ) { if ( false !== strpos( $out, $c ) ) { ok( "Publish: public surface #$i leaks $c", false ); } } }
ok( 'Publish: no private field or token on any public surface (REST item, REST list, REST index, content, meta)', true );
$urls = wp_list_pluck( $sm->registry->get_provider( 'posts' )->get_url_list( 1, 'tour' ), 'loc' ); ok( 'Sitemap: published tour listed', in_array( get_permalink( $pid ), $urls, true ) );

/* ---- output escaping: hostile text in every imported field, then render every public surface ---- */
$map = tourbook_imported_ids(); $hid = (int) ( $map['xss1'] ?? 0 );
ok( 'XSS(PHP): hostile debrief imported as a draft', $hid > 0 && 'draft' === get_post_status( $hid ) );
update_post_meta( $hid, '_tb_subtitle', $X[0] . $X[1] ); wp_update_post( array( 'ID' => $hid, 'post_status' => 'publish' ) );
$tt = tourbook_tours( array( 'limit' => -1 ) ); $th = null; foreach ( $tt as $row ) { if ( (int) $row['id'] === $hid ) { $th = $row; } }
$surf = array();
foreach ( array( 'tourbook_title_html', 'tourbook_strip', 'tourbook_part_stats', 'tourbook_part_facts', 'tourbook_pager', 'tourbook_related_html' ) as $fn ) { if ( function_exists( $fn ) && $th ) { ob_start(); $surf[ $fn ] = (string) call_user_func( $fn, $th ); ob_end_clean(); } }
foreach ( array( 'tourbook_sc_tours', 'tourbook_sc_peaks', 'tourbook_sc_map', 'tourbook_sc_stats', 'tourbook_sc_highlights' ) as $fn ) { if ( function_exists( $fn ) ) { $surf[ $fn ] = (string) call_user_func( $fn, array() ); } }
if ( function_exists( 'tourbook_register_html' ) ) { $surf['register'] = (string) tourbook_register_html( 50, true, 'x' ); }
$GLOBALS['wp_query'] = new WP_Query( array( 'p' => $hid, 'post_type' => 'tour' ) ); $GLOBALS['wp_the_query'] = $GLOBALS['wp_query']; $GLOBALS['post'] = get_post( $hid ); setup_postdata( $GLOBALS['post'] ); ob_start(); do_action( 'wp_head' ); $surf['wp_head'] = ob_get_clean();
$surf['content'] = apply_filters( 'the_content', get_post( $hid )->post_content ); $surf['rest'] = json_encode( rest_do_request( new WP_REST_Request( 'GET', '/wp/v2/tour/' . $hid ) )->get_data() );
$gid2 = (int) get_post_meta( $hid, '_tb_gpx', true ); $surf['gpx'] = $gid2 && get_attached_file( $gid2 ) ? file_get_contents( get_attached_file( $gid2 ) ) : '';
$surf['sitemap'] = json_encode( wp_list_pluck( wp_sitemaps_get_server()->registry->get_provider( 'posts' )->get_url_list( 1, 'tour' ), 'loc' ) );
$bad = array(); foreach ( $surf as $k => $out ) { if ( preg_match( '/<img[^>]*onerror|<svg[^>]*onload|<script>window\.__x|<script[^>]*>[^<]*alert\(1\)/i', $out ) ) { $bad[] = $k; } }
ok( 'XSS(PHP): no hostile markup is output raw on ' . count( $surf ) . ' public surfaces (' . implode( ',', array_keys( $surf ) ) . ')', ! $bad, implode( ',', $bad ) );
ok( 'XSS(PHP): at import the tags are already stripped from the title (stored: ' . json_encode( get_the_title( $hid ) ) . ')', false === strpos( get_post( $hid )->post_title, '<img' ) && false === strpos( get_post( $hid )->post_title, '<script' ) );
/* ---- capabilities with real users ---- */
$sub = wp_insert_user( array( 'user_login' => 'sub' . wp_rand(), 'user_pass' => 'dummy-pass-' . wp_rand(), 'role' => 'subscriber' ) ); $con = wp_insert_user( array( 'user_login' => 'con' . wp_rand(), 'user_pass' => 'dummy-pass-' . wp_rand(), 'role' => 'contributor' ) );
foreach ( array( 'subscriber' => $sub, 'contributor' => $con ) as $role => $uid ) {
	wp_set_current_user( $uid );
	ok( "Caps ($role): cannot manage options / import / edit others' tours", ! current_user_can( 'manage_options' ) && ! current_user_can( 'edit_others_posts' ) && ! current_user_can( 'edit_post', $pid ) );
	$r = $rest( 'POST', '/wp/v2/tour/' . $pid, array( 'title' => 'hacked' ) ); ok( "Caps ($role): REST edit of a tour refused", in_array( $r->get_status(), array( 401, 403 ), true ), (string) $r->get_status() );
}
wp_set_current_user( 0 ); $r = $rest( 'POST', '/wp/v2/tour', array( 'title' => 'anon', 'status' => 'publish' ) ); ok( 'Caps (anonymous): cannot create tours', in_array( $r->get_status(), array( 401, 403 ), true ) );
wp_delete_user( $sub ); wp_delete_user( $con );
/* ---- concurrent import protection ---- */
add_option( 'tourbook_import_lock', time(), '', false ); $o = $count(); $r = tourbook_run_auto_import( true );
ok( 'Concurrency: a second import while one runs is refused and changes nothing', $count() === $o && false !== strpos( $r['error'], 'already running' ) );
delete_option( 'tourbook_import_lock' );
/* ---- failure modes of the external API ---- */
add_filter( 'pre_http_request', function () { return new WP_Error( 'http_request_failed', 'simulated outage' ); }, 5 );
$o = $count(); delete_option( 'tourbook_auto_etag' ); $dbg = tourbook_fetch_debriefs( tourbook_auto_settings(), true ); $r = tourbook_run_auto_import( true ); ok( 'Outage: GitHub unreachable -> clean error, no data change', $count() === $o && ! empty( $r['error'] ), json_encode( $r ) . ' fetch=' . ( is_wp_error( $dbg ) ? $dbg->get_error_message() : gettype( $dbg ) ) );
remove_all_filters( 'pre_http_request', 5 );
echo $fails ? "\n$fails FAILED\n" : "\nall passed\n"; exit( $fails ? 1 : 0 );
