<?php
/**
 * Early access notice on the product page.
 *
 * Override: yourtheme/membership-for-woocommerce/features/early-access/views/notice.php
 *
 * @package Membership_For_Woocommerce
 * @since   3.2.0
 *
 * @var string $text      Notice text.
 * @var bool   $allowed   Visitor may buy.
 * @var int    $launch    Launch timestamp (UTC).
 * @var bool   $countdown Show countdown.
 * @var string $join_url  Join URL.
 * @var string $join_text Join text.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="mfw-ea-notice woocommerce-info" style="margin:1em 0">
	<p style="margin:0"><?php echo esc_html( $text ); ?></p>
	<?php if ( $countdown ) : ?>
		<p class="mfw-ea-countdown" data-launch="<?php echo esc_attr( $launch ); ?>" aria-live="polite" style="margin:.5em 0 0;font-weight:600"></p>
	<?php endif; ?>
	<?php if ( ! $allowed ) : ?>
		<p style="margin:.75em 0 0"><a class="button wp-element-button" href="<?php echo esc_url( $join_url ); ?>"><?php echo esc_html( $join_text ); ?></a></p>
	<?php endif; ?>
</div>
