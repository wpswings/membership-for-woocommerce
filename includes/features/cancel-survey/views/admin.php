<?php
/**
 * Admin — retention offers per reason + report.
 *
 * @package Membership_For_Woocommerce
 * @since   3.2.0
 *
 * @var array $reasons slug => label.
 * @var array $types   offer type => label.
 * @var array $stats   Report numbers.
 */

defined( 'ABSPATH' ) || exit;
?>
<hr />
<h2><?php esc_html_e( 'Retention offer per reason', 'membership-for-woocommerce' ); ?></h2>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<?php wp_nonce_field( 'mfw_cancel_save_offers' ); ?>
	<input type="hidden" name="action" value="mfw_cancel_save_offers" />
	<table class="widefat striped" style="max-width:760px">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Reason', 'membership-for-woocommerce' ); ?></th>
				<th><?php esc_html_e( 'Offer', 'membership-for-woocommerce' ); ?></th>
				<th><?php esc_html_e( 'Amount', 'membership-for-woocommerce' ); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php foreach ( $reasons as $mfw_slug => $mfw_label ) : ?>
			<?php $mfw_offer = Mfw_Feature_Cancel_Survey::offer_for( $mfw_slug ); ?>
			<tr>
				<td><?php echo esc_html( $mfw_label ); ?></td>
				<td>
					<select name="offers[<?php echo esc_attr( $mfw_slug ); ?>][type]">
						<?php foreach ( $types as $mfw_type => $mfw_type_label ) : ?>
							<option value="<?php echo esc_attr( $mfw_type ); ?>" <?php selected( $mfw_offer['type'], $mfw_type ); ?>><?php echo esc_html( $mfw_type_label ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
				<td><input type="number" min="0" step="0.01" class="small-text" name="offers[<?php echo esc_attr( $mfw_slug ); ?>][amount]" value="<?php echo esc_attr( $mfw_offer['amount'] ); ?>" /></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<p class="description"><?php esc_html_e( '"Pause instead" is only offered while the Pause feature is enabled and the membership can be paused.', 'membership-for-woocommerce' ); ?></p>
	<?php submit_button( __( 'Save offers', 'membership-for-woocommerce' ), 'secondary' ); ?>
</form>

<h2><?php esc_html_e( 'Report', 'membership-for-woocommerce' ); ?></h2>
<div class="mfw-feature-stats">
	<div class="mfw-feature-stat"><strong><?php echo esc_html( $stats['cancelled'] + $stats['saved'] ); ?></strong><?php esc_html_e( 'Survey responses', 'membership-for-woocommerce' ); ?></div>
	<div class="mfw-feature-stat"><strong><?php echo esc_html( $stats['saved'] ); ?></strong><?php esc_html_e( 'Members saved', 'membership-for-woocommerce' ); ?></div>
	<div class="mfw-feature-stat"><strong><?php echo esc_html( $stats['cancelled'] ); ?></strong><?php esc_html_e( 'Cancelled', 'membership-for-woocommerce' ); ?></div>
</div>
<table class="widefat striped" style="max-width:760px">
	<thead>
		<tr>
			<th><?php esc_html_e( 'Reason', 'membership-for-woocommerce' ); ?></th>
			<th><?php esc_html_e( 'Responses', 'membership-for-woocommerce' ); ?></th>
			<th><?php esc_html_e( 'Saved', 'membership-for-woocommerce' ); ?></th>
			<th><?php esc_html_e( 'Cancelled', 'membership-for-woocommerce' ); ?></th>
		</tr>
	</thead>
	<tbody>
	<?php if ( empty( $stats['by_reason'] ) ) : ?>
		<tr><td colspan="4"><?php esc_html_e( 'No responses yet.', 'membership-for-woocommerce' ); ?></td></tr>
	<?php endif; ?>
	<?php foreach ( $stats['by_reason'] as $mfw_row ) : ?>
		<tr>
			<td><?php echo esc_html( $mfw_row['label'] ); ?></td>
			<td><?php echo esc_html( $mfw_row['total'] ); ?></td>
			<td><?php echo esc_html( $mfw_row['saved'] ); ?></td>
			<td><?php echo esc_html( $mfw_row['cancelled'] ); ?></td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>
<p><a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=mfw_cancel_export' ), 'mfw_cancel_export' ) ); ?>"><?php esc_html_e( 'Export CSV', 'membership-for-woocommerce' ); ?></a></p>
