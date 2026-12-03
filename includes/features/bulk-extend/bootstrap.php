<?php
/**
 * WPS-8537 — Bulk Extend / Shift Expiry Dates.
 *
 * Admins extend (add days/months) or set a fixed expiry date for many members at once.
 * Targets are chosen by filter (plan/level, status, expiring within X days) or picked on
 * the Members list, previewed, snapshotted and processed in Action Scheduler batches.
 * Every change is logged (old → new) so a whole batch can be undone.
 *
 * @package    Membership_For_Woocommerce
 * @subpackage Membership_For_Woocommerce/includes/features/bulk-extend
 * @since      3.2.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Bulk extend feature.
 */
class Mfw_Feature_Bulk_Extend {

	const FEATURE        = 'bulk_extend';
	const PROCESS_HOOK   = 'mfw_bulk_extend_process';
	const UNDO_HOOK      = 'mfw_bulk_extend_undo_page';
	const UNDO_PAGE      = 250;
	const BATCHES_OPTION = 'mfw_bulk_extend_batches';
	const CHUNK          = 100;

	/**
	 * Boot.
	 */
	public static function init() {
		add_filter( 'mfw_feature_settings_sections', array( __CLASS__, 'settings' ) );
		add_action( self::PROCESS_HOOK, array( __CLASS__, 'process_chunk' ), 10, 2 );
		add_action( self::UNDO_HOOK, array( __CLASS__, 'undo_page' ), 10, 2 );
		add_action( 'admin_post_mfw_bulk_extend_apply', array( __CLASS__, 'handle_apply' ) );
		add_action( 'admin_post_mfw_bulk_extend_undo', array( __CLASS__, 'handle_undo' ) );
		add_filter( 'bulk_actions-edit-wps_cpt_members', array( __CLASS__, 'register_bulk_action' ), 20 );
		add_filter( 'handle_bulk_actions-edit-wps_cpt_members', array( __CLASS__, 'handle_bulk_action' ), 10, 3 );
	}

	/**
	 * Settings section (email template + the tool itself).
	 *
	 * @param array $sections Sections.
	 * @return array
	 */
	public static function settings( $sections ) {
		$sections['bulk_extend'] = array(
			'title'       => __( 'Bulk Extend Expiry', 'membership-for-woocommerce' ),
			'description' => __( 'Extend or shift expiry dates for many members at once (compensation, promos, outages). Lifetime memberships are always skipped. Large selections run in the background.', 'membership-for-woocommerce' ),
			'fields'      => array(
				array(
					'id'      => 'mfw_bulk_extend_email_subject',
					'type'    => 'text',
					'label'   => __( 'Notification subject', 'membership-for-woocommerce' ),
					'default' => __( 'Good news: your {plan} membership has been extended', 'membership-for-woocommerce' ),
				),
				array(
					'id'      => 'mfw_bulk_extend_email_body',
					'type'    => 'editor',
					'label'   => __( 'Notification body', 'membership-for-woocommerce' ),
					'desc'    => __( 'Tags: {name}, {plan}, {old_expiry}, {expiry}, {account}, {site_name}', 'membership-for-woocommerce' ),
					'default' => __( "Hi {name},\n\nYour {plan} membership now expires on {expiry} (previously {old_expiry}). Enjoy!", 'membership-for-woocommerce' ),
				),
			),
			'render'      => array( __CLASS__, 'render_tool' ),
		);
		return $sections;
	}

	/* ------------------------------------------------------------------ *
	 * Targets.
	 * ------------------------------------------------------------------ */

	/**
	 * Status filter options for the active mode.
	 *
	 * @return array
	 */
	public static function status_options() {
		if ( Mfw_Feature_Helper::is_role_mode() ) {
			return array(
				'complete' => __( 'Active', 'membership-for-woocommerce' ),
				'expired'  => __( 'Expired', 'membership-for-woocommerce' ),
				'any'      => __( 'Any', 'membership-for-woocommerce' ),
			);
		}
		return array(
			'complete'  => __( 'Complete (active)', 'membership-for-woocommerce' ),
			'expired'   => __( 'Expired', 'membership-for-woocommerce' ),
			'hold'      => __( 'On hold', 'membership-for-woocommerce' ),
			'pending'   => __( 'Pending', 'membership-for-woocommerce' ),
			'cancelled' => __( 'Cancelled', 'membership-for-woocommerce' ),
			'paused'    => __( 'Paused', 'membership-for-woocommerce' ),
			'any'       => __( 'Any', 'membership-for-woocommerce' ),
		);
	}

	/**
	 * Resolve filter criteria to target refs ("{user_id}:{ref}"), skipping lifetime.
	 *
	 * @param array $criteria plans[], status, within (days, 0 = any), member_ids[] (purchase pick).
	 * @return string[]
	 */
	public static function find_targets( $criteria ) {

		$criteria = wp_parse_args(
			$criteria,
			array(
				'plans'      => array(),
				'status'     => 'complete',
				'within'     => 0,
				'member_ids' => array(),
			)
		);
		$targets  = array();
		$within   = absint( $criteria['within'] );

		if ( Mfw_Feature_Helper::is_role_mode() ) {
			$now   = current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- role module clock.
			$paged = 1;
			do {
				$users = get_users(
					array(
						'meta_key'     => Mfw_Role_Based_Repository::USER_LEVELS_META_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
						'meta_compare' => 'EXISTS',
						'fields'       => 'ID',
						'number'       => 500,
						'paged'        => $paged,
						'orderby'      => 'ID',
					)
				);
				foreach ( $users as $user_id ) {
					foreach ( Mfw_Role_Based_Repository::get_user_level_map( $user_id ) as $level_id => $assignment ) {
						if ( empty( $assignment['expires_at'] ) ) {
							continue; // Lifetime.
						}
						if ( $criteria['plans'] && ! in_array( 'r' . $level_id, $criteria['plans'], true ) ) {
							continue;
						}
						$expiry = (int) strtotime( $assignment['expires_at'] );
						$active = $expiry > $now;
						if ( ( 'complete' === $criteria['status'] && ! $active ) || ( 'expired' === $criteria['status'] && $active ) ) {
							continue;
						}
						if ( $within && ( $expiry < $now || $expiry > $now + $within * DAY_IN_SECONDS ) ) {
							continue;
						}
						$targets[] = $user_id . ':r' . $level_id;
					}
				}
				++$paged;
				$page_size = count( $users );
			} while ( 500 === $page_size );
			return $targets;
		}

		$meta_query = array(
			array(
				'key'     => 'member_expiry',
				'value'   => '^[0-9]+$',
				'compare' => 'REGEXP',
			),
		);
		if ( 'any' !== $criteria['status'] ) {
			$meta_query[] = array(
				'key'   => 'member_status',
				'value' => sanitize_key( $criteria['status'] ),
			);
		}
		if ( $within ) {
			$meta_query[] = array(
				'key'     => 'member_expiry',
				'value'   => array( time() - DAY_IN_SECONDS, time() + $within * DAY_IN_SECONDS ),
				'compare' => 'BETWEEN',
				'type'    => 'NUMERIC',
			);
		}

		$args = array(
			'post_type'      => 'wps_cpt_members',
			'post_status'    => 'any',
			'fields'         => 'ids',
			'posts_per_page' => -1,
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'meta_query'     => $meta_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			'no_found_rows'  => true,
		);
		if ( $criteria['member_ids'] ) {
			$args['post__in'] = array_map( 'absint', (array) $criteria['member_ids'] );
		}

		foreach ( get_posts( $args ) as $member_id ) {
			$plan = wps_membership_get_meta_data( $member_id, 'plan_obj', true );
			$key  = is_array( $plan ) && ! empty( $plan['ID'] ) ? 'p' . absint( $plan['ID'] ) : '';
			if ( $criteria['plans'] && ! in_array( $key, $criteria['plans'], true ) ) {
				continue;
			}
			if ( is_array( $plan ) && isset( $plan['wps_membership_plan_name_access_type'] ) && 'lifetime' === $plan['wps_membership_plan_name_access_type'] ) {
				continue;
			}
			$targets[] = (int) get_post_field( 'post_author', $member_id ) . ':m' . $member_id;
		}

		return $targets;
	}

	/**
	 * New expiry for an operation.
	 *
	 * @param int    $old  Old expiry timestamp.
	 * @param array  $op   Operation: type (add|set), amount, unit (days|months), date (Y-m-d).
	 * @param string $mode purchase|role.
	 * @return int
	 */
	public static function new_expiry( $old, $op, $mode ) {
		if ( 'set' === $op['type'] ) {
			// Purchase mode stores midnight-of-day timestamps; role mode a local datetime.
			return (int) strtotime( $op['date'] . ( 'role' === $mode ? ' 23:59:59' : ' 00:00:00' ) );
		}
		$amount = (int) $op['amount'];
		$unit   = 'months' === $op['unit'] ? 'months' : 'days';
		return (int) strtotime( sprintf( '%+d %s', $amount, $unit ), (int) $old );
	}

	/**
	 * Validate the operation from a request.
	 *
	 * @param array $raw Raw request.
	 * @return array|WP_Error
	 */
	public static function parse_operation( $raw ) {
		$type = isset( $raw['op_type'] ) && 'set' === $raw['op_type'] ? 'set' : 'add';
		$op   = array(
			'type'   => $type,
			'amount' => isset( $raw['op_amount'] ) ? (int) $raw['op_amount'] : 0,
			'unit'   => isset( $raw['op_unit'] ) && 'months' === $raw['op_unit'] ? 'months' : 'days',
			'date'   => isset( $raw['op_date'] ) ? sanitize_text_field( $raw['op_date'] ) : '',
			'notify' => ! empty( $raw['notify'] ),
		);
		if ( 'set' === $type && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $op['date'] ) ) {
			return new WP_Error( 'mfw_bulk_date', __( 'Please choose a valid date.', 'membership-for-woocommerce' ) );
		}
		if ( 'add' === $type && ( 0 === $op['amount'] || abs( $op['amount'] ) > 3650 ) ) {
			return new WP_Error( 'mfw_bulk_amount', __( 'Please enter a non-zero amount.', 'membership-for-woocommerce' ) );
		}
		return $op;
	}

	/**
	 * Criteria from a request.
	 *
	 * @param array $raw Raw request.
	 * @return array
	 */
	public static function parse_criteria( $raw ) {
		$plans  = isset( $raw['plans'] ) ? array_map( 'sanitize_key', (array) $raw['plans'] ) : array();
		$status = isset( $raw['status'] ) ? sanitize_key( $raw['status'] ) : 'complete';
		return array(
			'plans'      => array_values( array_intersect( $plans, array_keys( Mfw_Feature_Helper::get_plan_options() ) ) ),
			'status'     => array_key_exists( $status, self::status_options() ) ? $status : 'complete',
			'within'     => isset( $raw['within'] ) ? absint( $raw['within'] ) : 0,
			'member_ids' => isset( $raw['member_ids'] ) ? array_filter( array_map( 'absint', explode( ',', (string) $raw['member_ids'] ) ) ) : array(),
		);
	}

	/* ------------------------------------------------------------------ *
	 * Batches.
	 * ------------------------------------------------------------------ */

	/**
	 * Start a batch.
	 *
	 * @param string[] $targets Targets.
	 * @param array    $op      Operation.
	 * @param array    $criteria Criteria (for display).
	 * @return string Batch id.
	 */
	public static function start_batch( $targets, $op, $criteria ) {

		$batch_id = 'bx' . gmdate( 'ymdHis' ) . wp_rand( 100, 999 );
		update_option( 'mfw_bulk_extend_targets_' . $batch_id, array_values( $targets ), false );

		$batches              = self::get_batches();
		$batches[ $batch_id ] = array(
			'id'       => $batch_id,
			'created'  => time(),
			'actor'    => get_current_user_id(),
			'mode'     => Mfw_Feature_Helper::is_role_mode() ? 'role' : 'purchase',
			'op'       => $op,
			'criteria' => $criteria,
			'total'    => count( $targets ),
			'done'     => 0,
			'changed'  => 0,
			'skipped'  => 0,
			'status'   => 'running',
		);
		self::save_batches( $batches );

		$chunks = (int) ceil( count( $targets ) / self::CHUNK );
		for ( $i = 0; $i < $chunks; $i++ ) {
			Mfw_Feature_Helper::schedule( self::PROCESS_HOOK, time() + $i, array( $batch_id, $i ) );
		}
		if ( 0 === $chunks ) {
			self::update_batch( $batch_id, array( 'status' => 'done' ) );
		}

		return $batch_id;
	}

	/**
	 * Process one chunk of a batch.
	 *
	 * @param string $batch_id Batch id.
	 * @param int    $chunk    Chunk index.
	 */
	public static function process_chunk( $batch_id, $chunk ) {

		$batches = self::get_batches();
		if ( empty( $batches[ $batch_id ] ) ) {
			return;
		}
		$batch   = $batches[ $batch_id ];
		$targets = (array) get_option( 'mfw_bulk_extend_targets_' . $batch_id, array() );
		$slice   = array_slice( $targets, (int) $chunk * self::CHUNK, self::CHUNK );
		$changed = 0;
		$skipped = 0;

		foreach ( $slice as $target ) {
			list( $user_id, $ref ) = array_pad( explode( ':', $target, 2 ), 2, '' );
			$user_id               = absint( $user_id );

			// Skip if this chunk already ran (Action Scheduler retry) — idempotent per batch+ref.
			if ( self::already_logged( $batch_id, $user_id, $ref ) ) {
				continue;
			}

			$record = self::resolve( $user_id, $ref );
			if ( ! $record || $record['lifetime'] || ! $record['expiry'] ) {
				++$skipped;
				continue;
			}

			$old = (int) $record['expiry'];
			$new = self::new_expiry( $old, $batch['op'], $batch['mode'] );
			if ( $new <= 0 || $new === $old || ! Mfw_Feature_Helper::set_expiry( $user_id, $ref, $new ) ) {
				++$skipped;
				continue;
			}

			Mfw_Feature_Helper::log(
				$user_id,
				self::FEATURE,
				'extended',
				array(
					'old'  => $old,
					'new'  => $new,
					'plan' => $record['plan_name'],
				),
				$ref,
				$batch_id
			);
			++$changed;

			if ( ! empty( $batch['op']['notify'] ) ) {
				$after              = $record;
				$after['expiry']    = $new;
				$tags               = Mfw_Feature_Helper::base_tags( $user_id, $after );
				$tags['old_expiry'] = Mfw_Feature_Helper::format_expiry( $record );
				Mfw_Feature_Helper::send_email(
					$user_id,
					get_option( 'mfw_bulk_extend_email_subject', __( 'Good news: your {plan} membership has been extended', 'membership-for-woocommerce' ) ),
					get_option( 'mfw_bulk_extend_email_body', __( "Hi {name},\n\nYour {plan} membership now expires on {expiry} (previously {old_expiry}). Enjoy!", 'membership-for-woocommerce' ) ),
					$tags,
					true
				);
			}

			/**
			 * Fires after a member's expiry is changed by a bulk extend batch.
			 *
			 * @since 3.2.0
			 * @param int    $user_id  User id.
			 * @param string $ref      Membership ref.
			 * @param int    $old      Old expiry.
			 * @param int    $new      New expiry.
			 * @param string $batch_id Batch id.
			 */
			do_action( 'wps_membership_expiry_bulk_changed', $user_id, $ref, $old, $new, $batch_id );
		}

		$batches = self::get_batches();
		if ( isset( $batches[ $batch_id ] ) ) {
			$b             = $batches[ $batch_id ];
			$b['done']     = min( $b['total'], $b['done'] + count( $slice ) );
			$b['changed'] += $changed;
			$b['skipped'] += $skipped;
			if ( $b['done'] >= $b['total'] ) {
				$b['status'] = 'done';
				delete_option( 'mfw_bulk_extend_targets_' . $batch_id );
			}
			$batches[ $batch_id ] = $b;
			self::save_batches( $batches );
		}
	}

	/**
	 * Resolve a target's membership record without scanning all of the user's memberships.
	 *
	 * @param int    $user_id User id.
	 * @param string $ref     Ref.
	 * @return array|null
	 */
	public static function resolve( $user_id, $ref ) {
		if ( 0 === strpos( $ref, 'm' ) ) {
			$record = Mfw_Feature_Helper::get_purchase_record( absint( substr( $ref, 1 ) ) );
			return $record && (int) $record['user_id'] === (int) $user_id ? $record : null;
		}
		return Mfw_Feature_Helper::get_user_membership( $user_id, $ref );
	}

	/**
	 * Whether a target was already processed in a batch.
	 *
	 * @param string $batch_id Batch id.
	 * @param int    $user_id  User id.
	 * @param string $ref      Ref.
	 * @return bool
	 */
	private static function already_logged( $batch_id, $user_id, $ref ) {
		global $wpdb;
		return (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM %i WHERE batch_id = %s AND user_id = %d AND ref = %s AND action = %s LIMIT 1', Mfw_Feature_Core::log_table(), $batch_id, $user_id, $ref, 'extended' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Queue an undo of a batch in background pages.
	 *
	 * @param string $batch_id Batch id.
	 * @return int Number of pages queued.
	 */
	public static function queue_undo( $batch_id ) {
		global $wpdb;
		$total = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE feature = %s AND action = %s AND batch_id = %s', Mfw_Feature_Core::log_table(), self::FEATURE, 'extended', $batch_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$pages = (int) ceil( $total / self::UNDO_PAGE );
		self::update_batch(
			$batch_id,
			array(
				'status'     => $pages ? 'undoing' : 'undone',
				'restored'   => 0,
				'undo_pages' => $pages,
				'undo_done'  => 0,
			)
		);
		for ( $i = 0; $i < $pages; $i++ ) {
			Mfw_Feature_Helper::schedule( self::UNDO_HOOK, time() + $i, array( $batch_id, $i ) );
		}
		return $pages;
	}

	/**
	 * Undo one page of a batch: restore old dates where the expiry still equals what the batch set.
	 *
	 * @param string $batch_id Batch id.
	 * @param int    $page     Page index.
	 * @return array{restored:int,skipped:int}
	 */
	public static function undo_page( $batch_id, $page ) {
		$restored = 0;
		$skipped  = 0;
		$rows     = Mfw_Feature_Helper::get_logs(
			array(
				'feature'  => self::FEATURE,
				'action'   => 'extended',
				'batch_id' => $batch_id,
				'limit'    => self::UNDO_PAGE,
				'offset'   => (int) $page * self::UNDO_PAGE,
			)
		);
		foreach ( $rows as $row ) {
			$record = self::resolve( (int) $row['user_id'], $row['ref'] );
			if ( $record && (int) $record['expiry'] === (int) $row['details']['new'] && Mfw_Feature_Helper::set_expiry( (int) $row['user_id'], $row['ref'], (int) $row['details']['old'] ) ) {
				Mfw_Feature_Helper::log( (int) $row['user_id'], self::FEATURE, 'undone', $row['details'], $row['ref'], $batch_id );
				++$restored;
			} else {
				++$skipped;
			}
		}

		$batches = self::get_batches();
		if ( isset( $batches[ $batch_id ] ) ) {
			$b              = $batches[ $batch_id ];
			$b['restored']  = (int) ( isset( $b['restored'] ) ? $b['restored'] : 0 ) + $restored;
			$b['undo_done'] = (int) ( isset( $b['undo_done'] ) ? $b['undo_done'] : 0 ) + 1;
			if ( $b['undo_done'] >= (int) ( isset( $b['undo_pages'] ) ? $b['undo_pages'] : 0 ) ) {
				$b['status'] = 'undone';
			}
			$batches[ $batch_id ] = $b;
			self::save_batches( $batches );
		}

		return array(
			'restored' => $restored,
			'skipped'  => $skipped,
		);
	}

	/**
	 * Undo a whole batch synchronously (CLI / small batches).
	 *
	 * @param string $batch_id Batch id.
	 * @return array{restored:int,skipped:int}
	 */
	public static function undo_batch( $batch_id ) {
		$pages  = self::queue_undo( $batch_id );
		$totals = array(
			'restored' => 0,
			'skipped'  => 0,
		);
		for ( $i = 0; $i < $pages; $i++ ) {
			Mfw_Feature_Helper::unschedule( self::UNDO_HOOK, array( $batch_id, $i ) );
			$r                   = self::undo_page( $batch_id, $i );
			$totals['restored'] += $r['restored'];
			$totals['skipped']  += $r['skipped'];
		}
		return $totals;
	}

	/**
	 * Batches, newest first.
	 *
	 * @return array
	 */
	public static function get_batches() {
		$batches = get_option( self::BATCHES_OPTION, array() );
		return is_array( $batches ) ? $batches : array();
	}

	/**
	 * Persist batches (keeps the latest 30).
	 *
	 * @param array $batches Batches.
	 */
	private static function save_batches( $batches ) {
		uasort( $batches, static fn( $a, $b ) => $b['created'] <=> $a['created'] );
		update_option( self::BATCHES_OPTION, array_slice( $batches, 0, 30, true ), false );
	}

	/**
	 * Merge fields into a batch.
	 *
	 * @param string $batch_id Batch id.
	 * @param array  $fields   Fields.
	 */
	private static function update_batch( $batch_id, $fields ) {
		$batches = self::get_batches();
		if ( isset( $batches[ $batch_id ] ) ) {
			$batches[ $batch_id ] = array_merge( $batches[ $batch_id ], $fields );
			self::save_batches( $batches );
		}
	}

	/* ------------------------------------------------------------------ *
	 * Admin UI.
	 * ------------------------------------------------------------------ */

	/**
	 * Members list bulk action.
	 *
	 * @param array $actions Actions.
	 * @return array
	 */
	public static function register_bulk_action( $actions ) {
		$actions['mfw_extend_expiry'] = __( 'Extend expiry', 'membership-for-woocommerce' );
		return $actions;
	}

	/**
	 * Send selected members to the tool.
	 *
	 * @param string $redirect Redirect URL.
	 * @param string $action   Action.
	 * @param int[]  $ids      Post ids.
	 * @return string
	 */
	public static function handle_bulk_action( $redirect, $action, $ids ) {
		if ( 'mfw_extend_expiry' !== $action || ! current_user_can( 'manage_woocommerce' ) ) {
			return $redirect;
		}
		set_transient( 'mfw_bulk_extend_pick_' . get_current_user_id(), array_map( 'absint', $ids ), HOUR_IN_SECONDS );
		return Mfw_Feature_Core::page_url( 'bulk_extend', array( 'picked' => 1 ) );
	}

	/**
	 * The tool: filters → preview → apply; batches list.
	 */
	public static function render_tool() {

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only preview form (GET); applying is nonce-protected.
		$picked  = ! empty( $_GET['picked'] ) ? (array) get_transient( 'mfw_bulk_extend_pick_' . get_current_user_id() ) : array();
		$request = wp_unslash( $_GET );
		$preview = ! empty( $request['mfw_preview'] );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		if ( $picked && empty( $request['member_ids'] ) ) {
			$request['member_ids'] = implode( ',', $picked );
		}
		$criteria = self::parse_criteria( $request );
		$op       = $preview ? self::parse_operation( $request ) : null;
		$targets  = $preview && ! is_wp_error( $op ) ? self::find_targets( $criteria ) : array();
		$samples  = array();
		if ( $targets && ! is_wp_error( $op ) ) {
			foreach ( array_slice( $targets, 0, 10 ) as $target ) {
				list( $user_id, $ref ) = explode( ':', $target, 2 );
				$record                = self::resolve( (int) $user_id, $ref );
				if ( $record ) {
					$after           = $record;
					$after['expiry'] = self::new_expiry( (int) $record['expiry'], $op, $record['mode'] );
					$samples[]       = array(
						'user' => get_userdata( (int) $user_id ),
						'plan' => $record['plan_name'],
						'old'  => Mfw_Feature_Helper::format_expiry( $record ),
						'new'  => Mfw_Feature_Helper::format_expiry( $after ),
					);
				}
			}
		}

		Mfw_Feature_Helper::template(
			'bulk-extend/views/tool.php',
			array(
				'request'  => $request,
				'criteria' => $criteria,
				'op'       => $op,
				'preview'  => $preview,
				'targets'  => $targets,
				'samples'  => $samples,
				'plans'    => Mfw_Feature_Helper::get_plan_options(),
				'statuses' => self::status_options(),
				'batches'  => self::get_batches(),
			)
		);
	}

	/**
	 * Apply: re-resolve targets server-side and start a batch.
	 */
	public static function handle_apply() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'membership-for-woocommerce' ), 403 );
		}
		check_admin_referer( 'mfw_bulk_extend_apply' );

		$raw = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- parsed by parse_criteria/parse_operation.
		$op  = self::parse_operation( $raw );
		if ( is_wp_error( $op ) ) {
			wp_safe_redirect( Mfw_Feature_Core::page_url( 'bulk_extend', array( 'mfw_bulk_msg' => rawurlencode( $op->get_error_message() ) ) ) );
			exit;
		}
		$criteria = self::parse_criteria( $raw );
		$targets  = self::find_targets( $criteria );
		$batch_id = self::start_batch( $targets, $op, $criteria );
		delete_transient( 'mfw_bulk_extend_pick_' . get_current_user_id() );

		/* translators: 1: number of memberships, 2: batch id */
		$msg = sprintf( __( 'Started batch %2$s for %1$d memberships. It runs in the background; refresh to see progress.', 'membership-for-woocommerce' ), count( $targets ), $batch_id );
		wp_safe_redirect( Mfw_Feature_Core::page_url( 'bulk_extend', array( 'mfw_bulk_msg' => rawurlencode( $msg ) ) ) );
		exit;
	}

	/**
	 * Undo request.
	 */
	public static function handle_undo() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'membership-for-woocommerce' ), 403 );
		}
		$batch_id = isset( $_GET['batch'] ) ? sanitize_key( wp_unslash( $_GET['batch'] ) ) : '';
		check_admin_referer( 'mfw_bulk_extend_undo_' . $batch_id );
		self::queue_undo( $batch_id );
		$msg = __( 'Undo started in the background. Memberships changed since the batch are left as they are; refresh to see progress.', 'membership-for-woocommerce' );
		wp_safe_redirect( Mfw_Feature_Core::page_url( 'bulk_extend', array( 'mfw_bulk_msg' => rawurlencode( $msg ) ) ) );
		exit;
	}
}

Mfw_Feature_Bulk_Extend::init();
