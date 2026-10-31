<?php
/**
 * Base class for rule types.
 *
 * @package KayceDiscountRules
 */

namespace Kayce\DiscountRules;

defined( 'ABSPATH' ) || exit;

/**
 * A rule type decides what a rule does to the items it matches. Which items
 * match is decided by the rule's filter and conditions, not by the type.
 *
 * Line-level types (percentage off, bulk tiers) return a unit price from
 * item_price(). Cart-level types (buy X get Y, free gift, cart discount)
 * do their work in apply_to_cart(), which runs after all line prices are set.
 */
abstract class Rule_Type {

	/**
	 * Unique ID, stored on each rule.
	 *
	 * @return string
	 */
	abstract public function id();

	/**
	 * Human label.
	 *
	 * @return string
	 */
	abstract public function label();

	/**
	 * One-line description for the type picker.
	 *
	 * @return string
	 */
	public function description() {
		return '';
	}

	/**
	 * Sanitize this type's `config` block.
	 *
	 * @param array $config Unsanitized.
	 * @return array
	 */
	public function sanitize_config( array $config ) {
		return Rules_Repository::sanitize_deep( $config );
	}

	/**
	 * How to count quantity for this rule: per `product` (variations of one
	 * product combined), per `variation`, or across every item the `rule`
	 * matches.
	 *
	 * @param array $rule Rule.
	 * @return string
	 */
	public function count_mode( array $rule ) {
		return 'product';
	}

	/**
	 * Discounted unit price for a cart line, or null to leave it alone.
	 *
	 * @param float $price   Unit price before any rule.
	 * @param array $rule    Rule.
	 * @param array $context { quantity: int, product: \WC_Product, cart_item: array }.
	 * @return float|null
	 */
	public function item_price( $price, array $rule, array $context ) {
		return null;
	}

	/**
	 * Unit price shown in the catalog (quantity 1), or null.
	 *
	 * @param float       $price   Unit price.
	 * @param array       $rule    Rule.
	 * @param \WC_Product $product Product.
	 * @return float|null
	 */
	public function catalog_price( $price, array $rule, $product ) {
		return null;
	}

	/**
	 * Cart-level step. Runs after line prices are set.
	 *
	 * @param array    $rule          Rule.
	 * @param \WC_Cart $cart          Cart.
	 * @param string[] $matching_keys Cart item keys the rule matches.
	 */
	public function apply_to_cart( array $rule, $cart, array $matching_keys ) {}

	/**
	 * Message telling the shopper how to qualify for a cart-level discount.
	 *
	 * @param array    $rule Rule.
	 * @param \WC_Cart $cart Cart.
	 * @return string Empty when there is nothing to say.
	 */
	public function cart_offer( array $rule, $cart ) {
		return '';
	}

	/**
	 * Quantity tiers for the pricing table: list of { min, max, type, value }.
	 *
	 * @param array $rule Rule.
	 * @return array[]
	 */
	public function tiers( array $rule ) {
		return array();
	}

	/**
	 * Data the admin app needs about this type.
	 *
	 * @return array
	 */
	public function to_js() {
		return array(
			'id'          => $this->id(),
			'label'       => $this->label(),
			'description' => $this->description(),
		);
	}

	/**
	 * Apply a discount to a price.
	 *
	 * @param float  $price Price.
	 * @param string $type  percent | fixed | fixed_price.
	 * @param float  $value Amount.
	 * @return float|null Null when the discount does nothing.
	 */
	public static function discount( $price, $type, $value ) {
		$price = (float) $price;
		$value = (float) $value;
		if ( $value <= 0 && 'fixed_price' !== $type ) {
			return null;
		}

		switch ( $type ) {
			case 'percent':
				$new = $price * ( 1 - min( $value, 100 ) / 100 );
				break;
			case 'fixed':
				$new = $price - $value;
				break;
			case 'fixed_price':
				$new = $value;
				break;
			default:
				return null;
		}

		$new = max( 0.0, $new );
		return $new < $price ? $new : null;
	}

	/**
	 * Sanitize a discount type.
	 *
	 * @param mixed $type Raw.
	 * @return string
	 */
	public static function sanitize_discount_type( $type ) {
		return in_array( $type, array( 'percent', 'fixed', 'fixed_price' ), true ) ? $type : 'percent';
	}
}
