<?php
/**
 * Uninstall routine. Removes data only when the site owner enabled "Delete all data".
 *
 * @package Foyerly
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Foyerly Pro shares this data. Never wipe it while Pro is still installed and active.
$foyerly_active = (array) get_option( 'active_plugins', array() );
if ( is_multisite() ) {
	$foyerly_active = array_merge( $foyerly_active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
}
foreach ( $foyerly_active as $foyerly_plugin ) {
	if ( 'foyerly.php' === basename( (string) $foyerly_plugin ) ) {
		return;
	}
}

$foyerly_settings = get_option( 'foyerly_settings', array() );

if ( empty( $foyerly_settings['delete_data'] ) ) {
	return;
}

/**
 * Delete every Foyerly record.
 *
 * @return void
 */
function foyerly_uninstall_delete_records() {
	$types = array( 'foyerly_project', 'foyerly_message', 'foyerly_file', 'foyerly_task', 'foyerly_invoice', 'foyerly_activity' );
	do {
		$ids = get_posts(
			array(
				'post_type'      => $types,
				'post_status'    => 'any',
				'posts_per_page' => 100,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		foreach ( $ids as $id ) {
			wp_delete_post( (int) $id, true );
		}
	} while ( $ids );
}
foyerly_uninstall_delete_records();

// Private files.
$foyerly_upload = wp_upload_dir();
$foyerly_dir    = trailingslashit( $foyerly_upload['basedir'] ) . 'foyerly-private';

if ( is_dir( $foyerly_dir ) ) {
	$foyerly_it = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $foyerly_dir, FilesystemIterator::SKIP_DOTS ),
		RecursiveIteratorIterator::CHILD_FIRST
	);
	foreach ( $foyerly_it as $foyerly_item ) {
		if ( $foyerly_item->isDir() ) {
			rmdir( $foyerly_item->getPathname() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
		} else {
			wp_delete_file( $foyerly_item->getPathname() );
		}
	}
	rmdir( $foyerly_dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
}

// Clients: delete only accounts that this plugin created and that hold nothing but the client role.
// Every other account keeps its data; only the plugin role and meta are removed.
foreach ( get_users(
	array(
		'role'       => 'foyerly_client',
		'fields'     => 'ID',
		'meta_key'   => 'foyerly_created', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		'meta_value' => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
	)
) as $foyerly_uid ) {
	$foyerly_user = get_userdata( (int) $foyerly_uid );
	if ( ! $foyerly_user || array( 'foyerly_client' ) !== array_values( (array) $foyerly_user->roles ) ) {
		continue;
	}
	// Skip any account that holds a capability beyond the client role's own.
	$foyerly_extra = false;
	foreach ( (array) $foyerly_user->allcaps as $foyerly_cap => $foyerly_granted ) {
		if ( $foyerly_granted && ! in_array( $foyerly_cap, array( 'read', 'foyerly_access', 'foyerly_client' ), true ) ) {
			$foyerly_extra = true;
			break;
		}
	}
	if ( $foyerly_extra ) {
		continue;
	}
	require_once ABSPATH . 'wp-admin/includes/user.php';
	wp_delete_user( (int) $foyerly_uid );
}
remove_role( 'foyerly_client' );
remove_role( 'foyerly_manager' );

$foyerly_admin = get_role( 'administrator' );
if ( $foyerly_admin ) {
	$foyerly_admin->remove_cap( 'manage_foyerly' );
}

$foyerly_page = (int) get_option( 'foyerly_portal_page' );
if ( $foyerly_page ) {
	wp_delete_post( $foyerly_page, true );
}

foreach ( array( 'foyerly_settings', 'foyerly_portal_page', 'foyerly_db_version', 'foyerly_invoice_sequence' ) as $foyerly_opt ) {
	delete_option( $foyerly_opt );
}

foreach ( array( 'foyerly_company', 'foyerly_phone', 'foyerly_onboarding', 'foyerly_onboarding_done', 'foyerly_hide_pro', 'foyerly_last_login' ) as $foyerly_meta ) {
	delete_metadata( 'user', 0, $foyerly_meta, '', true );
}
