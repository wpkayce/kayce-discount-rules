<?php
/**
 * Rule usage statistics.
 *
 * @package KayceDiscountRules
 */

namespace Kayce\DiscountRules;

defined( 'ABSPATH' ) || exit;

/**
 * Orders and customer savings per rule over the last 30 days, read from the
 * order line meta the cart writes. Order items live in the same tables with
 * and without HPOS, so one query covers both.
 */
class Stats {

	const TRANSIENT = 'kayce_dr_stats';
	const DAYS      = 30;
	const MAX       = 5000;

	/**
	 * Hooks.
	 */
	public function register() {
		add_action( 'woocommerce_new_order', array( __CLASS__, 'flush' ) );
		add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'flush' ) );
	}

	/**
	 * Drop the cache.
	 */
	public static function flush() {
		delete_transient( self::TRANSIENT );
	}

	/**
	 * Stats, cached for an hour.
	 *
	 * @return array { days, orders, savings, rules: { rule_id: { orders, savings } } }
	 */
	public static function get() {
		$cached = get_transient( self::TRANSIENT );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$stats = array(
			'days'    => self::DAYS,
			'orders'  => 0,
			'savings' => 0.0,
			'rules'   => new \stdClass(),
		);

		$order_ids = wc_get_orders(
			array(
				'status'       => array_map( 'wc_clean', wc_get_is_paid_statuses() ),
				'date_created' => '>' . ( time() - self::DAYS * DAY_IN_SECONDS ),
				'limit'        => self::MAX,
				'return'       => 'ids',
				'type'         => 'shop_order',
			)
		);
		$order_ids = array_filter( array_map( 'absint', (array) $order_ids ) );

		if ( $order_ids ) {
			global $wpdb;
			$placeholders = implode( ',', array_fill( 0, count( $order_ids ), '%d' ) );

			// phpcs:disable WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- Placeholders are generated above; result is cached in a transient.
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT rid.meta_value AS rule_id,
						COUNT( DISTINCT i.order_id ) AS orders,
						SUM( ( CAST( op.meta_value AS DECIMAL(19,4) ) - CAST( COALESCE( pp.meta_value, op.meta_value ) AS DECIMAL(19,4) ) ) * CAST( q.meta_value AS DECIMAL(19,4) ) ) AS savings
					FROM {$wpdb->prefix}woocommerce_order_items i
					INNER JOIN {$wpdb->prefix}woocommerce_order_itemmeta rid ON rid.order_item_id = i.order_item_id AND rid.meta_key = '_kayce_dr_rule_id'
					INNER JOIN {$wpdb->prefix}woocommerce_order_itemmeta op ON op.order_item_id = i.order_item_id AND op.meta_key = '_kayce_dr_original_price'
					LEFT JOIN {$wpdb->prefix}woocommerce_order_itemmeta pp ON pp.order_item_id = i.order_item_id AND pp.meta_key = '_kayce_dr_price'
					INNER JOIN {$wpdb->prefix}woocommerce_order_itemmeta q ON q.order_item_id = i.order_item_id AND q.meta_key = '_qty'
					WHERE i.order_id IN ( $placeholders )
					GROUP BY rid.meta_value",
					$order_ids
				)
			);
			$total_orders = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT( DISTINCT i.order_id )
					FROM {$wpdb->prefix}woocommerce_order_items i
					INNER JOIN {$wpdb->prefix}woocommerce_order_itemmeta rid ON rid.order_item_id = i.order_item_id AND rid.meta_key = '_kayce_dr_rule_id'
					WHERE i.order_id IN ( $placeholders )",
					$order_ids
				)
			);
			// phpcs:enable

			$rules = array();
			foreach ( (array) $rows as $row ) {
				$rules[ sanitize_key( $row->rule_id ) ] = array(
					'orders'  => (int) $row->orders,
					'savings' => round( (float) $row->savings, wc_get_price_decimals() ),
				);
				$stats['savings']                      += (float) $row->savings;
			}
			$stats['orders']  = $total_orders;
			$stats['savings'] = round( $stats['savings'], wc_get_price_decimals() );
			$stats['rules']   = $rules ? $rules : new \stdClass();
		}

		set_transient( self::TRANSIENT, $stats, HOUR_IN_SECONDS );
		return $stats;
	}
}
