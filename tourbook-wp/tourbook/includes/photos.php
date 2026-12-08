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
		$ids = tourbook_claim_photos( $post_id );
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
			\Closure::bind( $reset, $widget, \Elementor\Controls_Stack::class )();
		}
	}
);

/*
 * Location data: photos uploaded for a tour lose their EXIF/XMP metadata (GPS included).
 * The photo is turned upright first and its colour profile is kept. Needs Imagick;
 * without it the file is left alone (WordPress' resized copies carry no location either way).
 */
function tourbook_strip_location( $file ) {
	if ( ! class_exists( 'Imagick' ) || ! is_readable( $file ) ) {
		return false;
	}
	try {
		$im = new Imagick( $file );
		if ( $im->getNumberImages() > 1 ) {
			return false;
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
		$ok = $im->writeImage( $file );
		$im->clear();
		return (bool) $ok;
	} catch ( Exception $e ) {
		return false;
	}
}

/** True while an upload belongs to a tour (media window opened from a tour, in WordPress or Elementor). */
function tourbook_uploading_for_tour() {
	$id = isset( $_REQUEST['post_id'] ) ? absint( $_REQUEST['post_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	return $id && 'tour' === get_post_type( $id );
}

add_filter(
	'wp_handle_upload',
	function ( $upload ) {
		if ( empty( $upload['file'] ) || empty( $upload['type'] ) || ! in_array( $upload['type'], array( 'image/jpeg', 'image/webp', 'image/heic', 'image/heif' ), true ) ) {
			return $upload;
		}
		if ( apply_filters( 'tourbook_strip_location', tourbook_uploading_for_tour(), $upload ) ) {
			tourbook_strip_location( $upload['file'] );
		}
		return $upload;
	}
);
