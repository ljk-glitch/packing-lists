<?php
/* Clean page: turning it on keeps the Elementor layout intact and makes sure the title shows; turning it off restores the
   layout. WordPress is stubbed, synthetic layouts only. Run: php tourbook-wp/tests/clean-page-checks.php */
define( 'ABSPATH', '/tmp/' ); define( 'TOURBOOK_DIR', __DIR__ . '/../tourbook/' ); define( 'TOURBOOK_URL', '/' ); define( 'TOURBOOK_VERSION', 'test' );
$fails = 0; function ok( $n, $c, $x = '' ) { global $fails; echo ( $c ? 'PASS ' : 'FAIL ' ) . $n . ( $c || '' === $x ? '' : '  -> ' . $x ) . "\n"; if ( ! $c ) { $fails++; } }
function add_action() {} function add_filter() {} function __( $s ) { return $s; } function wp_json_encode( $v, $f = 0 ) { return json_encode( $v, $f ); } function wp_slash( $v ) { return $v; }
$store = array(); function update_post_meta( $i, $k, $v ) { global $store; $store[ $i ][ $k ] = $v; } function delete_post_meta( $i, $k ) { global $store; unset( $store[ $i ][ $k ] ); } function get_post_meta( $i, $k ) { global $store; return $store[ $i ][ $k ] ?? ''; }
function tourbook_is_elementor_built( $id ) { return true; } function tourbook_el_clear_cache() {}
function tourbook_el_id() { static $n = 0; return 'x' . ++$n; }
function tourbook_el_widget( $t, $s = array() ) { return array( 'id' => tourbook_el_id(), 'elType' => 'widget', 'widgetType' => $t, 'settings' => (object) $s, 'elements' => array() ); }
function tourbook_el_section( $w, $s = array() ) { return array( 'id' => tourbook_el_id(), 'elType' => 'section', 'settings' => (object) $s, 'elements' => array( array( 'id' => tourbook_el_id(), 'elType' => 'column', 'settings' => array(), 'elements' => $w ) ) ); }
require __DIR__ . '/../tourbook/includes/clean-page.php';
function sec( $w ) { return array( 'id' => 's', 'elType' => 'section', 'settings' => array(), 'elements' => array( array( 'id' => 'c', 'elType' => 'column', 'settings' => array(), 'elements' => array( $w ) ) ) ); }
function wd( $t, $s = array() ) { return array( 'id' => 'w' . $t, 'elType' => 'widget', 'widgetType' => $t, 'settings' => $s, 'elements' => array() ); }
function titles( $json ) { return substr_count( $json, '"show_title":"yes"' ); }

// 1. old layout: logo, header with strip but title off, stats
$old = json_encode( array( sec( wd( 'tourbook-logo' ) ), sec( wd( 'tourbook-header', array( 'show_title' => '', 'show_kicker' => 'yes' ) ) ), sec( wd( 'tourbook-stats' ) ) ) );
$store[1]['_elementor_data'] = $old; tourbook_clean_set( 1, true );
ok( 'clean flag set', 1 === $store[1]['_tb_clean'] );
ok( 'title switched on in the existing header widget, no extra section', 1 === titles( $store[1]['_elementor_data'] ) && 3 === count( json_decode( $store[1]['_elementor_data'], true ) ), $store[1]['_elementor_data'] );
ok( 'other widgets untouched', false !== strpos( $store[1]['_elementor_data'], 'tourbook-stats' ) && false !== strpos( $store[1]['_elementor_data'], 'tourbook-logo' ) );
tourbook_clean_set( 1, false );
ok( 'turning off restores the layout exactly', $store[1]['_elementor_data'] === $old && ! isset( $store[1]['_tb_clean'] ) );

// 2. layout without any header widget: a title section is added after the logo
$bare = json_encode( array( sec( wd( 'tourbook-logo' ) ), sec( wd( 'tourbook-stats' ) ) ) );
$store[2]['_elementor_data'] = $bare; tourbook_clean_set( 2, true ); $d = json_decode( $store[2]['_elementor_data'], true );
ok( 'section added right after the logo', 3 === count( $d ) && 'tourbook-header' === $d[1]['elements'][0]['elements'][0]['widgetType'] && 'tourbook-stats' === $d[2]['elements'][0]['elements'][0]['widgetType'] );
$d[2]['settings']['x'] = 1; $store[2]['_elementor_data'] = json_encode( $d ); tourbook_clean_set( 2, false );
ok( 'edited since: turning off does not overwrite the new layout', false !== strpos( $store[2]['_elementor_data'], '"x":1' ) );

// 3. layout that already shows the title: unchanged
$ok = json_encode( array( sec( wd( 'tourbook-logo' ) ), sec( wd( 'tourbook-header', array( 'show_title' => 'yes' ) ) ) ) );
$store[3]['_elementor_data'] = $ok; tourbook_clean_set( 3, true );
ok( 'layout with a title is left alone', $store[3]['_elementor_data'] === $ok && ! isset( $store[3]['_tb_clean_backup'] ) );
exit( $fails ? 1 : 0 );
