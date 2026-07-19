<?php
/**
 * Plugin uninstall cleanup.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$keys = get_option( 'tmse_cache_keys', array() );
if ( is_array( $keys ) ) {
	foreach ( $keys as $key ) {
		delete_transient( $key );
	}
}

delete_option( 'tmse_cache_keys' );
delete_option( 'tmse_settings' );
wp_clear_scheduled_hook( 'tmse_refresh_default_events' );
