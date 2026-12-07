<?php
/**
 * Singleton trait to handle getting instances of classes.
 *
 * @package WooCommerce Name Your Price
 */

namespace Backcourt\NameYourPrice\Traits;

defined( 'ABSPATH' ) || exit;

/**
 * Singleton trait.
 *
 * @since 4.0.0
 * @version 4.0.0
 */
trait Singleton {
	/**
	 * Hold the single instance.
	 *
	 * @var static
	 */
	protected static $instance;

	/**
	 * Public static entry point.
	 */
	final public static function init() {
		return self::get_instance();
	}

	/**
	 * Get single instance.
	 */
	final public static function get_instance() {
		return isset( static::$instance )
			? static::$instance
			: static::$instance = new static();
	}
	/**
	 * Class constructor
	 */
	final protected function __construct() {
		$this->setup();
	}

	/**
	 * Auto run setup on class generation.
	 */
	protected function setup() {}

	/**
	 * Cloning is forbidden.
	 */
	final public function __clone() {
		_doing_it_wrong( __METHOD__, esc_html__( 'Cloning this object is forbidden.', 'wc_name_your_price' ), '4.0.0' );
	}

	/**
	 * Unserializing instances of this class is forbidden.
	 */
	final public function __wakeup() {
		_doing_it_wrong( __METHOD__, esc_html__( 'Unserializing instances of this class is forbidden.', 'wc_name_your_price' ), '4.0.0' );
	}
}
