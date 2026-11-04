<?php
/**
 * Quantity pricing tiers as cards.
 *
 * Override by copying to yourtheme/woocommerce/kayce-discount-rules/pricing-cards.php.
 *
 * @package KayceDiscountRules
 * @version 1.2.0
 *
 * @var WC_Product $product    Product.
 * @var array[]    $tables     List of { rule, rows: [ { min, max, quantity, discount, price } ] }.
 * @var string     $title      Heading.
 * @var bool       $show_price Whether rows carry a unit price.
 * @var bool       $show_offer Whether to show "Add 2 more to get 15% off" under each set of cards.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="kayce-dr-tables kayce-dr-tables--cards" data-product="<?php echo esc_attr( $product->get_id() ); ?>">
	<?php if ( '' !== $title ) : ?>
		<p class="kayce-dr-tables__title"><?php echo esc_html( $title ); ?></p>
	<?php endif; ?>

	<?php foreach ( $tables as $kayce_dr_table ) : ?>
		<?php if ( '' !== $kayce_dr_table['rule']['label'] ) : ?>
			<p class="kayce-dr-cards__label"><?php echo esc_html( $kayce_dr_table['rule']['label'] ); ?></p>
		<?php endif; ?>
		<ul class="kayce-dr-cards" role="list">
			<?php foreach ( $kayce_dr_table['rows'] as $kayce_dr_row ) : ?>
				<li class="kayce-dr-card" data-min="<?php echo esc_attr( $kayce_dr_row['min'] ); ?>" data-max="<?php echo esc_attr( $kayce_dr_row['max'] ); ?>" data-discount="<?php echo esc_attr( $kayce_dr_row['discount'] ); ?>">
					<span class="kayce-dr-card__qty">
						<?php
						/* translators: %s: quantity range, e.g. 5–9 or 10+ */
						echo esc_html( sprintf( __( 'Buy %s', 'kayce-discount-rules' ), $kayce_dr_row['quantity'] ) );
						?>
					</span>
					<strong class="kayce-dr-card__discount"><?php echo esc_html( $kayce_dr_row['discount'] ); ?></strong>
					<?php if ( $show_price ) : ?>
						<span class="kayce-dr-card__price">
							<?php
							/* translators: %s: price for one item */
							echo wp_kses_post( sprintf( __( '%s each', 'kayce-discount-rules' ), $kayce_dr_row['price'] ) );
							?>
						</span>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php if ( ! empty( $show_offer ) ) : ?>
			<p class="kayce-dr-offer" hidden data-template="<?php /* translators: Keep {quantity} and {discount} as they are; the page fills them in. */ esc_attr_e( 'Add {quantity} more to get {discount}', 'kayce-discount-rules' ); ?>"></p>
		<?php endif; ?>
	<?php endforeach; ?>
</div>
