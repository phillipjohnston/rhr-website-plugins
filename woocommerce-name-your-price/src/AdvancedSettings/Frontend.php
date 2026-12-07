<?php
/**
 * Advanced Settings frontend hooks.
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
 * Frontend class.
 */
class Frontend {
	use Singleton;

	/**
	 * Initialize frontend hooks.
	 */
	protected function setup() {
		add_filter( 'wc_nyp_price_input_label_text', array( $this, 'filter_label_text' ), 10, 2 );
		add_filter( 'wc_nyp_suggested_price_text', array( $this, 'filter_suggested_text' ), 10, 2 );
		add_filter( 'wc_nyp_minimum_price_text', array( $this, 'filter_minimum_text' ), 10, 2 );
		add_filter( 'wc_nyp_price_input_attributes', array( $this, 'filter_price_input_attributes' ), 10, 3 );
		add_filter( 'wc_nyp_single_add_to_cart_text', array( $this, 'filter_single_button_text' ), 10, 2 );
		add_filter( 'wc_nyp_add_to_cart_text', array( $this, 'filter_button_text' ), 10, 2 );
		add_filter( 'wc_nyp_edit_in_cart_text', array( $this, 'filter_edit_button_text' ), 10, 2 );
		add_filter( 'wc_nyp_disable_quantity_selector', array( $this, 'filter_disable_quantity' ), 10, 2 );
	}

	/**
	 * Override per-product label text.
	 *
	 * @param string      $text    Label text.
	 * @param \WC_Product $product Product object.
	 * @return string
	 */
	public function filter_label_text( $text, $product ) {
		$override = $this->get_text_override( $product, '_wc_nyp_label_text' );
		return $override ? $override : $text;
	}

	/**
	 * Get a per-product override. Overrides are saved on the parent product, so variations fall back to it.
	 * Every Display setting goes through here so the parent-level values reach the variations.
	 *
	 * @since 4.0.0
	 *
	 * @param mixed  $product  Product object.
	 * @param string $meta_key Meta key of the override.
	 * @return string
	 */
	private function get_text_override( $product, $meta_key ) {
		if ( ! $product instanceof \WC_Product ) {
			return '';
		}
		if ( $product->is_type( 'variation' ) ) {
			$product = wc_get_product( $product->get_parent_id() );
		}
		return $product instanceof \WC_Product ? stripslashes( (string) $product->get_meta( $meta_key, true ) ) : '';
	}

	/**
	 * Override per-product suggested price text.
	 *
	 * @param string      $text    Suggested price text, may contain %PRICE%.
	 * @param \WC_Product $product Product object.
	 * @return string
	 */
	public function filter_suggested_text( $text, $product ) {
		$override = $this->get_text_override( $product, '_wc_nyp_suggested_text' );
		return $override ? $override : $text;
	}

	/**
	 * Override per-product minimum price text.
	 *
	 * @param string      $text    Minimum price text, may contain %PRICE%.
	 * @param \WC_Product $product Product object.
	 * @return string
	 */
	public function filter_minimum_text( $text, $product ) {
		$override = $this->get_text_override( $product, '_wc_nyp_minimum_text' );
		return $override ? $override : $text;
	}

	/**
	 * Override per-product placeholder text in price input attributes.
	 *
	 * @since 4.0.0
	 *
	 * @param array       $attributes Price input attributes.
	 * @param \WC_Product $product    Product object.
	 * @param string      $suffix     Field suffix.
	 * @return array
	 */
	public function filter_price_input_attributes( $attributes, $product, $suffix ) {
		$override = $this->get_text_override( $product, '_wc_nyp_placeholder_text' );
		if ( $override ) {
			$attributes['placeholder'] = $override;
		}
		return $attributes;
	}

	/**
	 * Override per-product single button text.
	 *
	 * @since 4.0.0
	 *
	 * @param string      $text    Button text.
	 * @param \WC_Product $product Product object.
	 * @return string
	 */
	public function filter_single_button_text( $text, $product ) {
		$override = $this->get_text_override( $product, '_wc_nyp_button_text_single' );
		return $override ? $override : $text;
	}

	/**
	 * Override per-product button text (loop).
	 *
	 * @since 4.0.0
	 *
	 * @param string      $text    Button text.
	 * @param \WC_Product $product Product object.
	 * @return string
	 */
	public function filter_button_text( $text, $product ) {
		$override = $this->get_text_override( $product, '_wc_nyp_button_text' );
		return $override ? $override : $text;
	}

	/**
	 * Override per-product edit price link text.
	 *
	 * @since 4.0.0
	 *
	 * @param string  $text    Button text.
	 * @param array   $cart_item  The cart item data.
	 * @return string
	 */
	public function filter_edit_button_text( $text, $cart_item ) {
		$override = $this->get_text_override( $cart_item['data'] ?? null, '_wc_nyp_button_text_edit' );
		return $override ? $override : $text;
	}

	/**
	 * Hide the quantity input when the product overrides it.
	 * Goes through the same filter as the store-wide setting, which sets max to min so WooCommerce
	 * prints a hidden input. Works for the classic form and the Add to Cart with Options block.
	 *
	 * @since 4.0.0
	 *
	 * @param bool        $disable Whether to disable the quantity selector.
	 * @param \WC_Product $product Product object.
	 * @return bool
	 */
	public function filter_disable_quantity( $disable, $product ) {

		if ( $disable ) {
			return $disable;
		}

		return wc_string_to_bool( $this->get_text_override( $product, '_wc_nyp_hide_quantity' ) );
	}
}
