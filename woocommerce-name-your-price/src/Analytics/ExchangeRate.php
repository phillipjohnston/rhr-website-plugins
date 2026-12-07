<?php
/**
 * Resolves the exchange rate between an order's currency and the store base currency.
 *
 * @package WooCommerce Name Your Price/Features
 * @since   4.0.0
 * @version 4.0.0
 */

namespace Backcourt\NameYourPrice\Analytics;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ExchangeRate class.
 */
class ExchangeRate {

	const SOURCE_BASE      = 'base';
	const SOURCE_SNAPSHOT  = 'snapshot';
	const SOURCE_UNKNOWN   = 'unknown';
	const SOURCE_ESTIMATED = 'estimated';

	const ORDER_META_RATE   = '_wc_nyp_exchange_rate';
	const ORDER_META_SOURCE = '_wc_nyp_rate_source';

	/**
	 * The store base currency. Deliberately not get_woocommerce_currency(), which is filtered per request by multicurrency plugins.
	 *
	 * @return string
	 */
	public static function base_currency() {
		return (string) get_option( 'woocommerce_currency' );
	}

	/**
	 * Number of decimals used to display amounts in a currency.
	 *
	 * The store's configured precision applies to the base currency. Other currencies use their ISO precision, since WooCommerce only knows one setting.
	 *
	 * @param string $code Currency code.
	 * @return int
	 */
	public static function currency_decimals( $code ) {
		if ( self::base_currency() === $code ) {
			return (int) wc_get_price_decimals();
		}

		$zero_decimal = array( 'BIF', 'CLP', 'DJF', 'GNF', 'ISK', 'JPY', 'KMF', 'KRW', 'PYG', 'RWF', 'UGX', 'UYI', 'VND', 'VUV', 'XAF', 'XOF', 'XPF' );
		$decimals     = in_array( $code, $zero_decimal, true ) ? 0 : 2;

		/**
		 * `wc_nyp_analytics_currency_decimals` filter.
		 *
		 * @since 4.0.0
		 *
		 * @param int    $decimals Decimals.
		 * @param string $code     Currency code.
		 */
		return (int) apply_filters( 'wc_nyp_analytics_currency_decimals', $decimals, $code );
	}

	/**
	 * Describe how to format amounts in the report response.
	 *
	 * @param string   $code      Currency the amounts are expressed in.
	 * @param string[] $present   Currencies with data in the selection.
	 * @param bool     $converted Whether amounts were converted to the base currency.
	 * @return array
	 */
	public static function describe_currency( $code, $present, $converted ) {
		$is_base = self::base_currency() === $code;

		return array(
			'base'               => self::base_currency(),
			'code'               => $code,
			'symbol'             => html_entity_decode( get_woocommerce_currency_symbol( $code ), ENT_QUOTES, 'UTF-8' ),
			'decimals'           => self::currency_decimals( $code ),
			'decimal_separator'  => wc_get_price_decimal_separator(),
			'thousand_separator' => wc_get_price_thousand_separator(),
			'price_format'       => html_entity_decode( get_woocommerce_price_format(), ENT_QUOTES, 'UTF-8' ),
			'converted'          => (bool) $converted,
			'is_base'            => $is_base,
			'present'            => array_values( $present ),
		);
	}

	/**
	 * Resolve the rate for an order using, in order: our checkout snapshot, the base currency shortcut, then plugin resolvers.
	 *
	 * @param \WC_Order $order Order.
	 * @return array{currency: string, rate: float|null, source: string} Rate is the multiplier from order currency to base currency.
	 */
	public static function for_order( $order ) {
		$base     = self::base_currency();
		$currency = (string) $order->get_currency();

		if ( '' === $currency || $currency === $base ) {
			return array(
				'currency' => '' === $currency ? $base : $currency,
				'rate'     => 1.0,
				'source'   => self::SOURCE_BASE,
			);
		}

		$snapshot = (float) $order->get_meta( self::ORDER_META_RATE );
		if ( $snapshot > 0 ) {
			$source = (string) $order->get_meta( self::ORDER_META_SOURCE );
			return array(
				'currency' => $currency,
				'rate'     => $snapshot,
				'source'   => '' !== $source ? $source : self::SOURCE_SNAPSHOT,
			);
		}

		return self::resolve( $order, $currency, $base );
	}

	/**
	 * Ask the currency plugins for the rate that applied when the order was placed.
	 *
	 * @param \WC_Order $order    Order.
	 * @param string    $currency Order currency.
	 * @param string    $base     Base currency.
	 * @return array{currency: string, rate: float|null, source: string}
	 */
	public static function resolve( $order, $currency, $base ) {
		/**
		 * `wc_nyp_analytics_order_exchange_rate` filter.
		 *
		 * Currency plugins return the multiplier that converts an amount in the order's currency into the store base currency,
		 * as it applied when the order was placed. Return null when unknown.
		 *
		 * @since 4.0.0
		 *
		 * @param float|array|null $rate     Float rate, or array( 'rate' => float, 'source' => string ). Default null.
		 * @param \WC_Order        $order    The order.
		 * @param string           $base     The store base currency code.
		 */
		$resolved = apply_filters( 'wc_nyp_analytics_order_exchange_rate', null, $order, $base );

		$source = 'filter';
		if ( is_array( $resolved ) ) {
			$source   = ! empty( $resolved['source'] ) ? sanitize_key( $resolved['source'] ) : $source;
			$resolved = isset( $resolved['rate'] ) ? $resolved['rate'] : null;
		}

		if ( is_numeric( $resolved ) && (float) $resolved > 0 ) {
			return array(
				'currency' => $currency,
				'rate'     => (float) $resolved,
				'source'   => $source,
			);
		}

		return array(
			'currency' => $currency,
			'rate'     => null,
			'source'   => self::SOURCE_UNKNOWN,
		);
	}

	/**
	 * Resolve a rate using today's rates. Used for the opt-in estimate and for the checkout snapshot, where "today" is the rate in effect.
	 *
	 * @param \WC_Order $order Order.
	 * @return array{currency: string, rate: float|null, source: string}
	 */
	public static function current_for_order( $order ) {
		$base     = self::base_currency();
		$currency = (string) $order->get_currency();

		if ( '' === $currency || $currency === $base ) {
			return self::for_order( $order );
		}

		/**
		 * `wc_nyp_analytics_current_exchange_rate` filter.
		 *
		 * Same contract as `wc_nyp_analytics_order_exchange_rate`, but the plugin should return its live rate for the order's currency.
		 *
		 * @since 4.0.0
		 *
		 * @param float|array|null $rate
		 * @param \WC_Order        $order
		 * @param string           $base
		 */
		$resolved = apply_filters( 'wc_nyp_analytics_current_exchange_rate', null, $order, $base );

		$source = 'filter';
		if ( is_array( $resolved ) ) {
			$source   = ! empty( $resolved['source'] ) ? sanitize_key( $resolved['source'] ) : $source;
			$resolved = isset( $resolved['rate'] ) ? $resolved['rate'] : null;
		}

		if ( is_numeric( $resolved ) && (float) $resolved > 0 ) {
			return array(
				'currency' => $currency,
				'rate'     => (float) $resolved,
				'source'   => $source,
			);
		}

		return self::resolve( $order, $currency, $base );
	}

	/**
	 * Record the rate on a new non-base-currency order, only when the currency plugin hasn't stored one itself.
	 *
	 * Aelia, WC Multicurrency and WooPayments write their own per-order rate, so duplicating it would only risk drifting from theirs.
	 * Plugins that store none (WCML) answer `wc_nyp_analytics_current_exchange_rate` with their live rate, which at checkout
	 * is the rate that applied to this order.
	 *
	 * @param \WC_Order $order Order.
	 */
	public static function snapshot( $order ) {
		$base     = self::base_currency();
		$currency = (string) $order->get_currency();

		if ( '' === $currency || $currency === $base ) {
			return;
		}

		// The plugin already knows this order's rate.
		$stored = self::resolve( $order, $currency, $base );
		if ( null !== $stored['rate'] ) {
			return;
		}

		$live = self::current_for_order( $order );
		if ( null !== $live['rate'] ) {
			$order->update_meta_data( self::ORDER_META_RATE, $live['rate'] );
			$order->update_meta_data( self::ORDER_META_SOURCE, $live['source'] );
		}
	}
}
