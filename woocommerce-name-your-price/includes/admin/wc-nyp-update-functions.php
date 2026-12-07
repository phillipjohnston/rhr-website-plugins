<?php
/**
 * Name Your Price Upgrade Functions
 *
 * @package  WooCommerce Name Your Price/Admin/Functions
 * @since    3.5.0
 * @version  4.0.0
 */

use Automattic\WooCommerce\Admin\Notes\Notes;
use Backcourt\NameYourPrice\Analytics\Installer;
use Backcourt\NameYourPrice\SuggestedPrices\Admin as SuggestedPricesAdmin;
use Backcourt\NameYourPrice\SuggestedPrices\Feature as SuggestedPrices;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Update the suggested and min text options
 *
 * @since 3.5.0
 */
function wc_nyp_300_update_text_options() {

	$_placeholder = '%PRICE%';

	// Get options.
	$min_text       = get_option( 'woocommerce_nyp_minimum_text' );
	$suggested_text = get_option( 'woocommerce_nyp_suggested_text' );

	// Set or update minimum price text. Skip if it already has the placeholder, so a re-run can't double it.
	if ( false !== $min_text && false === strpos( $min_text, $_placeholder ) ) {
		$min_text = is_rtl() ? $_placeholder . ' ' . $min_text : $min_text . ' ' . $_placeholder;
		update_option( 'woocommerce_nyp_minimum_text', $min_text );
	}

	// Set or update suggested price text. Skip if it already has the placeholder, so a re-run can't double it.
	if ( false !== $suggested_text && false === strpos( $suggested_text, $_placeholder ) ) {
		$suggested_text = is_rtl() ? $_placeholder . ' ' . $suggested_text : $suggested_text . ' ' . $_placeholder;
		update_option( 'woocommerce_nyp_suggested_text', $suggested_text );
	}

	return false;
}

/**
 * Create Analytics lookup tables for 4.0.0 update.
 *
 * @since 4.0.0
 * @return false
 */
function wc_nyp_400_create_analytics_tables() {
	Installer::create_tables();
	return false;
}

/**
 * Migrate legacy suggested amounts meta to 4.0.0 suggested prices meta.
 *
 * Processes products in batches. Each migrated product has its legacy meta removed, so the next batch picks up where
 * this one left off.
 *
 * @since 4.0.0
 * @return bool True if more products may need migrating, false when done.
 */
function wc_nyp_400_migrate_suggested_prices() {
	global $wpdb;

	$batch_size = 200;

	$product_ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key IN ( %s, %s ) ORDER BY post_id ASC LIMIT %d",
			'_wc_nyp_use_suggested_amounts',
			'_wc_nyp_suggested_amounts',
			$batch_size
		)
	);

	// Nothing to port unless the Suggested Amounts mini-extension was in use.
	if ( empty( $product_ids ) ) {
		return false;
	}

	foreach ( $product_ids as $product_id ) {
		$product_id  = (int) $product_id;
		$use_amounts = wc_string_to_bool( get_post_meta( $product_id, '_wc_nyp_use_suggested_amounts', true ) );

		if ( $use_amounts ) {
			$old_amounts = get_post_meta( $product_id, '_wc_nyp_suggested_amounts', true );
			if ( ! empty( $old_amounts ) && is_array( $old_amounts ) ) {
				$prices = SuggestedPrices::normalize_legacy( $old_amounts, $product_id );
				if ( ! empty( $prices ) ) {
					update_post_meta( $product_id, '_wc_nyp_suggested_prices', $prices );

					// Keep the single suggested price in step with the default, as saving the product would.
					$default_price = SuggestedPricesAdmin::get_default_price( $prices );
					if ( '' !== $default_price ) {
						update_post_meta( $product_id, '_suggested_price', $default_price );
					}

					// Ask the store owner to check the default that was picked for them.
					WC_NYP_Notes_Suggested_Prices_Migrated::add();
				}
			}
		}

		delete_post_meta( $product_id, '_wc_nyp_use_suggested_amounts' );
		delete_post_meta( $product_id, '_wc_nyp_suggested_amounts' );
	}

	return count( $product_ids ) === $batch_size;
}

/**
 * Delete the old survey note, which links to a retired form.
 *
 * WC_NYP_Notes_Help_Improve adds its replacement under a new name.
 *
 * @since 4.0.0
 * @return false
 */
function wc_nyp_400_delete_old_survey_note() {
	Notes::delete_notes_with_name( 'wc-nyp-admin-help-improve-note' );
	return false;
}

/**
 * Turn variable billing period subscriptions into subscriptions billed at their minimum billing period.
 *
 * Variable billing periods let customers choose how often they pay, and were removed in 4.0.0. The minimum and maximum
 * prices were per minimum billing period, so the subscription is billed at that period and they keep their meaning.
 * The suggested price was per suggested billing period, so it's converted to the minimum billing period. The length was
 * counted in the subscription's saved period, so it's converted too.
 *
 * Works on the product meta directly, as WooCommerce Subscriptions may be inactive. Processes products in batches.
 * Each product has its variable billing meta removed, so the next batch picks up where this one left off.
 *
 * @since 4.0.0
 * @return bool True if more products may need updating, false when done.
 */
function wc_nyp_400_remove_variable_billing() {
	global $wpdb;

	$batch_size = 200;

	$product_ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s ORDER BY post_id ASC LIMIT %d",
			'_variable_billing',
			$batch_size
		)
	);

	$factors = array(
		'day'   => 365,
		'week'  => 52,
		'month' => 12,
		'year'  => 1,
	);

	$updated_ids = get_option( 'wc_nyp_variable_billing_removed', array() );
	$updated_ids = is_array( $updated_ids ) ? $updated_ids : array();

	foreach ( $product_ids as $product_id ) {
		$product_id = (int) $product_id;

		// Only simple subscriptions could have a variable billing period.
		$is_variable_billing = wc_string_to_bool( get_post_meta( $product_id, '_variable_billing', true ) ) && 'subscription' === WC_Product_Factory::get_product_type( $product_id );

		if ( $is_variable_billing ) {
			// Both periods defaulted to a month.
			$minimum_period = get_post_meta( $product_id, '_minimum_billing_period', true );
			$minimum_period = isset( $factors[ $minimum_period ] ) ? $minimum_period : 'month';

			$suggested_period = get_post_meta( $product_id, '_suggested_billing_period', true );
			$suggested_period = isset( $factors[ $suggested_period ] ) ? $suggested_period : 'month';

			$saved_period = get_post_meta( $product_id, '_subscription_period', true );
			$length       = (int) get_post_meta( $product_id, '_subscription_length', true );

			// Keep the subscription as long as it was. A length of 0 never expires, so a shorter one mustn't round down to it.
			if ( $length > 0 && isset( $factors[ $saved_period ] ) && $saved_period !== $minimum_period ) {
				update_post_meta( $product_id, '_subscription_length', max( 1, (int) floor( $length * $factors[ $minimum_period ] / $factors[ $saved_period ] ) ) );
			}

			update_post_meta( $product_id, '_subscription_period', $minimum_period );
			update_post_meta( $product_id, '_subscription_period_interval', 1 );

			// A list of suggested prices is shown as entered, so only a single suggested price is converted.
			$suggested        = get_post_meta( $product_id, '_suggested_price', true );
			$suggested_prices = get_post_meta( $product_id, '_wc_nyp_suggested_prices', true );

			if ( $suggested_period !== $minimum_period && is_numeric( $suggested ) && $suggested > 0 && empty( $suggested_prices ) ) {
				$suggested = round( $suggested * $factors[ $suggested_period ] / $factors[ $minimum_period ], wc_get_price_decimals() );
				update_post_meta( $product_id, '_suggested_price', wc_format_decimal( $suggested ) );
			}

			$updated_ids[] = $product_id;

			wc_delete_product_transients( $product_id );
		}

		delete_post_meta( $product_id, '_variable_billing' );
		delete_post_meta( $product_id, '_minimum_billing_period' );
		delete_post_meta( $product_id, '_suggested_billing_period' );
	}

	$more = count( $product_ids ) === $batch_size;

	if ( $updated_ids ) {
		update_option( 'wc_nyp_variable_billing_removed', array_values( array_unique( $updated_ids ) ), false );

		// Tell the store owner once every product is updated, so the note lists them all.
		if ( ! $more ) {
			WC_NYP_Notes_Variable_Billing_Removed::add();
		}
	}

	return $more;
}

/**
 * Watch for prices sent to the Store API, which takes them in the smallest unit of the currency since 4.0.0.
 *
 * WC_NYP_Notes_Store_API_Prices tells the store owner when a client sends one.
 *
 * @since 4.0.0
 * @return false
 */
function wc_nyp_400_watch_store_api_prices() {
	WC_NYP_Notes_Store_API_Prices::watch();
	return false;
}
