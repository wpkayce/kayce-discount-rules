<?php
/**
 * Admin screen.
 *
 * @package KayceDiscountRules
 */

namespace Kayce\DiscountRules;

defined( 'ABSPATH' ) || exit;

/**
 * WooCommerce → Discount Rules. The screen itself is a React app (src/admin)
 * talking to the REST routes in Rest.
 */
class Admin {

	const SLUG = 'kayce-discount-rules';

	/**
	 * Screen hook suffix.
	 *
	 * @var string
	 */
	private $hook = '';

	/**
	 * Hooks.
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'menu' ), 60 );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
	}

	/**
	 * Menu entry.
	 */
	public function menu() {
		$this->hook = (string) add_submenu_page(
			'woocommerce',
			__( 'Discount Rules', 'kayce-discount-rules' ),
			__( 'Discount Rules', 'kayce-discount-rules' ),
			'manage_woocommerce',
			self::SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * App mount point.
	 */
	public function render() {
		echo '<div class="wrap"><div id="kayce-dr-app"><p>' . esc_html__( 'Loading…', 'kayce-discount-rules' ) . '</p></div></div>';
	}

	/**
	 * Scripts and the boot payload.
	 *
	 * @param string $hook Current screen.
	 */
	public function assets( $hook ) {
		if ( $hook !== $this->hook ) {
			return;
		}

		$asset_file = KAYCE_DR_DIR . 'build/admin.asset.php';
		if ( ! file_exists( $asset_file ) ) {
			return;
		}
		$asset = require $asset_file;

		wp_enqueue_script( 'kayce-dr-admin', KAYCE_DR_URL . 'build/admin.js', $asset['dependencies'], $asset['version'], true );
		wp_enqueue_style( 'kayce-dr-admin', KAYCE_DR_URL . 'build/admin.css', array( 'wp-components' ), $asset['version'] );
		wp_style_add_data( 'kayce-dr-admin', 'rtl', 'replace' );
		wp_set_script_translations( 'kayce-dr-admin', 'kayce-discount-rules', KAYCE_DR_DIR . 'languages' );

		wp_add_inline_script( 'kayce-dr-admin', 'window.kayceDR = ' . wp_json_encode( $this->boot_data() ) . ';', 'before' );
	}

	/**
	 * Everything the app needs on load.
	 *
	 * @return array
	 */
	private function boot_data() {
		$types = array();
		foreach ( Rule_Types::all() as $type ) {
			$types[] = $type->to_js();
		}
		$conditions = array();
		foreach ( Conditions::all() as $condition ) {
			$conditions[] = $condition->to_js();
		}

		$strategies = array();
		foreach ( Settings::strategies() as $value => $label ) {
			$strategies[] = array(
				'value' => $value,
				'label' => $label,
			);
		}
		$positions = array();
		foreach ( Settings::table_positions() as $value => $label ) {
			$positions[] = array(
				'value' => $value,
				'label' => $label,
			);
		}

		$table_styles = array();
		foreach ( Settings::table_styles() as $value => $label ) {
			$table_styles[] = array(
				'value' => $value,
				'label' => $label,
			);
		}

		return array(
			'rules'      => kayce_dr_engine()->repository()->all(),
			'settings'   => Settings::all(),
			'types'      => $types,
			'conditions' => $conditions,
			'strategies' => $strategies,
			'positions'  => $positions,
			'tableStyles' => $table_styles,
			'isPro'      => kayce_dr_is_pro(),
			'upgradeUrl' => kayce_dr_upgrade_url( 'rules-screen' ),
			'docsUrl'    => KAYCE_DR_DOCS_URL,
			'supportUrl' => KAYCE_DR_SUPPORT_URL,
			'stats'      => Stats::get(),
			'version'    => KAYCE_DR_VERSION,
			'currency'   => array(
				'symbol'    => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
				'position'  => get_option( 'woocommerce_currency_pos', 'left' ),
				'decimals'  => wc_get_price_decimals(),
				'decimal'   => wc_get_price_decimal_separator(),
				'thousand'  => wc_get_price_thousand_separator(),
			),
			'productsUrl' => admin_url( 'edit.php?post_type=product' ),
			'hasBrands'  => taxonomy_exists( 'product_brand' ),
			'hasAttributes' => function_exists( 'wc_get_attribute_taxonomies' ) && (bool) wc_get_attribute_taxonomies(),
			'timezone'   => wp_timezone_string(),
			// What Pro adds, shown as locked cards in the free plugin.
			'proTypes'   => array(
				array(
					'id'          => 'bogo',
					'label'       => __( 'Buy X get Y', 'kayce-discount-rules' ),
					'description' => __( 'Buy 2 get 1 free, buy 3 get 50% off the cheapest.', 'kayce-discount-rules' ),
				),
				array(
					'id'          => 'free_gift',
					'label'       => __( 'Free gift', 'kayce-discount-rules' ),
					'description' => __( 'Add a free product to the cart automatically.', 'kayce-discount-rules' ),
				),
				array(
					'id'          => 'free_shipping',
					'label'       => __( 'Free shipping', 'kayce-discount-rules' ),
					'description' => __( 'Free delivery on qualifying orders, like free shipping over 75.', 'kayce-discount-rules' ),
				),
			),
			'proConditions' => array(
				__( 'Cart subtotal', 'kayce-discount-rules' ),
				__( 'Cart item count', 'kayce-discount-rules' ),
				__( 'User role', 'kayce-discount-rules' ),
				__( 'First order', 'kayce-discount-rules' ),
				__( 'Weekday and time-of-day schedules', 'kayce-discount-rules' ),
			),
		);
	}
}
