<?php
/**
 * Clean tour page and writing helpers (plugin 1.3.60):
 *  - NEW tours are marked (`_tb_clean`) and get a page that starts with the logo: no theme header or menu, no second
 *    title, no date line, no theme spacing above. Existing tours and every other page are left as they are.
 *  - Tours that are not built with Elementor use the plugin's own page template (templates/tour-clean.php).
 *  - The unsynced block pattern "Tour Book – Stage" and the same stage as the starting content of NEW tours.
 *  - The block style "Day label" (a second way to get the day-label look, next to the CSS class and the XS size).
 */

defined( 'ABSPATH' ) || exit;

/** This tour was created with plugin 1.3.60 or later (marked when it is first saved). */
function tourbook_is_clean_page( $post_id ) {
	return (bool) get_post_meta( (int) $post_id, '_tb_clean', true );
}

/* Mark every NEW tour (the "Add tour" draft, imported tours). Tours that already exist are never marked. */
add_action(
	'wp_insert_post',
	function ( $post_id, $post, $update ) {
		if ( ! $update && $post && 'tour' === $post->post_type && 'revision' !== $post->post_type ) {
			update_post_meta( $post_id, '_tb_clean', 1 );
		}
	},
	5,
	3
);

/* Body class: the stylesheet hides the theme header, title and date and the space above, only on these pages. */
add_filter(
	'body_class',
	function ( $classes ) {
		if ( is_singular( 'tour' ) && tourbook_is_clean_page( get_queried_object_id() ) ) {
			$classes[] = 'tb-clean';
		}
		return $classes;
	}
);

/** The site logo as a link home (same markup as the Site logo widget; works without Elementor). */
function tourbook_logo_html() {
	$logo = (int) get_theme_mod( 'custom_logo' );
	$img  = $logo ? wp_get_attachment_image( $logo, 'full', false, array( 'alt' => get_bloginfo( 'name' ), 'loading' => 'eager', 'fetchpriority' => 'high' ) ) : '';
	return '<a class="tb-logo" href="' . esc_url( home_url( '/' ) ) . '" aria-label="' . esc_attr( sprintf( /* translators: site name */ __( '%s – home', 'tourbook' ), get_bloginfo( 'name' ) ) ) . '">' . ( $img ? $img : '<span>' . esc_html( get_bloginfo( 'name' ) ) . '</span>' ) . '</a>';
}

/* New tours that are not built with Elementor: the plugin's own template, so the theme's single-post template (title, date, header) never shows. */
add_filter(
	'template_include',
	function ( $template ) {
		if ( is_singular( 'tour' ) && tourbook_is_clean_page( get_queried_object_id() ) && ! tourbook_is_elementor_built( get_queried_object_id() ) ) {
			$own = TOURBOOK_DIR . 'templates/tour-clean.php';
			if ( is_readable( $own ) ) {
				return $own;
			}
		}
		return $template;
	},
	99
);

/* ---------- Stage pattern ---------- */

/**
 * One stage of a report as block markup (1.3.80, Loris's own pattern with a real heading): 25 px extra space,
 * then a group without block gap holding the day label, the centred section title (a real h2) and a 5 px spacer,
 * then the narrative paragraph. $with_date = false gives the same without the day label (pattern "section").
 * $filled = true gives example text (the block pattern); false gives empty blocks that only show placeholders
 * (the starting content of a new tour; unused empty blocks are not shown on the page).
 * Spacing: all inline margins of the day label and the title are 0; the title's line height 1.75 gives it the
 * same 42 px line as the bold paragraph of the earlier pattern, so nothing moves. The 25 px is the only extra separation.
 */
function tourbook_stage_markup( $filled = true, $with_date = true ) {
	$date  = $filled ? __( 'DAY 01 · dd.mm.yyyy', 'tourbook' ) : '';
	$title = $filled ? ( $with_date ? __( 'section title', 'tourbook' ) : __( 'the day', 'tourbook' ) ) : '';
	$text  = $filled ? __( 'Write what happened on this stage: the way, the weather, the people, the views. Press Enter for a new paragraph; add photos or a gallery wherever you want them.', 'tourbook' ) : '';
	$ph    = function ( $s ) {
		return $s ? ',"placeholder":' . wp_json_encode( $s, JSON_UNESCAPED_UNICODE ) : '';
	};
	$spacer = function ( $px ) {
		return '<!-- wp:spacer {"height":"' . $px . 'px"} -->' . "\n" . '<div style="height:' . $px . 'px" aria-hidden="true" class="wp-block-spacer"></div>' . "\n" . '<!-- /wp:spacer -->';
	};
	$out  = $spacer( 25 ) . "\n\n";
	$out .= '<!-- wp:group {"style":{"spacing":{"blockGap":"0"}},"layout":{"type":"constrained"}} -->' . "\n" . '<div class="wp-block-group">';
	if ( $with_date ) {
		$out .= '<!-- wp:paragraph {"align":"center","className":"tb-date","style":{"spacing":{"margin":{"top":"0","bottom":"0"}}}' . $ph( $filled ? '' : __( 'DAY 01 · 14.06.2026 (day label)', 'tourbook' ) ) . '} -->' . "\n" . '<p class="has-text-align-center tb-date" style="margin-top:0;margin-bottom:0">' . esc_html( $date ) . '</p>' . "\n" . '<!-- /wp:paragraph -->' . "\n\n";
	}
	$out .= '<!-- wp:heading {"textAlign":"center","style":{"spacing":{"margin":{"top":"0","bottom":"0"}},"typography":{"lineHeight":"1.75"}}' . $ph( $filled ? '' : __( 'section title', 'tourbook' ) ) . '} -->' . "\n" . '<h2 class="wp-block-heading has-text-align-center" style="margin-top:0;margin-bottom:0;line-height:1.75">' . esc_html( $title ) . '</h2>' . "\n" . '<!-- /wp:heading -->' . "\n\n";
	$out .= $spacer( 5 ) . '</div>' . "\n" . '<!-- /wp:group -->' . "\n\n";
	$out .= '<!-- wp:paragraph' . ( $filled ? '' : ' {' . ltrim( $ph( __( 'Write the report: the way up, the snow or the trail, the views, the way down…', 'tourbook' ) ), ',' ) . '}' ) . ' -->' . "\n" . '<p>' . esc_html( $text ) . '</p>' . "\n" . '<!-- /wp:paragraph -->';
	return $out;
}

/**
 * The other report elements as block markup (1.3.80). Only blocks that the existing report CSS already styles; no new values.
 * Galleries carry the class tb-photos (gap 10 px) and stay empty: left empty they show the tour's own photos on the page,
 * and images added to them in the editor are shown instead.
 */
function tourbook_element_markup( $name ) {
	switch ( $name ) {
		case 'intro':
			return '<!-- wp:paragraph {"className":"tb-intro"} -->' . "\n" . '<p class="tb-intro">' . esc_html__( 'one or two lines about the day', 'tourbook' ) . '</p>' . "\n" . '<!-- /wp:paragraph -->';
		case 'image':
			return '<!-- wp:image {"sizeSlug":"large","linkDestination":"none","align":"center"} -->' . "\n" . '<figure class="wp-block-image aligncenter size-large"><img alt=""/><figcaption class="wp-element-caption">' . esc_html__( 'caption', 'tourbook' ) . '</figcaption></figure>' . "\n" . '<!-- /wp:image -->';
		case 'image-wide':
			return '<!-- wp:image {"align":"wide","sizeSlug":"large","linkDestination":"none"} -->' . "\n" . '<figure class="wp-block-image alignwide size-large"><img alt=""/><figcaption class="wp-element-caption">' . esc_html__( 'caption', 'tourbook' ) . '</figcaption></figure>' . "\n" . '<!-- /wp:image -->';
		case 'gallery-2':
		case 'gallery-3':
			$c = 'gallery-2' === $name ? 2 : 3;
			return '<!-- wp:gallery {"columns":' . $c . ',"linkTo":"none","sizeSlug":"large","className":"tb-photos","align":"wide"} -->' . "\n" . '<figure class="wp-block-gallery alignwide has-nested-images columns-' . $c . ' is-cropped tb-photos"></figure>' . "\n" . '<!-- /wp:gallery -->';
		case 'quote':
			return '<!-- wp:quote -->' . "\n" . '<blockquote class="wp-block-quote"><!-- wp:paragraph -->' . "\n" . '<p>' . esc_html__( 'quote or note', 'tourbook' ) . '</p>' . "\n" . '<!-- /wp:paragraph --></blockquote>' . "\n" . '<!-- /wp:quote -->';
	}
	return '';
}

function tourbook_element_patterns() {
	return array(
		'intro'      => array( __( 'Tour Book – Intro', 'tourbook' ), __( 'One or two lines about the day, centred and bold (20 px, 16 px on phones).', 'tourbook' ) ),
		'image'      => array( __( 'Tour Book – Image', 'tourbook' ), __( 'One photo in the text column, centred, with a caption.', 'tourbook' ) ),
		'image-wide' => array( __( 'Tour Book – Wide image', 'tourbook' ), __( 'One photo on the wide column (850 px), with a caption.', 'tourbook' ) ),
		'gallery-2'  => array( __( 'Tour Book – Gallery, 2 columns', 'tourbook' ), __( 'Wide gallery with 2 columns. Add photos, or leave it empty to show the tour photos on the page.', 'tourbook' ) ),
		'gallery-3'  => array( __( 'Tour Book – Gallery, 3 columns', 'tourbook' ), __( 'Wide gallery with 3 columns. Add photos, or leave it empty to show the tour photos on the page.', 'tourbook' ) ),
		'quote'      => array( __( 'Tour Book – Quote or note', 'tourbook' ), __( 'A quote or a short note, with the left rule of the report.', 'tourbook' ) ),
	);
}

add_action(
	'init',
	function () {
		if ( ! function_exists( 'register_block_pattern' ) ) {
			return;
		}
		if ( function_exists( 'register_block_pattern_category' ) ) {
			register_block_pattern_category( 'tourbook', array( 'label' => __( 'Tour Book', 'tourbook' ) ) );
		}
		// Patterns are unsynced by default: each use is a copy that can be edited freely.
		register_block_pattern(
			'tourbook/stage',
			array(
				'title'       => __( 'Tour Book – Stage', 'tourbook' ),
				'description' => __( 'A stage of a report: day label, centred section title and a narrative paragraph, with the agreed spacing.', 'tourbook' ),
				'categories'  => array( 'tourbook' ),
				'postTypes'   => array( 'tour' ),
				'content'     => tourbook_stage_markup( true ),
			)
		);
		register_block_pattern(
			'tourbook/section',
			array(
				'title'       => __( 'Tour Book – Section', 'tourbook' ),
				'description' => __( 'A section of a report without a day label: centred section title and a narrative paragraph, with the agreed spacing.', 'tourbook' ),
				'categories'  => array( 'tourbook' ),
				'postTypes'   => array( 'tour' ),
				'content'     => tourbook_stage_markup( true, false ),
			)
		);
		foreach ( tourbook_element_patterns() as $slug => $def ) {
			register_block_pattern(
				'tourbook/' . $slug,
				array(
					'title'       => $def[0],
					'description' => $def[1],
					'categories'  => array( 'tourbook' ),
					'postTypes'   => array( 'tour' ),
					'content'     => tourbook_element_markup( $slug ),
				)
			);
		}
	}
);

/* Starting content of a NEW tour (only when the editor opens a brand-new tour: one stage; the intro is added later in Elementor). */
add_filter(
	'default_content',
	function ( $content, $post ) {
		if ( '' !== trim( (string) $content ) || ! $post || 'tour' !== $post->post_type ) {
			return $content;
		}
		return tourbook_stage_markup( false );
	},
	10,
	2
);

/* ---------- Block style "Day label" (tours only) ---------- */

add_action(
	'enqueue_block_editor_assets',
	function () {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$type   = $screen && ! empty( $screen->post_type ) ? $screen->post_type : (string) get_post_type();
		if ( 'tour' !== $type || ! tourbook_editor_extras() ) {
			return;
		}
		wp_enqueue_script( 'tourbook-blocks', TOURBOOK_URL . 'assets/tourbook-blocks.js', array( 'wp-blocks', 'wp-data', 'wp-dom-ready', 'wp-notices' ), TOURBOOK_VERSION, true );
		wp_add_inline_script( 'tourbook-blocks', 'window.tourbookEditor=' . wp_json_encode( array(
				'version'    => TOURBOOK_VERSION,
				'noReport'   => (bool) ( ( $pid = (int) get_the_ID() ) && tourbook_is_elementor_built( $pid ) && ! tourbook_has_report_widget( $pid ) ),
			) ) . ';', 'before' );
	}
);

/*
 * A small badge in the corner of the tour editor (hidden unless something is wrong, or the address has &tbdebug=1), printed straight into the page (no dependency on the editor script):
 * plugin version, whether the editor script ran and what its check found. If the badge says "did not run" the
 * script file was not loaded or failed; no badge at all = this plugin version is not the one that serves the editor.
 */
add_action(
	'admin_footer',
	function () {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'tour' !== $screen->post_type || ! method_exists( $screen, 'is_block_editor' ) || ! $screen->is_block_editor() ) {
			return;
		}
		$on   = tourbook_editor_extras();
		$base = 'Tour Book ' . TOURBOOK_VERSION . ( $on ? ( wp_script_is( 'tourbook-blocks', 'enqueued' ) ? ' · script queued' : ' · script NOT queued' ) : ' · editor extras off' );
		echo '<script>(function(){var b=document.createElement("div");b.id="tb-editor-pill";b.title="Click to hide";b.setAttribute("style","display:none;position:fixed;left:8px;bottom:8px;z-index:100000;max-width:70vw;background:#fff;border:1px solid #999;border-radius:12px;padding:3px 10px;font:12px/1.4 sans-serif;color:#333;box-shadow:0 1px 4px rgba(0,0,0,.2);cursor:pointer");var base=' . wp_json_encode( $base ) . ';b.textContent=base+" · starting";var dbg=/[?&]tbdebug=1/.test(location.search);window.tourbookDebug=dbg;if(dbg){b.style.display="block"}b.onclick=function(){b.style.display="none"};document.body.appendChild(b);'
			. ( $on ? 'setTimeout(function(){if(!window.tourbookEditorRan){b.textContent=base+" · editor script did not run (file not loaded)";b.style.display="block"}},6000);' : 'b.textContent=base;' )
			. '})();</script>'; // phpcs:ignore WordPress.Security.EscapeOutput -- version string, JSON-encoded.
	},
	99
);


/** Spacing of a section as the tour template has it (padding in px, margin 0, no fixed height); other settings stay. */
function tourbook_clean_section_spacing( array $sec, $top, $right, $bottom, $left ) {
	$st = isset( $sec['settings'] ) && is_array( $sec['settings'] ) ? $sec['settings'] : array();
	$st['padding'] = array( 'unit' => 'px', 'top' => (string) $top, 'right' => (string) $right, 'bottom' => (string) $bottom, 'left' => (string) $left, 'isLinked' => false );
	$st['margin']  = array( 'unit' => 'px', 'top' => '0', 'right' => 0, 'bottom' => '0', 'left' => 0, 'isLinked' => true );
	foreach ( array( 'height', 'custom_height', 'custom_height_tablet', 'custom_height_mobile', 'padding_tablet', 'padding_mobile', 'margin_tablet', 'margin_mobile', 'content_position' ) as $k ) {
		unset( $st[ $k ] );
	}
	$sec['settings'] = $st;
	if ( ! empty( $sec['elements'] ) && is_array( $sec['elements'] ) ) {
		foreach ( $sec['elements'] as $ci => $col ) {
			if ( is_array( $col ) && isset( $col['settings'] ) && is_array( $col['settings'] ) ) {
				foreach ( array( 'padding', 'margin', 'padding_tablet', 'padding_mobile', 'margin_tablet', 'margin_mobile' ) as $k ) {
					unset( $sec['elements'][ $ci ]['settings'][ $k ] );
				}
			}
			if ( ! empty( $col['elements'] ) && is_array( $col['elements'] ) ) {
				foreach ( $col['elements'] as $wi => $w ) {
					if ( is_array( $w ) && isset( $w['settings'] ) && is_array( $w['settings'] ) && isset( $w['widgetType'] ) && in_array( $w['widgetType'], array( 'tourbook-logo', 'tourbook-header' ), true ) ) {
						foreach ( array( '_margin', '_padding', '_margin_tablet', '_margin_mobile', '_padding_tablet', '_padding_mobile' ) as $k ) {
							unset( $sec['elements'][ $ci ]['elements'][ $wi ]['settings'][ $k ] );
						}
					}
				}
			}
		}
	}
	return $sec;
}

/** A top-level section holding only empty spacer / divider / html / text widgets (a stray dot or gap). */
function tourbook_clean_is_empty_section( $sec ) {
	$found = false;
	$ok    = true;
	$scan  = function ( $els ) use ( &$scan, &$found, &$ok ) {
		foreach ( (array) $els as $e ) {
			if ( ! is_array( $e ) ) {
				continue;
			}
			if ( isset( $e['widgetType'] ) ) {
				$t  = $e['widgetType'];
				$st = isset( $e['settings'] ) && is_array( $e['settings'] ) ? $e['settings'] : array();
				if ( in_array( $t, array( 'spacer', 'divider' ), true ) ) {
					$found = true;
				} elseif ( 'text-editor' === $t && '' === trim( wp_strip_all_tags( isset( $st['editor'] ) ? (string) $st['editor'] : '' ) ) ) {
					$found = true;
				} elseif ( 'html' === $t && '' === trim( isset( $st['html'] ) ? (string) $st['html'] : '' ) ) {
					$found = true;
				} else {
					$ok = false;
				}
			}
			if ( ! empty( $e['elements'] ) ) {
				$scan( $e['elements'] );
			}
		}
	};
	$scan( isset( $sec['elements'] ) ? $sec['elements'] : array() );
	return $found && $ok;
}

/** Does this top-level element contain a widget of the type? ( $title_only: a Tour header that shows the title ) */
function tourbook_clean_has_widget( $el, $type, $title_only = false ) {
	if ( ! is_array( $el ) ) {
		return false;
	}
	if ( isset( $el['widgetType'] ) && $type === $el['widgetType'] ) {
		$st = isset( $el['settings'] ) && is_array( $el['settings'] ) ? $el['settings'] : array();
		return ! $title_only || ! isset( $st['show_title'] ) || '' !== (string) $st['show_title'];
	}
	foreach ( (array) ( isset( $el['elements'] ) ? $el['elements'] : array() ) as $c ) {
		if ( tourbook_clean_has_widget( $c, $type, $title_only ) ) {
			return true;
		}
	}
	return false;
}

/** Old layout made like the template at the top: stray empty sections before the logo removed, logo and title sections spaced like the template. */
function tourbook_clean_normalise( array $data ) {
	$logo_at = null;
	foreach ( $data as $i => $sec ) {
		if ( tourbook_clean_has_widget( $sec, 'tourbook-logo' ) ) {
			$logo_at = $i;
			break;
		}
	}
	if ( null !== $logo_at ) {
		foreach ( array_keys( $data ) as $i ) {
			if ( $i >= $logo_at ) {
				break;
			}
			if ( tourbook_clean_is_empty_section( $data[ $i ] ) ) {
				unset( $data[ $i ] );
			}
		}
		$data = array_values( $data );
	}
	// Like the finished tours: a section that holds only the title header, right after the logo section, moves into it.
	foreach ( $data as $i => $sec ) {
		if ( is_array( $sec ) && tourbook_clean_has_widget( $sec, 'tourbook-logo' ) && ! tourbook_clean_has_widget( $sec, 'tourbook-header' ) && isset( $data[ $i + 1 ] ) && isset( $sec['elements'][0]['elements'] ) ) {
			$next = $data[ $i + 1 ];
			$cols = isset( $next['elements'] ) && is_array( $next['elements'] ) ? $next['elements'] : array();
			$ws   = 1 === count( $cols ) && isset( $cols[0]['elements'] ) && is_array( $cols[0]['elements'] ) ? $cols[0]['elements'] : array();
			if ( 1 === count( $ws ) && isset( $ws[0]['widgetType'] ) && 'tourbook-header' === $ws[0]['widgetType'] && tourbook_clean_has_widget( $next, 'tourbook-header', true ) ) {
				$data[ $i ]['elements'][0]['elements'][] = $ws[0];
				unset( $data[ $i + 1 ] );
				$data = array_values( $data );
			}
		}
		if ( is_array( $sec ) && tourbook_clean_has_widget( $sec, 'tourbook-logo' ) ) {
			break;
		}
	}
	foreach ( $data as $i => $sec ) {
		if ( is_array( $sec ) && tourbook_clean_has_widget( $sec, 'tourbook-logo' ) ) {
			$data[ $i ] = tourbook_clean_section_spacing( $sec, 17, 16, 0, 16 );
			break;
		}
	}
	foreach ( $data as $i => $sec ) {
		if ( is_array( $sec ) && tourbook_clean_has_widget( $sec, 'tourbook-header', true ) && ! tourbook_clean_has_widget( $sec, 'tourbook-logo' ) ) {
			$data[ $i ] = tourbook_clean_section_spacing( $sec, 16, 12, 16, 12 );
			break;
		}
	}
	return $data;
}

/** Plain text overview of an Elementor layout (sections, widgets, spacing) for comparing two tours. */
function tourbook_layout_report( $post_id ) {
	$data = json_decode( (string) get_post_meta( $post_id, '_elementor_data', true ), true );
	if ( ! is_array( $data ) ) {
		return '';
	}
	$sp = function ( $v ) {
		return is_array( $v ) ? ( ( isset( $v['top'] ) ? $v['top'] : '-' ) . '/' . ( isset( $v['right'] ) ? $v['right'] : '-' ) . '/' . ( isset( $v['bottom'] ) ? $v['bottom'] : '-' ) . '/' . ( isset( $v['left'] ) ? $v['left'] : '-' ) ) : '-';
	};
	$w = function ( $els ) use ( &$w ) {
		$o = array();
		foreach ( (array) $els as $e ) {
			if ( ! is_array( $e ) ) {
				continue;
			}
			if ( isset( $e['widgetType'] ) ) {
				$st  = isset( $e['settings'] ) && is_array( $e['settings'] ) ? $e['settings'] : array();
				$o[] = $e['widgetType'] . ( isset( $st['_margin'] ) || isset( $st['_padding'] ) ? '(own spacing)' : '' );
			}
			if ( ! empty( $e['elements'] ) ) {
				$o = array_merge( $o, $w( $e['elements'] ) );
			}
		}
		return $o;
	};
	$lines = array();
	foreach ( $data as $i => $sec ) {
		$st      = isset( $sec['settings'] ) && is_array( $sec['settings'] ) ? $sec['settings'] : array();
		$lines[] = ( $i + 1 ) . ': padding ' . $sp( isset( $st['padding'] ) ? $st['padding'] : null ) . ' margin ' . $sp( isset( $st['margin'] ) ? $st['margin'] : null ) . ' height ' . ( isset( $st['height'] ) ? $st['height'] : '-' ) . ( isset( $st['custom_height']['size'] ) ? ' ' . $st['custom_height']['size'] : '' ) . ' | ' . implode( ', ', $w( isset( $sec['elements'] ) ? $sec['elements'] : array() ) );
	}
	return implode( "\n", $lines );
}

/*
 * Turn the clean page on or off for one tour. Turning it on also makes sure an Elementor-built tour shows its title
 * (the theme's title is hidden on a clean page): if no Tour header widget shows the title, the title is switched on
 * in the first Tour header widget that shows the date strip, or a Tour header section (title only) is added after the
 * logo. Nothing else of the layout is touched; the original layout is kept in `_tb_clean_backup` and put back when the
 * clean page is turned off (unless the layout was edited since).
 */
function tourbook_clean_set( $id, $on ) {
	$id = (int) $id;
	if ( ! $on ) {
		delete_post_meta( $id, '_tb_clean' );
		$backup = get_post_meta( $id, '_tb_clean_backup', true );
		$mod    = (string) get_post_meta( $id, '_tb_clean_mod', true );
		if ( is_string( $backup ) && '' !== $backup && $mod === md5( (string) get_post_meta( $id, '_elementor_data', true ) ) ) {
			update_post_meta( $id, '_elementor_data', wp_slash( $backup ) );
			if ( function_exists( 'tourbook_el_clear_cache' ) ) {
				tourbook_el_clear_cache( $id );
			}
		}
		delete_post_meta( $id, '_tb_clean_backup' );
		delete_post_meta( $id, '_tb_clean_mod' );
		$tpl = get_post_meta( $id, '_tb_clean_tpl', true );
		if ( false !== $tpl && '' !== (string) get_post_meta( $id, '_tb_clean_tpl_set', true ) ) {
			if ( '' === (string) $tpl ) {
				delete_post_meta( $id, '_wp_page_template' );
			} else {
				update_post_meta( $id, '_wp_page_template', $tpl );
			}
		}
		delete_post_meta( $id, '_tb_clean_tpl' );
		delete_post_meta( $id, '_tb_clean_tpl_set' );
		return;
	}
	update_post_meta( $id, '_tb_clean', 1 );
	if ( ! function_exists( 'tourbook_is_elementor_built' ) || ! tourbook_is_elementor_built( $id ) ) {
		return;
	}
	// An old tour often has no page template, so the theme's single-post template (header, title, date, spacing) wraps it.
	// New tours get the Elementor page layout of Tour book → Tour pages; give this one the same (the old value is kept).
	$cur = (string) get_post_meta( $id, '_wp_page_template', true );
	if ( 0 !== strpos( $cur, 'elementor_' ) && function_exists( 'tourbook_layout_template' ) && '' === (string) get_post_meta( $id, '_tb_clean_tpl_set', true ) ) {
		update_post_meta( $id, '_tb_clean_tpl', $cur );
		update_post_meta( $id, '_tb_clean_tpl_set', 1 );
		update_post_meta( $id, '_wp_page_template', tourbook_layout_template() );
	}
	$raw  = (string) get_post_meta( $id, '_elementor_data', true );
	$data = json_decode( $raw, true );
	if ( ! is_array( $data ) || '' !== (string) get_post_meta( $id, '_tb_clean_backup', true ) ) {
		return;
	}
	$state = array( 'title' => false, 'kicker' => null, 'logo' => null );
	$walk  = function ( &$els, $path ) use ( &$walk, &$state ) {
		foreach ( $els as $i => &$e ) {
			if ( ! is_array( $e ) ) {
				continue;
			}
			if ( isset( $e['widgetType'] ) && 'tourbook-header' === $e['widgetType'] ) {
				$st = isset( $e['settings'] ) && is_array( $e['settings'] ) ? $e['settings'] : array();
				if ( ! isset( $st['show_title'] ) || '' !== (string) $st['show_title'] ) {
					$state['title'] = true;
				} elseif ( null === $state['kicker'] && ( ! isset( $st['show_kicker'] ) || '' !== (string) $st['show_kicker'] ) ) {
					$state['kicker'] = &$e;
				}
			}
			if ( isset( $e['widgetType'] ) && 'tourbook-logo' === $e['widgetType'] && null === $state['logo'] ) {
				$state['logo'] = $path[0];
			}
			if ( ! empty( $e['elements'] ) && is_array( $e['elements'] ) ) {
				$walk( $e['elements'], $path );
			}
		}
	};
	foreach ( $data as $k => &$top ) {
		$one = array( &$top );
		$walk( $one, array( $k ) );
	}
	unset( $top );
	if ( $state['title'] ) {
		return; // The layout already shows the title.
	}
	if ( is_array( $state['kicker'] ) ) {
		$state['kicker']['settings'] = is_array( $state['kicker']['settings'] ) ? $state['kicker']['settings'] : array();
		$state['kicker']['settings']['show_title'] = 'yes';
	} else {
		$hdr = tourbook_el_widget( 'tourbook-header', array( 'show_image' => '', 'show_title' => 'yes', 'show_kicker' => '', 'show_sub' => '' ) );
		$hdr = json_decode( wp_json_encode( $hdr ), true );
		if ( null !== $state['logo'] && isset( $data[ $state['logo'] ]['elements'][0]['elements'] ) && is_array( $data[ $state['logo'] ]['elements'][0]['elements'] ) ) {
			// Like the finished tours: logo and title in the same section (no extra gap between them).
			$data[ $state['logo'] ]['elements'][0]['elements'][] = $hdr;
			$state['kicker'] = false;
		}
		$px  = array( 'unit' => 'px', 'size' => 640, 'sizes' => array() );
		$sec = tourbook_el_section(
			array( tourbook_el_widget( 'tourbook-header', array( 'show_image' => '', 'show_title' => 'yes', 'show_kicker' => '', 'show_sub' => '' ) ) ),
			array( 'content_width' => $px, 'padding' => array( 'unit' => 'px', 'top' => '16', 'right' => '12', 'bottom' => '16', 'left' => '12', 'isLinked' => false ) )
		);
		$sec = json_decode( wp_json_encode( $sec ), true );
		if ( false !== $state['kicker'] ) {
			$at = null === $state['logo'] ? 0 : (int) $state['logo'] + 1;
			array_splice( $data, $at, 0, array( $sec ) );
		}
	}
	$data = tourbook_clean_normalise( $data );
	$new  = wp_json_encode( $data );
	if ( ! is_string( $new ) || '' === $new ) {
		return;
	}
	update_post_meta( $id, '_tb_clean_backup', wp_slash( $raw ) );
	update_post_meta( $id, '_elementor_data', wp_slash( $new ) );
	update_post_meta( $id, '_tb_clean_mod', md5( $new ) );
	if ( function_exists( 'tourbook_el_clear_cache' ) ) {
		tourbook_el_clear_cache( $id );
	}
}

/* ---------- Clean page for an existing tour: link in the tour list (one tour at a time, can be undone) ---------- */

add_filter(
	'post_row_actions',
	function ( $actions, $post ) {
		if ( 'tour' === $post->post_type && current_user_can( 'edit_post', $post->ID ) ) {
			$on                     = tourbook_is_clean_page( $post->ID );
			$url                    = wp_nonce_url( admin_url( 'admin-post.php?action=tourbook_clean_toggle&post=' . $post->ID . '&on=' . ( $on ? 0 : 1 ) ), 'tourbook_clean_' . $post->ID );
			$actions['tb_clean']    = '<a href="' . esc_url( $url ) . '">' . esc_html( $on ? __( 'Back to the old page', 'tourbook' ) : __( 'Use clean page', 'tourbook' ) ) . '</a>';
		}
		return $actions;
	},
	10,
	2
);

add_action(
	'admin_post_tourbook_clean_toggle',
	function () {
		$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		if ( ! $id || 'tour' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) || ! check_admin_referer( 'tourbook_clean_' . $id ) ) {
			wp_die( esc_html__( 'Not allowed.', 'tourbook' ) );
		}
		tourbook_clean_set( $id, ! empty( $_GET['on'] ) );
		wp_safe_redirect( admin_url( 'edit.php?post_type=tour' ) );
		exit;
	}
);

/* ---------- Where to switch it: column in the tour list, bulk action, checkbox in the Tour details box ---------- */

function tourbook_clean_toggle_url( $id, $on ) {
	return wp_nonce_url( admin_url( 'admin-post.php?action=tourbook_clean_toggle&post=' . (int) $id . '&on=' . ( $on ? 1 : 0 ) ), 'tourbook_clean_' . (int) $id );
}

add_filter(
	'manage_tour_posts_columns',
	function ( $c ) {
		$c['tb_clean'] = __( 'Page', 'tourbook' );
		return $c;
	}
);
add_action(
	'manage_tour_posts_custom_column',
	function ( $col, $id ) {
		if ( 'tb_clean' !== $col ) {
			return;
		}
		$on = tourbook_is_clean_page( $id );
		if ( ! current_user_can( 'edit_post', $id ) ) {
			echo esc_html( $on ? __( 'clean', 'tourbook' ) : __( 'old', 'tourbook' ) );
			return;
		}
		echo esc_html( $on ? __( 'clean', 'tourbook' ) : __( 'old', 'tourbook' ) ) . ' · <a href="' . esc_url( tourbook_clean_toggle_url( $id, ! $on ) ) . '">' . esc_html( $on ? __( 'use old page', 'tourbook' ) : __( 'use clean page', 'tourbook' ) ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
	},
	10,
	2
);

add_filter(
	'bulk_actions-edit-tour',
	function ( $a ) {
		$a['tb_clean_on']  = __( 'Use clean page', 'tourbook' );
		$a['tb_clean_off'] = __( 'Use old page', 'tourbook' );
		return $a;
	}
);
add_filter(
	'handle_bulk_actions-edit-tour',
	function ( $redirect, $action, $ids ) {
		if ( ! in_array( $action, array( 'tb_clean_on', 'tb_clean_off' ), true ) ) {
			return $redirect;
		}
		foreach ( (array) $ids as $id ) {
			if ( current_user_can( 'edit_post', (int) $id ) ) {
				tourbook_clean_set( (int) $id, 'tb_clean_on' === $action );
			}
		}
		return $redirect;
	},
	10,
	3
);

/* The checkbox in the Tour details box (printed by tourbook_details_box, saved here). */
function tourbook_clean_checkbox( $post_id ) {
	echo '<p><input type="hidden" name="tb_clean_present" value="1"><label><input type="checkbox" name="tb_clean_page" value="1"' . checked( tourbook_is_clean_page( $post_id ), true, false ) . '> <strong>' . esc_html__( 'Clean page', 'tourbook' ) . '</strong> ' . esc_html__( '(no theme header, menu, title or date above the tour; the page starts with the logo)', 'tourbook' ) . '</label></p>';
	if ( function_exists( 'tourbook_is_elementor_built' ) && tourbook_is_elementor_built( $post_id ) ) {
		$r = tourbook_layout_report( $post_id );
		if ( '' !== $r ) {
			echo '<details><summary>' . esc_html__( 'Elementor layout overview (to compare two tours)', 'tourbook' ) . '</summary><pre style="white-space:pre-wrap;font-size:11px">' . esc_html( $r ) . '</pre></details>';
		}
	}
}
add_action(
	'save_post_tour',
	function ( $post_id ) {
		if ( ! isset( $_POST['tourbook_nonce'], $_POST['tb_clean_present'] ) || ! wp_verify_nonce( sanitize_key( $_POST['tourbook_nonce'] ), 'tourbook_save' ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$want = ! empty( $_POST['tb_clean_page'] );
		if ( $want !== tourbook_is_clean_page( $post_id ) ) {
			tourbook_clean_set( $post_id, $want );
		}
	}
);
