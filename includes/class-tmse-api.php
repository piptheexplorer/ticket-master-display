<?php
/**
 * Ticketmaster API client.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TMSE_API {
	const ENDPOINT = 'https://app.ticketmaster.com/discovery/v2/events.json';
	const CACHE_INDEX_OPTION = 'tmse_cache_keys';

	/**
	 * Fetch events.
	 *
	 * @param array $args Request args.
	 * @return array|WP_Error
	 */
	public function get_events( $args = array() ) {
		$settings = TMSE_Settings::get_settings();
		$defaults = array(
			'location_type'  => $settings['location_type'],
			'city'           => $settings['city'],
			'postal_code'    => $settings['postal_code'],
			'country'        => $settings['country_code'],
			'radius'         => $settings['radius'],
			'unit'           => $settings['unit'],
			'size'           => $settings['events_per_page'],
			'page'           => 0,
			'keyword'        => '',
			'classification' => '',
			'force_refresh'  => false,
		);
		$args     = wp_parse_args( $args, $defaults );

		if ( empty( $settings['api_key'] ) ) {
			return new WP_Error( 'tmse_missing_api_key', __( 'A Ticketmaster API key has not been configured.', 'ticketmaster-display' ) );
		}

		$location_type = in_array( $args['location_type'], array( 'city', 'postal' ), true ) ? $args['location_type'] : 'city';
		$query         = array(
			'apikey'        => $settings['api_key'],
			'countryCode'   => strtoupper( substr( sanitize_text_field( $args['country'] ), 0, 2 ) ),
			'size'          => max( 1, min( 50, absint( $args['size'] ) ) ),
			'page'          => max( 0, absint( $args['page'] ) ),
			'sort'          => 'date,asc',
			'startDateTime' => gmdate( 'Y-m-d\TH:i:s\Z' ),
			'includeTBA'    => 'no',
			'includeTBD'    => 'no',
			'locale'        => 'en-gb',
		);

		if ( 'postal' === $location_type && ! empty( $args['postal_code'] ) ) {
			$query['postalCode'] = sanitize_text_field( $args['postal_code'] );
			$query['radius']     = max( 1, min( 500, absint( $args['radius'] ) ) );
			$query['unit']       = in_array( $args['unit'], array( 'miles', 'km' ), true ) ? $args['unit'] : 'miles';
		} else {
			$query['city'] = sanitize_text_field( $args['city'] );
		}

		if ( ! empty( $args['keyword'] ) ) {
			$query['keyword'] = sanitize_text_field( $args['keyword'] );
		}

		if ( ! empty( $args['classification'] ) ) {
			$query['classificationName'] = sanitize_text_field( $args['classification'] );
		}

		$cache_query = $query;
		unset( $cache_query['apikey'], $cache_query['startDateTime'] );
		$cache_key = 'tmse_' . md5( wp_json_encode( $cache_query ) );

		if ( empty( $args['force_refresh'] ) ) {
			$cached = get_transient( $cache_key );
			if ( false !== $cached ) {
				return $cached;
			}
		}

		$url      = add_query_arg( $query, self::ENDPOINT );
		$response = wp_remote_get(
			$url,
			array(
				'timeout'     => 15,
				'redirection' => 3,
				'headers'     => array(
					'Accept'     => 'application/json',
					'User-Agent' => 'WordPress/' . get_bloginfo( 'version' ) . '; ' . home_url( '/' ),
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'tmse_request_failed', sprintf( __( 'Ticketmaster could not be reached: %s', 'ticketmaster-display' ), $response->get_error_message() ) );
		}

		$status = wp_remote_retrieve_response_code( $response );
		$body   = wp_remote_retrieve_body( $response );
		$data   = json_decode( $body, true );

		if ( 200 !== $status ) {
			$message = $this->extract_error_message( $data, $status );
			return new WP_Error( 'tmse_api_error', $message, array( 'status' => $status ) );
		}

		if ( ! is_array( $data ) ) {
			return new WP_Error( 'tmse_invalid_response', __( 'Ticketmaster returned an invalid response.', 'ticketmaster-display' ) );
		}

		$cache_seconds = max( 300, min( DAY_IN_SECONDS, absint( $settings['cache_minutes'] ) * MINUTE_IN_SECONDS ) );
		set_transient( $cache_key, $data, $cache_seconds );
		$this->remember_cache_key( $cache_key );

		return $data;
	}

	/**
	 * Extract an API error message without exposing the API key.
	 *
	 * @param array|null $data Parsed response.
	 * @param int        $status HTTP status.
	 * @return string
	 */
	private function extract_error_message( $data, $status ) {
		if ( isset( $data['fault']['faultstring'] ) ) {
			return sprintf( __( 'Ticketmaster API error (%1$d): %2$s', 'ticketmaster-display' ), absint( $status ), sanitize_text_field( $data['fault']['faultstring'] ) );
		}

		if ( isset( $data['errors'][0]['detail'] ) ) {
			return sprintf( __( 'Ticketmaster API error (%1$d): %2$s', 'ticketmaster-display' ), absint( $status ), sanitize_text_field( $data['errors'][0]['detail'] ) );
		}

		return sprintf( __( 'Ticketmaster API request failed with HTTP status %d.', 'ticketmaster-display' ), absint( $status ) );
	}

	/**
	 * Track transient keys so admins can clear them safely.
	 *
	 * @param string $cache_key Transient key.
	 * @return void
	 */
	private function remember_cache_key( $cache_key ) {
		$keys = get_option( self::CACHE_INDEX_OPTION, array() );
		$keys = is_array( $keys ) ? $keys : array();

		if ( ! in_array( $cache_key, $keys, true ) ) {
			$keys[] = $cache_key;
			$keys   = array_slice( $keys, -250 );
			update_option( self::CACHE_INDEX_OPTION, $keys, false );
		}
	}

	/**
	 * Clear tracked event transients.
	 *
	 * @return void
	 */
	public function clear_cache() {
		$keys = get_option( self::CACHE_INDEX_OPTION, array() );
		if ( is_array( $keys ) ) {
			foreach ( $keys as $key ) {
				delete_transient( $key );
			}
		}
		delete_option( self::CACHE_INDEX_OPTION );
	}
}
