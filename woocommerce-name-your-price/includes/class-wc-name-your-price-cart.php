<?php
/**
 * Interact with WooCommerce cart
 *
 * @class   WC_Name_Your_Price_Cart
 * @package WooCommerce Name Your Price/Classes
 * @since   1.0.0
 * @version 4.0.0
 */

use Backcourt\NameYourPrice\Traits\Singleton;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WC_Name_Your_Price_Cart class.
 */
class WC_Name_Your_Price_Cart {
	use Singleton;

	/**
	 * Temporarily stashed cart items during update validation.
	 *
	 * @var array
	 * @since 3.8.0
	 */
	protected $stashed_cart_items = array();

	/**
	 * The cart item being edited in cart, while its replacement is added.
	 *
	 * Kept here rather than in the cart item data, which would change the new item's cart key and stay in the cart.
	 *
	 * @var array Keys: cart_item_key, and product_id (the variation ID for a variation).
	 * @since 4.0.0
	 */
	protected $updating_cart_item = array();

	/**
	 * Whether an edit in cart operation completed successfully.
	 *
	 * @var bool
	 * @since 3.8.0
	 */
	protected $is_edit_success = false;

	/**
	 * The cart items' products that have been given an entered price.
	 *
	 * @var SplObjectStorage
	 * @since 4.0.0
	 */
	protected $entered_price_products;

	/**
	 * Main class instance. Ensures only one instance of class is loaded or can be loaded.
	 *
	 * @return WC_Name_Your_Price_Cart
	 * @since  3.0.0
	 * @deprecated 4.0.0
	 */
	public static function instance() {
		wc_deprecated_function( __METHOD__, '4.0.0', 'get_instance.' );
		return self::get_instance();
	}

	/**
	 * Attach hooks.
	 */
	private function setup() {

		// Functions for cart actions - ensure they have a priority before addons (10).
		add_filter( 'woocommerce_is_purchasable', array( $this, 'is_purchasable' ), 5, 2 );
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'add_cart_item_data' ), 5, 3 );
		add_filter( 'woocommerce_get_cart_item_from_session', array( $this, 'get_cart_item_from_session' ), 11, 2 );
		add_filter( 'woocommerce_add_cart_item', array( $this, 'set_cart_item' ), 11, 1 );
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate_add_cart_item' ), 5, 6 );
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'restore_stashed_cart_items_on_failure' ), 9999, 6 );
		add_action( 'woocommerce_add_to_cart', array( $this, 'on_add_to_cart_success' ), 10, 6 );

		// Edit in cart redirect & notice filters.
		add_filter( 'woocommerce_add_to_cart_redirect', array( $this, 'edit_in_cart_redirect' ) );
		add_filter( 'wc_add_to_cart_message_html', array( $this, 'edit_in_cart_redirect_message' ) );

		// Strict sold individually.
		if ( wc_string_to_bool( get_option( 'woocommerce_nyp_strict_sold_individually', 'no' ) === 'yes' ) ) {
			add_filter( 'woocommerce_cart_id', array( $this, 'force_sold_individually' ), 10, 5 );
		}

		// Re-validate prices in cart.
		add_action( 'woocommerce_check_cart_items', array( $this, 'check_cart_items' ) );

		// Charge the entered price, whatever the customer's tax. After currency conversion, before Subscriptions adds the sign up fee (100).
		$this->entered_price_products = new SplObjectStorage();

		foreach ( array( 'price', 'regular_price', 'sale_price' ) as $prop ) {
			add_filter( 'woocommerce_product_get_' . $prop, array( $this, 'filter_entered_price' ), 99, 2 );
			add_filter( 'woocommerce_product_variation_get_' . $prop, array( $this, 'filter_entered_price' ), 99, 2 );
		}
	}

	/**
	 * ---------------------------------------------------------------------------------
	 * Cart Filters
	 * ---------------------------------------------------------------------------------
	 */

	/**
	 * Override woo's is_purchasable in cases of nyp products.
	 *
	 * @since 1.0
	 *
	 * @param   boolean     $is_purchasable
	 * @param   WC_Product  $product
	 * @return  boolean
	 */
	public function is_purchasable( $is_purchasable, $product ) {
		if ( ( $product->is_type( WC_Name_Your_Price_Helpers::get_simple_supported_types() ) && WC_Name_Your_Price_Helpers::is_nyp( $product ) )
			|| ( $product->is_type( WC_Name_Your_Price_Helpers::get_variable_supported_types() ) && WC_Name_Your_Price_Helpers::has_nyp( $product ) )
		) {
			$is_purchasable = true;
		}
		return $is_purchasable;
	}

	/**
	 * Redirect to the cart when editing a price "in-cart".
	 *
	 * @since   3.0.0
	 * @param  string $url
	 * @return string
	 */
	public function edit_in_cart_redirect( $url ) {
		/**
		 * `wc_nyp_redirect_to_cart_after_edit` filter.
		 *
		 * @since 3.8.0
		 * @param bool $redirect_to_cart Whether to redirect to the cart after editing an NYP item in the cart. Default true.
		 */
		if ( $this->is_edit_success && apply_filters( 'wc_nyp_redirect_to_cart_after_edit', ! wp_doing_ajax() ) ) {
			return wc_get_cart_url();
		}
		return $url;
	}


	/**
	 * Filter the displayed notice after redirecting to the cart when editing a price "in-cart".
	 *
	 * @since   3.0.0
	 * @param  string $message
	 * @return string
	 */
	public function edit_in_cart_redirect_message( $message ) {
		if ( $this->is_edit_success ) {
			return esc_html__( 'Cart updated.', 'wc_name_your_price' );
		}
		return $message;
	}

	/**
	 * Add cart session data.
	 *
	 * @param array $cart_item_data extra cart item data we want to pass into the item.
	 * @param int   $product_id contains the id of the product to add to the cart.
	 * @param int   $variation_id ID of the variation being added to the cart.
	 * @since 1.0
	 */
	public function add_cart_item_data( $cart_item_data, $product_id, $variation_id ) {

		// phpcs:disable WordPress.Security.NonceVerification

		// An NYP item can either be a product or variation.
		$nyp_id = $variation_id ? $variation_id : $product_id;

		$suffix  = WC_Name_Your_Price_Helpers::get_suffix( $nyp_id );
		$product = WC_Name_Your_Price_Helpers::maybe_get_product_instance( $nyp_id );

		// Is this an NYP item?
		if ( WC_Name_Your_Price_Helpers::is_nyp( $nyp_id ) ) {

			// Updating container in cart?
			if ( isset( $_POST['update-price'] ) && isset( $_POST['_nypnonce'] ) && wp_verify_nonce( sanitize_key( $_POST['_nypnonce'] ), 'nyp-nonce' ) ) {

				$updating_cart_key = wc_clean( wp_unslash( $_POST['update-price'] ) );

				if ( isset( WC()->cart->cart_contents[ $updating_cart_key ] ) ) {

					// Stash the existing item out of cart_contents temporarily.
					$this->stashed_cart_items[ $updating_cart_key ] = WC()->cart->cart_contents[ $updating_cart_key ];
					unset( WC()->cart->cart_contents[ $updating_cart_key ] );

					$this->updating_cart_item = array(
						'cart_item_key' => $updating_cart_key, // qit-ignore: parent-item-key
						'product_id'    => (int) $nyp_id,
					);
				}
			}

			// The Store API passes the validated price in $cart_item_data. Don't read the request there, or a query string
			// could add a price that wasn't validated.
			$read_request = ! WC()->is_store_api_request();

			// get_posted_price() removes the thousands separators.
			$posted_price = ! empty( $cart_item_data['nyp'] ) ? $cart_item_data['nyp'] : ( $read_request ? WC_Name_Your_Price_Helpers::get_posted_price( $product, $suffix ) : '' );

			if ( $posted_price ) {
				$cart_item_data['nyp'] = (float) $posted_price;
			}
		} else {
			// Never let a price passed in from elsewhere (e.g. the Store API) through for a product that isn't NYP.
			unset( $cart_item_data['nyp'] );
		}

		return $cart_item_data;
	}

	/**
	 * Adjust the product based on cart session data.
	 *
	 * @param  array $cart_item $cart_item['data'] is product object in session
	 * @param  array $values cart item array
	 * @since 1.0
	 */
	public function get_cart_item_from_session( $cart_item, $values ) {

		// set_cart_item() drops the price if the product isn't NYP (anymore).
		if ( isset( $values['nyp'] ) ) {
			$cart_item['nyp'] = $values['nyp'];

			$cart_item = $this->set_cart_item( $cart_item );
		}

		return $cart_item;
	}

	/**
	 * Change the price of the item in the cart.
	 *
	 * Sets the entered price on the product. When prices include tax, `filter_entered_price()` adjusts it for the
	 * customer's tax when it's read. See src/Compatibility/Multicurrency/README.md.
	 *
	 * @since 3.0
	 *
	 * @param  array $cart_item
	 * @return  array
	 */
	public function set_cart_item( $cart_item ) {

		// Only an NYP product takes the entered price. Drop it from anything else so it isn't shown or saved either.
		if ( isset( $cart_item['nyp'] ) && isset( $cart_item['data'] ) && ! WC_Name_Your_Price_Helpers::is_nyp( $cart_item['data'] ) ) {
			unset( $cart_item['nyp'] );
			return $cart_item;
		}

		// Adjust price in cart if nyp is set.
		if ( isset( $cart_item['nyp'] ) && isset( $cart_item['data'] ) ) {

			$product = $cart_item['data'];
			$price   = $cart_item['nyp'];

			$product->set_price( $price );
			$product->set_sale_price( $price );
			$product->set_regular_price( $price );

			$this->entered_price_products->attach( $product );

			// Subscription-specific price.
			if ( $product->is_type( array( 'subscription', 'subscription_variation' ) ) ) {
				$product->update_meta_data( '_subscription_price', $price );
			}
		}

		return $cart_item;
	}

	/**
	 * Validate an NYP product before adding to cart.
	 *
	 * @since 1.0
	 *
	 * @param  int    $product_id     - Contains the ID of the product.
	 * @param  int    $quantity       - Contains the quantity of the item.
	 * @param  int    $variation_id   - Contains the ID of the variation.
	 * @param  array  $variation      - Attribute values.
	 * @param  array  $cart_item_data - Extra cart item data we want to pass into the item.
	 * @return bool
	 */
	public function validate_add_cart_item( $passed, $product_id, $quantity, $variation_id = '', $variations = '', $cart_item_data = array() ) {

		// Skip legacy validation on Store API requests.
		if ( wc()->is_rest_api_request() ) {
			return $passed;
		}

		$nyp_id  = $variation_id ? $variation_id : $product_id;
		$product = WC_Name_Your_Price_Helpers::maybe_get_product_instance( $nyp_id );

		// Skip if not a product or NYP product - send original status back.
		if ( ! $product || ! WC_Name_Your_Price_Helpers::is_nyp( $product ) ) {
			return $passed;
		}

		$suffix = WC_Name_Your_Price_Helpers::get_suffix( $nyp_id );

		// Get_posted_price() runs the price through the standardize_number() helper.
		$price = isset( $cart_item_data['nyp'] ) ? $cart_item_data['nyp'] : WC_Name_Your_Price_Helpers::get_posted_price( $product, $suffix );

		// Validate.
		try {

			$this->validate_price( $product, $quantity, $price, '', array( 'throw_exception' => true ) );

		} catch ( Exception $e ) {

			if ( $e->getMessage() ) {

				// translators: %1$s is the product title. %2$s is the reason it cannot be added to the cart.
				$notice = sprintf( wp_kses_post( __( '&quot;%1$s&quot; could not be added to the cart. %2$s', 'wc_name_your_price' ) ), $product->get_title(), $e->getMessage() );

				wc_add_notice( $notice, 'error' );
			}

			$passed = false;

		}

		return $passed;
	}

	/**
	 * Restore stashed cart items back into cart_contents if add to cart validation failed.
	 *
	 * @since 3.8.0
	 *
	 * @param  bool   $passed
	 * @param  int    $product_id
	 * @param  int    $quantity
	 * @param  int    $variation_id
	 * @param  array  $variations
	 * @param  array  $cart_item_data
	 * @return bool
	 */
	public function restore_stashed_cart_items_on_failure( $passed, $product_id, $quantity, $variation_id = '', $variations = '', $cart_item_data = array() ) {
		if ( ! $passed && ! empty( $this->stashed_cart_items ) ) {
			foreach ( $this->stashed_cart_items as $key => $stashed_item ) {
				WC()->cart->cart_contents[ $key ] = $stashed_item;
			}
			$this->stashed_cart_items = array();
			$this->updating_cart_item = array();
		}

		return $passed;
	}

	/**
	 * Handle cleanup and set redirect flag on successful cart item update.
	 *
	 * @since 3.8.0
	 *
	 * @param string $cart_item_key
	 * @param int    $product_id
	 * @param int    $quantity
	 * @param int    $variation_id
	 * @param array  $variation
	 * @param array  $cart_item_data
	 */
	public function on_add_to_cart_success( $cart_item_key, $product_id, $quantity, $variation_id, $variation, $cart_item_data ) {
		$added_id = (int) ( $variation_id ? $variation_id : $product_id );

		// Another item, such as a bundled item, can be added while the edited item is.
		if ( ! empty( $this->updating_cart_item ) && $added_id === $this->updating_cart_item['product_id'] ) {
			$updating_cart_key        = $this->updating_cart_item['cart_item_key'];
			$this->updating_cart_item = array();

			// Clear temporary stash entry.
			unset( $this->stashed_cart_items[ $updating_cart_key ] );

			// Remove old item if a different cart key was generated for the new item.
			if ( $updating_cart_key !== $cart_item_key && isset( WC()->cart->cart_contents[ $updating_cart_key ] ) ) {
				WC()->cart->remove_cart_item( $updating_cart_key );
			}

			// Mark edit operation as successful so redirect and notice filters trigger.
			$this->is_edit_success = true;
		}
	}

	/**
	 * Re-validate prices on cart load.
	 * Specifically we are looking to prevent smart/quick pay gateway buttons completing an order that is invalid.
	 */
	public function check_cart_items() {

		// Skip legacy validation on Store API requests.
		if ( wc()->is_rest_api_request() ) {
			return;
		}

		foreach ( WC()->cart->cart_contents as $cart_item_key => $cart_item ) {

			// An NYP item without an entered price (made NYP while in the cart, say) would be charged its saved price.
			if ( isset( $cart_item['nyp'] ) || $this->needs_entered_price( $cart_item ) ) {
				$price = isset( $cart_item['nyp'] ) ? $cart_item['nyp'] : '';

				try {

					$this->validate_price( $cart_item['data'], $cart_item['quantity'], $price, '', array( 'throw_exception' => true ) );

				} catch ( Exception $e ) {

					if ( $e->getMessage() ) {

						// translators: %1$s is the product title. %2$s is the reason it cannot be purchased.
						$notice = sprintf( wp_kses_post( __( '&quot;%1$s&quot; cannot be purchased. %2$s', 'wc_name_your_price' ) ), $cart_item['data']->get_title(), $e->getMessage() );

						wc_add_notice( $notice, 'error' );

					}
				}
			}
		}
	}

	/**
	 * Whether a cart item is an NYP product charged its own price, so it must have an entered price.
	 *
	 * A bundled item that isn't priced individually is paid for in its bundle's price, and Mix and Match has no price
	 * input for its child items.
	 *
	 * @since 4.0.0
	 *
	 * @param  array $cart_item The cart item.
	 * @return bool
	 */
	public function needs_entered_price( $cart_item ) {

		if ( ! isset( $cart_item['data'] ) || ! WC_Name_Your_Price_Helpers::is_nyp( $cart_item['data'] ) ) {
			return false;
		}

		$needs_price = true;

		if ( ! empty( $cart_item['bundled_by'] ) && function_exists( 'wc_pb_get_bundled_cart_item_container' ) ) {
			$container    = wc_pb_get_bundled_cart_item_container( $cart_item );
			$bundled_item = $container && isset( $cart_item['bundled_item_id'] ) && is_callable( array( $container['data'], 'get_bundled_item' ) ) ? $container['data']->get_bundled_item( $cart_item['bundled_item_id'] ) : false;
			$needs_price  = ! $bundled_item || $bundled_item->is_priced_individually();
		} elseif ( ! empty( $cart_item['mnm_container'] ) ) {
			$needs_price = false;
		}

		/**
		 * `wc_nyp_cart_item_needs_entered_price` filter.
		 *
		 * @since 4.0.0
		 *
		 * @param bool  $needs_price Whether the cart item must have a valid entered price to be purchased.
		 * @param array $cart_item   The cart item.
		 */
		return (bool) apply_filters( 'wc_nyp_cart_item_needs_entered_price', $needs_price, $cart_item );
	}

	/**
	 * Validate an NYP product's price is valid.
	 *
	 * @since 3.0
	 *
	 * @param  int|WC_Product   $product
	 * @param  int     $quantity
	 * @param  string  $price
	 * @param  string  $period - Unused since 4.0.0, when variable billing periods were removed.
	 * @param  array|string  $args {
	 *      Optional. An array of arguments.
	 *      @type string $context           The type of validation. Default is 'add-to-cart'. - Currently unused.
	 *      @type bool   $throw_exception   Throw an exception instead of returning bool.
	 * }
	 *
	 * @param  bool    $deprecated - When true returns the string error message. - Deprecated 3.5.0.
	 * @return boolean
	 * @throws Exception When price validation fails and throw_exception arg is true.
	 */
	public function validate_price( $product, $quantity, $price, $period = '', $args = array(), $deprecated = false ) {

		$passed_validation = true;

		$defaults = array(
			'context'         => is_string( $args ) ? $args : 'add-to-cart', // Back in the day, args was a string and was used to pass context.
			'throw_exception' => false,
		);

		if ( $deprecated ) {
			wc_deprecated_argument( 'return_error', '3.5.0', 'Passing $return_error to the validate_price() method is deprecated. Use $args["throw_exception"] instead to return an Exception.' );
		}

		$args = wp_parse_args( $args, $defaults );

		try {

			// Sanity check.
			$product = WC_Name_Your_Price_Helpers::maybe_get_product_instance( $product );

			if ( ! ( $product instanceof WC_Product ) ) {
				$reason = esc_html__( 'This is not a valid product.', 'wc_name_your_price' );
				throw new Exception( $reason );
			}

			$product_id    = $product->get_id();
			$product_title = $product->get_title();

			// Get minimum price.
			$minimum = WC_Name_Your_Price_Helpers::get_minimum_price( $product );

			// Get maximum price.
			$maximum = WC_Name_Your_Price_Helpers::get_maximum_price( $product );

			// Minimum error template.
			$min_hidden = WC_Name_Your_Price_Helpers::is_minimum_hidden( $product );

			// Check that it is a positive numeric value.
			if ( ! is_numeric( $price ) || is_infinite( $price ) || floatval( $price ) < 0 ) {

				$reason = esc_html__( 'Please enter a valid, positive number.', 'wc_name_your_price' );

				throw new Exception( $reason );

				// Check that it is greater than minimum price.
			} elseif ( $minimum && floatval( $price ) < floatval( $minimum ) ) {

				if ( $min_hidden ) {
					$reason = esc_html__( 'Please enter a higher amount.', 'wc_name_your_price' );
				} else {
					// translators: %s is the minimum price.
					$reason = sprintf( esc_html__( 'Please enter at least %s.', 'wc_name_your_price' ), wc_price( $minimum ) );
				}

				throw new Exception( $reason );

				// Check that it is less than maximum price.
			} elseif ( $maximum && floatval( $price ) > floatval( $maximum ) ) {

				// translators: %s is the maximum price.
				$reason = sprintf( esc_html__( 'Please enter less than or equal to %s.', 'wc_name_your_price' ), wc_price( $maximum ) );

				throw new Exception( $reason );

			}
		} catch ( Exception $e ) {

			$passed_validation = false;

			if ( $e->getMessage() ) {

				// Return the error message. Formerly used by CoCart integration.
				if ( $deprecated ) {

					return $e->getMessage();

				} elseif ( $args['throw_exception'] ) {

					// Throw the error as an exception.
					// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
					throw new Exception( $e->getMessage() );

				}
			}
		}

		return $passed_validation;
	}


	/**
	 * Regenerate a cart ID that *only* includes the Product ID
	 *
	 * @since 3.6.0
	 *
	 * @param string cart item key.
	 * @param int   $product_id - id of the product the key is being generated for.
	 * @param int   $variation_id of the product the key is being generated for.
	 * @param array $variation data for the cart item.
	 * @param array $cart_item_data other cart item data passed which affects this items uniqueness in the cart.
	 * @return string
	 */
	public function force_sold_individually( $cart_id, $product_id, $variation_id, $variation, $cart_item_data ) {

		$nyp_id = $variation_id ? $variation_id : $product_id;

		if ( WC_Name_Your_Price_Helpers::is_nyp( $nyp_id ) ) {

			$product = wc_get_product( $product_id );

			if ( $product->is_sold_individually() ) {

				$id_parts = array( $product_id );

				$cart_id = md5( implode( '_', $id_parts ) );

			}
		}

		return $cart_id;
	}

	/**
	 * ---------------------------------------------------------------------------------
	 * Tax
	 * ---------------------------------------------------------------------------------
	 */

	/**
	 * Give a cart item's product the price that WooCommerce turns back into the entered price, tax included.
	 *
	 * When prices include tax, WooCommerce takes the store's base tax off a price and adds the customer's own, or
	 * takes it off without adding any for a tax exempt customer. That keeps a merchant's price before tax the same for
	 * every customer, but the customer typed the entered price, so it's the total they expect to pay.
	 * See: https://github.com/Backcourt/woocommerce-name-your-price/issues/310
	 *
	 * Filtered when the price is read, so that it follows the customer's address as it changes at checkout. It multiplies
	 * whatever price the product has, so it also applies to costs other extensions add with `set_price()`, such as add-ons.
	 * Known limitations and the order of the price filters: src/Compatibility/Multicurrency/README.md.
	 *
	 * @since 4.0.0
	 *
	 * @param  mixed      $price   The price.
	 * @param  WC_Product $product The product.
	 * @return mixed
	 */
	public function filter_entered_price( $price, $product ) {

		if ( ! is_numeric( $price ) || ! $this->entered_price_products->contains( $product ) ) {
			return $price;
		}

		return $this->get_price_including_customer_tax( (float) $price, $product );
	}

	/**
	 * Get the price that the current customer pays in full, tax included, in a store whose prices include tax.
	 *
	 * The reverse of `WC_Cart_Totals::adjust_non_base_location_price()` and `WC_Cart_Totals::remove_item_base_taxes()`.
	 *
	 * @since 4.0.0
	 *
	 * @param  float      $price   The price the customer entered.
	 * @param  WC_Product $product The product.
	 * @return float
	 */
	public function get_price_including_customer_tax( $price, $product ) {

		if ( ! wc_prices_include_tax() || ! $product->is_taxable() || ! WC()->customer instanceof WC_Customer ) {
			return $price;
		}

		/**
		 * `wc_nyp_price_includes_customer_tax` filter.
		 *
		 * Return false to charge an entered price the way WooCommerce charges any other price that includes tax: the
		 * store's base tax is taken off, and the customer's own tax is added.
		 *
		 * @since 4.0.0
		 *
		 * @param bool       $includes_customer_tax Whether the customer pays the price they entered, whatever their tax.
		 * @param WC_Product $product               The product.
		 */
		if ( ! apply_filters( 'wc_nyp_price_includes_customer_tax', true, $product ) ) {
			return $price;
		}

		$adjust_non_base_location_prices = apply_filters( 'woocommerce_adjust_non_base_location_prices', true );
		$base_tax_rates                  = WC_Tax::get_base_tax_rates( $product->get_tax_class( 'unfiltered' ) );

		if ( WC()->customer->get_is_vat_exempt() ) {
			// WooCommerce takes off the base tax, or the customer's own tax without the adjustment. Add it on beforehand.
			$removed_rates = $adjust_non_base_location_prices ? $base_tax_rates : WC_Tax::get_rates( $product->get_tax_class(), WC()->customer );
			return $price + array_sum( WC_Tax::calc_tax( $price, $removed_rates, false ) );
		}

		if ( ! $adjust_non_base_location_prices ) {
			return $price;
		}

		$tax_rates = WC_Tax::get_rates( $product->get_tax_class(), WC()->customer );

		if ( $tax_rates === $base_tax_rates ) {
			return $price;
		}

		// Take off the customer's tax, then add the base tax that WooCommerce will take off again.
		$price_excluding_tax = $price - array_sum( WC_Tax::calc_tax( $price, $tax_rates, true ) );

		return $price_excluding_tax + array_sum( WC_Tax::calc_tax( $price_excluding_tax, $base_tax_rates, false ) );
	}

	/**
	 * ---------------------------------------------------------------------------------
	 * Deprecated Functions
	 * ---------------------------------------------------------------------------------
	 */

	/**
	 * Change the price of the item in the cart.
	 *
	 * @since 1.0
	 * @deprecated 3.0
	 */
	public function add_cart_item( $cart_item ) {
		wc_deprecated_function( 'WC_Name_Your_Price_Cart::add_cart_item', '3.0', 'Renamed to set_cart_item()' );
		return $this->set_cart_item( $cart_item );
	}
} // End class.
