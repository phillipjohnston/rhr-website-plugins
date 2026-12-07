<?php
/**
 * PeachPay Currency Switcher Compatibility
 *
 * PeachPay keeps every product price in the store currency and converts it whenever the price is read, on
 * `woocommerce_product_get_price` and friends. That includes the cart item's product, which NYP gives the price the
 * customer entered, in the currency they entered it in, so PeachPay converted the entered price a second time.
 *
 * The cart item's `nyp` stays in the active currency, as the cart validation compares it with the converted minimum,
 * and the product is given the store currency equivalent, which PeachPay converts back to the entered price.
 *
 * @package  WooCommerce Name Your Price/Compatibility
 * @since    4.0.0
 * @version  4.0.0
 */

namespace Backcourt\NameYourPrice\Compatibility\Multicurrency;

use Backcourt\NameYourPrice\Traits\Singleton;

defined( 'ABSPATH' ) || exit;

/**
 * PeachPay class
 **/
class PeachPay extends AbstractMulticurrency {
	use Singleton;

	/**
	 * Initialize.
	 */
	protected function setup() {

		// Front end only, as PeachPay only converts prices there.
		if ( peachpay_get_settings_option( 'peachpay_currency_options', 'enabled' ) && ( ! is_admin() || wp_doing_ajax() ) ) {
			$this->add_price_hooks();
		}
	}

	/**
	 * Attach the price conversion hooks.
	 */
	public function add_price_hooks() {

		parent::add_price_hooks();

		// Give the product the store currency price, after NYP has set the entered price on it when added and edited.
		add_filter( 'woocommerce_add_cart_item', array( $this, 'set_store_currency_price' ), 20 );
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'before_calculate_totals' ) );
	}

	/**
	 * ---------------------------------------------------------------------------------
	 * Conversions.
	 * ---------------------------------------------------------------------------------
	 */

	/**
	 * Convert a price from the store currency to the active currency, with PeachPay's rounding.
	 *
	 * @param  mixed $price The price.
	 * @return mixed
	 */
	public function convert_price( $price ) {
		return peachpay_update_raw_price( $price, 'product' );
	}

	/**
	 * Convert an amount between any two currencies, through the store currency.
	 *
	 * @param  mixed  $amount The amount.
	 * @param  string $from   Currency the amount is in.
	 * @param  string $to     Currency to convert to.
	 * @return mixed
	 */
	protected function convert_between( $amount, $from, $to ) {

		$from_rate = $this->get_rate( $from );
		$to_rate   = $this->get_rate( $to );

		if ( ! $from_rate || ! $to_rate || ! is_numeric( $amount ) ) {
			return $amount;
		}

		return (float) $amount / $from_rate * $to_rate;
	}

	/**
	 * Get PeachPay's rate from the store currency to a currency.
	 *
	 * @param  string $currency Currency code.
	 * @return float|false False if the currency isn't one PeachPay converts to.
	 */
	protected function get_rate( $currency ) {

		if ( get_option( 'woocommerce_currency' ) === $currency ) {
			return 1.0;
		}

		foreach ( peachpay_get_active_currencies( peachpay_get_client_country() ) as $data ) {
			if ( isset( $data['name'], $data['rate'] ) && $data['name'] === $currency && (float) $data['rate'] > 0 ) {
				return (float) $data['rate'];
			}
		}

		return false;
	}

	/**
	 * ---------------------------------------------------------------------------------
	 * Cart callbacks.
	 * ---------------------------------------------------------------------------------
	 */

	/**
	 * Give the product the store currency price after the converted price has been set on it.
	 *
	 * @param  array $cart_item The cart item.
	 * @return array
	 */
	protected function after_set_cart_item( $cart_item ) {
		return $this->set_store_currency_price( $cart_item );
	}

	/**
	 * Give the cart item's product the store currency equivalent of the price in `nyp`.
	 *
	 * Not rounded, so that PeachPay's conversion turns it back into the same price. The subscription price is left
	 * alone, as PeachPay doesn't convert it.
	 *
	 * @param  array $cart_item The cart item.
	 * @return array
	 */
	public function set_store_currency_price( $cart_item ) {

		if ( ! isset( $cart_item['nyp'], $cart_item['nyp_currency'], $cart_item['data'] ) || ! $cart_item['data'] instanceof \WC_Product ) {
			return $cart_item;
		}

		$price = $this->convert_between( $cart_item['nyp'], get_woocommerce_currency(), get_option( 'woocommerce_currency' ) );

		$cart_item['data']->set_price( $price );
		$cart_item['data']->set_sale_price( $price );
		$cart_item['data']->set_regular_price( $price );

		return $cart_item;
	}

	/**
	 * Give the products the store currency price before the totals are calculated.
	 *
	 * Editing the price in the cart sets the entered price on the product again.
	 *
	 * @param \WC_Cart $cart The cart.
	 */
	public function before_calculate_totals( $cart ) {
		foreach ( $cart->cart_contents as $cart_item_key => $cart_item ) {
			$cart->cart_contents[ $cart_item_key ] = $this->set_store_currency_price( $cart_item );
		}
	}
}
