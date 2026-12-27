<?php
/**
 * Engine, cart, display and REST tests against the wpkayce Local site.
 *
 * Creates real products and an order, restores the rule and settings
 * options, and deletes everything it made at the end.
 *
 * php -d mysqli.default_socket=<wpkayce socket> tests/engine.php
 */

$_SERVER['SERVER_NAME'] = 'localhost';
require dirname( __DIR__, 4 ) . '/wp-load.php';

use Kayce\DiscountRules\Rules_Repository;
use Kayce\DiscountRules\Settings;
use Kayce\DiscountRules\Condition;
use Kayce\DiscountRules\Conditions;

$siteurl = get_option( 'siteurl' );
if ( false === strpos( $siteurl, 'wpkayce.local' ) ) {
	fwrite( STDERR, "ABORT: expected the wpkayce site, got {$siteurl}\n" );
	exit( 1 );
}
if ( ! function_exists( 'kayce_dr_engine' ) ) {
	fwrite( STDERR, "ABORT: plugin not active\n" );
	exit( 1 );
}
echo "site: {$siteurl}\n";

$pass = 0;
$fail = 0;
function check( $label, $got, $want = true ) {
	global $pass, $fail;
	$ok = is_float( $want ) ? abs( (float) $got - $want ) < 0.0001 : $got === $want;
	$ok ? $pass++ : $fail++;
	printf( "  %s %-60s %s\n", $ok ? 'ok  ' : 'FAIL', $label, $ok ? '' : '(got ' . var_export( $got, true ) . ', want ' . var_export( $want, true ) . ')' );
}

$saved_rules    = get_option( Rules_Repository::OPTION, null );
$saved_settings = get_option( Settings::OPTION, null );
$made_posts     = array();
$made_terms     = array();
$made_orders    = array();

$engine = kayce_dr_engine();
$repo   = $engine->repository();

function set_rules( array $rules ) {
	kayce_dr_engine()->repository()->save_all( $rules );
	kayce_dr_engine()->flush();
}
function rule( array $over ) {
	return array_replace_recursive(
		array(
			'title'   => 'test',
			'enabled' => true,
			'type'    => 'product',
			'filter'  => array( 'scope' => 'all' ),
			'config'  => array(),
			'badge'   => true,
		),
		$over
	);
}

try {
	// ---- fixtures ---------------------------------------------------------
	$cat1         = wp_insert_term( 'KDR Test Cat 1 ' . wp_rand(), 'product_cat' );
	$cat2         = wp_insert_term( 'KDR Test Cat 2 ' . wp_rand(), 'product_cat' );
	$made_terms[] = $cat1['term_id'];
	$made_terms[] = $cat2['term_id'];

	$mk = function ( $name, $price, $cat, $sale = '' ) use ( &$made_posts ) {
		$p = new WC_Product_Simple();
		$p->set_name( $name );
		$p->set_regular_price( (string) $price );
		if ( '' !== $sale ) {
			$p->set_sale_price( (string) $sale );
		}
		$p->set_category_ids( array( $cat ) );
		$p->save();
		$made_posts[] = $p->get_id();
		return wc_get_product( $p->get_id() );
	};

	$a    = $mk( 'KDR A', 100, $cat1['term_id'] );
	$b    = $mk( 'KDR B', 50, $cat2['term_id'] );
	$sale = $mk( 'KDR Sale', 80, $cat1['term_id'], 60 );

	$attr = new WC_Product_Attribute();
	$attr->set_name( 'Size' );
	$attr->set_options( array( 'S', 'L' ) );
	$attr->set_visible( true );
	$attr->set_variation( true );
	$var = new WC_Product_Variable();
	$var->set_name( 'KDR Var' );
	$var->set_attributes( array( $attr ) );
	$var->set_category_ids( array( $cat1['term_id'] ) );
	$var->save();
	$made_posts[] = $var->get_id();
	$vids         = array();
	foreach ( array( 'S' => 20, 'L' => 30 ) as $size => $price ) {
		$v = new WC_Product_Variation();
		$v->set_parent_id( $var->get_id() );
		$v->set_attributes( array( 'size' => $size ) );
		$v->set_regular_price( (string) $price );
		$v->save();
		$vids[ $size ] = $v->get_id();
		$made_posts[]  = $v->get_id();
	}
	WC_Product_Variable::sync( $var->get_id() );
	$var = wc_get_product( $var->get_id() );

	Settings::save( Settings::defaults() );

	// ---- sanitizing -------------------------------------------------------
	echo "\nSANITIZE\n";
	$r = Rules_Repository::sanitize_rule(
		array(
			'title'  => '<b>Hi</b>',
			'type'   => 'bulk',
			'filter' => array( 'scope' => 'bogus', 'products' => array( '3', 'x', 3 ) ),
			'config' => array(
				'count' => 'nope',
				'tiers' => array(
					array( 'min' => 10, 'max' => 0, 'type' => 'percent', 'value' => '20' ),
					array( 'min' => 0, 'max' => 4, 'type' => 'evil', 'value' => -5 ),
				),
			),
		)
	);
	check( 'title stripped', $r['title'], 'Hi' );
	check( 'bad scope -> all', $r['filter']['scope'], 'all' );
	check( 'ids deduped + cast', $r['filter']['products'], array( 3 ) );
	check( 'bad count -> product', $r['config']['count'], 'product' );
	check( 'tiers sorted by min', $r['config']['tiers'][0]['min'], 1 );
	check( 'bad discount type -> percent', $r['config']['tiers'][0]['type'], 'percent' );
	check( 'negative value clamped', $r['config']['tiers'][0]['value'], 0.0 );
	check( 'id generated', 1 === preg_match( '/^r[a-z0-9]{10}$/', $r['id'] ) );

	$kept = Rules_Repository::sanitize_rule( array( 'type' => 'zz_unknown', 'config' => array( 'buy' => 2, 'get' => '<i>1</i>' ) ) );
	check( 'unknown type config kept', $kept['config']['buy'], 2 );
	check( 'unknown type config sanitized', $kept['config']['get'], '1' );

	// ---- catalog ----------------------------------------------------------
	echo "\nCATALOG\n";
	set_rules(
		array(
			rule( array( 'id' => 'cat10', 'filter' => array( 'scope' => 'categories', 'categories' => array( $cat1['term_id'] ) ), 'config' => array( 'type' => 'percent', 'value' => 10 ) ) ),
			rule(
				array(
					'id'     => 'bulk',
					'type'   => 'bulk',
					'config' => array(
						'count' => 'product',
						'tiers' => array(
							array( 'min' => 5, 'max' => 9, 'type' => 'percent', 'value' => 20 ),
							array( 'min' => 10, 'max' => 0, 'type' => 'fixed_price', 'value' => 5 ),
						),
					),
				)
			),
		)
	);
	$ca = $engine->catalog_price( $a );
	check( 'A in cat1: 10% off -> 90', $ca['price'], 90.0 );
	check( 'B: bulk starts at 5 -> no catalog price', $engine->catalog_price( $b ), null );
	check( 'A price html has <del>', false !== strpos( $a->get_price_html(), '<del' ) );
	check( 'B price html untouched', false === strpos( $b->get_price_html(), '<del' ) );
	check( 'A counts as on sale', $a->is_on_sale() );
	check( 'B not on sale', $b->is_on_sale(), false );
	$flash = apply_filters( 'woocommerce_sale_flash', '<span class="onsale">Sale!</span>', get_post( $a->get_id() ), $a );
	check( 'badge shows -10%', false !== strpos( $flash, '-10%' ) );
	$vhtml = $var->get_price_html();
	check( 'variable range discounted (18 – 27)', false !== strpos( $vhtml, '18' ) && false !== strpos( $vhtml, '27' ) );
	check( 'variable on sale', $var->is_on_sale() );

	$table = do_shortcode( '[kayce_discount_table product="' . $b->get_id() . '"]' );
	check( 'table renders two tiers', 2 === substr_count( $table, '<tr data-min' ) );
	check( 'table shows 10+', false !== strpos( $table, '10+' ) );
	check( 'table unit price 40 for 20% off 50', false !== strpos( $table, '40' ) );

	Settings::save( array_merge( Settings::all(), array( 'show_badge' => false ) ) );
	$engine->flush();
	$a2 = wc_get_product( $a->get_id() );
	check( 'badge off -> not on sale', ( new Kayce\DiscountRules\Display( $engine ) )->is_on_sale( false, $a2 ), false );
	Settings::save( Settings::defaults() );

	// ---- cart -------------------------------------------------------------
	echo "\nCART\n";
	wc_load_cart();
	$cart = WC()->cart;
	$cart->empty_cart();

	$ka = $cart->add_to_cart( $a->get_id(), 1 );
	$cart->calculate_totals();
	check( 'A x1 -> 90 (category rule)', (float) $cart->get_cart()[ $ka ]['data']->get_price(), 90.0 );
	$cart->calculate_totals();
	$cart->calculate_totals();
	check( 'no compounding after 3 recalcs', (float) $cart->get_cart()[ $ka ]['data']->get_price(), 90.0 );

	$cart->set_quantity( $ka, 5 );
	check( 'A x5 -> 80 (bulk 20% beats 10%)', (float) $cart->get_cart()[ $ka ]['data']->get_price(), 80.0 );
	check( 'cart item records rule', $cart->get_cart()[ $ka ]['kayce_dr']['rule_id'], 'bulk' );

	$kb = $cart->add_to_cart( $b->get_id(), 10 );
	$cart->calculate_totals();
	check( 'B x10 -> fixed price 5', (float) $cart->get_cart()[ $kb ]['data']->get_price(), 5.0 );
	check( 'subtotal 5*80 + 10*5 = 450', (float) $cart->get_subtotal(), 450.0 );
	check( 'savings 100 + 450 = 550', Kayce\DiscountRules\Cart::savings( $cart ), 550.0 );

	$cart->set_quantity( $ka, 1 );
	check( 'A back to x1 -> 90', (float) $cart->get_cart()[ $ka ]['data']->get_price(), 90.0 );

	$html = apply_filters( 'woocommerce_cart_item_price', 'X', $cart->get_cart()[ $ka ], $ka );
	check( 'cart line strikes 100', false !== strpos( $html, '<del' ) && false !== strpos( $html, '100' ) );

	// Order line meta.
	$order         = wc_create_order();
	$made_orders[] = $order->get_id();
	WC()->checkout()->create_order_line_items( $order, $cart );
	$order->save();
	$metas = array();
	foreach ( $order->get_items() as $item ) {
		$metas[ $item->get_product_id() ] = $item->get_meta( '_kayce_dr_rule_id' );
	}
	check( 'order line A rule meta', $metas[ $a->get_id() ], 'cat10' );
	check( 'order line B rule meta', $metas[ $b->get_id() ], 'bulk' );
	foreach ( $order->get_items() as $item ) {
		if ( $item->get_product_id() === $b->get_id() ) {
			check( 'order line stores discounted price', (float) $item->get_meta( '_kayce_dr_price' ), 5.0 );
		}
	}

	// Stats: 1x A saves 10, 10x B saves 450.
	$order->set_status( 'processing' );
	$order->save();
	Kayce\DiscountRules\Stats::flush();
	$stats = Kayce\DiscountRules\Stats::get();
	check( 'stats: cat10 saved 10', (float) $stats['rules']['cat10']['savings'], 10.0 );
	check( 'stats: bulk saved 450', (float) $stats['rules']['bulk']['savings'], 450.0 );
	check( 'stats: order counted', $stats['orders'] >= 1 );

	// Variations counted together per product.
	$cart->empty_cart();
	$k1 = $cart->add_to_cart( $var->get_id(), 3, $vids['S'], array( 'attribute_size' => 'S' ) );
	$k2 = $cart->add_to_cart( $var->get_id(), 2, $vids['L'], array( 'attribute_size' => 'L' ) );
	$cart->calculate_totals();
	check( 'variations 3+2 = 5 -> S at 16', (float) $cart->get_cart()[ $k1 ]['data']->get_price(), 16.0 );
	check( 'variations 3+2 = 5 -> L at 24', (float) $cart->get_cart()[ $k2 ]['data']->get_price(), 24.0 );

	// Per-variation counting.
	$rules                         = $repo->all();
	$rules[1]['config']['count']   = 'variation';
	set_rules( $rules );
	$cart->calculate_totals();
	check( 'per-variation: S x3 -> 10% only = 18', (float) $cart->get_cart()[ $k1 ]['data']->get_price(), 18.0 );

	// Mix and match across the rule.
	$rules[1]['config']['count'] = 'rule';
	set_rules( $rules );
	$cart->empty_cart();
	$ka = $cart->add_to_cart( $a->get_id(), 2 );
	$kb = $cart->add_to_cart( $b->get_id(), 3 );
	$cart->calculate_totals();
	check( 'mix: A2 + B3 = 5 -> B at 40', (float) $cart->get_cart()[ $kb ]['data']->get_price(), 40.0 );
	check( 'mix: A at 80', (float) $cart->get_cart()[ $ka ]['data']->get_price(), 80.0 );

	// Exclusions.
	echo "\nEXCLUSIONS\n";
	set_rules(
		array(
			rule(
				array(
					'id'     => 'all20',
					'filter' => array( 'scope' => 'all', 'exclude_sale' => true, 'exclude_products' => array( $b->get_id() ) ),
					'config' => array( 'type' => 'percent', 'value' => 20 ),
				)
			),
		)
	);
	check( 'excluded product skipped', $engine->catalog_price( wc_get_product( $b->get_id() ) ), null );
	check( 'on-sale product skipped', $engine->catalog_price( wc_get_product( $sale->get_id() ) ), null );
	check( 'other product discounted', $engine->catalog_price( wc_get_product( $a->get_id() ) )['price'], 80.0 );

	set_rules( array( rule( array( 'id' => 'ex', 'filter' => array( 'exclude_categories' => array( $cat1['term_id'] ) ), 'config' => array( 'type' => 'fixed', 'value' => 5 ) ) ) ) );
	check( 'excluded category skipped', $engine->catalog_price( wc_get_product( $a->get_id() ) ), null );
	check( 'fixed 5 off B -> 45', $engine->catalog_price( wc_get_product( $b->get_id() ) )['price'], 45.0 );

	// Disabled rule and fail-closed conditions / types.
	echo "\nFAIL CLOSED\n";
	set_rules( array( rule( array( 'enabled' => false, 'config' => array( 'type' => 'percent', 'value' => 50 ) ) ) ) );
	check( 'disabled rule ignored', $engine->catalog_price( wc_get_product( $b->get_id() ) ), null );

	set_rules( array( rule( array( 'config' => array( 'type' => 'percent', 'value' => 50 ), 'conditions' => array( array( 'type' => 'zz_condition', 'min' => 100 ) ) ) ) ) );
	check( 'unknown condition -> not applied', $engine->catalog_price( wc_get_product( $b->get_id() ) ), null );
	check( 'unknown condition preserved', $repo->all()[0]['conditions'][0]['type'], 'zz_condition' );

	Conditions::register(
		new class() extends Condition {
			public function id() {
				return 'zz_condition';
			}
			public function label() {
				return 'Subtotal';
			}
			public function matches( array $config, array $context ) {
				return true;
			}
		}
	);
	$engine->flush();
	check( 'registered condition -> applied', $engine->catalog_price( wc_get_product( $b->get_id() ) )['price'], 25.0 );

	set_rules( array( rule( array( 'type' => 'zz_unknown', 'config' => array( 'buy' => 1 ) ) ) ) );
	check( 'unknown type -> not applied', $engine->catalog_price( wc_get_product( $b->get_id() ) ), null );
	check( 'unknown type survives save', $repo->all()[0]['type'], 'zz_unknown' );

	// Strategy override seam.
	set_rules(
		array(
			rule( array( 'id' => 'p10', 'config' => array( 'type' => 'percent', 'value' => 10 ) ) ),
			rule( array( 'id' => 'p30', 'config' => array( 'type' => 'percent', 'value' => 30 ) ) ),
		)
	);
	check( 'best price wins (30%)', $engine->catalog_price( wc_get_product( $b->get_id() ) )['price'], 35.0 );
	$first = function ( $winner, $candidates ) {
		return $candidates[0];
	};
	add_filter( 'kayce_dr_resolve_price', $first, 10, 2 );
	$engine->flush();
	check( 'resolve filter overrides (priority)', $engine->catalog_price( wc_get_product( $b->get_id() ) )['price'], 45.0 );
	remove_filter( 'kayce_dr_resolve_price', $first, 10 );

	// ---- REST -------------------------------------------------------------
	echo "\nREST\n";
	wp_set_current_user( 0 );
	$res = rest_do_request( new WP_REST_Request( 'GET', '/kayce-dr/v1/rules' ) );
	check( 'anonymous GET rules -> 401', $res->get_status(), 401 );

	$admins = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
	wp_set_current_user( $admins[0]->ID );
	$req = new WP_REST_Request( 'PUT', '/kayce-dr/v1/rules' );
	$req->set_body_params( array( 'rules' => array( rule( array( 'id' => 'viarest', 'title' => '<script>x</script>Ok' ) ) ) ) );
	$res = rest_do_request( $req );
	check( 'admin PUT rules -> 200', $res->get_status(), 200 );
	check( 'REST sanitized title', $res->get_data()[0]['title'], 'Ok' );

	$req = new WP_REST_Request( 'PUT', '/kayce-dr/v1/settings' );
	$req->set_body_params( array( 'settings' => array( 'table_position' => 'evil', 'strategy' => 'zz_strategy', 'badge_text' => 'Save {percent}%' ) ) );
	$res = rest_do_request( $req );
	check( 'bad position -> default', $res->get_data()['table_position'], 'before_add_to_cart' );
	check( 'unregistered strategy -> best', $res->get_data()['strategy'], 'best' );
	check( 'badge text saved', $res->get_data()['badge_text'], 'Save {percent}%' );

	$req = new WP_REST_Request( 'GET', '/kayce-dr/v1/search' );
	$req->set_query_params( array( 'kind' => 'products', 'search' => 'KDR A' ) );
	$found = wp_list_pluck( rest_do_request( $req )->get_data(), 'id' );
	check( 'search finds product A', in_array( $a->get_id(), $found, true ) );

	$req = new WP_REST_Request( 'GET', '/kayce-dr/v1/search' );
	$req->set_query_params( array( 'kind' => 'categories', 'include' => array( $cat2['term_id'] ) ) );
	check( 'category lookup by id', rest_do_request( $req )->get_data()[0]['id'], $cat2['term_id'] );

	// ---- block ------------------------------------------------------------
	echo "\nBLOCK\n";
	check( 'block registered', WP_Block_Type_Registry::get_instance()->is_registered( 'kayce-dr/pricing-table' ) );
	set_rules( array( rule( array( 'type' => 'bulk', 'config' => array( 'tiers' => array( array( 'min' => 3, 'type' => 'percent', 'value' => 5 ) ) ) ) ) ) );
	$out = do_blocks( '<!-- wp:kayce-dr/pricing-table {"productId":' . $b->get_id() . ',"title":"Volume"} /-->' );
	check( 'block renders table', false !== strpos( $out, 'kayce-dr-table' ) && false !== strpos( $out, 'Volume' ) );
	check( 'block wrapper class', false !== strpos( $out, 'wp-block-kayce-dr-pricing-table' ) );

	// ---- Tier cards layout --------------------------------------------------
	echo "\nTIER CARDS\n";
	$display = new Kayce\DiscountRules\Display( $engine );
	check( 'table is the default layout', Settings::get( 'table_style' ), 'table' );
	$cards = $display->render_table( wc_get_product( $b->get_id() ), array( 'style' => 'cards' ) );
	check( 'cards layout renders cards', false !== strpos( $cards, 'kayce-dr-card' ) && false === strpos( $cards, '<table' ) );
	check( 'cards carry data-min for the script', false !== strpos( $cards, 'data-min="3"' ) );
	check( 'cards say "Buy 3+"', false !== strpos( $cards, 'Buy 3+' ) );
	check( 'unknown layout falls back to the table', false !== strpos( $display->render_table( wc_get_product( $b->get_id() ), array( 'style' => 'nope' ) ), '<table' ) );
	Settings::save( array_merge( Settings::all(), array( 'table_style' => 'cards' ) ) );
	check( 'setting saved', Settings::get( 'table_style' ), 'cards' );
	check( 'setting switches the layout', false !== strpos( $display->render_table( wc_get_product( $b->get_id() ) ), 'kayce-dr-card' ) );
	Settings::save( array_merge( Settings::all(), array( 'table_style' => 'bogus' ) ) );
	check( 'invalid setting falls back to table', Settings::get( 'table_style' ), 'table' );
	check( 'shortcode style attribute', false !== strpos( do_shortcode( '[kayce_discount_table product="' . $b->get_id() . '" style="cards"]' ), 'kayce-dr-card' ) );
	check( 'block layout attribute', false !== strpos( do_blocks( '<!-- wp:kayce-dr/pricing-table {"productId":' . $b->get_id() . ',"layout":"cards"} /-->' ), 'kayce-dr-card' ) );

	// ---- Date schedule ----------------------------------------------------
	echo "\nDATE SCHEDULE\n";
	$free_schedule = new Kayce\DiscountRules\Conditions\Schedule();
	Kayce\DiscountRules\Conditions\Schedule::$now = new DateTimeImmutable( '2026-11-28 12:00:00', wp_timezone() );
	$sched = static function ( array $raw ) use ( $free_schedule ) {
		return $free_schedule->matches( $free_schedule->sanitize( $raw ), array() );
	};
	check( 'schedule: inside the range', $sched( array( 'from' => '2026-11-27T00:00', 'to' => '2026-11-30T23:59' ) ) );
	check( 'schedule: before the start', $sched( array( 'from' => '2026-11-29T00:00' ) ), false );
	check( 'schedule: after the end', $sched( array( 'to' => '2026-11-27T23:59' ) ), false );
	check( 'schedule: end date without time is inclusive', $sched( array( 'to' => '2026-11-28' ) ) );
	check( 'schedule: no dates always matches', $sched( array() ) );
	check( 'schedule: weekdays need Pro (fail closed)', $sched( array( 'days' => array( 6 ) ) ), false );
	check( 'schedule: daily time needs Pro (fail closed)', $sched( array( 'time_from' => '09:00' ) ), false );
	$clean = $free_schedule->sanitize( array( 'from' => 'soon', 'days' => array( 9, 3 ), 'time_to' => '25:00' ) );
	check( 'schedule sanitize: bad date dropped', $clean['from'], '' );
	check( 'schedule sanitize: Pro days kept for later', $clean['days'], array( 3 ) );

	$sched_product = new WC_Product_Simple();
	$sched_product->set_name( 'KDR sched' );
	$sched_product->set_regular_price( '100' );
	$sched_product->save();
	$made_posts[] = $sched_product->get_id();
	$conditions   = array( array( 'type' => 'schedule', 'from' => '2026-11-27T00:00', 'to' => '2026-11-30T23:59' ) );
	set_rules( array( array( 'id' => 'sched', 'title' => 'S', 'enabled' => true, 'type' => 'product', 'filter' => array( 'scope' => 'all' ), 'config' => array( 'type' => 'percent', 'value' => 25 ), 'conditions' => $conditions ) ) );
	$got = $engine->catalog_price( wc_get_product( $sched_product->get_id() ) );
	check( 'scheduled rule prices during the sale', $got ? $got['price'] : null, 75.0 );
	Kayce\DiscountRules\Conditions\Schedule::$now = new DateTimeImmutable( '2026-12-01 00:00:00', wp_timezone() );
	$engine->flush();
	check( 'scheduled rule stops after the sale', $engine->catalog_price( wc_get_product( $sched_product->get_id() ) ), null );
	Kayce\DiscountRules\Conditions\Schedule::$now = null;

	// ---- Cart discount ----------------------------------------------------
	echo "\nCART DISCOUNT\n";
	check( 'cart type registered', null !== Kayce\DiscountRules\Rule_Types::get( 'cart' ) );
	Settings::save( array_merge( Settings::all(), array( 'show_offers' => true ) ) );
	wc_load_cart();
	$cart = WC()->cart;
	$cart->empty_cart();
	set_rules( array( array( 'id' => 'spend', 'title' => 'Spend', 'enabled' => true, 'type' => 'cart', 'filter' => array( 'scope' => 'all' ), 'config' => array( 'type' => 'percent', 'value' => 10, 'label' => 'Order discount', 'min_subtotal' => 200 ) ) ) );
	$line = $cart->add_to_cart( $sched_product->get_id(), 1 );
	$cart->calculate_totals();
	$fee_sum = static function () use ( $cart ) {
		return array_sum( wp_list_pluck( $cart->get_fees(), 'total' ) );
	};
	check( 'below the minimum: no discount', (float) $fee_sum(), 0.0 );
	$offer = kayce_dr_engine()->cart_offer( $cart );
	check( 'below the minimum: offer names the gap', false !== strpos( $offer, '100.00' ) && false !== strpos( $offer, '10% off' ) );
	$data = apply_filters( 'woocommerce_get_item_data', array(), $cart->get_cart()[ $line ] );
	check( 'offer shows under the first cart line', false !== strpos( wp_json_encode( $data ), 'Spend' ) );
	$cart->set_quantity( $line, 2 );
	check( 'at the minimum: 10% off', (float) $fee_sum(), -20.0 );
	check( 'at the minimum: total 180', (float) $cart->get_total( 'edit' ), 180.0 );
	check( 'at the minimum: no more offer', kayce_dr_engine()->cart_offer( $cart ), '' );
	check( 'fee named from the rule', array_values( wp_list_pluck( $cart->get_fees(), 'name' ) )[0], 'Order discount' );
	check( 'savings include the fee', Kayce\DiscountRules\Cart::savings( $cart ), 20.0 );

	$fee_order     = wc_create_order();
	$made_orders[] = $fee_order->get_id();
	WC()->checkout()->create_order_fee_lines( $fee_order, $cart );
	$fee_order->set_status( 'completed' );
	$fee_order->calculate_totals( false );
	$fee_order->save();
	$fee_items = $fee_order->get_fees();
	check( 'order fee line records the rule', reset( $fee_items )->get_meta( '_kayce_dr_rule_id' ), 'spend' );
	Kayce\DiscountRules\Stats::flush();
	$stats = Kayce\DiscountRules\Stats::get();
	check( 'stats count the cart discount', isset( $stats['rules']['spend'] ) ? $stats['rules']['spend']['savings'] : null, 20.0 );

	// ---- Tags and brands --------------------------------------------------
	echo "\nTAGS AND BRANDS\n";
	$tag_term = wp_insert_term( 'kdr-test-tag', 'product_tag' );
	$other    = wp_insert_term( 'kdr-other-tag', 'product_tag' );
	wp_set_object_terms( $sched_product->get_id(), array( $tag_term['term_id'] ), 'product_tag' );
	$tag_rule = static function ( $id ) {
		return array( 'id' => 't', 'title' => 'T', 'enabled' => true, 'type' => 'product', 'filter' => array( 'scope' => 'tags', 'tags' => array( $id ) ), 'config' => array( 'type' => 'percent', 'value' => 10 ) );
	};
	set_rules( array( $tag_rule( $tag_term['term_id'] ) ) );
	check( 'tag rule keeps its scope', $repo->all()[0]['filter']['scope'], 'tags' );
	check( 'tag rule matches', $engine->matches_product( $repo->all()[0], wc_get_product( $sched_product->get_id() ) ) );
	set_rules( array( $tag_rule( $other['term_id'] ) ) );
	check( 'other tag does not match', $engine->matches_product( $repo->all()[0], wc_get_product( $sched_product->get_id() ) ), false );
	if ( taxonomy_exists( 'product_brand' ) ) {
		$brand = wp_insert_term( 'kdr-test-brand', 'product_brand' );
		wp_set_object_terms( $sched_product->get_id(), array( $brand['term_id'] ), 'product_brand' );
		set_rules( array( array( 'id' => 'b', 'title' => 'B', 'enabled' => true, 'type' => 'product', 'filter' => array( 'scope' => 'brands', 'brands' => array( $brand['term_id'] ) ), 'config' => array( 'type' => 'percent', 'value' => 10 ) ) ) );
		check( 'brand rule matches', $engine->matches_product( $repo->all()[0], wc_get_product( $sched_product->get_id() ) ) );
		wp_delete_term( $brand['term_id'], 'product_brand' );
	}
	wp_delete_term( $tag_term['term_id'], 'product_tag' );
	wp_delete_term( $other['term_id'], 'product_tag' );

	// ---- Attributes ---------------------------------------------------------
	echo "\nATTRIBUTES\n";
	$attr_id  = wc_create_attribute( array( 'name' => 'KDR Test Colour', 'slug' => 'kdr-test-colour' ) );
	$attr_tax = 'pa_kdr-test-colour';
	register_taxonomy( $attr_tax, array( 'product', 'product_variation' ) );
	$red  = wp_insert_term( 'Red', $attr_tax );
	$blue = wp_insert_term( 'Blue', $attr_tax );

	$attribute = new WC_Product_Attribute();
	$attribute->set_id( $attr_id );
	$attribute->set_name( $attr_tax );
	$attribute->set_options( array( $red['term_id'], $blue['term_id'] ) );
	$attribute->set_variation( true );
	$variable = new WC_Product_Variable();
	$variable->set_name( 'KDR attribute test' );
	$variable->set_attributes( array( $attribute ) );
	$variable->save();
	$made_posts[] = $variable->get_id();
	$variations = array();
	foreach ( array( 'red' => 'red', 'blue' => 'blue', 'any' => '' ) as $key => $slug ) {
		$v = new WC_Product_Variation();
		$v->set_parent_id( $variable->get_id() );
		$v->set_regular_price( 20 );
		$v->set_attributes( array( $attr_tax => $slug ) );
		$v->save();
		$variations[ $key ] = wc_get_product( $v->get_id() );
		$made_posts[]       = $v->get_id();
	}
	$simple_red = new WC_Product_Simple();
	$simple_red->set_name( 'KDR red simple' );
	$simple_red->set_regular_price( 10 );
	$attr_red_only = new WC_Product_Attribute();
	$attr_red_only->set_id( $attr_id );
	$attr_red_only->set_name( $attr_tax );
	$attr_red_only->set_options( array( $red['term_id'] ) );
	$simple_red->set_attributes( array( $attr_red_only ) );
	$simple_red->save();
	$made_posts[] = $simple_red->get_id();

	set_rules( array( array( 'id' => 'a', 'title' => 'A', 'enabled' => true, 'type' => 'product', 'filter' => array( 'scope' => 'attributes', 'attributes' => array( $red['term_id'] ) ), 'config' => array( 'type' => 'percent', 'value' => 10 ) ) ) );
	$arule = $repo->all()[0];
	check( 'attribute rule keeps its scope', $arule['filter']['scope'], 'attributes' );
	check( 'attribute IDs saved', $arule['filter']['attributes'], array( (int) $red['term_id'] ) );
	check( 'red variation matches', $engine->matches_product( $arule, $variations['red'] ) );
	check( 'blue variation does not match', $engine->matches_product( $arule, $variations['blue'] ), false );
	check( '"Any colour" variation matches', $engine->matches_product( $arule, $variations['any'] ) );
	check( 'variable parent matches (it offers red)', $engine->matches_product( $arule, wc_get_product( $variable->get_id() ) ) );
	check( 'simple product with red matches', $engine->matches_product( $arule, wc_get_product( $simple_red->get_id() ) ) );
	check( 'product without the attribute does not match', $engine->matches_product( $arule, wc_get_product( $sched_product->get_id() ) ), false );
	$cp = $engine->catalog_price( $variations['red'] );
	check( 'red variation is 10% off in the shop', $cp ? (float) $cp['price'] : null, 18.0 );

	// All variations cost 20, so WooCommerce would hide the chosen one's price.
	$display = new \Kayce\DiscountRules\Display( $engine );
	$parent  = wc_get_product( $variable->get_id() );
	check( 'variation price shows when only red is discounted', $display->show_variation_price( false, $parent ) );
	check( 'red variation price reaches the product page', false !== strpos( $parent->get_available_variation( $variations['red'] )['price_html'], '18' ) );
	set_rules( array() );
	$display = new \Kayce\DiscountRules\Display( $engine );
	check( 'WooCommerce decides when no rule applies', $display->show_variation_price( false, $parent ), false );
	set_rules( array( array( 'id' => 'a', 'title' => 'A', 'enabled' => true, 'type' => 'product', 'filter' => array( 'scope' => 'attributes', 'attributes' => array( $red['term_id'] ) ), 'config' => array( 'type' => 'percent', 'value' => 10 ) ) ) );

	$req = new WP_REST_Request( 'GET', '/kayce-dr/v1/search' );
	$req->set_param( 'kind', 'attributes' );
	$req->set_param( 'search', 'Red' );
	wp_set_current_user( (int) current( get_users( array( 'role' => 'administrator', 'fields' => 'ID', 'number' => 1 ) ) ) );
	$found = rest_get_server()->dispatch( $req )->get_data();
	// The label is "Attribute: Value"; an attribute made this request shows its slug, as WooCommerce caches labels.
	check( 'search finds the value, labelled with its attribute', in_array( (int) $red['term_id'], array_map( 'intval', wp_list_pluck( (array) $found, 'id' ) ), true ) && (bool) preg_grep( '/: Red$/', wp_list_pluck( (array) $found, 'label' ) ) );
	wp_set_current_user( 0 );

	set_rules( array( array( 'id' => 'a', 'title' => 'A', 'enabled' => true, 'type' => 'product', 'filter' => array( 'scope' => 'attributes', 'attributes' => array() ), 'config' => array( 'type' => 'percent', 'value' => 10 ) ) ) );
	check( 'empty attribute list matches nothing', $engine->matches_product( $repo->all()[0], $variations['red'] ), false );

	wp_delete_term( $red['term_id'], $attr_tax );
	wp_delete_term( $blue['term_id'], $attr_tax );
	wc_delete_attribute( $attr_id );

	// ---- "Add more" offers ------------------------------------------------
	echo "\nOFFERS\n";
	$cart->empty_cart();
	set_rules( array( array( 'id' => 'tiers', 'title' => 'T', 'enabled' => true, 'type' => 'bulk', 'filter' => array( 'scope' => 'all' ), 'config' => array( 'count' => 'product', 'tiers' => array( array( 'min' => 3, 'max' => 5, 'type' => 'percent', 'value' => 10 ), array( 'min' => 6, 'max' => 0, 'type' => 'percent', 'value' => 20 ) ) ) ) ) );
	$line = $cart->add_to_cart( $sched_product->get_id(), 1 );
	$cart->calculate_totals();
	$next = $engine->next_tier( $cart, $line );
	check( 'qty 1: 2 more for the first tier', $next ? $next['needed'] : null, 2 );
	$cart->set_quantity( $line, 4 );
	$next = $engine->next_tier( $cart, $line );
	check( 'qty 4: 2 more for the second tier', $next ? $next['needed'] : null, 2 );
	check( 'qty 4: next tier is 20%', $next ? (float) $next['tier']['value'] : null, 20.0 );
	$data = apply_filters( 'woocommerce_get_item_data', array(), $cart->get_cart()[ $line ] );
	check( 'cart line says add 2 more', false !== strpos( wp_json_encode( $data ), 'Add 2 more to get 20% off' ) );
	$cart->set_quantity( $line, 6 );
	check( 'top tier: no offer', $engine->next_tier( $cart, $line ), null );
	$cart->set_quantity( $line, 1 );
	set_rules(
		array(
			array( 'id' => 'tiers', 'title' => 'T', 'enabled' => true, 'type' => 'bulk', 'filter' => array( 'scope' => 'all' ), 'config' => array( 'count' => 'product', 'tiers' => array( array( 'min' => 3, 'max' => 0, 'type' => 'percent', 'value' => 10 ) ) ) ),
			array( 'id' => 'sale', 'title' => 'Sale', 'enabled' => true, 'type' => 'product', 'filter' => array( 'scope' => 'all' ), 'config' => array( 'type' => 'percent', 'value' => 30 ) ),
		)
	);
	$cart->calculate_totals();
	check( 'no offer when a tier would not beat the current price', $engine->next_tier( $cart, $line ), null );
	$saved_offers = Settings::all();
	Settings::save( array_merge( $saved_offers, array( 'show_offers' => false ) ) );
	set_rules( array( array( 'id' => 'tiers', 'title' => 'T', 'enabled' => true, 'type' => 'bulk', 'filter' => array( 'scope' => 'all' ), 'config' => array( 'count' => 'product', 'tiers' => array( array( 'min' => 3, 'max' => 0, 'type' => 'percent', 'value' => 10 ) ) ) ) ) );
	$cart->calculate_totals();
	check( 'setting off: no offer in the cart', apply_filters( 'woocommerce_get_item_data', array(), $cart->get_cart()[ $line ] ), array() );
	Settings::save( $saved_offers );
	$cart->empty_cart();

	echo "\nreview prompt\n";
	$rp   = '\\Kayce\\DiscountRules\\Review_Prompt';
	$now  = 1800000000;
	$day  = DAY_IN_SECONDS;
	check( 'review: 3 orders after 14 days is due', $rp::is_due( 3, $now - 14 * $day, $now ) );
	check( 'review: 2 orders after 30 days is not due', $rp::is_due( 2, $now - 30 * $day, $now ), false );
	check( 'review: 50 orders after 13 days is not due', $rp::is_due( 50, $now - 13 * $day, $now ), false );
	$saved_installed = get_option( $rp::INSTALLED, null );
	delete_option( $rp::INSTALLED );
	$first = $rp::installed_at();
	check( 'review: install time recorded when missing', (int) get_option( $rp::INSTALLED ), $first );
	update_option( $rp::INSTALLED, $now - 100 );
	check( 'review: install time kept once set', $rp::installed_at(), $now - 100 );
	null === $saved_installed ? delete_option( $rp::INSTALLED ) : update_option( $rp::INSTALLED, $saved_installed );
} finally {
	if ( function_exists( 'WC' ) && WC()->cart ) {
		WC()->cart->empty_cart();
	}
	foreach ( $made_orders as $id ) {
		$o = wc_get_order( $id );
		if ( $o ) {
			$o->delete( true );
		}
	}
	foreach ( array_reverse( $made_posts ) as $id ) {
		$p = wc_get_product( $id );
		if ( $p ) {
			$p->delete( true );
		}
	}
	foreach ( $made_terms as $id ) {
		wp_delete_term( $id, 'product_cat' );
	}
	null === $saved_rules ? delete_option( Rules_Repository::OPTION ) : update_option( Rules_Repository::OPTION, $saved_rules );
	null === $saved_settings ? delete_option( Settings::OPTION ) : update_option( Settings::OPTION, $saved_settings );
}

printf( "\n%d passed, %d failed\n", $pass, $fail );
exit( $fail ? 1 : 0 );
