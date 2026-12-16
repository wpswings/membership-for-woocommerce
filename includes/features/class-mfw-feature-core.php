<?php
/**
 * Feature core: boots the December 2026 feature modules, owns the shared
 * "Membership Features" settings page and the feature log table.
 *
 * Every feature lives in includes/features/<slug>/bootstrap.php and registers
 * its settings section through the `mfw_feature_settings_sections` filter.
 *
 * @package    Membership_For_Woocommerce
 * @subpackage Membership_For_Woocommerce/includes/features
 * @since      3.2.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Feature core.
 */
class Mfw_Feature_Core {

	/**
	 * Admin page slug.
	 */
	const PAGE_SLUG = 'mfw-membership-features';

	/**
	 * DB schema version for the feature log table.
	 */
	const DB_VERSION = '1.0.0';

	/**
	 * Option storing the installed DB schema version.
	 */
	const DB_VERSION_OPTION = 'mfw_feature_core_db_version';

	/**
	 * Booted flag.
	 *
	 * @var bool
	 */
	private static $booted = false;

	/**
	 * Boot the core and every feature module.
	 */
	public static function init() {

		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		require_once __DIR__ . '/class-mfw-feature-helper.php';

		$bootstraps = glob( __DIR__ . '/*/bootstrap.php' );
		if ( is_array( $bootstraps ) ) {
			sort( $bootstraps );
			foreach ( $bootstraps as $bootstrap ) {
				require_once $bootstrap;
			}
		}

		add_action( 'init', array( __CLASS__, 'maybe_install' ), 5 );
		add_action( 'admin_menu', array( __CLASS__, 'register_page' ), 99 );
		add_action( 'admin_init', array( __CLASS__, 'maybe_save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );

		/**
		 * Fires once every feature module has been loaded.
		 *
		 * @since 3.2.0
		 */
		do_action( 'mfw_features_loaded' );
	}

	/**
	 * Feature log table name.
	 *
	 * @return string
	 */
	public static function log_table() {
		global $wpdb;
		return $wpdb->prefix . 'mfw_feature_log';
	}

	/**
	 * Create / upgrade the feature log table.
	 */
	public static function maybe_install() {

		if ( get_option( self::DB_VERSION_OPTION ) === self::DB_VERSION ) {
			return;
		}

		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::log_table();
		$collate = $wpdb->get_charset_collate();
		$sql     = "CREATE TABLE {$table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			feature VARCHAR(40) NOT NULL,
			action VARCHAR(40) NOT NULL,
			ref VARCHAR(40) NOT NULL DEFAULT '',
			batch_id VARCHAR(40) NOT NULL DEFAULT '',
			details LONGTEXT NULL,
			actor_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY user_id (user_id),
			KEY feature_action (feature, action),
			KEY batch_id (batch_id)
		) {$collate};";

		dbDelta( $sql );
		update_option( self::DB_VERSION_OPTION, self::DB_VERSION, false );
	}

	/**
	 * Registered settings sections.
	 *
	 * @return array
	 */
	public static function get_sections() {

		/**
		 * Settings sections for the Membership Features page.
		 *
		 * Each section: title, description, fields[], render (optional callable printed
		 * below the form, e.g. reports) and form (bool, default true).
		 *
		 * @since 3.2.0
		 * @param array $sections Sections keyed by id.
		 */
		$sections = apply_filters( 'mfw_feature_settings_sections', array() );
		return is_array( $sections ) ? $sections : array();
	}

	/**
	 * Register the admin page under the WP Swings menu (visible in both modes).
	 */
	public static function register_page() {

		if ( empty( self::get_sections() ) ) {
			return;
		}

		add_submenu_page(
			'wps-plugins',
			__( 'Membership Features', 'membership-for-woocommerce' ),
			__( 'Membership Features', 'membership-for-woocommerce' ),
			'manage_woocommerce',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Admin page URL.
	 *
	 * @param string $section Section id.
	 * @param array  $args    Extra query args.
	 * @return string
	 */
	public static function page_url( $section = '', $args = array() ) {
		$args = array_merge( array( 'page' => self::PAGE_SLUG ), $section ? array( 'section' => $section ) : array(), $args );
		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	/**
	 * Currently selected section id.
	 *
	 * @return string
	 */
	public static function current_section() {
		$sections = self::get_sections();
		$current  = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $sections[ $current ] ) ) {
			$keys    = array_keys( $sections );
			$current = $keys ? $keys[0] : '';
		}
		return $current;
	}

	/**
	 * Enqueue the settings page assets.
	 *
	 * @param string $hook Admin hook suffix.
	 */
	public static function admin_assets( $hook ) {

		if ( false === strpos( (string) $hook, self::PAGE_SLUG ) ) {
			return;
		}

		$url = plugin_dir_url( __FILE__ ) . 'assets/';
		$org = MEMBERSHIP_FOR_WOOCOMMERCE_DIR_URL . 'admin/css/';
		// Same dashboard chrome as the Membership For WooCommerce settings (status strip, tabs, hero, help sidebar).
		wp_enqueue_style( 'wps-admin-shared-css', $org . 'wps-admin.min.css', array(), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION );
		wp_enqueue_style( 'membership-for-woocommerce-admin-redesign', $org . 'membership-for-woocommerce-redesign.css', array( 'wps-admin-shared-css' ), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION );
		wp_enqueue_style( 'membership-for-woocommerce-talk-to-expert', $org . 'membership-for-woocommerce-talk-to-expert.css', array( 'membership-for-woocommerce-admin-redesign' ), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION );
		if ( class_exists( 'Membership_For_Woocommerce_Talk_To_Expert_Form' ) ) {
			wp_enqueue_script( 'membership-for-woocommerce-talk-to-expert', MEMBERSHIP_FOR_WOOCOMMERCE_DIR_URL . 'admin/js/membership-for-woocommerce-talk-to-expert.js', array( 'jquery' ), MEMBERSHIP_FOR_WOOCOMMERCE_VERSION, false );
			wp_localize_script(
				'membership-for-woocommerce-talk-to-expert',
				'mfw_admin_param',
				array(
					'ajaxurl'           => admin_url( 'admin-ajax.php' ),
					'mfw_expert_action' => Membership_For_Woocommerce_Talk_To_Expert_Form::AJAX_ACTION,
					'mfw_expert_nonce'  => wp_create_nonce( Membership_For_Woocommerce_Talk_To_Expert_Form::NONCE_ACTION ),
				)
			);
		}
		wp_enqueue_style( 'mfw-feature-admin', $url . 'feature-admin.css', array( 'membership-for-woocommerce-admin-redesign' ), self::DB_VERSION );
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'mfw-feature-admin', $url . 'feature-admin.js', array( 'jquery', 'wp-color-picker' ), self::DB_VERSION, true );
	}

	/**
	 * Render the settings page.
	 */
	public static function render_page() {

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$sections = self::get_sections();
		$current  = self::current_section();
		include __DIR__ . '/views/settings-page.php';
	}

	/**
	 * Save a section's fields.
	 */
	public static function maybe_save() {

		if ( empty( $_POST['mfw_feature_section'] ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$section_id = sanitize_key( wp_unslash( $_POST['mfw_feature_section'] ) );
		check_admin_referer( 'mfw_feature_save_' . $section_id, 'mfw_feature_nonce' );

		$sections = self::get_sections();
		if ( empty( $sections[ $section_id ]['fields'] ) ) {
			return;
		}

		foreach ( $sections[ $section_id ]['fields'] as $field ) {
			if ( empty( $field['id'] ) || in_array( $field['type'], array( 'heading', 'html' ), true ) ) {
				continue;
			}
			$raw = isset( $_POST[ $field['id'] ] ) ? wp_unslash( $_POST[ $field['id'] ] ) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per field type below.
			update_option( $field['id'], self::sanitize_field( $field, $raw ) );
		}

		/**
		 * Fires after a feature settings section is saved.
		 *
		 * @since 3.2.0
		 * @param string $section_id Section id.
		 */
		do_action( 'mfw_feature_settings_saved', $section_id );

		wp_safe_redirect( self::page_url( $section_id, array( 'updated' => 1 ) ) );
		exit;
	}

	/**
	 * Sanitize a single field value.
	 *
	 * @param array $field Field definition.
	 * @param mixed $raw   Raw (unslashed) value.
	 * @return mixed
	 */
	public static function sanitize_field( $field, $raw ) {

		switch ( $field['type'] ) {
			case 'checkbox':
				return 'yes' === $raw ? 'yes' : 'no';

			case 'number':
				$value = is_numeric( $raw ) ? $raw + 0 : ( isset( $field['default'] ) ? $field['default'] : 0 );
				if ( isset( $field['min'] ) ) {
					$value = max( $field['min'], $value );
				}
				if ( isset( $field['max'] ) ) {
					$value = min( $field['max'], $value );
				}
				return $value;

			case 'textarea':
				return sanitize_textarea_field( (string) $raw );

			case 'editor':
				return wp_kses_post( (string) $raw );

			case 'color':
				$color = sanitize_hex_color( (string) $raw );
				return $color ? $color : ( isset( $field['default'] ) ? $field['default'] : '' );

			case 'url':
				return esc_url_raw( (string) $raw );

			case 'select':
				$options = isset( $field['options'] ) ? (array) $field['options'] : array();
				return isset( $options[ (string) $raw ] ) ? (string) $raw : ( isset( $field['default'] ) ? $field['default'] : '' );

			case 'multiselect':
				$options = isset( $field['options'] ) ? (array) $field['options'] : array();
				$values  = array_map( 'sanitize_text_field', (array) $raw );
				return array_values( array_intersect( $values, array_map( 'strval', array_keys( $options ) ) ) );

			case 'lines':
				$lines = preg_split( '/\r\n|\r|\n/', (string) $raw );
				return array_values( array_filter( array_map( 'sanitize_text_field', $lines ), 'strlen' ) );

			case 'per_plan':
				// Keep rows of plans that are not listed right now (e.g. the other membership mode's
				// plans/levels), so switching modes and saving does not wipe their settings.
				$out = empty( $field['id'] ) ? array() : get_option( $field['id'], array() );
				$out = is_array( $out ) ? $out : array();
				foreach ( Mfw_Feature_Helper::get_plan_options() as $plan_key => $plan_name ) {
					$row = isset( $raw[ $plan_key ] ) && is_array( $raw[ $plan_key ] ) ? $raw[ $plan_key ] : array();
					foreach ( $field['subfields'] as $sub ) {
						$out[ $plan_key ][ $sub['id'] ] = self::sanitize_field( $sub, isset( $row[ $sub['id'] ] ) ? $row[ $sub['id'] ] : null );
					}
				}
				return $out;

			default:
				return sanitize_text_field( (string) $raw );
		}
	}

	/**
	 * Render a single field control.
	 *
	 * @param array  $field Field definition.
	 * @param mixed  $value Current value.
	 * @param string $name  Input name.
	 */
	public static function render_control( $field, $value, $name ) {

		$id   = sanitize_html_class( str_replace( array( '[', ']' ), '_', $name ) );
		$type = $field['type'];

		switch ( $type ) {
			case 'checkbox':
				printf(
					'<label class="mfw-feature-switch"><input type="checkbox" id="%1$s" name="%2$s" value="yes" %3$s /><span></span></label>',
					esc_attr( $id ),
					esc_attr( $name ),
					checked( 'yes', $value, false )
				);
				break;

			case 'number':
				printf(
					'<input type="number" id="%1$s" name="%2$s" value="%3$s" min="%4$s" max="%5$s" step="%6$s" class="small-text" />',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $value ),
					esc_attr( isset( $field['min'] ) ? $field['min'] : '' ),
					esc_attr( isset( $field['max'] ) ? $field['max'] : '' ),
					esc_attr( isset( $field['step'] ) ? $field['step'] : '1' )
				);
				break;

			case 'textarea':
			case 'lines':
				$text = 'lines' === $type && is_array( $value ) ? implode( "\n", $value ) : (string) $value;
				printf( '<textarea id="%1$s" name="%2$s" rows="%3$d" class="large-text">%4$s</textarea>', esc_attr( $id ), esc_attr( $name ), absint( isset( $field['rows'] ) ? $field['rows'] : 4 ), esc_textarea( $text ) );
				break;

			case 'editor':
				printf( '<textarea id="%1$s" name="%2$s" rows="%3$d" class="large-text code">%4$s</textarea>', esc_attr( $id ), esc_attr( $name ), absint( isset( $field['rows'] ) ? $field['rows'] : 8 ), esc_textarea( (string) $value ) );
				break;

			case 'color':
				printf( '<input type="text" id="%1$s" name="%2$s" value="%3$s" class="mfw-feature-color" />', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ) );
				break;

			case 'select':
				printf( '<select id="%1$s" name="%2$s">', esc_attr( $id ), esc_attr( $name ) );
				foreach ( (array) $field['options'] as $opt_value => $opt_label ) {
					printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $opt_value ), selected( (string) $value, (string) $opt_value, false ), esc_html( $opt_label ) );
				}
				echo '</select>';
				break;

			case 'multiselect':
				$value = (array) $value;
				printf( '<select id="%1$s" name="%2$s[]" multiple="multiple" class="mfw-feature-multiselect">', esc_attr( $id ), esc_attr( $name ) );
				foreach ( (array) $field['options'] as $opt_value => $opt_label ) {
					printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $opt_value ), selected( in_array( (string) $opt_value, array_map( 'strval', $value ), true ), true, false ), esc_html( $opt_label ) );
				}
				echo '</select>';
				break;

			default:
				printf(
					'<input type="%1$s" id="%2$s" name="%3$s" value="%4$s" class="regular-text" placeholder="%5$s" />',
					esc_attr( in_array( $type, array( 'url', 'email', 'date', 'datetime-local', 'password' ), true ) ? $type : 'text' ),
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $value ),
					esc_attr( isset( $field['placeholder'] ) ? $field['placeholder'] : '' )
				);
		}
	}
}
