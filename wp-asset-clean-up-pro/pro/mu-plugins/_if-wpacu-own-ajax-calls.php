<?php
if (! isset($activePlugins, $onlyLoadWpacuPlugins, $tagName, $originalActivePluginsList)) {
	exit;
}

// Are there specific plugin AJAX (admin/ajax-admin.php) calls? Only trigger Asset CleanUp (Pro) plugin as loading other plugins is useless (save resources)
if ( isset( $_REQUEST['action'], $_SERVER['REQUEST_URI'] )
     && strpos( $_REQUEST['action'], 'wpassetcleanup_' ) !== false
     && strpos( $_SERVER['REQUEST_URI'], '/admin-ajax.php' ) !== false
	 && is_admin() // extra check to make sure /admin/admin-ajax.php is accessed
) {
	if ( strpos( $_REQUEST['action'], '_clear_cache' ) !== false ) {
		// Leave other plugins loaded when the caching is cleared via AJAX calls
		// e.g. If "Cache Enabler" is enabled, its caching is cleared after Asset CleanUp cache is cleared
		return;
	}

	$onlyLoadWpacuPlugins = true;

	$possibleWpacuPlugins = array(
		'wp-asset-clean-up/wpacu.php',
		'wp-asset-clean-up-pro/wpacu.php',
		'wpacu-keep-it-on/index.php'
	);

    $activePluginSlugs = wpacuMuNormalizeActivePluginSlugs($activePlugins);
    $wpacuPluginSlugs  = array_values(array_intersect($activePluginSlugs, $possibleWpacuPlugins));

    // Preserve the input shape: WordPress normally expects a slug => timestamp map
    // for the network option, while an earlier filter may already have returned a list.
    $onlyWpacuPlugins = array();
    foreach ($originalActivePluginsList as $pluginKey => $pluginValue) {
        $pluginSlug = (is_string($pluginKey) && $pluginKey !== '')
            ? $pluginKey
            : $pluginValue;

        if (in_array($pluginSlug, $wpacuPluginSlugs, true)) {
            $onlyWpacuPlugins[$pluginKey] = $pluginValue;
        }
    }

    if ( ! wpacuMuActivePluginsUseSlugKeys($originalActivePluginsList) ) {
        $onlyWpacuPlugins = array_values($onlyWpacuPlugins);
    }
}
