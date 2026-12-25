<?php
/**
 * Plugin Name:       Mhr Foyerly - Client Portal
 * Description:       A private client area inside your own WordPress site. Share files, track projects and milestones, chat and assign tasks from one clean portal.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            MhrTheme
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       mhr-foyerly-client-portal
 * Domain Path:       /languages
 *
 * @package Foyerly
 */

defined( 'ABSPATH' ) || exit;

/**
 * Is the Pro edition active (or already loaded)?
 *
 * Both editions share class names and stored data, so only one may run.
 * The Pro plugin's main file is always called foyerly.php, whatever its folder.
 *
 * @return bool
 */
function foyerly_lite_pro_active() {
	if ( defined( 'FOYERLY_VERSION' ) || class_exists( 'Foyerly_Store', false ) ) {
		return true;
	}
	$active = (array) get_option( 'active_plugins', array() );
	if ( is_multisite() ) {
		$active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
	}
	foreach ( $active as $plugin ) {
		if ( 'foyerly.php' === basename( (string) $plugin ) ) {
			return true;
		}
	}
	return false;
}

/**
 * When the person activates Pro from the Plugins screen while Lite is on,
 * switch Lite off first and retry. Their projects, clients and settings are kept.
 *
 * @return void
 */
function foyerly_lite_hand_over() {
	global $pagenow;
	if ( 'plugins.php' !== $pagenow || ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$plugin = isset( $_GET['plugin'] ) ? sanitize_text_field( wp_unslash( $_GET['plugin'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$nonce  = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( 'activate' !== $action || 'foyerly.php' !== basename( $plugin ) || ! wp_verify_nonce( $nonce, 'activate-plugin_' . $plugin ) ) {
		return;
	}
	deactivate_plugins( plugin_basename( FOYERLY_LITE_FILE ), true );
	wp_safe_redirect(
		add_query_arg(
			array(
				'action'   => 'activate',
				'plugin'   => rawurlencode( $plugin ),
				'_wpnonce' => $nonce,
			),
			self_admin_url( 'plugins.php' )
		)
	);
	exit;
}

if ( foyerly_lite_pro_active() ) {
	/**
	 * Tell the admin why Lite stays idle.
	 *
	 * @return void
	 */
	function foyerly_lite_pro_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-info"><p>' . esc_html__( 'This plugin is switched off because the Pro version is active. Your projects, clients and settings are shared, so you can deactivate and delete this plugin.', 'mhr-foyerly-client-portal' ) . '</p></div>';
	}
	add_action( 'admin_notices', 'foyerly_lite_pro_notice' );
	return;
}

define( 'FOYERLY_VERSION', '1.0.0' );
define( 'FOYERLY_FILE', __FILE__ );
define( 'FOYERLY_LITE_FILE', __FILE__ );
define( 'FOYERLY_DIR', plugin_dir_path( __FILE__ ) );
define( 'FOYERLY_URL', plugin_dir_url( __FILE__ ) );
define( 'FOYERLY_DB_VERSION', '1' );
define( 'FOYERLY_PRO_URL', 'https://templatemonster.com/wordpress-plugins/586260.html' );
define( 'FOYERLY_DEMO_URL', 'https://mhrtheme.luknoxdevelopers.com/foyerly/' );

require_once FOYERLY_DIR . 'includes/class-foyerly-store.php';
require_once FOYERLY_DIR . 'includes/class-foyerly-install.php';
require_once FOYERLY_DIR . 'includes/class-foyerly-settings.php';
require_once FOYERLY_DIR . 'includes/class-foyerly-data.php';
require_once FOYERLY_DIR . 'includes/class-foyerly-files.php';
require_once FOYERLY_DIR . 'includes/class-foyerly-notify.php';
require_once FOYERLY_DIR . 'includes/class-foyerly-privacy.php';
require_once FOYERLY_DIR . 'includes/class-foyerly-rest.php';
require_once FOYERLY_DIR . 'includes/class-foyerly-i18n.php';
require_once FOYERLY_DIR . 'includes/class-foyerly-assets.php';
require_once FOYERLY_DIR . 'includes/class-foyerly-frontend.php';
require_once FOYERLY_DIR . 'includes/class-foyerly-admin.php';
require_once FOYERLY_DIR . 'includes/class-foyerly-review.php';

register_activation_hook( __FILE__, array( 'Foyerly_Install', 'activate' ) );
add_action( 'admin_init', 'foyerly_lite_hand_over', 1 );

if ( ! function_exists( 'foyerly_boot' ) ) {
	/**
	 * Boot the plugin.
	 *
	 * @return void
	 */
	function foyerly_boot() {
		add_action( 'init', array( 'Foyerly_Store', 'register' ) );
		Foyerly_Install::maybe_upgrade();
		Foyerly_Files::init();
		Foyerly_Privacy::init();
		Foyerly_Rest::init();
		Foyerly_Frontend::init();
		if ( is_admin() ) {
			Foyerly_Admin::init();
		}
	}
}
add_action( 'plugins_loaded', 'foyerly_boot' );
