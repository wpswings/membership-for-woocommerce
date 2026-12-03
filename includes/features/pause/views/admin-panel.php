<?php
/**
 * Admin — pause a member + paused memberships list.
 *
 * @package Membership_For_Woocommerce
 * @since   3.2.0
 *
 * @var array $plans plan_key => name.
 */

defined( 'ABSPATH' ) || exit;

$mfw_msg = isset( $_GET['mfw_pause_msg'] ) ? sanitize_text_field( wp_unslash( $_GET['mfw_pause_msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
?>
<hr />
<h2><?php esc_html_e( 'Pause / resume a member', 'membership-for-woocommerce' ); ?></h2>
<?php if ( $mfw_msg ) : ?>
	<div class="notice notice-info inline"><p><?php echo esc_html( $mfw_msg ); ?></p></div>
<?php endif; ?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<?php wp_nonce_field( 'mfw_pause_admin_form' ); ?>
	<input type="hidden" name="action" value="mfw_pause_admin" />
	<input type="email" name="email" required placeholder="<?php esc_attr_e( 'Member email', 'membership-for-woocommerce' ); ?>" class="regular-text" />
	<select name="plan_key">
		<?php foreach ( $plans as $mfw_key => $mfw_name ) : ?>
			<option value="<?php echo esc_attr( $mfw_key ); ?>"><?php echo esc_html( $mfw_name ); ?></option>
		<?php endforeach; ?>
	</select>
	<select name="do">
		<option value="pause"><?php esc_html_e( 'Pause', 'membership-for-woocommerce' ); ?></option>
		<option value="resume"><?php esc_html_e( 'Resume', 'membership-for-woocommerce' ); ?></option>
	</select>
	<input type="number" name="days" min="1" max="365" value="7" class="small-text" aria-label="<?php esc_attr_e( 'Days', 'membership-for-woocommerce' ); ?>" />
	<?php submit_button( __( 'Apply', 'membership-for-woocommerce' ), 'secondary', 'submit', false ); ?>
</form>

<h2><?php esc_html_e( 'Currently paused', 'membership-for-woocommerce' ); ?></h2>
<?php $mfw_rows = Mfw_Feature_Pause::get_paused_list(); ?>
<table class="widefat striped">
	<thead>
		<tr>
			<th><?php esc_html_e( 'Member', 'membership-for-woocommerce' ); ?></th>
			<th><?php esc_html_e( 'Plan / Level', 'membership-for-woocommerce' ); ?></th>
			<th><?php esc_html_e( 'Paused on', 'membership-for-woocommerce' ); ?></th>
			<th><?php esc_html_e( 'Resumes on', 'membership-for-woocommerce' ); ?></th>
			<th></th>
		</tr>
	</thead>
	<tbody>
	<?php if ( ! $mfw_rows ) : ?>
		<tr><td colspan="5"><?php esc_html_e( 'No paused memberships.', 'membership-for-woocommerce' ); ?></td></tr>
	<?php endif; ?>
	<?php foreach ( $mfw_rows as $mfw_row ) : ?>
		<?php $mfw_user = get_userdata( $mfw_row['user_id'] ); ?>
		<tr>
			<td><?php echo esc_html( $mfw_user ? $mfw_user->user_email : '#' . $mfw_row['user_id'] ); ?></td>
			<td><?php echo esc_html( $mfw_row['plan_name'] ); ?></td>
			<td><?php echo esc_html( ! empty( $mfw_row['state']['start'] ) ? date_i18n( get_option( 'date_format' ), (int) $mfw_row['state']['start'] ) : '—' ); ?></td>
			<td><?php echo esc_html( ! empty( $mfw_row['state']['end'] ) ? date_i18n( get_option( 'date_format' ), (int) $mfw_row['state']['end'] ) : '—' ); ?></td>
			<td><a class="button button-small" href="<?php echo esc_url( Mfw_Feature_Pause::admin_action_url( 'resume', $mfw_row['user_id'], $mfw_row['ref'] ) ); ?>"><?php esc_html_e( 'Resume now', 'membership-for-woocommerce' ); ?></a></td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>
