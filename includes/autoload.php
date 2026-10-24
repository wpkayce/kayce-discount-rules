<?php
/**
 * Class autoloader.
 *
 * Maps Kayce\DiscountRules\Foo_Bar to includes/class-foo-bar.php and
 * Kayce\DiscountRules\Rule_Types\Foo to includes/rule-types/class-foo.php.
 *
 * @package KayceDiscountRules
 */

defined( 'ABSPATH' ) || exit;

spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'Kayce\\DiscountRules\\';
		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}

		$parts = explode( '\\', substr( $class_name, strlen( $prefix ) ) );
		$class = array_pop( $parts );
		$dirs  = array_map(
			static function ( $part ) {
				return strtolower( str_replace( '_', '-', $part ) );
			},
			$parts
		);

		$path = KAYCE_DR_DIR . 'includes/' . ( $dirs ? implode( '/', $dirs ) . '/' : '' );
		$slug = strtolower( str_replace( '_', '-', $class ) );

		foreach ( array( 'class-', 'interface-', 'abstract-' ) as $kind ) {
			if ( is_readable( $path . $kind . $slug . '.php' ) ) {
				require_once $path . $kind . $slug . '.php';
				return;
			}
		}
	}
);
