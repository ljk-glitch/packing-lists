<?php
/**
 * Whole-season totals from Nolio (every logged session, also short training laps), for the
 * "Season in numbers" widget. Only totals are kept and shown: number of days or sessions, vertical
 * metres and kilometres. No names, dates, places or anything else of a workout is stored or output.
 *
 * Token: a read-only Nolio key (real:read). Put it in wp-config.php as
 * define( 'TOURBOOK_NOLIO_TOKEN', '…' ); or in Tour book → Settings.
 * Totals are read in the background (WP-cron), cached and refreshed once a day; a page view never
 * waits for Nolio.
 */

defined( 'ABSPATH' ) || exit;

define( 'TOURBOOK_NOLIO_API', 'https://www.nolio.io/api/v2/' );

/** Sport groups: ski mountaineering and trail running (Nolio sport ids, editable in the settings). */
function tourbook_nolio_settings() {
	$s = wp_parse_args(
		(array) get_option( 'tourbook_nolio', array() ),
		array(
			'token' => '',
			'ski'   => 'spt_FtGBUhCPwm4igvW',
			'run'   => 'spt_YprHS7jgV5vdsz0',
		)
	);
	if ( tourbook_nolio_token_from_config() ) {
		$s['token'] = (string) TOURBOOK_NOLIO_TOKEN;
	}
	return $s;
}

function tourbook_nolio_token_from_config() {
	return defined( 'TOURBOOK_NOLIO_TOKEN' ) && is_string( TOURBOOK_NOLIO_TOKEN ) && '' !== TOURBOOK_NOLIO_TOKEN;
}

/** Clean list of sport ids from "spt_a, spt_b". */
function tourbook_nolio_sports( $list ) {
	$out = array();
	foreach ( preg_split( '/[\s,;]+/', (string) $list ) as $id ) {
		if ( preg_match( '/^spt_[A-Za-z0-9]{4,40}$/', $id ) ) {
			$out[] = $id;
		}
	}
	return array_values( array_unique( $out ) );
}

function tourbook_nolio_key( $from, $to, $group ) {
	return md5( $from . '|' . $to . '|' . $group );
}

/**
 * Cached totals for a timeframe and a sport group ('ski' or 'run'), or null while they are read.
 * Returns array( n, days, vert, km, at ) or array( error ).
 */
function tourbook_nolio_totals( $from, $to, $group ) {
	$s = tourbook_nolio_settings();
	if ( ! $s['token'] || ! in_array( $group, array( 'ski', 'run' ), true ) ) {
		return null;
	}
	$key   = tourbook_nolio_key( $from, $to, $group );
	$cache = (array) get_option( 'tourbook_nolio_cache', array() );
	$row   = isset( $cache[ $key ] ) ? $cache[ $key ] : null;
	$now   = time();
	if ( ! $row && count( $cache ) >= 12 ) {
		return null; // At most 12 timeframes are kept; old ones drop out in the daily clean-up.
	}
	if ( ! $row || empty( $row['used'] ) || $now - $row['used'] > HOUR_IN_SECONDS ) {
		// Remember that this timeframe is shown, so the daily refresh keeps it up to date.
		$cache[ $key ] = array_merge(
			(array) $row,
			array(
				'from'  => $from,
				'to'    => $to,
				'group' => $group,
				'used'  => $now,
			)
		);
		update_option( 'tourbook_nolio_cache', $cache, false );
	}
	if ( ! $row || ! isset( $row['at'] ) || $now - $row['at'] > DAY_IN_SECONDS ) {
		if ( ! wp_next_scheduled( 'tourbook_nolio_refresh', array( $key ) ) ) {
			wp_schedule_single_event( $now + 5, 'tourbook_nolio_refresh', array( $key ) );
		}
	}
	return $row && isset( $row['at'] ) ? $row : null;
}

/** Read one cached entry again from Nolio. */
add_action(
	'tourbook_nolio_refresh',
	function ( $key = '' ) {
		$cache = (array) get_option( 'tourbook_nolio_cache', array() );
		if ( ! isset( $cache[ $key ] ) ) {
			return;
		}
		$c = $cache[ $key ];
		// One refresh at a time (cron can start several in parallel).
		if ( get_transient( 'tourbook_nolio_lock' ) ) {
			wp_schedule_single_event( time() + 60, 'tourbook_nolio_refresh', array( $key ) );
			return;
		}
		set_transient( 'tourbook_nolio_lock', 1, 2 * MINUTE_IN_SECONDS );
		$sum = tourbook_nolio_fetch( $c['from'], $c['to'], $c['group'], isset( $c['resume'] ) ? $c['resume'] : null );
		delete_transient( 'tourbook_nolio_lock' );
		if ( ! empty( $sum['partial'] ) ) {
			// Time budget used up: keep the running totals and go on in a minute.
			$cache = (array) get_option( 'tourbook_nolio_cache', array() );
			if ( isset( $cache[ $key ] ) ) {
				$cache[ $key ]['resume'] = $sum['partial'];
				update_option( 'tourbook_nolio_cache', $cache, false );
				wp_schedule_single_event( time() + 60, 'tourbook_nolio_refresh', array( $key ) );
			}
			return;
		}
		// Read again: other entries may have changed meanwhile.
		$cache = (array) get_option( 'tourbook_nolio_cache', array() );
		if ( ! isset( $cache[ $key ] ) ) {
			return;
		}
		unset( $cache[ $key ]['resume'] );
		if ( ! empty( $sum['error'] ) && isset( $cache[ $key ]['n'] ) ) {
			// Keep the last good numbers, try again tomorrow.
			$cache[ $key ]['at']    = time() - DAY_IN_SECONDS + 6 * HOUR_IN_SECONDS;
			$cache[ $key ]['error'] = $sum['error'];
		} else {
			unset( $cache[ $key ]['resume'] );
			$cache[ $key ] = array_merge( $cache[ $key ], $sum, array( 'at' => time() ) );
		}
		update_option( 'tourbook_nolio_cache', $cache, false );
		update_option( 'tourbook_nolio_last', array( 'time' => time(), 'error' => ! empty( $sum['error'] ) ? $sum['error'] : '' ), false );
	}
);

/** Daily: refresh what was shown in the last 30 days, forget the rest. */
add_action(
	'tourbook_nolio_daily',
	function () {
		$cache = (array) get_option( 'tourbook_nolio_cache', array() );
		foreach ( $cache as $k => $c ) {
			if ( empty( $c['used'] ) || time() - $c['used'] > 30 * DAY_IN_SECONDS ) {
				unset( $cache[ $k ] );
			}
		}
		update_option( 'tourbook_nolio_cache', $cache, false );
		$i = 0;
		foreach ( array_keys( $cache ) as $k ) {
			wp_schedule_single_event( time() + 10 + 30 * $i++, 'tourbook_nolio_refresh', array( $k ) );
		}
	}
);

add_action(
	'init',
	function () {
		$s    = tourbook_nolio_settings();
		$next = wp_next_scheduled( 'tourbook_nolio_daily' );
		if ( $s['token'] && ! $next ) {
			wp_schedule_event( time() + 600, 'daily', 'tourbook_nolio_daily' );
		} elseif ( ! $s['token'] && $next ) {
			wp_clear_scheduled_hook( 'tourbook_nolio_daily' );
		}
	}
);

/** One GET to the Nolio API. Returns decoded JSON or array( 'error' => … ). */
function tourbook_nolio_get( $path, $args ) {
	$s = tourbook_nolio_settings();
	$r = wp_safe_remote_get(
		add_query_arg( array_map( 'rawurlencode', $args ), TOURBOOK_NOLIO_API . $path ),
		array(
			'timeout'             => 10,
			'redirection'         => 0,
			'sslverify'           => true,
			'limit_response_size' => 2 * MB_IN_BYTES,
			'headers'             => array(
				'Authorization' => 'Bearer ' . $s['token'],
				'Accept'        => 'application/json',
			),
		)
	);
	if ( is_wp_error( $r ) ) {
		return array( 'error' => __( 'Could not reach Nolio.', 'tourbook' ) );
	}
	$code = (int) wp_remote_retrieve_response_code( $r );
	if ( 401 === $code || 403 === $code ) {
		return array( 'error' => __( 'Nolio key not accepted (it needs real:read).', 'tourbook' ) );
	}
	if ( 429 === $code ) {
		return array( 'error' => __( 'Nolio asked to wait (rate limit). Trying again later.', 'tourbook' ) );
	}
	$j = json_decode( (string) wp_remote_retrieve_body( $r ), true, 32 );
	if ( 200 !== $code || ! is_array( $j ) ) {
		/* translators: %d: HTTP status */
		return array( 'error' => sprintf( __( 'Nolio answered with error %d.', 'tourbook' ), $code ) );
	}
	return $j;
}

/**
 * Sum the realized trainings of a sport group in a timeframe. Only the totals leave this function.
 * Works in steps of at most 25 seconds: if time runs out it returns array( 'partial' => state ) and
 * the next run goes on from there.
 */
function tourbook_nolio_fetch( $from, $to, $group, $state = null ) {
	$s      = tourbook_nolio_settings();
	$sports = tourbook_nolio_sports( 'ski' === $group ? $s['ski'] : $s['run'] );
	if ( ! $sports ) {
		return array( 'error' => __( 'No Nolio sport set for this line.', 'tourbook' ) );
	}
	// Old partial sums cannot be deduplicated. Restart that bounded interval once.
	$st = is_array( $state ) && isset( $state['seen'] ) ? $state : array();
	$st = wp_parse_args(
		$st,
		array(
			'i'     => 0,
			'after' => '',
			'pages' => 0,
			'seen'  => array(),
			'n'     => 0,
			'vert'  => 0,
			'km'    => 0,
			'days'  => array(),
		)
	);
	$start = microtime( true );
	while ( $st['i'] < count( $sports ) ) {
		if ( microtime( true ) - $start > 25 ) {
			return array( 'partial' => $st );
		}
		if ( $st['pages'] >= 30 ) {
			return array( 'error' => __( 'Incomplete Nolio totals. Page limit reached.', 'tourbook' ) );
		}
		$q = array(
			'sport'  => $sports[ $st['i'] ],
			'limit'  => 100,
			'fields' => 'id,date_start,elevation_gain,total_distance,distance',
		);
		if ( $from ) {
			$q['date_from'] = $from;
		}
		if ( $to ) {
			$q['date_to'] = $to;
		}
		if ( $st['after'] ) {
			$q['starting_after'] = $st['after'];
		}
		$j = tourbook_nolio_get( 'real/trainings/', $q );
		if ( isset( $j['error'] ) ) {
			return $j;
		}
		++$st['pages'];
		$rows = isset( $j['data'] ) ? $j['data'] : null;
		$incomplete = array( 'error' => __( 'Incomplete Nolio totals. Check the training pages before retrying.', 'tourbook' ) );
		if ( ! is_array( $rows ) || ( ! $rows && ! empty( $j['has_more'] ) ) ) {
			return $incomplete;
		}
		$previous = $st['after'];
		foreach ( $rows as $w ) {
			if ( ! is_array( $w ) || ! isset( $w['id'] ) || ! is_string( $w['id'] ) || ! preg_match( '/^[A-Za-z0-9_-]{1,80}$/', $w['id'] ) ) {
				return $incomplete;
			}
			$st['after'] = $w['id'];
			// Persist only a digest for duplicate detection across resumed batches.
			$key = hash( 'sha256', $w['id'] );
			if ( isset( $st['seen'][ $key ] ) ) {
				continue;
			}
			$st['seen'][ $key ] = true;
			++$st['n'];
			if ( isset( $w['date_start'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $w['date_start'] ) ) {
				$st['days'][ $w['date_start'] ] = 1;
			}
			$g = isset( $w['elevation_gain']['value'] ) ? (float) $w['elevation_gain']['value'] : 0;
			if ( $g > 0 && $g < 20000 ) {
				$st['vert'] += $g;
			}
			$d = isset( $w['total_distance']['value'] ) ? (float) $w['total_distance']['value'] : ( isset( $w['distance']['value'] ) ? (float) $w['distance']['value'] : 0 );
			if ( $d > 0 && $d < 1000 ) {
				$st['km'] += $d;
			}
		}
		if ( ! empty( $j['has_more'] ) && $st['after'] === $previous ) {
			return $incomplete;
		}
		if ( empty( $j['has_more'] ) || ! $rows ) {
			++$st['i'];
			$st['after'] = '';
			$st['pages'] = 0;
		}
	}
	return array(
		'n'     => (int) $st['n'],
		'days'  => count( $st['days'] ),
		'vert'  => (int) round( $st['vert'] ),
		'km'    => round( $st['km'], 1 ),
		'error' => '',
	);
}

/** Settings check: one tiny request. */
function tourbook_nolio_test() {
	$j = tourbook_nolio_get( 'real/trainings/', array( 'limit' => 1, 'fields' => 'id' ) );
	return isset( $j['error'] ) ? $j['error'] : '';
}

/** Forget all cached totals (after the key or the sports change). */
function tourbook_nolio_flush() {
	delete_option( 'tourbook_nolio_cache' );
	wp_unschedule_hook( 'tourbook_nolio_refresh' );
}
