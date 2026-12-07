<?php
/**
 * Advanced Settings admin hooks.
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
 * Admin class.
 */
class Admin {
	use Singleton;

	/**
	 * Initialize admin hooks.
	 */
	protected function setup() {
		add_action( 'wc_nyp_options_panel_before_pricing', array( $this, 'render_subnav_tabs' ) );
		add_action( 'wc_nyp_options_panel_after_pricing', array( $this, 'render_display_subpanel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save_product_meta' ) );
	}

	/**
	 * Render sub-navigation tabs inside NYP panel.
	 */
	public function render_subnav_tabs() {
		?>
		<ul class="nyp-advanced-nav">
			<li class="nyp-tab-prices"><a class="active" data-target="prices"><?php esc_html_e( 'Prices', 'wc_name_your_price' ); ?></a></li>
			<li class="nyp-tab-display"><a data-target="display"><?php esc_html_e( 'Display', 'wc_name_your_price' ); ?></a></li>
		</ul>
		<?php
	}

	/**
	 * Render Display subpanel inside NYP panel.
	 *
	 * @param \WC_Product $product_object Product object.
	 */
	public function render_display_subpanel( $product_object ) {
		?>
		<div class="nyp-subpanel nyp-subpanel-display options_group hidden">
			<?php
			foreach ( Feature::get_fields() as $key => $field ) {
				$args = array(
					'id'    => 'wc_nyp_' . $key,
					'class' => 'short',
					'label' => esc_html( $field['label'] ),
					'value' => $product_object->get_meta( '_wc_nyp_' . $key, true ),
					'wrapper_class' => 'form-row form-row-first',
				);

				if ( ! empty( $field['description'] ) ) {
					$args['desc_tip']    = 'true';
					$args['description'] = esc_html( $field['description'] );
				}

				if ( 'boolean' === $field['type'] ) {
					unset( $args['class'] );
					woocommerce_wp_checkbox( $args );
					continue;
				}

				$global_setting      = ! empty( $field['option'] ) ? get_option( $field['option'] ) : '';
				$args['placeholder'] = ! empty( $global_setting ) ? stripslashes( $global_setting ) : ( $field['default'] ?? '' );

				woocommerce_wp_text_input( $args );
			}
			?>
		</div>
		<?php
	}

	/**
	 * Save extra meta info.
	 *
	 * @param \WC_Product $product Product object.
	 */
	public function save_product_meta( $product ) {
		foreach ( Feature::get_fields() as $key => $field ) {
			$field_id = 'wc_nyp_' . $key;

			if ( 'boolean' === $field['type'] ) {

				// phpcs:ignore WordPress.Security.NonceVerification.Missing
				$value = isset( $_POST[ $field_id ] ) ? 'yes' : 'no';

			} else {

				// phpcs:ignore WordPress.Security.NonceVerification.Missing
				if ( ! isset( $_POST[ $field_id ] ) ) {
					continue;
				}

				// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized in set_field_value().
				$value = wp_unslash( $_POST[ $field_id ] );
			}

			Feature::set_field_value( $product, $key, $field['type'], $value );
		}
	}
}
