/**
 * Script for editing the prices in the product data metabox.
 *
 * @package WooCommerce Name Your Price/Admin/Scripts
 */
(function($) {

	var NYPMetabox = {
		priceFields: [
			'._regular_price_field',
			'._sale_price_field',
		],
		addClasstoRegularPrice: function() {
			$( '.options_group.pricing' ).find( this.priceFields.join( ', ' ) ).addClass( 'hide_if_nyp' );
		},
		addClasstoVariablePrice: function() {
			// Only the first .variable_pricing holds the prices. WooCommerce puts the Cost field in a second one, which stays visible.
			$( '.woocommerce_variation' ).each(
				function() {
					$( this ).find( '.variable_pricing' ).first().addClass( 'hide_if_nyp' );
				}
			);
		},
		enableDisableSubscriptionPrice: function( enable ) {
			if ( enable ) {
				$( '#_subscription_price' ).prop( 'disabled', true ).css( 'background', '#CCC' );
			} else {
				$( '#_subscription_price' ).prop( 'disabled', false ).css( 'background', '#FFF' );
			}
		},
		moveNYPmetaFields: function() {
			if ( ! $( '.options_group.show_if_nyp' ).hasClass( 'nyp_moved' ) ) {
				$( '.options_group.show_if_nyp' ).insertBefore( '.options_group.pricing:first' ).addClass( 'nyp_moved' );
			}
		},
		moveNYPvariationFields: function() {
			$( '#variable_product_options .variable_nyp_pricing' ).not( '.nyp_moved' ).each(
				function() {
					$( this ).insertAfter( $( this ).siblings( '.variable_pricing' ).first() ).addClass( 'nyp_moved' );
				}
			);
		},
		showHideNYPelements: function() {
			var product_type = $( 'select#product-type' ).val();
			var is_nyp       = $( '#_nyp' ).prop( 'checked' );

			var is_simple_type   = woocommerce_nyp_metabox.simple_types.indexOf( product_type ) > -1;
			var is_variable_type = woocommerce_nyp_metabox.variable_types.indexOf( product_type ) > -1;

			// Simple types are NYP when the box is checked: swap the price fields for the NYP ones.
			$( '#woocommerce-product-data' ).toggleClass( 'is_nyp', is_nyp && is_simple_type );

			// The NYP tab holds the display settings, which variable types need too: they are NYP per variation, so there is no checkbox.
			$( '#woocommerce-product-data' ).toggleClass( 'nyp_has_tab', ( is_nyp && is_simple_type ) || is_variable_type );

			switch ( true ) {
				case 'subscription' === product_type:
					this.enableDisableSubscriptionPrice( is_nyp );
					break;
				case 'variable-subscription' === product_type:
					this.moveNYPvariationFields();
					this.showHideNYPvariableMeta();
					break;
				case woocommerce_nyp_metabox.variable_types.indexOf( product_type ) > -1:
					this.moveNYPvariationFields();
					this.showHideNYPmetaforVariableProducts();
					break;
			}
		},
		showHideNYPmetaforVariableProducts: function() {

			$( '.variation_is_nyp' ).each(
				function() {
					var product_type = $( 'select#product-type' ).val();
					var is_nyp       = $( this ).prop( 'checked' );
					$( this ).closest( '.woocommerce_variation' ).toggleClass( 'is_nyp', is_nyp && woocommerce_nyp_metabox.variable_types.indexOf( product_type ) > -1 );
				}
			);

		},
		showHideNYPmetaforVariableSubscriptions: function() {

			$( '.variation_is_nyp' ).each(
				function() {
					var $variable_pricing            = $( this ).closest( '.woocommerce_variation' ).find( '.variable_pricing' ).first();
					var $variable_subscription_price = $( this ).closest( '.woocommerce_variation' ).find( '.wc_input_subscription_price' );

					var $nyp_pricing = $( this ).closest( '.woocommerce_variation' ).find( '.variable_nyp_pricing' );

					if ( $( this ).prop( 'checked' ) ) {
							$nyp_pricing.show();
							$variable_subscription_price.prop( 'disabled', true ).css( 'background','#CCC' );
							$variable_pricing.children().not( '.show_if_variable-subscription' ).hide();
					} else {
						$nyp_pricing.hide();
						$variable_subscription_price.prop( 'disabled', false ).css( 'background', '#FFF' );
						$variable_pricing.children().not( '.hide_if_variable-subscription' ).show();
					}

				}
			);

		},
		showHideNYPprices: function( show, restore ) {
			// For simple and sub types we'll want to restore the regular price inputs.
			restore = typeof restore !== 'undefined' ? restore : false;
			if ( show ) {
				$( '.show_if_nyp' ).show();
				$( '.hide_if_nyp' ).hide();
			} else {
				$( '.show_if_nyp' ).hide();
				if ( restore ) {
					$( '.hide_if_nyp' ).show();
				}
			}
		},
		showHideNYPvariableMeta: function() {
			if ( 'variable-subscription' === $( '#product-type' ).val() ) {
				this.showHideNYPmetaforVariableSubscriptions();
			} else {
				this.showHideNYPmetaforVariableProducts();
			}
		}

	}; // End NYPMetabox.

	// Magically move the simple inputs into the same location as the normal pricing section.
	if ( $( '.options_group.pricing' ).length > 0) {
		NYPMetabox.moveNYPmetaFields();
		NYPMetabox.addClasstoRegularPrice();
		NYPMetabox.showHideNYPelements();
	}

	// Adjust the tab and fields when the product type is changed.
	$( 'body' ).on(
		'woocommerce-product-type-change',
		function() {
			NYPMetabox.showHideNYPelements();
		}
	);

	// Adjust the fields when NYP status is changed.
	$( 'input#_nyp' ).on(
		'change',
		function() {
			NYPMetabox.showHideNYPelements();
		}
	);

	// WC 2.4 compat: handle variable products on load.
	$( '#woocommerce-product-data' ).on(
		'woocommerce_variations_loaded',
		function() {
			NYPMetabox.addClasstoVariablePrice();
			NYPMetabox.moveNYPvariationFields();
			NYPMetabox.showHideNYPvariableMeta();
		}
	);

	// When a variation is added.
	$( '#variable_product_options' ).on(
		'woocommerce_variations_added',
		function() {
			NYPMetabox.addClasstoVariablePrice();
			NYPMetabox.moveNYPvariationFields();
			NYPMetabox.showHideNYPvariableMeta();
		}
	);

	// Hide/display variable nyp prices on single nyp checkbox change.
	$( '#variable_product_options' ).on(
		'change',
		'.variation_is_nyp',
		function() {
			NYPMetabox.showHideNYPvariableMeta();
		}
	);

	// Hide/display variable nyp prices on bulk nyp checkbox change.
	$( 'select.variation_actions' ).on(
		'woocommerce_variable_bulk_nyp_toggle',
		function() {
			NYPMetabox.showHideNYPvariableMeta();
		}
	);

	/*
	* Bulk Edit callbacks
	*/
	// WC 2.4+ variation bulk edit handling.
	$( 'select.variation_actions' ).on(
		'variation_suggested_price_ajax_data variation_suggested_price_increase_ajax_data variation_suggested_price_decrease_ajax_data variation_min_price_ajax_data variation_min_price_increase_ajax_data variation_min_price_decrease_ajax_data variation_maximum_price_ajax_data variation_maximum_price_increase_ajax_data variation_maximum_price_decrease_ajax_data',
		function(event, data) {

			var variation_action = $( this ).val();
			var value;

			switch ( variation_action ) {
				case 'variation_suggested_price':
				case 'variation_min_price':
				case 'variation_maximum_price':
					value = window.prompt( woocommerce_nyp_metabox.enter_value );
					// Unformat.
					value = accounting.unformat( value, woocommerce_admin.mon_decimal_point );
					break;
				case 'variation_suggested_price_increase':
				case 'variation_suggested_price_decrease':
				case 'variation_min_price_increase':
				case 'variation_min_price_decrease':
				case 'variation_maximum_price_increase':
				case 'variation_maximum_price_decrease':
					value = window.prompt( woocommerce_nyp_metabox.price_adjust );

					// Is it a percentage change?
					data.percentage = value.indexOf( '%' ) >= 0 ? 'yes' : 'no';

					// Unformat.
					value = accounting.unformat( value, woocommerce_admin.mon_decimal_point );

			}

			if ( null !== value ) {
				data.value = value;
			}
			return data;
		}
	);

})( jQuery ); // End.
