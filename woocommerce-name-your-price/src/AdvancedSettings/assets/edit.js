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
