<?php
require_once __DIR__ . '/_common/_debug-preview.php';

if ( ! defined('WP_PLUGIN_DIR') ) {
	exit; // no direct access to this file
}

if ( ! defined('WPACU_PLUGIN_ID') ) {
	define( 'WPACU_PLUGIN_ID', 'wpassetcleanup' ); // unique prefix (same plugin ID name for 'lite' and 'pro')
}

if ( ! defined('WPACU_MU_FILTER_PLUGIN_DIR') ) {
	define( 'WPACU_MU_FILTER_PLUGIN_DIR', __DIR__ );
}

if ( ! function_exists('wpacuMuNormalizeActivePluginSlugs') ) {
    /**
     * Return plugin slugs from either WordPress' network-active map or an
     * already-normalized numeric list.
     *
     * @param mixed $activePlugins
     *
     * @return array
     */
    function wpacuMuNormalizeActivePluginSlugs($activePlugins)
    {
        if ( ! is_array($activePlugins) ) {
            return array();
        }

        $pluginSlugs = array();

        foreach ($activePlugins as $pluginKey => $pluginValue) {
            if (is_string($pluginKey) && $pluginKey !== '') {
                // WordPress' "active_sitewide_plugins" map: slug => activation timestamp.
                $pluginSlugs[] = $pluginKey;
            } elseif (is_string($pluginValue) && $pluginValue !== '') {
                // The regular active plugins option or an already-normalized list.
                $pluginSlugs[] = $pluginValue;
            }
        }

        return array_values(array_unique($pluginSlugs));
    }
}

if ( ! function_exists('wpacuMuActivePluginsUseSlugKeys') ) {
    /**
     * @param mixed $activePlugins
     *
     * @return bool
     */
    function wpacuMuActivePluginsUseSlugKeys($activePlugins)
    {
        if ( ! is_array($activePlugins) || empty($activePlugins) ) {
            return false;
        }

        foreach (array_keys($activePlugins) as $pluginKey) {
            if ( ! is_string($pluginKey) || $pluginKey === '' ) {
                return false;
            }
        }

        return true;
    }
}

if ( ! defined('WPACU_EARLY_TRIGGERS_CALLED') ) {
    $wpacuDirToPluginRoot = dirname(dirname(WPACU_MU_FILTER_PLUGIN_DIR));

    require_once $wpacuDirToPluginRoot . '/early-triggers.php';
    require_once $wpacuDirToPluginRoot . '/pro/early-triggers-pro.php';

    define('WPACU_EARLY_TRIGGERS_CALLED', true);
}

// Keep this fallback while an update can pair this file with older early triggers.
if ( ! function_exists('wpacuPluginsManagerIsEnabled') ) {
    /**
     * @param $for ('front', 'dash')
     *
     * @return bool
     */
    function wpacuPluginsManagerIsEnabled($for = 'front')
    {
        $wpacuSettingsJson   = get_option('wpassetcleanup_settings');
        $wpacuSettingsDbList = @json_decode($wpacuSettingsJson, true);

        $settingKey = 'plugins_manager_front_disable'; // front-end view, default

        if ($for === 'dash') {
            $settingKey = 'plugins_manager_dash_disable';
        }

        if (isset($wpacuSettingsDbList[$settingKey]) && (int)$wpacuSettingsDbList[$settingKey] === 1) {
            return false;
        }

        return true; // default
    }
}

if ( ! function_exists('wpacuMuAddPluginToUnloadReasonList') ) {
    /**
     * @param $pluginPath
     * @param $activePluginsToUnload | it has reference as $activePluginsToUnload can be altered
     * @param $ruleData
     *
     * @return void
     */
    function wpacuMuAddPluginToUnloadReasonList($pluginPath, &$activePluginsToUnload, $ruleData)
    {
        $globalsKeyInfo = 'wpacu_filtered_plugins_reasons';

        $activePluginsToUnload[] = $pluginPath; // Add the plugin to the unload list

        if ( ! isset($GLOBALS[$globalsKeyInfo]) || ! is_array($GLOBALS[$globalsKeyInfo]) ) {
            $GLOBALS[$globalsKeyInfo] = array();
        }

        if ( ! isset($GLOBALS[$globalsKeyInfo][$pluginPath]) ) {
            $GLOBALS[$globalsKeyInfo][$pluginPath] = array();
        }

        $GLOBALS[$globalsKeyInfo][$pluginPath] = $ruleData;
    }
}

if ( ! function_exists('wpacuMuProcessAnyUserRules') ) {
    /**
     * This checks any rules from the plugins with rules ($pluginRule belongs to the current plugin from the loop)
     * and determines specific actions (e.g. including special file) in case there's any match
     *
     * @param array $pluginRule
     * @param string $place ('front' or 'dash')
     *
     * @return array
     */
    function wpacuMuProcessAnyUserRules($pluginRule, $place = 'front')
    {
        /*
         * Set some variables (in regards to the user) and based on these values load a custom file
         * to get the functions needed to check the rules of any logged-in user
         */

        // Default values
        $isLoadExceptionIfLoggedInSet        = $isUnloadIfLoggedInSet = false; // irrelevant if the $place is 'dash'
        $isLoadExceptionIfLoggedInViaRoleSet = $isUnloadIfLoggedInViaRoleSet = false;

        // In the front the user might be a guest or a logged-in subscriber/admin
        // In the Dashboard the user is always logged-in, thus the following are irrelevant for the Dashboard
        if ($place == 'front') {
            $pluginRuleKey  = 'load_logged_in';
            $pluginRuleData = isset($pluginRule[$pluginRuleKey]) ? $pluginRule[$pluginRuleKey] : array();

            // Legacy
            $isLoadExceptionIfLoggedInSet = isset($pluginRuleData['enable']) && $pluginRuleData['enable'];

            if ( ! $isLoadExceptionIfLoggedInSet ) { // from v1.2.7.3 (Pro)
                $isLoadExceptionIfLoggedInSet = in_array($pluginRuleKey, $pluginRule['status']);
            }

            $pluginRuleKey         = 'unload_logged_in';
            $isUnloadIfLoggedInSet = in_array($pluginRuleKey, $pluginRule['status']);
        }

        $pluginRuleKey = 'load_logged_in_via_role';

        if (in_array($pluginRuleKey, $pluginRule['status'])) {
            $pluginRuleValues                    = isset($pluginRule[$pluginRuleKey]['values']) ? $pluginRule[$pluginRuleKey]['values'] : array();
            $isLoadExceptionIfLoggedInViaRoleSet = ! empty($pluginRuleValues) && is_array($pluginRuleValues);
        }

        $pluginRuleKey = 'unload_logged_in_via_role';

        if (in_array($pluginRuleKey, $pluginRule['status'])) {
            $pluginRuleValues             = isset($pluginRule[$pluginRuleKey]['values']) ? $pluginRule[$pluginRuleKey]['values'] : array();
            $isUnloadIfLoggedInViaRoleSet = ! empty($pluginRuleValues) && is_array($pluginRuleValues);
        }

        if (($isLoadExceptionIfLoggedInSet ||
             $isUnloadIfLoggedInSet ||
             $isLoadExceptionIfLoggedInViaRoleSet ||
             $isUnloadIfLoggedInViaRoleSet) && ! defined('WPACU_PLUGGABLE_LOADED')) {
            require_once WPACU_MU_FILTER_PLUGIN_DIR . '/pluggable-custom.php';
            wpacuDefineConstant('WPACU_PLUGGABLE_LOADED');
        }

        if ($place === 'front') {
            // Front-end view
            return array(
                'load_logged_in'          => $isLoadExceptionIfLoggedInSet,
                'load_logged_in_via_role' => $isLoadExceptionIfLoggedInViaRoleSet,

                'unload_logged_in'          => $isUnloadIfLoggedInSet,
                'unload_logged_in_via_role' => $isUnloadIfLoggedInViaRoleSet,
            );
        } else {
            // Dashboard view
            return array(
                'load_logged_in_via_role' => $isLoadExceptionIfLoggedInViaRoleSet,
                'unload_logged_in_via_role' => $isUnloadIfLoggedInViaRoleSet,
            );
        }
    }
}

if ( ! function_exists('wpacuHasArrayValueMatch') ) {
    /**
     * Info: $uriToPageType['post_type'] might have the value 'post', and $externalValuesToCheckArray the values ('post', 'page') - it will match
     * Call example: swpacuHasArrayValueMatch($uriToPageType, 'post_type', $externalValuesToCheckArray);
     *
     * @param $sourceArray
     * @param $sourceKey
     * @param $externalValuesToCheckArray
     *
     * @return bool
     */
    function wpacuHasArrayValueMatch($sourceArray, $sourceKey, $externalValuesToCheckArray)
    {
        return isset($sourceArray[$sourceKey])
               && $sourceArray[$sourceKey]
               && in_array($sourceArray[$sourceKey], $externalValuesToCheckArray, true);
    }
}


/*
 * [FRONT-END VIEW]
 */
if ( ! is_admin() && assetCleanUpNoLoad() ) {
    // Is the asset list fetched via AJAX?
    if ( isset( $_REQUEST['wpassetcleanup_load'] ) && $_REQUEST['wpassetcleanup_load'] ) {
        $wpacuNoLoadMatchesStatus = assetCleanUpHasNoLoadMatches();

        if ( 'is_set_in_settings' === $wpacuNoLoadMatchesStatus ) {
            $msg = sprintf( __( 'This page\'s URL is matched by one of the RegEx rules you have in <em>"Settings"</em> -&gt; <em>"Plugin Usage Preferences"</em> -&gt; <em>"Do not load the plugin on certain pages"</em>, thus %s is not loaded on that page and no CSS/JS are to be managed. If you wish to view the CSS/JS manager, please remove the matching RegEx rule and reload this page.',
                'wp-asset-clean-up' ), WPACU_PLUGIN_TITLE );
            exit( $msg );
        }

        if ( 'is_set_in_page' === $wpacuNoLoadMatchesStatus ) {
            $msg = sprintf( __( 'This page\'s URI is matched by the rule you have in the "Page Options", thus %s is not loaded on that page and no CSS/JS are to be managed. If you wish to view the CSS/JS manager, please uncheck the following option shown below: <em>"Do not load Asset CleanUp Pro on this page (this will disable any functionality of the plugin"</em>.',
                'wp-asset-clean-up' ), WPACU_PLUGIN_TITLE );
            exit( $msg );
        }
    }

    add_filter( 'wpacu_plugin_no_load', '__return_true' );

    // Trigger the plugin filtering if the user specifically asked for it
    // This is true whenever the "WPACU_ALLOW_ONLY_UNLOAD_RULES" constant is set to "true"
    if ( ! wpacuIsDefinedConstant('WPACU_ALLOW_ONLY_UNLOAD_RULES') ) {
        define( 'WPACU_DO_NOT_TRIGGER_PLUGIN_FILTER', true );
    }
}
/*
 * [/FRONT-END VIEW]
 */

// "pluggable-custom.php" a file that emulates some native WordPress functions that are not available since some calls
// to verify if the user is logged in (e.g. for front-end view rules) are not available in MU plugins
if ( ! function_exists('wpacuMuTriggerPluginsFilter') ) {
	/**
	 * @return bool
	 */
	function wpacuMuTriggerPluginsFilter()
	{
		if (wpacuIsDefinedConstant('WPACU_DO_NOT_TRIGGER_PLUGIN_FILTER')) {
			return false; // e.g. in case "assetCleanUpNoLoad()" returned true in an earlier call
		}

		// When these debugging query strings are used, do not filter any active plugins and load them all
		if ( isset($_GET['wpacu_no_plugin_unload']) || isset($_GET['wpacu_no_load']) ) {
			return false;
		}

        // Do not unload any plugins if an AJAX call is made to any front-end view as some plugins like WooCommerce and Gravity Forms
        // are using index.php?[query string here] type of calls, and we don't want to deactivate the plugins in this instance,
        // e.g. when the plugin should be unloaded on the homepage view, but not the AJAX call made from a "Checkout" or "Contact" page, etc.
        $wpacuIsAjaxRequest = ( ! empty( $_SERVER['HTTP_X_REQUESTED_WITH'] ) && strtolower( $_SERVER['HTTP_X_REQUESTED_WITH'] ) === 'xmlhttprequest' );

        // e.g. There are special conditions when a page even if it's loaded via AJAX should have the plugins unloaded from "Plugins Manager"
        // e.g. exceptions include allowing for REST calls to have the plugin unload rules triggered (advanced developers): https://www.assetcleanup.com/docs/?p=1469
        if ( $wpacuIsAjaxRequest && ! wpacuTriggerPluginsFilterOnAjaxCallsAsException() ) {
            return false;
        }

		if ( is_admin() ) {
            /*
             * Verifications if it triggers within /wp-admin/
             */

			if ( isset($_GET['wpacu_no_dash_plugin_unload']) ) {
				return false;
			}

			$wpacuAllowPluginFilterWithinDashboard = wpacuIsDefinedConstant( 'WPACU_ALLOW_DASH_PLUGIN_FILTER' ) &&
                                                     ( strpos( $_SERVER['REQUEST_URI'], '/admin-ajax.php' ) === false );

			if ( ! $wpacuAllowPluginFilterWithinDashboard ) {
				return false;
			}

			// It shouldn't trigger in pages such as "Plugins" or "Updates"
			if (strpos($_SERVER['REQUEST_URI'], '/plugins.php') !== false ||
			    strpos($_SERVER['REQUEST_URI'], '/plugin-install.php') !== false ||
			    strpos($_SERVER['REQUEST_URI'], '/plugin-editor.php') !== false ||
			    strpos($_SERVER['REQUEST_URI'], '/update-core.php') !== false) {
				return false;
			}

            // Or admin pages where the rewrite rules are updated
            // /wp-admin/admin.php?page=rank-math-options-general ("Rank Math SEO" -- "General Settings")
            // /wp-admin/admin.php?page=premmerce-url-manager-admin ("Premmerce" -- "Permalink Manager")
            if (isset($_GET['page']) && in_array($_GET['page'], array('rank-math-options-general', 'premmerce-url-manager-admin'))) {
                return false;
            }

			// Do not trigger any plugin unload rules on Asset CleanUp Pro pages to avoid confusion in pages like "Overview"
			// e.g. The list of all the custom post types generated in "CSS & JS Manager" -> "Manage Critical CSS" -> "Custom Post Types" has to be printed
			// with all the custom post types that might be generated from all the active plugins (so no plugins unloading on such a page)
			if (isset($_GET['page']) && is_string($_GET['page']) && $_GET['page'] && strpos($_GET['page'], 'wpassetcleanup_') !== false) {
				return false;
			}

            if ( ! wpacuPluginsManagerIsEnabled('dash') ) {
                return false;
            }
		} else {
            /*
             * Verifications if it triggers within the front-end view, outside /wp-admin/
             */
            if ( ! wpacuPluginsManagerIsEnabled('front') ) {
                return false;
            }
		}

		// Is "Test Mode" enabled, and the user is a guest (not admin)? Do not continue with any filtering
		// Also if the user is logged in within the Dashboard and there are rules in "PLUGINS MANAGER" -- "IN THE DASHBOARD /wp-admin/"
		// Those rules will not apply if he's not an administrator.
		// No rules will be triggered including any in "Plugins Manager" as the MU plugin is part of Asset CleanUp Pro
		$wpacuCheckTestMode = ! is_admin(); // front-end view by default

		if (wpacuIsDefinedConstant('WPACU_ALLOW_DASH_PLUGIN_FILTER')) {
			$wpacuCheckTestMode = true; // check it on both front-end and Dashboard views
		}

		if ($wpacuCheckTestMode) {
            $wpacuSettingsJson   = get_option('wpassetcleanup_settings');
            $wpacuSettingsDbList = @json_decode($wpacuSettingsJson, true);

			$wpacuIsTestMode     = isset( $wpacuSettingsDbList['test_mode'] ) && $wpacuSettingsDbList['test_mode'];

			if ( $wpacuIsTestMode ) {
				if ( ! defined( 'WPACU_PLUGGABLE_LOADED' ) ) {
					require_once WPACU_MU_FILTER_PLUGIN_DIR . '/pluggable-custom.php';
					define( 'WPACU_PLUGGABLE_LOADED', true );
				}

				if ( ! (wpacu_current_user_can('administrator') || wpacu_current_user_can('assetcleanup_manager')) ) {
					return false;
				}
			}
		}

		// So far, there are no reasons to stop avoiding the filtering
		// to Perform the latest checks below

		// Check for any query strings meant to be used for debugging purposes to load or unload certain plugins
		if ( isset( $_GET['wpacu_filter_plugins'] ) || isset( $_GET['wpacu_only_load_plugins'] ) ) {
			return true;
		}

		// Plugins selectively unloaded from a form within /?wpacu_debug (bottom of the page)
		$wpacuIsUnloadPluginsViaDebugForm = ( ! empty($_POST['wpacu_filter_plugins']) && is_array($_POST['wpacu_filter_plugins']) ) || ( isset($_POST['wpacu_debug']) && $_POST['wpacu_debug'] === 'on' );

		if ($wpacuIsUnloadPluginsViaDebugForm) {
			return true;
		}

		// Check for any rules in the database!
		$pluginsRulesDbList = wpacuGetGlobalData();

        $keyToCheck = is_admin() ? 'plugins_dash' : 'plugins';

        $anyRulesSet = ! empty( $pluginsRulesDbList[ $keyToCheck ] );

        if ( $anyRulesSet ) {
            $hasAtLeastOneUnloadStatus = false;

            foreach ( $pluginsRulesDbList[ $keyToCheck ] as $pluginRule ) {
                if ( ! empty($pluginRule['status']) ) {
                    $hasAtLeastOneUnloadStatus = true;
                    break;
                }
            }

            if ( $hasAtLeastOneUnloadStatus ) {
                return true;
            }
        }

		// Finally, no rules in the database and no debugging query strings? Do not trigger it!
		return false;
	}
}

if ( ! function_exists('wpacuTriggerPluginsFilterOnAjaxCallsAsException') ) {
	/**
     * By default this is "false", as plugins are not unloaded whenever an AJAX request is made
     *
	 * @return bool
	 */
	function wpacuTriggerPluginsFilterOnAjaxCallsAsException()
	{
        // Make an exception if the assets' list is fetched (e.g. /?wpassetcleanup_load=1) as the admin needs to be notified
        // whenever there are plugins unloaded on the targeted page and he/she manages the CSS/JS list
        $wpacuGetAssetsQuery = WPACU_PLUGIN_ID . '_load';
        if ( isset($_GET[$wpacuGetAssetsQuery]) ) {
            return true;
        }

		// Any exceptions to trigger the plugin filter on AJAX calls?
		if (assetCleanUpIsRestCall() && wpacuIsDefinedConstant('WPACU_LOAD_ON_REST_CALLS')) {
			return true;
		}

		return false; // default
	}
}

/*
 * This filter attempts to fix a mistake made by other developers that are using "get_option" for fetching the "active_plugins" option from the {$wpdb->options} table
 * Sometimes, a plugin developer might want his/her plugin to run as the first one from the plugin list for various reasons
 * The right way to do it is to directly update the database record without using "get_option" because if this function is used
 * It will return the list of the already filtered plugins either by Asset CleanUp Pro or any other custom plugin (e.g. a developer that was hired to do an optimisation task)
 * This filtered list will be added to the global "active_plugins" option (if "update_option" is used, which is the standard)
 * As a result, the admin will end up with deactivated plugins and broken functionality
 * Basically, any plugin that was unloaded via "Plugins Manager" will not be globally active anymore
 */
add_filter( 'pre_update_option_active_plugins', function ($newPluginList, $oldPluginList) {
	// Both lists are empty, thus there's no point in continuing
	if (empty($newPluginList) && empty($oldPluginList)) {
		return $newPluginList;
	}

	// Not filtered by Asset CleanUp Pro either in the front-end view or within the Dashboard? Then, return the original value!
	if ( is_admin() && ! wpacuIsDefinedConstant('WPACU_ALLOW_DASH_PLUGIN_FILTER') ) {
		return $newPluginList;
	}

	if ( empty($GLOBALS['wpacu_filtered_plugins']) ) {
		return $newPluginList;
	}

	// Check if the stripped plugins by the potential faulty plugin (that incorrectly updates the "active_plugins" option) are exactly the same as the filtered ones by Asset CleanUp Pro
	$strippedFromOriginal = $oldPluginList;

	foreach ($oldPluginList as $oldPluginKey => $oldPluginValue) {
		if (in_array($oldPluginValue, $GLOBALS['wpacu_filtered_plugins'])) {
			unset($strippedFromOriginal[$oldPluginKey]);
		}
	}

	asort($strippedFromOriginal);

	$newListToUpdate = $newPluginList;
	asort($newListToUpdate);

	$strOne = implode(',', $strippedFromOriginal);
	$strTwo = implode(',', $newListToUpdate);

	// Put back the plugins that were filtered incorrectly by the faulty plugin or theme
	if ($strOne === $strTwo) {
		foreach ( $GLOBALS['wpacu_filtered_plugins'] as $filteredPlugin ) {
			$newPluginList[] = $filteredPlugin;
		}
	}

	return $newPluginList;
}, PHP_INT_MAX, 2 );

/*
 * Sometimes, plugin/theme developers use flush_rewrite_rules() for various reasons
 * When this function is called, WordPress rebuilds the rewrite rules that were built from the beginning from permalinks found in various plugins
 * For instance "WooCommerce" has "/product/" or "/product-category/"
 * If plugins are unloaded on certain pages (e.g. WooCommerce) and flush_rewrite_rules() is called, the rewrite list will be re-built considering that WooCommerce (or any other plugin unloaded on that page) is not active, and it will not include "/product/" and "/product-category/" to the list
 * If that happens, there could be 404 not found errors on that website
 * The following code restores the original rewrite rules if there are unload rules from "Plugin Manager" that took effect
 */
add_filter( 'pre_update_option_rewrite_rules', function ( $newValue ) {
	if ( empty($GLOBALS['wpacu_filtered_plugins']) ) {
		// This fix attempt is only relevant if there are plugins unloaded on this request via "Plugins Manager"
		return $newValue;
	}

	global $wpdb;

	// There are unloaded plugins, thus, keep the original rewrite rules from the database
	$sqlQuery = "SELECT `option_value` FROM `{$wpdb->options}` WHERE `option_name`='rewrite_rules'";
	$originalRewriteRulesSerialised = $wpdb->get_var( $sqlQuery );

	if (is_serialized($originalRewriteRulesSerialised)) {
		$originalRewriteRules = maybe_unserialize( $originalRewriteRulesSerialised );

		return $originalRewriteRules;
	}

	return $newValue;
} );
