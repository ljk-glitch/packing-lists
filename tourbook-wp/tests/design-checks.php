<?php
/* Built-in Elementor tour design (1.3.83, intro window 1.3.85): logo and title block share ONE section (no second section padding between them).
   WordPress stubbed. Run: php tourbook-wp/tests/design-checks.php */
$fails = 0; function ok( $n, $c, $x = '' ) { global $fails; echo ( $c ? 'PASS ' : 'FAIL ' ) . $n . ( $c || '' === $x ? '' : '  -> ' . $x ) . "\n"; if ( ! $c ) { $fails++; } }
function __( $s ) { return $s; } function esc_html__( $s ) { return $s; }
function load_fn( $name ) { $src = file_get_contents( __DIR__ . '/../tourbook/includes/elementor.php' ); if ( ! preg_match( '/\nfunction ' . $name . '\(.*?\n}\n/s', $src, $m ) ) { die( "missing $name\n" ); } eval( $m[0] ); }
function tourbook_el_id() { static $n = 0; return 'e' . ++$n; }
foreach ( array( 'tourbook_el_widget', 'tourbook_el_section', 'tourbook_elementor_design' ) as $f ) { load_fn( $f ); }
$d = tourbook_elementor_design();
$first = $d[0]['elements'][0]['elements']; $types = array_map( function ( $w ) { return $w['widgetType']; }, $first );
ok( 'first section holds the logo and the title header together', array( 'tourbook-logo', 'tourbook-header' ) === $types, json_encode( $types ) );
ok( 'the header of that section shows the title', 'yes' === $first[1]['settings']->show_title );
$p = (array) ( (array) $d[0]['settings'] )['padding'];
ok( 'section padding 17 / 16 / 0 / 16 px (as the finished tour Pizzo Lucendro)', '17' === $p['top'] && '16' === $p['right'] && '0' === $p['bottom'] && '16' === $p['left'], json_encode( $p ) );
ok( 'no other section holds the logo or the title', 1 === count( array_filter( $d, function ( $s ) { return false !== strpos( json_encode( $s ), 'tourbook-logo' ); } ) ) && 1 === substr_count( json_encode( $d ), '"show_title":"yes"' ) );
$all = json_encode( $d );
preg_match_all( '/"widgetType":"([a-z-]+)"/', $all, $mm ); $w = $mm[1];
$i = array_search( 'text-editor', $w );
ok( 'one intro text window sits after the facts strip and before the report', false !== $i && array_search( 'tourbook-stats', $w ) < $i && $i < array_search( 'tourbook-report', $w ), json_encode( $w ) );
ok( 'intro window like Lucendro: tb-intro class, News Cycle 21 px bold, 16 px mobile, centred', false !== strpos( $all, '"_css_classes":"tb-intro tb-intro-own"' ) && false !== strpos( $all, '"typography_font_family":"News Cycle"' ) && false !== strpos( $all, '"typography_font_size":{"unit":"px","size":21' ) && false !== strpos( $all, '"typography_font_size_mobile":{"unit":"px","size":16' ) && false !== strpos( $all, '"typography_font_weight":"700"' ) && false !== strpos( $all, '"align":"center"' ) );
ok( 'its placeholder asks to replace the text', false !== strpos( $all, 'replace this text' ) );
$intro = null; foreach ( json_decode( $all, true ) as $sec ) { foreach ( $sec['elements'] as $col ) { foreach ( $col['elements'] as $wd ) { if ( 'text-editor' === $wd['widgetType'] ) { $intro = $wd['settings']; } } } }
ok( 'intro widget: font, size, weight, colour, alignment are real widget settings (editable in Elementor)', is_array( $intro ) && 'News Cycle' === $intro['typography_font_family'] && 21 === $intro['typography_font_size']['size'] && 16 === $intro['typography_font_size_mobile']['size'] && '700' === $intro['typography_font_weight'] && '#8d8d8d' === $intro['text_color'] && 'center' === $intro['align'] && 'custom' === $intro['typography_typography'], json_encode( $intro ) );
ok( 'intro widget carries tb-intro-own (plugin CSS must not override its panel settings)', is_array( $intro ) && false !== strpos( $intro['_css_classes'], 'tb-intro-own' ) );
$css = file_get_contents( __DIR__ . '/../tourbook/assets/tourbook.css' );
ok( 'plugin CSS font rule skips tb-intro-own', false !== strpos( $css, '.elementor-widget.tb-intro:not(.tb-intro-own) .elementor-widget-container' ) && false === strpos( $css, '.elementor-widget.tb-intro .elementor-widget-container' ) );
exit( $fails ? 1 : 0 );
