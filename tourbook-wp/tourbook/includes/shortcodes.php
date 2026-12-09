<?php
/**
 * Shortcodes: [tourbook_tours], [tourbook_stats], [tourbook_peaks], [tourbook_highlights], [tourbook_map].
 * Use them in a Shortcode block on any page.
 */

defined( 'ABSPATH' ) || exit;

add_shortcode( 'tourbook_tours', 'tourbook_sc_tours' );
add_shortcode( 'tourbook_stats', 'tourbook_sc_stats' );
add_shortcode( 'tourbook_peaks', 'tourbook_sc_peaks' );
add_shortcode( 'tourbook_highlights', 'tourbook_sc_highlights' );
add_shortcode( 'tourbook_map', 'tourbook_sc_map' );
add_shortcode( 'tourbook_season', 'tourbook_sc_season' );
add_shortcode( 'tourbook_featured', 'tourbook_sc_featured' );
add_shortcode( 'tourbook_register', 'tourbook_sc_register' );
add_shortcode( 'tourbook_teaser', 'tourbook_sc_teaser' );

/** [tourbook_teaser heading="tour book" text="" link="https://…/tour-book/" link_text="open the tour book"] */
function tourbook_sc_teaser( $atts ) {
	$a = shortcode_atts( array( 'heading' => 'tour book', 'text' => '', 'id' => 0, 'activity' => '', 'label' => '', 'link' => '', 'link_text' => 'open the tour book', 'photo' => 'yes' ), $atts, 'tourbook_teaser' );
	tourbook_enqueue();
	return tourbook_teaser_html(
		array(
			'heading'   => sanitize_text_field( $a['heading'] ),
			'text'      => sanitize_text_field( $a['text'] ),
			'tour'      => (int) $a['id'],
			'activity'  => sanitize_text_field( $a['activity'] ),
			'label'     => sanitize_text_field( $a['label'] ),
			'url'       => $a['link'] ? esc_url_raw( $a['link'] ) : tourbook_overview_url(),
			'link_text' => sanitize_text_field( $a['link_text'] ),
			'photo'     => 'no' !== $a['photo'],
		)
	);
}

/** [tourbook_season mode="winter|summer|year|range|all" year="2026" from="2025-11-01" to="2026-05-31" label="" whole="nolio|manual|none" whole_days="" whole_vert=""] */
function tourbook_sc_season( $atts ) {
	$a = shortcode_atts( array( 'mode' => 'winter', 'year' => '', 'from' => '', 'to' => '', 'label' => '', 'activity' => '', 'whole' => 'nolio', 'whole_days' => '', 'whole_vert' => '', 'whole_text' => '' ), $atts, 'tourbook_season' );
	tourbook_enqueue();
	$a['whole'] = in_array( $a['whole'], array( 'nolio', 'manual' ), true ) ? $a['whole'] : '';
	return tourbook_season_html( array_map( function ( $v ) { return is_string( $v ) ? sanitize_text_field( $v ) : $v; }, $a ) );
}

/** [tourbook_featured id="123" activity="ski" label=""] – latest tour when no id. */
function tourbook_sc_featured( $atts ) {
	$a = shortcode_atts( array( 'id' => 0, 'activity' => '', 'label' => '', 'intro' => 'yes', 'link' => '', 'link_text' => '' ), $atts, 'tourbook_featured' );
	tourbook_enqueue();
	return tourbook_feature_html( (int) $a['id'], sanitize_text_field( $a['activity'] ), sanitize_text_field( $a['label'] ), 'no' !== $a['intro'], esc_url_raw( $a['link'] ), sanitize_text_field( $a['link_text'] ) );
}

/** [tourbook_register limit="6" search="yes"] */
function tourbook_sc_register( $atts ) {
	$a = shortcode_atts( array( 'limit' => 6, 'search' => 'yes', 'title' => '' ), $atts, 'tourbook_register' );
	tourbook_enqueue();
	return tourbook_register_html( (int) $a['limit'], 'no' !== $a['search'], sanitize_text_field( $a['title'] ) );
}

/**
 * Tour index map: one swisstopo map with a dot for every published tour at its high point
 * (never the start), blue for winter tours, rust for summer. Tap a dot for the tour.
 * [tourbook_map activity="ski" year="2026" height="460"]
 */
function tourbook_sc_map( $atts ) {
	$a = shortcode_atts(
		array(
			'activity' => '',
			'year'     => '',
			'height'   => 460,
		),
		$atts,
		'tourbook_map'
	);
	tourbook_enqueue( true );
	$pins = array();
	foreach ( tourbook_tours( array( 'activity' => sanitize_text_field( $a['activity'] ), 'year' => tourbook_year_arg( $a['year'] ) ) ) as $t ) {
		$pos   = null;
		$track = tourbook_track( $t['id'] );
		if ( $track && ! empty( $track['private'] ) ) {
			continue; // Route too short to show without giving away the start.
		}
		if ( $track && ! empty( $track['top'] ) ) {
			$pos = $track['top'];
		} else {
			foreach ( $t['peaks'] as $term ) {
				$la = (float) get_term_meta( $term->term_id, '_tb_lat', true );
				$lo = (float) get_term_meta( $term->term_id, '_tb_lon', true );
				if ( $la || $lo ) {
					$pos = array( round( $la, 4 ), round( $lo, 4 ) );
					break;
				}
			}
		}
		if ( ! $pos ) {
			continue;
		}
		$thumb  = (int) get_post_thumbnail_id( $t['id'] );
		$img    = $thumb && tourbook_image_safe( $thumb, $t['id'] ) ? esc_url_raw( (string) get_the_post_thumbnail_url( $t['id'], 'medium_large' ) ) : '';
		$pins[] = array(
			'p' => $pos,
			'w' => tourbook_is_winter( $t['activity'] ) ? 1 : 0,
			't' => $t['title'],
			'u' => esc_url_raw( $t['url'] ),
			'd' => gmdate( 'd.m.y', strtotime( $t['date'] ) ),
			'k' => tourbook_label( $t ),
			'i' => $img ? $img : '',
		);
	}
	$hgt = max( 200, min( 1200, (int) $a['height'] ) );
	if ( ! $pins ) {
		return '<p class="tb-empty">' . esc_html__( 'No tours with a GPS track published yet.', 'tourbook' ) . '</p>';
	}
	$kinds = array_unique( array_column( $pins, 'w' ) );
	$leg   = '';
	if ( in_array( 1, $kinds, true ) ) {
		$leg .= '<span class="tb-winter"><i></i>' . esc_html__( 'Winter', 'tourbook' ) . '</span>';
	}
	if ( in_array( 0, $kinds, true ) ) {
		$leg .= '<span class="tb-summer"><i></i>' . esc_html__( 'Summer', 'tourbook' ) . '</span>';
	}
	return '<figure class="tb-index"><div class="tb-imap" style="height:' . $hgt . 'px" data-pins="' . esc_attr( wp_json_encode( $pins ) ) . '" role="img" aria-label="' . esc_attr__( 'Map of all tours', 'tourbook' ) . '"></div>'
		. '<figcaption class="tb-ileg">' . $leg . '<span class="tb-icount">' . esc_html( sprintf( _n( '%s tour', '%s tours', count( $pins ), 'tourbook' ), count( $pins ) ) ) . '</span></figcaption></figure>';
}

function tourbook_sc_tours( $atts ) {
	$a     = shortcode_atts(
		array(
			'activity' => '',
			'year'     => '',
			'limit'    => -1,
			'filters'  => 'yes',
		),
		$atts,
		'tourbook_tours'
	);
	tourbook_enqueue();
	$tours = tourbook_tours(
		array(
			'activity' => sanitize_text_field( $a['activity'] ),
			'year'     => tourbook_year_arg( $a['year'] ),
			'limit'    => (int) $a['limit'],
		)
	);
	if ( ! $tours ) {
		return '<p class="tb-empty">' . esc_html__( 'No tours published yet.', 'tourbook' ) . '</p>';
	}
	$h = '<div class="tb-tours">';
	if ( 'no' !== $a['filters'] && count( $tours ) > 1 ) {
		$acts  = array_values( array_unique( array_column( $tours, 'activity' ) ) );
		$years = array_values( array_unique( array_map( function ( $t ) { return substr( $t['date'], 0, 4 ); }, $tours ) ) );
		$h    .= '<div class="tb-filters" role="group" aria-label="' . esc_attr__( 'Filter tours', 'tourbook' ) . '">';
		if ( count( $acts ) > 1 ) {
			$h .= '<button type="button" class="tb-pill is-on" data-f="activity" data-v="" aria-pressed="true">' . esc_html__( 'All', 'tourbook' ) . '</button>';
			foreach ( array_keys( tourbook_activities() ) as $k ) {
				if ( in_array( $k, $acts, true ) ) {
					$h .= '<button type="button" class="tb-pill" data-f="activity" data-v="' . esc_attr( $k ) . '" aria-pressed="false">' . esc_html( tourbook_activity_plural( $k ) ) . '</button>';
				}
			}
		}
		if ( count( $years ) > 1 ) {
			$h .= '<select class="tb-pill tb-year" data-f="year" aria-label="' . esc_attr__( 'Year', 'tourbook' ) . '"><option value="">' . esc_html__( 'All years', 'tourbook' ) . '</option>';
			foreach ( $years as $y ) {
				$h .= '<option value="' . esc_attr( $y ) . '">' . esc_html( $y ) . '</option>';
			}
			$h .= '</select>';
		}
		$h .= '</div>';
	}
	$h .= '<div class="tb-grid">';
	foreach ( $tours as $t ) {
		$h .= tourbook_card( $t );
	}
	$h .= '</div><p class="tb-empty tb-nomatch" hidden>' . esc_html__( 'No tours match this filter yet.', 'tourbook' ) . ' <button type="button" class="tb-reset">' . esc_html__( 'Show all tours', 'tourbook' ) . '</button></p></div>';
	return $h;
}

/** Totals for a list of tours. */
function tourbook_totals( $tours ) {
	$vert   = 0;
	$km     = 0;
	$high   = 0;
	$summit = array();
	foreach ( $tours as $t ) {
		$vert += $t['vert'];
		$km   += $t['distance'];
		if ( ! $t['turned'] ) {
			$high = max( $high, $t['high'] );
		}
		foreach ( $t['peaks'] as $p ) {
			$summit[ $p->term_id ] = 1;
		}
	}
	return array(
		'tours'   => count( $tours ),
		'vert'    => $vert,
		'km'      => $km,
		'high'    => $high,
		'summits' => count( $summit ),
	);
}

function tourbook_sc_stats( $atts ) {
	$a = shortcode_atts( array( 'year' => '' ), $atts, 'tourbook_stats' );
	tourbook_enqueue();
	$s = tourbook_totals( tourbook_tours( array( 'year' => tourbook_year_arg( $a['year'] ) ) ) );
	if ( ! $s['tours'] ) {
		return '';
	}
	$stats = array(
		array( tourbook_num( $s['tours'] ), _n( 'tour', 'tours', $s['tours'], 'tourbook' ) ),
		array( tourbook_num( $s['vert'] ) . ' m', __( 'vertical', 'tourbook' ) ),
		array( tourbook_num( $s['summits'] ), _n( 'summit', 'summits', $s['summits'], 'tourbook' ) ),
	);
	if ( $s['high'] ) {
		$stats[] = array( tourbook_num( $s['high'] ) . ' m', __( 'highest', 'tourbook' ) );
	} else {
		$stats[] = array( tourbook_km( $s['km'] ) . ' km', __( 'distance', 'tourbook' ) );
	}
	return tourbook_stat_strip( $stats );
}

/** Peak register rows. */
function tourbook_peak_rows() {
	$terms = get_terms(
		array(
			'taxonomy'   => 'tour_peak',
			'hide_empty' => false,
		)
	);
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	$by = array();
	foreach ( tourbook_tours() as $t ) {
		foreach ( $t['peaks'] as $p ) {
			$by[ $p->term_id ][] = $t;
		}
	}
	$rows = array();
	foreach ( $terms as $term ) {
		$tours  = isset( $by[ $term->term_id ] ) ? $by[ $term->term_id ] : array();
		$up     = $tours; // Peak terms are summits reached, also on a day that turned back from a bigger goal.
		$extra  = (int) get_term_meta( $term->term_id, '_tb_extra', true );
		$count  = count( $up ) + $extra;
		if ( ! $count ) {
			continue;
		}
		$height = (int) get_term_meta( $term->term_id, '_tb_height', true );
		if ( ! $height ) {
			foreach ( $up as $t ) {
				if ( ! $t['turned'] && 1 === count( $t['peaks'] ) ) {
					$height = max( $height, $t['high'] );
				}
			}
		}
		$region = get_term_meta( $term->term_id, '_tb_region', true );
		if ( ! $region && $up ) {
			$region = $up[0]['region'];
		}
		$last   = $up ? $up[0]['date'] : (string) get_term_meta( $term->term_id, '_tb_last', true );
		$rows[] = array(
			'name'   => $term->name,
			'height' => $height,
			'region' => $region,
			'count'  => $count,
			'last'   => $last,
			'url'    => $up ? $up[0]['url'] : '',
			'winter' => $up ? tourbook_is_winter( $up[0]['activity'] ) : '',
		);
	}
	usort(
		$rows,
		function ( $a, $b ) {
			return $b['height'] - $a['height'];
		}
	);
	return $rows;
}

function tourbook_sc_peaks() {
	tourbook_enqueue();
	$rows = tourbook_peak_rows();
	if ( ! $rows ) {
		return '<p class="tb-empty">' . esc_html__( 'No summits in the register yet.', 'tourbook' ) . '</p>';
	}
	$sum = array_sum( array_column( $rows, 'count' ) );
	$h   = '<div class="tb-peaks"><p class="tb-lead">' . esc_html(
		sprintf(
			/* translators: 1: number of peaks, 2: number of ascents */
			__( '%1$s summits, %2$s ascents. Linked names have a tour report.', 'tourbook' ),
			tourbook_num( count( $rows ) ),
			tourbook_num( $sum )
		)
	) . '</p>';
	$h  .= '<div class="tb-filters"><label>' . esc_html__( 'Sort', 'tourbook' ) . ' <select class="tb-pill tb-sort"><option value="height">' . esc_html__( 'Highest first', 'tourbook' ) . '</option><option value="last">' . esc_html__( 'Most recent', 'tourbook' ) . '</option><option value="count">' . esc_html__( 'Most ascents', 'tourbook' ) . '</option><option value="name">' . esc_html__( 'A–Z', 'tourbook' ) . '</option></select></label></div>';
	$h  .= '<table class="tb-table"><thead><tr><th>' . esc_html__( 'Peak', 'tourbook' ) . '</th><th class="tb-n">' . esc_html__( 'Height', 'tourbook' ) . '</th><th class="tb-hide-s">' . esc_html__( 'Region', 'tourbook' ) . '</th><th class="tb-n">' . esc_html__( 'Ascents', 'tourbook' ) . '</th><th class="tb-n">' . esc_html__( 'Last', 'tourbook' ) . '</th></tr></thead><tbody>';
	foreach ( $rows as $r ) {
		$name = $r['url'] ? '<a href="' . esc_url( $r['url'] ) . '">' . esc_html( $r['name'] ) . '</a>' : esc_html( $r['name'] );
		$h   .= '<tr data-height="' . esc_attr( $r['height'] ) . '" data-last="' . esc_attr( $r['last'] ) . '" data-count="' . esc_attr( $r['count'] ) . '" data-name="' . esc_attr( remove_accents( strtolower( $r['name'] ) ) ) . '">';
		$h   .= '<td>' . $name . '</td><td class="tb-n">' . ( $r['height'] ? esc_html( tourbook_num( $r['height'] ) ) . ' m' : '–' ) . '</td><td class="tb-hide-s">' . esc_html( $r['region'] ) . '</td><td class="tb-n">' . esc_html( $r['count'] ) . '</td><td class="tb-n">' . ( $r['last'] ? esc_html( wp_date( 'M Y', strtotime( $r['last'] . ' 12:00' ) ) ) : '–' ) . '</td></tr>';
	}
	return $h . '</tbody></table></div>';
}

function tourbook_sc_highlights( $atts ) {
	$a     = shortcode_atts( array( 'year' => 'current' ), $atts, 'tourbook_highlights' );
	$year  = tourbook_year_arg( $a['year'] );
	$tours = tourbook_tours( array( 'year' => $year ) );
	if ( ! $tours && $year && 'current' === $a['year'] ) {
		// Early in the year: fall back to last year.
		$year  = (string) ( (int) $year - 1 );
		$tours = tourbook_tours( array( 'year' => $year ) );
	}
	tourbook_enqueue();
	if ( ! $tours ) {
		return '<p class="tb-empty">' . esc_html__( 'No tours published yet.', 'tourbook' ) . '</p>';
	}
	$s     = tourbook_totals( $tours );
	$count = array();
	foreach ( $tours as $t ) {
		$count[ $t['activity'] ] = isset( $count[ $t['activity'] ] ) ? $count[ $t['activity'] ] + 1 : 1;
	}
	$parts = array();
	foreach ( $count as $k => $n ) {
		$parts[] = $n . ' ' . ( 1 === $n ? tourbook_activities()[ $k ] : tourbook_activity_plural( $k ) );
	}
	$h  = '<div class="tb-hl">';
	$h .= '<h2 class="tb-h">' . esc_html( $year ? sprintf( /* translators: year */ __( 'Season %s', 'tourbook' ), $year ) : __( 'All seasons', 'tourbook' ) ) . '</h2>';
	$h .= '<p class="tb-lead">' . esc_html( strtolower( implode( ', ', $parts ) ) ) . ' · ' . esc_html( tourbook_num( $s['vert'] ) ) . ' m ' . esc_html__( 'climbed', 'tourbook' ) . ' · ' . esc_html( tourbook_km( $s['km'] ) ) . ' km</p>';

	$pick = function ( $field, $skip_turned ) use ( $tours ) {
		$best = null;
		foreach ( $tours as $t ) {
			if ( ( $skip_turned && $t['turned'] ) || ! $t[ $field ] ) {
				continue;
			}
			if ( ! $best || $t[ $field ] > $best[ $field ] ) {
				$best = $t;
			}
		}
		return $best;
	};
	$top  = array();
	$seen = array();
	foreach ( array(
		array( __( 'Highest', 'tourbook' ), $pick( 'high', true ) ),
		array( __( 'Most vertical', 'tourbook' ), $pick( 'vert', false ) ),
		array( __( 'Longest', 'tourbook' ), $pick( 'distance', false ) ),
	) as $c ) {
		if ( $c[1] && empty( $seen[ $c[1]['id'] ] ) ) {
			$top[]                 = $c;
			$seen[ $c[1]['id'] ]   = 1;
		}
	}
	foreach ( $tours as $t ) {
		if ( $t['featured'] && empty( $seen[ $t['id'] ] ) ) {
			$top[]           = array( __( 'Favourite', 'tourbook' ), $t );
			$seen[ $t['id'] ] = 1;
		}
	}
	if ( $top ) {
		$h .= '<div class="tb-grid tb-grid-3">';
		foreach ( $top as $c ) {
			$h .= tourbook_card( $c[1], $c[0] );
		}
		$h .= '</div>';
	}

	if ( $year ) {
		$mo = array_fill( 1, 12, array( 0, 0 ) );
		foreach ( $tours as $t ) {
			$m                           = (int) substr( $t['date'], 5, 2 );
			$mo[ $m ][ tourbook_is_winter( $t['activity'] ) ? 0 : 1 ] += $t['vert'];
		}
		$max = 1;
		foreach ( $mo as $v ) {
			$max = max( $max, $v[0] + $v[1] );
		}
		$h .= '<h2 class="tb-h">' . esc_html__( 'Vertical by month', 'tourbook' ) . '</h2><div class="tb-bars">';
		foreach ( $mo as $m => $v ) {
			$label = wp_date( 'M', mktime( 12, 0, 0, $m, 15, (int) $year ) );
			$h    .= '<div class="tb-bar"><span>' . esc_html( $label ) . '</span><span class="tb-track"><i class="tb-w" style="width:' . esc_attr( round( $v[0] / $max * 100, 2 ) ) . '%"></i><i class="tb-s" style="width:' . esc_attr( round( $v[1] / $max * 100, 2 ) ) . '%"></i></span><span>' . esc_html( $v[0] + $v[1] ? tourbook_num( $v[0] + $v[1] ) . ' m' : '' ) . '</span></div>';
		}
		$h .= '</div><p class="tb-legend"><span><i class="tb-w"></i>' . esc_html__( 'Winter', 'tourbook' ) . '</span><span><i class="tb-s"></i>' . esc_html__( 'Summer', 'tourbook' ) . '</span></p>';
	}
	return $h . '</div>';
}
