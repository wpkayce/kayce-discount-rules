<?php
/**
 * REST API for the admin app.
 *
 * @package KayceDiscountRules
 */

namespace Kayce\DiscountRules;

defined( 'ABSPATH' ) || exit;

/**
 * Routes under /kayce-dr/v1. Every route needs manage_woocommerce.
 */
class Rest {

	const NAMESPACE_V1 = 'kayce-dr/v1';

	/**
	 * Hooks.
	 */
	public function register() {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	/**
	 * Permission callback.
	 *
	 * @return bool
	 */
	public function can_manage() {
		return current_user_can( 'manage_woocommerce' );
	}

	/**
	 * Register routes.
	 */
	public function routes() {
		register_rest_route(
			self::NAMESPACE_V1,
			'/rules',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_rules' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
				array(
					'methods'             => \WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'save_rules' ),
					'permission_callback' => array( $this, 'can_manage' ),
					'args'                => array(
						'rules' => array(
							'type'     => 'array',
							'required' => true,
							'items'    => array( 'type' => 'object' ),
						),
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/settings',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_settings' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
				array(
					'methods'             => \WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'save_settings' ),
					'permission_callback' => array( $this, 'can_manage' ),
					'args'                => array(
						'settings' => array(
							'type'     => 'object',
							'required' => true,
						),
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/stats',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_stats' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/search',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'search' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'args'                => array(
					'kind'    => array(
						'type'     => 'string',
						'enum'     => array( 'products', 'categories', 'tags', 'brands', 'attributes' ),
						'required' => true,
					),
					'search'  => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'include' => array(
						'type'    => 'array',
						'items'   => array( 'type' => 'integer' ),
						'default' => array(),
					),
				),
			)
		);
	}

	/**
	 * GET /rules.
	 *
	 * @return \WP_REST_Response
	 */
	public function get_rules() {
		return rest_ensure_response( kayce_dr_engine()->repository()->all() );
	}

	/**
	 * PUT /rules — replaces the whole ordered list.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function save_rules( \WP_REST_Request $request ) {
		$rules = kayce_dr_engine()->repository()->save_all( (array) $request->get_param( 'rules' ) );
		return rest_ensure_response( $rules );
	}

	/**
	 * GET /settings.
	 *
	 * @return \WP_REST_Response
	 */
	public function get_settings() {
		return rest_ensure_response( Settings::all() );
	}

	/**
	 * PUT /settings.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function save_settings( \WP_REST_Request $request ) {
		return rest_ensure_response( Settings::save( (array) $request->get_param( 'settings' ) ) );
	}

	/**
	 * GET /stats.
	 *
	 * @return \WP_REST_Response
	 */
	public function get_stats() {
		return rest_ensure_response( Stats::get() );
	}

	/**
	 * GET /search — products or terms by name, or by ID via `include`.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function search( \WP_REST_Request $request ) {
		$include = array_filter( array_map( 'absint', (array) $request->get_param( 'include' ) ) );
		$search  = (string) $request->get_param( 'search' );
		$out     = array();

		$taxonomies = array(
			'categories' => 'product_cat',
			'tags'       => 'product_tag',
			'brands'     => 'product_brand',
		);
		$kind       = $request->get_param( 'kind' );

		// Attribute values live in one taxonomy per attribute (pa_color, pa_size…),
		// so they are labelled "Colour: Red".
		if ( 'attributes' === $kind ) {
			$names = function_exists( 'wc_get_attribute_taxonomy_names' ) ? wc_get_attribute_taxonomy_names() : array();
			if ( ! $names ) {
				return rest_ensure_response( $out );
			}
			$args = array(
				'taxonomy'   => $names,
				'hide_empty' => false,
				'number'     => 30,
			);
			if ( $include ) {
				$args['include'] = $include;
				$args['number']  = count( $include );
			} else {
				$args['search'] = $search;
			}
			$terms = get_terms( $args );
			foreach ( is_array( $terms ) ? $terms : array() as $term ) {
				$out[] = array(
					'id'    => (int) $term->term_id,
					'label' => html_entity_decode( wc_attribute_label( $term->taxonomy ) . ': ' . $term->name, ENT_QUOTES, 'UTF-8' ),
				);
			}
			return rest_ensure_response( $out );
		}

		if ( isset( $taxonomies[ $kind ] ) ) {
			$args = array(
				'taxonomy'   => $taxonomies[ $kind ],
				'hide_empty' => false,
				'number'     => 20,
			);
			if ( $include ) {
				$args['include'] = $include;
				$args['number']  = count( $include );
			} else {
				$args['search'] = $search;
			}
			$terms = get_terms( $args );
			foreach ( is_array( $terms ) ? $terms : array() as $term ) {
				$out[] = array(
					'id'    => (int) $term->term_id,
					'label' => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ),
				);
			}
			return rest_ensure_response( $out );
		}

		if ( $include ) {
			$ids = $include;
		} else {
			$store = \WC_Data_Store::load( 'product' );
			$ids   = $store->search_products( $search, '', true, false, 20 );
		}

		foreach ( array_filter( array_map( 'absint', (array) $ids ) ) as $id ) {
			$product = wc_get_product( $id );
			if ( ! $product ) {
				continue;
			}
			$out[] = array(
				'id'    => $id,
				'label' => html_entity_decode( wp_strip_all_tags( $product->get_formatted_name() ), ENT_QUOTES, 'UTF-8' ),
				'price' => '' === $product->get_price( 'edit' ) ? null : (float) $product->get_price( 'edit' ),
			);
		}
		return rest_ensure_response( $out );
	}
}
