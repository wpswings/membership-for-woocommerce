<?php
/**
 * The common functionality of the plugin.
 *
 * @link       https://wpswings.com/
 * @since      1.0.0
 *
 * @package    Membership_For_Woocommerce
 * @subpackage Membership_For_Woocommerce/common
 */

// Exit is accessed directly.
if ( ! defined( 'ABSPATH' ) ) {

	exit;
}

use Automattic\WooCommerce\Admin\BlockTemplates\BlockInterface;
use Automattic\WooCommerce\Admin\BlockTemplates\LayoutTemplateInterface;

/**
 * The common functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the common stylesheet and JavaScript.
 * namespace membership_for_woocommerce_common.
 *
 * @package    Membership_For_Woocommerce
 * @subpackage Membership_For_Woocommerce/common
 */
class Membership_For_Woocommerce_Common {
	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	/**
	 * Creating Instance of the global functions class.
	 *
	 * @var object
	 */
	public $global_class;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string $plugin_name       The name of the plugin.
	 * @param      string $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->version     = $version;
		$this->global_class = Membership_For_Woocommerce_Global_Functions::get();
	}

	/**
	 * Register the stylesheets for the common side of the site.
	 *
	 * @since    1.0.0
	 */
	public function mfw_common_enqueue_styles() {
		wp_enqueue_style( $this->plugin_name . 'common', MEMBERSHIP_FOR_WOOCOMMERCE_DIR_URL . 'common/css/membership-for-woocommerce-common.css', array(), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, 'all' );
	}

	/**
	 * Register the JavaScript for the common side of the site.
	 *
	 * @since    1.0.0
	 */
	public function mfw_common_enqueue_scripts() {
		wp_register_script( $this->plugin_name . 'common', MEMBERSHIP_FOR_WOOCOMMERCE_DIR_URL . 'common/js/membership-for-woocommerce-common.js', array( 'jquery' ), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, false );
		wp_localize_script(
			$this->plugin_name . 'common',
			'mfw_common_param',
			array(
				'ajaxurl'    => admin_url( 'admin-ajax.php' ),
				'nonce'      => wp_create_nonce( 'wps_common_ajax_nonce' ),
				'msg_error'  => esc_html__( 'Kindly enter a message before sending to the selected user', 'membership-for-woocommerce' ),
				'ajax_error' => esc_html__( 'Oops! Something went wrong. Please try again.', 'membership-for-woocommerce' ),
				'mail_error' => esc_html__( 'Kindly enter a valid email address.', 'membership-for-woocommerce' ),
				'check_nonce' => wp_create_nonce( 'auth_adv_nonce' ),
			)
		);
		wp_enqueue_script( $this->plugin_name . 'common' );
	}

	/**
	 * Ajax function for membership checkout.
	 *
	 * @return void
	 */
	public function wps_membership_checkout() {
		global $wp_session;
		// user is blocked.
		if ( ! $this->global_class->wps_mfw_is_user_block() ) {
			return;
		}

		check_ajax_referer( 'auth_adv_nonce', 'nonce' );

		$plan_id = isset( $_POST['plan_id'] ) ? absint( wp_unslash( $_POST['plan_id'] ) ) : 0;

		// The plan's identity, price and title are always read from the stored plan record,
		// never trusted from the request, and the plan must be published.
		if ( ! $plan_id || 'wps_cpt_membership' !== get_post_type( $plan_id ) || 'publish' !== get_post_status( $plan_id ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Invalid membership plan.', 'membership-for-woocommerce' ) ) );
		}

		$plan_price                     = wps_membership_get_meta_data( $plan_id, 'wps_membership_plan_price', true );
		$plan_title                     = get_the_title( $plan_id );
		$wps_membership_default_product = absint( get_option( 'wps_membership_default_product', '' ) );
		// Ensure Woo session/cart are initialized in this custom AJAX request.
		if ( function_exists( 'wc_load_cart' ) && ( ! WC()->cart ) ) {
			wc_load_cart(); // also initializes WC()->session.
		}

		// Make sure a customer session cookie exists (critical for new users / first request).
		WC()->session->set_customer_session_cookie( true );

		// Write to Woo session.
		WC()->session->set( 'plan_id', $plan_id );
		WC()->session->set( 'plan_title', $plan_title );
		WC()->session->set( 'plan_price', $plan_price );
		WC()->session->set( 'product_id', (int) $wps_membership_default_product );

		$cart_item_data = add_filter( 'woocommerce_add_cart_item_data', array( $this, 'add_membership_product_price_to_cart_item_data' ), 10, 2 );
		$redirect_url   = wc_get_cart_url();
		echo wp_json_encode( $redirect_url );
		wp_die();
	}

	/**
	 * WooCommerce add cart item data.
	 *
	 * @param array $cart_item_data cart item data.
	 * @param int   $product_id product id.
	 * @return array
	 */
	public function add_membership_product_price_to_cart_item_data( $cart_item_data, $product_id ) {

		global $wp_session;
		// user is blocked.
		if ( ! $this->global_class->wps_mfw_is_user_block() ) {
			return $cart_item_data;
		}

		$product = wc_get_product( $product_id );
		if ( $product ) {

			$cart_item_data['plan_price'] = $wp_session['plan_price'];
			$cart_item_data['plan_title'] = $wp_session['plan_title'];
		}

		/**
		 * Filter for get cart items.
		 *
		 * @since 1.0.0
		 */
		$cart_item_data = apply_filters( 'add_membership_product_price_to_cart_item_data', $cart_item_data );
		$wps_membership_default_product = get_option( 'wps_membership_default_product', '' );
		return $cart_item_data;
	}

	/**
	 * Callback function for file Upload and import.
	 */
	public function wps_membership_csv_file_upload() {

		if ( ! current_user_can( 'manage_options' ) ) {

			return false;
		}

		check_ajax_referer( 'plan-import-nonce', 'nonce' );
		if ( is_admin() || ( is_multisite() && is_super_admin() ) ) {

			include_once plugin_dir_path( __DIR__ ) . 'includes/class-membership-activity-helper.php';

			// Handling file upload using activity helper class..
			$activity_class = new Membership_Activity_Helper( 'csv-uploads', 'uploads' );
			// phpcs:disable
			$csv_file    = ! empty( $_FILES['file'] ) ? map_deep( wp_unslash( $_FILES['file'] ), 'sanitize_text_field' ) : ''; // phpcs:ignore

			// phpcs:enable
			$upload_file = $activity_class->do_upload( $csv_file, array( 'csv' ) );
			if ( ! current_user_can( 'edit_posts' ) ) {
				exit;
			}

			if ( $upload_file && ( true === $upload_file['result'] ) ) {

				$file_url = $upload_file['url'];
				$csv      = array_map( 'str_getcsv', file( $file_url ) );
				unset( $csv[0] ); // Removing first key after CSV data is converted to array.

				// Getting a formatted CSV data.
				$formatted_csv_data = $this->global_class->csv_data_map( $csv );

				// Getting all Product titles from woocommerce store.
				$all_prod_title = $this->global_class->all_prod_title();

				// Getting all Category titles from woocommerce store.
				$all_cat_title = $this->global_class->all_cat_title();

				$prd_check      = '';
				$cat_check      = '';
				$csv_prod_title = $this->global_class->csv_prod_title( $csv ); // Getting all product titles from csv.
				$csv_cate_title = $this->global_class->csv_cat_title( $csv ); // Getting all category titles from csv.
				if ( is_array( $csv_prod_title ) && is_array( $csv_cate_title ) ) {
					foreach ( $csv_prod_title as $csv_prod_title_key => $csv_prod_title_value ) {

						if ( in_array( $csv_prod_title_value, $all_prod_title, true ) ) {

							$prd_check = true;
						}
					}

					foreach ( $csv_cate_title as $csv_cate_title_key => $csv_cate_title_value ) {
						if ( in_array( $csv_cate_title_value, $all_cat_title, true ) ) {

							$cat_check = true;
						}
					}
				}

				$args = array(
					'post_type'   => 'wps_cpt_membership',
					'post_status' => array( 'publish' ),
					'numberposts' => -1,
				);

				$check          = '';
				$all_plan_array = array();
				$all_plans      = get_posts( $args );
				if ( ! empty( $all_plans ) && is_array( $all_plans ) ) {
					foreach ( $all_plans as $single_plan ) { // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited */

						array_push( $all_plan_array, $single_plan->post_title );
					}
				}

				// If product ids and category ids from csv match from those of woocommerce, then only import the file.
				if ( true === $prd_check || true === $cat_check ) {
					if ( ! empty( $formatted_csv_data ) && is_array( $formatted_csv_data ) ) {
						foreach ( $formatted_csv_data as $formatted_csv_data_key => $formatted_csv_data_value ) {

							if ( in_array( $formatted_csv_data_value['post_title'], (array) $all_plan_array ) ) {

								$formatted_csv_data_value['post_title'] = $formatted_csv_data_value['post_title'] . '-copied';
							}

							if ( ! empty( $formatted_csv_data_value['post_title'] ) ) {
								$plan_id = wp_insert_post(
									array(
										'post_type'    => 'wps_cpt_membership',
										'post_title'   => $formatted_csv_data_value['post_title'],
										'post_status'  => $formatted_csv_data_value['post_status'],
										'post_content' => $formatted_csv_data_value['post_content'],
									),
									true
								);

								wps_membership_update_meta_data( $plan_id, 'wps_membership_plan_price', $value['wps_membership_plan_price'] );
								wps_membership_update_meta_data( $plan_id, 'wps_membership_plan_name_access_type', $value['wps_membership_plan_name_access_type'] );
								wps_membership_update_meta_data( $plan_id, 'wps_membership_plan_duration', $value['wps_membership_plan_duration'] );
								wps_membership_update_meta_data( $plan_id, 'wps_membership_plan_duration_type', $value['wps_membership_plan_duration_type'] );
								wps_membership_update_meta_data( $plan_id, 'wps_membership_plan_recurring', $value['wps_membership_plan_recurring'] );
								wps_membership_update_meta_data( $plan_id, 'wps_membership_plan_access_type', $value['wps_membership_plan_access_type'] );
								wps_membership_update_meta_data( $plan_id, 'wps_membership_plan_time_duration', $value['wps_membership_plan_time_duration'] );
								wps_membership_update_meta_data( $plan_id, 'wps_membership_plan_time_duration_type', $value['wps_membership_plan_time_duration_type'] );
								wps_membership_update_meta_data( $plan_id, 'wps_membership_plan_offer_price_type', $value['wps_membership_plan_offer_price_type'] );
								wps_membership_update_meta_data( $plan_id, 'wps_memebership_plan_discount_price', $value['wps_memebership_plan_discount_price'] );
								wps_membership_update_meta_data( $plan_id, 'wps_memebership_plan_free_shipping', $value['wps_memebership_plan_free_shipping'] );
								wps_membership_update_meta_data( $plan_id, 'wps_membership_plan_target_ids', $value['wps_membership_plan_target_ids'] );
								wps_membership_update_meta_data( $plan_id, 'wps_membership_plan_target_categories', $value['wps_membership_plan_target_categories'] );
								wps_membership_update_meta_data( $plan_id, 'wps_set_maximum_product_purchase_limit', $value['wps_set_maximum_product_purchase_limit'] );
							}
						}
					}

					echo wp_json_encode(
						array(
							'status'   => 'success',
							'message'  => esc_html__( 'File Imported Successfully', 'membership-for-woocommerce' ),
							'redirect' => admin_url( 'edit.php?post_type=wps_cpt_membership' ),
						)
					);

				} else {

					echo wp_json_encode(
						array(
							'status'   => 'failed',
							'message'  => esc_html__( 'Something Went Wrong. Either Products or Categories are not available!', 'membership-for-woocommerce' ),
							'redirect' => admin_url( 'edit.php?post_type=wps_cpt_membership' ),
						)
					);
				}
			} else {

				echo wp_json_encode(
					array(
						'status'   => 'failed',
						'message'  => esc_html__( 'Invalid File type', 'membership-for-woocommerce' ),
						'redirect' => admin_url( 'edit.php?post_type=wps_cpt_membership' ),
					)
				);
			}
			wp_die();
		}
	}

	/**
	 * Function is used for the sending the track data
	 *
	 * @param bool $override is the bool value to override tracking value.
	 * @name wps_membership_mfw_wpswings_tracker_send_event
	 * @since 1.0.0
	 */
	public function wps_membership_mfw_wpswings_tracker_send_event( $override = false ) {
		require_once WC()->plugin_path() . '/includes/class-wc-tracker.php';

		$last_send = get_option( 'wpswings_tracker_last_send' );
		/**
		 * Filter send tracker.
		 *
		 * @since 1.0.0
		 */
		if ( ! apply_filters( 'wpswings_tracker_send_override', $override ) ) {
			// Send a maximum of once per week by default.
			$last_send = $this->wps_mfw_last_send_time();

			/**
			 * Filter to send last interval.
			 *
			 * @since 1.0.0
			 */
			if ( $last_send && $last_send > apply_filters( 'wpswings_tracker_last_send_interval', strtotime( '-1 week' ) ) ) {
				return;
			}
		} else {

			// Make sure there is at least a 1 hour delay between override sends, we don't want duplicate calls due to double clicking links.
			$last_send = $this->wps_mfw_last_send_time();
			if ( $last_send && $last_send > strtotime( '-1 hours' ) ) {
				return;
			}
		}
		// Update time first before sending to ensure it is set.
		update_option( 'wpswings_tracker_last_send', time() );
		$params = WC_Tracker::get_tracking_data();
		$params['extensions']['membership_for_woocommerce'] = array(
			'version' => MEMBERSHIP_FOR_WOOCOMMERCE_VERSION,
			'site_url' => home_url(),
			'membership_plans' => $this->wps_mfw_membership_plan_count(),
			'members_data' => $this->wps_mfw_membership_get_all_members(),
		);

		/**
		 * Filter tracker params.
		 *
		 * @since 1.0.0
		 */
		$params = apply_filters( 'wpswings_tracker_params', $params );

		$api_url = 'https://tracking.wpswings.com/wp-json/mps-route/v1/mps-testing-data/';

		$sucess = wp_safe_remote_post(
			$api_url,
			array(
				'method'      => 'POST',
				'body'        => wp_json_encode( $params ),
			)
		);
	}

	/**
	 * Get All number of Membership Plan
	 *
	 * @return int
	 * @since 2.0.1
	 */
	public function wps_mfw_membership_plan_count() {

		$args = array(
			'post_type'   => 'wps_cpt_membership',
			'post_status' => array( 'publish' ),
			'numberposts' => -1,
		);

		$tag_ids               = array();
		$all_posts             = get_posts( $args );
		$total_membership_plan = count( $all_posts );
		return $total_membership_plan;
	}

	 /**
	  * Function is used get all members details
	  *
	  * @name wps_mfw_membership_get_all_members
	  * @since 2.0.1
	  */
	public function wps_mfw_membership_get_all_members() {
		$membership_details = array();
		// Get all limited memberships.

		$args = array(
			'post_type'   => 'wps_cpt_members',
			'post_status' => array( 'private', 'draft', 'pending', 'publish', 'cancelled' ),
			'numberposts' => -1,
		);
		$delay_members = get_posts( $args );
		$all_posts     = get_posts( $args );
		if ( ! empty( $delay_members ) && is_array( $delay_members ) && count( $delay_members ) ) {

			$user_id        = '';
			$user_name     = '';
			$active_count  = 0;
			$pending_count = 0;
			$cancel_count  = 0;
			$expired_count = 0;
			$paused_count  = 0;
			foreach ( $delay_members as $member ) {

				$plan_obj = wps_membership_get_meta_data( $member->ID, 'plan_obj', true );
				$status   = wps_membership_get_meta_data( $member->ID, 'member_status', true );
				if ( 'complete' == $status ) {
					$active_count++;
					$membership_details['complete_membership'] = $active_count;
				} elseif ( 'pending' == $status ) {
					$pending_count++;
					$membership_details['pending_membership'] = $pending_count;
				} elseif ( 'cancelled' == $status ) {
					$cancel_count++;
					$membership_details['cancelled_membership'] = $cancel_count;
				} elseif ( 'expired' == $status ) {
					$expired_count++;
					$membership_details['expired_membership'] = $expired_count;
				} elseif ( 'paused' == $status ) {
					$paused_count++;
					$membership_details['paused_membership'] = $paused_count;
				}
			}
		}
		return $membership_details;
	}


	/**
	 * Get the updated time.
	 *
	 * @name wps_mfw_last_send_time
	 *
	 * @since 1.0.0
	 */
	public function wps_mfw_last_send_time() {

		/**
		 * Filter to send tracker.
		 *
		 * @since 1.0.0
		 */
		return apply_filters( 'wpswings_tracker_last_send_time', get_option( 'wpswings_tracker_last_send', false ) );
	}

	/**
	 * Membership status update according to subscription renewal.
	 *
	 * @param mixed $wps_new_order new order id.
	 * @param mixed $subscription_id subscription id.
	 * @param mixed $payment_method is the method for payment of subscription.
	 * @return void
	 */
	public function wps_membership_subscription_renewal( $wps_new_order, $subscription_id, $payment_method ) {

		$expiry_date       = '';
		$next_payment_date = wps_membership_get_meta_data( $subscription_id, 'wps_next_payment_date', true );
		$end_payment_date = wps_membership_get_meta_data( $subscription_id, 'wps_susbcription_end', true );
		if ( ! empty( $next_payment_date ) ) {

			$expiry_date = $next_payment_date;
		} elseif ( ! empty( $end_payment_date ) ) {

			$expiry_date = $end_payment_date;
		}

		$subscription     = get_post( $subscription_id );
		$parent_order_id  = $subscription->wps_parent_order;
		$order_status     = $wps_new_order->get_status();
		$order            = new WC_Order( $wps_new_order->get_id() );
		$order_status     = $order->status;
		if ( 'processing' == $order_status || 'complete' == $order_status ) {

			$order     = wc_get_order( $parent_order_id );
			$member_id = get_member_id_from_order( $order );
			if ( ! empty( $member_id ) ) {

				wps_membership_update_meta_data( $member_id, 'member_status', 'complete' );
				wps_membership_update_meta_data( $member_id, 'member_expiry', $expiry_date );
			}
		}

		if ( 'failed' == $order_status ) {

			$member_id = get_member_id_from_order( $order );
			if ( ! empty( $member_id ) ) {

				wps_membership_update_meta_data( $member_id, 'member_status', 'hold' );
				wps_membership_update_meta_data( $member_id, 'member_expiry', $expiry_date );
			}
		}
	}

	/**
	 * Remove add-on payment gateways from checkout page.
	 *
	 * @param mixed $order_id order id.
	 * @param mixed $old_status order old status.
	 * @param mixed $new_status order new status.
	 *
	 * @throws  Exception Error.
	 *
	 * @since 1.0.0
	 */
	public function wps_membership_woo_order_status_change_custom( $order_id, $old_status, $new_status ) {
		// user is blocked.
		if ( ! $this->global_class->wps_mfw_is_user_block() ) {
			return;
		}

		$order              = new WC_Order( $order_id );
		$order_data         = $order->get_data(); // The Order data.
		$billing_email      = $order_data['billing']['email'];
		$billing_first_name = $order_data['billing']['first_name'];
		$billing_last_name  = $order_data['billing']['last_name'];
		$billing_phone      = $order_data['billing']['phone'];
		$is_user_created    = get_option( 'wps_membership_create_user_after_payment', true );
		$_user = get_user_by( 'email', $billing_email );
		if ( ( $_user ) && ( 'processing' === $new_status || 'completed' === $new_status ) ) {

			// assign one time discount coupon.
			$wps_wpr_one_time_coupon_assignment = get_post_meta( $order_id, 'wps_wpr_one_time_coupon_assignment', true );
			if ( empty( $wps_wpr_one_time_coupon_assignment ) ) {

				$this->global_class->wps_msfw_assign_one_time_discount_coupon( $_user );
				update_post_meta( $order_id, 'wps_wpr_one_time_coupon_assignment', 'done' );
			}

			// send welcome mail.
			$wps_mfw_send_welcome_mail_once_check = get_post_meta( $order_id, 'wps_mfw_send_welcome_mail_once_check', true );
			if ( empty( $wps_mfw_send_welcome_mail_once_check ) ) {

				$this->global_class->wps_mfw_membership_welcome_mail( $_user->ID );
				update_post_meta( $order_id, 'wps_mfw_send_welcome_mail_once_check', 'done' );
			}
		}

		// If user exist, get the required details.

		$member_id = '';
		if ( ! empty( $order ) && null != $order->get_items() ) {
			foreach ( $order->get_items() as $item ) {

				$get_data      = $item->get_formatted_meta_data();
				$item_meta_data = $item->get_formatted_meta_data( '', true );
				foreach ( $item_meta_data as $mfw_key => $mfw_value ) {

					if ( '_member_id' == $mfw_value->display_key ) {
						$member_id = $mfw_value->value;
					}
				}
			}
		}

		$plan_obj    = wps_membership_get_meta_data( $member_id, 'plan_obj', true );
		$today_date  = gmdate( 'Y-m-d' );
		$access_type = '';
		// Save expiry date in post.
		if ( ! empty( $plan_obj ) ) {

			$access_type  = wps_membership_get_meta_data( $plan_obj['ID'], 'wps_membership_plan_access_type', true );
			$current_date = 0;
			if ( 'delay_type' == $access_type ) {

				$time_duration      = wps_membership_get_meta_data( $plan_obj['ID'], 'wps_membership_plan_time_duration', true );
				$time_duration_type = wps_membership_get_meta_data( $plan_obj['ID'], 'wps_membership_plan_time_duration_type', true );
				$current_date = gmdate( 'Y-m-d', strtotime( $today_date . ' + ' . $time_duration . ' ' . $time_duration_type ) );
				wps_membership_update_meta_data( $member_id, 'membership_delay_date', $current_date );
			}

			if ( 'lifetime' == $plan_obj['wps_membership_plan_name_access_type'] ) {

				wps_membership_update_meta_data( $member_id, 'member_expiry', 'Lifetime' );
			} elseif ( 'limited' == $plan_obj['wps_membership_plan_name_access_type'] ) {

				$duration    = $plan_obj['wps_membership_plan_duration'] . ' ' . $plan_obj['wps_membership_plan_duration_type'];
				$expiry_date = gmdate( strtotime( $current_date . $duration ) );
				if ( 'delay_type' == $access_type ) {

					$delay_duration = $time_duration . ' ' . $time_duration_type;
					$expiry_date    = gmdate( strtotime( $today_date . $duration ) );
					$date_exipary   = gmdate( 'Y-m-d', $expiry_date );
					$expiry_date    = strtotime( $date_exipary . $delay_duration );
				}
				wps_membership_update_meta_data( $member_id, 'member_expiry', $expiry_date );
			}
		}

		$is_processing = get_option( 'wps_membership_create_member_on_processing' );
		if ( 'on' === $is_processing ) {

			$tmp_order_st = 'processing';
			if ( 'processing' == $order->get_status() || 'completed' == $order->get_status() ) {

				$order_st = 'complete';
			} elseif ( 'on-hold' == $order->get_status() || 'refunded' == $order->get_status() || 'failed' == $order->get_status() ) {
				$order_st = 'hold';
			} elseif ( 'pending' == $order->get_status() || 'completed' == $order->get_status() ) {
				$order_st = 'pending';
			} elseif ( 'cancelled' == $order->get_status() ) {
				$order_st = 'cancelled';
			}
		} else {

			$tmp_order_st = 'completed';
			if ( 'completed' == $order->get_status() ) {

				$order_st = 'complete';
			} elseif ( 'on-hold' == $order->get_status() || 'refunded' == $order->get_status() || 'failed' == $order->get_status() ) {
				$order_st = 'hold';
			} elseif ( 'pending' == $order->get_status() || 'processing' == $order->get_status() ) {
				$order_st = 'pending';
			} elseif ( 'cancelled' == $order->get_status() ) {
				$order_st = 'cancelled';
			}
		}

		if ( 'delay_type' == $access_type ) {
			if ( $current_date >= $today_date && $tmp_order_st == $order->get_status() ) {

				wps_membership_update_meta_data( $member_id, 'member_status', 'pending' );
				if ( 'yes' == $plan_obj['wps_membership_subscription'] ) {

					$subscription_id = wps_membership_get_meta_data( $order_id, 'wps_subscription_id', true );
					if ( ! empty( $subscription_id ) ) {

						wps_membership_update_meta_data( $subscription_id, 'wps_subscription_status', 'pending' );
					}
				}
			}
		} else {

			wps_membership_update_meta_data( $member_id, 'member_status', $order_st );
			$subscription_id = wps_membership_get_meta_data( $order_id, 'wps_subscription_id', true );
			if ( 'complete' == $order_st ) {

				if ( ! $_user ) {
					if ( 'on' == $is_user_created ) {

						$website   = get_site_url();
						$user_name = $billing_first_name . '-' . wp_rand();
						$password  = wp_generate_password( 24 );
						$userdata = array(
							'user_login'   => $user_name,
							'user_url'     => $website,
							'user_pass'    => $password, // When creating an user, `user_pass` is expected.
							'user_email'   => $billing_email,
							'first_name'   => $billing_first_name,
							'last_name'    => $billing_last_name,
							'display_name' => $billing_first_name,
							'nickname'     => $billing_first_name,
						);

						$_user = wp_insert_user( $userdata );
						update_user_meta( $_user, 'user_created_by_membership', 'yes' );
						update_option( 'user_name', $user_name );
						if ( $_user ) {

							$user_id   = $_user;

							// send user id and password to the user.
							$this->global_class->wps_msfw_send_user_login_details_to_users( $user_id );

							$user_ob   = get_user_by( 'id', $user_id );
							$user_name = $user_ob->display_name;
							// assign one time discount coupon.
							$wps_wpr_one_time_coupon_assignment = get_post_meta( $order_id, 'wps_wpr_one_time_coupon_assignment', true );
							if ( empty( $wps_wpr_one_time_coupon_assignment ) ) {

								$this->global_class->wps_msfw_assign_one_time_discount_coupon( $_user );
								update_post_meta( $order_id, 'wps_wpr_one_time_coupon_assignment', 'done' );
							}

							// send welcome mail.
							$wps_mfw_send_welcome_mail_once_check = get_post_meta( $order_id, 'wps_mfw_send_welcome_mail_once_check', true );
							if ( empty( $wps_mfw_send_welcome_mail_once_check ) ) {

								$this->global_class->wps_mfw_membership_welcome_mail( $_user );
								update_post_meta( $order_id, 'wps_mfw_send_welcome_mail_once_check', 'done' );
							}
						}
					}
					if ( ! empty( $_user ) ) {

						$wps_membership_posts = $_user;
					} else {

						$wps_membership_posts = get_post_field( 'post_author', $member_id );
					}
				} elseif ( ! empty( $_user ) ) {

						$wps_membership_posts = $_user->ID;
				} else {

					$wps_membership_posts = get_post_field( 'post_author', $member_id );
				}

				update_user_meta( $wps_membership_posts, 'is_member', 'member' );
				wps_membership_update_meta_data( $member_id, 'wps_member_user', $wps_membership_posts );
				if ( isset( $plan_obj['wps_membership_subscription'] ) && 'yes' == $plan_obj['wps_membership_subscription'] ) {
					if ( ! empty( $subscription_id ) ) {

						wps_membership_update_meta_data( $subscription_id, 'wps_subscription_status', 'active' );
						wps_membership_update_meta_data( $subscription_id, 'wps_next_payment_date', $expiry_date );
						if ( ! empty( $plan_obj['wps_membership_subscription_expiry'] ) && ! empty( $plan_obj['ID'] ) ) {
							if ( function_exists( 'wps_sfw_susbcription_expiry_date' ) ) {

								$access_type = wps_membership_get_meta_data( $plan_obj['ID'], 'wps_membership_plan_access_type', true );
								$current_date = gmdate( 'Y-m-d' );
								if ( 'delay_type' == $access_type ) {

									$time_duration      = wps_membership_get_meta_data( $plan_obj['ID'], 'wps_membership_plan_time_duration', true );
									$time_duration_type = wps_membership_get_meta_data( $plan_obj['ID'], 'wps_membership_plan_time_duration_type', true );
									$current_date       = gmdate( 'Y-m-d', strtotime( $current_date . ' + ' . $time_duration . ' ' . $time_duration_type ) );
								}
								$current_time         = current_time( 'timestamp' );
								$wps_susbcription_end = wps_sfw_susbcription_expiry_date( $subscription_id, $current_time );
								wps_membership_update_meta_data( $subscription_id, 'wps_susbcription_end', $wps_susbcription_end );

							}
						} else {
							wps_membership_update_meta_data( $subscription_id, 'wps_susbcription_end', 0 );
						}
					}
				}
			} elseif ( ! empty( $subscription_id ) ) {

					wps_membership_update_meta_data( $subscription_id, 'wps_subscription_status', $order_st );
			}
		}
		wps_membership_update_meta_data( $member_id, 'billing_details_payment', wps_membership_get_meta_data( $order_id, '_payment_method', true ) );
	}

	/**
	 * Membership status update according to subscription renewal.
	 *
	 * @param mixed $subscription_id subscription id.
	 * @return void
	 */
	public function wps_membership_subscription_active_renewal( $subscription_id ) {

		$subscription    = get_post( $subscription_id );
		$parent_order_id = $subscription->wps_parent_order;
		$order           = wc_get_order( $parent_order_id );
		$member_id       = get_member_id_from_order( $order );
		if ( ! empty( $member_id ) ) {
			wps_membership_update_meta_data( $member_id, 'member_status', 'complete' );
		}
	}

	/**
	 * Membership status update according to subscription renewal.
	 *
	 * @param mixed $subscription_id subscription id.
	 * @return void
	 */
	public function wps_membership_subscription_on_hold_renewal( $subscription_id ) {
		$subscription    = get_post( $subscription_id );
		$parent_order_id = $subscription->wps_parent_order;
		$order           = wc_get_order( $parent_order_id );
		$member_id       = get_member_id_from_order( $order );
		if ( ! empty( $member_id ) ) {
			wps_membership_update_meta_data( $member_id, 'member_status', 'hold' );
		}
	}

	/**
	 * Membership status update according to subscription renewal.
	 *
	 * @param mixed $subscription_id subscription id.
	 * @return void
	 */
	public function wps_membership_subscription_expire( $subscription_id ) {
		$subscription    = get_post( $subscription_id );
		$parent_order_id = $subscription->wps_parent_order;
		$order           = wc_get_order( $parent_order_id );
		$member_id       = get_member_id_from_order( $order );
		if ( ! empty( $member_id ) ) {
			wps_membership_update_meta_data( $member_id, 'member_status', 'expired' );
		}
	}

	/**
	 * Update the option for settings from the multistep form.
	 *
	 * @name wps_membership_save_settings_filter
	 * @since 1.0.0
	 */
	public function wps_membership_save_settings_filter() {

		if ( ! current_user_can( 'manage_options' ) ) {

			return false;
		}

		check_ajax_referer( 'ajax-nonce', 'nonce' );

		$term_accpted = ! empty( $_POST['consetCheck'] ) ? sanitize_text_field( wp_unslash( $_POST['consetCheck'] ) ) : ' ';
		if ( ! empty( $term_accpted ) && 'yes' == $term_accpted ) {
			update_option( 'mfw_enable_tracking', 'on' );
		}
		// settings fields.
		$first_name = ! empty( $_POST['firstName'] ) ? sanitize_text_field( wp_unslash( $_POST['firstName'] ) ) : '';
		update_option( 'firstname', $first_name );

		$email = ! empty( $_POST['email'] ) ? sanitize_text_field( wp_unslash( $_POST['email'] ) ) : '';
		update_option( 'email', $email );

		$desc = ! empty( $_POST['desc'] ) ? sanitize_text_field( wp_unslash( $_POST['desc'] ) ) : '';
		update_option( 'desc', $desc );

		$age = ! empty( $_POST['age'] ) ? sanitize_text_field( wp_unslash( $_POST['age'] ) ) : '';
		update_option( 'age', $age );

		$first_checkbox = ! empty( $_POST['FirstCheckbox'] ) ? sanitize_text_field( wp_unslash( $_POST['FirstCheckbox'] ) ) : '';
		update_option( 'first_checkbox', $first_checkbox );

		$checked_first_switch = ! empty( $_POST['checkedA'] ) ? sanitize_text_field( wp_unslash( $_POST['checkedA'] ) ) : '';
		if ( ! empty( $checked_first_switch ) && 'true' == $checked_first_switch ) {
			update_option( 'wps_membership_enable_plugin', 'on' );
		}

		$mem_plan_amount = ! empty( $_POST['memPlanAmount'] ) ? sanitize_text_field( wp_unslash( $_POST['memPlanAmount'] ) ) : '';
		if ( 0 > $mem_plan_amount ) {
			$mem_plan_amount = 0;
		}
		update_option( 'Mem_Plan_Amount', $mem_plan_amount );

		$mem_plan_title = ! empty( $_POST['memPlanTitle'] ) ? sanitize_text_field( wp_unslash( $_POST['memPlanTitle'] ) ) : '';
		update_option( 'Mem_Plan_Title', $mem_plan_title );

		$mem_plan_product = ! empty( $_POST['memPlanProduct'] ) ? sanitize_text_field( wp_unslash( $_POST['memPlanProduct'] ) ) : '';
		update_option( 'Mem_Plan_Product', $mem_plan_product );

		if ( ! empty( $mem_plan_title ) || ! empty( $mem_plan_amount ) ) {

			$post_id = wp_insert_post(
				array(
					'post_type' => 'wps_cpt_membership',
					'post_title' => $mem_plan_title,
					'post_content' => '',
					'post_status' => 'publish',
					'meta_input' => array(
						'wps_membership_plan_price' => $mem_plan_amount,
					),
				)
			);
			$product_array = array();
			array_push( $product_array, $mem_plan_product );
			if ( is_array( $product_array ) ) {
				$post_data = ! empty( $product_array ) ? array_map( 'sanitize_text_field', wp_unslash( $product_array ) ) : '';
			}
			wps_membership_update_meta_data( $post_id, 'wps_membership_plan_target_ids', $post_data );
			wps_membership_update_meta_data( $post_id, 'wps_membership_plan_name_access_type', 'lifetime' );
		}

		update_option( 'mfw_mfw_plugin_standard_multistep_done', 'yes' );
		$license_code = ! empty( $_POST['licenseCode'] ) ? sanitize_text_field( wp_unslash( $_POST['licenseCode'] ) ) : '';
		if ( class_exists( 'Membership_For_Woocommerce_Pro_Common' ) ) {

			$mfwp_plugin_common = new Membership_For_Woocommerce_Pro_Common( '', '' );

			$wps_mfw_response = $mfwp_plugin_common->mfwp_membership_validate_license_key( $license_code );

			if ( is_wp_error( $wps_mfw_response ) ) {
				wp_send_json( 'license_could_not_be_verified' );
			} else {
				$wps_mfw_license_data = json_decode( wp_remote_retrieve_body( $wps_mfw_response ) );
				if ( isset( $wps_mfw_license_data->result ) && 'success' === $wps_mfw_license_data->result ) {

					global $wpdb;
					if ( is_multisite() ) {

						$blogids = $wpdb->get_col( "SELECT blog_id FROM $wpdb->blogs" );
						foreach ( $blogids as $blog_id ) {

							switch_to_blog( $blog_id );
							update_option( 'wps_mfwp_license_key', $license_code );
							update_option( 'wps_mfwp_license_check', true );
							restore_current_blog();
						}
					} else {
						update_option( 'wps_mfwp_license_key', $license_code );
						update_option( 'wps_mfwp_license_check', true );
					}
				}
			}
		}
		wp_send_json( 'yes' );
	}

	/**
	 * Undocumented function
	 *
	 * @param [type] $user_id is the id of new registered user.
	 * @return void
	 */
	public function wps_membership_sen_email_to_new_registered_user( $user_id ) {

		$this->global_class->wps_msfw_send_user_login_details_to_users( $user_id );
	}

	/**
	 * Delete the plain-text password that older versions stored in the options table.
	 *
	 * @return void
	 */
	public function wps_membership_delete_stored_password() {

		if ( false !== get_option( 'user_password' ) ) {
			delete_option( 'user_password' );
		}
	}


	/**
	 * Function to update status to cancel.
	 *
	 * @return void
	 */
	public function wps_membership_cancel_membership_count() {

		check_ajax_referer( 'wps_common_ajax_nonce', 'security' );

		$membership_id = isset( $_POST['membership_id'] ) ? absint( wp_unslash( $_POST['membership_id'] ) ) : 0;
		$user_id       = get_current_user_id();

		// The nonce is printed for every visitor, so check that this membership belongs to the user and can be cancelled.
		if ( ! $this->wps_mfw_user_owns_membership( $user_id, $membership_id )
			|| 'on' !== get_option( 'wps_membership_allow_cancel_membership' )
			|| 'complete' !== wps_membership_get_meta_data( $membership_id, 'member_status', true ) ) {

			wp_send_json_error( array( 'message' => esc_html__( 'This membership cannot be cancelled.', 'membership-for-woocommerce' ) ) );
		}

		// Update cancelled membership IDs.
		$cancelled_memberships = get_user_meta( $user_id, 'wps_msfw_cancel_membership_ids', true );
		$cancelled_memberships = ! empty( $cancelled_memberships ) && is_array( $cancelled_memberships ) ? $cancelled_memberships : array();

		if ( ! in_array( $membership_id, array_map( 'absint', $cancelled_memberships ), true ) ) {
			$cancelled_memberships[] = $membership_id; // append safely.
		}

		update_user_meta( $user_id, 'wps_msfw_cancel_membership_ids', $cancelled_memberships );
		wps_membership_update_meta_data( $membership_id, 'member_status', 'cancelled' );
		update_user_meta( $user_id, 'is_member', $this->global_class->wps_mfw_has_other_active_membership( $user_id, $membership_id ) ? 'member' : '' );

		// Cancel only the subscription linked to the membership's own order. The previous post ID can belong to anyone.
		$order_id        = wps_membership_get_meta_data( $membership_id, 'member_order_id', true );
		$subscription_id = $order_id ? wps_membership_get_meta_data( $order_id, 'wps_subscription_id', true ) : '';
		if ( ! empty( $subscription_id ) ) {

			wps_membership_update_meta_data( $subscription_id, 'wps_subscription_status', 'cancelled' );
		}

		wp_send_json_success();
	}

	/**
	 * Check whether a membership is assigned to the given user.
	 *
	 * @param int $user_id       User ID.
	 * @param int $membership_id Membership post ID.
	 * @return bool
	 */
	private function wps_mfw_user_owns_membership( $user_id, $membership_id ) {

		if ( ! $user_id || ! $membership_id || 'wps_cpt_members' !== get_post_type( $membership_id ) ) {
			return false;
		}

		$membership_ids = get_user_meta( $user_id, 'mfw_membership_id', true );
		return is_array( $membership_ids ) && in_array( (int) $membership_id, array_map( 'absint', $membership_ids ), true );
	}

	/**
	 * Get the plan titles of a user's active memberships (community groups are built per plan title).
	 *
	 * @param int $user_id User ID.
	 * @return array
	 */
	private function wps_mfw_get_community_titles( $user_id ) {

		$titles         = array();
		$membership_ids = get_user_meta( $user_id, 'mfw_membership_id', true );
		if ( ! empty( $membership_ids ) && is_array( $membership_ids ) ) {
			foreach ( $membership_ids as $membership_id ) {

				$plan = wps_membership_get_meta_data( $membership_id, 'plan_obj', true );
				if ( ! empty( $plan['post_title'] ) && 'complete' === wps_membership_get_meta_data( $membership_id, 'member_status', true ) ) {
					$titles[] = $plan['post_title'];
				}
			}
		}
		return $titles;
	}

	/**
	 * Check whether the current user may message another user: the community must be enabled
	 * and both users must have an active membership of the same plan, as in the community list.
	 *
	 * @param int $recipient_id Recipient user ID.
	 * @return bool
	 */
	private function wps_mfw_can_message_community_user( $recipient_id ) {

		$sender_id = get_current_user_id();
		if ( ! $sender_id || ! $recipient_id || 'on' !== get_option( 'wps_msfw_enable_to_show_members_community' ) ) {
			return false;
		}
		return (bool) array_intersect( $this->wps_mfw_get_community_titles( $sender_id ), $this->wps_mfw_get_community_titles( $recipient_id ) );
	}

	/**
	 * Handle stop notification settings (WhatsApp, SMS, Email) via AJAX.
	 *
	 * @return void
	 */
	public function wps_mfw_stop_notification() {

		check_ajax_referer( 'wps_common_ajax_nonce', 'nonce' );

		$type    = isset( $_POST['type'] ) ? sanitize_text_field( wp_unslash( $_POST['type'] ) ) : '';
		$stop    = ! empty( $_POST['stop'] ) ? sanitize_text_field( wp_unslash( $_POST['stop'] ) ) : 'no';
		$user_id = get_current_user_id();

		$type_meta_map = array(
			'whatsapp' => array(
				'meta_key' => 'wps_mfw_stop_whatsapp',
				'label'    => 'WhatsApp',
			),
			'sms' => array(
				'meta_key' => 'wps_mfw_stop_sms',
				'label'    => 'SMS',
			),
			'email' => array(
				'meta_key' => 'wps_mfw_email_sms',
				'label'    => 'Email',
			),
		);

		if ( ! isset( $type_meta_map[ $type ] ) ) {

			wp_send_json_error( esc_html__( 'Invalid notification type.', 'membership-for-woocommerce' ) );
			wp_die();
		}

		$meta_key = $type_meta_map[ $type ]['meta_key'];
		$label    = $type_meta_map[ $type ]['label'];

		update_user_meta( $user_id, $meta_key, $stop );

		$response = array(
			'result' => ( 'yes' === $stop ),
			'msg'    => sprintf(
				/* translators: %s: Notification type */
				esc_html__( '%1$s notification %2$s successfully!', 'membership-for-woocommerce' ),
				esc_html( $label ),
				( 'yes' === $stop ) ? esc_html__( 'deactivated', 'membership-for-woocommerce' ) : esc_html__( 'activated', 'membership-for-woocommerce' )
			),
		);

		wp_send_json( $response );
		wp_die();
	}

	/**
	 * This function is used to send sms to community users.
	 *
	 * @return void
	 */
	public function wps_mfw_send_sms_community_user() {

		check_ajax_referer( 'wps_common_ajax_nonce', 'nonce' );
		$user_id  = ! empty( $_POST['user_id'] ) ? absint( wp_unslash( $_POST['user_id'] ) ) : 0;
		$message  = ! empty( $_POST['message'] ) ? sanitize_text_field( wp_unslash( $_POST['message'] ) ) : esc_html__( 'You have received a message from a member of your community', 'membership-for-woocommerce' );
		if ( $this->wps_mfw_can_message_community_user( $user_id ) ) {

			$response = $this->wps_mfw_send_sms_community_members( $user_id, $message );
		} else {

			$response = array(
				'result' => false,
				'msg'    => esc_html__( 'Invalid user!.', 'membership-for-woocommerce' ),
			);
		}
		wp_send_json( $response );
		wp_die();
	}

	/**
	 * Send SMS to a community member about earning or redeeming points.
	 *
	 * @param int    $user_id User ID.
	 * @param string $message Message content.
	 * @return object
	 */
	public function wps_mfw_send_sms_community_members( $user_id, $message ) {

		$response              = array(
			'result' => false,
			'msg'    => esc_html__( 'The admin has not activated this feature yet.', 'membership-for-woocommerce' ),
		);
		$enable_community      = get_option( 'wps_msfw_enable_to_show_members_community' );
		$enable_sms_between    = get_option( 'wps_wpr_enable_sms_btw_comm_user' );
		if ( 'on' === $enable_community && 'on' === $enable_sms_between ) {

			// Get SMS integration settings.
			$sid       = get_option( 'wps_wpr_sms_account_sid', '' );
			$auth      = get_option( 'wps_wpr_sms_auth_token', '' );
			$twilio_id = get_option( 'wps_wpr_sms_twilio_num_id', '' );
			if ( ! empty( $sid ) && ! empty( $auth ) && ! empty( $twilio_id ) ) {

				// Get user's phone number and prepend country code.
				$country_name = get_user_meta( $user_id, 'billing_country', true );
				$phone        = get_user_meta( $user_id, 'billing_phone', true );
				$country_code = $this->global_class->get_country_code_by_name( $country_name );
				if ( ! empty( $phone ) && ! empty( $country_code ) ) {
					$to = '+' . $country_code . $phone;

					// Send SMS using Twilio.
					$url       = "https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json";
					$curl_data = array(
						'From' => $twilio_id,
						'To'   => $to,
						'Body' => $message,
					);

					$ch = curl_init();
					curl_setopt( $ch, CURLOPT_URL, $url );
					curl_setopt( $ch, CURLOPT_RETURNTRANSFER, true );
					curl_setopt( $ch, CURLOPT_TIMEOUT, 30 );
					curl_setopt( $ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC );
					curl_setopt( $ch, CURLOPT_USERPWD, "{$sid}:{$auth}" );
					curl_setopt( $ch, CURLOPT_POSTFIELDS, http_build_query( $curl_data ) );

					$curl_response = curl_exec( $ch );
					$http_code     = curl_getinfo( $ch, CURLINFO_HTTP_CODE );
					curl_close( $ch );

					if ( 201 === $http_code ) {

						$response['result'] = true;
						$response['msg']    = esc_html__( 'SMS sent successfully.', 'membership-for-woocommerce' );
					} else {
						$response['msg'] = esc_html__( 'Failed to send SMS.', 'membership-for-woocommerce' );
					}
				} else {
					$response['msg'] = esc_html__( 'User phone number or country code is missing.', 'membership-for-woocommerce' );
				}
			} else {
				$response['msg'] = esc_html__( 'SMS service is not properly configured.', 'membership-for-woocommerce' );
			}
		}
		return $response;
	}

	/**
	 * Undocumented function.
	 *
	 * @return void
	 */
	public function wps_mfw_send_mail_to_community_users() {

		check_ajax_referer( 'wps_common_ajax_nonce', 'nonce' );

		$current_user_id  = get_current_user_id();
		$current_user_obj = get_user_by( 'id', $current_user_id );
		$user_name        = ! empty( $user_name ) ? $current_user_obj->display_name : $current_user_obj->user_nicename;
		$user_email       = ! empty( $_POST['user_email'] ) ? sanitize_email( wp_unslash( $_POST['user_email'] ) ) : '';
		$messages         = ! empty( $_POST['messages'] ) ? sanitize_textarea_field( wp_unslash( $_POST['messages'] ) ) : '';

		// Basic validation.
		if ( empty( $user_email ) || ! is_email( $user_email ) ) {
			wp_send_json(
				array(
					'msg' => esc_html__( 'Please provide a valid email address.', 'membership-for-woocommerce' ),
				)
			);
			wp_die();
		}

		if ( empty( $messages ) ) {
			wp_send_json(
				array(
					'msg' => esc_html__( 'Message content cannot be empty.', 'membership-for-woocommerce' ),
				)
			);
			wp_die();
		}

		$user = get_user_by( 'email', $user_email );

		// Same response for unknown users and non-community members, so accounts cannot be enumerated.
		if ( ! $user || ! $this->wps_mfw_can_message_community_user( $user->ID ) ) {
			wp_send_json(
				array(
					'msg' => esc_html__( 'You can only message members of your community.', 'membership-for-woocommerce' ),
				)
			);
			wp_die();
		}

		$subject = esc_html__( '📩 You’ve Received a New Message from the Community Team', 'membership-for-woocommerce' );
		$headers = array( 'Content-Type: text/html; charset=UTF-8' );

		$email_body =
			'<div style="background-color:#f7f7f7; padding: 30px 15px; font-family: Arial, sans-serif;">'
			. '<table align="center" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px; background:#ffffff; border-radius:8px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,0.05);">'
			. '<tr>'
			. '<td style="background-color:#0073aa; color:#ffffff; padding:20px 30px; text-align:center; font-size:20px; font-weight:bold;">'
			. esc_html__( 'Membership Community Team Message', 'membership-for-woocommerce' )
			. '</td>'
			. '</tr>'
			. '<tr>'
			. '<td style="padding: 30px; color:#333; font-size: 15px;">'
			. '<p style="margin:0 0 10px;">' . /* translators: %s: Notification type */ sprintf( esc_html__( 'Hi %s,', 'membership-for-woocommerce' ), '<strong>' . esc_html( $user->display_name ) . '</strong>' ) . '</p>'
			. '<p style="margin:0 0 20px;">' . esc_html__( 'You have received a new message from the community team:', 'membership-for-woocommerce' ) . '</p>'
			. '<div style="padding:15px 20px; background:#f0f8ff; border-left:4px solid #0073aa; font-style:italic; color:#444;">'
			. nl2br( esc_html( $messages ) )
			. '</div>'
			. '<p style="margin: 30px 0 0;">' . esc_html__( 'Warm regards,', 'membership-for-woocommerce' ) . '<br><strong>' . /* translators: %s: Notification type */ sprintf( esc_html__( '%s From The Membership Community', 'membership-for-woocommerce' ), $user_name ) . '</strong></p>'
			. '</td>'
			. '</tr>'
			. '<tr>'
			. '<td style="background:#f0f0f0; color:#999; font-size:13px; text-align:center; padding:15px;">'
			. '&copy; ' . esc_html( gmdate( 'Y' ) ) . ' ' . esc_html__( 'Your Company. All rights reserved.', 'membership-for-woocommerce' )
			. '</td>'
			. '</tr>'
			. '</table>'
			. '</div>';

		// Send email.
		$mail_sent = wp_mail( $user_email, $subject, $email_body, $headers );

		if ( $mail_sent ) {
			wp_send_json(
				array(
					'result' => true,
					/* translators: %s: Notification type */
					'msg' => sprintf( esc_html__( 'Email sent successfully to %s.', 'membership-for-woocommerce' ), esc_html( $user_email ) ),
				)
			);
		} else {
			wp_send_json(
				array(
					'msg' => esc_html__( 'Failed to send email. Please try again later.', 'membership-for-woocommerce' ),
				)
			);
		}

		wp_die();
	}
}
