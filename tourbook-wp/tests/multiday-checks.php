<?php
/* Multi-day trips, no WordPress needed (the few WordPress functions used are stubbed): stages are never connected,
   totals add up per stage, the importer keeps only public stage fields, one-day tours are unchanged.
   Synthetic data only. Run: php tourbook-wp/tests/multiday-checks.php */
define( 'ABSPATH', '/tmp/' );
$fails = 0; function ok( $n, $c, $x = '' ) { global $fails; echo ( $c ? 'PASS ' : 'FAIL ' ) . $n . ( $c || '' === $x ? '' : '  -> ' . $x ) . "\n"; if ( ! $c ) { $fails++; } }
function __( $s ) { return $s; } function _n( $a, $b, $n ) { return 1 === $n ? $a : $b; } function add_action() {} function add_filter() {} function apply_filters( $t, $v ) { return $v; }
function wp_json_encode( $v ) { return json_encode( $v ); } function esc_xml( $s ) { return htmlspecialchars( $s, ENT_XML1 ); } function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); }
class WP_Error { function __construct( $c = '', $m = '' ) { $this->m = $m; } } function is_wp_error( $x ) { return $x instanceof WP_Error; }
function tourbook_private_places() { return array(); } function tourbook_private_filter( $p ) { return $p; }
function get_post_status() { return "draft"; } function post_password_required() { return false; } function get_post_field() { return ""; } function tourbook_is_winter() { return false; } function get_option( $k, $d = false ) { return $d; }
function tourbook_private_sig() { return "x"; } function get_the_title() { return "T"; }
$store = array(); function update_post_meta( $i, $k, $v ) { global $store; $store[ $i ][ $k ] = is_string( $v ) ? stripslashes( $v ) : $v; } function delete_post_meta( $i, $k ) { global $store; unset( $store[ $i ][ $k ] ); }
function get_post_meta( $i, $k ) { global $store; return $store[ $i ][ $k ] ?? ''; } function wp_slash( $v ) { return $v; }
require __DIR__ . '/../tourbook/includes/gpx.php';
require __DIR__ . '/../tourbook/includes/import.php';

/* Two stages in different valleys, about 90 km apart (the way between them is transport, not part of the tour). */
function leg( $lat, $lon, $n, $up, $t0 ) { $o = array(); for ( $i = 0; $i < $n; $i++ ) { $o[] = array( $lat + $i * 0.001, $lon + $i * 0.0005, 1000 + $i * $up, $t0 + $i * 30 ); } return $o; }
$a = leg( 46.50, 9.80, 60, 10, 1000000 ); $b = leg( 46.00, 8.80, 40, 5, 1100000 );
$only_a = tourbook_track_from_points( array_map( function ( $p ) { $p[4] = 0; return $p; }, $a ), 0 );
$only_b = tourbook_track_from_points( array_map( function ( $p ) { $p[4] = 0; return $p; }, $b ), 0 );
$all = array(); foreach ( $a as $p ) { $p[4] = 0; $all[] = $p; } foreach ( $b as $p ) { $p[4] = 1; $all[] = $p; }
$tr = tourbook_track_from_points( $all, 0 );
ok( 'distance is the sum of the stages (transport between them not counted)', abs( $tr['dist'] - ( $only_a['dist'] + $only_b['dist'] ) ) < 0.05 && $tr['dist'] < 20, (string) $tr['dist'] );
ok( 'climb is counted per stage (no climb from the jump between stages)', $tr['gain'] === $only_a['gain'] + $only_b['gain'], $tr['gain'] . ' vs ' . ( $only_a['gain'] + $only_b['gain'] ) );
ok( 'moving time adds the stages and ignores the gap', $tr['seconds'] === $only_a['seconds'] + $only_b['seconds'] && $tr['seconds'] < 5000, (string) $tr['seconds'] );
ok( 'highest point is the maximum over the stages', $tr['max'] === max( $only_a['max'], $only_b['max'] ) );
ok( 'one separator in the profile, at the end of stage 1', 1 === count( $tr['seps'] ) && abs( $tr['seps'][0] - $only_a['dist'] ) < 0.05, json_encode( $tr['seps'] ) );
ok( 'map gets one line per stage, none connecting them', 2 === count( $tr['lines'] ) && 60 === count( $tr['lines'][0] ) && 40 === count( $tr['lines'][1] ), json_encode( array_map( 'count', $tr['lines'] ) ) );
$pub = tourbook_public_points( $all, 0 ); $gpx = tourbook_public_gpx( $pub, 'Test' );
ok( 'public GPX has one segment per stage and no timestamps', 2 === substr_count( $gpx, '<trkseg>' ) && false === strpos( $gpx, '<time>' ), (string) substr_count( $gpx, '<trkseg>' ) );
$trim = tourbook_public_points( $all, 200 ); $segs = array_unique( array_column( $trim, 3 ) );
ok( 'start trimming still applies at the very start and end of the whole trip, both stages stay', count( $trim ) < count( $all ) && 2 === count( $segs ) && $trim[0][0] > 46.50, count( $trim ) . ' points' );
$sa = tourbook_track_from_points( $a, 0 );
ok( 'a one-day track (no stage numbers) is unchanged: no separators, no per-stage lines', array() === $sa['seps'] && array() === $sa['lines'] && abs( $sa['dist'] - $only_a['dist'] ) < 1e-9 );

/* private copy keeps stage boundaries */
tourbook_raw_set_segments( 7, array( $a, $b ) ); $raw = tourbook_raw_get( 7 );
ok( 'private copy keeps both stages apart', 100 === count( $raw ) && 0 === $raw[59][4] && 1 === $raw[60][4] );
tourbook_raw_set( 7, $a );
ok( 'saving a plain track drops the stage boundaries', ! isset( tourbook_raw_get( 7 )[0][4] ) );

/* importer: only public stage fields */
function enc( $pts ) { $prev = array( 0, 0, 0, 0 ); $s = ''; $e = function ( $v ) { $v = $v < 0 ? ~( $v << 1 ) : $v << 1; $o = ''; while ( $v >= 0x20 ) { $o .= chr( ( 0x20 | ( $v & 0x1f ) ) + 63 ); $v >>= 5; } return $o . chr( $v + 63 ); };
	foreach ( $pts as $q ) { $c = array( (int) round( $q[0] * 1e5 ), (int) round( $q[1] * 1e5 ), (int) $q[2], (int) $q[3] ); for ( $i = 0; $i < 4; $i++ ) { $s .= $e( $c[ $i ] - $prev[ $i ] ); } $prev = $c; } return array( 'v' => 1, 't0' => 1000000, 'p' => $s ); }
$d = array( 'id' => 'm1', 'name' => 'Synthetic traverse', 'date' => '2026-07-01', 'dateEnd' => '2026-07-05', 'kind' => 'run', 'dist' => '1200', 'gain' => '9000', 'partners' => 'PRIVATE_PARTNER_CANARY', 'story' => 'PRIVATE_STORY_CANARY',
	'stages' => array(
		array( 'nolio' => 'n1', 'sport' => 'spt_x', 'date' => '2026-07-01', 'name' => 'PRIVATE_STAGE_NAME_CANARY', 'dist' => '20', 'gain' => '1500', 'dur' => '5:10', 'maxElev' => '2800', 'trk' => enc( $a ), 'story' => 'PRIVATE_STORY_CANARY' ),
		array( 'nolio' => 'n2', 'sport' => 'spt_x', 'date' => '2026-07-04', 'dist' => '18', 'gain' => '1200', 'dur' => '4:40', 'maxElev' => '2600', 'trk' => enc( $b ) ),
	) );
$t = tourbook_debrief_public( $d ); $dump = json_encode( $t );
ok( 'import: stages and last day arrive', 2 === count( $t['stages'] ) && '2026-07-05' === $t['date_end'] && 'backpack' === $t['activity'] );
foreach ( array( 'PRIVATE_PARTNER_CANARY', 'PRIVATE_STORY_CANARY', 'PRIVATE_STAGE_NAME_CANARY' ) as $c ) { ok( "import: $c is not in the public data", false === strpos( $dump, $c ) ); }
ok( 'import: a week of cycling-length distance is not rejected for multi-day', 1200.0 === $t['distance'] );
$one = tourbook_debrief_public( array( 'id' => 's1', 'name' => 'Synthetic day', 'date' => '2026-07-01', 'kind' => 'run', 'dist' => '1200', 'dateEnd' => '2026-07-05' ) );
ok( 'import: a one-day tour is unchanged (no stages, no end date, distance cap 1000 km, activity run)', array() === $one['stages'] && '' === $one['date_end'] && '' === $one['distance'] && 'run' === $one['activity'] );
$d['stages'][] = array( 'nolio' => 'r1', 'sport' => 'spt_kNYHjuEzDJRiYCX', 'date' => '2026-07-01', 'dist' => '8', 'gain' => '100', 'dur' => '0:45', 'sup' => 1, 'trk' => enc( leg( 46.7, 9.5, 20, 3, 1200000 ) ) );
$ts = tourbook_debrief_public( $d );
ok( 'import: supplementary flag is kept for the stage', 3 === count( $ts['stages'] ) && 1 === $ts['stages'][2]['sup'] && 0 === $ts['stages'][0]['sup'] );
tourbook_attach_stages( 8, $ts['stages'] ); $pubst = tourbook_stages( 8 );
ok( 'supplementary stage is not part of the route: only the two primary tracks are stored as segments, its numbers stay in the stage list', 3 === count( $pubst ) && 1 === $pubst[2]['sup'] && 80 + 20 > 0 && 100 === count( tourbook_raw_get( 8 ) ) && 1 === tourbook_raw_get( 8 )[99][4], (string) count( tourbook_raw_get( 8 ) ) );
$n = tourbook_attach_stages( 9, $t['stages'] );
ok( 'attach: both stage tracks stored as separate segments; stage numbers kept, no names or tracks in the public meta', 2 === $n && 2 === count( tourbook_stages( 9 ) ) && false === strpos( get_post_meta( 9, '_tb_stages' ), 'trk' ) );
echo $fails ? "\n$fails FAILED\n" : "\nall passed\n"; exit( $fails ? 1 : 0 );
