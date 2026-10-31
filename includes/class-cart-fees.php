<?php
/**
 * Cart discount fees.
 *
 * @package KayceDiscountRules
 */

namespace Kayce\DiscountRules;

defined( 'ABSPATH' ) || exit;

/**
 * Turns the cart discounts recorded during a calculation into negative fee
 * lines. Taxable fees let WooCommerce split the discount across the cart's
 * tax rates, so tax totals stay right. Fees show in the classic cart and
 * the Cart and Checkout blocks alike.
 */
class Cart_Fees {

	const ID_PREFIX = 'kayce-dr-';

	/**
	 * Cart discounts: list of { rule, amount (ex. tax), display }.
	 *
	 * @var array[]
	 */
	public $fees = array();

	/**
	 * Hooks.
	 */
	public function register() {
		// Just before the engine (priority 1000) starts a calculation.
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'reset' ), 999 );
		add_action( 'woocommerce_cart_calculate_fees', array( $this, 'add_fees' ) );
		add_filter( 'kayce_dr_cart_savings', array( $this, 'savings' ) );
		add_action( 'woocommerce_checkout_create_order_fee_item', array( $this, 'save_fee_meta' ), 10, 3 );
	}

	/**
	 * Start a new calculation.
	 */
	public function reset() {
		$this->fees = array();
	}

	/**
	 * Add one negative fee per cart discount rule.
	 *
	 * @param \WC_Cart $cart Cart.
	 */
	public function add_fees( $cart ) {
		foreach ( $this->fees as $fee ) {
			$rule = $fee['rule'];
			$name = ! empty( $rule['config']['label'] ) ? $rule['config']['label'] : __( 'Discount', 'kayce-discount-rules' );
			$cart->fees_api()->add_fee(
				array(
					'id'        => self::ID_PREFIX . $rule['id'],
					'name'      => $name,
					'amount'    => -1 * round( $fee['amount'], wc_get_rounding_precision() ),
					'taxable'   => wc_tax_enabled(),
					'tax_class' => '',
				)
			);
		}
	}

	/**
	 * Include cart discounts in the "You save" figure.
	 *
	 * @param float $saved Savings so far.
	 * @return float
	 */
	public function savings( $saved ) {
		foreach ( $this->fees as $fee ) {
			$saved += $fee['display'];
		}
		return $saved;
	}

	/**
	 * Record the rule on the order's fee line, in the same meta the usage
	 * stats read from discounted product lines.
	 *
	 * @param \WC_Order_Item_Fee $item     Order item.
	 * @param string             $fee_key  Fee key.
	 * @param object             $fee      Fee.
	 */
	public function save_fee_meta( $item, $fee_key, $fee ) {
		if ( empty( $fee->id ) || 0 !== strpos( (string) $fee->id, self::ID_PREFIX ) ) {
			return;
		}
		$item->add_meta_data( '_kayce_dr_rule_id', substr( $fee->id, strlen( self::ID_PREFIX ) ), true );
		$item->add_meta_data( '_kayce_dr_original_price', wc_format_decimal( abs( (float) $fee->amount ) ), true );
		$item->add_meta_data( '_kayce_dr_price', wc_format_decimal( 0 ), true );
		$item->add_meta_data( '_qty', 1, true );
	}
}
