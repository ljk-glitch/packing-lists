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

/**
 * Photos for the galleries: the featured image is left out (it is the big photo on top),
 * the last two make the pair when there are at least three, the rest are the big stacked photos.
 *
 * @return array{stack:int[],pair:int[]}
 */
function tourbook_photo_split( $post_id ) {
	$ids   = tourbook_photo_ids( get_post_meta( $post_id, '_tb_photos', true ) );
	$thumb = (int) get_post_thumbnail_id( $post_id );
	$ids   = array_values( array_diff( $ids, array( $thumb ) ) );
	$pair  = count( $ids ) >= 3 ? array_slice( $ids, -2 ) : array();
	return array(
		'stack' => array_slice( $ids, 0, count( $ids ) - count( $pair ) ),
		'pair'  => $pair,
	);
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
		$cols  = isset( $attrs['columns'] ) ? (int) $attrs['columns'] : 3;
		$split = tourbook_photo_split( get_the_ID() );
		$ids   = 1 === $cols ? $split['stack'] : $split['pair'];
		if ( ! $ids ) {
			return $html;
		}
		$out = '<figure class="wp-block-gallery has-nested-images columns-' . $cols . ' is-cropped tb-photos">';
		foreach ( $ids as $id ) {
			$out .= '<figure class="wp-block-image size-large">' . wp_get_attachment_image( $id, 'large' ) . '</figure>';
		}
		return $out . '</figure>';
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
		$split = tourbook_photo_split( $post_id );
		$ids   = '1' === (string) ( isset( $s['gallery_columns'] ) ? $s['gallery_columns'] : '' ) ? $split['stack'] : $split['pair'];
		if ( ! $ids ) {
			return;
		}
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
