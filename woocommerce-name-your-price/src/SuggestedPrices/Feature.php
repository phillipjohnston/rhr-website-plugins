<?php
/**
 * Suggested Prices Feature
 *
 * @package WooCommerce Name Your Price/SuggestedPrices
 * @since   4.0.0
 * @version 4.0.0
 */

namespace Backcourt\NameYourPrice\SuggestedPrices;

use Backcourt\NameYourPrice\Traits\Singleton;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * SuggestedPrices feature class.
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

		add_action( 'plugins_loaded', array( $this, 'unload' ), 20 );
	}

	/**
	 * Unload mini-extensions.
	 *
	 * @since 4.0.0
	 */
	public function unload() {

		// Deactivate Suggested Amounts plugin.
		if ( class_exists( 'WC_NYP_Suggested_Amounts' ) ) {
			remove_action( 'plugins_loaded', array( 'WC_NYP_Suggested_Amounts', 'init' ), 99 );

			// The same inbox note as for migrated amounts asks the store owner to remove the plugin.
			add_action( 'admin_init', array( 'WC_NYP_Notes_Suggested_Prices_Migrated', 'add' ) );
		}
	}

	/**
	 * Normalize a list of suggested prices to the 4.0 format: `array( 'price' => string, 'default' => bool )`.
	 *
	 * Also accepts the legacy Suggested Amounts mini-extension format, which keyed the price as `amount` and stored
	 * `default` as 'yes'/'no'. Rows that are not arrays, or have no numeric price, are dropped.
	 *
	 * @since 4.0.0
	 *
	 * @param  mixed $rows Raw suggested prices.
	 * @return array[]
	 */
	public static function normalize( $rows ) {
		$normalized = array();

		if ( ! is_array( $rows ) ) {
			return $normalized;
		}

		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$price = isset( $row['price'] ) ? $row['price'] : ( isset( $row['amount'] ) ? $row['amount'] : null );

			if ( ! is_numeric( $price ) ) {
				continue;
			}

			// Compare as numbers so 10 and 10.00 count as the same price.
			if ( in_array( (float) $price, array_map( 'floatval', array_column( $normalized, 'price' ) ), true ) ) {
				continue;
			}

			$normalized[] = array(
				'price'   => (string) $price,
				'default' => ! empty( $row['default'] ) && \wc_string_to_bool( $row['default'] ),
			);
		}

		return $normalized;
	}

	/**
	 * Drop suggested prices outside a product's minimum and maximum.
	 *
	 * The admin and REST saves already refuse them, but imported or migrated prices could still be out of range, and
	 * choosing one would fail at add to cart. Compares against the product's own saved minimum and maximum, as the
	 * saves do. A single price left is the default.
	 *
	 * @since 4.0.0
	 *
	 * @param  array[] $prices  Normalized suggested prices.
	 * @param  mixed   $minimum Minimum price, or '' for none.
	 * @param  mixed   $maximum Maximum price, or '' for none.
	 * @return array[]
	 */
	public static function filter_range( $prices, $minimum = '', $maximum = '' ) {
		if ( ! is_array( $prices ) ) {
			return array();
		}

		$in_range = array();

		foreach ( $prices as $row ) {
			$price = (float) $row['price'];

			if ( is_numeric( $minimum ) && $price < (float) $minimum ) {
				continue;
			}

			if ( is_numeric( $maximum ) && $price > (float) $maximum ) {
				continue;
			}

			$in_range[] = $row;
		}

		if ( 1 === count( $in_range ) ) {
			$in_range[0]['default'] = true;
		}

		return $in_range;
	}

	/**
	 * Drop suggested prices outside the minimum and maximum saved on a product.
	 *
	 * @since 4.0.0
	 *
	 * @param  array[]         $prices  Normalized suggested prices.
	 * @param  \WC_Product|int $product Product object or ID.
	 * @return array[]
	 */
	public static function filter_product_range( $prices, $product ) {
		if ( $product instanceof \WC_Product ) {
			$minimum = $product->get_meta( '_min_price', true, 'edit' );
			$maximum = $product->get_meta( '_maximum_price', true, 'edit' );
		} else {
			$minimum = get_post_meta( (int) $product, '_min_price', true );
			$maximum = get_post_meta( (int) $product, '_maximum_price', true );
		}

		return self::filter_range( $prices, $minimum, $maximum );
	}

	/**
	 * Convert legacy Suggested Amounts mini-extension rows to 4.0 suggested prices.
	 *
	 * The mini-extension never saved a default. It preselected the second amount (or the only one), which could be
	 * changed with the `wc_nyp_suggested_amounts_default` filter, so that amount becomes the saved default and the
	 * same swatch stays selected. If it isn't one of the amounts, nothing is preselected. A default the rows already
	 * have is kept. Amounts outside the product's minimum and maximum are then dropped, so an out-of-range default
	 * leaves nothing preselected.
	 *
	 * @since 4.0.0
	 *
	 * @param  mixed           $old_amounts Legacy `_wc_nyp_suggested_amounts` meta.
	 * @param  \WC_Product|int $product     Product object or ID.
	 * @return array[]
	 */
	public static function normalize_legacy( $old_amounts, $product ) {
		$prices = self::normalize( $old_amounts );

		// Keep a default the rows already have.
		if ( empty( $prices ) || in_array( true, array_column( $prices, 'default' ), true ) ) {
			return self::filter_product_range( $prices, $product );
		}

		$default = count( $prices ) > 1 ? $prices[1]['price'] : $prices[0]['price'];

		if ( has_filter( 'wc_nyp_suggested_amounts_default' ) ) {
			$product = $product instanceof \WC_Product ? $product : wc_get_product( $product );

			/**
			 * Filter the preselected amount from the Suggested Amounts mini-extension.
			 *
			 * @deprecated 4.0.0 Set the default in the product's suggested prices, or filter `wc_nyp_suggested_prices`.
			 *
			 * @param string           $default The amount to preselect.
			 * @param \WC_Product|false $product The product.
			 */
			$default = apply_filters_deprecated(
				'wc_nyp_suggested_amounts_default',
				array( $default, $product ),
				'4.0.0',
				'wc_nyp_suggested_prices',
				__( 'Suggested prices now store their own default, which is migrated from this filter once during the upgrade.', 'wc_name_your_price' )
			);
		}

		$matched = false;
		foreach ( $prices as $key => $row ) {
			$prices[ $key ]['default'] = ! $matched && is_numeric( $default ) && (float) $row['price'] === (float) $default;
			$matched                   = $matched || $prices[ $key ]['default'];
		}

		return self::filter_product_range( $prices, $product );
	}

	/**
	 * Get suggested prices
	 *
	 * @param  \WC_Product $product
	 * @param  string      $context - 'view' or 'edit'. Whether to apply filters or not.
	 * @return array
	 */
	public function get_suggested_prices( $product, $context = 'view' ) {
		$amounts = array();

		if ( $product instanceof \WC_Product ) {
			$amounts = self::normalize( $product->get_meta( '_wc_nyp_suggested_prices', true ) );

			// Port legacy Suggested Amounts meta the upgrade routine hasn't reached yet. Only save when there is legacy meta to clean up.
			if ( empty( $amounts ) && ( $product->meta_exists( '_wc_nyp_use_suggested_amounts' ) || $product->meta_exists( '_wc_nyp_suggested_amounts' ) ) ) {
				$use_suggested = wc_string_to_bool( $product->get_meta( '_wc_nyp_use_suggested_amounts', true ) );
				if ( $use_suggested ) {
					$old_amounts = $product->get_meta( '_wc_nyp_suggested_amounts', true );
					if ( ! empty( $old_amounts ) && is_array( $old_amounts ) ) {
						$amounts = self::normalize_legacy( $old_amounts, $product );
						if ( ! empty( $amounts ) ) {
							$product->update_meta_data( '_wc_nyp_suggested_prices', $amounts );

							// Keep the single suggested price in step with the default, as saving the product would.
							$default_price = Admin::get_default_price( $amounts );
							if ( '' !== $default_price ) {
								$product->update_meta_data( '_suggested_price', $default_price );
							}

							// Ask the store owner to check the default that was picked for them.
							\WC_NYP_Notes_Suggested_Prices_Migrated::add();
						}
					}
				}
				$product->delete_meta_data( '_wc_nyp_suggested_amounts' );
				$product->delete_meta_data( '_wc_nyp_use_suggested_amounts' );
				$product->save_meta_data();
			}

			// Hide prices outside the minimum and maximum from shoppers, as choosing one would fail at add to cart. The
			// edit context keeps them, so the product editor shows them and its save explains why they're removed.
			$has_list = ! empty( $amounts );
			if ( 'view' === $context && $has_list ) {
				$amounts = self::filter_product_range( $amounts, $product );
			}

			// Fall back to the single suggested price only when there is no list. It mirrors the list's default.
			if ( ! $has_list ) {
				$suggested_price = $product->get_meta( '_suggested_price', true );
				if ( is_numeric( $suggested_price ) ) {
					$amounts = array(
						array(
							'price'   => $suggested_price,
							'default' => true,
						),
					);
				}
			} elseif ( is_array( $amounts ) ) {
				$has_only_one = 1 === count( $amounts );
				foreach ( $amounts as $key => $val ) {
					$amounts[ $key ]['default'] = ( $has_only_one || $val['default'] );
				}
			}
		}

		/**
		 * Filter or modify the suggested prices for Name Your Price.
		 *
		 * @since 4.0.0
		 *
		 * @param array $amounts {
		 *   Array of suggested prices.
		 *
		 *   @type float        price        The suggested price.
		 *   @type boolean      default      Whether this amount is the default.
		 * }
		 * @param \WC_Product $product The WooCommerce product object.
		 */
		return 'view' === $context ? apply_filters( 'wc_nyp_suggested_prices', $amounts, $product ) : $amounts;
	}

	/**
	 * Get the default suggested price for a product, if set.
	 *
	 * @since 4.0.0
	 *
	 * @param  \WC_Product $product Product object.
	 * @param  string      $context 'view' or 'edit'.
	 * @return float|string|null
	 */
	public function get_default_suggested_price( $product, $context = 'view' ) {
		$amounts = $this->get_suggested_prices( $product, $context );

		if ( ! empty( $amounts ) && is_array( $amounts ) ) {
			foreach ( $amounts as $amount_data ) {
				if ( ! empty( $amount_data['default'] ) ) {
					return $amount_data['price'];
				}
			}
		}

		return null;
	}
}
