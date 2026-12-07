<?php
/**
 * Suggested Prices REST API hooks.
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
 * RestApi class.
 */
class RestApi {
	use Singleton;

	/**
	 * Initialize REST API hooks.
	 */
	protected function setup() {
		add_filter( 'woocommerce_rest_product_schema', array( $this, 'rest_filter_product_schema' ), 10 );
		add_filter( 'woocommerce_rest_prepare_product_object', array( $this, 'rest_prepare_product_response' ), 10, 3 );
		add_filter( 'woocommerce_rest_pre_insert_product_object', array( $this, 'rest_prepare_insert_product' ), 10, 2 );
	}

	/**
	 * Add suggested prices fields to REST product schema.
	 *
	 * @param  array $schema REST schema.
	 * @return array
	 */
	public function rest_filter_product_schema( $schema ) {
		$schema['nyp_suggested_prices'] = array(
			'description' => esc_html__( 'Suggested Prices', 'wc_name_your_price' ),
			'type'        => 'array',
			'context'     => array( 'view', 'edit' ),
			'items'       => array(
				'type'       => 'object',
				'properties' => array(
					'price'   => array(
						'description' => esc_html__( 'Price', 'wc_name_your_price' ),
						'type'        => 'string',
						'context'     => array( 'view', 'edit' ),
					),
					'default' => array(
						'description' => esc_html__( 'Default', 'wc_name_your_price' ),
						'type'        => 'boolean',
						'context'     => array( 'view', 'edit' ),
					),
				),
			),
		);

		return $schema;
	}

	/**
	 * Prepare suggested prices data for REST response.
	 *
	 * @param  \WP_REST_Response $response REST response.
	 * @param  \WC_Product       $product Product object.
	 * @param  \WP_REST_Request  $request Request object.
	 * @return \WP_REST_Response
	 */
	public function rest_prepare_product_response( $response, $product, $request ) {
		$data = $response->get_data();

		if ( \WC_Name_Your_Price_Helpers::is_nyp( $product ) ) {
			$data['nyp_suggested_prices'] = Feature::get_instance()->get_suggested_prices( $product );
		} else {
			$data['nyp_suggested_prices'] = array();
		}

		$response->set_data( $data );
		return $response;
	}

	/**
	 * Handle suggested prices update via REST API.
	 *
	 * @param  \WC_Product      $product Product object.
	 * @param  \WP_REST_Request $request Request object.
	 * @return \WC_Product
	 * @throws \WC_REST_Exception When an invalid price is provided.
	 */
	public function rest_prepare_insert_product( $product, $request ) {
		if ( ! isset( $request['nyp_suggested_prices'] ) ) {
			return $product;
		}

		$clean_amounts   = array();
		$suggested_price = false;

		if ( is_array( $request['nyp_suggested_prices'] ) ) {
			$valid_amounts = array();
			$seen_amounts  = array();
			foreach ( $request['nyp_suggested_prices'] as $row ) {
				if ( empty( $row ) || ! is_array( $row ) || ! isset( $row['price'] ) ) {
					continue;
				}

				$amount = wc_format_decimal( wc_clean( wp_unslash( $row['price'] ) ) );

				// Suggested prices must be positive numbers.
				if ( ! is_numeric( $amount ) || $amount <= 0 ) {
					continue;
				}

				// Compare as numbers so 10 and 10.00 count as the same price.
				if ( in_array( (float) $amount, $seen_amounts, true ) ) {
					continue;
				}

				$seen_amounts[]  = (float) $amount;
				$valid_amounts[] = $row;
			}

			$total_amounts = count( $valid_amounts );

			foreach ( $valid_amounts as $row ) {
				$amount     = wc_format_decimal( wc_clean( wp_unslash( $row['price'] ) ) );
				$is_default = ( 1 === $total_amounts ) ? true : ( isset( $row['default'] ) && wc_string_to_bool( wc_clean( wp_unslash( $row['default'] ) ) ) );

				$maximum = $product->get_meta( '_maximum_price', true );
				$minimum = $product->get_meta( '_min_price', true );

				if ( '' !== $maximum && $amount > $maximum ) {
					$error_notice = __( 'Your suggested prices cannot be higher than the current maximum price. Please review your prices.', 'wc_name_your_price' );
					throw new \WC_REST_Exception( 'woocommerce_rest_invalid_suggested_price', esc_html( $error_notice ), 400 );
				}

				if ( '' !== $minimum && $amount < $minimum ) {
					$error_notice = __( 'Your suggested prices cannot be lower than the current minimum price. Please review your prices.', 'wc_name_your_price' );
					throw new \WC_REST_Exception( 'woocommerce_rest_invalid_suggested_price', esc_html( $error_notice ), 400 );
				}

				// Only the default row sets the single suggested price.
				if ( $is_default ) {
					$suggested_price = $amount;
				}

				$clean_amounts[] = array(
					'price'   => $amount,
					'default' => $is_default,
				);
			}
		}

		if ( ! empty( $clean_amounts ) ) {
			$product->update_meta_data( '_wc_nyp_suggested_prices', $clean_amounts );
		} else {
			$product->delete_meta_data( '_wc_nyp_suggested_prices' );
		}
		$product->delete_meta_data( '_wc_nyp_suggested_amounts' );

		if ( ! empty( $suggested_price ) ) {
			$product->update_meta_data( '_suggested_price', $suggested_price );
		} else {
			$product->delete_meta_data( '_suggested_price' );
		}

		return $product;
	}
}
