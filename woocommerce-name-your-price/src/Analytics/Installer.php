<?php
/**
 * Database installer for NYP Analytics lookup tables.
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
 * Installer class.
 */
class Installer {
	const TABLE_NAME = 'wc_nyp_order_item_lookup';

	/**
	 * Create database table schema using dbDelta.
	 *
	 * A refund row's order_id is the refund and its date_created is the refund date, as in core's product lookup table.
	 * parent_id is the order it refunds (0 on sales), as in core's order stats table, and purchase_date is that order's
	 * date, so the price figures can net a refund against the purchase it reverses.
	 *
	 * The key includes order_id, as core's does, because a whole-order refund has no line items of its own: its rows reuse
	 * the item IDs of the lines it refunds.
	 */
	public static function create_tables() {

		global $wpdb;

		$table_name      = $wpdb->prefix . self::TABLE_NAME;
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			order_item_id BIGINT UNSIGNED NOT NULL,
			order_id BIGINT UNSIGNED NOT NULL,
			parent_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			product_id BIGINT UNSIGNED NOT NULL,
			variation_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			date_created DATETIME NOT NULL,
			purchase_date DATETIME NOT NULL,
			unit_price DECIMAL(19,4) NOT NULL DEFAULT 0.0000,
			min_price DECIMAL(19,4) NULL DEFAULT NULL,
			suggested_price DECIMAL(19,4) NULL DEFAULT NULL,
			max_price DECIMAL(19,4) NULL DEFAULT NULL,
			line_subtotal DECIMAL(19,4) NOT NULL DEFAULT 0.0000,
			qty INT NOT NULL DEFAULT 1,
			order_currency CHAR(3) NOT NULL DEFAULT '',
			base_rate DECIMAL(19,8) NULL DEFAULT NULL,
			rate_source VARCHAR(20) NOT NULL DEFAULT '',
			PRIMARY KEY  (order_item_id, order_id),
			KEY order_id (order_id),
			KEY parent_id (parent_id),
			KEY product_id (product_id),
			KEY date_created (date_created),
			KEY purchase_date (purchase_date),
			KEY order_currency (order_currency)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}
}
