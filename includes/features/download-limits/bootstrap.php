<?php
/**
 * WPS-8542 — Download Limits per Membership Level.
 *
 * Limits how many files a member may download per day / week / month / membership term,
 * per plan or level. Enforced on the server in WooCommerce's download handler (before the
 * file is streamed); other download handlers (e.g. PDF / member media plugins) can use
 * Mfw_Feature_Download_Limits::check_and_count() or the `wps_membership_download_attempt`
 * filter.
 *
 * @package    Membership_For_Woocommerce
 * @subpackage Membership_For_Woocommerce/includes/features/download-limits
 * @since      3.2.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Download limits feature.
 */
class Mfw_Feature_Download_Limits {

	const FEATURE      = 'download_limits';
	const COUNTER_META = 'mfw_download_counter';

	/**
	 * Boot.
	 */
	public static function init() {

		add_filter( 'mfw_feature_settings_sections', array( __CLASS__, 'settings' ) );
		add_action( 'admin_post_mfw_dl_reset', array( __CLASS__, 'handle_reset' ) );

		if ( ! Mfw_Feature_Helper::enabled( 'mfw_dl_enable' ) ) {
			return;
		}

		add_action( 'woocommerce_download_product', array( __CLASS__, 'on_wc_download' ), 5, 6 );
		add_filter( 'wps_membership_download_attempt', array( __CLASS__, 'filter_attempt' ), 10, 3 );

		add_action( 'woocommerce_before_account_downloads', array( __CLASS__, 'render_usage' ) );
		add_action( 'wps_mfw_extend_membership_account_tab', array( __CLASS__, 'render_usage' ) );
		add_action( 'mfw_role_membership_myaccount_after', array( __CLASS__, 'render_usage' ) );

		add_action( 'show_user_profile', array( __CLASS__, 'render_admin_box' ) );
		add_action( 'edit_user_profile', array( __CLASS__, 'render_admin_box' ) );
		add_action( 'add_meta_boxes_wps_cpt_members', array( __CLASS__, 'add_member_metabox' ) );
	}

	/**
	 * Settings section.
	 *
	 * @param array $sections Sections.
	 * @return array
	 */
	public static function settings( $sections ) {
		$sections['download_limits'] = array(
			'title'       => __( 'Download Limits', 'membership-for-woocommerce' ),
			'description' => __( 'Limit how many files members can download per period. Members holding several plans/levels get the most generous limit; a plan/level left at 0 is unlimited. Non-members are not affected.', 'membership-for-woocommerce' ),
			'fields'      => array(
				array(
					'id'      => 'mfw_dl_enable',
					'type'    => 'checkbox',
					'label'   => __( 'Enable download limits', 'membership-for-woocommerce' ),
					'default' => 'no',
				),
				array(
					'id'        => 'mfw_dl_limits',
					'type'      => 'per_plan',
					'label'     => __( 'Limit per plan / level', 'membership-for-woocommerce' ),
					'subfields' => array(
						array(
							'id'      => 'limit',
							'type'    => 'number',
							'label'   => __( 'Downloads (0 = unlimited)', 'membership-for-woocommerce' ),
							'min'     => 0,
							'max'     => 100000,
							'default' => 0,
						),
						array(
							'id'      => 'period',
							'type'    => 'select',
							'label'   => __( 'Per', 'membership-for-woocommerce' ),
							'options' => self::periods(),
							'default' => 'month',
						),
					),
				),
				array(
					'id'      => 'mfw_dl_grace_hours',
					'type'    => 'number',
					'label'   => __( 'Re-download window (hours)', 'membership-for-woocommerce' ),
					'desc'    => __( 'Downloading the same file again within this window does not count again.', 'membership-for-woocommerce' ),
					'min'     => 0,
					'max'     => 720,
					'default' => 24,
				),
				array(
					'id'      => 'mfw_dl_limit_message',
					'type'    => 'text',
					'label'   => __( 'Limit reached message', 'membership-for-woocommerce' ),
					'default' => __( 'You have reached your download limit for this period. Upgrade your membership to download more.', 'membership-for-woocommerce' ),
				),
			),
		);
		return $sections;
	}

	/**
	 * Period labels.
	 *
	 * @return array
	 */
	public static function periods() {
		return array(
			'day'   => __( 'Day', 'membership-for-woocommerce' ),
			'week'  => __( 'Week', 'membership-for-woocommerce' ),
			'month' => __( 'Month', 'membership-for-woocommerce' ),
			'term'  => __( 'Membership term', 'membership-for-woocommerce' ),
		);
	}

	/* ------------------------------------------------------------------ *
	 * Limits + counter.
	 * ------------------------------------------------------------------ */

	/**
	 * Effective limit for a user, or null when unlimited.
	 *
	 * @param int $user_id User id.
	 * @return array|null limit, period, period_key, plan_key.
	 */
	public static function user_limit( $user_id ) {

		$records = Mfw_Feature_Helper::get_active_memberships( $user_id );
		if ( ! $records ) {
			return null;
		}

		$config = (array) get_option( 'mfw_dl_limits', array() );
		$best   = null;
		foreach ( $records as $record ) {
			$row   = isset( $config[ $record['plan_key'] ] ) ? $config[ $record['plan_key'] ] : array();
			$limit = isset( $row['limit'] ) ? (int) $row['limit'] : 0;
			if ( $limit <= 0 ) {
				return null; // Any unlimited plan wins.
			}
			if ( ! $best || $limit > $best['limit'] ) {
				$period = isset( $row['period'] ) && isset( self::periods()[ $row['period'] ] ) ? $row['period'] : 'month';
				$best   = array(
					'limit'      => $limit,
					'period'     => $period,
					'period_key' => self::period_key( $period, $record ),
					'plan_key'   => $record['plan_key'],
				);
			}
		}

		/**
		 * Filters a member's effective download limit (null = unlimited).
		 *
		 * @since 3.2.0
		 * @param array|null $best    Limit.
		 * @param int        $user_id User id.
		 */
		return apply_filters( 'wps_membership_download_limit', $best, $user_id );
	}

	/**
	 * Key that changes when the counter must reset.
	 *
	 * @param string $period Period.
	 * @param array  $record Membership record.
	 * @return string
	 */
	public static function period_key( $period, $record ) {
		$now = current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- calendar periods follow the site clock.
		switch ( $period ) {
			case 'day':
				return 'day:' . gmdate( 'Y-m-d', $now );
			case 'week':
				return 'week:' . gmdate( 'o-\WW', $now );
			case 'term':
				return 'term:' . $record['ref'] . ':' . (int) $record['start'] . ':' . (int) $record['expiry'];
			default:
				return 'month:' . gmdate( 'Y-m', $now );
		}
	}

	/**
	 * Counter for the current period (resets automatically when the period changes).
	 *
	 * @param int    $user_id    User id.
	 * @param string $period_key Period key.
	 * @return array{period:string,count:int,files:array}
	 */
	public static function get_counter( $user_id, $period_key ) {
		$counter = get_user_meta( $user_id, self::COUNTER_META, true );
		if ( ! is_array( $counter ) || ! isset( $counter['period'] ) || $counter['period'] !== $period_key ) {
			$counter = array(
				'period' => $period_key,
				'count'  => 0,
				'files'  => array(),
			);
		}
		return $counter;
	}

	/**
	 * Check a download and count it when allowed.
	 *
	 * @param int    $user_id  User id.
	 * @param string $file_key Stable file identifier (e.g. "wc:{product}:{download_id}").
	 * @param bool   $count    Count it (false = check only).
	 * @return true|WP_Error
	 */
	public static function check_and_count( $user_id, $file_key, $count = true ) {

		$user_id = absint( $user_id );
		$limit   = $user_id ? self::user_limit( $user_id ) : null;
		if ( ! $limit ) {
			return true;
		}

		$counter = self::get_counter( $user_id, $limit['period_key'] );
		$grace   = (int) get_option( 'mfw_dl_grace_hours', 24 ) * HOUR_IN_SECONDS;
		$last    = isset( $counter['files'][ $file_key ] ) ? (int) $counter['files'][ $file_key ] : 0;

		if ( $last && $grace > 0 && time() - $last < $grace ) {
			return true; // Re-download inside the window: free.
		}

		if ( $counter['count'] >= $limit['limit'] ) {
			Mfw_Feature_Helper::log(
				$user_id,
				self::FEATURE,
				'blocked',
				array(
					'file'  => $file_key,
					'limit' => $limit['limit'],
				)
			);
			return new WP_Error( 'mfw_download_limit', get_option( 'mfw_dl_limit_message', __( 'You have reached your download limit for this period. Upgrade your membership to download more.', 'membership-for-woocommerce' ) ) );
		}

		if ( $count ) {
			++$counter['count'];
			$counter['files'][ $file_key ] = time();
			// Keep the file map small.
			if ( count( $counter['files'] ) > 500 ) {
				arsort( $counter['files'] );
				$counter['files'] = array_slice( $counter['files'], 0, 500, true );
			}
			update_user_meta( $user_id, self::COUNTER_META, $counter );
		}
		return true;
	}

	/**
	 * WooCommerce download handler (runs after WC's own checks, before streaming).
	 *
	 * @param string $email       Email.
	 * @param string $order_key   Order key.
	 * @param int    $product_id  Product id.
	 * @param int    $user_id     Download owner.
	 * @param string $download_id Download id.
	 * @param int    $order_id    Order id.
	 */
	public static function on_wc_download( $email, $order_key, $product_id, $user_id, $download_id, $order_id ) {

		$user_id = $user_id ? (int) $user_id : get_current_user_id();
		$result  = self::check_and_count( $user_id, 'wc:' . (int) $product_id . ':' . $download_id );
		if ( ! is_wp_error( $result ) ) {
			return;
		}

		$plans = get_option( 'wps_membership_default_plans_page', '' );
		$cta   = $plans ? get_permalink( $plans ) : home_url( '/' );

		if ( function_exists( 'wc_add_notice' ) && WC()->session && is_user_logged_in() ) {
			wc_add_notice( $result->get_error_message() . ' <a href="' . esc_url( $cta ) . '">' . esc_html__( 'Upgrade', 'membership-for-woocommerce' ) . '</a>', 'error' );
			wp_safe_redirect( wc_get_account_endpoint_url( 'downloads' ) );
			exit;
		}

		wp_die(
			esc_html( $result->get_error_message() ) . ' <a href="' . esc_url( $cta ) . '">' . esc_html__( 'Upgrade', 'membership-for-woocommerce' ) . '</a>',
			esc_html__( 'Download limit reached', 'membership-for-woocommerce' ),
			array( 'response' => 403 )
		);
	}

	/**
	 * Filter API for other download handlers.
	 *
	 * @param true|WP_Error $allowed  Current value.
	 * @param int           $user_id  User id.
	 * @param string        $file_key File key.
	 * @return true|WP_Error
	 */
	public static function filter_attempt( $allowed, $user_id, $file_key ) {
		return is_wp_error( $allowed ) ? $allowed : self::check_and_count( $user_id, $file_key );
	}

	/* ------------------------------------------------------------------ *
	 * Display.
	 * ------------------------------------------------------------------ */

	/**
	 * Usage text for a user ('' when unlimited).
	 *
	 * @param int $user_id User id.
	 * @return string
	 */
	public static function usage_text( $user_id ) {
		$limit = self::user_limit( $user_id );
		if ( ! $limit ) {
			return '';
		}
		$counter = self::get_counter( $user_id, $limit['period_key'] );
		$labels  = array(
			'day'   => __( 'today', 'membership-for-woocommerce' ),
			'week'  => __( 'this week', 'membership-for-woocommerce' ),
			'month' => __( 'this month', 'membership-for-woocommerce' ),
			'term'  => __( 'this membership term', 'membership-for-woocommerce' ),
		);
		/* translators: 1: used, 2: limit, 3: period label */
		return sprintf( __( 'Downloads used: %1$d / %2$d %3$s', 'membership-for-woocommerce' ), $counter['count'], $limit['limit'], $labels[ $limit['period'] ] );
	}

	/**
	 * My Account usage line.
	 *
	 * @param mixed $maybe_user_id User id from the membership tab action (unused elsewhere).
	 */
	public static function render_usage( $maybe_user_id = 0 ) {
		$text = is_user_logged_in() ? self::usage_text( get_current_user_id() ) : '';
		if ( $text ) {
			echo '<p class="mfw-download-usage woocommerce-info">' . esc_html( $text ) . '</p>';
		}
	}

	/**
	 * Member post metabox (purchase mode).
	 */
	public static function add_member_metabox() {
		add_meta_box(
			'mfw-download-usage',
			__( 'Download usage', 'membership-for-woocommerce' ),
			static function ( $post ) {
				self::render_admin_box( get_userdata( (int) $post->post_author ) );
			},
			'wps_cpt_members',
			'side'
		);
	}

	/**
	 * Usage + reset link (user profile and member screen).
	 *
	 * @param WP_User|false $user User.
	 */
	public static function render_admin_box( $user ) {
		if ( ! $user instanceof WP_User || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$text = self::usage_text( $user->ID );
		$url  = wp_nonce_url( admin_url( 'admin-post.php?action=mfw_dl_reset&user_id=' . $user->ID ), 'mfw_dl_reset_' . $user->ID );
		echo '<div class="mfw-download-admin"><h3 style="margin-top:0">' . esc_html__( 'Membership downloads', 'membership-for-woocommerce' ) . '</h3>';
		echo '<p>' . esc_html( $text ? $text : __( 'Unlimited (no download limit applies).', 'membership-for-woocommerce' ) ) . '</p>';
		if ( $text ) {
			echo '<p><a class="button" href="' . esc_url( $url ) . '">' . esc_html__( 'Reset counter', 'membership-for-woocommerce' ) . '</a></p>';
		}
		echo '</div>';
	}

	/**
	 * Reset a member's counter.
	 */
	public static function handle_reset() {
		$user_id = isset( $_GET['user_id'] ) ? absint( $_GET['user_id'] ) : 0;
		check_admin_referer( 'mfw_dl_reset_' . $user_id );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'membership-for-woocommerce' ), 403 );
		}
		delete_user_meta( $user_id, self::COUNTER_META );
		Mfw_Feature_Helper::log( $user_id, self::FEATURE, 'reset', array() );
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'user-edit.php?user_id=' . $user_id ) );
		exit;
	}
}

Mfw_Feature_Download_Limits::init();
