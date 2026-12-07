<?php
// Exit if accessed directly
use WpAssetCleanUp\Main;

if (! defined('WPACU_PRO_CLASSES_PATH')) {
    exit;
}

if (assetCleanUpIsDebugQueryString()) { // Dashboard view
    new \WpAssetCleanUpPro\Admin\DebugAdminPro();
}

add_action('init', function() {
    if ( ! is_user_logged_in() ) {
        return;
    }

    $triggerIf = (is_admin() || Main::showAssetsManagerInFrontend()) && \WpAssetCleanUp\Menu::userCanAccessPlugin();

    // Load the classes and its actions only when the user is an admin
    // and the admin is within the /wp-admin/ area or when is visiting the main website and CSS/JS manager is loaded at the bottom of the page
	if ($triggerIf) {
		new WpAssetCleanUpPro\OutputPro();

        $updatePro = new WpAssetCleanUpPro\UpdatePro();
        $updatePro->init();
    }
});

// Add a condition to avoid loading the class if it's not needed (e.g. the homepage on a root installation)

// Trigger this outside the site's main URL (home page) as it is meant to trigger on the following pages:
// Author page (individual, not for all authors) | 404 `Not Found` Page (any URL) | Date Page | Archive custom post type
if (isset($_SERVER['REQUEST_URI']) && $_SERVER['REQUEST_URI'] !== '/') {
    $compareOne = parse_url(get_site_url(), PHP_URL_PATH);
    $compareOne = $compareOne ? rtrim($compareOne, '/') : $compareOne;
    $compareTwo = $_SERVER['REQUEST_URI'] ? rtrim($_SERVER['REQUEST_URI'], '/') : $_SERVER['REQUEST_URI'];

    if ( $compareOne !== $compareTwo ) {
        $exceptionsPro = new \WpAssetCleanUpPro\LoadExceptionsPro();
        $exceptionsPro->init();
    }
}

$wpacuMainPro = new \WpAssetCleanUpPro\MainPro();
$wpacuMainPro->init();

if (is_admin()) {
    (new \WpAssetCleanUpPro\Admin\RollbackPro())->init();

    \WpAssetCleanUpPro\Admin\PluginsManagerRequestContextMap::registerAdminMaintenanceHooks();

    new \WpAssetCleanUpPro\Admin\PluginsManagerAdminPro();

    if ( ! empty($GLOBALS['wpacu_filtered_plugins']) && Main::instance()->settings['plugins_manage_dash_restore_left_sidebar']) {
        new \WpAssetCleanUpPro\Admin\PluginsUnloadedLeftSidebarPro();
    }

    $wpacuLicensePro = new \WpAssetCleanUpPro\Admin\LicensePro();
    $wpacuLicensePro->registerHooks();

    $wpacuPluginPro = new \WpAssetCleanUpPro\Admin\PluginPro();
    $wpacuPluginPro->registerHooks();
}

// Update the premium plugin within the Dashboard similar to other plugins from WordPress.org
include_once WPACU_PRO_DIR . '/wpacu-pro-updater.php';
