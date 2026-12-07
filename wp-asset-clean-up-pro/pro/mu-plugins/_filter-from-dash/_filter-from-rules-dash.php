<?php
if (! isset($activePlugins, $activePluginsToUnload)) {
	exit;
}

$pluginsRulesDbList = wpacuGetGlobalData();

// Are there any valid load exceptions / unload RegExes? Fill $activePluginsToUnload
if ( ! empty( $pluginsRulesDbList[ 'plugins_dash' ] ) ) {
    $pluginsRules = $pluginsRulesDbList[ 'plugins_dash' ];

    // We want to make sure the RegEx rules will be working fine if certain characters (e.g. Thai ones) are used
    $requestUriAsItIs = rawurldecode($_SERVER['REQUEST_URI']);

    // Unload site-wide
    foreach ($pluginsRules as $pluginPath => $pluginRule) {
        if (! in_array($pluginPath, $activePlugins)) {
            // Only relevant if the plugin is active
            // Otherwise it's unloaded (inactive) anyway
            continue;
        }

        // 'status' refers to the Unload Status (any option that was chosen)
        if ( ! empty($pluginRule['status']) ) {
            if ( ! is_array($pluginRule['status']) ) {
                $pluginRule['status'] = array($pluginRule['status']); // from v1.1.8.3
            }

            // [START] Load Exceptions check
            /*
             * Load exception: The request URI matches the regex(es)
             */
            $pluginRuleKey = 'load_via_regex';
            $pluginRuleData = isset($pluginRule[$pluginRuleKey]) ? $pluginRule[$pluginRuleKey] : array();

            $pluginRuleSet = false; // default

            if (isset($pluginRuleData['enable']) && $pluginRuleData['enable']) {
                $pluginRuleSet = true; // legacy
            } elseif (in_array($pluginRuleKey, $pluginRule['status'])) {
                $pluginRuleSet = true;
            }

            if ($pluginRuleSet) {
                $isLoadExceptionRegExMatch = isset($pluginRuleData['value'])
                                             && $pluginRuleData['value']
                                             && wpacuPregMatchInput($pluginRuleData['value'], $requestUriAsItIs);

                if ($isLoadExceptionRegExMatch) {
                    continue;
                }
            }
            /*
             * Set some variables (in regards to the user) and based on these values load a custom file
             * to get the functions needed to check the rules of any logged-in user
             */
            $pluginRuleUser = wpacuMuProcessAnyUserRules($pluginRule, 'dash');

            $pluginRuleKey = 'load_logged_in_via_role';

            if ($pluginRuleUser[$pluginRuleKey] && function_exists('wpacu_current_user_can')) {
                foreach ($pluginRule[$pluginRuleKey]['values'] as $role) {
                    if (wpacu_current_user_can($role)) {
                        continue 2; // Do not unload it (the user has a role from the load exception list, "If the logged-in user has any of these roles:")
                    }
                }
            }
            // [END] Load Exceptions check

            // [START] Unloads check
            /*
             * Unload on all pages within the Dashboard (/wp-admin/)
             */
            $pluginRuleKey = 'unload_site_wide';

            if ( in_array($pluginRuleKey, $pluginRule['status']) ) {
                wpacuMuAddPluginToUnloadReasonList($pluginPath, $activePluginsToUnload, array(
                    'rule_key'   => $pluginRuleKey,
                    'rule_label' => 'Unload on all Dashboard pages',
                ));

                continue;
            }

            /*
             * Unload on all Dasbhboard pages if the user is logged-in and has a specific role/capability
             */
            $pluginRuleKey = 'unload_via_regex';

            if ( in_array($pluginRuleKey, $pluginRule['status']) ) {
                $isUnloadRegExMatchValueSet = isset($pluginRule[$pluginRuleKey]['value']) && $pluginRule[$pluginRuleKey]['value'];

                if ($isUnloadRegExMatchValueSet && $matchedPattern = wpacuPregMatchInput($pluginRule[$pluginRuleKey]['value'], $requestUriAsItIs, true)) {
                    wpacuMuAddPluginToUnloadReasonList($pluginPath, $activePluginsToUnload, array(
                        'rule_key'        => $pluginRuleKey,
                        'rule_label'      => 'Unload on all Dashboard pages if the URI matches the RegEx',

                        // Contains all RegExes (if more than one)
                        'matched_value'   => $pluginRule[$pluginRuleKey]['value'],

                        // Contains the exact RegEx from the list that matched (if there is only one line, it will be the same as the previous one)
                        'matched_pattern' => $matchedPattern
                    ));

                    continue;
                }
            }

            /*
             * Unload on all Dashboard pages if the logged-in user has a certain role/capability
             */
            $pluginRuleKey = 'unload_logged_in_via_role';

            if ( $pluginRuleUser[$pluginRuleKey] && function_exists('wpacu_current_user_can') ) {
                foreach ($pluginRule[$pluginRuleKey]['values'] as $role) {
                    if (wpacu_current_user_can($role)) {
                        wpacuMuAddPluginToUnloadReasonList($pluginPath, $activePluginsToUnload, array(
                            'rule_key'      => $pluginRuleKey,
                            'rule_label'    => 'Unload on all Dashboard pages if the logged-in user has a specific role/capability',
                            'matched_value' => $role
                        ));

                        break;
                    }
                }
            }
            // [END] Unloads check
        }
    }
}

// [START - Make exception and load the plugin for debugging purposes]
if ( ! empty($_GET['wpacu_load_plugins'] ) ) {
	require WPACU_MU_FILTER_PLUGIN_DIR.'/_common/_plugin-load-exceptions-via-query-string.php';
}
// [END - Make exception and load the plugin for debugging purposes]