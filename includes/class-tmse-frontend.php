<?php
/**
 * Front-end shortcode and event rendering.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TMSE_Frontend {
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
		add_shortcode( 'ticketmaster_events', array( $this, 'shortcode' ) );
	}

	/**
	 * Render events shortcode.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		$settings = TMSE_Settings::get_settings();
		$atts     = shortcode_atts(
			array(
				'location_type'  => $settings['location_type'],
				'city'           => $settings['city'],
				'postal_code'    => $settings['postal_code'],
				'country'        => $settings['country_code'],
				'radius'         => $settings['radius'],
				'unit'           => $settings['unit'],
				'limit'          => $settings['events_per_page'],
				'columns'        => $settings['columns'],
				'keyword'        => '',
				'classification' => '',
				'show_filters'   => $settings['show_filters'] ? 'yes' : 'no',
				'show_pagination'=> 'yes',
				'show_images'    => 'yes',
			),
			$atts,
			'ticketmaster_events'
		);

		wp_enqueue_style( 'tmse-events', TMSE_URL . 'assets/css/events.css', array(), TMSE_VERSION );

		$page           = isset( $_GET['tmse_page'] ) ? max( 1, absint( $_GET['tmse_page'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$filter_keyword = isset( $_GET['tmse_keyword'] ) ? sanitize_text_field( wp_unslash( $_GET['tmse_keyword'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$filter_class   = isset( $_GET['tmse_classification'] ) ? sanitize_text_field( wp_unslash( $_GET['tmse_classification'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$show_filters   = $this->is_yes( $atts['show_filters'] );
		$keyword        = $show_filters && '' !== $filter_keyword ? $filter_keyword : sanitize_text_field( $atts['keyword'] );
		$classification = $show_filters && '' !== $filter_class ? $filter_class : sanitize_text_field( $atts['classification'] );
		$limit          = max( 1, min( 50, absint( $atts['limit'] ) ) );
		$columns        = max( 1, min( 4, absint( $atts['columns'] ) ) );

		$result = $this->api->get_events(
			array(
				'location_type'  => sanitize_key( $atts['location_type'] ),
				'city'           => sanitize_text_field( $atts['city'] ),
				'postal_code'    => sanitize_text_field( $atts['postal_code'] ),
				'country'        => sanitize_text_field( $atts['country'] ),
				'radius'         => absint( $atts['radius'] ),
				'unit'           => sanitize_key( $atts['unit'] ),
				'size'           => $limit,
				'page'           => $page - 1,
				'keyword'        => $keyword,
				'classification' => $classification,
			)
		);

		$style = '--tmse-accent:' . sanitize_hex_color( $settings['accent_colour'] ) . ';--tmse-columns:' . $columns . ';';

		ob_start();
		?>
		<section class="tmse-events" style="<?php echo esc_attr( $style ); ?>" aria-label="<?php esc_attr_e( 'Upcoming events', 'ticketmaster-display' ); ?>">
			<?php if ( $show_filters ) : ?>
				<?php $this->render_filters( $keyword, $classification ); ?>
			<?php endif; ?>

			<?php if ( is_wp_error( $result ) ) : ?>
				<div class="tmse-notice tmse-notice--error" role="alert">
					<strong><?php esc_html_e( 'Events are temporarily unavailable.', 'ticketmaster-display' ); ?></strong>
					<?php if ( current_user_can( 'manage_options' ) ) : ?>
						<span><?php echo esc_html( $result->get_error_message() ); ?></span>
					<?php endif; ?>
				</div>
			<?php else : ?>
				<?php
				$events = isset( $result['_embedded']['events'] ) && is_array( $result['_embedded']['events'] ) ? $result['_embedded']['events'] : array();
				$page_data = isset( $result['page'] ) && is_array( $result['page'] ) ? $result['page'] : array();
				?>

				<?php if ( empty( $events ) ) : ?>
					<div class="tmse-notice" role="status">
						<strong><?php esc_html_e( 'No matching events were found.', 'ticketmaster-display' ); ?></strong>
						<span><?php esc_html_e( 'Try a broader keyword, category or search radius.', 'ticketmaster-display' ); ?></span>
					</div>
				<?php else : ?>
					<div class="tmse-grid">
						<?php foreach ( $events as $event ) : ?>
							<?php $this->render_event( $event, $this->is_yes( $atts['show_images'] ) ); ?>
						<?php endforeach; ?>
					</div>

					<?php if ( $this->is_yes( $atts['show_pagination'] ) ) : ?>
						<?php $this->render_pagination( $page_data, $page ); ?>
					<?php endif; ?>
				<?php endif; ?>
			<?php endif; ?>

			<p class="tmse-powered-by">
				<?php esc_html_e( 'Event information powered by Ticketmaster.', 'ticketmaster-display' ); ?>
			</p>
		</section>
		<?php

		return ob_get_clean();
	}

	/**
	 * Render filters.
	 *
	 * @param string $keyword Current keyword.
	 * @param string $classification Current classification.
	 * @return void
	 */
	private function render_filters( $keyword, $classification ) {
		$classes = array(
			''               => __( 'All categories', 'ticketmaster-display' ),
			'Music'          => __( 'Music', 'ticketmaster-display' ),
			'Sports'         => __( 'Sports', 'ticketmaster-display' ),
			'Arts & Theatre' => __( 'Arts & Theatre', 'ticketmaster-display' ),
			'Family'         => __( 'Family', 'ticketmaster-display' ),
			'Miscellaneous'  => __( 'Miscellaneous', 'ticketmaster-display' ),
		);
		?>
		<form class="tmse-filters" method="get" action="<?php echo esc_url( remove_query_arg( array( 'tmse_keyword', 'tmse_classification', 'tmse_page' ) ) ); ?>">
			<?php $this->render_preserved_query_fields(); ?>
			<div class="tmse-field">
				<label for="tmse-keyword"><?php esc_html_e( 'Search events', 'ticketmaster-display' ); ?></label>
				<input id="tmse-keyword" type="search" name="tmse_keyword" value="<?php echo esc_attr( $keyword ); ?>" placeholder="<?php esc_attr_e( 'Artist, team or event', 'ticketmaster-display' ); ?>">
			</div>
			<div class="tmse-field">
				<label for="tmse-classification"><?php esc_html_e( 'Category', 'ticketmaster-display' ); ?></label>
				<select id="tmse-classification" name="tmse_classification">
					<?php foreach ( $classes as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $classification, $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<button class="tmse-button tmse-button--filter" type="submit"><?php esc_html_e( 'Find events', 'ticketmaster-display' ); ?></button>
			<?php if ( $keyword || $classification ) : ?>
				<a class="tmse-clear" href="<?php echo esc_url( remove_query_arg( array( 'tmse_keyword', 'tmse_classification', 'tmse_page' ) ) ); ?>"><?php esc_html_e( 'Clear filters', 'ticketmaster-display' ); ?></a>
			<?php endif; ?>
		</form>
		<?php
	}

	/**
	 * Preserve unrelated query arguments in filter forms.
	 *
	 * @return void
	 */
	private function render_preserved_query_fields() {
		foreach ( $_GET as $key => $value ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( in_array( $key, array( 'tmse_keyword', 'tmse_classification', 'tmse_page' ), true ) || is_array( $value ) ) {
				continue;
			}
			echo '<input type="hidden" name="' . esc_attr( sanitize_key( $key ) ) . '" value="' . esc_attr( sanitize_text_field( wp_unslash( $value ) ) ) . '">';
		}
	}

	/**
	 * Render one event card.
	 *
	 * @param array $event Event data.
	 * @param bool  $show_image Whether to show images.
	 * @return void
	 */
	private function render_event( $event, $show_image ) {
		$name           = isset( $event['name'] ) ? $event['name'] : __( 'Untitled event', 'ticketmaster-display' );
		$url            = isset( $event['url'] ) ? $event['url'] : '';
		$date           = isset( $event['dates']['start']['localDate'] ) ? $event['dates']['start']['localDate'] : '';
		$time           = isset( $event['dates']['start']['localTime'] ) ? $event['dates']['start']['localTime'] : '';
		$date_object    = $date ? DateTimeImmutable::createFromFormat( '!Y-m-d', $date ) : false;
		$time_object    = $time ? DateTimeImmutable::createFromFormat( '!H:i:s', $time ) : false;
		$utc_timezone   = new DateTimeZone( 'UTC' );
		$date_formatted = $date_object ? wp_date( get_option( 'date_format' ), $date_object->getTimestamp(), $utc_timezone ) : __( 'Date to be confirmed', 'ticketmaster-display' );
		$time_formatted = $time_object ? wp_date( get_option( 'time_format' ), $time_object->getTimestamp(), $utc_timezone ) : '';
		$venue          = isset( $event['_embedded']['venues'][0] ) ? $event['_embedded']['venues'][0] : array();
		$venue_name     = isset( $venue['name'] ) ? $venue['name'] : '';
		$city           = isset( $venue['city']['name'] ) ? $venue['city']['name'] : '';
		$image          = $show_image ? $this->find_image( isset( $event['images'] ) ? $event['images'] : array() ) : '';
		$category       = $this->get_category( $event );
		$price          = $this->get_price( $event );
		?>
		<article class="tmse-card">
			<?php if ( $image ) : ?>
				<a class="tmse-card__image-link" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener">
					<img class="tmse-card__image" src="<?php echo esc_url( $image ); ?>" alt="" loading="lazy" decoding="async">
				</a>
			<?php endif; ?>

			<div class="tmse-card__body">
				<?php if ( $category ) : ?>
					<span class="tmse-card__category"><?php echo esc_html( $category ); ?></span>
				<?php endif; ?>

				<h3 class="tmse-card__title">
					<?php if ( $url ) : ?>
						<a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $name ); ?></a>
					<?php else : ?>
						<?php echo esc_html( $name ); ?>
					<?php endif; ?>
				</h3>

				<dl class="tmse-card__details">
					<div>
						<dt><?php esc_html_e( 'Date', 'ticketmaster-display' ); ?></dt>
						<dd>
							<time<?php echo $date ? ' datetime="' . esc_attr( $date . ( $time ? 'T' . $time : '' ) ) . '"' : ''; ?>><?php echo esc_html( $date_formatted ); ?><?php echo $time_formatted ? ' · ' . esc_html( $time_formatted ) : ''; ?></time>
						</dd>
					</div>
					<?php if ( $venue_name || $city ) : ?>
						<div>
							<dt><?php esc_html_e( 'Venue', 'ticketmaster-display' ); ?></dt>
							<dd><?php echo esc_html( implode( ', ', array_filter( array( $venue_name, $city ) ) ) ); ?></dd>
						</div>
					<?php endif; ?>
					<?php if ( $price ) : ?>
						<div>
							<dt><?php esc_html_e( 'Price', 'ticketmaster-display' ); ?></dt>
							<dd><?php echo esc_html( $price ); ?></dd>
						</div>
					<?php endif; ?>
				</dl>

				<?php if ( $url ) : ?>
					<a class="tmse-button" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View tickets', 'ticketmaster-display' ); ?><span aria-hidden="true"> ↗</span></a>
				<?php endif; ?>
			</div>
		</article>
		<?php
	}

	/**
	 * Choose a suitable 16:9 image.
	 *
	 * @param array $images Image data.
	 * @return string
	 */
	private function find_image( $images ) {
		if ( ! is_array( $images ) ) {
			return '';
		}

		$candidates = array();
		foreach ( $images as $image ) {
			if ( empty( $image['url'] ) ) {
				continue;
			}
			$ratio = isset( $image['ratio'] ) ? $image['ratio'] : '';
			$width = isset( $image['width'] ) ? absint( $image['width'] ) : 0;
			if ( '16_9' === $ratio ) {
				$candidates[ $width ] = $image['url'];
			}
		}

		if ( $candidates ) {
			ksort( $candidates );
			foreach ( $candidates as $width => $url ) {
				if ( $width >= 640 ) {
					return $url;
				}
			}
			return end( $candidates );
		}

		return isset( $images[0]['url'] ) ? $images[0]['url'] : '';
	}

	/**
	 * Get event category.
	 *
	 * @param array $event Event data.
	 * @return string
	 */
	private function get_category( $event ) {
		$classification = isset( $event['classifications'][0] ) ? $event['classifications'][0] : array();
		$segment        = isset( $classification['segment']['name'] ) && 'Undefined' !== $classification['segment']['name'] ? $classification['segment']['name'] : '';
		$genre          = isset( $classification['genre']['name'] ) && 'Undefined' !== $classification['genre']['name'] ? $classification['genre']['name'] : '';

		return $genre ? $genre : $segment;
	}

	/**
	 * Get a displayable price range.
	 *
	 * @param array $event Event data.
	 * @return string
	 */
	private function get_price( $event ) {
		if ( empty( $event['priceRanges'][0] ) ) {
			return '';
		}

		$range    = $event['priceRanges'][0];
		$currency = isset( $range['currency'] ) ? strtoupper( $range['currency'] ) : 'GBP';
		$symbol   = 'GBP' === $currency ? '£' : $currency . ' ';
		$min      = isset( $range['min'] ) ? (float) $range['min'] : null;
		$max      = isset( $range['max'] ) ? (float) $range['max'] : null;

		if ( null !== $min && null !== $max && $min !== $max ) {
			return $symbol . number_format_i18n( $min, 2 ) . ' – ' . $symbol . number_format_i18n( $max, 2 );
		}

		if ( null !== $min ) {
			return sprintf( __( 'From %s', 'ticketmaster-display' ), $symbol . number_format_i18n( $min, 2 ) );
		}

		return '';
	}

	/**
	 * Render pagination links.
	 *
	 * @param array $page_data Ticketmaster page metadata.
	 * @param int   $current_page Current one-based page.
	 * @return void
	 */
	private function render_pagination( $page_data, $current_page ) {
		$total_pages        = isset( $page_data['totalPages'] ) ? absint( $page_data['totalPages'] ) : 0;
		$page_size          = isset( $page_data['size'] ) ? max( 1, absint( $page_data['size'] ) ) : 20;
		$maximum_api_pages = (int) floor( 999 / $page_size ) + 1;
		$total_pages        = min( $maximum_api_pages, $total_pages );

		if ( $total_pages <= 1 ) {
			return;
		}
		?>
		<nav class="tmse-pagination" aria-label="<?php esc_attr_e( 'Events pagination', 'ticketmaster-display' ); ?>">
			<?php if ( $current_page > 1 ) : ?>
				<a class="tmse-pagination__link" href="<?php echo esc_url( add_query_arg( 'tmse_page', $current_page - 1 ) ); ?>"><?php esc_html_e( 'Previous', 'ticketmaster-display' ); ?></a>
			<?php endif; ?>

			<span class="tmse-pagination__status">
				<?php echo esc_html( sprintf( __( 'Page %1$d of %2$d', 'ticketmaster-display' ), $current_page, $total_pages ) ); ?>
			</span>

			<?php if ( $current_page < $total_pages ) : ?>
				<a class="tmse-pagination__link" href="<?php echo esc_url( add_query_arg( 'tmse_page', $current_page + 1 ) ); ?>"><?php esc_html_e( 'Next', 'ticketmaster-display' ); ?></a>
			<?php endif; ?>
		</nav>
		<?php
	}

	/**
	 * Convert common shortcode boolean values.
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	private function is_yes( $value ) {
		return in_array( strtolower( (string) $value ), array( '1', 'yes', 'true', 'on' ), true );
	}
}
