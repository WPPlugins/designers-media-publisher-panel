<?php
/**
 * Admin settings registration and form action handlers.
 *
 * @package DesignersMediaPublisherPanel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles WordPress Settings API registration, tab routing, and admin-post actions.
 *
 * @since 2.1.0
 */
class DMPP_Settings {

	/**
	 * Allowed admin tabs.
	 *
	 * @var array
	 */
	private $allowed_tabs = array(
		'dashboard',
		'posts',
		'exclusions',
		'diagnostics',
		'faq',
	);

	/**
	 * Register plugin settings using the WordPress Settings API.
	 */
	public function register_settings() {
		register_setting(
			'dmpp_settings_group',
			DMPP_OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'DMPP_Settings_Helper', 'sanitize_settings' ),
				'default'           => DMPP_Settings_Helper::get_default_settings(),
			)
		);
	}

	/**
	 * Determine the active admin tab from the current page or query string.
	 *
	 * @param string $forced_tab Optional tab slug from a dedicated submenu callback.
	 * @return string
	 */
	public function get_active_tab( $forced_tab = '' ) {
		if ( '' !== $forced_tab && in_array( $forced_tab, $this->allowed_tabs, true ) ) {
			return $forced_tab;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation parameter.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$map  = array(
			'dmpp-posts'       => 'posts',
			'dmpp-exclusions'  => 'exclusions',
			'dmpp-diagnostics' => 'diagnostics',
			'dmpp-faq'         => 'faq',
		);
		if ( isset( $map[ $page ] ) ) {
			return $map[ $page ];
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation parameter.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'dashboard';
		return in_array( $tab, $this->allowed_tabs, true ) ? $tab : 'dashboard';
	}

	/**
	 * Redirect helper to a specific plugin tab with a notice query arg.
	 *
	 * @param string $tab    Target tab slug.
	 * @param string $notice Notice slug.
	 */
	private function redirect_with_notice( $tab, $notice ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'        => DMPP_PLUGIN_SLUG,
					'tab'         => $tab,
					'dmpp_notice' => $notice,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Handle Enable / Disable Integration toggle.
	 * Validates site status against a random eligible post before enabling integration.
	 */
	public function handle_toggle_integration() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'autokit-publisher-panel' ) );
		}

		check_admin_referer( 'dmpp_toggle_integration' );

		$settings = DMPP_Settings_Helper::get_settings();
		$desired  = isset( $_POST['dmpp_enable_state'] ) ? sanitize_key( wp_unslash( $_POST['dmpp_enable_state'] ) ) : '';

		if ( 'enable' === $desired ) {
			if ( DMPP_Cart_Tracker::is_site_unapproved() ) {
				$settings['enabled'] = false;
				update_option( DMPP_OPTION_KEY, $settings );
				$this->redirect_with_notice( 'dashboard', 'not_approved' );
			}

			$approval = DMPP_Cart_Tracker::verify_site_approval();
			if ( empty( $approval['approved'] ) ) {
				$settings['enabled'] = false;
				update_option( DMPP_OPTION_KEY, $settings );

				if ( 'error' === $approval['status'] ) {
					$notice = 'approval_error';
				} elseif ( 'no_posts' === $approval['status'] ) {
					$notice = 'no_posts';
				} else {
					$notice = 'not_approved';
				}

				$this->redirect_with_notice( 'dashboard', $notice );
			}

			$settings['enabled'] = true;
			$notice              = 'enabled';
		} else {
			$settings['enabled'] = false;
			$notice              = 'disabled';
		}

		update_option( DMPP_OPTION_KEY, DMPP_Settings_Helper::sanitize_settings( $settings ) );
		$this->redirect_with_notice( 'dashboard', $notice );
	}

	/**
	 * Handle Check Again action when the site is awaiting review.
	 * Immediately enables integration if the check succeeds.
	 */
	public function handle_recheck_approval() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'autokit-publisher-panel' ) );
		}

		check_admin_referer( 'dmpp_recheck_approval' );

		$approval = DMPP_Cart_Tracker::verify_site_approval();

		if ( ! empty( $approval['approved'] ) ) {
			$settings            = DMPP_Settings_Helper::get_settings();
			$settings['enabled'] = true;
			update_option( DMPP_OPTION_KEY, DMPP_Settings_Helper::sanitize_settings( $settings ) );
			$this->redirect_with_notice( 'dashboard', 'recheck_approved' );
		}

		if ( 'error' === $approval['status'] ) {
			$this->redirect_with_notice( 'dashboard', 'approval_error' );
		}

		if ( 'no_posts' === $approval['status'] ) {
			$this->redirect_with_notice( 'dashboard', 'no_posts' );
		}

		$this->redirect_with_notice( 'dashboard', 'not_approved' );
	}

	/**
	 * Handle resetting plugin settings back to safe defaults.
	 */
	public function handle_reset_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'autokit-publisher-panel' ) );
		}

		check_admin_referer( 'dmpp_reset_settings' );

		update_option( DMPP_OPTION_KEY, DMPP_Settings_Helper::get_default_settings() );
		$this->redirect_with_notice( 'diagnostics', 'reset' );
	}
}
