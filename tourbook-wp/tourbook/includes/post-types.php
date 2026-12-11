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
	$intro  = array( 'core/paragraph', array( 'className' => 'tb-intro', 'placeholder' => __( 'one or two lines about the day (shown big, like the intro on your photo site)', 'tourbook' ) ) );
	$report = array( 'core/paragraph', array( 'placeholder' => __( 'Write the report: the way up, the snow or the trail, the views, the way down…', 'tourbook' ) ) );
	if ( function_exists( 'tourbook_use_elementor' ) && tourbook_use_elementor() ) {
		return array( $intro, $report ); // The Elementor design places the tour photos with its own widgets; the editor holds the text, with images only where you put them.
	}
	return array(
		$intro,
		array( 'core/gallery', array( 'columns' => 1, 'linkTo' => 'none', 'sizeSlug' => 'large', 'className' => 'tb-photos' ) ),
		$report,
		array( 'core/gallery', array( 'columns' => 2, 'linkTo' => 'none', 'sizeSlug' => 'large', 'className' => 'tb-photos' ) ),
	);
}

/* Never let a template lock (another plugin, an old setting) stop free writing in the tour editor. */
add_filter(
	'block_editor_settings_all',
	function ( $settings, $context ) {
		if ( $context && ! empty( $context->post ) && 'tour' === $context->post->post_type ) {
			$settings['templateLock'] = false;
		}
		return $settings;
	},
	PHP_INT_MAX,
	2
);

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
			'has_archive'   => tourbook_priv( 'archive' ) ? 'tours' : false,
			'rewrite'       => array( 'slug' => 'tours', 'with_front' => false ),
			'menu_icon'     => 'dashicons-location-alt',
			'menu_position' => 6,
			'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt', 'revisions', 'custom-fields' ),
			'template'      => tourbook_template_blocks(),
			'template_lock' => false, // The layout is a starting point only: paragraphs, photos and galleries can be added, moved and deleted freely.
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
			'public'             => true,
			'publicly_queryable' => (bool) tourbook_priv( 'peaks' ), // Off by default: no public peak pages (Tour book → Privacy).
			'hierarchical'       => false,
			'show_in_rest'       => true,
			'show_admin_column'  => true,
			'rewrite'            => tourbook_priv( 'peaks' ) ? array( 'slug' => 'peak', 'with_front' => false ) : false,
		)
	);

	// Only someone who may edit this very tour may change its fields, and every way in (meta box, REST,
	// Elementor, import) goes through the same per-field cleaning.
	$auth = function ( $allowed, $meta_key, $object_id ) {
		return current_user_can( 'edit_post', (int) $object_id );
	};
	foreach ( tourbook_fields() as $k => $f ) {
		$type = array(
			'int'    => 'integer',
			'number' => 'number',
			'bool'   => 'boolean',
		);
		if ( 'gpx' === $k ) {
			continue; // Managed by the plugin only (see gpx.php), never written through REST.
		}
		register_post_meta(
			'tour',
			'_tb_' . $k,
			array(
				'type'              => isset( $type[ $f['type'] ] ) ? $type[ $f['type'] ] : 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'auth_callback'     => $auth,
				'sanitize_callback' => function ( $value ) use ( $k ) {
					return tourbook_sanitize_field( $k, $value );
				},
			)
		);
	}
	$term_auth = function () {
		return current_user_can( 'manage_categories' );
	};
	foreach ( array( 'height' => 'integer', 'region' => 'string', 'extra' => 'integer', 'last' => 'string' ) as $k => $type ) {
		register_term_meta(
			'tour_peak',
			'_tb_' . $k,
			array(
				'type'              => $type,
				'single'            => true,
				'auth_callback'     => $term_auth,
				'sanitize_callback' => 'string' === $type ? 'sanitize_text_field' : 'absint',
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
 * A tour that is still empty gets the layout when it is saved (a normal, nonce-checked save), so drafts made
 * before the layout existed get it too. Nothing is changed just by opening the editor.
 */
add_action(
	'save_post_tour',
	function ( $post_id, $post ) {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || 'trash' === $post->post_status || '' !== trim( $post->post_content ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) && ! wp_doing_cron() ) {
			return;
		}
		wp_update_post( wp_slash( array( 'ID' => $post_id, 'post_content' => tourbook_template_markup() ) ) );
		tourbook_apply_elementor_design( $post_id );
	},
	30,
	2
);

/* Peaks only become public once a published tour reached them: hide empty peaks from REST and their pages. */
add_filter(
	'rest_tour_peak_query',
	function ( $args ) {
		if ( ! current_user_can( 'edit_posts' ) ) {
			$args['hide_empty'] = true;
		}
		return $args;
	}
);
add_action(
	'template_redirect',
	function () {
		if ( tourbook_priv( 'peaks' ) && is_tax( 'tour_peak' ) ) {
			$term = get_queried_object();
			if ( $term && ! $term->count && ! current_user_can( 'edit_posts' ) ) {
				global $wp_query;
				$wp_query->set_404();
				status_header( 404 );
			}
		}
	}
);

/* Password-protected tours: no fields in the REST API for visitors. */
add_filter(
	'rest_prepare_tour',
	function ( $response, $post ) {
		if ( '' !== (string) $post->post_password && ! current_user_can( 'edit_post', $post->ID ) ) {
			$data         = $response->get_data();
			$data['meta'] = array();
			$response->set_data( $data );
		}
		return $response;
	},
	10,
	2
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
