<?php
/**
 * Privacy settings (Tour book → Privacy): private places that are cut out of every route, public peak pages and
 * tours archive (off by default), cleaning of all photos and GPX files already on the site, and a check of the
 * report text for names of other people before a tour is published.
 */

defined( 'ABSPATH' ) || exit;

function tourbook_priv_defaults() {
	return array(
		'peaks'        => 0,   // Public peak pages (/peak/…).
		'archive'      => 0,   // Public tours archive (/tours/).
		'strip_all'    => 1,   // Remove location data from every new image upload, not only tour photos.
		'locs'         => '',  // Private places: "lat, lon, radius in m, label" per line.
		'radius'       => 500, // Radius when a line has none.
		'names_block'  => 1,   // Hold back publishing while the text has words that look like names.
		'names_ignore' => '',  // Capitalised words that are fine (places, brands), comma separated.
	);
}

function tourbook_priv( $key = '' ) {
	$o = wp_parse_args( (array) get_option( 'tourbook_priv', array() ), tourbook_priv_defaults() );
	return '' === $key ? $o : ( isset( $o[ $key ] ) ? $o[ $key ] : null );
}

/** Link to a peak page, or '' while peak pages are private (the name is then shown as plain text). */
function tourbook_peak_url( $term ) {
	if ( ! tourbook_priv( 'peaks' ) || ! is_object( $term ) ) {
		return '';
	}
	$u = get_term_link( $term );
	return is_wp_error( $u ) ? '' : (string) $u;
}

/* ---------- Public peak pages and tours archive ---------- */

/* Rewrites change when a switch changes: flush once, on the next page load. */
add_action(
	'init',
	function () {
		if ( get_option( 'tourbook_flush_rewrite' ) ) {
			delete_option( 'tourbook_flush_rewrite' );
			flush_rewrite_rules( false );
		}
	},
	99
);

/* While they are private, the old addresses lead to the tour book overview (a temporary redirect, so it is easy to undo). */
add_action(
	'init',
	function () {
		if ( is_admin() || empty( $_SERVER['REQUEST_URI'] ) || ( tourbook_priv( 'peaks' ) && tourbook_priv( 'archive' ) ) ) {
			return;
		}
		$base = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$req  = (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$rel  = trim( substr( $req, strlen( $base ) ), '/' );
		$hit  = ( ! tourbook_priv( 'archive' ) && ( 'tours' === $rel || 0 === strpos( $rel, 'tours/page/' ) || 0 === strpos( $rel, 'tours/feed' ) ) )
			|| ( ! tourbook_priv( 'peaks' ) && ( 'peak' === $rel || 0 === strpos( $rel, 'peak/' ) ) );
		if ( $hit && ( ! isset( $_SERVER['REQUEST_METHOD'] ) || in_array( $_SERVER['REQUEST_METHOD'], array( 'GET', 'HEAD' ), true ) ) ) {
			wp_safe_redirect( tourbook_overview_url(), 302, 'Tour book' );
			exit;
		}
	},
	2
);

add_filter(
	'wp_sitemaps_taxonomies',
	function ( $taxes ) {
		if ( ! tourbook_priv( 'peaks' ) ) {
			unset( $taxes['tour_peak'] );
		}
		return $taxes;
	}
);

/* ---------- Private places ---------- */

/** Parsed private places: [[lat, lon, radius_m], …]. */
function tourbook_private_places() {
	static $cache = array();
	$raw = (string) tourbook_priv( 'locs' ) . '|' . (int) tourbook_priv( 'radius' );
	if ( isset( $cache[ $raw ] ) ) {
		return $cache[ $raw ];
	}
	$out = array();
	foreach ( preg_split( '/\R/', (string) tourbook_priv( 'locs' ) ) as $line ) {
		$f = array_map( 'trim', preg_split( '/[;,]\s*/', trim( $line ) ) );
		if ( count( $f ) >= 2 && is_numeric( $f[0] ) && is_numeric( $f[1] ) && tourbook_point_ok( (float) $f[0], (float) $f[1] ) ) {
			$r     = isset( $f[2] ) && is_numeric( $f[2] ) ? (int) $f[2] : (int) tourbook_priv( 'radius' );
			$out[] = array( (float) $f[0], (float) $f[1], max( 50, min( 5000, $r ) ) );
		}
	}
	$cache[ $raw ] = $out;
	return $out;
}

/** Signature of the private places, part of the track signature so tracks are redone when they change. */
function tourbook_private_sig() {
	return md5( wp_json_encode( tourbook_private_places() ) );
}

/** Points that are not within the radius of a private place. Used for the map, the GPX download and map markers alike. */
function tourbook_private_filter( $pts ) {
	$places = tourbook_private_places();
	if ( ! $places ) {
		return $pts;
	}
	$out = array();
	foreach ( $pts as $p ) {
		$in = false;
		foreach ( $places as $pl ) {
			if ( tourbook_haversine( $pl[0], $pl[1], $p[0], $p[1] ) * 1000 < $pl[2] ) {
				$in = true;
				break;
			}
		}
		if ( ! $in ) {
			$out[] = $p;
		}
	}
	return $out;
}

/* ---------- Names in the text ---------- */

/** The words of a tour's public text that look like names of people (capitalised, not at the start of a sentence). */
function tourbook_name_suspects( $post_id, $content = null ) {
	$post_id = (int) $post_id;
	$text    = null === $content ? (string) get_post_field( 'post_content', $post_id ) : (string) $content;
	$el      = json_decode( (string) get_post_meta( $post_id, '_elementor_data', true ), true );
	if ( is_array( $el ) ) {
		$walk = function ( $els ) use ( &$walk, &$text ) {
			foreach ( (array) $els as $e ) {
				foreach ( array( 'editor', 'title', 'description_text', 'caption' ) as $k ) {
					if ( ! empty( $e['settings'][ $k ] ) && is_string( $e['settings'][ $k ] ) ) {
						$text .= "\n" . $e['settings'][ $k ];
					}
				}
				if ( ! empty( $e['elements'] ) ) {
					$walk( $e['elements'] );
				}
			}
		};
		$walk( $el );
	}
	foreach ( array( 'subtitle', 'conditions', 'gear', 'fueling', 'result', 'race_cat', 'outcome' ) as $k ) {
		$text .= "\n" . (string) get_post_meta( $post_id, '_tb_' . $k, true );
	}
	$text = html_entity_decode( preg_replace( '#</(p|div|li|h\d|br)>|<br\s*/?>#i', "\n", $text ), ENT_QUOTES, 'UTF-8' );
	$text = wp_strip_all_tags( $text );
	// Words that are not names: the tour's own places, months, days, and what you listed as fine.
	$skip = array();
	$own  = array( get_the_title( $post_id ), (string) get_post_meta( $post_id, '_tb_region', true ), (string) get_post_meta( $post_id, '_tb_start', true ), (string) get_post_meta( $post_id, '_tb_goal', true ) );
	foreach ( (array) get_the_terms( $post_id, 'tour_peak' ) as $t ) {
		if ( is_object( $t ) ) {
			$own[] = $t->name;
		}
	}
	$own[] = (string) tourbook_priv( 'names_ignore' );
	$own[] = 'January February March April May June July August September October November December Monday Tuesday Wednesday Thursday Friday Saturday Sunday Januar Februar März Mai Juni Juli Oktober Dezember Montag Dienstag Mittwoch Donnerstag Freitag Samstag Sonntag Switzerland Swiss Alps Alpine GPX GPS SLF';
	foreach ( $own as $o ) {
		foreach ( preg_split( '/[^\p{L}]+/u', (string) $o, -1, PREG_SPLIT_NO_EMPTY ) as $w ) {
			$skip[ tourbook_lc( $w ) ] = true;
		}
	}
	$found = array();
	foreach ( preg_split( '/\R+/u', $text ) as $line ) {
		if ( ! preg_match_all( '/(?<![\p{L}\p{N}])\p{Lu}\p{Ll}{2,}(?![\p{L}\p{N}])/u', $line, $m, PREG_OFFSET_CAPTURE ) ) {
			continue;
		}
		foreach ( $m[0] as $hit ) {
			$before = rtrim( substr( $line, 0, $hit[1] ) );
			if ( '' === $before || preg_match( '/[.!?:…"“”»«\-–—(]$/u', $before ) ) {
				continue; // First word of a sentence: always capitalised.
			}
			$w = $hit[0];
			if ( ! isset( $skip[ tourbook_lc( $w ) ] ) ) {
				$found[ $w ] = true;
			}
		}
	}
	$names = array_keys( $found );
	sort( $names );
	return $names;
}

function tourbook_names_hash( $names ) {
	return md5( implode( '|', $names ) );
}

/* A tour with such words is not published until you confirm that the text was checked. It stays a draft. */
add_filter(
	'wp_insert_post_data',
	function ( $data, $postarr ) {
		if ( 'tour' !== ( $data['post_type'] ?? '' ) || 'publish' !== ( $data['post_status'] ?? '' ) || ! tourbook_priv( 'names_block' ) ) {
			return $data;
		}
		$id = (int) ( $postarr['ID'] ?? 0 );
		if ( ! $id || 'publish' === get_post_status( $id ) ) {
			return $data; // Already published: not blocked again.
		}
		$names = tourbook_name_suspects( $id, (string) ( $data['post_content'] ?? '' ) );
		if ( $names && get_post_meta( $id, '_tb_names_ok', true ) !== tourbook_names_hash( $names ) ) {
			$data['post_status'] = 'draft';
			update_post_meta( $id, '_tb_names_held', 1 );
		}
		return $data;
	},
	20,
	2
);

add_action(
	'admin_notices',
	function () {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$id     = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $screen || 'tour' !== $screen->post_type || ! $id || 'publish' === get_post_status( $id ) || ! tourbook_priv( 'names_block' ) ) {
			return;
		}
		$names = tourbook_name_suspects( $id );
		if ( ! $names ) {
			delete_post_meta( $id, '_tb_names_held' );
			return;
		}
		if ( get_post_meta( $id, '_tb_names_ok', true ) === tourbook_names_hash( $names ) ) {
			return;
		}
		$held = get_post_meta( $id, '_tb_names_held', true );
		$url  = wp_nonce_url( admin_url( 'admin-post.php?action=tourbook_names_ok&post=' . $id ), 'tourbook_names_ok_' . $id );
		echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'Tour book:', 'tourbook' ) . '</strong> ' . esc_html( $held ? __( 'This tour was not published yet because', 'tourbook' ) : __( 'Before you publish:', 'tourbook' ) ) . ' ' . esc_html__( 'the text contains capitalised words that may be names of other people:', 'tourbook' ) . ' <strong>' . esc_html( implode( ', ', $names ) ) . '</strong>. ' . esc_html__( 'Partners and companions must not appear in a public report. Remove them, or confirm that these are places, brands or your own name.', 'tourbook' ) . ' <a class="button" href="' . esc_url( $url ) . '">' . esc_html__( 'I checked the text, allow publishing', 'tourbook' ) . '</a></p></div>';
	}
);

add_action(
	'admin_post_tourbook_names_ok',
	function () {
		$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		if ( ! $id || ! check_admin_referer( 'tourbook_names_ok_' . $id ) || ! current_user_can( 'publish_post', $id ) || 'tour' !== get_post_type( $id ) ) {
			wp_die( esc_html__( 'Not allowed.', 'tourbook' ) );
		}
		update_post_meta( $id, '_tb_names_ok', tourbook_names_hash( tourbook_name_suspects( $id ) ) );
		delete_post_meta( $id, '_tb_names_held' );
		wp_safe_redirect( admin_url( 'post.php?post=' . $id . '&action=edit' ) );
		exit;
	}
);

/* ---------- Clean up what is already on the site ---------- */

/** One batch of images, oldest first. Returns [done (bool), last id, cleaned, failed names]. */
function tourbook_cleanup_media_batch( $after, $n = 6, $convert = false ) {
	global $wpdb;
	$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_mime_type LIKE 'image/%%' AND ID > %d ORDER BY ID ASC LIMIT %d", (int) $after, (int) $n ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$fail = array();
	$ok   = 0;
	$last = (int) $after;
	$t0   = microtime( true );
	foreach ( $ids as $id ) {
		$id   = (int) $id;
		$last = $id;
		$name = basename( (string) get_attached_file( $id ) );
		if ( $convert ) {
			$c = tourbook_convert_existing( $id );
			if ( 'converted' !== $c && 'skipped' !== $c ) {
				$fail[] = $name . ' (' . $c . ')';
			}
		}
		if ( tourbook_clean_image( $id ) ) {
			++$ok;
		} elseif ( ! $convert || false === strpos( implode( '|', $fail ), $name ) ) {
			$fail[] = $name;
		}
		if ( microtime( true ) - $t0 > 15 ) {
			break;
		}
	}
	return array(
		'done'   => count( $ids ) < $n && $last === (int) ( $ids ? end( $ids ) : $after ),
		'last'   => $last,
		'ok'     => $ok,
		'failed' => $fail,
		'more'   => (bool) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_mime_type LIKE 'image/%%' AND ID > %d LIMIT 1", $last ) ), // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	);
}

add_action(
	'wp_ajax_tourbook_cleanup_media',
	function () {
		check_ajax_referer( 'tourbook_cleanup' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'forbidden', 403 );
		}
		$r = tourbook_cleanup_media_batch( isset( $_POST['after'] ) ? absint( $_POST['after'] ) : 0, 4, ! empty( $_POST['convert'] ) );
		wp_send_json_success( $r );
	}
);

/**
 * GPX files: every tour gets its public GPX rewritten from the private copy (no times, trimmed, private places
 * cut out); legacy GPX files that were attached to a tour (full route, times) are read into the private copy and
 * then deleted from uploads and the media library. GPX files in the media library that belong to no tour are
 * only listed.
 *
 * @return array counts and names.
 */
function tourbook_cleanup_gpx() {
	$res = array( 'tours' => 0, 'legacy_removed' => 0, 'with_times' => 0, 'left' => array(), 'errors' => array() );
	$ids = get_posts( array( 'post_type' => 'tour', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) );
	foreach ( $ids as $id ) {
		$att = (int) get_post_meta( $id, '_tb_gpx', true );
		if ( $att && ! tourbook_owns_gpx( $id, $att ) && 'attachment' === get_post_type( $att ) ) {
			// A file somebody uploaded: keep its points privately, then remove it.
			if ( ! tourbook_raw_get( $id ) && tourbook_valid_gpx_attachment( $att ) ) {
				$pts = tourbook_gpx_points( get_attached_file( $att ) );
				if ( ! is_wp_error( $pts ) ) {
					tourbook_raw_set( $id, $pts );
				} else {
					$res['errors'][] = get_the_title( $id ) . ': ' . $pts->get_error_message();
					continue;
				}
			}
			if ( tourbook_raw_get( $id ) ) {
				wp_delete_attachment( $att, true );
				delete_post_meta( $id, '_tb_gpx' );
				++$res['legacy_removed'];
			}
		} elseif ( $att ) {
			$f = (string) get_attached_file( $att );
			if ( $f && is_readable( $f ) && preg_match( '/<time>|<extensions>/', (string) file_get_contents( $f ) ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
				++$res['with_times'];
			}
		}
		if ( tourbook_raw_get( $id ) ) {
			delete_post_meta( $id, '_tb_gpx_pub' );
			delete_post_meta( $id, '_tb_track_src' );
			tourbook_sync_track( $id );
			++$res['tours'];
		}
	}
	$gpx = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => -1, 'post_mime_type' => array( 'application/gpx+xml', 'application/xml', 'text/xml' ) ) );
	foreach ( $gpx as $a ) {
		if ( 'gpx' !== strtolower( pathinfo( (string) get_attached_file( $a->ID ), PATHINFO_EXTENSION ) ) ) {
			continue;
		}
		$owned = (int) get_post_meta( $a->ID, '_tb_owner', true );
		if ( $owned && 'tour' === get_post_type( $owned ) && (int) get_post_meta( $owned, '_tb_gpx', true ) === (int) $a->ID ) {
			continue;
		}
		$res['left'][] = basename( (string) get_attached_file( $a->ID ) );
	}
	return $res;
}

/* ---------- Settings page ---------- */

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'edit.php?post_type=tour', __( 'Privacy', 'tourbook' ), __( 'Privacy', 'tourbook' ), 'manage_options', 'tourbook-privacy', 'tourbook_privacy_page' );
	}
);

function tourbook_privacy_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$msg = '';
	if ( isset( $_POST['tourbook_priv_save'] ) && check_admin_referer( 'tourbook_priv' ) ) {
		$in     = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$before = tourbook_priv();
		$locs   = array();
		foreach ( preg_split( '/\R/', isset( $in['locs'] ) ? (string) $in['locs'] : '' ) as $l ) {
			$l = trim( preg_replace( '/[^0-9.,;\-\sA-Za-zÀ-ÿ]/u', '', $l ) );
			if ( '' !== $l ) {
				$locs[] = $l;
			}
		}
		$new = array(
			'peaks'        => empty( $in['peaks'] ) ? 0 : 1,
			'archive'      => empty( $in['archive'] ) ? 0 : 1,
			'strip_all'    => empty( $in['strip_all'] ) ? 0 : 1,
			'locs'         => implode( "\n", array_slice( $locs, 0, 20 ) ),
			'radius'       => max( 50, min( 5000, (int) ( $in['radius'] ?? 500 ) ) ),
			'names_block'  => empty( $in['names_block'] ) ? 0 : 1,
			'names_ignore' => sanitize_text_field( $in['names_ignore'] ?? '' ),
		);
		update_option( 'tourbook_priv', $new, false );
		if ( (int) $before['peaks'] !== $new['peaks'] || (int) $before['archive'] !== $new['archive'] ) {
			update_option( 'tourbook_flush_rewrite', 1, false );
		}
		$msg = __( 'Saved.', 'tourbook' );
		if ( $before['locs'] !== $new['locs'] || (int) $before['radius'] !== $new['radius'] ) {
			tourbook_redo_all_tracks();
			$msg .= ' ' . __( 'Routes are being redone without the private places.', 'tourbook' );
		}
	}
	if ( isset( $_POST['tourbook_gpx_cleanup'] ) && check_admin_referer( 'tourbook_priv' ) ) {
		$r   = tourbook_cleanup_gpx();
		$msg = sprintf(
			/* translators: 1: tours redone, 2: old files removed, 3: files that had times */
			__( 'GPX: %1$d routes rewritten, %2$d old files with the full route removed, %3$d files had times and were replaced.', 'tourbook' ),
			$r['tours'],
			$r['legacy_removed'],
			$r['with_times']
		);
		if ( $r['left'] ) {
			$msg .= ' ' . sprintf( /* translators: file names */ __( 'GPX files in the media library that belong to no tour (delete them in Media if you do not need them): %s.', 'tourbook' ), implode( ', ', $r['left'] ) );
		}
		if ( $r['errors'] ) {
			$msg .= ' ' . implode( ' ', $r['errors'] );
		}
	}
	$o = tourbook_priv();
	echo '<div class="wrap"><h1>' . esc_html__( 'Privacy', 'tourbook' ) . '</h1>';
	if ( $msg ) {
		echo '<div class="notice notice-info"><p>' . esc_html( $msg ) . '</p></div>';
	}
	echo '<form method="post">';
	wp_nonce_field( 'tourbook_priv' );

	echo '<h2>' . esc_html__( 'Photos and routes already on the site', 'tourbook' ) . '</h2><table class="form-table"><tbody>';
	echo '<tr><th scope="row">' . esc_html__( 'Photos', 'tourbook' ) . '</th><td><label><input type="checkbox" id="tb-convert"' . ( tourbook_webp_on() ? ' checked' : ' disabled' ) . '> ' . esc_html__( 'Also convert JPEG photos to WebP (longest side and quality from Tour pages) and update the links in pages and Elementor designs', 'tourbook' ) . '</label><br><button type="button" class="button" id="tb-clean-media">' . esc_html__( 'Clean all photos', 'tourbook' ) . '</button> <span id="tb-clean-out"></span><p class="description" style="color:#b32d2e">' . esc_html__( 'Converting replaces the JPEG files with WebP files. Make a backup first (hosting panel or a backup plugin). Without the tick, photos are only cleaned.', 'tourbook' ) . '</p><p class="description">' . esc_html( class_exists( 'Imagick' ) ? __( 'Goes through the whole media library (also homepage photos), every size and the unscaled original. Photos are kept, only the hidden data is removed. Takes a minute for a few hundred photos; keep this page open.', 'tourbook' ) : __( 'Goes through the whole media library, every size and the unscaled original. This server has no Imagick, so JPEG, PNG and WebP are cleaned directly in the file without changing the picture. Other formats that contain a location are listed so you can replace them.', 'tourbook' ) ) . '</p></td></tr>';
	echo '<tr><th scope="row">' . esc_html__( 'GPX files', 'tourbook' ) . '</th><td><button class="button" name="tourbook_gpx_cleanup" value="1" onclick="return confirm(\'' . esc_js( __( 'Rewrite all public GPX files, and delete old GPX files with the full route? The routes stay saved privately.', 'tourbook' ) ) . '\')">' . esc_html__( 'Clean GPX files', 'tourbook' ) . '</button><p class="description">' . esc_html__( 'Public GPX files are rewritten without times, with start and end trimmed and private places cut out. Old files with the full route that were attached to a tour are read into the private copy and then deleted from the uploads folder and the media library.', 'tourbook' ) . '</p></td></tr>';
	echo '</tbody></table>';

	echo '<h2>' . esc_html__( 'Private places', 'tourbook' ) . '</h2><table class="form-table"><tbody>';
	echo '<tr><th scope="row"><label for="tbp_locs">' . esc_html__( 'Places', 'tourbook' ) . '</label></th><td><textarea id="tbp_locs" name="locs" rows="4" class="large-text code" placeholder="47.3769, 8.5417, 500, home">' . esc_textarea( $o['locs'] ) . '</textarea><p class="description">' . esc_html__( 'One per line: latitude, longitude, radius in metres (optional), name (optional). Every route point inside such a circle is cut out of the map, the GPX download and the tour map markers, for all activities, ski tours too. The route then ends at the edge of the circle. To get the numbers: long-press the spot in a map app.', 'tourbook' ) . '</p>';
	echo '<p><label>' . esc_html__( 'Radius when a line has none:', 'tourbook' ) . ' <input type="number" name="radius" min="50" max="5000" step="50" class="small-text" value="' . esc_attr( $o['radius'] ) . '"> m</label></p></td></tr>';
	echo '<tr><th scope="row">' . esc_html__( 'New uploads', 'tourbook' ) . '</th><td><label><input type="checkbox" name="strip_all" value="1"' . checked( $o['strip_all'], 1, false ) . '> ' . esc_html__( 'Remove location data from every photo uploaded to the site, not only tour photos', 'tourbook' ) . '</label></td></tr>';
	echo '</tbody></table>';

	echo '<h2>' . esc_html__( 'Public pages', 'tourbook' ) . '</h2><table class="form-table"><tbody>';
	echo '<tr><th scope="row">' . esc_html__( 'Peak pages', 'tourbook' ) . '</th><td><label><input type="checkbox" name="peaks" value="1"' . checked( $o['peaks'], 1, false ) . '> ' . esc_html__( 'Public peak pages (/peak/…)', 'tourbook' ) . '</label><p class="description">' . esc_html__( 'Off: the address leads to the Tour book overview, the pages are not in the sitemap and summit names are plain text. On: they come back with links.', 'tourbook' ) . '</p></td></tr>';
	echo '<tr><th scope="row">' . esc_html__( 'Tours archive', 'tourbook' ) . '</th><td><label><input type="checkbox" name="archive" value="1"' . checked( $o['archive'], 1, false ) . '> ' . esc_html__( 'Public list of all tours (/tours/)', 'tourbook' ) . '</label><p class="description">' . esc_html__( 'Off: /tours/ leads to the Tour book overview. The tours themselves stay public.', 'tourbook' ) . '</p></td></tr>';
	echo '</tbody></table>';

	echo '<h2>' . esc_html__( 'Names in the report', 'tourbook' ) . '</h2><table class="form-table"><tbody>';
	echo '<tr><th scope="row">' . esc_html__( 'Check before publishing', 'tourbook' ) . '</th><td><label><input type="checkbox" name="names_block" value="1"' . checked( $o['names_block'], 1, false ) . '> ' . esc_html__( 'Hold a tour back as a draft while its text has capitalised words in the middle of a sentence that may be names', 'tourbook' ) . '</label><p class="description">' . esc_html__( 'You see the words and confirm with one click. The title, region, summits, months and days are ignored.', 'tourbook' ) . '</p></td></tr>';
	echo '<tr><th scope="row"><label for="tbp_ign">' . esc_html__( 'Words that are fine', 'tourbook' ) . '</label></th><td><input id="tbp_ign" name="names_ignore" class="large-text" value="' . esc_attr( $o['names_ignore'] ) . '" placeholder="Realp, Furka, Strava"><p class="description">' . esc_html__( 'Places, brands and your own name, separated by commas.', 'tourbook' ) . '</p></td></tr>';
	echo '</tbody></table><p class="submit"><button class="button button-primary" name="tourbook_priv_save" value="1">' . esc_html__( 'Save', 'tourbook' ) . '</button></p></form>';

	$nonce = wp_create_nonce( 'tourbook_cleanup' );
	?>
	<script>
	(function () {
		var b = document.getElementById('tb-clean-media'), out = document.getElementById('tb-clean-out');
		if (!b) { return; }
		b.addEventListener('click', function () {
			var conv = document.getElementById('tb-convert'), doConv = conv && conv.checked; if (doConv && !confirm('Convert photos to WebP and replace the old files? Is there a backup?')) { return; }
			var ok = 0, bad = [], after = 0;
			b.disabled = true;
			function step() {
				var f = new FormData();
				f.append('action', 'tourbook_cleanup_media'); f.append('_ajax_nonce', <?php echo wp_json_encode( $nonce ); ?>); f.append('after', after); if (doConv) { f.append('convert', '1'); }
				fetch(<?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>, { method: 'POST', body: f, credentials: 'same-origin' })
					.then(function (r) { return r.json(); })
					.then(function (j) {
						if (!j.success) { out.textContent = 'Stopped: not allowed or the server answered with an error.'; b.disabled = false; return; }
						ok += j.data.ok; bad = bad.concat(j.data.failed); after = j.data.last;
						out.textContent = ok + ' photos clean' + (bad.length ? ', ' + bad.length + ' could not be cleaned' : '') + (j.data.more ? ' …' : '');
						if (j.data.more) { step(); } else { b.disabled = false; out.textContent += '. Done.' + (bad.length ? ' Not cleaned: ' + bad.join(', ') : ''); }
					})
					.catch(function () { out.textContent = 'Stopped (network). Press the button again; it continues where photos are not clean yet.'; b.disabled = false; });
			}
			step();
		});
	})();
	</script>
	<?php
	echo '</div>';
}
