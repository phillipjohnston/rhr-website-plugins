<?php
/**
 * Interact with WooCommerce orders
 *
 * @class   WC_Name_Your_Price_Order
 * @package WooCommerce Name Your Price/Classes
 * @since   2.4.0
 * @version 4.0.0
 */

use Backcourt\NameYourPrice\Traits\Singleton;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WC_Name_Your_Price_Order class.
 */
class WC_Name_Your_Price_Order {
	use Singleton;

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
		add_filter( 'woocommerce_order_again_cart_item_data', array( $this, 'order_again_cart_item_data' ), 5, 3 );
	}

	/**
	 * ---------------------------------------------------------------------------------
	 * Order Filters
	 * ---------------------------------------------------------------------------------
	 */

	/**
	 * Add cart session data from existing order.
	 *
	 * @param array                                                              $cart_item_data
	 * @param WC_Order_Item_Product (supports array notation due to ArrayAccess)
	 * @param WC_Order
	 * @return array
	 *
	 * @todo Switch from array to object notation.
	 *
	 * @since 2.4.0
	 */
	public function order_again_cart_item_data( $cart_item_data, $line_item, $order ) {

		// Get the product/variation product object of this item.
		$nyp_product = $line_item->get_product();

		if ( WC_Name_Your_Price_Helpers::is_nyp( $nyp_product ) ) {

			// Since 4.0.0 the price is stored on the line item as it was entered.
			$entered = $line_item->get_meta( '_wc_nyp_price', true );

			if ( '' !== $entered && is_numeric( $entered ) ) {
				$cart_item_data['nyp'] = (float) $entered;
			} else {
				$cart_item_data['nyp'] = $this->get_legacy_line_price( $line_item, $order, $nyp_product );
			}
		}

		return $cart_item_data;
	}

	/**
	 * Work out the entered price of a line item from orders that pre-date the stored price.
	 *
	 * @since 4.0.0
	 *
	 * @param WC_Order_Item_Product $line_item
	 * @param WC_Order              $order
	 * @param WC_Product            $nyp_product
	 * @return float
	 */
	protected function get_legacy_line_price( $line_item, $order, $nyp_product ) {

		$price = self::get_legacy_entered_price( $line_item, $order, $nyp_product );

		// A subtotal of 8.33 with 20% tax added back is 9.996, which was entered as 10.
		return null === $price ? 0.0 : round( $price, wc_get_price_decimals() );
	}

	/**
	 * Work out the price a customer entered from a line item's totals, for orders that pre-date the stored price.
	 *
	 * The subtotal excludes tax. When the order's prices include tax, the tax WooCommerce took off the entered price is added back.
	 * By default that is the store's base tax, whatever the customer was charged, so that every customer paid the same price before tax.
	 * When `woocommerce_adjust_non_base_location_prices` is false, it is the customer's own tax instead.
	 * See: https://github.com/Backcourt/woocommerce-name-your-price/issues/91
	 *
	 * A refund's line items carry negative quantities and totals, and give the same positive price as the item refunded.
	 * Not rounded, so that callers can round to the order's currency.
	 *
	 * @since 4.0.0
	 *
	 * @param WC_Order_Item_Product     $line_item
	 * @param WC_Order|WC_Order_Refund $order       The item's order.
	 * @param WC_Product                $nyp_product
	 * @return float|null Null if the item has no quantity.
	 */
	public static function get_legacy_entered_price( $line_item, $order, $nyp_product ) {

		$quantity = abs( (int) $line_item->get_quantity() );

		if ( ! $quantity ) {
			return null;
		}

		$price = abs( (float) $line_item->get_subtotal() ) / $quantity;

		// A refund keeps the tax settings and address on the order it refunds.
		if ( $order instanceof WC_Order_Refund && $order->get_parent_id() ) {
			$parent = wc_get_order( $order->get_parent_id() );
			$order  = $parent ? $parent : $order;
		}

		if ( ! $nyp_product->is_taxable() || ! $order->get_prices_include_tax() ) {
			return $price;
		}

		$is_vat_exempt = apply_filters( 'woocommerce_order_is_vat_exempt', 'yes' === $order->get_meta( 'is_vat_exempt' ), $order );

		if ( apply_filters( 'woocommerce_adjust_non_base_location_prices', true ) ) {
			return $price + array_sum( WC_Tax::calc_tax( $price, WC_Tax::get_base_tax_rates( $nyp_product->get_tax_class( 'unfiltered' ) ), false ) );
		}

		if ( $is_vat_exempt ) {
			// A tax exempt customer had their own tax taken off, but their line has no taxes to show it, so find their rates from the order's address.
			$location = ( function () {
				return $this->get_tax_location();
			} )->call( $order );

			$location['tax_class'] = $nyp_product->get_tax_class();

			return $price + array_sum( WC_Tax::calc_tax( $price, WC_Tax::find_rates( $location ), false ) );
		}

		$taxes = $line_item->get_taxes();

		return $price + ( isset( $taxes['subtotal'] ) ? abs( array_sum( $taxes['subtotal'] ) ) / $quantity : 0 );
	}

	/**
	 * Find the order item's related subscription.
	 * Slightly hacky, matches product ID against product ID of subscription.
	 * Will fail if multiple variable billing period subs exist in subscription.
	 *
	 * @since 2.4.0
	 */
	public function find_subscription( $order_item, $order ) {

		$order_items_product_id = wcs_get_canonical_product_id( $order_item );

		$subscription_for_item = null;

		foreach ( wcs_get_subscriptions_for_order( $order, array( 'order_type' => 'parent' ) ) as $subscription ) {
			foreach ( $subscription->get_items() as $line_item ) {
				if ( wcs_get_canonical_product_id( $line_item ) === $order_items_product_id ) {
					$subscription_for_item = $subscription;
					break 2;
				}
			}
		}

		return $subscription_for_item;
	}
}//end class
