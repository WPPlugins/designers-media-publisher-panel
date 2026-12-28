<?php
/**
 * Diagnostics, connection checks, and duplicate integration detection.
 *
 * @package DesignersMediaPublisherPanel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles on-demand connectivity verification and environment diagnostics.
 *
 * @since 2.1.0
 */
class DMPP_Diagnostics {

	/**
	 * Handle on-demand AJAX connection check to the AutoKit service.
	 */
	public function ajax_test_connection() {
		check_ajax_referer( 'dmpp_test_connection', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'You do not have permission to run this check.', 'autokit-publisher-panel' ),
				),
				403
			);
		}

		$response = wp_remote_head(
			DMPP_SCRIPT_URL,
			array(
				'timeout'     => 8,
				'redirection' => 2,
			)
		);

		if ( is_wp_error( $response ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Unable to connect right now. Please try again in a moment.', 'autokit-publisher-panel' ),
				)
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code >= 200 && $code < 400 ) {
			if ( DMPP_Cart_Tracker::is_site_unapproved() ) {
				wp_send_json_error(
					array(
						'message' => __( 'Connection is working, but your site is not onboarded yet. Please start onboarding in the Publisher Portal.', 'autokit-publisher-panel' ),
					)
				);
			}

			$settings = DMPP_Settings_Helper::get_settings();
			if ( empty( $settings['enabled'] ) ) {
				wp_send_json_success(
					array(
						'message' => __( 'Connection to AutoKit is working. Enable JavaScript Integration on the Dashboard when you are ready.', 'autokit-publisher-panel' ),
					)
				);
			}

			wp_send_json_success(
				array(
					'message' => __( 'Connection to AutoKit is working properly.', 'autokit-publisher-panel' ),
				)
			);
		}

		wp_send_json_error(
			array(
				'message' => __( 'Unable to reach AutoKit right now. Please try again later.', 'autokit-publisher-panel' ),
			)
		);
	}

	/**
	 * Handle on-demand AJAX check for duplicate AutoKit integrations on a published post.
	 */
	public function ajax_check_duplicates() {
		check_ajax_referer( 'dmpp_check_duplicates', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'You do not have permission to run this check.', 'autokit-publisher-panel' ),
				),
				403
			);
		}

		$recent_posts = get_posts(
			array(
				'post_type'      => DMPP_Settings_Helper::get_eligible_post_types(),
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);

		if ( empty( $recent_posts ) ) {
			wp_send_json_success(
				array(
					'message' => __( 'No published posts found to inspect yet.', 'autokit-publisher-panel' ),
				)
			);
		}

		$post_url = get_permalink( $recent_posts[0] );
		$response = wp_remote_get(
			$post_url,
			array(
				'timeout'     => 10,
				'redirection' => 2,
			)
		);

		if ( is_wp_error( $response ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Could not inspect a sample post right now. Please try again.', 'autokit-publisher-panel' ),
				)
			);
		}

		$body  = (string) wp_remote_retrieve_body( $response );
		$count = substr_count( strtolower( $body ), 'dm_auto_cart.js' );

		if ( $count > 1 ) {
			wp_send_json_error(
				array(
					/* translators: %d: Number of AutoKit integration copies detected. */
					'message' => sprintf( __( 'Warning: %d copies of the AutoKit integration were detected on your latest post. Please remove any manual theme or header-plugin snippet.', 'autokit-publisher-panel' ), $count ),
				)
			);
		}

		if ( 1 === $count ) {
			wp_send_json_success(
				array(
					'message' => __( 'Clean! AutoKit is properly set up with no duplicates on your latest post.', 'autokit-publisher-panel' ),
				)
			);
		}

		wp_send_json_success(
			array(
				'message' => __( 'No duplicate integrations detected.', 'autokit-publisher-panel' ),
			)
		);
	}

	/**
	 * Gather environment and plugin status metrics for the Diagnostics page.
	 *
	 * @return array
	 */
	public static function get_environment_report() {
		global $wp_version;

		$settings = DMPP_Settings_Helper::get_settings();
		$theme    = wp_get_theme();

		$excluded_posts_query = new WP_Query(
			array(
				'post_type'      => DMPP_Settings_Helper::get_eligible_post_types(),
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'   => DMPP_META_DISABLE,
						'value' => '1',
					),
				),
			)
		);

		$url_rules = array_filter(
			array_map(
				'trim',
				preg_split( '/\r\n|\r|\n/', (string) $settings['excluded_urls'] )
			)
		);

		return array(
			'plugin_version'       => DMPP_VERSION,
			'wp_version'           => isset( $wp_version ) ? $wp_version : '',
			'php_version'          => PHP_VERSION,
			'active_theme'         => $theme->exists() ? $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ) : __( 'Unknown', 'autokit-publisher-panel' ),
			'site_url'             => home_url( '/' ),
			'integration_enabled'  => ! empty( $settings['enabled'] ),
			'site_unapproved'      => DMPP_Cart_Tracker::is_site_unapproved(),
			'url_exclusion_count'  => count( $url_rules ),
			'cat_exclusion_count'  => count( $settings['excluded_categories'] ),
			'post_exclusion_count' => (int) $excluded_posts_query->found_posts,
			'admin_widget_hidden'  => ! empty( $settings['disable_admin_widget'] ),
			'debug_comment'        => ! empty( $settings['enable_debug_comment'] ),
		);
	}
}
