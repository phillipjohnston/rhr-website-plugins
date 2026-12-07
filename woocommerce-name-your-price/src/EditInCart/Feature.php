<?php
/**
 * Edit in Cart Feature
 *
 * @package WooCommerce Name Your Price/Features
 * @since   4.0.0
 * @version 4.0.0
 */

namespace Backcourt\NameYourPrice\EditInCart;

use Backcourt\NameYourPrice\Traits\Singleton;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * EditInCart feature class.
 */
class Feature {
	use Singleton;

	/**
	 * Limit to a single render.
	 *
	 * @var boolean
	 */
	private $rendered = false;

	/**
	 * Hook in methods.
	 *
	 * @since 4.0.0
	 */
	protected function setup() {

		// Cart display.
		add_filter( 'woocommerce_cart_item_price', array( $this, 'add_edit_link_in_cart' ), 10, 3 );

		// Inline editing needs the Interactivity API (WP 6.5+). Without it, the edit link falls back to the product page.
		if ( ! function_exists( 'wp_interactivity_state' ) ) {
			return;
		}

		// Register scripts.
		add_action( 'wp_enqueue_scripts', array( $this, 'register_scripts' ) );

		// Print the edit form once per page.
		add_filter( 'render_block_woocommerce/cart', array( $this, 'render_edit_form_template_after_block' ) );
		add_filter( 'render_block_woocommerce/mini-cart', array( $this, 'render_edit_form_template_after_block' ) );
		add_action( 'woocommerce_after_cart', array( $this, 'render_edit_form_template' ) );

		// Interactivity API Mini-Cart: add a directive-driven edit button to its cart item template.
		add_filter( 'render_block_woocommerce/mini-cart-products-table-block', array( $this, 'add_edit_button_to_mini_cart' ) );
	}

	/**
	 * Register scripts.
	 *
	 * @since 4.0.0
	 */
	public function register_scripts() {
		$script_path = 'assets/dist/EditInCart/src/view.js';

		WC_Name_Your_Price()->display->nyp_style();
		WC_Name_Your_Price()->display->nyp_scripts();

		$script_asset_path = WC_Name_Your_Price()->plugin_path( '/assets/dist/EditInCart/src/view.asset.php' );
		$script_asset      = file_exists( $script_asset_path )
		? require $script_asset_path
		: array(
			'dependencies' => array( '@wordpress/interactivity' ),
			'version'      => WC_Name_Your_Price()->get_file_version( $script_path ),
		);

		wp_register_script_module(
			'@wc-name-your-price/edit-in-cart',
			WC_Name_Your_Price()->plugin_url( $script_path ),
			$script_asset['dependencies'],
			$script_asset['version']
		);
	}

	/**
	 * Enqueue the edit form assets and initial state.
	 *
	 * @since 4.0.0
	 */
	private function enqueue_assets() {
		wp_enqueue_script_module( '@wc-name-your-price/edit-in-cart' );

		// Price formatting helpers.
		wp_enqueue_script( 'woocommerce-nyp' );

		wp_interactivity_state(
			'wc-name-your-price/edit-in-cart',
			array(
				'storeApiUrl'      => get_rest_url( null, 'wc/store/v1/cart/extensions' ),
				'storeApiNonce'    => wp_create_nonce( 'wc_store_api' ),
				'priceDecimals'    => wc_get_price_decimals(),
				'i18nUpdate'       => __( 'Update', 'wc_name_your_price' ),
				'i18nUpdating'     => __( 'Updating...', 'wc_name_your_price' ),
				'i18nInvalidPrice' => __( 'Please enter a valid amount.', 'wc_name_your_price' ),
				/* translators: %s: the store's decimal separator. */
				'i18nDecimalPrice' => sprintf( __( 'Please use "%s" for decimals.', 'wc_name_your_price' ), wc_get_price_decimal_separator() ),
				'i18nError'        => __( 'There was an error updating the amount. Please try again.', 'wc_name_your_price' ),
				'i18nSaving'       => __( 'Updating amount…', 'wc_name_your_price' ),
				'i18nSaved'        => __( 'Amount updated.', 'wc_name_your_price' ),
				'i18nEnterAmount'  => __( 'Enter new amount', 'wc_name_your_price' ),
				/* translators: %s: product name. */
				'i18nGroupLabel'   => __( 'Edit amount for %s', 'wc_name_your_price' ),
			)
		);
	}

	/**
	 * Update a cart item's NYP price.
	 *
	 * @since 4.0.0
	 *
	 * @param string $cart_item_key The cart item key.
	 * @param float|string $new_price The new price value.
	 * @param array $args Optional arguments.
	 * @throws \Exception If validation fails.
	 * @return bool True on success.
	 */
	public function update_cart_item_price( $cart_item_key, $new_price, $args = array() ) {

		wc_maybe_define_constant( 'WOOCOMMERCE_CART', true );

		$defaults = array(
			'throw_exception' => true,
		);

		$args = wp_parse_args( $args, $defaults );

		// Get cart.
		$cart = WC()->cart;
		if ( ! $cart ) {
			if ( $args['throw_exception'] ) {
				throw new \Exception( esc_html__( 'Cart not available.', 'wc_name_your_price' ) );
			}
			return false;
		}

		// Get cart item.
		$cart_item = isset( $cart->cart_contents[ $cart_item_key ] ) ? $cart->cart_contents[ $cart_item_key ] : null;

		if ( ! $cart_item ) {
			if ( $args['throw_exception'] ) {
				throw new \Exception( esc_html__( 'Cart item does not exist.', 'wc_name_your_price' ) );
			}
			return false;
		}

		// Get product.
		$product = $cart_item['data'] ?? false;

		if ( ! \WC_Name_Your_Price_Helpers::is_nyp( $product ) ) {
			if ( $args['throw_exception'] ) {
				throw new \Exception( esc_html__( 'Product is not a Name Your Price product.', 'wc_name_your_price' ) );
			}
			return false;
		}

		// Editing may be turned off, for the store or for this item.
		if ( ! $this->can_edit_in_cart( $cart_item ) ) {
			if ( $args['throw_exception'] ) {
				throw new \Exception( esc_html__( 'This price cannot be changed in the cart.', 'wc_name_your_price' ) );
			}
			return false;
		}

		// A string is an amount typed in the store's own format, so standardize it. A number is already plain (the
		// dialog sends a JSON number through the Store API); standardize_number() would strip the dot it takes for
		// the thousands separator on a comma-decimal store and turn 10.5 into 105.
		$nyp      = is_string( $new_price ) ? \WC_Name_Your_Price_Helpers::standardize_number( $new_price ) : wc_format_decimal( $new_price );
		$quantity = isset( $cart_item['quantity'] ) ? intval( $cart_item['quantity'] ) : 1;

		// Validate the new price.
		$valid = WC_Name_Your_Price()->cart->validate_price(
			$product,
			$quantity,
			$nyp,
			'',
			array(
				'context'         => 'cart',
				'throw_exception' => $args['throw_exception'],
			)
		);

		if ( ! $valid ) {
			return false;
		}

		// Update cart item data.
		$cart_item        = $cart->cart_contents[ $cart_item_key ];
		$cart_item['nyp'] = $nyp;

		/**
		 * Filter the cart item after the customer has entered a new amount for it, before the price is applied.
		 *
		 * Lets integrations that keep their own data about the entered amount, such as multicurrency plugins, keep it current.
		 *
		 * @since 4.0.0
		 *
		 * @param array  $cart_item     The cart item, with the new `nyp` amount.
		 * @param float  $nyp           The new amount.
		 * @param string $cart_item_key The cart item key.
		 * @return array
		 */
		$cart_item = apply_filters( 'wc_nyp_edited_cart_item', $cart_item, $nyp, $cart_item_key );

		// Update the actual product price in the cart.
		$cart->cart_contents[ $cart_item_key ] = WC_Name_Your_Price()->cart->set_cart_item( $cart_item );

		// Recalculate totals since we modified the price.
		$cart->calculate_totals();

		return true;
	}

	/**
	 * Get Edit URL for cart link
	 *
	 * @since 4.0.0 Moved from WC_Name_Your_Price_Helpers::get_edit_url().
	 *
	 * @param  array  $cart_item
	 * @return  string
	 */
	public function get_edit_url( $cart_item ) {

		$nyp_id = ! empty( $cart_item['variation_id'] ) ? $cart_item['variation_id'] : $cart_item['product_id'];

		$_product = $cart_item['data'];

		$suffix = \WC_Name_Your_Price_Helpers::get_suffix( $nyp_id );

		$edit_in_cart_args = array(
			'update-price'      => $cart_item['key'],
			'nyp_raw' . $suffix => $cart_item['nyp'],
			'_nypnonce'         => wp_create_nonce( 'nyp-nonce' ),
			'quantity'          => $cart_item['quantity'],
		);

		/**
		 * `wc_nyp_edit_in_cart_args` filter
		 *
		 * @since 3.5.0
		 *
		 * @param array $args the args to be appended to the Edit link
		 * @param array $cart_item the cart item data.
		 * @return array
		 */
		$edit_in_cart_args = (array) apply_filters( 'wc_nyp_edit_in_cart_args', $edit_in_cart_args, $cart_item );

		// Get the base product permalink, passing the cart item so variations get their attributes.
		$permalink = $_product->get_permalink( $cart_item );

		// Run the permalink through the core filter to get selections from other plugins (e.g. Product Add-ons).
		$filtered_permalink = apply_filters( 'woocommerce_cart_item_permalink', $permalink, $cart_item, $cart_item['key'] );

		// Fall back to the base permalink if a filter disabled/removed the product link.
		if ( ! $filtered_permalink ) {
			$filtered_permalink = $permalink;
		}

		// Build the final Edit link URL.
		return add_query_arg( $edit_in_cart_args, $filtered_permalink );
	}

	/**
	 * Get Edit amount button text.
	 *
	 * @since 4.0.0
	 *
	 * @param  array $cart_item Cart item array.
	 * @return string
	 */
	public function get_edit_button_text( $cart_item ) {
		$edit_in_cart_text = stripslashes( get_option( 'woocommerce_nyp_button_text_edit', '' ) );

		if ( '' === $edit_in_cart_text ) {
			$edit_in_cart_text = _x( 'Edit amount', 'edit in cart link text', 'wc_name_your_price' );
		}

		/**
		 * Filter "Edit amount" button text.
		 *
		 * @since 4.0.0
		 *
		 * @param string $edit_in_cart_text Edit amount link text.
		 * @param array  $cart_item         {
		 *     Cart item array.
		 *
		 *     @type string     $key  Cart item key.
		 *     @type WC_Product $data Product object.
		 * }
		 */
		return apply_filters( 'wc_nyp_edit_in_cart_text', $edit_in_cart_text, $cart_item );
	}

	/**
	 * Can this cart item's price be edited in the cart?
	 *
	 * @since 4.0.0
	 *
	 * @param  array $cart_item Cart item data.
	 * @return bool
	 */
	public function can_edit_in_cart( $cart_item ) {

		if ( ! isset( $cart_item['nyp'] ) ) {
			return false;
		}

		$show_edit_link = wc_string_to_bool( get_option( 'woocommerce_nyp_edit_in_cart', 'yes' ) === 'yes' );

		/**
		 * Filter whether to show the edit price link in cart.
		 *
		 * @since 4.0.0
		 * @param bool $show_edit_link Whether to show the edit link.
		 * @param array $cart_item Cart item data.
		 * @param string $cart_item_key Cart item key.
		 */
		return (bool) apply_filters( 'wc_nyp_show_edit_link_in_cart', $show_edit_link, $cart_item, $cart_item['key'] ?? '' );
	}

	/**
	 * Accessible name for an edit link, so links to different items can be told apart.
	 *
	 * With the default link text, the name is one translatable sentence ("Edit amount for %s"),
	 * which translators can restructure for their language. When the link text has been customised,
	 * the name starts with that text instead, so it still contains the visible label (WCAG 2.5.3).
	 *
	 * @since 4.0.0
	 *
	 * @param string $text         Visible link text.
	 * @param string $product_name Product name.
	 * @return string
	 */
	public function get_edit_aria_label( $text, $product_name ) {
		$text         = wp_strip_all_tags( $text );
		$product_name = wp_strip_all_tags( $product_name );

		if ( _x( 'Edit amount', 'edit in cart link text', 'wc_name_your_price' ) === $text ) {
			/* translators: %s: product name. */
			$label = sprintf( __( 'Edit amount for %s', 'wc_name_your_price' ), $product_name );
		} else {
			/* translators: 1: visible edit link text, 2: product name. */
			$label = sprintf( _x( '%1$s: %2$s', 'edit in cart accessible link name', 'wc_name_your_price' ), $text, $product_name );
		}

		/**
		 * Filter the accessible name (aria-label) of the edit link.
		 *
		 * Keep the visible link text in the name so speech-input users can activate the link by what they see.
		 *
		 * @since 4.0.0
		 *
		 * @param string $label        Accessible name.
		 * @param string $text         Visible link text.
		 * @param string $product_name Product name.
		 */
		return (string) apply_filters( 'wc_nyp_edit_in_cart_aria_label', $label, $text, $product_name );
	}

	/**
	 * Add edit link to cart items.
	 *
	 * @since 4.0.0
	 *
	 * @param  string $content
	 * @param  array  $cart_item
	 * @param  string $cart_item_key
	 * @return string
	 */
	public function add_edit_link_in_cart( $content, $cart_item, $cart_item_key ) {

		if ( $this->can_edit_in_cart( $cart_item ) ) {

			if ( function_exists( 'is_cart' ) && is_cart() && ! WC_Name_Your_Price()->display->is_cart_widget() ) {

				// Build the Edit link URL.
				$edit_in_cart_link = $this->get_edit_url( $cart_item );
				$edit_in_cart_text = $this->get_edit_button_text( $cart_item );
				$edit_in_cart_aria = $this->get_edit_aria_label( $edit_in_cart_text, $cart_item['data']->get_name() );

				$content .= sprintf(
					'<a class="edit_price_in_cart_text edit_in_cart_text wc-nyp-cart-item__edit-link" href="%1$s" data-nyp="%2$s" data-cart-key="%3$s" data-product-name="%5$s" aria-label="%6$s">
						<small>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false" style="vertical-align: middle;">
								<path d="m19 7-3-3-8.5 8.5-1 4 4-1L19 7Zm-7 11.5H5V20h7v-1.5Z"></path>
							</svg>
							%4$s
						</small>
					</a>',
					esc_url( $edit_in_cart_link ),
					esc_attr( $cart_item['nyp'] ),
					esc_attr( $cart_item_key ),
					$edit_in_cart_text,
					esc_attr( $cart_item['data']->get_name() ),
					esc_attr( $edit_in_cart_aria )
				);
			}
		}

		return $content;
	}

	/**
	 * Add an edit button to the Interactivity API Mini-Cart's cart item template.
	 *
	 * The button reads the cart item through directive bindings, so it needs no link markup
	 * in the short description.
	 *
	 * @since 4.0.0
	 *
	 * @param string $block_content Mini-Cart products table markup.
	 * @return string
	 */
	public function add_edit_button_to_mini_cart( $block_content ) {

		$anchor = '<div class="wc-block-components-product-metadata">';

		if ( false === strpos( $block_content, $anchor ) ) {
			return $block_content;
		}

		ob_start();
		?>
		<?php
		/*
		 * No nested data-wp-interactive: it would lose the item context. The item is read from the
		 * Mini-Cart's own state.cartItem, which WooCommerce uses because the data-wp-each context can be stale.
		 * Directives may reference that store, but scripts may not (it is private), so the values the click
		 * handler needs are bound onto the button as attributes. They are not data-cart-key, which is how the
		 * document click handler recognizes classic and Cart block links.
		 */
		?>
		<button
			type="button"
			hidden
			class="wc-nyp-cart-item__edit-link wc-nyp-mini-cart-item__edit-link components-button wc-block-components-button <?php echo esc_attr( wp_theme_get_element_class_name( 'button' ) ); ?> outlined"
			data-wp-bind--hidden="woocommerce/mini-cart-products-table-block::!state.cartItem.extensions.name_your_price.edit_in_cart"
			data-wp-bind--data-nyp-name="woocommerce/mini-cart-products-table-block::state.cartItem.name"
			data-wp-bind--data-nyp-key="woocommerce/mini-cart-products-table-block::state.cartItem.key"
			data-wp-bind--data-nyp-amount="woocommerce/mini-cart-products-table-block::state.cartItem.extensions.name_your_price.nyp"
			data-wp-bind--data-nyp-minor-unit="woocommerce/mini-cart-products-table-block::state.cartItem.prices.currency_minor_unit"
			data-wp-on--click="wc-name-your-price/edit-in-cart::actions.openFromMiniCart"
		>
			<span class="wc-block-components-button__text" data-wp-text="woocommerce/mini-cart-products-table-block::state.cartItem.extensions.name_your_price.edit_in_cart_text"></span>
			<span class="screen-reader-text">: <span data-wp-text="woocommerce/mini-cart-products-table-block::state.cartItem.name"></span></span>
		</button>
		<?php
		$button = ob_get_clean();

		// Insert into every copy of the item markup (the template and any server-rendered items).
		return str_replace( $anchor, $button . $anchor, $block_content );
	}

	/**
	 * Echo the hidden edit form template.
	 *
	 * @since 4.0.0
	 */
	public function render_edit_form_template() {
		if ( $this->has_rendered() ) {
			return;
		}
		$this->rendered = true;
		$this->enqueue_assets();
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo $this->get_edit_form_template_html();
	}

	/**
	 * Render the hidden edit form template after a block.
	 *
	 * @since 4.0.0
	 *
	 * @param string $block_content
	 * @return string
	 */
	public function render_edit_form_template_after_block( $block_content ) {
		if ( $this->has_rendered() ) {
			return $block_content;
		}
		$this->rendered = true;
		$this->enqueue_assets();
		return $block_content . $this->get_edit_form_template_html();
	}

	/**
	 * Has rendered?
	 *
	 * @since 4.0.0
	 *
	 * @return bool
	 */
	private function has_rendered() {
		return boolval( $this->rendered );
	}

	/**
	 * Render the hidden edit form template.
	 *
	 * The form is hydrated by the Interactivity API and moved next to whichever edit link is clicked.
	 *
	 * @since 4.0.0
	 */
	private function get_edit_form_template_html() {
		$button_class = wp_theme_get_element_class_name( 'button' );
		ob_start();
		?>
			<div class="wc-nyp-edit-in-cart" data-wp-interactive="wc-name-your-price/edit-in-cart" data-wp-on-document--click="actions.handleDocumentClick">
				<?php // Progress and success are announced here. It stays on the page so the text change is read after the form closes. ?>
				<div class="screen-reader-text" role="status" aria-live="polite" aria-atomic="true" data-wp-text="state.status"></div>
				<form
					class="wc-nyp-cart-item__edit-form"
					role="group"
					hidden
					data-wp-bind--aria-label="state.groupLabel"
					data-wp-bind--aria-busy="state.isSaving"
					data-wp-init="callbacks.initForm"
					data-wp-bind--hidden="!state.isOpen"
					data-wp-class--has-error="state.hasError"
					data-wp-on--submit="actions.submit"
					data-wp-on--keydown="actions.handleKeydown"
				>
					<?php // Always on the page, so an error added to it is announced. The notice goes inside: the theme's template in the classic cart, otherwise the banner. ?>
					<div class="wc-nyp-edit-in-cart-dialog__errors" role="alert" aria-atomic="true">
						<?php // Mirrors the Mini-Cart's own notice banner, so WooCommerce's styles apply. Used where there's no native notice area. ?>
					<?php // is-error only while shown: the classic cart's cart.js moves any .is-error in the refreshed cart into its notices. ?>
					<div id="wc-nyp-edit-in-cart-error" class="wc-nyp-edit-in-cart-dialog__error wc-block-components-notice-banner" hidden data-wp-bind--hidden="!state.hasInlineError" data-wp-class--is-error="state.hasInlineError">
						<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path d="M12 3.2c-4.8 0-8.8 3.9-8.8 8.8 0 4.8 3.9 8.8 8.8 8.8 4.8 0 8.8-3.9 8.8-8.8 0-4.8-4-8.8-8.8-8.8zm0 16c-4 0-7.2-3.3-7.2-7.2C4.8 8 8 4.8 12 4.8s7.2 3.3 7.2 7.2c0 4-3.2 7.2-7.2 7.2zM11 17h2v-6h-2v6zm0-8h2V7h-2v2z"></path></svg>
						<div class="wc-block-components-notice-banner__content" data-wp-text="state.inlineError"></div>
					</div>
					</div>
					<input
						type="text"
						name="nyp"
						inputmode="decimal"
						class="wc-nyp-cart-item__price-input"
						aria-label="<?php esc_attr_e( 'Enter new amount', 'wc_name_your_price' ); ?>"
						placeholder="<?php esc_attr_e( 'Enter new amount', 'wc_name_your_price' ); ?>"
						autocomplete="off"
						required
						data-wp-bind--aria-describedby="state.errorId"
						data-wp-bind--aria-invalid="state.hasError"
						data-wp-bind--value="state.price"
						data-wp-bind--readonly="state.isSaving"
						data-wp-on--input="actions.updatePrice"
						data-wp-on--blur="actions.normalizePrice"
						data-wp-watch="callbacks.focusOnOpen"
					/>
					<div class="wc-nyp-cart-item__button-group">
						<button type="submit" class="wc-nyp-cart-item__confirm-button wc-block-components-button button alt <?php echo esc_attr( $button_class ); ?>" data-wp-bind--aria-disabled="state.isSaving">
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false">
								<path d="M16.7 7.1l-6.3 8.5-3.3-2.5-.9 1.2 4.5 3.4L17.9 8z"></path>
							</svg>
							<span class="button-text" data-wp-text="state.submitText"><?php esc_html_e( 'Update', 'wc_name_your_price' ); ?></span>
						</button>
						<button type="button" class="wc-nyp-cart-item__cancel-button wc-block-components-button button <?php echo esc_attr( $button_class ); ?> outlined" data-wp-bind--aria-disabled="state.isSaving" data-wp-on--click="actions.close">
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false">
								<path d="M13 11.8l6.1-6.3-1-1-6.1 6.2-6.1-6.2-1 1 6.1 6.3-6.5 6.7 1 1 6.5-6.6 6.5 6.6 1-1z"></path>
							</svg>
							<span><?php esc_html_e( 'Cancel', 'wc_name_your_price' ); ?></span>
						</button>
					</div>
				</form>
				<?php echo $this->get_classic_error_template_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Classic cart error notice, rendered with the theme's own notices/error.php.
	 *
	 * The script swaps the %%MESSAGE%% placeholder for the error, so it works with whatever markup the theme's template uses.
	 *
	 * @since 4.0.0
	 *
	 * @return string
	 */
	private function get_classic_error_template_html() {
		ob_start();
		wc_get_template(
			'notices/error.php',
			array(
				'notices' => array(
					array(
						'notice' => '%%MESSAGE%%',
						'data'   => array(),
					),
				),
			)
		);
		return '<template id="wc-nyp-classic-error-template">' . ob_get_clean() . '</template>';
	}
}
