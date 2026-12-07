<?php
/**
 * Suggested Prices import/export hooks.
 *
 * @package WooCommerce Name Your Price/Features
 * @since   4.0.0
 * @version 4.0.0
 */

namespace Backcourt\NameYourPrice\SuggestedPrices;

use Backcourt\NameYourPrice\Traits\Singleton;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ImportExport class.
 */
class ImportExport {
	use Singleton;

	/**
	 * Initialize import/export hooks.
	 */
	protected function setup() {
		add_filter( 'woocommerce_product_export_column_names', array( $this, 'export_add_columns' ), 10 );
		add_filter( 'woocommerce_product_export_product_default_columns', array( $this, 'export_add_columns' ), 10 );
		add_filter( 'woocommerce_product_export_product_column_wc_nyp_suggested_prices', array( $this, 'export_suggested_prices' ), 10, 2 );

		add_filter( 'woocommerce_csv_product_import_mapping_options', array( $this, 'import_map_columns' ), 10 );
		add_filter( 'woocommerce_csv_product_import_mapping_default_columns', array( $this, 'import_map_columns' ), 10 );
		add_filter( 'woocommerce_product_import_pre_insert_product_object', array( $this, 'import_set_meta' ), 10, 2 );
	}

	/**
	 * Add suggested prices columns to export.
	 *
	 * @param  array $columns Column array.
	 * @return array
	 */
	public function export_add_columns( $columns ) {
		$columns['wc_nyp_suggested_prices'] = __( 'Suggested prices', 'wc_name_your_price' );
		return $columns;
	}

	/**
	 * Export suggested prices column content.
	 *
	 * @param  mixed       $value Column value.
	 * @param  \WC_Product $product Product object.
	 * @return mixed
	 */
	public function export_suggested_prices( $value, $product ) {
		return wp_json_encode( $product->get_meta( '_wc_nyp_suggested_prices', true, 'edit' ) );
	}

	/**
	 * Map suggested prices columns for import.
	 *
	 * @param  array $columns Column array.
	 * @return array
	 */
	public function import_map_columns( $columns ) {
		if ( ! isset( $columns['name-your-price'] ) ) {
			$columns['name-your-price'] = array(
				'name'    => __( 'Name Your Price', 'wc_name_your_price' ),
				'options' => array(),
			);
		}

		$columns['name-your-price']['options']['wc_nyp_suggested_prices'] = __( 'Suggested prices', 'wc_name_your_price' );
		$columns[ __( 'Suggested prices', 'wc_name_your_price' ) ]        = 'wc_nyp_suggested_prices';

		return $columns;
	}

	/**
	 * Set suggested prices meta during import.
	 *
	 * @param  \WC_Product $product Product object.
	 * @param  array       $data Import data.
	 * @return \WC_Product
	 */
	public function import_set_meta( $product, $data ) {
		if ( ! $product instanceof \WC_Product ) {
			return $product;
		}

		if ( ! $product->is_type( \WC_Name_Your_Price_Helpers::get_simple_supported_types() ) ) {
			return $product;
		}

		$import_raw = ! empty( $data['wc_nyp_suggested_prices'] ) ? $data['wc_nyp_suggested_prices'] : '';

		if ( ! empty( $import_raw ) ) {
			// Accepts the legacy `amount` key too, so CSVs exported from the Suggested Prices mini-extension still import.
			$amounts = Feature::normalize( json_decode( $import_raw, true ) );

			// Drop prices outside the minimum and maximum, as the product editor does. Prefer the imported ones.
			$minimum = ! empty( $data['wc_nyp_minimum_price'] ) ? wc_format_decimal( $data['wc_nyp_minimum_price'] ) : $product->get_meta( '_min_price', true, 'edit' );
			$maximum = ! empty( $data['wc_nyp_maximum_price'] ) ? wc_format_decimal( $data['wc_nyp_maximum_price'] ) : $product->get_meta( '_maximum_price', true, 'edit' );
			$amounts = Feature::filter_range( $amounts, $minimum, $maximum );
			if ( ! empty( $amounts ) ) {
				$suggested_price = false;
				foreach ( $amounts as $key => $price_data ) {
					if ( 1 === count( $amounts ) ) {
						$amounts[ $key ]['default'] = true;
					}
					if ( $amounts[ $key ]['default'] ) {
						$suggested_price = $price_data['price'];
					}
				}

				$product->add_meta_data( '_wc_nyp_suggested_prices', $amounts, true );

				if ( ! empty( $suggested_price ) ) {
					$product->add_meta_data( '_suggested_price', $suggested_price, true );
				}
			}
		}

		return $product;
	}
}
