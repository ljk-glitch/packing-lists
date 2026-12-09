<?php
/**
 * Deleting the plugin removes its settings and the stored GitHub token. Tours, photos and peaks stay.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

foreach ( array( 'tourbook_auto', 'tourbook_auto_last', 'tourbook_auto_etag', 'tourbook_seen', 'tourbook_import_lock', 'tourbook_trim_m', 'tourbook_el_template', 'tourbook_editor', 'tourbook_nolio', 'tourbook_nolio_cache', 'tourbook_nolio_last' ) as $opt ) {
	delete_option( $opt );
}
wp_clear_scheduled_hook( 'tourbook_auto_import' );
wp_clear_scheduled_hook( 'tourbook_resync_track' );
wp_clear_scheduled_hook( 'tourbook_nolio_daily' );
wp_clear_scheduled_hook( 'tourbook_nolio_refresh' );
global $wpdb;
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_tourbook\\_%' OR option_name LIKE '\\_transient\\_timeout\\_tourbook\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
