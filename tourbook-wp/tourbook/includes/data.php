<?php
/**
 * Vocabulary, field definitions and small helpers shared by the whole plugin.
 */

defined( 'ABSPATH' ) || exit;

/** Activity key => label. */
function tourbook_activities() {
	return apply_filters(
		'tourbook_activities',
		array(
			'ski'      => __( 'Ski tour', 'tourbook' ),
			'run'      => __( 'Trail run', 'tourbook' ),
			'fastpack' => __( 'Fastpacking', 'tourbook' ),
			'hike'     => __( 'Hike / alpine', 'tourbook' ),
			'backpack' => __( 'Backpacking', 'tourbook' ),
			'ride'     => __( 'Cycling', 'tourbook' ),
			'race'     => __( 'Race report', 'tourbook' ),
		)
	);
}

/** The passes of a tour as a list of display strings ("Grimselpass (2,164 m)"), [] when there are none. */
function tourbook_passes_list( $t ) {
	if ( empty( $t['passes'] ) || ! is_string( $t['passes'] ) ) {
		return array();
	}
	return array_values( array_filter( array_map( 'trim', explode( ',', $t['passes'] ) ), 'strlen' ) );
}

/** True for a race report (the page then reads "the race", result, finish time, pace). */
function tourbook_is_race( $t ) {
	return 'race' === ( is_array( $t ) ? ( $t['activity'] ?? '' ) : (string) $t );
}

/** Plural labels for filter buttons. */
function tourbook_activity_plural( $key ) {
	$p = array(
		'ski'      => __( 'Ski tours', 'tourbook' ),
		'run'      => __( 'Trail runs', 'tourbook' ),
		'fastpack' => __( 'Fastpacking', 'tourbook' ),
		'hike'     => __( 'Hikes', 'tourbook' ),
		'backpack' => __( 'Backpacking', 'tourbook' ),
		'ride'     => __( 'Rides', 'tourbook' ),
		'race'     => __( 'Races', 'tourbook' ),
	);
	if ( isset( $p[ $key ] ) ) {
		return $p[ $key ];
	}
	$a = tourbook_activities();
	return isset( $a[ $key ] ) ? $a[ $key ] : $key;
}

/** Winter activities get the blue accent, everything else the red one. */
function tourbook_is_winter( $activity ) {
	return in_array( $activity, apply_filters( 'tourbook_winter_activities', array( 'ski' ) ), true );
}

/** SLF avalanche danger levels: level => [name, colour]. */
function tourbook_danger_levels() {
	return array(
		1 => array( __( 'Low', 'tourbook' ), '#ccff66' ),
		2 => array( __( 'Moderate', 'tourbook' ), '#ffff00' ),
		3 => array( __( 'Considerable', 'tourbook' ), '#ff9900' ),
		4 => array( __( 'High', 'tourbook' ), '#ff0000' ),
		5 => array( __( 'Very high', 'tourbook' ), '#a60000' ),
	);
}

/** SLF sub-level as shown: "2+", "2−" ("=" and none show just the number). */
function tourbook_danger_text( $level, $sub = '' ) {
	$level = (int) $level;
	if ( ! $level ) {
		return '';
	}
	return $level . ( '+' === $sub ? '+' : ( '-' === $sub ? '-' : '' ) );
}

/**
 * Public tour fields stored as post meta (key without the "_tb_" prefix).
 * type: text | date | number | int | bool | textarea | select
 */
function tourbook_fields() {
	return array(
		'date'       => array( 'label' => __( 'Date', 'tourbook' ), 'type' => 'date' ),
		'date_end'   => array( 'label' => __( 'Last day (multi-day)', 'tourbook' ), 'type' => 'date', 'help' => __( 'Only for multi-day trips: the last day. Empty = a one-day tour.', 'tourbook' ) ),
		'activity'   => array( 'label' => __( 'Activity', 'tourbook' ), 'type' => 'select' ),
		'subtitle'   => array( 'label' => __( 'Subtitle', 'tourbook' ), 'type' => 'text', 'help' => __( 'One line under the title, e.g. "First turns of the season above Maloja".', 'tourbook' ) ),
		'region'     => array( 'label' => __( 'Region', 'tourbook' ), 'type' => 'text', 'help' => __( 'SLF warning region, e.g. "Oberengadin".', 'tourbook' ) ),
		'passes'     => array( 'label' => __( 'Passes crossed', 'tourbook' ), 'type' => 'text', 'help' => __( 'Passes the route crosses (rides: in the stats strip; other activities: a list under the summits), separated by commas, e.g. "Grimselpass (2164 m), Furka (2429 m)". Filled from the debrief app.', 'tourbook' ) ),
		'start'      => array( 'label' => __( 'Start', 'tourbook' ), 'type' => 'text', 'help' => __( 'e.g. "Maloja, 1815 m".', 'tourbook' ) ),
		'distance'   => array( 'label' => __( 'Distance (km)', 'tourbook' ), 'type' => 'number' ),
		'vert'       => array( 'label' => __( 'Vertical (m)', 'tourbook' ), 'type' => 'int' ),
		'high'       => array( 'label' => __( 'Summit / high point (m)', 'tourbook' ), 'type' => 'int' ),
		'time'       => array( 'label' => __( 'Time', 'tourbook' ), 'type' => 'text', 'help' => __( 'e.g. "3:40" or "2 days".', 'tourbook' ) ),
		'grade'      => array( 'label' => __( 'Difficulty', 'tourbook' ), 'type' => 'text', 'help' => __( 'Optional, hidden when empty. SAC scale, e.g. ski WS+, ZS-, S; hike T3, T5; climb II, PD.', 'tourbook' ) ),
		'danger'     => array( 'label' => __( 'Avalanche danger', 'tourbook' ), 'type' => 'int' ),
		'danger_sub' => array( 'label' => __( 'Danger sub-level', 'tourbook' ), 'type' => 'text' ),
		'turned'     => array( 'label' => __( 'Turned back before the summit', 'tourbook' ), 'type' => 'bool' ),
		'badge'      => array( 'label' => __( 'Badge text', 'tourbook' ), 'type' => 'text' ),
		'badge_text' => array( 'label' => __( 'Own badge text', 'tourbook' ), 'type' => 'text' ),
		'goal'       => array( 'label' => __( 'Goal not reached', 'tourbook' ), 'type' => 'text', 'help' => __( 'Only when you turned back: the peak you were aiming for. Summits you did reach go in Peaks.', 'tourbook' ) ),
		'featured'   => array( 'label' => __( 'Show in highlights', 'tourbook' ), 'type' => 'bool' ),
		'photos'     => array( 'label' => __( 'Photos', 'tourbook' ), 'type' => 'ids' ),
		'conditions' => array( 'label' => __( 'Conditions', 'tourbook' ), 'type' => 'textarea', 'help' => __( 'Snow, weather, trail. Public.', 'tourbook' ) ),
		'gear'       => array( 'label' => __( 'Gear', 'tourbook' ), 'type' => 'textarea', 'help' => __( 'Gear used or needed, e.g. "ski crampons, 1 axe, 30 m rope for the abseil". Public.', 'tourbook' ) ),
		'fueling'    => array( 'label' => __( 'Fueling', 'tourbook' ), 'type' => 'textarea', 'help' => __( 'What you ate and drank, e.g. "2 gels, 1 bar, 1.5 l". Public.', 'tourbook' ) ),
		'race_cat'   => array( 'label' => __( 'Race category', 'tourbook' ), 'type' => 'text', 'help' => __( 'Races only, e.g. "trail ultra · 50 km". Shown instead of the type.', 'tourbook' ) ),
		'result'     => array( 'label' => __( 'Result', 'tourbook' ), 'type' => 'text', 'help' => __( 'Races only, e.g. "8th · first ultra".', 'tourbook' ) ),
		'outcome'    => array( 'label' => __( 'Race outcome', 'tourbook' ), 'type' => 'text', 'help' => __( 'Races only, e.g. "finished", "PB", "DNF at km 30". Empty = finished.', 'tourbook' ) ),
		'race_url'   => array( 'label' => __( 'Official results link', 'tourbook' ), 'type' => 'url', 'help' => __( 'Races only, optional.', 'tourbook' ) ),
		'seo_desc'   => array( 'label' => __( 'Search description (optional)', 'tourbook' ), 'type' => 'textarea', 'help' => __( 'Shown by Google under the title. Leave empty and the plugin writes one from the facts (about 150 characters).', 'tourbook' ) ),
		'gpx'        => array( 'label' => __( 'GPX track', 'tourbook' ), 'type' => 'int' ),
	);
}

/** Wordings for the badge of a tour that did not go as planned ('' is the default). */
function tourbook_badge_choices() {
	return array(
		''        => (string) tourbook_design( 'lbl_turned' ),
		'short'   => (string) tourbook_design( 'lbl_short' ),
		'changed' => (string) tourbook_design( 'lbl_changed' ),
		'custom'  => __( 'Own text', 'tourbook' ),
	);
}

/** Read one public field of a tour. */
function tourbook_get( $post_id, $key ) {
	return get_post_meta( $post_id, '_tb_' . $key, true );
}

/** All fields of a tour as an array, numbers cast. */
function tourbook_tour( $post ) {
	$post = get_post( $post );
	$t    = array(
		'id'    => $post->ID,
		'title' => get_the_title( $post ),
		'url'   => get_permalink( $post ),
	);
	foreach ( tourbook_fields() as $k => $f ) {
		$v = tourbook_get( $post->ID, $k );
		if ( 'int' === $f['type'] ) {
			$v = '' === $v ? 0 : (int) $v;
		} elseif ( 'number' === $f['type'] ) {
			$v = '' === $v ? 0 : (float) $v;
		} elseif ( 'bool' === $f['type'] ) {
			$v = (bool) $v;
		}
		$t[ $k ] = $v;
	}
	if ( ! $t['date'] ) {
		$t['date'] = get_the_date( 'Y-m-d', $post );
	}
	if ( ! $t['activity'] ) {
		$t['activity'] = 'ski';
	}
	$peaks      = get_the_terms( $post, 'tour_peak' );
	$t['peaks'] = is_array( $peaks ) ? $peaks : array();
	return $t;
}

/**
 * Published tours, newest first, as arrays.
 *
 * @param array $args activity, year, limit.
 */
function tourbook_tours( $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'activity' => '',
			'year'     => '',
			'limit'    => -1,
			'from'     => '',
			'to'       => '',
		)
	);
	// The same list is asked for several times per page (map, cards, totals, older/newer): read it once.
	static $memo = array();
	$mk = md5( wp_json_encode( $args ) );
	if ( isset( $memo[ $mk ] ) ) {
		return $memo[ $mk ];
	}
	$meta = array();
	if ( $args['activity'] ) {
		$meta[] = array(
			'key'     => '_tb_activity',
			'value'   => array_map( 'trim', explode( ',', $args['activity'] ) ),
			'compare' => 'IN',
		);
	}
	if ( $args['year'] ) {
		$meta[] = array(
			'key'     => '_tb_date',
			'value'   => array( $args['year'] . '-01-01', $args['year'] . '-12-31' ),
			'compare' => 'BETWEEN',
			'type'    => 'DATE',
		);
	}
	$from = tourbook_ymd( $args['from'] );
	$to   = tourbook_ymd( $args['to'] );
	if ( $from || $to ) {
		$meta[] = array(
			'key'     => '_tb_date',
			'value'   => array( $from ? $from : '1900-01-01', $to ? $to : '2999-12-31' ),
			'compare' => 'BETWEEN',
			'type'    => 'DATE',
		);
	}
	$qa = array(
		'post_type'              => 'tour',
		'post_status'            => 'publish',
		'has_password'           => false, // Password-protected tours never appear in lists, maps or totals.
		'posts_per_page'         => -1,
		'meta_query'             => $meta, // phpcs:ignore WordPress.DB.SlowDBQuery
		'no_found_rows'          => true,
		'update_post_term_cache' => true,
	);
	if ( (int) $args['limit'] > 0 ) {
		// Newest tour date first, cut in the database (tours without a date come last).
		$qa['posts_per_page'] = (int) $args['limit'];
		$qa['meta_query'][]   = array(
			'relation' => 'OR',
			'tb_date'  => array(
				'key'     => '_tb_date',
				'compare' => 'EXISTS',
			),
			array(
				'key'     => '_tb_date',
				'compare' => 'NOT EXISTS',
			),
		);
		$qa['orderby']        = array(
			'tb_date' => 'DESC',
			'date'    => 'DESC',
		);
	}
	$q = new WP_Query( $qa );
	$out = array_map( 'tourbook_tour', $q->posts );
	usort(
		$out,
		function ( $a, $b ) {
			return strcmp( $b['date'], $a['date'] );
		}
	);
	$memo[ $mk ] = $out;
	return $out;
}

/** A valid Y-m-d date (also from "2026-11-01 00:00" of a date picker), else ''. */
function tourbook_ymd( $s ) {
	if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})/', trim( (string) $s ), $m ) ) {
		return '';
	}
	return checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ? $m[1] . '-' . $m[2] . '-' . $m[3] : '';
}

/**
 * Timeframe of a season block: winter (1 Nov – 31 May, the current or last one), summer (1 Jun – 31 Oct),
 * a calendar year, an own date range, or all. Returns array( from, to, label, winter ).
 */
function tourbook_timeframe( $mode, $year = '', $from = '', $to = '' ) {
	$now = (int) wp_date( 'Y' );
	$mon = (int) wp_date( 'n' );
	switch ( $mode ) {
		case 'winter':
			$y = $mon >= 11 ? $now : $now - 1; // Jun–Oct: the last winter.
			return array( $y . '-11-01', ( $y + 1 ) . '-05-31', sprintf( 'winter %02d/%02d', $y % 100, ( $y + 1 ) % 100 ), true );
		case 'summer':
			$y = $mon >= 6 ? $now : $now - 1;
			return array( $y . '-06-01', $y . '-10-31', 'summer ' . $y, false );
		case 'year':
			$y = preg_match( '/^\d{4}$/', (string) $year ) ? (int) $year : $now;
			return array( $y . '-01-01', $y . '-12-31', (string) $y, true );
		case 'range':
			$f = tourbook_ymd( $from );
			$t = tourbook_ymd( $to );
			if ( $f && $t && $f > $t ) {
				list( $f, $t ) = array( $t, $f );
			}
			return array( $f, $t, '', true );
	}
	return array( '', '', 'all tours', true );
}

/** Resolve year="current" / "all" / 2026. */
function tourbook_year_arg( $year ) {
	$year = strtolower( trim( (string) $year ) );
	if ( '' === $year || 'all' === $year ) {
		return '';
	}
	if ( 'current' === $year ) {
		return wp_date( 'Y' );
	}
	return preg_match( '/^\d{4}$/', $year ) ? $year : '';
}

/** Swiss number format: 1’730. */
/** "1 summit", "3 summits", "1 ascent"…: number and the right singular or plural. */
function tourbook_count( $n, $what ) {
	$n     = (int) $n;
	$words = array(
		/* translators: %s: number */
		'summit' => _n( '%s summit', '%s summits', $n, 'tourbook' ),
		/* translators: %s: number */
		'ascent' => _n( '%s ascent', '%s ascents', $n, 'tourbook' ),
		/* translators: %s: number */
		'tour'   => _n( '%s tour', '%s tours', $n, 'tourbook' ),
	);
	return sprintf( isset( $words[ $what ] ) ? $words[ $what ] : '%s', tourbook_num( $n ) );
}

function tourbook_num( $n, $dec = 0 ) {
	return number_format_i18n( (float) $n, $dec );
}

/** Kilometres: one decimal unless whole. */
function tourbook_km( $km ) {
	$km = (float) $km;
	return tourbook_num( $km, abs( $km - round( $km ) ) < 0.05 ? 0 : 1 );
}

/** Date format of the whole tour book (PHP date format, set in Tour book → Tour pages). */
function tourbook_date_format() {
	$f = (string) tourbook_design( 'date_fmt' );
	return '' !== $f ? $f : 'j M Y';
}

/** Date from a timestamp, in the one date format of the tour book (English month names, also in a German admin). */
function tourbook_date_ts( $ts ) {
	return $ts ? gmdate( tourbook_date_format(), (int) $ts ) : '';
}

/** Date like "5 Dec 2026". */
function tourbook_date( $ymd ) {
	return tourbook_date_ts( strtotime( $ymd . ' 12:00:00' ) );
}

/** Name of the main peak of a tour (first assigned peak term, else title). */
function tourbook_peak_name( $t ) {
	return ! empty( $t['peaks'] ) ? $t['peaks'][0]->name : $t['title'];
}

/** Lower case that also works without mbstring. */
function tourbook_lc( $s ) {
	return function_exists( 'mb_strtolower' ) ? mb_strtolower( (string) $s, 'UTF-8' ) : strtolower( (string) $s );
}
