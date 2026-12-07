<?php
/**
 * Real-time order sync and cache invalidation for NYP Analytics lookup table.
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
 * Sync class.
 */
class Sync {
	use Singleton;

	/**
	 * Setup hooks.
	 *
	 * @since 4.0.0
	 */
	protected function setup() {
		// Fired by WooCommerce's order stats sync after an order (or refund) is written to wc_order_stats:
		// status changes, line edits, refunds and untrash all go through it. The delete hook fires when the stats row is removed.
		add_action( 'woocommerce_analytics_update_order_stats', array( $this, 'sync_order' ), 10, 1 );
		add_action( 'woocommerce_analytics_delete_order_stats', array( $this, 'delete_order' ), 10, 1 );
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'sync_order' ), 10, 1 );
		// The Store API (Cart and Checkout blocks) doesn't fire woocommerce_checkout_order_processed.
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'sync_store_api_order' ), 10, 1 );
		add_action( 'woocommerce_delete_order_item', array( $this, 'delete_order_item' ), 10, 1 );
		// woocommerce_trash_order covers both order stores; the posts-table admin screen trashes with wp_trash_post(), which only fires trashed_post.
		add_action( 'woocommerce_trash_order', array( $this, 'trash_order' ), 10, 1 );
		add_action( 'trashed_post', array( $this, 'trash_order' ), 10, 1 );
	}

	/**
	 * Invalidate Analytics transients.
	 *
	 * The report caches through WooCommerce's reports cache, so bump its version.
	 *
	 * @since 4.0.0
	 */
	private static function invalidate_cache() {
		\Automattic\WooCommerce\Admin\API\Reports\Cache::invalidate();
	}

	/**
	 * Sync order items for a given order or refund ID.
	 *
	 * A refund is its own order object whose line items are clones of the originals with negative
	 * quantities and totals, so its rows net the sale out of the report the way core reports do.
	 *
	 * @since 4.0.0
	 *
	 * @param int  $order_id       Order or refund ID.
	 * @param bool $estimate_rates Whether to fall back to today's rate when the order's own rate is unknown.
	 */
	public function sync_order( $order_id, $estimate_rates = false ) {
		$order = \wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		global $wpdb;
		$table_name = $wpdb->prefix . Installer::TABLE_NAME;

		$synced_any = false;

		// Money is stored in the order's currency; the rate converts it to the base currency in reports.
		// A refund shares its parent's currency, and the parent holds the rate snapshot from checkout.
		$money_order = $order;
		if ( $order instanceof \WC_Order_Refund && $order->get_parent_id() ) {
			$parent      = \wc_get_order( $order->get_parent_id() );
			$money_order = $parent ? $parent : $order;
		}

		// An order trashed before core Analytics imported it is never imported, so it has no rows to report on. Restoring it imports it, which syncs it again.
		if ( self::is_untracked_trash( $order_id, $money_order ) ) {
			$this->delete_order( $order_id );
			return;
		}

		if ( $money_order !== $order && self::is_whole_order_refund( $order, $money_order ) ) {
			if ( $this->sync_whole_order_refund( $order, $money_order ) ) {
				self::invalidate_cache();
			}
			return;
		}

		$rate_info = ExchangeRate::for_order( $money_order );

		// A refund converts at its order's rate. When that can no longer be resolved, use the rate the order's rows already hold, as a re-sync of the order itself would.
		if ( null === $rate_info['rate'] && $money_order !== $order ) {
			$parent_rate = $wpdb->get_row( $wpdb->prepare( "SELECT base_rate, rate_source FROM {$table_name} WHERE order_id = %d AND order_currency = %s AND base_rate IS NOT NULL LIMIT 1", (int) $money_order->get_id(), $rate_info['currency'] ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

			if ( $parent_rate ) {
				$rate_info['rate']   = (float) $parent_rate->base_rate;
				$rate_info['source'] = $parent_rate->rate_source;
			}
		}

		if ( null === $rate_info['rate'] && $estimate_rates ) {
			$rate_info = ExchangeRate::current_for_order( $money_order );
			if ( null !== $rate_info['rate'] ) {
				$rate_info['source'] = ExchangeRate::SOURCE_ESTIMATED;
			}
		}
		$is_base_currency = ExchangeRate::SOURCE_BASE === $rate_info['source'];

		// A refund row is dated when the refund was made, like core, so it nets out of totals in that period. The price
		// figures read it on the date of the purchase it reverses instead, so a refund cancels that purchase's price.
		$date_created  = $order->get_date_created() ? $order->get_date_created()->date( 'Y-m-d H:i:s' ) : current_time( 'mysql' );
		$parent_id     = $money_order !== $order ? (int) $money_order->get_id() : 0;
		$purchase_date = $parent_id && $money_order->get_date_created() ? $money_order->get_date_created()->date( 'Y-m-d H:i:s' ) : $date_created;

		foreach ( $order->get_items() as $item_id => $item ) {
			if ( ! is_a( $item, 'WC_Order_Item_Product' ) ) {
				continue;
			}

			$product = $item->get_product();
			if ( ! $product || ! \WC_Name_Your_Price_Helpers::is_nyp( $product ) ) {
				continue;
			}

			// Refund line items carry a negative quantity and subtotal, which net out of the totals. The unit price stays positive.
			// The subtotal is excluding tax, like core's revenue. The unit price is as the customer entered it,
			// so on stores with prices entered including tax it compares with the minimum and suggested prices.
			$qty      = (int) $item->get_quantity();
			$subtotal = (float) $item->get_subtotal();

			// A refund of an amount without a quantity still comes off revenue, as in core, and leaves the units and their prices alone.
			if ( 0 === $qty && ( $money_order === $order || 0.0 === $subtotal ) ) {
				continue;
			}

			$unit_price = Order::get_entered_price( $item, $product, $rate_info['currency'] );
			// A pre-4.0 line has no entered price to copy, and an amount-only refund line has no quantity to work one out from, so it uses the line it refunds.
			$refunded_line = null === $unit_price ? Order::get_refunded_item( $item ) : null;
			if ( $refunded_line ) {
				$unit_price = Order::get_entered_price( $refunded_line, $product, $rate_info['currency'] );
			}
			$unit_price = (float) $unit_price;

			$product_id   = self::get_original_product_id( $item->get_product_id(), 'product' );
			$variation_id = self::get_original_product_id( $item->get_variation_id(), 'product_variation' );

			// Prefer the prices snapshotted on the line item at checkout, which are in the order's currency.
			// A refund reverses the purchase it refunds, so a refund line reads them from the line it refunds: WooCommerce
			// creates it without that line's meta, and Order::flag_item() could only give it the product's prices as they
			// are now, in the store currency. Only a line refunding a pre-4.0 purchase, which has no snapshot, keeps its own.
			// The product's current prices are only comparable to the order when it was placed in the base currency.
			$source        = $item;
			$refunded_item = Order::get_refunded_item( $item );
			if ( $refunded_item && 'yes' === $refunded_item->get_meta( '_wc_nyp_is_nyp', true ) ) {
				$source = $refunded_item;
			}

			$suggested = $source->get_meta( '_wc_nyp_suggested_price', true );
			$min       = $source->get_meta( '_wc_nyp_min_price', true );
			$max       = $source->get_meta( '_wc_nyp_maximum_price', true );

			if ( 'yes' !== $source->get_meta( '_wc_nyp_is_nyp', true ) ) {
				if ( $is_base_currency ) {
					$suggested = \WC_Name_Your_Price_Helpers::get_suggested_price( $product );
					$min       = \WC_Name_Your_Price_Helpers::get_minimum_price( $product );
					$max       = \WC_Name_Your_Price_Helpers::get_maximum_price( $product );
				} else {
					$suggested = '';
					$min       = '';
					$max       = '';
				}
			}

			// wpdb's %f keeps six decimals, which is too coarse for small rates (JPY, VND), so send the rate as a fixed-precision string.
			$base_rate   = null === $rate_info['rate'] ? null : number_format( $rate_info['rate'], 8, '.', '' );
			$rate_source = $rate_info['source'];

			// A re-sync can't ask a currency plugin that has since been deactivated, so a rate the row already holds
			// stays rather than being replaced with an unknown. The amounts are stored in the order's currency, so the rate stays valid.
			if ( null === $base_rate ) {
				$existing = $wpdb->get_row( $wpdb->prepare( "SELECT order_currency, base_rate, rate_source FROM {$table_name} WHERE order_item_id = %d AND order_id = %d", (int) $item_id, (int) $order_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

				if ( $existing && null !== $existing->base_rate && $existing->order_currency === $rate_info['currency'] ) {
					$base_rate   = $existing->base_rate;
					$rate_source = $existing->rate_source;
				}
			}

			$wpdb->replace(
				$table_name,
				array(
					'order_item_id'   => (int) $item_id,
					'order_id'        => (int) $order_id,
					'parent_id'       => $parent_id,
					'product_id'      => $product_id,
					'variation_id'    => $variation_id,
					'date_created'    => $date_created,
					'purchase_date'   => $purchase_date,
					'unit_price'      => $unit_price,
					'min_price'       => '' !== $min && false !== $min && null !== $min ? (float) $min : null,
					'suggested_price' => '' !== $suggested && false !== $suggested && null !== $suggested ? (float) $suggested : null,
					'max_price'       => '' !== $max && false !== $max && null !== $max ? (float) $max : null,
					'line_subtotal'   => $subtotal,
					'qty'             => $qty,
					'order_currency'  => $rate_info['currency'],
					'base_rate'       => $base_rate,
					'rate_source'     => $rate_source,
				),
				array( '%d', '%d', '%d', '%d', '%d', '%s', '%s', '%f', '%f', '%f', '%f', '%f', '%d', '%s', '%s', '%s' )
			);

			$synced_any = true;
		}

		if ( $synced_any ) {
			self::invalidate_cache();
		}
	}

	/**
	 * Whether an order, or a refund's order, is in the trash with no row in core's order stats.
	 *
	 * Core imports orders in the background and skips a trashed order it doesn't already hold, so an order trashed before its
	 * import never reaches Analytics. An order trashed after its import keeps its stats row as `wc-trash`, and its rows here
	 * stay too, so restoring it brings both back.
	 *
	 * @since 4.0.0
	 *
	 * @param int       $order_id    Order or refund ID.
	 * @param \WC_Order $money_order The order, or for a refund the order it refunds.
	 * @return bool
	 */
	protected static function is_untracked_trash( $order_id, $money_order ) {
		if ( 'trash' !== $money_order->get_status() ) {
			return false;
		}

		global $wpdb;
		$has_stats_row = (bool) $wpdb->get_var( $wpdb->prepare( "SELECT order_id FROM {$wpdb->prefix}wc_order_stats WHERE order_id = %d", (int) $order_id ) );

		return ! $has_stats_row;
	}

	/**
	 * Remove the rows of an order trashed before core Analytics imported it, and of its refunds.
	 *
	 * Rows are written at checkout, before core's import runs, so an order trashed in between would keep rows that no report
	 * can reach. An order core already holds keeps its rows, as core keeps its own.
	 *
	 * @since 4.0.0
	 *
	 * @param int $order_id Order ID.
	 */
	public function trash_order( $order_id ) {
		$order = \wc_get_order( $order_id );
		// trashed_post fires for every post type, and with HPOS a post can share its ID with an order, so check the order itself is in the trash.
		if ( ! $order || $order instanceof \WC_Order_Refund || 'trash' !== $order->get_status() ) {
			return;
		}

		global $wpdb;
		if ( $wpdb->get_var( $wpdb->prepare( "SELECT order_id FROM {$wpdb->prefix}wc_order_stats WHERE order_id = %d", (int) $order_id ) ) ) {
			return;
		}

		$table_name = $wpdb->prefix . Installer::TABLE_NAME;
		$deleted    = $wpdb->query( $wpdb->prepare( "DELETE FROM {$table_name} WHERE order_id = %d OR parent_id = %d", (int) $order_id, (int) $order_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		if ( $deleted ) {
			self::invalidate_cache();
		}
	}

	/**
	 * Whether a refund returns the whole of what was left on its order without naming any lines.
	 *
	 * Setting an order to Refunded, or refunding the remaining amount as a lump sum, creates a refund with no line items.
	 * WooCommerce tags it `_refund_type` = 'full' and core's product report then refunds the order's lines in its place.
	 * A refund without the tag is treated the same way when it is the order's only refund and matches its total, as core's
	 * order stats do. A lump sum for part of an order names no lines, so like core it isn't attributed to any product.
	 *
	 * @since 4.0.0
	 *
	 * @param \WC_Order_Refund $refund       Refund.
	 * @param \WC_Order        $parent_order The order it refunds.
	 * @return bool
	 */
	protected static function is_whole_order_refund( $refund, $parent_order ) {
		if ( ! $refund instanceof \WC_Order_Refund || ! $parent_order instanceof \WC_Order || $parent_order instanceof \WC_Order_Refund ) {
			return false;
		}

		if ( count( $refund->get_items() ) > 0 ) {
			return false;
		}

		if ( 'full' === $refund->get_meta( '_refund_type', true ) ) {
			return true;
		}

		return 1 === count( $parent_order->get_refunds() )
			&& wc_format_decimal( abs( (float) $refund->get_total() ) ) === wc_format_decimal( (float) $parent_order->get_total() );
	}

	/**
	 * Write the rows of a whole-order refund.
	 *
	 * The refund has no lines, so each NYP line of the order is refunded in its place, the way core's product report does it:
	 * a row with the line's item ID under the refund's ID, dated when the refund was made, for whatever earlier refunds left.
	 * It copies the line's prices, currency and rate from the line's own row, so it cancels that row exactly.
	 *
	 * @since 4.0.0
	 *
	 * @param \WC_Order_Refund $refund       Refund.
	 * @param \WC_Order        $parent_order The order it refunds.
	 * @return bool Whether any row was written or removed.
	 */
	protected function sync_whole_order_refund( $refund, $parent_order ) {
		global $wpdb;
		$table_name = $wpdb->prefix . Installer::TABLE_NAME;

		$refund_id    = (int) $refund->get_id();
		$parent_id    = (int) $parent_order->get_id();
		$date_created = $refund->get_date_created() ? $refund->get_date_created()->date( 'Y-m-d H:i:s' ) : current_time( 'mysql' );

		// Start over, so a re-sync doesn't leave rows for lines that have since been refunded another way.
		$synced_any = (bool) $wpdb->delete( $table_name, array( 'order_id' => $refund_id ), array( '%d' ) );

		$sale_rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table_name} WHERE order_id = %d AND parent_id = 0", $parent_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		foreach ( $sale_rows as $sale ) {
			$item_id = (int) $sale->order_item_id;

			// What earlier refunds of this line left: its quantity refunded is negative, its total refunded positive.
			$qty      = (int) $sale->qty + (int) $parent_order->get_qty_refunded_for_item( $item_id );
			$subtotal = (float) $sale->line_subtotal - (float) $parent_order->get_total_refunded_for_item( $item_id );

			if ( $qty <= 0 && $subtotal <= 0 ) {
				continue;
			}

			$wpdb->replace(
				$table_name,
				array(
					'order_item_id'   => $item_id,
					'order_id'        => $refund_id,
					'parent_id'       => $parent_id,
					'product_id'      => (int) $sale->product_id,
					'variation_id'    => (int) $sale->variation_id,
					'date_created'    => $date_created,
					'purchase_date'   => $sale->purchase_date,
					'unit_price'      => $sale->unit_price,
					'min_price'       => $sale->min_price,
					'suggested_price' => $sale->suggested_price,
					'max_price'       => $sale->max_price,
					'line_subtotal'   => -1 * max( 0.0, $subtotal ),
					'qty'             => -1 * max( 0, $qty ),
					'order_currency'  => $sale->order_currency,
					'base_rate'       => $sale->base_rate,
					'rate_source'     => $sale->rate_source,
				),
				array( '%d', '%d', '%d', '%d', '%d', '%s', '%s', '%f', '%f', '%f', '%f', '%f', '%d', '%s', '%s', '%s' )
			);

			$synced_any = true;
		}

		return $synced_any;
	}

	/**
	 * Get one product ID for all the translations of a product, so that the report shows one row for them.
	 *
	 * That's the translation in the default language, or the original when there is none, as WooCommerce Multilingual
	 * groups WooCommerce's own Products report. It's stored, so it doesn't depend on the language the report is viewed in.
	 * Without WPML, or anything else answering its hooks, the ID is returned as it is.
	 * See: https://github.com/Backcourt/woocommerce-name-your-price/issues/309
	 *
	 * @since 4.0.0
	 *
	 * @param int    $product_id Product or variation ID, 0 for none.
	 * @param string $post_type  'product' or 'product_variation'.
	 * @return int
	 */
	protected static function get_original_product_id( $product_id, $post_type ) {
		$product_id = (int) $product_id;

		if ( ! $product_id ) {
			return 0;
		}

		$default_id = (int) apply_filters( 'wpml_object_id', $product_id, $post_type, false, apply_filters( 'wpml_default_language', null ) );

		if ( $default_id ) {
			return $default_id;
		}

		$element_type = 'post_' . $post_type;
		$trid         = apply_filters( 'wpml_element_trid', null, $product_id, $element_type );
		$translations = $trid ? apply_filters( 'wpml_get_element_translations', null, $trid, $element_type ) : null;

		foreach ( is_array( $translations ) ? $translations : array() as $translation ) {
			if ( empty( $translation->source_language_code ) && ! empty( $translation->element_id ) ) {
				return (int) $translation->element_id;
			}
		}

		return $product_id;
	}

	/**
	 * Sync an order placed through the Store API, which passes the order object instead of its ID.
	 *
	 * @since 4.0.0
	 *
	 * @param \WC_Order $order
	 */
	public function sync_store_api_order( $order ) {
		if ( is_a( $order, 'WC_Order' ) ) {
			$this->sync_order( $order->get_id() );
		}
	}

	/**
	 * Remove order items for a deleted order.
	 *
	 * @since 4.0.0
	 *
	 * @param int $order_id
	 */
	public function delete_order( $order_id ) {
		global $wpdb;
		$table_name = $wpdb->prefix . Installer::TABLE_NAME;

		$wpdb->delete(
			$table_name,
			array( 'order_id' => (int) $order_id ),
			array( '%d' )
		);

		self::invalidate_cache();
	}

	/**
	 * Remove a single order item when deleted.
	 *
	 * @since 4.0.0
	 *
	 * @param int $item_id
	 */
	public function delete_order_item( $item_id ) {
		global $wpdb;
		$table_name = $wpdb->prefix . Installer::TABLE_NAME;

		$wpdb->delete(
			$table_name,
			array( 'order_item_id' => (int) $item_id ),
			array( '%d' )
		);

		self::invalidate_cache();
	}
}
