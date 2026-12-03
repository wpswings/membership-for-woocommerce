<?php
/**
 * Product edit — Member Early Access metabox.
 *
 * @package Membership_For_Woocommerce
 * @since   3.2.0
 *
 * @var bool     $enabled   Enabled.
 * @var string   $launch    Launch (site-local Y-m-d\TH:i).
 * @var string[] $selected  Eligible plan keys.
 * @var bool     $hide      Hide from non-members.
 * @var bool     $countdown Countdown.
 * @var int      $notified  Last notification time.
 * @var array    $plans     plan_key => name.
 */

defined( 'ABSPATH' ) || exit;

wp_nonce_field( 'mfw_ea_save', 'mfw_ea_nonce' );
?>
<p><label><input type="checkbox" name="mfw_ea_enabled" value="1" <?php checked( $enabled ); ?> /> <?php esc_html_e( 'Members can buy before launch', 'membership-for-woocommerce' ); ?></label></p>
<p>
	<label for="mfw_ea_launch"><strong><?php esc_html_e( 'Public launch', 'membership-for-woocommerce' ); ?></strong></label><br />
	<input type="datetime-local" id="mfw_ea_launch" name="mfw_ea_launch" value="<?php echo esc_attr( $launch ); ?>" style="width:100%" />
	<span class="description">
		<?php
		/* translators: %s: timezone */
		echo esc_html( sprintf( __( 'Timezone: %s', 'membership-for-woocommerce' ), wp_timezone_string() ) );
		?>
	</span>
</p>
<p>
	<label for="mfw_ea_plans"><strong><?php esc_html_e( 'Eligible plans / levels', 'membership-for-woocommerce' ); ?></strong></label>
	<select id="mfw_ea_plans" name="mfw_ea_plans[]" multiple style="width:100%;min-height:70px">
		<?php foreach ( $plans as $mfw_key => $mfw_name ) : ?>
			<option value="<?php echo esc_attr( $mfw_key ); ?>" <?php selected( in_array( $mfw_key, $selected, true ) ); ?>><?php echo esc_html( $mfw_name ); ?></option>
		<?php endforeach; ?>
	</select>
	<span class="description"><?php esc_html_e( 'None selected = any active member.', 'membership-for-woocommerce' ); ?></span>
</p>
<p><label><input type="checkbox" name="mfw_ea_hide" value="1" <?php checked( $hide ); ?> /> <?php esc_html_e( 'Hide from non-members until launch', 'membership-for-woocommerce' ); ?></label></p>
<p><label><input type="checkbox" name="mfw_ea_countdown" value="1" <?php checked( $countdown ); ?> /> <?php esc_html_e( 'Show countdown', 'membership-for-woocommerce' ); ?></label></p>
<p>
	<label><input type="checkbox" name="mfw_ea_notify" value="1" /> <?php esc_html_e( 'Email eligible members on save', 'membership-for-woocommerce' ); ?></label>
	<?php if ( $notified ) : ?>
		<br /><span class="description">
			<?php
			/* translators: %s: date */
			echo esc_html( sprintf( __( 'Last sent: %s', 'membership-for-woocommerce' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $notified ) ) );
			?>
		</span>
	<?php endif; ?>
</p>
