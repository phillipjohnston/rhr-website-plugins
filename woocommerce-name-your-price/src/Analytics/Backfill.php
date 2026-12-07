<?php
/**
 * Historical order item metadata backfill tool.
 *
 * @package WooCommerce Name Your Price/Features
 * @since   4.0.0
 * @version 4.0.0
 */

namespace Backcourt\NameYourPrice\Analytics;

use Automattic\WooCommerce\Utilities\OrderUtil;
use Backcourt\NameYourPrice\Traits\Singleton;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Backfill class.
 */
class Backfill {
	use Singleton;

	/**
	 * Bootstraps class and hooks.
	 */
	protected function setup() {
		add_filter( 'woocommerce_debug_tools', array( $this, 'register_debug_tool' ) );
		add_action( 'admin_post_wc_nyp_run_backfill', array( $this, 'handle_manual_trigger' ) );
		add_action( 'woocommerce_analytics_update_product', array( $this, 'sync_nyp_order_item_meta' ), 10, 2 );
		add_action( 'wc_nyp_backfill_batch', array( $this, 'process_batch_action' ) );
		add_action( 'wc_nyp_resolve_rates_batch', array( $this, 'process_rate_resolution_batch' ) );
	}

	/**
	 * SQL that leaves out line items of orders trashed before core Analytics imported them.
	 *
	 * Core skips importing a trashed order it doesn't already hold, so its rows could never reach a report. A refund's line
	 * items are left out with its order. Orders core already holds stay in, trashed or not, as their stats rows do.
	 *
	 * @since 4.0.0
	 *
	 * @param string $orders_table Orders table, aliased `o` in the query.
	 * @return array{join: string, where: string}
	 */
	private static function get_untracked_trash_sql( $orders_table ) {
		global $wpdb;

		$is_posts_table = $wpdb->posts === $orders_table;
		$status_column  = $is_posts_table ? 'post_status' : 'status';
		$parent_column  = $is_posts_table ? 'post_parent' : 'parent_order_id';

		return array(
			'join'  => " LEFT JOIN {$orders_table} parent_o ON parent_o.id = o.{$parent_column} AND o.{$parent_column} > 0
				LEFT JOIN {$wpdb->prefix}wc_order_stats order_stats ON order_stats.order_id = o.id",
			'where' => " AND ( order_stats.order_id IS NOT NULL OR ( o.{$status_column} <> 'trash' AND COALESCE( parent_o.{$status_column}, '' ) <> 'trash' ) )",
		);
	}

	/**
	 * Check if historical backfill is needed.
	 *
	 * Automatically sets option and returns false if site has no orders or no NYP products.
	 *
	 * @return bool
	 */
	public static function needs_backfill() {
		global $wpdb;

		$lookup_table = $wpdb->prefix . Installer::TABLE_NAME;
		$table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $lookup_table ) ) === $lookup_table;
		if ( ! $table_exists ) {
			Installer::create_tables();
		}

		$dismissed_id = (int) get_option( 'wc_nyp_historical_backfill_dismissed_item_id', 0 );
		$orders_table = OrderUtil::get_table_for_orders();
		$trash_sql    = self::get_untracked_trash_sql( $orders_table );

		// Check if there are any line items for NYP products that are missing from the lookup table.
		// Line items left behind by a deleted order can never be synced, so only items whose order still exists count.
		$sql = "
			SELECT oi.order_item_id
			FROM {$wpdb->prefix}woocommerce_order_items oi
			INNER JOIN {$orders_table} o
				ON oi.order_id = o.id{$trash_sql['join']}
			INNER JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim_prod
				ON oi.order_item_id = oim_prod.order_item_id AND oim_prod.meta_key IN ('_product_id', '_variation_id')
			INNER JOIN {$wpdb->postmeta} pm 
				ON oim_prod.meta_value = pm.post_id AND pm.meta_key = '_nyp' AND pm.meta_value IN ('yes', '1')
			LEFT JOIN {$lookup_table} nyp_lookup 
				ON oi.order_item_id = nyp_lookup.order_item_id
			WHERE oi.order_item_type = 'line_item' AND nyp_lookup.order_item_id IS NULL{$trash_sql['where']}
		";

		if ( $dismissed_id > 0 ) {
			$sql .= $wpdb->prepare( ' AND oi.order_item_id > %d', $dismissed_id );
		}

		$sql .= ' LIMIT 1';

		$unfilled_count = (int) $wpdb->get_var( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		if ( $unfilled_count > 0 ) {
			return true;
		}

		// Rows synced before currency tracking existed need to be re-synced to pick up their currency and rate.
		return (int) $wpdb->get_var( "SELECT order_item_id FROM {$lookup_table} WHERE order_currency = '' LIMIT 1" ) > 0; // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Count lookup rows in a non-base currency whose exchange rate is unknown.
	 *
	 * @return int
	 */
	public static function count_unconverted_items() {
		global $wpdb;

		$lookup_table = $wpdb->prefix . Installer::TABLE_NAME;

		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$lookup_table} WHERE base_rate IS NULL AND order_currency <> ''" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Re-resolve rates for rows that have none, optionally estimating from today's rates.
	 *
	 * Rows keep their native-currency values, so this only touches orders with an unknown rate and never rescans the full order history.
	 *
	 * @param bool $estimate Use today's rate when the order's own rate can't be found.
	 * @return array
	 */
	public function start_rate_resolution( $estimate = false ) {
		update_option( 'wc_nyp_rate_resolution_estimate', $estimate ? 'yes' : 'no' );

		if ( ! wc()->queue()->get_next( 'wc_nyp_resolve_rates_batch' ) ) {
			wc()->queue()->schedule_single( time(), 'wc_nyp_resolve_rates_batch', array( 'start_id' => 0 ), 'wc-nyp-analytics' );
		}

		return array(
			'status'      => 'running',
			'unconverted' => self::count_unconverted_items(),
		);
	}

	/**
	 * Action Scheduler worker: resolve rates for one batch of orders.
	 *
	 * @param int $start_id Order ID cursor.
	 * @param int $batch_size Orders per batch.
	 */
	public function process_rate_resolution_batch( $start_id = 0, $batch_size = 50 ) {
		global $wpdb;

		$lookup_table = $wpdb->prefix . Installer::TABLE_NAME;
		$estimate     = 'yes' === get_option( 'wc_nyp_rate_resolution_estimate', 'no' );

		$order_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT order_id FROM {$lookup_table} WHERE base_rate IS NULL AND order_currency <> '' AND order_id > %d ORDER BY order_id ASC LIMIT %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				(int) $start_id,
				(int) $batch_size
			)
		);

		if ( empty( $order_ids ) ) {
			return;
		}

		foreach ( $order_ids as $order_id ) {
			Sync::get_instance()->sync_order( (int) $order_id, $estimate );
		}

		if ( count( $order_ids ) === (int) $batch_size ) {
			wc()->queue()->schedule_single( time(), 'wc_nyp_resolve_rates_batch', array( 'start_id' => (int) end( $order_ids ) ), 'wc-nyp-analytics' );
		}
	}

	/**
	 * Register WooCommerce Status Tool for backfilling NYP order item meta.
	 *
	 * @param array $tools
	 * @return array
	 */
	public function register_debug_tool( $tools ) {
		$tools['nyp_backfill_analytics'] = array(
			'name'     => __( 'Backfill Name Your Price Analytics Data', 'wc_name_your_price' ),
			'button'   => __( 'Backfill Data', 'wc_name_your_price' ),
			'desc'     => __( 'Scans historical order line items and populates Name Your Price analytics lookup data based on product configuration.', 'wc_name_your_price' ),
			'callback' => array( $this, 'run_tool' ),
		);

		return $tools;
	}

	/**
	 * Callback for WooCommerce Debug Tool button click.
	 *
	 * @return string
	 */
	public function run_tool() {
		$result = $this->start_backfill();
		return sprintf(
			/* translators: 1: number of updated order items, 2: number of scanned order items */
			__( 'Name Your Price backfill initiated in background via Action Scheduler. Status: %s.', 'wc_name_your_price' ),
			$result['status']
		);
	}

	/**
	 * Handle manual trigger from notice or admin POST.
	 */
	public function handle_manual_trigger() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'wc_name_your_price' ) );
		}

		check_admin_referer( 'wc_nyp_backfill', 'wc_nyp_backfill_nonce' );

		$this->start_backfill();

		$redirect_url = add_query_arg(
			array(
				'page'           => 'wc-admin',
				'path'           => '/analytics/nyp',
				'nyp_backfilled' => '1',
			),
			admin_url( 'admin.php' )
		);

		wp_safe_redirect( $redirect_url );
		exit;
	}

	/**
	 * Dismiss/skip historical backfill.
	 */
	public function dismiss_backfill() {
		global $wpdb;
		$max_id = (int) $wpdb->get_var( "SELECT MAX(order_item_id) FROM {$wpdb->prefix}woocommerce_order_items" );
		update_option( 'wc_nyp_historical_backfill_dismissed_item_id', $max_id );
		update_option( 'wc_nyp_historical_backfill_completed', time() );
	}

	/**
	 * Get current backfill progress and status derived directly from Action Scheduler and options.
	 *
	 * @return array
	 */
	public static function get_progress() {
		$completed = (bool) get_option( 'wc_nyp_historical_backfill_completed' );
		// Covers a batch that is executing right now as well as the next one waiting, which the queue's get_next() misses.
		$is_queued = as_has_scheduled_action( 'wc_nyp_backfill_batch' );

		if ( $is_queued ) {
			$status = 'running';
		} elseif ( $completed ) {
			$status = 'completed';
		} else {
			$status = 'idle';
		}

		$progress = get_option(
			'wc_nyp_backfill_progress',
			array(
				'scanned' => 0,
				'updated' => 0,
				'last_id' => 0,
			)
		);

		return array(
			'status'    => $status,
			'completed' => $completed,
			'scanned'   => isset( $progress['scanned'] ) ? (int) $progress['scanned'] : 0,
			'updated'   => isset( $progress['updated'] ) ? (int) $progress['updated'] : 0,
		);
	}

	/**
	 * Schedule asynchronous backfill process via Action Scheduler.
	 *
	 * @return array
	 */
	public function start_backfill() {
		// A second click (or the debug tool) while a backfill is running leaves the running one, and its progress, alone.
		if ( as_has_scheduled_action( 'wc_nyp_backfill_batch' ) ) {
			return self::get_progress();
		}

		delete_option( 'wc_nyp_historical_backfill_dismissed_item_id' );
		delete_option( 'wc_nyp_historical_backfill_dismissed' );
		delete_option( 'wc_nyp_historical_backfill_completed' );
		update_option(
			'wc_nyp_backfill_progress',
			array(
				'scanned' => 0,
				'updated' => 0,
				'last_id' => 0,
			)
		);

		wc()->queue()->schedule_single( time(), 'wc_nyp_backfill_batch', array( 'start_id' => 0 ), 'wc-nyp-analytics' );

		return array(
			'status'  => 'running',
			'scanned' => 0,
			'updated' => 0,
		);
	}

	/**
	 * Action Scheduler worker callback for processing a single batch.
	 *
	 * @param int $start_id ID cursor threshold.
	 * @param int $batch_size Max items to process per batch.
	 * @return array Batch execution result.
	 */
	public function process_batch_action( $start_id = 0, $batch_size = 100 ) {
		global $wpdb;

		$start_id = (int) $start_id;
		/**
		 * `wc_nyp_analytics_backfill_batch_size` filter
		 *
		 * @since 4.0.0
		 *
		 * @param int $batch_size The number of items to process simultaneously
		 * @return int
		 */
		$batch_size = (int) apply_filters( 'wc_nyp_analytics_backfill_batch_size', $batch_size );

		$orders_table = OrderUtil::get_table_for_orders();
		$trash_sql    = self::get_untracked_trash_sql( $orders_table );

		// Line items left behind by a deleted order can't be synced, so only items whose order still exists are scanned, as in needs_backfill().
		// Orders trashed before core imported them are left out too: core never reports on them.
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names and fixed SQL fragments.
		$sql = $wpdb->prepare(
			"SELECT oi.order_item_id
			FROM {$wpdb->prefix}woocommerce_order_items oi
			INNER JOIN {$orders_table} o
				ON oi.order_id = o.id{$trash_sql['join']}
			WHERE oi.order_item_type = 'line_item' AND oi.order_item_id > %d{$trash_sql['where']}
			ORDER BY oi.order_item_id ASC
			LIMIT %d",
			$start_id,
			$batch_size
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$order_item_ids = $wpdb->get_col( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		$progress = get_option(
			'wc_nyp_backfill_progress',
			array(
				'scanned' => 0,
				'updated' => 0,
				'last_id' => 0,
			)
		);
		$scanned  = isset( $progress['scanned'] ) ? (int) $progress['scanned'] : 0;
		$updated  = isset( $progress['updated'] ) ? (int) $progress['updated'] : 0;

		if ( empty( $order_item_ids ) ) {
			update_option( 'wc_nyp_historical_backfill_completed', time() );
			return array(
				'scanned' => $scanned,
				'updated' => $updated,
				'status'  => 'completed',
			);
		}

		$last_id = $start_id;

		foreach ( $order_item_ids as $item_id ) {
			$item_id = (int) $item_id;
			$last_id = $item_id;
			++$scanned;

			$item = \WC_Order_Factory::get_order_item( $item_id );
			if ( ! $item || ! is_a( $item, 'WC_Order_Item_Product' ) ) {
				continue;
			}

			$product = $item->get_product();
			if ( ! $product || ! \WC_Name_Your_Price_Helpers::is_nyp( $product ) ) {
				continue;
			}

			$order = $item->get_order();
			if ( ! $order ) {
				continue;
			}

			if ( $item->get_meta( '_wc_nyp_is_nyp', true ) !== 'yes' ) {
				Order::flag_item( $item, $product );
				$item->save_meta_data();
			}

			Sync::get_instance()->sync_order( $order->get_id() );

			// A whole-order refund has no line items for this scan to find, so it's synced with its order, once the order's rows are in.
			if ( ! $order instanceof \WC_Order_Refund ) {
				foreach ( $order->get_refunds() as $refund ) {
					if ( ! $refund->get_items() ) {
						Sync::get_instance()->sync_order( $refund->get_id() );
					}
				}
			}

			++$updated;
		}

		$new_progress = array(
			'scanned' => $scanned,
			'updated' => $updated,
			'last_id' => $last_id,
		);

		update_option( 'wc_nyp_backfill_progress', $new_progress );

		if ( count( $order_item_ids ) === $batch_size ) {
			wc()->queue()->schedule_single( time(), 'wc_nyp_backfill_batch', array( 'start_id' => $last_id ), 'wc-nyp-analytics' );
			$status = 'running';
		} else {
			update_option( 'wc_nyp_historical_backfill_completed', time() );
			$status = 'completed';
		}

		return array(
			'scanned' => $scanned,
			'updated' => $updated,
			'status'  => $status,
		);
	}

	/**
	 * Run historical order item meta backfill logic.
	 *
	 * @param int $limit Max orders to scan per batch (0 for no limit).
	 * @return array Counts of updated and scanned items.
	 */
	public function run_backfill( $limit = 200 ) {
		return $this->start_backfill();
	}

	/**
	 * Automatically sync NYP order item meta when WooCommerce Analytics updates an order item.
	 *
	 * @param int $order_item_id
	 * @param int $order_id
	 */
	public function sync_nyp_order_item_meta( $order_item_id, $order_id ) {
		$item = \WC_Order_Factory::get_order_item( $order_item_id );
		if ( ! $item || ! is_a( $item, 'WC_Order_Item_Product' ) ) {
			return;
		}

		if ( $item->get_meta( '_wc_nyp_is_nyp', true ) === 'yes' ) {
			return;
		}

		$product = $item->get_product();
		if ( ! $product || ! \WC_Name_Your_Price_Helpers::is_nyp( $product ) ) {
			return;
		}

		Order::flag_item( $item, $product );
		$item->save_meta_data();
	}
}
