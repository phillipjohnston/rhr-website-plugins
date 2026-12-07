<?php
/**
 * Static helper functions for interacting with products
 *
 * @class   WC_Name_Your_Price_Helpers
 * @package WooCommerce Name Your Price/Classes
 * @since   1.0.0
 * @version 4.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Backcourt\NameYourPrice\Enums\Types;

/**
 * WC_Name_Your_Price_Helpers class.
 */
class WC_Name_Your_Price_Helpers {

	/**
	 * Count the number of instance of an NYP input on a given page.
	 *
	 * @var int
	 */
	private static $counter = 1;

	/**
	 * Get supported "simple" types.
	 *
	 * @return  array
	 * @since   2.7.0
	 */
	public static function get_simple_supported_types() {
		return apply_filters( 'wc_nyp_simple_supported_types', Types::SIMPLE_TYPES );
	}

	/**
	 * Get supported "variable" types.
	 *
	 * @return  array
	 * @since   2.7.0
	 */
	public static function get_variable_supported_types() {
		return apply_filters( 'wc_nyp_variable_supported_types', Types::VARIABLE_TYPES );
	}

	/**
	 * Verify this is a Name Your Price product.
	 *
	 * @param   mixed int|obj $product
	 * @return  return boolean
	 * @since   1.0
	 */
	public static function is_nyp( $product ) {

		$product = self::maybe_get_product_instance( $product );

		if ( ! $product ) {
			return false;
		}

		$is_nyp = $product->is_type( self::get_simple_supported_types() ) && wc_string_to_bool( $product->get_meta( '_nyp' ) ) ? true : false;

		return apply_filters( 'wc_nyp_is_nyp', $is_nyp, $product->get_id(), $product );
	}


	/**
	 * Get the suggested price.
	 *
	 * @param   mixed obj|int $product
	 * @return  mixed number|FALSE
	 * @since 2.0
	 */
	public static function get_suggested_price( $product ) {

		$product = self::maybe_get_product_instance( $product );

		if ( ! $product ) {
			return false;
		}

		// The default of the suggested prices, or the single suggested price if there is no list.
		$suggested = \Backcourt\NameYourPrice\SuggestedPrices\Feature::get_instance()->get_default_suggested_price( $product, 'edit' );

		if ( ! is_numeric( $suggested ) ) {
			$suggested = $product->get_meta( '_suggested_price', true, 'edit' );
		}

		if ( ! is_numeric( $suggested ) ) {
			$suggested = false;
		}

		// Filter the raw suggested price @since 1.2.
		$suggested = apply_filters( 'wc_nyp_raw_suggested_price', $suggested, $product->get_id(), $product );

		// A currency's own suggested prices with none marked as the default give an empty string, which is no suggested price, not $0.
		return is_numeric( $suggested ) ? $suggested : false;
	}

	/**
	 * Get the minimum price.
	 *
	 * @param   mixed obj|int $product
	 * @return  mixed string|bool
	 * @since   2.0
	 */
	public static function get_minimum_price( $product ) {

		$product = self::maybe_get_product_instance( $product );

		if ( ! $product ) {
			return false;
		}

		$minimum = $product->get_meta( '_min_price', true, 'edit' );

		if ( ! is_numeric( $minimum ) ) {
			$minimum = false;
		}

		// Filter the raw minimum price @since 1.2.
		return apply_filters( 'wc_nyp_raw_minimum_price', $minimum, $product->get_id(), $product );
	}

	/**
	 * Get the maximum price.
	 *
	 * @param   mixed obj|int $product
	 * @return  return string
	 * @since   2.8.0
	 */
	public static function get_maximum_price( $product ) {

		$product = self::maybe_get_product_instance( $product );

		if ( ! $product ) {
			return false;
		}

		$maximum = $product->get_meta( '_maximum_price', true, 'edit' );

		if ( ! is_numeric( $maximum ) ) {
			$maximum = false;
		}

		// Filter the raw maximum price @since 2.8.0.
		return apply_filters( 'wc_nyp_raw_maximum_price', $maximum, $product->get_id(), $product );
	}

	/**
	 * Get the minimum price for a variable product.
	 *
	 * @param   mixed obj|int $product
	 * @return  return string
	 * @since   2.3
	 */
	public static function get_minimum_variation_price( $product ) {

		$product = self::maybe_get_product_instance( $product );

		if ( ! $product ) {
			return false;
		}

		$minimum = $product->get_variation_price( 'min' );

		// Filter the raw minimum price @since 1.2.
		return apply_filters( 'wc_nyp_raw_minimum_variation_price', $minimum, $product->get_id(), $product );
	}

	/**
	 * Check if Subscriptions plugin is installed and this is a subscription product.
	 *
	 * @param   mixed obj|int $product
	 * @return  return boolean returns true for subscription, variable-subscription and subscription_variation
	 * @since   2.0
	 */
	public static function is_subscription( $product ) {

		return class_exists( 'WC_Subscriptions_Product' ) && WC_Subscriptions_Product::is_subscription( $product );
	}


	/**
	 * Determine if variable has NYP variations.
	 *
	 * @param   mixed obj|int $product
	 * @return  return string
	 * @since   2.0
	 */
	public static function has_nyp( $product ) {

		$product = self::maybe_get_product_instance( $product );

		if ( ! $product ) {
			return false;
		}

		$has_nyp = $product->is_type( self::get_variable_supported_types() ) && wc_string_to_bool( $product->get_meta( '_has_nyp', true, 'edit' ) ) ? true : false;

		return apply_filters( 'wc_nyp_has_nyp_variations', $has_nyp, $product );
	}

	/**
	 * Are we obscuring/hiding the minimum price.
	 *
	 * @param   mixed int|obj $product
	 * @return  return boolean
	 * @since   2.8.0
	 */
	public static function is_minimum_hidden( $product ) {

		$product = self::maybe_get_product_instance( $product );

		if ( ! $product ) {
			return false;
		}

		$is_hidden = $product && wc_string_to_bool( $product->get_meta( '_hide_nyp_minimum' ) ) ? true : false;

		return apply_filters( 'wc_nyp_is_minimum_hidden', $is_hidden, $product->get_id(), $product );
	}


	/**
	 * Are we hiding the From price for variable products.
	 *
	 * @param   mixed int|obj $product
	 * @return  return boolean
	 * @since   3.0.0
	 */
	public static function is_variable_price_hidden( $product ) {

		$product = self::maybe_get_product_instance( $product );

		if ( ! $product ) {
			return false;
		}

		$is_hidden = $product && $product->get_meta( '_nyp_hide_variable_price' ) === 'yes' ? true : false;

		return apply_filters( 'wc_nyp_is_variable_price_hidden', $is_hidden, $product->get_id(), $product );
	}

	/**
	 *
	 * Standardize number to DB-friendly version
	 *
	 * Reads an amount typed in the store's own format: the thousand separator only counts in grouping positions
	 * (1.234,56). Anything that isn't in that format, or that could also be read as a different amount, returns an
	 * empty string so validation refuses it rather than guess: 7e0, 7.5.0, 7.50 on a comma-decimal store, or 7.500
	 * on a comma-decimal store whose prices have 3 decimals. Keep in step with wc_nyp_parse_number().
	 *
	 * @param  mixed $value The entered amount.
	 * @return string
	 * @since   1.2.2
	 */
	public static function standardize_number( $value ) {

		// An array or object isn't a number, and stripslashes() throws a TypeError on one.
		if ( ! is_scalar( $value ) ) {
			return '';
		}

		// Numbers are already unambiguous, only strings come in the store's format.
		if ( is_int( $value ) || is_float( $value ) ) {
			return wc_format_decimal( $value );
		}

		$decimal  = wc_get_price_decimal_separator();
		$thousand = preg_replace( '/[\s\p{Zs}]+/u', '', html_entity_decode( wc_get_price_thousand_separator(), ENT_QUOTES, 'UTF-8' ) );

		// The currency symbol and whitespace (a common thousand separator) can be ignored.
		$value = str_replace( html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ), '', stripslashes( (string) $value ) );
		$value = preg_replace( '/[\s\p{Zs}]+/u', '', $value );

		$integer_pattern = '' !== $thousand && $thousand !== $decimal ? '(?:\d{1,3}(?:' . preg_quote( $thousand, '/' ) . '\d{3})+|\d+)' : '\d+';

		if ( ! preg_match( '/^(-?)(' . $integer_pattern . ')?(?:(' . preg_quote( $decimal, '/' ) . ')(\d*))?$/u', $value, $matches ) || ! preg_match( '/\d/', $value ) ) {
			return '';
		}

		$sign     = $matches[1];
		$integer  = isset( $matches[2] ) ? $matches[2] : '';
		$fraction = isset( $matches[4] ) ? $matches[4] : '';

		// A single group with no decimal mark, like 7.500, is 7,500 to anyone used to the other decimal mark. When the
		// store's prices have 3 or more decimals, that's a valid amount too, so there's no telling which was meant.
		if ( empty( $matches[3] ) && in_array( $thousand, array( '.', ',' ), true ) && 1 === substr_count( $integer, $thousand ) && wc_get_price_decimals() >= 3 ) {
			return '';
		}

		$integer = '' === $thousand ? $integer : str_replace( $thousand, '', $integer );

		return wc_format_decimal( $sign . ( '' === $integer ? '0' : $integer ) . ( '' === $fraction ? '' : '.' . $fraction ) );
	}

	/**
	 * Standardize a price sent through the Store API.
	 *
	 * Like the money WooCommerce's Store API returns, prices are sent in the smallest unit of the currency, as a whole
	 * number or a string of digits: 750 is 7.50 in a store with 2 decimals. That needs no decimal mark, so there's no
	 * mixing up 7.50 and 7,50.
	 *
	 * @since  4.0.0
	 *
	 * @param  mixed $value The price as sent.
	 * @return string The price as a decimal (7.50), or an empty string if it isn't a whole number of minor units.
	 */
	public static function standardize_api_minor_amount( $value ) {

		if ( is_int( $value ) && $value >= 0 ) {
			$value = (string) $value;
		}

		if ( ! is_string( $value ) || ! preg_match( '/^\d+$/', trim( $value ) ) ) {
			return '';
		}

		// Move the decimal mark in the string, as a float could round a large amount.
		$value    = ltrim( trim( $value ), '0' );
		$value    = '' === $value ? '0' : $value;
		$decimals = wc_get_price_decimals();

		if ( $decimals > 0 ) {
			$value = str_pad( $value, $decimals + 1, '0', STR_PAD_LEFT );
			$value = substr( $value, 0, -$decimals ) . '.' . substr( $value, -$decimals );
		}

		return wc_format_decimal( $value );
	}


	/**
	 * Get the "Minimum Price: $10" minimum string.
	 *
	 * @param   mixed obj|int $product
	 * @return  $price string
	 * @since   2.0
	 */
	public static function get_minimum_price_html( $product ) {

		$product = self::maybe_get_product_instance( $product );

		// Start the price string.
		$html = '';

		// If not nyp quit early.
		if ( ! self::is_nyp( $product ) ) {
			return $html;
		}

		// Get the minimum price.
		$minimum = self::get_minimum_price( $product );

		if ( false !== $minimum && ! self::is_minimum_hidden( $product ) ) {

			// Default minimum text.
			$default_text = _x( 'Minimum price: %PRICE%', 'Name your price default minimum text', 'wc_name_your_price' );

			// Get the minimum text option.
			$minimum_text = stripslashes( get_option( 'woocommerce_nyp_minimum_text', $default_text ) );

			/**
			 * Filter the minimum price text before %PRICE% is substituted.
			 *
			 * @since 4.0.0
			 *
			 * @param string     $minimum_text Minimum price text, may contain %PRICE%.
			 * @param WC_Product $product      Product object.
			 */
			$minimum_text = apply_filters( 'wc_nyp_minimum_price_text', $minimum_text, $product );

			$price_html = wc_price( $minimum );

			// With no suggested price, the minimum is the only price shown, so it needs the store's price suffix to say whether it includes tax.
			if ( false === self::get_suggested_price( $product ) ) {
				$price_html .= $product->get_price_suffix( $minimum );
			}

			// Subscription terms, such as the billing period, also go in with the price.
			// Subscriptions always adds a details span, so drop it when empty, or the space before it ends up before any text after %PRICE%.
			$subscription_terms = trim( preg_replace( '#\s*<span class="subscription-details">\s*</span>#', '', self::get_subscription_terms_html( $product ) ) );

			if ( '' !== $subscription_terms ) {
				// Translators: %1$s is minimum price html. %2$s subscription terms.
				$price_html = sprintf( __( '%1$s %2$s', 'wc_name_your_price' ), $price_html, $subscription_terms );
			}

			// Replace placeholders. The suffix and terms go in with the price, so they stay next to it wherever %PRICE% sits in the text.
			$html = str_replace( '%PRICE%', $price_html, $minimum_text );
		}

		return apply_filters( 'wc_nyp_minimum_price_html', $html, $product );
	}


	/**
	 * Get the "Suggested Price: $10" price string.
	 *
	 * @param   mixed obj|int $product
	 * @param   string        $price_suffix Optional. HTML that follows the price, such as the store's price suffix, so it stays next to the price wherever %PRICE% sits in the text. Since 4.0.0.
	 * @return  string
	 * @since   2.0
	 */
	public static function get_suggested_price_html( $product, $price_suffix = '' ) {

		$product = self::maybe_get_product_instance( $product );

		// Start the price string.
		$html = '';

		// If not nyp quit early.
		if ( ! self::is_nyp( $product ) ) {
			return $html;
		}

		// Get suggested price.
		$suggested = self::get_suggested_price( $product );

		if ( false !== $suggested ) {

			// Default suggested text.
			$default_text = _x( 'Suggested price: %PRICE%', 'Name your price default suggested text', 'wc_name_your_price' );

			// Get the suggested text option.
			$suggested_text = stripslashes( get_option( 'woocommerce_nyp_suggested_text', $default_text ) );

			/**
			 * Filter the suggested price text before %PRICE% is substituted.
			 *
			 * @since 4.0.0
			 *
			 * @param string     $suggested_text Suggested price text, may contain %PRICE%.
			 * @param WC_Product $product        Product object.
			 */
			$suggested_text = apply_filters( 'wc_nyp_suggested_price_text', $suggested_text, $product );

			// Replace placeholders.
			$formatted_text = str_replace( '%PRICE%', wc_price( $suggested ) . $price_suffix, $suggested_text );

			// Put it all together.
			$html .= sprintf( '<span class="suggested-text">%s</span>', $formatted_text );

		}

		return apply_filters( 'wc_nyp_suggested_price_html', $html, $product );
	}

	/**
	 * Get the "Name your price" label string.
	 *
	 * @param   mixed obj|int $product
	 * @return  string
	 * @since   2.11.0
	 */
	public static function get_price_input_label_text( $product ) {

		$product = self::maybe_get_product_instance( $product );

		// Start the string.
		$text = '';

		// If not nyp quit early.
		if ( ! self::is_nyp( $product ) ) {
			return $text;
		}

		$currency_symbol = get_woocommerce_currency_symbol();

		// For subscriptions add the billing period.
		if ( self::is_subscription( $product ) ) {

			$include = array(
				'price'               => $currency_symbol,
				'tax_calculation'     => false,
				'subscription_price'  => true,
				'subscription_period' => true,
				'subscription_length' => false,
				'sign_up_fee'         => false,
				'trial_length'        => false,
			);

			$currency_symbol = WC_Subscriptions_Product::get_price_string( $product, $include );

		}

		$text = sprintf(
			// Translators: %1$s is the label text and %2$s is the currency symbol.
			_x( '%1$s <span class="woocommerce-Price-currencySymbol">( %2$s )</span>', 'Name your price input label', 'wc_name_your_price' ),
			esc_html( get_option( 'woocommerce_nyp_label_text', __( 'Name your price', 'wc_name_your_price' ) ) ),
			$currency_symbol
		);

		return apply_filters( 'wc_nyp_price_input_label_text', $text, $product );
	}

	/**
	 * Is the quantity input hidden for this product?
	 *
	 * The single place that decides it, so the quantity input and the nyp-hide-quantity class always agree.
	 * Follows the "Hide quantity input" setting, any per-product override, and the wc_nyp_disable_quantity_selector filter.
	 *
	 * @since 4.0.0
	 *
	 * @param  mixed obj|int $product Product object or ID.
	 * @return bool
	 */
	public static function is_quantity_hidden( $product ) {

		$product = self::maybe_get_product_instance( $product );

		if ( ! $product || ! ( self::is_nyp( $product ) || self::has_nyp( $product ) ) ) {
			return false;
		}

		/**
		 * `wc_nyp_disable_quantity_selector` filter.
		 * Disable quantity selector in product page.
		 *
		 * @since  3.6.0
		 *
		 * @param bool       $disable Whether to hide the quantity input.
		 * @param WC_Product $product Product object.
		 */
		return (bool) apply_filters( 'wc_nyp_disable_quantity_selector', wc_string_to_bool( get_option( 'woocommerce_nyp_hide_quantity', 'no' ) ), $product );
	}

	/**
	 * Get the subscription terms shown under the suggested price buttons, such as "Due every month".
	 *
	 * Used while the price input, and the terms under it, are hidden. Covers subscriptions and products
	 * that can only be bought on one All Products for Subscriptions plan. Products where the customer
	 * picks the billing period get no terms here, as the period is chosen in the price input.
	 *
	 * @since 4.0.0
	 *
	 * @param  mixed obj|int $product Product object or ID.
	 * @return string
	 */
	public static function get_suggested_prices_terms_html( $product ) {

		$product = self::maybe_get_product_instance( $product );

		$terms = '';

		if ( ! $product ) {
			return $terms;
		}

		$schedule = self::get_subscription_schedule( $product );

		if ( ! $schedule ) {
			return apply_filters( 'wc_nyp_suggested_prices_terms_html', $terms, $product );
		}

		$includes = array();

		// "Due every month" reads better than "Due / month".
		if ( 1 === $schedule['interval'] && $schedule['interval'] !== $schedule['length'] ) {
			$period_string = self::get_subscription_period_strings( $schedule['interval'], $schedule['period'] );

			if ( $period_string && ! is_array( $period_string ) ) {
				// Translators: %s is the billing period.
				$includes['price']               = sprintf( __( 'Due every %s', 'wc_name_your_price' ), $period_string );
				$includes['subscription_period'] = false;
			}
		}

		if ( ! isset( $includes['price'] ) ) {
			$includes['price'] = __( 'Due', 'wc_name_your_price' );
		}

		$terms = self::get_subscription_price_string( $product, $includes, $schedule );

		// Subscriptions leaves an empty details span when the period is already in the price text.
		$terms = str_replace( '<span class="subscription-details"></span>', '', (string) $terms );

		/**
		 * Filter the subscription terms shown under the suggested price buttons.
		 *
		 * @since 4.0.0
		 *
		 * @param string     $terms   Terms html.
		 * @param WC_Product $product Product object.
		 */
		return apply_filters( 'wc_nyp_suggested_prices_terms_html', $terms, $product );
	}

	/**
	 * Get the billing schedule a product is bought on.
	 *
	 * Covers subscriptions, subscription variations and products that can only be bought on one
	 * All Products for Subscriptions plan. Parent variable subscriptions have no billing period of their own.
	 *
	 * @since 4.0.0
	 *
	 * @param  WC_Product $product Product object.
	 * @return array|false {
	 *     The schedule, or false if the product isn't bought on a single schedule.
	 *
	 *     @type int    $interval   Billing interval.
	 *     @type string $period     Billing period, such as 'month'.
	 *     @type int    $length     Subscription length, 0 for no end.
	 *     @type string $scheme_key All Products for Subscriptions plan key, empty for subscriptions.
	 * }
	 */
	private static function get_subscription_schedule( $product ) {

		if ( ! $product instanceof WC_Product ) {
			return false;
		}

		if ( $product->is_type( 'subscription' ) || $product->is_type( 'subscription_variation' ) ) {
			return array(
				'interval'   => intval( WC_Subscriptions_Product::get_interval( $product ) ),
				'period'     => WC_Subscriptions_Product::get_period( $product ),
				'length'     => intval( WC_Subscriptions_Product::get_length( $product ) ),
				'scheme_key' => '',
			);
		}

		if ( ! self::is_subscription( $product ) && is_callable( array( 'WCS_ATT_Product_Schemes', 'has_single_forced_subscription_scheme' ) ) && WCS_ATT_Product_Schemes::has_single_forced_subscription_scheme( $product ) ) {
			$schemes = WCS_ATT_Product_Schemes::get_subscription_schemes( $product );
			$scheme  = reset( $schemes );

			if ( $scheme ) {
				return array(
					'interval'   => intval( $scheme->get_interval() ),
					'period'     => $scheme->get_period(),
					'length'     => intval( $scheme->get_length() ),
					'scheme_key' => $scheme->get_key(),
				);
			}
		}

		return false;
	}

	/**
	 * Get a subscription price string for a product's billing schedule.
	 *
	 * @since 4.0.0
	 *
	 * @param  WC_Product $product  Product object.
	 * @param  array      $includes Parts to include, see WC_Subscriptions_Product::get_price_string().
	 * @param  array      $schedule Schedule from get_subscription_schedule().
	 * @return string
	 */
	private static function get_subscription_price_string( $product, $includes, $schedule ) {

		if ( '' !== $schedule['scheme_key'] ) {
			$includes['scheme_key'] = $schedule['scheme_key'];
			return (string) WCS_ATT_Product_Prices::get_price_string( $product, $includes );
		}

		return (string) WC_Subscriptions_Product::get_price_string( $product, $includes );
	}


	/**
	 * Format a price string.
	 *
	 * @param   mixed obj|int $product
	 * @param   string        $type ( minimum or suggested )
	 * @param   bool          $show_null_as_zero in the admin you may wish to have a null string display as $0.00
	 * @param   bool          $show_raw_price (optional) uses the wc_price() if set to false
	 * @return  string
	 * @since   2.0
	 */
	public static function get_price_string( $product, $type = 'suggested', $show_null_as_zero = false, $show_raw_price = false ) {

		// Start the price string.
		$html = '';

		$product = self::maybe_get_product_instance( $product );

		// Minimum or suggested price.
		switch ( $type ) {
			case 'minimum-variation':
				$price = self::get_minimum_variation_price( $product );
				break;
			case 'minimum':
				$price = self::get_minimum_price( $product );
				break;
			default:
				$price = self::get_suggested_price( $product );
				break;
		}

		if ( $show_null_as_zero || '' !== $price ) {
			$price = $show_raw_price ? $price : wc_price( $price );

			// Get subscription price string.
			// If you filter woocommerce_get_price_html you end up doubling the period $99 / month / week.
			// As Subs add the string after the woocommerce_get_price_html filter has run.
			if ( self::is_subscription( $product ) && 'woocommerce_get_price_html' !== current_filter() ) {

				$include = array(
					'price'               => $price,
					'subscription_length' => false,
					'sign_up_fee'         => false,
					'trial_length'        => false,
				);

				$html = WC_Subscriptions_Product::get_price_string( $product, $include );

				// Non-subscription products.
			} else {
				$html = $price;
			}
		}

		return apply_filters( 'wc_nyp_price_string', $html, $product, $price );
	}


	/**
	 * Get Price Value Attribute.
	 *
	 * @param   mixed obj|int $product
	 * @return  string
	 * @since   2.1
	 */
	public static function get_price_value_attr( $product, $suffix = '' ) {

		$product = self::maybe_get_product_instance( $product );
		$posted  = self::get_posted_price( $product, $suffix );

		if ( '' !== $posted ) {
			$price = $posted;
		} else {
			$price = self::get_initial_price( $product, $suffix );
		}

		return $price;
	}


	/**
	 * Get Posted Price.
	 *
	 * @param   mixed obj|int $product
	 * @param   string        $suffix - needed for composites and bundles
	 * @return  string
	 * @since   2.0
	 */
	public static function get_posted_price( $product = false, $suffix = '' ) {
		// phpcs:disable WordPress.Security.NonceVerification
		$product = self::maybe_get_product_instance( $product );

		// The $product is now useless, so we can deprecate that in the future? // Leave in Filter.
		$posted_price = isset( $_REQUEST[ 'nyp' . $suffix ] ) ? self::standardize_number( sanitize_text_field( wp_unslash( $_REQUEST[ 'nyp' . $suffix ] ) ) ) : '';

		$posted_price = apply_filters( 'wc_nyp_get_posted_price', $posted_price, $product, $suffix );

		// A price posted for one variation doesn't belong to its siblings.
		if ( '' === $suffix && $product && $product->is_type( 'variation' ) && ! empty( $_REQUEST['variation_id'] ) && absint( $_REQUEST['variation_id'] ) !== $product->get_id() ) {
			$posted_price = '';
		}
		// phpcs:enable WordPress.Security.NonceVerification

		return $posted_price;
	}


	/**
	 * Get Initial Price
	 *
	 * As of 3.0 this is now null by default for accessibility reasons.
	 *
	 * @param   mixed obj|int $product
	 * @param   string        $suffix - needed for composites and bundles
	 * @return  string
	 * @since   2.1
	 */
	public static function get_initial_price( $product, $suffix = '' ) {

		$product = self::maybe_get_product_instance( $product );

		// We assume the raw is given in db decimal format. Otherwise we risk removing the decimal when currency is switched.
		$initial_price = isset( $_GET[ 'nyp_raw' . $suffix ] ) ? wc_format_decimal( sanitize_text_field( wp_unslash( $_GET[ 'nyp_raw' . $suffix ] ) ) ) : '';

		return apply_filters( 'wc_nyp_get_initial_price', $initial_price, $product, $suffix );
	}

	/**
	 * Generate markup for NYP Price input.
	 * Returns a text input with formatted value.
	 *
	 * @param   mixed obj|int $product
	 * @param   string        $suffix - needed for composites and bundles
	 * @return  string
	 * @since   2.0
	 */
	public static function get_price_input( $product, $suffix = '' ) {

		wc_deprecated_function( 'WC_Name_Your_Price_Helpers::get_price_input()', '3.0.0', 'Input HTML is displayed directly in the price-input.php template where it can be safely escaped.' );

		$product = self::maybe_get_product_instance( $product );
		$price   = self::get_price_value_attr( $product, $suffix );
		$counter = self::get_counter();

		$attributes = array(
			'id'               => 'nyp-' . $counter,
			'name'             => 'nyp' . $suffix,
			'type'             => 'text',
			'value'            => self::format_price( $price ),
			'title'            => self::get_price_input_label_text( $product ),
			'class'            => array( 'input-text', 'amount', 'nyp-input', 'text' ),
			'aria-describedby' => array( 'nyp-minimum-price-' . $counter, 'nyp-error-' . $counter ),
		);

		/**
		 * Filter wc_nyp_price_input_attributes
		 *
		 * @param  array $attributes The array of attributes for the NYP div
		 * @param  obj $product WC_Product The product object
		 * @param  string $suffix - needed for grouped, composites, bundles, etc.
		 * @return string
		 * @since  2.11.0
		 */
		$attributes = apply_filters( 'wc_nyp_price_input_attributes', $attributes, $product, $suffix );

		$input = '';

		// Build the input element.
		foreach ( $attributes as $key => $attribute ) {
			$attribute = is_array( $attribute ) ? implode( ' ', $attribute ) : $attribute;
			$input    .= sprintf( '%s="%s" ', esc_attr( $key ), esc_attr( $attribute ) );
		}

		$input = sprintf( '<input %s/>', $input );

		// Prepend label.
		$label_text = self::get_price_input_label_text( $product );

		if ( $label_text || self::has_nyp( $product ) ) {
			$label_html = '<label id="nyp-label-' . self::get_counter() . '" for="' . $attributes['id'] . '">' . $label_text . '</label>';
			$input      = $label_html . $input;
		}

		// Append hidden input for updating price.
		if ( isset( $_GET['update-price'] ) ) {
			$updating_cart_key = wc_clean( wp_unslash( $_GET['update-price'] ) );
			if ( isset( WC()->cart->cart_contents[ $updating_cart_key ] ) ) {
				$input .= '<input type="hidden" name="update-price" value="' . $updating_cart_key . '" />';
			}
		}

		return $input;
	}

	/**
	 * Format price with local decimal point.
	 *
	 * Similar to wc_price(), except without currency symbol or HTML
	 *
	 * @param  float $price Raw price.
	 * @param  array $args  @since 3.2.0 - Arguments to format a price {
	 *     Array of arguments.
	 *     Defaults to empty array.
	 *
	 *     @type string $decimal_separator  Decimal separator.
	 *                                      Defaults the result of wc_get_price_decimal_separator().
	 *     @type string $thousand_separator Thousand separator.
	 *                                      Defaults the result of wc_get_price_thousand_separator().
	 *     @type string $decimals           Number of decimals.
	 *                                      Defaults the result of wc_get_price_decimals().
	 * }
	 * @return string
	 * @since   2.1
	 */
	public static function format_price( $price, $args = array() ) {
		$args = apply_filters(
			'wc_price_args',
			wp_parse_args(
				$args,
				array(
					'decimal_separator'  => wc_get_price_decimal_separator(),
					'thousand_separator' => wc_get_price_thousand_separator(),
					'decimals'           => wc_get_price_decimals(),
				)
			)
		);

		if ( '' !== $price ) {

			$price = apply_filters( 'raw_woocommerce_price', floatval( $price ) );

			/**
			 * Filter formatted price.
			 *
			 * @param float        $formatted_price    Formatted price.
			 * @param float        $price              Unformatted price.
			 * @param int          $decimals           Number of decimals.
			 * @param string       $decimal_separator  Decimal separator.
			 * @param string       $thousand_separator Thousand separator.
			 */
			$price = apply_filters( 'formatted_woocommerce_price', number_format( $price, $args['decimals'], $args['decimal_separator'], $args['thousand_separator'] ), $price, $args['decimals'], $args['decimal_separator'], $args['thousand_separator'] );

			// Trimmed, 7.500,000 would be 7.500, which a store with 3 decimals can't tell from 7,500, so keep the zeros then.
			if ( apply_filters( 'woocommerce_price_trim_zeros', false ) && $args['decimals'] > 0 && '' !== self::standardize_number( wc_trim_zeros( $price ) ) ) {
				$price = wc_trim_zeros( $price );
			}
		}

		return $price;
	}

	/**
	 * Generate Markup for minimum price + subscription terms.
	 *
	 * @param   mixed obj|int $product
	 * @return  string
	 * @since   3.0
	 */
	public static function get_price_terms_html( $product ) {

		// The minimum price html already includes the subscription terms, or is just the terms when no minimum is shown.
		return self::get_minimum_price_html( $product );
	}

	/**
	 * Generate Markup for subscription terms.
	 *
	 * @param   mixed obj|int $product
	 * @return  string
	 * @since   3.0
	 */
	public static function get_subscription_terms_html( $product ) {

		// Get product object.
		$product = self::maybe_get_product_instance( $product );

		$terms = '';

		$schedule = self::get_subscription_schedule( $product );

		if ( $schedule ) {

			$minimum = self::get_minimum_price( $product );

			$includes = array();

			$billing_interval    = $schedule['interval'];
			$subscription_length = $schedule['length'];

			$price_string = '';

			if ( 1 === $billing_interval && $billing_interval !== $subscription_length ) {

				// Get translated period.
				$period = wcs_get_subscription_period_strings( $billing_interval, $schedule['period'] );

				if ( $period && ! is_array( $period ) ) {
					if ( $minimum && ! self::is_minimum_hidden( $product ) ) {
						// Translators: %1$s is null string because minimum price is displayed elsewhere. %2$s is minimum billing period.
						$price_string = sprintf( __( '%1$s every %2$s', 'wc_name_your_price' ), '', $period );
					} else {
						// Translators: %s is minimum billing period.
						$price_string = sprintf( __( 'Due every %s', 'wc_name_your_price' ), $period );
					}
				}

				$includes['subscription_period'] = false;

			} elseif ( $minimum && ! self::is_minimum_hidden( $product ) ) {

					$price_string = '';
			} else {
				$price_string = __( 'Due', 'wc_name_your_price' );
			}

			$includes['price'] = $price_string;

			$terms = self::get_subscription_price_string( $product, $includes, $schedule );

		}

		return apply_filters( 'wc_nyp_subscriptions_terms_html', $terms, $product );
	}

	/**
	 * Generate Markup for Subscription Periods.
	 *
	 * @since   2.0.0
	 * @deprecated 3.0.0
	 *
	 * @param   string        $input
	 * @param   mixed obj|int $product
	 * @return  string
	 */
	public static function get_subscription_terms( $input = '', $product = false ) {

		wc_deprecated_function( 'get_subscription_terms', '3.0', 'Replaced by get_subscription_terms_html()' );

		$terms = '&nbsp;';

		// Get product object.
		$product = self::maybe_get_product_instance( $product );

		// Parent variable subscriptions don't have a billing period, so we get a array to string notice. therefore only apply to simple subs and sub variations.
		if ( $product && ( $product->is_type( 'subscription' ) || $product->is_type( 'subscription_variation' ) ) ) {

			$include = array(
				'price'              => '',
				'subscription_price' => false,
			);
			// If we don't show the price we don't get the "per" backslash so add it back.
			if ( WC_Subscriptions_Product::get_interval( $product ) === 1 ) {
				$terms .= '<span class="per">/ </span>';
			}

			$terms .= WC_Subscriptions_Product::get_price_string( $product, $include );

		}

		// Piece it all together - JS needs a span with this class to change terms on variation found event.
		// Use details class to mimic Subscriptions plugin, leave terms class for backcompat.
		if ( 'wc_nyp_get_price_input' === current_filter() ) {
			$terms = '<span class="subscription-details subscription-terms">' . $terms . '</span>';
		}

		return $input . $terms;
	}


	/**
	 * Get data attributes for use in name-your-price.js
	 *
	 * @param   mixed obj|int $product
	 * @param   string        $suffix - needed for composites and bundles
	 * @return  string
	 * @since   2.0
	 */
	public static function get_data_attributes( $product, $suffix = null ) {

		// Get product object.
		$product = self::maybe_get_product_instance( $product );

		$price   = (float) self::get_price_value_attr( $product, $suffix );
		$minimum = self::get_minimum_price( $product );

		$attributes = array(
			'hide-minimum'       => self::is_minimum_hidden( $product ),
			'min-price'          => $minimum && $minimum > 0 ? (float) $minimum : 0,
			'max-price'          => self::get_maximum_price( $product ),
			'initial-price'      => self::get_initial_price( $product, $suffix ),
			'minimum-error'      => esc_html__( 'Please enter at least %%MINIMUM%%.', 'wc_name_your_price' ),
			'hide-minimum-error' => esc_html__( 'Please enter a higher amount.', 'wc_name_your_price' ),
			'maximum-error'      => esc_html__( 'Please enter less than or equal to %%MAXIMUM%%.', 'wc_name_your_price' ),
			'empty-error'        => esc_html__( 'Please enter an amount.', 'wc_name_your_price' ),
			'invalid-error'      => esc_html__( 'Please enter a valid, positive number.', 'wc_name_your_price' ),
			// translators: %s is the store's decimal separator.
			'decimal-error'      => esc_html( sprintf( __( 'Please use "%s" for decimals.', 'wc_name_your_price' ), wc_get_price_decimal_separator() ) ),
			'nyp-id'             => 'nyp-' . self::get_counter(),
		);

		/**
		 * Filter wc_nyp_data_attributes
		 *
		 * @param  array $attributes The array of attributes for the NYP div
		 * @param  obj $product WC_Product The product object
		 * @param  string $suffix - needed for grouped, composites, bundles, etc.
		 * @return string
		 * @since  2.11.0
		 */
		$attributes = apply_filters( 'wc_nyp_data_attributes', $attributes, $product, $suffix );

		$data_string = '';

		foreach ( $attributes as $key => $attribute ) {
			$data_string .= sprintf( 'data-%s="%s" ', esc_attr( $key ), esc_attr( $attribute ) );
		}

		return $data_string;
	}


	/**
	 * The error message template.
	 *
	 * @param   string $id - selects which message to use
	 * @param   string $context - optionally varies the template $id by the validation context.
	 * @return  return string
	 * @since   2.1
	 * @deprecated 3.5.0
	 */
	public static function get_error_message_template( $id = null, $context = '' ) {

		wc_deprecated_function( 'WC_Name_Your_Price_Helpers::get_error_message_template()', '3.5.0', 'Error messages are generated directly in WC_Name_Your_Price_Cart::validate_price.' );

		$errors = apply_filters(
			'wc_nyp_error_message_templates',
			array(
				'invalid-product' => __( 'This is not a valid product.', 'wc_name_your_price' ),
				'invalid'         => __( '&quot;%%TITLE%%&quot; could not be added to the cart. Please enter a valid, positive number.', 'wc_name_your_price' ),
				'minimum'         => __( '&quot;%%TITLE%%&quot; could not be added to the cart. Please enter at least %%MINIMUM%%.', 'wc_name_your_price' ),
				'hide_minimum'    => __( '&quot;%%TITLE%%&quot; could not be added to the cart. Please enter a higher amount.', 'wc_name_your_price' ),
				'minimum_js'      => __( 'Please enter at least %%MINIMUM%%.', 'wc_name_your_price' ),
				'hide_minimum_js' => __( 'Please enter a higher amount.', 'wc_name_your_price' ),
				'maximum'         => __( '&quot;%%TITLE%%&quot; could not be added to the cart. Please enter less than or equal to %%MAXIMUM%%.', 'wc_name_your_price' ),
				'maximum_js'      => __( 'Please enter less than or equal to %%MAXIMUM%%.', 'wc_name_your_price' ),
				'empty'           => __( 'Please enter an amount.', 'wc_name_your_price' ),
				'minimum-cart'    => __( '&quot;%%TITLE%%&quot; cannot be purchased. Please enter at least %%MINIMUM%%.', 'wc_name_your_price' ),
				'maximum-cart'    => __( '&quot;%%TITLE%%&quot; cannot be purchased. Please enter less than or equal to %%MAXIMUM%%.', 'wc_name_your_price' ),
			)
		);

		if ( isset( $errors[ $id . '-' . $context ] ) ) {
			$template = $errors[ $id . '-' . $context ];
		} elseif ( isset( $errors[ $id ] ) ) {
			$template = $errors[ $id ];
		} else {
			$template = '';
		}

		return $template;
	}


	/**
	 * Get error message.
	 *
	 * @param   string $id - the error template to use
	 * @param   array  $tags - array of tags and their respective replacement values
	 * @param   obj    $product - the relevant product object
	 * @param   string $context - the validation context
	 * @return  return string
	 * @since   2.1
	 * @deprecated 3.5.0
	 */
	public static function error_message( $id, $tags = array(), $product = null, $context = '' ) {

		wc_deprecated_function( 'WC_Name_Your_Price_Helpers::error_message()', '3.5.0', 'Error messages are generated directly in WC_Name_Your_Price_Cart::validate_price.' );

		$message = self::get_error_message_template( $id, $context );

		foreach ( $tags as $tag => $value ) {
			$message = str_replace( $tag, $value, $message );
		}

		if ( has_filter( 'wc_nyp_error_message' ) ) {
			wc_doing_it_wrong( 'wc_nyp_error_message', 'wc_nyp_error_message filter is no longer used. See wc_nyp_add_to_cart_error_message filter.', '3.5.0' );
			$message = apply_filters( 'wc_nyp_error_message', $message, $id, $tags, $product );
		}
	}


	/**
	 * Return an i18n'ified associative array of all possible subscription periods.
	 * Ready for Subs 2.0 but with backcompat.
	 *
	 * @since 2.2.8
	 */
	public static function get_subscription_period_strings( $number = 1, $period = '' ) {
		if ( function_exists( 'wcs_get_subscription_period_strings' ) ) {
			$strings = wcs_get_subscription_period_strings( $number, $period );
		} else {
			$strings = WC_Subscriptions_Manager::get_subscription_period_strings( $number, $period );
		}
		return apply_filters( 'wc_nyp_subscription_strings', $strings, $number, $period );
	}

	/**
	 * Wrapper to check whether we have a product ID or product and if we have the former, return the later.
	 *
	 * @props Prospress!
	 *
	 * @param int|WC_Product $product_id A WC_Product object or product ID
	 * @return WC_Product
	 * @since 2.2.0
	 */
	public static function maybe_get_product_instance( $product ) {

		if ( ! is_object( $product ) || ! is_a( $product, 'WC_Product' ) ) {
			$product = wc_get_product( $product );
		}

		return $product;
	}

	/**
	 * Get the current count
	 *
	 * @return int
	 * @since 3.0.0
	 */
	public static function get_counter() {
		return self::$counter;
	}

	/**
	 * Increase the current count
	 *
	 * @return int
	 * @since 3.0.0
	 */
	public static function increase_counter() {
		++self::$counter;
	}

	/**
	 * Get the Suffix
	 *
	 * @param int $nyp_id - A product|variation ID.
	 * @return string
	 * @since 3.0
	 */
	public static function get_suffix( $nyp_id ) {
		if ( $nyp_id instanceof WC_Product ) {
			$nyp_id = $nyp_id->get_id();
		}
		return apply_filters( 'wc_nyp_field_suffix', '', intval( $nyp_id ) );
	}

	/**
	 * Check how long plugin has been active for.
	 *
	 * @since   3.5.0
	 * @param   int $seconds - Time in seconds to check.
	 * @return  boolean|int Whether or not plugin has been active for $seconds.
	 */
	public static function is_plugin_active_for( $seconds = '' ) {
		if ( empty( $seconds ) ) {
			return true;
		}

		// Getting install timestamp.
		$install_timestamp = get_option( 'wc_nyp_install_timestamp', false );

		if ( ! is_numeric( $install_timestamp ) ) {
			$install_timestamp = time();
			update_option( 'wc_nyp_install_timestamp', $install_timestamp );
		}

		return ( ( time() - $install_timestamp ) >= $seconds );
	}

	/**
	 * ---------------------------------------------------------------------------------
	 * Deprecated Functions
	 * ---------------------------------------------------------------------------------
	 */

	/**
	 * Get the prefix (Yes I'm aware I'm using it as a suffix... whoops)
	 *
	 * @param int $nyp_id - A product|variation ID.
	 * @return string
	 * @since 2.11.0
	 * @deprecated 3.0
	 */
	public static function get_prefix( $nyp_id ) {
		wc_deprecated_function( 'WC_Name_Your_Price_Helpers::get_prefix()', '3.0.0', 'Function replaced with WC_Name_Your_Price_Helpers::get_suffix()' );
		return self::get_suffix( $nyp_id );
	}

	/**
	 * Get Edit URL for cart link
	 *
	 * @since 3.5.9
	 * @deprecated 4.0.0
	 *
	 * @param  array $cart_item
	 * @return string
	 */
	public static function get_edit_url( $cart_item ) {
		wc_deprecated_function( 'WC_Name_Your_Price_Helpers::get_edit_url()', '4.0.0', 'Backcourt\\NameYourPrice\\EditInCart\\Feature::get_instance()->get_edit_url()' );
		return \Backcourt\NameYourPrice\EditInCart\Feature::get_instance()->get_edit_url( $cart_item );
	}

	/**
	 * Is the billing period variable.
	 *
	 * @since 2.0.0
	 * @deprecated 4.0.0 Variable billing periods were removed. Offer several subscription plans on the product instead.
	 *
	 * @param  mixed obj|int $product
	 * @return bool Always false.
	 */
	public static function is_billing_period_variable( $product ) {
		wc_deprecated_function( 'WC_Name_Your_Price_Helpers::is_billing_period_variable()', '4.0.0', 'Variable billing periods were removed. Offer several subscription plans on the product instead.' );
		return false;
	}

	/**
	 * Get the suggested billing period of a variable billing subscription.
	 *
	 * @since 2.0.0
	 * @deprecated 4.0.0 Variable billing periods were removed.
	 *
	 * @param  mixed obj|int $product
	 * @return string The subscription's billing period.
	 */
	public static function get_suggested_billing_period( $product ) {
		wc_deprecated_function( 'WC_Name_Your_Price_Helpers::get_suggested_billing_period()', '4.0.0', 'WC_Subscriptions_Product::get_period()' );
		return self::is_subscription( $product ) ? WC_Subscriptions_Product::get_period( $product ) : '';
	}

	/**
	 * Get the minimum billing period of a variable billing subscription.
	 *
	 * @since 2.0.0
	 * @deprecated 4.0.0 Variable billing periods were removed.
	 *
	 * @param  mixed obj|int $product
	 * @return string The subscription's billing period.
	 */
	public static function get_minimum_billing_period( $product ) {
		wc_deprecated_function( 'WC_Name_Your_Price_Helpers::get_minimum_billing_period()', '4.0.0', 'WC_Subscriptions_Product::get_period()' );
		return self::is_subscription( $product ) ? WC_Subscriptions_Product::get_period( $product ) : '';
	}

	/**
	 * Get the billing period selected on the product page.
	 *
	 * @since 2.7.0
	 * @deprecated 4.0.0 Variable billing periods were removed.
	 *
	 * @param  mixed obj|int $product
	 * @param  string        $suffix
	 * @return string The subscription's billing period.
	 */
	public static function get_period_value_attr( $product, $suffix = '' ) {
		wc_deprecated_function( 'WC_Name_Your_Price_Helpers::get_period_value_attr()', '4.0.0', 'WC_Subscriptions_Product::get_period()' );
		return self::is_subscription( $product ) ? WC_Subscriptions_Product::get_period( $product ) : '';
	}

	/**
	 * Get the posted billing period.
	 *
	 * @since 2.0.0
	 * @deprecated 4.0.0 Variable billing periods were removed, so a billing period is no longer posted.
	 *
	 * @param  mixed  $product
	 * @param  string $suffix
	 * @return string Always empty.
	 */
	public static function get_posted_period( $product = false, $suffix = '' ) {
		wc_deprecated_function( 'WC_Name_Your_Price_Helpers::get_posted_period()', '4.0.0', 'Variable billing periods were removed.' );
		return '';
	}

	/**
	 * Get the initial billing period.
	 *
	 * @since 2.7.0
	 * @deprecated 4.0.0 Variable billing periods were removed.
	 *
	 * @param  mixed obj|int $product
	 * @return string The subscription's billing period.
	 */
	public static function get_initial_period( $product ) {
		wc_deprecated_function( 'WC_Name_Your_Price_Helpers::get_initial_period()', '4.0.0', 'WC_Subscriptions_Product::get_period()' );
		return self::is_subscription( $product ) ? WC_Subscriptions_Product::get_period( $product ) : '';
	}

	/**
	 * Generate markup for the billing period input.
	 *
	 * @since 2.0.0
	 * @deprecated 4.0.0 Variable billing periods were removed.
	 *
	 * @param  string        $input
	 * @param  mixed obj|int $product
	 * @param  string        $suffix
	 * @return string The input, unchanged.
	 */
	public static function get_subscription_period_input( $input, $product, $suffix ) {
		wc_deprecated_function( 'WC_Name_Your_Price_Helpers::get_subscription_period_input()', '4.0.0', 'Variable billing periods were removed.' );
		return $input;
	}

	/**
	 * Convert a price to a price per year, to compare prices with different billing periods.
	 *
	 * @since 2.0.0
	 * @deprecated 4.0.0 Variable billing periods were removed.
	 *
	 * @param  mixed  $price
	 * @param  string $period
	 * @return string
	 */
	public static function annualize_price( $price = false, $period = null ) {
		wc_deprecated_function( 'WC_Name_Your_Price_Helpers::annualize_price()', '4.0.0', 'Variable billing periods were removed.' );

		$factors = array(
			'day'   => 365,
			'week'  => 52,
			'month' => 12,
			'year'  => 1,
		);

		if ( isset( $factors[ $period ] ) && $price ) {
			$price = $factors[ $period ] * (float) $price;
		}

		return wc_format_decimal( $price );
	}

	/**
	 * Get the number of each billing period in a year.
	 *
	 * @since 2.0.0
	 * @deprecated 4.0.0 Variable billing periods were removed.
	 *
	 * @return array
	 */
	public static function annual_price_factors() {
		wc_deprecated_function( 'WC_Name_Your_Price_Helpers::annual_price_factors()', '4.0.0', 'Variable billing periods were removed.' );

		return array(
			'day'   => 365,
			'week'  => 52,
			'month' => 12,
			'year'  => 1,
		);
	}
}//end class
