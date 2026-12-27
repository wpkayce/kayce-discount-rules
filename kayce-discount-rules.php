<?php
/**
 * Plugin Name:          Kayce Discount Rules: Tiered Pricing, Quantity & Bulk Discounts for WooCommerce
 * Plugin URI:           https://wpkayce.io/plugins/kayce-discount-rules/
 * Description:          Tiered pricing, quantity and bulk discounts, scheduled sales and cart discounts for WooCommerce, with no coupon codes. Works with the Cart and Checkout blocks.
 * Version:              1.2.2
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
 * WC tested up to:      11.4
 *
 * @package KayceDiscountRules
 */

defined( 'ABSPATH' ) || exit;

define( 'KAYCE_DR_VERSION', '1.2.2' );
define( 'KAYCE_DR_FILE', __FILE__ );
define( 'KAYCE_DR_DIR', plugin_dir_path( __FILE__ ) );
define( 'KAYCE_DR_URL', plugin_dir_url( __FILE__ ) );
define( 'KAYCE_DR_DOCS_URL', 'https://wpkayce.io/docs/kayce-discount-rules/' );
define( 'KAYCE_DR_SUPPORT_URL', 'https://wpkayce.io/support/?plugin=kayce-discount-rules' );

require_once KAYCE_DR_DIR . 'includes/autoload.php';
require_once KAYCE_DR_DIR . 'includes/functions.php';

register_activation_hook(
	__FILE__,
	static function () {
		add_option( 'kayce_dr_installed', time(), '', false );
		if ( ! get_option( 'kayce_dr_rules' ) ) {
			update_option( 'kayce_dr_welcome', 1, false );
		}
	}
);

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
