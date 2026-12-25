<?php
/**
 * Private file storage and secure downloads.
 *
 * @package Foyerly
 */

defined( 'ABSPATH' ) || exit;

/**
 * Files are stored outside public reach and streamed after a permission check.
 */
class Foyerly_Files {

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_download' ) );
	}

	/**
	 * Base storage directory.
	 *
	 * @return string
	 */
	public static function base_dir() {
		$upload = wp_upload_dir( null, false );
		return trailingslashit( $upload['basedir'] ) . 'foyerly-private';
	}

	/**
	 * Create the storage folder with protection files.
	 *
	 * @return void
	 */
	public static function ensure_storage() {
		$dir = self::base_dir();
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
		}
		if ( ! is_dir( $dir ) ) {
			return;
		}
		$guards = array(
			'index.php'  => "<?php\n// Silence is golden.\n",
			'.htaccess'  => "Options -Indexes\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\n",
			'web.config' => "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<configuration><system.webServer><authorization><deny users=\"*\" /></authorization></system.webServer></configuration>\n",
		);
		foreach ( $guards as $name => $content ) {
			$path = $dir . '/' . $name;
			if ( ! file_exists( $path ) ) {
				file_put_contents( $path, $content ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			}
		}
	}

	/**
	 * Folder for one project.
	 *
	 * @param int $project_id Project.
	 * @return string
	 */
	public static function project_dir( $project_id ) {
		return self::base_dir() . '/p' . (int) $project_id;
	}

	/**
	 * Signed download URL.
	 *
	 * @param int $file_id File.
	 * @return string
	 */
	public static function download_url( $file_id ) {
		return add_query_arg(
			array(
				'foyerly_file' => (int) $file_id,
				'_wpnonce'     => wp_create_nonce( 'foyerly_file_' . (int) $file_id ),
			),
			home_url( '/' )
		);
	}

	/**
	 * Maximum upload size in bytes.
	 *
	 * @return int
	 */
	public static function max_bytes() {
		$setting = (int) Foyerly_Settings::get( 'max_upload_mb' ) * MB_IN_BYTES;
		return min( $setting, (int) wp_max_upload_size() );
	}

	/**
	 * Extensions that are never accepted.
	 *
	 * @return string[]
	 */
	public static function blocked_extensions() {
		return apply_filters(
			'foyerly_blocked_extensions',
			array( 'php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'php8', 'pht', 'exe', 'msi', 'bat', 'cmd', 'com', 'sh', 'cgi', 'pl', 'py', 'jsp', 'asp', 'aspx', 'htaccess', 'js', 'jar', 'vbs', 'scr', 'dll', 'swf' )
		);
	}

	/**
	 * Store an uploaded file.
	 *
	 * @param int   $project_id Project.
	 * @param int   $user_id    Uploader.
	 * @param array $upload     Entry of $_FILES.
	 * @return array|WP_Error Serialized file.
	 */
	public static function store_upload( $project_id, $user_id, $upload ) {
		if ( empty( $upload['tmp_name'] ) || ! isset( $upload['error'] ) ) {
			return new WP_Error( 'foyerly_no_file', __( 'No file was received.', 'mhr-foyerly-client-portal' ), array( 'status' => 400 ) );
		}
		if ( UPLOAD_ERR_OK !== (int) $upload['error'] ) {
			return new WP_Error( 'foyerly_upload_error', __( 'The upload failed. The file may be larger than the server allows.', 'mhr-foyerly-client-portal' ), array( 'status' => 400 ) );
		}
		if ( ! is_uploaded_file( $upload['tmp_name'] ) ) {
			return new WP_Error( 'foyerly_not_uploaded', __( 'Invalid upload.', 'mhr-foyerly-client-portal' ), array( 'status' => 400 ) );
		}
		$size = (int) $upload['size'];
		if ( $size <= 0 ) {
			return new WP_Error( 'foyerly_empty_file', __( 'The file is empty.', 'mhr-foyerly-client-portal' ), array( 'status' => 400 ) );
		}
		if ( $size > self::max_bytes() ) {
			/* translators: %s: size such as 25 MB */
			return new WP_Error( 'foyerly_too_big', sprintf( __( 'This file is too large. The limit is %s.', 'mhr-foyerly-client-portal' ), size_format( self::max_bytes() ) ), array( 'status' => 413 ) );
		}

		$name = sanitize_file_name( wp_unslash( $upload['name'] ) );
		if ( '' === $name ) {
			$name = 'file';
		}
		$parts = explode( '.', strtolower( $name ) );
		array_shift( $parts );
		foreach ( $parts as $part ) {
			if ( in_array( $part, self::blocked_extensions(), true ) ) {
				return new WP_Error( 'foyerly_type', __( 'This file type is not allowed.', 'mhr-foyerly-client-portal' ), array( 'status' => 415 ) );
			}
		}
		$check = wp_check_filetype_and_ext( $upload['tmp_name'], $name );
		if ( empty( $check['type'] ) ) {
			$mimes = apply_filters( 'foyerly_allowed_mimes', get_allowed_mime_types() );
			$ft    = wp_check_filetype( $name, $mimes );
			if ( empty( $ft['type'] ) ) {
				return new WP_Error( 'foyerly_type', __( 'This file type is not allowed.', 'mhr-foyerly-client-portal' ), array( 'status' => 415 ) );
			}
			$check['type'] = $ft['type'];
		}

		self::ensure_storage();
		$dir = self::project_dir( $project_id );
		if ( ! wp_mkdir_p( $dir ) ) {
			return new WP_Error( 'foyerly_storage', __( 'The storage folder could not be created.', 'mhr-foyerly-client-portal' ), array( 'status' => 500 ) );
		}
		$stored = wp_generate_password( 28, false, false ) . '.dat';

		$to_private = static function ( $dirs ) use ( $dir ) {
			$dirs['path']    = $dir;
			$dirs['basedir'] = $dir;
			$dirs['subdir']  = '';
			$dirs['url']     = '';
			$dirs['baseurl'] = '';
			$dirs['error']   = false;
			return $dirs;
		};
		add_filter( 'upload_dir', $to_private, 99 );
		if ( ! function_exists( 'wp_handle_upload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		$incoming = array(
			'name'     => $upload['name'],
			'type'     => $check['type'],
			'tmp_name' => $upload['tmp_name'],
			'error'    => (int) $upload['error'],
			'size'     => $size,
		);
		$moved    = wp_handle_upload(
			$incoming,
			array(
				'test_form'                => false,
				'test_type'                => false,
				'unique_filename_callback' => static function () use ( $stored ) {
					return $stored;
				},
			)
		);
		remove_filter( 'upload_dir', $to_private, 99 );
		if ( ! is_array( $moved ) || ! empty( $moved['error'] ) || ! file_exists( $dir . '/' . $stored ) ) {
			return new WP_Error( 'foyerly_storage', __( 'The file could not be saved.', 'mhr-foyerly-client-portal' ), array( 'status' => 500 ) );
		}

		$id = Foyerly_Store::insert(
			'file',
			array(
				'project_id'  => (int) $project_id,
				'user_id'     => (int) $user_id,
				'name'        => $name,
				'stored_name' => $stored,
				'size'        => $size,
				'mime'        => $check['type'],
				'created_at'  => Foyerly_Data::now(),
			)
		);
		Foyerly_Data::log( $project_id, $user_id, 'file', sprintf( /* translators: %s: file name */ __( 'Uploaded "%s"', 'mhr-foyerly-client-portal' ), $name ) );
		do_action( 'foyerly_file_added', $id, $project_id, $user_id );
		return Foyerly_Data::serialize_file( Foyerly_Data::get_file_row( $id ) );
	}

	/**
	 * Delete a stored file and its row.
	 *
	 * @param int $file_id File.
	 * @return void
	 */
	public static function delete_stored( $file_id ) {
		$row = Foyerly_Data::get_file_row( $file_id );
		if ( ! $row ) {
			return;
		}
		$path = self::project_dir( $row->project_id ) . '/' . basename( $row->stored_name );
		if ( is_file( $path ) ) {
			wp_delete_file( $path );
		}
		Foyerly_Store::remove( 'file', (int) $file_id );
	}

	/**
	 * Remove a project's folder.
	 *
	 * @param int $project_id Project.
	 * @return void
	 */
	public static function remove_project_dir( $project_id ) {
		$dir = self::project_dir( $project_id );
		if ( is_dir( $dir ) ) {
			foreach ( (array) glob( $dir . '/*' ) as $f ) {
				if ( is_file( $f ) ) {
					wp_delete_file( $f );
				}
			}
			@rmdir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
		}
	}

	/**
	 * Stream a file when asked.
	 *
	 * @return void
	 */
	public static function maybe_download() {
		if ( ! isset( $_GET['foyerly_file'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$id = absint( wp_unslash( $_GET['foyerly_file'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'foyerly_file_' . $id ) ) {
			wp_die( esc_html__( 'This download link has expired. Please reload the page and try again.', 'mhr-foyerly-client-portal' ), '', array( 'response' => 403 ) );
		}
		if ( ! is_user_logged_in() ) {
			auth_redirect();
		}
		$row = Foyerly_Data::get_file_row( $id );
		if ( ! $row || ! Foyerly_Data::can_access( $row->project_id ) ) {
			wp_die( esc_html__( 'File not found.', 'mhr-foyerly-client-portal' ), '', array( 'response' => 404 ) );
		}
		$path = self::project_dir( $row->project_id ) . '/' . basename( $row->stored_name );
		if ( ! is_file( $path ) ) {
			wp_die( esc_html__( 'File not found.', 'mhr-foyerly-client-portal' ), '', array( 'response' => 404 ) );
		}

		$inline_ok = in_array( $row->mime, array( 'application/pdf', 'image/png', 'image/jpeg', 'image/gif', 'image/webp' ), true );
		$inline    = $inline_ok && isset( $_GET['view'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$filename  = str_replace( array( '"', "\r", "\n" ), '', $row->name );

		nocache_headers();
		while ( ob_get_level() ) {
			ob_end_clean();
		}
		header( 'Content-Type: ' . ( $inline_ok ? $row->mime : 'application/octet-stream' ) );
		header( 'Content-Length: ' . filesize( $path ) );
		header( 'Content-Disposition: ' . ( $inline ? 'inline' : 'attachment' ) . '; filename="' . $filename . '"; filename*=UTF-8\'\'' . rawurlencode( $row->name ) );
		header( 'X-Content-Type-Options: nosniff' );
		header( "Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; sandbox" );
		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
		exit;
	}
}
