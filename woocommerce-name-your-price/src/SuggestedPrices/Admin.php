<?php
/**
 * Suggested Prices admin hooks.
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
 * Admin class.
 */
class Admin {
	use Singleton;

	/**
	 * Initialize admin hooks.
	 */
	protected function setup() {

		add_filter( 'woocommerce_nyp_metabox_strings', array( $this, 'add_metabox_strings' ) );

		add_action(
			'wc_nyp_options_pricing',
			function () {
				remove_action( 'wc_nyp_options_pricing', array( 'WC_NYP_Meta_Box_Product_Data', 'add_suggested_price_inputs' ), 20, 2 );
			},
			10
		);

		add_action( 'wc_nyp_options_pricing', array( $this, 'admin_suggested_prices_ui' ), 20 );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save_product_meta' ), 20 );
	}

	/**
	 * Add Suggested Prices strings to metabox script.
	 *
	 * @param  array  $strings Existing strings.
	 * @return array
	 */
	public function add_metabox_strings( $strings ) {
		$screen    = get_current_screen();
		$screen_id = $screen ? $screen->id : '';

		if ( 'product' !== $screen_id ) {
			return $strings;
		}

		$params = array(
			'save_prices_nonce'            => wp_create_nonce( 'save-suggested-prices' ),
			'i18n_no_prices_added'         => esc_js( __( 'No price added', 'wc_name_your_price' ) ),
			'i18n_remove_price'            => esc_js( __( 'Are you sure you want to remove this price?', 'wc_name_your_price' ) ),
			'i18n_maximum_error'           => esc_js( __( 'A suggested price cannot be more than the current maximum price. Please suggest a lower amount or increase your maximum price.', 'wc_name_your_price' ) ),
			'i18n_minimum_error'           => esc_js( __( 'A suggested price cannot be less than the current minimum price. Please suggest a higher amount or decrease your minimum price.', 'wc_name_your_price' ) ),
			'i18n_duplicate_error'         => esc_js( __( 'This price has already been added.', 'wc_name_your_price' ) ),
			'i18n_invalid_price_error'     => esc_js( __( 'Please enter a suggested price greater than zero.', 'wc_name_your_price' ) ),
			'currency_format_num_decimals' => esc_attr( wc_get_price_decimals() ),
			'currency_format_symbol'       => get_woocommerce_currency_symbol(),
			'currency_format_decimal_sep'  => esc_attr( wc_get_price_decimal_separator() ),
			'currency_format_thousand_sep' => esc_attr( wc_get_price_thousand_separator() ),
			'currency_format'              => esc_attr( str_replace( array( '%1$s', '%2$s' ), array( '%s', '%v' ), get_woocommerce_price_format() ) ),
			/**
			 * Filter whether to trim zeros from prices.
			 *
			 * @since 4.0.0
			 * @param bool $trim_zeros Whether to trim zeros.
			 */
			'trim_zeroes'                  => apply_filters( 'woocommerce_price_trim_zeros', false ) && wc_get_price_decimals() > 0,
		);

		return array_merge( $strings, $params );
	}

	/**
	 * Add suggested inputs to product metabox.
	 *
	 * @param  object    $product_object Product object.
	 */
	public function admin_suggested_prices_ui( $product_object ) {

		$amounts = Feature::get_instance()->get_suggested_prices( $product_object, 'edit' );

		self::render_editor( is_array( $amounts ) ? $amounts : array() );
	}

	/**
	 * Print a suggested prices editor.
	 *
	 * The store currency's editor keeps the original element IDs. Editors for other currencies, such as Aelia's
	 * per-currency prices, pass a `key` to suffix them with, and the field `name` their JSON is posted as.
	 *
	 * @since 4.0.0
	 *
	 * @param array $amounts Suggested prices, each with a 'price' and a 'default' flag.
	 * @param array $args {
	 *     Optional. Editor arguments.
	 *
	 *     @type string $key       Suffix for the element IDs.
	 *     @type string $name      Name of the field the prices are posted as, as JSON.
	 *     @type string $currency  Currency the prices are in.
	 *     @type string $min_input Selector of the minimum price input to check new prices against.
	 *     @type string $max_input Selector of the maximum price input to check new prices against.
	 *     @type string $help      Help tip.
	 * }
	 */
	public static function render_editor( $amounts, $args = array() ) {

		static $template_printed = false;

		$args = wp_parse_args(
			$args,
			array(
				'key'       => '',
				'name'      => 'suggested_prices',
				'currency'  => get_woocommerce_currency(),
				'min_input' => '#_min_price',
				'max_input' => '#_maximum_price',
				'help'      => __( 'Enter a suggested price without any currency symbols and press enter.', 'wc_name_your_price' ),
			)
		);

		$key    = sanitize_key( $args['key'] );
		$symbol = get_woocommerce_currency_symbol( $args['currency'] );
		$label  = sprintf(
			// translators: %s is the currency symbol.
			__( 'Suggested Prices (%s)', 'wc_name_your_price' ),
			$symbol
		);
		?>
		<div class="wc-nyp-suggested-prices-editor" data-currency-symbol="<?php echo esc_attr( $symbol ); ?>" data-min-input="<?php echo esc_attr( $args['min_input'] ); ?>" data-max-input="<?php echo esc_attr( $args['max_input'] ); ?>">

			<p class="form-field wc_nyp_add_suggested_prices_field">

				<label for="wc_nyp_add_suggested_price<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>

				<input id="wc_nyp_add_suggested_price<?php echo esc_attr( $key ); ?>" type="text" class="wc_input_price wc_nyp_add_suggested_price" placeholder="<?php esc_attr_e( 'Add a suggested price&hellip;', 'wc_name_your_price' ); ?>" />
				<button class="button add_prompt dashicons-before dashicons-plus" type="button"><?php esc_html_e( 'Add price', 'wc_name_your_price' ); ?></button>
				<?php echo wc_help_tip( esc_html( $args['help'] ) ); ?>

				<textarea style="display: none;" id="wc_nyp_suggested_prices_data<?php echo esc_attr( $key ); ?>" class="wc_nyp_suggested_prices_data" name="<?php echo esc_attr( $args['name'] ); ?>"><?php echo esc_textarea( wp_json_encode( array_values( $amounts ) ) ); ?></textarea>

			</p>

			<div class="wc_nyp_suggested_prices_wrapper"<?php echo empty( $amounts ) ? ' style="display: none;"' : ''; ?>>
				<fieldset class="form-field suggested_prices">
					<div class="wc-nyp-dataviews-table-container">
						<div class="dataviews-wrapper">
							<table class="dataviews-view-table">
								<thead>
									<tr>
										<th></th>
										<th><?php echo esc_html( $label ); ?></th>
										<th><?php esc_html_e( 'Default', 'wc_name_your_price' ); ?></th>
										<th class="dataviews-view-table__actions-column"><?php esc_html_e( 'Actions', 'wc_name_your_price' ); ?></th>
									</tr>
								</thead>
								<tbody id="wc_nyp_suggested_prices<?php echo esc_attr( $key ); ?>" class="wc_nyp_suggested_prices"></tbody>
							</table>
						</div>
					</div>
				</fieldset>
			</div>
		</div>
		<?php

		if ( ! $template_printed ) {
			$template_printed = true;
			?>
			<script type="text/html" id="tmpl-nyp-suggested-price">
				<tr class="wc-nyp-suggested-price-row{{ data.default ? ' is_default' : '' }}" data-price="{{ data.price }}" data-default="{{ data.default }}">
					<td>
						<span class="wc-nyp-column__drag-handle move">
							<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" clip-rule="evenodd" d="M10 6C10 6.55228 9.55228 7 9 7C8.44772 7 8 6.55228 8 6C8 5.44772 8.44772 5 9 5C9.55228 5 10 5.44772 10 6ZM10 12C10 12.5523 9.55228 13 9 13C8.44772 13 8 12.5523 8 12C8 11.4477 8.44772 11 9 11C9.55228 11 10 11.4477 10 12ZM9 19C9.55228 19 10 18.5523 10 18C10 17.4477 9.55228 17 9 17C8.44772 17 8 17.4477 8 18C8 18.5523 8.44772 19 9 19ZM16 6C16 6.55228 15.5523 7 15 7C14.4477 7 14 6.55228 14 6C14 5.44772 14.4477 5 15 5C15.5523 5 16 5.44772 16 6ZM15 13C15.5523 13 16 12.5523 16 12C16 11.4477 15.5523 11 15 11C14.4477 11 14 11.4477 14 12C14 12.5523 14.4477 13 15 13ZM16 18C16 18.5523 15.5523 19 15 19C14.4477 19 14 18.5523 14 18C14 17.4477 14.4477 17 15 17C15.5523 17 16 17.4477 16 18Z" fill="currentColor" /></svg>
						</span>
					</td>
					<td>
						<span class="wc-nyp-suggested-price-value">{{ data.formatted_price }}</span>
					</td>
					<td>
						<button type="button" class="wc-nyp-default-toggle{{ data.default ? ' is-default-selected' : '' }}"<# if ( data.locked ) { #> aria-disabled="true" title="<?php esc_attr_e( 'A single suggested price is always the default. Remove it to have no suggested price.', 'wc_name_your_price' ); ?>"<# } else { #> title="<?php esc_attr_e( 'Toggle price as the default price', 'wc_name_your_price' ); ?>"<# } #>>
							<svg width="24" height="24" viewBox="0 0 24 24" fill="{{ data.default ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="2" xmlns="http://www.w3.org/2000/svg"><path d="M12 17.27L18.18 21L16.54 13.97L22 9.24L14.81 8.62L12 2L9.19 8.62L2 9.24L7.45 13.97L5.82 21L12 17.27Z" /></svg>
						</button>
					</td>
					<td class="dataviews-view-table__actions-column">
						<button type="button" class="wc-nyp-remove-price" title="<?php esc_attr_e( 'Remove', 'wc_name_your_price' ); ?>">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
						</button>
					</td>
				</tr>
			</script>
			<?php
		}
		?>
		<div class="clear"></div>
		<?php
	}

	/**
	 * Validate posted suggested prices.
	 *
	 * Drops prices that aren't positive numbers, prices outside the minimum and maximum, with an error notice, and
	 * numerically duplicate prices. A single price is the default.
	 *
	 * @since 4.0.0
	 *
	 * @param  mixed $rows    Rows decoded from the posted JSON.
	 * @param  mixed $minimum Minimum price, or '' for none.
	 * @param  mixed $maximum Maximum price, or '' for none.
	 * @return array[] Suggested prices, each with a 'price' and a 'default' flag.
	 */
	public static function sanitize_prices( $rows, $minimum = '', $maximum = '' ) {

		if ( ! is_array( $rows ) ) {
			return array();
		}

		$valid_rows = array();
		$prices     = array();

		foreach ( $rows as $row ) {
			if ( ! is_object( $row ) || ! property_exists( $row, 'price' ) ) {
				continue;
			}

			$amount = wc_format_decimal( wc_clean( wp_unslash( $row->price ) ) );

			// Suggested prices must be positive numbers.
			if ( ! is_numeric( $amount ) || $amount <= 0 ) {
				continue;
			}

			if ( '' !== $maximum && $amount > $maximum ) {
				$error_notice = esc_html__( 'Your suggested prices cannot be higher than the current maximum price. Please review your prices.', 'wc_name_your_price' );
				\WC_Admin_Meta_Boxes::add_error( $error_notice );
				continue;
			}

			if ( '' !== $minimum && $amount < $minimum ) {
				$error_notice = esc_html__( 'Your suggested prices cannot be lower than the current minimum price. Please review your prices.', 'wc_name_your_price' );
				\WC_Admin_Meta_Boxes::add_error( $error_notice );
				continue;
			}

			// Compare as numbers so 10 and 10.00 count as the same price.
			if ( in_array( (float) $amount, array_map( 'floatval', array_column( $valid_rows, 'price' ) ), true ) ) {
				continue;
			}

			$valid_rows[] = array(
				'price'   => $amount,
				'default' => property_exists( $row, 'default' ) ? wc_string_to_bool( wc_clean( wp_unslash( $row->default ) ) ) : false,
			);
		}

		$total_amounts = count( $valid_rows );

		foreach ( $valid_rows as $row ) {
			$prices[] = array(
				'price'   => $row['price'],
				'default' => 1 === $total_amounts || $row['default'],
			);
		}

		return $prices;
	}

	/**
	 * Get the price of the default row in a list of suggested prices.
	 *
	 * @since 4.0.0
	 *
	 * @param  array $prices Suggested prices, each with a 'price' and a 'default' flag.
	 * @return string The default price, or '' if none is the default.
	 */
	public static function get_default_price( $prices ) {
		foreach ( $prices as $row ) {
			if ( ! empty( $row['default'] ) ) {
				return $row['price'];
			}
		}
		return '';
	}

	/**
	 * Save extra meta info.
	 *
	 * @param object $product Product object.
	 */
	public function save_product_meta( $product ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! isset( $_POST['suggested_prices'] ) ) {
			return;
		}

		$rows    = json_decode( wp_unslash( $_POST['suggested_prices'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput, WordPress.Security.NonceVerification.Missing
		$amounts = self::sanitize_prices( $rows, $product->get_meta( '_min_price', true ), $product->get_meta( '_maximum_price', true ) );

		if ( ! empty( $amounts ) ) {
			$product->update_meta_data( '_wc_nyp_suggested_prices', $amounts );
		} else {
			$product->delete_meta_data( '_wc_nyp_suggested_prices' );
		}
		$product->delete_meta_data( '_wc_nyp_suggested_amounts' );

		// Only the default row sets the single suggested price.
		$suggested_price = self::get_default_price( $amounts );

		if ( ! empty( $suggested_price ) ) {
			$product->update_meta_data( '_suggested_price', $suggested_price );
		} else {
			$product->delete_meta_data( '_suggested_price' );
		}
	}
}