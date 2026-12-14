<?php
/**
 * Import tours from a Tour Debrief export ({app:"tour-debrief",version:1,tours:[…]}).
 *
 * Only public fields are ever read from the file: date, name, region, danger level, avalanche problems,
 * weather and snow, high point, distance, vertical and whether the tour turned back.
 * Partners, group, gut feeling, decisions, reasons, human factors, outcome, story, hindsight and lessons
 * are dropped as soon as the file is read and are never stored in WordPress.
 */

defined( 'ABSPATH' ) || exit;

const TOURBOOK_JSON_MAX_BYTES = 20971520; // 20 MB for a debrief export.
const TOURBOOK_IMPORT_BATCH   = 25;       // New drafts per automatic run.

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'edit.php?post_type=tour', __( 'Import debriefs', 'tourbook' ), __( 'Import debriefs', 'tourbook' ), 'manage_options', 'tourbook-import', 'tourbook_import_page' );
	}
);

/** Map one debrief to the public tour fields. Anything not listed here is discarded. */
function tourbook_debrief_public( $d ) {
	if ( ! is_array( $d ) ) {
		return null;
	}
	$s = function ( $k ) use ( $d ) {
		return isset( $d[ $k ] ) && is_scalar( $d[ $k ] ) ? trim( (string) $d[ $k ] ) : '';
	};
	$a = function ( $k ) use ( $d ) {
		return isset( $d[ $k ] ) && is_array( $d[ $k ] ) ? array_filter( $d[ $k ], 'is_scalar' ) : array();
	};
	$num = function ( $v ) {
		$v = str_replace( array( "'", '’', ' ', 'm', 'km' ), '', strtolower( (string) $v ) );
		return is_numeric( str_replace( ',', '.', $v ) ) ? (float) str_replace( ',', '.', $v ) : 0;
	};

	$problems = array(
		'newsnow' => __( 'new snow', 'tourbook' ),
		'wind'    => __( 'wind slab', 'tourbook' ),
		'pwl'     => __( 'persistent weak layer', 'tourbook' ),
		'wet'     => __( 'wet snow', 'tourbook' ),
		'glide'   => __( 'gliding snow', 'tourbook' ),
	);
	$newsnow  = array(
		'0'      => __( 'No new snow', 'tourbook' ),
		'lt10'   => __( 'Under 10 cm new snow', 'tourbook' ),
		'10to30' => __( '10–30 cm new snow', 'tourbook' ),
		'gt30'   => __( 'Over 30 cm new snow', 'tourbook' ),
	);
	$wind     = array(
		'calm'     => __( 'calm', 'tourbook' ),
		'light'    => __( 'light wind', 'tourbook' ),
		'moderate' => __( 'moderate wind', 'tourbook' ),
		'strong'   => __( 'strong wind', 'tourbook' ),
		'storm'    => __( 'stormy wind', 'tourbook' ),
	);
	$vis      = array(
		'good' => __( 'good visibility', 'tourbook' ),
		'flat' => __( 'flat light', 'tourbook' ),
		'poor' => __( 'poor visibility', 'tourbook' ),
	);
	$temp     = array(
		'cold'    => __( 'cold', 'tourbook' ),
		'stable'  => __( 'stable temperatures', 'tourbook' ),
		'warming' => __( 'warming fast', 'tourbook' ),
		'rain'    => __( 'rain on snow', 'tourbook' ),
	);

	$run  = 'run' === $s( 'kind' );
	$ride = 'ride' === $s( 'kind' );
	// Older mixed adventures used a blank kind. Never infer winter from an ambiguous journey.
	if ( ! empty( $d['stages'] ) && is_array( $d['stages'] ) ) {
		if ( count( $d['stages'] ) > 30 || $num( $s( 'gain' ) ) > 50000 || $num( $s( 'dist' ) ) > 5000 ) {
			return null;
		}
		$winter = array( 'spt_FtGBUhCPwm4igvW', 'spt_60FFcXVtSoasCgj', 'spt_8Wkfia7SvLrqmHc', 'spt_R2d5EkFA0al5mZB' );
		$has_primary = false;
		$total_dist = $total_gain = $total_minutes = 0;
		$seen = array();
		foreach ( $d['stages'] as $stage ) {
			if ( ! is_array( $stage ) ) return null;
			if ( ! empty( $stage['nolio'] ) && is_string( $stage['nolio'] ) ) {
				if ( isset( $seen[ $stage['nolio'] ] ) ) return null;
				$seen[ $stage['nolio'] ] = true; // In-memory duplicate check only.
			}
			$km = isset( $stage['dist'] ) && is_scalar( $stage['dist'] ) ? $num( $stage['dist'] ) : 0;
			$up = isset( $stage['gain'] ) && is_scalar( $stage['gain'] ) ? $num( $stage['gain'] ) : 0;
			if ( $km > 5000 || $up > 50000 ) return null;
			if ( ! empty( $stage['sup'] ) ) continue;
			$total_dist += $km;
			$total_gain += round( $up );
			if ( isset( $stage['dur'] ) && is_string( $stage['dur'] ) && preg_match( '/^(\d+):(\d{2})$/', $stage['dur'], $duration ) ) {
				$total_minutes += 60 * (int) $duration[1] + (int) $duration[2];
			}
			$has_primary = true;
			if ( ! $ride && ( empty( $stage['sport'] ) || ! in_array( $stage['sport'], $winter, true ) ) ) {
				$run = true; // Existing non-winter multi-day category.
			}
		}
		if ( ! $has_primary || round( $total_dist, 1 ) > 5000 || $total_gain > 50000 || $total_minutes >= 60000 ) return null;
	}
	$cond = array();
	$w    = array();
	foreach ( array( array( $newsnow, 'newsnow' ), array( $wind, 'wind' ), array( $temp, 'temp' ), array( $vis, 'vis' ) ) as $pair ) {
		$v = $s( $pair[1] );
		if ( '' !== $v && isset( $pair[0][ $v ] ) ) {
			$w[] = $pair[0][ $v ];
		}
	}
	if ( $w ) {
		$cond[] = ucfirst( implode( ', ', $w ) ) . '.';
	}
	$pr = array();
	foreach ( $a( 'problems' ) as $p ) {
		if ( isset( $problems[ $p ] ) ) {
			$pr[] = $problems[ $p ];
		}
	}
	if ( $pr && ! $run && ! $ride ) {
		/* translators: list of avalanche problems */
		$cond[] = sprintf( __( 'Avalanche problems in the bulletin: %s.', 'tourbook' ), implode( ', ', $pr ) );
	}

	$date = $s( 'date' );
	$name = $s( 'name' );
	if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $dm ) || ! checkdate( (int) $dm[2], (int) $dm[3], (int) $dm[1] ) || '' === $name ) {
		return null;
	}
	$danger = (int) $s( 'danger' );
	$high   = (int) round( $num( $s( 'maxElev' ) ) );
	$trk    = null;
	if ( isset( $d['trk'] ) && is_array( $d['trk'] ) && isset( $d['trk']['p'] ) && is_string( $d['trk']['p'] ) && preg_match( '/^[\x3f-\x7e]+$/', $d['trk']['p'] ) ) {
		$trk = array(
			't0' => isset( $d['trk']['t0'] ) ? (int) $d['trk']['t0'] : 0,
			'p'  => $d['trk']['p'],
		);
	}
	// Multi-day adventure: stages with only public fields (date, sport, numbers, track). Stage names and everything else are discarded.
	$stages = array();
	if ( isset( $d['stages'] ) && is_array( $d['stages'] ) ) {
		foreach ( array_slice( $d['stages'], 0, 30 ) as $st ) {
			if ( ! is_array( $st ) ) {
				continue;
			}
			$sd = isset( $st['date'] ) && is_string( $st['date'] ) && preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $st['date'], $sm ) && checkdate( (int) $sm[2], (int) $sm[3], (int) $sm[1] ) ? $st['date'] : '';
			$sn = function ( $k ) use ( $st, $num ) {
				return isset( $st[ $k ] ) && is_scalar( $st[ $k ] ) ? $num( $st[ $k ] ) : 0;
			};
			$stk = null;
			if ( isset( $st['trk']['p'] ) && is_string( $st['trk']['p'] ) && preg_match( '/^[\x3f-\x7e]+$/', $st['trk']['p'] ) ) {
				$stk = array(
					't0' => isset( $st['trk']['t0'] ) ? (int) $st['trk']['t0'] : 0,
					'p'  => $st['trk']['p'],
				);
			}
			$stages[] = array(
				'date'  => $sd,
				'sport' => isset( $st['sport'] ) && is_string( $st['sport'] ) && preg_match( '/^[\w-]{1,40}$/', $st['sport'] ) ? $st['sport'] : '',
				'dist'  => $sn( 'dist' ) > 0 && $sn( 'dist' ) <= 5000 ? round( $sn( 'dist' ), 1 ) : 0,
				'gain'  => $sn( 'gain' ) > 0 && $sn( 'gain' ) <= 50000 ? (int) round( $sn( 'gain' ) ) : 0,
				'time'  => isset( $st['dur'] ) && is_string( $st['dur'] ) && preg_match( '/^\d{1,3}:\d{2}$/', $st['dur'] ) ? $st['dur'] : '',
				'high'  => $sn( 'maxElev' ) > 0 && $sn( 'maxElev' ) <= 9000 ? (int) round( $sn( 'maxElev' ) ) : 0,
				'trk'   => $stk,
				'sup'   => ! empty( $st['sup'] ) ? 1 : 0, // Supplementary training (e.g. an evening run): not part of the journey route or headline numbers.
				'label' => ! empty( $st['sup'] ) && isset( $st['label'] ) && is_scalar( $st['label'] ) ? trim( sanitize_text_field( function_exists( 'mb_substr' ) ? mb_substr( (string) $st['label'], 0, 30 ) : substr( (string) $st['label'], 0, 30 ) ) ) : '', // Public label of a supplementary stage ("evening run"); the stage name itself is never imported.
			);
		}
	}
	$date_end = '';
	if ( $stages && preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $s( 'dateEnd' ), $em ) && checkdate( (int) $em[2], (int) $em[3], (int) $em[1] ) && $s( 'dateEnd' ) > $date ) {
		$date_end = $s( 'dateEnd' );
	}
	// Summits found along the GPS track in the debrief app ({n: name, e: elevation}).
	$peaks = array();
	if ( isset( $d['peaks'] ) && is_array( $d['peaks'] ) ) {
		foreach ( $d['peaks'] as $pk ) {
			if ( is_array( $pk ) && isset( $pk['n'] ) && is_scalar( $pk['n'] ) && '' !== trim( (string) $pk['n'] ) ) {
				$e       = isset( $pk['e'] ) && is_numeric( $pk['e'] ) ? (int) $pk['e'] : 0;
				$la      = isset( $pk['lat'] ) && is_numeric( $pk['lat'] ) ? (float) $pk['lat'] : 0;
				$lo      = isset( $pk['lon'] ) && is_numeric( $pk['lon'] ) ? (float) $pk['lon'] : 0;
				$ok      = abs( $la ) <= 90 && abs( $lo ) <= 180 && ( $la || $lo );
				$peaks[] = array( sanitize_text_field( substr( (string) $pk['n'], 0, 80 ) ), $e > 0 && $e < 9000 ? $e : 0, $ok ? round( $la, 5 ) : 0, $ok ? round( $lo, 5 ) : 0 );
			}
		}
	}
	// Passes crossed (debrief app: swisstopo / OpenStreetMap; rides always, other activities when looked up), as "Name (2,164 m)" separated by commas.
	$pass_list = array();
	if ( isset( $d['passes'] ) && is_array( $d['passes'] ) ) {
		foreach ( array_slice( $d['passes'], 0, 40 ) as $pk ) {
			if ( is_array( $pk ) && isset( $pk['n'] ) && is_scalar( $pk['n'] ) ) {
				$pn = trim( preg_replace( '/\s+/', ' ', str_replace( ',', ' ', sanitize_text_field( substr( (string) $pk['n'], 0, 80 ) ) ) ) );
				$pe = isset( $pk['e'] ) && is_numeric( $pk['e'] ) && (int) $pk['e'] > 0 && (int) $pk['e'] < 9000 ? (int) $pk['e'] : 0;
				if ( '' !== $pn ) {
					$pass_list[] = $pn . ( $pe ? ' (' . $pe . ' m)' : '' );
				}
			}
		}
	}
	$turned = 'turned' === $s( 'plan' );
	$goal   = '';
	if ( $turned && ! $peaks ) {
		$goal = isset( $d['peakNear']['n'] ) && is_scalar( $d['peakNear']['n'] ) ? sanitize_text_field( (string) $d['peakNear']['n'] ) : tourbook_peak_from_title( $name );
	}
	return array(
		'peaks'      => $peaks,
		'goal'       => $goal,
		'stages'     => $stages,
		'date_end'   => $date_end,
		'activity'   => $ride ? 'ride' : ( $stages && $run ? 'backpack' : ( $run ? 'run' : 'ski' ) ),
		'passes'     => implode( ', ', array_unique( $pass_list ) ),
		'time'       => preg_match( '/^\d{1,3}:\d{2}$/', $s( 'dur' ) ) ? $s( 'dur' ) : '',
		'start'      => sanitize_text_field( $s( 'startCity' ) ),
		'trk'        => $trk,
		'debrief_id' => substr( preg_replace( '/[^A-Za-z0-9_-]/', '', $s( 'id' ) ), 0, 64 ),
		'title'      => sanitize_text_field( $name ),
		'date'       => $date,
		'region'     => sanitize_text_field( $s( 'region' ) ),
		'danger'     => ( ! $run && ! $ride && $danger >= 1 && $danger <= 5 ) ? $danger : '',
		'danger_sub' => ( ! $run && ! $ride && $danger >= 1 && in_array( $s( 'dangerSub' ), array( '-', '=', '+' ), true ) ) ? $s( 'dangerSub' ) : '',
		'high'       => $high > 0 && $high <= 9000 ? $high : '',
		'distance'   => $num( $s( 'dist' ) ) > 0 && $num( $s( 'dist' ) ) <= ( $stages ? 5000 : 1000 ) ? round( $num( $s( 'dist' ) ), 1 ) : '',
		'vert'       => $num( $s( 'gain' ) ) > 0 && $num( $s( 'gain' ) ) <= ( $stages ? 50000 : 20000 ) ? (int) round( $num( $s( 'gain' ) ) ) : '',
		'turned'     => $turned ? 1 : '',
		'conditions' => implode( ' ', $cond ),
	);
}

/** "Pizzo Lucendro + Couloirs" → "Pizzo Lucendro", "Strela from Davos" → "Strela". */
function tourbook_peak_from_title( $title ) {
	$n = preg_replace( '/\s+(\+|&|from|via|by|von|ab|über|ueber|da|dal|depuis|par)\s.*$/iu', '', trim( (string) $title ) );
	return sanitize_text_field( trim( $n, " \t-–" ) );
}

/** Remember where a summit is (from the debrief app), so it can be marked on elevation profiles. */
function tourbook_peak_coords( $tid, $pk ) {
	if ( ! empty( $pk[2] ) && ! get_term_meta( $tid, '_tb_lat', true ) ) {
		update_term_meta( $tid, '_tb_lat', $pk[2] );
		update_term_meta( $tid, '_tb_lon', $pk[3] );
	}
}

/** Put the summits of a debrief on a tour: detected summits, else (not turned back) the tour name. */
function tourbook_assign_peaks( $post_id, $t ) {
	$list = $t['peaks'];
	if ( ! $list && ! $t['turned'] && 'ski' === tourbook_get( $post_id, 'activity' ) ) {
		$list = array( array( tourbook_peak_from_title( $t['title'] ), (int) $t['high'] ) );
	}
	$ids = array();
	foreach ( $list as $pk ) {
		if ( '' === $pk[0] ) {
			continue;
		}
		$term = term_exists( $pk[0], 'tour_peak' );
		if ( ! $term ) {
			$term = wp_insert_term( $pk[0], 'tour_peak' );
		}
		if ( is_wp_error( $term ) || ! $term ) {
			continue;
		}
		$tid = (int) $term['term_id'];
		if ( $pk[1] && ! get_term_meta( $tid, '_tb_height', true ) ) {
			update_term_meta( $tid, '_tb_height', $pk[1] );
		}
		tourbook_peak_coords( $tid, $pk );
		$ids[] = $tid;
	}
	if ( $ids ) {
		wp_set_object_terms( $post_id, $ids, 'tour_peak' );
		// Remember where they came from: a guess from the title may be replaced by summits found on the track later.
		update_post_meta( $post_id, '_tb_peaks_src', $t['peaks'] ? 'track' : 'title' );
	}
	return (bool) $ids;
}

/**
 * Tours array from any of the debrief formats: the app's export ({app:"tour-debrief",tours}),
 * the cloud-sync file ({app:"debrief",data:{"avy.tours.v1":[…]}}) or a bare list.
 */
function tourbook_debrief_source( $data ) {
	if ( ! is_array( $data ) ) {
		return null;
	}
	if ( isset( $data['tours'] ) && is_array( $data['tours'] ) ) {
		return $data['tours'];
	}
	if ( isset( $data['data']['avy.tours.v1'] ) && is_array( $data['data']['avy.tours.v1'] ) ) {
		return $data['data']['avy.tours.v1'];
	}
	if ( isset( $data[0] ) ) {
		return $data;
	}
	return null;
}

/** Public tour list (newest first) from decoded debrief JSON, or null if the format is unknown. */
function tourbook_debrief_list( $data, &$skipped_stages = null ) {
	$skipped_stages = 0;
	$src = tourbook_debrief_source( $data );
	if ( null === $src ) {
		return null;
	}
	$list = array();
	foreach ( $src as $d ) {
		$p = tourbook_debrief_public( $d );
		if ( $p ) {
			$list[] = $p;
		} elseif ( ! empty( $d['stages'] ) ) {
			++$skipped_stages;
		}
	}
	usort(
		$list,
		function ( $a, $b ) {
			return strcmp( $b['date'], $a['date'] );
		}
	);
	return $list;
}

/** Decode the debrief app's compact track ({t0,p}: polyline-style deltas of lat, lon, ele, seconds). */
function tourbook_decode_track( $trk ) {
	$s   = $trk['p'];
	$n   = strlen( $s );
	$out = array();
	$cur = array( 0, 0, 0, 0 );
	$i   = 0;
	$j   = 0;
	while ( $i < $n ) {
		$r  = 0;
		$sh = 0;
		do {
			$b   = ord( $s[ $i++ ] ) - 63;
			$r  |= ( $b & 0x1f ) << $sh;
			$sh += 5;
		} while ( $b >= 0x20 && $i < $n );
		$cur[ $j ] += ( $r & 1 ) ? ~( $r >> 1 ) : ( $r >> 1 );
		if ( 4 === ++$j ) {
			$lat = $cur[0] / 1e5;
			$lon = $cur[1] / 1e5;
			if ( tourbook_point_ok( $lat, $lon ) ) {
				$out[] = array( $lat, $lon, tourbook_ele_ok( (float) $cur[2] ), $trk['t0'] ? (int) $trk['t0'] + $cur[3] : null );
			}
			$j = 0;
			if ( count( $out ) >= TOURBOOK_MAX_POINTS ) {
				break;
			}
		}
	}
	return $out;
}

/**
 * Keep a debrief track with the tour. It is stored privately (database only); a public GPX file is made
 * only when the tour is published, from the privacy-cut part of the track (see gpx.php).
 */
function tourbook_attach_track( $post_id, $trk, $title = '' ) {
	$pts = tourbook_decode_track( $trk );
	if ( count( $pts ) < 2 ) {
		return 0;
	}
	tourbook_raw_set( $post_id, $pts );
	tourbook_sync_track( $post_id );
	return 1;
}

/**
 * Multi-day tour: keep the stages' public numbers (post meta "_tb_stages") and every stage track as its own
 * private segment. The stage tracks never get joined, see gpx.php.
 */
function tourbook_attach_stages( $post_id, $stages ) {
	$pub  = array();
	$segs = array();
	$tracks = array();
	foreach ( $stages as $st ) {
		// Only primary stages make the route; supplementary ones keep their numbers (the tracks stay in the private debrief data).
		$pts = ! empty( $st['trk'] ) && empty( $st['sup'] ) ? tourbook_decode_track( $st['trk'] ) : array();
		if ( count( $pts ) >= 2 ) {
			$segs[] = $pts;
			$tracks[ count( $pub ) ] = hash( 'sha256', wp_json_encode( $st['trk'] ) );
		}
		$pub[] = array( 'date' => $st['date'], 'sport' => $st['sport'], 'dist' => $st['dist'], 'gain' => $st['gain'], 'time' => $st['time'], 'high' => $st['high'], 'sup' => empty( $st['sup'] ) ? 0 : 1, 'label' => isset( $st['label'] ) ? (string) $st['label'] : '' );
	}
	update_post_meta( $post_id, '_tb_stages', wp_slash( wp_json_encode( $pub ) ) );
	if ( $segs ) {
		tourbook_raw_set_segments( $post_id, $segs );
		tourbook_sync_track( $post_id );
	}
	$primary = array_filter( $pub, function ( $stage ) { return ! $stage['sup']; } );
	if ( count( $segs ) < count( $primary ) ) {
		update_post_meta( $post_id, '_tb_partial_route', array(
			'tracks' => $tracks,
			'raw'    => tourbook_stage_fingerprint( $post_id ),
		) );
	} else {
		delete_post_meta( $post_id, '_tb_partial_route' );
	}
	return count( $segs );
}

/** Bind a partial import to its actual stored geometry, including segment breaks. */
function tourbook_stage_fingerprint( $post_id ) {
	return hash( 'sha256', get_post_meta( $post_id, '_tb_raw', true ) . '|' . get_post_meta( $post_id, '_tb_segs', true ) );
}

/** The public stage numbers of a multi-day tour (date, sport, dist km, gain m, time h:mm, high m), or []. */
function tourbook_stages( $post_id ) {
	$j = json_decode( (string) get_post_meta( $post_id, '_tb_stages', true ), true );
	return is_array( $j ) ? $j : array();
}

/**
 * Create a draft tour from a public debrief entry.
 *
 * @param array       $t        Output of tourbook_debrief_public().
 * @param string|null $activity Force an activity, or null to use the debrief's own (ski tour / run).
 * @param bool        $peaks    Add the tour name to the peak register.
 * @return int Post id or 0.
 */
function tourbook_create_from_debrief( $t, $activity = null, $peaks = true, $mark_seen = true ) {
	if ( ! $t ) return 0;
	$id = wp_insert_post(
		array(
			'post_type'   => 'tour',
			'post_status'  => 'draft',
			'post_title'   => $t['title'],
			'post_content' => tourbook_template_markup(),
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		return 0;
	}
	$fields = $t;
	if ( $activity && array_key_exists( $activity, tourbook_activities() ) ) {
		$fields['activity'] = $activity;
	}
	unset( $fields['title'], $fields['debrief_id'], $fields['trk'], $fields['peaks'], $fields['stages'] );
	tourbook_save_fields( $id, $fields, true );
	if ( $t['debrief_id'] ) {
		update_post_meta( $id, '_tb_debrief_id', $t['debrief_id'] );
		if ( $mark_seen ) {
			tourbook_mark_seen( array( $t['debrief_id'] ) );
		}
	}
	if ( ! empty( $t['stages'] ) ) {
		tourbook_attach_stages( $id, $t['stages'] );
	} elseif ( ! empty( $t['trk'] ) ) {
		tourbook_attach_track( $id, $t['trk'], $t['title'] );
	}
	if ( $peaks ) {
		tourbook_assign_peaks( $id, $t );
	}
	tourbook_apply_elementor_design( $id );
	return $id;
}

/** Debrief ids that were imported once (so a deleted draft is not created again by the automatic import). */
function tourbook_seen() {
	$s = get_option( 'tourbook_seen', array() );
	return is_array( $s ) ? $s : array();
}
function tourbook_mark_seen( $ids ) {
	$s = tourbook_seen();
	foreach ( $ids as $id ) {
		$s[ $id ] = 1;
	}
	update_option( 'tourbook_seen', $s, false );
}

/** Map debrief id => existing tour post id. */
function tourbook_imported_ids() {
	global $wpdb;
	$rows = $wpdb->get_results( "SELECT pm.meta_value, pm.post_id FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = '_tb_debrief_id' AND p.post_status <> 'trash'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$out  = array();
	foreach ( $rows as $r ) {
		$out[ $r->meta_value ] = (int) $r->post_id;
	}
	return $out;
}

function tourbook_import_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Only administrators can import debriefs.', 'tourbook' ) );
	}
	$key    = 'tourbook_import_' . get_current_user_id();
	$notice = '';
	$error  = '';

	// Step 2: create drafts.
	if ( isset( $_POST['tourbook_create'] ) && check_admin_referer( 'tourbook_import_create' ) ) {
		$list    = get_transient( $key );
		$pick    = isset( $_POST['pick'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['pick'] ) ) : array();
		$act     = isset( $_POST['activity'] ) ? sanitize_key( wp_unslash( $_POST['activity'] ) ) : 'auto';
		$peaks   = ! empty( $_POST['peaks'] );
		$done    = tourbook_imported_ids();
		$created = 0;
		if ( is_array( $list ) && ! tourbook_import_lock() ) {
			$error = __( 'An import is already running. Try again in a few minutes.', 'tourbook' );
			$list  = null;
		}
		if ( is_array( $list ) ) {
			foreach ( $pick as $i ) {
				if ( ! isset( $list[ $i ] ) ) {
					continue;
				}
				$t = $list[ $i ];
				if ( $t['debrief_id'] && isset( $done[ $t['debrief_id'] ] ) ) {
					continue;
				}
				$pid = tourbook_create_from_debrief( $t, 'auto' === $act ? null : $act, $peaks );
				if ( $pid ) {
					$created++;
					if ( $t['debrief_id'] ) {
						$done[ $t['debrief_id'] ] = $pid; // The same debrief twice in one file: only one draft.
					}
				}
			}
			tourbook_import_unlock();
		}
		delete_transient( $key );
		$notice = sprintf(
			/* translators: %d: number of drafts */
			_n( '%d draft created.', '%d drafts created.', $created, 'tourbook' ),
			$created
		) . ' ' . __( 'Open each one to write the report, add photos and a GPX track, then publish.', 'tourbook' );
	}

	// Step 1: read the file.
	$list = null;
	if ( isset( $_POST['tourbook_upload'] ) && check_admin_referer( 'tourbook_import_upload' ) ) {
		$raw = '';
		if ( ! empty( $_FILES['debrief']['tmp_name'] ) && is_uploaded_file( $_FILES['debrief']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$raw = filesize( $_FILES['debrief']['tmp_name'] ) <= TOURBOOK_JSON_MAX_BYTES ? file_get_contents( $_FILES['debrief']['tmp_name'] ) : ''; // phpcs:ignore
		} elseif ( ! empty( $_POST['paste'] ) ) {
			$raw = wp_unslash( $_POST['paste'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		}
		$raw  = strlen( (string) $raw ) <= TOURBOOK_JSON_MAX_BYTES ? (string) $raw : '';
		$list = tourbook_debrief_list( json_decode( $raw, true, 64 ), $skipped_stages );
		unset( $raw );
		if ( null === $list ) {
			$error = __( 'This does not look like a Tour Debrief export. In the debrief app use Settings → Export backup (.json).', 'tourbook' );
		} else {
			set_transient( $key, $list, HOUR_IN_SECONDS );
			if ( $skipped_stages ) {
				$error = __( 'Some staged journeys were skipped. Review dates, names, primary stages, duplicate activities and totals in Debrief.', 'tourbook' );
			} elseif ( ! $list ) {
				$error = __( 'No tours with a date and a name were found in the file.', 'tourbook' );
			}
		}
	}

	echo '<div class="wrap"><h1>' . esc_html__( 'Import from the Tour Debrief app', 'tourbook' ) . '</h1>';
	if ( $notice ) {
		echo '<div class="notice notice-success"><p>' . esc_html( $notice ) . ' <a href="' . esc_url( admin_url( 'edit.php?post_type=tour&post_status=draft' ) ) . '">' . esc_html__( 'See drafts', 'tourbook' ) . '</a></p></div>';
	}
	if ( $error ) {
		echo '<div class="notice notice-error"><p>' . esc_html( $error ) . '</p></div>';
	}

	if ( $list ) {
		$done = tourbook_imported_ids();
		echo '<p>' . esc_html__( 'Tick the tours you want in the tour book. Each becomes a draft; nothing is published. Only the public columns below are read from the file; partners, group, decisions, reasons, story and lessons stay in the app.', 'tourbook' ) . '</p>';
		echo '<form method="post">';
		wp_nonce_field( 'tourbook_import_create' );
		echo '<table class="widefat striped tb-import"><thead><tr><td class="check-column"><input type="checkbox" id="tb-all"></td><th>' . esc_html__( 'Date', 'tourbook' ) . '</th><th>' . esc_html__( 'Tour', 'tourbook' ) . '</th><th>' . esc_html__( 'Region', 'tourbook' ) . '</th><th>' . esc_html__( 'Danger', 'tourbook' ) . '</th><th>' . esc_html__( 'Up / km / top', 'tourbook' ) . '</th><th>' . esc_html__( 'Conditions', 'tourbook' ) . '</th></tr></thead><tbody>';
		foreach ( $list as $i => $t ) {
			$have = $t['debrief_id'] && isset( $done[ $t['debrief_id'] ] ) ? $done[ $t['debrief_id'] ] : 0;
			echo '<tr><th class="check-column">' . ( $have ? '' : '<input type="checkbox" name="pick[]" value="' . esc_attr( $i ) . '">' ) . '</th>';
			echo '<td>' . esc_html( tourbook_date( $t['date'] ) ) . '</td><td><strong>' . esc_html( $t['title'] ) . '</strong>' . ( $t['turned'] ? ' <em>' . esc_html__( '(turned back)', 'tourbook' ) . '</em>' : '' ) . '<br>' . esc_html( tourbook_activities()[ $t['activity'] ] ) . ( $t['trk'] ? ' · ' . esc_html__( 'GPS track', 'tourbook' ) : '' ) . ( $t['peaks'] ? '<br>' . esc_html__( 'Summits:', 'tourbook' ) . ' ' . esc_html( implode( ', ', array_column( $t['peaks'], 0 ) ) ) : '' ) . ( $t['goal'] ? '<br>' . esc_html__( 'Goal:', 'tourbook' ) . ' ' . esc_html( $t['goal'] ) : '' );
			if ( $have ) {
				echo '<br><a href="' . esc_url( get_edit_post_link( $have ) ) . '">' . esc_html__( 'Already imported', 'tourbook' ) . '</a>';
			}
			echo '</td><td>' . esc_html( $t['region'] ) . '</td><td>' . ( $t['danger'] ? tourbook_danger_chip( $t['danger'], $t['danger_sub'] ) : '–' ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput
			echo '<td>' . esc_html( ( $t['vert'] ? tourbook_num( $t['vert'] ) . ' m' : '–' ) . ' / ' . ( $t['distance'] ? tourbook_km( $t['distance'] ) . ' km' : '–' ) . ' / ' . ( $t['high'] ? tourbook_num( $t['high'] ) . ' m' : '–' ) ) . '</td>';
			echo '<td>' . esc_html( $t['conditions'] ) . '</td></tr>';
		}
		echo '</tbody></table>';
		echo '<p><label>' . esc_html__( 'Activity for these tours', 'tourbook' ) . ' <select name="activity"><option value="auto">' . esc_html__( 'As in the debrief (ski tour or run)', 'tourbook' ) . '</option>';
		foreach ( tourbook_activities() as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '">' . esc_html( $l ) . '</option>';
		}
		echo '</select></label></p>';
		echo '<p><label><input type="checkbox" name="peaks" value="1" checked> ' . esc_html__( 'Add summits to the peak register: the ones the debrief app found on the GPS track, otherwise the tour name. You can rename or merge peaks later under Tour book → Peaks.', 'tourbook' ) . '</label></p>';
		submit_button( __( 'Create drafts', 'tourbook' ), 'primary', 'tourbook_create' );
		echo '</form><script>document.getElementById("tb-all").addEventListener("change",function(e){document.querySelectorAll(".tb-import input[name=\'pick[]\']").forEach(function(c){c.checked=e.target.checked})});</script>';
	} else {
		echo '<p>' . esc_html__( 'In the debrief app, go to Settings and tap "Export backup (.json)". Upload that file here, or paste its text.', 'tourbook' ) . '</p>';
		echo '<form method="post" enctype="multipart/form-data">';
		wp_nonce_field( 'tourbook_import_upload' );
		echo '<p><input type="file" name="debrief" accept=".json,application/json"></p>';
		echo '<p><textarea name="paste" rows="4" class="large-text" placeholder="' . esc_attr__( '…or paste the exported JSON here', 'tourbook' ) . '"></textarea></p>';
		submit_button( __( 'Read file', 'tourbook' ), 'primary', 'tourbook_upload' );
		echo '</form>';
	}
	echo '</div>';
}
