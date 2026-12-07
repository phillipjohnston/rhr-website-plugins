<?php
if (! isset($activePlugins, $activePluginsToUnload, $tagName)) {
    exit;
}

$globalRulesDbList = wpacuGetGlobalData();
if ( ! empty( $globalRulesDbList[ 'plugins' ] ) ) {
    // Are there any valid load exceptions / unload RegExes? Fill $activePluginsToUnload
    // We want to make sure the RegEx rules will be working fine if certain characters (e.g. Thai ones) are used
    $requestUriAsItIs = rawurldecode(function_exists('wpacuPluginManagerRequestUri')
        ? wpacuPluginManagerRequestUri($_SERVER['REQUEST_URI'])
        : $_SERVER['REQUEST_URI']);

    /*
     * Resolve the current singular request once and reuse the resulting context
     * for exact-post, post-type and taxonomy-term rules.
     */
    $currentSingularRequestContext = wpacuGetCurrentSingularRequestContextForPluginRules(
        $globalRulesDbList,
        $requestUriAsItIs
    );

    $currentSingularPostId = ! empty($currentSingularRequestContext['post_id'])
        ? (int)$currentSingularRequestContext['post_id']
        : 0;

    $currentSingularPostIds = ! empty($currentSingularRequestContext['post_ids'])
        ? wpacuNormaliseEarlyIds($currentSingularRequestContext['post_ids'])
        : array();

    $currentSingularPostType = isset($currentSingularRequestContext['post_type'])
        ? (string)$currentSingularRequestContext['post_type']
        : '';

    $currentSingularTermTaxonomyIds = ! empty($currentSingularRequestContext['term_taxonomy_ids'])
        ? wpacuNormaliseEarlyIds($currentSingularRequestContext['term_taxonomy_ids'])
        : array();

    if (!empty($globalRulesDbList['plugins_keep_loaded_pages'])) {
        $keepLoadedPages = $globalRulesDbList['plugins_keep_loaded_pages'];
        if ($currentSingularPostId && !empty($keepLoadedPages['posts'][$currentSingularPostId])) {
            return;
        }
        if (wpacuIsHomePageUrl($requestUriAsItIs)) {
            $frontId = get_option('show_on_front') === 'page' ? (int)get_option('page_on_front') : 0;
            if ($frontId ? !empty($keepLoadedPages['posts'][$frontId]) : !empty($keepLoadedPages['homepage'])) {
                return;
            }
        }
    }

    // Unload site-wide
    foreach ($globalRulesDbList[ 'plugins' ] as $pluginPath => $pluginRule) {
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

            // [START] Load exceptions check
            /*
             * Load exception: Always load it on the home page
             */
            $pluginRuleKey = 'load_home_page';

            if ( in_array( $pluginRuleKey, $pluginRule['status'] ) && wpacuIsHomePageUrl($requestUriAsItIs) ) {
                continue;
            }

            /*
             * Load exception: Always load it if the page belongs to a specific post type (post, page, custom post type, etc.)
             */
            $pluginRuleKey = 'load_via_post_type';

            if (in_array($pluginRuleKey, $pluginRule['status'])) {
                $pluginRuleValues = isset($pluginRule[$pluginRuleKey]['values']) ? $pluginRule[$pluginRuleKey]['values'] : array();

                $isLoadExceptionViaPostTypeSet = ! empty($pluginRuleValues) && is_array($pluginRuleValues);

                if ($isLoadExceptionViaPostTypeSet
                    && $currentSingularPostType !== ''
                    && in_array($currentSingularPostType, $pluginRuleValues, true)) {
                    continue; // Skip to the next plugin as this one has a load exception matching the condition
                }
            }

            /*
             * Load exception: Always load it on selected singular posts, pages or custom post type entries.
             */
            $pluginRuleKey = 'load_via_post';

            if (in_array($pluginRuleKey, $pluginRule['status'], true)) {
                $pluginRuleValues = isset($pluginRule[$pluginRuleKey]['values'])
                    ? array_map('absint', (array)$pluginRule[$pluginRuleKey]['values'])
                    : array();

                if ( ! empty($pluginRuleValues) && ! empty($currentSingularPostIds)) {
                    $matchedPostIds = array_values(array_intersect(
                        $currentSingularPostIds,
                        $pluginRuleValues
                    ));

                    if ( ! empty($matchedPostIds)) {
                        continue; // A load exception matched; do not evaluate any unload rules for this plugin
                    }
                }
            }

            /*
             * Load exception: Always load it if the current singular post is assigned to any selected taxonomy term.
             */
            $pluginRuleKey = 'load_via_post_tax';

            if ( in_array($pluginRuleKey, $pluginRule['status'], true) && ! empty($pluginRule[$pluginRuleKey]['values']) ) {
                // Mixed files during an update may lack this helper. Keep the plugin
                // loaded rather than ignore an exception that cannot be evaluated.
                if ( ! function_exists('wpacuGetPostTaxonomyScopeValuesEarly') ) {
                    continue;
                }

                if (array_intersect(
                    (array)$pluginRule[$pluginRuleKey]['values'],
                    wpacuGetPostTaxonomyScopeValuesEarly($currentSingularPostId, $currentSingularPostType)
                )) {
                    continue;
                }
            }

            $pluginRuleKey = 'load_via_post_tax_term';

            if (in_array($pluginRuleKey, $pluginRule['status'])) {
                $pluginRuleValues = isset($pluginRule[$pluginRuleKey]['values']) ? $pluginRule[$pluginRuleKey]['values'] : array();

                if ( ! empty($pluginRuleValues) && is_array($pluginRuleValues) && ! empty($currentSingularTermTaxonomyIds) ) {
                    $expandedRuleTermTaxonomyIds = wpacuExpandTermTaxonomyIdsForPluginRules(
                        $pluginRuleValues,
                        $globalRulesDbList
                    );

                    if (array_intersect(
                        $currentSingularTermTaxonomyIds,
                        $expandedRuleTermTaxonomyIds
                    )) {
                        continue; // A load exception matched; do not evaluate any unload rules for this plugin
                    }
                }
            }

            /*
             * Load exception: Always load it on any selected taxonomy term archive page.
             */
            $pluginRuleKey = 'load_via_tax_term';

            if (in_array($pluginRuleKey, $pluginRule['status'], true) && $requestUriAsItIs) {
                $pluginRuleValues = isset($pluginRule[$pluginRuleKey]['values']) ? (array)$pluginRule[$pluginRuleKey]['values'] : array();

                $expandedRuleTermTaxonomyIds = wpacuExpandTermTaxonomyIdsForPluginRules(
                    $pluginRuleValues,
                    $globalRulesDbList
                );

                $currentTaxonomyTermContext = wpacuGetCurrentTaxonomyTermContextForPluginRules(
                    $globalRulesDbList,
                    $requestUriAsItIs
                );

                $currentTermTaxonomyId = ! empty($currentTaxonomyTermContext['term_taxonomy_id'])
                    ? (int)$currentTaxonomyTermContext['term_taxonomy_id']
                    : 0;

                if ($currentTermTaxonomyId < 1) {
                    $uriToPageType = wpacuUrlToPageType($requestUriAsItIs);
                    $currentTermTaxonomyId = ! empty($uriToPageType['term_taxonomy_id'])
                        ? (int)$uriToPageType['term_taxonomy_id']
                        : 0;
                }

                if ($currentTermTaxonomyId > 0 && ! empty($expandedRuleTermTaxonomyIds)) {

                    if (in_array($currentTermTaxonomyId, $expandedRuleTermTaxonomyIds, true)) {
                        continue;
                    }
                }
            }

            /*
             * Load exception: Always load it if the page is of taxonomy type (e.g. /category/food, /tag/star)
             */
            $pluginRuleKey = 'load_via_tax';

            if (in_array($pluginRuleKey, $pluginRule['status'])) {
                $pluginRuleValues         = isset($pluginRule[$pluginRuleKey]['values']) ? $pluginRule[$pluginRuleKey]['values'] : array();
                $isLoadExceptionViaTaxSet = ! empty($pluginRuleValues) && is_array($pluginRuleValues);

                if ($isLoadExceptionViaTaxSet && $requestUriAsItIs) {
                    $uriToPageType = wpacuUrlToPageType($requestUriAsItIs);

                    $isTaxMatch = false;

                    // Custom taxonomy or the default WordPress ones
                    if (isset($uriToPageType['is_taxonomy']) && $uriToPageType['is_taxonomy']) {
                        $toCheckInValues = $uriToPageType['page_type'];

                        if (in_array($uriToPageType['page_type'], wpacuGetCommonTaxonomies())) {
                            $toCheckInValues .= '_all';
                        }

                        if (in_array($toCheckInValues, $pluginRuleValues)) {
                            $isTaxMatch = true;
                        }
                    }

                    if ($isTaxMatch) {
                        continue; // Skip to the next plugin as this one has a load exception matching the condition
                    }
                }
            }

            /*
             * Load exception: Always load it if the page is one of the following archive pages: Search, Author, Date
             */
            $pluginRuleKey = 'load_via_archive';

            if (in_array($pluginRuleKey, $pluginRule['status'], true)) {
                $pluginRuleValues = isset($pluginRule[$pluginRuleKey]['values']) ? $pluginRule[$pluginRuleKey]['values'] : array();

                $isLoadExceptionViaArchiveSet = ! empty($pluginRuleValues) && is_array($pluginRuleValues);

                if ($isLoadExceptionViaArchiveSet && $requestUriAsItIs) {
                    $uriToPageType = wpacuGetCurrentPostTypeArchiveContextForPluginRules(
                        $globalRulesDbList,
                        $requestUriAsItIs
                    );

                    if (empty($uriToPageType)) {
                        $uriToPageType = wpacuUrlToPageType($requestUriAsItIs);
                    }

                    $isArchiveMatch = false;

                    // Custom taxonomy or the default WordPress ones
                    if ( ! empty($uriToPageType['is_archive_type']) ) {
                        $toCheckArchiveType = $uriToPageType['page_type'];

                        if (in_array($toCheckArchiveType, $pluginRuleValues)) {
                            $isArchiveMatch = true;
                        }
                    }

                    if ($isArchiveMatch) {
                        continue; // Skip to the next plugin as this one has a load exception matching the condition
                    }
                }
            }

            /*
             * Load exception: Always load it on the selected individual author archive pages.
             */
            $pluginRuleKey = 'load_via_author_archive';

            if (in_array($pluginRuleKey, $pluginRule['status'], true) && $requestUriAsItIs) {
                $pluginRuleValues = isset($pluginRule[$pluginRuleKey]['values'])
                    ? wpacuNormaliseEarlyIds($pluginRule[$pluginRuleKey]['values'])
                    : array();

                $currentAuthorUserId = wpacuGetCurrentAuthorArchiveUserIdForPluginRules(
                    $globalRulesDbList,
                    $requestUriAsItIs
                );

                if ($currentAuthorUserId > 0 && in_array($currentAuthorUserId, $pluginRuleValues, true)) {
                    continue;
                }
            }

            /*
             * Load exception: Always load it if the request URI matches the chosen regex(es)
             */
            $pluginRuleKey = 'load_via_regex';

            $pluginRuleSet = false; // default

            $pluginRuleData = isset($pluginRule[$pluginRuleKey]) ? $pluginRule[$pluginRuleKey] : array();

            if (isset($pluginRuleData['enable']) && $pluginRuleData['enable']) { // Legacy
                $pluginRuleSet = true;
            } elseif (in_array($pluginRuleKey, $pluginRule['status'])) {
                $pluginRuleSet = true;
            }

            if ($pluginRuleSet && isset($pluginRuleData['value']) && $pluginRuleData['value']) {
                $isLoadExceptionRegExMatch = wpacuPregMatchInput($pluginRuleData['value'], $requestUriAsItIs);

                if ($isLoadExceptionRegExMatch) {
                    continue; // Skip to the next plugin as this one has a load exception matching the condition
                }
            }

            /*
             * Set some variables (in regards to the user) and based on these values load a custom file
             * to get the functions needed to check the rules of any logged-in user
             */
            $pluginRuleUser = wpacuMuProcessAnyUserRules($pluginRule);

            /*
             * Load exception: Always load it if the user is logged-in
             * Priority rule
             */
            if ($pluginRuleUser['load_logged_in'] && function_exists('wpacu_is_user_logged_in') && wpacu_is_user_logged_in()) {
                continue; // Do not unload it (priority)
            }

            /*
             * Load exception: Always load it if the user is logged-in and has specific role/capability
             */

            $pluginRuleKey = 'load_logged_in_via_role';

            if ($pluginRuleUser[$pluginRuleKey]) {
                $pluginRuleValues = isset($pluginRule[$pluginRuleKey]['values']) ? $pluginRule[$pluginRuleKey]['values'] : array();

                if ( ! empty($pluginRuleValues) && function_exists('wpacu_current_user_can') ) {
                    foreach ($pluginRuleValues as $role) {
                        if (wpacu_current_user_can($role)) {
                            continue 2; // Do not unload it (the user has a role from the load exception list, "If the logged-in user has any of these roles:")
                        }
                    }
                }
            }
            // [END] Load exceptions check

            // [START] Unloads check
            /*
             * Unload the plugin on all pages from the website
             */
            $pluginRuleKey = 'unload_site_wide';

            if ( in_array($pluginRuleKey, $pluginRule['status']) ) {
                wpacuMuAddPluginToUnloadReasonList($pluginPath, $activePluginsToUnload, array(
                    'rule_key'   => $pluginRuleKey,
                    'rule_label' => 'Unload site-wide',
                ));

                continue;
            }

            /*
             * Unload the plugin on the home page
             */
            $pluginRuleKey = 'unload_home_page';

            if ( in_array( $pluginRuleKey, $pluginRule['status'] ) && wpacuIsHomePageUrl($requestUriAsItIs) ) {
                wpacuMuAddPluginToUnloadReasonList($pluginPath, $activePluginsToUnload, array(
                    'rule_key'      => $pluginRuleKey,
                    'rule_label'    => 'Unload home page',
                    'matched_value' => $requestUriAsItIs
                ));

                continue;
            }

            /*
             * Unload the plugin on selected singular posts, pages or custom post type entries.
             */
            $pluginRuleKey = 'unload_via_post';

            if (in_array($pluginRuleKey, $pluginRule['status'], true)) {
                $pluginRuleValues = isset($pluginRule[$pluginRuleKey]['values'])
                    ? array_map('absint', (array)$pluginRule[$pluginRuleKey]['values'])
                    : array();

                if ( ! empty($pluginRuleValues) && ! empty($currentSingularPostIds)) {
                    $matchedPostIds = array_values(array_intersect(
                        $currentSingularPostIds,
                        $pluginRuleValues
                    ));

                    if ( ! empty($matchedPostIds)) {
                        wpacuMuAddPluginToUnloadReasonList($pluginPath, $activePluginsToUnload, array(
                            'rule_key'      => $pluginRuleKey,
                            'rule_label'    => 'Unload on selected singular pages',
                            'matched_value' => (string)($currentSingularPostId > 0
                                ? $currentSingularPostId
                                : (int)$matchedPostIds[0])
                        ));

                        continue;
                    }
                }
            }

            /*
             * Unload the plugin if the current page is of a specific post type:
             * post (articles), page (pages such as "Contact"), attachment (media), product (WooCommerce), and any other custom post type
             */
            $pluginRuleKey = 'unload_via_post_type';

            if ( in_array( $pluginRuleKey, $pluginRule['status'] ) ) {
                $pluginRuleValues = isset($pluginRule[$pluginRuleKey]['values']) ? (array)$pluginRule[$pluginRuleKey]['values'] : array();

                $isUnloadViaPostTypeSet = ! empty($pluginRule[$pluginRuleKey]['values']) && is_array($pluginRuleValues);

                if ($isUnloadViaPostTypeSet
                    && $currentSingularPostType !== ''
                    && in_array($currentSingularPostType, $pluginRuleValues, true)) {
                    wpacuMuAddPluginToUnloadReasonList($pluginPath, $activePluginsToUnload, array(
                        'rule_key'      => $pluginRuleKey,
                        'rule_label'    => 'Unload on pages belonging to a specific post type',
                        'matched_value' => $currentSingularPostType
                    ));

                    continue;
                }
            }

            /*
             * Unload the plugin if the current singular post is assigned to any selected taxonomy term.
             */
            $pluginRuleKey = 'unload_via_post_tax';

            if ( in_array($pluginRuleKey, $pluginRule['status'], true)
                && ! empty($pluginRule[$pluginRuleKey]['values'])
                && function_exists('wpacuGetPostTaxonomyScopeValuesEarly') ) {
                $matchedTaxonomyScopes = array_intersect((array)$pluginRule[$pluginRuleKey]['values'], wpacuGetPostTaxonomyScopeValuesEarly($currentSingularPostId, $currentSingularPostType));
                if ($matchedTaxonomyScopes) {
                    wpacuMuAddPluginToUnloadReasonList($pluginPath, $activePluginsToUnload, array(
                        'rule_key'      => $pluginRuleKey,
                        'rule_label'    => 'Unload entries assigned to any term in selected taxonomies',
                        'matched_value' => implode(', ', $matchedTaxonomyScopes)
                    ));
                    continue;
                }
            }

            $pluginRuleKey = 'unload_via_post_tax_term';

            if (in_array($pluginRuleKey, $pluginRule['status'])) {
                $pluginRuleValues = isset($pluginRule[$pluginRuleKey]['values']) ? $pluginRule[$pluginRuleKey]['values'] : array();

                //echo '<pre>'; print_r($pluginRuleValues); echo '</pre>';

                if ( ! empty($pluginRuleValues)
                    && is_array($pluginRuleValues)
                    && ! empty($currentSingularTermTaxonomyIds) ) {
                    $expandedRuleTermTaxonomyIds = wpacuExpandTermTaxonomyIdsForPluginRules(
                        $pluginRuleValues,
                        $globalRulesDbList
                    );

                    $matchedTermTaxonomyIds = array_values(array_intersect(
                        $currentSingularTermTaxonomyIds,
                        $expandedRuleTermTaxonomyIds
                    ));

                    if ( ! empty($matchedTermTaxonomyIds)) {
                        $matchedTermTaxonomyId = (int)$matchedTermTaxonomyIds[0];
                        $matchedTermData = wpacuGetTaxonomyTermDataByTermTaxonomyId($matchedTermTaxonomyId);
                        $matchedValue = (string)$matchedTermTaxonomyId;

                        if (is_array($matchedTermData)) {
                            $matchedValue = sprintf(
                                '%s: %s — ID: %d',
                                $matchedTermData['taxonomy_label'],
                                $matchedTermData['term_name'],
                                $matchedTermData['term_id']
                            );
                        }

                        wpacuMuAddPluginToUnloadReasonList($pluginPath, $activePluginsToUnload, array(
                            'rule_key'      => $pluginRuleKey,
                            'rule_label'    => wpacuGetUnloadViaPostTaxTermRuleLabel($currentSingularPostType),
                            'matched_value' => $matchedValue
                        ));

                        continue;
                    }
                }
            }

            /*
             * Unload the plugin on any selected taxonomy term archive page.
             */
            $pluginRuleKey = 'unload_via_tax_term';

            if (in_array($pluginRuleKey, $pluginRule['status'], true) && $requestUriAsItIs) {
                $pluginRuleValues = isset($pluginRule[$pluginRuleKey]['values']) ? (array)$pluginRule[$pluginRuleKey]['values'] : array();

                $expandedRuleTermTaxonomyIds = wpacuExpandTermTaxonomyIdsForPluginRules(
                    $pluginRuleValues,
                    $globalRulesDbList
                );
                $currentTaxonomyTermContext = wpacuGetCurrentTaxonomyTermContextForPluginRules(
                    $globalRulesDbList,
                    $requestUriAsItIs
                );
                $currentTermTaxonomyId = ! empty($currentTaxonomyTermContext['term_taxonomy_id'])
                    ? (int)$currentTaxonomyTermContext['term_taxonomy_id']
                    : 0;

                if ($currentTermTaxonomyId < 1) {
                    $uriToPageType = wpacuUrlToPageType($requestUriAsItIs);
                    $currentTermTaxonomyId = ! empty($uriToPageType['term_taxonomy_id'])
                        ? (int)$uriToPageType['term_taxonomy_id']
                        : 0;
                }

                if ($currentTermTaxonomyId > 0 && ! empty($expandedRuleTermTaxonomyIds)) {

                    if (in_array($currentTermTaxonomyId, $expandedRuleTermTaxonomyIds, true)) {
                        $matchedTermData = wpacuGetTaxonomyTermDataByTermTaxonomyId($currentTermTaxonomyId);
                        $matchedValue = (string)$currentTermTaxonomyId;

                        if (is_array($matchedTermData)) {
                            $matchedValue = sprintf(
                                '%s: %s — ID: %d',
                                $matchedTermData['taxonomy_label'],
                                $matchedTermData['term_name'],
                                $matchedTermData['term_id']
                            );
                        }

                        wpacuMuAddPluginToUnloadReasonList($pluginPath, $activePluginsToUnload, array(
                            'rule_key'      => $pluginRuleKey,
                            'rule_label'    => 'Unload on this taxonomy term page',
                            'matched_value' => $matchedValue
                        ));

                        continue;
                    }
                }
            }

            /*
             * Unload the plugin if the current page is a taxonomy (archive) page of one of these:
             * Category, Tag, Product Category (WooCommerce), Product Tags (WooCommerce), etc.
             */
            $pluginRuleKey = 'unload_via_tax';

            if ( in_array( $pluginRuleKey, $pluginRule['status'] ) ) {
                $isUnloadViaTaxSet = ( ! empty( $pluginRule[$pluginRuleKey]['values'] ) ) && is_array( $pluginRule[$pluginRuleKey]['values'] );

                if ( $isUnloadViaTaxSet && $requestUriAsItIs ) {
                    $uriToPageType = wpacuUrlToPageType( $requestUriAsItIs );
                    $isTaxMatch = false;

                    // Custom taxonomy or the default WordPress ones
                    $matchedValue = '';

                    if ( isset($uriToPageType['is_taxonomy']) && $uriToPageType['is_taxonomy'] ) {
                        $toCheckInValues = $uriToPageType['page_type'];

                        if ( in_array($uriToPageType['page_type'], wpacuGetCommonTaxonomies()) ) {
                            $toCheckInValues .= '_all';
                        }

                        if ( in_array($toCheckInValues, $pluginRule[$pluginRuleKey]['values']) ) {
                            $isTaxMatch = true;
                            $matchedValue = $toCheckInValues;
                        }
                    }

                    if ( $isTaxMatch ) {
                        wpacuMuAddPluginToUnloadReasonList($pluginPath, $activePluginsToUnload, array(
                            'rule_key'      => $pluginRuleKey,
                            'rule_label'    => 'Unload on this taxonomy page',
                            'matched_value' => $matchedValue
                        ));

                        continue;
                    }
                }
            }

            /*
             * Unload the plugin if the current page is an archive page of one of these: Search, Author, Date (all having lists of posts)
             */
            $pluginRuleKey = 'unload_via_archive';

            if ( in_array( $pluginRuleKey, $pluginRule['status'] ) ) {
                $isUnloadViaArchiveSet = ( ! empty( $pluginRule[$pluginRuleKey]['values'] ) )
                                         && is_array( $pluginRule[$pluginRuleKey]['values'] );

                if ( $isUnloadViaArchiveSet && $requestUriAsItIs ) {
                    $uriToPageType = wpacuGetCurrentPostTypeArchiveContextForPluginRules(
                        $globalRulesDbList,
                        $requestUriAsItIs
                    );

                    if (empty($uriToPageType)) {
                        $uriToPageType = wpacuUrlToPageType( $requestUriAsItIs );
                    }

                    $isArchiveMatch = false;
                    $matchedValue = '';

                    // Custom taxonomy or the default WordPress ones
                    if ( ! empty($uriToPageType['is_archive_type']) ) {
                        $toCheckArchiveType = $uriToPageType['page_type'];

                        if ( in_array($toCheckArchiveType, $pluginRule[$pluginRuleKey]['values']) ) {
                            $isArchiveMatch = true;
                            $matchedValue = $toCheckArchiveType;
                        }
                    }

                    if ( $isArchiveMatch ) {
                        wpacuMuAddPluginToUnloadReasonList($pluginPath, $activePluginsToUnload, array(
                            'rule_key'      => $pluginRuleKey,
                            'rule_label'    => 'Unload on this archive page',
                            'matched_value' => $matchedValue
                        ));

                        continue;
                    }
                }
            }

            /*
             * Unload the plugin on the selected individual author archive pages.
             */
            $pluginRuleKey = 'unload_via_author_archive';

            if (in_array($pluginRuleKey, $pluginRule['status'], true) && $requestUriAsItIs) {
                $pluginRuleValues = isset($pluginRule[$pluginRuleKey]['values'])
                    ? wpacuNormaliseEarlyIds($pluginRule[$pluginRuleKey]['values'])
                    : array();
                $currentAuthorUserId = wpacuGetCurrentAuthorArchiveUserIdForPluginRules(
                    $globalRulesDbList,
                    $requestUriAsItIs
                );

                if ($currentAuthorUserId > 0 && in_array($currentAuthorUserId, $pluginRuleValues, true)) {
                    wpacuMuAddPluginToUnloadReasonList($pluginPath, $activePluginsToUnload, array(
                        'rule_key'      => $pluginRuleKey,
                        'rule_label'    => 'On specific author archive pages',
                        'matched_value' => (string)$currentAuthorUserId
                    ));

                    continue;
                }
            }

            /*
             * Unload the plugin if the current request URI matches the regex(es)
             */
            $pluginRuleKey = 'unload_via_regex';

            if ( in_array( $pluginRuleKey, $pluginRule['status'] ) ) {
                $pluginRuleData = isset($pluginRule[$pluginRuleKey]) ? $pluginRule[$pluginRuleKey] : array();

                if ( isset( $pluginRuleData['value'] ) && $matchedPattern = wpacuPregMatchInput( $pluginRuleData['value'], $requestUriAsItIs, true ) ) {
                    wpacuMuAddPluginToUnloadReasonList($pluginPath, $activePluginsToUnload, array(
                        'rule_key'        => $pluginRuleKey,
                        'rule_label'      => 'Unload if the request URI matches the regex (or the plain string)',

                        // Contains all RegExes (if more than one)
                        'matched_value'   => $pluginRuleData['value'],

                        // Contains the exact RegEx from the list that matched (if there is only one line, it will be the same as the previous one)
                        'matched_pattern' => $matchedPattern
                    ));

                    continue;
                }
            }

            /*
             * Unload the plugin if the user is logged-in?
             */
            $pluginRuleKey = 'unload_logged_in';

            if ($pluginRuleUser[$pluginRuleKey] && (function_exists('wpacu_is_user_logged_in') && wpacu_is_user_logged_in())) {
                wpacuMuAddPluginToUnloadReasonList($pluginPath, $activePluginsToUnload, array(
                    'rule_key'   => $pluginRuleKey,
                    'rule_label' => 'Unload if the user is logged in'
                ));

                continue;
            }

            /*
             * Unload the plugin if the user is logged-in with a specific role
             */
            $pluginRuleKey = 'unload_logged_in_via_role';

            if ($pluginRuleUser[$pluginRuleKey] && function_exists('wpacu_current_user_can')) {
                foreach ($pluginRule[$pluginRuleKey]['values'] as $role) {
                    if (wpacu_current_user_can($role)) {
                        wpacuMuAddPluginToUnloadReasonList($pluginPath, $activePluginsToUnload, array(
                            'rule_key'      => $pluginRuleKey,
                            'rule_label'    => 'Unload if the user has a specific role/capability',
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
if (isset($_GET['wpacu_load_plugins']) && $_GET['wpacu_load_plugins']) {
    require WPACU_MU_FILTER_PLUGIN_DIR . '/_common/_plugin-load-exceptions-via-query-string.php';
}
// [END - Make exception and load the plugin for debugging purposes
