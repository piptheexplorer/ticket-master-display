<?php
/**
 * Main plugin bootstrap.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class TMSE_Plugin {
	/**
	 * Singleton instance.
	 *
	 * @var TMSE_Plugin|null
	 */
	private static $instance = null;

	/**
	 * API service.
	 *
	 * @var TMSE_API
	 */
	private $api;

	/**
	 * Return the plugin instance.
	 *
	 * @return TMSE_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->api = new TMSE_API();

		new TMSE_Settings( $this->api );
		new TMSE_Frontend( $this->api );

		add_action( 'tmse_refresh_default_events', array( $this, 'refresh_default_events' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( TMSE_FILE ), array( $this, 'settings_link' ) );
	}

	/**
	 * Set defaults and schedule a cache warm-up.
	 *
	 * @return void
	 */
	public static function activate() {
		$current = get_option( 'tmse_settings', array() );
		update_option( 'tmse_settings', wp_parse_args( $current, TMSE_Settings::defaults() ) );

		if ( ! wp_next_scheduled( 'tmse_refresh_default_events' ) ) {
			wp_schedule_event( time() + 300, 'hourly', 'tmse_refresh_default_events' );
		}
	}

	/**
	 * Remove scheduled task.
	 *
	 * @return void
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( 'tmse_refresh_default_events' );
	}

	/**
	 * Warm the cache for the default location.
	 *
	 * @return void
	 */
	public function refresh_default_events() {
		$options = TMSE_Settings::get_settings();

		if ( empty( $options['api_key'] ) ) {
			return;
		}

		$this->api->get_events(
			array(
				'force_refresh' => true,
				'page'          => 0,
			)
		);
	}

	/**
	 * Add a Settings link to the Plugins screen.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public function settings_link( $links ) {
		$settings_link = '<a href="' . esc_url( admin_url( 'options-general.php?page=tmse-settings' ) ) . '">' . esc_html__( 'Settings', 'ticketmaster-display' ) . '</a>';
		array_unshift( $links, $settings_link );

		return $links;
	}
}
