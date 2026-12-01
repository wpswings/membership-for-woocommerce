<?php
/**
 * My Account — pause / resume panel.
 *
 * Override: yourtheme/membership-for-woocommerce/features/pause/views/myaccount.php
 *
 * @package Membership_For_Woocommerce
 * @since   3.2.0
 *
 * @var array[] $rows         Rows: record, state, error.
 * @var int[]   $durations    Allowed durations.
 * @var bool    $allow_custom Custom duration allowed.
 * @var int     $max_days     Max days.
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="mfw-pause-panel" id="mfw-pause">
	<h3><?php esc_html_e( 'Pause membership', 'membership-for-woocommerce' ); ?></h3>
	<p><?php esc_html_e( 'Need a break? Pause your membership instead of cancelling — your expiry date moves back by the paused days.', 'membership-for-woocommerce' ); ?></p>
	<table class="shop_table shop_table_responsive mfw-pause-table">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Plan', 'membership-for-woocommerce' ); ?></th>
				<th><?php esc_html_e( 'Status', 'membership-for-woocommerce' ); ?></th>
				<th><?php esc_html_e( 'Expiry', 'membership-for-woocommerce' ); ?></th>
				<th><?php esc_html_e( 'Action', 'membership-for-woocommerce' ); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php foreach ( $rows as $mfw_row ) : ?>
			<?php $mfw_record = $mfw_row['record']; ?>
			<tr>
				<td data-title="<?php esc_attr_e( 'Plan', 'membership-for-woocommerce' ); ?>"><?php echo esc_html( $mfw_record['plan_name'] ); ?></td>
				<td data-title="<?php esc_attr_e( 'Status', 'membership-for-woocommerce' ); ?>">
					<?php
					if ( 'paused' === $mfw_record['status'] && ! empty( $mfw_row['state']['end'] ) ) {
						/* translators: %s: resume date */
						echo esc_html( sprintf( __( 'Paused until %s', 'membership-for-woocommerce' ), date_i18n( get_option( 'date_format' ), (int) $mfw_row['state']['end'] ) ) );
					} else {
						esc_html_e( 'Active', 'membership-for-woocommerce' );
					}
					?>
				</td>
				<td data-title="<?php esc_attr_e( 'Expiry', 'membership-for-woocommerce' ); ?>"><?php echo esc_html( Mfw_Feature_Helper::format_expiry( $mfw_record ) ); ?></td>
				<td data-title="<?php esc_attr_e( 'Action', 'membership-for-woocommerce' ); ?>">
					<form method="post" class="mfw-pause-form">
						<?php wp_nonce_field( 'mfw_pause_member', 'mfw_pause_nonce' ); ?>
						<input type="hidden" name="mfw_pause_ref" value="<?php echo esc_attr( $mfw_record['ref'] ); ?>" />
						<?php if ( 'paused' === $mfw_record['status'] ) : ?>
							<input type="hidden" name="mfw_pause_do" value="resume" />
							<button type="submit" class="button"><?php esc_html_e( 'Resume now', 'membership-for-woocommerce' ); ?></button>
						<?php elseif ( $mfw_row['error'] ) : ?>
							<small><?php echo esc_html( $mfw_row['error'] ); ?></small>
						<?php else : ?>
							<input type="hidden" name="mfw_pause_do" value="pause" />
							<label class="screen-reader-text" for="mfw-pause-days-<?php echo esc_attr( $mfw_record['ref'] ); ?>"><?php esc_html_e( 'Pause duration', 'membership-for-woocommerce' ); ?></label>
							<select name="mfw_pause_days" id="mfw-pause-days-<?php echo esc_attr( $mfw_record['ref'] ); ?>" onchange="this.form.querySelector('.mfw-pause-custom').style.display = ( 'custom' === this.value ? 'inline-block' : 'none' );">
								<?php foreach ( $durations as $mfw_days ) : ?>
									<?php /* translators: %d: days */ ?>
									<option value="<?php echo esc_attr( $mfw_days ); ?>"><?php echo esc_html( sprintf( _n( '%d day', '%d days', $mfw_days, 'membership-for-woocommerce' ), $mfw_days ) ); ?></option>
								<?php endforeach; ?>
								<?php if ( $allow_custom ) : ?>
									<option value="custom"><?php esc_html_e( 'Custom…', 'membership-for-woocommerce' ); ?></option>
								<?php endif; ?>
							</select>
							<?php if ( $allow_custom ) : ?>
								<input type="number" class="mfw-pause-custom" name="mfw_pause_custom_days" min="1" max="<?php echo esc_attr( $max_days ); ?>" style="display:none;width:80px" placeholder="<?php esc_attr_e( 'Days', 'membership-for-woocommerce' ); ?>" />
							<?php endif; ?>
							<button type="submit" class="button"><?php esc_html_e( 'Pause membership', 'membership-for-woocommerce' ); ?></button>
						<?php endif; ?>
					</form>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</section>
