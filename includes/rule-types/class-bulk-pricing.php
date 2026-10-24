<?php
/**
 * Bulk / tiered pricing rule type.
 *
 * @package KayceDiscountRules
 */

namespace Kayce\DiscountRules\Rule_Types;

use Kayce\DiscountRules\Rule_Type;

defined( 'ABSPATH' ) || exit;

/**
 * Quantity tiers: buy 5-9 get 10% off, 10+ get 20% off.
 *
 * Config: {
 *   count: product|variation|rule,
 *   tiers: [ { min: int, max: int (0 = no limit), type: percent|fixed|fixed_price, value: float } ]
 * }
 */
class Bulk_Pricing extends Rule_Type {

	/**
	 * {@inheritDoc}
	 */
	public function id() {
		return 'bulk';
	}

	/**
	 * {@inheritDoc}
	 */
	public function label() {
		return __( 'Bulk pricing', 'kayce-discount-rules' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function description() {
		return __( 'Tiered discounts that grow with the quantity bought.', 'kayce-discount-rules' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function sanitize_config( array $config ) {
		$count = isset( $config['count'] ) && in_array( $config['count'], array( 'product', 'variation', 'rule' ), true ) ? $config['count'] : 'product';

		$tiers = array();
		if ( isset( $config['tiers'] ) && is_array( $config['tiers'] ) ) {
			foreach ( $config['tiers'] as $tier ) {
				if ( ! is_array( $tier ) ) {
					continue;
				}
				$min = isset( $tier['min'] ) ? max( 1, absint( $tier['min'] ) ) : 1;
				$max = isset( $tier['max'] ) ? absint( $tier['max'] ) : 0;
				if ( $max && $max < $min ) {
					$max = $min;
				}
				$tiers[] = array(
					'min'   => $min,
					'max'   => $max,
					'type'  => self::sanitize_discount_type( isset( $tier['type'] ) ? $tier['type'] : '' ),
					'value' => isset( $tier['value'] ) ? max( 0.0, (float) wc_format_decimal( $tier['value'] ) ) : 0.0,
				);
			}
		}

		usort(
			$tiers,
			static function ( $a, $b ) {
				return $a['min'] - $b['min'];
			}
		);

		return array(
			'count' => $count,
			'tiers' => $tiers,
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function count_mode( array $rule ) {
		return isset( $rule['config']['count'] ) ? $rule['config']['count'] : 'product';
	}

	/**
	 * {@inheritDoc}
	 */
	public function item_price( $price, array $rule, array $context ) {
		$tier = self::tier_for( $this->tiers( $rule ), (int) $context['quantity'] );
		return $tier ? self::discount( $price, $tier['type'], $tier['value'] ) : null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function catalog_price( $price, array $rule, $product ) {
		$tier = self::tier_for( $this->tiers( $rule ), 1 );
		return $tier ? self::discount( $price, $tier['type'], $tier['value'] ) : null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function tiers( array $rule ) {
		return isset( $rule['config']['tiers'] ) && is_array( $rule['config']['tiers'] ) ? $rule['config']['tiers'] : array();
	}

	/**
	 * The tier a quantity falls into. Where tiers overlap, the one with the
	 * highest minimum wins.
	 *
	 * @param array[] $tiers    Tiers sorted by min.
	 * @param int     $quantity Quantity.
	 * @return array|null
	 */
	public static function tier_for( array $tiers, $quantity ) {
		$found = null;
		foreach ( $tiers as $tier ) {
			if ( $quantity >= $tier['min'] && ( ! $tier['max'] || $quantity <= $tier['max'] ) ) {
				$found = $tier;
			}
		}
		return $found;
	}
}
