<?php
/**
 * WooCommerce Name Your Price: Suggested prices migrated note.
 *
 * Asks the store owner to remove the Suggested Amounts mini-extension, and to review the products whose amounts were moved into Suggested Prices.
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
 * Suggested prices migrated note.
 */
class WC_NYP_Notes_Suggested_Prices_Migrated {
	/**
	 * Note traits.
	 */
	use NoteTraits;

	/**
	 * Name of the note for use in the database.
	 */
	const NOTE_NAME = 'wc-nyp-suggested-prices-migrated';

	/**
	 * Add the note, if WooCommerce Admin's notes are available. Safe to call more than once.
	 */
	public static function add() {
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

		// If you're updating the following please use sprintf to separate HTML tags.
		// https://github.com/woocommerce/woocommerce-admin/pull/6617#discussion_r596889685.
		$content_lines = array(
			esc_html__( 'You can deactivate and delete the Suggested Amounts mini-extension. You can now choose a default for each product\'s suggested prices, so please review your products.', 'wc_name_your_price' ),
		);

		$additional_data = array(
			'role' => 'administrator',
		);

		$note = new Note();
		$note->set_title( esc_html__( 'Suggested Amounts is now part of Name Your Price', 'wc_name_your_price' ) );
		$note->set_content( implode( '', $content_lines ) );
		$note->set_content_data( (object) $additional_data );
		$note->set_type( Note::E_WC_ADMIN_NOTE_UPDATE );
		$note->set_name( self::NOTE_NAME );
		$note->set_source( 'woocommerce-name-your-price' );
		$note->add_action( 'wc-nyp-review-suggested-prices', esc_html__( 'Review products', 'wc_name_your_price' ), admin_url( 'edit.php?post_type=product&product_type=name-your-price' ), Note::E_WC_ADMIN_NOTE_ACTIONED, true );
		// Kept unactioned, so the note stays to ask for the review after a visit to the plugins page.
		// The search filters the plugins list down to the mini-extension.
		$note->add_action( 'wc-nyp-manage-plugins', esc_html__( 'Manage plugins', 'wc_name_your_price' ), admin_url( 'plugins.php?s=' . rawurlencode( 'Suggested Amounts' ) ), Note::E_WC_ADMIN_NOTE_UNACTIONED );

		return $note;
	}
}
