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

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'edit.php?post_type=tour', __( 'Import debriefs', 'tourbook' ), __( 'Import debriefs', 'tourbook' ), 'edit_posts', 'tourbook-import', 'tourbook_import_page' );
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
	if ( $pr ) {
		/* translators: list of avalanche problems */
		$cond[] = sprintf( __( 'Avalanche problems in the bulletin: %s.', 'tourbook' ), implode( ', ', $pr ) );
	}

	$date = $s( 'date' );
	$name = $s( 'name' );
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) || '' === $name ) {
		return null;
	}
	$danger = (int) $s( 'danger' );
	$high   = (int) round( $num( $s( 'maxElev' ) ) );
	return array(
		'debrief_id' => substr( preg_replace( '/[^A-Za-z0-9_-]/', '', $s( 'id' ) ), 0, 64 ),
		'title'      => sanitize_text_field( $name ),
		'date'       => $date,
		'region'     => sanitize_text_field( $s( 'region' ) ),
		'danger'     => ( $danger >= 1 && $danger <= 5 ) ? $danger : '',
		'high'       => $high > 0 && $high < 9000 ? $high : '',
		'distance'   => $num( $s( 'dist' ) ) ? round( $num( $s( 'dist' ) ), 1 ) : '',
		'vert'       => $num( $s( 'gain' ) ) ? (int) round( $num( $s( 'gain' ) ) ) : '',
		'turned'     => 'turned' === $s( 'plan' ) ? 1 : '',
		'conditions' => implode( ' ', $cond ),
	);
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
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	$key    = 'tourbook_import_' . get_current_user_id();
	$notice = '';
	$error  = '';

	// Step 2: create drafts.
	if ( isset( $_POST['tourbook_create'] ) && check_admin_referer( 'tourbook_import_create' ) ) {
		$list    = get_transient( $key );
		$pick    = isset( $_POST['pick'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['pick'] ) ) : array();
		$act     = isset( $_POST['activity'] ) ? sanitize_key( wp_unslash( $_POST['activity'] ) ) : 'ski';
		$peaks   = ! empty( $_POST['peaks'] );
		$done    = tourbook_imported_ids();
		$created = 0;
		if ( is_array( $list ) ) {
			foreach ( $pick as $i ) {
				if ( ! isset( $list[ $i ] ) ) {
					continue;
				}
				$t = $list[ $i ];
				if ( $t['debrief_id'] && isset( $done[ $t['debrief_id'] ] ) ) {
					continue;
				}
				$id = wp_insert_post(
					array(
						'post_type'   => 'tour',
						'post_status' => 'draft',
						'post_title'  => $t['title'],
					),
					true
				);
				if ( is_wp_error( $id ) ) {
					continue;
				}
				$fields             = $t;
				$fields['activity'] = $act;
				unset( $fields['title'], $fields['debrief_id'] );
				tourbook_save_fields( $id, $fields, true );
				if ( $t['debrief_id'] ) {
					update_post_meta( $id, '_tb_debrief_id', $t['debrief_id'] );
				}
				if ( $peaks && ! $t['turned'] ) {
					$term = term_exists( $t['title'], 'tour_peak' );
					if ( ! $term ) {
						$term = wp_insert_term( $t['title'], 'tour_peak' );
						if ( ! is_wp_error( $term ) && $t['high'] ) {
							update_term_meta( $term['term_id'], '_tb_height', $t['high'] );
						}
					}
					if ( ! is_wp_error( $term ) ) {
						wp_set_object_terms( $id, array( (int) $term['term_id'] ), 'tour_peak' );
					}
				}
				$created++;
			}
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
			$raw = file_get_contents( $_FILES['debrief']['tmp_name'] ); // phpcs:ignore
		} elseif ( ! empty( $_POST['paste'] ) ) {
			$raw = wp_unslash( $_POST['paste'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		}
		$data = json_decode( (string) $raw, true );
		$src  = null;
		if ( is_array( $data ) && isset( $data['tours'] ) && is_array( $data['tours'] ) ) {
			$src = $data['tours'];
		} elseif ( is_array( $data ) && isset( $data[0] ) ) {
			$src = $data;
		}
		if ( null === $src ) {
			$error = __( 'This does not look like a Tour Debrief export. In the debrief app use Settings → Export backup (.json).', 'tourbook' );
		} else {
			$list = array();
			foreach ( $src as $d ) {
				$p = tourbook_debrief_public( $d );
				if ( $p ) {
					$list[] = $p;
				}
			}
			unset( $data, $src, $raw );
			usort(
				$list,
				function ( $a, $b ) {
					return strcmp( $b['date'], $a['date'] );
				}
			);
			set_transient( $key, $list, HOUR_IN_SECONDS );
			if ( ! $list ) {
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
			echo '<td>' . esc_html( tourbook_date( $t['date'] ) ) . '</td><td><strong>' . esc_html( $t['title'] ) . '</strong>' . ( $t['turned'] ? ' <em>' . esc_html__( '(turned back)', 'tourbook' ) . '</em>' : '' );
			if ( $have ) {
				echo '<br><a href="' . esc_url( get_edit_post_link( $have ) ) . '">' . esc_html__( 'Already imported', 'tourbook' ) . '</a>';
			}
			echo '</td><td>' . esc_html( $t['region'] ) . '</td><td>' . ( $t['danger'] ? tourbook_danger_chip( $t['danger'] ) : '–' ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput
			echo '<td>' . esc_html( ( $t['vert'] ? tourbook_num( $t['vert'] ) . ' m' : '–' ) . ' / ' . ( $t['distance'] ? tourbook_km( $t['distance'] ) . ' km' : '–' ) . ' / ' . ( $t['high'] ? tourbook_num( $t['high'] ) . ' m' : '–' ) ) . '</td>';
			echo '<td>' . esc_html( $t['conditions'] ) . '</td></tr>';
		}
		echo '</tbody></table>';
		echo '<p><label>' . esc_html__( 'Activity for these tours', 'tourbook' ) . ' <select name="activity">';
		foreach ( tourbook_activities() as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '">' . esc_html( $l ) . '</option>';
		}
		echo '</select></label></p>';
		echo '<p><label><input type="checkbox" name="peaks" value="1" checked> ' . esc_html__( 'Add each tour name to the peak register (skipped for turned-back tours). You can rename or merge peaks later under Tour book → Peaks.', 'tourbook' ) . '</label></p>';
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
