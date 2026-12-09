<?php
/**
 * Share previews: Open Graph and Twitter tags for tour pages (title, short description, featured photo),
 * so a tour link shows a proper card in WhatsApp, Instagram, Signal, iMessage and co.
 * Skipped when an SEO plugin already prints these tags, so they are never doubled.
 */

defined( 'ABSPATH' ) || exit;

/** True when another plugin already writes Open Graph tags. */
function tourbook_other_og() {
	$other = defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'SEOPRESS_VERSION' )
		|| defined( 'AIOSEO_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' ) || class_exists( 'Jetpack_OG' )
		|| ( class_exists( 'Jetpack' ) && method_exists( 'Jetpack', 'is_module_active' ) && Jetpack::is_module_active( 'publicize' ) );
	return (bool) apply_filters( 'tourbook_other_og', $other );
}

/** The tour's intro line: the Elementor text with the tb-intro class, else the intro paragraph block, else the excerpt. */
function tourbook_intro_text( $post_id ) {
	$text = '';
	$data = json_decode( (string) get_post_meta( $post_id, '_elementor_data', true ), true );
	if ( is_array( $data ) ) {
		$find = function ( $els ) use ( &$find ) {
			foreach ( (array) $els as $e ) {
				if ( isset( $e['widgetType'], $e['settings']['editor'] ) && 'text-editor' === $e['widgetType'] && false !== strpos( (string) ( $e['settings']['_css_classes'] ?? '' ), 'tb-intro' ) ) {
					return (string) $e['settings']['editor'];
				}
				if ( ! empty( $e['elements'] ) ) {
					$r = $find( $e['elements'] );
					if ( '' !== $r ) {
						return $r;
					}
				}
			}
			return '';
		};
		$text = $find( $data );
	}
	if ( '' === $text && preg_match( '#<p[^>]*class="[^"]*tb-intro[^"]*"[^>]*>(.*?)</p>#s', (string) get_post_field( 'post_content', $post_id ), $m ) ) {
		$text = $m[1];
	}
	if ( '' === $text ) {
		$text = (string) get_post_field( 'post_excerpt', $post_id );
	}
	$text = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ) ) ) );
	if ( false !== stripos( $text, 'replace this text' ) ) {
		$text = ''; // Still the template's placeholder.
	}
	return $text;
}

/** One-line summary from the facts: "Ski tour · 5 December 2026 · Pizzo Lucendro · 1,450 m up". */
function tourbook_share_facts( $t ) {
	$bits = array( tourbook_label( $t ), tourbook_date( $t['date'] ) );
	if ( $t['peaks'] ) {
		$bits[] = implode( ', ', wp_list_pluck( $t['peaks'], 'name' ) );
	}
	if ( $t['vert'] ) {
		/* translators: %s: metres of climbing */
		$bits[] = sprintf( __( '%s m up', 'tourbook' ), tourbook_num( $t['vert'] ) );
	}
	return implode( ' · ', array_filter( $bits ) );
}

add_action(
	'wp_head',
	function () {
		if ( ! is_singular( 'tour' ) || tourbook_other_og() || post_password_required( get_queried_object_id() ) ) {
			return;
		}
		$t     = tourbook_tour( get_queried_object_id() );
		$intro = tourbook_intro_text( $t['id'] );
		$facts = tourbook_share_facts( $t );
		$desc  = $intro ? wp_html_excerpt( $intro, 180, '…' ) : $facts;
		$tags  = array(
			'og:type'        => 'article',
			'og:site_name'   => get_bloginfo( 'name' ),
			'og:title'       => $t['title'],
			'og:description' => $desc,
			'og:url'         => $t['url'],
			'twitter:card'   => 'summary',
			'twitter:title'  => $t['title'],
			'twitter:description' => $desc,
		);
		$img = has_post_thumbnail( $t['id'] ) && tourbook_image_safe( get_post_thumbnail_id( $t['id'] ), $t['id'] ) ? wp_get_attachment_image_src( get_post_thumbnail_id( $t['id'] ), 'large' ) : false;
		if ( $img ) {
			$tags['og:image']        = $img[0];
			$tags['og:image:width']  = $img[1];
			$tags['og:image:height'] = $img[2];
			$tags['og:image:alt']    = $t['title'];
			$tags['twitter:card']    = 'summary_large_image';
			$tags['twitter:image']   = $img[0];
		}
		echo "\n<!-- Tour book share preview -->\n";
		echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
		foreach ( $tags as $k => $v ) {
			$attr = 0 === strpos( $k, 'og:' ) ? 'property' : 'name';
			echo '<meta ' . $attr . '="' . esc_attr( $k ) . '" content="' . esc_attr( (string) $v ) . '">' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	},
	5
);
