<?php
/**
 * Cancellation survey modal.
 *
 * Override: yourtheme/membership-for-woocommerce/features/cancel-survey/views/modal.php
 *
 * @package Membership_For_Woocommerce
 * @since   3.2.0
 *
 * @var array $reasons slug => label.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="mfw-cs-overlay" id="mfw-cancel-survey" hidden>
	<div class="mfw-cs-modal" role="dialog" aria-modal="true" aria-labelledby="mfw-cs-title">
		<button type="button" class="mfw-cs-close" aria-label="<?php esc_attr_e( 'Close', 'membership-for-woocommerce' ); ?>">&times;</button>

		<div class="mfw-cs-step" data-step="survey">
			<h3 id="mfw-cs-title"><?php esc_html_e( 'Sorry to see you go', 'membership-for-woocommerce' ); ?></h3>
			<p><?php esc_html_e( 'Could you tell us why you are cancelling?', 'membership-for-woocommerce' ); ?></p>
			<form class="mfw-cs-form">
				<fieldset>
					<legend class="screen-reader-text"><?php esc_html_e( 'Cancellation reason', 'membership-for-woocommerce' ); ?></legend>
					<?php foreach ( $reasons as $mfw_slug => $mfw_label ) : ?>
						<label class="mfw-cs-reason">
							<input type="radio" name="mfw_cs_reason" value="<?php echo esc_attr( $mfw_slug ); ?>" />
							<span><?php echo esc_html( $mfw_label ); ?></span>
						</label>
					<?php endforeach; ?>
				</fieldset>
				<textarea name="mfw_cs_other" rows="3" maxlength="1000" class="mfw-cs-other" hidden placeholder="<?php esc_attr_e( 'Tell us more (optional)', 'membership-for-woocommerce' ); ?>"></textarea>
				<p class="mfw-cs-error" role="alert"></p>
				<div class="mfw-cs-actions">
					<button type="submit" class="button alt"><?php esc_html_e( 'Continue', 'membership-for-woocommerce' ); ?></button>
					<button type="button" class="button mfw-cs-skip"><?php esc_html_e( 'Skip and cancel', 'membership-for-woocommerce' ); ?></button>
				</div>
			</form>
		</div>

		<div class="mfw-cs-step" data-step="offer" hidden>
			<h3 class="mfw-cs-offer-title"></h3>
			<p class="mfw-cs-offer-text"></p>
			<div class="mfw-cs-actions">
				<button type="button" class="button alt mfw-cs-accept"></button>
				<button type="button" class="button mfw-cs-decline"></button>
			</div>
		</div>

		<div class="mfw-cs-step" data-step="done" hidden>
			<p class="mfw-cs-done-text"></p>
			<div class="mfw-cs-actions">
				<button type="button" class="button alt mfw-cs-finish"><?php esc_html_e( 'OK', 'membership-for-woocommerce' ); ?></button>
			</div>
		</div>
	</div>
</div>
