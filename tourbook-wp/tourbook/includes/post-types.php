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

/*
 * Tours always open in the block editor, even when the Classic Editor plugin (or a setting of another
 * plugin) switches it off for the rest of the site. The tour layout is made of blocks.
 * Turn off with: add_filter( 'tourbook_force_block_editor', '__return_false' );
 */
add_filter(
	'use_block_editor_for_post_type',
	function ( $use, $post_type ) {
		return ( 'tour' === $post_type && apply_filters( 'tourbook_force_block_editor', true ) ) ? true : $use;
	},
	PHP_INT_MAX,
	2
);
add_filter(
	'use_block_editor_for_post',
	function ( $use, $post ) {
		return ( $post && 'tour' === get_post_type( $post ) && apply_filters( 'tourbook_force_block_editor', true ) ) ? true : $use;
	},
	PHP_INT_MAX,
	2
);

/*
 * Opening a tour that is still empty puts the layout in, so drafts made before it existed get it too.
 * Also repairs a "__trashed" web address left behind when a draft was moved to the bin and restored.
 */
add_action(
	'load-post.php',
	function () {
		$id   = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		$post = $id ? get_post( $id ) : null;
		if ( ! $post || 'tour' !== $post->post_type || ! current_user_can( 'edit_post', $id ) || 'trash' === $post->post_status ) {
			return;
		}
		$upd = array();
		if ( '' === trim( $post->post_content ) ) {
			$upd['post_content'] = tourbook_template_markup();
			tourbook_apply_elementor_design( $id );
		}
		if ( false !== strpos( $post->post_name, '__trashed' ) ) {
			$upd['post_name'] = 'publish' === $post->post_status ? sanitize_title( $post->post_title ) : '';
		}
		if ( $upd ) {
			$upd['ID'] = $id;
			wp_update_post( wp_slash( $upd ) );
		}
	}
);

/* Never keep a "__trashed" web address on a tour that is not in the bin. */
add_filter(
	'wp_insert_post_data',
	function ( $data, $postarr ) {
		if ( 'tour' === $data['post_type'] && 'trash' !== $data['post_status'] && false !== strpos( (string) $data['post_name'], '__trashed' ) ) {
			$data['post_name'] = in_array( $data['post_status'], array( 'publish', 'future', 'private' ), true )
				? wp_unique_post_slug( sanitize_title( $data['post_title'] ), isset( $postarr['ID'] ) ? (int) $postarr['ID'] : 0, $data['post_status'], 'tour', 0 )
				: '';
		}
		return $data;
	},
	20,
	2
);
