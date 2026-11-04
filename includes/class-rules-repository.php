<?php
/**
 * Rule storage.
 *
 * @package KayceDiscountRules
 */

namespace Kayce\DiscountRules;

defined( 'ABSPATH' ) || exit;

/**
 * Rules live in one ordered option. Stores rarely have more than a few dozen
 * rules, and the cart reads all of them on every calculation, so a single
 * autoloaded row is faster than a post type or a custom table.
 */
class Rules_Repository {

	const OPTION = 'kayce_dr_rules';

	/**
	 * Per-request cache.
	 *
	 * @var array|null
	 */
	private $cache = null;

	/**
	 * All rules in priority order (first = highest priority).
	 *
	 * @return array[]
	 */
	public function all() {
		if ( null === $this->cache ) {
			$stored      = get_option( self::OPTION, array() );
			$this->cache = is_array( $stored ) ? array_values( array_filter( $stored, 'is_array' ) ) : array();
		}
		return $this->cache;
	}

	/**
	 * Enabled rules only.
	 *
	 * @return array[]
	 */
	public function enabled() {
		return array_values(
			array_filter(
				$this->all(),
				static function ( $rule ) {
					return ! empty( $rule['enabled'] );
				}
			)
		);
	}

	/**
	 * Find one rule.
	 *
	 * @param string $id Rule ID.
	 * @return array|null
	 */
	public function find( $id ) {
		foreach ( $this->all() as $rule ) {
			if ( $rule['id'] === $id ) {
				return $rule;
			}
		}
		return null;
	}

	/**
	 * Replace the whole list.
	 *
	 * @param array $raw_rules Unsanitized rules in priority order.
	 * @return array[] Saved rules.
	 */
	public function save_all( array $raw_rules ) {
		$clean = array();
		$seen  = array();
		foreach ( array_values( $raw_rules ) as $raw ) {
			if ( ! is_array( $raw ) ) {
				continue;
			}
			$rule = self::sanitize_rule( $raw );
			if ( isset( $seen[ $rule['id'] ] ) ) {
				$rule['id'] = self::new_id();
			}
			$seen[ $rule['id'] ] = true;
			$clean[]             = $rule;
		}

		update_option( self::OPTION, $clean, true );
		$this->cache = null;

		/**
		 * Fires after the rule list is saved.
		 *
		 * @param array[] $clean Saved rules.
		 */
		do_action( 'kayce_dr_rules_saved', $clean );

		return $this->all();
	}

	/**
	 * Drop the cache.
	 */
	public function flush() {
		$this->cache = null;
	}

	/**
	 * A fresh rule ID.
	 *
	 * @return string
	 */
	public static function new_id() {
		return 'r' . strtolower( wp_generate_password( 10, false, false ) );
	}

	/**
	 * Sanitize one rule.
	 *
	 * A rule whose type or condition belongs to an inactive add-on is kept
	 * as-is (scalars sanitized), so saving in the free plugin never destroys
	 * Pro rules. The engine does not apply such rules.
	 *
	 * @param array $raw Unsanitized rule.
	 * @return array
	 */
	public static function sanitize_rule( array $raw ) {
		$id   = isset( $raw['id'] ) ? sanitize_key( $raw['id'] ) : '';
		$type = isset( $raw['type'] ) ? sanitize_key( $raw['type'] ) : 'product';

		$filter = isset( $raw['filter'] ) && is_array( $raw['filter'] ) ? $raw['filter'] : array();
		$scope  = isset( $filter['scope'] ) && in_array( $filter['scope'], array( 'all', 'products', 'categories', 'tags', 'brands', 'attributes' ), true ) ? $filter['scope'] : 'all';

		$handler = Rule_Types::get( $type );
		$config  = isset( $raw['config'] ) && is_array( $raw['config'] ) ? $raw['config'] : array();
		$config  = $handler ? $handler->sanitize_config( $config ) : self::sanitize_deep( $config );

		$conditions = array();
		if ( isset( $raw['conditions'] ) && is_array( $raw['conditions'] ) ) {
			foreach ( $raw['conditions'] as $condition ) {
				if ( ! is_array( $condition ) || empty( $condition['type'] ) ) {
					continue;
				}
				$ctype     = sanitize_key( $condition['type'] );
				$chandler  = Conditions::get( $ctype );
				$cconfig   = $chandler ? $chandler->sanitize( $condition ) : self::sanitize_deep( $condition );
				$cconfig['type'] = $ctype;
				$conditions[]    = $cconfig;
			}
		}

		return array(
			'id'         => '' !== $id ? $id : self::new_id(),
			'title'      => isset( $raw['title'] ) ? sanitize_text_field( $raw['title'] ) : '',
			'enabled'    => ! empty( $raw['enabled'] ),
			'type'       => $type,
			'filter'     => array(
				'scope'              => $scope,
				'products'           => self::ids( $filter, 'products' ),
				'categories'         => self::ids( $filter, 'categories' ),
				'tags'               => self::ids( $filter, 'tags' ),
				'brands'             => self::ids( $filter, 'brands' ),
				'attributes'         => self::ids( $filter, 'attributes' ),
				'exclude_products'   => self::ids( $filter, 'exclude_products' ),
				'exclude_categories' => self::ids( $filter, 'exclude_categories' ),
				'exclude_sale'       => ! empty( $filter['exclude_sale'] ),
			),
			'config'     => $config,
			'conditions' => $conditions,
			'badge'      => ! isset( $raw['badge'] ) || ! empty( $raw['badge'] ),
			'label'      => isset( $raw['label'] ) ? sanitize_text_field( $raw['label'] ) : '',
		);
	}

	/**
	 * A list of positive integer IDs.
	 *
	 * @param array  $source Array to read from.
	 * @param string $key    Key holding the IDs.
	 * @return int[]
	 */
	private static function ids( array $source, $key ) {
		if ( empty( $source[ $key ] ) || ! is_array( $source[ $key ] ) ) {
			return array();
		}
		return array_values( array_unique( array_filter( array_map( 'absint', $source[ $key ] ) ) ) );
	}

	/**
	 * Sanitize an arbitrary nested array of scalars.
	 *
	 * @param mixed $value Value.
	 * @return mixed
	 */
	public static function sanitize_deep( $value ) {
		if ( is_array( $value ) ) {
			$out = array();
			foreach ( $value as $k => $v ) {
				$out[ is_int( $k ) ? $k : sanitize_key( $k ) ] = self::sanitize_deep( $v );
			}
			return $out;
		}
		if ( is_bool( $value ) || is_int( $value ) || is_float( $value ) ) {
			return $value;
		}
		return sanitize_text_field( (string) $value );
	}
}
