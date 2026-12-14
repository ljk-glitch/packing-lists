<?php
/**
 * GPS tracks: reading GPX safely, the private copy of a track, the privacy cut, and the public GPX file.
 *
 * - The full track (the private copy) lives only in the database (post meta "_tb_raw"), never as a public file.
 * - Everything that leaves the site (map line, tour index marker, GPX download) comes from one privacy step:
 *   no timestamps, and for every activity except ski tours (Loris's rule: ski tours show the whole route)
 *   the first and last few hundred metres are cut away, plus everything near the start and the end point.
 *   If too little is left, the route is not shown at all.
 * - The public GPX file is made only while the tour is published, and removed when it no longer is.
 * - Stats and the elevation profile are cached in "_tb_track".
 */

defined( 'ABSPATH' ) || exit;

const TOURBOOK_GPX_MAX_BYTES  = 10485760; // 10 MB per GPX file.
const TOURBOOK_MAX_POINTS     = 100000;   // Track points read per track.
const TOURBOOK_RAW_MAX_POINTS = 20000;    // Points kept in the private copy.
const TOURBOOK_TRACK_VERSION  = '4';

/** A point is usable when it is on Earth and its height (if any) is plausible. */
function tourbook_point_ok( $lat, $lon ) {
	return is_finite( $lat ) && is_finite( $lon ) && abs( $lat ) <= 90 && abs( $lon ) <= 180 && ( $lat || $lon );
}
function tourbook_ele_ok( $ele ) {
	return null !== $ele && is_finite( $ele ) && $ele >= -500 && $ele <= 9000 ? $ele : null;
}

/**
 * Read the track points of a GPX file without trusting it: size limit, no DTD or entities, root must be
 * <gpx>, coordinates and heights range-checked, at most TOURBOOK_MAX_POINTS points.
 *
 * @return array|WP_Error [[lat, lon, ele|null, time|null], …]
 */
function tourbook_gpx_points( $path ) {
	if ( ! $path || ! is_readable( $path ) ) {
		return new WP_Error( 'tourbook_gpx', __( 'GPX file not found.', 'tourbook' ) );
	}
	$size = filesize( $path );
	if ( ! $size || $size > TOURBOOK_GPX_MAX_BYTES ) {
		return new WP_Error( 'tourbook_gpx', __( 'The GPX file is empty or larger than 10 MB.', 'tourbook' ) );
	}
	if ( ! class_exists( 'XMLReader' ) ) {
		return new WP_Error( 'tourbook_gpx', __( 'This server cannot read GPX files (the PHP XMLReader extension is missing). Ask your host to enable it.', 'tourbook' ) );
	}
	$head = (string) file_get_contents( $path, false, null, 0, 4096 ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( false !== stripos( $head, '<!DOCTYPE' ) || false !== stripos( $head, '<!ENTITY' ) || false !== strpos( $head, '<?php' ) ) {
		return new WP_Error( 'tourbook_gpx', __( 'This file is not a plain GPX file.', 'tourbook' ) );
	}
	$prev = libxml_use_internal_errors( true );
	$r    = new XMLReader();
	$pts  = array( 'trkpt' => array(), 'rtept' => array() );
	try {
		if ( ! $r->open( $path, null, LIBXML_NONET ) ) {
			return new WP_Error( 'tourbook_gpx', __( 'This file is not valid GPX.', 'tourbook' ) );
		}
		$segment = 0;
		$root = null;
		$cur  = null;
		$kind = '';
		$in   = '';
		$n    = 0;
		while ( @$r->read() ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
			if ( XMLReader::DOC_TYPE === $r->nodeType ) {
				return new WP_Error( 'tourbook_gpx', __( 'This file is not a plain GPX file.', 'tourbook' ) );
			}
			if ( XMLReader::ELEMENT === $r->nodeType ) {
				$name = $r->localName;
				if ( null === $root ) {
					$root = $name;
					if ( 'gpx' !== $root ) {
						return new WP_Error( 'tourbook_gpx', __( 'This file is not valid GPX.', 'tourbook' ) );
					}
					continue;
				}
				if ( in_array( $name, array( 'trk', 'trkseg', 'rte' ), true ) ) {
					++$segment;
				}
				if ( 'trkpt' === $name || 'rtept' === $name ) {
					$lat = (float) $r->getAttribute( 'lat' );
					$lon = (float) $r->getAttribute( 'lon' );
					$cur  = tourbook_point_ok( $lat, $lon ) ? array( $lat, $lon, null, null, $segment ) : null;
					$kind = $name;
					if ( $r->isEmptyElement ) {
						if ( $cur && $n++ < TOURBOOK_MAX_POINTS ) {
							$pts[ $kind ][] = $cur;
						}
						$cur = null;
					}
				} elseif ( $cur && ( 'ele' === $name || 'time' === $name ) ) {
					$in = $name;
				}
			} elseif ( XMLReader::TEXT === $r->nodeType && $cur && $in ) {
				if ( 'ele' === $in ) {
					$cur[2] = tourbook_ele_ok( (float) $r->value );
				} else {
					$ts     = strtotime( $r->value );
					$cur[3] = $ts && $ts > 0 ? $ts : null;
				}
			} elseif ( XMLReader::END_ELEMENT === $r->nodeType ) {
				if ( ( 'trkpt' === $r->localName || 'rtept' === $r->localName ) && $cur ) {
					if ( $n++ < TOURBOOK_MAX_POINTS ) {
						$pts[ $kind ][] = $cur;
					}
					$cur = null;
				}
				$in = '';
			}
		}
		if ( 'gpx' !== $root || libxml_get_errors() ) {
			// Also a file that is broken half way: better no track than half of one.
			return new WP_Error( 'tourbook_gpx', __( 'This file is not valid GPX.', 'tourbook' ) );
		}
	} finally {
		$r->close();
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );
	}
	$list = $pts['trkpt'] ? $pts['trkpt'] : $pts['rtept'];
	if ( count( $list ) < 2 ) {
		return new WP_Error( 'tourbook_gpx', __( 'The GPX file has no track points.', 'tourbook' ) );
	}
	// Normalize input boundaries and reject shapes that cannot survive private storage.
	$segments = array();
	foreach ( $list as $point ) {
		$segments[ $point[4] ][] = $point;
	}
	if ( $n > TOURBOOK_MAX_POINTS || count( $segments ) > 100 || min( array_map( 'count', $segments ) ) < 2 ) {
		return new WP_Error( 'tourbook_gpx', __( 'Track too large or contains an incomplete segment.', 'tourbook' ) );
	}
	$normalized = array();
	foreach ( array_values( $segments ) as $index => $points ) {
		foreach ( $points as $point ) {
			$point[4] = $index;
			$normalized[] = $point;
		}
	}
	return $normalized;
}

/** Thin a point list to at most $max points, keeping first and last. */
function tourbook_simplify( $line, $max ) {
	$n = count( $line );
	if ( $n <= $max ) {
		return array_values( $line );
	}
	$out  = array();
	$step = ( $n - 1 ) / ( $max - 1 );
	for ( $i = 0; $i < $max; $i++ ) {
		$out[] = $line[ (int) round( $i * $step ) ];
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

/* ---------- Private copy ---------- */

/** Store the full track (private, database only). */
function tourbook_raw_set( $post_id, $pts ) {
	if ( isset( $pts[0][4] ) ) {
		$segments = array();
		foreach ( $pts as $point ) {
			$segments[ $point[4] ][] = $point;
		}
		if ( count( $segments ) > 1 ) {
			tourbook_raw_set_segments( $post_id, array_values( $segments ) );
			return;
		}
	}
	$pts = tourbook_simplify( $pts, TOURBOOK_RAW_MAX_POINTS );
	$out = array();
	foreach ( $pts as $p ) {
		$out[] = array( round( $p[0], 6 ), round( $p[1], 6 ), null === $p[2] ? null : round( $p[2], 1 ), $p[3] ? (int) $p[3] : null );
	}
	$json = wp_json_encode( $out );
	$val  = function_exists( 'gzdeflate' ) ? 'z:' . base64_encode( gzdeflate( $json, 6 ) ) : 'j:' . $json; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
	update_post_meta( $post_id, '_tb_raw', $val );
	delete_post_meta( $post_id, '_tb_segs' );
	delete_post_meta( $post_id, '_tb_track_src' );
}

/**
 * Multi-day tours: store the stages as separate segments (private, database only). The points of all
 * stages go into the one private copy, "_tb_segs" holds how many points each stage has. Stages are never
 * connected: distance, climb and time are counted per stage, and every public output keeps them apart.
 *
 * @param array $segs List of point lists [[lat, lon, ele|null, time|null], …], one per stage.
 */
function tourbook_raw_set_segments( $post_id, $segs ) {
	$segs = array_values( array_filter( $segs, function ( $s ) { return is_array( $s ) && count( $s ) >= 2; } ) );
	$each = max( 2, (int) floor( TOURBOOK_RAW_MAX_POINTS / max( 1, count( $segs ) ) ) );
	$all  = array();
	$lens = array();
	foreach ( $segs as $seg ) {
		$seg    = tourbook_simplify( $seg, $each );
		$lens[] = count( $seg );
		foreach ( $seg as $p ) {
			$all[] = array( $p[0], $p[1], isset( $p[2] ) ? $p[2] : null, isset( $p[3] ) ? $p[3] : null );
		}
	}
	tourbook_raw_set( $post_id, $all );
	if ( count( $lens ) > 1 ) {
		update_post_meta( $post_id, '_tb_segs', wp_json_encode( $lens ) );
	}
}

/** The private copy, or null. */
function tourbook_raw_get( $post_id ) {
	$v = (string) get_post_meta( $post_id, '_tb_raw', true );
	if ( '' === $v ) {
		return null;
	}
	$json = 0 === strpos( $v, 'z:' ) && function_exists( 'gzinflate' ) ? gzinflate( base64_decode( substr( $v, 2 ) ) ) : substr( $v, 2 ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
	$pts  = $json ? json_decode( $json, true ) : null;
	if ( ! is_array( $pts ) || count( $pts ) < 2 ) {
		return null;
	}
	// Multi-day: every point gets its stage number as fifth value (the stages stay apart everywhere).
	$lens = json_decode( (string) get_post_meta( $post_id, '_tb_segs', true ), true );
	if ( is_array( $lens ) && count( $lens ) > 1 && array_sum( $lens ) === count( $pts ) ) {
		$i = 0;
		foreach ( $lens as $seg => $n ) {
			for ( $k = 0; $k < $n; $k++, $i++ ) {
				$pts[ $i ][4] = (int) $seg;
			}
		}
	}
	return $pts;
}

/* ---------- Privacy ---------- */

/**
 * Metres cut from start and end of everything public (Tour book → Settings). Ski tours: 0, the whole
 * route is shown (they start at a car park or station).
 */
function tourbook_trim_m( $post_id ) {
	if ( tourbook_is_winter( (string) get_post_meta( $post_id, '_tb_activity', true ) ?: 'ski' ) ) {
		return 0;
	}
	return max( 0, (int) get_option( 'tourbook_trim_m', 200 ) );
}

/**
 * The public part of a track: without timestamps; when $trim_m > 0 without the first and last $trim_m
 * metres along the track and without anything within $trim_m of the start or the end point (so a loop
 * that passes your door again is cut there too). Returns [] when too little is left to show safely.
 *
 * @return array [[lat, lon, ele], …]
 */
function tourbook_public_points( $pts, $trim_m ) {
	$out = tourbook_public_points_trimmed( $pts, $trim_m );
	// Private places (home…) are cut out of everything public, for every activity.
	if ( $out && tourbook_private_places() ) {
		$n   = count( $out );
		$out = tourbook_private_filter( $out );
		if ( count( $out ) < 10 && count( $out ) < $n ) {
			return array(); // Hardly anything left outside the private places: show no route.
		}
	}
	return $out;
}

/** Start and end trimmed by distance (see tourbook_public_points). */
function tourbook_public_points_trimmed( $pts, $trim_m ) {
	$out = array();
	if ( $trim_m <= 0 ) {
		foreach ( $pts as $p ) {
			$out[] = array( $p[0], $p[1], $p[2], isset( $p[4] ) ? $p[4] : 0 );
		}
		return $out;
	}
	$km   = $trim_m / 1000;
	$n    = count( $pts );
	$cum  = array( 0.0 );
	for ( $i = 1; $i < $n; $i++ ) {
		$same  = ( isset( $pts[ $i ][4] ) ? $pts[ $i ][4] : 0 ) === ( isset( $pts[ $i - 1 ][4] ) ? $pts[ $i - 1 ][4] : 0 ); // Transport between stages is not distance.
		$cum[] = $cum[ $i - 1 ] + ( $same ? tourbook_haversine( $pts[ $i - 1 ][0], $pts[ $i - 1 ][1], $pts[ $i ][0], $pts[ $i ][1] ) : 0 );
	}
	$len = $cum[ $n - 1 ];
	$a   = $pts[0];
	$b   = $pts[ $n - 1 ];
	foreach ( $pts as $i => $p ) {
		if ( $cum[ $i ] < $km || $cum[ $i ] > $len - $km ) {
			continue;
		}
		if ( tourbook_haversine( $a[0], $a[1], $p[0], $p[1] ) < $km || tourbook_haversine( $b[0], $b[1], $p[0], $p[1] ) < $km ) {
			continue;
		}
		$out[] = array( $p[0], $p[1], $p[2], isset( $p[4] ) ? $p[4] : 0 );
	}
	// Too short to show without giving away where it starts.
	if ( count( $out ) < 10 || $len < 4 * $km ) {
		return array();
	}
	return $out;
}

/* ---------- Stats ---------- */

/**
 * Stats, profile and the public line from track points.
 *
 * @return array|WP_Error dist (km), gain, loss, max, min (m), seconds, profile [[km, m]], pll (server only),
 *                        line [[lat, lon]] (public, may be empty), top [lat, lon] of the public part or null.
 */
function tourbook_track_from_points( $pts, $trim_m = 0 ) {
	$pts = array_values(
		array_filter(
			$pts,
			function ( $p ) {
				return is_array( $p ) && isset( $p[0], $p[1] ) && tourbook_point_ok( (float) $p[0], (float) $p[1] );
			}
		)
	);
	foreach ( $pts as &$p ) {
		$p = array( (float) $p[0], (float) $p[1], isset( $p[2] ) ? tourbook_ele_ok( (float) $p[2] ) : null, isset( $p[3] ) && $p[3] ? (int) $p[3] : null, isset( $p[4] ) ? (int) $p[4] : 0 );
	}
	unset( $p );
	if ( count( $pts ) < 2 ) {
		return new WP_Error( 'tourbook_gpx', __( 'The track has no usable points.', 'tourbook' ) );
	}
	$cum  = array( 0.0 );
	$dist = 0.0;
	$seps = array();
	for ( $i = 1, $n = count( $pts ); $i < $n; $i++ ) {
		if ( $pts[ $i ][4] === $pts[ $i - 1 ][4] ) {
			$dist += tourbook_haversine( $pts[ $i - 1 ][0], $pts[ $i - 1 ][1], $pts[ $i ][0], $pts[ $i ][1] );
		} else {
			$seps[] = round( $dist, 3 ); // A new stage starts here; the way between stages is not counted.
		}
		$cum[] = $dist;
	}
	// Climb with a small hysteresis so GPS noise does not inflate it.
	$gain = 0;
	$loss = 0;
	$max  = null;
	$min  = null;
	$ref  = null;
	$pseg = 0;
	foreach ( $pts as $p ) {
		if ( $p[4] !== $pseg ) {
			$pseg = $p[4];
			$ref  = null;
		}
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
	$first = array();
	$last  = array();
	foreach ( $pts as $p ) {
		if ( $p[3] ) {
			if ( ! isset( $first[ $p[4] ] ) ) {
				$first[ $p[4] ] = $p[3];
			}
			$last[ $p[4] ] = $p[3];
		}
	}
	$seconds = 0;
	foreach ( $first as $sg => $f ) {
		$seconds += $last[ $sg ] > $f ? $last[ $sg ] - $f : 0;
	}

	// Profile: about 240 evenly spaced samples.
	$profile = array();
	$pll     = array();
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

	// Everything with coordinates that is shown publicly comes from the privacy step.
	$pub = tourbook_public_points( $pts, $trim_m );
	$top = null;
	foreach ( $pub as $p ) {
		if ( null !== $p[2] && ( null === $top || $p[2] > $top[2] ) ) {
			$top = $p;
		}
	}
	if ( ! $top && $pub ) {
		$top = $pub[ (int) ( count( $pub ) / 2 ) ];
	}
	$line  = array();
	$lines = array();
	foreach ( tourbook_simplify( $pub, min( 1500, 600 + 150 * count( $seps ) ) ) as $p ) {
		$line[]                = array( round( $p[0], 5 ), round( $p[1], 5 ) );
		$lines[ (int) $p[3] ][] = array( round( $p[0], 5 ), round( $p[1], 5 ) );
	}

	return array(
		'dist'    => round( $dist, 2 ),
		'gain'    => (int) round( $gain ),
		'loss'    => (int) round( $loss ),
		'max'     => null === $max ? 0 : (int) round( $max ),
		'min'     => null === $min ? 0 : (int) round( $min ),
		'seconds' => (int) $seconds,
		'profile' => $profile,
		'pll'     => $pll, // [lat, lon] of each profile sample, only to put summits on the profile. Never printed.
		'top'     => $top ? array( round( $top[0], 4 ), round( $top[1], 4 ) ) : null,
		'line'    => $line,
		'lines'   => $seps ? array_values( array_filter( $lines, function ( $l ) { return count( $l ) > 1; } ) ) : array(), // One line per stage (multi-day only).
		'seps'    => $seps, // Distance (km) along the profile where a new stage starts.
		'private' => $trim_m > 0 && ! $pub, // Route too short to show safely.
	);
}

/* ---------- Public GPX file ---------- */

/** GPX markup of the public part of a track: lat, lon, height only. */
function tourbook_public_gpx( $pub, $title ) {
	$x = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<gpx version="1.1" creator="Tour Book" xmlns="http://www.topografix.com/GPX/1/1"><trk><name>' . esc_xml( $title ) . '</name><trkseg>' . "\n";
	$seg = null;
	foreach ( $pub as $p ) {
		$sg = isset( $p[3] ) ? $p[3] : 0;
		if ( null !== $seg && $sg !== $seg ) {
			$x .= '</trkseg><trkseg>' . "\n"; // Each stage is its own segment, never joined to the next.
		}
		$seg = $sg;
		$x  .= sprintf( '<trkpt lat="%.5F" lon="%.5F">%s</trkpt>', $p[0], $p[1], null === $p[2] ? '' : '<ele>' . (int) round( $p[2] ) . '</ele>' ) . "\n";
	}
	return $x . '</trkseg></trk></gpx>' . "\n";
}

/**
 * Write a file safely: into a temporary file next to it first, check that every byte got there,
 * then put it in place in one step. The old file stays untouched when anything fails.
 */
function tourbook_write_file_atomic( $path, $data ) {
	$tmp = $path . '.tb-' . wp_generate_password( 6, false ) . '.tmp';
	$n   = @file_put_contents( $tmp, $data, LOCK_EX ); // phpcs:ignore WordPress.WP.AlternativeFunctions, WordPress.PHP.NoSilencedErrors
	clearstatcache( true, $tmp );
	if ( strlen( $data ) !== $n || filesize( $tmp ) !== strlen( $data ) || ! @rename( $tmp, $path ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
		if ( file_exists( $tmp ) ) {
			wp_delete_file( $tmp );
		}
		return false;
	}
	return true;
}

/** Is this attachment the tour's own generated GPX file (never a file of the media library it was given)? */
function tourbook_owns_gpx( $post_id, $att ) {
	$att = (int) $att;
	if ( ! $att || 'attachment' !== get_post_type( $att ) ) {
		return false;
	}
	if ( (int) get_post_meta( $att, '_tb_owner', true ) === (int) $post_id ) {
		return true;
	}
	// Public files from before 1.3.34: flagged public and attached to this tour.
	return get_post_meta( $att, '_tb_public_gpx', true ) && (int) wp_get_post_parent_id( $att ) === (int) $post_id && ! get_post_meta( $att, '_tb_owner', true );
}

/** Remove the public GPX file of a tour (when it is not published, or the track is gone). */
function tourbook_drop_public_gpx( $post_id ) {
	$att = (int) get_post_meta( $post_id, '_tb_gpx', true );
	if ( $att && tourbook_owns_gpx( $post_id, $att ) ) {
		wp_delete_attachment( $att, true );
	}
	delete_post_meta( $post_id, '_tb_gpx' );
	delete_post_meta( $post_id, '_tb_gpx_pub' );
}

/** Write (or rewrite) the public GPX file of a published tour from its private copy. */
function tourbook_write_public_gpx( $post_id, $pts ) {
	$pub = tourbook_public_points( $pts, tourbook_trim_m( $post_id ) );
	if ( ! $pub ) {
		tourbook_drop_public_gpx( $post_id );
		return 0;
	}
	$x   = tourbook_public_gpx( tourbook_simplify( $pub, 5000 ), get_the_title( $post_id ) );
	$sig = md5( $x );
	$att = (int) get_post_meta( $post_id, '_tb_gpx', true );
	if ( $att && get_post_meta( $post_id, '_tb_gpx_pub', true ) === $sig && file_exists( (string) get_attached_file( $att ) ) ) {
		return $att;
	}
	$path = $att ? (string) get_attached_file( $att ) : '';
	if ( $att && tourbook_owns_gpx( $post_id, $att ) && 'application/gpx+xml' === get_post_mime_type( $att ) && $path && is_writable( $path ) ) {
		if ( ! tourbook_write_file_atomic( $path, $x ) ) {
			// Could not write (disk full?): take the old file offline rather than keep an outdated route.
			tourbook_drop_public_gpx( $post_id );
			return 0;
		}
	} else {
		if ( $att ) {
			if ( tourbook_owns_gpx( $post_id, $att ) ) {
				wp_delete_attachment( $att, true );
			}
			delete_post_meta( $post_id, '_tb_gpx' );
		}
		$name = sanitize_file_name( get_post_field( 'post_name', $post_id ) ?: 'tour' ) . '-' . strtolower( wp_generate_password( 8, false ) ) . '.gpx';
		$up   = wp_upload_bits( $name, null, $x );
		if ( ! empty( $up['error'] ) || ! file_exists( $up['file'] ) || filesize( $up['file'] ) !== strlen( $x ) ) {
			if ( empty( $up['error'] ) ) {
				wp_delete_file( $up['file'] );
			}
			return 0;
		}
		$att = wp_insert_attachment(
			array(
				'post_mime_type' => 'application/gpx+xml',
				'post_title'     => get_the_title( $post_id ) . ' (GPX)',
				'post_status'    => 'inherit',
			),
			$up['file'],
			$post_id
		);
		if ( ! $att || is_wp_error( $att ) ) {
			wp_delete_file( $up['file'] ); // Don't leave an orphaned file behind.
			return 0;
		}
		update_post_meta( $att, '_tb_public_gpx', 1 );
		update_post_meta( $att, '_tb_owner', (int) $post_id );
		update_post_meta( $post_id, '_tb_gpx', $att );
	}
	update_post_meta( $post_id, '_tb_gpx_pub', $sig );
	return $att;
}

/* ---------- Keeping it all in step ---------- */

function tourbook_track_sig( $post_id ) {
	return md5( (string) get_post_meta( $post_id, '_tb_raw', true ) . (string) get_post_meta( $post_id, '_tb_segs', true ) ) . ':' . tourbook_trim_m( $post_id ) . ':' . tourbook_private_sig() . ':' . TOURBOOK_TRACK_VERSION;
}

/**
 * Bring the track of a tour up to date: take over a GPX file that was picked or uploaded (its points go to
 * the private copy, the file itself becomes the cleaned public version or is removed), recompute stats,
 * and make or remove the public GPX file depending on whether the tour is published.
 */
function tourbook_sync_track( $post_id ) {
	$att = (int) get_post_meta( $post_id, '_tb_gpx', true );
	// A GPX file that the private copy does not come from yet: read it once.
	if ( $att && (int) get_post_meta( $post_id, '_tb_gpx_src', true ) !== $att && ! get_post_meta( $att, '_tb_public_gpx', true ) ) {
		$pts = tourbook_valid_gpx_attachment( $att ) ? tourbook_gpx_points( get_attached_file( $att ) ) : new WP_Error( 'tourbook_gpx', __( 'This attachment is not a GPX file.', 'tourbook' ) );
		if ( is_wp_error( $pts ) ) {
			update_post_meta( $post_id, '_tb_track_error', $pts->get_error_message() );
			delete_post_meta( $post_id, '_tb_gpx' );
			return;
		}
		tourbook_raw_set( $post_id, $pts );
		update_post_meta( $post_id, '_tb_gpx_src', $att );
		delete_post_meta( $post_id, '_tb_gpx' );
		delete_post_meta( $post_id, '_tb_gpx_pub' );
		// The uploaded file still has the whole route. If it was uploaded for this tour and no other
		// tour uses it, it is not needed any more: the private copy has the points.
		if ( (int) wp_get_post_parent_id( $att ) === (int) $post_id && current_user_can( 'delete_post', $att ) && ! tourbook_gpx_used_elsewhere( $att, $post_id ) ) {
			wp_delete_attachment( $att, true );
		}
		$att = 0;
	}
	$pts = tourbook_raw_get( $post_id );
	if ( ! $pts ) {
		delete_post_meta( $post_id, '_tb_track' );
		delete_post_meta( $post_id, '_tb_track_src' );
		if ( $att ) {
			tourbook_drop_public_gpx( $post_id );
		}
		return;
	}
	$public = 'publish' === get_post_status( $post_id ) && ! post_password_required( $post_id ) && '' === (string) get_post_field( 'post_password', $post_id );
	if ( $public ) {
		tourbook_write_public_gpx( $post_id, $pts );
	} elseif ( $att ) {
		tourbook_drop_public_gpx( $post_id );
	}
	$sig = tourbook_track_sig( $post_id );
	if ( get_post_meta( $post_id, '_tb_track_src', true ) === $sig ) {
		return;
	}
	$tr = tourbook_track_from_points( $pts, tourbook_trim_m( $post_id ) );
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

/**
 * After the privacy distance changed: take every public GPX file offline at once, then redo the
 * tracks (as many as fit in 20 seconds now, the rest in the background).
 */
function tourbook_redo_all_tracks() {
	$ids = get_posts(
		array(
			'post_type'      => 'tour',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => '_tb_raw', // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	foreach ( $ids as $id ) {
		tourbook_drop_public_gpx( $id );
	}
	$start = microtime( true );
	foreach ( $ids as $i => $id ) {
		if ( microtime( true ) - $start > 20 ) {
			wp_schedule_single_event( time() + 5 + $i, 'tourbook_resync_track', array( (int) $id ) );
			continue;
		}
		tourbook_sync_track( $id );
	}
}

/** Does another tour use this GPX attachment? */
function tourbook_gpx_used_elsewhere( $att, $post_id ) {
	$q = get_posts(
		array(
			'post_type'      => 'tour',
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'post__not_in'   => array( (int) $post_id ),
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				'relation' => 'OR',
				array( 'key' => '_tb_gpx', 'value' => (int) $att ),
				array( 'key' => '_tb_gpx_src', 'value' => (int) $att ),
			),
		)
	);
	return ! empty( $q );
}

/** Remove the track of a tour completely (private copy, public file, cache). */
function tourbook_remove_track( $post_id ) {
	tourbook_drop_public_gpx( $post_id );
	foreach ( array( '_tb_raw', '_tb_segs', '_tb_gpx_src', '_tb_track', '_tb_track_src', '_tb_track_error' ) as $k ) {
		delete_post_meta( $post_id, $k );
	}
}

/**
 * One-time move for tours made before 1.3.31: their GPX attachment was the source. Read it into the
 * private copy, so the file can be cleaned (or removed while the tour is not published).
 */
function tourbook_track_migrate( $post_id ) {
	if ( get_post_meta( $post_id, '_tb_raw', true ) ) {
		return;
	}
	$att = (int) get_post_meta( $post_id, '_tb_gpx', true );
	if ( $att && get_post_meta( $att, '_tb_public_gpx', true ) && ! get_post_meta( $post_id, '_tb_gpx_src', true ) ) {
		delete_post_meta( $att, '_tb_public_gpx' );
	}
}

/** Cached track of a tour, or null. Front-end requests never parse files: a stale cache is refreshed in the background. */
function tourbook_track( $post_id ) {
	$stale = get_post_meta( $post_id, '_tb_track_src', true ) !== tourbook_track_sig( $post_id )
		|| ( get_post_meta( $post_id, '_tb_gpx', true ) && ! get_post_meta( $post_id, '_tb_raw', true ) );
	if ( $stale && ( get_post_meta( $post_id, '_tb_raw', true ) || get_post_meta( $post_id, '_tb_gpx', true ) ) ) {
		if ( is_admin() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			tourbook_track_migrate( $post_id );
			tourbook_sync_track( $post_id );
		} elseif ( ! wp_next_scheduled( 'tourbook_resync_track', array( (int) $post_id ) ) ) {
			wp_schedule_single_event( time() + 5, 'tourbook_resync_track', array( (int) $post_id ) );
		}
	}
	if ( $stale && get_post_meta( $post_id, '_tb_track_src', true ) !== tourbook_track_sig( $post_id ) ) {
		return null; // Out of date (e.g. the privacy distance changed): show no route until it is redone.
	}
	$j = get_post_meta( $post_id, '_tb_track', true );
	if ( ! $j ) {
		return null;
	}
	$t = json_decode( $j, true );
	return is_array( $t ) ? $t : null;
}
add_action(
	'tourbook_resync_track',
	function ( $post_id ) {
		tourbook_track_migrate( $post_id );
		tourbook_sync_track( (int) $post_id );
	}
);

/* The public GPX file exists only while a tour is published (and not password protected). */
add_action(
	'transition_post_status',
	function ( $new, $old, $post ) {
		if ( 'tour' === $post->post_type && $new !== $old ) {
			tourbook_sync_track( $post->ID );
		}
	},
	20,
	3
);
add_action(
	'before_delete_post',
	function ( $post_id ) {
		if ( 'tour' === get_post_type( $post_id ) ) {
			tourbook_drop_public_gpx( $post_id );
		}
	}
);

/** Is this attachment a GPX file in the media library that the current user may use? */
function tourbook_valid_gpx_attachment( $att ) {
	$att = (int) $att;
	if ( ! $att || 'attachment' !== get_post_type( $att ) ) {
		return false;
	}
	$path = (string) get_attached_file( $att );
	if ( 'gpx' !== strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ) || ! in_array( get_post_mime_type( $att ), array( 'application/gpx+xml', 'application/xml', 'text/xml' ), true ) ) {
		return false;
	}
	$up = wp_get_upload_dir();
	$rp = realpath( $path );
	$base = trailingslashit( wp_normalize_path( (string) realpath( $up['basedir'] ) ) );
	if ( ! $rp || '/' === $base || 0 !== strpos( wp_normalize_path( $rp ), $base ) ) {
		return false;
	}
	if ( is_user_logged_in() && ! current_user_can( 'edit_post', $att ) ) {
		return false;
	}
	return true;
}

/* ---------- Uploads ---------- */

/** Allow GPX uploads to the media library, but only real GPX files (checked by content, not just the name). */
add_filter(
	'upload_mimes',
	function ( $m ) {
		$m['gpx'] = 'application/gpx+xml';
		return $m;
	}
);
add_filter(
	'wp_check_filetype_and_ext',
	function ( $data, $file, $filename ) {
		if ( 'gpx' !== strtolower( pathinfo( (string) $filename, PATHINFO_EXTENSION ) ) ) {
			return $data;
		}
		$pts = tourbook_gpx_points( $file );
		if ( is_wp_error( $pts ) ) {
			return array( 'ext' => false, 'type' => false, 'proper_filename' => false );
		}
		return array( 'ext' => 'gpx', 'type' => 'application/gpx+xml', 'proper_filename' => false );
	},
	10,
	3
);
/* An uploaded GPX file is rewritten at once: only coordinates and heights stay (no times, names, devices or other content). */
add_filter(
	'wp_handle_upload_prefilter',
	function ( $file ) {
		if ( empty( $file['tmp_name'] ) || 'gpx' !== strtolower( pathinfo( (string) $file['name'], PATHINFO_EXTENSION ) ) ) {
			return $file;
		}
		$pts = tourbook_gpx_points( $file['tmp_name'] );
		if ( is_wp_error( $pts ) ) {
			$file['error'] = $pts->get_error_message();
			return $file;
		}
		$clean = array();
		foreach ( $pts as $p ) {
			$clean[] = array( $p[0], $p[1], $p[2], $p[4] );
		}
		$base = sanitize_file_name( pathinfo( (string) $file['name'], PATHINFO_FILENAME ) );
		if ( ! tourbook_write_file_atomic( $file['tmp_name'], tourbook_public_gpx( $clean, $base ) ) ) {
			$file['error'] = __( 'The GPX file could not be saved.', 'tourbook' );
			return $file;
		}
		clearstatcache( true, $file['tmp_name'] );
		$file['size'] = filesize( $file['tmp_name'] );
		// A name nobody can guess, as the file sits in the public uploads folder until a tour takes it over.
		$file['name'] = ( $base ? $base : 'track' ) . '-' . strtolower( wp_generate_password( 12, false ) ) . '.gpx';
		return $file;
	}
);
