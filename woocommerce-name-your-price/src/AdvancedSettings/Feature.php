<?php
/**
 * Advanced Settings feature coordinator. Allows users to customize NYP strings on a per-product basis.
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
 * AdvancedSettings feature class.
 */
class Feature {
	use Singleton;

	/**
	 * Hook in methods.
	 *
	 * @since 4.0.0
	 */
	protected function setup() {
		Admin::init();
		Frontend::init();
		ImportExport::init();
		RestApi::init();
	}

	/**
	 * Get the per-product advanced settings fields.
	 *
	 * Each key maps to:
	 * - meta key:       `_wc_nyp_{key}`
	 * - admin field id: `wc_nyp_{key}`
	 * - CSV column id:  `wc_nyp_{key}`
	 * - REST property:  `nyp_{key}`
	 *
	 * Each field supports:
	 * - type        (string)  'boolean' or 'string'.
	 * - label       (string)  Translated label.
	 * - label_en    (string)  Untranslated label, used for CSV auto-mapping.
	 * - description (string)  Optional. Admin help tip.
	 * - option      (string)  Optional. Global setting this field overrides. For strings, its value is used as the admin placeholder.
	 *                         For booleans, the per-product field is hidden (and left untouched on save) when the global setting is 'yes'.
	 * - default     (string)  Optional. Admin placeholder used when the global setting is empty.
	 *
	 * @since 4.0.0
	 *
	 * @return array[] Keyed by field key.
	 */
	public static function get_fields() {
		$fields = array(
			'hide_quantity'      => array(
				'type'     => 'boolean',
				'label'    => __( 'Hide quantity input', 'wc_name_your_price' ),
				'label_en' => 'Hide quantity input',
				'option'   => 'woocommerce_nyp_hide_quantity',
			),
			'suggested_text'     => array(
				'type'        => 'string',
				'label'       => __( 'Suggested price text', 'wc_name_your_price' ),
				'label_en'    => 'Suggested price text',
				'description' => __( 'This is the text to display before the suggested price. You can use the placeholder %PRICE% to display the suggested price.', 'wc_name_your_price' ),
				'option'      => 'woocommerce_nyp_suggested_text',
				'default'     => _x( 'Suggested price: %PRICE%', 'Name your price default suggested text', 'wc_name_your_price' ),
			),
			'minimum_text'       => array(
				'type'        => 'string',
				'label'       => __( 'Minimum price text', 'wc_name_your_price' ),
				'label_en'    => 'Minimum price text',
				'description' => __( 'This is the text to display before the minimum accepted price. You can use the placeholder %PRICE% to display the suggested price.', 'wc_name_your_price' ),
				'option'      => 'woocommerce_nyp_minimum_text',
				'default'     => _x( 'Minimum price: %PRICE%', 'Name your price default minimum text', 'wc_name_your_price' ),
			),
			'label_text'         => array(
				'type'        => 'string',
				'label'       => __( 'Call to action label', 'wc_name_your_price' ),
				'label_en'    => 'Call to action label',
				'description' => __( 'This is the text that appears above the Name Your Price input field.', 'wc_name_your_price' ),
				'option'      => 'woocommerce_nyp_label_text',
				'default'     => __( 'Name your price', 'wc_name_your_price' ),
			),
			'placeholder_text'   => array(
				'type'        => 'string',
				'label'       => __( 'Input placeholder', 'wc_name_your_price' ),
				'label_en'    => 'Input placeholder',
				'description' => __( 'This is the text that appears in the input field.', 'wc_name_your_price' ),
				'option'      => 'woocommerce_nyp_placeholder_text',
				'default'     => '',
			),
			'button_text'        => array(
				'type'        => 'string',
				'label'       => __( 'Shop button text', 'wc_name_your_price' ),
				'label_en'    => 'Shop button text',
				'description' => __( 'This is the text that appears on the Add to Cart buttons on the Shop Pages.', 'wc_name_your_price' ),
				'option'      => 'woocommerce_nyp_button_text',
				'default'     => __( 'Choose price', 'wc_name_your_price' ),
			),
			'button_text_single' => array(
				'type'        => 'string',
				'label'       => __( 'Single product button text', 'wc_name_your_price' ),
				'label_en'    => 'Single product button text',
				'description' => __( 'This is the text that appears on the Add to Cart buttons on the Single Product Pages.', 'wc_name_your_price' ),
				'option'      => 'woocommerce_nyp_button_text_single',
				'default'     => __( 'Add to cart', 'woocommerce' ), // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- Reuse core WooCommerce string.
			),
			'button_text_edit'   => array(
				'type'        => 'string',
				'label'       => __( 'Cart edit link text', 'wc_name_your_price' ),
				'label_en'    => 'Cart edit link text',
				'description' => __( 'This is the text that appears on the link/button to edit the price from the cart page.', 'wc_name_your_price' ),
				'option'      => 'woocommerce_nyp_button_text_edit',
				'default'     => _x( 'Edit amount', 'edit in cart link text', 'wc_name_your_price' ),
			),
		);

		/**
		 * Filter the advanced settings fields.
		 *
		 * @since 4.0.0
		 * @param array $fields Advanced settings fields.
		 */
		return apply_filters( 'wc_nyp_advanced_settings_fields', $fields );
	}

	/**
	 * Read a field value from product meta.
	 *
	 * @since 4.0.0
	 *
	 * @param \WC_Product $product Product object.
	 * @param string      $key     Field key.
	 * @param string      $type    Field type.
	 * @return bool|string
	 */
	public static function get_field_value( $product, $key, $type ) {
		$value = $product->get_meta( '_wc_nyp_' . $key, true, 'edit' );
		return 'boolean' === $type ? wc_string_to_bool( $value ) : (string) $value;
	}

	/**
	 * Write a field value to product meta. Empty/false values delete the meta so global defaults apply.
	 *
	 * @since 4.0.0
	 *
	 * @param \WC_Product $product Product object.
	 * @param string      $key     Field key.
	 * @param string      $type    Field type.
	 * @param mixed       $value   Raw value.
	 */
	public static function set_field_value( $product, $key, $type, $value ) {
		$meta_key = '_wc_nyp_' . $key;

		if ( 'boolean' === $type ) {
			if ( wc_string_to_bool( $value ) ) {
				$product->update_meta_data( $meta_key, 'yes' );
			} else {
				$product->delete_meta_data( $meta_key );
			}
			return;
		}

		$value = is_scalar( $value ) ? trim( wc_clean( (string) $value ) ) : '';

		if ( '' !== $value ) {
			$product->update_meta_data( $meta_key, $value );
		} else {
			$product->delete_meta_data( $meta_key );
		}
	}
}
