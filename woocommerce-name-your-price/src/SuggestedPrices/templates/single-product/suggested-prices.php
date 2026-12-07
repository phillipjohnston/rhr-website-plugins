<?php
/**
 * Single Product Suggested Prices
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/single-product/suggested-prices.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce Name Your Price/Templates
 *
 * @since   4.0.0
 * @version 4.0.1
 *
 * @var WC_Product $nyp_product       The Name Your Price product.
 * @var string     $suffix            Price input suffix.
 * @var array[]    $suggested_prices {
 *     Array of arrays containing suggested price details.
 *
 *     @type float|string $price   The suggested price.
 *     @type string|bool  $default Whether this suggested price is the default option.
 * }
 * @var int        $columns           Number of columns for the grid layout.
 * @var string     $layout            The template layout layout (e.g. 'after-input').
 * @var string     $terms_html        Subscription terms, such as "Due every month". Empty if not a subscription.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
?>
<fieldset class="wc-nyp-suggested-prices grid-template-columns-<?php echo esc_attr( $columns ); ?>"
	data-layout="<?php echo esc_attr( $layout ); ?>"
	data-suffix="<?php echo esc_attr( $suffix ); ?>"
	data-nyp-id="<?php echo esc_attr( 'nyp-' . WC_Name_Your_Price_Helpers::get_counter(), ); ?>"
	<?php if ( ! empty( $terms_html ) ) : ?>
		aria-describedby="<?php echo esc_attr( 'nyp-suggested-prices-terms-' . WC_Name_Your_Price_Helpers::get_counter() ); ?>"
	<?php endif; ?>
>
	<legend class="screen-reader-text"><?php esc_html_e( 'Suggested amounts', 'wc_name_your_price' ); ?></legend>

	<?php
	$initial_amount = WC_Name_Your_Price_Helpers::get_price_value_attr( $nyp_product, $suffix );
	$default_amount = \Backcourt\NameYourPrice\SuggestedPrices\Feature::get_instance()->get_default_suggested_price( $nyp_product );
	$has_initial    = '' !== $initial_amount && null !== $initial_amount;

	// The suggested prices, then Custom. A suggested price is checked when it matches the current value, or else the default.
	$options     = array();
	$any_checked = false;

	foreach ( $suggested_prices as $i => $suggested_price ) {
		$is_match = $has_initial
			? (float) $suggested_price['price'] === (float) $initial_amount
			: ! is_null( $default_amount ) && (float) $suggested_price['price'] === (float) $default_amount;

		$any_checked = $any_checked || $is_match;

		$options[] = array(
			'id'      => "suggested-price{$suffix}-{$i}",
			'value'   => (string) $suggested_price['price'],
			'label'   => wc_price( $suggested_price['price'] ),
			'checked' => $is_match,
		);
	}

	// Custom is checked when no suggested price is: always for the 'after' layout, otherwise only when there's a current value.
	$options[] = array(
		'id'      => "suggested-price{$suffix}-custom",
		'value'   => 'custom',
		'label'   => esc_html__( 'Custom', 'wc_name_your_price' ),
		'checked' => ! $any_checked && ( 'after' === $layout || $has_initial ),
	);

	foreach ( $options as $option ) :

		/**
		 * Filter wc_nyp_suggested_price_chip_classes
		 *
		 * Add or remove classes on a suggested price's label, ex: the theme's own button or swatch classes.
		 * Removing wc-nyp-suggested-prices__chip removes Name Your Price's chip styles.
		 * Selection changes after the page loads don't update the classes: style the selected price with input[type=radio]:checked + label.
		 *
		 * @since 4.0.1
		 *
		 * @param string[]   $classes    The label's classes.
		 * @param WC_Product $product    The Name Your Price product.
		 * @param string     $value      The suggested price, or 'custom' for the Custom option.
		 * @param bool       $is_checked Whether the price is selected on page load.
		 */
		$chip_classes = (array) apply_filters( 'wc_nyp_suggested_price_chip_classes', array( 'wc-nyp-suggested-prices__chip' ), $nyp_product, $option['value'], $option['checked'] );
		?>

		<div class="wc-nyp-suggested-prices__price<?php echo 'custom' === $option['value'] ? ' wc-nyp-suggested-prices__price--custom' : ''; ?>">
			<input
				aria-hidden="true"
				type="radio"
				id="<?php echo esc_attr( $option['id'] ); ?>"
				name="<?php echo esc_attr( "nyp_suggested_price{$suffix}" ); ?>"
				value="<?php echo esc_attr( $option['value'] ); ?>"
				<?php checked( $option['checked'] ); ?>
			/>

			<label class="<?php echo esc_attr( implode( ' ', array_map( 'sanitize_html_class', $chip_classes ) ) ); ?>" for="<?php echo esc_attr( $option['id'] ); ?>">
				<?php echo wp_kses_post( $option['label'] ); ?>
			</label>
		</div>

	<?php endforeach; ?>

	<?php if ( ! empty( $terms_html ) ) : ?>
		<p id="<?php echo esc_attr( 'nyp-suggested-prices-terms-' . WC_Name_Your_Price_Helpers::get_counter() ); ?>" class="wc-nyp-suggested-prices__terms nyp-terms">
			<?php echo wp_kses_post( $terms_html ); ?>
		</p>
	<?php endif; ?>

</fieldset>


		
