<?php
/**
 * Admin — bulk extend tool.
 *
 * @package Membership_For_Woocommerce
 * @since   3.2.0
 *
 * @var array          $request  Request (unslashed GET).
 * @var array          $criteria Parsed criteria.
 * @var array|WP_Error $op       Parsed operation (preview only).
 * @var bool           $preview  Preview requested.
 * @var string[]       $targets  Resolved targets.
 * @var array[]        $samples  Sample rows.
 * @var array          $plans    plan_key => name.
 * @var array          $statuses Status options.
 * @var array          $batches  Batches.
 */

defined( 'ABSPATH' ) || exit;

$mfw_msg     = isset( $request['mfw_bulk_msg'] ) ? sanitize_text_field( $request['mfw_bulk_msg'] ) : '';
$mfw_op_type = isset( $request['op_type'] ) && 'set' === $request['op_type'] ? 'set' : 'add';
?>
<hr />
<h2><?php esc_html_e( 'Extend expiry', 'membership-for-woocommerce' ); ?></h2>
<?php if ( $mfw_msg ) : ?>
	<div class="notice notice-info inline"><p><?php echo esc_html( $mfw_msg ); ?></p></div>
<?php endif; ?>
<?php if ( $criteria['member_ids'] ) : ?>
	<div class="notice notice-warning inline"><p>
		<?php
		/* translators: %d: number of members */
		echo esc_html( sprintf( _n( 'Limited to %d member selected on the Members list.', 'Limited to %d members selected on the Members list.', count( $criteria['member_ids'] ), 'membership-for-woocommerce' ), count( $criteria['member_ids'] ) ) );
		?>
	</p></div>
<?php endif; ?>

<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="mfw-bulk-form">
	<input type="hidden" name="page" value="<?php echo esc_attr( Mfw_Feature_Core::PAGE_SLUG ); ?>" />
	<input type="hidden" name="section" value="bulk_extend" />
	<input type="hidden" name="mfw_preview" value="1" />
	<input type="hidden" name="member_ids" value="<?php echo esc_attr( implode( ',', $criteria['member_ids'] ) ); ?>" />
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><?php esc_html_e( 'Plans / levels', 'membership-for-woocommerce' ); ?></th>
			<td>
				<select name="plans[]" multiple class="mfw-feature-multiselect">
					<?php foreach ( $plans as $mfw_key => $mfw_name ) : ?>
						<option value="<?php echo esc_attr( $mfw_key ); ?>" <?php selected( in_array( $mfw_key, $criteria['plans'], true ) ); ?>><?php echo esc_html( $mfw_name ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="description"><?php esc_html_e( 'None selected = all plans/levels.', 'membership-for-woocommerce' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Status', 'membership-for-woocommerce' ); ?></th>
			<td>
				<select name="status">
					<?php foreach ( $statuses as $mfw_key => $mfw_label ) : ?>
						<option value="<?php echo esc_attr( $mfw_key ); ?>" <?php selected( $criteria['status'], $mfw_key ); ?>><?php echo esc_html( $mfw_label ); ?></option>
					<?php endforeach; ?>
				</select>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Expiring within', 'membership-for-woocommerce' ); ?></th>
			<td><input type="number" name="within" min="0" class="small-text" value="<?php echo esc_attr( $criteria['within'] ); ?>" /> <?php esc_html_e( 'days (0 = any expiry)', 'membership-for-woocommerce' ); ?></td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Change', 'membership-for-woocommerce' ); ?></th>
			<td>
				<label><input type="radio" name="op_type" value="add" <?php checked( 'add', $mfw_op_type ); ?> /> <?php esc_html_e( 'Add', 'membership-for-woocommerce' ); ?></label>
				<input type="number" name="op_amount" class="small-text" value="<?php echo esc_attr( isset( $request['op_amount'] ) ? (int) $request['op_amount'] : 7 ); ?>" />
				<select name="op_unit">
					<option value="days" <?php selected( isset( $request['op_unit'] ) ? $request['op_unit'] : 'days', 'days' ); ?>><?php esc_html_e( 'days', 'membership-for-woocommerce' ); ?></option>
					<option value="months" <?php selected( isset( $request['op_unit'] ) ? $request['op_unit'] : '', 'months' ); ?>><?php esc_html_e( 'months', 'membership-for-woocommerce' ); ?></option>
				</select>
				<p class="description"><?php esc_html_e( 'Use a negative number to shorten.', 'membership-for-woocommerce' ); ?></p>
				<label><input type="radio" name="op_type" value="set" <?php checked( 'set', $mfw_op_type ); ?> /> <?php esc_html_e( 'Set fixed date', 'membership-for-woocommerce' ); ?></label>
				<input type="date" name="op_date" value="<?php echo esc_attr( isset( $request['op_date'] ) ? $request['op_date'] : '' ); ?>" />
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Notify members', 'membership-for-woocommerce' ); ?></th>
			<td><label><input type="checkbox" name="notify" value="1" <?php checked( ! empty( $request['notify'] ) ); ?> /> <?php esc_html_e( 'Email affected members (template above)', 'membership-for-woocommerce' ); ?></label></td>
		</tr>
	</table>
	<?php submit_button( __( 'Preview', 'membership-for-woocommerce' ), 'secondary', '', false ); ?>
</form>

<?php if ( $preview ) : ?>
	<?php if ( is_wp_error( $op ) ) : ?>
		<div class="notice notice-error inline"><p><?php echo esc_html( $op->get_error_message() ); ?></p></div>
	<?php else : ?>
		<h3>
			<?php
			/* translators: %d: number of memberships */
			echo esc_html( sprintf( _n( '%d membership will be changed', '%d memberships will be changed', count( $targets ), 'membership-for-woocommerce' ), count( $targets ) ) );
			?>
		</h3>
		<?php if ( $samples ) : ?>
			<table class="widefat striped" style="max-width:760px">
				<thead><tr>
					<th><?php esc_html_e( 'Member', 'membership-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Plan / Level', 'membership-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Current expiry', 'membership-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'New expiry', 'membership-for-woocommerce' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $samples as $mfw_sample ) : ?>
					<tr>
						<td><?php echo esc_html( $mfw_sample['user'] ? $mfw_sample['user']->user_email : '' ); ?></td>
						<td><?php echo esc_html( $mfw_sample['plan'] ); ?></td>
						<td><?php echo esc_html( $mfw_sample['old'] ); ?></td>
						<td><strong><?php echo esc_html( $mfw_sample['new'] ); ?></strong></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php if ( count( $targets ) > count( $samples ) ) : ?>
				<p class="description"><?php esc_html_e( 'Showing the first 10.', 'membership-for-woocommerce' ); ?></p>
			<?php endif; ?>
		<?php endif; ?>

		<?php if ( $targets ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'mfw_bulk_extend_apply' ); ?>
				<input type="hidden" name="action" value="mfw_bulk_extend_apply" />
				<?php foreach ( $criteria['plans'] as $mfw_key ) : ?>
					<input type="hidden" name="plans[]" value="<?php echo esc_attr( $mfw_key ); ?>" />
				<?php endforeach; ?>
				<?php foreach ( array( 'status', 'within', 'op_type', 'op_amount', 'op_unit', 'op_date', 'notify', 'member_ids' ) as $mfw_field ) : ?>
					<input type="hidden" name="<?php echo esc_attr( $mfw_field ); ?>" value="<?php echo esc_attr( 'member_ids' === $mfw_field ? implode( ',', $criteria['member_ids'] ) : ( isset( $request[ $mfw_field ] ) ? $request[ $mfw_field ] : '' ) ); ?>" />
				<?php endforeach; ?>
				<?php
				/* translators: %d: number of memberships */
				submit_button( sprintf( _n( 'Apply to %d membership', 'Apply to %d memberships', count( $targets ), 'membership-for-woocommerce' ), count( $targets ) ), 'primary', 'submit', false, array( 'data-mfw-confirm' => __( 'Change expiry dates now?', 'membership-for-woocommerce' ) ) );
				?>
			</form>
		<?php endif; ?>
	<?php endif; ?>
<?php endif; ?>

<h2><?php esc_html_e( 'Recent batches', 'membership-for-woocommerce' ); ?></h2>
<table class="widefat striped">
	<thead><tr>
		<th><?php esc_html_e( 'Batch', 'membership-for-woocommerce' ); ?></th>
		<th><?php esc_html_e( 'Date', 'membership-for-woocommerce' ); ?></th>
		<th><?php esc_html_e( 'Change', 'membership-for-woocommerce' ); ?></th>
		<th><?php esc_html_e( 'Progress', 'membership-for-woocommerce' ); ?></th>
		<th><?php esc_html_e( 'Status', 'membership-for-woocommerce' ); ?></th>
		<th></th>
	</tr></thead>
	<tbody>
	<?php if ( ! $batches ) : ?>
		<tr><td colspan="6"><?php esc_html_e( 'No batches yet.', 'membership-for-woocommerce' ); ?></td></tr>
	<?php endif; ?>
	<?php foreach ( $batches as $mfw_batch ) : ?>
		<tr>
			<td><code><?php echo esc_html( $mfw_batch['id'] ); ?></code></td>
			<td><?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $mfw_batch['created'] + (int) ( get_option( 'gmt_offset' ) * HOUR_IN_SECONDS ) ) ); ?></td>
			<td>
				<?php
				echo esc_html(
					'set' === $mfw_batch['op']['type']
						/* translators: %s: date */
						? sprintf( __( 'Set to %s', 'membership-for-woocommerce' ), $mfw_batch['op']['date'] )
						: sprintf( '%+d %s', $mfw_batch['op']['amount'], $mfw_batch['op']['unit'] )
				);
				?>
			</td>
			<td>
				<?php
				/* translators: 1: processed, 2: total, 3: changed, 4: skipped */
				echo esc_html( sprintf( __( '%1$d / %2$d (changed %3$d, skipped %4$d)', 'membership-for-woocommerce' ), $mfw_batch['done'], $mfw_batch['total'], $mfw_batch['changed'], $mfw_batch['skipped'] ) );
				?>
			</td>
			<td><?php echo esc_html( ucfirst( $mfw_batch['status'] ) . ( isset( $mfw_batch['restored'] ) ? ' (' . (int) $mfw_batch['restored'] . ' ' . __( 'restored', 'membership-for-woocommerce' ) . ')' : '' ) ); ?></td>
			<td>
				<?php if ( 'done' === $mfw_batch['status'] && $mfw_batch['changed'] > 0 ) : ?>
					<a class="button button-small" data-mfw-confirm="<?php esc_attr_e( 'Restore the previous expiry dates for this batch?', 'membership-for-woocommerce' ); ?>" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=mfw_bulk_extend_undo&batch=' . $mfw_batch['id'] ), 'mfw_bulk_extend_undo_' . $mfw_batch['id'] ) ); ?>"><?php esc_html_e( 'Undo', 'membership-for-woocommerce' ); ?></a>
				<?php endif; ?>
			</td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>
