<?php
/**
 * Analytics REST API registration.
 *
 * @package WooCommerce Name Your Price/Features
 * @since   4.0.0
 * @version 4.0.0
 */

namespace Backcourt\NameYourPrice\Analytics;

use Backcourt\NameYourPrice\Traits\Singleton;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * RestApi class.
 */
class RestApi {
	use Singleton;

	/**
	 * Setup hooks.
	 */
	protected function setup() {
		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
	}

	/**
	 * Register REST routes.
	 */
	public function register_rest_routes() {
		$controller = new RestController();
		$controller->register_routes();
	}
}
