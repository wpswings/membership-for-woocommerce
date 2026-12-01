<?php
/**
 * WPS-8539 — Gutenberg Conditional Content Block.
 *
 * "Membership Content" container block + optional "Membership Visibility" panel on every
 * core block + Elementor "Membership Visibility" section. Access is decided on the server
 * in `pre_render_block` (before inner blocks render), so restricted content never reaches
 * the page HTML, REST `content.rendered` or feeds for visitors who may not see it.
 *
 * @package    Membership_For_Woocommerce
 * @subpackage Membership_For_Woocommerce/includes/features/conditional-content
 * @since      3.2.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Conditional content feature.
 */
class Mfw_Feature_Conditional_Content {

	const BLOCK = 'wps-membership/content';
	const ATTR  = 'mfwVisibility';

	/**
	 * Boot.
	 */
	public static function init() {
		add_filter( 'mfw_feature_settings_sections', array( __CLASS__, 'settings' ) );
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor_assets' ) );
		add_filter( 'pre_render_block', array( __CLASS__, 'pre_render_block' ), 10, 2 );

		if ( self::panel_enabled() ) {
			add_filter( 'register_block_type_args', array( __CLASS__, 'add_visibility_attribute' ), 10, 2 );
		}

		// Elementor.
		add_action( 'elementor/element/after_section_end', array( __CLASS__, 'elementor_controls' ), 10, 2 );
		foreach ( array( 'widget', 'section', 'column', 'container' ) as $type ) {
			add_filter( 'elementor/frontend/' . $type . '/should_render', array( __CLASS__, 'elementor_should_render' ), 10, 2 );
		}
	}

	/**
	 * Whether the per-block visibility panel is enabled.
	 *
	 * @return bool
	 */
	public static function panel_enabled() {
		return Mfw_Feature_Helper::enabled( 'mfw_cc_block_panel', 'yes' );
	}

	/**
	 * Settings section.
	 *
	 * @param array $sections Sections.
	 * @return array
	 */
	public static function settings( $sections ) {
		$sections['conditional_content'] = array(
			'title'       => __( 'Conditional Content', 'membership-for-woocommerce' ),
			'description' => __( 'Use the "Membership Content" block to show or hide any content by membership. Access is checked on the server, so hidden content is never sent to the browser, REST API or feeds. If you use full-page caching, exclude logged-in users or vary the cache by the wordpress_logged_in_* cookie.', 'membership-for-woocommerce' ),
			'fields'      => array(
				array(
					'id'      => 'mfw_cc_block_panel',
					'type'    => 'checkbox',
					'label'   => __( '"Membership Visibility" panel on core blocks', 'membership-for-woocommerce' ),
					'desc'    => __( 'Adds a visibility rule to every core block (paragraph, image, group, …) in the block editor sidebar.', 'membership-for-woocommerce' ),
					'default' => 'yes',
				),
				array(
					'id'      => 'mfw_cc_admin_bypass',
					'type'    => 'checkbox',
					'label'   => __( 'Administrators always see content', 'membership-for-woocommerce' ),
					'default' => 'yes',
				),
				array(
					'id'      => 'mfw_cc_message',
					'type'    => 'textarea',
					'label'   => __( 'Default fallback message', 'membership-for-woocommerce' ),
					'default' => __( 'This content is available to members only.', 'membership-for-woocommerce' ),
				),
			),
		);
		return $sections;
	}

	/**
	 * Visibility rule labels.
	 *
	 * @return array
	 */
	public static function rules() {
		return array(
			'members'     => __( 'Any active member', 'membership-for-woocommerce' ),
			'plans'       => __( 'Members of selected plans / levels', 'membership-for-woocommerce' ),
			'non_members' => __( 'Non-members', 'membership-for-woocommerce' ),
			'logged_out'  => __( 'Logged-out visitors', 'membership-for-woocommerce' ),
			'expired'     => __( 'Expired / cancelled members', 'membership-for-woocommerce' ),
		);
	}

	/* ------------------------------------------------------------------ *
	 * Access.
	 * ------------------------------------------------------------------ */

	/**
	 * Whether the current visitor matches a rule.
	 *
	 * @param string   $rule  Rule.
	 * @param string[] $plans Plan keys (for the "plans" rule).
	 * @return bool
	 */
	public static function visitor_matches( $rule, $plans = array() ) {

		$user_id = get_current_user_id();

		if ( $user_id && Mfw_Feature_Helper::enabled( 'mfw_cc_admin_bypass', 'yes' ) && current_user_can( 'manage_options' ) ) {
			$match = true;
		} else {
			switch ( $rule ) {
				case 'plans':
					$match = $user_id && Mfw_Feature_Helper::is_active_member( $user_id, array_map( 'sanitize_key', (array) $plans ) );
					break;
				case 'non_members':
					$match = ! $user_id || ! Mfw_Feature_Helper::is_active_member( $user_id );
					break;
				case 'logged_out':
					$match = ! $user_id;
					break;
				case 'expired':
					$match = $user_id && Mfw_Feature_Helper::is_lapsed_member( $user_id );
					break;
				case 'members':
				default:
					$match = $user_id && Mfw_Feature_Helper::is_active_member( $user_id );
			}
		}

		/**
		 * Filters whether the current visitor may see conditional content.
		 *
		 * @since 3.2.0
		 * @param bool     $match   Whether the visitor matches.
		 * @param string   $rule    Rule.
		 * @param string[] $plans   Plan keys.
		 * @param int      $user_id User id.
		 */
		return (bool) apply_filters( 'wps_membership_conditional_content_visible', (bool) $match, $rule, $plans, $user_id );
	}

	/**
	 * Fallback output for blocked visitors.
	 *
	 * @param string $type    message|login|pricing|nothing.
	 * @param string $message Custom message.
	 * @return string
	 */
	public static function fallback( $type, $message = '' ) {

		if ( 'nothing' === $type ) {
			return '';
		}

		$message = '' !== trim( (string) $message ) ? $message : get_option( 'mfw_cc_message', __( 'This content is available to members only.', 'membership-for-woocommerce' ) );
		$html    = '<p>' . esc_html( $message ) . '</p>';

		if ( 'login' === $type && ! is_user_logged_in() ) {
			$html .= '<p><a class="wp-element-button" href="' . esc_url( wp_login_url( (string) get_permalink() ) ) . '">' . esc_html__( 'Log in', 'membership-for-woocommerce' ) . '</a></p>';
		} elseif ( 'pricing' === $type ) {
			if ( class_exists( 'Mfw_Feature_Pricing_Table' ) ) {
				$html .= Mfw_Feature_Pricing_Table::render( array() );
			} else {
				$page  = get_option( 'wps_membership_default_plans_page', '' );
				$html .= '<p><a class="wp-element-button" href="' . esc_url( $page ? get_permalink( $page ) : home_url( '/' ) ) . '">' . esc_html__( 'View membership plans', 'membership-for-woocommerce' ) . '</a></p>';
			}
		}

		return '<div class="mfw-cc-fallback">' . $html . '</div>';
	}

	/**
	 * Decide access before a block (and its inner blocks) render.
	 *
	 * @param string|null $pre   Short-circuit value.
	 * @param array       $block Parsed block.
	 * @return string|null
	 */
	public static function pre_render_block( $pre, $block ) {

		if ( null !== $pre || empty( $block['blockName'] ) ) {
			return $pre;
		}

		$attrs = isset( $block['attrs'] ) ? (array) $block['attrs'] : array();

		if ( self::BLOCK === $block['blockName'] ) {
			$rule  = isset( $attrs['rule'] ) ? $attrs['rule'] : 'members';
			$plans = isset( $attrs['plans'] ) ? (array) $attrs['plans'] : array();
			if ( ! self::visitor_matches( $rule, $plans ) ) {
				return self::fallback( isset( $attrs['fallback'] ) ? $attrs['fallback'] : 'message', isset( $attrs['message'] ) ? $attrs['message'] : '' );
			}
			return null;
		}

		if ( ! empty( $attrs[ self::ATTR ]['rule'] ) && 'everyone' !== $attrs[ self::ATTR ]['rule'] ) {
			$plans = isset( $attrs[ self::ATTR ]['plans'] ) ? (array) $attrs[ self::ATTR ]['plans'] : array();
			if ( ! self::visitor_matches( $attrs[ self::ATTR ]['rule'], $plans ) ) {
				return '';
			}
		}

		return $pre;
	}

	/* ------------------------------------------------------------------ *
	 * Block registration.
	 * ------------------------------------------------------------------ */

	/**
	 * Register the container block.
	 */
	public static function register() {
		wp_register_script(
			'mfw-conditional-content-editor',
			plugin_dir_url( __FILE__ ) . 'assets/conditional-content-block.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-hooks', 'wp-compose', 'wp-i18n' ),
			'3.2.0',
			true
		);

		register_block_type(
			self::BLOCK,
			array(
				'api_version'     => 3,
				'title'           => __( 'Membership Content', 'membership-for-woocommerce' ),
				'category'        => 'design',
				'icon'            => 'lock',
				'editor_script'   => 'mfw-conditional-content-editor',
				'render_callback' => array( __CLASS__, 'render_container' ),
				'supports'        => array(
					'align' => array( 'wide', 'full' ),
					'html'  => false,
				),
				'attributes'      => array(
					'rule'     => array(
						'type'    => 'string',
						'default' => 'members',
					),
					'plans'    => array(
						'type'    => 'array',
						'default' => array(),
						'items'   => array( 'type' => 'string' ),
					),
					'fallback' => array(
						'type'    => 'string',
						'default' => 'message',
					),
					'message'  => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);
	}

	/**
	 * Container render: only reached when the visitor is allowed (see pre_render_block).
	 *
	 * @param array  $attributes Attributes.
	 * @param string $content    Inner blocks HTML.
	 * @return string
	 */
	public static function render_container( $attributes, $content ) {
		$wrapper = function_exists( 'get_block_wrapper_attributes' ) ? get_block_wrapper_attributes( array( 'class' => 'mfw-cc' ) ) : 'class="mfw-cc"';
		return '<div ' . $wrapper . '>' . $content . '</div>';
	}

	/**
	 * Server-side attribute for the visibility panel on core blocks.
	 *
	 * @param array  $args Block type args.
	 * @param string $name Block name.
	 * @return array
	 */
	public static function add_visibility_attribute( $args, $name ) {
		if ( 0 === strpos( $name, 'core/' ) ) {
			$args['attributes']               = isset( $args['attributes'] ) ? $args['attributes'] : array();
			$args['attributes'][ self::ATTR ] = array( 'type' => 'object' );
		}
		return $args;
	}

	/**
	 * Editor data.
	 */
	public static function editor_assets() {
		wp_enqueue_script( 'mfw-conditional-content-editor' );
		wp_add_inline_script(
			'mfw-conditional-content-editor',
			'window.mfwConditionalContent = ' . wp_json_encode(
				array(
					'plans' => array_map(
						static fn( $key, $name ) => array(
							'key'  => $key,
							'name' => $name,
						),
						array_keys( Mfw_Feature_Helper::get_plan_options() ),
						Mfw_Feature_Helper::get_plan_options()
					),
					'rules' => self::rules(),
					'panel' => self::panel_enabled(),
				)
			) . ';',
			'before'
		);
	}

	/* ------------------------------------------------------------------ *
	 * Elementor.
	 * ------------------------------------------------------------------ */

	/**
	 * Add a "Membership Visibility" section to the Advanced tab.
	 *
	 * @param \Elementor\Controls_Stack $element    Element.
	 * @param string                    $section_id Section id.
	 */
	public static function elementor_controls( $element, $section_id ) {

		if ( '_section_responsive' !== $section_id && 'section_responsive' !== $section_id ) {
			return;
		}

		$element->start_controls_section(
			'mfw_visibility_section',
			array(
				'label' => esc_html__( 'Membership Visibility', 'membership-for-woocommerce' ),
				'tab'   => \Elementor\Controls_Manager::TAB_ADVANCED,
			)
		);
		$element->add_control(
			'mfw_visibility_rule',
			array(
				'label'   => esc_html__( 'Visible to', 'membership-for-woocommerce' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => '',
				'options' => array( '' => esc_html__( 'Everyone', 'membership-for-woocommerce' ) ) + self::rules(),
			)
		);
		$element->add_control(
			'mfw_visibility_plans',
			array(
				'label'     => esc_html__( 'Plans / levels', 'membership-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::SELECT2,
				'multiple'  => true,
				'options'   => Mfw_Feature_Helper::get_plan_options(),
				'condition' => array( 'mfw_visibility_rule' => 'plans' ),
			)
		);
		$element->end_controls_section();
	}

	/**
	 * Hide Elementor elements the visitor may not see (never in the editor).
	 *
	 * @param bool                         $should_render Should render.
	 * @param \Elementor\Element_Base|null $element       Element.
	 * @return bool
	 */
	public static function elementor_should_render( $should_render, $element = null ) {
		if ( ! $should_render || ! $element || ( class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor && \Elementor\Plugin::$instance->editor->is_edit_mode() ) ) {
			return $should_render;
		}
		$rule = $element->get_settings( 'mfw_visibility_rule' );
		if ( empty( $rule ) ) {
			return $should_render;
		}
		return self::visitor_matches( $rule, (array) $element->get_settings( 'mfw_visibility_plans' ) );
	}
}

Mfw_Feature_Conditional_Content::init();
