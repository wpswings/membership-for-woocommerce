<?php
/**
 * The admin-specific functionality of the plugin.
 *
 * @link  https://wpswings.com/
 * @since 1.0.0
 *
 * @package    Membership_For_Woocommerce
 * @subpackage Membership_For_Woocommerce/admin
 */

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to.
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @package    Membership_For_Woocommerce
 * @subpackage Membership_For_Woocommerce/admin
 */
class Membership_For_Woocommerce_Admin {


	/**
	 * The ID of this plugin.
	 *
	 * @since 1.0.0
	 * @var   string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since 1.0.0
	 * @var   string    $version    The current version of this plugin.
	 */
	private $version;

	/**
	 * WPS Membership Plans field.
	 *
	 * @var array
	 */
	public $settings_fields = array();

	/**
	 * Creating Instance of the global functions class.
	 *
	 * @var object
	 */
	public $global_class;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since 1.0.0
	 * @param string $plugin_name The name of this plugin.
	 * @param string $version     The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->version     = $version;
		$this->global_class = Membership_For_Woocommerce_Global_Functions::get();
	}

	/**
	 * Register the stylesheets for the admin area.
	 *
	 * @since 1.0.0
	 * @param string $hook The plugin page slug.
	 */
	public function mfw_admin_enqueue_styles( $hook ) {
		$screen = get_current_screen();
		if ( isset( $screen->id ) && ( 'wp-swings_page_home' === $screen->id || 'wp-swings_page_membership_for_woocommerce_menu' === $screen->id ) ) {

			// multistep form css.
			if ( ! wps_mfw_standard_check_multistep() ) {
				$style_url        = MEMBERSHIP_FOR_WOOCOMMERCE_DIR_URL . 'build/style-index.css';
				wp_enqueue_style(
					'wps-admin-react-styles',
					$style_url,
					array(),
					MEMBERSHIP_FOR_WOOCOMMERCE_VERSION,
					false
				);
				return;
			}
			wp_enqueue_style( $this->plugin_name . 'migrator', plugin_dir_url( __FILE__ ) . 'css/membership-for-woocommerce-migrator-admin.css', array(), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, 'all' );

			wp_enqueue_style( 'wps-mfw-select2-css', MEMBERSHIP_FOR_WOOCOMMERCE_DIR_URL . 'package/lib/select-2/membership-for-woocommerce-select2.css', array(), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, 'all' );

			wp_enqueue_style( 'wps-mfw-meterial-css', MEMBERSHIP_FOR_WOOCOMMERCE_DIR_URL . 'package/lib/material-design/material-components-web.min.css', array(), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, 'all' );
			wp_enqueue_style( 'wps-mfw-meterial-css2', MEMBERSHIP_FOR_WOOCOMMERCE_DIR_URL . 'package/lib/material-design/material-components-v5.0-web.min.css', array(), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, 'all' );
			wp_enqueue_style( 'wps-mfw-meterial-lite', MEMBERSHIP_FOR_WOOCOMMERCE_DIR_URL . 'package/lib/material-design/material-lite.min.css', array(), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, 'all' );

			wp_enqueue_style( 'wps-mfw-meterial-icons-css', MEMBERSHIP_FOR_WOOCOMMERCE_DIR_URL . 'package/lib/material-design/icon.css', array(), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, 'all' );

			wp_enqueue_style( $this->plugin_name . '-admin-global', MEMBERSHIP_FOR_WOOCOMMERCE_DIR_URL . 'admin/css/membership-for-woocommerce-admin-global.css', array( 'wps-mfw-meterial-icons-css' ), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, 'all' );

				wp_enqueue_style( 'wps-datatable-css', MEMBERSHIP_FOR_WOOCOMMERCE_DIR_URL . 'package/lib/datatables/media/css/jquery.dataTables.min.css', array(), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, 'all' );
				wp_enqueue_style( 'wps-admin-min-css', MEMBERSHIP_FOR_WOOCOMMERCE_DIR_URL . 'admin/css/wps-admin.min.css', array(), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, 'all' );
				wp_enqueue_style( 'membership-for-woocommerce-admin-redesign', MEMBERSHIP_FOR_WOOCOMMERCE_DIR_URL . 'admin/css/membership-for-woocommerce-redesign.css', array(), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, 'all' );
				wp_enqueue_style(
					'membership-for-woocommerce-talk-to-expert',
					MEMBERSHIP_FOR_WOOCOMMERCE_DIR_URL . 'admin/css/membership-for-woocommerce-talk-to-expert.css',
					array( 'membership-for-woocommerce-admin-redesign' ),
					MEMBERSHIP_FOR_WOOCOMMERCE_VERSION,
					'all'
				);
			}

			if ( isset( $screen->id ) || isset( $screen->post_type ) ) {

				$pagescreen_id   = $screen->id;
				$pagescreen_post = $screen->post_type;
				if ( 'wps_cpt_membership' === $pagescreen_post || 'wps_cpt_membership' === $pagescreen_id || 'wps_cpt_members' == $pagescreen_post ) {

					wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/membership-for-woocommerce-admin.css', array(), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, 'all' );
					wp_enqueue_style( 'wps_membership_for_woo_select2', plugin_dir_url( __FILE__ ) . 'css/select2.min.css', array(), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, 'all' );
					wp_enqueue_style( 'wp-jquery-ui-dialog' );

					if ( 'wps_cpt_membership' === $pagescreen_post || 'wps_cpt_membership' === $pagescreen_id ) {
						wp_enqueue_style(
							$this->plugin_name . '-plan-editor-redesign',
							plugin_dir_url( __FILE__ ) . 'css/membership-for-woocommerce-plan-editor.css',
							array( $this->plugin_name ),
							MEMBERSHIP_FOR_WOOCOMMERCE_VERSION,
							'all'
						);
					}
				}

			if ( isset( $_GET['tab'] ) && 'shipping' === $_GET['tab'] ) {

				wp_enqueue_style( 'wps_membership_for_woo_select2', plugin_dir_url( __FILE__ ) . 'css/select2.min.css', array(), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, 'all' );
			}

			if ( 'wps_cpt_members' === $pagescreen_post || 'wps_cpt_members' === $pagescreen_id ) {

				wp_enqueue_style( 'members-admin-css', plugin_dir_url( __FILE__ ) . 'css/membership-for-woo-members-admin.css', array(), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, 'all' );
				wp_enqueue_style( 'wps_membership_for_woo_select2', plugin_dir_url( __FILE__ ) . 'css/select2.min.css', array(), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, 'all' );
			}
		}
	}

	/**
	 * Register the JavaScript for the admin area.
	 *
	 * @since 1.0.0
	 * @param string $hook The plugin page slug.
	 */
	public function mfw_admin_enqueue_scripts( $hook ) {

		$screen = get_current_screen();
		if ( isset( $screen->id ) && ( 'wp-swings_page_home' === $screen->id || 'wp-swings_page_membership_for_woocommerce_menu' === $screen->id ) ) {

			if ( ! wps_mfw_standard_check_multistep() ) {
				// js for the multistep from.
				$script_path      = '../../build/index.js';
				// Shipped as index-asset.php (WordPress file-naming standard); a fresh `wp-scripts build`
				// writes index.asset.php, which takes precedence when present.
				$script_asset_path = MEMBERSHIP_FOR_WOOCOMMERCE_DIR_PATH . 'build/index.asset.php';
				if ( ! file_exists( $script_asset_path ) ) {
					$script_asset_path = MEMBERSHIP_FOR_WOOCOMMERCE_DIR_PATH . 'build/index-asset.php';
				}
				$script_asset      = file_exists( $script_asset_path )
					? require $script_asset_path
					: array(
						'dependencies' => array(
							'wp-hooks',
							'wp-element',
							'wp-i18n',
							'wc-components',
						),
						'version'      => filemtime( $script_path ),
					);
				$script_url        = MEMBERSHIP_FOR_WOOCOMMERCE_DIR_URL . 'build/index.js';
				wp_register_script(
					'react-app-block',
					$script_url,
					$script_asset['dependencies'],
					$script_asset['version'],
					true
				);
				wp_enqueue_script( 'react-app-block' );
				wp_localize_script(
					'react-app-block',
					'frontend_ajax_object',
					array(
						'ajaxurl'            => admin_url( 'admin-ajax.php' ),
						'wps_standard_nonce' => wp_create_nonce( 'ajax-nonce' ),
						'redirect_url' => admin_url( 'admin.php?page=membership_for_woocommerce_menu' ),
						'products_list' => $this->get_products_for_multistep(),
						'is_pro_plugin' => $this->check_licence_of_pro_for_multistep(),
					)
				);
			}

			wp_enqueue_script( 'wps-mfw-select2', MEMBERSHIP_FOR_WOOCOMMERCE_DIR_URL . 'package/lib/select-2/membership-for-woocommerce-select2.js', array( 'jquery' ), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, false );

			wp_enqueue_script( 'wps-mfw-metarial-js', MEMBERSHIP_FOR_WOOCOMMERCE_DIR_URL . 'package/lib/material-design/material-components-web.min.js', array(), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, false );
			wp_enqueue_script( 'wps-mfw-metarial-js2', MEMBERSHIP_FOR_WOOCOMMERCE_DIR_URL . 'package/lib/material-design/material-components-v5.0-web.min.js', array(), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, false );
			wp_enqueue_script( 'wps-mfw-metarial-lite', MEMBERSHIP_FOR_WOOCOMMERCE_DIR_URL . 'package/lib/material-design/material-lite.min.js', array(), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, false );
			wp_enqueue_script( 'wps-mfw-datatable', MEMBERSHIP_FOR_WOOCOMMERCE_DIR_URL . 'package/lib/datatables.net/js/jquery.dataTables.min.js', array(), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, false );
			wp_enqueue_script( 'wps-mfw-datatable-btn', MEMBERSHIP_FOR_WOOCOMMERCE_DIR_URL . 'package/lib/datatables.net/buttons/dataTables.buttons.min.js', array(), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, false );
			wp_enqueue_script( 'wps-mfw-datatable-btn-2', MEMBERSHIP_FOR_WOOCOMMERCE_DIR_URL . 'package/lib/datatables.net/buttons/buttons.html5.min.js', array(), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, false );
			wp_register_script( $this->plugin_name . 'admin-js', MEMBERSHIP_FOR_WOOCOMMERCE_DIR_URL . 'admin/js/membership-for-woocommerce-admin.js', array( 'jquery', 'wps-mfw-select2', 'wps-mfw-metarial-js', 'wps-mfw-metarial-js2', 'wps-mfw-metarial-lite' ), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, false );
				wp_localize_script(
					$this->plugin_name . 'admin-js',
					'mfw_admin_param',
					array(
						'ajaxurl' => admin_url( 'admin-ajax.php' ),
						'reloadurl' => admin_url( 'admin.php?page=membership_for_woocommerce_menu' ),
						'mfw_gen_tab_enable' => get_option( 'mfw_radio_switch_demo' ),
						'mfw_admin_param_location' => ( admin_url( 'admin.php' ) . '?page=membership_for_woocommerce_menu&mfw_tab=membership-for-woocommerce-general' ),
						'mfw_expert_action' => Membership_For_Woocommerce_Talk_To_Expert_Form::AJAX_ACTION,
						'mfw_expert_nonce' => wp_create_nonce( Membership_For_Woocommerce_Talk_To_Expert_Form::NONCE_ACTION ),
					)
				);

				wp_enqueue_script( $this->plugin_name . 'admin-js' );
				if ( wps_mfw_standard_check_multistep() ) {
					wp_enqueue_script(
						'membership-for-woocommerce-talk-to-expert',
						MEMBERSHIP_FOR_WOOCOMMERCE_DIR_URL . 'admin/js/membership-for-woocommerce-talk-to-expert.js',
						array( 'jquery', $this->plugin_name . 'admin-js' ),
						MEMBERSHIP_FOR_WOOCOMMERCE_VERSION,
						false
					);
				}
				wp_enqueue_script( 'wps-admin-min-js', MEMBERSHIP_FOR_WOOCOMMERCE_DIR_URL . 'admin/js/wps-admin.min.js', array(), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, false );
			wp_enqueue_script( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'js/membership-for-woocommerce-admin.js', array( 'jquery' ), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, false );
			wp_localize_script(
				$this->plugin_name,
				'admin_ajax_obj',
				array(
					'ajaxurl'       => admin_url( 'admin-ajax.php' ),
					'nonce'         => wp_create_nonce( 'plan-import-nonce' ),
					'Plan'          => __( 'Plan ', 'membership-for-woocommerce' ),
					'Plan_warning'  => __( 'Title field can\'t be empty ', 'membership-for-woocommerce' ),
				)
			);

			// enqueue google captcha api library.
			if ( 'on' === get_option( 'wps_mfw_enable_google_recaptcha' ) ) {

				wp_enqueue_script( 'wpcaptcha-recaptcha', 'https://www.google.com/recaptcha/api.js', array(), $this->version, true );
			}

			wp_register_script( 'membership-for-woocommerce-registration-js', plugin_dir_url( __FILE__ ) . 'js/membership-for-woocommerce-registration.js', array( 'jquery' ), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, false );
			wp_localize_script(
				$this->plugin_name,
				'admin_registration_ajax_obj',
				array(
					'ajaxurl'                => admin_url( 'admin-ajax.php' ),
					'nonce'                  => wp_create_nonce( 'membership-registration-nonce' ),
					'is_api_enable'          => get_option( 'wps_membership_enable_api_settings', true ),
					'is_consumer_secret_set' => get_option( 'wps_membership_api_consumer_secret_keys', true ),
					'plan_name_error'        => __( 'Please Enter plan name !', 'membership-for-woocommerce' ),
					'plan_price_error'       => __( 'Please Enter plan Price !', 'membership-for-woocommerce' ),
					'plan_created_msg'       => __( 'Plan is created Successfully !', 'membership-for-woocommerce' ),
					'valid_access_msg'       => __( 'Please Enter valid duration !', 'membership-for-woocommerce' ),
				)
			);

			wp_enqueue_script( 'membership-for-woocommerce-registration-js', plugin_dir_url( __FILE__ ) . 'js/membership-for-woocommerce-registration.js', array( 'jquery' ), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, false );
		}

		if ( isset( $screen->id ) || isset( $screen->post_type ) ) {

			$pagescreen_post = $screen->post_type;
			$pagescreen_id   = $screen->id;
			if ( 'wps_cpt_membership' === $pagescreen_post || 'wps_cpt_membership' === $pagescreen_id || 'wp-swings_page_membership_for_woocommerce_menu' === $screen->id ) {

				wp_register_script( 'woocommerce_admin', WC()->plugin_url() . '/assets/js/admin/woocommerce_admin.js', array( 'jquery', 'jquery-blockui', 'jquery-ui-sortable', 'jquery-ui-widget', 'jquery-ui-core', 'jquery-tiptip', 'wc-enhanced-select' ), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, false );
				wp_register_script( $this->plugin_name . 'common', MEMBERSHIP_FOR_WOOCOMMERCE_DIR_URL . 'common/js/membership-for-woocommerce-common.js', array( 'jquery' ), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, false );
				wp_localize_script( $this->plugin_name . 'common', 'mfw_common_param', array( 'ajaxurl' => admin_url( 'admin-ajax.php' ) ) );
				wp_enqueue_script( $this->plugin_name . 'common' );

				$locale  = localeconv();
				$decimal = isset( $locale['decimal_point'] ) ? $locale['decimal_point'] : '.';
				$params  = array(
					/* translators: %s: decimal */
					'i18n_decimal_error'                => sprintf( esc_html__( 'Please enter with one decimal point (%s) without thousand separators.', 'membership-for-woocommerce' ), $decimal ),
					/* translators: %s: price decimal separator */
					'i18n_mon_decimal_error'            => sprintf( esc_html__( 'Please enter with one monetary decimal point (%s) without thousand separators and currency symbols.', 'membership-for-woocommerce' ), wc_get_price_decimal_separator() ),
					'i18n_country_iso_error'            => esc_html__( 'Please enter in country code with two capital letters.', 'membership-for-woocommerce' ),
					'i18n_sale_less_than_regular_error' => esc_html__( 'Please enter in a value less than the regular price.', 'membership-for-woocommerce' ),
					'i18n_delete_product_notice'        => esc_html__( 'This product has produced sales and may be linked to existing orders. Are you sure you want to delete it?', 'membership-for-woocommerce' ),
					'i18n_remove_personal_data_notice'  => esc_html__( 'This action cannot be reversed. Are you sure you wish to erase personal data from the selected orders?', 'membership-for-woocommerce' ),
					'decimal_point'                     => $decimal,
					'non_decimal_point'                 => wc_get_price_decimal_separator(),
					'ajax_url'                          => admin_url( 'admin-ajax.php' ),
					'strings'                           => array(
						'import_products' => esc_html__( 'Import', 'membership-for-woocommerce' ),
						'export_products' => esc_html__( 'Export', 'membership-for-woocommerce' ),
					),
					'nonces'                            => array(
						'gateway_toggle' => wp_create_nonce( 'woocommerce-toggle-payment-gateway-enabled' ),
					),
					'urls'                              => array(
						'import_products' => current_user_can( 'import' ) ? esc_url_raw( admin_url( 'edit.php?post_type=product&page=product_importer' ) ) : null,
						'export_products' => current_user_can( 'export' ) ? esc_url_raw( admin_url( 'edit.php?post_type=product&page=product_exporter' ) ) : null,
					),
				);

				wp_localize_script( 'woocommerce_admin', 'woocommerce_admin', $params );
				wp_enqueue_script( 'woocommerce_admin' );
				wp_enqueue_script( 'membership-for-woocommerce-select2', plugin_dir_url( __FILE__ ) . 'js/select2.min.js', array( 'jquery' ), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, false );
				wp_enqueue_script( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'js/membership-for-woocommerce-admin.js', array( 'jquery' ), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, false );
				wp_localize_script(
					$this->plugin_name,
					'admin_ajax_obj',
					array(
						'ajaxurl'      => admin_url( 'admin-ajax.php' ),
						'nonce'        => wp_create_nonce( 'plan-import-nonce' ),
						'Plan'         => __( 'Plan ', 'membership-for-woocommerce' ),
						'Plan_warning' => __( 'Title field can\'t be empty ', 'membership-for-woocommerce' ),
						'is_captcha_site_key' => get_option( 'wps_mfw_site_captcha_key' ),
					)
				);

				wp_enqueue_script( 'wps_membership_for_woo_add_new_plan_script', plugin_dir_url( __FILE__ ) . 'js/wps_membership_for_woo_add_new_plan_script.js', array( 'woocommerce_admin', 'wc-enhanced-select' ), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, false );
				wp_localize_script(
					'wps_membership_for_woo_add_new_plan_script',
					'add_new_obj',
					array(
						'ajax_url'  => admin_url( 'admin-ajax.php' ),
						'wps_nonce' => wp_create_nonce( 'wps-offer-nonce' ),
					)
				);

				wp_enqueue_script( 'wp-color-picker' );
				add_thickbox();
				wp_enqueue_media();
				wp_enqueue_script( 'jquery-ui-dialog' );
				wp_enqueue_script( 'wps_mmebership_sweet_alert', plugin_dir_url( __FILE__ ) . 'js/sweet-alert2.js', array( 'jquery' ), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, false );
			}

			if ( 'wps_cpt_members' === $pagescreen_post || 'wps_cpt_members' === $pagescreen_id ) {

				wp_enqueue_script( 'members-admin-script', plugin_dir_url( __FILE__ ) . 'js/membership-for-woo-member-admin.js', array( 'jquery' ), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, false );
				wp_enqueue_script( 'membership-for-woocommerce-select2', plugin_dir_url( __FILE__ ) . 'js/select2.min.js', array( 'jquery' ), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, false );
				wp_localize_script(
					'members-admin-script',
					'members_admin_obj',
					array(
						'ajaxurl' => admin_url( 'admin-ajax.php' ),
						'nonce'   => wp_create_nonce( 'members-nonce' ),
						'wsfw_ajax_error' => 'there is some ajax error on the site!',
					)
				);
			}
		}

		wp_enqueue_script( 'membership-for-woocommerce-product-edit-admin', plugin_dir_url( __FILE__ ) . 'js/membership-for-woocommerce-product-edit-admin.js', array( 'jquery' ), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, false );
		wp_localize_script(
			'membership-for-woocommerce-product-edit-admin',
			'wps_product_edit_param',
			array(
				'ajaxurl'          => admin_url( 'admin-ajax.php' ),
				'nonce'            => wp_create_nonce( 'wps_membership_nonce' ),
				'prod_id'          => get_option( 'wps_membership_default_product' ),
			)
		);
	}

	/**
	 * Check licence of pro for multistep.
	 *
	 * @return string
	 */
	public function check_licence_of_pro_for_multistep() {
		$return = 'false';
		if ( function_exists( 'check_membership_pro_plugin_is_active' ) ) {
			$check_licence = check_membership_pro_plugin_is_active();
			if ( $check_licence ) {

				$return = 'true';
			}
		}
		return $return;
	}

	/**
	 * Load products for multistep.
	 *
	 * @return array
	 */
	public function get_products_for_multistep() {
		$products_array = array();
		$args           = array(
			'post_type'      => 'product',
			'posts_per_page' => 10,
			'post_status' => 'publish',
		);

		$loop = new WP_Query( $args );
		while ( $loop->have_posts() ) :
			$loop->the_post();
			global $product;
			$products_array [ $product->get_id() ] = $product->get_name();
		endwhile;
		wp_reset_postdata();
		return $products_array;
	}

	/**
	 * Adding settings menu for Membership For WooCommerce.
	 *
	 * @since 1.0.0
	 */
	public function mfw_options_page() {
		global $submenu;

		if ( empty( $GLOBALS['admin_page_hooks']['wps-plugins'] ) ) {
			add_menu_page( 'WP Swings', 'WP Swings', 'manage_options', 'wps-plugins', array( $this, 'wps_plugins_listing_page' ), MEMBERSHIP_FOR_WOOCOMMERCE_DIR_URL . 'admin/image/wpswings_logo.png', 65 );

			if ( wps_mfw_standard_check_multistep() ) {
				add_submenu_page( 'wps-plugins', 'Home', 'Home', 'manage_options', 'home', array( $this, 'wpswings_welcome_callback_function' ), 1 );
			}
			$mfw_menus =

			/**
			 * Filter to add plugin menu.
			 *
			 * @since 1.0.0
			 */
			apply_filters( 'wps_add_plugins_menus_array', array() );
			if ( is_array( $mfw_menus ) && ! empty( $mfw_menus ) ) {
				foreach ( $mfw_menus as $mfw_key => $mfw_value ) {
					add_submenu_page( 'wps-plugins', $mfw_value['name'], $mfw_value['name'], 'manage_options', $mfw_value['menu_link'], array( $mfw_value['instance'], $mfw_value['function'] ) );
				}
			}
		} elseif ( ! empty( $submenu['wps-plugins'] ) && is_array( $submenu['wps-plugins'] ) ) {

			$found = false;
			// check home is exist or not.
			foreach ( $submenu['wps-plugins'] as $sub_array ) {
				if ( in_array( 'Home', $sub_array ) ) {

					$found = true;
					break;
				}
			}

			// if home is not exist then add home submenu.
			if ( ! $found && wps_mfw_standard_check_multistep() ) {

				add_submenu_page( 'wps-plugins', 'Home', 'Home', 'manage_options', 'home', array( $this, 'wpswings_welcome_callback_function' ), 1 );
			}
		}
	}

	/**
	 *
	 * Adding the default menu into the WordPress menu.
	 *
	 * @name wpswings_callback_function
	 * @since 1.0.0
	 */
	public function wpswings_welcome_callback_function() {
		include MEMBERSHIP_FOR_WOOCOMMERCE_DIR_PATH . 'admin/partials/membership-for-woocommerce-welcome.php';
	}

	/**
	 * Removing default submenu of parent menu in backend dashboard
	 *
	 * @since 1.0.0
	 */
	public function wps_mfw_remove_default_submenu() {
		global $submenu;
		if ( is_array( $submenu ) && array_key_exists( 'wps-plugins', $submenu ) ) {
			if ( isset( $submenu['wps-plugins'][0] ) ) {
				unset( $submenu['wps-plugins'][0] );
			}
		}
	}

	/**
	 * Membership For WooCommerce mfw_admin_submenu_page.
	 *
	 * @since 1.0.0
	 * @param array $menus Marketplace menus.
	 */
	public function mfw_admin_submenu_page( $menus = array() ) {

		$menus[] = array(
			'name'            => __( 'Membership For WooCommerce', 'membership-for-woocommerce' ),
			'slug'            => 'membership_for_woocommerce_menu',
			'menu_link'       => 'membership_for_woocommerce_menu',
			'instance'        => $this,
			'function'        => 'mfw_options_menu_html',
		);
		return $menus;
	}

	/**
	 * Membership For WooCommerce wps_plugins_listing_page.
	 *
	 * @since 1.0.0
	 */
	public function wps_plugins_listing_page() {
		$active_marketplaces =

		/**
		 * Filter to add menus.
		 *
		 * @since 1.0.0
		 */
		apply_filters( 'wps_add_plugins_menus_array', array() );
		if ( is_array( $active_marketplaces ) && ! empty( $active_marketplaces ) ) {
			include MEMBERSHIP_FOR_WOOCOMMERCE_DIR_PATH . 'admin/partials/welcome.php';
		}
	}

	/**
	 * Membership For WooCommerce admin menu page.
	 *
	 * @since 1.0.0
	 */
	public function mfw_options_menu_html() {

		include_once MEMBERSHIP_FOR_WOOCOMMERCE_DIR_PATH . 'admin/partials/membership-for-woocommerce-admin-dashboard.php';
	}

	/**
	 * Mwb_developer_admin_hooks_listing.
	 *
	 * @return array
	 */
	public function wps_developer_admin_hooks_listing() {
		$admin_hooks = array();
		$val         = self::wps_developer_hooks_function( MEMBERSHIP_FOR_WOOCOMMERCE_DIR_PATH . 'admin/' );
		if ( ! empty( $val['hooks'] ) ) {

			$admin_hooks[] = $val['hooks'];
			unset( $val['hooks'] );
		}

		$data = array();
		foreach ( $val['files'] as $v ) {
			if ( 'css' !== $v && 'js' !== $v && 'images' !== $v ) {

				$helo = self::wps_developer_hooks_function( MEMBERSHIP_FOR_WOOCOMMERCE_DIR_PATH . 'admin/' . $v . '/' );
				if ( ! empty( $helo['hooks'] ) ) {

					$admin_hooks[] = $helo['hooks'];
					unset( $helo['hooks'] );
				}

				if ( ! empty( $helo ) ) {
					$data[] = $helo;
				}
			}
		}
		return $admin_hooks;
	}

	/**
	 * Mwb_developer_public_hooks_listing.
	 */
	public function wps_developer_public_hooks_listing() {

		$public_hooks = array();
		$val          = self::wps_developer_hooks_function( MEMBERSHIP_FOR_WOOCOMMERCE_DIR_PATH . 'public/' );
		if ( ! empty( $val['hooks'] ) ) {

			$public_hooks[] = $val['hooks'];
			unset( $val['hooks'] );
		}

		$data = array();
		foreach ( $val['files'] as $v ) {
			if ( 'css' !== $v && 'js' !== $v && 'images' !== $v ) {

				$helo = self::wps_developer_hooks_function( MEMBERSHIP_FOR_WOOCOMMERCE_DIR_PATH . 'public/' . $v . '/' );
				if ( ! empty( $helo['hooks'] ) ) {

					$public_hooks[] = $helo['hooks'];
					unset( $helo['hooks'] );
				}

				if ( ! empty( $helo ) ) {
					$data[] = $helo;
				}
			}
		}
		return $public_hooks;
	}

	/**
	 * Mwb_developer_hooks_function.
	 *
	 * @param mixed $path is the path of file.
	 */
	public function wps_developer_hooks_function( $path ) {
		$all_hooks = array();
		$scan      = scandir( $path );
		$response  = array();
		if ( ! empty( $scan ) && is_array( $scan ) ) {
			foreach ( $scan as $file ) {
				if ( strpos( $file, '.php' ) ) {

					$myfile = file( $path . $file );
					foreach ( $myfile as $key => $lines ) {
						if ( preg_match( '/do_action/i', $lines ) && ! strpos( $lines, 'str_replace' ) && ! strpos( $lines, 'preg_match' ) ) {

							$all_hooks[ $key ]['action_hook'] = $lines;
							$all_hooks[ $key ]['desc']        = $myfile[ $key - 1 ];
						}

						if ( preg_match( '/apply_filters/i', $lines ) && ! strpos( $lines, 'str_replace' ) && ! strpos( $lines, 'preg_match' ) ) {

							$all_hooks[ $key ]['filter_hook'] = $lines;
							$all_hooks[ $key ]['desc']        = $myfile[ $key - 1 ];
						}
					}
				} elseif ( strpos( $file, '.' ) == '' && strpos( $file, '.' ) !== 0 ) {
					$response['files'][] = $file;
				}
			}
		}

		if ( ! empty( $all_hooks ) ) {
			$response['hooks'] = $all_hooks;
		}
		return $response;
	}

	/**
	 * Membership For WooCommerce admin menu page.
	 *
	 * @since 1.0.0
	 * @param array $mfw_settings_general Settings fields.
	 */
	public function mfw_admin_general_settings_page( $mfw_settings_general ) {

		$instance = $this->global_class;

		$wps_membership_global_settings = ! empty( get_option( 'wps_membership_global_options' ) ) ? get_option( 'wps_membership_global_options' ) : $instance->default_global_options();
		if ( ! empty( $wps_membership_global_settings ) ) {
			$wps_membership_global_settings = array();
		}

		$wps_membership_global_settings['wps_membership_enable_plugin']       = ! empty( get_option( 'wps_membership_enable_plugin' ) ) ? get_option( 'wps_membership_enable_plugin' ) : '';
		$wps_membership_global_settings['wps_membership_delete_data']         = ! empty( get_option( 'wps_membership_delete_data' ) ) ? get_option( 'wps_membership_delete_data' ) : '';
		$wps_membership_global_settings['wps_membership_email_subject']       = ! empty( get_option( 'wps_membership_email_subject' ) ) ? get_option( 'wps_membership_email_subject' ) : '';
		$wps_membership_global_settings['wps_membership_email_content']       = ! empty( get_option( 'wps_membership_email_content' ) ) ? get_option( 'wps_membership_email_content' ) : '';
		$wps_membership_global_settings['wps_membership_for_woo_delete_data'] = ! empty( get_option( 'wps_membership_for_woo_delete_data' ) ) ? get_option( 'wps_membership_for_woo_delete_data' ) : '';
		$wps_membership_global_settings['wps_membership_attach_invoice']      = ! empty( get_option( 'wps_membership_attach_invoice' ) ) ? get_option( 'wps_membership_attach_invoice' ) : '';
		$wps_membership_global_settings['wps_membership_invoice_address']     = ! empty( get_option( 'wps_membership_invoice_address' ) ) ? get_option( 'wps_membership_invoice_address' ) : '';
		$wps_membership_global_settings['wps_membership_invoice_phone']       = ! empty( get_option( 'wps_membership_invoice_phone' ) ) ? get_option( 'wps_membership_invoice_phone' ) : '';
		$wps_membership_global_settings['wps_membership_invoice_email']       = ! empty( get_option( 'wps_membership_invoice_email' ) ) ? get_option( 'wps_membership_invoice_email' ) : '';
		$wps_membership_global_settings['wps_membership_invoice_logo']        = ! empty( get_option( 'wps_membership_invoice_logo' ) ) ? get_option( 'wps_membership_invoice_logo' ) : '';

		/**
		 * Filter for global setting.
		 *
		 * @since 1.0.0
		 */
		$wps_membership_global_settings = apply_filters( 'mfw_wps_membership_global_settings', $wps_membership_global_settings );
		update_option( 'wps_membership_global_options', $wps_membership_global_settings );

		$wps_membership_attach_invoice      = ! empty( $wps_membership_global_settings['wps_membership_attach_invoice'] ) ? $wps_membership_global_settings['wps_membership_attach_invoice'] : '';
		$wps_membership_attach_invoice_data = '';
		$mfw_settings_general_before        = array(
			array(
				'title'       => __( 'Enable Membership Plans', 'membership-for-woocommerce' ),
				'type'        => 'radio-switch',
				'description' => __( 'Enable plugin to start the functionality.', 'membership-for-woocommerce' ),
				'id'          => 'wps_membership_enable_plugin',
				'value'       => get_option( 'wps_membership_enable_plugin' ),
				'class'       => 'mfw-radio-switch-class',
				'options'     => array(
					'yes'     => __( 'YES', 'membership-for-woocommerce' ),
					'no'      => __( 'NO', 'membership-for-woocommerce' ),
				),
			),

			array(
				'title'       => __( 'Delete data at Uninstall', 'membership-for-woocommerce' ),
				'type'        => 'radio-switch',
				'description' => __( 'If enabled, this will delete all data at plugin uninstall.', 'membership-for-woocommerce' ),
				'id'          => 'wps_membership_for_woo_delete_data',
				'value'       => get_option( 'wps_membership_for_woo_delete_data' ),
				'class'       => 'mfw-radio-switch-class',
				'options'     => array(
					'yes'     => __( 'YES', 'membership-for-woocommerce' ),
					'no'      => __( 'NO', 'membership-for-woocommerce' ),
				),
			),
			array(
				'title'       => __( 'Create User after payment done', 'membership-for-woocommerce' ),
				'type'        => 'radio-switch',
				'description' => __( 'Enable this to create user when payment is done.', 'membership-for-woocommerce' ),
				'id'          => 'wps_membership_create_user_after_payment',
				'value'       => get_option( 'wps_membership_create_user_after_payment' ),
				'class'       => 'mfw-radio-switch-class',
				'options'     => array(
					'yes'     => __( 'YES', 'membership-for-woocommerce' ),
					'no'      => __( 'NO', 'membership-for-woocommerce' ),
				),
			),
			array(
				'title'       => __( 'Allow your members to Cancel their membership accounts.', 'membership-for-woocommerce' ),
				'type'        => 'radio-switch',
				'description' => __( 'Enable this Allow your members to Cancel their membership accounts.', 'membership-for-woocommerce' ),
				'id'          => 'wps_membership_allow_cancel_membership',
				'value'       => get_option( 'wps_membership_allow_cancel_membership' ),
				'class'       => 'mfw-radio-switch-class',
				'options'     => array(
					'yes'     => __( 'YES', 'membership-for-woocommerce' ),
					'no'      => __( 'NO', 'membership-for-woocommerce' ),
				),
			),
			array(
				'title'       => __( 'Create member on Processing order status.', 'membership-for-woocommerce' ),
				'type'        => 'radio-switch',
				'description' => __( 'Enable this Create member on processing order status.', 'membership-for-woocommerce' ),
				'id'          => 'wps_membership_create_member_on_processing',
				'value'       => get_option( 'wps_membership_create_member_on_processing' ),
				'class'       => 'mfw-radio-switch-class',
				'options'     => array(
					'yes'     => __( 'YES', 'membership-for-woocommerce' ),
					'no'      => __( 'NO', 'membership-for-woocommerce' ),
				),
			),
			array(
				'title'       => __( 'Restrict how many units of a product a customer can buy', 'membership-for-woocommerce' ),
				'type'        => 'radio-switch',
				'description' => __( 'This setting works globally, but once a user becomes a member and purchases a membership, product purchase limitations will apply based on their membership level.', 'membership-for-woocommerce' ),
				'id'          => 'wps_msfw_enable_product_limit_restriction_globally',
				'value'       => get_option( 'wps_msfw_enable_product_limit_restriction_globally' ),
				'options'     => array(
					'yes' => __( 'YES', 'membership-for-woocommerce' ),
					'no'  => __( 'NO', 'membership-for-woocommerce' ),
				),
			),
			array(
				'title'       => __( 'Set quantity limit', 'membership-for-woocommerce' ),
				'type'        => 'number',
				'description' => __( 'Limit the maximum product quantity a user can purchase.', 'membership-for-woocommerce' ),
				'id'          => 'wps_msfw_global_product_purchase_limit_qty',
				'value'       => get_option( 'wps_msfw_global_product_purchase_limit_qty' ),
				'placeholder' => __( 'Set per-user product purchase restrictions', 'membership-for-woocommerce' ),
			),

		);
		$after_email = array();

		/**
		 * Filter to attach invoice data.
		 *
		 * @since 1.0.0
		 */
		$after_email                 = apply_filters( 'wps_membership_set_attach_invoice_data_after_email', $after_email );
		$mfw_settings_general_before = array_merge( $mfw_settings_general_before, $after_email );
		$mfw_settings_general_button = array(
			array(
				'type'  => 'multi-button',
				'id'    => 'mfw_button_demo',
				'button_text' => __( 'Save Settings', 'membership-for-woocommerce' ),
				'class' => 'mfw-button-class',
				'multi-class' => 'wps_mfw_floating_button',
			),
		);
		$mfw_settings_general = array_merge( $mfw_settings_general_before, $mfw_settings_general_button );
		return $mfw_settings_general;
	}

	/**
	 * Membership For WooCommerce save tab settings.
	 *
	 * @since 1.0.0
	 */
	public function mfw_admin_save_tab_settings() {

		global $mfw_wps_mfw_obj;
		if ( isset( $_POST['mfw_button_demo'] )
			&& ( ! empty( $_POST['wps_tabs_nonce'] )
			&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wps_tabs_nonce'] ) ), 'admin_save_data' ) )
		) {

			$screen = get_current_screen();
			if ( isset( $screen->id ) && 'wp-swings_page_home' === $screen->id ) {
				$enable_tracking = ! empty( $_POST['mfw_enable_tracking'] ) ? sanitize_text_field( wp_unslash( $_POST['mfw_enable_tracking'] ) ) : '';
				update_option( 'mfw_enable_tracking', $enable_tracking );
				return;
			}

			$wps_mfw_gen_flag     = false;
			$mfw_genaral_settings =

			/**
			 * Filter for general setting.
			 *
			 * @since 1.0.0
			 */
			apply_filters( 'mfw_general_settings_array', array() );
			$mfw_button_index     = array_search( 'submit', array_column( $mfw_genaral_settings, 'type' ) );
			if ( isset( $mfw_button_index ) && ( null == $mfw_button_index || '' == $mfw_button_index ) ) {

				$mfw_button_index = array_search( 'multi-button', array_column( $mfw_genaral_settings, 'type' ) );
			}

			if ( isset( $mfw_button_index ) && '' !== $mfw_button_index ) {

				unset( $mfw_genaral_settings[ $mfw_button_index ] );
				if ( is_array( $mfw_genaral_settings ) && ! empty( $mfw_genaral_settings ) ) {
					foreach ( $mfw_genaral_settings as $mfw_genaral_setting ) {

						if ( isset( $mfw_genaral_setting['id'] ) && '' !== $mfw_genaral_setting['id'] ) {
							if ( isset( $_POST[ $mfw_genaral_setting['id'] ] ) ) {

								update_option( $mfw_genaral_setting['id'], is_array( $_POST[ $mfw_genaral_setting['id'] ] ) ? map_deep( wp_unslash( $_POST[ $mfw_genaral_setting['id'] ] ), 'sanitize_text_field' ) : sanitize_text_field( wp_unslash( $_POST[ $mfw_genaral_setting['id'] ] ) ) );
							} else {

								update_option( $mfw_genaral_setting['id'], '' );
							}
						} else {

							$wps_mfw_gen_flag = true;
						}
					}
				}

				if ( $wps_mfw_gen_flag ) {

					$wps_mfw_error_text = esc_html__( 'Id of some field is missing', 'membership-for-woocommerce' );
					$mfw_wps_mfw_obj->wps_mfw_plug_admin_notice( $wps_mfw_error_text, 'error' );
				} else {

					$wps_mfw_error_text = esc_html__( 'Settings saved !', 'membership-for-woocommerce' );
					$mfw_wps_mfw_obj->wps_mfw_plug_admin_notice( $wps_mfw_error_text, 'success' );
				}
			}
		}
	}

	/**
	 * Setting for add plan sub tab.
	 *
	 * @param array $mfw_add_plans_settings_array contains array.
	 * @return array
	 */
	public function wps_mfw_add_plans_settings_array( $mfw_add_plans_settings_array ) {
		$mfw_add_plans_settings_array = array(
			array(
				'title'       => __( 'Enter Plan name', 'membership-for-woocommerce' ),
				'type'        => 'text',
				'description' => __( 'Enter the name for the membership plans you are creating.', 'membership-for-woocommerce' ),
				'id'          => 'wps_mfw_reg_plan_name',
				'placeholder' => __( 'Enter Plan name', 'membership-for-woocommerce' ),
			),

			array(
				'title'       => __( 'Enter plan price', 'membership-for-woocommerce' ),
				'type'        => 'number',
				'description' => __( 'Enter the price for the membership plans you are creating.', 'membership-for-woocommerce' ),
				'id'          => 'wps_mfw_reg_plan_price',
				'placeholder' => __( 'Enter plan price', 'membership-for-woocommerce' ),
			),
			array(
				'title'       => __( 'Set Access Type( Expiry of plan )', 'membership-for-woocommerce' ),
				'type'        => 'access_type',
				'description' => __( 'Set the expiry of the membership plan.', 'membership-for-woocommerce' ),
				'id'          => 'wps_mfw_access_type',
				'placeholder' => 'Enter Plan Price',
			),

			array(
				'type'        => 'button',
				'id'          => 'wps_create_membership_plan_button',
				'button_text' => __( 'Create plan', 'membership-for-woocommerce' ),
				'class'       => 'mfw-button-class',
			),
		);
		return $mfw_add_plans_settings_array;
	}

	/**
	 * Sanitation for an array
	 *
	 * @param mixed $wps_input_array for array value.
	 * @return array
	 */
	public function wps_sanitize_array( $wps_input_array ) {

		if ( ! empty( $wps_input_array ) && is_array( $wps_input_array ) ) {
			foreach ( $wps_input_array as $wps_input_array_key => $wps_input_array_value ) {

				$wps_input_array_key   = sanitize_text_field( $wps_input_array_key );
				$wps_input_array_value = sanitize_text_field( $wps_input_array_value );
			}
		}
		return $wps_input_array;
	}

	/**
	 * Custom post type to display the list of all members.
	 *
	 * @since 1.0.0
	 */
	public function wps_membership_for_woo_cpt_members() {

		$labels = array(
			'name'               => esc_html__( 'Members', 'membership-for-woocommerce' ),
			'singular_name'      => esc_html__( 'Member', 'membership-for-woocommerce' ),
			'add_new'            => esc_html__( 'Add Member', 'membership-for-woocommerce' ),
			'add_new_item'       => esc_html__( 'Add New Member', 'membership-for-woocommerce' ),
			'all_items'          => esc_html__( 'All Members', 'membership-for-woocommerce' ),
			'edit_item'          => esc_html__( 'Edit Member', 'membership-for-woocommerce' ),
			'new_item'           => esc_html__( 'New Member', 'membership-for-woocommerce' ),
			'view_item'          => esc_html__( 'View Member', 'membership-for-woocommerce' ),
			'search_items'       => esc_html__( 'Search Members', 'membership-for-woocommerce' ),
			'not_found'          => esc_html__( 'No Members Found', 'membership-for-woocommerce' ),
			'not_found_in_trash' => esc_html__( 'No Members Found In Trash', 'membership-for-woocommerce' ),
		);

		register_post_type(
			'wps_cpt_members',
			array(
				'labels'               => $labels,
				'public'               => true,
				'has_archive'          => false,
				'publicly_queryable'   => true,
				'query_var'            => true,
				'capability_type'      => 'post',
				'hierarchical'         => false,
				'show_in_admin_bar'    => false,
				'show_in_menu'         => 'edit.php?post_type=wps_cpt_membership',
				'menu_icon'            => 'dashicons-businessperson',
				'description'          => esc_html__( 'Displays the list of all members.', 'membership-for-woocommerce' ),
				'register_meta_box_cb' => array( $this, 'membership_for_woo_members_metabox' ),
				'exclude_from_search'  => false,
				'rewrite'              => array(
					'slug' => esc_html__( 'members', 'membership-for-woocommerce' ),
				),
			)
		);
	}

	/**
	 * Remove post type support from Members post type
	 */
	public function membership_for_woo_remove_fields() {

		remove_post_type_support( 'wps_cpt_members', 'title' );
		remove_post_type_support( 'wps_cpt_members', 'editor' );
	}

	/**
	 * Remove bulk actions for members post.
	 *
	 * @param array $actions An array of bulk actions options.
	 *
	 * @return array.
	 * @since 1.0.0
	 */
	public function membership_for_woo_members_remove_bulkaction( $actions ) {
		unset( $actions['edit'] );
		return $actions;
	}

	/**
	 * Remove quick edit from members.
	 *
	 * @param array $actions An array of quick action on hover.
	 *
	 * @return array.
	 * @since 1.0.0
	 */
	public function membership_for_woo_remove_quick_edit( $actions ) {

		global $post;
		if ( 'wps_cpt_members' == $post->post_type ) {
			unset( $actions['trash'] );
			unset( $actions['view'] );
			unset( $actions['inline hide-if-no-js'] );
		}

		if ( 'wps_cpt_membership' == $post->post_type ) {

			unset( $actions['view'] );
		}
		return $actions;
	}

	/**
	 * Register custom meta box for members custom post type.
	 *
	 * @since 1.0.0
	 */
	public function membership_for_woo_members_metabox() {

		// Add membership details metabox.
		add_meta_box( 'members_meta_box', esc_html__( 'Membership Details', 'membership-for-woocommerce' ), array( $this, 'wps_members_metabox_callback' ), 'wps_cpt_members' );

		// Add billing details metabox.
		add_meta_box( 'members_metabox_billing', esc_html__( 'Billing details', 'membership-for-woocommerce' ), array( $this, 'wps_members_metabox_billing' ), 'wps_cpt_members', 'normal', 'high' );

		// Remove sumitdiv metabox for wps_cpt_members.
		remove_meta_box( 'submitdiv', 'wps_cpt_members', 'side' );

		// Add custom member actions metabox.
		add_meta_box( '_submitdiv', esc_html__( 'Member actions', 'membership-for-woocommerce' ), array( $this, 'member_actions_callback' ), 'wps_cpt_members', 'side', 'core' );
	}

	/**
	 * Members billing metabox callback.
	 *
	 * @param object $post is the post object.
	 * @since 1.0.0
	 */
	public function wps_members_metabox_billing( $post ) {

		$member         = $post;
		$member_details = wps_membership_get_meta_data( $post->ID, 'billing_details', true );
		$instance       = $this->global_class;
		wc_get_template(
			'admin/partials/templates/members-templates/wps-members-plans-billing.php',
			array(
				'member_details' => $member_details,
				'instance'       => $instance,
				'post'           => $member,
			),
			'',
			MEMBERSHIP_FOR_WOOCOMMERCE_DIR_PATH
		);
	}

	/**
	 * Ajax callback for getting states.
	 */
	public function wps_membership_get_states() {

		// Nonce verify.
		check_ajax_referer( 'members-nonce', 'nonce' );

		$country_code  = ! empty( $_POST['country'] ) ? sanitize_text_field( wp_unslash( $_POST['country'] ) ) : '';
		$country_class = new WC_Countries();
		$states        = $country_class->__get( 'states' );
		$states        = ! empty( $states[ $country_code ] ) ? $states[ $country_code ] : array();
		$result        = '';
		if ( ! empty( $states ) && is_array( $states ) ) {
			foreach ( $states as $state_code => $name ) {

				$result .= '<option value="' . $state_code . '">' . $name . '</option>';
			}
			//phpcs:disable
			echo esc_attr( $result ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			//phpcs:enable
		}
		wp_die();
	}

	/**
	 * Members publish metabox callback.
	 *
	 * @param object $post Post object.
	 * @since 1.0.0
	 */
	public function member_actions_callback( $post ) {

		$member   = $post;
		$actions  = wps_membership_get_meta_data( $post->ID, 'member_actions', true );
		$status   = wps_membership_get_meta_data( $post->ID, 'member_status', true );
		$plan_obj = wps_membership_get_meta_data( $post->ID, 'plan_obj', true );
		wc_get_template(
			'admin/partials/templates/members-templates/wps-members-actions.php',
			array(
				'post'    => $member,
				'actions' => $actions,
				'status'  => $status,
				'plan_id' => ! empty( $plan_obj['ID'] ) ? $plan_obj['ID'] : 0,
			),
			'',
			MEMBERSHIP_FOR_WOOCOMMERCE_DIR_PATH
		);
	}

	/**
	 * Members metabox callback.
	 *
	 * @param object $post is the post object.
	 * @since 1.0.0
	 */
	public function wps_members_metabox_callback( $post ) {

		// Add a single nonce field to post.
		wp_nonce_field( 'wps_members_creation_nonce', 'wps_members_nonce_field' );

		$plan     = wps_membership_get_meta_data( $post->ID, 'plan_obj', true );
		$instance = $this->global_class;
		wc_get_template(
			'admin/partials/templates/members-templates/wps-members-plans-details.php',
			array(
				'plan'     => $plan,
				'instance' => $instance,
			),
			'',
			MEMBERSHIP_FOR_WOOCOMMERCE_DIR_PATH
		);
	}

	/**
	 * Custom post type for membership plans creation and settings.
	 *
	 * @since 1.0.0
	 */
	public function wps_membership_for_woo_cpt_membership() {

		$labels = array(
			'name'               => esc_html__( 'Memberships', 'membership-for-woocommerce' ),
			'singular_name'      => esc_html__( 'Membership', 'membership-for-woocommerce' ),
			'add_new'            => esc_html__( 'Add Membership plans', 'membership-for-woocommerce' ),
			'all_items'          => esc_html__( 'All Membership plans', 'membership-for-woocommerce' ),
			'add_new_item'       => esc_html__( 'Add New Membership plan', 'membership-for-woocommerce' ),
			'edit_item'          => esc_html__( 'Edit Membership plan', 'membership-for-woocommerce' ),
			'new_item'           => esc_html__( 'New Membership plan', 'membership-for-woocommerce' ),
			'view_item'          => esc_html__( 'View Membership plan', 'membership-for-woocommerce' ),
			'search_item'        => esc_html__( 'Search Membership plan', 'membership-for-woocommerce' ),
			'not_found'          => esc_html__( 'No Membership plans Found', 'membership-for-woocommerce' ),
			'not_found_in_trash' => esc_html__( 'No Membership plans Found In Trash', 'membership-for-woocommerce' ),
		);

		register_post_type(
			'wps_cpt_membership',
			array(
				'labels'               => $labels,
				'public'               => true,
				'has_archive'          => false,
				'show_ui'              => true,
				'publicly_queryable'   => true,
				'query_var'            => true,
				'capability_type'      => 'post',
				'hierarchical'         => false,
				'show_in_admin_bar'    => false,
				'show_in_menu'         => true,
				'menu_position'        => null,
				'menu_icon'            => 'dashicons-buddicons-buddypress-logo',
				'description'          => esc_html__( 'Membership Plans will be created here.', 'membership-for-woocommerce' ),
				'register_meta_box_cb' => array( $this, 'wps_membership_for_woo_meta_box' ),
				'supports'             => array(
					'title',
					'editor',
				),
				'exclude_from_search'  => false,
				'rewrite'              => array(
					'slug' => esc_html__( 'membership', 'membership-for-woocommerce' ),
				),
			)
		);
	}

	/**
	 * Register Custom Meta box for Membership plans creation.
	 *
	 * @since 1.0.0
	 */
	public function wps_membership_for_woo_meta_box() {

		add_meta_box( 'members_meta_box', esc_html__( 'Create Plan     ', 'membership-for-woocommerce' ), array( $this, 'wps_membership_meta_box_callback' ), 'wps_cpt_membership' );
	}

	/**
	 * Callback funtion for custom meta boxes.
	 *
	 * @param string $post Current post object.
	 *
	 * @since 1.0.0
	 */
	public function wps_membership_meta_box_callback( $post ) {

		$this->set_plan_creation_fields( get_the_ID() );
		$settings_fields = $this->settings_fields;
		$instance        = $this->global_class;
		wc_get_template(
			'admin/partials/templates/membership-templates/wps-membership-plans-creation.php',
			array(
				'settings_fields' => $settings_fields,
				'instance'        => $instance,
			),
			'',
			MEMBERSHIP_FOR_WOOCOMMERCE_DIR_PATH
		);
	}

	/**
	 * Set default fields  of membership plans
	 *
	 * @param int $post_id Post ID.
	 *
	 * @since 1.0.0
	 */
	public function set_plan_creation_fields( $post_id ) {

		if ( ! empty( $this->get_plans_default_value() && is_array( $this->get_plans_default_value() ) ) ) {
			foreach ( $this->get_plans_default_value() as $plan_key => $plan_value ) {

				$default                       = ! empty( $plan_value['default'] ) ? $plan_value['default'] : '';
				$data                          = wps_membership_get_meta_data( $post_id, $plan_key, true );
				$this->settings_fields[ $plan_key ] = ! empty( $data ) ? $data : $default;
			}
		}
	}

	/**
	 * Define Membership default settings fields.
	 *
	 * @return array
	 *
	 * @since 1.0.0
	 */
	public function get_plans_default_value() {

		$fields = array(
			'wps_membership_plan_price'                  => array( 'default' => '0' ),
			'wps_membership_plan_info'                   => array( 'default' => '' ),
			'wps_membership_plan_name_access_type'       => array( 'default' => 'lifetime' ),
			'wps_membership_plan_duration'               => array( 'default' => '' ),
			'wps_membership_plan_duration_type'          => array( 'default' => 'days' ),
			'wps_membership_subscription'                => array( 'default' => 'no' ),
			'wps_membership_subscription_expiry'         => array( 'default' => '0' ),
			'wps_membership_subscription_expiry_type'    => array( 'default' => 'days' ),
			'wps_membership_plan_recurring'              => array( 'default' => '' ),
			'wps_membership_plan_access_type'            => array( 'default' => 'immediate_type' ),
			'wps_membership_plan_time_duration'          => array( 'default' => '0' ),
			'wps_membership_plan_time_duration_type'     => array( 'default' => 'days' ),
			'wps_membership_plan_offer_price_type'       => array( 'default' => '%' ),
			'wps_memebership_plan_discount_price'        => array( 'default' => '0' ),
			'wps_memebership_plan_free_shipping'         => array( 'default' => 'no' ),
			'wps_membership_plan_hide_products'          => array( 'default' => 'no' ),
			'wps_membership_show_notice'                 => array( 'default' => 'no' ),
			'wps_membership_notice_message'              => array( 'default' => '' ),
			'wps_membership_plan_target_categories'      => array( 'default' => array() ),
			'wps_membership_plan_target_ids'             => array( 'default' => array() ),
			'wps_membership_plan_post_target_ids'        => array( 'default' => array() ),
			'wps_membership_plan_target_tags'            => array( 'default' => array() ),
			'wps_membership_plan_target_post_tags'       => array( 'default' => array() ),
			'wps_membership_plan_target_post_categories' => array( 'default' => array() ),
			'wps_membership_club'                        => array( 'default' => array() ),
			'wps_membership_plan_page_target_ids'        => array( 'default' => array() ),
			'wps_membership_plan_target_disc_categories' => array( 'default' => array() ),
			'wps_membership_plan_target_disc_tags'       => array( 'default' => array() ),
			'wps_membership_plan_target_disc_ids'        => array( 'default' => array() ),
			'wps_membership_product_offer_price_type'    => array( 'default' => '%' ),
			'wps_memebership_product_discount_price'     => array( 'default' => '0' ),
			'wps_mfw_enable_free_trial_settings'         => array( 'default' => 'no' ),
			'wps_sfw_subscription_initial_signup_price'  => array( 'default' => '' ),
			'wps_sfw_subscription_free_trial_number'     => array( 'default' => '' ),
			'wps_sfw_subscription_free_trial_interval'   => array( 'default' => 'days' ),
			'wps_set_maximum_product_purchase_limit'     => array( 'default' => '0' ),
		);

		/**
		 * Filter to get plan value.
		 *
		 * @since 1.0.0
		 */
		$fields = apply_filters( 'get_plans_default_value', $fields );
		return $fields;
	}

	/**
	 * Remove "Add Plans" submenu from Membership CPT.
	 */
	public function wps_membership_remove_submenu() {

		if ( post_type_exists( 'wps_cpt_membership' ) ) {

			remove_submenu_page( 'edit.php?post_type=wps_cpt_membership', 'post-new.php?post_type=wps_cpt_membership' );
		}
	}

	/**
	 * Add post stats to Membership default offer page.
	 *
	 * @param array  $states An array of post display states.
	 * @param object $post Current post object.
	 *
	 * @since 1.0.0
	 */
	public function wps_membership_default_page_states( $states, $post ) {

		if ( 'membership-plans' === get_post_field( 'post_name', $post->ID ) ) {

			$states[] = esc_html__( 'Membership Default Page', 'membership-for-woocommerce' );
		}

		/**
		 * Filter for default page.
		 *
		 * @since 1.0.0
		 */
		$states = apply_filters( 'wps_membership_default_page_states', $states );
		return $states;
	}

	/**
	 * Adding membership shipping method.
	 *
	 * @param array $methods an array of shipping methods.
	 * @return array
	 *
	 * @since 1.0.0
	 */
	public function wps_membership_for_woo_add_shipping_method( $methods ) {

		$methods['wps_membership_shipping'] = 'WPS_Membership_Free_Shipping_Method';

		/**
		 * Filter to add shipping method.
		 *
		 * @since 1.0.0
		 */
		$methods = apply_filters( 'wps_membership_for_woo_add_shipping_method', $methods );
		return $methods;
	}

	/**
	 * Adding custom column to the custom post type "Membership"
	 *
	 * @param array $columns is an array of deafult columns in custom post type.
	 *
	 * @since 1.0.0
	 */
	public function wps_membership_for_woo_cpt_columns_membership( $columns ) {

		$columns['membership_view']   = '';
		$columns['membership_status'] = esc_html__( 'Membership Plan Status', 'membership-for-woocommerce' );
		$columns['membership_cost']   = esc_html__( 'Membership Plan Cost', 'membership-for-woocommerce' );

		/**
		 * Filter to add membership.
		 *
		 * @since 1.0.0
		 */
		$columns = apply_filters( 'wps_membership_for_woo_cpt_columns_membership', $columns );
		return $columns;
	}

	/**
	 * Adding custom columns to the custom post type "Members".
	 *
	 * @param array $columns is an array of deafult columns in custom post type.
	 *
	 * @since 1.0.0
	 */
	public function wps_membership_for_woo_cpt_columns_members( $columns ) {

		// Adding new columns.
		$columns = array(
			'cb'                         => '<input type="checkbox" />',
			'membership_id'              => esc_html__( 'Membership ID', 'membership-for-woocommerce' ),
			'members_status'             => esc_html__( 'Membership Status', 'membership-for-woocommerce' ),
			'membership_user'            => esc_html__( 'User', 'membership-for-woocommerce' ),
			'membership_plan_associated' => esc_html__( 'Plan Associated', 'membership-for-woocommerce' ),
			'membership_user_view'       => esc_html__( 'Plan Preview', 'membership-for-woocommerce' ),
			'expiration'                 => esc_html__( 'Expiry Date', 'membership-for-woocommerce' ),
		);

		/**
		 * Filter for column members.
		 *
		 * @since 1.0.0
		 */
		$columns = apply_filters( 'wps_membership_for_woo_cpt_columns_members', $columns );
		return $columns;
	}
	/**
	 * Populating custom columns with content.
	 *
	 * @param array   $column is an array of default columns in Custom post type.
	 * @param integer $post_id is the post id.
	 *
	 * @since 1.0.0
	 */
	public function wps_membership_for_woo_fill_columns_membership( $column, $post_id ) {

		switch ( $column ) {

			case 'membership_view':
				?>
				<a title="<?php echo esc_html__( 'Membership ID #', 'membership-for-woocommerce' ) . esc_html( $post_id ); ?>" href="admin-ajax.php?action=wps_membership_get_membership_content&post_id=<?php echo esc_html( $post_id ); ?>&nonce=<?php echo esc_html( wp_create_nonce( 'preview-nonce' ) ); ?>" class="thickbox"><img src="<?php echo esc_url( MEMBERSHIP_FOR_WOOCOMMERCE_DIR_URL . 'admin/resources/icons/eye-icon.svg' ); ?>" alt="eye"></span></a>
				<?php
				break;

			case 'membership_status':
				$plan_status = get_post_status( $post_id );

				if ( ! wps_membership_check_plugin_enable() ) {

					echo esc_html__( 'Disabled from settings', 'membership-for-woocommerce' );
					break;
				}
				if ( ! empty( $plan_status ) ) {

					// Display Sandbox mode if visibility is private.
					if ( 'private' === $plan_status ) {

						echo esc_html__( 'Sandbox', 'membership-for-woocommerce' );

					} elseif ( 'draft' === $plan_status || 'pending' === $plan_status ) { // Display sandbox mode if status is draft or pending.

						echo esc_html__( 'Sandbox', 'membership-for-woocommerce' );

					} else { // Display live mode.

						echo esc_html__( 'Live', 'membership-for-woocommerce' );
					}
				}
				break;
			case 'membership_cost':
				$plan_cost = wps_membership_get_meta_data( $post_id, 'wps_membership_plan_price', true );
				$currency  = get_woocommerce_currency_symbol();

				if ( ! empty( $currency ) && ! empty( $plan_cost ) ) {

					printf( ' %s %s ', esc_html( $currency ), esc_html( $plan_cost ) );
				}
				break;
		}
	}

	/**
	 * Get membership post data ( Ajax handler)
	 *
	 * @return bool
	 *
	 * @since 1.0.0
	 */
	public function wps_membership_get_membership_content() {

		if ( ! current_user_can( 'manage_options' ) ) {

			return false;
		}
		// Nonce verification.
		check_ajax_referer( 'preview-nonce', 'nonce' );

		$plan_id  = ! empty( $_GET['post_id'] ) ? sanitize_text_field( wp_unslash( $_GET['post_id'] ) ) : '';
		$instance = $this->global_class;
		wc_get_template(
			'admin/partials/templates/admin-ajax-templates/membership-plan-preview.php',
			array(
				'post_id'  => $plan_id,
				'instance' => $instance,
			),
			'',
			MEMBERSHIP_FOR_WOOCOMMERCE_DIR_PATH
		);
		wp_die();
	}

	/**
	 * Populating custom columns with content.
	 *
	 * @param array   $column is an array of default columns in Custom post type.
	 * @param integer $post_id is the post id.
	 *
	 * @since 1.0.0
	 */
	public function wps_membership_for_woo_fill_columns_members( $column, $post_id ) {
		switch ( $column ) {

			case 'membership_id':
				$author_id    = get_post_field( 'post_author', $post_id );
				$display_name = get_the_author_meta( 'display_name', wps_membership_get_meta_data( $post_id, 'wps_member_user', true ) );
				$withdrawal_status = wps_membership_get_meta_data( $post_id, 'member_status', true );
				?>
				<strong class="wps_hide_<?php echo esc_attr( $withdrawal_status ); ?>" bulk-user-id="<?php echo esc_html( $author_id ); ?>"><?php printf( ' #%u %s ', esc_html( $post_id ), esc_html( $display_name ) ); ?></strong>
				<?php
				break;

			case 'members_status':
				$author_id    = get_post_field( 'post_author', $post_id );
				$plan_id = wps_membership_get_meta_data( $post_id, 'plan_obj', true );

				if ( is_array( $plan_id ) && ! empty( $plan_id ) ) {
					$plan_id = $plan_id['ID'];
				} else {
					$plan_id = 0;
				}
				$withdrawal_status = wps_membership_get_meta_data( $post_id, 'member_status', true );

				if ( 'complete' === $withdrawal_status ) {
					?>
					<span class="wps-member-status-complete" ><?php esc_html_e( 'complete', 'membership-for-woocommerce' ); ?></span>
					<?php
				} elseif ( 'cancelled' === $withdrawal_status ) {
					?>
					<span class="wps-member-status-cancelled" ><?php esc_html_e( 'cancelled', 'membership-for-woocommerce' ); ?></span>
					<?php
				} elseif ( 'expired' === $withdrawal_status ) {
					?>
					<span class="wps-member-status-cancelled" ><?php esc_html_e( 'expired', 'membership-for-woocommerce' ); ?></span>
					<?php
				} elseif ( 'renewed' === $withdrawal_status ) {
					$renewed_of = absint( get_post_meta( $post_id, 'mfw_renewal_of', true ) );
					?>
					<span class="wps-member-status-complete" title="<?php esc_attr_e( 'This purchase renewed an existing membership, which was extended instead.', 'membership-for-woocommerce' ); ?>">
						<?php
						/* translators: %d: renewed membership id */
						echo esc_html( $renewed_of ? sprintf( __( 'renewed #%d', 'membership-for-woocommerce' ), $renewed_of ) : __( 'renewed', 'membership-for-woocommerce' ) );
						?>
					</span>
					<?php
				} else {
					?>
					<form action="" method="POST">
						<select onchange="this.className=this.options[this.selectedIndex].className" plan_id="<?php echo esc_attr( $plan_id ); ?>" user_id="<?php echo esc_attr( $author_id ); ?>" post_id_value="<?php echo esc_attr( $post_id ); ?>" name="wps-wpg-gen-table_status" id="wps-wpg-gen-table_status" aria-controls="wps-wpg-gen-section-table" class="<?php echo esc_attr( get_post_status( $post_id ) ); ?>">
							<option class="complete" value="complete" >&nbsp;&nbsp;<?php esc_html_e( 'Complete', 'membership-for-woocommerce' ); ?></option>
							<option class="pending" value="pending" selected="selected">&nbsp;&nbsp;<?php esc_html_e( 'Pending', 'membership-for-woocommerce' ); ?></option>
							<option class="cancelled" value="cancelled" >&nbsp;&nbsp;<?php esc_html_e( 'cancelled', 'membership-for-woocommerce' ); ?></option>
						</select>
						<input type="hidden" name="withdrawal_id" value="<?php echo esc_attr( $post_id ); ?>" />
						<input type="hidden" name="user_id" value="<?php echo esc_attr( $author_id ); ?>" />
						<div id="overlay" style="display:none">
							<img src='<?php echo esc_url( MEMBERSHIP_FOR_WOOCOMMERCE_DIR_URL ) . 'admin/image/loader.gif'; ?>' width="64" height="64" /><br>Loading..
						</div>
					</form>
					<?php

				}
				$status = wps_membership_get_meta_data( $post_id, 'member_status', true );
				break;
			case 'membership_user':
				$author_id   = get_post_field( 'post_author', $post_id );
				$author_name = get_the_author_meta( 'user_nicename', wps_membership_get_meta_data( $post_id, 'wps_member_user', true ) );

				echo esc_html( $author_name );
				break;

			case 'membership_plan_associated':
				$plan     = wps_membership_get_meta_data( $post_id, 'plan_obj', true );
				$author_name = get_the_author_meta( 'user_nicename', wps_membership_get_meta_data( $post_id, 'wps_member_user', true ) );
				$plan_name = '';
				if ( is_array( $plan ) && ! empty( $plan ) ) {
					foreach ( $plan as $key => $value ) {
						if ( 'post_title' == $key ) {
							$plan_name .= $value;
							$plan_name .= ',';

						}
					}
				}
				$plan_name = $plan_name . trim( '' );
				$plan_name = rtrim( $plan_name, ',' );
				echo esc_html( ! empty( $plan_name ) ? $plan_name : __( 'No Plan Found', 'membership-for-woocommerce' ) );

				break;
			case 'membership_user_view':
				add_thickbox();
				?>
				<a title="<?php echo esc_html__( 'Member ID #', 'membership-for-woocommerce' ) . esc_html( $post_id ); ?>" href="admin-ajax.php?action=wps_membership_get_member_content&post_id=<?php echo esc_html( $post_id ); ?>&nonce=<?php echo esc_html( wp_create_nonce( 'preview-nonce' ) ); ?>" class="thickbox member-preview"><img src="<?php echo esc_url( MEMBERSHIP_FOR_WOOCOMMERCE_DIR_URL . 'admin/resources/icons/eye-icon.svg' ); ?>" alt="eye"></a>

				<?php

				break;

			case 'expiration':
				$expiry = wps_membership_get_meta_data( $post_id, 'member_expiry', true );

				if ( 'Lifetime' == $expiry ) {
					echo esc_html( ! empty( $expiry ) ? $expiry : '' );
				} else {

					echo esc_html( ! empty( $expiry ) ? gmdate( 'Y-m-d', $expiry ) : '' );
				}
				break;
		}
	}

	/**
	 * Enable search for members by user name - Optimized for large datasets.
	 *
	 * @param string $join The JOIN clause of the query.
	 * @return string Modified JOIN clause.
	 * @since 1.0.0
	 */
	public function wps_membership_members_search_join( $join ) {
		global $wpdb, $pagenow;

		// Only apply on members post type admin screen when searching.
		if ( ! is_admin() || 'edit.php' !== $pagenow || ! isset( $_GET['post_type'] ) || 'wps_cpt_members' !== $_GET['post_type'] || ! isset( $_GET['s'] ) || empty( $_GET['s'] ) ) {
			return $join;
		}

		// Optimized JOIN with indexed columns for better performance.
		// Using INNER JOIN as we expect wps_member_user meta to exist for all members.
		$join .= " INNER JOIN {$wpdb->postmeta} AS pm ON ({$wpdb->posts}.ID = pm.post_id AND pm.meta_key = 'wps_member_user')";
		$join .= " INNER JOIN {$wpdb->users} AS u ON CAST(pm.meta_value AS UNSIGNED) = u.ID";

		return $join;
	}

	/**
	 * Modify search query to include user fields and membership ID - Optimized.
	 *
	 * @param string $where The WHERE clause of the query.
	 * @return string Modified WHERE clause.
	 * @since 1.0.0
	 */
	public function wps_membership_members_search_where( $where ) {
		global $wpdb, $pagenow;

		// Only apply on members post type admin screen when searching.
		if ( ! is_admin() || 'edit.php' !== $pagenow || ! isset( $_GET['post_type'] ) || 'wps_cpt_members' !== $_GET['post_type'] || ! isset( $_GET['s'] ) || empty( $_GET['s'] ) ) {
			return $where;
		}

		$search_term = sanitize_text_field( wp_unslash( $_GET['s'] ) );

		// For numeric searches (membership ID), prioritize exact match for better performance.
		if ( is_numeric( $search_term ) ) {
			$member_id = absint( $search_term );
			$where .= $wpdb->prepare( " OR {$wpdb->posts}.ID = %d", $member_id );
		} else {
			// For text searches, use indexed columns efficiently.
			$search_term_like = $wpdb->esc_like( $search_term );
			$search_term_like = '%' . $search_term_like . '%';

			// Prioritize user_login and user_email as they're more commonly indexed.
			$search_conditions = $wpdb->prepare(
				"(u.user_login LIKE %s OR u.user_email LIKE %s OR u.display_name LIKE %s OR u.user_nicename LIKE %s)",
				$search_term_like,
				$search_term_like,
				$search_term_like,
				$search_term_like
			);

			$where .= " OR {$search_conditions}";
		}

		return $where;
	}

	/**
	 * Prevent duplicate results in members search - Optimized.
	 *
	 * @param string $groupby The GROUP BY clause of the query.
	 * @return string Modified GROUP BY clause.
	 * @since 1.0.0
	 */
	public function wps_membership_members_search_groupby( $groupby ) {
		global $wpdb, $pagenow;

		// Only apply on members post type admin screen when searching.
		if ( ! is_admin() || 'edit.php' !== $pagenow || ! isset( $_GET['post_type'] ) || 'wps_cpt_members' !== $_GET['post_type'] || ! isset( $_GET['s'] ) || empty( $_GET['s'] ) ) {
			return $groupby;
		}

		// Group by post ID to prevent duplicates from JOIN operations.
		// Only set if not already set to avoid conflicts.
		if ( empty( $groupby ) || false === strpos( $groupby, $wpdb->posts . '.ID' ) ) {
			$groupby = "{$wpdb->posts}.ID";
		}

		return $groupby;
	}

	/**
	 * Add DISTINCT to members search query for better performance.
	 *
	 * @param string $fields The SELECT fields clause.
	 * @return string Modified SELECT clause.
	 * @since 1.0.0
	 */
	public function wps_membership_members_search_distinct( $fields ) {
		global $pagenow;

		// Only apply on members post type admin screen when searching.
		if ( ! is_admin() || 'edit.php' !== $pagenow || ! isset( $_GET['post_type'] ) || 'wps_cpt_members' !== $_GET['post_type'] || ! isset( $_GET['s'] ) || empty( $_GET['s'] ) ) {
			return $fields;
		}

		return 'DISTINCT ' . $fields;
	}

	/**
	 * Create database indexes for optimized member search.
	 * Called once on admin_init to ensure indexes exist.
	 *
	 * @since 1.0.0
	 */
	public function wps_membership_create_search_indexes() {
		// Check if indexes have already been created using an option flag.
		$indexes_created = get_option( 'wps_membership_search_indexes_created', false );

		if ( $indexes_created ) {
			return; // Indexes already created, skip.
		}

		global $wpdb;

		// Suppress errors temporarily to avoid display issues.
		$wpdb->suppress_errors();

		// Check if composite index already exists on postmeta.
		$index_check = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(1) FROM INFORMATION_SCHEMA.STATISTICS
				WHERE table_schema = %s
				AND table_name = %s
				AND index_name = %s",
				DB_NAME,
				$wpdb->postmeta,
				'wps_member_user_meta_idx'
			)
		);

		// Create composite index on postmeta for wps_member_user lookups.
		if ( ! $index_check ) {
			$result = $wpdb->query(
				"ALTER TABLE {$wpdb->postmeta}
				ADD INDEX wps_member_user_meta_idx (meta_key(20), meta_value(20), post_id)"
			);

			// Log if index creation fails.
			if ( false === $result && defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'WPS Membership: Failed to create postmeta index - ' . $wpdb->last_error );
			}
		}

		// Mark indexes as created to prevent re-running.
		update_option( 'wps_membership_search_indexes_created', true, false );

		// Re-enable error display.
		$wpdb->show_errors();
	}

	/**
	 * Get members post data (Ajax handler).
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	public function wps_membership_get_member_content() {

		if ( ! current_user_can( 'manage_options' ) ) {

			return false;
		}
		// Nonce Verification.
		check_ajax_referer( 'preview-nonce', 'nonce' );

		$member_id = ! empty( $_GET['post_id'] ) ? sanitize_text_field( wp_unslash( $_GET['post_id'] ) ) : '';
		$instance  = $this->global_class;
		wc_get_template(
			'admin/partials/templates/admin-ajax-templates/members-plans-preview.php',
			array(
				'member_id' => $member_id,
				'instance'  => $instance,
			),
			'',
			MEMBERSHIP_FOR_WOOCOMMERCE_DIR_PATH
		);
		wp_die();
	}

	/**
	 * Select2 search for membership target products.
	 *
	 * @since 1.0.0
	 */
	public function wps_membership_search_products_for_membership() {
		$return         = array();
		$search_results = new WP_Query(
			array(
				's'                   => ! empty( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '',
				'post_type'           => array( 'product', 'product_variation' ),
				'post_status'         => array( 'publish' ),
				'ignore_sticky_posts' => 1,
				'posts_per_page'      => -1,
			)
		);

		/**
		 * Filter for search products.
		 *
		 * @since 1.0.0
		 */
		$search_results = apply_filters( 'wps_membership_search_products_for_membership', $search_results );
		if ( $search_results->have_posts() ) {
			while ( $search_results->have_posts() ) {

				$search_results->the_post();
				$title = ( mb_strlen( $search_results->post->post_title ) > 50 ) ? mb_substr( $search_results->post->post_title, 0, 49 ) . '...' : $search_results->post->post_title;

				/**
				 * Check for post type as query sometimes returns posts even after mentioning post_type.
				 * As some plugins alter query which causes issues.
				 */
				$post_type = get_post_type( $search_results->post->ID );
				if ( 'product' !== $post_type && 'product_variation' !== $post_type ) {

					continue;
				}

				$exclude = wps_membership_get_meta_data( $search_results->post->ID, '_wps_membership_exclude', true );
				if ( 'yes' === $exclude ) {
					continue;
				}

				$product      = wc_get_product( $search_results->post->ID );
				$downloadable = $product->is_downloadable();
				$stock        = $product->get_stock_status();
				$product_type = $product->get_type();

				$unsupported_product_types = array(
					'grouped',
					'external',
					'subscription',
					'variable-subscription',
					'subscription_variation',
				);

				if ( in_array( $product_type, $unsupported_product_types, true ) || 'outofstock' === $stock ) {

					continue;
				}

				$return[] = array( $search_results->post->ID, $title );
			}
		}
		echo wp_json_encode( $return );
		wp_die();
	}

	/**
	 * Select2 search for membership target product categories.
	 *
	 * @since 1.0.0
	 */
	public function wps_membership_search_product_categories_for_membership() {

		$return = array();
		$args   = array(
			'search'   => ! empty( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '',
			'taxonomy' => 'product_cat',
			'orderby'  => 'name',
		);

		/**
		 * Filter for search category.
		 *
		 * @since 1.0.0
		 */
		$args               = apply_filters( 'wps_membership_search_product_categories_for_membership', $args );
		$product_categories = get_terms( $args );
		if ( ! empty( $product_categories ) && is_array( $product_categories ) && count( $product_categories ) ) {
			foreach ( $product_categories as $single_product_category ) {

				$cat_name = ( mb_strlen( $single_product_category->name ) > 50 ) ? mb_substr( $single_product_category, 0, 49 ) . '...' : $single_product_category->name;
				$return[] = array( $single_product_category->term_id, $single_product_category->name );
			}
		}
		echo wp_json_encode( $return );
		wp_die();
	}

	/**
	 * Add export to csv button on Members CPT
	 *
	 * @since 1.0.0
	 */
	public function wps_membership_for_woo_export_members() {

		$screen = get_current_screen();
		if ( isset( $screen->id ) && ( 'edit-wps_cpt_members' === $screen->id ) ) {

			$obj_public = new Membership_For_Woocommerce_Public( '', '' );
			$data       = $obj_public->custom_query_data;
			?>
			<select id="filter_member_status" >
				<option value="All"><?php esc_html_e( 'Filter By Status', 'membership-for-woocommerce' ); ?></option>
				<option value="All"><?php esc_html_e( 'Show All', 'membership-for-woocommerce' ); ?></option>
				<option value="complete"><?php esc_html_e( 'Complete', 'membership-for-woocommerce' ); ?></option>
				<option value="expired"><?php esc_html_e( 'Expired', 'membership-for-woocommerce' ); ?></option>
				<option value="pending"><?php esc_html_e( 'Pending', 'membership-for-woocommerce' ); ?></option>
				<option value="cancelled"><?php esc_html_e( 'Cancelled', 'membership-for-woocommerce' ); ?></option>
			</select>

			<select id="filter_membership_name" >
				<option value="All"><?php esc_html_e( 'Filter By Membership Plan', 'membership-for-woocommerce' ); ?></option>
				<option value="All"><?php esc_html_e( 'Show All', 'membership-for-woocommerce' ); ?></option>
				<?php
				if ( ! empty( $data ) && is_array( $data ) ) {

					if ( is_array( $data ) && ! empty( $data ) ) {
						foreach ( $data as $plan_membership ) {
							if ( ! empty( $plan_membership['post_title'] ) ) {

								?>
								<option value="<?php echo esc_attr( $plan_membership['post_title'] ); ?>"><?php echo esc_html( $plan_membership['post_title'] ); ?></option>
								<?php
							}
						}
					}
				}
				?>
			</select>
			<input type="submit" name="export_all_members" id="export_all_members" class="button button-primary" value="<?php esc_html_e( 'Export Members', 'membership-for-woocommerce' ); ?>">
			<?php
		}
	}

	/**
	 * Export all Members data as CSV from members.
	 *
	 * @since 1.0.0
	 */
	public function wps_membership_for_woo_export_csv_members() {

		global $post;

		if ( ! current_user_can( 'manage_options' ) ) {

			return false;
		}

		if ( isset( $_GET['export_all_members'] ) ) {

			$args = array(
				'post_type'   => 'wps_cpt_members',
				'numberposts' => -1,
			);

			$all_posts = get_posts( $args );
			if ( ! empty( $all_posts ) ) {

				header( 'Content-type: text/csv' );
				header( 'Content-Disposition: attachment; filename="wps_members.csv"' );
				header( 'Pragma: no-cache' );
				header( 'Expires: 0' );

				$file = fopen( 'php://output', 'w' );

				fputcsv(
					$file,
					array(
						'Member ID',
						'User Name',
						'User Email',
						'Member Name',
						'Member Email ',
						'Member Phone No.',
						'Plan ID',
						'Plan Name',
						'Membership Status',
						'Expiry Date',
					)
				);

				//phpcs:disable
				foreach ( $all_posts as $post_datas ) {

					if ( 'Lifetime' == $this->global_class->get_member_details( $post_datas, 'expiration' ) ) {

						$expiry = $this->global_class->get_member_details( $post_datas, 'expiration' );
					} else {

						$expiry = gmdate( 'Y-m-d', $this->global_class->get_member_details( $post_datas, 'expiration' ) );
					}
					setup_postdata( $post_datas );
					fputcsv(
						$file,
						array(
							$post_datas->ID,
							get_the_author_meta( 'display_name', wps_membership_get_meta_data( $post_datas->ID, 'wps_member_user', true ) ),
							get_the_author_meta( 'user_email' ),
							$this->global_class->get_member_details( $post_datas, 'name' ),
							$this->global_class->get_member_details( $post_datas, 'email' ),
							$this->global_class->get_member_details( $post_datas, 'phone' ),
							$this->global_class->get_member_details( $post_datas, 'plan_id' ),
							$this->global_class->get_member_details( $post_datas, 'plan_name' ),
							$this->global_class->get_member_details( $post_datas, 'plan_status' ),
							$expiry,
						)
					);
				}
				//phpcs:enable
				fclose( $file );
				exit;
			}
		}
	}

	/**
	 * Export all Plans data as CSV from Memberships.
	 *
	 * @since 1.0.0
	 */
	public function wps_membership_for_woo_export_csv_membership() {

		global $post;

		if ( ! current_user_can( 'manage_options' ) ) {

			return false;
		}

		if ( isset( $_GET['export_all_membership'] ) ) {

			$args = array(
				'post_type'   => 'wps_cpt_membership',
				'post_status' => array( 'private', 'draft', 'pending', 'publish' ),
				'numberposts' => -1,
			);

			$all_posts = get_posts( $args );
			if ( ! empty( $all_posts ) ) {

				header( 'Content-type: text/csv' );
				header( 'Content-Disposition: attachment; filename="wps_membership.csv"' );
				header( 'Pragma: no-cache' );
				header( 'Expires: 0' );

				$file = fopen( 'php://output', 'w' );
				fputcsv(
					$file,
					array(
						'Plan_id',
						'Plan_title',
						'Plan_status',
						'Plan_price',
						'Plan_access_type',
						'Plan_duration',
						'Plan_duration_type',
						'Plan_recurring',
						'Plan_access_type',
						'Plan_access_duration',
						'Plan_access_duration_type',
						'Plan_discount_type',
						'Plan_discount_price',
						'Plan_allow_free_shipping',
						'Plan_products',
						'Plan_categories',
						'Plan_description',
					)
				);
				$args = array(
					'post_type'   => 'wps_cpt_membership',
					'post_status' => array( 'publish' ),
					'numberposts' => -1,
				);

				// phpcs:disable
				if ( ! empty( $all_posts ) && is_array( $all_posts ) ) {
					foreach ( $all_posts as $single_post ) { /* phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited */
						setup_postdata( $single_post );

						fputcsv(
							$file,
							array(
								$single_post->ID,
								get_post_field( 'post_title', $single_post->ID ),
								get_post_field( 'post_status', $single_post->ID ),
								wps_membership_get_meta_data( $single_post->ID, 'wps_membership_plan_price', true ),
								wps_membership_get_meta_data( $single_post->ID, 'wps_membership_plan_name_access_type', true ),
								wps_membership_get_meta_data( $single_post->ID, 'wps_membership_plan_duration', true ),
								wps_membership_get_meta_data( $single_post->ID, 'wps_membership_plan_duration_type', true ),
								wps_membership_get_meta_data( $single_post->ID, 'wps_membership_plan_recurring', true ),
								wps_membership_get_meta_data( $single_post->ID, 'wps_membership_plan_access_type', true ),
								wps_membership_get_meta_data( $single_post->ID, 'wps_membership_plan_time_duration', true ),
								wps_membership_get_meta_data( $single_post->ID, 'wps_membership_plan_time_duration_type', true ),
								wps_membership_get_meta_data( $single_post->ID, 'wps_membership_plan_offer_price_type', true ),
								wps_membership_get_meta_data( $single_post->ID, 'wps_memebership_plan_discount_price', true ),
								wps_membership_get_meta_data( $single_post->ID, 'wps_memebership_plan_free_shipping', true ),
								wps_membership_get_meta_data( $single_post->ID, 'wps_mfw_enable_free_trial_settings', true ),
								wps_membership_get_meta_data( $single_post->ID, 'wps_sfw_subscription_initial_signup_price', true ),
								wps_membership_get_meta_data( $single_post->ID, 'wps_sfw_subscription_free_trial_number', true ),
								wps_membership_get_meta_data( $single_post->ID, 'wps_sfw_subscription_free_trial_interval', true ),
								wps_membership_get_meta_data( $single_post->ID, 'wps_set_maximum_product_purchase_limit', true ),
								$this->global_class->csv_get_prod_title( wps_membership_get_meta_data( $single_post->ID, 'wps_membership_plan_target_ids', true ) ),
								$this->global_class->csv_get_cat_title( wps_membership_get_meta_data( $single_post->ID, 'wps_membership_plan_target_categories', true ) ),
								get_post_field( 'post_content', $single_post->ID ),
							)
						);
					}
				}
				// phpcs:enable

				fclose( $file );
				exit;
			}
		}

		$this->wps_mfw_export_membership_report_csv();
	}

	/**
	 * Add export to csv button on Membership CPT
	 *
	 * @since 1.0.0
	 */
	public function wps_membership_for_woo_export_membership() {

		$screen = get_current_screen();
		if ( isset( $screen->id ) && ( 'edit-wps_cpt_membership' === $screen->id ) ) {

			$this->global_class->import_csv_modal_content();
			?>
			<input type="submit" name="export_all_membership" id="export_all_membership" class="button button-primary" value="<?php esc_html_e( 'Export Plans', 'membership-for-woocommerce' ); ?>">
			<input type="submit" name="import_all_membership" id="import_all_membership" class="button button-primary" value="<?php esc_html_e( 'Import Plans', 'membership-for-woocommerce' ); ?>">
			<?php
		}
	}


	/**
	 * Members billing metabox save.
	 *
	 * @param int $post_id is the post ID.
	 * @since 1.0.0
	 */
	public function wps_membership_save_member_fields( $post_id ) {

		// Return if doing autosave.
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		// Return if doing ajax.
		if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
			return;
		}

		// Return on post trash, quick-edit, new post.
		if ( empty( $_POST['save'] ) ) {
			return;
		}

		// Nonce verification.
		check_admin_referer( 'wps_members_creation_nonce', 'wps_members_nonce_field' );

		// Saving member actions metabox fields.
		$actions = array(
			'member_status'  => ! empty( $_POST['member_status'] ) ? sanitize_text_field( wp_unslash( $_POST['member_status'] ) ) : '',
			'member_actions' => ! empty( $_POST['member_actions'] ) ? sanitize_text_field( wp_unslash( $_POST['member_actions'] ) ) : '',
		);
		$plan_id = '';

			// When plans are assigned manually.
		if ( isset( $_POST['members_plan_assign'] ) ) {

			$plan_id = ! empty( $_POST['members_plan_assign'] ) ? sanitize_text_field( wp_unslash( $_POST['members_plan_assign'] ) ) : '';
			if ( ! empty( $plan_id ) ) {

				$plan_obj  = get_post( $plan_id, ARRAY_A );
				$post_meta = get_post_meta( $plan_id );
				// Formatting array.
				if ( ! empty( $post_meta ) && is_array( $post_meta ) ) {
					foreach ( $post_meta as $post_meta_key => $post_meta_value ) {

						$post_meta[ $post_meta_key ] = reset( $post_meta_value );
					}
				}

				$plan_meta = array_merge( $plan_obj, $post_meta );
				wps_membership_update_meta_data( $post_id, 'plan_obj', $plan_meta );
			}
		}

		$post                  = get_post( $post_id );
		$current_assigned_user = '';
		$member_details        = wps_membership_get_meta_data( $post_id, 'billing_details', true );
		$email                 = ! empty( $member_details['membership_billing_email'] ) ? $member_details['membership_billing_email'] : '';
		if ( ! empty( $email ) ) {

			$user = get_user_by( 'email', $email );
			$current_assigned_user = $user->ID;
		} else {

			$current_assigned_user = ! empty( $_POST['wps_member_user'] ) ? sanitize_text_field( wp_unslash( $_POST['wps_member_user'] ) ) : '';
		}

		if ( $current_assigned_user ) {

			wps_membership_update_meta_data( $post_id, 'wps_member_user', $current_assigned_user );
		}

		$current_memberships = get_user_meta( $current_assigned_user, 'mfw_membership_id', true );
		$current_memberships = ! empty( $current_memberships ) ? $current_memberships : array();
		if ( ! in_array( $post_id, (array) $current_memberships ) ) {

			array_push( $current_memberships, $post_id );
		}

		if ( 'yes' == wps_membership_get_meta_data( $plan_id, 'wps_membership_subscription', true ) ) {

			wps_membership_update_meta_data( $post_id, 'is_subscription_plan_member', 'yes' );
		} else {

			wps_membership_update_meta_data( $post_id, 'is_subscription_plan_member', '' );
		}

		// Assign membership plan to user and assign 'member' role to it.
		update_user_meta( $current_assigned_user, 'mfw_membership_id', $current_memberships );
		// If manually completing membership then set its expiry date.
		if ( 'complete' == $_POST['member_status'] ) {

			// Getting current activation date.
			$current_date = gmdate( 'Y-m-d' );
			$plan_obj     = wps_membership_get_meta_data( $post_id, 'plan_obj', true );
			// Save expiry date in post.
			if ( ! empty( $plan_obj ) ) {

				$membership_plubic = new Membership_For_Woocommerce_Public( $this->plugin_name, $this->version );
				$membership_plubic->assign_club_membership_to_member( $plan_obj['ID'], $plan_obj, $post_id );
				$access_type = wps_membership_get_meta_data( $plan_obj['ID'], 'wps_membership_plan_access_type', true );
				if ( 'delay_type' == $access_type ) {

					$time_duration      = wps_membership_get_meta_data( $plan_obj['ID'], 'wps_membership_plan_time_duration', true );
					$time_duration_type = wps_membership_get_meta_data( $plan_obj['ID'], 'wps_membership_plan_time_duration_type', true );
					$current_date = gmdate( 'Y-m-d', strtotime( $current_date . ' + ' . $time_duration . ' ' . $time_duration_type ) );
				}

				if ( 'lifetime' == $plan_obj['wps_membership_plan_name_access_type'] ) {

					wps_membership_update_meta_data( $post_id, 'member_expiry', 'Lifetime' );
				} elseif ( 'limited' == $plan_obj['wps_membership_plan_name_access_type'] ) {

					$duration    = $plan_obj['wps_membership_plan_duration'] . ' ' . $plan_obj['wps_membership_plan_duration_type'];
					$today_date  = gmdate( 'Y-m-d' );
					$expiry_date = strtotime( $today_date . $duration );
					wps_membership_update_meta_data( $post_id, 'member_expiry', $expiry_date );
					$order_id = wps_membership_get_meta_data( $post_id, 'member_order_id', true );
					if ( 'yes' == $plan_obj['wps_membership_subscription'] ) {

						$subscription_id = wps_membership_get_meta_data( $order_id, 'wps_subscription_id', true );
						if ( ! empty( $subscription_id ) ) {

							wps_membership_update_meta_data( $subscription_id, 'wps_subscription_status', 'active' );
							wps_membership_update_meta_data( $subscription_id, 'wps_next_payment_date', $expiry_date );
							if ( ! empty( $plan_obj['wps_membership_subscription_expiry'] ) ) {
								if ( function_exists( 'wps_sfw_susbcription_expiry_date' ) ) {

									$current_time = current_time( 'timestamp' );
									$wps_susbcription_end = wps_sfw_susbcription_expiry_date( $subscription_id, $current_time );
									wps_membership_update_meta_data( $subscription_id, 'wps_susbcription_end', $wps_susbcription_end );
								}
							} else {

								wps_membership_update_meta_data( $subscription_id, 'wps_susbcription_end', 0 );
							}
						}
					}
				}

				$post = get_post( $post_id );
				$user = get_userdata( $current_assigned_user );
				$user = new WP_User( $current_assigned_user ); // create a new user object for this user.
				$expiry_date = wps_membership_get_meta_data( $post_id, 'member_expiry', true );
				if ( 'Lifetime' == $expiry_date ) {

					$expiry_date = 'Lifetime';
				} else {

					$expiry_date = esc_html( ! empty( $expiry_date ) ? gmdate( 'Y-m-d', $expiry_date ) : '' );
				}

				$order_id       = wps_membership_get_meta_data( $post_id, 'member_order_id', true );
				$user_name      = $user->data->display_name;
				$customer_email = WC()->mailer()->emails['membership_creation_email'];
				if ( ! empty( $customer_email ) ) {

					$email_status = $customer_email->trigger( $current_assigned_user, $plan_obj, $user_name, $expiry_date, $order_id );
				}
			}

			update_user_meta( $current_assigned_user, 'is_member', 'member' );

		} elseif ( 'cancelled' == $_POST['member_status'] ) {  // If manually cancelling membership then remove its expiry date.

			$post        = get_post( $post_id );
			$user        = get_userdata( $current_assigned_user );
			$expiry_date = '';
			$plan_obj    = wps_membership_get_meta_data( $post_id, 'plan_obj', true );
			$today_date  = gmdate( 'Y-m-d' );
			// Save expiry date in post.
			if ( ! empty( $plan_obj ) ) {

				$access_type = wps_membership_get_meta_data( $plan_obj['ID'], 'wps_membership_plan_access_type', true );
				if ( 'delay_type' == $access_type ) {

					$time_duration      = wps_membership_get_meta_data( $plan_obj['ID'], 'wps_membership_plan_time_duration', true );
					$time_duration_type = wps_membership_get_meta_data( $plan_obj['ID'], 'wps_membership_plan_time_duration_type', true );
					$current_date = gmdate( 'Y-m-d', strtotime( $today_date . ' + ' . $time_duration . ' ' . $time_duration_type ) );
				}

				if ( 'lifetime' == $plan_obj['wps_membership_plan_name_access_type'] ) {

					wps_membership_update_meta_data( $post_id, 'member_expiry', 'Lifetime' );

				} elseif ( 'limited' == $plan_obj['wps_membership_plan_name_access_type'] ) {

					$duration    = $plan_obj['wps_membership_plan_duration'] . ' ' . $plan_obj['wps_membership_plan_duration_type'];
					$expiry_date = strtotime( $current_date . $duration );
					if ( 'delay_type' == $access_type ) {

						$delay_duration = $time_duration . ' ' . $time_duration_type;
						$expiry_date = gmdate( strtotime( $today_date . $duration ) );
						$date_exipary = gmdate( 'Y-m-d', $expiry_date );
						$expiry_date = strtotime( $date_exipary . $delay_duration );
					}
					wps_membership_update_meta_data( $post_id, 'member_expiry', $expiry_date );
				}
			}

			$user_name      = $user->data->display_name;
			$order_id       = wps_membership_get_meta_data( $post_id, 'member_order_id', true );
			$customer_email = WC()->mailer()->emails['membership_cancell_email'];
			$expiry_date    = wps_membership_get_meta_data( $post_id, 'member_expiry', true );
			if ( is_array( $plan_obj ) && array_key_exists( 'wps_membership_subscription', $plan_obj ) ) {
				if ( 'yes' == $plan_obj['wps_membership_subscription'] ) {

					$subscription_id = wps_membership_get_meta_data( $order_id, 'wps_subscription_id', true );
					if ( ! empty( $subscription_id ) ) {

						wps_membership_update_meta_data( $subscription_id, 'wps_subscription_status', 'cancelled' );
					}
				}
			}

			if ( 'Lifetime' == $expiry_date ) {
				$expiry_date = 'Lifetime';
			} else {
				$expiry_date = esc_html( ! empty( $expiry_date ) ? gmdate( 'Y-m-d', $expiry_date ) : '' );

			}

			if ( ! empty( $customer_email ) ) {

				$email_status = $customer_email->trigger( $current_assigned_user, $plan_obj, $user_name, $expiry_date, $order_id );
			}

			$other_member_exists  = false;
			$wps_membership_posts = get_post_field( 'post_author', $post_id );
			$memberships          = get_user_meta( $wps_membership_posts, 'mfw_membership_id', true );
			if ( ! empty( $memberships ) && is_array( $memberships ) ) {
				foreach ( $memberships as $key => $m_id ) {

					$status = wps_membership_get_meta_data( $m_id, 'member_status', true );
					if ( 'complete' == $status ) {
						if ( $m_id == $post_id ) {

							$other_member_exists = false;
						} else {

							$other_member_exists = true;
						}
					}
				}
			}

			if ( false == $other_member_exists ) {
				update_user_meta( $current_assigned_user, 'is_member', '' );
			}
		} else {

			$order_id        = wps_membership_get_meta_data( $post_id, 'member_order_id', true );
			$expiry_date     = wps_membership_get_meta_data( $post_id, 'member_expiry', true );
			$subscription_id = wps_membership_get_meta_data( $order_id, 'wps_subscription_id', true );
			if ( 'yes' == $plan_obj['wps_membership_subscription'] || ! empty( $order_id ) ) {

				$subscription_id = wps_membership_get_meta_data( $order_id, 'wps_subscription_id', true );
				if ( ! empty( $subscription_id ) ) {

					wps_membership_update_meta_data( $subscription_id, 'wps_subscription_status', sanitize_text_field( wp_unslash( $_POST['member_status'] ) ) );
					wps_membership_update_meta_data( $subscription_id, 'wps_next_payment_date', $expiry_date );
					if ( ! empty( $plan_obj['wps_membership_subscription_expiry'] ) ) {
						if ( function_exists( 'wps_sfw_susbcription_expiry_date' ) ) {

							$current_time         = current_time( 'timestamp' );
							$wps_susbcription_end = wps_sfw_susbcription_expiry_date( $subscription_id, $current_time );
							wps_membership_update_meta_data( $subscription_id, 'wps_susbcription_end', $wps_susbcription_end );
						}
					} else {

						wps_membership_update_meta_data( $subscription_id, 'wps_susbcription_end', 0 );
					}
				}
			}
		}

		if ( ! empty( $actions ) && is_array( $actions ) ) {
			foreach ( $actions as $action => $value ) {

				if ( array_key_exists( $action, $_POST ) ) {

					wps_membership_update_meta_data( $post_id, $action, $value );
				}
			}
		}

		// Saving member billing details metabox fields.
		if ( isset( $_POST['payment_gateway_select'] ) ) {

			$payment = ! empty( $_POST['payment_gateway_select'] ) ? sanitize_text_field( wp_unslash( $_POST['payment_gateway_select'] ) ) : '';

		} elseif ( isset( $_POST['billing_payment'] ) ) {

			$payment = ! empty( $_POST['billing_payment'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_payment'] ) ) : '';
		} else {
			$payment = ! empty( wps_membership_get_meta_data( $post_id, 'billing_details_payment', true ) ) ? wps_membership_get_meta_data( $post_id, 'billing_details_payment', true ) : '';
		}

			// phpcs:disable
		$fields = array(
			'membership_billing_first_name' => ! empty( $_POST['billing_first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_first_name'] ) ) : '',
			'membership_billing_last_name'  => ! empty( $_POST['billing_last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_last_name'] ) ) : '',
			'membership_billing_company'    => ! empty( $_POST['billing_company'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_company'] ) ) : '',
			'membership_billing_address_1'  => ! empty( $_POST['billing_address_1'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_address_1'] ) ) : '',
			'membership_billing_address_2'  => ! empty( $_POST['billing_address_2'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_address_2'] ) ) : '',
			'membership_billing_city'       => ! empty( $_POST['billing_city'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_city'] ) ) : '',
			'membership_billing_postcode'   => ! empty( $_POST['billing_postcode'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_postcode'] ) ) : '',
			'membership_billing_country'    => ! empty( $_POST['billing_country'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_country'] ) ) : '',
			'membership_billing_state'      => ! empty( $_POST['billing_state'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_state'] ) ) : '',
			'membership_billing_email'      => ! empty( $_POST['billing_email'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_email'] ) ) : '',
			'membership_billing_phone'      => ! empty( $_POST['billing_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_phone'] ) ) : '',
			'payment_method'                => $payment,
		);          // phpcs:enable

		wps_membership_update_meta_data( $post_id, 'billing_details', $fields );
	}

	/**
	 * Save meta box fields value.
	 *
	 * @param int $post_id Post ID.
	 *
	 * @since 1.0.0
	 */
	public function wps_membership_for_woo_save_fields( $post_id ) {

		// Return if doing autosave.
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		// Return if doing ajax :: Quick edits.
		if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
			return;
		}

		// Return on post trash, quick-edit, new post.
		if ( empty( $_POST['action'] ) || 'editpost' != $_POST['action'] ) {
			return;
		}

		// Nonce verification.
		check_admin_referer( 'wps_membership_plans_creation_nonce', 'wps_membership_plans_nonce' );
		$offered_product = array();
		$product_discount = '';
		if ( ! empty( $this->get_plans_default_value() ) && is_array( $this->get_plans_default_value() ) ) {
			foreach ( $this->get_plans_default_value() as $field => $value ) {

				$default       = ! empty( $value['default'] ) ? $value['default'] : '';
				$expects_array = is_array( $value['default'] );
				$post_data     = $expects_array ? array() : $default;
				if ( ! empty( $_POST[ $field ] ) ) {
					if ( is_array( $_POST[ $field ] ) ) {

						$post_data = array_map( 'sanitize_text_field', wp_unslash( $_POST[ $field ] ) );

					} elseif ( ! $expects_array ) {

						$post_data = sanitize_text_field( wp_unslash( $_POST[ $field ] ) );

					}
					// A scalar submitted for a field that stores an array of identifiers is
					// dropped rather than stored, so it can never reach unserialize() later.
				}

				wps_membership_update_meta_data( $post_id, $field, $post_data );
				if ( 'wps_membership_plan_hide_products' == $field ) {
					wps_membership_update_meta_data( $post_id, $field . $post_id, $post_data );
				}

				if ( 'wps_membership_plan_target_disc_ids' == $field ) {
					$offered_product = $post_data;
				}
				if ( 'wps_memebership_product_discount_price' == $field ) {
					if ( ! empty( $post_data ) ) {

						$product_discount = $post_data;
					} else {
						$product_discount = 0;
					}
				}
				if ( isset( $_POST['wps_membership_plan_info'] ) ) {
					wps_membership_update_meta_data( $post_id, 'wps_membership_plan_info', ! empty( map_deep( wp_unslash( $_POST['wps_membership_plan_info'] ), 'sanitize_text_field' ) ) ? map_deep( wp_unslash( $_POST['wps_membership_plan_info'] ), 'sanitize_text_field' ) : '' );
				}
				wps_membership_update_meta_data( $post_id, 'wps_membership_plan_target_ids_search', '' );
			}

			$discount_type = isset( $_POST['wps_membership_product_offer_price_type'] ) ? sanitize_text_field( wp_unslash( $_POST['wps_membership_product_offer_price_type'] ) ) : ''; // phpcs:ignore
			if ( ! empty( $offered_product ) && is_array( $offered_product ) ) {
				foreach ( $offered_product as $key => $product_id ) {

					wps_membership_update_meta_data( $product_id, '_wps_membership_discount_' . $post_id, $product_discount );
					if ( '%' == $discount_type ) {

						wps_membership_update_meta_data( $product_id, '_wps_membership_percentage', 'yes' );
					} else {

						wps_membership_update_meta_data( $product_id, '_wps_membership_percentage', 'no' );
					}
				}
			}
		}
		if ( ! empty( $_POST['wps_membership_plan_duration_type'] ) ) {
			if ( is_array( $_POST['wps_membership_plan_duration_type'] ) ) {

				$post_data = ! empty( $_POST['wps_membership_plan_duration_type'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['wps_membership_plan_duration_type'] ) ) : $default;

			} else {

				$post_data = ! empty( $_POST['wps_membership_plan_duration_type'] ) ? sanitize_text_field( wp_unslash( $_POST['wps_membership_plan_duration_type'] ) ) : $default;

			}
		}
		wps_membership_update_meta_data( $post_id, 'wps_membership_subscription_expiry_type', substr( $post_data, 0, -1 ) );
	}

	/**
	 * Add notices for free membership to plans.
	 */
	public function wps_membership_shipping_notice() {

		global $post;

		$screen  = get_current_screen();
		$post_id = isset( $_GET['post'] ) ? sanitize_text_field( wp_unslash( $_GET['post'] ) ) : '';
		if ( ! empty( $post_id ) ) {

			$free_shipping = wps_membership_get_meta_data( $post_id, 'wps_memebership_plan_free_shipping', true );
			$page_id       = $screen->id;
			if ( 'wps_cpt_membership' == $page_id ) {
				if ( $post->post_date_gmt == $post->post_modified_gmt ) {

					if ( 'publish' == $post->post_status ) {
						if ( ! empty( $free_shipping ) && 'yes' == $free_shipping ) {
							?>
							<div class="notice notice-success is-dismissible wps-notice"> 
								<p><strong><?php esc_html_e( 'Membership plan published successfully, Now you can manage membership free shipping ', 'membership-for-woocommerce' ); ?></strong></p>
							</div>
							<?php
						}
					}
				}
			}
		}
	}

	/**
	 * Creating shipping method for membership.
	 *
	 * @param array $methods an array of shipping methods.
	 *
	 * @since 1.0.0
	 */
	public function wps_membership_for_woo_create_shipping_method( $methods ) {

		if ( ! class_exists( 'WPS_Membership_Free_Shipping_Method' ) ) {
			/**
			 * Custom shipping class for membership.
			 */
			require_once plugin_dir_path( __FILE__ ) . '/classes/class-wps-membership-free-shipping-method.php'; // Including class file.
			new WPS_Membership_Free_Shipping_Method();
		}
	}

	/**
	 * Creating shipping method for membership.
	 *
	 * @param array  $user_id id of current user.
	 * @param object $old_user_data old data of currentt user.
	 *
	 * @since 1.0.0
	 */
	public function wps_membership_for_woo_update_profile_for_member( $user_id, $old_user_data ) {

		if ( in_array( 'member', (array) $old_user_data->roles ) ) {
			$user = new WP_User( $user_id ); // create a new user object for this user.
			$user->add_role( 'member' ); // set them to whatever role you want using the full word.
		}
	}

	/**
	 * Creating shipping method for membership.
	 *
	 * @param array $post_id id of current post.
	 *
	 * @since 1.0.0
	 */
	public function wps_membership_for_woo_add_to_trash_member( $post_id ) {
		wps_membership_update_meta_data( $post_id, 'member_status', 'cancelled' );
	}

	/**
	 * Creating activation hook new blog.
	 *
	 * @param object $new_site id of current blog.
	 *
	 * @since 1.0.0
	 */
	public function wps_membership_for_woo_on_create_new_blog( $new_site ) {
		if ( ! function_exists( 'is_plugin_active_for_network' ) ) {
			require_once ABSPATH . '/wp-admin/includes/plugin.php';
		}
		// check if the plugin has been activated on the network.
		if ( is_plugin_active_for_network( 'membership-for-woocommerce/membership-for-woocommerce.php' ) ) {
			$blog_id = $new_site->blog_id;

			// switch to newly created site.
			switch_to_blog( $blog_id );
			global $wpdb;
			$blog_ids = $wpdb->get_col( "SELECT blog_id FROM $wpdb->blogs" );
			if ( ! empty( $blog_ids ) && is_array( $blog_ids ) ) {
				foreach ( $blog_ids as $blog_id ) {
					switch_to_blog( $blog_id );

					// Creating Instance of the global functions class.
					$global_class = Membership_For_Woocommerce_Global_Functions::get();
					add_role(
						'member',
						__( 'Member', 'membership-for-woocommerce' ),
						array(
							'read' => true,
						)
					);

					/**
					 * Generating default membership plans page at the time of plugin activation.
					 */
					$wps_membership_default_plans_page_id = get_option( 'wps_membership_default_plans_page' );
					if ( empty( $wps_membership_default_plans_page_id ) ) {

						$page_content = '5' <= get_bloginfo( 'version' ) ? $global_class->gutenberg_content() : '[wps_membership_default_plans_page]';
						if ( empty( $wps_membership_default_plans_page_id ) || 'publish' !== get_post_status( $wps_membership_default_plans_page_id ) ) {

							$wps_membership_plans_page = array(
								'comment_status' => 'closed',
								'ping_status'    => 'closed',
								'post_content'   => $page_content,
								'post_name'      => 'membership-plans',
								'post_status'    => 'publish',
								'post_title'     => 'Membership Plans',
								'post_type'      => 'page',
							);

							$wps_membership_plans_post = wp_insert_post( $wps_membership_plans_page );
							update_option( 'wps_membership_default_plans_page', $wps_membership_plans_post );
						}
					} else {

						$current_post = get_post( $wps_membership_default_plans_page_id, 'ARRAY_A' );
						$current_post['post_status'] = 'publish';
						wp_update_post( $current_post );
					}

					/**
					 * Generating default membership plans page at the time of plugin activation.
					 */
					$wps_membership_default_product = get_option( 'wps_membership_default_product' );
					if ( empty( $wps_membership_default_product ) || 'private' !== get_post_status( $wps_membership_default_product ) ) {

							$wps_membership_product = array(
								'post_name'    => 'membership-product',
								'post_status'  => 'private',
								'post_title'   => 'Membership Product',
								'post_type'    => 'product',
								'post_author'  => 1,
								'post_content' => stripslashes( html_entity_decode( 'Auto generated product for membership please do not delete or update.', ENT_QUOTES, 'UTF-8' ) ),
							);

							$wps_membership_product_id = wp_insert_post( $wps_membership_product );
							if ( ! is_wp_error( $wps_membership_product_id ) ) {

								$product = wc_get_product( $wps_membership_product_id );
								wp_set_object_terms( $wps_membership_product_id, 'simple', 'product_type' );
								wps_membership_update_meta_data( $wps_membership_product_id, '_regular_price', 0 );
								wps_membership_update_meta_data( $wps_membership_product_id, '_price', 0 );
								wps_membership_update_meta_data( $wps_membership_product_id, '_visibility', 'hidden' );
								wps_membership_update_meta_data( $wps_membership_product_id, '_virtual', 'yes' );
								if ( version_compare( WC_VERSION, '3.0', '>=' ) ) {

									$product->set_reviews_allowed( false );
									$product->set_catalog_visibility( 'hidden' );
									$product->save();
								}

								update_option( 'wps_membership_default_product', $wps_membership_product_id );
							}
					}
					restore_current_blog();
				}
			}
		}
	}

	/**
	 * Cancle membership acc to subscriptions.
	 *
	 * @param mixed $wps_subscription_id id of current subscription id.
	 * @param mixed $wps_status is the subscription status.
	 *
	 * @since 1.0.0
	 */
	public function wps_membership_cancel_membership_acc_susbcription( $wps_subscription_id, $wps_status ) {

		$order_id  = wps_membership_get_meta_data( $wps_subscription_id, 'wps_parent_order', true );
		$order     = wc_get_order( $order_id );
		$member_id = '';
		if ( ! empty( $order ) && null != $order->get_items() ) {
			foreach ( $order->get_items() as $item_id => $item ) {

				if ( ! empty( $item->get_meta( '_member_id' ) ) ) {

					$member_id = $item->get_meta( '_member_id' );
				}
			}
		}

		if ( ! empty( $member_id ) ) {

			wps_membership_update_meta_data( $member_id, 'member_status', 'cancelled' );
		}
	}

	/**
	 * Assign column in user table.
	 *
	 * @param [type] $contactmethods is the method to add new column.
	 * @return [type]
	 */
	public function wps_membership_new_column_value_assign( $contactmethods ) {
		$contactmethods['member_type'] = 'Member Type';
		return $contactmethods;
	}

	/**
	 * Assign Column Name in user table.
	 *
	 * @param [type] $column is the column to create.
	 * @return [type]
	 */
	public function wps_membership_new_modify_user_table_value( $column ) {
		$column['member_type'] = 'Member Type';
		return $column;
	}

	/**
	 * Undocumented function
	 *
	 * @param [type] $val return the value.
	 * @param [type] $column_name assign value to column name.
	 * @param [type] $user_id is the user id of the current user.
	 * @return [type]
	 */
	public function wps_membership_new_modify_user_table_add_user( $val, $column_name, $user_id ) {
		switch ( $column_name ) {
			case 'member_type':
				$is_member = get_user_meta( $user_id, 'is_member', true );
				$member_label = '';
				if ( 'member' == $is_member ) {
					$member_label = 'Member';
				} else {
					$member_label = 'Non-Member';
				}
				return $member_label;
			default:
		}
		return $val;
	}

	/**
	 * Function to add new tab in product tab.
	 *
	 * @param array $product_data_tabs contains tabs.
	 * @return array
	 */
	public function mfw_attach_plan_product_data_tab( $product_data_tabs ) {
		global $post;
		$temp            = true;
		$product_id      = $post->ID;
		$terms_post      = get_the_terms( $post->cat_ID, 'product_cat' );
		$product_cat_ids = array();
		if ( ! empty( $terms_post ) && is_array( $terms_post ) ) {
			foreach ( $terms_post as $term_cat ) {

				$product_cat_ids[] = $term_cat->term_id;
			}
		}

		$product_tag_ids = array();
		$terms           = get_terms( 'product_tag' );
		if ( ! empty( $terms ) && is_array( $terms ) ) {
			foreach ( $terms as $term_tag ) {

				$product_tag_ids[] = $term_tag->term_id;
			}
		}

		$results = get_posts(
			array(
				'post_type' => 'wps_cpt_membership',
				'post_status' => 'publish',
				'meta_key' => 'wps_membership_plan_target_ids',
				'numberposts' => -1,
				'fields'  => 'ids',

			)
		);

		$product_ids  = array();
		$category_ids = array();
		$tag_ids      = array();
		if ( ! empty( $results ) && is_array( $results ) ) {
			foreach ( $results as $key => $value ) {

				$include_products = wps_membership_get_meta_data( $value, 'wps_membership_plan_target_ids', true );
				if ( ! is_array( $include_products ) && empty( $include_products ) ) {
					$include_products = array();
				}

				$offered_products = wps_membership_get_meta_data( $value, 'wps_membership_plan_target_disc_ids', true );
				if ( ! is_array( $offered_products ) && empty( $offered_products ) ) {
					$offered_products = array();
				}

				$product_ids  = array_merge( $product_ids, $include_products, $offered_products );
				$include_cats = wps_membership_get_meta_data( $value, 'wps_membership_plan_target_categories', true );
				if ( ! is_array( $include_cats ) && empty( $include_cats ) ) {
					$include_cats = array();
				}

				$offered_cats = wps_membership_get_meta_data( $value, 'wps_membership_plan_target_disc_categories', true );
				if ( ! is_array( $offered_cats ) && empty( $offered_cats ) ) {
					$offered_cats = array();
				}

				$category_ids = array_merge( $category_ids, $include_cats, $offered_cats );
				$include_tags = wps_membership_get_meta_data( $value, 'wps_membership_plan_target_tags', true );
				if ( ! is_array( $include_tags ) && empty( $include_tags ) ) {
					$include_tags = array();
				}

				$offered_tags = wps_membership_get_meta_data( $value, 'wps_membership_plan_target_disc_tags', true );
				if ( ! is_array( $offered_tags ) && empty( $offered_tags ) ) {
					$offered_tags = array();
				}

				$tag_ids = array_merge( $tag_ids, $include_tags, $offered_tags );
			}
		}

		if ( ! empty( $product_cat_ids ) && is_array( $product_cat_ids ) ) {
			foreach ( $product_cat_ids as $key => $id ) {

				if ( in_array( $id, $category_ids ) ) {
					$temp = false;
				}
			}
		}

		if ( ! empty( $product_tag_ids ) && is_array( $product_tag_ids ) ) {
			foreach ( $product_tag_ids as $key => $id ) {

				if ( in_array( $id, $tag_ids ) ) {

					$temp = false;
				}
			}
		}

		if ( in_array( $product_id, $product_ids ) ) {
			$temp = false;
		}

		if ( true == $temp ) {

			$product_data_tabs['attach-membership'] = array(
				'label'  => __( 'Attach Membership', 'membership-for-woocommerce' ),
				'target' => 'wps_attach_membership',
				'priority' => 1100,
			);
		} elseif ( ! empty( wps_membership_get_meta_data( $product_id, 'wps_membership_plan_with_product', true ) ) ) {

			wps_membership_update_meta_data( $product_id, 'wps_membership_plan_with_product', '' );
		}
		return $product_data_tabs;
	}

	/**
	 * Function for adding data fields.
	 *
	 * @return void
	 */
	public function mfw_attach_plan_product_data_fields() {
		global $post;
		$product_id = $post->ID;
		$results    = get_posts(
			array(
				'post_type'   => 'wps_cpt_membership',
				'post_status' => 'publish',
				'meta_key'    => 'wps_membership_plan_target_ids',
				'numberposts' => -1,
			)
		);

		$final_results = array(
			''        => __( 'Select Membership plan', 'membership-for-woocommerce' ),
		);

		if ( ! empty( $results ) && is_array( $results ) ) {
			foreach ( $results as $key => $value ) {

				$final_results[ $results[ $key ]->ID ] = $results[ $key ]->post_title;
			}
		}

		echo '<div id="wps_attach_membership" class="wps_membership_dropdown hidden ">';
		woocommerce_wp_select(
			array(
				'id'          => 'wps_attach_plans',
				'label'       => __( 'Select Plan', 'membership-for-woocommerce' ),
				'selected'    => true,
				'description' => __( 'Choose plan to attach with product.', 'membership-for-woocommerce' ),
				'desc_tip'    => true,
				'options'     => $final_results,
				'value'       => wps_membership_get_meta_data( $product_id, 'wps_membership_plan_with_product', true ),
			)
		);

		echo '</div>';
		wp_nonce_field( 'wps_mfw_attach_membership_nonce', 'wps_mfw_attach_membership_nonce_field' );
	}

	/**
	 * Function to save data.
	 *
	 * @return void
	 */
	public function wps_mfw_save_product_data() {
		global $post;
		if ( isset( $post->ID ) ) {
			if ( ! current_user_can( 'edit_post', $post->ID ) ) {
				return;
			}

			if ( ! isset( $_POST['wps_mfw_attach_membership_nonce_field'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wps_mfw_attach_membership_nonce_field'] ) ), 'wps_mfw_attach_membership_nonce' ) ) {
				return;
			}

			$product_id = $post->ID;
			$product    = wc_get_product( $product_id );
			if ( isset( $product ) && is_object( $product ) ) {

				$selected_plan = isset( $_POST['wps_attach_plans'] ) ? sanitize_text_field( wp_unslash( $_POST['wps_attach_plans'] ) ) : '';
				if ( ! empty( $selected_plan ) ) {

					wps_membership_update_meta_data( $product_id, 'wps_membership_plan_with_product', $selected_plan );
				} elseif ( ! empty( wps_membership_get_meta_data( $product_id, 'wps_membership_plan_with_product', true ) ) ) {

						wps_membership_update_meta_data( $product_id, 'wps_membership_plan_with_product', '' );
				}
			}
		}
	}

	/**
	 * Members billing metabox save.
	 *
	 * @return bool
	 */
	public function wps_membership_save_member_status() {

		if ( ! current_user_can( 'manage_options' ) ) {

			return false;
		}
		// Nonce verification.
		check_ajax_referer( 'members-nonce', 'nonce' );

		// Saving member actions metabox fields.
		$actions = array(
			'member_status'  => ! empty( $_POST['member_status'] ) ? sanitize_text_field( wp_unslash( $_POST['member_status'] ) ) : '',
			'member_actions' => ! empty( $_POST['member_actions'] ) ? sanitize_text_field( wp_unslash( $_POST['member_actions'] ) ) : '',
		);

		$plan_id = '';
		$post_id = ! empty( $_POST['post_id'] ) ? sanitize_text_field( wp_unslash( $_POST['post_id'] ) ) : '';
		// When plans are assigned manually.
		if ( isset( $_POST['members_plan_assign'] ) ) {

			$plan_id = ! empty( $_POST['members_plan_assign'] ) ? sanitize_text_field( wp_unslash( $_POST['members_plan_assign'] ) ) : '';
			if ( ! empty( $plan_id ) ) {

				$plan_obj  = get_post( $plan_id, ARRAY_A );
				$post_meta = get_post_meta( $plan_id );
				// Formatting array.
				if ( ! empty( $post_meta ) && is_array( $post_meta ) ) {
					foreach ( $post_meta as $post_meta_key => $post_meta_value ) {

						$post_meta[ $post_meta_key ] = reset( $post_meta_value );
					}
				}

				$plan_meta = array_merge( $plan_obj, $post_meta );
				wps_membership_update_meta_data( $post_id, 'plan_obj', $plan_meta );
			}
		}

		$post                  = get_post( $post_id );
		$current_assigned_user = '';
		$member_details        = wps_membership_get_meta_data( $post_id, 'billing_details', true );
		$email                 = ! empty( $member_details['membership_billing_email'] ) ? $member_details['membership_billing_email'] : '';
		if ( ! empty( $email ) ) {

			$user                  = get_user_by( 'email', $email );
			$current_assigned_user = $user->ID;
		} else {

			$current_assigned_user = ! empty( $_POST['wps_member_user'] ) ? sanitize_text_field( wp_unslash( $_POST['wps_member_user'] ) ) : '';
		}

		if ( $current_assigned_user ) {

			wps_membership_update_meta_data( $post_id, 'wps_member_user', $current_assigned_user );
		}

		$current_memberships = get_user_meta( $current_assigned_user, 'mfw_membership_id', true );
		$current_memberships = ! empty( $current_memberships ) ? $current_memberships : array();
		if ( ! in_array( $post_id, (array) $current_memberships ) ) {
			array_push( $current_memberships, $post_id );
		}

		if ( 'yes' == wps_membership_get_meta_data( $plan_id, 'wps_membership_subscription', true ) ) {

			wps_membership_update_meta_data( $post_id, 'is_subscription_plan_member', 'yes' );
		} else {

			wps_membership_update_meta_data( $post_id, 'is_subscription_plan_member', '' );
		}

		// Assign membership plan to user and assign 'member' role to it.
		update_user_meta( $current_assigned_user, 'mfw_membership_id', $current_memberships );
		// If manually completing membership then set its expiry date.
		if ( 'complete' == $_POST['member_status'] ) {

			// Getting current activation date.
			$current_date = gmdate( 'Y-m-d' );
			$plan_obj     = wps_membership_get_meta_data( $post_id, 'plan_obj', true );
			// Save expiry date in post.
			if ( ! empty( $plan_obj ) ) {

				$membership_plubic = new Membership_For_Woocommerce_Public( $this->plugin_name, $this->version );
				$membership_plubic->assign_club_membership_to_member( $plan_obj['ID'], $plan_obj, $post_id );
				$access_type = wps_membership_get_meta_data( $plan_obj['ID'], 'wps_membership_plan_access_type', true );
				if ( 'delay_type' == $access_type ) {

					$time_duration      = wps_membership_get_meta_data( $plan_obj['ID'], 'wps_membership_plan_time_duration', true );
					$time_duration_type = wps_membership_get_meta_data( $plan_obj['ID'], 'wps_membership_plan_time_duration_type', true );
					$current_date       = gmdate( 'Y-m-d', strtotime( $current_date . ' + ' . $time_duration . ' ' . $time_duration_type ) );
				}

				if ( 'lifetime' == $plan_obj['wps_membership_plan_name_access_type'] ) {

					wps_membership_update_meta_data( $post_id, 'member_expiry', 'Lifetime' );

				} elseif ( 'limited' == $plan_obj['wps_membership_plan_name_access_type'] ) {

					$duration    = $plan_obj['wps_membership_plan_duration'] . ' ' . $plan_obj['wps_membership_plan_duration_type'];
					$today_date  = gmdate( 'Y-m-d' );
					$expiry_date = strtotime( $today_date . $duration );
					wps_membership_update_meta_data( $post_id, 'member_expiry', $expiry_date );
					$order_id = wps_membership_get_meta_data( $post_id, 'member_order_id', true );
					if ( 'yes' == $plan_obj['wps_membership_subscription'] ) {

						$subscription_id = wps_membership_get_meta_data( $order_id, 'wps_subscription_id', true );
						if ( ! empty( $subscription_id ) ) {

							wps_membership_update_meta_data( $subscription_id, 'wps_subscription_status', 'active' );
							wps_membership_update_meta_data( $subscription_id, 'wps_next_payment_date', $expiry_date );
							if ( ! empty( $plan_obj['wps_membership_subscription_expiry'] ) ) {
								if ( function_exists( 'wps_sfw_susbcription_expiry_date' ) ) {

									$current_time         = current_time( 'timestamp' );
									$wps_susbcription_end = wps_sfw_susbcription_expiry_date( $subscription_id, $current_time );
									wps_membership_update_meta_data( $subscription_id, 'wps_susbcription_end', $wps_susbcription_end );
								}
							} else {

								wps_membership_update_meta_data( $subscription_id, 'wps_susbcription_end', 0 );
							}
						}
					}
				}

				$post        = get_post( $post_id );
				$user        = get_userdata( $current_assigned_user );
				$user        = new WP_User( $current_assigned_user ); // create a new user object for this user.
				$expiry_date = wps_membership_get_meta_data( $post_id, 'member_expiry', true );
				if ( 'Lifetime' == $expiry_date ) {

					$expiry_date = 'Lifetime';
				} else {

					$expiry_date = esc_html( ! empty( $expiry_date ) ? gmdate( 'Y-m-d', $expiry_date ) : '' );
				}

				$order_id  = wps_membership_get_meta_data( $post_id, 'member_order_id', true );
				$user_name = '';
				if ( ! empty( $user ) && is_object( $user ) && isset( $user->data->display_name ) ) {

					$user_name = $user->data->display_name;
				}
				if ( key_exists( 'membership_creation_email', WC()->mailer()->emails ) ) {

					$customer_email = WC()->mailer()->emails['membership_creation_email'];
				}
				if ( ! empty( $customer_email ) ) {

					$email_status = $customer_email->trigger( $current_assigned_user, $plan_obj, $user_name, $expiry_date, $order_id );
				}
			}

			update_user_meta( $current_assigned_user, 'is_member', 'member' );

		} elseif ( 'cancelled' == $_POST['member_status'] ) {  // If manually cancelling membership then remove its expiry date.

			$post        = get_post( $post_id );
			$user        = get_userdata( $current_assigned_user );
			$expiry_date = '';
			$plan_obj    = wps_membership_get_meta_data( $post_id, 'plan_obj', true );
			$today_date  = gmdate( 'Y-m-d' );
			// Save expiry date in post.
			if ( ! empty( $plan_obj ) ) {

				$access_type = wps_membership_get_meta_data( $plan_obj['ID'], 'wps_membership_plan_access_type', true );
				if ( 'delay_type' == $access_type ) {

					$time_duration      = wps_membership_get_meta_data( $plan_obj['ID'], 'wps_membership_plan_time_duration', true );
					$time_duration_type = wps_membership_get_meta_data( $plan_obj['ID'], 'wps_membership_plan_time_duration_type', true );
					$current_date       = gmdate( 'Y-m-d', strtotime( $today_date . ' + ' . $time_duration . ' ' . $time_duration_type ) );
				}

				if ( 'lifetime' == $plan_obj['wps_membership_plan_name_access_type'] ) {

					wps_membership_update_meta_data( $post_id, 'member_expiry', 'Lifetime' );

				} elseif ( 'limited' == $plan_obj['wps_membership_plan_name_access_type'] ) {

					$duration    = $plan_obj['wps_membership_plan_duration'] . ' ' . $plan_obj['wps_membership_plan_duration_type'];
					$expiry_date = strtotime( $current_date . $duration );
					if ( 'delay_type' == $access_type ) {

						$delay_duration = $time_duration . ' ' . $time_duration_type;
						$expiry_date    = gmdate( strtotime( $today_date . $duration ) );
						$date_exipary   = gmdate( 'Y-m-d', $expiry_date );
						$expiry_date    = strtotime( $date_exipary . $delay_duration );
					}
					wps_membership_update_meta_data( $post_id, 'member_expiry', $expiry_date );
				}
			}

			$user_name      = $user->data->display_name;
			$order_id       = wps_membership_get_meta_data( $post_id, 'member_order_id', true );
			$customer_email = WC()->mailer()->emails['membership_cancell_email'];
			$expiry_date    = wps_membership_get_meta_data( $post_id, 'member_expiry', true );
			if ( 'yes' == $plan_obj['wps_membership_subscription'] ) {

				$subscription_id = wps_membership_get_meta_data( $order_id, 'wps_subscription_id', true );
				if ( ! empty( $subscription_id ) ) {

					wps_membership_update_meta_data( $subscription_id, 'wps_subscription_status', 'cancelled' );
				}
			}

			if ( 'Lifetime' == $expiry_date ) {

				$expiry_date = 'Lifetime';
			} else {

				$expiry_date = esc_html( ! empty( $expiry_date ) ? gmdate( 'Y-m-d', $expiry_date ) : '' );
			}

			if ( ! empty( $customer_email ) ) {

				$email_status = $customer_email->trigger( $current_assigned_user, $plan_obj, $user_name, $expiry_date, $order_id );
			}

			$other_member_exists  = false;
			$wps_membership_posts = get_post_field( 'post_author', $post_id );
			$memberships          = get_user_meta( $wps_membership_posts, 'mfw_membership_id', true );
			if ( ! empty( $memberships ) && is_array( $memberships ) ) {
				foreach ( $memberships as $key => $m_id ) {

					$status = wps_membership_get_meta_data( $m_id, 'member_status', true );
					if ( 'complete' == $status ) {
						if ( $m_id == $post_id ) {
							$other_member_exists = false;
						} else {
							$other_member_exists = true;
						}
					}
				}
			}

			if ( false == $other_member_exists ) {
				update_user_meta( $current_assigned_user, 'is_member', '' );
			}
		} else {

			$order_id        = wps_membership_get_meta_data( $post_id, 'member_order_id', true );
			$expiry_date     = wps_membership_get_meta_data( $post_id, 'member_expiry', true );
			$subscription_id = wps_membership_get_meta_data( $order_id, 'wps_subscription_id', true );
			if ( 'yes' == $plan_obj['wps_membership_subscription'] || ! empty( $order_id ) ) {

				$subscription_id = wps_membership_get_meta_data( $order_id, 'wps_subscription_id', true );
				if ( ! empty( $subscription_id ) ) {

					wps_membership_update_meta_data( $subscription_id, 'wps_subscription_status', sanitize_text_field( wp_unslash( $_POST['member_status'] ) ) );
					wps_membership_update_meta_data( $subscription_id, 'wps_next_payment_date', $expiry_date );
					if ( ! empty( $plan_obj['wps_membership_subscription_expiry'] ) ) {
						if ( function_exists( 'wps_sfw_susbcription_expiry_date' ) ) {

							$current_time         = current_time( 'timestamp' );
							$wps_susbcription_end = wps_sfw_susbcription_expiry_date( $subscription_id, $current_time );
							wps_membership_update_meta_data( $subscription_id, 'wps_susbcription_end', $wps_susbcription_end );
						}
					} else {

						wps_membership_update_meta_data( $subscription_id, 'wps_susbcription_end', 0 );
					}
				}
			}
		}

		// PAR compatible.
		do_action( 'wps_wpr_assign_points_to_user', $_POST );

		if ( ! empty( $actions ) && is_array( $actions ) ) {
			foreach ( $actions as $action => $value ) {

				if ( array_key_exists( $action, $_POST ) ) {

					wps_membership_update_meta_data( $post_id, $action, $value );
				}
			}
		}

		// Saving member billing details metabox fields.
		if ( isset( $_POST['payment_gateway_select'] ) ) {

			$payment = ! empty( $_POST['payment_gateway_select'] ) ? sanitize_text_field( wp_unslash( $_POST['payment_gateway_select'] ) ) : '';

		} elseif ( isset( $_POST['billing_payment'] ) ) {

			$payment = ! empty( $_POST['billing_payment'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_payment'] ) ) : '';
		} else {
			$payment = ! empty( wps_membership_get_meta_data( $post_id, 'billing_details_payment', true ) ) ? wps_membership_get_meta_data( $post_id, 'billing_details_payment', true ) : '';
		}

		$wps_wsfw_error_text = esc_html__( 'Membership Status changed', 'membership-for-woocommerce' );
		$message             = array(
			'msg'     => $wps_wsfw_error_text,
			'msgType' => 'success',
		);
		wp_send_json( $message );
	}

	/**
	 * Create plan ajax callback.
	 *
	 * @return bool
	 */
	public function wps_membership_create_plan_reg_callback() {

		if ( ! current_user_can( 'manage_options' ) ) {

			return false;
		}

		check_ajax_referer( 'membership-registration-nonce', 'nonce' );

		$plan_price         = isset( $_POST['plan_price'] ) ? sanitize_text_field( wp_unslash( $_POST['plan_price'] ) ) : '';
		$plan_access_type   = isset( $_POST['plan_access_type'] ) ? sanitize_text_field( wp_unslash( $_POST['plan_access_type'] ) ) : '';
		$plan_title         = isset( $_POST['plan_title'] ) ? sanitize_text_field( wp_unslash( $_POST['plan_title'] ) ) : '';
		$plan_duration_type = isset( $_POST['plan_duration_type'] ) ? sanitize_text_field( wp_unslash( $_POST['plan_duration_type'] ) ) : '';
		$plan_duration      = isset( $_POST['plan_duration'] ) ? sanitize_text_field( wp_unslash( $_POST['plan_duration'] ) ) : '';
		if ( ! empty( $plan_price ) && ! empty( $plan_access_type ) && ! empty( $plan_title ) ) {
			$plan_id = wp_insert_post(
				array(
					'post_type'    => 'wps_cpt_membership',
					'post_title'   => $plan_title,
					'post_status'  => 'publish',
				),
				true
			);

			wps_membership_update_meta_data( $plan_id, 'wps_membership_plan_price', $plan_price );
			wps_membership_update_meta_data( $plan_id, 'wps_membership_plan_name_access_type', $plan_access_type );
			if ( 'limited' == $plan_access_type ) {

				wps_membership_update_meta_data( $plan_id, 'wps_membership_plan_duration', $plan_duration );
				wps_membership_update_meta_data( $plan_id, 'wps_membership_plan_duration_type', $plan_duration_type );
			}

			$temp_array = array( 'wps_membership_plan_price', 'wps_membership_plan_name_access_type', 'wps_membership_plan_duration', 'wps_membership_plan_duration_type' );
			if ( ! empty( $this->get_plans_default_value() ) && is_array( $this->get_plans_default_value() ) ) {
				foreach ( $this->get_plans_default_value() as $field => $value ) {

					$default = ! empty( $value['default'] ) ? $value['default'] : '';
					if ( ! in_array( $field, $temp_array ) ) {

						wps_membership_update_meta_data( $plan_id, $field, $default );
					}
				}
			}
		}
	}

	/**
	 * Function for registration.
	 *
	 * @return void
	 */
	public function wps_membership_search_products_for_membership_registration() {

		$return         = array();
		$search_results = new WP_Query(
			array(
				's'                   => ! empty( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '',
				'post_type'           => array( 'product', 'product_variation' ),
				'post_status'         => array( 'publish' ),
				'ignore_sticky_posts' => 1,
				'posts_per_page'      => -1,
			)
		);

		/**
		 * Filter for search products.
		 *
		 * @since 1.0.0
		 */
		$search_results = apply_filters( 'wps_membership_search_products_for_membership', $search_results );
		if ( $search_results->have_posts() ) {
			while ( $search_results->have_posts() ) {

				$search_results->the_post();
				$title = ( mb_strlen( $search_results->post->post_title ) > 50 ) ? mb_substr( $search_results->post->post_title, 0, 49 ) . '...' : $search_results->post->post_title;

				/**
				 * Check for post type as query sometimes returns posts even after mentioning post_type.
				 * As some plugins alter query which causes issues.
				 */
				$post_type = get_post_type( $search_results->post->ID );
				if ( 'product' !== $post_type && 'product_variation' !== $post_type ) {

					continue;
				}

				$exclude = wps_membership_get_meta_data( $search_results->post->ID, '_wps_membership_exclude', true );
				if ( 'yes' === $exclude ) {
					continue;
				}

				$product                   = wc_get_product( $search_results->post->ID );
				$downloadable              = $product->is_downloadable();
				$stock                     = $product->get_stock_status();
				$product_type              = $product->get_type();
				$unsupported_product_types = array(
					'grouped',
					'external',
					'subscription',
					'variable-subscription',
					'subscription_variation',
				);

				if ( in_array( $product_type, $unsupported_product_types, true ) || 'outofstock' === $stock ) {

					continue;
				}

				$return[] = array( $search_results->post->ID, $title );
			}
		}

		echo wp_json_encode( $return );
		wp_die();
	}


	/**
	 * Functional for save registration form.
	 *
	 * @return void
	 */
	public function mfw_admin_save_tab_settings_reg_form() {
		global $mfw_wps_mfw_obj;
		$results = get_posts(
			array(
				'post_type'   => 'wps_cpt_membership',
				'post_status' => 'publish',
				'numberposts' => -1,
				'fields'      => 'ids',
			)
		);

		if ( isset( $_POST['wps_membership_restriction_button'] ) ) {

			$value_check = isset( $_POST['wps_nonce_name'] ) ? sanitize_text_field( wp_unslash( $_POST['wps_nonce_name'] ) ) : '';
			wp_verify_nonce( $value_check, 'wps-form-nonce' );
			foreach ( $results as $key => $value ) {

				$wps_membership_plan_target_ids        = isset( $_POST[ 'wps_membership_plan_target_ids_' . $value ] ) ? map_deep( wp_unslash( $_POST[ 'wps_membership_plan_target_ids_' . $value ] ), 'sanitize_text_field' ) : array();
				$wps_membership_plan_target_categories = isset( $_POST[ 'wps_membership_plan_target_cats_' . $value ] ) ? map_deep( wp_unslash( $_POST[ 'wps_membership_plan_target_cats_' . $value ] ), 'sanitize_text_field' ) : array();
				$wps_membership_plan_target_tags       = isset( $_POST[ 'wps_membership_plan_target_tags_' . $value ] ) ? map_deep( wp_unslash( $_POST[ 'wps_membership_plan_target_tags_' . $value ] ), 'sanitize_text_field' ) : array();
				if ( is_array( $wps_membership_plan_target_ids ) && ! empty( $wps_membership_plan_target_ids ) ) {

					wps_membership_update_meta_data( $value, 'wps_membership_plan_target_ids', $wps_membership_plan_target_ids );
				}
				if ( is_array( $wps_membership_plan_target_categories ) && ! empty( $wps_membership_plan_target_categories ) ) {

					wps_membership_update_meta_data( $value, 'wps_membership_plan_target_categories', $wps_membership_plan_target_categories );
				}
				if ( is_array( $wps_membership_plan_target_tags ) && ! empty( $wps_membership_plan_target_tags ) ) {

					wps_membership_update_meta_data( $value, 'wps_membership_plan_target_tags', $wps_membership_plan_target_tags );
				}
			}
		}

		// flag variable to show success msg for members creation.
		$wps_success_msg = false;
		if ( isset( $_POST['wps_add_member_button'] ) ) {

			$value_check = isset( $_POST['wps_nonce_name'] ) ? sanitize_text_field( wp_unslash( $_POST['wps_nonce_name'] ) ) : '';
			wp_verify_nonce( $value_check, 'wps-form-nonce' );

			$wps_mfw_user_id = ! empty( $_POST['wps_member_user'] ) ? sanitize_text_field( wp_unslash( $_POST['wps_member_user'] ) ) : '';
			$post_id = wp_insert_post(
				array(
					'post_type'    => 'wps_cpt_members',
					'post_status'  => 'publish',
					'post_author'  => $wps_mfw_user_id,
				),
				true
			);
			wps_membership_update_meta_data( $post_id, 'member_status', 'complete' );
			$actions = array(
				'member_status'  => 'complete',
				'member_actions' => '',
			);
			$plan_id = '';
			// When plans are assigned manually.
			$wps_success_msg = true;
			if ( isset( $_POST['members_plan_assign'] ) ) {

				$plan_id = ! empty( $_POST['members_plan_assign'] ) ? sanitize_text_field( wp_unslash( $_POST['members_plan_assign'] ) ) : '';
				if ( ! empty( $plan_id ) ) {

					$plan_obj  = get_post( $plan_id, ARRAY_A );
					$post_meta = get_post_meta( $plan_id );
					// Formatting array.
					if ( ! empty( $post_meta ) && is_array( $post_meta ) ) {
						foreach ( $post_meta as $post_meta_key => $post_meta_value ) {

							$post_meta[ $post_meta_key ] = reset( $post_meta_value );
						}
					}

					$plan_meta = array_merge( $plan_obj, $post_meta );
					wps_membership_update_meta_data( $post_id, 'plan_obj', $plan_meta );
				}
			}

			$post                  = get_post( $post_id );
			$current_assigned_user = '';
			$member_details        = wps_membership_get_meta_data( $post_id, 'billing_details', true );
			$email                 = ! empty( $member_details['membership_billing_email'] ) ? $member_details['membership_billing_email'] : '';
			if ( ! empty( $email ) ) {

				$user = get_user_by( 'email', $email );
				$current_assigned_user = $user->ID;
			} else {

				$current_assigned_user = ! empty( $_POST['wps_member_user'] ) ? sanitize_text_field( wp_unslash( $_POST['wps_member_user'] ) ) : '';
			}

			if ( $current_assigned_user ) {

				wps_membership_update_meta_data( $post_id, 'wps_member_user', $current_assigned_user );
			}

			$current_memberships = get_user_meta( $current_assigned_user, 'mfw_membership_id', true );
			$current_memberships = ! empty( $current_memberships ) ? $current_memberships : array();
			if ( ! in_array( $post_id, (array) $current_memberships ) ) {
				array_push( $current_memberships, $post_id );
			}

			if ( 'yes' == wps_membership_get_meta_data( $plan_id, 'wps_membership_subscription', true ) ) {

				wps_membership_update_meta_data( $post_id, 'is_subscription_plan_member', 'yes' );
			} else {

				wps_membership_update_meta_data( $post_id, 'is_subscription_plan_member', '' );
			}

			// Assign membership plan to user and assign 'member' role to it.
			update_user_meta( $current_assigned_user, 'mfw_membership_id', $current_memberships );
			$this->global_class->wps_mfw_membership_welcome_mail( $wps_mfw_user_id );

			// Getting current activation date.
			$current_date = gmdate( 'Y-m-d' );
			$plan_obj     = wps_membership_get_meta_data( $post_id, 'plan_obj', true );
			// Save expiry date in post.
			if ( ! empty( $plan_obj ) && is_array( $plan_obj ) ) {

				$membership_plubic = new Membership_For_Woocommerce_Public( $this->plugin_name, $this->version );
				$membership_plubic->assign_club_membership_to_member( $plan_obj['ID'], $plan_obj, $post_id );
				$access_type = wps_membership_get_meta_data( $plan_obj['ID'], 'wps_membership_plan_access_type', true );
				if ( 'delay_type' == $access_type ) {

					$time_duration      = wps_membership_get_meta_data( $plan_obj['ID'], 'wps_membership_plan_time_duration', true );
					$time_duration_type = wps_membership_get_meta_data( $plan_obj['ID'], 'wps_membership_plan_time_duration_type', true );
					$current_date = gmdate( 'Y-m-d', strtotime( $current_date . ' + ' . $time_duration . ' ' . $time_duration_type ) );
				}

				if ( 'lifetime' == $plan_obj['wps_membership_plan_name_access_type'] ) {

					wps_membership_update_meta_data( $post_id, 'member_expiry', 'Lifetime' );

				} elseif ( 'limited' == $plan_obj['wps_membership_plan_name_access_type'] ) {

					$duration    = $plan_obj['wps_membership_plan_duration'] . ' ' . $plan_obj['wps_membership_plan_duration_type'];
					$today_date  = gmdate( 'Y-m-d' );
					$expiry_date = strtotime( $today_date . $duration );
					wps_membership_update_meta_data( $post_id, 'member_expiry', $expiry_date );
					$order_id = wps_membership_get_meta_data( $post_id, 'member_order_id', true );
					if ( array_key_exists( 'wps_membership_subscription', $plan_obj ) ) {
						if ( 'yes' == $plan_obj['wps_membership_subscription'] ) {

							$subscription_id = wps_membership_get_meta_data( $order_id, 'wps_subscription_id', true );
							if ( ! empty( $subscription_id ) ) {

								wps_membership_update_meta_data( $subscription_id, 'wps_subscription_status', 'active' );
								wps_membership_update_meta_data( $subscription_id, 'wps_next_payment_date', $expiry_date );
								if ( ! empty( $plan_obj['wps_membership_subscription_expiry'] ) ) {
									if ( function_exists( 'wps_sfw_susbcription_expiry_date' ) ) {

										$current_time = current_time( 'timestamp' );
										$wps_susbcription_end = wps_sfw_susbcription_expiry_date( $subscription_id, $current_time );
										wps_membership_update_meta_data( $subscription_id, 'wps_susbcription_end', $wps_susbcription_end );
									}
								} else {

									wps_membership_update_meta_data( $subscription_id, 'wps_susbcription_end', 0 );
								}
							}
						}
					}
				}

				$post        = get_post( $post_id );
				$user        = get_userdata( $current_assigned_user );
				$user        = new WP_User( $current_assigned_user ); // create a new user object for this user.
				$expiry_date = wps_membership_get_meta_data( $post_id, 'member_expiry', true );
				if ( 'Lifetime' == $expiry_date ) {

					$expiry_date = 'Lifetime';
				} else {

					$expiry_date = esc_html( ! empty( $expiry_date ) ? gmdate( 'Y-m-d', $expiry_date ) : '' );
				}

				$order_id  = wps_membership_get_meta_data( $post_id, 'member_order_id', true );
				$user_name = '';
				if ( isset( $user->data->display_name ) ) {

					$user_name = $user->data->display_name;
				}
				$customer_email = '';
				if ( key_exists( 'membership_creation_email', WC()->mailer()->emails ) ) {

					$customer_email = WC()->mailer()->emails['membership_creation_email'];
				}
				if ( ! empty( $customer_email ) ) {
					$email_status = $customer_email->trigger( $current_assigned_user, $plan_obj, $user_name, $expiry_date, $order_id );
				}
			}

			update_user_meta( $current_assigned_user, 'is_member', 'member' );
			if ( ! empty( $actions ) && is_array( $actions ) ) {
				foreach ( $actions as $action => $value ) {

					if ( array_key_exists( $action, $_POST ) ) {

						wps_membership_update_meta_data( $post_id, $action, $value );
					}
				}
			}

			// Saving member billing details metabox fields.
			if ( isset( $_POST['payment_gateway_select'] ) ) {

				$payment = ! empty( $_POST['payment_gateway_select'] ) ? sanitize_text_field( wp_unslash( $_POST['payment_gateway_select'] ) ) : '';

			} elseif ( isset( $_POST['billing_payment'] ) ) {

				$payment = ! empty( $_POST['billing_payment'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_payment'] ) ) : '';
			} else {
				$payment = ! empty( wps_membership_get_meta_data( $post_id, 'billing_details_payment', true ) ) ? wps_membership_get_meta_data( $post_id, 'billing_details_payment', true ) : '';
			}

				// phpcs:disable
			$fields = array(
				'membership_billing_first_name' => ! empty( $_POST['billing_first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_first_name'] ) ) : '',
				'membership_billing_last_name'  => ! empty( $_POST['billing_last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_last_name'] ) ) : '',
				'membership_billing_company'    => ! empty( $_POST['billing_company'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_company'] ) ) : '',
				'membership_billing_address_1'  => ! empty( $_POST['billing_address_1'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_address_1'] ) ) : '',
				'membership_billing_address_2'  => ! empty( $_POST['billing_address_2'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_address_2'] ) ) : '',
				'membership_billing_city'       => ! empty( $_POST['billing_city'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_city'] ) ) : '',
				'membership_billing_postcode'   => ! empty( $_POST['billing_postcode'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_postcode'] ) ) : '',
				'membership_billing_country'    => ! empty( $_POST['billing_country'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_country'] ) ) : '',
				'membership_billing_state'      => ! empty( $_POST['billing_state'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_state'] ) ) : '',
				'membership_billing_email'      => ! empty( $_POST['billing_email'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_email'] ) ) : '',
				'membership_billing_phone'      => ! empty( $_POST['billing_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_phone'] ) ) : '',
				'payment_method'                => $payment,
			);          // phpcs:enable

			wps_membership_update_meta_data( $post_id, 'billing_details', $fields );
		}

		// show success msg for members creation from admin end.
		if ( $wps_success_msg ) {

			$wps_mfw_error_text = esc_html__( 'Member added successfully !', 'membership-for-woocommerce' );
			$mfw_wps_mfw_obj->wps_mfw_plug_admin_notice( $wps_mfw_error_text, 'success' );
		}
	}

	/**
	 * Function to send msg to all members.
	 *
	 * @return void
	 */
	public function wps_mfwp_send_msg_to_all_members() {
		if ( isset( $_POST['wps-mfwp-send-to-all-members'] ) ) {

			$value_check = isset( $_POST['wps_send_msg_hidden'] ) ? sanitize_text_field( wp_unslash( $_POST['wps_send_msg_hidden'] ) ) : '';
			wp_verify_nonce( $value_check, 'wps_mfw_send_msg_nonce' );
			$members = get_posts(
				array(
					'post_type' => 'wps_cpt_members',
					'post_status' => array( 'publish', 'draft' ),
					'numberposts' => -1,
				)
			);

			if ( ! empty( $members ) && is_array( $members ) ) {
				foreach ( $members as $index => $values ) {

					$status = wps_membership_get_meta_data( $values->ID, 'member_status', true );
					if ( 'complete' === $status ) {

						$user_id = wps_membership_get_meta_data( $values->ID, 'wps_member_user', true );
						if ( ! empty( $user_id ) ) {

							$user = get_userdata( $user_id );
							if ( ! empty( $user ) && is_object( $user ) ) {

								$user_email = $user->user_email;
								// For simplicity, lets assume that user has typed their first and last name when they sign up.
								$user_full_name = $user->user_firstname . ' ' . $user->user_lastname;
								$to             = $user_email;
								$subject        = 'Important message for you!';
								$body           = isset( $_POST['wps-mfwp-msg-body'] ) ? sanitize_text_field( wp_unslash( $_POST['wps-mfwp-msg-body'] ) ) : '';
								$headers        = array( 'Content-Type: text/html; charset=UTF-8' );
								$headers        = 'From: ' . get_option( 'admin_email' ) . "\r\n";
								wp_mail( $to, $subject, $body, $headers );
							}
						}
					}
				}
			}
		}
	}

	/**
	 * Creating API settings.
	 *
	 * @param array $mfw_settings_api mfw_settings_api.
	 * @return array
	 */
	public function wps_membership_api_html_settings( $mfw_settings_api ) {

		$wps_api_settings = array(
			array(
				'title'       => __( 'Enable API Settings', 'membership-for-woocommerce' ),
				'type'        => 'radio-switch',
				'description' => __( 'Enable plugin to start the functionality.', 'membership-for-woocommerce' ),
				'id'          => 'wps_membership_enable_api_settings',
				'value'       => get_option( 'wps_membership_enable_api_settings' ),
				'class'       => 'mfw-radio-switch-class',
				'options'     => array(
					'yes' => __( 'YES', 'membership-for-woocommerce' ),
					'no'  => __( 'NO', 'membership-for-woocommerce' ),
				),
			),
			array(
				'title'       => __( 'Consumer Secret', 'membership-for-woocommerce' ),
				'type'        => 'text',
				'description' => __( 'Use this keys to fetch plugin API', 'membership-for-woocommerce' ),
				'placeholder' => __( 'Secret Key', 'membership-for-woocommerce' ),
				'id'          => 'wps_membership_api_consumer_secret_keys',
				'value'       => get_option( 'wps_membership_api_consumer_secret_keys' ),
			),
			array(
				'type'        => 'simple-button',
				'id'          => 'mfw_button_api_settings',
				'button_text' => __( 'Save Settings', 'membership-for-woocommerce' ),
				'class'       => 'mfw-button-class',
			),
			array(
				'type'        => 'simple-button',
				'id'          => 'mfw_button_generate_keys_settings',
				'button_text' => __( 'Generate Keys', 'membership-for-woocommerce' ),
				'class'       => 'mfw-button-class',
			),
		);
		$mfw_settings_api = array_merge( $mfw_settings_api, $wps_api_settings );
		return $mfw_settings_api;
	}

	/**
	 * Save API settings here.
	 *
	 * @return void
	 */
	public function mfw_admin_save_api_settings() {

		global $mfw_wps_mfw_obj;
		if ( isset( $_POST['mfw_button_api_settings'] ) && ( ! empty( $_POST['wps_tabs_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wps_tabs_nonce'] ) ), 'admin_save_data' ) ) ) {

			$wps_mfw_gen_flag     = false;
			$mfw_genaral_settings = apply_filters( 'mfw_api_settings_array', array() );
			$mfw_button_index     = array_search( 'submit', array_column( $mfw_genaral_settings, 'type' ), true );
			if ( false === $mfw_button_index ) {

				$mfw_button_index = array_search( 'simple-button', array_column( $mfw_genaral_settings, 'type' ), true );
			}
			if ( false === $mfw_button_index ) {

				$mfw_button_index = array_search( 'multi-button', array_column( $mfw_genaral_settings, 'type' ), true );
			}

			if ( false !== $mfw_button_index ) {

				unset( $mfw_genaral_settings[ $mfw_button_index ] );
				if ( is_array( $mfw_genaral_settings ) && ! empty( $mfw_genaral_settings ) ) {

					foreach ( $mfw_genaral_settings as $mfw_genaral_setting ) {
						if ( isset( $mfw_genaral_setting['id'] ) && '' !== $mfw_genaral_setting['id'] ) {
							if ( isset( $_POST[ $mfw_genaral_setting['id'] ] ) ) {

								update_option( $mfw_genaral_setting['id'], is_array( $_POST[ $mfw_genaral_setting['id'] ] ) ? map_deep( wp_unslash( $_POST[ $mfw_genaral_setting['id'] ] ), 'sanitize_text_field' ) : sanitize_text_field( wp_unslash( $_POST[ $mfw_genaral_setting['id'] ] ) ) );
							} else {

								update_option( $mfw_genaral_setting['id'], '' );
							}
						} else {

							$wps_mfw_gen_flag = true;
						}
					}
				}

				if ( $wps_mfw_gen_flag ) {

					$wps_mfw_error_text = esc_html__( 'Id of some field is missing', 'membership-for-woocommerce' );
					$mfw_wps_mfw_obj->wps_mfw_plug_admin_notice( $wps_mfw_error_text, 'error' );
				} else {

					$wps_mfw_error_text = esc_html__( 'Settings saved !', 'membership-for-woocommerce' );
					$mfw_wps_mfw_obj->wps_mfw_plug_admin_notice( $wps_mfw_error_text, 'success' );
				}
			}
		}
	}

	/**
	 * This function is used to generate consumer secret.
	 *
	 * @return void
	 */
	public function mfw_generate_api_keys_settings() {

		global $mfw_wps_mfw_obj;
		if ( isset( $_POST['mfw_button_generate_keys_settings'] ) && ( ! empty( $_POST['wps_tabs_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wps_tabs_nonce'] ) ), 'admin_save_data' ) ) ) {
			$wps_mfw_gen_flag                   = true;
			$wps_membership_enable_api_settings = ! empty( $_POST['wps_membership_enable_api_settings'] ) ? sanitize_text_field( wp_unslash( $_POST['wps_membership_enable_api_settings'] ) ) : '';

			if ( 'on' === $wps_membership_enable_api_settings ) {

				$wps_membership_api_consumer_secret_keys = 'wps_mfw_' . wc_rand_hash();
				update_option( 'wps_membership_enable_api_settings', $wps_membership_enable_api_settings );
				update_option( 'wps_membership_api_consumer_secret_keys', $wps_membership_api_consumer_secret_keys );
				$wps_mfw_gen_flag = false;
			}

			if ( $wps_mfw_gen_flag ) {

				$wps_mfw_error_text = esc_html__( 'Id of some field is missing', 'membership-for-woocommerce' );
				$mfw_wps_mfw_obj->wps_mfw_plug_admin_notice( $wps_mfw_error_text, 'error' );
			} else {

				$wps_mfw_error_text = esc_html__( 'Settings saved !', 'membership-for-woocommerce' );
				$mfw_wps_mfw_obj->wps_mfw_plug_admin_notice( $wps_mfw_error_text, 'success' );
			}
		}
	}

	/**
	 * This function is used to create other settings html.
	 *
	 * @param  array $mfw_settings_other mfw_settings_other.
	 * @return array
	 */
	public function wps_mfw_layout_html_settings( $mfw_settings_other ) {

		$wps_other_settings = array(
			array(
				'title'       => __( 'Enable Members Dashboard', 'membership-for-woocommerce' ),
				'type'        => 'radio-switch',
				'description' => __( 'Enable this setting to display the members dashboard on the My Account page', 'membership-for-woocommerce' ),
				'id'          => 'wps_msfw_enable_members_dashboard',
				'value'       => get_option( 'wps_msfw_enable_members_dashboard' ),
				'class'       => 'mfw-radio-switch-class',
			),
			array(
				'title' => __( 'Choose the color scheme for the Members Dashboard', 'membership-for-woocommerce' ),
				'type'  => 'color',
				'id'    => 'wps_msfw_dashboard_color',
				'value' => empty( get_option( 'wps_msfw_dashboard_color' ) ) ? '#7BCD66' : get_option( 'wps_msfw_dashboard_color' ),
				'class' => 'mfw-text-class',
				'placeholder' => __( 'Background Color', 'membership-for-woocommerce' ),
			),
			array(
				'title'       => __( 'Membership Tab Layout Settings', 'membership-for-woocommerce' ),
				'type'        => 'radio-switch',
				'description' => __( 'Enable this setting to apply the new layout to membership tab areas for an improved user experience.', 'membership-for-woocommerce' ),
				'id'          => 'wps_msfw_enable_new_layout_settings',
				'value'       => get_option( 'wps_msfw_enable_new_layout_settings' ),
				'class'       => 'mfw-radio-switch-class',
			),
			array(
				'title' => __( 'Choose the color scheme for the Membership tab layout', 'membership-for-woocommerce' ),
				'type'  => 'color',
				'id'    => 'wps_msfw_new_layout_color',
				'value' => empty( get_option( 'wps_msfw_new_layout_color' ) ) ? '#ff7700' : get_option( 'wps_msfw_new_layout_color' ),
				'class' => 'mfw-text-class',
				'placeholder' => __( 'Background Color', 'membership-for-woocommerce' ),
				'form-title'  => 'wps_mfw_add_border',
			),
			array(
				'title'       => __( 'Enable this to show the active membership section', 'membership-for-woocommerce' ),
				'type'        => 'radio-switch',
				'description' => __( 'Enable this setting to display the active membership list name section on the membership dashboard.', 'membership-for-woocommerce' ),
				'id'          => 'wps_mfw_show_active_membership_section',
				'value'       => get_option( 'wps_mfw_show_active_membership_section' ),
				'class'       => 'mfw-radio-switch-class',
			),
			array(
				'title'       => __( 'Enable this to show the active susbcription section', 'membership-for-woocommerce' ),
				'type'        => 'radio-switch',
				'description' => __( 'Enable this setting to display the active susbcription list name section on the membership dashboard.', 'membership-for-woocommerce' ),
				'id'          => 'wps_mfw_show_active_subscription_section',
				'value'       => get_option( 'wps_mfw_show_active_subscription_section' ),
				'class'       => 'mfw-radio-switch-class',
			),
			array(
				'title'       => __( 'Enable this to show the cart maximum discount section', 'membership-for-woocommerce' ),
				'type'        => 'radio-switch',
				'description' => __( 'Enable this setting to display the maximum cart discount amount section on the membership dashboard.', 'membership-for-woocommerce' ),
				'id'          => 'wps_mfw_show_cart_max_discount_section',
				'value'       => get_option( 'wps_mfw_show_cart_max_discount_section' ),
				'class'       => 'mfw-radio-switch-class',
			),
			array(
				'title'       => __( 'Enable this to allow users to mute offer notifications', 'membership-for-woocommerce' ),
				'type'        => 'radio-switch',
				'description' => __( 'Give users access to mute offer notifications from WhatsApp, SMS, and email.', 'membership-for-woocommerce' ),
				'id'          => 'wps_mfw_mute_offer_notify',
				'value'       => get_option( 'wps_mfw_mute_offer_notify' ),
				'class'       => 'mfw-radio-switch-class',
				'form-title'  => 'wps_mfw_add_border',
			),
			array(
				'title'       => __( 'Enable Redirection Settings', 'membership-for-woocommerce' ),
				'type'        => 'radio-switch',
				'description' => __( 'Enable this setting to redirect users when they register on your site.', 'membership-for-woocommerce' ),
				'id'          => 'wps_membership_enable_other_settings',
				'value'       => get_option( 'wps_membership_enable_other_settings' ),
				'class'       => 'mfw-radio-switch-class',
				'options'     => array(
					'yes' => __( 'YES', 'membership-for-woocommerce' ),
					'no'  => __( 'NO', 'membership-for-woocommerce' ),
				),
			),
			array(
				'title'       => __( 'Choose the page for redirection.', 'membership-for-woocommerce' ),
				'type'        => 'select',
				'description' => __( 'Select the page where you want to redirect users when they register on the site.', 'membership-for-woocommerce' ),
				'id'          => 'wps_msfw_page_for_redirection_user',
				'value'       => get_option( 'wps_msfw_page_for_redirection_user' ),
				'options'     => $this->wps_msfw_list_all_wprdpress_pages(),
				'form-title'  => 'wps_mfw_add_border',
			),
			array(
				'title'       => __( 'Display the header on the Membership page.', 'membership-for-woocommerce' ),
				'type'        => 'radio-switch',
				'description' => __( 'Enable this setting to display the header on the membership page.', 'membership-for-woocommerce' ),
				'id'          => 'wps_show_header_on_membership_page',
				'value'       => get_option( 'wps_show_header_on_membership_page' ),
				'class'       => 'mfw-radio-switch-class',
			),
			array(
				'title'       => __( 'Display the footer on the Membership page.', 'membership-for-woocommerce' ),
				'type'        => 'radio-switch',
				'description' => __( 'Enable this setting to display the footer on the membership page.', 'membership-for-woocommerce' ),
				'id'          => 'wps_show_footer_on_membership_page',
				'value'       => get_option( 'wps_show_footer_on_membership_page' ),
				'class'       => 'mfw-radio-switch-class',
				'form-title'  => 'wps_mfw_add_border',
			),
			array(
				'title'       => __( 'Create a one-time discount coupon for new members.', 'membership-for-woocommerce' ),
				'type'        => 'radio-switch',
				'description' => __( 'Enable this setting to reward new members with a coupon. Ensure that the membership order status is set to either processing or completed.', 'membership-for-woocommerce' ),
				'id'          => 'wps_msfw_enable_to_rewards_one_time_coupon',
				'value'       => get_option( 'wps_msfw_enable_to_rewards_one_time_coupon' ),
				'class'       => 'mfw-radio-switch-class',
			),
			array(
				'title'       => __( 'Enter Coupon Amount', 'membership-for-woocommerce' ),
				'type'        => 'number',
				'description' => __( 'Please enter the coupon amount to assign to new members.', 'membership-for-woocommerce' ),
				'placeholder' => __( 'Coupon Amount', 'membership-for-woocommerce' ),
				'id'          => 'wps_msfw_one_time_coupon_amount',
				'value'       => get_option( 'wps_msfw_one_time_coupon_amount' ),
				'form-title'  => 'wps_mfw_add_border',
			),
			array(
				'title'       => __( 'Enable this to establish a community for users.', 'membership-for-woocommerce' ),
				'type'        => 'radio-switch',
				'description' => __( 'Activate these settings to create and manage a member community based on membership plans, displayed on the My Account page.', 'membership-for-woocommerce' ),
				'id'          => 'wps_msfw_enable_to_show_members_community',
				'value'       => get_option( 'wps_msfw_enable_to_show_members_community' ),
				'class'       => 'mfw-radio-switch-class',
			),
			array(
				'title'       => __( "Enter the user's BG image URL", 'membership-for-woocommerce' ),
				'type'        => 'text',
				'description' => __( "The entered image URL will be used as the background image in the user's community section on the My Account page.", 'membership-for-woocommerce' ),
				'placeholder' => __( 'enter image url', 'membership-for-woocommerce' ),
				'id'          => 'wps_msfw_user_community_bg_image',
				'value'       => get_option( 'wps_msfw_user_community_bg_image' ),
				'form-title'  => 'wps_mfw_add_border',
			),
			array(
				'title'       => __( 'Membership Plan Page Template', 'membership-for-woocommerce' ),
				'type'        => 'select',
				'description' => __( 'Select Template for Plan Page', 'membership-for-woocommerce' ),
				'id'          => 'wps_membership_plan_page_temp',
				'value'       => get_option( 'wps_membership_plan_page_temp' ),
				'options'     => array(
					'temp1' => __( 'Template 1', 'membership-for-woocommerce' ),
					'temp2' => __( 'Template 2', 'membership-for-woocommerce' ),
					'temp3' => __( 'Template 3', 'membership-for-woocommerce' ),
				),
			),
			array(
				'title'       => __( 'Change Buy Now button text.', 'membership-for-woocommerce' ),
				'type'        => 'text',
				'description' => __( 'Change the text of Buy Now Button.', 'membership-for-woocommerce' ),
				'placeholder' => __( 'Add Text', 'membership-for-woocommerce' ),
				'id'          => 'wps_membership_change_buy_now_text',
				'value'       => get_option( 'wps_membership_change_buy_now_text' ),
				'options'     => array(
					'yes'     => __( 'YES', 'membership-for-woocommerce' ),
					'no'      => __( 'NO', 'membership-for-woocommerce' ),
				),
			),
			array(
				'title'       => __( 'Enable Dark Mode', 'membership-for-woocommerce' ),
				'type'        => 'radio-switch',
				'description' => __( 'Enable to display plan page in dark mode.', 'membership-for-woocommerce' ),
				'id'          => 'wps_membership_plan_page_dark_mode',
				'value'       => get_option( 'wps_membership_plan_page_dark_mode' ),
				'options'     => array(
					'yes' => __( 'YES', 'membership-for-woocommerce' ),
					'no'  => __( 'NO', 'membership-for-woocommerce' ),
				),
			),
			array(
				'type'        => 'multi-button',
				'id'          => 'mfw_button_other_settings',
				'button_text' => __( 'Save Settings', 'membership-for-woocommerce' ),
				'class'       => 'mfw-button-class',
				'multi-class' => 'wps_mfw_floating_button',
			),
		);
		$mfw_settings_other = array_merge( $mfw_settings_other, $wps_other_settings );
		return $mfw_settings_other;
	}

	/**
	 * This function is used to create pdf settings.
	 *
	 * @param  array $layout_settings layout_settings.
	 * @return array
	 */
	public function wps_msfw_pdf_settings( $layout_settings ) {
		if ( is_plugin_active( 'pdf-generator-for-wp/pdf-generator-for-wp.php' ) ) {

			$pdf_settings = array(
				array(
					'title'       => __( 'Enable this option to display the PDF icon only for member users.', 'membership-for-woocommerce' ),
					'type'        => 'radio-switch',
					'description' => __( "Enable this feature to ensure that only members can access the PDF icon. The 'PDF Generator for WP by WP Swings' plugin is required for this functionality.", 'membership-for-woocommerce' ),
					'id'          => 'wps_msfw_enable_pdf_icon_for_member_users',
					'value'       => get_option( 'wps_msfw_enable_pdf_icon_for_member_users' ),
					'class'       => 'mfw-radio-switch-class',
				),
			);
			$layout_settings = $this->wps_msfw_insert_org_key_value_pair( $layout_settings, $pdf_settings, 16 );
		}
		return $layout_settings;
	}

	/**
	 * Save API settings here.
	 *
	 * @return void
	 */
	public function mfw_admin_save_other_settings() {

		global $mfw_wps_mfw_obj;
		if ( isset( $_POST['mfw_button_other_settings'] ) && ( ! empty( $_POST['wps_tabs_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wps_tabs_nonce'] ) ), 'admin_save_data' ) ) ) {

			$wps_mfw_gen_flag     = false;
			$mfw_genaral_settings = apply_filters( 'mfw_layout_settings_array', array() );
			$mfw_button_index     = array_search( 'submit', array_column( $mfw_genaral_settings, 'type' ) );
			if ( isset( $mfw_button_index ) && ( null == $mfw_button_index || '' == $mfw_button_index ) ) {

				$mfw_button_index = array_search( 'multi-button', array_column( $mfw_genaral_settings, 'type' ) );
			}

			if ( isset( $mfw_button_index ) && '' !== $mfw_button_index ) {

				unset( $mfw_genaral_settings[ $mfw_button_index ] );
				if ( is_array( $mfw_genaral_settings ) && ! empty( $mfw_genaral_settings ) ) {

					foreach ( $mfw_genaral_settings as $mfw_genaral_setting ) {
						if ( isset( $mfw_genaral_setting['id'] ) && '' !== $mfw_genaral_setting['id'] ) {
							if ( isset( $_POST[ $mfw_genaral_setting['id'] ] ) ) {

								update_option( $mfw_genaral_setting['id'], is_array( $_POST[ $mfw_genaral_setting['id'] ] ) ? map_deep( wp_unslash( $_POST[ $mfw_genaral_setting['id'] ] ), 'sanitize_text_field' ) : sanitize_text_field( wp_unslash( $_POST[ $mfw_genaral_setting['id'] ] ) ) );
							} else {

								update_option( $mfw_genaral_setting['id'], '' );
							}
						} else {

							$wps_mfw_gen_flag = true;
						}
					}
				}

				if ( $wps_mfw_gen_flag ) {

					$wps_mfw_error_text = esc_html__( 'Id of some field is missing', 'membership-for-woocommerce' );
					$mfw_wps_mfw_obj->wps_mfw_plug_admin_notice( $wps_mfw_error_text, 'error' );
				} else {

					$wps_mfw_error_text = esc_html__( 'Settings saved !', 'membership-for-woocommerce' );
					$mfw_wps_mfw_obj->wps_mfw_plug_admin_notice( $wps_mfw_error_text, 'success' );
				}
			}
		}

		// save buudy press settings.
		$this->wps_msfw_save_buddy_press_settings();
	}

	/**
	 * This function is used to list all WpordPress pages.
	 *
	 * @return array
	 */
	public function wps_msfw_list_all_wprdpress_pages() {

		$wps_msfw_all_pages = array();
		if ( ! empty( get_pages() ) && is_array( get_pages() ) ) {
			foreach ( get_pages() as $page ) {
				if ( 'Checkout' !== $page->post_title ) {

					$wps_msfw_all_pages[ $page->ID ] = $page->post_title;
				}
			}
		}
		return $wps_msfw_all_pages;
	}

	/** ******* Wallet plugin compatible ********** */

	/**
	 * Undocumented function.
	 *
	 * @param  array $mfw_settings_other mfw_settings_other.
	 * @return array
	 */
	public function wps_msfw_restrict_wallet_payment( $mfw_settings_other ) {

		$other_settings     = array(
			array(
				'title'       => __( 'Enable this setting to restrict payment via Wallet.', 'membership-for-woocommerce' ),
				'type'        => 'radio-switch',
				'description' => __( 'Enable this setting to restrict wallet payments on the cart and checkout pages.', 'membership-for-woocommerce' ),
				'id'          => 'wps_msfw_restrict_payment_via_wallet',
				'value'       => get_option( 'wps_msfw_restrict_payment_via_wallet' ),
				'class'       => 'mfw-radio-switch-class',
				'options'     => array(
					'yes' => __( 'YES', 'membership-for-woocommerce' ),
					'no'  => __( 'NO', 'membership-for-woocommerce' ),
				),
			),
		);
		$mfw_settings_other = $this->wps_msfw_insert_org_key_value_pair( $mfw_settings_other, $other_settings, 4 );
		return $mfw_settings_other;
	}

	/**
	 * This function is used to set array index.
	 *
	 * @param  array  $arr            arr.
	 * @param  array  $inserted_array inserted_array.
	 * @param  string $index          index.
	 * @return array
	 */
	public function wps_msfw_insert_org_key_value_pair( $arr, $inserted_array, $index ) {

		$arrayend   = array_splice( $arr, $index );
		$arraystart = array_splice( $arr, 0, $index );
		return ( array_merge( $arraystart, $inserted_array, $arrayend ) );
	}

	/**
	 * This function is used to create whatsapp api notification settings.
	 *
	 * @param  array $wps_whatsapp_settings wps_whatsapp_settings.
	 * @return array
	 */
	public function wps_mfw_whatsapp_api_settings( $wps_whatsapp_settings ) {

		$url              = '<a href="https://business.facebook.com/business/loginpage/?next=https%3A%2F%2Fdevelopers.facebook.com%2Fapps%2F967217188484687%2Fwhatsapp-business%2Fwa-dev-console%2F%3Fbusiness_id%3D1466242894064567#" class="wps_wpr_create_whatsapp_token_link" target="_blank">Click Here</a>';
		$num              = '<a href="https://developers.facebook.com/apps/1306844587187157/whatsapp-business/wa-dev-console/?business_id=1466242894064567" class="wps_wpr_create_whatsapp_token_link" target="_blank">Click Here</a>';
		$preview          = '<a href="#" target="_blank" class="wps_wpr_preview_whatsapp_sample">Preview Sample Template</a>';
		$wps_app_settings = array(
			array(
				'title'       => __( 'Enable Whatsapp API Features', 'membership-for-woocommerce' ),
				'type'        => 'radio-switch',
				'description' => __( 'Enable this settings to use whatsapp notification features.', 'membership-for-woocommerce' ),
				'id'          => 'wps_wpr_enable_whatsapp_api_feature',
				'value'       => get_option( 'wps_wpr_enable_whatsapp_api_feature' ),
				'class'       => 'mfw-radio-switch-class',
				'options'     => array(
					'yes' => __( 'YES', 'membership-for-woocommerce' ),
					'no'  => __( 'NO', 'membership-for-woocommerce' ),
				),
			),
			array(
				'title'       => __( 'Enter Access Token', 'membership-for-woocommerce' ),
				'type'        => 'text',
				'description' => /* translators: %s: token */ sprintf( __( 'Please enter your access token. To create a token, %s', 'membership-for-woocommerce' ), wp_kses_post( $url ) ),
				'placeholder' => __( 'Enter Access Token', 'membership-for-woocommerce' ),
				'id'          => 'wps_wpr_whatsapp_access_token',
				'value'       => get_option( 'wps_wpr_whatsapp_access_token' ),
			),
			array(
				'title'       => __( 'Enter Phone Number ID', 'membership-for-woocommerce' ),
				'type'        => 'number',
				'description' => /* translators: %s: Phone number */ sprintf( __( 'Please enter you phone number id. To get Phone number ID, %s', 'membership-for-woocommerce' ), wp_kses_post( $num ) ),
				'placeholder' => __( 'Enter Phone no', 'membership-for-woocommerce' ),
				'id'          => 'wps_wpr_whatsapp_phone_num_id',
				'value'       => get_option( 'wps_wpr_whatsapp_phone_num_id' ),
			),
			array(
				'title'       => __( 'Enter whatsapp template name', 'membership-for-woocommerce' ),
				'type'        => 'text',
				'description' => /* translators: %s: template */ sprintf( __( 'The WhatsApp template name must remain fixed and cannot be modified. You can use this name when creating a custom template, %s', 'membership-for-woocommerce' ), wp_kses_post( $preview ) ),
				'placeholder' => __( 'Template Name', 'membership-for-woocommerce' ),
				'id'          => 'wps_wpr_whatsapp_msg_temp_name',
				'value'       => ! empty( get_option( 'wps_wpr_whatsapp_msg_temp_name' ) ) ? get_option( 'wps_wpr_whatsapp_msg_temp_name' ) : 'membership_template',
			),
		);
		$wps_whatsapp_settings = array_merge( $wps_whatsapp_settings, $wps_app_settings );
		return $wps_whatsapp_settings;
	}

	/**
	 * Creating settings for SMS integration.
	 *
	 * @param  array $sms_settings sms_settings.
	 * @return array
	 */
	public function wps_mfw_sms_api_settings( $sms_settings ) {

		$url              = '<a href="https://console.twilio.com/?frameUrl=%2Fconsole%3Fx-target-region%3Dus1" class="wps_wpr_create_whatsapp_token_link" target="_blank">Click Here</a>';
		$num              = '<a href="https://console.twilio.com/us1/develop/phone-numbers/manage/search?isoCountry=US&types[]=Local&types[]=Mobile&types[]=Tollfree&capabilities[]=Fax&capabilities[]=Mms&capabilities[]=Sms&capabilities[]=Voice&searchTerm=&searchFilter=left&searchType=number" class="wps_wpr_create_whatsapp_token_link" target="_blank">Click Here</a>';
		$wps_app_settings = array(
			array(
				'title'       => __( 'Enable SMS API Features', 'membership-for-woocommerce' ),
				'type'        => 'radio-switch',
				'description' => __( 'Enable this settings to use sms notification features.', 'membership-for-woocommerce' ),
				'id'          => 'wps_wpr_enable_sms_api_feature',
				'value'       => get_option( 'wps_wpr_enable_sms_api_feature' ),
				'class'       => 'mfw-radio-switch-class',
				'options'     => array(
					'yes' => __( 'YES', 'membership-for-woocommerce' ),
					'no'  => __( 'NO', 'membership-for-woocommerce' ),
				),
			),
			array(
				'title'       => __( 'Enter Account SID', 'membership-for-woocommerce' ),
				'type'        => 'text',
				'description' => /* translators: %s: sid */ sprintf( __( 'Please enter your Account SID. To create a SID, %s', 'membership-for-woocommerce' ), wp_kses_post( $url ) ),
				'placeholder' => __( 'Enter Account SID', 'membership-for-woocommerce' ),
				'id'          => 'wps_wpr_sms_account_sid',
				'value'       => get_option( 'wps_wpr_sms_account_sid' ),
			),
			array(
				'title'       => __( 'Enter Account Auth Token', 'membership-for-woocommerce' ),
				'type'        => 'text',
				'description' => /* translators: %s: auth token */ sprintf( __( 'Please enter your auth token. To create a auth token, %s', 'membership-for-woocommerce' ), wp_kses_post( $url ) ),
				'placeholder' => __( 'Enter Auth Token', 'membership-for-woocommerce' ),
				'id'          => 'wps_wpr_sms_auth_token',
				'value'       => get_option( 'wps_wpr_sms_auth_token' ),
			),
			array(
				'title'       => __( 'Enter Account Twilio Number', 'membership-for-woocommerce' ),
				'type'        => 'number',
				'description' => /* translators: %s: twilio number */ sprintf( __( 'Please enter a valid twilio account number. To Buy a Twilio Number, %s', 'membership-for-woocommerce' ), wp_kses_post( $num ) ),
				'placeholder' => __( 'Enter Twilio no', 'membership-for-woocommerce' ),
				'id'          => 'wps_wpr_sms_twilio_num_id',
				'value'       => get_option( 'wps_wpr_sms_twilio_num_id' ),
			),
			array(
				'title'       => __( 'Allow SMS between community users', 'membership-for-woocommerce' ),
				'type'        => 'radio-switch',
				'description' => __( 'Enable this setting to allow community users to send SMS messages to each other.', 'membership-for-woocommerce' ),
				'id'          => 'wps_wpr_enable_sms_btw_comm_user',
				'value'       => get_option( 'wps_wpr_enable_sms_btw_comm_user' ),
				'class'       => 'mfw-radio-switch-class',
				'options'     => array(
					'yes' => __( 'YES', 'membership-for-woocommerce' ),
					'no'  => __( 'NO', 'membership-for-woocommerce' ),
				),
			),
		);
		$sms_settings = array_merge( $sms_settings, $wps_app_settings );
		return $sms_settings;
	}

	/**
	 * Creating email setting for sending offer notifications.
	 *
	 * @param  array $email_settings email_settings.
	 * @return array
	 */
	public function wps_mfw_email_api_settings( $email_settings ) {

		$wps_app_settings = array(
			array(
				'title'       => __( 'Enable Email Features', 'membership-for-woocommerce' ),
				'type'        => 'radio-switch',
				'description' => __( 'Enable this settings to use email notification features.', 'membership-for-woocommerce' ),
				'id'          => 'wps_wpr_enable_email_api_feature',
				'value'       => get_option( 'wps_wpr_enable_email_api_feature' ),
				'class'       => 'mfw-radio-switch-class',
				'options'     => array(
					'yes' => __( 'YES', 'membership-for-woocommerce' ),
					'no'  => __( 'NO', 'membership-for-woocommerce' ),
				),
			),
			array(
				'type'        => 'multi-button',
				'id'          => 'wps_wpr_save_whatsapp_api_settings',
				'button_text' => __( 'Save Settings', 'membership-for-woocommerce' ),
				'class'       => 'mfw-button-class',
				'multi-class' => 'wps_mfw_floating_button',
			),
		);
		$email_settings = array_merge( $email_settings, $wps_app_settings );
		return $email_settings;
	}

	/**
	 * Save Whatsapp API settings here.
	 *
	 * @return void
	 */
	public function mfw_admin_save_whatsapp_api_settings() {

		global $mfw_wps_mfw_obj;
		if ( isset( $_POST['wps_wpr_save_whatsapp_api_settings'] ) && ( ! empty( $_POST['wps_tabs_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wps_tabs_nonce'] ) ), 'admin_save_data' ) ) ) {

			$wps_mfw_gen_flag      = false;
			$whatsapp_settings_arr = apply_filters( 'mfw_whatsapp_api_settings_array', array() );
			$sms_settings_arr      = apply_filters( 'mfw_sms_api_settings_array', array() );
			$email_settings_arr    = apply_filters( 'mfw_email_api_settings_array', array() );
			$mfw_genaral_settings  = array_merge( $whatsapp_settings_arr, $sms_settings_arr, $email_settings_arr );
			$mfw_button_index      = array_search( 'submit', array_column( $mfw_genaral_settings, 'type' ) );
			if ( isset( $mfw_button_index ) && ( null == $mfw_button_index || '' == $mfw_button_index ) ) {

				$mfw_button_index = array_search( 'multi-button', array_column( $mfw_genaral_settings, 'type' ) );
			}

			if ( isset( $mfw_button_index ) && '' !== $mfw_button_index ) {

				unset( $mfw_genaral_settings[ $mfw_button_index ] );
				if ( is_array( $mfw_genaral_settings ) && ! empty( $mfw_genaral_settings ) ) {

					foreach ( $mfw_genaral_settings as $mfw_genaral_setting ) {
						if ( isset( $mfw_genaral_setting['id'] ) && '' !== $mfw_genaral_setting['id'] ) {
							if ( isset( $_POST[ $mfw_genaral_setting['id'] ] ) ) {

								update_option( $mfw_genaral_setting['id'], is_array( $_POST[ $mfw_genaral_setting['id'] ] ) ? map_deep( wp_unslash( $_POST[ $mfw_genaral_setting['id'] ] ), 'sanitize_text_field' ) : sanitize_text_field( wp_unslash( $_POST[ $mfw_genaral_setting['id'] ] ) ) );
							} else {

								update_option( $mfw_genaral_setting['id'], '' );
							}
						} else {

							$wps_mfw_gen_flag = true;
						}
					}
				}

				if ( $wps_mfw_gen_flag ) {

					$wps_mfw_error_text = esc_html__( 'Id of some field is missing', 'membership-for-woocommerce' );
					$mfw_wps_mfw_obj->wps_mfw_plug_admin_notice( $wps_mfw_error_text, 'error' );
				} else {

					$wps_mfw_error_text = esc_html__( 'Settings saved !', 'membership-for-woocommerce' );
					$mfw_wps_mfw_obj->wps_mfw_plug_admin_notice( $wps_mfw_error_text, 'success' );
				}
			}
		}
	}

	/**
	 * This function is used to send offer notification on whatsapp.
	 *
	 * @return object
	 */
	public function wps_wpr_send_offer_message_on_whatsapp() {

		if ( ! current_user_can( 'manage_options' ) ) {

			return false;
		}

		check_ajax_referer( 'wps-offer-nonce', 'nonce' );

		$response        = array();
		$response['msg'] = esc_html__( 'Whatsapp Notification feature is not enable!', 'membership-for-woocommerce' );
		if ( 'on' === get_option( 'wps_wpr_enable_whatsapp_api_feature', 'no' ) ) {

			$wps_org_offer_plan_id  = ! empty( $_POST['wps_org_offer_plan_id'] ) && is_array( $_POST['wps_org_offer_plan_id'] ) ? map_deep( wp_unslash( $_POST['wps_org_offer_plan_id'] ), 'sanitize_text_field' ) : array();
			$wps_wpr_offer_message  = ! empty( $_POST['wps_wpr_offer_message'] ) ? sanitize_text_field( wp_unslash( $_POST['wps_wpr_offer_message'] ) ) : esc_html__( 'Limited-time deal: Grab amazing discounts on your favorite items!', 'membership-for-woocommerce' );
			$users                  = get_users( array( 'fields' => 'ids' ) );
			$wps_wpr_store_match_id = array();
			update_option( 'wps_wpr_offer_message', $wps_wpr_offer_message );
			if ( ! empty( $users ) && is_array( $users ) ) {
				foreach ( $users as $user_id ) {

					$wps_mfw_stop_whatsapp = get_user_meta( $user_id, 'wps_mfw_stop_whatsapp', true );
					if ( 'yes' === $wps_mfw_stop_whatsapp ) {

						continue;
					}

					$current_memberships = get_user_meta( $user_id, 'mfw_membership_id', true );
					if ( ! empty( $current_memberships ) && is_array( $current_memberships ) ) {
						foreach ( $current_memberships as $member_assigned_id ) {

							$active_plan = wps_membership_get_meta_data( $member_assigned_id, 'plan_obj', true );
							if ( empty( $active_plan ) ) {

								continue;
							}
							if ( in_array( $active_plan['ID'], $wps_org_offer_plan_id ) ) {

								$wps_wpr_store_match_id[ $user_id ][] = $active_plan['ID'];
							}
						}
					}

					if ( array_key_exists( $user_id, $wps_wpr_store_match_id ) ) {

						$country_code_name              = get_user_meta( $user_id, 'billing_country', true );
						$country_code                   = $this->global_class->get_country_code_by_name( $country_code_name );
						$whatsapp_number                = get_user_meta( $user_id, 'billing_phone', true );
						$whatsapp_number                = ! empty( $whatsapp_number ) ? $country_code . $whatsapp_number : '';
						$user_obj                       = get_user_by( 'id', $user_id );
						$wps_wpr_whatsapp_access_token  = ! empty( get_option( 'wps_wpr_whatsapp_access_token' ) ) ? get_option( 'wps_wpr_whatsapp_access_token' ) : '';
						$wps_wpr_whatsapp_phone_num_id  = ! empty( get_option( 'wps_wpr_whatsapp_phone_num_id' ) ) ? get_option( 'wps_wpr_whatsapp_phone_num_id' ) : '';
						$wps_wpr_whatsapp_msg_temp_name = ! empty( get_option( 'wps_wpr_whatsapp_msg_temp_name' ) ) ? get_option( 'wps_wpr_whatsapp_msg_temp_name' ) : 'membership_template';
						$api_header                     = array(
							'Content-Type: application/json',
							'Authorization: Bearer ' . $wps_wpr_whatsapp_access_token,
						);

						$curl_data = array(
							'messaging_product' => 'whatsapp',
							'to' => $whatsapp_number,
							'type' => 'template',
							'template' => array(
								'name' => $wps_wpr_whatsapp_msg_temp_name,
								'language' => array(
									'code' => 'en_US',
								),
								'components' => array(
									array(
										'type' => 'body',
										'parameters' => array(
											array(
												'type' => 'text',
												'text' => ! empty( $user_obj->display_name ) ? $user_obj->display_name : $user_obj->user_name,
											),
											array(
												'type' => 'text',
												'text' => $wps_wpr_offer_message,
											),
										),
									),
								),
							),
						);

						$data = wp_json_encode( $curl_data );

						// LOAD THE WC LOGGER.
						$logger = wc_get_logger();

						$curl = curl_init();

						curl_setopt_array(
							$curl,
							array(
								CURLOPT_URL => 'https://graph.facebook.com/v21.0/' . $wps_wpr_whatsapp_phone_num_id . '/messages',
								CURLOPT_RETURNTRANSFER => true,
								CURLOPT_ENCODING => '',
								CURLOPT_MAXREDIRS => 10,
								CURLOPT_TIMEOUT => 0,
								CURLOPT_FOLLOWLOCATION => true,
								CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
								CURLOPT_CUSTOMREQUEST => 'POST',
								CURLOPT_POSTFIELDS => $data,
								CURLOPT_HTTPHEADER => $api_header,
							)
						);

						$response = curl_exec( $curl );

						// LOG THE Result.
						$logger->info( wc_print_r( 'User ID : ' . $user_id . ' Response from Whatsapp API :' . $response, true ), array( 'source' => 'response-whatsapp-api' ) );
						curl_close( $curl );

						$response = json_decode( $response, true );
					} else {

						$response['msg'] = esc_html__( 'This selected membership does not belong to any user.', 'membership-for-woocommerce' );
					}
				}
			} else {

				$response['msg'] = esc_html__( 'No user found.', 'membership-for-woocommerce' );
			}
		}
		wp_send_json( $response );
		wp_die();
	}

	/**
	 * This function is used to send offer notification via sms.
	 *
	 * @return object
	 */
	public function wps_wpr_send_offer_message_via_sms() {

		if ( ! current_user_can( 'manage_options' ) ) {

			return false;
		}

		check_ajax_referer( 'wps-offer-nonce', 'nonce' );

		$response                        = array();
		$response['msg']                 = esc_html__( 'SMS Notification feature is not enable!', 'membership-for-woocommerce' );
		$wps_wpr_enable_sms_api_feature  = ! empty( get_option( 'wps_wpr_enable_sms_api_feature' ) ) ? get_option( 'wps_wpr_enable_sms_api_feature' ) : 'no';
		if ( 'on' === $wps_wpr_enable_sms_api_feature ) {

			// get sms integration settings.
			$wps_wpr_sms_account_sid   = ! empty( get_option( 'wps_wpr_sms_account_sid' ) ) ? get_option( 'wps_wpr_sms_account_sid' ) : '';
			$wps_wpr_sms_auth_token    = ! empty( get_option( 'wps_wpr_sms_auth_token' ) ) ? get_option( 'wps_wpr_sms_auth_token' ) : '';
			$wps_wpr_sms_twilio_num_id = ! empty( get_option( 'wps_wpr_sms_twilio_num_id' ) ) ? get_option( 'wps_wpr_sms_twilio_num_id' ) : '';
			if ( ! empty( $wps_wpr_sms_account_sid ) && ! empty( $wps_wpr_sms_auth_token ) && ! empty( $wps_wpr_sms_twilio_num_id ) ) {

				// get selected plans ids and offer msg.
				$success_count          = 0;
				$error_count            = 0;
				$unmatch_count          = 0;
				$wps_org_offer_plan_id  = ! empty( $_POST['wps_org_offer_plan_id'] ) && is_array( $_POST['wps_org_offer_plan_id'] ) ? map_deep( wp_unslash( $_POST['wps_org_offer_plan_id'] ), 'sanitize_text_field' ) : array();
				$wps_wpr_offer_message  = ! empty( $_POST['wps_wpr_offer_message'] ) ? sanitize_text_field( wp_unslash( $_POST['wps_wpr_offer_message'] ) ) : esc_html__( 'Limited-time deal: Grab amazing discounts on your favorite items!', 'membership-for-woocommerce' );
				$users                  = get_users( array( 'fields' => 'ids' ) );
				$wps_wpr_store_match_id = array();
				update_option( 'wps_wpr_offer_message', $wps_wpr_offer_message );
				if ( ! empty( $users ) && is_array( $users ) ) {
					foreach ( $users as $user_id ) {

						$wps_mfw_stop_sms = get_user_meta( $user_id, 'wps_mfw_stop_sms', true );
						if ( 'yes' === $wps_mfw_stop_sms ) {

							continue;
						}

						// get user specific membership.
						$current_memberships = get_user_meta( $user_id, 'mfw_membership_id', true );
						if ( ! empty( $current_memberships ) && is_array( $current_memberships ) ) {
							foreach ( $current_memberships as $member_assigned_id ) {

								$active_plan = wps_membership_get_meta_data( $member_assigned_id, 'plan_obj', true );
								if ( empty( $active_plan ) ) {

									continue;
								}
								if ( in_array( $active_plan['ID'], $wps_org_offer_plan_id ) ) {

									$wps_wpr_store_match_id[ $user_id ][] = $active_plan['ID'];
								}
							}
						}

						// check users id found or not.
						if ( array_key_exists( $user_id, $wps_wpr_store_match_id ) ) {

							// get user billing number and country code.
							$country_code_name = get_user_meta( $user_id, 'billing_country', true );
							$country_code      = $this->global_class->get_country_code_by_name( $country_code_name );
							$billing_phone     = get_user_meta( $user_id, 'billing_phone', true );
							$billing_phone     = ! empty( $billing_phone ) ? $country_code . $billing_phone : '';
							$wps_send_contact  = '+' . $billing_phone;

							// prepare data and call sms api.
							$url       = 'https://api.twilio.com/2010-04-01/Accounts/' . $wps_wpr_sms_account_sid . '/Messages.json';
							$ch        = curl_init();
							$curl_data = array(
								'From' => $wps_wpr_sms_twilio_num_id,
								'Body' => $wps_wpr_offer_message,
								'To'   => $wps_send_contact,
							);

							curl_setopt( $ch, CURLOPT_URL, $url );
							curl_setopt( $ch, CURLOPT_TIMEOUT, 30 ); // timeout after 30 seconds.
							curl_setopt( $ch, CURLOPT_RETURNTRANSFER, 1 );
							curl_setopt( $ch, CURLOPT_HTTPAUTH, CURLAUTH_ANY );
							curl_setopt( $ch, CURLOPT_POSTFIELDS, $curl_data );
							curl_setopt( $ch, CURLOPT_USERPWD, "$wps_wpr_sms_account_sid:$wps_wpr_sms_auth_token" );
							$response    = curl_exec( $ch );
							$response    = json_decode( $response );
							$status_code = curl_getinfo( $ch, CURLINFO_HTTP_CODE );
							// check success response.
							if ( '201' == $status_code ) {

								++$success_count;
							} else {

								++$error_count;
							}
						} else {

							++$unmatch_count;
						}
					}
				} else {

					$response['msg'] = esc_html__( 'No user found!', 'membership-for-woocommerce' );
				}
			} else {

				$response['msg'] = esc_html__( 'Fields are empty in the SMS integration settings!', 'membership-for-woocommerce' );
			}
		}

		// send success/error response.
		if ( $success_count > 0 ) {

			$response = array(
				'result' => true,
				'msg' => esc_html__( 'Your offer messages has been sent successfully!', 'membership-for-woocommerce' ),
			);
		} elseif ( $error_count > 0 ) {

			$response = array( 'msg' => esc_html__( 'Invalid phone number!', 'membership-for-woocommerce' ) );
		} elseif ( $unmatch_count > 0 ) {

			$response = array( 'msg' => esc_html__( 'The selected membership does not belong to any user!', 'membership-for-woocommerce' ) );
		}
		wp_send_json( $response );
		wp_die();
	}

	/**
	 * This function is used to send offer messages on email wps_wpr_send_offer_message_via_sms.
	 *
	 * @return object
	 */
	public function wps_wpr_send_offer_messages_via_email() {

		if ( ! current_user_can( 'manage_options' ) ) {

			return false;
		}

		check_ajax_referer( 'wps-offer-nonce', 'nonce' );

		$response        = array();
		$response['msg'] = esc_html__( 'Email Notification feature is not enable!', 'membership-for-woocommerce' );
		if ( 'on' === get_option( 'wps_wpr_enable_email_api_feature' ) ) {

			// get selected plans ids and offer msg.
			$wps_org_offer_plan_id  = ! empty( $_POST['wps_org_offer_plan_id'] ) && is_array( $_POST['wps_org_offer_plan_id'] ) ? map_deep( wp_unslash( $_POST['wps_org_offer_plan_id'] ), 'sanitize_text_field' ) : array();
			$wps_wpr_offer_message  = ! empty( $_POST['wps_wpr_offer_message'] ) ? sanitize_text_field( wp_unslash( $_POST['wps_wpr_offer_message'] ) ) : esc_html__( 'Limited-time deal: Grab amazing discounts on your favorite items!', 'membership-for-woocommerce' );
			if ( ! empty( $wps_org_offer_plan_id ) && is_array( $wps_org_offer_plan_id ) ) {

				$success_count          = 0;
				$error_count            = 0;
				$users                  = get_users( array( 'fields' => 'ids' ) );
				$wps_wpr_store_match_id = array();
				update_option( 'wps_wpr_offer_message', $wps_wpr_offer_message );
				if ( ! empty( $users ) && is_array( $users ) ) {
					foreach ( $users as $user_id ) {

						$wps_mfw_email_sms = get_user_meta( $user_id, 'wps_mfw_email_sms', true );
						if ( 'yes' === $wps_mfw_email_sms ) {

							continue;
						}

						// get user specific membership.
						$current_memberships = get_user_meta( $user_id, 'mfw_membership_id', true );
						if ( ! empty( $current_memberships ) && is_array( $current_memberships ) ) {
							foreach ( $current_memberships as $member_assigned_id ) {

								$active_plan = wps_membership_get_meta_data( $member_assigned_id, 'plan_obj', true );
								if ( empty( $active_plan ) ) {

									continue;
								}
								if ( in_array( $active_plan['ID'], $wps_org_offer_plan_id ) ) {

									$wps_wpr_store_match_id[ $user_id ][] = $active_plan['ID'];
								}
							}
						}

						// check users id found or not.
						if ( array_key_exists( $user_id, $wps_wpr_store_match_id ) ) {

							$user    = get_user_by( 'ID', $user_id );
							$to      = $user->user_email;
							$subject = esc_html__( 'Exclusive Membership Offer!', 'membership-for-woocommerce' );
							$headers = array( 'Content-Type: text/html; charset=UTF-8' );
							wp_mail( $to, $subject, $wps_wpr_offer_message, $headers );
							++$success_count;
						} else {

							++$error_count;
						}
					}
				} else {

					$response['msg'] = esc_html__( 'No user found!', 'membership-for-woocommerce' );
				}
			} else {

				$response['msg'] = esc_html__( 'Please choose plan!', 'membership-for-woocommerce' );
			}
		}

		if ( $success_count > 0 ) {

			$response = array(
				'result' => true,
				'msg' => esc_html__( 'Your offer messages has been sent successfully!', 'membership-for-woocommerce' ),
			);
		} elseif ( $error_count > 0 ) {

			$response = array( 'msg' => esc_html__( 'The selected membership does not belong to any user!', 'membership-for-woocommerce' ) );
		}
		wp_send_json( $response );
		wp_die();
	}

	/**
	 * Google Captcha HMTL.
	 *
	 * @param  array $captcha_settings captcha_settings.
	 * @return array
	 */
	public function wps_msfw_google_captcha_settings( $captcha_settings ) {
		$url              = '<a href="https://www.google.com/recaptcha/admin/create" target="_blank">' . esc_html__( 'Click Here', 'membership-for-woocommerce' ) . '</a>';
		$wps_app_settings = array(
			array(
				'title'       => __( 'Enable to override the Login and Sign Up pages', 'membership-for-woocommerce' ),
				'type'        => 'radio-switch',
				'description' => __( 'Override the default registration and signup page with the membership registration and signup page.', 'membership-for-woocommerce' ),
				'id'          => 'wps_mfw_enable_override_login_signup',
				'value'       => get_option( 'wps_mfw_enable_override_login_signup' ),
				'class'       => 'mfw-radio-switch-class',
				'options'     => array(
					'yes' => __( 'YES', 'membership-for-woocommerce' ),
					'no'  => __( 'NO', 'membership-for-woocommerce' ),
				),
			),
			array(
				'title'       => __( 'Enter Welcome message for user', 'membership-for-woocommerce' ),
				'type'        => 'text',
				'description' => __( 'Enter a welcome message that will appear on the login and signup form.', 'membership-for-woocommerce' ),
				'placeholder' => __( 'enter welcome message', 'membership-for-woocommerce' ),
				'id'          => 'wps_mfw_user_welcome_msg',
				'value'       => get_option( 'wps_mfw_user_welcome_msg' ),
			),
			array(
				'title' => __( 'Choose form color', 'membership-for-woocommerce' ),
				'type'  => 'color',
				'id'    => 'wps_mfw_login_form_color',
				'value' => get_option( 'wps_mfw_login_form_color' ),
				'class' => 'mfw-text-class',
				'placeholder' => __( 'Background Color', 'membership-for-woocommerce' ),
			),
			array(
				'title'       => __( 'Enable Google reCaptcha', 'membership-for-woocommerce' ),
				'type'        => 'radio-switch',
				'description' => __( 'Google reCAPTCHA will be displayed on the Login and Signup pages for enhanced security. This setting depends on the Login and Signup settings.', 'membership-for-woocommerce' ),
				'id'          => 'wps_mfw_enable_google_recaptcha',
				'value'       => get_option( 'wps_mfw_enable_google_recaptcha' ),
				'class'       => 'mfw-radio-switch-class',
				'options'     => array(
					'yes' => __( 'YES', 'membership-for-woocommerce' ),
					'no'  => __( 'NO', 'membership-for-woocommerce' ),
				),
			),
			array(
				'title'       => __( 'Enter Captcha Site Key', 'membership-for-woocommerce' ),
				'type'        => 'text',
				'description' => /* translators: %s: auth token */ sprintf( __( 'Please enter your auth token. To create a auth token, %s', 'membership-for-woocommerce' ), wp_kses_post( $url ) ),
				'placeholder' => __( 'Enter site key', 'membership-for-woocommerce' ),
				'id'          => 'wps_mfw_site_captcha_key',
				'value'       => get_option( 'wps_mfw_site_captcha_key' ),
			),
			array(
				'title'       => __( 'Enter Captcha Secret Key', 'membership-for-woocommerce' ),
				'type'        => 'text',
				'description' => /* translators: %s: auth token */ sprintf( __( 'Please enter your auth token. To create a auth token, %s', 'membership-for-woocommerce' ), wp_kses_post( $url ) ),
				'placeholder' => __( 'Enter captcha key', 'membership-for-woocommerce' ),
				'id'          => 'wps_mfw_captcha_secret_key',
				'value'       => get_option( 'wps_mfw_captcha_secret_key' ),
			),
			array(
				'title'       => __( 'Assign membership to a new user', 'membership-for-woocommerce' ),
				'type'        => 'radio-switch',
				'description' => __( 'Enable this setting to automatically assign a membership when a new user registers on your site.', 'membership-for-woocommerce' ),
				'id'          => 'wps_msfw_enable_assign_default_membership_setting',
				'value'       => get_option( 'wps_msfw_enable_assign_default_membership_setting' ),
				'class'       => 'mfw-radio-switch-class',
				'options'     => array(
					'yes' => __( 'YES', 'membership-for-woocommerce' ),
					'no'  => __( 'NO', 'membership-for-woocommerce' ),
				),
			),
			array(
				'title'       => __( 'Choose Membership', 'membership-for-woocommerce' ),
				'type'        => 'select',
				'description' => __( 'Select the membership that will be assigned to a new user upon registration.', 'membership-for-woocommerce' ),
				'id'          => 'wps_msfw_membership_assign_to_new_user',
				'value'       => get_option( 'wps_msfw_membership_assign_to_new_user' ),
				'options'     => $this->global_class->wps_msfw_list_all_membership(),
			),
			array(
				'type'        => 'simple-button',
				'id'          => 'wps_mfw_save_google_recaptcha',
				'button_text' => __( 'Save Settings', 'membership-for-woocommerce' ),
				'class'       => 'mfw-button-class',
				'multi-class' => 'wps_mfw_floating_button',
			),
			array(
				'type'        => 'simple-button',
				'id'          => 'wps_mfw_open_captcha_modal',
				'button_text' => __( 'Verify Captcha', 'membership-for-woocommerce' ),
				'class'       => 'mfw-button-class',
			),
		);
		$captcha_settings = array_merge( $captcha_settings, $wps_app_settings );
		return $captcha_settings;
	}

	/**
	 * Save and verify google captcha settings.
	 *
	 * @return void
	 */
	public function wps_msfw_save_google_captcha_settings() {

		global $mfw_wps_mfw_obj;
		// save captcha settings.
		if ( isset( $_POST['wps_mfw_save_google_recaptcha'] ) && ( ! empty( $_POST['wps_tabs_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wps_tabs_nonce'] ) ), 'admin_save_data' ) ) ) {

			$wps_mfw_gen_flag      = false;
			$mfw_genaral_settings = apply_filters( 'mfw_google_captcha_settings', array() );
			$mfw_button_index      = array_search( 'submit', array_column( $mfw_genaral_settings, 'type' ) );
			if ( isset( $mfw_button_index ) && ( null == $mfw_button_index || '' == $mfw_button_index ) ) {

				$mfw_button_index = array_search( 'simple-button', array_column( $mfw_genaral_settings, 'type' ) );
			}

			if ( isset( $mfw_button_index ) && '' !== $mfw_button_index ) {

				unset( $mfw_genaral_settings[ $mfw_button_index ] );
				if ( is_array( $mfw_genaral_settings ) && ! empty( $mfw_genaral_settings ) ) {

					foreach ( $mfw_genaral_settings as $mfw_genaral_setting ) {
						if ( isset( $mfw_genaral_setting['id'] ) && '' !== $mfw_genaral_setting['id'] ) {
							if ( isset( $_POST[ $mfw_genaral_setting['id'] ] ) ) {

								update_option( $mfw_genaral_setting['id'], is_array( $_POST[ $mfw_genaral_setting['id'] ] ) ? map_deep( wp_unslash( $_POST[ $mfw_genaral_setting['id'] ] ), 'sanitize_text_field' ) : sanitize_text_field( wp_unslash( $_POST[ $mfw_genaral_setting['id'] ] ) ) );
							} else {

								update_option( $mfw_genaral_setting['id'], '' );
							}
						} else {

							$wps_mfw_gen_flag = true;
						}
					}
				}

				if ( $wps_mfw_gen_flag ) {

					$wps_mfw_error_text = esc_html__( 'Id of some field is missing', 'membership-for-woocommerce' );
					$mfw_wps_mfw_obj->wps_mfw_plug_admin_notice( $wps_mfw_error_text, 'error' );
				} else {

					$wps_mfw_error_text = esc_html__( 'Settings saved !', 'membership-for-woocommerce' );
					$mfw_wps_mfw_obj->wps_mfw_plug_admin_notice( $wps_mfw_error_text, 'success' );
				}
			}
		}

		// verify captcha.
		if ( isset( $_POST['wps_mfw_verify_captcha'] ) && ( ! empty( $_POST['wps_tabs_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wps_tabs_nonce'] ) ), 'admin_save_data' ) ) ) {

			$wps_mfw_gen_flag                = false;
			$wps_mfw_enable_google_recaptcha = ! empty( $_POST['wps_mfw_enable_google_recaptcha'] ) ? sanitize_text_field( wp_unslash( $_POST['wps_mfw_enable_google_recaptcha'] ) ) : 'off';
			if ( 'on' === $wps_mfw_enable_google_recaptcha ) {

				$recaptcha_response       = ! empty( $_POST['g-recaptcha-response'] ) ? sanitize_text_field( wp_unslash( $_POST['g-recaptcha-response'] ) ) : '';
				$wps_mfw_site_captcha_key = ! empty( $_POST['wps_mfw_site_captcha_key'] ) ? sanitize_text_field( wp_unslash( $_POST['wps_mfw_site_captcha_key'] ) ) : '';
				$recaptcha_secret         = ! empty( $_POST['wps_mfw_captcha_secret_key'] ) ? sanitize_text_field( wp_unslash( $_POST['wps_mfw_captcha_secret_key'] ) ) : '';
				$remote_addr              = ! empty( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
				if ( ! empty( $recaptcha_response ) ) {

					$verify_url = 'https://www.google.com/recaptcha/api/siteverify';
					$response   = wp_remote_get(
						$verify_url,
						array(
							'body' => array(
								'secret'   => $recaptcha_secret,
								'response' => $recaptcha_response,
								'remoteip' => $remote_addr,
							),
						)
					);

					$response_body = wp_remote_retrieve_body( $response );
					$result        = json_decode( $response_body, true );

					if ( $result['success'] ) {

						$msg              = esc_html__( 'Captcha has been verified successfully!', 'membership-for-woocommerce' );
						$wps_mfw_gen_flag = true;
					} else {

						$msg = esc_html__( 'reCAPTCHA verification failed : invalid-input-response.', 'membership-for-woocommerce' );
					}
				} else {

					$msg = esc_html__( 'Invalid key details', 'membership-for-woocommerce' );
				}
			} else {

				$msg = esc_html__( 'Plese enable captcha settings!', 'membership-for-woocommerce' );
			}

			if ( $wps_mfw_gen_flag ) {

				$mfw_wps_mfw_obj->wps_mfw_plug_admin_notice( $msg, 'success' );
			} else {

				$mfw_wps_mfw_obj->wps_mfw_plug_admin_notice( $msg, 'error' );
			}
		}
	}

	/**
	 * Create separate tab for BuddyPress Settings.
	 *
	 * @param  array $mfw_default_tabs mfw_default_tabs.
	 * @return array
	 */
	public function wps_msfw_add_buddy_press_tabs( $mfw_default_tabs ) {

		if ( $this->global_class->wps_mfsw_is_buddy_press_active() ) {

			// The new tab to add.
			$new_tab['membership-for-woocommerce-buddy-press-settings'] = array(
				'title'     => esc_html__( 'Buddy Press', 'membership-for-woocommerce' ),
				'name'      => 'membership-for-woocommerce-buddy-press-settings',
				'file_path' => MEMBERSHIP_FOR_WOOCOMMERCE_DIR_PATH . 'admin/partials/templates/membership-templates/membership-for-woocommerce-buddy-press-settings.php',
			);

			// Get the position directly by searching for the tab name.
			$position = array_search( 'membership-for-woocommerce-google-recaptcha-settings', array_keys( $mfw_default_tabs ) );

			// Insert the new tab after the specified tab.
			// Combine before and after parts, ensuring the new tab is inserted at the correct place.
			$mfw_default_tabs = array_merge( array_slice( $mfw_default_tabs, 0, $position + 1 ), $new_tab, array_slice( $mfw_default_tabs, $position + 1 ) );
		}
		return $mfw_default_tabs;
	}

	/**
	 * Creating BuddyPress Settings.
	 *
	 * @param  array $buddy_press_settings buddy_press_settings.
	 * @return array
	 */
	public function mfw_buddy_press_setting_html( $buddy_press_settings ) {
		if ( $this->global_class->wps_mfsw_is_buddy_press_active() ) {

			$add_setting_arr_one = array(
				array(
					'title'       => __( 'Display member details on the BuddyPress dashboard.', 'membership-for-woocommerce' ),
					'type'        => 'radio-switch',
					'description' => __( 'Enable this setting to display members and their membership details on the BuddyPress dashboard.', 'membership-for-woocommerce' ),
					'id'          => 'wps_msfw_show_members_details_on_buddy_dash',
					'value'       => get_option( 'wps_msfw_show_members_details_on_buddy_dash' ),
					'class'       => 'mfw-radio-switch-class',
					'form-title'  => 'wps_mfw_add_border',
				),
				array(
					'title'       => __( 'Show the BuddyPress dashboard to members only', 'membership-for-woocommerce' ),
					'type'        => 'radio-switch',
					'description' => __( 'Turn on this setting to ensure only members can access the BuddyPress dashboard.', 'membership-for-woocommerce' ),
					'id'          => 'wps_msfw_restrict_buddy_dashboard',
					'value'       => get_option( 'wps_msfw_restrict_buddy_dashboard' ),
					'class'       => 'mfw-radio-switch-class',
					'options'     => array(
						'yes' => __( 'YES', 'membership-for-woocommerce' ),
						'no'  => __( 'NO', 'membership-for-woocommerce' ),
					),
				),
				array(
					'title'       => __( 'Choose the page for redirection.', 'membership-for-woocommerce' ),
					'type'        => 'select',
					'description' => __( 'Choose the page to which users should be redirected when they attempt to access the BuddyPress dashboard.', 'membership-for-woocommerce' ),
					'id'          => 'wps_msfw_redirect_buddy_press_user',
					'value'       => get_option( 'wps_msfw_redirect_buddy_press_user' ),
					'options'     => $this->wps_msfw_list_all_wprdpress_pages(),
					'form-title'  => 'wps_mfw_add_border',
				),
			);

			$add_setting_arr_one = apply_filters( 'wps_msfw_extend_buddy_press_settings', $add_setting_arr_one );
			$add_setting_arr_two = array(
				array(
					'type'        => 'multi-button',
					'id'          => 'mfw_button_buddy_settings',
					'button_text' => __( 'Save Settings', 'membership-for-woocommerce' ),
					'class'       => 'mfw-button-class',
					'multi-class' => 'wps_mfw_floating_button',
				),
			);
			$buddy_press_settings = array_merge( $add_setting_arr_one, $add_setting_arr_two, $buddy_press_settings );
		}
		return $buddy_press_settings;
	}

	/**
	 * Saving BuddyPress Data.
	 *
	 * @return void
	 */
	public function wps_msfw_save_buddy_press_settings() {

		global $mfw_wps_mfw_obj;
		if ( $this->global_class->wps_mfsw_is_buddy_press_active() ) {
			if ( isset( $_POST['mfw_button_buddy_settings'] ) && ( ! empty( $_POST['wps_tabs_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wps_tabs_nonce'] ) ), 'admin_save_data' ) ) ) {

				$wps_mfw_gen_flag     = false;
				$mfw_buddy_press_settings_array = apply_filters( 'mfw_buddy_press_settings_array', array() );
				$mfw_button_index     = array_search( 'submit', array_column( $mfw_buddy_press_settings_array, 'type' ) );
				if ( isset( $mfw_button_index ) && ( null == $mfw_button_index || '' == $mfw_button_index ) ) {

					$mfw_button_index = array_search( 'multi-button', array_column( $mfw_buddy_press_settings_array, 'type' ) );
				}

				if ( isset( $mfw_button_index ) && '' !== $mfw_button_index ) {

					unset( $mfw_buddy_press_settings_array[ $mfw_button_index ] );
					if ( is_array( $mfw_buddy_press_settings_array ) && ! empty( $mfw_buddy_press_settings_array ) ) {

						foreach ( $mfw_buddy_press_settings_array as $mfw_genaral_setting ) {
							if ( isset( $mfw_genaral_setting['id'] ) && '' !== $mfw_genaral_setting['id'] ) {
								if ( isset( $_POST[ $mfw_genaral_setting['id'] ] ) ) {

									update_option( $mfw_genaral_setting['id'], is_array( $_POST[ $mfw_genaral_setting['id'] ] ) ? map_deep( wp_unslash( $_POST[ $mfw_genaral_setting['id'] ] ), 'sanitize_text_field' ) : sanitize_text_field( wp_unslash( $_POST[ $mfw_genaral_setting['id'] ] ) ) );
								} else {

									update_option( $mfw_genaral_setting['id'], '' );
								}
							} else {

								$wps_mfw_gen_flag = true;
							}
						}
					}

					if ( $wps_mfw_gen_flag ) {

						$wps_mfw_error_text = esc_html__( 'Id of some field is missing', 'membership-for-woocommerce' );
						$mfw_wps_mfw_obj->wps_mfw_plug_admin_notice( $wps_mfw_error_text, 'error' );
					} else {

						$wps_mfw_error_text = esc_html__( 'Settings saved !', 'membership-for-woocommerce' );
						$mfw_wps_mfw_obj->wps_mfw_plug_admin_notice( $wps_mfw_error_text, 'success' );
					}
				}
			}
		}
	}

	/**
	 * Adding dummy hmtl in BuddyPress Settings when pro is not active.
	 *
	 * @param  array $buddy_settings buddy_settings.
	 * @return array
	 */
	public function wps_msfw_buddypress_group_dummy_html( $buddy_settings ) {

		if ( ! is_plugin_active( 'membership-for-woocommerce-pro/membership-for-woocommerce-pro.php' ) && $this->global_class->wps_mfsw_is_buddy_press_active() ) {
			$new_arr = array(
				array(
					'title'       => __( 'Enable the option to add members to a BuddyPress group', 'membership-for-woocommerce' ),
					'type'        => 'radio-switch',
					'description' => __( 'Turn on this setting to add users to a BuddyPress group automatically when they buy a membership.', 'membership-for-woocommerce' ),
					'id'          => 'wps_msfw_enable_to_add_dummy_members_in_buddy_group',
					'value'       => get_option( 'wps_msfw_enable_to_add_dummy_members_in_buddy_group' ),
					'class'       => 'mfw-radio-switch-class',
					'options'     => array(
						'yes' => __( 'YES', 'membership-for-woocommerce' ),
						'no'  => __( 'NO', 'membership-for-woocommerce' ),
					),
				),
				array(
					'title'       => __( 'Select the BuddyPress group to assign new members to.', 'membership-for-woocommerce' ),
					'type'        => 'select',
					'description' => __( 'Choose the BuddyPress group where new members will be automatically added after purchasing a membership.', 'membership-for-woocommerce' ),
					'id'          => 'wps_msfw_members_dummy_buddy_groups',
					'value'       => get_option( 'wps_msfw_members_dummy_buddy_groups' ),
					'options'     => '',
					'form-title'  => 'wps_mfw_add_border',
				),
			);
			$buddy_settings = array_merge( $buddy_settings, $new_arr );
		}
		return $buddy_settings;
	}

	/**
	 * This function is used to export membership report in csv format.
	 *
	 * @return void
	 */
	public function wps_mfw_export_membership_report_csv() {

		if ( empty( $_POST['wps_mfw_export_csv'] ) ) {
			return;
		}

		$wps_mfw_export_csv_nonce = ! empty( $_POST['wps_mfw_export_csv_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['wps_mfw_export_csv_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $wps_mfw_export_csv_nonce, 'wps_mfw_export_csv' ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$report = $this->global_class->wps_mfw_build_membership_report_data();

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=membership-report-' . gmdate( 'Y-m-d' ) . '.csv' );

		$out = fopen( 'php://output', 'w' );

		fputcsv( $out, array( 'Membership Report' ) );
		fputcsv( $out, array( 'Metric', 'Count' ) );
		fputcsv( $out, array( 'Membership Plans', $report['total_membership_plans'] ) );
		fputcsv( $out, array( 'Total Members', $report['total_members'] ) );
		fputcsv( $out, array( 'Active Members', $report['complete'] ) );
		fputcsv( $out, array( 'Pending Members', $report['pending'] ) );
		fputcsv( $out, array( 'Expired Members', $report['expired'] ) );

		fputcsv( $out, array() );

		fputcsv( $out, array( 'Last Activated Members' ) );
		fputcsv( $out, array( 'Period', 'Count' ) );
		foreach ( $report['activity'] as $period => $count ) {
			fputcsv( $out, array( ucwords( str_replace( '_', ' ', $period ) ), $count ) );
		}

		fclose( $out );
		exit;
	}
}
