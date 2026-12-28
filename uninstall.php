<?php
/**
 * Uninstall cleanup for AutoKit for Crochet Patterns — Publisher Panel.
 *
 * @package DesignersMediaPublisherPanel
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'dmpp_settings' );
delete_option( 'dmpp_cart_check_job' );
delete_option( 'dmpp_site_unapproved' );
delete_option( 'dmpp_site_unapproved_at' );
delete_option( 'dmpp_site_onboarded' );
wp_clear_scheduled_hook( 'dmpp_process_cart_check_batch' );
wp_clear_scheduled_hook( 'dmpp_daily_site_check' );

$dmpp_meta_keys = array(
	'_dmpp_disable_autokit',
	'_dmpp_script_loaded',
	'_dmpp_shop_clicks',
	'_dmpp_cart_status',
	'_dmpp_cart_site_id',
	'_dmpp_cart_version',
	'_dmpp_cart_checked_at',
);

foreach ( $dmpp_meta_keys as $dmpp_meta_key ) {
	delete_post_meta_by_key( $dmpp_meta_key );
}

$dmpp_user_ids = get_users(
	array(
		'fields' => 'ID',
		'number' => 100,
	)
);

if ( is_array( $dmpp_user_ids ) ) {
	foreach ( $dmpp_user_ids as $dmpp_user_id ) {
		delete_transient( 'dmpp_activation_redirect_' . absint( $dmpp_user_id ) );
	}
}
