<?php
/**
 * Magic link confirmation page (token is consumed only when this form is posted).
 *
 * @package Membership_For_Woocommerce
 * @since   3.2.0
 *
 * @var string $token    Token.
 * @var int    $user_id  User id.
 * @var string $redirect Redirect.
 * @var string $name     Display name.
 */

defined( 'ABSPATH' ) || exit;
?>
<h1><?php echo esc_html( get_bloginfo( 'name' ) ); ?></h1>
<p>
	<?php
	/* translators: %s: display name */
	echo esc_html( sprintf( __( 'Hi %s, click the button to finish logging in.', 'membership-for-woocommerce' ), $name ) );
	?>
</p>
<form method="post" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<input type="hidden" name="mfw_magic_login" value="<?php echo esc_attr( $token ); ?>" />
	<input type="hidden" name="mfw_uid" value="<?php echo esc_attr( $user_id ); ?>" />
	<input type="hidden" name="mfw_ml_confirm" value="1" />
	<?php if ( $redirect ) : ?>
		<input type="hidden" name="redirect_to" value="<?php echo esc_url( $redirect ); ?>" />
	<?php endif; ?>
	<p><button type="submit" class="button button-primary button-large"><?php esc_html_e( 'Log in', 'membership-for-woocommerce' ); ?></button></p>
</form>
