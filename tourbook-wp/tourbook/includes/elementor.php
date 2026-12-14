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
 * full-width photos between the text sections. The intro, photos and report are one "Tour report" widget that shows
 * the text written in the block editor.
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
	return array(
		// Logo and title block in ONE section (1.3.83): two sections added a second 16 px of padding between them.
		$sec(
			array( tourbook_el_widget( 'tourbook-logo' ), tourbook_el_widget( 'tourbook-header', array( 'show_image' => '', 'show_title' => 'yes', 'show_kicker' => 'yes', 'show_sub' => 'yes' ) ) ),
			true,
			array( 'padding' => array( 'unit' => 'px', 'top' => '17', 'right' => '16', 'bottom' => '0', 'left' => '16', 'isLinked' => false ) ) // as the finished tour Pizzo Lucendro (Loris's layout overview, CHANGELOG 1.3.78)
		),
		$sec( array( tourbook_el_widget( 'tourbook-header', array( 'show_image' => 'yes', 'show_title' => '', 'show_kicker' => '', 'show_sub' => '' ) ) ), false ),
		$sec( array( tourbook_el_widget( 'tourbook-stats' ) ) ),
		// Intro text window (1.3.85; 1.3.89: text colour #3a3a3a is a widget setting, the plugin CSS no longer overrides it), set up like the intro of the finished tour Pizzo Lucendro (Loris's screenshot): News Cycle 21 px bold, 16 px on phones, centred, class tb-intro (grey from the plugin CSS); overwrite the placeholder.
		$sec( array( tourbook_el_widget( 'text-editor', array_merge( array( 'editor' => '<p>' . esc_html__( 'one or two lines about the day. (replace this text)', 'tourbook' ) . '</p>', 'align' => 'center', 'text_color' => '#3a3a3a', '_css_classes' => 'tb-intro tb-intro-own' ), array( 'typography_typography' => 'custom', 'typography_font_family' => 'News Cycle', 'typography_font_size' => $px( 21 ), 'typography_font_size_mobile' => $px( 16 ), 'typography_font_weight' => '700' ) ) ) ) ),
		$sec( array( tourbook_el_widget( 'tourbook-report' ) ) ),
		$sec( array( tourbook_el_widget( 'tourbook-photos', array( 'layout' => 'mosaic' ) ) ), false ),
		$sec( array( $head( __( 'route', 'tourbook' ) ), tourbook_el_widget( 'tourbook-route', array( 'show_heading' => '', 'show_map' => 'yes', 'show_profile' => 'yes' ) ) ) ),
		$sec( array( tourbook_el_widget( 'tourbook-facts' ) ) ),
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

/**
 * The tour book overview page (landing page for all tours): small logo, title with totals, intro,
 * map of all tours, then the tour cards with filters. Same section sizes and type as the tour design.
 */
function tourbook_overview_design() {
	$ink = '#3a3a3a';
	$px  = function ( $n ) {
		return array( 'unit' => 'px', 'size' => $n, 'sizes' => array() );
	};
	$pad = function ( $top, $bottom, $side = 12 ) {
		return array( 'unit' => 'px', 'top' => (string) $top, 'right' => (string) $side, 'bottom' => (string) $bottom, 'left' => (string) $side, 'isLinked' => false );
	};
	$sec = function ( $widgets, $padding, $width = 640 ) use ( $px ) {
		return tourbook_el_section( $widgets, array( 'content_width' => $px( $width ), 'padding' => $padding ) );
	};
	$type = function ( $size, $weight, $mobile ) use ( $px ) {
		return array(
			'typography_typography'       => 'custom',
			'typography_font_family'      => 'Roboto',
			'typography_font_size'        => $px( $size ),
			'typography_font_size_mobile' => $px( $mobile ),
			'typography_font_weight'      => (string) $weight,
		);
	};
	$head = function ( $title ) use ( $type, $ink ) {
		return tourbook_el_widget( 'heading', array_merge( array( 'title' => $title, 'align' => 'center', 'title_color' => $ink ), $type( 24, 700, 22 ) ) );
	};
	return array(
		$sec( array( tourbook_el_widget( 'tourbook-logo' ) ), $pad( 17, 0, 16 ) ),
		$sec( array( tourbook_el_widget( 'tourbook-book-title', array( 'title' => 'tour book', 'rest' => 'ski tours & trail runs', 'season' => 'winter', 'totals' => '', 'year' => '' ) ) ), $pad( 16, 8 ) ),
		$sec( array( tourbook_el_widget( 'text-editor', array_merge( array( 'editor' => '<p>' . esc_html__( 'where i have been in the mountains, with photos, route and conditions of each day. (replace this text)', 'tourbook' ) . '</p>', 'align' => 'center', 'text_color' => $ink, '_css_classes' => 'tb-intro' ), $type( 20, 700, 16 ) ) ) ), $pad( 8, 16 ) ),
		$sec( array( tourbook_el_widget( 'tourbook-featured', array( 'tour' => '', 'activity' => '', 'label' => '', 'intro' => 'yes' ) ) ), $pad( 16, 16 ) ),
		$sec( array( tourbook_el_widget( 'tourbook-season', array( 'mode' => 'winter', 'label' => '', 'activity' => '', 'season' => '', 'whole' => 'nolio', 'nolio_ski' => 'yes', 'nolio_run' => 'yes', 'ski_label' => 'ski mountaineering', 'run_label' => 'trail running', 'note' => 'yes' ) ) ), $pad( 16, 16 ) ),
		$sec( array( $head( __( 'map', 'tourbook' ) ), tourbook_el_widget( 'tourbook-map', array( 'activity' => '', 'year' => '', 'height' => 460 ) ) ), $pad( 16, 16 ), 900 ),
		$sec( array( $head( __( 'tours', 'tourbook' ) ), tourbook_el_widget( 'tourbook-lists', array( 'kind' => 'tours', 'activity' => '', 'year' => '', 'limit' => 0, 'filters' => 'yes' ) ) ), $pad( 16, 16 ), 900 ),
		$sec( array( tourbook_el_widget( 'tourbook-register', array( 'title' => 'summit register', 'limit' => 6, 'search' => 'yes' ) ) ), $pad( 16, 40 ) ),
	);
}

/** Overview page: Elementor Canvas on a white background, like the mockup. */
function tourbook_overview_page_settings() {
	return array(
		'template'              => 'elementor_canvas',
		'background_background' => 'classic',
		'background_color'      => '#FFFFFF',
	);
}

/**
 * Put the overview design on a page (Settings → Overview page). The page's previous Elementor
 * layout is kept in _tb_prev_elementor so it can be put back with one click.
 */
function tourbook_apply_overview( $page_id ) {
	$page_id = (int) $page_id;
	if ( 'page' !== get_post_type( $page_id ) || ! current_user_can( 'edit_post', $page_id ) ) {
		return false;
	}
	$prev = array(
		'data'     => (string) get_post_meta( $page_id, '_elementor_data', true ),
		'settings' => get_post_meta( $page_id, '_elementor_page_settings', true ),
		'mode'     => (string) get_post_meta( $page_id, '_elementor_edit_mode', true ),
		'template' => (string) get_post_meta( $page_id, '_wp_page_template', true ),
		'time'     => time(),
	);
	update_post_meta( $page_id, '_tb_prev_elementor', wp_slash( $prev ) );
	update_post_meta( $page_id, '_elementor_edit_mode', 'builder' );
	update_post_meta( $page_id, '_elementor_template_type', 'wp-page' );
	update_post_meta( $page_id, '_elementor_version', defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '3.0.0' );
	update_post_meta( $page_id, '_elementor_data', wp_slash( wp_json_encode( tourbook_overview_design() ) ) );
	update_post_meta( $page_id, '_elementor_page_settings', tourbook_overview_page_settings() );
	update_post_meta( $page_id, '_wp_page_template', 'elementor_canvas' );
	tourbook_el_clear_cache( $page_id );
	return true;
}

/** Put back the layout a page had before tourbook_apply_overview(). */
function tourbook_restore_overview( $page_id ) {
	$page_id = (int) $page_id;
	$prev    = get_post_meta( $page_id, '_tb_prev_elementor', true );
	if ( ! is_array( $prev ) || ! current_user_can( 'edit_post', $page_id ) ) {
		return false;
	}
	foreach ( array( 'data' => '_elementor_data', 'mode' => '_elementor_edit_mode', 'template' => '_wp_page_template' ) as $k => $meta ) {
		if ( '' === (string) $prev[ $k ] ) {
			delete_post_meta( $page_id, $meta );
		} else {
			update_post_meta( $page_id, $meta, wp_slash( $prev[ $k ] ) );
		}
	}
	if ( $prev['settings'] ) {
		update_post_meta( $page_id, '_elementor_page_settings', $prev['settings'] );
	} else {
		delete_post_meta( $page_id, '_elementor_page_settings' );
	}
	delete_post_meta( $page_id, '_tb_prev_elementor' );
	tourbook_el_clear_cache( $page_id );
	return true;
}

/** Drop Elementor's generated CSS of a page so it is rebuilt. */
function tourbook_el_clear_cache( $page_id ) {
	delete_post_meta( $page_id, '_elementor_css' );
	delete_post_meta( $page_id, '_elementor_element_cache' );
	if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->files_manager ) ) {
		\Elementor\Plugin::$instance->files_manager->clear_cache();
	}
	clean_post_cache( $page_id );
}

/**
 * Homepage teaser: one section to insert on the landing page. Heading like "races so far", one line,
 * the latest tour as a big card and a quiet link to the tour book page.
 */
function tourbook_teaser_design( $url = '' ) {
	$px  = function ( $n ) {
		return array( 'unit' => 'px', 'size' => $n, 'sizes' => array() );
	};
	$url = $url ? $url : tourbook_overview_url();
	return array(
		tourbook_el_section(
			array(
				tourbook_el_widget( 'tourbook-teaser', array( 'heading' => 'tour book', 'text' => 'days in the mountains, documented.', 'tour' => '', 'activity' => '', 'label' => '', 'photo' => 'yes', 'url' => array( 'url' => $url, 'is_external' => '', 'nofollow' => '' ), 'link_text' => 'open the tour book' ) ),
			),
			array(
				'content_width' => $px( 640 ),
				'padding'       => array( 'unit' => 'px', 'top' => '16', 'right' => '12', 'bottom' => '16', 'left' => '12', 'isLinked' => false ),
			)
		),
	);
}

/** Address of the tour book overview page: a page that has the overview design, else /tour-book/. */
function tourbook_overview_url() {
	$p = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'name' => 'tour-book', 'numberposts' => 1, 'fields' => 'ids' ) );
	return $p ? (string) get_permalink( $p[0] ) : home_url( '/tour-book/' );
}

function tourbook_teaser_export() {
	return array(
		'content'       => tourbook_teaser_design(),
		'page_settings' => array(),
		'version'       => '0.4',
		'title'         => 'tour book – homepage teaser ' . TOURBOOK_VERSION,
		'type'          => 'section',
	);
}

/** The overview page as an Elementor export file (Templates → Saved Templates → Import). */
function tourbook_overview_export() {
	return array(
		'content'       => tourbook_overview_design(),
		'page_settings' => tourbook_overview_page_settings(),
		'version'       => '0.4',
		'title'         => 'tour book – overview ' . TOURBOOK_VERSION,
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
	update_post_meta( $post_id, '_wp_page_template', tourbook_layout_template() ); // Full Width (shows the global footer); changeable in Tour book → Tour pages.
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
		foreach ( array( 'Logo', 'Header', 'Stats', 'Route', 'Facts', 'Photos', 'Report', 'Gpx', 'Pager', 'Lists', 'Map', 'Booktitle', 'Season', 'Featured', 'Register', 'Teaser' ) as $c ) {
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
		if ( ! $id || 'tour' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) || ! check_admin_referer( 'tourbook_el_apply_' . $id ) ) {
			wp_die( esc_html__( 'Not allowed.', 'tourbook' ) );
		}
		tourbook_apply_elementor_design( $id );
		wp_safe_redirect( admin_url( 'post.php?post=' . $id . '&action=elementor' ) );
		exit;
	}
);

/* ---------- Tour details inside Elementor (page settings, gear icon) ---------- */

/*
 * Elementor leaves out of a save every setting that equals its control default.
 * So the controls get fixed defaults, and the real values of the tour are put into
 * the page settings Elementor loads. A missing key then always means "default".
 * tb_rev is never equal to its default, so it tells a full save from a partial one.
 */
function tourbook_el_defaults() {
	return array(
		'date'       => '',
		'activity'   => 'ski',
		'subtitle'   => '',
		'region'     => '',
		'passes'     => '',
		'start'      => '',
		'distance'   => '',
		'vert'       => '',
		'high'       => '',
		'time'       => '',
		'grade'      => '',
		'danger'     => '',
		'turned'     => '',
		'badge'      => '',
		'badge_text' => '',
		'goal'       => '',
		'peaks'      => '',
		'featured'   => '',
		'conditions' => '',
		'gear'       => '',
		'fueling'    => '',
		'race_cat'   => '',
		'result'     => '',
		'outcome'    => '',
		'race_url'   => '',
		'seo_desc'   => '',
		'photos'     => array(),
	);
}

/** The tour's current values, as Elementor page settings (tb_*). */
function tourbook_el_values( $id ) {
	$out = array( 'tb_rev' => '1' );
	foreach ( tourbook_el_defaults() as $k => $def ) {
		$v = is_array( $def ) ? '' : (string) get_post_meta( $id, '_tb_' . $k, true );
		if ( 'danger' === $k ) {
			$sub = (string) get_post_meta( $id, '_tb_danger_sub', true );
			$v   = (int) $v ? (int) $v . ( in_array( $sub, array( '-', '+' ), true ) ? $sub : '' ) : '';
		} elseif ( 'turned' === $k || 'featured' === $k ) {
			$v = $v ? 'yes' : '';
		} elseif ( 'peaks' === $k ) {
			$names = wp_get_post_terms( $id, 'tour_peak', array( 'fields' => 'names' ) );
			$v     = is_wp_error( $names ) ? '' : implode( ', ', $names );
		} elseif ( 'activity' === $k && '' === $v ) {
			$v = 'ski';
		} elseif ( 'photos' === $k ) {
			$v = array();
			foreach ( tourbook_photo_ids( get_post_meta( $id, '_tb_photos', true ) ) as $pid ) {
				$v[] = array(
					'id'  => $pid,
					'url' => (string) wp_get_attachment_image_url( $pid, 'large' ),
				);
			}
		}
		$out[ 'tb_' . $k ] = $v;
	}
	$thumb            = (int) get_post_thumbnail_id( $id );
	$out['tb_image'] = array(
		'id'  => $thumb ? $thumb : '',
		'url' => $thumb ? (string) wp_get_attachment_image_url( $thumb, 'large' ) : '',
	);
	return $out;
}

add_filter(
	'get_post_metadata',
	function ( $value, $id, $key, $single ) {
		static $busy = false;
		if ( '_elementor_page_settings' !== $key || $busy || null !== $value || 'tour' !== get_post_type( $id ) ) {
			return $value;
		}
		$busy = true;
		$ps   = get_post_meta( $id, '_elementor_page_settings', true );
		$ps   = array_merge( is_array( $ps ) ? $ps : array(), tourbook_el_values( $id ) );
		$busy = false;
		return array( $ps );
	},
	10,
	4
);

add_action(
	'elementor/documents/register_controls',
	function ( $document ) {
		if ( ! method_exists( $document, 'get_main_id' ) ) {
			return;
		}
		$id = (int) $document->get_main_id();
		if ( ! $id || 'tour' !== get_post_type( $id ) ) {
			return;
		}
		$cm  = '\Elementor\Controls_Manager';
		$def = tourbook_el_defaults();
		$document->start_controls_section(
			'tourbook_details',
			array(
				'label' => __( 'Tour details', 'tourbook' ),
				'tab'   => $cm::TAB_SETTINGS,
			)
		);
		$document->add_control( 'tb_note', array( 'type' => $cm::RAW_HTML, 'raw' => esc_html__( 'Shown on the tour page. A change here is saved right away and the preview reloads.', 'tourbook' ) ) );
		$document->add_control( 'tb_rev', array( 'type' => $cm::HIDDEN, 'default' => '' ) );
		$document->add_control(
			'tb_image',
			array(
				'label'   => __( 'Featured image (big photo, cards)', 'tourbook' ),
				'type'    => $cm::MEDIA,
				'default' => array(
					'id'  => '',
					'url' => '',
				),
			)
		);
		$text = function ( $k, $label, $type = 'TEXT' ) use ( $document, $cm, $def ) {
			$document->add_control( 'tb_' . $k, array( 'label' => $label, 'type' => constant( $cm . '::' . $type ), 'default' => $def[ $k ] ) );
		};
		$text( 'date', __( 'Date (YYYY-MM-DD)', 'tourbook' ) );
		$document->add_control( 'tb_activity', array( 'label' => __( 'Activity', 'tourbook' ), 'type' => $cm::SELECT, 'options' => tourbook_activities(), 'default' => $def['activity'] ) );
		$text( 'subtitle', __( 'Subtitle', 'tourbook' ) );
		$text( 'region', __( 'Region', 'tourbook' ) );
		$text( 'passes', __( 'Passes crossed (rides)', 'tourbook' ) );
		$text( 'start', __( 'Start', 'tourbook' ) );
		$text( 'distance', __( 'Distance (km)', 'tourbook' ) );
		$text( 'vert', __( 'Vertical (m)', 'tourbook' ) );
		$text( 'high', __( 'Summit / high point (m)', 'tourbook' ) );
		$text( 'time', __( 'Time', 'tourbook' ) );
		$text( 'grade', __( 'Difficulty (optional, e.g. WS+, T4)', 'tourbook' ) );
		$dang = array( '' => __( 'Not set', 'tourbook' ) );
		foreach ( tourbook_danger_levels() as $lvl => $d ) {
			foreach ( array( '-', '', '+' ) as $sub ) {
				$dang[ $lvl . $sub ] = tourbook_danger_text( $lvl, $sub ) . ', ' . strtolower( $d[0] );
			}
		}
		$document->add_control( 'tb_danger', array( 'label' => __( 'Avalanche danger', 'tourbook' ), 'type' => $cm::SELECT, 'options' => $dang, 'default' => $def['danger'] ) );
		$document->add_control( 'tb_turned', array( 'label' => __( 'Turned back', 'tourbook' ), 'type' => $cm::SWITCHER, 'return_value' => 'yes', 'default' => $def['turned'] ) );
		$document->add_control( 'tb_badge', array( 'label' => __( 'Badge text', 'tourbook' ), 'type' => $cm::SELECT, 'options' => tourbook_badge_choices(), 'default' => $def['badge'], 'condition' => array( 'tb_turned' => 'yes' ) ) );
		$document->add_control( 'tb_badge_text', array( 'label' => __( 'Own badge text', 'tourbook' ), 'type' => $cm::TEXT, 'default' => $def['badge_text'], 'condition' => array( 'tb_turned' => 'yes', 'tb_badge' => 'custom' ) ) );
		$text( 'goal', __( 'Goal not reached', 'tourbook' ) );
		$text( 'peaks', __( 'Summits reached (comma separated)', 'tourbook' ) );
		$document->add_control( 'tb_featured', array( 'label' => __( 'Show in highlights', 'tourbook' ), 'type' => $cm::SWITCHER, 'return_value' => 'yes', 'default' => $def['featured'] ) );
		$text( 'conditions', __( 'Conditions', 'tourbook' ), 'TEXTAREA' );
		$text( 'gear', __( 'Gear used / needed', 'tourbook' ), 'TEXTAREA' );
		$text( 'fueling', __( 'Fueling', 'tourbook' ), 'TEXTAREA' );
		$document->add_control( 'tb_race_note', array( 'type' => $cm::RAW_HTML, 'raw' => esc_html__( 'Races only (Activity: Race report):', 'tourbook' ), 'condition' => array( 'tb_activity' => 'race' ) ) );
		foreach ( array( 'race_cat' => __( 'Race category, e.g. trail ultra · 50 km', 'tourbook' ), 'result' => __( 'Result, e.g. 8th · first ultra', 'tourbook' ), 'outcome' => __( 'Race outcome (empty = finished)', 'tourbook' ), 'race_url' => __( 'Official results link', 'tourbook' ) ) as $rk => $rl ) {
			$document->add_control( 'tb_' . $rk, array( 'label' => $rl, 'type' => $cm::TEXT, 'default' => '', 'condition' => array( 'tb_activity' => 'race' ) ) );
		}
		$text( 'seo_desc', __( 'Search description (optional, else written from the facts)', 'tourbook' ), 'TEXTAREA' );
		$document->add_control(
			'tb_photos',
			array(
				'label'       => __( 'Photos', 'tourbook' ),
				'type'        => $cm::GALLERY,
				'default'     => array(),
				'description' => __( 'In this order. The first becomes the featured image if there is none; the rest show in the Tour photos widget (mosaic by default) or in an empty photo gallery. Location data is removed from photos uploaded here.', 'tourbook' ),
			)
		);
		$document->end_controls_section();
	}
);

add_action(
	'elementor/document/after_save',
	function ( $document, $data ) {
		if ( ! method_exists( $document, 'get_main_id' ) || empty( $data['settings'] ) || ! is_array( $data['settings'] ) ) {
			return;
		}
		$id = (int) $document->get_main_id();
		if ( 'tour' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		$s    = $data['settings'];
		$full = ! empty( $s['tb_rev'] );
		$has  = function ( $k ) use ( $s, $full ) {
			return $full || array_key_exists( 'tb_' . $k, $s );
		};
		$get  = function ( $k ) use ( $s ) {
			$def = tourbook_el_defaults();
			return array_key_exists( 'tb_' . $k, $s ) ? $s[ 'tb_' . $k ] : ( isset( $def[ $k ] ) ? $def[ $k ] : '' );
		};
		$in = array();
		foreach ( array( 'date', 'activity', 'subtitle', 'region', 'passes', 'start', 'distance', 'vert', 'high', 'time', 'grade', 'danger', 'badge', 'badge_text', 'goal', 'conditions', 'gear', 'fueling', 'race_cat', 'result', 'outcome', 'race_url', 'seo_desc' ) as $k ) {
			if ( $has( $k ) ) {
				$in[ $k ] = (string) $get( $k );
			}
		}
		foreach ( array( 'turned', 'featured' ) as $k ) {
			if ( $has( $k ) ) {
				$in[ $k ] = 'yes' === $get( $k ) ? 1 : '';
			}
		}
		if ( $has( 'photos' ) ) {
			$in['photos'] = tourbook_photo_ids( $get( 'photos' ) );
		}
		if ( isset( $in['danger'] ) && '' === $in['danger'] ) {
			$in['danger_sub'] = '';
		}
		$before = array();
		foreach ( array_keys( $in ) as $k ) {
			$before[ $k ] = (string) get_post_meta( $id, '_tb_' . $k, true );
		}
		if ( $in ) {
			tourbook_save_fields( $id, $in, true );
		}
		$changed = false;
		foreach ( array_keys( $in ) as $k ) {
			if ( (string) get_post_meta( $id, '_tb_' . $k, true ) !== $before[ $k ] ) {
				$changed = true;
			}
		}
		if ( $has( 'image' ) ) {
			$im  = $get( 'image' );
			$img = is_array( $im ) && isset( $im['id'] ) ? absint( $im['id'] ) : 0;
			if ( $img && wp_attachment_is_image( $img ) ) {
				if ( (int) get_post_thumbnail_id( $id ) !== $img ) {
					set_post_thumbnail( $id, $img );
				}
			} elseif ( is_array( $im ) && empty( $im['url'] ) && has_post_thumbnail( $id ) ) {
				delete_post_thumbnail( $id );
			}
		}
		tourbook_photos_featured( $id );
		if ( $has( 'peaks' ) ) {
			$names = array_values( array_filter( array_map( 'trim', explode( ',', (string) $get( 'peaks' ) ) ) ) );
			$old   = wp_get_post_terms( $id, 'tour_peak', array( 'fields' => 'names' ) );
			$old   = is_wp_error( $old ) ? array() : $old;
			$a     = $names;
			$b     = $old;
			sort( $a );
			sort( $b );
			if ( $a !== $b ) {
				wp_set_object_terms( $id, array_map( 'sanitize_text_field', $names ), 'tour_peak' );
				update_post_meta( $id, '_tb_peaks_src', 'manual' );
				$changed = true;
			}
		}
		if ( $changed ) {
			update_post_meta( $id, '_tb_edited', 1 );
		}
		// The values live only in the tour fields, so the WordPress screen and Elementor never disagree.
		$ps = get_post_meta( $id, '_elementor_page_settings', true );
		if ( is_array( $ps ) ) {
			$raw = array_filter(
				$ps,
				function ( $k ) {
					return 0 !== strpos( $k, 'tb_' );
				},
				ARRAY_FILTER_USE_KEY
			);
			if ( $raw ) {
				update_post_meta( $id, '_elementor_page_settings', $raw );
			} else {
				delete_post_meta( $id, '_elementor_page_settings' );
			}
		}
	},
	10,
	2
);

/* In the editor: save a Tour details change at once and reload the preview, so the widgets show it. */
add_action(
	'elementor/editor/after_enqueue_scripts',
	function () {
		$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $id || 'tour' !== get_post_type( $id ) ) {
			return;
		}
		wp_enqueue_script( 'tourbook-el-editor', TOURBOOK_URL . 'assets/elementor-editor.js', array( 'elementor-editor' ), TOURBOOK_VERSION, true );
	}
);

/* A photo picked in the Tour header widget also becomes the featured image, when the tour has none. */
add_action(
	'elementor/document/after_save',
	function ( $document ) {
		if ( ! method_exists( $document, 'get_main_id' ) ) {
			return;
		}
		$id = (int) $document->get_main_id();
		if ( 'tour' !== get_post_type( $id ) || has_post_thumbnail( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		$data = json_decode( (string) get_post_meta( $id, '_elementor_data', true ), true );
		$find = function ( $els ) use ( &$find ) {
			foreach ( (array) $els as $e ) {
				if ( isset( $e['widgetType'] ) && 'tourbook-header' === $e['widgetType'] && ! empty( $e['settings']['image']['id'] ) ) {
					return absint( $e['settings']['image']['id'] );
				}
				if ( isset( $e['widgetType'] ) && 'tourbook-photos' === $e['widgetType'] && ! empty( $e['settings']['gallery'][0]['id'] ) ) {
					return absint( $e['settings']['gallery'][0]['id'] );
				}
				if ( ! empty( $e['elements'] ) ) {
					$r = $find( $e['elements'] );
					if ( $r ) {
						return $r;
					}
				}
			}
			return 0;
		};
		$img = $find( $data );
		if ( $img && wp_attachment_is_image( $img ) ) {
			set_post_thumbnail( $id, $img );
		}
	},
	20
);
