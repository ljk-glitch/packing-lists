<?php
/**
 * Tour page layout settings (Tour book → Tour pages): content widths, side padding per device, story line
 * spacing, profile height, the page layout of tours (Elementor "Full Width" so the global footer shows),
 * the "back to tour book" link and the /tourbook → /tour-book/ redirect. Everything is an option, so the
 * plugin does not have to be changed to adjust sizes.
 */

defined( 'ABSPATH' ) || exit;

function tourbook_design_defaults() {
	return array(
		'text'       => 640, // Text, hero photo, stats, footer width (px).
		'wide'       => 850, // Photo mosaics, maps, elevation profiles (px).
		'pad'        => 24,  // Side padding, desktop.
		'pad_t'      => 24,  // Tablet (≤ 1024 px).
		'pad_m'      => 20,  // Phone (≤ 767 px).
		'lh'         => 1.75, // Line height of the story text.
		'prof_h'     => 260, // Elevation profile height, desktop (px). 200 before 1.3.40.
		'prof_h_m'   => 240, // Elevation profile height, phone.
		'map_h'      => 460, // Route map height, desktop.
		'map_h_m'    => 340, // Route map height, phone.
		'editor_extras' => 1, // Tour editor extras: size presets, editor look, Day label style, lock check. Off = the plain WordPress editor.
		'layout'     => 'elementor_header_footer', // Page layout of tours: elementor_header_footer | elementor_canvas | default.
		'back_text'  => '← back to tour book',
		'back_url'   => '',
		'date_fmt'   => 'j M Y',  // One date format everywhere (PHP date format).
		'lbl_turned' => 'Turned back',
		'lbl_short'  => 'Cut short',
		'lbl_changed' => 'Changed plan',
		'lbl_after'  => 'after reaching %s', // Added when the tour has a summit. Empty = left out.
		'webp'       => 1,    // Photos as WebP.
		'img_max'    => 3000, // Longest side of the biggest copy (px).
		'webp_q'     => 88,   // WebP quality (40-100).
		'topo'       => array(), // Topo line colour per activity (hex), only the ones changed; see tourbook_topo_colour().
		'redirect'   => 1,
		'redirect_from' => 'tourbook',
		'redirect_to'   => '/tour-book/',
	);
}

/** One design value (or all of them), with the defaults filled in. */
function tourbook_design( $key = '' ) {
	static $cache = null;
	if ( null === $cache ) {
		$cache = wp_parse_args( (array) get_option( 'tourbook_design', array() ), tourbook_design_defaults() );
	}
	if ( '' === $key ) {
		return $cache;
	}
	return isset( $cache[ $key ] ) ? $cache[ $key ] : null;
}

/** The tour editor extras are on (Tour book → Tour pages). */
function tourbook_editor_extras() {
	return (bool) tourbook_design( 'editor_extras' );
}

/** The page template to give tours. */
function tourbook_layout_template() {
	$l = tourbook_design( 'layout' );
	return in_array( $l, array( 'elementor_header_footer', 'elementor_canvas', 'default' ), true ) ? $l : 'elementor_header_footer';
}

/** Default topo line colour of an activity: rides battleship grey, winter blue, everything else summer red. */
function tourbook_topo_default( $activity ) {
	if ( 'ride' === $activity ) {
		return '#848482';
	}
	return function_exists( 'tourbook_is_winter' ) && tourbook_is_winter( $activity ) ? '#2f5d9e' : '#b4532a';
}

/** Topo line colour of an activity: the colour set in Tour book → Tour pages, else the default. */
function tourbook_topo_colour( $activity ) {
	$set = tourbook_design( 'topo' );
	if ( is_array( $set ) && isset( $set[ $activity ] ) && is_string( $set[ $activity ] ) && preg_match( '/^#[0-9a-f]{6}$/', $set[ $activity ] ) ) {
		return $set[ $activity ];
	}
	return tourbook_topo_default( $activity );
}

/** CSS rules for the topo line colours (one per activity). Only hex colours and sanitised class names go in. */
function tourbook_topo_css() {
	$css = '';
	foreach ( array_keys( tourbook_activities() ) as $a ) {
		$c    = sanitize_html_class( $a );
		$css .= 'body .tb-title.tb-act-' . $c . ',body .tb-strip.tb-act-' . $c . '{--tb-rule:' . tourbook_topo_colour( $a ) . '}'; // the facts strip lines follow the topo colour (1.3.86)
	}
	return $css;
}

/** Sanitise the settings form. */
function tourbook_design_sanitize( $in ) {
	$d   = tourbook_design_defaults();
	$int = function ( $k, $min, $max ) use ( $in, $d ) {
		return isset( $in[ $k ] ) && is_numeric( $in[ $k ] ) ? max( $min, min( $max, (int) $in[ $k ] ) ) : $d[ $k ];
	};
	$out = array(
		'text'     => $int( 'text', 320, 1400 ),
		'wide'     => $int( 'wide', 320, 1600 ),
		'pad'      => $int( 'pad', 0, 120 ),
		'pad_t'    => $int( 'pad_t', 0, 120 ),
		'pad_m'    => $int( 'pad_m', 0, 80 ),
		'prof_h'   => $int( 'prof_h', 120, 600 ),
		'prof_h_m' => $int( 'prof_h_m', 120, 600 ),
		'map_h'    => $int( 'map_h', 200, 900 ),
		'map_h_m'  => $int( 'map_h_m', 200, 900 ),
		'lh'       => isset( $in['lh'] ) && is_numeric( $in['lh'] ) ? max( 1.2, min( 2.4, round( (float) $in['lh'], 2 ) ) ) : $d['lh'],
		'layout'   => isset( $in['layout'] ) && in_array( $in['layout'], array( 'elementor_header_footer', 'elementor_canvas', 'default' ), true ) ? $in['layout'] : $d['layout'],
		'back_text' => isset( $in['back_text'] ) ? trim( sanitize_text_field( $in['back_text'] ) ) : $d['back_text'],
		'back_url' => isset( $in['back_url'] ) ? esc_url_raw( trim( (string) $in['back_url'] ), array( 'http', 'https' ) ) : '',
		'date_fmt' => isset( $in['date_fmt'] ) && in_array( $in['date_fmt'], array( 'j F Y', 'j M Y', 'd.m.Y', 'd.m.y', 'Y-m-d' ), true ) ? $in['date_fmt'] : $d['date_fmt'],
		'lbl_turned' => isset( $in['lbl_turned'] ) && '' !== trim( $in['lbl_turned'] ) ? sanitize_text_field( $in['lbl_turned'] ) : $d['lbl_turned'],
		'lbl_short' => isset( $in['lbl_short'] ) && '' !== trim( $in['lbl_short'] ) ? sanitize_text_field( $in['lbl_short'] ) : $d['lbl_short'],
		'lbl_changed' => isset( $in['lbl_changed'] ) && '' !== trim( $in['lbl_changed'] ) ? sanitize_text_field( $in['lbl_changed'] ) : $d['lbl_changed'],
		'lbl_after' => isset( $in['lbl_after'] ) ? sanitize_text_field( $in['lbl_after'] ) : $d['lbl_after'],
		'editor_extras' => empty( $in['editor_extras'] ) ? 0 : 1,
		'webp'     => empty( $in['webp'] ) ? 0 : 1,
		'img_max'  => $int( 'img_max', 800, 8000 ),
		'webp_q'   => $int( 'webp_q', 40, 100 ),
		'redirect' => empty( $in['redirect'] ) ? 0 : 1,
		'redirect_from' => isset( $in['redirect_from'] ) ? trim( preg_replace( '#[^a-z0-9/_-]#', '', strtolower( (string) $in['redirect_from'] ) ), '/' ) : $d['redirect_from'],
		'redirect_to' => isset( $in['redirect_to'] ) ? tourbook_local_path( (string) $in['redirect_to'] ) : $d['redirect_to'],
	);
	$out['topo'] = array();
	foreach ( array_keys( tourbook_activities() ) as $a ) {
		$c = isset( $in['topo'][ $a ] ) && is_string( $in['topo'][ $a ] ) ? strtolower( trim( $in['topo'][ $a ] ) ) : '';
		if ( preg_match( '/^#[0-9a-f]{6}$/', $c ) && $c !== tourbook_topo_default( $a ) ) {
			$out['topo'][ $a ] = $c; // Only changed colours are stored; the rest follow the defaults.
		}
	}
	if ( $out['wide'] < $out['text'] ) {
		$out['wide'] = $out['text'];
	}
	return $out;
}

/** A site-internal path like /tour-book/ (never a full URL, so the redirect cannot leave the site). */
function tourbook_local_path( $p ) {
	$p = '/' . ltrim( preg_replace( '#[^A-Za-z0-9/_\-.]#', '', $p ), '/' );
	return '/' === $p ? '/tour-book/' : $p;
}

/* ---------- CSS variables ---------- */

add_action(
	'wp_head',
	function () {
		$d   = tourbook_design();
		$css = sprintf(
			':root{--tb-text:%dpx;--tb-wide:%dpx;--tb-pad:%dpx;--tb-lh:%s;--tb-prof-h:%dpx;--tb-prof-h-m:%dpx;--tb-map-h:%dpx;--tb-map-h-m:%dpx}@media(max-width:1024px){:root{--tb-pad:%dpx}}@media(max-width:767px){:root{--tb-pad:%dpx}}',
			$d['text'],
			$d['wide'],
			$d['pad'],
			rtrim( rtrim( number_format( (float) $d['lh'], 2, '.', '' ), '0' ), '.' ),
			$d['prof_h'],
			$d['prof_h_m'],
			$d['map_h'],
			$d['map_h_m'],
			$d['pad_t'],
			$d['pad_m']
		);
		$css .= tourbook_topo_css();
		echo '<style id="tourbook-design">' . $css . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- numbers only.
	},
	4
);

/** Image attributes of the big photo on top of a tour: the LCP image, so loaded first and sized right. */
function tourbook_hero_attr( $attachment_id, $tour_id ) {
	$text = (int) tourbook_design( 'text' );
	$pad  = (int) tourbook_design( 'pad' );
	return array(
		'sizes'         => '(max-width: ' . ( $text + 2 * $pad ) . 'px) 100vw, ' . $text . 'px',
		'loading'       => 'eager',
		'fetchpriority' => 'high',
		'decoding'      => 'async',
		'alt'           => tourbook_photo_alt( $attachment_id, $tour_id ),
	);
}

/* ---------- Back link and related tours ---------- */

/** "← back to tour book" link. Text and address default to Tour book → Tour pages. */
function tourbook_back_link( $text = '', $url = '' ) {
	$text = '' !== trim( $text ) ? $text : (string) tourbook_design( 'back_text' );
	$url  = '' !== trim( $url ) ? $url : (string) tourbook_design( 'back_url' );
	$url  = '' !== $url ? $url : tourbook_overview_url();
	if ( '' === trim( $text ) ) {
		return '';
	}
	return '<p class="tb-back"><a href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a></p>';
}

/**
 * Other tours worth a link from this one: other ascents of the same summit, other tours in the same
 * region, other race reports. Only groups that have something are shown, at most 3 links each; nothing at
 * all while there are few tours.
 */
function tourbook_related( $t ) {
	$out = array();
	$all = tourbook_tours();
	$me  = (int) $t['id'];
	$link = function ( $x ) {
		return array( 'title' => $x['title'], 'url' => $x['url'], 'date' => $x['date'] );
	};
	if ( tourbook_is_race( $t ) ) {
		$list = array();
		foreach ( $all as $x ) {
			if ( $x['id'] !== $me && tourbook_is_race( $x ) ) {
				$list[] = $link( $x );
			}
		}
		if ( $list ) {
			$out[ __( 'more race reports', 'tourbook' ) ] = array_slice( $list, 0, 3 );
		}
		return apply_filters( 'tourbook_related', $out, $t );
	}
	$used = array( $me );
	foreach ( (array) $t['peaks'] as $p ) {
		if ( ! is_object( $p ) ) {
			continue;
		}
		$list = array();
		foreach ( $all as $x ) {
			if ( ! in_array( $x['id'], $used, true ) && ! tourbook_is_race( $x ) && in_array( $p->term_id, wp_list_pluck( (array) $x['peaks'], 'term_id' ), true ) ) {
				$list[]  = $link( $x );
				$used[]  = $x['id'];
			}
		}
		if ( $list ) {
			/* translators: %s: summit name */
			$out[ sprintf( __( 'other ascents of %s', 'tourbook' ), tourbook_lc( $p->name ) ) ] = array_slice( $list, 0, 3 );
		}
	}
	$region = trim( (string) $t['region'] );
	if ( '' !== $region ) {
		$list = array();
		foreach ( $all as $x ) {
			if ( ! in_array( $x['id'], $used, true ) && ! tourbook_is_race( $x ) && 0 === strcasecmp( trim( (string) $x['region'] ), $region ) ) {
				$list[] = $link( $x );
			}
		}
		if ( $list ) {
			/* translators: %s: region */
			$out[ sprintf( __( 'more in %s', 'tourbook' ), tourbook_lc( $region ) ) ] = array_slice( $list, 0, 3 );
		}
	}
	return apply_filters( 'tourbook_related', $out, $t );
}

function tourbook_related_html( $t ) {
	$groups = tourbook_related( $t );
	if ( ! $groups || count( $groups, COUNT_RECURSIVE ) - count( $groups ) < 1 ) {
		return '';
	}
	$h = '<nav class="tb-related" aria-label="' . esc_attr__( 'Related tours', 'tourbook' ) . '">';
	foreach ( $groups as $label => $links ) {
		$h .= '<h2>' . esc_html( $label ) . '</h2><ul>';
		foreach ( $links as $l ) {
			$h .= '<li><a href="' . esc_url( $l['url'] ) . '">' . esc_html( $l['title'] ) . '</a>' . ( $l['date'] ? ' <span>' . esc_html( tourbook_date( $l['date'] ) ) . '</span>' : '' ) . '</li>';
		}
		$h .= '</ul>';
	}
	return $h . '</nav>';
}

/* ---------- Redirect /tourbook → /tour-book/ ---------- */

add_action(
	'init',
	function () {
		$d = tourbook_design();
		if ( empty( $d['redirect'] ) || is_admin() || empty( $_SERVER['REQUEST_URI'] ) ) {
			return;
		}
		$path = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$req  = wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$rel  = trim( substr( (string) $req, strlen( (string) $path ) ), '/' );
		if ( '' !== $d['redirect_from'] && 0 === strcasecmp( $rel, $d['redirect_from'] ) && ( ! isset( $_SERVER['REQUEST_METHOD'] ) || in_array( $_SERVER['REQUEST_METHOD'], array( 'GET', 'HEAD' ), true ) ) ) {
			$qs = isset( $_SERVER['QUERY_STRING'] ) && '' !== $_SERVER['QUERY_STRING'] ? '?' . wp_unslash( $_SERVER['QUERY_STRING'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			wp_safe_redirect( home_url( $d['redirect_to'] ) . ( $qs ? wp_kses( $qs, array() ) : '' ), 301, 'Tour book' );
			exit;
		}
	},
	1
);

/* ---------- Settings page ---------- */

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'edit.php?post_type=tour', __( 'Tour pages', 'tourbook' ), __( 'Tour pages', 'tourbook' ), 'manage_options', 'tourbook-design', 'tourbook_design_page' );
	}
);

function tourbook_design_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$msg = '';
	if ( isset( $_POST['tourbook_design_save'] ) && check_admin_referer( 'tourbook_design' ) ) {
		update_option( 'tourbook_design', tourbook_design_sanitize( wp_unslash( $_POST ) ), false ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$msg = __( 'Saved. New values show on the website at once (clear the cache plugin, if any).', 'tourbook' );
	}
	if ( isset( $_POST['tourbook_layout_apply'] ) && check_admin_referer( 'tourbook_design' ) ) {
		update_option( 'tourbook_design', tourbook_design_sanitize( wp_unslash( $_POST ) ), false ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		/* translators: %d: number of tours */
		$msg = sprintf( __( 'Page layout set on %d tours.', 'tourbook' ), tourbook_apply_layout_to_tours_fresh() );
	}
	$d = wp_parse_args( (array) get_option( 'tourbook_design', array() ), tourbook_design_defaults() );
	$num = function ( $k, $label, $unit = 'px', $step = 1, $help = '' ) use ( $d ) {
		echo '<tr><th scope="row"><label for="tbd_' . esc_attr( $k ) . '">' . esc_html( $label ) . '</label></th><td><input id="tbd_' . esc_attr( $k ) . '" name="' . esc_attr( $k ) . '" type="number" step="' . esc_attr( $step ) . '" class="small-text" value="' . esc_attr( $d[ $k ] ) . '"> ' . esc_html( $unit ) . ( $help ? '<p class="description">' . esc_html( $help ) . '</p>' : '' ) . '</td></tr>';
	};
	echo '<div class="wrap"><h1>' . esc_html__( 'Tour pages', 'tourbook' ) . '</h1>';
	if ( $msg ) {
		echo '<div class="notice notice-info"><p>' . esc_html( $msg ) . '</p></div>';
	}
	echo '<form method="post">';
	wp_nonce_field( 'tourbook_design' );
	echo '<h2>' . esc_html__( 'Widths', 'tourbook' ) . '</h2><table class="form-table"><tbody>';
	$num( 'text', __( 'Text column', 'tourbook' ), 'px', 10, __( 'Text, top photo, stats, facts and footer.', 'tourbook' ) );
	$num( 'wide', __( 'Wide column', 'tourbook' ), 'px', 10, __( 'Photo mosaics, maps and elevation profiles. They are centred and wider than the text.', 'tourbook' ) );
	$num( 'pad', __( 'Side space, desktop', 'tourbook' ) );
	$num( 'pad_t', __( 'Side space, tablet', 'tourbook' ) );
	$num( 'pad_m', __( 'Side space, phone', 'tourbook' ) );
	echo '</tbody></table><h2>' . esc_html__( 'Text and route', 'tourbook' ) . '</h2><table class="form-table"><tbody>';
	$num( 'lh', __( 'Line height of the story', 'tourbook' ), '×', 0.05, __( 'e.g. 1.75. Bigger = airier.', 'tourbook' ) );
	$num( 'prof_h', __( 'Elevation profile height, desktop', 'tourbook' ) );
	$num( 'prof_h_m', __( 'Elevation profile height, phone', 'tourbook' ) );
	$num( 'map_h', __( 'Route map height, desktop', 'tourbook' ) );
	$num( 'map_h_m', __( 'Route map height, phone', 'tourbook' ) );
	echo '<tr><th scope="row"><label for="tbd_back_text">' . esc_html__( 'Link at the bottom', 'tourbook' ) . '</label></th><td><input id="tbd_back_text" name="back_text" class="regular-text" value="' . esc_attr( $d['back_text'] ) . '"><br><input name="back_url" class="regular-text" placeholder="' . esc_attr( tourbook_overview_url() ) . '" value="' . esc_attr( $d['back_url'] ) . '"><p class="description">' . esc_html__( 'Text and address of the link back to the tour book (address empty = the overview page). Text empty = no link.', 'tourbook' ) . '</p></td></tr>';
	echo '<tr><th scope="row">' . esc_html__( 'Tour editor extras', 'tourbook' ) . '</th><td><label><input type="checkbox" name="editor_extras" value="1"' . checked( $d['editor_extras'], 1, false ) . '> ' . esc_html__( 'Size presets XS to XXL, the report look in the editor, the Day label style and the lock check', 'tourbook' ) . '</label><p class="description">' . esc_html__( 'Switch off to get the plain WordPress editor in tours (to find out whether one of these extras gets in the way of writing).', 'tourbook' ) . '</p></td></tr>';
	echo '</tbody></table><h2>' . esc_html__( 'Topo line colour of the tour title', 'tourbook' ) . '</h2><table class="form-table"><tbody>';
	foreach ( tourbook_activities() as $a => $label ) {
		$cur = tourbook_topo_colour( $a );
		if ( ! empty( $d['topo'][ $a ] ) && preg_match( '/^#[0-9a-f]{6}$/', (string) $d['topo'][ $a ] ) ) {
			$cur = $d['topo'][ $a ];
		}
		echo '<tr><th scope="row"><label for="tbd_topo_' . esc_attr( $a ) . '">' . esc_html( $label ) . '</label></th><td><input id="tbd_topo_' . esc_attr( $a ) . '" name="topo[' . esc_attr( $a ) . ']" type="color" value="' . esc_attr( $cur ) . '"> <span class="description">' . esc_html( sprintf( /* translators: %s: hex colour */ __( 'Default %s', 'tourbook' ), tourbook_topo_default( $a ) ) ) . '</span></td></tr>';
	}
	echo '</tbody></table><h2>' . esc_html__( 'Photos', 'tourbook' ) . '</h2><table class="form-table"><tbody>';
	echo '<tr><th scope="row">' . esc_html__( 'WebP', 'tourbook' ) . '</th><td><label><input type="checkbox" name="webp" value="1"' . checked( $d['webp'], 1, false ) . '> ' . esc_html__( 'Save new photos as WebP (JPEG and HEIC; PNG stays as it is)', 'tourbook' ) . '</label><p class="description">' . esc_html( wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ? __( 'This server can write WebP.', 'tourbook' ) : __( 'This server cannot write WebP, so photos stay as they are.', 'tourbook' ) ) . '</p></td></tr>';
	$num( 'img_max', __( 'Longest side of the biggest copy', 'tourbook' ), 'px', 100, __( 'Bigger photos are scaled down to this when uploaded; this is also the copy the big view opens. Smaller sizes for phones are made automatically.', 'tourbook' ) );
	$num( 'webp_q', __( 'WebP quality', 'tourbook' ), '%', 1, __( '88 is hard to tell from the original. Lower = smaller files.', 'tourbook' ) );
	echo '</tbody></table><h2>' . esc_html__( 'Dates and wording', 'tourbook' ) . '</h2><table class="form-table"><tbody>';
	echo '<tr><th scope="row"><label for="tbd_date_fmt">' . esc_html__( 'Date format', 'tourbook' ) . '</label></th><td><select id="tbd_date_fmt" name="date_fmt">';
	foreach ( array( 'j F Y', 'j M Y', 'd.m.Y', 'd.m.y', 'Y-m-d' ) as $f ) {
		echo '<option value="' . esc_attr( $f ) . '"' . selected( $d['date_fmt'], $f, false ) . '>' . esc_html( gmdate( $f, strtotime( '2026-12-05 12:00' ) ) ) . '</option>';
	}
	echo '</select><p class="description">' . esc_html__( 'Used for every date in the tour book: strips, cards, lists, previous/next.', 'tourbook' ) . '</p></td></tr>';
	foreach ( array( 'lbl_turned' => __( 'Badge: turned back', 'tourbook' ), 'lbl_short' => __( 'Badge: cut short', 'tourbook' ), 'lbl_changed' => __( 'Badge: changed plan', 'tourbook' ) ) as $k => $l ) {
		echo '<tr><th scope="row"><label for="tbd_' . esc_attr( $k ) . '">' . esc_html( $l ) . '</label></th><td><input id="tbd_' . esc_attr( $k ) . '" name="' . esc_attr( $k ) . '" class="regular-text" value="' . esc_attr( $d[ $k ] ) . '"></td></tr>';
	}
	echo '<tr><th scope="row"><label for="tbd_lbl_after">' . esc_html__( 'Added after a summit', 'tourbook' ) . '</label></th><td><input id="tbd_lbl_after" name="lbl_after" class="regular-text" value="' . esc_attr( $d['lbl_after'] ) . '"><p class="description">' . esc_html__( 'Used when a tour that did not go as planned reached a summit: "Cut short after reaching Pizzo Lucendro". %s is the summit. Empty = never add it. Each tour can still use its own text in Tour details.', 'tourbook' ) . '</p></td></tr>';
	echo '</tbody></table><h2>' . esc_html__( 'Page layout of tours', 'tourbook' ) . '</h2><table class="form-table"><tbody><tr><th scope="row">' . esc_html__( 'New and imported tours', 'tourbook' ) . '</th><td>';
	foreach ( array(
		'elementor_header_footer' => __( 'Elementor Full Width: shows the global header and footer (recommended)', 'tourbook' ),
		'elementor_canvas'        => __( 'Elementor Canvas: no header, no footer', 'tourbook' ),
		'default'                 => __( 'Theme default', 'tourbook' ),
	) as $v => $l ) {
		echo '<label><input type="radio" name="layout" value="' . esc_attr( $v ) . '"' . checked( $d['layout'], $v, false ) . '> ' . esc_html( $l ) . '</label><br>';
	}
	echo '<p><button class="button" name="tourbook_layout_apply" value="1">' . esc_html__( 'Save and set this layout on all existing tours', 'tourbook' ) . '</button></p></td></tr></tbody></table>';
	echo '<h2>' . esc_html__( 'Redirect', 'tourbook' ) . '</h2><table class="form-table"><tbody><tr><th scope="row">' . esc_html__( 'Permanent redirect (301)', 'tourbook' ) . '</th><td><label><input type="checkbox" name="redirect" value="1"' . checked( $d['redirect'], 1, false ) . '> ' . esc_html__( 'on', 'tourbook' ) . '</label> /<input name="redirect_from" class="regular-text" value="' . esc_attr( $d['redirect_from'] ) . '"> → <input name="redirect_to" class="regular-text" value="' . esc_attr( $d['redirect_to'] ) . '"><p class="description">' . esc_html__( 'Anyone opening the first address lands on the second (this site only).', 'tourbook' ) . '</p></td></tr></tbody></table>';
	echo '<p class="submit"><button class="button button-primary" name="tourbook_design_save" value="1">' . esc_html__( 'Save', 'tourbook' ) . '</button></p></form></div>';
}

/** Give every tour built with Elementor the chosen page layout (reads the saved option). Returns how many changed. */
function tourbook_apply_layout_to_tours_fresh() {
	$d   = wp_parse_args( (array) get_option( 'tourbook_design', array() ), tourbook_design_defaults() );
	$ids = get_posts( array( 'post_type' => 'tour', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_elementor_edit_mode', 'meta_value' => 'builder' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	$n   = 0;
	foreach ( $ids as $id ) {
		if ( get_post_meta( $id, '_wp_page_template', true ) !== $d['layout'] ) {
			update_post_meta( $id, '_wp_page_template', $d['layout'] );
			++$n;
		}
	}
	return $n;
}
