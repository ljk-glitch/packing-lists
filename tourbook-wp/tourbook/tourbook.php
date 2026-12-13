<?php
/**
 * Plugin Name:       Tour Book
 * Description:       A public tour book for ski tours, trail runs and fastpacking trips: tour posts with stats, GPX map and elevation profile, a peak register, season highlights, and an importer for Tour Debrief exports (public fields only).
 * Version:           1.3.78
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Loris J. Kaufmann
 * License:           GPL-2.0-or-later
 * Text Domain:       tourbook
 */

defined( 'ABSPATH' ) || exit;

define( 'TOURBOOK_VERSION', '1.3.78' );
define( 'TOURBOOK_FILE', __FILE__ );
define( 'TOURBOOK_DIR', plugin_dir_path( __FILE__ ) );
define( 'TOURBOOK_URL', plugin_dir_url( __FILE__ ) );

require_once TOURBOOK_DIR . 'includes/data.php';
require_once TOURBOOK_DIR . 'includes/privacy.php';
require_once TOURBOOK_DIR . 'includes/post-types.php';
require_once TOURBOOK_DIR . 'includes/gpx.php';
require_once TOURBOOK_DIR . 'includes/photos.php';
require_once TOURBOOK_DIR . 'includes/media.php';
require_once TOURBOOK_DIR . 'includes/admin.php';
require_once TOURBOOK_DIR . 'includes/layout.php';
require_once TOURBOOK_DIR . 'includes/render.php';
require_once TOURBOOK_DIR . 'includes/typography.php';
require_once TOURBOOK_DIR . 'includes/clean-page.php';
require_once TOURBOOK_DIR . 'includes/seo.php';
require_once TOURBOOK_DIR . 'includes/share.php';
require_once TOURBOOK_DIR . 'includes/shortcodes.php';
require_once TOURBOOK_DIR . 'includes/import.php';
require_once TOURBOOK_DIR . 'includes/auto.php';
require_once TOURBOOK_DIR . 'includes/photo-inbox.php';
require_once TOURBOOK_DIR . 'includes/nolio.php';
require_once TOURBOOK_DIR . 'includes/elementor.php';

register_activation_hook(
	__FILE__,
	function () {
		tourbook_register_types();
		flush_rewrite_rules();
	}
);
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
