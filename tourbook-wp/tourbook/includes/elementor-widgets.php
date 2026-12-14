<?php
/**
 * "Tour book" widgets for Elementor. Loaded only when Elementor registers widgets.
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;

abstract class Tourbook_Widget extends Widget_Base {
	public function get_categories() {
		return array( 'tourbook' );
	}

	public function get_keywords() {
		return array( 'tour', 'tour book', 'ski', 'trail' );
	}

	public function get_style_depends() {
		return array( 'tourbook' );
	}

	public function get_script_depends() {
		return array( 'tourbook' );
	}

	/** The tour shown on this page, or null with a hint in the editor. */
	protected function tour() {
		$id = get_the_ID();
		if ( $id && 'tour' === get_post_type( $id ) ) {
			if ( post_password_required( $id ) && ! \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				return null;
			}
			return tourbook_tour( $id );
		}
		if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			echo '<p class="tb-empty">' . esc_html__( 'This widget shows data of the tour it is placed on. Use it on a tour.', 'tourbook' ) . '</p>';
		}
		return null;
	}

	protected function switch_control( $id, $label, $default = 'yes' ) {
		$this->add_control(
			$id,
			array(
				'label'        => $label,
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => $default,
			)
		);
	}
}

/** Site logo linking home, sized like on the landing page (60 %, 75 % on phones). Works without Elementor Pro. */
class Tourbook_Widget_Logo extends Tourbook_Widget {
	public function get_name() {
		return 'tourbook-logo';
	}
	public function get_title() {
		return __( 'Site logo (tour book)', 'tourbook' );
	}
	public function get_icon() {
		return 'eicon-site-logo';
	}
	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Site logo', 'tourbook' ) ) );
		$this->add_control( 'note', array( 'type' => Controls_Manager::RAW_HTML, 'raw' => esc_html__( 'Shows the logo from Appearance → Customize → Site identity, linked to the home page. Without a logo, the site name.', 'tourbook' ) ) );
		$this->add_control( 'link', array( 'label' => __( 'Link (empty = home page)', 'tourbook' ), 'type' => Controls_Manager::URL, 'default' => array( 'url' => '' ), 'placeholder' => home_url( '/' ) ) );
		$this->end_controls_section();
	}
	protected function render() {
		$s    = $this->get_settings_for_display();
		$url  = ! empty( $s['link']['url'] ) ? (string) $s['link']['url'] : home_url( '/' );
		$logo = (int) get_theme_mod( 'custom_logo' );
		$img  = $logo ? wp_get_attachment_image( $logo, 'full', false, array( 'alt' => get_bloginfo( 'name' ), 'loading' => 'eager', 'fetchpriority' => 'high' ) ) : '';
		echo '<a class="tb-logo" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( sprintf( /* translators: site name */ __( '%s – home', 'tourbook' ), get_bloginfo( 'name' ) ) ) . '">' . ( $img ? $img : '<span>' . esc_html( get_bloginfo( 'name' ) ) . '</span>' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

class Tourbook_Widget_Header extends Tourbook_Widget {
	public function get_name() {
		return 'tourbook-header';
	}
	public function get_title() {
		return __( 'Tour header', 'tourbook' );
	}
	public function get_icon() {
		return 'eicon-header';
	}
	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Tour header', 'tourbook' ) ) );
		$this->switch_control( 'show_image', __( 'Big featured image', 'tourbook' ) );
		$this->add_control(
			'image',
			array(
				'label'       => __( 'Image', 'tourbook' ),
				'type'        => Controls_Manager::MEDIA,
				'description' => __( 'Leave empty to use the tour\'s featured image. Pick a photo here to use it on this page and as the featured image (cards, sharing).', 'tourbook' ),
				'condition'   => array( 'show_image' => 'yes' ),
			)
		);
		$this->switch_control( 'show_title', __( 'Title', 'tourbook' ) );
		$this->switch_control( 'show_kicker', __( 'Activity and date', 'tourbook' ) );
		$this->switch_control( 'show_sub', __( 'Subtitle', 'tourbook' ) );
		$this->end_controls_section();
	}
	protected function render() {
		$t = $this->tour();
		if ( ! $t ) {
			return;
		}
		$s = $this->get_settings_for_display();
		echo '<header class="tb-el-header">';
		$pick = isset( $s['image']['id'] ) ? absint( $s['image']['id'] ) : 0;
		if ( 'yes' === $s['show_image'] && $pick && wp_attachment_is_image( $pick ) && tourbook_image_safe( $pick, $t['id'] ) ) {
			echo '<div class="tb-hero">' . wp_get_attachment_image( $pick, 'full', false, tourbook_hero_attr( $pick, $t['id'] ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
		} elseif ( 'yes' === $s['show_image'] && has_post_thumbnail( $t['id'] ) && tourbook_image_safe( get_post_thumbnail_id( $t['id'] ), $t['id'] ) ) {
			echo '<div class="tb-hero">' . get_the_post_thumbnail( $t['id'], 'full', tourbook_hero_attr( get_post_thumbnail_id( $t['id'] ), $t['id'] ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
		} elseif ( 'yes' === $s['show_image'] && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			echo '<p class="tb-empty">' . esc_html__( 'No photo yet: pick one in this widget, or set the featured image under page settings → Tour details.', 'tourbook' ) . '</p>';
		}
		echo '<div class="tb-el-head">';
		if ( 'yes' === $s['show_title'] ) {
			echo tourbook_title_html( $t ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		if ( 'yes' === $s['show_kicker'] ) {
			echo tourbook_strip( $t ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		if ( 'yes' === $s['show_sub'] && $t['subtitle'] ) {
			echo '<p class="tb-sub">' . esc_html( $t['subtitle'] ) . '</p>';
		}
		echo '</div></header>';
	}
}

class Tourbook_Widget_Stats extends Tourbook_Widget {
	public function get_name() {
		return 'tourbook-stats';
	}
	public function get_title() {
		return __( 'Tour stats', 'tourbook' );
	}
	public function get_icon() {
		return 'eicon-counter';
	}
	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Tour stats', 'tourbook' ) ) );
		$this->add_control( 'note', array( 'type' => Controls_Manager::RAW_HTML, 'raw' => esc_html__( 'Vertical, distance, time and summit from the tour details. The numbers shrink to fit; sizes can be set in the Style tab.', 'tourbook' ) ) );
		$this->end_controls_section();
		$this->start_controls_section( 'style', array( 'label' => __( 'Size', 'tourbook' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_responsive_control(
			'num_size',
			array(
				'label'      => __( 'Number size (empty = automatic)', 'tourbook' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 12, 'max' => 60 ) ),
				'selectors'  => array( '{{WRAPPER}} .tb-stats b' => 'font-size: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'label_size',
			array(
				'label'      => __( 'Label size (empty = automatic)', 'tourbook' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 9, 'max' => 28 ) ),
				'selectors'  => array( '{{WRAPPER}} .tb-stats span' => 'font-size: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}
	protected function render() {
		$t = $this->tour();
		if ( $t ) {
			echo tourbook_part_stats( $t ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}
}

class Tourbook_Widget_Route extends Tourbook_Widget {
	public function get_name() {
		return 'tourbook-route';
	}
	public function get_title() {
		return __( 'Route map and profile', 'tourbook' );
	}
	public function get_icon() {
		return 'eicon-google-maps';
	}
	public function get_script_depends() {
		return array( 'tourbook-leaflet', 'tourbook' );
	}
	public function get_style_depends() {
		return array( 'tourbook-leaflet', 'tourbook' );
	}
	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Route', 'tourbook' ) ) );
		$this->switch_control( 'show_heading', __( 'Heading "Route"', 'tourbook' ) );
		$this->switch_control( 'show_map', __( 'Map (swisstopo)', 'tourbook' ) );
		$this->switch_control( 'show_profile', __( 'Elevation profile', 'tourbook' ) );
		$this->end_controls_section();
	}
	protected function render() {
		$t = $this->tour();
		if ( ! $t ) {
			return;
		}
		$s    = $this->get_settings_for_display();
		$html = tourbook_part_route( $t, 'yes' === $s['show_map'], 'yes' === $s['show_profile'], 'yes' === $s['show_heading'] );
		if ( ! $html && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			$html = '<p class="tb-empty">' . esc_html__( 'Attach a GPX track in the tour details to show the map and profile.', 'tourbook' ) . '</p>';
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

class Tourbook_Widget_Facts extends Tourbook_Widget {
	public function get_name() {
		return 'tourbook-facts';
	}
	public function get_title() {
		return __( 'Tour facts and conditions', 'tourbook' );
	}
	public function get_icon() {
		return 'eicon-bullet-list';
	}
	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Facts', 'tourbook' ) ) );
		$this->add_control( 'note', array( 'type' => Controls_Manager::RAW_HTML, 'raw' => esc_html__( 'Start, summits, region, avalanche danger, activity, conditions, gear and fueling from the tour details.', 'tourbook' ) ) );
		$this->end_controls_section();
	}
	protected function render() {
		$t = $this->tour();
		if ( $t ) {
			echo tourbook_part_facts( $t ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}
}

class Tourbook_Widget_Gpx extends Tourbook_Widget {
	public function get_name() {
		return 'tourbook-gpx';
	}
	public function get_title() {
		return __( 'GPX download', 'tourbook' );
	}
	public function get_icon() {
		return 'eicon-download-button';
	}
	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'GPX download', 'tourbook' ) ) );
		$this->add_control(
			'label',
			array(
				'label'   => __( 'Button text', 'tourbook' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Download GPX', 'tourbook' ),
			)
		);
		$this->add_control( 'note', array( 'type' => Controls_Manager::RAW_HTML, 'raw' => esc_html__( 'Shows nothing when the tour has no GPX track. Delete this widget if you do not want to share tracks.', 'tourbook' ) ) );
		$this->end_controls_section();
	}
	protected function render() {
		$t = $this->tour();
		if ( $t ) {
			$s = $this->get_settings_for_display();
			echo tourbook_part_gpx( $t, $s['label'] ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}
}

class Tourbook_Widget_Photos extends Tourbook_Widget {
	public function get_name() {
		return 'tourbook-photos';
	}
	public function get_title() {
		return __( 'Tour photos', 'tourbook' );
	}
	public function get_icon() {
		return 'eicon-gallery-justified';
	}
	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Tour photos', 'tourbook' ) ) );
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'tourbook' ),
				'type'    => Controls_Manager::SELECT,
				'options' => tourbook_photo_layouts(),
				'default' => 'mosaic',
			)
		);
		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'Columns (mosaic)', 'tourbook' ),
				'type'           => Controls_Manager::SELECT,
				'options'        => array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
				),
				'default'        => '2',
				'tablet_default' => '2',
				'mobile_default' => '1',
				'selectors'      => array( '{{WRAPPER}} .tb-mosaic' => '--tb-cols: {{VALUE}};' ),
				'condition'      => array( 'layout' => 'mosaic' ),
			)
		);
		$this->add_control(
			'captions',
			array(
				'label'   => __( 'Captions', 'tourbook' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'off'    => __( 'Off', 'tourbook' ),
					'always' => __( 'Always', 'tourbook' ),
					'hover'  => __( 'On hover (in the big view on phones)', 'tourbook' ),
				),
				'default' => 'always',
			)
		);
		$this->add_control(
			'gallery',
			array(
				'label'   => __( 'Photos', 'tourbook' ),
				'type'    => Controls_Manager::GALLERY,
				'default' => array(),
			)
		);
		$this->add_control( 'note', array( 'type' => Controls_Manager::RAW_HTML, 'raw' => esc_html__( 'Add, remove and drag photos here like in a normal gallery. Left empty, it shows the photos from page settings → Tour details → Photos (without the featured image). Tap a photo to see it big.', 'tourbook' ) ) );
		$this->end_controls_section();
	}
	protected function render() {
		$t = $this->tour();
		if ( ! $t ) {
			return;
		}
		$s    = $this->get_settings_for_display();
		$own  = ! empty( $s['gallery'] ) ? tourbook_photo_ids( $s['gallery'] ) : array();
		$html = tourbook_gallery_html( $own ? $own : tourbook_gallery_ids( $t['id'] ), isset( $s['layout'] ) ? $s['layout'] : 'mosaic', isset( $s['captions'] ) ? ( 'yes' === $s['captions'] ? 'always' : ( '' === $s['captions'] ? 'off' : $s['captions'] ) ) : 'always', $t['id'] );
		if ( $html ) {
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput
		} elseif ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			echo '<p class="tb-empty">' . esc_html__( 'No photos yet: add them in this widget, or under page settings → Tour details → Photos.', 'tourbook' ) . '</p>';
		}
	}
}

/**
 * The report written in the block editor (Gutenberg), shown inside the Elementor design. The post content is
 * rendered with the native block renderer; the look (News Cycle, 640 px) comes from assets/tourbook.css and
 * can be changed in the Style tab.
 */
class Tourbook_Widget_Report extends Tourbook_Widget {
	public function get_name() {
		return 'tourbook-report';
	}
	public function get_title() {
		return __( 'Tour report (block editor)', 'tourbook' );
	}
	public function get_icon() {
		return 'eicon-post-content';
	}
	public function get_style_depends() {
		return array( 'tourbook', 'wp-block-library' );
	}
	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Tour report', 'tourbook' ) ) );
		$this->add_control( 'note', array( 'type' => Controls_Manager::RAW_HTML, 'raw' => esc_html__( 'Shows what you write in the normal WordPress editor of this tour: text, headings, photos, galleries, quotes. Add photos inside the text only; place the tour photos with the Tour photos widget.', 'tourbook' ) ) );
		$this->switch_control( 'show_intro', __( 'Show the intro paragraph (class tb-intro)', 'tourbook' ) );
		$this->switch_control( 'wide', __( 'Wide images use 850 px (Gutenberg "wide" alignment)', 'tourbook' ), '' );
		$this->end_controls_section();

		$sel = '{{WRAPPER}} .tb-rep';
		$this->start_controls_section( 'style', array( 'label' => __( 'Text', 'tourbook' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_control( 'style_note', array( 'type' => Controls_Manager::RAW_HTML, 'raw' => esc_html__( 'Empty = built-in look: News Cycle, 18 px (15 px on phones), line height 1.6, paragraph spacing 20 px, the width of the column.', 'tourbook' ) ) );
		$this->add_group_control( \Elementor\Group_Control_Typography::get_type(), array( 'name' => 'text', 'label' => __( 'Typography', 'tourbook' ), 'selector' => $sel . ', ' . $sel . ' p, ' . $sel . ' li, ' . $sel . ' blockquote' ) );
		$this->add_control( 'text_color', array( 'label' => __( 'Text colour', 'tourbook' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( $sel => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'link_color', array( 'label' => __( 'Link colour', 'tourbook' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( $sel . ' a' => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'width_preset', array( 'label' => __( 'Text width', 'tourbook' ), 'type' => Controls_Manager::SELECT, 'default' => '', 'options' => array( '' => __( 'Width of the column (like the Text Editor)', 'tourbook' ), '640px' => __( '640 px (narrow)', 'tourbook' ), '850px' => __( '850 px (wide)', 'tourbook' ) ), 'selectors' => array( $sel => 'max-width: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'width', array( 'label' => __( 'Text width (custom)', 'tourbook' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 320, 'max' => 1000 ) ), 'selectors' => array( $sel => 'max-width: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_group_control( \Elementor\Group_Control_Typography::get_type(), array( 'name' => 'heading', 'label' => __( 'Headings', 'tourbook' ), 'selector' => $sel . ' h2, ' . $sel . ' h3, ' . $sel . ' h4' ) );
		$this->add_group_control( \Elementor\Group_Control_Typography::get_type(), array( 'name' => 'caption', 'label' => __( 'Image captions (built-in 14 px)', 'tourbook' ), 'selector' => $sel . ' figcaption' ) );
		$this->end_controls_section();

		$this->start_controls_section( 'spacing', array( 'label' => __( 'Spacing', 'tourbook' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_responsive_control( 'p_gap', array( 'label' => __( 'Space between paragraphs', 'tourbook' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 60 ) ), 'selectors' => array( $sel . ' p' => 'margin-bottom: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'media_gap', array( 'label' => __( 'Space above and below photos', 'tourbook' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 120 ) ), 'selectors' => array( $sel . ' figure, ' . $sel . ' .wp-block-gallery' => 'margin-top: {{SIZE}}{{UNIT}}; margin-bottom: {{SIZE}}{{UNIT}};' ) ) );
		$this->end_controls_section();
	}
	protected function render() {
		$t = $this->tour();
		if ( ! $t ) {
			return;
		}
		$s    = $this->get_settings_for_display();
		$GLOBALS['tourbook_report_widget'] = true; // Photos are placed with the Tour photos widget, not filled in here.
		$html                              = tourbook_report_html( $t['id'] );
		unset( $GLOBALS['tourbook_report_widget'] );
		if ( 'yes' !== $s['show_intro'] ) {
			$html = preg_replace( '#<p[^>]*class="[^"]*tb-intro[^"]*"[^>]*>.*?</p>#s', '', $html, 1 );
		}
		if ( '' === trim( wp_strip_all_tags( $html ) ) && false === strpos( $html, '<img' ) ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p class="tb-empty">' . esc_html__( 'The report is empty. Write it in the normal WordPress editor of this tour (Edit tour → Gutenberg), then reload the preview. If it was written before, restore it from the revisions of the tour.', 'tourbook' ) . '</p>';
			}
			return;
		}
		if ( \Elementor\Plugin::$instance->editor->is_edit_mode() && current_user_can( 'edit_post', $t['id'] ) ) {
			// This widget shows the text; it is written in the WordPress editor. Link there (visible in the Elementor preview only).
			echo '<p class="tb-rep-edit" style="text-align:center;font:600 13px/1.4 sans-serif;margin:0 0 12px"><a href="' . esc_url( admin_url( 'post.php?post=' . (int) $t['id'] . '&action=edit' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Edit this text in the WordPress editor (it is not typed here)', 'tourbook' ) . '</a></p>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '<div class="tb-rep' . ( 'yes' === $s['wide'] ? ' tb-rep-wide' : '' ) . '">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

class Tourbook_Widget_Pager extends Tourbook_Widget {
	public function get_name() {
		return 'tourbook-pager';
	}
	public function get_title() {
		return __( 'Older / newer tour', 'tourbook' );
	}
	public function get_icon() {
		return 'eicon-post-navigation';
	}
	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Older / newer tour', 'tourbook' ) ) );
		$this->add_control( 'note', array( 'type' => Controls_Manager::RAW_HTML, 'raw' => esc_html__( 'Links to the previous and next published tour by date, related tours (same summit, same region, other races) and a link back to the tour book. Defaults for all tours: Tour book → Settings → Tour pages.', 'tourbook' ) ) );
		$this->switch_control( 'related', __( 'Related tours (only when there are some)', 'tourbook' ) );
		$this->switch_control( 'back', __( 'Back to tour book link', 'tourbook' ) );
		$this->add_control( 'back_text', array( 'label' => __( 'Link text (empty = from Settings)', 'tourbook' ), 'type' => Controls_Manager::TEXT, 'default' => '', 'condition' => array( 'back' => 'yes' ) ) );
		$this->add_control( 'back_url', array( 'label' => __( 'Link (empty = from Settings)', 'tourbook' ), 'type' => Controls_Manager::URL, 'default' => array( 'url' => '' ), 'condition' => array( 'back' => 'yes' ) ) );
		$this->end_controls_section();
	}
	protected function render() {
		$t = $this->tour();
		if ( $t ) {
			$s = $this->get_settings_for_display();
			echo tourbook_pager( $t ); // phpcs:ignore WordPress.Security.EscapeOutput
			echo 'yes' === ( $s['related'] ?? 'yes' ) ? tourbook_related_html( $t ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput
			if ( 'yes' === ( $s['back'] ?? 'yes' ) ) {
				echo tourbook_back_link( (string) ( $s['back_text'] ?? '' ), (string) ( $s['back_url']['url'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
		}
	}
}

/** Lists for overview pages: tour cards, totals, peak register, highlights. */
class Tourbook_Widget_Lists extends Tourbook_Widget {
	public function get_name() {
		return 'tourbook-lists';
	}
	public function get_title() {
		return __( 'Tour book list', 'tourbook' );
	}
	public function get_icon() {
		return 'eicon-gallery-grid';
	}
	public function get_script_depends() {
		return array( 'tourbook' );
	}
	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Tour book list', 'tourbook' ) ) );
		$this->add_control(
			'kind',
			array(
				'label'   => __( 'Show', 'tourbook' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'tours',
				'options' => array(
					'tours'      => __( 'Tour cards', 'tourbook' ),
					'stats'      => __( 'Totals', 'tourbook' ),
					'peaks'      => __( 'Peak register', 'tourbook' ),
					'highlights' => __( 'Season highlights', 'tourbook' ),
				),
			)
		);
		$acts = array( '' => __( 'All', 'tourbook' ) ) + tourbook_activities();
		$this->add_control(
			'activity',
			array(
				'label'     => __( 'Activity', 'tourbook' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '',
				'options'   => $acts,
				'condition' => array( 'kind' => 'tours' ),
			)
		);
		$this->add_control(
			'year',
			array(
				'label'       => __( 'Year', 'tourbook' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => __( 'all, current or 2026', 'tourbook' ),
				'condition'   => array( 'kind' => array( 'tours', 'stats', 'highlights' ) ),
			)
		);
		$this->add_control(
			'limit',
			array(
				'label'     => __( 'Number of tours (0 = all)', 'tourbook' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 0,
				'condition' => array( 'kind' => 'tours' ),
			)
		);
		$this->add_control(
			'filters',
			array(
				'label'        => __( 'Filter buttons', 'tourbook' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'kind' => 'tours' ),
			)
		);
		$this->end_controls_section();
	}
	protected function render() {
		$s = $this->get_settings_for_display();
		switch ( $s['kind'] ) {
			case 'stats':
				echo tourbook_sc_stats( array( 'year' => $s['year'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput
				break;
			case 'peaks':
				echo tourbook_sc_peaks(); // phpcs:ignore WordPress.Security.EscapeOutput
				break;
			case 'highlights':
				echo tourbook_sc_highlights( array( 'year' => $s['year'] ? $s['year'] : 'current' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
				break;
			default:
				echo tourbook_sc_tours( // phpcs:ignore WordPress.Security.EscapeOutput
					array(
						'activity' => $s['activity'],
						'year'     => $s['year'],
						'limit'    => (int) $s['limit'] > 0 ? (int) $s['limit'] : -1,
						'filters'  => 'yes' === $s['filters'] ? 'yes' : 'no',
					)
				);
		}
	}
}

class Tourbook_Widget_Map extends Tourbook_Widget {
	public function get_name() {
		return 'tourbook-map';
	}
	public function get_title() {
		return __( 'Tour index map', 'tourbook' );
	}
	public function get_icon() {
		return 'eicon-map-pin';
	}
	public function get_script_depends() {
		return array( 'tourbook-leaflet', 'tourbook' );
	}
	public function get_style_depends() {
		return array( 'tourbook-leaflet', 'tourbook' );
	}
	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Tour index map', 'tourbook' ) ) );
		$this->add_control(
			'activity',
			array(
				'label'   => __( 'Activity', 'tourbook' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => array( '' => __( 'All', 'tourbook' ) ) + tourbook_activities(),
			)
		);
		$this->add_control(
			'year',
			array(
				'label'       => __( 'Year', 'tourbook' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => __( 'all, current or 2026', 'tourbook' ),
			)
		);
		$this->add_control(
			'height',
			array(
				'label'   => __( 'Height (px)', 'tourbook' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 460,
				'min'     => 200,
				'max'     => 1200,
			)
		);
		$this->end_controls_section();
	}
	protected function render() {
		$s = $this->get_settings_for_display();
		echo tourbook_sc_map( array( 'activity' => $s['activity'], 'year' => $s['year'], 'height' => $s['height'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

class Tourbook_Widget_Booktitle extends Tourbook_Widget {
	public function get_name() {
		return 'tourbook-book-title';
	}
	public function get_title() {
		return __( 'Tour book title', 'tourbook' );
	}
	public function get_icon() {
		return 'eicon-t-letter';
	}
	public function get_script_depends() {
		return array( 'tourbook' );
	}
	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Tour book title', 'tourbook' ) ) );
		$this->add_control( 'title', array( 'label' => __( 'Title (bold)', 'tourbook' ), 'type' => Controls_Manager::TEXT, 'default' => 'tour book' ) );
		$this->add_control( 'rest', array( 'label' => __( 'Second line (light)', 'tourbook' ), 'type' => Controls_Manager::TEXT, 'default' => 'ski tours & trail runs' ) );
		$this->add_control(
			'season',
			array(
				'label'   => __( 'Colour', 'tourbook' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'winter',
				'options' => array(
					'winter' => __( 'Blue (winter)', 'tourbook' ),
					'summer' => __( 'Rust (summer)', 'tourbook' ),
				),
			)
		);
		$this->switch_control( 'totals', __( 'Totals line (tours, vertical, summits, highest)', 'tourbook' ) );
		$this->add_control(
			'year',
			array(
				'label'       => __( 'Totals for year', 'tourbook' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => __( 'all, current or 2026', 'tourbook' ),
				'condition'   => array( 'totals' => 'yes' ),
			)
		);
		$this->end_controls_section();
	}
	protected function render() {
		$s = $this->get_settings_for_display();
		tourbook_enqueue();
		echo tourbook_book_title_html( (string) $s['title'], (string) $s['rest'], 'summer' !== $s['season'], 'yes' === $s['totals'], (string) $s['year'] ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

/** Season in numbers: tours, vertical, summits, highest point for a timeframe you choose. */
class Tourbook_Widget_Season extends Tourbook_Widget {
	public function get_name() {
		return 'tourbook-season';
	}
	public function get_title() {
		return __( 'Season in numbers', 'tourbook' );
	}
	public function get_icon() {
		return 'eicon-counter';
	}
	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Season in numbers', 'tourbook' ) ) );
		$this->add_control(
			'mode',
			array(
				'label'   => __( 'Timeframe', 'tourbook' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'winter',
				'options' => array(
					'winter' => __( 'This winter (1 Nov – 31 May, switches by itself)', 'tourbook' ),
					'summer' => __( 'This summer (1 Jun – 31 Oct)', 'tourbook' ),
					'year'   => __( 'One calendar year', 'tourbook' ),
					'range'  => __( 'Own dates', 'tourbook' ),
					'all'    => __( 'All tours', 'tourbook' ),
				),
			)
		);
		$this->add_control( 'year', array( 'label' => __( 'Year', 'tourbook' ), 'type' => Controls_Manager::TEXT, 'default' => '', 'placeholder' => '2026', 'condition' => array( 'mode' => 'year' ) ) );
		$this->add_control( 'from', array( 'label' => __( 'From', 'tourbook' ), 'type' => Controls_Manager::DATE_TIME, 'default' => '', 'picker_options' => array( 'enableTime' => false ), 'condition' => array( 'mode' => 'range' ) ) );
		$this->add_control( 'to', array( 'label' => __( 'To', 'tourbook' ), 'type' => Controls_Manager::DATE_TIME, 'default' => '', 'picker_options' => array( 'enableTime' => false ), 'condition' => array( 'mode' => 'range' ) ) );
		$this->add_control( 'label', array( 'label' => __( 'Heading (empty = automatic, e.g. winter 25/26)', 'tourbook' ), 'type' => Controls_Manager::TEXT, 'default' => '' ) );
		$this->add_control( 'activity', array( 'label' => __( 'Activity', 'tourbook' ), 'type' => Controls_Manager::SELECT, 'default' => '', 'options' => array( '' => __( 'All', 'tourbook' ) ) + tourbook_activities() ) );
		$this->add_control(
			'season',
			array(
				'label'   => __( 'Colour', 'tourbook' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => array(
					''       => __( 'Automatic', 'tourbook' ),
					'winter' => __( 'Blue (winter)', 'tourbook' ),
					'summer' => __( 'Rust (summer)', 'tourbook' ),
				),
			)
		);
		$this->end_controls_section();
		$this->start_controls_section( 'whole_sec', array( 'label' => __( 'Whole season line', 'tourbook' ) ) );
		$this->add_control(
			'whole',
			array(
				'label'   => __( 'Lines under the numbers', 'tourbook' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'nolio',
				'options' => array(
					'nolio'  => __( 'Whole season from Nolio (every session)', 'tourbook' ),
					'manual' => __( 'One line typed in by hand', 'tourbook' ),
					'none'   => __( 'None', 'tourbook' ),
				),
			)
		);
		$this->switch_control( 'nolio_ski', __( 'Ski mountaineering line', 'tourbook' ) );
		$this->add_control( 'ski_label', array( 'label' => __( 'Label', 'tourbook' ), 'type' => Controls_Manager::TEXT, 'default' => 'ski mountaineering', 'condition' => array( 'whole' => 'nolio', 'nolio_ski' => 'yes' ) ) );
		$this->switch_control( 'nolio_run', __( 'Trail running line', 'tourbook' ) );
		$this->add_control( 'run_label', array( 'label' => __( 'Label', 'tourbook' ), 'type' => Controls_Manager::TEXT, 'default' => 'trail running', 'condition' => array( 'whole' => 'nolio', 'nolio_run' => 'yes' ) ) );
		$this->add_control( 'whole_label', array( 'label' => __( 'Label', 'tourbook' ), 'type' => Controls_Manager::TEXT, 'default' => 'whole season', 'condition' => array( 'whole' => 'manual' ) ) );
		$this->add_control( 'whole_days', array( 'label' => __( 'Days', 'tourbook' ), 'type' => Controls_Manager::NUMBER, 'default' => '', 'min' => 0, 'condition' => array( 'whole' => 'manual' ) ) );
		$this->add_control( 'whole_vert', array( 'label' => __( 'Vertical metres', 'tourbook' ), 'type' => Controls_Manager::NUMBER, 'default' => '', 'min' => 0, 'condition' => array( 'whole' => 'manual' ) ) );
		$this->add_control( 'whole_text', array( 'label' => __( 'Extra text (optional)', 'tourbook' ), 'type' => Controls_Manager::TEXT, 'default' => '', 'condition' => array( 'whole' => 'manual' ) ) );
		$this->switch_control( 'note', __( 'Small explanation under it', 'tourbook' ) );
		$this->end_controls_section();
		$this->start_controls_section( 'type_sec', array( 'label' => __( 'Text sizes', 'tourbook' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$sizes = array(
			'fs_num'   => array( __( 'Numbers', 'tourbook' ), 30, '--tb-s-num', 16, 60 ),
			'fs_lab'   => array( __( 'Labels under the numbers', 'tourbook' ), 11, '--tb-s-lab', 8, 18 ),
			'fs_sub'   => array( __( 'Small line under a label', 'tourbook' ), 11, '--tb-s-sub', 8, 18 ),
			'fs_head'  => array( __( 'Heading line (winter 25/26)', 'tourbook' ), 11, '--tb-s-head', 8, 18 ),
			'fs_whole' => array( __( 'Nolio lines', 'tourbook' ), 11, '--tb-s-whole', 8, 18 ),
		);
		foreach ( $sizes as $id => $c ) {
			$this->add_responsive_control(
				$id,
				array(
					'label'      => $c[0],
					'type'       => Controls_Manager::SLIDER,
					'size_units' => array( 'px' ),
					'range'      => array( 'px' => array( 'min' => $c[3], 'max' => $c[4], 'step' => 0.5 ) ),
					'default'    => array( 'unit' => 'px', 'size' => $c[1] ),
					'selectors'  => array( '{{WRAPPER}} .tb-season' => $c[2] . ': {{SIZE}}{{UNIT}};' ),
				)
			);
		}
		$this->end_controls_section();
	}
	protected function render() {
		$s = $this->get_settings_for_display();
		tourbook_enqueue();
		$a              = array_intersect_key( $s, array_flip( array( 'mode', 'year', 'from', 'to', 'label', 'activity', 'season', 'whole', 'ski_label', 'run_label', 'whole_label', 'whole_days', 'whole_vert', 'whole_text' ) ) );
		$a              = array_map( 'strval', $a );
		$a['nolio_ski'] = 'yes' === $s['nolio_ski'];
		$a['nolio_run'] = 'yes' === $s['nolio_run'];
		$a['note']  = 'yes' === $s['note'];
		echo tourbook_season_html( $a ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

/** Featured tour: one big card at the top, the latest tour unless you pick one. */
class Tourbook_Widget_Featured extends Tourbook_Widget {
	public function get_name() {
		return 'tourbook-featured';
	}
	public function get_title() {
		return __( 'Featured tour', 'tourbook' );
	}
	public function get_icon() {
		return 'eicon-featured-image';
	}
	protected function register_controls() {
		$tours = array( '' => __( 'Latest tour (changes by itself)', 'tourbook' ) );
		foreach ( tourbook_tours( array( 'limit' => 200 ) ) as $t ) {
			$tours[ (string) $t['id'] ] = $t['title'] . ' (' . tourbook_date_ts( strtotime( $t['date'] . ' 12:00' ) ) . ')';
		}
		$this->start_controls_section( 'content', array( 'label' => __( 'Featured tour', 'tourbook' ) ) );
		$this->add_control( 'tour', array( 'label' => __( 'Tour', 'tourbook' ), 'type' => Controls_Manager::SELECT, 'default' => '', 'options' => $tours ) );
		$this->add_control( 'activity', array( 'label' => __( 'Latest of', 'tourbook' ), 'type' => Controls_Manager::SELECT, 'default' => '', 'options' => array( '' => __( 'All', 'tourbook' ) ) + tourbook_activities(), 'condition' => array( 'tour' => '' ) ) );
		$this->add_control( 'label', array( 'label' => __( 'Small line above the title (empty = latest tour / featured tour)', 'tourbook' ), 'type' => Controls_Manager::TEXT, 'default' => '' ) );
		$this->switch_control( 'intro', __( 'Intro text of the tour', 'tourbook' ) );
		$this->switch_control( 'strip', __( 'Legend line (type, date, summit, plan)', 'tourbook' ) );
		$this->add_control( 'size', array( 'label' => __( 'Title size', 'tourbook' ), 'type' => Controls_Manager::SELECT, 'default' => 'large', 'options' => array( 'large' => __( 'Large', 'tourbook' ), 'small' => __( 'Small (like the tour cards)', 'tourbook' ) ) ) );
		$this->add_control( 'more_url', array( 'label' => __( 'Link under the card (e.g. to the tour book page, empty = none)', 'tourbook' ), 'type' => Controls_Manager::URL, 'default' => array( 'url' => '' ), 'options' => false ) );
		$this->add_control( 'more_label', array( 'label' => __( 'Link text', 'tourbook' ), 'type' => Controls_Manager::TEXT, 'default' => 'open the tour book' ) );
		$this->end_controls_section();
	}
	protected function render() {
		$s = $this->get_settings_for_display();
		tourbook_enqueue();
		$more = isset( $s['more_url']['url'] ) ? (string) $s['more_url']['url'] : '';
		echo tourbook_feature_html( (int) $s['tour'], (string) $s['activity'], (string) $s['label'], 'yes' === $s['intro'], $more, isset( $s['more_label'] ) ? (string) $s['more_label'] : '', 'yes' === $s['strip'], (string) $s['size'] ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

/** Summit register: searchable list of summits. */
class Tourbook_Widget_Register extends Tourbook_Widget {
	public function get_name() {
		return 'tourbook-register';
	}
	public function get_title() {
		return __( 'Summit register', 'tourbook' );
	}
	public function get_icon() {
		return 'eicon-bullet-list';
	}
	public function get_script_depends() {
		return array( 'tourbook' );
	}
	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Summit register', 'tourbook' ) ) );
		$this->add_control( 'title', array( 'label' => __( 'Heading', 'tourbook' ), 'type' => Controls_Manager::TEXT, 'default' => 'summit register' ) );
		$this->add_control( 'limit', array( 'label' => __( 'Summits shown before "show all" (0 = all)', 'tourbook' ), 'type' => Controls_Manager::NUMBER, 'default' => 6, 'min' => 0 ) );
		$this->switch_control( 'search', __( 'Search field', 'tourbook' ) );
		$this->end_controls_section();
	}
	protected function render() {
		$s = $this->get_settings_for_display();
		tourbook_enqueue();
		echo tourbook_register_html( (int) $s['limit'], 'yes' === $s['search'], (string) $s['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

/** Homepage teaser: one quiet block that leads to the tour book. */
class Tourbook_Widget_Teaser extends Tourbook_Widget {
	public function get_name() {
		return 'tourbook-teaser';
	}
	public function get_title() {
		return __( 'Tour book teaser', 'tourbook' );
	}
	public function get_icon() {
		return 'eicon-call-to-action';
	}
	protected function register_controls() {
		$tours = array( '' => __( 'Latest tour (changes by itself)', 'tourbook' ) );
		foreach ( tourbook_tours( array( 'limit' => 200 ) ) as $t ) {
			$tours[ (string) $t['id'] ] = $t['title'] . ' (' . tourbook_date_ts( strtotime( $t['date'] . ' 12:00' ) ) . ')';
		}
		$this->start_controls_section( 'content', array( 'label' => __( 'Tour book teaser', 'tourbook' ) ) );
		$this->add_control( 'heading', array( 'label' => __( 'Heading', 'tourbook' ), 'type' => Controls_Manager::TEXT, 'default' => 'tour book' ) );
		$this->add_control( 'text', array( 'label' => __( 'Text under the tour title (empty = none)', 'tourbook' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 2, 'default' => 'days in the mountains, documented.' ) );
		$this->add_control( 'tour', array( 'label' => __( 'Tour', 'tourbook' ), 'type' => Controls_Manager::SELECT, 'default' => '', 'options' => $tours ) );
		$this->add_control( 'activity', array( 'label' => __( 'Latest of', 'tourbook' ), 'type' => Controls_Manager::SELECT, 'default' => '', 'options' => array( '' => __( 'All', 'tourbook' ) ) + tourbook_activities(), 'condition' => array( 'tour' => '' ) ) );
		$this->add_control( 'label', array( 'label' => __( 'Small line above the title (empty = latest tour)', 'tourbook' ), 'type' => Controls_Manager::TEXT, 'default' => '' ) );
		$this->switch_control( 'photo', __( 'Photo', 'tourbook' ) );
		$this->add_control( 'url', array( 'label' => __( 'Link', 'tourbook' ), 'type' => Controls_Manager::URL, 'default' => array( 'url' => '' ), 'placeholder' => home_url( '/tour-book/' ), 'options' => false ) );
		$this->add_control( 'link_text', array( 'label' => __( 'Link text', 'tourbook' ), 'type' => Controls_Manager::TEXT, 'default' => 'open the tour book' ) );
		$this->end_controls_section();

		// Layout: photo shape and every space, per device (desktop / tablet / phone).
		$this->start_controls_section( 'layout', array( 'label' => __( 'Photo and spacing', 'tourbook' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_responsive_control(
			'ratio',
			array(
				'label'     => __( 'Photo shape', 'tourbook' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '4 / 3',
				'options'   => array(
					'4 / 3'  => '4:3',
					'3 / 2'  => '3:2',
					'1 / 1'  => '1:1',
					'4 / 5'  => __( '4:5 (upright)', 'tourbook' ),
					'16 / 9' => '16:9',
				),
				'selectors' => array( '{{WRAPPER}} .tb-teaser' => '--tb-ratio: {{VALUE}};' ),
			)
		);
		$spaces = array(
			'sp_top'   => array( __( 'Space above the heading', 'tourbook' ), 56, '--tb-top' ),
			'sp_head'  => array( __( 'Space below the heading', 'tourbook' ), 18, '--tb-hgap' ),
			'sp_photo' => array( __( 'Space below the photo', 'tourbook' ), 12, '--tb-phgap' ),
			'sp_kick'  => array( __( 'Space below "latest tour"', 'tourbook' ), 6, '--tb-kgap' ),
			'sp_title' => array( __( 'Space below the title', 'tourbook' ), 8, '--tb-tgap' ),
			'sp_link'  => array( __( 'Space above the link', 'tourbook' ), 18, '--tb-lgap' ),
			'sp_end'   => array( __( 'Space below the link', 'tourbook' ), 0, '--tb-end' ),
		);
		foreach ( $spaces as $id => $c ) {
			$this->add_responsive_control(
				$id,
				array(
					'label'      => $c[0],
					'type'       => Controls_Manager::SLIDER,
					'size_units' => array( 'px' ),
					'range'      => array( 'px' => array( 'min' => 0, 'max' => 160 ) ),
					'default'    => array( 'unit' => 'px', 'size' => $c[1] ),
					'selectors'  => array( '{{WRAPPER}} .tb-teaser' => $c[2] . ': {{SIZE}}{{UNIT}};' ),
				)
			);
		}
		$this->end_controls_section();
	}
	protected function render() {
		$s = $this->get_settings_for_display();
		tourbook_enqueue();
		$url = isset( $s['url']['url'] ) && '' !== $s['url']['url'] ? (string) $s['url']['url'] : tourbook_overview_url();
		echo tourbook_teaser_html( // phpcs:ignore WordPress.Security.EscapeOutput
			array(
				'heading'   => (string) $s['heading'],
				'text'      => (string) $s['text'],
				'tour'      => (int) $s['tour'],
				'activity'  => (string) $s['activity'],
				'label'     => (string) $s['label'],
				'url'       => $url,
				'link_text' => (string) $s['link_text'],
				'photo'     => 'yes' === $s['photo'],
				'inline'    => false,
			)
		);
	}
}
