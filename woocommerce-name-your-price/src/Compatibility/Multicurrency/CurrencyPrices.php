<?php
/**
 * Prices set for each currency
 *
 * For multicurrency plugins that let the store set a product's prices in each currency, instead of converting them.
 * Each currency can have its own suggested prices, minimum and maximum, saved as `_wc_nyp_suggested_prices_{CUR}`,
 * `_min_price_{CUR}` and `_maximum_price_{CUR}`. Anything left empty is converted from the store currency.
 *
 * @package  WooCommerce Name Your Price/Compatibility
 * @since    4.0.0
 * @version  4.0.0
 */

namespace Backcourt\NameYourPrice\Compatibility\Multicurrency;

use Backcourt\NameYourPrice\SuggestedPrices\Admin as SuggestedPricesAdmin;
use Backcourt\NameYourPrice\SuggestedPrices\Feature as SuggestedPrices;

defined( 'ABSPATH' ) || exit;

/**
 * CurrencyPrices trait.
 *
 * For classes extending AbstractMulticurrency.
 */
trait CurrencyPrices {

	/**
	 * The currencies, other than the store currency, that prices can be set in.
	 *
	 * @return string[] Currency codes.
	 */
	abstract protected function get_price_currencies();

	/**
	 * The store currency, which the product's own prices are in.
	 *
	 * @return string
	 */
	protected function get_store_currency() {
		return get_option( 'woocommerce_currency' );
	}

	/**
	 * Whether the prices set for each currency are used for the product, rather than converted.
	 *
	 * @param  \WC_Product $product The product.
	 * @return bool
	 */
	protected function has_currency_prices( $product ) {
		return true;
	}

	/**
	 * The product the prices for each currency are saved on, such as the original of a translation.
	 *
	 * @param  \WC_Product $product The product.
	 * @return \WC_Product
	 */
	protected function get_currency_prices_product( $product ) {
		return $product;
	}

	/**
	 * Print a control for whether the product uses prices set for each currency, if the plugin has one.
	 *
	 * @param \WC_Product $product The product.
	 */
	protected function currency_prices_toggle( $product ) {}

	/**
	 * Attach the hooks for setting prices in each currency.
	 */
	protected function add_currency_prices_hooks() {

		// Admin metabox fields.
		add_action( 'wc_nyp_options_pricing', array( $this, 'pricing_options' ), 100 );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save_product_meta' ) );

		// Suggested prices for each currency, which import, export and the REST API pass as custom meta.
		add_filter( 'woocommerce_product_export_meta_value', array( $this, 'export_currency_suggested_prices' ), 10, 2 );
		add_filter( 'woocommerce_product_import_pre_insert_product_object', array( $this, 'clean_currency_suggested_prices' ) );
		add_filter( 'woocommerce_rest_pre_insert_product_object', array( $this, 'clean_currency_suggested_prices' ) );
	}

	/**
	 * ---------------------------------------------------------------------------------
	 * Conversion callbacks.
	 * ---------------------------------------------------------------------------------
	 */

	/**
	 * Use the suggested, min, and max prices set for the active currency, or convert them.
	 *
	 * @param  mixed      $price      The price.
	 * @param  int        $product_id Product ID.
	 * @param  \WC_Product $product    The product.
	 * @return mixed
	 */
	public function convert_nyp_prices( $price, $product_id = 0, $product = null ) {

		if ( ! $product instanceof \WC_Product || ! $this->has_currency_prices( $product ) ) {
			return parent::convert_nyp_prices( $price, $product_id, $product );
		}

		// Get the possible meta value.
		$meta_key = str_replace( 'wc_nyp_raw', '', current_filter() );

		// Patch for actual minimum meta key.
		if ( '_minimum_price' === $meta_key ) {
			$meta_key = '_min_price';
		}

		$currency = $this->get_active_currency();

		// The suggested price is the default of the suggested prices shown in this currency.
		if ( '_suggested_price' === $meta_key ) {
			$currency_prices = $this->get_currency_suggested_prices( $product, $currency );

			if ( ! is_null( $currency_prices ) ) {
				return SuggestedPricesAdmin::get_default_price( $currency_prices );
			}

			$override = $this->get_legacy_suggested_price( $product, $currency );
			return '' !== $override ? $override : parent::convert_nyp_prices( $price, $product_id, $product );
		}

		$meta_value = $currency !== $this->get_store_currency() ? $this->get_currency_prices_product( $product )->get_meta( $meta_key . '_' . $currency, true ) : '';

		// If there's no meta value, automatically convert it.
		return $meta_value ? $meta_value : parent::convert_nyp_prices( $price, $product_id, $product );
	}

	/**
	 * Use the suggested prices set for the active currency, or convert the store currency's.
	 *
	 * @param array       $amounts Suggested prices, each with a 'price' and a 'default' flag.
	 * @param \WC_Product $product The product.
	 * @return array
	 */
	public function convert_suggested_prices( $amounts, $product = null ) {

		if ( ! is_array( $amounts ) || ! $product instanceof \WC_Product || ! $this->has_currency_prices( $product ) ) {
			return parent::convert_suggested_prices( $amounts, $product );
		}

		$currency        = $this->get_active_currency();
		$currency_prices = $this->get_currency_suggested_prices( $product, $currency );

		if ( ! is_null( $currency_prices ) ) {
			return $currency_prices;
		}

		$amounts  = parent::convert_suggested_prices( $amounts, $product );
		$override = $this->get_legacy_suggested_price( $product, $currency );

		// A suggested price set for the currency before 4.0 replaces the single suggested price.
		if ( '' !== $override && 1 === count( $amounts ) ) {
			$key                      = key( $amounts );
			$amounts[ $key ]['price'] = $override;
		}

		return $amounts;
	}

	/**
	 * Get the suggested prices set for a currency.
	 *
	 * @param  \WC_Product $product  The product.
	 * @param  string     $currency Currency code.
	 * @return array[]|null Suggested prices, each with a 'price' and a 'default' flag, or null to convert the store currency's.
	 */
	protected function get_currency_suggested_prices( $product, $currency ) {

		if ( $this->get_store_currency() === $currency ) {
			return null;
		}

		$prices = SuggestedPrices::normalize( $this->get_currency_prices_product( $product )->get_meta( '_wc_nyp_suggested_prices_' . $currency, true ) );

		if ( empty( $prices ) ) {
			return null;
		}

		if ( 1 === count( $prices ) ) {
			$prices[0]['default'] = true;
		}

		return $prices;
	}

	/**
	 * Get the single suggested price set for a currency before it could have its own suggested prices.
	 *
	 * Only used while the store currency has a single suggested price, which is what it replaced.
	 *
	 * @param  \WC_Product $product  The product.
	 * @param  string     $currency Currency code.
	 * @return string The price, or '' if there is none or the store currency has several suggested prices.
	 */
	protected function get_legacy_suggested_price( $product, $currency ) {

		$override = $this->get_currency_prices_product( $product )->get_meta( '_suggested_price_' . $currency, true );

		if ( ! is_numeric( $override ) || count( SuggestedPrices::get_instance()->get_suggested_prices( $product, 'edit' ) ) > 1 ) {
			return '';
		}

		return $override;
	}

	/**
	 * ---------------------------------------------------------------------------------
	 * Extra metabox settings.
	 * ---------------------------------------------------------------------------------
	 */

	/**
	 * Add suggested, minimum and maximum prices for each currency to the product metabox.
	 *
	 * @param  \WC_Product $product_object The product.
	 */
	public function pricing_options( $product_object ) {

		$currencies = array_diff( $this->get_price_currencies(), array( $this->get_store_currency() ) );

		if ( empty( $currencies ) ) {
			return;
		}

		$currency_names = get_woocommerce_currencies();
		?>
		<div class="wc-nyp-currency-prices clearfix hide_if_subscription">

			<h3><?php esc_html_e( 'Price in specific currencies', 'wc_name_your_price' ); ?></h3>

			<?php $this->currency_prices_toggle( $product_object ); ?>

			<div class="wc-nyp-currency-prices__currencies"<?php echo $this->has_currency_prices( $product_object ) ? '' : ' style="display: none;"'; ?>>
				<?php
				foreach ( $currencies as $currency ) {

					$suggested_prices = $this->get_currency_suggested_prices( $product_object, $currency );

					// Carry over a suggested price set for the currency before 4.0.
					if ( is_null( $suggested_prices ) ) {
						$legacy           = $this->get_legacy_suggested_price( $product_object, $currency );
						$suggested_prices = '' !== $legacy ? array(
							array(
								'price'   => $legacy,
								'default' => true,
							),
						) : array();
					}
					?>
					<div class="wc-nyp-currency-prices__currency">

						<h4>
							<?php
							echo esc_html( isset( $currency_names[ $currency ] ) ? sprintf( '%s (%s)', $currency_names[ $currency ], $currency ) : $currency );
							?>
						</h4>

						<?php
						SuggestedPricesAdmin::render_editor(
							$suggested_prices,
							array(
								'key'       => '_' . $currency,
								'name'      => "suggested_prices_currency[$currency]",
								'currency'  => $currency,
								'min_input' => 'input[name="_min_price_currency[' . $currency . ']"]',
								'max_input' => 'input[name="_maximum_price_currency[' . $currency . ']"]',
								'help'      => __( 'Suggested prices in this currency. Leave empty to convert the store currency\'s suggested prices automatically.', 'wc_name_your_price' ),
							)
						);

						// Minimum Price.
						woocommerce_wp_text_input(
							array(
								'id'          => "_min_price_currency[$currency]",
								'class'       => 'wc_input_price short',
								'placeholder' => esc_html__( 'Auto', 'wc_name_your_price' ),
								'label'       => esc_html__( 'Minimum Price', 'wc_name_your_price' ) . ' (' . $currency . ')',
								'desc_tip'    => 'true',
								'description' => esc_html__( 'Lowest acceptable price for product. Leave blank to not enforce a minimum. Must be less than or equal to the set suggested price.', 'wc_name_your_price' ),
								'data_type'   => 'price',
								'value'       => $this->get_currency_prices_product( $product_object )->get_meta( '_min_price_' . $currency, true ),
							)
						);

						// Maximum Price.
						woocommerce_wp_text_input(
							array(
								'id'          => "_maximum_price_currency[$currency]",
								'class'       => 'wc_input_price short',
								'placeholder' => esc_html__( 'Auto', 'wc_name_your_price' ),
								'label'       => esc_html__( 'Maximum Price', 'wc_name_your_price' ) . ' (' . $currency . ')',
								'desc_tip'    => 'true',
								'description' => esc_html__( 'Highest acceptable price for product. Leave blank to not enforce a maximum.', 'wc_name_your_price' ),
								'data_type'   => 'price',
								'value'       => $this->get_currency_prices_product( $product_object )->get_meta( '_maximum_price_' . $currency, true ),
							)
						);
						?>
					</div>
					<?php
				}
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Save the prices set for each currency.
	 *
	 * @param \WC_Product $product The product.
	 */
	public function save_product_meta( $product ) {

		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$minimum_prices = isset( $_POST['_min_price_currency'] ) ? wc_clean( wp_unslash( $_POST['_min_price_currency'] ) ) : array();
		$maximum_prices = isset( $_POST['_maximum_price_currency'] ) ? wc_clean( wp_unslash( $_POST['_maximum_price_currency'] ) ) : array();
		$posted_prices  = isset( $_POST['suggested_prices_currency'] ) && is_array( $_POST['suggested_prices_currency'] ) ? wp_unslash( $_POST['suggested_prices_currency'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON, sanitized by sanitize_prices().
		// phpcs:enable

		foreach ( (array) $minimum_prices as $currency => $amount ) {
			$product->update_meta_data( '_min_price_' . $currency, wc_format_decimal( $amount ) );
		}

		foreach ( (array) $maximum_prices as $currency => $amount ) {
			$product->update_meta_data( '_maximum_price_' . $currency, wc_format_decimal( $amount ) );
		}

		foreach ( $posted_prices as $currency => $json ) {

			$currency = strtoupper( sanitize_key( $currency ) );

			// Check the prices against the minimum and maximum the currency will actually enforce.
			$minimum = $this->get_admin_currency_limit( $product, '_min_price', $currency );
			$maximum = $this->get_admin_currency_limit( $product, '_maximum_price', $currency );
			$amounts = SuggestedPricesAdmin::sanitize_prices( json_decode( $json ), $minimum, $maximum );

			if ( ! empty( $amounts ) ) {
				$product->update_meta_data( '_wc_nyp_suggested_prices_' . $currency, $amounts );
			} else {
				$product->delete_meta_data( '_wc_nyp_suggested_prices_' . $currency );
			}

			// Replaced by the default of the currency's suggested prices.
			$product->delete_meta_data( '_suggested_price_' . $currency );
		}
	}

	/**
	 * Get the minimum or maximum price a currency enforces: its own, or the store currency's converted.
	 *
	 * @param  \WC_Product $product  The product.
	 * @param  string     $meta_key '_min_price' or '_maximum_price'.
	 * @param  string     $currency Currency code.
	 * @return string|float The limit, or '' for none.
	 */
	protected function get_admin_currency_limit( $product, $meta_key, $currency ) {

		$limit = $product->get_meta( $meta_key . '_' . $currency, true );

		if ( '' !== $limit && is_numeric( $limit ) ) {
			return $limit;
		}

		$limit = $product->get_meta( $meta_key, true );

		return '' !== $limit && is_numeric( $limit ) ? $this->convert_between( $limit, $this->get_store_currency(), $currency ) : '';
	}

	/**
	 * ---------------------------------------------------------------------------------
	 * Import, export and REST API.
	 * ---------------------------------------------------------------------------------
	 */

	/**
	 * Export a currency's suggested prices as JSON, as the exporter skips meta that isn't a string or number.
	 *
	 * @param  mixed         $value The meta value.
	 * @param  \WC_Meta_Data $meta  The meta.
	 * @return mixed
	 */
	public function export_currency_suggested_prices( $value, $meta ) {
		return is_array( $value ) && $this->is_currency_suggested_prices_key( $meta->key ) ? wp_json_encode( array_values( $value ) ) : $value;
	}

	/**
	 * Clean up the suggested prices for each currency set by an import, as JSON, or the REST API.
	 *
	 * @param  \WC_Product $product The product.
	 * @return \WC_Product
	 */
	public function clean_currency_suggested_prices( $product ) {

		if ( ! $product instanceof \WC_Product ) {
			return $product;
		}

		foreach ( $product->get_meta_data() as $meta ) {

			if ( ! $this->is_currency_suggested_prices_key( $meta->key ) ) {
				continue;
			}

			$value  = is_string( $meta->value ) ? json_decode( $meta->value, true ) : $meta->value;
			$prices = SuggestedPrices::normalize( $value );

			if ( 1 === count( $prices ) ) {
				$prices[0]['default'] = true;
			}

			if ( empty( $prices ) ) {
				$product->delete_meta_data( $meta->key );
			} else {
				$product->update_meta_data( $meta->key, $prices );
			}

			// Replaced by the default of the currency's suggested prices.
			$product->delete_meta_data( str_replace( '_wc_nyp_suggested_prices_', '_suggested_price_', $meta->key ) );
		}

		return $product;
	}

	/**
	 * Whether a meta key holds the suggested prices for a currency.
	 *
	 * @param  string $key Meta key.
	 * @return bool
	 */
	protected function is_currency_suggested_prices_key( $key ) {
		return (bool) preg_match( '/^_wc_nyp_suggested_prices_[A-Z]{3}$/', (string) $key );
	}
}
