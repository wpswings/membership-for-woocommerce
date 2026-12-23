<?php
/**
 * Membership Features settings page.
 *
 * @package Membership_For_Woocommerce
 * @since   3.2.0
 *
 * @var array  $sections Registered sections.
 * @var string $current  Current section id.
 */

defined( 'ABSPATH' ) || exit;

$mfw_section = isset( $sections[ $current ] ) ? $sections[ $current ] : array();
// Same chrome as the Membership For WooCommerce settings: status strip, tabs (6 + "More"), hero, help sidebar.
$mfw_pro_tab      = isset( $sections[ Mfw_Pro_Cta::SECTION ] ) ? $sections[ Mfw_Pro_Cta::SECTION ] : array();
$mfw_tabs         = array_diff_key( $sections, array( Mfw_Pro_Cta::SECTION => true ) );
$mfw_visible_tabs = array_slice( $mfw_tabs, 0, 6, true );
$mfw_more_tabs    = array_slice( $mfw_tabs, 6, null, true );
$mfw_more_active  = isset( $mfw_more_tabs[ $current ] );
$mfw_sidebar      = MEMBERSHIP_FOR_WOOCOMMERCE_DIR_PATH . 'admin/partials/membership-for-woocommerce-admin-sidebar.php';
$mfw_pro_active   = function_exists( 'check_membership_pro_plugin_is_active' ) && check_membership_pro_plugin_is_active();
?>
<div class="wrap mfw-feature-wrap mfw-redesign-shell">
	<h1 class="screen-reader-text"><?php esc_html_e( 'Membership Features', 'membership-for-woocommerce' ); ?></h1>
	<div class="mfw-redesign-shell__status-strip">
		<span class="mfw-redesign-shell__status-badge"><?php echo $mfw_pro_active ? esc_html__( 'PRO ACTIVE', 'membership-for-woocommerce' ) : esc_html__( 'LITE ACTIVE', 'membership-for-woocommerce' ); ?></span>
		<span class="mfw-redesign-shell__status-text"><?php echo $mfw_pro_active ? esc_html__( 'Membership For WooCommerce Pro', 'membership-for-woocommerce' ) : esc_html__( 'Membership For WooCommerce', 'membership-for-woocommerce' ); ?> &middot; <?php esc_html_e( 'Membership Features', 'membership-for-woocommerce' ); ?></span>
		<span class="mfw-redesign-shell__status-version"><?php echo esc_html( 'v' . MEMBERSHIP_FOR_WOOCOMMERCE_VERSION ); ?></span>
		<?php Mfw_Pro_Cta::render_strip_button(); ?>
	</div>
	<p class="mfw-feature-mode">
		<?php
		printf(
			/* translators: %s: active membership mode */
			esc_html__( 'Active membership mode: %s. Plan/level lists below follow the active mode.', 'membership-for-woocommerce' ),
			'<strong>' . esc_html( Mfw_Feature_Helper::is_role_mode() ? __( 'Role-based', 'membership-for-woocommerce' ) : __( 'Purchase-based', 'membership-for-woocommerce' ) ) . '</strong>'
		);
		?>
	</p>

	<?php if ( isset( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'membership-for-woocommerce' ); ?></p></div>
	<?php endif; ?>

	<main class="wps-main wps-bg-white wps-r-8 mfw-redesign-main mfw-feature-layout">
		<div class="mfw-redesign-main__tabs-wrap">
			<nav class="wps-navbar mfw-redesign-main__navbar mfw-feature-nav" aria-label="<?php esc_attr_e( 'Membership features', 'membership-for-woocommerce' ); ?>">
				<ul class="wps-navbar__items">
					<?php foreach ( $mfw_visible_tabs as $mfw_section_id => $mfw_section_item ) : ?>
						<li><a href="<?php echo esc_url( Mfw_Feature_Core::page_url( $mfw_section_id ) ); ?>" class="<?php echo esc_attr( 'wps-link' . ( $mfw_section_id === $current ? ' active is-active' : '' ) ); ?>"><?php echo esc_html( $mfw_section_item['title'] ); ?></a></li>
					<?php endforeach; ?>
					<?php if ( $mfw_more_tabs ) : ?>
						<li class="mfw-redesign-main__more <?php echo esc_attr( $mfw_more_active ? 'active' : '' ); ?>">
							<button type="button" class="wps-link mfw-redesign-main__more-toggle <?php echo esc_attr( $mfw_more_active ? 'active' : '' ); ?>" aria-expanded="false"><?php esc_html_e( 'More', 'membership-for-woocommerce' ); ?></button>
							<ul class="mfw-redesign-main__more-menu">
								<?php foreach ( $mfw_more_tabs as $mfw_section_id => $mfw_section_item ) : ?>
									<li><a href="<?php echo esc_url( Mfw_Feature_Core::page_url( $mfw_section_id ) ); ?>" class="<?php echo esc_attr( 'wps-link' . ( $mfw_section_id === $current ? ' active is-active' : '' ) ); ?>"><?php echo esc_html( $mfw_section_item['title'] ); ?></a></li>
								<?php endforeach; ?>
							</ul>
						</li>
					<?php endif; ?>
					<?php if ( $mfw_pro_tab ) : // Always visible, never inside "More". ?>
						<li><a href="<?php echo esc_url( Mfw_Feature_Core::page_url( Mfw_Pro_Cta::SECTION ) ); ?>" class="<?php echo esc_attr( 'wps-link' . ( Mfw_Pro_Cta::SECTION === $current ? ' active is-active' : '' ) ); ?>"><?php echo esc_html( $mfw_pro_tab['title'] ); ?></a></li>
					<?php endif; ?>
				</ul>
			</nav>
		</div>

		<section class="wps-section mfw-redesign-main__section">
		<div class="mfw-redesign-main__content-wrap">
		<div class="mfw-redesign-main__content-col">
		<div class="mfw-redesign-main__hero">
			<div class="mfw-redesign-main__hero-copy">
				<p class="mfw-redesign-main__hero-eyebrow"><?php esc_html_e( 'Features', 'membership-for-woocommerce' ); ?></p>
				<h2 class="mfw-redesign-main__hero-title"><?php echo esc_html( isset( $mfw_section['title'] ) ? $mfw_section['title'] : '' ); ?></h2>
				<?php if ( ! empty( $mfw_section['description'] ) ) : ?>
					<p class="mfw-redesign-main__hero-description"><?php echo esc_html( $mfw_section['description'] ); ?></p>
				<?php endif; ?>
			</div>
		</div>

		<div class="mfw-feature-panel mfw-redesign-main__tab-content">

			<?php if ( ! empty( $mfw_section['fields'] ) && ( ! isset( $mfw_section['form'] ) || false !== $mfw_section['form'] ) ) : ?>
				<form method="post" action="">
					<?php wp_nonce_field( 'mfw_feature_save_' . $current, 'mfw_feature_nonce' ); ?>
					<input type="hidden" name="mfw_feature_section" value="<?php echo esc_attr( $current ); ?>" />
					<table class="form-table mfw-feature-table" role="presentation">
						<?php
						foreach ( $mfw_section['fields'] as $mfw_field ) :
							if ( 'heading' === $mfw_field['type'] ) :
								?>
								<tr><th colspan="2"><h3 class="mfw-feature-heading"><?php echo esc_html( $mfw_field['label'] ); ?></h3></th></tr>
								<?php
								continue;
							endif;

							$mfw_default = isset( $mfw_field['default'] ) ? $mfw_field['default'] : '';
							$mfw_value   = get_option( $mfw_field['id'], $mfw_default );
							?>
							<tr>
								<th scope="row"><label><?php echo esc_html( $mfw_field['label'] ); ?></label></th>
								<td>
									<?php if ( 'per_plan' === $mfw_field['type'] ) : ?>
										<?php $mfw_plans = Mfw_Feature_Helper::get_plan_options(); ?>
										<?php if ( empty( $mfw_plans ) ) : ?>
											<em><?php esc_html_e( 'No plans/levels found for the active mode.', 'membership-for-woocommerce' ); ?></em>
										<?php else : ?>
											<table class="widefat striped mfw-feature-per-plan">
												<thead><tr>
													<th><?php esc_html_e( 'Plan / Level', 'membership-for-woocommerce' ); ?></th>
													<?php foreach ( $mfw_field['subfields'] as $mfw_sub ) : ?>
														<th><?php echo esc_html( $mfw_sub['label'] ); ?></th>
													<?php endforeach; ?>
												</tr></thead>
												<tbody>
												<?php foreach ( $mfw_plans as $mfw_plan_key => $mfw_plan_name ) : ?>
													<tr>
														<td><strong><?php echo esc_html( $mfw_plan_name ); ?></strong></td>
														<?php foreach ( $mfw_field['subfields'] as $mfw_sub ) : ?>
															<td>
																<?php
																$mfw_sub_value = isset( $mfw_value[ $mfw_plan_key ][ $mfw_sub['id'] ] ) ? $mfw_value[ $mfw_plan_key ][ $mfw_sub['id'] ] : ( isset( $mfw_sub['default'] ) ? $mfw_sub['default'] : '' );
																Mfw_Feature_Core::render_control( $mfw_sub, $mfw_sub_value, $mfw_field['id'] . '[' . $mfw_plan_key . '][' . $mfw_sub['id'] . ']' );
																?>
															</td>
														<?php endforeach; ?>
													</tr>
												<?php endforeach; ?>
												</tbody>
											</table>
										<?php endif; ?>
									<?php elseif ( 'html' === $mfw_field['type'] ) : ?>
										<?php echo wp_kses_post( isset( $mfw_field['html'] ) ? $mfw_field['html'] : '' ); ?>
									<?php else : ?>
										<?php Mfw_Feature_Core::render_control( $mfw_field, $mfw_value, $mfw_field['id'] ); ?>
									<?php endif; ?>

									<?php if ( ! empty( $mfw_field['desc'] ) ) : ?>
										<p class="description"><?php echo wp_kses_post( $mfw_field['desc'] ); ?></p>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</table>
					<?php submit_button( __( 'Save settings', 'membership-for-woocommerce' ) ); ?>
				</form>
			<?php endif; ?>

			<?php
			if ( ! empty( $mfw_section['render'] ) && is_callable( $mfw_section['render'] ) ) {
				call_user_func( $mfw_section['render'] );
			}
			?>
		</div>
		</div>
		<?php
		if ( $mfw_sidebar && file_exists( $mfw_sidebar ) ) {
			require $mfw_sidebar;
		}
		?>
		</div>
		</section>
	</main>
</div>
<?php
if ( class_exists( 'Membership_For_Woocommerce_Talk_To_Expert_Form' ) ) {
	Membership_For_Woocommerce_Talk_To_Expert_Form::wps_mfw_render_modal();
}
?>
