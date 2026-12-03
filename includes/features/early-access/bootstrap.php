<?php
/**
 * WPS-8540 — Early Access / Pre-sale for Members.
 *
 * Selected products can be bought by eligible members before their public launch date.
 * Everyone else sees "Coming soon" (or nothing, if hidden) and cannot add the product to
 * the cart through any path: product page, AJAX, Store API (block cart/checkout) or REST.
 *
 * @package    Membership_For_Woocommerce
 * @subpackage Membership_For_Woocommerce/includes/features/early-access
 * @since      3.2.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Early access feature.
 */
class Mfw_Feature_Early_Access {

	const META_ENABLED   = '_mfw_ea_enabled';
	const META_LAUNCH    = '_mfw_ea_launch';
	const META_PLANS     = '_mfw_ea_plans';
	const META_HIDE      = '_mfw_ea_hide';
	const META_COUNTDOWN = '_mfw_ea_countdown';
	const META_NOTIFIED  = '_mfw_ea_notified';
	const NOTIFY_HOOK    = 'mfw_early_access_notify';

	/**
	 * Per-request cache of product id => allowed.
	 *
	 * @var array
	 */
	private static $allowed = array();

	/**
	 * Per-request cache of user id => hidden product ids.
	 *
	 * @var array
	 */
	private static $hidden = array();

	/**
	 * Boot.
	 */
	public static function init() {

		add_filter( 'mfw_feature_settings_sections', array( __CLASS__, 'settings' ) );
		add_action( self::NOTIFY_HOOK, array( __CLASS__, 'notify_batch' ), 10, 2 );

		if ( ! Mfw_Feature_Helper::enabled( 'mfw_ea_enable' ) ) {
			return;
		}

		// Admin.
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_metabox' ) );
		add_action( 'woocommerce_process_product_meta', array( __CLASS__, 'save_metabox' ), 20 );

		// Purchase blocking (classic, AJAX, Store API, REST all go through these).
		add_filter( 'woocommerce_is_purchasable', array( __CLASS__, 'is_purchasable' ), 20, 2 );
		add_filter( 'woocommerce_variation_is_purchasable', array( __CLASS__, 'is_purchasable' ), 20, 2 );
		add_filter( 'woocommerce_add_to_cart_validation', array( __CLASS__, 'validate_add_to_cart' ), 20, 3 );
		add_action( 'woocommerce_check_cart_items', array( __CLASS__, 'check_cart_items' ) );
		add_action( 'woocommerce_store_api_validate_cart_item', array( __CLASS__, 'validate_store_api_item' ), 10, 2 );

		// Hiding.
		add_action( 'pre_get_posts', array( __CLASS__, 'hide_from_queries' ) );
		add_filter( 'woocommerce_product_is_visible', array( __CLASS__, 'product_is_visible' ), 20, 2 );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_404' ) );

		// Product page notice + countdown.
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'render_notice' ), 29 );
		add_filter( 'render_block_woocommerce/add-to-cart-form', array( __CLASS__, 'prepend_notice_block' ), 10, 2 );
	}

	/**
	 * Settings section.
	 *
	 * @param array $sections Sections.
	 * @return array
	 */
	public static function settings( $sections ) {
		$sections['early_access'] = array(
			'title'       => __( 'Early Access', 'membership-for-woocommerce' ),
			'description' => __( 'Let members buy selected products before their public launch. Configure each product in its "Member Early Access" box. Dates use the site timezone.', 'membership-for-woocommerce' ),
			'fields'      => array(
				array(
					'id'      => 'mfw_ea_enable',
					'type'    => 'checkbox',
					'label'   => __( 'Enable early access', 'membership-for-woocommerce' ),
					'default' => 'no',
				),
				array(
					'id'      => 'mfw_ea_public_text',
					'type'    => 'text',
					'label'   => __( 'Notice for non-members', 'membership-for-woocommerce' ),
					'desc'    => __( '{date} is replaced by the launch date.', 'membership-for-woocommerce' ),
					'default' => __( 'Coming soon for the public on {date}. Members can buy it now.', 'membership-for-woocommerce' ),
				),
				array(
					'id'      => 'mfw_ea_member_text',
					'type'    => 'text',
					'label'   => __( 'Notice for eligible members', 'membership-for-woocommerce' ),
					'default' => __( 'Member early access — public launch on {date}.', 'membership-for-woocommerce' ),
				),
				array(
					'id'      => 'mfw_ea_join_text',
					'type'    => 'text',
					'label'   => __( 'Join button text', 'membership-for-woocommerce' ),
					'default' => __( 'Become a member', 'membership-for-woocommerce' ),
				),
				array(
					'id'      => 'mfw_ea_email_subject',
					'type'    => 'text',
					'label'   => __( 'Early access email — subject', 'membership-for-woocommerce' ),
					'default' => __( 'Members first: {product} is available to you now', 'membership-for-woocommerce' ),
				),
				array(
					'id'      => 'mfw_ea_email_body',
					'type'    => 'editor',
					'label'   => __( 'Early access email — body', 'membership-for-woocommerce' ),
					'desc'    => __( 'Tags: {name}, {product}, {product_url}, {date}, {plan}, {site_name}', 'membership-for-woocommerce' ),
					'default' => __( "Hi {name},\n\nAs a member you can buy {product} before everyone else. Public launch: {date}.\n\n{product_url}", 'membership-for-woocommerce' ),
				),
			),
		);
		return $sections;
	}

	/* ------------------------------------------------------------------ *
	 * Rules.
	 * ------------------------------------------------------------------ */

	/**
	 * Parent product id for variations.
	 *
	 * @param WC_Product|int $product Product or id.
	 * @return int
	 */
	private static function root_id( $product ) {
		$product = is_numeric( $product ) ? wc_get_product( $product ) : $product;
		if ( ! $product instanceof WC_Product ) {
			return 0;
		}
		return $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
	}

	/**
	 * Early access config for a product, or null when not in an active pre-sale.
	 *
	 * @param int $product_id Root product id.
	 * @return array|null launch (UTC ts), plans[], hide, countdown.
	 */
	public static function config( $product_id ) {
		if ( ! $product_id || 'yes' !== get_post_meta( $product_id, self::META_ENABLED, true ) ) {
			return null;
		}
		$launch = (int) get_post_meta( $product_id, self::META_LAUNCH, true );
		if ( $launch <= time() ) {
			return null; // Launched: normal product.
		}
		return array(
			'launch'    => $launch,
			'plans'     => array_filter( (array) get_post_meta( $product_id, self::META_PLANS, true ) ),
			'hide'      => 'yes' === get_post_meta( $product_id, self::META_HIDE, true ),
			'countdown' => 'yes' === get_post_meta( $product_id, self::META_COUNTDOWN, true ),
		);
	}

	/**
	 * Whether the current user may buy a product now.
	 *
	 * @param int $product_id Root product id.
	 * @param int $user_id    Optional user id (default current).
	 * @return bool
	 */
	public static function user_allowed( $product_id, $user_id = null ) {
		$user_id = null === $user_id ? get_current_user_id() : (int) $user_id;
		$key     = $product_id . ':' . $user_id;
		if ( isset( self::$allowed[ $key ] ) ) {
			return self::$allowed[ $key ];
		}
		$config = self::config( $product_id );
		if ( ! $config ) {
			$allowed = true;
		} else {
			$allowed = $user_id && ( user_can( $user_id, 'manage_woocommerce' ) || Mfw_Feature_Helper::is_active_member( $user_id, $config['plans'] ) );
		}

		/**
		 * Filters early-access eligibility.
		 *
		 * @since 3.2.0
		 * @param bool  $allowed    Allowed.
		 * @param int   $product_id Product id.
		 * @param int   $user_id    User id.
		 * @param array $config     Config (null after launch).
		 */
		self::$allowed[ $key ] = (bool) apply_filters( 'wps_membership_early_access_allowed', $allowed, $product_id, $user_id, $config );
		return self::$allowed[ $key ];
	}

	/**
	 * Launch date in the site timezone.
	 *
	 * @param int $timestamp UTC timestamp.
	 * @return string
	 */
	public static function format_date( $timestamp ) {
		return wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp );
	}

	/**
	 * Product ids hidden from the current visitor.
	 *
	 * @return int[]
	 */
	public static function hidden_ids() {
		$user_id = get_current_user_id();
		if ( isset( self::$hidden[ $user_id ] ) ) {
			return self::$hidden[ $user_id ];
		}
		global $wpdb;
		$candidates = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT h.post_id FROM {$wpdb->postmeta} h
				INNER JOIN {$wpdb->postmeta} e ON e.post_id = h.post_id AND e.meta_key = %s AND e.meta_value = 'yes'
				INNER JOIN {$wpdb->postmeta} l ON l.post_id = h.post_id AND l.meta_key = %s AND CAST(l.meta_value AS UNSIGNED) > %d
				WHERE h.meta_key = %s AND h.meta_value = 'yes'",
				self::META_ENABLED,
				self::META_LAUNCH,
				time(),
				self::META_HIDE
			)
		);
		$ids        = array();
		foreach ( $candidates as $id ) {
			if ( ! self::user_allowed( (int) $id ) ) {
				$ids[] = (int) $id;
			}
		}
		self::$hidden[ $user_id ] = $ids;
		return $ids;
	}

	/* ------------------------------------------------------------------ *
	 * Purchase blocking.
	 * ------------------------------------------------------------------ */

	/**
	 * Not purchasable for ineligible visitors during the pre-sale.
	 *
	 * @param bool       $purchasable Purchasable.
	 * @param WC_Product $product     Product.
	 * @return bool
	 */
	public static function is_purchasable( $purchasable, $product ) {
		if ( ! $purchasable ) {
			return $purchasable;
		}
		return self::user_allowed( self::root_id( $product ) );
	}

	/**
	 * Add-to-cart validation (belt and braces).
	 *
	 * @param bool $passed     Passed.
	 * @param int  $product_id Product id.
	 * @param int  $qty        Quantity.
	 * @return bool
	 */
	public static function validate_add_to_cart( $passed, $product_id, $qty = 1 ) {
		$root = self::root_id( $product_id );
		if ( $passed && ! self::user_allowed( $root ) ) {
			$config = self::config( $root );
			/* translators: %s: launch date */
			wc_add_notice( sprintf( __( 'This product is available to members only until %s.', 'membership-for-woocommerce' ), self::format_date( $config['launch'] ) ), 'error' );
			return false;
		}
		return $passed;
	}

	/**
	 * Remove ineligible items already in the cart (e.g. membership expired meanwhile).
	 */
	public static function check_cart_items() {
		if ( ! WC()->cart ) {
			return;
		}
		foreach ( WC()->cart->get_cart() as $key => $item ) {
			$root = self::root_id( isset( $item['data'] ) ? $item['data'] : $item['product_id'] );
			if ( ! self::user_allowed( $root ) ) {
				WC()->cart->remove_cart_item( $key );
				/* translators: %s: product name */
				wc_add_notice( sprintf( __( '%s is available to members only before its launch and was removed from your cart.', 'membership-for-woocommerce' ), get_the_title( $root ) ), 'error' );
			}
		}
	}

	/**
	 * Store API (block cart/checkout) validation.
	 *
	 * @param WC_Product $product   Product.
	 * @param array      $cart_item Cart item.
	 * @throws \Automattic\WooCommerce\StoreApi\Exceptions\RouteException When not allowed.
	 */
	public static function validate_store_api_item( $product, $cart_item ) {
		$root = self::root_id( $product );
		if ( ! self::user_allowed( $root ) && class_exists( '\Automattic\WooCommerce\StoreApi\Exceptions\RouteException' ) ) {
			throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException(
				'mfw_early_access',
				esc_html__( 'This product is available to members only before its launch.', 'membership-for-woocommerce' ),
				403
			);
		}
	}

	/* ------------------------------------------------------------------ *
	 * Hiding.
	 * ------------------------------------------------------------------ */

	/**
	 * Exclude hidden pre-sale products from product queries (shop, blocks, Store API).
	 *
	 * @param WP_Query $query Query.
	 */
	public static function hide_from_queries( $query ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}
		$types = (array) $query->get( 'post_type' );
		if ( ! array_intersect( array( 'product', 'product_variation', 'any' ), $types ) && ! $query->is_post_type_archive( 'product' ) && ! $query->is_tax( get_object_taxonomies( 'product' ) ) && ! $query->is_search() ) {
			return;
		}
		if ( $query->is_singular() ) {
			return;
		}
		$hidden = self::hidden_ids();
		if ( $hidden ) {
			$query->set( 'post__not_in', array_merge( (array) $query->get( 'post__not_in' ), $hidden ) );
		}
	}

	/**
	 * Hide from loops that check visibility.
	 *
	 * @param bool $visible    Visible.
	 * @param int  $product_id Product id.
	 * @return bool
	 */
	public static function product_is_visible( $visible, $product_id ) {
		return $visible && ! in_array( (int) $product_id, self::hidden_ids(), true );
	}

	/**
	 * Hidden product page → 404 for ineligible visitors.
	 */
	public static function maybe_404() {
		if ( is_singular( 'product' ) && in_array( (int) get_queried_object_id(), self::hidden_ids(), true ) ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
		}
	}

	/* ------------------------------------------------------------------ *
	 * Product page.
	 * ------------------------------------------------------------------ */

	/**
	 * Notice HTML for a product.
	 *
	 * @param int $product_id Product id.
	 * @return string
	 */
	public static function notice_html( $product_id ) {
		$config = self::config( $product_id );
		if ( ! $config ) {
			return '';
		}
		$allowed = self::user_allowed( $product_id );
		$text    = $allowed
			? get_option( 'mfw_ea_member_text', __( 'Member early access — public launch on {date}.', 'membership-for-woocommerce' ) )
			: get_option( 'mfw_ea_public_text', __( 'Coming soon for the public on {date}. Members can buy it now.', 'membership-for-woocommerce' ) );

		ob_start();
		Mfw_Feature_Helper::template(
			'early-access/views/notice.php',
			array(
				'text'      => str_replace( '{date}', self::format_date( $config['launch'] ), $text ),
				'allowed'   => $allowed,
				'launch'    => $config['launch'],
				'countdown' => $config['countdown'],
				'join_url'  => self::join_url( $config['plans'] ),
				'join_text' => get_option( 'mfw_ea_join_text', __( 'Become a member', 'membership-for-woocommerce' ) ),
			)
		);
		if ( $config['countdown'] ) {
			wp_enqueue_script( 'mfw-early-access', plugin_dir_url( __FILE__ ) . 'assets/countdown.js', array(), '3.2.0', true );
		}
		return (string) ob_get_clean();
	}

	/**
	 * Join CTA URL.
	 *
	 * @param string[] $plans Eligible plan keys.
	 * @return string
	 */
	private static function join_url( $plans ) {
		if ( 1 === count( $plans ) ) {
			return Mfw_Feature_Helper::plan_purchase_url( reset( $plans ) );
		}
		$page = get_option( 'wps_membership_default_plans_page', '' );
		return $page ? get_permalink( $page ) : home_url( '/' );
	}

	/**
	 * Classic single product template.
	 */
	public static function render_notice() {
		global $product;
		if ( $product instanceof WC_Product ) {
			echo self::notice_html( $product->get_id() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the template.
		}
	}

	/**
	 * Block themes: show the notice above the add-to-cart form block.
	 *
	 * @param string $content Block HTML.
	 * @param array  $block   Block.
	 * @return string
	 */
	public static function prepend_notice_block( $content, $block ) {
		$id = get_the_ID();
		return $id && 'product' === get_post_type( $id ) ? self::notice_html( $id ) . $content : $content;
	}

	/* ------------------------------------------------------------------ *
	 * Admin metabox.
	 * ------------------------------------------------------------------ */

	/**
	 * Register the metabox.
	 */
	public static function add_metabox() {
		add_meta_box( 'mfw-early-access', __( 'Member Early Access', 'membership-for-woocommerce' ), array( __CLASS__, 'render_metabox' ), 'product', 'side', 'default' );
	}

	/**
	 * Metabox UI.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function render_metabox( $post ) {
		$launch = (int) get_post_meta( $post->ID, self::META_LAUNCH, true );
		Mfw_Feature_Helper::template(
			'early-access/views/metabox.php',
			array(
				'enabled'   => 'yes' === get_post_meta( $post->ID, self::META_ENABLED, true ),
				'launch'    => $launch ? wp_date( 'Y-m-d\TH:i', $launch ) : '',
				'selected'  => (array) get_post_meta( $post->ID, self::META_PLANS, true ),
				'hide'      => 'yes' === get_post_meta( $post->ID, self::META_HIDE, true ),
				'countdown' => 'yes' === get_post_meta( $post->ID, self::META_COUNTDOWN, true ),
				'notified'  => (int) get_post_meta( $post->ID, self::META_NOTIFIED, true ),
				'plans'     => Mfw_Feature_Helper::get_plan_options(),
			)
		);
	}

	/**
	 * Save the metabox (WooCommerce verifies its own product nonce before this hook).
	 *
	 * @param int $post_id Product id.
	 */
	public static function save_metabox( $post_id ) {

		if ( ! isset( $_POST['mfw_ea_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['mfw_ea_nonce'] ) ), 'mfw_ea_save' ) || ! current_user_can( 'edit_product', $post_id ) ) {
			return;
		}

		$enabled = ! empty( $_POST['mfw_ea_enabled'] );
		$raw     = isset( $_POST['mfw_ea_launch'] ) ? sanitize_text_field( wp_unslash( $_POST['mfw_ea_launch'] ) ) : '';
		$launch  = 0;
		if ( $raw ) {
			$date   = date_create_immutable( $raw, wp_timezone() );
			$launch = $date ? $date->getTimestamp() : 0;
		}
		$plans = isset( $_POST['mfw_ea_plans'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['mfw_ea_plans'] ) ) : array();
		$plans = array_values( array_intersect( $plans, array_keys( Mfw_Feature_Helper::get_plan_options() ) ) );

		update_post_meta( $post_id, self::META_ENABLED, $enabled && $launch ? 'yes' : 'no' );
		update_post_meta( $post_id, self::META_LAUNCH, $launch );
		update_post_meta( $post_id, self::META_PLANS, $plans );
		update_post_meta( $post_id, self::META_HIDE, ! empty( $_POST['mfw_ea_hide'] ) ? 'yes' : 'no' );
		update_post_meta( $post_id, self::META_COUNTDOWN, ! empty( $_POST['mfw_ea_countdown'] ) ? 'yes' : 'no' );

		if ( $enabled && $launch > time() && ! empty( $_POST['mfw_ea_notify'] ) && 'publish' === get_post_status( $post_id ) ) {
			self::start_notify( $post_id );
		}
	}

	/* ------------------------------------------------------------------ *
	 * Notification email.
	 * ------------------------------------------------------------------ */

	/**
	 * Queue the "early access is open" email to eligible members.
	 *
	 * @param int $product_id Product id.
	 */
	public static function start_notify( $product_id ) {
		update_post_meta( $product_id, self::META_NOTIFIED, time() );
		Mfw_Feature_Helper::schedule( self::NOTIFY_HOOK, time() + 5, array( $product_id, 0 ) );
	}

	/**
	 * Candidate user ids (members of the active mode).
	 *
	 * @param int $page   Page index.
	 * @param int $number Page size.
	 * @return int[]
	 */
	private static function candidate_users( $page, $number ) {
		$meta_key = Mfw_Feature_Helper::is_role_mode() ? Mfw_Role_Based_Repository::USER_LEVELS_META_KEY : 'mfw_membership_id';
		return array_map(
			'intval',
			get_users(
				array(
					'meta_key'     => $meta_key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'meta_compare' => 'EXISTS',
					'fields'       => 'ID',
					'number'       => $number,
					'offset'       => $page * $number,
					'orderby'      => 'ID',
				)
			)
		);
	}

	/**
	 * Send one batch of early access emails.
	 *
	 * @param int $product_id Product id.
	 * @param int $page       Page index.
	 */
	public static function notify_batch( $product_id, $page ) {

		$config  = self::config( $product_id );
		$product = wc_get_product( $product_id );
		if ( ! $config || ! $product ) {
			return;
		}

		$size  = 100;
		$users = self::candidate_users( (int) $page, $size );
		foreach ( $users as $user_id ) {
			if ( ! Mfw_Feature_Helper::is_active_member( $user_id, $config['plans'] ) ) {
				continue;
			}
			$record = current( Mfw_Feature_Helper::get_active_memberships( $user_id ) );
			$tags   = array_merge(
				Mfw_Feature_Helper::base_tags( $user_id, $record ? $record : array() ),
				array(
					'product'     => $product->get_name(),
					'product_url' => $product->get_permalink(),
					'date'        => self::format_date( $config['launch'] ),
				)
			);
			Mfw_Feature_Helper::send_email(
				$user_id,
				get_option( 'mfw_ea_email_subject', __( 'Members first: {product} is available to you now', 'membership-for-woocommerce' ) ),
				get_option( 'mfw_ea_email_body', __( "Hi {name},\n\nAs a member you can buy {product} before everyone else. Public launch: {date}.\n\n{product_url}", 'membership-for-woocommerce' ) ),
				$tags
			);
			Mfw_Feature_Helper::log( $user_id, 'early_access', 'notified', array( 'product' => $product_id ) );
		}

		if ( count( $users ) === $size ) {
			Mfw_Feature_Helper::schedule( self::NOTIFY_HOOK, time() + 5, array( $product_id, (int) $page + 1 ) );
		}
	}
}

Mfw_Feature_Early_Access::init();
