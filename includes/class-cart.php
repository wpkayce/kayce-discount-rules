<?php
/**
 * Cart integration.
 *
 * @package KayceDiscountRules
 */

namespace Kayce\DiscountRules;

defined( 'ABSPATH' ) || exit;

/**
 * Applies rules when WooCommerce calculates the cart, shows the savings, and
 * records which rule priced each order line.
 *
 * Prices are set on the cart item's product object, so the Cart and Checkout
 * blocks (Store API) pick them up with no extra integration and show their
 * own "Save" badge against the regular price.
 */
class Cart {

	/**
	 * Engine.
	 *
	 * @var Engine
	 */
	private $engine;

	/**
	 * Constructor.
	 *
	 * @param Engine $engine Engine.
	 */
	public function __construct( Engine $engine ) {
		$this->engine = $engine;
	}

	/**
	 * Hooks.
	 */
	public function register() {
		// Late, so price changes from currency or add-on plugins land first.
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'calculate' ), 1000 );
		add_filter( 'woocommerce_cart_item_price', array( $this, 'item_price_html' ), 20, 2 );
		add_filter( 'woocommerce_get_item_data', array( $this, 'offer_item_data' ), 20, 2 );
		add_action( 'woocommerce_cart_totals_before_order_total', array( $this, 'savings_row' ) );
		add_action( 'woocommerce_review_order_before_order_total', array( $this, 'savings_row' ) );
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'save_line_meta' ), 10, 3 );
		add_action( 'woocommerce_after_order_itemmeta', array( $this, 'admin_line_meta' ), 10, 2 );
	}

	/**
	 * Run the engine.
	 *
	 * @param \WC_Cart $cart Cart.
	 */
	public function calculate( $cart ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}
		$this->engine->calculate_cart( $cart );
	}

	/**
	 * Strike through the original unit price in the classic cart and mini cart.
	 *
	 * @param string $html Price HTML.
	 * @param array  $item Cart item.
	 * @return string
	 */
	public function item_price_html( $html, $item ) {
		if ( empty( $item['kayce_dr'] ) || ! Settings::get( 'show_strikethrough' ) ) {
			return $html;
		}

		$product = $item['data'];
		$before  = wc_get_price_to_display( $product, array( 'price' => $item['kayce_dr']['base'] ) );
		$after   = wc_get_price_to_display( $product, array( 'price' => $item['kayce_dr']['price'] ) );

		return wc_format_sale_price( $before, $after );
	}

	/**
	 * "Add 2 more to get 15% off" under a cart line. Item data shows in the
	 * classic cart and, through the Store API, updates live in the Cart block.
	 * A cart-level offer goes under the first line, since totals have no such
	 * hook in the block.
	 *
	 * @param array $data Item data.
	 * @param array $item Cart item.
	 * @return array
	 */
	public function offer_item_data( $data, $item ) {
		if ( ! Settings::get( 'show_offers' ) || empty( $item['key'] ) || ! function_exists( 'WC' ) || ! WC()->cart || ! $this->engine->active_rules() ) {
			return $data;
		}
		$cart = WC()->cart;

		$next = $this->engine->next_tier( $cart, $item['key'] );
		if ( $next ) {
			$data[] = self::offer_line(
				sprintf(
					/* translators: 1: number of items, 2: discount, e.g. 15% off */
					__( 'Add %1$d more to get %2$s', 'kayce-discount-rules' ),
					$next['needed'],
					Display::discount_label( $next['tier'] )
				)
			);
		}

		$first = array_key_first( $this->engine->priced_items( $cart ) );
		if ( $first === $item['key'] ) {
			$message = $this->engine->cart_offer( $cart );
			if ( '' !== $message ) {
				$data[] = self::offer_line( $message );
			}
		}
		return $data;
	}

	/**
	 * One line of item data.
	 *
	 * @param string $message Message.
	 * @return array
	 */
	private static function offer_line( $message ) {
		return array(
			'key'   => __( 'Offer', 'kayce-discount-rules' ),
			'value' => $message,
		);
	}

	/**
	 * Total saved by rules in this cart, in display prices.
	 *
	 * @param \WC_Cart $cart Cart.
	 * @return float
	 */
	public static function savings( $cart ) {
		$saved = 0.0;
		foreach ( $cart->get_cart() as $item ) {
			if ( empty( $item['kayce_dr'] ) ) {
				continue;
			}
			$before = wc_get_price_to_display( $item['data'], array( 'price' => $item['kayce_dr']['base'] ) );
			$after  = wc_get_price_to_display( $item['data'], array( 'price' => $item['kayce_dr']['price'] ) );
			$saved += ( $before - $after ) * $item['quantity'];
		}

		/**
		 * Filter the savings figure (cart-level types add theirs here).
		 *
		 * @param float    $saved Amount.
		 * @param \WC_Cart $cart  Cart.
		 */
		return (float) apply_filters( 'kayce_dr_cart_savings', $saved, $cart );
	}

	/**
	 * "You save" row in classic cart and checkout totals.
	 */
	public function savings_row() {
		if ( ! Settings::get( 'show_cart_savings' ) || ! WC()->cart ) {
			return;
		}
		$saved = self::savings( WC()->cart );
		if ( $saved <= 0 ) {
			return;
		}
		?>
		<tr class="kayce-dr-savings">
			<th><?php esc_html_e( 'You save', 'kayce-discount-rules' ); ?></th>
			<td data-title="<?php esc_attr_e( 'You save', 'kayce-discount-rules' ); ?>"><?php echo wp_kses_post( wc_price( $saved ) ); ?></td>
		</tr>
		<?php
	}

	/**
	 * Remember on the order line which rule priced it.
	 *
	 * @param \WC_Order_Item_Product $item     Order item.
	 * @param string                 $cart_key Cart item key.
	 * @param array                  $values   Cart item.
	 */
	public function save_line_meta( $item, $cart_key, $values ) {
		if ( empty( $values['kayce_dr'] ) ) {
			return;
		}
		$item->add_meta_data( '_kayce_dr_rule_id', $values['kayce_dr']['rule_id'], true );
		$item->add_meta_data( '_kayce_dr_original_price', wc_format_decimal( $values['kayce_dr']['base'] ), true );
		$item->add_meta_data( '_kayce_dr_price', wc_format_decimal( $values['kayce_dr']['price'] ), true );
	}

	/**
	 * Show the rule under the order line in the admin.
	 *
	 * @param int            $item_id Item ID.
	 * @param \WC_Order_Item $item    Item.
	 */
	public function admin_line_meta( $item_id, $item ) {
		if ( ! $item instanceof \WC_Order_Item_Product ) {
			return;
		}
		$rule_id = $item->get_meta( '_kayce_dr_rule_id' );
		if ( ! $rule_id ) {
			return;
		}
		$rule  = $this->engine->repository()->find( $rule_id );
		$title = $rule && '' !== $rule['title'] ? $rule['title'] : $rule_id;
		$base  = $item->get_meta( '_kayce_dr_original_price' );

		echo '<div class="kayce-dr-order-meta" style="color:#757575;font-size:12px;margin-top:4px">';
		printf(
			/* translators: 1: rule name, 2: original unit price. */
			esc_html__( 'Discount rule: %1$s (was %2$s each)', 'kayce-discount-rules' ),
			esc_html( $title ),
			wp_kses_post( wc_price( (float) $base ) )
		);
		echo '</div>';
	}
}
