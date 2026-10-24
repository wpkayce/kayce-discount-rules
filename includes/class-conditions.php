<?php
/**
 * Condition registry.
 *
 * @package KayceDiscountRules
 */

namespace Kayce\DiscountRules;

defined( 'ABSPATH' ) || exit;

/**
 * Holds the registered conditions.
 */
final class Conditions {

	/**
	 * Registered conditions by ID.
	 *
	 * @var Condition[]
	 */
	private static $conditions = array();

	/**
	 * Register a condition.
	 *
	 * @param Condition $condition Condition.
	 */
	public static function register( Condition $condition ) {
		self::$conditions[ $condition->id() ] = $condition;
	}

	/**
	 * Get a condition.
	 *
	 * @param string $id Condition ID.
	 * @return Condition|null
	 */
	public static function get( $id ) {
		return isset( self::$conditions[ $id ] ) ? self::$conditions[ $id ] : null;
	}

	/**
	 * All conditions.
	 *
	 * @return Condition[]
	 */
	public static function all() {
		return self::$conditions;
	}
}
