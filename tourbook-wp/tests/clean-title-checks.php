<?php
/* Clean page of a tour that is not built with Elementor (templates/tour-clean.php): the page must show the tour title
   as the one h1, under the logo. WordPress is stubbed, synthetic tour. Run: php tourbook-wp/tests/clean-title-checks.php */
$fails = 0; function ok( $n, $c, $x = '' ) { global $fails; echo ( $c ? 'PASS ' : 'FAIL ' ) . $n . ( $c || '' === $x ? '' : '  -> ' . $x ) . "\n"; if ( ! $c ) { $fails++; } }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function tourbook_strip( $t ) { return '<div class="tb-strip"></div>'; } function tourbook_part_stats( $t ) { return '<div class="tb-stats"></div>'; }
function tourbook_contours( $id ) { return ''; } function tourbook_is_winter( $a ) { return false; }
$clean = array(); function tourbook_is_clean_page( $id ) { global $clean; return ! empty( $clean[ $id ] ); }
function load_fn( $file, $name ) { $src = file_get_contents( __DIR__ . '/../tourbook/includes/' . $file ); if ( ! preg_match( '/\nfunction ' . $name . '\(.*?\n}\n/s', $src, $m ) ) { die( "missing $name\n" ); } eval( $m[0] ); }
load_fn( 'render.php', 'tourbook_title_html' ); load_fn( 'render.php', 'tourbook_tour_head' );
$t = array( 'id' => 5, 'title' => 'Andorra Coronallacs', 'activity' => 'backpack', 'subtitle' => '' );
$clean[5] = true; $h = tourbook_tour_head( $t );
ok( 'clean tour: one h1 with the tour title', 1 === substr_count( $h, '<h1' ) && false !== strpos( $h, 'Andorra' ), $h );
ok( 'clean tour: title comes before the facts strip', false !== strpos( $h, '<h1' ) && strpos( $h, '<h1' ) < strpos( $h, 'tb-strip' ) );
$clean[5] = false; $h = tourbook_tour_head( $t );
ok( 'tour that is not clean: no plugin title (the theme prints its own)', false === strpos( $h, '<h1' ) );
$r = $t; $r['activity'] = 'ride'; ok( 'ride title carries tb-ride (battleship grey lines)', false !== strpos( tourbook_title_html( $r ), 'tb-ride' ) && false === strpos( tourbook_title_html( $t ), 'tb-ride' ) );
exit( $fails ? 1 : 0 );
