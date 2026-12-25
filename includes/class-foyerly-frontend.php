<?php
/**
 * Public side: shortcode, block, sign-in, access rules.
 *
 * @package Foyerly
 */

defined( 'ABSPATH' ) || exit;

/**
 * Front-end portal.
 */
class Foyerly_Frontend {

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_shortcode( 'foyerly_portal', array( __CLASS__, 'render' ) );
		add_action( 'init', array( __CLASS__, 'register_block' ) );
		add_action( 'wp_login', array( __CLASS__, 'track_login' ), 10, 2 );
		add_action( 'wp_login_failed', array( __CLASS__, 'login_failed' ) );
		add_filter( 'login_redirect', array( __CLASS__, 'login_redirect' ), 10, 3 );
		add_filter( 'show_admin_bar', array( __CLASS__, 'admin_bar' ) );
		add_action( 'admin_init', array( __CLASS__, 'keep_clients_out' ) );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'wp_head', array( __CLASS__, 'portal_head' ) );
	}

	/**
	 * Portal page URL.
	 *
	 * @param int $project_id Optional project to open.
	 * @return string
	 */
	public static function portal_url( $project_id = 0 ) {
		$id  = (int) get_option( 'foyerly_portal_page', 0 );
		$url = $id && 'publish' === get_post_status( $id ) ? get_permalink( $id ) : home_url( '/' );
		if ( $project_id ) {
			$url = add_query_arg( 'project', (int) $project_id, $url );
		}
		return $url;
	}

	/**
	 * Is the current request the portal page?
	 *
	 * @return bool
	 */
	private static function is_portal_page() {
		$id = (int) get_option( 'foyerly_portal_page', 0 );
		return $id && is_page( $id );
	}

	/**
	 * Add a body class on the portal page.
	 *
	 * @param string[] $classes Classes.
	 * @return string[]
	 */
	public static function body_class( $classes ) {
		if ( self::is_portal_page() ) {
			$classes[] = 'foyerly-portal-page';
		}
		return $classes;
	}

	/**
	 * Keep the portal page out of search results.
	 *
	 * @return void
	 */
	public static function portal_head() {
		if ( self::is_portal_page() ) {
			echo '<meta name="robots" content="noindex, nofollow">' . "\n";
		}
	}

	/**
	 * Register the block.
	 *
	 * @return void
	 */
	public static function register_block() {
		register_block_type(
			FOYERLY_DIR . 'blocks/portal',
			array(
				'render_callback' => array( __CLASS__, 'render' ),
			)
		);
	}

	/**
	 * Remember when a client last signed in.
	 *
	 * @param string  $login Username.
	 * @param WP_User $user  User.
	 * @return void
	 */
	public static function track_login( $login, $user ) {
		unset( $login );
		if ( Foyerly_Data::is_client( $user->ID ) ) {
			update_user_meta( $user->ID, 'foyerly_last_login', time() );
		}
	}

	/**
	 * Send failed portal sign-ins back to the portal.
	 *
	 * @return void
	 */
	public static function login_failed() {
		$ref = wp_get_referer();
		if ( ! $ref || ! self::url_is_portal( $ref ) ) {
			return;
		}
		wp_safe_redirect( add_query_arg( 'foyerly_login', 'failed', remove_query_arg( 'foyerly_login', $ref ) ) );
		exit;
	}

	/**
	 * Does a URL point at the portal page?
	 *
	 * @param string $url URL.
	 * @return bool
	 */
	private static function url_is_portal( $url ) {
		$portal = self::portal_url();
		return 0 === strpos( $url, strtok( $portal, '?' ) );
	}

	/**
	 * Send clients to the portal after signing in.
	 *
	 * @param string           $redirect_to Target.
	 * @param string           $requested   Requested target.
	 * @param WP_User|WP_Error $user        User.
	 * @return string
	 */
	public static function login_redirect( $redirect_to, $requested, $user ) {
		if ( $user instanceof WP_User && Foyerly_Data::is_client( $user->ID ) && ! Foyerly_Data::is_staff( $user->ID ) ) {
			return $requested && false === strpos( $requested, 'wp-admin' ) ? $requested : self::portal_url();
		}
		return $redirect_to;
	}

	/**
	 * Hide the toolbar from clients.
	 *
	 * @param bool $show Show.
	 * @return bool
	 */
	public static function admin_bar( $show ) {
		if ( Foyerly_Settings::get( 'hide_admin_bar' ) && is_user_logged_in() && Foyerly_Data::is_client() && ! Foyerly_Data::is_staff() ) {
			return false;
		}
		return $show;
	}

	/**
	 * Redirect clients away from wp-admin.
	 *
	 * @return void
	 */
	public static function keep_clients_out() {
		if ( ! Foyerly_Settings::get( 'block_admin' ) || wp_doing_ajax() || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
			return;
		}
		if ( is_user_logged_in() && Foyerly_Data::is_client() && ! Foyerly_Data::is_staff() ) {
			$script = isset( $_SERVER['SCRIPT_NAME'] ) ? basename( sanitize_text_field( wp_unslash( $_SERVER['SCRIPT_NAME'] ) ) ) : '';
			if ( 'admin-post.php' === $script ) {
				return;
			}
			wp_safe_redirect( self::portal_url() );
			exit;
		}
	}

	/**
	 * Render the portal.
	 *
	 * @return string
	 */
	public static function render() {
		if ( is_admin() && ! wp_doing_ajax() && ! defined( 'REST_REQUEST' ) ) {
			return '';
		}
		if ( ! is_user_logged_in() ) {
			wp_enqueue_style( 'foyerly', FOYERLY_URL . 'assets/css/foyerly.css', array(), FOYERLY_VERSION );
			wp_add_inline_style( 'foyerly', Foyerly_Assets::accent_css() );
			return self::login_card();
		}
		$is_staff = Foyerly_Data::is_staff();
		if ( ! $is_staff && ! Foyerly_Data::is_client() ) {
			wp_enqueue_style( 'foyerly', FOYERLY_URL . 'assets/css/foyerly.css', array(), FOYERLY_VERSION );
			wp_add_inline_style( 'foyerly', Foyerly_Assets::accent_css() );
			return self::notice_card(
				__( 'This account is not a client', 'mhr-foyerly-client-portal' ),
				__( 'You are signed in, but this account does not have access to the client portal. Please sign in with the account your team invited.', 'mhr-foyerly-client-portal' ),
				wp_logout_url( self::portal_url() ),
				__( 'Sign out', 'mhr-foyerly-client-portal' )
			);
		}
		if ( $is_staff ) {
			wp_enqueue_style( 'foyerly', FOYERLY_URL . 'assets/css/foyerly.css', array(), FOYERLY_VERSION );
			wp_add_inline_style( 'foyerly', Foyerly_Assets::accent_css() );
			return self::notice_card(
				__( 'You are signed in as a team member', 'mhr-foyerly-client-portal' ),
				__( 'Clients see their projects here. Manage clients, projects, files and tasks from your dashboard.', 'mhr-foyerly-client-portal' ),
				admin_url( 'admin.php?page=foyerly' ),
				__( 'Open the dashboard', 'mhr-foyerly-client-portal' )
			);
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$open = isset( $_GET['project'] ) ? absint( wp_unslash( $_GET['project'] ) ) : 0;
		return Foyerly_Assets::container( 'client', 'portal', $open, 'pln pln-front', __( 'Please turn on JavaScript to use the client portal.', 'mhr-foyerly-client-portal' ) );
	}

	/**
	 * Branded sign-in card.
	 *
	 * @return string
	 */
	private static function login_card() {
		$s      = Foyerly_Settings::all();
		$failed = isset( $_GET['foyerly_login'] ) && 'failed' === sanitize_key( wp_unslash( $_GET['foyerly_login'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$here   = remove_query_arg( 'foyerly_login', self::portal_url() );
		if ( is_singular() ) {
			$here = remove_query_arg( 'foyerly_login', get_permalink() );
		}
		$mark = $s['logo_url']
			? '<img class="pln-logo" src="' . esc_url( $s['logo_url'] ) . '" alt="' . esc_attr( $s['brand_name'] ) . '">'
			: '<span class="pln-mark"><svg class="pln-i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z"/></svg></span>';

		ob_start();
		?>
		<div class="pln pln-front pln-login-wrap">
			<div class="pln-login">
				<div class="pln-login-brand">
				<?php
				echo wp_kses(
					$mark,
					array(
						'span' => array( 'class' => true ),
						'img'  => array(
							'class' => true,
							'src'   => true,
							'alt'   => true,
						),
						'svg'  => array(
							'class'           => true,
							'viewbox'         => true,
							'fill'            => true,
							'stroke'          => true,
							'stroke-width'    => true,
							'stroke-linecap'  => true,
							'stroke-linejoin' => true,
							'aria-hidden'     => true,
						),
						'path' => array( 'd' => true ),
					)
				);
				?>
												<strong><?php echo esc_html( $s['brand_name'] ); ?></strong></div>
				<h1><?php esc_html_e( 'Sign in to your portal', 'mhr-foyerly-client-portal' ); ?></h1>
				<p class="pln-login-sub"><?php esc_html_e( 'Files, messages and tasks for your projects, all in one place.', 'mhr-foyerly-client-portal' ); ?></p>
				<?php if ( $failed ) : ?>
					<div class="pln-alert" role="alert"><?php esc_html_e( 'That email or password did not work. Please try again.', 'mhr-foyerly-client-portal' ); ?></div>
				<?php endif; ?>
				<form method="post" action="<?php echo esc_url( site_url( 'wp-login.php', 'login_post' ) ); ?>" class="pln-form">
					<label class="pln-field"><span class="pln-label"><?php esc_html_e( 'Email or username', 'mhr-foyerly-client-portal' ); ?></span>
						<input class="pln-input" type="text" name="log" autocomplete="username" required></label>
					<label class="pln-field"><span class="pln-label"><?php esc_html_e( 'Password', 'mhr-foyerly-client-portal' ); ?></span>
						<input class="pln-input" type="password" name="pwd" autocomplete="current-password" required></label>
					<div class="pln-login-row">
						<label class="pln-check"><input type="checkbox" name="rememberme" value="forever" checked><span><?php esc_html_e( 'Keep me signed in', 'mhr-foyerly-client-portal' ); ?></span></label>
						<a class="pln-link" href="<?php echo esc_url( wp_lostpassword_url( $here ) ); ?>"><?php esc_html_e( 'Forgot password?', 'mhr-foyerly-client-portal' ); ?></a>
					</div>
					<input type="hidden" name="redirect_to" value="<?php echo esc_url( $here ); ?>">
					<button class="pln-btn pln-btn-primary pln-btn-block" type="submit"><?php esc_html_e( 'Sign in', 'mhr-foyerly-client-portal' ); ?></button>
				</form>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Simple message card.
	 *
	 * @param string $title Title.
	 * @param string $text  Text.
	 * @param string $url   Button URL.
	 * @param string $label Button label.
	 * @return string
	 */
	private static function notice_card( $title, $text, $url, $label ) {
		ob_start();
		?>
		<div class="pln pln-front pln-login-wrap">
			<div class="pln-login">
				<h1><?php echo esc_html( $title ); ?></h1>
				<p class="pln-login-sub"><?php echo esc_html( $text ); ?></p>
				<a class="pln-btn pln-btn-primary pln-btn-block" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
