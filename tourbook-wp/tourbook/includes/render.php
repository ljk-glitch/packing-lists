<?php
/**
 * Front end: assets, the tour page (stats, report, map, profile, facts) and shared bits (cards, profile SVG).
 */

defined( 'ABSPATH' ) || exit;

/** Register the plugin's files once, so Elementor widgets can ask for them by name. */
function tourbook_register_assets() {
	if ( wp_script_is( 'tourbook', 'registered' ) ) {
		return;
	}
	wp_register_style( 'tourbook-leaflet', TOURBOOK_URL . 'vendor/leaflet/leaflet.css', array(), '1.9.4' );
	wp_register_script( 'tourbook-leaflet', TOURBOOK_URL . 'vendor/leaflet/leaflet.js', array(), '1.9.4', array( 'in_footer' => true, 'strategy' => 'defer' ) );
	$min = ! ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) && file_exists( TOURBOOK_DIR . 'assets/tourbook.min.css' ) ? 'tourbook.min.css' : 'tourbook.css';
	wp_register_style( 'tourbook-tokens', TOURBOOK_URL . 'assets/tourbook-tokens.css', array(), TOURBOOK_VERSION );
	wp_register_style( 'tourbook', TOURBOOK_URL . 'assets/' . $min, array( 'tourbook-tokens' ), TOURBOOK_VERSION );
	wp_register_script( 'tourbook', TOURBOOK_URL . 'assets/tourbook.js', array(), TOURBOOK_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
}

/* The map style is only needed below the fold: load it without blocking the first paint (PageSpeed "render-blocking requests"). */
add_filter(
	'style_loader_tag',
	function ( $tag, $handle ) {
		if ( 'tourbook-leaflet' === $handle && false === strpos( $tag, 'onload=' ) ) {
			$tag = str_replace( "media='all'", "media='print' onload=\"this.media='all'\"", $tag ) . '<noscript>' . str_replace( array( "media='all'", ' id=' ), array( "media='all'", ' data-id=' ), $tag ) . '</noscript>';
		}
		return $tag;
	},
	10,
	2
);
add_action( 'wp_enqueue_scripts', 'tourbook_register_assets', 1 );
add_action( 'elementor/frontend/after_register_scripts', 'tourbook_register_assets' );

function tourbook_enqueue( $map = false ) {
	tourbook_register_assets();
	if ( $map ) {
		wp_enqueue_style( 'tourbook-leaflet' );
		wp_enqueue_script( 'tourbook-leaflet' );
	}
	wp_enqueue_style( 'tourbook' );
	wp_enqueue_script( 'tourbook' );
}

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( is_singular( 'tour' ) ) {
			tourbook_enqueue( (bool) tourbook_track( get_queried_object_id() ) );
		} elseif ( is_post_type_archive( 'tour' ) || is_tax( 'tour_peak' ) ) {
			tourbook_enqueue();
		}
	}
);

/*
 * Elementor copies the rendered page into post_content every time a built page is saved in its editor. That would
 * replace the report written in the block editor (and show the page inside itself in the Tour report widget).
 * For tours, an Elementor save keeps the existing content.
 */
add_filter(
	'wp_insert_post_data',
	function ( $data, $postarr ) {
		if ( 'tour' === $data['post_type'] && ! empty( $postarr['ID'] ) && isset( $_REQUEST['action'] ) && 'elementor_ajax' === $_REQUEST['action'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			$old = get_post_field( 'post_content', (int) $postarr['ID'], 'raw' );
			if ( is_string( $old ) && $old !== $data['post_content'] ) {
				$data['post_content'] = wp_slash( $old );
			}
		}
		return $data;
	},
	10,
	2
);

/*
 * One-time repair (plugin 1.3.51): earlier versions let Elementor copy the rendered page (header, facts, ...) into
 * post_content, and the Tour report widget then drew that copy inside the next copy, so the content doubled with
 * every save and could grow to many megabytes. A real report is always block markup (tours open in the block
 * editor), so an Elementor-built tour whose content has no block comment is such a copy. Done in SQL, before any
 * tour is loaded: those tours get the empty block layout back and copied pages in their revisions are deleted
 * (older revisions with the real text stay).
 */
add_action(
	'init',
	function () {
		if ( get_option( 'tourbook_copied_pages_fixed_2' ) ) {
			return;
		}
		global $wpdb;
		$blk = '%' . $wpdb->esc_like( '<!-- wp:' ) . '%';
		$mk  = '%' . $wpdb->esc_like( 'elementor-widget-' ) . '%';
		// phpcs:disable WordPress.DB
		$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_elementor_edit_mode' AND m.meta_value = 'builder' SET p.post_content = %s WHERE p.post_type = 'tour' AND p.post_content <> '' AND p.post_content NOT LIKE %s", tourbook_template_markup(), $blk ) );
		$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->posts} SET post_content = %s WHERE post_type = 'tour' AND post_content LIKE %s", tourbook_template_markup(), $mk ) );
		$wpdb->query( $wpdb->prepare( "DELETE r FROM {$wpdb->posts} r INNER JOIN {$wpdb->posts} t ON t.ID = r.post_parent AND t.post_type = 'tour' INNER JOIN {$wpdb->postmeta} m ON m.post_id = t.ID AND m.meta_key = '_elementor_edit_mode' AND m.meta_value = 'builder' WHERE r.post_type = 'revision' AND r.post_content <> '' AND ( r.post_content NOT LIKE %s OR r.post_content LIKE %s )", $blk, $mk ) );
		// phpcs:enable WordPress.DB
		update_option( 'tourbook_copied_pages_fixed_2', 1, false );
	},
	1
);

/*
 * One-time (plugin 1.3.53): remove block locks ("lock" and "templateLock" attributes) from the saved content of
 * tours, so every paragraph, photo and gallery can be moved and deleted. Only tours that have such attributes are
 * touched, and only those attributes.
 */
add_action(
	'init',
	function () {
		if ( get_option( 'tourbook_unlocked_1' ) ) {
			return;
		}
		global $wpdb;
		$like = '%' . $wpdb->esc_like( '"lock":{' ) . '%';
		$tl   = '%' . $wpdb->esc_like( '"templateLock":' ) . '%';
		$ids  = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'tour' AND post_status <> 'trash' AND ( post_content LIKE %s OR post_content LIKE %s )", $like, $tl ) ); // phpcs:ignore WordPress.DB
		foreach ( (array) $ids as $id ) {
			$c = (string) $wpdb->get_var( $wpdb->prepare( "SELECT post_content FROM {$wpdb->posts} WHERE ID = %d", $id ) ); // phpcs:ignore WordPress.DB
			$n = preg_replace( '/,\s*"(?:lock":\{[^{}]*\}|templateLock":"[a-zA-Z]*"|templateLock":false)/', '', $c );
			$n = preg_replace( '/"(?:lock":\{[^{}]*\}|templateLock":"[a-zA-Z]*"|templateLock":false),?\s*/', '', (string) $n );
			if ( is_string( $n ) && $n !== $c ) {
				$wpdb->update( $wpdb->posts, array( 'post_content' => $n ), array( 'ID' => (int) $id ) ); // phpcs:ignore WordPress.DB
				clean_post_cache( (int) $id );
			}
		}
		update_option( 'tourbook_unlocked_1', 1, false );
	},
	2
);

/**
 * The report of a tour (what is written in the block editor) as HTML, with the native block renderer. Not
 * the_content: Elementor hooks into that and would draw the whole page again inside itself.
 */
function tourbook_report_html( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post || 'tour' !== $post->post_type || post_password_required( $post ) ) {
		return '';
	}
	$c = (string) $post->post_content;
	if ( ! has_blocks( $c ) || false !== strpos( $c, 'elementor-widget-' ) ) {
		return ''; // The report is block markup. Anything else is a page Elementor copied into the content: never draw it.
	}
	$c = do_blocks( $c );
	$c = wptexturize( $c );
	$c = shortcode_unautop( $c );
	$c = do_shortcode( $c );
	return wp_filter_content_tags( $c, 'the_content' );
}

/** Wrap the tour report with stats on top and route / conditions below. */
add_filter(
	'the_content',
	function ( $content ) {
		if ( ! is_singular( 'tour' ) || ! in_the_loop() || ! is_main_query() || get_the_ID() !== get_queried_object_id() ) {
			return $content;
		}
		if ( post_password_required( get_the_ID() ) ) {
			return $content; // WordPress shows the password form; nothing about the tour until then.
		}
		if ( tourbook_is_elementor_built( get_the_ID() ) ) {
			return $content; // The Elementor design places the tour parts itself (Tour book widgets).
		}
		$t = tourbook_tour( get_the_ID() );
		return tourbook_tour_head( $t ) . '<div class="tb-report">' . $content . '</div>' . tourbook_tour_foot( $t );
	},
	20
);

/** Short card summary on archives (when the theme prints excerpts). */
add_filter(
	'get_the_excerpt',
	function ( $excerpt, $post ) {
		if ( is_admin() || 'tour' !== get_post_type( $post ) || has_excerpt( $post ) ) {
			return $excerpt;
		}
		$t = tourbook_tour( $post );
		if ( post_password_required( $post ) ) {
			return $excerpt;
		}
		return esc_html( wp_strip_all_tags( tourbook_meta_line( $t ) ) ) . ( $t['subtitle'] ? '. ' . esc_html( $t['subtitle'] ) : '' );
	},
	20,
	2
);

function tourbook_label( $t ) {
	$a = tourbook_activities();
	return isset( $a[ $t['activity'] ] ) ? $a[ $t['activity'] ] : $t['activity'];
}

function tourbook_meta_line( $t, $with_region = true ) {
	$bits = array( esc_html( tourbook_date( $t['date'] ) ) );
	if ( $with_region && $t['region'] ) {
		$bits[] = esc_html( $t['region'] );
	}
	if ( $t['vert'] ) {
		$bits[] = '↑ ' . tourbook_num( $t['vert'] ) . ' m';
	}
	if ( $t['distance'] ) {
		$bits[] = tourbook_km( $t['distance'] ) . ' km';
	}
	return '<span>' . implode( '</span><span>', $bits ) . '</span>';
}

function tourbook_badges( $t ) {
	$h = '<span class="tb-tag tb-' . ( tourbook_is_winter( $t['activity'] ) ? 'winter' : 'summer' ) . '">' . esc_html( tourbook_label( $t ) ) . '</span>';
	if ( $t['turned'] ) {
		$kind  = isset( $t['badge'] ) ? (string) $t['badge'] : '';
		$own   = isset( $t['badge_text'] ) ? trim( (string) $t['badge_text'] ) : '';
		$names = tourbook_badge_choices();
		$first = ! empty( $t['peaks'] ) ? reset( $t['peaks'] ) : null;
		$peak  = $first ? ( is_object( $first ) ? $first->name : (string) $first ) : '';
		$after = trim( (string) tourbook_design( 'lbl_after' ) ); // e.g. "after reaching %s".
		if ( 'custom' === $kind && '' !== $own ) {
			$label = $own;
		} elseif ( 'changed' === $kind ) {
			$label = $names['changed'];
		} else {
			$label = 'short' === $kind ? $names['short'] : $names[''];
			if ( $peak && false !== strpos( $after, '%s' ) ) {
				$label .= ' ' . str_replace( '%s', $peak, $after );
			}
		}
		$h .= '<span class="tb-tag tb-turned">' . esc_html( $label ) . '</span>';
	}
	return $h;
}

/** Faint contour lines (SVG) behind the tour title; the shape varies per tour. */
function tourbook_contours( $seed ) {
	$s   = ( (int) $seed % 97 ) / 10;
	$out = '<svg class="tb-topo" viewBox="0 0 390 140" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">';
	for ( $i = 0; $i < 9; $i++ ) {
		$r   = 30 + $i * 22;
		$pts = array();
		for ( $a = 0; $a <= 360; $a += 15 ) {
			$t     = deg2rad( $a );
			$k     = 1 + 0.18 * sin( 3 * $t + $i * 0.5 + $s ) + 0.08 * cos( 5 * $t + $s );
			$pts[] = round( 195 + $r * 1.6 * $k * cos( $t ), 1 ) . ',' . round( 70 + $r * 0.55 * $k * sin( $t ), 1 );
		}
		$out .= '<polygon points="' . implode( ' ', $pts ) . '"/>';
	}
	return $out . '</svg>';
}

/** Tour title over contour lines: bold first part, light rest ("Pizzo Lucendro" / "+ Couloirs"). */
function tourbook_title_html( $t ) {
	$title = (string) $t['title'];
	$main  = $title;
	$rest  = '';
	if ( preg_match( '/^(.+?)\s+([+&–—-]\s*.+)$/u', $title, $m ) ) {
		$main = $m[1];
		$rest = $m[2];
	}
	$h = '<div class="tb-title tb-' . ( tourbook_is_winter( $t['activity'] ) ? 'winter' : 'summer' ) . '">' . tourbook_contours( $t['id'] );
	$h .= '<h1 class="tb-el-title"><b>' . esc_html( $main ) . '</b>' . ( $rest ? '<span>' . esc_html( $rest ) . '</span>' : '' ) . '</h1></div>';
	return $h;
}

/**
 * Title of the tour book overview page, same look as a tour title (Space Grotesk over contour lines),
 * optionally with a legend line of totals underneath (tours, vertical, summits, highest).
 */
function tourbook_book_title_html( $main, $rest = '', $winter = true, $totals = true, $year = '' ) {
	$season = $winter ? 'winter' : 'summer';
	$h      = '<div class="tb-title tb-book-title tb-' . $season . '">' . tourbook_contours( 7 );
	$h     .= '<h1 class="tb-el-title"><b>' . esc_html( $main ) . '</b>' . ( '' !== $rest ? '<span>' . esc_html( $rest ) . '</span>' : '' ) . '</h1></div>';
	if ( $totals ) {
		$s = tourbook_totals( tourbook_tours( array( 'year' => tourbook_year_arg( $year ) ) ) );
		if ( $s['tours'] ) {
			$cells = array(
				array( _n( 'tour', 'tours', $s['tours'], 'tourbook' ), tourbook_num( $s['tours'] ) ),
				array( __( 'vertical', 'tourbook' ), tourbook_num( $s['vert'] ) . ' m' ),
				array( _n( 'summit', 'summits', $s['summits'], 'tourbook' ), tourbook_num( $s['summits'] ) ),
			);
			if ( $s['high'] ) {
				$cells[] = array( __( 'highest', 'tourbook' ), tourbook_num( $s['high'] ) . ' m' );
			}
			$h .= '<div class="tb-strip tb-' . $season . '"><dl>';
			foreach ( $cells as $c ) {
				$h .= '<div><dt>' . esc_html( $c[0] ) . '</dt><dd><span>' . esc_html( $c[1] ) . '</span></dd></div>';
			}
			$h .= '</dl></div>';
		}
	}
	return $h;
}

/** The plan wording of a tour: '' when it went as planned, else Turned back / Cut short / Changed plan / own text. */
function tourbook_plan_label( $t ) {
	if ( empty( $t['turned'] ) ) {
		return '';
	}
	$kind = isset( $t['badge'] ) ? (string) $t['badge'] : '';
	$own  = isset( $t['badge_text'] ) ? trim( (string) $t['badge_text'] ) : '';
	$all  = tourbook_badge_choices();
	if ( 'custom' === $kind && '' !== $own ) {
		return $own;
	}
	return isset( $all[ $kind ] ) && 'custom' !== $kind ? $all[ $kind ] : $all[''];
}

/**
 * Tour header strip (like a map legend): type, date, summit(s), plan. Blue for winter, rust for summer.
 * One or two summits are named in the strip; from three on the strip gives the count and
 * all summits follow in one small line under it.
 */
function tourbook_strip( $t ) {
	$peaks = array();
	foreach ( (array) $t['peaks'] as $p ) {
		$peaks[] = is_object( $p ) ? $p : null;
	}
	$peaks = array_filter( $peaks );
	$cells = array( array( __( 'type', 'tourbook' ), esc_html( tourbook_label( $t ) ) ) );
	$ts    = $t['date'] ? strtotime( $t['date'] . ' 12:00:00' ) : 0;
	if ( tourbook_is_race( $t ) ) {
		// Race report: category, date, result, outcome.
		$cells = array( array( __( 'category', 'tourbook' ), esc_html( ! empty( $t['race_cat'] ) ? $t['race_cat'] : __( 'race', 'tourbook' ) ) ) );
		if ( $ts ) {
			$cells[] = array( __( 'date', 'tourbook' ), '<time datetime="' . esc_attr( $t['date'] ) . '">' . esc_html( tourbook_date_ts( $ts ) ) . '</time>' );
		}
		if ( ! empty( $t['result'] ) ) {
			$cells[] = array( __( 'result', 'tourbook' ), esc_html( $t['result'] ) );
		}
		$cells[] = array( __( 'outcome', 'tourbook' ), esc_html( ! empty( $t['outcome'] ) ? $t['outcome'] : __( 'finished', 'tourbook' ) ) );
		$h = '<div class="tb-strip tb-summer tb-race"><dl>';
		foreach ( $cells as $c ) {
			$h .= '<div><dt>' . esc_html( $c[0] ) . '</dt><dd><span>' . $c[1] . '</span></dd></div>';
		}
		return $h . '</dl></div>';
	}
	if ( $ts && tourbook_is_multiday( $t ) ) {
		// Multi-day: a date range instead of one date.
		$cells[] = array( __( 'dates', 'tourbook' ), '<time datetime="' . esc_attr( $t['date'] ) . '">' . esc_html( tourbook_date_ts( $ts ) ) . '</time> – <time datetime="' . esc_attr( $t['date_end'] ) . '">' . esc_html( tourbook_date( $t['date_end'] ) ) . '</time>' );
	} elseif ( $ts ) {
		$cells[] = array( __( 'date', 'tourbook' ), '<time datetime="' . esc_attr( $t['date'] ) . '">' . esc_html( tourbook_date_ts( $ts ) ) . '</time>' );
	}
	$link = function ( $p ) {
		$u = tourbook_peak_url( $p );
		return '' === $u ? esc_html( $p->name ) : '<a href="' . esc_url( $u ) . '">' . esc_html( $p->name ) . '</a>';
	};
	$more = '';
	$n    = count( $peaks );
	$pl   = 'ride' === $t['activity'] ? tourbook_passes_list( $t ) : array();
	if ( 'ride' === $t['activity'] ) {
		// Rides: the passes crossed instead of summits (one or two named in the strip, from three on the count and a small list).
		$pn = count( $pl );
		if ( 1 === $pn || 2 === $pn ) {
			$cells[] = array( _n( 'pass', 'passes', $pn, 'tourbook' ), implode( '<br>', array_map( 'esc_html', $pl ) ) );
		} elseif ( $pn > 2 ) {
			/* translators: %d: number of passes */
			$cells[] = array( __( 'passes', 'tourbook' ), esc_html( sprintf( _n( '%s pass', '%s passes', $pn, 'tourbook' ), tourbook_num( $pn ) ) ) );
			$more    = '<p class="tb-strip-more">' . implode( ' · ', array_map( 'esc_html', $pl ) ) . '</p>';
		}
	} elseif ( 1 === $n || 2 === $n ) {
		$cells[] = array( _n( 'summit', 'summits', $n, 'tourbook' ), implode( '<br>', array_map( $link, $peaks ) ) );
	} elseif ( $n > 2 ) {
		/* translators: %d: number of summits */
		$cells[] = array( __( 'summits', 'tourbook' ), esc_html( tourbook_count( $n, 'summit' ) ) );
		$more    = '<p class="tb-strip-more">' . implode( ' · ', array_map( $link, $peaks ) ) . '</p>';
	} elseif ( ! empty( $t['goal'] ) && ! empty( $t['turned'] ) ) {
		$cells[] = array( __( 'goal', 'tourbook' ), esc_html( $t['goal'] ) );
	}
	if ( 'ride' !== $t['activity'] && tourbook_passes_list( $t ) ) {
		// Other activities: passes as a plain list under the summits (same line style as the summit list).
		$more .= '<p class="tb-strip-more">' . esc_html( __( 'passes', 'tourbook' ) . ': ' . implode( ' · ', tourbook_passes_list( $t ) ) ) . '</p>';
	}
	if ( ! empty( $t['grade'] ) ) {
		$cells[] = array( __( 'grade', 'tourbook' ), esc_html( $t['grade'] ) );
	}
	$plan    = tourbook_plan_label( $t );
	$cells[] = array( __( 'plan', 'tourbook' ), esc_html( $plan ? $plan : __( 'as planned', 'tourbook' ) ) );
	$h       = '<div class="tb-strip tb-' . ( tourbook_is_winter( $t['activity'] ) ? 'winter' : 'summer' ) . '"><dl>';
	foreach ( $cells as $c ) {
		$h .= '<div><dt>' . esc_html( $c[0] ) . '</dt><dd><span>' . $c[1] . '</span></dd></div>';
	}
	return $h . '</dl>' . $more . '</div>';
}

/** Stats strip and subtitle shown above the report. */
function tourbook_tour_head( $t ) {
	$h = '<div class="tb-tour-head">';
	$h .= tourbook_strip( $t );
	if ( $t['subtitle'] ) {
		$h .= '<p class="tb-sub">' . esc_html( $t['subtitle'] ) . '</p>';
	}
	return $h . tourbook_part_stats( $t ) . '</div>';
}

/** The stats strip of one tour (vertical, distance, time, summit). */
function tourbook_part_stats( $t ) {
	$h     = '';
	$stats = array();
	$ride  = 'ride' === $t['activity'];
	if ( tourbook_is_multiday( $t ) ) {
		$stats[] = array( (string) tourbook_days( $t ), __( 'days', 'tourbook' ) );
	}
	if ( $ride ) {
		// Rides: days, distance, elevation gain, time, average speed (distance / time shown). No high point: the passes are in the header strip and Facts.
		if ( $t['distance'] ) {
			$stats[] = array( tourbook_km( $t['distance'] ) . ' km', __( 'distance', 'tourbook' ) );
		}
		if ( $t['vert'] ) {
			$stats[] = array( tourbook_num( $t['vert'] ) . ' m', __( 'elevation gain', 'tourbook' ) );
		}
		if ( $t['time'] ) {
			$stats[] = array( $t['time'], __( 'time', 'tourbook' ) );
		}
		$avg = tourbook_avg_speed( $t['distance'], $t['time'] );
		if ( $avg ) {
			$stats[] = array( tourbook_km( $avg ) . ' km/h', __( 'average speed', 'tourbook' ) );
		}
		return $stats ? tourbook_stat_strip( $stats ) : '';
	}
	if ( $t['vert'] ) {
		$stats[] = array( tourbook_num( $t['vert'] ) . ' m', __( 'vertical', 'tourbook' ) );
	}
	if ( $t['distance'] ) {
		$stats[] = array( tourbook_km( $t['distance'] ) . ' km', __( 'distance', 'tourbook' ) );
	}
	if ( tourbook_is_race( $t ) ) {
		if ( $t['time'] ) {
			$stats[] = array( $t['time'], __( 'finish time', 'tourbook' ) );
		}
		$pace = tourbook_pace( $t['time'], $t['distance'] );
		if ( $pace ) {
			$stats[] = array( $pace, __( 'average pace', 'tourbook' ) );
		}
		return $stats ? tourbook_stat_strip( $stats ) : '';
	}
	if ( $t['time'] ) {
		$stats[] = array( $t['time'], __( 'time', 'tourbook' ) );
	}
	$top = tourbook_top_height( $t );
	if ( $top ) {
		$stats[] = array( tourbook_num( $top[0] ) . ' m', $top[1] );
	}
	return $stats ? tourbook_stat_strip( $stats ) : '';
}

/**
 * The height shown in the stats: the official height of the highest summit reached (swisstopo / OSM,
 * same as in Facts), else the GPS high point. Returns [metres, label] or null.
 */
function tourbook_top_height( $t ) {
	$best = 0;
	foreach ( (array) $t['peaks'] as $p ) {
		if ( is_object( $p ) ) {
			$best = max( $best, (int) get_term_meta( $p->term_id, '_tb_height', true ) );
		}
	}
	if ( $best && ! empty( $t['peaks'] ) ) {
		return array( $best, __( 'summit', 'tourbook' ) );
	}
	if ( ! empty( $t['high'] ) ) {
		return array( (int) $t['high'], __( 'high point (GPS)', 'tourbook' ) );
	}
	return null;
}

/** Seconds from a time like "6:12", "6:12:30", "6h12", "45 min"; 0 when unclear. */
function tourbook_time_seconds( $time ) {
	$s = strtolower( trim( (string) $time ) );
	if ( preg_match( '/^(\d{1,3}):(\d{2})(?::(\d{2}))?$/', $s, $m ) ) {
		return isset( $m[3] ) && '' !== $m[3] ? $m[1] * 3600 + $m[2] * 60 + $m[3] : $m[1] * 3600 + $m[2] * 60;
	}
	if ( preg_match( '/^(\d{1,3})\s*h\s*(\d{1,2})?\s*(?:m|min)?$/', $s, $m ) ) {
		return $m[1] * 3600 + ( isset( $m[2] ) ? (int) $m[2] : 0 ) * 60;
	}
	if ( preg_match( '/^(\d{1,3})\s*min$/', $s, $m ) ) {
		return $m[1] * 60;
	}
	return 0;
}

/** Average speed in km/h: distance / time shown (moving time unless the debrief app switched it to elapsed time); 0 when either is missing. */
function tourbook_avg_speed( $km, $time ) {
	$sec = tourbook_time_seconds( $time );
	$km  = (float) $km;
	return $sec > 0 && $km > 0 ? round( $km / ( $sec / 3600 ), 1 ) : 0;
}

/** Average pace "7:26 /km" from a finish time and a distance, '' when either is missing. */
function tourbook_pace( $time, $km ) {
	$sec = tourbook_time_seconds( $time );
	$km  = (float) $km;
	if ( ! $sec || $km <= 0 ) {
		return '';
	}
	$p = (int) round( $sec / $km );
	return floor( $p / 60 ) . ':' . str_pad( (string) ( $p % 60 ), 2, '0', STR_PAD_LEFT ) . ' /km';
}

function tourbook_stat_strip( $stats ) {
	$h = '<div class="tb-stats" style="--tb-n:' . max( 1, count( $stats ) ) . '">';
	foreach ( $stats as $s ) {
		$h .= '<div><b>' . esc_html( $s[0] ) . '</b><span>' . esc_html( $s[1] ) . '</span></div>';
	}
	return $h . '</div>';
}

/** Map, profile, facts, conditions and previous / next links below the report. */
function tourbook_tour_foot( $t ) {
	return '<div class="tb-tour-foot">' . tourbook_part_route( $t ) . tourbook_part_gpx( $t ) . tourbook_part_facts( $t ) . tourbook_pager( $t ) . tourbook_related_html( $t ) . tourbook_back_link() . '</div>';
}

/** Public GPX download URL of a tour, or '' when no button is shown (same rules as the GPX widget). */
function tourbook_gpx_url( $t ) {
	if ( ! $t || empty( $t['gpx'] ) || 'publish' !== get_post_status( $t['id'] ) || ! get_post_meta( (int) $t['gpx'], '_tb_public_gpx', true ) || ! tourbook_track( $t['id'] ) ) {
		return '';
	}
	$url = wp_get_attachment_url( (int) $t['gpx'] );
	return $url ? $url : '';
}

/**
 * One-line safety disclaimer, printed once per tour and request (all tours, races included).
 * With a GPX button it sits directly above the button (GPX part); without one, directly
 * below the route information (route part, or facts part as a fallback).
 */
function tourbook_disclaimer( $t ) {
	static $shown = array();
	if ( ! $t || isset( $shown[ $t['id'] ] ) ) {
		return '';
	}
	$shown[ $t['id'] ] = true;
	return '<p class="tb-disclaimer">' . esc_html( apply_filters( 'tourbook_disclaimer_text', __( 'Recorded route, not a route recommendation. Conditions change.', 'tourbook' ), $t ) ) . '</p>';
}

/** GPX download button with the disclaimer directly above it; '' without a public GPX. */
function tourbook_part_gpx( $t, $label = '' ) {
	$url = tourbook_gpx_url( $t );
	if ( '' === $url ) {
		return '';
	}
	$label = '' !== $label ? $label : __( 'Download GPX', 'tourbook' );
	return tourbook_disclaimer( $t ) . '<p class="tb-gpx-dl"><a class="tb-pill" href="' . esc_url( $url ) . '" download>' . esc_html( $label ) . '</a></p>';
}

/** Route heading, map and elevation profile. Ends with the disclaimer when the tour has no GPX button. */
function tourbook_part_route( $t, $map = true, $profile = true, $heading = true ) {
	$track = tourbook_track( $t['id'] );
	$h     = '';
	if ( $track && ( $map || $profile ) ) {
		$h .= $heading ? '<h2 class="tb-h">' . esc_html__( 'Route', 'tourbook' ) . '</h2>' : '';
		if ( $map && count( $track['line'] ) > 1 && apply_filters( 'tourbook_show_map', true, $t ) ) {
			$h .= '<div class="tb-map" data-line="' . esc_attr( wp_json_encode( $track['line'] ) ) . '"' . ( ! empty( $track['lines'] ) ? ' data-lines="' . esc_attr( wp_json_encode( $track['lines'] ) ) . '"' : '' ) . ' data-winter=""' . ( tourbook_is_winter( $t['activity'] ) ? '1' : '0' ) . '" role="img" aria-label="' . esc_attr__( 'Map of the route', 'tourbook' ) . '"></div>';
		}
		if ( $profile && ! empty( $track['profile'] ) ) {
			$h .= tourbook_profile_svg( $track['profile'], tourbook_profile_summits( $t, $track ), tourbook_is_winter( $t['activity'] ), isset( $track['seps'] ) ? $track['seps'] : array(), tourbook_profile_map_points( $track ) );
		}
		$h .= tourbook_part_stages( $t );
	}
	if ( '' === tourbook_gpx_url( $t ) ) {
		$h .= tourbook_disclaimer( $t );
	}
	return $h;
}

/** True for a multi-day trip: it has a last day after the first day. */
function tourbook_is_multiday( $t ) {
	return ! empty( $t['date_end'] ) && ! empty( $t['date'] ) && $t['date_end'] > $t['date'];
}

/** Calendar days of a multi-day trip (rest days count); 1 for a one-day tour. */
function tourbook_days( $t ) {
	if ( ! tourbook_is_multiday( $t ) ) {
		return 1;
	}
	return (int) round( ( strtotime( $t['date_end'] . ' 12:00:00 UTC' ) - strtotime( $t['date'] . ' 12:00:00 UTC' ) ) / DAY_IN_SECONDS ) + 1;
}

/** Hours:minutes text of a number of seconds ("19:09"). */
function tourbook_hm( $sec ) {
	$m = (int) round( $sec / 60 );
	return floor( $m / 60 ) . ':' . str_pad( (string) ( $m % 60 ), 2, '0', STR_PAD_LEFT );
}

/**
 * The days of a multi-day trip as a list (one row per day: day number and date, bold km, climb, time, high point),
 * a supplementary stage (evening run…) indented under its day, a total row and one line for the training.
 * Filter "tourbook_show_stages" turns it off. A supplementary stage may carry a public label ("evening run").
 */
function tourbook_part_stages( $t ) {
	$st = tourbook_stages( $t['id'] );
	if ( count( $st ) < 2 || ! apply_filters( 'tourbook_show_stages', true, $t ) ) {
		return '';
	}
	$prim = array_values( array_filter( $st, function ( $s ) { return empty( $s['sup'] ); } ) );
	$main = $prim ? $prim : $st;
	$d0   = '';
	foreach ( $main as $s ) {
		if ( ! empty( $s['date'] ) && ( '' === $d0 || $s['date'] < $d0 ) ) {
			$d0 = $s['date'];
		}
	}
	$name = function ( $s ) {
		return ! empty( $s['label'] ) ? $s['label'] : tourbook_sport_label( $s['sport'] );
	};
	$nums = function ( $s ) {
		$bits = array();
		if ( $s['dist'] ) {
			$bits[] = tourbook_km( $s['dist'] ) . ' km';
		}
		if ( $s['gain'] ) {
			$bits[] = '↑ ' . tourbook_num( $s['gain'] ) . ' m';
		}
		if ( ! empty( $s['time'] ) ) {
			$bits[] = $s['time'];
		}
		return $bits;
	};
	$sup_by_day = array();
	$sup_alone  = array();
	if ( $prim ) {
		$days = array_column( $prim, 'date' );
		foreach ( $st as $s ) {
			if ( empty( $s['sup'] ) ) {
				continue;
			}
			if ( '' !== $s['date'] && in_array( $s['date'], $days, true ) ) {
				$sup_by_day[ $s['date'] ][] = $s;
			} else {
				$sup_alone[] = $s;
			}
		}
	}
	$h    = '<div class="tb-days">';
	$dist = 0.0;
	$gain = 0;
	$sec  = 0;
	$high = 0;
	$sup  = array();
	$row  = function ( $s, $cls ) use ( $d0 ) {
		$n = '' !== $d0 && '' !== $s['date'] ? (int) round( ( strtotime( $s['date'] . ' 12:00:00 UTC' ) - strtotime( $d0 . ' 12:00:00 UTC' ) ) / DAY_IN_SECONDS ) + 1 : 0;
		return '<div class="tb-day' . $cls . '"><div class="tb-dn"><span>' . esc_html__( 'day', 'tourbook' ) . '</span><b>' . ( $n ? $n : '' ) . '</b></div><div class="tb-dm"><span class="tb-dd">' . esc_html( $s['date'] ? tourbook_date( $s['date'] ) : '' ) . '</span><div class="tb-dr">';
	};
	foreach ( $st as $s ) {
		if ( ! empty( $s['sup'] ) && $prim ) {
			$k           = $name( $s );
			$sup[ $k ]   = isset( $sup[ $k ] ) ? $sup[ $k ] : array( 'n' => 0, 'dist' => 0, 'gain' => 0 );
			$sup[ $k ]['n']++;
			$sup[ $k ]['dist'] += (float) $s['dist'];
			$sup[ $k ]['gain'] += (int) $s['gain'];
			continue;
		}
		$dist += (float) $s['dist'];
		$gain += (int) $s['gain'];
		$sec  += tourbook_time_seconds( $s['time'] );
		$high  = max( $high, (int) $s['high'] );
	}
	$line_sup = function ( $s ) use ( $name, $nums ) {
		return '<div class="tb-dsup">+ ' . esc_html( $name( $s ) ) . ( $nums( $s ) ? ' · ' . esc_html( implode( ' · ', $nums( $s ) ) ) : '' ) . '</div>';
	};
	$shown_sup = array();
	foreach ( $main as $s ) {
		$h .= $row( $s, '' );
		$h .= ( $s['dist'] ? '<b class="tb-dkm">' . esc_html( tourbook_km( $s['dist'] ) ) . ' km</b>' : '' )
			. ( $s['gain'] ? '<span>↑ ' . esc_html( tourbook_num( $s['gain'] ) ) . ' m</span>' : '' )
			. ( ! empty( $s['time'] ) ? '<span>' . esc_html( $s['time'] ) . '</span>' : '' )
			. ( $s['high'] ? '<span class="tb-dhi">' . esc_html__( 'high', 'tourbook' ) . ' ' . esc_html( tourbook_num( $s['high'] ) ) . ' m</span>' : '' )
			. '</div></div>';
		if ( $prim && '' !== $s['date'] && isset( $sup_by_day[ $s['date'] ] ) && ! isset( $shown_sup[ $s['date'] ] ) ) {
			$shown_sup[ $s['date'] ] = true;
			foreach ( $sup_by_day[ $s['date'] ] as $x ) {
				$h .= $line_sup( $x );
			}
		}
		$h .= '</div>';
	}
	foreach ( $sup_alone as $x ) {
		$h .= $row( $x, ' tb-day-sup' ) . '<span class="tb-dsup-n">' . esc_html( $name( $x ) ) . '</span>' . ( $nums( $x ) ? '<span>' . esc_html( implode( ' · ', $nums( $x ) ) ) . '</span>' : '' ) . '</div></div></div>';
	}
	$tot = array();
	if ( $dist > 0 ) {
		$tot[] = tourbook_km( round( $dist, 1 ) ) . ' km';
	}
	if ( $gain > 0 ) {
		$tot[] = '↑ ' . tourbook_num( $gain ) . ' m';
	}
	if ( $sec > 0 ) {
		$tot[] = tourbook_hm( $sec );
	}
	if ( $high > 0 ) {
		$tot[] = esc_html__( 'high', 'tourbook' ) . ' ' . tourbook_num( $high ) . ' m';
	}
	$h .= '<div class="tb-dtot"><span class="tb-dn">' . esc_html__( 'total', 'tourbook' ) . '</span><div>' . esc_html( implode( ' · ', $tot ) ) . '</div></div>';
	if ( $sup ) {
		$parts = array();
		foreach ( $sup as $k => $v ) {
			$parts[] = esc_html( $k . ' ' . $v['n'] . '× · ' . tourbook_km( $v['dist'] ) . ' km' . ( $v['gain'] ? ' · ↑ ' . tourbook_num( $v['gain'] ) . ' m' : '' ) );
		}
		$h .= '<p class="tb-stages-sup">' . esc_html__( 'also (training, not part of the route):', 'tourbook' ) . ' ' . implode( '; ', $parts ) . '</p>';
	}
	return $h . '</div>';
}

/** Readable name of a Nolio sport id (the few the debrief app knows); anything else is "other". */
function tourbook_sport_label( $id ) {
	$m = array(
		'spt_FtGBUhCPwm4igvW' => __( 'ski touring', 'tourbook' ),
		'spt_60FFcXVtSoasCgj' => __( 'XC ski', 'tourbook' ),
		'spt_8Wkfia7SvLrqmHc' => __( 'XC ski', 'tourbook' ),
		'spt_R2d5EkFA0al5mZB' => __( 'XC ski', 'tourbook' ),
		'spt_kNYHjuEzDJRiYCX' => __( 'running', 'tourbook' ),
		'spt_YprHS7jgV5vdsz0' => __( 'trail running', 'tourbook' ),
		'spt_H5vx5Of2XbeazSo' => __( 'hiking', 'tourbook' ),
		'spt_B41yRYTUXKNmWr8' => __( 'road cycling', 'tourbook' ),
		'spt_jOetU543JVoHN6Q' => __( 'mountain biking', 'tourbook' ),
		'spt_huuRRDBcLJEfV4W' => __( 'gravel cycling', 'tourbook' ),
	);
	return isset( $m[ $id ] ) ? $m[ $id ] : __( 'other', 'tourbook' );
}

/** Facts list and conditions. */
function tourbook_part_facts( $t ) {
	$h    = '';
	$rows = array();
	$race = tourbook_is_race( $t );
	$day  = ! empty( $t['date'] ) ? tourbook_date( $t['date'] ) : '';
	if ( $race ) {
		if ( ! empty( $t['race_cat'] ) ) {
			$rows[] = array( __( 'Category', 'tourbook' ), esc_html( $t['race_cat'] ) );
		}
		if ( ! empty( $t['result'] ) ) {
			$rows[] = array( __( 'Result', 'tourbook' ), esc_html( $t['result'] ) );
		}
		$rows[] = array( __( 'Outcome', 'tourbook' ), esc_html( ! empty( $t['outcome'] ) ? $t['outcome'] : __( 'finished', 'tourbook' ) ) );
		if ( ! empty( $t['race_url'] ) ) {
			$rows[] = array( __( 'Results', 'tourbook' ), '<a href="' . esc_url( $t['race_url'] ) . '" rel="noopener">' . esc_html( wp_parse_url( $t['race_url'], PHP_URL_HOST ) ) . '</a>' );
		}
	}
	if ( $t['start'] ) {
		$rows[] = array( __( 'Start', 'tourbook' ), esc_html( $t['start'] ) );
	}
	if ( $t['peaks'] ) {
		$links = array();
		foreach ( $t['peaks'] as $p ) {
			$ht      = (int) get_term_meta( $p->term_id, '_tb_height', true );
			$pu      = tourbook_peak_url( $p );
			$links[] = ( '' === $pu ? esc_html( $p->name ) : '<a href="' . esc_url( $pu ) . '">' . esc_html( $p->name ) . '</a>' ) . ( $ht ? ' ' . esc_html( tourbook_num( $ht ) ) . ' m' : '' );
		}
		$rows[] = array( _n( 'Summit', 'Summits', count( $links ), 'tourbook' ), implode( ', ', $links ) );
	}
	if ( 'ride' === $t['activity'] && tourbook_passes_list( $t ) ) {
		$rows[] = array( _n( 'Pass', 'Passes', count( tourbook_passes_list( $t ) ), 'tourbook' ), esc_html( implode( ', ', tourbook_passes_list( $t ) ) ) );
	}
	if ( $t['turned'] && $t['goal'] ) {
		$rows[] = array( __( 'Goal', 'tourbook' ), esc_html( $t['goal'] ) . ' <span class="tb-muted">(' . esc_html__( 'not reached', 'tourbook' ) . ')</span>' );
	}
	if ( $t['region'] ) {
		$rows[] = array( __( 'Region', 'tourbook' ), esc_html( $t['region'] ) );
	}
	if ( ! empty( $t['grade'] ) ) {
		$rows[] = array( __( 'Difficulty', 'tourbook' ), esc_html( $t['grade'] ) );
	}
	$levels = tourbook_danger_levels();
	if ( $t['danger'] && isset( $levels[ $t['danger'] ] ) ) {
		$rows[] = array( '' !== $day ? sprintf( /* translators: date of the activity */ __( 'Avalanche danger on %s', 'tourbook' ), $day ) : __( 'Avalanche danger', 'tourbook' ), tourbook_danger_chip( $t['danger'], $t['danger_sub'] ) );
	}
	if ( ! $race ) {
		$rows[] = array( __( 'Activity', 'tourbook' ), esc_html( tourbook_label( $t ) ) );
	}
	// Gear and fueling: plain fact rows, like Difficulty, hidden when empty.
	foreach ( array( 'gear' => __( 'Gear', 'tourbook' ), 'fueling' => __( 'Fueling', 'tourbook' ) ) as $k => $label ) {
		if ( ! empty( $t[ $k ] ) ) {
			$rows[] = array( $label, nl2br( esc_html( $t[ $k ] ) ) );
		}
	}

	$h .= '<div class="tb-facts"><div><h2 class="tb-h">' . esc_html( $race ? __( 'Race details', 'tourbook' ) : __( 'Facts', 'tourbook' ) ) . '</h2><dl>';
	foreach ( $rows as $r ) {
		$h .= '<dt>' . esc_html( $r[0] ) . '</dt><dd>' . $r[1] . '</dd>';
	}
	$h .= '</dl>';
	$h .= '</div>';
	if ( $t['conditions'] ) {
		$h .= '<div><h2 class="tb-h">' . esc_html( '' !== $day ? sprintf( /* translators: date of the activity */ __( 'Conditions on %s', 'tourbook' ), $day ) : __( 'Conditions', 'tourbook' ) ) . '</h2><p>' . nl2br( esc_html( $t['conditions'] ) ) . '</p>';
		if ( $t['danger'] ) {
			$h .= '<p class="tb-note">' . wp_kses_post( ( '' !== $day ? sprintf( /* translators: date of the activity */ esc_html__( 'Danger level from the SLF bulletin of %s. Weather and snow as noted that day. Current bulletin: ', 'tourbook' ), esc_html( $day ) ) : esc_html__( 'Danger level from the SLF bulletin on the day. Current bulletin: ', 'tourbook' ) ) . '<a href="https://whiterisk.ch">whiterisk.ch</a> / <a href="https://www.slf.ch">slf.ch</a>.' ) . '</p>';
		}
		$h .= '</div>';
	}
	if ( '' === tourbook_gpx_url( $t ) ) {
		$h .= tourbook_disclaimer( $t ); // Safety net when the route widget is missing; no-op if already shown.
	}
	return $h . '</div>';
}

/** "2-, moderate": level with sub-level, a comma, then the name. */
function tourbook_danger_label( $level, $sub = '' ) {
	$l = tourbook_danger_levels();
	return isset( $l[ (int) $level ] ) ? tourbook_danger_text( $level, $sub ) . ', ' . strtolower( $l[ (int) $level ][0] ) : '';
}

function tourbook_danger_chip( $level, $sub = '' ) {
	$l = tourbook_danger_levels();
	if ( ! isset( $l[ $level ] ) ) {
		return '';
	}
	return '<span class="tb-danger"><i style="background:' . esc_attr( $l[ $level ][1] ) . '"></i>' . esc_html( tourbook_danger_label( $level, $sub ) ) . '</span>';
}

/** Older / newer tour by tour date. */
function tourbook_pager( $t ) {
	$all = tourbook_tours();
	$i   = null;
	foreach ( $all as $k => $x ) {
		if ( $x['id'] === $t['id'] ) {
			$i = $k;
		}
	}
	if ( null === $i ) {
		return '';
	}
	$older = isset( $all[ $i + 1 ] ) ? $all[ $i + 1 ] : null;
	$newer = $i > 0 ? $all[ $i - 1 ] : null;
	if ( ! $older && ! $newer ) {
		return '';
	}
	// Two cells like the legend line: a small mono label, then the title in the title font.
	$cell = function ( $x, $dir ) {
		if ( ! $x ) {
			return '<span class="tb-pg tb-pg-none"></span>';
		}
		$lab = 'older' === $dir ? '← ' . __( 'older tour', 'tourbook' ) : __( 'newer tour', 'tourbook' ) . ' →';
		$ts  = $x['date'] ? strtotime( $x['date'] . ' 12:00:00' ) : 0;
		return '<a class="tb-pg tb-pg-' . $dir . ' tb-' . ( tourbook_is_winter( $x['activity'] ) ? 'winter' : 'summer' ) . '" href="' . esc_url( $x['url'] ) . '">'
			. '<span class="tb-pg-k">' . esc_html( $lab ) . '</span>'
			. '<span class="tb-pg-t">' . esc_html( $x['title'] ) . '</span>'
			. '<span class="tb-pg-m">' . esc_html( tourbook_label( $x ) . ( $ts ? ' · ' . tourbook_date_ts( $ts ) : '' ) ) . '</span></a>';
	};
	return '<nav class="tb-pager" aria-label="' . esc_attr__( 'More tours', 'tourbook' ) . '">' . $cell( $older, 'older' ) . $cell( $newer, 'newer' ) . '</nav>';
}

/**
 * Where the tour's summits are on the elevation profile: by the summit's position when the debrief
 * app gave one, otherwise the local high point closest to the summit's height. Sorted along the track.
 *
 * @return array [name, elevation, sample index]
 */
function tourbook_profile_summits( $t, $track ) {
	$prof = $track['profile'];
	$n    = count( $prof );
	if ( ! $n || empty( $t['peaks'] ) ) {
		return array();
	}
	$pll = isset( $track['pll'] ) && count( $track['pll'] ) === $n ? $track['pll'] : array();
	// Local high points: higher than everything within 4 samples either side.
	$tops = array();
	for ( $i = 0; $i < $n; $i++ ) {
		$ok = true;
		for ( $j = max( 0, $i - 4 ); $j <= min( $n - 1, $i + 4 ) && $ok; $j++ ) {
			$ok = $prof[ $j ][1] < $prof[ $i ][1] || ( $prof[ $j ][1] === $prof[ $i ][1] && $j >= $i );
		}
		if ( $ok ) {
			$tops[] = $i;
		}
	}
	$hi   = array_keys( array_column( $prof, 1 ), max( array_column( $prof, 1 ) ) )[0];
	$out  = array();
	$used = array();
	foreach ( $t['peaks'] as $term ) {
		$ele = (int) get_term_meta( $term->term_id, '_tb_height', true );
		$la  = (float) get_term_meta( $term->term_id, '_tb_lat', true );
		$lo  = (float) get_term_meta( $term->term_id, '_tb_lon', true );
		$idx = null;
		if ( $pll && ( $la || $lo ) ) {
			$best = 1e9;
			foreach ( $pll as $i => $p ) {
				$d = tourbook_haversine( $la, $lo, $p[0], $p[1] );
				if ( $d < $best ) {
					$best = $d;
					$idx  = $i;
				}
			}
			if ( $best > 0.4 ) {
				$idx = null;
			}
		}
		if ( null === $idx && $ele ) {
			$best = 150; // GPS heights are often off by a few tens of metres.
			foreach ( $tops as $i ) {
				$d = abs( $prof[ $i ][1] - $ele );
				if ( $d < $best && ! isset( $used[ $i ] ) ) {
					$best = $d;
					$idx  = $i;
				}
			}
		}
		// A summit listed on the tour was reached, so with nothing better it is the high point.
		if ( null === $idx && ! isset( $used[ $hi ] ) ) {
			$idx = $hi;
		}
		if ( null === $idx ) {
			continue;
		}
		$used[ $idx ] = true;
		$out[]        = array( $term->name, $ele ? $ele : (int) $prof[ $idx ][1], $idx );
	}
	usort(
		$out,
		function ( $a, $b ) {
			return $a[2] - $b[2];
		}
	);
	return $out;
}

/** Elevation profile as an inline SVG (no JavaScript needed), with the summits labelled. */
/**
 * Map position of each elevation-profile sample, so scrubbing the profile can show the matching point on the map.
 * Only samples that lie on the public route line are given (within 60 m of it); everything else, such as the trimmed
 * start and end or private places, is null and never printed. [[lat, lon] | null, …], same length as the profile, or [].
 */
function tourbook_profile_map_points( $track ) {
	$prof = isset( $track['profile'] ) ? $track['profile'] : array();
	$pll  = isset( $track['pll'] ) ? $track['pll'] : array();
	if ( ! $prof || count( $pll ) !== count( $prof ) ) {
		return array();
	}
	$lines = ! empty( $track['lines'] ) ? $track['lines'] : ( ! empty( $track['line'] ) ? array( $track['line'] ) : array() );
	if ( ! $lines ) {
		return array();
	}
	$out = array();
	$any = false;
	foreach ( $pll as $p ) {
		$best = 1e9;
		$cx   = cos( deg2rad( $p[0] ) ) * 111320;
		foreach ( $lines as $ln ) {
			for ( $i = 1, $n = count( $ln ); $i < $n; $i++ ) {
				$ay = ( $ln[ $i - 1 ][0] - $p[0] ) * 111320;
				$by = ( $ln[ $i ][0] - $p[0] ) * 111320;
				if ( ( $ay > 60 && $by > 60 ) || ( $ay < -60 && $by < -60 ) ) {
					continue; // Too far north or south of the sample to matter.
				}
				$ax = ( $ln[ $i - 1 ][1] - $p[1] ) * $cx;
				$bx = ( $ln[ $i ][1] - $p[1] ) * $cx;
				if ( ( $ax > 60 && $bx > 60 ) || ( $ax < -60 && $bx < -60 ) ) {
					continue;
				}
				$dx = $bx - $ax;
				$dy = $by - $ay;
				$l2 = $dx * $dx + $dy * $dy;
				$u  = $l2 > 0 ? max( 0, min( 1, -( $ax * $dx + $ay * $dy ) / $l2 ) ) : 0;
				$d  = hypot( $ax + $u * $dx, $ay + $u * $dy );
				if ( $d < $best ) {
					$best = $d;
				}
			}
		}
		$ok    = $best <= 60;
		$any   = $any || $ok;
		$out[] = $ok ? array( round( $p[0], 5 ), round( $p[1], 5 ) ) : null;
	}
	return $any ? $out : array();
}

function tourbook_profile_svg( $profile, $summits = array(), $winter = true, $seps = array(), $pmap = array() ) {
	$w    = 800;
	$hgt  = 220;
	$pl   = 4;
	$pr   = 12;
	$pt   = $summits ? 58 : 22; // Room above the line for the summit names.
	$pb   = 26;
	$km   = end( $profile )[0];
	$eles = array_column( $profile, 1 );
	$mn   = min( $eles );
	$mx   = max( $eles );
	if ( $km <= 0 ) {
		return '';
	}
	$span = max( 100, $mx - $mn );
	$lo   = floor( ( $mn - $span * 0.08 ) / 100 ) * 100;
	$hi   = ceil( ( $mx + $span * 0.08 ) / 100 ) * 100;
	$x    = function ( $d ) use ( $km, $w, $pl, $pr ) {
		return round( $pl + $d / $km * ( $w - $pl - $pr ), 1 );
	};
	$y    = function ( $e ) use ( $lo, $hi, $hgt, $pt, $pb ) {
		return round( $hgt - $pb - ( $e - $lo ) / ( $hi - $lo ) * ( $hgt - $pt - $pb ), 1 );
	};
	$pts  = array();
	$top  = $profile[0];
	foreach ( $profile as $p ) {
		$pts[] = $x( $p[0] ) . ',' . $y( $p[1] );
		if ( $p[1] > $top[1] ) {
			$top = $p;
		}
	}
	$line = implode( ' ', $pts );
	$base = $hgt - $pb;
	$step = ( $hi - $lo ) > 1200 ? 500 : ( ( $hi - $lo ) > 500 ? 200 : 100 );
	while ( ( $hi - $lo ) / $step > 15 ) {
		$step *= 2; // Never more than 15 grid lines, whatever the heights in the file.
	}
	$grid = '';
	$lbl  = '';
	$lb   = function ( $vx, $vy, $cls, $text ) use ( $w, $hgt ) {
		return '<span class="tb-lb ' . $cls . '" style="left:' . round( $vx / $w * 100, 2 ) . '%;top:' . round( $vy / $hgt * 100, 2 ) . '%">' . esc_html( $text ) . '</span>';
	};
	for ( $e = ceil( $lo / $step ) * $step; $e <= $hi; $e += $step ) {
		$grid .= '<line x1="' . $pl . '" x2="' . ( $w - $pr ) . '" y1="' . $y( $e ) . '" y2="' . $y( $e ) . '" class="tb-gl"/>';
		$lbl  .= $lb( $pl, $y( $e ), 'tb-lb-y', tourbook_num( $e ) );
	}
	foreach ( $seps as $sd ) {
		if ( $sd > 0 && $sd < $km ) {
			$grid .= '<line x1="' . $x( $sd ) . '" x2="' . $x( $sd ) . '" y1="' . $pt . '" y2="' . ( $hgt - $pb ) . '" class="tb-sep"/>'; // Where the next stage starts.
		}
	}
	$kstep = $km > 40 ? 10 : ( $km > 16 ? 5 : ( $km > 6 ? 2 : 1 ) );
	while ( $km / $kstep > 15 ) {
		$kstep *= 2;
	}
	for ( $d = 0; $d <= $km + 0.001; $d += $kstep ) {
		$lbl .= $lb( $x( $d ), $hgt - 4, 0 === $d ? 'tb-lb-x tb-lb-x0' : 'tb-lb-x', $d . ( 0 === $d ? ' km' : '' ) );
	}
	// Summit markers: name and height above a dot. The script moves labels that would overlap,
	// and switches to numbers with a list below when there are too many to fit.
	$sum  = '';
	$list = '';
	$ontop = false;
	// Labels share one line just above the highest marked summit, with a leader down to each dot.
	$ycom = $summits ? min( array_map( function ( $s ) use ( $profile, $y ) { return $y( $profile[ $s[2] ][1] ); }, $summits ) ) : 0;
	foreach ( $summits as $i => $s ) {
		$p      = $profile[ $s[2] ];
		$drop   = round( ( $y( $p[1] ) - $ycom ) / $hgt, 4 ); // Share of the profile box height (editable in Settings).
		$ontop  = $ontop || abs( $p[0] - $top[0] ) < $km / 60;
		$sum   .= '<span class="tb-sd" style="left:' . round( $x( $p[0] ) / $w * 100, 2 ) . '%;top:' . round( $y( $p[1] ) / $hgt * 100, 2 ) . '%"></span>'
			. '<span class="tb-sl" data-n="' . ( $i + 1 ) . '" style="left:' . round( $x( $p[0] ) / $w * 100, 2 ) . '%;top:' . round( $ycom / $hgt * 100, 2 ) . '%;--dropf:' . $drop . '"><b>' . esc_html( $s[0] ) . '</b><i>' . esc_html( tourbook_num( $s[1] ) ) . '</i></span>';
		$list  .= '<li><b>' . ( $i + 1 ) . '</b> ' . esc_html( $s[0] ) . ' <i>' . esc_html( tourbook_num( $s[1] ) ) . '</i></li>';
	}
	// The top of the line is the GPS reading; summit labels carry the official height. Say so when both show.
	$toplb = $ontop ? '' : $lb( $x( $top[0] ), $y( $top[1] ) - 6, 'tb-lb-top', tourbook_num( $top[1] ) . ' m' . ( $summits ? ' ' . __( 'GPS', 'tourbook' ) : '' ) );
	$topc  = $ontop ? '' : '<circle class="tb-top" cx="' . $x( $top[0] ) . '" cy="' . $y( $top[1] ) . '" r="4"/>';
	$data = wp_json_encode( $profile );
	return '<div class="tb-pwrap"><figure class="tb-profile' . ( $summits ? ' tb-has-sum ' . ( $winter ? 'tb-winter' : 'tb-summer' ) : '' ) . '"><div class="tb-pbox"><svg viewBox="0 0 ' . $w . ' ' . $hgt . '" preserveAspectRatio="none" role="img" aria-label="' . esc_attr(
		sprintf(
			/* translators: 1: lowest, 2: highest elevation, 3: km */
			__( 'Elevation profile from %1$s m to %2$s m over %3$s km', 'tourbook' ),
			tourbook_num( $mn ),
			tourbook_num( $mx ),
			tourbook_km( $km )
		)
	) . '" data-profile="' . esc_attr( $data ) . '" data-x0="' . $pl . '" data-x1="' . ( $w - $pr ) . '" data-lo="' . $lo . '" data-hi="' . $hi . '" data-pt="' . $pt . '" data-pb="' . $pb . '"' . ( $pmap ? ' data-pm="' . esc_attr( wp_json_encode( $pmap ) ) . '"' : '' ) . '>'
		. $grid
		. '<polygon class="tb-area" points="' . $x( 0 ) . ',' . $base . ' ' . $line . ' ' . $x( $km ) . ',' . $base . '"/>'
		. '<polyline class="tb-line" points="' . $line . '"/>'
		. $topc
		. '<g class="tb-hover" hidden><line y1="' . $pt . '" y2="' . $base . '"/><circle r="4"/></g>'
		. '</svg>' . $lbl . $toplb . $sum . '</div>' . ( $list ? '<ol class="tb-slist">' . $list . '</ol>' : '' ) . '<figcaption class="tb-readout" aria-live="polite"></figcaption>'
		. ( $summits ? '<p class="tb-pnote">' . esc_html__( 'Summit heights: official (swisstopo / OpenStreetMap). Line: GPS.', 'tourbook' ) . '</p>' : '' ) . '</figure></div>';
}

/** One tour card: featured image, badges, title, meta line. */
function tourbook_card( $t, $label = '', $intro = '' ) {
	$thumb = (int) get_post_thumbnail_id( $t['id'] );
	$img   = $thumb && tourbook_image_safe( $thumb, $t['id'] ) ? get_the_post_thumbnail( $t['id'], 'large', array( 'loading' => 'lazy', 'sizes' => '(max-width: 700px) 100vw, 50vw' ) ) : '';
	if ( ! $img ) {
		$img = '<span class="tb-noimg" aria-hidden="true"></span>';
	}
	$year   = substr( $t['date'], 0, 4 );
	$season = tourbook_is_winter( $t['activity'] ) ? 'winter' : 'summer';
	// Title like the tour header: bold first part, light rest (split at " + ").
	$main = (string) $t['title'];
	$rest = '';
	if ( preg_match( '/^(.+?)\s+([+&–—-]\s*.+)$/u', $main, $m ) ) {
		$main = $m[1];
		$rest = $m[2];
	}
	// Legend line like the tour header strip, without the labels.
	$cells = array( tourbook_label( $t ) );
	$ts    = $t['date'] ? strtotime( $t['date'] . ' 12:00:00' ) : 0;
	if ( $ts ) {
		$cells[] = tourbook_date_ts( $ts );
	}
	$n = count( (array) $t['peaks'] );
	if ( tourbook_is_race( $t ) ) {
		$cells[] = ! empty( $t['result'] ) ? $t['result'] : ( ! empty( $t['outcome'] ) ? $t['outcome'] : __( 'finished', 'tourbook' ) );
	} else {
		if ( 1 === $n ) {
			$cells[] = $t['peaks'][0]->name;
		} elseif ( $n > 1 ) {
			$cells[] = tourbook_count( $n, 'summit' );
		}
		$plan    = tourbook_plan_label( $t );
		$cells[] = $plan ? $plan : __( 'as planned', 'tourbook' );
	}

	$h  = '<a class="tb-card tb-' . $season . '" href="' . esc_url( $t['url'] ) . '" data-activity="' . esc_attr( $t['activity'] ) . '" data-year="' . esc_attr( $year ) . '">';
	$h .= '<span class="tb-ph">' . $img . '</span><span class="tb-bd">';
	if ( $label ) {
		$h .= '<span class="tb-ckick">' . esc_html( $label ) . '</span>';
	}
	$h .= '<span class="tb-ctitle"><b>' . esc_html( $main ) . '</b>' . ( $rest ? '<span>' . esc_html( $rest ) . '</span>' : '' ) . '</span>';
	if ( '' !== $intro ) {
		$h .= '<span class="tb-cintro">' . esc_html( $intro ) . '</span>';
	}
	$h .= '<span class="tb-cstrip">';
	foreach ( $cells as $c ) {
		$h .= '<span>' . esc_html( $c ) . '</span>';
	}
	$h .= '</span></span></a>';
	return $h;
}

/**
 * Season in numbers: tours, vertical, summits and highest point of the published tours in a timeframe.
 * Optional "whole season" line with numbers typed in by hand (training laps are not in the tour book).
 */
function tourbook_season_html( $a ) {
	$a = wp_parse_args(
		$a,
		array(
			'mode'        => 'winter',
			'year'        => '',
			'from'        => '',
			'to'          => '',
			'label'       => '',
			'activity'    => '',
			'season'      => '',
			'whole'       => '',
			'nolio_ski'   => true,
			'nolio_run'   => true,
			'ski_label'   => 'ski mountaineering',
			'run_label'   => 'trail running',
			'whole_label' => 'whole season',
			'whole_days'  => '',
			'whole_vert'  => '',
			'whole_text'  => '',
			'note'        => true,
		)
	);
	list( $from, $to, $auto, $winter ) = tourbook_timeframe( $a['mode'], $a['year'], $a['from'], $a['to'] );
	if ( 'winter' === $a['season'] || 'summer' === $a['season'] ) {
		$winter = 'winter' === $a['season'];
	}
	$tours = tourbook_tours( array( 'activity' => $a['activity'], 'from' => $from, 'to' => $to ) );
	$s     = tourbook_totals( $tours );
	// Highest point: the highest summit reached (also on a day that turned back later), else the
	// high point of a tour that went as planned.
	$top = null;
	foreach ( $tours as $t ) {
		foreach ( (array) $t['peaks'] as $p ) {
			$ph = is_object( $p ) ? (int) get_term_meta( $p->term_id, '_tb_height', true ) : 0;
			if ( ! $ph && 1 === count( $t['peaks'] ) && $t['high'] ) {
				$ph = (int) $t['high'];
			}
			if ( $ph && ( ! $top || $ph > $top['high'] ) ) {
				$top = array( 'high' => $ph, 'name' => $p->name );
			}
		}
		if ( ! $t['turned'] && $t['high'] && ( ! $top || $t['high'] > $top['high'] ) ) {
			$top = array( 'high' => (int) $t['high'], 'name' => 1 === count( $t['peaks'] ) ? $t['peaks'][0]->name : '' );
		}
	}
	$label = trim( (string) $a['label'] );
	if ( '' === $label ) {
		$label = $auto;
	}
	$span = '';
	if ( $from && $to ) {
		$span = gmdate( 'j M', strtotime( $from . ' 12:00' ) ) . ' – ' . gmdate( 'j M', strtotime( $to . ' 12:00' ) );
		if ( substr( $from, 0, 4 ) !== substr( $to, 0, 4 ) && 'winter' !== $a['mode'] ) {
			$span = gmdate( 'j M y', strtotime( $from . ' 12:00' ) ) . ' – ' . gmdate( 'j M y', strtotime( $to . ' 12:00' ) );
		}
	} elseif ( $from ) {
		$span = __( 'since', 'tourbook' ) . ' ' . gmdate( 'j M Y', strtotime( $from . ' 12:00' ) );
	} elseif ( $to ) {
		$span = __( 'until', 'tourbook' ) . ' ' . gmdate( 'j M Y', strtotime( $to . ' 12:00' ) );
	}
	$h = '<div class="tb-season tb-' . ( $winter ? 'winter' : 'summer' ) . '">';
	if ( '' !== $label || '' !== $span ) {
		$h .= '<div class="tb-sk"><b>' . esc_html( $label ) . '</b><span>' . esc_html( $span ) . '</span></div>';
	}
	$cell = function ( $num, $unit, $what, $sub = '' ) {
		return '<div><b>' . esc_html( $num ) . ( $unit ? '<small>' . esc_html( $unit ) . '</small>' : '' ) . '</b><i>' . esc_html( $what ) . '</i>' . ( '' !== $sub ? '<em>' . esc_html( $sub ) . '</em>' : '' ) . '</div>';
	};
	$h .= '<div class="tb-sn">';
	$h .= $cell( tourbook_num( $s['tours'] ), '', _n( 'tour', 'tours', $s['tours'], 'tourbook' ) );
	$h .= $cell( tourbook_num( $s['vert'] ), 'm', __( 'vertical', 'tourbook' ) );
	$h .= $cell( tourbook_num( $s['summits'] ), '', _n( 'summit', 'summits', $s['summits'], 'tourbook' ) );
	if ( $top ) {
		$h .= $cell( tourbook_num( $top['high'] ), 'm', __( 'highest', 'tourbook' ), $top['name'] );
	} else {
		$h .= $cell( '–', '', __( 'highest', 'tourbook' ) );
	}
	$h .= '</div>';
	$lines = array();
	if ( 'nolio' === $a['whole'] ) {
		$groups = array();
		if ( $a['nolio_ski'] ) {
			$groups['ski'] = $a['ski_label'];
		}
		if ( $a['nolio_run'] ) {
			$groups['run'] = $a['run_label'];
		}
		foreach ( $groups as $g => $lab ) {
			$t = tourbook_nolio_totals( $from, $to, $g );
			if ( ! $t || empty( $t['n'] ) ) {
				continue;
			}
			$bits = array();
			if ( 'ski' === $g ) {
				/* translators: %s: number of days */
				$bits[] = sprintf( _n( '%s day', '%s days', $t['days'], 'tourbook' ), tourbook_num( $t['days'] ) );
			} else {
				/* translators: %s: number of runs */
				$bits[] = sprintf( _n( '%s run', '%s runs', $t['n'], 'tourbook' ), tourbook_num( $t['n'] ) );
				if ( $t['km'] ) {
					$bits[] = tourbook_num( $t['km'] ) . ' km';
				}
			}
			if ( $t['vert'] ) {
				$bits[] = tourbook_num( $t['vert'] ) . ' m';
			}
			$lines[] = array( $lab, $bits, 'ski' === $g ? 'tb-winter' : 'tb-summer' );
		}
		if ( ! $lines && class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->editor ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			$h .= '<p class="tb-snote">' . esc_html( tourbook_nolio_settings()['token'] ? __( 'Nolio numbers are being read. They show up within a few minutes.', 'tourbook' ) : __( 'Add a Nolio key under Tour book → Settings for these lines.', 'tourbook' ) ) . '</p>';
		}
	} elseif ( 'manual' === $a['whole'] ) {
		$bits = array();
		$days = (int) preg_replace( '/\D/', '', (string) $a['whole_days'] );
		$vert = (int) preg_replace( '/\D/', '', (string) $a['whole_vert'] );
		if ( $days ) {
			/* translators: %s: number of days */
			$bits[] = sprintf( _n( '%s day', '%s days', $days, 'tourbook' ), tourbook_num( $days ) );
		}
		if ( $vert ) {
			$bits[] = tourbook_num( $vert ) . ' m';
		}
		if ( '' !== trim( (string) $a['whole_text'] ) ) {
			$bits[] = trim( (string) $a['whole_text'] );
		}
		if ( $bits ) {
			$lines[] = array( $a['whole_label'], $bits, '' );
		}
	}
	if ( $lines ) {
		$h .= '<div class="tb-wholes">';
		foreach ( $lines as $l ) {
			$h .= '<div class="tb-whole ' . esc_attr( $l[2] ) . '"><b>' . esc_html( $l[0] ) . '</b><span>' . esc_html( implode( ' · ', $l[1] ) ) . '</span></div>';
		}
		$h .= '</div>';
		if ( $a['note'] ) {
			$h .= '<p class="tb-snote">' . esc_html( 'nolio' === $a['whole'] ? __( 'numbers above: tours in the book. lines below: every session of the season, also short training laps.', 'tourbook' ) : __( 'numbers above: tours in the book. whole season also counts short training laps.', 'tourbook' ) ) . '</p>';
		}
	}
	return $h . '</div>';
}

/** Featured tour: one big card, the latest tour (optionally of one activity) or a chosen one. */
function tourbook_feature_html( $id = 0, $activity = '', $label = '', $intro = true, $more_url = '', $more_label = '', $strip = true, $size = 'large' ) {
	$t = null;
	$id = (int) $id;
	if ( $id && 'tour' === get_post_type( $id ) && 'publish' === get_post_status( $id ) && ! post_password_required( $id ) ) {
		$t = tourbook_tour( $id );
	}
	if ( ! $t ) {
		$id    = 0;
		$latest = tourbook_tours( array( 'activity' => $activity, 'limit' => 1 ) );
		$t     = $latest ? $latest[0] : null;
	}
	if ( ! $t ) {
		return '<p class="tb-empty">' . esc_html__( 'No tours published yet.', 'tourbook' ) . '</p>';
	}
	$label = trim( (string) $label );
	if ( '' === $label ) {
		$label = $id ? __( 'featured tour', 'tourbook' ) : __( 'latest tour', 'tourbook' );
	}
	$text = '';
	if ( $intro ) {
		$text = tourbook_intro_text( $t['id'] );
		if ( function_exists( 'mb_strlen' ) && mb_strlen( $text ) > 220 ) {
			$text = rtrim( mb_substr( $text, 0, 210 ), " ,.;:" ) . '…';
		}
	}
	$more = '';
	$url  = esc_url( (string) $more_url );
	if ( $url ) {
		$more = '<a class="tb-morelink" href="' . $url . '">' . esc_html( '' !== trim( (string) $more_label ) ? $more_label : __( 'open the tour book', 'tourbook' ) ) . ' <span aria-hidden="true">→</span></a>';
	}
	$cls = 'tb-feature' . ( $strip ? '' : ' tb-nostrip' ) . ( 'small' === $size ? ' tb-feature-sm' : '' );
	return '<div class="' . $cls . '">' . tourbook_card( $t, $label, $text ) . $more . '</div>';
}

/** Summit register: searchable list of summits with height, region, ascents and last date. */
function tourbook_register_html( $limit = 6, $search = true, $title = '' ) {
	$rows = tourbook_peak_rows();
	if ( ! $rows ) {
		return '<p class="tb-empty">' . esc_html__( 'No summits in the register yet.', 'tourbook' ) . '</p>';
	}
	$limit = max( 0, (int) $limit );
	$total = count( $rows );
	$sum   = array_sum( array_column( $rows, 'count' ) );
	$title = '' !== trim( (string) $title ) ? $title : __( 'summit register', 'tourbook' );
	$info = tourbook_count( $total, 'summit' ) . ' · ' . tourbook_count( $sum, 'ascent' );
	$h    = '<div class="tb-reg" data-limit="' . esc_attr( $limit ) . '" data-total="' . esc_attr( $total ) . '">';
	$h   .= '<div class="tb-rk"><b>' . esc_html( $title ) . '</b><span class="tb-rinfo" data-all="' . esc_attr( $info ) . '" data-of="' . esc_attr__( '%1$s of %2$s', 'tourbook' ) . '">' . esc_html( $info ) . '</span></div>';
	if ( $search && $total > 1 ) {
		$h .= '<label class="tb-rs"><svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="6" cy="6" r="4.5"/><path d="M9.5 9.5 13 13"/></svg>';
		$h .= '<span class="screen-reader-text">' . esc_html__( 'Search a summit or region', 'tourbook' ) . '</span><input type="search" autocomplete="off" placeholder="' . esc_attr__( 'search a summit or region', 'tourbook' ) . '"></label>';
	}
	if ( $total > 1 ) {
		$h   .= '<div class="tb-rt" role="group" aria-label="' . esc_attr__( 'Sort summits', 'tourbook' ) . '">';
		$sorts = array(
			'height' => __( 'highest', 'tourbook' ),
			'last'   => __( 'recent', 'tourbook' ),
			'count'  => __( 'most climbed', 'tourbook' ),
			'name'   => __( 'a–z', 'tourbook' ),
		);
		foreach ( $sorts as $k => $v ) {
			$on = 'height' === $k;
			$h .= '<button type="button" data-k="' . esc_attr( $k ) . '"' . ( $on ? ' class="is-on"' : '' ) . ' aria-pressed="' . ( $on ? 'true' : 'false' ) . '">' . esc_html( $v ) . '</button>';
		}
		$h .= '</div>';
	}
	$h .= '<ol>';
	foreach ( $rows as $i => $r ) {
		$name   = $r['url'] ? '<a class="tb-rn" href="' . esc_url( $r['url'] ) . '">' . esc_html( $r['name'] ) . '</a>' : '<span class="tb-rn">' . esc_html( $r['name'] ) . '</span>';
		$kind   = '' === $r['winter'] ? '' : '<span class="' . ( $r['winter'] ? 'tb-kw">' . esc_html__( 'ski', 'tourbook' ) : 'tb-ks">' . esc_html__( 'summer', 'tourbook' ) ) . '</span>';
		$last   = $r['last'] ? strtotime( $r['last'] . ' 12:00' ) : 0;
		$search = remove_accents( strtolower( $r['name'] . ' ' . $r['region'] ) );
		$h     .= '<li data-height="' . esc_attr( $r['height'] ) . '" data-last="' . esc_attr( $r['last'] ) . '" data-count="' . esc_attr( $r['count'] ) . '" data-name="' . esc_attr( remove_accents( strtolower( $r['name'] ) ) ) . '" data-q="' . esc_attr( $search ) . '"' . ( $limit && $i >= $limit ? ' class="tb-over"' : '' ) . '>';
		$h     .= $name . '<span class="tb-rh">' . ( $r['height'] ? esc_html( tourbook_num( $r['height'] ) ) . ' m' : '–' ) . '</span>';
		$h     .= '<span class="tb-rm">' . ( $r['region'] ? '<span>' . esc_html( $r['region'] ) . '</span>' : '' ) . $kind . '<span class="tb-rc">' . esc_html( $r['count'] ) . '×' . ( $last ? ' · ' . esc_html__( 'last', 'tourbook' ) . ' ' . esc_html( tourbook_date_ts( $last ) ) : '' ) . '</span></span></li>';
	}
	$h .= '</ol><p class="tb-empty tb-rnone" hidden>' . esc_html__( 'No summit matches.', 'tourbook' ) . '</p>';
	if ( $limit && $total > $limit ) {
		/* translators: %s: number of summits */
		$h .= '<button type="button" class="tb-more" aria-expanded="false">' . esc_html( sprintf( __( 'show all %s summits', 'tourbook' ), tourbook_num( $total ) ) ) . '</button>';
	}
	return $h . '</div>';
}

/**
 * Homepage teaser: heading, one line, the latest (or a chosen) tour with photo, small title and
 * kicker, and a quiet link to the tour book. No legend line, no intro text.
 */
function tourbook_teaser_html( $a ) {
	$a    = wp_parse_args(
		$a,
		array(
			'heading'    => 'tour book',
			'text'       => '',
			'tour'       => 0,
			'activity'   => '',
			'label'      => '',
			'url'        => '',
			'link_text'  => 'open the tour book',
			'photo'      => true,
			'top'        => 56,
			'gap'        => 18,
			'ratio'      => '4/3',
			'inline'     => true, // Elementor sets the spacing itself (responsive), the shortcode inline.
		)
	);
	$ratios = array( '4/3', '3/2', '1/1', '4/5', '16/9' );
	$ratio  = in_array( $a['ratio'], $ratios, true ) ? $a['ratio'] : '4/3';
	$style  = sprintf( '--tb-top:%dpx;--tb-hgap:%dpx;--tb-ratio:%s', max( 0, min( 200, (int) $a['top'] ) ), max( 0, min( 100, (int) $a['gap'] ) ), str_replace( '/', ' / ', $ratio ) );
	$card = tourbook_feature_html( (int) $a['tour'], (string) $a['activity'], (string) $a['label'], false, (string) $a['url'], (string) $a['link_text'], false, 'small' );
	$card = str_replace( 'class="tb-feature ', 'class="tb-feature tb-teaser-card' . ( $a['photo'] ? '' : ' tb-nophoto' ) . ' ', $card );
	if ( '' !== trim( (string) $a['text'] ) ) {
		// Own text under the tour title, above the link.
		$card = preg_replace( '/<span class="tb-cstrip">/', '<span class="tb-cintro">' . str_replace( '$', '&#36;', esc_html( trim( (string) $a['text'] ) ) ) . '</span><span class="tb-cstrip">', $card, 1 );
	}
	$h    = '<div class="tb-teaser"' . ( $a['inline'] ? ' style="' . esc_attr( $style ) . '"' : '' ) . '>';
	if ( '' !== trim( (string) $a['heading'] ) ) {
		$h .= '<h2 class="tb-teaser-h">' . esc_html( $a['heading'] ) . '</h2>';
	}
	return $h . $card . '</div>';
}
