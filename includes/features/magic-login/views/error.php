<?php
/**
 * Magic link error page.
 *
 * @package Membership_For_Woocommerce
 * @since   3.2.0
 *
 * @var string $message Message.
 */

defined( 'ABSPATH' ) || exit;

$mfw_login_page = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url();
?>
<h1><?php esc_html_e( 'Login link not valid', 'membership-for-woocommerce' ); ?></h1>
<p><?php echo esc_html( $message ); ?></p>
<p><a class="button" href="<?php echo esc_url( $mfw_login_page ); ?>"><?php esc_html_e( 'Request a new link', 'membership-for-woocommerce' ); ?></a></p>
