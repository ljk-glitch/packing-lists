<?php
/**
 * Elementor support (free version is enough): tours can be edited with Elementor, "Tour book" widgets place
 * the automatic parts (header, stats, map and profile, facts, GPX download, older/newer, lists), and new
 * tours start with a ready Elementor design. Without Elementor, tours use the block layout instead.
 */

defined( 'ABSPATH' ) || exit;

/** Elementor is installed and active. */
function tourbook_elementor_active() {
	return defined( 'ELEMENTOR_VERSION' ) || did_action( 'elementor/loaded' );
}

/** New tours use the Elementor design (setting, on by default when Elementor is active). */
function tourbook_use_elementor() {
	return tourbook_elementor_active() && 'blocks' !== get_option( 'tourbook_editor', 'elementor' );
}

/** This tour is built with Elementor (so the plugin must not add its own parts around the content). */
function tourbook_is_elementor_built( $post_id ) {
	return tourbook_elementor_active() && 'builder' === get_post_meta( $post_id, '_elementor_edit_mode', true );
}

/* Let Elementor edit tours. */
add_action(
	'init',
	function () {
		add_post_type_support( 'tour', 'elementor' );
	},
	20
);
foreach ( array( 'option_elementor_cpt_support', 'default_option_elementor_cpt_support' ) as $tourbook_hook ) {
	add_filter(
		$tourbook_hook,
		function ( $types ) {
			$types = is_array( $types ) && $types ? $types : array( 'post', 'page' );
			if ( ! in_array( 'tour', $types, true ) ) {
				$types[] = 'tour';
			}
			return $types;
		}
	);
}

/* ---------- The ready design ---------- */

function tourbook_el_id() {
	return substr( md5( wp_generate_uuid4() ), 0, 7 );
}

function tourbook_el_widget( $type, $settings = array() ) {
	return array(
		'id'         => tourbook_el_id(),
		'elType'     => 'widget',
		'widgetType' => $type,
		'settings'   => (object) $settings,
		'elements'   => array(),
	);
}

function tourbook_el_section( $widgets, $settings = array() ) {
	return array(
		'id'       => tourbook_el_id(),
		'elType'   => 'section',
		'settings' => (object) $settings,
		'elements' => array(
			array(
				'id'       => tourbook_el_id(),
				'elType'   => 'column',
				'settings' => (object) array( '_column_size' => 100 ),
				'elements' => $widgets,
			),
		),
	);
}

/**
 * The tour design as Elementor data, copied from the landing page (loriskaufmann.ch home): 640 px sections,
 * 16/12 px padding, Roboto, #3a3a3a, intro 20 px bold (16 on phones), headings 24 px bold centred, body 16 px,
 * full-width photos between the text sections.
 */
function tourbook_elementor_design() {
	$ink  = '#3a3a3a';
	$px   = function ( $n ) {
		return array( 'unit' => 'px', 'size' => $n, 'sizes' => array() );
	};
	$sec  = function ( $widgets, $pad = true, $extra = array() ) use ( $px ) {
		$s = array( 'content_width' => $px( 640 ) );
		if ( $pad ) {
			$s['padding'] = array( 'unit' => 'px', 'top' => '16', 'right' => '12', 'bottom' => '16', 'left' => '12', 'isLinked' => false );
			$s['margin']  = array( 'unit' => 'px', 'top' => '0', 'right' => 0, 'bottom' => '0', 'left' => 0, 'isLinked' => true );
		}
		return tourbook_el_section( $widgets, array_merge( $s, $extra ) );
	};
	$type = function ( $size, $weight, $mobile = null ) use ( $px ) {
		$t = array(
			'typography_typography'  => 'custom',
			'typography_font_family' => 'Roboto',
			'typography_font_size'   => $px( $size ),
			'typography_font_weight' => (string) $weight,
		);
		if ( $mobile ) {
			$t['typography_font_size_mobile'] = $px( $mobile );
		}
		return $t;
	};
	$text = function ( $html, $size, $weight, $mobile, $class = '' ) use ( $type, $ink ) {
		$s = array_merge( array( 'editor' => $html, 'align' => 'center', 'text_color' => $ink ), $type( $size, $weight, $mobile ) );
		if ( $class ) {
			$s['_css_classes'] = $class;
		}
		return tourbook_el_widget( 'text-editor', $s );
	};
	$head = function ( $title ) use ( $type, $ink ) {
		return tourbook_el_widget( 'heading', array_merge( array( 'title' => $title, 'align' => 'center', 'title_color' => $ink ), $type( 24, 700 ) ) );
	};
	$photos = function ( $cols ) {
		return tourbook_el_widget(
			'image-gallery',
			array(
				'wp_gallery'      => array(),
				'thumbnail_size'  => 'full',
				'gallery_columns' => (string) $cols,
				'gallery_link'    => 'none',
				'_css_classes'    => 'tb-photos',
			)
		);
	};
	return array(
		$sec(
			array( tourbook_el_widget( 'tourbook-logo' ) ),
			true,
			array( 'padding' => array( 'unit' => 'px', 'top' => '17', 'right' => '16', 'bottom' => '0', 'left' => '16', 'isLinked' => false ) )
		),
		$sec( array( tourbook_el_widget( 'tourbook-header', array( 'show_image' => '', 'show_title' => 'yes', 'show_kicker' => 'yes', 'show_sub' => 'yes' ) ) ) ),
		$sec( array( $text( '<p>' . esc_html__( 'one or two lines about the day. (replace this text)', 'tourbook' ) . '</p>', 20, 700, 16, 'tb-intro' ) ) ),
		$sec( array( tourbook_el_widget( 'tourbook-header', array( 'show_image' => 'yes', 'show_title' => '', 'show_kicker' => '', 'show_sub' => '' ) ) ), false ),
		$sec( array( tourbook_el_widget( 'tourbook-stats' ) ) ),
		$sec( array( $head( __( 'the day', 'tourbook' ) ), $text( '<p>' . esc_html__( 'write the report here: the way up, the snow or the trail, the views, the way down. (replace this text)', 'tourbook' ) . '</p>', 16, 400, 15 ) ) ),
		$sec( array( $photos( 1 ) ), false ),
		$sec( array( $head( __( 'route', 'tourbook' ) ), tourbook_el_widget( 'tourbook-route', array( 'show_heading' => '', 'show_map' => 'yes', 'show_profile' => 'yes' ) ) ) ),
		$sec( array( tourbook_el_widget( 'tourbook-facts' ) ) ),
		$sec( array( $photos( 2 ) ), false ),
		$sec( array( tourbook_el_widget( 'tourbook-gpx' ), tourbook_el_widget( 'tourbook-pager' ) ) ),
	);
}

/**
 * Design for new tours: the saved Elementor template picked in Tour book → Settings (so you can tweak it in
 * Elementor), otherwise the built-in design.
 */
function tourbook_elementor_template_data() {
	$tpl = (int) get_option( 'tourbook_el_template', 0 );
	if ( $tpl && 'elementor_library' === get_post_type( $tpl ) ) {
		$data = json_decode( (string) get_post_meta( $tpl, '_elementor_data', true ), true );
		if ( is_array( $data ) && $data ) {
			return tourbook_el_new_ids( $data );
		}
	}
	return tourbook_elementor_design();
}

/** Fresh element ids for a copy of a design. */
function tourbook_el_new_ids( $elements ) {
	foreach ( $elements as &$e ) {
		if ( is_array( $e ) ) {
			$e['id'] = tourbook_el_id();
			if ( ! empty( $e['elements'] ) ) {
				$e['elements'] = tourbook_el_new_ids( $e['elements'] );
			}
		}
	}
	return $elements;
}

/** The design as an Elementor export file (Templates → Import). */
function tourbook_elementor_export() {
	return array(
		'content'       => tourbook_elementor_design(),
		'page_settings' => array(
			'background_background' => 'classic',
			'__globals__'           => array( 'background_color' => 'globals/colors?id=8eb6b9d' ),
		),
		'version'       => '0.4',
		'title'         => 'tour book – tour',
		'type'          => 'page',
	);
}

/** Give a tour the Elementor design (only if it has none yet). */
function tourbook_apply_elementor_design( $post_id ) {
	if ( ! tourbook_use_elementor() || get_post_meta( $post_id, '_elementor_data', true ) ) {
		return false;
	}
	update_post_meta( $post_id, '_elementor_edit_mode', 'builder' );
	update_post_meta( $post_id, '_elementor_template_type', 'wp-post' );
	update_post_meta( $post_id, '_elementor_version', defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '3.0.0' );
	update_post_meta( $post_id, '_elementor_data', wp_slash( wp_json_encode( tourbook_elementor_template_data() ) ) );
	update_post_meta( $post_id, '_wp_page_template', 'elementor_canvas' ); // Loris's choice: canvas, the design brings its own logo.
	// Same page background as the landing page (global colour of the Elementor kit).
	update_post_meta(
		$post_id,
		'_elementor_page_settings',
		array(
			'background_background' => 'classic',
			'__globals__'           => array( 'background_color' => 'globals/colors?id=8eb6b9d' ),
		)
	);
	return true;
}

/* "Add new tour" also starts with the design. */
add_action(
	'wp_insert_post',
	function ( $post_id, $post, $update ) {
		if ( ! $update && 'tour' === $post->post_type && 'auto-draft' === $post->post_status ) {
			tourbook_apply_elementor_design( $post_id );
		}
	},
	10,
	3
);

/* ---------- Widgets ---------- */

add_action(
	'elementor/elements/categories_registered',
	function ( $manager ) {
		$manager->add_category(
			'tourbook',
			array(
				'title' => __( 'Tour book', 'tourbook' ),
				'icon'  => 'eicon-map-pin',
			)
		);
	}
);

add_action(
	'elementor/widgets/register',
	function ( $widgets ) {
		require_once TOURBOOK_DIR . 'includes/elementor-widgets.php';
		foreach ( array( 'Logo', 'Header', 'Stats', 'Route', 'Facts', 'Gpx', 'Pager', 'Lists' ) as $c ) {
			$class = 'Tourbook_Widget_' . $c;
			$widgets->register( new $class() );
		}
	}
);

/* Plugin assets in the Elementor editor preview. */
add_action(
	'elementor/preview/enqueue_styles',
	function () {
		tourbook_enqueue( true );
	}
);

/* "Use tour design" link in the tour list, for tours made before the Elementor design existed. */
add_filter(
	'post_row_actions',
	function ( $actions, $post ) {
		if ( 'tour' === $post->post_type && tourbook_use_elementor() && ! get_post_meta( $post->ID, '_elementor_data', true ) && current_user_can( 'edit_post', $post->ID ) ) {
			$url                    = wp_nonce_url( admin_url( 'admin-post.php?action=tourbook_el_apply&post=' . $post->ID ), 'tourbook_el_apply_' . $post->ID );
			$actions['tb_el_apply'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Use Elementor tour design', 'tourbook' ) . '</a>';
		}
		return $actions;
	},
	10,
	2
);
add_action(
	'admin_post_tourbook_el_apply',
	function () {
		$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		if ( ! $id || ! current_user_can( 'edit_post', $id ) || ! check_admin_referer( 'tourbook_el_apply_' . $id ) ) {
			wp_die( esc_html__( 'Not allowed.', 'tourbook' ) );
		}
		tourbook_apply_elementor_design( $id );
		wp_safe_redirect( admin_url( 'post.php?post=' . $id . '&action=elementor' ) );
		exit;
	}
);
