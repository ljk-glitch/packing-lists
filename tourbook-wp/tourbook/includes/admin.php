<?php
/**
 * Editor: the "Tour details" box, peak fields, list columns and the "Start here" page.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'add_meta_boxes_tour',
	function () {
		add_meta_box( 'tourbook-details', sprintf( /* translators: %s: version */ __( 'Tour details (public) · Tour Book %s', 'tourbook' ), TOURBOOK_VERSION ), 'tourbook_details_box', 'tour', 'normal', 'high' );
	}
);

/** The Elementor layout of this tour contains the Tour report widget. */
function tourbook_has_report_widget( $post_id ) {
	return false !== strpos( (string) get_post_meta( $post_id, '_elementor_data', true ), 'tourbook-report' );
}

/* The box starts collapsed (until the user opens it): in the block editor the meta box panel is otherwise tall and leaves little room for the text. */
add_filter(
	'postbox_classes_tour_tourbook-details',
	function ( $classes ) {
		if ( ! in_array( 'closed', $classes, true ) && false === get_user_option( 'closedpostboxes_tour' ) ) {
			$classes[] = 'closed';
		}
		return $classes;
	}
);

function tourbook_details_box( $post ) {
	wp_nonce_field( 'tourbook_save', 'tourbook_nonce' );
	$v = function ( $k ) use ( $post ) {
		return get_post_meta( $post->ID, '_tb_' . $k, true );
	};
	// Visible status (no console needed): plugin version, whether the editor script ran, and a warning for Elementor-built tours
	// whose page does not contain the Tour report widget (text written in the block editor is then not shown on the page).
	echo '<p class="description"><strong>' . esc_html( sprintf( /* translators: %s: version */ __( 'Tour Book %s', 'tourbook' ), TOURBOOK_VERSION ) ) . '</strong> · <span id="tb-editor-status">' . esc_html( tourbook_editor_extras() ? __( 'editor check: not run (the editor script is not loaded or still starting)', 'tourbook' ) : __( 'editor extras are switched off (Tour book → Tour pages)', 'tourbook' ) ) . '</span></p>';
	if ( function_exists( 'tourbook_clean_checkbox' ) ) {
		tourbook_clean_checkbox( $post->ID );
	}
	if ( tourbook_is_elementor_built( $post->ID ) && ! tourbook_has_report_widget( $post->ID ) ) {
		echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'This tour page is laid out with Elementor and does not contain the "Tour report" widget, so text written in the block editor is not shown on the page. Edit the text with Elementor, or open Elementor and add the "Tour report" widget (category Tour book) where the text should appear.', 'tourbook' ) . '</p></div>';
	}
	echo '<p class="description">' . esc_html__( 'Everything in this box is shown on the public tour page. Partners, group, decisions and safety notes are never imported from the debrief app; keep them out of the report too.', 'tourbook' ) . '</p>';
	if ( get_post_meta( $post->ID, '_tb_debrief_id', true ) ) {
		echo '<p class="description">' . ( get_post_meta( $post->ID, '_tb_edited', true )
			? esc_html__( 'Imported from your debriefs. You have edited this tour, so the daily import no longer changes it.', 'tourbook' )
			: esc_html__( 'Imported from your debriefs. Until you save it yourself, the daily import fills in empty fields (e.g. a track added later). After your first save it is all yours.', 'tourbook' ) ) . '</p>';
	}
	echo '<div class="tb-grid">';
	foreach ( tourbook_fields() as $k => $f ) {
		if ( in_array( $k, array( 'gpx', 'turned', 'featured', 'danger_sub', 'badge', 'badge_text', 'photos' ), true ) ) {
			continue;
		}
		$id   = 'tb_' . $k;
		$wide = in_array( $k, array( 'subtitle', 'conditions', 'gear', 'fueling', 'seo_desc' ), true ) ? ' tb-wide' : '';
		echo '<p class="tb-f' . esc_attr( $wide ) . '"><label for="' . esc_attr( $id ) . '"><strong>' . esc_html( $f['label'] ) . '</strong></label><br>';
		$val = $v( $k );
		switch ( $k ) {
			case 'activity':
				echo '<select id="' . esc_attr( $id ) . '" name="tb[activity]">';
				foreach ( tourbook_activities() as $ak => $al ) {
					echo '<option value="' . esc_attr( $ak ) . '"' . selected( $val ? $val : 'ski', $ak, false ) . '>' . esc_html( $al ) . '</option>';
				}
				echo '</select>';
				break;
			case 'danger':
				$cur = (int) $val ? (int) $val . (string) $v( 'danger_sub' ) : '';
				echo '<select id="' . esc_attr( $id ) . '" name="tb[danger]"><option value="">' . esc_html__( 'Not set', 'tourbook' ) . '</option>';
				foreach ( tourbook_danger_levels() as $lvl => $d ) {
					foreach ( array( '-', '', '+' ) as $sub ) {
						$key = $lvl . $sub;
						$sel = $cur === $key || ( '' === $sub && $cur === $lvl . '=' );
						echo '<option value="' . esc_attr( $key ) . '"' . selected( $sel, true, false ) . '>' . esc_html( tourbook_danger_text( $lvl, $sub ) . ', ' . strtolower( $d[0] ) ) . '</option>';
					}
				}
				echo '</select>';
				break;
			case 'conditions':
			case 'gear':
			case 'fueling':
			case 'seo_desc':
				echo '<textarea id="' . esc_attr( $id ) . '" name="tb[' . esc_attr( $k ) . ']" rows="3" class="widefat">' . esc_textarea( $val ) . '</textarea>';
				break;
			default:
				$type = 'date' === $f['type'] ? 'date' : ( in_array( $f['type'], array( 'int', 'number' ), true ) ? 'number' : 'text' );
				$step = 'number' === $f['type'] ? ' step="0.1"' : '';
				echo '<input type="' . esc_attr( $type ) . '"' . $step . ' id="' . esc_attr( $id ) . '" name="tb[' . esc_attr( $k ) . ']" value="' . esc_attr( $val ) . '" class="widefat">'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		if ( ! empty( $f['help'] ) ) {
			echo '<span class="description">' . esc_html( $f['help'] ) . '</span>';
		}
		echo '</p>';
	}
	echo '</div>';

	foreach ( array( 'turned', 'featured' ) as $k ) {
		$f = tourbook_fields()[ $k ];
		echo '<p><label><input type="checkbox" name="tb[' . esc_attr( $k ) . ']" value="1"' . checked( (bool) $v( $k ), true, false ) . '> ' . esc_html( $f['label'] ) . '</label></p>';
		if ( 'turned' === $k ) {
			echo '<p class="tb-f"><label for="tb_badge"><strong>' . esc_html__( 'Badge when turned back', 'tourbook' ) . '</strong></label><br><select id="tb_badge" name="tb[badge]">';
			foreach ( tourbook_badge_choices() as $bk => $bl ) {
				echo '<option value="' . esc_attr( $bk ) . '"' . selected( (string) $v( 'badge' ), $bk, false ) . '>' . esc_html( $bl ) . '</option>';
			}
			echo '</select> <input type="text" name="tb[badge_text]" value="' . esc_attr( $v( 'badge_text' ) ) . '" placeholder="' . esc_attr__( 'Own text, e.g. "Skipped the summit"', 'tourbook' ) . '"></p>';
		}
	}

	$pids = tourbook_photo_ids( $v( 'photos' ) );
	echo '<div class="tb-photos-field"><strong>' . esc_html__( 'Photos', 'tourbook' ) . '</strong><br>';
	echo '<input type="hidden" name="tb[photos]" id="tb_photos" value="' . esc_attr( implode( ',', $pids ) ) . '">';
	echo '<span id="tb_photos_list" style="display:flex;flex-wrap:wrap;gap:6px;margin:6px 0">';
	foreach ( $pids as $pid ) {
		echo wp_get_attachment_image( $pid, array( 72, 72 ), false, array( 'style' => 'width:72px;height:72px;object-fit:cover;border-radius:4px' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '</span><button type="button" class="button" id="tb_photos_pick">' . esc_html__( 'Add, upload or reorder photos', 'tourbook' ) . '</button> ';
	echo '<button type="button" class="button-link" id="tb_photos_clear"' . ( $pids ? '' : ' hidden' ) . '>' . esc_html__( 'Remove all', 'tourbook' ) . '</button>';
	echo '<br><span class="description">' . esc_html__( 'Shown in this order as a mosaic on the tour page (tap to enlarge). The first photo becomes the featured image if there is none. A gallery you filled by hand stays as it is. Use only photos cleared for public viewing. Direct file links can work even on drafts. Removing location data does not hide an image.', 'tourbook' ) . '</span></div>';

	$gpx   = (int) $v( 'gpx' );
	$name  = $gpx ? basename( (string) get_attached_file( $gpx ) ) : '';
	if ( ! $name && get_post_meta( $post->ID, '_tb_raw', true ) ) {
		$name = __( 'Track saved (private until the tour is published)', 'tourbook' );
	}
	$track = tourbook_track( $post->ID );
	$err   = get_post_meta( $post->ID, '_tb_track_error', true );
	if ( get_post_meta( $post->ID, '_tb_partial_route', true ) ) {
		echo '<p><strong>' . esc_html__( 'Incomplete stage route. Check missing primary tracks before publishing.', 'tourbook' ) . '</strong></p>';
	}
	echo '<div class="tb-gpx"><strong>' . esc_html__( 'GPX track', 'tourbook' ) . '</strong><br>';
	echo '<input type="hidden" name="tb[gpx]" id="tb_gpx" value="' . esc_attr( $gpx ? $gpx : '' ) . '"><input type="hidden" name="tb[gpx_remove]" id="tb_gpx_remove" value="">';
	echo '<span id="tb_gpx_name">' . esc_html( $name ? $name : __( 'No track yet', 'tourbook' ) ) . '</span> ';
	echo '<p class="description">' . esc_html__( 'Upload only routes already safe to share. The full coordinates can be accessible by file link before saving, and a library copy can remain online. For a private original, use Debrief track import.', 'tourbook' ) . '</p>';
	echo '<button type="button" class="button" id="tb_gpx_pick">' . esc_html__( 'Choose or upload GPX', 'tourbook' ) . '</button> ';
	echo '<button type="button" class="button-link" id="tb_gpx_clear"' . ( $name ? '' : ' hidden' ) . '>' . esc_html__( 'Remove', 'tourbook' ) . '</button>';
	if ( $track ) {
		/* translators: 1: km, 2: metres up, 3: highest point */
		echo '<br><span class="description">' . esc_html( sprintf( __( 'Track: %1$s km, %2$s m up, high point %3$s m. Empty fields above are filled from it when you save.', 'tourbook' ), tourbook_km( $track['dist'] ), tourbook_num( $track['gain'] ), tourbook_num( $track['max'] ) ) ) . '</span>';
	} elseif ( $err ) {
		echo '<br><span class="description" style="color:#b32d2e">' . esc_html( $err ) . '</span>';
	} else {
		echo '<br><span class="description">' . esc_html__( 'Adds a map and an elevation profile. Distance, vertical, high point and time are filled from it if empty. Times and device data are removed on upload. Endpoint trimming applies to the generated tour route according to Tour book → Settings.', 'tourbook' ) . '</span>';
	}
	echo '</div>';
}

add_action(
	'save_post_tour',
	function ( $post_id ) {
		if ( ! isset( $_POST['tourbook_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['tourbook_nonce'] ), 'tourbook_save' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$in = isset( $_POST['tb'] ) && is_array( $_POST['tb'] ) ? wp_unslash( $_POST['tb'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		tourbook_save_fields( $post_id, $in );
		update_post_meta( $post_id, '_tb_edited', 1 );
	}
);

/** Sanitize and store tour fields from an array (also used by the importer). */
/**
 * Clean one tour field (meta box, REST, Elementor and import all use this). Returns '' for "no value".
 * Numbers are kept within sensible ranges, dates must exist.
 */
function tourbook_sanitize_field( $k, $raw ) {
	$fields = tourbook_fields();
	if ( ! isset( $fields[ $k ] ) || is_array( $raw ) || is_object( $raw ) ) {
		if ( 'photos' !== $k || ! is_array( $raw ) ) {
			return '';
		}
		$raw = implode( ',', tourbook_photo_ids( $raw ) );
	}
	$ranges = array(
		// Shared meta sanitization must accommodate staged totals on every subsequent save.
		// Debrief import still applies the narrower limits to single-day sources.
		'distance' => array( 0, 5000 ),
		'vert'     => array( 0, 50000 ),
		'high'     => array( -500, 9000 ),
		'danger'   => array( 1, 5 ),
		'gpx'      => array( 1, PHP_INT_MAX ),
	);
	switch ( $fields[ $k ]['type'] ) {
		case 'bool':
			$val = empty( $raw ) || 'false' === $raw ? '' : 1;
			break;
		case 'int':
		case 'number':
			$s = trim( str_replace( array( "'", '’', ' ' ), '', (string) $raw ) );
			$s = 'number' === $fields[ $k ]['type'] ? str_replace( ',', '.', $s ) : $s;
			if ( '' === $s || ! is_numeric( $s ) || ! is_finite( (float) $s ) ) {
				$val = '';
				break;
			}
			$val = 'int' === $fields[ $k ]['type'] ? (int) round( (float) $s ) : round( (float) $s, 2 );
			if ( isset( $ranges[ $k ] ) && ( $val < $ranges[ $k ][0] || $val > $ranges[ $k ][1] ) ) {
				$val = '';
			}
			break;
		case 'date':
			$val = preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', (string) $raw, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ? (string) $raw : '';
			break;
		case 'textarea':
			$val = sanitize_textarea_field( (string) $raw );
			break;
		case 'url':
			$val = esc_url_raw( trim( (string) $raw ), array( 'http', 'https' ) );
			break;
		case 'select':
			$val = array_key_exists( (string) $raw, tourbook_activities() ) ? (string) $raw : 'ski';
			break;
		case 'ids':
			// Only images the person saving may edit (on a one-person site: all of them).
			$ids = array_filter(
				tourbook_photo_ids( $raw ),
				function ( $id ) {
					return ! is_user_logged_in() || current_user_can( 'edit_post', $id );
				}
			);
			$val = implode( ',', $ids );
			break;
		default:
			$val = sanitize_text_field( (string) $raw );
	}
	if ( 'badge' === $k && ! array_key_exists( $val, tourbook_badge_choices() ) ) {
		$val = '';
	}
	if ( 'danger_sub' === $k && ! in_array( $val, array( '', '-', '=', '+' ), true ) ) {
		$val = '';
	}
	if ( 'time' === $k ) {
		$val = substr( $val, 0, 40 );
	}
	if ( 'seo_desc' === $k ) {
		$val = trim( preg_replace( '/\s+/', ' ', $val ) );
		$val = function_exists( 'mb_substr' ) ? mb_substr( $val, 0, 300 ) : substr( $val, 0, 300 );
	}
	return $val;
}

function tourbook_save_fields( $post_id, $in, $only_given = false ) {
	if ( isset( $in['danger'] ) && preg_match( '/^([1-5])\s*([+=−-]?)$/u', trim( (string) $in['danger'] ), $m ) ) {
		$in['danger'] = (int) $m[1];
		if ( ! array_key_exists( 'danger_sub', $in ) || '' !== $m[2] ) {
			$in['danger_sub'] = '−' === $m[2] ? '-' : $m[2];
		}
	}
	if ( isset( $in['danger_sub'] ) && ! in_array( $in['danger_sub'], array( '', '-', '=', '+' ), true ) ) {
		$in['danger_sub'] = '';
	}
	foreach ( tourbook_fields() as $k => $f ) {
		if ( $only_given && ! array_key_exists( $k, $in ) ) {
			continue;
		}
		$raw = isset( $in[ $k ] ) ? $in[ $k ] : '';
		if ( 'gpx' === $k ) {
			// The track: a newly picked GPX file is taken over; "Remove" deletes the whole track.
			if ( ! empty( $in['gpx_remove'] ) ) {
				tourbook_remove_track( $post_id );
			} elseif ( (int) $raw && (int) $raw !== (int) get_post_meta( $post_id, '_tb_gpx', true ) && tourbook_valid_gpx_attachment( (int) $raw ) ) {
				tourbook_drop_public_gpx( $post_id );
				update_post_meta( $post_id, '_tb_gpx', (int) $raw );
			}
			continue;
		}
		$val = tourbook_sanitize_field( $k, $raw );
		if ( '' === $val ) {
			delete_post_meta( $post_id, '_tb_' . $k );
		} else {
			update_post_meta( $post_id, '_tb_' . $k, $val );
		}
	}
	tourbook_sync_track( $post_id );
	tourbook_photos_featured( $post_id );
}

/* REST saves (block editor without the meta box, or the API) also refresh the track. */
add_action(
	'rest_after_insert_tour',
	function ( $post ) {
		tourbook_sync_track( $post->ID );
		update_post_meta( $post->ID, '_tb_edited', 1 ); // Saved by you in the editor: the import leaves it alone now.
	}
);

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || 'tour' !== $screen->post_type ) {
			return;
		}
		if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			wp_enqueue_media();
		}
		wp_enqueue_script( 'tourbook-admin', TOURBOOK_URL . 'assets/admin.js', array( 'jquery' ), TOURBOOK_VERSION, true );
		wp_localize_script(
			'tourbook-admin',
			'TourbookAdmin',
			array(
				'pick'   => __( 'Choose GPX track', 'tourbook' ),
				'use'    => __( 'Use this track', 'tourbook' ),
				'none'   => __( 'No track yet', 'tourbook' ),
			)
		);
		wp_add_inline_style( 'common', '.tb-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:0 16px}.tb-grid .tb-wide{grid-column:1/-1}.tb-gpx{border-top:1px solid #dcdcde;padding-top:12px;margin-top:8px}.tb-import td,.tb-import th{vertical-align:top}' );
	}
);

/* ---------- Peak fields ---------- */

function tourbook_peak_fields() {
	return array(
		'height' => array( __( 'Height (m)', 'tourbook' ), 'number', '' ),
		'region' => array( __( 'Region', 'tourbook' ), 'text', '' ),
		'extra'  => array( __( 'Earlier ascents', 'tourbook' ), 'number', __( 'Ascents without a tour report here, counted in the register.', 'tourbook' ) ),
		'last'   => array( __( 'Last ascent (if no report)', 'tourbook' ), 'date', __( 'Used only when no published tour reached this peak.', 'tourbook' ) ),
	);
}

add_action(
	'tour_peak_add_form_fields',
	function () {
		wp_nonce_field( 'tourbook_peak', 'tourbook_peak_nonce' );
		foreach ( tourbook_peak_fields() as $k => $f ) {
			echo '<div class="form-field"><label for="tb_peak_' . esc_attr( $k ) . '">' . esc_html( $f[0] ) . '</label><input type="' . esc_attr( $f[1] ) . '" id="tb_peak_' . esc_attr( $k ) . '" name="tb_peak[' . esc_attr( $k ) . ']">' . ( $f[2] ? '<p>' . esc_html( $f[2] ) . '</p>' : '' ) . '</div>';
		}
	}
);
add_action(
	'tour_peak_edit_form_fields',
	function ( $term ) {
		wp_nonce_field( 'tourbook_peak', 'tourbook_peak_nonce' );
		foreach ( tourbook_peak_fields() as $k => $f ) {
			echo '<tr class="form-field"><th scope="row"><label for="tb_peak_' . esc_attr( $k ) . '">' . esc_html( $f[0] ) . '</label></th><td><input type="' . esc_attr( $f[1] ) . '" id="tb_peak_' . esc_attr( $k ) . '" name="tb_peak[' . esc_attr( $k ) . ']" value="' . esc_attr( get_term_meta( $term->term_id, '_tb_' . $k, true ) ) . '">' . ( $f[2] ? '<p class="description">' . esc_html( $f[2] ) . '</p>' : '' ) . '</td></tr>';
		}
	}
);
function tourbook_save_peak( $term_id ) {
	if ( ! isset( $_POST['tourbook_peak_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['tourbook_peak_nonce'] ), 'tourbook_peak' ) || ! current_user_can( 'manage_categories' ) ) {
		return;
	}
	$in = isset( $_POST['tb_peak'] ) && is_array( $_POST['tb_peak'] ) ? wp_unslash( $_POST['tb_peak'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	foreach ( tourbook_peak_fields() as $k => $f ) {
		$val = isset( $in[ $k ] ) ? trim( (string) $in[ $k ] ) : '';
		if ( 'number' === $f[1] && '' !== $val ) {
			$val = (int) $val;
		} elseif ( 'date' === $f[1] ) {
			$val = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $val ) ? $val : '';
		} else {
			$val = sanitize_text_field( $val );
		}
		if ( '' === $val ) {
			delete_term_meta( $term_id, '_tb_' . $k );
		} else {
			update_term_meta( $term_id, '_tb_' . $k, $val );
		}
	}
}
add_action( 'created_tour_peak', 'tourbook_save_peak' );
add_action( 'edited_tour_peak', 'tourbook_save_peak' );

add_filter(
	'manage_edit-tour_peak_columns',
	function ( $c ) {
		$c['tb_height'] = __( 'Height', 'tourbook' );
		return $c;
	}
);
add_filter(
	'manage_tour_peak_custom_column',
	function ( $out, $col, $term_id ) {
		if ( 'tb_height' === $col ) {
			$h = get_term_meta( $term_id, '_tb_height', true );
			return $h ? esc_html( tourbook_num( $h ) . ' m' ) : '–';
		}
		return $out;
	},
	10,
	3
);

/* ---------- Tour list columns ---------- */

add_filter(
	'manage_tour_posts_columns',
	function ( $c ) {
		$new = array();
		foreach ( $c as $k => $l ) {
			if ( 'date' === $k ) {
				$new['tb_date']     = __( 'Tour date', 'tourbook' );
				$new['tb_activity'] = __( 'Activity', 'tourbook' );
				$new['tb_vert']     = __( 'Vertical', 'tourbook' );
				$new['tb_region']   = __( 'Region', 'tourbook' );
			}
			$new[ $k ] = $l;
		}
		return $new;
	}
);
add_action(
	'manage_tour_posts_custom_column',
	function ( $col, $id ) {
		$a = tourbook_activities();
		switch ( $col ) {
			case 'tb_date':
				$d = tourbook_get( $id, 'date' );
				echo esc_html( $d ? tourbook_date( $d ) : '–' );
				break;
			case 'tb_activity':
				$k = tourbook_get( $id, 'activity' );
				echo esc_html( isset( $a[ $k ] ) ? $a[ $k ] : '–' );
				if ( tourbook_get( $id, 'turned' ) ) {
					echo ' · ' . esc_html__( 'turned back', 'tourbook' );
				}
				break;
			case 'tb_vert':
				$v = tourbook_get( $id, 'vert' );
				echo esc_html( $v ? tourbook_num( $v ) . ' m' : '–' );
				break;
			case 'tb_region':
				echo esc_html( tourbook_get( $id, 'region' ) ? tourbook_get( $id, 'region' ) : '–' );
				break;
		}
	},
	10,
	2
);
add_filter(
	'manage_edit-tour_sortable_columns',
	function ( $c ) {
		$c['tb_date'] = 'tb_date';
		return $c;
	}
);
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( ! is_admin() || ! $q->is_main_query() || 'tour' !== $q->get( 'post_type' ) ) {
			return;
		}
		$orderby = $q->get( 'orderby' );
		if ( 'tb_date' === $orderby || '' === $orderby ) {
			$q->set( 'meta_query', array( 'relation' => 'OR', 'tb' => array( 'key' => '_tb_date', 'compare' => 'EXISTS' ), array( 'key' => '_tb_date', 'compare' => 'NOT EXISTS' ) ) );
			$q->set( 'orderby', array( 'tb' => $q->get( 'order' ) ? $q->get( 'order' ) : 'DESC' ) );
		}
	}
);

/* ---------- Start here page ---------- */

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'edit.php?post_type=tour', __( 'Start here', 'tourbook' ), __( 'Start here', 'tourbook' ), 'edit_pages', 'tourbook-start', 'tourbook_start_page' );
	}
);

function tourbook_default_pages() {
	return array(
		'tours'      => array( __( 'Tour book', 'tourbook' ), "[tourbook_stats]\n\n[tourbook_tours]" ),
		'peaks'      => array( __( 'Peak register', 'tourbook' ), '[tourbook_peaks]' ),
		'highlights' => array( __( 'Highlights', 'tourbook' ), '[tourbook_highlights year="current"]' ),
	);
}

function tourbook_start_page() {
	$made = array();
	if ( isset( $_POST['tourbook_make_pages'] ) && check_admin_referer( 'tourbook_pages' ) && current_user_can( 'publish_pages' ) ) {
		$want = isset( $_POST['pages'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['pages'] ) ) : array();
		foreach ( tourbook_default_pages() as $key => $p ) {
			if ( ! in_array( $key, $want, true ) ) {
				continue;
			}
			$id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'draft',
					'post_title'   => $p[0],
					'post_name'    => 'tours' === $key ? 'tour-book' : $key,
					'post_content' => '<!-- wp:shortcode -->' . "\n" . str_replace( "\n\n", "\n<!-- /wp:shortcode -->\n\n<!-- wp:shortcode -->\n", $p[1] ) . "\n" . '<!-- /wp:shortcode -->',
				)
			);
			if ( $id && ! is_wp_error( $id ) ) {
				$made[] = $id;
			}
		}
	}
	echo '<div class="wrap"><h1>' . esc_html__( 'Tour book: start here', 'tourbook' ) . '</h1><p class="description">' . esc_html( sprintf( /* translators: %s: version */ __( 'Tour Book plugin version %s', 'tourbook' ), TOURBOOK_VERSION ) ) . '</p>';
	if ( $made ) {
		echo '<div class="notice notice-success"><p>' . esc_html__( 'Pages created as drafts. Open each one, check it in Preview, then publish and add it to your menu (Appearance → Menus or Editor → Navigation).', 'tourbook' ) . '</p><ul>';
		foreach ( $made as $id ) {
			echo '<li><a href="' . esc_url( get_edit_post_link( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a></li>';
		}
		echo '</ul></div>';
	}
	echo '<ol style="max-width:760px;font-size:14px;line-height:1.6">';
	echo '<li>' . wp_kses_post( sprintf( __( '<a href="%s">Import debriefs</a> from the Tour Debrief app (Export backup .json). Pick the tours you want; each becomes a <strong>draft</strong> with only public fields.', 'tourbook' ), esc_url( admin_url( 'edit.php?post_type=tour&page=tourbook-import' ) ) ) ) . '</li>';
	echo '<li>' . esc_html__( 'Open a draft, write the report, add a gallery of photos and a featured image, attach the GPX track, then publish.', 'tourbook' ) . '</li>';
	echo '<li>' . esc_html__( 'Create the overview pages below and add them to your menu.', 'tourbook' ) . '</li>';
	echo '</ol>';
	echo '<form method="post">';
	wp_nonce_field( 'tourbook_pages' );
	echo '<h2>' . esc_html__( 'Overview pages', 'tourbook' ) . '</h2>';
	foreach ( tourbook_default_pages() as $key => $p ) {
		echo '<p><label><input type="checkbox" name="pages[]" value="' . esc_attr( $key ) . '" checked> <strong>' . esc_html( $p[0] ) . '</strong> <code>' . esc_html( str_replace( "\n\n", ' ', $p[1] ) ) . '</code></label></p>';
	}
	submit_button( __( 'Create pages as drafts', 'tourbook' ), 'primary', 'tourbook_make_pages' );
	echo '</form>';
	echo '<h2>' . esc_html__( 'Shortcodes', 'tourbook' ) . '</h2><table class="widefat striped" style="max-width:900px"><tbody>';
	$rows = array(
		'[tourbook_tours]'                         => __( 'Tour cards with activity and year filters. Options: activity="ski,run", year="2026", limit="6", filters="no".', 'tourbook' ),
		'[tourbook_stats]'                         => __( 'Totals: tours, vertical, summits, highest point. Option: year="current" or year="2026".', 'tourbook' ),
		'[tourbook_peaks]'                         => __( 'Peak register: every summit, height, region, ascents, last ascent; sortable.', 'tourbook' ),
		'[tourbook_highlights year="current"]'     => __( 'Season highlights: highest, biggest day, longest, your "Show in highlights" tours and vertical by month.', 'tourbook' ),
	);
	foreach ( $rows as $code => $desc ) {
		echo '<tr><td><code>' . esc_html( $code ) . '</code></td><td>' . esc_html( $desc ) . '</td></tr>';
	}
	echo '</tbody></table>';
	if ( get_post_type_archive_link( 'tour' ) ) {
		echo '<p>' . wp_kses_post( sprintf( __( 'All published tours are also listed at <a href="%s">%s</a>.', 'tourbook' ), esc_url( get_post_type_archive_link( 'tour' ) ), esc_html( get_post_type_archive_link( 'tour' ) ) ) ) . '</p>';
	}
	echo '</div>';
}
