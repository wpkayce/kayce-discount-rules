<?php
/**
 * Cart discount rule type.
 *
 * @package KayceDiscountRules
 */

namespace Kayce\DiscountRules\Rule_Types;

use Kayce\DiscountRules\Cart_Fees;
use Kayce\DiscountRules\Rule_Type;

defined( 'ABSPATH' ) || exit;

/**
 * A percentage or fixed amount off the items the rule covers, shown as one
 * discount line in the cart totals ("10% off orders over $100").
 *
 * Works out the amount here; Cart_Fees adds it as a negative fee, which is
 * the only point where WooCommerce accepts fees.
 *
 * Config: {
 *   type: percent|fixed, value: float,
 *   label: string (cart line name),
 *   min_subtotal: float (cart subtotal needed; 0 = none)
 * }.
 */
class Cart_Discount extends Rule_Type {

	/**
	 * Fees for this calculation.
	 *
	 * @var Cart_Fees
	 */
	private $fees;

	/**
	 * Constructor.
	 *
	 * @param Cart_Fees $fees Fees for this calculation.
	 */
	public function __construct( Cart_Fees $fees ) {
		$this->fees = $fees;
	}

	/**
	 * {@inheritDoc}
	 */
	public function id() {
		return 'cart';
	}

	/**
	 * {@inheritDoc}
	 */
	public function label() {
		return __( 'Cart discount', 'kayce-discount-rules' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function description() {
		return __( 'A percentage or amount off the cart, like 10% off orders over 100.', 'kayce-discount-rules' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function sanitize_config( array $config ) {
		return array(
			'type'         => isset( $config['type'] ) && 'fixed' === $config['type'] ? 'fixed' : 'percent',
			'value'        => isset( $config['value'] ) ? max( 0.0, (float) wc_format_decimal( $config['value'] ) ) : 0.0,
			'label'        => isset( $config['label'] ) ? sanitize_text_field( $config['label'] ) : '',
			'min_subtotal' => isset( $config['min_subtotal'] ) ? max( 0.0, (float) wc_format_decimal( $config['min_subtotal'] ) ) : 0.0,
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function apply_to_cart( array $rule, $cart, array $matching_keys ) {
		$config = $rule['config'];
		if ( $this->missing( $config, $cart ) > 0 ) {
			return;
		}

		$items   = $cart->get_cart();
		$ex_tax  = 0.0;
		$inc_tax = 0.0;

		foreach ( $matching_keys as $key ) {
			$product  = $items[ $key ]['data'];
			$qty      = (int) $items[ $key ]['quantity'];
			$ex_tax  += (float) wc_get_price_excluding_tax( $product, array( 'qty' => $qty ) );
			$inc_tax += (float) wc_get_price_including_tax( $product, array( 'qty' => $qty ) );
		}
		if ( $ex_tax <= 0 ) {
			return;
		}

		if ( 'percent' === $config['type'] ) {
			$amount = $ex_tax * min( 100, $config['value'] ) / 100;
		} else {
			// The amount is entered the same way as product prices.
			$entered = wc_prices_include_tax() && $inc_tax > 0 ? $config['value'] * $ex_tax / $inc_tax : $config['value'];
			$amount  = min( $entered, $ex_tax );
		}
		if ( $amount <= 0 ) {
			return;
		}

		$ratio              = $ex_tax > 0 ? $inc_tax / $ex_tax : 1;
		$this->fees->fees[] = array(
			'rule'    => $rule,
			'amount'  => $amount,
			'display' => 'incl' === get_option( 'woocommerce_tax_display_cart' ) ? $amount * $ratio : $amount,
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function cart_offer( array $rule, $cart ) {
		$config  = $rule['config'];
		$missing = $this->missing( $config, $cart );
		if ( $missing <= 0 || $config['value'] <= 0 ) {
			return '';
		}

		$discount = 'percent' === $config['type']
			/* translators: %s: percentage number */
			? sprintf( __( '%s%% off', 'kayce-discount-rules' ), wc_format_localized_decimal( (string) min( 100, $config['value'] ) ) )
			/* translators: %s: amount, e.g. $5.00 */
			: sprintf( __( '%s off', 'kayce-discount-rules' ), wp_strip_all_tags( wc_price( $config['value'] ) ) );

		return sprintf(
			/* translators: 1: amount still to spend, 2: discount, e.g. 10% off */
			__( 'Spend %1$s more to get %2$s your order', 'kayce-discount-rules' ),
			wp_strip_all_tags( wc_price( $missing ) ),
			$discount
		);
	}

	/**
	 * How much more the cart needs before the discount applies.
	 *
	 * @param array    $config Rule config.
	 * @param \WC_Cart $cart   Cart.
	 * @return float 0 once the cart qualifies.
	 */
	private function missing( array $config, $cart ) {
		if ( empty( $config['min_subtotal'] ) ) {
			return 0.0;
		}
		return max( 0.0, round( (float) $config['min_subtotal'] - kayce_dr_engine()->cart_subtotal( $cart ), 4 ) );
	}
}
