<?php
/**
 * Photo inbox: photos added in the debrief app on the phone arrive in a separate branch ("photo-inbox") of the
 * private app-data repository. Once an hour (and after each debrief import) this reads that branch with the
 * READ-ONLY token, puts every new photo into the media library and into the photo list of the matching tour
 * draft, and remembers the photo ids. A public list of those opaque ids tells the app which photos have arrived,
 * so it can empty the inbox. The site never writes to GitHub.
 *
 * @package Tourbook
 */

defined( 'ABSPATH' ) || exit;

const TOURBOOK_INBOX_BRANCH = 'photo-inbox';
const TOURBOOK_INBOX_MAX    = 15728640; // 15 MB per photo; the app sends about 1 MB.
const TOURBOOK_INBOX_BATCH  = 12;       // Photos per run, so a big batch cannot time out.

/* ---------- What has arrived ---------- */

/** Photo id => attachment id of every photo imported so far. */
function tourbook_inbox_done() {
	return (array) get_option( 'tourbook_inbox_done', array() );
}

/** Photo id => git blob SHA-1 of the file that was imported (what GitHub lists for that file). */
function tourbook_inbox_shas() {
	return (array) get_option( 'tourbook_inbox_sha', array() );
}

/** Git's own fingerprint of a file: sha1( "blob <size>\0<bytes>" ). */
function tourbook_git_blob_sha( $bin ) {
	return sha1( 'blob ' . strlen( $bin ) . "\0" . $bin );
}

/**
 * Public, read-only, and deliberately NOT a list: the phone asks about specific photo ids (random 48-bit values only the
 * private repo reveals) and gets back {id: fingerprint} for those the site has imported. Nobody can ask "what is on this
 * site", so the endpoint exposes no counts, timing or tour information. The app removes a file from its inbox only when
 * id AND fingerprint match the file it holds.
 */
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'tourbook/v1',
			'/photo-ack',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'args'                => array(
					'ids' => array(
						'required'          => true,
						'validate_callback' => function ( $v ) {
							return is_string( $v ) && strlen( $v ) <= 40 * 13 && (bool) preg_match( '/^[a-f0-9]{12}(,[a-f0-9]{12}){0,39}$/', $v );
						},
					),
				),
				'callback'            => function ( $req ) {
					$done = tourbook_inbox_done();
					$shas = tourbook_inbox_shas();
					$out  = array();
					foreach ( array_unique( explode( ',', (string) $req['ids'] ) ) as $id ) {
						if ( isset( $done[ $id ], $shas[ $id ] ) ) {
							$out[ $id ] = (string) $shas[ $id ];
						}
					}
					$r = new WP_REST_Response( array( 'ack' => (object) $out ) );
					$r->header( 'Cache-Control', 'no-store' );
					return $r;
				},
			)
		);
	}
);

/* ---------- Schedule ---------- */

add_action( 'tourbook_photo_inbox', 'tourbook_inbox_run' );
add_action( 'tourbook_auto_import', 'tourbook_inbox_run', 20 );
add_action(
	'init',
	function () {
		$s = tourbook_auto_settings();
		if ( $s['enabled'] && $s['token'] && ! wp_next_scheduled( 'tourbook_photo_inbox' ) ) {
			wp_schedule_event( time() + 600, 'hourly', 'tourbook_photo_inbox' );
		}
	}
);
register_deactivation_hook(
	TOURBOOK_FILE,
	function () {
		wp_clear_scheduled_hook( 'tourbook_photo_inbox' );
	}
);

/* ---------- GitHub (read only, fixed host, HTTPS) ---------- */

function tourbook_inbox_get( $s, $url, $raw = false, $max = 1048576 ) {
	$r = wp_safe_remote_get(
		$url,
		array(
			'timeout'             => 25,
			'redirection'         => 0,
			'sslverify'           => true,
			'limit_response_size' => $max + 1,
			'headers'             => array(
				'Authorization'        => 'Bearer ' . $s['token'],
				'Accept'               => $raw ? 'application/vnd.github.raw+json' : 'application/vnd.github+json',
				'X-GitHub-Api-Version' => '2022-11-28',
				'User-Agent'           => 'tourbook-wordpress-plugin',
			),
		)
	);
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	$code = wp_remote_retrieve_response_code( $r );
	if ( 404 === $code ) {
		return null; // No inbox yet (or just emptied).
	}
	if ( 200 !== $code || strlen( wp_remote_retrieve_body( $r ) ) > $max ) {
		/* translators: %d: HTTP status */
		return new WP_Error( 'tourbook_inbox', sprintf( __( 'GitHub answered with error %d.', 'tourbook' ), $code ) );
	}
	return wp_remote_retrieve_body( $r );
}

/**
 * Photos waiting in the inbox: path => array( debrief id, photo id, extension ).
 * Only paths of the exact shape inbox/<debrief id>/<sort>-<photo id>.<webp|jpg> count.
 */
function tourbook_inbox_list( $s ) {
	$body = tourbook_inbox_get( $s, 'https://api.github.com/repos/' . $s['repo'] . '/git/trees/' . TOURBOOK_INBOX_BRANCH . '?recursive=1', false, 4194304 );
	if ( null === $body || is_wp_error( $body ) ) {
		return $body;
	}
	$tree = json_decode( $body, true, 16 );
	$out  = array();
	foreach ( (array) ( $tree['tree'] ?? array() ) as $n ) {
		if ( ( $n['type'] ?? '' ) !== 'blob' || empty( $n['path'] ) || (int) ( $n['size'] ?? 0 ) > TOURBOOK_INBOX_MAX ) {
			continue;
		}
		if ( preg_match( '#^inbox/([A-Za-z0-9_-]{1,40})/([a-z0-9]{1,12})-([a-f0-9]{12})\.(webp|jpg)$#', $n['path'], $m ) ) {
			$out[ $n['path'] ] = array( $m[1], $m[3], $m[4] );
		}
	}
	ksort( $out ); // Same order as the phone added them.
	return $out;
}

/* ---------- Import ---------- */

function tourbook_inbox_run() {
	$s = tourbook_auto_settings();
	if ( ! $s['enabled'] || ! $s['token'] || ! preg_match( '#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', $s['repo'] ) ) {
		return;
	}
	if ( get_transient( 'tourbook_inbox_lock' ) ) {
		return;
	}
	set_transient( 'tourbook_inbox_lock', 1, 5 * MINUTE_IN_SECONDS );
	$res = array( 'time' => time(), 'added' => 0, 'error' => '' );
	try {
		$list = tourbook_inbox_list( $s );
		if ( is_wp_error( $list ) ) {
			$res['error'] = $list->get_error_message();
		} elseif ( $list ) {
			$res = tourbook_inbox_import( $s, $list, $res );
		}
	} catch ( Throwable $e ) {
		$res['error'] = $e->getMessage();
	}
	update_option( 'tourbook_inbox_last', $res, false );
	delete_transient( 'tourbook_inbox_lock' );
}

function tourbook_inbox_import( $s, $list, $res ) {
	$done  = tourbook_inbox_done();
	$shas  = tourbook_inbox_shas();
	$tours = tourbook_imported_ids();
	$n     = 0;
	foreach ( $list as $path => $info ) {
		list( $debrief, $id, $ext ) = $info;
		if ( isset( $done[ $id ] ) ) {
			if ( ! isset( $shas[ $id ] ) && $n < TOURBOOK_INBOX_BATCH ) { // Imported by an older version: record its fingerprint so the phone can confirm it.
				$old = tourbook_inbox_get( $s, 'https://api.github.com/repos/' . $s['repo'] . '/contents/' . implode( '/', array_map( 'rawurlencode', explode( '/', $path ) ) ) . '?ref=' . TOURBOOK_INBOX_BRANCH, true, TOURBOOK_INBOX_MAX );
				if ( is_string( $old ) ) {
					$shas[ $id ] = tourbook_git_blob_sha( $old );
					update_option( 'tourbook_inbox_sha', $shas, false );
				}
				++$n;
			}
			continue;
		}
		if ( ! isset( $tours[ $debrief ] ) ) {
			continue; // The tour is not on the site yet; the next run tries again.
		}
		if ( $n >= TOURBOOK_INBOX_BATCH ) {
			$res['more'] = true;
			break;
		}
		$url = 'https://api.github.com/repos/' . $s['repo'] . '/contents/' . implode( '/', array_map( 'rawurlencode', explode( '/', $path ) ) ) . '?ref=' . TOURBOOK_INBOX_BRANCH;
		$bin = tourbook_inbox_get( $s, $url, true, TOURBOOK_INBOX_MAX );
		if ( ! is_string( $bin ) ) {
			$res['error'] = is_wp_error( $bin ) ? $bin->get_error_message() : __( 'A photo could not be read.', 'tourbook' );
			continue;
		}
		$att = tourbook_inbox_store( $bin, $tours[ $debrief ], $id, $ext );
		if ( is_wp_error( $att ) ) {
			$res['error'] = $att->get_error_message();
			continue;
		}
		$done[ $id ] = (int) $att;
		$shas[ $id ] = tourbook_git_blob_sha( $bin );
		update_option( 'tourbook_inbox_sha', $shas, false );
		update_option( 'tourbook_inbox_done', $done, false ); // After every photo, so none is added twice.
		$n++;
	}
	$res['added'] = $n;
	return $res;
}

/**
 * One photo into the media library and the tour's photo list. Fail closed: only real WebP/JPEG files, and a file
 * that still carries a location after cleaning is dropped (checked here again, whatever the phone did).
 *
 * @return int|WP_Error Attachment id.
 */
function tourbook_inbox_store( $bin, $post_id, $id, $ext ) {
	$ok = ( 'webp' === $ext && 'RIFF' === substr( $bin, 0, 4 ) && 'WEBP' === substr( $bin, 8, 4 ) ) || ( 'jpg' === $ext && "\xFF\xD8\xFF" === substr( $bin, 0, 3 ) );
	$sz = $ok ? @getimagesizefromstring( $bin ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors
	if ( ! $sz || ! in_array( $sz['mime'], array( 'image/webp', 'image/jpeg' ), true ) ) {
		return new WP_Error( 'tourbook_inbox', __( 'A file in the photo inbox is not a photo, so it was skipped.', 'tourbook' ) );
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$tmp = wp_tempnam( $id . '.' . $ext );
	if ( ! $tmp || false === file_put_contents( $tmp, $bin ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
		return new WP_Error( 'tourbook_inbox', __( 'Could not save a photo on the server.', 'tourbook' ) );
	}
	$clean = class_exists( 'Imagick' ) ? tourbook_strip_location( $tmp ) : false === tourbook_image_has_location( $tmp );
	if ( ! $clean ) {
		wp_delete_file( $tmp );
		return new WP_Error( 'tourbook_inbox', __( 'A photo in the inbox still contained a location and was not imported.', 'tourbook' ) );
	}
	$att = media_handle_sideload( array( 'name' => 'tour-' . $id . '.' . $ext, 'tmp_name' => $tmp ), $post_id, '' );
	if ( is_wp_error( $att ) ) {
		wp_delete_file( $tmp );
		return $att;
	}
	if ( 'publish' !== get_post_status( $post_id ) ) {
		$ids   = tourbook_photo_ids( get_post_meta( $post_id, '_tb_photos', true ) );
		$ids[] = (int) $att;
		update_post_meta( $post_id, '_tb_photos', implode( ',', array_unique( $ids ) ) );
		tourbook_photos_featured( $post_id );
	}
	return (int) $att;
}
