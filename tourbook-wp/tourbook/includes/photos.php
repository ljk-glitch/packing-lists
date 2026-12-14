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

/**
 * Alt text of a tour photo: the one typed in the media library wins; else the caption; else the tour title
 * with the photo's number (never the same text for every photo).
 */
function tourbook_photo_alt( $id, $tour_id, $n = 0 ) {
	$alt = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
	if ( '' === $alt ) {
		$alt = trim( wp_strip_all_tags( (string) wp_get_attachment_caption( $id ) ) );
	}
	if ( '' === $alt ) {
		$title = $tour_id ? get_the_title( $tour_id ) : '';
		/* translators: 1: tour title, 2: photo number */
		$alt = $title ? ( $n ? sprintf( __( '%1$s, photo %2$d', 'tourbook' ), $title, $n ) : $title ) : '';
	}
	return $alt;
}

/** Gallery markup; a tap opens the photo big (assets/tourbook.js). */
function tourbook_gallery_html( $ids, $layout = 'mosaic', $captions = 'always', $tour_id = 0 ) {
	$ids = array_values( array_filter( (array) $ids, 'tourbook_image_safe' ) );
	if ( ! $ids ) {
		return '';
	}
	$layout   = array_key_exists( $layout, tourbook_photo_layouts() ) ? $layout : 'mosaic';
	$captions = true === $captions ? 'always' : ( false === $captions ? 'off' : $captions );
	$h      = '<div class="tb-gal tb-' . esc_attr( $layout ) . ( 'hover' === $captions ? ' tb-cap-hover' : '' ) . '">';
	$tour_id = $tour_id ? $tour_id : (int) get_the_ID();
	$n       = 0;
	foreach ( $ids as $id ) {
		++$n;
		$full = wp_get_attachment_image_url( $id, 'full' );
		$wide = (int) tourbook_design( 'wide' );
		$sz   = 'mosaic' === $layout || 'pairs' === $layout ? '(max-width: 600px) 100vw, ' . (int) ( $wide / 2 ) . 'px' : '(max-width: ' . $wide . 'px) 100vw, ' . $wide . 'px';
		$img  = wp_get_attachment_image( $id, 'large', false, array( 'sizes' => $sz, 'loading' => 'lazy', 'decoding' => 'async', 'alt' => tourbook_photo_alt( $id, $tour_id, $n ) ) );
		$cap  = 'off' !== $captions ? wp_get_attachment_caption( $id ) : '';
		$alt  = tourbook_photo_alt( $id, $tour_id, $n );
		$h   .= '<figure class="tb-gi"><a href="' . esc_url( $full ) . '" class="tb-zoom" aria-label="' . esc_attr( $alt ? $alt : __( 'Open photo', 'tourbook' ) ) . '">' . $img . '</a>' . ( $cap ? '<figcaption>' . esc_html( $cap ) . '</figcaption>' : '' ) . '</figure>';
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
		if ( 'core/gallery' !== $block['blockName'] || ! empty( $block['innerBlocks'] ) || 'tour' !== get_post_type() || ! empty( $GLOBALS['tourbook_report_widget'] ) ) {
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
	if ( ! is_readable( $file ) ) {
		return null; // Cannot look: unknown, never "clean".
	}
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
	if ( empty( $type['type'] ) ) { // Temp files have no extension: decide by content, not by name.
		$sz = @getimagesize( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( $sz && ! empty( $sz['mime'] ) ) {
			$type['type'] = $sz['mime'];
		}
	}
	if ( in_array( $type['type'], array( 'image/jpeg', 'image/tiff' ), true ) && function_exists( 'exif_read_data' ) ) {
		$exif = @exif_read_data( $file, 'GPS', true ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		$raw  = (string) file_get_contents( $file, false, null, 0, 262144 ); // XMP sits near the start. phpcs:ignore WordPress.WP.AlternativeFunctions
		return ! empty( $exif['GPS'] ) || false !== stripos( $raw, 'GPSLatitude' );
	}
	if ( 'image/webp' === $type['type'] || 'webp' === strtolower( pathinfo( $file, PATHINFO_EXTENSION ) ) ) {
		$raw = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( 'RIFF' !== substr( $raw, 0, 4 ) ) {
			return null;
		}
		// An EXIF chunk can hold a position; an XMP chunk is checked for one.
		return false !== strpos( $raw, 'EXIF' ) || false !== stripos( $raw, 'GPSLatitude' );
	}
	if ( in_array( $type['type'], array( 'image/png', 'image/gif' ), true ) ) {
		$raw = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		return false !== stripos( $raw, 'GPSLatitude' ) || false !== strpos( $raw, 'eXIf' );
	}
	return null;
}

/**
 * Lossless metadata removal without Imagick or GD: JPEG segments, PNG chunks and WebP chunks that hold EXIF,
 * XMP, IPTC or comments are dropped (picture data untouched). A JPEG keeps a tiny EXIF block with only the
 * orientation, so upright photos stay upright. Data appended after the picture (phone previews, gain maps)
 * is cut off. Returns true when the file was rewritten clean.
 */
function tourbook_strip_plain( $file ) {
	$data = @file_get_contents( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
	if ( false === $data || strlen( $data ) < 12 ) {
		return false;
	}
	if ( "\xFF\xD8" === substr( $data, 0, 2 ) ) {
		$out = tourbook_jpeg_clean( $data );
	} elseif ( "\x89PNG\r\n\x1a\n" === substr( $data, 0, 8 ) ) {
		$out = tourbook_png_clean( $data );
	} elseif ( 'RIFF' === substr( $data, 0, 4 ) && 'WEBP' === substr( $data, 8, 4 ) ) {
		$out = tourbook_webp_clean( $data );
	} else {
		return false; // GIF, HEIC, AVIF, TIFF: not handled here, the caller keeps the photo out if it has a location.
	}
	if ( null === $out || false !== stripos( $out, 'GPSLatitude' ) ) {
		return false;
	}
	$tmp = $file . '.tb-tmp';
	if ( false === file_put_contents( $tmp, $out ) || ! @rename( $tmp, $file ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
		wp_delete_file( $tmp );
		return false;
	}
	return true;
}

/** Orientation (1-8) from the EXIF block of a JPEG, 1 when there is none. */
function tourbook_jpeg_orientation( $exif ) {
	if ( 'Exif' . "\0\0" !== substr( $exif, 0, 6 ) || strlen( $exif ) < 20 ) {
		return 1;
	}
	$t  = substr( $exif, 6 );
	$be = 'MM' === substr( $t, 0, 2 );
	if ( ! $be && 'II' !== substr( $t, 0, 2 ) ) {
		return 1;
	}
	$u16 = function ( $o ) use ( $t, $be ) {
		return strlen( $t ) >= $o + 2 ? unpack( $be ? 'n' : 'v', substr( $t, $o, 2 ) )[1] : 0;
	};
	$u32 = function ( $o ) use ( $t, $be ) {
		return strlen( $t ) >= $o + 4 ? unpack( $be ? 'N' : 'V', substr( $t, $o, 4 ) )[1] : 0;
	};
	$ifd = $u32( 4 );
	$n   = $u16( $ifd );
	for ( $i = 0; $i < min( $n, 64 ); $i++ ) {
		$e = $ifd + 2 + $i * 12;
		if ( 0x0112 === $u16( $e ) ) {
			$v = $u16( $e + 8 );
			return $v >= 1 && $v <= 8 ? $v : 1;
		}
	}
	return 1;
}

function tourbook_jpeg_clean( $d ) {
	$len = strlen( $d );
	$pos = 2;
	$out = "\xFF\xD8";
	$ori = 1;
	$keep = '';
	while ( $pos + 4 <= $len ) {
		if ( "\xFF" !== $d[ $pos ] ) {
			return null; // Not a well-formed JPEG: leave it alone.
		}
		$m = ord( $d[ $pos + 1 ] );
		if ( 0xFF === $m ) {
			++$pos;
			continue;
		}
		if ( 0xDA === $m ) {
			break; // Start of the picture data.
		}
		$sl = unpack( 'n', substr( $d, $pos + 2, 2 ) )[1];
		if ( $sl < 2 || $pos + 2 + $sl > $len ) {
			return null;
		}
		$seg  = substr( $d, $pos, 2 + $sl );
		$body = substr( $seg, 4 );
		if ( 0xE1 === $m && 'Exif' . "\0\0" === substr( $body, 0, 6 ) ) {
			$ori = tourbook_jpeg_orientation( $body );
		}
		$drop = ( 0xE1 === $m ) || ( 0xED === $m ) || ( 0xFE === $m )
			|| ( 0xE2 === $m && 'ICC_PROFILE' !== substr( $body, 0, 11 ) )
			|| ( $m >= 0xE3 && $m <= 0xEF && 0xEE !== $m && 0xED !== $m );
		if ( ! $drop ) {
			$keep .= $seg;
		}
		$pos += 2 + $sl;
	}
	if ( $pos + 2 > $len ) {
		return null;
	}
	if ( $ori > 1 ) {
		$tiff = "MM\0*\0\0\0\x08" . "\0\x01" . "\x01\x12\0\x03\0\0\0\x01" . pack( 'n', $ori ) . "\0\0" . "\0\0\0\0";
		$body = 'Exif' . "\0\0" . $tiff;
		$out .= "\xFF\xE1" . pack( 'n', strlen( $body ) + 2 ) . $body;
	}
	$out .= $keep;
	// Picture data up to the end-of-image marker; FF D9 cannot occur inside coded data.
	$end = strpos( $d, "\xFF\xD9", $pos );
	if ( false === $end ) {
		return null;
	}
	return $out . substr( $d, $pos, $end + 2 - $pos );
}

function tourbook_png_clean( $d ) {
	$len = strlen( $d );
	$pos = 8;
	$out = substr( $d, 0, 8 );
	while ( $pos + 12 <= $len ) {
		$cl   = unpack( 'N', substr( $d, $pos, 4 ) )[1];
		$type = substr( $d, $pos + 4, 4 );
		if ( $pos + 12 + $cl > $len ) {
			return null;
		}
		if ( ! in_array( $type, array( 'eXIf', 'tEXt', 'zTXt', 'iTXt', 'tIME' ), true ) ) {
			$out .= substr( $d, $pos, 12 + $cl );
		}
		$pos += 12 + $cl;
		if ( 'IEND' === $type ) {
			return $out;
		}
	}
	return null;
}

function tourbook_webp_clean( $d ) {
	$len = strlen( $d );
	$pos = 12;
	$out = '';
	while ( $pos + 8 <= $len ) {
		$type = substr( $d, $pos, 4 );
		$cl   = unpack( 'V', substr( $d, $pos + 4, 4 ) )[1];
		$tot  = 8 + $cl + ( $cl & 1 );
		if ( $pos + 8 + $cl > $len ) {
			return null;
		}
		$chunk = substr( $d, $pos, $tot );
		if ( 'EXIF' === $type || 'XMP ' === $type ) {
			$pos += $tot;
			continue;
		}
		if ( 'VP8X' === $type && $cl >= 10 ) {
			$chunk[8] = chr( ord( $chunk[8] ) & ~0x0C ); // EXIF and XMP flags off.
		}
		$out .= $chunk;
		$pos += $tot;
	}
	return 'RIFF' . pack( 'V', strlen( $out ) + 4 ) . 'WEBP' . $out;
}

/** Remove all metadata (GPS included) from one image file; upright, colour profile kept. Imagick, else plain PHP. */
function tourbook_strip_location( $file ) {
	if ( ! is_readable( $file ) || ! is_writable( $file ) ) {
		return false;
	}
	if ( ! class_exists( 'Imagick' ) ) {
		return tourbook_strip_plain( $file ); // No Imagick: lossless clean-up in plain PHP (JPEG, PNG, WebP).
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

/** Fingerprint of an image's files (size + time), so a clean mark is dropped when a file is replaced. */
function tourbook_image_sig( $id ) {
	$sig = '';
	foreach ( tourbook_image_files( $id ) as $f ) {
		$sig .= basename( $f ) . ':' . (int) @filesize( $f ) . ':' . (int) @filemtime( $f ) . ';'; // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}
	return md5( $sig );
}

/** Is the photo marked clean, and are its files still the ones that were checked? */
function tourbook_image_marked_clean( $id ) {
	$mark = (string) get_post_meta( (int) $id, '_tb_clean', true );
	if ( '1' === $mark ) {
		// Mark from before 1.3.34 (checked then): keep it, now tied to the current files.
		update_post_meta( (int) $id, '_tb_clean', tourbook_image_sig( (int) $id ) );
		return true;
	}
	return '' !== $mark && hash_equals( $mark, tourbook_image_sig( (int) $id ) );
}

/**
 * Make sure a photo used on a tour has no location in any of its files. Only runs on an upload,
 * an authorised save or in the background, never while a page is shown.
 *
 * @param int      $id   Attachment id.
 * @param int|null $user User allowed to change the file (default: the current user).
 * @return bool True when every file is free of GPS data.
 */
function tourbook_clean_image( $id, $user = null ) {
	$id = (int) $id;
	if ( ! $id || ! wp_attachment_is_image( $id ) ) {
		return false;
	}
	if ( tourbook_image_marked_clean( $id ) ) {
		return true;
	}
	$user = null === $user ? get_current_user_id() : (int) $user;
	if ( ! $user || ! user_can( $user, 'edit_post', $id ) ) {
		return false; // Not this user's photo to change.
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
	clearstatcache();
	if ( $ok ) {
		update_post_meta( $id, '_tb_clean', tourbook_image_sig( $id ) );
		delete_post_meta( $id, '_tb_unsafe' );
	} else {
		update_post_meta( $id, '_tb_unsafe', 1 );
		delete_post_meta( $id, '_tb_clean' );
	}
	return $ok;
}

/**
 * Shown on the site only when known to be free of location data. Never processes files itself:
 * an unchecked photo is left out and its tour is checked in the background.
 */
function tourbook_image_safe( $id, $tour_id = 0 ) {
	$id = (int) $id;
	if ( tourbook_image_marked_clean( $id ) ) {
		return true;
	}
	if ( ! get_post_meta( $id, '_tb_unsafe', true ) ) {
		$tour_id = $tour_id ? (int) $tour_id : (int) get_the_ID();
		if ( ! $tour_id || 'tour' !== get_post_type( $tour_id ) ) {
			$parent  = (int) wp_get_post_parent_id( $id );
			$tour_id = $parent && 'tour' === get_post_type( $parent ) ? $parent : 0;
		}
		if ( $tour_id && ! wp_next_scheduled( 'tourbook_check_images', array( $tour_id ) ) ) {
			wp_schedule_single_event( time() + 10, 'tourbook_check_images', array( $tour_id ) );
		}
	}
	return false;
}

/* Background check of one tour's photos, with the rights of the tour's author. */
add_action(
	'tourbook_check_images',
	function ( $tour_id ) {
		$tour_id = (int) $tour_id;
		if ( 'tour' === get_post_type( $tour_id ) ) {
			tourbook_check_tour_images( $tour_id, (int) get_post_field( 'post_author', $tour_id ) );
		}
	}
);

/* A replaced or regenerated file has to be checked again. */
add_filter(
	'wp_update_attachment_metadata',
	function ( $data, $id ) {
		delete_post_meta( $id, '_tb_clean' );
		delete_post_meta( $id, '_tb_unsafe' );
		return $data;
	},
	10,
	2
);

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
function tourbook_check_tour_images( $post_id, $user = null ) {
	$bad   = array();
	$start = microtime( true );
	foreach ( tourbook_tour_image_ids( $post_id ) as $id ) {
		if ( microtime( true ) - $start > 20 ) {
			// Many big photos: go on in the background.
			if ( ! wp_next_scheduled( 'tourbook_check_images', array( (int) $post_id ) ) ) {
				wp_schedule_single_event( time() + 30, 'tourbook_check_images', array( (int) $post_id ) );
			}
			break;
		}
		if ( ! tourbook_clean_image( $id, $user ) ) {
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
		if ( ! wp_is_post_revision( $post_id ) && ! wp_is_post_autosave( $post_id ) && current_user_can( 'edit_post', $post_id ) ) {
			tourbook_check_tour_images( $post_id );
		}
	},
	50
);
add_action(
	'elementor/document/after_save',
	function ( $document ) {
		$id = $document->get_main_id();
		if ( 'tour' === get_post_type( $id ) && current_user_can( 'edit_post', $id ) ) {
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
			echo '<div class="notice notice-info"><p><strong>' . esc_html__( 'Tour book:', 'tourbook' ) . '</strong> ' . esc_html__( 'this server has no Imagick. Location data is removed from JPEG, PNG and WebP photos directly in the file (the picture is not changed). Other formats (HEIC, AVIF, TIFF, GIF) that contain a location are refused and left out of tour galleries; export them as JPEG, or ask your host to enable the PHP Imagick extension.', 'tourbook' ) . '</p></div>';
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
		if ( ! apply_filters( 'tourbook_strip_location', tourbook_uploading_for_tour() || tourbook_priv( 'strip_all' ), $upload ) ) {
			return $upload;
		}
		// With Imagick every tour photo loses all its metadata, GPS or not; without it, only photos
		// that are known to carry no position get through.
		if ( tourbook_strip_location( $upload['file'] ) || false === tourbook_image_has_location( $upload['file'] ) ) {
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
