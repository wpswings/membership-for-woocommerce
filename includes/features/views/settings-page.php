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
?>
<div class="wrap mfw-feature-wrap">
	<h1><?php esc_html_e( 'Membership Features', 'membership-for-woocommerce' ); ?></h1>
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

	<div class="mfw-feature-layout">
		<ul class="mfw-feature-nav">
			<?php foreach ( $sections as $mfw_section_id => $mfw_section_item ) : ?>
				<li>
					<a href="<?php echo esc_url( Mfw_Feature_Core::page_url( $mfw_section_id ) ); ?>" class="<?php echo esc_attr( $mfw_section_id === $current ? 'is-active' : '' ); ?>">
						<?php echo esc_html( $mfw_section_item['title'] ); ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>

		<div class="mfw-feature-panel">
			<h2><?php echo esc_html( isset( $mfw_section['title'] ) ? $mfw_section['title'] : '' ); ?></h2>
			<?php if ( ! empty( $mfw_section['description'] ) ) : ?>
				<p class="description"><?php echo esc_html( $mfw_section['description'] ); ?></p>
			<?php endif; ?>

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
</div>
