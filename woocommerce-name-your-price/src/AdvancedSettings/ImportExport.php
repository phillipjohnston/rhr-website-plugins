<?php
/**
 * Advanced Settings import/export hooks.
 *
 * @package WooCommerce Name Your Price/Features
 * @since   4.0.0
 * @version 4.0.0
 */

namespace Backcourt\NameYourPrice\AdvancedSettings;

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
		// Export.
		add_filter( 'woocommerce_product_export_column_names', array( $this, 'export_add_columns' ), 10 );
		add_filter( 'woocommerce_product_export_product_default_columns', array( $this, 'export_add_columns' ), 10 );

		// Delay dynamic column hook registration until admin_init to avoid early i18n loading.
		add_action( 'admin_init', array( $this, 'register_export_column_hooks' ) );

		// Import.
		add_filter( 'woocommerce_csv_product_import_mapping_options', array( $this, 'import_map_columns' ), 20 );
		add_filter( 'woocommerce_csv_product_import_mapping_default_columns', array( $this, 'import_default_columns' ), 20 );
		add_filter( 'woocommerce_product_import_pre_insert_product_object', array( $this, 'import_set_meta' ), 10, 2 );
	}

	/**
	 * Register per-field export column callbacks.
	 *
	 * @return void
	 */
	public function register_export_column_hooks() {
		foreach ( array_keys( Feature::get_fields() ) as $key ) {
			add_filter( 'woocommerce_product_export_product_column_wc_nyp_' . $key, array( $this, 'export_column' ), 10, 3 );
		}
	}

	/**
	 * Add advanced settings columns to export.
	 *
	 * @param  array $columns Column array.
	 * @return array
	 */
	public function export_add_columns( $columns ) {
		foreach ( Feature::get_fields() as $key => $field ) {
			$columns[ 'wc_nyp_' . $key ] = $field['label'];
		}
		return $columns;
	}

	/**
	 * Export advanced settings column content.
	 *
	 * @param  mixed       $value      Column value.
	 * @param  \WC_Product $product    Product object.
	 * @param  string      $column_id  Column ID, ie: wc_nyp_label_text.
	 * @return mixed
	 */
	public function export_column( $value, $product, $column_id = '' ) {
		if ( ! $product instanceof \WC_Product || ! $product->is_type( \WC_Name_Your_Price_Helpers::get_simple_supported_types() ) ) {
			return '';
		}

		$key    = substr( $column_id, strlen( 'wc_nyp_' ) );
		$fields = Feature::get_fields();

		if ( ! isset( $fields[ $key ] ) ) {
			return $value;
		}

		$field_value = Feature::get_field_value( $product, $key, $fields[ $key ]['type'] );

		if ( 'boolean' === $fields[ $key ]['type'] ) {
			return $field_value ? 1 : 0;
		}

		return $field_value;
	}

	/**
	 * Add advanced settings columns to the import mapping dropdown.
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

		foreach ( Feature::get_fields() as $key => $field ) {
			$columns['name-your-price']['options'][ 'wc_nyp_' . $key ] = $field['label'];
		}

		return $columns;
	}

	/**
	 * Add automatic mapping support for advanced settings columns.
	 *
	 * @param  array $columns Column array.
	 * @return array
	 */
	public function import_default_columns( $columns ) {
		foreach ( Feature::get_fields() as $key => $field ) {
			$columns[ $field['label'] ]    = 'wc_nyp_' . $key;
			$columns[ $field['label_en'] ] = 'wc_nyp_' . $key; // Always add English mappings.
		}

		return $columns;
	}

	/**
	 * Set advanced settings meta during import.
	 *
	 * Only columns present in the import are touched. An empty value removes the per-product override.
	 *
	 * @param  \WC_Product $product Product object.
	 * @param  array       $data Import data.
	 * @return \WC_Product
	 */
	public function import_set_meta( $product, $data ) {
		if ( ! $product instanceof \WC_Product || ! $product->is_type( \WC_Name_Your_Price_Helpers::get_simple_supported_types() ) ) {
			return $product;
		}

		foreach ( Feature::get_fields() as $key => $field ) {
			if ( ! array_key_exists( 'wc_nyp_' . $key, $data ) ) {
				continue;
			}

			Feature::set_field_value( $product, $key, $field['type'], $data[ 'wc_nyp_' . $key ] );
		}

		return $product;
	}
}
