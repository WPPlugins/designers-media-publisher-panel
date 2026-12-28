<?php
/**
 * Admin-specific functionality of the plugin.
 *
 * @package DesignersMediaPublisherPanel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers admin menus, submenus, assets, action links, and activation redirect.
 *
 * @since 2.1.0
 */
class DMPP_Admin {

	/**
	 * Plugin slug.
	 *
	 * @var string
	 */
	private $plugin_slug;

	/**
	 * Plugin version.
	 *
	 * @var string
	 */
	private $version;

	/**
	 * Admin page renderer instance.
	 *
	 * @var DMPP_Renderer
	 */
	private $renderer;

	/**
	 * Registered admin page hook suffixes.
	 *
	 * @var array
	 */
	private $page_hooks = array();

	/**
	 * Initialize the admin controller.
	 *
	 * @param string        $plugin_slug Plugin slug.
	 * @param string        $version     Plugin version.
	 * @param DMPP_Renderer $renderer    Admin UI renderer.
	 */
	public function __construct( $plugin_slug, $version, DMPP_Renderer $renderer ) {
		$this->plugin_slug = $plugin_slug;
		$this->version     = $version;
		$this->renderer    = $renderer;
	}

	/**
	 * Register the top-level AutoKit menu and dedicated submenu pages.
	 */
	public function register_admin_menu() {
		$this->page_hooks[] = add_menu_page(
			__( 'AutoKit Settings', 'autokit-publisher-panel' ),
			__( 'AutoKit', 'autokit-publisher-panel' ),
			'manage_options',
			$this->plugin_slug,
			array( $this->renderer, 'render_page' ),
			'dashicons-cart',
			58
		);

		$this->page_hooks[] = add_submenu_page(
			$this->plugin_slug,
			__( 'AutoKit Dashboard', 'autokit-publisher-panel' ),
			__( 'Dashboard', 'autokit-publisher-panel' ),
			'manage_options',
			$this->plugin_slug,
			array( $this->renderer, 'render_page' )
		);

		$this->page_hooks[] = add_submenu_page(
			$this->plugin_slug,
			__( 'Cart Status', 'autokit-publisher-panel' ),
			__( 'Cart Status', 'autokit-publisher-panel' ),
			'manage_options',
			'dmpp-posts',
			array( $this->renderer, 'render_posts_page' )
		);

		$this->page_hooks[] = add_submenu_page(
			$this->plugin_slug,
			__( 'Widget Excludes', 'autokit-publisher-panel' ),
			__( 'Widget Excludes', 'autokit-publisher-panel' ),
			'manage_options',
			'dmpp-exclusions',
			array( $this->renderer, 'render_exclusions_page' )
		);

		$this->page_hooks[] = add_submenu_page(
			$this->plugin_slug,
			__( 'AutoKit Diagnostics', 'autokit-publisher-panel' ),
			__( 'Diagnostics', 'autokit-publisher-panel' ),
			'manage_options',
			'dmpp-diagnostics',
			array( $this->renderer, 'render_diagnostics_page' )
		);

		$this->page_hooks[] = add_submenu_page(
			$this->plugin_slug,
			__( 'Help & FAQ', 'autokit-publisher-panel' ),
			__( 'Help & FAQ', 'autokit-publisher-panel' ),
			'manage_options',
			'dmpp-faq',
			array( $this->renderer, 'render_faq_page' )
		);
	}

	/**
	 * Load admin CSS and JS only on AutoKit admin screens.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 */
	public function enqueue_assets( $hook_suffix ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only page slug check for asset scoping.
		$current_page  = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$allowed_pages = array(
			$this->plugin_slug,
			'dmpp-posts',
			'dmpp-exclusions',
			'dmpp-diagnostics',
			'dmpp-faq',
		);

		if ( ! in_array( $hook_suffix, $this->page_hooks, true ) && ! in_array( $current_page, $allowed_pages, true ) ) {
			return;
		}

		wp_enqueue_style(
			'dmpp-admin',
			DMPP_PLUGIN_URL . 'assets/admin.css',
			array(),
			$this->version
		);

		wp_enqueue_script(
			'dmpp-admin',
			DMPP_PLUGIN_URL . 'assets/admin.js',
			array(),
			$this->version,
			true
		);

		wp_localize_script(
			'dmpp-admin',
			'dmppAdminConfig',
			array(
				'ajaxUrl'           => admin_url( 'admin-ajax.php' ),
				'nonce'             => wp_create_nonce( 'dmpp_test_connection' ),
				'duplicatesNonce'   => wp_create_nonce( 'dmpp_check_duplicates' ),
				'postsNonce'        => wp_create_nonce( 'dmpp_posts_actions' ),
				'checkingText'      => __( 'Checking connection...', 'autokit-publisher-panel' ),
				'checkingDupText'   => __( 'Scanning latest post...', 'autokit-publisher-panel' ),
				'checkingCartText'  => __( 'Checking...', 'autokit-publisher-panel' ),
				'refreshingAllText' => __( 'Starting background cart check...', 'autokit-publisher-panel' ),
				'assignedText'      => __( 'Assigned', 'autokit-publisher-panel' ),
				'unassignedText'    => __( 'Not Assigned', 'autokit-publisher-panel' ),
				'unapprovedText'    => __( 'Not Onboarded', 'autokit-publisher-panel' ),
				'previewText'       => __( 'Preview Cart', 'autokit-publisher-panel' ),
				'errorText'         => __( 'Unable to complete the request. Please try again.', 'autokit-publisher-panel' ),
				'copiedText'        => __( 'Copied!', 'autokit-publisher-panel' ),
			)
		);
	}

	/**
	 * Perform the one-time welcome redirect after a single plugin activation.
	 */
	public function maybe_redirect_after_activation() {
		if (
			! is_admin() ||
			is_network_admin() ||
			wp_doing_ajax() ||
			( defined( 'REST_REQUEST' ) && REST_REQUEST ) ||
			( defined( 'WP_CLI' ) && WP_CLI ) ||
			! current_user_can( 'manage_options' )
		) {
			return;
		}

		$transient = 'dmpp_activation_redirect_' . get_current_user_id();
		if ( 'yes' !== get_transient( $transient ) ) {
			return;
		}

		delete_transient( $transient );
		wp_safe_redirect( admin_url( 'admin.php?page=' . $this->plugin_slug ) );
		exit;
	}

	/**
	 * Add shortcut links to the Plugins screen.
	 *
	 * @param array  $links Existing action links.
	 * @param string $file  Plugin file path relative to the plugins directory.
	 * @return array
	 */
	public function add_plugin_action_links( $links, $file ) {
		if ( DMPP_PLUGIN_BASENAME !== $file ) {
			return $links;
		}

		$settings_link = sprintf(
			'<a href="%1$s">%2$s</a>',
			esc_url( admin_url( 'admin.php?page=' . $this->plugin_slug ) ),
			esc_html__( 'Settings', 'autokit-publisher-panel' )
		);

		$portal_link = sprintf(
			'<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
			esc_url( DMPP_PORTAL_URL ),
			esc_html__( 'Publisher Portal', 'autokit-publisher-panel' )
		);

		array_unshift( $links, $settings_link, $portal_link );
		return $links;
	}
}
