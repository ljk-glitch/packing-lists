<?php
/**
 * Share preview helpers (the tags are printed by seo.php, so title, description and share cards always match).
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

/* The tags themselves are printed by includes/seo.php (one description, one set of share tags, JSON-LD). */
