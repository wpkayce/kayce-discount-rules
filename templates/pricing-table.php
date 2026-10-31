<?php
/**
 * Quantity pricing table.
 *
 * Override by copying to yourtheme/woocommerce/kayce-discount-rules/pricing-table.php.
 *
 * @package KayceDiscountRules
 * @version 1.1.0
 *
 * @var WC_Product $product    Product.
 * @var array[]    $tables     List of { rule, rows: [ { min, max, quantity, discount, price } ] }.
 * @var string     $title      Heading.
 * @var bool       $show_price Whether rows carry a unit price.
 * @var bool       $show_offer Whether to show "Add 2 more to get 15% off" under each table.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="kayce-dr-tables" data-product="<?php echo esc_attr( $product->get_id() ); ?>">
	<?php if ( '' !== $title ) : ?>
		<p class="kayce-dr-tables__title"><?php echo esc_html( $title ); ?></p>
	<?php endif; ?>

	<?php foreach ( $tables as $kayce_dr_table ) : ?>
		<table class="kayce-dr-table">
			<?php if ( '' !== $kayce_dr_table['rule']['label'] ) : ?>
				<caption><?php echo esc_html( $kayce_dr_table['rule']['label'] ); ?></caption>
			<?php endif; ?>
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Quantity', 'kayce-discount-rules' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Discount', 'kayce-discount-rules' ); ?></th>
					<?php if ( $show_price ) : ?>
						<th scope="col"><?php esc_html_e( 'Price each', 'kayce-discount-rules' ); ?></th>
					<?php endif; ?>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $kayce_dr_table['rows'] as $kayce_dr_row ) : ?>
					<tr data-min="<?php echo esc_attr( $kayce_dr_row['min'] ); ?>" data-max="<?php echo esc_attr( $kayce_dr_row['max'] ); ?>" data-discount="<?php echo esc_attr( $kayce_dr_row['discount'] ); ?>">
						<td><?php echo esc_html( $kayce_dr_row['quantity'] ); ?></td>
						<td><?php echo esc_html( $kayce_dr_row['discount'] ); ?></td>
						<?php if ( $show_price ) : ?>
							<td><?php echo wp_kses_post( $kayce_dr_row['price'] ); ?></td>
						<?php endif; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php if ( ! empty( $show_offer ) ) : ?>
			<?php /* translators: {quantity} and {discount} are placeholders; keep them as they are. */ ?>
			<p class="kayce-dr-offer" hidden data-template="<?php esc_attr_e( 'Add {quantity} more to get {discount}', 'kayce-discount-rules' ); ?>"></p>
		<?php endif; ?>
	<?php endforeach; ?>
</div>
