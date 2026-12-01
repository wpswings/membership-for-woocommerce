<?php
/**
 * WPS-8534 — Pause / Freeze Membership.
 *
 * Members can pause an active, time-limited membership for one of the allowed durations.
 * While paused the membership grants no access, its expiry is pushed back by the pause
 * length, and it resumes automatically at the end of the pause (or earlier on demand).
 *
 * Purchase mode: member post status becomes `paused` (every access check requires `complete`).
 * Role mode: the level is lifted off the user (silently) and parked in user meta until resume.
 *
 * @package    Membership_For_Woocommerce
 * @subpackage Membership_For_Woocommerce/includes/features/pause
 * @since      3.2.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pause feature.
 */
class Mfw_Feature_Pause {

	const FEATURE          = 'pause';
	const RESUME_HOOK      = 'mfw_pause_auto_resume';
	const REMIND_HOOK      = 'mfw_pause_resume_reminder';
	const SWEEP_HOOK       = 'mfw_pause_daily_sweep';
	const META_PAUSE       = 'mfw_pause_state';
	const ROLE_PAUSED_META = 'mfw_pause_role_levels';

	/**
	 * Boot.
	 */
	public static function init() {

		add_filter( 'mfw_feature_settings_sections', array( __CLASS__, 'settings' ) );
		add_filter( 'mfw_feature_user_memberships', array( __CLASS__, 'add_role_paused_records' ), 10, 2 );

		if ( ! Mfw_Feature_Helper::enabled( 'mfw_pause_enable' ) ) {
			// Scheduled resumes must still run after the feature is switched off.
			add_action( self::RESUME_HOOK, array( __CLASS__, 'auto_resume' ), 10, 2 );
			add_action( self::SWEEP_HOOK, array( __CLASS__, 'sweep' ) );
			return;
		}

		add_action( 'init', array( __CLASS__, 'schedule_sweep' ) );
		add_action( self::RESUME_HOOK, array( __CLASS__, 'auto_resume' ), 10, 2 );
		add_action( self::REMIND_HOOK, array( __CLASS__, 'send_reminder' ), 10, 2 );
		add_action( self::SWEEP_HOOK, array( __CLASS__, 'sweep' ) );

		// Front end.
		add_action( 'wp_loaded', array( __CLASS__, 'handle_member_request' ) );
		add_action( 'wps_mfw_extend_membership_account_tab', array( __CLASS__, 'render_account_panel' ) );
		add_action( 'mfw_role_membership_myaccount_after', array( __CLASS__, 'render_account_panel' ) );

		// Admin.
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 20, 2 );
		add_action( 'admin_post_mfw_pause_admin', array( __CLASS__, 'handle_admin_request' ) );
		add_action( 'admin_notices', array( __CLASS__, 'members_list_notice' ) );
	}

	/**
	 * Result notice after a row action on the Members list.
	 */
	public static function members_list_notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'edit-wps_cpt_members' !== $screen->id || empty( $_GET['mfw_pause_msg'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		printf( '<div class="notice notice-info is-dismissible"><p>%s</p></div>', esc_html( sanitize_text_field( wp_unslash( $_GET['mfw_pause_msg'] ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	/* ------------------------------------------------------------------ *
	 * Settings.
	 * ------------------------------------------------------------------ */

	/**
	 * Settings section.
	 *
	 * @param array $sections Sections.
	 * @return array
	 */
	public static function settings( $sections ) {

		$sections['pause'] = array(
			'title'       => __( 'Pause / Freeze', 'membership-for-woocommerce' ),
			'description' => __( 'Let members pause their membership instead of cancelling. Paused members lose access, their expiry is pushed back by the pause length, and the membership resumes automatically. Lifetime memberships cannot be paused.', 'membership-for-woocommerce' ),
			'fields'      => array(
				array(
					'id'      => 'mfw_pause_enable',
					'type'    => 'checkbox',
					'label'   => __( 'Enable pause', 'membership-for-woocommerce' ),
					'default' => 'no',
				),
				array(
					'id'      => 'mfw_pause_durations',
					'type'    => 'text',
					'label'   => __( 'Pause durations (days)', 'membership-for-woocommerce' ),
					'desc'    => __( 'Comma separated list offered to members, e.g. 7,15,30.', 'membership-for-woocommerce' ),
					'default' => '7,15,30',
				),
				array(
					'id'      => 'mfw_pause_allow_custom',
					'type'    => 'checkbox',
					'label'   => __( 'Allow custom duration', 'membership-for-woocommerce' ),
					'default' => 'no',
				),
				array(
					'id'      => 'mfw_pause_max_days',
					'type'    => 'number',
					'label'   => __( 'Maximum pause days', 'membership-for-woocommerce' ),
					'desc'    => __( 'Upper limit for any single pause (custom or listed).', 'membership-for-woocommerce' ),
					'min'     => 1,
					'max'     => 365,
					'default' => 30,
				),
				array(
					'id'      => 'mfw_pause_max_per_year',
					'type'    => 'number',
					'label'   => __( 'Maximum pauses per year', 'membership-for-woocommerce' ),
					'desc'    => __( 'Per membership, counted over the last 365 days. 0 = unlimited.', 'membership-for-woocommerce' ),
					'min'     => 0,
					'max'     => 52,
					'default' => 2,
				),
				array(
					'type'  => 'heading',
					'label' => __( 'Emails', 'membership-for-woocommerce' ),
				),
				array(
					'id'      => 'mfw_pause_email_paused_subject',
					'type'    => 'text',
					'label'   => __( 'Paused — subject', 'membership-for-woocommerce' ),
					'default' => __( 'Your {plan} membership is paused', 'membership-for-woocommerce' ),
				),
				array(
					'id'      => 'mfw_pause_email_paused_body',
					'type'    => 'editor',
					'label'   => __( 'Paused — body', 'membership-for-woocommerce' ),
					'desc'    => __( 'Tags: {name}, {plan}, {resume_date}, {expiry}, {days}, {account}, {site_name}', 'membership-for-woocommerce' ),
					'default' => __( "Hi {name},\n\nYour {plan} membership is paused for {days} days and will resume automatically on {resume_date}. Your new expiry date is {expiry}.\n\nYou can resume earlier from your account: {account}", 'membership-for-woocommerce' ),
				),
				array(
					'id'      => 'mfw_pause_email_soon_subject',
					'type'    => 'text',
					'label'   => __( 'Resuming soon — subject', 'membership-for-woocommerce' ),
					'default' => __( 'Your {plan} membership resumes tomorrow', 'membership-for-woocommerce' ),
				),
				array(
					'id'      => 'mfw_pause_email_soon_body',
					'type'    => 'editor',
					'label'   => __( 'Resuming soon — body', 'membership-for-woocommerce' ),
					'default' => __( "Hi {name},\n\nJust a heads-up: your {plan} membership resumes on {resume_date}.", 'membership-for-woocommerce' ),
				),
				array(
					'id'      => 'mfw_pause_email_resumed_subject',
					'type'    => 'text',
					'label'   => __( 'Resumed — subject', 'membership-for-woocommerce' ),
					'default' => __( 'Welcome back! Your {plan} membership is active again', 'membership-for-woocommerce' ),
				),
				array(
					'id'      => 'mfw_pause_email_resumed_body',
					'type'    => 'editor',
					'label'   => __( 'Resumed — body', 'membership-for-woocommerce' ),
					'default' => __( "Hi {name},\n\nYour {plan} membership is active again. It now expires on {expiry}.", 'membership-for-woocommerce' ),
				),
			),
			'render'      => array( __CLASS__, 'render_admin_panel' ),
		);

		return $sections;
	}

	/**
	 * Allowed durations.
	 *
	 * @return int[]
	 */
	public static function durations() {
		$max  = max( 1, (int) get_option( 'mfw_pause_max_days', 30 ) );
		$list = array_filter( array_map( 'absint', explode( ',', (string) get_option( 'mfw_pause_durations', '7,15,30' ) ) ) );
		$list = array_values( array_unique( array_filter( $list, static fn( $d ) => $d <= $max ) ) );
		sort( $list );
		return $list;
	}

	/**
	 * Validate a requested duration.
	 *
	 * @param int $days Days.
	 * @return bool
	 */
	public static function is_valid_duration( $days ) {
		$days = (int) $days;
		if ( $days < 1 || $days > max( 1, (int) get_option( 'mfw_pause_max_days', 30 ) ) ) {
			return false;
		}
		return in_array( $days, self::durations(), true ) || Mfw_Feature_Helper::enabled( 'mfw_pause_allow_custom' );
	}

	/* ------------------------------------------------------------------ *
	 * Core pause / resume.
	 * ------------------------------------------------------------------ */

	/**
	 * Whether a record can be paused right now; returns an error message or ''.
	 *
	 * @param int   $user_id User id.
	 * @param array $record  Record.
	 * @return string
	 */
	public static function can_pause( $user_id, $record ) {

		if ( ! $record || ! Mfw_Feature_Helper::record_is_active( $record ) ) {
			return __( 'Only active memberships can be paused.', 'membership-for-woocommerce' );
		}
		if ( $record['lifetime'] || ! $record['expiry'] ) {
			return __( 'Lifetime memberships cannot be paused.', 'membership-for-woocommerce' );
		}

		$max = (int) get_option( 'mfw_pause_max_per_year', 2 );
		if ( $max > 0 && self::pauses_last_year( $user_id, $record['ref'] ) >= $max ) {
			/* translators: %d: allowed pauses per year */
			return sprintf( _n( 'You can pause this membership %d time per year.', 'You can pause this membership %d times per year.', $max, 'membership-for-woocommerce' ), $max );
		}

		return '';
	}

	/**
	 * Number of pauses of a membership in the last 365 days.
	 *
	 * @param int    $user_id User id.
	 * @param string $ref     Ref.
	 * @return int
	 */
	public static function pauses_last_year( $user_id, $ref ) {
		global $wpdb;
		return (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i WHERE feature = %s AND action = %s AND user_id = %d AND ref = %s AND created_at >= %s',
				Mfw_Feature_Core::log_table(),
				self::FEATURE,
				'paused',
				$user_id,
				$ref,
				gmdate( 'Y-m-d H:i:s', time() - YEAR_IN_SECONDS )
			)
		);
	}

	/**
	 * Pause a membership.
	 *
	 * @param int    $user_id User id.
	 * @param string $ref     Ref.
	 * @param int    $days    Days.
	 * @param string $by      member|admin.
	 * @return true|WP_Error
	 */
	public static function pause( $user_id, $ref, $days, $by = 'member' ) {

		$days   = (int) $days;
		$record = Mfw_Feature_Helper::get_user_membership( $user_id, $ref );
		$error  = self::can_pause( $user_id, $record );

		if ( 'admin' === $by && $record && ! $record['lifetime'] && Mfw_Feature_Helper::record_is_active( $record ) ) {
			$error = ''; // Admins are not bound by the yearly limit.
		}
		if ( $error ) {
			return new WP_Error( 'mfw_pause_denied', $error );
		}
		if ( $days < 1 || $days > 365 ) {
			return new WP_Error( 'mfw_pause_days', __( 'Invalid pause duration.', 'membership-for-woocommerce' ) );
		}

		$now        = time();
		$end        = $now + $days * DAY_IN_SECONDS;
		$new_expiry = (int) $record['expiry'] + $days * DAY_IN_SECONDS;
		$state      = array(
			'start'       => $now,
			'end'         => $end,
			'days'        => $days,
			'old_expiry'  => (int) $record['expiry'],
			'new_expiry'  => $new_expiry,
			'prev_status' => $record['status'],
			'by'          => $by,
		);

		if ( 'purchase' === $record['mode'] ) {
			$member_id = $record['member_id'];
			Mfw_Feature_Helper::set_expiry( $user_id, $ref, $new_expiry );
			wps_membership_update_meta_data( $member_id, self::META_PAUSE, $state );
			wps_membership_update_meta_data( $member_id, 'member_status', 'paused' );
			self::sync_is_member_flag( $user_id );
		} else {
			$level_id                          = $record['level_id'];
			$map                               = Mfw_Role_Based_Repository::get_user_level_map( $user_id );
			$state['assignment']               = isset( $map[ $level_id ] ) ? $map[ $level_id ] : array();
			$state['assignment']['expires_at'] = gmdate( 'Y-m-d H:i:s', $new_expiry );

			$paused              = self::get_role_paused( $user_id );
			$paused[ $level_id ] = $state;
			update_user_meta( $user_id, self::ROLE_PAUSED_META, $paused );

			// Silent: no "access ended" email or webhook — this is a pause, not a cancellation.
			Mfw_Role_Based_Repository::revoke_level_from_user( $user_id, $level_id, get_current_user_id(), true );
		}

		Mfw_Feature_Helper::schedule( self::RESUME_HOOK, $end, array( $user_id, $ref ) );
		if ( $days > 1 ) {
			Mfw_Feature_Helper::schedule( self::REMIND_HOOK, $end - DAY_IN_SECONDS, array( $user_id, $ref ) );
		}

		Mfw_Feature_Helper::log( $user_id, self::FEATURE, 'paused', $state, $ref );

		$record['expiry'] = $new_expiry;
		self::email(
			$user_id,
			'paused',
			$record,
			array(
				'days'        => $days,
				'resume_date' => date_i18n( get_option( 'date_format' ), $end ),
			)
		);

		/**
		 * Fires after a membership is paused.
		 *
		 * @since 3.2.0
		 * @param int    $user_id User id.
		 * @param string $ref     Membership ref (m{member_id} or r{level_id}).
		 * @param array  $state   Pause state (start, end, days, old_expiry, new_expiry).
		 */
		do_action( 'wps_membership_paused', $user_id, $ref, $state );

		return true;
	}

	/**
	 * Resume a paused membership. Early resumes give back the unused pause days.
	 *
	 * @param int    $user_id User id.
	 * @param string $ref     Ref.
	 * @param string $by      member|admin|system.
	 * @return true|WP_Error
	 */
	public static function resume( $user_id, $ref, $by = 'member' ) {

		$state = self::get_state( $user_id, $ref );
		if ( ! $state ) {
			return new WP_Error( 'mfw_not_paused', __( 'This membership is not paused.', 'membership-for-woocommerce' ) );
		}

		$now    = time();
		$unused = max( 0, (int) floor( ( (int) $state['end'] - $now ) / DAY_IN_SECONDS ) );
		$expiry = (int) $state['new_expiry'] - $unused * DAY_IN_SECONDS;
		$expiry = max( $expiry, (int) $state['old_expiry'] );

		if ( 0 === strpos( $ref, 'm' ) ) {
			$member_id = absint( substr( $ref, 1 ) );
			wps_membership_update_meta_data( $member_id, 'member_status', 'complete' );
			Mfw_Feature_Helper::set_expiry( $user_id, $ref, $expiry );
			delete_post_meta( $member_id, self::META_PAUSE );
			self::sync_is_member_flag( $user_id );
		} else {
			$level_id = absint( substr( $ref, 1 ) );
			$level    = Mfw_Role_Based_Repository::get_level( $level_id );
			$paused   = self::get_role_paused( $user_id );
			unset( $paused[ $level_id ] );
			update_user_meta( $user_id, self::ROLE_PAUSED_META, $paused );

			if ( $level ) {
				$assignment                = isset( $state['assignment'] ) ? (array) $state['assignment'] : array();
				$assignment['expires_at']  = gmdate( 'Y-m-d H:i:s', $expiry );
				$assignment['reminded']    = false;
				$assignment['assigned_at'] = isset( $assignment['assigned_at'] ) ? $assignment['assigned_at'] : current_time( 'mysql' );

				$map              = Mfw_Role_Based_Repository::get_user_level_map( $user_id );
				$map[ $level_id ] = $assignment;
				update_user_meta( $user_id, Mfw_Role_Based_Repository::USER_LEVELS_META_KEY, $map );

				$user = get_user_by( 'id', $user_id );
				if ( $user && 'active' === $level['status'] && ! Mfw_Role_Based_Roles_Manager::is_role_locked( $level['wp_role'] ) ) {
					$user->add_role( $level['wp_role'] );
				}
			}
		}

		Mfw_Feature_Helper::unschedule( self::RESUME_HOOK, array( $user_id, $ref ) );
		Mfw_Feature_Helper::unschedule( self::REMIND_HOOK, array( $user_id, $ref ) );
		Mfw_Feature_Helper::log(
			$user_id,
			self::FEATURE,
			'resumed',
			array(
				'by'          => $by,
				'unused_days' => $unused,
				'expiry'      => $expiry,
			),
			$ref
		);

		$record = Mfw_Feature_Helper::get_user_membership( $user_id, $ref );
		if ( $record ) {
			self::email( $user_id, 'resumed', $record );
		}

		/**
		 * Fires after a paused membership resumes.
		 *
		 * @since 3.2.0
		 * @param int    $user_id User id.
		 * @param string $ref     Membership ref.
		 * @param string $by      member|admin|system.
		 */
		do_action( 'wps_membership_resumed', $user_id, $ref, $by );

		return true;
	}

	/**
	 * Pause state of a membership.
	 *
	 * @param int    $user_id User id.
	 * @param string $ref     Ref.
	 * @return array|null
	 */
	public static function get_state( $user_id, $ref ) {
		if ( 0 === strpos( $ref, 'm' ) ) {
			$member_id = absint( substr( $ref, 1 ) );
			if ( (int) get_post_field( 'post_author', $member_id ) !== (int) $user_id || 'paused' !== wps_membership_get_meta_data( $member_id, 'member_status', true ) ) {
				return null;
			}
			$state = wps_membership_get_meta_data( $member_id, self::META_PAUSE, true );
			return is_array( $state ) ? $state : null;
		}
		$paused = self::get_role_paused( $user_id );
		$id     = absint( substr( $ref, 1 ) );
		return isset( $paused[ $id ] ) ? $paused[ $id ] : null;
	}

	/**
	 * Role-mode paused levels of a user.
	 *
	 * @param int $user_id User id.
	 * @return array
	 */
	public static function get_role_paused( $user_id ) {
		$paused = get_user_meta( $user_id, self::ROLE_PAUSED_META, true );
		return is_array( $paused ) ? $paused : array();
	}

	/**
	 * Expose role-mode paused levels as `paused` records.
	 *
	 * @param array $records Records.
	 * @param int   $user_id User id.
	 * @return array
	 */
	public static function add_role_paused_records( $records, $user_id ) {
		if ( ! Mfw_Feature_Helper::is_role_mode() ) {
			return $records;
		}
		foreach ( self::get_role_paused( $user_id ) as $level_id => $state ) {
			$level = Mfw_Role_Based_Repository::get_level( $level_id );
			if ( ! $level ) {
				continue;
			}
			$records[] = array(
				'ref'       => 'r' . $level_id,
				'plan_key'  => 'r' . $level_id,
				'plan_name' => $level['name'],
				'status'    => 'paused',
				'expiry'    => (int) $state['new_expiry'],
				'lifetime'  => false,
				'mode'      => 'role',
				'member_id' => 0,
				'level_id'  => (int) $level_id,
				'start'     => 0,
			);
		}
		return $records;
	}

	/**
	 * Keep the legacy `is_member` flag in step: cleared while no membership is active.
	 *
	 * @param int $user_id User id.
	 */
	private static function sync_is_member_flag( $user_id ) {
		$active = false;
		foreach ( (array) get_user_meta( $user_id, 'mfw_membership_id', true ) as $member_id ) {
			if ( 'complete' === wps_membership_get_meta_data( $member_id, 'member_status', true ) ) {
				$active = true;
				break;
			}
		}
		update_user_meta( $user_id, 'is_member', $active ? 'member' : '' );
	}

	/* ------------------------------------------------------------------ *
	 * Scheduled work.
	 * ------------------------------------------------------------------ */

	/**
	 * Daily sweep scheduling.
	 */
	public static function schedule_sweep() {
		Mfw_Feature_Helper::ensure_daily( self::SWEEP_HOOK );
	}

	/**
	 * Scheduled resume.
	 *
	 * @param int    $user_id User id.
	 * @param string $ref     Ref.
	 */
	public static function auto_resume( $user_id, $ref ) {
		$state = self::get_state( $user_id, $ref );
		if ( $state && (int) $state['end'] <= time() + 60 ) {
			self::resume( $user_id, $ref, 'system' );
		}
	}

	/**
	 * Safety net: resume anything whose pause ended (e.g. a missed scheduled action).
	 */
	public static function sweep() {

		$members = get_posts(
			array(
				'post_type'      => 'wps_cpt_members',
				'post_status'    => 'any',
				'posts_per_page' => 200,
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'   => 'member_status',
						'value' => 'paused',
					),
				),
			)
		);
		foreach ( $members as $member_id ) {
			$user_id = (int) get_post_field( 'post_author', $member_id );
			self::auto_resume( $user_id, 'm' . $member_id );
		}

		$users = get_users(
			array(
				'meta_key'     => self::ROLE_PAUSED_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_compare' => 'EXISTS',
				'fields'       => 'ID',
				'number'       => 200,
			)
		);
		foreach ( $users as $user_id ) {
			foreach ( array_keys( self::get_role_paused( $user_id ) ) as $level_id ) {
				self::auto_resume( (int) $user_id, 'r' . $level_id );
			}
		}
	}

	/**
	 * "Resuming soon" reminder.
	 *
	 * @param int    $user_id User id.
	 * @param string $ref     Ref.
	 */
	public static function send_reminder( $user_id, $ref ) {
		$state = self::get_state( $user_id, $ref );
		if ( ! $state ) {
			return;
		}
		$record = null;
		foreach ( Mfw_Feature_Helper::get_user_memberships( $user_id ) as $item ) {
			if ( $item['ref'] === $ref ) {
				$record = $item;
			}
		}
		if ( $record ) {
			self::email( $user_id, 'soon', $record, array( 'resume_date' => date_i18n( get_option( 'date_format' ), (int) $state['end'] ) ) );
		}
	}

	/**
	 * Send one of the pause emails.
	 *
	 * @param int    $user_id User id.
	 * @param string $type    paused|soon|resumed.
	 * @param array  $record  Record.
	 * @param array  $tags    Extra tags.
	 */
	private static function email( $user_id, $type, $record, $tags = array() ) {
		$subject = self::option_or_default( 'mfw_pause_email_' . $type . '_subject' );
		$body    = self::option_or_default( 'mfw_pause_email_' . $type . '_body' );
		Mfw_Feature_Helper::send_email( $user_id, $subject, $body, array_merge( Mfw_Feature_Helper::base_tags( $user_id, $record ), $tags ), true );
	}

	/**
	 * Saved option, falling back to the field's default when empty.
	 *
	 * @param string $id Option id.
	 * @return string
	 */
	private static function option_or_default( $id ) {
		$value = (string) get_option( $id, '' );
		if ( '' !== trim( $value ) ) {
			return $value;
		}
		$sections = self::settings( array() );
		foreach ( $sections['pause']['fields'] as $field ) {
			if ( isset( $field['id'] ) && $field['id'] === $id ) {
				return (string) $field['default'];
			}
		}
		return '';
	}

	/* ------------------------------------------------------------------ *
	 * My Account.
	 * ------------------------------------------------------------------ */

	/**
	 * Handle the member's pause / resume form.
	 */
	public static function handle_member_request() {

		if ( empty( $_POST['mfw_pause_do'] ) || ! is_user_logged_in() ) {
			return;
		}
		if ( ! isset( $_POST['mfw_pause_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['mfw_pause_nonce'] ) ), 'mfw_pause_member' ) ) {
			wc_add_notice( __( 'Your session expired, please try again.', 'membership-for-woocommerce' ), 'error' );
			return;
		}

		$user_id = get_current_user_id();
		$do      = sanitize_key( wp_unslash( $_POST['mfw_pause_do'] ) );
		$ref     = isset( $_POST['mfw_pause_ref'] ) ? sanitize_key( wp_unslash( $_POST['mfw_pause_ref'] ) ) : '';

		if ( 'pause' === $do ) {
			$days = isset( $_POST['mfw_pause_days'] ) ? sanitize_text_field( wp_unslash( $_POST['mfw_pause_days'] ) ) : '';
			if ( 'custom' === $days ) {
				$days = isset( $_POST['mfw_pause_custom_days'] ) ? absint( $_POST['mfw_pause_custom_days'] ) : 0;
			}
			$result = self::is_valid_duration( (int) $days )
				? self::pause( $user_id, $ref, (int) $days, 'member' )
				: new WP_Error( 'mfw_pause_days', __( 'Please choose a valid pause duration.', 'membership-for-woocommerce' ) );
			$ok_msg = __( 'Your membership is paused.', 'membership-for-woocommerce' );
		} else {
			$result = self::resume( $user_id, $ref, 'member' );
			$ok_msg = __( 'Your membership is active again.', 'membership-for-woocommerce' );
		}

		if ( is_wp_error( $result ) ) {
			wc_add_notice( $result->get_error_message(), 'error' );
		} else {
			wc_add_notice( $ok_msg, 'success' );
		}

		$referer = (string) wp_get_raw_referer();
		wp_safe_redirect( $referer ? wp_validate_redirect( $referer, wc_get_page_permalink( 'myaccount' ) ) : wc_get_page_permalink( 'myaccount' ) );
		exit;
	}

	/**
	 * Pause panel in My Account (both modes).
	 *
	 * @param int $user_id Optional user id passed by the purchase-mode action.
	 */
	public static function render_account_panel( $user_id = 0 ) {

		$user_id = $user_id ? absint( $user_id ) : get_current_user_id();
		if ( ! $user_id || get_current_user_id() !== $user_id ) {
			return;
		}

		$rows = array();
		foreach ( Mfw_Feature_Helper::get_user_memberships( $user_id ) as $record ) {
			if ( 'paused' === $record['status'] ) {
				$state  = self::get_state( $user_id, $record['ref'] );
				$rows[] = array(
					'record' => $record,
					'state'  => $state,
					'error'  => '',
				);
			} elseif ( Mfw_Feature_Helper::record_is_active( $record ) && ! $record['lifetime'] ) {
				$rows[] = array(
					'record' => $record,
					'state'  => null,
					'error'  => self::can_pause( $user_id, $record ),
				);
			}
		}

		if ( ! $rows ) {
			return;
		}

		Mfw_Feature_Helper::template(
			'pause/views/myaccount.php',
			array(
				'rows'         => $rows,
				'durations'    => self::durations(),
				'allow_custom' => Mfw_Feature_Helper::enabled( 'mfw_pause_allow_custom' ),
				'max_days'     => (int) get_option( 'mfw_pause_max_days', 30 ),
			)
		);
	}

	/* ------------------------------------------------------------------ *
	 * Admin.
	 * ------------------------------------------------------------------ */

	/**
	 * Pause/Resume row actions on the Members list (purchase mode).
	 *
	 * @param array   $actions Actions.
	 * @param WP_Post $post    Post.
	 * @return array
	 */
	public static function row_actions( $actions, $post ) {

		if ( 'wps_cpt_members' !== $post->post_type || ! current_user_can( 'manage_woocommerce' ) ) {
			return $actions;
		}

		$user_id = (int) $post->post_author;
		$ref     = 'm' . $post->ID;
		$status  = wps_membership_get_meta_data( $post->ID, 'member_status', true );

		if ( 'paused' === $status ) {
			$actions['mfw_resume'] = sprintf( '<a href="%s">%s</a>', esc_url( self::admin_action_url( 'resume', $user_id, $ref ) ), esc_html__( 'Resume', 'membership-for-woocommerce' ) );
		} elseif ( 'complete' === $status ) {
			$record = Mfw_Feature_Helper::get_purchase_record( $post->ID );
			if ( $record && ! $record['lifetime'] ) {
				foreach ( self::durations() as $days ) {
					/* translators: %d: days */
					$actions[ 'mfw_pause_' . $days ] = sprintf( '<a href="%s">%s</a>', esc_url( self::admin_action_url( 'pause', $user_id, $ref, $days ) ), esc_html( sprintf( __( 'Pause %dd', 'membership-for-woocommerce' ), $days ) ) );
				}
			}
		}

		return $actions;
	}

	/**
	 * Admin action URL.
	 *
	 * @param string $do      pause|resume.
	 * @param int    $user_id User id.
	 * @param string $ref     Ref.
	 * @param int    $days    Days.
	 * @return string
	 */
	public static function admin_action_url( $do, $user_id, $ref, $days = 0 ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action'  => 'mfw_pause_admin',
					'do'      => $do,
					'user_id' => $user_id,
					'ref'     => $ref,
					'days'    => $days,
				),
				admin_url( 'admin-post.php' )
			),
			'mfw_pause_admin_' . $ref
		);
	}

	/**
	 * Handle admin pause/resume (row actions and the features page form).
	 */
	public static function handle_admin_request() {

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'membership-for-woocommerce' ), 403 );
		}

		$params = wp_unslash( $_REQUEST ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- verified below per ref.
		$do     = isset( $params['do'] ) ? sanitize_key( $params['do'] ) : '';
		$days   = isset( $params['days'] ) ? absint( $params['days'] ) : 0;

		if ( ! empty( $params['email'] ) ) {
			// Features page form: resolve user + plan to a ref.
			check_admin_referer( 'mfw_pause_admin_form' );
			$user     = get_user_by( 'email', sanitize_email( $params['email'] ) );
			$user_id  = $user ? (int) $user->ID : 0;
			$plan_key = isset( $params['plan_key'] ) ? sanitize_key( $params['plan_key'] ) : '';
			$ref      = '';
			foreach ( Mfw_Feature_Helper::get_user_memberships( $user_id ) as $record ) {
				if ( $record['plan_key'] === $plan_key && ( 'pause' === $do ? Mfw_Feature_Helper::record_is_active( $record ) : 'paused' === $record['status'] ) ) {
					$ref = $record['ref'];
				}
			}
		} else {
			$user_id = isset( $params['user_id'] ) ? absint( $params['user_id'] ) : 0;
			$ref     = isset( $params['ref'] ) ? sanitize_key( $params['ref'] ) : '';
			check_admin_referer( 'mfw_pause_admin_' . $ref );
		}

		if ( ! $user_id || ! $ref ) {
			$result = new WP_Error( 'mfw_pause_lookup', __( 'No matching membership found for that member.', 'membership-for-woocommerce' ) );
		} elseif ( 'pause' === $do ) {
			$result = self::pause( $user_id, $ref, $days, 'admin' );
		} else {
			$result = self::resume( $user_id, $ref, 'admin' );
		}

		$redirect = wp_get_referer() ? wp_get_referer() : Mfw_Feature_Core::page_url( 'pause' );
		$redirect = add_query_arg( 'mfw_pause_msg', rawurlencode( is_wp_error( $result ) ? $result->get_error_message() : __( 'Done.', 'membership-for-woocommerce' ) ), remove_query_arg( 'mfw_pause_msg', $redirect ) );
		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Admin panel under the settings: pause a member + list of paused memberships.
	 */
	public static function render_admin_panel() {
		Mfw_Feature_Helper::template( 'pause/views/admin-panel.php', array( 'plans' => Mfw_Feature_Helper::get_plan_options() ) );
	}

	/**
	 * Paused memberships across the store (both modes).
	 *
	 * @return array[] Rows: user_id, ref, plan_name, state.
	 */
	public static function get_paused_list() {

		$rows = array();
		if ( Mfw_Feature_Helper::is_role_mode() ) {
			$users = get_users(
				array(
					'meta_key'     => self::ROLE_PAUSED_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'meta_compare' => 'EXISTS',
					'fields'       => 'ID',
					'number'       => 200,
				)
			);
			foreach ( $users as $user_id ) {
				foreach ( self::get_role_paused( $user_id ) as $level_id => $state ) {
					$level  = Mfw_Role_Based_Repository::get_level( $level_id );
					$rows[] = array(
						'user_id'   => (int) $user_id,
						'ref'       => 'r' . $level_id,
						'plan_name' => $level ? $level['name'] : '#' . $level_id,
						'state'     => $state,
					);
				}
			}
		} else {
			$members = get_posts(
				array(
					'post_type'      => 'wps_cpt_members',
					'post_status'    => 'any',
					'posts_per_page' => 200,
					'fields'         => 'ids',
					'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
						array(
							'key'   => 'member_status',
							'value' => 'paused',
						),
					),
				)
			);
			foreach ( $members as $member_id ) {
				$record = Mfw_Feature_Helper::get_purchase_record( $member_id );
				$rows[] = array(
					'user_id'   => (int) get_post_field( 'post_author', $member_id ),
					'ref'       => 'm' . $member_id,
					'plan_name' => $record ? $record['plan_name'] : '',
					'state'     => wps_membership_get_meta_data( $member_id, self::META_PAUSE, true ),
				);
			}
		}
		return $rows;
	}
}

Mfw_Feature_Pause::init();
