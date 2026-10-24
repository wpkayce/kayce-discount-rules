<?php
/**
 * Base class for rule conditions.
 *
 * @package KayceDiscountRules
 */

namespace Kayce\DiscountRules;

defined( 'ABSPATH' ) || exit;

/**
 * A condition gates a whole rule: cart subtotal, user role, date range and so
 * on. The free plugin registers none; it defines the contract so add-ons can.
 * A rule whose condition type is not registered never applies.
 */
abstract class Condition {

	/**
	 * Unique ID.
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
	 * Whether the condition holds.
	 *
	 * @param array $config  Saved condition.
	 * @param array $context { cart: \WC_Cart|null, product: \WC_Product|null, user_id: int }.
	 * @return bool
	 */
	abstract public function matches( array $config, array $context );

	/**
	 * Sanitize a saved condition.
	 *
	 * @param array $raw Unsanitized.
	 * @return array
	 */
	public function sanitize( array $raw ) {
		return Rules_Repository::sanitize_deep( $raw );
	}

	/**
	 * Data the admin app needs.
	 *
	 * @return array
	 */
	public function to_js() {
		return array(
			'id'    => $this->id(),
			'label' => $this->label(),
		);
	}
}
