<?php
namespace WpAssetCleanUpPro\Admin;

use WpAssetCleanUpPro\MainPro;

/**
 *
 */
class MiscAdminPro
{
    /**
     * Load the clickable counter explanation on Asset CleanUp admin pages.
     *
     * @return void
     */
    public static function enqueueTopNavHelp()
    {
        if ( ! \WpAssetCleanUp\Menu::isPluginPage() ) {
            return;
        }

        $handle = WPACU_PLUGIN_ID . '-top-nav-help';
        $base   = '/assets/admin/top-nav-help';

        wp_enqueue_style($handle, WPACU_PLUGIN_URL . $base . '.min.css', array(), filemtime(WPACU_PLUGIN_DIR . $base . '.min.css'));
        wp_enqueue_script($handle, WPACU_PLUGIN_URL . $base . '.min.js', array(), filemtime(WPACU_PLUGIN_DIR . $base . '.min.js'), true);
    }

    /**
     * Count saved CSS/JS unloads for pages and supported archive contexts.
     * Search, date, 404 and post type archives are stored in the bulk option,
     * but correspond to the primary unload control in their page editors.
     *
     * @return int
     */
    public static function getTotalPageAndArchiveUnloads()
    {
        global $wpdb;

        $total   = (int)\WpAssetCleanUp\Admin\MiscAdmin::getTotalUnloadedAssets('per_page');
        $metaKey = '_' . WPACU_PLUGIN_ID . '_no_load';

        // Use the configured metadata tables, including the shared users table on multisite.
        $termRules = $wpdb->get_col($wpdb->prepare(
            "SELECT tm.meta_value FROM `{$wpdb->termmeta}` tm
             INNER JOIN `{$wpdb->terms}` t ON t.term_id = tm.term_id
             WHERE tm.meta_key = %s",
            $metaKey
        ));
        $authorRules = $wpdb->get_col($wpdb->prepare(
            "SELECT um.meta_value FROM `{$wpdb->usermeta}` um
             INNER JOIN `{$wpdb->users}` u ON u.ID = um.user_id
             WHERE um.meta_key = %s",
            $metaKey
        ));

        foreach (array_merge((array)$termRules, (array)$authorRules) as $rulesJson) {
            $rules = wpacuJsonDecodeToArray($rulesJson);

            foreach (array('styles', 'scripts') as $assetType) {
                $total += self::countUnloadHandles(isset($rules[$assetType]) ? $rules[$assetType] : array());
            }
        }

        $bulkRules = wpacuJsonDecodeToArray(get_option(WPACU_PLUGIN_ID . '_bulk_unload'));

        foreach (array('styles', 'scripts') as $assetType) {
            if ( empty($bulkRules[$assetType]) || ! is_array($bulkRules[$assetType]) ) {
                continue;
            }

            foreach ($bulkRules[$assetType] as $context => $handles) {
                // PHP turns the numeric JSON key "404" into an integer array key.
                $context          = (string)$context;
                $isPageContext    = in_array($context, array('search', 'date', '404'), true);
                $isPostTypeArchive = strpos($context, 'custom_post_type_archive_') === 0
                    && strlen($context) > strlen('custom_post_type_archive_');

                if ($isPageContext || $isPostTypeArchive) {
                    $total += self::countUnloadHandles($handles);
                }
            }
        }

        return $total;
    }

    /**
     * Count each handle once within its asset type and page context.
     *
     * @param mixed $handles
     *
     * @return int
     */
    private static function countUnloadHandles($handles)
    {
        if ( ! is_array($handles) ) {
            return 0;
        }

        $uniqueHandles = array();

        foreach ($handles as $handle) {
            if (is_string($handle) && trim($handle) !== '') {
                $uniqueHandles[$handle] = true;
            }
        }

        return count($uniqueHandles);
    }

    /**
     * For Pro Version (Dashboard view): category link, tag link, custom taxonomy, etc.
     *
     * @param string $pageUrl
     * @param int    $postId
     *
     * @return array|false|int|string|void|\WP_Error|\WP_Term|null
     */
    public static function filterAdminAreaPageUrl($pageUrl, $postId)
    {
        if ($pageUrl) {
            return $pageUrl;
        }

        $mainPro = new MainPro();

        if (isset($_GET['page'], $_GET['wpacu_for']) && $_GET['page'] === WPACU_PLUGIN_ID . '_assets_manager') {
            $wpacuFor = sanitize_text_field($_GET['wpacu_for']);

            if ($wpacuFor === 'custom_post_types') {
                $customPostTypeView = isset($_GET['wpacu_post_type_view']) ? sanitize_key($_GET['wpacu_post_type_view']) : '';

                if ($customPostTypeView === 'archives') {
                    // Match the selector's default when no valid post type was supplied.
                    // Otherwise the visible archive and the AJAX fetch can target different pages.
                    $archiveData = \WpAssetCleanUp\Admin\AssetsManagerAdmin::getArchivePageDataFromRequest('custom_post_types');

                    if ( ! empty($archiveData['is_valid']) && ! empty($archiveData['url']) ) {
                        return $archiveData['url'];
                    }
                }
            } elseif (in_array($wpacuFor, array('category', 'tag', 'custom_taxonomies')) && isset($_GET['wpacu_term_id'], $_GET['wpacu_taxonomy'])) {
                $termId   = (int)$_GET['wpacu_term_id'];
                $taxonomy = sanitize_text_field($_GET['wpacu_taxonomy']);

                if ($termId > 0 && $taxonomy) {
                    $termLink = get_term_link($termId, $taxonomy);

                    if (! is_wp_error($termLink)) {
                        return $termLink;
                    }
                }
            } elseif ($wpacuFor === 'author') {
                $authorId = isset($_GET['wpacu_author_id']) ? (int)$_GET['wpacu_author_id'] : 0;

                if ($authorId < 1 && method_exists('\WpAssetCleanUp\Admin\AssetsManagerAdmin', 'getSingleUserIdForAuthorArchive')) {
                    $authorId = \WpAssetCleanUp\Admin\AssetsManagerAdmin::getSingleUserIdForAuthorArchive();
                }

                if ($authorId > 0) {
                    return get_author_posts_url($authorId);
                }
            } elseif ($wpacuFor === 'search') {
                $searchQuery = isset($_GET['wpacu_search_query']) ? sanitize_text_field($_GET['wpacu_search_query']) : 'wpacu-test-search';
                return add_query_arg('s', $searchQuery, home_url('/'));
            } elseif ($wpacuFor === 'date') {
                if (method_exists('\WpAssetCleanUp\Admin\AssetsManagerAdmin', 'getLatestValidDateArchiveUrl')) {
                    $dateArchiveUrl = \WpAssetCleanUp\Admin\AssetsManagerAdmin::getLatestValidDateArchiveUrl();

                    if ($dateArchiveUrl) {
                        return $dateArchiveUrl;
                    }
                }
            } elseif ($wpacuFor === '404_not_found') {
                if (method_exists('\WpAssetCleanUp\Admin\AssetsManagerAdmin', 'get404TestUrl')) {
                    return \WpAssetCleanUp\Admin\AssetsManagerAdmin::get404TestUrl();
                }

                return add_query_arg('wpacu_force_404_template', 1, home_url('/wpacu-test-404-page/'));
            }
        }

        if ($mainPro->isTaxonomyEditPage()) {
            $current_screen = \get_current_screen();

            $term     = isset($_GET['tag_ID']) ? (int)$_GET['tag_ID'] : false;
            $taxonomy = isset($current_screen->taxonomy) ? $current_screen->taxonomy : '';

            if ($taxonomy && $term) {
                return get_term_link($term, $taxonomy);
            }
        }

        return $pageUrl;
    }

    /**
     * @param $type
     * @param $typeId
     *
     * @return array|false|int|string|void|\WP_Error|\WP_Term|null
     */
    public static function getPageUrl($type, $typeId)
    {
        // Is there a type and type ID?
        if ($type && $typeId > 0) {
            return get_term_link($typeId, $type);
        }
    }

    /**
     * Recursive function to sanitize all levels of the array
     *
     * @param $array
     *
     * @return array|string[]
     */
    public static function sanitizeArrayRecursive($array)
    {
        return array_map(function($value) {
            if (is_array($value)) {
                return MiscAdminPro::sanitizeArrayRecursive($value); // Recursively sanitize nested arrays
            }
            return sanitize_text_field($value); // Sanitize individual values
        }, $array);
    }

    /**
     * @param $needles
     * @param $haystack
     *
     * @return bool
     */
    public static function inArrayIfAnyExists($needles, $haystack)
    {
        return ! empty(array_intersect($needles, $haystack));
    }

    /**
     * @param $strFind
     * @param $strReplaceWith
     * @param $string
     *
     * @return mixed
     */
    public static function strReplaceOnce($strFind, $strReplaceWith, $string)
    {
        if ( strpos($string, $strFind) === false ) {
            return $string;
        }

        $occurrence = strpos($string, $strFind);
        return substr_replace($string, $strReplaceWith, $occurrence, strlen($strFind));
    }
}
