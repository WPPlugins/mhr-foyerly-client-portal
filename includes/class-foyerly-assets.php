<?php
/**
 * Scripts, styles and the data handed to the interface.
 *
 * @package Foyerly
 */

defined( 'ABSPATH' ) || exit;

/**
 * Asset loader.
 */
class Foyerly_Assets {

	/**
	 * Mix a hex colour with white or black.
	 *
	 * @param string $hex    Colour like #5b5bf0.
	 * @param float  $amount 0 to 1.
	 * @param string $with   white|black.
	 * @return string
	 */
	public static function mix( $hex, $amount, $with = 'white' ) {
		$hex = ltrim( $hex, '#' );
		$r   = hexdec( substr( $hex, 0, 2 ) );
		$g   = hexdec( substr( $hex, 2, 2 ) );
		$b   = hexdec( substr( $hex, 4, 2 ) );
		$t   = 'white' === $with ? 255 : 0;
		return sprintf(
			'#%02x%02x%02x',
			round( $r + ( $t - $r ) * $amount ),
			round( $g + ( $t - $g ) * $amount ),
			round( $b + ( $t - $b ) * $amount )
		);
	}

	/**
	 * Dark or white text for a background.
	 *
	 * @param string $hex Colour.
	 * @return string
	 */
	public static function contrast( $hex ) {
		$hex = ltrim( $hex, '#' );
		$r   = hexdec( substr( $hex, 0, 2 ) );
		$g   = hexdec( substr( $hex, 2, 2 ) );
		$b   = hexdec( substr( $hex, 4, 2 ) );
		return ( ( 0.299 * $r + 0.587 * $g + 0.114 * $b ) > 170 ) ? '#1d2033' : '#ffffff';
	}

	/**
	 * The accent colour, validated again at output time and expanded to six digits.
	 *
	 * @return string Hex colour like #5b5bf0.
	 */
	public static function accent() {
		$a = sanitize_hex_color( (string) Foyerly_Settings::get( 'accent' ) );
		if ( ! $a ) {
			$a = '#5b5bf0';
		}
		if ( 4 === strlen( $a ) ) {
			$a = '#' . $a[1] . $a[1] . $a[2] . $a[2] . $a[3] . $a[3];
		}
		return strtolower( $a );
	}

	/**
	 * CSS custom properties for the accent colour.
	 *
	 * @return string
	 */
	public static function accent_css() {
		$a = self::accent();
		return wp_strip_all_tags(
			sprintf(
				'.pln{--pln-accent:%1$s;--pln-accent-dark:%2$s;--pln-accent-darker:%3$s;--pln-accent-soft:%4$s;--pln-accent-softer:%5$s;--pln-accent-line:%6$s;--pln-on-accent:%7$s;}',
				$a,
				self::mix( $a, 0.14, 'black' ),
				self::mix( $a, 0.34, 'black' ),
				self::mix( $a, 0.88 ),
				self::mix( $a, 0.94 ),
				self::mix( $a, 0.7 ),
				self::contrast( $a )
			)
		);
	}

	/**
	 * Enqueue the app styles and script.
	 *
	 * @return void
	 */
	public static function enqueue() {
		wp_enqueue_style( 'foyerly', FOYERLY_URL . 'assets/css/foyerly.css', array(), FOYERLY_VERSION );
		wp_add_inline_style( 'foyerly', self::accent_css() );
		wp_enqueue_script( 'foyerly-app', FOYERLY_URL . 'assets/js/foyerly-app.js', array(), FOYERLY_VERSION, true );
	}

	/**
	 * The container element for the app. Settings travel in a data attribute, so no inline script is needed.
	 *
	 * @param string $mode         client|staff.
	 * @param string $view         View name.
	 * @param int    $open_project Project to open.
	 * @param string $classes      Extra classes.
	 * @param string $fallback     Text shown without JavaScript.
	 * @return string HTML.
	 */
	public static function container( $mode, $view, $open_project, $classes, $fallback ) {
		self::enqueue();
		return '<div id="foyerly-root" class="' . esc_attr( $classes ) . '" data-foyerly-config="' . esc_attr( wp_json_encode( self::config( $mode, $view, $open_project ) ) ) . '"><noscript>' . esc_html( $fallback ) . '</noscript></div>';
	}

	/**
	 * Data for the script.
	 *
	 * @param string $mode         client|staff.
	 * @param string $view         View.
	 * @param int    $open_project Project to open.
	 * @return array
	 */
	public static function config( $mode, $view, $open_project ) {
		$s    = Foyerly_Settings::all();
		$user = wp_get_current_user();
		return array(
			'rest'          => esc_url_raw( rest_url( Foyerly_Rest::NS . '/' ) ),
			'nonce'         => wp_create_nonce( 'wp_rest' ),
			'mode'          => $mode,
			'view'          => $view,
			'openProject'   => (int) $open_project,
			'user'          => array(
				'id'     => (int) $user->ID,
				'name'   => $user->display_name,
				'avatar' => Foyerly_Data::avatar_url( $user->ID ),
			),
			'brand'         => $s['brand_name'],
			'logo'          => $s['logo_url'],
			'welcome'       => $s['welcome'],
			'today'         => gmdate( 'Y-m-d' ),
			'statuses'      => Foyerly_Data::statuses(),
			'allowUploads'  => (bool) $s['allow_uploads'],
			'allowMessages' => (bool) $s['allow_messages'],
			'maxMb'         => (int) floor( Foyerly_Files::max_bytes() / MB_IN_BYTES ),
			'serverMax'     => size_format( wp_max_upload_size() ),
			'proUrl'        => FOYERLY_PRO_URL,
			'demoUrl'       => FOYERLY_DEMO_URL,
			'proHidden'     => (bool) get_user_meta( $user->ID, 'foyerly_hide_pro', true ),
			'portalUrl'     => Foyerly_Frontend::portal_url(),
			'logoutUrl'     => wp_logout_url( Foyerly_Frontend::portal_url() ),
			'pages'         => array(
				'dashboard' => admin_url( 'admin.php?page=foyerly' ),
				'projects'  => admin_url( 'admin.php?page=foyerly-projects' ),
				'clients'   => admin_url( 'admin.php?page=foyerly-clients' ),
				'settings'  => admin_url( 'admin.php?page=foyerly-settings' ),
			),
			'i18n'          => Foyerly_I18n::strings(),
		);
	}
}
