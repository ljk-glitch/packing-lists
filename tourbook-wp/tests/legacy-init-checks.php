<?php
// Two separate WP boots for each state, disposable local installation only.
$_SERVER['HTTP_HOST'] = 'localhost:8080';
require '/tmp/wp/wp-load.php';
if ( 'cli' !== PHP_SAPI || 'local' !== wp_get_environment_type() ) {
	exit( 2 );
}
wp_set_current_user( 1 );
$flag = 'tourbook_copied_pages_fixed_2';
if ( 'setup' === $argv[1] ) {
	$classic = wp_insert_post( array( 'post_type' => 'tour', 'post_title' => 'Legacy', 'post_content' => '<p>Preserve original prose</p>' ) );
	update_post_meta( $classic, '_elementor_edit_mode', 'builder' );
	update_post_meta( $classic, '_elementor_data', '[]' );
	$revision = _wp_put_post_revision( $classic );
	$blocks = wp_insert_post( array( 'post_type' => 'tour', 'post_title' => 'Blocks', 'post_content' => '<!-- wp:paragraph --><p class="elementor-widget-note">Preserve blocks</p><!-- /wp:paragraph -->' ) );
	$expected = array();
	foreach ( array( $classic, $revision, $blocks ) as $id ) {
		if ( ! $id || is_wp_error( $id ) ) exit( 2 );
		$expected[ $id ] = get_post_field( 'post_content', $id, 'raw' );
	}
	update_option( 'audit_legacy_content', $expected );
	if ( 'on' === $argv[2] ) update_option( $flag, 1 );
	else delete_option( $flag );
	exit;
}
$expected = get_option( 'audit_legacy_content' );
if ( ! is_array( $expected ) || 3 !== count( $expected ) ) exit( 2 );
foreach ( $expected as $id => $content ) {
	if ( ! $content || get_post_field( 'post_content', $id, 'raw' ) !== $content ) {
		echo "FAIL A08 changed content or revision\n";
		exit( 1 );
	}
}
if ( (bool) get_option( $flag ) !== ( 'on' === $argv[2] ) ) exit( 1 );
echo "PASS A08 classic, revision and custom block retained with flag " . $argv[2] . "\n";

