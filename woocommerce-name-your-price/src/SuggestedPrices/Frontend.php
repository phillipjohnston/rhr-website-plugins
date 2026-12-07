<?php
/**
 * Suggested Prices frontend hooks.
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
 * Frontend class.
 */
class Frontend {
	use Singleton;

	/**
	 * Initialize frontend hooks.
	 *
	 * @since 4.0.0
	 */
	protected function setup() {
		add_action( 'wc_nyp_before', array( $this, 'display_prices_before' ), 5, 2 );
		add_action( 'wc_nyp_after', array( $this, 'display_prices_after' ), 5, 2 );
		add_filter( 'wc_nyp_get_posted_price', array( $this, 'posted_price' ), 10, 3 );
		add_filter( 'wc_nyp_suggested_price_html', array( $this, 'hide_suggested_price_html' ), 10, 2 );
		add_filter( 'wc_nyp_data_attributes', array( $this, 'nyp_data_attributes' ), 10, 3 );
	}

	/**
	 * Get the suggested prices layout setting ('after' or 'before').
	 *
	 * @since 4.0.0
	 *
	 * @param \WC_Product $product Product object.
	 * @return string 'before' to show amounts before price input, 'after' to show after.
	 */
	public function get_layout( $product ) {
		return apply_filters( 'wc_nyp_suggested_prices_layout', 'before', $product );
	}

	/**
	 * Render suggested prices before the price input (if layout is before).
	 *
	 * @since 4.0.0
	 *
	 * @param \WC_Product $product Product object.
	 * @param string      $suffix Suffix for composite/bundle inputs.
	 */
	public function display_prices_before( $product, $suffix ) {
		if ( 'before' === $this->get_layout( $product ) ) {
			$this->display_prices( $product, $suffix );
		}
	}

	/**
	 * Render suggested prices after the price input (if layout is after).
	 *
	 * @since 4.0.0
	 *
	 * @param \WC_Product $product Product object.
	 * @param string      $suffix Suffix for composite/bundle inputs.
	 */
	public function display_prices_after( $product, $suffix ) {
		if ( 'after' === $this->get_layout( $product ) ) {
			$this->display_prices( $product, $suffix );
		}
	}

	/**
	 * Display the amounts on the front end.
	 *
	 * @since 4.0.0
	 *
	 * @param \WC_Product $product Product object.
	 * @param string      $suffix Suffix for composite/bundle inputs.
	 */
	public function display_prices( $product, $suffix ) {
		$suggested_prices = Feature::get_instance()->get_suggested_prices( $product );

		if ( count( $suggested_prices ) < 2 ) {
			return;
		}

		if ( empty( $suggested_prices ) || ! is_array( $suggested_prices ) ) {
			return;
		}

		$count = count( $suggested_prices ) + 1;

		switch ( true ) {
			case ( 2 >= $count ):
				$columns = 2;
				break;
			case ( 3 === $count ):
				$columns = 3;
				break;
			case ( 4 === $count ):
				$columns = 4;
				break;
			case ( 6 >= $count ):
				$columns = 3;
				break;
			case ( 8 >= $count ):
				$columns = 4;
				break;
			default:
				$columns = 4;
				break;
		}

		$layout = $this->get_layout( $product );

		// The price input, and the terms under it, start hidden in the "before" layout, so repeat the terms under the buttons.
		$terms_html = 'before' === $layout ? \WC_Name_Your_Price_Helpers::get_suggested_prices_terms_html( $product ) : '';

		wc_get_template(
			'single-product/suggested-prices.php',
			array(
				'suggested_prices' => $suggested_prices,
				'suffix'           => $suffix,
				'nyp_product'      => $product,
				'columns'          => $columns,
				'layout'           => $layout,
				'terms_html'       => $terms_html,
			),
			false,
			WC_Name_Your_Price()->plugin_path() . '/src/SuggestedPrices/templates/'
		);
	}

	/**
	 * Change the posted price for graceful degradation.
	 *
	 * @since 4.0.0
	 *
	 * @param mixed  $posted_price Posted price.
	 * @param mixed  $product Product object.
	 * @param string $suffix Suffix for composite/bundle inputs.
	 * @return string
	 */
	public function posted_price( $posted_price, $product, $suffix ) {
		$nyp_request_key = 'nyp_suggested_price' . $suffix;

		if ( isset( $_REQUEST[ $nyp_request_key ] ) ) {
			$selected     = sanitize_text_field( wp_unslash( $_REQUEST[ $nyp_request_key ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$posted_price = 'custom' !== $selected ? $selected : $posted_price;
		}

		return $posted_price;
	}

	/**
	 * Hide the legacy main suggested price HTML if suggested prices swatches are active.
	 *
	 * @since 4.0.0
	 *
	 * @param  string      $html Suggested price HTML.
	 * @param  \WC_Product $product Product object.
	 * @return string
	 */
	public function hide_suggested_price_html( $html, $product ) {
		$suggested_prices = Feature::get_instance()->get_suggested_prices( $product );
		if ( ! empty( $suggested_prices ) && count( $suggested_prices ) >= 2 && ( is_product() || doing_action( 'woocommerce_before_add_to_cart_form' ) || doing_action( 'woocommerce_single_product_summary' ) ) ) {
				return '';
		}
		return $html;
	}

	/**
	 * Add custom attributes to the NYP div for suggested prices.
	 *
	 * @since 4.0.0
	 *
	 * @param  array       $attributes The data attributes on the NYP div.
	 * @param  \WC_Product $product    Product object.
	 * @param  string      $suffix     Price input suffix.
	 * @return array
	 */
	public function nyp_data_attributes( $attributes, $product, $suffix = '' ) {
		$suggested_prices = Feature::get_instance()->get_suggested_prices( $product );
		$layout           = $this->get_layout( $product );

		if ( ! empty( $suggested_prices ) && count( $suggested_prices ) >= 2 ) {
			$attributes['has_suggested_prices']    = 'yes';
			$attributes['suggested_prices_layout'] = $layout;

			$initial_amount = \WC_Name_Your_Price_Helpers::get_price_value_attr( $product, $suffix );
			$default_amount = Feature::get_instance()->get_default_suggested_price( $product );
			$has_initial    = '' !== $initial_amount && null !== $initial_amount;

			$any_checked = false;
			foreach ( $suggested_prices as $sa ) {
				$is_match = $has_initial
					? (float) $sa['price'] === (float) $initial_amount
					: ! is_null( $default_amount ) && (float) $sa['price'] === (float) $default_amount;

				if ( $is_match ) {
					$any_checked = true;
					break;
				}
			}

			$custom_checked = false;
			if ( ! $any_checked ) {
				if ( 'after' === $layout ) {
					$custom_checked = true;
				} else {
					$custom_checked = $has_initial;
				}
			}

			$attributes['custom_checked'] = \wc_bool_to_string( $custom_checked );
		}

		return $attributes;
	}
}
