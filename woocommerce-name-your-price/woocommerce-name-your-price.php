<?php
/**
 * Plugin Name: WooCommerce Name Your Price
 * Plugin URI: https://www.woocommerce.com/products/name-your-price/
 * Description: WooCommerce Name Your Price allows customers to set their own price for products or donations.
 * Version: 4.0.1
 * Author: Backcourt Development
 * Author URI: https://www.backcourt.io
 *
 * WC tested up to: 11.3.0
 * WC requires at least: 9.7.0
 *
 * Tested up to: 7.1.0
 * Requires at least: 6.5.0
 *
 * Requires PHP: 7.4
 *
 * Requires Plugins: woocommerce
 *
 * Text Domain: wc_name_your_price
 * Domain Path: /languages/
 *
 * Copyright: © 2012 - 2025 Backcourt Development.
 * License: GNU General Public License v3.0
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 *
 * @package WooCommerce Name Your Price
 * Woo: 18738:31b4e11696cd99a3c0572975a84f1c08

 */

use Backcourt\NameYourPrice\Vendor\HelgaTheViking\GPLanguagePack\Client;

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WC_NYP_PLUGIN_FILE' ) ) {
	define( 'WC_NYP_PLUGIN_FILE', __FILE__ );
}

// Load the Strauss-prefixed copies of our Composer dependencies.
if ( file_exists( __DIR__ . '/vendor-prefixed/autoload.php' ) ) {
	require_once __DIR__ . '/vendor-prefixed/autoload.php';
}

// Add hosted translations support. Before the dependency checks, so translations still update when they fail.
if ( class_exists( Client::class ) ) {
	new Client(
		'https://translate.backcourt.io',
		'name-your-price',
		'wc_name_your_price',
		'plugin'
	);
}

/**
 * Load plugin class, if dependencies are met.
 *
 * @since 3.0.0
 */
function wc_nyp_init() {

	// Required WooCommerce version.
	$required_woo = '9.7.0';

	// Required PHP version.
	$required_php = '7.4.0';

	// Determine if dependencies are met.
	$has_autoload = file_exists( __DIR__ . '/vendor/autoload.php' );
	$has_woo      = defined( 'WC_VERSION' ) && version_compare( WC_VERSION, $required_woo, '>=' );
	$has_php      = function_exists( 'phpversion' ) && version_compare( phpversion(), $required_php, '>=' );

	if ( $has_autoload && $has_woo && $has_php ) {
		// Load Composer autoloader for PSR-4 namespaced classes.
		require_once __DIR__ . '/vendor/autoload.php';
		include_once __DIR__ . '/includes/class-wc-name-your-price.php';
		WC_Name_Your_Price::init();
		return;
	}

	// Dependencies are missing/invalid, hook admin notices using correct translation timing.
	add_action(
		'admin_init',
		function () use ( $has_autoload, $has_woo, $has_php, $required_woo, $required_php ) {
			load_plugin_textdomain( 'wc_name_your_price', false, plugin_basename( dirname( WC_NYP_PLUGIN_FILE ) ) . '/languages' );

			include_once __DIR__ . '/includes/admin/class-wc-nyp-admin-notices.php';

			if ( ! $has_autoload ) {
				$msg = esc_html__( 'Your installation of Name Your Price is incomplete. Please download the latest version from your account and reinstall it. If you are running the plugin from source, run "composer install" and "npm install && npm run build" to generate the autoloader and build assets.', 'wc_name_your_price' );
				WC_NYP_Admin_Notices::add_notice( $msg, 'error' );
				return;
			}

			if ( ! $has_woo ) {
				$notice = sprintf(
				// Translators: %1$s opening <a> tag for link. %2$s closing </a> tag. %3$s minimum required WooCommerce version number.
					__( '<strong>WooCommerce Name Your Price is inactive.</strong> The %1$sWooCommerce plugin%2$s must be active and at least version %3$s for Name Your Price to function. Please upgrade or activate WooCommerce.', 'wc_name_your_price' ),
					'<a href="https://wordpress.org/extend/plugins/woocommerce/">',
					'</a>',
					$required_woo
				);
				WC_NYP_Admin_Notices::add_notice( $notice, 'error' );
			}

			if ( ! $has_php ) {
				$notice = sprintf(
				// Translators: %1$s link to documentation. %2$s minimum required PHP version number.
					__( 'WooCommerce Name Your Price requires at least PHP <strong>%1$s</strong>. Learn <a href="%2$s">how to update PHP</a>.', 'wc_name_your_price' ),
					$required_php,
					'https://woocommerce.com/document/how-to-update-your-php-version/'
				);
				WC_NYP_Admin_Notices::add_notice( $notice, 'error' );
			}
		}
	);
}
add_action( 'plugins_loaded', 'wc_nyp_init' );
