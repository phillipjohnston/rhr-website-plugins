<?php
/**
 * WooCommerce Multilingual (WCML) Multicurrency Compatibility
 *
 * Price conversion was previously shipped by WCML as its `WCML\Compatibility\WcNameYourPrice\MulticurrencyHooks` class.
 * From NYP 4.0 it lives here, and replaces the copy that WCML versions which still load it run.
 *
 * @package  WooCommerce Name Your Price/Compatibility
 * @since    4.0.0
 * @version  4.0.0
 */

namespace Backcourt\NameYourPrice\Compatibility\Multicurrency;

use Backcourt\NameYourPrice\Traits\Singleton;

defined( 'ABSPATH' ) || exit;

/**
 * WCML class
 **/
class WCML extends AbstractMulticurrency {
	use Singleton;
	use CurrencyPrices;

	/**
	 * WCML's own NYP integration, which versions that don't skip it for NYP 4.0+ still load and NYP replaces.
	 *
	 * @var string
	 */
	const LEGACY_INTEGRATION = 'WCML\Compatibility\WcNameYourPrice\MulticurrencyHooks';

	/**
	 * Initialize.
	 */
	protected function setup() {

		// Prices set for each currency.
		$this->add_currency_prices_hooks();

		// Admin metabox fields.
		add_action( 'admin_enqueue_scripts', array( $this, 'hide_general_tab_currency_prices' ), 30 );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save_custom_prices_status' ) );

		// Analytics exchange rates.
		add_filter( 'wc_nyp_analytics_current_exchange_rate', array( $this, 'get_current_exchange_rate' ), 10, 3 );

		// Price conversion, on the front end only.
		if ( ! is_admin() || wp_doing_ajax() ) {
			$this->maybe_add_price_hooks();
		}
	}

	/**
	 * Hide WCML's per-currency regular and sale prices when the product or variation is Name Your Price.
	 *
	 * Those prices are replaced by the converted suggested, minimum and maximum prices, just as the regular and sale
	 * price fields are.
	 */
	public function hide_general_tab_currency_prices() {
		if ( wp_style_is( 'wc_nyp_metabox', 'enqueued' ) ) {
			wp_add_inline_style( 'wc_nyp_metabox', '.is_nyp .options_group.pricing .wcml_custom_prices_block, .woocommerce_variation.is_nyp .wcml_custom_prices_block { display: none !important; }' );
		}

		// Keep the choice in the Name Your Price tab and WCML's own, which is still saved, in step.
		if ( wp_script_is( 'woocommerce_nyp_metabox', 'enqueued' ) ) {
			wp_add_inline_script(
				'woocommerce_nyp_metabox',
				"jQuery( function( $ ) {
					var \$panel = $( '.wc-nyp-currency-prices' ),
						\$proxy = \$panel.find( 'input[name=\"wc_nyp_wcml_custom_prices\"]' ),
						\$wcml  = $( '.options_group.pricing .wcml_custom_prices_input' );

					if ( ! \$proxy.length ) {
						return;
					}

					function toggle( manual ) {
						\$panel.find( '.wc-nyp-currency-prices__currencies' ).toggle( manual );
					}

					\$proxy.on( 'change', function() {
						var manual = '1' === \$proxy.filter( ':checked' ).val();
						\$wcml.filter( '[value=\"' + ( manual ? 1 : 0 ) + '\"]' ).prop( 'checked', true ).trigger( 'change' );
						toggle( manual );
					} );

					\$wcml.on( 'change', function() {
						var manual = '1' === \$wcml.filter( ':checked' ).val();
						\$proxy.filter( '[value=\"' + ( manual ? 1 : 0 ) + '\"]' ).prop( 'checked', true );
						toggle( manual );
					} );
				} );"
			);
		}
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

		global $woocommerce_wpml;

		if ( ! $this->is_converting() || empty( $woocommerce_wpml->multi_currency ) ) {
			return array();
		}

		return (array) $woocommerce_wpml->multi_currency->get_currency_codes();
	}

	/**
	 * The store currency.
	 *
	 * @return string
	 */
	protected function get_store_currency() {
		return function_exists( 'wcml_get_woocommerce_currency_option' ) ? wcml_get_woocommerce_currency_option() : get_option( 'woocommerce_currency' );
	}

	/**
	 * Whether the product is set to use prices set in each currency, WCML's "Set prices in other currencies manually".
	 *
	 * @param  \WC_Product $product The product.
	 * @return bool
	 */
	protected function has_currency_prices( $product ) {
		return (bool) $this->get_currency_prices_product( $product )->get_meta( '_wcml_custom_prices_status', true );
	}

	/**
	 * WCML keeps a translated product's prices on the original product.
	 *
	 * @param  \WC_Product $product The product.
	 * @return \WC_Product
	 */
	protected function get_currency_prices_product( $product ) {

		global $woocommerce_wpml;

		if ( empty( $woocommerce_wpml->products ) || ! is_callable( array( $woocommerce_wpml->products, 'get_original_product_id' ) ) ) {
			return $product;
		}

		$original_id = (int) $woocommerce_wpml->products->get_original_product_id( $product->get_id() );
		$original    = $original_id && $original_id !== $product->get_id() ? wc_get_product( $original_id ) : false;

		return $original ? $original : $product;
	}

	/**
	 * Print WCML's choice between converting prices and setting them in each currency.
	 *
	 * It stands in for WCML's own radios in the General tab, which are hidden for Name Your Price products, and sets them.
	 *
	 * @param \WC_Product $product The product.
	 */
	protected function currency_prices_toggle( $product ) {
		woocommerce_wp_radio(
			array(
				'id'            => 'wc_nyp_wcml_custom_prices',
				'label'         => esc_html__( 'Prices in other currencies', 'wc_name_your_price' ),
				'value'         => $this->has_currency_prices( $product ) ? '1' : '0',
				'wrapper_class' => 'wc-nyp-currency-prices__toggle',
				'options'       => array(
					'0' => esc_html__( 'Calculate automatically from the exchange rate', 'wc_name_your_price' ),
					'1' => esc_html__( 'Set prices in each currency', 'wc_name_your_price' ),
				),
			)
		);
	}

	/**
	 * Save the choice to set prices in each currency, if WCML's own radios weren't posted to save it.
	 *
	 * @param \WC_Product $product The product.
	 */
	public function save_custom_prices_status( $product ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		if ( isset( $_POST['wc_nyp_wcml_custom_prices'] ) && empty( $_POST['_wcml_custom_prices'] ) ) {
			$product->update_meta_data( '_wcml_custom_prices_status', '1' === wc_clean( wp_unslash( $_POST['wc_nyp_wcml_custom_prices'] ) ) ? 1 : 0 );
		}
		// phpcs:enable
	}

	/**
	 * Whether WCML's multi-currency is on.
	 *
	 * Without WPML, WCML only loads on plugins_loaded at priority 10000, after the NYP modules.
	 *
	 * @return bool
	 */
	protected function is_converting() {
		return function_exists( 'wcml_is_multi_currency_on' ) && wcml_is_multi_currency_on();
	}

	/**
	 * ---------------------------------------------------------------------------------
	 * Conversions.
	 * ---------------------------------------------------------------------------------
	 */

	/**
	 * The currency the customer is shopping in.
	 *
	 * @return string
	 */
	protected function get_active_currency() {
		global $woocommerce_wpml;
		return ! empty( $woocommerce_wpml->multi_currency ) ? $woocommerce_wpml->multi_currency->get_client_currency() : get_woocommerce_currency();
	}

	/**
	 * Convert a price from the default currency to the client currency, with WCML's rounding rules.
	 *
	 * @param  mixed $price The price.
	 * @return mixed
	 */
	public function convert_price( $price ) {
		return apply_filters( 'wcml_raw_price_amount', $price );
	}

	/**
	 * Convert an amount between any two currencies, without rounding it.
	 *
	 * WCML's `convert_price_amount_by_currencies()` assumes one side is the default currency, so convert to the default
	 * currency first and from there to the target currency.
	 *
	 * @param  mixed  $amount The amount.
	 * @param  string $from   Currency the amount is in.
	 * @param  string $to     Currency to convert to.
	 * @return mixed
	 */
	protected function convert_between( $amount, $from, $to ) {

		global $woocommerce_wpml;

		if ( $from === $to || ! is_numeric( $amount ) || empty( $woocommerce_wpml->multi_currency->prices ) ) {
			return $amount;
		}

		$prices  = $woocommerce_wpml->multi_currency->prices;
		$default = wcml_get_woocommerce_currency_option();

		if ( $from !== $default ) {
			$amount = $prices->convert_price_amount_by_currencies( $amount, $from, $default );
		}

		if ( $to !== $default ) {
			$amount = $prices->convert_price_amount_by_currencies( $amount, $default, $to );
		}

		return $amount;
	}

	/**
	 * ---------------------------------------------------------------------------------
	 * Analytics callbacks.
	 * ---------------------------------------------------------------------------------
	 */

	/**
	 * Get WCML's live rate from the order currency to the base currency.
	 *
	 * WCML stores only the order's currency, not the rate that applied, so there is no stored rate to read back.
	 * NYP records this live rate on the order at checkout, when it is the rate that applied.
	 *
	 * WCML's rates are "units of currency per 1 unit of the default currency", so the order-to-base multiplier is the inverse.
	 * The rates are read directly because wcml_convert_price() also applies WCML's rounding rules, which would distort a rate.
	 *
	 * @param mixed    $rate  Rate already resolved by another callback.
	 * @param \WC_Order $order The order.
	 * @param string   $base  Base currency code.
	 * @return mixed
	 */
	public function get_current_exchange_rate( $rate, $order, $base ) {

		global $woocommerce_wpml;

		if ( null !== $rate ) {
			return $rate;
		}

		if ( ! function_exists( 'wcml_is_multi_currency_on' ) || ! wcml_is_multi_currency_on() || empty( $woocommerce_wpml->multi_currency ) ) {
			return $rate;
		}

		// WCML's rates are relative to its default currency, which must be our base currency to be usable.
		if ( ! function_exists( 'wcml_get_woocommerce_currency_option' ) || wcml_get_woocommerce_currency_option() !== $base ) {
			return $rate;
		}

		$exchange_rates = $woocommerce_wpml->multi_currency->get_exchange_rates();
		$currency       = (string) $order->get_currency();

		if ( isset( $exchange_rates[ $currency ] ) && is_numeric( $exchange_rates[ $currency ] ) && (float) $exchange_rates[ $currency ] > 0 ) {
			return array(
				'rate'   => 1 / (float) $exchange_rates[ $currency ],
				'source' => 'wcml',
			);
		}

		return $rate;
	}
}
