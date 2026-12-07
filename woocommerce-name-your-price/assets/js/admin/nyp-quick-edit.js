/**
 * Script for editing prices in the quick edit.
 *
 * @package WooCommerce Name Your Price/Admin/Scripts
 */

/*global inlineEditPost */
jQuery(
	function( $ ) {
		$( '#the-list' ).on(
			'click',
			'.editinline',
			function() {

				// Get the post ID.
				var post_id = inlineEditPost.getId( this );

				// Find the hidden NYP data.
				var $nyp_inline_data = $( '#nyp_inline_' + post_id );
				var $wc_inline_data  = $( '#woocommerce_inline_' + post_id );

				// Conditional display.
				var product_type = $wc_inline_data.find( '.product_type' ).text();

				// Quit if unsupported product type.
				if ( false === $.inArray( product_type, wc_nyp_quick_edit_params.supported_types ) ) {
					return false;
				}

				// Move NYP fields to the top.
				var price_fields = $( '.inline-edit-row' ).find( '.price_fields' ).first();
				var nyp_fields   = $( '.inline-edit-row' ).find( '#nyp-fields' ).first();

				if ( ! nyp_fields.hasClass( 'moved' ) ) {
					nyp_fields.detach(); // Use detach to keep data and events intact.
					price_fields.before(nyp_fields);
					nyp_fields.addClass('moved');
				}
			
				// Get nyp status, suggested and minimum price variables, and whether to display for this product type (only simple and subs).
				var nyp                  = $nyp_inline_data.find( '.nyp' ).text();
				var suggested_price      = $nyp_inline_data.find( '.suggested_price' ).text();
				var min_price            = $nyp_inline_data.find( '.min_price' ).text();
				var max_price            = $nyp_inline_data.find( '.max_price' ).text();
				var is_nyp_allowed       = $nyp_inline_data.find( '.is_nyp_allowed' ).text();
				var hide_minimum         = $nyp_inline_data.find( '.is_minimum_hidden' ).text();
				var has_suggested_prices = $nyp_inline_data.find( '.has_suggested_prices' ).text();

				// Set price inputs.
				$( 'input[name="_suggested_price"]', '.inline-edit-row' ).val( suggested_price );

				// A list of suggested prices can only be edited on the product screen, so show its default read-only.
				$( 'input[name="_suggested_price"]', '.inline-edit-row' ).prop( 'readonly', 'yes' === has_suggested_prices );
				$( '.nyp-suggested-prices-note', '.inline-edit-row' ).toggle( 'yes' === has_suggested_prices );
				$( 'input[name="_min_price"]', '.inline-edit-row' ).val( min_price );
				$( 'input[name="_maximum_price"]', '.inline-edit-row' ).val( max_price );

				// Set remaining inputs.
				if ( 'yes' === hide_minimum ) {
					$( 'input[name="_hide_nyp_minimum"]', '.inline-edit-row' ).attr( 'checked', 'checked' );
				}

				// Remove NYP Conditional fields when not permitted.
				if ( 'no' === is_nyp_allowed ) {
					$( '.inline-edit-row' ).find( '#nyp-fields' ).remove();
				}

				// If NYP show suggested and min inputs.
				if ( 'yes' === nyp ) {
					$( 'input[name="_nyp"]', '.inline-edit-row' ).attr( 'checked', 'checked' );
					$( '.show_if_nyp', '.inline-edit-row' ).show();
					$( '.price_fields input' ).attr( 'disabled', true );
				} else {
					$( '.show_if_nyp', '.inline-edit-row' ).hide();
					$( '.price_fields input' ).attr( 'disabled', false );
				}

				// Hide minimum checkbox status.
				if ( 'yes' === hide_minimum ) {
					$( 'input[name="_hide_nyp_minimum"]', '.inline-edit-row' ).attr( 'checked', 'checked' );
				}

				return false;

			}
		);

		// Toggle display of suggested and min prices based on NYP checkbox.
		$( '#the-list' ).on(
			'change',
			'.inline-edit-row input[name="_nyp"]',
			function() {

				if ( $( this ).is( ':checked' ) ) {
					$( '.show_if_nyp', '.inline-edit-row' ).show();
					$( '.price_fields' ).hide();
					$( '.price_fields input' ).attr( 'disabled', true );
				} else {
					$( '.show_if_nyp', '.inline-edit-row' ).hide();
					$( '.price_fields' ).show();
					$( '.price_fields input' ).attr( 'disabled', false );
				}

			}
		);

	}
);
