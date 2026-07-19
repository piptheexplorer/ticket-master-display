<?php
/**
 * Admin settings.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TMSE_Settings {
	/**
	 * API service.
	 *
	 * @var TMSE_API
	 */
	private $api;

	/**
	 * Constructor.
	 *
	 * @param TMSE_API $api API service.
	 */
	public function __construct( TMSE_API $api ) {
		$this->api = $api;

		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_post_tmse_clear_cache', array( $this, 'clear_cache' ) );
		add_action( 'admin_post_tmse_test_api', array( $this, 'test_api' ) );
	}

	/**
	 * Plugin defaults.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'api_key'        => '',
			'location_type'  => 'city',
			'city'           => 'Sunderland',
			'postal_code'    => 'SR1',
			'country_code'   => 'GB',
			'radius'         => 10,
			'unit'           => 'miles',
			'events_per_page'=> 12,
			'columns'        => 3,
			'cache_minutes'  => 60,
			'accent_colour'  => '#0050b5',
			'show_filters'   => 1,
		);
	}

	/**
	 * Get merged settings.
	 *
	 * @return array
	 */
	public static function get_settings() {
		return wp_parse_args( get_option( 'tmse_settings', array() ), self::defaults() );
	}

	/**
	 * Add settings page.
	 *
	 * @return void
	 */
	public function add_menu() {
		add_options_page(
			__( 'Ticketmaster Events', 'ticketmaster-display' ),
			__( 'Ticketmaster Events', 'ticketmaster-display' ),
			'manage_options',
			'tmse-settings',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Register settings and fields.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'tmse_settings_group',
			'tmse_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);

		add_settings_section(
			'tmse_api_section',
			__( 'Ticketmaster API', 'ticketmaster-display' ),
			function () {
				echo '<p>' . esc_html__( 'Enter the Consumer Key from your Ticketmaster Developer account.', 'ticketmaster-display' ) . '</p>';
			},
			'tmse-settings'
		);

		$this->add_field( 'api_key', __( 'API key', 'ticketmaster-display' ), 'password' );

		add_settings_section(
			'tmse_location_section',
			__( 'Default event search', 'ticketmaster-display' ),
			function () {
				echo '<p>' . esc_html__( 'These defaults can be overridden with shortcode attributes.', 'ticketmaster-display' ) . '</p>';
			},
			'tmse-settings'
		);

		$this->add_field(
			'location_type',
			__( 'Location method', 'ticketmaster-display' ),
			'select',
			array(
				'options' => array(
					'city'   => __( 'City', 'ticketmaster-display' ),
					'postal' => __( 'Postcode and radius', 'ticketmaster-display' ),
				),
			)
		);
		$this->add_field( 'city', __( 'City', 'ticketmaster-display' ), 'text', array( 'description' => __( 'Example: Sunderland', 'ticketmaster-display' ) ) );
		$this->add_field( 'postal_code', __( 'Postcode', 'ticketmaster-display' ), 'text', array( 'description' => __( 'Example: SR1', 'ticketmaster-display' ) ) );
		$this->add_field( 'country_code', __( 'Country code', 'ticketmaster-display' ), 'text', array( 'description' => __( 'Use a two-letter ISO code, such as GB.', 'ticketmaster-display' ) ) );
		$this->add_field( 'radius', __( 'Radius', 'ticketmaster-display' ), 'number', array( 'min' => 1, 'max' => 500 ) );
		$this->add_field(
			'unit',
			__( 'Radius unit', 'ticketmaster-display' ),
			'select',
			array(
				'options' => array(
					'miles' => __( 'Miles', 'ticketmaster-display' ),
					'km'    => __( 'Kilometres', 'ticketmaster-display' ),
				),
			)
		);

		add_settings_section(
			'tmse_display_section',
			__( 'Display and caching', 'ticketmaster-display' ),
			'__return_false',
			'tmse-settings'
		);

		$this->add_field( 'events_per_page', __( 'Events per page', 'ticketmaster-display' ), 'number', array( 'min' => 1, 'max' => 50 ) );
		$this->add_field( 'columns', __( 'Desktop columns', 'ticketmaster-display' ), 'number', array( 'min' => 1, 'max' => 4 ) );
		$this->add_field( 'cache_minutes', __( 'Cache duration (minutes)', 'ticketmaster-display' ), 'number', array( 'min' => 5, 'max' => 1440 ) );
		$this->add_field( 'accent_colour', __( 'Accent colour', 'ticketmaster-display' ), 'color' );
		$this->add_field( 'show_filters', __( 'Show search filters', 'ticketmaster-display' ), 'checkbox' );
	}

	/**
	 * Register a field using the shared renderer.
	 *
	 * @param string $id Field ID.
	 * @param string $label Label.
	 * @param string $type Field type.
	 * @param array  $args Extra args.
	 * @return void
	 */
	private function add_field( $id, $label, $type, $args = array() ) {
		$args['id']   = $id;
		$args['type'] = $type;

		add_settings_field(
			'tmse_' . $id,
			$label,
			array( $this, 'render_field' ),
			'tmse-settings',
			false !== strpos( $id, 'api_key' ) ? 'tmse_api_section' : ( in_array( $id, array( 'location_type', 'city', 'postal_code', 'country_code', 'radius', 'unit' ), true ) ? 'tmse_location_section' : 'tmse_display_section' ),
			$args
		);
	}

	/**
	 * Render a setting field.
	 *
	 * @param array $args Field args.
	 * @return void
	 */
	public function render_field( $args ) {
		$settings = self::get_settings();
		$id       = $args['id'];
		$type     = $args['type'];
		$value    = isset( $settings[ $id ] ) ? $settings[ $id ] : '';
		$name     = 'tmse_settings[' . $id . ']';

		if ( 'select' === $type ) {
			echo '<select name="' . esc_attr( $name ) . '" id="tmse_' . esc_attr( $id ) . '">';
			foreach ( $args['options'] as $option_value => $option_label ) {
				echo '<option value="' . esc_attr( $option_value ) . '" ' . selected( $value, $option_value, false ) . '>' . esc_html( $option_label ) . '</option>';
			}
			echo '</select>';
		} elseif ( 'checkbox' === $type ) {
			echo '<label><input type="checkbox" name="' . esc_attr( $name ) . '" value="1" ' . checked( ! empty( $value ), true, false ) . '> ' . esc_html__( 'Enabled', 'ticketmaster-display' ) . '</label>';
		} else {
			$input_type = in_array( $type, array( 'password', 'number', 'color' ), true ) ? $type : 'text';
			$min        = isset( $args['min'] ) ? ' min="' . esc_attr( $args['min'] ) . '"' : '';
			$max        = isset( $args['max'] ) ? ' max="' . esc_attr( $args['max'] ) . '"' : '';
			$class      = 'color' === $input_type ? '' : 'regular-text';
			echo '<input class="' . esc_attr( $class ) . '" type="' . esc_attr( $input_type ) . '" id="tmse_' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . $min . $max . ' autocomplete="off">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- min/max are escaped above.
		}

		if ( ! empty( $args['description'] ) ) {
			echo '<p class="description">' . esc_html( $args['description'] ) . '</p>';
		}
	}

	/**
	 * Sanitize plugin options.
	 *
	 * @param array $input Submitted values.
	 * @return array
	 */
	public function sanitize( $input ) {
		$old = self::get_settings();
		$out = self::defaults();

		$out['api_key']         = isset( $input['api_key'] ) ? sanitize_text_field( $input['api_key'] ) : '';
		$out['location_type']   = isset( $input['location_type'] ) && in_array( $input['location_type'], array( 'city', 'postal' ), true ) ? $input['location_type'] : 'city';
		$out['city']            = isset( $input['city'] ) ? sanitize_text_field( $input['city'] ) : 'Sunderland';
		$out['postal_code']     = isset( $input['postal_code'] ) ? sanitize_text_field( $input['postal_code'] ) : 'SR1';
		$out['country_code']    = isset( $input['country_code'] ) ? strtoupper( substr( sanitize_text_field( $input['country_code'] ), 0, 2 ) ) : 'GB';
		$out['radius']          = isset( $input['radius'] ) ? max( 1, min( 500, absint( $input['radius'] ) ) ) : 10;
		$out['unit']            = isset( $input['unit'] ) && in_array( $input['unit'], array( 'miles', 'km' ), true ) ? $input['unit'] : 'miles';
		$out['events_per_page'] = isset( $input['events_per_page'] ) ? max( 1, min( 50, absint( $input['events_per_page'] ) ) ) : 12;
		$out['columns']         = isset( $input['columns'] ) ? max( 1, min( 4, absint( $input['columns'] ) ) ) : 3;
		$out['cache_minutes']   = isset( $input['cache_minutes'] ) ? max( 5, min( 1440, absint( $input['cache_minutes'] ) ) ) : 60;
		$out['accent_colour']   = isset( $input['accent_colour'] ) ? sanitize_hex_color( $input['accent_colour'] ) : '#0050b5';
		$out['show_filters']    = empty( $input['show_filters'] ) ? 0 : 1;

		if ( ! $out['accent_colour'] ) {
			$out['accent_colour'] = '#0050b5';
		}

		if ( $old !== $out ) {
			$this->api->clear_cache();
		}

		return $out;
	}

	/**
	 * Clear cached API requests.
	 *
	 * @return void
	 */
	public function clear_cache() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'ticketmaster-display' ) );
		}

		check_admin_referer( 'tmse_clear_cache' );
		$this->api->clear_cache();

		wp_safe_redirect( add_query_arg( 'tmse_notice', 'cache-cleared', admin_url( 'options-general.php?page=tmse-settings' ) ) );
		exit;
	}

	/**
	 * Test the API key and default search.
	 *
	 * @return void
	 */
	public function test_api() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'ticketmaster-display' ) );
		}

		check_admin_referer( 'tmse_test_api' );
		$result = $this->api->get_events( array( 'force_refresh' => true, 'size' => 1, 'page' => 0 ) );
		$notice = is_wp_error( $result ) ? 'api-error' : 'api-ok';
		$url    = add_query_arg( 'tmse_notice', $notice, admin_url( 'options-general.php?page=tmse-settings' ) );

		if ( is_wp_error( $result ) ) {
			set_transient( 'tmse_admin_test_error_' . get_current_user_id(), $result->get_error_message(), 60 );
		}

		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Render settings page.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$notice = isset( $_GET['tmse_notice'] ) ? sanitize_key( wp_unslash( $_GET['tmse_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Ticketmaster Events', 'ticketmaster-display' ); ?></h1>

			<?php if ( 'cache-cleared' === $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'The Ticketmaster event cache has been cleared.', 'ticketmaster-display' ); ?></p></div>
			<?php elseif ( 'api-ok' === $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Success. The plugin connected to Ticketmaster.', 'ticketmaster-display' ); ?></p></div>
			<?php elseif ( 'api-error' === $notice ) : ?>
				<?php $error = get_transient( 'tmse_admin_test_error_' . get_current_user_id() ); ?>
				<div class="notice notice-error is-dismissible"><p><?php echo esc_html( $error ? $error : __( 'The API test failed.', 'ticketmaster-display' ) ); ?></p></div>
			<?php endif; ?>

			<form action="options.php" method="post">
				<?php
				settings_fields( 'tmse_settings_group' );
				do_settings_sections( 'tmse-settings' );
				submit_button();
				?>
			</form>

			<hr>
			<h2><?php esc_html_e( 'Test and maintenance', 'ticketmaster-display' ); ?></h2>
			<p>
				<a class="button button-secondary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=tmse_test_api' ), 'tmse_test_api' ) ); ?>"><?php esc_html_e( 'Test API connection', 'ticketmaster-display' ); ?></a>
				<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=tmse_clear_cache' ), 'tmse_clear_cache' ) ); ?>"><?php esc_html_e( 'Clear event cache', 'ticketmaster-display' ); ?></a>
			</p>

			<hr>
			<h2><?php esc_html_e( 'Shortcodes', 'ticketmaster-display' ); ?></h2>
			<p><code>[ticketmaster_events]</code></p>
			<p><code>[ticketmaster_events city="Sunderland" limit="9" columns="3"]</code></p>
			<p><code>[ticketmaster_events location_type="postal" postal_code="SR1" radius="15" unit="miles"]</code></p>
			<p><code>[ticketmaster_events keyword="comedy" classification="Arts &amp; Theatre" show_filters="no"]</code></p>
			<p class="description"><?php esc_html_e( 'Supported attributes: location_type, city, postal_code, country, radius, unit, limit, columns, keyword, classification, show_filters, show_pagination and show_images.', 'ticketmaster-display' ); ?></p>
		</div>
		<?php
	}
}
