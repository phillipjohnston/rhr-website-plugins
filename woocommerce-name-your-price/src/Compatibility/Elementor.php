<?php
/**
 * Elementor Pro Compatibility
 *
 * Elementor Pro's Product Price widget prints the price template wherever the merchant places it, so the suggested
 * price NYP moves above the add to cart form would show twice. Inside its Product Add to Cart widget NYP leaves the
 * price to the merchant's layout.
 *
 * @package  WooCommerce Name Your Price/Compatibility
 * @since    4.0.0
 * @version  4.0.0
 */

namespace Backcourt\NameYourPrice\Compatibility;

use Backcourt\NameYourPrice\Traits\Singleton;

defined( 'ABSPATH' ) || exit;

/**
 * Elementor class
 **/
class Elementor {
	use Singleton;

	/**
	 * The Elementor Pro widget that prints the single product add to cart form.
	 *
	 * @var string
	 */
	const ADD_TO_CART_WIDGET = 'woocommerce-product-add-to-cart';

	/**
	 * Whether the suggested price was unhooked for the widget being rendered.
	 *
	 * @var bool
	 */
	private $removed = false;

	/**
	 * Initialize.
	 */
	protected function setup() {
		add_action( 'elementor/frontend/widget/before_render', array( $this, 'before_render' ) );
		add_action( 'elementor/frontend/widget/after_render', array( $this, 'after_render' ) );
	}

	/**
	 * Don't print the suggested price above the add to cart form in Elementor's add to cart widget.
	 *
	 * @param \Elementor\Widget_Base $widget The widget being rendered.
	 */
	public function before_render( $widget ) {

		if ( self::ADD_TO_CART_WIDGET !== $widget->get_name() ) {
			return;
		}

		$this->removed = (bool) remove_action( 'woocommerce_before_add_to_cart_form', array( WC_Name_Your_Price()->display, 'display_suggested_price' ) );
	}

	/**
	 * Restore the suggested price once the add to cart widget is rendered.
	 *
	 * @param \Elementor\Widget_Base $widget The widget being rendered.
	 */
	public function after_render( $widget ) {

		if ( ! $this->removed || self::ADD_TO_CART_WIDGET !== $widget->get_name() ) {
			return;
		}

		add_action( 'woocommerce_before_add_to_cart_form', array( WC_Name_Your_Price()->display, 'display_suggested_price' ) );
		$this->removed = false;
	}
}
