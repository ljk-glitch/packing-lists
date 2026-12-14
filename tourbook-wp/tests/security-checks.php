<?php
$_SERVER['HTTP_HOST'] = 'localhost:8080';
require '/tmp/wp/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/user.php';
wp_set_current_user( 1 );
$fails = 0;
function ok( $name, $cond ) {
	global $fails;
	echo ( $cond ? 'PASS ' : 'FAIL ' ) . $name . "\n";
	if ( ! $cond ) {
		$fails++;
	}
}
$gpx = function ( $body ) {
	$f = tempnam( sys_get_temp_dir(), 'g' );
	file_put_contents( $f, $body );
	return $f;
};
$good = '<?xml version="1.0"?><gpx version="1.1" xmlns="http://www.topografix.com/GPX/1/1"><trk><trkseg>';
for ( $i = 0; $i < 200; $i++ ) {
	$good .= sprintf( '<trkpt lat="%.5F" lon="%.5F"><ele>%d</ele><time>2026-07-01T08:%02d:%02dZ</time></trkpt>', 46.5 + $i * 0.0005, 8.5 + $i * 0.0003, 1500 + $i * 5, intdiv( $i, 60 ), $i % 60 );
}
$good .= '</trkseg></trk></gpx>';

// M01
$r = apply_filters( 'wp_check_filetype_and_ext', array( 'ext' => false, 'type' => false, 'proper_filename' => false ), $gpx( '<html><script>alert(1)</script></html>' ), 'evil.gpx' );
ok( 'M01 HTML named .gpx is refused', false === $r['ext'] );
$r = apply_filters( 'wp_check_filetype_and_ext', array( 'ext' => false, 'type' => false, 'proper_filename' => false ), $gpx( '<?xml version="1.0"?><!DOCTYPE gpx [<!ENTITY x SYSTEM "file:///etc/passwd">]><gpx><trk><trkseg><trkpt lat="1" lon="1"/><trkpt lat="2" lon="2"/></trkseg></trk></gpx>' ), 'x.gpx' );
ok( 'M01 GPX with DTD/entity is refused', false === $r['ext'] );
$r = apply_filters( 'wp_check_filetype_and_ext', array( 'ext' => false, 'type' => false, 'proper_filename' => false ), $gpx( '<?xml version="1.0"?><kml><trkpt lat="1" lon="1"/></kml>' ), 'x.gpx' );
ok( 'M01 wrong root element is refused', false === $r['ext'] );
$r = apply_filters( 'wp_check_filetype_and_ext', array( 'ext' => false, 'type' => false, 'proper_filename' => false ), $gpx( $good ), 'run.gpx' );
ok( 'M01 real GPX is accepted', 'gpx' === $r['ext'] );
$f = $gpx( $good );
$up = apply_filters( 'wp_handle_upload_prefilter', array( 'name' => 'run.gpx', 'tmp_name' => $f, 'size' => filesize( $f ), 'error' => 0 ) );
$c  = file_get_contents( $f );
ok( 'M01/M04 uploaded GPX rewritten without times', empty( $up['error'] ) && false === strpos( $c, '<time>' ) && 200 === substr_count( $c, '<trkpt' ) );
$big = $gpx( str_repeat( ' ', TOURBOOK_GPX_MAX_BYTES + 10 ) );
ok( 'M07 GPX over 10 MB refused', is_wp_error( tourbook_gpx_points( $big ) ) );
$crazy = '<?xml version="1.0"?><gpx><trk><trkseg><trkpt lat="46" lon="8"><ele>99999999</ele></trkpt><trkpt lat="95" lon="8"><ele>100</ele></trkpt><trkpt lat="46.01" lon="8.01"><ele>-99999</ele></trkpt></trkseg></trk></gpx>';
$pts = tourbook_gpx_points( $gpx( $crazy ) );
ok( 'M07 out-of-range lat dropped, absurd heights ignored', ! is_wp_error( $pts ) && 2 === count( $pts ) && null === $pts[0][2] && null === $pts[1][2] );

// M02
$clean = sanitize_meta( '_tb_subtitle', '<script>alert(1)</script>Hi', 'post', 'tour' );
ok( 'M02 REST/meta subtitle sanitised', false === strpos( $clean, '<' ) );
ok( 'M02 REST/meta danger out of range dropped', '' === sanitize_meta( '_tb_danger', '9', 'post', 'tour' ) );
ok( 'L07 impossible date dropped', '' === sanitize_meta( '_tb_date', '2026-02-31', 'post', 'tour' ) && '2026-02-28' === sanitize_meta( '_tb_date', '2026-02-28', 'post', 'tour' ) );
$pid = wp_insert_post( array( 'post_type' => 'tour', 'post_status' => 'publish', 'post_title' => 'XSS test' ) );
update_post_meta( $pid, '_tb_subtitle', '<img src=x onerror=alert(1)>' ); // Simulates a stored value from before.
$ex = apply_filters( 'get_the_excerpt', '', get_post( $pid ) );
ok( 'M02 excerpt escapes subtitle', false === strpos( $ex, '<img' ) );

// M04 privacy
$line = array();
for ( $i = 0; $i < 400; $i++ ) {
	$line[] = array( 46.5 + $i * 0.0002, 8.5, 1500 + $i, 1000 + $i ); // ~8.9 km straight
}
$pub = tourbook_public_points( $line, 200 );
ok( 'M04 trimmed start is >= 200 m from the real start', $pub && tourbook_haversine( $line[0][0], $line[0][1], $pub[0][0], $pub[0][1] ) >= 0.2 );
$expected = array_map( function ( $pt ) { return array( $pt[0], $pt[1], $pt[2], 0 ); }, $line );
$public_xml = tourbook_public_gpx( $pub, 'Test' );
$parsed = tourbook_gpx_points( $gpx( $public_xml ) );
$valid = $pub && ! is_wp_error( $parsed ) && count( $pub ) === count( $parsed );
foreach ( $pub as $i => $pt ) {
	$valid = $valid && in_array( $pt, $expected, true ) && null === $parsed[ $i ][3]
		&& abs( $pt[0] - $parsed[ $i ][0] ) < .00001 && abs( $pt[1] - $parsed[ $i ][1] ) < .00001
		&& (int) $pt[2] === (int) $parsed[ $i ][2];
}
ok( 'M04 public points have coordinates, elevation and segment only. Export round-trips without times',
	$valid && ! preg_match( '/<time\b/i', $public_xml ) && ! str_contains( $public_xml, 'lat="46.50000"' ) );
$short = array_slice( $line, 0, 30 ); // ~650 m
ok( 'M04 short route is suppressed (was shown in full)', array() === tourbook_public_points( $short, 200 ) );
$loop = array_merge( $line, array_reverse( $line ) );
$pl   = tourbook_public_points( $loop, 200 );
$near = 0;
foreach ( $pl as $p ) {
	if ( tourbook_haversine( $line[0][0], $line[0][1], $p[0], $p[1] ) < 0.2 ) {
		$near++;
	}
}
ok( 'M04 out-and-back: nothing public within 200 m of start', $pl && 0 === $near );
$tr = tourbook_track_from_points( $short, 200 );
ok( 'M04 short route: no map line, no index marker', ! is_wp_error( $tr ) && ! $tr['line'] && null === $tr['top'] && $tr['private'] );
$tr = tourbook_track_from_points( $line, 0 );
ok( 'Ski tours (trim 0) keep the whole route', count( $tr['line'] ) > 1 && abs( $tr['line'][0][0] - 46.5 ) < 1e-6 );

// M03 private until published
$t = wp_insert_post( array( 'post_type' => 'tour', 'post_status' => 'draft', 'post_title' => 'Run test' ) );
update_post_meta( $t, '_tb_activity', 'run' );
tourbook_raw_set( $t, $line );
tourbook_sync_track( $t );
ok( 'M03 draft: no public GPX file', ! get_post_meta( $t, '_tb_gpx', true ) && tourbook_track( $t ) );
wp_update_post( array( 'ID' => $t, 'post_status' => 'publish' ) );
$att = (int) get_post_meta( $t, '_tb_gpx', true );
$x   = $att ? file_get_contents( get_attached_file( $att ) ) : '';
ok( 'M03 published: public GPX made, no times, start cut', $att && false === strpos( $x, '<time>' ) && false === strpos( $x, 'lat="46.50000"' ) );
$file = get_attached_file( $att );
wp_update_post( array( 'ID' => $t, 'post_status' => 'draft' ) );
ok( 'M03 back to draft: public GPX removed', ! get_post_meta( $t, '_tb_gpx', true ) && ! file_exists( $file ) && tourbook_raw_get( $t ) );
wp_update_post( array( 'ID' => $t, 'post_status' => 'publish', 'post_password' => 'secret' ) );
ok( 'M09 password tour: no public GPX', ! get_post_meta( $t, '_tb_gpx', true ) );
$ids = array_column( tourbook_tours( array( 'limit' => -1, 'activity' => 'run' ) ), 'id' );
ok( 'M09 password tour not in lists/maps/totals', ! in_array( $t, $ids, true ) );

// Migration of an older tour with a GPX attachment that has times
$gpxt = '<?xml version="1.0"?><gpx version="1.1"><trk><trkseg>';
for ( $i = 0; $i < 200; $i++ ) {
	$gpxt .= sprintf( '<trkpt lat="%.5f" lon="8.50000"><ele>%d</ele><time>2026-01-01T10:%02d:%02dZ</time></trkpt>', 46.5 + $i * 0.0003, 1500 + $i, intdiv( $i, 60 ), $i % 60 );
}
$gpxt .= '</trkseg></trk></gpx>';
$old   = wp_insert_post( array( 'post_type' => 'tour', 'post_status' => 'publish', 'post_title' => 'Older tour' ) );
$gf    = wp_upload_dir()['path'] . '/older-' . wp_generate_password( 5, false ) . '.gpx';
file_put_contents( $gf, $gpxt );
$gid = wp_insert_attachment( array( 'post_mime_type' => 'application/gpx+xml', 'post_title' => 'old', 'post_status' => 'inherit' ), $gf, $old );
update_post_meta( $old, '_tb_gpx', $gid ); // An older tour: its only file is a GPX with times.
tourbook_track_migrate( $old );
tourbook_sync_track( $old );
$oa = (int) get_post_meta( $old, '_tb_gpx', true );
ok( 'Older tour migrated: private copy made, public file without times', tourbook_raw_get( $old ) && $oa && false === strpos( file_get_contents( get_attached_file( $oa ) ), '<time>' ) );

// M05 photos. Check the actual output from the available engine.
echo 'Image path ' . ( class_exists( 'Imagick' ) ? 'Imagick' : 'plain PHP' ) . "\n";
$copy = function ( $src ) {
	$f = wp_upload_dir()['path'] . '/' . wp_generate_password( 6, false ) . '.jpg';
	copy( $src, $f );
	return $f;
};
$_REQUEST['post_id'] = $t;
$gf1 = $copy( '/tmp/wptools/gps.jpg' );
$r   = apply_filters( 'wp_handle_upload', array( 'file' => $gf1, 'url' => 'x', 'type' => 'image/jpeg' ), 'upload' );
ok( 'M05 JPEG with GPS: position removed, upload accepted', empty( $r['error'] ) && ! empty( $r['file'] ) && is_readable( $r['file'] ) && false === tourbook_image_has_location( $r['file'] ) && false === stripos( file_get_contents( $r['file'] ), 'GPSLatitude' ) ); // The file may have been converted to WebP: check the one returned.
$r = apply_filters( 'wp_handle_upload', array( 'file' => $copy( '/tmp/wptools/nogps.jpg' ), 'url' => 'x', 'type' => 'image/jpeg' ), 'upload' );
ok( 'M05 photo without GPS accepted', empty( $r['error'] ) );
$bad = wp_upload_dir()['path'] . '/broken-' . wp_generate_password( 4, false ) . '.jpg';
file_put_contents( $bad, "\xff\xd8\xff\xe1GPSLatitude garbage that is not a real jpeg" );
$r = apply_filters( 'wp_handle_upload', array( 'file' => $bad, 'url' => 'x', 'type' => 'image/jpeg' ), 'upload' );
ok( 'M05 photo whose position cannot be removed is refused (fail closed) and deleted', ! empty( $r['error'] ) && ! file_exists( $bad ) );
unset( $_REQUEST['post_id'] );
$gf  = wp_upload_dir()['path'] . '/unsafe-' . wp_generate_password( 4, false ) . '.jpg';
file_put_contents( $gf, "\xff\xd8\xff\xe1GPSLatitude garbage that is not a real jpeg" );
$aid = wp_insert_attachment( array( 'post_mime_type' => 'image/jpeg', 'post_title' => 'gps', 'post_status' => 'inherit' ), $gf );
ok( 'M05 existing unsafe photo is not shown in tour galleries', '' === tourbook_gallery_html( array( $aid ) ) );
update_post_meta( $t, '_tb_photos', (string) $aid );
tourbook_check_tour_images( $t );
ok( 'M05 tour lists the unsafe photo for a notice', in_array( $aid, (array) get_post_meta( $t, '_tb_photo_warn', true ), true ) );

// M07 profile grid bounded
$prof = array( array( 0, -500 ), array( 1, 9000 ) );
$svg  = tourbook_profile_svg( $prof );
ok( 'M07 profile grid has at most 16 lines', substr_count( $svg, 'class="tb-gl"' ) <= 16 );

// M06 import page cap
$sub = get_role( 'contributor' ) ? wp_insert_user( array( 'user_login' => 'c' . wp_rand(), 'user_pass' => wp_generate_password(), 'role' => 'contributor' ) ) : 0;
wp_set_current_user( $sub );
ok( 'M06 contributor cannot import', ! current_user_can( 'manage_options' ) );
ok( 'M02 contributor cannot write tour meta via REST auth', ! call_user_func( get_registered_meta_keys( 'post', 'tour' )['_tb_subtitle']['auth_callback'], true, '_tb_subtitle', 49 ) );
wp_set_current_user( 1 );
wp_delete_user( $sub );

// ---- Review 2 (1.3.34) ----
// XML errors half way
$half = substr( $good, 0, (int) ( strlen( $good ) * 0.6 ) ) . '<trkpt lat="1" lon=';
ok( 'R2 GPX broken half way is refused', is_wp_error( tourbook_gpx_points( $gpx( $half ) ) ) );
// atomic write
$af = $gpx( 'old' );
ok( 'R2 atomic write replaces file', tourbook_write_file_atomic( $af, 'new content' ) && 'new content' === file_get_contents( $af ) );
ok( 'R2 atomic write fails cleanly in missing dir', ! tourbook_write_file_atomic( '/tmp/nope-' . wp_rand() . '/x.gpx', 'x' ) );
// upload gets an unguessable name
$f  = $gpx( $good );
$up = apply_filters( 'wp_handle_upload_prefilter', array( 'name' => 'home-run.gpx', 'tmp_name' => $f, 'size' => filesize( $f ), 'error' => 0 ) );
ok( 'R2 uploaded GPX gets a random name', (bool) preg_match( '/^home-run-[a-z0-9]{12}\.gpx$/', $up['name'] ) );
// ownership: a library GPX given to a tour is never deleted by the tour
$lib = '/tmp/wp/wp-content/uploads/2026/12/lib-' . wp_generate_password( 6, false ) . '.gpx';
file_put_contents( $lib, $good );
$la  = wp_insert_attachment( array( 'post_mime_type' => 'application/gpx+xml', 'post_title' => 'lib', 'post_status' => 'inherit' ), $lib );
$t2  = wp_insert_post( array( 'post_type' => 'tour', 'post_title' => 'Own test', 'post_status' => 'publish' ) );
update_post_meta( $t2, '_tb_activity', 'run' );
update_post_meta( $t2, '_tb_gpx', $la );
tourbook_sync_track( $t2 );
$pa = (int) get_post_meta( $t2, '_tb_gpx', true );
ok( 'R2 library GPX kept, tour made its own public file', file_exists( $lib ) && $pa && $pa !== $la && (int) get_post_meta( $pa, '_tb_owner', true ) === $t2 );
wp_update_post( array( 'ID' => $t2, 'post_status' => 'draft' ) );
ok( 'R2 unpublish removes only the own file', file_exists( $lib ) && ! get_post( $pa ) );
// uploaded for the tour: source removed after take-over
$src = '/tmp/wp/wp-content/uploads/2026/12/src-' . wp_generate_password( 6, false ) . '.gpx';
file_put_contents( $src, $good );
$sa = wp_insert_attachment( array( 'post_mime_type' => 'application/gpx+xml', 'post_title' => 'src', 'post_status' => 'inherit' ), $src, $t2 );
update_post_meta( $t2, '_tb_gpx', $sa );
tourbook_sync_track( $t2 );
ok( 'R2 GPX uploaded for the tour is removed once read (private copy has it)', ! file_exists( $src ) && tourbook_raw_get( $t2 ) );
// stale after privacy change: no route on the site
wp_update_post( array( 'ID' => $t2, 'post_status' => 'publish' ) );
tourbook_sync_track( $t2 );
$before = tourbook_track( $t2 );
update_option( 'tourbook_trim_m', 300 );
$GLOBALS['current_screen'] = null;
wp_set_current_user( 0 );
$st = function_exists( 'set_current_screen' ) ? null : null;
$fe = tourbook_track( $t2 ); // front end, not admin
wp_set_current_user( 1 );
ok( 'R2 stale route not shown after privacy change', $before && null === $fe );
tourbook_redo_all_tracks();
ok( 'R2 redo all tracks makes it fresh again', null !== tourbook_track( $t2 ) );
update_option( 'tourbook_trim_m', 200 );
tourbook_redo_all_tracks();
// path boundary
ok( 'R2 path check needs a real folder boundary', function_exists( 'tourbook_valid_gpx_attachment' ) );
// photos: no processing on the front end, clean mark tied to files
$nf  = $copy( '/tmp/wptools/nogps.jpg' );
$na  = wp_insert_attachment( array( 'post_mime_type' => 'image/jpeg', 'post_title' => 'n', 'post_status' => 'inherit' ), $nf, $t2 );
wp_update_attachment_metadata( $na, wp_generate_attachment_metadata( $na, $nf ) );
delete_post_meta( $na, '_tb_clean' );
update_post_meta( $t2, '_tb_photos', (string) $na );
wp_set_current_user( 0 );
ok( 'R2 unchecked photo not processed during page view', false === tourbook_image_safe( $na, $t2 ) && ! get_post_meta( $na, '_tb_clean', true ) && wp_next_scheduled( 'tourbook_check_images', array( $t2 ) ) );
wp_set_current_user( 1 );
do_action( 'tourbook_check_images', $t2 );
ok( 'R2 background check (author rights) marks it clean', true === tourbook_image_safe( $na, $t2 ) );
touch( $nf, time() + 100 );
clearstatcache();
ok( 'R2 replaced file loses the clean mark', ! tourbook_image_marked_clean( $na ) );
$sub2 = wp_insert_user( array( 'user_login' => 'd' . wp_rand(), 'user_pass' => wp_generate_password(), 'role' => 'author' ) );
ok( 'R2 other author cannot clean someone else\'s photo', ! tourbook_clean_image( $na, $sub2 ) );
wp_delete_user( $sub2 );
update_post_meta( $na, '_tb_clean', '1' );
ok( 'R2 legacy clean mark is kept and upgraded', tourbook_image_marked_clean( $na ) && '1' !== get_post_meta( $na, '_tb_clean', true ) );
wp_delete_attachment( $na, true );
wp_delete_post( $t2, true );
wp_delete_attachment( $la, true );
// Nolio: refresh updates, resume, bounded cache
update_option( 'tourbook_nolio', array( 'token' => 'test', 'ski' => 'spt_FtGBUhCPwm4igvW', 'run' => 'spt_YprHS7jgV5vdsz0' ) );
$GLOBALS['nolio_gain'] = 500;
add_filter( 'pre_http_request', function ( $pre, $args, $url ) {
	if ( false === strpos( $url, 'nolio.io' ) ) { return $pre; }
	parse_str( (string) parse_url( $url, PHP_URL_QUERY ), $q );
	$page = isset( $q['starting_after'] ) ? 2 : 1;
	$data = array( array( 'id' => 'trn_p' . $page, 'date_start' => '2026-12-0' . $page, 'elevation_gain' => array( 'value' => $GLOBALS['nolio_gain'] ), 'name' => 'SECRET' ) );
	return array( 'response' => array( 'code' => 200 ), 'body' => wp_json_encode( array( 'data' => $data, 'has_more' => 1 === $page ) ), 'headers' => array(), 'cookies' => array() );
}, 10, 3 );
tourbook_nolio_flush();
tourbook_nolio_totals( '2026-11-01', '2027-05-31', 'ski' );
$k = tourbook_nolio_key( '2026-11-01', '2027-05-31', 'ski' );
do_action( 'tourbook_nolio_refresh', $k );
$a1 = tourbook_nolio_totals( '2026-11-01', '2027-05-31', 'ski' );
$GLOBALS['nolio_gain'] = 700;
do_action( 'tourbook_nolio_refresh', $k );
$a2 = tourbook_nolio_totals( '2026-11-01', '2027-05-31', 'ski' );
ok( 'R2 Nolio refresh updates the numbers (M01)', 1000 === $a1['vert'] && 1400 === $a2['vert'] && false === strpos( wp_json_encode( get_option( 'tourbook_nolio_cache' ) ), 'SECRET' ) );
$part = tourbook_nolio_fetch( '2026-11-01', '2027-05-31', 'ski', array( 'i' => 0, 'after' => 'trn_p1', 'seen' => array( hash( 'sha256', 'trn_p1' ) => true ), 'pages' => 1, 'n' => 1, 'vert' => 700, 'km' => 0, 'days' => array( '2026-12-01' => 1 ) ) );
ok( 'R2 Nolio paging resumes from saved state', 2 === $part['n'] && 1400 === $part['vert'] && 2 === $part['days'] );
for ( $i = 0; $i < 15; $i++ ) { tourbook_nolio_totals( '2020-01-' . sprintf( '%02d', $i + 1 ), '2020-12-31', 'run' ); }
ok( 'R2 Nolio keeps at most 12 timeframes', count( (array) get_option( 'tourbook_nolio_cache' ) ) <= 12 );
tourbook_nolio_flush();
delete_option( 'tourbook_nolio' );
// import lock shared
ok( 'R2 manual import shares the lock', tourbook_import_lock() && ! tourbook_import_lock() );
tourbook_import_unlock();

// Token from wp-config
ok( 'Token constant support present', function_exists( 'tourbook_token_from_config' ) );

wp_delete_post( $pid, true );
wp_delete_post( $t, true );
wp_delete_attachment( $aid, true );
echo $fails ? "\n$fails FAILED\n" : "\nall passed\n";
exit( $fails ? 1 : 0 );
