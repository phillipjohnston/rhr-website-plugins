( function( $ ) {
	'use strict';

	/**
	 * Suggested Prices Integration.
	 *
	 * @param {Object} nypForm The Name Your Price form script object.
	 */
	function WC_NYP_Suggested_Prices_Integration( nypForm ) {
		var self  = this;
		this.form = nypForm;

		/**
		 * Initialize integration events.
		 */
		this.integrate = function() {

			// Listen for focus/input on price text field to auto-select custom radio option.
			$( document ).off( 'focus.nyp-suggested-prices input.nyp-suggested-prices', '.nyp .nyp-input' )
				.on( 'focus.nyp-suggested-prices input.nyp-suggested-prices', '.nyp .nyp-input', self.onInputFocus.bind( self ) );

			// Listen for change on suggested price radio buttons.
			$( document ).off( 'change.nyp-suggested-prices', '.wc-nyp-suggested-prices input[type=radio]' )
				.on( 'change.nyp-suggested-prices', '.wc-nyp-suggested-prices input[type=radio]', self.onSuggestedPriceChange.bind( self ) );

			$( '.wc-nyp-suggested-prices input[type=radio]:checked' ).each( function() {
				$( this ).trigger( 'change', [ true ] );
			} );

		};

		/**
		 * Handle focus / input event on custom price input field.
		 *
		 * @param {Event} event The focus or input event.
		 */
		this.onInputFocus = function( event ) {
			var $input = $( event.target );
			var $nyp   = $input.closest( '.nyp' );
			var id     = $nyp.data( 'nypId' );

			if ( ! id ) {
				return;
			}

			var $container = $( '.wc-nyp-suggested-prices[data-nyp-id="' + id + '"]' );

			if ( ! $container.length ) {
				return;
			}

			var $customRadio = $container.find( 'input[type=radio][value="custom"]' );

			if ( $customRadio.length && ! $customRadio.prop( 'checked' ) ) {
				$customRadio.prop( 'checked', true ).trigger( 'change' );
			}
		};

		/**
		 * Handle suggested price change event.
		 *
		 * @param {Event}   event     The change event.
		 * @param {boolean} isInitial Whether this is the initial setup call.
		 */
		this.onSuggestedPriceChange = function( event, isInitial ) {

			var $radio     = $( event.target );
			var $container = $radio.closest( '.wc-nyp-suggested-prices' );

			if ( ! $container ) {
				return;
			}

			var id = $container.data('nypId');

			if ( ! id ) {
				return;
			}

			var $nyp = $( '.nyp[data-nyp-id="' + id + '"]' );

			if ( ! $nyp.length ) {
				return;
			}

			var nyp = $nyp.wc_nyp_get_script_object();

			if ( 'object' !== typeof nyp ) {
				return;
			}

			var rawVal   = $radio.val();
			var isCustom = 'custom' === rawVal;

			$nyp.attr( 'data-custom_checked', isCustom ? 'yes' : 'no' );

			if ( isCustom ) {
				nyp.$error.slideUp();
				nyp.$el.removeClass( 'nyp-error' );
				nyp.resetMessages();

				if ( ! isInitial ) {
					nyp.$price_input.val( '' );

					if ( 'before' === $container.data( 'layout' ) ) {
						nyp.$el.slideDown( 200, function() {
							nyp.$price_input.trigger( 'focus' );
						} );
					} else {
						nyp.$price_input.trigger( 'focus' );
					}
				}
			} else {
				// The button's value is a plain decimal with a dot, not in the store's format.
				var selectedValue = parseFloat( rawVal );
				var formattedVal  = wc_nyp_format_price( selectedValue );

				if ( ! isInitial && 'before' === $container.data( 'layout' ) ) {
					nyp.$el.slideUp( 200, function() {
						nyp.$price_input.val( formattedVal ).trigger( 'change' );
						nyp.$el.trigger( 'wc-nyp-update', [ { nyp: selectedValue, hide_error: true } ] );
					} );
				} else {
					if ( 'before' === $container.data( 'layout' ) ) {
						nyp.$el.hide();
					}
					nyp.$price_input.val( formattedVal ).trigger( 'change' );
					nyp.$el.trigger( 'wc-nyp-update', [ { nyp: selectedValue, hide_error: true } ] );
				}
			}
		};

		// Lights on.
		this.integrate();
	}

	$( document ).on( 'wc-nyp-initialized', function( e, nypForm ) {
		new WC_NYP_Suggested_Prices_Integration( nypForm );
	} );

} )( jQuery );

