<?php
/**
 * DataStore for NYP Analytics Reports.
 *
 * @package WooCommerce Name Your Price/Features
 * @since   4.0.0
 * @version 4.0.0
 */

namespace Backcourt\NameYourPrice\Analytics;

use Automattic\WooCommerce\Admin\API\Reports\DataStore as ReportsDataStore;
use Automattic\WooCommerce\Admin\API\Reports\DataStoreInterface;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * DataStore class.
 */
class DataStore extends ReportsDataStore implements DataStoreInterface {

	/**
	 * Cache identifier.
	 *
	 * @var string
	 */
	protected $cache_key = 'nyp';

	/**
	 * Context identifier.
	 *
	 * @var string
	 */
	protected $context = 'nyp_reports';

	/**
	 * Normalize a report date argument to a MySQL datetime string in the site timezone.
	 *
	 * @param mixed $value DateTimeInterface, date string, or empty.
	 * @return string Formatted datetime, or '' when there is nothing usable.
	 */
	private function normalize_date_arg( $value ) {
		$timezone = new \DateTimeZone( wc_timezone_string() );

		if ( $value instanceof \DateTimeInterface ) {
			$datetime = new \DateTime( '@' . $value->getTimestamp() );
		} elseif ( is_string( $value ) && '' !== trim( $value ) ) {
			try {
				$datetime = new \DateTime( $value, $timezone );
			} catch ( \Exception $e ) {
				return '';
			}
		} else {
			return '';
		}

		$datetime->setTimezone( $timezone );

		return $datetime->format( 'Y-m-d H:i:s' );
	}

	/**
	 * Get non-cached report data from the lookup table or order item meta fallback.
	 *
	 * @param array $query_args
	 * @return object
	 */
	public function get_noncached_data( $query_args ) {
		global $wpdb;

		$lookup_table = $wpdb->prefix . Installer::TABLE_NAME;
		$table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $lookup_table ) ) === $lookup_table;
		$products     = isset( $query_args['products'] ) ? $query_args['products'] : '';

		// Rows join to WooCommerce's order stats so the report follows the same order status rules as the core reports.
		$stats_table = $wpdb->prefix . 'wc_order_stats';
		$from        = "FROM {$lookup_table} AS nyp INNER JOIN {$stats_table} ON {$stats_table}.order_id = nyp.order_id";

		$base_currency = ExchangeRate::base_currency();
		$currency      = isset( $query_args['currency'] ) && '' !== $query_args['currency'] ? wc_clean( $query_args['currency'] ) : 'base';
		$currency      = 'base' === strtolower( $currency ) ? 'base' : strtoupper( $currency );

		// WooCommerce's base DataStore hands `after`/`before` over as DateTime objects in the site timezone
		// (normalize_timezones()); direct callers may still pass strings. Compare in site-local time, which
		// is what Sync writes to date_created and purchase_date.
		$after  = $this->normalize_date_arg( isset( $query_args['after'] ) ? $query_args['after'] : null );
		$before = $this->normalize_date_arg( isset( $query_args['before'] ) ? $query_args['before'] : null );

		// Totals (items sold, revenue) follow core and date a refund when it was made. The price figures date it with the
		// purchase it reverses, so the refund cancels that purchase's price instead of landing in a period with no sale to cancel.
		$date_range = function ( $column ) use ( $wpdb, $after, $before ) {
			$range = '1=1';
			if ( '' !== $after ) {
				$range .= $wpdb->prepare( " AND {$column} >= %s", $after ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			}
			if ( '' !== $before ) {
				$range .= $wpdb->prepare( " AND {$column} <= %s", $before ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			}
			return $range;
		};
		$sale_range     = $date_range( 'nyp.date_created' );
		$purchase_range = $date_range( 'nyp.purchase_date' );

		$filter_where = '';

		if ( ! empty( $products ) ) {
			$prod_ids      = array_map( 'intval', explode( ',', $products ) );
			$filter_where .= ' AND nyp.product_id IN (' . implode( ',', $prod_ids ) . ')';
		}

		// Exclude the statuses WooCommerce excludes (Analytics > Settings, plus trash and auto-draft), using the base class so the lists never drift apart.
		$status_where = $this->get_status_subquery( $query_args );
		if ( '' !== $status_where ) {
			$filter_where .= ' AND ' . $status_where;
		}

		$date_where = " AND {$sale_range}{$filter_where}";

		$results         = array();
		$price_results   = array();
		$price_rows      = array();
		$breakdown_row   = null;
		$intervals_raw   = array();
		$histogram_raw   = array();
		$present         = array();
		$unconverted     = 0;
		$estimated       = 0;
		$is_converted    = 'base' === $currency;
		$rate_sql        = '1';
		$currency_where  = '';

		if ( $table_exists ) {

			// Currencies present in this selection, to know whether a single set of reference prices still makes sense.
			$present = $wpdb->get_col( "SELECT DISTINCT order_currency {$from} WHERE ( {$sale_range} OR {$purchase_range} ){$filter_where} ORDER BY order_currency ASC" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$present = array_values(
				array_unique(
					array_map(
						function ( $code ) use ( $base_currency ) {
							// Rows synced before currency tracking are in the base currency.
							return '' === $code ? $base_currency : $code;
						},
						$present
					)
				)
			);

			if ( $is_converted ) {
				// Convert every money value at the order's own rate. Rows without a rate can't be converted, so they are left out and counted.
				$rate_sql        = 'COALESCE( base_rate, 1 )';
				$currency_where  = " AND ( base_rate IS NOT NULL OR order_currency = '' )";
				$unconverted     = (int) $wpdb->get_var( "SELECT COALESCE( SUM( qty ), 0 ) {$from} WHERE base_rate IS NULL AND order_currency <> ''{$date_where}" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$estimated       = (int) $wpdb->get_var( "SELECT COALESCE( SUM( qty ), 0 ) {$from} WHERE rate_source = 'estimated'{$date_where}" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			} else {
				// Native amounts for one currency only.
				$currency_where = $wpdb->prepare( ' AND ( order_currency = %s' . ( $currency === $base_currency ? " OR order_currency = ''" : '' ) . ' )', $currency ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- the concatenated part is a literal.
			}

			$where       = $date_where . $currency_where;
			$price_where = " AND {$purchase_range}{$filter_where}{$currency_where}";

			$decimals = ExchangeRate::currency_decimals( $is_converted ? $base_currency : $currency );

			// Totals follow core: refund rows carry negative quantities and revenue on the refund date, so they net out of sums.
			// The price figures describe the units customers kept. They read sale and refund rows by purchase date, so a refund
			// nets out of the purchase it reverses: refund rows copy the refunded line's unit, minimum and suggested prices, so
			// summing price × qty leaves exactly the kept units. A period whose purchases were all refunded has no kept units and reads N/A.
			// Unit, minimum and suggested prices are as the customer entered them, which includes tax on stores that enter prices that way.
			// Revenue follows core and excludes tax, so the share of each line paid above the minimum is taken from its subtotal.
			$over_min_sql = "( CASE WHEN min_price IS NOT NULL AND min_price > 0 AND unit_price > 0 THEN GREATEST( 0, 1 - min_price / unit_price ) * line_subtotal ELSE line_subtotal END ) * {$rate_sql}";
			// Per unit, the amount over the minimum is in entered prices, alongside the average price paid and minimum.
			$unit_over_min_sql = "( CASE WHEN min_price IS NOT NULL AND min_price > 0 THEN GREATEST( 0, unit_price - min_price ) ELSE unit_price END ) * qty * {$rate_sql}";

			// Totals per product, on the date each sale or refund was made.
			$sql = "
				SELECT
					product_id,
					SUM( qty ) AS items_sold,
					SUM( line_subtotal * {$rate_sql} ) AS total_revenue,
					SUM( {$over_min_sql} ) AS over_min_revenue
				{$from}
				WHERE 1=1{$where}
				GROUP BY product_id
			";

			$results = $wpdb->get_results( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

			// Price figures per product, over the units kept from purchases made in the period. The minimum and suggested prices
			// are product settings that a refund doesn't change, so they average the purchases themselves.
			$price_sql = "
				SELECT
					product_id,
					SUM( qty ) AS units_kept,
					SUM( unit_price * qty * {$rate_sql} ) AS price_sum,
					SUM( {$unit_over_min_sql} ) AS over_min_sum,
					AVG( CASE WHEN qty > 0 THEN min_price * {$rate_sql} END ) AS avg_min,
					AVG( CASE WHEN qty > 0 THEN suggested_price * {$rate_sql} END ) AS avg_suggested
				{$from}
				WHERE 1=1{$price_where}
				GROUP BY product_id
			";

			$price_results = $wpdb->get_results( $price_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

			// Kept units at each price, for the median, mode and highest price. A refund row shares its purchase's price and rate, so it nets out of that group.
			$price_rows = $wpdb->get_results( "SELECT nyp.product_id, nyp.unit_price * {$rate_sql} AS unit_price, SUM( nyp.qty ) AS qty {$from} WHERE 1=1{$price_where} GROUP BY nyp.product_id, nyp.unit_price, nyp.base_rate HAVING SUM( nyp.qty ) > 0" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

			// Query price choice breakdown over kept units. Each row is compared with its own minimum and suggested price in its own currency, so no conversion is needed.
			// Every row falls in exactly one band, checked in order, so the bands add up to the units kept. A row without a minimum is
			// compared with 0, as for the share paid above the minimum.
			$band_sql      = "CASE
					WHEN unit_price < ( COALESCE( min_price, 0 ) - 0.009 ) THEN 'below'
					WHEN ABS( unit_price - COALESCE( min_price, 0 ) ) < 0.01 THEN 'minimum'
					WHEN suggested_price IS NOT NULL AND ABS( unit_price - suggested_price ) < 0.01 THEN 'suggested'
					WHEN suggested_price IS NOT NULL AND unit_price < suggested_price THEN 'between'
					ELSE 'above'
				END";
			$breakdown_sql = "
				SELECT
					SUM( CASE WHEN {$band_sql} = 'below' THEN qty ELSE 0 END ) AS paid_below,
					SUM( CASE WHEN {$band_sql} = 'minimum' THEN qty ELSE 0 END ) AS paid_minimum,
					SUM( CASE WHEN {$band_sql} = 'between' THEN qty ELSE 0 END ) AS paid_between,
					SUM( CASE WHEN {$band_sql} = 'suggested' THEN qty ELSE 0 END ) AS paid_suggested,
					SUM( CASE WHEN {$band_sql} = 'above' THEN qty ELSE 0 END ) AS paid_above,
					SUM( CASE WHEN unit_price > ( COALESCE( min_price, 0 ) + 0.009 ) THEN qty ELSE 0 END ) AS paid_above_min,
					SUM( qty ) AS units
				{$from}
				WHERE 1=1{$price_where}
			";
			$breakdown_row = $wpdb->get_row( $breakdown_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

			// Query time-series intervals.
			$intervals_sql = "
				SELECT 
					DATE( nyp.date_created ) AS interval_date,
					SUM( qty ) AS items_sold,
					SUM( line_subtotal * {$rate_sql} ) AS total_revenue,
					SUM( {$over_min_sql} ) AS over_min_revenue
				{$from}
				WHERE 1=1{$where}
				GROUP BY DATE( nyp.date_created ) ORDER BY interval_date ASC
			";

			$intervals_raw = $wpdb->get_results( $intervals_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

			// Query price histogram buckets of kept units. Converted prices are rounded to the display precision so near-identical conversions share a bucket.
			$histogram_sql = "
				SELECT
					ROUND( unit_price * {$rate_sql}, {$decimals} ) AS unit_price,
					AVG( CASE WHEN qty > 0 THEN min_price * {$rate_sql} END ) AS min_price,
					AVG( CASE WHEN qty > 0 THEN suggested_price * {$rate_sql} END ) AS suggested_price,
					SUM( qty ) AS units_sold
				{$from}
				WHERE 1=1{$price_where}
				GROUP BY ROUND( unit_price * {$rate_sql}, {$decimals} ) HAVING SUM( qty ) > 0 ORDER BY unit_price ASC
			";

			$histogram_raw = $wpdb->get_results( $histogram_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}

		// Minimum and suggested prices only line up across orders when there is a single currency in the selection.
		$has_reference_prices = ! $is_converted || count( $present ) <= 1;

		$intervals = array();
		if ( ! empty( $intervals_raw ) ) {
			foreach ( $intervals_raw as $i_row ) {
				$d_start = gmdate( 'Y-m-d H:i:s', strtotime( $i_row->interval_date ) );
				$d_end   = gmdate( 'Y-m-d 23:59:59', strtotime( $i_row->interval_date ) );
				$intervals[] = array(
					'date'             => $d_start,
					'date_start'       => $d_start,
					'date_end'         => $d_end,
					'items_sold'       => (int) $i_row->items_sold,
					'total_revenue'    => round( (float) $i_row->total_revenue, 2 ),
					'over_min_revenue' => round( (float) $i_row->over_min_revenue, 2 ),
					'subtotals'        => array(
						'total_nyp_revenue'      => round( (float) $i_row->total_revenue, 2 ),
						'total_over_min_revenue' => round( (float) $i_row->over_min_revenue, 2 ),
						'total_nyp_items_sold'   => (int) $i_row->items_sold,
					),
				);
			}
		}

		$price_histogram = array();
		if ( ! empty( $histogram_raw ) ) {
			foreach ( $histogram_raw as $h_row ) {
				$price_histogram[] = array(
					'unit_price'      => (float) $h_row->unit_price,
					'min_price'       => $has_reference_prices && null !== $h_row->min_price ? (float) $h_row->min_price : null,
					'suggested_price' => $has_reference_prices && null !== $h_row->suggested_price ? (float) $h_row->suggested_price : null,
					'units_sold'      => (int) $h_row->units_sold,
				);
			}
		}

		// Counts of kept units. A refund nets out of its purchase's band; the floor at 0 only guards rows synced out of step.
		// A store manager can set a price below the minimum when editing an order, so those units get a band of their own.
		$price_choice_breakdown = array(
			'paid_below_minimum'         => isset( $breakdown_row->paid_below ) ? max( 0, (int) $breakdown_row->paid_below ) : 0,
			'paid_minimum'               => isset( $breakdown_row->paid_minimum ) ? max( 0, (int) $breakdown_row->paid_minimum ) : 0,
			'paid_between_min_suggested' => isset( $breakdown_row->paid_between ) ? max( 0, (int) $breakdown_row->paid_between ) : 0,
			'paid_exact_suggested'       => isset( $breakdown_row->paid_suggested ) ? max( 0, (int) $breakdown_row->paid_suggested ) : 0,
			'paid_above_suggested'       => isset( $breakdown_row->paid_above ) ? max( 0, (int) $breakdown_row->paid_above ) : 0,
		);

		// Share of kept units bought above their own minimum, so it holds across products with different prices. A product without a minimum
		// counts any non-zero price, matching the revenue above minimum. Null when no units were kept, so the tile can read N/A.
		$units_kept_total   = isset( $breakdown_row->units ) ? (int) $breakdown_row->units : 0;
		$pct_paid_above_min = $units_kept_total > 0 ? round( ( max( 0, (int) $breakdown_row->paid_above_min ) / $units_kept_total ) * 100, 1 ) : null;

		// One entry per kept unit, for the median, mode and highest price.
		$product_prices = array();
		if ( ! empty( $price_rows ) ) {
			foreach ( $price_rows as $p_row ) {
				if ( null === $p_row->unit_price ) {
					continue;
				}
				$pid = (int) $p_row->product_id;
				for ( $q = 0; $q < (int) $p_row->qty; $q++ ) {
					$product_prices[ $pid ][] = (float) $p_row->unit_price;
				}
			}
		}

		// Totals and price figures come from different dates, so a product can appear in either: a refund in the period of a
		// purchase made earlier, or a purchase in the period refunded later. Merge them by product.
		$rows_by_product = array();
		foreach ( (array) $results as $row ) {
			$rows_by_product[ (int) $row->product_id ]['totals'] = $row;
		}
		foreach ( (array) $price_results as $row ) {
			$rows_by_product[ (int) $row->product_id ]['prices'] = $row;
		}

		$total_revenue    = 0.0;
		$total_items_sold = 0;
		$total_over_min   = 0.0;
		$total_kept       = 0;
		$total_price_sum  = 0.0;
		$total_over_sum   = 0.0;

		$items = array();

		foreach ( $rows_by_product as $pid => $rows ) {
			$totals_row = isset( $rows['totals'] ) ? $rows['totals'] : null;
			$price_row  = isset( $rows['prices'] ) ? $rows['prices'] : null;

			$rev       = $totals_row ? (float) $totals_row->total_revenue : 0.0;
			$sold      = $totals_row ? (int) $totals_row->items_sold : 0;
			$over_min  = $totals_row ? round( (float) $totals_row->over_min_revenue, 2 ) : 0.0;
			$kept      = $price_row ? (int) $price_row->units_kept : 0;
			$suggested = $price_row && null !== $price_row->avg_suggested ? (float) $price_row->avg_suggested : 0.0;
			$min       = $price_row && null !== $price_row->avg_min ? (float) $price_row->avg_min : 0.0;

			// With no kept units there is nothing to average, so the price figures are null and the report reads N/A.
			$avg_paid     = null;
			$avg_over_min = null;
			$median       = null;
			$mode         = null;
			$max_paid     = null;

			if ( $kept > 0 ) {
				$avg_paid     = (float) $price_row->price_sum / $kept;
				$avg_over_min = (float) $price_row->over_min_sum / $kept;

				$total_kept      += $kept;
				$total_price_sum += (float) $price_row->price_sum;
				$total_over_sum  += (float) $price_row->over_min_sum;

				if ( ! empty( $product_prices[ $pid ] ) ) {
					$p_arr = $product_prices[ $pid ];
					sort( $p_arr );
					$count = count( $p_arr );

					$middle = (int) floor( $count / 2 );
					if ( 0 === $count % 2 ) {
						$median = ( $p_arr[ $middle - 1 ] + $p_arr[ $middle ] ) / 2.0;
					} else {
						$median = $p_arr[ $middle ];
					}

					$formatted_prices = array_map(
						function ( $v ) {
							return number_format( (float) $v, 2, '.', '' );
						},
						$p_arr
					);
					$counts           = array_count_values( $formatted_prices );
					arsort( $counts );
					$mode     = (float) key( $counts );
					$max_paid = end( $p_arr );
				}
			}

			$total_revenue    += $rev;
			$total_items_sold += $sold;
			$total_over_min   += $over_min;

			$post_obj   = get_post( $pid );
			$post_title = $post_obj ? $post_obj->post_title : '';
			$title_val  = ! empty( $post_title ) ? $post_title : sprintf(
				/* translators: %d: product ID. */
				__( 'Product #%d', 'wc_name_your_price' ),
				$pid
			);

			// What the revenue would have been had everyone paid the minimum, excluding tax like the revenue it sits beside.
			$baseline = round( $rev - $over_min, 2 );

			$items[] = array(
				'product_id'             => $pid,
				'title'                  => $title_val,
				'product_title'          => $title_val,
				'items_sold'             => $sold,
				'units_kept'             => max( 0, $kept ),
				'total_revenue'          => round( $rev, 2 ),
				'total_nyp_revenue'      => round( $rev, 2 ),
				'total_baseline_revenue' => $baseline,
				'total_over_min_revenue' => $over_min,
				'over_min_revenue'       => $over_min,
				'avg_min_price'          => round( $min, 2 ),
				'min_price'              => round( $min, 2 ),
				'avg_suggested_price'    => round( $suggested, 2 ),
				'suggested_price'        => round( $suggested, 2 ),
				'avg_price_paid'         => null === $avg_paid ? null : round( $avg_paid, 2 ),
				'avg_over_min'           => null === $avg_over_min ? null : round( $avg_over_min, 2 ),
				'pct_over_min'           => null === $avg_paid ? null : ( $min > 0 ? round( ( ( $avg_paid - $min ) / $min ) * 100, 1 ) : 0.0 ),
				'median_price_paid'      => null === $median ? null : round( $median, 2 ),
				'mode_price_paid'        => null === $mode ? null : round( $mode, 2 ),
				'pct_above_suggested'    => null === $avg_paid ? null : ( $suggested > 0 ? round( ( ( $avg_paid - $suggested ) / $suggested ) * 100, 1 ) : 0.0 ),
				'max_price_paid'         => null === $max_paid ? null : round( (float) $max_paid, 2 ),
			);
		}

		// Weighted by kept units, like the table's summary strip. Null when no units were kept, so it reads N/A.
		$overall_avg_paid = $total_kept > 0 ? round( $total_price_sum / $total_kept, 2 ) : null;
		$overall_over_min = $total_kept > 0 ? round( $total_over_sum / $total_kept, 2 ) : null;

		return (object) array(
			'totals'                 => array(
				'total_nyp_revenue'      => round( $total_revenue, 2 ),
				'total_nyp_items_sold'   => $total_items_sold,
				'total_over_min_revenue' => round( $total_over_min, 2 ),
				'avg_price_paid'         => $overall_avg_paid,
				'avg_suggested_price'    => 0.0,
				'avg_delta_vs_suggested' => 0.0,
				'over_minimum_premium'   => $overall_over_min,
				'pct_paid_above_minimum' => $pct_paid_above_min,
				'unconverted_items'      => $unconverted,
				'estimated_items'        => $estimated,
			),
			'currency'               => ExchangeRate::describe_currency( $is_converted ? $base_currency : $currency, $present, $is_converted ),
			'intervals'              => $intervals,
			'price_histogram'        => $price_histogram,
			'price_choice_breakdown' => $price_choice_breakdown,
			'items'                  => $items,
		);
	}
}
