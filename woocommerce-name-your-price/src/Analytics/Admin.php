<?php
/**
 * Analytics admin page and script integration.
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
 * Admin class.
 */
class Admin {
	use Singleton;

	/**
	 * Setup hooks.
	 */
	protected function setup() {
		add_filter( 'woocommerce_analytics_report_menu_items', array( $this, 'add_report_menu_item' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'register_script' ) );
		add_filter( 'woocommerce_admin_rest_controllers', array( $this, 'add_rest_api_controllers' ) );
	}

	/**
	 * Check if WooCommerce Analytics is enabled.
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		return class_exists( '\Automattic\WooCommerce\Admin\PageController' ) || defined( 'WC_ADMIN_VERSION_NUMBER' ) || ( function_exists( 'WC' ) && version_compare( WC()->version, '4.0.0', '>=' ) );
	}

	/**
	 * Add "Name Your Price" menu item to WooCommerce Analytics menu.
	 *
	 * @param array $report_pages
	 * @return array
	 */
	public function add_report_menu_item( $report_pages ) {

		$nyp_report = array(
			array(
				'id'       => 'wc-nyp-analytics-report',
				'title'    => __( 'Name Your Price', 'wc_name_your_price' ),
				'parent'   => 'woocommerce-analytics',
				'path'     => '/analytics/nyp',
				'nav_args' => array(
					'order'  => 105,
					'parent' => 'woocommerce-analytics',
				),
			),
		);

		// Make sure that we are at least above the "Settings" menu item.
		array_splice( $report_pages, count( $report_pages ) - 1, 0, $nyp_report );

		return $report_pages;
	}

	/**
	 * Register REST API controller with WooCommerce Admin.
	 *
	 * @param array $controllers
	 * @return array
	 */
	public function add_rest_api_controllers( $controllers ) {
		$controllers[] = __NAMESPACE__ . '\RestController';
		return $controllers;
	}

	/**
	 * Enqueue analytics script.
	 */
	public function register_script() {
		if ( ! class_exists( '\Automattic\WooCommerce\Admin\PageController' ) || ! \Automattic\WooCommerce\Admin\PageController::is_admin_or_embed_page() ) {
			return;
		}

		$script_path       = 'assets/dist/admin/analytics.js';
		$script_asset_path = \WC_Name_Your_Price()->plugin_path( 'assets/dist/admin/analytics.asset.php' );

		if ( ! file_exists( $script_asset_path ) ) {
			return;
		}

		$script_asset = require $script_asset_path;
		$script_url   = \WC_Name_Your_Price()->plugin_url( $script_path );

		wp_register_script(
			'wc-nyp-analytics-report',
			$script_url,
			$script_asset['dependencies'],
			// The build's content hash changes with every build, so a pre-release (whose plugin version stays the same) doesn't load a cached copy.
			isset( $script_asset['version'] ) ? $script_asset['version'] : \WC_Name_Your_Price()->get_file_version( \WC_Name_Your_Price()->plugin_path( $script_path ) ),
			true
		);

		if ( function_exists( 'wp_set_script_translations' ) ) {
			wp_set_script_translations( 'wc-nyp-analytics-report', 'wc_name_your_price', \WC_Name_Your_Price()->plugin_path( 'languages/' ) );
		}

		wp_localize_script(
			'wc-nyp-analytics-report',
			'nypAnalyticsData',
			array(
				'currency'  => ExchangeRate::describe_currency( ExchangeRate::base_currency(), array(), true ),
				// Importing orders and resolving exchange rates change the report's data, so they need more than viewing it.
				'canManage' => current_user_can( 'manage_woocommerce' ),
			)
		);

		wp_enqueue_script( 'wc-nyp-analytics-report' );
	}
}
