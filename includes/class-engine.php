<?php
/**
 * Discount engine.
 *
 * @package KayceDiscountRules
 */

namespace Kayce\DiscountRules;

defined( 'ABSPATH' ) || exit;

/**
 * Decides which rules apply to which products and what the resulting prices
 * are. Has no hooks of its own; Cart and Display call into it.
 */
class Engine {

	/**
	 * Rule storage.
	 *
	 * @var Rules_Repository
	 */
	private $repository;

	/**
	 * Original and applied price per cart product object, so repeated
	 * calculate_totals() calls in one request never compound a discount.
	 *
	 * @var \SplObjectStorage
	 */
	private $prices;

	/**
	 * Catalog price cache by product ID.
	 *
	 * @var array
	 */
	private $catalog_cache = array();

	/**
	 * Active rules for this request.
	 *
	 * @var array[]|null
	 */
	private $active_cache = null;

	/**
	 * Constructor.
	 *
	 * @param Rules_Repository $repository Rule storage.
	 */
	public function __construct( Rules_Repository $repository ) {
		$this->repository = $repository;
		$this->prices     = new \SplObjectStorage();
	}

	/**
	 * Rule storage.
	 *
	 * @return Rules_Repository
	 */
	public function repository() {
		return $this->repository;
	}

	/**
	 * Enabled rules whose type is registered, in priority order.
	 *
	 * @return array[]
	 */
	public function active_rules() {
		if ( null !== $this->active_cache ) {
			return $this->active_cache;
		}
		$rules = array_values(
			array_filter(
				$this->repository->enabled(),
				static function ( $rule ) {
					return null !== Rule_Types::get( $rule['type'] );
				}
			)
		);
		// Rule types register on init; a list read before then may be incomplete.
		if ( did_action( 'kayce_dr_register' ) ) {
			$this->active_cache = $rules;
		}
		return $rules;
	}

	/**
	 * Whether a rule's filter selects a product.
	 *
	 * @param array       $rule    Rule.
	 * @param \WC_Product $product Product or variation.
	 * @return bool
	 */
	public function matches_product( array $rule, $product ) {
		if ( ! $product instanceof \WC_Product ) {
			return false;
		}

		$filter    = $rule['filter'];
		$id        = $product->get_id();
		$parent_id = $product->get_parent_id() ? $product->get_parent_id() : $id;
		$ids       = array_unique( array( $id, $parent_id ) );

		if ( ! empty( $filter['exclude_sale'] ) && $product->is_on_sale( 'edit' ) ) {
			return false;
		}
		if ( array_intersect( $ids, $filter['exclude_products'] ) ) {
			return false;
		}

		$needs_terms = ! empty( $filter['exclude_categories'] ) || 'categories' === $filter['scope'];
		$terms       = $needs_terms ? wc_get_product_cat_ids( $parent_id ) : array();

		if ( array_intersect( $terms, $filter['exclude_categories'] ) ) {
			return false;
		}

		switch ( $filter['scope'] ) {
			case 'products':
				$match = (bool) array_intersect( $ids, $filter['products'] );
				break;
			case 'categories':
				$match = (bool) array_intersect( $terms, $filter['categories'] );
				break;
			case 'tags':
				$match = (bool) array_intersect( wc_get_product_term_ids( $parent_id, 'product_tag' ), $filter['tags'] );
				break;
			case 'brands':
				$match = (bool) array_intersect( wc_get_product_term_ids( $parent_id, 'product_brand' ), $filter['brands'] );
				break;
			case 'attributes':
				$match = (bool) array_intersect( $this->attribute_term_ids( $product ), $filter['attributes'] );
				break;
			default:
				$match = true;
		}

		/**
		 * Whether a rule applies to a product.
		 *
		 * @param bool        $match   Result so far.
		 * @param array       $rule    Rule.
		 * @param \WC_Product $product Product.
		 */
		return (bool) apply_filters( 'kayce_dr_rule_matches_product', $match, $rule, $product );
	}

	/**
	 * Attribute value term IDs a product carries. A variation counts only the
	 * values it is set to (the red shirt is not the blue one); an attribute it
	 * leaves as "Any" counts every value the parent offers.
	 *
	 * @param \WC_Product $product Product or variation.
	 * @return int[]
	 */
	public function attribute_term_ids( $product ) {
		$parent = $product->get_parent_id() ? wc_get_product( $product->get_parent_id() ) : $product;
		if ( ! $parent ) {
			return array();
		}
		$chosen = $product->is_type( 'variation' ) ? $product->get_attributes() : array();
		$ids    = array();
		foreach ( $parent->get_attributes() as $taxonomy => $attribute ) {
			if ( ! $attribute instanceof \WC_Product_Attribute || ! $attribute->is_taxonomy() ) {
				continue;
			}
			if ( ! empty( $chosen[ $taxonomy ] ) ) {
				$term = get_term_by( 'slug', $chosen[ $taxonomy ], $taxonomy );
				if ( $term ) {
					$ids[] = (int) $term->term_id;
				}
				continue;
			}
			$ids = array_merge( $ids, array_map( 'intval', $attribute->get_options() ) );
		}
		return array_values( array_unique( $ids ) );
	}

	/**
	 * Whether every condition on a rule holds. Unknown conditions fail.
	 *
	 * @param array $rule    Rule.
	 * @param array $context { cart, product, user_id }.
	 * @return bool
	 */
	public function conditions_met( array $rule, array $context ) {
		$context = array_merge(
			array(
				'cart'    => null,
				'product' => null,
				'user_id' => get_current_user_id(),
			),
			$context
		);

		foreach ( $rule['conditions'] as $config ) {
			$condition = Conditions::get( $config['type'] );
			if ( ! $condition || ! $condition->matches( $config, $context ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Pick one price out of the candidates competing for an item.
	 *
	 * @param array[] $candidates List of { rule: array, price: float }.
	 * @param float   $base       Price before rules.
	 * @param array   $context    Item context.
	 * @return array|null Winning candidate.
	 */
	public function resolve( array $candidates, $base, array $context ) {
		if ( ! $candidates ) {
			return null;
		}

		/**
		 * Resolve competing rules with a custom strategy. Return a candidate
		 * (or null for "no discount") to override; leave false for the default.
		 *
		 * @param array|null|false $winner     False = not handled.
		 * @param array[]          $candidates Candidates in rule priority order.
		 * @param float            $base       Price before rules.
		 * @param string           $strategy   Strategy setting.
		 * @param array            $context    Item context.
		 */
		$winner = apply_filters( 'kayce_dr_resolve_price', false, $candidates, $base, Settings::get( 'strategy' ), $context );
		if ( false !== $winner ) {
			return $winner;
		}

		// Best price for the customer; ties go to the higher-priority rule.
		$best = $candidates[0];
		foreach ( $candidates as $candidate ) {
			if ( $candidate['price'] < $best['price'] ) {
				$best = $candidate;
			}
		}
		return $best;
	}

	/**
	 * The quantity-1 price shown in the catalog.
	 *
	 * @param \WC_Product $product Product or variation.
	 * @return array|null { price, base, rule } or null when no rule lowers the price.
	 */
	public function catalog_price( $product ) {
		if ( ! $product instanceof \WC_Product ) {
			return null;
		}

		$key = $product->get_id();
		if ( array_key_exists( $key, $this->catalog_cache ) ) {
			return $this->catalog_cache[ $key ];
		}

		// A cart line's product already carries the discounted price; use its original.
		$base   = $this->prices->contains( $product ) ? $this->prices[ $product ]['base'] : $product->get_price( 'edit' );
		$result = null;

		if ( '' !== $base && null !== $base ) {
			$base       = (float) $base;
			$cart       = function_exists( 'WC' ) && WC()->cart ? WC()->cart : null;
			$candidates = array();

			foreach ( $this->active_rules() as $rule ) {
				if ( ! $this->matches_product( $rule, $product ) || ! $this->conditions_met( $rule, array( 'product' => $product, 'cart' => $cart ) ) ) {
					continue;
				}
				$price = Rule_Types::get( $rule['type'] )->catalog_price( $base, $rule, $product );
				if ( null !== $price && $price < $base ) {
					$candidates[] = array(
						'rule'    => $rule,
						'price'   => (float) $price,
						'context' => array(
							'product'  => $product,
							'quantity' => 1,
							'catalog'  => true,
						),
					);
				}
			}

			$winner = $this->resolve( $candidates, $base, array( 'product' => $product, 'quantity' => 1 ) );
			if ( $winner ) {
				$result = array(
					'price' => $winner['price'],
					'base'  => $base,
					'rule'  => $winner['rule'],
				);
			}
		}

		/**
		 * Filter the catalog price result.
		 *
		 * @param array|null  $result  { price, base, rule } or null.
		 * @param \WC_Product $product Product.
		 */
		$this->catalog_cache[ $key ] = apply_filters( 'kayce_dr_catalog_price', $result, $product );
		return $this->catalog_cache[ $key ];
	}

	/**
	 * Rules with quantity tiers that apply to a product, for pricing tables.
	 *
	 * @param \WC_Product $product Product.
	 * @return array[] Rules.
	 */
	public function tiered_rules_for( $product ) {
		$cart  = function_exists( 'WC' ) && WC()->cart ? WC()->cart : null;
		$rules = array();
		foreach ( $this->active_rules() as $rule ) {
			$tiers = Rule_Types::get( $rule['type'] )->tiers( $rule );
			if ( ! $tiers ) {
				continue;
			}
			$applies = $this->matches_product( $rule, $product );

			// A variable product shows the table when any variation is covered.
			if ( ! $applies && $product->is_type( 'variable' ) ) {
				foreach ( $product->get_children() as $child_id ) {
					$child = wc_get_product( $child_id );
					if ( $child && $this->matches_product( $rule, $child ) ) {
						$applies = true;
						break;
					}
				}
			}

			if ( $applies && $this->conditions_met( $rule, array( 'product' => $product, 'cart' => $cart ) ) ) {
				$rules[] = $rule;
			}
		}
		return $rules;
	}

	/**
	 * Apply rules to every cart line. Safe to call repeatedly.
	 *
	 * @param \WC_Cart $cart Cart.
	 */
	public function calculate_cart( $cart ) {
		$items = $cart->get_cart();
		$bases = array();

		// 1. Every line back to its pre-discount price.
		foreach ( $items as $key => $item ) {
			unset( $cart->cart_contents[ $key ]['kayce_dr'] );

			$product = isset( $item['data'] ) ? $item['data'] : null;
			if ( ! $product instanceof \WC_Product ) {
				continue;
			}

			/**
			 * Leave a cart line untouched (bundle children, free gifts, ...).
			 *
			 * @param bool   $skip Whether to skip.
			 * @param array  $item Cart item.
			 * @param string $key  Cart item key.
			 */
			if ( apply_filters( 'kayce_dr_skip_cart_item', false, $item, $key ) ) {
				continue;
			}

			$current = (float) $product->get_price( 'edit' );
			if ( $this->prices->contains( $product ) ) {
				$known = $this->prices[ $product ];
				// Restore only if nobody else changed the price since we set it.
				$base = abs( $current - $known['applied'] ) < 0.000001 ? $known['base'] : $current;
			} else {
				$base = $current;
			}

			$product->set_price( $base );
			$this->prices[ $product ] = array(
				'base'    => $base,
				'applied' => $base,
			);
			$bases[ $key ] = $base;
		}

		// 2. Which lines each rule matches, and the quantity it counts.
		$rules    = array();
		$matching = array();
		foreach ( $this->active_rules() as $rule ) {
			if ( ! $this->conditions_met( $rule, array( 'cart' => $cart ) ) ) {
				continue;
			}
			$keys = array();
			foreach ( $bases as $key => $base ) {
				if ( $this->matches_product( $rule, $items[ $key ]['data'] ) ) {
					$keys[] = $key;
				}
			}
			if ( $keys ) {
				$rules[ $rule['id'] ]    = $rule;
				$matching[ $rule['id'] ] = $keys;
			}
		}

		// 3. Line prices.
		foreach ( $bases as $key => $base ) {
			$item       = $items[ $key ];
			$candidates = array();

			foreach ( $rules as $rule_id => $rule ) {
				if ( ! in_array( $key, $matching[ $rule_id ], true ) ) {
					continue;
				}
				$type     = Rule_Types::get( $rule['type'] );
				$quantity = $this->counted_quantity( $type->count_mode( $rule ), $key, $matching[ $rule_id ], $items );
				$context  = array(
					'quantity'  => $quantity,
					'product'   => $item['data'],
					'cart_item' => $item,
				);
				$price    = $type->item_price( $base, $rule, $context );
				if ( null !== $price && $price < $base ) {
					$candidates[] = array(
						'rule'    => $rule,
						'price'   => (float) $price,
						'context' => $context,
					);
				}
			}

			$winner = $this->resolve( $candidates, $base, array( 'product' => $item['data'], 'cart_item' => $item, 'quantity' => $item['quantity'] ) );
			if ( ! $winner ) {
				continue;
			}

			$this->set_line_price( $cart, $key, $winner['price'], $winner['rule'] );
		}

		// 4. Cart-level rule types.
		foreach ( $rules as $rule_id => $rule ) {
			Rule_Types::get( $rule['type'] )->apply_to_cart( $rule, $cart, $matching[ $rule_id ] );
		}

		/**
		 * Fires after rules are applied to the cart.
		 *
		 * @param \WC_Cart $cart   Cart.
		 * @param Engine   $engine This engine.
		 */
		do_action( 'kayce_dr_after_calculate', $cart, $this );
	}

	/**
	 * Set a cart line's unit price on behalf of a rule.
	 *
	 * Cart-level rule types (buy X get Y, free gifts) call this from
	 * apply_to_cart() so the original price stays known: repeated
	 * calculations never compound, and the cart shows the saving.
	 *
	 * @param \WC_Cart $cart  Cart.
	 * @param string   $key   Cart item key.
	 * @param float    $price New unit price.
	 * @param array    $rule  Rule responsible.
	 */
	public function set_line_price( $cart, $key, $price, array $rule ) {
		if ( empty( $cart->cart_contents[ $key ]['data'] ) ) {
			return;
		}
		$product = $cart->cart_contents[ $key ]['data'];
		$base    = $this->base_price( $product );
		$price   = max( 0.0, (float) $price );

		$product->set_price( $price );
		$this->prices[ $product ] = array(
			'base'    => $base,
			'applied' => $price,
		);
		$cart->cart_contents[ $key ]['kayce_dr'] = array(
			'rule_id' => $rule['id'],
			'base'    => $base,
			'price'   => $price,
		);
	}

	/**
	 * A product's price before any rule, even when it is a cart line this
	 * engine has already discounted.
	 *
	 * @param \WC_Product $product Product.
	 * @return float
	 */
	public function base_price( $product ) {
		return $this->prices->contains( $product )
			? (float) $this->prices[ $product ]['base']
			: (float) $product->get_price( 'edit' );
	}

	/**
	 * Cart subtotal before rule discounts. Lines rules leave alone, like free
	 * gifts, do not count.
	 *
	 * @param \WC_Cart $cart Cart.
	 * @return float
	 */
	public function cart_subtotal( $cart ) {
		$total = 0.0;
		foreach ( $this->priced_items( $cart ) as $item ) {
			$total += $this->base_price( $item['data'] ) * (int) $item['quantity'];
		}
		return $total;
	}

	/**
	 * The next quantity tier that would beat a cart line's current price.
	 *
	 * @param \WC_Cart $cart Cart.
	 * @param string   $key  Cart item key.
	 * @return array|null { needed: int, tier: array }.
	 */
	public function next_tier( $cart, $key ) {
		$items = $this->priced_items( $cart );
		if ( ! isset( $items[ $key ] ) ) {
			return null;
		}

		$product = $items[ $key ]['data'];
		$base    = $this->base_price( $product );
		$current = (float) $product->get_price( 'edit' );
		$best    = null;

		foreach ( $this->active_rules() as $rule ) {
			$type  = Rule_Types::get( $rule['type'] );
			$tiers = $type->tiers( $rule );
			if ( ! $tiers || ! $this->matches_product( $rule, $product ) || ! $this->conditions_met( $rule, array( 'cart' => $cart ) ) ) {
				continue;
			}

			$keys = array();
			foreach ( $items as $other => $item ) {
				if ( $this->matches_product( $rule, $item['data'] ) ) {
					$keys[] = $other;
				}
			}
			$quantity = $this->counted_quantity( $type->count_mode( $rule ), $key, $keys, $items );

			foreach ( $tiers as $tier ) {
				if ( $tier['min'] <= $quantity ) {
					continue;
				}
				$price = Rule_Type::discount( $base, $tier['type'], $tier['value'] );
				if ( null === $price || $price >= $current - 0.000001 ) {
					continue;
				}
				$needed = $tier['min'] - $quantity;
				if ( ! $best || $needed < $best['needed'] ) {
					$best = array(
						'needed' => $needed,
						'tier'   => $tier,
					);
				}
				break;
			}
		}
		return $best;
	}

	/**
	 * Message for the first cart-level discount the cart can still qualify for.
	 *
	 * @param \WC_Cart $cart Cart.
	 * @return string Empty when there is none.
	 */
	public function cart_offer( $cart ) {
		$items = $this->priced_items( $cart );
		foreach ( $this->active_rules() as $rule ) {
			if ( ! $this->conditions_met( $rule, array( 'cart' => $cart ) ) ) {
				continue;
			}
			foreach ( $items as $item ) {
				if ( $this->matches_product( $rule, $item['data'] ) ) {
					$message = Rule_Types::get( $rule['type'] )->cart_offer( $rule, $cart );
					if ( '' !== $message ) {
						return $message;
					}
					break;
				}
			}
		}
		return '';
	}

	/**
	 * Cart lines rules can price.
	 *
	 * @param \WC_Cart $cart Cart.
	 * @return array[] Cart items by key.
	 */
	public function priced_items( $cart ) {
		$items = array();
		foreach ( $cart->get_cart() as $key => $item ) {
			if ( empty( $item['data'] ) || ! $item['data'] instanceof \WC_Product ) {
				continue;
			}
			/** This filter is documented in includes/class-engine.php */
			if ( ! apply_filters( 'kayce_dr_skip_cart_item', false, $item, $key ) ) {
				$items[ $key ] = $item;
			}
		}
		return $items;
	}

	/**
	 * The quantity a rule counts for one line.
	 *
	 * @param string   $mode     product | variation | rule.
	 * @param string   $key      Cart item key.
	 * @param string[] $keys     Keys the rule matches.
	 * @param array    $items    Cart items.
	 * @return int
	 */
	private function counted_quantity( $mode, $key, array $keys, array $items ) {
		if ( 'variation' === $mode ) {
			// Same variation in several lines (different meta) still counts together.
			$target = $items[ $key ]['data']->get_id();
		} elseif ( 'product' === $mode ) {
			$target = (int) $items[ $key ]['product_id'];
		} else {
			$target = null;
		}

		$total = 0;
		foreach ( $keys as $other ) {
			if ( null === $target
				|| ( 'variation' === $mode && $items[ $other ]['data']->get_id() === $target )
				|| ( 'product' === $mode && (int) $items[ $other ]['product_id'] === $target ) ) {
				$total += (int) $items[ $other ]['quantity'];
			}
		}
		return $total;
	}

	/**
	 * Drop per-request caches.
	 */
	public function flush() {
		$this->catalog_cache = array();
		$this->active_cache  = null;
		$this->repository->flush();
	}
}
