<?php
/**
 * Advanced Settings REST API hooks.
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
 * RestApi class.
 */
class RestApi {
	use Singleton;

	/**
	 * Initialize REST API hooks.
	 */
	protected function setup() {
		add_filter( 'woocommerce_rest_product_schema', array( $this, 'rest_filter_product_schema' ), 10 );
		add_filter( 'woocommerce_rest_prepare_product_object', array( $this, 'rest_prepare_product_response' ), 10, 2 );
		add_filter( 'woocommerce_rest_pre_insert_product_object', array( $this, 'rest_prepare_insert_product' ), 10, 2 );
	}

	/**
	 * Add advanced settings fields to REST product schema.
	 *
	 * @param  array $schema REST schema.
	 * @return array
	 */
	public function rest_filter_product_schema( $schema ) {
		foreach ( Feature::get_fields() as $key => $field ) {
			$property = array(
				'description' => $field['label'],
				'type'        => 'boolean' === $field['type'] ? 'boolean' : 'string',
				'context'     => array( 'view', 'edit' ),
			);

			if ( 'string' === $field['type'] ) {
				$property['arg_options'] = array(
					'sanitize_callback' => 'wc_clean',
				);
			}

			$schema[ 'nyp_' . $key ] = $property;
		}

		return $schema;
	}

	/**
	 * Add advanced settings data to REST response.
	 *
	 * @param  \WP_REST_Response $response REST response.
	 * @param  \WC_Product       $product Product object.
	 * @return \WP_REST_Response
	 */
	public function rest_prepare_product_response( $response, $product ) {
		$data      = $response->get_data();
		$supported = $product->is_type( \WC_Name_Your_Price_Helpers::get_simple_supported_types() );

		foreach ( Feature::get_fields() as $key => $field ) {
			if ( $supported ) {
				$data[ 'nyp_' . $key ] = Feature::get_field_value( $product, $key, $field['type'] );
			} else {
				$data[ 'nyp_' . $key ] = 'boolean' === $field['type'] ? false : '';
			}
		}

		$response->set_data( $data );
		return $response;
	}

	/**
	 * Handle advanced settings update via REST API.
	 *
	 * Only properties present in the request are touched. An empty string (or false) removes the per-product override.
	 *
	 * @param  \WC_Product      $product Product object.
	 * @param  \WP_REST_Request $request Request object.
	 * @return \WC_Product
	 */
	public function rest_prepare_insert_product( $product, $request ) {
		if ( ! $product instanceof \WC_Product || ! $product->is_type( \WC_Name_Your_Price_Helpers::get_simple_supported_types() ) ) {
			return $product;
		}

		foreach ( Feature::get_fields() as $key => $field ) {
			if ( ! isset( $request[ 'nyp_' . $key ] ) ) {
				continue;
			}

			Feature::set_field_value( $product, $key, $field['type'], $request[ 'nyp_' . $key ] );
		}

		return $product;
	}
}
