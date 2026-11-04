<?php
/**
 * Plugin settings.
 *
 * @package KayceDiscountRules
 */

namespace Kayce\DiscountRules;

defined( 'ABSPATH' ) || exit;

/**
 * Reads and sanitizes the `kayce_dr_settings` option.
 */
final class Settings {

	const OPTION = 'kayce_dr_settings';

	/**
	 * Per-request cache.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Defaults.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'table_position'     => 'before_add_to_cart',
			'table_title'        => __( 'Buy more, save more', 'kayce-discount-rules' ),
			'table_style'        => 'table',
			'show_badge'         => true,
			'badge_text'         => __( '-{percent}%', 'kayce-discount-rules' ),
			'show_strikethrough' => true,
			'show_cart_savings'  => true,
			'show_offers'        => true,
			'strategy'           => 'best',
		);
	}

	/**
	 * Allowed table positions.
	 *
	 * @return array<string,string>
	 */
	public static function table_positions() {
		return array(
			'before_add_to_cart' => __( 'Above the add to cart button', 'kayce-discount-rules' ),
			'after_add_to_cart'  => __( 'Below the add to cart button', 'kayce-discount-rules' ),
			'after_summary'      => __( 'After the product summary', 'kayce-discount-rules' ),
			'none'               => __( 'Hidden (use the block or shortcode)', 'kayce-discount-rules' ),
		);
	}

	/**
	 * Pricing table layouts.
	 *
	 * @return array<string,string>
	 */
	public static function table_styles() {
		return array(
			'table' => __( 'Table', 'kayce-discount-rules' ),
			'cards' => __( 'Tier cards', 'kayce-discount-rules' ),
		);
	}

	/**
	 * How competing rules on one item resolve. Add-ons may add strategies and
	 * handle them on the `kayce_dr_resolve_price` filter.
	 *
	 * @return array<string,string>
	 */
	public static function strategies() {
		return (array) apply_filters(
			'kayce_dr_strategies',
			array( 'best' => __( 'Best price for the customer', 'kayce-discount-rules' ) )
		);
	}

	/**
	 * All settings merged over defaults.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null === self::$cache ) {
			$stored      = get_option( self::OPTION, array() );
			self::$cache = array_merge( self::defaults(), is_array( $stored ) ? $stored : array() );
		}
		return self::$cache;
	}

	/**
	 * One setting.
	 *
	 * @param string $key Setting key.
	 * @return mixed
	 */
	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * Sanitize and save.
	 *
	 * @param array $raw Unsanitized input.
	 * @return array Saved settings.
	 */
	public static function save( array $raw ) {
		$defaults = self::defaults();
		$clean    = array();

		$clean['table_position']     = isset( $raw['table_position'] ) && array_key_exists( $raw['table_position'], self::table_positions() ) ? $raw['table_position'] : $defaults['table_position'];
		$clean['table_title']        = isset( $raw['table_title'] ) ? sanitize_text_field( $raw['table_title'] ) : $defaults['table_title'];
		$clean['table_style']        = isset( $raw['table_style'] ) && array_key_exists( $raw['table_style'], self::table_styles() ) ? $raw['table_style'] : $defaults['table_style'];
		$clean['badge_text']         = isset( $raw['badge_text'] ) ? sanitize_text_field( $raw['badge_text'] ) : $defaults['badge_text'];
		$clean['show_badge']         = ! empty( $raw['show_badge'] );
		$clean['show_strikethrough'] = ! empty( $raw['show_strikethrough'] );
		$clean['show_cart_savings']  = ! empty( $raw['show_cart_savings'] );
		$clean['show_offers']        = ! empty( $raw['show_offers'] );
		$clean['strategy']           = isset( $raw['strategy'] ) && array_key_exists( $raw['strategy'], self::strategies() ) ? $raw['strategy'] : 'best';

		update_option( self::OPTION, $clean );
		self::$cache = null;
		return self::all();
	}

	/**
	 * Drop the cache (tests and option updates in the same request).
	 */
	public static function flush() {
		self::$cache = null;
	}
}
