<?php
/**
 * WooCommerce REST API
 *
 * Adds Name Your Price data to the WooCommerce REST API.
 *
 * @package  WooCommerce Name Your Price Products/REST API
 * @since    3.6.0
 * @version  4.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WC_NYP_REST_API Class.
 */
class WC_NYP_REST_API {

	/**
	 * Setup API class.
	 *
	 * @return object
	 */
	public static function init() {

		// Register WP REST API custom product fields.
		add_filter( 'woocommerce_rest_product_schema', array( __CLASS__, 'filter_product_schema' ) );
		add_filter( 'woocommerce_rest_prepare_product_object', array( __CLASS__, 'prepare_product_response' ), 10, 3 );
		add_filter( 'woocommerce_rest_pre_insert_product_object', array( __CLASS__, 'prepare_insert_product' ), 10, 2 );

		// Same fields on the variations endpoint.
		add_filter( 'woocommerce_rest_product_variation_schema', array( __CLASS__, 'filter_product_schema' ) );
		add_filter( 'woocommerce_rest_prepare_product_variation_object', array( __CLASS__, 'prepare_product_response' ), 10, 3 );
		add_filter( 'woocommerce_rest_pre_insert_product_variation_object', array( __CLASS__, 'prepare_insert_product' ), 10, 2 );

		// Order Schema.
		add_filter( 'woocommerce_rest_shop_order_schema', array( __CLASS__, 'filter_order_schema' ) );
		add_filter( 'woocommerce_rest_shop_subscription_schema', array( __CLASS__, 'filter_order_schema' ) );

		// Order Response.
		add_filter( 'woocommerce_rest_prepare_shop_order_object', array( __CLASS__, 'prepare_order_response' ), 10, 2 );
		add_filter( 'woocommerce_rest_prepare_shop_subscription_object', array( __CLASS__, 'prepare_order_response' ), 10, 2 );

		// Order Item Processing.
		add_action( 'woocommerce_rest_set_order_item', array( __CLASS__, 'set_order_item' ), 10, 2 );
	}

	/*
	|--------------------------------------------------------------------------
	| Products.
	|--------------------------------------------------------------------------
	*/

	/**
	 * Filter the data for a response.
	 *
	 * The dynamic portion of the hook name, $this->post_type,
	 * refers to object type being prepared for the response.
	 *
	 * @param array $schema Schema array.
	 * @return array
	 */
	public static function filter_product_schema( $schema ) {
		return array_merge(
			$schema,
			array(
				'nyp'                 => array(
					'description' => esc_html__( 'Customers are allowed to determine their own price.', 'wc_name_your_price' ),
					'type'        => 'boolean',
					'context'     => array( 'view', 'edit' ),
				),
				'nyp_suggested_price' => array(
					'description' => esc_html__( 'Suggested Price', 'wc_name_your_price' ),
					'type'        => 'string',
					'context'     => array( 'view', 'edit' ),
				),
				'nyp_minimum_price'   => array(
					'description' => esc_html__( 'Minimum Price', 'wc_name_your_price' ),
					'type'        => 'string',
					'context'     => array( 'view', 'edit' ),
				),
				'nyp_maximum_price'   => array(
					'description' => esc_html__( 'Maximum Price', 'wc_name_your_price' ),
					'type'        => 'string',
					'context'     => array( 'view', 'edit' ),
				),
				'nyp_hide_minimum'    => array(
					'description' => esc_html__( 'Hide Minimum Price on frontend.', 'wc_name_your_price' ),
					'type'        => 'boolean',
					'context'     => array( 'view', 'edit' ),
				),
			)
		);
	}


	/**
	 * Filter the data for a response.
	 *
	 * The dynamic portion of the hook name, $this->post_type,
	 * refers to object type being prepared for the response.
	 *
	 * @param WP_REST_Response $response The response object.
	 * @param WC_Product     $product  Product object.
	 * @return WP_REST_Response $response The response object.
	 */
	public static function prepare_product_response( $response, $product ) {

		$data = $response->get_data();

		if ( WC_Name_Your_Price_Helpers::is_nyp( $product ) ) {
			$data['nyp']                 = true;
			$data['nyp_suggested_price'] = WC_Name_Your_Price_Helpers::get_suggested_price( $product );
			$data['nyp_minimum_price']   = WC_Name_Your_Price_Helpers::get_minimum_price( $product );
			$data['nyp_maximum_price']   = WC_Name_Your_Price_Helpers::get_maximum_price( $product );
			$data['nyp_hide_minimum']    = WC_Name_Your_Price_Helpers::is_minimum_hidden( $product );
		} else {
			$data['nyp']                 = false;
			$data['nyp_suggested_price'] = '';
			$data['nyp_minimum_price']   = '';
			$data['nyp_maximum_price']   = '';
			$data['nyp_hide_minimum']    = '';
		}

		$response->set_data( $data );

		return $response;
	}

	/**
	 * Filters an object before it is inserted via the REST API.
	 *
	 * @param WC_Product     $product  Product object.
	 * @param WP_REST_Request $request  Request object.
	 * @return WC_Product     $product  Product object.
	 */

	public static function prepare_insert_product( $product, $request ) {

		if ( ! $product->is_type( WC_Name_Your_Price_Helpers::get_simple_supported_types() ) ) {
			return $product;
		}

		// Only update NYP state if explicitly declared in payload.
		if ( isset( $request['nyp'] ) ) {
			$product->update_meta_data( '_nyp', wc_bool_to_string( $request['nyp'] ) );
		}

		// Suggested price.
		if ( isset( $request['nyp_suggested_price'] ) ) {
			$suggested = '' !== trim( $request['nyp_suggested_price'] ) ? wc_format_decimal( wc_clean( wp_unslash( $request['nyp_suggested_price'] ) ) ) : '';
			$product->update_meta_data( '_suggested_price', $suggested );
		} else {
			// Keep the saved price, so partial updates (e.g. stock only) don't reset the sort price.
			$suggested = $product->get_meta( '_suggested_price', true, 'edit' );
		}

		// Minimum price.
		if ( isset( $request['nyp_minimum_price'] ) ) {
			$minimum = '' !== trim( $request['nyp_minimum_price'] ) ? wc_format_decimal( wc_clean( wp_unslash( $request['nyp_minimum_price'] ) ) ) : '';
			$product->update_meta_data( '_min_price', $minimum );
		} else {
			$minimum = $product->get_meta( '_min_price', true, 'edit' );
		}

		// Show error if minimum price is higher than the suggested price. Only check prices sent in this request.
		$checks_suggested = isset( $request['nyp_suggested_price'] ) || isset( $request['nyp_minimum_price'] );
		if ( $checks_suggested && $suggested && $minimum && $minimum > $suggested ) {
			return new WP_Error( 'woocommerce_rest_product_nyp_invalid_minimum_price', esc_html__( 'The suggested price must be higher than the minimum for Name Your Price products. Please review your prices.', 'wc_name_your_price' ), array( 'status' => 404 ) );
		}

		// Set the regular price to enable WC to sort by price.
		if ( 'yes' === $product->get_meta( '_nyp', true ) ) {

			$product->set_sale_price( '' );
			$product->delete_meta_data( '_has_nyp' );

			// Sort by minimum by default, with option to sort by suggested price.
			$sort_price = apply_filters( 'wc_nyp_sort_by_suggested_price', false, $product ) ? $suggested : $minimum;

			/**
			 * If nothing is entered for min/suggested, we should still set the _price as 0
			 * This will resolve PHP notices for cart subtotals for items that are bundled, but not priced-individually.
			 *
			 * @see: https://github.com/woocommerce/woocommerce-product-bundles/issues/875
			 */
			if ( '' === $sort_price ) {
				$sort_price = 0;
			}

			$product->set_price( $sort_price );
			$product->set_regular_price( $sort_price );
			$product->set_sale_price( '' );

			if ( $product->is_type( 'subscription' ) ) {
				$product->update_meta_data( '_subscription_price', $sort_price );
			}
		}

		// Maximum price.
		if ( isset( $request['nyp_maximum_price'] ) ) {
			$maximum = '' !== trim( $request['nyp_maximum_price'] ) ? wc_format_decimal( wc_clean( wp_unslash( $request['nyp_maximum_price'] ) ) ) : '';
			$product->update_meta_data( '_maximum_price', $maximum );
		} else {
			$maximum = $product->get_meta( '_maximum_price', true, 'edit' );
		}

		// Show error if minimum price is higher than the maximum price. Only check prices sent in this request.
		$checks_maximum = isset( $request['nyp_maximum_price'] ) || isset( $request['nyp_minimum_price'] );
		if ( $checks_maximum && $maximum && $minimum && $minimum > $maximum ) {
			return new WP_Error( 'woocommerce_rest_product_nyp_invalid_maximum_price', esc_html__( 'The maximum price must be higher than the minimum for Name Your Price products. Please review your prices.', 'wc_name_your_price' ), array( 'status' => 404 ) );
		}

		// Hide minimum price.
		if ( isset( $request['nyp_hide_minimum'] ) ) {
			$hide = wc_bool_to_string( $request['nyp_hide_minimum'] );
			$product->update_meta_data( '_hide_nyp_minimum', $hide );
		}

		return $product;
	}

	/*
	|--------------------------------------------------------------------------
	| Orders.
	|--------------------------------------------------------------------------
	*/

	/**
	 * Adds NYP schema properties to line items in order schema.
	 *
	 * @param array $schema Schema array.
	 * @return array
	 */
	public static function filter_order_schema( $schema ) {
		if ( isset( $schema['line_items']['items']['properties'] ) ) {
			$schema['line_items']['items']['properties'] = array_merge(
				$schema['line_items']['items']['properties'],
				array(
					'nyp'                 => array(
						'description' => esc_html__( 'Name Your Price product flag.', 'wc_name_your_price' ),
						'type'        => 'boolean',
						'context'     => array( 'view', 'edit' ),
						'readonly'    => true,
					),
					'nyp_price'           => array(
						'description' => esc_html__( 'Unit price as the customer entered it. Set the price with the line\'s subtotal and total.', 'wc_name_your_price' ),
						'type'        => array( 'number', 'null' ),
						'context'     => array( 'view', 'edit' ),
						'readonly'    => true,
					),
					'nyp_suggested_price' => array(
						'description' => esc_html__( 'Suggested price at order creation time.', 'wc_name_your_price' ),
						'type'        => array( 'number', 'null' ),
						'context'     => array( 'view', 'edit' ),
						'readonly'    => true,
					),
					'nyp_minimum_price'   => array(
						'description' => esc_html__( 'Minimum price requirement at order creation time.', 'wc_name_your_price' ),
						'type'        => array( 'number', 'null' ),
						'context'     => array( 'view', 'edit' ),
						'readonly'    => true,
					),
					'nyp_maximum_price'   => array(
						'description' => esc_html__( 'Maximum price cap at order creation time.', 'wc_name_your_price' ),
						'type'        => array( 'number', 'null' ),
						'context'     => array( 'view', 'edit' ),
						'readonly'    => true,
					),
				)
			);
		}

		return $schema;
	}

	/**
	 * Adds NYP data to line items in REST order response.
	 *
	 * @param WP_REST_Response $response The response object.
	 * @param WC_Order         $order    Order object.
	 * @return WP_REST_Response
	 */
	public static function prepare_order_response( $response, $order ) {
		if ( ! empty( $response->data['line_items'] ) && is_a( $order, 'WC_Order' ) ) {
			$order_items = $order->get_items();

			foreach ( $response->data['line_items'] as $index => $line_item ) {
				$item_id = isset( $line_item['id'] ) ? $line_item['id'] : null;

				if ( ! $item_id || ! isset( $order_items[ $item_id ] ) ) {
					continue;
				}

				$item = $order_items[ $item_id ];

				if ( 'yes' === $item->get_meta( '_wc_nyp_is_nyp', true ) ) {
					$response->data['line_items'][ $index ]['nyp']                 = true;
					$response->data['line_items'][ $index ]['nyp_price']           = $item->get_meta( '_wc_nyp_price', true ) !== '' ? (float) $item->get_meta( '_wc_nyp_price', true ) : null;
					$response->data['line_items'][ $index ]['nyp_suggested_price'] = $item->get_meta( '_wc_nyp_suggested_price', true ) !== '' ? (float) $item->get_meta( '_wc_nyp_suggested_price', true ) : null;
					$response->data['line_items'][ $index ]['nyp_minimum_price']   = $item->get_meta( '_wc_nyp_min_price', true ) !== '' ? (float) $item->get_meta( '_wc_nyp_min_price', true ) : null;
					$response->data['line_items'][ $index ]['nyp_maximum_price']   = $item->get_meta( '_wc_nyp_maximum_price', true ) !== '' ? (float) $item->get_meta( '_wc_nyp_maximum_price', true ) : null;
				} else {
					$response->data['line_items'][ $index ]['nyp']                 = false;
					$response->data['line_items'][ $index ]['nyp_price']           = null;
					$response->data['line_items'][ $index ]['nyp_suggested_price'] = null;
					$response->data['line_items'][ $index ]['nyp_minimum_price']   = null;
					$response->data['line_items'][ $index ]['nyp_maximum_price']   = null;
				}
			}
		}

		return $response;
	}

	/**
	 * Note NYP order items posted via WooCommerce REST API.
	 *
	 * Prices are set as for any product, with the line's `subtotal` and `total`. The Name Your Price fields are
	 * read-only: the price a customer would have entered is worked out from the subtotal for Analytics.
	 *
	 * @param WC_Order_Item $item
	 * @param array         $posted_item_data
	 */
	public static function set_order_item( $item, $posted_item_data ) {
		if ( ! is_a( $item, 'WC_Order_Item_Product' ) ) {
			return;
		}

		$product = $item->get_product();
		if ( ! $product || ! WC_Name_Your_Price_Helpers::is_nyp( $product ) ) {
			return;
		}

		// A new item is flagged as Name Your Price once its order is saved.
		if ( empty( $posted_item_data['id'] ) ) {
			\Backcourt\NameYourPrice\Analytics\Order::remember_new_rest_item( $item );
		} elseif ( isset( $posted_item_data['subtotal'] ) ) {
			// A new subtotal is a new price, so the entered price is worked out from it again.
			\Backcourt\NameYourPrice\Analytics\Order::remember_repriced_rest_item( $item );
		}
	}
}
WC_NYP_REST_API::init();
