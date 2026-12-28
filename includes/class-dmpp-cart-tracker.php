<?php
/**
 * Post activity tracking, cart status verification, cart health checks, and background batch processing.
 *
 * @package DesignersMediaPublisherPanel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tracks eligible posts, verifies site approval and cart assignment, checks post cart health,
 * and runs rate-limited background cart status checks.
 *
 * @since 2.1.0
 */
class DMPP_Cart_Tracker {

	/**
	 * Number of posts checked per background batch.
	 */
	const BATCH_SIZE = 10;

	/**
	 * Delay in seconds between background batches.
	 */
	const BATCH_DELAY_SECONDS = 3;

	/**
	 * Whether the site is currently locked due to unapproved status.
	 *
	 * @return bool
	 */
	public static function is_site_unapproved() {
		$val = get_option( DMPP_OPTION_SITE_UNAPPROVED, '' );
		return ! empty( $val );
	}

	/**
	 * Whether the unapproved lock occurred after integration had already been enabled.
	 *
	 * @return bool
	 */
	/**
	 * Whether this site has previously been onboarded/approved.
	 *
	 * @return bool
	 */
	public static function was_site_onboarded() {
		return '1' === get_option( DMPP_OPTION_SITE_ONBOARDED, '' );
	}

	/**
	 * Mark this site as having completed onboarding/approval at least once.
	 */
	public static function mark_site_onboarded() {
		update_option( DMPP_OPTION_SITE_ONBOARDED, '1', false );
	}

	/**
	 * Whether the unapproved lock applies to a previously onboarded/approved site.
	 *
	 * @return bool
	 */
	public static function is_site_paused() {
		$val = get_option( DMPP_OPTION_SITE_UNAPPROVED, '' );
		return 'paused' === $val || ( ! empty( $val ) && self::was_site_onboarded() );
	}

	/**
	 * Return the timestamp when the site was marked unapproved.
	 *
	 * @return int
	 */
	public static function get_site_unapproved_at() {
		return (int) get_option( DMPP_OPTION_SITE_UNAPPROVED_AT, 0 );
	}

	/**
	 * Set the site-wide unapproved lock, switch off integration, and record timestamp.
	 *
	 * @param bool|null $was_enabled Optional override for whether integration was active.
	 */
	public static function set_site_unapproved( $was_enabled = null ) {
		$settings = DMPP_Settings_Helper::get_settings();
		if ( null === $was_enabled ) {
			$was_enabled = ! empty( $settings['enabled'] ) || self::is_site_paused() || self::was_site_onboarded();
		}

		if ( $was_enabled ) {
			self::mark_site_onboarded();
		}

		update_option( DMPP_OPTION_SITE_UNAPPROVED, $was_enabled ? 'paused' : '1', false );
		update_option( DMPP_OPTION_SITE_UNAPPROVED_AT, time(), false );

		if ( ! empty( $settings['enabled'] ) ) {
			$settings['enabled'] = false;
			update_option( DMPP_OPTION_KEY, $settings );
		}
	}

	/**
	 * Clear the site-wide unapproved lock and timestamp, preserving onboarded history.
	 */
	public static function clear_site_unapproved() {
		self::mark_site_onboarded();
		delete_option( DMPP_OPTION_SITE_UNAPPROVED );
		delete_option( DMPP_OPTION_SITE_UNAPPROVED_AT );
	}

	/**
	 * Return the user-facing notice text for the site unapproved / paused state.
	 *
	 * @return string
	 */
	public static function get_unapproved_notice_text() {
		if ( self::is_site_paused() ) {
			return __( 'Widget Paused, please contact AutoKit team for additional details.', 'autokit-publisher-panel' );
		}

		return __( 'Your site is not onboarded yet, so we don\'t recommend enabling integration just now. Our retailer partners require us to review site eligibility and prepare your AutoKit profile before getting started. Because AutoKit is also a monetization platform for crochet designers, completing onboarding first ensures you don\'t miss a dollar—and gives us time to crawl your patterns and prepare carts for each one.', 'autokit-publisher-panel' );
	}

	/**
	 * Ensure the daily 24-hour background site check is scheduled when integration is active.
	 */
	public function maybe_schedule_daily_check() {
		$settings = DMPP_Settings_Helper::get_settings();
		if ( ! empty( $settings['enabled'] ) && ! self::is_site_unapproved() ) {
			if ( ! wp_next_scheduled( 'dmpp_daily_site_check' ) ) {
				wp_schedule_event( time() + DAY_IN_SECONDS, 'daily', 'dmpp_daily_site_check' );
			}
		} elseif ( wp_next_scheduled( 'dmpp_daily_site_check' ) ) {
			wp_clear_scheduled_hook( 'dmpp_daily_site_check' );
		}
	}

	/**
	 * Daily 24-hour WP-Cron job: checks 1 random eligible post to confirm the site is still active
	 * and pauses integration if the site is no longer recognized.
	 */
	public function run_daily_site_check() {
		$settings = DMPP_Settings_Helper::get_settings();
		if ( empty( $settings['enabled'] ) || self::is_site_unapproved() ) {
			return;
		}

		$post_id = self::get_random_eligible_post_id();
		if ( $post_id <= 0 ) {
			return;
		}

		self::check_post_cart_status( $post_id, true );
	}

	/**
	 * Register WordPress REST API routes for front-end activity tracking.
	 */
	public function register_rest_routes() {
		register_rest_route(
			'dmpp/v1',
			'/track-load',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'rest_track_load' ),
				'permission_callback' => array( $this, 'validate_public_tracking_request' ),
				'args'                => array(
					'post_id' => array(
						'required'          => true,
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
						'validate_callback' => array( $this, 'validate_published_post_id' ),
					),
				),
			)
		);
	}

	/**
	 * Permission callback for public tracking endpoints (only active when integration is enabled and site is approved).
	 *
	 * @param WP_REST_Request|null $request Optional REST request object for nonce verification.
	 * @return bool
	 */
	public function validate_public_tracking_request( $request = null ) {
		if ( self::is_site_unapproved() ) {
			return false;
		}

		$settings = DMPP_Settings_Helper::get_settings();
		if ( empty( $settings['enabled'] ) ) {
			return false;
		}

		if ( $request instanceof WP_REST_Request ) {
			$nonce = (string) $request->get_header( 'X-WP-Nonce' );
			if ( '' === $nonce || ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Validate that the provided ID corresponds to a published eligible post (or explicitly included page/post).
	 *
	 * @param mixed $value Post ID parameter.
	 * @return bool
	 */
	public function validate_published_post_id( $value ) {
		$post_id = absint( $value );
		if ( $post_id <= 0 ) {
			return false;
		}

		$post = get_post( $post_id );
		if ( ! $post instanceof WP_Post || 'publish' !== $post->post_status ) {
			return false;
		}

		return in_array( $post->post_type, DMPP_Settings_Helper::get_eligible_post_types(), true );
	}

	/**
	 * REST callback to record that AutoKit was active on a post.
	 *
	 * @param WP_REST_Request $request REST request object.
	 * @return WP_REST_Response
	 */
	public function rest_track_load( WP_REST_Request $request ) {
		$post_id = absint( $request->get_param( 'post_id' ) );
		self::record_script_load( $post_id );

		return rest_ensure_response(
			array(
				'tracked' => true,
				'post_id' => $post_id,
			)
		);
	}

	/**
	 * Public AJAX handler to record post activity.
	 */
	public function ajax_track_load() {
		check_ajax_referer( 'dmpp_track_load', 'nonce' );

		if ( ! $this->validate_public_tracking_request() ) {
			wp_send_json_error( array( 'message' => 'disabled' ), 403 );
		}

		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		if ( ! $this->validate_published_post_id( $post_id ) ) {
			wp_send_json_error( array( 'message' => 'invalid_post' ), 400 );
		}

		self::record_script_load( $post_id );
		wp_send_json_success( array( 'post_id' => $post_id ) );
	}

	/**
	 * Record that AutoKit was active on the given post.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function record_script_load( $post_id ) {
		$post_id = absint( $post_id );
		if ( $post_id <= 0 ) {
			return;
		}

		$now          = time();
		$last_tracked = (int) get_post_meta( $post_id, DMPP_META_SCRIPT_LOADED, true );

		// Avoid redundant DB writes on every view if already updated within the last hour.
		if ( $last_tracked > 0 && ( $now - $last_tracked ) < HOUR_IN_SECONDS ) {
			return;
		}

		update_post_meta( $post_id, DMPP_META_SCRIPT_LOADED, $now );
	}

	/**
	 * Normalize a URL to scheme + host + path with no duplicate or trailing slashes,
	 * query parameters, or fragments.
	 *
	 * @param string $url Raw URL.
	 * @return string
	 */
	public static function clean_page_url( $url ) {
		$parts = wp_parse_url( (string) $url );
		if ( empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return (string) $url;
		}

		$origin   = strtolower( $parts['scheme'] ) . '://' . strtolower( $parts['host'] );
		$raw_path = isset( $parts['path'] ) ? (string) $parts['path'] : '/';
		$segments = array_values( array_filter( explode( '/', $raw_path ), 'strlen' ) );
		$path     = ! empty( $segments ) ? '/' . implode( '/', $segments ) : '/';

		return $origin . $path;
	}

	/**
	 * Classify an HTTP response from POST /c into assigned, unassigned, unapproved, or error.
	 *
	 * @param int    $code HTTP response code.
	 * @param string $body Raw response body.
	 * @return array{status: string, approved: bool}
	 */
	public static function classify_c_response( $code, $body ) {
		$code = (int) $code;

		if ( 204 === $code || 401 === $code || 403 === $code ) {
			return array(
				'status'   => 'unapproved',
				'approved' => false,
			);
		}

		if ( $code >= 500 || $code <= 0 ) {
			return array(
				'status'   => 'error',
				'approved' => false,
			);
		}

		$parsed = self::parse_c_response( $body );

		if ( $code >= 200 && $code < 400 ) {
			if ( 'assigned' === $parsed['status'] ) {
				return array(
					'status'   => 'assigned',
					'approved' => true,
				);
			}

			return array(
				'status'   => 'unassigned',
				'approved' => true,
			);
		}

		return array(
			'status'   => 'unapproved',
			'approved' => false,
		);
	}

	/**
	 * Pick a random published, eligible post (not excluded, not a Page) for site approval verification.
	 *
	 * @return int Post ID, or 0 if none found.
	 */
	public static function get_random_eligible_post_ids( $limit = 3 ) {
		$limit      = max( 1, absint( $limit ) );
		$settings   = DMPP_Settings_Helper::get_settings();
		$post_types = DMPP_Settings_Helper::get_eligible_post_types();
		$other_cpts = array_values( array_diff( $post_types, array( 'post' ) ) );
		$batches    = in_array( 'post', $post_types, true ) ? array( array( 'post' ), $other_cpts ) : array( $post_types );
		$found_ids  = array();

		foreach ( $batches as $batch_types ) {
			if ( empty( $batch_types ) ) {
				continue;
			}

			$candidates = get_posts(
				array(
					'post_type'           => $batch_types,
					'post_status'         => 'publish',
					'posts_per_page'      => 50,
					'orderby'             => 'rand',
					'fields'              => 'ids',
					'no_found_rows'       => true,
					'ignore_sticky_posts' => true,
				)
			);

			if ( empty( $candidates ) || ! is_array( $candidates ) ) {
				continue;
			}

			foreach ( $candidates as $candidate_id ) {
				$candidate_id = absint( $candidate_id );
				if ( $candidate_id <= 0 ) {
					continue;
				}

				if ( '1' === get_post_meta( $candidate_id, DMPP_META_DISABLE, true ) ) {
					continue;
				}

				if ( DMPP_Settings_Helper::is_post_excluded_by_category( $candidate_id, $settings['excluded_categories'] ) ) {
					continue;
				}

				if ( DMPP_Settings_Helper::is_post_excluded_by_rules( $candidate_id, $settings['excluded_urls'] ) ) {
					continue;
				}

				$found_ids[] = $candidate_id;
				if ( count( $found_ids ) >= $limit ) {
					return $found_ids;
				}
			}
		}

		return $found_ids;
	}

	/**
	 * Pick a random published, eligible post (not excluded, not a Page) for site approval verification.
	 *
	 * @return int Post ID, or 0 if none found.
	 */
	public static function get_random_eligible_post_id() {
		$ids = self::get_random_eligible_post_ids( 1 );
		return ! empty( $ids ) ? (int) $ids[0] : 0;
	}

	/**
	 * Validate whether the site is approved by running check_post_cart_status() on up to 3 eligible posts.
	 * Assigned or unassigned means approved; unapproved means not approved.
	 *
	 * @return array{approved: bool, status: string, message: string}
	 */
	public static function verify_site_approval() {
		$post_ids = self::get_random_eligible_post_ids( 3 );
		if ( empty( $post_ids ) ) {
			return array(
				'approved' => false,
				'status'   => 'no_posts',
				'message'  => __( 'No eligible published posts found. Please publish a post first before enabling AutoKit integration.', 'autokit-publisher-panel' ),
			);
		}

		foreach ( $post_ids as $post_id ) {
			$result = self::check_post_cart_status( $post_id, true );
			$status = isset( $result['status'] ) ? $result['status'] : 'error';

			if ( 'assigned' === $status || 'unassigned' === $status ) {
				self::clear_site_unapproved();
				return array(
					'approved' => true,
					'status'   => 'approved',
					'message'  => __( 'Your site is ready for AutoKit.', 'autokit-publisher-panel' ),
				);
			}

			if ( 'unapproved' === $status ) {
				return array(
					'approved' => false,
					'status'   => 'unapproved',
					'message'  => self::get_unapproved_notice_text(),
				);
			}
		}

		return array(
			'approved' => false,
			'status'   => 'error',
			'message'  => __( 'Unable to verify your site approval right now. Please try again in a moment.', 'autokit-publisher-panel' ),
		);
	}

	/**
	 * Check whether a cart is assigned to a post.
	 *
	 * @param int  $post_id Post ID.
	 * @param bool $force   Whether to bypass cached status (including assigned).
	 * @return array
	 */
	public static function check_post_cart_status( $post_id, $force = false ) {
		$post_id = absint( $post_id );
		if ( $post_id <= 0 ) {
			return array(
				'status'     => 'unknown',
				'checked_at' => 0,
				'message'    => __( 'Invalid post selected.', 'autokit-publisher-panel' ),
			);
		}

		$cached_status  = (string) get_post_meta( $post_id, DMPP_META_CART_STATUS, true );
		$cached_checked = (int) get_post_meta( $post_id, DMPP_META_CART_CHECKED, true );

		if ( ! $force && 'assigned' === $cached_status ) {
			return array(
				'status'     => 'assigned',
				'checked_at' => $cached_checked,
				'message'    => __( 'Cart is assigned.', 'autokit-publisher-panel' ),
			);
		}

		if ( ! $force && '' !== $cached_status && $cached_checked > 0 && ( time() - $cached_checked ) < 6 * HOUR_IN_SECONDS ) {
			if ( 'unapproved' === $cached_status ) {
				self::set_site_unapproved();
			}

			return array(
				'status'     => $cached_status,
				'checked_at' => $cached_checked,
				'message'    => 'unapproved' === $cached_status
					? self::get_unapproved_notice_text()
					: __( 'No cart assigned to this post yet. Please give us some time to crawl the materials list and assign a cart to it.', 'autokit-publisher-panel' ),
			);
		}

		$raw_post_url = (string) get_permalink( $post_id );
		$clean_url    = self::clean_page_url( $raw_post_url );

		/**
		 * Filter the URL used to check cart assignment.
		 *
		 * @param string $request_url Service URL.
		 * @param int    $post_id     Post ID being checked.
		 * @param string $clean_url   Canonical clean post URL.
		 */
		$request_url = apply_filters( 'dmpp_cart_check_url', DMPP_CART_CHECK_URL, $post_id, $clean_url );

		$request_args = array(
			'timeout'     => 15,
			'httpversion' => '1.1',
			'redirection' => 3,
			'headers'     => array(
				'Content-Type' => 'application/x-www-form-urlencoded',
				'Accept'       => 'application/json, text/plain, */*',
				'Origin'       => untrailingslashit( home_url() ),
				'Referer'      => $clean_url,
			),
			'body'        => array(
				'u' => $clean_url,
			),
		);

		$max_attempts = 3;
		$response     = null;
		$code         = 0;
		$body         = '';

		for ( $attempt = 1; $attempt <= $max_attempts; $attempt++ ) {
			$response = wp_remote_post( $request_url, $request_args );

			if ( ! is_wp_error( $response ) ) {
				$code = (int) wp_remote_retrieve_response_code( $response );
				$body = (string) wp_remote_retrieve_body( $response );
				if ( $code > 0 && $code < 500 && 429 !== $code ) {
					break;
				}
			}

			if ( $attempt < $max_attempts ) {
				usleep( 350000 * $attempt );
			}
		}

		if ( is_wp_error( $response ) || $code >= 500 || $code <= 0 || 429 === $code ) {
			if ( '' !== $cached_status && in_array( $cached_status, array( 'assigned', 'unassigned', 'unapproved' ), true ) ) {
				return array(
					'status'     => $cached_status,
					'checked_at' => $cached_checked > 0 ? $cached_checked : time(),
					'message'    => 'assigned' === $cached_status
						? __( 'Cart is assigned.', 'autokit-publisher-panel' )
						: ( 'unapproved' === $cached_status
							? self::get_unapproved_notice_text()
							: __( 'No cart assigned to this post yet. Please give us some time to crawl the materials list and assign a cart to it.', 'autokit-publisher-panel' ) ),
				);
			}

			return array(
				'status'     => 'error',
				'checked_at' => time(),
				'message'    => __( 'Unable to check cart status right now. Please try again later.', 'autokit-publisher-panel' ),
			);
		}

		return self::save_c_response_result( $post_id, $code, $body, $force );
	}

	/**
	 * Classify and persist a cart check response for a post.
	 *
	 * @param int    $post_id Post ID.
	 * @param int    $code    Response status code.
	 * @param string $body    Raw response body.
	 * @param bool   $force   Whether to allow overwriting an existing assigned status.
	 * @return array
	 */
	public static function save_c_response_result( $post_id, $code, $body, $force = false ) {
		$existing_status  = (string) get_post_meta( $post_id, DMPP_META_CART_STATUS, true );
		$existing_checked = (int) get_post_meta( $post_id, DMPP_META_CART_CHECKED, true );

		// Protect already-assigned carts from passive front-end resets unless explicitly forced.
		if ( ! $force && 'assigned' === $existing_status ) {
			return array(
				'status'     => 'assigned',
				'checked_at' => $existing_checked,
				'message'    => __( 'Cart is assigned.', 'autokit-publisher-panel' ),
			);
		}

		$now            = time();
		$classification = self::classify_c_response( $code, $body );

		if ( 'error' === $classification['status'] ) {
			return array(
				'status'     => 'error',
				'checked_at' => $now,
				'message'    => __( 'Unable to check cart status right now. Please try again later.', 'autokit-publisher-panel' ),
			);
		}

		if ( 'unapproved' === $classification['status'] ) {
			update_post_meta( $post_id, DMPP_META_CART_STATUS, 'unapproved' );
			update_post_meta( $post_id, DMPP_META_CART_CHECKED, $now );
			self::set_site_unapproved();

			return array(
				'status'     => 'unapproved',
				'checked_at' => $now,
				'message'    => self::get_unapproved_notice_text(),
			);
		}

		if ( 'assigned' === $classification['status'] ) {
			self::clear_site_unapproved();
			update_post_meta( $post_id, DMPP_META_CART_STATUS, 'assigned' );
			update_post_meta( $post_id, DMPP_META_CART_CHECKED, $now );

			return array(
				'status'     => 'assigned',
				'checked_at' => $now,
				'message'    => __( 'Cart is assigned.', 'autokit-publisher-panel' ),
			);
		}

		self::clear_site_unapproved();
		update_post_meta( $post_id, DMPP_META_CART_STATUS, 'unassigned' );
		update_post_meta( $post_id, DMPP_META_CART_CHECKED, $now );

		return array(
			'status'     => 'unassigned',
			'checked_at' => $now,
			'message'    => __( 'No cart assigned to this post yet. Please give us some time to crawl the materials list and assign a cart to it.', 'autokit-publisher-panel' ),
		);
	}

	/**
	 * Parse the cart status response body.
	 *
	 * @param string $body Raw response body.
	 * @return array{status: string, approved: bool}
	 */
	public static function parse_c_response( $body ) {
		$body = trim( (string) $body );
		if ( '' === $body ) {
			return array(
				'status'   => 'unassigned',
				'approved' => false,
			);
		}

		$decoded = json_decode( $body, true );
		if ( is_array( $decoded ) ) {
			$has_g = isset( $decoded['g'] );
			$has_m = isset( $decoded['m'] ) && is_string( $decoded['m'] ) && '' !== $decoded['m'];
			$has_w = isset( $decoded['w'] ) && is_array( $decoded['w'] );

			if ( $has_g && $has_m && $has_w ) {
				return array(
					'status'   => 'assigned',
					'approved' => true,
				);
			}

			if ( array_key_exists( 'a', $decoded ) && false === $decoded['a'] ) {
				return array(
					'status'   => 'unassigned',
					'approved' => false,
				);
			}

			if ( ! empty( $decoded['a'] ) ) {
				return array(
					'status'   => 'unassigned',
					'approved' => true,
				);
			}
		}

		return array(
			'status'   => 'unassigned',
			'approved' => false,
		);
	}

	/**
	 * Check whether a post has a Materials heading (e.g., Materials, Supplies, What You Need).
	 *
	 * @param int $post_id Post ID.
	 * @return array{healthy: bool, status: string, label: string, message: string}
	 */
	public static function check_post_cart_health( $post_id ) {
		$missing_msg = __( 'A Materials list may be present, but we could not find a proper section for it. We recommend creating a section with one of the following headings: Materials, Supplies, or What You Need to display the widget in the expected place, or add the AutoKit widget directly ([my_autokit_widget]).', 'autokit-publisher-panel' );

		$post = get_post( absint( $post_id ) );
		if ( ! $post instanceof WP_Post ) {
			return array(
				'healthy'             => false,
				'status'              => 'warning',
				'label'               => __( 'Missing Materials Section', 'autokit-publisher-panel' ),
				'placement'           => 'none',
				'duplicate_placement' => false,
				'message'             => $missing_msg,
			);
		}

		$content         = (string) $post->post_content;
		$shortcode_count = preg_match_all( '/\[my_autokit_widget\b[^\]]*\]/i', $content );
		$block_count     = preg_match_all( '/<!--\s*wp:dmpp\/autokit-widget\b/i', $content );
		$placement_count = (int) $shortcode_count + (int) $block_count;

		if ( $placement_count > 0 ) {
			return array(
				'healthy'             => true,
				'status'              => 'healthy',
				'label'               => __( 'Healthy', 'autokit-publisher-panel' ),
				'placement'           => 'shortcode',
				'duplicate_placement' => ( $placement_count > 1 ),
				'message'             => __( 'Custom AutoKit widget placement ([my_autokit_widget]) detected in this post.', 'autokit-publisher-panel' ),
			);
		}

		$found = false;

		if ( '' !== trim( $content ) && preg_match_all( '/<h[1-6][^>]*>(.*?)<\/h[1-6]>/is', $content, $matches ) ) {
			$pattern = '/\b(materials?|supplies|what\s+you(?:\'ll|\x{2019}ll|\s+will)?\s+need|you(?:\'ll|\x{2019}ll|\s+will)?\s+need|things\s+you\s+need|what(?:\'|\x{2019})?s\s+needed|supply\s+list|materials?\s+list|tools?\s*(?:&|and)\s*materials?|yarn\s*(?:&|and)\s*(?:supplies|materials?)|equipment)\b/iu';
			foreach ( $matches[1] as $raw_heading ) {
				$heading_text = trim( html_entity_decode( wp_strip_all_tags( $raw_heading ), ENT_QUOTES, 'UTF-8' ) );
				if ( '' !== $heading_text && preg_match( $pattern, $heading_text ) ) {
					$found = true;
					break;
				}
			}
		}

		if ( $found ) {
			return array(
				'healthy'             => true,
				'status'              => 'healthy',
				'label'               => __( 'Healthy', 'autokit-publisher-panel' ),
				'placement'           => 'heading',
				'duplicate_placement' => false,
				'message'             => __( 'A Materials section was detected in this post.', 'autokit-publisher-panel' ),
			);
		}

		return array(
			'healthy'             => false,
			'status'              => 'warning',
			'label'               => __( 'Missing Materials Section', 'autokit-publisher-panel' ),
			'placement'           => 'none',
			'duplicate_placement' => false,
			'message'             => $missing_msg,
		);
	}

	/**
	 * Handle admin AJAX request to check cart status for a single post.
	 */
	public function ajax_check_cart_status() {
		check_ajax_referer( 'dmpp_posts_actions', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'You do not have permission to perform this action.', 'autokit-publisher-panel' ),
				),
				403
			);
		}

		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		if ( ! $this->validate_published_post_id( $post_id ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Invalid post selected.', 'autokit-publisher-panel' ),
				),
				400
			);
		}

		$result                = self::check_post_cart_status( $post_id, true );
		$result['preview_url'] = self::get_preview_url( $post_id );

		if ( 'unapproved' === $result['status'] ) {
			$result['locked'] = true;
		}

		if ( 'error' === $result['status'] ) {
			wp_send_json_error( $result );
		}

		wp_send_json_success( $result );
	}

	/**
	 * Handle admin AJAX request to start a slow background job for checking all tracked carts
	 * (including assigned posts) at a rate limit of 10 carts per 3 seconds.
	 */
	public function ajax_refresh_all_carts() {
		check_ajax_referer( 'dmpp_posts_actions', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'You do not have permission to perform this action.', 'autokit-publisher-panel' ),
				),
				403
			);
		}

		$existing_job = get_option( DMPP_OPTION_CART_JOB, array() );
		if ( is_array( $existing_job ) && isset( $existing_job['status'] ) && 'running' === $existing_job['status'] ) {
			wp_send_json_success( self::get_cart_check_job_status() );
		}

		$posts = self::get_tracked_posts( 500 );
		$queue = array();

		foreach ( $posts as $item ) {
			$queue[] = (int) $item['post_id'];
		}

		if ( empty( $queue ) ) {
			wp_send_json_success(
				array(
					'status'  => 'idle',
					'message' => __( 'No tracked posts found to check yet.', 'autokit-publisher-panel' ),
				)
			);
		}

		$job = array(
			'status'        => 'running',
			'queue'         => $queue,
			'total'         => count( $queue ),
			'processed'     => 0,
			'assigned'      => 0,
			'started_at'    => time(),
			'completed_at'  => 0,
			'last_batch_at' => 0,
		);

		update_option( DMPP_OPTION_CART_JOB, $job, false );

		wp_clear_scheduled_hook( 'dmpp_process_cart_check_batch' );
		wp_schedule_single_event( time(), 'dmpp_process_cart_check_batch' );
		spawn_cron();

		wp_send_json_success( self::get_cart_check_job_status() );
	}

	/**
	 * WP-Cron worker: checks up to 10 carts and schedules the next batch after 3 seconds.
	 * Stops immediately and locks the site if an unapproved response is encountered.
	 */
	public function process_cart_check_batch() {
		$job = get_option( DMPP_OPTION_CART_JOB, array() );
		if ( ! is_array( $job ) || empty( $job['status'] ) || 'running' !== $job['status'] ) {
			return;
		}

		if ( self::is_site_unapproved() ) {
			$job['status']       = 'stopped_unapproved';
			$job['queue']        = array();
			$job['completed_at'] = time();
			update_option( DMPP_OPTION_CART_JOB, $job, false );
			return;
		}

		$queue = isset( $job['queue'] ) && is_array( $job['queue'] ) ? array_values( $job['queue'] ) : array();
		if ( empty( $queue ) ) {
			$job['status']       = 'completed';
			$job['completed_at'] = time();
			update_option( DMPP_OPTION_CART_JOB, $job, false );
			return;
		}

		$batch = array_splice( $queue, 0, self::BATCH_SIZE );
		foreach ( $batch as $post_id ) {
			$result = self::check_post_cart_status( (int) $post_id, true );
			++$job['processed'];
			if ( 'assigned' === $result['status'] ) {
				++$job['assigned'];
			}
			if ( 'unapproved' === $result['status'] ) {
				$job['status']        = 'stopped_unapproved';
				$job['queue']         = array();
				$job['completed_at']  = time();
				$job['last_batch_at'] = time();
				update_option( DMPP_OPTION_CART_JOB, $job, false );
				self::set_site_unapproved();
				return;
			}
		}

		$job['queue']         = $queue;
		$job['last_batch_at'] = time();

		if ( ! empty( $queue ) ) {
			$job['status'] = 'running';
			update_option( DMPP_OPTION_CART_JOB, $job, false );
			wp_schedule_single_event( time() + self::BATCH_DELAY_SECONDS, 'dmpp_process_cart_check_batch' );
			spawn_cron();
		} else {
			$job['status']       = 'completed';
			$job['completed_at'] = time();
			update_option( DMPP_OPTION_CART_JOB, $job, false );
		}
	}

	/**
	 * Return the current background cart check job state and user-facing message.
	 *
	 * @return array{status: string, total: int, processed: int, assigned: int, message: string}
	 */
	public static function get_cart_check_job_status() {
		$job = get_option( DMPP_OPTION_CART_JOB, array() );
		if ( ! is_array( $job ) || empty( $job['status'] ) ) {
			return array(
				'status'    => 'idle',
				'total'     => 0,
				'processed' => 0,
				'assigned'  => 0,
				'message'   => '',
			);
		}

		$status    = (string) $job['status'];
		$total     = isset( $job['total'] ) ? (int) $job['total'] : 0;
		$processed = isset( $job['processed'] ) ? (int) $job['processed'] : 0;
		$assigned  = isset( $job['assigned'] ) ? (int) $job['assigned'] : 0;

		if ( 'running' === $status ) {
			return array(
				'status'    => 'running',
				'total'     => $total,
				'processed' => $processed,
				'assigned'  => $assigned,
				'message'   => sprintf(
					/* translators: 1: Processed post count. 2: Total post count. */
					__( 'Cart check in progress (%1$d of %2$d checked). This runs slowly in the background — please check back later.', 'autokit-publisher-panel' ),
					$processed,
					$total
				),
			);
		}

		if ( 'stopped_unapproved' === $status ) {
			return array(
				'status'    => 'stopped_unapproved',
				'total'     => $total,
				'processed' => $processed,
				'assigned'  => $assigned,
				'message'   => self::get_unapproved_notice_text(),
			);
		}

		if ( 'completed' === $status ) {
			return array(
				'status'    => 'completed',
				'total'     => $total,
				'processed' => $processed,
				'assigned'  => $assigned,
				'message'   => sprintf(
					/* translators: 1: Checked post count. 2: Newly assigned cart count. */
					__( 'Cart check job finished: checked %1$d posts and found %2$d assigned carts.', 'autokit-publisher-panel' ),
					$processed,
					$assigned
				),
			);
		}

		return array(
			'status'    => 'idle',
			'total'     => 0,
			'processed' => 0,
			'assigned'  => 0,
			'message'   => '',
		);
	}

	/**
	 * Handle admin AJAX request to poll the background cart check job status.
	 */
	public function ajax_cart_job_status() {
		check_ajax_referer( 'dmpp_posts_actions', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'You do not have permission to perform this action.', 'autokit-publisher-panel' ),
				),
				403
			);
		}

		wp_send_json_success( self::get_cart_check_job_status() );
	}

	/**
	 * Handle admin AJAX request to dismiss the completed cart check job notice.
	 */
	public function ajax_dismiss_cart_job() {
		check_ajax_referer( 'dmpp_posts_actions', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'You do not have permission to perform this action.', 'autokit-publisher-panel' ),
				),
				403
			);
		}

		delete_option( DMPP_OPTION_CART_JOB );
		wp_send_json_success();
	}

	/**
	 * Build the preview URL for a post when a cart is assigned.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	public static function get_preview_url( $post_id ) {
		return add_query_arg( 'dmpp_cart_preview', '1', get_permalink( $post_id ) );
	}

	/**
	 * Retrieve active posts along with cart status and cart health.
	 *
	 * @param int $limit Maximum number of posts to return.
	 * @return array
	 */
	public static function get_tracked_posts( $limit = 50 ) {
		$settings   = DMPP_Settings_Helper::get_settings();
		$post_types = DMPP_Settings_Helper::get_eligible_post_types();

		$query = new WP_Query(
			array(
				'post_type'      => $post_types,
				'post_status'    => 'publish',
				'posts_per_page' => absint( $limit ),
				'meta_key'       => DMPP_META_SCRIPT_LOADED, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'orderby'        => 'meta_value_num',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			)
		);

		$items = array();
		if ( $query->have_posts() ) {
			foreach ( $query->posts as $post ) {
				$post_id     = (int) $post->ID;
				$loaded_at   = (int) get_post_meta( $post_id, DMPP_META_SCRIPT_LOADED, true );
				$cart_status = (string) get_post_meta( $post_id, DMPP_META_CART_STATUS, true );
				$checked_at  = (int) get_post_meta( $post_id, DMPP_META_CART_CHECKED, true );
				$health      = self::check_post_cart_health( $post_id );

				$is_excluded = ( '1' === get_post_meta( $post_id, DMPP_META_DISABLE, true ) )
					|| DMPP_Settings_Helper::is_post_excluded_by_category( $post_id, $settings['excluded_categories'] )
					|| DMPP_Settings_Helper::is_post_excluded_by_rules( $post_id, $settings['excluded_urls'] );

				$items[] = array(
					'post_id'     => $post_id,
					'title'       => get_the_title( $post ),
					'permalink'   => get_permalink( $post_id ),
					'edit_link'   => get_edit_post_link( $post_id ),
					'preview_url' => self::get_preview_url( $post_id ),
					'loaded_at'   => $loaded_at,
					'cart_status' => '' !== $cart_status ? $cart_status : 'unchecked',
					'checked_at'  => $checked_at,
					'is_excluded' => $is_excluded,
					'health'      => $health,
				);
			}
		}

		return $items;
	}

	/**
	 * Compute aggregate totals for Dashboard and Cart Status summary cards.
	 *
	 * @return array{tracked_posts: int, assigned_carts: int, health_warnings: int}
	 */
	public static function get_tracking_summary() {
		$items           = self::get_tracked_posts( 200 );
		$assigned_count  = 0;
		$health_warnings = 0;

		foreach ( $items as $item ) {
			if ( 'assigned' === $item['cart_status'] ) {
				++$assigned_count;
			}
			if ( empty( $item['health']['healthy'] ) ) {
				++$health_warnings;
			}
		}

		return array(
			'tracked_posts'   => count( $items ),
			'assigned_carts'  => $assigned_count,
			'health_warnings' => $health_warnings,
		);
	}
}
