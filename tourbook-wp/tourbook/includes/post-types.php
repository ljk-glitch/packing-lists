<?php
/**
 * "Tour" post type, "Peak" taxonomy and their meta.
 */

defined( 'ABSPATH' ) || exit;

/**
 * The fixed layout of every tour post: a short intro, big stacked photos, the report, then more photos.
 * Stats, map, profile and facts are added around it automatically.
 */
function tourbook_template_blocks() {
	return array(
		array( 'core/paragraph', array( 'className' => 'tb-intro', 'placeholder' => __( 'one or two lines about the day (shown big, like the intro on your photo site)', 'tourbook' ) ) ),
		array( 'core/gallery', array( 'columns' => 1, 'linkTo' => 'none', 'sizeSlug' => 'large', 'className' => 'tb-photos' ) ),
		array( 'core/paragraph', array( 'placeholder' => __( 'Write the report: the way up, the snow or the trail, the views, the way down…', 'tourbook' ) ) ),
		array( 'core/gallery', array( 'columns' => 2, 'linkTo' => 'none', 'sizeSlug' => 'large', 'className' => 'tb-photos' ) ),
	);
}

/** The same layout as saved block markup, for drafts created by the importer. */
function tourbook_template_markup() {
	$out = '';
	foreach ( tourbook_template_blocks() as $b ) {
		$attrs = $b[1];
		$cls   = isset( $attrs['className'] ) ? $attrs['className'] : '';
		if ( 'core/paragraph' === $b[0] ) {
			$out .= '<!-- wp:paragraph ' . wp_json_encode( $attrs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . " -->\n<p" . ( $cls ? ' class="' . esc_attr( $cls ) . '"' : '' ) . "></p>\n<!-- /wp:paragraph -->\n\n";
		} else {
			$out .= '<!-- wp:gallery ' . wp_json_encode( $attrs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . " -->\n" . '<figure class="wp-block-gallery has-nested-images columns-' . (int) $attrs['columns'] . ' is-cropped ' . esc_attr( $cls ) . "\"></figure>\n<!-- /wp:gallery -->\n\n";
		}
	}
	return trim( $out );
}

function tourbook_register_types() {
	register_post_type(
		'tour',
		array(
			'labels'        => array(
				'name'               => __( 'Tours', 'tourbook' ),
				'singular_name'      => __( 'Tour', 'tourbook' ),
				'add_new'            => __( 'Add tour', 'tourbook' ),
				'add_new_item'       => __( 'Add new tour', 'tourbook' ),
				'edit_item'          => __( 'Edit tour', 'tourbook' ),
				'new_item'           => __( 'New tour', 'tourbook' ),
				'view_item'          => __( 'View tour', 'tourbook' ),
				'search_items'       => __( 'Search tours', 'tourbook' ),
				'not_found'          => __( 'No tours yet', 'tourbook' ),
				'not_found_in_trash' => __( 'No tours in the bin', 'tourbook' ),
				'all_items'          => __( 'All tours', 'tourbook' ),
				'menu_name'          => __( 'Tour book', 'tourbook' ),
			),
			'public'        => true,
			'show_in_rest'  => true,
			'has_archive'   => 'tours',
			'rewrite'       => array( 'slug' => 'tours', 'with_front' => false ),
			'menu_icon'     => 'dashicons-location-alt',
			'menu_position' => 6,
			'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt', 'revisions', 'custom-fields' ),
			'template'      => tourbook_template_blocks(),
		)
	);

	register_taxonomy(
		'tour_peak',
		'tour',
		array(
			'labels'            => array(
				'name'          => __( 'Peaks', 'tourbook' ),
				'singular_name' => __( 'Peak', 'tourbook' ),
				'add_new_item'  => __( 'Add peak', 'tourbook' ),
				'edit_item'     => __( 'Edit peak', 'tourbook' ),
				'search_items'  => __( 'Search peaks', 'tourbook' ),
				'not_found'     => __( 'No peaks yet', 'tourbook' ),
				'menu_name'     => __( 'Peaks', 'tourbook' ),
			),
			'public'            => true,
			'hierarchical'      => false,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'peak', 'with_front' => false ),
		)
	);

	$auth = function () {
		return current_user_can( 'edit_posts' );
	};
	foreach ( tourbook_fields() as $k => $f ) {
		$type = array(
			'int'      => 'integer',
			'number'   => 'number',
			'bool'     => 'boolean',
		);
		register_post_meta(
			'tour',
			'_tb_' . $k,
			array(
				'type'          => isset( $type[ $f['type'] ] ) ? $type[ $f['type'] ] : 'string',
				'single'        => true,
				'show_in_rest'  => true,
				'auth_callback' => $auth,
			)
		);
	}
	foreach ( array( 'height' => 'integer', 'region' => 'string', 'extra' => 'integer', 'last' => 'string' ) as $k => $type ) {
		register_term_meta(
			'tour_peak',
			'_tb_' . $k,
			array(
				'type'          => $type,
				'single'        => true,
				'auth_callback' => $auth,
			)
		);
	}
}
add_action( 'init', 'tourbook_register_types' );

/** Tour archive and peak pages: newest tour date first. */
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( is_admin() || ! $q->is_main_query() ) {
			return;
		}
		if ( $q->is_post_type_archive( 'tour' ) || $q->is_tax( 'tour_peak' ) ) {
			$q->set( 'meta_key', '_tb_date' );
			$q->set( 'orderby', array( 'meta_value' => 'DESC', 'date' => 'DESC' ) );
		}
	}
);

/** Allow GPX uploads to the media library. */
add_filter(
	'upload_mimes',
	function ( $m ) {
		$m['gpx'] = 'application/gpx+xml';
		return $m;
	}
);
add_filter(
	'wp_check_filetype_and_ext',
	function ( $data, $file, $filename ) {
		if ( strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) ) === 'gpx' ) {
			$data['ext']             = 'gpx';
			$data['type']            = 'application/gpx+xml';
			$data['proper_filename'] = false;
		}
		return $data;
	},
	10,
	3
);
