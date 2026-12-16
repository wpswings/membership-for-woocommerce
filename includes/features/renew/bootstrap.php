<?php
/**
 * Renew Membership.
 *
 * Gives members a way to renew a non-subscription (manual) membership themselves:
 * a "Renew" button on My Account and a renew URL for emails. A membership can be renewed
 * once it is inside the expiry-reminder window (the "days before expiry" setting used for
 * the about-to-expire email) or after it has expired.
 *
 * Renewing is a normal purchase of the same plan. When that purchase completes, the
 * existing membership is extended in place: the new term is added on top of the remaining
 * days (or from today when it has already expired), and the member record created by the
 * renewal order is retired with the status "renewed" and hidden from the member. Keeping the
 * original record means everything keyed to it (teams, pause history, dunning, logs) carries
 * on. If the renewal order is later cancelled or refunded, the extension is reverted.
 *
 * Subscription memberships are left alone: Subscriptions for WooCommerce renews them.
 *
 * @package    Membership_For_Woocommerce
 * @subpackage Membership_For_Woocommerce/includes/features/renew
 * @since      3.2.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renew membership feature.
 */
class Mfw_Feature_Renew {

	const FEATURE      = 'renew';
	const STATUS       = 'renewed';
	const META_OF      = 'mfw_renewal_of';      // On the retired record: the membership it renewed.
	const META_APPLIED = 'mfw_renewal_applied'; // On the retired record: what was changed, for revert.
	const META_ORDERS  = 'mfw_renewal_orders';  // On the renewed membership: renewal order ids.

	/**
	 * Member records touched in this request, processed at shutdown.
	 *
	 * @var array
	 */
	private static $queue = array();

	/**
	 * Set while this module writes meta, so its own writes are not queued again.
	 *
	 * @var bool
	 */
	private static $busy = false;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'added_post_meta', array( __CLASS__, 'watch' ), 10, 4 );
		add_action( 'updated_post_meta', array( __CLASS__, 'watch' ), 10, 4 );
		// Before Pro automation flushes its events (priority 1), so they see the final state.
		add_action( 'shutdown', array( __CLASS__, 'process' ), 0 );

		add_filter( 'wps_msfw_allow_duplicate_membership_purchase', array( __CLASS__, 'allow_purchase' ), 10, 2 );
		add_action( 'wps_msfw_membership_tab_actions', array( __CLASS__, 'account_button' ), 10, 2 );
		add_filter( 'mfw_feature_user_memberships', array( __CLASS__, 'hide_retired' ) );
		add_filter( 'mfwp_feature_user_memberships', array( __CLASS__, 'hide_retired' ) );
	}

	/* ------------------------------------------------------------------ *
	 * Public API.
	 * ------------------------------------------------------------------ */

	/**
	 * Days before expiry from which a membership can be renewed.
	 *
	 * @return int
	 */
	public static function window_days() {
		$days = absint( get_option( 'wps_membership_number_of_expiry_days', 0 ) );

		/**
		 * Filters how many days before expiry a membership can be renewed.
		 *
		 * @since 3.2.0
		 * @param int $days Days (default: the about-to-expire email setting, else 30).
		 */
		return (int) apply_filters( 'mfw_renew_window_days', $days > 0 ? $days : 30 );
	}

	/**
	 * Whether a member record can be renewed by its owner now.
	 *
	 * @param int $member_id Member post id.
	 * @return bool
	 */
	public static function is_renewable( $member_id ) {
		$member_id = absint( $member_id );
		$result    = false;
		$record    = Mfw_Feature_Helper::is_role_mode() ? null : Mfw_Feature_Helper::get_purchase_record( $member_id );

		if ( $record && ! $record['lifetime'] && $record['expiry'] && ! self::is_retired( $member_id ) && ! self::is_subscription( $member_id )
			&& $record['plan_key'] && Mfw_Feature_Helper::get_plan( $record['plan_key'] ) ) {
			if ( 'expired' === $record['status'] ) {
				$result = true;
			} elseif ( 'complete' === $record['status'] ) {
				// One day of slack: the reminder email goes out by date, not by the hour.
				$result = $record['expiry'] - time() <= ( self::window_days() + 1 ) * DAY_IN_SECONDS;
			}
		}

		/**
		 * Filters whether a membership can be renewed.
		 *
		 * @since 3.2.0
		 * @param bool $result    Renewable.
		 * @param int  $member_id Member post id.
		 */
		return (bool) apply_filters( 'mfw_membership_is_renewable', $result, $member_id );
	}

	/**
	 * URL where the owner of a membership can renew it (the plan's purchase page).
	 *
	 * @param int $member_id Member post id.
	 * @return string Empty when the membership has no purchasable plan.
	 */
	public static function url( $member_id ) {
		$record = Mfw_Feature_Helper::get_purchase_record( absint( $member_id ) );
		if ( ! $record || ! $record['plan_key'] || ! Mfw_Feature_Helper::get_plan( $record['plan_key'] ) ) {
			return '';
		}

		/**
		 * Filters the renew URL of a membership.
		 *
		 * @since 3.2.0
		 * @param string $url       URL.
		 * @param int    $member_id Member post id.
		 */
		return (string) apply_filters( 'mfw_membership_renew_url', Mfw_Feature_Helper::plan_purchase_url( $record['plan_key'] ), $member_id );
	}

	/* ------------------------------------------------------------------ *
	 * Front end.
	 * ------------------------------------------------------------------ */

	/**
	 * Let the duplicate-plan checks accept a renewal.
	 *
	 * @param bool $allow         Allow.
	 * @param int  $membership_id Existing membership of the same plan.
	 * @return bool
	 */
	public static function allow_purchase( $allow, $membership_id ) {
		return $allow || self::is_renewable( $membership_id );
	}

	/**
	 * "Renew" button in the My Account memberships table.
	 *
	 * @param int    $membership_id Member post id.
	 * @param string $status        Member status.
	 */
	public static function account_button( $membership_id, $status ) {
		if ( ! self::is_renewable( $membership_id ) ) {
			return;
		}
		$url = self::url( $membership_id );
		if ( $url ) {
			printf(
				'<div><a href="%s" class="woocommerce-button button wps-msfw-renew-button">%s</a></div>',
				esc_url( $url ),
				esc_html__( 'Renew', 'membership-for-woocommerce' )
			);
		}
	}

	/**
	 * Feature modules never see retired renewal records.
	 *
	 * @param array[] $records Records.
	 * @return array[]
	 */
	public static function hide_retired( $records ) {
		return array_values(
			array_filter(
				(array) $records,
				function ( $record ) {
					return empty( $record['member_id'] ) || ! self::is_retired( $record['member_id'] );
				}
			)
		);
	}

	/* ------------------------------------------------------------------ *
	 * Applying a renewal.
	 * ------------------------------------------------------------------ */

	/**
	 * Queue member records whose status or expiry changed.
	 *
	 * @param int    $meta_id   Meta id.
	 * @param int    $object_id Post id.
	 * @param string $meta_key  Meta key.
	 * @param mixed  $value     Value.
	 */
	public static function watch( $meta_id, $object_id, $meta_key, $value ) {
		if ( self::$busy || ! in_array( $meta_key, array( 'member_status', 'member_expiry' ), true ) || 'wps_cpt_members' !== get_post_type( $object_id ) ) {
			return;
		}
		self::$queue[ (int) $object_id ] = true;
	}

	/**
	 * End of request: the order-status handlers have finished writing status and expiry.
	 */
	public static function process() {
		$queue       = array_keys( self::$queue );
		self::$queue = array();
		if ( Mfw_Feature_Helper::is_role_mode() ) {
			return;
		}
		foreach ( $queue as $member_id ) {
			if ( self::is_retired( $member_id ) ) {
				self::maintain( $member_id );
			} else {
				self::maybe_apply( $member_id );
			}
		}
	}

	/**
	 * A newly completed purchase: if the buyer holds a renewable membership of the same
	 * plan, extend that one and retire this record.
	 *
	 * @param int $new_id Member record created by the order.
	 */
	private static function maybe_apply( $new_id ) {
		if ( 'complete' !== wps_membership_get_meta_data( $new_id, 'member_status', true ) ) {
			return;
		}
		$order_id = absint( wps_membership_get_meta_data( $new_id, 'member_order_id', true ) );
		$record   = Mfw_Feature_Helper::get_purchase_record( $new_id );
		// Only purchases (admin-created memberships have no order) of limited, non-subscription plans.
		if ( ! $order_id || ! wc_get_order( $order_id ) || ! $record || $record['lifetime'] || ! $record['expiry'] || ! $record['plan_key'] || self::is_subscription( $new_id ) ) {
			return;
		}
		$source = self::find_source( $record['user_id'], $record['plan_key'], $new_id, $order_id );
		if ( $source ) {
			self::apply( $source, $new_id, $order_id );
		}
	}

	/**
	 * The membership a purchase renews: an active one inside the window first, else the
	 * most recently expired one.
	 *
	 * @param int    $user_id  User id.
	 * @param string $plan_key Plan key.
	 * @param int    $new_id   The new record (excluded).
	 * @param int    $order_id The new record's order (excluded).
	 * @return int Member post id, 0 when none.
	 */
	private static function find_source( $user_id, $plan_key, $new_id, $order_id ) {
		$best = null;
		foreach ( Mfw_Feature_Helper::get_user_memberships( $user_id ) as $candidate ) {
			$id = (int) $candidate['member_id'];
			if ( ! $id || $id === (int) $new_id || $candidate['plan_key'] !== $plan_key
				|| (int) wps_membership_get_meta_data( $id, 'member_order_id', true ) === (int) $order_id
				|| ! self::is_renewable( $id ) ) {
				continue;
			}
			$rank = array( 'complete' === $candidate['status'] ? 1 : 0, $candidate['expiry'] );
			if ( ! $best || $rank > $best['rank'] ) {
				$best = array(
					'id'   => $id,
					'rank' => $rank,
				);
			}
		}
		return $best ? $best['id'] : 0;
	}

	/**
	 * Extend the source membership by the purchased plan's term and retire the new record.
	 *
	 * @param int $source_id Membership being renewed.
	 * @param int $new_id    Record created by the renewal order.
	 * @param int $order_id  Renewal order.
	 */
	private static function apply( $source_id, $new_id, $order_id ) {
		$source      = Mfw_Feature_Helper::get_purchase_record( $source_id );
		$plan        = wps_membership_get_meta_data( $new_id, 'plan_obj', true );
		$prev_expiry = (int) $source['expiry'];
		$prev_status = (string) $source['status'];
		$base        = 'complete' === $prev_status && $prev_expiry > time() ? $prev_expiry : time();
		$new_expiry  = self::add_term( $base, $plan, $new_id );
		if ( ! $new_expiry ) {
			return;
		}

		self::$busy = true;

		update_post_meta( $new_id, self::META_OF, $source_id );
		update_post_meta(
			$new_id,
			self::META_APPLIED,
			array(
				'order_id'    => $order_id,
				'prev_expiry' => $prev_expiry,
				'prev_status' => $prev_status,
				'prev_plan'   => wps_membership_get_meta_data( $source_id, 'plan_obj', true ),
				'expiry'      => $new_expiry,
				'at'          => time(),
				'reverted'    => false,
			)
		);

		// The renewed membership takes the plan as purchased now (price, benefits).
		if ( is_array( $plan ) && $plan ) {
			wps_membership_update_meta_data( $source_id, 'plan_obj', $plan );
		}
		$orders   = (array) get_post_meta( $source_id, self::META_ORDERS, true );
		$orders[] = $order_id;
		update_post_meta( $source_id, self::META_ORDERS, array_values( array_unique( array_filter( array_map( 'absint', $orders ) ) ) ) );

		self::$busy = false;

		// Not "busy": other features (win-back, dunning, automation, teams) react to these.
		Mfw_Feature_Helper::set_expiry( $source['user_id'], 'm' . $source_id, $new_expiry );
		if ( 'complete' !== $prev_status ) {
			wps_membership_update_meta_data( $source_id, 'member_status', 'complete' );
		}

		self::retire( $new_id, $source_id, $source['user_id'] );

		Mfw_Feature_Helper::log(
			$source['user_id'],
			self::FEATURE,
			'renewed',
			array(
				'order'       => $order_id,
				'record'      => $new_id,
				'prev_expiry' => $prev_expiry,
				'expiry'      => $new_expiry,
			),
			'm' . $source_id
		);

		/**
		 * Fires after a membership was renewed by a purchase.
		 *
		 * @since 3.2.0
		 * @param int $source_id   Renewed membership.
		 * @param int $new_id      Retired record created by the renewal order.
		 * @param int $order_id    Renewal order.
		 * @param int $prev_expiry Previous expiry timestamp.
		 * @param int $new_expiry  New expiry timestamp.
		 */
		do_action( 'mfw_membership_renewed', $source_id, $new_id, $order_id, $prev_expiry, $new_expiry );
	}

	/**
	 * A retired record changed again (later status change of the renewal order).
	 *
	 * Completed again → stays retired. Cancelled / on hold / refunded → undo the extension,
	 * unless the membership was changed since. Completed after an undo → apply again.
	 *
	 * @param int $new_id Retired record.
	 */
	private static function maintain( $new_id ) {
		$status    = (string) wps_membership_get_meta_data( $new_id, 'member_status', true );
		$applied   = get_post_meta( $new_id, self::META_APPLIED, true );
		$source_id = absint( get_post_meta( $new_id, self::META_OF, true ) );
		if ( self::STATUS === $status || ! is_array( $applied ) || ! $source_id ) {
			return;
		}
		$user_id = (int) get_post_field( 'post_author', $source_id );

		if ( 'complete' === $status ) {
			if ( empty( $applied['reverted'] ) ) {
				self::retire( $new_id, $source_id, $user_id );
				return;
			}
			// Paid again after an undo.
			self::$busy = true;
			delete_post_meta( $new_id, self::META_OF );
			delete_post_meta( $new_id, self::META_APPLIED );
			self::$busy = false;
			if ( self::is_renewable( $source_id ) ) {
				self::apply( $source_id, $new_id, (int) $applied['order_id'] );
			}
			return;
		}

		if ( ! empty( $applied['reverted'] ) || ! in_array( $status, array( 'cancelled', 'hold', 'pending' ), true ) ) {
			return;
		}
		$applied['reverted'] = true;
		self::$busy          = true;
		update_post_meta( $new_id, self::META_APPLIED, $applied );
		self::$busy = false;

		// Changed by someone else since (admin, bulk extend, another renewal): leave it.
		if ( (int) wps_membership_get_meta_data( $source_id, 'member_expiry', true ) !== (int) $applied['expiry'] ) {
			return;
		}
		if ( ! empty( $applied['prev_plan'] ) ) {
			wps_membership_update_meta_data( $source_id, 'plan_obj', $applied['prev_plan'] );
		}
		Mfw_Feature_Helper::set_expiry( $user_id, 'm' . $source_id, (int) $applied['prev_expiry'] );
		if ( 'expired' === $applied['prev_status'] || (int) $applied['prev_expiry'] <= time() ) {
			wps_membership_update_meta_data( $source_id, 'member_status', 'expired' );
		}
		Mfw_Feature_Helper::log( $user_id, self::FEATURE, 'reverted', array( 'order' => (int) $applied['order_id'], 'record' => $new_id, 'status' => $status ), 'm' . $source_id );
	}

	/**
	 * Mark a renewal record "renewed" and keep it off the member's membership list.
	 *
	 * @param int $new_id    Record created by the renewal order.
	 * @param int $source_id Renewed membership.
	 * @param int $user_id   Owner.
	 */
	private static function retire( $new_id, $source_id, $user_id ) {
		self::$busy = true;
		wps_membership_update_meta_data( $new_id, 'member_status', self::STATUS );
		$list = get_user_meta( $user_id, 'mfw_membership_id', true );
		$list = is_array( $list ) ? array_map( 'absint', $list ) : array();
		$list = array_values( array_diff( $list, array( (int) $new_id ) ) );
		if ( ! in_array( (int) $source_id, $list, true ) ) {
			$list[] = (int) $source_id;
		}
		update_user_meta( $user_id, 'mfw_membership_id', $list );
		self::$busy = false;
	}

	/* ------------------------------------------------------------------ *
	 * Helpers.
	 * ------------------------------------------------------------------ */

	/**
	 * Base + the plan's term.
	 *
	 * @param int   $base   Timestamp.
	 * @param array $plan   Plan object of the renewal record.
	 * @param int   $new_id Renewal record (fallback: the term the core gave it).
	 * @return int 0 on failure.
	 */
	private static function add_term( $base, $plan, $new_id ) {
		$count = is_array( $plan ) && isset( $plan['wps_membership_plan_duration'] ) ? absint( $plan['wps_membership_plan_duration'] ) : 0;
		$unit  = is_array( $plan ) && isset( $plan['wps_membership_plan_duration_type'] ) ? (string) $plan['wps_membership_plan_duration_type'] : '';
		if ( $count && in_array( $unit, array( 'days', 'weeks', 'months', 'years' ), true ) ) {
			$expiry = strtotime( '+' . $count . ' ' . $unit, (int) $base );
			if ( $expiry ) {
				return (int) $expiry;
			}
		}
		// Unknown unit: reuse the length the core computed for the new record (from today).
		$raw = wps_membership_get_meta_data( $new_id, 'member_expiry', true );
		$len = is_numeric( $raw ) ? (int) $raw - strtotime( gmdate( 'Y-m-d' ) ) : 0;
		return $len > 0 ? (int) $base + $len : 0;
	}

	/**
	 * Retired renewal record?
	 *
	 * @param int $member_id Member post id.
	 * @return bool
	 */
	public static function is_retired( $member_id ) {
		return (bool) get_post_meta( absint( $member_id ), self::META_OF, true );
	}

	/**
	 * Subscription membership (renewed by Subscriptions for WooCommerce instead)?
	 *
	 * @param int $member_id Member post id.
	 * @return bool
	 */
	private static function is_subscription( $member_id ) {
		$plan = wps_membership_get_meta_data( $member_id, 'plan_obj', true );
		return 'yes' === wps_membership_get_meta_data( $member_id, 'is_subscription_plan_member', true )
			|| ( is_array( $plan ) && ! empty( $plan['wps_membership_subscription'] ) && 'yes' === $plan['wps_membership_subscription'] );
	}
}

Mfw_Feature_Renew::init();
