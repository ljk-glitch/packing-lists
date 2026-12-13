<?php
/**
 * Shared typography for the tour editor: the same tokens and sizes as the front end (assets/tourbook-tokens.css),
 * the six font size presets XS..XXL in the block editor, and the narrative look inside the editor. Only for tours.
 */

defined( 'ABSPATH' ) || exit;

/** The shared presets: slug => array( label, size shown in the picker ). The real sizes are the tokens (L is 15 px on phones). */
function tourbook_font_size_presets() {
	return array(
		array( 'name' => 'XS', 'slug' => 'xs', 'size' => '11px' ),
		array( 'name' => 'S', 'slug' => 's', 'size' => '14px' ),
		array( 'name' => 'M', 'slug' => 'm', 'size' => '16px' ),
		array( 'name' => 'L', 'slug' => 'l', 'size' => '18px' ),
		array( 'name' => 'XL', 'slug' => 'xl', 'size' => '24px' ),
		array( 'name' => 'XXL', 'slug' => 'xxl', 'size' => '32px' ),
	);
}

/** The tokens file with font URLs made absolute (the editor loads it as inline CSS). */
function tourbook_tokens_css_inline() {
	$css = (string) @file_get_contents( TOURBOOK_DIR . 'assets/tourbook-tokens.css' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	return str_replace( 'url(fonts/', 'url(' . TOURBOOK_URL . 'assets/fonts/', $css );
}

add_filter(
	'block_editor_settings_all',
	function ( $settings, $context ) {
		if ( ! $context || empty( $context->post ) || 'tour' !== $context->post->post_type || ! tourbook_editor_extras() ) {
			return $settings;
		}
		$css = tourbook_tokens_css_inline() . (string) @file_get_contents( TOURBOOK_DIR . 'assets/tourbook-editor.css' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( '' !== $css ) {
			$settings['styles']   = isset( $settings['styles'] ) && is_array( $settings['styles'] ) ? $settings['styles'] : array();
			$settings['styles'][] = array( 'css' => $css );
		}
		$presets                = tourbook_font_size_presets();
		$settings['fontSizes']  = $presets;
		$feat                   = isset( $settings['__experimentalFeatures'] ) && is_array( $settings['__experimentalFeatures'] ) ? $settings['__experimentalFeatures'] : array();
		$feat['typography']     = isset( $feat['typography'] ) && is_array( $feat['typography'] ) ? $feat['typography'] : array();
		$feat['typography']['defaultFontSizes'] = false; // Hide WordPress's own sizes: the shared scale is the choice.
		$feat['typography']['fontSizes']        = array( 'theme' => $presets );
		$settings['__experimentalFeatures']     = $feat;
		return $settings;
	},
	PHP_INT_MAX - 1,
	2
);
