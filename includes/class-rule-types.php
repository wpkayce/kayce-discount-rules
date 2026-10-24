<?php
/**
 * Rule type registry.
 *
 * @package KayceDiscountRules
 */

namespace Kayce\DiscountRules;

defined( 'ABSPATH' ) || exit;

/**
 * Holds the registered rule types.
 */
final class Rule_Types {

	/**
	 * Registered types by ID.
	 *
	 * @var Rule_Type[]
	 */
	private static $types = array();

	/**
	 * Register a type. A later registration with the same ID replaces it.
	 *
	 * @param Rule_Type $type Type.
	 */
	public static function register( Rule_Type $type ) {
		self::$types[ $type->id() ] = $type;
	}

	/**
	 * Get a type.
	 *
	 * @param string $id Type ID.
	 * @return Rule_Type|null
	 */
	public static function get( $id ) {
		return isset( self::$types[ $id ] ) ? self::$types[ $id ] : null;
	}

	/**
	 * All types.
	 *
	 * @return Rule_Type[]
	 */
	public static function all() {
		return self::$types;
	}
}
