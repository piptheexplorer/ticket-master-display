<?php
/**
 * Plugin Name: Ticketmaster Events
 * Description: Display upcoming Ticketmaster events for or any configured UK location using the Ticketmaster Discovery API.
 * Version:     1.0.0
 * Author:      Phil York
 * Text Domain: ticketmaster-display
 * Requires at least: 6.2
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TMSE_VERSION', '1.0.0' );
define( 'TMSE_FILE', __FILE__ );
define( 'TMSE_PATH', plugin_dir_path( __FILE__ ) );
define( 'TMSE_URL', plugin_dir_url( __FILE__ ) );

require_once TMSE_PATH . 'includes/class-tmse-api.php';
require_once TMSE_PATH . 'includes/class-tmse-settings.php';
require_once TMSE_PATH . 'includes/class-tmse-frontend.php';
require_once TMSE_PATH . 'includes/class-tmse-plugin.php';

register_activation_hook( __FILE__, array( 'TMSE_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'TMSE_Plugin', 'deactivate' ) );

TMSE_Plugin::instance();
