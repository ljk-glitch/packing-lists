<?php
/**
 * GPX parsing: distance, climb, high point, elevation profile and a simplified line for the map.
 * The result is cached in the "_tb_track" post meta whenever the GPX attachment changes.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Parse a GPX file.
 *
 * @return array|WP_Error dist (km), gain, loss, max, min (m), seconds, profile [[km, m]], line [[lat, lon]].
 */
function tourbook_parse_gpx( $path, $trim_m = 0 ) {
	if ( ! is_readable( $path ) ) {
		return new WP_Error( 'tourbook_gpx', __( 'GPX file not found.', 'tourbook' ) );
	}
	$prev = libxml_use_internal_errors( true );
	$xml  = simplexml_load_file( $path, 'SimpleXMLElement', LIBXML_NONET );
	libxml_use_internal_errors( $prev );
	if ( ! $xml ) {
		return new WP_Error( 'tourbook_gpx', __( 'This file is not valid GPX.', 'tourbook' ) );
	}
	$pts = array();
	foreach ( array( '//*[local-name()="trkpt"]', '//*[local-name()="rtept"]' ) as $xp ) {
		$nodes = $xml->xpath( $xp );
		if ( $nodes ) {
			foreach ( $nodes as $n ) {
				$lat = (float) $n['lat'];
				$lon = (float) $n['lon'];
				$ele = null;
				$tm  = null;
				foreach ( $n->children() as $c ) {
					if ( 'ele' === $c->getName() ) {
						$ele = (float) $c;
					} elseif ( 'time' === $c->getName() ) {
						$tm = strtotime( (string) $c );
					}
				}
				if ( $lat || $lon ) {
					$pts[] = array( $lat, $lon, $ele, $tm );
				}
			}
			break;
		}
	}
	if ( count( $pts ) < 2 ) {
		return new WP_Error( 'tourbook_gpx', __( 'The GPX file has no track points.', 'tourbook' ) );
	}

	$cum  = array( 0.0 );
	$dist = 0.0;
	for ( $i = 1, $n = count( $pts ); $i < $n; $i++ ) {
		$dist  += tourbook_haversine( $pts[ $i - 1 ][0], $pts[ $i - 1 ][1], $pts[ $i ][0], $pts[ $i ][1] );
		$cum[] = $dist;
	}

	// Climb with a small hysteresis so GPS noise does not inflate it.
	$gain = 0;
	$loss = 0;
	$max  = null;
	$min  = null;
	$ref  = null;
	foreach ( $pts as $p ) {
		if ( null === $p[2] ) {
			continue;
		}
		$e   = $p[2];
		$max = null === $max ? $e : max( $max, $e );
		$min = null === $min ? $e : min( $min, $e );
		if ( null === $ref ) {
			$ref = $e;
		} elseif ( $e - $ref >= 5 ) {
			$gain += $e - $ref;
			$ref   = $e;
		} elseif ( $ref - $e >= 5 ) {
			$loss += $ref - $e;
			$ref   = $e;
		}
	}

	$t0      = $pts[0][3];
	$t1      = $pts[ count( $pts ) - 1 ][3];
	$seconds = ( $t0 && $t1 && $t1 > $t0 ) ? $t1 - $t0 : 0;

	// Profile: about 240 evenly spaced samples.
	$profile = array();
	$pll     = array();
	$top     = null;
	if ( null !== $max ) {
		$steps = 240;
		$j     = 0;
		for ( $s = 0; $s <= $steps; $s++ ) {
			$d = $dist * $s / $steps;
			while ( $j < count( $cum ) - 1 && $cum[ $j + 1 ] < $d ) {
				$j++;
			}
			$k = $j;
			while ( $k < count( $pts ) && null === $pts[ $k ][2] ) {
				$k++;
			}
			if ( $k < count( $pts ) ) {
				$profile[] = array( round( $d, 3 ), round( $pts[ $k ][2] ) );
				$pll[]     = array( round( $pts[ $k ][0], 5 ), round( $pts[ $k ][1], 5 ) );
			}
		}
	}

	foreach ( $pts as $p ) {
		if ( null !== $p[2] && ( null === $top || $p[2] > $top[2] ) ) {
			$top = $p;
		}
	}

	return array(
		'dist'    => round( $dist, 2 ),
		'gain'    => (int) round( $gain ),
		'loss'    => (int) round( $loss ),
		'max'     => null === $max ? 0 : (int) round( $max ),
		'min'     => null === $min ? 0 : (int) round( $min ),
		'seconds' => (int) $seconds,
		'profile' => $profile,
		'pll'     => $pll, // [lat, lon] of each profile sample, to put summits on the profile.
		'top'     => $top ? array( round( $top[0], 4 ), round( $top[1], 4 ) ) : null, // High point, for the tour index map.
		'line'    => tourbook_simplify( tourbook_trim_line( $pts, $cum, $dist, $trim_m ), 600 ),
	);
}

/**
 * Map line without the first and last few hundred metres (Tour book → Settings), so a run that starts
 * at your door doesn't show where you live. Distance and profile still use the whole track.
 */
function tourbook_trim_m( $post_id ) {
	if ( tourbook_is_winter( (string) get_post_meta( $post_id, '_tb_activity', true ) ?: 'ski' ) ) {
		return 0; // Ski tours start at a car park or station: show the whole route.
	}
	return max( 0, (int) get_option( 'tourbook_trim_m', 200 ) );
}

function tourbook_trim_line( $pts, $cum, $dist, $trim_m ) {
	$trim = max( 0, (int) $trim_m ) / 1000;
	$out  = array();
	foreach ( $pts as $i => $p ) {
		if ( $dist > 4 * $trim && ( $cum[ $i ] < $trim || $cum[ $i ] > $dist - $trim ) ) {
			continue;
		}
		$out[] = array( round( $p[0], 5 ), round( $p[1], 5 ) );
	}
	return $out;
}

/** Great-circle distance in km. */
function tourbook_haversine( $la1, $lo1, $la2, $lo2 ) {
	$r  = 6371.0;
	$d1 = deg2rad( $la2 - $la1 );
	$d2 = deg2rad( $lo2 - $lo1 );
	$a  = sin( $d1 / 2 ) ** 2 + cos( deg2rad( $la1 ) ) * cos( deg2rad( $la2 ) ) * sin( $d2 / 2 ) ** 2;
	return 2 * $r * asin( min( 1, sqrt( $a ) ) );
}

/** Thin a line to at most $max points, keeping first and last. */
function tourbook_simplify( $line, $max ) {
	$n = count( $line );
	if ( $n <= $max ) {
		return $line;
	}
	$out  = array();
	$step = ( $n - 1 ) / ( $max - 1 );
	for ( $i = 0; $i < $max; $i++ ) {
		$out[] = $line[ (int) round( $i * $step ) ];
	}
	return $out;
}

/**
 * Re-parse the GPX of a tour when it changed, and fill empty distance / vertical / high point / time.
 */
function tourbook_sync_track( $post_id ) {
	$att = (int) get_post_meta( $post_id, '_tb_gpx', true );
	if ( ! $att ) {
		delete_post_meta( $post_id, '_tb_track' );
		delete_post_meta( $post_id, '_tb_track_src' );
		return;
	}
	$path = get_attached_file( $att );
	$sig  = tourbook_track_sig( $post_id, $att, $path );
	if ( get_post_meta( $post_id, '_tb_track_src', true ) === $sig ) {
		return;
	}
	$tr = tourbook_parse_gpx( $path, tourbook_trim_m( $post_id ) );
	if ( is_wp_error( $tr ) ) {
		delete_post_meta( $post_id, '_tb_track' );
		update_post_meta( $post_id, '_tb_track_src', $sig );
		update_post_meta( $post_id, '_tb_track_error', $tr->get_error_message() );
		return;
	}
	delete_post_meta( $post_id, '_tb_track_error' );
	update_post_meta( $post_id, '_tb_track', wp_slash( wp_json_encode( $tr ) ) );
	update_post_meta( $post_id, '_tb_track_src', $sig );

	if ( ! (float) get_post_meta( $post_id, '_tb_distance', true ) && $tr['dist'] ) {
		update_post_meta( $post_id, '_tb_distance', round( $tr['dist'], 1 ) );
	}
	if ( ! (int) get_post_meta( $post_id, '_tb_vert', true ) && $tr['gain'] ) {
		update_post_meta( $post_id, '_tb_vert', $tr['gain'] );
	}
	if ( ! (int) get_post_meta( $post_id, '_tb_high', true ) && $tr['max'] ) {
		update_post_meta( $post_id, '_tb_high', $tr['max'] );
	}
	if ( '' === (string) get_post_meta( $post_id, '_tb_time', true ) && $tr['seconds'] && $tr['seconds'] < 86400 ) {
		$m = (int) round( $tr['seconds'] / 60 );
		update_post_meta( $post_id, '_tb_time', sprintf( '%d:%02d', floor( $m / 60 ), $m % 60 ) );
	}
}

function tourbook_track_sig( $post_id, $att, $path ) {
	return $att . ':' . ( $path && file_exists( $path ) ? filemtime( $path ) : 0 ) . ':' . tourbook_trim_m( $post_id ) . ':2';
}

/** Decoded cached track of a tour, or null. Re-parses once if the file or the trim setting changed. */
function tourbook_track( $post_id ) {
	$att = (int) get_post_meta( $post_id, '_tb_gpx', true );
	if ( $att && get_post_meta( $post_id, '_tb_track_src', true ) !== tourbook_track_sig( $post_id, $att, get_attached_file( $att ) ) ) {
		tourbook_sync_track( $post_id );
	}
	$j = get_post_meta( $post_id, '_tb_track', true );
	if ( ! $j ) {
		return null;
	}
	$t = json_decode( $j, true );
	return is_array( $t ) ? $t : null;
}
