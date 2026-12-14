<?php
/**
 * Page of a NEW tour that is not built with Elementor: logo, then the tour (head, report, route, facts). No theme
 * header, menu, title or date. The theme's footer (Impressum, Datenschutz) is kept.
 */

defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class( 'tb-clean tb-clean-own' ); ?>>
<?php wp_body_open(); ?>
<?php echo tourbook_logo_html(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
<main class="tb-clean-main">
<?php
while ( have_posts() ) {
	the_post();
	the_content(); // The plugin wraps it with stats on top and route, facts and links below.
}
?>
</main>
<?php
// The global footer: an Elementor Pro footer if there is one; otherwise the theme's own footer, which prints wp_footer() and closes the page.
if ( function_exists( 'elementor_theme_do_location' ) && elementor_theme_do_location( 'footer' ) ) {
	wp_footer();
	echo "</body>\n</html>";
} else {
	get_footer();
}
