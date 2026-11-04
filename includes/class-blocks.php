<?php
/**
 * Block registration.
 *
 * @package KayceDiscountRules
 */

namespace Kayce\DiscountRules;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the Quantity Pricing Table block for block themes.
 */
class Blocks {

	/**
	 * Hooks.
	 */
	public function register() {
		add_action( 'init', array( $this, 'register_blocks' ) );
	}

	/**
	 * Register blocks from their built block.json.
	 */
	public function register_blocks() {
		$dir = KAYCE_DR_DIR . 'build/blocks/pricing-table';
		if ( ! file_exists( $dir . '/block.json' ) ) {
			return;
		}
		register_block_type( $dir, array( 'render_callback' => array( $this, 'render_pricing_table' ) ) );
	}

	/**
	 * Server render.
	 *
	 * @param array     $attributes Attributes.
	 * @param string    $content    Inner content.
	 * @param \WP_Block $block      Block instance.
	 * @return string
	 */
	public function render_pricing_table( $attributes, $content, $block ) {
		$product_id = ! empty( $attributes['productId'] ) ? absint( $attributes['productId'] ) : 0;
		if ( ! $product_id && isset( $block->context['postId'] ) ) {
			$product_id = absint( $block->context['postId'] );
		}
		if ( ! $product_id ) {
			$product_id = get_the_ID();
		}

		$product = $product_id ? wc_get_product( $product_id ) : null;
		$args    = array();
		if ( isset( $attributes['title'] ) ) {
			$args['title'] = sanitize_text_field( $attributes['title'] );
		}
		if ( ! empty( $attributes['layout'] ) ) {
			$args['style'] = sanitize_key( $attributes['layout'] );
		}

		$html = ( new Display( kayce_dr_engine() ) )->render_table( $product, $args );
		if ( '' === $html ) {
			return '';
		}
		return '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
	}
}
