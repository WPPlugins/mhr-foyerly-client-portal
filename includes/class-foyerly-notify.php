<?php
/**
 * Welcome email.
 *
 * @package Foyerly
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sends the branded welcome email.
 */
class Foyerly_Notify {

	/**
	 * Welcome email for a new client with a password link.
	 *
	 * @param WP_User $user User.
	 * @return bool
	 */
	public static function send_welcome( $user ) {
		$key = get_password_reset_key( $user );
		if ( is_wp_error( $key ) ) {
			return false;
		}
		$set = network_site_url( 'wp-login.php?action=rp&key=' . $key . '&login=' . rawurlencode( $user->user_login ), 'login' );
		return self::send(
			$user->user_email,
			/* translators: %s: brand name */
			sprintf( __( 'Your client portal at %s', 'mhr-foyerly-client-portal' ), Foyerly_Settings::get( 'brand_name' ) ),
			/* translators: %s: first name */
			sprintf( __( 'Welcome, %s', 'mhr-foyerly-client-portal' ), $user->first_name ? $user->first_name : $user->display_name ),
			array(
				__( 'Your private client portal is ready. Choose a password to sign in and see your projects, files, messages and tasks in one place.', 'mhr-foyerly-client-portal' ),
				/* translators: %s: portal address */
				sprintf( __( 'Your portal address: %s', 'mhr-foyerly-client-portal' ), Foyerly_Frontend::portal_url() ),
			),
			__( 'Set your password', 'mhr-foyerly-client-portal' ),
			$set
		);
	}

	/**
	 * Send an email using the branded template.
	 *
	 * @param string   $to      Recipient.
	 * @param string   $subject Subject.
	 * @param string   $heading Heading.
	 * @param string[] $lines   Paragraphs.
	 * @param string   $button  Button label.
	 * @param string   $url     Button URL.
	 * @return bool
	 */
	public static function send( $to, $subject, $heading, $lines, $button, $url ) {
		$brand  = Foyerly_Settings::get( 'brand_name' );
		$accent = Foyerly_Assets::accent();

		$html  = '<!doctype html><html><body style="margin:0;padding:0;background:#f4f5fa;">';
		$html .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f5fa;padding:32px 12px;"><tr><td align="center">';
		$html .= '<table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#ffffff;border-radius:16px;overflow:hidden;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Helvetica,Arial,sans-serif;color:#1d2033;">';
		$html .= '<tr><td style="background:' . esc_attr( $accent ) . ';padding:22px 32px;color:#ffffff;font-size:16px;font-weight:700;letter-spacing:.2px;">' . esc_html( $brand ) . '</td></tr>';
		$html .= '<tr><td style="padding:32px 32px 8px;"><h1 style="margin:0 0 14px;font-size:22px;line-height:1.3;color:#1d2033;">' . esc_html( $heading ) . '</h1>';
		foreach ( (array) $lines as $line ) {
			$html .= '<p style="margin:0 0 12px;font-size:15px;line-height:1.6;color:#4b5068;">' . esc_html( $line ) . '</p>';
		}
		$html .= '</td></tr>';
		if ( $url ) {
			$html .= '<tr><td style="padding:12px 32px 32px;"><a href="' . esc_url( $url ) . '" style="display:inline-block;background:' . esc_attr( $accent ) . ';color:#ffffff;text-decoration:none;font-weight:600;font-size:15px;padding:13px 24px;border-radius:10px;">' . esc_html( $button ) . '</a></td></tr>';
		}
		$html .= '<tr><td style="padding:18px 32px;background:#f8f9fc;color:#8a8fa8;font-size:12px;">' . esc_html( $brand ) . '</td></tr>';
		$html .= '</table></td></tr></table></body></html>';

		$set_type = static function () {
			return 'text/html';
		};
		add_filter( 'wp_mail_content_type', $set_type );
		$sent = wp_mail( $to, wp_specialchars_decode( $subject, ENT_QUOTES ), $html );
		remove_filter( 'wp_mail_content_type', $set_type );
		return $sent;
	}
}
