<?php
/**
 * Tour photos: one ordered list per tour (Tour details → Photos), used to fill
 * the empty photo galleries of the tour design, plus location stripping on upload.
 *
 * @package Tourbook
 */

defined( 'ABSPATH' ) || exit;

/** Clean list of image attachment ids from "1,2,3", an array of ids or Elementor gallery items. */
function tourbook_photo_ids( $raw ) {
	if ( is_string( $raw ) ) {
		$raw = explode( ',', $raw );
	}
	$ids = array();
	foreach ( (array) $raw as $item ) {
		$id = is_array( $item ) ? ( isset( $item['id'] ) ? absint( $item['id'] ) : 0 ) : absint( $item );
		if ( $id && ! in_array( $id, $ids, true ) && wp_attachment_is_image( $id ) ) {
			$ids[] = $id;
		}
	}
	return $ids;
}

/** The first photo becomes the featured image when the tour has none. */
function tourbook_photos_featured( $post_id ) {
	$ids = tourbook_photo_ids( get_post_meta( $post_id, '_tb_photos', true ) );
	if ( $ids && ! has_post_thumbnail( $post_id ) ) {
		set_post_thumbnail( $post_id, $ids[0] );
	}
}

/** Photo layouts for the Tour photos widget. */
function tourbook_photo_layouts() {
	return array(
		'mosaic' => __( 'Mosaic (two columns, like your photo site)', 'tourbook' ),
		'stack'  => __( 'Big photos, one under the other', 'tourbook' ),
		'pairs'  => __( 'Two side by side', 'tourbook' ),
	);
}

/** Tour photos without the featured image (that one is the big photo on top). */
function tourbook_gallery_ids( $post_id ) {
	$ids = tourbook_photo_ids( get_post_meta( $post_id, '_tb_photos', true ) );
	return array_values( array_diff( $ids, array( (int) get_post_thumbnail_id( $post_id ) ) ) );
}

/** Gallery markup; a tap opens the photo big (assets/tourbook.js). */
function tourbook_gallery_html( $ids, $layout = 'mosaic', $captions = 'always' ) {
	$ids = array_values( array_filter( (array) $ids, 'tourbook_image_safe' ) );
	if ( ! $ids ) {
		return '';
	}
	$layout   = array_key_exists( $layout, tourbook_photo_layouts() ) ? $layout : 'mosaic';
	$captions = true === $captions ? 'always' : ( false === $captions ? 'off' : $captions );
	$h      = '<div class="tb-gal tb-' . esc_attr( $layout ) . ( 'hover' === $captions ? ' tb-cap-hover' : '' ) . '">';
	foreach ( $ids as $id ) {
		$full = wp_get_attachment_image_url( $id, 'full' );
		$img  = wp_get_attachment_image( $id, 'large', false, array( 'sizes' => 'mosaic' === $layout || 'pairs' === $layout ? '(max-width: 640px) 50vw, 320px' : '(max-width: 640px) 100vw, 640px' ) );
		$cap  = 'off' !== $captions ? wp_get_attachment_caption( $id ) : '';
		$h   .= '<figure class="tb-gi"><a href="' . esc_url( $full ) . '" class="tb-zoom">' . $img . '</a>' . ( $cap ? '<figcaption>' . esc_html( $cap ) . '</figcaption>' : '' ) . '</figure>';
	}
	return $h . '</div>';
}

/**
 * Empty photo galleries of the design are filled once per page: the first one gets all
 * photos as a mosaic, later ones stay empty.
 */
function tourbook_claim_photos( $post_id ) {
	static $done = array();
	if ( isset( $done[ $post_id ] ) ) {
		return array();
	}
	$done[ $post_id ] = true;
	return tourbook_gallery_ids( $post_id );
}

/** Block design: an empty "tb-photos" gallery shows the tour photos. */
add_filter(
	'render_block',
	function ( $html, $block ) {
		if ( 'core/gallery' !== $block['blockName'] || ! empty( $block['innerBlocks'] ) || 'tour' !== get_post_type() ) {
			return $html;
		}
		$attrs = $block['attrs'];
		if ( empty( $attrs['className'] ) || false === strpos( $attrs['className'], 'tb-photos' ) || ! empty( $attrs['ids'] ) ) {
			return $html;
		}
		$ids = tourbook_claim_photos( get_the_ID() );
		return $ids ? tourbook_gallery_html( $ids, 'mosaic' ) : '';
	},
	10,
	2
);

/** Elementor design: an empty Basic Gallery with the class tb-photos shows the tour photos. */
add_action(
	'elementor/frontend/widget/before_render',
	function ( $widget ) {
		if ( 'image-gallery' !== $widget->get_name() ) {
			return;
		}
		$s = $widget->get_settings();
		if ( ! empty( $s['wp_gallery'] ) || empty( $s['_css_classes'] ) || false === strpos( (string) $s['_css_classes'], 'tb-photos' ) ) {
			return;
		}
		$post_id = get_the_ID();
		if ( 'tour' !== get_post_type( $post_id ) ) {
			return;
		}
		$ids = array_values( array_filter( tourbook_claim_photos( $post_id ), 'tourbook_image_safe' ) );
		if ( ! $ids ) {
			return;
		}
		$widget->set_settings( 'gallery_link', 'none' );
		$items = array();
		foreach ( $ids as $id ) {
			$items[] = array(
				'id'  => $id,
				'url' => (string) wp_get_attachment_image_url( $id, 'full' ),
			);
		}
		$widget->set_settings( 'wp_gallery', $items );
		// Elementor may have cached the settings already; let it read them again.
		$reset = function () {
			foreach ( array( 'parsed_active_settings', 'parsed_dynamic_settings', 'active_settings' ) as $p ) {
				if ( property_exists( $this, $p ) ) {
					$this->$p = null;
				}
			}
		};
		if ( class_exists( '\Elementor\Controls_Stack' ) && $widget instanceof \Elementor\Controls_Stack ) {
			try {
				\Closure::bind( $reset, $widget, \Elementor\Controls_Stack::class )();
			} catch ( \Throwable $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement
				// A newer Elementor without these internals: the gallery then shows what Elementor cached.
			}
		}
	}
);

/*
 * Location data. Photos on tours must not carry GPS: on upload for a tour the metadata is stripped (Imagick),
 * and every photo a tour uses is checked once more before it is shown. If a photo still has a location and it
 * cannot be removed (no Imagick on the server), the upload is refused and the photo is left out, with a notice.
 */

/** Files of an attachment that visitors could open: the main file, the untouched original and all sizes. */
function tourbook_image_files( $id ) {
	$main  = (string) get_attached_file( $id );
	$files = $main ? array( $main ) : array();
	$meta  = wp_get_attachment_metadata( $id );
	$dir   = $main ? dirname( $main ) : '';
	if ( is_array( $meta ) && $dir ) {
		if ( ! empty( $meta['original_image'] ) ) {
			$files[] = $dir . '/' . $meta['original_image'];
		}
		foreach ( (array) ( $meta['sizes'] ?? array() ) as $sz ) {
			if ( ! empty( $sz['file'] ) ) {
				$files[] = $dir . '/' . $sz['file'];
			}
		}
	}
	return array_values( array_unique( array_filter( $files, 'is_readable' ) ) );
}

/** Does this image file carry a GPS position? true, false, or null when this server cannot tell. */
function tourbook_image_has_location( $file ) {
	if ( class_exists( 'Imagick' ) ) {
		try {
			$im = new Imagick();
			$im->pingImage( $file );
			$props = $im->getImageProperties( 'exif:GPS*', false );
			$xmp   = $im->getImageProfiles( 'xmp', true );
			$im->clear();
			return ! empty( $props ) || ( ! empty( $xmp['xmp'] ) && false !== stripos( $xmp['xmp'], 'GPSLatitude' ) );
		} catch ( Exception $e ) {
			return null;
		}
	}
	$type = wp_check_filetype( $file );
	if ( in_array( $type['type'], array( 'image/jpeg', 'image/tiff' ), true ) && function_exists( 'exif_read_data' ) ) {
		$exif = @exif_read_data( $file, 'GPS', true ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		$raw  = (string) file_get_contents( $file, false, null, 0, 262144 ); // XMP sits near the start. phpcs:ignore WordPress.WP.AlternativeFunctions
		return ! empty( $exif['GPS'] ) || false !== stripos( $raw, 'GPSLatitude' );
	}
	if ( in_array( $type['type'], array( 'image/png', 'image/gif' ), true ) ) {
		$raw = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		return false !== stripos( $raw, 'GPSLatitude' ) || false !== strpos( $raw, 'eXIf' );
	}
	return null;
}

/** Remove all metadata (GPS included) from one image file; upright, colour profile kept. Needs Imagick. */
function tourbook_strip_location( $file ) {
	if ( ! class_exists( 'Imagick' ) || ! is_readable( $file ) || ! is_writable( $file ) ) {
		return false;
	}
	try {
		$im = new Imagick( $file );
		if ( $im->getNumberImages() > 1 ) {
			$im = $im->coalesceImages();
			foreach ( $im as $frame ) {
				$frame->stripImage();
			}
			$ok = $im->writeImages( $file, true );
			$im->clear();
			return (bool) $ok && false === tourbook_image_has_location( $file );
		}
		switch ( $im->getImageOrientation() ) {
			case Imagick::ORIENTATION_TOPRIGHT:
				$im->flopImage();
				break;
			case Imagick::ORIENTATION_BOTTOMRIGHT:
				$im->rotateImage( '#000', 180 );
				break;
			case Imagick::ORIENTATION_BOTTOMLEFT:
				$im->flipImage();
				break;
			case Imagick::ORIENTATION_LEFTTOP:
				$im->transposeImage();
				break;
			case Imagick::ORIENTATION_RIGHTTOP:
				$im->rotateImage( '#000', 90 );
				break;
			case Imagick::ORIENTATION_RIGHTBOTTOM:
				$im->transverseImage();
				break;
			case Imagick::ORIENTATION_LEFTBOTTOM:
				$im->rotateImage( '#000', -90 );
				break;
		}
		$icc = $im->getImageProfiles( 'icc', true );
		$q   = $im->getImageCompressionQuality();
		$im->stripImage();
		if ( ! empty( $icc['icc'] ) ) {
			$im->profileImage( 'icc', $icc['icc'] );
		}
		$im->setImageOrientation( Imagick::ORIENTATION_TOPLEFT );
		if ( $q ) {
			$im->setImageCompressionQuality( $q );
		}
		// Write to a temporary file first; replace the original only when that worked.
		$tmp = $file . '.tb-tmp';
		$ok  = $im->writeImage( $im->getImageFormat() . ':' . $tmp );
		$im->clear();
		if ( ! $ok || false !== tourbook_image_has_location( $tmp ) || ! @rename( $tmp, $file ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
			wp_delete_file( $tmp );
			return false;
		}
		return true;
	} catch ( Exception $e ) {
		if ( isset( $tmp ) ) {
			wp_delete_file( $tmp );
		}
		return false;
	}
}

/**
 * Make sure a photo used on a tour has no location in any of its files. Result is remembered.
 *
 * @return bool True when every file is free of GPS data.
 */
function tourbook_clean_image( $id ) {
	$id = (int) $id;
	if ( ! $id || ! wp_attachment_is_image( $id ) ) {
		return false;
	}
	if ( get_post_meta( $id, '_tb_clean', true ) ) {
		return true;
	}
	$ok = true;
	foreach ( tourbook_image_files( $id ) as $f ) {
		$has = tourbook_image_has_location( $f );
		if ( false === $has ) {
			continue;
		}
		if ( ! tourbook_strip_location( $f ) ) {
			$ok = false;
		}
	}
	if ( $ok ) {
		update_post_meta( $id, '_tb_clean', 1 );
		delete_post_meta( $id, '_tb_unsafe' );
	} else {
		update_post_meta( $id, '_tb_unsafe', 1 );
	}
	return $ok;
}

/** Shown on the site only when known to be free of location data. Unchecked photos are checked now (once). */
function tourbook_image_safe( $id ) {
	if ( get_post_meta( $id, '_tb_clean', true ) ) {
		return true;
	}
	if ( get_post_meta( $id, '_tb_unsafe', true ) && ! is_admin() ) {
		return false;
	}
	return tourbook_clean_image( $id );
}

/** All image attachments a tour uses: photos list, featured image, galleries and images in its content or Elementor design. */
function tourbook_tour_image_ids( $post_id ) {
	$ids = tourbook_photo_ids( get_post_meta( $post_id, '_tb_photos', true ) );
	if ( has_post_thumbnail( $post_id ) ) {
		$ids[] = (int) get_post_thumbnail_id( $post_id );
	}
	$blob = (string) get_post_field( 'post_content', $post_id ) . (string) get_post_meta( $post_id, '_elementor_data', true );
	if ( preg_match_all( '/wp-image-(\d+)|"id"\s*:\s*"?(\d+)"?|"ids"\s*:\s*\[([\d,\s"]+)\]/', $blob, $m, PREG_SET_ORDER ) ) {
		foreach ( $m as $x ) {
			foreach ( preg_split( '/[^\d]+/', $x[1] . ',' . ( $x[2] ?? '' ) . ',' . ( $x[3] ?? '' ) ) as $n ) {
				if ( (int) $n ) {
					$ids[] = (int) $n;
				}
			}
		}
	}
	return array_values( array_unique( array_filter( $ids, 'wp_attachment_is_image' ) ) );
}

/** Check every photo of a tour (after each save). Photos that keep a location are listed in a notice. */
function tourbook_check_tour_images( $post_id ) {
	$bad = array();
	foreach ( tourbook_tour_image_ids( $post_id ) as $id ) {
		if ( ! tourbook_clean_image( $id ) ) {
			$bad[] = $id;
		}
	}
	if ( $bad ) {
		update_post_meta( $post_id, '_tb_photo_warn', $bad );
	} else {
		delete_post_meta( $post_id, '_tb_photo_warn' );
	}
}
add_action(
	'save_post_tour',
	function ( $post_id ) {
		if ( ! wp_is_post_revision( $post_id ) && ! wp_is_post_autosave( $post_id ) ) {
			tourbook_check_tour_images( $post_id );
		}
	},
	50
);
add_action(
	'elementor/document/after_save',
	function ( $document ) {
		$id = $document->get_main_id();
		if ( 'tour' === get_post_type( $id ) ) {
			tourbook_check_tour_images( $id );
		}
	}
);

/* Notices: a tour with photos that still have a location, and a server that cannot remove it. */
add_action(
	'admin_notices',
	function () {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'tour' !== $screen->post_type ) {
			return;
		}
		if ( ! class_exists( 'Imagick' ) ) {
			echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'Tour book:', 'tourbook' ) . '</strong> ' . esc_html__( 'this server has no Imagick, so location data cannot be removed from photos. Photos that contain a GPS position are refused for tours and left out of tour galleries. Remove the location on your phone before uploading (iPhone: Share → Options → Location off), or ask your host to enable the PHP Imagick extension.', 'tourbook' ) . '</p></div>';
		}
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		$bad     = $post_id ? (array) get_post_meta( $post_id, '_tb_photo_warn', true ) : array();
		$bad     = array_filter( $bad );
		if ( $bad ) {
			$names = array_map(
				function ( $id ) {
					return basename( (string) get_attached_file( $id ) );
				},
				$bad
			);
			echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'Tour book:', 'tourbook' ) . '</strong> ' . esc_html__( 'these photos still contain a GPS position and are not shown in the tour photos:', 'tourbook' ) . ' ' . esc_html( implode( ', ', $names ) ) . '</p></div>';
		}
	}
);

/** True while an upload belongs to a tour (media window opened from a tour, in WordPress or Elementor). */
function tourbook_uploading_for_tour() {
	$id = isset( $_REQUEST['post_id'] ) ? absint( $_REQUEST['post_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	return $id && 'tour' === get_post_type( $id );
}

/* Uploads for a tour: strip location; if a position stays in the file, refuse the upload (fail closed). */
add_filter(
	'wp_handle_upload',
	function ( $upload ) {
		$types = array( 'image/jpeg', 'image/png', 'image/webp', 'image/heic', 'image/heif', 'image/avif', 'image/tiff', 'image/gif' );
		if ( empty( $upload['file'] ) || empty( $upload['type'] ) || ! in_array( $upload['type'], $types, true ) ) {
			return $upload;
		}
		if ( ! apply_filters( 'tourbook_strip_location', tourbook_uploading_for_tour(), $upload ) ) {
			return $upload;
		}
		$has = tourbook_image_has_location( $upload['file'] );
		if ( false === $has || tourbook_strip_location( $upload['file'] ) ) {
			return $upload;
		}
		wp_delete_file( $upload['file'] );
		return array(
			'error' => class_exists( 'Imagick' )
				? __( 'Tour book: the location could not be removed from this photo, so it was not uploaded.', 'tourbook' )
				: __( 'Tour book: this photo contains a GPS position, and this server cannot remove it (no Imagick). Turn off location when sharing the photo, then upload it again.', 'tourbook' ),
		);
	}
);
