<?php
/**
 * Pricing table markup (cards or comparison table).
 *
 * Override: yourtheme/membership-for-woocommerce/features/pricing-table/views/table.php
 *
 * @package Membership_For_Woocommerce
 * @since   3.2.0
 *
 * @var array[]  $plans         Plan display data.
 * @var string   $layout        cards|table.
 * @var string   $highlight     Highlighted plan key.
 * @var bool     $show_benefits Show auto benefits.
 * @var string   $cta_text      Button text.
 * @var string   $popular_text  Highlight label.
 * @var string   $current_text  Current plan label.
 * @var array[]  $features      Custom rows: label, plans[].
 * @var string[] $current       Plan keys the viewer currently holds.
 */

defined( 'ABSPATH' ) || exit;

$mfw_cta   = static function ( $plan ) use ( $current, $cta_text, $current_text ) {
	if ( in_array( $plan['key'], $current, true ) ) {
		return '<span class="mfw-pt-cta mfw-pt-cta--current" aria-disabled="true">' . esc_html( $current_text ) . '</span>';
	}
	return '<a class="mfw-pt-cta wp-element-button" href="' . esc_url( $plan['url'] ) . '">' . esc_html( $cta_text ) . '</a>';
};
$mfw_check = '<span class="mfw-pt-yes" aria-label="' . esc_attr__( 'Included', 'membership-for-woocommerce' ) . '">&#10003;</span>';
$mfw_cross = '<span class="mfw-pt-no" aria-label="' . esc_attr__( 'Not included', 'membership-for-woocommerce' ) . '">&#10007;</span>';
$mfw_kses  = array(
	'span' => array(
		'class'         => true,
		'aria-label'    => true,
		'aria-disabled' => true,
	),
	'a'    => array(
		'class' => true,
		'href'  => true,
	),
	'bdi'  => array(),
);
?>
<?php if ( 'table' === $layout ) : ?>
	<div class="mfw-pt mfw-pt--table">
		<div class="mfw-pt-scroll">
			<table>
				<thead>
					<tr>
						<td></td>
						<?php foreach ( $plans as $mfw_plan ) : ?>
							<th scope="col" class="<?php echo esc_attr( $mfw_plan['key'] === $highlight ? 'is-highlight' : '' ); ?>">
								<?php if ( $mfw_plan['key'] === $highlight ) : ?>
									<span class="mfw-pt-badge"><?php echo esc_html( $popular_text ); ?></span>
								<?php endif; ?>
								<span class="mfw-pt-name"><?php echo esc_html( $mfw_plan['name'] ); ?></span>
								<span class="mfw-pt-price"><?php echo wp_kses_post( $mfw_plan['price_html'] ); ?></span>
								<span class="mfw-pt-duration"><?php echo esc_html( $mfw_plan['duration'] ); ?></span>
							</th>
						<?php endforeach; ?>
					</tr>
				</thead>
				<tbody>
					<?php if ( array_filter( wp_list_pluck( $plans, 'trial' ) ) ) : ?>
						<tr>
							<th scope="row"><?php esc_html_e( 'Free trial', 'membership-for-woocommerce' ); ?></th>
							<?php foreach ( $plans as $mfw_plan ) : ?>
								<td><?php echo $mfw_plan['trial'] ? esc_html( $mfw_plan['trial'] ) : wp_kses( $mfw_cross, $mfw_kses ); ?></td>
							<?php endforeach; ?>
						</tr>
					<?php endif; ?>
					<?php if ( $show_benefits ) : ?>
						<tr>
							<th scope="row"><?php esc_html_e( 'Benefits', 'membership-for-woocommerce' ); ?></th>
							<?php foreach ( $plans as $mfw_plan ) : ?>
								<td>
									<?php if ( $mfw_plan['benefits'] ) : ?>
										<ul class="mfw-pt-benefits">
											<?php foreach ( $mfw_plan['benefits'] as $mfw_benefit ) : ?>
												<li><?php echo esc_html( $mfw_benefit ); ?></li>
											<?php endforeach; ?>
										</ul>
									<?php else : ?>
										&mdash;
									<?php endif; ?>
								</td>
							<?php endforeach; ?>
						</tr>
					<?php endif; ?>
					<?php foreach ( $features as $mfw_feature ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( $mfw_feature['label'] ); ?></th>
							<?php foreach ( $plans as $mfw_plan ) : ?>
								<td><?php echo wp_kses( in_array( $mfw_plan['key'], $mfw_feature['plans'], true ) ? $mfw_check : $mfw_cross, $mfw_kses ); ?></td>
							<?php endforeach; ?>
						</tr>
					<?php endforeach; ?>
					<tr>
						<td></td>
						<?php foreach ( $plans as $mfw_plan ) : ?>
							<td><?php echo wp_kses( $mfw_cta( $mfw_plan ), $mfw_kses ); ?></td>
						<?php endforeach; ?>
					</tr>
				</tbody>
			</table>
		</div>
	</div>
<?php else : ?>
	<div class="mfw-pt mfw-pt--cards" style="--mfw-pt-cols:<?php echo esc_attr( min( 4, count( $plans ) ) ); ?>">
		<?php foreach ( $plans as $mfw_plan ) : ?>
			<div class="mfw-pt-card <?php echo esc_attr( $mfw_plan['key'] === $highlight ? 'is-highlight' : '' ); ?>">
				<?php if ( $mfw_plan['key'] === $highlight ) : ?>
					<span class="mfw-pt-badge"><?php echo esc_html( $popular_text ); ?></span>
				<?php endif; ?>
				<h3 class="mfw-pt-name"><?php echo esc_html( $mfw_plan['name'] ); ?></h3>
				<div class="mfw-pt-price"><?php echo wp_kses_post( $mfw_plan['price_html'] ); ?></div>
				<div class="mfw-pt-duration"><?php echo esc_html( $mfw_plan['duration'] ); ?></div>
				<?php if ( $mfw_plan['trial'] ) : ?>
					<div class="mfw-pt-trial"><?php echo esc_html( $mfw_plan['trial'] ); ?></div>
				<?php endif; ?>
				<?php if ( $mfw_plan['description'] ) : ?>
					<p class="mfw-pt-desc"><?php echo esc_html( wp_trim_words( $mfw_plan['description'], 30 ) ); ?></p>
				<?php endif; ?>
				<ul class="mfw-pt-features">
					<?php if ( $show_benefits ) : ?>
						<?php foreach ( $mfw_plan['benefits'] as $mfw_benefit ) : ?>
							<li><?php echo wp_kses( $mfw_check, $mfw_kses ); ?> <?php echo esc_html( $mfw_benefit ); ?></li>
						<?php endforeach; ?>
					<?php endif; ?>
					<?php foreach ( $features as $mfw_feature ) : ?>
						<?php $mfw_has = in_array( $mfw_plan['key'], $mfw_feature['plans'], true ); ?>
						<li class="<?php echo esc_attr( $mfw_has ? '' : 'is-off' ); ?>"><?php echo wp_kses( $mfw_has ? $mfw_check : $mfw_cross, $mfw_kses ); ?> <?php echo esc_html( $mfw_feature['label'] ); ?></li>
					<?php endforeach; ?>
				</ul>
				<?php echo wp_kses( $mfw_cta( $mfw_plan ), $mfw_kses ); ?>
			</div>
		<?php endforeach; ?>
	</div>
<?php endif; ?>
