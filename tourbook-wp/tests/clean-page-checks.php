<?php
/* Clean page: turning it on keeps the Elementor layout intact and makes sure the title shows; turning it off restores the
   layout. WordPress is stubbed, synthetic layouts only. Run: php tourbook-wp/tests/clean-page-checks.php */
define( 'ABSPATH', '/tmp/' ); define( 'TOURBOOK_DIR', __DIR__ . '/../tourbook/' ); define( 'TOURBOOK_URL', '/' ); define( 'TOURBOOK_VERSION', 'test' );
$fails = 0; function ok( $n, $c, $x = '' ) { global $fails; echo ( $c ? 'PASS ' : 'FAIL ' ) . $n . ( $c || '' === $x ? '' : '  -> ' . $x ) . "\n"; if ( ! $c ) { $fails++; } }
function add_action() {} function add_filter() {} function __( $s ) { return $s; } function wp_json_encode( $v, $f = 0 ) { return json_encode( $v, $f ); } function wp_slash( $v ) { return $v; }
$store = array(); function update_post_meta( $i, $k, $v ) { global $store; $store[ $i ][ $k ] = $v; } function delete_post_meta( $i, $k ) { global $store; unset( $store[ $i ][ $k ] ); } function get_post_meta( $i, $k ) { global $store; return $store[ $i ][ $k ] ?? ''; }
function tourbook_is_elementor_built( $id ) { return true; } function tourbook_el_clear_cache() {} function tourbook_layout_template() { return 'elementor_header_footer'; }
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
ok( 'title switched on in the existing header widget, which moves into the logo section', 1 === titles( $store[1]['_elementor_data'] ) && 2 === count( json_decode( $store[1]['_elementor_data'], true ) ), $store[1]['_elementor_data'] );
ok( 'other widgets untouched', false !== strpos( $store[1]['_elementor_data'], 'tourbook-stats' ) && false !== strpos( $store[1]['_elementor_data'], 'tourbook-logo' ) );
tourbook_clean_set( 1, false );
ok( 'turning off restores the layout exactly', $store[1]['_elementor_data'] === $old && ! isset( $store[1]['_tb_clean'] ) );

// 2. layout without any header widget: a title section is added after the logo
$bare = json_encode( array( sec( wd( 'tourbook-logo' ) ), sec( wd( 'tourbook-stats' ) ) ) );
$store[2]['_elementor_data'] = $bare; tourbook_clean_set( 2, true ); $d = json_decode( $store[2]['_elementor_data'], true );
ok( 'title header goes into the logo section (like the finished tours), no extra section', 2 === count( $d ) && 'tourbook-logo' === $d[0]['elements'][0]['elements'][0]['widgetType'] && 'tourbook-header' === $d[0]['elements'][0]['elements'][1]['widgetType'] && 'tourbook-stats' === $d[1]['elements'][0]['elements'][0]['widgetType'] );
$d[1]['settings']['x'] = 1; $store[2]['_elementor_data'] = json_encode( $d ); tourbook_clean_set( 2, false );
ok( 'edited since: turning off does not overwrite the new layout', false !== strpos( $store[2]['_elementor_data'], '"x":1' ) );

// 3. layout that already shows the title: unchanged
$ok = json_encode( array( sec( wd( 'tourbook-logo' ) ), sec( wd( 'tourbook-header', array( 'show_title' => 'yes' ) ) ) ) );
$store[3]['_elementor_data'] = $ok; tourbook_clean_set( 3, true );
ok( 'layout with a title is left alone', $store[3]['_elementor_data'] === $ok && ! isset( $store[3]['_tb_clean_backup'] ) );

// 4. old layout with a stray empty section above the logo and big spacing on the logo and header sections
$big = array( 'padding' => array( 'unit' => 'px', 'top' => '120', 'right' => '0', 'bottom' => '60', 'left' => '0' ), 'height' => 'min-height', 'custom_height' => array( 'size' => 300 ) );
$s0 = sec( wd( 'spacer' ) ); $s1 = sec( wd( 'tourbook-logo' ) ); $s1['settings'] = $big; $s2 = sec( wd( 'tourbook-header', array( 'show_title' => '', 'show_kicker' => 'yes' ) ) ); $s2['settings'] = $big;
$store[4]['_elementor_data'] = json_encode( array( $s0, $s1, $s2, sec( wd( 'tourbook-stats' ) ) ) ); tourbook_clean_set( 4, true ); $d = json_decode( $store[4]['_elementor_data'], true );
ok( 'stray empty section above the logo is removed', 2 === count( $d ) && 'tourbook-logo' === $d[0]['elements'][0]['elements'][0]['widgetType'] );
ok( 'logo section spaced like the template', '17' === $d[0]['settings']['padding']['top'] && ! isset( $d[0]['settings']['custom_height'] ) );
ok( 'logo section (now with the title) has no fixed height', ! isset( $d[0]['settings']['height'] ) && ! isset( $d[0]['settings']['custom_height'] ) );
ok( 'sections after the header are not touched', 'tourbook-stats' === $d[1]['elements'][0]['elements'][0]['widgetType'] && array() === $d[1]['settings'] );
tourbook_clean_set( 4, false );
ok( 'turning off restores the old layout', $store[4]['_elementor_data'] === json_encode( array( $s0, $s1, $s2, sec( wd( 'tourbook-stats' ) ) ) ) );
ok( 'layout report lists sections', false !== strpos( tourbook_layout_report( 4 ), '1: padding' ) );

// 5. old tour without a page template gets the Elementor layout of new tours; turning off puts the old value back
$store[5]['_elementor_data'] = $ok; tourbook_clean_set( 5, true );
ok( 'old tour gets the Elementor page template', 'elementor_header_footer' === $store[5]['_wp_page_template'] );
tourbook_clean_set( 5, false );
ok( 'turning off removes it again (there was none)', ! isset( $store[5]['_wp_page_template'] ) );
$store[6]['_elementor_data'] = $ok; $store[6]['_wp_page_template'] = 'elementor_canvas'; tourbook_clean_set( 6, true ); tourbook_clean_set( 6, false );
ok( 'an Elementor template already set is left as it is', 'elementor_canvas' === $store[6]['_wp_page_template'] );

// 6. Andorra Coronallacs layout (overview pasted by Loris, shape only): logo section, separate header section (strip), lead text, hero header, stats, report, ...
$h2 = sec( wd( 'tourbook-header', array( 'show_title' => '', 'show_kicker' => 'yes' ) ) ); $h2['settings'] = array( 'padding' => array( 'top' => '16', 'right' => '12', 'bottom' => '16', 'left' => '12' ) );
$l1 = sec( wd( 'tourbook-logo' ) ); $l1['settings'] = array( 'padding' => array( 'top' => '17', 'right' => '16', 'bottom' => '0', 'left' => '16' ) );
$andorra = array( $l1, $h2, sec( wd( 'text-editor', array( 'editor' => '<p>lead</p>' ) ) ), sec( wd( 'tourbook-header', array( 'show_image' => 'yes', 'show_title' => '', 'show_kicker' => '', 'show_sub' => '' ) ) ), sec( wd( 'tourbook-stats' ) ), sec( wd( 'tourbook-report' ) ), sec( wd( 'heading', array( 'title' => 'x' ) ) ) );
$store[7]['_elementor_data'] = json_encode( $andorra ); tourbook_clean_set( 7, true ); $d = json_decode( $store[7]['_elementor_data'], true );
ok( 'Andorra: title header merged into the logo section, section count minus one', 6 === count( $d ) && 'tourbook-logo' === $d[0]['elements'][0]['elements'][0]['widgetType'] && 'tourbook-header' === $d[0]['elements'][0]['elements'][1]['widgetType'] );
ok( 'Andorra: that header shows the title and the strip', 'yes' === $d[0]['elements'][0]['elements'][1]['settings']['show_title'] && 'yes' === $d[0]['elements'][0]['elements'][1]['settings']['show_kicker'] );
ok( 'Andorra: logo section has the template spacing', '17' === $d[0]['settings']['padding']['top'] && '0' === $d[0]['settings']['padding']['bottom'] );
ok( 'Andorra: lead text, hero header, stats, report follow in order', array( 'text-editor', 'tourbook-header', 'tourbook-stats', 'tourbook-report' ) === array_map( function ( $x ) { return $x['elements'][0]['elements'][0]['widgetType']; }, array_slice( $d, 1, 4 ) ) );
tourbook_clean_set( 7, false );
ok( 'Andorra: turning off restores it exactly', $store[7]['_elementor_data'] === json_encode( $andorra ) );
exit( $fails ? 1 : 0 );
