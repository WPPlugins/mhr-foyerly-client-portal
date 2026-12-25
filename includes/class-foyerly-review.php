<?php
/**
 * Dashboard notices: Pro version and review request.
 *
 * Both notices show only on the main Dashboard screen, only to users who can
 * manage the portal, and each can be dismissed for a year.
 *
 * @package Foyerly
 */

defined( 'ABSPATH' ) || exit;

/**
 * Dismissible Dashboard notices.
 */
class Foyerly_Review {

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
	}

	/**
	 * Is this the Dashboard screen for someone who manages the portal?
	 *
	 * @return bool
	 */
	private static function applies() {
		global $pagenow;
		return 'index.php' === $pagenow && current_user_can( 'manage_foyerly' );
	}

	/**
	 * Load the notice styles and script on the Dashboard only.
	 *
	 * @return void
	 */
	public static function assets() {
		if ( ! self::applies() ) {
			return;
		}
		wp_enqueue_style( 'foyerly-admin', FOYERLY_URL . 'includes/css/admin.css', array(), FOYERLY_VERSION );
		wp_enqueue_script( 'foyerly-admin', FOYERLY_URL . 'includes/js/admin.js', array(), FOYERLY_VERSION, true );
	}

	/**
	 * Print the notices.
	 *
	 * @return void
	 */
	public static function notices() {
		if ( ! self::applies() ) {
			return;
		}
		if ( ! isset( $_COOKIE['FOYERLYSecondNotice'] ) ) {
			?>
			<div class="notice foyerly-theme-notice one notice-success second-notice is-dismissible" data-foyerly-cookie="FOYERLYSecondNotice">
				<p class="review"><?php esc_html_e( 'Pro version available. Get invoices, file approvals, onboarding questions and email notifications.', 'mhr-foyerly-client-portal' ); ?></p>
				<p>
					<a class="button button-primary" href="<?php echo esc_url( FOYERLY_PRO_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View Pro version', 'mhr-foyerly-client-portal' ); ?></a>
					<button type="button" class="button button-secondary one"><?php esc_html_e( "Don't show again", 'mhr-foyerly-client-portal' ); ?></button>
				</p>
			</div>
			<?php
		}
		if ( ! isset( $_COOKIE['FOYERLYThirdNotice'] ) ) {
			?>
			<div class="notice foyerly-theme-notice two notice-success second-notice is-dismissible" data-foyerly-cookie="FOYERLYThirdNotice">
				<p class="review"><?php esc_html_e( 'If you find it useful, please consider leaving a 5-star review. Your feedback helps us improve.', 'mhr-foyerly-client-portal' ); ?></p>
				<p>
					<a class="button button-primary" href="https://wordpress.org/support/plugin/mhr-foyerly-client-portal/reviews/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Review now', 'mhr-foyerly-client-portal' ); ?></a>
					<button type="button" class="button button-secondary two"><?php esc_html_e( "Don't show again", 'mhr-foyerly-client-portal' ); ?></button>
				</p>
			</div>
			<?php
		}
	}
}

Foyerly_Review::init();
