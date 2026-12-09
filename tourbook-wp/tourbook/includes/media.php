<?php
/**
 * Photos as WebP: new JPEG/HEIC uploads are converted when they are uploaded (longest side capped, upright,
 * no metadata), every generated size is WebP, and existing photos can be converted from Tour book → Privacy.
 * Size cap and quality: Tour book → Tour pages. When the server cannot write WebP nothing is converted.
 */

defined( 'ABSPATH' ) || exit;

/** Can this server write WebP, and is the switch on? */
function tourbook_webp_on() {
	static $ok = null;
	if ( null === $ok ) {
		$ok = function_exists( 'wp_image_editor_supports' ) && wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) );
	}
	return (bool) apply_filters( 'tourbook_webp_on', $ok && (int) tourbook_design( 'webp' ) );
}

/* Same size limit for the biggest copy as for the converted upload. */
add_filter(
	'big_image_size_threshold',
	function ( $threshold ) {
		return tourbook_webp_on() ? max( 800, (int) tourbook_design( 'img_max' ) ) : $threshold;
	},
	20
);

/* Every smaller size is WebP too (JPEG sources). PNG stays PNG (logos, screenshots). */
add_filter(
	'image_editor_output_format',
	function ( $formats ) {
		if ( tourbook_webp_on() ) {
			$formats['image/jpeg'] = 'image/webp';
			$formats['image/heic'] = 'image/webp';
			$formats['image/heif'] = 'image/webp';
		}
		return $formats;
	}
);
add_filter(
	'wp_editor_set_quality',
	function ( $q, $mime ) {
		return 'image/webp' === $mime && tourbook_webp_on() ? max( 40, min( 100, (int) tourbook_design( 'webp_q' ) ) ) : $q;
	},
	20,
	2
);

/**
 * Convert one image file to WebP next to it: upright, longest side at most the cap, no metadata.
 *
 * @param string $src  Source file.
 * @param string $dir  Folder for the new file.
 * @param string $name Name without extension.
 * @return string|WP_Error New file path.
 */
function tourbook_make_webp( $src, $dir, $name ) {
	$ed = wp_get_image_editor( $src );
	if ( is_wp_error( $ed ) ) {
		return $ed;
	}
	if ( method_exists( $ed, 'maybe_exif_rotate' ) ) {
		$ed->maybe_exif_rotate();
	}
	$sz  = $ed->get_size();
	$max = max( 800, (int) tourbook_design( 'img_max' ) );
	if ( $sz && ( $sz['width'] > $max || $sz['height'] > $max ) ) {
		$r = $ed->resize( $max, $max, false );
		if ( is_wp_error( $r ) ) {
			return $r;
		}
	}
	$ed->set_quality( max( 40, min( 100, (int) tourbook_design( 'webp_q' ) ) ) );
	$dest = trailingslashit( $dir ) . wp_unique_filename( $dir, sanitize_file_name( $name ) . '.webp' );
	$saved = $ed->save( $dest, 'image/webp' );
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}
	$file = $saved['path'];
	// No metadata, whichever editor wrote the file; if a position is still in it, the file is dropped.
	if ( ! tourbook_strip_location( $file ) && false !== tourbook_image_has_location( $file ) ) {
		wp_delete_file( $file );
		return new WP_Error( 'tourbook_webp', __( 'The location could not be removed.', 'tourbook' ) );
	}
	return $file;
}

/* New uploads: JPEG / HEIC photos become WebP right away, before the sizes are made. Falls back to the original. */
add_filter(
	'wp_handle_upload',
	function ( $upload ) {
		if ( empty( $upload['file'] ) || empty( $upload['type'] ) || ! in_array( $upload['type'], array( 'image/jpeg', 'image/heic', 'image/heif' ), true ) || ! tourbook_webp_on() ) {
			return $upload;
		}
		$dir  = dirname( $upload['file'] );
		$name = pathinfo( $upload['file'], PATHINFO_FILENAME );
		$new  = tourbook_make_webp( $upload['file'], $dir, $name );
		if ( is_wp_error( $new ) || ! file_exists( $new ) || filesize( $new ) < 100 ) {
			return $upload; // Keep the original (it is still cleaned by the next step).
		}
		wp_delete_file( $upload['file'] );
		$upload['url']  = trailingslashit( dirname( $upload['url'] ) ) . rawurlencode( basename( $new ) );
		$upload['file'] = $new;
		$upload['type'] = 'image/webp';
		return $upload;
	},
	5
);

/** Rewrite links to converted files in page content and Elementor designs (plain and JSON-escaped). */
function tourbook_rewrite_media_urls( $map ) {
	global $wpdb;
	$up   = wp_get_upload_dir();
	$rel  = function ( $url ) use ( $up ) {
		$base = trailingslashit( $up['baseurl'] );
		return 0 === strpos( $url, $base ) ? substr( $url, strlen( $base ) ) : '';
	};
	$pairs = array();
	foreach ( $map as $old => $new ) {
		$o = $rel( $old );
		$n = $rel( $new );
		if ( '' !== $o && '' !== $n && $o !== $n ) {
			$pairs[ $o ] = $n;
		}
	}
	uksort(
		$pairs,
		function ( $a, $b ) {
			return strlen( $b ) - strlen( $a );
		}
	);
	foreach ( $pairs as $o => $n ) {
		foreach ( array( array( $o, $n ), array( str_replace( '/', '\\/', $o ), str_replace( '/', '\\/', $n ) ) ) as $p ) {
			$like = '%' . $wpdb->esc_like( $p[0] ) . '%';
			$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->posts} SET post_content = REPLACE(post_content, %s, %s) WHERE post_content LIKE %s AND post_type <> 'revision'", $p[0], $p[1], $like ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->postmeta} SET meta_value = REPLACE(meta_value, %s, %s) WHERE meta_key = '_elementor_data' AND meta_value LIKE %s", $p[0], $p[1], $like ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
	}
	if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->files_manager ) ) {
		\Elementor\Plugin::$instance->files_manager->clear_cache();
	}
	clean_post_cache( 0 );
	wp_cache_flush();
}

/**
 * Convert a photo that is already in the media library to WebP: new file (capped, upright, clean), new sizes,
 * old JPEG files deleted, links in pages and Elementor designs updated. Returns 'converted', 'skipped' or an error text.
 */
function tourbook_convert_existing( $id ) {
	$id = (int) $id;
	if ( ! tourbook_webp_on() || ! wp_attachment_is_image( $id ) ) {
		return 'skipped';
	}
	$mime = get_post_mime_type( $id );
	if ( ! in_array( $mime, array( 'image/jpeg', 'image/heic', 'image/heif' ), true ) ) {
		return 'skipped';
	}
	$main = (string) get_attached_file( $id );
	$meta = wp_get_attachment_metadata( $id );
	$dir  = dirname( $main );
	$src  = $main;
	if ( is_array( $meta ) && ! empty( $meta['original_image'] ) && is_readable( $dir . '/' . $meta['original_image'] ) ) {
		$src = $dir . '/' . $meta['original_image']; // The unscaled upload is the best source.
	}
	if ( ! is_readable( $src ) ) {
		return __( 'file missing', 'tourbook' );
	}
	// Old addresses, to point links at the new files.
	$old_files = tourbook_image_files( $id );
	$old_url   = (string) wp_get_attachment_url( $id );
	$base_url  = trailingslashit( dirname( $old_url ) );
	$old_map   = array( $old_url => 'main' );
	if ( is_array( $meta ) ) {
		if ( ! empty( $meta['original_image'] ) ) {
			$old_map[ $base_url . $meta['original_image'] ] = 'main';
		}
		foreach ( (array) ( $meta['sizes'] ?? array() ) as $key => $sz ) {
			if ( ! empty( $sz['file'] ) ) {
				$old_map[ $base_url . $sz['file'] ] = $key;
			}
		}
	}
	$new = tourbook_make_webp( $src, $dir, preg_replace( '/-scaled$/', '', pathinfo( $main, PATHINFO_FILENAME ) ) );
	if ( is_wp_error( $new ) ) {
		return $new->get_error_message();
	}
	update_attached_file( $id, $new );
	wp_update_post( array( 'ID' => $id, 'post_mime_type' => 'image/webp' ) );
	$nm = wp_generate_attachment_metadata( $id, $new );
	wp_update_attachment_metadata( $id, $nm );
	$new_url  = (string) wp_get_attachment_url( $id );
	$new_base = trailingslashit( dirname( $new_url ) );
	$map      = array();
	foreach ( $old_map as $u => $key ) {
		$map[ $u ] = 'main' === $key || empty( $nm['sizes'][ $key ]['file'] ) ? $new_url : $new_base . $nm['sizes'][ $key ]['file'];
	}
	foreach ( $old_files as $f ) {
		if ( $f !== $new ) {
			wp_delete_file( $f );
		}
	}
	tourbook_rewrite_media_urls( $map );
	tourbook_clean_image( $id );
	return 'converted';
}

/* WordPress can save the main file as WebP while the library still says JPEG (when the output format is changed): keep them in step. */
add_filter(
	'wp_update_attachment_metadata',
	function ( $data, $id ) {
		$file = (string) get_attached_file( $id );
		if ( $file && 'webp' === strtolower( pathinfo( $file, PATHINFO_EXTENSION ) ) && 'image/webp' !== get_post_mime_type( $id ) ) {
			wp_update_post( array( 'ID' => $id, 'post_mime_type' => 'image/webp' ) );
			// The JPEG the WebP was made from is not needed (and would stay public): remove it.
			if ( is_array( $data ) && ! empty( $data['original_image'] ) && preg_match( '/\.(jpe?g|heic|heif)$/i', $data['original_image'] ) ) {
				wp_delete_file( dirname( $file ) . '/' . $data['original_image'] );
				unset( $data['original_image'] );
			}
		}
		return $data;
	},
	5,
	2
);
