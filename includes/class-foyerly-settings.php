<?php
/**
 * Plugin settings.
 *
 * @package Foyerly
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings storage and sanitising.
 */
class Foyerly_Settings {

	const OPTION = 'foyerly_settings';

	/**
	 * Default values.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'brand_name'     => get_bloginfo( 'name' ),
			'logo_url'       => '',
			'accent'         => '#5b5bf0',
			'welcome'        => __( 'Everything for your project lives here: files, messages and tasks.', 'mhr-foyerly-client-portal' ),
			'allow_uploads'  => 1,
			'allow_messages' => 1,
			'max_upload_mb'  => 25,
			'hide_admin_bar' => 1,
			'use_avatars'    => 0,
			'block_admin'    => 1,
			'delete_data'    => 0,
		);
	}

	/**
	 * Get all settings.
	 *
	 * @return array
	 */
	public static function all() {
		$saved = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return array_merge( self::defaults(), $saved );
	}

	/**
	 * Get one setting.
	 *
	 * @param string $key Key.
	 * @return mixed
	 */
	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * Sanitise and save.
	 *
	 * @param array $input Raw input.
	 * @return array Saved values.
	 */
	public static function save( $input ) {
		$d   = self::defaults();
		$out = array();

		$out['brand_name']     = sanitize_text_field( isset( $input['brand_name'] ) ? $input['brand_name'] : $d['brand_name'] );
		$out['logo_url']       = isset( $input['logo_url'] ) ? esc_url_raw( $input['logo_url'] ) : '';
		$accent                = isset( $input['accent'] ) ? sanitize_hex_color( $input['accent'] ) : '';
		$out['accent']         = $accent ? $accent : $d['accent'];
		$out['welcome']        = sanitize_text_field( isset( $input['welcome'] ) ? $input['welcome'] : '' );
		$out['allow_uploads']  = empty( $input['allow_uploads'] ) ? 0 : 1;
		$out['allow_messages'] = empty( $input['allow_messages'] ) ? 0 : 1;
		$out['max_upload_mb']  = max( 1, min( 512, absint( isset( $input['max_upload_mb'] ) ? $input['max_upload_mb'] : 25 ) ) );
		$out['hide_admin_bar'] = empty( $input['hide_admin_bar'] ) ? 0 : 1;
		$out['use_avatars']    = empty( $input['use_avatars'] ) ? 0 : 1;
		$out['block_admin']    = empty( $input['block_admin'] ) ? 0 : 1;
		$out['delete_data']    = empty( $input['delete_data'] ) ? 0 : 1;

		update_option( self::OPTION, $out );
		return self::all();
	}
}
