<?php
/**
 * WooCommerce Name Your Price: Store API prices note.
 *
 * Tells the store owner that something sends prices to the Store API, which takes them in the smallest unit of the currency since 4.0.0.
 *
 * @since   4.0.0
 * @version 4.0.0
 *
 * @package WooCommerce Name Your Price/Admin/Notes
 */

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Admin\Notes\Note;
use Automattic\WooCommerce\Admin\Notes\NoteTraits;

/**
 * Store API prices note.
 */
class WC_NYP_Notes_Store_API_Prices {
	/**
	 * Note traits.
	 */
	use NoteTraits;

	/**
	 * Name of the note for use in the database.
	 */
	const NOTE_NAME = 'wc-nyp-store-api-prices';

	/**
	 * Option that is 'watch' on a store updated from 3.x, until a Store API request sends a price.
	 */
	const WATCH_OPTION = 'wc_nyp_watch_store_api_prices';

	/**
	 * Watch for prices sent to the Store API. Only stores updated from 3.x can have a client that sends the old units.
	 */
	public static function watch() {
		update_option( self::WATCH_OPTION, 'watch' );
	}

	/**
	 * Add the note the first time a Store API request sends a price, on a store that's watching for one.
	 */
	public static function price_sent() {
		if ( 'watch' !== get_option( self::WATCH_OPTION ) ) {
			return;
		}

		delete_option( self::WATCH_OPTION );

		if ( ! class_exists( Note::class ) ) {
			return;
		}

		try {
			self::possibly_add_note();
		} catch ( \Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
			// Notes are unavailable, so there is nowhere to show it.
		}
	}

	/**
	 * Get the note.
	 *
	 * @return Note
	 */
	public static function get_note() {

		$decimals = wc_get_price_decimals();
		$example  = $decimals > 0 ? 7.5 : 7;

		// If you're updating the following please use sprintf to separate HTML tags.
		// https://github.com/woocommerce/woocommerce-admin/pull/6617#discussion_r596889685.
		$content_lines = array(
			sprintf(
				// translators: %1$s is a price in the smallest unit of the currency, such as 750. %2$s is that price as the store formats it, such as 7.50.
				esc_html__( 'Something on your store, such as a headless storefront or an app, adds Name Your Price products to the cart through the Store API. Since Name Your Price 4.0.0, the Store API takes the price in the smallest unit of the currency: %1$s for %2$s. If it still sends %2$s, adding to the cart fails. Please ask whoever built it to check.', 'wc_name_your_price' ),
				(int) round( $example * pow( 10, $decimals ) ),
				esc_html( wc_format_localized_price( wc_format_decimal( $example, $decimals ) ) )
			),
		);

		$additional_data = array(
			'role' => 'administrator',
		);

		$note = new Note();
		$note->set_title( esc_html__( 'Check your Store API integration for Name Your Price', 'wc_name_your_price' ) );
		$note->set_content( implode( '', $content_lines ) );
		$note->set_content_data( (object) $additional_data );
		$note->set_type( Note::E_WC_ADMIN_NOTE_UPDATE );
		$note->set_name( self::NOTE_NAME );
		$note->set_source( 'woocommerce-name-your-price' );
		$note->add_action( 'wc-nyp-store-api-docs', esc_html__( 'Read the Store API docs', 'wc_name_your_price' ), 'https://woocommerce.com/document/name-your-price/developers/store-api/' );

		return $note;
	}
}
