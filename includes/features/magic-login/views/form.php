<?php
/**
 * "Email me a login link" form.
 *
 * Override: yourtheme/membership-for-woocommerce/features/magic-login/views/form.php
 *
 * @package Membership_For_Woocommerce
 * @since   3.2.0
 *
 * @var string $state     sent|limited|invalid|captcha|error|''.
 * @var string $redirect  Redirect after login.
 * @var bool   $collapsed Start collapsed.
 * @var string $site_key  reCAPTCHA site key ('' = off).
 */

defined( 'ABSPATH' ) || exit;

$mfw_messages = array(
	'sent'    => array( 'message', __( 'If an account exists for that email, a login link is on its way. Check your inbox.', 'membership-for-woocommerce' ) ),
	'limited' => array( 'error', __( 'Too many requests. Please wait 15 minutes and try again.', 'membership-for-woocommerce' ) ),
	'invalid' => array( 'error', __( 'Please enter a valid email address.', 'membership-for-woocommerce' ) ),
	'captcha' => array( 'error', __( 'Please verify that you are not a robot.', 'membership-for-woocommerce' ) ),
	'error'   => array( 'error', __( 'Your session expired, please try again.', 'membership-for-woocommerce' ) ),
);
?>
<div class="mfw-magic-login" id="mfw-magic-login" style="margin-top:1.5em">
	<?php if ( isset( $mfw_messages[ $state ] ) ) : ?>
		<div class="woocommerce-<?php echo esc_attr( $mfw_messages[ $state ][0] ); ?>" role="alert"><?php echo esc_html( $mfw_messages[ $state ][1] ); ?></div>
	<?php endif; ?>
	<details <?php echo $collapsed ? '' : 'open'; ?>>
		<summary style="cursor:pointer"><?php esc_html_e( 'Email me a login link instead', 'membership-for-woocommerce' ); ?></summary>
		<form method="post" class="mfw-magic-login__form" style="margin-top:.75em">
			<?php wp_nonce_field( 'mfw_ml_request', 'mfw_ml_nonce' ); ?>
			<input type="hidden" name="mfw_ml_request" value="1" />
			<?php if ( $redirect ) : ?>
				<input type="hidden" name="redirect_to" value="<?php echo esc_url( $redirect ); ?>" />
			<?php endif; ?>
			<p>
				<label for="mfw_ml_email"><?php esc_html_e( 'Email address', 'membership-for-woocommerce' ); ?></label>
				<input type="email" class="input-text" name="mfw_ml_email" id="mfw_ml_email" autocomplete="email" required />
			</p>
			<?php if ( $site_key ) : ?>
				<div class="g-recaptcha" data-sitekey="<?php echo esc_attr( $site_key ); ?>"></div>
			<?php endif; ?>
			<p><button type="submit" class="button wp-element-button"><?php esc_html_e( 'Send login link', 'membership-for-woocommerce' ); ?></button></p>
		</form>
	</details>
</div>
