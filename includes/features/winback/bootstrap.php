<?php
/**
 * WPS-8541 — Win-back Email for Expired Members.
 *
 * When a membership lapses (expired or cancelled, both modes) the member enters a win-back
 * sequence of up to 3 emails sent X days after the lapse, each with an optional personal
 * single-use coupon and a one-click rejoin link that pre-applies it. The sequence stops as
 * soon as the member is active again; rejoins and recovered revenue are reported.
 *
 * @package    Membership_For_Woocommerce
 * @subpackage Membership_For_Woocommerce/includes/features/winback
 * @since      3.2.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Win-back feature.
 */
class Mfw_Feature_Winback {

	const FEATURE    = 'winback';
	const STATE_META = 'mfw_winback_state';
	const RUN_HOOK   = 'mfw_winback_run';
	const STEPS      = 3;
	const QUERY_ARG  = 'mfw_rejoin';

	/**
	 * Boot.
	 */
	public static function init() {

		add_filter( 'mfw_feature_settings_sections', array( __CLASS__, 'settings' ) );

		// Lapse / rejoin tracking runs even when sending is disabled, so enabling later works.
		add_action( 'added_post_meta', array( __CLASS__, 'on_member_meta' ), 10, 4 );
		add_action( 'updated_post_meta', array( __CLASS__, 'on_member_meta' ), 10, 4 );
		add_action( 'mfw_role_based_after_revoke_level', array( __CLASS__, 'on_role_revoked' ), 10, 2 );
		add_action( 'mfw_role_based_after_assign_level', array( __CLASS__, 'on_role_assigned' ), 10, 2 );
		add_action( 'woocommerce_order_status_processing', array( __CLASS__, 'track_revenue' ) );
		add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'track_revenue' ) );

		if ( ! Mfw_Feature_Helper::enabled( 'mfw_wb_enable' ) ) {
			return;
		}

		add_action( 'init', array( __CLASS__, 'schedule' ) );
		add_action( self::RUN_HOOK, array( __CLASS__, 'run' ) );
		add_action( 'wp_loaded', array( __CLASS__, 'capture_rejoin_link' ), 30 );
		add_action( 'woocommerce_add_to_cart', array( __CLASS__, 'apply_rejoin_coupon' ), 30 );
		add_action( 'woocommerce_cart_loaded_from_session', array( __CLASS__, 'apply_rejoin_coupon' ), 30 );
	}

	/* ------------------------------------------------------------------ *
	 * Settings + report.
	 * ------------------------------------------------------------------ */

	/**
	 * Settings section.
	 *
	 * @param array $sections Sections.
	 * @return array
	 */
	public static function settings( $sections ) {

		$defaults = array(
			1 => array( 3, __( 'We miss you, {name}', 'membership-for-woocommerce' ), __( "Hi {name},\n\nYour {plan} membership has ended. Come back any time — here is {coupon_text} to make it easier.\n\n{rejoin_link}", 'membership-for-woocommerce' ), 'percent', 10 ),
			2 => array( 15, __( 'Your member perks are waiting', 'membership-for-woocommerce' ), __( "Hi {name},\n\nRejoin {plan} today and pick up where you left off: {rejoin_link}", 'membership-for-woocommerce' ), 'percent', 15 ),
			3 => array( 30, __( 'Last chance: {coupon_text} to rejoin', 'membership-for-woocommerce' ), __( "Hi {name},\n\nThis is our best offer — {coupon_text}. Use code {coupon} or just click: {rejoin_link}", 'membership-for-woocommerce' ), 'percent', 20 ),
		);

		$fields = array(
			array(
				'id'      => 'mfw_wb_enable',
				'type'    => 'checkbox',
				'label'   => __( 'Enable win-back emails', 'membership-for-woocommerce' ),
				'default' => 'no',
			),
		);

		foreach ( $defaults as $step => $d ) {
			$fields[] = array(
				'type'  => 'heading',
				/* translators: %d: step number */
				'label' => sprintf( __( 'Email %d', 'membership-for-woocommerce' ), $step ),
			);
			$fields[] = array(
				'id'      => "mfw_wb_{$step}_enable",
				'type'    => 'checkbox',
				'label'   => __( 'Send this email', 'membership-for-woocommerce' ),
				'default' => 1 === $step ? 'yes' : 'no',
			);
			$fields[] = array(
				'id'      => "mfw_wb_{$step}_days",
				'type'    => 'number',
				'label'   => __( 'Days after expiry / cancel', 'membership-for-woocommerce' ),
				'min'     => 0,
				'max'     => 365,
				'default' => $d[0],
			);
			$fields[] = array(
				'id'      => "mfw_wb_{$step}_subject",
				'type'    => 'text',
				'label'   => __( 'Subject', 'membership-for-woocommerce' ),
				'default' => $d[1],
			);
			$fields[] = array(
				'id'      => "mfw_wb_{$step}_body",
				'type'    => 'editor',
				'label'   => __( 'Body', 'membership-for-woocommerce' ),
				'desc'    => __( 'Tags: {name}, {plan}, {coupon}, {coupon_text}, {rejoin_link}, {rejoin_url}, {site_name}', 'membership-for-woocommerce' ),
				'default' => $d[2],
			);
			$fields[] = array(
				'id'      => "mfw_wb_{$step}_coupon_type",
				'type'    => 'select',
				'label'   => __( 'Coupon', 'membership-for-woocommerce' ),
				'options' => array(
					'none'       => __( 'No coupon', 'membership-for-woocommerce' ),
					'percent'    => __( '% discount', 'membership-for-woocommerce' ),
					'fixed_cart' => __( 'Fixed amount', 'membership-for-woocommerce' ),
				),
				'default' => $d[3],
			);
			$fields[] = array(
				'id'      => "mfw_wb_{$step}_coupon_amount",
				'type'    => 'number',
				'label'   => __( 'Coupon amount', 'membership-for-woocommerce' ),
				'min'     => 0,
				'step'    => '0.01',
				'default' => $d[4],
			);
			$fields[] = array(
				'id'      => "mfw_wb_{$step}_coupon_days",
				'type'    => 'number',
				'label'   => __( 'Coupon valid for (days)', 'membership-for-woocommerce' ),
				'min'     => 1,
				'max'     => 365,
				'default' => 14,
			);
		}

		$sections['winback'] = array(
			'title'       => __( 'Win-back Emails', 'membership-for-woocommerce' ),
			'description' => __( 'Re-engage expired and cancelled members with up to 3 emails. Each can include a personal single-use coupon (restricted to the member\'s email) and a one-click rejoin link that applies it. The sequence stops when the member rejoins, and members who turned off membership emails are skipped.', 'membership-for-woocommerce' ),
			'fields'      => $fields,
			'render'      => array( __CLASS__, 'render_report' ),
		);
		return $sections;
	}

	/**
	 * Option with field default.
	 *
	 * @param int    $step Step.
	 * @param string $name Field suffix.
	 * @return mixed
	 */
	public static function step_option( $step, $name ) {
		$value = get_option( "mfw_wb_{$step}_{$name}", null );
		if ( null !== $value && '' !== $value ) {
			return $value;
		}
		foreach ( self::settings( array() )['winback']['fields'] as $field ) {
			if ( isset( $field['id'] ) && "mfw_wb_{$step}_{$name}" === $field['id'] ) {
				return $field['default'];
			}
		}
		return '';
	}

	/**
	 * Report numbers.
	 *
	 * @return array{sent:int,rejoined:int,revenue:float,in_sequence:int}
	 */
	public static function stats() {
		global $wpdb;
		$revenue = 0.0;
		foreach ( $wpdb->get_col( $wpdb->prepare( 'SELECT details FROM %i WHERE feature = %s AND action = %s', Mfw_Feature_Core::log_table(), self::FEATURE, 'revenue' ) ) as $json ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$d        = json_decode( (string) $json, true );
			$revenue += isset( $d['total'] ) ? (float) $d['total'] : 0;
		}
		return array(
			'sent'        => Mfw_Feature_Helper::count_logs( self::FEATURE, 'sent' ),
			'rejoined'    => Mfw_Feature_Helper::count_logs( self::FEATURE, 'rejoined' ),
			'revenue'     => $revenue,
			'in_sequence' => count(
				get_users(
					array(
						'meta_key'     => self::STATE_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
						'meta_value'   => '"status";s:6:"active"', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
						'meta_compare' => 'LIKE',
						'fields'       => 'ID',
						'number'       => 5000,
					)
				)
			),
		);
	}

	/**
	 * Report under the settings.
	 */
	public static function render_report() {
		$s = self::stats();
		echo '<hr /><h2>' . esc_html__( 'Report', 'membership-for-woocommerce' ) . '</h2><div class="mfw-feature-stats">';
		printf( '<div class="mfw-feature-stat"><strong>%s</strong>%s</div>', esc_html( $s['sent'] ), esc_html__( 'Emails sent', 'membership-for-woocommerce' ) );
		printf( '<div class="mfw-feature-stat"><strong>%s</strong>%s</div>', esc_html( $s['rejoined'] ), esc_html__( 'Rejoins after a win-back email', 'membership-for-woocommerce' ) );
		printf( '<div class="mfw-feature-stat"><strong>%s</strong>%s</div>', wp_kses_post( wc_price( $s['revenue'] ) ), esc_html__( 'Revenue recovered', 'membership-for-woocommerce' ) );
		printf( '<div class="mfw-feature-stat"><strong>%s</strong>%s</div>', esc_html( $s['in_sequence'] ), esc_html__( 'Members in sequence', 'membership-for-woocommerce' ) );
		echo '</div>';
	}

	/* ------------------------------------------------------------------ *
	 * Lapse / rejoin tracking.
	 * ------------------------------------------------------------------ */

	/**
	 * Win-back state of a user.
	 *
	 * @param int $user_id User id.
	 * @return array
	 */
	public static function get_state( $user_id ) {
		$state = get_user_meta( $user_id, self::STATE_META, true );
		return is_array( $state ) ? $state : array();
	}

	/**
	 * Start (or restart) a sequence after a lapse.
	 *
	 * @param int    $user_id   User id.
	 * @param string $plan_key  Plan key.
	 * @param string $plan_name Plan name.
	 * @param string $reason    expired|cancelled.
	 */
	public static function start( $user_id, $plan_key, $plan_name, $reason ) {
		if ( ! $user_id || Mfw_Feature_Helper::is_active_member( $user_id ) ) {
			return;
		}
		$state = self::get_state( $user_id );
		if ( ! empty( $state['status'] ) && 'active' === $state['status'] && time() - (int) $state['lapsed_at'] < DAY_IN_SECONDS ) {
			return; // Already started for this lapse (e.g. several memberships ended together).
		}
		update_user_meta(
			$user_id,
			self::STATE_META,
			array(
				'status'    => 'active',
				'lapsed_at' => time(),
				'plan_key'  => $plan_key,
				'plan_name' => $plan_name,
				'reason'    => $reason,
				'sent'      => array(),
				'coupons'   => array(),
			)
		);
		Mfw_Feature_Helper::log(
			$user_id,
			self::FEATURE,
			'lapsed',
			array(
				'plan'   => $plan_name,
				'reason' => $reason,
			)
		);
	}

	/**
	 * Mark a member as rejoined (stops the sequence).
	 *
	 * @param int $user_id User id.
	 */
	public static function rejoined( $user_id ) {
		$state = self::get_state( $user_id );
		if ( empty( $state['status'] ) || 'active' !== $state['status'] ) {
			return;
		}
		$state['status']      = 'rejoined';
		$state['rejoined_at'] = time();
		update_user_meta( $user_id, self::STATE_META, $state );
		if ( ! empty( $state['sent'] ) ) {
			Mfw_Feature_Helper::log( $user_id, self::FEATURE, 'rejoined', array( 'plan' => $state['plan_name'] ) );
		}
	}

	/**
	 * Purchase mode: react to member_status changes.
	 *
	 * @param int    $meta_id   Meta id.
	 * @param int    $object_id Post id.
	 * @param string $meta_key  Meta key.
	 * @param mixed  $value     Value.
	 */
	public static function on_member_meta( $meta_id, $object_id, $meta_key, $value ) {
		if ( 'member_status' !== $meta_key || 'wps_cpt_members' !== get_post_type( $object_id ) ) {
			return;
		}
		$user_id = (int) get_post_field( 'post_author', $object_id );
		if ( 'complete' === $value ) {
			self::rejoined( $user_id );
		} elseif ( in_array( $value, array( 'expired', 'cancelled' ), true ) ) {
			$record = Mfw_Feature_Helper::get_purchase_record( $object_id );
			self::start( $user_id, $record ? $record['plan_key'] : '', $record ? $record['plan_name'] : '', $value );
		}
	}

	/**
	 * Role mode: level revoked (expiry cron or cancel; pauses are silent and never reach here).
	 *
	 * @param int   $user_id User id.
	 * @param array $level   Level.
	 */
	public static function on_role_revoked( $user_id, $level ) {
		self::start( (int) $user_id, 'r' . (int) $level['id'], $level['name'], 'expired' );
	}

	/**
	 * Role mode: level assigned.
	 *
	 * @param int   $user_id User id.
	 * @param array $level   Level.
	 */
	public static function on_role_assigned( $user_id, $level ) {
		self::rejoined( (int) $user_id );
	}

	/**
	 * Attribute revenue of orders that used a win-back coupon.
	 *
	 * @param int $order_id Order id.
	 */
	public static function track_revenue( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order || $order->get_meta( '_mfw_winback_tracked' ) ) {
			return;
		}
		$user_id = $order->get_customer_id();
		$state   = $user_id ? self::get_state( $user_id ) : array();
		if ( empty( $state['coupons'] ) ) {
			return;
		}
		$used = array_intersect( array_map( 'strtolower', $order->get_coupon_codes() ), array_map( 'strtolower', (array) $state['coupons'] ) );
		if ( ! $used ) {
			return;
		}
		$order->update_meta_data( '_mfw_winback_tracked', 1 );
		$order->save();
		Mfw_Feature_Helper::log(
			$user_id,
			self::FEATURE,
			'revenue',
			array(
				'order'  => $order->get_id(),
				'total'  => (float) $order->get_total(),
				'coupon' => reset( $used ),
			)
		);
	}

	/* ------------------------------------------------------------------ *
	 * Sending.
	 * ------------------------------------------------------------------ */

	/**
	 * Hourly runner.
	 */
	public static function schedule() {
		Mfw_Feature_Helper::ensure_hourly( self::RUN_HOOK );
	}

	/**
	 * Send every due email (one per member per run; later steps supersede missed earlier ones).
	 *
	 * @param int $limit Max members per run.
	 * @return int Emails sent.
	 */
	public static function run( $limit = 200 ) {

		$sent  = 0;
		$users = get_users(
			array(
				'meta_key'     => self::STATE_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'   => '"status";s:6:"active"', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'meta_compare' => 'LIKE',
				'fields'       => 'ID',
				'number'       => (int) $limit,
			)
		);

		foreach ( $users as $user_id ) {
			$user_id = (int) $user_id;
			$state   = self::get_state( $user_id );

			if ( Mfw_Feature_Helper::is_active_member( $user_id ) ) {
				self::rejoined( $user_id );
				continue;
			}

			$step = self::due_step( $state );
			if ( ! $step ) {
				if ( self::sequence_finished( $state ) ) {
					$state['status'] = 'finished';
					update_user_meta( $user_id, self::STATE_META, $state );
				}
				continue;
			}

			// Mark first so a crash or parallel runner can never send twice.
			for ( $i = 1; $i <= $step; $i++ ) {
				if ( empty( $state['sent'][ $i ] ) ) {
					$state['sent'][ $i ] = $i === $step ? time() : 'skipped';
				}
			}
			update_user_meta( $user_id, self::STATE_META, $state );

			if ( Mfw_Feature_Helper::email_opted_out( $user_id ) ) {
				continue;
			}

			if ( self::send_step( $user_id, $step, $state ) ) {
				++$sent;
			}
		}

		return $sent;
	}

	/**
	 * Highest enabled step that is due and not sent yet.
	 *
	 * @param array $state State.
	 * @return int 0 when none.
	 */
	public static function due_step( $state ) {
		$due = 0;
		for ( $step = 1; $step <= self::STEPS; $step++ ) {
			if ( 'yes' !== self::step_option( $step, 'enable' ) || ! empty( $state['sent'][ $step ] ) ) {
				continue;
			}
			if ( time() >= (int) $state['lapsed_at'] + (int) self::step_option( $step, 'days' ) * DAY_IN_SECONDS ) {
				$due = $step;
			}
		}
		return $due;
	}

	/**
	 * Whether no enabled step remains.
	 *
	 * @param array $state State.
	 * @return bool
	 */
	private static function sequence_finished( $state ) {
		for ( $step = 1; $step <= self::STEPS; $step++ ) {
			if ( 'yes' === self::step_option( $step, 'enable' ) && empty( $state['sent'][ $step ] ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Send one step.
	 *
	 * @param int   $user_id User id.
	 * @param int   $step    Step.
	 * @param array $state   State.
	 * @return bool
	 */
	public static function send_step( $user_id, $step, $state ) {

		$user = get_userdata( $user_id );
		$code = '';
		$type = self::step_option( $step, 'coupon_type' );
		if ( in_array( $type, array( 'percent', 'fixed_cart' ), true ) ) {
			$code = Mfw_Feature_Helper::create_coupon(
				array(
					'type'        => $type,
					'amount'      => (float) self::step_option( $step, 'coupon_amount' ),
					'days'        => (int) self::step_option( $step, 'coupon_days' ),
					'email'       => $user ? $user->user_email : '',
					'prefix'      => 'BACK',
					'description' => __( 'Membership win-back offer', 'membership-for-woocommerce' ),
				)
			);
			if ( $code ) {
				$state                     = self::get_state( $user_id );
				$state['coupons'][ $step ] = $code;
				update_user_meta( $user_id, self::STATE_META, $state );
			}
		}

		$plan_key = ! empty( $state['plan_key'] ) && Mfw_Feature_Helper::get_plan( $state['plan_key'] ) ? $state['plan_key'] : '';
		$base_url = $plan_key ? Mfw_Feature_Helper::plan_purchase_url( $plan_key ) : home_url( '/' );
		$url      = $code ? add_query_arg( self::QUERY_ARG, rawurlencode( $code ), $base_url ) : $base_url;
		$amount   = (float) self::step_option( $step, 'coupon_amount' );

		$tags = array_merge(
			Mfw_Feature_Helper::base_tags( $user_id ),
			array(
				'plan'        => isset( $state['plan_name'] ) ? $state['plan_name'] : '',
				'coupon'      => $code,
				'coupon_text' => $code ? ( 'percent' === $type ? wc_format_decimal( $amount, 0 ) . '% off' : wp_strip_all_tags( wc_price( $amount ) ) . ' off' ) : '',
				'rejoin_url'  => $url,
				'rejoin_link' => '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Rejoin now', 'membership-for-woocommerce' ) . '</a>',
			)
		);

		$ok = Mfw_Feature_Helper::send_email( $user_id, self::step_option( $step, 'subject' ), self::step_option( $step, 'body' ), $tags );
		Mfw_Feature_Helper::log(
			$user_id,
			self::FEATURE,
			$ok ? 'sent' : 'failed',
			array(
				'step'   => $step,
				'coupon' => $code,
			)
		);
		return $ok;
	}

	/* ------------------------------------------------------------------ *
	 * Rejoin link.
	 * ------------------------------------------------------------------ */

	/**
	 * Remember the coupon from a rejoin link in the WooCommerce session.
	 */
	public static function capture_rejoin_link() {
		if ( empty( $_GET[ self::QUERY_ARG ] ) || is_admin() || ! function_exists( 'WC' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public link; coupon is validated by WooCommerce.
			return;
		}
		$code = wc_format_coupon_code( sanitize_text_field( wp_unslash( $_GET[ self::QUERY_ARG ] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! $code || ! wc_get_coupon_id_by_code( $code ) ) {
			return;
		}
		if ( WC()->session && ! WC()->session->has_session() ) {
			WC()->session->set_customer_session_cookie( true );
		}
		if ( WC()->session ) {
			WC()->session->set( 'mfw_rejoin_coupon', $code );
		}
		self::apply_rejoin_coupon();
	}

	/**
	 * Apply the remembered coupon once a membership is in the cart.
	 */
	public static function apply_rejoin_coupon() {
		static $running = false;
		if ( $running || ! function_exists( 'WC' ) || ! WC()->session || ! WC()->cart ) {
			return;
		}
		$code = WC()->session->get( 'mfw_rejoin_coupon' );
		if ( ! $code || WC()->cart->has_discount( $code ) ) {
			return;
		}
		$default = absint( get_option( 'wps_membership_default_product', 0 ) );
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( ! empty( $item['plan_id'] ) || ( $default && (int) $item['product_id'] === $default ) || self::is_level_product( (int) $item['product_id'] ) ) {
				$running = true;
				WC()->cart->apply_coupon( $code );
				$running = false;
				WC()->session->set( 'mfw_rejoin_coupon', null );
				return;
			}
		}
	}

	/**
	 * Whether a product sells a role level.
	 *
	 * @param int $product_id Product id.
	 * @return bool
	 */
	private static function is_level_product( $product_id ) {
		if ( ! Mfw_Feature_Helper::is_role_mode() ) {
			return false;
		}
		foreach ( Mfw_Role_Based_Repository::get_levels() as $level ) {
			if ( (int) $level['wc_product_id'] === $product_id ) {
				return true;
			}
		}
		return false;
	}
}

Mfw_Feature_Winback::init();
