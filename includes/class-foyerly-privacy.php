<?php
/**
 * WordPress privacy tools: personal data export, erase and policy text.
 *
 * @package Foyerly
 */

defined( 'ABSPATH' ) || exit;

/**
 * Hooks Foyerly into Tools > Export / Erase Personal Data.
 */
class Foyerly_Privacy {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
		add_action( 'admin_init', array( __CLASS__, 'policy_text' ) );
	}

	/**
	 * Add the exporter.
	 *
	 * @param array $exporters Exporters.
	 * @return array
	 */
	public static function register_exporter( $exporters ) {
		$exporters['foyerly'] = array(
			'exporter_friendly_name' => __( 'Mhr Foyerly', 'mhr-foyerly-client-portal' ),
			'callback'               => array( __CLASS__, 'export' ),
		);
		return $exporters;
	}

	/**
	 * Add the eraser.
	 *
	 * @param array $erasers Erasers.
	 * @return array
	 */
	public static function register_eraser( $erasers ) {
		$erasers['foyerly'] = array(
			'eraser_friendly_name' => __( 'Mhr Foyerly', 'mhr-foyerly-client-portal' ),
			'callback'             => array( __CLASS__, 'erase' ),
		);
		return $erasers;
	}

	/**
	 * Suggested privacy policy text.
	 *
	 * @return void
	 */
	public static function policy_text() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$text  = '<h2>' . esc_html__( 'Client portal', 'mhr-foyerly-client-portal' ) . '</h2>';
		$text .= '<p>' . esc_html__( 'When you sign in to the client portal we store your name, email address, company, phone number, the messages you send and the files you upload. Files are kept in a private folder and are only available to you and our team.', 'mhr-foyerly-client-portal' ) . '</p>';
		$text .= '<p>' . esc_html__( 'If profile pictures are turned on in the portal settings, a hash of your email address is sent to the WordPress avatar service (Gravatar by default) to load your picture. They are off by default.', 'mhr-foyerly-client-portal' ) . '</p>';
		wp_add_privacy_policy_content( 'Mhr Foyerly', wp_kses_post( wpautop( $text, false ) ) );
	}

	/**
	 * Export a person's data.
	 *
	 * @param string $email Email address.
	 * @return array
	 */
	public static function export( $email ) {
		$user = get_user_by( 'email', $email );
		$data = array();
		if ( ! $user ) {
			return array(
				'data' => $data,
				'done' => true,
			);
		}

		$profile = array(
			array(
				'name'  => __( 'Company', 'mhr-foyerly-client-portal' ),
				'value' => (string) get_user_meta( $user->ID, 'foyerly_company', true ),
			),
			array(
				'name'  => __( 'Phone', 'mhr-foyerly-client-portal' ),
				'value' => (string) get_user_meta( $user->ID, 'foyerly_phone', true ),
			),
		);
		$data[]  = array(
			'group_id'    => 'foyerly-profile',
			'group_label' => __( 'Client portal profile', 'mhr-foyerly-client-portal' ),
			'item_id'     => 'foyerly-profile-' . $user->ID,
			'data'        => $profile,
		);

		$projects = Foyerly_Store::find(
			'project',
			array(
				'meta'  => array( array( 'client_id', (int) $user->ID ) ),
				'order' => 'ASC',
			)
		);
		foreach ( $projects as $p ) {
			$data[] = array(
				'group_id'    => 'foyerly-projects',
				'group_label' => __( 'Client portal projects', 'mhr-foyerly-client-portal' ),
				'item_id'     => 'foyerly-project-' . $p->id,
				'data'        => array(
					array(
						'name'  => __( 'Title', 'mhr-foyerly-client-portal' ),
						'value' => $p->title,
					),
					array(
						'name'  => __( 'Status', 'mhr-foyerly-client-portal' ),
						'value' => $p->status,
					),
					array(
						'name'  => __( 'Created', 'mhr-foyerly-client-portal' ),
						'value' => $p->created_at,
					),
				),
			);
		}

		$messages = Foyerly_Store::find(
			'message',
			array(
				'user_id' => (int) $user->ID,
				'order'   => 'ASC',
			)
		);
		foreach ( $messages as $m ) {
			$data[] = array(
				'group_id'    => 'foyerly-messages',
				'group_label' => __( 'Client portal messages', 'mhr-foyerly-client-portal' ),
				'item_id'     => 'foyerly-message-' . $m->id,
				'data'        => array(
					array(
						'name'  => __( 'Message', 'mhr-foyerly-client-portal' ),
						'value' => $m->body,
					),
					array(
						'name'  => __( 'Sent', 'mhr-foyerly-client-portal' ),
						'value' => $m->created_at,
					),
				),
			);
		}

		$files = Foyerly_Store::find(
			'file',
			array(
				'user_id' => (int) $user->ID,
				'order'   => 'ASC',
			)
		);
		foreach ( $files as $f ) {
			$data[] = array(
				'group_id'    => 'foyerly-files',
				'group_label' => __( 'Client portal files', 'mhr-foyerly-client-portal' ),
				'item_id'     => 'foyerly-file-' . $f->id,
				'data'        => array(
					array(
						'name'  => __( 'File name', 'mhr-foyerly-client-portal' ),
						'value' => $f->name,
					),
					array(
						'name'  => __( 'Size (bytes)', 'mhr-foyerly-client-portal' ),
						'value' => (string) $f->size,
					),
					array(
						'name'  => __( 'Uploaded', 'mhr-foyerly-client-portal' ),
						'value' => $f->created_at,
					),
				),
			);
		}

		return array(
			'data' => $data,
			'done' => true,
		);
	}

	/**
	 * Erase a person's data. Projects are kept for accounting.
	 *
	 * @param string $email Email address.
	 * @return array
	 */
	public static function erase( $email ) {
		$result = array(
			'items_removed'  => false,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
		$user   = get_user_by( 'email', $email );
		if ( ! $user ) {
			return $result;
		}

		foreach ( Foyerly_Store::find( 'file', array( 'user_id' => (int) $user->ID ) ) as $f ) {
			Foyerly_Files::delete_stored( (int) $f->id );
			$result['items_removed'] = true;
		}

		$messages = Foyerly_Store::ids( 'message', array( 'user_id' => (int) $user->ID ) );
		foreach ( $messages as $message_id ) {
			Foyerly_Store::delete( $message_id );
			$result['items_removed'] = true;
		}

		foreach ( Foyerly_Store::ids( 'activity', array( 'user_id' => (int) $user->ID ) ) as $activity_id ) {
			wp_update_post(
				array(
					'ID'          => $activity_id,
					'post_author' => 0,
				)
			);
		}

		foreach ( array( 'foyerly_company', 'foyerly_phone', 'foyerly_hide_pro', 'foyerly_last_login' ) as $key ) {
			if ( metadata_exists( 'user', $user->ID, $key ) ) {
				delete_user_meta( $user->ID, $key );
				$result['items_removed'] = true;
			}
		}

		$kept = Foyerly_Store::count( 'project', array( 'meta' => array( array( 'client_id', (int) $user->ID ) ) ) );
		if ( (int) $kept > 0 ) {
			$result['items_retained'] = true;
			$result['messages'][]     = __( 'Projects linked to this client were kept for accounting purposes.', 'mhr-foyerly-client-portal' );
		}

		return $result;
	}
}
