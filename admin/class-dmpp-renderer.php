<?php
/**
 * Admin page and partial view renderer.
 *
 * @package DesignersMediaPublisherPanel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Coordinates rendering of the tabbed AutoKit admin interface and its separate partial pages.
 *
 * @since 2.1.0
 */
class DMPP_Renderer {

	/**
	 * Settings manager instance.
	 *
	 * @var DMPP_Settings
	 */
	private $settings_manager;

	/**
	 * Initialize the renderer.
	 *
	 * @param DMPP_Settings $settings_manager Settings manager instance.
	 */
	public function __construct( DMPP_Settings $settings_manager ) {
		$this->settings_manager = $settings_manager;
	}

	/**
	 * Render the default admin page (resolves active tab from query string).
	 */
	public function render_page() {
		$this->render_tab( '' );
	}

	/**
	 * Render the Cart Status submenu page.
	 */
	public function render_posts_page() {
		$this->render_tab( 'posts' );
	}

	/**
	 * Render the Widget Excludes submenu page.
	 */
	public function render_exclusions_page() {
		$this->render_tab( 'exclusions' );
	}

	/**
	 * Render the Diagnostics submenu page.
	 */
	public function render_diagnostics_page() {
		$this->render_tab( 'diagnostics' );
	}

	/**
	 * Render the Help & FAQ submenu page.
	 */
	public function render_faq_page() {
		$this->render_tab( 'faq' );
	}

	/**
	 * Render the requested admin tab using modular partial templates.
	 *
	 * @param string $forced_tab Optional forced tab slug.
	 */
	private function render_tab( $forced_tab ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'autokit-publisher-panel' ) );
		}

		$active_tab    = $this->settings_manager->get_active_tab( $forced_tab );
		$settings      = DMPP_Settings_Helper::get_settings();
		$is_unapproved = DMPP_Cart_Tracker::is_site_unapproved();
		$is_paused     = DMPP_Cart_Tracker::is_site_paused();
		$is_enabled    = ! $is_unapproved && ! empty( $settings['enabled'] );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status notice flag.
		$notice        = isset( $_GET['dmpp_notice'] ) ? sanitize_key( wp_unslash( $_GET['dmpp_notice'] ) ) : '';

		$partials_dir = DMPP_PLUGIN_DIR . 'admin/partials/';

		echo '<div class="wrap dmpp-wrap">';
		include $partials_dir . 'dmpp-admin-header.php';

		switch ( $active_tab ) {
			case 'posts':
				$tracked_posts    = DMPP_Cart_Tracker::get_tracked_posts( 50 );
				$tracking_summary = DMPP_Cart_Tracker::get_tracking_summary();
				$cart_job         = DMPP_Cart_Tracker::get_cart_check_job_status();
				include $partials_dir . 'dmpp-admin-posts.php';
				break;

			case 'exclusions':
				$categories = get_categories(
					array(
						'hide_empty' => false,
						'orderby'    => 'name',
						'order'      => 'ASC',
					)
				);
				include $partials_dir . 'dmpp-admin-exclusions.php';
				break;

			case 'diagnostics':
				$report = DMPP_Diagnostics::get_environment_report();
				include $partials_dir . 'dmpp-admin-diagnostics.php';
				break;

			case 'faq':
				include $partials_dir . 'dmpp-admin-faq.php';
				break;

			case 'dashboard':
			default:
				$report           = DMPP_Diagnostics::get_environment_report();
				$tracking_summary = DMPP_Cart_Tracker::get_tracking_summary();
				include $partials_dir . 'dmpp-admin-dashboard.php';
				break;
		}

		echo '</div>';
	}
}
