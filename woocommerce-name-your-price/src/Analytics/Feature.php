<?php
/**
 * Analytics feature coordinator.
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
 * Analytics feature class.
 */
class Feature {
	use Singleton;

	/**
	 * Hook in sub-modules.
	 *
	 * @since 4.0.0
	 */
	protected function setup() {
		Sync::init();
		Admin::init();
		Order::init();
		RestApi::init();
		Backfill::init();

		add_filter( 'woocommerce_data_stores', array( $this, 'register_data_stores' ) );
	}

	/**
	 * Register NYP Analytics data stores.
	 *
	 * @param array $data_stores
	 * @return array
	 */
	public function register_data_stores( $data_stores ) {
		$data_stores['reports-nyp'] = 'Backcourt\NameYourPrice\Analytics\DataStore';
		return $data_stores;
	}
}
