<?php
/**
 * Enum class for the product Types.
 *
 * @package WooCommerce Name Your Price/Enums
 * @since   4.0.0
 * @version 4.0.0
 */

namespace Backcourt\NameYourPrice\Enums;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Types class.
 */
final class Types {

	/**
	 * Supported product types.
	 *
	 * @var array
	 */
	public const SIMPLE_TYPES = array( 'simple', 'subscription', 'bundle', 'composite', 'variation', 'subscription_variation', 'deposit', 'mix-and-match' );

	/**
	 * Supported variable product types.
	 *
	 * @var array
	 */
	public const VARIABLE_TYPES = array( 'variable', 'variable-subscription' );
}
