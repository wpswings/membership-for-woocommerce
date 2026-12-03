<?php
/**
 * WPS-8535 — Cancellation Survey + Retention Offer.
 *
 * Intercepts "Cancel membership" in My Account with a short survey, optionally shows a
 * save offer for the chosen reason (single-use coupon or "pause instead"), records the
 * outcome, and only then cancels.
 *
 * @package    Membership_For_Woocommerce
 * @subpackage Membership_For_Woocommerce/includes/features/cancel-survey
 * @since      3.2.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Cancellation survey feature.
 */
class Mfw_Feature_Cancel_Survey {

	const FEATURE      = 'cancel_survey';
	const OFFER_OPTION = 'mfw_cancel_offer_map';
	const PENDING_META = 'mfw_cancel_pending';
	const LAST_OFFER   = 'mfw_cancel_offer_last';
	const COUPON_META  = 'mfw_retention_coupon';

	/**
	 * Boot.
	 */
	public static function init() {

		add_filter( 'mfw_feature_settings_sections', array( __CLASS__, 'settings' ) );
		add_action( 'admin_post_mfw_cancel_save_offers', array( __CLASS__, 'save_offers' ) );
		add_action( 'admin_post_mfw_cancel_export', array( __CLASS__, 'export_csv' ) );

		if ( ! Mfw_Feature_Helper::enabled( 'mfw_cancel_survey_enable' ) ) {
			return;
		}

		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'wp_footer', array( __CLASS__, 'render_modal' ) );
		add_action( 'mfw_role_membership_myaccount_after', array( __CLASS__, 'render_role_cancel_buttons' ) );
		add_action( 'wp_ajax_mfw_cancel_survey_submit', array( __CLASS__, 'ajax_submit' ) );
		add_action( 'wp_ajax_mfw_cancel_offer_decide', array( __CLASS__, 'ajax_decide' ) );
		add_action( 'woocommerce_cart_loaded_from_session', array( __CLASS__, 'maybe_apply_retention_coupon' ), 20 );
	}

	/* ------------------------------------------------------------------ *
	 * Settings, offers, report.
	 * ------------------------------------------------------------------ */

	/**
	 * Default reasons.
	 *
	 * @return string[]
	 */
	public static function default_reasons() {
		return array(
			__( 'Too expensive', 'membership-for-woocommerce' ),
			__( 'Not using it enough', 'membership-for-woocommerce' ),
			__( 'Missing features', 'membership-for-woocommerce' ),
			__( 'Technical issue', 'membership-for-woocommerce' ),
		);
	}

	/**
	 * Configured reasons: slug => label ("other" always last).
	 *
	 * @return array
	 */
	public static function reasons() {
		$saved = get_option( 'mfw_cancel_reasons', self::default_reasons() );
		$out   = array();
		foreach ( (array) $saved as $label ) {
			$slug = sanitize_title( $label );
			if ( $slug && 'other' !== $slug ) {
				$out[ $slug ] = $label;
			}
		}
		$out['other'] = __( 'Other', 'membership-for-woocommerce' );
		return $out;
	}

	/**
	 * Settings section.
	 *
	 * @param array $sections Sections.
	 * @return array
	 */
	public static function settings( $sections ) {
		$sections['cancel_survey'] = array(
			'title'       => __( 'Cancellation Survey', 'membership-for-woocommerce' ),
			'description' => __( 'Ask why a member is leaving and show a save offer before the membership is cancelled. In purchase mode the survey runs on the existing "Cancel" button (shown when "Allow members to cancel" is on); in role mode a Cancel button is added to the membership tab.', 'membership-for-woocommerce' ),
			'fields'      => array(
				array(
					'id'      => 'mfw_cancel_survey_enable',
					'type'    => 'checkbox',
					'label'   => __( 'Enable cancellation survey', 'membership-for-woocommerce' ),
					'default' => 'no',
				),
				array(
					'id'      => 'mfw_cancel_survey_required',
					'type'    => 'checkbox',
					'label'   => __( 'Survey is required', 'membership-for-woocommerce' ),
					'desc'    => __( 'When off, members can skip the survey and cancel directly.', 'membership-for-woocommerce' ),
					'default' => 'yes',
				),
				array(
					'id'      => 'mfw_cancel_reasons',
					'type'    => 'lines',
					'label'   => __( 'Cancellation reasons', 'membership-for-woocommerce' ),
					'desc'    => __( 'One per line. "Other" (with a text box) is always added.', 'membership-for-woocommerce' ),
					'default' => self::default_reasons(),
				),
				array(
					'id'      => 'mfw_cancel_offer_cooldown',
					'type'    => 'number',
					'label'   => __( 'Show offer once every (days)', 'membership-for-woocommerce' ),
					'min'     => 0,
					'max'     => 3650,
					'default' => 90,
				),
				array(
					'id'      => 'mfw_cancel_coupon_days',
					'type'    => 'number',
					'label'   => __( 'Retention coupon validity (days)', 'membership-for-woocommerce' ),
					'min'     => 1,
					'max'     => 3650,
					'default' => 60,
				),
				array(
					'id'      => 'mfw_cancel_role_allow',
					'type'    => 'checkbox',
					'label'   => __( 'Role mode: allow members to cancel', 'membership-for-woocommerce' ),
					'desc'    => __( 'Adds a Cancel button per level on the role membership tab.', 'membership-for-woocommerce' ),
					'default' => 'no',
				),
			),
			'render'      => array( __CLASS__, 'render_admin' ),
		);
		return $sections;
	}

	/**
	 * Offer configuration for a reason.
	 *
	 * @param string $reason Reason slug.
	 * @return array{type:string,amount:float}
	 */
	public static function offer_for( $reason ) {
		$map = get_option( self::OFFER_OPTION, array() );
		$row = isset( $map[ $reason ] ) && is_array( $map[ $reason ] ) ? $map[ $reason ] : array();
		return array(
			'type'   => isset( $row['type'] ) ? $row['type'] : 'none',
			'amount' => isset( $row['amount'] ) ? (float) $row['amount'] : 0,
		);
	}

	/**
	 * Offer type labels.
	 *
	 * @return array
	 */
	public static function offer_types() {
		return array(
			'none'       => __( 'No offer', 'membership-for-woocommerce' ),
			'percent'    => __( 'Coupon — % off', 'membership-for-woocommerce' ),
			'fixed_cart' => __( 'Coupon — fixed amount off', 'membership-for-woocommerce' ),
			'pause'      => __( 'Pause instead', 'membership-for-woocommerce' ),
		);
	}

	/**
	 * Save the per-reason offers table.
	 */
	public static function save_offers() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'membership-for-woocommerce' ), 403 );
		}
		check_admin_referer( 'mfw_cancel_save_offers' );

		$raw   = isset( $_POST['offers'] ) && is_array( $_POST['offers'] ) ? wp_unslash( $_POST['offers'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized below.
		$types = self::offer_types();
		$map   = array();
		foreach ( array_keys( self::reasons() ) as $slug ) {
			$type         = isset( $raw[ $slug ]['type'] ) ? sanitize_key( $raw[ $slug ]['type'] ) : 'none';
			$map[ $slug ] = array(
				'type'   => isset( $types[ $type ] ) ? $type : 'none',
				'amount' => isset( $raw[ $slug ]['amount'] ) ? max( 0, (float) $raw[ $slug ]['amount'] ) : 0,
			);
			if ( 'percent' === $map[ $slug ]['type'] ) {
				$map[ $slug ]['amount'] = min( 100, $map[ $slug ]['amount'] );
			}
		}
		update_option( self::OFFER_OPTION, $map );
		wp_safe_redirect( Mfw_Feature_Core::page_url( 'cancel_survey', array( 'updated' => 1 ) ) );
		exit;
	}

	/**
	 * Admin: offers table + report.
	 */
	public static function render_admin() {
		Mfw_Feature_Helper::template(
			'cancel-survey/views/admin.php',
			array(
				'reasons' => self::reasons(),
				'types'   => self::offer_types(),
				'stats'   => self::stats(),
			)
		);
	}

	/**
	 * Report numbers.
	 *
	 * @return array{by_reason:array,saved:int,cancelled:int}
	 */
	public static function stats() {
		global $wpdb;
		$rows  = $wpdb->get_col( $wpdb->prepare( 'SELECT details FROM %i WHERE feature = %s AND action = %s', Mfw_Feature_Core::log_table(), self::FEATURE, 'survey' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$stats = array(
			'by_reason' => array(),
			'saved'     => 0,
			'cancelled' => 0,
		);
		foreach ( $rows as $json ) {
			$d      = json_decode( (string) $json, true );
			$reason = isset( $d['reason'] ) ? $d['reason'] : 'other';
			if ( ! isset( $stats['by_reason'][ $reason ] ) ) {
				$stats['by_reason'][ $reason ] = array(
					'label'     => isset( $d['reason_label'] ) ? $d['reason_label'] : $reason,
					'total'     => 0,
					'saved'     => 0,
					'cancelled' => 0,
				);
			}
			++$stats['by_reason'][ $reason ]['total'];
			if ( isset( $d['outcome'] ) && 'saved' === $d['outcome'] ) {
				++$stats['by_reason'][ $reason ]['saved'];
				++$stats['saved'];
			} else {
				++$stats['by_reason'][ $reason ]['cancelled'];
				++$stats['cancelled'];
			}
		}
		return $stats;
	}

	/**
	 * CSV export of survey responses.
	 */
	public static function export_csv() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'membership-for-woocommerce' ), 403 );
		}
		check_admin_referer( 'mfw_cancel_export' );

		while ( ob_get_level() ) {
			ob_end_clean();
		}
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=cancellation-survey-' . gmdate( 'Y-m-d' ) . '.csv' );

		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		fputcsv( $out, array( 'date', 'email', 'membership', 'reason', 'details', 'offer', 'outcome', 'coupon' ) );
		$offset = 0;
		do {
			$rows = Mfw_Feature_Helper::get_logs(
				array(
					'feature' => self::FEATURE,
					'action'  => 'survey',
					'limit'   => 500,
					'offset'  => $offset,
				)
			);
			foreach ( $rows as $row ) {
				$user = get_userdata( $row['user_id'] );
				$d    = (array) $row['details'];
				fputcsv(
					$out,
					array_map(
						array( __CLASS__, 'csv_safe' ),
						array(
							$row['created_at'],
							$user ? $user->user_email : '',
							isset( $d['plan'] ) ? $d['plan'] : '',
							isset( $d['reason_label'] ) ? $d['reason_label'] : '',
							isset( $d['other'] ) ? $d['other'] : '',
							isset( $d['offer'] ) ? $d['offer'] : '',
							isset( $d['outcome'] ) ? $d['outcome'] : '',
							isset( $d['coupon'] ) ? $d['coupon'] : '',
						)
					)
				);
			}
			$offset += 500;
			$batch_size = count( $rows );
		} while ( 500 === $batch_size );
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	/**
	 * Neutralise spreadsheet formula injection.
	 *
	 * @param string $value Value.
	 * @return string
	 */
	public static function csv_safe( $value ) {
		$value = (string) $value;
		return preg_match( '/^[=+\-@\t\r]/', $value ) ? "'" . $value : $value;
	}

	/* ------------------------------------------------------------------ *
	 * Front end.
	 * ------------------------------------------------------------------ */

	/**
	 * Assets on the account page.
	 */
	public static function assets() {
		if ( ! is_user_logged_in() || ! function_exists( 'is_account_page' ) || ! is_account_page() ) {
			return;
		}
		$url = plugin_dir_url( __FILE__ ) . 'assets/';
		wp_enqueue_style( 'mfw-cancel-survey', $url . 'cancel-survey.css', array(), '3.2.0' );
		wp_enqueue_script( 'mfw-cancel-survey', $url . 'cancel-survey.js', array( 'jquery' ), '3.2.0', true );
		wp_localize_script(
			'mfw-cancel-survey',
			'mfwCancelSurvey',
			array(
				'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'mfw_cancel_survey' ),
				'required' => Mfw_Feature_Helper::enabled( 'mfw_cancel_survey_required', 'yes' ),
				'i18n'     => array(
					'pickReason' => __( 'Please choose a reason.', 'membership-for-woocommerce' ),
					'error'      => __( 'Something went wrong, please try again.', 'membership-for-woocommerce' ),
				),
			)
		);
	}

	/**
	 * Modal markup.
	 */
	public static function render_modal() {
		if ( ! is_user_logged_in() || ! function_exists( 'is_account_page' ) || ! is_account_page() ) {
			return;
		}
		Mfw_Feature_Helper::template( 'cancel-survey/views/modal.php', array( 'reasons' => self::reasons() ) );
	}

	/**
	 * Role mode: Cancel buttons for the member's levels.
	 */
	public static function render_role_cancel_buttons() {
		if ( ! Mfw_Feature_Helper::is_role_mode() || ! Mfw_Feature_Helper::enabled( 'mfw_cancel_role_allow' ) ) {
			return;
		}
		$records = Mfw_Feature_Helper::get_active_memberships( get_current_user_id() );
		if ( ! $records ) {
			return;
		}
		echo '<div class="mfw-cancel-role"><h3>' . esc_html__( 'Cancel membership', 'membership-for-woocommerce' ) . '</h3><ul>';
		foreach ( $records as $record ) {
			printf(
				'<li>%1$s <button type="button" class="button mfw-cancel-trigger" data-ref="%2$s">%3$s</button></li>',
				esc_html( $record['plan_name'] ),
				esc_attr( $record['ref'] ),
				esc_html__( 'Cancel', 'membership-for-woocommerce' )
			);
		}
		echo '</ul></div>';
	}

	/* ------------------------------------------------------------------ *
	 * AJAX flow.
	 * ------------------------------------------------------------------ */

	/**
	 * Resolve and authorise the membership being cancelled.
	 *
	 * @param int    $user_id User id.
	 * @param string $ref     Ref.
	 * @return array|WP_Error Record.
	 */
	public static function cancellable_record( $user_id, $ref ) {
		$record = Mfw_Feature_Helper::get_user_membership( $user_id, $ref );
		if ( ! $record || ! Mfw_Feature_Helper::record_is_active( $record ) ) {
			return new WP_Error( 'mfw_cancel_invalid', __( 'This membership cannot be cancelled.', 'membership-for-woocommerce' ) );
		}
		if ( 'purchase' === $record['mode'] && 'on' !== get_option( 'wps_membership_allow_cancel_membership' ) ) {
			return new WP_Error( 'mfw_cancel_disabled', __( 'Cancellation is disabled.', 'membership-for-woocommerce' ) );
		}
		if ( 'role' === $record['mode'] && ! Mfw_Feature_Helper::enabled( 'mfw_cancel_role_allow' ) ) {
			return new WP_Error( 'mfw_cancel_disabled', __( 'Cancellation is disabled.', 'membership-for-woocommerce' ) );
		}
		return $record;
	}

	/**
	 * Step 1: survey answer. Returns an offer or cancels straight away.
	 */
	public static function ajax_submit() {

		check_ajax_referer( 'mfw_cancel_survey', 'nonce' );
		$user_id = get_current_user_id();
		$ref     = isset( $_POST['ref'] ) ? sanitize_key( wp_unslash( $_POST['ref'] ) ) : '';
		$reason  = isset( $_POST['reason'] ) ? sanitize_key( wp_unslash( $_POST['reason'] ) ) : '';
		$other   = isset( $_POST['other'] ) ? sanitize_textarea_field( wp_unslash( $_POST['other'] ) ) : '';
		$record  = self::cancellable_record( $user_id, $ref );

		if ( is_wp_error( $record ) ) {
			wp_send_json_error( array( 'message' => $record->get_error_message() ) );
		}

		$reasons = self::reasons();
		if ( '' === $reason ) {
			if ( Mfw_Feature_Helper::enabled( 'mfw_cancel_survey_required', 'yes' ) ) {
				wp_send_json_error( array( 'message' => __( 'Please choose a reason.', 'membership-for-woocommerce' ) ) );
			}
			$reason = 'skipped';
		} elseif ( ! isset( $reasons[ $reason ] ) ) {
			wp_send_json_error( array( 'message' => __( 'Please choose a reason.', 'membership-for-woocommerce' ) ) );
		}

		$pending = array(
			'ref'          => $ref,
			'reason'       => $reason,
			'reason_label' => isset( $reasons[ $reason ] ) ? $reasons[ $reason ] : __( 'Skipped', 'membership-for-woocommerce' ),
			'other'        => 'other' === $reason ? mb_substr( $other, 0, 1000 ) : '',
			'plan'         => $record['plan_name'],
			'offer'        => 'none',
			'time'         => time(),
		);

		$offer = self::eligible_offer( $user_id, $reason, $record );
		if ( $offer ) {
			$pending['offer']        = $offer['type'];
			$pending['offer_amount'] = $offer['amount'];
			update_user_meta( $user_id, self::PENDING_META, $pending );
			update_user_meta( $user_id, self::LAST_OFFER, time() );
			wp_send_json_success(
				array(
					'step'  => 'offer',
					'offer' => self::offer_copy( $offer ),
				)
			);
		}

		$result = self::cancel( $user_id, $record, $pending );
		wp_send_json_success(
			array(
				'step'    => 'done',
				'message' => is_wp_error( $result ) ? $result->get_error_message() : __( 'Your membership has been cancelled.', 'membership-for-woocommerce' ),
			)
		);
	}

	/**
	 * Step 2: accept or decline the offer.
	 */
	public static function ajax_decide() {

		check_ajax_referer( 'mfw_cancel_survey', 'nonce' );
		$user_id = get_current_user_id();
		$accept  = isset( $_POST['accept'] ) && 'yes' === sanitize_key( wp_unslash( $_POST['accept'] ) );
		$pending = get_user_meta( $user_id, self::PENDING_META, true );

		if ( ! is_array( $pending ) || empty( $pending['ref'] ) || time() - (int) $pending['time'] > HOUR_IN_SECONDS ) {
			wp_send_json_error( array( 'message' => __( 'Your session expired, please start again.', 'membership-for-woocommerce' ) ) );
		}
		delete_user_meta( $user_id, self::PENDING_META );

		$record = self::cancellable_record( $user_id, $pending['ref'] );
		if ( is_wp_error( $record ) ) {
			wp_send_json_error( array( 'message' => $record->get_error_message() ) );
		}

		if ( ! $accept ) {
			$result = self::cancel( $user_id, $record, $pending );
			wp_send_json_success(
				array(
					'step'    => 'done',
					'message' => is_wp_error( $result ) ? $result->get_error_message() : __( 'Your membership has been cancelled.', 'membership-for-woocommerce' ),
				)
			);
		}

		$response = self::accept_offer( $user_id, $record, $pending );
		wp_send_json_success( $response );
	}

	/**
	 * Offer available for this reason & member, honouring the cooldown.
	 *
	 * @param int    $user_id User id.
	 * @param string $reason  Reason slug.
	 * @param array  $record  Record.
	 * @return array|null
	 */
	public static function eligible_offer( $user_id, $reason, $record ) {
		$offer = self::offer_for( $reason );
		if ( 'none' === $offer['type'] ) {
			return null;
		}
		if ( in_array( $offer['type'], array( 'percent', 'fixed_cart' ), true ) && $offer['amount'] <= 0 ) {
			return null;
		}
		if ( 'pause' === $offer['type'] && ( ! class_exists( 'Mfw_Feature_Pause' ) || ! Mfw_Feature_Helper::enabled( 'mfw_pause_enable' ) || '' !== Mfw_Feature_Pause::can_pause( $user_id, $record ) ) ) {
			return null;
		}
		$cooldown = (int) get_option( 'mfw_cancel_offer_cooldown', 90 );
		$last     = (int) get_user_meta( $user_id, self::LAST_OFFER, true );
		if ( $last && $cooldown > 0 && time() - $last < $cooldown * DAY_IN_SECONDS ) {
			return null;
		}
		return $offer;
	}

	/**
	 * Member-facing copy for an offer.
	 *
	 * @param array $offer Offer.
	 * @return array{title:string,text:string,accept:string,decline:string}
	 */
	public static function offer_copy( $offer ) {
		if ( 'pause' === $offer['type'] ) {
			$text = __( 'Instead of cancelling, you can pause your membership for a while and pick up where you left off.', 'membership-for-woocommerce' );
			$cta  = __( 'Pause instead', 'membership-for-woocommerce' );
		} else {
			$amount = 'percent' === $offer['type'] ? wc_format_decimal( $offer['amount'], 0 ) . '%' : wp_strip_all_tags( wc_price( $offer['amount'] ) );
			/* translators: %s: discount amount */
			$text = sprintf( __( 'Stay with us and get %s off your next renewal.', 'membership-for-woocommerce' ), $amount );
			$cta  = __( 'Claim my discount', 'membership-for-woocommerce' );
		}
		return array(
			'title'   => __( 'Before you go…', 'membership-for-woocommerce' ),
			'text'    => $text,
			'accept'  => $cta,
			'decline' => __( 'No thanks, cancel my membership', 'membership-for-woocommerce' ),
		);
	}

	/**
	 * Accept the offer: issue coupon or send the member to the pause panel.
	 *
	 * @param int   $user_id User id.
	 * @param array $record  Record.
	 * @param array $pending Pending survey.
	 * @return array
	 */
	public static function accept_offer( $user_id, $record, $pending ) {

		$pending['outcome'] = 'saved';

		if ( 'pause' === $pending['offer'] ) {
			self::record( $user_id, $record, $pending );
			return array(
				'step'     => 'redirect',
				'redirect' => 'purchase' === $record['mode'] ? wc_get_account_endpoint_url( 'wps-membership-tab' ) . '#mfw-pause' : wc_get_account_endpoint_url( 'role-membership' ) . '#mfw-pause',
			);
		}

		$user              = get_userdata( $user_id );
		$code              = Mfw_Feature_Helper::create_coupon(
			array(
				'type'        => $pending['offer'],
				'amount'      => isset( $pending['offer_amount'] ) ? $pending['offer_amount'] : 0,
				'days'        => (int) get_option( 'mfw_cancel_coupon_days', 60 ),
				'email'       => $user ? $user->user_email : '',
				'prefix'      => 'STAY',
				'description' => __( 'Membership retention offer', 'membership-for-woocommerce' ),
			)
		);
		$pending['coupon'] = $code;
		self::record( $user_id, $record, $pending );

		if ( $code ) {
			$store                   = get_user_meta( $user_id, self::COUPON_META, true );
			$store                   = is_array( $store ) ? $store : array();
			$store[ $record['ref'] ] = $code;
			update_user_meta( $user_id, self::COUPON_META, $store );
			if ( 'purchase' === $record['mode'] ) {
				wps_membership_update_meta_data( $record['member_id'], self::COUPON_META, $code );
			}
		}

		/**
		 * Fires when a member accepts a retention coupon (lets subscription integrations
		 * attach it to the next automatic renewal).
		 *
		 * @since 3.2.0
		 * @param int    $user_id User id.
		 * @param array  $record  Membership record.
		 * @param string $code    Coupon code.
		 */
		do_action( 'wps_membership_retention_offer_accepted', $user_id, $record, $code );

		return array(
			'step'    => 'done',
			'message' => $code
				/* translators: %s: coupon code */
				? sprintf( __( 'Thanks for staying! Your coupon %s will be applied automatically to your next renewal.', 'membership-for-woocommerce' ), $code )
				: __( 'Thanks for staying!', 'membership-for-woocommerce' ),
		);
	}

	/**
	 * Cancel the membership and record the survey.
	 *
	 * @param int   $user_id User id.
	 * @param array $record  Record.
	 * @param array $pending Survey answer.
	 * @return true|WP_Error
	 */
	public static function cancel( $user_id, $record, $pending ) {

		if ( 'purchase' === $record['mode'] ) {
			$member_id = $record['member_id'];
			$cancelled = get_user_meta( $user_id, 'wps_msfw_cancel_membership_ids', true );
			$cancelled = is_array( $cancelled ) ? $cancelled : array();
			if ( ! in_array( $member_id, array_map( 'intval', $cancelled ), true ) ) {
				$cancelled[] = $member_id;
			}
			update_user_meta( $user_id, 'wps_msfw_cancel_membership_ids', $cancelled );
			wps_membership_update_meta_data( $member_id, 'member_status', 'cancelled' );

			$order_id = wps_membership_get_meta_data( $member_id, 'member_order_id', true );
			$sub_id   = $order_id ? wps_membership_get_meta_data( $order_id, 'wps_subscription_id', true ) : '';
			if ( $sub_id ) {
				wps_membership_update_meta_data( $sub_id, 'wps_subscription_status', 'cancelled' );
			}

			$still_active = false;
			foreach ( Mfw_Feature_Helper::get_user_memberships( $user_id ) as $item ) {
				if ( 'complete' === $item['status'] ) {
					$still_active = true;
				}
			}
			update_user_meta( $user_id, 'is_member', $still_active ? 'member' : '' );
		} elseif ( ! Mfw_Role_Based_Repository::revoke_level_from_user( $user_id, $record['level_id'], $user_id ) ) {
			return new WP_Error( 'mfw_cancel_failed', __( 'The membership could not be cancelled.', 'membership-for-woocommerce' ) );
		}

		$pending['outcome'] = 'cancelled';
		self::record( $user_id, $record, $pending );

		/**
		 * Fires after a member cancels through the survey.
		 *
		 * @since 3.2.0
		 * @param int   $user_id User id.
		 * @param array $record  Membership record.
		 * @param array $answer  Survey answer (reason, other, offer, outcome).
		 */
		do_action( 'wps_membership_cancelled_with_survey', $user_id, $record, $pending );

		return true;
	}

	/**
	 * Store the survey answer on the membership and in the log.
	 *
	 * @param int   $user_id User id.
	 * @param array $record  Record.
	 * @param array $answer  Answer.
	 */
	private static function record( $user_id, $record, $answer ) {
		unset( $answer['time'] );
		if ( 'purchase' === $record['mode'] ) {
			wps_membership_update_meta_data( $record['member_id'], 'mfw_cancel_survey', $answer );
		} else {
			update_user_meta( $user_id, 'mfw_cancel_survey_' . $record['ref'], $answer );
		}
		Mfw_Feature_Helper::log( $user_id, self::FEATURE, 'survey', $answer, $record['ref'] );
	}

	/* ------------------------------------------------------------------ *
	 * Coupon on next renewal.
	 * ------------------------------------------------------------------ */

	/**
	 * Apply a member's retention coupon when they renew/re-buy a membership.
	 *
	 * @param WC_Cart $cart Cart.
	 */
	public static function maybe_apply_retention_coupon( $cart ) {

		static $running = false;
		if ( $running || ( is_admin() && ! wp_doing_ajax() ) ) {
			return;
		}
		$running = true;
		$user_id = get_current_user_id();
		$codes   = $user_id ? get_user_meta( $user_id, self::COUPON_META, true ) : array();
		if ( empty( $codes ) || ! is_array( $codes ) || ! $cart ) {
			$running = false;
			return;
		}

		$has_membership = false;
		$default        = absint( get_option( 'wps_membership_default_product', 0 ) );
		foreach ( $cart->get_cart() as $item ) {
			if ( ! empty( $item['plan_id'] ) || ( $default && (int) $item['product_id'] === $default ) ) {
				$has_membership = true;
				break;
			}
		}
		if ( ! $has_membership ) {
			$running = false;
			return;
		}

		foreach ( $codes as $ref => $code ) {
			$coupon = new WC_Coupon( $code );
			if ( ! $coupon->get_id() || ( $coupon->get_usage_limit() && $coupon->get_usage_count() >= $coupon->get_usage_limit() ) ) {
				unset( $codes[ $ref ] );
				continue;
			}
			if ( ! $cart->has_discount( $code ) ) {
				$cart->apply_coupon( $code );
			}
			break;
		}
		update_user_meta( $user_id, self::COUPON_META, $codes );
		$running = false;
	}
}

Mfw_Feature_Cancel_Survey::init();
