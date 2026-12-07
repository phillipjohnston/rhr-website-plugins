<?php
namespace WpAssetCleanUpPro\Admin;

use WpAssetCleanUp\Menu;

/**
 * Builds and maintains the early-runtime-safe request context map used by Plugins Manager
 * rules that target singular entries, selected taxonomy term archives, custom post type archives and author archives.
 *
 * Permalink and multilingual work is deliberately performed while WordPress
 * and WPML are fully loaded. The MU plugin first performs an exact URL lookup and can then reuse the same
 * context for exact-post, post-type, taxonomy-term and archive rules.
 */
class PluginsManagerRequestContextMap
{
    /**
     * URL-indexed request context used by the early Plugins Manager runtime.
     */
    const GLOBAL_DATA_MAP_KEY = 'plugins_request_context_map';

    /**
     * Increment whenever the persisted context structure changes.
     */
    const MAP_VERSION = WPACU_PLUGINS_MANAGER_REQUEST_CONTEXT_MAP_VERSION;

    /**
     * Durable marker used when an optimistic rebuild must be retried.
     */
    const REBUILD_REQUIRED_OPTION_SUFFIX = '_plugins_request_context_map_rebuild_required';

    /**
     * Public action and WP-Cron hook for rebuilding the context map.
     */
    const RETRY_HOOK = 'wpacu_plugins_manager_rebuild_request_context_map';

    /** @var bool */
    private static $hooksRegistered = false;

    /** @var bool */
    private static $adminMaintenanceHooksRegistered = false;

    /** @var bool */
    private static $isFilteringOption = false;

    /** @var bool */
    private static $isRebuilding = false;

    /** @var bool */
    private static $forceNextOptionFilter = false;

    /** @var bool */
    private static $rebuildScheduled = false;

    /** @var bool */
    private static $forceScheduledRebuild = false;

    /** @var array */
    private static $scheduledPostIds = array();

    /**
     * Register map generation and invalidation hooks once.
     *
     * @return void
     */
    public static function registerHooks()
    {
        if (self::$hooksRegistered) {
            return;
        }

        self::$hooksRegistered = true;

        add_filter('wpacu_internal_add_update_option_value', array(__CLASS__, 'filterOptionValue'), 10, 2);
        add_filter('wpacu_plugins_manager_expand_term_taxonomy_ids', array(__CLASS__, 'expandTermTaxonomyIdsForRuleSave'), 10, 1);
        add_action('wpacu_internal_plugins_manager_rules_before_save', array(__CLASS__, 'markNextOptionSaveForRebuild'), 10, 1);

        // Catch third-party/import writes that update the option without using Misc::addUpdateOption().
        add_action(
            'update_option_' . WPACU_PLUGIN_ID . '_global_data',
            array(__CLASS__, 'maybeScheduleAfterGlobalDataUpdate'),
            PHP_INT_MAX,
            3
        );

        // Post fields that can alter a singular permalink.
        add_action('post_updated', array(__CLASS__, 'maybeScheduleAfterPostUpdated'), PHP_INT_MAX, 3);
        add_action('save_post', array(__CLASS__, 'maybeScheduleAfterPostInserted'), PHP_INT_MAX, 3);

        add_action('wp_trash_post', array(__CLASS__, 'scheduleForPostId'), PHP_INT_MAX, 1);
        add_action('untrash_post', array(__CLASS__, 'scheduleForPostId'), PHP_INT_MAX, 1);
        add_action('before_delete_post', array(__CLASS__, 'scheduleForPostId'), PHP_INT_MAX, 1);

        // Taxonomy and author values can be part of a post permalink.
        add_action('set_object_terms', array(__CLASS__, 'maybeScheduleAfterTermsChanged'), PHP_INT_MAX, 6);
        add_action('edited_term', array(__CLASS__, 'maybeScheduleAfterTermChanged'), PHP_INT_MAX, 3);
        add_action('delete_term', array(__CLASS__, 'maybeScheduleAfterTermChanged'), PHP_INT_MAX, 5);
        add_action('profile_update', array(__CLASS__, 'maybeScheduleAfterProfileUpdated'), PHP_INT_MAX, 2);
        add_action('delete_user', array(__CLASS__, 'maybeScheduleAfterProfileUpdated'), PHP_INT_MAX, 1);

        // Core URL/permalink settings.
        $optionNames = array(
            'permalink_structure',
            'home',
            'siteurl',
            'show_on_front',
            'page_on_front',
            'page_for_posts',
            'category_base',
            'tag_base',
            'rewrite_rules',
            // WPML language URL mode, directories and language domains.
            'icl_sitepress_settings'
        );

        foreach ($optionNames as $optionName) {
            add_action(
                'update_option_' . $optionName,
                array(__CLASS__, 'maybeScheduleAfterUrlOptionChanged'),
                PHP_INT_MAX,
                3
            );
        }

        add_action('generate_rewrite_rules', array(__CLASS__, 'scheduleForcedRebuild'), PHP_INT_MAX, 1);
        add_action('activated_plugin', array(__CLASS__, 'scheduleForcedRebuild'), PHP_INT_MAX, 2);
        add_action('deactivated_plugin', array(__CLASS__, 'scheduleForcedRebuild'), PHP_INT_MAX, 2);
        add_action('after_switch_theme', array(__CLASS__, 'scheduleForcedRebuild'), PHP_INT_MAX, 2);

        // Documented WPML actions plus a best-effort completion hook used by ATE/automatic translation.
        add_action('wpml_update_active_languages', array(__CLASS__, 'scheduleForcedRebuild'), PHP_INT_MAX, 1);
        add_action('wpml_set_element_language_details', array(__CLASS__, 'maybeScheduleAfterWpmlLanguageDetails'), PHP_INT_MAX, 1);
        add_action('wpml_pro_translation_completed', array(__CLASS__, 'scheduleForPostId'), PHP_INT_MAX, 1);

        // Public integration point for multilingual/permalink plugins.
        add_action(self::RETRY_HOOK, array(__CLASS__, 'scheduleForcedRebuild'), 10, 0);

        // Registered up-front so a late save hook can only set a flag; no duplicate shutdown callbacks.
        add_action('shutdown', array(__CLASS__, 'maybeRunScheduledRebuild'), PHP_INT_MAX);
    }

    /**
     * Register maintenance hooks only after Asset CleanUp has completed
     * its normal bootstrap and the main autoloader is available.
     *
     * @return void
     */
    public static function registerAdminMaintenanceHooks()
    {
        if (self::$adminMaintenanceHooksRegistered || ! is_admin()) {
            return;
        }

        self::$adminMaintenanceHooksRegistered = true;

        add_action('admin_init', array(__CLASS__, 'maybeUpgradeStoredMap'), 30);
    }

    /**
     * Plugins Manager explicitly asks for a fresh map even when the selected ID
     * set did not change (for example, after a slug was changed and the rule is
     * manually re-saved).
     *
     * @param string $mainGlobalKey
     *
     * @return void
     */
    public static function markNextOptionSaveForRebuild($mainGlobalKey = 'plugins')
    {
        if ($mainGlobalKey === 'plugins') {
            self::$forceNextOptionFilter = true;
        }
    }

    /**
     * Plugins Manager stores term_taxonomy_id values. Expand each selected value
     * to every associated WPML translation while all multilingual APIs are loaded.
     * The persisted context map repeats this expansion at runtime, so translations
     * added after the original save are also covered after an automatic rebuild.
     *
     * @param mixed $termTaxonomyIds
     *
     * @return array
     */
    public static function expandTermTaxonomyIdsForRuleSave($termTaxonomyIds)
    {
        $expandedIds = array();

        foreach (self::normaliseIds($termTaxonomyIds) as $termTaxonomyId) {
            $expandedIds = array_merge(
                $expandedIds,
                self::getAssociatedTermTaxonomyIds($termTaxonomyId)
            );
        }

        return self::normaliseIds($expandedIds);
    }

    /**
     * Enrich wpassetcleanup_global_data before the common option helper stores
     * and mirrors it in the in-request global cache.
     *
     * @param mixed  $optionValue
     * @param string $optionName
     *
     * @return mixed
     */
    public static function filterOptionValue($optionValue, $optionName)
    {
        if ($optionName !== WPACU_PLUGIN_ID . '_global_data' || self::$isFilteringOption) {
            return $optionValue;
        }

        $globalData = self::decodeGlobalData($optionValue);

        if ( ! is_array($globalData)) {
            self::$forceNextOptionFilter = false;
            return $optionValue;
        }

        $forceRebuild = self::$forceNextOptionFilter;
        self::$forceNextOptionFilter = false;

        if ( ! $forceRebuild && self::storedMapMatchesRulesAndContext($globalData)) {
            return $optionValue;
        }

        self::$isFilteringOption = true;

        try {
            $globalData = self::rebuildMapInGlobalData($globalData);
        } finally {
            self::$isFilteringOption = false;
        }

        return self::encodeLikeInput($globalData, $optionValue);
    }

    /**
     * Existing installations get a map on the next authorised admin request,
     * without requiring every Plugins Manager rule to be manually re-saved.
     *
     * @return void
     */
    public static function maybeUpgradeStoredMap()
    {
        $isDoingAjax = function_exists('wp_doing_ajax')
            ? wp_doing_ajax()
            : (defined('DOING_AJAX') && DOING_AJAX);

        if ($isDoingAjax || ! self::currentUserCanMaintainMap()) {
            return;
        }

        $globalData = self::decodeGlobalData(get_option(self::getOptionName()));
        $requiresRebuild = (bool)get_option(self::getRebuildRequiredOptionName(), false);

        if ( ! is_array($globalData)) {
            if ($requiresRebuild) {
                delete_option(self::getRebuildRequiredOptionName());
            }
            return;
        }

        if ( ! $requiresRebuild && self::storedMapMatchesRulesAndContext($globalData)) {
            return;
        }

        self::rebuildStoredMap();
    }

    /**
     * A direct update_option() call might bypass the common WPACU helper and its
     * pre-save filter. Repair it at shutdown rather than recursively writing from
     * inside an option-update action.
     *
     * @param mixed  $oldValue
     * @param mixed  $newValue
     * @param string $optionName
     *
     * @return void
     */
    public static function maybeScheduleAfterGlobalDataUpdate($oldValue, $newValue, $optionName = '')
    {
        if (self::$isFilteringOption || self::$isRebuilding || $oldValue === $newValue) {
            return;
        }

        $globalData = self::decodeGlobalData($newValue);

        if (is_array($globalData) && ! self::storedMapMatchesRulesAndContext($globalData)) {
            self::scheduleForcedRebuild();
        }
    }

    /**
     * @param int      $postId
     * @param \WP_Post $postAfter
     * @param \WP_Post $postBefore
     *
     * @return void
     */
    public static function maybeScheduleAfterPostUpdated($postId, $postAfter, $postBefore)
    {
        if (self::shouldIgnorePost($postId)) {
            return;
        }

        if ( ! is_object($postAfter) || ! is_object($postBefore)) {
            self::scheduleForPostId($postId);
            return;
        }

        $fieldsAffectingPermalink = array(
            'post_name',
            'post_parent',
            'post_type',
            'post_status',
            'post_date',
            'post_date_gmt',
            'post_author'
        );

        foreach ($fieldsAffectingPermalink as $fieldName) {
            $beforeValue = isset($postBefore->{$fieldName}) ? (string)$postBefore->{$fieldName} : '';
            $afterValue  = isset($postAfter->{$fieldName}) ? (string)$postAfter->{$fieldName} : '';

            if ($beforeValue !== $afterValue) {
                self::scheduleForPostId($postId);
                return;
            }
        }
    }

    /**
     * post_updated does not run for a newly inserted translation.
     *
     * @param int      $postId
     * @param \WP_Post $post
     * @param bool     $update
     *
     * @return void
     */
    public static function maybeScheduleAfterPostInserted($postId, $post, $update)
    {
        if ($update || self::shouldIgnorePost($postId)) {
            return;
        }

        self::scheduleForPostId($postId);
    }

    /**
     * @param int $postId
     *
     * @return void
     */
    public static function scheduleForPostId($postId)
    {
        $postId = absint($postId);

        if ($postId < 1 || ! self::hasStoredExactSingularRules()) {
            return;
        }

        self::$scheduledPostIds[$postId] = $postId;
        self::$rebuildScheduled = true;
    }

    /**
     * @param int    $objectId
     * @param mixed  $terms
     * @param array  $termTaxonomyIds
     * @param string $taxonomy
     * @param bool   $append
     * @param array  $oldTermTaxonomyIds
     *
     * @return void
     */
    public static function maybeScheduleAfterTermsChanged($objectId, $terms = array(), $termTaxonomyIds = array(), $taxonomy = '', $append = false, $oldTermTaxonomyIds = array())
    {
        // Exact URL entries persist term relationships only when a taxonomy
        // rule can consume them. A taxonomy placeholder can also alter the URL.
        if (self::hasStoredTermRules() || self::taxonomyCanAffectPermalink($taxonomy)) {
            self::scheduleForPostId($objectId);
        }

    }

    /**
     * @param int    $termId
     * @param int    $termTaxonomyId
     * @param string $taxonomy
     *
     * @return void
     */
    public static function maybeScheduleAfterTermChanged($termId, $termTaxonomyId = 0, $taxonomy = '')
    {
        if (self::taxonomyCanAffectPermalink($taxonomy)
            || self::termTaxonomyIdCanAffectStoredRules($termTaxonomyId)) {
            self::scheduleForcedRebuild();
        }
    }

    /**
     * @param int   $userId
     * @param mixed $oldUserData
     *
     * @return void
     */
    public static function maybeScheduleAfterProfileUpdated($userId, $oldUserData = null)
    {
        $userId = absint($userId);
        $permalinkStructure = (string)get_option('permalink_structure');
        $canAffect = self::authorIdCanAffectStoredRules($userId)
            || strpos($permalinkStructure, '%author%') !== false;

        $canAffect = (bool)apply_filters(
            'wpacu_plugins_manager_author_can_affect_request_context_map',
            $canAffect,
            $userId
        );

        if ($canAffect) {
            self::scheduleForcedRebuild();
        }
    }

    /**
     * This action is also used by WPML to set/connect element language details.
     * At PHP_INT_MAX our callback runs after the normal WPML handlers.
     *
     * @param mixed $args
     *
     * @return void
     */
    public static function maybeScheduleAfterWpmlLanguageDetails($args)
    {
        if ( ! is_array($args) || empty($args['element_id'])) {
            self::scheduleForcedRebuild();
            return;
        }

        $elementType = isset($args['element_type']) ? (string)$args['element_type'] : '';

        // WPML uses term_taxonomy_id for `tax_*` elements. Rebuild term
        // translation groups without treating that numeric value as a post ID.
        if (strpos($elementType, 'tax_') === 0) {
            $taxonomy = substr($elementType, 4);

            if (self::hasStoredTermRules()
                || (self::hasStoredExactSingularRules()
                    && self::taxonomyCanAffectPermalink($taxonomy))) {
                self::scheduleForcedRebuild();
            }
            return;
        }

        if ($elementType === '' || strpos($elementType, 'post_') === 0 || get_post_type((int)$args['element_id'])) {
            self::scheduleForPostId((int)$args['element_id']);
        }
    }

    /**
     * @param mixed  $oldValue
     * @param mixed  $newValue
     * @param string $optionName
     *
     * @return void
     */
    public static function maybeScheduleAfterUrlOptionChanged($oldValue, $newValue, $optionName = '')
    {
        if ($oldValue !== $newValue) {
            self::scheduleForcedRebuild();
        }
    }

    /**
     * Queue a full rebuild at shutdown.
     *
     * @return void
     */
    public static function scheduleForcedRebuild()
    {
        if (self::$isRebuilding || ! self::hasStoredMapOrRules()) {
            return;
        }

        self::$forceScheduledRebuild = true;
        self::$rebuildScheduled = true;
    }

    /**
     * @return void
     */
    public static function maybeRunScheduledRebuild()
    {
        if ( ! self::$rebuildScheduled || self::$isRebuilding) {
            return;
        }

        $globalData = self::decodeGlobalData(get_option(self::getOptionName()));

        if ( ! is_array($globalData)) {
            self::resetScheduledState();
            return;
        }

        $shouldRebuild = self::$forceScheduledRebuild
            || self::scheduledPostsCanAffectRules($globalData)
            || ! self::storedMapMatchesRulesAndContext($globalData);

        if ($shouldRebuild) {
            self::rebuildStoredMap();
        }

        self::resetScheduledState();
    }

    /**
     * Re-read the newest option value and use an optimistic compare-and-swap so
     * a concurrent Plugins Manager edit is never overwritten by stale shutdown
     * data.
     *
     * @return bool
     */
    public static function rebuildStoredMap()
    {
        if (self::$isRebuilding) {
            return false;
        }

        self::$isRebuilding = true;
        $updatedSuccessfully = false;

        // If generation is interrupted or a compare-and-swap loses a race, the
        // next authorised admin/cron request can retry from the newest option.
        update_option(self::getRebuildRequiredOptionName(), time(), 'no');

        try {
            global $wpdb;

            if ( ! isset($wpdb->options)) {
                return false;
            }

            for ($attempt = 0; $attempt < 3; $attempt++) {
                $row = $wpdb->get_row(
                    $wpdb->prepare(
                        "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1",
                        self::getOptionName()
                    ),
                    ARRAY_A
                );

                if ( ! is_array($row) || ! array_key_exists('option_value', $row)) {
                    $updatedSuccessfully = true;
                    break;
                }

                $oldRaw = (string)$row['option_value'];
                $globalData = self::decodeGlobalData($oldRaw);

                if ( ! is_array($globalData)) {
                    break;
                }

                $rebuiltData = self::rebuildMapInGlobalData($globalData);
                $newRaw = wp_json_encode($rebuiltData);

                if ( ! is_string($newRaw)) {
                    break;
                }

                if (hash_equals($oldRaw, $newRaw)) {
                    self::syncGlobalDataCache($rebuiltData);
                    $updatedSuccessfully = true;
                    break;
                }

                $updated = $wpdb->query(
                    $wpdb->prepare(
                        "UPDATE {$wpdb->options}
                         SET option_value = %s
                         WHERE option_name = %s
                           AND BINARY option_value = BINARY %s",
                        $newRaw,
                        self::getOptionName(),
                        $oldRaw
                    )
                );

                if ($updated === false) {
                    break;
                }

                if ((int)$updated === 1) {
                    self::clearOptionCaches();
                    self::syncGlobalDataCache($rebuiltData);
                    $updatedSuccessfully = true;
                    break;
                }

                // Another request changed the option between SELECT and UPDATE.
                // If it wrote the same map, treat this as success; otherwise retry.
                $newestRaw = self::readStoredRawOptionValue();

                if (is_string($newestRaw) && hash_equals($newRaw, $newestRaw)) {
                    self::clearOptionCaches();
                    self::syncGlobalDataCache($rebuiltData);
                    $updatedSuccessfully = true;
                    break;
                }
            }
        } finally {
            self::$isRebuilding = false;
        }

        if ($updatedSuccessfully) {
            delete_option(self::getRebuildRequiredOptionName());
            self::clearRetryEvent();
        } else {
            self::scheduleRetryEvent();
        }

        return $updatedSuccessfully;
    }

    /**
     * @param array $globalData
     *
     * @return array
     */
    private static function rebuildMapInGlobalData($globalData)
    {
        $ruleContext = self::collectRequestContextDefinition($globalData);

        if (self::isRuleContextDefinitionEmpty($ruleContext)) {
            unset($globalData[self::GLOBAL_DATA_MAP_KEY]);
            return $globalData;
        }

        $allSelectedTermTaxonomyIds = self::normaliseIds(array_merge(
            $ruleContext['term_taxonomy_ids'],
            $ruleContext['archive_term_taxonomy_ids']
        ));
        $termTaxonomyGroups = self::buildTermTaxonomyTranslationGroups(
            $allSelectedTermTaxonomyIds
        );
        $expandedTermTaxonomyIds = self::collectIdsFromTranslationGroups(
            $ruleContext['term_taxonomy_ids'],
            $termTaxonomyGroups
        );

        $globalData[self::GLOBAL_DATA_MAP_KEY] = array(
            'version'                            => self::MAP_VERSION,
            'context_hash'                       => self::getContextHash(),
            'rules_hash'                         => self::getRulesHash($ruleContext),
            'exact_post_ids'                     => $ruleContext['post_ids'],
            'post_types'                         => $ruleContext['post_types'],
            'selected_term_taxonomy_ids'         => $ruleContext['term_taxonomy_ids'],
            'selected_archive_term_taxonomy_ids' => $ruleContext['archive_term_taxonomy_ids'],
            'selected_archive_post_types'        => $ruleContext['archive_post_types'],
            'selected_author_ids'                 => $ruleContext['author_ids'],
            'term_taxonomy_ids'                  => $expandedTermTaxonomyIds,
            'term_taxonomy_groups'               => $termTaxonomyGroups,
            'taxonomy_term_urls'                 => self::buildTaxonomyTermRequestContextUrlMap(
                $ruleContext['archive_term_taxonomy_ids'],
                $termTaxonomyGroups
            ),
            'post_type_archive_urls'             => self::buildPostTypeArchiveRequestContextUrlMap(
                $ruleContext['archive_post_types']
            ),
            'author_archive_urls'                => self::buildAuthorArchiveRequestContextUrlMap(
                $ruleContext['author_ids']
            ),
            'singular_urls'                      => self::buildSingularRequestContextUrlMap(
                $ruleContext['post_ids'],
                ! empty($ruleContext['term_taxonomy_ids'])
            )
        );

        return $globalData;
    }

    /**
     * Build exact URL entries only for explicitly selected singular pages. Rules
     * covering whole post types or taxonomy terms are intentionally not expanded
     * into every matching permalink, which would make the global option enormous
     * on content-heavy sites. The early resolver handles those broader rules once
     * per request and reuses the resulting context for every plugin rule.
     *
     * @param array $referencedPostIds
     * @param bool  $includeTermTaxonomyIds
     *
     * @return array
     */
    private static function buildSingularRequestContextUrlMap($referencedPostIds, $includeTermTaxonomyIds = false)
    {
        $referencedPostIds = self::normaliseIds($referencedPostIds);
        $translationGroups = array();
        $postIdToGroupKey = array();

        foreach ($referencedPostIds as $referencedPostId) {
            if (isset($postIdToGroupKey[$referencedPostId])) {
                $groupKey = $postIdToGroupKey[$referencedPostId];
                $translationGroups[$groupKey]['referenced'][] = $referencedPostId;
                $translationGroups[$groupKey]['referenced'] = self::normaliseIds(
                    $translationGroups[$groupKey]['referenced']
                );
                continue;
            }

            $associatedPostIds = self::getAssociatedPostIds($referencedPostId);

            if (empty($associatedPostIds)) {
                $associatedPostIds = array($referencedPostId);
            }

            $associatedPostIds = self::normaliseIds(array_merge($associatedPostIds, array($referencedPostId)));
            $groupKey = implode(',', $associatedPostIds);

            if ( ! isset($translationGroups[$groupKey])) {
                $translationGroups[$groupKey] = array(
                    'all'        => $associatedPostIds,
                    'referenced' => array()
                );
            }

            foreach ($associatedPostIds as $associatedPostId) {
                $postIdToGroupKey[$associatedPostId] = $groupKey;
            }

            $translationGroups[$groupKey]['referenced'][] = $referencedPostId;
            $translationGroups[$groupKey]['referenced'] = self::normaliseIds(
                $translationGroups[$groupKey]['referenced']
            );
        }

        $urlMap = array();

        foreach ($translationGroups as $groupData) {
            $groupPostIds = isset($groupData['all']) ? self::normaliseIds($groupData['all']) : array();
            $groupReferencedIds = isset($groupData['referenced'])
                ? self::normaliseIds($groupData['referenced'])
                : array();

            foreach ($groupPostIds as $candidatePostId) {
                $candidatePost = get_post($candidatePostId);

                if ( ! ($candidatePost instanceof \WP_Post)
                    || $candidatePost->post_type === 'revision'
                    || $candidatePost->post_status === 'trash') {
                    continue;
                }

                $matchingPostIds = self::normaliseIds(array_merge(
                    array($candidatePostId),
                    $groupReferencedIds
                ));
                $candidateContext = array(
                    'post_id'             => (int)$candidatePostId,
                    'post_ids'            => $matchingPostIds,
                    'post_type'           => (string)$candidatePost->post_type,
                    'term_taxonomy_ids'   => $includeTermTaxonomyIds
                        ? self::getPostTermTaxonomyIds($candidatePostId)
                        : array()
                );

                foreach (self::getComparablePermalinks($candidatePostId) as $permalink) {
                    $urlKey = wpacuNormalizeUrlForPluginRulesContextMap($permalink);

                    if ($urlKey === '') {
                        continue;
                    }

                    if ( ! isset($urlMap[$urlKey]) || ! is_array($urlMap[$urlKey])) {
                        $urlMap[$urlKey] = $candidateContext;
                        continue;
                    }

                    $existingPostId = isset($urlMap[$urlKey]['post_id'])
                        ? (int)$urlMap[$urlKey]['post_id']
                        : 0;

                    if ($existingPostId === (int)$candidatePostId) {
                        $urlMap[$urlKey]['post_ids'] = self::normaliseIds(array_merge(
                            isset($urlMap[$urlKey]['post_ids']) ? (array)$urlMap[$urlKey]['post_ids'] : array(),
                            $matchingPostIds
                        ));
                        $urlMap[$urlKey]['term_taxonomy_ids'] = self::normaliseIds(array_merge(
                            isset($urlMap[$urlKey]['term_taxonomy_ids'])
                                ? (array)$urlMap[$urlKey]['term_taxonomy_ids']
                                : array(),
                            $candidateContext['term_taxonomy_ids']
                        ));
                        continue;
                    }

                    // WordPress should not expose two singular entries at exactly
                    // the same final URL. Do not guess if a third-party permalink
                    // plugin creates such a collision; the early resolver can try
                    // the rewrite/database path instead.
                    $urlMap[$urlKey]['ambiguous'] = 1;
                    $urlMap[$urlKey]['post_ids'] = self::normaliseIds(array_merge(
                        isset($urlMap[$urlKey]['post_ids']) ? (array)$urlMap[$urlKey]['post_ids'] : array(),
                        $matchingPostIds
                    ));
                }
            }
        }

        ksort($urlMap, SORT_STRING);

        return $urlMap;
    }

    /**
     * Build an exact URL map for selected taxonomy term archives while WordPress
     * and WPML permalink filters are fully available. The MU runtime can then
     * recognise translated taxonomy bases and translated slugs without relying
     * on rewrite rules that may only represent the default language.
     *
     * @param array $selectedTermTaxonomyIds
     * @param array $translationGroups
     *
     * @return array
     */
    private static function buildTaxonomyTermRequestContextUrlMap($selectedTermTaxonomyIds, $translationGroups)
    {
        $termTaxonomyIds = self::collectIdsFromTranslationGroups(
            $selectedTermTaxonomyIds,
            $translationGroups
        );
        $urlMap = array();

        foreach ($termTaxonomyIds as $termTaxonomyId) {
            $termTaxonomyData = self::getTermTaxonomyData($termTaxonomyId);

            if (empty($termTaxonomyData['term_id']) || empty($termTaxonomyData['taxonomy'])) {
                continue;
            }

            $term = get_term(
                (int)$termTaxonomyData['term_id'],
                (string)$termTaxonomyData['taxonomy']
            );

            if ( ! ($term instanceof \WP_Term)) {
                continue;
            }

            $context = array(
                'term_taxonomy_id' => (int)$termTaxonomyId,
                'term_id'          => (int)$term->term_id,
                'taxonomy'         => (string)$term->taxonomy
            );

            foreach (self::getComparableTaxonomyTermPermalinks($term, $termTaxonomyId) as $permalink) {
                $urlKey = wpacuNormalizeUrlForPluginRulesContextMap($permalink);

                if ($urlKey === '') {
                    continue;
                }

                if ( ! isset($urlMap[$urlKey])) {
                    $urlMap[$urlKey] = $context;
                    continue;
                }

                $existingTermTaxonomyId = ! empty($urlMap[$urlKey]['term_taxonomy_id'])
                    ? (int)$urlMap[$urlKey]['term_taxonomy_id']
                    : 0;

                if ($existingTermTaxonomyId !== (int)$termTaxonomyId) {
                    $urlMap[$urlKey]['ambiguous'] = 1;
                }
            }
        }

        ksort($urlMap, SORT_STRING);

        return $urlMap;
    }

    /**
     * Build an exact URL map for selected custom post type archives while
     * WordPress and WPML permalink filters are fully available. This lets the
     * early MU runtime recognise language directories, language domains and
     * translated archive slugs without depending on the default rewrite table.
     *
     * @param array $postTypes
     *
     * @return array
     */
    private static function buildPostTypeArchiveRequestContextUrlMap($postTypes)
    {
        $postTypes = array_values(array_unique(array_filter(array_map('sanitize_key', (array)$postTypes))));
        sort($postTypes, SORT_STRING);
        $urlMap = array();

        foreach ($postTypes as $postType) {
            if ($postType === '' || ! post_type_exists($postType)) {
                continue;
            }

            $postTypeObject = get_post_type_object($postType);

            if ( ! is_object($postTypeObject) || empty($postTypeObject->has_archive)) {
                continue;
            }

            $context = array(
                'page_type'       => 'custom_post_type_archive_' . $postType,
                'post_type'       => $postType,
                'is_archive_type' => true
            );

            foreach (self::getComparablePostTypeArchivePermalinks($postType) as $permalink) {
                $urlKey = wpacuNormalizeUrlForPluginRulesContextMap($permalink);

                if ($urlKey === '') {
                    continue;
                }

                if ( ! isset($urlMap[$urlKey])) {
                    $urlMap[$urlKey] = $context;
                    continue;
                }

                $existingPostType = isset($urlMap[$urlKey]['post_type'])
                    ? (string)$urlMap[$urlKey]['post_type']
                    : '';

                if ($existingPostType !== $postType) {
                    $urlMap[$urlKey]['ambiguous'] = 1;
                }
            }
        }

        ksort($urlMap, SORT_STRING);

        return $urlMap;
    }

    /**
     * Build exact URL entries for the selected author archive IDs. Author rules
     * target a finite set of users, so persisting their final WPML URLs is both
     * small and safer than guessing an arbitrary translated author base early.
     *
     * @param array $authorIds
     *
     * @return array
     */
    private static function buildAuthorArchiveRequestContextUrlMap($authorIds)
    {
        $urlMap = array();

        foreach (self::normaliseIds($authorIds) as $authorId) {
            $user = get_userdata($authorId);

            if ( ! ($user instanceof \WP_User)) {
                continue;
            }

            $context = array(
                'user_id'         => (int)$authorId,
                'user_nicename'   => (string)$user->user_nicename,
                'page_type'       => 'author',
                'is_archive_type' => true
            );

            foreach (self::getComparableAuthorArchivePermalinks($authorId, (string)$user->user_nicename) as $permalink) {
                $urlKey = wpacuNormalizeUrlForPluginRulesContextMap($permalink);

                if ($urlKey === '') {
                    continue;
                }

                if ( ! isset($urlMap[$urlKey])) {
                    $urlMap[$urlKey] = $context;
                    continue;
                }

                $existingUserId = ! empty($urlMap[$urlKey]['user_id'])
                    ? (int)$urlMap[$urlKey]['user_id']
                    : 0;

                if ($existingUserId !== (int)$authorId) {
                    $urlMap[$urlKey]['ambiguous'] = 1;
                }
            }
        }

        ksort($urlMap, SORT_STRING);

        return $urlMap;
    }

    /**
     * @param int    $authorId
     * @param string $userNicename
     *
     * @return array
     */
    private static function getComparableAuthorArchivePermalinks($authorId, $userNicename)
    {
        $authorId = absint($authorId);
        $userNicename = (string)$userNicename;

        if ($authorId < 1 || $userNicename === '') {
            return array();
        }

        $permalinks = array();
        $originalLanguage = apply_filters('wpml_current_language', null);
        $languageCodes = self::getWpmlActiveLanguageCodes();

        if (empty($languageCodes)) {
            $languageCodes = array('');
        }

        try {
            foreach ($languageCodes as $languageCode) {
                if ($languageCode !== '') {
                    do_action('wpml_switch_language', $languageCode);
                }

                $authorUrl = get_author_posts_url($authorId, $userNicename);

                if ( ! is_string($authorUrl) || $authorUrl === '') {
                    continue;
                }

                $permalinks[] = $authorUrl;

                if ($languageCode !== '') {
                    $wpmlPermalinkBasic = apply_filters('wpml_permalink', $authorUrl, $languageCode);

                    if (is_string($wpmlPermalinkBasic) && $wpmlPermalinkBasic !== '') {
                        $permalinks[] = $wpmlPermalinkBasic;
                    }

                    $wpmlPermalinkFull = apply_filters('wpml_permalink', $authorUrl, $languageCode, true);

                    if (is_string($wpmlPermalinkFull) && $wpmlPermalinkFull !== '') {
                        $permalinks[] = $wpmlPermalinkFull;
                    }
                }
            }
        } finally {
            if ( ! empty($languageCodes) && reset($languageCodes) !== '') {
                do_action('wpml_switch_language', is_string($originalLanguage) && $originalLanguage !== ''
                    ? $originalLanguage
                    : null);
            }
        }

        $permalinks = apply_filters(
            'wpacu_plugins_manager_author_archive_url_candidates',
            $permalinks,
            $authorId,
            $userNicename
        );

        if ( ! is_array($permalinks)) {
            return array();
        }

        $validPermalinks = array();

        foreach ($permalinks as $url) {
            if (is_string($url) && trim($url) !== '') {
                $validPermalinks[] = trim($url);
            }
        }

        return array_values(array_unique($validPermalinks));
    }

    /**
     * @param string $postType
     *
     * @return array
     */
    private static function getComparablePostTypeArchivePermalinks($postType)
    {
        $postType = sanitize_key($postType);

        if ($postType === '') {
            return array();
        }

        $permalink = get_post_type_archive_link($postType);

        if ( ! is_string($permalink) || $permalink === '') {
            return array();
        }

        $permalinks = array($permalink);

        foreach (self::getWpmlActiveLanguageCodes() as $languageCode) {
            /*
             * For CPT archives, WPML's full URL resolution can return the URL
             * from the current language instead of the requested language.
             * Keep the lightweight conversion as a separate candidate because
             * it reliably applies the configured language directory/domain/query
             * information when the archive slug itself stays unchanged.
             */
            $wpmlPermalinkBasic = apply_filters('wpml_permalink', $permalink, $languageCode);

            if (is_string($wpmlPermalinkBasic) && $wpmlPermalinkBasic !== '') {
                $permalinks[] = $wpmlPermalinkBasic;
            }

            // Retain full resolution as well for installations where WPML can
            // correctly resolve a translated custom post type archive slug.
            $wpmlPermalinkFull = apply_filters('wpml_permalink', $permalink, $languageCode, true);

            if (is_string($wpmlPermalinkFull) && $wpmlPermalinkFull !== '') {
                $permalinks[] = $wpmlPermalinkFull;
            }
        }

        $permalinks = apply_filters(
            'wpacu_plugins_manager_post_type_archive_url_candidates',
            $permalinks,
            $postType
        );

        if ( ! is_array($permalinks)) {
            return array();
        }

        $validPermalinks = array();

        foreach ($permalinks as $url) {
            if (is_string($url) && trim($url) !== '') {
                $validPermalinks[] = trim($url);
            }
        }

        return array_values(array_unique($validPermalinks));
    }

    /**
     * Return all active WPML language codes. The public filter is preferred,
     * with a direct table lookup as a fallback for admin requests where WPML's
     * language filter is not yet populated.
     *
     * @return array
     */
    private static function getWpmlActiveLanguageCodes()
    {
        if ( ! self::isWpmlAvailable()) {
            return array();
        }

        $languageCodes = array();
        $activeLanguages = apply_filters(
            'wpml_active_languages',
            null,
            array('skip_missing' => 0)
        );

        if (is_array($activeLanguages)) {
            foreach ($activeLanguages as $languageKey => $languageData) {
                $languageCode = '';

                if (is_string($languageKey) && $languageKey !== '') {
                    $languageCode = $languageKey;
                }

                if (is_array($languageData)) {
                    if ( ! empty($languageData['code'])) {
                        $languageCode = (string)$languageData['code'];
                    } elseif ( ! empty($languageData['language_code'])) {
                        $languageCode = (string)$languageData['language_code'];
                    }
                }

                $languageCode = sanitize_key($languageCode);

                if ($languageCode !== '') {
                    $languageCodes[] = $languageCode;
                }
            }
        }

        foreach (array('wpml_default_language', 'wpml_current_language') as $languageFilter) {
            $languageCode = apply_filters($languageFilter, null);
            $languageCode = is_string($languageCode) ? sanitize_key($languageCode) : '';

            if ($languageCode !== '') {
                $languageCodes[] = $languageCode;
            }
        }

        global $wpdb;

        if (isset($wpdb->prefix) && method_exists($wpdb, 'get_col')) {
            $tableName = $wpdb->prefix . 'icl_languages';
            $suppressErrors = method_exists($wpdb, 'suppress_errors') ? $wpdb->suppress_errors() : null;
            $dbLanguageCodes = $wpdb->get_col(
                "SELECT code FROM `{$tableName}` WHERE active = 1"
            );

            if (method_exists($wpdb, 'suppress_errors')) {
                $wpdb->suppress_errors($suppressErrors);
            }

            foreach ((array)$dbLanguageCodes as $languageCode) {
                $languageCode = sanitize_key((string)$languageCode);

                if ($languageCode !== '') {
                    $languageCodes[] = $languageCode;
                }
            }
        }

        $languageCodes = array_values(array_unique($languageCodes));
        sort($languageCodes, SORT_STRING);

        return $languageCodes;
    }

    /**
     * @param \WP_Term $term
     * @param int      $termTaxonomyId
     *
     * @return array
     */
    private static function getComparableTaxonomyTermPermalinks($term, $termTaxonomyId)
    {
        $permalink = get_term_link($term);

        if (is_wp_error($permalink) || ! is_string($permalink) || $permalink === '') {
            return array();
        }

        $languageCode = self::getWpmlTermLanguageCode(
            $termTaxonomyId,
            (string)$term->taxonomy
        );

        if ($languageCode !== '') {
            $wpmlPermalink = apply_filters('wpml_permalink', $permalink, $languageCode, true);

            if (is_string($wpmlPermalink) && $wpmlPermalink !== '') {
                $permalink = $wpmlPermalink;
            }
        }

        $permalinks = apply_filters(
            'wpacu_plugins_manager_taxonomy_term_url_candidates',
            array($permalink),
            (int)$termTaxonomyId,
            (int)$term->term_id,
            (string)$term->taxonomy,
            $languageCode
        );

        if ( ! is_array($permalinks)) {
            return array();
        }

        $validPermalinks = array();

        foreach ($permalinks as $url) {
            if (is_string($url) && trim($url) !== '') {
                $validPermalinks[] = trim($url);
            }
        }

        return array_values(array_unique($validPermalinks));
    }

    /**
     * @param int    $termTaxonomyId
     * @param string $taxonomy
     *
     * @return string
     */
    private static function getWpmlTermLanguageCode($termTaxonomyId, $taxonomy)
    {
        if ( ! self::isWpmlAvailable()) {
            return '';
        }

        $termTaxonomyId = absint($termTaxonomyId);
        $taxonomy = sanitize_key($taxonomy);

        if ($termTaxonomyId < 1 || $taxonomy === '') {
            return '';
        }

        $elementType = apply_filters('wpml_element_type', $taxonomy);

        if ( ! is_string($elementType)
            || $elementType === ''
            || strpos($elementType, 'tax_') !== 0) {
            $elementType = 'tax_' . $taxonomy;
        }

        $languageCode = apply_filters(
            'wpml_element_language_code',
            null,
            array(
                'element_id'   => $termTaxonomyId,
                'element_type' => $taxonomy
            )
        );

        if (is_string($languageCode) && $languageCode !== '') {
            return $languageCode;
        }

        global $wpdb;

        if ( ! isset($wpdb->prefix) || ! method_exists($wpdb, 'get_var')) {
            return '';
        }

        $tableName = $wpdb->prefix . 'icl_translations';
        $suppressErrors = method_exists($wpdb, 'suppress_errors') ? $wpdb->suppress_errors() : null;
        $languageCode = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT language_code
                 FROM `{$tableName}`
                 WHERE element_id = %d
                   AND element_type = %s
                 LIMIT 1",
                $termTaxonomyId,
                $elementType
            )
        );

        if (method_exists($wpdb, 'suppress_errors')) {
            $wpdb->suppress_errors($suppressErrors);
        }

        return is_string($languageCode) ? $languageCode : '';
    }

    /**
     * @param int $postId
     *
     * @return array
     */
    private static function getComparablePermalinks($postId)
    {
        $post = get_post($postId);

        if ( ! ($post instanceof \WP_Post) || $post->post_type === 'revision' || $post->post_status === 'trash') {
            return array();
        }

        $permalink = get_permalink($post);

        if ( ! is_string($permalink) || $permalink === '') {
            return array();
        }

        $languageCode = self::getWpmlPostLanguageCode($postId, $post->post_type);

        if ($languageCode !== '') {
            $wpmlPermalink = apply_filters('wpml_permalink', $permalink, $languageCode, true);

            if (is_string($wpmlPermalink) && $wpmlPermalink !== '') {
                $permalink = $wpmlPermalink;
            }
        }

        $permalinks = apply_filters(
            'wpacu_plugins_manager_singular_post_url_candidates',
            array($permalink),
            (int)$postId,
            $languageCode
        );

        if ( ! is_array($permalinks)) {
            return array();
        }

        $validPermalinks = array();

        foreach ($permalinks as $url) {
            if (is_string($url) && trim($url) !== '') {
                $validPermalinks[] = trim($url);
            }
        }

        return array_values(array_unique($validPermalinks));
    }

    /**
     * @param int $postId
     *
     * @return array
     */
    private static function getAssociatedPostIds($postId)
    {
        $postId = absint($postId);

        if ($postId < 1) {
            return array();
        }

        $postIds = array($postId);
        $syncTranslations = (bool)apply_filters(
            'wpacu_manage_assets_update_sync_wpml_translated_posts',
            true
        );

        if ( ! $syncTranslations) {
            return $postIds;
        }

        $filteredPostIds = apply_filters('wpacu_get_all_assoc_post_ids', $postId);

        if (is_array($filteredPostIds)) {
            $postIds = array_merge($postIds, $filteredPostIds);
        }

        if ( ! self::isWpmlAvailable()) {
            return self::normaliseIds($postIds);
        }

        $postType = get_post_type($postId);

        if ( ! is_string($postType) || $postType === '') {
            return self::normaliseIds($postIds);
        }

        $elementType = apply_filters('wpml_element_type', $postType);

        if ( ! is_string($elementType)
            || $elementType === ''
            || strpos($elementType, 'post_') !== 0) {
            $elementType = 'post_' . $postType;
        }

        $trid = apply_filters('wpml_element_trid', false, $postId, $elementType);

        if ($trid) {
            $translations = apply_filters('wpml_get_element_translations', array(), $trid, $elementType);

            if (is_array($translations)) {
                foreach ($translations as $translation) {
                    if (is_object($translation) && isset($translation->element_id)) {
                        $postIds[] = (int)$translation->element_id;
                    } elseif (is_array($translation) && isset($translation['element_id'])) {
                        $postIds[] = (int)$translation['element_id'];
                    }
                }
            }
        }

        // Database fallback for REST/cron/import flows where the usual WPML
        // filters are not registered yet, while WPML's translation table exists.
        global $wpdb;

        if (isset($wpdb->prefix) && method_exists($wpdb, 'get_col')) {
            $tableName = $wpdb->prefix . 'icl_translations';
            $suppressErrors = method_exists($wpdb, 'suppress_errors') ? $wpdb->suppress_errors() : null;

            $dbPostIds = $wpdb->get_col(
                $wpdb->prepare(
                    "SELECT trans2.element_id
                     FROM `{$tableName}` AS trans1
                     INNER JOIN `{$tableName}` AS trans2
                       ON trans2.trid = trans1.trid
                      AND trans2.element_type = trans1.element_type
                     WHERE trans1.element_id = %d
                       AND trans1.element_type = %s",
                    $postId,
                    (string)$elementType
                )
            );

            if (method_exists($wpdb, 'suppress_errors')) {
                $wpdb->suppress_errors($suppressErrors);
            }

            if (is_array($dbPostIds)) {
                $postIds = array_merge($postIds, $dbPostIds);
            }
        }

        return self::normaliseIds($postIds);
    }

    /**
     * Return all WPML-associated term_taxonomy_id values for a Plugins Manager
     * term rule. WPML stores taxonomy elements by term_taxonomy_id, not term_id.
     *
     * @param int $termTaxonomyId
     *
     * @return array
     */
    private static function getAssociatedTermTaxonomyIds($termTaxonomyId)
    {
        $termTaxonomyId = absint($termTaxonomyId);

        if ($termTaxonomyId < 1) {
            return array();
        }

        $termTaxonomyIds = array($termTaxonomyId);
        $syncTranslations = (bool)apply_filters(
            'wpacu_manage_assets_update_sync_wpml_translated_tax',
            true
        );

        if ( ! $syncTranslations || ! self::isWpmlAvailable()) {
            return $termTaxonomyIds;
        }

        $termTaxonomyData = self::getTermTaxonomyData($termTaxonomyId);

        if (empty($termTaxonomyData['taxonomy'])) {
            return $termTaxonomyIds;
        }

        $taxonomy = (string)$termTaxonomyData['taxonomy'];
        $elementType = apply_filters('wpml_element_type', $taxonomy);

        if ( ! is_string($elementType)
            || $elementType === ''
            || strpos($elementType, 'tax_') !== 0) {
            $elementType = 'tax_' . $taxonomy;
        }

        $trid = apply_filters('wpml_element_trid', false, $termTaxonomyId, $elementType);

        if ($trid) {
            $translations = apply_filters('wpml_get_element_translations', array(), $trid, $elementType);

            if (is_array($translations)) {
                foreach ($translations as $translation) {
                    if (is_object($translation) && isset($translation->element_id)) {
                        $termTaxonomyIds[] = (int)$translation->element_id;
                    } elseif (is_array($translation) && isset($translation['element_id'])) {
                        $termTaxonomyIds[] = (int)$translation['element_id'];
                    }
                }
            }
        }

        global $wpdb;

        if (isset($wpdb->prefix) && method_exists($wpdb, 'get_col')) {
            $tableName = $wpdb->prefix . 'icl_translations';
            $suppressErrors = method_exists($wpdb, 'suppress_errors') ? $wpdb->suppress_errors() : null;

            $dbTermTaxonomyIds = $wpdb->get_col(
                $wpdb->prepare(
                    "SELECT trans2.element_id
                     FROM `{$tableName}` AS trans1
                     INNER JOIN `{$tableName}` AS trans2
                       ON trans2.trid = trans1.trid
                      AND trans2.element_type = trans1.element_type
                     WHERE trans1.element_id = %d
                       AND trans1.element_type = %s",
                    $termTaxonomyId,
                    (string)$elementType
                )
            );

            if (method_exists($wpdb, 'suppress_errors')) {
                $wpdb->suppress_errors($suppressErrors);
            }

            if (is_array($dbTermTaxonomyIds)) {
                $termTaxonomyIds = array_merge($termTaxonomyIds, $dbTermTaxonomyIds);
            }
        }

        $termTaxonomyIds = self::normaliseIds($termTaxonomyIds);

        if (empty($termTaxonomyIds) || ! isset($wpdb->term_taxonomy)) {
            return array($termTaxonomyId);
        }

        // Keep only real term_taxonomy rows from the same taxonomy. Besides
        // validating WPML data, this prevents numeric collisions across element types.
        $placeholders = implode(', ', array_fill(0, count($termTaxonomyIds), '%d'));
        $queryArgs = array_merge(array($taxonomy), $termTaxonomyIds);
        $validIds = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT term_taxonomy_id
                 FROM {$wpdb->term_taxonomy}
                 WHERE taxonomy = %s
                   AND term_taxonomy_id IN ({$placeholders})",
                $queryArgs
            )
        );

        $validIds = self::normaliseIds($validIds);

        return ! empty($validIds) ? $validIds : array($termTaxonomyId);
    }

    /**
     * @param int $termTaxonomyId
     *
     * @return array
     */
    private static function getTermTaxonomyData($termTaxonomyId)
    {
        static $cache = array();

        $termTaxonomyId = absint($termTaxonomyId);

        if ($termTaxonomyId < 1) {
            return array();
        }

        if (array_key_exists($termTaxonomyId, $cache)) {
            return $cache[$termTaxonomyId];
        }

        global $wpdb;

        if ( ! isset($wpdb->term_taxonomy)) {
            $cache[$termTaxonomyId] = array();
            return $cache[$termTaxonomyId];
        }

        $row = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT term_id, term_taxonomy_id, taxonomy
                 FROM {$wpdb->term_taxonomy}
                 WHERE term_taxonomy_id = %d
                 LIMIT 1",
                $termTaxonomyId
            ),
            ARRAY_A
        );

        $cache[$termTaxonomyId] = is_array($row) ? $row : array();

        return $cache[$termTaxonomyId];
    }

    /**
     * @param int $postId
     *
     * @return array
     */
    private static function getPostTermTaxonomyIds($postId)
    {
        $postId = absint($postId);

        if ($postId < 1) {
            return array();
        }

        global $wpdb;

        if ( ! isset($wpdb->term_relationships)) {
            return array();
        }

        return self::normaliseIds($wpdb->get_col(
            $wpdb->prepare(
                "SELECT term_taxonomy_id
                 FROM {$wpdb->term_relationships}
                 WHERE object_id = %d",
                $postId
            )
        ));
    }

    /**
     * @param array $selectedTermTaxonomyIds
     *
     * @return array
     */
    private static function buildTermTaxonomyTranslationGroups($selectedTermTaxonomyIds)
    {
        $groups = array();

        foreach (self::normaliseIds($selectedTermTaxonomyIds) as $termTaxonomyId) {
            $associatedIds = self::getAssociatedTermTaxonomyIds($termTaxonomyId);

            if (empty($associatedIds)) {
                $associatedIds = array($termTaxonomyId);
            }

            $associatedIds = self::normaliseIds(array_merge($associatedIds, array($termTaxonomyId)));

            foreach ($associatedIds as $associatedId) {
                $existingIds = isset($groups[(string)$associatedId])
                    ? (array)$groups[(string)$associatedId]
                    : array();

                $groups[(string)$associatedId] = self::normaliseIds(array_merge(
                    $existingIds,
                    $associatedIds
                ));
            }
        }

        ksort($groups, SORT_NUMERIC);

        return $groups;
    }

    /**
     * @param array $selectedIds
     * @param array $translationGroups
     *
     * @return array
     */
    private static function collectIdsFromTranslationGroups($selectedIds, $translationGroups)
    {
        $selectedIds = self::normaliseIds($selectedIds);
        $expandedIds = $selectedIds;

        foreach ($selectedIds as $selectedId) {
            if (isset($translationGroups[(string)$selectedId])) {
                $expandedIds = array_merge(
                    $expandedIds,
                    (array)$translationGroups[(string)$selectedId]
                );
            }
        }

        return self::normaliseIds($expandedIds);
    }

    /**
     * @param int    $postId
     * @param string $postType
     *
     * @return string
     */
    private static function getWpmlPostLanguageCode($postId, $postType)
    {
        if ( ! self::isWpmlAvailable()) {
            return '';
        }

        $languageCode = apply_filters(
            'wpml_element_language_code',
            null,
            array(
                'element_id'   => (int)$postId,
                'element_type' => (string)$postType
            )
        );

        if (is_string($languageCode) && $languageCode !== '') {
            return $languageCode;
        }

        global $wpdb;

        if ( ! isset($wpdb->prefix) || ! method_exists($wpdb, 'get_var')) {
            return '';
        }

        $tableName = $wpdb->prefix . 'icl_translations';

        $elementType = apply_filters('wpml_element_type', $postType);

        if ( ! is_string($elementType)
            || $elementType === ''
            || strpos($elementType, 'post_') !== 0) {
            $elementType = 'post_' . $postType;
        }

        $suppressErrors = method_exists($wpdb, 'suppress_errors') ? $wpdb->suppress_errors() : null;

        $languageCode = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT language_code
                 FROM `{$tableName}`
                 WHERE element_id = %d
                   AND element_type = %s
                 LIMIT 1",
                (int)$postId,
                (string)$elementType
            )
        );

        if (method_exists($wpdb, 'suppress_errors')) {
            $wpdb->suppress_errors($suppressErrors);
        }

        return is_string($languageCode) ? $languageCode : '';
    }

    /**
     * @return bool
     */
    private static function isWpmlAvailable()
    {
        if (defined('ICL_SITEPRESS_VERSION') || class_exists('SitePress')) {
            return true;
        }

        return function_exists('wpacuIsPluginActive')
            && wpacuIsPluginActive('sitepress-multilingual-cms/sitepress.php');
    }

    /**
     * Collect only the rule values needed to build or validate the early context.
     *
     * @param array $globalData
     *
     * @return array
     */
    private static function collectRequestContextDefinition($globalData)
    {
        $definition = array(
            'post_ids'                  => empty($globalData['plugins_keep_loaded_pages']['posts']) ? array()
                : self::normaliseIds(array_keys($globalData['plugins_keep_loaded_pages']['posts'])),
            'post_types'                => array(),
            'term_taxonomy_ids'         => array(),
            'archive_term_taxonomy_ids' => array(),
            'archive_post_types'        => array(),
            'author_ids'                => array()
        );

        if (empty($globalData['plugins']) || ! is_array($globalData['plugins'])) {
            return $definition;
        }

        foreach ($globalData['plugins'] as $pluginRule) {
            if ( ! is_array($pluginRule)) {
                continue;
            }

            $statuses = isset($pluginRule['status']) ? (array)$pluginRule['status'] : array();

            foreach (array('unload_via_post', 'load_via_post') as $ruleKey) {
                if (in_array($ruleKey, $statuses, true) && ! empty($pluginRule[$ruleKey]['values'])) {
                    $definition['post_ids'] = array_merge(
                        $definition['post_ids'],
                        (array)$pluginRule[$ruleKey]['values']
                    );
                }
            }

            foreach (array('unload_via_post_type', 'load_via_post_type') as $ruleKey) {
                if ( ! in_array($ruleKey, $statuses, true) || empty($pluginRule[$ruleKey]['values'])) {
                    continue;
                }

                foreach ((array)$pluginRule[$ruleKey]['values'] as $postType) {
                    $postType = trim((string)$postType);

                    if ($postType !== '') {
                        $definition['post_types'][] = $postType;
                    }
                }
            }

            foreach (array('unload_via_post_tax_term', 'load_via_post_tax_term') as $ruleKey) {
                if (in_array($ruleKey, $statuses, true) && ! empty($pluginRule[$ruleKey]['values'])) {
                    $definition['term_taxonomy_ids'] = array_merge(
                        $definition['term_taxonomy_ids'],
                        (array)$pluginRule[$ruleKey]['values']
                    );
                }
            }
            foreach (array('unload_via_post_tax', 'load_via_post_tax') as $ruleKey) {
                if (!in_array($ruleKey, $statuses, true)) { continue; }
                foreach (isset($pluginRule[$ruleKey]['values']) ? (array)$pluginRule[$ruleKey]['values'] : array() as $scope) {
                    if (is_string($scope) && preg_match('/^([a-zA-Z0-9_-]+):[a-zA-Z0-9_-]+$/D', $scope, $parts)) {
                        $definition['post_types'][] = $parts[1];
                    }
                }
            }

            foreach (array('unload_via_tax_term', 'load_via_tax_term') as $ruleKey) {
                if (in_array($ruleKey, $statuses, true) && ! empty($pluginRule[$ruleKey]['values'])) {
                    $definition['archive_term_taxonomy_ids'] = array_merge(
                        $definition['archive_term_taxonomy_ids'],
                        (array)$pluginRule[$ruleKey]['values']
                    );
                }
            }

            foreach (array('unload_via_archive', 'load_via_archive') as $ruleKey) {
                if ( ! in_array($ruleKey, $statuses, true) || empty($pluginRule[$ruleKey]['values'])) {
                    continue;
                }

                foreach ((array)$pluginRule[$ruleKey]['values'] as $archiveType) {
                    $archiveType = trim((string)$archiveType);
                    $prefix = 'custom_post_type_archive_';

                    if (strpos($archiveType, $prefix) !== 0) {
                        continue;
                    }

                    $postType = sanitize_key(substr($archiveType, strlen($prefix)));

                    if ($postType !== '') {
                        $definition['archive_post_types'][] = $postType;
                    }
                }
            }

            foreach (array('unload_via_author_archive', 'load_via_author_archive') as $ruleKey) {
                if (in_array($ruleKey, $statuses, true) && ! empty($pluginRule[$ruleKey]['values'])) {
                    $definition['author_ids'] = array_merge(
                        $definition['author_ids'],
                        (array)$pluginRule[$ruleKey]['values']
                    );
                }
            }
        }

        $definition['post_ids'] = self::normaliseIds($definition['post_ids']);
        $definition['term_taxonomy_ids'] = self::normaliseIds($definition['term_taxonomy_ids']);
        $definition['archive_term_taxonomy_ids'] = self::normaliseIds($definition['archive_term_taxonomy_ids']);
        $definition['author_ids'] = self::normaliseIds($definition['author_ids']);
        $definition['post_types'] = array_values(array_unique($definition['post_types']));
        sort($definition['post_types'], SORT_STRING);
        $definition['archive_post_types'] = array_values(array_unique($definition['archive_post_types']));
        sort($definition['archive_post_types'], SORT_STRING);

        return $definition;
    }

    /**
     * @param array $definition
     *
     * @return bool
     */
    private static function isRuleContextDefinitionEmpty($definition)
    {
        return empty($definition['post_ids'])
            && empty($definition['post_types'])
            && empty($definition['term_taxonomy_ids'])
            && empty($definition['archive_term_taxonomy_ids'])
            && empty($definition['archive_post_types'])
            && empty($definition['author_ids']);
    }

    /**
     * @param array $definition
     *
     * @return string
     */
    private static function getRulesHash($definition)
    {
        return md5(serialize($definition));
    }

    /**
     * @param array $globalData
     *
     * @return bool
     */
    private static function storedMapMatchesRulesAndContext($globalData)
    {
        if ( ! is_array($globalData)) {
            return false;
        }

        $ruleContext = self::collectRequestContextDefinition($globalData);

        if (self::isRuleContextDefinitionEmpty($ruleContext)) {
            return ! isset($globalData[self::GLOBAL_DATA_MAP_KEY]);
        }

        if (empty($globalData[self::GLOBAL_DATA_MAP_KEY]) || ! is_array($globalData[self::GLOBAL_DATA_MAP_KEY])) {
            return false;
        }

        $storedMap = $globalData[self::GLOBAL_DATA_MAP_KEY];

        if ( ! isset($storedMap['version']) || (int)$storedMap['version'] !== self::MAP_VERSION) {
            return false;
        }

        if (empty($storedMap['context_hash']) || ! hash_equals(self::getContextHash(), (string)$storedMap['context_hash'])) {
            return false;
        }

        if (empty($storedMap['rules_hash']) || ! hash_equals(self::getRulesHash($ruleContext), (string)$storedMap['rules_hash'])) {
            return false;
        }

        $storedPostIds = isset($storedMap['exact_post_ids'])
            ? self::normaliseIds($storedMap['exact_post_ids'])
            : array();
        $storedTermTaxonomyIds = isset($storedMap['selected_term_taxonomy_ids'])
            ? self::normaliseIds($storedMap['selected_term_taxonomy_ids'])
            : array();
        $storedArchiveTermTaxonomyIds = isset($storedMap['selected_archive_term_taxonomy_ids'])
            ? self::normaliseIds($storedMap['selected_archive_term_taxonomy_ids'])
            : array();
        $storedPostTypes = isset($storedMap['post_types']) && is_array($storedMap['post_types'])
            ? array_values(array_unique(array_map('strval', $storedMap['post_types'])))
            : array();
        sort($storedPostTypes, SORT_STRING);
        $storedArchivePostTypes = isset($storedMap['selected_archive_post_types'])
            && is_array($storedMap['selected_archive_post_types'])
            ? array_values(array_unique(array_map('strval', $storedMap['selected_archive_post_types'])))
            : array();
        sort($storedArchivePostTypes, SORT_STRING);
        $storedAuthorIds = isset($storedMap['selected_author_ids'])
            ? self::normaliseIds($storedMap['selected_author_ids'])
            : array();

        return $storedPostIds === $ruleContext['post_ids']
            && $storedPostTypes === $ruleContext['post_types']
            && $storedTermTaxonomyIds === $ruleContext['term_taxonomy_ids']
            && $storedArchiveTermTaxonomyIds === $ruleContext['archive_term_taxonomy_ids']
            && $storedArchivePostTypes === $ruleContext['archive_post_types']
            && $storedAuthorIds === $ruleContext['author_ids']
            && isset($storedMap['term_taxonomy_ids'])
            && is_array($storedMap['term_taxonomy_ids'])
            && isset($storedMap['term_taxonomy_groups'])
            && is_array($storedMap['term_taxonomy_groups'])
            && isset($storedMap['taxonomy_term_urls'])
            && is_array($storedMap['taxonomy_term_urls'])
            && isset($storedMap['post_type_archive_urls'])
            && is_array($storedMap['post_type_archive_urls'])
            && isset($storedMap['author_archive_urls'])
            && is_array($storedMap['author_archive_urls'])
            && isset($storedMap['singular_urls'])
            && is_array($storedMap['singular_urls']);
    }

    /**
     * @param array $globalData
     *
     * @return bool
     */
    private static function scheduledPostsCanAffectRules($globalData)
    {
        if (empty(self::$scheduledPostIds)) {
            return false;
        }

        $ruleContext = self::collectRequestContextDefinition($globalData);
        $referencedPostIds = $ruleContext['post_ids'];
        $mappedPostIds = self::collectPostIdsFromStoredMap($globalData);
        $relevantPostIds = self::normaliseIds(array_merge($referencedPostIds, $mappedPostIds));

        if (empty($relevantPostIds)) {
            return isset($globalData[self::GLOBAL_DATA_MAP_KEY]);
        }

        foreach (self::$scheduledPostIds as $postId) {
            $postId = absint($postId);

            if ($postId < 1) {
                continue;
            }

            if (in_array($postId, $relevantPostIds, true)) {
                return true;
            }

            $associatedPostIds = self::getAssociatedPostIds($postId);

            if (array_intersect($associatedPostIds, $relevantPostIds)) {
                return true;
            }

            // A parent page/CPT slug change alters selected hierarchical descendants.
            if (function_exists('get_post_ancestors')) {
                foreach ($relevantPostIds as $relevantPostId) {
                    $ancestors = self::normaliseIds(get_post_ancestors($relevantPostId));

                    if (in_array($postId, $ancestors, true)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * @param array $globalData
     *
     * @return array
     */
    private static function collectPostIdsFromStoredMap($globalData)
    {
        $postIds = array();

        if ( ! empty($globalData[self::GLOBAL_DATA_MAP_KEY]['singular_urls'])
            && is_array($globalData[self::GLOBAL_DATA_MAP_KEY]['singular_urls'])) {
            foreach ($globalData[self::GLOBAL_DATA_MAP_KEY]['singular_urls'] as $context) {
                if ( ! is_array($context)) {
                    continue;
                }

                if ( ! empty($context['post_id'])) {
                    $postIds[] = (int)$context['post_id'];
                }

                if ( ! empty($context['post_ids'])) {
                    $postIds = array_merge($postIds, (array)$context['post_ids']);
                }
            }
        }

        return self::normaliseIds($postIds);
    }

    /**
     * @param int $termTaxonomyId
     *
     * @return bool
     */
    private static function termTaxonomyIdCanAffectStoredRules($termTaxonomyId)
    {
        $termTaxonomyId = absint($termTaxonomyId);

        if ($termTaxonomyId < 1) {
            return false;
        }

        $globalData = self::decodeGlobalData(get_option(self::getOptionName()));

        if ( ! is_array($globalData)) {
            return false;
        }

        $ruleContext = self::collectRequestContextDefinition($globalData);

        if (in_array($termTaxonomyId, $ruleContext['term_taxonomy_ids'], true)
            || in_array($termTaxonomyId, $ruleContext['archive_term_taxonomy_ids'], true)) {
            return true;
        }

        $storedMap = isset($globalData[self::GLOBAL_DATA_MAP_KEY])
            && is_array($globalData[self::GLOBAL_DATA_MAP_KEY])
            ? $globalData[self::GLOBAL_DATA_MAP_KEY]
            : array();

        if (isset($storedMap['term_taxonomy_groups'][(string)$termTaxonomyId])) {
            return true;
        }

        foreach (isset($storedMap['term_taxonomy_groups'])
            ? (array)$storedMap['term_taxonomy_groups']
            : array() as $groupIds) {
            if (in_array($termTaxonomyId, self::normaliseIds($groupIds), true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param int $userId
     *
     * @return bool
     */
    private static function authorIdCanAffectStoredRules($userId)
    {
        $userId = absint($userId);

        if ($userId < 1) {
            return false;
        }

        $globalData = self::decodeGlobalData(get_option(self::getOptionName()));

        if ( ! is_array($globalData)) {
            return false;
        }

        $ruleContext = self::collectRequestContextDefinition($globalData);

        return in_array($userId, $ruleContext['author_ids'], true);
    }

    /**
     * @param string $taxonomy
     *
     * @return bool
     */
    private static function taxonomyCanAffectPermalink($taxonomy)
    {
        $taxonomy = (string)$taxonomy;

        if ($taxonomy === '') {
            return false;
        }

        $permalinkStructure = (string)get_option('permalink_structure');
        $canAffect = strpos($permalinkStructure, '%' . $taxonomy . '%') !== false;

        if ($taxonomy === 'category' && strpos($permalinkStructure, '%category%') !== false) {
            $canAffect = true;
        }

        if ($taxonomy === 'post_tag' && strpos($permalinkStructure, '%tag%') !== false) {
            $canAffect = true;
        }

        return (bool)apply_filters(
            'wpacu_plugins_manager_taxonomy_can_affect_singular_permalink',
            $canAffect,
            $taxonomy
        );
    }

    /**
     * @return string
     */
    private static function getContextHash()
    {
        $context = array(
            'blog_id'                => function_exists('get_current_blog_id') ? (int)get_current_blog_id() : 0,
            'home'                   => get_option('home'),
            'siteurl'                => get_option('siteurl'),
            'permalink_structure'    => get_option('permalink_structure'),
            'show_on_front'          => get_option('show_on_front'),
            'page_on_front'          => get_option('page_on_front'),
            'page_for_posts'         => get_option('page_for_posts'),
            'category_base'          => get_option('category_base'),
            'tag_base'               => get_option('tag_base'),
            'icl_sitepress_settings' => get_option('icl_sitepress_settings')
        );

        $context = apply_filters('wpacu_plugins_manager_request_context_map_context', $context);

        return md5(serialize($context));
    }

    /**
     * @return bool
     */
    private static function hasStoredExactSingularRules()
    {
        $globalData = self::decodeGlobalData(get_option(self::getOptionName()));

        if ( ! is_array($globalData)) {
            return false;
        }

        $ruleContext = self::collectRequestContextDefinition($globalData);

        return ! empty($ruleContext['post_ids']);
    }

    /**
     * @return bool
     */
    private static function hasStoredTermRules()
    {
        $globalData = self::decodeGlobalData(get_option(self::getOptionName()));

        if ( ! is_array($globalData)) {
            return false;
        }

        $ruleContext = self::collectRequestContextDefinition($globalData);

        return ! empty($ruleContext['term_taxonomy_ids'])
            || ! empty($ruleContext['archive_term_taxonomy_ids']);
    }

    /**
     * @return bool
     */
    private static function hasStoredMapOrRules()
    {
        $globalData = self::decodeGlobalData(get_option(self::getOptionName()));

        if ( ! is_array($globalData)) {
            return false;
        }

        $ruleContext = self::collectRequestContextDefinition($globalData);

        return isset($globalData[self::GLOBAL_DATA_MAP_KEY])
            || ! self::isRuleContextDefinitionEmpty($ruleContext);
    }

    /**
     * @param int $postId
     *
     * @return bool
     */
    private static function shouldIgnorePost($postId)
    {
        $postId = absint($postId);

        if ($postId < 1) {
            return true;
        }

        if (function_exists('wp_is_post_revision') && wp_is_post_revision($postId)) {
            return true;
        }

        return function_exists('wp_is_post_autosave') && wp_is_post_autosave($postId);
    }

    /**
     * @return bool
     */
    private static function currentUserCanMaintainMap()
    {
        if (function_exists('is_super_admin') && is_super_admin()) {
            return true;
        }

        // This class is registered very early. The maintenance callback is now
        // attached only after the normal Asset CleanUp bootstrap, but keep this
        // guard so a future direct/early call cannot trigger a fatal error.
        if ( ! class_exists('WpAssetCleanUp\\Menu')) {
            return false;
        }

        return Menu::userCanAccessPlugin();
    }

    /**
     * @param mixed $value
     *
     * @return array|null
     */
    private static function decodeGlobalData($value)
    {
        if (is_array($value)) {
            return $value;
        }

        if ( ! is_string($value) || trim($value) === '') {
            return null;
        }

        $decoded = json_decode($value, true);

        if ( ! is_array($decoded) || wpacuJsonLastError() !== JSON_ERROR_NONE) {
            return null;
        }

        return $decoded;
    }

    /**
     * @param array $globalData
     * @param mixed $originalValue
     *
     * @return mixed
     */
    private static function encodeLikeInput($globalData, $originalValue)
    {
        if ( ! is_string($originalValue)) {
            return $globalData;
        }

        $encoded = wp_json_encode($globalData);

        return is_string($encoded) ? $encoded : $originalValue;
    }

    /**
     * @param mixed $ids
     *
     * @return array
     */
    private static function normaliseIds($ids)
    {
        $ids = array_values(array_unique(array_filter(array_map('absint', (array)$ids))));
        sort($ids, SORT_NUMERIC);

        return $ids;
    }

    /**
     * @return string
     */
    private static function getOptionName()
    {
        return WPACU_PLUGIN_ID . '_global_data';
    }


    /**
     * @return string
     */
    private static function getRebuildRequiredOptionName()
    {
        return WPACU_PLUGIN_ID . self::REBUILD_REQUIRED_OPTION_SUFFIX;
    }

    /**
     * @return void
     */
    private static function clearRetryEvent()
    {
        if (function_exists('wp_clear_scheduled_hook')) {
            wp_clear_scheduled_hook(self::RETRY_HOOK);
        }
    }

    /**
     * A failed optimistic write gets one WP-Cron retry. The rebuild-required
     * option remains the durable fallback when cron is disabled.
     *
     * @return void
     */
    private static function scheduleRetryEvent()
    {
        if ( ! function_exists('wp_next_scheduled') || ! function_exists('wp_schedule_single_event')) {
            return;
        }

        $hookName = self::RETRY_HOOK;

        if ( ! wp_next_scheduled($hookName)) {
            wp_schedule_single_event(time() + 60, $hookName);
        }
    }

    /**
     * @return string|null
     */
    private static function readStoredRawOptionValue()
    {
        global $wpdb;

        if ( ! isset($wpdb->options)) {
            return null;
        }

        $value = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1",
                self::getOptionName()
            )
        );

        return is_string($value) ? $value : null;
    }

    /**
     * @param array $globalData
     *
     * @return void
     */
    private static function syncGlobalDataCache($globalData)
    {
        $GLOBALS['wpacu_global_data_json_decoded'] = $globalData;
    }

    /**
     * @return void
     */
    private static function clearOptionCaches()
    {
        if (function_exists('wp_cache_delete')) {
            wp_cache_delete(self::getOptionName(), 'options');
            wp_cache_delete('alloptions', 'options');
            wp_cache_delete('notoptions', 'options');
        }
    }

    /**
     * @return void
     */
    private static function resetScheduledState()
    {
        self::$rebuildScheduled = false;
        self::$forceScheduledRebuild = false;
        self::$scheduledPostIds = array();
    }
}
