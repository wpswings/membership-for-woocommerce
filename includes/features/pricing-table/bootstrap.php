<?php
/**
 * WPS-8538 — Level Comparison / Pricing Table Block.
 *
 * A server-rendered Gutenberg block (plus shortcode and Elementor widget) that builds a
 * pricing / comparison table from the existing plans (purchase mode) or levels (role mode).
 *
 * @package    Membership_For_Woocommerce
 * @subpackage Membership_For_Woocommerce/includes/features/pricing-table
 * @since      3.2.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pricing table feature.
 */
class Mfw_Feature_Pricing_Table {

	const BLOCK     = 'wps-membership/pricing-table';
	const SHORTCODE = 'wps_membership_pricing_table';

	/**
	 * Boot.
	 */
	public static function init() {
		add_filter( 'mfw_feature_settings_sections', array( __CLASS__, 'settings' ) );
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor_data' ) );
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'register_elementor_widget' ) );
	}

	/**
	 * Settings section (labels + usage help).
	 *
	 * @param array $sections Sections.
	 * @return array
	 */
	public static function settings( $sections ) {
		$sections['pricing_table'] = array(
			'title'       => __( 'Pricing Table', 'membership-for-woocommerce' ),
			'description' => __( 'Add the "Membership Pricing Table" block in the editor, the Elementor "Membership Pricing Table" widget, or the shortcode below. Plans/levels, prices, durations, trials and benefits are pulled automatically.', 'membership-for-woocommerce' ),
			'fields'      => array(
				array(
					'id'      => 'mfw_pt_cta_text',
					'type'    => 'text',
					'label'   => __( 'Default button text', 'membership-for-woocommerce' ),
					'default' => __( 'Join now', 'membership-for-woocommerce' ),
				),
				array(
					'id'      => 'mfw_pt_popular_text',
					'type'    => 'text',
					'label'   => __( 'Highlight label', 'membership-for-woocommerce' ),
					'default' => __( 'Most popular', 'membership-for-woocommerce' ),
				),
				array(
					'id'      => 'mfw_pt_current_text',
					'type'    => 'text',
					'label'   => __( '"Current plan" label', 'membership-for-woocommerce' ),
					'default' => __( 'Current plan', 'membership-for-woocommerce' ),
				),
				array(
					'type'  => 'html',
					'id'    => 'mfw_pt_help',
					'label' => __( 'Shortcode', 'membership-for-woocommerce' ),
					'html'  => '<code>[wps_membership_pricing_table ids="" layout="cards" highlight="" features="Priority support:p12,p15|Free shipping:p15"]</code><br />'
						. esc_html__( 'ids: plan/level keys or numeric IDs in display order (empty = all). layout: cards or table. highlight: one key. features: custom rows "Label:key,key" separated by |.', 'membership-for-woocommerce' ),
				),
			),
		);
		return $sections;
	}

	/**
	 * Register block + assets.
	 */
	public static function register() {

		$url = plugin_dir_url( __FILE__ ) . 'assets/';
		wp_register_style( 'mfw-pricing-table', $url . 'pricing-table.css', array(), '3.2.0' );
		wp_register_script(
			'mfw-pricing-table-editor',
			$url . 'pricing-table-block.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ),
			'3.2.0',
			true
		);
		register_block_type(
			self::BLOCK,
			array(
				'api_version'     => 3,
				'title'           => __( 'Membership Pricing Table', 'membership-for-woocommerce' ),
				'category'        => 'widgets',
				'icon'            => 'id-alt',
				'editor_script'   => 'mfw-pricing-table-editor',
				'style'           => 'mfw-pricing-table',
				'render_callback' => array( __CLASS__, 'render_block' ),
				'supports'        => array(
					'align' => array( 'wide', 'full' ),
					'html'  => false,
				),
				'attributes'      => array(
					'plans'        => array(
						'type'    => 'array',
						'default' => array(),
						'items'   => array( 'type' => 'string' ),
					),
					'layout'       => array(
						'type'    => 'string',
						'default' => 'cards',
					),
					'highlight'    => array(
						'type'    => 'string',
						'default' => '',
					),
					'showBenefits' => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'ctaText'      => array(
						'type'    => 'string',
						'default' => '',
					),
					'features'     => array(
						'type'    => 'array',
						'default' => array(),
						'items'   => array( 'type' => 'object' ),
					),
				),
			)
		);
	}

	/**
	 * Plan list for the block editor (only loaded in the editor).
	 */
	public static function editor_data() {
		wp_add_inline_script(
			'mfw-pricing-table-editor',
			'window.mfwPricingTable = ' . wp_json_encode(
				array(
					'plans' => array_map(
						static fn( $plan ) => array(
							'key'  => $plan['key'],
							'name' => $plan['name'],
						),
						array_values( Mfw_Feature_Helper::get_plans() )
					),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Block render callback.
	 *
	 * @param array $attributes Attributes.
	 * @return string
	 */
	public static function render_block( $attributes ) {
		$wrapper = function_exists( 'get_block_wrapper_attributes' ) ? get_block_wrapper_attributes() : '';
		return '<div ' . $wrapper . '>' . self::render( $attributes ) . '</div>';
	}

	/**
	 * Shortcode.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'ids'       => '',
				'layout'    => 'cards',
				'highlight' => '',
				'benefits'  => 'yes',
				'cta'       => '',
				'features'  => '',
			),
			$atts,
			self::SHORTCODE
		);

		$features = array();
		foreach ( array_filter( array_map( 'trim', explode( '|', (string) $atts['features'] ) ) ) as $row ) {
			$parts = explode( ':', $row, 2 );
			if ( 2 === count( $parts ) ) {
				$features[] = array(
					'label' => trim( $parts[0] ),
					'plans' => self::normalise_keys( explode( ',', $parts[1] ) ),
				);
			}
		}

		wp_enqueue_style( 'mfw-pricing-table' );
		return self::render(
			array(
				'plans'        => self::normalise_keys( explode( ',', (string) $atts['ids'] ) ),
				'layout'       => $atts['layout'],
				'highlight'    => current( self::normalise_keys( array( $atts['highlight'] ) ) ),
				'showBenefits' => 'no' !== $atts['benefits'],
				'ctaText'      => $atts['cta'],
				'features'     => $features,
			)
		);
	}

	/**
	 * Accept plan keys (p12 / r3) or bare numeric ids (mapped to the active mode).
	 *
	 * @param string[] $ids Ids.
	 * @return string[]
	 */
	public static function normalise_keys( $ids ) {
		$prefix = Mfw_Feature_Helper::is_role_mode() ? 'r' : 'p';
		$out    = array();
		foreach ( (array) $ids as $id ) {
			$id = strtolower( trim( (string) $id ) );
			if ( preg_match( '/^[pr]\d+$/', $id ) ) {
				$out[] = $id;
			} elseif ( ctype_digit( $id ) && '' !== $id ) {
				$out[] = $prefix . $id;
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Display data for one plan.
	 *
	 * @param array $plan Plan from the helper.
	 * @return array
	 */
	public static function plan_data( $plan ) {

		$benefits = array();
		$trial    = '';

		if ( 'role' === $plan['mode'] ) {
			$level = Mfw_Role_Based_Repository::get_level( $plan['id'] );
			if ( $level && (float) $level['discount_percent'] > 0 ) {
				/* translators: %s: discount percent */
				$benefits[] = sprintf( __( '%s%% off products', 'membership-for-woocommerce' ), wc_format_decimal( $level['discount_percent'], 0 ) );
			}
			$count = $level ? count( Mfw_Role_Based_Repository::get_level_unlocked_objects( $level ) ) : 0;
		} else {
			$id       = $plan['id'];
			$discount = (float) wps_membership_get_meta_data( $id, 'wps_memebership_plan_discount_price', true );
			if ( $discount > 0 ) {
				$benefits[] = '%' === wps_membership_get_meta_data( $id, 'wps_membership_plan_offer_price_type', true )
					/* translators: %s: discount percent */
					? sprintf( __( '%s%% off products', 'membership-for-woocommerce' ), wc_format_decimal( $discount, 0 ) )
					/* translators: %s: discount amount */
					: sprintf( __( '%s off products', 'membership-for-woocommerce' ), wp_strip_all_tags( wc_price( $discount ) ) );
			}
			if ( 'yes' === wps_membership_get_meta_data( $id, 'wps_memebership_plan_free_shipping', true ) ) {
				$benefits[] = __( 'Free shipping', 'membership-for-woocommerce' );
			}
			$count = 0;
			foreach ( array( 'wps_membership_plan_target_ids', 'wps_membership_plan_post_target_ids', 'wps_membership_plan_page_target_ids', 'wps_membership_plan_target_categories', 'wps_membership_plan_target_post_categories' ) as $meta ) {
				$count += count( wps_membership_safe_unserialize_array( wps_membership_get_meta_data( $id, $meta, true ) ) );
			}
			if ( 'yes' === wps_membership_get_meta_data( $id, 'wps_mfw_enable_free_trial_settings', true ) ) {
				$number = (int) wps_membership_get_meta_data( $id, 'wps_sfw_subscription_free_trial_number', true );
				$unit   = (string) wps_membership_get_meta_data( $id, 'wps_sfw_subscription_free_trial_interval', true );
				if ( $number > 0 ) {
					/* translators: 1: number, 2: unit */
					$trial = sprintf( __( '%1$d %2$s free trial', 'membership-for-woocommerce' ), $number, $unit );
				}
			}
		}

		if ( $count > 0 ) {
			/* translators: %d: number of restricted items */
			$benefits[] = sprintf( _n( 'Access to %d members-only item', 'Access to %d members-only items', $count, 'membership-for-woocommerce' ), $count );
		}

		$data = array(
			'key'         => $plan['key'],
			'name'        => $plan['name'],
			'price_html'  => $plan['price'] > 0 ? wc_price( $plan['price'] ) : esc_html__( 'Free', 'membership-for-woocommerce' ),
			'duration'    => self::format_duration( $plan ),
			'trial'       => $trial,
			'description' => $plan['description'],
			'benefits'    => $benefits,
			'url'         => Mfw_Feature_Helper::plan_purchase_url( $plan['key'] ),
		);

		/**
		 * Filters the data shown for a plan in the pricing table.
		 *
		 * @since 3.2.0
		 * @param array $data Plan display data.
		 * @param array $plan Plan.
		 */
		return apply_filters( 'wps_membership_pricing_table_plan', $data, $plan );
	}

	/**
	 * Human duration ("1 month", "3 years", "Lifetime").
	 *
	 * @param array $plan Plan.
	 * @return string
	 */
	public static function format_duration( $plan ) {
		if ( $plan['lifetime'] ) {
			return __( 'Lifetime', 'membership-for-woocommerce' );
		}
		if ( 'purchase' !== $plan['mode'] ) {
			return $plan['duration'];
		}
		$number = (int) wps_membership_get_meta_data( $plan['id'], 'wps_membership_plan_duration', true );
		$unit   = rtrim( (string) wps_membership_get_meta_data( $plan['id'], 'wps_membership_plan_duration_type', true ), 's' );
		$units  = array(
			/* translators: %d: number */
			'day'   => _n( '%d day', '%d days', $number, 'membership-for-woocommerce' ),
			/* translators: %d: number */
			'week'  => _n( '%d week', '%d weeks', $number, 'membership-for-woocommerce' ),
			/* translators: %d: number */
			'month' => _n( '%d month', '%d months', $number, 'membership-for-woocommerce' ),
			/* translators: %d: number */
			'year'  => _n( '%d year', '%d years', $number, 'membership-for-woocommerce' ),
		);
		return $number > 0 && isset( $units[ $unit ] ) ? sprintf( $units[ $unit ], $number ) : $plan['duration'];
	}

	/**
	 * Render the table.
	 *
	 * @param array $args plans[], layout, highlight, showBenefits, ctaText, features[].
	 * @return string
	 */
	public static function render( $args ) {

		$args = wp_parse_args(
			$args,
			array(
				'plans'        => array(),
				'layout'       => 'cards',
				'highlight'    => '',
				'showBenefits' => true,
				'ctaText'      => '',
				'features'     => array(),
			)
		);

		$all   = Mfw_Feature_Helper::get_plans();
		$keys  = $args['plans'] ? array_values( array_filter( (array) $args['plans'], static fn( $k ) => isset( $all[ $k ] ) ) ) : array_keys( $all );
		$plans = array();
		foreach ( $keys as $key ) {
			$plans[] = self::plan_data( $all[ $key ] );
		}
		if ( ! $plans ) {
			return current_user_can( 'edit_posts' ) ? '<p class="mfw-pt-empty">' . esc_html__( 'No membership plans to show for the active mode.', 'membership-for-woocommerce' ) . '</p>' : '';
		}

		$features = array();
		foreach ( (array) $args['features'] as $row ) {
			if ( is_array( $row ) && ! empty( $row['label'] ) ) {
				$features[] = array(
					'label' => sanitize_text_field( $row['label'] ),
					'plans' => array_map( 'sanitize_key', isset( $row['plans'] ) ? (array) $row['plans'] : array() ),
				);
			}
		}

		$user_id = get_current_user_id();
		$current = $user_id ? Mfw_Feature_Helper::get_active_plan_keys( $user_id ) : array();

		wp_enqueue_style( 'mfw-pricing-table' );
		ob_start();
		Mfw_Feature_Helper::template(
			'pricing-table/views/table.php',
			array(
				'plans'         => $plans,
				'layout'        => 'table' === $args['layout'] ? 'table' : 'cards',
				'highlight'     => (string) $args['highlight'],
				'show_benefits' => (bool) $args['showBenefits'],
				'cta_text'      => '' !== trim( (string) $args['ctaText'] ) ? $args['ctaText'] : get_option( 'mfw_pt_cta_text', __( 'Join now', 'membership-for-woocommerce' ) ),
				'popular_text'  => get_option( 'mfw_pt_popular_text', __( 'Most popular', 'membership-for-woocommerce' ) ),
				'current_text'  => get_option( 'mfw_pt_current_text', __( 'Current plan', 'membership-for-woocommerce' ) ),
				'features'      => $features,
				'current'       => $current,
			)
		);
		return (string) ob_get_clean();
	}

	/**
	 * Elementor widget.
	 *
	 * @param \Elementor\Widgets_Manager $manager Widgets manager.
	 */
	public static function register_elementor_widget( $manager ) {
		require_once __DIR__ . '/class-mfw-pricing-table-elementor-widget.php';
		$manager->register( new Mfw_Pricing_Table_Elementor_Widget() );
	}
}

Mfw_Feature_Pricing_Table::init();
