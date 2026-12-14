<?php
/**
 * Automatic import: once a day (and on "Check now") read the debrief app's cloud-sync file from a private
 * GitHub repository and create a draft for every tour not seen before. Only public fields are kept.
 */

defined( 'ABSPATH' ) || exit;

function tourbook_auto_defaults() {
	return array(
		'enabled' => 0,
		'repo'    => 'ljk-glitch/app-data',
		'path'    => 'debrief.json',
		'token'   => '',
		'since'   => '',
	);
}

/**
 * Settings of the automatic import. The token can live outside the database: add
 * define( 'TOURBOOK_GITHUB_TOKEN', '…' ); (or getenv(…)) to wp-config.php and it wins over the settings field.
 */
function tourbook_auto_settings() {
	$s = wp_parse_args( (array) get_option( 'tourbook_auto', array() ), tourbook_auto_defaults() );
	if ( tourbook_token_from_config() ) {
		$s['token'] = (string) TOURBOOK_GITHUB_TOKEN;
	}
	return $s;
}

function tourbook_token_from_config() {
	return defined( 'TOURBOOK_GITHUB_TOKEN' ) && is_string( TOURBOOK_GITHUB_TOKEN ) && '' !== TOURBOOK_GITHUB_TOKEN;
}

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'edit.php?post_type=tour', __( 'Tour book settings', 'tourbook' ), __( 'Settings', 'tourbook' ), 'manage_options', 'tourbook-settings', 'tourbook_settings_page' );
	}
);

/* ---------- Schedule ---------- */

add_action( 'tourbook_auto_import', 'tourbook_run_auto_import' );
add_action(
	'tourbook_auto_import_more',
	function () {
		$s = tourbook_auto_settings();
		if ( $s['enabled'] && $s['token'] ) {
			tourbook_run_auto_import( true ); // Go on with the rest of a big file.
		}
	}
);

function tourbook_reschedule() {
	$s    = tourbook_auto_settings();
	$next = wp_next_scheduled( 'tourbook_auto_import' );
	if ( $s['enabled'] && $s['token'] && ! $next ) {
		wp_schedule_event( time() + 300, 'daily', 'tourbook_auto_import' );
	} elseif ( ( ! $s['enabled'] || ! $s['token'] ) && $next ) {
		wp_clear_scheduled_hook( 'tourbook_auto_import' );
	}
}
register_deactivation_hook(
	TOURBOOK_FILE,
	function () {
		wp_clear_scheduled_hook( 'tourbook_auto_import' );
	}
);

/* ---------- Fetch and import ---------- */

/**
 * Read the sync file from GitHub.
 *
 * @return array|WP_Error Decoded JSON.
 */
function tourbook_fetch_debriefs( $s, $force = false ) {
	if ( ! $s['token'] || ! preg_match( '#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', $s['repo'] ) ) {
		return new WP_Error( 'tourbook_auto', __( 'Add the repository and a token first.', 'tourbook' ) );
	}
	$path    = implode( '/', array_map( 'rawurlencode', explode( '/', ltrim( $s['path'], '/' ) ) ) );
	$headers = array(
		'Authorization'        => 'Bearer ' . $s['token'],
		'Accept'               => 'application/vnd.github.raw+json',
		'X-GitHub-Api-Version' => '2022-11-28',
		'User-Agent'           => 'tourbook-wordpress-plugin',
	);
	$etag = (string) get_option( 'tourbook_auto_etag', '' );
	if ( $etag && ! $force ) {
		$headers['If-None-Match'] = $etag; // Unchanged file: GitHub answers 304 and nothing is downloaded.
	}
	// Fixed host, HTTPS with certificate check, no redirects, at most 20 MB.
	$r = wp_safe_remote_get(
		'https://api.github.com/repos/' . $s['repo'] . '/contents/' . $path,
		array(
			'timeout'             => 20,
			'redirection'         => 0,
			'sslverify'           => true,
			'limit_response_size' => TOURBOOK_JSON_MAX_BYTES + 1,
			'headers'             => $headers,
		)
	);
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	$code = wp_remote_retrieve_response_code( $r );
	if ( 304 === $code ) {
		return 'unchanged';
	}
	if ( strlen( wp_remote_retrieve_body( $r ) ) > TOURBOOK_JSON_MAX_BYTES ) {
		return new WP_Error( 'tourbook_auto', __( 'The debrief file is larger than 20 MB, so it was not read.', 'tourbook' ) );
	}
	if ( 200 === $code ) {
		$GLOBALS['tourbook_new_etag'] = (string) wp_remote_retrieve_header( $r, 'etag' );
	}
	if ( 200 !== $code ) {
		$why = array(
			401 => __( 'GitHub did not accept the token. It may have expired; create a new one.', 'tourbook' ),
			403 => __( 'The token has no access to this repository, or GitHub is rate limiting.', 'tourbook' ),
			404 => __( 'File or repository not found. Check the names, and that the token can read this repository.', 'tourbook' ),
		);
		/* translators: %d: HTTP status */
		return new WP_Error( 'tourbook_auto', isset( $why[ $code ] ) ? $why[ $code ] : sprintf( __( 'GitHub answered with error %d.', 'tourbook' ), $code ) );
	}
	$data = json_decode( wp_remote_retrieve_body( $r ), true, 64 );
	if ( ! is_array( $data ) ) {
		return new WP_Error( 'tourbook_auto', __( 'The file is not valid JSON.', 'tourbook' ) );
	}
	return $data;
}

/**
 * Create drafts for new tours, and fill empty fields / missing tracks of drafts made earlier.
 *
 * @return array created, updated, error.
 */
function tourbook_run_auto_import( $force = false ) {
	$s      = tourbook_auto_settings();
	$result = array(
		'time'    => time(),
		'created' => array(),
		'updated' => 0,
		'error'   => '',
		'more'    => false,
	);
	if ( ! tourbook_import_lock() ) {
		$result['error'] = __( 'An import is already running. Try again in a few minutes.', 'tourbook' );
		return $result;
	}
	try {
		return tourbook_run_auto_import_locked( $s, $result, $force );
	} finally {
		tourbook_import_unlock();
	}
}

/** One import at a time, automatic or by hand (they must not overlap and make duplicates). */
function tourbook_import_lock() {
	if ( add_option( 'tourbook_import_lock', time(), '', false ) ) {
		return true;
	}
	if ( time() - (int) get_option( 'tourbook_import_lock' ) < 10 * MINUTE_IN_SECONDS ) {
		return false;
	}
	update_option( 'tourbook_import_lock', time(), false );
	return true;
}
function tourbook_import_unlock() {
	delete_option( 'tourbook_import_lock' );
}

function tourbook_run_auto_import_locked( $s, $result, $force ) {
	$data = tourbook_fetch_debriefs( $s, $force );
	if ( 'unchanged' === $data ) {
		$last = get_option( 'tourbook_auto_last' );
		$result['created'] = is_array( $last ) && ! empty( $last['created'] ) ? $last['created'] : array();
		update_option( 'tourbook_auto_last', $result, false );
		return $result;
	}
	if ( is_wp_error( $data ) ) {
		$result['error'] = $data->get_error_message();
		$list            = null;
	} else {
		$list = tourbook_debrief_list( $data, $skipped_stages );
		if ( $skipped_stages ) {
			$result['error'] = __( 'Some staged journeys were skipped. Review dates, names, primary stages, duplicate activities and totals in Debrief.', 'tourbook' );
		}
		if ( null === $list ) {
			$result['error'] = __( 'The file does not contain debriefs.', 'tourbook' );
		}
	}
	unset( $data );
	if ( null === $list ) {
		update_option( 'tourbook_auto_last', $result, false );
		return $result;
	}

	$seen     = tourbook_seen();
	$existing = tourbook_imported_ids();
	$new_seen = array();
	$start    = microtime( true );
	foreach ( $list as $t ) {
		if ( ! $t['debrief_id'] ) {
			continue;
		}
		// One budget for everything a run does: new drafts and updated drafts, at most 25 and 20 seconds.
		if ( count( $result['created'] ) + $result['updated'] >= TOURBOOK_IMPORT_BATCH || microtime( true ) - $start > 20 ) {
			$result['more'] = true; // The rest comes with the next run.
			break;
		}
		// Positions of summits that are already public (reached on a published tour).
		foreach ( $t['peaks'] as $pk ) {
			$term = ! empty( $pk[2] ) ? get_term_by( 'name', $pk[0], 'tour_peak' ) : null;
			if ( $term && $term->count ) {
				tourbook_peak_coords( $term->term_id, $pk );
			}
		}
		if ( isset( $existing[ $t['debrief_id'] ] ) ) {
			$pid = $existing[ $t['debrief_id'] ];
			if ( 'draft' === get_post_status( $pid ) && tourbook_fill_draft( $pid, $t ) ) {
				$result['updated']++;
			}
			continue;
		}
		if ( isset( $seen[ $t['debrief_id'] ] ) || ( $s['since'] && $t['date'] < $s['since'] ) ) {
			continue;
		}
		$pid = tourbook_create_from_debrief( $t, null, true, false );
		if ( $pid ) {
			$result['created'][]           = $pid;
			$new_seen[]                    = $t['debrief_id'];
			$existing[ $t['debrief_id'] ] = $pid;
		}
	}
	if ( $new_seen ) {
		tourbook_mark_seen( $new_seen ); // One write for the whole run.
	}
	if ( ! $result['more'] && ! empty( $GLOBALS['tourbook_new_etag'] ) ) {
		update_option( 'tourbook_auto_etag', $GLOBALS['tourbook_new_etag'], false );
	}
	if ( $result['more'] && ! wp_next_scheduled( 'tourbook_auto_import_more' ) ) {
		wp_schedule_single_event( time() + 2 * MINUTE_IN_SECONDS, 'tourbook_auto_import_more' );
	}
	update_option( 'tourbook_auto_last', $result, false );
	return $result;
}

/** Only complete a known partial import. Never substitute previously imported points. */
function tourbook_can_complete_stages( $pid, $stages ) {
	$partial = get_post_meta( $pid, '_tb_partial_route', true );
	if ( ! $partial || $partial['raw'] !== tourbook_stage_fingerprint( $pid ) ) return false;
	$existing = tourbook_stages( $pid );
	if ( count( $existing ) !== count( $stages ) ) return false;
	foreach ( $stages as $i => $stage ) {
		$track = $stage['trk'];
		unset( $stage['trk'] );
		if ( $stage != $existing[ $i ] ) return false;
		if ( $stage['sup'] ) continue;
		if ( ! $track || count( tourbook_decode_track( $track ) ) < 2 ) return false;
		if ( isset( $partial['tracks'][ $i ] ) && hash( 'sha256', wp_json_encode( $track ) ) !== $partial['tracks'][ $i ] ) return false;
	}
	return true;
}

/** Fill fields that are still empty in a draft (e.g. the track was added in the app later). */
function tourbook_fill_draft( $pid, $t ) {
	// Once you have edited and saved a tour yourself, the import never changes it again.
	if ( 'draft' !== get_post_status( $pid ) || get_post_meta( $pid, '_tb_edited', true ) ) {
		return false;
	}
	$changed = false;
	foreach ( array( 'date_end', 'region', 'passes', 'start', 'distance', 'vert', 'high', 'time', 'danger', 'danger_sub', 'conditions', 'goal' ) as $k ) {
		if ( '' !== (string) $t[ $k ] && '' === (string) get_post_meta( $pid, '_tb_' . $k, true ) ) {
			tourbook_save_fields( $pid, array( $k => $t[ $k ] ), true );
			$changed = true;
		}
	}
	if ( '' === trim( (string) get_post_field( 'post_content', $pid ) ) ) {
		wp_update_post( array( 'ID' => $pid, 'post_content' => tourbook_template_markup() ) );
		tourbook_apply_elementor_design( $pid );
		$changed = true;
	}
	$has   = wp_get_object_terms( $pid, 'tour_peak', array( 'fields' => 'ids' ) );
	$guess = 'title' === get_post_meta( $pid, '_tb_peaks_src', true );
	if ( ( ! $has || ( $guess && $t['peaks'] ) ) && tourbook_assign_peaks( $pid, $t ) ) {
		$changed = true;
	}
	// A goal that the track shows as reached is no longer a goal.
	$goal = (string) get_post_meta( $pid, '_tb_goal', true );
	if ( '' !== $goal && in_array( strtolower( $goal ), array_map( 'strtolower', array_column( $t['peaks'], 0 ) ), true ) ) {
		delete_post_meta( $pid, '_tb_goal' );
		$changed = true;
	}
	if ( ! empty( $t['stages'] ) && ! get_post_meta( $pid, '_tb_gpx', true )
		&& ( ! get_post_meta( $pid, '_tb_raw', true ) || tourbook_can_complete_stages( $pid, $t['stages'] ) )
		&& tourbook_attach_stages( $pid, $t['stages'] ) ) {
		$changed = true;
	}
	if ( ! empty( $t['trk'] ) && ! get_post_meta( $pid, '_tb_raw', true ) && ! get_post_meta( $pid, '_tb_gpx', true ) && tourbook_attach_track( $pid, $t['trk'], $t['title'] ) ) {
		$changed = true;
	}
	return $changed;
}

/* ---------- Notice on the tour list ---------- */

add_action(
	'admin_notices',
	function () {
		$screen = get_current_screen();
		if ( ! $screen || 'edit-tour' !== $screen->id || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$last = get_option( 'tourbook_auto_last' );
		if ( ! is_array( $last ) ) {
			return;
		}
		if ( $last['error'] && tourbook_auto_settings()['enabled'] ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'Automatic debrief import failed:', 'tourbook' ) . ' ' . esc_html( $last['error'] ) . ' <a href="' . esc_url( admin_url( 'edit.php?post_type=tour&page=tourbook-settings' ) ) . '">' . esc_html__( 'Settings', 'tourbook' ) . '</a></p></div>';
			return;
		}
		$new = array_filter(
			(array) $last['created'],
			function ( $id ) {
				return 'draft' === get_post_status( $id );
			}
		);
		if ( $new ) {
			$links = array();
			foreach ( $new as $id ) {
				$links[] = '<a href="' . esc_url( get_edit_post_link( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a>';
			}
			/* translators: %d: number of drafts */
			echo '<div class="notice notice-info"><p>' . esc_html( sprintf( _n( '%d new draft from your debriefs:', '%d new drafts from your debriefs:', count( $new ), 'tourbook' ), count( $new ) ) ) . ' ' . wp_kses_post( implode( ', ', $links ) ) . '. ' . esc_html__( 'Write the report, add photos, publish. Move a draft to the bin if you don\'t want it; it won\'t come back.', 'tourbook' ) . '</p></div>';
		}
	}
);

/* ---------- Settings page ---------- */

function tourbook_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s   = tourbook_auto_settings();
	$msg = '';
	if ( isset( $_POST['tourbook_settings'] ) && check_admin_referer( 'tourbook_settings' ) ) {
		$in           = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$s['enabled'] = empty( $in['tb_enabled'] ) ? 0 : 1;
		$s['repo']    = sanitize_text_field( isset( $in['tb_repo'] ) ? trim( $in['tb_repo'] ) : '' );
		$s['path']    = sanitize_text_field( isset( $in['tb_path'] ) ? trim( $in['tb_path'] ) : '' );
		$s['since']   = isset( $in['tb_since'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $in['tb_since'] ) ? $in['tb_since'] : '';
		if ( ! empty( $in['tb_token'] ) && ! tourbook_token_from_config() ) {
			$s['token'] = preg_replace( '/[^A-Za-z0-9_]/', '', $in['tb_token'] );
		}
		if ( ! empty( $in['tb_forget'] ) ) {
			$s['token']   = '';
			$s['enabled'] = 0;
		}
		$store = $s;
		if ( tourbook_token_from_config() ) {
			$store['token'] = ''; // Never copy the wp-config token into the database.
		}
		update_option( 'tourbook_auto', $store, false );
		if ( isset( $in['tb_el_tpl'] ) ) {
			update_option( 'tourbook_el_template', absint( $in['tb_el_tpl'] ) );
		}
		if ( isset( $in['tb_editor'] ) ) {
			update_option( 'tourbook_editor', 'blocks' === $in['tb_editor'] ? 'blocks' : 'elementor' );
		}
		$trim_before = (int) get_option( 'tourbook_trim_m', 200 );
		update_option( 'tourbook_trim_m', max( 0, min( 2000, (int) ( isset( $in['tb_trim'] ) ? $in['tb_trim'] : 200 ) ) ) );
		if ( (int) get_option( 'tourbook_trim_m', 200 ) !== $trim_before ) {
			tourbook_redo_all_tracks();
		}
		$ns     = tourbook_nolio_settings();
		$before = $ns;
		if ( ! empty( $in['tb_nolio_token'] ) && ! tourbook_nolio_token_from_config() ) {
			$ns['token'] = preg_replace( '/[^A-Za-z0-9_.\-]/', '', $in['tb_nolio_token'] );
		}
		if ( ! empty( $in['tb_nolio_forget'] ) ) {
			$ns['token'] = '';
		}
		$ns['ski'] = implode( ', ', tourbook_nolio_sports( isset( $in['tb_nolio_ski'] ) ? $in['tb_nolio_ski'] : '' ) );
		$ns['run'] = implode( ', ', tourbook_nolio_sports( isset( $in['tb_nolio_run'] ) ? $in['tb_nolio_run'] : '' ) );
		$nstore    = $ns;
		if ( tourbook_nolio_token_from_config() ) {
			$nstore['token'] = '';
		}
		update_option( 'tourbook_nolio', $nstore, false );
		if ( $before['token'] !== $ns['token'] || $before['ski'] !== $ns['ski'] || $before['run'] !== $ns['run'] ) {
			tourbook_nolio_flush();
		}
		tourbook_reschedule();
		$msg = __( 'Settings saved.', 'tourbook' );
	}
	if ( isset( $_POST['tourbook_overview_apply'] ) && check_admin_referer( 'tourbook_settings' ) ) {
		$pid = isset( $_POST['tb_overview_page'] ) ? absint( $_POST['tb_overview_page'] ) : 0;
		if ( empty( $_POST['tb_overview_ok'] ) ) {
			$msg = __( 'Tick the box to confirm that the page layout may be replaced.', 'tourbook' );
		} else {
			$msg = tourbook_apply_overview( $pid ) ? __( 'The overview design is on the page now. Open it to check, or put the old layout back below.', 'tourbook' ) : __( 'Could not change that page.', 'tourbook' );
		}
	}
	if ( isset( $_POST['tourbook_overview_undo'] ) && check_admin_referer( 'tourbook_settings' ) ) {
		$pid = isset( $_POST['tourbook_overview_undo'] ) ? absint( $_POST['tourbook_overview_undo'] ) : 0;
		$msg = tourbook_restore_overview( $pid ) ? __( 'The previous layout is back.', 'tourbook' ) : __( 'Nothing to put back.', 'tourbook' );
	}
	if ( isset( $_POST['tourbook_nolio_check'] ) && check_admin_referer( 'tourbook_settings' ) ) {
		$err = tourbook_nolio_test();
		$msg = $err ? $err : __( 'Nolio key works. Season numbers are read in the background and refreshed daily.', 'tourbook' );
		if ( ! $err ) {
			tourbook_nolio_flush();
		}
	}
	if ( isset( $_POST['tourbook_check'] ) && check_admin_referer( 'tourbook_settings' ) ) {
		$r   = tourbook_run_auto_import( true );
		$msg = $r['error'] ? $r['error'] : sprintf(
			/* translators: 1: new drafts, 2: updated drafts */
			__( 'Checked. %1$d new drafts, %2$d drafts filled in.', 'tourbook' ),
			count( $r['created'] ),
			$r['updated']
		);
	}
	$last = get_option( 'tourbook_auto_last' );
	$next = wp_next_scheduled( 'tourbook_auto_import' );

	echo '<div class="wrap"><h1>' . esc_html__( 'Tour book settings', 'tourbook' ) . '</h1>';
	if ( $msg ) {
		echo '<div class="notice notice-info"><p>' . esc_html( $msg ) . '</p></div>';
	}
	echo '<form method="post">';
	wp_nonce_field( 'tourbook_settings' );
	echo '<h2>' . esc_html__( 'Automatic import from the debrief app', 'tourbook' ) . '</h2>';
	echo '<p style="max-width:720px">' . esc_html__( 'Your debrief app backs itself up to a private GitHub repository (cloud sync). Once a day the tour book reads that file and creates a draft for every new tour, with the GPS track if the tour has one. Only public fields are kept; partners, group, decisions, reasons, story and lessons are dropped while reading. Nothing is published automatically.', 'tourbook' ) . '</p>';
	echo '<table class="form-table"><tbody>';
	echo '<tr><th scope="row">' . esc_html__( 'Turn on', 'tourbook' ) . '</th><td><label><input type="checkbox" name="tb_enabled" value="1"' . checked( $s['enabled'], 1, false ) . '> ' . esc_html__( 'Check for new debriefs every day', 'tourbook' ) . '</label></td></tr>';
	echo '<tr><th scope="row"><label for="tb_repo">' . esc_html__( 'Repository', 'tourbook' ) . '</label></th><td><input id="tb_repo" name="tb_repo" class="regular-text" value="' . esc_attr( $s['repo'] ) . '"></td></tr>';
	echo '<tr><th scope="row"><label for="tb_path">' . esc_html__( 'File', 'tourbook' ) . '</label></th><td><input id="tb_path" name="tb_path" class="regular-text" value="' . esc_attr( $s['path'] ) . '"></td></tr>';
	if ( tourbook_token_from_config() ) {
		echo '<tr><th scope="row">' . esc_html__( 'GitHub token', 'tourbook' ) . '</th><td>' . esc_html__( 'Read from TOURBOOK_GITHUB_TOKEN in wp-config.php (not stored in the database).', 'tourbook' );
	} else {
		echo '<tr><th scope="row"><label for="tb_token">' . esc_html__( 'GitHub token', 'tourbook' ) . '</label></th><td><input id="tb_token" name="tb_token" type="password" class="regular-text" autocomplete="new-password" placeholder="' . esc_attr( $s['token'] ? __( 'Saved. Leave empty to keep it.', 'tourbook' ) : 'github_pat_…' ) . '">';
	}
	if ( $s['token'] && ! tourbook_token_from_config() ) {
		echo ' <label><input type="checkbox" name="tb_forget" value="1"> ' . esc_html__( 'Remove token', 'tourbook' ) . '</label>';
	}
	echo '<p class="description">' . wp_kses_post( __( 'Create a <strong>read-only</strong> token: GitHub → Settings → Developer settings → Fine-grained tokens → Generate. Repository access: only the app-data repository. Permissions: Contents → Read-only. Use a separate token from the one in your apps. Safer: put it in wp-config.php as define( \'TOURBOOK_GITHUB_TOKEN\', \'…\' ); then it is not kept in the database.', 'tourbook' ) ) . '</p></td></tr>';
	echo '<tr><th scope="row"><label for="tb_since">' . esc_html__( 'Only tours from', 'tourbook' ) . '</label></th><td><input id="tb_since" name="tb_since" type="date" value="' . esc_attr( $s['since'] ) . '"><p class="description">' . esc_html__( 'Leave empty to bring in all past tours as drafts the first time.', 'tourbook' ) . '</p></td></tr>';
	echo '</tbody></table>';
	if ( tourbook_elementor_active() ) {
		$ed = get_option( 'tourbook_editor', 'elementor' );
		echo '<h2>' . esc_html__( 'Design of new tours', 'tourbook' ) . '</h2><table class="form-table"><tbody><tr><th scope="row">' . esc_html__( 'Edit new tours with', 'tourbook' ) . '</th><td>';
		echo '<label><input type="radio" name="tb_editor" value="elementor"' . checked( $ed, 'elementor', false ) . '> ' . esc_html__( 'Elementor, with the ready tour design (recommended)', 'tourbook' ) . '</label><br>';
		echo '<label><input type="radio" name="tb_editor" value="blocks"' . checked( $ed, 'blocks', false ) . '> ' . esc_html__( 'WordPress block editor, with the block layout', 'tourbook' ) . '</label>';
		echo '<p class="description">' . esc_html__( 'Applies to tours created from now on. Tours you already designed keep their design.', 'tourbook' ) . '</p></td></tr>';
		$tpls = get_posts( array( 'post_type' => 'elementor_library', 'numberposts' => 100, 'post_status' => 'publish', 'orderby' => 'title', 'order' => 'ASC' ) );
		$cur  = (int) get_option( 'tourbook_el_template', 0 );
		echo '<tr><th scope="row"><label for="tb_el_tpl">' . esc_html__( 'Elementor design', 'tourbook' ) . '</label></th><td><select id="tb_el_tpl" name="tb_el_tpl"><option value="0">' . esc_html__( 'Built-in tour design', 'tourbook' ) . '</option>';
		foreach ( $tpls as $tp ) {
			echo '<option value="' . esc_attr( $tp->ID ) . '"' . selected( $cur, $tp->ID, false ) . '>' . esc_html( $tp->post_title ) . '</option>';
		}
		echo '</select><p class="description">' . esc_html__( 'To change the design: import tourbook-tour-template.json under Templates → Saved Templates → Import, edit it in Elementor, then pick it here. Every new tour starts as a copy of it.', 'tourbook' ) . ' <a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=tourbook_el_export' ), 'tourbook_el_export' ) ) . '">' . esc_html__( 'Download the built-in design (.json)', 'tourbook' ) . '</a> · <a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=tourbook_el_export&design=overview' ), 'tourbook_el_export' ) ) . '">' . esc_html__( 'Download the overview page design (.json)', 'tourbook' ) . '</a> · <a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=tourbook_el_export&design=teaser' ), 'tourbook_el_export' ) ) . '">' . esc_html__( 'Download the homepage teaser (.json)', 'tourbook' ) . '</a></p></td></tr></tbody></table>';
		$pages = get_pages( array( 'post_status' => 'publish,draft,private', 'sort_column' => 'post_title' ) );
		echo '<h2>' . esc_html__( 'Overview page', 'tourbook' ) . '</h2><table class="form-table"><tbody><tr><th scope="row"><label for="tb_overview_page">' . esc_html__( 'Put the overview design on', 'tourbook' ) . '</label></th><td><select id="tb_overview_page" name="tb_overview_page">';
		foreach ( $pages as $pg ) {
			echo '<option value="' . esc_attr( $pg->ID ) . '"' . selected( false !== stripos( $pg->post_title, 'tour' ), true, false ) . '>' . esc_html( $pg->post_title . ( 'publish' === $pg->post_status ? '' : ' (' . $pg->post_status . ')' ) ) . '</option>';
		}
		echo '</select> <label><input type="checkbox" name="tb_overview_ok" value="1"> ' . esc_html__( 'replace this page\'s layout', 'tourbook' ) . '</label> <button class="button" name="tourbook_overview_apply" value="1">' . esc_html__( 'Put design on page', 'tourbook' ) . '</button>';
		echo '<p class="description">' . esc_html__( 'Logo, title, intro, featured tour, season in numbers, map, tour cards, summit register, on a white Elementor Canvas page. The page\'s current layout is kept and can be put back here.', 'tourbook' ) . '</p>';
		foreach ( $pages as $pg ) {
			$prev = get_post_meta( $pg->ID, '_tb_prev_elementor', true );
			if ( is_array( $prev ) ) {
				echo '<p><button class="button-link" name="tourbook_overview_undo" value="' . esc_attr( $pg->ID ) . '">' . esc_html( sprintf( /* translators: page title */ __( 'Put back the previous layout of "%s"', 'tourbook' ), $pg->post_title ) ) . '</button></p>';
			}
		}
		echo '</td></tr></tbody></table>';
	}
	$ns = tourbook_nolio_settings();
	echo '<h2>' . esc_html__( 'Whole season from Nolio', 'tourbook' ) . '</h2>';
	echo '<p style="max-width:720px">' . esc_html__( 'For the "Season in numbers" widget: the lines under the tour numbers count every session logged in Nolio, also short training laps. Only totals are read and shown (days or runs, kilometres, vertical metres), never names, places or times of a workout. Read in the background and refreshed once a day.', 'tourbook' ) . '</p><table class="form-table"><tbody>';
	if ( tourbook_nolio_token_from_config() ) {
		echo '<tr><th scope="row">' . esc_html__( 'Nolio key', 'tourbook' ) . '</th><td>' . esc_html__( 'Read from TOURBOOK_NOLIO_TOKEN in wp-config.php (not stored in the database).', 'tourbook' );
	} else {
		echo '<tr><th scope="row"><label for="tb_nolio_token">' . esc_html__( 'Nolio key', 'tourbook' ) . '</label></th><td><input id="tb_nolio_token" name="tb_nolio_token" type="password" class="regular-text" autocomplete="new-password" placeholder="' . esc_attr( $ns['token'] ? __( 'Saved. Leave empty to keep it.', 'tourbook' ) : '' ) . '">';
		if ( $ns['token'] ) {
			echo ' <label><input type="checkbox" name="tb_nolio_forget" value="1"> ' . esc_html__( 'Remove key', 'tourbook' ) . '</label>';
		}
	}
	echo '<p class="description">' . wp_kses_post( __( 'A personal access token with <strong>real:read</strong> only. Make a new one just for the website, not the one of the debrief app, so you can revoke it on its own. Safer: put it in wp-config.php as define( \'TOURBOOK_NOLIO_TOKEN\', \'…\' );', 'tourbook' ) ) . '</p></td></tr>';
	echo '<tr><th scope="row"><label for="tb_nolio_ski">' . esc_html__( 'Ski mountaineering line: Nolio sports', 'tourbook' ) . '</label></th><td><input id="tb_nolio_ski" name="tb_nolio_ski" class="regular-text code" value="' . esc_attr( $ns['ski'] ) . '"><p class="description">' . esc_html__( 'Counts days. Sport ids, separated by commas. Default: Ski mountaineering.', 'tourbook' ) . '</p></td></tr>';
	echo '<tr><th scope="row"><label for="tb_nolio_run">' . esc_html__( 'Trail running line: Nolio sports', 'tourbook' ) . '</label></th><td><input id="tb_nolio_run" name="tb_nolio_run" class="regular-text code" value="' . esc_attr( $ns['run'] ) . '"><p class="description">' . esc_html__( 'Counts runs and kilometres. Default: Trail running.', 'tourbook' ) . '</p>';
	if ( $ns['token'] ) {
		echo '<p><button class="button" name="tourbook_nolio_check" value="1">' . esc_html__( 'Test Nolio key', 'tourbook' ) . '</button></p>';
	}
	$nl = get_option( 'tourbook_nolio_last' );
	if ( is_array( $nl ) && ! empty( $nl['time'] ) ) {
		echo '<p class="description">' . esc_html( sprintf( /* translators: 1: date and time, 2: result */ __( 'Last read: %1$s, %2$s', 'tourbook' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $nl['time'] ), $nl['error'] ? $nl['error'] : __( 'ok', 'tourbook' ) ) ) . '</p>';
	}
	echo '</td></tr></tbody></table>';
	echo '<h2>' . esc_html__( 'Route privacy', 'tourbook' ) . '</h2><table class="form-table"><tbody>';
	echo '<tr><th scope="row"><label for="tb_trim">' . esc_html__( 'Hide start and end of summer routes', 'tourbook' ) . '</label></th><td><input id="tb_trim" name="tb_trim" type="number" min="0" max="2000" step="50" value="' . esc_attr( (int) get_option( 'tourbook_trim_m', 200 ) ) . '"> m<p class="description">' . esc_html__( 'For trail runs, fastpacking and hikes, the first and last metres, and everything that close to the start or the end point, are left off the map, the tour map dot and the GPX download, so a run that starts at home does not show where you live. Routes too short for that are not shown at all. Times are never published. Ski tours always show the whole route. 0 shows everything.', 'tourbook' ) . '</p></td></tr>';
	echo '</tbody></table>';
	// What the server can do for privacy.
	$ok  = '<span style="color:#008a20">✓</span> ';
	$bad = '<span style="color:#b32d2e">✗</span> ';
	echo '<h2>' . esc_html__( 'Server check', 'tourbook' ) . '</h2><ul style="list-style:none;margin-left:0">';
	echo '<li>' . ( class_exists( 'Imagick' ) ? $ok . esc_html__( 'Imagick: location data is removed from tour photos.', 'tourbook' ) : $bad . esc_html__( 'No Imagick: photos with a GPS position are refused for tours. Ask your host to enable the PHP Imagick extension.', 'tourbook' ) ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<li>' . ( class_exists( 'XMLReader' ) ? $ok . esc_html__( 'XMLReader: GPX files can be read.', 'tourbook' ) : $bad . esc_html__( 'No XMLReader: GPX files cannot be read. Ask your host to enable it.', 'tourbook' ) ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<li>' . ( tourbook_token_from_config() ? $ok . esc_html__( 'GitHub token kept in wp-config.php.', 'tourbook' ) : esc_html__( '• GitHub token kept in the database (fine; wp-config.php is safer).', 'tourbook' ) ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '</ul>';
	echo '<p class="submit"><button class="button button-primary" name="tourbook_settings" value="1">' . esc_html__( 'Save settings', 'tourbook' ) . '</button> ';
	if ( $s['token'] ) {
		echo '<button class="button" name="tourbook_check" value="1">' . esc_html__( 'Check now', 'tourbook' ) . '</button>';
	}
	echo '</p></form>';
	if ( is_array( $last ) ) {
		echo '<p class="description">' . esc_html(
			sprintf(
				/* translators: 1: date and time, 2: result */
				__( 'Last check: %1$s, %2$s', 'tourbook' ),
				wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $last['time'] ),
				$last['error'] ? $last['error'] : sprintf( _n( '%d new draft.', '%d new drafts.', count( $last['created'] ), 'tourbook' ), count( $last['created'] ) )
			)
		);
		if ( $next ) {
			echo ' ' . esc_html( sprintf( /* translators: date and time */ __( 'Next check: %s.', 'tourbook' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $next ) ) );
		}
		echo '</p>';
	}
	echo '</div>';
}

/* Download of the built-in Elementor design. */
add_action(
	'admin_post_tourbook_el_export',
	function () {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'tourbook_el_export' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'tourbook' ) );
		}
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		$design = isset( $_GET['design'] ) ? sanitize_key( wp_unslash( $_GET['design'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$files  = array(
			'overview' => array( 'tourbook-overview-template.json', 'tourbook_overview_export' ),
			'teaser'   => array( 'tourbook-homepage-teaser.json', 'tourbook_teaser_export' ),
			''         => array( 'tourbook-tour-template.json', 'tourbook_elementor_export' ),
		);
		$f      = isset( $files[ $design ] ) ? $files[ $design ] : $files[''];
		header( 'Content-Disposition: attachment; filename=' . $f[0] );
		echo wp_json_encode( call_user_func( $f[1] ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}
);
