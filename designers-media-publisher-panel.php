<?php
/**
 * The plugin bootstrap file.
 *
 * This file is read by WordPress to generate the plugin information in the plugin
 * admin area. This file also includes all of the dependencies used by the plugin,
 * registers the activation and deactivation functions, and defines a function
 * that starts the plugin.
 *
 * @link              https://dm.mycraftybasket.com/
 * @since             1.0.0
 * @package           DesignersMediaPublisherPanel
 *
 * @wordpress-plugin
 * Plugin Name:       AutoKit Shoppable Crochet Patterns
 * Plugin URI:        https://dm.mycraftybasket.com/
 * Description:       Integrate the AutoKit shoppable materials cart into your WordPress crochet pattern posts with simple controls, built-in page exclusions, cart status and health checks, and diagnostics.
 * Version:           2.2.2
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Designer's Media
 * Author URI:        https://dm.mycraftybasket.com/autokit-for-crochet-patterns/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       autokit-publisher-panel
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DMPP_VERSION', '2.2.2' );
define( 'DMPP_PLUGIN_FILE', __FILE__ );
define( 'DMPP_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'DMPP_PLUGIN_SLUG', 'dmpp-publisher-panel' );
define( 'DMPP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'DMPP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

define( 'DMPP_APPLICATION_URL', 'https://dm.mycraftybasket.com/auto-kit-onborading/' );
define( 'DMPP_PORTAL_URL', 'https://dm.mycraftybasket.com/pub-portal' );
define( 'DMPP_TERMS_URL', 'https://dm.mycraftybasket.com/terms' );
define( 'DMPP_PRIVACY_URL', 'https://dm.mycraftybasket.com/privacy-policy' );
define( 'DMPP_SCRIPT_URL', 'https://dmautocart.criazalblog.com/tags/dm_auto_cart.js' );
define( 'DMPP_CART_CHECK_URL', 'https://dmautocart.criazalblog.com/c' );

define( 'DMPP_OPTION_KEY', 'dmpp_settings' );
define( 'DMPP_OPTION_CART_JOB', 'dmpp_cart_check_job' );
define( 'DMPP_OPTION_SITE_UNAPPROVED', 'dmpp_site_unapproved' );
define( 'DMPP_OPTION_SITE_UNAPPROVED_AT', 'dmpp_site_unapproved_at' );
define( 'DMPP_OPTION_SITE_ONBOARDED', 'dmpp_site_onboarded' );
define( 'DMPP_META_DISABLE', '_dmpp_disable_autokit' );
define( 'DMPP_META_SCRIPT_LOADED', '_dmpp_script_loaded' );
define( 'DMPP_META_CART_STATUS', '_dmpp_cart_status' );
define( 'DMPP_META_CART_CHECKED', '_dmpp_cart_checked_at' );

/**
 * The code that runs during plugin activation.
 *
 * @param bool $network_wide Whether the plugin is being network activated.
 */
function dmpp_activate_plugin( $network_wide ) {
	require_once DMPP_PLUGIN_DIR . 'includes/class-dmpp-activator.php';
	DMPP_Activator::activate( $network_wide );
}

/**
 * The code that runs during plugin deactivation.
 */
function dmpp_deactivate_plugin() {
	require_once DMPP_PLUGIN_DIR . 'includes/class-dmpp-deactivator.php';
	DMPP_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'dmpp_activate_plugin' );
register_deactivation_hook( __FILE__, 'dmpp_deactivate_plugin' );

/**
 * The core plugin class that orchestrates admin-specific and public-facing hooks.
 */
require_once DMPP_PLUGIN_DIR . 'includes/class-dmpp.php';

/**
 * Begins execution of the plugin.
 *
 * @since 2.1.0
 */
function dmpp_run_plugin() {
	$plugin = new DMPP();
	$plugin->run();
}

dmpp_run_plugin();
