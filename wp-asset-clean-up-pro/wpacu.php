<?php
/*
 * Plugin Name: Asset CleanUp Pro: Page Speed Booster
 * Plugin URI: https://www.gabelivan.com/items/wp-asset-cleanup-pro/
 * Version: 1.2.8.9
 * Requires at least: 4.7
 * Requires PHP: 5.6
 * Description: Prevent Chosen Scripts & Styles from loading to reduce HTTP Requests and get faster page load | Add "async" & "defer" attributes to loaded JS | Combine/Minify CSS/JS files
 * Author: Gabe Livan
 * Author URI: http://www.gabelivan.com/
 * Text Domain: wp-asset-clean-up
*/

// Exit if accessed directly
if ( ! defined('ABSPATH') ) {
    exit;
}

// [wpacu_pro]
define('WPACU_PRO_NO_LITE_NEEDED',  true); // LITE parent plugin does not need to be active anymore (since 1.0.3)
// [/wpacu_pro]

define('WPACU_PRO_PLUGIN_VERSION', '1.2.8.9');

// Make sure the Lite constant is defined in case other plugins (such as Oxygen Builder) use it
if ( ! defined('WPACU_PLUGIN_VERSION') ) {
	define('WPACU_PLUGIN_VERSION', WPACU_PRO_PLUGIN_VERSION);
}

// [wpacu_pro]
define('WPACU_PRO_PLUGIN_ROOT_DIR',  __DIR__);

$wpacuDirToPluginRoot = WPACU_PRO_PLUGIN_ROOT_DIR;

// Is "Lite" version enabled, and it wasn't prevented from loading due to an error?
// Do not run both plugins if the constant "WPACU_PLUGIN_CLASSES_PATH" was already set: the Lite version should be kept as dormant if the Pro one is enabled
if ( defined('WPACU_PLUGIN_BASE') && WPACU_PLUGIN_BASE === 'wp-asset-clean-up/wpacu.php' ) {
	return;
}
// [/wpacu_pro]

$wpacuPluginTitle = 'Asset CleanUp';

// [wpacu_pro]
$wpacuPluginTitle .= ' Pro';
// [/wpacu_pro]

if ( ! defined('WPACU_PLUGIN_TITLE') ) {
    define('WPACU_PLUGIN_TITLE', $wpacuPluginTitle); // a short version of the plugin name
}

if ( ! defined('WPACU_PLUGIN_ID') ) {
	define( 'WPACU_PLUGIN_ID', 'wpassetcleanup' ); // unique prefix (same plugin ID name for 'lite' and 'pro')
}

if ( ! defined('WPACU_PLUGIN_SLUG') ) {
    define( 'WPACU_PLUGIN_SLUG', 'wp-asset-clean-up-pro' ); // useful to detect which functions to trigger (e.g. JS files)
}

if ( ! defined('WPACU_PLUGIN_FILE') ) {
    define('WPACU_PLUGIN_FILE', __FILE__);
}

if ( ! defined('WPACU_PLUGIN_BASE') ) {
    define('WPACU_PLUGIN_BASE', plugin_basename(WPACU_PLUGIN_FILE));
}

if ( ! defined('WPACU_PLUGIN_DIR') ) {
    define('WPACU_PLUGIN_DIR', __DIR__);
}

if ( ! defined('WPACU_PLUGIN_CLASSES_PATH') ) {
    define('WPACU_PLUGIN_CLASSES_PATH', WPACU_PLUGIN_DIR . '/classes/');
}

if ( ! defined('WPACU_PLUGIN_URL') ) {
    define('WPACU_PLUGIN_URL', plugins_url('', WPACU_PLUGIN_FILE));
}

if (! defined('WPACU_EARLY_TRIGGERS_CALLED')) {
    require_once $wpacuDirToPluginRoot . '/early-triggers.php';

    // [wpacu_pro]
    require_once $wpacuDirToPluginRoot . '/pro/early-triggers-pro.php';
    // [/wpacu_pro]

    define('WPACU_EARLY_TRIGGERS_CALLED', true);
}

// [wpacu_pro]
// Keep Plugins Manager request-context maps fresh even on write requests
// where Asset CleanUp intentionally stops loading later (for example Gutenberg REST saves).
$wpacuRequestMethod = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string)$_SERVER['REQUEST_METHOD']) : '';
$wpacuCanModifyContent = is_admin()
    || in_array($wpacuRequestMethod, array('POST', 'PUT', 'PATCH', 'DELETE'), true)
    || (defined('WP_CLI') && WP_CLI)
    || (defined('DOING_CRON') && DOING_CRON);

if ($wpacuCanModifyContent && defined('PHP_VERSION_ID') && PHP_VERSION_ID >= 50600) {
    require_once $wpacuDirToPluginRoot . '/pro/classes/Admin/PluginsManagerRequestContextMap.php';
    \WpAssetCleanUpPro\Admin\PluginsManagerRequestContextMap::registerHooks();
}
// [/wpacu_pro]

if (assetCleanUpNoLoad()) {
    return; // do not continue
}

define('WPACU_ADMIN_PAGE_ID_START', WPACU_PLUGIN_ID . '_getting_started');

// Do not load the plugin if the PHP version is below 5.6
// If PHP_VERSION_ID is not defined, then the PHP version is below 5.2.7, thus the plugin is not usable
$wpacuWrongPhp = ((! defined('PHP_VERSION_ID')) || (defined('PHP_VERSION_ID') && PHP_VERSION_ID < 50600));

wpacuDefineConstant( 'WPACU_WRONG_PHP_VERSION', ( ( $wpacuWrongPhp ) ? 'true' : 'false' ) );

if ($wpacuWrongPhp && is_admin()) { // Dashboard
    add_action('admin_notices', function() {
	    /**
	     * Print the message to the user after the plugin was deactivated
	     */
	    echo '<div class="wpacu-error is-dismissible"><p>'.

	         sprintf(
		         esc_html__('%1$s requires %2$s PHP version installed. You have %3$s.', 'wp-asset-clean-up'),
		         '<strong>'.WPACU_PLUGIN_TITLE.'</strong>',
		         '<span style="color: green;"><strong>5.6+</strong></span>',
		         '<strong>'.PHP_VERSION.'</strong>'
	         ) . ' '.
	         esc_html__('If your website is compatible with PHP 7+ (e.g. you can check with your developers or contact the hosting company), it\'s strongly recommended to upgrade to a newer PHP version for a better performance.', 'wp-asset-clean-up').' '.
	         esc_html__('Thus, the plugin will not trigger on the front-end view to avoid any possible errors.', 'wp-asset-clean-up').

	         '</p></div>';

	    if (isset($_GET['active'])) {
		    unset($_GET['activate']);
	    }
    });
} elseif ($wpacuWrongPhp) { // Front
    return;
}

// Global Values
define('WPACU_LOAD_ASSETS_REQ_KEY',  WPACU_PLUGIN_ID . '_load');
define('WPACU_FORM_ASSETS_POST_KEY', WPACU_PLUGIN_ID.'_form_assets'); // starting from Pro version 1.1.9.9 & Lite version 1.3.8.1

$wpacuGetLoadedAssetsAction = ((isset($_REQUEST[WPACU_LOAD_ASSETS_REQ_KEY]) && $_REQUEST[WPACU_LOAD_ASSETS_REQ_KEY])
                            || (isset($_REQUEST['action']) && $_REQUEST['action'] === WPACU_PLUGIN_ID.'_get_loaded_assets'));
define('WPACU_GET_LOADED_ASSETS_ACTION', $wpacuGetLoadedAssetsAction);

// [wpacu_pro]
if ( ! defined('WPACU_PRO_DIR') ) {
    define('WPACU_PRO_DIR', WPACU_PRO_PLUGIN_ROOT_DIR . '/pro/');
}

if ( ! defined('WPACU_PRO_CLASSES_PATH') ) {
    define('WPACU_PRO_CLASSES_PATH', WPACU_PRO_DIR . 'classes/');
}

if ( ! defined('WPACU_PLUGIN_FEATURE_REQUEST_URL') ) {
    define('WPACU_PLUGIN_FEATURE_REQUEST_URL', 'https://www.gabelivan.com/asset-cleanup-pro-feature-request/');
}

include_once WPACU_PRO_CLASSES_PATH . '_BootstrapPro.php';
\WpAssetCleanUpPro\_BootstrapPro::registerEarlyHooks();

// [/wpacu_pro]

require_once __DIR__.'/wpacu-load.php';

$isDashboardManageAssets    = isset( $_GET['page'] ) && ( $_GET['page'] === WPACU_PLUGIN_ID . '_assets_manager' );
$isDashboardCriticalCssPage = isset( $_GET['wpacu_sub_page'] ) && ( $_GET['wpacu_sub_page'] === 'manage_critical_css' );
$isDashboardPluginsPage     = isset( $_GET['wpacu_sub_page'] ) && ( strpos( $_GET['wpacu_sub_page'], 'manage_plugins_' ) === 0 );

// In which situations should the composer libraries be loaded?
// Only load them when necessary
$wpacuIsWpacuAjaxRequest = ( ! empty( $_SERVER['HTTP_X_REQUESTED_WITH'] ) && strtolower( $_SERVER['HTTP_X_REQUESTED_WITH'] ) === 'xmlhttprequest' )
	&& ( strpos( $_SERVER['REQUEST_URI'], 'admin-ajax.php' ) !== false ) // The request URI contains 'admin-ajax.php'
	&& isset ($_POST['action']) && $_POST['action'] && strpos($_POST['action'], WPACU_PLUGIN_ID.'_') === 0;

if (WPACU_GET_LOADED_ASSETS_ACTION === true ||
    ! is_admin() ||
    (is_admin() && ($wpacuIsWpacuAjaxRequest || $isDashboardManageAssets || $isDashboardCriticalCssPage || $isDashboardPluginsPage))) {
	add_action('init', static function() {
		// "Smart Slider 3" & "WP Rocket" compatibility fix | triggered ONLY when the assets are fetched
		if ( ! function_exists('get_rocket_option') && class_exists( 'NextendSmartSliderWPRocket' ) ) {
			function get_rocket_option($option) { return ''; }
		}
	});

	add_action('parse_query', static function() { // very early triggering to set WPACU_ALL_ACTIVE_PLUGINS_LOADED
		if (defined('WPACU_ALL_ACTIVE_PLUGINS_LOADED')) { return; } // only trigger it once in this action
		define('WPACU_ALL_ACTIVE_PLUGINS_LOADED', true);
		\WpAssetCleanUp\OptimiseAssets\OptimizeCommon::preventAnyFrontendOptimization('parse_query');
	}, 1);
}

// No plugin changes are needed when a feed is loaded
// Only in the front-end view and when a request URI is there (e.g. not triggering the WP environment via an SSH terminal)
if ( isset($_SERVER['REQUEST_URI']) && ! is_admin() ) {
    add_action('setup_theme', static function () {
        global $wp_rewrite;

        if (isset($wp_rewrite->feed_base) &&
            $wp_rewrite->feed_base &&
            strpos($_SERVER['REQUEST_URI'], '/' . $wp_rewrite->feed_base) !== false) {
            $currentPageUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . parse_url(site_url(),
                    PHP_URL_HOST) . $_SERVER['REQUEST_URI'];

            $cleanCurrentPageUrl = $currentPageUrl;
            if (strpos($currentPageUrl, '?') !== false) {
                list($cleanCurrentPageUrl) = explode('?', $currentPageUrl);
            }

            // /{feed_slug_here}/ or /{feed_slug_here}/atom/
            if ($cleanCurrentPageUrl === site_url() . '/' . $wp_rewrite->feed_base . '/'
                || $cleanCurrentPageUrl === site_url() . '/' . $wp_rewrite->feed_base . '/atom/') {
                \WpAssetCleanUp\OptimiseAssets\OptimizeCommon::preventAnyFrontendOptimization();
            }
        }
    });
}

// Make sure the plugin doesn't load when the editor of either "X" theme or "Pro" website creator (theme.co) is ON
add_action('init', static function() {
    if (is_admin()) {
        return; // Not relevant for the Dashboard view, stop here!
    }

    if ( ! is_user_logged_in() || ! \WpAssetCleanUp\Menu::userCanAccessPlugin() ) {
        return; // Not relevant if the logged-in user does not have full rights
    }

    if (method_exists('Cornerstone_Common', 'get_app_slug') && in_array(get_stylesheet(), array('x', 'pro'))) {
        $customAppSlug = get_stylesheet(); // default one ('x' or 'pro')

        // Is there any custom slug set in "/wp-admin/admin.php?page=cornerstone-settings"?
        // "Settings" -> "Custom Path" (check it out below)
        $cornerStoneSettings = get_option('cornerstone_settings');
        if (isset($cornerStoneSettings['custom_app_slug']) && $cornerStoneSettings['custom_app_slug'] !== '') {
            $customAppSlug = $cornerStoneSettings['custom_app_slug'];
        }

        $lengthToUse = strlen($customAppSlug) + 2; // add the slashes to the count

        if (substr($_SERVER['REQUEST_URI'], -$lengthToUse) === '/'.$customAppSlug.'/') {
            add_filter( 'wpacu_prevent_any_frontend_optimization', '__return_true' );
        }
    }
}, PHP_INT_MAX);

// "Transliterator - WordPress Transliteration" breaks the HTML content in Asset CleanUp's admin pages
// by converting characters such as &lt; (that should stay as they are) to < thus, a fix is attempted to be made here
if (isset($_GET['page']) && is_string($_GET['page']) && (strpos($_GET['page'], WPACU_PLUGIN_ID.'_') !== false) && is_admin()) {
    $serbianTransliterationCacheClass = 'Serbian_Transliteration_Cache';

    if (class_exists($serbianTransliterationCacheClass) && method_exists($serbianTransliterationCacheClass, 'set')) {
        $serbianTransliterationCacheClass::set('is_editor', true);
    }
}

// [wpacu_pro]
// Trigger premium functions
// namespace: WpAssetCleanUpPro
require_once WPACU_PRO_DIR.'wpacu-pro-load.php';
// [/wpacu_pro]

