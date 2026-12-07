<?php
/**
 * Order data for Analytics.
 *
 * @package WooCommerce Name Your Price/Features
 * @since   4.0.0
 * @version 4.0.0
 */

namespace Backcourt\NameYourPrice\Analytics;

use Backcourt\NameYourPrice\Traits\Singleton;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Order class.
 */
class Order {
	use Singleton;

	/**
	 * Line items a WooCommerce REST API request is adding, to flag once their order is saved.
	 *
	 * @since 4.0.0
	 *
	 * @var \WC_Order_Item_Product[]
	 */
	protected static $new_rest_items = array();

	/**
	 * IDs of existing line items a WooCommerce REST API request gives a new subtotal, to work their entered price out again.
	 *
	 * @since 4.0.0
	 *
	 * @var int[]
	 */
	protected static $repriced_rest_item_ids = array();

	/**
	 * Setup hooks.
	 */
	protected function setup() {
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'add_order_item_meta' ), 10, 4 );
		add_action( 'woocommerce_checkout_create_order', array( $this, 'snapshot_exchange_rate' ), 20, 1 );
		// The Store API (Cart and Checkout blocks) doesn't fire woocommerce_checkout_create_order.
		add_action( 'woocommerce_store_api_checkout_update_order_meta', array( $this, 'snapshot_exchange_rate' ), 20, 1 );
		add_action( 'woocommerce_rest_insert_shop_order_object', array( $this, 'add_rest_order_item_meta' ), 10, 3 );
		add_action( 'woocommerce_rest_insert_shop_subscription_object', array( $this, 'add_rest_order_item_meta' ), 10, 3 );
		add_filter( 'woocommerce_hidden_order_itemmeta', array( $this, 'hide_order_item_meta' ) );
	}

	/**
	 * Hide internal NYP order item meta keys from WooCommerce Admin Edit Order UI.
	 *
	 * @param array $hidden_meta
	 * @return array
	 */
	public function hide_order_item_meta( $hidden_meta ) {
		return array_merge(
			$hidden_meta,
			array(
				'_wc_nyp_is_nyp',
				'_wc_nyp_suggested_price',
				'_wc_nyp_min_price',
				'_wc_nyp_maximum_price',
				'_wc_nyp_price',
			)
		);
	}

	/**
	 * Attach order item meta for NYP products when line item created during checkout.
	 *
	 * @since 4.0.0
	 *
	 * @param WC_Order_Item_Product $item
	 * @param string                $cart_item_key
	 * @param array                 $values
	 * @param WC_Order              $order
	 */
	public function add_order_item_meta( $item, $cart_item_key, $values, $order ) {
		$product = isset( $values['data'] ) && is_a( $values['data'], 'WC_Product' ) ? $values['data'] : $item->get_product();

		if ( $product && \WC_Name_Your_Price_Helpers::is_nyp( $product ) ) {
			$item->add_meta_data( '_wc_nyp_is_nyp', 'yes', true );

			self::snapshot_prices( $item, $product );

			if ( isset( $values['nyp'] ) ) {
				$item->add_meta_data( '_wc_nyp_price', (float) $values['nyp'], true );
			}
		}
	}

	/**
	 * Flag an order item created outside checkout as NYP, and copy the product's prices onto it.
	 *
	 * Outside checkout the product's prices are in the store currency, so they are only recorded for store currency orders.
	 * In any other currency they would be mislabelled, so the item is flagged without them.
	 *
	 * @since 4.0.0
	 *
	 * @param \WC_Order_Item_Product $item    Order item.
	 * @param \WC_Product            $product The NYP product.
	 * @param \WC_Order|null         $order   The item's order. Defaults to the order the item belongs to.
	 */
	public static function flag_item( $item, $product, $order = null ) {
		$item->add_meta_data( '_wc_nyp_is_nyp', 'yes', true );

		$order = $order ? $order : $item->get_order();
		if ( ! $order || ExchangeRate::base_currency() === $order->get_currency() ) {
			self::snapshot_prices( $item, $product );
		}
	}

	/**
	 * Copy the product's suggested, minimum and maximum prices onto an order item.
	 *
	 * The prices are in the currency being shopped in.
	 *
	 * @since 4.0.0
	 *
	 * @param \WC_Order_Item_Product $item    Order item.
	 * @param \WC_Product            $product The NYP product.
	 */
	protected static function snapshot_prices( $item, $product ) {
		$suggested = \WC_Name_Your_Price_Helpers::get_suggested_price( $product );
		if ( '' !== $suggested && false !== $suggested && null !== $suggested ) {
			$item->add_meta_data( '_wc_nyp_suggested_price', (float) $suggested, true );
		}

		$min = \WC_Name_Your_Price_Helpers::get_minimum_price( $product );
		if ( '' !== $min && false !== $min && null !== $min ) {
			$item->add_meta_data( '_wc_nyp_min_price', (float) $min, true );
		}

		$max = \WC_Name_Your_Price_Helpers::get_maximum_price( $product );
		if ( '' !== $max && false !== $max && null !== $max ) {
			$item->add_meta_data( '_wc_nyp_maximum_price', (float) $max, true );
		}
	}

	/**
	 * Get the price an order item was bought at, as a customer would have entered it.
	 *
	 * That is the NYP price posted with the item, if there is one. Otherwise it is worked out from the line subtotal,
	 * adding back the tax when the order's prices include tax. See `WC_Name_Your_Price_Order::get_legacy_entered_price()`.
	 * A refund's line items carry negative quantities and totals, and give the same positive price as the item refunded.
	 *
	 * @since 4.0.0
	 *
	 * @param \WC_Order_Item_Product $item     Order item.
	 * @param \WC_Product            $product  The NYP product.
	 * @param string                 $currency The order's currency, to round a worked out price to.
	 * @param \WC_Order|null         $order    The item's order, if the item isn't attached to it yet.
	 * @return float|null Null if the item has no quantity.
	 */
	public static function get_entered_price( $item, $product, $currency, $order = null ) {
		// A refund reverses the purchase it refunds, so a refund line takes the price posted with the line it refunds.
		// WooCommerce creates the refund line without that line's meta.
		$refunded_item = self::get_refunded_item( $item );
		$entered       = $refunded_item ? $refunded_item->get_meta( '_wc_nyp_price', true ) : '';
		if ( '' === $entered ) {
			$entered = $item->get_meta( '_wc_nyp_price', true );
		}

		if ( '' !== $entered && is_numeric( $entered ) ) {
			// Only a refund line's amount is negative. Any other line keeps its sign.
			return $item->get_meta( '_refunded_item_id', true ) ? abs( (float) $entered ) : (float) $entered;
		}

		$order = $order ? $order : $item->get_order();
		if ( ! $order ) {
			return null;
		}

		$unit_price = \WC_Name_Your_Price_Order::get_legacy_entered_price( $item, $order, $product );
		if ( null === $unit_price ) {
			return null;
		}

		// A subtotal of 8.33 with 20% tax added back is 9.996, which was entered as 10.
		return round( $unit_price, ExchangeRate::currency_decimals( $currency ) );
	}

	/**
	 * Get the line item that a refund's line item refunds.
	 *
	 * WooCommerce creates a refund's line items without the refunded line's meta, so the NYP price and limits
	 * snapshotted at checkout, in the order's currency, are only on the line refunded.
	 *
	 * @since 4.0.0
	 *
	 * @param \WC_Order_Item_Product $item Order item.
	 * @return \WC_Order_Item_Product|null Null when the item is not a refund line, or the line it refunds is gone.
	 */
	public static function get_refunded_item( $item ) {
		$refunded_item_id = (int) $item->get_meta( '_refunded_item_id', true );
		if ( ! $refunded_item_id ) {
			return null;
		}

		$refunded_item = \WC_Order_Factory::get_order_item( $refunded_item_id );

		return is_a( $refunded_item, 'WC_Order_Item_Product' ) ? $refunded_item : null;
	}

	/**
	 * Store the order's exchange rate to the base currency when a non-base-currency order contains NYP items.
	 *
	 * Runs after the line items exist and after currency plugins have had the chance to write their own order meta.
	 *
	 * @since 4.0.0
	 *
	 * @param \WC_Order $order
	 */
	public function snapshot_exchange_rate( $order ) {
		if ( ! is_a( $order, 'WC_Order' ) || $order->get_currency() === ExchangeRate::base_currency() ) {
			return;
		}

		foreach ( $order->get_items() as $item ) {
			if ( 'yes' === $item->get_meta( '_wc_nyp_is_nyp', true ) ) {
				ExchangeRate::snapshot( $order );
				return;
			}
		}
	}

	/**
	 * Remember a line item that a WooCommerce REST API request is adding to an order.
	 *
	 * Its order isn't known until it's saved: a batch update can't be matched to its order before then.
	 *
	 * @since 4.0.0
	 *
	 * @param \WC_Order_Item_Product $item Order item.
	 */
	public static function remember_new_rest_item( $item ) {
		self::$new_rest_items[] = $item;
	}

	/**
	 * Remember an existing line item that a WooCommerce REST API request gives a new subtotal.
	 *
	 * Its entered price is worked out again once the order's totals and taxes are recalculated and saved.
	 *
	 * @since 4.0.0
	 *
	 * @param \WC_Order_Item_Product $item Order item.
	 */
	public static function remember_repriced_rest_item( $item ) {
		$item->delete_meta_data( '_wc_nyp_price' );
		self::$repriced_rest_item_ids[] = (int) $item->get_id();
	}

	/**
	 * Attach NYP order item meta to the items a WooCommerce REST API request creates an order with, or adds to one.
	 *
	 * The entered price is worked out from the line subtotal.
	 * The product's prices are only recorded for base currency orders, as they would be mislabelled in any other currency.
	 * An update's existing items aren't flagged again, so an older order's items don't take today's prices. One given a
	 * new subtotal has its entered price worked out again.
	 * An order in another currency records its exchange rate to the base currency, as at checkout.
	 *
	 * @since 4.0.0
	 *
	 * @param \WC_Order         $order
	 * @param \WP_REST_Request $request
	 * @param bool              $creating
	 */
	public function add_rest_order_item_meta( $order, $request, $creating ) {
		// The items were saved with the order, so they have their IDs now.
		$new_item_ids = array();
		foreach ( self::$new_rest_items as $new_item ) {
			$new_item_ids[] = (int) $new_item->get_id();
		}
		self::$new_rest_items = array();

		$repriced_item_ids            = self::$repriced_rest_item_ids;
		self::$repriced_rest_item_ids = array();

		if ( ! $order || ! is_a( $order, 'WC_Order' ) ) {
			return;
		}

		$currency      = $order->get_currency();
		$items_updated = false;

		foreach ( $order->get_items() as $item ) {
			if ( ! is_a( $item, 'WC_Order_Item_Product' ) ) {
				continue;
			}

			$is_new      = $creating || in_array( (int) $item->get_id(), $new_item_ids, true );
			$is_repriced = in_array( (int) $item->get_id(), $repriced_item_ids, true );

			if ( ! $is_new && ! $is_repriced ) {
				continue;
			}

			$product = $item->get_product();
			if ( ! $product || ! \WC_Name_Your_Price_Helpers::is_nyp( $product ) ) {
				continue;
			}

			if ( $is_new && 'yes' !== $item->get_meta( '_wc_nyp_is_nyp', true ) ) {
				self::flag_item( $item, $product, $order );
			}

			if ( '' === $item->get_meta( '_wc_nyp_price', true ) ) {
				$entered = self::get_entered_price( $item, $product, $currency );
				if ( null !== $entered ) {
					$item->add_meta_data( '_wc_nyp_price', $entered, true );
				}
			}

			$item->save_meta_data();
			$items_updated = true;
		}

		if ( $items_updated ) {
			// Record the exchange rate, as checkout does. An order that already has one keeps the rate it was placed at.
			if ( ! $order->get_meta( ExchangeRate::ORDER_META_RATE ) ) {
				$this->snapshot_exchange_rate( $order );
			}

			$order->save();
		}
	}
}
