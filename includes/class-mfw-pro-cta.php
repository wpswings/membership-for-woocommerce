<?php
/**
 * "Go Pro" calls to action shown in the admin while Membership For WooCommerce Pro is not installed.
 *
 * Informational cards and links only: nothing here renders locked or disabled settings.
 *
 * @package    Membership_For_Woocommerce
 * @subpackage Membership_For_Woocommerce/includes
 * @since      3.2.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Mfw_Pro_Cta.
 */
class Mfw_Pro_Cta {

	/**
	 * Pro product page.
	 */
	const PRO_URL = 'https://wpswings.com/product/membership-for-woocommerce-pro/';

	/**
	 * Pro plugin basename.
	 */
	const PRO_PLUGIN = 'membership-for-woocommerce-pro/membership-for-woocommerce-pro.php';

	/**
	 * Section id of the "Pro Features" tab on the Membership Features page.
	 */
	const SECTION = 'pro-features';

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_filter( 'mfw_feature_settings_sections', array( __CLASS__, 'register_section' ), PHP_INT_MAX );
	}

	/**
	 * Whether the CTAs should be shown. Hidden as soon as Pro is installed, even when it is
	 * inactive or its license has expired: those users already have Pro.
	 *
	 * @return bool
	 */
	public static function should_show() {

		$show = ! function_exists( 'check_membership_pro_plugin_is_active' ) && ! file_exists( WP_PLUGIN_DIR . '/' . self::PRO_PLUGIN );

		/**
		 * Filter whether the Go Pro calls to action are shown in the admin.
		 *
		 * @since 3.2.0
		 * @param bool $show Whether to show them.
		 */
		return (bool) apply_filters( 'mfw_show_pro_cta', $show );
	}

	/**
	 * Pro product URL, tagged with the place the link is shown in.
	 *
	 * @param string $placement Placement slug, e.g. "sidebar".
	 * @return string
	 */
	public static function url( $placement ) {
		return add_query_arg(
			array(
				'utm_source'   => 'wpswings-membership-pro',
				'utm_medium'   => 'membership-org-backend',
				'utm_campaign' => 'go-pro-' . $placement,
			),
			self::PRO_URL
		);
	}

	/**
	 * Print a link to the Pro product page.
	 *
	 * @param string $placement Placement slug.
	 * @param string $label     Link text.
	 * @param string $css_class Extra CSS class.
	 */
	private static function render_link( $placement, $label, $css_class = '' ) {
		printf(
			'<a href="%1$s" class="%2$s" target="_blank" rel="noopener noreferrer">%3$s<span class="screen-reader-text"> %4$s</span></a>',
			esc_url( self::url( $placement ) ),
			esc_attr( trim( 'mfw-pro-cta__button ' . $css_class ) ),
			esc_html( $label ),
			esc_html__( '(opens in a new tab)', 'membership-for-woocommerce' )
		);
	}

	/**
	 * Button for the status strip at the top of every plugin screen.
	 */
	public static function render_strip_button() {
		if ( self::should_show() ) {
			self::render_link( 'status-strip', __( 'Upgrade to Pro', 'membership-for-woocommerce' ), 'mfw-pro-cta__button--strip' );
		}
	}

	/**
	 * Card for the shared help sidebar.
	 */
	public static function render_sidebar_card() {

		if ( ! self::should_show() ) {
			return;
		}

		$benefits = array(
			__( 'Gift and team memberships', 'membership-for-woocommerce' ),
			__( 'Fixed member prices per product', 'membership-for-woocommerce' ),
			__( 'Prorated upgrades and downgrades', 'membership-for-woocommerce' ),
			__( 'Abandoned checkout recovery', 'membership-for-woocommerce' ),
			__( 'Zapier, Make and n8n integration', 'membership-for-woocommerce' ),
		);
		?>
		<div class="mfw-redesign-main__sidebar-card mfw-pro-cta__card">
			<h3><?php esc_html_e( 'Do more with Pro', 'membership-for-woocommerce' ); ?></h3>
			<ul class="mfw-pro-cta__list">
				<?php foreach ( $benefits as $benefit ) : ?>
					<li><?php echo esc_html( $benefit ); ?></li>
				<?php endforeach; ?>
			</ul>
			<?php self::render_link( 'sidebar', __( 'Go Pro', 'membership-for-woocommerce' ) ); ?>
		</div>
		<?php
	}

	/**
	 * Free / Pro label for an Overview feature card.
	 *
	 * @param string $availability "free", "pro" or "both".
	 */
	public static function render_label( $availability ) {

		if ( ! self::should_show() ) {
			return;
		}

		$labels = array(
			'free' => __( 'Free', 'membership-for-woocommerce' ),
			'pro'  => __( 'Pro', 'membership-for-woocommerce' ),
			'both' => __( 'Free, more in Pro', 'membership-for-woocommerce' ),
		);
		printf( '<span class="mfw-pro-cta__label mfw-pro-cta__label--%1$s">%2$s</span>', esc_attr( $availability ), esc_html( $labels[ $availability ] ) );
	}

	/**
	 * Free vs Pro table for the Overview tab.
	 */
	public static function render_comparison() {

		if ( ! self::should_show() ) {
			return;
		}

		// Label => included in the free plugin. Everything is included in Pro.
		$rows = array(
			__( 'Membership plans with limited or lifetime access', 'membership-for-woocommerce' ) => true,
			__( 'Restrict products and product categories to members', 'membership-for-woocommerce' ) => true,
			__( 'Cart discount and free shipping per plan', 'membership-for-woocommerce' ) => true,
			__( 'Pause, cancellation survey and win-back emails', 'membership-for-woocommerce' ) => true,
			__( 'Restrict pages, posts and product tags by plan', 'membership-for-woocommerce' ) => false,
			__( 'Discounts on selected products, categories and tags', 'membership-for-woocommerce' ) => false,
			__( 'Include other plans in a plan', 'membership-for-woocommerce' ) => false,
			__( 'Import members from CSV', 'membership-for-woocommerce' ) => false,
			__( 'Gift and team memberships', 'membership-for-woocommerce' ) => false,
			__( 'Prorated upgrades and downgrades', 'membership-for-woocommerce' ) => false,
			__( 'Abandoned checkout and failed renewal recovery', 'membership-for-woocommerce' ) => false,
			__( 'Referral program and digital member card', 'membership-for-woocommerce' ) => false,
		);
		?>
		<div class="mfw-pro-cta__compare">
			<h3><?php esc_html_e( 'Compare Free and Pro', 'membership-for-woocommerce' ); ?></h3>
			<table>
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Feature', 'membership-for-woocommerce' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Free', 'membership-for-woocommerce' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Pro', 'membership-for-woocommerce' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $rows as $label => $in_free ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( $label ); ?></th>
							<td><?php self::render_mark( $in_free ); ?></td>
							<td><?php self::render_mark( true ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php self::render_link( 'overview', __( 'Upgrade to Pro', 'membership-for-woocommerce' ) ); ?>
		</div>
		<?php
	}

	/**
	 * Included / not included mark for the comparison table.
	 *
	 * @param bool $included Whether the feature is included.
	 */
	private static function render_mark( $included ) {
		printf(
			'<span class="dashicons dashicons-%1$s" aria-hidden="true"></span><span class="screen-reader-text">%2$s</span>',
			$included ? 'yes' : 'minus',
			$included ? esc_html__( 'Included', 'membership-for-woocommerce' ) : esc_html__( 'Not included', 'membership-for-woocommerce' )
		);
	}

	/**
	 * Add the "Pro Features" section to the Membership Features page.
	 *
	 * @param array $sections Sections keyed by id.
	 * @return array
	 */
	public static function register_section( $sections ) {
		if ( self::should_show() ) {
			$sections[ self::SECTION ] = array(
				'title'       => __( 'Pro Features', 'membership-for-woocommerce' ),
				'description' => __( 'Extra membership features that come with Membership For WooCommerce Pro.', 'membership-for-woocommerce' ),
				'render'      => array( __CLASS__, 'render_features' ),
			);
		}
		return $sections;
	}

	/**
	 * Pro feature cards for the "Pro Features" tab.
	 */
	public static function render_features() {

		$features = array(
			array( 'heart', __( 'Gift Memberships', 'membership-for-woocommerce' ), __( 'Customers buy a plan or level as a gift. The recipient gets a redeem code by email, now or on a chosen date.', 'membership-for-woocommerce' ) ),
			array( 'groups', __( 'Team Memberships', 'membership-for-woocommerce' ), __( 'Sell a plan or level with seats. The buyer invites and manages team members from My Account.', 'membership-for-woocommerce' ) ),
			array( 'tag', __( 'Member Prices', 'membership-for-woocommerce' ), __( 'Set a fixed member price for each product and variation, per plan or level.', 'membership-for-woocommerce' ) ),
			array( 'sort', __( 'Upgrade / Downgrade', 'membership-for-woocommerce' ), __( 'Members change plan from My Account and pay the new price minus the unused value of the current one.', 'membership-for-woocommerce' ) ),
			array( 'cart', __( 'Abandoned Checkouts', 'membership-for-woocommerce' ), __( 'Email visitors who started buying a membership but did not finish.', 'membership-for-woocommerce' ) ),
			array( 'update', __( 'Failed Renewals', 'membership-for-woocommerce' ), __( 'Recover failed renewal payments with a grace period, retries and reminder messages. For memberships sold with Subscriptions for WooCommerce.', 'membership-for-woocommerce' ) ),
			array( 'megaphone', __( 'Referral Program', 'membership-for-woocommerce' ), __( 'Members share a link or code. Friends get a discount and the member earns a reward.', 'membership-for-woocommerce' ) ),
			array( 'id-alt', __( 'Member Card & Check-in', 'membership-for-woocommerce' ), __( 'Give members a digital card with a QR code that staff can scan at the door.', 'membership-for-woocommerce' ) ),
			array( 'lock', __( 'Login Limit', 'membership-for-woocommerce' ), __( 'Prevent account sharing by limiting how many devices can be logged in at once.', 'membership-for-woocommerce' ) ),
			array( 'star-filled', __( 'Points Multiplier', 'membership-for-woocommerce' ), __( 'Members earn extra purchase points per plan or level. Needs Points and Rewards for WooCommerce.', 'membership-for-woocommerce' ) ),
			array( 'randomize', __( 'Zapier / Make / n8n', 'membership-for-woocommerce' ), __( 'Send membership events to your automation tools and manage members from them.', 'membership-for-woocommerce' ) ),
			array( 'migrate', __( 'Migration Importer', 'membership-for-woocommerce' ), __( 'Move plans, members and content restrictions from MemberPress, Paid Memberships Pro or WooCommerce Memberships.', 'membership-for-woocommerce' ) ),
		);
		?>
		<div class="mfw-pro-cta__features">
			<div class="mfw-pro-cta__grid">
				<?php foreach ( $features as $feature ) : ?>
					<article class="mfw-pro-cta__feature">
						<span class="dashicons dashicons-<?php echo esc_attr( $feature[0] ); ?>" aria-hidden="true"></span>
						<h3><?php echo esc_html( $feature[1] ); ?></h3>
						<p><?php echo esc_html( $feature[2] ); ?></p>
					</article>
				<?php endforeach; ?>
			</div>
			<?php self::render_link( 'features-tab', __( 'Get all Pro features', 'membership-for-woocommerce' ) ); ?>
		</div>
		<?php
	}
}
