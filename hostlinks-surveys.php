<?php
/**
 * Plugin Name: Hostlinks Surveys
 * Plugin URI:  https://digitalsolution.com
 * Description: Create a Feedback survey page for a past class and email the link to active registrants.
 * Version:     1.0.5
 * Author:      Digital Solution
 * Author URI:  https://digitalsolution.com
 * License:     GPL2
 * Requires PHP: 8.0
 * Requires Plugins: hostlinks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'HLS_VERSION', '1.0.5' );
define( 'HLS_DB_VERSION', '1.0.0' );
define( 'HLS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'HLS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'HLS_PLUGIN_FILE', __FILE__ );

require_once HLS_PLUGIN_DIR . 'includes/class-hls-db.php';
require_once HLS_PLUGIN_DIR . 'includes/class-hls-settings.php';
require_once HLS_PLUGIN_DIR . 'includes/class-hls-copy.php';
require_once HLS_PLUGIN_DIR . 'includes/class-hls-bridge.php';
require_once HLS_PLUGIN_DIR . 'includes/class-hls-recipients.php';
require_once HLS_PLUGIN_DIR . 'includes/class-hls-pages.php';
require_once HLS_PLUGIN_DIR . 'includes/class-hls-mailer.php';
require_once HLS_PLUGIN_DIR . 'includes/class-hls-updater.php';
require_once HLS_PLUGIN_DIR . 'admin/class-hls-admin.php';

HLS_Updater::init( __FILE__, 'spkldbrd', 'hostlinks-surveys' );

register_activation_hook( __FILE__, array( 'HLS_DB', 'activate' ) );

add_action( 'plugins_loaded', function () {
	HLS_DB::maybe_upgrade();
	if ( is_admin() ) {
		HLS_Admin::init();
	}
}, 20 );
