<?php
/**
 * WooPayments Multi-Currency Compatibility
 *
 * Price conversion was previously shipped by WooPayments as its `WCPay\MultiCurrency\Compatibility\WooCommerceNameYourPrice`
 * class. From NYP 4.0 it lives here, and replaces the copy that WooPayments versions which still load it run.
 *
 * @package  WooCommerce Name Your Price/Compatibility
 * @since    4.0.0
 * @version  4.0.0
 */

namespace Backcourt\NameYourPrice\Compatibility\Multicurrency;

use Backcourt\NameYourPrice\Traits\Singleton;

defined( 'ABSPATH' ) || exit;

/**
 * WCPay class
 **/
class WCPay extends AbstractMulticurrency {
	use Singleton;

	/**
	 * WooPayments' own NYP integration, which versions that don't skip it for NYP 4.0+ still load and NYP replaces.
	 *
	 * @var string
	 */
	const LEGACY_INTEGRATION = 'WCPay\MultiCurrency\Compatibility\WooCommerceNameYourPrice';

	/**
	 * Initialize.
	 */
	protected function setup() {

		// Analytics exchange rates.
		add_filter( 'wc_nyp_analytics_order_exchange_rate', array( $this, 'get_order_exchange_rate' ), 10, 3 );

		// Price conversion.
		if ( \WCPay\MultiCurrency\MultiCurrency::is_enabled() ) {
			$this->maybe_add_price_hooks();
		}
	}

	/**
	 * Attach the price conversion hooks.
	 */
	public function add_price_hooks() {

		parent::add_price_hooks();

		// The entered price is set on the product in the cart, so WooPayments must not convert it.
		add_filter( 'wcpay_multi_currency_should_convert_product_price', array( $this, 'should_convert_product_price' ), 50, 2 );
	}

	/**
	 * ---------------------------------------------------------------------------------
	 * Conversions.
	 * ---------------------------------------------------------------------------------
	 */

	/**
	 * The currency the customer has selected.
	 *
	 * @return string
	 */
	protected function get_active_currency() {
		return WC_Payments_Multi_Currency()->get_selected_currency()->get_code();
	}

	/**
	 * Convert a price from the store currency to the selected currency, with WooPayments' charm pricing and rounding.
	 *
	 * @param  mixed $price The price.
	 * @return mixed
	 */
	public function convert_price( $price ) {
		return WC_Payments_Multi_Currency()->get_price( $price, 'product' );
	}

	/**
	 * Convert an amount between any two currencies, without rounding it.
	 *
	 * @param  mixed  $amount The amount.
	 * @param  string $from   Currency the amount is in.
	 * @param  string $to     Currency to convert to.
	 * @return mixed
	 */
	protected function convert_between( $amount, $from, $to ) {
		return WC_Payments_Multi_Currency()->get_raw_conversion( (float) $amount, $to, $from );
	}

	/**
	 * Don't let WooPayments convert the price of NYP products.
	 *
	 * In the cart the product already holds the entered price, converted to the selected currency.
	 *
	 * @param  bool       $should_convert Whether to convert the product's price.
	 * @param  \WC_Product $product        The product.
	 * @return bool
	 */
	public function should_convert_product_price( $should_convert, $product ) {
		return $should_convert && ! \WC_Name_Your_Price_Helpers::is_nyp( $product );
	}

	/**
	 * ---------------------------------------------------------------------------------
	 * Analytics callbacks.
	 * ---------------------------------------------------------------------------------
	 */

	/**
	 * Get the rate WooPayments Multi-Currency recorded for the order.
	 *
	 * Mirrors WooPayments' own Analytics conversion: prefer the Stripe settlement rate, which is already order currency to default currency,
	 * otherwise invert the rate stored at checkout, which is default currency to order currency.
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

		// Rates are relative to the default currency recorded on the order, which must be our base to be usable.
		$default_currency = (string) $order->get_meta( '_wcpay_multi_currency_order_default_currency' );
		if ( '' !== $default_currency && $default_currency !== $base ) {
			return $rate;
		}

		$stripe_rate = (float) $order->get_meta( '_wcpay_multi_currency_stripe_exchange_rate' );
		if ( $stripe_rate > 0 ) {
			return array(
				'rate'   => $stripe_rate,
				'source' => 'wcpay',
			);
		}

		$order_rate = (float) $order->get_meta( '_wcpay_multi_currency_order_exchange_rate' );
		if ( $order_rate > 0 ) {
			return array(
				'rate'   => 1 / $order_rate,
				'source' => 'wcpay',
			);
		}

		return $rate;
	}
}
