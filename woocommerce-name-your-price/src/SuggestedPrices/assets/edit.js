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
