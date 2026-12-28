<?php
/**
 * Public-facing functionality of the plugin.
 *
 * @package DesignersMediaPublisherPanel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles front-end script enqueueing, script tag attributes, and post activity tracking.
 *
 * @since 2.1.0
 */
class DMPP_Public {

	/**
	 * Whether a custom widget placement has already been rendered on this request.
	 *
	 * @var bool
	 */
	private static $shortcode_rendered = false;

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
	 * Initialize the public handler.
	 *
	 * @param string $plugin_slug Plugin slug.
	 * @param string $version     Plugin version.
	 */
	public function __construct( $plugin_slug, $version ) {
		$this->plugin_slug = $plugin_slug;
		$this->version     = $version;
	}

	/**
	 * Enqueue the AutoKit front-end integration script and lightweight tracker
	 * on eligible single posts (guarded by the site-wide unapproved lock).
	 */
	public function enqueue_frontend_script() {
		if ( DMPP_Cart_Tracker::is_site_unapproved() ) {
			return;
		}

		if ( ! DMPP_Settings_Helper::should_load_frontend_script() ) {
			return;
		}

		$post_id = get_queried_object_id();
		if ( $post_id > 0 ) {
			DMPP_Cart_Tracker::record_script_load( $post_id );
		}

		wp_enqueue_script(
			'dmpp-auto-cart',
			DMPP_SCRIPT_URL,
			array(),
			$this->version,
			false
		);

		wp_enqueue_script(
			'dmpp-frontend-tracker',
			DMPP_PLUGIN_URL . 'assets/frontend.js',
			array(),
			$this->version,
			true
		);

		wp_localize_script(
			'dmpp-frontend-tracker',
			'dmppTrackerConfig',
			array(
				'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
				'trackLoadUrl' => esc_url_raw( rest_url( 'dmpp/v1/track-load' ) ),
				'postId'       => absint( $post_id ),
				'nonce'        => wp_create_nonce( 'dmpp_track_load' ),
			)
		);
	}

	/**
	 * Add required async, fetchpriority, and optimizer-exclusion attributes
	 * to the AutoKit loader script tag.
	 *
	 * @param string $tag    The `<script>` tag for the enqueued script.
	 * @param string $handle The script's registered handle.
	 * @param string $src    The script's source URL.
	 * @return string
	 */
	public function filter_script_tag( $tag, $handle, $src ) {
		if ( 'dmpp-auto-cart' !== $handle ) {
			return $tag;
		}

		if ( class_exists( 'WP_HTML_Tag_Processor' ) ) {
			$processor = new WP_HTML_Tag_Processor( $tag );
			if ( $processor->next_tag( 'script' ) ) {
				$processor->set_attribute( 'async', true );
				$processor->set_attribute( 'fetchpriority', 'low' );
				$processor->set_attribute( 'data-noptimize', '1' );
				return $processor->get_updated_html();
			}
		}

		return str_replace( ' src=', ' async fetchpriority="low" data-noptimize="1" src=', $tag );
	}

	/**
	 * Output a lightweight HTML comment in wp_head when debug mode is enabled
	 * and the current user is an administrator.
	 */
	public function maybe_render_debug_comment() {
		$settings = DMPP_Settings_Helper::get_settings();
		if ( empty( $settings['enable_debug_comment'] ) ) {
			return;
		}

		if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( DMPP_Cart_Tracker::is_site_unapproved() ) {
			$eligible = 'locked (unapproved)';
		} else {
			$eligible = DMPP_Settings_Helper::should_load_frontend_script() ? 'active' : 'skipped';
		}

		printf(
			"<!-- AutoKit Publisher Panel | status: %s -->\n",
			esc_html( $eligible )
		);
	}

	/**
	 * Register the [my_autokit_widget] shortcode and Gutenberg placement block.
	 */
	public function register_shortcodes_and_blocks() {
		add_shortcode( 'my_autokit_widget', array( $this, 'render_widget_shortcode' ) );

		if ( function_exists( 'register_block_type' ) ) {
			register_block_type(
				'dmpp/autokit-widget',
				array(
					'render_callback' => array( $this, 'render_widget_block' ),
				)
			);
		}
	}

	/**
	 * Render the [my_autokit_widget] placement div once per eligible post.
	 *
	 * @return string
	 */
	public function render_widget_shortcode() {
		if ( DMPP_Cart_Tracker::is_site_unapproved() || ! DMPP_Settings_Helper::should_load_frontend_script() ) {
			return '';
		}

		if ( self::$shortcode_rendered ) {
			return '';
		}

		self::$shortcode_rendered = true;

		return '<div id="autokit-widget-placeholder" class="dmpp-autokit-widget-placeholder" data-autokit-placement="shortcode"></div>';
	}

	/**
	 * Server-side render callback for the dmpp/autokit-widget block.
	 *
	 * @return string
	 */
	public function render_widget_block() {
		return $this->render_widget_shortcode();
	}
}
