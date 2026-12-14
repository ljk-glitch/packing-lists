<?php
/* Rides, passes, supplementary-stage labels, day list and profile-to-map points, no WordPress needed (a few functions are stubbed,
   the plugin functions under test are loaded from the real source). Synthetic data only. Run: php tourbook-wp/tests/cycling-checks.php */
define( 'ABSPATH', '/tmp/' );
$fails = 0; function ok( $n, $c, $x = '' ) { global $fails; echo ( $c ? 'PASS ' : 'FAIL ' ) . $n . ( $c || '' === $x ? '' : '  -> ' . $x ) . "\n"; if ( ! $c ) { $fails++; } }
function __( $s ) { return $s; } function _n( $a, $b, $n ) { return 1 === $n ? $a : $b; } function add_action() {} function add_filter() {} function apply_filters( $t, $v ) { return $v; }
function wp_json_encode( $v ) { return json_encode( $v ); } function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function esc_html( $s ) { return htmlspecialchars( (string) $s ); } function esc_html__( $s ) { return esc_html( $s ); } function esc_attr( $s ) { return esc_html( $s ); } function esc_attr__( $s ) { return esc_html( $s ); }
function tourbook_num( $n ) { return number_format( (float) $n ); } function tourbook_km( $n ) { return (string) round( (float) $n, 1 ); }
function tourbook_date( $d ) { return date( 'D j M', strtotime( $d ) ); } define( 'DAY_IN_SECONDS', 86400 );
function get_option( $k, $d = false ) { return $d; } $store = array(); function get_post_meta( $i, $k ) { global $store; return $store[ $i ][ $k ] ?? ''; } function update_post_meta( $i, $k, $v ) { global $store; $store[ $i ][ $k ] = $v; } function delete_post_meta() {} function wp_slash( $v ) { return $v; }
function tourbook_private_places() { return array(); } function tourbook_private_filter( $p ) { return $p; } function is_wp_error( $x ) { return false; }

/* load single functions from the plugin source */
function load_fn( $file, $name ) { $src = file_get_contents( __DIR__ . '/../tourbook/includes/' . $file ); if ( ! preg_match( '/\nfunction ' . $name . '\(.*?\n}\n/s', $src, $m ) ) { die( "missing $name\n" ); } eval( $m[0] ); }
foreach ( array( 'tourbook_time_seconds', 'tourbook_avg_speed', 'tourbook_hm', 'tourbook_part_stages', 'tourbook_profile_map_points', 'tourbook_sport_label' ) as $f ) { load_fn( 'render.php', $f ); }
load_fn( 'data.php', 'tourbook_passes_list' );
require __DIR__ . '/../tourbook/includes/import.php';

/* import */
$d = array( 'id' => 'r1', 'name' => 'Synthetic ride', 'date' => '2026-08-01', 'dateEnd' => '2026-08-03', 'kind' => 'ride', 'dist' => '412.5', 'gain' => '8200', 'dur' => '19:30', 'danger' => 3, 'plan' => 'turned',
	'region' => 'Uri, Switzerland', 'partners' => 'PRIVATE_PARTNER_CANARY', 'story' => 'PRIVATE_STORY_CANARY',
	'passes' => array( array( 'n' => 'Grimselpass', 'e' => 2164, 'lat' => 46.57, 'lon' => 8.33 ), array( 'n' => 'Furka, pass <b>x</b>', 'e' => 2429 ), array( 'n' => '', 'e' => 1 ) ),
	'stages' => array(
		array( 'nolio' => 'a1', 'sport' => 'spt_B41yRYTUXKNmWr8', 'date' => '2026-08-01', 'name' => 'PRIVATE_STAGE_NAME_CANARY', 'dist' => '120', 'gain' => '2400', 'dur' => '5:00', 'maxElev' => '2164' ),
		array( 'nolio' => 'a2', 'sport' => 'spt_B41yRYTUXKNmWr8', 'date' => '2026-08-02', 'dist' => '150', 'gain' => '3000', 'dur' => '6:30', 'maxElev' => '2429', 'label' => 'LABEL_IGNORED_ON_PRIMARY' ),
		array( 'nolio' => 'a3', 'sport' => 'spt_kNYHjuEzDJRiYCX', 'date' => '2026-08-01', 'dist' => '6', 'gain' => '80', 'dur' => '0:40', 'sup' => 1, 'label' => 'evening run <i>' . str_repeat( 'x', 60 ), 'name' => 'PRIVATE_STAGE_NAME_CANARY' ),
	) );
$t = tourbook_debrief_public( $d ); $dump = json_encode( $t );
ok( 'ride: activity ride, avalanche fields empty', 'ride' === $t['activity'] && '' === $t['danger'] && '' === $t['danger_sub'] );
ok( 'ride: passes arrive as one comma list, commas and tags removed from names', 'Grimselpass (2164 m), Furka pass x (2429 m)' === $t['passes'], $t['passes'] );
ok( 'ride: region string is the joined regions', 'Uri, Switzerland' === $t['region'] );
foreach ( array( 'PRIVATE_PARTNER_CANARY', 'PRIVATE_STORY_CANARY', 'PRIVATE_STAGE_NAME_CANARY' ) as $c ) { ok( "ride: $c is not in the public data", false === strpos( $dump, $c ) ); }
ok( 'stage label: kept (30 chars, no tags) for a supplementary stage only', 30 >= strlen( $t['stages'][2]['label'] ) && 0 === strpos( $t['stages'][2]['label'], 'evening run' ) && false === strpos( $t['stages'][2]['label'], '<' ) && '' === $t['stages'][1]['label'], json_encode( array_column( $t['stages'], 'label' ) ) );
ok( 'non-ride tours keep looked-up passes (list under the summits)', 'Fuorcla X (2800 m)' === tourbook_debrief_public( array( 'id' => 's2', 'name' => 'Ski', 'date' => '2026-02-01', 'passes' => array( array( 'n' => 'Fuorcla X', 'e' => 2800 ) ) ) )['passes'] );

/* numbers */
ok( 'average speed = distance / time shown', 19.0 === tourbook_avg_speed( 95, '5:00' ) && 0 === tourbook_avg_speed( 0, '5:00' ) && 0 === tourbook_avg_speed( 50, '' ) );
ok( 'elapsed time switch changes the speed (time shown is the time in use)', tourbook_avg_speed( 100, '4:00' ) > tourbook_avg_speed( 100, '4:40' ) );
ok( 'passes list', array( 'Grimselpass (2164 m)', 'Furka pass x (2429 m)' ) === tourbook_passes_list( array( 'passes' => $t['passes'] ) ) && array() === tourbook_passes_list( array() ) );

/* day list */
$store_stages = array(
	array( 'date' => '2026-06-20', 'sport' => 'spt_x', 'dist' => 12.9, 'gain' => 1419, 'time' => '3:36', 'high' => 2485, 'sup' => 0, 'label' => '' ),
	array( 'date' => '2026-06-20', 'sport' => 'spt_kNYHjuEzDJRiYCX', 'dist' => 5.9, 'gain' => 398, 'time' => '0:47', 'high' => 0, 'sup' => 1, 'label' => 'evening run' ),
	array( 'date' => '2026-06-21', 'sport' => 'spt_x', 'dist' => 21.5, 'gain' => 1341, 'time' => '6:10', 'high' => 2838, 'sup' => 0, 'label' => '' ),
	array( 'date' => '2026-06-23', 'sport' => 'spt_kNYHjuEzDJRiYCX', 'dist' => 9, 'gain' => 100, 'time' => '1:00', 'high' => 0, 'sup' => 1, 'label' => '' ),
);
update_post_meta( 1, '_tb_stages', json_encode( $store_stages ) );
$h = tourbook_part_stages( array( 'id' => 1 ) );
ok( 'day list: two primary day rows with bold km, evening run indented under day 1 with its label', 2 === substr_count( $h, 'class="tb-day"' ) && false !== strpos( $h, '<b class="tb-dkm">12.9 km</b>' ) && false !== strpos( $h, '+ evening run · 5.9 km' ), $h );
ok( 'day list: day numbers count calendar days (rest days leave a gap)', false !== strpos( $h, '<b>1</b>' ) && false !== strpos( $h, '<b>2</b>' ) );
ok( 'day list: total row sums primary stages only (34.4 km, 9:46), high point = max', false !== strpos( $h, '34.4 km · ↑ 2,760 m · 9:46 · high 2,838 m' ), $h );
ok( 'day list: one training line, unlabelled supplementary stage falls back to the sport name', false !== strpos( $h, 'also (training' ) && false !== strpos( $h, 'running 1×' ) && false !== strpos( $h, 'evening run 1×' ) );
ok( 'day list: a supplementary stage on a rest day gets its own row, not lost', false !== strpos( $h, 'tb-day-sup' ) );

/* profile to map points: only samples on the public line */
$profile = array(); $pll = array(); $line = array();
for ( $i = 0; $i <= 20; $i++ ) { $profile[] = array( $i, 1000 + $i ); $pll[] = array( 46.0 + $i * 0.001, 8.0 ); }
for ( $i = 5; $i <= 20; $i++ ) { $line[] = array( 46.0 + $i * 0.001, 8.0 ); } // the first five samples (start) were trimmed
$pm = tourbook_profile_map_points( array( 'profile' => $profile, 'pll' => $pll, 'line' => $line ) );
ok( 'profile map points: trimmed start is null, public part has coordinates', 21 === count( $pm ) && null === $pm[0] && null === $pm[3] && is_array( $pm[10] ) && is_array( $pm[20] ), json_encode( array_slice( $pm, 0, 7 ) ) );
ok( 'profile map points: no public line means no points at all', array() === tourbook_profile_map_points( array( 'profile' => $profile, 'pll' => $pll, 'line' => array() ) ) );
ok( 'profile map points: mismatched arrays are ignored', array() === tourbook_profile_map_points( array( 'profile' => $profile, 'pll' => array_slice( $pll, 1 ), 'line' => $line ) ) );

/* every file of includes/ is loaded: by tourbook.php, or (elementor-widgets.php) by another include. A lost require line once left the clean-page code unloaded. */
$main = file_get_contents( __DIR__ . '/../tourbook/tourbook.php' ); $inc = glob( __DIR__ . '/../tourbook/includes/*.php' ); $all_src = $main; foreach ( $inc as $f ) { $all_src .= file_get_contents( $f ); }
foreach ( $inc as $f ) { $b = basename( $f ); ok( "loaded: includes/$b", false !== strpos( $all_src, "includes/$b" ) && ( false !== strpos( $main, "includes/$b" ) || false !== strpos( str_replace( file_get_contents( $f ), '', $all_src ), $b ) ), 'no require line' ); }
ok( 'version in tourbook.php, TOURBOOK_VERSION and readme.txt agree', preg_match( '/Version:\s+(\S+)/', $main, $a ) && preg_match( "/TOURBOOK_VERSION', '([^']+)/", $main, $b ) && preg_match( '/Stable tag: (\S+)/', file_get_contents( __DIR__ . '/../tourbook/readme.txt' ), $c ) && $a[1] === $b[1] && $b[1] === $c[1] );

echo $fails ? "\n$fails FAILED\n" : "\nall passed\n"; exit( $fails ? 1 : 0 );
