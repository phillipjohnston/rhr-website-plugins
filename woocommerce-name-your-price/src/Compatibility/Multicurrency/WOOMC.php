<?php
/**
 * WC Multicurrency Compatibility
 *
 * Price conversion was previously shipped by WC Multicurrency as its `WOOMC\Integration\WCNameYourPrice` class. From NYP 4.0
 * it lives here. WC Multicurrency 5.3.0+ no longer loads its own copy for NYP 4.0, and NYP replaces it in older versions.
 *
 * @package  WooCommerce Name Your Price/Compatibility
 * @since    4.0.0
 * @version  4.0.0
 */

namespace Backcourt\NameYourPrice\Compatibility\Multicurrency;

use Backcourt\NameYourPrice\Traits\Singleton;

defined( 'ABSPATH' ) || exit;

/**
 * WOOMC class
 **/
class WOOMC extends AbstractMulticurrency {
	use Singleton;
	use CurrencyPrices;

	/**
	 * WC Multicurrency's early hook priority (`AbstractApp::HOOK_PRIORITY_EARLY`).
	 *
	 * @var int
	 */
	const PRICE_PRIORITY = -4242;

	/**
	 * WC Multicurrency's late hook priority (`AbstractApp::HOOK_PRIORITY_LATE`).
	 *
	 * @var int
	 */
	const SESSION_PRIORITY = 4242;

	/**
	 * WC Multicurrency's own NYP integration, which versions before 5.3.0 still load and NYP replaces.
	 *
	 * @var string
	 */
	const LEGACY_INTEGRATION = 'WOOMC\Integration\WCNameYourPrice';

	/**
	 * Initialize.
	 */
	protected function setup() {

		// Prices set for each currency.
		$this->add_currency_prices_hooks();

		// Admin metabox fields.
		add_action( 'admin_enqueue_scripts', array( $this, 'hide_general_tab_currency_prices' ), 30 );

		// Analytics exchange rates.
		add_filter( 'wc_nyp_analytics_order_exchange_rate', array( $this, 'get_order_exchange_rate' ), 10, 3 );
		add_filter( 'wc_nyp_analytics_current_exchange_rate', array( $this, 'get_current_exchange_rate' ), 10, 3 );

		// Price conversion, on the front end only, as WC Multicurrency did.
		if ( ! is_admin() || wp_doing_ajax() ) {
			$this->maybe_add_price_hooks();
		}
	}

	/**
	 * Attach the price conversion hooks.
	 */
	public function add_price_hooks() {

		parent::add_price_hooks();

		// Return the entered price instead of converting it. Must run before the same hook in WC Multicurrency's Subscriptions integration.
		add_filter( 'woocommerce_multicurrency_pre_product_get_price', array( $this, 'pre_product_get_price' ), self::PRICE_PRIORITY - 1, 4 );
	}

	/**
	 * ---------------------------------------------------------------------------------
	 * Prices set for each currency.
	 * ---------------------------------------------------------------------------------
	 */

	/**
	 * The currencies, other than the store currency, that prices can be set in.
	 *
	 * @return string[] Currency codes.
	 */
	protected function get_price_currencies() {
		return is_callable( array( '\WOOMC\API', 'extra_currencies' ) ) ? (array) \WOOMC\API::extra_currencies() : array();
	}

	/**
	 * The store currency.
	 *
	 * @return string
	 */
	protected function get_store_currency() {
		return \WOOMC\API::default_currency();
	}

	/**
	 * Hide WC Multicurrency's fixed regular and sale prices from the General tab when the product is Name Your Price.
	 *
	 * WC Multicurrency ignores them for NYP products. They are replaced by the prices for each currency in the Name
	 * Your Price tab.
	 */
	public function hide_general_tab_currency_prices() {
		if ( wp_style_is( 'wc_nyp_metabox', 'enqueued' ) ) {
			wp_add_inline_style( 'wc_nyp_metabox', '.is_nyp .woomc_pricing { display: none !important; }' );
		}
	}

	/**
	 * ---------------------------------------------------------------------------------
	 * Conversions.
	 * ---------------------------------------------------------------------------------
	 */

	/**
	 * Convert a price from the store currency to the active currency, with WC Multicurrency's fees and rounding.
	 *
	 * @param  mixed $price The price.
	 * @return mixed
	 */
	public function convert_price( $price ) {
		return \WOOMC\API::convert( $price, \WOOMC\API::active_currency(), \WOOMC\API::default_currency() );
	}

	/**
	 * Convert an amount between any two currencies, without rounding it.
	 *
	 * WC Multicurrency casts the result back to the amount's type, so pass a float or whole amounts lose their cents.
	 *
	 * @param  mixed  $amount The amount.
	 * @param  string $from   Currency the amount is in.
	 * @param  string $to     Currency to convert to.
	 * @return float
	 */
	protected function convert_between( $amount, $from, $to ) {
		return \WOOMC\API::convert_raw( (float) $amount, $to, $from );
	}

	/**
	 * ---------------------------------------------------------------------------------
	 * Cart callbacks.
	 * ---------------------------------------------------------------------------------
	 */

	/**
	 * Flag the product with the entered price, so `pre_product_get_price()` returns it instead of WC Multicurrency converting it.
	 *
	 * @param  array $cart_item The cart item.
	 * @return array
	 */
	protected function after_set_cart_item( $cart_item ) {
		$cart_item['data']->add_meta_data( 'nyp_original', $cart_item['nyp_original'] );
		$cart_item['data']->add_meta_data( 'nyp_currency', $cart_item['nyp_currency'] );
		return $cart_item;
	}

	/**
	 * Keep the remembered price and currency current when the price is edited in the cart, on the product too.
	 *
	 * @param  array $cart_item Cart item, with the new price in 'nyp'.
	 * @param  float $nyp       The new price, entered in the active currency.
	 * @return array
	 */
	public function update_edited_cart_item( $cart_item, $nyp ) {

		$cart_item = parent::update_edited_cart_item( $cart_item, $nyp );

		if ( isset( $cart_item['nyp_original'], $cart_item['data'] ) && $cart_item['data'] instanceof \WC_Product ) {
			$cart_item['data']->update_meta_data( 'nyp_original', $cart_item['nyp_original'] );
			$cart_item['data']->update_meta_data( 'nyp_currency', $cart_item['nyp_currency'] );
		}

		return $cart_item;
	}

	/**
	 * Return the entered price for NYP products in the cart, instead of letting WC Multicurrency convert it.
	 *
	 * @param  false|string|int|float $pre_value  False, unless a previous callback returned a price.
	 * @param  string|int|float       $value      The price.
	 * @param  \WC_Product|null        $product    The product.
	 * @param  string                 $price_type Regular, Sale, etc.
	 * @return false|string|int|float
	 */
	public function pre_product_get_price( $pre_value, $value, $product = null, $price_type = '' ) {

		// The subscription sign up fee is not the entered price.
		if ( false !== $pre_value || '_subscription_sign_up_fee' === $price_type || ! $product instanceof \WC_Product ) {
			return $pre_value;
		}

		$entered_price    = $product->get_meta( 'nyp_original' );
		$entered_currency = $product->get_meta( 'nyp_currency' );

		if ( ! $entered_price || ! is_numeric( $entered_price ) || ! $entered_currency || ! is_string( $entered_currency ) ) {
			return $pre_value;
		}

		if ( \WOOMC\API::is_currency_active( $entered_currency ) ) {
			return $entered_price;
		}

		return \WOOMC\API::convert( $entered_price, \WOOMC\API::active_currency(), $entered_currency );
	}

	/**
	 * ---------------------------------------------------------------------------------
	 * Analytics callbacks.
	 * ---------------------------------------------------------------------------------
	 */

	/**
	 * Get the rate WC Multicurrency stored on the order at checkout.
	 *
	 * `_woomc_rate` is the multiplier from the order currency to `_woomc_store_currency`; WC Multicurrency's own order report
	 * multiplies order amounts by it. It is only usable when that store currency is our base currency.
	 *
	 * @param mixed    $rate  Rate already resolved by another callback.
	 * @param \WC_Order $order The order.
	 * @param string   $base  Base currency code.
	 * @return mixed
	 */
	public function get_order_exchange_rate( $rate, $order, $base ) {

		if ( null !== $rate ) {
			return $rate;
		}

		$store_currency = (string) $order->get_meta( '_woomc_store_currency' );
		$woomc_rate     = (float) $order->get_meta( '_woomc_rate' );

		if ( $woomc_rate > 0 && $store_currency === $base ) {
			return array(
				'rate'   => $woomc_rate,
				'source' => 'woomc',
			);
		}

		return $rate;
	}

	/**
	 * Get WC Multicurrency's live rate from the order currency to the base currency.
	 *
	 * Orders placed through the Store API (Cart and Checkout blocks) don't get `_woomc_rate`, because WC Multicurrency
	 * stores it on woocommerce_checkout_create_order, which the Store API doesn't fire. NYP records this live rate on the
	 * order at checkout instead, when it is the rate that applied.
	 *
	 * @param mixed    $rate  Rate already resolved by another callback.
	 * @param \WC_Order $order The order.
	 * @param string   $base  Base currency code.
	 * @return mixed
	 */
	public function get_current_exchange_rate( $rate, $order, $base ) {

		if ( null !== $rate || ! class_exists( 'WOOMC\API' ) || ! class_exists( 'WOOMC\Rate\Storage' ) || \WOOMC\API::default_currency() !== $base ) {
			return $rate;
		}

		// The same call WC Multicurrency uses to fill `_woomc_rate` at checkout: store currency to order currency, which is our order-to-base multiplier.
		$live = (float) ( new \WOOMC\Rate\Storage() )->get_rate( $base, (string) $order->get_currency() );

		if ( $live > 0 ) {
			return array(
				'rate'   => $live,
				'source' => 'woomc',
			);
		}

		return $rate;
	}
}
