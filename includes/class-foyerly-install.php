<?php
/**
 * Installation: roles, default page.
 *
 * @package Foyerly
 */

defined( 'ABSPATH' ) || exit;

/**
 * Installer.
 */
class Foyerly_Install {

	/**
	 * Run on activation.
	 *
	 * @return void
	 */
	public static function activate() {
		self::add_roles();
		self::create_portal_page();
		update_option( 'foyerly_db_version', FOYERLY_DB_VERSION );
		Foyerly_Files::ensure_storage();
	}

	/**
	 * Upgrade routine.
	 *
	 * @return void
	 */
	public static function maybe_upgrade() {
		if ( get_option( 'foyerly_db_version' ) !== FOYERLY_DB_VERSION ) {
			self::add_roles();
			update_option( 'foyerly_db_version', FOYERLY_DB_VERSION );
		}
	}

	/**
	 * Register roles and capabilities.
	 *
	 * @return void
	 */
	public static function add_roles() {
		add_role(
			'foyerly_client',
			__( 'Portal client', 'mhr-foyerly-client-portal' ),
			array(
				'read'           => true,
				'foyerly_access' => true,
			)
		);
		add_role(
			'foyerly_manager',
			__( 'Client manager', 'mhr-foyerly-client-portal' ),
			array(
				'read'           => true,
				'upload_files'   => false,
				'manage_foyerly' => true,
				'foyerly_access' => true,
			)
		);
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			$admin->add_cap( 'manage_foyerly' );
		}
	}

	/**
	 * Create the portal page if needed.
	 *
	 * @return void
	 */
	public static function create_portal_page() {
		$id = (int) get_option( 'foyerly_portal_page', 0 );
		if ( $id && get_post( $id ) && 'trash' !== get_post_status( $id ) ) {
			return;
		}
		$page_id = wp_insert_post(
			array(
				'post_title'   => __( 'Client Portal', 'mhr-foyerly-client-portal' ),
				'post_name'    => 'client-portal',
				'post_status'  => 'publish',
				'post_type'    => 'page',
				'post_content' => '<!-- wp:foyerly/portal /-->',
			)
		);
		if ( $page_id && ! is_wp_error( $page_id ) ) {
			update_option( 'foyerly_portal_page', (int) $page_id );
		}
	}
}
