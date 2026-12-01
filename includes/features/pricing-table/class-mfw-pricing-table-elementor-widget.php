<?php
/**
 * Elementor wrapper for the Membership Pricing Table.
 *
 * @package    Membership_For_Woocommerce
 * @subpackage Membership_For_Woocommerce/includes/features/pricing-table
 * @since      3.2.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Elementor widget.
 */
class Mfw_Pricing_Table_Elementor_Widget extends \Elementor\Widget_Base {

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'mfw-membership-pricing-table';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Membership Pricing Table', 'membership-for-woocommerce' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-price-table';
	}

	/**
	 * Categories.
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( 'general' );
	}

	/**
	 * Keywords.
	 *
	 * @return string[]
	 */
	public function get_keywords() {
		return array( 'membership', 'pricing', 'plans' );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		$plans = Mfw_Feature_Helper::get_plan_options();

		$this->start_controls_section(
			'content',
			array( 'label' => esc_html__( 'Pricing table', 'membership-for-woocommerce' ) )
		);

		$this->add_control(
			'plans',
			array(
				'label'       => esc_html__( 'Plans / levels (in order)', 'membership-for-woocommerce' ),
				'type'        => \Elementor\Controls_Manager::SELECT2,
				'multiple'    => true,
				'options'     => $plans,
				'description' => esc_html__( 'Empty = all plans.', 'membership-for-woocommerce' ),
			)
		);

		$this->add_control(
			'layout',
			array(
				'label'   => esc_html__( 'Layout', 'membership-for-woocommerce' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'cards',
				'options' => array(
					'cards' => esc_html__( 'Cards', 'membership-for-woocommerce' ),
					'table' => esc_html__( 'Comparison table', 'membership-for-woocommerce' ),
				),
			)
		);

		$this->add_control(
			'highlight',
			array(
				'label'   => esc_html__( 'Highlight', 'membership-for-woocommerce' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => '',
				'options' => array( '' => esc_html__( 'None', 'membership-for-woocommerce' ) ) + $plans,
			)
		);

		$this->add_control(
			'show_benefits',
			array(
				'label'        => esc_html__( 'Show automatic benefits', 'membership-for-woocommerce' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'cta_text',
			array(
				'label' => esc_html__( 'Button text', 'membership-for-woocommerce' ),
				'type'  => \Elementor\Controls_Manager::TEXT,
			)
		);

		$repeater = new \Elementor\Repeater();
		$repeater->add_control(
			'label',
			array(
				'label' => esc_html__( 'Feature', 'membership-for-woocommerce' ),
				'type'  => \Elementor\Controls_Manager::TEXT,
			)
		);
		$repeater->add_control(
			'plans',
			array(
				'label'    => esc_html__( 'Included in', 'membership-for-woocommerce' ),
				'type'     => \Elementor\Controls_Manager::SELECT2,
				'multiple' => true,
				'options'  => $plans,
			)
		);
		$this->add_control(
			'features',
			array(
				'label'       => esc_html__( 'Custom feature rows', 'membership-for-woocommerce' ),
				'type'        => \Elementor\Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ label }}}',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Render.
	 */
	protected function render() {
		$s = $this->get_settings_for_display();
		$html = Mfw_Feature_Pricing_Table::render(
			array(
				'plans'        => isset( $s['plans'] ) ? (array) $s['plans'] : array(),
				'layout'       => isset( $s['layout'] ) ? $s['layout'] : 'cards',
				'highlight'    => isset( $s['highlight'] ) ? $s['highlight'] : '',
				'showBenefits' => isset( $s['show_benefits'] ) && 'yes' === $s['show_benefits'],
				'ctaText'      => isset( $s['cta_text'] ) ? $s['cta_text'] : '',
				'features'     => isset( $s['features'] ) ? (array) $s['features'] : array(),
			)
		);
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every value is escaped in views/table.php.
	}
}
