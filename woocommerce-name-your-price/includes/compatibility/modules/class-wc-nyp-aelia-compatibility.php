<?php
/**
 * WC_NYP_Aelia_Compatibility class
 *
 * @package  WooCommerce Name Your Price/Compatibility
 * @since    3.5.0
 * @version  4.0.0
 * @deprecated 4.0.0 Moved to Backcourt\NameYourPrice\Compatibility\Multicurrency\Aelia.
 */

use Backcourt\NameYourPrice\Compatibility\Multicurrency\Aelia;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Aelia Currency Converter Compatibility.
 *
 * @deprecated 4.0.0 Use Backcourt\NameYourPrice\Compatibility\Multicurrency\Aelia::get_instance().
 */
class WC_NYP_Aelia_Compatibility {

	/**
	 * Initialize.
	 *
	 * @deprecated 4.0.0
	 */
	public static function init() {
		wc_deprecated_function( __METHOD__, '4.0.0', Aelia::class . '::init()' );
		Aelia::init();
	}

	/**
	 * Store the initial currency when item is added.
	 *
	 * @deprecated 4.0.0
	 *
	 * @param  array $cart_item The cart item.
	 * @return array
	 */
	public static function add_initial_currency( $cart_item ) {
		wc_deprecated_function( __METHOD__, '4.0.0', Aelia::class . '::get_instance()->add_initial_currency()' );
		return Aelia::get_instance()->add_initial_currency( $cart_item );
	}

	/**
	 * Switch the cart price when currency changes.
	 *
	 * @deprecated 4.0.0
	 *
	 * @param  array  $cart_item The cart item.
	 * @param  array  $values    Cart item values stored in the session.
	 * @param  string $key       Cart item key.
	 * @return array
	 */
	public static function convert_cart_currency( $cart_item, $values = array(), $key = '' ) {
		wc_deprecated_function( __METHOD__, '4.0.0', Aelia::class . '::get_instance()->convert_cart_currency()' );
		return Aelia::get_instance()->convert_cart_currency( $cart_item );
	}

	/**
	 * Add currency to cart edit link.
	 *
	 * @deprecated 4.0.0
	 *
	 * @param  array $args      The args appended to the edit link.
	 * @param  array $cart_item The cart item.
	 * @return array
	 */
	public static function edit_in_cart_args( $args, $cart_item = array() ) {
		wc_deprecated_function( __METHOD__, '4.0.0', Aelia::class . '::get_instance()->edit_in_cart_args()' );
		return Aelia::get_instance()->edit_in_cart_args( $args );
	}

	/**
	 * Maybe convert any prices being edited from the cart.
	 *
	 * @deprecated 4.0.0
	 *
	 * @param  string     $posted_price The price.
	 * @param  WC_Product $product      The product.
	 * @param  string     $suffix       Needed for composites and bundles.
	 * @return string
	 */
	public static function get_posted_price( $posted_price, $product, $suffix ) {
		wc_deprecated_function( __METHOD__, '4.0.0', Aelia::class . '::get_instance()->get_initial_price()' );
		return Aelia::get_instance()->get_initial_price( $posted_price, $product, $suffix );
	}

	/**
	 * Convert the suggested, min, and max prices.
	 *
	 * @deprecated 4.0.0
	 *
	 * @param  mixed      $price      The price.
	 * @param  int        $product_id Product ID.
	 * @param  WC_Product $product    The product.
	 * @return mixed
	 */
	public static function convert_nyp_prices( $price, $product_id, $product ) {
		wc_deprecated_function( __METHOD__, '4.0.0', Aelia::class . '::get_instance()->convert_nyp_prices()' );
		return Aelia::get_instance()->convert_nyp_prices( $price, $product_id, $product );
	}

	/**
	 * Convert a price from one currency to another.
	 *
	 * @deprecated 4.0.0
	 *
	 * @param  mixed       $price         The price.
	 * @param  string|bool $from_currency Currency to convert from. Defaults to the store currency.
	 * @param  string|bool $to_currency   Currency to convert to. Defaults to the active currency.
	 * @return mixed
	 */
	public static function convert_price( $price, $from_currency = false, $to_currency = false ) {
		wc_deprecated_function( __METHOD__, '4.0.0', Aelia::class . '::get_instance()->convert_price()' );
		return Aelia::get_instance()->convert_price( $price, $from_currency, $to_currency );
	}

	/**
	 * Add the per-currency price inputs to the product metabox.
	 *
	 * @deprecated 4.0.0
	 *
	 * @param WC_Product $product_object              The product.
	 * @param bool       $show_billing_period_options Whether billing period options are shown.
	 * @param int|false  $loop                        Variation loop index, or false.
	 */
	public static function pricing_options( $product_object, $show_billing_period_options = false, $loop = false ) {
		wc_deprecated_function( __METHOD__, '4.0.0', Aelia::class . '::get_instance()->pricing_options()' );
		Aelia::get_instance()->pricing_options( $product_object, $show_billing_period_options, $loop );
	}

	/**
	 * Save the per-currency prices.
	 *
	 * @deprecated 4.0.0
	 *
	 * @param WC_Product $product The product.
	 */
	public static function save_product_meta( $product ) {
		wc_deprecated_function( __METHOD__, '4.0.0', Aelia::class . '::get_instance()->save_product_meta()' );
		Aelia::get_instance()->save_product_meta( $product );
	}
}
