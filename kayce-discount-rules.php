<?php
/**
 * Plugin Name:          Kayce Discount Rules for WooCommerce
 * Plugin URI:           https://wpkayce.io/discount-rules
 * Description:          Bulk and tiered quantity pricing, percentage and fixed discounts by product or category, sale badges and pricing tables. Works with the Cart and Checkout blocks.
 * Version:              1.0.0
 * Author:               wpkayce
 * Author URI:           https://wpkayce.io
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          kayce-discount-rules
 * Domain Path:          /languages
 * Requires at least:    6.5
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * WC requires at least: 8.0
 * WC tested up to:      11.2
 *
 * @package KayceDiscountRules
 */

defined( 'ABSPATH' ) || exit;

define( 'KAYCE_DR_VERSION', '1.0.0' );
define( 'KAYCE_DR_FILE', __FILE__ );
define( 'KAYCE_DR_DIR', plugin_dir_path( __FILE__ ) );
define( 'KAYCE_DR_URL', plugin_dir_url( __FILE__ ) );

require_once KAYCE_DR_DIR . 'includes/autoload.php';
require_once KAYCE_DR_DIR . 'includes/functions.php';

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return; // "Requires Plugins" keeps us inactive without WooCommerce on WP 6.5+.
		}
		\Kayce\DiscountRules\Plugin::instance()->boot();
	}
);
