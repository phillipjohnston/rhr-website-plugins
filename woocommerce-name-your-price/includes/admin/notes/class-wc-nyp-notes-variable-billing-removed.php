<?php
/**
 * WooCommerce Name Your Price: Variable billing periods removed note.
 *
 * Tells the store owner which subscriptions no longer let customers choose their billing period, and what they're billed at now.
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
 * Variable billing periods removed note.
 */
class WC_NYP_Notes_Variable_Billing_Removed {
	/**
	 * Note traits.
	 */
	use NoteTraits;

	/**
	 * Name of the note for use in the database.
	 */
	const NOTE_NAME = 'wc-nyp-variable-billing-removed';

	/**
	 * Most products to name in the note.
	 */
	const MAX_LISTED = 10;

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
	 * Get the IDs of the products that were updated.
	 *
	 * @return int[]
	 */
	public static function get_product_ids() {
		$product_ids = get_option( 'wc_nyp_variable_billing_removed', array() );
		return is_array( $product_ids ) ? array_map( 'intval', $product_ids ) : array();
	}

	/**
	 * Get the note.
	 *
	 * @return Note
	 */
	public static function get_note() {

		$product_ids = self::get_product_ids();

		$names = array();
		foreach ( array_slice( $product_ids, 0, self::MAX_LISTED ) as $product_id ) {
			$names[] = sprintf( '<a href="%s">%s</a>', esc_url( admin_url( 'post.php?post=' . $product_id . '&action=edit' ) ), esc_html( get_the_title( $product_id ) ) );
		}

		$more = count( $product_ids ) - count( $names );
		if ( $more > 0 ) {
			// Translators: %d is the number of products not named.
			$names[] = esc_html( sprintf( _n( 'and %d more', 'and %d more', $more, 'wc_name_your_price' ), $more ) );
		}

		// If you're updating the following please use sprintf to separate HTML tags.
		// https://github.com/woocommerce/woocommerce-admin/pull/6617#discussion_r596889685.
		$content_lines = array(
			esc_html__( 'Name Your Price no longer lets customers choose how often a subscription bills. These subscriptions now bill at their minimum billing period, and existing subscribers keep the period they chose:', 'wc_name_your_price' ) . ' ',
			implode( ', ', $names ) . '.<br/><br/>',
			esc_html__( 'To let customers choose how often they pay, add several subscription plans to the product.', 'wc_name_your_price' ),
		);

		$additional_data = array(
			'role' => 'administrator',
		);

		$review_url = 1 === count( $product_ids ) ? admin_url( 'post.php?post=' . $product_ids[0] . '&action=edit' ) : admin_url( 'edit.php?post_type=product&product_type=subscription' );

		$note = new Note();
		$note->set_title( esc_html__( 'Variable billing periods were removed', 'wc_name_your_price' ) );
		$note->set_content( implode( '', $content_lines ) );
		$note->set_content_data( (object) $additional_data );
		$note->set_type( Note::E_WC_ADMIN_NOTE_UPDATE );
		$note->set_name( self::NOTE_NAME );
		$note->set_source( 'woocommerce-name-your-price' );
		$note->add_action( 'wc-nyp-review-variable-billing', esc_html__( 'Review products', 'wc_name_your_price' ), $review_url, Note::E_WC_ADMIN_NOTE_ACTIONED, true );

		return $note;
	}
}
