<?php
/**
 * Fired during plugin deactivation.
 *
 * @package DesignersMediaPublisherPanel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles plugin deactivation cleanup without removing user settings.
 *
 * @since 2.1.0
 */
class DMPP_Deactivator {

	/**
	 * Clear temporary transients and scheduled cart check events on deactivation.
	 */
	public static function deactivate() {
		$user_id = get_current_user_id();
		if ( $user_id > 0 ) {
			delete_transient( 'dmpp_activation_redirect_' . $user_id );
		}

		wp_clear_scheduled_hook( 'dmpp_process_cart_check_batch' );
		wp_clear_scheduled_hook( 'dmpp_daily_site_check' );
	}
}
