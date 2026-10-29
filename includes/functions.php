<?php
/**
 * Public helper functions.
 *
 * @package KayceDiscountRules
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether the Pro add-on is active.
 *
 * This only decides whether the admin shows a live control or an upgrade
 * card. It never guards pricing logic: the free plugin contains no Pro code,
 * Pro registers its own rule types and conditions through the filters below.
 *
 * @return bool
 */
function kayce_dr_is_pro() {
	return (bool) apply_filters( 'kayce_dr_is_pro', false );
}

/**
 * The plugin's rule engine.
 *
 * @return \Kayce\DiscountRules\Engine
 */
function kayce_dr_engine() {
	return \Kayce\DiscountRules\Plugin::instance()->engine();
}

/**
 * Upgrade URL with campaign parameters.
 *
 * @param string $campaign Where the link was clicked.
 * @return string
 */
function kayce_dr_upgrade_url( $campaign = 'admin' ) {
	return add_query_arg(
		array(
			'utm_source'   => 'plugin',
			'utm_medium'   => 'kayce-discount-rules',
			'utm_campaign' => sanitize_key( $campaign ),
		),
		'https://wpkayce.io/plugins/kayce-discount-rules/'
	);
}
