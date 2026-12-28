<?php
/**
 * The core plugin orchestrator class.
 *
 * @package DesignersMediaPublisherPanel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Defines dependencies, admin hooks, and public-facing hooks.
 *
 * @since 2.1.0
 */
class DMPP {

	/**
	 * Hook loader instance.
	 *
	 * @var DMPP_Loader
	 */
	protected $loader;

	/**
	 * Plugin slug.
	 *
	 * @var string
	 */
	protected $plugin_slug;

	/**
	 * Plugin version.
	 *
	 * @var string
	 */
	protected $version;

	/**
	 * Shared cart tracker instance.
	 *
	 * @var DMPP_Cart_Tracker
	 */
	protected $cart_tracker;

	/**
	 * Initialize the core plugin and register hooks.
	 */
	public function __construct() {
		$this->version     = defined( 'DMPP_VERSION' ) ? DMPP_VERSION : '2.2.2';
		$this->plugin_slug = defined( 'DMPP_PLUGIN_SLUG' ) ? DMPP_PLUGIN_SLUG : 'dmpp-publisher-panel';

		$this->load_dependencies();
		$this->define_admin_hooks();
		$this->define_public_hooks();
	}

	/**
	 * Load required plugin classes.
	 */
	private function load_dependencies() {
		require_once DMPP_PLUGIN_DIR . 'includes/class-dmpp-loader.php';
		require_once DMPP_PLUGIN_DIR . 'includes/class-dmpp-settings-helper.php';
		require_once DMPP_PLUGIN_DIR . 'includes/class-dmpp-diagnostics.php';
		require_once DMPP_PLUGIN_DIR . 'includes/class-dmpp-cart-tracker.php';

		require_once DMPP_PLUGIN_DIR . 'admin/class-dmpp-admin.php';
		require_once DMPP_PLUGIN_DIR . 'admin/class-dmpp-settings.php';
		require_once DMPP_PLUGIN_DIR . 'admin/class-dmpp-metabox.php';
		require_once DMPP_PLUGIN_DIR . 'admin/class-dmpp-renderer.php';

		require_once DMPP_PLUGIN_DIR . 'public/class-dmpp-public.php';

		$this->loader       = new DMPP_Loader();
		$this->cart_tracker = new DMPP_Cart_Tracker();
	}

	/**
	 * Register all hooks related to the WordPress admin area.
	 */
	private function define_admin_hooks() {
		$plugin_settings = new DMPP_Settings();
		$plugin_renderer = new DMPP_Renderer( $plugin_settings );
		$plugin_admin    = new DMPP_Admin( $this->plugin_slug, $this->version, $plugin_renderer );
		$plugin_metabox  = new DMPP_Metabox();
		$diagnostics     = new DMPP_Diagnostics();
		$cart_tracker    = $this->cart_tracker;

		// Admin menu, assets, activation redirect, and Plugins screen action links.
		$this->loader->add_action( 'admin_menu', $plugin_admin, 'register_admin_menu' );
		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_assets' );
		$this->loader->add_action( 'admin_init', $plugin_admin, 'maybe_redirect_after_activation', 20 );
		$this->loader->add_filter( 'plugin_action_links_' . DMPP_PLUGIN_BASENAME, $plugin_admin, 'add_plugin_action_links', 10, 2 );

		// Settings API and admin-post action handlers.
		$this->loader->add_action( 'admin_init', $plugin_settings, 'register_settings' );
		$this->loader->add_action( 'admin_post_dmpp_toggle_integration', $plugin_settings, 'handle_toggle_integration' );
		$this->loader->add_action( 'admin_post_dmpp_recheck_approval', $plugin_settings, 'handle_recheck_approval' );
		$this->loader->add_action( 'admin_post_dmpp_reset_settings', $plugin_settings, 'handle_reset_settings' );

		// Per-post editor meta box, Classic Editor placement button/warning, and Block Editor block.
		$this->loader->add_action( 'add_meta_boxes', $plugin_metabox, 'register_metabox' );
		$this->loader->add_action( 'save_post', $plugin_metabox, 'save_metabox' );
		$this->loader->add_action( 'admin_notices', $plugin_metabox, 'render_classic_editor_warning' );
		$this->loader->add_action( 'media_buttons', $plugin_metabox, 'render_classic_editor_button' );
		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_metabox, 'enqueue_classic_editor_assets' );
		$this->loader->add_action( 'enqueue_block_editor_assets', $plugin_metabox, 'enqueue_block_editor_assets' );

		// On-demand AJAX diagnostics and cart status checks.
		$this->loader->add_action( 'wp_ajax_dmpp_test_connection', $diagnostics, 'ajax_test_connection' );
		$this->loader->add_action( 'wp_ajax_dmpp_check_duplicates', $diagnostics, 'ajax_check_duplicates' );
		$this->loader->add_action( 'wp_ajax_dmpp_check_cart_status', $cart_tracker, 'ajax_check_cart_status' );
		$this->loader->add_action( 'wp_ajax_dmpp_refresh_all_carts', $cart_tracker, 'ajax_refresh_all_carts' );
		$this->loader->add_action( 'wp_ajax_dmpp_cart_job_status', $cart_tracker, 'ajax_cart_job_status' );
		$this->loader->add_action( 'wp_ajax_dmpp_dismiss_cart_job', $cart_tracker, 'ajax_dismiss_cart_job' );

		// Background batch job and daily 24-hour site status check.
		$this->loader->add_action( 'dmpp_process_cart_check_batch', $cart_tracker, 'process_cart_check_batch' );
		$this->loader->add_action( 'init', $cart_tracker, 'maybe_schedule_daily_check' );
		$this->loader->add_action( 'dmpp_daily_site_check', $cart_tracker, 'run_daily_site_check' );
	}

	/**
	 * Register all hooks related to the public-facing site.
	 */
	private function define_public_hooks() {
		$plugin_public = new DMPP_Public( $this->plugin_slug, $this->version );
		$cart_tracker  = $this->cart_tracker;

		$this->loader->add_action( 'rest_api_init', $cart_tracker, 'register_rest_routes' );
		$this->loader->add_action( 'wp_ajax_dmpp_track_load', $cart_tracker, 'ajax_track_load' );
		$this->loader->add_action( 'wp_ajax_nopriv_dmpp_track_load', $cart_tracker, 'ajax_track_load' );

		$this->loader->add_action( 'init', $plugin_public, 'register_shortcodes_and_blocks' );
		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_frontend_script' );
		$this->loader->add_filter( 'script_loader_tag', $plugin_public, 'filter_script_tag', 10, 3 );
		$this->loader->add_action( 'wp_head', $plugin_public, 'maybe_render_debug_comment', 99 );
	}

	/**
	 * Run the loader to execute all hooks with WordPress.
	 */
	public function run() {
		$this->loader->run();
	}
}
