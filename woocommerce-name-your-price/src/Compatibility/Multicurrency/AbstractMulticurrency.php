<?php
/**
 * Multicurrency Compatibility
 *
 * Shared price conversion for multicurrency plugins. Each plugin's module extends this and supplies its own conversions.
 *
 * The customer enters a price in the active currency. It is remembered in the cart item as `nyp_original`, along with
 * the currency it was entered in as `nyp_currency`, and `nyp` is converted from those whenever the cart is loaded, so
 * switching currency back and forth does not drift and restores the exact price entered.
 *
 * @package  WooCommerce Name Your Price/Compatibility
 * @since    4.0.0
 * @version  4.0.0
 */

namespace Backcourt\NameYourPrice\Compatibility\Multicurrency;

defined( 'ABSPATH' ) || exit;

/**
 * AbstractMulticurrency class
 **/
abstract class AbstractMulticurrency {

	/**
	 * Priority of the NYP price conversion filters.
	 *
	 * @var int
	 */
	const PRICE_PRIORITY = 10;

	/**
	 * Priority of the cart session filter. Must run after NYP's own, at 11.
	 *
	 * @var int
	 */
	const SESSION_PRIORITY = 20;

	/**
	 * Class of the NYP integration the plugin itself shipped before NYP 4.0, if any. NYP replaces it.
	 *
	 * @var string
	 */
	const LEGACY_INTEGRATION = '';

	/**
	 * Convert a price from the store currency to the active currency, as the plugin displays prices.
	 *
	 * @param  mixed $price The price.
	 * @return mixed
	 */
	abstract public function convert_price( $price );

	/**
	 * Convert an amount between any two currencies, without rounding it for display.
	 *
	 * @param  mixed  $amount The amount.
	 * @param  string $from   Currency the amount is in.
	 * @param  string $to     Currency to convert to.
	 * @return mixed
	 */
	abstract protected function convert_between( $amount, $from, $to );

	/**
	 * The currency the customer is shopping in.
	 *
	 * @return string
	 */
	protected function get_active_currency() {
		return get_woocommerce_currency();
	}

	/**
	 * Attach the price conversion hooks, in place of the plugin's own NYP integration if it still runs one.
	 *
	 * Plugins that shipped their own integration register it by `init`, so replace it once they have, before the cart
	 * is loaded from the session on `wp_loaded`.
	 */
	protected function maybe_add_price_hooks() {
		if ( static::LEGACY_INTEGRATION ) {
			add_action( 'wp_loaded', array( $this, 'replace_legacy_integration' ), 0 );
		} elseif ( $this->is_converting() ) {
			$this->add_price_hooks();
		}
	}

	/**
	 * Remove the plugin's own NYP integration, if it is running, and attach the price conversion hooks instead.
	 *
	 * Older plugin versions still load their integration with NYP 4.0. Both would convert prices, and theirs misses
	 * parts of NYP 4.0, such as the list of suggested prices, so ours takes over, just as newer versions leave it to.
	 */
	public function replace_legacy_integration() {
		if ( $this->is_converting() ) {
			$this->remove_legacy_integration();
			$this->add_price_hooks();
		}
	}

	/**
	 * Whether the plugin is converting prices.
	 *
	 * Checked on `wp_loaded` for plugins with a legacy integration, by when every plugin has loaded.
	 *
	 * @return bool
	 */
	protected function is_converting() {
		return true;
	}

	/**
	 * Remove every hook the plugin's own NYP integration has attached.
	 *
	 * Removes each callback of the integration's instance, whatever it hooks, so it doesn't depend on the hooks a
	 * particular version used.
	 */
	protected function remove_legacy_integration() {
		global $wp_filter;

		$class = static::LEGACY_INTEGRATION;

		if ( ! $class || ! class_exists( $class, false ) ) {
			return;
		}

		foreach ( $wp_filter as $tag => $hook ) {
			foreach ( $hook->callbacks as $priority => $callbacks ) {
				foreach ( $callbacks as $callback ) {
					if ( is_array( $callback['function'] ) && $callback['function'][0] instanceof $class ) {
						remove_filter( $tag, $callback['function'], $priority );
					}
				}
			}
		}
	}

	/**
	 * Attach the price conversion hooks.
	 */
	public function add_price_hooks() {

		// Convert NYP prices.
		add_filter( 'wc_nyp_raw_suggested_price', array( $this, 'convert_nyp_prices' ), static::PRICE_PRIORITY, 3 );
		add_filter( 'wc_nyp_raw_minimum_price', array( $this, 'convert_nyp_prices' ), static::PRICE_PRIORITY, 3 );
		add_filter( 'wc_nyp_raw_maximum_price', array( $this, 'convert_nyp_prices' ), static::PRICE_PRIORITY, 3 );
		add_filter( 'wc_nyp_suggested_prices', array( $this, 'convert_suggested_prices' ), static::PRICE_PRIORITY, 2 );

		// Remember the currency the price was entered in.
		add_filter( 'woocommerce_order_again_cart_item_data', array( $this, 'convert_order_again_price' ), 10, 3 );
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'add_initial_currency' ), 20 );
		add_filter( 'woocommerce_get_cart_item_from_session', array( $this, 'convert_cart_currency' ), static::SESSION_PRIORITY );

		// Convert cart editing price.
		add_filter( 'wc_nyp_edit_in_cart_args', array( $this, 'edit_in_cart_args' ) );
		add_filter( 'wc_nyp_get_initial_price', array( $this, 'get_initial_price' ), 10, 3 );

		// Keep the remembered price current when it is edited in the cart.
		add_filter( 'wc_nyp_edited_cart_item', array( $this, 'update_edited_cart_item' ), 10, 2 );
	}

	/**
	 * ---------------------------------------------------------------------------------
	 * Price callbacks.
	 * ---------------------------------------------------------------------------------
	 */

	/**
	 * Convert the NYP suggested, minimum and maximum prices.
	 *
	 * @param  mixed      $price      The price.
	 * @param  int        $product_id Product ID.
	 * @param  \WC_Product $product    The product.
	 * @return mixed
	 */
	public function convert_nyp_prices( $price, $product_id = 0, $product = null ) {
		return ! $price || ! is_numeric( $price ) ? $price : $this->convert_price( $price );
	}

	/**
	 * Convert the amounts in the list of suggested prices.
	 *
	 * @param  array      $suggested_prices Suggested prices, each with a 'price' and a 'default' flag.
	 * @param  \WC_Product $product          The product.
	 * @return array
	 */
	public function convert_suggested_prices( $suggested_prices, $product = null ) {

		if ( ! is_array( $suggested_prices ) ) {
			return $suggested_prices;
		}

		foreach ( $suggested_prices as $key => $suggested_price ) {
			if ( isset( $suggested_price['price'] ) && is_numeric( $suggested_price['price'] ) ) {
				$suggested_prices[ $key ]['price'] = $this->convert_price( $suggested_price['price'] );
			}
		}

		return $suggested_prices;
	}

	/**
	 * ---------------------------------------------------------------------------------
	 * Cart callbacks.
	 * ---------------------------------------------------------------------------------
	 */

	/**
	 * Store the currency the price was entered in when the item is added to the cart.
	 *
	 * @param  array $cart_item_data The cart item data.
	 * @return array
	 */
	public function add_initial_currency( $cart_item_data ) {

		if ( isset( $cart_item_data['nyp'] ) ) {
			$cart_item_data['nyp_currency'] = $this->get_active_currency();
			$cart_item_data['nyp_original'] = $cart_item_data['nyp'];
		}

		return $cart_item_data;
	}

	/**
	 * Convert the price of an order being ordered again into the currency being shopped in.
	 *
	 * The price comes from the order, so it's in the order's currency. It's converted before WooCommerce validates
	 * the item against the minimum and maximum, which are in the currency being shopped in, and the order's price and
	 * currency are remembered, so that switching back to that currency gives the order's price exactly.
	 * See: https://github.com/Backcourt/woocommerce-name-your-price/issues/311
	 *
	 * @param  array                  $cart_item_data The cart item data, with the order's price in 'nyp'.
	 * @param  \WC_Order_Item_Product $item           The order item.
	 * @param  \WC_Order              $order          The order.
	 * @return array
	 */
	public function convert_order_again_price( $cart_item_data, $item, $order ) {

		if ( ! isset( $cart_item_data['nyp'] ) || ! is_numeric( $cart_item_data['nyp'] ) || ! $order instanceof \WC_Order || ! $order->get_currency() ) {
			return $cart_item_data;
		}

		$order_currency  = $order->get_currency();
		$active_currency = $this->get_active_currency();

		$cart_item_data['nyp_currency'] = $order_currency;
		$cart_item_data['nyp_original'] = $cart_item_data['nyp'];

		if ( $order_currency !== $active_currency ) {
			$cart_item_data['nyp'] = $this->convert_between( $cart_item_data['nyp'], $order_currency, $active_currency );
		}

		return $cart_item_data;
	}

	/**
	 * Convert the entered price into the active currency when the cart is loaded from the session.
	 *
	 * Runs after NYP has set the price from the stored `nyp`, so the converted price is set on the product again.
	 *
	 * @param  array $cart_item The cart item, with the values stored in the session.
	 * @return array
	 */
	public function convert_cart_currency( $cart_item ) {

		// Items added before the currency was remembered were entered while nothing converted, so in the store currency.
		if ( isset( $cart_item['nyp'] ) && ! isset( $cart_item['nyp_currency'] ) ) {
			$cart_item['nyp_currency'] = get_option( 'woocommerce_currency' );
			$cart_item['nyp_original'] = $cart_item['nyp'];
		}

		if ( ! isset( $cart_item['nyp'], $cart_item['nyp_original'], $cart_item['nyp_currency'], $cart_item['data'] ) ) {
			return $cart_item;
		}

		$active_currency = $this->get_active_currency();

		$cart_item['nyp'] = $cart_item['nyp_currency'] === $active_currency ? $cart_item['nyp_original'] : $this->convert_between( $cart_item['nyp_original'], $cart_item['nyp_currency'], $active_currency );

		return $this->after_set_cart_item( \WC_Name_Your_Price_Cart::get_instance()->set_cart_item( $cart_item ) );
	}

	/**
	 * Adjust the cart item's product after the converted price has been set on it.
	 *
	 * @param  array $cart_item The cart item.
	 * @return array
	 */
	protected function after_set_cart_item( $cart_item ) {
		return $cart_item;
	}

	/**
	 * Add the active currency to the edit in cart link.
	 *
	 * @param  array $args The args appended to the edit link.
	 * @return array
	 */
	public function edit_in_cart_args( $args ) {
		$args['nyp_currency'] = $this->get_active_currency();
		return $args;
	}

	/**
	 * Convert the price being edited from the cart, if the currency has changed since.
	 *
	 * @param  string     $initial_price The price.
	 * @param  \WC_Product $product       The product.
	 * @param  string     $suffix        Needed for composites and bundles.
	 * @return string
	 */
	public function get_initial_price( $initial_price, $product, $suffix ) {

		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( empty( $_GET[ 'nyp_raw' . $suffix ] ) || empty( $_GET['nyp_currency'] ) ) {
			return $initial_price;
		}

		$from_currency   = wc_clean( wp_unslash( $_GET['nyp_currency'] ) );
		$active_currency = $this->get_active_currency();

		if ( $from_currency !== $active_currency ) {
			$raw_price     = wc_clean( wp_unslash( $_GET[ 'nyp_raw' . $suffix ] ) );
			$initial_price = (string) $this->convert_between( $raw_price, $from_currency, $active_currency );
		}
		// phpcs:enable

		return $initial_price;
	}

	/**
	 * Keep the remembered price and currency current when the price is edited in the cart.
	 *
	 * Otherwise the original price is restored the next time the cart is loaded from the session.
	 *
	 * @param  array $cart_item Cart item, with the new price in 'nyp'.
	 * @param  float $nyp       The new price, entered in the active currency.
	 * @return array
	 */
	public function update_edited_cart_item( $cart_item, $nyp ) {

		if ( isset( $cart_item['nyp_original'], $cart_item['nyp_currency'] ) ) {
			$cart_item['nyp_original'] = $nyp;
			$cart_item['nyp_currency'] = $this->get_active_currency();
		}

		return $cart_item;
	}
}
