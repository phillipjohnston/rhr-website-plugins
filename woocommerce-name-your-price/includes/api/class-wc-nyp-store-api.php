<?php
/**
 * WC_NYP_Store_API class
 *
 * @package  WooCommerce Name Your Price/REST API
 * @since    3.5.0
 * @version  4.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Automattic\WooCommerce\StoreApi\StoreApi;
use Automattic\WooCommerce\StoreApi\Exceptions\InvalidCartException;
use Automattic\WooCommerce\StoreApi\Exceptions\RouteException;
use Automattic\WooCommerce\StoreApi\Schemas\V1\ProductSchema;
use Automattic\WooCommerce\StoreApi\Schemas\V1\CartItemSchema;
use Automattic\WooCommerce\StoreApi\Schemas\ExtendSchema;

use Backcourt\NameYourPrice\EditInCart\Feature as EditInCart;

/**
 * Extends the store public API with NYP-related data for each product.
 */
class WC_NYP_Store_API {

	/**
	 * Plugin Identifier, unique to each plugin.
	 *
	 * @var string
	 */
	const IDENTIFIER = 'name_your_price';

	/**
	 * Bootstraps the class and hooks required data.
	 */
	public static function init() {

		self::extend_store();

		// Filter cart item response.
		add_filter( 'rest_request_after_callbacks', array( __CLASS__, 'filter_cart_item_data' ), 10, 3 );
		add_filter( 'woocommerce_hydration_request_after_callbacks', array( __CLASS__, 'filter_cart_item_data' ), 10, 3 );

		// Register custom configuration data.
		add_filter( 'woocommerce_store_api_add_to_cart_data', array( __CLASS__, 'add_to_cart_data' ), 10, 2 );

		// Validate add to cart in the Store API and add cart errors.
		add_action( 'woocommerce_store_api_validate_add_to_cart', array( __CLASS__, 'validate_add_to_cart_item' ), 10, 2 );

		// Re-validate product in cart in the Store API and add cart errors.
		add_action( 'woocommerce_store_api_validate_cart_item', array( __CLASS__, 'validate_cart_item' ), 10, 2 );

		// Register extensionCartUpdate callback for editing prices in cart.
		add_action( 'woocommerce_blocks_loaded', array( __CLASS__, 'register_update_callback' ) );
	}

	/*
	|--------------------------------------------------------------------------
	| Callbacks.
	|--------------------------------------------------------------------------
	*/

	/**
	 * Registers the actual data into each endpoint.
	 */
	private static function extend_store() {

		if ( ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) ) {
			return;
		}

		// Extend Regular Product Data.
		woocommerce_store_api_register_endpoint_data(
			array(
				'endpoint'        => ProductSchema::IDENTIFIER,
				'namespace'       => self::IDENTIFIER,
				'data_callback'   => array( __CLASS__, 'extend_product_data' ),
				'schema_callback' => array( __CLASS__, 'extend_product_schema' ),
				'schema_type'     => ARRAY_A,
			)
		);

		// Extend Cart Item Data.
		woocommerce_store_api_register_endpoint_data(
			array(
				'endpoint'        => CartItemSchema::IDENTIFIER,
				'namespace'       => self::IDENTIFIER,
				'data_callback'   => array( __CLASS__, 'extend_cart_item_data' ),
				'schema_callback' => array( __CLASS__, 'extend_cart_item_schema' ),
				'schema_type'     => ARRAY_A,
			)
		);
	}

	/**
	 * ---------------------------------------------------------------------------------
	 * Product Data
	 * ---------------------------------------------------------------------------------
	 */

	/**
	 * Register additional product data into product endpoint.
	 *
	 * @since 3.7.0
	 *
	 * @param WC_Product  $product
	 * @return array $item_data
	 */
	public static function extend_product_data( $product ) {

		$item_data = array();

		if ( WC_Name_Your_Price_Helpers::is_nyp( $product ) ) {

			$item_data['is_nyp']       = true;
			$item_data['hide_minimum'] = WC_Name_Your_Price_Helpers::is_minimum_hidden( $product );

			$extend = StoreApi::container()->get( ExtendSchema::class );

			$suggested_price = WC_Name_Your_Price_Helpers::get_suggested_price( $product );
			$minimum_price   = WC_Name_Your_Price_Helpers::get_minimum_price( $product );
			$maximum_price   = WC_Name_Your_Price_Helpers::get_maximum_price( $product );

			$nyp_price_response = array(
				'suggested_price' => $suggested_price ? $extend->get_formatter( 'money' )->format(
					$suggested_price,
					array(
						'rounding_mode' => PHP_ROUND_HALF_DOWN,
						'decimals'      => wc_get_price_decimals(),
					)
				) : null,
				'minimum_price'   => $minimum_price ? $extend->get_formatter( 'money' )->format(
					$minimum_price,
					array(
						'rounding_mode' => PHP_ROUND_HALF_DOWN,
						'decimals'      => wc_get_price_decimals(),
					)
				) : 0,
				'maximum_price'   => $maximum_price ? $extend->get_formatter( 'money' )->format(
					$maximum_price,
					array(
						'rounding_mode' => PHP_ROUND_HALF_DOWN,
						'decimals'      => wc_get_price_decimals(),
					)
				) : null,
			);

			$item_data['prices'] = $nyp_price_response;

		}

		return $item_data;
	}

	/**
	 * Register schema into product endpoint.
	 *
	 * @since 3.7.0
	 *
	 * @return array Registered schema.
	 */
	public static function extend_product_schema() {

		return array(
			'is_nyp'       => array(
				'description' => esc_html__( 'Customers are allowed to determine their own price.', 'wc_name_your_price' ),
				'type'        => 'boolean',
				'context'     => array( 'view' ),
				'readonly'    => true,
			),
			'hide_minimum' => array(
				'description' => esc_html__( 'Hide minimum price.', 'wc_name_your_price' ),
				'type'        => 'boolean',
				'context'     => array( 'view' ),
				'readonly'    => true,
			),
			'prices'       => array(
				'description' => esc_html__( 'Name your price custom price data provided using the smallest unit of the currency entered price', 'wc_name_your_price' ),
				'type'        => 'object',
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
				'properties'  => array(
					'suggested_price' => array(
						'description' => esc_html__( 'Suggested price for product.', 'wc_name_your_price' ),
						'type'        => array( 'string', null ),
						'context'     => array( 'view', 'edit' ),
						'readonly'    => true,
					),
					'minimum_price'   => array(
						'description' => esc_html__( 'Lowest acceptable price for product.', 'wc_name_your_price' ),
						'type'        => 'string',
						'context'     => array( 'view', 'edit' ),
						'readonly'    => true,
					),
					'maximum_price'   => array(
						'description' => esc_html__( 'Highest acceptable price for product.', 'wc_name_your_price' ),
						'type'        => array( 'string', 'null' ),
						'context'     => array( 'view', 'edit' ),
						'readonly'    => true,
					),
				),
			),
		);
	}

	/*
	|--------------------------------------------------------------------------
	| Cart Item Functions.
	|--------------------------------------------------------------------------
	*/

	/**
	 * Register data into cart/items endpoint.
	 *
	 * @param array  $cart_item
	 * @return array $item_data
	 */
	public static function extend_cart_item_data( $cart_item ) {

		$item_data = array();

		if ( isset( $cart_item['nyp'] ) ) {

			$extend = StoreApi::container()->get( ExtendSchema::class );

			$nyp_price = $extend->get_formatter( 'money' )->format(
				$cart_item['nyp'],
				array(
					'rounding_mode' => PHP_ROUND_HALF_DOWN,
					'decimals'      => wc_get_price_decimals(),
				)
			);

			$item_data = array(
				'nyp' => $nyp_price,
			);

			$item_data['edit_in_cart']      = EditInCart::get_instance()->can_edit_in_cart( $cart_item );
			$item_data['edit_in_cart_text'] = EditInCart::get_instance()->get_edit_button_text( $cart_item );

		}

		return $item_data;
	}

	/**
	 * Register schema into cart/items endpoint.
	 *
	 * @return array Registered schema.
	 */
	public static function extend_cart_item_schema() {
		return array(
			'nyp'               => array(
				'description' => __( 'Name your price custom price data provided using the smallest unit of the currency entered price.', 'wc_name_your_price' ),
				'type'        => array( 'string', 'null' ),
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
			),
			'edit_in_cart'      => array(
				'description' => __( 'Whether the price can be edited in the cart.', 'wc_name_your_price' ),
				'type'        => 'boolean',
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
			),
			'edit_in_cart_text' => array(
				'description' => __( 'Edit amount button text.', 'wc_name_your_price' ),
				'type'        => 'string',
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
			),
		);
	}

	/**
	 * Pass price config in Store API context.
	 *
	 * @throws RouteException
	 *
	 * @param  array  $add_to_cart_data
	 * @param array   $request Add to cart request params including id, quantity, and variation attributes.
	 */
	public static function add_to_cart_data( $add_to_cart_data, \WP_REST_Request $request ) {

		// Only NYP products take an entered price. A variable product's variation isn't matched from its attributes
		// yet, so WC_Name_Your_Price_Cart::add_cart_item_data() drops the price if that variation isn't NYP.
		$product = isset( $add_to_cart_data['id'] ) ? wc_get_product( $add_to_cart_data['id'] ) : false;

		if ( ! $product || ! ( WC_Name_Your_Price_Helpers::is_nyp( $product ) || WC_Name_Your_Price_Helpers::has_nyp( $product ) ) ) {
			return $add_to_cart_data;
		}

		$nyp = null;
		if ( isset( $request['nyp'] ) ) {
			$nyp = $request['nyp'];
		} elseif ( isset( $add_to_cart_data['cart_item_data'] ) && is_array( $add_to_cart_data['cart_item_data'] ) && isset( $add_to_cart_data['cart_item_data']['nyp'] ) ) {
			$nyp = $add_to_cart_data['cart_item_data']['nyp'];
		}

		// Like the money the Store API returns, the price is in the smallest unit of the currency: 750 for 7.50.
		if ( null !== $nyp ) {

			// Our own blocks never add to cart with a price, so this is a client that may still send the 3.x units.
			if ( isset( $request['nyp'] ) ) {
				WC_NYP_Notes_Store_API_Prices::price_sent();
			}

			$price = WC_Name_Your_Price_Helpers::standardize_api_minor_amount( $nyp );

			if ( '' === $price ) {
				throw new RouteException( 'woocommerce_store_api_invalid_product_price', esc_html( self::get_minor_amount_error() ), 400 );
			}

			$add_to_cart_data['cart_item_data']['nyp'] = $price;
		}

		return $add_to_cart_data;
	}

	/**
	 * Filter store API responses to:
	 *
	 * - Add edit price button
	 *
	 * @since 3.5.9
	 *
	 * @param WP_REST_Response|WP_HTTP_Response|WP_Error|mixed $response Result to send to the client.
	 *                                                                   Usually a WP_REST_Response or WP_Error.
	 * @param array                                            $handler  Route handler used for the request.
	 * @param WP_REST_Request                                  $request  Request used to generate the response.
	 * @return WP_REST_Response
	 */
	public static function filter_cart_item_data( $response, $handler, $request ) {

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		if ( strpos( $request->get_route(), 'wc/store' ) === false ) {
			return $response;
		}

		$data = $response->get_data();

		if ( empty( $data['items'] ) ) {
			return $response;
		}

		if ( ! WC()->cart ) {
			return $response;
		}

		$cart = WC()->cart->get_cart();

		foreach ( $data['items'] as &$item_data ) {

			$cart_item_key = $item_data['key'];
			$cart_item     = isset( $cart[ $cart_item_key ] ) ? $cart[ $cart_item_key ] : null;

			if ( is_null( $cart_item ) ) {
				continue;
			}

			if ( isset( $cart_item['nyp'] ) ) {
				self::filter_cart_item_short_description( $item_data, $cart_item );
			}
		}

		$response->set_data( $data );

		return $response;
	}

	/**
	 * Validate price in Store API context.
	 *
	 * @throws RouteException
	 *
	 * @param  WC_Product  $product
	 * @param array       $request Add to cart request params including id, quantity, and variation attributes.
	 */
	public static function validate_add_to_cart_item( $product, $request ) {

		if ( WC_Name_Your_Price_Helpers::is_nyp( $product ) ) {

			$price = '';
			if ( isset( $request['cart_item_data'] ) && isset( $request['cart_item_data']['nyp'] ) ) {
				$price = $request['cart_item_data']['nyp'];
			} elseif ( isset( $request['nyp'] ) ) {
				$price = $request['nyp'];
			}
			$quantity = isset( $request['quantity'] ) ? intval( $request['quantity'] ) : 1;

			// Validate.
			try {

				WC_Name_Your_Price()->cart->validate_price( $product, $quantity, $price, '', array( 'throw_exception' => true ) );

			} catch ( Exception $e ) {

				if ( $e->getMessage() ) {

					// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped
					throw new RouteException(
						'woocommerce_store_api_invalid_product_price',
						html_entity_decode( wp_strip_all_tags( $e->getMessage() ), ENT_QUOTES, get_bloginfo( 'charset' ) ),
						400
					);
					// phpcs:enable WordPress.Security.EscapeOutput.ExceptionNotEscaped
				}
			}
		}
	}


	/**
	 * Validate price in Store API cart context.
	 * Prevent access to checkout if something got messed up.
	 *
	 * @param \WC_Product $product Product object being added to the cart.
	 * @param array       $cart_item Cart item array.
	 * @throws InvalidCartException If validation fails.
	 */
	public static function validate_cart_item( $product, $cart_item ) {

		if ( isset( $cart_item['nyp'] ) || WC_Name_Your_Price()->cart->needs_entered_price( $cart_item ) ) {

			$price    = isset( $cart_item['nyp'] ) ? $cart_item['nyp'] : '';
			$quantity = isset( $cart_item['quantity'] ) ? intval( $cart_item['quantity'] ) : 1;

			// Validate.
			try {

				WC_Name_Your_Price()->cart->validate_price(
					$product,
					$quantity,
					$price,
					'',
					array(
						'context'         => 'cart',
						'throw_exception' => true,
					)
				);

			} catch ( Exception $e ) {

				if ( $e->getMessage() ) {

					// translators: %1$s is the product title. %2$s is the reason it cannot be purchased.
					$notice = sprintf( wp_kses_post( __( '&quot;%1$s&quot; cannot be purchased. %2$s', 'wc_name_your_price' ) ), $product->get_title(), wp_strip_all_tags( $e->getMessage() ) );

					$cart_errors = new WP_Error( 'woocommerce_store_api_invalid_product_price', html_entity_decode( $notice, ENT_QUOTES, get_bloginfo( 'charset' ) ) );

					// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped
					throw new InvalidCartException(
						'woocommerce_cart_error',
						$cart_errors,
						409
					);
					// phpcs:enable WordPress.Security.EscapeOutput.ExceptionNotEscaped
				}
			}
		}
	}

	/**
	 * Filter cart item short description to support cart editing.
	 *
	 * @since 3.5.9
	 *
	 * @param array  $item_data
	 * @param array  $cart_item
	 */
	private static function filter_cart_item_short_description( &$item_data, $cart_item ) {

		if ( EditInCart::get_instance()->can_edit_in_cart( $cart_item ) ) {

			$trimmed_short_description = '';

			if ( $item_data['short_description'] ) {
				$trimmed_short_description = '<p class="wc-block-components-product-metadata__description-text">' . wp_trim_words( $item_data['short_description'], 12 ) . '</p>';
			}

			// Get the Edit URL.
			$edit_in_cart_link = EditInCart::get_instance()->get_edit_url( $cart_item );
			$edit_in_cart_text = EditInCart::get_instance()->get_edit_button_text( $cart_item );
			$edit_in_cart_aria = EditInCart::get_instance()->get_edit_aria_label( $edit_in_cart_text, $cart_item['data']->get_name() );

			// Add button to end of short description response.
			$item_data['short_description'] =
				'<div class="wc-block-cart-item__edit">' .
					'<a class="wc-nyp-cart-item__edit-link components-button wc-block-components-button ' . esc_attr( wp_theme_get_element_class_name( 'button' ) ) . ' outlined" ' .
					'role="button" ' .
					'aria-label="' . esc_attr( $edit_in_cart_aria ) . '" ' .
					'href="' . esc_url( $edit_in_cart_link ) . '" ' .
					'data-cart-key="' . esc_attr( $cart_item['key'] ) . '" ' .
					'data-nyp="' . esc_attr( $cart_item['nyp'] ) . '" ' .
					'data-product-name="' . esc_attr( $cart_item['data']->get_name() ) . '">' .
					'<span class="wc-block-components-button__text">' .
						esc_html( $edit_in_cart_text ) .
					'</span>' .
				'</a>' .
				'</div>' .
				$trimmed_short_description;
		}
	}

	/**
	 * Error for a price that isn't a whole number of minor units.
	 *
	 * @since 4.0.0
	 *
	 * @return string
	 */
	private static function get_minor_amount_error() {

		$decimals = wc_get_price_decimals();
		$example  = $decimals > 0 ? 7.5 : 7;

		return sprintf(
			// translators: %1$s is a price in the smallest unit of the currency, such as 750. %2$s is that price as the store formats it, such as 7.50.
			__( 'Please send the price in the smallest unit of the currency, as a whole number: %1$s for %2$s.', 'wc_name_your_price' ),
			(int) round( $example * pow( 10, $decimals ) ),
			wc_format_localized_price( wc_format_decimal( $example, $decimals ) )
		);
	}

	/**
	 * Register update callback for extensionCartUpdate.
	 *
	 * @since 4.0.0
	 */
	public static function register_update_callback() {
		woocommerce_store_api_register_update_callback(
			array(
				'namespace' => 'wc-name-your-price',
				'callback'  => array( __CLASS__, 'handle_update_cart_item' ),
			)
		);
	}

	/**
	 * Callback for extensionCartUpdate.
	 *
	 * @since 4.0.0
	 *
	 * @throws RouteException
	 * @throws Exception Caught, and thrown again as a RouteException.
	 *
	 * @param array $data Data from the client.
	 */
	public static function handle_update_cart_item( $data ) {

		if ( ! isset( $data['key'] ) || ! isset( $data['nyp'] ) ) {
			return;
		}

		// Use the shared update method from the Edit In Cart feature.
		try {

			// In the smallest unit of the currency, as in add to cart.
			$nyp = WC_Name_Your_Price_Helpers::standardize_api_minor_amount( $data['nyp'] );

			if ( '' === $nyp ) {
				throw new Exception( esc_html( self::get_minor_amount_error() ) );
			}

			EditInCart::get_instance()->update_cart_item_price( $data['key'], (float) $nyp );

		} catch ( Exception $e ) {

			if ( $e->getMessage() ) {

				// Get product for error message.
				$cart      = WC()->cart;
				$cart_item = isset( $cart->cart_contents[ $data['key'] ] ) ? $cart->cart_contents[ $data['key'] ] : null;
				$product   = $cart_item['data'] ?? false;

				if ( $product ) {
					// translators: %1$s is the product title. %2$s is the reason it cannot be purchased as is.
					$notice = sprintf( __( '"%1$s" price cannot be modified. %2$s', 'wc_name_your_price' ), $product->get_title(), wp_strip_all_tags( $e->getMessage() ) );
				} else {
					$notice = $e->getMessage();
				}

				throw new RouteException(
					'woocommerce_rest_cart_invalid_price',
					html_entity_decode( wp_strip_all_tags( $notice ), ENT_QUOTES, get_bloginfo( 'charset' ) ), // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- plain text for the JSON response.
					400
				);
			}
		}
	}
}
WC_NYP_Store_API::init();
