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
		)
	);
}

/** Plural labels for filter buttons. */
function tourbook_activity_plural( $key ) {
	$p = array(
		'ski'      => __( 'Ski tours', 'tourbook' ),
		'run'      => __( 'Trail runs', 'tourbook' ),
		'fastpack' => __( 'Fastpacking', 'tourbook' ),
		'hike'     => __( 'Hikes', 'tourbook' ),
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
		'activity'   => array( 'label' => __( 'Activity', 'tourbook' ), 'type' => 'select' ),
		'subtitle'   => array( 'label' => __( 'Subtitle', 'tourbook' ), 'type' => 'text', 'help' => __( 'One line under the title, e.g. "First turns of the season above Maloja".', 'tourbook' ) ),
		'region'     => array( 'label' => __( 'Region', 'tourbook' ), 'type' => 'text', 'help' => __( 'SLF warning region, e.g. "Oberengadin".', 'tourbook' ) ),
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
		'gpx'        => array( 'label' => __( 'GPX track', 'tourbook' ), 'type' => 'int' ),
	);
}

/** Wordings for the badge of a tour that did not go as planned ('' is the default). */
function tourbook_badge_choices() {
	return array(
		''        => __( 'Turned back', 'tourbook' ),
		'short'   => __( 'Cut short', 'tourbook' ),
		'changed' => __( 'Changed plan', 'tourbook' ),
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
	$q    = new WP_Query(
		array(
			'post_type'              => 'tour',
			'post_status'            => 'publish',
			'has_password'           => false, // Password-protected tours never appear in lists, maps or totals.
			'posts_per_page'         => (int) $args['limit'],
			'meta_query'             => $meta, // phpcs:ignore WordPress.DB.SlowDBQuery
			'no_found_rows'          => true,
			'update_post_term_cache' => true,
		)
	);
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
function tourbook_num( $n, $dec = 0 ) {
	return number_format_i18n( (float) $n, $dec );
}

/** Kilometres: one decimal unless whole. */
function tourbook_km( $km ) {
	$km = (float) $km;
	return tourbook_num( $km, abs( $km - round( $km ) ) < 0.05 ? 0 : 1 );
}

/** Date in the site's date format. */
function tourbook_date( $ymd ) {
	$ts = strtotime( $ymd . ' 12:00:00' );
	// English like the rest of the tour book, also when the WordPress admin is in German.
	return $ts ? gmdate( 'j F Y', $ts ) : '';
}

/** Name of the main peak of a tour (first assigned peak term, else title). */
function tourbook_peak_name( $t ) {
	return ! empty( $t['peaks'] ) ? $t['peaks'][0]->name : $t['title'];
}
