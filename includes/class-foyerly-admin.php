<?php
/**
 * Admin screens.
 *
 * @package Foyerly
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the admin menu. The screens themselves are drawn by the app script.
 */
class Foyerly_Admin {

	/**
	 * Admin page hook suffixes.
	 *
	 * @var string[]
	 */
	private static $hooks = array();

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( FOYERLY_FILE ), array( __CLASS__, 'action_links' ) );
		add_action( 'in_admin_header', array( __CLASS__, 'quiet_notices' ), 1000 );
	}

	/**
	 * Is this one of our screens?
	 *
	 * @return bool
	 */
	private static function on_our_screen() {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return 0 === strpos( $page, 'mhr-foyerly-client-portal' );
	}

	/**
	 * Register menu.
	 *
	 * @return void
	 */
	public static function menu() {
		$icon = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#a7aaad" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z"/><path d="M19 16.5l.7 1.8 1.8.7-1.8.7-.7 1.8-.7-1.8-1.8-.7 1.8-.7z"/></svg>' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode

		self::$hooks[] = add_menu_page( __( 'Mhr Foyerly', 'mhr-foyerly-client-portal' ), __( 'Mhr Foyerly', 'mhr-foyerly-client-portal' ), 'manage_foyerly', 'foyerly', array( __CLASS__, 'page_dashboard' ), $icon, 26 );
		self::$hooks[] = add_submenu_page( 'foyerly', __( 'Dashboard', 'mhr-foyerly-client-portal' ), __( 'Dashboard', 'mhr-foyerly-client-portal' ), 'manage_foyerly', 'foyerly', array( __CLASS__, 'page_dashboard' ) );
		self::$hooks[] = add_submenu_page( 'foyerly', __( 'Projects', 'mhr-foyerly-client-portal' ), __( 'Projects', 'mhr-foyerly-client-portal' ), 'manage_foyerly', 'foyerly-projects', array( __CLASS__, 'page_projects' ) );
		self::$hooks[] = add_submenu_page( 'foyerly', __( 'Clients', 'mhr-foyerly-client-portal' ), __( 'Clients', 'mhr-foyerly-client-portal' ), 'manage_foyerly', 'foyerly-clients', array( __CLASS__, 'page_clients' ) );
		self::$hooks[] = add_submenu_page( 'foyerly', __( 'Settings', 'mhr-foyerly-client-portal' ), __( 'Settings', 'mhr-foyerly-client-portal' ), 'manage_foyerly', 'foyerly-settings', array( __CLASS__, 'page_settings' ) );
	}

	/**
	 * Add a class to the admin body.
	 *
	 * @param string $classes Classes.
	 * @return string
	 */
	public static function body_class( $classes ) {
		return self::on_our_screen() ? $classes . ' foyerly-admin' : $classes;
	}

	/**
	 * Hide foreign admin notices on our screens for a clean workspace.
	 *
	 * @return void
	 */
	public static function quiet_notices() {
		if ( self::on_our_screen() ) {
			remove_all_actions( 'admin_notices' );
			remove_all_actions( 'all_admin_notices' );
		}
	}

	/**
	 * Plugin list links.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=foyerly-settings' ) ) . '">' . esc_html__( 'Settings', 'mhr-foyerly-client-portal' ) . '</a>' );
		$links[] = '<a href="' . esc_url( FOYERLY_PRO_URL ) . '" target="_blank" rel="noopener noreferrer" style="font-weight:600;">' . esc_html__( 'Get Pro', 'mhr-foyerly-client-portal' ) . '</a>';
		return $links;
	}

	/**
	 * Draw a screen.
	 *
	 * @param string $view View name.
	 * @return void
	 */
	private static function screen( $view ) {
		$open = isset( $_GET['project'] ) ? absint( wp_unslash( $_GET['project'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'settings' === $view ) {
			wp_enqueue_media();
		}
		echo '<div class="wrap foyerly-wrap"><h1 class="screen-reader-text">' . esc_html__( 'Mhr Foyerly', 'mhr-foyerly-client-portal' ) . '</h1>';
		echo Foyerly_Assets::container( 'staff', $view, 'projects' === $view ? $open : 0, 'pln pln-admin', __( 'Please turn on JavaScript to use Foyerly.', 'mhr-foyerly-client-portal' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in container().
		echo '</div>';
	}

	/**
	 * Dashboard screen.
	 *
	 * @return void
	 */
	public static function page_dashboard() {
		self::screen( 'dashboard' );
	}

	/**
	 * Projects screen.
	 *
	 * @return void
	 */
	public static function page_projects() {
		self::screen( 'projects' );
	}

	/**
	 * Clients screen.
	 *
	 * @return void
	 */
	public static function page_clients() {
		self::screen( 'clients' );
	}

	/**
	 * Settings screen.
	 *
	 * @return void
	 */
	public static function page_settings() {
		self::screen( 'settings' );
	}
}
