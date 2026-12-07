<?php
/**
 * Aelia Currency Converter Compatibility
 *
 * @package  WooCommerce Name Your Price/Compatibility
 * @since    3.5.0
 * @version  4.0.0
 */

namespace Backcourt\NameYourPrice\Compatibility\Multicurrency;

use Backcourt\NameYourPrice\Traits\Singleton;

defined( 'ABSPATH' ) || exit;

/**
 * Aelia Currency Converter Compatibility.
 */
class Aelia extends AbstractMulticurrency {
	use Singleton;
	use CurrencyPrices;

	/**
	 * Initialize.
	 */
	protected function setup() {

		// Price conversion.
		$this->add_price_hooks();

		// Prices set for each currency.
		$this->add_currency_prices_hooks();

		// Admin metabox fields.
		add_action( 'admin_enqueue_scripts', array( $this, 'hide_general_tab_currency_prices' ), 30 );

		// Analytics exchange rates.
		add_filter( 'wc_nyp_analytics_order_exchange_rate', array( $this, 'get_order_exchange_rate' ), 10, 3 );
		add_filter( 'wc_nyp_analytics_current_exchange_rate', array( $this, 'get_current_exchange_rate' ), 10, 3 );
	}

	/**
	 * ---------------------------------------------------------------------------------
	 * Analytics callbacks.
	 * ---------------------------------------------------------------------------------
	 */

	/**
	 * Get the rate Aelia recorded when the order was placed.
	 *
	 * Newer orders carry the rate itself. Older orders only carry base currency amounts, so derive the rate from the line subtotals.
	 *
	 * @param mixed     $rate  Rate already resolved by another callback.
	 * @param \WC_Order  $order The order.
	 * @param string    $base  Base currency code.
	 * @return mixed
	 */
	public function get_order_exchange_rate( $rate, $order, $base ) {

		if ( null !== $rate ) {
			return $rate;
		}

		$stored = (float) $order->get_meta( '_base_currency_exchange_rate' );
		if ( $stored > 0 ) {
			return array(
				'rate'   => $stored,
				'source' => 'aelia',
			);
		}

		$base_subtotal  = 0.0;
		$order_subtotal = 0.0;
		foreach ( $order->get_items() as $item ) {
			$item_base = $item->get_meta( '_line_subtotal_base_currency' );
			if ( '' === $item_base || ! is_numeric( $item_base ) ) {
				continue;
			}
			$base_subtotal  += (float) $item_base;
			$order_subtotal += (float) $item->get_subtotal();
		}

		if ( $base_subtotal > 0 && $order_subtotal > 0 ) {
			return array(
				'rate'   => $base_subtotal / $order_subtotal,
				'source' => 'aelia_derived',
			);
		}

		return $rate;
	}

	/**
	 * Get Aelia's live rate from the order currency to the base currency.
	 *
	 * @param mixed     $rate  Rate already resolved by another callback.
	 * @param \WC_Order  $order The order.
	 * @param string    $base  Base currency code.
	 * @return mixed
	 */
	public function get_current_exchange_rate( $rate, $order, $base ) {

		if ( null !== $rate ) {
			return $rate;
		}

		$converted = $this->convert_price( 1, $order->get_currency(), $base );

		if ( is_numeric( $converted ) && (float) $converted > 0 ) {
			return array(
				'rate'   => (float) $converted,
				'source' => 'aelia',
			);
		}

		return $rate;
	}

	/**
	 * ---------------------------------------------------------------------------------
	 * Conversion callbacks.
	 * ---------------------------------------------------------------------------------
	 */

	/**
	 * The currencies, other than the store currency, that prices can be set in.
	 *
	 * @return string[] Currency codes.
	 */
	protected function get_price_currencies() {
		return (array) apply_filters( 'wc_aelia_cs_enabled_currencies', array() );
	}

	/**
	 * Wrapper function to convert a price from one currency to another.
	 *
	 * @param string $price
	 * @param string $from_currency
	 * @param string $to_currency
	 *
	 * @return string|float - Aelia will return a float/number.
	 */
	public function convert_price( $price, $from_currency = false, $to_currency = false ) {

		// Source currency.
		if ( ! $from_currency ) {
			$from_currency = get_option( 'woocommerce_currency' );
		}

		// Destination currency.
		if ( ! $to_currency ) {
			$to_currency = get_woocommerce_currency();
		}

		/*
		This filter allows to call a conversion while still maintaining a loose coupling. It accepts a minimum of three arguments:
		 * - Value to convert
		 * - source currency
		 * - destination currency
		 * It returns the original converted to the destination currency
		 */
		return apply_filters( 'wc_aelia_cs_convert', $price, $from_currency, $to_currency );
	}

	/**
	 * Convert an amount between any two currencies.
	 *
	 * @param  mixed  $amount The amount.
	 * @param  string $from   Currency the amount is in.
	 * @param  string $to     Currency to convert to.
	 * @return mixed
	 */
	protected function convert_between( $amount, $from, $to ) {
		return $this->convert_price( $amount, $from, $to );
	}

	/**
	 * ---------------------------------------------------------------------------------
	 * Extra metabox settings.
	 * ---------------------------------------------------------------------------------
	 */

	/**
	 * Hide Aelia's per-currency regular and sale prices from the General tab when the product is Name Your Price.
	 *
	 * Those prices are replaced by the suggested, minimum and maximum prices in the Name Your Price tab, just as the
	 * regular and sale price fields are. The selector is limited to the General tab's pricing group, so the
	 * per-currency fields NYP prints in its own tab are not affected.
	 */
	public function hide_general_tab_currency_prices() {
		if ( wp_style_is( 'wc_nyp_metabox', 'enqueued' ) ) {
			wp_add_inline_style( 'wc_nyp_metabox', '.is_nyp .options_group.pricing .wc_aelia_cs_product_prices { display: none !important; }' );
		}
	}
}
