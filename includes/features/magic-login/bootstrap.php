<?php
/**
 * WPS-8543 — Magic-link / Passwordless Login.
 *
 * Members can request a one-time login link by email. Tokens are 256-bit random values,
 * stored only as an HMAC, bound to one user, single-use and short-lived. The emailed link
 * opens a confirmation page and the token is consumed on POST, so link scanners that
 * pre-fetch URLs cannot burn or use it. Requests are rate limited per email and per IP
 * and always get the same generic answer (no account enumeration).
 *
 * @package    Membership_For_Woocommerce
 * @subpackage Membership_For_Woocommerce/includes/features/magic-login
 * @since      3.2.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Magic login feature.
 */
class Mfw_Feature_Magic_Login {

	const SHORTCODE   = 'wps_membership_magic_login';
	const TOKEN_META  = 'mfw_magic_login_token';
	const QUERY_TOKEN = 'mfw_magic_login';
	const QUERY_USER  = 'mfw_uid';
	const MAX_TRIES   = 3;
	const WINDOW      = 900; // 15 minutes.

	/**
	 * Boot.
	 */
	public static function init() {
		add_filter( 'mfw_feature_settings_sections', array( __CLASS__, 'settings' ) );

		if ( ! Mfw_Feature_Helper::enabled( 'mfw_ml_enable' ) ) {
			return;
		}

		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_request_form' ), 5 );
		add_action( 'template_redirect', array( __CLASS__, 'handle_link' ), 1 );
		add_action( 'woocommerce_after_customer_login_form', array( __CLASS__, 'render_inline' ) );
		add_filter( 'do_shortcode_tag', array( __CLASS__, 'append_to_role_login' ), 10, 2 );
	}

	/**
	 * Settings section.
	 *
	 * @param array $sections Sections.
	 * @return array
	 */
	public static function settings( $sections ) {
		$sections['magic_login'] = array(
			'title'       => __( 'Magic-link Login', 'membership-for-woocommerce' ),
			'description' => __( 'Let members log in with a one-time link sent by email. Adds "Email me a login link" to the Membership Login form and the My Account login, plus the [wps_membership_magic_login] shortcode. Uses the Google reCAPTCHA settings when reCAPTCHA is enabled.', 'membership-for-woocommerce' ),
			'fields'      => array(
				array(
					'id'      => 'mfw_ml_enable',
					'type'    => 'checkbox',
					'label'   => __( 'Enable magic-link login', 'membership-for-woocommerce' ),
					'default' => 'no',
				),
				array(
					'id'      => 'mfw_ml_expiry',
					'type'    => 'number',
					'label'   => __( 'Link expires after (minutes)', 'membership-for-woocommerce' ),
					'min'     => 5,
					'max'     => 1440,
					'default' => 15,
				),
				array(
					'id'      => 'mfw_ml_redirect',
					'type'    => 'url',
					'label'   => __( 'Redirect after login', 'membership-for-woocommerce' ),
					'desc'    => __( 'Leave empty to open the membership tab in My Account.', 'membership-for-woocommerce' ),
					'default' => '',
				),
				array(
					'id'      => 'mfw_ml_allow_admins',
					'type'    => 'checkbox',
					'label'   => __( 'Allow for staff accounts', 'membership-for-woocommerce' ),
					'desc'    => __( 'Off (recommended): administrators, shop managers and editors must use their password.', 'membership-for-woocommerce' ),
					'default' => 'no',
				),
				array(
					'id'      => 'mfw_ml_email_subject',
					'type'    => 'text',
					'label'   => __( 'Email subject', 'membership-for-woocommerce' ),
					'default' => __( 'Your login link for {site_name}', 'membership-for-woocommerce' ),
				),
				array(
					'id'      => 'mfw_ml_email_body',
					'type'    => 'editor',
					'label'   => __( 'Email body', 'membership-for-woocommerce' ),
					'desc'    => __( 'Tags: {name}, {login_link}, {login_url}, {minutes}, {site_name}', 'membership-for-woocommerce' ),
					'default' => __( "Hi {name},\n\nClick the link below to log in. It works once and expires in {minutes} minutes.\n\n{login_link}\n\nIf you didn't ask for this, you can ignore this email.", 'membership-for-woocommerce' ),
				),
			),
		);
		return $sections;
	}

	/* ------------------------------------------------------------------ *
	 * Tokens.
	 * ------------------------------------------------------------------ */

	/**
	 * HMAC of a token.
	 *
	 * @param string $token Raw token.
	 * @return string
	 */
	private static function hash( $token ) {
		return hash_hmac( 'sha256', $token, wp_salt( 'auth' ) );
	}

	/**
	 * Whether magic login may be used for a user.
	 *
	 * @param WP_User $user User.
	 * @return bool
	 */
	public static function user_eligible( $user ) {
		if ( ! $user instanceof WP_User ) {
			return false;
		}
		if ( ! Mfw_Feature_Helper::enabled( 'mfw_ml_allow_admins' ) && ( user_can( $user, 'manage_options' ) || user_can( $user, 'manage_woocommerce' ) || user_can( $user, 'edit_others_posts' ) ) ) {
			return false;
		}
		/**
		 * Filters whether a user may log in with a magic link.
		 *
		 * @since 3.2.0
		 * @param bool    $eligible Eligible.
		 * @param WP_User $user     User.
		 */
		return (bool) apply_filters( 'wps_membership_magic_login_eligible', true, $user );
	}

	/**
	 * Create a token for a user (replaces any previous one) and return the raw value.
	 *
	 * @param int $user_id User id.
	 * @return string
	 */
	public static function create_token( $user_id ) {
		$token = bin2hex( random_bytes( 32 ) );
		update_user_meta(
			$user_id,
			self::TOKEN_META,
			array(
				'hash'    => self::hash( $token ),
				'expires' => time() + max( 5, (int) get_option( 'mfw_ml_expiry', 15 ) ) * MINUTE_IN_SECONDS,
			)
		);
		return $token;
	}

	/**
	 * Verify a token. Consumes it when $consume is true.
	 *
	 * @param int    $user_id User id.
	 * @param string $token   Raw token.
	 * @param bool   $consume Delete on success.
	 * @return true|WP_Error
	 */
	public static function verify_token( $user_id, $token, $consume = false ) {
		$stored = get_user_meta( $user_id, self::TOKEN_META, true );
		if ( ! is_array( $stored ) || empty( $stored['hash'] ) || ! is_string( $token ) || ! preg_match( '/^[a-f0-9]{64}$/', $token ) || ! hash_equals( $stored['hash'], self::hash( $token ) ) ) {
			return new WP_Error( 'mfw_ml_invalid', __( 'This login link is invalid or has already been used.', 'membership-for-woocommerce' ) );
		}
		if ( (int) $stored['expires'] < time() ) {
			delete_user_meta( $user_id, self::TOKEN_META );
			return new WP_Error( 'mfw_ml_expired', __( 'This login link has expired.', 'membership-for-woocommerce' ) );
		}
		if ( $consume ) {
			delete_user_meta( $user_id, self::TOKEN_META );
		}
		return true;
	}

	/* ------------------------------------------------------------------ *
	 * Rate limiting.
	 * ------------------------------------------------------------------ */

	/**
	 * Client IP.
	 *
	 * @return string
	 */
	private static function ip() {
		return class_exists( 'WC_Geolocation' ) ? WC_Geolocation::get_ip_address() : ( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
	}

	/**
	 * Record a hit and say whether the bucket is over the limit.
	 *
	 * @param string $bucket Bucket id.
	 * @return bool True when allowed.
	 */
	private static function hit( $bucket ) {
		$key  = 'mfw_ml_rl_' . md5( $bucket );
		$hits = array_filter( (array) get_transient( $key ), static fn( $t ) => (int) $t > time() - self::WINDOW );
		if ( count( $hits ) >= self::MAX_TRIES ) {
			return false;
		}
		$hits[] = time();
		set_transient( $key, array_values( $hits ), self::WINDOW );
		return true;
	}

	/* ------------------------------------------------------------------ *
	 * Request flow.
	 * ------------------------------------------------------------------ */

	/**
	 * Handle "Email me a login link" submissions.
	 */
	public static function handle_request_form() {

		if ( empty( $_POST['mfw_ml_request'] ) ) {
			return;
		}
		$referer = (string) wp_get_raw_referer();
		$back    = $referer ? wp_validate_redirect( $referer, home_url( '/' ) ) : home_url( '/' );
		$back    = remove_query_arg( 'mfw_ml', $back );

		if ( ! isset( $_POST['mfw_ml_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['mfw_ml_nonce'] ) ), 'mfw_ml_request' ) ) {
			wp_safe_redirect( add_query_arg( 'mfw_ml', 'error', $back ) );
			exit;
		}

		if ( ! self::captcha_ok() ) {
			wp_safe_redirect( add_query_arg( 'mfw_ml', 'captcha', $back ) );
			exit;
		}

		$email = isset( $_POST['mfw_ml_email'] ) ? sanitize_email( wp_unslash( $_POST['mfw_ml_email'] ) ) : '';
		$state = self::request_link( $email, isset( $_POST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ) : '' );

		wp_safe_redirect( add_query_arg( 'mfw_ml', $state, $back ) . '#mfw-magic-login' );
		exit;
	}

	/**
	 * Request a link for an email. Always returns a generic state.
	 *
	 * @param string $email    Email.
	 * @param string $redirect Optional redirect after login.
	 * @return string sent|limited|invalid
	 */
	public static function request_link( $email, $redirect = '' ) {

		if ( ! is_email( $email ) ) {
			return 'invalid';
		}
		// Count every request (existing account or not) so limits reveal nothing.
		if ( ! self::hit( 'ip:' . self::ip() ) || ! self::hit( 'email:' . strtolower( $email ) ) ) {
			return 'limited';
		}

		$user = get_user_by( 'email', $email );
		if ( $user && self::user_eligible( $user ) ) {
			$token = self::create_token( $user->ID );
			$args  = array(
				self::QUERY_TOKEN => $token,
				self::QUERY_USER  => $user->ID,
			);
			if ( $redirect && wp_validate_redirect( $redirect, '' ) ) {
				$args['redirect_to'] = rawurlencode( $redirect );
			}
			$url  = add_query_arg( $args, home_url( '/' ) );
			$mins = max( 5, (int) get_option( 'mfw_ml_expiry', 15 ) );
			Mfw_Feature_Helper::send_email(
				$user->ID,
				get_option( 'mfw_ml_email_subject', __( 'Your login link for {site_name}', 'membership-for-woocommerce' ) ),
				get_option( 'mfw_ml_email_body', __( "Hi {name},\n\nClick the link below to log in. It works once and expires in {minutes} minutes.\n\n{login_link}\n\nIf you didn't ask for this, you can ignore this email.", 'membership-for-woocommerce' ) ),
				array(
					'login_url'  => $url,
					'login_link' => '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Log in now', 'membership-for-woocommerce' ) . '</a>',
					'minutes'    => $mins,
				),
				true
			);
			Mfw_Feature_Helper::log( $user->ID, 'magic_login', 'requested', array( 'ip' => wp_privacy_anonymize_ip( self::ip() ) ) );
		}

		return 'sent';
	}

	/**
	 * Verify reCAPTCHA when the store has it enabled.
	 *
	 * @return bool
	 */
	private static function captcha_ok() {
		if ( 'on' !== get_option( 'wps_mfw_enable_google_recaptcha' ) || ! get_option( 'wps_mfw_captcha_secret_key' ) ) {
			return true;
		}
		$response = isset( $_POST['g-recaptcha-response'] ) ? sanitize_text_field( wp_unslash( $_POST['g-recaptcha-response'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked by the caller.
		if ( ! $response ) {
			return false;
		}
		$result = wp_remote_post(
			'https://www.google.com/recaptcha/api/siteverify',
			array(
				'timeout' => 10,
				'body'    => array(
					'secret'   => get_option( 'wps_mfw_captcha_secret_key' ),
					'response' => $response,
					'remoteip' => self::ip(),
				),
			)
		);
		$body   = json_decode( wp_remote_retrieve_body( $result ), true );
		return ! empty( $body['success'] );
	}

	/* ------------------------------------------------------------------ *
	 * Link landing.
	 * ------------------------------------------------------------------ */

	/**
	 * Show the confirmation page (GET) and log in (POST).
	 */
	public static function handle_link() {

		// phpcs:disable WordPress.Security.NonceVerification -- the single-use token is the credential.
		$source = ! empty( $_POST[ self::QUERY_TOKEN ] ) ? $_POST : $_GET;
		if ( empty( $source[ self::QUERY_TOKEN ] ) || empty( $source[ self::QUERY_USER ] ) ) {
			return;
		}
		$token    = sanitize_key( wp_unslash( $source[ self::QUERY_TOKEN ] ) );
		$user_id  = absint( $source[ self::QUERY_USER ] );
		$redirect = isset( $source['redirect_to'] ) ? esc_url_raw( wp_unslash( rawurldecode( $source['redirect_to'] ) ) ) : '';
		$is_post  = ! empty( $_POST['mfw_ml_confirm'] );
		// phpcs:enable WordPress.Security.NonceVerification

		nocache_headers();
		header( 'Referrer-Policy: no-referrer' );
		header( 'X-Robots-Tag: noindex, nofollow' );

		$user  = get_userdata( $user_id );
		$check = $user && self::user_eligible( $user ) ? self::verify_token( $user_id, $token, $is_post ) : new WP_Error( 'mfw_ml_invalid', __( 'This login link is invalid or has already been used.', 'membership-for-woocommerce' ) );

		if ( is_wp_error( $check ) ) {
			Mfw_Feature_Helper::log( $user_id, 'magic_login', 'rejected', array( 'reason' => $check->get_error_code() ) );
			self::page( 'error', array( 'message' => $check->get_error_message() ), 403 );
		}

		if ( ! $is_post ) {
			self::page(
				'confirm',
				array(
					'token'    => $token,
					'user_id'  => $user_id,
					'redirect' => $redirect,
					'name'     => $user->display_name,
				)
			);
		}

		// Token is consumed — log in.
		wp_clear_auth_cookie();
		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id, false, is_ssl() );
		/** This action is documented in wp-includes/user.php */
		do_action( 'wp_login', $user->user_login, $user );
		Mfw_Feature_Helper::log( $user_id, 'magic_login', 'logged_in', array( 'ip' => wp_privacy_anonymize_ip( self::ip() ) ) );

		wp_safe_redirect( $redirect ? wp_validate_redirect( $redirect, self::default_redirect() ) : self::default_redirect() );
		exit;
	}

	/**
	 * Default landing after login.
	 *
	 * @return string
	 */
	public static function default_redirect() {
		$custom = (string) get_option( 'mfw_ml_redirect', '' );
		if ( $custom ) {
			return $custom;
		}
		if ( function_exists( 'wc_get_account_endpoint_url' ) ) {
			return wc_get_account_endpoint_url( Mfw_Feature_Helper::is_role_mode() ? 'role-membership' : 'wps-membership-tab' );
		}
		return home_url( '/' );
	}

	/**
	 * Output a minimal standalone page and stop.
	 *
	 * @param string $view   confirm|error.
	 * @param array  $vars   Vars.
	 * @param int    $status HTTP status.
	 */
	private static function page( $view, $vars, $status = 200 ) {
		status_header( $status );
		ob_start();
		Mfw_Feature_Helper::template( 'magic-login/views/' . $view . '.php', $vars );
		wp_die( ob_get_clean(), esc_html__( 'Log in', 'membership-for-woocommerce' ), array( 'response' => $status ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the view.
	}

	/* ------------------------------------------------------------------ *
	 * Form output.
	 * ------------------------------------------------------------------ */

	/**
	 * Form HTML.
	 *
	 * @param array $args redirect, collapsed.
	 * @return string
	 */
	public static function form_html( $args = array() ) {
		if ( is_user_logged_in() ) {
			return '';
		}
		$state   = isset( $_GET['mfw_ml'] ) ? sanitize_key( wp_unslash( $_GET['mfw_ml'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$captcha = 'on' === get_option( 'wps_mfw_enable_google_recaptcha' ) && get_option( 'wps_mfw_site_captcha_key' );
		if ( $captcha ) {
			wp_enqueue_script( 'mfw-recaptcha', 'https://www.google.com/recaptcha/api.js', array(), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
		}
		ob_start();
		Mfw_Feature_Helper::template(
			'magic-login/views/form.php',
			array(
				'state'     => $state,
				'redirect'  => isset( $args['redirect'] ) ? $args['redirect'] : '',
				'collapsed' => ! empty( $args['collapsed'] ) && ! $state,
				'site_key'  => $captcha ? get_option( 'wps_mfw_site_captcha_key' ) : '',
			)
		);
		return (string) ob_get_clean();
	}

	/**
	 * Shortcode.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'redirect' => '' ), $atts, self::SHORTCODE );
		return self::form_html( array( 'redirect' => $atts['redirect'] ) );
	}

	/**
	 * My Account login (purchase mode template).
	 */
	public static function render_inline() {
		echo self::form_html( array( 'collapsed' => true ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the view.
	}

	/**
	 * Role-mode Membership Login shortcode: append the option below the form.
	 *
	 * @param string $output Output.
	 * @param string $tag    Shortcode tag.
	 * @return string
	 */
	public static function append_to_role_login( $output, $tag ) {
		if ( 'wps_role_membership_login' !== $tag ) {
			return $output;
		}
		return $output . self::form_html( array( 'collapsed' => true ) );
	}
}

Mfw_Feature_Magic_Login::init();
