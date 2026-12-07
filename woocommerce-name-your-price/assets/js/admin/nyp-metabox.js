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


/**
 * Advanced Settings admin metabox interactions.
 *
 * @package WooCommerce Name Your Price/Admin/Scripts
 */
jQuery( document ).ready( function( $ ) {
	var $panel = $( '#nyp_advanced_product_data' );

	// Switch between the Prices and Display sub-panels inside the Name Your Price tab.
	function showNYPSubpanel( target ) {
		$panel.find( '.nyp-advanced-nav a' ).removeClass( 'active' ).filter( '[data-target="' + target + '"]' ).addClass( 'active' );
		$panel.find( '.nyp-subpanel-prices' ).toggleClass( 'hidden', 'display' === target ).toggle( 'display' !== target );
		$panel.find( '.nyp-subpanel-display' ).toggleClass( 'hidden', 'display' !== target ).toggle( 'display' === target );
	}

	function toggleNYPSidebarTab() {
		var strings = ( typeof woocommerce_nyp_metabox !== 'undefined' ) ? woocommerce_nyp_metabox : {},
			product_type = $( 'select#product-type' ).val() || 'simple',
			isNYP = $( '#_nyp' ).is( ':checked' ),
			simpleTypes = strings.simple_types || [ 'simple', 'subscription', 'bundle', 'composite', 'deposit', 'mix-and-match' ],
			variableTypes = strings.variable_types || [ 'variable', 'variable-subscription' ],
			isSimple = simpleTypes.indexOf( product_type ) > -1,
			isVariable = variableTypes.indexOf( product_type ) > -1,
			$nypTab = $( 'ul.wc-tabs li.nyp_advanced_options, ul.wc-tabs li.nyp_advanced_tab, ul.product_data_tabs li.nyp_advanced_options, ul.product_data_tabs li.nyp_advanced_tab' ),
			$pricesTab = $panel.find( '.nyp-advanced-nav .nyp-tab-prices' );

		// Variable types are NYP per variation: the parent has no checkbox and no prices of its own,
		// but the Display overrides are saved on the parent and the variations inherit them.
		// So the tab shows for variable types with the Display sub-panel only.
		$panel.toggleClass( 'nyp-variable-type', isVariable );
		$pricesTab.toggle( ! isVariable );
		if ( isVariable && $pricesTab.find( 'a' ).hasClass( 'active' ) ) {
			showNYPSubpanel( 'display' );
		}

		if ( ( isNYP && isSimple ) || isVariable ) {
			$nypTab.show();
		} else {
			if ( $nypTab.hasClass( 'active' ) ) {
				$( 'ul.wc-tabs li.general_options a, ul.product_data_tabs li.general_options a' ).first().trigger( 'click' );
			}
			$nypTab.hide();
		}
	}

	// Sub-tab toggling inside NYP panel (#nyp_advanced_product_data).
	$panel.on( 'click', '.nyp-advanced-nav a', function( e ) {
		e.preventDefault();
		showNYPSubpanel( $( this ).data( 'target' ) );
	} );

	$( '#woocommerce-product-data' ).on( 'change', '#_nyp, select#product-type', toggleNYPSidebarTab );
	toggleNYPSidebarTab();
} );


/* global woocommerce_nyp_metabox, wp, accounting */
(function($) {
	/**
	 * Suggested Prices Metabox controller.
	 */
	var SuggestedPricesMetabox = {
		init: function() {
			$( '.wc-nyp-suggested-prices-editor' ).each( function() {
				SuggestedPricesMetabox.initEditor( $( this ) );
			} );
		},

		/**
		 * Set up one editor. Besides the store currency's, there may be one for each currency with its own prices.
		 *
		 * @param {jQuery} $editor The editor container.
		 */
		initEditor: function( $editor ) {
			var $fieldset = $editor.find( '.wc_nyp_suggested_prices' );
			if ( ! $fieldset.length ) {
				return;
			}

			var config = $.extend( {}, typeof woocommerce_nyp_metabox !== 'undefined' ? woocommerce_nyp_metabox : {} );
			if ( $editor.data( 'currency-symbol' ) ) {
				config.currency_format_symbol = $editor.data( 'currency-symbol' );
			}
			var $textarea = $editor.find( '.wc_nyp_suggested_prices_data' );
			var $addInput = $editor.find( '.wc_nyp_add_suggested_price' );
			var $addButton = $editor.find( '.wc_nyp_add_suggested_prices_field .add_prompt' );
			var minInput = $editor.data( 'min-input' ) || '#_min_price';
			var maxInput = $editor.data( 'max-input' ) || '#_maximum_price';
			var template = wp.template( 'nyp-suggested-price' );

			var amounts = [];
			try {
				amounts = JSON.parse( $textarea.val() || '[]' );
			} catch( e ) {
				amounts = [];
			}

			function updateData() {
				$textarea.val( JSON.stringify( amounts ) );
			}

			function formatPrice( price ) {
				var currency_format = config.currency_format || '%s%v';
				var formatted = accounting.formatMoney( price, {
					symbol : config.currency_format_symbol || '$',
					decimal : config.currency_format_decimal_sep || '.',
					thousand: config.currency_format_thousand_sep || ',',
					precision : parseInt( config.currency_format_num_decimals || '2' ),
					format: currency_format
				} ).trim();

				if ( config.trim_zeroes ) {
					var regex = new RegExp('\\' + config.currency_format_decimal_sep + '0+$', 'i');
					formatted = formatted.replace( regex, '' );
				}
				return formatted;
			}

			function unformatPrice( price ) {
				return Math.abs( parseFloat( accounting.unformat( price, config.currency_format_decimal_sep ) ) );
			}

			var $wrapper = $editor.find( '.wc_nyp_suggested_prices_wrapper' );

			function render() {
				$fieldset.empty();

				// Only show the table once there is a price to list.
				$wrapper.toggle( amounts.length > 0 );

				if ( ! amounts.length ) {
					return;
				}

				// A single price is always the default, as it's saved, so its star can't be toggled off.
				var isSingle = 1 === amounts.length;
				if ( isSingle && true !== amounts[0].default ) {
					amounts[0].default = true;
					updateData();
				}

				$.each( amounts, function( index, item ) {
					var isDefault = item.default === true || item.default === 'true' || item.default === 'yes' || item.default === 1;
					var formatted = formatPrice( item.price );

					var html = template({
						price: item.price,
						default: isDefault,
						locked: isSingle,
						formatted_price: formatted
					});

					var $el = $( html );
					$el.data( 'amount-data', item );
					$fieldset.append( $el );
				} );

				// Enable sortable ordering
				$fieldset.sortable({
					items: '.wc-nyp-suggested-price-row',
					handle: '.move',
					cursor: 'move',
					axis: 'y',
					scrollSensitivity: 40,
					forcePlaceholderSize: true,
					helper: 'clone',
					opacity: 0.65,
					placeholder: 'ui-sortable-placeholder',
					stop: function() {
						var newAmounts = [];
						$fieldset.find('.wc-nyp-suggested-price-row').each(function() {
							newAmounts.push( $(this).data('amount-data') );
						});
						amounts = newAmounts;
						updateData();
					}
				});
			}

			render();

			function addAmount() {
				var valStr = $addInput.val().trim();
				if ( ! valStr ) {
					return;
				}

				// Validate the raw number before unformatPrice() drops the sign, so "-5" is refused rather than added as 5.
				var val = parseFloat( accounting.unformat( valStr, config.currency_format_decimal_sep ) );
				if ( isNaN( val ) || val <= 0 ) {
					window.alert( config.i18n_invalid_price_error );
					$addInput.trigger( 'focus' ).trigger( 'select' );
					return;
				}

				var min = unformatPrice( $( minInput ).val() || '' );
				var max = unformatPrice( $( maxInput ).val() || '' );

				var isDuplicate = false;
				$.each( amounts, function( i, item ) {
					if ( parseFloat( item.price ) === val ) {
						isDuplicate = true;
						return false;
					}
				} );

				if ( isDuplicate ) {
					window.alert( config.i18n_duplicate_error );
					return;
				}

				if ( ! isNaN( min ) && min > 0 && val < min ) {
					window.alert( config.i18n_minimum_error );
					return;
				}

				if ( ! isNaN( max ) && max > 0 && val > max ) {
					window.alert( config.i18n_maximum_error );
					return;
				}

				amounts.push({
					price: String( val ),
					default: false
				});

				$addInput.val('');
				updateData();
				render();
			}

			$addButton.on( 'click', addAmount );
			$addInput.on( 'keypress', function( e ) {
				if ( e.which === 13 ) {
					e.preventDefault();
					addAmount();
				}
			} );

			$fieldset.on( 'click', '.wc-nyp-default-toggle', function( e ) {
				e.preventDefault();
				if ( 'true' === $( this ).attr( 'aria-disabled' ) ) {
					return;
				}
				var $row = $(this).closest('.wc-nyp-suggested-price-row');
				var rowData = $row.data('amount-data');
				var isCurrentlyDefault = rowData.default === true || rowData.default === 'true' || rowData.default === 'yes' || rowData.default === 1;

				$.each( amounts, function( i, item ) {
					item.default = false;
				} );

				if ( ! isCurrentlyDefault ) {
					rowData.default = true;
				}

				updateData();
				render();
			} );

			$fieldset.on( 'click', '.wc-nyp-remove-price', function( e ) {
				e.preventDefault();
				if ( window.confirm( config.i18n_remove_price ) ) {
					var $row = $(this).closest('.wc-nyp-suggested-price-row');
					var rowData = $row.data('amount-data');

					amounts = $.grep( amounts, function( item ) {
						return parseFloat( item.price ) !== parseFloat( rowData.price );
					} );

					updateData();
					render();
				}
			} );
		}
	};

	SuggestedPricesMetabox.init();

})( jQuery );
