<?php
/**
 * Mode-agnostic helpers shared by the feature modules.
 *
 * Plans/levels are addressed by a "plan key": `p{plan_post_id}` in purchase mode and
 * `r{level_id}` in role mode. A user's membership is addressed by a "ref":
 * `m{member_post_id}` (purchase) or `r{level_id}` (role, per user).
 *
 * @package    Membership_For_Woocommerce
 * @subpackage Membership_For_Woocommerce/includes/features
 * @since      3.2.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Feature helper.
 */
class Mfw_Feature_Helper {

	/**
	 * Action Scheduler group used by every feature.
	 */
	const AS_GROUP = 'mfw-features';

	/**
	 * Whether role-based mode is active.
	 *
	 * @return bool
	 */
	public static function is_role_mode() {
		return class_exists( 'Mfw_Mode_Controller' ) && Mfw_Mode_Controller::is_role_mode();
	}

	/**
	 * Read a yes/no option.
	 *
	 * @param string $key     Option name.
	 * @param string $default Default yes/no.
	 * @return bool
	 */
	public static function enabled( $key, $default = 'no' ) {
		return 'yes' === get_option( $key, $default );
	}

	/* ------------------------------------------------------------------ *
	 * Plans / levels.
	 * ------------------------------------------------------------------ */

	/**
	 * All plans/levels of the active mode.
	 *
	 * @param bool $force_mode Optional 'purchase'|'role' to read the other mode.
	 * @return array plan_key => array{key,id,name,price,lifetime,rank,mode,description}
	 */
	public static function get_plans( $force_mode = '' ) {

		static $cache = array();

		$mode = $force_mode ? $force_mode : ( self::is_role_mode() ? 'role' : 'purchase' );
		if ( isset( $cache[ $mode ] ) ) {
			return $cache[ $mode ];
		}

		$plans = array();

		if ( 'role' === $mode ) {
			if ( class_exists( 'Mfw_Role_Based_Repository' ) ) {
				foreach ( (array) Mfw_Role_Based_Repository::get_levels() as $level ) {
					if ( 'active' !== $level['status'] ) {
						continue;
					}
					$key           = 'r' . absint( $level['id'] );
					$plans[ $key ] = array(
						'key'         => $key,
						'id'          => absint( $level['id'] ),
						'name'        => $level['name'],
						'price'       => (float) $level['price'],
						'lifetime'    => 0 === (int) $level['expiry_days'],
						'duration'    => (int) $level['expiry_days'] > 0 ? sprintf( /* translators: %d: days */ _n( '%d day', '%d days', (int) $level['expiry_days'], 'membership-for-woocommerce' ), (int) $level['expiry_days'] ) : __( 'Lifetime', 'membership-for-woocommerce' ),
						'rank'        => (int) $level['level_rank'],
						'mode'        => 'role',
						'description' => (string) $level['description'],
					);
				}
			}
		} else {
			$posts = get_posts(
				array(
					'post_type'      => 'wps_cpt_membership',
					'post_status'    => 'publish',
					'posts_per_page' => -1,
					'orderby'        => 'menu_order title',
					'order'          => 'ASC',
				)
			);
			foreach ( $posts as $post ) {
				$price         = (float) wps_membership_get_meta_data( $post->ID, 'wps_membership_plan_price', true );
				$access        = wps_membership_get_meta_data( $post->ID, 'wps_membership_plan_name_access_type', true );
				$duration      = wps_membership_get_meta_data( $post->ID, 'wps_membership_plan_duration', true );
				$duration_type = wps_membership_get_meta_data( $post->ID, 'wps_membership_plan_duration_type', true );
				$key           = 'p' . $post->ID;
				$plans[ $key ] = array(
					'key'         => $key,
					'id'          => $post->ID,
					'name'        => $post->post_title,
					'price'       => $price,
					'lifetime'    => 'lifetime' === $access,
					'duration'    => 'lifetime' === $access ? __( 'Lifetime', 'membership-for-woocommerce' ) : trim( $duration . ' ' . $duration_type ),
					'rank'        => (int) round( $price * 100 ),
					'mode'        => 'purchase',
					'description' => wp_strip_all_tags( (string) wps_membership_get_meta_data( $post->ID, 'wps_membership_plan_description', true ) ),
				);
			}
		}

		/**
		 * Filters the plans/levels list used by feature modules.
		 *
		 * @since 3.2.0
		 * @param array  $plans Plans keyed by plan key.
		 * @param string $mode  purchase|role.
		 */
		$cache[ $mode ] = apply_filters( 'mfw_feature_plans', $plans, $mode );
		return $cache[ $mode ];
	}

	/**
	 * Plan options for selects: plan_key => name.
	 *
	 * @return array
	 */
	public static function get_plan_options() {
		return wp_list_pluck( self::get_plans(), 'name' );
	}

	/**
	 * Single plan by key.
	 *
	 * @param string $key Plan key.
	 * @return array|null
	 */
	public static function get_plan( $key ) {
		$plans = self::get_plans( 0 === strpos( (string) $key, 'r' ) ? 'role' : 'purchase' );
		return isset( $plans[ $key ] ) ? $plans[ $key ] : null;
	}

	/**
	 * URL where a visitor can buy/join a plan.
	 *
	 * @param string $key Plan key.
	 * @return string
	 */
	public static function plan_purchase_url( $key ) {

		$url  = '';
		$plan = self::get_plan( $key );

		if ( $plan && 'purchase' === $plan['mode'] ) {
			$page_id = get_option( 'wps_membership_default_plans_page', '' );
			if ( $page_id ) {
				$url = add_query_arg(
					array(
						'plan_id' => $plan['id'],
						'prod_id' => absint( get_option( 'wps_membership_default_product', 0 ) ),
					),
					get_permalink( $page_id )
				);
			}
		} elseif ( $plan && class_exists( 'Mfw_Role_Based_Repository' ) ) {
			$level = Mfw_Role_Based_Repository::get_level( $plan['id'] );
			if ( ! empty( $level['wc_product_id'] ) && 'publish' === get_post_status( $level['wc_product_id'] ) ) {
				$url = get_permalink( $level['wc_product_id'] );
			} elseif ( function_exists( 'wc_get_account_endpoint_url' ) ) {
				$url = wc_get_account_endpoint_url( 'role-membership' );
			}
		}

		/**
		 * Filters the purchase/join URL for a plan.
		 *
		 * @since 3.2.0
		 * @param string $url URL.
		 * @param string $key Plan key.
		 */
		return (string) apply_filters( 'mfw_feature_plan_purchase_url', $url ? $url : home_url( '/' ), $key );
	}

	/* ------------------------------------------------------------------ *
	 * User memberships.
	 * ------------------------------------------------------------------ */

	/**
	 * Every membership record of a user (both active and inactive) for the active mode.
	 *
	 * Record: ref, plan_key, plan_name, status (complete|pending|hold|cancelled|expired|paused),
	 * expiry (int timestamp, 0 = lifetime/none), lifetime (bool), mode, member_id, level_id.
	 *
	 * @param int $user_id User id.
	 * @return array[]
	 */
	public static function get_user_memberships( $user_id ) {

		$user_id = absint( $user_id );
		$records = array();
		if ( ! $user_id ) {
			return $records;
		}

		if ( self::is_role_mode() ) {
			if ( class_exists( 'Mfw_Role_Based_Repository' ) ) {
				$now = current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- matches the role module's own clock.
				foreach ( Mfw_Role_Based_Repository::get_user_level_map( $user_id ) as $level_id => $assignment ) {
					$level = Mfw_Role_Based_Repository::get_level( $level_id );
					if ( ! $level ) {
						continue;
					}
					$expiry = ! empty( $assignment['expires_at'] ) ? (int) strtotime( $assignment['expires_at'] ) : 0;
					$status = 'complete';
					if ( 'active' !== $level['status'] ) {
						$status = 'hold';
					} elseif ( $expiry && $expiry <= $now ) {
						$status = 'expired';
					}
					$records[] = array(
						'ref'       => 'r' . $level_id,
						'plan_key'  => 'r' . $level_id,
						'plan_name' => $level['name'],
						'status'    => $status,
						'expiry'    => $expiry,
						'lifetime'  => 0 === $expiry,
						'mode'      => 'role',
						'member_id' => 0,
						'level_id'  => (int) $level_id,
						'start'     => ! empty( $assignment['assigned_at'] ) ? (int) strtotime( $assignment['assigned_at'] ) : 0,
					);
				}
			}
		} else {
			$member_ids = get_posts(
				array(
					'post_type'      => 'wps_cpt_members',
					'post_status'    => 'any',
					'author'         => $user_id,
					'posts_per_page' => -1,
					'fields'         => 'ids',
				)
			);
			foreach ( $member_ids as $member_id ) {
				$record = self::get_purchase_record( $member_id );
				if ( $record ) {
					$records[] = $record;
				}
			}
		}

		/**
		 * Filters a user's membership records.
		 *
		 * @since 3.2.0
		 * @param array[] $records Records.
		 * @param int     $user_id User id.
		 */
		return apply_filters( 'mfw_feature_user_memberships', $records, $user_id );
	}

	/**
	 * Build a record for a purchase-mode member post.
	 *
	 * @param int $member_id Member post id.
	 * @return array|null
	 */
	public static function get_purchase_record( $member_id ) {

		if ( 'wps_cpt_members' !== get_post_type( $member_id ) ) {
			return null;
		}
		$plan = wps_membership_get_meta_data( $member_id, 'plan_obj', true );
		$plan = is_array( $plan ) ? $plan : array();
		$raw  = wps_membership_get_meta_data( $member_id, 'member_expiry', true );

		return array(
			'ref'       => 'm' . $member_id,
			'plan_key'  => ! empty( $plan['ID'] ) ? 'p' . absint( $plan['ID'] ) : '',
			'plan_name' => ! empty( $plan['post_title'] ) ? $plan['post_title'] : get_the_title( $member_id ),
			'status'    => (string) wps_membership_get_meta_data( $member_id, 'member_status', true ),
			'expiry'    => is_numeric( $raw ) ? (int) $raw : 0,
			'lifetime'  => 'Lifetime' === $raw || ( ! empty( $plan['wps_membership_plan_name_access_type'] ) && 'lifetime' === $plan['wps_membership_plan_name_access_type'] ),
			'mode'      => 'purchase',
			'member_id' => (int) $member_id,
			'level_id'  => 0,
			'user_id'   => (int) get_post_field( 'post_author', $member_id ),
			'start'     => (int) get_post_time( 'U', true, $member_id ),
		);
	}

	/**
	 * A single record of a user by ref.
	 *
	 * @param int    $user_id User id.
	 * @param string $ref     Ref.
	 * @return array|null
	 */
	public static function get_user_membership( $user_id, $ref ) {
		foreach ( self::get_user_memberships( $user_id ) as $record ) {
			if ( $record['ref'] === $ref ) {
				return $record;
			}
		}
		return null;
	}

	/**
	 * Whether a record currently grants access.
	 *
	 * @param array $record Record.
	 * @return bool
	 */
	public static function record_is_active( $record ) {
		if ( 'complete' !== $record['status'] ) {
			return false;
		}
		if ( 'purchase' === $record['mode'] && ! $record['lifetime'] && $record['expiry'] && $record['expiry'] < time() - DAY_IN_SECONDS ) {
			return false;
		}
		return true;
	}

	/**
	 * Active records of a user.
	 *
	 * @param int $user_id User id.
	 * @return array[]
	 */
	public static function get_active_memberships( $user_id ) {
		return array_values( array_filter( self::get_user_memberships( $user_id ), array( __CLASS__, 'record_is_active' ) ) );
	}

	/**
	 * Plan keys a user currently has access to.
	 *
	 * @param int $user_id User id.
	 * @return string[]
	 */
	public static function get_active_plan_keys( $user_id ) {
		return array_values( array_unique( array_filter( wp_list_pluck( self::get_active_memberships( $user_id ), 'plan_key' ) ) ) );
	}

	/**
	 * Whether the user is an active member (optionally of one of the given plans).
	 *
	 * @param int      $user_id   User id.
	 * @param string[] $plan_keys Optional plan keys; empty = any plan.
	 * @return bool
	 */
	public static function is_active_member( $user_id, $plan_keys = array() ) {
		$active = self::get_active_plan_keys( $user_id );
		if ( empty( $plan_keys ) ) {
			return ! empty( $active );
		}
		return (bool) array_intersect( $active, (array) $plan_keys );
	}

	/**
	 * Whether the user had a membership that is now expired or cancelled (and no active one).
	 *
	 * @param int $user_id User id.
	 * @return bool
	 */
	public static function is_lapsed_member( $user_id ) {
		if ( self::is_active_member( $user_id ) ) {
			return false;
		}
		foreach ( self::get_user_memberships( $user_id ) as $record ) {
			if ( in_array( $record['status'], array( 'expired', 'cancelled' ), true ) || ( 'complete' === $record['status'] && ! self::record_is_active( $record ) ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The user's highest active plan key (by rank / price), from an optional subset.
	 *
	 * @param int      $user_id User id.
	 * @param string[] $among   Optional subset of plan keys.
	 * @return string
	 */
	public static function get_highest_plan_key( $user_id, $among = array() ) {
		$best = '';
		$rank = PHP_INT_MIN;
		foreach ( self::get_active_plan_keys( $user_id ) as $key ) {
			if ( $among && ! in_array( $key, $among, true ) ) {
				continue;
			}
			$plan = self::get_plan( $key );
			$r    = $plan ? (int) $plan['rank'] : 0;
			if ( $r > $rank ) {
				$rank = $r;
				$best = $key;
			}
		}
		return $best;
	}

	/* ------------------------------------------------------------------ *
	 * Expiry manipulation.
	 * ------------------------------------------------------------------ */

	/**
	 * Set the expiry timestamp of a membership.
	 *
	 * @param int    $user_id User id.
	 * @param string $ref     Ref.
	 * @param int    $expiry  New timestamp (same clock as the record's `expiry`).
	 * @return bool
	 */
	public static function set_expiry( $user_id, $ref, $expiry ) {

		$expiry = (int) $expiry;
		if ( $expiry <= 0 ) {
			return false;
		}

		if ( 0 === strpos( $ref, 'm' ) ) {
			$member_id = absint( substr( $ref, 1 ) );
			if ( (int) get_post_field( 'post_author', $member_id ) !== (int) $user_id ) {
				return false;
			}
			wps_membership_update_meta_data( $member_id, 'member_expiry', $expiry );

			// Keep a linked subscription's next payment in step with the membership.
			$order_id = wps_membership_get_meta_data( $member_id, 'member_order_id', true );
			$sub_id   = $order_id ? wps_membership_get_meta_data( $order_id, 'wps_subscription_id', true ) : '';
			if ( $sub_id && 'active' === wps_membership_get_meta_data( $sub_id, 'wps_subscription_status', true ) ) {
				wps_membership_update_meta_data( $sub_id, 'wps_next_payment_date', $expiry );
			}
			return true;
		}

		if ( 0 === strpos( $ref, 'r' ) && class_exists( 'Mfw_Role_Based_Repository' ) ) {
			$level_id = absint( substr( $ref, 1 ) );
			$map      = Mfw_Role_Based_Repository::get_user_level_map( $user_id );
			if ( ! isset( $map[ $level_id ] ) ) {
				return false;
			}
			$map[ $level_id ]['expires_at'] = gmdate( 'Y-m-d H:i:s', $expiry );
			$map[ $level_id ]['reminded']   = false;
			update_user_meta( $user_id, Mfw_Role_Based_Repository::USER_LEVELS_META_KEY, $map );
			return true;
		}

		return false;
	}

	/**
	 * Human readable expiry.
	 *
	 * @param array $record Record.
	 * @return string
	 */
	public static function format_expiry( $record ) {
		if ( $record['lifetime'] || ! $record['expiry'] ) {
			return __( 'Lifetime', 'membership-for-woocommerce' );
		}
		return 'role' === $record['mode'] ? date_i18n( get_option( 'date_format' ), $record['expiry'] ) : gmdate( 'Y-m-d', $record['expiry'] );
	}

	/* ------------------------------------------------------------------ *
	 * Email.
	 * ------------------------------------------------------------------ */

	/**
	 * Whether a user has opted out of membership emails (existing "stop email" toggle).
	 *
	 * @param int $user_id User id.
	 * @return bool
	 */
	public static function email_opted_out( $user_id ) {
		if ( ! $user_id ) {
			return false;
		}
		if ( 'yes' === get_user_meta( $user_id, 'wps_mfw_email_sms', true ) ) {
			return true;
		}
		return class_exists( 'Mfw_Role_Based_Repository' ) && Mfw_Role_Based_Repository::is_user_opted_out_of_campaigns( $user_id );
	}

	/**
	 * Replace {merge_tags}.
	 *
	 * @param string $text Text.
	 * @param array  $tags tag => value (without braces).
	 * @return string
	 */
	public static function replace_tags( $text, $tags ) {
		$search  = array();
		$replace = array();
		foreach ( $tags as $tag => $value ) {
			$search[]  = '{' . $tag . '}';
			$replace[] = (string) $value;
		}
		return str_replace( $search, $replace, (string) $text );
	}

	/**
	 * Default merge tags for a user.
	 *
	 * @param int   $user_id User id.
	 * @param array $record  Optional membership record.
	 * @return array
	 */
	public static function base_tags( $user_id, $record = array() ) {
		$user = get_userdata( $user_id );
		return array(
			'name'       => $user ? $user->display_name : '',
			'first_name' => $user ? ( $user->first_name ? $user->first_name : $user->display_name ) : '',
			'email'      => $user ? $user->user_email : '',
			'site_name'  => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'site_url'   => home_url( '/' ),
			'plan'       => ! empty( $record['plan_name'] ) ? $record['plan_name'] : '',
			'expiry'     => ! empty( $record ) ? self::format_expiry( $record ) : '',
			'account'    => function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/' ),
		);
	}

	/**
	 * Send a WooCommerce-styled email.
	 *
	 * @param int|string $recipient User id or email address.
	 * @param string     $subject   Subject (merge tags allowed).
	 * @param string     $body      HTML body (merge tags allowed).
	 * @param array      $tags      Merge tags.
	 * @param bool       $force     Send even if the user opted out (transactional mails).
	 * @return bool
	 */
	public static function send_email( $recipient, $subject, $body, $tags = array(), $force = false ) {

		$user_id = is_numeric( $recipient ) ? absint( $recipient ) : 0;
		$email   = $user_id ? ( get_userdata( $user_id ) ? get_userdata( $user_id )->user_email : '' ) : sanitize_email( $recipient );
		if ( ! is_email( $email ) ) {
			return false;
		}
		if ( ! $force && self::email_opted_out( $user_id ) ) {
			return false;
		}

		$tags    = array_merge( $user_id ? self::base_tags( $user_id ) : array(), $tags );
		$subject = wp_strip_all_tags( self::replace_tags( $subject, $tags ) );
		$body    = wpautop( wp_kses_post( self::replace_tags( $body, $tags ) ) );

		if ( function_exists( 'WC' ) && WC()->mailer() ) {
			$mailer  = WC()->mailer();
			$message = $mailer->wrap_message( $subject, $body );
			return (bool) $mailer->send( $email, $subject, $message, array( 'Content-Type: text/html; charset=UTF-8' ) );
		}

		return wp_mail( $email, $subject, $body, array( 'Content-Type: text/html; charset=UTF-8' ) );
	}

	/* ------------------------------------------------------------------ *
	 * Coupons.
	 * ------------------------------------------------------------------ */

	/**
	 * Create a single-use coupon.
	 *
	 * @param array $args type (percent|fixed_cart), amount, days (validity), email (restriction), prefix, product_ids.
	 * @return string Coupon code, or '' on failure.
	 */
	public static function create_coupon( $args ) {

		if ( ! class_exists( 'WC_Coupon' ) ) {
			return '';
		}

		$args = wp_parse_args(
			$args,
			array(
				'type'        => 'percent',
				'amount'      => 0,
				'days'        => 30,
				'email'       => '',
				'prefix'      => 'MFW',
				'product_ids' => array(),
				'description' => '',
			)
		);

		if ( (float) $args['amount'] <= 0 ) {
			return '';
		}

		$code   = strtoupper( sanitize_key( $args['prefix'] ) . '-' . wp_generate_password( 8, false, false ) );
		$coupon = new WC_Coupon();
		$coupon->set_code( $code );
		$coupon->set_discount_type( 'fixed_cart' === $args['type'] ? 'fixed_cart' : 'percent' );
		$coupon->set_amount( (float) $args['amount'] );
		$coupon->set_usage_limit( 1 );
		$coupon->set_usage_limit_per_user( 1 );
		$coupon->set_individual_use( true );
		$coupon->set_description( $args['description'] );
		if ( (int) $args['days'] > 0 ) {
			$coupon->set_date_expires( time() + ( (int) $args['days'] * DAY_IN_SECONDS ) );
		}
		if ( is_email( $args['email'] ) ) {
			$coupon->set_email_restrictions( array( $args['email'] ) );
		}
		if ( $args['product_ids'] ) {
			$coupon->set_product_ids( array_map( 'absint', (array) $args['product_ids'] ) );
		}
		$coupon->save();

		return $coupon->get_id() ? $code : '';
	}

	/* ------------------------------------------------------------------ *
	 * Log.
	 * ------------------------------------------------------------------ */

	/**
	 * Write a feature log row.
	 *
	 * @param int    $user_id  User id.
	 * @param string $feature  Feature slug.
	 * @param string $action   Action slug.
	 * @param array  $details  Details (JSON encoded).
	 * @param string $ref      Membership ref.
	 * @param string $batch_id Optional batch id.
	 * @return int Row id.
	 */
	public static function log( $user_id, $feature, $action, $details = array(), $ref = '', $batch_id = '' ) {
		global $wpdb;
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			Mfw_Feature_Core::log_table(),
			array(
				'user_id'    => absint( $user_id ),
				'feature'    => substr( sanitize_key( $feature ), 0, 40 ),
				'action'     => substr( sanitize_key( $action ), 0, 40 ),
				'ref'        => substr( sanitize_text_field( $ref ), 0, 40 ),
				'batch_id'   => substr( sanitize_text_field( $batch_id ), 0, 40 ),
				'details'    => wp_json_encode( $details ),
				'actor_id'   => get_current_user_id(),
				'created_at' => current_time( 'mysql', true ),
			),
			array( '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s' )
		);
		return (int) $wpdb->insert_id;
	}

	/**
	 * Read feature log rows.
	 *
	 * @param array $args feature, action, user_id, batch_id, limit, offset.
	 * @return array[]
	 */
	public static function get_logs( $args = array() ) {
		global $wpdb;
		$args  = wp_parse_args(
			$args,
			array(
				'feature'  => '',
				'action'   => '',
				'user_id'  => 0,
				'batch_id' => '',
				'limit'    => 50,
				'offset'   => 0,
			)
		);
		$where = array( '1=1' );
		$vals  = array( Mfw_Feature_Core::log_table() );
		foreach ( array( 'feature', 'action', 'batch_id' ) as $col ) {
			if ( '' !== $args[ $col ] ) {
				$where[] = "{$col} = %s";
				$vals[]  = $args[ $col ];
			}
		}
		if ( $args['user_id'] ) {
			$where[] = 'user_id = %d';
			$vals[]  = $args['user_id'];
		}
		$vals[] = absint( $args['limit'] );
		$vals[] = absint( $args['offset'] );
		$sql    = 'SELECT * FROM %i WHERE ' . implode( ' AND ', $where ) . ' ORDER BY id DESC LIMIT %d OFFSET %d';
		$rows   = $wpdb->get_results( $wpdb->prepare( $sql, $vals ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- $where only holds fixed column placeholders.
		foreach ( $rows as &$row ) {
			$row['details'] = json_decode( (string) $row['details'], true );
		}
		return $rows;
	}

	/**
	 * Count feature log rows.
	 *
	 * @param string $feature Feature slug.
	 * @param string $action  Action slug.
	 * @return int
	 */
	public static function count_logs( $feature, $action ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE feature = %s AND action = %s', Mfw_Feature_Core::log_table(), $feature, $action ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/* ------------------------------------------------------------------ *
	 * Scheduling.
	 * ------------------------------------------------------------------ */

	/**
	 * Schedule a single background action (Action Scheduler when available).
	 *
	 * @param string $hook      Hook.
	 * @param int    $timestamp When (UTC).
	 * @param array  $args      Args.
	 */
	public static function schedule( $hook, $timestamp, $args = array() ) {
		if ( function_exists( 'as_schedule_single_action' ) ) {
			as_schedule_single_action( (int) $timestamp, $hook, $args, self::AS_GROUP );
		} else {
			wp_schedule_single_event( (int) $timestamp, $hook, $args );
		}
	}

	/**
	 * Unschedule a background action.
	 *
	 * @param string $hook Hook.
	 * @param array  $args Args.
	 */
	public static function unschedule( $hook, $args = array() ) {
		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			as_unschedule_all_actions( $hook, $args, self::AS_GROUP );
		}
		wp_clear_scheduled_hook( $hook, $args );
	}

	/**
	 * Make sure a daily recurring action exists.
	 *
	 * @param string $hook Hook.
	 */
	public static function ensure_daily( $hook ) {
		if ( function_exists( 'as_has_scheduled_action' ) ) {
			if ( ! as_has_scheduled_action( $hook, array(), self::AS_GROUP ) ) {
				as_schedule_recurring_action( time() + 300, DAY_IN_SECONDS, $hook, array(), self::AS_GROUP );
			}
		} elseif ( ! wp_next_scheduled( $hook ) ) {
			wp_schedule_event( time() + 300, 'daily', $hook );
		}
	}

	/**
	 * Make sure an hourly recurring action exists.
	 *
	 * @param string $hook Hook.
	 */
	public static function ensure_hourly( $hook ) {
		if ( function_exists( 'as_has_scheduled_action' ) ) {
			if ( ! as_has_scheduled_action( $hook, array(), self::AS_GROUP ) ) {
				as_schedule_recurring_action( time() + 120, HOUR_IN_SECONDS, $hook, array(), self::AS_GROUP );
			}
		} elseif ( ! wp_next_scheduled( $hook ) ) {
			wp_schedule_event( time() + 120, 'hourly', $hook );
		}
	}

	/**
	 * Render a feature template, allowing theme overrides in
	 * yourtheme/membership-for-woocommerce/features/<template>.
	 *
	 * @param string $template Relative template path (e.g. pause/myaccount.php).
	 * @param array  $vars     Variables.
	 */
	public static function template( $template, $vars = array() ) {
		$theme_file = locate_template( 'membership-for-woocommerce/features/' . $template );
		$file       = $theme_file ? $theme_file : __DIR__ . '/' . $template;
		if ( file_exists( $file ) ) {
			extract( $vars, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
			include $file;
		}
	}
}
