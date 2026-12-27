<?php
/**
 * Storefront display.
 *
 * @package KayceDiscountRules
 */

namespace Kayce\DiscountRules;

defined( 'ABSPATH' ) || exit;

/**
 * Discounted prices, sale badges and quantity pricing tables in the catalog.
 *
 * Display never changes the product's stored price; the cart does the real
 * pricing. This keeps feeds, the REST API and the admin showing true prices.
 */
class Display {

	/**
	 * Engine.
	 *
	 * @var Engine
	 */
	private $engine;

	/**
	 * Variable product ranges by product ID.
	 *
	 * @var array
	 */
	private $ranges = array();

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
		add_filter( 'woocommerce_get_price_html', array( $this, 'price_html' ), 20, 2 );
		add_filter( 'woocommerce_product_is_on_sale', array( $this, 'is_on_sale' ), 20, 2 );
		add_filter( 'woocommerce_sale_flash', array( $this, 'sale_flash' ), 20, 3 );
		add_filter( 'woocommerce_show_variation_price', array( $this, 'show_variation_price' ), 20, 2 );
		// On init so the block's block.json can reference the stylesheet handle.
		add_action( 'init', array( $this, 'register_assets' ), 1 );
		add_action( 'wp', array( $this, 'place_table' ) );
		add_shortcode( 'kayce_discount_table', array( $this, 'shortcode' ) );
	}

	/**
	 * Register front-end assets; they are enqueued only where a table renders.
	 */
	public function register_assets() {
		wp_register_style( 'kayce-dr-frontend', KAYCE_DR_URL . 'assets/css/frontend.css', array(), KAYCE_DR_VERSION );
		wp_register_script(
			'kayce-dr-frontend',
			KAYCE_DR_URL . 'assets/js/frontend.js',
			array(),
			KAYCE_DR_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Show the chosen variation's price when a rule makes variations differ.
	 *
	 * WooCommerce hides it when all stored prices match, and rules never
	 * change stored prices, so a discount on one colour would not show.
	 *
	 * @param bool                 $show    Whether WooCommerce shows the price.
	 * @param \WC_Product_Variable $product Variable product.
	 * @return bool
	 */
	public function show_variation_price( $show, $product ) {
		if ( $show || ! $product instanceof \WC_Product_Variable || ! $this->engine->active_rules() ) {
			return $show;
		}
		$range = $this->variable_range( $product );
		return $range['discounted'] && $range['min'] !== $range['max'];
	}

	/**
	 * Price HTML with the rule price struck against the original.
	 *
	 * @param string      $html    Price HTML.
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	public function price_html( $html, $product ) {
		if ( ! $product instanceof \WC_Product || '' === $product->get_price( 'edit' ) || ! $this->engine->active_rules() ) {
			return $html;
		}

		if ( $product->is_type( 'variable' ) ) {
			$range = $this->variable_range( $product );
			if ( ! $range['discounted'] ) {
				return $html;
			}
			$out = $range['min'] === $range['max']
				? wc_price( $range['min'] )
				: wc_format_price_range( $range['min'], $range['max'] );
			return $out . $product->get_price_suffix();
		}

		if ( ! $product->is_type( array( 'simple', 'variation' ) ) && ! apply_filters( 'kayce_dr_display_product_type', false, $product ) ) {
			return $html;
		}

		$result = $this->engine->catalog_price( $product );
		if ( ! $result ) {
			return $html;
		}

		$regular = max( (float) $product->get_regular_price( 'edit' ), $result['base'] );
		return wc_format_sale_price(
			wc_get_price_to_display( $product, array( 'price' => $regular ) ),
			wc_get_price_to_display( $product, array( 'price' => $result['price'] ) )
		) . $product->get_price_suffix( $result['price'] );
	}

	/**
	 * Lowest and highest display price across a variable product's variations.
	 *
	 * @param \WC_Product_Variable $product Product.
	 * @return array { min, max, discounted, percent }
	 */
	private function variable_range( $product ) {
		$id = $product->get_id();
		if ( isset( $this->ranges[ $id ] ) ) {
			return $this->ranges[ $id ];
		}

		$range = array(
			'min'        => null,
			'max'        => null,
			'discounted' => false,
			'percent'    => 0,
		);

		foreach ( $product->get_visible_children() as $child_id ) {
			$child = wc_get_product( $child_id );
			if ( ! $child || '' === $child->get_price( 'edit' ) ) {
				continue;
			}
			$result = $this->engine->catalog_price( $child );
			$price  = $result ? $result['price'] : (float) $child->get_price( 'edit' );
			$shown  = (float) wc_get_price_to_display( $child, array( 'price' => $price ) );

			if ( $result ) {
				$range['discounted'] = true;
				if ( $result['base'] > 0 ) {
					$range['percent'] = max( $range['percent'], (int) round( ( 1 - $result['price'] / $result['base'] ) * 100 ) );
				}
			}
			$range['min'] = null === $range['min'] ? $shown : min( $range['min'], $shown );
			$range['max'] = null === $range['max'] ? $shown : max( $range['max'], $shown );
		}

		$this->ranges[ $id ] = $range;
		return $range;
	}

	/**
	 * Percentage a rule takes off a product at quantity 1, or 0.
	 *
	 * @param \WC_Product $product Product.
	 * @return int
	 */
	private function rule_percent( $product ) {
		if ( $product->is_type( 'variable' ) ) {
			return $this->variable_range( $product )['percent'];
		}
		$result = $this->engine->catalog_price( $product );
		if ( ! $result || empty( $result['rule']['badge'] ) || $result['base'] <= 0 ) {
			return 0;
		}
		return max( 1, (int) round( ( 1 - $result['price'] / $result['base'] ) * 100 ) );
	}

	/**
	 * Products discounted by a rule count as on sale, so themes and the
	 * Product Sale Badge block show a badge.
	 *
	 * @param bool        $on_sale Native result.
	 * @param \WC_Product $product Product.
	 * @return bool
	 */
	public function is_on_sale( $on_sale, $product ) {
		if ( $on_sale || ! Settings::get( 'show_badge' ) || ! $product instanceof \WC_Product || ! $this->engine->active_rules() ) {
			return $on_sale;
		}
		return $this->rule_percent( $product ) > 0;
	}

	/**
	 * Badge text for rule-discounted products.
	 *
	 * @param string      $html    Badge HTML.
	 * @param \WP_Post    $post    Post.
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	public function sale_flash( $html, $post, $product ) {
		if ( ! $product instanceof \WC_Product || $product->is_on_sale( 'edit' ) || ! Settings::get( 'show_badge' ) ) {
			return $html;
		}
		$percent = $this->rule_percent( $product );
		$text    = (string) Settings::get( 'badge_text' );
		if ( ! $percent || '' === $text ) {
			return $html;
		}
		return '<span class="onsale kayce-dr-badge">' . esc_html( str_replace( '{percent}', (string) $percent, $text ) ) . '</span>';
	}

	/**
	 * Hook the pricing table into the single product page.
	 */
	public function place_table() {
		$hooks = array(
			'before_add_to_cart' => array( 'woocommerce_before_add_to_cart_form', 10 ),
			'after_add_to_cart'  => array( 'woocommerce_after_add_to_cart_form', 10 ),
			'after_summary'      => array( 'woocommerce_after_single_product_summary', 5 ),
		);
		$position = Settings::get( 'table_position' );
		if ( isset( $hooks[ $position ] ) ) {
			add_action( $hooks[ $position ][0], array( $this, 'print_table' ), $hooks[ $position ][1] );
		}
	}

	/**
	 * Print the table for the current product.
	 */
	public function print_table() {
		global $product;
		echo $this->render_table( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the template.
	}

	/**
	 * `[kayce_discount_table product="123" style="cards"]`.
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		$atts    = shortcode_atts(
			array(
				'product' => 0,
				'style'   => '',
			),
			$atts,
			'kayce_discount_table'
		);
		$product = $atts['product'] ? wc_get_product( absint( $atts['product'] ) ) : null;
		if ( ! $product ) {
			global $product;
		}
		return $this->render_table( $product, $atts['style'] ? array( 'style' => $atts['style'] ) : array() );
	}

	/**
	 * Table HTML for a product, or '' when no tiered rule applies.
	 *
	 * @param \WC_Product|mixed $product Product.
	 * @param array             $args    { title, style: table|cards }.
	 * @return string
	 */
	public function render_table( $product, array $args = array() ) {
		if ( ! $product instanceof \WC_Product ) {
			return '';
		}

		$rules = $this->engine->tiered_rules_for( $product );
		if ( ! $rules ) {
			return '';
		}

		$show_price = ! $product->is_type( 'variable' ) && '' !== $product->get_price( 'edit' );
		$base       = (float) $product->get_price( 'edit' );
		$tables     = array();

		foreach ( $rules as $rule ) {
			$rows = array();
			foreach ( Rule_Types::get( $rule['type'] )->tiers( $rule ) as $tier ) {
				$price  = $show_price ? Rule_Type::discount( $base, $tier['type'], $tier['value'] ) : null;
				$rows[] = array(
					'min'      => $tier['min'],
					'max'      => $tier['max'],
					'quantity' => self::quantity_label( $tier ),
					'discount' => self::discount_label( $tier ),
					'price'    => $show_price ? wc_price( wc_get_price_to_display( $product, array( 'price' => null === $price ? $base : $price ) ) ) : '',
				);
			}
			$tables[] = array(
				'rule' => $rule,
				'rows' => $rows,
			);
		}

		wp_enqueue_style( 'kayce-dr-frontend' );
		wp_enqueue_script( 'kayce-dr-frontend' );

		$style = isset( $args['style'] ) ? $args['style'] : Settings::get( 'table_style' );
		$style = array_key_exists( (string) $style, Settings::table_styles() ) ? $style : 'table';

		ob_start();
		wc_get_template(
			// Cards have their own template, so themes that override pricing-table.php keep working.
			'cards' === $style ? 'pricing-cards.php' : 'pricing-table.php',
			array(
				'product'    => $product,
				'tables'     => $tables,
				'title'      => isset( $args['title'] ) ? $args['title'] : Settings::get( 'table_title' ),
				'show_offer' => (bool) Settings::get( 'show_offers' ),
				'show_price' => $show_price,
			),
			'kayce-discount-rules/',
			KAYCE_DR_DIR . 'templates/'
		);
		return (string) ob_get_clean();
	}

	/**
	 * "5 – 9" or "10+".
	 *
	 * @param array $tier Tier.
	 * @return string
	 */
	public static function quantity_label( array $tier ) {
		if ( ! $tier['max'] ) {
			/* translators: %d: minimum quantity */
			return sprintf( __( '%d+', 'kayce-discount-rules' ), $tier['min'] );
		}
		if ( $tier['max'] === $tier['min'] ) {
			return (string) $tier['min'];
		}
		/* translators: 1: minimum quantity, 2: maximum quantity */
		return sprintf( __( '%1$d – %2$d', 'kayce-discount-rules' ), $tier['min'], $tier['max'] );
	}

	/**
	 * "10% off", "$2.00 off each", "$8.00 each".
	 *
	 * @param array $tier Tier.
	 * @return string
	 */
	public static function discount_label( array $tier ) {
		switch ( $tier['type'] ) {
			case 'fixed':
				/* translators: %s: amount, e.g. $5.00 */
				return sprintf( __( '%s off each', 'kayce-discount-rules' ), wp_strip_all_tags( wc_price( $tier['value'] ) ) );
			case 'fixed_price':
				/* translators: %s: price, e.g. $5.00 */
				return sprintf( __( '%s each', 'kayce-discount-rules' ), wp_strip_all_tags( wc_price( $tier['value'] ) ) );
			default:
				/* translators: %s: percentage number */
				return sprintf( __( '%s%% off', 'kayce-discount-rules' ), wc_format_localized_decimal( (string) (float) $tier['value'] ) );
		}
	}
}
