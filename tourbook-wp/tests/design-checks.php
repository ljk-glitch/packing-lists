<?php
/* Built-in Elementor tour design (1.3.83, subtitle = intro 1.3.87): logo and title block share ONE section (no second section padding between them).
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
ok( 'no separate intro text window: the Subtitle is the intro (1.3.87)', false === array_search( 'text-editor', $w ) && false === strpos( $all, 'tb-intro' ), json_encode( $w ) );
exit( $fails ? 1 : 0 );
