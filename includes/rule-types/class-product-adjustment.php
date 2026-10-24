<?php
/**
 * Product adjustment rule type.
 *
 * @package KayceDiscountRules
 */

namespace Kayce\DiscountRules\Rule_Types;

use Kayce\DiscountRules\Rule_Type;

defined( 'ABSPATH' ) || exit;

/**
 * A flat percentage, fixed amount, or fixed price on every matching item.
 *
 * Config: { type: percent|fixed|fixed_price, value: float }.
 */
class Product_Adjustment extends Rule_Type {

	/**
	 * {@inheritDoc}
	 */
	public function id() {
		return 'product';
	}

	/**
	 * {@inheritDoc}
	 */
	public function label() {
		return __( 'Product discount', 'kayce-discount-rules' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function description() {
		return __( 'A percentage or fixed discount on selected products or categories.', 'kayce-discount-rules' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function sanitize_config( array $config ) {
		return array(
			'type'  => self::sanitize_discount_type( isset( $config['type'] ) ? $config['type'] : '' ),
			'value' => isset( $config['value'] ) ? max( 0.0, (float) wc_format_decimal( $config['value'] ) ) : 0.0,
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function item_price( $price, array $rule, array $context ) {
		return $this->catalog_price( $price, $rule, $context['product'] );
	}

	/**
	 * {@inheritDoc}
	 */
	public function catalog_price( $price, array $rule, $product ) {
		$config = $rule['config'];
		return self::discount( $price, $config['type'], $config['value'] );
	}
}
