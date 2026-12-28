<?php
/**
 * Fired during plugin activation.
 *
 * @package DesignersMediaPublisherPanel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once DMPP_PLUGIN_DIR . 'includes/class-dmpp-settings-helper.php';

/**
 * Handles plugin activation tasks.
 *
 * @since 2.1.0
 */
class DMPP_Activator {

	/**
	 * Initialize default options and schedule a one-time welcome redirect.
	 *
	 * @param bool $network_wide Whether the plugin is being network activated.
	 */
	public static function activate( $network_wide = false ) {
		if ( false === get_option( DMPP_OPTION_KEY, false ) ) {
			add_option( DMPP_OPTION_KEY, DMPP_Settings_Helper::get_default_settings() );
		}

		if ( ( is_multisite() && $network_wide ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checking WordPress core plugin activation action.
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';
		if ( 'activate' !== $action ) {
			return;
		}

		$user_id = get_current_user_id();
		if ( $user_id > 0 ) {
			set_transient( 'dmpp_activation_redirect_' . $user_id, 'yes', MINUTE_IN_SECONDS );
		}
	}
}
