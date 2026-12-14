<?php
/* Clean page of a tour that is not built with Elementor (templates/tour-clean.php): the page must show the tour title
   as the one h1, under the logo. WordPress is stubbed, synthetic tour. Run: php tourbook-wp/tests/clean-title-checks.php */
$fails = 0; function ok( $n, $c, $x = '' ) { global $fails; echo ( $c ? 'PASS ' : 'FAIL ' ) . $n . ( $c || '' === $x ? '' : '  -> ' . $x ) . "\n"; if ( ! $c ) { $fails++; } }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function tourbook_strip( $t ) { return '<div class="tb-strip"></div>'; } function tourbook_part_stats( $t ) { return '<div class="tb-stats"></div>'; }
function tourbook_contours( $id ) { return ''; } function tourbook_is_winter( $a ) { return 'ski' === $a; }
$clean = array(); function tourbook_is_clean_page( $id ) { global $clean; return ! empty( $clean[ $id ] ); }
function load_fn( $file, $name ) { $src = file_get_contents( __DIR__ . '/../tourbook/includes/' . $file ); if ( ! preg_match( '/\nfunction ' . $name . '\(.*?\n}\n/s', $src, $m ) ) { die( "missing $name\n" ); } eval( $m[0] ); }
load_fn( 'render.php', 'tourbook_title_html' ); load_fn( 'render.php', 'tourbook_tour_head' );
$t = array( 'id' => 5, 'title' => 'Andorra Coronallacs', 'activity' => 'backpack', 'subtitle' => '' );
$clean[5] = true; $h = tourbook_tour_head( $t );
ok( 'clean tour: one h1 with the tour title', 1 === substr_count( $h, '<h1' ) && false !== strpos( $h, 'Andorra' ), $h );
ok( 'clean tour: title comes before the facts strip', false !== strpos( $h, '<h1' ) && strpos( $h, '<h1' ) < strpos( $h, 'tb-strip' ) );
$clean[5] = false; $h = tourbook_tour_head( $t );
ok( 'tour that is not clean: no plugin title (the theme prints its own)', false === strpos( $h, '<h1' ) );
$r = $t; $r['activity'] = 'ride'; ok( 'title carries its activity class tb-act-ride', false !== strpos( tourbook_title_html( $r ), 'tb-act-ride' ) );

/* Topo line colour per activity (Tour book -> Tour pages): defaults, an overridden colour, bad input. */
function sanitize_html_class( $s ) { return preg_replace( '/[^A-Za-z0-9_-]/', '', $s ); } function sanitize_text_field( $s ) { return trim( strip_tags( $s ) ); } function esc_url_raw( $u ) { return $u; }
function tourbook_activities() { return array( 'ski' => 'Ski tour', 'run' => 'Trail run', 'ride' => 'Cycling', 'hike' => 'Hike' ); }

function tourbook_local_path( $p ) { return $p; }
$opt = array(); function get_option( $k, $d = array() ) { global $opt; return isset( $opt[ $k ] ) ? $opt[ $k ] : $d; } function wp_parse_args( $a, $d ) { return array_merge( $d, (array) $a ); }
function tourbook_design( $k = '' ) { $d = wp_parse_args( get_option( 'tourbook_design', array() ), tourbook_design_defaults() ); return '' === $k ? $d : ( isset( $d[ $k ] ) ? $d[ $k ] : null ); }
foreach ( array( 'tourbook_design_defaults', 'tourbook_topo_default', 'tourbook_topo_colour', 'tourbook_topo_css', 'tourbook_design_sanitize' ) as $fn ) { load_fn( 'layout.php', $fn ); }
ok( 'defaults: ski blue, run red, ride battleship grey', '#2f5d9e' === tourbook_topo_colour( 'ski' ) && '#b4532a' === tourbook_topo_colour( 'run' ) && '#848482' === tourbook_topo_colour( 'ride' ) );
$s = tourbook_design_sanitize( array( 'topo' => array( 'run' => '#00FF00', 'ride' => '#848482', 'ski' => 'red', 'hike' => '#12345', 'x' => '#000000' ) ) );
ok( 'sanitize keeps only valid changed hex colours (lowercase)', array( 'run' => '#00ff00' ) === $s['topo'], json_encode( $s['topo'] ) );
$opt['tourbook_design'] = $s;
ok( 'overridden colour is used, others keep their default', '#00ff00' === tourbook_topo_colour( 'run' ) && '#848482' === tourbook_topo_colour( 'ride' ) );
$css = tourbook_topo_css();
ok( 'CSS has one rule per activity with the colour', false !== strpos( $css, 'body .tb-title.tb-act-run,body .tb-strip.tb-act-run{--tb-rule:#00ff00}' ) && false !== strpos( $css, 'tb-act-ride{--tb-rule:#848482}' ) && 4 === substr_count( $css, '--tb-rule' ), $css );
$opt['tourbook_design'] = array( 'topo' => array( 'run' => 'url(x)</style>' ) );
ok( 'a stored bad value falls back to the default', '#b4532a' === tourbook_topo_colour( 'run' ) && false === strpos( tourbook_topo_css(), '<' ) );
/* Facts strip lines follow the topo colour (1.3.86): strip carries tb-act-<activity>, CSS sets --tb-rule for it. */
$src = file_get_contents( __DIR__ . '/../tourbook/includes/render.php' );
ok( 'tour strip markup carries tb-act-<activity>', false !== strpos( $src, 'tb-act-\' . sanitize_html_class( (string) $t[\'activity\'] ) . \'"><dl>\'; // tb-act' ) );
$opt['tourbook_design'] = tourbook_design_sanitize( array( 'topo' => array( 'ride' => '#123456' ) ) );
$css = tourbook_topo_css();
ok( 'strip rule uses the same colour as the title (ride override, ski default, run default)', false !== strpos( $css, 'body .tb-strip.tb-act-ride{--tb-rule:#123456}' ) && false !== strpos( $css, 'body .tb-strip.tb-act-ski{--tb-rule:#2f5d9e}' ) && false !== strpos( $css, 'body .tb-strip.tb-act-run{--tb-rule:#b4532a}' ), $css );
exit( $fails ? 1 : 0 );
