<?php
/**
 * Deleting the plugin removes its settings and the stored GitHub token. Tours, photos and peaks stay.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

foreach ( array( 'tourbook_auto', 'tourbook_auto_last', 'tourbook_auto_etag', 'tourbook_seen', 'tourbook_import_lock', 'tourbook_trim_m', 'tourbook_el_template', 'tourbook_editor', 'tourbook_nolio', 'tourbook_nolio_cache', 'tourbook_nolio_last', 'tourbook_nolio_lock' ) as $opt ) {
	delete_option( $opt );
}
wp_unschedule_hook( 'tourbook_auto_import' );
wp_unschedule_hook( 'tourbook_resync_track' );
wp_unschedule_hook( 'tourbook_nolio_daily' );
wp_unschedule_hook( 'tourbook_auto_import_more' );
wp_unschedule_hook( 'tourbook_check_images' );
wp_unschedule_hook( 'tourbook_nolio_refresh' );
global $wpdb;
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_tourbook\\_%' OR option_name LIKE '\\_transient\\_timeout\\_tourbook\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
